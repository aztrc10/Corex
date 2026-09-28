<?php

use App\Jobs\Auth\SendPasswordResetLink;
use App\Models\Pattern;
use App\Models\Problem;
use App\Models\User;
use Illuminate\Support\Facades\Queue;

/*
|--------------------------------------------------------------------------
| Brute-force protection (named rate limiters)
|--------------------------------------------------------------------------
*/

it('throttles login after five attempts in a minute', function (): void {
    $this->freezeTime();
    User::factory()->create([
        'email' => 'target@example.com',
        'password' => 'secret123',
    ]);

    $payload = ['email' => 'target@example.com', 'password' => 'wrong-password'];

    for ($attempt = 1; $attempt <= 5; $attempt++) {
        $this->postJson('/api/auth/login', $payload)->assertStatus(401);
    }

    $this->postJson('/api/auth/login', $payload)
        ->assertStatus(429)
        ->assertJsonPath('status', 429)
        ->assertJsonPath('detail', 'Hiciste demasiadas solicitudes. Intenta de nuevo en unos segundos.')
        ->assertJsonPath('type', 'https://corex.app/problems/rate-limit-exceeded')
        ->assertJsonPath('retry_after', 60)
        ->assertHeader('X-RateLimit-Remaining', '0')
        ->assertHeader('Retry-After', '60')
        ->assertHeader('Content-Type', 'application/problem+json');
});

it('keeps the per-account login budget when the caller switches source IP', function (): void {
    User::factory()->create(['email' => 'victim@example.com', 'password' => 'secret123']);
    $payload = ['email' => 'victim@example.com', 'password' => 'wrong-password'];

    for ($attempt = 1; $attempt <= 5; $attempt++) {
        $this->withServerVariables(['REMOTE_ADDR' => '203.0.113.10'])
            ->postJson('/api/auth/login', $payload)->assertStatus(401);
    }

    $this->withServerVariables(['REMOTE_ADDR' => '198.51.100.20'])
        ->postJson('/api/auth/login', $payload)
        ->assertStatus(429)
        ->assertJsonPath('status', 429)
        ->assertJsonPath('detail', 'Hiciste demasiadas solicitudes. Intenta de nuevo en unos segundos.')
        ->assertJsonPath('type', 'https://corex.app/problems/rate-limit-exceeded');
});

it('counts differently cased emails against the same login budget', function (): void {
    User::factory()->create(['email' => 'victim@example.com', 'password' => 'secret123']);

    for ($attempt = 1; $attempt <= 5; $attempt++) {
        $this->postJson('/api/auth/login', ['email' => 'victim@example.com', 'password' => 'wrong'])->assertStatus(401);
    }

    $this->postJson('/api/auth/login', ['email' => 'Victim@Example.com', 'password' => 'wrong'])->assertStatus(429);
});

it('throttles one IP that sprays login attempts across many accounts', function (): void {
    for ($attempt = 1; $attempt <= 20; $attempt++) {
        $this->postJson('/api/auth/login', ['email' => "user{$attempt}@example.com", 'password' => 'wrong'])->assertStatus(401);
    }

    $this->postJson('/api/auth/login', ['email' => 'user21@example.com', 'password' => 'wrong'])->assertStatus(429);
});

it('rejects a non-string email on every limited auth endpoint with 422, not a server error', function (string $endpoint, mixed $email): void {
    $this->postJson($endpoint, ['email' => $email, 'password' => 'secret123'])
        ->assertStatus(422)
        ->assertJsonValidationErrors(['email']);
})->with([
    'login' => '/api/auth/login',
    'forgot password' => '/api/auth/forgot-password',
    'resend verification' => '/api/auth/email/verification-notification',
    'reset password' => '/api/auth/reset-password',
])->with([
    'array' => [['victim@example.com']],
    'object' => [['address' => 'victim@example.com']],
]);

