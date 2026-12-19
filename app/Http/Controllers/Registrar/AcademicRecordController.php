<?php

namespace App\Http\Controllers\Registrar;

use App\Http\Controllers\Controller;
use App\Models\Application;
use App\Models\AuditLog;
use App\Models\DocumentRequest;
use App\Models\Enrollment;
use App\Models\Program;
use App\Models\Setting;
use App\Models\StudentProfile;
use App\Support\TablePagination;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class AcademicRecordController extends Controller
{
    public function index(Request $request)
    {
        $type = $request->query('type') === 'alumni' ? 'alumni' : 'students';
        $promotionEligible = $type === 'students' && $request->boolean('promotion_eligible');
        $query = StudentProfile::with(['user', 'program'])->when($type === 'alumni', fn ($q) => $q->where('academic_status', 'alumni'), fn ($q) => $q->where('academic_status', '!=', 'alumni'));
        if ($promotionEligible) {
            $eligibleEnrollments = fn ($enrollments) => $enrollments->forAlumniReview()->orderByDesc('id');
            $query->whereHas('user', fn ($user) => $user->role('student')->whereDoesntHave('roles', fn ($roles) => $roles->where('name', 'alumni')))
                ->whereHas('user.enrollments', $eligibleEnrollments)
                ->with(['user.enrollments' => $eligibleEnrollments]);
        }
        if ($request->filled('q')) {
            $query->where(function ($q) use ($request) {
                $term = '%'.$request->query('q').'%';
                $q->where('student_number', 'like', $term)->orWhere('first_name', 'like', $term)->orWhere('last_name', 'like', $term)->orWhere('email', 'like', $term)->orWhereHas('user', fn ($u) => $u->where('name', 'like', $term));
            });
        }
        $query->when($request->filled('program_id'), fn ($q) => $q->where('program_id', $request->integer('program_id')))
            ->when($request->filled('academic_status'), fn ($q) => $q->where('academic_status', $request->query('academic_status')))
            ->when($request->filled('year'), fn ($q) => $q->where('graduation_year', $request->integer('year')))
            ->when($request->filled('school_year'), fn ($q) => $q->where('enrolled_ay', $request->query('school_year')));

        return view('registrar.students.index', [
            'records' => $query->orderBy('last_name')->orderBy('student_number')->paginate(TablePagination::perPage(25))->withQueryString(),
            'programs' => Program::orderBy('name')->get(), 'type' => $type, 'promotionEligible' => $promotionEligible,
        ]);
    }

    public function create(Request $request)
    {
        return view('registrar.students.form', ['record' => new StudentProfile(['academic_status' => $request->query('type') === 'alumni' ? 'alumni' : 'active']), 'programs' => Program::orderBy('name')->get(), 'type' => $request->query('type') === 'alumni' ? 'alumni' : 'students']);
    }

    public function store(Request $request)
    {
        $data = $this->validated($request);
        $data['user_id'] = null;
        $data['admission_type'] = 'imported';
        $record = DB::transaction(function () use ($request, $data) {
            app(\App\Services\AdmissionEligibilityService::class)->assertUnlinkedAcademicIdentity(null, $data['email'] ?? null);
            $record = StudentProfile::create($data);
            $this->audit($request, 'academic_record.created', $record);

            return $record;
        });

        return redirect()->route('registrar.students.show', $record)->with('success', 'Academic record created. No portal account was created.');
    }

    public function show(StudentProfile $student)
    {
        $student->load(['user', 'program', 'portalInvitation']);
        $invitation = $student->portalInvitation;
        if ($invitation && $invitation->status === 'pending' && $invitation->expires_at && $invitation->expires_at->isPast()) {
            $invitation->update(['status' => 'expired', 'token_hash' => null]);
        }
        $currentSchoolYear = Setting::get('current_school_year');
        $currentSemester = Setting::get('current_semester');
        $semesterNumbers = ['1st' => 1, '2nd' => 2, 'Summer' => 3];
        $hasConfiguredTerm = $currentSchoolYear && isset($semesterNumbers[$currentSemester]);
        $portalEnrollment = $student->user
            ? Enrollment::where('user_id', $student->user_id)
                ->when($hasConfiguredTerm, fn ($query) => $query
                    ->where('school_year', $currentSchoolYear)
                    ->where('semester', $semesterNumbers[$currentSemester]))
                ->latest()->orderByDesc('id')->first()
            : null;

        return view('registrar.students.show', [
            'record' => $student,
            'portalEnrollment' => $portalEnrollment,
            'enrollments' => $student->user ? Enrollment::with('program')->where('user_id', $student->user_id)->latest('id')->get() : collect(),
            'documentRequests' => $student->user ? DocumentRequest::where('user_id', $student->user_id)->latest('id')->get() : collect(),
        ]);
    }

    public function pdf(StudentProfile $student)
    {
        $student->load(['user', 'program']);

        return \Barryvdh\DomPDF\Facade\Pdf::loadView('registrar.students.pdf', ['record' => $student])
            ->setPaper('a4')->download('DTC_Academic_Record_'.$student->id.'.pdf')
            ->header('Cache-Control', 'private, no-store');
    }

    public function edit(StudentProfile $student)
    {
        $student->load('user');
        $application = $student->user_id ? Application::where('user_id', $student->user_id)->where('status', 'approved')->latest()->first() : null;
        $nameDefaults = [];
        foreach (['first_name', 'middle_name', 'last_name', 'suffix'] as $field) {
            $nameDefaults[$field] = $student->$field ?: $application?->$field;
        }

        return view('registrar.students.form', ['record' => $student, 'nameDefaults' => $nameDefaults, 'programs' => Program::orderBy('name')->get(), 'type' => $student->academic_status === 'alumni' ? 'alumni' : 'students']);
    }

    public function update(Request $request, StudentProfile $student)
    {
        DB::transaction(function () use ($request, $student) {
            // Provisioning uses the same profile lock: recheck the persisted link
            // rather than trusting a route model loaded before another request.
            $student = StudentProfile::whereKey($student->id)->lockForUpdate()->firstOrFail();
            $data = $this->validated($request, $student);
            if (! $student->user_id) {
                app(\App\Services\AdmissionEligibilityService::class)->assertUnlinkedAcademicIdentity(null, $data['email'] ?? null);
            }
            if ($student->user_id && $data['academic_status'] !== $student->academic_status) {
                throw ValidationException::withMessages([
                    'academic_status' => 'Account-linked academic status cannot be changed here. Use the promotion workflow for graduation.',
                ]);
            }
            if ($student->user_id && ($data['email'] ?? null) !== $student->email) {
                throw ValidationException::withMessages([
                    'email' => 'This academic record is linked to a portal account. Resolve email changes through the protected account process.',
                ]);
            }
            if ($student->user_id && $student->enrolled_ay && array_key_exists('enrolled_ay', $data) && $data['enrolled_ay'] !== $student->enrolled_ay) {
                throw ValidationException::withMessages([
                    'enrolled_ay' => 'The original enrollment school year cannot be changed here.',
                ]);
            }
            unset($data['student_number']);
            $student->fill($data);
            $changes = [];
            foreach ($student->getDirty() as $field => $value) {
                $changes[$field] = ['before' => $student->getRawOriginal($field), 'after' => $value];
            }
            $student->save();
            $this->audit($request, 'academic_record.updated', $student, $changes);
        });

        return redirect()->route('registrar.students.show', $student)->with('success', 'Academic record updated.');
    }

    private function validated(Request $request, ?StudentProfile $record = null): array
    {
        $data = $request->validate([
            'record_type' => ['nullable', Rule::in(['students', 'alumni'])],
            'student_number' => ['required', 'string', 'max:50', Rule::unique('student_profiles', 'student_number')->ignore($record?->id)],
            // Legacy linked profiles may have only an account full name; never guess its parts.
            'first_name' => [$record?->user_id && ! $record->first_name ? 'nullable' : 'required', 'string', 'max:100'], 'middle_name' => ['nullable', 'string', 'max:100'],
            'last_name' => [$record?->user_id && ! $record->last_name ? 'nullable' : 'required', 'string', 'max:100'], 'suffix' => ['nullable', 'string', 'max:30'],
            'email' => ['nullable', 'email', 'max:255'], 'program_id' => ['nullable', 'exists:programs,id'],
            'year_level' => ['nullable', 'bail', 'integer', 'between:1,'.StudentProfile::MAX_YEAR_LEVEL], 'enrolled_ay' => ['nullable', 'string', 'regex:/^\d{4}-\d{4}$/'],
            'graduation_year' => ['nullable', 'integer', 'between:1900,'.(date('Y') + 1)], 'graduation_date' => ['nullable', 'date'],
            'academic_status' => ['required', Rule::in(['active', 'inactive', 'alumni'])],
        ], [
            'year_level.integer' => 'Enter a whole-number year level.',
            'year_level.between' => 'Year level must be between 1 and '.StudentProfile::MAX_YEAR_LEVEL.'.',
        ]);
        if (! empty($data['enrolled_ay'])) {
            [$start, $end] = array_map('intval', explode('-', $data['enrolled_ay']));
            if ($end <= $start) {
                throw ValidationException::withMessages([
                    'enrolled_ay' => 'The school year must end after its starting year.',
                ]);
            }
        }
        if (isset($data['record_type']) && (($data['record_type'] === 'alumni') !== ($data['academic_status'] === 'alumni'))) {
            throw ValidationException::withMessages([
                'academic_status' => 'The academic status must match the selected Student or Alumni record type.',
            ]);
        }
        if (! empty($data['graduation_year']) && ! empty($data['graduation_date'])
            && (int) Carbon::parse($data['graduation_date'])->year !== (int) $data['graduation_year']) {
            throw ValidationException::withMessages([
                'graduation_date' => 'The graduation date must fall within the graduation year.',
            ]);
        }
        unset($data['record_type']);

        return $data;
    }

    private function audit(Request $request, string $action, StudentProfile $record, array $changes = []): void
    {
        AuditLog::create(['user_id' => $request->user()->id, 'action' => $action, 'description' => 'Academic record #'.$record->id, 'ip_address' => $request->ip(), 'user_agent' => $request->userAgent(), 'metadata' => ['record_id' => $record->id, 'changes' => $changes]]);
    }
}
