@php
    $restoreAssessment = $errors->any() && (string) old('assessment_document_id') === (string) $document->id;
    $assessmentStatus = $restoreAssessment ? old('assessment_status', $document->assessment_status) : $document->assessment_status;
@endphp
<div class="modal fade dq-assessment dq-document-dialog" id="assessmentModal{{ $document->id }}" tabindex="-1" aria-labelledby="assessmentTitle{{ $document->id }}" aria-hidden="true" @if($restoreAssessment) data-assessment-reopen @endif>
    <div class="modal-dialog modal-dialog-centered modal-dialog-scrollable"><div class="modal-content">
        <form method="POST" action="{{ route('registrar.documents.assessment', $document) }}" data-assessment-form>
            @csrf
            <input type="hidden" name="assessment_document_id" value="{{ $document->id }}">
            <input type="hidden" name="operation_key" value="{{ $restoreAssessment ? old('operation_key') : (string) \Illuminate\Support\Str::uuid() }}">
            <input type="hidden" name="assessment_version" value="{{ $restoreAssessment ? old('assessment_version') : $document->assessment_version }}">
            <div class="modal-header">
                <h5 class="modal-title" id="assessmentTitle{{ $document->id }}">Assess request D-{{ $document->id }}</h5>
                <button type="button" class="close" data-dismiss="modal" aria-label="Close">&times;</button>
            </div>
            <div class="modal-body">
                @if($restoreAssessment)
                    <div class="alert alert-danger" role="alert">{{ $errors->first() }}</div>
                @endif
                <p>{{ $document->user->name }} · {{ $document->document_label }} × {{ $document->copies }}</p>
                <div class="dq-document-note">
                    <strong>Requirements</strong>
                    <p class="mb-0">@include('portal.partials.document-requirements', ['documentType' => $document->document_type])</p>
                </div>
                <fieldset class="form-group dq-assessment-choices">
                    <legend class="sr-only">Requirements assessment</legend>
                    <label><input type="radio" name="assessment_status" value="complete" @checked($assessmentStatus === 'complete') required> Complete: checked by Registrar</label>
                    <label><input type="radio" name="assessment_status" value="incomplete" @checked($assessmentStatus !== 'complete') required> Incomplete: follow-up needed</label>
                </fieldset>
                <div class="form-group">
                    <label for="requirements-notes-{{ $document->id }}">Requirements notes (required when incomplete)</label>
                    <textarea id="requirements-notes-{{ $document->id }}" class="form-control{{ $restoreAssessment && $errors->has('requirements_notes') ? ' is-invalid' : '' }}" name="requirements_notes" rows="3" maxlength="1000" @required($assessmentStatus !== 'complete') aria-describedby="requirements-help-{{ $document->id }} requirements-error-{{ $document->id }}">{{ $restoreAssessment ? old('requirements_notes') : $document->requirements_notes }}</textarea>
                    <div id="requirements-error-{{ $document->id }}" class="invalid-feedback">{{ $restoreAssessment ? $errors->first('requirements_notes') : '' }}</div>
                    <small id="requirements-help-{{ $document->id }}" class="form-text text-muted">Visible to the requester. Describe the missing requirement and next step.</small>
                </div>
                <p><strong>Stored configured fee: ₱{{ number_format($document->fee, 2) }}</strong></p>
                <p class="text-muted">Refer fee discrepancies to Cashier/Admin before preparation. Existing payments stay unchanged.</p>
                <div class="form-check">
                    <input id="fee-confirmed-{{ $document->id }}" type="checkbox" class="form-check-input{{ $restoreAssessment && $errors->has('fee_confirmed') ? ' is-invalid' : '' }}" name="fee_confirmed" value="1" @checked($restoreAssessment && old('fee_confirmed') === '1') @required($assessmentStatus === 'complete') aria-describedby="fee-error-{{ $document->id }}">
                    <label class="form-check-label" for="fee-confirmed-{{ $document->id }}">I checked and confirm this stored fee (required for a complete assessment).</label>
                    <div id="fee-error-{{ $document->id }}" class="invalid-feedback">{{ $restoreAssessment ? $errors->first('fee_confirmed') : '' }}</div>
                </div>
            </div>
            <div class="modal-footer">
                <button type="submit" class="btn btn-primary">Save assessment</button>
                <button type="button" class="btn btn-secondary" data-dismiss="modal">Cancel</button>
            </div>
        </form>
    </div></div>
</div>
