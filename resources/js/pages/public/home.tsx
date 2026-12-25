import BranchCard from '@/components/branch-card';
import PublicLayout from '@/layouts/public-layout';
import { Head, Link, router } from '@inertiajs/react';
import { Armchair, BatteryCharging, BookOpen, Clock3, LampDesk, Lock, MapPin, Moon, Search, Snowflake, Sun, Sunrise, Sunset, VolumeX } from 'lucide-react';
import React, { useState } from 'react';

const slotIcons: Record<string, any> = { Morning: Sunrise, Day: Sun, Evening: Sunset, Night: Moon, '24 Hours': Clock3 };

export default function Home({ branches, cities, slots, stats }: any) {
    const [city, setCity] = useState('');
    const [search, setSearch] = useState('');
    const go = () => router.get('/branches', { city: city || undefined, search: search || undefined });
    return (
        <PublicLayout>
            <Head title="Study Library & Reading Rooms" />
            {/* Hero */}
            <section className="relative overflow-hidden">
                <img src="/images/hero-study.svg" alt="Calm study hall with personal seats and desk lamps" className="absolute inset-0 h-full w-full object-cover" />
                <div className="sf-hero-overlay absolute inset-0" />
                <div className="sf-wrap relative py-16 sm:py-24">
                    <span className="sf-eyebrow bg-[#fef3c7] text-[#14532d]"><VolumeX size={13} /> Complete silence · AC · Drinking water</span>
                    <h1 className="mt-5 max-w-3xl font-serif text-[42px] font-black leading-[1.04] text-white sm:text-6xl">
                        Your seat. Your silence.<br /><span className="text-[#fef3c7]">Your success.</span>
                    </h1>
                    <p className="mt-5 max-w-2xl text-[15px] leading-relaxed text-emerald-50/90 sm:text-lg">
                        A personal study seat with locker, desk, light and charging port — in a calm reading room near you.
                        Morning, day, evening, night or full 24 hours. Pay by the day, week or month.
                    </p>
                    <div className="mt-8 flex max-w-2xl flex-col gap-2 rounded-3xl bg-white p-2 shadow-2xl sm:flex-row sm:rounded-full">
                        <label className="flex flex-1 items-center gap-2 px-3">
                            <MapPin size={18} className="shrink-0 text-[#14532d]" />
                            <select value={city} onChange={(e) => setCity(e.target.value)} className="w-full bg-transparent py-2.5 text-sm font-bold text-slate-800 outline-none">
                                <option value="">All cities</option>
                                {cities.map((c: string) => <option key={c} value={c}>{c}</option>)}
                            </select>
                        </label>
                        <label className="flex flex-1 items-center gap-2 border-t border-slate-100 px-3 sm:border-l sm:border-t-0">
                            <Search size={18} className="shrink-0 text-[#14532d]" />
                            <input value={search} onChange={(e) => setSearch(e.target.value)} onKeyDown={(e) => e.key === 'Enter' && go()}
                                placeholder="Search area or branch…" className="w-full bg-transparent py-2.5 text-sm font-semibold text-slate-800 outline-none placeholder:text-slate-400" />
                        </label>
                        <button onClick={go} className="sf-btn sf-btn-primary shrink-0">Find My Seat</button>
                    </div>
                    <div className="mt-8 flex flex-wrap gap-6 text-white">
                        {[['Branches', stats.branches], ['Study seats', stats.seats], ['Cities', stats.cities]].map(([label, value]: any) => (
                            <div key={label}><p className="text-3xl font-black text-[#fef3c7]">{value}</p><p className="text-xs font-extrabold uppercase tracking-widest text-emerald-100/80">{label}</p></div>
                        ))}
                    </div>
                </div>
            </section>

            {/* Seat promise */}
            <section className="sf-wrap py-14">
                <p className="sf-eyebrow bg-[#e2efe0] text-[#14532d]">Every seat includes</p>
                <h2 className="mt-3 font-serif text-3xl font-black text-[#052e16] sm:text-4xl">Built only for deep study</h2>
                <div className="mt-8 grid gap-4 sm:grid-cols-2 lg:grid-cols-3">
                    {[
                        [Armchair, 'Your fixed seat', '50–60 seats per branch. The same seat is yours in your time slot, every day.'],
                        [Lock, 'Personal locker', 'Keep your books and notes safely in your own locker with a refundable deposit.'],
                        [LampDesk, 'Desk + light + stool', 'A proper study desk, comfortable stool and your own desk light.'],
                        [BatteryCharging, 'Charging port', 'Charge your phone or laptop right at your seat while you study.'],
                        [Snowflake, 'AC + drinking water', 'Air-conditioned hall and clean drinking water, all day and night.'],
                        [VolumeX, 'Complete silence', 'No talking inside the hall. Only you, your books and your goal.'],
                    ].map(([Icon, title, sub]: any) => (
                        <div key={title} className="sf-card sf-card-hover p-6">
                            <span className="grid h-12 w-12 place-items-center rounded-2xl bg-[#14532d] text-[#fef3c7]"><Icon size={22} /></span>
                            <h3 className="mt-4 font-black text-slate-900">{title}</h3>
                            <p className="mt-1 text-sm leading-relaxed text-slate-500">{sub}</p>
                        </div>
                    ))}
                </div>
            </section>

            {/* Timing slots */}
            <section className="bg-[#14532d] py-14">
                <div className="sf-wrap">
                    <p className="sf-eyebrow bg-white/10 text-[#fef3c7]">Timing slots</p>
                    <h2 className="mt-3 font-serif text-3xl font-black text-white sm:text-4xl">Study when your mind works best</h2>
                    <p className="mt-2 max-w-2xl text-sm leading-relaxed text-emerald-100/85">
                        The same seat serves different students in different slots — a morning student, a day student and a
                        night student can all use one seat without ever disturbing each other.
                    </p>
                    <div className="mt-8 grid gap-4 sm:grid-cols-2 lg:grid-cols-5">
                        {slots.map((s: any) => {
                            const Icon = slotIcons[s.name] ?? Clock3;
                            return (
                                <div key={s.id} className="rounded-3xl bg-white/8 p-5 ring-1 ring-white/15 backdrop-blur">
                                    <Icon className="text-[#fef3c7]" size={26} />
                                    <h3 className="mt-3 font-black text-white">{s.name}</h3>
                                    <p className="mt-1 text-[13px] font-semibold text-emerald-100/85">{s.time_label}</p>
                                </div>
                            );
                        })}
                    </div>
                    <p className="mt-6 text-sm font-semibold text-[#fef3c7]">Day pass, weekly and monthly plans for every slot — see exact pricing on each branch page.</p>
                </div>
            </section>

            {/* Branches */}
            <section className="sf-wrap py-14">
                <div className="flex flex-wrap items-end justify-between gap-4">
                    <div>
                        <p className="sf-eyebrow bg-[#e2efe0] text-[#14532d]">Our branches</p>
                        <h2 className="mt-3 font-serif text-3xl font-black text-[#052e16] sm:text-4xl">Find a reading room near you</h2>
                    </div>
                    <Link href="/branches" className="sf-btn sf-btn-outline">View all branches</Link>
                </div>
                <div className="mt-8 grid gap-5 sm:grid-cols-2 lg:grid-cols-3">
                    {branches.map((b: any) => <BranchCard key={b.id} branch={b} />)}
                </div>
            </section>

            {/* CTA */}
            <section className="sf-wrap pb-14">
                <div className="sf-card grid gap-6 p-8 sm:grid-cols-3">
                    {[['QR check-in & study hours', 'Scan at the door, breaks excluded, streak and daily hours tracked for every student.'],
                      ['Renewal & dues reminders', 'Automatic 7/3/1-day renewal alerts, grace-period seat hold and waiting-list notify.'],
                      ['Notices, holidays & feedback', 'Silence rules, holiday extension and complaint tracking — branch and student stay in sync.']]
                        .map(([title, body]) => (
                            <div key={title}>
                                <h3 className="font-black text-[#14532d]">{title}</h3>
                                <p className="mt-1.5 text-sm font-medium leading-relaxed text-slate-600">{body}</p>
                            </div>
                        ))}
                </div>
            </section>

            <section className="sf-wrap pb-16">
                <div className="sf-gradient relative overflow-hidden rounded-[28px] px-6 py-12 text-center sm:px-12">
                    <BookOpen className="mx-auto text-[#fef3c7]" size={36} />
                    <h2 className="mx-auto mt-4 max-w-2xl font-serif text-3xl font-black text-white sm:text-4xl">Exams don’t wait. Neither should your seat.</h2>
                    <p className="mx-auto mt-3 max-w-xl text-sm leading-relaxed text-emerald-100/90">
                        Create your free student account, pick your branch and slot, and walk in ready to study.
                    </p>
                    <div className="mt-7 flex flex-wrap justify-center gap-3">
                        <Link href="/register" className="sf-btn sf-btn-cream">Create Student Account</Link>
                        <Link href="/branches" className="sf-btn border border-white/40 text-white hover:bg-white/10">Browse Branches</Link>
                    </div>
                </div>
            </section>
        </PublicLayout>
    );
}
