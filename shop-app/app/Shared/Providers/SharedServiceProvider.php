<?php

declare(strict_types=1);

namespace App\Shared\Providers;

use App\Shared\Inventory\Adapters\InMemoryInventoryClient;
use App\Shared\Inventory\Adapters\InventoryClientAdapter;
use App\Shared\Inventory\Contracts\InventoryClientInterface;
use App\Shared\Inventory\Grpc\InventoryServiceClient;
use Grpc\ChannelCredentials;
use Illuminate\Support\ServiceProvider;
use Psr\Log\LoggerInterface;

final class SharedServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        // Dependency Inversion: modules ask for the interface; the container decides the implementation.
        $this->app->singleton(InventoryClientInterface::class, function ($app) {
            $config = config('inventory');

            if ($config['driver'] === 'fake') {
                return new InMemoryInventoryClient();
            }

            $credentials = $config['tls']
                ? ChannelCredentials::createSsl()
                : ChannelCredentials::createInsecure();

            return new InventoryClientAdapter(
                new InventoryServiceClient($config['host'], ['credentials' => $credentials]),
                (int) $config['timeout_ms'],
                $app->make(LoggerInterface::class),
            );
        });
    }
}
