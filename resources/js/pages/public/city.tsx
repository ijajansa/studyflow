import BranchCard from '@/components/branch-card';
import PublicLayout from '@/layouts/public-layout';
import { Head, Link } from '@inertiajs/react';
import { Armchair, Clock3, MapPin, QrCode, Timer, VolumeX } from 'lucide-react';
import React from 'react';

export default function City({ city, branches, cities, slots }: any) {
    const slug = (c: string) => c.toLowerCase().replaceAll(' ', '-');
    return (
        <PublicLayout>
            <Head title={`Study Library in ${city} — Reading Room Seats`}>
                <meta name="description" content={`Silent study libraries in ${city}: your own seat, locker, desk light, charging, AC and drinking water. Morning, day, evening, night and 24-hour plans by day, week or month.`} />
            </Head>
            <section className="sf-gradient relative overflow-hidden">
                <div className="sf-wrap relative py-16 sm:py-20">
                    <p className="sf-eyebrow bg-white/10 text-[#fef3c7]"><MapPin size={13} /> Study library · {city}</p>
                    <h1 className="mt-4 max-w-3xl font-serif text-4xl font-black leading-tight text-white sm:text-5xl">
                        A silent seat in {city},<br />reserved only for you.
                    </h1>
                    <p className="mt-4 max-w-2xl text-[15px] font-medium leading-relaxed text-emerald-100/85">
                        {branches.length} reading room{branches.length === 1 ? '' : 's'} in {city} with personal locker, desk light,
                        charging port, AC and drinking water. Book by the day, week or month — morning to 24 hours,
                        QR check-in, study-hours tracking and renewal reminders included.
                    </p>
                    <div className="mt-7 flex flex-wrap gap-2.5">
                        {slots.map((s: any) => (
                            <span key={s.id} className="inline-flex items-center gap-1.5 rounded-full bg-white/10 px-4 py-2 text-sm font-extrabold text-white ring-1 ring-white/20">
                                <Clock3 size={14} className="text-[#fef3c7]" /> {s.name} · {s.time_label}
                            </span>
                        ))}
                    </div>
                </div>
            </section>

            <section className="sf-wrap py-14">
                <h2 className="font-serif text-3xl font-black text-[#052e16]">Reading rooms in {city}</h2>
                <div className="mt-7 grid gap-5 sm:grid-cols-2 lg:grid-cols-3">
                    {branches.map((b: any) => <BranchCard key={b.id} branch={b} />)}
                </div>

                <div className="mt-12 grid gap-4 sm:grid-cols-3">
                    {[
                        [VolumeX, 'Complete silence', 'No calls, no group discussion inside. Your focus is protected by house rules and notices.'],
                        [QrCode, 'QR check-in', 'Scan at the door, seat is yours. Breaks excluded, study hours and streak tracked automatically.'],
                        [Timer, 'Same seat, your slot', 'Morning, day, evening, night or 24 hours — pay only for the timing you actually study.'],
                    ].map(([Icon, title, body]: any) => (
                        <div key={title} className="sf-card p-6">
                            <span className="grid h-11 w-11 place-items-center rounded-2xl bg-[#14532d] text-[#fef3c7]"><Icon size={20} /></span>
                            <h3 className="mt-3 font-black text-slate-900">{title}</h3>
                            <p className="mt-1 text-sm font-medium leading-relaxed text-slate-600">{body}</p>
                        </div>
                    ))}
                </div>

                <div className="mt-12">
                    <h2 className="font-serif text-2xl font-black text-[#052e16]">StudyFlow in other cities</h2>
                    <div className="mt-4 flex flex-wrap gap-2.5">
                        {cities.map((c: string) => (
                            <Link key={c} href={`/study-library/${slug(c)}`}
                                className={`sf-chip ${c === city ? 'bg-[#14532d] text-[#fef3c7]' : 'bg-white text-[#14532d] ring-1 ring-[#14532d]/20 hover:bg-[#f2f7f0]'}`}>
                                <Armchair size={14} /> {c}
                            </Link>
                        ))}
                    </div>
                </div>
            </section>
        </PublicLayout>
    );
}
