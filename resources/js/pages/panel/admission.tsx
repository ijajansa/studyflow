import LockerSelect from '@/components/locker-select';
import SeatPicker, { SeatLegend, fmtDate } from '@/components/seat-picker';
import PanelLayout from '@/layouts/panel-layout';
import { inr } from '@/lib';
import { Head, Link, router, useForm } from '@inertiajs/react';
import { Armchair, ArrowLeft, CheckCircle2, Clock3, Lock, UserPlus } from 'lucide-react';
import React, { useState } from 'react';

export default function Admission({ branches, branch, slots, prices, seats, lockers = [], selection, exams }: any) {
    const [seat, setSeat] = useState<any>(null);
    const form = useForm({
        name: '', email: '', phone: '', exam: 'UPSC', address: '',
        id_proof_type: 'Aadhaar', id_proof: null as File | null,
        branch_id: selection.branch_id, timing_slot_id: selection.slot_id, seat_id: null as number | null,
        plan_duration: selection.duration, start_date: selection.start_date,
        locker: true, locker_id: '' as string, amount_paid: '' as any, payment_mode: 'upi', notes: '',
    });
    const slot = slots.find((s: any) => s.id === selection.slot_id);
    const planFee = selection.plan_fee;
    const lockerDeposit = form.data.locker_id !== 'none' ? branch?.locker_deposit ?? 0 : 0;
    const total = planFee === null || !branch ? null : branch.admission_fee + planFee + lockerDeposit;
    const reload = (patch: any) => router.get('/panel/members/admission',
        { branch_id: selection.branch_id, slot_id: selection.slot_id, duration: selection.duration, start_date: selection.start_date, ...patch },
        { preserveScroll: true });
    const pickSeat = (s: any) => { setSeat(s); form.setData('seat_id', s.id); };
    const submit = (e: any) => { e.preventDefault(); form.post('/panel/members/admission', { forceFormData: true }); };
    if (!branch) return (
        <PanelLayout title="New Admission" sub="Create a branch first">
            <Head title="New Admission" />
            <div className="rounded-3xl border border-slate-200 bg-white p-10 text-center font-bold text-slate-600">
                No active branch yet. <Link href="/panel/branches" className="text-[#14532d] underline">Create a branch</Link> to start admissions.
            </div>
        </PanelLayout>
    );
    return (
        <PanelLayout title="New Walk-in Admission" sub="Student at the counter — allocate seat, collect payment, print ID card"
            actions={<Link href="/panel/members" className="sf-pbtn sf-pbtn-ghost"><ArrowLeft size={16} /> Members</Link>}>
            <Head title="New Admission" />
            <form onSubmit={submit} className="grid items-start gap-6 xl:grid-cols-3">
                <div className="space-y-6 xl:col-span-2">
                    <div className="rounded-3xl border border-slate-200 bg-white p-5 sm:p-6">
                        <h2 className="flex items-center gap-2 font-black text-slate-900"><UserPlus size={18} className="text-[#14532d]" /> Student details</h2>
                        <div className="mt-4 grid gap-3 sm:grid-cols-2">
                            <div><label className="sf-label">Full name *</label>
                                <input value={form.data.name} onChange={(e) => form.setData('name', e.target.value)} className="sf-input" placeholder="Student name" />
                                {form.errors.name && <span className="sf-error">{form.errors.name}</span>}</div>
                            <div><label className="sf-label">Mobile *</label>
                                <input value={form.data.phone} onChange={(e) => form.setData('phone', e.target.value)} className="sf-input" placeholder="98XXXXXXXX" />
                                {form.errors.phone && <span className="sf-error">{form.errors.phone}</span>}</div>
                            <div><label className="sf-label">Email * (login id)</label>
                                <input type="email" value={form.data.email} onChange={(e) => form.setData('email', e.target.value)} className="sf-input" placeholder="student@example.com" />
                                {form.errors.email && <span className="sf-error">{form.errors.email}</span>}</div>
                            <div><label className="sf-label">Preparing for</label>
                                <select value={form.data.exam} onChange={(e) => form.setData('exam', e.target.value)} className="sf-input">
                                    {exams.map((x: string) => <option key={x}>{x}</option>)}
                                </select></div>
                            <div><label className="sf-label">Address</label>
                                <input value={form.data.address} onChange={(e) => form.setData('address', e.target.value)} className="sf-input" placeholder="PG / hostel / home" /></div>
                            <div className="grid grid-cols-2 gap-3">
                                <div><label className="sf-label">ID proof</label>
                                    <select value={form.data.id_proof_type} onChange={(e) => form.setData('id_proof_type', e.target.value)} className="sf-input">
                                        {['Aadhaar', 'PAN', 'College ID', 'Driving Licence', 'Voter ID'].map((x) => <option key={x}>{x}</option>)}
                                    </select></div>
                                <div><label className="sf-label">Upload (optional)</label>
                                    <input type="file" accept=".jpg,.jpeg,.png,.pdf" className="sf-input !px-2 text-xs"
                                        onChange={(e) => form.setData('id_proof', e.target.files?.[0] ?? null)} /></div>
                            </div>
                        </div>
                        <p className="mt-3 text-[12px] font-medium text-slate-500">Existing student email reuses their account. New student gets a temporary password shown once after admission.</p>
                    </div>
                    <div className="rounded-3xl border border-slate-200 bg-white p-5 sm:p-6">
                        <h2 className="flex items-center gap-2 font-black text-slate-900"><Clock3 size={18} className="text-[#14532d]" /> Branch, slot & plan</h2>
                        <div className="mt-4 grid gap-3 sm:grid-cols-3">
                            <div><label className="sf-label">Branch</label>
                                <select value={selection.branch_id} onChange={(e) => reload({ branch_id: e.target.value })} className="sf-input font-bold">
                                    {branches.map((b: any) => <option key={b.id} value={b.id}>{b.name} · {b.city}</option>)}
                                </select></div>
                            <div><label className="sf-label">Timing slot</label>
                                <select value={selection.slot_id} onChange={(e) => reload({ slot_id: e.target.value })} className="sf-input font-bold">
                                    {slots.map((s: any) => <option key={s.id} value={s.id}>{s.name} · {s.time_label}</option>)}
                                </select></div>
                            <div><label className="sf-label">Start date</label>
                                <input type="date" value={selection.start_date} onChange={(e) => reload({ start_date: e.target.value })} className="sf-input" /></div>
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
                        <p className="mt-3 text-sm font-semibold text-slate-600">Valid <b>{fmtDate(selection.start_date)}</b> → <b>{fmtDate(selection.end_date)}</b> · {slot?.name} slot</p>
                    </div>
                    <div className="rounded-3xl border border-slate-200 bg-white p-5 sm:p-6">
                        <div className="flex flex-wrap items-center justify-between gap-3">
                            <h2 className="flex items-center gap-2 font-black text-slate-900"><Armchair size={18} className="text-[#14532d]" /> Select seat</h2>
                            <SeatLegend />
                        </div>
                        <p className="mt-2 text-[13px] font-medium text-slate-500">Grey = occupied for <b>{slot?.name}</b> in this date range. Same seat may be free in another slot.</p>
                        <div className="mt-4"><SeatPicker seats={seats} selectedId={seat?.id} onSelect={pickSeat} /></div>
                        {form.errors.seat_id && <span className="sf-error mt-3">{form.errors.seat_id}</span>}
                    </div>
                </div>
                <div className="sticky top-24 rounded-3xl border border-slate-200 bg-white p-5 sm:p-6">
                    <h2 className="font-black text-slate-900">Fee breakup & payment</h2>
                    <div className="mt-4"><LockerSelect lockers={lockers} value={form.data.locker_id} deposit={branch.locker_deposit}
                        error={(form.errors as any).locker_id}
                        onChange={(v: string) => form.setData({ ...form.data, locker_id: v, locker: v !== 'none' })} /></div>
                    <div className="mt-4 space-y-1.5 text-sm font-semibold text-slate-600">
                        <p className="flex justify-between"><span>Seat</span><b className="text-slate-900">{seat ? `${seat.seat_number} · ${seat.section}` : 'Select seat'}</b></p>
                        <p className="flex justify-between"><span>{slot?.name} · {selection.duration}</span><b className="text-slate-900">{planFee === null ? '—' : inr(planFee)}</b></p>
                        <p className="flex justify-between"><span>Admission fee</span><b className="text-slate-900">{inr(branch.admission_fee)}</b></p>
                        <p className="flex justify-between"><span>Locker deposit</span><b className="text-slate-900">{inr(lockerDeposit)}</b></p>
                        <p className="flex justify-between border-t border-slate-100 pt-2 text-base"><span className="font-black text-slate-900">Total</span><b className="text-[#14532d]">{total === null ? '—' : inr(total)}</b></p>
                    </div>
                    <div className="mt-4 grid grid-cols-2 gap-3">
                        <div><label className="sf-label">Amount paid now</label>
                            <input type="number" min={0} value={form.data.amount_paid} placeholder={total ? String(total) : '0'}
                                onChange={(e) => form.setData('amount_paid', e.target.value)} className="sf-input" /></div>
                        <div><label className="sf-label">Payment mode</label>
                            <select value={form.data.payment_mode} onChange={(e) => form.setData('payment_mode', e.target.value)} className="sf-input">
                                <option value="cash">Cash</option><option value="upi">UPI</option>
                                <option value="card">Card</option><option value="bank">Bank</option>
                            </select></div>
                    </div>
                    <div className="mt-3"><label className="sf-label">Notes</label>
                        <input value={form.data.notes} onChange={(e) => form.setData('notes', e.target.value)} className="sf-input" placeholder="Optional" /></div>
                    <button disabled={form.processing || !seat || planFee === null} className="sf-pbtn sf-pbtn-primary mt-5 w-full !py-3.5">
                        <CheckCircle2 size={17} /> Complete Admission
                    </button>
                    <p className="mt-3 text-center text-[12px] font-medium text-slate-500">Membership activates immediately. Full payment ledger & renewal arrive in phase 3.</p>
                </div>
            </form>
        </PanelLayout>
    );
}
