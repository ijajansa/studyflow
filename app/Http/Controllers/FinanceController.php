<?php
namespace App\Http\Controllers;

use App\Http\Controllers\Concerns\ScopesBranches;
use App\Models\AttendanceSession;
use App\Models\AuditLog;
use App\Models\BranchExpense;
use App\Models\FeeLedgerEntry;
use App\Models\Membership;
use App\Models\RecurringExpenseTemplate;
use Illuminate\Http\Request;
use Inertia\Inertia;

/** Phase 5: branch expenses, recurring expenses, P&L and owner reports. */
class FinanceController extends Controller
{
    use ScopesBranches;

    public function expenses(Request $request)
    {
        $branches = $this->branchQuery($request)->orderBy('id')->get(['id', 'name', 'city', 'monthly_rent']);
        $branchIds = $branches->pluck('id');
        $q = BranchExpense::whereIn('branch_id', $branchIds)->with(['branch:id,name,city', 'creator:id,name']);
        if ($request->filled('branch_id')) $q->where('branch_id', $request->integer('branch_id'));
        if ($request->filled('category')) $q->where('category', $request->category);
        if ($request->filled('month')) {
            $q->whereYear('expense_date', substr($request->month, 0, 4))
              ->whereMonth('expense_date', substr($request->month, 5, 2));
        }
        $monthQ = BranchExpense::whereIn('branch_id', $branchIds)
            ->whereDate('expense_date', '>=', today()->startOfMonth());
        return Inertia::render('panel/expenses', [
            'branches' => $branches,
            'expenses' => $q->orderByDesc('expense_date')->orderByDesc('id')->paginate(20)->withQueryString(),
            'templates' => RecurringExpenseTemplate::whereIn('branch_id', $branchIds)
                ->with('branch:id,name,city')->orderByDesc('id')->get(),
            'stats' => [
                'month_total' => (int) (clone $monthQ)->sum('amount'),
                'month_rent' => (int) (clone $monthQ)->where('category', 'rent')->sum('amount'),
                'by_category' => (clone $monthQ)->selectRaw('category, SUM(amount) as total')
                    ->groupBy('category')->pluck('total', 'category'),
            ],
            'categories' => BranchExpense::CATEGORIES,
            'filters' => (object) $request->only(['branch_id', 'category', 'month']),
        ]);
    }

    public function storeExpense(Request $request)
    {
        $data = $this->validateExpense($request);
        $branch = $this->resolveBranch($request, $data['branch_id']);
        $expense = BranchExpense::create([...$data, 'branch_id' => $branch->id,
            'created_by' => $request->user()->id]);
        AuditLog::log('expense.create', "Expense ₹{$expense->amount} ({$expense->category}) {$expense->title} at {$branch->name}",
            $branch->id, 'BranchExpense', $expense->id);
        return back()->with('success', 'Expense recorded.');
    }

    public function updateExpense(Request $request, int $expense)
    {
        $model = $this->resolveExpense($request, $expense);
        $data = $this->validateExpense($request);
        $branch = $this->resolveBranch($request, $data['branch_id']);
        $model->update([...$data, 'branch_id' => $branch->id]);
        AuditLog::log('expense.update', "Expense updated ₹{$model->amount} {$model->title}", $branch->id, 'BranchExpense', $model->id);
        return back()->with('success', 'Expense updated.');
    }

    public function deleteExpense(Request $request, int $expense)
    {
        $model = $this->resolveExpense($request, $expense);
        AuditLog::log('expense.delete', "Expense deleted ₹{$model->amount} {$model->title}", $model->branch_id, 'BranchExpense', $model->id);
        $model->delete();
        return back()->with('success', 'Expense deleted.');
    }

    public function storeTemplate(Request $request)
    {
        $data = $request->validate([
            'branch_id' => 'required|integer',
            'category' => 'required|in:' . implode(',', BranchExpense::CATEGORIES),
            'title' => 'required|string|max:160', 'amount' => 'required|integer|min:1',
            'day_of_month' => 'required|integer|min:1|max:28',
            'payment_mode' => 'nullable|string|max:20',
        ]);
        $branch = $this->resolveBranch($request, $data['branch_id']);
        RecurringExpenseTemplate::create([...$data, 'branch_id' => $branch->id,
            'created_by' => $request->user()->id]);
        // Create this month's expense immediately if the day has passed.
        $created = \App\Services\AutomationService::recurringExpenses($branch->id);
        return back()->with('success', 'Recurring expense saved — auto-creates every month'
            . ($created ? " ({$created} created for this month)." : '.'));
    }

    public function toggleTemplate(Request $request, int $template)
    {
        $branchIds = $this->branchQuery($request)->pluck('id');
        $t = RecurringExpenseTemplate::whereIn('branch_id', $branchIds)->findOrFail($template);
        $t->update(['is_active' => !$t->is_active]);
        return back()->with('success', $t->is_active ? 'Recurring expense resumed.' : 'Recurring expense paused.');
    }

