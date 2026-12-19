<?php

namespace App\Http\Controllers\Student;

use App\Http\Controllers\Controller;
use App\Models\AuditLog;
use App\Models\ClassSchedule;
use App\Models\CourseSubject;
use App\Models\Enrollment;
use App\Models\EnrollmentReplacementItem;
use App\Models\EnrollmentReplacementRequest;
use App\Models\Payment;
use App\Models\Program;
use App\Models\Setting;
use App\Models\User;
use App\Services\EnrollmentSectionAssignmentService;
use App\Services\EnrollmentSubjectReplacementService;
use App\Services\NotificationService;
use App\Support\PrivateFilePreview;
use App\Support\TablePagination;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;

class EnrollmentController extends Controller
{
    // ── create() ──────────────────────────────────────────────────

    public function create()
    {
        $user = Auth::user();
        $fee = Setting::get('enrollment_fee', 500);
        $academic = Setting::academicSettings();
        $term = $this->configuredAcademicTerm($academic);

        if ($paidEnrollment = $this->paidEnrollmentForResubmission($user->id, $term)) {
            if ($paidEnrollment->replacementRequests()->where('status', 'reopen_requested')->exists()) {
                return redirect()->route('portal.enrollment.index')->with('info', 'Your paid resubmission is already awaiting Registrar review.');
            }

            return redirect()->route('portal.enrollment.rejected-subjects', $paidEnrollment)
                ->with('info', 'Your verified payment is already attached to this enrollment. Choose available sections or approved equivalents to resubmit it for Registrar review without paying again.');
        }

        if (($academic['enrollment_open'] ?? '0') !== '1') {
            return redirect()->route('portal.enrollment.index')->with('error', 'Enrollment is currently closed.');
        }

        if ($user->hasRole('new_applicant')) {
            // Fetch the single approved application for this user
            $application = $user->applications()
                ->where('status', 'approved')
                ->with('program')
                ->latest()
                ->first();

            if (! $application) {
                return redirect()->route('portal.dashboard')
                    ->with('error', 'You do not have an approved application. Please contact the Registrar.');
            }

            // An earlier term's approved enrollment must not block this term.
            $existingEnrollment = Enrollment::where('user_id', $user->id)
                ->whereIn('status', ['pending', 'approved'])
                ->when($term, fn ($query) => $query
                    ->where('school_year', $term['school_year'])
                    ->where('semester', $term['semester']))
                ->first();

            if ($existingEnrollment) {
                return redirect()->route('portal.dashboard')
                    ->with('error', 'You already have an active enrollment.');
            }

            return view('student.enrollment.create', [
                'lockedProgram' => $application->program,
                'application' => $application,
                'programs' => null,   // signals the Blade to render locked UI
                'fee' => $fee,
                'term' => $term,
            ]);
        }

        // Existing institutional program is authoritative for ordinary enrollment.
        $officialProgramId = $user->studentProfile?->program_id;
        $officialProgram = $officialProgramId ? Program::find($officialProgramId) : null;
        $programs = Program::all();

        return view('student.enrollment.create', [
            'programs' => $programs,
            'lockedProgram' => $officialProgram,
            'application' => null,
            'fee' => $fee,
            'term' => $term,
        ]);
    }

    // ── index() — NEW ────────────────────────────────────────────
    public function index(Request $request)
    {
        $user = Auth::user();
        $request->validate(['payment' => ['nullable', 'integer', 'min:1']]);
        $linkedPaymentEnrollment = $request->filled('payment')
            ? Enrollment::where('user_id', $user->id)->whereKey($request->integer('payment'))->first()
            : null;
        if ($linkedPaymentEnrollment) {
            return redirect()->route('portal.enrollment.payment-info', $linkedPaymentEnrollment);
        }

        $enrollments = Enrollment::where('user_id', $user->id)
            ->with([
                'program',
                'payment',
                'subjectOfferings.classSchedule.courseSubject',
                'replacementRequests.items.originalSubject',
                'replacementRequests.items.selectedSchedule.courseSubject.program',
                'replacementRequests.items.selectedSchedule.hostingProgram',
            ])
            ->latest()
            ->paginate(TablePagination::perPage(10))->appends($request->except('payment'));

        // Resolve subject names for each enrollment's subject_ids
        $enrollments->each(function ($enrollment) {
            $enrollment->subjects = CourseSubject::whereIn('id', $enrollment->subject_ids ?? [])
                ->get(['id', 'subject_code', 'subject_name']);
            $enrollment->has_outstanding_term_payment = Payment::outstandingForTerm($enrollment)->exists();
            $refundStatuses = Payment::where('enrollment_id', $enrollment->id)
                ->where('status', 'verified')
                ->pluck('refund_status');
            $enrollment->refund_fully_confirmed = $refundStatuses->isNotEmpty()
                && $refundStatuses->every(fn ($status) => $status === 'refunded');
            $hasReplacementCase = $enrollment->replacementRequests()
                ->whereIn('status', ['open', 'reopen_requested', 'refund_requested', 'refunded'])->exists();
            $hasActiveTermEnrollment = Enrollment::where('user_id', $enrollment->user_id)
                ->where('id', '!=', $enrollment->id)
                ->where('school_year', $enrollment->school_year)
                ->where('semester', $enrollment->semester)
                ->whereIn('status', ['pending', 'approved'])->exists();
            $enrollment->can_submit_another_enrollment = $enrollment->status === 'rejected' && $enrollment->is_paid
                && ($enrollment->refund_fully_confirmed || ! $hasReplacementCase) && ! $hasActiveTermEnrollment;
        });

        return view('student.enrollment.index', compact('enrollments', 'linkedPaymentEnrollment'));
    }
    // ── store() ───────────────────────────────────────────────────

