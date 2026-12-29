<?php

namespace App\Services;

use App\Exceptions\ReceiptScanException;
use App\Models\Category;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Throwable;

class ReceiptScannerService
{
    /**
     * Scan an uploaded receipt image using Gemini Vision API.
     *
     * @param  array<int, string>  $availableCategories
     * @return array{
     *     extracted: array<string, mixed>,
     *     raw_response: array<string, mixed>,
     *     mode: string
     * }
     */
    public function scanUploadedFile(UploadedFile $file, array $availableCategories = []): array
    {
        $realPath = $file->getRealPath();
        if (! $realPath || ! is_readable($realPath)) {
            throw new ReceiptScanException('Unable to read the uploaded receipt image.');
        }

        $mimeType = $file->getMimeType() ?: 'image/jpeg';

        return $this->scanFilePath($realPath, $mimeType, $availableCategories);
    }

    /**
     * Scan a built-in sample receipt. Uses live Gemini Vision when GEMINI_API_KEY is configured,
     * or falls back transparently to sample demo extraction so evaluators can test end-to-end.
     *
     * @param  array<int, string>  $availableCategories
     * @return array{
     *     extracted: array<string, mixed>,
     *     raw_response: array<string, mixed>,
     *     mode: string
     * }
     */
    public function scanSample(string $sampleKey, array $availableCategories = []): array
    {
        $sample = SampleReceiptCatalog::find($sampleKey);
        if (! $sample) {
            throw new ReceiptScanException('The selected sample receipt was not found.');
        }

        $fullPath = public_path($sample['path']);
        if (! is_file($fullPath)) {
            throw new ReceiptScanException('Sample receipt image is missing on disk.');
        }

        $apiKey = (string) config('services.gemini.key');

        if ($apiKey !== '') {
            try {
                return $this->scanFilePath($fullPath, 'image/png', $availableCategories);
            } catch (ReceiptScanException $e) {
                Log::warning('Live Gemini scan failed on sample receipt; falling back to demo data.', [
                    'sample' => $sampleKey,
                    'error' => $e->getMessage(),
                ]);
            }
        }

        $normalized = $this->normalizeExtractedData($sample['fallback_data']);

        return [
            'extracted' => $normalized,
            'raw_response' => [
                'mode' => 'demo_fallback',
                'sample_key' => $sampleKey,
                'note' => 'Set GEMINI_API_KEY in .env to run live Gemini Vision extraction.',
                'parsed' => $normalized,
            ],
            'mode' => 'demo_fallback',
        ];
    }

