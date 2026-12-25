import { fmtDate, statusBadge } from '@/components/seat-picker';
import { Empty, Pagination } from '@/components/ui';
import PanelLayout from '@/layouts/panel-layout';
import { inr } from '@/lib';
import { Head, Link, router, useForm } from '@inertiajs/react';
import { AlertTriangle, CalendarDays, Download, IndianRupee, ReceiptText, Settings2, Wallet } from 'lucide-react';
import React, { useState } from 'react';

export default function Collections({ stats, branch_wise, dues, recent, branches, can_configure, filters }: any) {
    const [branchId, setBranchId] = useState(filters.branch_id || '');
    const [filter, setFilter] = useState(filters.filter || '');
    const [search, setSearch] = useState(filters.search || '');
    const apply = (patch: any = {}) => router.get('/panel/collections',
        { branch_id: branchId || undefined, filter: filter || undefined, search: search || undefined, ...patch },
        { preserveScroll: true });
    const cards = [
        { label: "Today's collection", value: stats.today, icon: Wallet },
        { label: 'This week', value: stats.week, icon: CalendarDays },
        { label: 'This month', value: stats.month, icon: IndianRupee },
        { label: `Total dues (${stats.dues_members} members)`, value: stats.dues_amount, icon: AlertTriangle, red: true },
    ];
    return (
        <PanelLayout title="Collections & Dues" sub="Fee collections, pending dues, late-fee & grace rules"
            actions={<>
                <button onClick={() => confirm('Apply late fee to all overdue balances as per branch rules?') && router.post('/panel/collections/apply-late-fees', {}, { preserveScroll: true })}
                    className="sf-pbtn sf-pbtn-ghost"><AlertTriangle size={16} /> Apply Late Fees</button>
                <a href="/panel/collections/export" className="sf-pbtn sf-pbtn-primary"><Download size={16} /> Export CSV</a>
            </>}>
            <Head title="Collections & Dues" />
            <div className="grid gap-4 sm:grid-cols-2 xl:grid-cols-4">
                {cards.map((c) => (
                    <div key={c.label} className="rounded-3xl border border-slate-200 bg-white p-5">
                        <p className="flex items-center gap-2 text-[11px] font-extrabold uppercase tracking-wide text-slate-500">
                            <c.icon size={15} className={c.red ? 'text-red-500' : 'text-[#14532d]'} /> {c.label}</p>
                        <p className={`mt-2 text-3xl font-black ${c.red && c.value ? 'text-red-600' : 'text-slate-900'}`}>{inr(c.value)}</p>
                        {c.red && <p className="mt-1 text-[13px] font-semibold text-slate-500">{stats.overdue_members} overdue member(s)</p>}
                    </div>
                ))}
            </div>

            <div className="mt-6 grid items-start gap-6 xl:grid-cols-3">
                <div className="space-y-6 xl:col-span-2">
                    <div className="overflow-hidden rounded-3xl border border-slate-200 bg-white">
                        <div className="flex flex-wrap items-center justify-between gap-3 border-b border-slate-100 px-5 py-4">
                            <h2 className="flex items-center gap-2 font-black text-slate-900"><AlertTriangle size={18} className="text-red-500" /> Pending dues</h2>
                            <div className="flex flex-wrap gap-2">
                                <select value={branchId} onChange={(e) => { setBranchId(e.target.value); apply({ branch_id: e.target.value || undefined }); }} className="sf-input !w-auto !py-2 font-bold">
                                    <option value="">All branches</option>
                                    {branches.map((b: any) => <option key={b.id} value={b.id}>{b.name} · {b.city}</option>)}
                                </select>
                                <select value={filter} onChange={(e) => { setFilter(e.target.value); apply({ filter: e.target.value || undefined }); }} className="sf-input !w-auto !py-2 font-bold">
                                    <option value="">All dues</option><option value="overdue">Overdue only</option>
                                </select>
                                <input value={search} onChange={(e) => setSearch(e.target.value)}
                                    onKeyDown={(e) => e.key === 'Enter' && apply()} placeholder="Search name / phone / code"
                                    className="sf-input !w-52 !py-2" />
                            </div>
                        </div>
                        {dues.data.length === 0 ? <Empty title="No dues pending 🎉" sub="Every member has cleared their fees." /> : (
                            <div className="sf-table-wrap"><table className="sf-table">
                                <thead className="bg-[#f6f8f3]"><tr>
                                    <th className="sf-th">Student</th><th className="sf-th">Branch · Seat · Slot</th>
                                    <th className="sf-th">Valid till</th><th className="sf-th text-right">Dues</th><th className="sf-th"></th>
                                </tr></thead>
                                <tbody>{dues.data.map((m: any) => (
                                    <tr key={m.id}>
                                        <td className="sf-td"><Link href={`/panel/members/${m.id}`} className="font-black text-slate-900 hover:text-[#14532d]">{m.student.name}</Link>
                                            <p className="text-[12px] font-semibold text-slate-500">{m.code} · {m.student.phone}</p></td>
                                        <td className="sf-td font-semibold">{m.branch.name}<p className="text-[12px] text-slate-500">Seat {m.seat?.seat_number} · {m.slot.name}</p></td>
                                        <td className="sf-td font-semibold">{fmtDate(m.end_date)}
                                            <span className={`sf-badge ml-2 ${statusBadge(m.status)}`}>{m.status}</span>
                                            {m.overdue_days > 0 && <p className="text-[12px] font-extrabold text-red-600">{m.overdue_days} day(s) overdue</p>}</td>
                                        <td className="sf-td text-right font-black text-red-600">{inr(m.balance)}</td>
                                        <td className="sf-td text-right"><Link href={`/panel/members/${m.id}`} className="sf-pbtn sf-pbtn-ghost !px-3 !py-1.5">Collect</Link></td>
                                    </tr>
                                ))}</tbody>
                            </table></div>
                        )}
                        <div className="px-5 pb-4"><Pagination paginator={dues} /></div>
                    </div>

                    <div className="overflow-hidden rounded-3xl border border-slate-200 bg-white">
                        <h2 className="flex items-center gap-2 border-b border-slate-100 px-5 py-4 font-black text-slate-900">
                            <ReceiptText size={18} className="text-[#14532d]" /> Recent ledger entries</h2>
                        <div className="divide-y divide-slate-50">
                            {recent.map((e: any) => (
                                <div key={e.id} className="flex flex-wrap items-center justify-between gap-2 px-5 py-3">
                                    <div className="min-w-0">
                                        <p className="truncate text-sm font-bold text-slate-800">{e.student?.name} · {e.category.replace(/_/g, ' ')}
                                            <span className={`sf-badge ml-2 ${e.entry_type === 'charge' ? 'bg-amber-100 text-amber-800' : e.entry_type === 'refund' ? 'bg-violet-100 text-violet-800' : 'bg-emerald-100 text-emerald-800'}`}>{e.entry_type}</span></p>
                                        <p className="text-[12px] font-semibold text-slate-500">{fmtDate(e.entry_date)} · {e.branch?.name} · {e.membership_code}{e.receipt_code ? ` · ${e.receipt_code}` : ''}</p>
                                    </div>
                                    <b className={e.entry_type === 'payment' ? 'text-emerald-700' : 'text-slate-900'}>{e.entry_type === 'payment' ? '−' : '+'}{inr(e.amount)}</b>
                                </div>
                            ))}
                        </div>
                    </div>
                </div>

                <div className="space-y-6">
                    <div className="rounded-3xl border border-slate-200 bg-white p-5">
                        <h2 className="font-black text-slate-900">Branch-wise (this month)</h2>
                        <div className="mt-4 space-y-3">
                            {branch_wise.map((b: any) => (
                                <div key={b.id} className="rounded-2xl bg-[#f6f8f3] p-4">
                                    <p className="flex justify-between gap-2 font-black text-slate-900"><span>{b.name}</span><span className="text-[#14532d]">{inr(b.month_collection)}</span></p>
                                    <p className="mt-1 text-[13px] font-semibold text-slate-500">{b.city} · dues {inr(b.dues_amount)} ({b.dues_members} members)</p>
                                    <p className="text-[12px] font-semibold text-slate-400">Grace {b.grace_days}d · late fee {inr(b.late_fee_amount)} after {b.late_fee_after_days}d</p>
                                </div>
                            ))}
                        </div>
                    </div>
                    {can_configure && <BranchRules branches={branch_wise} />}
                </div>
            </div>
        </PanelLayout>
    );
}

