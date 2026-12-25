import { Empty, Modal, Pagination } from '@/components/ui';
import PanelLayout from '@/layouts/panel-layout';
import { Head, router, useForm } from '@inertiajs/react';
import { BellRing, CalendarOff, Pencil, Pin, Plus, Trash2 } from 'lucide-react';
import React, { useState } from 'react';

export default function Notices({ branches, notices, holidays, filters }: any) {
    const [edit, setEdit] = useState<any>(null);
    const form = useForm({ branch_id: branches[0]?.id ?? '', kind: 'silence', title: '', body: '', starts_on: '', ends_on: '', is_pinned: false, notify: true });
    const holiday = useForm({ branch_id: branches[0]?.id ?? '', holiday_date: '', title: '', extend_memberships: true });
    const editForm = useForm<any>({});
    const openEdit = (n: any) => {
        setEdit(n);
        editForm.setData({ kind: n.kind, title: n.title, body: n.body,
            starts_on: n.starts_on?.slice(0, 10) ?? '', ends_on: n.ends_on?.slice(0, 10) ?? '',
            is_pinned: !!n.is_pinned, is_active: !!n.is_active });
    };
    return (
        <PanelLayout title="Notices & Holidays" sub="Silence reminders, closures and timing changes — students see these instantly">
            <Head title="Notices & Holidays" />
            <div className="grid items-start gap-5 xl:grid-cols-[420px_1fr]">
                <div className="space-y-5">
                    <form className="rounded-3xl border border-slate-200 bg-white p-6"
                        onSubmit={(e) => { e.preventDefault(); form.post('/panel/notices', { preserveScroll: true, onSuccess: () => form.reset('title', 'body') }); }}>
                        <h2 className="flex items-center gap-2 font-black text-slate-900"><BellRing size={18} className="text-[#14532d]" /> Post a notice</h2>
                        <label className="sf-label mt-4">Branch</label>
                        <select className="sf-input" value={form.data.branch_id} onChange={(e) => form.setData('branch_id', e.target.value)}>
                            {branches.map((b: any) => <option key={b.id} value={b.id}>{b.name} · {b.city}</option>)}
                        </select>
                        <label className="sf-label mt-4">Type</label>
                        <div className="flex flex-wrap gap-2">
                            {[['silence', 'Silence'], ['holiday', 'Holiday'], ['timing', 'Timing change'], ['general', 'General']].map(([k, label]) => (
                                <button type="button" key={k} onClick={() => form.setData('kind', k)}
                                    className={`sf-chip ${form.data.kind === k ? 'bg-[#14532d] text-[#fef3c7]' : 'bg-[#f2f7f0] text-[#14532d]'}`}>{label}</button>
                            ))}
                        </div>
                        <label className="sf-label mt-4">Title</label>
                        <input className="sf-input" value={form.data.title} maxLength={160} required
                            placeholder="e.g. Complete silence — phones on silent"
                            onChange={(e) => form.setData('title', e.target.value)} />
                        <label className="sf-label mt-4">Message</label>
                        <textarea className="sf-input" rows={4} value={form.data.body} required
                            placeholder="Write clearly — students read this on their phone."
                            onChange={(e) => form.setData('body', e.target.value)} />
                        <div className="mt-4 grid grid-cols-2 gap-3">
                            <div><label className="sf-label">From</label>
                                <input type="date" className="sf-input" value={form.data.starts_on} onChange={(e) => form.setData('starts_on', e.target.value)} /></div>
                            <div><label className="sf-label">Till</label>
                                <input type="date" className="sf-input" value={form.data.ends_on} onChange={(e) => form.setData('ends_on', e.target.value)} /></div>
                        </div>
                        <label className="mt-4 flex items-center gap-2 text-sm font-semibold text-slate-600">
                            <input type="checkbox" checked={form.data.is_pinned} className="h-4 w-4 accent-[#14532d]"
                                onChange={(e) => form.setData('is_pinned', e.target.checked)} /> Pin on top
                        </label>
                        <label className="mt-2 flex items-center gap-2 text-sm font-semibold text-slate-600">
                            <input type="checkbox" checked={form.data.notify} className="h-4 w-4 accent-[#14532d]"
                                onChange={(e) => form.setData('notify', e.target.checked)} /> Notify all branch students (app + email)
                        </label>
                        <button disabled={form.processing} className="sf-pbtn sf-pbtn-primary mt-5 w-full"><Plus size={16} /> Post Notice</button>
                    </form>

                    <form className="rounded-3xl border border-slate-200 bg-white p-6"
                        onSubmit={(e) => { e.preventDefault(); holiday.post('/panel/holidays', { preserveScroll: true, onSuccess: () => holiday.reset('title', 'holiday_date') }); }}>
                        <h2 className="flex items-center gap-2 font-black text-slate-900"><CalendarOff size={18} className="text-[#14532d]" /> Add branch holiday</h2>
                        <label className="sf-label mt-4">Branch</label>
                        <select className="sf-input" value={holiday.data.branch_id} onChange={(e) => holiday.setData('branch_id', e.target.value)}>
                            {branches.map((b: any) => <option key={b.id} value={b.id}>{b.name} · {b.city}</option>)}
                        </select>
                        <div className="mt-4 grid grid-cols-2 gap-3">
                            <div><label className="sf-label">Date</label>
                                <input type="date" required className="sf-input" value={holiday.data.holiday_date}
                                    onChange={(e) => holiday.setData('holiday_date', e.target.value)} /></div>
                            <div><label className="sf-label">Reason</label>
                                <input className="sf-input" required maxLength={160} placeholder="Diwali / maintenance"
                                    value={holiday.data.title} onChange={(e) => holiday.setData('title', e.target.value)} /></div>
                        </div>
                        <label className="mt-4 flex items-start gap-2 text-sm font-semibold text-slate-600">
                            <input type="checkbox" checked={holiday.data.extend_memberships} className="mt-0.5 h-4 w-4 accent-[#14532d]"
                                onChange={(e) => holiday.setData('extend_memberships', e.target.checked)} />
                            Extend every membership covering this day by 1 day (recommended — students love it)
                        </label>
                        <button disabled={holiday.processing} className="sf-pbtn sf-pbtn-primary mt-5 w-full"><CalendarOff size={16} /> Add Holiday + Notify</button>
                    </form>
                </div>

                <div className="space-y-5">
                    <div className="rounded-3xl border border-slate-200 bg-white">
                        <div className="flex flex-wrap items-center gap-2.5 px-6 pt-6">
                            <h2 className="mr-2 font-black text-slate-900">Notices</h2>
                            <select value={filters.branch_id ?? ''} className="sf-input !w-auto font-bold"
                                onChange={(e) => router.get('/panel/notices', { branch_id: e.target.value || undefined }, { preserveScroll: true })}>
                                <option value="">All my branches</option>
                                {branches.map((b: any) => <option key={b.id} value={b.id}>{b.name}</option>)}
                            </select>
                        </div>
                        {notices.data.length === 0 ? <Empty title="No notices yet" sub="Post a silence reminder — every student sees it." /> : (
                            <div className="space-y-3 p-6">
                                {notices.data.map((n: any) => (
                                    <article key={n.id} className={`rounded-2xl border px-5 py-4 ${n.is_active ? 'border-slate-200 bg-white' : 'border-slate-100 bg-slate-50 opacity-60'}`}>
                                        <p className="flex flex-wrap items-center gap-2">
                                            <span className="rounded-full bg-[#14532d] px-2.5 py-1 text-[10px] font-black uppercase text-[#fef3c7]">{n.kind}</span>
                                            {n.is_pinned && <span className="inline-flex items-center gap-1 rounded-full bg-[#fef3c7] px-2.5 py-1 text-[10px] font-black uppercase text-amber-800"><Pin size={11} /> Pinned</span>}
                                            {!n.is_active && <span className="rounded-full bg-slate-200 px-2.5 py-1 text-[10px] font-black uppercase text-slate-600">Hidden</span>}
                                            <span className="text-[12px] font-bold text-slate-400">{n.branch?.name} · {n.branch?.city} · by {n.creator?.name}</span>
                                            <span className="ml-auto flex gap-3">
                                                <button onClick={() => openEdit(n)} className="font-extrabold text-[#14532d] hover:underline"><Pencil size={14} className="inline" /> Edit</button>
                                                <button onClick={() => confirm('Delete this notice?') && router.post(`/panel/notices/${n.id}/delete`, {}, { preserveScroll: true })}
                                                    className="font-extrabold text-red-600 hover:underline"><Trash2 size={14} className="inline" /></button>
                                            </span>
                                        </p>
                                        <h3 className="mt-2 font-black text-slate-900">{n.title}</h3>
                                        <p className="mt-1 whitespace-pre-line text-sm font-medium text-slate-600">{n.body}</p>
                                    </article>
                                ))}
                            </div>
                        )}
                        <div className="px-6 pb-6"><Pagination paginator={notices} /></div>
                    </div>

                    <div className="rounded-3xl border border-slate-200 bg-white">
                        <h2 className="px-6 pt-6 font-black text-slate-900">Holiday calendar</h2>
                        {holidays.data.length === 0 ? <Empty title="No holidays" sub="Closed days block check-in and can extend memberships." /> : (
                            <div className="sf-table-wrap mt-3">
                                <table className="sf-table">
                                    <thead><tr><th className="sf-th">Date</th><th className="sf-th">Branch</th><th className="sf-th">Reason</th><th className="sf-th">Extended</th><th className="sf-th"></th></tr></thead>
                                    <tbody>
                                        {holidays.data.map((h: any) => (
                                            <tr key={h.id}>
                                                <td className="sf-td font-black text-slate-900">{new Date(h.holiday_date).toLocaleDateString('en-IN', { day: 'numeric', month: 'short', year: 'numeric' })}</td>
                                                <td className="sf-td">{h.branch?.name} · {h.branch?.city}</td>
                                                <td className="sf-td">{h.title}</td>
                                                <td className="sf-td">{h.extend_memberships ? `${h.extended_count} member(s) +1 day` : 'No'}</td>
                                                <td className="sf-td text-right">
                                                    <button onClick={() => confirm('Remove holiday? Extensions already applied will stay.') && router.post(`/panel/holidays/${h.id}/delete`, {}, { preserveScroll: true })}
                                                        className="font-extrabold text-red-600 hover:underline"><Trash2 size={15} /></button>
                                                </td>
                                            </tr>
                                        ))}
                                    </tbody>
                                </table>
                            </div>
                        )}
                        <div className="px-6 pb-6"><Pagination paginator={holidays} /></div>
                    </div>
                </div>
            </div>

            <Modal open={!!edit} onClose={() => setEdit(null)} title="Edit notice">
                {edit && (
                    <form onSubmit={(e) => { e.preventDefault(); editForm.post(`/panel/notices/${edit.id}`, { preserveScroll: true, onSuccess: () => setEdit(null) }); }}>
                        <label className="sf-label">Type</label>
                        <select className="sf-input" value={editForm.data.kind} onChange={(e) => editForm.setData('kind', e.target.value)}>
                            <option value="silence">Silence</option><option value="holiday">Holiday</option>
                            <option value="timing">Timing change</option><option value="general">General</option>
                        </select>
                        <label className="sf-label mt-4">Title</label>
                        <input className="sf-input" value={editForm.data.title} onChange={(e) => editForm.setData('title', e.target.value)} required />
                        <label className="sf-label mt-4">Message</label>
                        <textarea className="sf-input" rows={4} value={editForm.data.body} onChange={(e) => editForm.setData('body', e.target.value)} required />
                        <div className="mt-4 grid grid-cols-2 gap-3">
                            <div><label className="sf-label">From</label>
                                <input type="date" className="sf-input" value={editForm.data.starts_on} onChange={(e) => editForm.setData('starts_on', e.target.value)} /></div>
                            <div><label className="sf-label">Till</label>
                                <input type="date" className="sf-input" value={editForm.data.ends_on} onChange={(e) => editForm.setData('ends_on', e.target.value)} /></div>
                        </div>
                        <label className="mt-4 flex items-center gap-2 text-sm font-semibold text-slate-600">
                            <input type="checkbox" checked={editForm.data.is_pinned} className="h-4 w-4 accent-[#14532d]"
                                onChange={(e) => editForm.setData('is_pinned', e.target.checked)} /> Pinned
                        </label>
                        <label className="mt-2 flex items-center gap-2 text-sm font-semibold text-slate-600">
                            <input type="checkbox" checked={editForm.data.is_active} className="h-4 w-4 accent-[#14532d]"
                                onChange={(e) => editForm.setData('is_active', e.target.checked)} /> Visible to students
                        </label>
                        <button disabled={editForm.processing} className="sf-pbtn sf-pbtn-primary mt-5 w-full">Save Notice</button>
                    </form>
                )}
            </Modal>
        </PanelLayout>
    );
}
