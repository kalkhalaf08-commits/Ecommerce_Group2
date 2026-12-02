<?php

declare(strict_types=1);

namespace App\Logging;

use Illuminate\Log\Logger;
use Monolog\Handler\FormattableHandlerInterface;


final class JsonLogTap
{
    public function __invoke(Logger $logger): void
    {
        $formatter = new JsonLogFormatter((string) config('logging.service', 'shop-app'));

        foreach ($logger->getLogger()->getHandlers() as $handler) {
            if ($handler instanceof FormattableHandlerInterface) {
                $handler->setFormatter($formatter);
            }
        }
    }
}
