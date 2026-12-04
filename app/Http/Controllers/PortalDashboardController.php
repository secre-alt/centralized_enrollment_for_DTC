<?php

namespace App\Http\Controllers;

use App\Models\Application;
use App\Models\Appointment;
use App\Models\CourseSubject;
use App\Models\DocumentRequest;
use App\Models\Enrollment;
use App\Models\Setting;
use App\Models\UserNotification;
use Illuminate\Support\Facades\Auth;
use Carbon\Carbon;

class PortalDashboardController extends Controller
{
    public function index()
    {
        $user = Auth::user();

        if ($user->hasRole('new_applicant')) {
            return $this->newApplicantDashboard($user);
        }

        if ($user->hasRole('alumni')) {
            return $this->alumniDashboard($user);
        }

        return $this->studentDashboard($user);
    }

    private function newApplicantDashboard($user)
    {
        $application = Application::where('user_id', $user->id)
            ->with(['program', 'reviewer'])
            ->withCount('documents')
            ->latest()
            ->first();

        $currentSchoolYear = Setting::get('current_school_year');
        $currentSemester = Setting::get('current_semester');
        $semesterNumbers = ['1st' => 1, '2nd' => 2, 'Summer' => 3];
        $hasConfiguredTerm = $currentSchoolYear && isset($semesterNumbers[$currentSemester]);

        $enrollment = Enrollment::where('user_id', $user->id)
            ->with(['payment', 'replacementRequests'])
            ->withExists(['replacementRequests as has_paid_resubmission' => fn ($revision) => $revision->where('status', 'reopen_requested')
                ->whereHas('enrollment.payment', fn ($payment) => $payment->where('status', 'verified')->where('refund_status', '!=', 'refunded'))])
            ->when($hasConfiguredTerm, fn ($query) => $query
                ->where('school_year', $currentSchoolYear)
                ->where('semester', $semesterNumbers[$currentSemester])
                ->orderByDesc('has_paid_resubmission')
                ->orderByRaw("CASE WHEN status IN ('pending', 'approved') THEN 1 ELSE 0 END DESC"))
            ->latest()
            ->first();

        $unreadCount = $user->unreadNotificationsCount();

        $announcements = UserNotification::where('user_id', $user->id)
            ->latest()->take(3)->get();

        $fee = Setting::get('enrollment_fee', 500);
        $nextStep = $this->getNewApplicantNextStep($application, $enrollment, $fee);

        return view('portal.new-applicant.dashboard', compact(
            'application', 'enrollment', 'unreadCount', 'announcements', 'nextStep', 'fee'
        ));
    }

