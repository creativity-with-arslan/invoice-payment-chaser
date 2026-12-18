<?php

namespace App\Services;

class InvoiceCalculator
{
    public function calculate(
        array $items,
        int $discountTotal = 0
    ): array {
        if ($discountTotal < 0) {
            throw new \InvalidArgumentException(
                'Discount cannot be negative.'
            );
        }

        $calculatedItems = [];
        $subtotal = 0;
        $taxTotal = 0;

        foreach ($items as $item) {
            $quantity = $this->toScaledInteger(
                (string) ($item['quantity'] ?? '1'),
                3
            );

            $unitPrice = (int) ($item['unit_price'] ?? 0);

            $taxRate = $this->toScaledInteger(
                (string) ($item['tax_rate'] ?? '0'),
                4
            );

            if ($quantity <= 0 || $unitPrice < 0 || $taxRate < 0) {
                throw new \InvalidArgumentException(
                    'Invalid invoice item values.'
                );
            }

            // Quantity uses a scale of 1,000.
            $lineTotal = intdiv(
                ($quantity * $unitPrice) + 500,
                1000
            );

            // Tax rate is a percentage with four decimal places.
            // 15.0000% is represented as 150000.
            $lineTax = intdiv(
                ($lineTotal * $taxRate) + 500000,
                1000000
            );

            $subtotal += $lineTotal;
            $taxTotal += $lineTax;

            $calculatedItems[] = [
                'description' => $item['description'],
                'quantity' => $item['quantity'],
                'unit_price' => $unitPrice,
                'tax_rate' => $item['tax_rate'] ?? 0,
                'line_total' => $lineTotal,
            ];
        }

        if ($discountTotal > ($subtotal + $taxTotal)) {
            throw new \InvalidArgumentException(
                'Discount cannot exceed the invoice amount.'
            );
        }

        return [
            'items' => $calculatedItems,
            'subtotal' => $subtotal,
            'tax_total' => $taxTotal,
            'discount_total' => $discountTotal,
            'total' => $subtotal + $taxTotal - $discountTotal,
        ];
    }

    private function toScaledInteger(
        string $value,
        int $scale
    ): int {
        if (! preg_match('/^\d+(?:\.\d+)?$/', $value)) {
            throw new \InvalidArgumentException(
                'Invalid decimal value.'
            );
        }

        [$whole, $fraction] = array_pad(
            explode('.', $value, 2),
            2,
            ''
        );

        if (strlen($fraction) > $scale) {
            throw new \InvalidArgumentException(
                'Too many decimal places.'
            );
        }

        $fraction = str_pad($fraction, $scale, '0');

        return ((int) $whole * (10 ** $scale))
            + (int) $fraction;
    }
}
