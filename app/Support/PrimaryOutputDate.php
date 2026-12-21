<?php

namespace App\Support;

use Carbon\CarbonImmutable;

final class PrimaryOutputDate
{
    private const THAI_MONTHS = [
        'มกราคม' => 1, 'ม.ค.' => 1, 'ม.ค' => 1,
        'กุมภาพันธ์' => 2, 'ก.พ.' => 2, 'ก.พ' => 2,
        'มีนาคม' => 3, 'มี.ค.' => 3, 'มี.ค' => 3,
        'เมษายน' => 4, 'เม.ย.' => 4, 'เม.ย' => 4,
        'พฤษภาคม' => 5, 'พ.ค.' => 5, 'พ.ค' => 5,
        'มิถุนายน' => 6, 'มิ.ย.' => 6, 'มิ.ย' => 6,
        'กรกฎาคม' => 7, 'ก.ค.' => 7, 'ก.ค' => 7,
        'สิงหาคม' => 8, 'ส.ค.' => 8, 'ส.ค' => 8,
        'กันยายน' => 9, 'ก.ย.' => 9, 'ก.ย' => 9,
        'ตุลาคม' => 10, 'ต.ค.' => 10, 'ต.ค' => 10,
        'พฤศจิกายน' => 11, 'พ.ย.' => 11, 'พ.ย' => 11,
        'ธันวาคม' => 12, 'ธ.ค.' => 12, 'ธ.ค' => 12,
    ];

    public static function parse(?string $raw): ?CarbonImmutable
    {
        $value = strtr(trim((string) $raw), [
            '๐' => '0', '๑' => '1', '๒' => '2', '๓' => '3', '๔' => '4',
            '๕' => '5', '๖' => '6', '๗' => '7', '๘' => '8', '๙' => '9',
        ]);

        if (preg_match('~^(\d{1,2})([-/])(\d{1,2})\2(\d{4})$~', $value, $parts)) {
            [, $day, , $month, $year] = $parts;
        } elseif (preg_match('~^(\d{4})([-/])(\d{1,2})\2(\d{1,2})(?:[ T](?:[01]\d|2[0-3]):[0-5]\d:[0-5]\d)?$~', $value, $parts)) {
            [, $year, , $month, $day] = $parts;
        } elseif (preg_match('~^(\d{1,2})\s+(\S+)\s+(\d{4})$~u', $value, $parts)) {
            [, $day, $name, $year] = $parts;
            $month = self::THAI_MONTHS[$name] ?? 0;
        } else {
            return null;
        }

        $year = (int) $year;
        if ($year > 2400) {
            $year -= 543;
        }
        if (! checkdate((int) $month, (int) $day, $year)) {
            return null;
        }

        return CarbonImmutable::create($year, (int) $month, (int) $day, 0, 0, 0, 'Asia/Bangkok');
    }

    public static function format(?CarbonImmutable $date): string
    {
        if ($date === null) {
            return '—';
        }

        $local = $date->setTimezone('Asia/Bangkok')->locale('th');

        return $local->translatedFormat('j M').' '.($local->year + 543);
    }
}
