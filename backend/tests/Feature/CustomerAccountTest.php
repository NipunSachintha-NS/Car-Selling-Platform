<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Auth\Notifications\ResetPassword;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Notification;
use Illuminate\Testing\TestResponse;
use Tests\TestCase;

class CustomerAccountTest extends TestCase
{
    use RefreshDatabase;

    public function test_customer_can_register_and_then_sign_in(): void
    {
        $this->postJson('/api/auth/register', [
            'name' => 'Nimal Perera', 'email' => 'Nimal@Example.com', 'password' => 'long-enough', 'role' => 'admin',
        ])->assertCreated()->assertJsonPath('user', ['name' => 'Nimal Perera', 'email' => 'nimal@example.com']);

        $this->assertSame('customer', User::sole()->role);

        $token = $this->signIn('NIMAL@example.com', 'long-enough')->assertOk()->json('token');
        $this->withToken($token)->postJson('/api/orders')->assertUnprocessable(); // signed in, details missing
    }

    public function test_registration_checks_its_input(): void
    {
        User::factory()->create(['email' => 'taken@example.com']);

        $this->postJson('/api/auth/register', ['email' => 'taken@example.com', 'password' => 'short'])
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['name', 'email', 'password']);
    }

    public function test_wrong_password_and_google_only_accounts_are_refused(): void
    {
        User::factory()->create(['email' => 'nimal@example.com']);
        User::factory()->create(['email' => 'google@example.com', 'password' => null]);

        $this->signIn('nimal@example.com', 'wrong')->assertUnprocessable();
        $this->signIn('google@example.com', 'anything')->assertUnprocessable();
        $this->signIn('nobody@example.com', 'anything')->assertUnprocessable();
    }

    public function test_password_guessing_is_slowed_down(): void
    {
        foreach (range(1, 5) as $attempt) {
            $this->signIn('nimal@example.com', 'wrong')->assertUnprocessable();
        }

        $this->signIn('nimal@example.com', 'wrong')->assertTooManyRequests();
        $this->signIn('other@example.com', 'wrong')->assertUnprocessable();
    }

    public function test_customer_and_staff_logins_are_separate(): void
    {
        User::factory()->create(['email' => 'customer@example.com']);
        User::factory()->create(['email' => 'staff@example.com', 'role' => 'admin']);

        $this->postJson('/api/login', ['email' => 'customer@example.com', 'password' => 'password'])->assertUnprocessable();
        $this->signIn('staff@example.com', 'password')->assertUnprocessable();
        $this->postJson('/api/login', ['email' => 'staff@example.com', 'password' => 'password'])->assertOk();
    }

    public function test_forgotten_password_can_be_reset_once_through_the_emailed_link(): void
    {
        Notification::fake();
        config(['app.frontend_url' => 'https://shop.test']);
        $user = User::factory()->unverified()->create(['email' => 'nimal@example.com']);
        $user->createToken('old-browser');

        $this->postJson('/api/auth/forgot-password', ['email' => 'Nimal@example.com'])->assertOk();

        $link = null;
        Notification::assertSentTo($user, ResetPassword::class, function (ResetPassword $notification) use ($user, &$link): bool {
            $link = $notification->toMail($user)->actionUrl;

            return true;
        });
        $this->assertStringStartsWith('https://shop.test/reset-password?', $link);
        parse_str(parse_url($link, PHP_URL_QUERY), $query);

        $this->postJson('/api/auth/reset-password', [...$query, 'token' => 'forged', 'password' => 'new-password'])->assertGone();
        $this->postJson('/api/auth/reset-password', [...$query, 'password' => 'new-password'])->assertOk();
        $this->assertCount(0, $user->tokens);
        $this->assertNotNull($user->refresh()->email_verified_at);

        $this->signIn('nimal@example.com', 'password')->assertUnprocessable();
        $this->signIn('nimal@example.com', 'new-password')->assertOk();
        $this->postJson('/api/auth/reset-password', [...$query, 'password' => 'again-again'])->assertGone();
    }

    public function test_reset_link_expires(): void
    {
        $user = User::factory()->create();
        $token = app('auth.password.broker')->createToken($user);

        $this->travel(61)->minutes();

        $this->postJson('/api/auth/reset-password', ['token' => $token, 'email' => $user->email, 'password' => 'new-password'])->assertGone();
    }

    public function test_forgot_password_does_not_reveal_accounts_or_email_staff(): void
    {
        Notification::fake();
        User::factory()->create(['email' => 'staff@example.com', 'role' => 'admin']);
        User::factory()->create(['email' => 'nimal@example.com']);

        $replies = collect(['nimal@example.com', 'staff@example.com', 'nobody@example.com'])
            ->map(fn (string $email) => $this->postJson('/api/auth/forgot-password', ['email' => $email])->assertOk()->json());

        $this->assertCount(1, $replies->unique());
        Notification::assertCount(1);
    }

    private function signIn(string $email, string $password): TestResponse
    {
        return $this->postJson('/api/auth/login', ['email' => $email, 'password' => $password]);
    }
}
