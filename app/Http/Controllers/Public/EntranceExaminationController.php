<?php

namespace App\Http\Controllers\Public;

use App\Http\Controllers\Controller;
use App\Models\AdmissionCase;
use App\Models\Application;
use App\Models\EntranceExaminationBooking;
use App\Models\EntranceExaminationSession;
use App\Services\AdmissionDeliveryService;
use App\Services\ApplicantExaminationAccessService;
use App\Services\AppointmentScheduleService;
use App\Services\EntranceExaminationBookingService;
use Carbon\Carbon;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Symfony\Component\HttpKernel\Exception\HttpException;

class EntranceExaminationController extends Controller
{
    public function access(string $token, ApplicantExaminationAccessService $service)
    {
        try {
            $service->inspect($token);
        } catch (ModelNotFoundException|\Illuminate\Validation\ValidationException|HttpException $exception) {
            return response()->view('public.application.examination-access', ['token' => null],
                $exception instanceof HttpException ? $exception->getStatusCode() : 410);
        }

        return view('public.application.examination-access', ['token' => $token]);
    }

    public function exchange(Request $request, ApplicantExaminationAccessService $service)
    {
        $data = $request->validate(['token' => ['required', 'string', 'size:64']]);
        $service->exchange($request, $data['token']);

        return redirect()->route('public.examination.index');
    }

    public function requestAccess(Request $request)
    {
        $data = $request->validate(['reference' => ['required', 'string', 'max:80'], 'email' => ['required', 'email', 'max:255']]);
        $case = AdmissionCase::where('status', 'confirmed')->whereHas('application', fn ($q) => $q
            ->where('reference_no', $data['reference'])->where('email', $data['email']))->first();
        if ($case) {
            try {
                app(AdmissionDeliveryService::class)->requestAccess($case);
            } catch (ValidationException $exception) {
                // Matching but ineligible applications receive the same public response.
            }
        }

        return redirect()->route('public.application.status.form')
            ->with('success', 'If this application is eligible, examination access instructions will arrive at its registered email.');
    }

    public function index(Request $request)
    {
        $case = $request->attributes->get('admission_case');
        $tracking = $case->tracking();
        $booking = $tracking['booking'];
        $result = $tracking['result'];
        $sessions = EntranceExaminationSession::where('status', 'published')->where('school_year', $case->school_year)
            ->where('semester', $case->semester)->where('program_id', $case->program_id)
            ->where('date', '>=', now('Asia/Manila')->toDateString())->withCount(['bookings as occupied' => fn ($q) => $q->whereIn('status', EntranceExaminationBooking::CAPACITY_STATUSES)])
            ->orderBy('date')->orderBy('start_time')->get()->filter(fn ($session) => $session->occupied < $session->capacity
                && Carbon::parse($session->date.' '.$session->start_time, 'Asia/Manila')->isFuture()
                && ! app(AppointmentScheduleService::class)->isClosed($session->date, $session->start_time, $session->end_time));

        return view('public.application.examination', compact('case', 'booking', 'result', 'sessions', 'tracking'));
    }

    public function book(Request $request, EntranceExaminationBookingService $service)
    {
        $case = $request->attributes->get('admission_case');
        // Re-resolve inside the command transaction so renewal cannot race a previously authorized request.
        DB::transaction(function () use ($case, $request, $service) {
            DB::table('entrance_examination_locks')->where('id', 1)->sharedLock()->first();
            Application::whereKey($case->application_id)->lockForUpdate()->firstOrFail();
            AdmissionCase::whereKey($case->id)->lockForUpdate()->firstOrFail();
            app(ApplicantExaminationAccessService::class)->resolve($request);
            $service->book($case->id, $request->only('session_id', 'operation_key'));
        }, 3);

        return redirect()->route('public.examination.index')->with('success', 'Booking submitted. Wait for Admin or Registrar approval before attending.');
    }
}
