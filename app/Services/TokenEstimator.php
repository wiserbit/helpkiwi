<?php

namespace App\Services;

class TokenEstimator
{
    public function estimate(string $text): int
    {
        $trimmed = trim($text);
        if ($trimmed === '') {
            return 0;
        }

        return (int) ceil(mb_strlen($trimmed, 'UTF-8') / 4);
    }

    public function truncateToTokens(string $text, int $maxTokens): string
    {
        if ($maxTokens <= 0) {
            return '';
        }

        $maxChars = $maxTokens * 4;
        if (mb_strlen($text, 'UTF-8') <= $maxChars) {
            return $text;
        }

        return rtrim(mb_substr($text, 0, $maxChars, 'UTF-8'))."\n\n[Truncated]";
    }
}