    public function store(Request $request)
    {
        $user = Auth::user();

        $validated = $request->validate([
            'program_id' => ['required', 'exists:programs,id'],
            'year_level' => ['required', 'integer', 'min:1', 'max:5'],
            'semester' => ['required', 'integer', 'in:1,2,3'],
            'is_irregular' => ['nullable', 'boolean'],
            'subject_ids' => ['required', 'array', 'min:1'],
            'subject_ids.*' => ['exists:course_subjects,id'],
        ]);

        $isIrregular = $request->boolean('is_irregular');

        // ── Reject duplicate subject submissions outright.
        if (count($validated['subject_ids']) !== count(array_unique($validated['subject_ids']))) {
            abort(422, 'Duplicate subjects were submitted.');
        }

        // ── Authorization: subjects must belong to the selected program.
        // This is the authoritative check — it applies whether the student
        // used the regular (locked year/semester) picker or the irregular
        // (all-subjects, grouped) picker, since the frontend selection is
        // never trusted on its own.
        $validSubjectCount = CourseSubject::where('program_id', $validated['program_id'])
            ->whereIn('id', $validated['subject_ids'])
            ->count();

        if ($validSubjectCount !== count($validated['subject_ids'])) {
            abort(422, 'One or more selected subjects do not belong to the selected program.');
        }

        // ── Authorization: new_applicant must enroll in approved program only
        if ($user->hasRole('new_applicant')) {
            $application = $user->applications()
                ->where('status', 'approved')
                ->latest()
                ->first();

            if (! $application || (int) $application->program_id !== (int) $validated['program_id']) {
                abort(403, 'You may only enroll in your approved program.');
            }
        }

        // ── Guard: no duplicate active enrollments
        $enrollment = DB::transaction(function () use ($user, $validated, $isIrregular) {
            $academic = Setting::academicSettings(true);
            $term = $this->configuredAcademicTerm($academic);
            if (! $term) {
                throw ValidationException::withMessages([
                    'semester' => 'The current academic year and semester are not configured. Please contact the Registrar.',
                ]);
            }
            app(\App\Services\AdmissionEligibilityService::class)->lockForUser($user->id, $term['school_year'], (int) $term['semester'], (int) $validated['program_id']);
            User::whereKey($user->id)->lockForUpdate()->firstOrFail();

            // Serialize JSON curriculum references with subject deletion and recheck after locking.
            $subjects = CourseSubject::whereIn('id', $validated['subject_ids'])
                ->orderBy('id')->lockForUpdate()->get();
            if ($subjects->count() !== count($validated['subject_ids'])
                || $subjects->contains(fn ($subject) => (int) $subject->program_id !== (int) $validated['program_id'])) {
                throw ValidationException::withMessages([
                    'subject_ids' => 'The selected subjects have changed. Refresh the enrollment form and select subjects again.',
                ]);
            }

            $officialProfile = $user->studentProfile()->lockForUpdate()->first();
            if (! $user->hasRole('new_applicant') && $officialProfile?->program_id
                && (int) $officialProfile->program_id !== (int) $validated['program_id']) {
                throw ValidationException::withMessages([
                    'program_id' => 'Enroll in your recorded degree program. Contact the Registrar to approve and record a program change first.',
                ]);
            }

            if ($paidEnrollment = $this->paidEnrollmentForResubmission($user->id, $term)) {
                return $paidEnrollment;
            }

            $existingEnrollment = Enrollment::where('user_id', $user->id)
                ->where('school_year', $term['school_year'])
                ->where('semester', $term['semester'])
                ->whereIn('status', ['pending', 'approved'])
                ->lockForUpdate()
                ->first();

            if ($existingEnrollment) {
                return null;
            }

            if (($academic['enrollment_open'] ?? '0') !== '1') {
                throw ValidationException::withMessages(['enrollment' => 'Enrollment is currently closed.']);
            }

            if ((int) $validated['semester'] !== (int) $term['semester']) {
                throw ValidationException::withMessages([
                    'semester' => 'The academic term has changed. Refresh the enrollment form and select subjects again.',
                ]);
            }

            $prescribedIds = CourseSubject::where('program_id', $validated['program_id'])
                    ->where('year_level', $validated['year_level'])
                    ->where('semester', $term['semester'])
                    ->orderBy('id')->lockForUpdate()->pluck('id')->map(fn ($id) => (int) $id)->all();
            if (! $isIrregular) {
                $selectedIds = array_map('intval', $validated['subject_ids']);
                sort($selectedIds);
                if (! $prescribedIds || $prescribedIds !== $selectedIds) {
                    throw ValidationException::withMessages([
                        'subject_ids' => 'Regular enrollment requires every prescribed subject for your program, year and semester. Contact the Registrar for a reduced or different load.',
                    ]);
                }
            }

            $created = Enrollment::create([
                'user_id' => $user->id,
                'program_id' => $validated['program_id'],
                'year_level' => $validated['year_level'],
                'semester' => $term['semester'],
                'school_year' => $term['school_year'],
                'is_irregular' => $isIrregular,
                'subject_ids' => $validated['subject_ids'],
                'prescribed_subject_ids' => $prescribedIds,
                'original_cohort_id' => Enrollment::where('user_id', $user->id)->where('program_id', $validated['program_id'])
                    ->where('status', 'approved')->whereNotNull('original_cohort_id')->orderBy('id')->value('original_cohort_id'),
                'status' => 'pending',
                'is_paid' => false,
                // Irregular loads may proceed while the Registrar finalizes
                // sections; their COR shows TBA until an offering is recorded.
                'requires_section_assignment' => ! $isIrregular,
            ]);
            if (! $isIrregular) {
                app(EnrollmentSectionAssignmentService::class)->assignPublishedGroup($created);
            }

            return $created;
        }, 3);

        if (! $enrollment) {
            return redirect()->route('portal.dashboard')
                ->with('error', 'You already have an active enrollment for the current academic term.');
        }

        if ($enrollment->status === 'rejected' && $enrollment->is_paid) {
            if ($enrollment->replacementRequests()->where('status', 'reopen_requested')->exists()) {
                return redirect()->route('portal.enrollment.index')->with('info', 'Your paid resubmission is already awaiting Registrar review.');
            }

            return redirect()->route('portal.enrollment.rejected-subjects', $enrollment)
                ->with('info', 'Use your existing paid enrollment to choose available sections or approved equivalents. Your verified payment will be preserved for Registrar review.');
        }

        if ($enrollment->requires_section_assignment) {
            foreach (User::role(['registrar', 'admin'])->get() as $reviewer) {
                NotificationService::sendForEvent($reviewer, 'enrollment-sections-needed:'.$enrollment->id,
                    'Enrollment Needs Sections', $user->name.' needs section assignment before payment for enrollment #'.$enrollment->id.'.',
                    'info', route('registrar.enrollments.show', $enrollment));
            }
            NotificationService::sendUserUpdateSafely($user, 'enrollment-submitted:'.$enrollment->id,
                'Sections Needed', 'Your enrollment was received. The Registrar must assign your complete subject load before payment. Do not pay yet.',
                'info', route('portal.enrollment.index'), 'View enrollment status');

            return redirect()->route('portal.enrollment.index')
                ->with('success', 'Enrollment received. No complete published section is available for your selected load. Your subjects are unchanged. Wait for Registrar section assignment before paying.');
        }

        // Payment is the first review step; notify Cashiers when the request is submitted.
        foreach (User::role(['cashier', 'admin'])->get() as $cashier) {
            NotificationService::send(
                $cashier,
                'Enrollment Awaiting Payment',
                "{$user->name} submitted an enrollment for {$enrollment->program->name} (Year {$enrollment->year_level}) and is ready for payment.",
                'info',
                route('cashier.payments.show', $enrollment)
            );
        }

        NotificationService::sendUserUpdateSafely(
            $user,
            'enrollment-submitted:'.$enrollment->id,
            'Enrollment Submitted',
            "We received your enrollment for {$enrollment->program->name}. Pay the enrollment fee at the Cashier or submit GCash proof for verification before Registrar review.",
            'info',
            route('portal.enrollment.index'),
            'View enrollment status'
        );

        return redirect()->route('portal.enrollment.index')->with('success', 'Enrollment submitted. Please pay the fee; Registrar review begins after the Cashier verifies payment.');
    }

