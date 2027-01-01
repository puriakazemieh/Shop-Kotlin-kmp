<?php
if ( PHP_SAPI !== 'cli' || getenv( 'CARMILLA_009B_DISPOSABLE' ) !== 'yes' ) {
	exit( 1 );
}
require __DIR__ . '/records.php';
$export = apply_filters( 'wp_privacy_personal_data_exporters', [] )['carmilla-core-data']['callback'];
$erase = apply_filters( 'wp_privacy_personal_data_erasers', [] )['carmilla-core-eraser']['callback'];
$email = get_userdata( $owner )->user_email;
$entries = static function ( $email ) use ( $export ) {
	return array_values( array_filter( $export( $email )['data'], static function ( $entry ) {
		return in_array( $entry['group_id'], [ 'carmilla-cb_journal', 'carmilla-cb_homework', 'carmilla-cb_moods' ], true );
	} ) );
};
$rows = $entries( $email );
check_role148( 4 === count( $rows ), 'missing data' );
$values = array_column( array_merge( ...array_column( $rows, 'data' ) ), 'value' );
foreach ( [ 'private', 'shared', 'synthetic', 'COMPLETED', '4' ] as $value ) {
	check_role148( in_array( $value, $values, true ), 'missing field' );
}
check_role148( [] === $entries( get_userdata( $staff )->user_email ), 'staff export' );
$removed = $erase( $email );
check_role148( $removed['items_removed'] && [] === $entries( $email ), 'erasure' );
foreach ( [ 'cb_journal', 'cb_homework', 'cb_moods' ] as $key ) {
	check_role148( ! metadata_exists( 'user', $owner, $key ), 'retained' );
}
echo "integration OK\n";
