import PanelLayout from '@/layouts/panel-layout';
import { Head, router } from '@inertiajs/react';
import { BellRing, Cake, CalendarClock, Play, Sparkles, TriangleAlert, Wallet } from 'lucide-react';
import React, { useState } from 'react';

const toggles: any[] = [
    ['auto_daily_summary', 'Daily owner summary', 'Collection, occupancy, expiring, dues — every morning', BellRing],
    ['auto_dues_reminder', 'Dues reminders', 'Weekly reminder to students with pending fees', Wallet],
    ['auto_absent_alert', 'Absent 7+ days alert', 'Owner/manager alerted when a member stops coming', TriangleAlert],
    ['auto_vacancy_alert', 'Seat vacancy alert', 'Weekly alert below 60% seat allocation', CalendarClock],
    ['auto_birthday_wish', 'Birthday wishes', 'Automatic wish to students on their birthday', Cake],
];

export default function Automations({ branches, runs, jobs }: any) {
    const [branchId, setBranchId] = useState(branches[0]?.id ?? '');
    const branch = branches.find((b: any) => b.id === Number(branchId)) ?? branches[0];
    const [state, setState] = useState<any>({});
    const value = (key: string) => state[`${branch?.id}:${key}`] ?? branch?.[key] ?? true;
    const save = () => {
        const payload: any = {};
        toggles.forEach(([key]) => payload[key] = !!value(key));
        router.post(`/panel/automations/branches/${branch.id}`, payload, { preserveScroll: true });
    };
    return (
        <PanelLayout title="Automations" sub="Reminders, summaries and alerts that run themselves — scheduler cron required">
            <Head title="Automations" />
            <div className="grid items-start gap-5 xl:grid-cols-2">
                <div className="rounded-3xl border border-slate-200 bg-white p-6">
                    <h2 className="flex items-center gap-2 font-black text-slate-900"><Sparkles size={18} className="text-[#14532d]" /> Branch automation switches</h2>
                    {branches.length > 1 && (
                        <select className="sf-input mt-4 font-bold" value={branchId} onChange={(e) => setBranchId(e.target.value)}>
                            {branches.map((b: any) => <option key={b.id} value={b.id}>{b.name} · {b.city}</option>)}
                        </select>
                    )}
                    <div className="mt-5 space-y-3">
                        {toggles.map(([key, label, sub, Icon]) => (
                            <label key={key} className="flex cursor-pointer items-center gap-4 rounded-2xl bg-[#f6f8f3] px-5 py-4">
                                <span className="grid h-11 w-11 shrink-0 place-items-center rounded-2xl bg-[#14532d] text-[#fef3c7]"><Icon size={19} /></span>
                                <span className="min-w-0 flex-1">
                                    <b className="block text-slate-900">{label}</b>
                                    <span className="text-[13px] font-medium text-slate-500">{sub}</span>
                                </span>
                                <input type="checkbox" checked={!!value(key)} className="h-5 w-5 shrink-0 accent-[#14532d]"
                                    onChange={(e) => setState({ ...state, [`${branch.id}:${key}`]: e.target.checked })} />
                            </label>
                        ))}
                    </div>
                    <button onClick={save} className="sf-pbtn sf-pbtn-primary mt-5 w-full">Save Switches for {branch?.name}</button>
                    <p className="mt-4 rounded-2xl bg-[#fffbeb] px-4 py-3 text-[13px] font-semibold text-amber-900">
                        Always on: renewal reminders 7/3/1 days, grace-period seat hold then release + waiting-list notify,
                        late-fee auto-apply, holiday membership extension (when chosen), recurring expenses, nightly backup.
                    </p>
                </div>

                <div className="space-y-5">
                    <div className="rounded-3xl border border-slate-200 bg-white p-6">
                        <h2 className="font-black text-slate-900">Scheduled jobs</h2>
                        <div className="mt-4 space-y-3">
                            {jobs.map((j: any) => (
                                <div key={j.key} className="flex flex-wrap items-center gap-3 rounded-2xl bg-[#f6f8f3] px-5 py-4">
                                    <div className="min-w-0 flex-1">
                                        <b className="block text-sm text-slate-900">{j.label}</b>
                                        <span className="text-[12px] font-extrabold uppercase tracking-wide text-[#14532d]">{j.schedule}</span>
                                    </div>
                                    <button onClick={() => router.post('/panel/automations/run', { job: j.key, branch_id: branch?.id }, { preserveScroll: true })}
                                        className="sf-pbtn sf-pbtn-ghost !px-3.5 !py-2"><Play size={15} /> Run now</button>
                                </div>
                            ))}
                        </div>
                        <p className="mt-4 text-[13px] font-medium text-slate-500">
                            Server cron (one line): <code className="rounded bg-slate-100 px-2 py-0.5 font-mono text-[12px]">* * * * * php artisan schedule:run</code>
                        </p>
                    </div>
                    <div className="rounded-3xl border border-slate-200 bg-white p-6">
                        <h2 className="font-black text-slate-900">Recent automation runs</h2>
                        {runs.length === 0 ? <p className="mt-3 text-sm font-semibold text-slate-500">No runs recorded yet — they appear after the first scheduled run.</p> : (
                            <div className="mt-3 space-y-2">
                                {runs.map((r: any) => (
                                    <p key={r.id} className="flex flex-wrap justify-between gap-2 rounded-xl bg-[#f6f8f3] px-4 py-2.5 text-sm">
                                        <b className="capitalize text-slate-900">{r.kind.replaceAll('_', ' ')}</b>
                                        <span className="font-semibold text-slate-500">{new Date(r.run_date).toLocaleDateString('en-IN', { day: 'numeric', month: 'short' })}{r.summary ? ` · ${r.summary}` : ''}</span>
                                    </p>
                                ))}
                            </div>
                        )}
                    </div>
                </div>
            </div>
        </PanelLayout>
    );
}
