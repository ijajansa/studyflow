import SeatEditModal from '@/components/seat-edit';
import { badgeCls, Empty, Modal, Pagination } from '@/components/ui';
import PanelLayout from '@/layouts/panel-layout';
import { Head, Link, router, useForm } from '@inertiajs/react';
import { Armchair, BatteryCharging, LampDesk, LayoutGrid, Lock, Pencil, Plus, Search, Wand2 } from 'lucide-react';
import React, { useState } from 'react';

export default function Seats({ branches, branch, seats, counts, sections, filters, canManage }: any) {
    const [search, setSearch] = useState(filters.search ?? '');
    const [bulkOpen, setBulkOpen] = useState(false);
    const [addOpen, setAddOpen] = useState(false);
    const [editSeat, setEditSeat] = useState<any>(null);
    const bulk = useForm({
        branch_id: branch?.id ?? '', prefix: 'S', start_number: 1, count: 60,
        section: 'A · Window side', seats_per_row: 10, seat_type: 'standard',
        has_locker: true, has_charging: true, has_light: true,
    });
    const add = useForm({
        branch_id: branch?.id ?? '', seat_number: '', section: 'A · Window side', row_label: 'Row 1',
        seat_type: 'standard', status: 'active', has_locker: true, locker_number: '', has_charging: true, has_light: true,
    });
    const apply = (p: any) => router.get('/panel/seats', { branch_id: branch?.id, search: search || undefined, ...p }, { preserveState: true, preserveScroll: true });
    return (
        <PanelLayout title="Seats" sub={branch ? `${branch.name} · ${branch.city}` : 'Create a branch first'}
            actions={<>
                {branch && <Link href={`/panel/seat-map?branch_id=${branch.id}`} className="sf-pbtn sf-pbtn-ghost"><LayoutGrid size={16} /> Seat Map</Link>}
                {canManage && branch && <button onClick={() => setAddOpen(true)} className="sf-pbtn sf-pbtn-ghost"><Plus size={16} /> Add Seat</button>}
                {canManage && branch && <button onClick={() => setBulkOpen(true)} className="sf-pbtn sf-pbtn-primary"><Wand2 size={16} /> Bulk Create Seats</button>}
            </>}>
            <Head title="Seats" />
            {!branch ? (
                <div className="rounded-3xl border border-slate-200 bg-white"><Empty title="No branch yet" sub="Create a branch first, then generate its seats." /></div>
            ) : (<>
                <div className="mb-5 grid grid-cols-2 gap-3 sm:grid-cols-5">
                    {[['Total', counts.total], ['Active', counts.active], ['Premium', counts.premium], ['Maintenance', counts.maintenance], ['Disabled', counts.disabled]].map(([l, v]: any) => (
                        <div key={l} className="rounded-2xl border border-slate-200 bg-white px-4 py-3">
                            <p className="text-2xl font-black text-[#14532d]">{v}</p>
                            <p className="text-[11px] font-extrabold uppercase tracking-wide text-slate-500">{l}</p>
                        </div>
                    ))}
                </div>
                <div className="rounded-3xl border border-slate-200 bg-white p-5">
                    <div className="flex flex-wrap gap-2">
                        <select value={branch.id} onChange={(e) => router.get('/panel/seats', { branch_id: e.target.value })} className="sf-input !w-auto font-bold">
                            {branches.map((b: any) => <option key={b.id} value={b.id}>{b.name} · {b.city}</option>)}
                        </select>
                        <div className="relative min-w-[180px] flex-1 sm:max-w-xs">
                            <Search size={16} className="absolute left-3 top-1/2 -translate-y-1/2 text-slate-400" />
                            <input value={search} onChange={(e) => setSearch(e.target.value)} onKeyDown={(e) => e.key === 'Enter' && apply({})}
                                placeholder="Search seat number…" className="sf-input !pl-9" />
                        </div>
                        <select value={filters.section ?? ''} onChange={(e) => apply({ section: e.target.value || undefined, status: filters.status, type: filters.type })} className="sf-input !w-auto">
                            <option value="">All sections</option>
                            {sections.map((s: string) => <option key={s} value={s}>{s}</option>)}
                        </select>
                        <select value={filters.status ?? ''} onChange={(e) => apply({ status: e.target.value || undefined, section: filters.section, type: filters.type })} className="sf-input !w-auto">
                            <option value="">All status</option><option value="active">Active</option><option value="maintenance">Maintenance</option><option value="disabled">Disabled</option>
                        </select>
                        <select value={filters.type ?? ''} onChange={(e) => apply({ type: e.target.value || undefined, section: filters.section, status: filters.status })} className="sf-input !w-auto">
                            <option value="">All types</option><option value="standard">Standard</option><option value="premium">Premium</option>
                        </select>
                        <button onClick={() => apply({ section: filters.section, status: filters.status, type: filters.type })} className="sf-pbtn sf-pbtn-ghost">Search</button>
                    </div>
                    <div className="sf-table-wrap mt-4">
                        <table className="sf-table">
                            <thead><tr><th className="sf-th">Seat</th><th className="sf-th">Section / Row</th><th className="sf-th">Type</th><th className="sf-th">Facilities</th><th className="sf-th">Status</th><th className="sf-th text-right">Actions</th></tr></thead>
                            <tbody>
                                {seats.data.map((s: any) => (
                                    <tr key={s.id}>
                                        <td className="sf-td"><span className="inline-flex items-center gap-2 font-black text-slate-900"><Armchair size={16} className="text-[#14532d]" /> {s.seat_number}</span></td>
                                        <td className="sf-td">{s.section}<span className="block text-[12px] text-slate-400">{s.row_label}</span></td>
                                        <td className="sf-td"><span className={`sf-badge ${badgeCls(s.seat_type)}`}>{s.seat_type}</span></td>
                                        <td className="sf-td">
                                            <span className="flex gap-2 text-slate-500">
                                                {s.has_locker && <span title={`Locker ${s.locker_number ?? ''}`} className="inline-flex items-center gap-1 text-[12px] font-bold"><Lock size={13} /> {s.locker_number}</span>}
                                                {s.has_charging && <BatteryCharging size={16} />}
                                                {s.has_light && <LampDesk size={16} />}
                                            </span>
                                        </td>
                                        <td className="sf-td"><span className={`sf-badge ${badgeCls(s.status)}`}>{s.status}</span></td>
                                        <td className="sf-td text-right">
                                            <button onClick={() => setEditSeat(s)} className="sf-pbtn sf-pbtn-ghost !px-3 !py-2"><Pencil size={14} /> {canManage ? 'Edit' : 'Status'}</button>
                                        </td>
                                    </tr>
                                ))}
                            </tbody>
                        </table>
                        {seats.data.length === 0 && <Empty title="No seats found" sub="Use Bulk Create Seats to generate 50–60 seats in one go." />}
                    </div>
                    <Pagination paginator={seats} />
                </div>
            </>)}

            <Modal open={bulkOpen} onClose={() => setBulkOpen(false)} title={`Bulk create seats — ${branch?.name ?? ''}`} wide>
                <form onSubmit={(e) => { e.preventDefault(); bulk.transform((d) => ({ ...d, branch_id: branch.id })); bulk.post('/panel/seats/bulk', { preserveScroll: true, onSuccess: () => setBulkOpen(false) }); }} className="space-y-4">
                    <p className="rounded-xl bg-[#f2f7f0] px-4 py-3 text-[13px] font-semibold text-[#14532d]">
                        Example: prefix <b>A</b>, start <b>1</b>, count <b>24</b> creates A-01 … A-24 with auto locker numbers L-01 … L-24.
                        Existing seat numbers are skipped safely — nothing is duplicated.
                    </p>
                    <div className="grid grid-cols-2 gap-4 sm:grid-cols-3">
                        {[['Prefix', 'prefix', 'text'], ['Start number', 'start_number', 'number'], ['How many seats', 'count', 'number'],
                          ['Section', 'section', 'text'], ['Seats per row', 'seats_per_row', 'number']].map(([label, key, type]: any) => (
                            <div key={key}><label className="sf-label">{label}</label>
                                <input type={type} value={(bulk.data as any)[key]} onChange={(e) => bulk.setData(key, e.target.value)} className="sf-input" />
                                {(bulk.errors as any)[key] && <span className="sf-error">{(bulk.errors as any)[key]}</span>}</div>
                        ))}
                        <div><label className="sf-label">Seat type</label>
                            <select value={bulk.data.seat_type} onChange={(e) => bulk.setData('seat_type', e.target.value)} className="sf-input">
                                <option value="standard">Standard</option><option value="premium">Premium</option>
                            </select></div>
                    </div>
                    <div className="grid grid-cols-3 gap-3">
                        {[['has_locker', 'Locker included'], ['has_charging', 'Charging port'], ['has_light', 'Desk light']].map(([key, label]) => (
                            <label key={key} className="flex items-center justify-between gap-2 rounded-xl bg-[#f6f8f3] px-3 py-2.5 text-[13px] font-bold text-slate-700">
                                {label}<input type="checkbox" checked={(bulk.data as any)[key]} onChange={(e) => bulk.setData(key as any, e.target.checked)} className="h-4 w-4 accent-[#14532d]" />
                            </label>
                        ))}
                    </div>
                    <button disabled={bulk.processing} className="sf-pbtn sf-pbtn-primary w-full !py-3"><Wand2 size={16} /> Generate Seats</button>
                </form>
            </Modal>

            <Modal open={addOpen} onClose={() => setAddOpen(false)} title="Add single seat">
                <form onSubmit={(e) => { e.preventDefault(); add.transform((d) => ({ ...d, branch_id: branch.id })); add.post('/panel/seats', { preserveScroll: true, onSuccess: () => { setAddOpen(false); add.reset(); } }); }} className="space-y-4">
                    <div className="grid grid-cols-2 gap-4">
                        {[['Seat number', 'seat_number'], ['Section', 'section'], ['Row', 'row_label'], ['Locker number', 'locker_number']].map(([label, key]: any) => (
                            <div key={key}><label className="sf-label">{label}</label>
                                <input value={(add.data as any)[key]} onChange={(e) => add.setData(key, e.target.value)} className="sf-input" />
                                {(add.errors as any)[key] && <span className="sf-error">{(add.errors as any)[key]}</span>}</div>
                        ))}
                        <div><label className="sf-label">Type</label>
                            <select value={add.data.seat_type} onChange={(e) => add.setData('seat_type', e.target.value)} className="sf-input">
                                <option value="standard">Standard</option><option value="premium">Premium</option></select></div>
                        <div><label className="sf-label">Status</label>
                            <select value={add.data.status} onChange={(e) => add.setData('status', e.target.value)} className="sf-input">
                                <option value="active">Active</option><option value="maintenance">Maintenance</option><option value="disabled">Disabled</option></select></div>
                    </div>
                    <button disabled={add.processing} className="sf-pbtn sf-pbtn-primary w-full">Add Seat</button>
                </form>
            </Modal>

            <SeatEditModal seat={editSeat} canManage={canManage} onClose={() => setEditSeat(null)} />
        </PanelLayout>
    );
}