    private function paidEnrollmentForResubmission(int $userId, ?array $term): ?Enrollment
    {
        if (! $term) {
            return null;
        }

        $enrollments = Enrollment::where('user_id', $userId)
            ->where('school_year', $term['school_year'])->where('semester', $term['semester'])
            ->where('status', 'rejected')->where('is_paid', true)
            ->whereHas('payment', fn ($payment) => $payment->where('status', 'verified'))
            ->whereDoesntHave('payments', fn ($payment) => $payment->where('refund_status', 'refunded')
                ->orWhereNotNull('refunded_at')->orWhereNotNull('refunded_by')
                ->orWhereNotNull('refund_reference')->orWhereNotNull('refund_amount'))
            ->whereDoesntHave('replacementRequests', fn ($revision) => $revision
                ->whereIn('status', ['open', 'refund_requested', 'refunded']))
            ->get();

        if ($enrollments->count() !== 1) {
            return null;
        }
        $paidEnrollment = $enrollments->first();
        $activeEnrollments = Enrollment::where('user_id', $userId)->whereKeyNot($paidEnrollment->id)
            ->where('school_year', $term['school_year'])->where('semester', $term['semester'])
            ->whereIn('status', ['pending', 'approved'])->get();

        return $activeEnrollments->contains(fn ($active) => ! $active->isUnpaidResubmissionFor($paidEnrollment))
            ? null : $paidEnrollment;
    }

    /** Resolve the active term from Registrar-managed academic settings. */
    private function configuredAcademicTerm(array $academic): ?array
    {
        $schoolYear = trim((string) ($academic['current_school_year'] ?? ''));
        $semester = [
            '1st' => 1,
            '2nd' => 2,
            'Summer' => 3,
        ][(string) ($academic['current_semester'] ?? '')] ?? null;

        if ($schoolYear === '' || $semester === null) {
            return null;
        }

        return ['school_year' => $schoolYear, 'semester' => $semester];
    }

    public function chooseUnpaidSubjects(Enrollment $enrollment)
    {
        abort_unless((int) $enrollment->user_id === (int) Auth::id(), 403);
        abort_unless($enrollment->status === 'pending' && $enrollment->requires_section_assignment
            && ! $enrollment->is_paid && ! $enrollment->payments()->exists()
            && ! $enrollment->subjectOfferings()->exists(), 404);

        $subjects = CourseSubject::whereIn('id', $enrollment->subject_ids ?? [])->orderBy('subject_code')->get();
        $offerings = ClassSchedule::with('courseSubject')
            ->withCount(['enrollmentSelections as active_seats_count' => fn ($query) => $query
                ->whereHas('enrollment', fn ($enrollment) => $enrollment->whereIn('status', ['pending', 'approved']))])
            ->whereHas('courseSubject', fn ($query) => $query->where('program_id', $enrollment->program_id))
            ->where('school_year', $enrollment->school_year)->where('semester', $enrollment->semester)
            ->where('is_active', true)->whereNotNull('section_code')->where('capacity', '>', 0)
            ->orderBy('course_subject_id')->orderBy('section_code')->get()
            ->filter(fn ($offering) => $offering->active_seats_count < $offering->capacity)
            ->values();

        return view('student.enrollment.choose-subjects', compact('enrollment', 'subjects', 'offerings'));
    }

    public function saveUnpaidSubjects(Request $request, Enrollment $enrollment, EnrollmentSubjectReplacementService $replacementService)
    {
        abort_unless((int) $enrollment->user_id === (int) Auth::id(), 403);
        $validated = $request->validate([
            'offerings' => ['required', 'array', 'min:1'],
            'offerings.*' => ['required', 'integer', 'distinct', 'exists:class_schedules,id'],
            'confirm_change' => ['required', 'accepted'],
        ]);

        $changed = DB::transaction(function () use ($enrollment, $validated, $replacementService) {
            app(\App\Services\AdmissionEligibilityService::class)->lockForUser(Auth::id(), $enrollment->school_year, (int) $enrollment->semester, (int) $enrollment->program_id);
            User::whereKey(Auth::id())->lockForUpdate()->firstOrFail();
            $locked = Enrollment::whereKey($enrollment->id)->lockForUpdate()->firstOrFail();
            if ((int) $locked->user_id !== (int) Auth::id() || $locked->status !== 'pending'
                || ! $locked->requires_section_assignment || $locked->is_paid
                || $locked->payments()->exists() || $locked->subjectOfferings()->exists()) {
                abort(404);
            }
            $originalIds = collect($locked->subject_ids ?? [])->map(fn ($id) => (int) $id)->sort()->values()->all();
            $submittedIds = collect(array_keys($validated['offerings']))->map(fn ($id) => (int) $id)->sort()->values()->all();
            if ($originalIds !== $submittedIds) {
                throw ValidationException::withMessages(['offerings' => 'Choose one class for every selected subject.']);
            }
            $schedules = ClassSchedule::whereIn('id', array_values($validated['offerings']))
                ->orderBy('id')->lockForUpdate()->get()->keyBy('id');
            $choices = [];
            foreach ($validated['offerings'] as $originalId => $scheduleId) {
                $schedule = $schedules->get($scheduleId);
                if (! $schedule || ! $schedule->courseSubject
                    || (int) $schedule->courseSubject->program_id !== (int) $locked->program_id) {
                    throw ValidationException::withMessages(['offerings' => 'Choose classes from your recorded degree program.']);
                }
                $targetId = (int) $schedule->course_subject_id;
                if (isset($choices[$targetId])) {
                    throw ValidationException::withMessages(['offerings' => 'The revised load cannot contain the same subject twice.']);
                }
                $choices[$targetId] = (int) $scheduleId;
            }
            $before = $locked->subject_ids;
            $differentSubjects = collect(array_keys($choices))->sort()->values()->all() !== $originalIds;
            if (! $locked->is_irregular && ! $differentSubjects) {
                throw ValidationException::withMessages(['offerings' => 'Ask the Registrar to assign or reassign your complete Regular block. Your original cohort is prioritized.']);
            }
            $locked->subject_ids = array_keys($choices);
            $locked->is_irregular = (bool) $locked->is_irregular || $differentSubjects;
            $locked->save();
            $replacementService->validateApprovalLoad($locked, $choices);
            $locked->requires_section_assignment = false;
            $locked->save();
            AuditLog::create([
                'user_id' => Auth::id(), 'action' => 'enrollment.unpaid_subjects_revised',
                'description' => 'Student selected available classes for unpaid enrollment #'.$locked->id.'.',
                'metadata' => ['enrollment_id' => $locked->id, 'previous_subject_ids' => $before,
                    'subject_ids' => $locked->subject_ids, 'assignments' => $choices,
                    'is_irregular' => (bool) $locked->is_irregular],
            ]);

            return $locked;
        }, 3);

        foreach (User::role(['registrar', 'admin'])->get() as $reviewer) {
            NotificationService::sendForEvent($reviewer, 'enrollment-unpaid-revised:'.$changed->id,
                'Revised Subjects Awaiting Review', 'Student revised the unpaid subject load for enrollment #'.$changed->id.'.',
                'info', route('registrar.enrollments.show', $changed));
        }
        foreach (User::role(['cashier', 'admin'])->get() as $cashier) {
            NotificationService::sendForEvent($cashier, 'enrollment-ready-for-payment:'.$changed->id,
                'Enrollment Ready for Payment', 'Enrollment #'.$changed->id.' now has assigned subjects and sections.',
                'info', route('cashier.payments.show', $changed));
        }
        NotificationService::sendUserUpdateSafely($changed->user, 'enrollment-subjects-selected:'.$changed->id,
            'Subject Choices Saved', 'Your class selections were saved. Review your timetable and payment instructions.',
            'info', route('portal.enrollment.index'), 'View enrollment status');

        return redirect()->route('portal.enrollment.index')
            ->with('success', 'Your selected subjects and sections were saved. Review the timetable before payment. The Registrar will check the revised load before approval.');
    }

