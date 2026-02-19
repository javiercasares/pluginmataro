<?php
/**
 * Gear controller and list table.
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
 * Class Fishing_Log_Gear_List_Table
 *
 * Displays the gear list in the admin area, scoped to the current user
 * unless the user has the manage_options capability.
 */
class Fishing_Log_Gear_List_Table extends WP_List_Table {

	/**
	 * Constructor.
	 */
	public function __construct() {
		parent::__construct(
			array(
				'singular' => 'gear',
				'plural'   => 'gear',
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
			'name'     => __( 'Name', 'pluginmataro' ),
			'category' => __( 'Category', 'pluginmataro' ),
			'brand'    => __( 'Brand / Model', 'pluginmataro' ),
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
		$gear_table   = $wpdb->prefix . 'fl_gear';
		$cat_table    = $wpdb->prefix . 'fl_gear_categories';

		if ( current_user_can( 'manage_options' ) ) {
			$total_items = (int) $wpdb->get_var( $wpdb->prepare( 'SELECT COUNT(*) FROM %i', $gear_table ) ); // phpcs:ignore WordPress.DB.PreparedSQL.NotPrepared
			$this->items = $wpdb->get_results( // phpcs:ignore WordPress.DB.PreparedSQL.NotPrepared
				$wpdb->prepare(
					'SELECT g.*, c.name AS category_name FROM %i g LEFT JOIN %i c ON g.category_id = c.id ORDER BY g.name ASC LIMIT %d OFFSET %d',
					$gear_table,
					$cat_table,
					$per_page,
					$offset
				)
			);
		} else {
			$user_id     = get_current_user_id();
			$total_items = (int) $wpdb->get_var( $wpdb->prepare( 'SELECT COUNT(*) FROM %i WHERE user_id = %d', $gear_table, $user_id ) ); // phpcs:ignore WordPress.DB.PreparedSQL.NotPrepared
			$this->items = $wpdb->get_results( // phpcs:ignore WordPress.DB.PreparedSQL.NotPrepared
				$wpdb->prepare(
					'SELECT g.*, c.name AS category_name FROM %i g LEFT JOIN %i c ON g.category_id = c.id WHERE g.user_id = %d ORDER BY g.name ASC LIMIT %d OFFSET %d',
					$gear_table,
					$cat_table,
					$user_id,
					$per_page,
					$offset
				)
			);
		}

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
				'page'   => 'fishing-log-gear',
				'action' => 'edit',
				'id'     => absint( $item->id ),
			),
			admin_url( 'admin.php' )
		);

		$delete_url = wp_nonce_url(
			add_query_arg(
				array(
					'page'   => 'fishing-log-gear',
					'action' => 'delete',
					'id'     => absint( $item->id ),
				),
				admin_url( 'admin.php' )
			),
			'fishing_log_delete_gear_' . absint( $item->id )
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
				esc_attr__( 'Are you sure you want to delete this gear item?', 'pluginmataro' ),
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
			case 'category':
				return $item->category_name ? esc_html( $item->category_name ) : '—';
			case 'brand':
				$parts = array_filter( array( $item->brand, $item->model ) );
				return $parts ? esc_html( implode( ' / ', $parts ) ) : '—';
			case 'owner':
				$user = get_userdata( (int) $item->user_id );
				return $user ? esc_html( $user->display_name ) : esc_html( $item->user_id );
			default:
				return '';
		}
	}
}

/**
 * Class Fishing_Log_Gear_Controller
 *
 * Handles CRUD operations for per-user gear inventory.
 * Regular users manage their own gear (read capability + ownership check).
 * Admins (manage_options) can manage all gear.
 */
class Fishing_Log_Gear_Controller {

	/**
	 * Register hooks.
	 *
	 * @return void
	 */
	public function register() {
		add_action( 'admin_init', array( $this, 'process_request' ) );
	}

