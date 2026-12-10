<?php

namespace App\Services;

use App\Mail\NewsletterConfirmation;
use App\Models\NewsletterSubscriber;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\URL;
use Illuminate\Support\Str;

class NewsletterService
{
    public function subscribe(string $email, string $locale): void
    {
        $email = Str::lower(trim($email));
        $subscriber = DB::transaction(function () use ($email, $locale) {
            $now = now();
            // The database unique index, not a preflight SELECT, prevents concurrent duplicates.
            NewsletterSubscriber::query()->insertOrIgnore([
                'email' => $email, 'status' => NewsletterSubscriber::PENDING,
                'locale' => $locale, 'source' => 'blog', 'cycle' => (string) Str::uuid(),
                'subscribed_at' => $now, 'created_at' => $now, 'updated_at' => $now,
            ]);
            $subscriber = NewsletterSubscriber::where('email', $email)->lockForUpdate()->firstOrFail();

            if ($subscriber->status === NewsletterSubscriber::SUBSCRIBED) {
                return null;
            }
            if ($subscriber->status === NewsletterSubscriber::PENDING
                && $subscriber->confirmation_sent_at
                && $subscriber->confirmation_sent_at->gt($now->copy()->subSeconds(config('newsletter.resend_seconds')))) {
                return null;
            }
            if ($subscriber->status === NewsletterSubscriber::UNSUBSCRIBED) {
                $subscriber->cycle = (string) Str::uuid();
                $subscriber->subscribed_at = $now;
                // Keep the previous opt-out date until this new request is confirmed.
                $subscriber->confirmed_at = null;
            }
            $subscriber->status = NewsletterSubscriber::PENDING;
            $subscriber->locale = $locale;
            $subscriber->confirmation_sent_at = $now;
            $subscriber->save();

            return $subscriber;
        }, 3);

        if ($subscriber) {
            try {
                // Synchronous mail uses the existing Laravel transport; no queue worker required.
                Mail::to($subscriber->email)->send(new NewsletterConfirmation(
                    $subscriber->locale,
                    $this->link($subscriber, 'confirm'),
                    $this->link($subscriber, 'unsubscribe'),
                ));
            } catch (\Throwable $exception) {
                // Same public response and cooldown even on transport failure; no address/token in logs.
                Log::warning('Newsletter confirmation delivery failed.', ['exception_type' => get_class($exception)]);
            }
        }
    }

    public function link(NewsletterSubscriber $subscriber, string $action): string
    {
        $parameters = ['subscriber' => $subscriber->id, 'cycle' => $subscriber->cycle, 'lang' => $subscriber->locale];
        $route = 'newsletter.'.$action;
        // Relative signatures bind the complete path/query; the configured origin avoids Host poisoning.
        $path = $action === 'confirm'
            ? URL::temporarySignedRoute($route, now()->addMinutes(config('newsletter.confirmation_minutes')), $parameters, false)
            : URL::signedRoute($route, $parameters, null, false);

        return rtrim(config('newsletter.url'), '/').$path;
    }

    public function inspect(int $id, string $cycle): ?NewsletterSubscriber
    {
        return NewsletterSubscriber::whereKey($id)->where('cycle', $cycle)->first();
    }

    public function act(int $id, string $cycle, string $action): string
    {
        return DB::transaction(function () use ($id, $cycle, $action) {
            $subscriber = NewsletterSubscriber::whereKey($id)->lockForUpdate()->first();
            if (! $subscriber || ! hash_equals($subscriber->cycle, $cycle)) {
                return 'invalid';
            }
            if ($action === 'confirm') {
                if ($subscriber->status === NewsletterSubscriber::UNSUBSCRIBED) {
                    return 'inactive';
                }
                if ($subscriber->status === NewsletterSubscriber::SUBSCRIBED) {
                    return 'already_confirmed';
                }
                $subscriber->status = NewsletterSubscriber::SUBSCRIBED;
                $subscriber->confirmed_at = now();
                $subscriber->unsubscribed_at = null;
                $subscriber->save();

                return 'confirmed';
            }
            if ($subscriber->status === NewsletterSubscriber::UNSUBSCRIBED) {
                return 'already_unsubscribed';
            }
            $subscriber->status = NewsletterSubscriber::UNSUBSCRIBED;
            $subscriber->unsubscribed_at = now();
            $subscriber->save();

            return 'unsubscribed';
        }, 3);
    }
}
