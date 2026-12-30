<?php
// wp eval-file on a disposable test store only. Requires a synthetic product ID.
if ( ! defined( 'WP_CLI' ) || ! WP_CLI || 'isolated' !== getenv( 'CARMILLA_TIMER_QA' ) ) {
	exit( 1 );
}
$product = wc_get_product( (int) getenv( 'QA_PRODUCT_ID' ) );
if ( ! $product || 'QA-Carmilla-457' !== $product->get_name() ) {
	throw new RuntimeException( 'Missing fixture' );
}
$ids = array( $product->get_id() );
$now = time();
$future = ( new DateTimeImmutable( '+2 days', wp_timezone() ) )->format( 'Y-m-d H:i' );
$expected = date_create_immutable_from_format( '!Y-m-d H:i', $future, wp_timezone() )->getTimestamp();
foreach ( array( '' => 0, '2001-01-01 12:00' => 0, '2033-02-30 11:00' => 0, $future => $expected ) as $config => $value ) {
	if ( carmilla_offer_deadline( $ids, $config ) !== $value ) {
		throw new RuntimeException( 'Unexpected campaign deadline' );
	}
}
$end = $now + 900;
try {
	$product->set_date_on_sale_to( $end );
	$product->save();
	wc_delete_product_transients( $product->get_id() );
	if ( carmilla_offer_deadline( $ids ) !== $end || carmilla_offer_deadline( array( $ids[0], -999999 ) ) ) {
		throw new RuntimeException( 'Incorrect date from WooCommerce' );
	}
	$html = shell_exec( 'curl -fsS --cacert /tmp/qa.crt https://127.0.0.1/' );
	if ( false === strpos( (string) $html, $end . ' * 1000' ) ) {
		throw new RuntimeException( 'Expected scheduled timer' );
	}
} finally {
	$product->set_date_on_sale_to( null );
	$product->save();
	wc_delete_product_transients( $product->get_id() );
}
echo "Deadline checks passed\n";
