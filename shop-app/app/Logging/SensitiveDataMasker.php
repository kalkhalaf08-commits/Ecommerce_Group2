<?php

declare(strict_types=1);

namespace App\Logging;


final class SensitiveDataMasker
{
    public const MASK = '***REDACTED***';

    private const WORDS = 'password|passwd|pwd|token|secret|otp|authorization|cookie|api_?key|private_?key';

    /** @param mixed $value normalized log data (arrays / scalars) */
    public function mask(mixed $value, ?string $key = null): mixed
    {
        if ($key !== null && $this->isSensitiveKey($key)) {
            return self::MASK;
        }

        if (is_array($value)) {
            $masked = [];
            foreach ($value as $k => $v) {
                $masked[$k] = $this->mask($v, is_string($k) ? $k : null);
            }

            return $masked;
        }

        return is_string($value) ? $this->maskText($value) : $value;
    }

    public function isSensitiveKey(string $key): bool
    {
        $snake = strtolower((string) preg_replace('/(?<!^)[A-Z]/', '_$0', $key)); // accessToken -> access_token
        $snake = str_replace('-', '_', $snake);

        return preg_match('/(?:^|_)(?:' . self::WORDS . ')(?:$|_)/', $snake) === 1;
    }

    public function maskText(string $text): string
    {

        $pattern = '/(?<key>(?<![A-Za-z0-9])(?:[A-Za-z0-9]+[_-])*(?:' . self::WORDS . ')(?:[_-][A-Za-z0-9]+)*(?![A-Za-z0-9]))'
            . '(?<sep>["\']?\s*(?:=>|[:=])\s*)'
            . '(?<val>"(?:[^"\\\\]|\\\\.)*"|\'[^\']*\'|(?:(?:Bearer|Basic)\s+)?[^\s,&;}"\']+)/i';

        $text = preg_replace_callback($pattern, static function (array $m): string {
            $quote = $m['val'][0] === '"' || $m['val'][0] === "'" ? $m['val'][0] : '';

            return $m['key'] . $m['sep'] . $quote . self::MASK . $quote;
        }, $text) ?? $text;

        $text = preg_replace('/\bBearer\s+(?!\*\*\*REDACTED)[A-Za-z0-9\-._~+\/]+=*/i', 'Bearer ' . self::MASK, $text) ?? $text;

        return preg_replace('/\beyJ[A-Za-z0-9_-]+\.[A-Za-z0-9_-]+\.[A-Za-z0-9_-]*/', self::MASK, $text) ?? $text;
    }
}