    private function getNewApplicantNextStep($application, $enrollment, $fee): array
    {
        if (! $application) {
            return [
                'label' => 'No Approved Application Found',
                'desc'  => 'Please contact the Registrar\'s Office if you believe this is an error.',
                'url'   => null,
                'icon'  => 'alert-triangle',
            ];
        }

        if ($application->status !== 'approved') {
            if ($application->status === 'revision_required') {
                return [
                    'label' => 'Review Required Corrections',
                    'desc'  => 'Review the Registrar\'s remarks in your application and follow the provided guidance.',
                    'url'   => route('portal.application.show'),
                    'icon'  => 'alert-triangle',
                ];
            }

            if ($application->status === 'rejected') {
                return [
                    'label' => 'Review Application Decision',
                    'desc'  => 'Read the Registrar\'s decision and remarks. Contact the Registrar\'s Office if you need guidance.',
                    'url'   => route('portal.application.show'),
                    'icon'  => 'file-text',
                ];
            }

            return [
                'label' => 'Await Registrar Review',
                'desc'  => 'Your pre-enrollment application is awaiting a decision. Check its status for updates.',
                'url'   => route('portal.application.show'),
                'icon'  => 'hourglass',
            ];
        }

        if (! $enrollment) {
            return [
                'label' => 'Proceed to Official Enrollment',
                'desc'  => 'Your pre-enrollment application is approved. Complete your official enrollment to continue.',
                'url'   => route('portal.enrollment.create'),
                'icon'  => 'arrow-right',
            ];
        }

        if ($enrollment->status === 'pending') {
            if ($enrollment->requires_section_assignment) {
                return ['label' => 'Wait for Section Assignment',
                    'desc' => 'The Registrar must assign your full subject load before payment. Do not pay yet.',
                    'url' => route('portal.enrollment.index'), 'icon' => 'calendar'];
            }
            if ($enrollment->is_paid) {
                $replacementRequest = $enrollment->replacementRequests
                    ->where('status', 'open')
                    ->sortByDesc('id')
                    ->first();
                if ($replacementRequest) {
                    return [
                        'label' => 'Subject Replacement Required',
                        'desc' => $replacementRequest->reason.' Your verified payment remains attached.',
                        'url' => route('portal.enrollment.revise', $enrollment),
                        'icon' => 'rotate-ccw',
                    ];
                }

                return [
                    'label' => 'Wait for Registrar Approval',
                    'desc'  => 'Your payment is confirmed and the Registrar is reviewing your selected subjects.',
                    'url'   => route('portal.enrollment.index'),
                    'icon'  => 'hourglass',
                ];
            }

            if ($enrollment->payment && $enrollment->payment->status === 'pending') {
                return [
                    'label' => 'Wait for Payment Verification',
                    'desc'  => 'The Cashier is reviewing your submitted payment proof.',
                    'url'   => route('portal.enrollment.index'),
                    'icon'  => 'hourglass',
                ];
            }

            if ($enrollment->payment && $enrollment->payment->status === 'rejected') {
                return [
                    'label' => 'Submit Corrected Payment Proof',
                    'desc' => 'Review the Cashier’s feedback and submit corrected proof.',
                    'url' => route('portal.enrollment.payment-info', $enrollment),
                    'icon' => 'rotate-ccw',
                    'isPayment' => true,
                ];
            }

            return [
                'label' => 'Proceed to Payment',
                'desc' => 'Pay the enrollment fee at the Cashier or submit GCash proof before Registrar review.',
                'url' => route('portal.enrollment.payment-info', $enrollment),
                'icon' => 'banknote',
                'isPayment' => true,
            ];
        }

        if ($enrollment->status === 'rejected') {
            $refundRequest = $enrollment->replacementRequests
                ->sortByDesc('id')
                ->first();
            if ($enrollment->is_paid && $enrollment->has_paid_resubmission) {
                return ['label' => 'Await Registrar Review',
                    'desc' => 'Your revised subject choices are with the Registrar. Your original payment is verified; no additional payment is needed.',
                    'url' => route('portal.enrollment.index'), 'icon' => 'hourglass'];
            }
            if ($refundRequest?->status === 'refund_requested') {
                return [
                    'label' => 'Refund Pending Cashier Reconciliation',
                    'desc' => 'Your original verified payment is preserved. The Cashier must confirm the actual refund.',
                    'url' => route('portal.enrollment.index'),
                    'icon' => 'hourglass',
                ];
            }
            if ($refundRequest?->status === 'refunded') {
                return [
                    'label' => 'Refund Confirmed',
                    'desc' => 'The Cashier recorded the full refund. Your original payment receipt remains in your history.',
                    'url' => route('portal.enrollment.index'),
                    'icon' => 'check-circle',
                ];
            }

            return $enrollment->is_paid
                ? [
                    'label' => 'Contact Cashier for Refund',
                    'desc' => 'The Registrar rejected this paid enrollment. Refunds are handled outside this system.',
                    'url' => route('portal.enrollment.index'),
                    'icon' => 'circle-alert',
                ]
                : [
                    'label' => 'Correct and Resubmit',
                    'desc' => 'Review the Registrar’s feedback and update your enrollment.',
                    'url' => route('portal.enrollment.create'),
                    'icon' => 'rotate-ccw',
                ];
        }

        if ($enrollment->status === 'approved' && ! $enrollment->is_paid) {
            if ($enrollment->payment && $enrollment->payment->status === 'pending') {
                return [
                    'label' => 'Wait for Payment Verification',
                    'desc'  => 'The Cashier is reviewing your submitted payment proof.',
                    'url'   => route('portal.enrollment.index'),
                    'icon'  => 'hourglass',
                ];
            }

            if ($enrollment->payment && $enrollment->payment->status === 'rejected') {
                return [
                    'label'     => 'Submit Corrected Payment Proof',
                    'desc'      => 'Review the Cashier\'s feedback and upload a corrected proof.',
                    'url'       => route('portal.enrollment.payment-info', $enrollment),
                    'icon'      => 'rotate-ccw',
                    'isPayment' => true,
                ];
            }

            return [
                'label'     => 'Proceed to Payment',
                'desc'      => 'Your official enrollment is approved. Pay the ₱' . number_format($fee, 2) . ' fee at the Cashier\'s Office.',
                'url'       => route('portal.enrollment.payment-info', $enrollment),
                'icon'      => 'banknote',
                'isPayment' => true,
            ];
        }

        if ($enrollment->is_paid) {
            return [
                'label' => 'Enrollment Completed',
                'desc'  => 'Congratulations! Your official enrollment is complete and paid.',
                'url'   => route('portal.enrollment.index'),
                'icon'  => 'check-circle',
            ];
        }

        return [
            'label' => 'View Enrollment Status',
            'desc'  => 'Check the current status of your official enrollment.',
            'url'   => route('portal.enrollment.index'),
            'icon'  => 'list',
        ];
    }

