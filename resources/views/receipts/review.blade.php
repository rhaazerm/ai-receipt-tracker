@extends('layouts.app')

@section('title', 'Review & Confirm Receipt')

@section('content')
    @php
        $extracted = $scan['extracted'];
        $initialItems = old('items', $extracted['items'] ?? []);
        if (empty($initialItems)) {
            $initialItems = [['item_name' => '', 'quantity' => 1, 'unit_price' => 0, 'total_price' => 0]];
        }
    @endphp

    <div class="space-y-6" x-data="receiptReviewer({
        items: @js(array_values($initialItems)),
        subtotal: {{ (float) old('subtotal', $extracted['subtotal'] ?? 0) }},
        tax: {{ (float) old('tax_amount', $extracted['tax_amount'] ?? 0) }},
        total: {{ (float) old('total_amount', $extracted['total_amount'] ?? 0) }},
    })">
        {{-- Top Bar --}}
        <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3">
            <div>
                <a href="{{ route('receipts.create') }}" class="text-xs font-medium text-slate-500 hover:text-slate-900">&larr; Back to Scanner</a>
                <h1 class="mt-1.5 text-xl font-semibold tracking-tight text-slate-900">Review &amp; Confirm Extracted Expense</h1>
                <p class="mt-1 text-sm text-slate-500">Verify extracted fields and line items before committing to your ledger.</p>
            </div>

            <span class="inline-flex items-center gap-2 px-3 py-1 rounded-md text-xs font-medium bg-white border border-slate-200 text-slate-600 self-start sm:self-auto">
                <span class="w-1.5 h-1.5 rounded-full {{ ($scan['mode'] ?? '') === 'gemini_live' ? 'bg-emerald-500' : 'bg-amber-500' }}"></span>
                {{ ($scan['mode'] ?? '') === 'gemini_live' ? 'Extracted via '.config('services.gemini.model', 'gemini-3.5-flash-lite') : 'Sample Preview Extraction' }}
            </span>
        </div>

        @if ($errors->any())
            <div class="rounded-lg bg-red-50/60 border border-red-200 p-4 text-xs text-red-700">
                <p class="font-semibold mb-1">Please correct the highlighted fields:</p>
                <ul class="list-disc list-inside space-y-0.5">
                    @foreach ($errors->all() as $error)
                        <li>{{ $error }}</li>
                    @endforeach
                </ul>
            </div>
        @endif

        {{-- Split-Screen Verification Layout --}}
        <div class="grid grid-cols-1 lg:grid-cols-12 gap-6 items-start">
            {{-- Left Panel: Original Receipt Image --}}
            <div class="lg:col-span-5 lg:sticky lg:top-20 bg-white rounded-xl border border-slate-200 overflow-hidden">
                <div class="px-4 py-3 border-b border-slate-200 flex items-center justify-between">
                    <span class="text-xs font-medium text-slate-600">Source Receipt</span>
                    <div class="flex items-center gap-1">
                        <button type="button" @click="zoom = Math.max(0.75, +(zoom - 0.15).toFixed(2))"
                                class="px-2 py-0.5 rounded text-xs font-medium text-slate-600 hover:bg-slate-100 cursor-pointer" title="Zoom Out">&minus;</button>
                        <span class="text-xs font-mono text-slate-500 w-10 text-center tabular-nums" x-text="Math.round(zoom * 100) + '%'"></span>
                        <button type="button" @click="zoom = Math.min(2.0, +(zoom + 0.15).toFixed(2))"
                                class="px-2 py-0.5 rounded text-xs font-medium text-slate-600 hover:bg-slate-100 cursor-pointer" title="Zoom In">+</button>
                        <button type="button" @click="zoom = 1"
                                class="ml-1 px-2 py-0.5 rounded text-xs font-medium text-slate-500 hover:text-slate-900 hover:bg-slate-100 cursor-pointer">Reset</button>
                    </div>
                </div>
                <div class="p-4 bg-slate-50 overflow-auto max-h-[680px] flex justify-center">
                    <img src="{{ $scan['receipt_image_url'] }}"
                         alt="Uploaded receipt"
                         :style="'transform: scale(' + zoom + '); transform-origin: top center;'"
                         class="rounded-lg border border-slate-200 max-w-full transition-transform duration-150 bg-white">
                </div>
            </div>

            {{-- Right Panel: Structured Form + Dynamic Alpine.js Line Items --}}
            <form method="POST"
                  action="{{ route('expenses.store') }}"
                  class="lg:col-span-7 bg-white rounded-xl border border-slate-200 p-6 space-y-6">
                @csrf
                <input type="hidden" name="receipt_image_path" value="{{ $scan['receipt_image_path'] }}">

                {{-- Core Fields --}}
                <div>
                    <h2 class="text-xs font-medium uppercase tracking-wider text-slate-500 mb-4">Transaction Details</h2>
                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                        <div class="sm:col-span-2">
                            <label for="merchant_name" class="block text-xs font-medium text-slate-700 mb-1.5">Merchant</label>
                            <input id="merchant_name"
                                   name="merchant_name"
                                   type="text"
                                   value="{{ old('merchant_name', $extracted['merchant_name'] ?? '') }}"
                                   required
                                   class="w-full rounded-lg border border-slate-200 px-3 py-2 text-sm text-slate-900 focus:border-indigo-600 focus:ring-1 focus:ring-indigo-600 focus:outline-none">
                        </div>

                        <div>
                            <label for="transaction_date" class="block text-xs font-medium text-slate-700 mb-1.5">Date</label>
                            <input id="transaction_date"
                                   name="transaction_date"
                                   type="date"
                                   value="{{ old('transaction_date', $extracted['transaction_date'] ?? now()->toDateString()) }}"
                                   required
                                   class="w-full rounded-lg border border-slate-200 px-3 py-2 text-sm text-slate-900 tabular-nums focus:border-indigo-600 focus:ring-1 focus:ring-indigo-600 focus:outline-none">
                        </div>

                        <div>
                            <label for="category_id" class="block text-xs font-medium text-slate-700 mb-1.5">
                                Category
                                @if (! empty($extracted['suggested_category']))
                                    <span class="ml-1 text-[11px] font-normal text-slate-400">(Suggested: {{ $extracted['suggested_category'] }})</span>
                                @endif
                            </label>
                            <select id="category_id"
                                    name="category_id"
                                    class="w-full rounded-lg border border-slate-200 px-3 py-2 text-sm text-slate-900 bg-white focus:border-indigo-600 focus:ring-1 focus:ring-indigo-600 focus:outline-none">
                                <option value="">Uncategorized</option>
                                @foreach ($categories as $category)
                                    <option value="{{ $category->id }}" @selected((string) old('category_id', $scan['suggested_category_id'] ?? '') === (string) $category->id)>
                                        {{ $category->name }}
                                    </option>
                                @endforeach
                            </select>
                        </div>

                        <div>
                            <label for="currency" class="block text-xs font-medium text-slate-700 mb-1.5">Currency</label>
                            <input id="currency"
                                   name="currency"
                                   type="text"
                                   maxlength="3"
                                   value="{{ old('currency', $extracted['currency'] ?? 'USD') }}"
                                   required
                                   class="w-full rounded-lg border border-slate-200 px-3 py-2 text-sm uppercase font-mono text-slate-900 focus:border-indigo-600 focus:ring-1 focus:ring-indigo-600 focus:outline-none">
                        </div>

                        <div>
                            <label for="notes" class="block text-xs font-medium text-slate-700 mb-1.5">Notes <span class="text-slate-400 font-normal">(optional)</span></label>
                            <input id="notes"
                                   name="notes"
                                   type="text"
                                   value="{{ old('notes') }}"
                                   placeholder="Client meeting, project code, etc."
                                   class="w-full rounded-lg border border-slate-200 px-3 py-2 text-sm text-slate-900 placeholder:text-slate-400 focus:border-indigo-600 focus:ring-1 focus:ring-indigo-600 focus:outline-none">
                        </div>
                    </div>
                </div>

                {{-- Dynamic Line Items --}}
                <div class="pt-5 border-t border-slate-200">
                    <div class="flex items-center justify-between mb-3">
                        <div>
                            <h2 class="text-xs font-medium uppercase tracking-wider text-slate-500">Line Items</h2>
                        </div>
                        <button type="button"
                                @click="addItem()"
                                class="inline-flex items-center gap-1 px-2.5 py-1 rounded-md border border-slate-200 hover:bg-slate-50 text-slate-700 text-xs font-medium transition cursor-pointer">
                            + Add row
                        </button>
                    </div>

                    <div class="space-y-2.5">
                        <template x-for="(item, index) in items" :key="index">
                            <div class="grid grid-cols-12 gap-2 items-end bg-slate-50/70 border border-slate-200 rounded-lg p-2.5">
                                <div class="col-span-12 sm:col-span-5">
                                    <label class="block text-[11px] font-medium text-slate-500 mb-1">Item</label>
                                    <input type="text"
                                           :name="`items[${index}][item_name]`"
                                           x-model="item.item_name"
                                           required
                                           placeholder="Description"
                                           class="w-full rounded-md border border-slate-200 bg-white px-2.5 py-1.5 text-xs text-slate-900 focus:border-indigo-600 focus:outline-none">
                                </div>
                                <div class="col-span-4 sm:col-span-2">
                                    <label class="block text-[11px] font-medium text-slate-500 mb-1">Qty</label>
                                    <input type="number"
                                           step="0.01"
                                           min="0.01"
                                           :name="`items[${index}][quantity]`"
                                           x-model.number="item.quantity"
                                           @input="recalculateRow(index)"
                                           required
                                           class="w-full rounded-md border border-slate-200 bg-white px-2 py-1.5 text-xs text-right tabular-nums text-slate-900 focus:border-indigo-600 focus:outline-none">
                                </div>
                                <div class="col-span-4 sm:col-span-2">
                                    <label class="block text-[11px] font-medium text-slate-500 mb-1">Unit ($)</label>
                                    <input type="number"
                                           step="0.01"
                                           min="0"
                                           :name="`items[${index}][unit_price]`"
                                           x-model.number="item.unit_price"
                                           @input="recalculateRow(index)"
                                           required
                                           class="w-full rounded-md border border-slate-200 bg-white px-2 py-1.5 text-xs text-right tabular-nums text-slate-900 focus:border-indigo-600 focus:outline-none">
                                </div>
                                <div class="col-span-3 sm:col-span-2">
                                    <label class="block text-[11px] font-medium text-slate-500 mb-1">Total ($)</label>
                                    <input type="number"
                                           step="0.01"
                                           min="0"
                                           :name="`items[${index}][total_price]`"
                                           x-model.number="item.total_price"
                                           @input="recalculateTotalsFromItems()"
                                           required
                                           class="w-full rounded-md border border-slate-200 bg-white px-2 py-1.5 text-xs font-medium text-right tabular-nums text-slate-900 focus:border-indigo-600 focus:outline-none">
                                </div>
                                <div class="col-span-1 flex justify-end pb-1">
                                    <button type="button"
                                            @click="removeItem(index)"
                                            :disabled="items.length === 1"
                                            class="p-1 rounded text-slate-400 hover:text-red-600 hover:bg-red-50 disabled:opacity-30 cursor-pointer"
                                            title="Remove row">
                                        <svg class="w-3.5 h-3.5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                                            <path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12" />
                                        </svg>
                                    </button>
                                </div>
                            </div>
                        </template>
                    </div>
                </div>

                {{-- Totals --}}
                <div class="pt-5 border-t border-slate-200 grid grid-cols-1 sm:grid-cols-3 gap-4">
                    <div>
                        <label for="subtotal" class="block text-xs font-medium text-slate-600 mb-1.5">Subtotal</label>
                        <input id="subtotal"
                               name="subtotal"
                               type="number"
                               step="0.01"
                               min="0"
                               x-model.number="subtotal"
                               @input="recalculateGrandTotal()"
                               required
                               class="w-full rounded-lg border border-slate-200 px-3 py-2 text-sm text-right tabular-nums text-slate-900 focus:border-indigo-600 focus:outline-none">
                    </div>

                    <div>
                        <label for="tax_amount" class="block text-xs font-medium text-slate-600 mb-1.5">Tax</label>
                        <input id="tax_amount"
                               name="tax_amount"
                               type="number"
                               step="0.01"
                               min="0"
                               x-model.number="tax"
                               @input="recalculateGrandTotal()"
                               required
                               class="w-full rounded-lg border border-slate-200 px-3 py-2 text-sm text-right tabular-nums text-slate-900 focus:border-indigo-600 focus:outline-none">
                    </div>

                    <div>
                        <label for="total_amount" class="block text-xs font-semibold text-slate-900 mb-1.5">Total Amount</label>
                        <input id="total_amount"
                               name="total_amount"
                               type="number"
                               step="0.01"
                               min="0"
                               x-model.number="total"
                               required
                               class="w-full rounded-lg border border-slate-300 bg-slate-50 px-3 py-2 text-sm font-semibold text-right tabular-nums text-slate-900 focus:border-indigo-600 focus:bg-white focus:outline-none">
                    </div>
                </div>

                {{-- Actions --}}
                <div class="pt-5 border-t border-slate-200 flex flex-col-reverse sm:flex-row sm:items-center justify-between gap-3">
                    <a href="{{ route('receipts.create') }}"
                       class="px-4 py-2 rounded-lg border border-slate-200 text-center text-xs font-medium text-slate-600 hover:bg-slate-50 hover:text-slate-900 transition">
                        Discard
                    </a>
                    <button type="submit"
                            class="inline-flex items-center justify-center gap-1.5 px-5 py-2 rounded-lg bg-indigo-600 hover:bg-indigo-700 text-white text-xs font-medium transition cursor-pointer">
                        Confirm &amp; Save Expense
                    </button>
                </div>
            </form>
        </div>
    </div>
