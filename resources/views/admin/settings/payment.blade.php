@extends('adminlte::page')
@include('partials.navbar')

@section('title', 'Payment Settings')

@section('content_header')
    <div class="dtc-page-header">
        <div>
            <h4 class="mb-0 font-weight-bold u-text">Payment Settings</h4>
            <nav aria-label="breadcrumb">
                <ol class="breadcrumb mb-0 p-0">
                    <li class="breadcrumb-item"><a href="{{ route('admin.dashboard') }}" class="u-text-secondary">Dashboard</a></li>
                    <li class="breadcrumb-item"><a href="{{ route('admin.settings.index') }}" class="u-text-secondary">Settings</a></li>
                    <li class="breadcrumb-item active" aria-current="page">Payment</li>
                </ol>
            </nav>
        </div>

        <button type="submit" form="payment-settings-form" class="btn btn-primary">
            <i data-lucide="save" class="mr-1"></i> Save changes
        </button>
    </div>
@endsection

@section('content')
<div class="row admin-settings-page">

    {{-- Payment Settings panels --}}
    <div class="col-12">

        @if ($errors->any())
            <div class="alert alert-danger">{{ $errors->first() }}</div>
        @endif

        <div class="row">
            {{-- Fee & GCash Details --}}
            <div class="col-lg-7 mb-3">
                <div class="card h-100">
                    <div class="card-body">
                        <div class="settings-section-title">
                            <div class="settings-section-icon is-primary">
                                <i data-lucide="banknote"></i>
                            </div>
                            <h3>Fee &amp; GCash Details</h3>
                        </div>

                        <form id="payment-settings-form" method="POST" action="{{ route('admin.settings.payment.update') }}">
                            @csrf
                            @method('PUT')

                            <div class="form-group">
                                <label for="admin-settings-payment-enrollment-fee-1">Enrollment Fee (&#8369;)</label>
                                <input id="admin-settings-payment-enrollment-fee-1" type="number"
                                       name="enrollment_fee"
                                       step="0.01"
                                       min="0"
                                       value="{{ old('enrollment_fee', $settings->enrollment_fee ?? 500) }}"
                                       class="form-control @error('enrollment_fee') is-invalid @enderror" @error('enrollment_fee') aria-invalid="true" aria-describedby="enrollment_fee-error" @enderror
                                       required>
                                @error('enrollment_fee')<span class="invalid-feedback" id="enrollment_fee-error">{{ $message }}</span>@enderror
                            </div>

                            <hr>
                            <h5 class="font-weight-bold mb-3">Document Request Fees</h5>
                            <p class="u-text-secondary-sm">Set the fee per copy. These Admin-managed rates apply to new alumni requests; existing requests keep their recorded fees. The Cashier records payment and the Registrar manages document status.</p>
                            @foreach ([
                                'tor' => ['Transcript of Records', 50],
                                'diploma' => ['Diploma', 100],
                                'certification' => ['Certification', 30],
                                'true_copy' => ['True Copy of Records', 50],
                            ] as $type => [$label, $defaultFee])
                                <div class="form-group">
                                    <label for="document_fee_{{ $type }}">{{ $label }} fee (&#8369; per copy)</label>
                                    <input id="document_fee_{{ $type }}" type="number" name="document_fee_{{ $type }}"
                                           step="0.01" min="0" max="999999.99"
                                           value="{{ old('document_fee_' . $type, $settings->{'document_fee_' . $type} ?? $defaultFee) }}"
                                           class="form-control @error('document_fee_' . $type) is-invalid @enderror" @error('document_fee_' . $type) aria-invalid="true" aria-describedby="document_fee_{{ $type }}-error" @enderror required>
                                    @error('document_fee_' . $type)<span class="invalid-feedback" id="document_fee_{{ $type }}-error">{{ $message }}</span>@enderror
                                </div>
                            @endforeach

                            <div class="form-group">
                                <label for="admin-settings-payment-gcash-name-2">GCash Account Name</label>
                                <input id="admin-settings-payment-gcash-name-2" type="text"
                                       name="gcash_name"
                                       value="{{ old('gcash_name', $settings->gcash_name ?? '') }}"
                                       class="form-control @error('gcash_name') is-invalid @enderror" @error('gcash_name') aria-invalid="true" aria-describedby="gcash_name-error" @enderror
                                       placeholder="e.g. DTC Cashier">
                                @error('gcash_name')<span class="invalid-feedback" id="gcash_name-error">{{ $message }}</span>@enderror
                            </div>

                            <div class="form-group">
                                <label for="admin-settings-payment-gcash-number-3">GCash Number</label>
                                <input id="admin-settings-payment-gcash-number-3" type="text"
                                       name="gcash_number"
                                       value="{{ old('gcash_number', $settings->gcash_number ?? '') }}"
                                       class="form-control @error('gcash_number') is-invalid @enderror" @error('gcash_number') aria-invalid="true" aria-describedby="gcash_number-error" @enderror
                                       placeholder="e.g. 09XXXXXXXXX"
                                       maxlength="11">
                                @error('gcash_number')<span class="invalid-feedback" id="gcash_number-error">{{ $message }}</span>@enderror
                            </div>

                            <div class="form-group mb-0">
                                <label for="admin-settings-payment-payment-deadline-4">Payment Deadline (days after approval)</label>
                                <input id="admin-settings-payment-payment-deadline-4" type="number"
                                       name="payment_deadline"
                                       min="1"
                                       value="{{ old('payment_deadline', $settings->payment_deadline ?? '') }}"
                                       class="form-control @error('payment_deadline') is-invalid @enderror" @error('payment_deadline') aria-invalid="true" aria-describedby="payment_deadline-error" @enderror
                                       placeholder="e.g. 7">
                                @error('payment_deadline')<span class="invalid-feedback" id="payment_deadline-error">{{ $message }}</span>@enderror
                            </div>
                        </form>
                    </div>
                </div>
            </div>

            {{-- GCash QR Code --}}
            <div class="col-lg-5 mb-3">
                <div class="card h-100">
                    <div class="card-body">
                        <div class="settings-section-title">
                            <div class="settings-section-icon is-warning">
                                <i data-lucide="qr-code"></i>
                            </div>
                            <h3>GCash QR Code</h3>
                        </div>

                        @php
                            $qrPath = $settings->gcash_qr_path ?? null;
                            $qrExists = $qrPath && \Illuminate\Support\Facades\Storage::disk('local')->exists($qrPath);
                        @endphp

                        @if ($qrExists)
                            <div class="mb-3">
                                <p style="font-size:12px; color:var(--dtc-text-secondary); margin-bottom:8px;">Current QR Code:</p>
                                <img src="{{ route('admin.settings.payment.qr.preview') }}"
                                     alt="GCash QR Code"
                                     style="width:160px; height:160px; object-fit:contain;
                                            border:1.5px solid var(--dtc-border); border-radius:12px; padding:8px;">
                            </div>
                        @else
                            <div class="settings-qr-warning">
                                <i data-lucide="alert-triangle" class="mr-2"></i>
                                No QR code uploaded yet. Students will see a placeholder on the payment page.
                            </div>
                        @endif

                        <form method="POST"
                              action="{{ route('admin.settings.payment.qr') }}"
                              enctype="multipart/form-data">
                            @csrf

                            <div class="form-group">
                                <label for="admin-settings-payment-gcash-qr-5">Upload New QR Image</label>
                                <div class="u-text-xs-hint">PNG or JPG, max 2 MB.</div>
                                <input id="admin-settings-payment-gcash-qr-5" type="file"
                                       name="gcash_qr"
                                       accept=".jpg,.jpeg,.png"
                                       class="form-control-file settings-file-control"
                                       required>
                                @error('gcash_qr')
                                    <p style="color:#DC2626; font-size:12px; margin-top:4px;">{{ $message }}</p>
                                @enderror
                            </div>

                            <button type="submit" class="btn btn-primary">
                                <i data-lucide="upload" class="mr-1"></i> Upload QR Code
                            </button>
                        </form>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>
@endsection

@push('css')
<link rel="stylesheet" href="{{ asset('css/admin-settings.css') }}?v={{ filemtime(public_path('css/admin-settings.css')) }}">
@endpush