    private function alumniDashboard($user)
    {
        $requests = DocumentRequest::where('user_id', $user->id)
            ->latest()->get();

        $totalRequests = $requests->count();
        $readyRequests = $requests->filter(fn ($item) => $item->status === 'ready' && $item->paymentSatisfied())->count();
        $releasedDocs  = $requests->where('status', 'released')->count();
        $totalFees     = $requests->sum('fee');

        $recentRequests = $requests->take(5);

        $nextAppointment = $this->nextConfirmedAppointment($user->id);

        $unreadCount = $user->unreadNotificationsCount();

        $announcements = UserNotification::where('user_id', $user->id)
            ->latest()->take(3)->get();

        // ── New: load the student profile so the view can show Batch YYYY ──
        $studentProfile = $user->studentProfile;
        $latestRequest = $recentRequests->first();

        return view('portal.alumni.dashboard', compact(
            'totalRequests', 'readyRequests', 'releasedDocs', 'totalFees',
            'recentRequests', 'nextAppointment', 'unreadCount', 'announcements',
            'studentProfile', 'latestRequest'
        ));
    }

    private function studentDashboard($user)
    {
        $currentSchoolYear = Setting::get('current_school_year');
        $currentSemester = Setting::get('current_semester');
        $semesterNumbers = ['1st' => 1, '2nd' => 2, 'Summer' => 3];
        $hasConfiguredTerm = $currentSchoolYear && isset($semesterNumbers[$currentSemester]);

        // Progress, subjects and actions must all refer to the same enrollment term.
        $latestEnrollment = Enrollment::where('user_id', $user->id)
            ->with(['payment', 'replacementRequests'])
            ->withExists(['replacementRequests as has_paid_resubmission' => fn ($revision) => $revision->where('status', 'reopen_requested')
                ->whereHas('enrollment.payment', fn ($payment) => $payment->where('status', 'verified')->where('refund_status', '!=', 'refunded'))])
            ->when($hasConfiguredTerm, fn ($query) => $query
                ->where('school_year', $currentSchoolYear)
                ->where('semester', $semesterNumbers[$currentSemester])
                ->orderByDesc('has_paid_resubmission')
                ->orderByRaw("CASE WHEN status IN ('pending', 'approved') THEN 1 ELSE 0 END DESC"))
            ->latest()->orderByDesc('id')->first();

        $totalEnrollments = Enrollment::where('user_id', $user->id)->count();
        $approvedCount    = Enrollment::where('user_id', $user->id)
            ->where('status', 'approved')->count();
        $paidCount        = Enrollment::where('user_id', $user->id)
            ->where('is_paid', true)->count();
        $unreadCount      = $user->unreadNotificationsCount();

        $subjects = collect();
        $offeringAssignments = collect();
        if ($latestEnrollment) {
            $subjects = CourseSubject::whereIn('id', $latestEnrollment->subject_ids ?? [])->get();
            $offeringAssignments = $latestEnrollment->subjectOfferings()
                ->with(['classSchedule.courseSubject.program', 'classSchedule.hostingProgram'])
                ->get()
                ->keyBy('curriculum_subject_id');
        }

        $nextAppointment = $this->nextConfirmedAppointment($user->id);

        $fee = Setting::get('enrollment_fee', 500);
        $timezone = Setting::get('default_timezone', config('app.timezone', 'Asia/Manila'));
        $semesterStartsOn = Setting::get('semester_starts_on');
        $semesterEndsOn = Setting::get('semester_ends_on');
        $termStatus = 'dates_missing';
        $termProgress = null;
        $termDaysLeft = null;
        $termDaysUntilStart = null;
        $termStartDate = null;
        $termEndDate = null;

        if ($semesterStartsOn && $semesterEndsOn) {
            try {
                $termStartDate = Carbon::parse($semesterStartsOn, $timezone)->startOfDay();
                $termEndDate = Carbon::parse($semesterEndsOn, $timezone)->startOfDay();
            } catch (\Exception $exception) {
                $termStartDate = $termEndDate = null;
            }
        }
        if ($termStartDate && $termEndDate && $termStartDate->lte($termEndDate)) {
            $today = Carbon::today($timezone);
            $duration = $termStartDate->diffInDays($termEndDate) + 1;
            $elapsed = $termStartDate->diffInDays($today, false);
            $termProgress = (int) floor(max(0, min(1, $elapsed / $duration)) * 100);
            $termDaysLeft = (int) max(0, $today->diffInDays($termEndDate, false));
            $termDaysUntilStart = (int) max(0, $today->diffInDays($termStartDate, false));
            if ($today->lt($termStartDate)) {
                $termStatus = 'upcoming';
            } elseif ($today->gt($termEndDate)) {
                $termStatus = 'ended';
            } else {
                $termStatus = 'in_progress';
            }
        }

        $currentTermEnrollment = $hasConfiguredTerm ? $latestEnrollment : null;
        $timeline = [];
        $completedSteps = 0;
        if ($latestEnrollment) {
            $paidResubmissionPending = $latestEnrollment->status === 'rejected' && $latestEnrollment->is_paid
                && $latestEnrollment->has_paid_resubmission;
            $timeline = [
                [
                    'label'    => 'Submit Enrollment',
                    'sublabel' => 'Fill enrollment form',
                    'done'     => true,
                    'active'   => false,
                ],
                [
                    'label'    => 'Pay Fee',
                    'sublabel' => $latestEnrollment->requires_section_assignment ? 'Wait for Registrar section assignment' : ($latestEnrollment->is_paid
                        ? 'Payment confirmed'
                        : ($latestEnrollment->payment && $latestEnrollment->payment->status === 'pending'
                            ? 'Payment proof awaiting Cashier verification'
                            : ($latestEnrollment->payment && $latestEnrollment->payment->status === 'rejected'
                                ? 'Payment proof rejected — submit corrected proof'
                                : 'Pay before Registrar review'))),
                    'done'     => $latestEnrollment->is_paid || $latestEnrollment->payment?->status === 'pending',
                    'active'   => in_array($latestEnrollment->status, ['pending', 'approved'], true)
                        && ! $latestEnrollment->requires_section_assignment
                        && ! $latestEnrollment->is_paid
                        && $latestEnrollment->payment?->status !== 'pending',
                ],
                [
                    'label'    => 'Cashier Verification',
                    'sublabel' => $latestEnrollment->is_paid
                        ? 'Payment verified'
                        : ($latestEnrollment->payment && $latestEnrollment->payment->status === 'pending'
                            ? 'Under review'
                            : 'After payment'),
                    'done'     => $latestEnrollment->is_paid,
                    'active'   => ! $latestEnrollment->is_paid && $latestEnrollment->payment?->status === 'pending',
                ],
                [
                    'label'    => 'Registrar Review',
                    'sublabel' => $paidResubmissionPending ? 'Revised subjects awaiting review' : ($latestEnrollment->status === 'rejected'
                        ? 'Decision: rejected'
                        : ($latestEnrollment->status === 'approved'
                            ? 'Approved'
                            : ($latestEnrollment->replacementRequests->contains('status', 'open')
                                ? 'Subject Replacement Required'
                                : ($latestEnrollment->is_paid ? 'Await review' : 'After payment verification')))),
                    'done'     => $latestEnrollment->status === 'approved',
                    'active'   => ($latestEnrollment->status === 'pending' || $paidResubmissionPending) && $latestEnrollment->is_paid,
                    'rejected' => $latestEnrollment->status === 'rejected' && ! $paidResubmissionPending,
                ],
                [
                    'label'    => 'Enrolled',
                    'sublabel' => 'Official student',
                    'done'     => $latestEnrollment->status === 'approved' && $latestEnrollment->is_paid,
                    'active'   => false,
                ],
            ];
            $completedSteps = collect($timeline)->where('done', true)->count();
        } else {
            $timeline = [
                ['label' => 'Submit Application', 'sublabel' => 'Application not started', 'done' => false, 'active' => true],
                ['label' => 'Pay Fee', 'sublabel' => 'Before Registrar review', 'done' => false, 'active' => false],
                ['label' => 'Cashier Verification', 'sublabel' => 'After payment', 'done' => false, 'active' => false],
                ['label' => 'Registrar Review', 'sublabel' => 'After payment verification', 'done' => false, 'active' => false],
                ['label' => 'Enrolled', 'sublabel' => 'After payment confirmation', 'done' => false, 'active' => false],
            ];
        }

        $announcements = UserNotification::where('user_id', $user->id)
            ->latest()->take(3)->get();

        $nextSteps = $this->getNextSteps($latestEnrollment, $fee);

        // ── New: load the student profile so the view can show Enrolled AY ──
        $studentProfile = $user->studentProfile;

        return view('portal.student.dashboard', compact(
            'latestEnrollment', 'totalEnrollments', 'approvedCount',
            'paidCount', 'unreadCount', 'subjects', 'nextAppointment',
            'offeringAssignments',
            'timeline', 'completedSteps', 'announcements', 'nextSteps', 'fee',
            'studentProfile', 'currentSchoolYear', 'currentSemester', 'semesterStartsOn',
            'semesterEndsOn', 'termStatus', 'currentTermEnrollment',
            'termProgress', 'termDaysLeft', 'termDaysUntilStart', 'termStartDate', 'termEndDate'
        ));
    }

