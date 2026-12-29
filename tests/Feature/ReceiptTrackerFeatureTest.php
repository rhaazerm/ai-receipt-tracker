<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\Expense;
use App\Models\User;
use Database\Seeders\CategorySeeder;
use Database\Seeders\DemoExpenseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Storage;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class ReceiptTrackerFeatureTest extends TestCase
{
    use RefreshDatabase;

    public function test_one_click_demo_login_seeds_data_and_loads_dashboard(): void
    {
        $response = $this->post(route('demo.login'));

        $response->assertRedirect(route('dashboard'));
        $this->assertAuthenticated();

        $dashboard = $this->get(route('dashboard'));
        $dashboard->assertOk();
        $dashboard->assertSee('Expense Analytics');
        $dashboard->assertSee('Blue Bottle Coffee');
        $dashboard->assertSee('Whole Foods Market');
    }

    public function test_sample_receipt_scan_and_confirm_saves_expense_and_items_atomically(): void
    {
        $this->seed(CategorySeeder::class);
        $user = User::factory()->create();

        // Ensure GEMINI_API_KEY is blank to exercise transparent sample fallback
        config(['services.gemini.key' => '']);

        $scanResponse = $this->actingAs($user)->post(route('receipts.scan'), [
            'sample_key' => 'coffee',
        ]);

        $scanResponse->assertRedirect(route('receipts.review'));

        $reviewPage = $this->actingAs($user)->get(route('receipts.review'));
        $reviewPage->assertOk();
        $reviewPage->assertSee('Blue Bottle Coffee');
        $reviewPage->assertSee('Review &amp; Confirm Extracted Expense', false);

        $category = Category::where('name', 'Meals & Dining')->first();

        $storeResponse = $this->actingAs($user)->post(route('expenses.store'), [
            'merchant_name' => 'Blue Bottle Coffee',
            'transaction_date' => '2026-12-18',
            'category_id' => $category?->id,
            'currency' => 'USD',
            'subtotal' => 23.50,
            'tax_amount' => 2.06,
            'total_amount' => 25.56,
            'receipt_image_path' => 'samples/receipt-coffee.png',
            'notes' => 'Client catch-up',
            'items' => [
                ['item_name' => 'Gibraltar Espresso', 'quantity' => 2, 'unit_price' => 5.25, 'total_price' => 10.50],
                ['item_name' => 'Almond Croissant', 'quantity' => 2, 'unit_price' => 6.50, 'total_price' => 13.00],
            ],
        ]);

        $storeResponse->assertRedirect(route('dashboard'));

        $this->assertDatabaseHas('expenses', [
            'user_id' => $user->id,
            'merchant_name' => 'Blue Bottle Coffee',
            'total_amount' => 25.56,
        ]);

        $expense = Expense::where('user_id', $user->id)->firstOrFail();
        $this->assertCount(2, $expense->items);
    }

    public function test_custom_receipt_upload_calls_gemini_vision_api_and_parses_structured_json(): void
    {
        Storage::fake('public');
        $this->seed(CategorySeeder::class);
        $user = User::factory()->create();

        config([
            'services.gemini.key' => 'test-gemini-key',
            'services.gemini.model' => 'gemini-3.5-flash-lite',
        ]);

        Http::fake([
            'generativelanguage.googleapis.com/*' => Http::response([
                'candidates' => [
                    [
                        'content' => [
                            'parts' => [
                                [
                                    'text' => json_encode([
                                        'merchant_name' => 'Sweetgreen Downtown',
                                        'transaction_date' => '2026-12-27',
                                        'currency' => 'USD',
                                        'subtotal' => 18.00,
                                        'tax_amount' => 1.58,
                                        'total_amount' => 19.58,
                                        'suggested_category' => 'Meals & Dining',
                                        'items' => [
                                            [
                                                'item_name' => 'Harvest Bowl',
                                                'quantity' => 1,
                                                'unit_price' => 18.00,
                                                'total_price' => 18.00,
                                            ],
                                        ],
                                    ]),
                                ],
                            ],
                        ],
                    ],
                ],
            ], 200),
        ]);

        $fakeImage = UploadedFile::fake()->image('lunch-receipt.png', 400, 600);

        $response = $this->actingAs($user)->post(route('receipts.scan'), [
            'receipt_image' => $fakeImage,
        ]);

        $response->assertRedirect(route('receipts.review'));

        $pending = session('pending_receipt_scan');
        $this->assertIsArray($pending);
        $this->assertSame('gemini_live', $pending['mode']);
        $this->assertSame('Sweetgreen Downtown', $pending['extracted']['merchant_name']);
        $this->assertEquals(19.58, $pending['extracted']['total_amount']);
        $this->assertCount(1, $pending['extracted']['items']);
    }

    public function test_native_php_csv_export_streams_filtered_expenses(): void
    {
        $this->seed([CategorySeeder::class, DemoExpenseSeeder::class]);
        $demoUser = User::where('email', DemoExpenseSeeder::DEMO_EMAIL)->firstOrFail();

        $response = $this->actingAs($demoUser)->get(route('expenses.export.csv', [
            'search' => 'Whole Foods',
        ]));

        $response->assertOk();
        $response->assertHeader('content-type', 'text/csv; charset=UTF-8');

        $csv = $response->streamedContent();
        $this->assertStringContainsString('Whole Foods Market', $csv);
        $this->assertStringNotContainsString('Delta Air Lines', $csv);
    }

    public function test_sanctum_api_v1_endpoints_are_protected_and_functional(): void
    {
        Storage::fake('public');
        $this->seed([CategorySeeder::class, DemoExpenseSeeder::class]);
        $demoUser = User::where('email', DemoExpenseSeeder::DEMO_EMAIL)->firstOrFail();

        // Unauthenticated requests are rejected
        $this->getJson('/api/v1/expenses')->assertUnauthorized();
        $this->postJson('/api/v1/receipts/scan')->assertUnauthorized();

        // Token issuance works
        $tokenResponse = $this->postJson('/api/v1/auth/token', [
            'email' => DemoExpenseSeeder::DEMO_EMAIL,
            'password' => DemoExpenseSeeder::DEMO_PASSWORD,
            'device_name' => 'flutter-test',
        ]);
        $tokenResponse->assertOk()->assertJsonStructure(['token_type', 'access_token', 'user']);

        Sanctum::actingAs($demoUser);

        // GET /api/v1/expenses returns seeded expenses with category and items (supports merchant & item search)
        $listResponse = $this->getJson('/api/v1/expenses?search=Fifth%20Avenue');
        $listResponse->assertOk()
            ->assertJsonPath('data.0.merchant_name', 'Apple Store Fifth Avenue')
            ->assertJsonStructure(['data' => [['id', 'merchant_name', 'total_amount', 'category', 'items']]]);

        $itemSearchResponse = $this->getJson('/api/v1/expenses?search=Honeycrisp');
        $itemSearchResponse->assertOk()
            ->assertJsonPath('data.0.merchant_name', 'Whole Foods Market');

        // POST /api/v1/receipts/scan with mocked Gemini Vision + auto_save=1
        config(['services.gemini.key' => 'test-gemini-key']);
        Http::fake([
            'generativelanguage.googleapis.com/*' => Http::response([
                'candidates' => [[
                    'content' => [
                        'parts' => [[
                            'text' => json_encode([
                                'merchant_name' => 'Starbucks Reserve',
                                'transaction_date' => '2026-12-28',
                                'currency' => 'USD',
                                'subtotal' => 11.00,
                                'tax_amount' => 0.96,
                                'total_amount' => 11.96,
                                'suggested_category' => 'Meals & Dining',
                                'items' => [
                                    ['item_name' => 'Cold Brew Flight', 'quantity' => 1, 'unit_price' => 11.00, 'total_price' => 11.00],
                                ],
                            ]),
                        ]],
                    ],
                ]],
            ], 200),
        ]);

        $scanApiResponse = $this->postJson('/api/v1/receipts/scan', [
            'receipt_image' => UploadedFile::fake()->image('mobile-receipt.jpg', 300, 500),
            'auto_save' => true,
            'notes' => 'Uploaded from Flutter client',
        ]);

        $scanApiResponse->assertCreated()
            ->assertJsonPath('status', 'scanned')
            ->assertJsonPath('extracted.merchant_name', 'Starbucks Reserve')
            ->assertJsonPath('expense.merchant_name', 'Starbucks Reserve');
    }

    public function test_user_cannot_delete_another_users_expense(): void
    {
        $this->seed([CategorySeeder::class, DemoExpenseSeeder::class]);
        $demoUser = User::where('email', DemoExpenseSeeder::DEMO_EMAIL)->firstOrFail();
        $otherUser = User::factory()->create();
        $expense = $demoUser->expenses()->firstOrFail();

        $this->actingAs($otherUser)
            ->delete(route('expenses.destroy', $expense))
            ->assertForbidden();
    }
}
