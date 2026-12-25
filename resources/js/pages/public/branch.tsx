import { FacilityChips } from '@/components/branch-card';
import PublicLayout from '@/layouts/public-layout';
import { inr } from '@/lib';
import { Head, Link, usePage } from '@inertiajs/react';
import { Armchair, BadgeCheck, Clock3, MapPin, Phone, ShieldCheck, VolumeX } from 'lucide-react';
import React from 'react';

export default function BranchDetail({ branch, plans }: any) {
    const { auth } = usePage<any>().props;
    const bookHref = `/branches/${branch.slug}/book`; // guests browse the seat map; login happens at checkout
    return (
        <PublicLayout>
            <Head title={branch.name} />
            <section className="relative overflow-hidden">
                <img src={branch.photo_url || '/images/hero-study.svg'} alt={branch.name} className="absolute inset-0 h-full w-full object-cover" />
                <div className="sf-hero-overlay absolute inset-0" />
                <div className="sf-wrap relative py-14">
                    <span className="sf-eyebrow bg-[#fef3c7] text-[#14532d]">{branch.city}</span>
                    <h1 className="mt-4 font-serif text-4xl font-black text-white sm:text-5xl">{branch.name}</h1>
                    <p className="mt-2 flex flex-wrap items-center gap-x-4 gap-y-1 text-sm font-semibold text-emerald-50/95">
                        <span className="inline-flex items-center gap-1.5"><MapPin size={15} /> {branch.address || branch.area}</span>
                        {branch.phone && <span className="inline-flex items-center gap-1.5"><Phone size={15} /> {branch.phone}</span>}
                        <span className="inline-flex items-center gap-1.5"><Clock3 size={15} /> {branch.opening_note}</span>
                    </p>
                    <div className="mt-6 flex flex-wrap gap-3">
                        <Link href={bookHref} className="sf-btn sf-btn-cream"><Armchair size={17} /> Book Seat</Link>
                        <a href="#plans" className="sf-btn border border-white/40 text-white hover:bg-white/10">See Plans & Pricing</a>
                    </div>
                </div>
            </section>

            <section className="sf-wrap grid gap-6 py-12 lg:grid-cols-3">
                <div className="space-y-6 lg:col-span-2">
                    <div className="sf-card p-6 sm:p-8">
                        <h2 className="font-serif text-2xl font-black text-[#052e16]">About this reading room</h2>
                        <p className="mt-3 text-[15px] leading-relaxed text-slate-600">{branch.description}</p>
                        <div className="mt-5"><FacilityChips facilities={branch.facilities} limit={10} /></div>
                        <div className="mt-6 grid grid-cols-3 gap-3 text-center">
                            {[['Total seats', branch.seat_count], ['Standard', branch.standard_seats], ['Premium', branch.premium_seats]].map(([l, v]: any) => (
                                <div key={l} className="rounded-2xl bg-[#f2f7f0] px-3 py-4">
                                    <p className="text-2xl font-black text-[#14532d]">{v}</p>
                                    <p className="text-[11px] font-extrabold uppercase tracking-wide text-slate-500">{l}</p>
                                </div>
                            ))}
                        </div>
                    </div>

                    <div className="sf-card scroll-mt-24 overflow-hidden" id="plans">
                        <div className="border-b border-slate-100 p-6 sm:p-8 sm:pb-5">
                            <h2 className="font-serif text-2xl font-black text-[#052e16]">Plans & pricing</h2>
                            <p className="mt-1 text-sm text-slate-500">
                                Pick a timing slot, then day / week / month. One-time admission fee {inr(branch.admission_fee)} ·
                                refundable locker deposit {inr(branch.locker_deposit)}.
                            </p>
                        </div>
                        <div className="overflow-x-auto">
                            <table className="w-full min-w-[620px] border-collapse">
                                <thead><tr className="bg-[#f2f7f0]">
                                    <th className="sf-th">Timing slot</th><th className="sf-th">Day</th><th className="sf-th">Week</th>
                                    <th className="sf-th">Month</th><th className="sf-th">Seats</th><th className="sf-th"></th>
                                </tr></thead>
                                <tbody>
                                    {plans.map((p: any) => (
                                        <tr key={p.slot.id} className="border-t border-slate-100">
                                            <td className="sf-td">
                                                <p className="font-black text-slate-900">{p.slot.name}</p>
                                                <p className="text-[12px] font-semibold text-slate-500">{p.slot.time_label}</p>
                                            </td>
                                            <td className="sf-td font-bold">{inr(p.day)}</td>
                                            <td className="sf-td font-bold">{inr(p.week)}</td>
                                            <td className="sf-td"><span className="text-[17px] font-black text-[#14532d]">{inr(p.month)}</span></td>
                                            <td className="sf-td"><span className="sf-badge bg-emerald-100 text-emerald-800">{p.seats_available} free</span></td>
                                            <td className="sf-td text-right"><Link href={`${bookHref}?slot_id=${p.slot.id}`} className="sf-btn sf-btn-primary !px-4 !py-2">Book Seat</Link></td>
                                        </tr>
                                    ))}
                                </tbody>
                            </table>
                        </div>
                        <p className="px-6 py-4 text-[13px] font-medium text-slate-500 sm:px-8">
                            Live availability for a monthly plan starting tomorrow. Pick your slot, choose your exact
                            seat on the seat map, and request admission online — or call {branch.phone || 'the branch'}.
                        </p>
                    </div>
                </div>

                <aside className="space-y-6">
                    <div className="sf-gradient rounded-[20px] p-6 text-white">
                        <p className="text-[11px] font-extrabold uppercase tracking-[.18em] text-[#fef3c7]">Monthly plans from</p>
                        <p className="mt-1 text-4xl font-black">{inr(branch.starting_monthly)}<span className="text-base font-bold text-emerald-100/80">/month</span></p>
                        <ul className="mt-4 space-y-2 text-sm font-semibold text-emerald-50/95">
                            <li className="flex gap-2"><BadgeCheck size={17} className="shrink-0 text-[#fef3c7]" /> Fixed seat in your slot</li>
                            <li className="flex gap-2"><BadgeCheck size={17} className="shrink-0 text-[#fef3c7]" /> Locker + desk light + charging</li>
                            <li className="flex gap-2"><BadgeCheck size={17} className="shrink-0 text-[#fef3c7]" /> Day, week & month options</li>
                        </ul>
                        <Link href={bookHref} className="sf-btn sf-btn-cream mt-6 w-full"><Armchair size={17} /> Book Seat</Link>
                        {!auth?.user && <p className="mt-3 text-center text-xs font-semibold text-emerald-100/80">Browse the seat map freely — login only when you request admission.</p>}
                    </div>
                    <div className="sf-card p-6">
                        <h3 className="flex items-center gap-2 font-black text-slate-900"><ShieldCheck className="text-[#14532d]" size={19} /> House rules</h3>
                        <ul className="mt-3 space-y-2.5 text-sm leading-relaxed text-slate-600">
                            <li className="flex gap-2"><VolumeX size={16} className="mt-0.5 shrink-0 text-[#14532d]" /> Complete silence inside the hall — no talking, phones on silent.</li>
                            <li>Use only your allotted seat and locker in your time slot.</li>
                            <li>Keep your desk clean; take your belongings or lock them away.</li>
                            <li>AC and drinking water are for everyone — please don’t waste.</li>
                            <li>Carry your student ID / admission receipt when asked.</li>
                        </ul>
                    </div>
                </aside>
            </section>
        </PublicLayout>
    );
}
