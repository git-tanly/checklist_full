<?php

namespace App\Services\Operational;

class ChecklistBuffetTemperatureEvaluator
{
    public const RESULT_OK = 'ok';

    public const RESULT_NOT_OK = 'not_ok';

    /** Suhu minimum food buffet agar dinyatakan OK (derajat Celcius). */
    public const MIN_TEMPERATURE = 60.0;

    public function evaluate(mixed $temperature): string
    {
        if ($temperature === null || $temperature === '' || ! is_numeric($temperature)) {
            return self::RESULT_NOT_OK;
        }

        return (float) $temperature >= self::MIN_TEMPERATURE
            ? self::RESULT_OK
            : self::RESULT_NOT_OK;
    }

    public function minTemperature(): float
    {
        return self::MIN_TEMPERATURE;
    }
}
