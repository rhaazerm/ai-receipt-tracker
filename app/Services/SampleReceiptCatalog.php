<?php

namespace App\Services;

class SampleReceiptCatalog
{
    /**
     * @return array<string, array<string, mixed>>
     */
    public static function all(): array
    {
        return [
            'coffee' => [
                'key' => 'coffee',
                'label' => 'Blue Bottle Coffee',
                'subtitle' => 'Meals & Dining · $25.56',
                'badge_color' => '#F97316',
                'path' => 'samples/receipt-coffee.png',
                'fallback_data' => [
                    'merchant_name' => 'Blue Bottle Coffee',
                    'transaction_date' => '2026-12-18',
                    'currency' => 'USD',
                    'subtotal' => 23.50,
                    'tax_amount' => 2.06,
                    'total_amount' => 25.56,
                    'suggested_category' => 'Meals & Dining',
                    'items' => [
                        ['item_name' => 'Gibraltar Espresso', 'quantity' => 2, 'unit_price' => 5.25, 'total_price' => 10.50],
                        ['item_name' => 'Oat Milk Matcha Latte', 'quantity' => 1, 'unit_price' => 6.50, 'total_price' => 6.50],
                        ['item_name' => 'Almond Croissant', 'quantity' => 1, 'unit_price' => 6.50, 'total_price' => 6.50],
                    ],
                ],
            ],
            'grocery' => [
                'key' => 'grocery',
                'label' => 'Whole Foods Market',
                'subtitle' => 'Groceries · $88.36',
                'badge_color' => '#10B981',
                'path' => 'samples/receipt-grocery.png',
                'fallback_data' => [
                    'merchant_name' => 'Whole Foods Market',
                    'transaction_date' => '2026-12-21',
                    'currency' => 'USD',
                    'subtotal' => 84.15,
                    'tax_amount' => 4.21,
                    'total_amount' => 88.36,
                    'suggested_category' => 'Groceries',
                    'items' => [
                        ['item_name' => 'Organic Honeycrisp Apples (3 lb)', 'quantity' => 1, 'unit_price' => 8.99, 'total_price' => 8.99],
                        ['item_name' => 'Wild Alaskan Salmon Fillets', 'quantity' => 2, 'unit_price' => 16.50, 'total_price' => 33.00],
                        ['item_name' => 'Artisan Sourdough Loaf', 'quantity' => 1, 'unit_price' => 6.49, 'total_price' => 6.49],
                        ['item_name' => 'Cold Brew Coffee Concentrate', 'quantity' => 2, 'unit_price' => 10.99, 'total_price' => 21.98],
                        ['item_name' => 'Organic Baby Spinach & Avocados', 'quantity' => 1, 'unit_price' => 13.69, 'total_price' => 13.69],
                    ],
                ],
            ],
            'hardware' => [
                'key' => 'hardware',
                'label' => 'Apple Store Fifth Ave',
                'subtitle' => 'Equipment & Hardware · $248.24',
                'badge_color' => '#8B5CF6',
                'path' => 'samples/receipt-hardware.png',
                'fallback_data' => [
                    'merchant_name' => 'Apple Store Fifth Avenue',
                    'transaction_date' => '2026-12-24',
                    'currency' => 'USD',
                    'subtotal' => 228.00,
                    'tax_amount' => 20.24,
                    'total_amount' => 248.24,
                    'suggested_category' => 'Equipment & Hardware',
                    'items' => [
                        ['item_name' => 'Magic Trackpad (USB-C)', 'quantity' => 1, 'unit_price' => 129.00, 'total_price' => 129.00],
                        ['item_name' => '96W USB-C Power Adapter', 'quantity' => 1, 'unit_price' => 79.00, 'total_price' => 79.00],
                        ['item_name' => 'USB-C Woven Charge Cable (2m)', 'quantity' => 1, 'unit_price' => 20.00, 'total_price' => 20.00],
                    ],
                ],
            ],
        ];
    }

    /**
     * @return array<string, mixed>|null
     */
    public static function find(string $key): ?array
    {
        return self::all()[$key] ?? null;
    }
}
