import { fmtDate, statusBadge } from '@/components/seat-picker';
import { Empty, Pagination } from '@/components/ui';
import PanelLayout from '@/layouts/panel-layout';
import { inr } from '@/lib';
import { Head, Link, router } from '@inertiajs/react';
import { AlarmClock, Armchair, BellPlus, CheckCircle2, Clock3, Hourglass, Search, UserPlus, Users } from 'lucide-react';
import React, { useState } from 'react';

export default function Members({ members, branches, slots, counts, filters }: any) {
    const [search, setSearch] = useState(filters.search ?? '');
    const go = (patch: any) => router.get('/panel/members', { ...filters, ...patch }, { preserveScroll: true });
    const cards = [
        { icon: Users, label: 'Active members', value: counts.active, status: 'active', cls: 'bg-emerald-100 text-emerald-800' },
        { icon: Hourglass, label: 'Pending approval', value: counts.pending, status: 'pending', cls: 'bg-amber-100 text-amber-800' },
        { icon: AlarmClock, label: 'Expiring in 3 days', value: counts.expiring, status: 'expiring', cls: 'bg-red-100 text-red-700' },
        { icon: BellPlus, label: 'Waiting list', value: counts.waiting, href: '/panel/waiting-list', cls: 'bg-sky-100 text-sky-800' },
    ];
    return (
        <PanelLayout title="Members" sub="Admissions newest first — approve online requests, watch expiries"
            actions={<Link href="/panel/admission" className="sf-pbtn sf-pbtn-primary"><UserPlus size={16} /> New Walk-in Admission</Link>}>
            <Head title="Members" />
            <div className="grid gap-4 sm:grid-cols-2 xl:grid-cols-4">
                {cards.map((c: any) => (
                    <button key={c.label} onClick={() => c.href ? router.visit(c.href) : go({ status: filters.status === c.status ? '' : c.status })}
                        className="rounded-3xl border border-slate-200 bg-white p-5 text-left shadow-sm transition hover:-translate-y-0.5 hover:shadow-lg">
                        <span className={`grid h-11 w-11 place-items-center rounded-2xl ${c.cls}`}><c.icon size={20} /></span>
                        <p className="mt-3 text-3xl font-black text-slate-900">{c.value}</p>
                        <p className="text-[12px] font-extrabold uppercase tracking-wide text-slate-500">{c.label}</p>
                    </button>
                ))}
            </div>
            <div className="mt-6 rounded-3xl border border-slate-200 bg-white">
                <div className="flex flex-wrap items-center gap-2.5 border-b border-slate-100 p-4">
                    <form onSubmit={(e) => { e.preventDefault(); go({ search }); }} className="relative min-w-[220px] flex-1">
                        <Search size={16} className="absolute left-3 top-1/2 -translate-y-1/2 text-slate-400" />
                        <input value={search} onChange={(e) => setSearch(e.target.value)} placeholder="Search name, phone, email or code…" className="sf-input !pl-9" />
                    </form>
                    <select value={filters.branch_id ?? ''} onChange={(e) => go({ branch_id: e.target.value })} className="sf-input !w-auto font-bold">
                        <option value="">All branches</option>
                        {branches.map((b: any) => <option key={b.id} value={b.id}>{b.name} · {b.city}</option>)}
                    </select>
                    <select value={filters.slot_id ?? ''} onChange={(e) => go({ slot_id: e.target.value })} className="sf-input !w-auto font-bold">
                        <option value="">All slots</option>
                        {slots.map((s: any) => <option key={s.id} value={s.id}>{s.name}</option>)}
                    </select>
                    <select value={filters.status ?? ''} onChange={(e) => go({ status: e.target.value })} className="sf-input !w-auto font-bold">
                        <option value="">All statuses</option>
                        {['pending', 'active', 'paused', 'expiring', 'expired', 'cancelled', 'rejected'].map((s) =>
                            <option key={s} value={s}>{s === 'expiring' ? 'Expiring soon' : s[0].toUpperCase() + s.slice(1)}</option>)}
                    </select>
                    {(filters.status || filters.branch_id || filters.slot_id || filters.search) &&
                        <button onClick={() => router.get('/panel/members')} className="text-sm font-extrabold text-red-600">Clear</button>}
                </div>
                {members.data.length === 0 ? <Empty title="No members found" sub="Walk-in admission or online booking will appear here, newest first." /> : (
                    <div className="sf-table-wrap">
                        <table className="sf-table">
                            <thead><tr>
                                <th className="sf-th">Student</th><th className="sf-th">Seat · Slot</th>
                                <th className="sf-th">Branch</th><th className="sf-th">Validity</th>
                                <th className="sf-th">Balance</th><th className="sf-th">Status</th><th className="sf-th"></th>
                            </tr></thead>
                            <tbody>
                                {members.data.map((m: any) => (
                                    <tr key={m.id}>
                                        <td className="sf-td">
                                            <b className="text-slate-900">{m.student?.name}</b>
                                            <span className="block text-[12px] font-semibold text-slate-500">{m.code} · {m.student?.exam || '—'} · {m.student?.phone}</span>
                                        </td>
                                        <td className="sf-td"><span className="inline-flex items-center gap-1.5 font-extrabold text-[#14532d]"><Armchair size={15} /> {m.seat?.seat_number ?? '—'}</span>
                                            <span className="block text-[12px] font-semibold text-slate-500"><Clock3 size={11} className="mr-0.5 inline" />{m.slot?.name} · {m.plan_duration}</span></td>
                                        <td className="sf-td">{m.branch?.name}<span className="block text-[12px] font-semibold text-slate-500">{m.branch?.city} · {m.source === 'online' ? 'Online' : 'Walk-in'}</span></td>
                                        <td className="sf-td">{fmtDate(m.start_date)} → {fmtDate(m.end_date)}
                                            {m.status === 'active' && m.days_left !== null &&
                                                <span className={`block text-[12px] font-extrabold ${m.is_expiring_soon ? 'text-red-600' : 'text-emerald-700'}`}>{m.days_left} days left</span>}</td>
                                        <td className="sf-td">{m.balance ? <b className="text-red-600">{inr(m.balance)}</b> : <span className="font-bold text-emerald-700">Paid ✓</span>}
                                            <span className="block text-[12px] font-semibold text-slate-500">of {inr(m.total_amount)}</span></td>
                                        <td className="sf-td"><span className={`sf-badge ${statusBadge(m.status)}`}>{m.status}</span></td>
                                        <td className="sf-td text-right">
                                            <div className="flex justify-end gap-2">
                                                {m.status === 'pending' && (
                                                    <button onClick={() => router.post(`/panel/members/${m.id}/approve`, {}, { preserveScroll: true })}
                                                        className="sf-pbtn sf-pbtn-primary !px-3 !py-2"><CheckCircle2 size={15} /> Approve</button>
                                                )}
                                                <Link href={`/panel/members/${m.id}`} className="sf-pbtn sf-pbtn-ghost !px-3 !py-2">View</Link>
                                            </div>
                                        </td>
                                    </tr>
                                ))}
                            </tbody>
                        </table>
                    </div>
                )}
                <div className="px-4 pb-4"><Pagination paginator={members} /></div>
            </div>
        </PanelLayout>
    );
}
