<!DOCTYPE html>
<html lang="en">
<head><meta charset="UTF-8"><title>Appointment booking summary</title>@include('admin.reports._report-styles')</head>
<body>
<div class="footer">DTC EMS · Generated {{ now('Asia/Manila')->format('M j, Y g:i A') }} PHT</div>
<table class="brand"><tr><td><div class="college">Danao Technological College</div><div class="sub">Centralized Enrollment System</div></td><td class="title"><b>{{ $appointment->status === 'confirmed' ? 'Appointment confirmation' : 'Appointment booking summary' }}</b><span>#{{ $appointment->id }}</span></td></tr></table>
<table class="data"><tbody>
@foreach([
    'Account holder' => $appointment->user?->name,
    'Reference' => $appointment->reference_number ?: '#'.$appointment->id,
    'Service' => $appointment->service?->name ?: ucwords(str_replace('_', ' ', $appointment->document_type ?? 'Appointment')),
    'Purpose' => $appointment->purpose,
    'Status' => ucfirst(str_replace('_', ' ', $appointment->status)),
    'Date (Asia/Manila)' => $appointment->slot ? \Carbon\Carbon::parse($appointment->slot->date, 'Asia/Manila')->format('M j, Y') : null,
    'Time (Asia/Manila)' => $appointment->slot ? \Carbon\Carbon::parse($appointment->slot->start_time)->format('g:i A').' – '.\Carbon\Carbon::parse($appointment->slot->end_time)->format('g:i A') : null,
    'Cancellation reason' => $appointment->cancellation_reason,
    'Rejection reason' => $appointment->rejection_reason,
] as $label => $value)
<tr><td>{{ $label }}</td><td>{{ $value ?: 'Not recorded' }}</td></tr>
@endforeach
</tbody></table>
<p>This records the booking status when downloaded. A pending booking is not confirmed. This summary is not a payment receipt, proof of attendance or authorization to release documents. Check the portal for the current schedule and status.</p>
</body></html>
