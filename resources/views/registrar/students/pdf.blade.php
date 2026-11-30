<!DOCTYPE html>
<html lang="en">
<head><meta charset="UTF-8"><title>Academic record summary</title>@include('admin.reports._report-styles')</head>
<body>
<div class="footer">DTC EMS · Generated {{ now('Asia/Manila')->format('M j, Y g:i A') }} PHT</div>
<table class="brand"><tr><td><div class="college">Danao Technological College</div><div class="sub">Centralized Enrollment System</div></td><td class="title"><b>Academic record summary</b></td></tr></table>
<p>Administrative summary only. This is not an official transcript, certification of grades or graduation clearance.</p>
<table class="data"><tbody>
@foreach([
    'Student number' => $record->student_number,
    'Name' => trim(implode(' ', array_filter([$record->first_name, $record->middle_name, $record->last_name, $record->suffix]))) ?: $record->user?->name,
    'Program' => $record->program?->name,
    'Profile year level' => $record->year_level,
    'First enrollment school year' => $record->enrolled_ay,
    'Academic status' => ucfirst($record->academic_status),
    'Graduation year' => $record->graduation_year,
    'Graduation date' => $record->graduation_date?->format('M j, Y'),
] as $label => $value)
<tr><td>{{ $label }}</td><td>{{ $value ?: 'Not recorded' }}</td></tr>
@endforeach
</tbody></table>
<p>Profile year level and first enrollment school year describe the academic record, not a current enrollment term. Curriculum completion and grades are not assessed by this summary.</p>
</body></html>
