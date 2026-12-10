<?php

namespace Tests\Feature;

use App\Mail\NewsletterConfirmation;
use App\Models\NewsletterSubscriber;
use Illuminate\Database\QueryException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Schema;
use Symfony\Component\Process\Process;
use Tests\TestCase;

class NewsletterTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        config([
            'database.default' => 'sqlite', 'database.connections.sqlite.database' => ':memory:',
            'database.connections.sqlite.url' => null, 'sanctum.stateful' => ['localhost'],
            'newsletter.url' => 'http://localhost', 'newsletter.frontend_url' => 'http://localhost',
        ]);
        $this->migration()->up();
        Mail::fake();
    }

    private function migration(): object
    {
        return require base_path('database/migrations/2026_12_10_000001_create_newsletter_subscribers_table.php');
    }

    private function signup(string $email = 'reader@example.test', string $locale = 'sr')
    {
        return $this->postJson('/api/newsletter/subscribe', compact('email', 'locale'));
    }

    private function mail(): NewsletterConfirmation
    {
        return Mail::sent(NewsletterConfirmation::class)->last();
    }

    public function test_signup_normalizes_and_records_blog_consent_without_activating_it(): void
    {
        $this->signup('  Reader@Example.TEST  ', 'de')->assertStatus(202)->assertExactJson(['message' => 'newsletter.request_received']);
        $record = NewsletterSubscriber::sole();
        $this->assertSame('reader@example.test', $record->email);
        $this->assertSame('pending', $record->status);
        $this->assertSame('de', $record->locale);
        $this->assertSame('blog', $record->source);
        $this->assertNotNull($record->subscribed_at);
        $this->assertNotNull($record->confirmation_sent_at);
        $this->assertNull($record->confirmed_at);
        Mail::assertSent(NewsletterConfirmation::class, fn ($mail) => $mail->hasTo('reader@example.test') && $mail->language === 'de');
        $this->assertStringStartsWith('http://localhost/api/newsletter/confirm/', $this->mail()->confirmationUrl);
    }

    public function test_confirmation_is_explicit_idempotent_and_localized(): void
    {
        $this->signup(locale: 'en');
        $link = $this->mail()->confirmationUrl;
        $this->get($link)->assertOk()->assertSee('Confirm subscription')->assertHeader('Referrer-Policy', 'no-referrer');
        $this->assertSame('pending', NewsletterSubscriber::sole()->status);
        // A same-site HTML form must work without a login session or CSRF bootstrap.
        $this->withHeader('Referer', $link)->post($link)->assertOk()->assertSee('Your subscription is confirmed');
        $this->assertSame('subscribed', NewsletterSubscriber::sole()->status);
        $date = NewsletterSubscriber::sole()->confirmed_at;
        $this->post($link)->assertOk()->assertSee('already been confirmed');
        $this->assertTrue($date->eq(NewsletterSubscriber::sole()->confirmed_at));
    }

    public function test_pending_resend_has_cooldown_and_subscribed_response_is_indistinguishable(): void
    {
        $first = $this->signup()->getContent();
        $this->signup('READER@example.test')->assertStatus(202)->assertContent($first);
        Mail::assertSentCount(1);
        $this->travel(5)->minutes();
        $this->signup(locale: 'en')->assertStatus(202)->assertContent($first);
        Mail::assertSentCount(2);
        $this->assertSame(1, NewsletterSubscriber::count());
        $this->post($this->mail()->confirmationUrl)->assertOk();
        $this->signup(locale: 'de')->assertStatus(202)->assertContent($first);
        Mail::assertSentCount(2);
        $this->assertSame('en', NewsletterSubscriber::sole()->locale);
    }

    public function test_unsubscribe_get_does_not_change_state_and_repeated_post_is_clear(): void
    {
        $this->signup();
        $confirm = $this->mail()->confirmationUrl;
        $unsubscribe = $this->mail()->unsubscribeUrl;
        $this->post($confirm)->assertOk();
        $this->get($unsubscribe)->assertOk()->assertSee('Potvrdite odjavu');
        $this->assertSame('subscribed', NewsletterSubscriber::sole()->status);
        $this->withHeader('Referer', $unsubscribe)->post($unsubscribe)->assertOk()->assertSee('Odjava je potvrđena');
        $record = NewsletterSubscriber::sole();
        $this->assertSame('unsubscribed', $record->status);
        $this->assertNotNull($record->unsubscribed_at);
        $this->post($unsubscribe)->assertOk()->assertSee('već odjavljena');
        $this->get($unsubscribe)->assertOk()->assertSee('već odjavljena');
        $this->post($confirm)->assertOk()->assertSee('ne može se aktivirati starim linkom');
        $this->assertSame('unsubscribed', NewsletterSubscriber::sole()->status);
    }

    public function test_resubscription_requires_new_confirmation_and_invalidates_all_old_links(): void
    {
        $this->signup();
        $old = $this->mail();
        $this->post($old->unsubscribeUrl)->assertOk(); // A pending request can also be cancelled.
        $this->signup(locale: 'de')->assertStatus(202);
        $this->assertSame('pending', NewsletterSubscriber::sole()->status);
        $this->assertNotNull(NewsletterSubscriber::sole()->unsubscribed_at);
        $this->assertSame(1, NewsletterSubscriber::count());
        Mail::assertSentCount(2);
        $new = $this->mail();
        $this->post($old->confirmationUrl)->assertForbidden();
        $this->post($old->unsubscribeUrl)->assertForbidden();
        $this->post($new->confirmationUrl)->assertOk()->assertSee('Ihre Anmeldung wurde bestätigt');
        $this->assertSame('subscribed', NewsletterSubscriber::sole()->status);
        $this->assertNull(NewsletterSubscriber::sole()->unsubscribed_at);
    }

    public function test_invalid_tampered_and_expired_links_never_change_state(): void
    {
        $this->signup();
        $mail = $this->mail();
        foreach ([$mail->confirmationUrl.'&extra=1', preg_replace('/signature=[^&]+/', 'signature=bad', $mail->unsubscribeUrl), '/api/newsletter/confirm/999?cycle=bad'] as $url) {
            $this->get($url)->assertForbidden();
            $this->post($url)->assertForbidden();
        }
        $this->travel(25)->hours();
        $this->get($mail->confirmationUrl)->assertForbidden();
        $this->post($mail->confirmationUrl)->assertForbidden();
        $this->assertSame('pending', NewsletterSubscriber::sole()->status);
        // Opt-out links remain useful after the confirmation expires.
        $this->get($mail->unsubscribeUrl)->assertOk();
        $this->post($mail->unsubscribeUrl)->assertOk();
        $this->assertSame('unsubscribed', NewsletterSubscriber::sole()->status);
    }

    public function test_validation_and_ip_rate_limit(): void
    {
        $this->signup('bad')->assertUnprocessable()->assertJsonValidationErrors('email');
        $this->signup(locale: 'fr')->assertUnprocessable()->assertJsonValidationErrors('locale');
        $this->assertSame(0, NewsletterSubscriber::count());
        for ($i = 0; $i < 3; $i++) {
            $this->signup()->assertStatus(202);
        }
        $this->signup()->assertStatus(429);
        Mail::assertSentCount(1);
    }

    public function test_mail_transport_failure_keeps_pending_status_and_generic_response(): void
    {
        Mail::shouldReceive('to')->once()->andThrow(new \RuntimeException('Test transport failure'));
        $this->signup()->assertStatus(202)->assertExactJson(['message' => 'newsletter.request_received']);
        $this->assertSame('pending', NewsletterSubscriber::sole()->status);
        $this->assertNotNull(NewsletterSubscriber::sole()->confirmation_sent_at);
    }

    public function test_mail_templates_render_in_all_languages(): void
    {
        foreach (['sr' => 'Potvrdite prijavu', 'en' => 'Confirm subscription', 'de' => 'Anmeldung bestätigen'] as $locale => $label) {
            $record = new NewsletterSubscriber(['id' => 1, 'cycle' => 'test-cycle', 'locale' => $locale]);
            $record->id = 1;
            $service = app(\App\Services\NewsletterService::class);
            $confirm = $service->link($record, 'confirm');
            $unsubscribe = $service->link($record, 'unsubscribe');
            $manager = new \Illuminate\Mail\MailManager($this->app);
            config(['mail.default' => 'array', 'mail.from.address' => 'newsletter@example.test']);
            $manager->to('reader@example.test')->send(new NewsletterConfirmation($locale, $confirm, $unsubscribe));
            $message = $manager->mailer()->getSymfonyTransport()->messages()->last()->getOriginalMessage();
            $html = $message->getHtmlBody();
            $this->assertStringContainsString($label, $html);
            $this->assertStringContainsString('lang="'.$locale.'"', $html);
            $this->assertStringContainsString($confirm, $message->getTextBody());
            $this->assertStringContainsString($unsubscribe, $message->getTextBody());
            $this->assertStringNotContainsString('&amp;', $message->getTextBody());
            $this->assertStringNotContainsString('newsletter.', $message->getSubject());
            preg_match('/href="([^"]+)"/', $html, $matches);
            $this->assertSame($confirm, html_entity_decode($matches[1]));
        }
    }

    public function test_database_unique_constraint_rejects_a_duplicate(): void
    {
        $this->signup();
        $attributes = NewsletterSubscriber::sole()->getAttributes();
        unset($attributes['id']);
        $this->expectException(QueryException::class);
        DB::table('newsletter_subscribers')->insert($attributes);
    }

    public function test_concurrent_requests_create_one_subscriber_and_reserve_one_mail(): void
    {
        $database = tempnam(sys_get_temp_dir(), 'ew003-');
        try {
            DB::purge('sqlite');
            config(['database.connections.sqlite.database' => $database]);
            $this->migration()->up();
            DB::statement('PRAGMA journal_mode=WAL');
            $processes = [];
            $start = microtime(true) + 1;
            foreach (['READER@EXAMPLE.TEST', 'reader@example.test', 'Reader@Example.Test'] as $email) {
                $process = new Process([PHP_BINARY, base_path('tests/Support/newsletter-concurrent.php'), $database, $email, (string) $start], base_path());
                $process->start();
                $processes[] = $process;
            }
            $sent = 0;
            foreach ($processes as $process) {
                $process->wait();
                $this->assertTrue($process->isSuccessful(), $process->getErrorOutput().$process->getOutput());
                $sent += (int) $process->getOutput();
            }
            $this->assertSame(1, NewsletterSubscriber::count());
            $this->assertSame(1, $sent);
            $this->migration()->down();
            $this->assertFalse(Schema::hasTable('newsletter_subscribers'));
        } finally {
            DB::purge('sqlite');
            foreach ([$database, $database.'-wal', $database.'-shm'] as $file) {
                if (file_exists($file)) {
                    unlink($file);
                }
            }
        }
    }
}
