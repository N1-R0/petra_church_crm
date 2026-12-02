<x-mail::message>
<div style="text-align: center; margin-bottom: 20px;">
    <img src="{{ url('/images/petra-logo.png') }}" alt="Petra logo" style="width: 56px; height: 56px; object-fit: contain; border-radius: 50%;" />
</div>

# Your sign-in code

Use the code below to complete your sign-in to **Petra Church CRM**.

<strong style="font-size: 2rem; letter-spacing: 0.2em;">{{ $otp }}</strong>

This code expires in {{ $expiresInMinutes }} minutes. If you did not initiate this sign-in, please ignore this message.

Thanks,<br>
{{ config('app.name') }}
</x-mail::message>
