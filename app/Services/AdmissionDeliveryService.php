<?php

namespace App\Services;

use App\Mail\ApplicationApproved;
use App\Models\AdmissionCase;
use App\Models\Application;
use App\Models\AuditLog;
use App\Models\EntranceExaminationBooking;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Password;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Symfony\Component\HttpKernel\Exception\HttpException;

class AdmissionDeliveryService
{
    public const MAX_ATTEMPTS = 5;

    public function requestAccess(AdmissionCase $snapshot): void
    {
        DB::transaction(function () use ($snapshot) {
            Application::whereKey($snapshot->application_id)->lockForUpdate()->firstOrFail();
            $case = AdmissionCase::whereKey($snapshot->id)->lockForUpdate()->firstOrFail();
            app(AdmissionEligibilityService::class)->assertCaseOperation($case, 'book');
            if (DB::table('admission_deliveries')->where('admission_case_id', $case->id)->where('kind', 'exam_access')
                ->whereIn('status', ['pending', 'failed', 'sending'])->lockForUpdate()->exists()) {
                return;
            }
            DB::table('admission_deliveries')->insertOrIgnore([
                'admission_case_id' => $case->id, 'intent_key' => 'exam-recovery:'.$case->id.':'.now()->format('YmdHi'),
                'kind' => 'exam_access', 'status' => 'pending', 'created_at' => now(), 'updated_at' => now(),
            ]);
        }, 3);
    }

    public function retry(int $deliveryId, User $actor): void
    {
        EntranceExaminationCommand::authorize($actor, 'admissions.confirm');
        $snapshot = DB::table('admission_deliveries')->find($deliveryId);
        abort_unless($snapshot, 404);
        $caseSnapshot = AdmissionCase::findOrFail($snapshot->admission_case_id);
        DB::transaction(function () use ($caseSnapshot, $deliveryId, $actor) {
            Application::whereKey($caseSnapshot->application_id)->lockForUpdate()->firstOrFail();
            $case = AdmissionCase::whereKey($caseSnapshot->id)->lockForUpdate()->firstOrFail();
            $delivery = DB::table('admission_deliveries')->where('id', $deliveryId)->lockForUpdate()->first();
            abort_unless($delivery->status === 'exhausted', 409, 'Only exhausted deliveries can be retried.');
            app(AdmissionEligibilityService::class)->assertCaseOperation($case, $delivery->kind === 'activation' ? 'activate' : 'book');
            DB::table('admission_deliveries')->where('id', $deliveryId)->update(['status' => 'pending', 'attempts' => 0,
                'next_attempt_at' => null, 'lease' => null, 'lease_expires_at' => null, 'failure_code' => null, 'updated_at' => now()]);
            AuditLog::create(['user_id' => $actor->id, 'action' => 'admission.delivery_retry',
                'description' => 'Requested retry of an exhausted admission email.',
                'metadata' => ['delivery_id' => $deliveryId, 'previous_attempts' => $delivery->attempts],
                'ip_address' => request()->ip(), 'user_agent' => request()->userAgent()]);
        }, 3);
    }

    public function requestActivation(AdmissionCase $snapshot): void
    {
        DB::transaction(function () use ($snapshot) {
            $application = Application::whereKey($snapshot->application_id)->lockForUpdate()->firstOrFail();
            $case = AdmissionCase::whereKey($snapshot->id)->lockForUpdate()->firstOrFail();
            app(AdmissionEligibilityService::class)->assertCaseOperation($case, 'activate');
            $user = User::whereKey($application->user_id)->lockForUpdate()->firstOrFail();
            abort_unless($user->status === 'pending' && ! $user->email_verified_at && $user->email === $application->email, 403);
            DB::table('admission_deliveries')->insertOrIgnore([
                'admission_case_id' => $case->id, 'intent_key' => 'activation-resend:'.$case->id.':'.now()->format('YmdHi'),
                'kind' => 'activation', 'status' => 'pending', 'created_at' => now(), 'updated_at' => now(),
            ]);
        }, 3);
    }

