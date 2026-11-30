<!DOCTYPE html>
<html lang="en">
<head><meta charset="UTF-8"><title>Saved timetable</title>@include('admin.reports._report-styles')</head>
<body>
<div class="footer">DTC EMS · Generated {{ now('Asia/Manila')->format('M j, Y g:i A') }} PHT</div>
<table class="brand"><tr><td><div class="college">Danao Technological College</div><div class="sub">{{ $draft->program?->name }} · Year {{ $draft->year_level }}</div></td><td class="title"><b>Saved timetable — {{ $draft->group_code }}</b><span>{{ $draft->school_year }} · Semester {{ $draft->semester }}</span></td></tr></table>
<p>Status: {{ ucfirst($draft->status) }}. {{ $draft->is_demo ? 'Demonstration only; not a live class schedule.' : ($draft->status === 'published' ? 'Published timetable.' : 'Draft only; not a published class schedule.') }} Saved assignments only; unsaved editor changes are excluded.</p>
<table class="data"><thead><tr><th>Subject</th><th>Meeting days</th><th>Time</th><th>Room</th><th>Instructor</th><th>Recorded issue</th></tr></thead><tbody>
@forelse($rows as $row)
<tr>
<td>{{ $subjects->get($row['subject_id'] ?? null)?->subject_code ?? 'Unknown subject' }}<br>{{ $subjects->get($row['subject_id'] ?? null)?->subject_name }}</td>
<td>{{ $row['pattern'] ?? 'Not assigned' }}</td><td>{{ ($row['start'] ?? '') ?: 'Not assigned' }} – {{ ($row['end'] ?? '') ?: 'Not assigned' }}</td>
<td>{{ $resources->get($row['room_id'] ?? null)?->name ?? 'Not assigned' }}</td><td>{{ $resources->get($row['instructor_id'] ?? null)?->name ?? 'Not assigned' }}</td><td>{{ $row['issue'] ?? '—' }}</td>
</tr>
@empty
<tr><td colspan="6">No saved assignments.</td></tr>
@endforelse
</tbody></table>
<p>Days: MO Monday, TU Tuesday, WE Wednesday, TH Thursday, FR Friday, SA Saturday, SU Sunday. MWF Monday/Wednesday/Friday; TTH Tuesday/Thursday. Times are Asia/Manila.</p>
</body></html>
