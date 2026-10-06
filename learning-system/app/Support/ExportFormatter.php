<?php

namespace App\Support;

use Carbon\Carbon;

/**
 * Приведение значений к виду, пригодному для выгрузки:
 * прочерк вместо пустоты и читаемые даты.
 */
class ExportFormatter
{
    public const EMPTY_VALUE = '—';

    /**
     * Пустое значение показываем прочерком, чтобы в таблице не было дыр.
     */
    public static function text(mixed $value): string
    {
        $text = trim((string) ($value ?? ''));

        return $text === '' ? self::EMPTY_VALUE : $text;
    }

    /**
     * Дата в формате ДД.ММ.ГГГГ.
     */
    public static function date(mixed $value): string
    {
        if ($value === null || $value === '') {
            return self::EMPTY_VALUE;
        }

        return Carbon::parse($value)->format('d.m.Y');
    }
}
