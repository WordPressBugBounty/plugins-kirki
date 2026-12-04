<?php
/**
 * Frontend API calls handler
 *
 * @package kirki
 */

namespace Kirki\API\Frontend;

if (!defined('ABSPATH')) {
	exit; // Exit if accessed directly.
}

use Kirki\API\Frontend\Controllers\CollectionController;

use function Kirki\Framework\app;

/**
 * Frontend API Class
 */
class FrontendApi
{

	/**
	 * Register all routes
	 *
	 * @return void
	 */
	public static function register()
	{
		app(CollectionController::class)->register_routes();
	}
}
