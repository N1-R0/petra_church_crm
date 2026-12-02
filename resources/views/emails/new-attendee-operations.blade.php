<x-mail::message>
# First-time attendee checked in

A first-time attendee was registered during an open Petra attendance session.

- **Attendee:** {{ $attendeeName }}
- **Session:** {{ $sessionName }}
- **Date:** {{ $sessionDate }}
- **Location:** {{ $location }}

For privacy, age, home address, and other personal details are not included in this email. Use your authorized Petra account to review the profile and coordinate appropriate onboarding.

<x-mail::button :url="$memberUrl">
Review attendee in Petra
</x-mail::button>

Thanks,<br>
{{ config('app.name', 'Petra Church CRM') }}
</x-mail::message>