@extends('layouts.app')

@section('title', 'Expense Analytics')

@section('content')
    <div x-data="expenseDashboard(@js($expensesModalMap))" @keydown.escape.window="closeModal()" class="space-y-8">
        {{-- Page Header --}}
        <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
            <div>
                <h1 class="text-xl font-semibold tracking-tight text-slate-900">Expense Analytics</h1>
                <p class="mt-1 text-sm text-slate-500">Monitor categorized spending, inspect itemized receipts, and export ledger records.</p>
            </div>
            <div class="flex flex-wrap items-center gap-2.5">
                <a href="{{ route('expenses.export.csv', request()->query()) }}"
                   class="inline-flex items-center gap-2 px-3.5 py-2 rounded-lg bg-white border border-slate-200 hover:bg-slate-50 text-slate-700 text-xs font-medium transition">
                    <svg class="w-3.5 h-3.5 text-slate-500" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.8">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M4 16v1a3 3 0 003 3h10a3 3 0 003-3v-1m-4-4l-4 4m0 0l-4-4m4 4V4" />
                    </svg>
                    Export CSV
                </a>
                <a href="{{ route('receipts.create') }}"
                   class="inline-flex items-center gap-1.5 px-3.5 py-2 rounded-lg bg-indigo-600 hover:bg-indigo-700 text-white text-xs font-medium transition">
                    <svg class="w-3.5 h-3.5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M12 4v16m8-8H4" />
                    </svg>
                    Scan Receipt
                </a>
            </div>
        </div>

        {{-- 3 Minimal KPI Cards --}}
        <div class="grid grid-cols-1 md:grid-cols-3 gap-4">
            {{-- KPI 1: This Month Spend --}}
            <div class="bg-white rounded-xl border border-slate-200 p-5">
                <p class="text-xs font-medium text-slate-500">This Month Spend</p>
                <p class="mt-2 text-2xl sm:text-3xl font-semibold tracking-tight text-slate-900 tabular-nums">
                    ${{ number_format($kpis['this_month_spend'], 2) }}
                </p>
                <div class="mt-2.5 flex items-center gap-2 text-xs text-slate-500 tabular-nums">
                    @if ($kpis['month_delta_percent'] !== null)
                        <span class="font-medium {{ $kpis['month_delta_percent'] <= 0 ? 'text-emerald-600' : 'text-slate-700' }}">
                            {{ $kpis['month_delta_percent'] > 0 ? '+' : '' }}{{ $kpis['month_delta_percent'] }}%
                        </span>
                        <span class="text-slate-300">&middot;</span>
                    @endif
                    <span>{{ $kpis['this_month_count'] }} {{ \Illuminate\Support\Str::plural('receipt', $kpis['this_month_count']) }} this month</span>
                </div>
            </div>

            {{-- KPI 2: Total Logged Spend --}}
            <div class="bg-white rounded-xl border border-slate-200 p-5">
                <p class="text-xs font-medium text-slate-500">Total Logged Spend</p>
                <p class="mt-2 text-2xl sm:text-3xl font-semibold tracking-tight text-slate-900 tabular-nums">
                    ${{ number_format($kpis['total_spend'], 2) }}
                </p>
                <div class="mt-2.5 flex items-center gap-2 text-xs text-slate-500 tabular-nums">
                    <span class="font-medium text-slate-700">{{ $kpis['total_count'] }} receipts</span>
                    <span class="text-slate-300">&middot;</span>
                    <span>Cumulative USD</span>
                </div>
            </div>

            {{-- KPI 3: Average Receipt Value --}}
            <div class="bg-white rounded-xl border border-slate-200 p-5">
                <p class="text-xs font-medium text-slate-500">Average Receipt Value</p>
                <p class="mt-2 text-2xl sm:text-3xl font-semibold tracking-tight text-slate-900 tabular-nums">
                    ${{ number_format($kpis['average_spend'], 2) }}
                </p>
                <div class="mt-2.5 flex items-center gap-1.5 text-xs text-slate-500">
                    @if ($kpis['top_category'])
                        <span>Top category:</span>
                        <span class="inline-flex items-center gap-1.5 font-medium text-slate-800">
                            <span class="w-1.5 h-1.5 rounded-full" style="background-color: {{ $kpis['top_category']['color'] }}"></span>
                            {{ $kpis['top_category']['name'] }}
                        </span>
                    @else
                        <span>No categorized expenses yet</span>
                    @endif
                </div>
            </div>
        </div>

        {{-- Analytics Section: Chart.js Doughnut + Structured Category Allocation --}}
        <div class="grid grid-cols-1 lg:grid-cols-12 gap-4">
            {{-- Chart.js Doughnut Chart --}}
            <div class="lg:col-span-5 bg-white rounded-xl border border-slate-200 p-6 flex flex-col">
                <div class="flex items-baseline justify-between mb-5">
                    <div>
                        <h2 class="text-sm font-semibold text-slate-900">Spend Distribution</h2>
                        <p class="text-xs text-slate-500 mt-0.5 tabular-nums">Filtered total: ${{ number_format($filteredTotal, 2) }} USD</p>
                    </div>
                </div>

                @if ($categoryBreakdown->isNotEmpty())
                    <div class="relative flex-1 min-h-[230px] flex items-center justify-center">
                        <canvas id="categorySpendChart" class="max-h-[235px]"></canvas>
                    </div>
                @else
                    <div class="flex-1 min-h-[220px] flex flex-col items-center justify-center text-center">
                        <p class="text-xs font-medium text-slate-500">No expense data for the active filter</p>
                    </div>
                @endif
            </div>

            {{-- Category Allocation Table --}}
            <div class="lg:col-span-7 bg-white rounded-xl border border-slate-200 p-6 flex flex-col justify-between">
                <div>
                    <div class="flex items-baseline justify-between mb-5">
                        <h2 class="text-sm font-semibold text-slate-900">Allocation by Category</h2>
                        <span class="text-xs text-slate-400">Share of spend</span>
                    </div>

                    @if ($categoryBreakdown->isNotEmpty())
                        <div class="space-y-3.5">
                            @foreach ($categoryBreakdown as $item)
                                <div>
                                    <div class="flex items-center justify-between text-xs mb-1.5">
                                        <div class="flex items-center gap-2">
                                            <span class="w-2 h-2 rounded-full shrink-0" style="background-color: {{ $item['color'] }}"></span>
                                            <span class="font-medium text-slate-800">{{ $item['name'] }}</span>
                                            <span class="text-slate-400 tabular-nums">({{ $item['count'] }})</span>
                                        </div>
                                        <div class="flex items-center gap-4 tabular-nums">
                                            <span class="text-slate-500 w-11 text-right">{{ number_format($item['percentage'], 1) }}%</span>
                                            <span class="font-medium text-slate-900 w-20 text-right">${{ number_format($item['total'], 2) }}</span>
                                        </div>
                                    </div>
                                    <div class="w-full h-1.5 bg-slate-100 rounded-full overflow-hidden">
                                        <div class="h-full rounded-full"
                                             style="width: {{ min($item['percentage'], 100) }}%; background-color: {{ $item['color'] }}"></div>
                                    </div>
                                </div>
                            @endforeach
                        </div>
                    @else
                        <p class="text-xs text-slate-500">Clear your current filters or scan a receipt to view category allocations.</p>
                    @endif
                </div>

                <div class="mt-6 pt-4 border-t border-slate-100 flex items-center justify-between text-xs">
                    <span class="text-slate-500">Digitize paper or PDF-screenshot receipts with Gemini Vision OCR.</span>
                    <a href="{{ route('receipts.create') }}" class="font-medium text-indigo-600 hover:text-indigo-700 shrink-0">
                        Open scanner &rarr;
                    </a>
                </div>
            </div>
        </div>

        {{-- Searchable & Filterable Expense Ledger --}}
        <div class="bg-white rounded-xl border border-slate-200 overflow-hidden">
            <div class="p-5 border-b border-slate-200 space-y-4">
                <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-2">
                    <div>
                        <h2 class="text-sm font-semibold text-slate-900">Transactions</h2>
                        <p class="text-xs text-slate-500 mt-0.5">Select any row to inspect the original receipt image and line-item breakdown.</p>
                    </div>
                    <span class="text-xs text-slate-500 tabular-nums">
                        {{ $expenses->firstItem() ?? 0 }}&ndash;{{ $expenses->lastItem() ?? 0 }} of {{ $expenses->total() }}
                    </span>
                </div>

                {{-- Compact Filter Bar --}}
                <form method="GET" action="{{ route('dashboard') }}" class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-12 gap-2.5">
                    <div class="lg:col-span-4 relative">
                        <svg class="w-3.5 h-3.5 text-slate-400 absolute left-3 top-1/2 -translate-y-1/2 pointer-events-none" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z" />
                        </svg>
                        <input type="text"
                               name="search"
                               value="{{ $filters['search'] }}"
                               placeholder="Search merchant, item, or note..."
                               class="w-full rounded-lg border border-slate-200 pl-8 pr-3 py-1.5 text-xs text-slate-900 placeholder:text-slate-400 focus:border-indigo-600 focus:ring-1 focus:ring-indigo-600 focus:outline-none">
                    </div>

                    <div class="lg:col-span-3">
                        <select name="category_id"
                                class="w-full rounded-lg border border-slate-200 px-3 py-1.5 text-xs text-slate-700 bg-white focus:border-indigo-600 focus:ring-1 focus:ring-indigo-600 focus:outline-none">
                            <option value="">All categories</option>
                            @foreach ($categories as $category)
                                <option value="{{ $category->id }}" @selected((string) $filters['category_id'] === (string) $category->id)>
                                    {{ $category->name }}
                                </option>
                            @endforeach
                        </select>
                    </div>

                    <div class="lg:col-span-2">
                        <input type="date"
                               name="date_from"
                               value="{{ $filters['date_from'] }}"
                               aria-label="From date"
                               class="w-full rounded-lg border border-slate-200 px-2.5 py-1.5 text-xs text-slate-700 tabular-nums focus:border-indigo-600 focus:ring-1 focus:ring-indigo-600 focus:outline-none">
                    </div>

                    <div class="lg:col-span-2">
                        <input type="date"
                               name="date_to"
                               value="{{ $filters['date_to'] }}"
                               aria-label="To date"
                               class="w-full rounded-lg border border-slate-200 px-2.5 py-1.5 text-xs text-slate-700 tabular-nums focus:border-indigo-600 focus:ring-1 focus:ring-indigo-600 focus:outline-none">
                    </div>

                    <div class="lg:col-span-1">
                        <button type="submit"
                                class="w-full px-3 py-1.5 rounded-lg bg-slate-900 hover:bg-slate-800 text-white text-xs font-medium transition cursor-pointer">
                            Apply
                        </button>
                    </div>
                </form>

                @if ($filters['search'] || $filters['category_id'] || $filters['date_from'] || $filters['date_to'])
                    <div class="flex items-center gap-2 text-xs">
                        <span class="text-slate-500">Filtered view active.</span>
                        <a href="{{ route('dashboard') }}" class="font-medium text-indigo-600 hover:text-indigo-700">Reset filters</a>
                    </div>
                @endif
            </div>

            {{-- Compact Structured Data Table --}}
            <div class="overflow-x-auto">
                <table class="min-w-full divide-y divide-slate-200 text-sm">
                    <thead class="bg-slate-50/80 text-left text-[11px] font-medium uppercase tracking-wider text-slate-500">
                        <tr>
                            <th class="px-5 py-3">Date</th>
                            <th class="px-5 py-3">Merchant</th>
                            <th class="px-5 py-3">Category</th>
                            <th class="px-5 py-3 text-right">Items</th>
                            <th class="px-5 py-3 text-right">Amount</th>
                            <th class="px-5 py-3 text-right">Receipt</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-200/70 bg-white">
                        @forelse ($expenses as $expense)
                            <tr @click="openModal({{ $expense->id }})"
                                class="hover:bg-slate-50 transition cursor-pointer">
                                <td class="px-5 py-3.5 whitespace-nowrap text-xs text-slate-500 tabular-nums">
                                    {{ $expense->transaction_date->format('M d, Y') }}
                                </td>
                                <td class="px-5 py-3.5">
                                    <div class="flex items-center gap-2.5">
                                        <div>
                                            <p class="text-sm font-medium text-slate-900">{{ $expense->merchant_name }}</p>
                                            @if ($expense->notes)
                                                <p class="text-xs text-slate-500 truncate max-w-xs">{{ $expense->notes }}</p>
                                            @endif
                                        </div>
                                    </div>
                                </td>
                                <td class="px-5 py-3.5 whitespace-nowrap">
                                    <span class="inline-flex items-center gap-1.5 text-xs text-slate-600">
                                        <span class="w-1.5 h-1.5 rounded-full" style="background-color: {{ $expense->category?->color_hex ?? '#64748B' }}"></span>
                                        {{ $expense->category?->name ?? 'Uncategorized' }}
                                    </span>
                                </td>
                                <td class="px-5 py-3.5 whitespace-nowrap text-right text-xs text-slate-500 tabular-nums">
                                    {{ $expense->items->count() }}
                                </td>
                                <td class="px-5 py-3.5 whitespace-nowrap text-right text-sm font-medium text-slate-900 tabular-nums">
                                    ${{ number_format((float) $expense->total_amount, 2) }}
                                    <span class="text-[11px] font-normal text-slate-400 ml-0.5">{{ $expense->currency }}</span>
                                </td>
                                <td class="px-5 py-3.5 whitespace-nowrap text-right" @click.stop>
                                    <button type="button"
                                            @click="openModal({{ $expense->id }})"
                                            class="text-xs font-medium text-slate-600 hover:text-slate-900 px-2.5 py-1 rounded-md border border-slate-200 hover:bg-slate-50 transition cursor-pointer">
                                        Inspect
                                    </button>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="6" class="px-5 py-12 text-center">
                                    <p class="text-sm font-medium text-slate-700">No matching transactions</p>
                                    <p class="text-xs text-slate-500 mt-1">Adjust your filter criteria or scan a new receipt.</p>
                                    <a href="{{ route('receipts.create') }}"
                                       class="mt-4 inline-flex items-center px-3.5 py-1.5 rounded-lg bg-indigo-600 text-white text-xs font-medium hover:bg-indigo-700 transition">
                                        Scan Receipt
                                    </a>
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>

            @if ($expenses->hasPages())
                <div class="px-5 py-3.5 border-t border-slate-200 bg-white">
                    {{ $expenses->links() }}
                </div>
            @endif
        </div>

        {{-- Minimalist Expense Detail Modal --}}
        <div x-show="selected"
             x-cloak
             x-transition.opacity
             class="fixed inset-0 z-50 flex items-center justify-center p-4 bg-slate-900/40"
             @click.self="closeModal()">
            <div x-show="selected"
                 x-transition
                 class="bg-white rounded-xl border border-slate-200 shadow-lg max-w-4xl w-full max-h-[90vh] overflow-hidden flex flex-col">
                <template x-if="selected">
                    <div class="flex flex-col max-h-[90vh]">
                        {{-- Modal Header --}}
                        <div class="px-6 py-4 border-b border-slate-200 flex items-center justify-between gap-4">
                            <div class="flex items-center gap-3">
                                <h3 class="text-base font-semibold text-slate-900" x-text="selected.merchant_name"></h3>
                                <span class="inline-flex items-center gap-1.5 px-2 py-0.5 rounded-md text-xs font-medium bg-slate-100 text-slate-700">
                                    <span class="w-1.5 h-1.5 rounded-full" :style="'background-color:' + selected.category_color"></span>
                                    <span x-text="selected.category_name"></span>
                                </span>
                            </div>
                            <button type="button" @click="closeModal()" class="p-1 rounded-md text-slate-400 hover:text-slate-700 hover:bg-slate-100 cursor-pointer">
                                <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12" />
                                </svg>
                            </button>
                        </div>

                        {{-- Modal Body --}}
                        <div class="p-6 overflow-y-auto grid grid-cols-1 md:grid-cols-12 gap-6">
                            {{-- Receipt Preview --}}
                            <div class="md:col-span-5">
                                <template x-if="selected.receipt_image_url">
                                    <div class="rounded-lg border border-slate-200 bg-slate-50 p-2 overflow-hidden">
                                        <img :src="selected.receipt_image_url" :alt="selected.merchant_name" class="w-full h-auto rounded object-contain max-h-[420px]">
                                    </div>
                                </template>
                                <template x-if="!selected.receipt_image_url">
                                    <div class="rounded-lg border border-dashed border-slate-200 bg-slate-50 p-8 text-center h-full flex flex-col items-center justify-center min-h-[200px]">
                                        <p class="text-xs font-medium text-slate-500">No Receipt Attachment</p>
                                        <p class="text-[11px] text-slate-400 mt-0.5">Logged as digital ledger record</p>
                                    </div>
                                </template>
                            </div>

                            {{-- Structured Details --}}
                            <div class="md:col-span-7 flex flex-col justify-between space-y-5">
                                <div class="space-y-4">
                                    <div class="grid grid-cols-2 gap-3 text-xs">
                                        <div class="rounded-lg bg-slate-50 border border-slate-200 p-3">
                                            <p class="text-slate-500">Transaction Date</p>
                                            <p class="font-medium text-slate-900 mt-0.5 tabular-nums" x-text="selected.transaction_date"></p>
                                        </div>
                                        <div class="rounded-lg bg-slate-50 border border-slate-200 p-3">
                                            <p class="text-slate-500">Currency</p>
                                            <p class="font-medium text-slate-900 mt-0.5 font-mono" x-text="selected.currency"></p>
                                        </div>
                                    </div>

                                    {{-- Line Items --}}
                                    <div>
                                        <h4 class="text-[11px] font-medium uppercase tracking-wider text-slate-500 mb-2">Line Items</h4>
                                        <div class="rounded-lg border border-slate-200 overflow-hidden">
                                            <table class="min-w-full text-xs divide-y divide-slate-200">
                                                <thead class="bg-slate-50 text-slate-500">
                                                    <tr>
                                                        <th class="px-3.5 py-2 text-left font-medium">Description</th>
                                                        <th class="px-3 py-2 text-right font-medium">Qty</th>
                                                        <th class="px-3 py-2 text-right font-medium">Unit</th>
                                                        <th class="px-3.5 py-2 text-right font-medium">Total</th>
                                                    </tr>
                                                </thead>
                                                <tbody class="divide-y divide-slate-100 bg-white">
                                                    <template x-for="(item, idx) in selected.items" :key="idx">
                                                        <tr>
                                                            <td class="px-3.5 py-2 text-slate-800" x-text="item.item_name"></td>
                                                            <td class="px-3 py-2 text-right text-slate-500 tabular-nums" x-text="item.quantity"></td>
                                                            <td class="px-3 py-2 text-right text-slate-500 tabular-nums" x-text="'$' + item.unit_price"></td>
                                                            <td class="px-3.5 py-2 text-right font-medium text-slate-900 tabular-nums" x-text="'$' + item.total_price"></td>
                                                        </tr>
                                                    </template>
                                                </tbody>
                                            </table>
                                        </div>
                                    </div>

                                    {{-- Totals Summary --}}
                                    <div class="rounded-lg bg-slate-50 border border-slate-200 p-4 space-y-1.5 text-xs">
                                        <div class="flex justify-between text-slate-500">
                                            <span>Subtotal</span>
                                            <span class="tabular-nums text-slate-700" x-text="'$' + selected.subtotal"></span>
                                        </div>
                                        <div class="flex justify-between text-slate-500">
                                            <span>Tax</span>
                                            <span class="tabular-nums text-slate-700" x-text="'$' + selected.tax_amount"></span>
                                        </div>
                                        <div class="flex justify-between font-semibold text-slate-900 text-sm pt-2 border-t border-slate-200">
                                            <span>Total</span>
                                            <span class="tabular-nums" x-text="'$' + selected.total_amount + ' ' + selected.currency"></span>
                                        </div>
                                    </div>

                                    <template x-if="selected.notes">
                                        <div class="text-xs text-slate-600 bg-slate-50 border border-slate-200 rounded-lg p-3">
                                            <span class="font-medium text-slate-800">Note: </span>
                                            <span x-text="selected.notes"></span>
                                        </div>
                                    </template>
                                </div>

                                {{-- Modal Footer Actions --}}
                                <div class="pt-4 border-t border-slate-200 flex items-center justify-between">
                                    <form :action="selected.delete_url" method="POST" onsubmit="return confirm('Delete this expense and its line items permanently?')">
                                        @csrf
                                        @method('DELETE')
                                        <button type="submit" class="px-3 py-1.5 rounded-md text-xs font-medium text-red-600 hover:bg-red-50 transition cursor-pointer">
                                            Delete record
                                        </button>
                                    </form>
                                    <button type="button" @click="closeModal()" class="px-4 py-1.5 rounded-lg bg-white border border-slate-200 hover:bg-slate-50 text-slate-700 text-xs font-medium transition cursor-pointer">
                                        Close
                                    </button>
                                </div>
                            </div>
                        </div>
                    </div>
                </template>
            </div>
        </div>
    </div>
