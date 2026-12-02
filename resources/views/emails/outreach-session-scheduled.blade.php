@component('mail::message')
# Petra Church CRM · Evangelism & Outreach

{{ $isReminder ? 'This is a 24-hour reminder for your upcoming Outreach Session.' : 'You have been assigned to an Outreach Session in Petra.' }}

- **Session:** {{ $sessionTitle }}
- **Date:** {{ $sessionDate }}
- **Time:** {{ $timeRange }}
- **Location:** {{ $location }}
- **Assigned Role:** {{ $assignedRole }}

@component('mail::button', ['url' => $sessionUrl])
Open Outreach Session
@endcomponent

Thanks,<br>
{{ config('app.name', 'Petra Church CRM') }}
@endcomponent
