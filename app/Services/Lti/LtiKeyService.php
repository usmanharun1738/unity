<?php

namespace App\Services\Lti;

use App\Models\LtiPlatformKey;
use Illuminate\Support\Str;
use RuntimeException;

class LtiKeyService
{
    /**
     * Retrieve the active RSA-2048 platform key or generate one if none exists.
     */
    public function ensureActiveKey(): LtiPlatformKey
    {
        $existing = LtiPlatformKey::query()->where('is_active', true)->latest('id')->first();

        if ($existing) {
            return $existing;
        }

        $resource = openssl_pkey_new([
            'digest_alg' => 'sha256',
            'private_key_bits' => 2048,
            'private_key_type' => OPENSSL_KEYTYPE_RSA,
        ]);

        if ($resource === false) {
            throw new RuntimeException('Unable to generate RSA-2048 keypair for LTI 1.3 platform.');
        }

        $privateKeyPem = '';
        if (! openssl_pkey_export($resource, $privateKeyPem)) {
            throw new RuntimeException('Unable to export LTI 1.3 private key.');
        }

        $details = openssl_pkey_get_details($resource);
        if ($details === false || ! isset($details['key'])) {
            throw new RuntimeException('Unable to extract LTI 1.3 public key.');
        }

        return LtiPlatformKey::query()->create([
            'kid' => 'unity-lti-'.Str::lower(Str::random(12)),
            'algorithm' => 'RS256',
            'public_key' => $details['key'],
            'private_key' => $privateKeyPem,
            'is_active' => true,
        ]);
    }

    /**
     * Export active platform keys as an RFC 7517 JWKS payload.
     *
     * @return array{keys: array<int, array<string, string>>}
     */
    public function getJwks(): array
    {
        $this->ensureActiveKey();

        $keys = LtiPlatformKey::query()
            ->where('is_active', true)
            ->get()
            ->map(function (LtiPlatformKey $key): array {
                $resource = openssl_pkey_get_public($key->public_key);
                if ($resource === false) {
                    throw new RuntimeException("Invalid public key for kid [{$key->kid}].");
                }

                $details = openssl_pkey_get_details($resource);
                if ($details === false || ! isset($details['rsa']['n'], $details['rsa']['e'])) {
                    throw new RuntimeException("Unable to parse RSA components for kid [{$key->kid}].");
                }

                return [
                    'kty' => 'RSA',
                    'alg' => $key->algorithm,
                    'use' => 'sig',
                    'kid' => $key->kid,
                    'n' => $this->base64UrlEncode($details['rsa']['n']),
                    'e' => $this->base64UrlEncode($details['rsa']['e']),
                ];
            })
            ->values()
            ->all();

        return ['keys' => $keys];
    }

    /**
     * Sign a payload into an RS256 JWT using the active platform key.
     *
     * @param  array<string, mixed>  $payload
     */
    public function signJwt(array $payload): string
    {
        $key = $this->ensureActiveKey();

        $header = [
            'typ' => 'JWT',
            'alg' => 'RS256',
            'kid' => $key->kid,
        ];

        $segments = [
            $this->base64UrlEncode((string) json_encode($header, JSON_THROW_ON_ERROR)),
            $this->base64UrlEncode((string) json_encode($payload, JSON_THROW_ON_ERROR)),
        ];

        $signingInput = implode('.', $segments);
        $signature = '';

        $privateKey = openssl_pkey_get_private($key->private_key);
        if ($privateKey === false || ! openssl_sign($signingInput, $signature, $privateKey, OPENSSL_ALGO_SHA256)) {
            throw new RuntimeException('Failed to sign LTI 1.3 JWT.');
        }

        $segments[] = $this->base64UrlEncode($signature);

        return implode('.', $segments);
    }

    /**
     * Verify an RS256 JWT against a PEM-encoded RSA public key.
     *
     * @return array<string, mixed>
     */
    public function verifyJwt(string $jwt, string $publicKeyPem): array
    {
        $parts = explode('.', $jwt);
        if (count($parts) !== 3) {
            throw new RuntimeException('Malformed JWT structure.');
        }

        [$encodedHeader, $encodedPayload, $encodedSignature] = $parts;

        $header = json_decode($this->base64UrlDecode($encodedHeader), true);
        $payload = json_decode($this->base64UrlDecode($encodedPayload), true);
        $signature = $this->base64UrlDecode($encodedSignature);

        if (! is_array($header) || ! is_array($payload) || ($header['alg'] ?? null) !== 'RS256') {
            throw new RuntimeException('Unsupported or invalid JWT header.');
        }

        $publicKey = openssl_pkey_get_public($publicKeyPem);
        if ($publicKey === false) {
            throw new RuntimeException('Invalid RSA public key.');
        }

        $verified = openssl_verify(
            "{$encodedHeader}.{$encodedPayload}",
            $signature,
            $publicKey,
            OPENSSL_ALGO_SHA256,
        );

        if ($verified !== 1) {
            throw new RuntimeException('JWT signature verification failed.');
        }

        if (isset($payload['exp']) && (int) $payload['exp'] < time()) {
            throw new RuntimeException('JWT has expired.');
        }

        return $payload;
    }

    public function base64UrlEncode(string $data): string
    {
        return rtrim(strtr(base64_encode($data), '+/', '-_'), '=');
    }

    public function base64UrlDecode(string $data): string
    {
        $remainder = strlen($data) % 4;
        if ($remainder > 0) {
            $data .= str_repeat('=', 4 - $remainder);
        }

        $decoded = base64_decode(strtr($data, '-_', '+/'), true);
        if ($decoded === false) {
            throw new RuntimeException('Invalid base64url encoding.');
        }

        return $decoded;
    }
}
