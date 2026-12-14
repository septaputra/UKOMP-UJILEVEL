<?php

namespace App\Services;

use Illuminate\Support\Facades\Storage;

class AdminIdentityProvider
{
    public function current(): array
    {
        $user = auth()->user();
        $fallback = config('admin.identity', []);

        if ($user) {
            $name = data_get($user, 'full_name') ?: data_get($user, 'name');
            $email = data_get($user, 'email');
            $photo = data_get($user, 'profile_photo_url')
                ?: data_get($user, 'avatar_url')
                ?: data_get($user, 'avatar')
                ?: data_get($user, 'foto');

            return $this->formatProfile(
                $name ?: ($fallback['name'] ?? 'Admin StudyMate'),
                $email ?: ($fallback['email'] ?? 'admin@studymate.com'),
                $photo ?: ($fallback['photo_url'] ?? null)
            );
        }

        return $this->formatProfile(
            $fallback['name'] ?? 'Admin StudyMate',
            $fallback['email'] ?? 'admin@studymate.com',
            $fallback['photo_url'] ?? null
        );
    }

    private function formatProfile(string $name, string $email, ?string $photo): array
    {
        $photoUrl = null;
        if ($photo !== null && trim($photo) !== '') {
            $photoUrl = preg_match('/^https?:\/\//i', $photo) === 1 || str_starts_with($photo, '/')
                ? $photo
                : Storage::disk('public')->url($photo);
        }

        $nameParts = preg_split('/\s+/u', trim($name), -1, PREG_SPLIT_NO_EMPTY) ?: [];
        $initials = collect(array_slice($nameParts, 0, 2))
            ->map(fn (string $part): string => mb_substr($part, 0, 1))
            ->implode('');

        return [
            'name' => $name,
            'email' => $email,
            'photo_url' => $photoUrl,
            'initials' => mb_strtoupper($initials ?: 'A'),
        ];
    }
}
