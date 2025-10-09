@component('mail::message')
# Invitation to Join Family

Hello 👋,

You’ve been invited to join **{{ $familyHead->user_name }}**’s family group.

@if($isNewUser)
To accept this invitation and create your account, click the button below:

@component('mail::button', ['url' => config('app.frontend_url') . '/register?token=' . $invitation->token])
Create Account & Join Family
@endcomponent
@else
To accept this invitation, click the button below:

@component('mail::button', ['url' => config('app.frontend_url') . '/accept-invitation?token=' . $invitation->token])
Accept Invitation
@endcomponent
@endif

Thanks,  
{{ config('app.name') }}

@endcomponent
