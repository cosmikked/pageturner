<?php

use App\Models\ApiRateLimit;
use App\Models\Audit;
use App\Models\Book;
use App\Models\Category;
use App\Models\User;
use Illuminate\Support\Facades\URL;

test('login requests are throttled with browser redirects and telemetry', function () {
    $user = User::factory()->create();

    for ($attempt = 0; $attempt < 10; $attempt++) {
        $response = $this->from('/login')->post('/login', [
            'email' => $user->email,
            'password' => 'wrong-password',
        ]);

        if ($attempt < 9) {
            $response->assertRedirect();
        }
    }

    $response = $this->from('/login')->post('/login', [
        'email' => $user->email,
        'password' => 'wrong-password',
    ]);

    $response->assertRedirect('/login')
        ->assertSessionHasErrors('rate_limit');

    expect($response->headers->get('X-RateLimit-Limit'))->toBe('10')
        ->and($response->headers->get('X-RateLimit-Remaining'))->toBe('0')
        ->and((int) $response->headers->get('Retry-After'))->toBeGreaterThan(0);

    $rateLimit = ApiRateLimit::query()->where('scope', 'auth-strict')->where('endpoint', '/login')->first();

    expect($rateLimit)->not->toBeNull()
        ->and($rateLimit->throttled)->toBeTrue()
        ->and($rateLimit->hit_count)->toBe(11);
});

test('login requests return json 429 responses with limit headers when json is expected', function () {
    User::factory()->create([
        'email' => 'json@example.com',
    ]);

    for ($attempt = 0; $attempt < 10; $attempt++) {
        $this->withHeaders(['Accept' => 'application/json'])->post('/login', [
            'email' => 'json@example.com',
            'password' => 'wrong-password',
        ]);
    }

    $response = $this->withHeaders(['Accept' => 'application/json'])->post('/login', [
        'email' => 'json@example.com',
        'password' => 'wrong-password',
    ]);

    $response->assertStatus(429)
        ->assertJson([
            'error' => 'rate_limited',
            'limit' => 10,
            'remaining' => 0,
        ]);

    expect($response->headers->get('X-RateLimit-Limit'))->toBe('10')
        ->and($response->headers->get('X-RateLimit-Remaining'))->toBe('0')
        ->and((int) $response->headers->get('Retry-After'))->toBeGreaterThan(0);
});

test('failed login attempts for unknown emails are audited with a synthetic target id', function () {
    $response = $this->from('/login')->post('/login', [
        'email' => 'missing-user@example.com',
        'password' => 'wrong-password',
    ]);

    $response->assertRedirect('/login');

    $audit = Audit::query()
        ->where('event', 'login_failed')
        ->latest('created_at')
        ->first();

    expect($audit)->not->toBeNull()
        ->and($audit->auditable_type)->toBe(User::class)
        ->and($audit->auditable_id)->toBe(0)
        ->and($audit->new_values['email'] ?? null)->toBe('missing-user@example.com');
});

