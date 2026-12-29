<?php

namespace App\Http\Controllers\Api\V1;

use App\Exceptions\ReceiptScanException;
use App\Http\Controllers\Controller;
use App\Http\Requests\Api\V1\ScanReceiptApiRequest;
use App\Http\Resources\ExpenseResource;
use App\Models\Category;
use App\Models\Expense;
use App\Services\ReceiptScannerService;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;

class ReceiptScanApiController extends Controller
{
    public function scan(ScanReceiptApiRequest $request, ReceiptScannerService $scanner): JsonResponse
    {
        $user = $request->user();
        $file = $request->file('receipt_image');

        $storedPath = $file->store('receipts/'.$user->id, 'public');
        $availableCategories = Category::accessibleBy($user->id)->pluck('name')->all();

        try {
            $result = $scanner->scanUploadedFile($file, $availableCategories);
        } catch (ReceiptScanException $e) {
            Storage::disk('public')->delete($storedPath);

            return response()->json([
                'message' => $e->getMessage(),
            ], 422);
        }

        $extracted = $result['extracted'];
        $suggestedCategoryId = $scanner->resolveCategoryId($extracted['suggested_category'] ?? null, $user->id);

        $expense = null;
        if ($request->boolean('auto_save')) {
            $expense = DB::transaction(function () use ($user, $extracted, $suggestedCategoryId, $storedPath, $result, $request) {
                $created = Expense::create([
                    'user_id' => $user->id,
                    'category_id' => $suggestedCategoryId,
                    'merchant_name' => $extracted['merchant_name'],
                    'transaction_date' => $extracted['transaction_date'],
                    'subtotal' => $extracted['subtotal'],
                    'tax_amount' => $extracted['tax_amount'],
                    'total_amount' => $extracted['total_amount'],
                    'currency' => $extracted['currency'],
                    'receipt_image_path' => $storedPath,
                    'ai_raw_response' => $result['raw_response'],
                    'notes' => $request->input('notes'),
                ]);

                foreach ($extracted['items'] as $item) {
                    $created->items()->create($item);
                }

                return $created->load(['category', 'items']);
            });
        }

        return response()->json([
            'status' => 'scanned',
            'mode' => $result['mode'],
            'receipt_image_path' => $storedPath,
            'receipt_image_url' => Storage::disk('public')->url($storedPath),
            'suggested_category_id' => $suggestedCategoryId,
            'extracted' => $extracted,
            'expense' => $expense ? new ExpenseResource($expense) : null,
        ], $expense ? 201 : 200);
    }
}
