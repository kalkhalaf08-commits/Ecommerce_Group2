<?php

declare(strict_types=1);

namespace App\Modules\Notifications\Console;

use Illuminate\Console\Command;
use PhpAmqpLib\Connection\AMQPStreamConnection;

/**
 * php artisan rabbitmq:topology
 *
 * ينشئ الطوابير المتينة (durable) وDLQ قبل تشغيل العامل.
 * الطوابير هنا بلا وسائط إضافية، مطابقة تماماً لما تعرّفه حزمة laravel-queue-rabbitmq،
 * فلا يحدث تعارض PRECONDITION_FAILED.
 */
final class SetupRabbitMqTopologyCommand extends Command
{
    protected $signature = 'rabbitmq:topology';

    protected $description = 'Declare durable RabbitMQ queues and the dead-letter exchange/queue.';

    public function handle(): int
    {
        $cfg = config('rabbitmq');

        $connection = new AMQPStreamConnection(
            $cfg['host'],
            (int) $cfg['port'],
            $cfg['user'],
            $cfg['password'],
            $cfg['vhost'],
        );

        try {
            $channel = $connection->channel();

            // Exchange من نوع direct للـ DLQ: name, type, passive, durable, auto_delete
            $channel->exchange_declare(
                $cfg['dead_letter_exchange'],
                 'direct',
                  false,
                  true,
                  false);

            // الطوابير العادية: name, passive, durable, exclusive, auto_delete
            foreach ($cfg['queues'] as $queue) {
                $channel->queue_declare($queue, false, true, false, false);
                $this->line("queue ready: {$queue}");
            }

            //Exchange bimd DLQ
            $channel->queue_declare($cfg['dead_letter_queue'], false, true, false, false);
            $channel->queue_bind($cfg['dead_letter_queue'], $cfg['dead_letter_exchange'], $cfg['dead_letter_routing_key']);
            $this->line("dead-letter ready: {$cfg['dead_letter_queue']}");

            $channel->close();
        } finally {
            $connection->close();
        }

        $this->info('RabbitMQ topology is ready.');

        return self::SUCCESS;
    }
}