    public function chooseRejectedPaidSubjects(Enrollment $enrollment, EnrollmentSubjectReplacementService $replacementService)
    {
        abort_unless((int) $enrollment->user_id === (int) Auth::id(), 403);
        $payments = $enrollment->payments()->where('status', 'verified')->get();
        $unpaidResubmissions = Enrollment::where('user_id', $enrollment->user_id)->whereKeyNot($enrollment->id)
            ->where('school_year', $enrollment->school_year)->where('semester', $enrollment->semester)
            ->whereIn('status', ['pending', 'approved'])->get();
        abort_unless($enrollment->status === 'rejected' && $enrollment->is_paid && $payments->isNotEmpty()
            && $enrollment->payment?->isVerified()
            && ! $payments->contains(fn ($payment) => $payment->refund_status === 'refunded'
                || $payment->refunded_at !== null || $payment->refunded_by !== null
                || $payment->refund_reference !== null || $payment->refund_amount !== null)
            && ! $enrollment->replacementRequests()->whereIn('status', ['open', 'reopen_requested', 'refund_requested', 'refunded'])->exists()
            && ! $unpaidResubmissions->contains(fn ($active) => ! $active->isUnpaidResubmissionFor($enrollment)), 404);

        $enrollment->load('program');
        $subjects = CourseSubject::whereIn('id', $enrollment->subject_ids ?? [])->orderBy('subject_code')->get();
        $offerings = [];
        foreach ($subjects as $subject) {
            $item = new EnrollmentReplacementItem([
                'original_subject_id' => $subject->id,
                'original_schedule_id' => $enrollment->subjectOfferings()
                    ->where('curriculum_subject_id', $subject->id)->value('class_schedule_id'),
            ]);
            $item->setRelation('originalSubject', $subject);
            // Preview seats released only after the student confirms superseding these unpaid requests.
            $offerings[$subject->id] = $replacementService->eligibleOfferings($enrollment, $item, $unpaidResubmissions->modelKeys());
        }

        return view('student.enrollment.rejected-subjects', compact('enrollment', 'subjects', 'offerings', 'unpaidResubmissions'));
    }

