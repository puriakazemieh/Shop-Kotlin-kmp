<?php
namespace Carmilla\Core\Psych;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

if ( ! class_exists( __NAMESPACE__ . '\QuestionnaireForm', false ) ) {
	final class QuestionnaireForm {
		public static function render( int $test ): void {
			$user = get_current_user_id();
			if ( ! $user || ! PsychTestService::is_enabled() || ! PsychTestService::is_owned( $test, $user ) ) {
				echo '<p>برای پاسخ‌گویی، وارد حساب دارای دسترسی شوید.</p>';
				return;
			}
			$attempt = null;
			foreach ( PsychTestService::my_tests( $user, $test ) as $candidate ) {
				if ( $test === $candidate['testId'] ) {
					$attempt = $candidate;
				}
			}
			$id = (int) ( $attempt['id'] ?? 0 );
			$detail = PsychTestService::attempt_questions( $id, $user );
			if ( is_wp_error( $detail ) ) {
				echo '<p>نسخهٔ آزمون در دسترس نیست.</p>';
				return;
			}
			if ( 'IN_PROGRESS' !== $detail['attemptStatus'] ) {
				echo '<p role="status">پاسخ نهایی ثبت شد.</p>';
				if ( 'COMPLETED' === $attempt['status'] && null !== $attempt['interpretation'] ) {
					echo '<p>' . esc_html( $attempt['interpretation'] ) . '</p>';
				}
				return;
			}
			$draft = (array) $detail['draftAnswers'];
			?>
			<form action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" method="post" data-carmilla-questionnaire>
				<input type="hidden" name="action" value="carmilla_questionnaire">
				<input type="hidden" name="attempt" value="<?php echo esc_attr( (string) $id ); ?>">
				<?php wp_nonce_field( 'carmilla_answer_' . $id ); ?>
				<?php if ( $draft ) : ?><p role="status">پاسخ‌های ذخیره‌شده بازیابی شدند.</p><?php endif; ?>
				<?php foreach ( $detail['questions'] as $q ) : ?>
					<fieldset>
						<legend><?php echo esc_html( $q['text'] ); ?></legend>
						<?php foreach ( $q['options'] as $i => $option ) : ?>
							<label style="display:block;padding:.6em">
								<input type="radio" name="answers[<?php echo esc_attr( (string) $q['index'] ); ?>]" value="<?php echo esc_attr( (string) $i ); ?>" <?php checked( $draft[ $q['index'] ] ?? -1, $i ); ?> required>
								<?php echo esc_html( $option['text'] ); ?>
							</label>
						<?php endforeach; ?>
					</fieldset>
				<?php endforeach; ?>
				<button type="submit" name="intent" value="save" formnovalidate>ذخیره و ادامه در فرصتی دیگر</button>
				<button type="submit" name="intent" value="submit">ثبت نهایی پاسخ‌ها</button>
			</form>
			<?php
		}

		public static function post(): void {
			nocache_headers();
			$id = isset( $_POST['attempt'] ) ? absint( $_POST['attempt'] ) : 0;
			check_admin_referer( 'carmilla_answer_' . $id );
			$intent = isset( $_POST['intent'] ) ? sanitize_key( wp_unslash( $_POST['intent'] ) ) : '';
			$values = isset( $_POST['answers'] ) ? map_deep( wp_unslash( $_POST['answers'] ), 'sanitize_text_field' ) : [];
			if ( ! is_array( $values ) || ! in_array( $intent, [ 'save', 'submit' ], true ) ) {
				wp_die( 'درخواست نامعتبر است.', '', [ 'response' => 400 ] );
			}
			$answers = [];
			foreach ( $values as $index => $value ) {
				if ( ! is_int( $index ) || ! is_string( $value ) || ! preg_match( '/^[0-9]{1,6}$/D', $value ) ) {
					wp_die( 'گزینه نامعتبر است.', '', [ 'response' => 422 ] );
				}
				$answers[ $index ] = (int) $value;
			}
			$result = 'save' === $intent
				? PsychTestService::save_draft( $id, get_current_user_id(), $answers )
				: PsychTestService::submit_attempt( $id, get_current_user_id(), $answers );
			if ( is_wp_error( $result ) ) {
				wp_die( esc_html( $result->get_error_message() ), '', [ 'response' => 409 ] );
			}
			wp_safe_redirect( wp_get_referer() ?: home_url( '/' ), 303 );
			exit;
		}
	}
	add_action( 'admin_post_carmilla_questionnaire', [ QuestionnaireForm::class, 'post' ] );
}
