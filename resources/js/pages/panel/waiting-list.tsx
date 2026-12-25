import { fmtDate, statusBadge } from '@/components/seat-picker';
import { Empty, Pagination } from '@/components/ui';
import PanelLayout from '@/layouts/panel-layout';
import { Head, Link, router } from '@inertiajs/react';
import { BellRing, UserPlus, XCircle } from 'lucide-react';
import React from 'react';

export default function WaitingList({ entries, branches, filters }: any) {
    const go = (patch: any) => router.get('/panel/waiting-list', { ...filters, ...patch }, { preserveScroll: true });
    return (
        <PanelLayout title="Waiting List" sub="Students waiting for a seat — notify them when one opens"
            actions={<Link href="/panel/members/admission" className="sf-pbtn sf-pbtn-primary"><UserPlus size={16} /> New Admission</Link>}>
            <Head title="Waiting List" />
            <div className="rounded-3xl border border-slate-200 bg-white">
                <div className="flex flex-wrap gap-2.5 border-b border-slate-100 p-4">
                    <select value={filters.branch_id ?? ''} onChange={(e) => go({ branch_id: e.target.value })} className="sf-input !w-auto font-bold">
                        <option value="">All branches</option>
                        {branches.map((b: any) => <option key={b.id} value={b.id}>{b.name} · {b.city}</option>)}
                    </select>
                    <select value={filters.status ?? ''} onChange={(e) => go({ status: e.target.value })} className="sf-input !w-auto font-bold">
                        <option value="">All statuses</option>
                        {['waiting', 'notified', 'converted', 'cancelled'].map((s) => <option key={s} value={s}>{s[0].toUpperCase() + s.slice(1)}</option>)}
                    </select>
                </div>
                {entries.data.length === 0 ? <Empty title="Waiting list is empty" sub="When a slot is full, students can join from the booking page." /> : (
                    <div className="sf-table-wrap">
                        <table className="sf-table">
                            <thead><tr>
                                <th className="sf-th">Student</th><th className="sf-th">Branch · Slot</th>
                                <th className="sf-th">Plan</th><th className="sf-th">Seats free now</th>
                                <th className="sf-th">Status</th><th className="sf-th"></th>
                            </tr></thead>
                            <tbody>
                                {entries.data.map((e: any) => (
                                    <tr key={e.id}>
                                        <td className="sf-td"><b className="text-slate-900">{e.student.name}</b>
                                            <span className="block text-[12px] font-semibold text-slate-500">{e.student.exam || '—'} · {e.student.phone} · joined {fmtDate(e.created_at.slice(0, 10))}</span></td>
                                        <td className="sf-td">{e.branch.name} · {e.branch.city}
                                            <span className="block text-[12px] font-semibold text-slate-500">{e.slot.name} · {e.slot.time_label}</span></td>
                                        <td className="sf-td capitalize">{e.plan_duration}
                                            {e.preferred_start && <span className="block text-[12px] font-semibold text-slate-500">from {fmtDate(e.preferred_start)}</span>}</td>
                                        <td className="sf-td">{e.seats_available > 0
                                            ? <b className="text-emerald-700">{e.seats_available} free</b>
                                            : <span className="font-bold text-red-600">Full</span>}</td>
                                        <td className="sf-td"><span className={`sf-badge ${statusBadge(e.status)}`}>{e.status}</span></td>
                                        <td className="sf-td text-right">
                                            <div className="flex justify-end gap-2">
                                                {['waiting', 'notified'].includes(e.status) && <>
                                                    <button onClick={() => router.post(`/panel/waiting-list/${e.id}`, { action: 'notify' }, { preserveScroll: true })}
                                                        className="sf-pbtn sf-pbtn-primary !px-3 !py-2"><BellRing size={15} /> Notify</button>
                                                    <button onClick={() => router.post(`/panel/waiting-list/${e.id}`, { action: 'cancel' }, { preserveScroll: true })}
                                                        className="sf-pbtn sf-pbtn-ghost !px-3 !py-2"><XCircle size={15} /></button>
                                                </>}
                                            </div>
                                        </td>
                                    </tr>
                                ))}
                            </tbody>
                        </table>
                    </div>
                )}
                <div className="px-4 pb-4"><Pagination paginator={entries} /></div>
            </div>
        </PanelLayout>
    );
}
