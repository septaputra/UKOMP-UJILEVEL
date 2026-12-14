<?php

namespace Tests\Feature;

use App\Mail\AuthOtpMail;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Schema;
use Illuminate\Database\Schema\Blueprint;
use Tests\TestCase;

class MobileAuthApiTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        Cache::flush();
        Cache::store('database')->flush();
        Mail::fake();
        config(['mail.default' => 'array']);
        if (!Schema::hasColumn('users', 'gender')) {
            Schema::table('users', function (Blueprint $table): void {
                $table->enum('gender', ['male', 'female'])->nullable();
            });
        }
    }

    public function test_registration_requires_email_otp_and_creates_only_user_role(): void
    {
        $email = 'New.Student@Example.com';
        $request = $this->postJson('/api/auth/register/request-otp', [
            'full_name' => 'New Student',
            'email' => $email,
            'education_level' => 'SMA/SMK',
            'gender' => 'female',
            'password' => 'Strong@Pass2026',
            'password_confirmation' => 'Strong@Pass2026',
            'role' => 'admin',
        ])->assertAccepted();

        $code = $this->sentOtpCode();
        $normalizedEmail = strtolower($email);
        $cachedOtp = Cache::store('database')->get(
            'studymate:auth:otp:register:'.hash('sha256', $normalizedEmail)
        );

        $this->assertIsArray($cachedOtp);
        $this->assertTrue(Hash::check($code, $cachedOtp['hash']));
        $this->assertStringNotContainsString($code, $request->getContent());

        $this->postJson('/api/auth/register/verify-otp', [
            'email' => $email,
            'code' => $code,
        ])->assertCreated()
            ->assertJsonPath('message', 'Akun berhasil diverifikasi. Silakan masuk.');

        $user = User::query()->where('email', $normalizedEmail)->firstOrFail();
        $this->assertSame('user', $user->role);
        $this->assertSame('active', $user->status);
        $this->assertSame('SMA/SMK', $user->education_level);
        $this->assertSame('female', $user->gender);
        $this->assertNotNull($user->email_verified_at);
        $this->assertTrue(Hash::check('Strong@Pass2026', $user->password));

        $this->postJson('/api/auth/register/verify-otp', [
            'email' => $email,
            'code' => $code,
        ])->assertUnprocessable();
    }

    public function test_registration_otp_is_limited_to_five_attempts(): void
    {
        $this->postJson('/api/auth/register/request-otp', [
            'full_name' => 'New Student',
            'email' => 'new@example.com',
            'education_level' => 'SMP',
            'gender' => 'male',
            'password' => 'Strong@Pass2026',
            'password_confirmation' => 'Strong@Pass2026',
        ])->assertAccepted();

        for ($attempt = 1; $attempt < 5; $attempt++) {
            $this->postJson('/api/auth/register/verify-otp', [
                'email' => 'new@example.com',
                'code' => '999999',
            ])->assertUnprocessable();
        }

        $this->postJson('/api/auth/register/verify-otp', [
            'email' => 'new@example.com',
            'code' => '999999',
        ])->assertStatus(429);
    }

    public function test_login_restores_and_revokes_a_bearer_session(): void
    {
        $user = User::query()->create([
            'full_name' => 'Verified Student',
            'email' => 'verified@example.com',
            'password' => 'Strong@Pass2026',
            'email_verified_at' => now(),
            'role' => 'user',
            'status' => 'active',
        ]);

        $login = $this->postJson('/api/auth/login', [
            'email' => 'VERIFIED@example.com',
            'password' => 'Strong@Pass2026',
        ])->assertOk()
            ->assertJsonPath('user.full_name', 'Verified Student')
            ->assertJsonPath('user.role', 'user');
        $token = $login->json('token');

        $this->withToken($token)->getJson('/api/auth/me')
            ->assertOk()
            ->assertJsonPath('user.id', $user->getKey());

        $this->withToken($token)->postJson('/api/auth/logout')->assertOk();
        $this->withToken($token)->getJson('/api/auth/me')->assertUnauthorized();
    }

    public function test_password_reset_uses_email_otp_and_revokes_existing_sessions(): void
    {
        $user = User::query()->create([
            'full_name' => 'Verified Student',
            'email' => 'verified@example.com',
            'password' => 'Old@Password123',
            'email_verified_at' => now(),
            'role' => 'user',
            'status' => 'active',
        ]);
        $login = $this->postJson('/api/auth/login', [
            'email' => $user->email,
            'password' => 'Old@Password123',
        ])->assertOk();
        $token = $login->json('token');

        $this->postJson('/api/auth/password/request-otp', [
            'email' => $user->email,
        ])->assertAccepted();
        $code = $this->sentOtpCode();

        $this->postJson('/api/auth/password/reset', [
            'email' => $user->email,
            'code' => $code,
            'password' => 'New@StrongPass2026',
            'password_confirmation' => 'New@StrongPass2026',
        ])->assertOk();

        $this->assertTrue(Hash::check('New@StrongPass2026', $user->fresh()->password));
        $this->withToken($token)->getJson('/api/auth/me')->assertUnauthorized();
        $this->postJson('/api/auth/login', [
            'email' => $user->email,
            'password' => 'New@StrongPass2026',
        ])->assertOk();
    }

    public function test_password_reset_otp_can_be_verified_before_setting_a_new_password(): void
    {
        User::query()->create([
            'full_name' => 'Verified Student',
            'email' => 'reset-step@example.com',
            'password' => 'Old@Password123',
            'email_verified_at' => now(),
            'role' => 'user',
            'status' => 'active',
        ]);

        $this->postJson('/api/auth/password/request-otp', [
            'email' => 'reset-step@example.com',
        ])->assertAccepted();
        $code = $this->sentOtpCode();

        $this->postJson('/api/auth/password/verify-otp', [
            'email' => 'reset-step@example.com',
            'code' => $code,
        ])->assertOk()
            ->assertJsonPath('message', 'Kode terverifikasi. Silakan buat password baru.');
        $this->assertIsArray(Cache::store('database')->get(
            'studymate:auth:otp:password_reset:'.hash('sha256', 'reset-step@example.com')
        ));

        $this->postJson('/api/auth/password/reset', [
            'email' => 'reset-step@example.com',
            'code' => $code,
            'password' => 'New@StrongPass2026',
            'password_confirmation' => 'New@StrongPass2026',
        ])->assertOk();
        $this->assertTrue(Hash::check(
            'New@StrongPass2026',
            User::query()->where('email', 'reset-step@example.com')->firstOrFail()->password
        ));
    }

    public function test_public_captcha_config_endpoint_returns_expected_safe_shape(): void
    {
        config([
            'services.turnstile.site_key' => null,
            'services.turnstile.secret_key' => null,
            'services.turnstile.hostname' => null,
        ]);

        $response = $this->getJson('/api/auth/captcha/config');
        $response->assertOk()
            ->assertJsonPath('enabled', false)
            ->assertJsonPath('configured', false)
            ->assertJsonPath('site_key', null);
        $this->assertArrayNotHasKey('secret_key', $response->json());
    }

    public function test_registration_rejects_invalid_email_and_each_weak_password_pattern(): void
    {
        $base = [
            'full_name' => 'New Student',
            'email' => 'valid@example.com',
            'education_level' => 'Kuliah',
            'gender' => 'male',
        ];
        $invalid = [
            ['email' => 'septa'],
            ['email' => 'septa@gmail'],
            ['education_level' => 'TK'],
            ['gender' => 'other'],
            ['password' => 'Sh@1A'],
            ['password' => 'lowercase@123'],
            ['password' => 'UPPERCASE@123'],
            ['password' => 'MixedCase@Only'],
            ['password' => 'MixedCase123'],
        ];

        foreach ($invalid as $index => $fields) {
            $payload = array_merge($base, $fields);
            $payload['email'] = $fields['email'] ?? "weak{$index}@example.com";
            $payload['password'] = $fields['password'] ?? 'Strong@Pass2026';
            $payload['password_confirmation'] = $payload['password'];
            $this->postJson('/api/auth/register/request-otp', $payload)
                ->assertUnprocessable();
        }
    }

    public function test_registration_requires_education_level_and_gender(): void
    {
        $payload = [
            'full_name' => 'New Student',
            'email' => 'required-fields@example.com',
            'education_level' => 'SMA/SMK',
            'gender' => 'female',
            'password' => 'Strong@Pass2026',
            'password_confirmation' => 'Strong@Pass2026',
        ];

        foreach (['education_level', 'gender'] as $requiredField) {
            $request = $payload;
            unset($request[$requiredField]);
            $request['email'] = "missing-{$requiredField}@example.com";

            $this->postJson('/api/auth/register/request-otp', $request)->assertUnprocessable();
        }
    }

    public function test_login_rejects_passwords_that_do_not_meet_the_strength_policy(): void
    {
        foreach ([
            'Sh@1A',
            'lowercase@123',
            'UPPERCASE@123',
            'MixedCase@Only',
            'MixedCase123',
        ] as $password) {
            $this->postJson('/api/auth/login', [
                'email' => 'student@example.com',
                'password' => $password,
            ])->assertUnprocessable();
        }
    }

    public function test_registration_otp_cannot_be_reused_or_used_after_expiration(): void
    {
        $this->postJson('/api/auth/register/request-otp', [
            'full_name' => 'New Student',
            'email' => 'expiry@example.com',
            'education_level' => 'SD',
            'gender' => 'female',
            'password' => 'Strong@Pass2026',
            'password_confirmation' => 'Strong@Pass2026',
        ])->assertAccepted();
        $code = $this->sentOtpCode();

        $this->travel(11)->minutes();
        $this->postJson('/api/auth/register/verify-otp', [
            'email' => 'expiry@example.com',
            'code' => $code,
        ])->assertUnprocessable();
        $this->travelBack();
        $this->assertDatabaseMissing('users', ['email' => 'expiry@example.com']);
    }

    public function test_registration_otp_cannot_be_used_for_password_reset(): void
    {
        $this->postJson('/api/auth/register/request-otp', [
            'full_name' => 'New Student',
            'email' => 'purpose@example.com',
            'education_level' => 'SMP',
            'gender' => 'male',
            'password' => 'Strong@Pass2026',
            'password_confirmation' => 'Strong@Pass2026',
        ])->assertAccepted();
        $code = $this->sentOtpCode();

        $this->postJson('/api/auth/password/reset', [
            'email' => 'purpose@example.com',
            'code' => $code,
            'password' => 'New@StrongPass2026',
            'password_confirmation' => 'New@StrongPass2026',
        ])->assertUnprocessable();
        $this->assertDatabaseMissing('users', ['email' => 'purpose@example.com']);
    }

    public function test_registration_otp_resend_is_throttled(): void
    {
        $payload = [
            'full_name' => 'New Student',
            'email' => 'resend@example.com',
            'education_level' => 'SMA/SMK',
            'gender' => 'female',
            'password' => 'Strong@Pass2026',
            'password_confirmation' => 'Strong@Pass2026',
        ];

        $this->postJson('/api/auth/register/request-otp', $payload)->assertAccepted();
        $response = $this->postJson('/api/auth/register/request-otp', $payload)
            ->assertStatus(429);
        $this->assertGreaterThan(0, $response->json('resend_after_seconds'));
        $this->assertLessThanOrEqual(60, $response->json('resend_after_seconds'));
    }

    public function test_turnstile_is_verified_server_side_and_invalid_tokens_are_rejected(): void
    {
        config([
            'services.turnstile.site_key' => 'site-key-for-tests',
            'services.turnstile.secret_key' => 'server-secret-for-tests',
            'services.turnstile.hostname' => 'studymate.example.com',
        ]);
        $turnstileResponses = Http::sequence()
            ->push([
                'success' => true,
                'hostname' => 'studymate.example.com',
            ])
            ->push([
                'success' => false,
                'error-codes' => ['timeout-or-duplicate'],
            ]);
        Http::fake([
            'https://challenges.cloudflare.com/turnstile/v0/siteverify' => $turnstileResponses,
        ]);

        $payload = [
            'full_name' => 'New Student',
            'email' => 'captcha@example.com',
            'education_level' => 'Kuliah',
            'gender' => 'male',
            'password' => 'Strong@Pass2026',
            'password_confirmation' => 'Strong@Pass2026',
            'captcha_token' => 'verified-test-token',
        ];

        $this->postJson('/api/auth/register/request-otp', $payload)->assertAccepted();
        Http::assertSent(fn ($request) =>
            $request->url() === 'https://challenges.cloudflare.com/turnstile/v0/siteverify'
            && $request['secret'] === 'server-secret-for-tests'
            && $request['response'] === 'verified-test-token'
        );

        $payload['email'] = 'bad-captcha@example.com';
        $payload['captcha_token'] = 'expired-test-token';
        $this->postJson('/api/auth/register/request-otp', $payload)
            ->assertUnprocessable()
            ->assertJsonPath('message', 'Verifikasi CAPTCHA gagal. Coba lagi.');
    }

    public function test_social_auth_requires_provider_configuration_and_never_accepts_client_identity(): void
    {
        $this->postJson('/api/auth/google', ['id_token' => 'untrusted-token'])
            ->assertStatus(503);
        $this->postJson('/api/auth/facebook', ['access_token' => 'untrusted-token'])
            ->assertStatus(503);

        config(['services.google.client_id' => 'study-mate-test-client']);
        Http::fake([
            'https://oauth2.googleapis.com/tokeninfo*' => Http::response([
                'aud' => 'different-client',
                'email_verified' => 'true',
                'sub' => 'provider-user',
                'email' => 'provider@example.com',
            ]),
        ]);
        $this->postJson('/api/auth/google', ['id_token' => 'forged-token'])
            ->assertUnauthorized();
        $this->assertDatabaseMissing('users', ['email' => 'provider@example.com']);
    }

    public function test_google_registration_verifies_token_creates_user_and_does_not_auto_link_email(): void
    {
        config(['services.google.client_id' => 'study-mate-test-client']);
        $tokenResponses = Http::sequence()
            ->push([
                'aud' => 'study-mate-test-client',
                'email_verified' => 'true',
                'sub' => 'google-provider-user',
                'email' => 'google-student@example.com',
                'name' => 'Google Student',
                'iss' => 'accounts.google.com',
                'exp' => now()->addHour()->timestamp,
            ])
            ->push([
                'aud' => 'study-mate-test-client',
                'email_verified' => 'true',
                'sub' => 'different-google-provider-user',
                'email' => 'existing@example.com',
                'name' => 'Existing Account',
                'iss' => 'accounts.google.com',
                'exp' => now()->addHour()->timestamp,
            ]);
        Http::fake([
            'https://oauth2.googleapis.com/tokeninfo*' => $tokenResponses,
        ]);

        $this->postJson('/api/auth/google', ['id_token' => 'verified-test-token'])
            ->assertOk()
            ->assertJsonPath('user.role', 'user');
        $this->assertDatabaseHas('users', [
            'email' => 'google-student@example.com',
            'google_id' => 'google-provider-user',
            'role' => 'user',
        ]);
        Mail::assertNothingSent();

        User::query()->create([
            'full_name' => 'Existing Account',
            'email' => 'existing@example.com',
            'password' => 'Strong@Pass2026',
            'role' => 'user',
            'status' => 'active',
        ]);

        $this->postJson('/api/auth/google', ['id_token' => 'second-verified-token'])
            ->assertStatus(409);
        $this->assertDatabaseMissing('users', ['google_id' => 'different-google-provider-user']);
    }

    public function test_facebook_registration_verifies_token_and_creates_user_without_studymate_otp(): void
    {
        config([
            'services.facebook.app_id' => 'study-mate-facebook-app',
            'services.facebook.app_secret' => 'server-only-test-secret',
        ]);
        Http::fake([
            'https://graph.facebook.com/v22.0/debug_token*' => Http::response([
                'data' => [
                    'is_valid' => true,
                    'app_id' => 'study-mate-facebook-app',
                    'user_id' => 'facebook-provider-user',
                ],
            ]),
            'https://graph.facebook.com/v22.0/me*' => Http::response([
                'id' => 'facebook-provider-user',
                'name' => 'Facebook Student',
                'email' => 'facebook-student@example.com',
            ]),
        ]);

        $this->postJson('/api/auth/facebook', ['access_token' => 'verified-facebook-token'])
            ->assertOk()
            ->assertJsonPath('user.role', 'user');
        $this->assertDatabaseHas('users', [
            'email' => 'facebook-student@example.com',
            'facebook_id' => 'facebook-provider-user',
            'role' => 'user',
        ]);
        Mail::assertNothingSent();
    }

    public function test_registration_stops_safely_when_gender_column_is_not_available(): void
    {
        Schema::table('users', function (Blueprint $table): void {
            $table->dropColumn('gender');
        });

        $this->postJson('/api/auth/register/request-otp', [
            'full_name' => 'New Student',
            'email' => 'schema-missing@example.com',
            'education_level' => 'SMA/SMK',
            'gender' => 'female',
            'password' => 'Strong@Pass2026',
            'password_confirmation' => 'Strong@Pass2026',
        ])->assertStatus(503)
            ->assertJsonPath(
                'message',
                'Pendaftaran belum dapat diproses. Profil pengguna belum siap; hubungi pengelola aplikasi.'
            );

        Mail::assertNothingSent();
        $this->assertDatabaseMissing('users', ['email' => 'schema-missing@example.com']);
    }

    private function sentOtpCode(): string
    {
        $code = null;
        Mail::assertSent(AuthOtpMail::class, function (AuthOtpMail $mail) use (&$code): bool {
            $code = $mail->code;
            return true;
        });

        $this->assertNotNull($code);
        return $code;
    }
}
