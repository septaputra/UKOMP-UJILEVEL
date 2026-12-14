<?php

namespace App\Http\Controllers;

use App\Mail\AuthOtpMail;
use App\Models\User;
use App\Services\MobileAuthTokenService;
use Illuminate\Contracts\Cache\Repository;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;
use Symfony\Component\Mailer\Exception\TransportExceptionInterface;

class MobileAuthApiController extends Controller
{
    private const EMAIL_FORMAT_REGEX = '/^[A-Za-z0-9.!#$%&\'*+\/=?^_`{|}~-]+@[A-Za-z0-9](?:[A-Za-z0-9-]{0,61}[A-Za-z0-9])?(?:\.[A-Za-z0-9](?:[A-Za-z0-9-]{0,61}[A-Za-z0-9])?)+$/';
    private const PASSWORD_POLICY_REGEX = '/^(?=.*[a-z])(?=.*[A-Z])(?=.*[0-9])(?=.*[^\p{L}\p{N}\s]).{8,}$/u';
    private const OTP_TTL_MINUTES = 10;
    private const OTP_RESEND_SECONDS = 60;
    private const OTP_MAX_ATTEMPTS = 5;

    public function __construct(private readonly MobileAuthTokenService $tokens)
    {
    }

    public function captchaConfig(): JsonResponse
    {
        $siteKey = config('services.turnstile.site_key');
        $secretKey = config('services.turnstile.secret_key');
        $hostname = config('services.turnstile.hostname');
        $enabled = (is_string($siteKey) && $siteKey !== '')
            || (is_string($secretKey) && $secretKey !== '')
            || (is_string($hostname) && $hostname !== '');
        $configured = is_string($siteKey) && $siteKey !== ''
            && is_string($secretKey) && $secretKey !== ''
            && is_string($hostname) && preg_match('/^[A-Za-z0-9.-]+$/', $hostname) === 1;

        return response()->json([
            'enabled' => $enabled,
            'configured' => $configured,
            'provider' => $configured ? 'cloudflare_turnstile' : null,
            'site_key' => is_string($siteKey) && $siteKey !== '' ? $siteKey : null,
            'origin' => $configured ? 'https://'.$hostname.'/' : null,
            'google_enabled' => is_string(config('services.google.client_id'))
                && config('services.google.client_id') !== '',
            'facebook_enabled' => is_string(config('services.facebook.app_id'))
                && config('services.facebook.app_id') !== ''
                && is_string(config('services.facebook.app_secret'))
                && config('services.facebook.app_secret') !== '',
        ]);
    }

    public function requestRegistrationOtp(Request $request): JsonResponse
    {
        $data = $request->validate([
            'full_name' => ['required', 'string', 'max:255'],
            'email' => $this->emailRules(),
            'education_level' => ['required', 'string', 'in:SD,SMP,SMA/SMK,Kuliah'],
            'gender' => ['required', 'string', 'in:male,female'],
            'password' => $this->passwordRules(),
            'captcha_token' => ['nullable', 'string', 'max:4096'],
        ]);
        if (!Schema::hasColumn('users', 'gender')) {
            return response()->json([
                'message' => 'Pendaftaran belum dapat diproses. Profil pengguna belum siap; hubungi pengelola aplikasi.',
            ], 503);
        }
        if (!$this->verifyCaptcha($request, $data['captcha_token'] ?? null)) {
            return response()->json(['message' => 'Verifikasi CAPTCHA gagal. Coba lagi.'], 422);
        }
        $email = $this->normalizeEmail($data['email']);

        if (User::withTrashed()->whereRaw('LOWER(email) = ?', [$email])->exists()) {
            $this->consumeOtp('register', $email);
            return response()->json(['message' => 'Email sudah terdaftar.'], 422);
        }

        return $this->issueOtp('register', $email, [
            'full_name' => trim($data['full_name']),
            'education_level' => $data['education_level'],
            'gender' => $data['gender'],
            'password_hash' => Hash::make($data['password']),
        ]);
    }

