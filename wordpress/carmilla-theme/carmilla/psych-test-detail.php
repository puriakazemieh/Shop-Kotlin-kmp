<?php
/**
 * Carmilla Theme override for shared psych test form (`carmilla/psych-test-detail.php`).
 * Option scores are never exposed to the client.
 *
 * @package Carmilla
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

$t         = isset( $carmilla_psych_test_data ) && is_array( $carmilla_psych_test_data ) ? $carmilla_psych_test_data : array();
$questions = isset( $t['questions'] ) && is_array( $t['questions'] ) ? $t['questions'] : array();
?>
<section class="card carmilla-theme-psych-test" data-carmilla-surface="psych-test-form" data-test-id="<?php echo esc_attr( (string) ( $t['id'] ?? 0 ) ); ?>">
	<h2 class="t-headline"><?php echo esc_html( (string) ( $t['title'] ?? '' ) ); ?></h2>
	<?php \Carmilla\Core\Psych\QuestionnaireForm::render( (int) $t['id'] ); ?>
</section>
