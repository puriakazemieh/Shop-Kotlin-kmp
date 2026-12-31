<?php
/**
 * Single questionnaire with server-side draft and submission.
 *
 * @package Carmilla
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}
get_header();
while ( have_posts() ) :
	the_post();
	$id           = get_the_ID();
	$questions    = carmilla_psychtest_questions( $id );
	$accessible   = carmilla_psychtest_accessible( $id );
	$product_slug = get_post_meta( $id, 'cb_product_slug', true );
	?>
	<div style="animation:fadeUp .35s both;padding-top:18px;max-width:720px;margin:0 auto;">
		<div style="display:flex;align-items:center;gap:8px;margin-bottom:18px;font-size:12px;color:var(--ink-soft);">
			<a href="<?php echo esc_url( home_url( '/' ) ); ?>" style="color:var(--ink-soft);">خانه</a><span>/</span>
			<a href="<?php echo esc_url( get_post_type_archive_link( 'cb_psychtest' ) ); ?>" style="color:var(--ink-soft);">تست‌های روان‌شناسی</a>
		</div>

		<h1 style="font-size:clamp(21px,3.5vw,30px);font-weight:800;margin:0 0 10px;letter-spacing:-.5px;"><?php the_title(); ?></h1>
		<?php if ( $questions ) : ?>
			<div style="display:inline-flex;align-items:center;gap:6px;font-size:12.5px;color:var(--ink-soft);background:var(--surface-2);padding:5px 12px;border-radius:9px;margin-bottom:16px;"><svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8"><path d="M9 11l3 3 8-8 M20 12v6a2 2 0 01-2 2H6a2 2 0 01-2-2V6a2 2 0 012-2h9"/></svg><?php echo esc_html( carmilla_to_persian_digits( count( $questions ) ) ); ?> سؤال</div>
		<?php endif; ?>

		<div style="font-size:13.5px;color:var(--ink-soft);line-height:1.9;margin-bottom:22px;">
			<?php
			the_content();
			wp_link_pages(
				array(
					'before'      => '<nav class="page-links" aria-label="' . esc_attr__( 'برگه‌ها', 'carmilla' ) . '"><span class="page-links-title">' . esc_html__( 'برگه‌ها:', 'carmilla' ) . '</span>',
					'after'       => '</nav>',
					'link_before' => '<span class="page-number">',
					'link_after'  => '</span>',
				)
			);
			?>
		</div>

		<?php if ( ! $accessible ) : ?>
			<div style="background:var(--surface);border:1px solid var(--line);border-radius:18px;padding:18px;">
				<p style="font-size:13.5px;color:var(--ink-soft);line-height:1.9;margin:0 0 14px;">برای انجام این تست، ابتدا آن را خریداری کنید.</p>
				<?php if ( $product_slug ) : ?><a href="<?php echo esc_url( home_url( '/product/' . $product_slug ) ); ?>" style="display:inline-block;background:var(--accent);color:#fff;font-weight:700;font-size:14px;padding:13px 24px;border-radius:13px;">خرید تست</a><?php endif; ?>
			</div>
		<?php elseif ( $questions ) : ?>
			<?php \Carmilla\Core\Psych\QuestionnaireForm::render( $id ); ?>
		<?php else : ?>
			<p style="font-size:13.5px;color:var(--ink-soft);">سؤالی برای این تست ثبت نشده است.</p>
		<?php endif; ?>
	</div>
	<?php
endwhile;
get_footer();