    public function verifyRegistrationOtp(Request $request): JsonResponse
    {
        $data = $request->validate([
            'email' => $this->emailRules(),
            'code' => ['required', 'digits:6'],
        ]);
        $email = $this->normalizeEmail($data['email']);
        $otpKey = $this->otpCacheKey('register', $email);

        $result = $this->withOtpLock($otpKey, function () use ($data, $email, $otpKey): JsonResponse {
            $record = $this->validatedOtpRecord('register', $email, $data['code']);
            if ($record instanceof JsonResponse) {
                return $record;
            }

            if (User::withTrashed()->whereRaw('LOWER(email) = ?', [$email])->exists()) {
                return response()->json(['message' => 'Email sudah terdaftar.'], 422);
            }
            if (!Schema::hasColumn('users', 'gender')) {
                return response()->json([
                    'message' => 'Pendaftaran belum dapat diproses. Profil pengguna belum siap; hubungi pengelola aplikasi.',
                ], 503);
            }

            User::query()->create([
                'full_name' => $record['full_name'],
                'email' => $email,
                'education_level' => $record['education_level'],
                'gender' => $record['gender'],
                'password' => $record['password_hash'],
                'email_verified_at' => now(),
                'role' => 'user',
                'status' => 'active',
            ]);

            $this->consumeOtp('register', $email);

            return response()->json([
                'message' => 'Akun berhasil diverifikasi. Silakan masuk.',
            ], 201);
        });

        return $result ?? response()->json([
            'message' => 'Verifikasi sedang diproses. Coba lagi.',
        ], 409);
    }

    public function login(Request $request): JsonResponse
    {
        $data = $request->validate([
            'email' => $this->emailRules(),
            'password' => $this->strongPasswordRules(),
            'captcha_token' => ['nullable', 'string', 'max:4096'],
        ]);
        if (!$this->verifyCaptcha($request, $data['captcha_token'] ?? null)) {
            return response()->json(['message' => 'Verifikasi CAPTCHA gagal. Coba lagi.'], 422);
        }
        $email = $this->normalizeEmail($data['email']);

        $user = User::query()
            ->whereRaw('LOWER(email) = ?', [$email])
            ->where('role', 'user')
            ->where('status', 'active')
            ->whereNotNull('email_verified_at')
            ->whereNotNull('password')
            ->first();

        if ($user === null || $user->password === null || !Hash::check($data['password'], $user->password)) {
            return response()->json(['message' => 'Email atau password tidak valid.'], 401);
        }

        $issued = $this->tokens->issue($user);

        return response()->json([
            'token_type' => 'Bearer',
            'token' => $issued['token'],
            'expires_at' => $issued['expires_at'],
            'user' => $this->userPayload($user),
        ]);
    }

    public function requestPasswordResetOtp(Request $request): JsonResponse
    {
        $data = $request->validate([
            'email' => $this->emailRules(),
            'captcha_token' => ['nullable', 'string', 'max:4096'],
        ]);
        if (!$this->verifyCaptcha($request, $data['captcha_token'] ?? null)) {
            return response()->json([
                'message' => 'Verifikasi CAPTCHA gagal. Coba lagi.',
            ], 422);
        }
        $email = $this->normalizeEmail($data['email']);

        if (!$this->mailTransportConfigured()) {
            return response()->json(['message' => 'Pengiriman email belum dikonfigurasi.'], 503);
        }

        $user = User::query()
            ->whereRaw('LOWER(email) = ?', [$email])
            ->whereNotNull('email_verified_at')
            ->whereNotNull('password')
            ->first();

        $response = $this->issueOtp('password_reset', $email, [], $user !== null);
        if ($response->getStatusCode() === 429) {
            return $response;
        }

        return response()->json([
            'message' => 'Jika email terdaftar, kode akan dikirim. Akun yang hanya memakai Google atau Facebook perlu dipulihkan melalui penyedia tersebut.',
            'resend_after_seconds' => self::OTP_RESEND_SECONDS,
        ], 202);
    }

