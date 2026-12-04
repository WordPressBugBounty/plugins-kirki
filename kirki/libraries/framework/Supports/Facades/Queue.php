<?php

/**
 * Facade for the background job queue.
 * Jobs are normally dispatched with Job::dispatch(); this facade covers pushing prepared job
 * instances, inspecting the queue, and faking it in tests.
 *
 * @package    Framework
 * @subpackage Supports\Facades
 * @since      3.2.0
 */
namespace Kirki\Framework\Supports\Facades;

\defined('ABSPATH') || exit;
use Kirki\Framework\Facade;
// phpcs:disable Generic.Files.LineLength.TooLong
/**
 * Facade proxy for the queue manager.
 *
 * @method static int push(\Kirki\Framework\Contracts\ShouldQueue $job)
 * @method static int later(int|\DateTimeInterface|\DateInterval $delay, \Kirki\Framework\Contracts\ShouldQueue $job)
 * @method static int size(?string $queue = null)
 * @method static int clear(?string $queue = null)
 * @method static \Kirki\Framework\Queue\QueueFake fake()
 * @method static bool is_faked()
 * @method static void assert_pushed(string $class, ?callable $callback = null)
 * @method static void assert_pushed_times(string $class, int $times)
 * @method static void assert_not_pushed(string $class, ?callable $callback = null)
 * @method static void assert_nothing_pushed()
 * @see    \Kirki\Framework\Queue\QueueManager
 */
class Queue extends Facade
{
    /**
     * Get the accessor.
     *
     * @return string
     *
     * @since 3.2.0
     */
    public static function get_accessor()
    {
        return 'queue';
    }
}
