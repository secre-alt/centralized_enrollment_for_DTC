@php
    $times = $statusTimes->get($req->id, collect());
    $rank = ['submitted' => 0, 'processing' => 1, 'ready' => 2, 'released' => 3][$req->status] ?? -1;
    $verifiedAt = $req->verified_at ?? ($bundlePayment?->status === 'verified' ? $bundlePayment->verified_at : null);
    $milestones = [['Submitted', true, $req->created_at]];
    if ($req->assessment_required) {
        $milestones[] = ['Assessment complete', $req->assessmentSatisfied(), $req->assessmentSatisfied() ? $req->assessed_at : null];
    }
    $milestones[] = [$req->paymentNotRequired() ? 'No payment required' : 'Payment verified', $paid, $req->paymentNotRequired() ? null : $verifiedAt];
    $milestones[] = ['Processing', $rank >= 1 || $times->has('processing'), $times->get('processing')];
    $milestones[] = ['Ready for collection', $rank >= 2 || $times->has('ready'), $times->get('ready')];
    $milestones[] = ['Released', $rank >= 3 || $req->released_at !== null, $req->released_at ?? $times->get('released')];
    if ($cancelled) {
        $milestones[] = ['Cancelled', true, null];
    }
@endphp
<section class="dr-request-panel dr-timeline-panel" aria-labelledby="request-timeline-{{ $req->id }}">
    <h3 id="request-timeline-{{ $req->id }}">Timeline</h3>
    <ol class="dr-document-track" aria-label="Document request timeline">
        @foreach ($milestones as [$label, $done, $date])
            <li class="{{ $done ? 'is-done' : '' }}">
                <strong>{{ $label }}</strong>
                @if ($done && $date)
                    <time datetime="{{ $date->copy()->timezone('Asia/Manila')->toIso8601String() }}">{{ $date->copy()->timezone('Asia/Manila')->format('M j, Y g:i A') }}</time>
                @else
                    <span>{{ $done ? ($label === 'No payment required' ? 'No payment action needed' : 'Date not recorded') : ($cancelled ? 'Not reached' : 'Pending') }}</span>
                @endif
            </li>
        @endforeach
    </ol>
</section>
