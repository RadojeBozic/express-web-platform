<!doctype html>
<html lang="{{ $language }}">
<body style="font-family:Arial,sans-serif;color:#172033;line-height:1.6">
    <h1>{{ __('newsletter.mail_subject') }}</h1>
    <p>{{ __('newsletter.mail_intro') }}</p>
    <p><a href="{{ $confirmationUrl }}">{{ __('newsletter.confirm_button') }}</a></p>
    <p>{{ __('newsletter.mail_expiry', ['hours' => config('newsletter.confirmation_minutes') / 60]) }}</p>
    <p>{{ __('newsletter.mail_ignore') }}</p>
    <p><a href="{{ $unsubscribeUrl }}">{{ __('newsletter.unsubscribe_button') }}</a></p>
    <p>Express Web</p>
</body>
</html>
