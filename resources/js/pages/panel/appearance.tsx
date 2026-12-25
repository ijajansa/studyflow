import PanelLayout from '@/layouts/panel-layout';
import { THEMES } from '@/themes';
import { Head, router } from '@inertiajs/react';
import { Armchair, Check, LayoutDashboard, Palette, RotateCcw, Users } from 'lucide-react';
import React, { useState } from 'react';

export default function Appearance({ current, role }: any) {
    const [preview, setPreview] = useState(current);
    const theme = THEMES.find((t) => t.key === preview) ?? THEMES[0];
    return (
        <PanelLayout title="Appearance" sub={`Your dashboard theme — saved for your ${role} login only`}>
            <Head title="Appearance" />
            <div className="grid items-start gap-5 xl:grid-cols-[1fr_420px]">
                <div className="rounded-3xl border border-slate-200 bg-white p-6">
                    <h2 className="flex items-center gap-2 font-black text-slate-900"><Palette size={18} className="text-[#14532d]" /> Choose a theme</h2>
                    <p className="mt-1 text-sm font-medium text-slate-500">
                        Click to preview, then apply. Every manager, owner and superadmin has their own saved theme —
                        changing yours does not affect anyone else.
                    </p>
                    <div className="mt-5 grid gap-3 sm:grid-cols-2">
                        {THEMES.map((t) => (
                            <button key={t.key} onClick={() => setPreview(t.key)}
                                className={`overflow-hidden rounded-3xl text-left ring-2 transition hover:-translate-y-0.5 ${preview === t.key ? 'ring-[#14532d]' : 'ring-slate-200'}`}>
                                <span className="block p-5 text-white" style={{ background: t.gradient }}>
                                    <span className="flex items-center justify-between">
                                        <b>{t.label}</b>
                                        {current === t.key && <span className="inline-flex items-center gap-1 rounded-full px-2.5 py-1 text-[10px] font-black uppercase" style={{ background: t.cream, color: t.accent }}><Check size={11} /> Applied</span>}
                                    </span>
                                    <span className="mt-4 inline-flex items-center gap-2 rounded-full px-4 py-2 text-sm font-extrabold" style={{ background: t.cream, color: t.accent }}>
                                        <Armchair size={15} /> Book Seat
                                    </span>
                                </span>
                                <span className="flex h-7">
                                    <span className="flex-1" style={{ background: t.accent }} />
                                    <span className="flex-1" style={{ background: t.cream }} />
                                    <span className="flex-1" style={{ background: t.soft }} />
                                    <span className="flex-1 bg-white" />
                                </span>
                            </button>
                        ))}
                    </div>
                    <div className="mt-6 flex flex-wrap gap-2.5">
                        <button disabled={preview === current}
                            onClick={() => router.post('/panel/appearance', { theme: preview })}
                            className="sf-pbtn sf-pbtn-primary disabled:opacity-50">
                            <Check size={16} /> Apply {theme.label}
                        </button>
                        <button onClick={() => { setPreview('deep-green'); router.post('/panel/appearance/reset'); }}
                            className="sf-pbtn sf-pbtn-ghost"><RotateCcw size={16} /> Reset to Deep Green</button>
                    </div>
                </div>

                {/* Live preview */}
                <div className="overflow-hidden rounded-3xl border border-slate-200 bg-white shadow-xl">
                    <p className="bg-slate-50 px-5 py-3 text-[11px] font-extrabold uppercase tracking-[.16em] text-slate-500">Live preview</p>
                    <div className="flex">
                        <div className="w-44 shrink-0 p-4 text-white" style={{ background: theme.gradient }}>
                            <p className="flex items-center gap-2 font-black">
                                <span className="grid h-8 w-8 place-items-center rounded-xl" style={{ background: theme.cream, color: theme.accent }}><Armchair size={16} /></span>
                                StudyFlow
                            </p>
                            <p className="mt-1 text-[10px] font-extrabold uppercase tracking-[.16em] opacity-80">{role}</p>
                            <div className="mt-5 space-y-1.5 text-sm font-semibold">
                                <p className="flex items-center gap-2 rounded-xl px-3 py-2" style={{ background: theme.cream, color: theme.accent, fontWeight: 800 }}>
                                    <LayoutDashboard size={15} /> Dashboard</p>
                                <p className="flex items-center gap-2 rounded-xl px-3 py-2 opacity-85"><Users size={15} /> Members</p>
                                <p className="flex items-center gap-2 rounded-xl px-3 py-2 opacity-85"><Armchair size={15} /> Seat Map</p>
                            </div>
                            <button className="mt-8 w-full rounded-xl py-2 text-sm font-extrabold" style={{ background: theme.cream, color: theme.accent }}>Logout</button>
                        </div>
                        <div className="min-w-0 flex-1 bg-[#f6f8f3] p-5">
                            <p className="font-black text-slate-900">Dashboard</p>
                            <p className="text-[12px] font-semibold text-slate-500">Present now · collections · expiring</p>
                            <div className="mt-4 grid grid-cols-2 gap-3">
                                {[['Present now', '18'], ['Active members', '42'], ['Collection', '₹9,950'], ['Expiring', '3']].map(([l, v]) => (
                                    <div key={l} className="rounded-2xl bg-white p-4 ring-1 ring-slate-200">
                                        <p className="text-xl font-black" style={{ color: theme.accent }}>{v}</p>
                                        <p className="text-[10px] font-extrabold uppercase tracking-wide text-slate-500">{l}</p>
                                    </div>
                                ))}
                            </div>
                            <span className="mt-4 inline-block rounded-full px-4 py-2 text-sm font-extrabold text-white" style={{ background: theme.gradient }}>
                                New Admission
                            </span>
                        </div>
                    </div>
                </div>
            </div>
        </PanelLayout>
    );
}
