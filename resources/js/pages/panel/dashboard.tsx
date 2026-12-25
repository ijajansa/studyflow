import PanelLayout from '@/layouts/panel-layout';
import { Head, Link, usePage } from '@inertiajs/react';
import { AlarmClock, Armchair, BellPlus, Building2, Clock3, Crown, Hourglass, MapPin, MessageSquareWarning, Tags, Timer, TriangleAlert, UserCog, UserPlus, Users } from 'lucide-react';
import React from 'react';

export default function Dashboard({ stats, branches, slots }: any) {
    const { auth } = usePage<any>().props;
    const role = auth.user.role;
    const cards = [
        { icon: Users, label: 'Active members', value: stats.members_active, href: '/panel/members?status=active', sub: 'seats allocated' },
        { icon: Hourglass, label: 'Pending approval', value: stats.members_pending, href: '/panel/members?status=pending', sub: 'online requests' },
        { icon: AlarmClock, label: 'Expiring in 3 days', value: stats.members_expiring, href: '/panel/members?status=expiring', sub: 'renewal follow-up' },
        { icon: Timer, label: 'Present now', value: stats.present_now ?? 0, href: '/panel/attendance', sub: 'live occupancy' },
        { icon: TriangleAlert, label: 'Absent 7+ days', value: stats.absent_7 ?? 0, href: '/panel/attendance', sub: 'call before renewal lost' },
        { icon: MessageSquareWarning, label: 'Open complaints', value: stats.complaints_open ?? 0, href: '/panel/complaints', sub: 'AC · water · noise' },
        { icon: BellPlus, label: 'Waiting list', value: stats.waiting, href: '/panel/waiting-list', sub: 'students waiting' },
        role === 'superadmin' && { icon: Crown, label: 'Library owners', value: stats.owners, href: '/panel/owners' },
        { icon: Building2, label: role === 'manager' ? 'My branch' : 'Branches', value: stats.branches, sub: `${stats.active_branches} active`, href: '/panel/branches' },
        { icon: Armchair, label: 'Total seats', value: stats.seats, sub: `${stats.active_seats} active · ${stats.premium_seats} premium`, href: '/panel/seat-map' },
        { icon: MapPin, label: 'Cities', value: stats.cities, href: '/panel/branches' },
        { icon: Clock3, label: 'Timing slots', value: stats.slots, href: '/panel/slots' },
        { icon: Tags, label: 'Plan prices set', value: stats.plans_configured, href: '/panel/pricing' },
        { icon: UserCog, label: 'Branch managers', value: stats.managers, href: role === 'manager' ? '/panel/branches' : '/panel/managers' },
        role === 'superadmin' && { icon: Users, label: 'Students registered', value: stats.students, href: '/panel/members' },
    ].filter(Boolean) as any[];
    return (
        <PanelLayout title={role === 'superadmin' ? 'Superadmin Dashboard' : role === 'owner' ? 'Owner Dashboard' : 'Branch Dashboard'}
            sub="Members, admissions, seat allocation and branches"
            actions={<Link href="/panel/members/admission" className="sf-pbtn sf-pbtn-primary"><UserPlus size={16} /> New Admission</Link>}>
            <Head title="Dashboard" />
            <div className="grid gap-4 sm:grid-cols-2 xl:grid-cols-4">
                {cards.map((c) => (
                    <Link key={c.label} href={c.href} className="rounded-3xl border border-slate-200 bg-white p-5 shadow-[0_2px_10px_rgba(5,46,22,.05)] transition hover:-translate-y-0.5 hover:shadow-lg">
                        <span className="grid h-11 w-11 place-items-center rounded-2xl bg-[#14532d] text-[#fef3c7]"><c.icon size={20} /></span>
                        <p className="mt-4 text-3xl font-black text-slate-900">{c.value}</p>
                        <p className="text-[13px] font-extrabold uppercase tracking-wide text-slate-500">{c.label}</p>
                        {c.sub && <p className="mt-1 text-[13px] font-semibold text-[#14532d]">{c.sub}</p>}
                    </Link>
                ))}
            </div>
            <div className="mt-6 grid gap-6 xl:grid-cols-3">
                <div className="rounded-3xl border border-slate-200 bg-white p-6 xl:col-span-2">
                    <div className="flex items-center justify-between">
                        <h2 className="font-black text-slate-900">{role === 'manager' ? 'My branch' : 'Branches'}</h2>
                        <Link href="/panel/branches" className="text-sm font-extrabold text-[#14532d] underline">Manage</Link>
                    </div>
                    <div className="mt-4 space-y-3">
                        {branches.map((b: any) => (
                            <div key={b.id} className="flex flex-wrap items-center gap-4 rounded-2xl bg-[#f6f8f3] p-3">
                                <img src={b.photo_url || '/images/hero-study.svg'} alt="" className="h-14 w-20 rounded-xl object-cover" />
                                <div className="min-w-0 flex-1">
                                    <p className="truncate font-black text-slate-900">{b.name}</p>
                                    <p className="text-[13px] font-semibold text-slate-500">{b.area} · {b.city}{b.owner_name && role === 'superadmin' ? ` · ${b.owner_name}` : ''}</p>
                                </div>
                                <div className="text-right">
                                    <p className="font-black text-[#14532d]">{b.active_seats_count}/{b.seats_count} seats</p>
                                    <span className={`sf-badge ${b.is_active ? 'bg-emerald-100 text-emerald-800' : 'bg-slate-200 text-slate-600'}`}>{b.is_active ? 'Active' : 'Inactive'}</span>
                                </div>
                                <Link href={`/panel/seat-map?branch_id=${b.id}`} className="sf-pbtn sf-pbtn-ghost !px-3 !py-2">Seat map</Link>
                            </div>
                        ))}
                        {branches.length === 0 && <p className="py-8 text-center text-sm font-semibold text-slate-500">No branches yet. Create your first branch to get started.</p>}
                    </div>
                </div>
                <div className="sf-gradient rounded-3xl p-6 text-white">
                    <h2 className="font-black">Standard timing slots</h2>
                    <p className="mt-1 text-[13px] text-emerald-100/85">Same seat, different students in non-overlapping slots.</p>
                    <div className="mt-4 space-y-2.5">
                        {slots.map((s: any) => (
                            <div key={s.id} className="flex items-center justify-between gap-3 rounded-2xl bg-white/10 px-4 py-3 ring-1 ring-white/10">
                                <span className="font-extrabold">{s.name}</span>
                                <span className="text-right text-[13px] font-semibold text-[#fef3c7]">{s.time_label}</span>
                            </div>
                        ))}
                    </div>
                    <Link href="/panel/members" className="sf-btn sf-btn-cream mt-5 w-full !rounded-xl">View Members</Link>
                </div>
            </div>
        </PanelLayout>
    );
}
