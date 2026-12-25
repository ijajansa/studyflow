import { Empty, Modal, Pagination } from '@/components/ui';
import PanelLayout from '@/layouts/panel-layout';
import { Head, Link, router, useForm } from '@inertiajs/react';
import { MessageSquareWarning, Search } from 'lucide-react';
import React, { useState } from 'react';

const catLabel: any = { ac: 'AC', water: 'Water', noise: 'Noise', charging: 'Charging', locker: 'Locker', other: 'Other' };
const statusCls: any = {
    open: 'bg-red-100 text-red-700', in_progress: 'bg-amber-100 text-amber-800',
    resolved: 'bg-emerald-100 text-emerald-800', closed: 'bg-slate-200 text-slate-600',
};

export default function Complaints({ branches, complaints, stats, filters }: any) {
    const [search, setSearch] = useState(filters.search ?? '');
    const [active, setActive] = useState<any>(null);
    const form = useForm<any>({});
    const go = (patch: any) => router.get('/panel/complaints', {
        branch_id: filters.branch_id, status: filters.status, category: filters.category, search: filters.search, ...patch,
    }, { preserveScroll: true });
    const open = (c: any) => {
        setActive(c);
        form.setData({ status: c.status, priority: c.priority, resolution_note: c.resolution_note ?? '' });
    };
    return (
        <PanelLayout title="Complaints & Feedback" sub="AC, water, noise, charging, locker — resolve fast, students notice">
            <Head title="Complaints" />
            <div className="grid grid-cols-2 gap-3 lg:grid-cols-4">
                {[['Open', stats.open], ['In progress', stats.in_progress],
                  ['Resolved this month', stats.resolved_month], ['High priority open', stats.high_open]].map(([label, value]: any) => (
                    <div key={label} className="rounded-3xl border border-slate-200 bg-white p-5">
                        <p className="text-2xl font-black text-slate-900">{value}</p>
                        <p className="mt-0.5 text-[11px] font-extrabold uppercase tracking-wide text-slate-500">{label}</p>
                    </div>
                ))}
            </div>

            <div className="mt-5 rounded-3xl border border-slate-200 bg-white">
                <div className="flex flex-wrap items-center gap-2.5 px-6 pt-6">
                    <h2 className="mr-2 flex items-center gap-2 font-black text-slate-900"><MessageSquareWarning size={18} className="text-[#14532d]" /> All complaints</h2>
                    <div className="relative">
                        <Search size={15} className="absolute left-3 top-1/2 -translate-y-1/2 text-slate-400" />
                        <input value={search} onChange={(e) => setSearch(e.target.value)}
                            onKeyDown={(e) => e.key === 'Enter' && go({ search })}
                            placeholder="Title / student, Enter" className="sf-input !w-52 !pl-9" />
                    </div>
                    <select value={filters.branch_id ?? ''} onChange={(e) => go({ branch_id: e.target.value || undefined })} className="sf-input !w-auto font-bold">
                        <option value="">All branches</option>
                        {branches.map((b: any) => <option key={b.id} value={b.id}>{b.name}</option>)}
                    </select>
                    <select value={filters.status ?? ''} onChange={(e) => go({ status: e.target.value || undefined })} className="sf-input !w-auto font-bold">
                        <option value="">All status</option>
                        <option value="open">Open</option><option value="in_progress">In progress</option>
                        <option value="resolved">Resolved</option><option value="closed">Closed</option>
                    </select>
                    <select value={filters.category ?? ''} onChange={(e) => go({ category: e.target.value || undefined })} className="sf-input !w-auto font-bold">
                        <option value="">All types</option>
                        {Object.entries(catLabel).map(([k, v]: any) => <option key={k} value={k}>{v}</option>)}
                    </select>
                </div>
                {complaints.data.length === 0 ? <Empty title="No complaints" sub="Students are happy — silence, AC and water working." /> : (
                    <div className="sf-table-wrap mt-3">
                        <table className="sf-table">
                            <thead><tr>
                                <th className="sf-th">Complaint</th><th className="sf-th">Student</th>
                                <th className="sf-th">Branch · Seat</th><th className="sf-th">Priority</th>
                                <th className="sf-th">Status</th><th className="sf-th">Raised</th><th className="sf-th"></th>
                            </tr></thead>
                            <tbody>
                                {complaints.data.map((c: any) => (
                                    <tr key={c.id}>
                                        <td className="sf-td max-w-[320px]">
                                            <span className="mr-2 rounded-full bg-[#14532d] px-2 py-0.5 text-[10px] font-black uppercase text-[#fef3c7]">{catLabel[c.category]}</span>
                                            <b className="text-slate-900">{c.title}</b>
                                            <span className="mt-0.5 block truncate text-[12px] font-medium text-slate-500">{c.description}</span>
                                        </td>
                                        <td className="sf-td">{c.student?.name}<span className="block text-[12px] font-semibold text-slate-500">{c.student?.phone} · {c.student?.exam}</span></td>
                                        <td className="sf-td">{c.branch?.name}<span className="block text-[12px] font-semibold text-slate-500">Seat {c.membership?.seat?.seat_number ?? '—'} · {c.membership?.code}</span></td>
                                        <td className="sf-td">{c.priority === 'high'
                                            ? <span className="rounded-full bg-red-600 px-2.5 py-1 text-[11px] font-black uppercase text-white">High</span>
                                            : <span className="font-bold capitalize text-slate-600">{c.priority}</span>}</td>
                                        <td className="sf-td"><span className={`rounded-full px-2.5 py-1 text-[11px] font-black uppercase ${statusCls[c.status]}`}>{c.status.replace('_', ' ')}</span>
                                            {c.resolver && <span className="block text-[12px] font-semibold text-slate-500">by {c.resolver.name}</span>}</td>
                                        <td className="sf-td">{new Date(c.created_at).toLocaleDateString('en-IN', { day: 'numeric', month: 'short' })}</td>
                                        <td className="sf-td text-right">
                                            <button onClick={() => open(c)} className="font-extrabold text-[#14532d] hover:underline">Resolve</button>
                                            {c.membership && <Link href={`/panel/members/${c.membership.id}`} className="ml-3 font-extrabold text-slate-500 hover:underline">Member</Link>}
                                        </td>
                                    </tr>
                                ))}
                            </tbody>
                        </table>
                    </div>
                )}
                <div className="px-6 pb-6"><Pagination paginator={complaints} /></div>
            </div>

            <Modal open={!!active} onClose={() => setActive(null)} title={active ? `Complaint: ${active.title}` : ''}>
                {active && (
                    <form onSubmit={(e) => { e.preventDefault(); form.post(`/panel/complaints/${active.id}`, { preserveScroll: true, onSuccess: () => setActive(null) }); }}>
                        <p className="rounded-2xl bg-[#f2f7f0] px-4 py-3 text-sm font-medium text-slate-700">
                            <b>{active.student?.name}</b> · {active.branch?.name} · Seat {active.membership?.seat?.seat_number ?? '—'}<br />
                            {active.description}
                        </p>
                        <label className="sf-label mt-4">Status</label>
                        <div className="flex flex-wrap gap-2">
                            {[['open', 'Open'], ['in_progress', 'In progress'], ['resolved', 'Resolved'], ['closed', 'Closed']].map(([k, label]) => (
                                <button type="button" key={k} onClick={() => form.setData('status', k)}
                                    className={`sf-chip ${form.data.status === k ? 'bg-[#14532d] text-[#fef3c7]' : 'bg-[#f2f7f0] text-[#14532d]'}`}>{label}</button>
                            ))}
                        </div>
                        <label className="sf-label mt-4">Priority</label>
                        <select className="sf-input" value={form.data.priority} onChange={(e) => form.setData('priority', e.target.value)}>
                            <option value="low">Low</option><option value="normal">Normal</option><option value="high">High</option>
                        </select>
                        <label className="sf-label mt-4">Reply to student</label>
                        <textarea className="sf-input" rows={3} value={form.data.resolution_note}
                            placeholder="e.g. AC serviced today, cooling restored. Sorry for the trouble!"
                            onChange={(e) => form.setData('resolution_note', e.target.value)} />
                        <button disabled={form.processing} className="sf-pbtn sf-pbtn-primary mt-5 w-full">Save & Notify Student</button>
                    </form>
                )}
            </Modal>
        </PanelLayout>
    );
}