    public function verifyPasswordResetOtp(Request $request): JsonResponse
    {
        $data = $request->validate([
            'email' => $this->emailRules(),
            'code' => ['required', 'digits:6'],
        ]);
        $email = $this->normalizeEmail($data['email']);
        $otpKey = $this->otpCacheKey('password_reset', $email);

        $result = $this->withOtpLock($otpKey, function () use ($data, $email): JsonResponse {
            $record = $this->validatedOtpRecord('password_reset', $email, $data['code']);
            if ($record instanceof JsonResponse) {
                return $record;
            }

            return response()->json(['message' => 'Kode terverifikasi. Silakan buat password baru.']);
        });

        return $result ?? response()->json([
            'message' => 'Verifikasi sedang diproses. Coba lagi.',
        ], 409);
    }

    public function resetPassword(Request $request): JsonResponse
    {
        $data = $request->validate([
            'email' => $this->emailRules(),
            'code' => ['required', 'digits:6'],
            'password' => $this->passwordRules(),
        ]);
        $email = $this->normalizeEmail($data['email']);
        $otpKey = $this->otpCacheKey('password_reset', $email);

        $result = $this->withOtpLock($otpKey, function () use ($data, $email, $otpKey): JsonResponse {
            $record = $this->validatedOtpRecord('password_reset', $email, $data['code']);
            if ($record instanceof JsonResponse) {
                return $record;
            }

            $user = User::query()
                ->whereRaw('LOWER(email) = ?', [$email])
                ->whereNotNull('email_verified_at')
                ->first();

            if ($user === null) {
                $this->consumeOtp('password_reset', $email);
                return response()->json(['message' => 'Kode tidak valid atau sudah kedaluwarsa.'], 422);
            }

            $user->forceFill(['password' => $data['password']])->save();
            $this->tokens->revokeAllFor($user);
            $this->consumeOtp('password_reset', $email);

            return response()->json(['message' => 'Password berhasil diperbarui.']);
        });

        return $result ?? response()->json([
            'message' => 'Verifikasi sedang diproses. Coba lagi.',
        ], 409);
    }

    public function me(Request $request): JsonResponse
    {
        return response()->json(['user' => $this->userPayload($request->user())]);
    }

    public function logout(Request $request): JsonResponse
    {
        $this->tokens->revoke(
            (string) $request->attributes->get('mobile_auth_token'),
            $request->user()
        );

        return response()->json(['message' => 'Berhasil keluar.']);
    }

    public function googleLogin(Request $request): JsonResponse
    {
        $data = $request->validate([
            'id_token' => ['required', 'string', 'max:8192'],
            'captcha_token' => ['nullable', 'string', 'max:4096'],
        ]);
        if (!$this->verifyCaptcha($request, $data['captcha_token'] ?? null)) {
            return response()->json(['message' => 'Verifikasi CAPTCHA gagal. Coba lagi.'], 422);
        }
        $clientId = config('services.google.client_id');

        if (!is_string($clientId) || $clientId === '') {
            return response()->json(['message' => 'Google Sign-In belum dikonfigurasi.'], 503);
        }

        try {
            $verification = Http::acceptJson()
                ->timeout(8)
                ->get('https://oauth2.googleapis.com/tokeninfo', ['id_token' => $data['id_token']]);
        } catch (\Illuminate\Http\Client\ConnectionException $exception) {
            Log::warning('Google token verification request failed.', [
                'exception_type' => $exception::class,
            ]);
            return response()->json(['message' => 'Layanan Google belum dapat dihubungi.'], 503);
        }

        if (!$verification->successful()) {
            return response()->json(['message' => 'Token Google tidak valid.'], 401);
        }

        $claims = $verification->json();
        if (!is_array($claims)
            || !hash_equals($clientId, (string) ($claims['aud'] ?? ''))
            || !in_array($claims['iss'] ?? null, ['https://accounts.google.com', 'accounts.google.com'], true)
            || !in_array($claims['email_verified'] ?? null, ['true', true], true)
            || (int) ($claims['exp'] ?? 0) <= now()->timestamp
            || empty($claims['sub'])
            || empty($claims['email'])) {
            return response()->json(['message' => 'Identitas Google tidak dapat diverifikasi.'], 401);
        }

        return $this->authenticateSocialAccount(
            'google_id',
            (string) $claims['sub'],
            (string) $claims['email'],
            (string) ($claims['name'] ?? ''),
            true
        );
    }

