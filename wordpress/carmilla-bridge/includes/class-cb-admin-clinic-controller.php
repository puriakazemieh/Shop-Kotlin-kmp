<?php
/**
 * Admin clinic — patient CRM (file, tags, notes, messages, homework, shared
 * journal), therapist match-question management, and organizational clinic
 * seats. Admin/shop-manager only.
 *
 *   GET/POST api/admin/therapists/appointments/{id}/notes
 *   GET  api/admin/therapists/{id}/patients ; GET api/admin/therapists/{id}/patients/{uid}
 *   PUT  api/admin/therapists/{id}/patients/{uid}/tags
 *   GET/POST api/admin/therapists/{id}/patients/{uid}/messages
 *   GET/POST api/admin/therapists/{id}/patients/{uid}/homework
 *   GET  api/admin/therapists/{id}/patients/{uid}/journal
 *   GET/POST api/admin/therapists/match-questions ; DELETE .../match-questions/{id}
 *   GET/POST api/admin/organizations/{id}/clinic-seats ; POST .../clinic-seats/assign
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class Carmilla_Bridge_Admin_Clinic_Controller {

	public function register_routes(): void {
		$ns    = CB_REST_NAMESPACE;
		$admin = array( 'CB_Plugin', 'require_health_admin' );

		register_rest_route( $ns, '/api/admin/therapists/appointments/(?P<aid>\d+)/notes', array(
			array( 'methods' => 'GET', 'callback' => '__return_empty_array', 'permission_callback' => '__return_false' ),
			array( 'methods' => 'POST', 'callback' => '__return_empty_array', 'permission_callback' => '__return_false' ),
		) );

		register_rest_route( $ns, '/api/admin/therapists/(?P<id>\d+)/patients', array( 'methods' => 'GET', 'callback' => array( $this, 'list_patients' ), 'permission_callback' => $admin ) );
		register_rest_route( $ns, '/api/admin/therapists/(?P<id>\d+)/patients/(?P<uid>\d+)', array( 'methods' => 'GET', 'callback' => array( $this, 'patient_file' ), 'permission_callback' => $admin ) );
		register_rest_route( $ns, '/api/admin/therapists/(?P<id>\d+)/patients/(?P<uid>\d+)/tags', array( 'methods' => 'PUT', 'callback' => array( $this, 'set_tags' ), 'permission_callback' => $admin ) );
		register_rest_route( $ns, '/api/admin/therapists/(?P<id>\d+)/patients/(?P<uid>\d+)/homework', array(
			array( 'methods' => 'GET', 'callback' => array( $this, 'list_homework' ), 'permission_callback' => array( $this, 'may_access_records' ) ),
			array( 'methods' => 'POST', 'callback' => array( $this, 'assign_homework' ), 'permission_callback' => array( $this, 'may_access_records' ) ),
		) );
		register_rest_route( $ns, '/api/admin/therapists/(?P<id>\d+)/patients/(?P<uid>\d+)/journal', array( 'methods' => 'GET', 'callback' => array( $this, 'shared_journal' ), 'permission_callback' => array( $this, 'may_access_records' ) ) );

		register_rest_route( $ns, '/api/admin/therapists/match-questions', array(
			array( 'methods' => 'GET', 'callback' => array( $this, 'list_match_questions' ), 'permission_callback' => $admin ),
			array( 'methods' => 'POST', 'callback' => array( $this, 'create_match_question' ), 'permission_callback' => $admin ),
		) );
		register_rest_route( $ns, '/api/admin/therapists/match-questions/(?P<qid>\d+)', array( 'methods' => 'DELETE', 'callback' => array( $this, 'delete_match_question' ), 'permission_callback' => $admin ) );

		register_rest_route( $ns, '/api/admin/organizations/(?P<id>\d+)/clinic-seats', array(
			array( 'methods' => 'GET', 'callback' => array( $this, 'list_clinic_seats' ), 'permission_callback' => $admin ),
			array( 'methods' => 'POST', 'callback' => array( $this, 'buy_clinic_seats' ), 'permission_callback' => $admin ),
		) );
		register_rest_route( $ns, '/api/admin/organizations/(?P<id>\d+)/clinic-seats/assign', array( 'methods' => 'POST', 'callback' => array( $this, 'assign_clinic_seat' ), 'permission_callback' => $admin ) );
	}

	// ---- patients -----------------------------------------------------------

	/** Appointment posts for a therapist. */
	private function therapist_appointments( int $tid ): array {
		return array();
	}

	private function tags( int $tid, int $uid ): array {
		return ( new \Carmilla\Core\Clinic\ClinicalList( $uid, "cb_patient_tags_$tid" ) )->rows() ?? [];
	}

	public function list_patients( WP_REST_Request $request ): WP_REST_Response {
		$tid   = (int) $request['id'];
		$byUser = array();
		foreach ( $this->therapist_appointments( $tid ) as $p ) {
			$uid = (int) get_post_meta( $p->ID, 'cb_user_id', true );
			if ( ! isset( $byUser[ $uid ] ) ) {
				$byUser[ $uid ] = array( 'count' => 0, 'last' => null );
			}
			$byUser[ $uid ]['count']++;
			$slot = (string) get_post_meta( $p->ID, 'cb_slot', true );
			if ( ! $byUser[ $uid ]['last'] || strtotime( $slot ) > strtotime( $byUser[ $uid ]['last'] ) ) {
				$byUser[ $uid ]['last'] = $slot;
			}
		}
		$out = array();
		foreach ( $byUser as $uid => $info ) {
			$u     = get_userdata( $uid );
			$out[] = array(
				'userId'            => $uid,
				'userName'          => $u ? $u->display_name : 'کاربر',
				'therapistId'       => $tid,
				'appointmentCount'  => $info['count'],
				'lastAppointmentAt' => $info['last'] ? carmilla_bridge_iso( $info['last'] ) : null,
				'tags'              => $this->tags( $tid, $uid ),
			);
		}
		return carmilla_bridge_response( array_values( $out ) );
	}

	public function patient_file( WP_REST_Request $request ): WP_REST_Response {
		$tid = (int) $request['id'];
		$uid = (int) $request['uid'];
		$u   = get_userdata( $uid );
		$appointments = array();
		foreach ( $this->therapist_appointments( $tid ) as $p ) {
			if ( (int) get_post_meta( $p->ID, 'cb_user_id', true ) !== $uid ) {
				continue;
			}
			$slot = (string) get_post_meta( $p->ID, 'cb_slot', true );
			$ts   = strtotime( $slot ) ?: time();
			$appointments[] = array(
				'id'        => (int) $p->ID,
				'status'    => get_post_meta( $p->ID, 'cb_status', true ) ?: 'PENDING',
				'dayLabel'  => gmdate( 'Y-m-d', $ts ),
				'timeLabel' => gmdate( 'H:i', $ts ),
				'notes'     => array(),
			);
		}
		return carmilla_bridge_response( array(
			'userId'       => $uid,
			'userName'     => $u ? $u->display_name : 'کاربر',
			'therapistId'  => $tid,
			'tags'         => $this->tags( $tid, $uid ),
			'appointments' => $appointments,
			'testResults'  => array(),
		) );
	}

	public function set_tags( WP_REST_Request $request ): WP_REST_Response {
		$tid  = (int) $request['id'];
		$uid  = (int) $request['uid'];
		$tags = array_map( 'sanitize_text_field', (array) ( $request->get_json_params()['tags'] ?? array() ) );
		$records = new \Carmilla\Core\Clinic\ClinicalList( $uid, "cb_patient_tags_$tid" );
		if ( ! $records->save( $tags ) ) {
			return carmilla_bridge_error( 'پرونده در دسترس نیست', 503, 'CLINIC_STORAGE_UNAVAILABLE', 'api/clinic' );
		}
		return carmilla_bridge_response( null, 200 );
	}

	// ---- homework / journal -------------------------------------------------

	public static function record_relationship( int $tid, int $uid ): bool {
		if ( $tid < 1 || $uid < 1 || 'cb_therapist' !== get_post_type( $tid )
			|| 'publish' !== get_post_status( $tid ) || ! \Carmilla_Kernel::is_feature_active( 'clinic.records' ) ) {
			return false;
		}
		return (bool) get_posts( array(
			'post_type' => 'cb_appointment', 'post_status' => 'publish', 'fields' => 'ids',
			'numberposts' => 1,
			'meta_query' => array(
				array( 'key' => 'cb_user_id', 'value' => $uid ),
				array( 'key' => 'cb_therapist_id', 'value' => $tid ),
				array( 'key' => 'cb_status', 'value' => 'CONFIRMED' ),
			),
		) );
	}

	public function may_access_records( WP_REST_Request $request ): bool {
		$params = $request->get_url_params();
		$tid    = (int) $params['id'];
		$uid    = (int) $params['uid'];
		$staff  = get_post_meta( $tid, '_carmilla_therapist_ids', true );
		return get_current_user_id() !== $uid && current_user_can( 'carmilla_edit_appointments' )
			&& is_array( $staff ) && in_array( get_current_user_id(), $staff, true )
			&& self::record_relationship( $tid, $uid );
	}

	public function list_homework( WP_REST_Request $request ): WP_REST_Response {
		$tid = (int) $request->get_url_params()['id'];
		$uid = (int) $request->get_url_params()['uid'];
		$records = new \Carmilla\Core\Clinic\ClinicalList( $uid, 'cb_homework' );
		if ( null === $records->rows() ) {
			return carmilla_bridge_error( 'پرونده در دسترس نیست', 503, 'CLINIC_STORAGE_UNAVAILABLE', 'api/clinic' );
		}
		$out = array_values( array_filter( $records->rows(), function ( $h ) use ( $tid ) {
			return (int) ( $h['therapistId'] ?? 0 ) === $tid;
		} ) );
		return carmilla_bridge_response( $out );
	}

	public function assign_homework( WP_REST_Request $request ): WP_REST_Response {
		$tid  = (int) $request->get_url_params()['id'];
		$uid  = (int) $request->get_url_params()['uid'];
		$b    = $request->get_json_params();
		$records = new \Carmilla\Core\Clinic\ClinicalList( $uid, 'cb_homework' );
		if ( null === $records->rows() ) {
			return carmilla_bridge_error( 'پرونده در دسترس نیست', 503, 'CLINIC_STORAGE_UNAVAILABLE', 'api/clinic' );
		}
		$list = array_values( array_filter( $records->rows(), 'is_array' ) );
		$hw   = array(
			'id'            => 1 + max( array_merge( array( 0 ), array_map( 'intval', array_column( $list, 'id' ) ) ) ),
			'therapistId'   => $tid,
			'therapistName' => get_the_title( $tid ),
			'title'         => sanitize_text_field( (string) ( $b['title'] ?? '' ) ),
			'description'   => isset( $b['description'] ) ? sanitize_textarea_field( (string) $b['description'] ) : null,
			'status'        => 'PENDING',
			'dueDate'       => isset( $b['dueDate'] ) ? sanitize_text_field( (string) $b['dueDate'] ) : null,
			'completedAt'   => null,
			'createdAt'     => gmdate( 'c' ),
		);
		$list[] = $hw;
		if ( ! $records->save( $list ) ) {
			return carmilla_bridge_error( 'پرونده در دسترس نیست', 503, 'CLINIC_STORAGE_UNAVAILABLE', 'api/clinic' );
		}
		return carmilla_bridge_response( $hw, 201 );
	}

	public function shared_journal( WP_REST_Request $request ): WP_REST_Response {
		$tid = (int) $request->get_url_params()['id'];
		$uid = (int) $request->get_url_params()['uid'];
		$records = new \Carmilla\Core\Clinic\ClinicalList( $uid, 'cb_journal' );
		if ( null === $records->rows() ) {
			return carmilla_bridge_error( 'پرونده در دسترس نیست', 503, 'CLINIC_STORAGE_UNAVAILABLE', 'api/clinic' );
		}
		$out = array_values( array_filter( $records->rows(), function ( $j ) use ( $tid ) {
			return true === ( $j['shareConsent'] ?? false ) && (int) ( $j['sharedWithTherapistId'] ?? 0 ) === $tid;
		} ) );
		return carmilla_bridge_response( $out );
	}

	// ---- match questions (option cb_match_questions) -----------------------

	public function list_match_questions(): WP_REST_Response {
		return carmilla_bridge_response( carmilla_bridge_match_questions() );
	}

	public function create_match_question( WP_REST_Request $request ): WP_REST_Response {
		$b    = $request->get_json_params();
		$list = carmilla_bridge_match_questions();
		$id   = (int) get_option( 'cb_match_seq', count( $list ) ) + 1;
		update_option( 'cb_match_seq', $id, false );
		$q = array(
			'id'           => $id,
			'questionText' => sanitize_text_field( (string) ( $b['questionText'] ?? '' ) ),
			'tag'          => sanitize_text_field( (string) ( $b['tag'] ?? '' ) ),
		);
		$list[] = $q;
		update_option( 'cb_match_questions', $list, false );
		return carmilla_bridge_response( $q, 201 );
	}

	public function delete_match_question( WP_REST_Request $request ): WP_REST_Response {
		$qid  = (int) $request['qid'];
		$list = array_values( array_filter( carmilla_bridge_match_questions(), function ( $q ) use ( $qid ) {
			return (int) $q['id'] !== $qid;
		} ) );
		update_option( 'cb_match_questions', $list, false );
		return carmilla_bridge_response( null, 204 );
	}

	// ---- clinic seats (option cb_clinic_seats) -----------------------------

	private function clinic_seats(): array {
		$v = get_option( 'cb_clinic_seats', array() );
		return is_array( $v ) ? $v : array();
	}

	public function list_clinic_seats( WP_REST_Request $request ): WP_REST_Response {
		$org = (int) $request['id'];
		return carmilla_bridge_response( array_values( array_filter( $this->clinic_seats(), function ( $s ) use ( $org ) {
			return (int) $s['organizationId'] === $org;
		} ) ) );
	}

	public function buy_clinic_seats( WP_REST_Request $request ): WP_REST_Response {
		$org   = (int) $request['id'];
		$b     = $request->get_json_params();
		$count = max( 1, (int) ( $b['count'] ?? 1 ) );
		$tid   = (int) ( $b['therapistId'] ?? 0 );
		$sess  = max( 1, (int) ( $b['sessionCount'] ?? 1 ) );
		$seats = $this->clinic_seats();
		$made  = array();
		for ( $i = 0; $i < $count; $i++ ) {
			$id = (int) get_option( 'cb_clinic_seat_seq', 0 ) + 1;
			update_option( 'cb_clinic_seat_seq', $id, false );
			$seat = array( 'id' => $id, 'organizationId' => $org, 'therapistId' => $tid, 'sessionCount' => $sess, 'assignedUserId' => null, 'assignedEmail' => null, 'assignedAt' => null );
			$seats[] = $seat;
			$made[]  = $seat;
		}
		update_option( 'cb_clinic_seats', $seats, false );
		return carmilla_bridge_response( $made, 201 );
	}

	public function assign_clinic_seat( WP_REST_Request $request ): WP_REST_Response {
		$org   = (int) $request['id'];
		$b     = $request->get_json_params();
		$tid   = (int) ( $b['therapistId'] ?? 0 );
		$email = sanitize_email( (string) ( $b['email'] ?? '' ) );
		$seats = $this->clinic_seats();
		foreach ( $seats as &$s ) {
			if ( (int) $s['organizationId'] === $org && (int) $s['therapistId'] === $tid && empty( $s['assignedEmail'] ) ) {
				$s['assignedEmail'] = $email;
				$s['assignedAt']    = gmdate( 'c' );
				$user               = get_user_by( 'email', $email );
				if ( $user ) {
					$s['assignedUserId'] = (int) $user->ID;

				}
				update_option( 'cb_clinic_seats', $seats, false );
				return carmilla_bridge_response( $s );
			}
		}
		return carmilla_bridge_error( 'صندلی خالی موجود نیست', 409, 'NO_FREE_SEAT', 'api/admin/organizations' );
	}
}

if ( ! class_exists( 'CB_Admin_Clinic_Controller', false ) ) { class_alias( 'Carmilla_Bridge_Admin_Clinic_Controller', 'CB_Admin_Clinic_Controller' ); }
