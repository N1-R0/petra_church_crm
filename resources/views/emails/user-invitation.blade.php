<x-mail::message>
<div style="text-align: center; margin-bottom: 20px;">
    <img src="{{ url('/images/petra-logo.png') }}" alt="Petra logo" style="width: 56px; height: 56px; object-fit: contain; border-radius: 50%;" />
</div>

# You are invited to Petra Church CRM

You have been invited to complete your account setup for **Petra Church CRM**.

Use the secure one-time link below to continue and choose your permanent password.

<x-mail::button :url="$acceptUrl">
Complete account setup
</x-mail::button>

- **Assigned role:** {{ ucfirst($role) }}
- **Invitation expires:** {{ $expiresAt ?? '48 hours' }}

**Security & Privacy Notice:** Petra staff will never ask for your password or send a plaintext password by email. If you did not expect this invitation, please ignore this email or report it to {{ $supportEmail ?? 'finance@petrachurch.org' }}.

Thanks,<br>
{{ config('app.name') }}
</x-mail::message>
