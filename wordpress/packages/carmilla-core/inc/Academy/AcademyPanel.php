<?php
namespace Carmilla\Core\Academy;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

final class AcademyPanel {
	private const SLUG = 'carmilla-academy';

	private static function allowed(): bool {
		return CourseCatalogService::is_enabled() && ( CourseCatalogService::can_manage_courses() || current_user_can( 'carmilla_edit_courses' ) );
	}

	public static function menu(): void {
		if ( self::allowed() ) {
			add_menu_page( 'مدیریت آموزش', 'آموزش', 'read', self::SLUG, [ self::class, 'render' ], 'dashicons-welcome-learn-more' );
		}
	}

	private static function editable( int $id ): bool {
		$post = get_post( $id );
		return $id > 0 && $post && 'cb_course' === $post->post_type && in_array( $post->post_status, [ 'publish', 'draft' ], true )
			&& ( CourseCatalogService::can_manage_courses() || (int) $post->post_author === get_current_user_id() );
	}

	private static function field( string $name, bool $multi = false ): string {
		$value = (string) filter_input( INPUT_POST, $name );
		if ( 'description' === $name ) {
			return wp_kses_post( $value );
		}
		return $multi ? sanitize_textarea_field( $value ) : sanitize_text_field( $value );
	}

	public static function save(): void {
		check_admin_referer( self::SLUG );
		if ( ! self::allowed() ) {
			wp_die( 'دسترسی ندارید.', '', [ 'response' => 403 ] );
		}
		$op = self::field( 'operation' );
		$id = absint( self::field( 'course' ) );
		$manager = CourseCatalogService::can_manage_courses();
		$title = self::field( 'course_title' );
		$result = false;
		if ( 'create' === $op && $manager && '' !== $title ) {
			$result = CourseCatalogService::create_course( [ 'title' => $title, 'status' => 'draft' ] );
			$id = (int) ( $result instanceof \WP_Error ? 0 : $result['id'] );
		} elseif ( in_array( $op, [ 'publish', 'draft', 'trash' ], true ) && $manager ) {
			$ids = isset( $_POST['courses'] ) && is_array( $_POST['courses'] ) ? array_map( 'absint', wp_unslash( $_POST['courses'] ) ) : [];
			if ( ! $ids || count( $ids ) > 25 || ( 'trash' === $op && ( ! EMPTY_TRASH_DAYS || ! ( current_user_can( 'manage_options' ) || current_user_can( 'carmilla_delete_courses' ) ) ) ) ) {
				wp_die( 'انتخاب معتبر نیست.', '', [ 'response' => 400 ] );
			}
			foreach ( $ids as $item ) {
				if ( ! self::editable( $item ) ) {
					wp_die( 'دوره معتبر نیست.', '', [ 'response' => 400 ] );
				}
			}
			foreach ( array_unique( $ids ) as $item ) {
				$result = 'trash' === $op ? wp_trash_post( $item ) : wp_update_post( [ 'ID' => $item, 'post_status' => $op ], true );
				if ( ! $result || is_wp_error( $result ) ) {
					break;
				}
			}
		} elseif ( self::editable( $id ) ) {
			if ( 'content' === $op && '' !== $title ) {
				$result = CourseCatalogService::update_course( $id, [ 'title' => $title, 'description' => wp_slash( self::field( 'description', true ) ) ] );
			} elseif ( 'lesson' === $op ) {
				$url = self::field( 'video' );
				$text = self::field( 'lesson_title' );
				if ( false === strpos( $text . $url, '|' ) && ( '' === $url || ( 'https' === wp_parse_url( $url, PHP_URL_SCHEME ) && wp_parse_url( $url, PHP_URL_HOST ) ) ) ) {
					$result = CourseCatalogService::add_lesson( $id, [ 'title' => $text, 'videoUrl' => $url, 'freePreview' => $manager && '1' === self::field( 'preview' ) ] );
				}
			} elseif ( 'quiz' === $op ) {
				$raw = self::field( 'questions', true );
				$pass = (int) self::field( 'threshold' );
				$questions = CourseQuizService::parse_quiz_lines( $raw, true );
				$ok = $questions && count( $questions ) === count( explode( "\n", $raw ) ) && $pass > 0 && $pass <= 100;
				foreach ( $questions as $q ) {
					$ok = $ok && count( $q['options'] ) >= 2 && 1 === count( array_filter( array_column( $q['options'], 'correct' ) ) )
						&& ! in_array( '', array_column( $q['options'], 'text' ), true );
				}
				if ( $ok ) {
					$result = CourseQuizService::upsert_course_quiz( $id, [ 'questions' => $raw, 'passScore' => $pass ] );
				}
			} elseif ( 'access' === $op && $manager ) {
				$request = new \WP_REST_Request( 'POST' );
				$request->set_url_params( [ 'id' => $id, 'student' => absint( self::field( 'student' ) ) ] );
				$request->set_body_params( [ 'action' => self::field( 'policy' ), 'until' => time() + DAY_IN_SECONDS * min( 365, absint( self::field( 'days' ) ) ) ] );
				$result = CourseEnrollmentRestController::set_access( $request );
			}
		}
		if ( ! $result || is_wp_error( $result ) ) {
			wp_die( 'ذخیره نشد. فیلدها و مجوز را بررسی کنید.', '', [ 'response' => 400 ] );
		}
		wp_safe_redirect( add_query_arg( [ 'page' => self::SLUG, 'course' => $id, 'saved' => 1 ], admin_url( 'admin.php' ) ), 303 );
		exit;
	}

	private static function form( int $id ): void {
		?>
		<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" class="card">
		<?php wp_nonce_field( self::SLUG ); ?>
		<input type="hidden" name="action" value="carmilla_academy_save">
		<input type="hidden" name="course" value="<?php echo (int) $id; ?>">
		<?php
	}

