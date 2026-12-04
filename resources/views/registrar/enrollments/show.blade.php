@extends('adminlte::page')

@section('title', $promotionReview ? 'Review alumni promotion' : 'Review Enrollment')

@section('content_header')
    <div class="dtc-page-header d-flex justify-content-between align-items-center flex-wrap u-gap-10" >
        <div>
            <h4 class="mb-0 font-weight-bold u-text" >{{ $promotionReview ? 'Review alumni promotion' : 'Review Enrollment' }}</h4>
            <p class="mb-0 u-text-secondary-sm" >
                {{ $promotionReview ? 'Verify graduation requirements before recording alumni status.' : "Review the applicant's details and selected subjects before making a decision." }}
            </p>
        </div>
        <a href="{{ $promotionReview ? $candidateUrl : route('registrar.enrollments.index') }}" class="btn btn-secondary btn-sm" @if($promotionReview) data-candidate-return @endif>
            <i data-lucide="arrow-left"></i> {{ $promotionReview ? 'Back to candidates' : 'Back to List' }}
        </a>
    </div>
@endsection

@push('css')
<link rel="stylesheet" href="{{ asset('css/registrar-workspace.css') }}">
@endpush
@section('content')
<div class="registrar-workspace">




<div class="dtc-card dtc-review-standalone">
    @if($promotionReview)
    @include('registrar.enrollments._promotion-review')
    @else
    @include('registrar.enrollments._review-content', ['enrollment' => $enrollment, 'subjects' => $subjects])
    @endif
</div>

@push('js')
<script src="{{ asset('js/registrar-section-assignment.js') }}" defer></script>
<script>
$(document).on('click', '.dtc-review-reject-trigger', function () {
    var targetId = $(this).data('target');
    $('#' + targetId).addClass('is-open').slideDown(160);

    var $footer = $(this).closest('.dtc-review-footer');
    $footer.find('.dtc-review-footer-default').hide();
    $footer.find('.dtc-review-footer-reject').fadeIn(160);
});

$(document).on('click', '.dtc-review-reject-cancel', function () {
    $('.dtc-review-reject-panel').slideUp(160).removeClass('is-open');

    var $footer = $(this).closest('.dtc-review-footer');
    $footer.find('.dtc-review-footer-reject').hide();
    $footer.find('.dtc-review-footer-default').fadeIn(160);
});
</script>
@endpush

</div>
@endsection
