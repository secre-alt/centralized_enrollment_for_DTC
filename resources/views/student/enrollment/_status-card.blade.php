@php
    $payment = $enrollment->payment;
    $isApproved = $enrollment->status === 'approved';
    $isEnrolled = $isApproved && $enrollment->is_paid;
    $isRejected = $enrollment->status === 'rejected';
    $replacementRequest = $enrollment->replacementRequests
        ->sortByDesc('id')
        ->first();
    $isReplacementRequired = $enrollment->status === 'pending'
        && $replacementRequest
        && $replacementRequest->status === 'open';
    $isReplacementSubmitted = $enrollment->status === 'pending'
        && $replacementRequest
        && in_array($replacementRequest->status, ['submitted', 'approved'], true);
    $isRejectedChoicePending = $isRejected && $enrollment->is_paid && $payment?->isVerified() && ! $payment->refundIsComplete() && $replacementRequest
        && $replacementRequest->status === 'reopen_requested';
    $isRefundRequested = $replacementRequest && $replacementRequest->status === 'refund_requested';
    $refundFullyConfirmed = $isRejected && $enrollment->is_paid && (bool) ($enrollment->refund_fully_confirmed ?? false);
    $canProposeRejectedChoices = $isRejected && $enrollment->is_paid && ! $refundFullyConfirmed
        && ! in_array($replacementRequest?->status, ['open', 'reopen_requested', 'refund_requested', 'refunded'], true)
        && $payment?->status === 'verified';
    $sectionsNeeded = $enrollment->status === 'pending' && $enrollment->requires_section_assignment;
    $canPay = !$sectionsNeeded && in_array($enrollment->status, ['pending', 'approved'], true);
    $isRegistrarReview = ($enrollment->status === 'pending' && $enrollment->is_paid) || $isRejectedChoicePending;
    $isPaymentReview = $canPay && !$enrollment->is_paid && $payment && $payment->status === 'pending';
    $isPaymentRejected = $canPay && !$enrollment->is_paid && $payment && $payment->status === 'rejected';
    $isPaymentMismatch = $canPay && !$enrollment->is_paid && $payment && $payment->status === 'verified';
    $hasOutstandingTermPayment = $canPay && !$enrollment->is_paid && (bool) ($enrollment->has_outstanding_term_payment ?? false);
    $isPaymentDue = $canPay && !$enrollment->is_paid && !$isPaymentReview && !$isPaymentRejected && !$isPaymentMismatch && !$hasOutstandingTermPayment;
    $state = $isEnrolled ? 'success' : ($isRejectedChoicePending ? 'warning' : ($isRejected ? 'danger' : ($isReplacementRequired ? 'warning' : (($isRegistrarReview || $isPaymentReview) ? 'info' : (($isPaymentDue || $isPaymentRejected || $isPaymentMismatch || $hasOutstandingTermPayment) ? 'warning' : 'neutral')))));
    $paymentStep = $enrollment->is_paid ? 'done' : ($canPay ? 'current' : 'upcoming');
    $registrarStep = $isApproved ? 'done' : ($isRegistrarReview ? 'current' : 'upcoming');
    $enrolledStep = $isEnrolled ? 'done' : 'upcoming';
    if ($sectionsNeeded) $state = 'warning';
@endphp

