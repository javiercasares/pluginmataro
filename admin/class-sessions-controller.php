<?php
/**
 * Sessions controller and list table.
 *
 * @package Fishing_Log
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

if ( ! class_exists( 'WP_List_Table' ) ) {
	require_once ABSPATH . 'wp-admin/includes/class-wp-list-table.php';
}

/**
 * Class Fishing_Log_Sessions_List_Table
 *
 * Displays the sessions list. Scoped to the current user unless the viewer
 * has manage_options.
 */
class Fishing_Log_Sessions_List_Table extends WP_List_Table {

	/**
	 * Constructor.
	 */
	public function __construct() {
		parent::__construct(
			array(
				'singular' => 'session',
				'plural'   => 'sessions',
				'ajax'     => false,
			)
		);
	}

	/**
	 * Define table columns.
	 *
	 * @return array<string, string>
	 */
	public function get_columns() {
		$columns = array(
			'session_date'  => __( 'Date', 'pluginmataro' ),
			'location'      => __( 'Location', 'pluginmataro' ),
			'fishing_type'  => __( 'Fishing Type', 'pluginmataro' ),
			'total_catches' => __( 'Catches', 'pluginmataro' ),
		);

		if ( current_user_can( 'manage_options' ) ) {
			$columns['owner'] = __( 'Owner', 'pluginmataro' );
		}

		return $columns;
	}

	/**
	 * Return the primary column name.
	 *
	 * @return string
	 */
	protected function get_primary_column_name() {
		return 'session_date';
	}

