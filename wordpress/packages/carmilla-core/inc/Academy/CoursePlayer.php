<?php
namespace Carmilla\Core\Academy;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

// The bridge ships a player for themes without a native course template.
add_filter( 'the_content', static function ( $content ) {
	if ( ! is_singular( 'cb_course' ) || ! in_the_loop() || ! is_main_query()
		|| get_the_ID() !== get_queried_object_id() || post_password_required()
		|| ! is_file( __DIR__ . '/course-learn.js' ) || ! CourseCatalogService::is_enabled()
		|| wp_script_is( 'carmilla-course-learn', 'enqueued' ) ) {
		return $content;
	}
	$id = get_the_ID();
	$user = get_current_user_id();
	$access = CourseCatalogService::is_course_accessible( $id, $user );
	$slug = (string) get_post_meta( $id, 'cb_product_slug', true );
	wp_enqueue_script( 'carmilla-course-learn', plugins_url( 'course-learn.js', __FILE__ ), [], (string) filemtime( __DIR__ . '/course-learn.js' ), true );
	wp_localize_script( 'carmilla-course-learn', 'CarmillaData', [
		'restUrl' => esc_url_raw( rest_url( 'carmilla/v1/' ) ),
		'nonce' => wp_create_nonce( 'wp_rest' ),
		'loggedIn' => is_user_logged_in(),
	] );
	// detail_dto filters the description again. Enqueue first so the nested call skips this player.
	$detail = CourseCatalogService::detail_dto( get_post(), $user );
	ob_start();
	?>
	<section class="carmilla-public-surface">
		<?php if ( ! $access && '' !== $slug ) : ?>
			<a href="<?php echo esc_url( home_url( '/product/' . rawurlencode( $slug ) ) ); ?>"><?php esc_html_e( 'خرید دوره', 'carmilla' ); ?></a>
		<?php elseif ( ! $access && (float) get_post_meta( $id, 'cb_price', true ) <= 0 && '' === get_user_meta( $user, "cb_course_policy_$id", true ) ) : ?>
			<?php if ( $user ) : ?>
				<button id="cl-enroll" type="button" data-course="<?php echo esc_attr( $id ); ?>"><?php esc_html_e( 'ثبت‌نام رایگان', 'carmilla' ); ?></button>
			<?php else : ?>
				<a href="<?php echo esc_url( wp_login_url( get_permalink() ) ); ?>"><?php esc_html_e( 'ورود برای ثبت‌نام', 'carmilla' ); ?></a>
			<?php endif; ?>
		<?php endif; ?>
		<h2><?php esc_html_e( 'درس‌ها', 'carmilla' ); ?></h2>
		<?php if ( $access || array_filter( array_column( $detail['sections'][0]['lessons'], 'freePreview' ) ) ) : ?>
			<video id="cl-video" aria-label="<?php esc_attr_e( 'ویدئوی درس', 'carmilla' ); ?>" controls playsinline style="width:100%"></video>
			<p><?php esc_html_e( 'پیشرفت', 'carmilla' ); ?> <span id="cl-percent"><?php echo (int) $detail['progressPercent']; ?></span>٪</p>
		<?php endif; ?>
		<div id="cl" dir="<?php echo is_rtl() ? 'rtl' : 'ltr'; ?>">
			<?php foreach ( $detail['sections'][0]['lessons'] as $lesson ) : ?>
				<button type="button" style="white-space:normal;overflow-wrap:anywhere;max-width:100%;min-height:44px" class="cl-lesson<?php echo $lesson['completed'] ? ' cl-done' : ''; ?>"
					data-lesson="<?php echo (int) $lesson['id']; ?>" data-track="<?php echo (int) $access; ?>"
					data-resume="<?php echo (int) $lesson['lastPositionSeconds']; ?>"
					data-captions="<?php echo esc_attr( \Carmilla\Core\Academy\LessonMedia::captions( $lesson ) ); ?>" data-url="<?php echo esc_url( $lesson['videoUrl'] ?? '' ); ?>"
					data-playable="<?php echo (int) ! empty( $lesson['videoUrl'] ); ?>" <?php disabled( empty( $lesson['videoUrl'] ) ); ?>>
					<?php echo esc_html( $lesson['title'] ); ?>
					<?php if ( $lesson['completed'] ) : ?>
						<span class="cl-complete"><?php esc_html_e( 'تکمیل شد', 'carmilla' ); ?></span>
					<?php endif; ?>
				</button>
			<?php endforeach; ?>
		</div>
	</section>
	<?php
	return $content . ob_get_clean();
}, 20 );
