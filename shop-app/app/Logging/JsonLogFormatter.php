<?php

declare(strict_types=1);

namespace App\Logging;

use Monolog\Formatter\JsonFormatter;
use Monolog\LogRecord;


final class JsonLogFormatter extends JsonFormatter
{
    public function __construct(
        private readonly string $service,
        private readonly SensitiveDataMasker $masker = new SensitiveDataMasker(),
    ) {
        parent::__construct(self::BATCH_MODE_NEWLINES, true, true, true);
    }

    protected function normalizeRecord(LogRecord $record): array
    {
        $normalized = parent::normalizeRecord($record);

        $extra = (array) ($normalized['extra'] ?? []);
        $correlationId = $extra['correlation_id'] ?? null;
        unset($extra['correlation_id']);

        $entry = [
            'timestamp' => $record->datetime->format('Y-m-d\TH:i:s.vP'),
            'level' => $normalized['level_name'],
            'service' => $this->service,
            'instance' => gethostname() ?: 'unknown', 
            'correlation_id' => $correlationId,
            'channel' => $normalized['channel'],
            'message' => $normalized['message'],
        ];

        if (! empty($normalized['context'])) {
            $entry['context'] = $normalized['context'];
        }
        if ($extra !== []) {
            $entry['extra'] = $extra;
        }

        return $this->masker->mask($entry);
    }
}
