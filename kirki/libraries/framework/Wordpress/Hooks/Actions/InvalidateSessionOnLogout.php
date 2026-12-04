<?php

/**
 * Discards the session data and its identifier on logout.
 * Does nothing when the visitor has no session, so sessionless requests stay untouched.
 * Registered by default alongside the framework's other lifecycle hooks.
 *
 * @package    Framework
 * @subpackage Wordpress\Hooks\Actions
 * @since      1.0.0
 */
namespace Kirki\Framework\Wordpress\Hooks\Actions;

\defined('ABSPATH') || exit;
use Kirki\Framework\Managers\SessionManager;
use Kirki\Framework\Wordpress\BaseHook;
use Kirki\Framework\Wordpress\Constants\HookNames;
use Kirki\Framework\Wordpress\Constants\HookTypes;
use function Kirki\Framework\app;
class InvalidateSessionOnLogout extends BaseHook
{
    /**
     * Get the name.
     *
     * @return mixed
     *
     * @since 1.0.0
     */
    public function get_name()
    {
        return HookNames::WP_LOGOUT;
    }
    /**
     * Get the type.
     *
     * @return mixed
     *
     * @since 1.0.0
     */
    public function get_type()
    {
        return HookTypes::ACTION;
    }
    /**
     * Handle.
     *
     * @param mixed $args The positional arguments.
     *
     * @return void
     *
     * @since 1.0.0
     */
    public function handle(...$args)
    {
        $session = app(SessionManager::class);
        if (!$session->has_session()) {
            return;
        }
        $session->invalidate();
    }
}