<article class="card dtc-enrollment-status-card mb-3">
    <div class="dtc-enrollment-program-zone">
        <div class="dtc-enrollment-program">
            <span class="dtc-icon-swatch is-primary dtc-enrollment-program-icon" aria-hidden="true">
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round">
                    <path d="m2.5 9 9.5-5 9.5 5-9.5 5-9.5-5Z"></path>
                    <path d="M6.5 11.1v5.1c3.4 2.6 7.6 2.6 11 0v-5.1"></path>
                    <path d="M21.5 9v6"></path>
                </svg>
            </span>
            <div class="dtc-enrollment-program-copy">
                <span class="dtc-enrollment-eyebrow">Program</span>
                <h2>{{ $enrollment->program->name }}</h2>
            </div>
        </div>

        <span class="dtc-status-badge is-{{ $state }} dtc-enrollment-status-pill">
            <span class="dtc-status-dot" aria-hidden="true"></span>
            @if($isEnrolled)
                Enrolled
            @elseif($isPaymentRejected)
                Payment action needed
            @elseif($isPaymentReview)
                In review
            @elseif($isReplacementRequired)
                Subject replacement required
            @elseif($isRejectedChoicePending)
                Choices awaiting review
            @elseif($isRegistrarReview)
                In review
            @elseif($sectionsNeeded)
                Sections needed
            @elseif($isPaymentDue)
                Payment due
            @elseif($hasOutstandingTermPayment)
                Reconciliation needed
            @elseif($isRejected)
                Rejected
            @else
                Status unavailable
            @endif
        </span>

        <div class="dtc-enrollment-chips" aria-label="Enrollment details">
            <span class="dtc-enrollment-chip">Year {{ $enrollment->year_level }}</span>
            <span class="dtc-enrollment-chip">Semester {{ $enrollment->semester }}</span>
            <span class="dtc-enrollment-chip">{{ count($enrollment->subject_ids ?? []) }} subjects</span>
        </div>
    </div>

    <div class="dtc-enrollment-progress-zone">
        @if($enrollment->originalCohort)
            <p>Original cohort: <strong>{{ $enrollment->originalCohort->group_code }}</strong> · {{ $enrollment->originalCohort->school_year }}. Your assigned section for this term is shown below.</p>
        @endif
        @if($enrollment->subjectOfferings->isNotEmpty())
            <details class="mb-3">
                <summary>Assigned sections and timetable</summary>
                <div class="table-responsive mt-3" role="region" aria-label="Assigned sections" tabindex="0">
                    <table class="table mb-0">
                        <thead><tr><th>Subject</th><th>Group</th><th>Meetings</th><th>Room</th></tr></thead>
                        <tbody>@foreach($enrollment->subjectOfferings as $assignment)
                            @php $section = $assignment->classSchedule; @endphp
                            <tr><td>{{ $section?->courseSubject?->subject_code }}</td><td>{{ $section?->section_code }}</td><td>{{ $section?->day_pattern }} {{ $section?->time_start }}–{{ $section?->time_end }}</td><td>{{ $section?->room }}</td></tr>
                        @endforeach</tbody>
                    </table>
                </div>
            </details>
        @elseif($enrollment->is_irregular && $enrollment->status === 'approved')
            <div class="alert alert-info mb-3" role="status">
                Your irregular subjects are approved. Day, time, room and instructor will show as <strong>TBA</strong> until the Registrar records section assignments.
            </div>
        @endif
        <h3 class="dtc-enrollment-zone-label">Progress</h3>
        <ol class="dtc-enrollment-progress" aria-label="Enrollment progress">
            <li class="dtc-enrollment-progress-step is-done {{ $isEnrolled ? 'has-complete-connector' : '' }}">
                <span class="dtc-enrollment-progress-marker" aria-hidden="true">
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round"><path d="m5 12 4 4L19 6"></path></svg>
                </span>
                <span class="dtc-enrollment-progress-copy">
                    <strong>Submitted</strong>
                    <span>{{ $enrollment->created_at->format('M j, Y') }}</span>
                </span>
            </li>
            <li class="dtc-enrollment-progress-step is-{{ $paymentStep }} {{ $isEnrolled ? 'has-complete-connector' : '' }}" @if($paymentStep === 'current') aria-current="step" @endif>
                <span class="dtc-enrollment-progress-marker" aria-hidden="true">
                    @if($paymentStep === 'done')
                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round"><path d="m5 12 4 4L19 6"></path></svg>
                    @else
                        <span></span>
                    @endif
                </span>
                <span class="dtc-enrollment-progress-copy">
                    <strong>Payment</strong>
                    <span>{{ $enrollment->is_paid ? 'Confirmed' : ($isPaymentReview ? 'Verifying' : ($isPaymentRejected ? 'Action needed' : ($hasOutstandingTermPayment ? 'Blocked' : ($isPaymentMismatch ? 'Confirm with Cashier' : ($canPay ? 'Payment needed' : 'Not yet'))))) }}</span>
                </span>
            </li>
            <li class="dtc-enrollment-progress-step is-{{ $registrarStep }} {{ $isApproved ? 'has-complete-connector' : '' }}" @if($registrarStep === 'current') aria-current="step" @endif>
                <span class="dtc-enrollment-progress-marker" aria-hidden="true">
                    @if($registrarStep === 'done')
                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round"><path d="m5 12 4 4L19 6"></path></svg>
                    @else
                        <span></span>
                    @endif
                </span>
                <span class="dtc-enrollment-progress-copy">
                    <strong>Registrar review</strong>
                    <span>{{ $isApproved ? 'Approved' : ($isRegistrarReview ? 'Reviewing' : ($isRejected ? 'Rejected' : 'After payment')) }}</span>
                </span>
            </li>
            <li class="dtc-enrollment-progress-step is-{{ $enrolledStep }}" @if($enrolledStep === 'done') aria-current="step" @endif>
                <span class="dtc-enrollment-progress-marker" aria-hidden="true">
                    @if($enrolledStep === 'done')
                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round"><path d="m5 12 4 4L19 6"></path></svg>
                    @else
                        <span></span>
                    @endif
                </span>
                <span class="dtc-enrollment-progress-copy">
                    <strong>Enrolled</strong>
                    <span>{{ $isEnrolled ? 'This semester' : 'Not yet' }}</span>
                </span>
            </li>
        </ol>
    </div>

    <div class="dtc-enrollment-callout-zone">
        <div class="dtc-enrollment-callout is-{{ $state }} {{ $isEnrolled ? 'is-enrolled' : '' }}" @if($isRejected || $isPaymentRejected || $isPaymentMismatch) role="alert" @else role="status" @endif>
            @unless($isEnrolled)
                <span class="dtc-icon-swatch dtc-enrollment-callout-icon" aria-hidden="true">
                    @if($isRejected || $isPaymentRejected)
                    <i data-lucide="circle-alert"></i>
                    @elseif($isRegistrarReview || $isPaymentReview || $isReplacementRequired)
                    <i data-lucide="clock-3"></i>
                    @else
                    <i data-lucide="wallet"></i>
                    @endif
                </span>
            @endunless
            <div class="dtc-enrollment-callout-copy">
                @if($isEnrolled)
                    <strong>Payment confirmed</strong>
                    <span>You are officially enrolled for this semester.</span>
                @elseif($isRejectedChoicePending)
                    <strong>Paid resubmission awaiting Registrar review</strong>
                    <span>Your payment is already verified; no additional payment is needed. The Registrar will review your choices and confirm with the Cashier that no refund was issued before applying them.</span>
                @elseif($isRejected)
                    <strong>{{ $enrollment->is_paid ? ($refundFullyConfirmed ? 'Enrollment rejected · refund confirmed' : 'Enrollment rejected · Cashier follow-up needed') : 'Enrollment needs attention' }}</strong>
                    <span>Registrar’s reason: {{ $enrollment->remarks ?: 'No reason recorded. Contact the Registrar for clarification.' }}</span>
                    @if(!$enrollment->is_paid)
                        <span>To try again, submit a corrected enrollment. Your rejected request stays in your history. Choose Irregular only if your selected subjects include other year levels or semesters; moving to another section of the same subject does not require it.</span>
                    @endif
                    @if($enrollment->is_paid && ! $isRejectedChoicePending)
                        @include('student.enrollment._refund-next-steps')
                    @endif
                @elseif($isPaymentRejected)
                    <strong>Payment proof needs correction</strong>
                    <span>{{ $payment->rejection_reason ?: 'Review your payment details and submit corrected proof.' }}</span>
                @elseif($isPaymentMismatch)
                    <strong>Payment record needs confirmation</strong>
                    <span>A verified payment exists, but this enrollment is not marked paid. Contact the Cashier before making another payment.</span>
                @elseif($hasOutstandingTermPayment)
                    <strong>Payment blocked pending reconciliation</strong>
                    <span>A verified or pending payment already exists for this academic term. Contact the Cashier to resolve the existing payment or refund before paying again.</span>
                @elseif($isPaymentReview)
                    <strong>Payment under review</strong>
                    <span>The Cashier is checking your payment. No action needed.</span>
                @elseif($isReplacementRequired)
                    <strong>Subject Replacement Required</strong>
                    <span>{{ $replacementRequest->reason }} Your verified payment remains attached to this enrollment.</span>
                @elseif($isReplacementSubmitted)
                    <strong>Revised enrollment submitted</strong>
                    <span>Your updated class selections are back with the Registrar for review. Your verified payment remains attached.</span>
                @elseif($isRefundRequested)
                    <strong>Refund request pending Cashier reconciliation</strong>
                    <span>{{ $replacementRequest->student_reason }} Your original payment has not been marked refunded.</span>
                @elseif($isRegistrarReview)
                    <strong>Registrar review in progress</strong>
                    <span>Your payment is confirmed. The Registrar is reviewing your selected subjects.</span>
                @elseif($sectionsNeeded)
                    <strong>Wait for Registrar section assignment</strong>
                    <span>No complete published group could be assigned to your selected load. Choose available subjects and sections, or ask the Registrar for help. Do not pay yet.</span>
                @elseif($isPaymentDue)
                    <strong>Payment needed first</strong>
                    <span>Pay the enrollment fee at the Cashier or submit GCash proof. Registrar review begins after payment is verified.</span>
                @else
                    <strong>Status unavailable</strong>
                    <span>Please contact the Registrar for help with this enrollment.</span>
                @endif
            </div>

            @if($isEnrolled)
                <a href="{{ route('portal.cor.show', ['enrollment' => $enrollment->id]) }}" class="dtc-btn dtc-btn-primary dtc-enrollment-callout-action">
                    <i data-lucide="file-text" aria-hidden="true"></i>
                    View Certificate of Registration
                </a>
            @elseif($isPaymentRejected)
                <a href="{{ route('portal.enrollment.payment-info', $enrollment) }}" class="dtc-btn dtc-btn-primary dtc-enrollment-callout-action">
                    <i data-lucide="rotate-ccw" aria-hidden="true"></i>
                    Review and resubmit proof
                </a>
            @elseif($isPaymentMismatch)
                <a href="{{ route('portal.enrollment.payment-info', $enrollment) }}" class="dtc-btn dtc-btn-primary dtc-enrollment-callout-action">
                    <i data-lucide="wallet" aria-hidden="true"></i>
                    View payment details
                </a>
            @elseif($hasOutstandingTermPayment)
                <a href="{{ route('portal.enrollment.payment-info', $enrollment) }}" class="dtc-btn dtc-btn-primary dtc-enrollment-callout-action">
                    <i data-lucide="wallet" aria-hidden="true"></i>
                    Review payment reconciliation
                </a>
            @elseif($sectionsNeeded && !$enrollment->is_paid && !$enrollment->payments()->exists() && $enrollment->subjectOfferings->isEmpty())
                <div>
                    <p>Your selected subjects are unchanged. Wait for a complete section to stay with the same group across your selected classes.</p>
                    <a href="{{ route('portal.enrollment.choose-subjects', $enrollment) }}" class="dtc-btn dtc-btn-secondary dtc-enrollment-callout-action">Review optional subject changes</a>
                    <p class="text-muted mt-2">Changing subjects is optional and may affect Regular status or classmates. The Registrar reviews the revised load before approval.</p>
                </div>
            @elseif($isPaymentDue)
                <a href="{{ route('portal.enrollment.payment-info', $enrollment) }}" class="dtc-btn dtc-btn-primary dtc-enrollment-callout-action">
                    <i data-lucide="wallet" aria-hidden="true"></i>
                    Pay tuition balance
                </a>
            @elseif($isRejected && !$enrollment->is_paid)
                <a href="{{ route('portal.enrollment.create') }}" class="dtc-btn dtc-btn-primary dtc-enrollment-callout-action">
                    <i data-lucide="rotate-ccw" aria-hidden="true"></i>
                    Correct enrollment
                </a>
            @elseif($isRejectedChoicePending)
                <a href="{{ route('portal.enrollment.payment-info', $enrollment) }}" class="dtc-btn dtc-btn-secondary dtc-enrollment-callout-action">
                    <i data-lucide="wallet" aria-hidden="true"></i>
                    View payment details
                </a>
            @elseif($canProposeRejectedChoices)
                <div class="d-flex flex-wrap u-gap-8">
                    <a href="{{ route('portal.enrollment.rejected-subjects', $enrollment) }}" class="dtc-btn dtc-btn-primary dtc-enrollment-callout-action">
                        <i data-lucide="book-open-check" aria-hidden="true"></i>
                        Propose subject choices
                    </a>
                    @if(($enrollment->can_submit_another_enrollment ?? false) && ! $refundFullyConfirmed)
                        <a href="{{ route('portal.enrollment.create') }}" class="dtc-btn dtc-btn-secondary dtc-enrollment-callout-action">Submit another enrollment</a>
                    @endif
                </div>
            @elseif(($enrollment->can_submit_another_enrollment ?? false) && ! $refundFullyConfirmed)
                <a href="{{ route('portal.enrollment.create') }}" class="dtc-btn dtc-btn-primary dtc-enrollment-callout-action">Submit another enrollment</a>
            @elseif($isRejected && $enrollment->is_paid)
                <a href="{{ route('portal.enrollment.payment-info', $enrollment) }}" class="dtc-btn dtc-btn-primary dtc-enrollment-callout-action">
                    <i data-lucide="wallet" aria-hidden="true"></i>
                    {{ $refundFullyConfirmed ? 'View refund confirmation' : 'View payment details' }}
                </a>
            @elseif($isPaymentReview && $payment->proof_of_payment)
                <a href="{{ route('portal.enrollment.payment.proof', $payment) }}" target="_blank" rel="noopener" class="dtc-enrollment-proof-link">
                    <i data-lucide="file-image" aria-hidden="true"></i>
                    View submitted proof
                    <i data-lucide="arrow-up-right" aria-hidden="true"></i>
                    <span class="sr-only"> (opens in a new tab)</span>
                </a>
            @endif
        </div>
    </div>

    @if($isRejectedChoicePending || $isReplacementRequired || $isReplacementSubmitted || $isRefundRequested)
        <div class="card-body border-top">
            @if($isRejectedChoicePending)
                <h3 class="h6">Proposed subject choices</h3>
                <p class="mb-2">Sent directly to Registrar review with your original verified payment. Your proposed subjects will be applied after review.</p>
                <ul>
                    @foreach($replacementRequest->items as $item)
                        <li>{{ $item->originalSubject->subject_code }} → {{ $item->selectedSchedule->courseSubject->subject_code }} / {{ $item->selectedSchedule->section_code }}</li>
                    @endforeach
                </ul>
            @elseif($isReplacementRequired)
                <h3 class="h6">Subject Replacement Required</h3>
                <p>{{ $replacementRequest->reason }}</p>
                <ul>
                    @foreach($replacementRequest->items as $item)
                        <li>{{ $item->originalSubject->subject_code }} — {{ $item->originalSubject->subject_name }}</li>
                    @endforeach
                </ul>
                <p class="small text-muted">Payment status: verified. Your degree program is unchanged.</p>
                <a href="{{ route('portal.enrollment.revise', $enrollment) }}" class="btn btn-primary">Replace subject / revise enrollment</a>
            @elseif($isReplacementSubmitted)
                <h3 class="h6">Revision history</h3>
                <p class="mb-1">Revision request #{{ $replacementRequest->id }}: {{ ucfirst($replacementRequest->status) }}</p>
                @foreach($replacementRequest->items as $item)
                    @if($item->selectedSchedule)
                        <p class="mb-1">{{ $item->originalSubject->subject_code }} → Section {{ $item->selectedSchedule->section_code }}
                            ({{ $item->selectedSchedule->courseSubject->subject_code }})
                            (hosted by {{ $item->selectedSchedule->hostingProgram->name ?? $item->selectedSchedule->courseSubject->program->name }})</p>
                    @endif
                @endforeach
            @else
                <h3 class="h6">Refund request</h3>
                <p class="mb-0">Your request is pending Cashier confirmation. The original verified payment and receipt remain in your payment history.</p>
            @endif
        </div>
    @endif
</article>
