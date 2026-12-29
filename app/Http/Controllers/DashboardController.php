<?php

namespace App\Http\Controllers;

use App\Models\Category;
use App\Models\Expense;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\View\View;

class DashboardController extends Controller
{
    public function index(Request $request): View
    {
        $user = $request->user();
        $categories = Category::accessibleBy($user->id)->orderBy('name')->get();

        // Base filtered query for the table and chart
        $filteredQuery = Expense::query()
            ->where('user_id', $user->id)
            ->with(['category', 'items']);

        $search = trim((string) $request->query('search', ''));
        $selectedCategoryId = $request->query('category_id');
        $dateFrom = $request->query('date_from');
        $dateTo = $request->query('date_to');

        if ($search !== '') {
            $filteredQuery->where(function ($q) use ($search) {
                $q->where('merchant_name', 'like', "%{$search}%")
                    ->orWhere('notes', 'like', "%{$search}%")
                    ->orWhereHas('items', fn ($iq) => $iq->where('item_name', 'like', "%{$search}%"));
            });
        }

        if ($selectedCategoryId) {
            $filteredQuery->where('category_id', $selectedCategoryId);
        }

        if ($dateFrom) {
            $filteredQuery->whereDate('transaction_date', '>=', $dateFrom);
        }

        if ($dateTo) {
            $filteredQuery->whereDate('transaction_date', '<=', $dateTo);
        }

        $expenses = (clone $filteredQuery)
            ->orderByDesc('transaction_date')
            ->orderByDesc('id')
            ->paginate(10)
            ->withQueryString();

        // KPI metrics across the user's account
        $allUserExpenses = Expense::where('user_id', $user->id);
        $totalSpend = (float) (clone $allUserExpenses)->sum('total_amount');
        $totalCount = (clone $allUserExpenses)->count();
        $averageSpend = $totalCount > 0 ? round($totalSpend / $totalCount, 2) : 0.0;

        $startOfMonth = Carbon::now()->startOfMonth()->toDateString();
        $thisMonthSpend = (float) Expense::where('user_id', $user->id)
            ->whereDate('transaction_date', '>=', $startOfMonth)
            ->sum('total_amount');

        $thisMonthCount = Expense::where('user_id', $user->id)
            ->whereDate('transaction_date', '>=', $startOfMonth)
            ->count();

        $prevMonthStart = Carbon::now()->subMonthNoOverflow()->startOfMonth()->toDateString();
        $prevMonthEnd = Carbon::now()->subMonthNoOverflow()->endOfMonth()->toDateString();
        $prevMonthSpend = (float) Expense::where('user_id', $user->id)
            ->whereBetween('transaction_date', [$prevMonthStart, $prevMonthEnd])
            ->sum('total_amount');

        $monthDeltaPercent = $prevMonthSpend > 0
            ? round((($thisMonthSpend - $prevMonthSpend) / $prevMonthSpend) * 100, 1)
            : null;

        // Category breakdown for Chart.js doughnut chart (respects active filters)
        $breakdownRows = (clone $filteredQuery)
            ->reorder()
            ->selectRaw('category_id, SUM(total_amount) as total_sum, COUNT(*) as expense_count')
            ->groupBy('category_id')
            ->get();

        $categoriesById = $categories->keyBy('id');
        $filteredTotal = max(0.0, (float) $breakdownRows->sum('total_sum'));

        $categoryBreakdown = $breakdownRows->map(function ($row) use ($categoriesById, $filteredTotal) {
            $category = $categoriesById->get($row->category_id);
            $amount = round((float) $row->total_sum, 2);

            return [
                'id' => $row->category_id,
                'name' => $category?->name ?? 'Uncategorized',
                'color' => $category?->color_hex ?? '#94A3B8',
                'total' => $amount,
                'count' => (int) $row->expense_count,
                'percentage' => $filteredTotal > 0 ? round(($amount / $filteredTotal) * 100, 1) : 0.0,
            ];
        })->sortByDesc('total')->values();

        $topCategory = $categoryBreakdown->first();

        // Prepare JSON payload for the Alpine.js Expense Detail Modal
        $expensesModalMap = $expenses->getCollection()->mapWithKeys(function (Expense $expense) {
            return [
                $expense->id => [
                    'id' => $expense->id,
                    'merchant_name' => $expense->merchant_name,
                    'transaction_date' => $expense->transaction_date?->format('M d, Y'),
                    'category_name' => $expense->category?->name ?? 'Uncategorized',
                    'category_color' => $expense->category?->color_hex ?? '#64748B',
                    'currency' => $expense->currency,
                    'subtotal' => number_format((float) $expense->subtotal, 2),
                    'tax_amount' => number_format((float) $expense->tax_amount, 2),
                    'total_amount' => number_format((float) $expense->total_amount, 2),
                    'receipt_image_url' => $expense->receipt_image_url,
                    'notes' => $expense->notes,
                    'delete_url' => route('expenses.destroy', $expense),
                    'items' => $expense->items->map(fn ($item) => [
                        'item_name' => $item->item_name,
                        'quantity' => rtrim(rtrim(number_format((float) $item->quantity, 2), '0'), '.'),
                        'unit_price' => number_format((float) $item->unit_price, 2),
                        'total_price' => number_format((float) $item->total_price, 2),
                    ])->values()->all(),
                ],
            ];
        });

        return view('dashboard', [
            'expenses' => $expenses,
            'categories' => $categories,
            'kpis' => [
                'total_spend' => $totalSpend,
                'total_count' => $totalCount,
                'this_month_spend' => $thisMonthSpend,
                'this_month_count' => $thisMonthCount,
                'month_delta_percent' => $monthDeltaPercent,
                'average_spend' => $averageSpend,
                'top_category' => $topCategory,
            ],
            'categoryBreakdown' => $categoryBreakdown,
            'filteredTotal' => $filteredTotal,
            'expensesModalMap' => $expensesModalMap,
            'filters' => [
                'search' => $search,
                'category_id' => $selectedCategoryId,
                'date_from' => $dateFrom,
                'date_to' => $dateTo,
            ],
        ]);
    }
}
