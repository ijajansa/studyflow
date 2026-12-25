import { Empty } from '@/components/ui';
import PublicLayout from '@/layouts/public-layout';
import { inr } from '@/lib';
import { Head, Link, router } from '@inertiajs/react';
import { Armchair, MapPin, Tags } from 'lucide-react';
import React from 'react';

export default function PlansPricing({ branches, cities, filters }: any) {
    const apply = (city?: string) => router.get('/plans-pricing', city ? { city } : {}, { preserveState: true, preserveScroll: true });
    return (
        <PublicLayout>
            <Head title="Plans & Pricing" />
            <section className="sf-gradient">
                <div className="sf-wrap py-12">
                    <p className="sf-eyebrow bg-white/10 text-[#fef3c7]"><Tags size={13} /> Plans & Pricing</p>
                    <h1 className="mt-3 font-serif text-4xl font-black text-white sm:text-5xl">Pick your slot, pay by day, week or month</h1>
                    <p className="mt-2 max-w-2xl text-sm text-emerald-100/90">
                        Morning, day, evening, night and 24-hour timing slots at every branch. Same seat can serve
                        different students in different slots — prices below are live from each branch.
                    </p>
                </div>
            </section>
            <section className="sf-wrap py-10">
                <div className="no-scrollbar -mx-4 flex gap-2 overflow-x-auto px-4 pb-1 sm:mx-0 sm:px-0">
                    <button onClick={() => apply()}
                        className={`sf-chip ${!filters.city ? 'bg-[#14532d] text-[#fef3c7]' : 'bg-white text-[#14532d] ring-1 ring-[#14532d]/20 hover:ring-[#14532d]'}`}>All cities</button>
                    {cities.map((c: string) => (
                        <button key={c} onClick={() => apply(c)}
                            className={`sf-chip ${filters.city === c ? 'bg-[#14532d] text-[#fef3c7]' : 'bg-white text-[#14532d] ring-1 ring-[#14532d]/20 hover:ring-[#14532d]'}`}>{c}</button>
                    ))}
                </div>

                {branches.length === 0 ? (
                    <div className="sf-card mt-6"><Empty title="No branches found" sub="Try another city — new branches are opening soon." /></div>
                ) : branches.map((branch: any) => (
                    <div key={branch.id} className="sf-card mt-6 overflow-hidden">
                        <div className="flex flex-wrap items-start justify-between gap-3 border-b border-slate-100 p-6 sm:p-8 sm:pb-5">
                            <div>
                                <h2 className="font-serif text-2xl font-black text-[#052e16]">{branch.name}</h2>
                                <p className="mt-1 flex items-center gap-1.5 text-sm font-semibold text-slate-500">
                                    <MapPin size={14} /> {branch.area ? `${branch.area}, ` : ''}{branch.city} · {branch.seat_count} seats
                                </p>
                                <p className="mt-1 text-sm text-slate-500">
                                    One-time admission fee {inr(branch.admission_fee)} · refundable locker deposit {inr(branch.locker_deposit)}
                                </p>
                            </div>
                            <Link href={`/branches/${branch.slug}`} className="sf-btn sf-btn-outline !px-4 !py-2.5">View Branch</Link>
                        </div>
                        <div className="overflow-x-auto">
                            <table className="w-full min-w-[620px] border-collapse">
                                <thead><tr className="bg-[#f2f7f0]">
                                    <th className="sf-th">Timing slot</th><th className="sf-th">Day</th><th className="sf-th">Week</th>
                                    <th className="sf-th">Month</th><th className="sf-th">Seats</th><th className="sf-th"></th>
                                </tr></thead>
                                <tbody>
                                    {branch.plans.map((p: any) => (
                                        <tr key={p.slot.id} className="border-t border-slate-100">
                                            <td className="sf-td">
                                                <p className="font-black text-slate-900">{p.slot.name}</p>
                                                <p className="text-[12px] font-semibold text-slate-500">{p.slot.time_label}</p>
                                            </td>
                                            <td className="sf-td font-bold">{inr(p.day)}</td>
                                            <td className="sf-td font-bold">{inr(p.week)}</td>
                                            <td className="sf-td"><span className="text-[17px] font-black text-[#14532d]">{inr(p.month)}</span></td>
                                            <td className="sf-td"><span className="sf-badge bg-emerald-100 text-emerald-800">{p.seats_available} free</span></td>
                                            <td className="sf-td text-right">
                                                <Link href={`/branches/${branch.slug}/book?slot_id=${p.slot.id}`} className="sf-btn sf-btn-primary !px-4 !py-2">
                                                    <Armchair size={15} /> Book Seat
                                                </Link>
                                            </td>
                                        </tr>
                                    ))}
                                </tbody>
                            </table>
                        </div>
                    </div>
                ))}
                <p className="mt-8 text-center text-sm font-semibold text-slate-500">
                    Seat availability shown for a monthly plan starting tomorrow. Login is needed only when you request admission.
                </p>
            </section>
        </PublicLayout>
    );
}
