import SeatEditModal from '@/components/seat-edit';
import { Empty } from '@/components/ui';
import PanelLayout from '@/layouts/panel-layout';
import { Head, Link, router } from '@inertiajs/react';
import { Armchair, BatteryCharging, LampDesk, Lock, UserPlus, VolumeX } from 'lucide-react';
import React, { useMemo, useState } from 'react';

export default function SeatMap({ branches, branch, seats, counts, canManage, slots, slot, date, occupied }: any) {
    const [editSeat, setEditSeat] = useState<any>(null);
    const sections = useMemo(() => {
        const map = new Map<string, any[]>();
        seats.forEach((s: any) => { if (!map.has(s.section)) map.set(s.section, []); map.get(s.section)!.push(s); });
        return [...map.entries()];
    }, [seats]);
    const go = (patch: any) => router.get('/panel/seat-map',
        { branch_id: branch?.id, slot_id: slot?.id, date, ...patch }, { preserveScroll: true });
    const seatCls = (s: any) => {
        if (s.occupant) return s.occupant.status === 'pending'
            ? 'bg-amber-400 text-amber-950 ring-amber-500 hover:ring-amber-600'
            : s.occupant.status === 'paused'
                ? 'bg-sky-500 text-white ring-sky-600 hover:ring-sky-700'
                : 'bg-red-500 text-white ring-red-600 hover:ring-red-700';
        if (s.status === 'maintenance') return 'bg-amber-100 text-amber-800 ring-amber-300 hover:ring-amber-500';
        if (s.status === 'disabled') return 'bg-slate-200 text-slate-500 ring-slate-300 hover:ring-slate-400';
        if (s.seat_type === 'premium') return 'bg-[#fef3c7] text-amber-900 ring-amber-300 hover:ring-amber-500';
        return 'bg-[#14532d] text-[#fef3c7] ring-[#14532d] hover:ring-[#052e16]';
    };
    return (
        <PanelLayout title="Seat Map · Live Occupancy" sub={branch ? `${branch.name} · ${branch.city} — ${slot?.name} slot on ${date}` : 'Create a branch first'}
            actions={branch && <>
                <Link href={`/panel/members/admission?branch_id=${branch.id}&slot_id=${slot?.id}`} className="sf-pbtn sf-pbtn-primary"><UserPlus size={16} /> New Admission</Link>
                <Link href={`/panel/seats?branch_id=${branch.id}`} className="sf-pbtn sf-pbtn-ghost"><Armchair size={16} /> Seat List</Link>
            </>}>
            <Head title="Seat Map" />
            {!branch ? (
                <div className="rounded-3xl border border-slate-200 bg-white"><Empty title="No branch yet" /></div>
            ) : (
                <div className="rounded-3xl border border-slate-200 bg-white p-5 sm:p-6">
                    <div className="flex flex-wrap items-center gap-2.5">
                        <select value={branch.id} onChange={(e) => go({ branch_id: e.target.value })} className="sf-input !w-auto font-bold">
                            {branches.map((b: any) => <option key={b.id} value={b.id}>{b.name} · {b.city}</option>)}
                        </select>
                        <select value={slot?.id} onChange={(e) => go({ slot_id: e.target.value })} className="sf-input !w-auto font-bold">
                            {slots.map((s: any) => <option key={s.id} value={s.id}>{s.name} · {s.time_label}</option>)}
                        </select>
                        <input type="date" value={date} onChange={(e) => go({ date: e.target.value })} className="sf-input !w-auto font-bold" />
                        <span className="rounded-full bg-[#052e16] px-3.5 py-2 text-[12px] font-extrabold text-[#fef3c7]">
                            {occupied} occupied · {counts.active - occupied} free · {slot?.name}
                        </span>
                    </div>
                    <div className="mt-4 flex flex-wrap gap-2 text-[12px] font-extrabold">
                        <span className="inline-flex items-center gap-1.5 rounded-full bg-[#f2f7f0] px-3 py-1.5 text-[#14532d]"><span className="h-3 w-3 rounded bg-[#14532d]" /> Free standard</span>
                        <span className="inline-flex items-center gap-1.5 rounded-full bg-[#fffbeb] px-3 py-1.5 text-amber-800"><span className="h-3 w-3 rounded bg-[#fef3c7] ring-1 ring-amber-300" /> Free premium</span>
                        <span className="inline-flex items-center gap-1.5 rounded-full bg-red-50 px-3 py-1.5 text-red-700"><span className="h-3 w-3 rounded bg-red-500" /> Occupied</span>
                        <span className="inline-flex items-center gap-1.5 rounded-full bg-amber-50 px-3 py-1.5 text-amber-800"><span className="h-3 w-3 rounded bg-amber-400" /> Pending approval</span>
                        <span className="inline-flex items-center gap-1.5 rounded-full bg-sky-50 px-3 py-1.5 text-sky-800"><span className="h-3 w-3 rounded bg-sky-500" /> On leave / paused</span>
                        <span className="inline-flex items-center gap-1.5 rounded-full bg-slate-100 px-3 py-1.5 text-slate-600"><span className="h-3 w-3 rounded bg-slate-300" /> Disabled / maintenance</span>
                    </div>
                    <div className="sf-gradient mt-6 rounded-2xl px-5 py-3 text-center text-sm font-extrabold uppercase tracking-[.2em] text-[#fef3c7]">
                        <VolumeX size={15} className="mr-2 inline" /> Complete silence zone — entrance
                    </div>
                    {sections.length === 0 && <Empty title="No seats yet" sub="Bulk-create seats from the Seats page and they will appear here." />}
                    {sections.map(([section, list]) => (
                        <div key={section} className="mt-7">
                            <h3 className="flex items-center gap-3 text-sm font-black uppercase tracking-wide text-slate-700">
                                {section}
                                <span className="rounded-full bg-[#e2efe0] px-2.5 py-0.5 text-[11px] font-extrabold text-[#14532d]">
                                    {list.filter((s: any) => !s.occupant && s.status === 'active').length}/{list.length} free
                                </span>
                                <span className="h-px flex-1 bg-slate-200" />
                            </h3>
                            <div className="mt-3 grid grid-cols-4 gap-2 sm:grid-cols-6 md:grid-cols-8 xl:grid-cols-10">
                                {list.map((s: any) => (
                                    <button key={s.id}
                                        onClick={() => s.occupant ? router.visit(`/panel/members/${s.occupant.member_id}`) : setEditSeat(s)}
                                        title={s.occupant
                                            ? `${s.seat_number} · ${s.occupant.student} (${s.occupant.exam || 'student'}) · ${s.occupant.slot} · till ${s.occupant.end_date} · ${s.occupant.status}`
                                            : `${s.seat_number} · free for ${slot?.name} · ${s.seat_type}`}
                                        className={`rounded-2xl px-2 py-3 text-center ring-2 ring-inset transition hover:-translate-y-0.5 ${seatCls(s)}`}>
                                        <Armchair size={17} className="mx-auto" />
                                        <span className="mt-1 block text-[13px] font-black leading-none">{s.seat_number}</span>
                                        {s.occupant
                                            ? <span className="mt-1 block truncate text-[10px] font-extrabold leading-none opacity-90">{s.occupant.student?.split(' ')[0]}</span>
                                            : <span className="mt-1.5 flex items-center justify-center gap-1 opacity-80">
                                                {s.has_locker && <Lock size={11} />}
                                                {s.has_charging && <BatteryCharging size={12} />}
                                                {s.has_light && <LampDesk size={12} />}
                                            </span>}
                                    </button>
                                ))}
                            </div>
                        </div>
                    ))}
                    <p className="mt-7 text-[13px] font-medium text-slate-500">
                        Live allocation for the <b>{slot?.name}</b> slot — the same seat serves different students in Morning / Day / Evening / Night.
                        Click an occupied seat to open the member; click a free seat to edit it.
                    </p>
                </div>
            )}
            <SeatEditModal seat={editSeat} canManage={canManage} onClose={() => setEditSeat(null)} />
        </PanelLayout>
    );
}
