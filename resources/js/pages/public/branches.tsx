import BranchCard from '@/components/branch-card';
import { Empty, Pagination } from '@/components/ui';
import PublicLayout from '@/layouts/public-layout';
import { Head, Link, router } from '@inertiajs/react';
import { MapPin, Search } from 'lucide-react';
import React, { useState } from 'react';

export default function Branches({ branches, cities, filters }: any) {
    const [search, setSearch] = useState(filters.search ?? '');
    const apply = (params: any) => router.get('/branches', params, { preserveState: true, preserveScroll: true });
    return (
        <PublicLayout>
            <Head title="Branches" />
            <section className="sf-gradient">
                <div className="sf-wrap py-12">
                    <p className="sf-eyebrow bg-white/10 text-[#fef3c7]"><MapPin size={13} /> Study libraries</p>
                    <h1 className="mt-3 font-serif text-4xl font-black text-white sm:text-5xl">Choose your branch</h1>
                    <p className="mt-2 max-w-2xl text-sm text-emerald-100/90">Every branch follows the same calm model — 50–60 seats, locker, desk light, charging, AC, water and complete silence.</p>
                    <div className="mt-6 flex max-w-xl items-center gap-2 rounded-full bg-white p-1.5 shadow-xl">
                        <Search size={18} className="ml-2 shrink-0 text-[#14532d]" />
                        <input value={search} onChange={(e) => setSearch(e.target.value)}
                            onKeyDown={(e) => e.key === 'Enter' && apply({ search: search || undefined, city: filters.city || undefined })}
                            placeholder="Search by branch, area or city…" className="w-full bg-transparent py-2 text-sm font-semibold outline-none placeholder:text-slate-400" />
                        <button onClick={() => apply({ search: search || undefined, city: filters.city || undefined })} className="sf-btn sf-btn-primary shrink-0 !px-5 !py-2.5">Search</button>
                    </div>
                </div>
            </section>
            <section className="sf-wrap py-10">
                <div className="no-scrollbar -mx-4 flex gap-2 overflow-x-auto px-4 pb-1 sm:mx-0 sm:px-0">
                    <button onClick={() => apply({ search: filters.search || undefined })}
                        className={`sf-chip ${!filters.city ? 'bg-[#14532d] text-[#fef3c7]' : 'bg-white text-[#14532d] ring-1 ring-[#14532d]/20 hover:ring-[#14532d]'}`}>All cities</button>
                    {cities.map((c: string) => (
                        <button key={c} onClick={() => apply({ city: c, search: filters.search || undefined })}
                            className={`sf-chip ${filters.city === c ? 'bg-[#14532d] text-[#fef3c7]' : 'bg-white text-[#14532d] ring-1 ring-[#14532d]/20 hover:ring-[#14532d]'}`}>{c}</button>
                    ))}
                </div>
                {branches.data.length === 0 ? (
                    <div className="sf-card mt-6"><Empty title="No branches found" sub="Try another city or clear your search — new branches are opening soon." /></div>
                ) : (
                    <div className="mt-6 grid gap-5 sm:grid-cols-2 lg:grid-cols-3">
                        {branches.data.map((b: any) => <BranchCard key={b.id} branch={b} />)}
                    </div>
                )}
                <Pagination paginator={branches} />
                <p className="mt-8 text-center text-sm font-semibold text-slate-500">
                    Can’t find your city? <Link href="/register" className="font-extrabold text-[#14532d] underline">Create an account</Link> and we’ll keep you posted as new branches open.
                </p>
            </section>
        </PublicLayout>
    );
}
