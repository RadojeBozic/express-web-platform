<!doctype html>
<html lang="{{ app()->getLocale() }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="referrer" content="no-referrer">
    <title>{{ __('newsletter.title') }} — Express Web</title>
    <style>
        *{box-sizing:border-box}body{margin:0;background:#020617;color:#e2e8f0;font:18px/1.6 system-ui,sans-serif;min-height:100vh;display:grid;place-items:center;padding:24px}main{width:100%;max-width:650px;border:1px solid #334155;border-radius:20px;background:#0f172a;padding:clamp(24px,5vw,48px)}h1{font-size:clamp(26px,5vw,36px);line-height:1.2}p{color:#cbd5e1}button{background:#9333ea;color:white;border:0;border-radius:8px;padding:14px 20px;font:inherit;cursor:pointer;max-width:100%;white-space:normal}button:hover{background:#7e22ce}a{color:#d8b4fe}a:focus-visible,button:focus-visible{outline:3px solid #e9d5ff;outline-offset:4px}.brand{color:#c084fc;font-weight:bold}
    </style>
</head>
<body>
<main>
    <p class="brand">Express Web</p>
    <h1>{{ __('newsletter.title') }}</h1>
    <p role="status">{{ __('newsletter.'.$outcome) }}</p>
    @if ($button)
        <form method="post" action="{{ $actionUrl }}">
            <button type="submit">{{ __('newsletter.'.$button.'_button') }}</button>
        </form>
    @endif
    <p><a href="{{ $blogUrl }}">{{ __('newsletter.back_blog') }}</a></p>
</main>
</body>
</html>
