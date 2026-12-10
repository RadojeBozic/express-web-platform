<?php

// Isolated subprocess used only by NewsletterTest; never uses the application database or SMTP.
require __DIR__.'/../../vendor/autoload.php';
$app = require __DIR__.'/../../bootstrap/app.php';
$app->make(\Illuminate\Contracts\Console\Kernel::class)->bootstrap();
config([
    'database.default' => 'sqlite', 'database.connections.sqlite.database' => $argv[1],
    'database.connections.sqlite.url' => null, 'mail.default' => 'array',
    'mail.from.address' => 'newsletter@example.test', 'newsletter.url' => 'http://localhost',
]);
\Illuminate\Support\Facades\DB::statement('PRAGMA busy_timeout=10000');
while (microtime(true) < (float) $argv[3]) {
    usleep(1000);
}
app(\App\Services\NewsletterService::class)->subscribe($argv[2], 'sr');
echo \Illuminate\Support\Facades\Mail::getSymfonyTransport()->messages()->count();
