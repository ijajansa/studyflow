import QrCode from '@/components/qr-code';
import { Empty, Flash, Pagination } from '@/components/ui';
import PublicLayout from '@/layouts/public-layout';
import { Head, Link, router } from '@inertiajs/react';
import { Armchair, BellRing, CalendarOff, Clock3, Coffee, Flame, LogIn, LogOut, MapPin, Play, QrCode as QrIcon, Timer, VolumeX } from 'lucide-react';
import React from 'react';

const fmtMins = (m: number) => (m < 60 ? `${m} min` : `${Math.floor(m / 60)}h${m % 60 ? ` ${m % 60}m` : ''}`);

export default function Attendance({ memberships, open_session, summary, history, notices, holidays, server_now }: any) {
    const act = (action: string) => router.post(`/account/attendance/${open_session.id}/${action}`);
    return (
        <PublicLayout>
            <Head title="Check-in & Study Hours" />
            <section className="sf-wrap py-12">
                <p className="sf-eyebrow bg-[#e2efe0] text-[#14532d]"><Timer size={13} /> Attendance</p>
                <h1 className="mt-3 font-serif text-4xl font-black text-[#052e16]">Check in, then silence</h1>
                <p className="mt-2 text-sm font-semibold text-slate-500">Now: {server_now} IST · check-in opens 30 minutes before your slot.</p>
                <div className="mt-6"><Flash /></div>

                {/* Study hours summary */}
                <div className="grid grid-cols-2 gap-3 lg:grid-cols-5">
                    {[
                        ['Today', fmtMins(summary.today_minutes), Clock3],
                        ['This week', fmtMins(summary.week_minutes), Timer],
                        ['This month', fmtMins(summary.month_minutes), Armchair],
                        ['Visits this month', summary.visits_month, LogIn],
                        ['Study streak', `${summary.streak_days} day${summary.streak_days === 1 ? '' : 's'}`, Flame],
                    ].map(([label, value, Icon]: any) => (
                        <div key={label} className="sf-card p-5">
                            <Icon size={20} className="text-[#14532d]" />
                            <p className="mt-2 text-2xl font-black text-slate-900">{value}</p>
                            <p className="text-[12px] font-extrabold uppercase tracking-wide text-slate-500">{label}</p>
                        </div>
                    ))}
                </div>

                {/* Open session */}
                {open_session && (
                    <div className="sf-gradient mt-6 rounded-[24px] p-6 text-white shadow-xl sm:p-8">
                        <div className="flex flex-wrap items-center justify-between gap-4">
                            <div>
                                <p className="text-[11px] font-extrabold uppercase tracking-[.18em] text-[#fef3c7]">
                                    {open_session.status === 'on_break' ? 'On break — seat stays yours' : 'You are present'}
                                </p>
                                <h2 className="mt-1 text-2xl font-black">{open_session.branch} · Seat {open_session.seat_number}</h2>
                                <p className="mt-1 text-sm font-semibold text-emerald-100/85">
                                    {open_session.slot} slot · checked in {open_session.checked_in_at} · slot ends {open_session.slot_end}
                                    {open_session.is_late && <span className="ml-2 rounded-full bg-amber-400 px-2 py-0.5 text-[11px] font-black text-amber-950">Late {open_session.late_minutes}m</span>}
                                </p>
                                <p className="mt-2 text-lg font-black text-[#fef3c7]">
                                    Studied {open_session.study_label}
                                    {open_session.break_minutes > 0 && <span className="text-sm font-bold text-emerald-100/80"> · break {fmtMins(open_session.break_minutes)} excluded</span>}
                                </p>
                            </div>
                            <div className="flex flex-wrap gap-2.5">
                                {open_session.status === 'present' && (
                                    <button onClick={() => act('break-start')} className="sf-btn sf-btn-cream !rounded-xl"><Coffee size={16} /> Start Break</button>
                                )}
                                {open_session.status === 'on_break' && (
                                    <button onClick={() => act('break-end')} className="sf-btn sf-btn-cream !rounded-xl"><Play size={16} /> End Break</button>
                                )}
                                <button onClick={() => act('check-out')} className="sf-btn !rounded-xl bg-white/10 font-extrabold text-white ring-1 ring-white/40 hover:bg-white/20">
                                    <LogOut size={16} /> Check Out
                                </button>
                            </div>
                        </div>
                        <p className="mt-4 flex items-center gap-2 text-[12px] font-extrabold uppercase tracking-[.14em] text-emerald-100/70">
                            <VolumeX size={14} /> Complete silence zone · phone on silent
                        </p>
                    </div>
                )}

                {/* Membership check-in cards */}
                {memberships.length === 0 ? (
                    <div className="sf-card mt-6"><Empty title="No active membership" sub="Book a seat first — then check in here every study day." />
                        <div className="pb-10 text-center"><Link href="/branches" className="sf-btn sf-btn-primary"><Armchair size={16} /> Browse Branches</Link></div>
                    </div>
                ) : (
                    <div className="mt-6 grid gap-5 lg:grid-cols-2">
                        {memberships.map((m: any) => (
                            <article key={m.id} className="sf-card overflow-hidden">
                                <div className="flex flex-wrap items-start justify-between gap-4 p-6">
                                    <div className="min-w-0">
                                        <p className="text-[11px] font-extrabold uppercase tracking-[.16em] text-[#14532d]">{m.code} · {m.status}</p>
                                        <h2 className="mt-1 text-lg font-black text-slate-900">{m.branch.name} · {m.branch.city}</h2>
                                        <p className="mt-1 flex items-center gap-2 text-sm font-semibold text-slate-600">
                                            <Armchair size={15} className="text-[#14532d]" /> Seat <b className="text-slate-900">{m.seat_number}</b>
                                            {m.locker_number && <>· Locker {m.locker_number}</>}
                                        </p>
                                        <p className="mt-1 flex items-center gap-2 text-sm font-semibold text-slate-600">
                                            <Clock3 size={15} className="text-[#14532d]" /> {m.slot.name} · {m.slot.time_label}
                                        </p>
                                        <p className="mt-1 flex items-center gap-2 text-sm font-semibold text-slate-600">
                                            <MapPin size={15} className="text-[#14532d]" /> {m.branch.area}
                                        </p>
                                        {m.holiday && <p className="mt-3 rounded-xl bg-red-50 px-3 py-2 text-sm font-bold text-red-800">Branch closed: {m.holiday}</p>}
                                        {!open_session && !m.holiday && (m.slot_open
                                            ? <p className="mt-3 rounded-xl bg-emerald-50 px-3 py-2 text-sm font-bold text-emerald-800">Slot open now — check in and start studying.</p>
                                            : <p className="mt-3 rounded-xl bg-amber-50 px-3 py-2 text-sm font-bold text-amber-900">Check-in opens {m.opens_at}.</p>)}
                                        {!open_session && (
                                            <button disabled={!m.slot_open || !!m.holiday || m.status === 'paused'}
                                                onClick={() => router.post(`/account/memberships/${m.id}/check-in`)}
                                                className="sf-btn sf-btn-primary mt-4 !rounded-xl !px-6">
                                                <LogIn size={16} /> Check In — Seat {m.seat_number}
                                            </button>
                                        )}
                                    </div>
                                    <div className="shrink-0 text-center">
                                        <QrCode value={m.qr_token} size={112} label="My ID QR" />
                                        <p className="mx-auto mt-1 max-w-[130px] text-[11px] font-semibold leading-tight text-slate-500">
                                            Show at desk, or scan the branch QR at the door
                                        </p>
                                    </div>
                                </div>
                            </article>
                        ))}
                    </div>
                )}

                {/* Notices + holidays */}
                {(notices.length > 0 || holidays.length > 0) && (
                    <div className="mt-8 grid gap-5 lg:grid-cols-2">
                        <div className="sf-card p-6">
                            <h2 className="flex items-center gap-2 font-black text-slate-900"><BellRing size={18} className="text-[#14532d]" /> Branch notices</h2>
                            <div className="mt-4 space-y-3">
                                {notices.map((n: any) => (
                                    <div key={n.id} className="rounded-2xl bg-[#f2f7f0] px-4 py-3">
                                        <p className="text-sm font-black text-slate-900">{n.is_pinned ? '📌 ' : ''}{n.title}
                                            <span className="ml-2 rounded-full bg-[#14532d] px-2 py-0.5 text-[10px] font-black uppercase text-[#fef3c7]">{n.kind}</span></p>
                                        <p className="mt-1 text-sm font-medium text-slate-600">{n.body}</p>
                                        <p className="mt-1 text-[12px] font-bold text-slate-400">{n.branch?.name} · {n.branch?.city}</p>
                                    </div>
                                ))}
                                {notices.length === 0 && <p className="text-sm font-semibold text-slate-500">No notices right now.</p>}
                            </div>
                            <Link href="/account/notices" className="mt-4 inline-block text-sm font-extrabold text-[#14532d] hover:underline">All notices →</Link>
                        </div>
                        <div className="sf-card p-6">
                            <h2 className="flex items-center gap-2 font-black text-slate-900"><CalendarOff size={18} className="text-[#14532d]" /> Upcoming holidays</h2>
                            <div className="mt-4 space-y-3">
                                {holidays.map((h: any) => (
                                    <div key={h.id} className="flex items-center justify-between gap-3 rounded-2xl bg-[#fffbeb] px-4 py-3">
                                        <div>
                                            <p className="text-sm font-black text-slate-900">{h.title}</p>
                                            <p className="text-[12px] font-bold text-slate-500">{h.branch?.name} · {h.branch?.city}
                                                {h.extend_memberships && ' · membership +1 day'}</p>
                                        </div>
                                        <b className="shrink-0 text-sm text-[#14532d]">{new Date(h.holiday_date).toLocaleDateString('en-IN', { day: 'numeric', month: 'short' })}</b>
                                    </div>
                                ))}
                                {holidays.length === 0 && <p className="text-sm font-semibold text-slate-500">No holidays announced.</p>}
                            </div>
                            <p className="mt-4 flex items-center gap-2 text-[13px] font-semibold text-slate-500">
                                <QrIcon size={15} /> Tip: scan the branch QR at the entrance for one-tap check-in.
                            </p>
                        </div>
                    </div>
                )}

                {/* History */}
                <div className="sf-card mt-8 overflow-hidden">
                    <h2 className="px-6 pt-6 font-black text-slate-900">My attendance history</h2>
                    {history.data.length === 0 ? <Empty title="No visits yet" sub="Your first check-in will appear here with study hours." /> : (
                        <div className="sf-table-wrap mt-3">
                            <table className="sf-table">
                                <thead><tr>
                                    <th className="sf-th">Date</th><th className="sf-th">Branch · Seat</th><th className="sf-th">Slot</th>
                                    <th className="sf-th">In → Out</th><th className="sf-th">Break</th><th className="sf-th">Studied</th><th className="sf-th">Flags</th>
                                </tr></thead>
                                <tbody>
                                    {history.data.map((s: any) => (
                                        <tr key={s.id}>
                                            <td className="sf-td font-bold text-slate-900">{s.attendance_date}</td>
                                            <td className="sf-td">{s.branch} · {s.seat_number}</td>
                                            <td className="sf-td">{s.slot}</td>
                                            <td className="sf-td">{s.checked_in_at} → {s.checked_out_at ?? 'present'}</td>
                                            <td className="sf-td">{s.break_minutes ? fmtMins(s.break_minutes) : '—'}</td>
                                            <td className="sf-td font-black text-[#14532d]">{s.study_label}</td>
                                            <td className="sf-td">
                                                {s.is_late && <span className="mr-1 rounded-full bg-amber-100 px-2 py-0.5 text-[11px] font-black text-amber-800">Late {s.late_minutes}m</span>}
                                                {s.is_overstay && <span className="rounded-full bg-red-100 px-2 py-0.5 text-[11px] font-black text-red-700">Overstay {s.overstay_minutes}m</span>}
                                                {!s.is_late && !s.is_overstay && <span className="text-slate-400">—</span>}
                                            </td>
                                        </tr>
                                    ))}
                                </tbody>
                            </table>
                        </div>
                    )}
                    <div className="px-6 pb-6"><Pagination paginator={history} /></div>
                </div>
            </section>
        </PublicLayout>
    );
}
