<p>Hello {{ $applicant->name }},</p>
<p>Decision: {{ $applicant->status }}. Score: {{ $applicant->score }}</p>
@if($url)<p><a href="{{ $url }}">View Status</a></p>@endif
