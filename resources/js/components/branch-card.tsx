import { inr } from '@/lib';
import { Link } from '@inertiajs/react';
import { Armchair, MapPin, Snowflake, VolumeX, Wifi, Zap } from 'lucide-react';
import React from 'react';

export const facilityMeta: Record<string, any> = {
    'Air conditioning': Snowflake, 'Drinking water': '💧', 'Personal locker': '🔐',
    'Charging port': Zap, 'Complete silence': VolumeX, 'WiFi': Wifi, 'CCTV': '📹',
};

export function FacilityChips({ facilities, limit = 5 }: { facilities: string[]; limit?: number }) {
    return (
        <div className="flex flex-wrap gap-1.5">
            {facilities.slice(0, limit).map((f) => {
                const Icon = facilityMeta[f];
                return (
                    <span key={f} className="inline-flex items-center gap-1 rounded-full bg-[#f2f7f0] px-2.5 py-1 text-[11px] font-extrabold text-[#14532d]">
                        {typeof Icon === 'string' ? <span>{Icon}</span> : Icon ? <Icon size={12} /> : null} {f}
                    </span>
                );
            })}
            {facilities.length > limit && <span className="rounded-full bg-[#fef3c7] px-2.5 py-1 text-[11px] font-extrabold text-amber-800">+{facilities.length - limit} more</span>}
        </div>
    );
}

export default function BranchCard({ branch }: { branch: any }) {
    return (
        <article className="sf-card sf-card-hover overflow-hidden">
            <Link href={`/branches/${branch.slug}`} className="block">
                <div className="relative">
                    <img src={branch.photo_url || '/images/hero-study.svg'} alt={branch.name} className="h-44 w-full object-cover" />
                    <span className="absolute left-3 top-3 rounded-full bg-[#052e16]/85 px-3 py-1 text-[11px] font-extrabold uppercase tracking-wide text-[#fef3c7]">{branch.city}</span>
                    <span className="absolute bottom-3 right-3 inline-flex items-center gap-1 rounded-full bg-white/95 px-3 py-1 text-[12px] font-extrabold text-[#14532d]"><Armchair size={13} /> {branch.seat_count} seats</span>
                </div>
            </Link>
            <div className="p-5">
                <Link href={`/branches/${branch.slug}`} className="text-[17px] font-black text-slate-900 hover:text-[#14532d]">{branch.name}</Link>
                <p className="mt-1 flex items-center gap-1 text-[13px] font-semibold text-slate-500"><MapPin size={13} /> {branch.area || branch.city}</p>
                <div className="mt-3"><FacilityChips facilities={branch.facilities} /></div>
                <div className="mt-4 flex items-end justify-between border-t border-slate-100 pt-4">
                    <div>
                        <p className="text-[11px] font-extrabold uppercase tracking-wide text-slate-400">Monthly from</p>
                        <p className="text-xl font-black text-[#14532d]">{inr(branch.starting_monthly)}<span className="text-[13px] font-bold text-slate-400">/month</span></p>
                    </div>
                    <Link href={`/branches/${branch.slug}`} className="sf-btn sf-btn-primary !px-4 !py-2.5">View & Book</Link>
                </div>
            </div>
        </article>
    );
}
