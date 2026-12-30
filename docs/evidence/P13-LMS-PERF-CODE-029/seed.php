<?php
if ( PHP_SAPI !== 'cli' || 'yes' !== getenv( 'CARMILLA_009B_DISPOSABLE' ) ) {
	exit( 1 );
}
require '/var/www/html/wp-load.php';
$id = wp_insert_post( [ 'post_type' => 'cb_course', 'post_status' => 'publish', 'post_title' => 'Questions' ] );
if ( ! $id ) {
	exit( 2 );
}
update_post_meta( $id, 'cb_lessons', "A||free\nB||free" );
$wpdb->query( 'START TRANSACTION' );
for ( $start = 0; $start < 30000; $start += 500 ) {
	$batch = [];
	for ( $i = $start; $i < $start + 500; ++$i ) {
		$date = gmdate( 'Y-m-d H:i:s', 1700000000 + intdiv( $i, 300 ) );
		$batch[] = "($id,'cb_lesson_q','$date','$date','1','Q$i','','')";
	}
	if ( 500 !== $wpdb->query( "INSERT INTO {$wpdb->comments} (comment_post_ID,comment_type,comment_date_gmt,comment_date,comment_approved,comment_content,comment_author,comment_author_email) VALUES " . implode( ',', $batch ) ) ) {
		exit( 3 );
	}
}
if ( 30000 !== $wpdb->query( "INSERT INTO {$wpdb->commentmeta} (comment_id, meta_key, meta_value) SELECT comment_ID,'lesson_index',MOD(SUBSTRING(comment_content,2),2) FROM {$wpdb->comments} WHERE comment_post_ID=$id" ) ) {
	exit( 4 );
}
$wpdb->query( 'COMMIT' );
update_option( 'qa29_course', $id );
echo "30000 comments\n";
