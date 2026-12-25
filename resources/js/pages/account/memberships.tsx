import { fmtDate, statusBadge } from '@/components/seat-picker';
import { Empty, Flash, Modal } from '@/components/ui';
import PublicLayout from '@/layouts/public-layout';
import { inr } from '@/lib';
import { Head, Link, router, usePage } from '@inertiajs/react';
import { Armchair, BellPlus, CalendarClock, CheckCircle2, Clock3, Lock, MapPin, PartyPopper, Phone, RefreshCw, Wallet, XCircle } from 'lucide-react';
import React, { useState } from 'react';

export default function Memberships({ memberships, waiting }: any) {
    const { flash } = usePage<any>().props;
    const [showSuccess, setShowSuccess] = useState(!!flash?.admission_success);
    const [showRenewal, setShowRenewal] = useState(!!flash?.renewal_success);
    const s = flash?.admission_success;
    const rs = flash?.renewal_success;
    return (
        <PublicLayout>
            <Head title="My Membership" />
            <section className="sf-wrap py-12">
                <p className="sf-eyebrow bg-[#e2efe0] text-[#14532d]"><Armchair size={13} /> My membership</p>
                <h1 className="mt-3 font-serif text-4xl font-black text-[#052e16]">Your seat, your slot</h1>
                <div className="mt-6"><Flash /></div>
                {memberships.length === 0 && waiting.length === 0 && (
                    <div className="sf-card mt-2"><Empty title="No membership yet" sub="Browse branches, pick a timing slot and book your seat online." />
                        <div className="pb-10 text-center"><Link href="/branches" className="sf-btn sf-btn-primary"><Armchair size={16} /> Browse Branches</Link></div>
                    </div>
                )}
                <div className="grid gap-5 lg:grid-cols-2">
                    {memberships.map((m: any) => (
                        <article key={m.id} className="sf-card overflow-hidden">
                            <div className="sf-gradient flex flex-wrap items-center justify-between gap-3 px-6 py-4 text-white">
                                <div>
                                    <p className="text-[11px] font-extrabold uppercase tracking-[.16em] text-[#fef3c7]">{m.code} · {m.source === 'online' ? 'Online admission' : 'Walk-in admission'}</p>
                                    <h2 className="text-lg font-black">{m.branch.name} · {m.branch.city}</h2>
                                </div>
                                <span className={`sf-badge ${statusBadge(m.status)}`}>{m.status}</span>
                            </div>
                            <div className="p-6">
                                <div className="flex flex-wrap items-center gap-4">
                                    <span className="grid h-20 w-20 shrink-0 place-items-center rounded-3xl bg-[#14532d] text-center text-[#fef3c7]">
                                        <span><Armchair size={22} className="mx-auto" /><b className="mt-1 block text-lg leading-none">{m.seat?.seat_number ?? '—'}</b></span>
                                    </span>
                                    <div className="min-w-0 flex-1 space-y-1 text-sm font-semibold text-slate-600">
                                        <p className="flex items-center gap-2"><Clock3 size={15} className="text-[#14532d]" /> <b className="text-slate-900">{m.slot.name} slot</b> · {m.slot.time_label}</p>
                                        <p className="flex items-center gap-2"><CalendarClock size={15} className="text-[#14532d]" /> {fmtDate(m.start_date)} → {fmtDate(m.end_date)} ({m.plan_duration})
                                            {m.days_left !== null && m.status === 'active' && <span className={m.is_expiring_soon ? 'font-extrabold text-red-600' : 'text-emerald-700'}>· {m.days_left} days left</span>}
                                        </p>
                                        <p className="flex items-center gap-2"><MapPin size={15} className="text-[#14532d]" /> {m.seat?.section} · {m.seat?.seat_type}
                                            {m.locker_number && <span className="inline-flex items-center gap-1"><Lock size={13} /> Locker {m.locker_number}</span>}
                                        </p>
                                        {m.branch.phone && <p className="flex items-center gap-2"><Phone size={15} className="text-[#14532d]" /> {m.branch.phone}</p>}
                                    </div>
                                </div>
                                {m.status === 'pending' && <p className="mt-4 rounded-xl bg-amber-50 px-4 py-3 text-sm font-semibold text-amber-900">Seat held for you — the branch will approve shortly. Please pay {inr(m.balance)} at the branch.</p>}
                                {m.status === 'rejected' && m.rejected_reason && <p className="mt-4 rounded-xl bg-red-50 px-4 py-3 text-sm font-semibold text-red-800">Not approved: {m.rejected_reason}</p>}
                                {m.is_expiring_soon && <p className="mt-4 rounded-xl bg-red-50 px-4 py-3 text-sm font-bold text-red-800">Expiring soon — renew online to keep seat {m.seat?.seat_number}.</p>}
                                {m.status === 'grace' && <p className="mt-4 rounded-xl bg-orange-50 px-4 py-3 text-sm font-bold text-orange-900">Grace period — seat held till {fmtDate(m.grace_until)}. Renew now or it will be released.</p>}
                                {m.status === 'expired' && <p className="mt-4 rounded-xl bg-red-50 px-4 py-3 text-sm font-bold text-red-800">Expired — renew online if your seat is still free, or visit the branch for locker deposit settlement.</p>}
                                {m.pause_days > 0 && <p className="mt-3 text-[13px] font-semibold text-sky-800">Includes {m.pause_days} leave day(s) — end date already extended.</p>}
                                <div className="mt-5 grid grid-cols-2 gap-3 border-t border-dashed border-slate-200 pt-4 text-sm font-semibold text-slate-600 sm:grid-cols-4">
                                    <p>Plan<b className="block text-slate-900">{inr(m.plan_fee)}</b></p>
                                    <p>Admission<b className="block text-slate-900">{inr(m.admission_fee)}</b></p>
                                    <p>Locker deposit<b className="block text-slate-900">{inr(m.locker_deposit)}</b></p>
                                    <p>Balance<b className={m.balance ? 'block text-red-600' : 'block text-emerald-700'}>{m.balance ? inr(m.balance) : 'Paid ✓'}</b></p>
                                </div>
                                <div className="mt-5 flex flex-wrap items-center gap-2">
                                    {m.can_renew && <Link href={`/account/memberships/${m.id}/renew`} className="sf-btn sf-btn-primary !rounded-xl !px-5 !py-2.5"><RefreshCw size={15} /> Renew</Link>}
                                    {m.balance > 0 && <Link href="/account/payments" className="sf-btn sf-btn-outline !rounded-xl !px-5 !py-2.5"><Wallet size={15} /> Pay Dues {inr(m.balance)}</Link>}
                                    {['pending', 'active', 'paused'].includes(m.status) && (
                                        <button onClick={() => confirm('Cancel this membership? Locker deposit settlement happens at the branch.') &&
                                            router.post(`/account/memberships/${m.id}/cancel`)}
                                            className="inline-flex items-center gap-1.5 px-2 text-sm font-extrabold text-red-600 hover:underline">
                                            <XCircle size={15} /> Cancel membership
                                        </button>
                                    )}
                                </div>
                            </div>
                        </article>
                    ))}
                </div>
                {waiting.length > 0 && (
                    <div className="sf-card mt-6 p-6">
                        <h2 className="flex items-center gap-2 font-black text-slate-900"><BellPlus size={18} className="text-[#14532d]" /> Waiting list</h2>
                        <div className="mt-4 space-y-3">
                            {waiting.map((w: any) => (
                                <div key={w.id} className="flex flex-wrap items-center justify-between gap-3 rounded-2xl bg-[#f6f8f3] px-4 py-3">
                                    <p className="text-sm font-semibold text-slate-700">
                                        <b>{w.branch.name}</b> · {w.branch.city} — {w.slot.name} slot ({w.plan_duration})
                                        <span className={`sf-badge ml-2 ${statusBadge(w.status)}`}>{w.status}</span>
                                    </p>
                                    <div className="flex gap-3">
                                        {w.status === 'notified' && <Link href={`/branches/${w.branch.slug}/book`} className="text-sm font-extrabold text-[#14532d] underline">Book now</Link>}
                                        <button onClick={() => router.post(`/account/waiting-list/${w.id}/leave`)} className="text-sm font-extrabold text-red-600">Leave</button>
                                    </div>
                                </div>
                            ))}
                        </div>
                    </div>
                )}
            </section>
            <Modal open={showSuccess && !!s} onClose={() => setShowSuccess(false)} title="Admission request sent 🎉">
                {s && (
                    <div className="text-center">
                        <span className="mx-auto grid h-16 w-16 place-items-center rounded-full bg-emerald-100 text-emerald-700"><PartyPopper size={30} /></span>
                        <h3 className="mt-4 text-xl font-black text-slate-900">Seat {s.seat} is held for you!</h3>
                        <p className="mx-auto mt-2 max-w-sm text-sm font-medium leading-relaxed text-slate-600">
                            {s.slot} slot at <b>{s.branch}, {s.city}</b> · {s.start} → {s.end}.<br />
                            Membership <b>{s.code}</b> is pending branch approval. Total payable at branch: <b className="text-[#14532d]">{inr(s.total)}</b>
                        </p>
                        <button onClick={() => setShowSuccess(false)} className="sf-btn sf-btn-primary mt-6 w-full !rounded-xl">
                            <CheckCircle2 size={16} /> View My Membership
                        </button>
                    </div>
                )}
            </Modal>
            <Modal open={showRenewal && !!rs} onClose={() => setShowRenewal(false)} title="Renewal successful 🎉">
                {rs && (
                    <div className="text-center">
                        <span className="mx-auto grid h-16 w-16 place-items-center rounded-full bg-emerald-100 text-emerald-700"><PartyPopper size={30} /></span>
                        <h3 className="mt-4 text-xl font-black text-slate-900">Seat {rs.seat} renewed till {rs.new_end}!</h3>
                        <p className="mx-auto mt-2 max-w-sm text-sm font-medium leading-relaxed text-slate-600">
                            {rs.slot} slot at <b>{rs.branch}, {rs.city}</b> · Membership <b>{rs.code}</b>.<br />
                            {rs.paid > 0 ? <>Paid online: <b className="text-[#14532d]">{inr(rs.paid)}</b>. </> : <>Pay at the branch. </>}
                            {rs.balance > 0 ? <>Balance due: <b className="text-red-600">{inr(rs.balance)}</b></> : <>All dues cleared ✓</>}
                        </p>
                        <div className="mt-6 grid grid-cols-2 gap-2">
                            <Link href="/account/payments" className="sf-btn sf-btn-outline !rounded-xl">View Receipt</Link>
                            <button onClick={() => setShowRenewal(false)} className="sf-btn sf-btn-primary !rounded-xl"><CheckCircle2 size={16} /> Done</button>
                        </div>
                    </div>
                )}
            </Modal>
        </PublicLayout>
    );
}