	/**
	 * Prepare items for display, applying active filters.
	 *
	 * @return void
	 */
	public function prepare_items() {
		global $wpdb;

		$per_page     = 20;
		$current_page = $this->get_pagenum();
		$offset       = ( $current_page - 1 ) * $per_page;

		$sessions_table  = $wpdb->prefix . 'fl_sessions';
		$locations_table = $wpdb->prefix . 'fl_locations';
		$types_table     = $wpdb->prefix . 'fl_fishing_types';
		$catches_table   = $wpdb->prefix . 'fl_session_catches';

		// Build WHERE clause.
		$where_parts  = array();
		$where_values = array();

		if ( ! current_user_can( 'manage_options' ) ) {
			$where_parts[]  = 's.user_id = %d';
			$where_values[] = get_current_user_id();
		}

		// phpcs:ignore WordPress.Security.NonceVerification.Recommended
		$filter_date_from = isset( $_GET['date_from'] ) ? sanitize_text_field( wp_unslash( $_GET['date_from'] ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification.Recommended
		// phpcs:ignore WordPress.Security.NonceVerification.Recommended
		$filter_date_to = isset( $_GET['date_to'] ) ? sanitize_text_field( wp_unslash( $_GET['date_to'] ) ) : '';
		// phpcs:ignore WordPress.Security.NonceVerification.Recommended
		$filter_location_id = isset( $_GET['location_id'] ) ? absint( $_GET['location_id'] ) : 0;
		// phpcs:ignore WordPress.Security.NonceVerification.Recommended
		$filter_fishing_type = isset( $_GET['fishing_type_id'] ) ? absint( $_GET['fishing_type_id'] ) : 0;
		// phpcs:ignore WordPress.Security.NonceVerification.Recommended
		$filter_species_id = isset( $_GET['species_id'] ) ? absint( $_GET['species_id'] ) : 0;

		if ( $filter_date_from && preg_match( '/^\d{4}-\d{2}-\d{2}$/', $filter_date_from ) ) {
			$where_parts[]  = 's.session_date >= %s';
			$where_values[] = $filter_date_from;
		}

		if ( $filter_date_to && preg_match( '/^\d{4}-\d{2}-\d{2}$/', $filter_date_to ) ) {
			$where_parts[]  = 's.session_date <= %s';
			$where_values[] = $filter_date_to;
		}

		if ( $filter_location_id ) {
			$where_parts[]  = 's.location_id = %d';
			$where_values[] = $filter_location_id;
		}

		if ( $filter_fishing_type ) {
			$where_parts[]  = 's.fishing_type_id = %d';
			$where_values[] = $filter_fishing_type;
		}

		if ( $filter_species_id ) {
			$where_parts[]  = 'EXISTS (SELECT 1 FROM %i sc WHERE sc.session_id = s.id AND sc.species_id = %d)';
			$where_values[] = $catches_table;
			$where_values[] = $filter_species_id;
		}

		$where_sql = $where_parts ? 'WHERE ' . implode( ' AND ', $where_parts ) : '';

		// Count query.
		$count_sql = "SELECT COUNT(*) FROM %i s {$where_sql}";
		// phpcs:ignore WordPress.DB.PreparedSQL.NotPrepared
		$total_items = (int) $wpdb->get_var( $wpdb->prepare( $count_sql, array_merge( array( $sessions_table ), $where_values ) ) );

		// Items query.
		$items_sql = "SELECT s.*, l.name AS location_name, ft.name AS fishing_type_name,
			( SELECT COUNT(*) FROM %i c WHERE c.session_id = s.id ) AS total_catches
			FROM %i s
			LEFT JOIN %i l ON s.location_id = l.id
			LEFT JOIN %i ft ON s.fishing_type_id = ft.id
			{$where_sql}
			ORDER BY s.session_date DESC, s.id DESC
			LIMIT %d OFFSET %d";

		$items_values = array_merge(
			array( $catches_table, $sessions_table, $locations_table, $types_table ),
			$where_values,
			array( $per_page, $offset )
		);

		// phpcs:ignore WordPress.DB.PreparedSQL.NotPrepared
		$this->items = $wpdb->get_results( $wpdb->prepare( $items_sql, $items_values ) );

		$this->set_pagination_args(
			array(
				'total_items' => $total_items,
				'per_page'    => $per_page,
			)
		);

		$this->_column_headers = array( $this->get_columns(), array(), array() );
	}

	/**
	 * Render the session_date column with row actions.
	 *
	 * @param object $item Row data.
	 * @return string
	 */
	public function column_session_date( $item ) {
		$edit_url = add_query_arg(
			array(
				'page'   => 'fishing-log-sessions',
				'action' => 'edit',
				'id'     => absint( $item->id ),
			),
			admin_url( 'admin.php' )
		);

		$delete_url = wp_nonce_url(
			add_query_arg(
				array(
					'page'   => 'fishing-log-sessions',
					'action' => 'delete',
					'id'     => absint( $item->id ),
				),
				admin_url( 'admin.php' )
			),
			'fishing_log_delete_session_' . absint( $item->id )
		);

		$actions = array(
			'edit'   => sprintf(
				'<a href="%s">%s</a>',
				esc_url( $edit_url ),
				esc_html__( 'Edit', 'pluginmataro' )
			),
			'delete' => sprintf(
				'<a href="%s" class="fishing-log-confirm-delete" data-confirm="%s">%s</a>',
				esc_url( $delete_url ),
				esc_attr__( 'Are you sure you want to delete this session?', 'pluginmataro' ),
				esc_html__( 'Delete', 'pluginmataro' )
			),
		);

		$formatted_date = esc_html( wp_date( get_option( 'date_format' ), strtotime( $item->session_date ) ) );

		return sprintf(
			'<strong><a href="%s">%s</a></strong>%s',
			esc_url( $edit_url ),
			$formatted_date,
			$this->row_actions( $actions )
		);
	}

	/**
	 * Render default columns.
	 *
	 * @param object $item        Row data.
	 * @param string $column_name Column key.
	 * @return string
	 */
	public function column_default( $item, $column_name ) {
		switch ( $column_name ) {
			case 'location':
				return $item->location_name ? esc_html( $item->location_name ) : '—';
			case 'fishing_type':
				return $item->fishing_type_name ? esc_html( $item->fishing_type_name ) : '—';
			case 'total_catches':
				return absint( $item->total_catches );
			case 'owner':
				$user = get_userdata( (int) $item->user_id );
				return $user ? esc_html( $user->display_name ) : esc_html( (string) $item->user_id );
			default:
				return '';
		}
	}
}

/**
 * Class Fishing_Log_Sessions_Controller
 *
 * Handles CRUD operations for fishing sessions (jornadas).
 * Regular users manage their own sessions (read + ownership).
 * Admins (manage_options) can manage all sessions.
 */
class Fishing_Log_Sessions_Controller {

	/**
	 * Register hooks.
	 *
	 * @return void
	 */
	public function register() {
		add_action( 'admin_init', array( $this, 'process_request' ) );
	}

	/**
	 * Process incoming requests on the sessions page.
	 *
	 * @return void
	 */
	public function process_request() {
		// phpcs:ignore WordPress.Security.NonceVerification.Recommended
		if ( ! isset( $_GET['page'] ) || 'fishing-log-sessions' !== sanitize_key( wp_unslash( $_GET['page'] ) ) ) {
			return;
		}

		// phpcs:ignore WordPress.Security.NonceVerification.Recommended
		$action = isset( $_REQUEST['action'] ) ? sanitize_key( wp_unslash( $_REQUEST['action'] ) ) : '';

		if ( 'save_session' === $action ) {
			$this->process_save();
		} elseif ( 'delete' === $action ) {
			$this->process_delete();
		}
	}

	/**
	 * Render the sessions page.
	 *
	 * @return void
	 */
	public function render_page() {
		if ( ! current_user_can( 'read' ) ) {
			wp_die( esc_html__( 'You do not have permission to access this page.', 'pluginmataro' ) );
		}

		// phpcs:ignore WordPress.Security.NonceVerification.Recommended
		$action = isset( $_GET['action'] ) ? sanitize_key( wp_unslash( $_GET['action'] ) ) : '';

		if ( in_array( $action, array( 'add', 'edit' ), true ) ) {
			$this->render_form();
		} else {
			$this->render_list();
		}
	}

	/**
	 * Render the sessions list with filter form.
	 *
	 * @return void
	 */
	private function render_list() {
		global $wpdb;

		$list_table = new Fishing_Log_Sessions_List_Table();
		$list_table->prepare_items();

		$add_url = add_query_arg(
			array(
				'page'   => 'fishing-log-sessions',
				'action' => 'add',
			),
			admin_url( 'admin.php' )
		);

		// Load filter data.
		$locations_table = $wpdb->prefix . 'fl_locations';
		$types_table     = $wpdb->prefix . 'fl_fishing_types';
		$species_table   = $wpdb->prefix . 'fl_species';

		// phpcs:ignore WordPress.DB.PreparedSQL.NotPrepared
		$locations = $wpdb->get_results( $wpdb->prepare( 'SELECT id, name FROM %i ORDER BY name ASC', $locations_table ) );
		// phpcs:ignore WordPress.DB.PreparedSQL.NotPrepared
		$fishing_types = $wpdb->get_results( $wpdb->prepare( 'SELECT id, name FROM %i ORDER BY name ASC', $types_table ) );
		// phpcs:ignore WordPress.DB.PreparedSQL.NotPrepared
		$species_list = $wpdb->get_results( $wpdb->prepare( 'SELECT id, name FROM %i ORDER BY name ASC', $species_table ) );

		include FISHING_LOG_PLUGIN_DIR . 'admin/views/sessions/list.php';
	}

	/**
	 * Render the add/edit session form.
	 *
	 * @return void
	 */
	private function render_form() {
		global $wpdb;

		$item     = null;
		$catches  = array();
		$gear_ids = array();

		// phpcs:ignore WordPress.Security.NonceVerification.Recommended
		$id       = isset( $_GET['id'] ) ? absint( $_GET['id'] ) : 0;
		$form_url = admin_url( 'admin.php?page=fishing-log-sessions' );
		$list_url = admin_url( 'admin.php?page=fishing-log-sessions' );

		$sessions_table  = $wpdb->prefix . 'fl_sessions';
		$catches_table   = $wpdb->prefix . 'fl_session_catches';
		$gear_table      = $wpdb->prefix . 'fl_gear';
		$sg_table        = $wpdb->prefix . 'fl_session_gear';
		$locations_table = $wpdb->prefix . 'fl_locations';
		$types_table     = $wpdb->prefix . 'fl_fishing_types';
		$species_table   = $wpdb->prefix . 'fl_species';

		if ( $id ) {
			$item = $wpdb->get_row( $wpdb->prepare( 'SELECT * FROM %i WHERE id = %d', $sessions_table, $id ) ); // phpcs:ignore WordPress.DB.PreparedSQL.NotPrepared

			if ( ! $item ) {
				wp_safe_redirect(
					add_query_arg(
						array(
							'page'  => 'fishing-log-sessions',
							'error' => 'not_found',
						),
						admin_url( 'admin.php' )
					)
				);
				exit;
			}

			// Ownership check.
			if ( get_current_user_id() !== (int) $item->user_id && ! current_user_can( 'manage_options' ) ) {
				wp_die( esc_html__( 'You do not have permission to edit this session.', 'pluginmataro' ) );
			}

			// phpcs:ignore WordPress.DB.PreparedSQL.NotPrepared
			$catches = $wpdb->get_results( $wpdb->prepare( 'SELECT * FROM %i WHERE session_id = %d ORDER BY id ASC', $catches_table, $id ) );

			$gear_rows = $wpdb->get_results( $wpdb->prepare( 'SELECT gear_id FROM %i WHERE session_id = %d', $sg_table, $id ) ); // phpcs:ignore WordPress.DB.PreparedSQL.NotPrepared
			$gear_ids  = array_column( (array) $gear_rows, 'gear_id' );
		}

		// Load form select data.
		// phpcs:ignore WordPress.DB.PreparedSQL.NotPrepared
		$locations = $wpdb->get_results( $wpdb->prepare( 'SELECT id, name FROM %i ORDER BY name ASC', $locations_table ) );
		// phpcs:ignore WordPress.DB.PreparedSQL.NotPrepared
		$fishing_types = $wpdb->get_results( $wpdb->prepare( 'SELECT id, name FROM %i ORDER BY name ASC', $types_table ) );
		// phpcs:ignore WordPress.DB.PreparedSQL.NotPrepared
		$species_list = $wpdb->get_results( $wpdb->prepare( 'SELECT id, name FROM %i ORDER BY name ASC', $species_table ) );

		// Gear for the current user (or session owner if editing).
		$owner_id = $item ? (int) $item->user_id : get_current_user_id();
		// phpcs:ignore WordPress.DB.PreparedSQL.NotPrepared
		$user_gear = $wpdb->get_results( $wpdb->prepare( 'SELECT id, name, brand, model FROM %i WHERE user_id = %d ORDER BY name ASC', $gear_table, $owner_id ) );

		// phpcs:ignore WordPress.Security.NonceVerification.Recommended
		$error = isset( $_GET['error'] ) ? sanitize_key( wp_unslash( $_GET['error'] ) ) : '';

		include FISHING_LOG_PLUGIN_DIR . 'admin/views/sessions/form.php';
	}

	/**
	 * Process the save (insert or update) form submission.
	 *
	 * @return void
	 */
	private function process_save() {
		if ( ! current_user_can( 'read' ) ) {
			wp_die( esc_html__( 'You do not have permission to perform this action.', 'pluginmataro' ) );
		}

		check_admin_referer( 'fishing_log_save_session', 'fishing_log_session_nonce' );

		$id              = isset( $_POST['id'] ) ? absint( $_POST['id'] ) : 0;
		$session_date    = isset( $_POST['session_date'] ) ? sanitize_text_field( wp_unslash( $_POST['session_date'] ) ) : '';
		$location_id     = isset( $_POST['location_id'] ) ? absint( $_POST['location_id'] ) : 0;
		$fishing_type_id = isset( $_POST['fishing_type_id'] ) ? absint( $_POST['fishing_type_id'] ) : 0;
		$weather         = isset( $_POST['weather'] ) ? sanitize_text_field( wp_unslash( $_POST['weather'] ) ) : '';
		$tide            = isset( $_POST['tide'] ) ? sanitize_text_field( wp_unslash( $_POST['tide'] ) ) : '';
		$moon            = isset( $_POST['moon'] ) ? sanitize_text_field( wp_unslash( $_POST['moon'] ) ) : '';
		$notes           = isset( $_POST['notes'] ) ? sanitize_textarea_field( wp_unslash( $_POST['notes'] ) ) : '';

		// Validate date.
		if ( ! $session_date || ! preg_match( '/^\d{4}-\d{2}-\d{2}$/', $session_date ) ) {
			wp_safe_redirect(
				add_query_arg(
					array(
						'page'   => 'fishing-log-sessions',
						'action' => $id ? 'edit' : 'add',
						'id'     => $id ? $id : false,
						'error'  => 'invalid_date',
					),
					admin_url( 'admin.php' )
				)
			);
			exit;
		}

		global $wpdb;
		$sessions_table = $wpdb->prefix . 'fl_sessions';
		$catches_table  = $wpdb->prefix . 'fl_session_catches';
		$sg_table       = $wpdb->prefix . 'fl_session_gear';
		$species_table  = $wpdb->prefix . 'fl_species';
		$gear_table     = $wpdb->prefix . 'fl_gear';
		$now            = current_time( 'mysql' );

		if ( $id ) {
			// Ownership check.
			$existing = $wpdb->get_row( $wpdb->prepare( 'SELECT user_id FROM %i WHERE id = %d', $sessions_table, $id ) ); // phpcs:ignore WordPress.DB.PreparedSQL.NotPrepared
			if ( ! $existing || ( get_current_user_id() !== (int) $existing->user_id && ! current_user_can( 'manage_options' ) ) ) {
				wp_die( esc_html__( 'You do not have permission to edit this session.', 'pluginmataro' ) );
			}

			$wpdb->update(
				$sessions_table,
				array(
					'location_id'     => $location_id ? $location_id : null,
					'fishing_type_id' => $fishing_type_id ? $fishing_type_id : null,
					'session_date'    => $session_date,
					'weather'         => $weather,
					'tide'            => $tide,
					'moon'            => $moon,
					'notes'           => $notes,
					'updated_at'      => $now,
				),
				array( 'id' => $id ),
				array( '%d', '%d', '%s', '%s', '%s', '%s', '%s', '%s' ),
				array( '%d' )
			);

			$session_id = $id;
		} else {
			$wpdb->insert(
				$sessions_table,
				array(
					'user_id'         => get_current_user_id(),
					'location_id'     => $location_id ? $location_id : null,
					'fishing_type_id' => $fishing_type_id ? $fishing_type_id : null,
					'session_date'    => $session_date,
					'weather'         => $weather,
					'tide'            => $tide,
					'moon'            => $moon,
					'notes'           => $notes,
					'created_at'      => $now,
					'updated_at'      => $now,
				),
				array( '%d', '%d', '%d', '%s', '%s', '%s', '%s', '%s', '%s', '%s' )
			);

			$session_id = $wpdb->insert_id;
		}

		if ( ! $session_id ) {
			wp_safe_redirect(
				add_query_arg(
					array(
						'page'  => 'fishing-log-sessions',
						'error' => 'db_error',
					),
					admin_url( 'admin.php' )
				)
			);
			exit;
		}

		// --- Catches ---
		// Delete existing catches and re-insert.
		$wpdb->delete( $catches_table, array( 'session_id' => $session_id ), array( '%d' ) );

		$raw_catches = isset( $_POST['catches'] ) && is_array( $_POST['catches'] ) ? wp_unslash( $_POST['catches'] ) : array(); // phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized

		// Fetch valid species IDs to validate against.
		// phpcs:ignore WordPress.DB.PreparedSQL.NotPrepared
		$valid_species = $wpdb->get_col( $wpdb->prepare( 'SELECT id FROM %i', $species_table ) );
		$valid_species = array_map( 'intval', $valid_species );

		foreach ( $raw_catches as $catch_row ) {
			if ( ! is_array( $catch_row ) ) {
				continue;
			}

			$species_id = isset( $catch_row['species_id'] ) ? absint( $catch_row['species_id'] ) : 0;
			$quantity   = isset( $catch_row['quantity'] ) ? absint( $catch_row['quantity'] ) : 1;
			$weight_raw = isset( $catch_row['weight_kg'] ) ? sanitize_text_field( wp_unslash( $catch_row['weight_kg'] ) ) : '';
			$catch_note = isset( $catch_row['notes'] ) ? sanitize_text_field( wp_unslash( $catch_row['notes'] ) ) : '';

			if ( ! $species_id || ! in_array( $species_id, $valid_species, true ) ) {
				continue;
			}

			if ( $quantity < 1 ) {
				$quantity = 1;
			}

			$weight_kg = null;
			if ( '' !== $weight_raw && is_numeric( $weight_raw ) && (float) $weight_raw >= 0 ) {
				$weight_kg = round( (float) $weight_raw, 3 );
			}

			$catch_note = mb_substr( $catch_note, 0, 255 );

			$wpdb->insert(
				$catches_table,
				array(
					'session_id' => $session_id,
					'species_id' => $species_id,
					'quantity'   => $quantity,
					'weight_kg'  => $weight_kg,
					'notes'      => $catch_note,
				),
				array( '%d', '%d', '%d', null !== $weight_kg ? '%f' : '%s', '%s' )
			);
		}

		// --- Gear ---
		// Delete existing session gear and re-insert.
		$wpdb->delete( $sg_table, array( 'session_id' => $session_id ), array( '%d' ) );

		$raw_gear_ids = isset( $_POST['gear_ids'] ) && is_array( $_POST['gear_ids'] ) ? array_map( 'absint', $_POST['gear_ids'] ) : array(); // phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized

		// Determine session owner for gear validation.
		$owner_id = get_current_user_id();
		if ( $id ) {
			$sess_row = $wpdb->get_row( $wpdb->prepare( 'SELECT user_id FROM %i WHERE id = %d', $sessions_table, $session_id ) ); // phpcs:ignore WordPress.DB.PreparedSQL.NotPrepared
			if ( $sess_row ) {
				$owner_id = (int) $sess_row->user_id;
			}
		}

		// phpcs:ignore WordPress.DB.PreparedSQL.NotPrepared
		$valid_gear = $wpdb->get_col( $wpdb->prepare( 'SELECT id FROM %i WHERE user_id = %d', $gear_table, $owner_id ) );
		$valid_gear = array_map( 'intval', $valid_gear );

		foreach ( $raw_gear_ids as $gear_id ) {
			if ( ! $gear_id || ! in_array( $gear_id, $valid_gear, true ) ) {
				continue;
			}

			$wpdb->insert(
				$sg_table,
				array(
					'session_id' => $session_id,
					'gear_id'    => $gear_id,
				),
				array( '%d', '%d' )
			);
		}

		wp_safe_redirect(
			add_query_arg(
				array(
					'page'    => 'fishing-log-sessions',
					'message' => 'saved',
				),
				admin_url( 'admin.php' )
			)
		);
		exit;
	}

	/**
	 * Process a delete request.
	 *
	 * @return void
	 */
	private function process_delete() {
		if ( ! current_user_can( 'read' ) ) {
			wp_die( esc_html__( 'You do not have permission to perform this action.', 'pluginmataro' ) );
		}

		// phpcs:ignore WordPress.Security.NonceVerification.Recommended
		$id = isset( $_GET['id'] ) ? absint( $_GET['id'] ) : 0;

		if ( ! $id ) {
			wp_safe_redirect( add_query_arg( array( 'page' => 'fishing-log-sessions' ), admin_url( 'admin.php' ) ) );
			exit;
		}

		if ( ! check_admin_referer( 'fishing_log_delete_session_' . $id ) ) {
			wp_die( esc_html__( 'Security check failed.', 'pluginmataro' ) );
		}

		global $wpdb;
		$sessions_table = $wpdb->prefix . 'fl_sessions';
		$catches_table  = $wpdb->prefix . 'fl_session_catches';
		$sg_table       = $wpdb->prefix . 'fl_session_gear';

		// Ownership check.
		$existing = $wpdb->get_row( $wpdb->prepare( 'SELECT user_id FROM %i WHERE id = %d', $sessions_table, $id ) ); // phpcs:ignore WordPress.DB.PreparedSQL.NotPrepared
		if ( ! $existing || ( get_current_user_id() !== (int) $existing->user_id && ! current_user_can( 'manage_options' ) ) ) {
			wp_die( esc_html__( 'You do not have permission to delete this session.', 'pluginmataro' ) );
		}

		$wpdb->delete( $sg_table, array( 'session_id' => $id ), array( '%d' ) );
		$wpdb->delete( $catches_table, array( 'session_id' => $id ), array( '%d' ) );
		$wpdb->delete( $sessions_table, array( 'id' => $id ), array( '%d' ) );

		wp_safe_redirect(
			add_query_arg(
				array(
					'page'    => 'fishing-log-sessions',
					'message' => 'deleted',
				),
				admin_url( 'admin.php' )
			)
		);
		exit;
	}

	/**
	 * Render admin notices for this page.
	 *
	 * @return void
	 */
	public static function render_notices() {
		// phpcs:ignore WordPress.Security.NonceVerification.Recommended
		$message = isset( $_GET['message'] ) ? sanitize_key( wp_unslash( $_GET['message'] ) ) : '';
		// phpcs:ignore WordPress.Security.NonceVerification.Recommended
		$error = isset( $_GET['error'] ) ? sanitize_key( wp_unslash( $_GET['error'] ) ) : '';

		if ( 'saved' === $message ) {
			echo '<div class="notice notice-success is-dismissible"><p>' . esc_html__( 'Session saved.', 'pluginmataro' ) . '</p></div>';
		} elseif ( 'deleted' === $message ) {
			echo '<div class="notice notice-success is-dismissible"><p>' . esc_html__( 'Session deleted.', 'pluginmataro' ) . '</p></div>';
		} elseif ( 'invalid_date' === $error ) {
			echo '<div class="notice notice-error is-dismissible"><p>' . esc_html__( 'Please enter a valid session date.', 'pluginmataro' ) . '</p></div>';
		} elseif ( 'db_error' === $error ) {
			echo '<div class="notice notice-error is-dismissible"><p>' . esc_html__( 'A database error occurred. Please try again.', 'pluginmataro' ) . '</p></div>';
		} elseif ( 'not_found' === $error ) {
			echo '<div class="notice notice-error is-dismissible"><p>' . esc_html__( 'Session not found.', 'pluginmataro' ) . '</p></div>';
		}
	}
}
