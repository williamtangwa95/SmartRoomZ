<?php

namespace App\Http\Controllers;

use App\Models\Expense;
use App\Models\Hotel;
use App\Models\Staff;
use Carbon\Carbon;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;

class ExpenseController extends Controller
{
    private function canViewAllExpenses(?Staff $user): bool
    {
        return $user !== null && $user->canAccessManagement();
    }

    private function authorizeExpenseRecord(Expense $expense): ?RedirectResponse
    {
        /** @var Staff|null $user */
        $user = Auth::user();

        if (! $this->canViewAllExpenses($user) && (int) $expense->staffID !== (int) $user?->staffID) {
            return redirect()->route('expenses.index')->with('swal', [
                'text' => 'You can only manage expenses that you registered.',
                'icon' => 'error',
            ]);
        }

        return null;
    }

    public function index(): View
    {
        /** @var Staff|null $authUser */
        $authUser = Auth::user();
        $canViewAll = $this->canViewAllExpenses($authUser);

        $hotel = $this->currentHotel();
        $now = Carbon::now('Africa/Nairobi');
        $today = $now->toDateString();
        $monthStart = $now->copy()->startOfMonth()->toDateString();
        $monthEnd = $now->copy()->endOfMonth()->toDateString();

        $query = Expense::query()
            ->with('staff')
            ->orderByDesc('expense_date')
            ->orderByDesc('expenseID');

        if (! $canViewAll) {
            $query->where('staffID', $authUser?->staffID);
        }

        $expenses = $query->get();

        $totalExpenses = (float) $expenses->sum('amount');
        $monthExpenses = (float) $expenses->filter(function (Expense $e) use ($monthStart, $monthEnd) {
            $d = $e->expense_date?->format('Y-m-d') ?? '';

            return $d >= $monthStart && $d <= $monthEnd;
        })->sum('amount');

        $todayExpenses = (float) $expenses->filter(function (Expense $e) use ($today) {
            return ($e->expense_date?->format('Y-m-d') ?? '') === $today;
        })->sum('amount');

        $cashExpenses = (float) $expenses->where('payment_method', 'Cash')->sum('amount');
        $totalCount = $expenses->count();

        return view('expenses.index', compact(
            'hotel',
            'expenses',
            'totalExpenses',
            'monthExpenses',
            'todayExpenses',
            'cashExpenses',
            'totalCount',
            'canViewAll'
        ));
    }

    public function create(): View
    {
        $hotel = $this->currentHotel();
        $categories = Expense::CATEGORIES;
        $methods = Expense::METHODS;
        $today = Carbon::now('Africa/Nairobi')->toDateString();

        return view('expenses.create', compact('hotel', 'categories', 'methods', 'today'));
    }

    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'title' => ['required', 'string', 'max:150'],
            'category' => ['required', 'string', 'in:'.implode(',', Expense::CATEGORIES)],
            'amount' => ['required', 'numeric', 'gt:0'],
            'payment_method' => ['required', 'string', 'in:'.implode(',', Expense::METHODS)],
            'expense_date' => ['required', 'date'],
            'reference_no' => ['nullable', 'string', 'max:100'],
            'description' => ['nullable', 'string', 'max:1000'],
        ]);

        Expense::create([
            'title' => trim($validated['title']),
            'category' => $validated['category'],
            'amount' => $validated['amount'],
            'payment_method' => $validated['payment_method'],
            'expense_date' => $validated['expense_date'],
            'reference_no' => isset($validated['reference_no']) && trim($validated['reference_no']) !== '' ? trim($validated['reference_no']) : null,
            'description' => isset($validated['description']) && trim($validated['description']) !== '' ? trim($validated['description']) : null,
            'staffID' => Auth::id(),
        ]);

        return redirect()->route('expenses.index')->with('swal', [
            'text' => 'Expense registered successfully.',
            'icon' => 'success',
        ]);
    }

    public function edit(Expense $expense): View|RedirectResponse
    {
        if ($denied = $this->authorizeExpenseRecord($expense)) {
            return $denied;
        }

        $hotel = $this->currentHotel();
        $categories = Expense::CATEGORIES;
        $methods = Expense::METHODS;

        return view('expenses.edit', compact('hotel', 'expense', 'categories', 'methods'));
    }

    public function update(Request $request, Expense $expense): RedirectResponse
    {
        if ($denied = $this->authorizeExpenseRecord($expense)) {
            return $denied;
        }

        $validated = $request->validate([
            'title' => ['required', 'string', 'max:150'],
            'category' => ['required', 'string', 'in:'.implode(',', Expense::CATEGORIES)],
            'amount' => ['required', 'numeric', 'gt:0'],
            'payment_method' => ['required', 'string', 'in:'.implode(',', Expense::METHODS)],
            'expense_date' => ['required', 'date'],
            'reference_no' => ['nullable', 'string', 'max:100'],
            'description' => ['nullable', 'string', 'max:1000'],
        ]);

        $expense->update([
            'title' => trim($validated['title']),
            'category' => $validated['category'],
            'amount' => $validated['amount'],
            'payment_method' => $validated['payment_method'],
            'expense_date' => $validated['expense_date'],
            'reference_no' => isset($validated['reference_no']) && trim($validated['reference_no']) !== '' ? trim($validated['reference_no']) : null,
            'description' => isset($validated['description']) && trim($validated['description']) !== '' ? trim($validated['description']) : null,
        ]);

        return redirect()->route('expenses.index')->with('swal', [
            'text' => 'Expense updated successfully.',
            'icon' => 'success',
        ]);
    }

    public function destroy(Expense $expense): RedirectResponse
    {
        if ($denied = $this->authorizeExpenseRecord($expense)) {
            return $denied;
        }

        $expense->delete();

        return redirect()->route('expenses.index')->with('swal', [
            'text' => 'Expense deleted successfully.',
            'icon' => 'success',
        ]);
    }
}
