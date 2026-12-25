import { fmtDate } from '@/components/seat-picker';
import PublicLayout from '@/layouts/public-layout';
import { inr } from '@/lib';
import { Head, Link } from '@inertiajs/react';
import { ArrowLeft, Armchair, MessageCircle, Printer } from 'lucide-react';
import React from 'react';

export default function Receipt({ entry: e, back_url }: any) {
    const isPanel = back_url?.startsWith('/panel');
    const body = (
        <section className="mx-auto w-full max-w-2xl px-4 py-10 print:py-0">
            <div className="mb-5 flex flex-wrap gap-2 print:hidden">
                <Link href={back_url} className="sf-btn sf-btn-outline !rounded-xl !px-5 !py-2.5"><ArrowLeft size={15} /> Back</Link>
                <button onClick={() => window.print()} className="sf-btn sf-btn-primary !rounded-xl !px-5 !py-2.5"><Printer size={15} /> Print Receipt</button>
                <a href={e.whatsapp_url} target="_blank" rel="noreferrer" className="sf-btn !rounded-xl !px-5 !py-2.5 bg-[#25d366] text-white hover:brightness-105">
                    <MessageCircle size={15} /> WhatsApp to Student
                </a>
                <a href={e.whatsapp_share_url} target="_blank" rel="noreferrer" className="sf-btn sf-btn-outline !rounded-xl !px-5 !py-2.5">
                    <MessageCircle size={15} /> Share
                </a>
            </div>
            <div className="overflow-hidden rounded-3xl border border-[#14532d]/15 bg-white shadow-lg print:shadow-none">
                <div className="sf-gradient px-8 py-6 text-white">
                    <div className="flex items-center justify-between gap-4">
                        <div className="flex items-center gap-3">
                            <span className="grid h-12 w-12 place-items-center rounded-2xl bg-[#fef3c7] text-[#14532d]"><Armchair size={24} /></span>
                            <div>
                                <p className="text-xl font-black leading-none">StudyFlow</p>
                                <p className="mt-1 text-[11px] font-extrabold uppercase tracking-[.18em] text-[#fef3c7]/85">Study Library · Fee Receipt</p>
                            </div>
                        </div>
                        <div className="text-right">
                            <p className="text-[11px] font-extrabold uppercase tracking-wide text-emerald-100/70">Receipt</p>
                            <p className="font-black">{e.receipt_code || '—'}</p>
                            <p className="text-sm font-semibold text-emerald-100/90">{fmtDate(e.entry_date)}</p>
                        </div>
                    </div>
                </div>
                <div className="px-8 py-6">
                    <div className="grid gap-4 sm:grid-cols-2 text-sm">
                        <div><p className="text-[11px] font-extrabold uppercase tracking-wide text-slate-500">Received from</p>
                            <p className="mt-1 text-base font-black text-slate-900">{e.student?.name}</p>
                            <p className="font-semibold text-slate-500">{e.student?.phone}</p></div>
                        <div><p className="text-[11px] font-extrabold uppercase tracking-wide text-slate-500">Branch</p>
                            <p className="mt-1 text-base font-black text-slate-900">{e.branch?.name}</p>
                            <p className="font-semibold text-slate-500">{e.branch?.city}</p></div>
                        <div><p className="text-[11px] font-extrabold uppercase tracking-wide text-slate-500">Membership</p>
                            <p className="mt-1 font-black text-slate-900">{e.membership_code} · Seat {e.seat} · {e.slot} slot</p>
                            <p className="font-semibold text-slate-500">{e.validity}</p></div>
                        <div><p className="text-[11px] font-extrabold uppercase tracking-wide text-slate-500">Payment mode</p>
                            <p className="mt-1 font-black uppercase text-slate-900">{(e.payment_mode || '—').replace('_', ' ')}</p></div>
                    </div>
                    <div className="mt-6 rounded-2xl bg-[#f6f8f3] p-5">
                        <p className="flex flex-wrap justify-between gap-2 text-sm font-semibold text-slate-600">
                            <span>{e.category.replace(/_/g, ' ')} ({e.entry_type}){e.notes ? ` — ${e.notes}` : ''}</span>
                            <b className="text-lg text-slate-900">{inr(e.amount)}</b>
                        </p>
                        <p className="mt-3 flex justify-between border-t border-dashed border-slate-300 pt-3 text-sm font-semibold text-slate-600">
                            <span>Balance after this entry</span>
                            <b className={e.balance_after > 0 ? 'text-red-600' : 'text-emerald-700'}>{e.balance_after > 0 ? inr(e.balance_after) : 'Nil — fully paid ✓'}</b>
                        </p>
                    </div>
                    <p className="mt-6 text-center text-[13px] font-semibold text-slate-500">
                        Thank you for studying with StudyFlow. Complete silence, AC & drinking water — happy focusing! 📚
                    </p>
                    <p className="mt-2 text-center text-[11px] font-medium text-slate-400">Computer-generated receipt · {e.receipt_code}</p>
                </div>
            </div>
        </section>
    );
    return isPanel ? <div className="min-h-screen bg-[#f6f8f3]"><Head title={`Receipt ${e.receipt_code}`} />{body}</div>
        : <PublicLayout><Head title={`Receipt ${e.receipt_code}`} />{body}</PublicLayout>;
}
