<?php
/**
 * Locations controller and list table.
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
 * Class Fishing_Log_Locations_List_Table
 *
 * Displays the locations list in the admin area.
 */
class Fishing_Log_Locations_List_Table extends WP_List_Table {

	/**
	 * Constructor.
	 */
	public function __construct() {
		parent::__construct(
			array(
				'singular' => 'location',
				'plural'   => 'locations',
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
		return array(
			'name'        => __( 'Name', 'pluginmataro' ),
			'description' => __( 'Description', 'pluginmataro' ),
			'created_at'  => __( 'Created', 'pluginmataro' ),
		);
	}

	/**
	 * Return the primary column name.
	 *
	 * @return string
	 */
	protected function get_primary_column_name() {
		return 'name';
	}

	/**
	 * Prepare items for display.
	 *
	 * @return void
	 */
	public function prepare_items() {
		global $wpdb;

		$per_page     = 20;
		$current_page = $this->get_pagenum();
		$offset       = ( $current_page - 1 ) * $per_page;
		$table        = $wpdb->prefix . 'fl_locations';

		$total_items = (int) $wpdb->get_var( $wpdb->prepare( 'SELECT COUNT(*) FROM %i', $table ) ); // phpcs:ignore WordPress.DB.PreparedSQL.NotPrepared

		$this->items = $wpdb->get_results( // phpcs:ignore WordPress.DB.PreparedSQL.NotPrepared
			$wpdb->prepare( 'SELECT * FROM %i ORDER BY name ASC LIMIT %d OFFSET %d', $table, $per_page, $offset )
		);

		$this->set_pagination_args(
			array(
				'total_items' => $total_items,
				'per_page'    => $per_page,
			)
		);

		$this->_column_headers = array( $this->get_columns(), array(), array() );
	}

	/**
	 * Render the name column with row actions.
	 *
	 * @param object $item Row data.
	 * @return string
	 */
	public function column_name( $item ) {
		$edit_url = add_query_arg(
			array(
				'page'   => 'fishing-log-locations',
				'action' => 'edit',
				'id'     => absint( $item->id ),
			),
			admin_url( 'admin.php' )
		);

		$delete_url = wp_nonce_url(
			add_query_arg(
				array(
					'page'   => 'fishing-log-locations',
					'action' => 'delete',
					'id'     => absint( $item->id ),
				),
				admin_url( 'admin.php' )
			),
			'fishing_log_delete_location_' . absint( $item->id )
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
				esc_attr__( 'Are you sure you want to delete this location?', 'pluginmataro' ),
				esc_html__( 'Delete', 'pluginmataro' )
			),
		);

		return sprintf(
			'<strong><a href="%s">%s</a></strong>%s',
			esc_url( $edit_url ),
			esc_html( $item->name ),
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
			case 'description':
				return esc_html( wp_trim_words( $item->description, 10 ) );
			case 'created_at':
				return esc_html( wp_date( get_option( 'date_format' ), strtotime( $item->created_at ) ) );
			default:
				return '';
		}
	}
}

/**
 * Class Fishing_Log_Locations_Controller
 *
 * Handles CRUD operations for the locations catalogue.
 */
class Fishing_Log_Locations_Controller {

	/**
	 * Register hooks.
	 *
	 * @return void
	 */
	public function register() {
		add_action( 'admin_init', array( $this, 'process_request' ) );
	}

	/**
	 * Process incoming requests on the locations page.
	 *
	 * @return void
	 */
	public function process_request() {
		// phpcs:ignore WordPress.Security.NonceVerification.Recommended
		if ( ! isset( $_GET['page'] ) || 'fishing-log-locations' !== sanitize_key( wp_unslash( $_GET['page'] ) ) ) {
			return;
		}

		// phpcs:ignore WordPress.Security.NonceVerification.Recommended
		$action = isset( $_REQUEST['action'] ) ? sanitize_key( wp_unslash( $_REQUEST['action'] ) ) : '';

		if ( 'save_location' === $action ) {
			$this->process_save();
		} elseif ( 'delete' === $action ) {
			$this->process_delete();
		}
	}

