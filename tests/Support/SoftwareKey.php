<?php

namespace Tests\Support;

use OpenSSLAsymmetricKey;

/**
 * A pretend security key: it makes passkeys and signs with them just as a phone or laptop would, so
 * tests can go through the real checks instead of around them.
 */
class SoftwareKey
{
    private OpenSSLAsymmetricKey $key;

    private string $id;

    private ?string $userHandle = null;

    /** @param  string  $origin  The address the browser says it is on. */
    public function __construct(private string $origin)
    {
        $this->key = openssl_pkey_new(['private_key_type' => OPENSSL_KEYTYPE_EC, 'curve_name' => 'prime256v1']);
        $this->id = random_bytes(32);
    }

    /** This same key, used on another address. */
    public function on(string $origin): static
    {
        $copy = clone $this;
        $copy->origin = $origin;

        return $copy;
    }

    /**
     * What the browser sends to add this key to an account.
     *
     * @param  array<string, mixed>  $options  As handed out by the site.
     * @return array<string, mixed>
     */
    public function register(array $options): array
    {
        $this->userHandle = $options['user']['id'];

        // The public key: an elliptic curve (P-256) key for ES256 signatures, in COSE form.
        ['x' => $x, 'y' => $y] = openssl_pkey_get_details($this->key)['ec'];
        $publicKey = "\xa5\x01\x02\x03\x26\x20\x01\x21\x58\x20".str_pad($x, 32, "\0", STR_PAD_LEFT)."\x22\x58\x20".str_pad($y, 32, "\0", STR_PAD_LEFT);

        // 0x45: someone was there, it was the right person, and a new key follows.
        $data = $this->authenticatorData($options['rp']['id'], "\x45")
            .str_repeat("\0", 16).pack('n', strlen($this->id)).$this->id.$publicKey;

        return $this->credential([
            'clientDataJSON' => self::encode($this->clientData('webauthn.create', $options)),
            'attestationObject' => self::encode("\xa3\x63fmt\x64none\x67attStmt\xa0\x68authData\x59".pack('n', strlen($data)).$data),
        ]);
    }

    /**
     * What the browser sends to log in or to confirm it's you.
     *
     * @param  array<string, mixed>  $options  As handed out by the site.
     * @return array<string, mixed>
     */
    public function sign(array $options): array
    {
        $clientData = $this->clientData('webauthn.get', $options);
        $data = $this->authenticatorData($options['rpId'], "\x05");
        openssl_sign($data.hash('sha256', $clientData, true), $signature, $this->key, OPENSSL_ALGO_SHA256);

        return $this->credential([
            'clientDataJSON' => self::encode($clientData),
            'authenticatorData' => self::encode($data),
            'signature' => self::encode($signature),
            'userHandle' => $this->userHandle,
        ]);
    }

    /** @param  array<string, mixed>  $options */
    private function clientData(string $type, array $options): string
    {
        return json_encode(['type' => $type, 'challenge' => $options['challenge'], 'origin' => $this->origin, 'crossOrigin' => false], JSON_UNESCAPED_SLASHES);
    }

    private function authenticatorData(string $site, string $flags): string
    {
        return hash('sha256', $site, true).$flags."\0\0\0\0"; // The last four: a counter this key doesn't keep.
    }

    /**
     * @param  array<string, mixed>  $response
     * @return array<string, mixed>
     */
    private function credential(array $response): array
    {
        return ['id' => self::encode($this->id), 'rawId' => self::encode($this->id), 'type' => 'public-key', 'clientExtensionResults' => [], 'response' => $response];
    }

    private static function encode(string $bytes): string
    {
        return rtrim(strtr(base64_encode($bytes), '+/', '-_'), '=');
    }
}
