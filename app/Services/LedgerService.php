<?php
namespace App\Services;

use App\Models\FeeLedgerEntry;
use App\Models\Membership;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;

/**
 * Fee ledger — single source of truth for membership money.
 * Balance owed = charges + refunds paid out - payments received.
 * A deposit release is credited as a payment-category entry, then the
 * cash refund payout is a refund entry, bringing a settled membership
 * back to zero. Membership total_amount (= charges + refunds) and
 * amount_paid (= payments) are synced caches, balance = total - paid.
 */
class LedgerService
{
    public static function balance(Membership $m): int
    {
        $charges = (int) FeeLedgerEntry::where('membership_id', $m->id)->where('entry_type', 'charge')->sum('amount');
        $refunds = (int) FeeLedgerEntry::where('membership_id', $m->id)->where('entry_type', 'refund')->sum('amount');
        $payments = (int) FeeLedgerEntry::where('membership_id', $m->id)->where('entry_type', 'payment')->sum('amount');
        return $charges + $refunds - $payments;
    }

    public static function sync(Membership $m): Membership
    {
        $charges = (int) FeeLedgerEntry::where('membership_id', $m->id)->where('entry_type', 'charge')->sum('amount');
        $refunds = (int) FeeLedgerEntry::where('membership_id', $m->id)->where('entry_type', 'refund')->sum('amount');
        $payments = (int) FeeLedgerEntry::where('membership_id', $m->id)->where('entry_type', 'payment')->sum('amount');
        if ($charges === 0 && $payments === 0 && $refunds === 0) return $m;
        $total = $charges + $refunds;
        $m->forceFill([
            'total_amount' => $total,
            'amount_paid' => $payments,
            'payment_status' => $payments >= $total ? 'paid' : ($payments > 0 ? 'partial' : 'unpaid'),
        ])->save();
        return $m->fresh();
    }

    /** Idempotent opening charges (+ opening payment) for a membership. */
    public static function initialCharges(Membership $m, ?int $createdBy = null, ?string $paymentMode = null): void
    {
        DB::transaction(function () use ($m, $createdBy, $paymentMode) {
            $m = Membership::where('id', $m->id)->lockForUpdate()->firstOrFail();
            foreach (['admission' => $m->admission_fee, 'plan' => $m->plan_fee, 'locker_deposit' => $m->locker_deposit] as $cat => $amt) {
                if ((int) $amt > 0) {
                    self::add($m, 'charge', $cat, (int) $amt, [
                        'reference' => "initial:{$m->id}:{$cat}",
                        'entry_date' => $m->start_date, 'due_date' => $m->start_date,
                        'notes' => ucfirst(str_replace('_', ' ', $cat)) . ' charge',
                        'created_by' => $createdBy,
                    ]);
                }
            }
            if ((int) $m->amount_paid > 0 && !FeeLedgerEntry::where('reference', "initial:{$m->id}:payment")->exists()) {
                self::add($m, 'payment', 'payment', (int) $m->amount_paid, [
                    'reference' => "initial:{$m->id}:payment",
                    'entry_date' => $m->start_date,
                    'payment_mode' => $paymentMode ?? $m->payment_mode,
                    'notes' => 'Admission payment', 'created_by' => $createdBy, 'receipt' => true,
                ]);
            }
            if ($m->locker_deposit > 0 && $m->deposit_status === 'none') {
                $m->update(['deposit_status' => in_array($m->status, Membership::HOLDING, true) ? 'held' : 'settlement_pending']);
            }
            self::sync($m);
        });
    }

