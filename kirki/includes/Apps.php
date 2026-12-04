<?php
/**
 * Admin panel kirki entry point
 *
 * @package kirki
 */

namespace Kirki;

use Kirki\App\Constants\GlobalDataKeys;
use Kirki\App\Supports\Facades\GlobalData;

if ( ! defined( 'ABSPATH' ) ) {
	exit; // Exit if accessed directly.
}

// Created alias for legacy Droip\Apps references
if ( ! class_exists( 'Droip\Apps', false ) ) {
	class_alias( 'Kirki\Apps', 'Droip\Apps' );
}

/**
 * Kirki Apps
 */
class Apps {
	/**
	 * Initialize the class
	 *
	 * @return void
	 */
	public function __construct() {
		$this->import_kirki_component_library();
		$this->import_kirki_external_apps();
	}

	private function import_kirki_component_library() {
		require_once KIRKI_PLUGIN_PATH . 'ComponentLibrary/index.php';
		if ( IS_DEVELOPING_KIRKI_APPS ) {
			require_once KIRKI_DEVELOPING_APPS_INCLUDES;
		}
	}

	private function import_kirki_external_apps() {
		$apps = GlobalData::get(GlobalDataKeys::INSTALLED_APPS);
		if ( ! $apps ) {
			$apps = array();
		}

		if ( ! IS_DEVELOPING_KIRKI_APPS ) {
			foreach ( $apps as $key => $app ) {
				$app_slug              = $app['app_slug'];
				$base_upload_dir       = WP_CONTENT_DIR; // Absolute path to 'uploads'
				$app_folder_index_file = $base_upload_dir . '/kirki-apps/' . $app_slug . '/index.php';
				$app_legecy_folder_index_file = $base_upload_dir . '/droip-apps/' . $app_slug . '/index.php';
				// Check if the index.php file exists
				if ( file_exists( $app_folder_index_file ) ) {
					// Import logic goes here
					$this->import_app( $app_slug, $app_folder_index_file );
				} elseif ( file_exists( $app_legecy_folder_index_file ) ) {
					// Import logic goes here
					$this->import_app( $app_slug, $app_legecy_folder_index_file );
				}
			}
		}
	}

	// Example import logic function
	private function import_app( $app_slug, $index_file_path ) {
		// Custom logic for importing the app
		include_once $index_file_path; // Example: including the index.php file
		// Additional logic for handling the app
	}

	/**
	 * Get app settings based on the caller's file path
	 *
	 * @return array|null App settings or null if not found
	 */
	public static function get_settings( $slug ) {
		return self::get_app_settings_by_slug( $slug );
		// Get the debug backtrace
		$backtrace = debug_backtrace();

		// Find the file from the calling context
		$caller_file = isset( $backtrace[0]['file'] ) ? $backtrace[0]['file'] : null;

		if ( ! $caller_file ) {
			return null; // Cannot determine caller
		}

		// Find the app_slug from the caller's file path
		$base_upload_dir = WP_CONTENT_DIR . '/kirki-apps/'; // Base directory for apps

		// Check if the file is in the apps folder
		if ( strpos( $caller_file, $base_upload_dir ) === 0 ) {
			// Extract the app folder name
			$relative_path = str_replace( $base_upload_dir, '', $caller_file );
			$path_parts    = explode( '/', $relative_path );
			$app_slug      = $path_parts[0]; // The first part of the relative path is the app_slug
			// Retrieve app-specific settings
			return self::get_app_settings_by_slug( $app_slug );
		}

		return null; // Not an app file
	}

	/**
	 * Retrieve app settings by app_slug
	 *
	 * @param string $app_slug The app ID
	 * @return array|null App settings or null if not found / not installed
	 */
	private static function get_app_settings_by_slug( $app_slug ) {
		// Check if the app is installed
		$installed_apps = GlobalData::get(GlobalDataKeys::INSTALLED_APPS);

		if ( ! $installed_apps || ! is_array( $installed_apps ) ) {
			return null;
		}

		$is_installed = false;
		foreach ( $installed_apps as $app ) {
			if ( isset( $app['app_slug'] ) && $app['app_slug'] === $app_slug ) {
				$is_installed = true;
				break;
			}
		}

		if ( ! $is_installed ) {
			return null;
		}

		// Fetch app settings
		$app_settings = GlobalData::get('kirki_app_settings_' . $app_slug);

		return $app_settings ? $app_settings : null;
	}

}
