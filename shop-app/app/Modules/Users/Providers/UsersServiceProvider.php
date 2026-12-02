<?php

declare(strict_types=1);

namespace App\Modules\Users\Providers;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\RateLimiter;
use App\Modules\Users\Http\Middleware\JwtAuthMiddleware;
use App\Modules\Users\Http\Middleware\LoginRateLimitMiddleware;
use App\Modules\Users\Http\Middleware\RoleMiddleware;
use App\Modules\Users\Repositories\EloquentUserRepository;
use App\Modules\Users\Repositories\UserRepositoryInterface;
use Illuminate\Routing\Router;
use Illuminate\Support\ServiceProvider;

final class UsersServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->app->bind(UserRepositoryInterface::class, EloquentUserRepository::class);
    }

    public function boot(Router $router): void
    {
        $router->aliasMiddleware('role', RoleMiddleware::class);
        $router->aliasMiddleware('login.throttle', LoginRateLimitMiddleware::class);
        $this->loadMigrationsFrom(__DIR__ . '/../Database/Migrations');
        $this->loadRoutesFrom(__DIR__ . '/../Routes/api.php');
        RateLimiter::for('login', function (Request $request) {
            return Limit::perMinutes(30, 5)
                ->by('login:' . $request->input('phone') . '|' . $request->ip());
        });
        RateLimiter::for('verify', function (Request $request) {
            return Limit::perMinutes(30, 5)
                ->by('verify:' . $request->input('phone') . '|' . $request->ip());
        });
        RateLimiter::for('send-otp', function (Request $request) {
            return Limit::perMinutes(30, 5)
                ->by('send-otp:' . $request->input('phone') . '|' . $request->ip());
        });
    }
}
