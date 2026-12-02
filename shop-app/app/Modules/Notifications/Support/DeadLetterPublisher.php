<?php

declare(strict_types=1);

namespace App\Modules\Notifications\Support;

use PhpAmqpLib\Connection\AMQPStreamConnection;
use PhpAmqpLib\Message\AMQPMessage;
use PhpAmqpLib\Wire\AMQPTable;

/**
 * ناشر الـ DLQ: يرسل الرسالة الفاشلة نهائياً إلى Exchange "shop.dlx" ليستقرّ في طابور "notifications.dlq".
 *
 * لماذا لا نعتمد على آلية RabbitMQ التلقائية؟
 * لأن Laravel يسجّل الفشل في جدول failed_jobs ثم يؤكد استلام الرسالة (ACK)، فتختفي من الطابور الأصلي.
 * لذلك ننشرها بأنفسنا إلى DLQ قبل أن نعدّها "معالجة"، وهكذا لا تضيع أبداً.
 */
final class DeadLetterPublisher
{
    public function publish(string $body, string $reason): void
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

            $channel->confirm_select();

            $message = new AMQPMessage($body, [
                'content_type' => 'application/json',
                'delivery_mode' => AMQPMessage::DELIVERY_MODE_PERSISTENT, //
                'application_headers' => new AMQPTable([
                    'x-failure-reason' => mb_substr($reason, 0, 500),
                ]),
            ]);

            $channel->basic_publish($message, $cfg['dead_letter_exchange'], $cfg['dead_letter_routing_key'], true);
            $channel->wait_for_pending_acks(5); // انتظار تأكيد النشر
            $channel->close();
        } finally {
            $connection->close();
        }
    }
}