@endsection

@push('scripts')
<script>
    function expenseDashboard(expensesMap) {
        return {
            expensesMap,
            selected: null,
            openModal(id) {
                this.selected = this.expensesMap[id] || null;
            },
            closeModal() {
                this.selected = null;
            }
        };
    }

    document.addEventListener('DOMContentLoaded', () => {
        const canvas = document.getElementById('categorySpendChart');
        if (!canvas || typeof window.Chart === 'undefined') return;

        const breakdown = @json($categoryBreakdown);
        if (!breakdown.length) return;

        new window.Chart(canvas.getContext('2d'), {
            type: 'doughnut',
            data: {
                labels: breakdown.map(item => item.name),
                datasets: [{
                    data: breakdown.map(item => item.total),
                    backgroundColor: breakdown.map(item => item.color),
                    borderColor: '#ffffff',
                    borderWidth: 2,
                    hoverOffset: 4,
                }]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                cutout: '72%',
                plugins: {
                    legend: {
                        position: 'bottom',
                        labels: {
                            usePointStyle: true,
                            pointStyle: 'circle',
                            boxWidth: 6,
                            padding: 14,
                            font: { family: 'Inter, system-ui, sans-serif', size: 11, weight: '500' },
                            color: '#64748b'
                        }
                    },
                    tooltip: {
                        backgroundColor: '#0f172a',
                        padding: 10,
                        cornerRadius: 6,
                        titleFont: { family: 'Inter, system-ui, sans-serif', size: 11, weight: '600' },
                        bodyFont: { family: 'Inter, system-ui, sans-serif', size: 11 },
                        callbacks: {
                            label(ctx) {
                                const val = Number(ctx.raw || 0);
                                return ` $${val.toLocaleString('en-US', { minimumFractionDigits: 2, maximumFractionDigits: 2 })} USD`;
                            }
                        }
                    }
                }
            }
        });
    });
</script>
@endpush