    /**
     * Core Gemini Vision extraction from an image path on disk.
     *
     * @param  array<int, string>  $availableCategories
     * @return array{
     *     extracted: array<string, mixed>,
     *     raw_response: array<string, mixed>,
     *     mode: string
     * }
     */
    public function scanFilePath(string $filePath, string $mimeType, array $availableCategories = []): array
    {
        $apiKey = (string) config('services.gemini.key');
        if ($apiKey === '') {
            throw new ReceiptScanException(
                'Gemini API key is not configured. Please add GEMINI_API_KEY to your .env file to scan custom receipts, or try one of the built-in sample receipts.'
            );
        }

        $contents = @file_get_contents($filePath);
        if ($contents === false || $contents === '') {
            throw new ReceiptScanException('Could not read receipt image bytes.');
        }

        $base64Image = base64_encode($contents);
        $categories = ! empty($availableCategories)
            ? $availableCategories
            : Category::whereNull('user_id')->pluck('name')->all();

        $prompt = $this->buildPrompt($categories);
        $rawModel = trim((string) config('services.gemini.model', 'gemini-3.5-flash-lite'));
        $model = str_starts_with($rawModel, 'models/') ? substr($rawModel, 7) : $rawModel;
        $baseUrl = rtrim((string) config('services.gemini.base_url', 'https://generativelanguage.googleapis.com/v1beta'), '/');
        $endpoint = "{$baseUrl}/models/{$model}:generateContent";

        try {
            $response = Http::timeout(45)
                ->acceptJson()
                ->withQueryParameters(['key' => $apiKey])
                ->post($endpoint, [
                    'contents' => [
                        [
                            'parts' => [
                                ['text' => $prompt],
                                [
                                    'inline_data' => [
                                        'mime_type' => $mimeType,
                                        'data' => $base64Image,
                                    ],
                                ],
                            ],
                        ],
                    ],
                    'generationConfig' => [
                        'temperature' => 0.1,
                        'responseMimeType' => 'application/json',
                    ],
                ]);
        } catch (Throwable $e) {
            Log::error('Gemini API HTTP connection error', ['message' => $e->getMessage()]);
            throw new ReceiptScanException('Unable to reach the Gemini Vision API. Please verify your internet connection and try again.');
        }

        if ($response->failed()) {
            $status = $response->status();
            $apiError = $response->json('error.message') ?? 'Unexpected API error';
            Log::error('Gemini API returned non-2xx status', [
                'status' => $status,
                'error' => $apiError,
            ]);

            if ($status === 401 || $status === 403) {
                throw new ReceiptScanException('Gemini API authentication failed. Please check your GEMINI_API_KEY in .env.');
            }

            if ($status === 429) {
                throw new ReceiptScanException('Gemini API rate limit exceeded. Please wait a moment and try again.');
            }

            throw new ReceiptScanException("Gemini Vision API error ({$status}): {$apiError}");
        }

        $rawPayload = $response->json();
        $rawText = data_get($rawPayload, 'candidates.0.content.parts.0.text');

        if (! is_string($rawText) || trim($rawText) === '') {
            Log::warning('Gemini API returned empty text candidate', ['response' => $rawPayload]);
            throw new ReceiptScanException('The AI model could not extract readable text from this image. Please try a clearer receipt photo.');
        }

        $decoded = $this->decodeJsonSafely($rawText);
        if (! is_array($decoded)) {
            Log::warning('Failed to decode Gemini JSON response', ['raw_text' => $rawText]);
            throw new ReceiptScanException('The AI returned an unreadable structure. Please retry scanning the receipt.');
        }

        return [
            'extracted' => $this->normalizeExtractedData($decoded),
            'raw_response' => is_array($rawPayload) ? $rawPayload : ['raw_text' => $rawText],
            'mode' => 'gemini_live',
        ];
    }

    /**
     * Resolve suggested category name to a valid category ID for the user.
     */
    public function resolveCategoryId(?string $suggestedCategory, int $userId): ?int
    {
        $categories = Category::accessibleBy($userId)->get();
        if ($categories->isEmpty()) {
            return null;
        }

        if ($suggestedCategory) {
            $needle = strtolower(trim($suggestedCategory));

            $exact = $categories->first(fn (Category $cat) => strtolower($cat->name) === $needle);
            if ($exact) {
                return $exact->id;
            }

            $partial = $categories->first(fn (Category $cat) => str_contains(strtolower($cat->name), $needle)
                || str_contains($needle, strtolower($cat->name)));
            if ($partial) {
                return $partial->id;
            }
        }

        $misc = $categories->first(fn (Category $cat) => strtolower($cat->name) === 'miscellaneous');

        return $misc?->id ?? $categories->first()->id;
    }

    /**
     * @param  array<int, string>  $categories
     */
    protected function buildPrompt(array $categories): string
    {
        $categoryList = ! empty($categories)
            ? implode(', ', $categories)
            : 'Meals & Dining, Groceries, Software & SaaS, Travel & Transport, Office Supplies, Equipment & Hardware, Utilities & Internet, Miscellaneous';

        return <<<PROMPT
You are a precision financial receipt OCR and structured expense extraction engine.
Analyze the attached receipt image and return ONLY a single valid JSON object matching this exact schema:

{
  "merchant_name": "string (store or vendor name, e.g. 'Whole Foods Market')",
  "transaction_date": "string in YYYY-MM-DD format (if unreadable, use today's date)",
  "currency": "string 3-letter ISO 4217 code (default 'USD')",
  "subtotal": 0.00,
  "tax_amount": 0.00,
  "total_amount": 0.00,
  "suggested_category": "string (pick the single best match from: {$categoryList})",
  "items": [
    {
      "item_name": "string",
      "quantity": 1,
      "unit_price": 0.00,
      "total_price": 0.00
    }
  ]
}

Strict rules:
- Output ONLY raw JSON without markdown code fences or commentary.
- All monetary values and quantities must be numbers (not currency-formatted strings).
- If subtotal is omitted on the receipt, compute subtotal = total_amount - tax_amount.
- If no individual line items are clearly visible, return at least one summary item with the merchant description and total_amount.
- Choose suggested_category strictly from the provided category list.
PROMPT;
    }

