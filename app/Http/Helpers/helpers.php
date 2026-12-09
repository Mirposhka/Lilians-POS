<?php

use Carbon\Carbon;

function format_currency($amount): string
{
    return number_format((float) $amount, 0, '.', ',');
}

function number_to_words($number): string
{
    $number = (int) round((float) $number);

    if ($number < 0) {
        return 'Minus ' . number_to_words(abs($number));
    }

    if ($number === 0) {
        return 'Zero';
    }

    $ones = [
        '', 'One', 'Two', 'Three', 'Four', 'Five', 'Six', 'Seven', 'Eight', 'Nine', 'Ten',
        'Eleven', 'Twelve', 'Thirteen', 'Fourteen', 'Fifteen', 'Sixteen', 'Seventeen', 'Eighteen', 'Nineteen',
    ];
    $tens = ['', '', 'Twenty', 'Thirty', 'Forty', 'Fifty', 'Sixty', 'Seventy', 'Eighty', 'Ninety'];

    if ($number < 20) {
        return $ones[$number];
    }

    if ($number < 100) {
        $remainder = $number % 10;

        return trim($tens[(int) ($number / 10)] . ($remainder ? ' ' . $ones[$remainder] : ''));
    }

    if ($number < 1000) {
        $remainder = $number % 100;

        return trim($ones[(int) ($number / 100)] . ' Hundred' . ($remainder ? ' and ' . number_to_words($remainder) : ''));
    }

    $scales = [
        1000000000 => 'Billion',
        1000000 => 'Million',
        1000 => 'Thousand',
    ];

    foreach ($scales as $divisor => $label) {
        if ($number >= $divisor) {
            $quotient = (int) ($number / $divisor);
            $remainder = $number % $divisor;

            return trim(number_to_words($quotient) . ' ' . $label . ($remainder ? ' ' . number_to_words($remainder) : ''));
        }
    }

    return 'Number is too large';
}

function format_date($date, bool $showDay = true): string
{
    if (! $date) {
        return '';
    }

    $parsed = Carbon::parse($date);

    return $showDay ? $parsed->format('l, d F Y') : $parsed->format('d F Y');
}

function pad_zero($value, int $length = 6): string
{
    return str_pad((string) $value, $length, '0', STR_PAD_LEFT);
}
