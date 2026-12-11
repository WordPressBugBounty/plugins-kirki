<?php
/**
 * Plugin active events handler
 *
 * @package kirki
 */

namespace Kirki\Manager;

if ( ! defined( 'ABSPATH' ) ) {
	exit; // Exit if accessed directly.
}
use Kirki\HelperFunctions;

// use function Kirki\Framework\migrator;

/**
 * Do some task during plugin activation
 */
class PluginActiveEvents {

	/**
	 * Saved once both page version tables exist, so later requests don't check the database.
	 */
	const PAGE_STAGE_TABLES_READY_OPTION = 'kirki_page_stage_tables_ready';

	/**
	 * Set for an hour after creating the page version tables failed.
	 */
	const PAGE_STAGE_TABLES_RETRY_TRANSIENT = 'kirki_page_stage_tables_retry';

	/**
	 * Saved once the comment and content manager reference tables exist.
	 */
	const COMMENT_REFERENCE_TABLES_READY_OPTION = 'kirki_comment_reference_tables_ready';

	/**
	 * Set for an hour after creating the comment and content manager reference tables failed.
	 */
	const COMMENT_REFERENCE_TABLES_RETRY_TRANSIENT = 'kirki_comment_reference_tables_retry';

	/**
	 * Tables (without prefix) that had to be created without their foreign keys.
	 * For those, Kirki deletes the rows of a deleted post itself.
	 */
	const TABLES_WITHOUT_FOREIGN_KEYS_OPTION = 'kirki_tables_without_foreign_keys';

	/**
	 * Initilize the class
	 *
	 * @return void
	 */
	public function __construct() {
		$installed = get_option('kirki_installed' );
		if ( ! $installed ) {
			update_option('kirki_installed', time() );
		}

		HelperFunctions::set_kirki_version_in_db();
		$this->deactivate_droip_plugin();

		self::create_custom_tables();

		// migrator()->run();
	}

	/**
	 * Deactivate droip/droip.php plugin to prevent conflicts
	 *
	 * @return void
	 */
	private function deactivate_droip_plugin() {
		if ( ! function_exists( 'is_plugin_active' ) ) {
			require_once ABSPATH . 'wp-admin/includes/plugin.php';
		}
		
		$droip_plugin = 'droip/droip.php';
		
		if ( is_plugin_active( $droip_plugin ) ) {
			deactivate_plugins( $droip_plugin );
		}
	}

	/**
	 * Create custom tables
	 *
	 * @return void
	 */
	public static function create_custom_tables() {
		self::create_forms_table();
		self::create_collaboration_table();
		self::create_cm_reference_table();
		self::create_comments_table();
		self::create_page_stage_tables();
	}

	/**
	 * Create forms table
	 *
	 * @return void
	 */
	private static function create_forms_table() {
		global $wpdb;
		$charset_collate = $wpdb->get_charset_collate();

		$form_table       = $wpdb->prefix . KIRKI_FORM_TABLE;
		$form_table_query = "CREATE TABLE IF NOT EXISTS $form_table (
			id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
			post_id BIGINT UNSIGNED NOT NULL,
			form_ele_id VARCHAR(255) NOT NULL,
			name VARCHAR(255) DEFAULT 'My Kirki Form',
			created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
			updated_at DATETIME DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
			PRIMARY KEY  (id)
		) $charset_collate;";

