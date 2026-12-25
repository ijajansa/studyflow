import { Flash } from '@/components/ui';
import { Link, router, usePage } from '@inertiajs/react';
import { Armchair, BellPlus, BellRing, ChartColumn, MessageSquareWarning, Palette, ReceiptIndianRupee, ScrollText, Timer, Wallet, Building2, Clock3, ExternalLink, LayoutDashboard, LayoutGrid, Lock, LogOut, Menu, Sparkles, Tags, UserCog, UserPlus, Users, X } from 'lucide-react';
import { themeByKey } from '@/themes';
import React, { useState } from 'react';

export default function PanelLayout({ title, sub, actions, children }: any) {
    const { auth } = usePage<any>().props;
    const user = auth.user;
    const theme = themeByKey(user.theme);
    const url = usePage().url;
    const [open, setOpen] = useState(false);
    const items = [
        { href: '/panel', label: 'Dashboard', icon: LayoutDashboard, show: true },
        { href: '/panel/branches', label: user.role === 'manager' ? 'My Branch' : 'Branches', icon: Building2, show: true },
        { href: '/panel/members', label: 'Members', icon: Users, show: true },
        { href: '/panel/members/admission', label: 'New Admission', icon: UserPlus, show: true },
        { href: '/panel/collections', label: 'Collections & Dues', icon: Wallet, show: true },
        { href: '/panel/attendance', label: 'Attendance & Occupancy', icon: Timer, show: true },
        { href: '/panel/notices', label: 'Notices & Holidays', icon: BellRing, show: true },
        { href: '/panel/complaints', label: 'Complaints', icon: MessageSquareWarning, show: true },
        { href: '/panel/expenses', label: 'Expenses', icon: ReceiptIndianRupee, show: true },
        { href: '/panel/reports', label: 'Reports & P&L', icon: ChartColumn, show: true },
        { href: '/panel/automations', label: 'Automations', icon: Sparkles, show: true },
        { href: '/panel/appearance', label: 'Appearance', icon: Palette, show: true },
        { href: '/panel/audit', label: 'Audit Log', icon: ScrollText, show: true },
        { href: '/panel/waiting-list', label: 'Waiting List', icon: BellPlus, show: true },
        { href: '/panel/seats', label: 'Seats', icon: Armchair, show: true },
        { href: '/panel/seat-map', label: 'Seat Map', icon: LayoutGrid, show: true },
        { href: '/panel/lockers', label: 'Lockers', icon: Lock, show: true },
        { href: '/panel/slots', label: 'Timing Slots', icon: Clock3, show: true },
        { href: '/panel/pricing', label: 'Plans & Pricing', icon: Tags, show: true },
        { href: '/panel/owners', label: 'Library Owners', icon: Users, show: user.role === 'superadmin' },
        { href: '/panel/managers', label: 'Branch Managers', icon: UserCog, show: user.role !== 'manager' },
    ].filter((i) => i.show);
    const isActive = (href: string) => href === '/panel' ? url === '/panel' : href === '/panel/members' ? (url === '/panel/members' || /^\/panel\/members\/\d+/.test(url)) : url.startsWith(href);

    const sidebar = (
        <div className="flex h-full flex-col text-white" style={{ background: theme.gradient }}>
            <div className="px-5 pb-4 pt-6">
                <Link href="/panel" className="flex items-center gap-2.5">
                    <span className="grid h-10 w-10 place-items-center rounded-2xl" style={{ background: theme.cream, color: theme.accent }}><Armchair size={20} /></span>
                    <span className="leading-none">
                        <span className="block text-[19px] font-black tracking-tight">StudyFlow</span>
                        <span className="mt-0.5 block text-[10px] font-extrabold uppercase tracking-[.18em] text-[#fef3c7]/80">
                            {user.role === 'superadmin' ? 'Superadmin' : user.role === 'owner' ? 'Library Owner' : 'Branch Manager'}
                        </span>
                    </span>
                </Link>
            </div>
            <nav className="flex-1 space-y-1 overflow-y-auto px-3 pb-4">
                {items.map((i) => (
                    <Link key={i.href} href={i.href} onClick={() => setOpen(false)}
                        className="sf-navlink" style={isActive(i.href) ? { background: theme.cream, color: theme.accent, fontWeight: 800, boxShadow: '0 8px 20px rgba(0,0,0,.35)' } : undefined}>
                        <i.icon size={18} /> {i.label}
                    </Link>
                ))}
                <Link href="/" className="sf-navlink mt-4 border-t border-white/10 pt-4"><ExternalLink size={18} /> View Public Site</Link>
            </nav>
            {/* Pinned, always-visible logout */}
            <div className="border-t border-white/15 bg-[#052e16]/40 px-4 py-4">
                <p className="truncate text-sm font-extrabold">{user.name}</p>
                <p className="truncate text-xs font-semibold text-emerald-100/70">{user.email}</p>
                <button onClick={() => router.post('/logout')}
                    className="mt-3 flex w-full items-center justify-center gap-2 rounded-xl px-4 py-2.5 text-sm font-extrabold transition hover:brightness-110" style={{ background: theme.cream, color: theme.accent }}>
                    <LogOut size={16} /> Logout
                </button>
            </div>
        </div>
    );

    return (
        <div className="min-h-screen bg-[#f6f8f3]">
            <aside className="fixed inset-y-0 left-0 z-40 hidden w-[264px] lg:block">{sidebar}</aside>
            {open && (
                <div className="fixed inset-0 z-50 lg:hidden">
                    <div className="absolute inset-0 bg-[#052e16]/60" onClick={() => setOpen(false)} />
                    <aside className="absolute inset-y-0 left-0 w-[280px] max-w-[85vw]">{sidebar}</aside>
                </div>
            )}
            <div className="lg:pl-[264px]">
                <header className="sticky top-0 z-30 border-b border-slate-200 bg-white/92 backdrop-blur">
                    <div className="flex min-h-[68px] w-full flex-wrap items-center justify-between gap-3 px-4 py-3 sm:px-6 lg:px-8">
                        <div className="flex items-center gap-3">
                            <button className="grid h-10 w-10 place-items-center rounded-xl text-[#14532d] hover:bg-[#e2efe0] lg:hidden" onClick={() => setOpen(true)} aria-label="Menu"><Menu /></button>
                            <div>
                                <h1 className="text-lg font-black leading-tight text-slate-900 sm:text-xl">{title}</h1>
                                {sub && <p className="text-[13px] font-medium text-slate-500">{sub}</p>}
                            </div>
                        </div>
                        {actions && <div className="flex flex-wrap items-center gap-2">{actions}</div>}
                    </div>
                </header>
                <main className="w-full px-4 py-6 sm:px-6 lg:px-8">
                    <Flash />
                    {children}
                </main>
            </div>
        </div>
    );
}