    /**
     * Add an entry (idempotent when reference given) and sync membership totals.
     * Returns the entry.
     */
    public static function add(Membership $m, string $type, string $category, int $amount, array $opts = []): FeeLedgerEntry
    {
        return DB::transaction(function () use ($m, $type, $category, $amount, $opts) {
            $m = Membership::where('id', $m->id)->lockForUpdate()->firstOrFail();
            if (!empty($opts['reference'])) {
                $existing = FeeLedgerEntry::where('reference', $opts['reference'])->first();
                if ($existing) return $existing;
            }
            $entry = FeeLedgerEntry::create([
                'membership_id' => $m->id, 'branch_id' => $opts['branch_id'] ?? $m->branch_id,
                'student_id' => $m->student_id, 'entry_type' => $type, 'category' => $category,
                'amount' => $amount, 'balance_after' => 0,
                'entry_date' => isset($opts['entry_date']) ? Carbon::parse($opts['entry_date'])->toDateString() : today()->toDateString(),
                'due_date' => isset($opts['due_date']) && $opts['due_date'] ? Carbon::parse($opts['due_date'])->toDateString() : null,
                'payment_mode' => $opts['payment_mode'] ?? null,
                'reference' => $opts['reference'] ?? null,
                'notes' => $opts['notes'] ?? null,
                'created_by' => $opts['created_by'] ?? null,
            ]);
            $balance = self::balance($m);
            $entry->update([
                'balance_after' => $balance,
                'receipt_code' => ($opts['receipt'] ?? in_array($type, ['payment', 'refund'], true))
                    ? 'SFR' . str_pad((string) $entry->id, 6, '0', STR_PAD_LEFT) : null,
            ]);
            self::sync($m);
            return $entry->fresh();
        });
    }

    public static function recordPayment(Membership $m, int $amount, string $mode, ?int $by = null, ?string $reference = null, ?string $notes = null, $entryDate = null): FeeLedgerEntry
    {
        self::initialCharges($m, $by);
        return self::add($m, 'payment', 'payment', $amount, [
            'payment_mode' => $mode, 'created_by' => $by, 'reference' => $reference,
            'notes' => $notes ?? 'Fee payment', 'entry_date' => $entryDate ?? today(), 'receipt' => true,
        ]);
    }

    /** Late fee for an overdue balance, once per membership end-date period. */
    public static function applyLateFeeIfDue(Membership $m, ?int $by = null): ?FeeLedgerEntry
    {
        $branch = $m->branch;
        if (!$branch || (int) $branch->late_fee_amount <= 0) return null;
        self::initialCharges($m, $by);
        if (self::balance($m->fresh()) <= 0) return null;
        $dueAfter = $m->end_date->copy()->addDays((int) $branch->late_fee_after_days);
        if (today()->lte($dueAfter)) return null;
        $ref = "late:{$m->id}:{$m->end_date->toDateString()}";
        if (FeeLedgerEntry::where('reference', $ref)->exists()) return null;
        $entry = self::add($m, 'charge', 'late_fee', (int) $branch->late_fee_amount, [
            'reference' => $ref, 'due_date' => today(), 'created_by' => $by,
            'notes' => "Late fee — balance overdue beyond {$branch->late_fee_after_days} day(s) after {$m->end_date->format('d M Y')}",
        ]);
        MembershipService::notify($m->student, 'Late fee applied',
            "A late fee of ₹" . number_format((int) $branch->late_fee_amount) . " was applied to membership {$m->code} at {$branch->name}. Please clear your dues.",
            '/account/payments', 'payment');
        return $entry;
    }

    public static function present(FeeLedgerEntry $e): array
    {
        return [
            'id' => $e->id, 'entry_type' => $e->entry_type, 'category' => $e->category,
            'amount' => $e->amount, 'balance_after' => $e->balance_after,
            'entry_date' => $e->entry_date->toDateString(),
            'due_date' => $e->due_date?->toDateString(),
            'payment_mode' => $e->payment_mode, 'receipt_code' => $e->receipt_code,
            'notes' => $e->notes, 'created_at' => $e->created_at->toDateTimeString(),
            'membership_code' => $e->membership?->code,
            'branch' => $e->branch ? ['name' => $e->branch->name, 'city' => $e->branch->city] : null,
            'student' => $e->student ? ['name' => $e->student->name, 'phone' => $e->student->phone] : null,
        ];
    }
}