	/**
	 * Process incoming requests on the gear page.
	 *
	 * @return void
	 */
	public function process_request() {
		// phpcs:ignore WordPress.Security.NonceVerification.Recommended
		if ( ! isset( $_GET['page'] ) || 'fishing-log-gear' !== sanitize_key( wp_unslash( $_GET['page'] ) ) ) {
			return;
		}

		// phpcs:ignore WordPress.Security.NonceVerification.Recommended
		$action = isset( $_REQUEST['action'] ) ? sanitize_key( wp_unslash( $_REQUEST['action'] ) ) : '';

		if ( 'save_gear' === $action ) {
			$this->process_save();
		} elseif ( 'delete' === $action ) {
			$this->process_delete();
		}
	}

	/**
	 * Render the gear page.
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
	 * Render the gear list.
	 *
	 * @return void
	 */
	private function render_list() {
		$list_table = new Fishing_Log_Gear_List_Table();
		$list_table->prepare_items();

		$add_url = add_query_arg(
			array(
				'page'   => 'fishing-log-gear',
				'action' => 'add',
			),
			admin_url( 'admin.php' )
		);

		include FISHING_LOG_PLUGIN_DIR . 'admin/views/gear/list.php';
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
		$id        = isset( $_GET['id'] ) ? absint( $_GET['id'] ) : 0;
		$form_url  = admin_url( 'admin.php?page=fishing-log-gear' );
		$list_url  = admin_url( 'admin.php?page=fishing-log-gear' );
		$cat_table = $wpdb->prefix . 'fl_gear_categories';

		// phpcs:ignore WordPress.DB.PreparedSQL.NotPrepared
		$categories = $wpdb->get_results( $wpdb->prepare( 'SELECT * FROM %i ORDER BY name ASC', $cat_table ) );

		if ( $id ) {
			$gear_table = $wpdb->prefix . 'fl_gear';
			$item       = $wpdb->get_row( $wpdb->prepare( 'SELECT * FROM %i WHERE id = %d', $gear_table, $id ) ); // phpcs:ignore WordPress.DB.PreparedSQL.NotPrepared

			if ( ! $item ) {
				wp_safe_redirect(
					add_query_arg(
						array(
							'page'  => 'fishing-log-gear',
							'error' => 'not_found',
						),
						admin_url( 'admin.php' )
					)
				);
				exit;
			}

			// Ownership check.
			if ( get_current_user_id() !== (int) $item->user_id && ! current_user_can( 'manage_options' ) ) {
				wp_die( esc_html__( 'You do not have permission to edit this item.', 'pluginmataro' ) );
			}
		}

		// phpcs:ignore WordPress.Security.NonceVerification.Recommended
		$error = isset( $_GET['error'] ) ? sanitize_key( wp_unslash( $_GET['error'] ) ) : '';

		include FISHING_LOG_PLUGIN_DIR . 'admin/views/gear/form.php';
	}