    public function requestRejectedPaidSubjectChoices(Request $request, Enrollment $enrollment, EnrollmentSubjectReplacementService $replacementService)
    {
        abort_unless((int) $enrollment->user_id === (int) Auth::id(), 403);
        $validated = $request->validate([
            'affected_subject_ids' => ['required', 'array', 'min:1'],
            'affected_subject_ids.*' => ['required', 'integer', 'distinct', 'exists:course_subjects,id'],
            'replacements' => ['required', 'array', 'min:1'],
            'replacements.*' => ['required', 'integer', 'distinct', 'exists:class_schedules,id'],
            'reason' => ['required', 'string', 'min:10', 'max:2000'],
            'confirm_choices' => ['required', 'accepted'],
            'confirm_supersede' => ['sometimes', 'accepted'],
        ]);

        $case = DB::transaction(function () use ($enrollment, $validated, $replacementService) {
            app(\App\Services\AdmissionEligibilityService::class)->lockForUser(Auth::id(), $enrollment->school_year, (int) $enrollment->semester, (int) $enrollment->program_id);
            User::whereKey(Auth::id())->lockForUpdate()->firstOrFail();
            $locked = Enrollment::whereKey($enrollment->id)->lockForUpdate()->firstOrFail();
            $payments = Payment::where('enrollment_id', $locked->id)->orderBy('id')->lockForUpdate()->get();
            $unpaidResubmissions = Enrollment::where('user_id', $locked->user_id)->whereKeyNot($locked->id)
                ->where('school_year', $locked->school_year)->where('semester', $locked->semester)
                ->whereIn('status', ['pending', 'approved'])->orderBy('id')->lockForUpdate()->get();
            if ((int) $locked->user_id !== (int) Auth::id() || $locked->status !== 'rejected' || ! $locked->is_paid
                || ! $payments->last()?->isVerified()
                || $payments->contains(fn ($payment) => $payment->refund_status === 'refunded'
                    || $payment->refunded_at !== null || $payment->refunded_by !== null
                    || $payment->refund_reference !== null || $payment->refund_amount !== null)
                || $locked->replacementRequests()->whereIn('status', ['open', 'reopen_requested', 'refund_requested', 'refunded'])->lockForUpdate()->exists()
                || $unpaidResubmissions->contains(fn ($active) => ! $active->isUnpaidResubmissionFor($locked))) {
                throw ValidationException::withMessages([
                    'enrollment' => 'This paid rejection is no longer available for subject-choice review. Contact the Registrar and Cashier.',
                ]);
            }
            if ($unpaidResubmissions->isNotEmpty() && empty($validated['confirm_supersede'])) {
                throw ValidationException::withMessages([
                    'confirm_supersede' => 'Confirm that the unpaid request will be superseded by your existing paid enrollment.',
                ]);
            }

            $supersededRequests = $unpaidResubmissions->map(fn ($unpaid) => [
                'id' => $unpaid->id, 'status' => $unpaid->status, 'remarks' => $unpaid->remarks,
                'subject_ids' => $unpaid->subject_ids,
            ])->all();
            // Release duplicate unpaid holds in this transaction; invalid choices roll this back.
            foreach ($unpaidResubmissions as $unpaid) {
                $unpaid->update(['status' => 'rejected', 'remarks' => 'Superseded by student resubmission of paid enrollment #'.$locked->id.'.']);
            }

            $currentIds = collect($locked->subject_ids ?? [])->map(fn ($id) => (int) $id)->sort()->values();
            $affectedIds = collect($validated['affected_subject_ids'])->map(fn ($id) => (int) $id)->unique()->sort()->values();
            $replacementIds = collect(array_keys($validated['replacements']))->map(fn ($id) => (int) $id)->unique()->sort()->values();
            if ($currentIds->intersect($affectedIds)->count() !== $affectedIds->count()
                || $replacementIds->all() !== $affectedIds->all()) {
                throw ValidationException::withMessages([
                    'affected_subject_ids' => 'Choose one available class for each subject you are replacing.',
                ]);
            }

            $subjects = CourseSubject::whereIn('id', $affectedIds)->where('program_id', $locked->program_id)->get()->keyBy('id');
            if ($subjects->count() !== $affectedIds->count()) {
                throw ValidationException::withMessages(['affected_subject_ids' => 'Only subjects in your official program can be replaced.']);
            }
            $scheduleIds = array_map('intval', array_values($validated['replacements']));
            $schedules = ClassSchedule::whereIn('id', $scheduleIds)->orderBy('id')->lockForUpdate()->with('courseSubject')->get()->keyBy('id');
            if ($schedules->count() !== count($scheduleIds)) {
                throw ValidationException::withMessages(['replacements' => 'Refresh the page and choose available classes again.']);
            }

            $items = [];
            $selected = [];
            $targetIds = [];
            foreach ($affectedIds as $subjectId) {
                $schedule = $schedules->get((int) $validated['replacements'][$subjectId]);
                $original = $subjects->get($subjectId);
                $oldScheduleId = $locked->subjectOfferings()->where('curriculum_subject_id', $subjectId)->value('class_schedule_id');
                $item = new EnrollmentReplacementItem(['original_subject_id' => $subjectId, 'original_schedule_id' => $oldScheduleId]);
                $item->setRelation('originalSubject', $original);
                if (! $schedule) {
                    throw ValidationException::withMessages(['replacements' => 'Choose an available section of the same subject or an approved equivalent.']);
                }
                $replacementService->assertOfferingEligible($locked, $item, $schedule);
                if (in_array((int) $schedule->course_subject_id, $targetIds, true)) {
                    throw ValidationException::withMessages(['replacements' => 'The revised load cannot contain the same subject twice.']);
                }
                $replacementService->assertCapacityAvailable($schedule, $locked);
                $selected[] = $schedule;
                $targetIds[] = (int) $schedule->course_subject_id;
                $items[] = ['original_subject_id' => $subjectId, 'original_schedule_id' => $oldScheduleId, 'schedule' => $schedule, 'equivalency' => $replacementService->equivalencyFor($original, $schedule->courseSubject)];
            }

            $unaffectedIds = $currentIds->diff($affectedIds)->all();
            if (array_intersect($targetIds, $unaffectedIds)) {
                throw ValidationException::withMessages(['replacements' => 'A replacement duplicates a subject that remains in your load.']);
            }
            $replacementService->assertNoScheduleConflicts($locked, $selected, $affectedIds->all());

            $case = EnrollmentReplacementRequest::create([
                'enrollment_id' => $locked->id,
                'requested_by' => Auth::id(),
                'status' => 'reopen_requested',
                'reason' => trim($validated['reason']),
                'baseline_is_irregular' => (bool) $locked->is_irregular,
            ]);
            foreach ($items as $item) {
                $case->items()->create([
                    'original_subject_id' => $item['original_subject_id'],
                    'original_schedule_id' => $item['original_schedule_id'],
                    'selected_schedule_id' => $item['schedule']->id,
                    'equivalency_id' => $item['equivalency']?->id,
                ]);
            }

            AuditLog::create([
                'user_id' => Auth::id(), 'action' => 'enrollment.rejected_subject_choices_requested',
                'description' => 'Student proposed subject replacements for paid enrollment #'.$locked->id.'.',
                'metadata' => ['enrollment_id' => $locked->id, 'replacement_request_id' => $case->id,
                    'original_subject_ids' => $currentIds->all(), 'affected_subject_ids' => $affectedIds->all(),
                    'superseded_unpaid_enrollment_ids' => $unpaidResubmissions->modelKeys(),
                    'superseded_unpaid_enrollments' => $supersededRequests,
                    'replacement_schedule_ids' => $scheduleIds, 'refund_statuses_unchanged' => true],
            ]);

            return $case->load('enrollment.user');
        }, 3);

        foreach (User::role(['registrar', 'admin'])->get() as $registrar) {
            NotificationService::sendForEvent($registrar, 'enrollment-replacement-choice-requested:'.$case->id,
                'Paid Subject Replacement Needs Review', $case->enrollment->user->name.' proposed available subject replacements for paid enrollment #'.$case->enrollment_id.'.',
                'warning', route('registrar.enrollments.show', $case->enrollment));
        }
        foreach (User::role('cashier')->get() as $cashier) {
            NotificationService::sendForEvent($cashier, 'enrollment-replacement-choice-cashier-review:'.$case->id,
                'Refund Status Check Needed', 'Confirm whether a refund was issued for paid enrollment #'.$case->enrollment_id.' before the Registrar applies the student’s proposed subject choices.',
                'warning', route('cashier.payments.show', $case->enrollment));
        }
        NotificationService::sendUserUpdateSafely($case->enrollment->user, 'enrollment-replacement-choice-requested:'.$case->id,
            'Replacement Choices Submitted', 'Your paid resubmission was sent to the Registrar for subject review. Your original verified payment remains attached; no additional payment is needed.',
            'info', route('portal.enrollment.index'), 'View enrollment status');

        return redirect()->route('portal.enrollment.index')->with('success', 'Your paid resubmission was sent directly to Registrar review. Your verified payment is preserved; no additional payment is needed.');
    }