	public static function render(): void {
		if ( ! self::allowed() ) {
			wp_die( 'دسترسی ندارید.', '', [ 'response' => 403 ] );
		}
		$manager = CourseCatalogService::can_manage_courses();
		$id = absint( filter_input( INPUT_GET, 'course' ) );
		$page = max( 1, absint( filter_input( INPUT_GET, 'paged' ) ) );
		$args = [ 'post_type' => 'cb_course', 'post_status' => [ 'publish', 'draft' ], 'posts_per_page' => 25, 'paged' => $page, 'orderby' => 'ID', 'order' => 'DESC' ];
		if ( ! $manager ) {
			$args['author'] = get_current_user_id();
		}
		$query = new \WP_Query( $args );
		?>
		<div class="wrap" dir="rtl" id="academy-panel">
		<h1>مدیریت آموزش</h1>
		<?php if ( filter_input( INPUT_GET, 'saved' ) ) : ?>
		<p role="status">تغییرات ذخیره شد.</p>
		<?php endif; ?>
		<?php if ( $manager ) : self::form( 0 ); ?>
			<label>عنوان دوره جدید <input required name="course_title"></label>
			<button class="button button-primary" name="operation" value="create">ایجاد پیش‌نویس</button>
			</form>
		<?php endif; ?>
		<?php self::form( 0 ); ?>
		<h2>دوره‌ها</h2>
		<?php foreach ( $query->posts as $course ) : ?>
			<p>
			<?php if ( $manager ) : ?>
				<input type="checkbox" aria-label="<?php echo esc_attr( $course->post_title ); ?>" name="courses[]" value="<?php echo (int) $course->ID; ?>">
			<?php endif; ?>
			<a href="<?php echo esc_url( add_query_arg( [ 'page' => self::SLUG, 'course' => $course->ID ], admin_url( 'admin.php' ) ) ); ?>"><?php echo esc_html( $course->post_title ); ?></a>
			<?php echo 'draft' === $course->post_status ? 'پیش‌نویس' : 'منتشر شده'; ?>
			</p>
		<?php endforeach; ?>
		<?php if ( $manager ) : ?>
			<button class="button" name="operation" value="publish">انتشار انتخاب‌شده‌ها</button>
			<button class="button" name="operation" value="draft">بازگشت به پیش‌نویس</button>
			<button class="button" name="operation" value="trash">انتقال به زباله‌دان</button>
		<?php endif; ?>
		</form>
		<?php
		echo wp_kses_post( paginate_links( [ 'total' => $query->max_num_pages, 'current' => $page ] ) ?? '' );
		if ( self::editable( $id ) ) :
			$item = get_post( $id );
			self::form( $id );
			?>
			<h2>ویرایش دوره</h2>
			<label>عنوان دوره <input required name="course_title" value="<?php echo esc_attr( $item->post_title ); ?>"></label>
			<label>شرح <textarea class="widefat" name="description"><?php echo esc_textarea( $item->post_content ); ?></textarea></label>
			<button class="button" name="operation" value="content">ذخیره دوره</button>
			</form>
			<?php self::form( $id ); ?>
			<h2>درس‌ها</h2>
			<ol><?php foreach ( CourseCatalogService::parse_lessons( $id ) as $lesson ) : ?><li><?php echo esc_html( $lesson['title'] ); ?></li><?php endforeach; ?></ol>
			<label>عنوان درس <input required name="lesson_title"></label>
			<label>نشانی ویدئو <input type="url" name="video" dir="ltr"></label>
			<?php if ( $manager ) : ?><label><input type="checkbox" name="preview" value="1">پیش‌نمایش رایگان</label><?php endif; ?>
			<button class="button" name="operation" value="lesson">افزودن درس</button>
			</form>
			<?php self::form( $id ); ?>
			<h2>آزمون پایان دوره</h2>
			<label>هر سؤال در یک خط، مانند «پرسش | الف | ب*»
			<textarea class="widefat" required name="questions"><?php echo esc_textarea( get_post_meta( $id, 'cb_quiz', true ) ); ?></textarea></label>
			<label>حدنصاب <input type="number" required min="1" max="100" name="threshold" value="<?php echo (int) CourseQuizService::pass_score( $id ); ?>"></label>
			<button class="button" name="operation" value="quiz">ذخیره آزمون</button>
			</form>
			<?php if ( $manager ) : self::form( $id ); ?>
				<h2>ثبت‌نام دانشجو</h2>
				<label>شناسه دانشجو <input name="student" type="number" required min="1"></label>
				<label>سیاست <select name="policy"><option value="grant">اعطای دسترسی</option><option value="revoke">لغو</option><option value="reset">طبق ثبت‌نام و خرید</option></select></label>
				<label>مدت به روز <input type="number" required name="days" value="30" min="1" max="365"></label>
				<button class="button" name="operation" value="access">ذخیره دسترسی</button>
				</form>
			<?php endif; ?>
		<?php endif; ?>
		</div>
		<?php
	}
}

add_action( 'admin_menu', [ AcademyPanel::class, 'menu' ] );
add_action( 'admin_post_carmilla_academy_save', [ AcademyPanel::class, 'save' ] );

// WooCommerce normally redirects instructors without generic post editing rights.
add_filter( 'woocommerce_prevent_admin_access', static function ( $prevent ) {
	global $pagenow, $plugin_page;
	if ( 'admin.php' === $pagenow && 'carmilla-academy' === $plugin_page
		&& current_user_can( 'carmilla_edit_courses' ) && CourseCatalogService::is_enabled() ) {
		return false;
	}
	return $prevent;
} );
