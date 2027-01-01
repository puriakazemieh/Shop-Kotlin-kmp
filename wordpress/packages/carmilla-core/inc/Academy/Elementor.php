<?php
namespace Carmilla\Core\Adapter;

use Carmilla\Core\Academy\CourseCatalogService;
use Carmilla\Core\Academy\LessonMedia;

defined( 'ABSPATH' ) || exit;

abstract class AcademyWidget extends SiteWidget {
    public static function enabled(): bool {
        return parent::enabled() && class_exists( CourseCatalogService::class )
            && CourseCatalogService::is_enabled() && \Carmilla_Kernel::is_feature_active( 'academy.courses' );
    }

    protected function fields(): void {
        $this->add_control( 'course_id', [
            'type' => \Elementor\Controls_Manager::NUMBER, 'label' => 'شناسه دوره', 'min' => 1,
        ] );
    }

    protected function visible( int $id ): bool {
        return $id > 0 && 'cb_course' === get_post_type( $id )
            && 'publish' === get_post_status( $id ) && ! post_password_required( $id );
    }
}

final class CourseListWidget extends AcademyWidget {
    const SLUG = 'course_list';
    const TITLE = 'فهرست دوره‌ها';

    protected function fields(): void {}

    protected function output( array $settings, string $label ): void {
        echo '<ul aria-label="' . esc_attr( $label ?: self::TITLE ) . '">';
        foreach ( CourseCatalogService::list_courses( 0, [ 'size' => 12 ] ) as $course ) {
            if ( $this->visible( $course['id'] ) ) {
                printf( '<li><a href="%s">%s</a></li>', esc_url( get_permalink( $course['id'] ) ), esc_html( $course['title'] ) );
            }
        }
        echo '</ul>';
    }
}

final class CourseDetailWidget extends AcademyWidget {
    const SLUG = 'course_detail';
    const TITLE = 'جزئیات دوره';

    protected function output( array $settings, string $label ): void {
        $id = absint( $settings['course_id'] ?? 0 );
        if ( $this->visible( $id ) ) {
            $course = CourseCatalogService::summary_dto( get_post( $id ), 0 );
            printf( '<h3>%s</h3><p>%s</p>', esc_html( $label ?: $course['title'] ),
                esc_html( sprintf( '%s · %d درس', $course['instructor'] ?: $course['format'], $course['lessonCount'] ) ) );
        }
    }
}

final class CourseLessonsWidget extends AcademyWidget {
    const SLUG = 'course_lessons';
    const TITLE = 'درس‌های دوره';

    protected function output( array $settings, string $label ): void {
        $id = absint( $settings['course_id'] ?? 0 );
        if ( ! $this->visible( $id ) ) {
            return;
        }
        $viewer = get_current_user_id();
        $allowed = CourseCatalogService::is_course_accessible( $id, $viewer );
        echo '<ol aria-label="' . esc_attr( $label ?: self::TITLE ) . '">';
        foreach ( CourseCatalogService::parse_lessons( $id ) as $index => $lesson ) {
            $url = $lesson['free'] ? esc_url_raw( $lesson['url'], [ 'https', 'http' ] ) : '';
            if ( $allowed && ! $lesson['free'] ) {
                $url = LessonMedia::link( $viewer, CourseCatalogService::lesson_id( $id, $index ), 0, $lesson['url'] );
            }
            if ( $url ) {
                printf( '<li><a rel="noreferrer" href="%s">%s</a></li>', esc_url( $url, [ 'https', 'http' ] ), esc_html( $lesson['title'] ) );
            } else {
                printf( '<li>%s</li>', esc_html( $lesson['title'] ) );
            }
        }
        echo '</ol>';
    }
}
