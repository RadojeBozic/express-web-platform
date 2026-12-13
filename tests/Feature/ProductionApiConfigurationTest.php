<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Mail;
use Tests\TestCase;

class ProductionApiConfigurationTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        config(['database.default' => 'sqlite', 'database.connections.sqlite.database' => ':memory:', 'database.connections.sqlite.url' => null]);
        Http::preventStrayRequests();
        Mail::fake();
        (require database_path('migrations/2025_07_24_093231_create_vulnerability_reports_table.php'))->up();
    }

    public function test_vulnerability_validation_and_storage_without_external_messages(): void
    {
        $this->postJson('/api/report-vulnerability', ['email' => 'invalid'])
            ->assertUnprocessable()->assertJsonValidationErrors(['name', 'email', 'description']);
        $this->assertDatabaseCount('vulnerability_reports', 0);
        $this->postJson('/api/report-vulnerability', [
            'name' => 'Local regression', 'email' => 'local@example.test',
            'url' => '', 'description' => "Synthetic summary\n\nSynthetic details",
        ])->assertCreated()->assertJsonStructure(['message']);
        $this->assertDatabaseHas('vulnerability_reports', ['email' => 'local@example.test', 'url' => null]);
        Mail::assertNothingSent();
        Http::assertNothingSent();
    }

    private function stripeRequest(int $status): void
    {
        $this->actingAs((new User)->forceFill(['id' => 9009, 'name' => 'Local tester', 'role' => 'user']), 'sanctum')
            ->postJson('/api/stripe/checkout', ['amount' => 1000, 'currency' => 'eur', 'token' => 'synthetic-test-token'])
            ->assertStatus($status);
    }

    public function test_stripe_is_blocked_in_production_even_with_a_test_key(): void
    {
        $this->app->instance('env', 'production');
        config(['services.stripe.secret' => 'sk_test_synthetic_placeholder']);
        $this->stripeRequest(404);
        Http::assertNothingSent();
    }

    public function test_stripe_rejects_live_or_missing_configuration_locally(): void
    {
        $this->app->instance('env', 'local');
        foreach (['', 'sk_live_synthetic_placeholder'] as $key) {
            config(['services.stripe.secret' => $key]);
            $this->stripeRequest(503);
        }
        Http::assertNothingSent();
    }

    public function test_local_stripe_test_transport_still_works_with_fake_http(): void
    {
        $this->app->instance('env', 'local');
        config(['services.stripe.secret' => 'sk_test_synthetic_placeholder']);
        Http::fake(['api.stripe.com/*' => Http::response(['error' => 'Synthetic test decline'], 402)]);
        $this->stripeRequest(500);
        Http::assertSent(fn ($request) => $request->url() === 'https://api.stripe.com/v1/charges'
            && $request['source'] === 'synthetic-test-token' && $request['amount'] === 1000);
        Http::assertSentCount(1);
    }

    public function test_registration_and_login_contracts_remain_available(): void
    {
        Schema::create('users', function (Blueprint $table) {
            $table->id(); $table->string('name'); $table->string('email')->unique();
            $table->string('password'); $table->string('role')->default('user');
            $table->text('message')->nullable(); $table->string('referrer')->nullable();
            $table->rememberToken(); $table->timestamps();
        });
        Schema::create('personal_access_tokens', function (Blueprint $table) {
            $table->id(); $table->morphs('tokenable'); $table->string('name');
            $table->string('token', 64)->unique(); $table->text('abilities')->nullable();
            $table->timestamp('last_used_at')->nullable(); $table->timestamp('expires_at')->nullable(); $table->timestamps();
        });
        $payload = ['name' => 'Local auth test', 'email' => 'auth@example.test', 'password' => 'synthetic-password'];
        $this->postJson('/api/register', $payload)->assertCreated()->assertJsonPath('user.email', $payload['email'])->assertJsonStructure(['token']);
        $this->postJson('/api/login', $payload)->assertOk()->assertJsonStructure(['token', 'user']);
        $this->postJson('/api/login', ['email' => $payload['email'], 'password' => 'wrong-password'])->assertUnprocessable();
        $this->assertDatabaseCount('personal_access_tokens', 2);
        // Signup.vue uses the WEB/session endpoint after obtaining the CSRF cookie.
        $webPayload = array_merge($payload, ['email' => 'web-auth@example.test', 'password_confirmation' => $payload['password']]);
        $this->getJson('/sanctum/csrf-cookie')->assertNoContent();
        $this->postJson('/register', $webPayload)->assertNoContent();
        $this->assertAuthenticated();
        $this->postJson('/logout')->assertNoContent();
        $this->postJson('/login', $webPayload)->assertNoContent();
        $this->assertAuthenticated();
        Http::assertNothingSent();
    }
}
