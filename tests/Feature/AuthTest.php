<?php

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
use Laravel\Sanctum\PersonalAccessToken;

uses(RefreshDatabase::class);

function registerPayload(array $overrides = []): array
{
    return array_merge([
        'name' => 'Sokha',
        'email' => 'sokha@example.com',
        'password' => 'correct-horse-battery',
        'timezone' => 'Asia/Phnom_Penh',
    ], $overrides);
}

describe('register', function () {
    it('creates a user with a uuid and returns a token', function () {
        $response = $this->postJson('/api/v1/auth/register', registerPayload());

        $response->assertCreated()
            ->assertJsonStructure(['token', 'expires_at', 'user' => ['id', 'name', 'email', 'timezone', 'created_at']])
            ->assertJsonPath('user.email', 'sokha@example.com')
            ->assertJsonMissingPath('user.password');

        expect(Str::isUuid($response->json('user.id')))->toBeTrue();
        $this->assertDatabaseHas('users', ['email' => 'sokha@example.com', 'timezone' => 'Asia/Phnom_Penh']);
    });

    it('rejects a duplicate email', function () {
        User::factory()->create(['email' => 'sokha@example.com']);

        $this->postJson('/api/v1/auth/register', registerPayload(['email' => 'Sokha@Example.com']))
            ->assertUnprocessable()
            ->assertJsonValidationErrors('email');
    });

    it('validates required fields, password length and time zone', function () {
        $this->postJson('/api/v1/auth/register', registerPayload(['password' => 'short', 'timezone' => 'Mars/Base']))
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['password', 'timezone']);

        $this->postJson('/api/v1/auth/register', [])
            ->assertUnprocessable()
            ->assertJsonStructure(['message', 'errors' => ['name', 'email', 'password', 'timezone']]);
    });

    // bcrypt reads only the first 72 bytes, so a longer password would match any password
    // with the same start. Reject it instead of storing something weaker than it looks.
    it('accepts a password of 72 bytes and rejects a longer one, counted in bytes', function () {
        $this->postJson('/api/v1/auth/register', registerPayload(['password' => str_repeat('a', 72)]))
            ->assertCreated();

        $this->postJson('/api/v1/auth/register', registerPayload([
            'email' => 'long@example.com',
            'password' => str_repeat('a', 73),
        ]))->assertUnprocessable()->assertJsonValidationErrors('password');

        // 25 Khmer letters are 75 bytes in UTF-8.
        $this->postJson('/api/v1/auth/register', registerPayload([
            'email' => 'khmer@example.com',
            'password' => str_repeat('ក', 25),
        ]))->assertUnprocessable()->assertJsonValidationErrors('password');
    });

    it('ignores server-owned fields sent by the client', function () {
        $this->postJson('/api/v1/auth/register', registerPayload([
            'id' => (string) Str::uuid(),
            'user_id' => (string) Str::uuid(),
            'current_streak' => 99,
            'email_verified_at' => now()->toIso8601String(),
        ]))->assertCreated()
            ->assertJsonPath('user.current_streak', 0)
            ->assertJsonPath('user.email_verified_at', null);
    });
});

