import { fmtDate, statusBadge } from '@/components/seat-picker';
import { Empty, Flash, Pagination } from '@/components/ui';
import PublicLayout from '@/layouts/public-layout';
import { inr } from '@/lib';
import { Head, Link, useForm } from '@inertiajs/react';
import { Armchair, ReceiptText, RefreshCw, Wallet } from 'lucide-react';
import React, { useState } from 'react';

const catLabel = (c: string) => c.replace(/_/g, ' ').replace(/\b\w/g, (x) => x.toUpperCase());

export default function Payments({ entries, memberships, razorpay_configured }: any) {
    const [payFor, setPayFor] = useState<any>(null);
    const form = useForm({ amount: '', payment_method: 'test' });
    const duesMembers = memberships.filter((m: any) => m.balance > 0);
    return (
        <PublicLayout>
            <Head title="My Payments" />
            <section className="sf-wrap py-10 sm:py-12">
                <p className="sf-eyebrow bg-[#e2efe0] text-[#14532d]"><Wallet size={13} /> My payments</p>
                <h1 className="mt-3 font-serif text-4xl font-black text-[#052e16]">Fees, receipts & dues</h1>
                <div className="mt-6"><Flash /></div>

                {duesMembers.length > 0 && (
                    <div className="mb-6 grid gap-4 lg:grid-cols-2">
                        {duesMembers.map((m: any) => (
                            <div key={m.id} className="sf-card border-red-200 p-5">
                                <div className="flex flex-wrap items-center justify-between gap-3">
                                    <div>
                                        <p className="text-[11px] font-extrabold uppercase tracking-wide text-slate-500">{m.code} · {m.branch.name}</p>
                                        <p className="font-black text-slate-900">Seat {m.seat?.seat_number} · {m.slot.name} slot</p>
                                        <p className="text-sm font-semibold text-slate-500">Valid till {fmtDate(m.end_date)}</p>
                                    </div>
                                    <div className="text-right">
                                        <p className="text-[11px] font-extrabold uppercase text-red-500">Dues</p>
                                        <p className="text-2xl font-black text-red-600">{inr(m.balance)}</p>
                                    </div>
                                </div>
                                {payFor?.id === m.id ? (
                                    <form onSubmit={(e) => { e.preventDefault(); form.post(`/account/memberships/${m.id}/pay-dues`, { preserveScroll: true, onSuccess: () => setPayFor(null) }); }}
                                        className="mt-4 grid grid-cols-2 gap-2">
                                        <input type="number" min={1} max={m.balance} value={form.data.amount}
                                            onChange={(e) => form.setData('amount', e.target.value)} className="sf-input" placeholder="Amount" />
                                        <select value={form.data.payment_method} onChange={(e) => form.setData('payment_method', e.target.value)} className="sf-input">
                                            <option value="test">Test payment</option>
                                            <option value="razorpay" disabled={!razorpay_configured}>Razorpay{razorpay_configured ? '' : ' (not configured)'}</option>
                                        </select>
                                        <button disabled={form.processing} className="sf-btn sf-btn-primary col-span-2 !rounded-xl !py-2.5">Pay Dues</button>
                                    </form>
                                ) : (
                                    <div className="mt-4 flex flex-wrap gap-2">
                                        <button onClick={() => { setPayFor(m); form.setData('amount', m.balance); }} className="sf-btn sf-btn-primary !rounded-xl !px-5 !py-2.5"><Wallet size={15} /> Pay Online</button>
                                        <Link href={`/account/memberships/${m.id}/renew`} className="sf-btn sf-btn-outline !rounded-xl !px-5 !py-2.5"><RefreshCw size={15} /> Renew</Link>
                                    </div>
                                )}
                            </div>
                        ))}
                    </div>
                )}

                <div className="sf-card overflow-hidden">
                    <div className="flex flex-wrap items-center justify-between gap-3 border-b border-slate-100 px-6 py-4">
                        <h2 className="flex items-center gap-2 font-black text-slate-900"><ReceiptText size={18} className="text-[#14532d]" /> Fee ledger</h2>
                        <span className="text-[13px] font-semibold text-slate-500">Newest first · every charge, payment & refund</span>
                    </div>
                    {entries.data.length === 0 ? <Empty title="No payments yet" sub="Your fee charges and receipts will appear here." /> : (
                        <div className="sf-table-wrap">
                            <table className="sf-table">
                                <thead className="bg-[#f6f8f3]"><tr>
                                    <th className="sf-th">Date</th><th className="sf-th">Particulars</th>
                                    <th className="sf-th">Membership</th><th className="sf-th text-right">Amount</th>
                                    <th className="sf-th text-right">Balance</th><th className="sf-th">Receipt</th>
                                </tr></thead>
                                <tbody>
                                    {entries.data.map((e: any) => (
                                        <tr key={e.id}>
                                            <td className="sf-td whitespace-nowrap font-semibold">{fmtDate(e.entry_date)}</td>
                                            <td className="sf-td">
                                                <b className="text-slate-900">{catLabel(e.category)}</b>
                                                <span className={`sf-badge ml-2 ${e.entry_type === 'charge' ? 'bg-amber-100 text-amber-800' : e.entry_type === 'refund' ? 'bg-violet-100 text-violet-800' : 'bg-emerald-100 text-emerald-800'}`}>{e.entry_type}</span>
                                                {e.notes && <p className="mt-0.5 max-w-md text-[13px] text-slate-500">{e.notes}</p>}
                                                {e.payment_mode && <p className="text-[12px] font-bold uppercase text-slate-400">{e.payment_mode.replace('_', ' ')}</p>}
                                            </td>
                                            <td className="sf-td font-semibold">{e.membership_code}<p className="text-[12px] text-slate-500">{e.branch?.name}</p></td>
                                            <td className={`sf-td text-right font-black ${e.entry_type === 'charge' ? 'text-slate-900' : e.entry_type === 'refund' ? 'text-violet-700' : 'text-emerald-700'}`}>
                                                {e.entry_type === 'payment' ? '−' : '+'}{inr(e.amount)}
                                            </td>
                                            <td className="sf-td text-right font-bold text-slate-700">{e.balance_after > 0 ? inr(e.balance_after) : 'Nil'}</td>
                                            <td className="sf-td">{e.receipt_code
                                                ? <Link href={`/account/payments/${e.id}/receipt`} className="font-extrabold text-[#14532d] underline">{e.receipt_code}</Link>
                                                : <span className="text-slate-400">—</span>}</td>
                                        </tr>
                                    ))}
                                </tbody>
                            </table>
                        </div>
                    )}
                    <div className="px-6 pb-5"><Pagination paginator={entries} /></div>
                </div>

                <div className="mt-6 grid gap-4 sm:grid-cols-2 lg:grid-cols-3">
                    {memberships.map((m: any) => (
                        <div key={m.id} className="sf-card p-5">
                            <div className="flex items-center justify-between gap-2">
                                <p className="flex items-center gap-2 font-black text-slate-900"><Armchair size={16} className="text-[#14532d]" /> Seat {m.seat?.seat_number} · {m.slot.name}</p>
                                <span className={`sf-badge ${statusBadge(m.status)}`}>{m.status}</span>
                            </div>
                            <p className="mt-1 text-sm font-semibold text-slate-500">{m.branch.name} · till {fmtDate(m.end_date)}</p>
                            <p className="mt-3 text-sm font-semibold text-slate-600">Total {inr(m.total_amount)} · Paid {inr(m.amount_paid)} ·
                                <b className={m.balance ? ' text-red-600' : ' text-emerald-700'}> {m.balance ? `Dues ${inr(m.balance)}` : 'Fully paid ✓'}</b></p>
                            {['active', 'paused', 'grace', 'expired'].includes(m.status) &&
                                <Link href={`/account/memberships/${m.id}/renew`} className="mt-3 inline-flex items-center gap-1.5 text-sm font-extrabold text-[#14532d] underline"><RefreshCw size={14} /> Renew membership</Link>}
                        </div>
                    ))}
                </div>
            </section>
        </PublicLayout>
    );
}
