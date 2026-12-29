<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreExpenseRequest;
use App\Models\Expense;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\HttpFoundation\StreamedResponse;

class ExpenseController extends Controller
{
    public function store(StoreExpenseRequest $request): RedirectResponse
    {
        $validated = $request->validated();
        $pending = $request->session()->get('pending_receipt_scan', []);
        $aiRawResponse = is_array($pending) ? ($pending['ai_raw_response'] ?? null) : null;

        DB::transaction(function () use ($request, $validated, $aiRawResponse) {
            $expense = Expense::create([
                'user_id' => $request->user()->id,
                'category_id' => $validated['category_id'] ?? null,
                'merchant_name' => $validated['merchant_name'],
                'transaction_date' => $validated['transaction_date'],
                'subtotal' => $validated['subtotal'],
                'tax_amount' => $validated['tax_amount'],
                'total_amount' => $validated['total_amount'],
                'currency' => strtoupper($validated['currency']),
                'receipt_image_path' => $validated['receipt_image_path'] ?? null,
                'ai_raw_response' => $aiRawResponse,
                'notes' => $validated['notes'] ?? null,
            ]);

            foreach ($validated['items'] as $item) {
                $expense->items()->create([
                    'item_name' => $item['item_name'],
                    'quantity' => $item['quantity'],
                    'unit_price' => $item['unit_price'],
                    'total_price' => $item['total_price'],
                ]);
            }
        });

        $request->session()->forget('pending_receipt_scan');

        return redirect()
            ->route('dashboard')
            ->with('status', "Expense for {$validated['merchant_name']} saved successfully.");
    }

    public function destroy(Request $request, Expense $expense): RedirectResponse
    {
        abort_unless($expense->user_id === $request->user()->id, 403);

        $imagePath = $expense->receipt_image_path;
        $merchant = $expense->merchant_name;

        DB::transaction(function () use ($expense) {
            $expense->items()->delete();
            $expense->delete();
        });

        if ($imagePath && ! str_starts_with($imagePath, 'samples/') && Storage::disk('public')->exists($imagePath)) {
            Storage::disk('public')->delete($imagePath);
        }

        return redirect()
            ->route('dashboard')
            ->with('status', "Deleted expense from {$merchant}.");
    }

    public function exportCsv(Request $request): StreamedResponse
    {
        $query = Expense::query()
            ->with(['category', 'items'])
            ->where('user_id', $request->user()->id);

        if ($search = trim((string) $request->query('search', ''))) {
            $query->where(function ($q) use ($search) {
                $q->where('merchant_name', 'like', "%{$search}%")
                    ->orWhere('notes', 'like', "%{$search}%")
                    ->orWhereHas('items', fn ($iq) => $iq->where('item_name', 'like', "%{$search}%"));
            });
        }

        if ($categoryId = $request->query('category_id')) {
            $query->where('category_id', $categoryId);
        }

        if ($dateFrom = $request->query('date_from')) {
            $query->whereDate('transaction_date', '>=', $dateFrom);
        }

        if ($dateTo = $request->query('date_to')) {
            $query->whereDate('transaction_date', '<=', $dateTo);
        }

        $expenses = $query
            ->orderByDesc('transaction_date')
            ->orderByDesc('id')
            ->get();

        $filename = 'receiptlens-expenses-'.now()->format('Y-m-d').'.csv';

        return response()->streamDownload(function () use ($expenses) {
            $handle = fopen('php://output', 'w');
            // UTF-8 BOM for clean Microsoft Excel compatibility
            fwrite($handle, "\xEF\xBB\xBF");

            fputcsv($handle, [
                'Expense ID',
                'Transaction Date',
                'Merchant',
                'Category',
                'Currency',
                'Subtotal',
                'Tax',
                'Total Amount',
                'Line Items Count',
                'Line Items Summary',
                'Notes',
            ]);

            foreach ($expenses as $expense) {
                $itemsSummary = $expense->items
                    ->map(fn ($item) => sprintf('%sx %s ($%s)', rtrim(rtrim(number_format((float) $item->quantity, 2), '0'), '.'), $item->item_name, number_format((float) $item->total_price, 2)))
                    ->implode('; ');

                fputcsv($handle, [
                    $expense->id,
                    $expense->transaction_date?->toDateString(),
                    $expense->merchant_name,
                    $expense->category?->name ?? 'Uncategorized',
                    $expense->currency,
                    number_format((float) $expense->subtotal, 2, '.', ''),
                    number_format((float) $expense->tax_amount, 2, '.', ''),
                    number_format((float) $expense->total_amount, 2, '.', ''),
                    $expense->items->count(),
                    $itemsSummary,
                    $expense->notes ?? '',
                ]);
            }

            fclose($handle);
        }, $filename, [
            'Content-Type' => 'text/csv; charset=UTF-8',
        ]);
    }
}
