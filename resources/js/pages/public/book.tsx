import LockerSelect from '@/components/locker-select';
import SeatPicker, { SeatLegend, fmtDate } from '@/components/seat-picker';
import { Flash } from '@/components/ui';
import PublicLayout from '@/layouts/public-layout';
import { inr } from '@/lib';
import { Head, Link, router, useForm, usePage } from '@inertiajs/react';
import { Armchair, BellPlus, CalendarClock, CheckCircle2, Clock3, Lock, MapPin, Phone } from 'lucide-react';
import React, { useState } from 'react';

export default function Book({ branch, slots, prices, seats, lockers = [], selection, student, exams }: any) {
    const { auth } = usePage<any>().props;
    const [seat, setSeat] = useState<any>(null);
    const form = useForm({
        timing_slot_id: selection.slot_id, seat_id: null as number | null,
        plan_duration: selection.duration, start_date: selection.start_date,
        phone: student?.phone ?? '', exam: student?.exam ?? 'UPSC', address: '',
        id_proof_type: 'Aadhaar', id_proof: null as File | null, locker: true, locker_id: '' as string,
    });
    const slot = slots.find((s: any) => s.id === selection.slot_id);
    const planFee = selection.plan_fee;
    const lockerDeposit = form.data.locker_id !== 'none' ? branch.locker_deposit : 0;
    const total = planFee === null ? null : branch.admission_fee + planFee + lockerDeposit;
    const reload = (patch: any) => router.get(`/branches/${branch.slug}/book`,
        { slot_id: selection.slot_id, duration: selection.duration, start_date: selection.start_date, ...patch },
        { preserveScroll: true });
    const pickSeat = (s: any) => { setSeat(s); form.setData('seat_id', s.id); };
    const loginRedirect = () => router.visit(`/login?redirect=${encodeURIComponent(`/branches/${branch.slug}/book`)}`);
    const submit = (e: any) => {
        e.preventDefault();
        if (!auth?.user) { loginRedirect(); return; }
        form.post(`/branches/${branch.slug}/book`, { forceFormData: true });
    };
    const joinWaiting = () => {
        if (!auth?.user) { loginRedirect(); return; }
        router.post(`/branches/${branch.slug}/waiting-list`, {
            timing_slot_id: selection.slot_id, plan_duration: selection.duration,
            start_date: selection.start_date, phone: form.data.phone,
        });
    };
    return (
        <PublicLayout>
            <Head title={`Book a seat — ${branch.name}`} />
            <section className="sf-wrap py-10 sm:py-14">
                <p className="sf-eyebrow bg-[#e2efe0] text-[#14532d]"><Armchair size={13} /> Online admission</p>
                <h1 className="mt-3 font-serif text-3xl font-black text-[#052e16] sm:text-4xl">Book your seat at {branch.name}</h1>
                <p className="mt-2 flex flex-wrap items-center gap-2 text-sm font-semibold text-slate-600">
                    <MapPin size={15} className="text-[#14532d]" /> {branch.area} · {branch.city}
                    {branch.phone && <span className="inline-flex items-center gap-1"><Phone size={14} /> {branch.phone}</span>}
                    <span className="rounded-full bg-[#fef3c7] px-3 py-1 text-[12px] font-extrabold text-amber-800">
                        {selection.seats_available} seats free · {slot?.name} slot
                    </span>
                </p>
                <div className="mt-6"><Flash /></div>
                <div className="grid items-start gap-6 xl:grid-cols-3">
                    <div className="space-y-6 xl:col-span-2">
                        <div className="sf-card p-5 sm:p-6">
                            <h2 className="flex items-center gap-2 font-black text-slate-900"><Clock3 size={18} className="text-[#14532d]" /> 1 · Timing slot, plan & start date</h2>
                            <div className="mt-4 grid gap-2 sm:grid-cols-2 lg:grid-cols-3">
                                {slots.map((s: any) => (
                                    <button key={s.id} type="button" onClick={() => reload({ slot_id: s.id })}
                                        className={`rounded-2xl border p-3.5 text-left transition ${s.id === selection.slot_id ? 'border-[#14532d] bg-[#14532d] text-white shadow-lg' : 'border-slate-200 bg-white hover:border-[#14532d]'}`}>
                                        <span className="block font-black">{s.name}</span>
                                        <span className={`block text-[12px] font-semibold ${s.id === selection.slot_id ? 'text-[#fef3c7]' : 'text-slate-500'}`}>{s.time_label}</span>
                                        <span className={`mt-1 block text-[12px] font-extrabold ${s.seats_available ? (s.id === selection.slot_id ? 'text-emerald-200' : 'text-emerald-700') : 'text-red-500'}`}>
                                            {s.seats_available ? `${s.seats_available} seats free` : 'Full — waiting list open'}
                                        </span>
                                    </button>
                                ))}
                            </div>
                            <div className="mt-4 grid gap-3 sm:grid-cols-3">
                                {(['day', 'week', 'month'] as const).map((d) => {
                                    const price = prices?.[selection.slot_id]?.[d];
                                    return (
                                        <button key={d} type="button" disabled={price === undefined || price === null}
                                            onClick={() => reload({ duration: d })}
                                            className={`rounded-2xl border p-3.5 text-left transition disabled:cursor-not-allowed disabled:opacity-40 ${selection.duration === d ? 'border-[#14532d] bg-[#f2f7f0] ring-2 ring-[#14532d]/30' : 'border-slate-200 hover:border-[#14532d]'}`}>
                                            <span className="block text-[11px] font-extrabold uppercase tracking-wide text-slate-500">{d === 'day' ? 'Day pass' : d === 'week' ? 'Weekly' : 'Monthly'}</span>
                                            <span className="block text-xl font-black text-[#14532d]">{price ? inr(price) : 'Not offered'}</span>
                                        </button>
                                    );
                                })}
                            </div>
                            <div className="mt-4 flex flex-wrap items-end gap-3">
                                <div>
                                    <label className="sf-label">Start date</label>
                                    <input type="date" value={selection.start_date} min={new Date().toISOString().slice(0, 10)}
                                        onChange={(e) => reload({ start_date: e.target.value })} className="sf-input !w-auto" />
                                </div>
                                <p className="pb-2.5 text-sm font-semibold text-slate-600">
                                    Valid <b>{fmtDate(selection.start_date)}</b> → <b>{fmtDate(selection.end_date)}</b>
                                </p>
                            </div>
                        </div>
                        <div className="sf-card p-5 sm:p-6">
                            <div className="flex flex-wrap items-center justify-between gap-3">
                                <h2 className="flex items-center gap-2 font-black text-slate-900"><Armchair size={18} className="text-[#14532d]" /> 2 · Choose your seat</h2>
                                <SeatLegend />
                            </div>
                            <p className="mt-2 text-[13px] font-medium text-slate-500">
                                Grey seats are taken for the <b>{slot?.name}</b> slot in this date range — the same seat may be free in another slot.
                            </p>
                            <div className="mt-4"><SeatPicker seats={seats} selectedId={seat?.id} onSelect={pickSeat} /></div>
                            {selection.seats_available === 0 && (
                                <div className="mt-6 rounded-2xl border border-amber-200 bg-amber-50 p-4">
                                    <p className="font-black text-amber-900">This slot is full for those dates.</p>
                                    <p className="mt-1 text-sm font-medium text-amber-800">Join the waiting list and we will notify you the moment a seat opens.</p>
                                    <button type="button" onClick={joinWaiting} className="sf-btn sf-btn-primary mt-3 !rounded-xl">
                                        <BellPlus size={16} /> Join Waiting List
                                    </button>
                                </div>
                            )}
                        </div>
                    </div>
                    <form onSubmit={submit} className="sf-card sticky top-24 p-5 sm:p-6">
                        <h2 className="flex items-center gap-2 font-black text-slate-900"><CalendarClock size={18} className="text-[#14532d]" /> 3 · Your details & checkout</h2>
                        <div className="mt-4 space-y-3">
                            <div><label className="sf-label">Mobile number *</label>
                                <input value={form.data.phone} onChange={(e) => form.setData('phone', e.target.value)} className="sf-input" placeholder="98XXXXXXXX" />
                                {form.errors.phone && <span className="sf-error">{form.errors.phone}</span>}</div>
                            <div><label className="sf-label">Preparing for</label>
                                <select value={form.data.exam} onChange={(e) => form.setData('exam', e.target.value)} className="sf-input">
                                    {exams.map((x: string) => <option key={x}>{x}</option>)}
                                </select></div>
                            <div><label className="sf-label">Address</label>
                                <input value={form.data.address} onChange={(e) => form.setData('address', e.target.value)} className="sf-input" placeholder="PG / hostel / home address" /></div>
                            <div className="grid grid-cols-2 gap-3">
                                <div><label className="sf-label">ID proof</label>
                                    <select value={form.data.id_proof_type} onChange={(e) => form.setData('id_proof_type', e.target.value)} className="sf-input">
                                        {['Aadhaar', 'PAN', 'College ID', 'Driving Licence', 'Voter ID'].map((x) => <option key={x}>{x}</option>)}
                                    </select></div>
                                <div><label className="sf-label">Upload (optional)</label>
                                    <input type="file" accept=".jpg,.jpeg,.png,.pdf" className="sf-input !px-2 text-xs"
                                        onChange={(e) => form.setData('id_proof', e.target.files?.[0] ?? null)} /></div>
                            </div>
                            {form.errors.id_proof && <span className="sf-error">{form.errors.id_proof}</span>}
                            <LockerSelect lockers={lockers} value={form.data.locker_id} deposit={branch.locker_deposit}
                                error={(form.errors as any).locker_id}
                                onChange={(v: string) => form.setData({ ...form.data, locker_id: v, locker: v !== 'none' })} />
                        </div>
                        <div className="mt-5 space-y-1.5 border-t border-dashed border-slate-200 pt-4 text-sm font-semibold text-slate-600">
                            <p className="flex justify-between"><span>Seat</span><b className="text-slate-900">{seat ? `${seat.seat_number} · ${seat.section}` : 'Select a seat'}</b></p>
                            <p className="flex justify-between"><span>{slot?.name} · {selection.duration}</span><b className="text-slate-900">{planFee === null ? '—' : inr(planFee)}</b></p>
                            <p className="flex justify-between"><span>Admission fee (one-time)</span><b className="text-slate-900">{inr(branch.admission_fee)}</b></p>
                            <p className="flex justify-between"><span>Locker deposit (refundable)</span><b className="text-slate-900">{inr(lockerDeposit)}</b></p>
                            <p className="flex justify-between border-t border-slate-100 pt-2 text-base"><span className="font-black text-slate-900">Total payable at branch</span><b className="text-[#14532d]">{total === null ? '—' : inr(total)}</b></p>
                        </div>
                        {form.errors.seat_id && <span className="sf-error mt-2">{form.errors.seat_id}</span>}
                        <button disabled={form.processing || !seat || planFee === null} className="sf-btn sf-btn-primary mt-5 w-full !rounded-xl !py-3.5">
                            <CheckCircle2 size={17} /> {auth?.user ? 'Request Admission' : 'Login & Request Admission'}
                        </button>
                        <p className="mt-3 text-center text-[12px] font-medium leading-relaxed text-slate-500">
                            Your seat is held while the branch approves. Pay at the branch by cash / UPI — online payment arrives in phase 3.
                        </p>
                        {!auth?.user && <p className="mt-2 text-center text-[13px] font-semibold text-slate-500">
                            New student? <Link href={`/register?redirect=${encodeURIComponent(`/branches/${branch.slug}/book`)}`} className="font-extrabold text-[#14532d] underline">Create account</Link>
                        </p>}
                    </form>
                </div>
            </section>
        </PublicLayout>
    );
}
