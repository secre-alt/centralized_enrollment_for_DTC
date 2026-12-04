<section class="dtc-refund-next-steps" aria-label="Next steps after paid enrollment rejection">
    @if($refundFullyConfirmed)
        <h3>Next step: submit a new enrollment request</h3>
        <p>The Cashier recorded confirmation of the full refund for enrollment #{{ $enrollment->id }}. Review the Registrar's reason before submitting again. Current term and eligibility checks still apply.</p>
        <a class="dtc-btn dtc-btn-primary" href="{{ route('portal.enrollment.create') }}">Start a new enrollment request</a>
    @else
        <h3>Your verified payment is still attached</h3>
        <p><strong>No refund is recorded.</strong> Rejection does not mean the payment has been refunded. If you want to continue this enrollment, use <strong>Propose subject choices</strong> above to select another available section of the same subject or a Registrar-approved equivalent. The Registrar and Cashier review the proposal before applying it; your enrollment and payment stay unchanged while they review.</p>
        <p>To continue, submit available subject choices for Registrar review using this paid enrollment. The new-enrollment action resumes this record when eligible, so your verified payment and receipt stay attached. If you do not want to continue, contact the Cashier to reconcile a refund. GCash refunds are handled outside this portal; the Cashier records the reference and confirmation here after completion.</p>
    @endif
</section>