    public function showReplacement(
        Enrollment $enrollment,
        EnrollmentSubjectReplacementService $replacementService
    ) {
        abort_unless((int) $enrollment->user_id === (int) Auth::id(), 403);
        $enrollment->load([
            'program',
            'payment',
            'replacementRequests.items.originalSubject',
            'replacementRequests.items.originalSchedule',
            'replacementRequests.items.selectedSchedule.courseSubject.program',
            'replacementRequests.items.selectedSchedule.hostingProgram',
        ]);
        $replacementRequest = $enrollment->replacementRequests
            ->where('status', 'open')
            ->sortByDesc('id')
            ->first();

        abort_unless(
            $enrollment->status === 'pending'
                && $enrollment->is_paid
                && $enrollment->payments()->where('status', 'verified')->exists()
                && $replacementRequest,
            404
        );

        $replacementOptions = collect();
        $capacityReconciliationRequired = [];
        foreach ($replacementRequest->items as $item) {
            $replacementOptions[$item->id] = $replacementService->eligibleOfferings($enrollment, $item);
            $capacityReconciliationRequired[$item->id] = $replacementService
                ->requiresCapacityReconciliation($enrollment, $item);
        }
        $retainedIrregular = (bool) ($replacementRequest->baseline_is_irregular ?? $enrollment->is_irregular)
            || $replacementService->enrollmentRequiresIrregular($enrollment, $replacementRequest->items->pluck('original_subject_id')->all());

        return view('student.enrollment.revise', compact(
            'enrollment',
            'replacementRequest',
            'replacementOptions',
            'capacityReconciliationRequired',
            'retainedIrregular'
        ));
    }

    public function submitReplacement(
        Request $request,
        Enrollment $enrollment,
        EnrollmentSubjectReplacementService $replacementService
    ) {
        abort_unless((int) $enrollment->user_id === (int) Auth::id(), 403);
        $validated = $request->validate([
            'replacements' => ['required', 'array', 'min:1'],
            'replacements.*' => ['required', 'integer', 'distinct', 'exists:class_schedules,id'],
            'confirm_revision' => ['required', 'accepted'],
        ]);

        $case = DB::transaction(function () use ($enrollment, $validated, $replacementService) {
            app(\App\Services\AdmissionEligibilityService::class)->lockForUser(Auth::id(), $enrollment->school_year, (int) $enrollment->semester, (int) $enrollment->program_id);
            User::whereKey(Auth::id())->lockForUpdate()->firstOrFail();
            $lockedEnrollment = Enrollment::whereKey($enrollment->id)->lockForUpdate()->firstOrFail();
            if ((int) $lockedEnrollment->user_id !== (int) Auth::id()
                || $lockedEnrollment->status !== 'pending'
                || ! $lockedEnrollment->is_paid
                || ! $lockedEnrollment->payments()->where('status', 'verified')->exists()) {
                abort(404);
            }

            $replacementRequest = EnrollmentReplacementRequest::where('enrollment_id', $lockedEnrollment->id)
                ->where('status', 'open')
                ->lockForUpdate()
                ->with('items.originalSubject')
                ->latest('id')
                ->firstOrFail();

            $items = $replacementRequest->items->keyBy('id');
            $submitted = collect($validated['replacements'])->mapWithKeys(
                fn ($scheduleId, $itemId) => [(int) $itemId => (int) $scheduleId]
            );
            if ($submitted->keys()->sort()->values()->all() !== $items->keys()->map(fn ($id) => (int) $id)->sort()->values()->all()) {
                throw ValidationException::withMessages([
                    'replacements' => 'Choose one eligible section for each subject the Registrar identified.',
                ]);
            }

            $lockedSchedules = ClassSchedule::whereIn('id', $submitted->values())
                ->orderBy('id')
                ->lockForUpdate()
                ->get()
                ->keyBy('id');
            $selectedSchedules = [];
            $selectedSchedulesByItem = [];
            $targetSubjectIds = [];
            foreach ($items as $item) {
                $schedule = $lockedSchedules->get($submitted[$item->id]);
                if (! $schedule) {
                    throw ValidationException::withMessages([
                        'replacements' => 'One of the selected class sections is no longer available.',
                    ]);
                }

                $replacementService->assertOfferingEligible(
                    $lockedEnrollment,
                    $item,
                    $schedule
                );
                $selectedSchedules[] = $schedule;
                $selectedSchedulesByItem[$item->id] = $schedule;
                $targetSubjectIds[] = (int) $schedule->course_subject_id;
            }

            $unaffectedSubjectIds = collect($lockedEnrollment->subject_ids ?? [])
                ->map(fn ($id) => (int) $id)
                ->diff($items->pluck('original_subject_id')->map(fn ($id) => (int) $id));
            $unaffectedAssignments = $lockedEnrollment->subjectOfferings()
                ->whereIn('curriculum_subject_id', $unaffectedSubjectIds)
                ->with('classSchedule')
                ->get()->keyBy('curriculum_subject_id');
            $finalSubjectIds = $unaffectedSubjectIds->map(fn ($id) => (int) ($unaffectedAssignments->get($id)?->classSchedule?->course_subject_id ?? $id))
                ->merge($targetSubjectIds)->all();
            if (count($finalSubjectIds) !== count(array_unique($finalSubjectIds))) {
                throw ValidationException::withMessages([
                    'replacements' => 'The revised load cannot contain the same class subject more than once.',
                ]);
            }

            $replacementService->assertNoScheduleConflicts(
                $lockedEnrollment,
                $selectedSchedules,
                $items->pluck('original_subject_id')->all()
            );

            foreach ($items as $item) {
                $schedule = $selectedSchedulesByItem[$item->id];
                $equivalency = $replacementService->equivalencyFor(
                    $item->originalSubject,
                    $schedule->courseSubject
                );

                $item->update([
                    'selected_schedule_id' => $schedule->id,
                    'equivalency_id' => $equivalency?->id,
                ]);
                $lockedEnrollment->subjectOfferings()->updateOrCreate(
                    ['curriculum_subject_id' => $item->original_subject_id],
                    ['class_schedule_id' => $schedule->id]
                );
            }

            $baselineIsIrregular = $replacementRequest->baseline_is_irregular
                ?? (bool) $lockedEnrollment->is_irregular;
            $lockedEnrollment->update([
                'is_irregular' => (bool) $baselineIsIrregular
                    || $replacementService->enrollmentRequiresIrregular($lockedEnrollment),
            ]);

            $replacementRequest->update([
                'status' => 'submitted',
                'submitted_at' => now(),
            ]);

            return $replacementRequest->fresh(['enrollment.user', 'items.originalSubject']);
        }, 3);

        foreach (User::role(['registrar', 'admin'])->get() as $registrar) {
            NotificationService::sendForEvent(
                $registrar,
                'enrollment-revision-submitted:'.$case->id,
                'Revised Enrollment Awaiting Review',
                $case->enrollment->user->name.' resubmitted enrollment #'.$case->enrollment_id.' for Registrar review.',
                'info',
                route('registrar.enrollments.show', $case->enrollment)
            );
        }

        NotificationService::sendUserUpdateSafely(
            $case->enrollment->user,
            'enrollment-revision-submitted:'.$case->id,
            'Revised Enrollment Submitted',
            'Your revised subject selections were submitted to the Registrar. Your verified payment remains on the original enrollment.',
            'info',
            route('portal.enrollment.index'),
            'View enrollment status'
        );

        return redirect()->route('portal.enrollment.index')
            ->with('success', 'Revised enrollment submitted for Registrar review. No new enrollment or payment was created.');
    }