    public function send(int $deliveryId): void
    {
        $snapshot = DB::table('admission_deliveries')->find($deliveryId);
        if (! $snapshot) {
            return;
        }
        $caseSnapshot = AdmissionCase::findOrFail($snapshot->admission_case_id);
        $lease = (string) Str::uuid();
        try {
            $claimed = DB::transaction(function () use ($caseSnapshot, $deliveryId, $lease) {
                Application::whereKey($caseSnapshot->application_id)->lockForUpdate()->firstOrFail();
                AdmissionCase::whereKey($caseSnapshot->id)->lockForUpdate()->firstOrFail();
                $delivery = DB::table('admission_deliveries')->where('id', $deliveryId)->lockForUpdate()->first();
                if (! in_array($delivery->status, ['pending', 'failed', 'sending'], true)
                    || ($delivery->status === 'sending' && $delivery->lease_expires_at > now()->toDateTimeString())
                    || ($delivery->next_attempt_at && $delivery->next_attempt_at > now()->toDateTimeString())) {
                    return false;
                }
                if ($delivery->attempts >= self::MAX_ATTEMPTS) {
                    DB::table('admission_deliveries')->where('id', $deliveryId)->update(['status' => 'exhausted', 'lease' => null, 'lease_expires_at' => null, 'updated_at' => now()]);

                    return false;
                }
                DB::table('admission_deliveries')->where('id', $deliveryId)->update([
                    'status' => 'sending', 'attempts' => $delivery->attempts + 1, 'lease' => $lease,
                    'lease_expires_at' => now()->addMinutes(5), 'next_attempt_at' => null, 'failure_code' => null, 'updated_at' => now(),
                ]);

                return true;
            }, 3);
            if (! $claimed) {
                return;
            }
            $message = DB::transaction(function () use ($caseSnapshot, $deliveryId, $lease) {
                $application = Application::whereKey($caseSnapshot->application_id)->lockForUpdate()->firstOrFail();
                $case = AdmissionCase::whereKey($caseSnapshot->id)->lockForUpdate()->firstOrFail();
                $delivery = DB::table('admission_deliveries')->where('id', $deliveryId)->lockForUpdate()->first();
                if ($delivery->status !== 'sending' || $delivery->lease !== $lease) {
                    return null;
                }
                if ($delivery->kind === 'activation') {
                    app(AdmissionEligibilityService::class)->assertCaseOperation($case, 'activate');
                    $user = User::whereKey($application->user_id)->lockForUpdate()->firstOrFail();
                    abort_unless($user->status === 'pending' && ! $user->email_verified_at && $user->email === $application->email, 403);
                    $token = Password::broker('users')->createToken($user);
                    $url = route('password.setup.show', ['token' => $token, 'email' => $user->email]);
                } elseif ($delivery->kind === 'exam_access') {
                    $token = app(ApplicantExaminationAccessService::class)->issue($case);
                    $url = route('public.examination.access', ['token' => $token]);
                } elseif ($delivery->kind === 'booking_approved') {
                    app(AdmissionEligibilityService::class)->assertCaseOperation($case, 'book');
                    $booking = EntranceExaminationBooking::where('admission_case_id', $case->id)->with('session')->latest('id')->firstOrFail();
                    abort_unless($booking->status === 'confirmed'
                        && Carbon::parse($booking->session->date.' '.$booking->session->start_time, 'Asia/Manila')->isFuture()
                        && ! app(AppointmentScheduleService::class)->isClosed($booking->session->date, $booking->session->start_time, $booking->session->end_time), 409);
                    $url = route('public.application.status.form');
                } else {
                    abort_unless($delivery->kind === 'closure_notice', 422);
                    $url = route('public.application.status.form');
                }

                return ['application' => $application, 'url' => $url, 'kind' => $delivery->kind, 'booking' => $booking ?? null];
            }, 3);
            if (! $message) {
                return;
            }
            // Transport runs after commit; only delivery IDs, never raw tokens, are persisted for retry.
            if ($message['kind'] === 'activation') {
                Mail::to($message['application']->email)->send(new ApplicationApproved($message['application'], $message['url'], config('auth.passwords.users.expire', 60)));
            } elseif ($message['kind'] === 'exam_access') {
                Mail::send('emails.entrance-examination-access', $message, function ($mail) use ($message) {
                    $mail->to($message['application']->email)->subject('Your DTC entrance examination access');
                });
            } elseif ($message['kind'] === 'booking_approved') {
                Mail::send('emails.entrance-examination-approved', $message, function ($mail) use ($message) {
                    $mail->to($message['application']->email)->subject('Your DTC examination appointment is confirmed');
                });
            } else {
                Mail::send('emails.entrance-examination-closure', $message, function ($mail) use ($message) {
                    $mail->to($message['application']->email)->subject('DTC examination schedule notice');
                });
            }
            DB::table('admission_deliveries')->where('id', $deliveryId)->where('lease', $lease)->update([
                'status' => 'sent', 'sent_at' => now(), 'lease' => null, 'lease_expires_at' => null, 'updated_at' => now(),
            ]);
        } catch (\Throwable $exception) {
            // Exception messages may contain a secret URL or SMTP credentials.
            $delivery = DB::table('admission_deliveries')->where('id', $deliveryId)->where('lease', $lease)->first();
            if (! $delivery) {
                return;
            }
            $obsolete = $exception instanceof ValidationException
                || $exception instanceof HttpException
                || $exception instanceof ModelNotFoundException;
            $status = $obsolete ? 'obsolete' : ($delivery->attempts >= self::MAX_ATTEMPTS ? 'exhausted' : 'failed');
            DB::table('admission_deliveries')->where('id', $deliveryId)->where('lease', $lease)->update([
                'status' => $status, 'failure_code' => $obsolete ? 'no_longer_eligible' : 'delivery_unavailable',
                'next_attempt_at' => $status === 'failed' ? now()->addMinutes(2 ** ($delivery->attempts - 1)) : null,
                'lease' => null, 'lease_expires_at' => null, 'updated_at' => now(),
            ]);
        }
    }
}
