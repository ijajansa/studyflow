import { fmtDate } from '@/components/seat-picker';
import { Empty } from '@/components/ui';
import PanelLayout from '@/layouts/panel-layout';
import { inr } from '@/lib';
import { Head, Link, router, useForm } from '@inertiajs/react';
import { Lock, LockOpen, Plus, Wrench } from 'lucide-react';
import React, { useState } from 'react';

const stateBadge: any = {
    free: 'bg-emerald-100 text-emerald-800',
    occupied: 'bg-amber-100 text-amber-800',
    maintenance: 'bg-red-100 text-red-700',
    disabled: 'bg-slate-200 text-slate-600',
};

export default function Lockers({ branches, branch, lockers, members, counts, filters }: any) {
    const go = (patch: any) => router.get('/panel/lockers', { ...filters, ...patch }, { preserveScroll: true });
    const addForm = useForm({ branch_id: branch?.id, number: '', notes: '' });
    const [assignMember, setAssignMember] = useState('');
    const [assignLocker, setAssignLocker] = useState('');
    const member = members.find((m: any) => String(m.id) === String(assignMember));
    return (
        <PanelLayout title="Lockers" sub="Dedicated lockers — one student only, blocked in every timing slot">
            <Head title="Lockers" />
            <div className="mb-5 grid gap-3 sm:grid-cols-4">
                {[['Total lockers', counts.total], ['Free', counts.free], ['Dedicated / occupied', counts.occupied], ['Maintenance / disabled', counts.maintenance]].map(([label, value]: any) => (
                    <div key={label} className="rounded-3xl border border-slate-200 bg-white p-5">
                        <p className="text-[11px] font-extrabold uppercase tracking-wide text-slate-500">{label}</p>
                        <p className="mt-1 text-3xl font-black text-[#14532d]">{value}</p>
                    </div>
                ))}
            </div>
            <div className="mb-5 rounded-3xl border border-amber-200 bg-amber-50 px-5 py-4 text-sm font-semibold text-amber-900">
                A seat can be shared by different students in different slots, but a locker is personal storage —
                once dedicated, it stays blocked in <b>all slots</b> till settlement, cancellation or expiry releases it.
                Deposit {branch ? inr(branch.locker_deposit) : ''} is charged only when a locker is taken.
            </div>
            <div className="grid items-start gap-5 xl:grid-cols-3">
                <div className="rounded-3xl border border-slate-200 bg-white xl:col-span-2">
                    <div className="flex flex-wrap gap-2.5 border-b border-slate-100 p-4">
                        <select value={branch?.id ?? ''} onChange={(e) => go({ branch_id: e.target.value })} className="sf-input !w-auto font-bold">
                            {branches.map((b: any) => <option key={b.id} value={b.id}>{b.name} · {b.city}</option>)}
                        </select>
                        <select value={filters.state ?? ''} onChange={(e) => go({ state: e.target.value })} className="sf-input !w-auto font-bold">
                            <option value="">All states</option>
                            {['free', 'occupied', 'maintenance', 'disabled'].map((s) => <option key={s} value={s}>{s[0].toUpperCase() + s.slice(1)}</option>)}
                        </select>
                        <input value={filters.search ?? ''} placeholder="Search locker number"
                            onChange={(e) => go({ search: e.target.value })} className="sf-input !w-auto" />
                    </div>
                    {lockers.length === 0 ? <Empty title="No lockers here" sub="Add lockers for this branch, or create seats with locker numbers." /> : (
                        <div className="sf-table-wrap">
                            <table className="sf-table">
                                <thead><tr>
                                    <th className="sf-th">Locker</th><th className="sf-th">State</th>
                                    <th className="sf-th">Dedicated to</th><th className="sf-th">Seat · Slot</th>
                                    <th className="sf-th">Till</th><th className="sf-th"></th>
                                </tr></thead>
                                <tbody>
                                    {lockers.map((l: any) => (
                                        <tr key={l.id}>
                                            <td className="sf-td"><b className="inline-flex items-center gap-1.5 text-slate-900">
                                                {l.state === 'free' ? <LockOpen size={15} className="text-emerald-600" /> : <Lock size={15} className="text-[#14532d]" />}
                                                {l.number}</b>
                                                {l.notes && <span className="block text-[12px] font-semibold text-slate-500">{l.notes}</span>}</td>
                                            <td className="sf-td"><span className={`sf-badge ${stateBadge[l.state]}`}>{l.state}</span></td>
                                            <td className="sf-td">{l.holder
                                                ? <Link href={`/panel/members/${l.holder.membership_id}`} className="font-extrabold text-[#14532d] underline">{l.holder.student}</Link>
                                                : <span className="font-semibold text-slate-400">—</span>}
                                                {l.holder && <span className="block text-[12px] font-semibold text-slate-500">{l.holder.code} · {l.holder.status}</span>}</td>
                                            <td className="sf-td">{l.holder ? `${l.holder.seat ?? '—'} · ${l.holder.slot ?? '—'}` : '—'}</td>
                                            <td className="sf-td">{l.holder ? fmtDate(l.holder.until) : '—'}</td>
                                            <td className="sf-td text-right">
                                                {l.state === 'free' && (
                                                    <button onClick={() => router.post(`/panel/lockers/${l.id}`, { status: 'maintenance' }, { preserveScroll: true })}
                                                        className="sf-pbtn sf-pbtn-ghost !px-3 !py-2"><Wrench size={14} /> Maintenance</button>)}
                                                {l.status !== 'active' && (
                                                    <button onClick={() => router.post(`/panel/lockers/${l.id}`, { status: 'active' }, { preserveScroll: true })}
                                                        className="sf-pbtn sf-pbtn-primary !px-3 !py-2">Make active</button>)}
                                            </td>
                                        </tr>
                                    ))}
                                </tbody>
                            </table>
                        </div>
                    )}
                </div>
                <div className="space-y-5">
                    <form onSubmit={(e) => { e.preventDefault(); addForm.post('/panel/lockers', { preserveScroll: true, onSuccess: () => addForm.reset('number', 'notes') }); }}
                        className="rounded-3xl border border-slate-200 bg-white p-5">
                        <h2 className="flex items-center gap-2 font-black text-slate-900"><Plus size={17} className="text-[#14532d]" /> Add locker</h2>
                        <div className="mt-3 space-y-3">
                            <input value={addForm.data.number} onChange={(e) => addForm.setData('number', e.target.value)}
                                className="sf-input" placeholder="Locker number, e.g. L-61" />
                            {(addForm.errors as any).number && <span className="sf-error">{(addForm.errors as any).number}</span>}
                            <input value={addForm.data.notes} onChange={(e) => addForm.setData('notes', e.target.value)}
                                className="sf-input" placeholder="Notes (optional)" />
                            <button disabled={addForm.processing || !branch} className="sf-pbtn sf-pbtn-primary w-full">Add Locker</button>
                        </div>
                    </form>
                    <div className="rounded-3xl border border-slate-200 bg-white p-5">
                        <h2 className="flex items-center gap-2 font-black text-slate-900"><Lock size={17} className="text-[#14532d]" /> Assign / change / release</h2>
                        <div className="mt-3 space-y-3">
                            <select value={assignMember} onChange={(e) => setAssignMember(e.target.value)} className="sf-input">
                                <option value="">Select member…</option>
                                {members.map((m: any) => (
                                    <option key={m.id} value={m.id}>
                                        {m.student} · seat {m.seat} · {m.slot} · {m.locker_number ? `locker ${m.locker_number}` : 'no locker'}
                                    </option>
                                ))}
                            </select>
                            <select value={assignLocker} onChange={(e) => setAssignLocker(e.target.value)} className="sf-input">
                                <option value="">Select locker…</option>
                                <option value="none">No locker — release</option>
                                {lockers.map((l: any) => (
                                    <option key={l.id} value={l.id} disabled={l.state !== 'free' && String(member?.locker_id) !== String(l.id)}>
                                        Locker {l.number} — {l.state}{l.holder ? ` (${l.holder.student}, all slots blocked)` : ''}
                                    </option>
                                ))}
                            </select>
                            <button disabled={!assignMember || !assignLocker}
                                onClick={() => router.post(`/panel/lockers/assign/${assignMember}`, { locker_id: assignLocker }, { preserveScroll: true })}
                                className="sf-pbtn sf-pbtn-primary w-full">Apply Locker Change</button>
                            <p className="text-[12px] font-medium leading-relaxed text-slate-500">
                                Assigning a locker when no deposit is held adds the refundable deposit to the member ledger.
                                Releasing keeps the deposit for settlement at the branch.
                            </p>
                        </div>
                    </div>
                </div>
            </div>
        </PanelLayout>
    );
}
