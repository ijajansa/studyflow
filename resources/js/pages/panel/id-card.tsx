import QrCode from '@/components/qr-code';
import { fmtDate } from '@/components/seat-picker';
import PanelLayout from '@/layouts/panel-layout';
import { Head, Link } from '@inertiajs/react';
import { Armchair, ArrowLeft, Printer, VolumeX } from 'lucide-react';
import React from 'react';

export default function IdCard({ member: m }: any) {
    return (
        <PanelLayout title="Student ID Card" sub={`${m.student?.name} · ${m.code}`}
            actions={<>
                <button onClick={() => window.print()} className="sf-pbtn sf-pbtn-primary"><Printer size={16} /> Print ID Card</button>
                <Link href={`/panel/members/${m.id}`} className="sf-pbtn sf-pbtn-ghost"><ArrowLeft size={16} /> Member</Link>
            </>}>
            <Head title="ID Card" />
            <div className="mx-auto max-w-md">
                <div className="overflow-hidden rounded-[28px] bg-white shadow-2xl ring-1 ring-slate-200 print:shadow-none">
                    <div className="sf-gradient px-7 py-5 text-white">
                        <div className="flex items-center justify-between">
                            <div className="flex items-center gap-2.5">
                                <span className="grid h-10 w-10 place-items-center rounded-2xl bg-[#fef3c7] text-[#14532d]"><Armchair size={20} /></span>
                                <span className="leading-none">
                                    <b className="block text-lg tracking-tight">StudyFlow</b>
                                    <span className="text-[10px] font-extrabold uppercase tracking-[.18em] text-[#fef3c7]/80">Study Library · Member ID</span>
                                </span>
                            </div>
                            <span className="rounded-full bg-[#fef3c7] px-3 py-1 text-[11px] font-black uppercase text-[#14532d]">{m.status}</span>
                        </div>
                    </div>
                    <div className="p-7">
                        <div className="flex items-center gap-5">
                            <span className="grid h-24 w-24 shrink-0 place-items-center rounded-3xl bg-[#14532d] text-center text-[#fef3c7]">
                                <span><Armchair size={26} className="mx-auto" /><b className="mt-1 block text-xl leading-none">{m.seat?.seat_number ?? '—'}</b>
                                <span className="text-[10px] font-extrabold uppercase tracking-wider">Seat</span></span>
                            </span>
                            <div className="min-w-0">
                                <h2 className="truncate text-2xl font-black text-slate-900">{m.student?.name}</h2>
                                <p className="font-bold text-[#14532d]">{m.student?.exam || 'Student'} aspirant</p>
                                <p className="mt-1 text-sm font-semibold text-slate-500">{m.code} · {m.student?.phone}</p>
                            </div>
                        </div>
                        <dl className="mt-6 grid grid-cols-2 gap-4 border-t border-dashed border-slate-200 pt-5 text-sm">
                            <div><dt className="text-[11px] font-extrabold uppercase tracking-wide text-slate-500">Branch</dt>
                                <dd className="mt-0.5 font-black text-slate-900">{m.branch?.name}<span className="block text-[13px] font-semibold text-slate-500">{m.branch?.city}</span></dd></div>
                            <div><dt className="text-[11px] font-extrabold uppercase tracking-wide text-slate-500">Timing slot</dt>
                                <dd className="mt-0.5 font-black text-slate-900">{m.slot?.name}<span className="block text-[13px] font-semibold text-slate-500">{m.slot?.time_label}</span></dd></div>
                            <div><dt className="text-[11px] font-extrabold uppercase tracking-wide text-slate-500">Valid</dt>
                                <dd className="mt-0.5 font-black text-slate-900">{fmtDate(m.start_date)} → {fmtDate(m.end_date)}</dd></div>
                            <div><dt className="text-[11px] font-extrabold uppercase tracking-wide text-slate-500">Locker</dt>
                                <dd className="mt-0.5 font-black text-slate-900">{m.locker_number || '—'}</dd></div>
                        </dl>
                        {m.attendance_token && (
                            <div className="mt-6 flex items-center gap-4 rounded-2xl bg-[#fffbeb] px-4 py-3">
                                <QrCode value={m.attendance_token} size={92} />
                                <p className="text-sm font-semibold text-slate-600">
                                    <b className="block text-slate-900">Attendance QR</b>
                                    Manager scans this at the desk, or student scans the branch QR at the door to check in.
                                </p>
                            </div>
                        )}
                        <p className="mt-6 flex items-center justify-center gap-2 rounded-2xl bg-[#f2f7f0] px-4 py-3 text-center text-[12px] font-extrabold uppercase tracking-[.14em] text-[#14532d]">
                            <VolumeX size={14} /> Complete silence zone · AC · Drinking water
                        </p>
                    </div>
                </div>
                <p className="mt-4 text-center text-[13px] font-medium text-slate-500 print:hidden">Print and laminate, or screenshot and share with the student on WhatsApp.</p>
            </div>
        </PanelLayout>
    );
}
