<?php
/**
 * Focused verification for P07-MIGRATION-SEC-021 (Migration_Crypto):
 * - AEAD AES-256-GCM round-trip succeeds with valid 32-byte key, matching customer_uuid, future expiry
 * - rejects short/wrong key length
 * - rejects wrong decryption key
 * - rejects tampered ciphertext
 * - rejects wrong customer_uuid (AAD binding)
 * - rejects expired bundle (both encrypt-time and decrypt-time)
 */

$wp_load = '/var/www/html/wp-load.php';
if ( ! file_exists( $wp_load ) ) {
	fwrite( STDERR, "wp-load.php not found\n" );
	exit( 1 );
}
require_once $wp_load;

$base = dirname( __DIR__ ) . '/includes/Migration';
require_once $base . '/Migration_Crypto.php';

$passed = 0;
$failed = 0;

function sec021_assert( bool $cond, string $label ): void {
	global $passed, $failed;
	if ( $cond ) {
		echo "PASS: {$label}\n";
		$passed++;
	} else {
		echo "FAIL: {$label}\n";
		$failed++;
	}
}

function sec021_throws( callable $fn ): bool {
	try {
		$fn();
		return false;
	} catch ( \Throwable $e ) {
		return true;
	}
}

$key      = random_bytes( 32 );
$wrongKey = random_bytes( 32 );
$uuid     = 'cust-uuid-021-alpha';
$expiry   = time() + 3600;
$plain    = '{"id":1,"synthetic":true}';

$bundle = \Carmilla\Bridge\Migration\Migration_Crypto::encrypt_payload( $plain, $key, $uuid, $expiry );
sec021_assert( strpos( $bundle, 'synthetic' ) === false, 'Encrypted bundle contains no plaintext' );

$dec = \Carmilla\Bridge\Migration\Migration_Crypto::decrypt_payload( $bundle, $key, $uuid );
sec021_assert( $dec === $plain, 'Valid AEAD decrypt matches original plaintext' );

sec021_assert(
	sec021_throws( static fn() => \Carmilla\Bridge\Migration\Migration_Crypto::encrypt_payload( $plain, 'short-key', $uuid, $expiry ) ),
	'Short key (<32 bytes) rejected'
);
sec021_assert(
	sec021_throws( static fn() => \Carmilla\Bridge\Migration\Migration_Crypto::decrypt_payload( $bundle, $wrongKey, $uuid ) ),
	'Wrong decryption key rejected'
);

// Tamper ciphertext byte inside base64-encoded JSON envelope.
$decoded = json_decode( base64_decode( $bundle, true ), true );
$ct = base64_decode( $decoded['ciphertext'], true );
$ct[0] = chr( ord( $ct[0] ) ^ 0xFF );
$decoded['ciphertext'] = base64_encode( $ct );
$tampered = base64_encode( json_encode( $decoded ) );
sec021_assert(
	sec021_throws( static fn() => \Carmilla\Bridge\Migration\Migration_Crypto::decrypt_payload( $tampered, $key, $uuid ) ),
	'Tampered ciphertext rejected (AEAD tag mismatch)'
);

sec021_assert(
	sec021_throws( static fn() => \Carmilla\Bridge\Migration\Migration_Crypto::decrypt_payload( $bundle, $key, 'cust-uuid-021-other' ) ),
	'Wrong customer_uuid rejected (AAD binding)'
);

sec021_assert(
	sec021_throws( static fn() => \Carmilla\Bridge\Migration\Migration_Crypto::encrypt_payload( $plain, $key, $uuid, time() - 10 ) ),
	'Past expiry rejected at encrypt time'
);

$soonBundle = \Carmilla\Bridge\Migration\Migration_Crypto::encrypt_payload( $plain, $key, $uuid, time() + 1 );
sleep( 2 );
sec021_assert(
	sec021_throws( static fn() => \Carmilla\Bridge\Migration\Migration_Crypto::decrypt_payload( $soonBundle, $key, $uuid ) ),
	'Expired bundle rejected at decrypt time'
);

echo "\nSUMMARY: {$passed} passed, {$failed} failed\n";
exit( $failed > 0 ? 1 : 0 );
