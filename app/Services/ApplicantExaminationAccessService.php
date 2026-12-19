<?php

namespace App\Services;

use App\Models\AdmissionCase;
use App\Models\Application;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Symfony\Component\HttpKernel\Exception\HttpException;

class ApplicantExaminationAccessService
{
    public function issue(AdmissionCase $case): string
    {
        // Caller holds the application and case locks (delivery worker).
        app(AdmissionEligibilityService::class)->assertCaseOperation($case, 'book');
        $minutes = $case->policy_snapshot['access_minutes'] ?? null;
        if (! is_int($minutes) || $minutes < 1) {
            throw ValidationException::withMessages(['access' => 'The applicant access lifetime has not been configured.']);
        }
        $token = bin2hex(random_bytes(32));
        $case->update(['access_hash' => hash('sha256', $token), 'access_email' => $case->application->email,
            'access_expires_at' => now()->addMinutes($minutes), 'access_generation' => $case->access_generation + 1]);

        return $token;
    }

    public function inspect(string $token): AdmissionCase
    {
        abort_unless(preg_match('/^[a-f0-9]{64}$/D', $token), 404);
        $case = AdmissionCase::where('access_hash', hash('sha256', $token))->where('access_expires_at', '>', now())->firstOrFail();
        abort_unless(hash_equals((string) $case->access_email, (string) $case->application->email), 403);
        app(AdmissionEligibilityService::class)->assertCaseOperation($case, 'book');

        return $case;
    }

    public function exchange(Request $request, string $token): void
    {
        $snapshot = $this->inspect($token);
        $access = DB::transaction(function () use ($snapshot, $token) {
            Application::whereKey($snapshot->application_id)->lockForUpdate()->firstOrFail();
            $case = AdmissionCase::whereKey($snapshot->id)->lockForUpdate()->firstOrFail();
            abort_unless($case->access_hash && hash_equals($case->access_hash, hash('sha256', $token)) && $case->access_expires_at->isFuture(), 403);
            app(AdmissionEligibilityService::class)->assertCaseOperation($case, 'book');
            abort_unless(hash_equals((string) $case->access_email, (string) $case->application->email), 403);
            $minutes = $case->policy_snapshot['session_minutes'] ?? null;
            abort_unless(is_int($minutes) && $minutes > 0, 403, 'Applicant session lifetime requires configuration.');
            $case->update(['access_hash' => null]);

            return ['case_id' => $case->id, 'generation' => $case->access_generation,
                'email' => $case->access_email, 'expires' => now()->addMinutes($minutes)->timestamp];
        }, 3);
        $request->session()->regenerate();
        $request->session()->put('applicant_examination', $access);
    }

    public function resolve(Request $request): AdmissionCase
    {
        $access = $request->session()->get('applicant_examination');
        abort_unless(is_array($access) && ($access['expires'] ?? 0) > now()->timestamp, 403, 'Open a current examination access link from your email.');
        $case = AdmissionCase::findOrFail($access['case_id']);
        abort_unless((int) $case->access_generation === $access['generation']
            && hash_equals((string) $case->application->email, $access['email'])
            && $case->status === 'confirmed', 403);

        return $case;
    }

    public function matches(Request $request, int $applicationId): bool
    {
        try {
            return (int) $this->resolve($request)->application_id === $applicationId;
        } catch (HttpException|ModelNotFoundException $exception) {
            return false;
        }
    }
}
