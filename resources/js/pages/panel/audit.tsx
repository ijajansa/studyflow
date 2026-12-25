import { Empty, Pagination } from '@/components/ui';
import PanelLayout from '@/layouts/panel-layout';
import { Head, router } from '@inertiajs/react';
import { ScrollText, Search } from 'lucide-react';
import React, { useState } from 'react';

export default function Audit({ logs, filters }: any) {
    const [search, setSearch] = useState(filters.search ?? '');
    return (
        <PanelLayout title="Audit Log" sub="Who did what — admissions, payments, expenses, complaints, automations">
            <Head title="Audit Log" />
            <div className="rounded-3xl border border-slate-200 bg-white">
                <div className="flex flex-wrap items-center gap-2.5 px-6 pt-6">
                    <h2 className="mr-2 flex items-center gap-2 font-black text-slate-900"><ScrollText size={18} className="text-[#14532d]" /> Activity</h2>
                    <div className="relative">
                        <Search size={15} className="absolute left-3 top-1/2 -translate-y-1/2 text-slate-400" />
                        <input value={search} onChange={(e) => setSearch(e.target.value)}
                            onKeyDown={(e) => e.key === 'Enter' && router.get('/panel/audit', { search, action: filters.action }, { preserveScroll: true })}
                            placeholder="Search description, Enter" className="sf-input !w-60 !pl-9" />
                    </div>
                    <select value={filters.action ?? ''} className="sf-input !w-auto font-bold"
                        onChange={(e) => router.get('/panel/audit', { action: e.target.value || undefined, search: filters.search }, { preserveScroll: true })}>
                        <option value="">All actions</option>
                        <option value="admission">Admissions</option><option value="payment">Payments</option>
                        <option value="expense">Expenses</option><option value="complaint">Complaints</option>
                        <option value="automation">Automations</option><option value="appearance">Appearance</option>
                    </select>
                </div>
                {logs.data.length === 0 ? <Empty title="No audit entries" sub="Key actions will be recorded here automatically." /> : (
                    <div className="sf-table-wrap mt-3">
                        <table className="sf-table">
                            <thead><tr><th className="sf-th">When</th><th className="sf-th">Action</th><th className="sf-th">Description</th><th className="sf-th">By</th><th className="sf-th">Branch</th></tr></thead>
                            <tbody>
                                {logs.data.map((l: any) => (
                                    <tr key={l.id}>
                                        <td className="sf-td whitespace-nowrap font-semibold">{new Date(l.created_at).toLocaleString('en-IN', { day: 'numeric', month: 'short', hour: 'numeric', minute: '2-digit' })}</td>
                                        <td className="sf-td"><span className="rounded-full bg-[#e2efe0] px-2.5 py-1 text-[11px] font-black text-[#14532d]">{l.action}</span></td>
                                        <td className="sf-td">{l.description}</td>
                                        <td className="sf-td">{l.user?.name ?? 'System'}<span className="block text-[12px] font-semibold capitalize text-slate-500">{l.user?.role ?? ''}</span></td>
                                        <td className="sf-td">{l.branch ? `${l.branch.name} · ${l.branch.city}` : '—'}</td>
                                    </tr>
                                ))}
                            </tbody>
                        </table>
                    </div>
                )}
                <div className="px-6 pb-6"><Pagination paginator={logs} /></div>
            </div>
        </PanelLayout>
    );
}
