<?php
declare(strict_types=1);

function json_bytes($value, int $extra_flags = 0): string {
    return json_encode(
        $value,
        JSON_THROW_ON_ERROR | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES |
        JSON_UNESCAPED_LINE_TERMINATORS | $extra_flags
    );
}

function canonical_json($value): string {
    if ($value instanceof stdClass) {
        $fields = get_object_vars($value);
        // Match Kotlin String ordering, including when a key contains a supplementary character.
        uksort($fields, static function ($left, $right): int {
            return strcmp(iconv('UTF-8', 'UTF-16BE', (string) $left), iconv('UTF-8', 'UTF-16BE', (string) $right));
        });
        $members = [];
        foreach ($fields as $key => $member) {
            $members[] = json_bytes((string) $key) . ':' . canonical_json($member);
        }
        return '{' . implode(',', $members) . '}';
    }
    if (is_array($value)) {
        return '[' . implode(',', array_map('canonical_json', $value)) . ']';
    }
    if (is_float($value)) {
        throw new RuntimeException('The v1 fixture includes only integer JSON numbers.');
    }
    return json_bytes($value);
}

function canonical_payload(stdClass $payload): string {
    $unsigned = clone $payload;
    unset($unsigned->integrity);
    return canonical_json($unsigned);
}

function signing_case(string $id, string $profile, stdClass $payload, string $expected): array {
    return [
        'id' => $id,
        'profile' => $profile,
        'expected' => $expected,
        'canonicalUtf8' => canonical_payload($payload),
        'payload' => $payload,
    ];
}

function generate_fixture(): array {
    $profiles = [];
    $signed = [];
    foreach (['WORDPRESS' => 'wp', 'SPRING' => 'spring'] as $profile => $slug) {
        $tenant_id = 'fixture-' . $slug;
        $key_id = 'fixture-' . $slug . '-v1';
        $key_pair = sodium_crypto_sign_keypair();
        $secret_key = sodium_crypto_sign_secretkey($key_pair);
        $payload = (object) [
            'tenantId' => $tenant_id,
            'features' => (object) [
                'commerce.physical' => true, 'commerce.core' => true, 'content.blog' => true,
                'commerce.digital' => false, 'academy.core' => false, 'academy.quiz' => false,
                'academy.certificate' => false, 'clinic.booking' => false, 'clinic.messaging' => false,
                'psych.tests' => false, 'wallet' => false, 'admin.mobile' => false,
            ],
            'schemaVersion' => 1,
            'expiresAt' => '2026-08-27T00:00:00Z',
            'minimumAppVersion' => '1.0.0',
            'issuedAt' => '2026-08-26T00:00:00Z',
            'manifestVersion' => '2026.08.1',
            'backendProfile' => $profile,
        ];
        if ($profile === 'WORDPRESS') {
            $payload->hostMode = 'plugin';
            $payload->providerMetadata = (object) [
                'mode' => 'plugin', 'backendProfile' => 'WORDPRESS', 'kernelVersion' => '1.0.0',
                'themeVersion' => null, 'pluginVersion' => '1.0.0', 'wooCommerceActive' => true,
                'activeTheme' => 'پوسته / "آزمایشی" 🧭',
            ];
        }
        try {
            $signature = sodium_crypto_sign_detached(canonical_payload($payload), $secret_key);
            $profiles[$profile] = [
                'tenantId' => $tenant_id,
                'origin' => 'https://' . $slug . '.fixture.test',
                'keys' => [
                    $key_id => sodium_bin2base64(sodium_crypto_sign_publickey($key_pair), SODIUM_BASE64_VARIANT_URLSAFE_NO_PADDING),
                ],
            ];
        } finally {
            sodium_memzero($secret_key);
            sodium_memzero($key_pair);
        }
        $payload->integrity = (object) [
            'algorithm' => 'Ed25519',
            'keyId' => $key_id,
            'signature' => sodium_bin2base64($signature, SODIUM_BASE64_VARIANT_URLSAFE_NO_PADDING),
        ];
        $signed[$profile] = $payload;
    }

    $wordpress = $signed['WORDPRESS'];
    $spring = $signed['SPRING'];
    $unsigned = clone $wordpress;
    unset($unsigned->integrity);
    $modified = clone $wordpress;
    $modified->features = clone $wordpress->features;
    $modified->features->{'commerce.physical'} = false;
    $unknown_key = clone $wordpress;
    $unknown_key->integrity = clone $wordpress->integrity;
    $unknown_key->integrity->keyId = $spring->integrity->keyId;
    $wrong_tenant = clone $wordpress;
    $wrong_tenant->tenantId = 'another-fixture-tenant';
    $probe = (object) [
        "\u{E000}" => (object) [],
        '🧭' => ["مسیر /\r\n\u{2028}", null, (object) ['z' => true, 'a' => false]],
        'emptyArray' => [],
    ];
    return [
        'fixtureVersion' => 1,
        'nowEpochMillis' => (int) strtotime('2026-08-26T12:00:00Z') * 1000,
        'appVersion' => '2.4.0',
        'trustedProfiles' => $profiles,
        'encodingProbe' => ['value' => $probe, 'canonicalUtf8' => canonical_json($probe)],
        'cases' => [
            signing_case('valid-wordpress', 'WORDPRESS', $wordpress, 'accepted'),
            signing_case('valid-spring-contract', 'SPRING', $spring, 'accepted'),
            signing_case('missing-integrity', 'WORDPRESS', $unsigned, 'missing-integrity'),
            signing_case('changed-feature', 'WORDPRESS', $modified, 'invalid-signature'),
            signing_case('untrusted-key-for-profile', 'WORDPRESS', $unknown_key, 'unknown-key'),
            signing_case('wrong-tenant', 'WORDPRESS', $wrong_tenant, 'tenant-mismatch'),
            signing_case('wrong-profile', 'SPRING', $wordpress, 'profile-mismatch'),
        ],
    ];
}

