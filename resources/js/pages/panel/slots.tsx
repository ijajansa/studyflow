import { badgeCls, Empty, Modal, Pagination } from '@/components/ui';
import PanelLayout from '@/layouts/panel-layout';
import { Head, router, useForm, usePage } from '@inertiajs/react';
import { Clock3, Pencil, Plus, Search, Trash2 } from 'lucide-react';
import React, { useState } from 'react';

export default function Slots({ slots, branches, filters, canManage }: any) {
    const { auth } = usePage<any>().props;
    const [search, setSearch] = useState(filters.search ?? '');
    const [open, setOpen] = useState(false);
    const [edit, setEdit] = useState<any>(null);
    const form = useForm({ name: '', start_time: '06:00', end_time: '12:00', is_24h: false, is_active: true, branch_id: '' });
    const openCreate = () => { setEdit(null); form.setData({ name: '', start_time: '06:00', end_time: '12:00', is_24h: false, is_active: true, branch_id: '' }); setOpen(true); };
    const openEdit = (s: any) => {
        setEdit(s);
        form.setData({ name: s.name, start_time: s.start_time.slice(0, 5), end_time: s.end_time.slice(0, 5), is_24h: !!s.is_24h, is_active: !!s.is_active, branch_id: s.branch_id ?? '' });
        setOpen(true);
    };
    const canEdit = (s: any) => canManage && (auth.user.role === 'superadmin' || (!s.is_standard && s.owner_id === auth.user.id));
    const submit = (e: any) => {
        e.preventDefault();
        form.transform((d) => ({ ...d, branch_id: d.branch_id || null }));
        form.post(edit ? `/panel/slots/${edit.id}` : '/panel/slots', { preserveScroll: true, onSuccess: () => setOpen(false) });
    };
    return (
        <PanelLayout title="Timing Slots" sub="Same seat, different students in non-overlapping slots"
            actions={canManage && <button onClick={openCreate} className="sf-pbtn sf-pbtn-primary"><Plus size={16} /> Custom Slot</button>}>
            <Head title="Timing Slots" />
            <div className="mb-5 rounded-3xl border border-[#14532d]/15 bg-[#f2f7f0] p-5 text-sm leading-relaxed text-[#14532d]">
                <b>How sharing works:</b> Morning (6 AM–12 PM) + Evening (4–10 PM) + Night (10 PM–12 AM) can share one seat.
                Day (9 AM–9 PM) overlaps Morning & Evening, and <b>24 Hours conflicts with everything</b>.
                Touching times are fine — Evening ends 10 PM, Night starts 10 PM. Phase 2 allocation enforces this automatically.
            </div>
            <div className="rounded-3xl border border-slate-200 bg-white p-5">
                <div className="flex max-w-md items-center gap-2">
                    <div className="relative flex-1">
                        <Search size={16} className="absolute left-3 top-1/2 -translate-y-1/2 text-slate-400" />
                        <input value={search} onChange={(e) => setSearch(e.target.value)}
                            onKeyDown={(e) => e.key === 'Enter' && router.get('/panel/slots', { search: search || undefined }, { preserveState: true })}
                            placeholder="Search slot name…" className="sf-input !pl-9" />
                    </div>
                    <button onClick={() => router.get('/panel/slots', { search: search || undefined }, { preserveState: true })} className="sf-pbtn sf-pbtn-ghost">Search</button>
                </div>
                <div className="sf-table-wrap mt-4">
                    <table className="sf-table">
                        <thead><tr><th className="sf-th">Slot</th><th className="sf-th">Time</th><th className="sf-th">Scope</th><th className="sf-th">Conflicts with</th><th className="sf-th">Status</th><th className="sf-th text-right">Actions</th></tr></thead>
                        <tbody>
                            {slots.data.map((s: any) => (
                                <tr key={s.id}>
                                    <td className="sf-td"><span className="inline-flex items-center gap-2 font-black text-slate-900"><Clock3 size={16} className="text-[#14532d]" /> {s.name}</span>
                                        <span className={`sf-badge ml-2 ${s.is_standard ? badgeCls('standard') : badgeCls('custom')}`}>{s.is_standard ? 'Standard' : 'Custom'}</span></td>
                                    <td className="sf-td font-semibold">{s.time_label}</td>
                                    <td className="sf-td">{s.is_standard ? 'All branches' : s.branch ? s.branch.name : s.owner ? `${s.owner.name} · all branches` : 'Owner'}</td>
                                    <td className="sf-td">
                                        {s.conflicts_with?.length
                                            ? <span className="flex flex-wrap gap-1">{s.conflicts_with.map((c: string) => <span key={c} className="sf-badge bg-red-50 text-red-700">{c}</span>)}</span>
                                            : <span className="sf-badge bg-emerald-100 text-emerald-800">Shares with all</span>}
                                    </td>
                                    <td className="sf-td"><span className={`sf-badge ${badgeCls(s.is_active ? 'active' : 'inactive')}`}>{s.is_active ? 'Active' : 'Inactive'}</span></td>
                                    <td className="sf-td">
                                        <div className="flex justify-end gap-2">
                                            {canEdit(s) && <button onClick={() => openEdit(s)} className="sf-pbtn sf-pbtn-ghost !px-3 !py-2"><Pencil size={14} /> Edit</button>}
                                            {canEdit(s) && !s.is_standard && (
                                                <button onClick={() => confirm(`Delete slot ${s.name}? Its prices will be removed.`) && router.post(`/panel/slots/${s.id}/delete`, {}, { preserveScroll: true })}
                                                    className="sf-pbtn sf-pbtn-danger !px-3 !py-2"><Trash2 size={14} /></button>
                                            )}
                                        </div>
                                    </td>
                                </tr>
                            ))}
                        </tbody>
                    </table>
                    {slots.data.length === 0 && <Empty title="No slots found" />}
                </div>
                <Pagination paginator={slots} />
            </div>

            <Modal open={open} onClose={() => setOpen(false)} title={edit ? `Edit slot — ${edit.name}` : 'Create custom slot'}>
                <form onSubmit={submit} className="space-y-4">
                    <div><label className="sf-label">Slot name</label>
                        <input value={form.data.name} onChange={(e) => form.setData('name', e.target.value)} className="sf-input" placeholder="Early Bird, Late Night…" />
                        {form.errors.name && <span className="sf-error">{form.errors.name}</span>}</div>
                    <label className="flex items-center justify-between gap-3 rounded-2xl bg-[#f6f8f3] px-4 py-3 text-sm font-bold text-slate-700">
                        24 hours slot (conflicts with every other slot)
                        <input type="checkbox" checked={form.data.is_24h} onChange={(e) => form.setData('is_24h', e.target.checked)} className="h-5 w-5 accent-[#14532d]" />
                    </label>
                    {!form.data.is_24h && (
                        <div className="grid grid-cols-2 gap-4">
                            <div><label className="sf-label">Start time</label>
                                <input type="time" value={form.data.start_time} onChange={(e) => form.setData('start_time', e.target.value)} className="sf-input" />
                                {form.errors.start_time && <span className="sf-error">{form.errors.start_time}</span>}</div>
                            <div><label className="sf-label">End time</label>
                                <input type="time" value={form.data.end_time} onChange={(e) => form.setData('end_time', e.target.value)} className="sf-input" />
                                {form.errors.end_time && <span className="sf-error">{form.errors.end_time}</span>}
                                <p className="mt-1 text-[12px] font-medium text-slate-500">End before start = crosses midnight (e.g. 10 PM – 2 AM). 00:00 = midnight.</p></div>
                        </div>
                    )}
                    <div><label className="sf-label">Applies to</label>
                        <select value={form.data.branch_id} onChange={(e) => form.setData('branch_id', e.target.value)} className="sf-input">
                            <option value="">All my branches</option>
                            {branches.map((b: any) => <option key={b.id} value={b.id}>Only {b.name} · {b.city}</option>)}
                        </select></div>
                    <label className="flex items-center gap-2 text-sm font-bold text-slate-700">
                        <input type="checkbox" checked={form.data.is_active} onChange={(e) => form.setData('is_active', e.target.checked)} className="h-4 w-4 accent-[#14532d]" /> Active
                    </label>
                    <button disabled={form.processing} className="sf-pbtn sf-pbtn-primary w-full">{edit ? 'Save Slot' : 'Create Slot'}</button>
                </form>
            </Modal>
        </PanelLayout>
    );
}
