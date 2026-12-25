import { Empty } from '@/components/ui';
import { inr } from '@/lib';
import PanelLayout from '@/layouts/panel-layout';
import { Head, router } from '@inertiajs/react';
import { ChartColumn, Download, TrendingDown, TrendingUp } from 'lucide-react';
import React from 'react';

const catLabel: any = { rent: 'Branch rent', electricity: 'Electricity', water: 'Water', staff_salary: 'Staff salary', maintenance: 'Maintenance', cleaning: 'Cleaning', internet: 'Internet', other: 'Other',
    admission: 'Admission fee', plan: 'Plan fee', locker_deposit: 'Locker deposit', renewal: 'Renewal', late_fee: 'Late fee', damage: 'Damage' };
const fmtMins = (m: number) => `${Math.floor(m / 60)}h${m % 60 ? ` ${m % 60}m` : ''}`;

export default function Reports({ branches, from, to, filters, totals, per_branch, by_category, by_slot, expense_by_category, trend }: any) {
    const go = (patch: any) => router.get('/panel/reports', { branch_id: filters.branch_id, from, to, ...patch }, { preserveScroll: true });
    const trendMax = Math.max(1, ...trend.flatMap((t: any) => [t.income, t.expenses]));
    const bar = (label: string, value: number, max: number, color: string) => (
        <div key={label}>
            <div className="flex items-center justify-between text-sm">
                <b className="text-slate-800">{label}</b><span className="font-black text-slate-900">{inr(value)}</span>
            </div>
            <div className="mt-1 h-2.5 overflow-hidden rounded-full bg-slate-100">
                <div className="h-full rounded-full" style={{ width: `${max ? Math.min(100, value * 100 / max) : 0}%`, background: color }} />
            </div>
        </div>
    );
    return (
        <PanelLayout title="Reports & P&L" sub={`${from} → ${to} · income is cash collected minus refunds; locker deposit held is not profit`}
            actions={<a href={`/panel/reports/export?from=${from}&to=${to}${filters.branch_id ? `&branch_id=${filters.branch_id}` : ''}`}
                className="sf-pbtn sf-pbtn-primary"><Download size={16} /> Export CSV</a>}>
            <Head title="Reports & P&L" />
            <div className="mb-5 flex flex-wrap items-center gap-2.5">
                <select value={filters.branch_id ?? ''} onChange={(e) => go({ branch_id: e.target.value || undefined })} className="sf-input !w-auto font-bold">
                    <option value="">All my branches</option>
                    {branches.map((b: any) => <option key={b.id} value={b.id}>{b.name} · {b.city}</option>)}
                </select>
                <input type="date" value={from} onChange={(e) => go({ from: e.target.value })} className="sf-input !w-auto font-bold" />
                <span className="font-black text-slate-400">→</span>
                <input type="date" value={to} onChange={(e) => go({ to: e.target.value })} className="sf-input !w-auto font-bold" />
                {[['This month', () => { const d = new Date(); go({ from: `${d.getFullYear()}-${String(d.getMonth() + 1).padStart(2, '0')}-01`, to: new Date(d.getFullYear(), d.getMonth() + 1, 0).toISOString().slice(0, 10) }); }],
                  ['Last 3 months', () => { const d = new Date(); d.setMonth(d.getMonth() - 2); go({ from: `${d.getFullYear()}-${String(d.getMonth() + 1).padStart(2, '0')}-01`, to: new Date().toISOString().slice(0, 10) }); }]]
                    .map(([label, fn]: any) => (
                        <button key={label} onClick={fn} className="sf-chip bg-[#f2f7f0] text-[#14532d] hover:bg-[#e2efe0]">{label}</button>
                    ))}
            </div>

            <div className="grid grid-cols-2 gap-3 lg:grid-cols-4">
                <div className="rounded-3xl border border-slate-200 bg-white p-6">
                    <TrendingUp size={20} className="text-emerald-600" />
                    <p className="mt-2 text-3xl font-black text-emerald-700">{inr(totals.income)}</p>
                    <p className="text-[11px] font-extrabold uppercase tracking-wide text-slate-500">Income collected</p>
                </div>
                <div className="rounded-3xl border border-slate-200 bg-white p-6">
                    <TrendingDown size={20} className="text-red-500" />
                    <p className="mt-2 text-3xl font-black text-red-700">{inr(totals.expenses)}</p>
                    <p className="text-[11px] font-extrabold uppercase tracking-wide text-slate-500">Expenses</p>
                </div>
                <div className={`rounded-3xl p-6 text-white ${totals.profit >= 0 ? 'sf-gradient' : 'bg-red-700'}`}>
                    <ChartColumn size={20} />
                    <p className="mt-2 text-3xl font-black">{inr(totals.profit)}</p>
                    <p className="text-[11px] font-extrabold uppercase tracking-wide opacity-80">Net profit · {totals.margin_percent}% margin</p>
                </div>
                <div className="rounded-3xl border border-slate-200 bg-white p-6">
                    <p className="text-3xl font-black text-slate-900">{per_branch.reduce((a: number, b: any) => a + b.active_members, 0)}</p>
                    <p className="text-[11px] font-extrabold uppercase tracking-wide text-slate-500">Active members</p>
                    <p className="mt-1 text-sm font-bold text-red-600">Dues {inr(per_branch.reduce((a: number, b: any) => a + b.dues, 0))}</p>
                </div>
            </div>

            {/* Trend */}
            <div className="mt-5 rounded-3xl border border-slate-200 bg-white p-6">
                <h2 className="font-black text-slate-900">Income vs expenses — last 6 months</h2>
                <div className="mt-6 flex h-44 items-end gap-4">
                    {trend.map((t: any) => (
                        <div key={t.month} className="flex flex-1 flex-col items-center gap-2" title={`${t.month}: income ${inr(t.income)}, expenses ${inr(t.expenses)}, profit ${inr(t.profit)}`}>
                            <div className="flex h-36 w-full items-end justify-center gap-1.5">
                                <div className="w-5 rounded-t-lg bg-[#14532d]" style={{ height: `${Math.max(2, t.income * 100 / trendMax)}%` }} />
                                <div className="w-5 rounded-t-lg bg-red-400" style={{ height: `${Math.max(2, t.expenses * 100 / trendMax)}%` }} />
                            </div>
                            <span className="text-[11px] font-extrabold text-slate-500">{t.month}</span>
                            <span className={`text-[11px] font-black ${t.profit >= 0 ? 'text-emerald-700' : 'text-red-600'}`}>{inr(t.profit)}</span>
                        </div>
                    ))}
                </div>
                <p className="mt-3 flex gap-4 text-[12px] font-extrabold text-slate-500">
                    <span><span className="mr-1.5 inline-block h-3 w-3 rounded bg-[#14532d]" />Income</span>
                    <span><span className="mr-1.5 inline-block h-3 w-3 rounded bg-red-400" />Expenses</span>
                </p>
            </div>

            {/* Per branch P&L + utilisation */}
            <div className="mt-5 rounded-3xl border border-slate-200 bg-white">
                <h2 className="px-6 pt-6 font-black text-slate-900">Branch P&L & seat utilisation</h2>
                {per_branch.length === 0 ? <Empty title="No branches" /> : (
                    <div className="sf-table-wrap mt-3">
                        <table className="sf-table">
                            <thead><tr>
                                <th className="sf-th">Branch</th><th className="sf-th">Income</th><th className="sf-th">Expenses</th>
                                <th className="sf-th">Profit</th><th className="sf-th">Seat utilisation</th>
                                <th className="sf-th">Revenue / seat</th><th className="sf-th">Visits · Study</th><th className="sf-th">Dues</th>
                            </tr></thead>
                            <tbody>
                                {per_branch.map((b: any) => (
                                    <tr key={b.id}>
                                        <td className="sf-td"><b className="text-slate-900">{b.name}</b>
                                            <span className="block text-[12px] font-semibold text-slate-500">{b.city}{b.owner ? ` · ${b.owner}` : ''} · {b.active_members} active</span></td>
                                        <td className="sf-td font-black text-emerald-700">{inr(b.income)}</td>
                                        <td className="sf-td font-black text-red-700">{inr(b.expenses)}</td>
                                        <td className={`sf-td font-black ${b.profit >= 0 ? 'text-[#14532d]' : 'text-red-700'}`}>{inr(b.profit)}
                                            <span className="block text-[12px] font-semibold text-slate-500">{b.margin_percent}% margin</span></td>
                                        <td className="sf-td min-w-[150px]">
                                            <b>{b.allocated_seats}/{b.seats} seats · {b.utilisation_percent}%</b>
                                            <span className="mt-1 block h-2 overflow-hidden rounded-full bg-slate-100">
                                                <span className="block h-full rounded-full bg-[#14532d]" style={{ width: `${Math.min(100, b.utilisation_percent)}%` }} />
                                            </span>
                                        </td>
                                        <td className="sf-td font-bold">{inr(b.revenue_per_seat)}</td>
                                        <td className="sf-td">{b.visits} visits<span className="block text-[12px] font-semibold text-slate-500">{fmtMins(b.study_minutes)} studied</span></td>
                                        <td className="sf-td font-bold text-red-600">{b.dues ? inr(b.dues) : '—'}</td>
                                    </tr>
                                ))}
                            </tbody>
                        </table>
                    </div>
                )}
                <div className="pb-4" />
            </div>

            <div className="mt-5 grid gap-5 xl:grid-cols-3">
                <div className="rounded-3xl border border-slate-200 bg-white p-6">
                    <h2 className="font-black text-slate-900">Charges by type</h2>
                    <div className="mt-4 space-y-3.5">
                        {by_category.length === 0 && <p className="text-sm font-semibold text-slate-500">No charges in this period.</p>}
                        {by_category.map((r: any) => bar(`${catLabel[r.category] ?? r.category} (${r.n})`, Number(r.total), Number(by_category[0]?.total ?? 1), '#14532d'))}
                    </div>
                </div>
                <div className="rounded-3xl border border-slate-200 bg-white p-6">
                    <h2 className="font-black text-slate-900">Plan income by slot</h2>
                    <div className="mt-4 space-y-3.5">
                        {by_slot.length === 0 && <p className="text-sm font-semibold text-slate-500">No plan income in this period.</p>}
                        {by_slot.map((r: any) => bar(`${r.slot} · ${r.duration} (${r.n})`, Number(r.total), Number(by_slot[0]?.total ?? 1), '#166534'))}
                    </div>
                </div>
                <div className="rounded-3xl border border-slate-200 bg-white p-6">
                    <h2 className="font-black text-slate-900">Expenses by category</h2>
                    <div className="mt-4 space-y-3.5">
                        {expense_by_category.length === 0 && <p className="text-sm font-semibold text-slate-500">No expenses recorded — add rent & salary for true profit.</p>}
                        {expense_by_category.map((r: any) => bar(`${catLabel[r.category] ?? r.category} (${r.n})`, Number(r.total), Number(expense_by_category[0]?.total ?? 1), '#dc2626'))}
                    </div>
                </div>
            </div>
        </PanelLayout>
    );
}
