@extends('layouts.app')

@section('title', 'Expense Analytics Dashboard')

@section('content')
    <div x-data="expenseDashboard(@js($expensesModalMap))" @keydown.escape.window="closeModal()" class="space-y-8">
        {{-- Page Header --}}
        <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
            <div>
                <h1 class="text-2xl font-bold tracking-tight text-slate-900">Expense Analytics</h1>
                <p class="mt-1 text-sm text-slate-600">Track AI-scanned receipts, monitor category spend, and export audit-ready CSV ledgers.</p>
            </div>
            <div class="flex flex-wrap items-center gap-3">
                <a href="{{ route('expenses.export.csv', request()->query()) }}"
                   class="inline-flex items-center gap-2 px-4 py-2.5 rounded-lg bg-white border border-slate-300 hover:bg-slate-50 text-slate-700 text-sm font-semibold shadow-xs transition">
                    <svg class="w-4 h-4 text-slate-500" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M4 16v1a3 3 0 003 3h10a3 3 0 003-3v-1m-4-4l-4 4m0 0l-4-4m4 4V4" />
                    </svg>
                    Export CSV
                </a>
                <a href="{{ route('receipts.create') }}"
                   class="inline-flex items-center gap-2 px-4 py-2.5 rounded-lg bg-indigo-600 hover:bg-indigo-700 text-white text-sm font-semibold shadow-sm shadow-indigo-600/20 transition">
                    <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M12 4v16m8-8H4" />
                    </svg>
                    Scan New Receipt
                </a>
            </div>
        </div>

        {{-- 3 KPI Cards --}}
        <div class="grid grid-cols-1 md:grid-cols-3 gap-5">
            {{-- KPI 1: This Month Spend --}}
            <div class="bg-white rounded-2xl border border-slate-200/80 p-6 shadow-xs">
                <div class="flex items-center justify-between">
                    <p class="text-xs font-semibold uppercase tracking-wider text-slate-500">This Month Spend</p>
                    <span class="w-9 h-9 rounded-xl bg-indigo-50 text-indigo-600 flex items-center justify-center">
                        <svg class="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M12 8c-1.657 0-3 .895-3 2s1.343 2 3 2 3 .895 3 2-1.343 2-3 2m0-8c1.11 0 2.08.402 2.599 1M12 8V7m0 1v8m0 0v1m0-1c-1.11 0-2.08-.402-2.599-1M21 12a9 9 0 11-18 0 9 9 0 0118 0z" />
                        </svg>
                    </span>
                </div>
                <p class="mt-3 text-3xl font-bold tracking-tight text-slate-900">
                    ${{ number_format($kpis['this_month_spend'], 2) }}
                </p>
                <div class="mt-2 flex items-center gap-2 text-xs">
                    @if ($kpis['month_delta_percent'] !== null)
                        <span class="inline-flex items-center px-2 py-0.5 rounded-full font-semibold {{ $kpis['month_delta_percent'] <= 0 ? 'bg-emerald-50 text-emerald-700' : 'bg-amber-50 text-amber-700' }}">
                            {{ $kpis['month_delta_percent'] > 0 ? '+' : '' }}{{ $kpis['month_delta_percent'] }}% vs last mo
                        </span>
                    @endif
                    <span class="text-slate-500">{{ $kpis['this_month_count'] }} {{ \Illuminate\Support\Str::plural('receipt', $kpis['this_month_count']) }} this month</span>
                </div>
            </div>

            {{-- KPI 2: Total Tracked Spend & Volume --}}
            <div class="bg-white rounded-2xl border border-slate-200/80 p-6 shadow-xs">
                <div class="flex items-center justify-between">
                    <p class="text-xs font-semibold uppercase tracking-wider text-slate-500">Total Logged Spend</p>
                    <span class="w-9 h-9 rounded-xl bg-emerald-50 text-emerald-600 flex items-center justify-center">
                        <svg class="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M9 12h6m-6 4h6m2 5l-2-1.5L13 21l-2-1.5L9 21l-2-1.5L5 21V5a2 2 0 012-2h10a2 2 0 012 2v16z" />
                        </svg>
                    </span>
                </div>
                <p class="mt-3 text-3xl font-bold tracking-tight text-slate-900">
                    ${{ number_format($kpis['total_spend'], 2) }}
                </p>
                <div class="mt-2 flex items-center gap-2 text-xs text-slate-500">
                    <span class="inline-flex items-center px-2 py-0.5 rounded-full bg-slate-100 text-slate-700 font-semibold">
                        {{ $kpis['total_count'] }} total receipts
                    </span>
                    <span>All-time USD ledger</span>
                </div>
            </div>

            {{-- KPI 3: Average Receipt & Top Category --}}
            <div class="bg-white rounded-2xl border border-slate-200/80 p-6 shadow-xs">
                <div class="flex items-center justify-between">
                    <p class="text-xs font-semibold uppercase tracking-wider text-slate-500">Average Receipt Value</p>
                    <span class="w-9 h-9 rounded-xl bg-violet-50 text-violet-600 flex items-center justify-center">
                        <svg class="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M11 3.055A9.001 9.001 0 1020.945 13H11V3.055z" />
                            <path stroke-linecap="round" stroke-linejoin="round" d="M20.488 9H15V3.512A9.025 9.025 0 0120.488 9z" />
                        </svg>
                    </span>
                </div>
                <p class="mt-3 text-3xl font-bold tracking-tight text-slate-900">
                    ${{ number_format($kpis['average_spend'], 2) }}
                </p>
                <div class="mt-2 flex items-center gap-2 text-xs text-slate-500">
                    @if ($kpis['top_category'])
                        <span>Top category:</span>
                        <span class="inline-flex items-center gap-1.5 font-semibold text-slate-800">
                            <span class="w-2 h-2 rounded-full" style="background-color: {{ $kpis['top_category']['color'] }}"></span>
                            {{ $kpis['top_category']['name'] }}
                        </span>
                    @else
                        <span>Scan your first receipt to unlock insights</span>
                    @endif
                </div>
            </div>
        </div>

        {{-- Analytics Section: Chart.js Doughnut + Category Breakdown --}}
        <div class="grid grid-cols-1 lg:grid-cols-12 gap-6">
            {{-- Chart.js Doughnut Chart --}}
            <div class="lg:col-span-5 bg-white rounded-2xl border border-slate-200/80 p-6 shadow-xs flex flex-col">
                <div class="flex items-center justify-between mb-4">
                    <div>
                        <h2 class="text-base font-bold text-slate-900">Spend by Category</h2>
                        <p class="text-xs text-slate-500 mt-0.5">Filtered total: ${{ number_format($filteredTotal, 2) }} USD</p>
                    </div>
                </div>

                @if ($categoryBreakdown->isNotEmpty())
                    <div class="relative flex-1 min-h-[250px] flex items-center justify-center">
                        <canvas id="categorySpendChart" class="max-h-[260px]"></canvas>
                    </div>
                @else
                    <div class="flex-1 min-h-[240px] flex flex-col items-center justify-center text-center text-slate-400">
                        <svg class="w-12 h-12 mb-2 text-slate-300" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.5">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M11 3.055A9.001 9.001 0 1020.945 13H11V3.055z" />
                        </svg>
                        <p class="text-sm font-medium text-slate-500">No expense data for the current filter</p>
                    </div>
                @endif
            </div>

            {{-- Category Distribution List & Quick AI Banner --}}
            <div class="lg:col-span-7 flex flex-col gap-6">
                <div class="bg-white rounded-2xl border border-slate-200/80 p-6 shadow-xs flex-1">
                    <h2 class="text-base font-bold text-slate-900 mb-4">Category Breakdown</h2>
                    @if ($categoryBreakdown->isNotEmpty())
                        <div class="space-y-4">
                            @foreach ($categoryBreakdown as $item)
                                <div>
                                    <div class="flex items-center justify-between text-sm mb-1.5">
                                        <div class="flex items-center gap-2">
                                            <span class="w-2.5 h-2.5 rounded-full shrink-0" style="background-color: {{ $item['color'] }}"></span>
                                            <span class="font-medium text-slate-800">{{ $item['name'] }}</span>
                                            <span class="text-xs text-slate-400">({{ $item['count'] }})</span>
                                        </div>
                                        <div class="flex items-center gap-3">
                                            <span class="text-xs font-medium text-slate-500">{{ $item['percentage'] }}%</span>
                                            <span class="font-semibold text-slate-900 tabular-nums">${{ number_format($item['total'], 2) }}</span>
                                        </div>
                                    </div>
                                    <div class="w-full h-2 bg-slate-100 rounded-full overflow-hidden">
                                        <div class="h-full rounded-full transition-all"
                                             style="width: {{ min($item['percentage'], 100) }}%; background-color: {{ $item['color'] }}"></div>
                                    </div>
                                </div>
                            @endforeach
                        </div>
                    @else
                        <p class="text-sm text-slate-500">Adjust your filters or scan a receipt to view category spending distributions.</p>
                    @endif
                </div>

                {{-- Compact CTA Banner --}}
                <div class="rounded-2xl bg-gradient-to-r from-slate-900 via-indigo-950 to-slate-900 p-5 text-white flex flex-col sm:flex-row sm:items-center justify-between gap-4 shadow-sm">
                    <div>
                        <p class="text-xs font-semibold uppercase tracking-wider text-indigo-300">Gemini 2.5 Flash Vision</p>
                        <p class="text-sm font-semibold mt-0.5">Have a new receipt? Extract merchant, tax, and line items automatically.</p>
                    </div>
                    <a href="{{ route('receipts.create') }}"
                       class="shrink-0 inline-flex items-center justify-center gap-2 px-4 py-2 rounded-lg bg-white text-slate-900 hover:bg-indigo-50 text-xs font-bold transition">
                        Try AI Scanner &rarr;
                    </a>
                </div>
            </div>
        </div>

        {{-- Searchable & Filterable Expense Table --}}
        <div class="bg-white rounded-2xl border border-slate-200/80 shadow-xs overflow-hidden">
            <div class="p-6 border-b border-slate-200/80">
                <div class="flex flex-col lg:flex-row lg:items-center justify-between gap-4 mb-5">
                    <div>
                        <h2 class="text-base font-bold text-slate-900">Expense Ledger</h2>
                        <p class="text-xs text-slate-500 mt-0.5">Click any expense row to inspect the original receipt image and line items.</p>
                    </div>
                    <span class="text-xs font-medium text-slate-500">
                        Showing {{ $expenses->firstItem() ?? 0 }}–{{ $expenses->lastItem() ?? 0 }} of {{ $expenses->total() }} expenses
                    </span>
                </div>

                {{-- Filter Bar --}}
                <form method="GET" action="{{ route('dashboard') }}" class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-12 gap-3">
                    <div class="lg:col-span-4 relative">
                        <svg class="w-4 h-4 text-slate-400 absolute left-3.5 top-1/2 -translate-y-1/2 pointer-events-none" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z" />
                        </svg>
                        <input type="text"
                               name="search"
                               value="{{ $filters['search'] }}"
                               placeholder="Search merchant, item, or notes..."
                               class="w-full rounded-lg border border-slate-300 pl-9 pr-3.5 py-2 text-sm text-slate-900 placeholder:text-slate-400 focus:border-indigo-500 focus:ring-2 focus:ring-indigo-500/20 focus:outline-none">
                    </div>

                    <div class="lg:col-span-3">
                        <select name="category_id"
                                class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm text-slate-700 bg-white focus:border-indigo-500 focus:ring-2 focus:ring-indigo-500/20 focus:outline-none">
                            <option value="">All Categories</option>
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
                               class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm text-slate-700 focus:border-indigo-500 focus:ring-2 focus:ring-indigo-500/20 focus:outline-none">
                    </div>

                    <div class="lg:col-span-2">
                        <input type="date"
                               name="date_to"
                               value="{{ $filters['date_to'] }}"
                               aria-label="To date"
                               class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm text-slate-700 focus:border-indigo-500 focus:ring-2 focus:ring-indigo-500/20 focus:outline-none">
                    </div>

                    <div class="lg:col-span-1 flex items-center gap-2">
                        <button type="submit"
                                class="w-full px-3 py-2 rounded-lg bg-slate-900 hover:bg-slate-800 text-white text-sm font-semibold transition cursor-pointer">
                            Filter
                        </button>
                    </div>
                </form>

                @if ($filters['search'] || $filters['category_id'] || $filters['date_from'] || $filters['date_to'])
                    <div class="mt-3 flex items-center gap-2 text-xs">
                        <span class="text-slate-500">Active filters applied.</span>
                        <a href="{{ route('dashboard') }}" class="font-semibold text-indigo-600 hover:text-indigo-700">Clear all filters</a>
                    </div>
                @endif
            </div>

            {{-- Table --}}
            <div class="overflow-x-auto">
                <table class="min-w-full divide-y divide-slate-200 text-sm">
                    <thead class="bg-slate-50 text-left text-xs font-semibold uppercase tracking-wider text-slate-500">
                        <tr>
                            <th class="px-6 py-3.5">Merchant</th>
                            <th class="px-6 py-3.5">Date</th>
                            <th class="px-6 py-3.5">Category</th>
                            <th class="px-6 py-3.5 text-center">Items</th>
                            <th class="px-6 py-3.5 text-right">Total</th>
                            <th class="px-6 py-3.5 text-right">Action</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100 bg-white">
                        @forelse ($expenses as $expense)
                            <tr @click="openModal({{ $expense->id }})"
                                class="hover:bg-indigo-50/40 transition cursor-pointer group">
                                <td class="px-6 py-4">
                                    <div class="flex items-center gap-3">
                                        @if ($expense->receipt_image_url)
                                            <img src="{{ $expense->receipt_image_url }}"
                                                 alt="{{ $expense->merchant_name }}"
                                                 class="w-9 h-9 rounded-lg object-cover border border-slate-200 shrink-0 bg-slate-100">
                                        @else
                                            <div class="w-9 h-9 rounded-lg bg-slate-100 border border-slate-200 flex items-center justify-center shrink-0 text-slate-400">
                                                <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                                                    <path stroke-linecap="round" stroke-linejoin="round" d="M9 12h6m-6 4h6m2 5l-2-1.5L13 21l-2-1.5L9 21l-2-1.5L5 21V5a2 2 0 012-2h10a2 2 0 012 2v16z" />
                                                </svg>
                                            </div>
                                        @endif
                                        <div>
                                            <p class="font-semibold text-slate-900 group-hover:text-indigo-700 transition">{{ $expense->merchant_name }}</p>
                                            @if ($expense->notes)
                                                <p class="text-xs text-slate-500 truncate max-w-xs">{{ $expense->notes }}</p>
                                            @endif
                                        </div>
                                    </div>
                                </td>
                                <td class="px-6 py-4 whitespace-nowrap text-slate-600 tabular-nums">
                                    {{ $expense->transaction_date->format('M d, Y') }}
                                </td>
                                <td class="px-6 py-4 whitespace-nowrap">
                                    <span class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-full text-xs font-semibold bg-slate-100 text-slate-700">
                                        <span class="w-2 h-2 rounded-full" style="background-color: {{ $expense->category?->color_hex ?? '#64748B' }}"></span>
                                        {{ $expense->category?->name ?? 'Uncategorized' }}
                                    </span>
                                </td>
                                <td class="px-6 py-4 whitespace-nowrap text-center">
                                    <span class="inline-flex items-center px-2 py-0.5 rounded-md text-xs font-medium bg-slate-100 text-slate-600">
                                        {{ $expense->items->count() }} {{ \Illuminate\Support\Str::plural('item', $expense->items->count()) }}
                                    </span>
                                </td>
                                <td class="px-6 py-4 whitespace-nowrap text-right font-bold text-slate-900 tabular-nums">
                                    ${{ number_format((float) $expense->total_amount, 2) }}
                                    <span class="text-[11px] font-medium text-slate-400">{{ $expense->currency }}</span>
                                </td>
                                <td class="px-6 py-4 whitespace-nowrap text-right" @click.stop>
                                    <button type="button"
                                            @click="openModal({{ $expense->id }})"
                                            class="text-xs font-semibold text-indigo-600 hover:text-indigo-800 px-2.5 py-1.5 rounded-lg hover:bg-indigo-50 transition cursor-pointer">
                                        Details
                                    </button>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="6" class="px-6 py-14 text-center">
                                    <p class="text-sm font-semibold text-slate-700">No expenses matched your filters</p>
                                    <p class="text-xs text-slate-500 mt-1">Try resetting the filter bar or scan a new receipt with AI.</p>
                                    <a href="{{ route('receipts.create') }}"
                                       class="mt-4 inline-flex items-center gap-1.5 px-4 py-2 rounded-lg bg-indigo-600 text-white text-xs font-semibold hover:bg-indigo-700 transition">
                                        Scan a Receipt
                                    </a>
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>

            @if ($expenses->hasPages())
                <div class="px-6 py-4 border-t border-slate-200/80 bg-slate-50/60">
                    {{ $expenses->links() }}
                </div>
            @endif
        </div>

        {{-- Expense Detail Modal --}}
        <div x-show="selected"
             x-cloak
             x-transition.opacity
             class="fixed inset-0 z-50 flex items-center justify-center p-4 bg-slate-900/60 backdrop-blur-xs"
             @click.self="closeModal()">
            <div x-show="selected"
                 x-transition
                 class="bg-white rounded-2xl shadow-2xl border border-slate-200 max-w-4xl w-full max-h-[90vh] overflow-hidden flex flex-col">
                <template x-if="selected">
                    <div class="flex flex-col max-h-[90vh]">
                        {{-- Modal Header --}}
                        <div class="px-6 py-4 border-b border-slate-200 flex items-center justify-between gap-4">
                            <div class="flex items-center gap-3">
                                <h3 class="text-lg font-bold text-slate-900" x-text="selected.merchant_name"></h3>
                                <span class="inline-flex items-center gap-1.5 px-2.5 py-0.5 rounded-full text-xs font-semibold bg-slate-100 text-slate-700">
                                    <span class="w-2 h-2 rounded-full" :style="'background-color:' + selected.category_color"></span>
                                    <span x-text="selected.category_name"></span>
                                </span>
                            </div>
                            <button type="button" @click="closeModal()" class="p-1.5 rounded-lg text-slate-400 hover:text-slate-700 hover:bg-slate-100 cursor-pointer">
                                <svg class="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12" />
                                </svg>
                            </button>
                        </div>

                        {{-- Modal Body --}}
                        <div class="p-6 overflow-y-auto grid grid-cols-1 md:grid-cols-12 gap-6">
                            {{-- Receipt Preview --}}
                            <div class="md:col-span-5">
                                <template x-if="selected.receipt_image_url">
                                    <div class="rounded-xl border border-slate-200 bg-slate-100 p-2 overflow-hidden">
                                        <img :src="selected.receipt_image_url" :alt="selected.merchant_name" class="w-full h-auto rounded-lg object-contain max-h-[420px]">
                                    </div>
                                </template>
                                <template x-if="!selected.receipt_image_url">
                                    <div class="rounded-xl border border-dashed border-slate-300 bg-slate-50 p-8 text-center text-slate-400 h-full flex flex-col items-center justify-center min-h-[220px]">
                                        <svg class="w-10 h-10 mb-2 text-slate-300" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.5">
                                            <path stroke-linecap="round" stroke-linejoin="round" d="M9 12h6m-6 4h6m2 5l-2-1.5L13 21l-2-1.5L9 21l-2-1.5L5 21V5a2 2 0 012-2h10a2 2 0 012 2v16z" />
                                        </svg>
                                        <p class="text-xs font-medium text-slate-500">Digital / Manual Expense Entry</p>
                                        <p class="text-[11px] text-slate-400 mt-0.5">No receipt photo attached</p>
                                    </div>
                                </template>
                            </div>

                            {{-- Structured Details --}}
                            <div class="md:col-span-7 flex flex-col justify-between space-y-5">
                                <div class="space-y-4">
                                    <div class="grid grid-cols-2 gap-3 text-sm">
                                        <div class="rounded-xl bg-slate-50 border border-slate-200/70 p-3">
                                            <p class="text-xs text-slate-500">Transaction Date</p>
                                            <p class="font-semibold text-slate-900 mt-0.5" x-text="selected.transaction_date"></p>
                                        </div>
                                        <div class="rounded-xl bg-slate-50 border border-slate-200/70 p-3">
                                            <p class="text-xs text-slate-500">Currency</p>
                                            <p class="font-semibold text-slate-900 mt-0.5" x-text="selected.currency"></p>
                                        </div>
                                    </div>

                                    {{-- Line Items --}}
                                    <div>
                                        <h4 class="text-xs font-semibold uppercase tracking-wider text-slate-500 mb-2">Itemized Line Items</h4>
                                        <div class="rounded-xl border border-slate-200 overflow-hidden">
                                            <table class="min-w-full text-xs divide-y divide-slate-200">
                                                <thead class="bg-slate-50 text-slate-500">
                                                    <tr>
                                                        <th class="px-3.5 py-2 text-left font-semibold">Item</th>
                                                        <th class="px-3 py-2 text-right font-semibold">Qty</th>
                                                        <th class="px-3 py-2 text-right font-semibold">Unit</th>
                                                        <th class="px-3.5 py-2 text-right font-semibold">Total</th>
                                                    </tr>
                                                </thead>
                                                <tbody class="divide-y divide-slate-100 bg-white">
                                                    <template x-for="(item, idx) in selected.items" :key="idx">
                                                        <tr>
                                                            <td class="px-3.5 py-2 font-medium text-slate-800" x-text="item.item_name"></td>
                                                            <td class="px-3 py-2 text-right text-slate-600 tabular-nums" x-text="item.quantity"></td>
                                                            <td class="px-3 py-2 text-right text-slate-600 tabular-nums" x-text="'$' + item.unit_price"></td>
                                                            <td class="px-3.5 py-2 text-right font-semibold text-slate-900 tabular-nums" x-text="'$' + item.total_price"></td>
                                                        </tr>
                                                    </template>
                                                </tbody>
                                            </table>
                                        </div>
                                    </div>

                                    {{-- Totals Summary --}}
                                    <div class="rounded-xl bg-slate-50 border border-slate-200/70 p-4 space-y-1.5 text-sm">
                                        <div class="flex justify-between text-slate-600">
                                            <span>Subtotal</span>
                                            <span class="tabular-nums" x-text="'$' + selected.subtotal"></span>
                                        </div>
                                        <div class="flex justify-between text-slate-600">
                                            <span>Tax</span>
                                            <span class="tabular-nums" x-text="'$' + selected.tax_amount"></span>
                                        </div>
                                        <div class="flex justify-between font-bold text-slate-900 text-base pt-2 border-t border-slate-200">
                                            <span>Total Paid</span>
                                            <span class="tabular-nums" x-text="'$' + selected.total_amount + ' ' + selected.currency"></span>
                                        </div>
                                    </div>

                                    <template x-if="selected.notes">
                                        <div class="text-xs text-slate-600 bg-amber-50/70 border border-amber-200/70 rounded-xl p-3">
                                            <span class="font-semibold text-amber-900">Notes: </span>
                                            <span x-text="selected.notes"></span>
                                        </div>
                                    </template>
                                </div>

                                {{-- Modal Footer Actions --}}
                                <div class="pt-4 border-t border-slate-200 flex items-center justify-between">
                                    <form :action="selected.delete_url" method="POST" onsubmit="return confirm('Delete this expense and its line items permanently?')">
                                        @csrf
                                        @method('DELETE')
                                        <button type="submit" class="inline-flex items-center gap-1.5 px-3 py-2 rounded-lg text-xs font-semibold text-rose-600 hover:bg-rose-50 transition cursor-pointer">
                                            <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                                                <path stroke-linecap="round" stroke-linejoin="round" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16" />
                                            </svg>
                                            Delete Expense
                                        </button>
                                    </form>
                                    <button type="button" @click="closeModal()" class="px-4 py-2 rounded-lg bg-slate-900 hover:bg-slate-800 text-white text-xs font-semibold transition cursor-pointer">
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
                    borderWidth: 3,
                    hoverOffset: 6,
                }]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                cutout: '66%',
                plugins: {
                    legend: {
                        position: 'bottom',
                        labels: {
                            usePointStyle: true,
                            pointStyle: 'circle',
                            padding: 14,
                            font: { size: 11, weight: '500' },
                            color: '#475569'
                        }
                    },
                    tooltip: {
                        backgroundColor: '#0f172a',
                        padding: 12,
                        cornerRadius: 10,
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