    private function nextConfirmedAppointment(int $userId): ?Appointment
    {
        $now = now(config('app.timezone'));

        return Appointment::query()
            ->select('appointments.*')
            ->join('appointment_slots', 'appointment_slots.id', '=', 'appointments.appointment_slot_id')
            ->where('appointments.user_id', $userId)
            ->whereNotNull('appointments.appointment_service_id')
            ->where('appointments.status', 'confirmed')
            ->whereNotNull('appointment_slots.date')
            ->whereNotNull('appointment_slots.start_time')
            ->where(function ($query) use ($now) {
                $query->where('appointment_slots.date', '>', $now->toDateString())
                    ->orWhere(function ($query) use ($now) {
                        $query->where('appointment_slots.date', '=', $now->toDateString())
                            ->where('appointment_slots.start_time', '>', $now->format('H:i:s'));
                    });
            })
            ->with(['slot', 'service'])
            ->orderBy('appointment_slots.date')
            ->orderBy('appointment_slots.start_time')
            ->orderBy('appointments.id')
            ->first();
    }

    private function getNextSteps($enrollment, $fee): array
    {
        if ($enrollment?->status === 'pending' && $enrollment->requires_section_assignment) {
            return [['icon' => 'calendar', 'label' => 'Wait for Section Assignment',
                'desc' => 'The Registrar must assign your full load before payment. Do not pay yet.',
                'url' => route('portal.enrollment.index'), 'active' => true]];
        }
        if (!$enrollment) {
            return [
                ['icon' => 'file-text',      'label' => 'Submit Application',  'desc' => 'Fill out and submit your enrollment form.',        'url' => route('portal.enrollment.create'), 'active' => true],
            ];
        }

        if ($enrollment->status === 'pending') {
            if ($enrollment->is_paid) {
                $replacementRequest = $enrollment->replacementRequests
                    ->where('status', 'open')
                    ->sortByDesc('id')
                    ->first();
                if ($replacementRequest) {
                    return [
                        ['icon' => 'rotate-ccw', 'label' => 'Subject Replacement Required', 'desc' => $replacementRequest->reason.' Your verified payment remains attached.', 'url' => route('portal.enrollment.revise', $enrollment), 'active' => true],
                        ['icon' => 'bell', 'label' => 'Check Notifications', 'desc' => 'Your payment and enrollment remain on the existing record.', 'url' => route('notifications.index'), 'active' => false],
                    ];
                }

                return [
                    ['icon' => 'scan-search', 'label' => 'Await Registrar Review', 'desc' => 'Your payment is confirmed and the Registrar is reviewing your subjects.', 'url' => route('portal.enrollment.index'), 'active' => true],
                    ['icon' => 'bell', 'label' => 'Check Notifications', 'desc' => 'You will be notified when the Registrar makes a decision.', 'url' => route('notifications.index'), 'active' => false],
                ];
            }

            if ($enrollment->payment && $enrollment->payment->status === 'pending') {
                return [
                    ['icon' => 'hourglass', 'label' => 'Wait for Cashier Verification', 'desc' => 'The Cashier is checking your payment proof.', 'url' => route('portal.enrollment.index'), 'active' => true],
                    ['icon' => 'bell', 'label' => 'Check Notifications', 'desc' => 'You will be notified when payment is verified.', 'url' => route('notifications.index'), 'active' => false],
                ];
            }

            if ($enrollment->payment && $enrollment->payment->status === 'rejected') {
                return [
                    ['icon' => 'rotate-ccw', 'label' => 'Resubmit Payment Proof', 'desc' => 'Review the Cashier’s feedback and submit corrected proof.', 'url' => route('portal.enrollment.payment-info', $enrollment), 'active' => true, 'isPayment' => true],
                ];
            }

            return [
                ['icon' => 'banknote', 'label' => 'Pay Enrollment Fee', 'desc' => 'Pay the fee at the Cashier or submit GCash proof before Registrar review.', 'url' => route('portal.enrollment.payment-info', $enrollment), 'active' => true, 'isPayment' => true],
            ];
        }

        if ($enrollment->status === 'rejected') {
            if ($enrollment->is_paid) {
                $refundRequest = $enrollment->replacementRequests
                    ->sortByDesc('id')
                    ->first();
                if ($enrollment->has_paid_resubmission) {
                    return [
                        ['icon' => 'hourglass', 'label' => 'Await Registrar Review', 'desc' => 'Your revised subject choices are with the Registrar. Your original payment is verified; no additional payment is needed.', 'url' => route('portal.enrollment.index'), 'active' => true],
                    ];
                }
                if ($refundRequest?->status === 'refund_requested') {
                    return [
                        ['icon' => 'hourglass', 'label' => 'Refund Pending Cashier Reconciliation', 'desc' => 'The original verified payment is preserved and is not marked refunded yet.', 'url' => route('portal.enrollment.index'), 'active' => true],
                        ['icon' => 'receipt', 'label' => 'View Payment History', 'desc' => 'Review the original payment and refund status.', 'url' => route('portal.enrollment.index'), 'active' => false],
                    ];
                }
                if ($refundRequest?->status === 'refunded') {
                    return [
                        ['icon' => 'check-circle', 'label' => 'Refund Confirmed', 'desc' => 'The Cashier recorded the full external refund.', 'url' => route('portal.enrollment.index'), 'active' => true],
                        ['icon' => 'receipt', 'label' => 'View Payment History', 'desc' => 'Review your original receipt and refund reference.', 'url' => route('portal.enrollment.index'), 'active' => false],
                    ];
                }

                return [
                    ['icon' => 'circle-alert', 'label' => 'Contact Cashier for Refund', 'desc' => 'The Registrar rejected this paid enrollment. Refunds are handled outside this system.', 'url' => route('portal.enrollment.index'), 'active' => true],
                    ['icon' => 'file-text', 'label' => 'Review Enrollment History', 'desc' => 'See the Registrar’s decision and feedback.', 'url' => route('portal.enrollment.index'), 'active' => false],
                ];
            }

            return [
                ['icon' => 'rotate-ccw', 'label' => 'Correct and Resubmit', 'desc' => 'Review the Registrar’s feedback, update your enrollment, and submit it again.', 'url' => route('portal.enrollment.create'), 'active' => true],
                ['icon' => 'file-text', 'label' => 'Review Enrollment History', 'desc' => 'See the decision and feedback for this submission.', 'url' => route('portal.enrollment.index'), 'active' => false],
            ];
        }

        if ($enrollment->status === 'approved' && !$enrollment->is_paid) {
            $paymentRejected = $enrollment->payment && $enrollment->payment->status === 'rejected';

            return [
                ['icon' => $paymentRejected ? 'rotate-ccw' : 'banknote', 'label' => $paymentRejected ? 'Resubmit Payment Proof' : 'Pay Enrollment Fee', 'desc' => $paymentRejected ? 'Review the rejection feedback and submit a corrected payment proof.' : 'Proceed to Cashier and pay ₱' . number_format($fee, 2) . '.', 'url' => route('portal.enrollment.payment-info', $enrollment), 'active' => true, 'isPayment' => true],
                ['icon' => 'receipt',  'label' => 'Get Your Receipt',    'desc' => 'Official receipt will be issued after payment.',  'url' => route('portal.enrollment.index'), 'active' => false],
            ];
        }

        if ($enrollment->is_paid) {
            return [
                ['icon' => 'files', 'label' => 'Request documents', 'desc' => 'Submit a document request for Registrar assessment.', 'url' => route('portal.documents.create'), 'active' => true, 'actionLabel' => 'Request documents'],
                ['icon' => 'file-text', 'label' => 'Enrollment record', 'desc' => 'View your enrollment details.', 'url' => route('portal.enrollment.index'), 'active' => false, 'actionLabel' => 'View enrollment'],
            ];
        }

        return [];
    }
}
