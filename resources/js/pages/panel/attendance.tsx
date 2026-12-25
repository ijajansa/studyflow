import QrCode from '@/components/qr-code';
import { Empty, Pagination } from '@/components/ui';
import PanelLayout from '@/layouts/panel-layout';
import { Head, Link, router, useForm } from '@inertiajs/react';
import { Armchair, Coffee, Download, LogIn, LogOut, Play, QrCode as QrIcon, Search, Timer, TriangleAlert, Users } from 'lucide-react';
import React, { useMemo, useState } from 'react';

const fmtMins = (m: number) => (m < 60 ? `${m} min` : `${Math.floor(m / 60)}h${m % 60 ? ` ${m % 60}m` : ''}`);

export default function Attendance({ branches, branch, seats, occupancy, register, monthly, absent, members, slots, filters, server_now }: any) {
    const [search, setSearch] = useState(filters.search ?? '');
    const manual = useForm({ membership_id: '', attendance_token: '', force: false });
    const sections = useMemo(() => {
        const map = new Map<string, any[]>();
        (seats ?? []).forEach((s: any) => { if (!map.has(s.section)) map.set(s.section, []); map.get(s.section)!.push(s); });
        return [...map.entries()];
    }, [seats]);
    const go = (patch: any) => router.get('/panel/attendance', {
        branch_id: branch?.id, slot_id: filters.slot_id, date: filters.date,
        status: filters.status, flagged: filters.flagged, search: filters.search, ...patch,
    }, { preserveScroll: true });
    const act = (s: any, action: string) => router.post(`/panel/attendance/${s.id}/${action}`, {}, { preserveScroll: true });
    const exportUrl = `/panel/attendance/export?branch_id=${branch?.id ?? ''}${filters.date ? `&date=${filters.date}` : ''}${filters.slot_id ? `&slot_id=${filters.slot_id}` : ''}`;
    const peakMax = Math.max(1, ...(occupancy?.peak_hours ?? []).map((p: any) => p.avg_present));

    if (!branch) return (
        <PanelLayout title="Attendance & Occupancy"><Head title="Attendance" />
            <div className="rounded-3xl border border-slate-200 bg-white"><Empty title="No branch yet" /></div>
        </PanelLayout>
    );

    return (
        <PanelLayout title="Attendance & Live Occupancy" sub={`${branch.name} · ${branch.city} — ${server_now} IST`}
            actions={<>
                <a href={exportUrl} className="sf-pbtn sf-pbtn-ghost"><Download size={16} /> Export CSV</a>
                <Link href="/panel/seat-map" className="sf-pbtn sf-pbtn-primary"><Armchair size={16} /> Seat Allocation Map</Link>
            </>}>
            <Head title="Attendance & Occupancy" />

            <div className="mb-5 flex flex-wrap items-center gap-2.5">
                <select value={branch.id} onChange={(e) => go({ branch_id: e.target.value })} className="sf-input !w-auto font-bold">
                    {branches.map((b: any) => <option key={b.id} value={b.id}>{b.name} · {b.city}</option>)}
                </select>
                <span className="rounded-full bg-[#052e16] px-3.5 py-2 text-[12px] font-extrabold text-[#fef3c7]">
                    {occupancy.present_now} present now · {occupancy.on_break} on break · {occupancy.occupancy_percent}% of {occupancy.active_seats} seats
                </span>
                {absent.length > 0 && (
                    <span className="inline-flex items-center gap-1.5 rounded-full bg-red-50 px-3.5 py-2 text-[12px] font-extrabold text-red-700">
                        <TriangleAlert size={14} /> {absent.length} member(s) absent 7+ days
                    </span>
                )}
            </div>

            {/* Stats */}
            <div className="grid grid-cols-2 gap-3 lg:grid-cols-6">
                {[
                    ['Present now', occupancy.present_now], ['On break', occupancy.on_break],
                    ['Occupancy', `${occupancy.occupancy_percent}%`],
                    ['Visits this month', monthly.visits],
                    ['Study hours (month)', fmtMins(monthly.study_minutes)],
                    ['Late / Overstay', `${monthly.late} / ${monthly.overstay}`],
                ].map(([label, value]: any) => (
                    <div key={label} className="rounded-3xl border border-slate-200 bg-white p-5">
                        <p className="text-2xl font-black text-slate-900">{value}</p>
                        <p className="mt-0.5 text-[11px] font-extrabold uppercase tracking-wide text-slate-500">{label}</p>
                    </div>
                ))}
            </div>

            {/* By slot + peak hours */}
            <div className="mt-5 grid gap-5 xl:grid-cols-2">
                <div className="rounded-3xl border border-slate-200 bg-white p-6">
                    <h2 className="font-black text-slate-900">Present by timing slot</h2>
                    <div className="mt-4 space-y-3.5">
                        {occupancy.by_slot.map((s: any) => (
                            <div key={s.slot_id}>
                                <div className="flex flex-wrap items-center justify-between gap-2 text-sm">
                                    <b className="text-slate-900">{s.slot} <span className="font-semibold text-slate-500">· {s.time_label}</span>
                                        {s.open_now && <span className="ml-2 rounded-full bg-emerald-100 px-2 py-0.5 text-[10px] font-black uppercase text-emerald-800">Open now</span>}</b>
                                    <span className="font-bold text-slate-600">{s.present} / {s.expected} expected · {s.occupancy_percent}%</span>
                                </div>
                                <div className="mt-1.5 h-2.5 overflow-hidden rounded-full bg-slate-100">
                                    <div className="h-full rounded-full bg-[#14532d] transition-all" style={{ width: `${Math.min(100, s.occupancy_percent)}%` }} />
                                </div>
                            </div>
                        ))}
                    </div>
                </div>
                <div className="rounded-3xl border border-slate-200 bg-white p-6">
                    <h2 className="font-black text-slate-900">Peak hours <span className="text-[12px] font-bold text-slate-400">(avg present, last 14 days)</span></h2>
                    <div className="mt-5 flex h-32 items-end gap-1">
                        {occupancy.peak_hours.map((p: any) => (
                            <div key={p.hour} className="group flex h-full flex-1 flex-col items-center justify-end gap-1" title={`${p.label}: avg ${p.avg_present} present`}>
                                <div className={`w-full rounded-t-md ${p.avg_present === peakMax && p.avg_present > 0 ? 'bg-amber-500' : 'bg-[#14532d]/75'}`}
                                    style={{ height: `${Math.max(3, (p.avg_present / peakMax) * 100)}%` }} />
                                <span className="text-[9px] font-bold text-slate-400">{p.hour % 3 === 0 ? p.label.replace(' ', '') : ''}</span>
                            </div>
                        ))}
                    </div>
                </div>
            </div>

            {/* Manual check-in + branch QR */}
            <div className="mt-5 grid gap-5 xl:grid-cols-[1fr_320px]">
                <div className="rounded-3xl border border-slate-200 bg-white p-6">
                    <h2 className="flex items-center gap-2 font-black text-slate-900"><LogIn size={18} className="text-[#14532d]" /> Desk check-in</h2>
                    <p className="mt-1 text-sm font-medium text-slate-500">Select the member, or scan/paste the QR token from their ID card.</p>
                    <form className="mt-4 grid gap-3 sm:grid-cols-2"
                        onSubmit={(e) => { e.preventDefault(); manual.post('/panel/attendance/check-in', { preserveScroll: true }); }}>
                        <div>
                            <label className="sf-label">Member</label>
                            <select className="sf-input" value={manual.data.membership_id}
                                onChange={(e) => manual.setData('membership_id', e.target.value)}>
                                <option value="">Select member…</option>
                                {members.map((m: any) => (
                                    <option key={m.id} value={m.id}>{m.student} · Seat {m.seat} · {m.slot} ({m.code})</option>
                                ))}
                            </select>
                        </div>
                        <div>
                            <label className="sf-label">…or ID-card QR token</label>
                            <input className="sf-input font-mono" value={manual.data.attendance_token}
                                placeholder="Scan token" onChange={(e) => manual.setData('attendance_token', e.target.value)} />
                        </div>
                        <label className="flex items-center gap-2 text-sm font-semibold text-slate-600">
                            <input type="checkbox" checked={manual.data.force}
                                onChange={(e) => manual.setData('force', e.target.checked)} className="h-4 w-4 accent-[#14532d]" />
                            Override slot timing / holiday (manager decision)
                        </label>
                        <div className="sm:text-right">
                            <button disabled={manual.processing || (!manual.data.membership_id && !manual.data.attendance_token)}
                                className="sf-pbtn sf-pbtn-primary"><LogIn size={16} /> Check In</button>
                        </div>
                    </form>

                    {absent.length > 0 && (
                        <div className="mt-6 border-t border-dashed border-slate-200 pt-5">
                            <h3 className="flex items-center gap-2 font-black text-red-700"><TriangleAlert size={17} /> Absent 7+ days — call before renewal is lost</h3>
                            <div className="mt-3 space-y-2">
                                {absent.map((m: any) => (
                                    <div key={m.id} className="flex flex-wrap items-center justify-between gap-2 rounded-2xl bg-red-50 px-4 py-2.5 text-sm">
                                        <span className="font-bold text-slate-900">{m.student}
                                            <span className="ml-2 font-semibold text-slate-500">Seat {m.seat} · {m.slot} · {m.phone}</span></span>
                                        <span className="font-extrabold text-red-700">{m.days_absent} days absent{m.last_visit ? ` · last ${m.last_visit}` : ' · never visited'}</span>
                                        <Link href={`/panel/members/${m.id}`} className="font-extrabold text-[#14532d] hover:underline">Open member</Link>
                                    </div>
                                ))}
                            </div>
                        </div>
                    )}
                </div>

                <div className="rounded-3xl border border-slate-200 bg-white p-6 text-center">
                    <h2 className="flex items-center justify-center gap-2 font-black text-slate-900"><QrIcon size={18} className="text-[#14532d]" /> Branch entry QR</h2>
                    <p className="mt-1 text-[13px] font-medium text-slate-500">Print & paste at the door. Students scan → login → checked in.</p>
                    <div className="mt-4">
                        <QrCode value={`${window.location.origin}/checkin/${branch.checkin_token}`} size={168} label={`${branch.name} · Scan to check in`} />
                    </div>
                    <button onClick={() => window.print()} className="sf-pbtn sf-pbtn-ghost mt-3">Print QR</button>
                </div>
            </div>

            {/* Live seat map: present / expected / free */}
            <div className="mt-5 rounded-3xl border border-slate-200 bg-white p-6">
                <h2 className="flex items-center gap-2 font-black text-slate-900"><Users size={18} className="text-[#14532d]" /> Live seat occupancy</h2>
                <div className="mt-3 flex flex-wrap gap-2 text-[12px] font-extrabold">
                    <span className="inline-flex items-center gap-1.5 rounded-full bg-emerald-50 px-3 py-1.5 text-emerald-800"><span className="h-3 w-3 rounded bg-emerald-600" /> Present</span>
                    <span className="inline-flex items-center gap-1.5 rounded-full bg-amber-50 px-3 py-1.5 text-amber-800"><span className="h-3 w-3 rounded bg-amber-400" /> On break</span>
                    <span className="inline-flex items-center gap-1.5 rounded-full bg-[#f2f7f0] px-3 py-1.5 text-[#14532d]"><span className="h-3 w-3 rounded bg-[#14532d]" /> Free now</span>
                    <span className="inline-flex items-center gap-1.5 rounded-full bg-slate-100 px-3 py-1.5 text-slate-600"><span className="h-3 w-3 rounded bg-slate-300" /> Disabled / maintenance</span>
                </div>
                {sections.map(([section, list]) => (
                    <div key={section} className="mt-6">
                        <h3 className="text-sm font-black uppercase tracking-wide text-slate-700">{section}
                            <span className="ml-2 rounded-full bg-emerald-100 px-2.5 py-0.5 text-[11px] font-extrabold text-emerald-800">
                                {list.filter((s: any) => s.present).length} present
                            </span>
                        </h3>
                        <div className="mt-3 grid grid-cols-4 gap-2 sm:grid-cols-6 md:grid-cols-8 xl:grid-cols-10">
                            {list.map((s: any) => (
                                <div key={s.id}
                                    title={s.present ? `${s.seat_number} · ${s.present.student} · ${s.present.slot} · in ${s.present.checked_in_at} · studied ${s.present.study_label}` : `${s.seat_number} · free now`}
                                    className={`rounded-2xl px-2 py-3 text-center ring-2 ring-inset ${s.present
                                        ? s.present.status === 'on_break'
                                            ? 'bg-amber-400 text-amber-950 ring-amber-500'
                                            : 'bg-emerald-600 text-white ring-emerald-700'
                                        : s.status !== 'active'
                                            ? 'bg-slate-200 text-slate-500 ring-slate-300'
                                            : 'bg-[#14532d] text-[#fef3c7] ring-[#14532d]'}`}>
                                    <Armchair size={17} className="mx-auto" />
                                    <span className="mt-1 block text-[13px] font-black leading-none">{s.seat_number}</span>
                                    <span className="mt-1 block truncate text-[10px] font-extrabold leading-none opacity-90">
                                        {s.present ? s.present.student?.split(' ')[0] : s.seat_type}
                                    </span>
                                </div>
                            ))}
                        </div>
                    </div>
                ))}
            </div>

            {/* Register */}
            <div className="mt-5 rounded-3xl border border-slate-200 bg-white">
                <div className="flex flex-wrap items-center gap-2.5 px-6 pt-6">
                    <h2 className="mr-2 flex items-center gap-2 font-black text-slate-900"><Timer size={18} className="text-[#14532d]" /> Attendance register</h2>
                    <div className="relative">
                        <Search size={15} className="absolute left-3 top-1/2 -translate-y-1/2 text-slate-400" />
                        <input value={search} onChange={(e) => setSearch(e.target.value)}
                            onKeyDown={(e) => e.key === 'Enter' && go({ search })}
                            placeholder="Student / phone, Enter" className="sf-input !w-52 !pl-9" />
                    </div>
                    <select value={filters.slot_id ?? ''} onChange={(e) => go({ slot_id: e.target.value || undefined })} className="sf-input !w-auto font-bold">
                        <option value="">All slots</option>
                        {slots.map((s: any) => <option key={s.id} value={s.id}>{s.name}</option>)}
                    </select>
                    <input type="date" value={filters.date ?? ''} onChange={(e) => go({ date: e.target.value || undefined })} className="sf-input !w-auto font-bold" />
                    <select value={filters.status ?? ''} onChange={(e) => go({ status: e.target.value || undefined })} className="sf-input !w-auto font-bold">
                        <option value="">All status</option>
                        <option value="present">Present</option><option value="on_break">On break</option>
                        <option value="completed">Completed</option><option value="auto_closed">Auto-closed</option>
                    </select>
                    <label className="flex items-center gap-2 text-sm font-bold text-slate-600">
                        <input type="checkbox" checked={!!filters.flagged} className="h-4 w-4 accent-[#14532d]"
                            onChange={(e) => go({ flagged: e.target.checked ? 1 : undefined })} /> Late / overstay only
                    </label>
                </div>
                {register.data.length === 0 ? <Empty title="No attendance records" sub="Check-ins will appear here, newest first." /> : (
                    <div className="sf-table-wrap mt-3">
                        <table className="sf-table">
                            <thead><tr>
                                <th className="sf-th">Student</th><th className="sf-th">Seat · Slot</th>
                                <th className="sf-th">In → Out</th><th className="sf-th">Break</th>
                                <th className="sf-th">Studied</th><th className="sf-th">Status</th><th className="sf-th">Flags</th><th className="sf-th">Actions</th>
                            </tr></thead>
                            <tbody>
                                {register.data.map((s: any) => (
                                    <tr key={s.id}>
                                        <td className="sf-td">
                                            <Link href={`/panel/members/${s.membership_id}`} className="font-black text-slate-900 hover:text-[#14532d]">{s.student}</Link>
                                            <span className="block text-[12px] font-semibold text-slate-500">{s.code} · {s.exam || 'student'} · via {s.source}</span>
                                        </td>
                                        <td className="sf-td font-bold">{s.seat_number} · {s.slot}<span className="block text-[12px] font-semibold text-slate-500">{s.branch}</span></td>
                                        <td className="sf-td">{s.checked_in_at} → {s.checked_out_at ?? 'present'}</td>
                                        <td className="sf-td">{s.break_minutes ? fmtMins(s.break_minutes) : '—'}</td>
                                        <td className="sf-td font-black text-[#14532d]">{s.study_label}</td>
                                        <td className="sf-td"><span className={`rounded-full px-2.5 py-1 text-[11px] font-black uppercase ${s.status === 'present' ? 'bg-emerald-100 text-emerald-800' : s.status === 'on_break' ? 'bg-amber-100 text-amber-800' : 'bg-slate-100 text-slate-600'}`}>{s.status.replace('_', ' ')}</span></td>
                                        <td className="sf-td">
                                            {s.is_late && <span className="mr-1 rounded-full bg-amber-100 px-2 py-0.5 text-[11px] font-black text-amber-800">Late {s.late_minutes}m</span>}
                                            {s.is_overstay && <span className="rounded-full bg-red-100 px-2 py-0.5 text-[11px] font-black text-red-700">Overstay {s.overstay_minutes}m</span>}
                                            {!s.is_late && !s.is_overstay && <span className="text-slate-400">—</span>}
                                        </td>
                                        <td className="sf-td">
                                            {s.status === 'present' && <button onClick={() => act(s, 'break-start')} className="mr-2 font-extrabold text-amber-700 hover:underline"><Coffee size={14} className="inline" /> Break</button>}
                                            {s.status === 'on_break' && <button onClick={() => act(s, 'break-end')} className="mr-2 font-extrabold text-emerald-700 hover:underline"><Play size={14} className="inline" /> Resume</button>}
                                            {['present', 'on_break'].includes(s.status) && <button onClick={() => act(s, 'check-out')} className="font-extrabold text-red-600 hover:underline"><LogOut size={14} className="inline" /> Out</button>}
                                        </td>
                                    </tr>
                                ))}
                            </tbody>
                        </table>
                    </div>
                )}
                <div className="px-6 pb-6"><Pagination paginator={register} /></div>
            </div>
        </PanelLayout>
    );
}
