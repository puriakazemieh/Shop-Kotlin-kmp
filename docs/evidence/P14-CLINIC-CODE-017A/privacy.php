<?php
if ( PHP_SAPI !== 'cli' || getenv( 'CARMILLA_009B_DISPOSABLE' ) !== 'yes' ) {
	exit( 1 );
}
require '/var/www/html/wp-load.php';
$export = apply_filters( 'wp_privacy_personal_data_exporters', [] )['carmilla-core-data']['callback'];
$erase = apply_filters( 'wp_privacy_personal_data_erasers', [] )['carmilla-core-eraser']['callback'];
foreach ( [ 'first', 'second' ] as $tag ) {
	$email = wp_generate_uuid4() . '@example.invalid';
	$id = wp_create_user( wp_generate_uuid4(), wp_generate_password(), $email );
	if ( ! is_int( $id ) ) {
		exit( 1 );
	}
	$ids[ $tag ] = $id;
	$emails[ $tag ] = $email;
	foreach ( [ 'cb_moods' => 'note', 'cb_homework' => 'description', 'cb_journal' => 'content' ] as $key => $field ) {
		update_user_meta( $id, $key, [ null, [ $field => "$tag-$key", 'private_unknown' => 'exclude-me' ] ] );
	}
}
$read = static fn( $tag ) => wp_json_encode( $export( $emails[ $tag ] )['data'] );
$before = $read( 'first' );
if ( 3 !== substr_count( $before, 'first-cb_' ) || str_contains( $before, 'second-cb_' ) || str_contains( $before, 'exclude-me' ) ) {
	throw new RuntimeException( "export failed\n" );
}
$result = $erase( $emails['first'] );
$again = $erase( $emails['first'] );
if ( ! $result['items_removed'] || $again['items_removed'] || str_contains( $read( 'first' ), 'first-cb_' ) || 3 !== substr_count( $read( 'second' ), 'second-cb_' ) ) {
	throw new RuntimeException( "erase failed\n" );
}
echo "privacy OK\n";