    public function facebookLogin(Request $request): JsonResponse
    {
        $data = $request->validate([
            'access_token' => ['required', 'string', 'max:8192'],
            'captcha_token' => ['nullable', 'string', 'max:4096'],
        ]);
        if (!$this->verifyCaptcha($request, $data['captcha_token'] ?? null)) {
            return response()->json(['message' => 'Verifikasi CAPTCHA gagal. Coba lagi.'], 422);
        }
        $appId = config('services.facebook.app_id');
        $appSecret = config('services.facebook.app_secret');

        if (!is_string($appId) || $appId === '' || !is_string($appSecret) || $appSecret === '') {
            return response()->json(['message' => 'Facebook Login belum dikonfigurasi.'], 503);
        }

        $graphVersion = config('services.facebook.graph_version', 'v22.0');
        try {
            $verification = Http::acceptJson()
                ->timeout(8)
                ->get("https://graph.facebook.com/{$graphVersion}/debug_token", [
                    'input_token' => $data['access_token'],
                    'access_token' => $appId.'|'.$appSecret,
                ]);
        } catch (\Illuminate\Http\Client\ConnectionException $exception) {
            Log::warning('Facebook token verification request failed.', [
                'exception_type' => $exception::class,
            ]);
            return response()->json(['message' => 'Layanan Facebook belum dapat dihubungi.'], 503);
        }

        if (!$verification->successful()) {
            return response()->json(['message' => 'Token Facebook tidak valid.'], 401);
        }

        $tokenData = $verification->json('data');
        if (!is_array($tokenData)
            || ($tokenData['is_valid'] ?? false) !== true
            || !hash_equals($appId, (string) ($tokenData['app_id'] ?? ''))
            || empty($tokenData['user_id'])) {
            return response()->json(['message' => 'Identitas Facebook tidak dapat diverifikasi.'], 401);
        }

        try {
            $profile = Http::acceptJson()
                ->withToken($data['access_token'])
                ->timeout(8)
                ->get("https://graph.facebook.com/{$graphVersion}/me", [
                    'fields' => 'id,name,email',
                ]);
        } catch (\Illuminate\Http\Client\ConnectionException $exception) {
            Log::warning('Facebook profile request failed.', [
                'exception_type' => $exception::class,
            ]);
            return response()->json(['message' => 'Profil Facebook belum dapat diambil.'], 503);
        }

        if (!$profile->successful() || !is_array($profile->json())) {
            return response()->json(['message' => 'Profil Facebook tidak dapat diambil.'], 401);
        }

        $profileData = $profile->json();
        if (!hash_equals((string) $tokenData['user_id'], (string) ($profileData['id'] ?? ''))
            || empty($profileData['email'])) {
            return response()->json([
                'message' => 'Facebook tidak menyediakan email. Gunakan login email atau akun yang sudah terhubung.',
            ], 422);
        }

        return $this->authenticateSocialAccount(
            'facebook_id',
            (string) $tokenData['user_id'],
            (string) $profileData['email'],
            (string) ($profileData['name'] ?? ''),
            true
        );
    }