test('registration, forgot password, reset password, and email verification routes are protected by auth strict throttling', function () {
    $user = User::factory()->unverified()->create([
        'email' => 'verify@example.com',
    ]);

    for ($attempt = 0; $attempt < 10; $attempt++) {
        $this->from('/register')->post('/register', [
            'name' => 'Test User',
            'email' => "reg{$attempt}@example.com",
            'password' => 'password',
            'password_confirmation' => 'password',
        ]);

        $this->post('/logout');
    }

    $registerResponse = $this->from('/register')->post('/register', [
        'name' => 'Blocked User',
        'email' => 'blocked@example.com',
        'password' => 'password',
        'password_confirmation' => 'password',
    ]);

    $registerResponse->assertRedirect('/register')
        ->assertSessionHasErrors('rate_limit');

    for ($attempt = 0; $attempt < 10; $attempt++) {
        $this->from('/forgot-password')->post('/forgot-password', [
            'email' => 'verify@example.com',
        ]);
    }

    $forgotPasswordResponse = $this->from('/forgot-password')->post('/forgot-password', [
        'email' => 'verify@example.com',
    ]);

    $forgotPasswordResponse->assertRedirect('/forgot-password')
        ->assertSessionHasErrors('rate_limit');

    for ($attempt = 0; $attempt < 10; $attempt++) {
        $this->from('/reset-password')->post('/reset-password', [
            'token' => 'invalid-token',
            'email' => 'verify@example.com',
            'password' => 'password',
            'password_confirmation' => 'password',
        ]);
    }

    $resetPasswordResponse = $this->from('/reset-password')->post('/reset-password', [
        'token' => 'invalid-token',
        'email' => 'verify@example.com',
        'password' => 'password',
        'password_confirmation' => 'password',
    ]);

    $resetPasswordResponse->assertRedirect('/reset-password')
        ->assertSessionHasErrors('rate_limit');

    $verificationUrl = URL::temporarySignedRoute(
        'verification.verify',
        now()->addMinutes(60),
        ['id' => $user->id, 'hash' => sha1($user->email)]
    );

    for ($attempt = 0; $attempt < 10; $attempt++) {
        $this->actingAs($user)
            ->withServerVariables(['REMOTE_ADDR' => '10.0.0.11'])
            ->get($verificationUrl);
    }

    $verifyResponse = $this->actingAs($user)
        ->withServerVariables(['REMOTE_ADDR' => '10.0.0.11'])
        ->get($verificationUrl);

    $verifyResponse->assertStatus(429);

    $sendVerificationUser = User::factory()->unverified()->create([
        'email' => 'send-verify@example.com',
    ]);

    for ($attempt = 0; $attempt < 10; $attempt++) {
        $this->actingAs($sendVerificationUser)
            ->from('/verify-email')
            ->withServerVariables(['REMOTE_ADDR' => '10.0.0.12'])
            ->post('/email/verification-notification');
    }

    $sendVerificationResponse = $this->actingAs($sendVerificationUser)
        ->from('/verify-email')
        ->withServerVariables(['REMOTE_ADDR' => '10.0.0.12'])
        ->post('/email/verification-notification');

    $sendVerificationResponse->assertRedirect('/verify-email')
        ->assertSessionHasErrors('rate_limit');
});

test('public catalog routes are throttled and tracked per ip address', function () {
    $category = Category::factory()->create();
    $book = Book::factory()->create(['category_id' => $category->id]);

    for ($attempt = 0; $attempt < 30; $attempt++) {
        $this->withServerVariables(['REMOTE_ADDR' => '172.16.1.10'])->get('/books?search=book');
    }

    $response = $this->withServerVariables(['REMOTE_ADDR' => '172.16.1.10'])->get('/books?search=book');
    $otherIpResponse = $this->withServerVariables(['REMOTE_ADDR' => '172.16.1.11'])->get('/books');
    $bookResponse = $this->withServerVariables(['REMOTE_ADDR' => '172.16.1.11'])->get('/books/'.$book->id);

    $response->assertStatus(429);
    $otherIpResponse->assertOk();
    $bookResponse->assertOk();

    $rateLimit = ApiRateLimit::query()->where('scope', 'public-catalog')->where('endpoint', '/books')->first();

    expect($rateLimit)->not->toBeNull()
        ->and($rateLimit->throttled)->toBeTrue()
        ->and($rateLimit->ip_address)->toBe('172.16.1.10');
});

test('login lockout auditing still works alongside route level auth throttling', function () {
    $user = User::factory()->create();

    for ($attempt = 0; $attempt < 6; $attempt++) {
        $response = $this->from('/login')->post('/login', [
            'email' => $user->email,
            'password' => 'wrong-password',
        ]);
    }

    expect(Audit::query()->where('event', 'login_failed')->exists())->toBeTrue()
        ->and(Audit::query()->where('event', 'login_lockout')->exists())->toBeTrue();

    $response->assertRedirect('/login')
        ->assertSessionHasErrors('rate_limit')
        ->assertSessionHas('rate_limit.retry_after');
});
