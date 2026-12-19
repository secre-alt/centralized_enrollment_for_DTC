<?php

namespace App\Http\Controllers\Staff;

use App\Http\Controllers\Controller;
use App\Models\Application;
use App\Models\EntranceExaminationBooking;
use App\Models\EntranceExaminationSession;
use App\Models\Program;
use App\Services\AdmissionConfirmationService;
use App\Services\AdmissionDeliveryService;
use App\Services\EntranceExaminationBookingService;
use App\Services\EntranceExaminationCommand;
use App\Services\EntranceExaminationResultService;
use App\Services\EntranceExaminationScheduleService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;

class EntranceExaminationController extends Controller
{
    public function index(Request $request)
    {
        EntranceExaminationCommand::authorize($request->user(), 'entrance-exams.view');
        $bookingStatuses = ['pending' => 'Pending approval', 'confirmed' => 'Confirmed', 'checked_in' => 'Checked in', 'completed' => 'Completed'];
        $resultStages = ['awaiting' => 'Awaiting result', 'draft' => 'Draft', 'verified' => 'Verified', 'released' => 'Released', 'revoked' => 'Revoked'];
        $filters = $request->validate([
            'search' => ['nullable', 'string', 'max:100'], 'session' => ['nullable', 'integer', 'min:1'],
            'status' => ['nullable', Rule::in(array_keys($bookingStatuses))],
            'program_id' => ['nullable', 'integer', 'exists:programs,id'],
            'from' => ['nullable', 'date_format:Y-m-d'],
            'to' => array_merge(['nullable', 'date_format:Y-m-d'], $request->filled('from') ? ['after_or_equal:from'] : []),
            'result_stage' => ['nullable', Rule::in(array_keys($resultStages))],
        ]);
        $search = trim($filters['search'] ?? '');
        $sessions = EntranceExaminationSession::orderByDesc('date')->orderByDesc('id')
            ->paginate(15, ['*'], 'sessions_page')->withQueryString();
        $selectedSession = $request->filled('session')
            ? EntranceExaminationSession::find($request->integer('session')) : null;
        $bookings = EntranceExaminationBooking::with(['session', 'admissionCase.application', 'attempt'])
            ->when($request->filled('session'), fn ($q) => $q->where('session_id', $request->integer('session')))
            ->when($request->filled('status'), fn ($q) => $q->where('status', $filters['status']))
            ->when($request->filled('program_id'), fn ($q) => $q->whereHas('admissionCase', fn ($case) => $case->where('program_id', $filters['program_id'])))
            ->when($request->filled('from'), fn ($q) => $q->whereHas('session', fn ($session) => $session->where('date', '>=', $filters['from'])))
            ->when($request->filled('to'), fn ($q) => $q->whereHas('session', fn ($session) => $session->where('date', '<=', $filters['to'])))
            ->when($request->filled('result_stage'), function ($query) use ($filters) {
                if ($filters['result_stage'] === 'awaiting') {
                    $query->where(fn ($q) => $q->whereDoesntHave('attempt')->orWhereHas('attempt', fn ($attempt) => $attempt
                        ->whereNull('recorded_at')->whereNull('verified_at')->whereNull('released_at')->whereNull('revoked_at')));
                } else {
                    $query->whereHas('attempt', function ($attempt) use ($filters) {
                        match ($filters['result_stage']) {
                            'draft' => $attempt->whereNotNull('recorded_at')->whereNull('verified_at')->whereNull('released_at')->whereNull('revoked_at'),
                            'verified' => $attempt->whereNotNull('verified_at')->whereNull('released_at')->whereNull('revoked_at'),
                            'released' => $attempt->whereNotNull('released_at')->whereNull('revoked_at'),
                            'revoked' => $attempt->whereNotNull('revoked_at'),
                        };
                    });
                }
            })
            ->when($search !== '', function ($query) use ($search) {
                foreach (preg_split('/\s+/', $search) as $term) {
                    $query->where(function ($match) use ($term) {
                        $pattern = '%'.addcslashes($term, '%_\\').'%';
                        $match->where('reference', 'like', $pattern)
                            ->orWhereHas('admissionCase.application', fn ($application) => $application
                                ->where('reference_no', 'like', $pattern)
                                ->orWhere('first_name', 'like', $pattern)
                                ->orWhere('middle_name', 'like', $pattern)
                                ->orWhere('last_name', 'like', $pattern));
                    });
                }
            })
            ->orderByDesc('id')->paginate(25, ['*'], 'bookings_page')->withQueryString();
        $deliveries = DB::table('admission_deliveries as deliveries')
            ->join('admission_cases as cases', 'cases.id', '=', 'deliveries.admission_case_id')
            ->join('applications', 'applications.id', '=', 'cases.application_id')
            ->select('deliveries.id', 'applications.reference_no', 'deliveries.kind', 'deliveries.status', 'deliveries.attempts')
            ->orderByDesc('deliveries.id')->limit(25)->get();

        return view('registrar.entrance-examinations.index', [
            'sessions' => $sessions, 'selectedSession' => $selectedSession, 'bookings' => $bookings, 'deliveries' => $deliveries,
            'programs' => Program::orderBy('name')->get(), 'bookingStatuses' => $bookingStatuses, 'resultStages' => $resultStages,
        ]);
    }

    public function confirm(Request $request, Application $application, AdmissionConfirmationService $service)
    {
        $service->confirm($application->id, $request->user(), $request->only('school_year', 'semester', 'classification', 'evidence', 'operation_key'));

        return back()->with('success', 'Admission confirmed. Examination access delivery is pending; no portal account was created.');
    }

    public function retryDelivery(Request $request, int $delivery, AdmissionDeliveryService $service)
    {
        $service->retry($delivery, $request->user());

        return back()->with('success', 'Email retry queued.');
    }

    public function createSession(Request $request, EntranceExaminationScheduleService $service)
    {
        $service->create($request->user(), $request->all());

        return back()->with('success', 'Examination session saved.');
    }

    public function booking(Request $request, int $booking, string $action, EntranceExaminationBookingService $service)
    {
        $data = $request->validate(['version' => ['required', 'integer', 'min:1'], 'operation_key' => ['required', 'uuid']]);
        $service->transition($booking, $request->user(), $action, (int) $data['version'], $data['operation_key']);

        return back()->with('success', 'Examination booking updated.');
    }

    public function result(Request $request, int $attempt, string $action, EntranceExaminationResultService $service)
    {
        $service->command($attempt, $request->user(), $action, $request->only('version', 'operation_key', 'outcome', 'reason'));

        return back()->with('success', 'Examination result action recorded.');
    }
}