    public function requestEnrollmentRefund(Request $request, EnrollmentReplacementRequest $replacementRequest)
    {
        $validated = $request->validate([
            'reason' => ['required', 'string', 'min:5', 'max:1000'],
            'confirm_refund' => ['required', 'accepted'],
        ]);

        abort_unless(
            (int) $replacementRequest->enrollment()->value('user_id') === (int) Auth::id(),
            403
        );

        $case = DB::transaction(function () use ($replacementRequest, $validated) {
            $lockedEnrollment = Enrollment::whereKey($replacementRequest->enrollment_id)
                ->lockForUpdate()
                ->firstOrFail();
            $lockedCase = EnrollmentReplacementRequest::whereKey($replacementRequest->id)
                ->lockForUpdate()
                ->firstOrFail();

            if ((int) $lockedEnrollment->user_id !== (int) Auth::id()
                || $lockedEnrollment->status !== 'pending'
                || ! $lockedEnrollment->is_paid
                || $lockedCase->status !== 'open') {
                throw ValidationException::withMessages([
                    'reason' => 'This enrollment is no longer eligible for a refund request.',
                ]);
            }

            $payments = Payment::where('enrollment_id', $lockedEnrollment->id)
                ->where('status', 'verified')
                ->lockForUpdate()
                ->get();
            if ($payments->isEmpty() || $payments->contains(fn ($payment) => $payment->refund_status !== 'not_required')) {
                throw ValidationException::withMessages([
                    'reason' => 'The verified payment is missing or already has a refund request.',
                ]);
            }

            foreach ($payments as $payment) {
                $payment->update(['refund_status' => 'pending']);
            }

            $lockedEnrollment->update([
                'status' => 'rejected',
                'remarks' => 'Student requested a refund: '.trim($validated['reason']),
            ]);
            $lockedCase->update([
                'status' => 'refund_requested',
                'student_reason' => trim($validated['reason']),
            ]);

            return $lockedCase->fresh(['enrollment.user']);
        });

        foreach (User::role('cashier')->get() as $cashier) {
            NotificationService::sendForEvent(
                $cashier,
                'enrollment-refund-requested:'.$case->id,
                'Enrollment Refund Requested',
                $case->enrollment->user->name.' requested refund follow-up for enrollment #'.$case->enrollment_id.'. Verify the original payment before recording reconciliation.',
                'warning',
                route('cashier.payments.show', $case->enrollment)
            );
        }

        NotificationService::sendUserUpdateSafely(
            $case->enrollment->user,
            'enrollment-refund-requested:'.$case->id,
            'Refund Request Sent',
            'Your refund request was sent to the Cashier. The original verified payment remains in your history and is pending reconciliation.',
            'info',
            route('portal.enrollment.index'),
            'View enrollment status'
        );

        return redirect()->route('portal.enrollment.index')
            ->with('success', 'Refund request sent to the Cashier. It is not marked complete until the Cashier records the actual refund.');
    }

    // ── submitGcash() — NEW ────────────────────────────────────────

    public function submitGcash(Request $request, Enrollment $enrollment)
    {
        // Ownership check
        if ($enrollment->user_id !== Auth::id()) {
            abort(403);
        }

        $validated = $request->validate([
            'reference_number' => ['required', 'string', 'max:255'],
            'proof_of_payment' => [
                'required',
                'file',
                'mimes:jpg,jpeg,png,pdf',
                'max:5120', // 5 MB
            ],
        ]);

        // Lock the enrollment so GCash and walk-in submissions serialize against
        // the same authoritative payment state. A rejected attempt may be retried.
        $proofPath = null;
        try {
            $result = DB::transaction(function () use ($enrollment, $request, $validated, &$proofPath) {
                app(\App\Services\AdmissionEligibilityService::class)->lockForUser(Auth::id(), $enrollment->school_year, (int) $enrollment->semester, (int) $enrollment->program_id);
                User::whereKey(Auth::id())->lockForUpdate()->firstOrFail();
                $lockedEnrollment = Enrollment::whereKey($enrollment->id)->lockForUpdate()->firstOrFail();

                if (! in_array($lockedEnrollment->status, ['pending', 'approved'], true)) {
                    return 'not_payable';
                }
                if ($lockedEnrollment->requires_section_assignment) {
                    return 'sections_needed';
                }
                if ($lockedEnrollment->is_paid) {
                    return 'paid';
                }
                if (Payment::unresolvedRefundsForTerm($lockedEnrollment)->exists()) {
                    return 'refund_unresolved';
                }
                if (Payment::outstandingForTerm($lockedEnrollment)->exists()) {
                    return 'prior_payment';
                }

                $attempts = Payment::where('enrollment_id', $lockedEnrollment->id)
                    ->lockForUpdate()
                    ->get();
                if ($attempts->contains('status', 'verified')) {
                    return 'verified';
                }
                if ($attempts->contains('status', 'pending')) {
                    return 'pending';
                }

                $proofPath = $request->file('proof_of_payment')->store('payment-proofs', 'local');
                $payment = Payment::create([
                    'enrollment_id' => $lockedEnrollment->id,
                    'payment_method' => 'gcash',
                    'reference_number' => $validated['reference_number'],
                    'proof_of_payment' => $proofPath,
                    'status' => 'pending',
                    'processed_by' => null,
                    'verified_by' => null,
                    'verified_at' => null,
                    'amount' => Setting::get('enrollment_fee', 500),
                    'receipt_no' => null,
                    'paid_at' => null,
                ]);

                foreach (User::role('cashier')->get() as $cashier) {
                    NotificationService::sendForEvent(
                        $cashier,
                        'enrollment-gcash-payment-pending:'.$payment->id,
                        'New GCash Payment Pending Verification',
                        "A GCash payment has been submitted for Enrollment #{$lockedEnrollment->id} and is awaiting your review.",
                        'info',
                        route('cashier.payments.show', $lockedEnrollment)
                    );
                }

                return $payment;
            });
        } catch (\Throwable $exception) {
            if ($proofPath) {
                Storage::disk('local')->delete($proofPath);
            }
            throw $exception;
        }

        if (is_string($result)) {
            $message = [
                'not_payable' => 'This enrollment is not eligible for payment.',
                'sections_needed' => 'Wait for Registrar section assignment before paying. No payment proof was saved.',
                'paid' => 'This enrollment has already been paid.',
                'refund_unresolved' => 'A previous verified payment for this academic term has not been refunded. Contact the Cashier; no new payment can be made until the refund is confirmed.',
                'prior_payment' => 'Another payment for this academic term is already pending or verified. Contact the Cashier to resolve it before paying again.',
                'verified' => 'A verified payment already exists for this enrollment. Contact the Cashier if the records do not match.',
                'pending' => 'You already have a payment pending verification. Please wait for the Cashier to review it.',
            ][$result];

            return back()->with('error', $message);
        }

        NotificationService::sendUserUpdateSafely(
            Auth::user(),
            'enrollment-payment-proof-submitted:'.$result->id,
            'GCash Proof Received',
            'We received your GCash payment proof. The Cashier will review it shortly.',
            'info',
            route('portal.enrollment.payment-info', $enrollment),
            'View payment status'
        );

        return redirect()->route('portal.enrollment.payment-info', $enrollment)->with('success', 'GCash proof submitted.');
    }