    public function deleteTemplate(Request $request, int $template)
    {
        $branchIds = $this->branchQuery($request)->pluck('id');
        RecurringExpenseTemplate::whereIn('branch_id', $branchIds)->findOrFail($template)->delete();
        return back()->with('success', 'Recurring template deleted (past expenses kept).');
    }

    /** P&L + occupancy/revenue + plan/slot breakup. */
    public function reports(Request $request)
    {
        $branches = $this->branchQuery($request)->orderBy('id')->get();
        $branchIds = $branches->pluck('id');
        $from = $request->filled('from') ? \Carbon\Carbon::parse($request->from)->startOfDay() : today()->startOfMonth();
        $to = $request->filled('to') ? \Carbon\Carbon::parse($request->to)->endOfDay() : today()->endOfMonth();
        if ($request->filled('branch_id')) {
            $branch = $this->resolveBranch($request, $request->integer('branch_id'));
            $branchIds = collect([$branch->id]);
            $branches = collect([$branch]);
        }

        $payments = FeeLedgerEntry::whereIn('branch_id', $branchIds)->where('entry_type', 'payment')
            ->whereDate('entry_date', '>=', $from)->whereDate('entry_date', '<=', $to);
        $refunds = FeeLedgerEntry::whereIn('branch_id', $branchIds)->where('entry_type', 'refund')
            ->whereDate('entry_date', '>=', $from)->whereDate('entry_date', '<=', $to);
        $income = (int) (clone $payments)->sum('amount') - (int) (clone $refunds)->sum('amount');
        $expensesQ = BranchExpense::whereIn('branch_id', $branchIds)
            ->whereDate('expense_date', '>=', $from)->whereDate('expense_date', '<=', $to);
        $expenseTotal = (int) (clone $expensesQ)->sum('amount');

        $perBranch = $branches->map(function ($b) use ($from, $to) {
            $inc = (int) FeeLedgerEntry::where('branch_id', $b->id)->where('entry_type', 'payment')
                    ->whereDate('entry_date', '>=', $from)->whereDate('entry_date', '<=', $to)->sum('amount')
                - (int) FeeLedgerEntry::where('branch_id', $b->id)->where('entry_type', 'refund')
                    ->whereDate('entry_date', '>=', $from)->whereDate('entry_date', '<=', $to)->sum('amount');
            $exp = (int) BranchExpense::where('branch_id', $b->id)
                ->whereDate('expense_date', '>=', $from)->whereDate('expense_date', '<=', $to)->sum('amount');
            $seats = max(1, $b->activeSeats()->count());
            $allocated = Membership::where('branch_id', $b->id)->where('status', 'active')
                ->whereDate('start_date', '<=', today())->whereDate('end_date', '>=', today())
                ->distinct()->count('seat_id');
            $sessions = AttendanceSession::where('branch_id', $b->id)
                ->whereDate('attendance_date', '>=', $from)->whereDate('attendance_date', '<=', $to)->get();
            return [
                'id' => $b->id, 'name' => $b->name, 'city' => $b->city, 'owner' => $b->owner?->name,
                'income' => $inc, 'expenses' => $exp, 'profit' => $inc - $exp,
                'margin_percent' => $inc > 0 ? (int) round(($inc - $exp) * 100 / $inc) : 0,
                'seats' => $seats, 'allocated_seats' => $allocated,
                'utilisation_percent' => (int) round($allocated * 100 / $seats),
                'revenue_per_seat' => (int) round($inc / $seats),
                'visits' => $sessions->count(),
                'study_minutes' => (int) $sessions->sum(fn ($s) => $s->live_study_minutes),
                'active_members' => Membership::where('branch_id', $b->id)->where('status', 'active')->count(),
                'dues' => (int) Membership::where('branch_id', $b->id)
                    ->whereIn('status', ['active', 'grace', 'paused'])->get()->sum(fn ($m) => $m->balance),
            ];
        })->sortByDesc('profit')->values();

        // Income breakup: charges by category + plan/slot (plan & renewal charges joined to membership)
        $byCategory = FeeLedgerEntry::whereIn('branch_id', $branchIds)->where('entry_type', 'charge')
            ->whereDate('entry_date', '>=', $from)->whereDate('entry_date', '<=', $to)
            ->selectRaw('category, SUM(amount) as total, COUNT(*) as n')->groupBy('category')
            ->orderByDesc('total')->get();
        $bySlot = FeeLedgerEntry::whereIn('fee_ledger_entries.branch_id', $branchIds)
            ->where('fee_ledger_entries.entry_type', 'charge')
            ->whereIn('fee_ledger_entries.category', ['plan', 'renewal'])
            ->whereDate('fee_ledger_entries.entry_date', '>=', $from)
            ->whereDate('fee_ledger_entries.entry_date', '<=', $to)
            ->join('memberships', 'memberships.id', '=', 'fee_ledger_entries.membership_id')
            ->join('timing_slots', 'timing_slots.id', '=', 'memberships.timing_slot_id')
            ->selectRaw('timing_slots.name as slot, memberships.plan_duration as duration, SUM(fee_ledger_entries.amount) as total, COUNT(*) as n')
            ->groupBy('timing_slots.name', 'memberships.plan_duration')
            ->orderByDesc('total')->get();
        $expenseByCategory = (clone $expensesQ)
            ->selectRaw('category, SUM(amount) as total, COUNT(*) as n')->groupBy('category')
            ->orderByDesc('total')->get();

        // 6-month trend income vs expenses
        $trend = collect(range(5, 0))->map(function ($back) use ($branchIds) {
            $start = today()->subMonths($back)->startOfMonth();
            $end = $start->copy()->endOfMonth();
            $inc = (int) FeeLedgerEntry::whereIn('branch_id', $branchIds)->where('entry_type', 'payment')
                    ->whereDate('entry_date', '>=', $start)->whereDate('entry_date', '<=', $end)->sum('amount')
                - (int) FeeLedgerEntry::whereIn('branch_id', $branchIds)->where('entry_type', 'refund')
                    ->whereDate('entry_date', '>=', $start)->whereDate('entry_date', '<=', $end)->sum('amount');
            $exp = (int) BranchExpense::whereIn('branch_id', $branchIds)
                ->whereDate('expense_date', '>=', $start)->whereDate('expense_date', '<=', $end)->sum('amount');
            return ['month' => $start->format('M Y'), 'income' => $inc, 'expenses' => $exp, 'profit' => $inc - $exp];
        });

        return Inertia::render('panel/reports', [
            'branches' => $this->branchQuery($request)->orderBy('id')->get(['id', 'name', 'city']),
            'from' => $from->toDateString(), 'to' => $to->toDateString(),
            'filters' => (object) $request->only(['branch_id', 'from', 'to']),
            'totals' => ['income' => $income, 'expenses' => $expenseTotal, 'profit' => $income - $expenseTotal,
                'margin_percent' => $income > 0 ? (int) round(($income - $expenseTotal) * 100 / $income) : 0],
            'per_branch' => $perBranch, 'by_category' => $byCategory, 'by_slot' => $bySlot,
            'expense_by_category' => $expenseByCategory, 'trend' => $trend,
        ]);
    }

