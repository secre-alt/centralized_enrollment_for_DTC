<p>Hello {{ $application->first_name }},</p>
<p>Your admission documents have been confirmed. Use the private link below to request a physical entrance examination appointment. Your booking requires Admin or Registrar approval.</p>
<p><a href="{{ $url }}">Open examination appointments</a></p>
<p>Application reference: {{ $application->reference_no }}. This link grants access only to your examination booking and released result. Keep it private.</p>
<p>A portal account is available only after your passing result has been verified and released.</p>