function BranchRules({ branches }: any) {
    const [branchId, setBranchId] = useState(branches[0]?.id);
    const branch = branches.find((b: any) => b.id === Number(branchId)) || branches[0];
    const form = useForm({ grace_days: branch?.grace_days ?? 3, late_fee_amount: branch?.late_fee_amount ?? 100, late_fee_after_days: branch?.late_fee_after_days ?? 3 });
    if (!branch) return null;
    return (
        <form onSubmit={(e) => { e.preventDefault(); form.post(`/panel/collections/branch-settings/${branch.id}`, { preserveScroll: true }); }}
            className="rounded-3xl border border-slate-200 bg-white p-5">
            <h2 className="flex items-center gap-2 font-black text-slate-900"><Settings2 size={18} className="text-[#14532d]" /> Grace & late-fee rules</h2>
            <div className="mt-4 space-y-3">
                <div><label className="sf-label">Branch</label>
                    <select value={branchId} className="sf-input font-bold" onChange={(e) => {
                        const b = branches.find((x: any) => x.id === Number(e.target.value));
                        setBranchId(e.target.value);
                        form.setData({ grace_days: b.grace_days, late_fee_amount: b.late_fee_amount, late_fee_after_days: b.late_fee_after_days });
                    }}>
                        {branches.map((b: any) => <option key={b.id} value={b.id}>{b.name} · {b.city}</option>)}
                    </select></div>
                <div className="grid grid-cols-3 gap-2">
                    <div><label className="sf-label">Grace days</label>
                        <input type="number" min={0} max={30} value={form.data.grace_days} onChange={(e) => form.setData('grace_days', Number(e.target.value))} className="sf-input" /></div>
                    <div><label className="sf-label">Late fee ₹</label>
                        <input type="number" min={0} value={form.data.late_fee_amount} onChange={(e) => form.setData('late_fee_amount', Number(e.target.value))} className="sf-input" /></div>
                    <div><label className="sf-label">After days</label>
                        <input type="number" min={0} max={60} value={form.data.late_fee_after_days} onChange={(e) => form.setData('late_fee_after_days', Number(e.target.value))} className="sf-input" /></div>
                </div>
                <p className="text-[13px] font-medium leading-relaxed text-slate-500">After expiry the seat stays held for grace days, then releases to the waiting list. Late fee applies once when dues stay unpaid beyond the set days.</p>
                <button disabled={form.processing} className="sf-pbtn sf-pbtn-primary w-full">Save Rules</button>
            </div>
        </form>
    );
}