    public function exportReports(Request $request)
    {
        $branchIds = $this->branchQuery($request)->pluck('id');
        if ($request->filled('branch_id')) $branchIds = collect([$this->resolveBranch($request, $request->integer('branch_id'))->id]);
        $from = $request->filled('from') ? $request->from : today()->startOfMonth()->toDateString();
        $to = $request->filled('to') ? $request->to : today()->endOfMonth()->toDateString();
        $ledger = FeeLedgerEntry::whereIn('branch_id', $branchIds)
            ->whereDate('entry_date', '>=', $from)->whereDate('entry_date', '<=', $to)
            ->with(['branch', 'student', 'membership'])->orderByDesc('entry_date')->orderByDesc('id')->limit(5000)->get();
        $expenses = BranchExpense::whereIn('branch_id', $branchIds)
            ->whereDate('expense_date', '>=', $from)->whereDate('expense_date', '<=', $to)
            ->with('branch')->orderByDesc('expense_date')->limit(5000)->get();

        return response()->streamDownload(function () use ($ledger, $expenses) {
            $out = fopen('php://output', 'w');
            fputcsv($out, ['StudyFlow P&L export']);
            fputcsv($out, ['Type', 'Date', 'Branch', 'Category', 'Detail', 'Amount (INR)']);
            foreach ($ledger as $e) {
                fputcsv($out, [$e->entry_type, $e->entry_date->toDateString(), $e->branch?->name,
                    $e->category, ($e->student?->name ?? '') . ' ' . ($e->membership?->code ?? ''), $e->amount]);
            }
            foreach ($expenses as $x) {
                fputcsv($out, ['expense', $x->expense_date->toDateString(), $x->branch?->name,
                    $x->category, $x->title, $x->amount]);
            }
            fclose($out);
        }, 'studyflow-pl-' . $from . '-to-' . $to . '.csv', ['Content-Type' => 'text/csv']);
    }

    private function validateExpense(Request $request): array
    {
        return $request->validate([
            'branch_id' => 'required|integer',
            'category' => 'required|in:' . implode(',', BranchExpense::CATEGORIES),
            'title' => 'required|string|max:160', 'amount' => 'required|integer|min:1',
            'expense_date' => 'required|date', 'payment_mode' => 'nullable|string|max:20',
            'notes' => 'nullable|string|max:500',
        ]);
    }

    private function resolveExpense(Request $request, int $id): BranchExpense
    {
        $branchIds = $this->branchQuery($request)->pluck('id');
        return BranchExpense::whereIn('branch_id', $branchIds)->findOrFail($id);
    }
}
