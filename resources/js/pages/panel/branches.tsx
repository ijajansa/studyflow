import { FacilityChips } from '@/components/branch-card';
import { badgeCls, Empty, Pagination } from '@/components/ui';
import PanelLayout from '@/layouts/panel-layout';
import { inr } from '@/lib';
import { Head, Link, router } from '@inertiajs/react';
import { Armchair, ExternalLink, LayoutGrid, Pencil, Plus, Power, Search, Tags } from 'lucide-react';
import React, { useState } from 'react';

export default function Branches({ branches, cities, filters, canManage }: any) {
    const [search, setSearch] = useState(filters.search ?? '');
    const apply = (p: any) => router.get('/panel/branches', { search: search || undefined, ...p }, { preserveState: true, preserveScroll: true });
    return (
        <PanelLayout title="Branches" sub="Your study library branches — 50–60 seats each"
            actions={canManage && <Link href="/panel/branches/create" className="sf-pbtn sf-pbtn-primary"><Plus size={16} /> Add Branch</Link>}>
            <Head title="Branches" />
            <div className="rounded-3xl border border-slate-200 bg-white p-5">
                <div className="flex flex-wrap gap-2">
                    <div className="relative min-w-[220px] flex-1 sm:max-w-sm">
                        <Search size={16} className="absolute left-3 top-1/2 -translate-y-1/2 text-slate-400" />
                        <input value={search} onChange={(e) => setSearch(e.target.value)} onKeyDown={(e) => e.key === 'Enter' && apply({ city: filters.city, status: filters.status })}
                            placeholder="Search branch, area, city…" className="sf-input !pl-9" />
                    </div>
                    <select value={filters.city ?? ''} onChange={(e) => apply({ city: e.target.value || undefined, status: filters.status })} className="sf-input !w-auto">
                        <option value="">All cities</option>
                        {cities.map((c: string) => <option key={c} value={c}>{c}</option>)}
                    </select>
                    <select value={filters.status ?? ''} onChange={(e) => apply({ city: filters.city, status: e.target.value || undefined })} className="sf-input !w-auto">
                        <option value="">All status</option><option value="active">Active</option><option value="inactive">Inactive</option>
                    </select>
                    <button onClick={() => apply({ city: filters.city, status: filters.status })} className="sf-pbtn sf-pbtn-ghost">Search</button>
                </div>
                <div className="sf-table-wrap mt-4">
                    <table className="sf-table">
                        <thead><tr><th className="sf-th">Branch</th><th className="sf-th">Seats</th><th className="sf-th">Facilities</th><th className="sf-th">Rent / month</th><th className="sf-th">Status</th><th className="sf-th text-right">Actions</th></tr></thead>
                        <tbody>
                            {branches.data.map((b: any) => (
                                <tr key={b.id}>
                                    <td className="sf-td">
                                        <div className="flex items-center gap-3">
                                            <img src={b.photo_url || '/images/hero-study.svg'} alt="" className="h-11 w-16 shrink-0 rounded-lg object-cover" />
                                            <div>
                                                <p className="font-black text-slate-900">{b.name}</p>
                                                <p className="text-[13px] text-slate-500">{b.area} · {b.city}{b.owner ? ` · ${b.owner.name}` : ''}</p>
                                            </div>
                                        </div>
                                    </td>
                                    <td className="sf-td"><span className="font-black text-[#14532d]">{b.active_seats_count}</span> active / {b.seats_count}</td>
                                    <td className="sf-td"><FacilityChips facilities={b.facilities} limit={3} /></td>
                                    <td className="sf-td font-semibold">{inr(b.monthly_rent)}</td>
                                    <td className="sf-td"><span className={`sf-badge ${badgeCls(b.is_active ? 'active' : 'inactive')}`}>{b.is_active ? 'Active' : 'Inactive'}</span></td>
                                    <td className="sf-td">
                                        <div className="flex flex-wrap justify-end gap-1.5">
                                            <Link href={`/panel/seat-map?branch_id=${b.id}`} title="Seat map" className="sf-pbtn sf-pbtn-ghost !px-2.5 !py-2"><LayoutGrid size={14} /></Link>
                                            <Link href={`/panel/seats?branch_id=${b.id}`} title="Seats" className="sf-pbtn sf-pbtn-ghost !px-2.5 !py-2"><Armchair size={14} /></Link>
                                            <Link href={`/panel/pricing?branch_id=${b.id}`} title="Pricing" className="sf-pbtn sf-pbtn-ghost !px-2.5 !py-2"><Tags size={14} /></Link>
                                            <a href={`/branches/${b.slug}`} target="_blank" title="Public page" className="sf-pbtn sf-pbtn-ghost !px-2.5 !py-2"><ExternalLink size={14} /></a>
                                            {canManage && <>
                                                <Link href={`/panel/branches/${b.id}/edit`} className="sf-pbtn sf-pbtn-ghost !px-3 !py-2"><Pencil size={14} /> Edit</Link>
                                                <button onClick={() => router.post(`/panel/branches/${b.id}/toggle`, {}, { preserveScroll: true })}
                                                    className={`sf-pbtn !px-3 !py-2 ${b.is_active ? 'sf-pbtn-danger' : 'sf-pbtn-ghost'}`}><Power size={14} /> {b.is_active ? 'Deactivate' : 'Activate'}</button>
                                            </>}
                                        </div>
                                    </td>
                                </tr>
                            ))}
                        </tbody>
                    </table>
                    {branches.data.length === 0 && <Empty title="No branches found" sub="Create a branch, generate its 50–60 seats, then set slot pricing." />}
                </div>
                <Pagination paginator={branches} />
            </div>
        </PanelLayout>
    );
}