    private function authenticateSocialAccount(
        string $providerColumn,
        string $providerId,
        string $email,
        string $name,
        bool $verifiedEmail
    ): JsonResponse {
        $email = $this->normalizeEmail($email);
        $user = User::query()->where($providerColumn, $providerId)->first();

        if ($user === null) {
            if (User::withTrashed()->whereRaw('LOWER(email) = ?', [$email])->exists()) {
                return response()->json([
                    'message' => 'Email sudah digunakan. Masuk dengan metode awal sebelum menghubungkan akun.',
                ], 409);
            }

            if (!$verifiedEmail) {
                return response()->json([
                    'message' => 'Email akun Facebook belum diverifikasi.',
                ], 422);
            }

            $user = User::query()->create([
                'full_name' => trim($name) !== '' ? trim($name) : $email,
                'email' => $email,
                $providerColumn => $providerId,
                'email_verified_at' => now(),
                'role' => 'user',
                'status' => 'active',
            ]);
        }

        if ($user->role !== 'user' || $user->status !== 'active') {
            return response()->json(['message' => 'Akun ini tidak dapat digunakan untuk aplikasi.'], 403);
        }

        $issued = $this->tokens->issue($user);

        return response()->json([
            'token_type' => 'Bearer',
            'token' => $issued['token'],
            'expires_at' => $issued['expires_at'],
            'user' => $this->userPayload($user),
        ]);
    }

    private function verifyCaptcha(Request $request, ?string $token): bool
    {
        $siteKey = config('services.turnstile.site_key');
        $secretKey = config('services.turnstile.secret_key');
        $hostname = config('services.turnstile.hostname');

        if ((!is_string($siteKey) || $siteKey === '')
            && (!is_string($secretKey) || $secretKey === '')
            && (!is_string($hostname) || $hostname === '')) {
            return true;
        }

        if (!is_string($siteKey) || $siteKey === '' || !is_string($secretKey) || $secretKey === '') {
            return false;
        }
        if (!is_string($hostname) || preg_match('/^[A-Za-z0-9.-]+$/', $hostname) !== 1) {
            return false;
        }

        if (!is_string($token) || $token === '') {
            return false;
        }

        try {
            $response = Http::asForm()
                ->timeout(8)
                ->post('https://challenges.cloudflare.com/turnstile/v0/siteverify', [
                    'secret' => $secretKey,
                    'response' => $token,
                    'remoteip' => $request->ip(),
                ]);
        } catch (\Illuminate\Http\Client\ConnectionException $exception) {
            Log::warning('Turnstile verification request failed.', [
                'exception_type' => $exception::class,
            ]);
            return false;
        }

        return $response->successful()
            && $response->json('success') === true
            && strcasecmp((string) $response->json('hostname'), $hostname) === 0;
    }

    private function issueOtp(string $purpose, string $email, array $data, bool $send = true): JsonResponse
    {
        $emailHash = hash('sha256', $email);
        $throttleKey = "studymate:auth:otp:resend:{$purpose}:{$emailHash}";

        if (!$this->authCache()->add($throttleKey, now()->timestamp, self::OTP_RESEND_SECONDS)) {
            $lastRequestedAt = (int) $this->authCache()->get($throttleKey, now()->timestamp);
            $remainingSeconds = max(
                1,
                self::OTP_RESEND_SECONDS - (now()->timestamp - $lastRequestedAt)
            );
            return response()->json([
                'message' => 'Tunggu sebelum meminta kode baru.',
                'resend_after_seconds' => $remainingSeconds,
            ], 429);
        }

        if (!$send) {
            return response()->json(['message' => 'Permintaan diterima.'], 202);
        }

        if (!$this->mailTransportConfigured()) {
            Cache::forget($throttleKey);
            return response()->json([
                'message' => 'Pengiriman email belum dikonfigurasi.',
            ], 503);
        }

        $code = str_pad((string) random_int(0, 999999), 6, '0', STR_PAD_LEFT);
        $otpKey = $this->otpCacheKey($purpose, $email);

        $this->authCache()->put($otpKey, [
            'hash' => Hash::make($code),
            'data' => $data,
        ], now()->addMinutes(self::OTP_TTL_MINUTES));
        $this->authCache()->put(
            $this->otpAttemptsCacheKey($purpose, $email),
            0,
            now()->addMinutes(self::OTP_TTL_MINUTES)
        );

        try {
            Mail::to($email)->send(new AuthOtpMail($code, $purpose));
        } catch (TransportExceptionInterface $exception) {
            $this->authCache()->forget($otpKey);
            $this->authCache()->forget($this->otpAttemptsCacheKey($purpose, $email));
            $this->authCache()->forget($throttleKey);
            Log::warning('Mobile OTP email delivery failed.', [
                'exception_type' => $exception::class,
                'purpose' => $purpose,
            ]);

            return response()->json([
                'message' => 'Email belum dapat dikirim. Coba lagi nanti.',
            ], 503);
        }

        return response()->json([
            'message' => 'Kode verifikasi telah dikirim.',
            'resend_after_seconds' => self::OTP_RESEND_SECONDS,
        ], 202);
    }

