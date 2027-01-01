"""Verify that legacy synthetic comment rows do not affect session status."""
from pathlib import Path
import sys

out = Path(sys.argv[1])
s = Path("docs/evidence/P14-CLINIC-SEC-011A/messages.php").read_text()
s = s.replace("http://127.0.0.1:8190/", "https://127.0.0.1/").replace(
    "CURLOPT_HTTPHEADER =>", 'CURLOPT_CAINFO => "/tmp/qa020tls/server.crt", CURLOPT_HTTPHEADER =>',
)
s = s.replace("	$r = json_decode( curl_exec( $c ), true );", """	$legacy_queries = null;
	curl_setopt( $c, CURLOPT_HEADERFUNCTION, static function ( $curl, $header ) use ( &$legacy_queries ) {
		if ( 0 === stripos( $header, 'X-Carmilla-Fixture-Commentmeta-Reads:' ) ) {
			$legacy_queries = (int) trim( explode( ':', $header, 2 )[1] );
		}
		return strlen( $header );
	} );
	$r = json_decode( curl_exec( $c ), true );
	if ( strpos( $suffix, '/messaging-status' ) !== false ) {
		check_role148( 0 === $legacy_queries, 'status queried legacy commentmeta' );
	}
	if ( 200 === $expected && strpos( $suffix, '/messaging-status' ) !== false ) {
		echo wp_json_encode( [ 'commentmeta_queries' => $legacy_queries, 'milliseconds' => round( curl_getinfo( $c, CURLINFO_TOTAL_TIME ) * 1000, 3 ) ] ) . PHP_EOL;
	}""")
needle = "	check_role148( http148( $owner, $status, 200 )['active'], 'status' );"
assert s.count(needle) == 1
s = s.replace(needle, """	update_post_meta( $id, 'cb_status', 'PENDING' );
	http148( $owner, $status, 404 );
	update_post_meta( $id, 'cb_status', 'CONFIRMED' );
	$previous = 0;
	foreach ( [ 30, 3000, 30000 ] as $total ) {
		$added = $total - $previous;
		$created = $wpdb->query( $wpdb->prepare(
			"INSERT INTO %i (comment_post_ID, user_id, comment_content, comment_type, comment_approved)
			 SELECT %d, IF(MOD(seq, 2) = 0, %d, %d), 'Synthetic legacy message', 'cb_msg', IF(MOD(seq, 3) = 0, '0', '1')
			 FROM seq_1_to_$added", $wpdb->comments, $t, $owner, $other
		) );
		check_role148( $created === $added, 'legacy comment seed' );
		$meta = $wpdb->query( $wpdb->prepare(
			"INSERT INTO %i (comment_id, meta_key, meta_value)
			 SELECT c.comment_ID, 'cb_user_id', c.user_id FROM %i c WHERE c.comment_post_ID = %d
			 AND NOT EXISTS (SELECT 1 FROM $wpdb->commentmeta m WHERE m.comment_id = c.comment_ID)",
			$wpdb->commentmeta, $wpdb->comments, $t
		) );
		check_role148( $meta === $added, 'legacy comment metadata seed' );
		echo "$total legacy rows" . PHP_EOL;
		for ( $sample = 0; $sample < 3; ++$sample ) {
			$state = http148( $owner, $status, 200 );
			check_role148( true === $state['active'] && 0 === $state['freeMessagesRemaining'], 'status depends on legacy rows' );
		}
		http148( $other, $status, 404 );
		$previous = $total;
	}""")
s = s.replace("	check_role148( ! get_comments( [ 'post_id' => $t, 'type' => 'cb_msg' ] ), 'comment leakage' );",
              "	check_role148( 30000 === (int) $wpdb->get_var( $wpdb->prepare( 'SELECT COUNT(*) FROM %i WHERE comment_post_ID = %d', $wpdb->comments, $t ) ), 'legacy rows not preserved' );")
needle = "} finally {"
assert s.count(needle) == 1
s = s.replace(needle, """} finally {
	$wpdb->query( $wpdb->prepare( 'DELETE m FROM %i m JOIN %i c ON c.comment_ID=m.comment_id WHERE c.comment_post_ID=%d', $wpdb->commentmeta, $wpdb->comments, $t ) );
	$wpdb->delete( $wpdb->comments, [ 'comment_post_ID' => $t ], [ '%d' ] );""", 1)
(out / "qa034c.php").write_text(s)
