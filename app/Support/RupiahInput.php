<?php

namespace App\Support;

class RupiahInput
{
    public static function normalize(mixed $amount): int|string|null
    {
        if (is_int($amount)) {
            return $amount;
        }
        if (! is_string($amount)) {
            return null;
        }
        if (preg_match('/^(?:[0-9]+|[1-9][0-9]{0,2}(?:\.[0-9]{3})+)$/D', $amount)) {
            return ltrim(str_replace('.', '', $amount), '0') ?: '0';
        }

        return $amount;
    }

    public static function costs(mixed $rows): mixed
    {
        if (! is_array($rows)) {
            return $rows;
        }
        foreach ($rows as &$row) {
            if (is_array($row) && array_key_exists('amount', $row)) {
                $row['amount'] = self::normalize($row['amount']);
            }
        }

        return $rows;
    }
}