    private function validatedOtpRecord(string $purpose, string $email, string $code): array|JsonResponse
    {
        $otpKey = $this->otpCacheKey($purpose, $email);
        $attemptKey = $this->otpAttemptsCacheKey($purpose, $email);
        $record = $this->authCache()->get($otpKey);

        if (!is_array($record) || !isset($record['hash']) || !is_array($record['data'] ?? null)) {
            return response()->json(['message' => 'Kode tidak valid atau sudah kedaluwarsa.'], 422);
        }

        $attempts = (int) $this->authCache()->get($attemptKey, 0);
        if ($attempts >= self::OTP_MAX_ATTEMPTS) {
            $this->consumeOtp($purpose, $email);
            return response()->json(['message' => 'Batas percobaan kode tercapai. Minta kode baru.'], 429);
        }

        $this->authCache()->increment($attemptKey);
        if (!Hash::check($code, $record['hash'])) {
            if ((int) $this->authCache()->get($attemptKey, 0) >= self::OTP_MAX_ATTEMPTS) {
                $this->consumeOtp($purpose, $email);
                return response()->json(['message' => 'Batas percobaan kode tercapai. Minta kode baru.'], 429);
            }

            return response()->json(['message' => 'Kode tidak valid atau sudah kedaluwarsa.'], 422);
        }

        return $record['data'];
    }

    private function consumeOtp(string $purpose, string $email): void
    {
        $this->authCache()->forget($this->otpCacheKey($purpose, $email));
        $this->authCache()->forget($this->otpAttemptsCacheKey($purpose, $email));
    }

    private function withOtpLock(string $otpKey, callable $callback): mixed
    {
        $lock = $this->authCache()->lock($otpKey.':verify-lock', 10);
        if (!$lock->get()) {
            return null;
        }

        try {
            return $callback();
        } finally {
            $lock->release();
        }
    }

    private function otpCacheKey(string $purpose, string $email): string
    {
        return 'studymate:auth:otp:'.$purpose.':'.hash('sha256', $email);
    }

    private function otpAttemptsCacheKey(string $purpose, string $email): string
    {
        return $this->otpCacheKey($purpose, $email).':attempts';
    }

    private function normalizeEmail(string $email): string
    {
        return Str::lower(trim($email));
    }

    private function emailRules(): array
    {
        return [
            'required',
            'email',
            'regex:'.self::EMAIL_FORMAT_REGEX,
            'max:255',
        ];
    }

    private function passwordRules(): array
    {
        return [
            'required',
            'string',
            'confirmed',
            ...$this->strongPasswordRules(),
        ];
    }

    private function strongPasswordRules(): array
    {
        return [
            'required',
            'string',
            'regex:'.self::PASSWORD_POLICY_REGEX,
        ];
    }

    private function authCache(): Repository
    {
        return Cache::store('database');
    }

    private function mailTransportConfigured(): bool
    {
        return app()->environment('testing')
            || !in_array(config('mail.default'), ['log', 'array'], true);
    }

    private function userPayload(User $user): array
    {
        return [
            'id' => $user->getKey(),
            'full_name' => $user->full_name,
            'email' => $user->email,
            'role' => $user->role,
            'status' => $user->status,
            'email_verified_at' => $user->email_verified_at?->toISOString(),
        ];
    }
}