	/**
	 * Render the locations page.
	 *
	 * @return void
	 */
	public function render_page() {
		if ( ! current_user_can( 'manage_options' ) ) {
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
	 * Render the locations list.
	 *
	 * @return void
	 */
	private function render_list() {
		$list_table = new Fishing_Log_Locations_List_Table();
		$list_table->prepare_items();

		$add_url = add_query_arg(
			array(
				'page'   => 'fishing-log-locations',
				'action' => 'add',
			),
			admin_url( 'admin.php' )
		);

		include FISHING_LOG_PLUGIN_DIR . 'admin/views/locations/list.php';
	}

	/**
	 * Render the add/edit form.
	 *
	 * @return void
	 */
	private function render_form() {
		global $wpdb;

		$item = null;
		// phpcs:ignore WordPress.Security.NonceVerification.Recommended
		$id       = isset( $_GET['id'] ) ? absint( $_GET['id'] ) : 0;
		$form_url = admin_url( 'admin.php?page=fishing-log-locations' );
		$list_url = admin_url( 'admin.php?page=fishing-log-locations' );

		if ( $id ) {
			$table = $wpdb->prefix . 'fl_locations';
			$item  = $wpdb->get_row( $wpdb->prepare( 'SELECT * FROM %i WHERE id = %d', $table, $id ) ); // phpcs:ignore WordPress.DB.PreparedSQL.NotPrepared
			if ( ! $item ) {
				wp_safe_redirect(
					add_query_arg(
						array(
							'page'  => 'fishing-log-locations',
							'error' => 'not_found',
						),
						admin_url( 'admin.php' )
					)
				);
				exit;
			}
		}

		// phpcs:ignore WordPress.Security.NonceVerification.Recommended
		$error = isset( $_GET['error'] ) ? sanitize_key( wp_unslash( $_GET['error'] ) ) : '';

		include FISHING_LOG_PLUGIN_DIR . 'admin/views/locations/form.php';
	}

	/**
	 * Process the save form submission.
	 *
	 * @return void
	 */
	private function process_save() {
		if ( ! current_user_can( 'manage_options' ) ) {
			wp_die( esc_html__( 'You do not have permission to perform this action.', 'pluginmataro' ) );
		}

		check_admin_referer( 'fishing_log_save_location', 'fishing_log_location_nonce' );

		$id          = isset( $_POST['id'] ) ? absint( $_POST['id'] ) : 0;
		$name        = isset( $_POST['name'] ) ? sanitize_text_field( wp_unslash( $_POST['name'] ) ) : '';
		$description = isset( $_POST['description'] ) ? sanitize_textarea_field( wp_unslash( $_POST['description'] ) ) : '';
		$notes       = isset( $_POST['notes'] ) ? sanitize_textarea_field( wp_unslash( $_POST['notes'] ) ) : '';

		if ( '' === $name || mb_strlen( $name ) > 150 ) {
			wp_safe_redirect(
				add_query_arg(
					array(
						'page'   => 'fishing-log-locations',
						'action' => $id ? 'edit' : 'add',
						'id'     => $id ? $id : false,
						'error'  => 'invalid_name',
					),
					admin_url( 'admin.php' )
				)
			);
			exit;
		}

		global $wpdb;
		$table = $wpdb->prefix . 'fl_locations';
		$now   = current_time( 'mysql' );

		if ( $id ) {
			$wpdb->update(
				$table,
				array(
					'name'        => $name,
					'description' => $description,
					'notes'       => $notes,
					'updated_at'  => $now,
				),
				array( 'id' => $id ),
				array( '%s', '%s', '%s', '%s' ),
				array( '%d' )
			);
		} else {
			$wpdb->insert(
				$table,
				array(
					'name'        => $name,
					'description' => $description,
					'notes'       => $notes,
					'created_at'  => $now,
					'updated_at'  => $now,
				),
				array( '%s', '%s', '%s', '%s', '%s' )
			);
		}

		wp_safe_redirect(
			add_query_arg(
				array(
					'page'    => 'fishing-log-locations',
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
		if ( ! current_user_can( 'manage_options' ) ) {
			wp_die( esc_html__( 'You do not have permission to perform this action.', 'pluginmataro' ) );
		}

		// phpcs:ignore WordPress.Security.NonceVerification.Recommended
		$id = isset( $_GET['id'] ) ? absint( $_GET['id'] ) : 0;

		if ( ! $id ) {
			wp_safe_redirect( add_query_arg( array( 'page' => 'fishing-log-locations' ), admin_url( 'admin.php' ) ) );
			exit;
		}

		if ( ! check_admin_referer( 'fishing_log_delete_location_' . $id ) ) {
			wp_die( esc_html__( 'Security check failed.', 'pluginmataro' ) );
		}

		global $wpdb;

		$sessions_table = $wpdb->prefix . 'fl_sessions';
		$in_use         = (int) $wpdb->get_var( $wpdb->prepare( 'SELECT COUNT(*) FROM %i WHERE location_id = %d', $sessions_table, $id ) ); // phpcs:ignore WordPress.DB.PreparedSQL.NotPrepared

		if ( $in_use > 0 ) {
			wp_safe_redirect(
				add_query_arg(
					array(
						'page'  => 'fishing-log-locations',
						'error' => 'in_use',
					),
					admin_url( 'admin.php' )
				)
			);
			exit;
		}

		$wpdb->delete( $wpdb->prefix . 'fl_locations', array( 'id' => $id ), array( '%d' ) );

		wp_safe_redirect(
			add_query_arg(
				array(
					'page'    => 'fishing-log-locations',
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
			echo '<div class="notice notice-success is-dismissible"><p>' . esc_html__( 'Location saved.', 'pluginmataro' ) . '</p></div>';
		} elseif ( 'deleted' === $message ) {
			echo '<div class="notice notice-success is-dismissible"><p>' . esc_html__( 'Location deleted.', 'pluginmataro' ) . '</p></div>';
		} elseif ( 'in_use' === $error ) {
			echo '<div class="notice notice-error is-dismissible"><p>' . esc_html__( 'Cannot delete: this location is used in one or more sessions.', 'pluginmataro' ) . '</p></div>';
		} elseif ( 'invalid_name' === $error ) {
			echo '<div class="notice notice-error is-dismissible"><p>' . esc_html__( 'Please enter a valid name (1–150 characters).', 'pluginmataro' ) . '</p></div>';
		} elseif ( 'not_found' === $error ) {
			echo '<div class="notice notice-error is-dismissible"><p>' . esc_html__( 'Location not found.', 'pluginmataro' ) . '</p></div>';
		}
	}
}