@endsection

@push('scripts')
<script>
    function receiptReviewer(initial) {
        return {
            zoom: 1,
            items: initial.items.map(item => ({
                item_name: item.item_name ?? '',
                quantity: Number(item.quantity ?? 1),
                unit_price: Number(item.unit_price ?? 0),
                total_price: Number(item.total_price ?? 0),
            })),
            subtotal: Number(initial.subtotal ?? 0),
            tax: Number(initial.tax ?? 0),
            total: Number(initial.total ?? 0),

            addItem() {
                this.items.push({ item_name: '', quantity: 1, unit_price: 0, total_price: 0 });
            },

            removeItem(index) {
                if (this.items.length <= 1) return;
                this.items.splice(index, 1);
                this.recalculateTotalsFromItems();
            },

            recalculateRow(index) {
                const item = this.items[index];
                const qty = Number(item.quantity || 0);
                const unit = Number(item.unit_price || 0);
                item.total_price = Number((qty * unit).toFixed(2));
                this.recalculateTotalsFromItems();
            },

            recalculateTotalsFromItems() {
                const sum = this.items.reduce((acc, item) => acc + Number(item.total_price || 0), 0);
                this.subtotal = Number(sum.toFixed(2));
                this.recalculateGrandTotal();
            },

            recalculateGrandTotal() {
                this.total = Number((Number(this.subtotal || 0) + Number(this.tax || 0)).toFixed(2));
            }
        };
    }
</script>
@endpush
