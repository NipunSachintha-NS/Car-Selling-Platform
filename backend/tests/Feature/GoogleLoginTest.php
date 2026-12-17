<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Client\Factory;
use Illuminate\Support\Facades\Http;
use Illuminate\Testing\TestResponse;
use Laravel\Sanctum\Sanctum;
use OpenSSLAsymmetricKey;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class GoogleLoginTest extends TestCase
{
    use RefreshDatabase;

    private const CLIENT_ID = 'shop.apps.googleusercontent.com';

    private static ?OpenSSLAsymmetricKey $key = null;

    protected function setUp(): void
    {
        parent::setUp();

        config(['services.google.client_id' => self::CLIENT_ID]);
        Http::preventStrayRequests();
        Http::fake(['www.googleapis.com/oauth2/v1/certs' => Http::response([
            'key-1' => openssl_pkey_get_details($this->key())['key'],
        ])]);
    }

    public function test_first_login_creates_a_customer_and_later_logins_reuse_it(): void
    {
        $token = $this->login()->assertOk()
            ->assertJsonPath('user', ['name' => 'Nimal Perera', 'email' => 'nimal@gmail.com'])
            ->json('token');

        // The Google account changed its email: still the same customer.
        $this->login(['email' => 'new@gmail.com'])->assertOk();

        $user = User::sole();
        $this->assertSame('customer', $user->role);
        $this->assertNull($user->password);

        $this->withToken($token)->postJson('/api/logout')->assertOk();
        $this->assertCount(1, $user->tokens);
    }

    /**
     * @param  array<string, mixed>  $claims
     * @param  array<string, mixed>  $header
     */
    #[DataProvider('untrustedTokens')]
    public function test_untrusted_token_is_rejected(array $claims, array $header = [], bool $tamper = false): void
    {
        $this->login($claims, $header, $tamper)->assertUnauthorized();

        $this->assertDatabaseCount('users', 0);
    }

    /**
     * @return array<string, array<int, mixed>>
     */
    public static function untrustedTokens(): array
    {
        return [
            'made for another website' => [['aud' => 'other.apps.googleusercontent.com']],
            'not from Google' => [['iss' => 'https://evil.test']],
            'expired' => [['exp' => 1]],
            'unverified email' => [['email_verified' => false]],
            'unknown key' => [[], ['kid' => 'key-2']],
            'unsigned algorithm' => [[], ['alg' => 'none']],
            'changed after signing' => [[], [], true],
        ];
    }

    public function test_google_login_cannot_open_a_staff_account(): void
    {
        User::factory()->create(['email' => 'nimal@gmail.com', 'role' => 'admin']);

        $this->login()->assertConflict();

        $this->assertDatabaseCount('personal_access_tokens', 0);
    }

    public function test_google_login_joins_a_verified_customer_account_and_keeps_its_password(): void
    {
        $user = User::factory()->create(['email' => 'nimal@gmail.com']);

        $this->login(['email' => 'Nimal@gmail.com'])->assertOk();

        $this->assertSame('1098765', $user->refresh()->google_id);
        $this->assertNotNull($user->password);
    }

    public function test_google_login_locks_out_whoever_registered_the_address_without_proving_it(): void
    {
        $user = User::factory()->unverified()->create(['email' => 'nimal@gmail.com']);
        $user->createToken('stranger');

        $this->login()->assertOk();

        $this->assertNull($user->refresh()->password);
        $this->assertSame(['customer-token'], $user->tokens->pluck('name')->all());
    }

    public function test_google_login_does_not_join_an_address_google_cannot_vouch_for(): void
    {
        $user = User::factory()->create(['email' => 'nimal@company.lk']);

        $this->login(['email' => 'nimal@company.lk'])->assertConflict();
        $this->assertNull($user->refresh()->google_id);

        $this->login(['email' => 'nimal@company.lk', 'hd' => 'company.lk'])->assertOk();
    }

    public function test_login_is_off_without_a_client_id(): void
    {
        config(['services.google.client_id' => null]);

        $this->login()->assertServiceUnavailable();
    }

    public function test_google_outage_is_reported_as_unavailable(): void
    {
        Http::swap(new Factory);
        Http::fake(['*' => Http::response('', 500)]);

        $this->login()->assertServiceUnavailable();
    }

    #[DataProvider('staffRoutes')]
    public function test_customer_cannot_use_staff_routes(string $method, string $uri): void
    {
        // Role left to the database default on purpose: it must not be a staff role.
        Sanctum::actingAs(User::factory()->create()->refresh());

        $this->json($method, $uri)->assertForbidden();
    }

    /**
     * @return array<int, array{string, string}>
     */
    public static function staffRoutes(): array
    {
        return [
            ['POST', '/api/upload'],
            ['POST', '/api/vehicles'],
            ['PATCH', '/api/vehicles/1'],
            ['DELETE', '/api/vehicles/1'],
            ['GET', '/api/orders'],
            ['GET', '/api/inquiries'],
            ['PATCH', '/api/inquiries/1/status'],
        ];
    }

    /**
     * @param  array<string, mixed>  $claims
     * @param  array<string, mixed>  $header
     */
    private function login(array $claims = [], array $header = [], bool $tamper = false): TestResponse
    {
        $encode = fn (string $value): string => rtrim(strtr(base64_encode($value), '+/', '-_'), '=');
        $claims = [
            'iss' => 'https://accounts.google.com',
            'aud' => self::CLIENT_ID,
            'sub' => '1098765',
            'email' => 'nimal@gmail.com',
            'email_verified' => true,
            'name' => 'Nimal Perera',
            'exp' => now()->addHour()->timestamp,
            ...$claims,
        ];
        $head = $encode(json_encode(['alg' => 'RS256', 'kid' => 'key-1', ...$header]));
        $body = $encode(json_encode($claims));
        openssl_sign("{$head}.{$body}", $signature, $this->key(), OPENSSL_ALGO_SHA256);

        if ($tamper) {
            $body = $encode(json_encode([...$claims, 'sub' => '1']));
        }

        return $this->postJson('/api/auth/google', ['credential' => "{$head}.{$body}.{$encode($signature)}"]);
    }

    private function key(): OpenSSLAsymmetricKey
    {
        // PHP on Windows has no default OpenSSL config file, so name one that always exists.
        return self::$key ??= openssl_pkey_new(['private_key_bits' => 2048, 'config' => __DIR__.'/../Fixtures/openssl.cnf']);
    }
}
