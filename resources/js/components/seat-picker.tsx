import { Armchair, BatteryCharging, LampDesk, Lock, VolumeX } from 'lucide-react';
import React, { useMemo } from 'react';

export function SeatLegend({ showOccupied = true }: { showOccupied?: boolean }) {
    return (
        <div className="flex flex-wrap gap-2 text-[12px] font-extrabold">
            <span className="inline-flex items-center gap-1.5 rounded-full bg-[#f2f7f0] px-3 py-1.5 text-[#14532d]"><span className="h-3 w-3 rounded bg-[#14532d]" /> Available</span>
            <span className="inline-flex items-center gap-1.5 rounded-full bg-[#fffbeb] px-3 py-1.5 text-amber-800"><span className="h-3 w-3 rounded bg-[#fef3c7] ring-1 ring-amber-300" /> Premium available</span>
            {showOccupied && <span className="inline-flex items-center gap-1.5 rounded-full bg-slate-100 px-3 py-1.5 text-slate-500"><span className="h-3 w-3 rounded bg-slate-300" /> Occupied this slot</span>}
            <span className="inline-flex items-center gap-1.5 rounded-full bg-sky-50 px-3 py-1.5 text-sky-800"><span className="h-3 w-3 rounded bg-sky-500" /> Selected</span>
        </div>
    );
}

export default function SeatPicker({ seats, selectedId, onSelect }: {
    seats: any[]; selectedId?: number | null; onSelect?: (seat: any) => void;
}) {
    const sections = useMemo(() => {
        const map = new Map<string, any[]>();
        (seats || []).forEach((s: any) => {
            if (!map.has(s.section)) map.set(s.section, []);
            map.get(s.section)!.push(s);
        });
        return [...map.entries()];
    }, [seats]);
    const cls = (s: any) => {
        if (selectedId === s.id) return 'bg-sky-500 text-white ring-sky-600 shadow-lg';
        if (!s.available || s.status !== 'active') return 'cursor-not-allowed bg-slate-200 text-slate-400 ring-slate-300';
        if (s.seat_type === 'premium') return 'bg-[#fef3c7] text-amber-900 ring-amber-300 hover:ring-amber-500 hover:-translate-y-0.5';
        return 'bg-[#14532d] text-[#fef3c7] ring-[#14532d] hover:ring-[#052e16] hover:-translate-y-0.5';
    };
    return (
        <div>
            <div className="sf-gradient rounded-2xl px-5 py-3 text-center text-sm font-extrabold uppercase tracking-[.2em] text-[#fef3c7]">
                <VolumeX size={15} className="mr-2 inline" /> Complete silence zone — entrance
            </div>
            {sections.map(([section, list]) => (
                <div key={section} className="mt-6">
                    <h3 className="flex items-center gap-3 text-sm font-black uppercase tracking-wide text-slate-700">
                        {section}
                        <span className="rounded-full bg-[#e2efe0] px-2.5 py-0.5 text-[11px] font-extrabold text-[#14532d]">
                            {list.filter((s: any) => s.available && s.status === 'active').length}/{list.length} free
                        </span>
                        <span className="h-px flex-1 bg-slate-200" />
                    </h3>
                    <div className="mt-3 grid grid-cols-4 gap-2 sm:grid-cols-6 md:grid-cols-8 xl:grid-cols-10">
                        {list.map((s: any) => {
                            const free = s.available && s.status === 'active';
                            return (
                                <button type="button" key={s.id} disabled={!free && selectedId !== s.id}
                                    onClick={() => free && onSelect?.(s)}
                                    title={free ? `${s.seat_number} · ${s.seat_type} · locker ${s.locker_number || '—'}` : `${s.seat_number} · occupied for this slot`}
                                    className={`rounded-2xl px-2 py-3 text-center ring-2 ring-inset transition ${cls(s)}`}>
                                    <Armchair size={17} className="mx-auto" />
                                    <span className="mt-1 block text-[13px] font-black leading-none">{s.seat_number}</span>
                                    <span className="mt-1.5 flex items-center justify-center gap-1 opacity-80">
                                        {s.has_locker && <Lock size={11} />}
                                        {s.has_charging && <BatteryCharging size={12} />}
                                        {s.has_light && <LampDesk size={12} />}
                                    </span>
                                </button>
                            );
                        })}
                    </div>
                </div>
            ))}
        </div>
    );
}

export const statusBadge = (status: string) => ({
    pending: 'bg-amber-100 text-amber-800', active: 'bg-emerald-100 text-emerald-800',
    paused: 'bg-sky-100 text-sky-800', grace: 'bg-orange-100 text-orange-800', cancelled: 'bg-slate-200 text-slate-600',
    expired: 'bg-red-100 text-red-700', rejected: 'bg-red-100 text-red-700',
    waiting: 'bg-amber-100 text-amber-800', notified: 'bg-sky-100 text-sky-800',
    converted: 'bg-emerald-100 text-emerald-800',
} as any)[status] ?? 'bg-slate-100 text-slate-700';

export const fmtDate = (d?: string | null) =>
    d ? new Date(d + (d.length === 10 ? 'T00:00:00' : '')).toLocaleDateString('en-IN', { day: 'numeric', month: 'short', year: 'numeric' }) : '—';