    // ── viewProof() — NEW (student viewing their own proof) ────────

    public function viewProof(Payment $payment)
    {
        if ($payment->enrollment->user_id !== Auth::id()) {
            abort(403);
        }

        if (! $payment->proof_of_payment || ! Storage::disk('local')->exists($payment->proof_of_payment)) {
            abort(404);
        }

        return PrivateFilePreview::respond(
            request(),
            Storage::disk('local')->path($payment->proof_of_payment),
            'Payment proof',
            route('portal.enrollment.payment-info', $payment->enrollment),
            basename($payment->proof_of_payment)
        );
    }

    // ── showGcashQr() — NEW (shared institutional QR, auth-only) ──

    public function showGcashQr(Request $request)
    {
        $path = Setting::get('gcash_qr_path');

        if (! $path || ! Storage::disk('local')->exists($path)) {
            abort(404, 'GCash QR code not yet configured. Please contact the Registrar.');
        }

        $absolutePath = Storage::disk('local')->path($path);

        if ($request->boolean('download')) {
            $extension = pathinfo($absolutePath, PATHINFO_EXTENSION) ?: 'png';

            return response()->download($absolutePath, 'DTC-GCash-QR.'.$extension);
        }

        return response()->file($absolutePath);
    }

    // ── getSubjects() — regular mode unchanged; new grouped "all" mode ──

    public function getSubjects(Request $request, Program $program)
    {
        // Irregular mode: return every subject in this program, grouped by
        // year_level + semester, so the student can pick across groups in
        // a single enrollment. Program scoping still applies — a student
        // can never see or select another program's subjects.
        if ($request->query('mode') === 'all') {
            $subjects = CourseSubject::where('program_id', $program->id)
                ->orderBy('year_level')
                ->orderBy('semester')
                ->orderBy('subject_code')
                ->get(['id', 'subject_code', 'subject_name', 'units', 'year_level', 'semester']);

            $grouped = $subjects->groupBy(function ($s) {
                return $s->year_level.'|'.$s->semester;
            })->map(function ($group, $key) {
                [$year, $sem] = explode('|', $key);

                return [
                    'year_level' => (int) $year,
                    'semester' => (int) $sem,
                    'subjects' => $group->values(),
                ];
            })->values();

            return response()->json($grouped);
        }

        // ── Regular mode — unchanged ────────────────────────────────────
        $validated = $request->validate([
            'year_level' => ['required', 'integer', 'min:1', 'max:5'],
            'semester' => ['required'],
        ]);

        $subjects = CourseSubject::where('program_id', $program->id)
            ->where('year_level', $validated['year_level'])
            ->where('semester', $validated['semester'])
            ->orderBy('subject_code')
            ->get(['id', 'subject_code', 'subject_name']);

        return response()->json($subjects);
    }

    // ── paymentInfo() — unchanged signature, view gains new data ──

    public function paymentInfo(Request $request, Enrollment $enrollment)
    {
        if ($enrollment->user_id !== Auth::id()) {
            abort(403);
        }

        $enrollment->load('program', 'payment');

        $gcashNumber = Setting::get('gcash_number');
        $gcashName = Setting::get('gcash_name');
        $gcashQrReady = Setting::get('gcash_qr_path') && Storage::disk('local')->exists(Setting::get('gcash_qr_path'));
        $fee = Setting::get('enrollment_fee', 500);

        // Latest payment (could be pending/rejected/verified)
        $latestPayment = Payment::where('enrollment_id', $enrollment->id)
            ->latest()
            ->first();
        $verifiedPayments = Payment::where('enrollment_id', $enrollment->id)
            ->where('status', 'verified')
            ->get(['refund_status']);
        $refundFullyConfirmed = $verifiedPayments->isNotEmpty()
            && $verifiedPayments->every(fn ($verifiedPayment) => $verifiedPayment->refund_status === 'refunded');
        $hasReplacementCase = $enrollment->replacementRequests()
            ->whereIn('status', ['open', 'reopen_requested', 'refund_requested', 'refunded'])->exists();
        $pendingPaidResubmission = $enrollment->is_paid && $latestPayment?->isVerified()
            && ! $latestPayment->refundIsComplete()
            && $enrollment->replacementRequests()->where('status', 'reopen_requested')->exists();
        $hasActiveTermEnrollment = Enrollment::where('user_id', $enrollment->user_id)
            ->where('id', '!=', $enrollment->id)
            ->where('school_year', $enrollment->school_year)
            ->where('semester', $enrollment->semester)
            ->whereIn('status', ['pending', 'approved'])->exists();
        $canSubmitAnotherEnrollment = $enrollment->status === 'rejected' && $enrollment->is_paid
            && ($refundFullyConfirmed || ! $hasReplacementCase) && ! $hasActiveTermEnrollment;
        $hasRecordedRefund = Payment::where('enrollment_id', $enrollment->id)
            ->where(fn ($payments) => $payments->where('refund_status', 'refunded')->orWhereNotNull('refunded_at')
                ->orWhereNotNull('refunded_by')->orWhereNotNull('refund_reference')->orWhereNotNull('refund_amount'))
            ->exists();
        $canProposeRejectedChoices = $enrollment->status === 'rejected' && $enrollment->is_paid
            && $latestPayment?->isVerified() && ! $hasRecordedRefund && ! $hasReplacementCase
            && ! $hasActiveTermEnrollment;
        $outstandingTermPayments = Payment::outstandingForTerm($enrollment)
            ->with('enrollment')
            ->latest()
            ->get();
        $paidEnrollmentToResume = $this->paidEnrollmentForResubmission($enrollment->user_id, [
            'school_year' => $enrollment->school_year, 'semester' => $enrollment->semester,
        ]);
        if (! $paidEnrollmentToResume || ! $enrollment->isUnpaidResubmissionFor($paidEnrollmentToResume)
            || $paidEnrollmentToResume->replacementRequests()->where('status', 'reopen_requested')->exists()) {
            $paidEnrollmentToResume = null;
        }

        return view('student.enrollment.payment', compact(
            'enrollment',
            'gcashNumber',
            'gcashName',
            'gcashQrReady',
            'fee',
            'latestPayment',
            'outstandingTermPayments',
            'refundFullyConfirmed',
            'canSubmitAnotherEnrollment',
            'canProposeRejectedChoices',
            'paidEnrollmentToResume',
            'pendingPaidResubmission'
        ));
    }
}
