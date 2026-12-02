<x-mail::message>
# Attendance session closed

The following attendance session has been closed and its consolidated report is ready.

- **Session:** {{ $sessionName }}
- **Date:** {{ $sessionDate }}
- **Time:** {{ $timeRange }}
- **Location:** {{ $location }}
- **Total attendance:** {{ $summary['total'] }}
- **Existing members:** {{ $summary['existing_members'] }}
- **First-time attendees:** {{ $summary['first_time_attendees'] }}

## Check-in methods

@forelse($summary['check_in_methods'] as $method => $count)
- **{{ str($method)->replace('_', ' ')->title() }}:** {{ $count }}
@empty
- No check-ins were recorded.
@endforelse

The named register remains inside Petra and is not included in email.

<x-mail::button :url="$registerUrl">
Open secure attendance register
</x-mail::button>

Thanks,<br>
{{ config('app.name', 'Petra Church CRM') }}
</x-mail::message>