	/**
	 * Process the save form submission.
	 *
	 * @return void
	 */
	private function process_save() {
		if ( ! current_user_can( 'read' ) ) {
			wp_die( esc_html__( 'You do not have permission to perform this action.', 'pluginmataro' ) );
		}

		check_admin_referer( 'fishing_log_save_gear', 'fishing_log_gear_nonce' );

		$id          = isset( $_POST['id'] ) ? absint( $_POST['id'] ) : 0;
		$name        = isset( $_POST['name'] ) ? sanitize_text_field( wp_unslash( $_POST['name'] ) ) : '';
		$category_id = isset( $_POST['category_id'] ) ? absint( $_POST['category_id'] ) : 0;
		$brand       = isset( $_POST['brand'] ) ? sanitize_text_field( wp_unslash( $_POST['brand'] ) ) : '';
		$model       = isset( $_POST['model'] ) ? sanitize_text_field( wp_unslash( $_POST['model'] ) ) : '';
		$notes       = isset( $_POST['notes'] ) ? sanitize_textarea_field( wp_unslash( $_POST['notes'] ) ) : '';

		if ( '' === $name || mb_strlen( $name ) > 150 ) {
			wp_safe_redirect(
				add_query_arg(
					array(
						'page'   => 'fishing-log-gear',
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
		$table = $wpdb->prefix . 'fl_gear';
		$now   = current_time( 'mysql' );

		if ( $id ) {
			// Ownership check.
			$existing = $wpdb->get_row( $wpdb->prepare( 'SELECT user_id FROM %i WHERE id = %d', $table, $id ) ); // phpcs:ignore WordPress.DB.PreparedSQL.NotPrepared
			if ( ! $existing || ( get_current_user_id() !== (int) $existing->user_id && ! current_user_can( 'manage_options' ) ) ) {
				wp_die( esc_html__( 'You do not have permission to edit this item.', 'pluginmataro' ) );
			}

			$wpdb->update(
				$table,
				array(
					'category_id' => $category_id ? $category_id : null,
					'name'        => $name,
					'brand'       => $brand,
					'model'       => $model,
					'notes'       => $notes,
					'updated_at'  => $now,
				),
				array( 'id' => $id ),
				array( '%d', '%s', '%s', '%s', '%s', '%s' ),
				array( '%d' )
			);
		} else {
			$wpdb->insert(
				$table,
				array(
					'user_id'     => get_current_user_id(),
					'category_id' => $category_id ? $category_id : null,
					'name'        => $name,
					'brand'       => $brand,
					'model'       => $model,
					'notes'       => $notes,
					'created_at'  => $now,
					'updated_at'  => $now,
				),
				array( '%d', '%d', '%s', '%s', '%s', '%s', '%s', '%s' )
			);
		}

		wp_safe_redirect(
			add_query_arg(
				array(
					'page'    => 'fishing-log-gear',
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
			wp_safe_redirect( add_query_arg( array( 'page' => 'fishing-log-gear' ), admin_url( 'admin.php' ) ) );
			exit;
		}

		if ( ! check_admin_referer( 'fishing_log_delete_gear_' . $id ) ) {
			wp_die( esc_html__( 'Security check failed.', 'pluginmataro' ) );
		}

		global $wpdb;
		$gear_table = $wpdb->prefix . 'fl_gear';

		// Ownership check.
		$existing = $wpdb->get_row( $wpdb->prepare( 'SELECT user_id FROM %i WHERE id = %d', $gear_table, $id ) ); // phpcs:ignore WordPress.DB.PreparedSQL.NotPrepared
		if ( ! $existing || ( get_current_user_id() !== (int) $existing->user_id && ! current_user_can( 'manage_options' ) ) ) {
			wp_die( esc_html__( 'You do not have permission to delete this item.', 'pluginmataro' ) );
		}

		// Block delete if gear is used in sessions.
		$session_gear_table = $wpdb->prefix . 'fl_session_gear';
		$in_use             = (int) $wpdb->get_var( $wpdb->prepare( 'SELECT COUNT(*) FROM %i WHERE gear_id = %d', $session_gear_table, $id ) ); // phpcs:ignore WordPress.DB.PreparedSQL.NotPrepared

		if ( $in_use > 0 ) {
			wp_safe_redirect(
				add_query_arg(
					array(
						'page'  => 'fishing-log-gear',
						'error' => 'in_use',
					),
					admin_url( 'admin.php' )
				)
			);
			exit;
		}

		$wpdb->delete( $gear_table, array( 'id' => $id ), array( '%d' ) );

		wp_safe_redirect(
			add_query_arg(
				array(
					'page'    => 'fishing-log-gear',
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
			echo '<div class="notice notice-success is-dismissible"><p>' . esc_html__( 'Gear item saved.', 'pluginmataro' ) . '</p></div>';
		} elseif ( 'deleted' === $message ) {
			echo '<div class="notice notice-success is-dismissible"><p>' . esc_html__( 'Gear item deleted.', 'pluginmataro' ) . '</p></div>';
		} elseif ( 'in_use' === $error ) {
			echo '<div class="notice notice-error is-dismissible"><p>' . esc_html__( 'Cannot delete: this gear item is used in one or more sessions.', 'pluginmataro' ) . '</p></div>';
		} elseif ( 'invalid_name' === $error ) {
			echo '<div class="notice notice-error is-dismissible"><p>' . esc_html__( 'Please enter a valid name (1–150 characters).', 'pluginmataro' ) . '</p></div>';
		} elseif ( 'not_found' === $error ) {
			echo '<div class="notice notice-error is-dismissible"><p>' . esc_html__( 'Gear item not found.', 'pluginmataro' ) . '</p></div>';
		}
	}
}
