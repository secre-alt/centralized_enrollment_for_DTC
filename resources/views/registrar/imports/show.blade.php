@extends('adminlte::page')
@include('partials.navbar')
@section('title', 'Import '.$batch->reference)
@section('content_header')
    <div class="rg-import-batch-heading">
        <div>
            <h1>Import {{ $batch->reference }}</h1>
            <p>{{ ucfirst($batch->import_type) }} <span aria-hidden="true">·</span> {{ $batch->created_at->format('M j, Y g:i A') }}</p>
        </div>
        <a class="btn btn-outline-secondary" href="{{ route('registrar.imports.index') }}">Import Center</a>
    </div>
@endsection
@push('css')
<link rel="stylesheet" href="{{ asset('css/registrar-workspace.css') }}">
@endpush
@section('content')
<div class="registrar-workspace rg-import-batch">
    @if(session('success'))<div class="alert alert-success" role="status">{{ session('success') }}</div>@endif
    @if(session('provisioning_results'))<div class="alert alert-info" role="status">Invitation results: {{ session('provisioning_results')['sent'] }} sent, {{ session('provisioning_results')['failed'] }} delivery failures, {{ session('provisioning_results')['skipped'] }} skipped.</div>@endif

    <section class="card rg-import-summary" aria-labelledby="import-summary-title">
        <div class="card-body">
            <div class="rg-import-summary-heading">
                <div>
                    <span class="rg-import-status rg-import-status-{{ $batch->status }}">{{ ucfirst($batch->status) }}</span>
                    <h2 id="import-summary-title">{{ $batch->status === 'previewed' ? 'Review before importing' : 'Import summary' }}</h2>
                </div>
                @if($batch->status === 'previewed' && $batch->expires_at)
                    <p class="rg-import-expiry">Preview expires {{ $batch->expires_at->format('M j, Y g:i A') }}</p>
                @endif
            </div>

            @if($batch->status === 'previewed')
                <dl class="rg-import-stats" aria-label="Import row counts">
                    <div><dt>Ready to create</dt><dd>{{ number_format($readyToCreate) }}</dd></div>
                    <div><dt>Already exist</dt><dd>{{ number_format($batch->existing_rows) }}</dd></div>
                    <div><dt>Invalid</dt><dd>{{ number_format($batch->invalid_rows) }}</dd></div>
                    <div><dt>Total rows</dt><dd>{{ number_format($batch->total_rows) }}</dd></div>
                </dl>
                @if($batch->invalid_rows > 0)
                    <a class="btn btn-outline-secondary rg-import-report" href="{{ route('registrar.imports.report', $batch) }}">Download validation issues ({{ $batch->invalid_rows }})</a>
                @endif
                <div class="rg-import-notice" role="note">
                    <strong>Before you confirm:</strong> This imports {{ number_format($readyToCreate) }} academic {{ $readyToCreate === 1 ? 'record' : 'records' }}. Existing and invalid rows are skipped. Portal accounts and enrollments are not created, and existing records are not overwritten. Student-to-alumni promotion is separate and requires a linked student account with an approved, paid enrollment.
                </div>
                @if(!$batch->expires_at || $batch->expires_at->isPast())
                    <p class="rg-import-expired" role="alert">This preview has expired or is missing its expiry time. Upload the CSV again to create a fresh preview.</p>
                @else
                    <div class="rg-import-actions">
                        @if($readyToCreate > 0)
                            <form method="POST" action="{{ route('registrar.imports.commit', $batch) }}">
                                @csrf
                                <label class="rg-import-consent"><input type="checkbox" name="confirm" value="1" required> <span>I reviewed all {{ number_format($batch->total_rows) }} rows and understand {{ number_format($readyToCreate) }} records will be created.</span></label>
                                @error('confirm')<p class="text-danger" role="alert">{{ $message }}</p>@enderror
                                <button type="submit" class="btn btn-primary rg-import-primary-action">Confirm import</button>
                            </form>
                        @else
                            <p class="rg-import-no-create">There are no new valid rows to import.</p>
                        @endif
                        <form id="cancel-import-{{ $batch->id }}" method="POST" action="{{ route('registrar.imports.cancel', $batch) }}">
                            @csrf
                            <button type="button" class="btn btn-outline-secondary"
                                    data-dtc-confirm
                                    data-dtc-confirm-title="Cancel this import preview?"
                                    data-dtc-confirm-message="The uploaded CSV and preview for {subject} will be deleted. No academic records will be imported."
                                    data-dtc-confirm-subject="{{ $batch->reference }}"
                                    data-dtc-confirm-ok="Cancel preview"
                                    data-dtc-confirm-tone="warning"
                                    data-dtc-confirm-form="#cancel-import-{{ $batch->id }}">Cancel preview</button>
                        </form>
                    </div>
                @endif
            @elseif(in_array($batch->status, ['completed', 'partial'], true))
                <dl class="rg-import-stats {{ $batch->status === 'partial' ? 'rg-import-stats-partial' : 'rg-import-stats-results' }}" aria-label="Import result counts">
                    <div><dt>Created</dt><dd>{{ number_format($batch->created_rows) }}</dd></div>
                    <div><dt>Skipped</dt><dd>{{ number_format($batch->skipped_rows) }}</dd></div>
                    @if($batch->status === 'partial')<div><dt>Failed</dt><dd>{{ number_format($batch->failed_rows) }}</dd></div>@endif
                    <div><dt>Total rows</dt><dd>{{ number_format($batch->total_rows) }}</dd></div>
                </dl>
            @elseif($batch->status === 'expired')
                <p class="rg-import-closed-note">This preview expired before confirmation. No academic records were imported. Upload the CSV again to review a fresh preview.</p>
            @elseif($batch->status === 'cancelled')
                <p class="rg-import-closed-note">This preview was cancelled. No academic records were imported.</p>
            @endif
        </div>
    </section>

    @if($batch->status === 'previewed')
        <section class="card rg-import-preview" aria-labelledby="import-preview-title">
            <div class="card-header">
                <div><h2 id="import-preview-title">Row preview</h2><p>Review every row before confirming the import.</p></div>
                <span>Page {{ $previewRows->currentPage() }} of {{ max(1, $previewRows->lastPage()) }}</span>
            </div>
            <div class="table-responsive">
                <table class="rg-record-table dtc-mobile-records table table-hover mb-0">
                    <thead><tr><th scope="col">CSV row</th><th scope="col">Student number</th><th scope="col">Name</th><th scope="col">Email</th><th scope="col">Program</th><th scope="col">Academic details</th><th scope="col">Outcome</th><th scope="col">Validation details</th></tr></thead>
                    <tbody>
                    @forelse($previewRows as $row)
                        <tr>
                            <td data-reg-label="CSV row" data-mobile-label="CSV row">{{ $row['line'] }}</td>
                            <td data-reg-label="Student number" data-mobile-label="Student number">{{ $row['data']['student_number'] ?: '—' }}</td>
                            <td data-reg-label="Name" data-mobile-label="Name">{{ trim(implode(' ', array_filter([$row['data']['first_name'], $row['data']['middle_name'], $row['data']['last_name'], $row['data']['suffix']]))) }}</td>
                            <td data-reg-label="Email" data-mobile-label="Email">{{ $row['data']['email'] ?: 'Not provided' }}</td>
                            <td data-reg-label="Program" data-mobile-label="Program">{{ $programNames->get($row['data']['program_id']) ?: 'Not specified' }}</td>
                            <td data-reg-label="Academic details" data-mobile-label="Academic details">
                                @if($batch->import_type === 'alumni')
                                    Graduation year: {{ $row['data']['graduation_year'] ?: 'Not specified' }}<br>Graduation date: {{ $row['data']['graduation_date'] ?: 'Not specified' }}
                                @else
                                    Year level: {{ $row['data']['year_level'] ?: 'Not specified' }}<br>School year: {{ $row['data']['enrolled_ay'] ?: 'Not specified' }}
                                @endif
                            </td>
                            <td data-reg-label="Outcome" data-mobile-label="Outcome">
                                @if(!$row['valid'])<span class="rg-import-row-status rg-import-row-invalid">Invalid</span>
                                @elseif($row['existing'])<span class="rg-import-row-status rg-import-row-existing">Already exists · skipped</span>
                                @else<span class="rg-import-row-status rg-import-row-ready">Ready to create</span>@endif
                            </td>
                            <td data-reg-label="Validation details" data-mobile-label="Validation details">{{ $row['errors'] ? implode(' ', $row['errors']) : '—' }}</td>
                        </tr>
                    @empty
                        <tr><td colspan="8" class="text-center text-muted">This preview contains no rows.</td></tr>
                    @endforelse
                    </tbody>
                </table>
            </div>
            @if($previewRows->hasPages())<div class="card-footer">{{ $previewRows->links('pagination::bootstrap-4') }}</div>@endif
        </section>
    @endif

    @if($importedProfiles->isNotEmpty())
        <section class="card rg-import-invitations">
            <div class="card-header"><h2>Portal account invitations</h2></div>
            <div class="card-body">
                <p class="text-muted">Imported academic records do not have portal accounts. Select eligible records to review and send setup invitations. Recipients verify their email when they activate.</p>
                <form method="POST" action="{{ route('registrar.imports.provision-selected', $batch) }}" onsubmit="this.querySelector('button[type=submit]').disabled = true;">
                    @csrf
                    <div class="table-responsive"><table class="rg-record-table dtc-mobile-records table table-hover mb-0">
                        <thead><tr><th scope="col">Select</th><th scope="col">Student number</th><th scope="col">Name</th><th scope="col">Contact</th><th scope="col">Portal status</th></tr></thead>
                        <tbody>
                        @foreach($importedProfiles as $profile)
                            @php
                                $duplicateEmail = $profile->email && $duplicateEmails->has(mb_strtolower($profile->email));
                                $emailConflict = $profile->email && $accountEmails->has(mb_strtolower($profile->email)) && ! $profile->user;
                                $staleSending = $profile->portalInvitation && $profile->portalInvitation->status === 'sending'
                                    && (! $profile->portalInvitation->updated_at || $profile->portalInvitation->updated_at->lte(now()->subMinutes(max(1, (int) config('portal_accounts.sending_lease_minutes', 15)))));
                                $retryInvitation = $profile->portalInvitation
                                    && (in_array($profile->portalInvitation->status, ['delivery_failed', 'expired', 'revoked'], true) || $staleSending)
                                    && $profile->user && $profile->user->status === 'pending';
                                $eligibleForInvitation = filter_var($profile->email, FILTER_VALIDATE_EMAIL) && $profile->student_number && $profile->first_name && $profile->last_name && in_array($profile->academic_status, ['active', 'alumni'], true) && ! $duplicateEmail && ! $emailConflict && (! $profile->user || $retryInvitation);
                            @endphp
                            <tr>
                                <td data-reg-label="Select" data-mobile-label="Select">@if($eligibleForInvitation)<input type="checkbox" name="student_profile_ids[]" value="{{ $profile->id }}" aria-label="Select {{ $profile->student_number }}">@else<span class="text-muted">—</span>@endif</td>
                                <td data-reg-label="Student number" data-mobile-label="Student number"><a href="{{ route('registrar.students.show', $profile) }}">{{ $profile->student_number }}</a></td>
                                <td data-reg-label="Name" data-mobile-label="Name">{{ trim(implode(' ', array_filter([$profile->first_name, $profile->middle_name, $profile->last_name, $profile->suffix]))) }}</td>
                                <td data-reg-label="Contact" data-mobile-label="Contact">{{ $profile->email ?: 'Missing email' }} @if($eligibleForInvitation)<small class="d-block text-muted">Email verified on activation</small>@elseif($duplicateEmail)<small class="d-block text-danger">Ambiguous email</small>@elseif($emailConflict)<small class="d-block text-danger">Email belongs to an existing account</small>@elseif(!$profile->email)<small class="d-block text-danger">Missing email</small>@endif</td>
                                <td data-reg-label="Portal status" data-mobile-label="Portal status">{{ $profile->user ? ($profile->portalInvitation->status ?? ($profile->user->email_verified_at ? $profile->user->status : 'unverified account')) : 'No portal account' }}</td>
                            </tr>
                        @endforeach
                        </tbody>
                    </table></div>
                    <label class="rg-import-consent"><input type="checkbox" id="confirm-bulk-provision" name="confirm" value="1" required> <span>I reviewed the selected identities and authorize sending setup invitations.</span></label>
                    @error('student_profile_ids')<p class="text-danger" role="alert">{{ $message }}</p>@enderror
                    @error('confirm')<p class="text-danger" role="alert">{{ $message }}</p>@enderror
                    <button type="submit" class="btn btn-primary rg-import-primary-action">Review and send selected invitations</button>
                </form>
            </div>
        </section>
    @endif
</div>
@endsection
