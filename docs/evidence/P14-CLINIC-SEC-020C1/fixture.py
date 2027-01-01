from pathlib import Path
s = Path("docs/evidence/P14-CLINIC-DATA-012/notes.php").read_text()
s = s.replace("http://127.0.0.1:8190/", "https://127.0.0.1/").replace("CURLOPT_HTTPHEADER =>", 'CURLOPT_CAINFO => "/tmp/qa020tls/server.crt", CURLOPT_HTTPHEADER =>')
s = s.replace("$id = post148( 'cb_appointment' );", "$id = 0;")
s = s[:s.index("	update_post_meta( $id, 'cb_therapist_id'")] + """
	update_post_meta( $t, 'cb_slots', '2036-01-01T09:00' );
	$public = wp_generate_uuid4();
	$input = [ 'slotId' => $t * 100000, 'notes' => $public ];
	$result = http148( $owner, 'clinic/appointments', 201, $input );
	$id = $result['id'];
	$raw = get_post_meta( $id, 'cb_notes', true );
	check_role148( is_string( $raw ) && str_starts_with( $raw, 'v1.' ) && ! str_contains( $raw, $public ), 'plaintext booking' );
	check_role148( $result['notes'] === $public, 'booking response' );
	try {
		touch( '/tmp/qa020-missing' );
		check_role148( null === http148( $owner, 'clinic/my-appointments', 200 )[0]['notes'], 'missing key' );
		http148( $owner, 'clinic/appointments', 503, $input );
	} finally {
		unlink( '/tmp/qa020-missing' );
	}
	$private = wp_generate_uuid4();
	update_post_meta( $id, 'cb_notes_list', [ [ 'note' => $private ] ] );
""" + s[s.index("	wp_set_current_user( 1 );"):]
s = s.replace("	wp_delete_post( $id, true );", """	$wpdb->delete( $wpdb->prefix . 'cb_bookings', [ 'therapist_id' => $t ] );
	if ( $id ) { wp_delete_post( $id, true ); }""")
print(s)
