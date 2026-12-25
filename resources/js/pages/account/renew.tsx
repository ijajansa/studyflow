import LockerSelect from '@/components/locker-select';
import { fmtDate, statusBadge } from '@/components/seat-picker';
import { Flash } from '@/components/ui';
import PublicLayout from '@/layouts/public-layout';
import { inr } from '@/lib';
import { Head, Link, router, useForm, usePage } from '@inertiajs/react';
import { Armchair, CalendarClock, CheckCircle2, Clock3, CreditCard, Lock, PartyPopper, RefreshCw, ShieldCheck, Store, Wallet } from 'lucide-react';
import React, { useEffect, useState } from 'react';

export default function Renew({ member: m, slots, prices, selection, quote, renewals, razorpay_configured }: any) {
    const { flash } = usePage<any>().props;
    const form = useForm({ plan_duration: selection.duration, timing_slot_id: selection.slot_id, payment_method: 'test', amount_paid: '', locker_id: 'none' as string, locker: false });
    const [paying, setPaying] = useState(false);
    const reload = (slot_id: number, duration: string) =>
        router.get(`/account/memberships/${m.id}/renew`, { slot_id, duration }, { preserveScroll: true });
    useEffect(() => {
        const c = flash?.razorpay_checkout;
        if (!c) return;
        const open = () => {
            const rzp = new (window as any).Razorpay({
                key: c.key, order_id: c.order_id, amount: c.amount, name: c.name, description: c.description,
                handler: (r: any) => router.post(`/account/memberships/${c.membership_id}/verify-payment`, r),
            });
            rzp.open();
        };
        if ((window as any).Razorpay) open();
        else { const s = document.createElement('script'); s.src = 'https://checkout.razorpay.com/v1/checkout.js'; s.onload = open; document.body.appendChild(s); }
    }, [flash?.razorpay_checkout]);
    const dues = Math.max(0, m.balance);
    const extraDeposit = !m.locker_number && form.data.locker_id !== 'none' ? (m.branch.locker_deposit ?? 0) : 0;
    const onlineTotal = quote.total + extraDeposit + dues;
    return (
        <PublicLayout>
            <Head title="Renew Membership" />
            <section className="sf-wrap py-10 sm:py-12">
                <p className="sf-eyebrow bg-[#e2efe0] text-[#14532d]"><RefreshCw size={13} /> Renew membership</p>
                <h1 className="mt-3 font-serif text-4xl font-black text-[#052e16]">Keep your seat, {m.student.name.split(' ')[0]}</h1>
                <div className="mt-6"><Flash /></div>
                <div className="grid items-start gap-6 lg:grid-cols-5">
                    <div className="space-y-6 lg:col-span-3">
                        <div className="sf-card overflow-hidden">
                            <div className="sf-gradient flex flex-wrap items-center justify-between gap-3 px-6 py-4 text-white">
                                <div>
                                    <p className="text-[11px] font-extrabold uppercase tracking-[.16em] text-[#fef3c7]">{m.code}</p>
                                    <h2 className="text-lg font-black">{m.branch.name} · {m.branch.city}</h2>
                                </div>
                                <span className={`sf-badge ${statusBadge(m.status)}`}>{m.status}{m.status === 'grace' && m.grace_until ? ` till ${fmtDate(m.grace_until)}` : ''}</span>
                            </div>
                            <div className="flex flex-wrap items-center gap-4 p-6">
                                <span className="grid h-20 w-20 shrink-0 place-items-center rounded-3xl bg-[#14532d] text-center text-[#fef3c7]">
                                    <span><Armchair size={22} className="mx-auto" /><b className="mt-1 block text-lg leading-none">{m.seat?.seat_number}</b></span>
                                </span>
                                <div className="space-y-1 text-sm font-semibold text-slate-600">
                                    <p className="flex items-center gap-2"><Clock3 size={15} className="text-[#14532d]" /> Current: <b className="text-slate-900">{m.slot.name} slot</b> · {m.slot.time_label}</p>
                                    <p className="flex items-center gap-2"><CalendarClock size={15} className="text-[#14532d]" /> Valid {fmtDate(m.start_date)} → <b className="text-slate-900">{fmtDate(m.end_date)}</b>
                                        {m.days_left !== null && <span className={m.days_left < 0 ? 'font-extrabold text-red-600' : 'text-emerald-700'}>· {m.days_left < 0 ? `${-m.days_left} days over` : `${m.days_left} days left`}</span>}</p>
                                    <p className="flex items-center gap-2"><Lock size={15} className="text-[#14532d]" /> Locker {m.locker_number || '—'} · deposit {m.deposit_status}</p>
                                </div>
                            </div>
                            {m.status === 'grace' && <p className="mx-6 mb-6 rounded-xl bg-amber-50 px-4 py-3 text-sm font-bold text-amber-900">Grace period: your seat is held till {fmtDate(m.grace_until)}. Renew before then or it will be released to the waiting list.</p>}
                        </div>

                        <form onSubmit={(e) => { e.preventDefault(); setPaying(true); form.post(`/account/memberships/${m.id}/renew`, { onFinish: () => setPaying(false) }); }}
                            className="sf-card p-6">
                            <h2 className="font-black text-slate-900">Choose renewal plan</h2>
                            <div className="mt-4 grid gap-4 sm:grid-cols-2">
                                <div><label className="sf-label">Timing slot (change allowed)</label>
                                    <select value={form.data.timing_slot_id} className="sf-input font-bold"
                                        onChange={(e) => { form.setData('timing_slot_id', Number(e.target.value)); reload(Number(e.target.value), form.data.plan_duration); }}>
                                        {slots.map((s: any) => <option key={s.id} value={s.id}>{s.name} · {s.time_label}</option>)}
                                    </select></div>
                                <div><label className="sf-label">Duration</label>
                                    <div className="grid grid-cols-3 gap-2">
                                        {['day', 'week', 'month'].map((d) => (
                                            <button type="button" key={d} onClick={() => { form.setData('plan_duration', d); reload(form.data.timing_slot_id, d); }}
                                                className={`rounded-xl border px-2 py-2.5 text-sm font-extrabold capitalize ${form.data.plan_duration === d ? 'border-[#14532d] bg-[#14532d] text-[#fef3c7]' : 'border-slate-200 bg-white text-slate-700 hover:border-[#14532d]'}`}>
                                                {d}<span className="block text-[11px] font-bold opacity-80">{prices?.[form.data.timing_slot_id]?.[d] ? inr(prices[form.data.timing_slot_id][d]) : '—'}</span>
                                            </button>
                                        ))}
                                    </div></div>
                            </div>
                            {m.locker_number
                                ? <p className="mt-4 flex items-center gap-2 rounded-xl bg-[#f6f8f3] px-4 py-3 text-sm font-bold text-slate-700"><Lock size={15} className="text-[#14532d]" /> Your dedicated locker {m.locker_number} stays yours in every slot — deposit carries forward.</p>
                                : <div className="mt-4"><LockerSelect lockers={quote.lockers ?? []} value={form.data.locker_id} deposit={m.branch.locker_deposit ?? 0}
                                    error={(form.errors as any).locker_id}
                                    onChange={(v: string) => form.setData({ ...form.data, locker_id: v, locker: v !== 'none' })} /></div>}
                            {!quote.seat_available && <p className="mt-4 rounded-xl bg-red-50 px-4 py-3 text-sm font-bold text-red-800">This seat is no longer available for the selected slot/period. Try another slot or visit the branch to pick a new seat.</p>}
                            <h3 className="mt-6 font-black text-slate-900">Payment</h3>
                            <div className="mt-3 grid gap-3 sm:grid-cols-3">
                                {[
                                    { v: 'test', icon: ShieldCheck, t: 'Test payment', s: 'Simulated online pay' },
                                    { v: 'razorpay', icon: CreditCard, t: 'Razorpay', s: razorpay_configured ? 'UPI / card / netbanking' : 'Not configured yet' },
                                    { v: 'pay_at_branch', icon: Store, t: 'Pay at branch', s: 'Renew now, pay later' },
                                ].map((o) => (
                                    <button type="button" key={o.v} disabled={o.v === 'razorpay' && !razorpay_configured}
                                        onClick={() => form.setData('payment_method', o.v)}
                                        className={`rounded-2xl border p-4 text-left transition disabled:cursor-not-allowed disabled:opacity-45 ${form.data.payment_method === o.v ? 'border-[#14532d] bg-[#e2efe0] ring-4 ring-[#14532d]/10' : 'border-slate-200 bg-white hover:border-[#14532d]'}`}>
                                        <o.icon size={20} className="text-[#14532d]" />
                                        <b className="mt-2 block text-sm text-slate-900">{o.t}</b>
                                        <span className="text-xs font-semibold text-slate-500">{o.s}</span>
                                    </button>
                                ))}
                            </div>
                            {form.errors.payment_method && <span className="sf-error">{form.errors.payment_method}</span>}
                            {(form.errors as any).seat_id && <span className="sf-error">{(form.errors as any).seat_id}</span>}
                            <button disabled={form.processing || paying || !quote.seat_available || quote.plan_fee === null}
                                className="sf-btn sf-btn-primary mt-6 w-full !rounded-xl !py-3.5">
                                <RefreshCw size={17} /> {form.data.payment_method === 'pay_at_branch' ? `Renew till ${fmtDate(quote.new_end)}` : `Pay ${inr(onlineTotal)} & Renew`}
                            </button>
                            <p className="mt-3 text-center text-xs font-semibold text-slate-500">No admission fee on renewal. Locker deposit carries forward while held.</p>
                        </form>

                        {renewals.length > 0 && (
                            <div className="sf-card p-6">
                                <h2 className="font-black text-slate-900">Renewal history</h2>
                                <div className="mt-3 space-y-2">
                                    {renewals.map((r: any) => (
                                        <p key={r.id} className="flex flex-wrap justify-between gap-2 rounded-xl bg-[#f6f8f3] px-4 py-3 text-sm font-semibold text-slate-600">
                                            <span>{fmtDate(r.new_start)} → <b className="text-slate-900">{fmtDate(r.new_end)}</b> · {r.new_slot} {r.new_duration}</span>
                                            <b className="text-[#14532d]">{inr(r.plan_fee + r.late_fee)}</b>
                                        </p>
                                    ))}
                                </div>
                            </div>
                        )}
                    </div>
                    <aside className="sf-card overflow-hidden lg:col-span-2">
                        <div className="sf-gradient px-6 py-5 text-white">
                            <p className="flex items-center gap-2 text-[11px] font-extrabold uppercase tracking-[.16em] text-[#fef3c7]"><Wallet size={14} /> Renewal summary</p>
                            <p className="mt-1 text-sm font-semibold text-emerald-100/90">{quote.slot_name} · {quote.duration} · {fmtDate(quote.new_start)} → {fmtDate(quote.new_end)}</p>
                        </div>
                        <div className="space-y-2.5 p-6 text-sm font-semibold text-slate-600">
                            <p className="flex justify-between"><span>Plan fee (current price)</span><b className="text-slate-900">{inr(quote.plan_fee)}</b></p>
                            {quote.late_fee > 0 && <p className="flex justify-between text-red-700"><span>Late fee</span><b>{inr(quote.late_fee)}</b></p>}
                            {(quote.deposit + extraDeposit) > 0 && <p className="flex justify-between"><span>Locker deposit</span><b className="text-slate-900">{inr(quote.deposit + extraDeposit)}</b></p>}
                            {dues > 0 && <p className="flex justify-between text-red-700"><span>Previous dues</span><b>{inr(dues)}</b></p>}
                            <p className="flex justify-between border-t border-dashed border-slate-200 pt-3 text-base">
                                <span className="font-black text-slate-900">{form.data.payment_method === 'pay_at_branch' ? 'Payable at branch' : 'Pay online'}</span>
                                <b className="text-[#14532d]">{inr(form.data.payment_method === 'pay_at_branch' ? quote.total + extraDeposit + dues : onlineTotal)}</b></p>
                            <p className="flex items-start gap-2 pt-2 text-[13px] leading-relaxed text-slate-500">
                                <CheckCircle2 size={15} className="mt-0.5 shrink-0 text-emerald-600" />
                                Same seat {m.seat?.seat_number} continues. New validity starts {fmtDate(quote.new_start)} — no gap in your study routine.
                            </p>
                            <Link href="/account/payments" className="sf-btn sf-btn-outline mt-3 w-full !rounded-xl">View My Payments</Link>
                        </div>
                    </aside>
                </div>
            </section>
        </PublicLayout>
    );
}