function verify_case(stdClass $case, stdClass $trusted): string {
    $payload = $case->payload;
    if ($payload->backendProfile !== $case->profile) {
        return 'profile-mismatch';
    }
    if ($payload->tenantId !== $trusted->tenantId) {
        return 'tenant-mismatch';
    }
    if (!isset($payload->integrity)) {
        return 'missing-integrity';
    }
    $integrity = $payload->integrity;
    $key = $trusted->keys->{$integrity->keyId} ?? null;
    if ($key === null) {
        return 'unknown-key';
    }
    if ($integrity->algorithm !== 'Ed25519') {
        return 'invalid-signature';
    }
    $signature = sodium_base642bin($integrity->signature, SODIUM_BASE64_VARIANT_URLSAFE_NO_PADDING);
    $public_key = sodium_base642bin($key, SODIUM_BASE64_VARIANT_URLSAFE_NO_PADDING);
    $valid = sodium_crypto_sign_verify_detached($signature, canonical_payload($payload), $public_key);
    return $valid ? 'accepted' : 'invalid-signature';
}

if (($argv[1] ?? '') === '--generate') {
    echo json_bytes(generate_fixture(), JSON_PRETTY_PRINT) . PHP_EOL;
    exit;
}

$fixture = json_decode(file_get_contents(__DIR__ . '/manifest-signing-v1.json'), false, 512, JSON_THROW_ON_ERROR);
if ($fixture->fixtureVersion !== 1 || canonical_json($fixture->encodingProbe->value) !== $fixture->encodingProbe->canonicalUtf8) {
    throw new RuntimeException('Canonical encoding probe differs.');
}
echo 'PASS canonical-encoding' . PHP_EOL;
foreach ($fixture->cases as $case) {
    $actual = verify_case($case, $fixture->trustedProfiles->{$case->profile});
    if (canonical_payload($case->payload) !== $case->canonicalUtf8 || $actual !== $case->expected) {
        throw new RuntimeException("{$case->id}: expected {$case->expected}, got {$actual} or canonical bytes differ.");
    }
    echo "PASS {$case->id}: $actual" . PHP_EOL;
}
