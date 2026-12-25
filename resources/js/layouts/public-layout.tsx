import { Logo } from '@/components/ui';
import { Link, router, usePage } from '@inertiajs/react';
import { Armchair, Bell, BellRing, MessageSquareWarning, Timer, Wallet, LayoutDashboard, LogOut, MapPin, Menu, User, X } from 'lucide-react';
import React, { useState } from 'react';

export default function PublicLayout({ children }: { children: React.ReactNode }) {
    const { auth, unread_notifications } = usePage<any>().props;
    const user = auth?.user;
    const [open, setOpen] = useState(false);
    const url = usePage().url;
    const nav = [
        { href: '/', label: 'Home' },
        { href: '/branches', label: 'Branches' },
        { href: '/plans-pricing', label: 'Plans & Pricing' },
    ];
    return (
        <div className="flex min-h-screen flex-col bg-[#fffbeb]">
            <header className="sticky top-0 z-40 border-b border-[#14532d]/10 bg-[#fffbeb]/92 backdrop-blur">
                <div className="sf-wrap flex h-[68px] items-center justify-between gap-3">
                    <Logo />
                    <nav className="hidden items-center gap-1 lg:flex">
                        {nav.map((n, i) => (
                            <Link key={i} href={n.href} className={`rounded-full px-4 py-2 text-sm font-bold transition ${url.split('?')[0] === n.href ? 'bg-[#14532d] text-[#fef3c7]' : 'text-[#14532d] hover:bg-[#e2efe0]'}`}>{n.label}</Link>
                        ))}
                    </nav>
                    <div className="hidden items-center gap-2 lg:flex">
                        {user ? (
                            <>
                                {user.role === 'student' && <>
                                    <Link href="/account/memberships" className="sf-btn sf-btn-outline !px-4 !py-2.5"><Armchair size={16} /> My Membership</Link>
                                    <Link href="/account/attendance" className="sf-btn sf-btn-primary !px-4 !py-2.5"><Timer size={16} /> Check In</Link>
                                    <Link href="/account/payments" className="sf-btn sf-btn-outline hidden !px-4 !py-2.5 xl:inline-flex"><Wallet size={16} /> My Payments</Link>
                                    <Link href="/account/notifications" className="relative grid h-11 w-11 place-items-center rounded-full text-[#14532d] hover:bg-[#e2efe0]" title="Notifications">
                                        <Bell size={18} />
                                        {unread_notifications > 0 && <span className="absolute -right-0.5 -top-0.5 grid h-5 min-w-5 place-items-center rounded-full bg-red-500 px-1 text-[10px] font-black text-white">{unread_notifications}</span>}
                                    </Link>
                                </>}
                                <Link href={user.role === 'student' ? '/account' : '/panel'} className="sf-btn sf-btn-outline !px-4 !py-2.5">
                                    {user.role === 'student' ? <User size={16} /> : <LayoutDashboard size={16} />}
                                    {user.role === 'student' ? 'My Account' : 'Panel'}
                                </Link>
                                <button onClick={() => router.post('/logout')} className="sf-btn !px-3 !py-2.5 text-slate-500 hover:text-red-600" title="Logout"><LogOut size={17} /></button>
                            </>
                        ) : (
                            <>
                                <Link href="/login" className="sf-btn !px-4 !py-2.5 text-[#14532d] hover:bg-[#e2efe0]">Login</Link>
                                <Link href="/register" className="sf-btn sf-btn-primary !px-5 !py-2.5"><Armchair size={16} /> Book a Seat</Link>
                            </>
                        )}
                    </div>
                    <button className="grid h-11 w-11 shrink-0 place-items-center rounded-xl text-[#14532d] hover:bg-[#e2efe0] lg:hidden" onClick={() => setOpen(!open)} aria-label="Menu">
                        {open ? <X /> : <Menu />}
                    </button>
                </div>
                {open && (
                    <div className="border-t border-[#14532d]/10 bg-white px-4 py-3 lg:hidden">
                        {nav.map((n, i) => <Link key={i} href={n.href} onClick={() => setOpen(false)} className="block rounded-xl px-3 py-2.5 font-bold text-[#14532d] hover:bg-[#f2f7f0]">{n.label}</Link>)}
                        {user ? (
                            <>
                                {user.role === 'student' && <>
                                    <Link href="/account/memberships" className="block rounded-xl px-3 py-2.5 font-bold text-[#14532d] hover:bg-[#f2f7f0]">My Membership</Link>
                                    <Link href="/account/attendance" className="block rounded-xl px-3 py-2.5 font-bold text-[#14532d] hover:bg-[#f2f7f0]">Check In & Study Hours</Link>
                                    <Link href="/account/payments" className="block rounded-xl px-3 py-2.5 font-bold text-[#14532d] hover:bg-[#f2f7f0]">My Payments</Link>
                                    <Link href="/account/notices" className="block rounded-xl px-3 py-2.5 font-bold text-[#14532d] hover:bg-[#f2f7f0]">Branch Notices</Link>
                                    <Link href="/account/complaints" className="block rounded-xl px-3 py-2.5 font-bold text-[#14532d] hover:bg-[#f2f7f0]">Complaints & Feedback</Link>
                                    <Link href="/account/notifications" className="block rounded-xl px-3 py-2.5 font-bold text-[#14532d] hover:bg-[#f2f7f0]">Notifications{unread_notifications > 0 ? ` (${unread_notifications} new)` : ''}</Link>
                                </>}
                                <Link href={user.role === 'student' ? '/account' : '/panel'} className="block rounded-xl px-3 py-2.5 font-bold text-[#14532d] hover:bg-[#f2f7f0]">{user.role === 'student' ? 'My Account' : 'Panel'}</Link>
                                <button onClick={() => router.post('/logout')} className="block w-full rounded-xl px-3 py-2.5 text-left font-bold text-red-600">Logout</button>
                            </>
                        ) : (
                            <>
                                <Link href="/login" className="block rounded-xl px-3 py-2.5 font-bold text-[#14532d]">Login</Link>
                                <Link href="/register" className="mt-2 block rounded-xl bg-[#14532d] px-3 py-3 text-center font-extrabold text-[#fef3c7]">Book a Seat</Link>
                            </>
                        )}
                    </div>
                )}
            </header>
            <main className="flex-1">{children}</main>
            <footer className="sf-gradient text-emerald-50">
                <div className="sf-wrap grid gap-10 py-14 md:grid-cols-4">
                    <div className="md:col-span-2">
                        <Logo light />
                        <p className="mt-4 max-w-md text-sm leading-relaxed text-emerald-100/80">
                            Calm study libraries and reading rooms across India. Your own seat, locker, desk light and
                            charging port — complete silence, AC and drinking water, by the day, week or month.
                        </p>
                    </div>
                    <div>
                        <p className="text-[11px] font-extrabold uppercase tracking-[.18em] text-[#fef3c7]">Explore</p>
                        <div className="mt-3 space-y-2 text-sm font-semibold">
                            <Link href="/branches" className="block hover:text-[#fef3c7]">All branches</Link>
                            <Link href="/plans-pricing" className="block hover:text-[#fef3c7]">Plans & Pricing</Link>
                            <Link href="/register" className="block hover:text-[#fef3c7]">Create student account</Link>
                            <Link href="/login" className="block hover:text-[#fef3c7]">Login</Link>
                        </div>
                    </div>
                    <div>
                        <p className="text-[11px] font-extrabold uppercase tracking-[.18em] text-[#fef3c7]">House promise</p>
                        <div className="mt-3 space-y-2 text-sm font-semibold text-emerald-100/85">
                            <p className="flex items-center gap-2"><MapPin size={14} /> 50–60 seats per branch</p>
                            <p>Morning · Day · Evening · Night · 24 Hours</p>
                            <p>Same seat, different time slots</p>
                        </div>
                    </div>
                </div>
                <div className="border-t border-white/10 py-4 text-center text-xs font-semibold text-emerald-100/60">
                    StudyFlow — branches, seats, timing slots, online admission & seat allocation.
                </div>
            </footer>
        </div>
    );
}
