<?php

declare(strict_types=1);

namespace App\Metrics;

use Illuminate\Support\Facades\Redis;

final class HttpMetrics
{
    private const KEY = 'metrics:http';
    private const CONNECTION = 'default';
    private const METHODS = ['GET', 'POST', 'PUT', 'PATCH', 'DELETE', 'HEAD', 'OPTIONS'];

    public const BUCKETS = ['0.01', '0.025', '0.05', '0.1', '0.25', '0.5', '1', '2.5', '5', '10', '+Inf'];

    private readonly string $replica;

    public function __construct(?string $replica = null)
    {
        $this->replica = $replica ?? (gethostname() ?: 'unknown'); // container id = one value per replica
    }

    public function record(string $method, int $status, float $seconds): void
    {
        $method = in_array($method, self::METHODS, true) ? $method : 'OTHER'; // keeps label cardinality bounded
        $le = '+Inf';
        foreach (self::BUCKETS as $bound) {
            if ($bound !== '+Inf' && $seconds <= (float) $bound) {
                $le = $bound;
                break;
            }
        }
        $r = $this->replica;

        Redis::connection(self::CONNECTION)->pipeline(function ($pipe) use ($r, $method, $status, $le, $seconds): void {
            $pipe->hincrby(self::KEY, "req|$r|$method|$status", 1);
            $pipe->hincrby(self::KEY, "bkt|$r|$le", 1);
            $pipe->hincrby(self::KEY, "sum|$r", (int) round($seconds * 1_000_000));
            $pipe->hincrby(self::KEY, "cnt|$r", 1);
        });
    }

    public function render(): string
    {
        $requests = [];
        $buckets = [];
        $sumUs = [];
        $count = [];     

        foreach (Redis::connection(self::CONNECTION)->hgetall(self::KEY) ?: [] as $field => $value) {
            $p = explode('|', (string) $field);
            match ($p[0]) {
                'req' => $requests[$p[1]][$p[2]][$p[3]] = (int) $value,
                'bkt' => $buckets[$p[1]][$p[2]] = (int) $value,
                'sum' => $sumUs[$p[1]] = (int) $value,
                'cnt' => $count[$p[1]] = (int) $value,
                default => null,
            };
        }
        ksort($requests);

        $out = "# HELP http_requests_total Total HTTP requests handled, per replica, method and status code.\n"
            . "# TYPE http_requests_total counter\n";
        foreach ($requests as $replica => $methods) {
            ksort($methods);
            foreach ($methods as $method => $codes) {
                ksort($codes);
                foreach ($codes as $code => $n) {
                    $out .= "http_requests_total{replica=\"{$this->esc($replica)}\",method=\"$method\",code=\"$code\"} $n\n";
                }
            }
        }

        $out .= "# HELP http_request_duration_seconds HTTP response time in seconds, per replica.\n"
            . "# TYPE http_request_duration_seconds histogram\n";
        $replicas = array_keys($count);
        sort($replicas);
        foreach ($replicas as $replica) {
            $r = $this->esc((string) $replica);
            $cumulative = 0;
            foreach (self::BUCKETS as $le) {
                $cumulative += $buckets[$replica][$le] ?? 0; // Prometheus buckets are cumulative
                $out .= "http_request_duration_seconds_bucket{replica=\"$r\",le=\"$le\"} $cumulative\n";
            }
            $out .= "http_request_duration_seconds_sum{replica=\"$r\"} " . sprintf('%.6F', ($sumUs[$replica] ?? 0) / 1_000_000) . "\n";
            $out .= "http_request_duration_seconds_count{replica=\"$r\"} " . ($count[$replica] ?? 0) . "\n";
        }

        return $out;
    }

    private function esc(string $value): string
    {
        return str_replace(['\\', '"', "\n"], ['\\\\', '\\"', '\\n'], $value);
    }
}