it('limits emails to five an hour per mailbox, whatever the source IP', function (): void {
    $this->freezeTime();
    Queue::fake([SendPasswordResetLink::class]);

    for ($attempt = 1; $attempt <= 5; $attempt++) {
        $this->withServerVariables(['REMOTE_ADDR' => "203.0.113.{$attempt}"])
            ->postJson('/api/auth/forgot-password', ['email' => 'victim@example.com'])->assertOk();
    }

    $this->withServerVariables(['REMOTE_ADDR' => '198.51.100.20'])
        ->postJson('/api/auth/forgot-password', ['email' => 'Victim@Example.com'])
        ->assertStatus(429)
        ->assertJsonPath('status', 429)
        ->assertJsonPath('detail', 'Hiciste demasiadas solicitudes. Intenta de nuevo en unos segundos.')
        ->assertJsonPath('retry_after', 3600)
        ->assertJsonPath('type', 'https://corex.app/problems/rate-limit-exceeded')
        ->assertHeader('Content-Type', 'application/problem+json')
        ->assertHeader('Retry-After', '3600');
});

it('keeps the email and reset budgets independent of each other', function (string $spent, string $other): void {
    $this->freezeTime();
    Queue::fake([SendPasswordResetLink::class]);
    $payloads = [
        '/api/auth/forgot-password' => ['email' => 'victim@example.com'],
        '/api/auth/reset-password' => ['email' => 'victim@example.com', 'token' => str_repeat('a', 64), 'password' => 'brand-new-pass', 'password_confirmation' => 'brand-new-pass'],
    ];

    for ($attempt = 1; $attempt <= 3; $attempt++) {
        $this->postJson($spent, $payloads[$spent])->assertStatus($spent === '/api/auth/forgot-password' ? 200 : 422);
    }
    $this->postJson($spent, $payloads[$spent])
        ->assertStatus(429)
        ->assertJsonPath('detail', 'Hiciste demasiadas solicitudes. Intenta de nuevo en unos segundos.')
        ->assertJsonPath('retry_after', 60)
        ->assertHeader('X-RateLimit-Remaining', '0')
        ->assertHeader('Retry-After', '60')
        ->assertHeader('Content-Type', 'application/problem+json');

    $this->postJson($other, $payloads[$other])->assertStatus($other === '/api/auth/forgot-password' ? 200 : 422);
})->with([
    'emails spent, reset still open' => ['/api/auth/forgot-password', '/api/auth/reset-password'],
    'resets spent, emails still open' => ['/api/auth/reset-password', '/api/auth/forgot-password'],
]);

it('throttles register after three attempts in a minute', function (): void {
    $this->freezeTime();
    for ($attempt = 1; $attempt <= 3; $attempt++) {
        $this->postJson('/api/auth/register', [
            'name' => "User {$attempt}",
            'username' => "user{$attempt}",
            'email' => "user{$attempt}@example.com",
            'password' => 'password123',
            'password_confirmation' => 'password123',
        ])->assertStatus(202);
    }

    $this->postJson('/api/auth/register', [
        'name' => 'User 4',
        'username' => 'user4',
        'email' => 'user4@example.com',
        'password' => 'password123',
        'password_confirmation' => 'password123',
    ])
        ->assertStatus(429)
        ->assertJsonPath('status', 429)
        ->assertJsonPath('detail', 'Hiciste demasiadas solicitudes. Intenta de nuevo en unos segundos.')
        ->assertJsonPath('type', 'https://corex.app/problems/rate-limit-exceeded')
        ->assertJsonPath('retry_after', 60)
        ->assertHeader('X-RateLimit-Remaining', '0')
        ->assertHeader('Retry-After', '60')
        ->assertHeader('Content-Type', 'application/problem+json');
});

it('throttles authenticated traffic after sixty requests with problem+json', function (): void {
    $this->freezeTime();
    $user = User::factory()->create();

    for ($request = 1; $request <= 60; $request++) {
        $this->actingAs($user)->getJson('/api/user/roadmap')->assertOk();
    }

    $this->actingAs($user)->getJson('/api/user/roadmap')
        ->assertStatus(429)
        ->assertJsonPath('status', 429)
        ->assertJsonPath('detail', 'Hiciste demasiadas solicitudes. Intenta de nuevo en unos segundos.')
        ->assertJsonPath('type', 'https://corex.app/problems/rate-limit-exceeded')
        ->assertJsonPath('title', 'Demasiadas solicitudes')
        ->assertJsonPath('retry_after', 60)
        ->assertHeader('X-RateLimit-Remaining', '0')
        ->assertHeader('Retry-After', '60')
        ->assertHeader('Content-Type', 'application/problem+json');

    $this->travel(61)->seconds();

    $this->actingAs($user)->getJson('/api/user/roadmap')->assertOk();
});

