<?php

namespace Database\Seeders;

use App\Models\Category;
use App\Models\Expense;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;

class DemoExpenseSeeder extends Seeder
{
    public const DEMO_EMAIL = 'demo@receiptlens.ai';

    public const DEMO_PASSWORD = 'password';

    public function run(): void
    {
        $demoUser = User::updateOrCreate(
            ['email' => self::DEMO_EMAIL],
            [
                'name' => 'Alex Morgan',
                'password' => Hash::make(self::DEMO_PASSWORD),
                'email_verified_at' => now(),
            ]
        );

        // Avoid duplicating seeded expenses if re-seeded without migrate:fresh
        if ($demoUser->expenses()->count() > 0) {
            return;
        }

        $categories = Category::whereNull('user_id')->pluck('id', 'name');
        $today = Carbon::today();

        $expenses = [
            [
                'merchant_name' => 'Blue Bottle Coffee',
                'category' => 'Meals & Dining',
                'days_ago' => 1,
                'subtotal' => 23.50,
                'tax_amount' => 2.06,
                'total_amount' => 25.56,
                'receipt_image_path' => 'samples/receipt-coffee.png',
                'notes' => 'Client discovery coffee meeting in downtown San Francisco.',
                'items' => [
                    ['item_name' => 'Gibraltar Espresso', 'quantity' => 2, 'unit_price' => 5.25, 'total_price' => 10.50],
                    ['item_name' => 'Oat Milk Matcha Latte', 'quantity' => 1, 'unit_price' => 6.50, 'total_price' => 6.50],
                    ['item_name' => 'Almond Croissant', 'quantity' => 1, 'unit_price' => 6.50, 'total_price' => 6.50],
                ],
            ],
            [
                'merchant_name' => 'Whole Foods Market',
                'category' => 'Groceries',
                'days_ago' => 3,
                'subtotal' => 84.15,
                'tax_amount' => 4.21,
                'total_amount' => 88.36,
                'receipt_image_path' => 'samples/receipt-grocery.png',
                'notes' => 'Weekly remote home-office pantry & healthy snacks.',
                'items' => [
                    ['item_name' => 'Organic Honeycrisp Apples (3 lb)', 'quantity' => 1, 'unit_price' => 8.99, 'total_price' => 8.99],
                    ['item_name' => 'Wild Alaskan Salmon Fillets', 'quantity' => 2, 'unit_price' => 16.50, 'total_price' => 33.00],
                    ['item_name' => 'Artisan Sourdough Loaf', 'quantity' => 1, 'unit_price' => 6.49, 'total_price' => 6.49],
                    ['item_name' => 'Cold Brew Coffee Concentrate', 'quantity' => 2, 'unit_price' => 10.99, 'total_price' => 21.98],
                    ['item_name' => 'Organic Baby Spinach & Avocados', 'quantity' => 1, 'unit_price' => 13.69, 'total_price' => 13.69],
                ],
            ],
            [
                'merchant_name' => 'Apple Store Fifth Avenue',
                'category' => 'Equipment & Hardware',
                'days_ago' => 5,
                'subtotal' => 228.00,
                'tax_amount' => 20.24,
                'total_amount' => 248.24,
                'receipt_image_path' => 'samples/receipt-hardware.png',
                'notes' => 'Workstation peripherals for home office setup.',
                'items' => [
                    ['item_name' => 'Magic Trackpad (USB-C)', 'quantity' => 1, 'unit_price' => 129.00, 'total_price' => 129.00],
                    ['item_name' => '96W USB-C Power Adapter', 'quantity' => 1, 'unit_price' => 79.00, 'total_price' => 79.00],
                    ['item_name' => 'USB-C Woven Charge Cable (2m)', 'quantity' => 1, 'unit_price' => 20.00, 'total_price' => 20.00],
                ],
            ],
            [
                'merchant_name' => 'Amazon Web Services',
                'category' => 'Software & SaaS',
                'days_ago' => 6,
                'subtotal' => 142.80,
                'tax_amount' => 0.00,
                'total_amount' => 142.80,
                'receipt_image_path' => null,
                'notes' => 'Monthly production EC2, RDS, and S3 infrastructure billing.',
                'items' => [
                    ['item_name' => 'Amazon RDS MySQL (db.t4g.medium)', 'quantity' => 1, 'unit_price' => 74.50, 'total_price' => 74.50],
                    ['item_name' => 'Amazon EC2 Compute Usage', 'quantity' => 1, 'unit_price' => 54.30, 'total_price' => 54.30],
                    ['item_name' => 'Amazon S3 Storage & CloudFront', 'quantity' => 1, 'unit_price' => 14.00, 'total_price' => 14.00],
                ],
            ],
            [
                'merchant_name' => 'Uber Technologies',
                'category' => 'Travel & Transport',
                'days_ago' => 8,
                'subtotal' => 46.20,
                'tax_amount' => 3.70,
                'total_amount' => 49.90,
                'receipt_image_path' => null,
                'notes' => 'Airport transfer from SFO Terminal 2 to hotel.',
                'items' => [
                    ['item_name' => 'Uber Comfort Airport Ride (SFO -> Downtown)', 'quantity' => 1, 'unit_price' => 46.20, 'total_price' => 46.20],
                ],
            ],
            [
                'merchant_name' => 'Sweetgreen',
                'category' => 'Meals & Dining',
                'days_ago' => 9,
                'subtotal' => 34.80,
                'tax_amount' => 3.05,
                'total_amount' => 37.85,
                'receipt_image_path' => null,
                'notes' => 'Working lunch with product designer.',
                'items' => [
                    ['item_name' => 'Harvest Bowl', 'quantity' => 1, 'unit_price' => 16.95, 'total_price' => 16.95],
                    ['item_name' => 'Crispy Rice Bowl', 'quantity' => 1, 'unit_price' => 17.85, 'total_price' => 17.85],
                ],
            ],
            [
                'merchant_name' => 'Figma Inc.',
                'category' => 'Software & SaaS',
                'days_ago' => 12,
                'subtotal' => 45.00,
                'tax_amount' => 0.00,
                'total_amount' => 45.00,
                'receipt_image_path' => null,
                'notes' => 'Figma Professional seats (3 editors).',
                'items' => [
                    ['item_name' => 'Figma Professional Editor Seat', 'quantity' => 3, 'unit_price' => 15.00, 'total_price' => 45.00],
                ],
            ],
            [
                'merchant_name' => 'Staples Business Depot',
                'category' => 'Office Supplies',
                'days_ago' => 14,
                'subtotal' => 61.40,
                'tax_amount' => 5.37,
                'total_amount' => 66.77,
                'receipt_image_path' => null,
                'notes' => 'Desk notebook, ergonomic wrist rest, and whiteboard markers.',
                'items' => [
                    ['item_name' => 'Moleskine Classic Hardcover Notebook', 'quantity' => 2, 'unit_price' => 21.95, 'total_price' => 43.90],
                    ['item_name' => 'Expo Dry-Erase Marker Set (8-Pack)', 'quantity' => 1, 'unit_price' => 17.50, 'total_price' => 17.50],
                ],
            ],
            [
                'merchant_name' => 'Comcast Xfinity Business',
                'category' => 'Utilities & Internet',
                'days_ago' => 17,
                'subtotal' => 89.99,
                'tax_amount' => 4.50,
                'total_amount' => 94.49,
                'receipt_image_path' => null,
                'notes' => 'Gigabit fiber internet monthly statement.',
                'items' => [
                    ['item_name' => 'Business Gigabit Fiber Plan', 'quantity' => 1, 'unit_price' => 89.99, 'total_price' => 89.99],
                ],
            ],
            [
                'merchant_name' => 'Delta Air Lines',
                'category' => 'Travel & Transport',
                'days_ago' => 21,
                'subtotal' => 318.00,
                'tax_amount' => 41.20,
                'total_amount' => 359.20,
                'receipt_image_path' => null,
                'notes' => 'Round-trip flight for SaaS engineering conference in Austin.',
                'items' => [
                    ['item_name' => 'Main Cabin Round-Trip Ticket (SFO <-> AUS)', 'quantity' => 1, 'unit_price' => 318.00, 'total_price' => 318.00],
                ],
            ],
            [
                'merchant_name' => 'GitHub, Inc.',
                'category' => 'Software & SaaS',
                'days_ago' => 24,
                'subtotal' => 39.00,
                'tax_amount' => 0.00,
                'total_amount' => 39.00,
                'receipt_image_path' => null,
                'notes' => 'GitHub Copilot Business + Actions minutes.',
                'items' => [
                    ['item_name' => 'GitHub Copilot Pro & Team Plan', 'quantity' => 1, 'unit_price' => 39.00, 'total_price' => 39.00],
                ],
            ],
            [
                'merchant_name' => 'Trader Joe\'s',
                'category' => 'Groceries',
                'days_ago' => 29,
                'subtotal' => 58.65,
                'tax_amount' => 2.15,
                'total_amount' => 60.80,
                'receipt_image_path' => null,
                'notes' => 'Groceries and pantry staples.',
                'items' => [
                    ['item_name' => 'Organic Free-Range Eggs (Dozen)', 'quantity' => 2, 'unit_price' => 5.49, 'total_price' => 10.98],
                    ['item_name' => 'Extra Virgin Olive Oil', 'quantity' => 1, 'unit_price' => 11.99, 'total_price' => 11.99],
                    ['item_name' => 'Roasted Almonds & Trail Mix', 'quantity' => 3, 'unit_price' => 7.49, 'total_price' => 22.47],
                    ['item_name' => 'Sparkling Mineral Water (12-Pack)', 'quantity' => 2, 'unit_price' => 6.60, 'total_price' => 13.21],
                ],
            ],
            [
                'merchant_name' => 'WeWork On Demand',
                'category' => 'Office Supplies',
                'days_ago' => 35,
                'subtotal' => 78.00,
                'tax_amount' => 6.24,
                'total_amount' => 84.24,
                'receipt_image_path' => null,
                'notes' => 'Two day-passes for private conference room sprint review.',
                'items' => [
                    ['item_name' => 'WeWork Day Pass + Conference Room Credit', 'quantity' => 2, 'unit_price' => 39.00, 'total_price' => 78.00],
                ],
            ],
            [
                'merchant_name' => 'Shake Shack',
                'category' => 'Meals & Dining',
                'days_ago' => 42,
                'subtotal' => 28.45,
                'tax_amount' => 2.52,
                'total_amount' => 30.97,
                'receipt_image_path' => null,
                'notes' => 'Quick team dinner after production release.',
                'items' => [
                    ['item_name' => 'ShackBurger Double', 'quantity' => 2, 'unit_price' => 10.29, 'total_price' => 20.58],
                    ['item_name' => 'Crinkle Cut Fries', 'quantity' => 2, 'unit_price' => 3.94, 'total_price' => 7.87],
                ],
            ],
            [
                'merchant_name' => 'Best Buy Electronics',
                'category' => 'Equipment & Hardware',
                'days_ago' => 50,
                'subtotal' => 169.99,
                'tax_amount' => 14.87,
                'total_amount' => 184.86,
                'receipt_image_path' => null,
                'notes' => '4K webcam and desk tripod for client demos.',
                'items' => [
                    ['item_name' => 'Logitech Brio 4K Pro Webcam', 'quantity' => 1, 'unit_price' => 169.99, 'total_price' => 169.99],
                ],
            ],
        ];

        DB::transaction(function () use ($demoUser, $categories, $today, $expenses) {
            foreach ($expenses as $entry) {
                $expense = Expense::create([
                    'user_id' => $demoUser->id,
                    'category_id' => $categories[$entry['category']] ?? null,
                    'merchant_name' => $entry['merchant_name'],
                    'transaction_date' => $today->copy()->subDays($entry['days_ago'])->toDateString(),
                    'subtotal' => $entry['subtotal'],
                    'tax_amount' => $entry['tax_amount'],
                    'total_amount' => $entry['total_amount'],
                    'currency' => 'USD',
                    'receipt_image_path' => $entry['receipt_image_path'],
                    'notes' => $entry['notes'],
                    'ai_raw_response' => [
                        'source' => 'seeded_demo',
                        'confidence' => 0.98,
                        'suggested_category' => $entry['category'],
                    ],
                ]);

                foreach ($entry['items'] as $item) {
                    $expense->items()->create($item);
                }
            }
        });
    }
}
