import { inr } from '@/lib';
import { Lock } from 'lucide-react';
import React from 'react';

/**
 * Dedicated locker picker. A locker is personal storage blocked in ALL
 * slots, so occupied lockers show who holds them and cannot be picked;
 * the student may take a different free locker or no locker (no deposit).
 * value: '' = any free locker, 'none' = no locker, otherwise locker id.
 */
export default function LockerSelect({ lockers = [], value, onChange, deposit, error }: any) {
    const free = lockers.filter((l: any) => l.available);
    return (
        <div className="rounded-xl bg-[#f6f8f3] px-3.5 py-3">
            <label className="sf-label !mb-1.5 flex items-center gap-1.5">
                <Lock size={14} className="text-[#14532d]" /> Personal locker · refundable deposit {inr(deposit)}
            </label>
            <select value={value} onChange={(e) => onChange(e.target.value)} className="sf-input">
                <option value="">Any free locker ({free.length} free)</option>
                <option value="none">No locker — no deposit</option>
                {lockers.map((l: any) => (
                    <option key={l.id} value={l.id} disabled={!l.available}>
                        Locker {l.number}{l.available ? ' — free' :
                            l.status !== 'active' ? ` — ${l.status}` :
                            ` — dedicated to ${l.holder?.student ?? 'a student'} (${l.holder?.slot ?? ''} slot, all slots blocked)`}
                    </option>
                ))}
            </select>
            <p className="mt-1.5 text-[12px] font-medium leading-relaxed text-slate-500">
                Your locker is only yours — books stay inside, so it stays blocked in every timing slot,
                even when another student uses your seat in a different slot.
            </p>
            {error && <span className="sf-error">{error}</span>}
        </div>
    );
}
