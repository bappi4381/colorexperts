<?php

namespace App\Support;

class PricingBulkPaste
{
    /**
     * Parse lines like "Label\t1.99", "Label - $1.99", or "Label|$1.99".
     *
     * @return list<array{label: string, price: string}>
     */
    public static function parse(string $raw): array
    {
        $lines = preg_split('/\r\n|\r|\n/', $raw) ?: [];
        $items = [];

        foreach ($lines as $line) {
            $line = trim($line);

            if ($line === '') {
                continue;
            }

            if (str_contains($line, "\t")) {
                [$label, $price] = array_pad(explode("\t", $line, 2), 2, '');
            } elseif (preg_match('/^(.+?)\s*[-–|]\s*\$?\s*([0-9]+(?:\.[0-9]+)?)\s*$/u', $line, $matches) === 1) {
                $label = $matches[1];
                $price = $matches[2];
            } else {
                continue;
            }

            $label = trim((string) $label);
            $price = trim((string) preg_replace('/[^0-9.]/', '', (string) $price));

            if ($label === '' || $price === '' || ! is_numeric($price)) {
                continue;
            }

            $items[] = [
                'label' => $label,
                'price' => number_format((float) $price, 2, '.', ''),
            ];
        }

        return $items;
    }
}
