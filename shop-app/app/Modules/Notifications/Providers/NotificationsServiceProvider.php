<?php

declare(strict_types=1);

namespace App\Modules\Notifications\Providers;

use App\Modules\Notifications\Console\SetupRabbitMqTopologyCommand;
use App\Modules\Notifications\Listeners\QueueOrderPlacedNotification;
use App\Modules\Notifications\Repositories\EloquentNotificationRepository;
use App\Modules\Notifications\Repositories\NotificationRepositoryInterface;
use App\Modules\Orders\Events\OrderPlacedEvent;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\ServiceProvider;

final class NotificationsServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->app->bind(NotificationRepositoryInterface::class, EloquentNotificationRepository::class);

        $this->app->register(\App\Providers\BroadcastServiceProvider::class);
    }

    public function boot(): void
    {
        // Observer: الطلبات تُعلن الحدث، والإشعارات تشترك فيه دون أن يستدعي أحدهما الآخر مباشرة.
        Event::listen(OrderPlacedEvent::class, QueueOrderPlacedNotification::class);

        $this->loadMigrationsFrom(__DIR__ . '/../Database/Migrations');
        $this->loadRoutesFrom(__DIR__ . '/../Routes/api.php');

        // أمر إنشاء طوابير RabbitMQ (يُشغَّل مرة واحدة قبل تشغيل العامل)
        if ($this->app->runningInConsole()) {
            $this->commands([SetupRabbitMqTopologyCommand::class]);
        }
    }
}
