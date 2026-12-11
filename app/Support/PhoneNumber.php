<?php

namespace App\Support;

class PhoneNumber
{
    /**
     * Normalize raw Indonesian/international phone inputs (e.g. 0812..., 812..., +62 812...) into 62812... digits.
     */
    public static function normalize(string $phone): string
    {
        $digits = preg_replace('/[^0-9]/', '', $phone);

        if (str_starts_with($digits, '0')) {
            return '62' . substr($digits, 1);
        }

        if (str_starts_with($digits, '8')) {
            return '62' . $digits;
        }

        return $digits;
    }

    /**
     * Build search variants so queries using 08... or +628... match stored 628... numbers.
     *
     * @return list<string>
     */
    public static function searchVariants(string $search): array
    {
        $digits = preg_replace('/[^0-9]/', '', $search);
        if ($digits === '') {
            return [];
        }

        $variants = [$digits];
        if (str_starts_with($digits, '0')) {
            $variants[] = '62' . substr($digits, 1);
        }

        return array_values(array_unique($variants));
    }
}
