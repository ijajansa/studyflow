import { Empty, Flash, Pagination } from '@/components/ui';
import PublicLayout from '@/layouts/public-layout';
import { Head } from '@inertiajs/react';
import { BellRing, CalendarOff } from 'lucide-react';
import React from 'react';

export default function Notices({ notices, holidays }: any) {
    return (
        <PublicLayout>
            <Head title="Branch Notices" />
            <section className="sf-wrap py-12">
                <p className="sf-eyebrow bg-[#e2efe0] text-[#14532d]"><BellRing size={13} /> Notices</p>
                <h1 className="mt-3 font-serif text-4xl font-black text-[#052e16]">From your branch</h1>
                <div className="mt-6"><Flash /></div>
                {holidays.length > 0 && (
                    <div className="sf-card mb-6 p-6">
                        <h2 className="flex items-center gap-2 font-black text-slate-900"><CalendarOff size={18} className="text-[#14532d]" /> Holiday calendar</h2>
                        <div className="mt-4 grid gap-3 sm:grid-cols-2">
                            {holidays.map((h: any) => (
                                <div key={h.id} className="flex items-center justify-between gap-3 rounded-2xl bg-[#fffbeb] px-4 py-3">
                                    <div>
                                        <p className="text-sm font-black text-slate-900">{h.title}</p>
                                        <p className="text-[12px] font-bold text-slate-500">{h.branch?.name} · {h.branch?.city}
                                            {h.extend_memberships && ' · membership extended +1 day'}</p>
                                    </div>
                                    <b className="shrink-0 text-sm text-[#14532d]">{new Date(h.holiday_date).toLocaleDateString('en-IN', { day: 'numeric', month: 'short', year: 'numeric' })}</b>
                                </div>
                            ))}
                        </div>
                    </div>
                )}
                {notices.data.length === 0 ? (
                    <div className="sf-card"><Empty title="No notices" sub="Silence reminders, holiday closures and timing changes from your branch will appear here." /></div>
                ) : (
                    <div className="grid gap-4 lg:grid-cols-2">
                        {notices.data.map((n: any) => (
                            <article key={n.id} className="sf-card p-6">
                                <p className="flex flex-wrap items-center gap-2">
                                    <span className="rounded-full bg-[#14532d] px-2.5 py-1 text-[10px] font-black uppercase tracking-wide text-[#fef3c7]">{n.kind}</span>
                                    {n.is_pinned && <span className="rounded-full bg-[#fef3c7] px-2.5 py-1 text-[10px] font-black uppercase text-amber-800">Pinned</span>}
                                    <span className="text-[12px] font-bold text-slate-400">{n.branch?.name} · {n.branch?.city}</span>
                                </p>
                                <h2 className="mt-3 text-lg font-black text-slate-900">{n.title}</h2>
                                <p className="mt-2 whitespace-pre-line text-sm font-medium leading-relaxed text-slate-600">{n.body}</p>
                                {(n.starts_on || n.ends_on) && (
                                    <p className="mt-3 text-[12px] font-bold text-slate-400">
                                        {n.starts_on && <>From {new Date(n.starts_on).toLocaleDateString('en-IN', { day: 'numeric', month: 'short' })}</>}
                                        {n.ends_on && <> · till {new Date(n.ends_on).toLocaleDateString('en-IN', { day: 'numeric', month: 'short' })}</>}
                                    </p>
                                )}
                            </article>
                        ))}
                    </div>
                )}
                <Pagination paginator={notices} />
            </section>
        </PublicLayout>
    );
}
