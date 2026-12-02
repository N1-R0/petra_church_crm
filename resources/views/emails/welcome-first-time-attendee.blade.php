<x-mail::message>
<div style="text-align: center; margin-bottom: 20px;">
    <img src="{{ url('/images/petra-logo.png') }}" alt="Petra logo" style="width: 56px; height: 56px; object-fit: contain; border-radius: 50%;" />
</div>

# Welcome to Petra Church

Hello {{ $memberName }},

Thank you for joining us at **{{ $sessionName }}** on {{ $sessionDate }} at {{ $location }}. We are glad you were with us and hope you felt at home.

Petra created a secure member profile to keep your attendance and care records together. This does **not** create a Petra portal login or password. If portal access is offered later, you will receive a separate secure invitation.

<x-mail::button :url="$privacyUrl">
Read the Petra Privacy Notice
</x-mail::button>

If any information you shared needs correction, or if you have a question, contact {{ $supportEmail }}.

With care,<br>
{{ config('app.organization_name', 'Petra Church') }}
</x-mail::message>