@component('mail::message')
# Petra Church CRM · Pastoral Care

A new Prayer Request has been submitted in Petra. Sign in securely to review the request.

- **Reference:** {{ $reference }}
- **Submission Date:** {{ $submittedDate }}
- **Category:** {{ $category }}
- **Confidentiality Classification:** {{ $confidentiality }}

For privacy and confidentiality protection, prayer request details are never included in email notifications.

@component('mail::button', ['url' => $reviewUrl])
Review in Petra Pastoral Care
@endcomponent

Thanks,<br>
{{ config('app.name', 'Petra Church CRM') }}
@endcomponent
