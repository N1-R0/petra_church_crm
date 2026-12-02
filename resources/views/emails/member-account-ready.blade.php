<x-mail::message>
<div style="text-align: center; margin-bottom: 20px;">
    <img src="{{ url('/images/petra-logo.png') }}" alt="Petra logo" style="width: 56px; height: 56px; object-fit: contain; border-radius: 50%;" />
</div>

# Your Petra Church CRM account is ready

Hello {{ $memberName }},

An account has been created and invited for you on **Petra Church CRM**. Once activated, you can securely view your member profile, giving history, pledges, receipts, and annual contribution statements.

Use the secure one-time setup link below to choose your password and activate your account:

<x-mail::button :url="$acceptUrl">
Complete account setup
</x-mail::button>

- **Invitation expiry:** {{ $expiresAt }}

**Privacy & Security Notice:** This email contains a one-time setup link and never includes a plaintext password, OTP, or financial contribution details. If you did not expect this email, please ignore it or report it to {{ $supportEmail }}.

Thanks,<br>
{{ config('app.name') }}
</x-mail::message>