    /**
     * @return array<string, mixed>|null
     */
    protected function decodeJsonSafely(string $text): ?array
    {
        $clean = trim($text);
        if (str_starts_with($clean, '```')) {
            $clean = preg_replace('/^```(?:json)?\s*/i', '', $clean) ?? $clean;
            $clean = preg_replace('/\s*```$/', '', $clean) ?? $clean;
        }

        $decoded = json_decode(trim($clean), true);
        if (json_last_error() === JSON_ERROR_NONE && is_array($decoded)) {
            return $decoded;
        }

        // Fallback: locate the first JSON object block
        if (preg_match('/\{.*\}/s', $clean, $matches)) {
            $decoded = json_decode($matches[0], true);
            if (json_last_error() === JSON_ERROR_NONE && is_array($decoded)) {
                return $decoded;
            }
        }

        return null;
    }

    /**
     * @param  array<string, mixed>  $data
     * @return array<string, mixed>
     */
    protected function normalizeExtractedData(array $data): array
    {
        $merchant = trim((string) ($data['merchant_name'] ?? 'Unknown Merchant'));
        if ($merchant === '') {
            $merchant = 'Unknown Merchant';
        }

        $date = $this->normalizeDate($data['transaction_date'] ?? null);
        $currency = strtoupper(substr(trim((string) ($data['currency'] ?? 'USD')), 0, 3));
        if (strlen($currency) !== 3) {
            $currency = 'USD';
        }

        $rawItems = is_array($data['items'] ?? null) ? $data['items'] : [];
        $items = [];

        foreach ($rawItems as $item) {
            if (! is_array($item)) {
                continue;
            }
            $name = trim((string) ($item['item_name'] ?? ''));
            if ($name === '') {
                continue;
            }

            $qty = max(0.01, round((float) ($item['quantity'] ?? 1), 2));
            $unitPrice = max(0, round((float) ($item['unit_price'] ?? 0), 2));
            $totalPrice = isset($item['total_price'])
                ? max(0, round((float) $item['total_price'], 2))
                : round($qty * $unitPrice, 2);

            if ($unitPrice == 0.0 && $totalPrice > 0) {
                $unitPrice = round($totalPrice / $qty, 2);
            }

            $items[] = [
                'item_name' => $name,
                'quantity' => $qty,
                'unit_price' => $unitPrice,
                'total_price' => $totalPrice,
            ];
        }

        $itemsSum = round(array_sum(array_column($items, 'total_price')), 2);
        $subtotal = isset($data['subtotal']) ? max(0, round((float) $data['subtotal'], 2)) : $itemsSum;
        $tax = isset($data['tax_amount']) ? max(0, round((float) $data['tax_amount'], 2)) : 0.0;
        $total = isset($data['total_amount']) ? max(0, round((float) $data['total_amount'], 2)) : round($subtotal + $tax, 2);

        if ($subtotal == 0.0 && $total > 0) {
            $subtotal = max(0, round($total - $tax, 2));
        }

        if ($total == 0.0 && ($subtotal > 0 || $tax > 0)) {
            $total = round($subtotal + $tax, 2);
        }

        if (empty($items)) {
            $items[] = [
                'item_name' => $merchant.' Purchase',
                'quantity' => 1.0,
                'unit_price' => $subtotal > 0 ? $subtotal : $total,
                'total_price' => $subtotal > 0 ? $subtotal : $total,
            ];
        }

        return [
            'merchant_name' => $merchant,
            'transaction_date' => $date,
            'currency' => $currency,
            'subtotal' => $subtotal,
            'tax_amount' => $tax,
            'total_amount' => $total,
            'suggested_category' => trim((string) ($data['suggested_category'] ?? 'Miscellaneous')),
            'items' => $items,
        ];
    }

    protected function normalizeDate(mixed $value): string
    {
        if (is_string($value) && trim($value) !== '') {
            try {
                return Carbon::parse($value)->toDateString();
            } catch (Throwable) {
                // Fall back to today below
            }
        }

        return now()->toDateString();
    }
}
