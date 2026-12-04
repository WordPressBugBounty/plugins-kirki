<?php

namespace Kirki\App\Providers;

use Kirki\App\Wordpress\User;
use Kirki\Framework\ServiceProvider;

class UserServiceProvider extends ServiceProvider
{
    /**
     * Register the hooks to the application.
     *
     * @return void
     */
    public function register()
    {
        $this->app->bind(\Kirki\Framework\Wordpress\User::class, function ($app, $params) {
            return new User($params['user_id'] ?? null);
        });
    }
}
