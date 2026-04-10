<?php

declare(strict_types=1);

namespace Bnussbau\TrmnlLiquid\Liquid\Support;

final class UnparseableTimeException extends \InvalidArgumentException
{
    public static function forValue(mixed $value): self
    {
        $display = is_scalar($value) || $value === null ? (string) $value : '';

        return new self('no time information in "'.$display.'"');
    }

    public function liquidError(): string
    {
        return 'Liquid error: '.$this->getMessage();
    }
}
