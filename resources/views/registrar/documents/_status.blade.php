    <div class="modal fade dq-document-dialog" id="statusModal{{ $req->id }}" tabindex="-1" aria-labelledby="statusTitle{{ $req->id }}" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered modal-dialog-scrollable" role="document">
            <div class="modal-content">
                <form method="POST" action="{{ route('registrar.documents.status', $req) }}">
                    @csrf
                    <input type="hidden" name="operation_key" value="{{ (string) \Illuminate\Support\Str::uuid() }}">
                    <input type="hidden" name="status" value="{{ $nextStatus }}">
                    <div class="modal-header">
                        <h5 class="modal-title" id="statusTitle{{ $req->id }}">Update request status</h5>
                        <button type="button" class="close" data-dismiss="modal" aria-label="Close">&times;</button>
                    </div>
                    <div class="modal-body">
                        <p style="font-size:13px; color:var(--dtc-text-secondary); margin-bottom:16px;">
                            <strong>{{ $req->user->name }}</strong> —
                            {{ $req->document_label }}
                            ({{ $req->copies }} cop{{ $req->copies > 1 ? 'ies' : 'y' }})
                        </p>
                        <p class="dq-status-change">Current: {{ ucfirst($req->status) }} <span aria-hidden="true">&rarr;</span> Next: <strong>{{ ucfirst($nextStatus) }}</strong></p>
                        <div class="form-group">
                            <label for="remarks-{{ $req->id }}">Remarks <span style="color:var(--dtc-text-muted); font-weight:400;">(optional)</span></label>
                            <textarea id="remarks-{{ $req->id }}" name="remarks" class="form-control" rows="3"
                                      maxlength="500" placeholder="Notes for the requester">{{ $req->remarks }}</textarea>
                        </div>
                        <p class="dq-document-note mb-0">Status moves one step at a time: Processing, Ready, then Released. Release needs eligible payment. The requester is notified.</p>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-secondary" data-dismiss="modal">Cancel</button>
                        <button type="submit" class="btn btn-primary">Mark as {{ $nextStatus }}</button>
                    </div>
                </form>
            </div>
        </div>
    </div>
