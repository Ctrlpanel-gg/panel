@component('mail::message')
# {{ __('Test email') }}

{{ __('This is a test email from CtrlPanel.') }}

{{ __('If you received this email, your mail/SMTP settings are working correctly.') }}

{{ __('Thanks') }},<br>
{{ config('app.name') }}
@endcomponent
