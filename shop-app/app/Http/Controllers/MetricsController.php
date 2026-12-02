<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Metrics\HttpMetrics;
use Illuminate\Http\Response;

final class MetricsController
{
    public function __invoke(HttpMetrics $metrics): Response
    {
        return response($metrics->render(), 200, ['Content-Type' => 'text/plain; version=0.0.4; charset=utf-8']);
    }
}