describe('login', function () {
    it('returns a token for the right password', function () {
        User::factory()->create(['email' => 'sokha@example.com', 'password' => 'correct-horse-battery']);

        $this->postJson('/api/v1/auth/login', ['email' => 'sokha@example.com', 'password' => 'correct-horse-battery'])
            ->assertOk()
            ->assertJsonStructure(['token', 'expires_at', 'user' => ['id']]);
    });

    it('rejects a wrong password without issuing a token', function () {
        User::factory()->create(['email' => 'sokha@example.com', 'password' => 'correct-horse-battery']);

        $this->postJson('/api/v1/auth/login', ['email' => 'sokha@example.com', 'password' => 'wrong-password'])
            ->assertUnprocessable()
            ->assertJsonValidationErrors('email')
            ->assertJsonMissingPath('token');

        expect(PersonalAccessToken::count())->toBe(0);
    });

    it('rejects an unknown email the same way', function () {
        $this->postJson('/api/v1/auth/login', ['email' => 'nobody@example.com', 'password' => 'whatever'])
            ->assertUnprocessable()
            ->assertJsonValidationErrors('email');
    });

    it('rejects password login for a Google-only account', function () {
        User::factory()->create(['email' => 'g@example.com', 'password' => null, 'google_id' => 'g-123']);

        $this->postJson('/api/v1/auth/login', ['email' => 'g@example.com', 'password' => ''])
            ->assertUnprocessable();
        $this->postJson('/api/v1/auth/login', ['email' => 'g@example.com', 'password' => 'anything'])
            ->assertUnprocessable()
            ->assertJsonValidationErrors('email');
    });

    it('issues tokens that expire after 30 days', function () {
        User::factory()->create(['email' => 'sokha@example.com', 'password' => 'correct-horse-battery']);
        $this->freezeTime();

        $this->postJson('/api/v1/auth/login', ['email' => 'sokha@example.com', 'password' => 'correct-horse-battery'])->assertOk();

        expect(PersonalAccessToken::first()->expires_at->toDateTimeString())->toBe(now()->addDays(30)->toDateTimeString());
    });

    it('limits auth attempts to 10 per minute per IP', function () {
        foreach (range(1, 10) as $i) {
            $this->postJson('/api/v1/auth/login', ['email' => "nobody{$i}@example.com", 'password' => 'x'])->assertUnprocessable();
        }

        $this->postJson('/api/v1/auth/login', ['email' => 'nobody11@example.com', 'password' => 'x'])->assertTooManyRequests();
    });

    it('locks one email for 15 minutes after 5 wrong passwords, from any IP', function () {
        User::factory()->create(['email' => 'sokha@example.com', 'password' => 'correct-horse-battery']);
        foreach (range(1, 5) as $i) {
            $this->withServerVariables(['REMOTE_ADDR' => "10.0.0.{$i}"])
                ->postJson('/api/v1/auth/login', ['email' => 'sokha@example.com', 'password' => 'wrong'])
                ->assertUnprocessable();
        }

        $this->withServerVariables(['REMOTE_ADDR' => '10.0.1.1'])
            ->postJson('/api/v1/auth/login', ['email' => 'Sokha@Example.com', 'password' => 'correct-horse-battery'])
            ->assertTooManyRequests()
            ->assertHeader('Retry-After')
            ->assertJsonMissingPath('token');

        $this->travel(15)->minutes();

        $this->postJson('/api/v1/auth/login', ['email' => 'sokha@example.com', 'password' => 'correct-horse-battery'])->assertOk();
    });

    it('forgets earlier wrong passwords after a successful login', function () {
        User::factory()->create(['email' => 'sokha@example.com', 'password' => 'correct-horse-battery']);
        $attempt = fn (string $password) => $this->withServerVariables(['REMOTE_ADDR' => (string) Str::uuid()])
            ->postJson('/api/v1/auth/login', ['email' => 'sokha@example.com', 'password' => $password]);

        foreach (range(1, 4) as $i) {
            $attempt('wrong')->assertUnprocessable();
        }
        $attempt('correct-horse-battery')->assertOk();
        foreach (range(1, 4) as $i) {
            $attempt('wrong')->assertUnprocessable();
        }
    });

    it('checks a password hash even for an unknown email, so timing does not reveal accounts', function () {
        Hash::shouldReceive('check')->once()->andReturnFalse();

        $this->postJson('/api/v1/auth/login', ['email' => 'nobody@example.com', 'password' => 'whatever'])
            ->assertUnprocessable();
    });
});

describe('me and logout', function () {
    it('returns the current user for a valid token', function () {
        $token = $this->postJson('/api/v1/auth/register', registerPayload())->json('token');

        $this->withToken($token)->getJson('/api/v1/me')
            ->assertOk()
            ->assertJsonPath('data.email', 'sokha@example.com')
            ->assertJsonMissingPath('data.password');
    });

    it('returns a JSON 401 without a token, even without an Accept header', function () {
        $this->getJson('/api/v1/me')->assertUnauthorized()->assertJsonStructure(['message']);
        $this->get('/api/v1/me')->assertUnauthorized()->assertJsonStructure(['message']);
    });

    it('revokes only the current token on logout', function () {
        User::factory()->create(['email' => 'sokha@example.com', 'password' => 'correct-horse-battery']);
        $login = fn () => $this->postJson('/api/v1/auth/login', ['email' => 'sokha@example.com', 'password' => 'correct-horse-battery'])->json('token');
        $phone = $login();
        $laptop = $login();

        $this->withToken($phone)->postJson('/api/v1/auth/logout')->assertNoContent();

        $this->app['auth']->forgetGuards();
        $this->withToken($phone)->getJson('/api/v1/me')->assertUnauthorized();

        $this->app['auth']->forgetGuards();
        $this->withToken($laptop)->getJson('/api/v1/me')->assertOk();
    });

    it('rejects an expired token', function () {
        $token = $this->postJson('/api/v1/auth/register', registerPayload())->json('token');

        $this->travel(31)->days();

        $this->withToken($token)->getJson('/api/v1/me')->assertUnauthorized();
    });
});
