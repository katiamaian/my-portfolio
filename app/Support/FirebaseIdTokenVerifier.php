<?php

namespace App\Support;

use Firebase\JWT\JWT;
use Firebase\JWT\Key;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use UnexpectedValueException;

class FirebaseIdTokenVerifier
{
    private const CERTS_URL = 'https://www.googleapis.com/robot/v1/metadata/x509/securetoken@system.gserviceaccount.com';

    public static function isConfigured(): bool
    {
        return filled(config('services.firebase.api_key'))
            && filled(config('services.firebase.auth_domain'))
            && filled(config('services.firebase.project_id'));
    }

    /**
     * Verify a Firebase Auth ID token and return its validated claims.
     *
     * @return array{uid: string, email: string, name: string, email_verified: bool}
     */
    public function verify(string $idToken): array
    {
        $projectId = trim((string) config('services.firebase.project_id'));
        if ($projectId === '') {
            throw new UnexpectedValueException('Firebase project ID is not configured.');
        }

        $certs = $this->certificates();
        $keys = [];
        foreach ($certs as $kid => $pem) {
            if (\is_string($kid) && \is_string($pem) && $pem !== '') {
                $keys[$kid] = new Key($pem, 'RS256');
            }
        }

        if ($keys === []) {
            throw new UnexpectedValueException('No Firebase signing certificates are available.');
        }

        $previousLeeway = JWT::$leeway;
        JWT::$leeway = 60;

        try {
            $payload = (array) JWT::decode($idToken, $keys);
        } finally {
            JWT::$leeway = $previousLeeway;
        }

        $expectedIssuer = 'https://securetoken.google.com/'.$projectId;
        $uid = $payload['sub'] ?? null;
        $email = $payload['email'] ?? null;
        $emailVerified = $payload['email_verified'] ?? false;
        $authTime = $payload['auth_time'] ?? null;

        if (
            ($payload['aud'] ?? null) !== $projectId
            || ($payload['iss'] ?? null) !== $expectedIssuer
            || ! \is_string($uid) || trim($uid) === ''
            || ! \is_string($email) || ! filter_var($email, FILTER_VALIDATE_EMAIL)
            || $emailVerified !== true
            || ! is_numeric($authTime) || (int) $authTime > time() + 60
        ) {
            throw new UnexpectedValueException('Invalid Firebase ID token claims.');
        }

        $name = isset($payload['name']) && \is_string($payload['name']) ? trim($payload['name']) : '';

        return [
            'uid' => trim($uid),
            'email' => strtolower(trim($email)),
            'name' => $name,
            'email_verified' => true,
        ];
    }

    /**
     * @return array<string, string>
     */
    private function certificates(): array
    {
        return Cache::remember('firebase.x509.certificates', now()->addHour(), function (): array {
            $response = Http::timeout(10)->get(self::CERTS_URL);

            if (! $response->successful()) {
                throw new UnexpectedValueException('Could not download Firebase public certificates.');
            }

            $data = $response->json();

            return \is_array($data) ? $data : [];
        });
    }
}
