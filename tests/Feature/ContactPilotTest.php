<?php

namespace Tests\Feature;

use App\Models\Message;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

class ContactPilotTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        // This suite never migrates or writes to the configured application database.
        config(['database.default' => 'sqlite', 'database.connections.sqlite.database' => ':memory:', 'database.connections.sqlite.url' => null]);
        Schema::create('messages', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->string('email');
            $table->text('message');
            $table->boolean('newsletter')->default(false);
            $table->timestamps();
        });
    }

    public function test_both_pilot_products_are_stored_and_included_in_notification(): void
    {
        foreach (['agrobim' => 'Agro BiM Digital', 'gbs' => 'GBS Platform'] as $id => $name) {
            $expected = "[Pilot: {$name} ({$id})]\n\nTest pilot interest.";
            Mail::shouldReceive('raw')->once()->withArgs(function ($body, $callback) use ($expected) {
                $this->assertStringContainsString($expected, $body);
                $this->assertStringContainsString('Newsletter: NE', $body);
                return is_callable($callback);
            });
            $this->postJson('/api/contact', [
                'name' => 'Pilot Test', 'email' => 'pilot@example.test',
                'message' => 'Test pilot interest.', 'product' => $id, 'newsletter' => false,
            ])->assertCreated();
            $this->assertDatabaseHas('messages', ['message' => $expected, 'newsletter' => false]);
        }
    }

    public function test_ordinary_contact_and_explicit_newsletter_opt_in(): void
    {
        Mail::shouldReceive('raw')->once()->withArgs(function ($body) {
            $this->assertStringNotContainsString('[Pilot:', $body);
            $this->assertStringContainsString('Newsletter: DA', $body);
            return true;
        });
        $this->postJson('/api/contact', [
            'name' => 'Contact Test', 'email' => 'contact@example.test',
            'message' => 'Ordinary test message.', 'newsletter' => true,
        ])->assertCreated();
        $this->assertDatabaseHas('messages', ['message' => 'Ordinary test message.', 'newsletter' => true]);
    }

    public function test_invalid_product_or_contact_details_are_rejected_without_saving(): void
    {
        Mail::shouldReceive('raw')->never();
        $base = ['name' => 'Test', 'email' => 'test@example.test', 'message' => 'Test interest.'];
        $this->postJson('/api/contact', $base + ['product' => 'unknown'])->assertUnprocessable()->assertJsonValidationErrors('product');
        $this->postJson('/api/contact', array_replace($base, ['email' => 'invalid']))->assertUnprocessable()->assertJsonValidationErrors('email');
        $this->postJson('/api/contact', array_replace($base, ['message' => '']))->assertUnprocessable()->assertJsonValidationErrors('message');
        $this->assertSame(0, Message::count());
    }
}
