import LockerSelect from '@/components/locker-select';
import SeatPicker, { SeatLegend, fmtDate, statusBadge } from '@/components/seat-picker';
import { Modal } from '@/components/ui';
import PanelLayout from '@/layouts/panel-layout';
import { inr } from '@/lib';
import { Head, Link, router, useForm } from '@inertiajs/react';
import { Armchair, ArrowLeft, ArrowRightLeft, BadgeCheck, CalendarClock, CheckCircle2, Clock3, IdCard, Lock, PauseCircle, PlayCircle, ReceiptText, RefreshCw, Undo2, Wallet, XCircle } from 'lucide-react';
import React, { useState } from 'react';

export default function MemberDetail({ member: m, branches, slots, seats, lockers = [], seat_branch_id, ledger = [], renewals = [], settlements = [], prices = {}, renew_quote }: any) {
    const [modal, setModal] = useState<string | null>(null);
    const [newSeat, setNewSeat] = useState<any>(null);
    const rejectForm = useForm({ reason: '' });
    const pauseForm = useForm({ from_date: new Date().toISOString().slice(0, 10), days: 5, reason: '' });
    const payForm = useForm({ amount: m.balance || '', payment_mode: 'upi' });
    const renewForm = useForm({ plan_duration: m.plan_duration, timing_slot_id: m.slot?.id, amount_paid: '', payment_mode: 'upi', locker_id: '', locker: false });
    const chargeForm = useForm({ category: 'damage', amount: '', notes: '' });
    const refundForm = useForm({ amount: '', payment_mode: 'upi', notes: '' });
    const settleForm = useForm({ locker_returned: true, damage_deduction: 0, condition_note: '', payment_mode: 'upi' });
    const moveForm = useForm({ branch_id: seat_branch_id ?? m.branch?.id, seat_id: seat_branch_id === m.branch?.id ? m.seat?.id : null, timing_slot_id: m.slot?.id, locker_id: '' as string, locker: false });
    const post = (path: string, data: any = {}) => router.post(`/panel/members/${m.id}/${path}`, data, {
        preserveScroll: true, onSuccess: () => setModal(null),
    });
    const holding = ['pending', 'active', 'paused', 'grace'].includes(m.status);
    const canRenew = ['active', 'paused', 'grace', 'expired'].includes(m.status);
    const canSettle = ['held', 'settlement_pending'].includes(m.deposit_status) && ['cancelled', 'expired', 'grace'].includes(m.status);
    return (
        <PanelLayout title={`${m.student?.name} · ${m.code}`} sub={`${m.branch?.name}, ${m.branch?.city} · seat ${m.seat?.seat_number} · ${m.slot?.name} slot`}
            actions={<>
                <Link href={`/panel/members/${m.id}/id-card`} className="sf-pbtn sf-pbtn-ghost"><IdCard size={16} /> Print ID Card</Link>
                <Link href="/panel/members" className="sf-pbtn sf-pbtn-ghost"><ArrowLeft size={16} /> Members</Link>
            </>}>
            <Head title={`Member ${m.code}`} />
            <div className="grid items-start gap-6 xl:grid-cols-3">
                <div className="space-y-6 xl:col-span-2">
                    <div className="overflow-hidden rounded-3xl border border-slate-200 bg-white">
                        <div className="sf-gradient flex flex-wrap items-center justify-between gap-3 px-6 py-5 text-white">
                            <div className="flex items-center gap-4">
                                <span className="grid h-16 w-16 place-items-center rounded-3xl bg-[#fef3c7] text-center text-[#14532d]">
                                    <span><Armchair size={20} className="mx-auto" /><b className="block leading-none">{m.seat?.seat_number ?? '—'}</b></span>
                                </span>
                                <div>
                                    <h2 className="text-xl font-black">{m.student?.name}</h2>
                                    <p className="text-sm font-semibold text-emerald-100/90">{m.student?.exam || 'Student'} · {m.student?.phone} · {m.student?.email}</p>
                                </div>
                            </div>
                            <span className={`sf-badge ${statusBadge(m.status)}`}>{m.status}</span>
                        </div>
                        <div className="grid gap-4 p-6 sm:grid-cols-2 lg:grid-cols-4">
                            <div><p className="text-[11px] font-extrabold uppercase tracking-wide text-slate-500">Timing slot</p>
                                <p className="mt-1 font-black text-slate-900"><Clock3 size={14} className="mr-1 inline text-[#14532d]" />{m.slot?.name}</p>
                                <p className="text-[13px] font-semibold text-slate-500">{m.slot?.time_label}</p></div>
                            <div><p className="text-[11px] font-extrabold uppercase tracking-wide text-slate-500">Validity ({m.plan_duration})</p>
                                <p className="mt-1 font-black text-slate-900">{fmtDate(m.start_date)} → {fmtDate(m.end_date)}</p>
                                {m.days_left !== null && <p className={`text-[13px] font-extrabold ${m.is_expiring_soon ? 'text-red-600' : 'text-emerald-700'}`}>{m.days_left} days left</p>}</div>
                            <div><p className="text-[11px] font-extrabold uppercase tracking-wide text-slate-500">Seat & locker</p>
                                <p className="mt-1 font-black text-slate-900">{m.seat?.seat_number} · {m.seat?.section}</p>
                                <p className="text-[13px] font-semibold text-slate-500"><Lock size={12} className="mr-1 inline" />{m.locker_number ? `Locker ${m.locker_number}` : 'No locker'} · {m.seat?.seat_type}</p></div>
                            <div><p className="text-[11px] font-extrabold uppercase tracking-wide text-slate-500">Source</p>
                                <p className="mt-1 font-black text-slate-900">{m.source === 'online' ? 'Online admission' : 'Walk-in admission'}</p>
                                <p className="text-[13px] font-semibold text-slate-500">Joined {fmtDate(m.created_at?.slice(0, 10))}</p></div>
                        </div>
                        {(m.student?.address || m.student?.id_proof_type || m.notes || m.rejected_reason) && (
                            <div className="border-t border-slate-100 px-6 py-4 text-sm font-medium text-slate-600">
                                {m.student?.address && <p>Address: <b className="text-slate-800">{m.student.address}</b></p>}
                                {m.student?.id_proof_type && <p>ID proof: <b className="text-slate-800">{m.student.id_proof_type}</b>
                                    {m.student.id_proof_url && <> · <a href={m.student.id_proof_url} target="_blank" rel="noreferrer" className="font-extrabold text-[#14532d] underline">View upload</a></>}</p>}
                                {m.notes && <p>Notes: {m.notes}</p>}
                                {m.rejected_reason && <p className="font-bold text-red-700">Rejected: {m.rejected_reason}</p>}
                            </div>
                        )}
                        {m.pauses?.length > 0 && (
                            <div className="border-t border-slate-100 px-6 py-4">
                                <h3 className="font-black text-slate-900">Leave / pause history</h3>
                                {m.pauses.map((p: any) => (
                                    <p key={p.id} className="mt-1.5 text-sm font-semibold text-slate-600">
                                        {fmtDate(p.from_date)} → {fmtDate(p.to_date)} · {p.days} day(s){p.reason ? ` · ${p.reason}` : ''}
                                    </p>
                                ))}
                            </div>
                        )}
                    </div>
                    {holding && (
                        <div className="rounded-3xl border border-slate-200 bg-white p-5 sm:p-6">
                            <div className="flex flex-wrap items-center justify-between gap-3">
                                <h2 className="flex items-center gap-2 font-black text-slate-900"><ArrowRightLeft size={18} className="text-[#14532d]" /> Seat / slot / branch change</h2>
                                <SeatLegend />
                            </div>
                            <div className="mt-4 grid gap-3 sm:grid-cols-2">
                                <div><label className="sf-label">Branch (transfer)</label>
                                    <select value={moveForm.data.branch_id} className="sf-input font-bold"
                                        onChange={(e) => router.get(`/panel/members/${m.id}`, { branch_id: e.target.value }, { preserveScroll: true })}>
                                        {branches.map((b: any) => <option key={b.id} value={b.id}>{b.name} · {b.city}</option>)}
                                    </select></div>
                                <div><label className="sf-label">Timing slot</label>
                                    <select value={moveForm.data.timing_slot_id} className="sf-input font-bold"
                                        onChange={(e) => moveForm.setData('timing_slot_id', Number(e.target.value))}>
                                        {slots.map((s: any) => <option key={s.id} value={s.id}>{s.name} · {s.time_label}</option>)}
                                    </select></div>
                            </div>
                            <p className="mt-3 text-[13px] font-medium text-slate-500">Seat map shows the selected branch for the <b>{m.slot?.name}</b> slot & dates. Changing slot re-checks overlap on save.</p>
                            <div className="mt-3"><SeatPicker seats={seats} selectedId={newSeat?.id ?? m.seat?.id}
                                onSelect={(s) => { setNewSeat(s); moveForm.setData('seat_id', s.id); }} /></div>
                            <div className="mt-4 max-w-xl">
                                <p className="mb-2 text-[13px] font-semibold text-slate-600">
                                    Current dedicated locker: <b className="text-slate-900">{m.locker_number ? `Locker ${m.locker_number} (all slots)` : 'None'}</b> — seat change keeps it. Choose below only to change/remove, or when transferring branch.
                                </p>
                                <LockerSelect lockers={lockers} value={moveForm.data.locker_id} deposit={0}
                                    error={(moveForm.errors as any).locker_id}
                                    onChange={(v: string) => moveForm.setData({ ...moveForm.data, locker_id: v, locker: v !== 'none' && v !== '' })} />
                            </div>
                            {moveForm.errors.seat_id && <span className="sf-error mt-2">{moveForm.errors.seat_id}</span>}
                            <button disabled={moveForm.processing}
                                onClick={() => moveForm.post(`/panel/members/${m.id}/reallocate`, { preserveScroll: true })}
                                className="sf-pbtn sf-pbtn-primary mt-5"><ArrowRightLeft size={16} /> Apply Change</button>
                        </div>
                    )}
                    <div className="overflow-hidden rounded-3xl border border-slate-200 bg-white">
                        <h2 className="flex items-center gap-2 border-b border-slate-100 px-6 py-4 font-black text-slate-900">
                            <ReceiptText size={18} className="text-[#14532d]" /> Fee ledger</h2>
                        {ledger.length === 0 ? <p className="px-6 py-8 text-center text-sm font-semibold text-slate-500">No ledger entries yet.</p> : (
                            <div className="sf-table-wrap"><table className="sf-table">
                                <thead className="bg-[#f6f8f3]"><tr>
                                    <th className="sf-th">Date</th><th className="sf-th">Particulars</th>
                                    <th className="sf-th text-right">Amount</th><th className="sf-th text-right">Balance</th><th className="sf-th">Receipt</th>
                                </tr></thead>
                                <tbody>{ledger.map((e: any) => (
                                    <tr key={e.id}>
                                        <td className="sf-td whitespace-nowrap font-semibold">{fmtDate(e.entry_date)}</td>
                                        <td className="sf-td"><b className="capitalize text-slate-900">{e.category.replace(/_/g, ' ')}</b>
                                            <span className={`sf-badge ml-2 ${e.entry_type === 'charge' ? 'bg-amber-100 text-amber-800' : e.entry_type === 'refund' ? 'bg-violet-100 text-violet-800' : 'bg-emerald-100 text-emerald-800'}`}>{e.entry_type}</span>
                                            {e.notes && <p className="mt-0.5 text-[13px] text-slate-500">{e.notes}</p>}</td>
                                        <td className={`sf-td text-right font-black ${e.entry_type === 'payment' ? 'text-emerald-700' : 'text-slate-900'}`}>{e.entry_type === 'payment' ? '−' : '+'}{inr(e.amount)}</td>
                                        <td className="sf-td text-right font-bold">{e.balance_after > 0 ? inr(e.balance_after) : 'Nil'}</td>
                                        <td className="sf-td">{e.receipt_code ? <Link href={`/panel/receipts/${e.id}`} className="font-extrabold text-[#14532d] underline">{e.receipt_code}</Link> : '—'}</td>
                                    </tr>
                                ))}</tbody>
                            </table></div>
                        )}
                        {renewals.length > 0 && (
                            <div className="border-t border-slate-100 px-6 py-4">
                                <h3 className="font-black text-slate-900">Renewal history</h3>
                                {renewals.map((r: any) => (
                                    <p key={r.id} className="mt-1.5 flex flex-wrap justify-between gap-2 text-sm font-semibold text-slate-600">
                                        <span>{fmtDate(r.new_start)} → {fmtDate(r.new_end)} · {r.new_slot} {r.new_duration} ({r.source})</span>
                                        <b className="text-[#14532d]">{inr(r.plan_fee + r.late_fee)}</b>
                                    </p>
                                ))}
                            </div>
                        )}
                        {settlements.length > 0 && (
                            <div className="border-t border-slate-100 px-6 py-4">
                                <h3 className="font-black text-slate-900">Deposit settlement</h3>
                                {settlements.map((x: any) => (
                                    <p key={x.id} className="mt-1.5 text-sm font-semibold text-slate-600">
                                        Deposit {inr(x.deposit_amount)} · damage {inr(x.damage_deduction)} · dues adjusted {inr(x.dues_adjusted)} ·
                                        <b className="text-emerald-700"> refund {inr(x.refund_amount)}</b>
                                        {x.payable_amount > 0 && <b className="text-red-600"> · payable {inr(x.payable_amount)}</b>}
                                        {x.condition_note ? ` · ${x.condition_note}` : ''}
                                    </p>
                                ))}
                            </div>
                        )}
                    </div>
                </div>
                <div className="space-y-6">
                    <div className="rounded-3xl border border-slate-200 bg-white p-6">
                        <h2 className="flex items-center gap-2 font-black text-slate-900"><Wallet size={18} className="text-[#14532d]" /> Fees</h2>
                        <div className="mt-4 space-y-1.5 text-sm font-semibold text-slate-600">
                            <p className="flex justify-between"><span>Plan ({m.plan_duration})</span><b className="text-slate-900">{inr(m.plan_fee)}</b></p>
                            <p className="flex justify-between"><span>Admission fee</span><b className="text-slate-900">{inr(m.admission_fee)}</b></p>
                            <p className="flex justify-between"><span>Locker deposit</span><b className="text-slate-900">{inr(m.locker_deposit)}</b></p>
                            <p className="flex justify-between border-t border-slate-100 pt-2"><span>Total</span><b className="text-slate-900">{inr(m.total_amount)}</b></p>
                            <p className="flex justify-between"><span>Paid {m.payment_mode ? `(${m.payment_mode})` : ''}</span><b className="text-emerald-700">{inr(m.amount_paid)}</b></p>
                            <p className="flex justify-between text-base"><span className="font-black text-slate-900">Balance</span>
                                <b className={m.balance ? 'text-red-600' : 'text-emerald-700'}>{m.balance ? inr(m.balance) : 'Paid ✓'}</b></p>
                        </div>
                        {m.balance > 0 && (
                            <form onSubmit={(e) => { e.preventDefault(); payForm.post(`/panel/members/${m.id}/payment`, { preserveScroll: true }); }}
                                className="mt-4 grid grid-cols-2 gap-2">
                                <input type="number" min={1} value={payForm.data.amount} onChange={(e) => payForm.setData('amount', e.target.value)} className="sf-input" placeholder="Amount" />
                                <select value={payForm.data.payment_mode} onChange={(e) => payForm.setData('payment_mode', e.target.value)} className="sf-input">
                                    <option value="cash">Cash</option><option value="upi">UPI</option><option value="card">Card</option><option value="bank">Bank</option>
                                </select>
                                <button disabled={payForm.processing} className="sf-pbtn sf-pbtn-primary col-span-2">Record Payment</button>
                            </form>
                        )}
                        <div className="mt-4 grid grid-cols-2 gap-2">
                            <button onClick={() => setModal('charge')} className="sf-pbtn sf-pbtn-ghost">+ Add Charge</button>
                            <button onClick={() => setModal('refund')} className="sf-pbtn sf-pbtn-ghost"><Undo2 size={15} /> Refund</button>
                        </div>
                        <p className="mt-3 text-[13px] font-semibold text-slate-500">
                            Deposit: <b className="capitalize text-slate-800">{(m.deposit_status || 'none').replace(/_/g, ' ')}</b>
                            {m.deposit_refunded > 0 && <> · refunded {inr(m.deposit_refunded)}</>}
                            {m.branch_rules && <> · grace {m.branch_rules.grace_days}d · late fee {inr(m.branch_rules.late_fee_amount)} after {m.branch_rules.late_fee_after_days}d</>}
                        </p>
                    </div>
                    <div className="rounded-3xl border border-slate-200 bg-white p-6">
                        <h2 className="font-black text-slate-900">Actions</h2>
                        <div className="mt-4 space-y-2.5">
                            {m.status === 'pending' && <>
                                <button onClick={() => post('approve')} className="sf-pbtn sf-pbtn-primary w-full"><BadgeCheck size={16} /> Approve Admission</button>
                                <button onClick={() => setModal('reject')} className="sf-pbtn sf-pbtn-danger w-full"><XCircle size={16} /> Reject</button>
                            </>}
                            {['active', 'paused'].includes(m.status) &&
                                <button onClick={() => setModal('pause')} className="sf-pbtn sf-pbtn-ghost w-full"><PauseCircle size={16} /> Add Leave / Pause Days</button>}
                            {m.status === 'paused' &&
                                <button onClick={() => post('resume')} className="sf-pbtn sf-pbtn-primary w-full"><PlayCircle size={16} /> Resume Membership</button>}
                            {canRenew &&
                                <button onClick={() => setModal('renew')} className="sf-pbtn sf-pbtn-primary w-full"><RefreshCw size={16} /> Renew Membership</button>}
                            {canSettle &&
                                <button onClick={() => setModal('settle')} className="sf-pbtn sf-pbtn-ghost w-full"><Lock size={16} /> Settle Locker Deposit</button>}
                            {holding &&
                                <button onClick={() => confirm('Cancel this membership and free the seat?') && post('cancel')}
                                    className="sf-pbtn sf-pbtn-danger w-full"><XCircle size={16} /> Cancel Membership</button>}
                            <Link href={`/panel/seat-map?branch_id=${m.branch?.id}&slot_id=${m.slot?.id}`} className="sf-pbtn sf-pbtn-ghost w-full">
                                <Armchair size={16} /> View Seat Map Occupancy
                            </Link>
                        </div>
                        <p className="mt-4 flex items-start gap-2 text-[12px] font-medium leading-relaxed text-slate-500">
                            <CalendarClock size={14} className="mt-0.5 shrink-0" />
                            Leave days extend the end date automatically. Cancelling frees the seat and alerts the waiting list.
                        </p>
                    </div>
                </div>
            </div>
            <Modal open={modal === 'reject'} onClose={() => setModal(null)} title="Reject admission request">
                <form onSubmit={(e) => { e.preventDefault(); rejectForm.post(`/panel/members/${m.id}/reject`, { preserveScroll: true, onSuccess: () => setModal(null) }); }}>
                    <label className="sf-label">Reason (student will see this)</label>
                    <textarea value={rejectForm.data.reason} onChange={(e) => rejectForm.setData('reason', e.target.value)} className="sf-input" rows={3} placeholder="e.g. ID proof not clear, please visit branch" />
                    {rejectForm.errors.reason && <span className="sf-error">{rejectForm.errors.reason}</span>}
                    <button disabled={rejectForm.processing} className="sf-pbtn sf-pbtn-danger mt-4 w-full">Reject & Release Seat</button>
                </form>
            </Modal>
            <Modal open={modal === 'pause'} onClose={() => setModal(null)} title="Leave / pause days">
                <form onSubmit={(e) => { e.preventDefault(); pauseForm.post(`/panel/members/${m.id}/pause`, { preserveScroll: true, onSuccess: () => setModal(null) }); }}>
                    <div className="grid grid-cols-2 gap-3">
                        <div><label className="sf-label">Leave from</label>
                            <input type="date" value={pauseForm.data.from_date} onChange={(e) => pauseForm.setData('from_date', e.target.value)} className="sf-input" /></div>
                        <div><label className="sf-label">Days</label>
                            <input type="number" min={1} max={90} value={pauseForm.data.days} onChange={(e) => pauseForm.setData('days', Number(e.target.value))} className="sf-input" /></div>
                    </div>
                    <div className="mt-3"><label className="sf-label">Reason</label>
                        <input value={pauseForm.data.reason} onChange={(e) => pauseForm.setData('reason', e.target.value)} className="sf-input" placeholder="Home visit / exam break" /></div>
                    {pauseForm.errors.days && <span className="sf-error">{pauseForm.errors.days}</span>}
                    <p className="mt-3 text-[13px] font-medium text-slate-500">End date extends by the leave days; seat stays reserved.</p>
                    <button disabled={pauseForm.processing} className="sf-pbtn sf-pbtn-primary mt-4 w-full"><CheckCircle2 size={16} /> Add Leave Days</button>
                </form>
            </Modal>

            <Modal open={modal === 'renew'} onClose={() => setModal(null)} title="Renew membership">
                <form onSubmit={(e) => { e.preventDefault(); renewForm.post(`/panel/members/${m.id}/renew`, { preserveScroll: true, onSuccess: () => setModal(null) }); }}>
                    <div className="grid grid-cols-2 gap-3">
                        <div><label className="sf-label">Timing slot</label>
                            <select value={renewForm.data.timing_slot_id} onChange={(e) => renewForm.setData('timing_slot_id', Number(e.target.value))} className="sf-input font-bold">
                                {slots.map((s: any) => <option key={s.id} value={s.id}>{s.name}</option>)}
                            </select></div>
                        <div><label className="sf-label">Duration</label>
                            <select value={renewForm.data.plan_duration} onChange={(e) => renewForm.setData('plan_duration', e.target.value)} className="sf-input font-bold">
                                {['day', 'week', 'month'].map((d) => <option key={d} value={d}>{d} · {prices?.[renewForm.data.timing_slot_id]?.[d] ? inr(prices[renewForm.data.timing_slot_id][d]) : '—'}</option>)}
                            </select></div>
                        <div><label className="sf-label">Amount paid now</label>
                            <input type="number" min={0} value={renewForm.data.amount_paid} onChange={(e) => renewForm.setData('amount_paid', e.target.value)} className="sf-input" placeholder="0 = dues" /></div>
                        <div><label className="sf-label">Mode</label>
                            <select value={renewForm.data.payment_mode} onChange={(e) => renewForm.setData('payment_mode', e.target.value)} className="sf-input">
                                <option value="cash">Cash</option><option value="upi">UPI</option><option value="card">Card</option><option value="bank">Bank</option>
                            </select></div>
                    </div>
                    {renew_quote && <p className="mt-3 rounded-xl bg-[#f6f8f3] px-4 py-3 text-sm font-semibold text-slate-600">
                        Current plan renews {fmtDate(renew_quote.new_start)} → <b className="text-slate-900">{fmtDate(renew_quote.new_end)}</b> ·
                        fee {inr(renew_quote.plan_fee)}{renew_quote.late_fee ? ` + late fee ${inr(renew_quote.late_fee)}` : ''}
                        {renew_quote.deposit ? ` + deposit ${inr(renew_quote.deposit)}` : ''} ·
                        seat {renew_quote.seat_available ? 'available ✓' : 'NOT available ✕'}</p>}
                    {(renewForm.errors as any).seat_id && <span className="sf-error">{(renewForm.errors as any).seat_id}</span>}
                    <button disabled={renewForm.processing} className="sf-pbtn sf-pbtn-primary mt-4 w-full"><RefreshCw size={16} /> Renew Now</button>
                </form>
            </Modal>
            <Modal open={modal === 'charge'} onClose={() => setModal(null)} title="Add charge">
                <form onSubmit={(e) => { e.preventDefault(); chargeForm.post(`/panel/members/${m.id}/charge`, { preserveScroll: true, onSuccess: () => setModal(null) }); }}>
                    <div className="grid grid-cols-2 gap-3">
                        <div><label className="sf-label">Category</label>
                            <select value={chargeForm.data.category} onChange={(e) => chargeForm.setData('category', e.target.value)} className="sf-input font-bold">
                                <option value="damage">Damage</option><option value="late_fee">Late fee</option>
                                <option value="other">Other</option><option value="plan">Plan</option><option value="admission">Admission</option>
                            </select></div>
                        <div><label className="sf-label">Amount ₹</label>
                            <input type="number" min={1} value={chargeForm.data.amount} onChange={(e) => chargeForm.setData('amount', e.target.value)} className="sf-input" /></div>
                    </div>
                    <div className="mt-3"><label className="sf-label">Notes</label>
                        <input value={chargeForm.data.notes} onChange={(e) => chargeForm.setData('notes', e.target.value)} className="sf-input" placeholder="e.g. Locker lock broken" /></div>
                    <button disabled={chargeForm.processing} className="sf-pbtn sf-pbtn-primary mt-4 w-full">Add Charge</button>
                </form>
            </Modal>
            <Modal open={modal === 'refund'} onClose={() => setModal(null)} title="Record refund">
                <form onSubmit={(e) => { e.preventDefault(); refundForm.post(`/panel/members/${m.id}/refund`, { preserveScroll: true, onSuccess: () => setModal(null) }); }}>
                    <div className="grid grid-cols-2 gap-3">
                        <div><label className="sf-label">Amount ₹</label>
                            <input type="number" min={1} value={refundForm.data.amount} onChange={(e) => refundForm.setData('amount', e.target.value)} className="sf-input" /></div>
                        <div><label className="sf-label">Mode</label>
                            <select value={refundForm.data.payment_mode} onChange={(e) => refundForm.setData('payment_mode', e.target.value)} className="sf-input">
                                <option value="cash">Cash</option><option value="upi">UPI</option><option value="card">Card</option><option value="bank">Bank</option>
                            </select></div>
                    </div>
                    <div className="mt-3"><label className="sf-label">Reason</label>
                        <input value={refundForm.data.notes} onChange={(e) => refundForm.setData('notes', e.target.value)} className="sf-input" placeholder="e.g. Excess fee refund" /></div>
                    <button disabled={refundForm.processing} className="sf-pbtn sf-pbtn-primary mt-4 w-full"><Undo2 size={16} /> Record Refund</button>
                </form>
            </Modal>
            <Modal open={modal === 'settle'} onClose={() => setModal(null)} title="Settle locker deposit">
                <form onSubmit={(e) => { e.preventDefault(); settleForm.post(`/panel/members/${m.id}/settle-deposit`, { preserveScroll: true, onSuccess: () => setModal(null) }); }}>
                    <p className="rounded-xl bg-[#f6f8f3] px-4 py-3 text-sm font-semibold text-slate-600">
                        Deposit held: <b className="text-slate-900">{inr(m.locker_deposit)}</b> · current dues: <b className={m.balance ? 'text-red-600' : 'text-emerald-700'}>{inr(m.balance)}</b>.
                        Dues are adjusted from the deposit first, then damage, remainder is refunded.</p>
                    <label className="mt-4 flex items-center gap-2 text-sm font-bold text-slate-700">
                        <input type="checkbox" checked={settleForm.data.locker_returned}
                            onChange={(e) => settleForm.setData('locker_returned', e.target.checked)} className="h-4 w-4 accent-[#14532d]" />
                        Locker returned by student</label>
                    <div className="mt-3 grid grid-cols-2 gap-3">
                        <div><label className="sf-label">Damage deduction ₹</label>
                            <input type="number" min={0} value={settleForm.data.damage_deduction} onChange={(e) => settleForm.setData('damage_deduction', Number(e.target.value))} className="sf-input" /></div>
                        <div><label className="sf-label">Refund mode</label>
                            <select value={settleForm.data.payment_mode} onChange={(e) => settleForm.setData('payment_mode', e.target.value)} className="sf-input">
                                <option value="cash">Cash</option><option value="upi">UPI</option><option value="card">Card</option><option value="bank">Bank</option>
                            </select></div>
                    </div>
                    <div className="mt-3"><label className="sf-label">Condition note</label>
                        <input value={settleForm.data.condition_note} onChange={(e) => settleForm.setData('condition_note', e.target.value)} className="sf-input" placeholder="e.g. Locker lock replaced" /></div>
                    <button disabled={settleForm.processing} className="sf-pbtn sf-pbtn-primary mt-4 w-full"><Lock size={16} /> Settle Deposit</button>
                </form>
            </Modal>
        </PanelLayout>
    );
}