		$form_data_table       = $wpdb->prefix . KIRKI_FORM_DATA_TABLE;
		$form_data_table_query = "CREATE TABLE IF NOT EXISTS $form_data_table (
			id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
			form_id BIGINT UNSIGNED NOT NULL,
			user_id BIGINT UNSIGNED DEFAULT NULL,
			session_id VARCHAR(255) NOT NULL,
			timestamp BIGINT NOT NULL,
			input_key VARCHAR(255) NOT NULL,
			input_value VARCHAR(2000) NOT NULL,
			input_type VARCHAR(100) NOT NULL DEFAULT 'text',
			created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
			updated_at DATETIME DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
			PRIMARY KEY  (id),
			KEY form_id (form_id)
			-- FOREIGN KEY constraints are not handled by dbDelta reliably
		) $charset_collate;";

		require_once ABSPATH . 'wp-admin/includes/upgrade.php';
		dbDelta( $form_table_query );
		dbDelta( $form_data_table_query );
	}

	/**
	 * Create forms table
	 *
	 * @return void
	 */
	private static function create_collaboration_table() {
		global $wpdb;
		$charset_collate = $wpdb->get_charset_collate();

		$table_name = $wpdb->prefix . KIRKI_COLLABORATION_TABLE;
		$sql1       = "CREATE TABLE IF NOT EXISTS $table_name (
      id bigint(20) NOT NULL AUTO_INCREMENT PRIMARY KEY,
      user_id bigint(20) NOT NULL,
      session_id varchar(50) NOT NULL,
      parent varchar(255) NOT NULL COMMENT 'table name',
      parent_id bigint(20) COMMENT 'table row id', 
      data longtext COMMENT 'json data', 
      status int(1) NOT NULL COMMENT '1=active, 2=sent, 0=expire', 
      created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
      updated_at DATETIME DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
    ) $charset_collate;";

		$table_name = $wpdb->prefix . KIRKI_COLLABORATION_TABLE . '_connected';
		$sql2       = "CREATE TABLE IF NOT EXISTS $table_name (
		id bigint(20) NOT NULL AUTO_INCREMENT PRIMARY KEY,
		user_id bigint(20) NOT NULL,
		post_id bigint(20) NOT NULL,
		session_id varchar(50) NOT NULL,
		created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
		updated_at DATETIME DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
		) $charset_collate;";

		$table_name = $wpdb->prefix . KIRKI_COLLABORATION_TABLE . '_sent';
		$sql3       = "CREATE TABLE IF NOT EXISTS $table_name (
		id bigint(20) NOT NULL AUTO_INCREMENT PRIMARY KEY,
		collaboration_id bigint(20) NOT NULL,
		session_id varchar(50) NOT NULL,
		created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
		updated_at DATETIME DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
		) $charset_collate;";

		require_once ABSPATH . 'wp-admin/includes/upgrade.php';
		dbDelta( $sql1 );
		dbDelta( $sql2 );
		dbDelta( $sql3 );
	}

	public static function add_post_field_in_collaboaration_connected_table() {
		global $wpdb;
		$table_name = $wpdb->prefix . KIRKI_COLLABORATION_TABLE . '_connected';
		$columns    = $wpdb->get_results( "SHOW COLUMNS FROM $table_name LIKE 'post_id'" );

		if ( empty( $columns ) ) {
			// phpcs:ignore WordPress.DB.DirectDatabaseQuery.SchemaChange
			$wpdb->query(
				"ALTER TABLE $table_name ADD COLUMN post_id bigint(20) NOT NULL AFTER user_id"
			);
		}
	}

	/**
	 * Kirki reference table
	 *
	 * @return bool True when the table exists after the call.
	 */
	private static function create_cm_reference_table() {
		/**
		  * table name -> wp_kirki_cm_reference
		  * table key -> post_id (foreign key) -> wp_posts -> ID (cascade)
		  * table key -> field_meta_key (foreign key) -> wp_postmeta -> meta_key (cascade)
		  * table key -> ref_post_id (foreign key) -> wp_posts -> ID (cascade)
		  */
		global $wpdb;

		return self::create_table_with_foreign_keys(
			KIRKI_CM_REFERENCE_TABLE,
			"id BIGINT(20) UNSIGNED NOT NULL AUTO_INCREMENT,
			post_id BIGINT(20) UNSIGNED NOT NULL,
			field_meta_key VARCHAR(255) NOT NULL,
			ref_post_id BIGINT(20) UNSIGNED NOT NULL,
			PRIMARY KEY (id),
			INDEX (post_id),
			INDEX (ref_post_id)",
			array(
				"FOREIGN KEY (post_id) REFERENCES {$wpdb->prefix}posts(ID) ON DELETE CASCADE",
				"FOREIGN KEY (ref_post_id) REFERENCES {$wpdb->prefix}posts(ID) ON DELETE CASCADE",
			)
		);
	}

	/**
	 * Create the page version tables
	 *
	 * They hold the version history that used to be saved in wp_postmeta
	 * (`kirki_stage_versions` and `staged_{version}_{meta_key}`).
	 *
	 * @return bool True when both tables exist after the call.
	 */
	public static function create_page_stage_tables() {
		global $wpdb;

		$stages_created = self::create_table_with_foreign_keys(
			KIRKI_PAGE_STAGES_TABLE,
			"id BIGINT(20) UNSIGNED NOT NULL AUTO_INCREMENT,
			post_id BIGINT(20) UNSIGNED NOT NULL,
			type VARCHAR(50) NOT NULL DEFAULT 'page',
			version BIGINT(20) UNSIGNED NOT NULL,
			name VARCHAR(255) NOT NULL DEFAULT '',
			edited_by BIGINT(20) UNSIGNED NOT NULL DEFAULT 0,
			is_published TINYINT(1) NOT NULL DEFAULT 0,
			no_legacy_global_style TINYINT(1) NOT NULL DEFAULT 0,
			created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
			updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
			PRIMARY KEY (id),
			UNIQUE KEY post_version (post_id, version),
			KEY post_id (post_id),
			KEY post_published (post_id, is_published)",
			array( "FOREIGN KEY (post_id) REFERENCES {$wpdb->prefix}posts(ID) ON DELETE CASCADE" )
		);

		if ( ! $stages_created ) {
			return false;
		}

		/**
		 * One row per data key of a version. `stage_id` is the version row, which has the post
		 * id and version number. The unique key starts with `stage_id`, so it also works as the
		 * index for "get all data of this version".
		 */
		$stages_table       = $wpdb->prefix . KIRKI_PAGE_STAGES_TABLE;
		$stage_data_created = self::create_table_with_foreign_keys(
			KIRKI_PAGE_STAGE_DATA_TABLE,
			"id BIGINT(20) UNSIGNED NOT NULL AUTO_INCREMENT,
			stage_id BIGINT(20) UNSIGNED NOT NULL,
			meta_key VARCHAR(191) NOT NULL,
			meta_value LONGTEXT NULL,
			PRIMARY KEY (id),
			UNIQUE KEY stage_meta_key (stage_id, meta_key)",
			array( "FOREIGN KEY (stage_id) REFERENCES $stages_table(id) ON DELETE CASCADE" )
		);

		if ( ! $stage_data_created ) {
			return false;
		}

		update_option( self::PAGE_STAGE_TABLES_READY_OPTION, 1, true );

		return true;
	}

	/**
	 * Create the page version tables if a site does not have them yet
	 *
	 * Activation saves the plugin version before it creates the tables. So when creating them
	 * failed there, the version check in PluginLoadedEvents::do_migration_related_task() never
	 * ran again, and the tables stayed missing. This checks once, then remembers the result.
	 *
	 * @return bool True only when this call created the tables.
	 */
	public static function maybe_create_page_stage_tables() {
		if ( get_option( self::PAGE_STAGE_TABLES_READY_OPTION ) ) {
			return false;
		}

		// Creating them failed a short time ago (e.g. no CREATE permission): don't try on every request.
		if ( get_transient( self::PAGE_STAGE_TABLES_RETRY_TRANSIENT ) ) {
			return false;
		}

		// The usual case: the tables are there already.
		if ( self::page_stage_tables_exist() ) {
			update_option( self::PAGE_STAGE_TABLES_READY_OPTION, 1, true );

			return false;
		}

		if ( self::create_page_stage_tables() ) {
			return true;
		}

		error_log( 'Kirki: failed to create the page staging tables, will try again in an hour.' ); // phpcs:ignore WordPress.PHP.DevelopmentFunctions.error_log_error_log
		set_transient( self::PAGE_STAGE_TABLES_RETRY_TRANSIENT, 1, HOUR_IN_SECONDS );

		return false;
	}

	/**
	 * Do both version tables exist (and in the current shape)?
	 *
	 * dbDelta does not tell us when it fails, so we check the tables ourselves.
	 *
	 * @return bool
	 */
	public static function page_stage_tables_exist() {
		global $wpdb;

		return self::table_exists( $wpdb->prefix . KIRKI_PAGE_STAGES_TABLE )
			&& self::table_exists( $wpdb->prefix . KIRKI_PAGE_STAGE_DATA_TABLE );
	}

	/**
	 * Create the comment tables
	 *
	 * @return bool True when both tables exist after the call.
	 */
	private static function create_comments_table() {
		global $wpdb;
		$table_name = $wpdb->prefix . KIRKI_COMMENTS_TABLE;

		$comments_created = self::create_table_with_foreign_keys(
			KIRKI_COMMENTS_TABLE,
			"id BIGINT(20) UNSIGNED NOT NULL AUTO_INCREMENT,
			user_id BIGINT(20) UNSIGNED NOT NULL,
			post_id BIGINT(20) UNSIGNED NOT NULL,
			parent_id BIGINT(20) UNSIGNED NOT NULL DEFAULT 0,
			comment TEXT NOT NULL,
			meta_data VARCHAR(255) NOT NULL,
			status INT(1) NOT NULL COMMENT '1=active, 2=resolved, 0=deleted',
			created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
			updated_at DATETIME DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
			PRIMARY KEY (id),
			KEY post_id (post_id)",
			array( "FOREIGN KEY (post_id) REFERENCES {$wpdb->prefix}posts(ID) ON DELETE CASCADE" )
		);

		if ( ! $comments_created ) {
			return false;
		}

		return self::create_table_with_foreign_keys(
			KIRKI_COMMENTS_TABLE . '_seen',
			"id BIGINT(20) UNSIGNED NOT NULL AUTO_INCREMENT,
			comment_id BIGINT(20) UNSIGNED NOT NULL,
			user_id BIGINT(20) UNSIGNED NOT NULL,
			PRIMARY KEY (id),
			UNIQUE KEY user_comment_unique (user_id, comment_id)",
			array( "FOREIGN KEY (comment_id) REFERENCES $table_name(id) ON DELETE CASCADE" )
		);
	}

	/**
	 * Create the comment and content manager reference tables if a site does not have them yet
	 *
	 * Before, they were only created on activation and when updating from below 2.3.0. When that
	 * failed (e.g. wp_posts uses MyISAM), they stayed missing. This checks once, then remembers it.
	 *
	 * @return void
	 */
	public static function maybe_create_comment_and_reference_tables() {
		if ( get_option( self::COMMENT_REFERENCE_TABLES_READY_OPTION ) ) {
			return;
		}

		// Creating them failed a short time ago (e.g. no CREATE permission): don't try on every request.
		if ( get_transient( self::COMMENT_REFERENCE_TABLES_RETRY_TRANSIENT ) ) {
			return;
		}

		global $wpdb;

		// The usual case: the tables are there already.
		$tables_exist = self::table_exists( $wpdb->prefix . KIRKI_COMMENTS_TABLE )
			&& self::table_exists( $wpdb->prefix . KIRKI_COMMENTS_TABLE . '_seen' )
			&& self::table_exists( $wpdb->prefix . KIRKI_CM_REFERENCE_TABLE );

		if ( ! $tables_exist ) {
			$comments_created  = self::create_comments_table();
			$reference_created = self::create_cm_reference_table();

			if ( ! $comments_created || ! $reference_created ) {
				error_log( 'Kirki: failed to create the comment or content manager reference tables, will try again in an hour.' ); // phpcs:ignore WordPress.PHP.DevelopmentFunctions.error_log_error_log
				set_transient( self::COMMENT_REFERENCE_TABLES_RETRY_TRANSIENT, 1, HOUR_IN_SECONDS );

				return;
			}
		}

		update_option( self::COMMENT_REFERENCE_TABLES_READY_OPTION, 1, true );
	}

	/**
	 * Create a table, with its foreign keys when the database allows them
	 *
	 * When a foreign key fails, MySQL does not create the table at all. For example when wp_posts
	 * uses MyISAM (older sites, some shared hosts): an InnoDB table cannot reference it ("Foreign
	 * key constraint is incorrectly formed" / "Failed to open the referenced table"). Then the
	 * table is created without the foreign keys, and Kirki deletes the rows of deleted posts
	 * itself (PluginLoadedEvents::delete_rows_without_foreign_keys(), PageStageRepository).
	 *
	 * @param string   $table_suffix table name without the prefix.
	 * @param string   $columns      columns and keys.
	 * @param string[] $foreign_keys FOREIGN KEY clauses.
	 * @return bool True when the table exists after the call.
	 */
	private static function create_table_with_foreign_keys( $table_suffix, $columns, $foreign_keys ) {
		global $wpdb;
		$charset_collate = $wpdb->get_charset_collate();
		$table_name      = $wpdb->prefix . $table_suffix;

		require_once ABSPATH . 'wp-admin/includes/upgrade.php';

		// First with the foreign keys, as before. Errors stay quiet here: if this fails, we try again below.
		$suppress_errors = $wpdb->suppress_errors( true );
		dbDelta( "CREATE TABLE IF NOT EXISTS $table_name ( $columns, " . implode( ', ', $foreign_keys ) . " ) ENGINE=InnoDB $charset_collate;" );
		$wpdb->suppress_errors( $suppress_errors );

		if ( self::table_exists( $table_name ) ) {
			return true;
		}

		dbDelta( "CREATE TABLE IF NOT EXISTS $table_name ( $columns ) ENGINE=InnoDB $charset_collate;" );

		if ( ! self::table_exists( $table_name ) ) {
			return false;
		}

		$tables = get_option( self::TABLES_WITHOUT_FOREIGN_KEYS_OPTION, array() );
		$tables = is_array( $tables ) ? $tables : array();

		if ( ! in_array( $table_suffix, $tables, true ) ) {
			$tables[] = $table_suffix;
			update_option( self::TABLES_WITHOUT_FOREIGN_KEYS_OPTION, $tables, true );
		}

		return true;
	}

	/**
	 * Does a table exist?
	 *
	 * @param string $table_name full table name, with prefix.
	 * @return bool
	 */
	private static function table_exists( $table_name ) {
		global $wpdb;

		$found = $wpdb->get_var( $wpdb->prepare( 'SHOW TABLES LIKE %s', $wpdb->esc_like( $table_name ) ) );

		// Not case sensitive: with lower_case_table_names=1 (Windows), MySQL returns the name in lower case.
		return is_string( $found ) && 0 === strcasecmp( $found, $table_name );
	}
}