it('throttles public traffic with problem+json and allows requests after the window expires', function (): void {
    $this->freezeTime();
    $unsignedLink = '/api/auth/email/verify/1/'.sha1('someone@example.com');

    for ($request = 1; $request <= 120; $request++) {
        $this->getJson($unsignedLink)->assertForbidden();
    }

    $this->getJson($unsignedLink)
        ->assertStatus(429)
        ->assertExactJson([
            'type' => 'https://corex.app/problems/rate-limit-exceeded',
            'title' => 'Demasiadas solicitudes',
            'status' => 429,
            'detail' => 'Hiciste demasiadas solicitudes. Intenta de nuevo en unos segundos.',
            'retry_after' => 60,
        ])
        ->assertHeader('Content-Type', 'application/problem+json')
        ->assertHeader('Retry-After', '60')
        ->assertHeader('X-RateLimit-Limit', '120')
        ->assertHeader('X-RateLimit-Remaining', '0');

    $this->travel(61)->seconds();

    $this->getJson($unsignedLink)->assertForbidden();
});

/*
|--------------------------------------------------------------------------
| SQL injection safety on the search filters (bound parameters)
|--------------------------------------------------------------------------
*/

it('treats a SQL injection payload as a literal pattern filter', function (): void {
    $admin = User::factory()->admin()->create();
    Pattern::factory()->count(3)->create();

    $this->actingAs($admin)->getJson("/api/admin/patterns?pattern_name=' OR '1'='1")
        ->assertOk()
        ->assertJsonCount(0, 'data');
});

it('treats a SQL injection payload as a literal problem filter', function (): void {
    $admin = User::factory()->admin()->create();
    $pattern = Pattern::factory()->create();
    $pattern->problems()->attach(Problem::factory()->count(3)->create());

    $this->actingAs($admin)->getJson("/api/admin/problems?pattern={$pattern->id}&problem_name=' OR '1'='1")
        ->assertOk()
        ->assertJsonCount(0, 'data');
});

/*
|--------------------------------------------------------------------------
| Errors are served as application/problem+json where our code sets it
|--------------------------------------------------------------------------
*/

it('serves problem+json on invalid credentials (401)', function (): void {
    User::factory()->create(['email' => 'known@example.com', 'password' => 'secret123']);

    $this->postJson('/api/auth/login', ['email' => 'known@example.com', 'password' => 'nope'])
        ->assertStatus(401)
        ->assertHeader('Content-Type', 'application/problem+json');
});

it('serves problem+json on a forbidden admin route (403)', function (): void {
    $user = User::factory()->create();

    $this->actingAs($user)->getJson('/api/admin/patterns')
        ->assertStatus(403)
        ->assertHeader('Content-Type', 'application/problem+json');
});

it('serves problem+json on a missing resource (404)', function (): void {
    $admin = User::factory()->admin()->create();

    $this->actingAs($admin)->getJson('/api/admin/patterns/999999')
        ->assertStatus(404)
        ->assertHeader('Content-Type', 'application/problem+json');
});

it('does not echo the request path or internals on an unmatched route', function (): void {
    $this->getJson('/api/does-not-exist-probe')
        ->assertStatus(404)
        ->assertJsonPath('detail', 'El recurso solicitado no existe.');
});

it('sends anti-framing and hardening headers on API responses', function (): void {
    $this->getJson('/api/auth/me')
        ->assertUnauthorized()
        ->assertHeader('X-Frame-Options', 'DENY')
        ->assertHeader('Content-Security-Policy', "frame-ancestors 'none'")
        ->assertHeader('X-Content-Type-Options', 'nosniff')
        ->assertHeader('Referrer-Policy', 'strict-origin-when-cross-origin');
});

it('rejects problem URLs with a non-http scheme', function (): void {
    $admin = User::factory()->admin()->create();
    $pattern = Pattern::factory()->create();

    $this->actingAs($admin)->postJson('/api/admin/problems', [
        'problem_name' => 'Local File',
        'url' => 'file:///etc/passwd',
        'difficulty' => 'easy',
        'pattern_ids' => [$pattern->id],
    ])->assertStatus(422)->assertJsonValidationErrors(['url']);
});

it('serves problem+json on a validation error (422)', function (): void {
    $admin = User::factory()->admin()->create();

    $this->actingAs($admin)->postJson('/api/admin/patterns', [])
        ->assertStatus(422)
        ->assertHeader('Content-Type', 'application/problem+json');
});
