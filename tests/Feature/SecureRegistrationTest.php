<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Auth\Events\Registered;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Schema;
use Laravel\Sanctum\PersonalAccessToken;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class SecureRegistrationTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        config(['database.default' => 'sqlite', 'database.connections.sqlite.database' => ':memory:', 'database.connections.sqlite.url' => null]);
        Mail::fake();
        Http::preventStrayRequests();
        (require database_path('migrations/2014_10_12_000000_create_users_table.php'))->up();
        (require database_path('migrations/2025_06_29_061507_add_details_to_users_table.php'))->up();
        Schema::create('personal_access_tokens', function (Blueprint $table) {
            $table->id(); $table->morphs('tokenable'); $table->string('name');
            $table->string('token', 64)->unique(); $table->text('abilities')->nullable();
            $table->timestamp('last_used_at')->nullable(); $table->timestamp('expires_at')->nullable(); $table->timestamps();
        });
    }

    public static function endpoints(): array
    {
        return ['API' => ['/api/register', 201], 'WEB/session' => ['/register', 204]];
    }

    private function payload(string $email = 'register@example.test'): array
    {
        return ['name' => 'Local registration', 'email' => $email, 'password' => 'synthetic-password', 'password_confirmation' => 'synthetic-password', 'referrer' => 'google'];
    }

    #[DataProvider('endpoints')]
    public function test_public_registration_sets_existing_user_role_and_preserves_authentication(string $endpoint, int $status): void
    {
        Event::fake([Registered::class]);
        $response = $this->postJson($endpoint, $this->payload())->assertStatus($status);
        $user = User::sole();
        $this->assertSame('user', $user->role);
        $this->assertTrue(Hash::check('synthetic-password', $user->password));
        $this->assertNull($user->email_verified_at);
        if ($status === 201) {
            $response->assertJsonPath('user.role', 'user')->assertJsonMissingPath('user.password');
            $this->assertSame($user->id, PersonalAccessToken::findToken($response->json('token'))->tokenable_id);
            $this->withToken($response->json('token'))->getJson('/api/user')->assertOk()->assertJsonPath('role', 'user');
        } else {
            $this->assertAuthenticatedAs($user, 'web');
            $this->getJson('/api/user')->assertOk()->assertJsonPath('role', 'user');
            Event::assertDispatched(Registered::class, fn ($event) => $event->user->id === $user->id && $event->user->role === 'user');
        }
        $this->getJson('/api/users')->assertForbidden();
        $this->patchJson('/api/users/'.$user->id.'/role', ['role' => 'admin'])->assertForbidden();
        $this->assertSame('user', $user->fresh()->role);
        Mail::assertNothingSent();
        Http::assertNothingSent();
    }

    public static function roleAttempts(): array
    {
        $cases = [];
        foreach (['/api/register', '/register'] as $endpoint) {
            foreach (['superadmin', 'admin', 'user', null, ['superadmin']] as $key => $role) {
                $cases[$endpoint.' '.$key] = [$endpoint, $role];
            }
        }
        return $cases;
    }

    #[DataProvider('roleAttempts')]
    public function test_client_cannot_supply_any_role_even_empty_or_nested(string $endpoint, mixed $role): void
    {
        $this->postJson($endpoint, array_merge($this->payload(), ['role' => $role]))
            ->assertUnprocessable()->assertJsonValidationErrors('role');
        $this->assertDatabaseCount('users', 0);
        $this->assertDatabaseCount('personal_access_tokens', 0);
        $this->assertGuest('web');
    }

    public function test_privileged_identity_and_verification_attributes_are_rejected_in_both_flows(): void
    {
        $protected = [
            'roles' => ['superadmin'], 'role_id' => 1, 'role_ids' => [1],
            'is_admin' => true, 'is_superadmin' => true, 'isAdmin' => true, 'isSuperAdmin' => true,
            'admin' => true, 'superadmin' => true, 'permissions' => ['*'], 'permission_ids' => [1],
            'privileges' => ['*'], 'abilities' => ['*'], 'email_verified_at' => '2026-01-01',
            'verified_at' => '2026-01-01', 'verified' => true, 'is_verified' => true,
            'is_active' => true, 'status' => 'admin', 'id' => 1, 'user_id' => 1, 'remember_token' => 'synthetic',
        ];
        Event::fake([Registered::class]);
        foreach (['/api/register', '/register'] as $endpoint) {
            $this->postJson($endpoint, array_merge($this->payload(), $protected))
                ->assertUnprocessable()->assertJsonValidationErrors(array_keys($protected));
        }
        $this->assertDatabaseCount('users', 0);
        $this->assertDatabaseCount('personal_access_tokens', 0);
        Event::assertNotDispatched(Registered::class);
    }

    public function test_legacy_special_email_never_creates_an_administrator(): void
    {
        foreach (['/api/register', '/register'] as $endpoint) {
            $this->postJson($endpoint, $this->payload('admin@example.com'))->assertStatus($endpoint === '/register' ? 204 : 201);
            $user = User::sole();
            $this->assertSame('user', $user->role);
            // Reset only the isolated test fixture between the two endpoints.
            auth('web')->logout();
            $user->tokens()->delete();
            $user->delete();
        }
    }

    public function test_registration_uses_only_allowed_fields_and_the_database_default_is_user(): void
    {
        $id = \Illuminate\Support\Facades\DB::table('users')->insertGetId([
            'name' => 'DB default', 'email' => 'default@example.test', 'password' => Hash::make('synthetic-password'),
        ]);
        $this->assertSame('user', User::findOrFail($id)->role);
        foreach (['/api/register', '/register'] as $index => $endpoint) {
            $payload = array_merge($this->payload('allowlist'.$index.'@example.test'), [
                'user' => ['role' => 'superadmin'], 'attributes' => ['role' => 'superadmin'],
                'unexpected' => 'ignored', 'message' => 'Legitimate API note',
            ]);
            $this->postJson($endpoint, $payload)->assertStatus($endpoint === '/register' ? 204 : 201);
            $user = User::where('email', $payload['email'])->sole();
            $this->assertSame('user', $user->role);
            $this->assertNull($user->getAttribute('unexpected'));
            $this->assertNull($user->getAttribute('attributes'));
            $this->assertSame($index === 0 ? 'Legitimate API note' : null, $user->message);
            auth('web')->logout();
        }
    }

    public function test_validation_is_clear_localized_and_preserves_password_confirmation_and_duplicate_checks(): void
    {
        foreach (['sr', 'en', 'de'] as $locale) {
            app()->setLocale($locale);
            foreach (['/api/register', '/register'] as $endpoint) {
                $this->postJson($endpoint, array_merge($this->payload(), ['is_admin' => true]))
                    ->assertUnprocessable()->assertJsonPath('errors.is_admin.0', __('registration.protected_field'));
            }
            $this->assertNotSame('registration.protected_field', __('registration.protected_field'));
        }
        foreach (['/api/register', '/register'] as $endpoint) {
            $this->postJson($endpoint, array_merge($this->payload(), ['password_confirmation' => 'mismatch']))
                ->assertUnprocessable()->assertJsonValidationErrors('password');
            $this->postJson($endpoint, ['email' => 'invalid'])->assertUnprocessable()->assertJsonValidationErrors(['name', 'email', 'password']);
        }
        $this->postJson('/api/register', $this->payload())->assertCreated();
        $this->postJson('/register', $this->payload())->assertUnprocessable()->assertJsonValidationErrors('email');
        $this->assertDatabaseCount('users', 1);
    }

    public function test_model_mass_assignment_cannot_change_roles_or_verification(): void
    {
        $user = new User(array_merge($this->payload(), ['role' => 'superadmin', 'is_admin' => true, 'email_verified_at' => now()]));
        $this->assertSame('user', $user->role);
        $this->assertNull($user->email_verified_at);
        $this->assertNull($user->getAttribute('is_admin'));
        $existing = $this->existingUser('superadmin');
        $existing->fill(['role' => 'user', 'email_verified_at' => now()])->save();
        $this->assertSame('superadmin', $existing->fresh()->role);
        $this->assertNull($existing->fresh()->email_verified_at);
    }

    private function existingUser(string $role = 'user'): User
    {
        $user = new User(['name' => 'Existing '.$role, 'email' => $role.uniqid().'@example.test', 'password' => 'synthetic-password']);
        $user->role = $role;
        $user->save();
        return $user;
    }

    public static function existingRoles(): array
    {
        return ['user' => ['user'], 'admin' => ['admin'], 'superadmin' => ['superadmin']];
    }

    #[DataProvider('existingRoles')]
    public function test_existing_users_keep_role_password_and_login_in_api_and_web(string $role): void
    {
        $user = $this->existingUser($role);
        $before = $user->getAttributes();
        $credentials = ['email' => $user->email, 'password' => 'synthetic-password'];
        $response = $this->postJson('/api/login', $credentials)->assertOk()->assertJsonPath('user.role', $role);
        $this->assertSame($user->id, PersonalAccessToken::findToken($response->json('token'))->tokenable_id);
        $this->postJson('/login', $credentials)->assertNoContent();
        $this->assertAuthenticatedAs($user, 'web');
        $this->getJson('/api/user')->assertOk()->assertJsonPath('role', $role);
        $this->assertSame($before['password'], $user->fresh()->password);
        $this->assertSame($role, $user->fresh()->role);
    }

    public function test_guests_and_ordinary_users_cannot_manage_users_or_escalate_via_role_endpoint(): void
    {
        $target = $this->existingUser();
        $this->getJson('/api/users')->assertUnauthorized();
        $this->patchJson('/api/users/'.$target->id.'/role', ['role' => 'admin'])->assertUnauthorized();
        $this->deleteJson('/api/users/'.$target->id)->assertUnauthorized();
        $ordinary = $this->existingUser();
        $this->actingAs($ordinary, 'sanctum');
        $this->getJson('/api/users')->assertForbidden();
        $this->patchJson('/api/users/'.$ordinary->id.'/role', ['role' => 'admin'])->assertForbidden();
        $this->patchJson('/api/users/'.$target->id.'/role', ['role' => 'admin'])->assertForbidden();
        $this->deleteJson('/api/users/'.$target->id)->assertForbidden();
        $this->assertSame('user', $target->fresh()->role);
        $this->assertSame('user', $ordinary->fresh()->role);
    }

    public static function administrators(): array
    {
        return ['admin' => ['admin'], 'superadmin' => ['superadmin']];
    }

    #[DataProvider('administrators')]
    public function test_authorized_administration_preserves_existing_role_policy(string $role): void
    {
        $actor = $this->existingUser($role);
        $target = $this->existingUser();
        $protected = $this->existingUser('superadmin');
        $this->actingAs($actor, 'sanctum');
        $this->getJson('/api/users')->assertOk()->assertJsonFragment(['email' => $target->email]);
        $this->patchJson('/api/users/'.$target->id.'/role', ['role' => 'admin'])->assertOk();
        $this->assertSame('admin', $target->fresh()->role);
        $this->patchJson('/api/users/'.$target->id.'/role', ['role' => 'user'])->assertOk();
        $this->assertSame('user', $target->fresh()->role);
        $this->patchJson('/api/users/'.$target->id.'/role', ['role' => 'superadmin'])->assertUnprocessable();
        $this->patchJson('/api/users/'.$protected->id.'/role', ['role' => 'user'])->assertForbidden();
        $this->deleteJson('/api/users/'.$protected->id)->assertForbidden();
        $this->assertSame('superadmin', $protected->fresh()->role);
        $this->deleteJson('/api/users/'.$target->id)->assertOk();
        $this->assertDatabaseMissing('users', ['id' => $target->id]);
        $this->assertSame($role, $actor->fresh()->role);
    }
}
