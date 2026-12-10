{{ __('newsletter.mail_subject') }}

{{ __('newsletter.mail_intro') }}

{{ __('newsletter.confirm_button') }}:
{!! $confirmationUrl !!}

{{ __('newsletter.mail_expiry', ['hours' => config('newsletter.confirmation_minutes') / 60]) }}

{{ __('newsletter.mail_ignore') }}

{{ __('newsletter.unsubscribe_button') }}:
{!! $unsubscribeUrl !!}

Express Web
