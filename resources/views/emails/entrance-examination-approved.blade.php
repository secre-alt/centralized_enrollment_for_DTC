<p>Hello {{ $application->first_name }},</p>
<p>Your entrance examination appointment is confirmed.</p>
<p>Booking reference: {{ $booking->reference }}<br>
Date: {{ \Carbon\Carbon::parse($booking->session->date, 'Asia/Manila')->format('l, F j, Y') }}<br>
Time: {{ \Carbon\Carbon::parse($booking->session->start_time, 'Asia/Manila')->format('g:i A') }}–{{ \Carbon\Carbon::parse($booking->session->end_time, 'Asia/Manila')->format('g:i A') }} (Philippine time)<br>
Venue: {{ $booking->session->venue }}</p>
<p>{{ $booking->session->instructions }}</p>
<p>Check your current appointment before attending. Open your existing private examination session, or <a href="{{ $url }}">check application status and request a private examination link</a>.</p>
<p>Application reference: {{ $application->reference_no }}. Contact the Registrar for review of schedule changes; online changes are unavailable.</p>
