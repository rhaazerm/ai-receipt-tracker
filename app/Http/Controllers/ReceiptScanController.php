<?php

namespace App\Http\Controllers;

use App\Exceptions\ReceiptScanException;
use App\Http\Requests\ScanReceiptRequest;
use App\Models\Category;
use App\Services\ReceiptScannerService;
use App\Services\SampleReceiptCatalog;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\View\View;

class ReceiptScanController extends Controller
{
    public function create(): View
    {
        return view('receipts.scan', [
            'samples' => SampleReceiptCatalog::all(),
            'hasGeminiKey' => ! empty(config('services.gemini.key')),
        ]);
    }

    public function scan(ScanReceiptRequest $request, ReceiptScannerService $scanner): RedirectResponse
    {
        $user = $request->user();
        $availableCategories = Category::accessibleBy($user->id)->pluck('name')->all();

        $storedPath = null;
        $previewUrl = null;

        try {
            if ($request->filled('sample_key')) {
                $sampleKey = (string) $request->input('sample_key');
                $sample = SampleReceiptCatalog::find($sampleKey);
                if (! $sample) {
                    return back()->withErrors(['receipt_image' => 'Selected sample receipt is invalid.']);
                }

                $result = $scanner->scanSample($sampleKey, $availableCategories);
                $storedPath = $sample['path'];
                $previewUrl = asset($sample['path']);
            } else {
                $file = $request->file('receipt_image');
                $storedPath = $file->store('receipts/'.$user->id, 'public');
                $previewUrl = Storage::disk('public')->url($storedPath);

                $result = $scanner->scanUploadedFile($file, $availableCategories);
            }
        } catch (ReceiptScanException $e) {
            if ($storedPath && ! str_starts_with($storedPath, 'samples/')) {
                Storage::disk('public')->delete($storedPath);
            }

            return back()
                ->withInput()
                ->withErrors(['receipt_image' => $e->getMessage()]);
        }

        $extracted = $result['extracted'];
        $suggestedCategoryId = $scanner->resolveCategoryId($extracted['suggested_category'] ?? null, $user->id);

        $request->session()->put('pending_receipt_scan', [
            'receipt_image_path' => $storedPath,
            'receipt_image_url' => $previewUrl,
            'extracted' => $extracted,
            'suggested_category_id' => $suggestedCategoryId,
            'ai_raw_response' => $result['raw_response'],
            'mode' => $result['mode'],
        ]);

        return redirect()->route('receipts.review');
    }

    public function review(Request $request): View|RedirectResponse
    {
        $pending = $request->session()->get('pending_receipt_scan');
        if (! is_array($pending)) {
            return redirect()
                ->route('receipts.create')
                ->with('status', 'Upload a receipt or choose a sample receipt to start scanning.');
        }

        $categories = Category::accessibleBy($request->user()->id)->orderBy('name')->get();

        return view('receipts.review', [
            'scan' => $pending,
            'categories' => $categories,
        ]);
    }
}
