{{-- Shared DTC confirmation dialog. Configure actions with data-dtc-confirm-* attributes. --}}
<div class="modal dtc-confirm-modal is-neutral"
     id="dtcConfirmModal"
     tabindex="-1"
     role="dialog"
     aria-modal="true"
     aria-labelledby="dtcConfirmTitle"
     aria-describedby="dtcConfirmMessage"
     aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered" role="document">
        <div class="modal-content">
            <img class="dtc-confirm-preview" id="dtcConfirmPreview" alt="Cropped profile photo preview" hidden>
            <div class="dtc-confirm-icon-wrap" aria-hidden="true">
                <svg id="dtcConfirmIcon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" focusable="false">
                    <g data-confirm-icon="help-circle"><circle cx="12" cy="12" r="9"/><path d="M9.1 9a3 3 0 0 1 5.8 1c0 2-3 3-3 3m.1 3h.01"/></g>
                    <g data-confirm-icon="check-circle" style="display:none"><circle cx="12" cy="12" r="9"/><path d="m8 12 3 3 5-6"/></g>
                    <g data-confirm-icon="alert-triangle" style="display:none"><path d="m10.3 3.9-8.1 14a2 2 0 0 0 1.7 3h16.2a2 2 0 0 0 1.7-3l-8.1-14a2 2 0 0 0-3.4 0ZM12 9v4m0 4h.01"/></g>
                    <g data-confirm-icon="x-circle" style="display:none"><circle cx="12" cy="12" r="9"/><path d="m9 9 6 6m0-6-6 6"/></g>
                    <g data-confirm-icon="info" style="display:none"><circle cx="12" cy="12" r="9"/><path d="M12 11v6m0-10h.01"/></g>
                </svg>
            </div>
            <div class="modal-body">
                <h2 class="dtc-confirm-title" id="dtcConfirmTitle">Confirm action?</h2>
                <p class="dtc-confirm-message" id="dtcConfirmMessage">Please confirm that you want to continue.</p>
                <p class="dtc-confirm-error" id="dtcConfirmError" role="alert" hidden></p>
            </div>
            <div class="modal-footer">
                <button type="button" class="dtc-confirm-cancel" id="dtcConfirmCancel">Cancel</button>
                <button type="button" class="dtc-confirm-ok" id="dtcConfirmOk">Confirm</button>
            </div>
        </div>
    </div>
</div>
