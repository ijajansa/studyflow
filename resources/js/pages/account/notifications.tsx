import { Empty, Flash, Pagination } from '@/components/ui';
import PublicLayout from '@/layouts/public-layout';
import { Head, Link, router } from '@inertiajs/react';
import { Bell, CheckCheck } from 'lucide-react';
import React from 'react';

export default function Notifications({ notifications }: any) {
    return (
        <PublicLayout>
            <Head title="Notifications" />
            <section className="sf-wrap py-12">
                <div className="flex flex-wrap items-center justify-between gap-3">
                    <div>
                        <p className="sf-eyebrow bg-[#e2efe0] text-[#14532d]"><Bell size={13} /> Notifications</p>
                        <h1 className="mt-3 font-serif text-4xl font-black text-[#052e16]">Updates for you</h1>
                    </div>
                    <button onClick={() => router.post('/account/notifications/read')} className="sf-btn sf-btn-outline !rounded-xl">
                        <CheckCheck size={16} /> Mark all read
                    </button>
                </div>
                <div className="mt-6"><Flash /></div>
                <div className="sf-card p-2 sm:p-4">
                    {notifications.data.length === 0 && <Empty title="No notifications yet" sub="Admission approvals, expiry reminders and waiting-list alerts will appear here." />}
                    {notifications.data.map((n: any) => (
                        <div key={n.id} className={`flex gap-3 rounded-2xl px-4 py-3.5 ${n.read ? '' : 'bg-[#f2f7f0]'}`}>
                            <span className={`mt-1 grid h-9 w-9 shrink-0 place-items-center rounded-full ${n.read ? 'bg-slate-100 text-slate-400' : 'bg-[#14532d] text-[#fef3c7]'}`}><Bell size={16} /></span>
                            <div className="min-w-0">
                                <p className="font-extrabold text-slate-900">{n.title} {!n.read && <span className="ml-1 rounded-full bg-red-500 px-2 py-0.5 text-[10px] font-black uppercase text-white">New</span>}</p>
                                <p className="mt-0.5 text-sm font-medium text-slate-600">{n.body}</p>
                                <p className="mt-1 text-[12px] font-semibold text-slate-400">{new Date(n.created_at).toLocaleString('en-IN')}
                                    {n.url && <> · <Link href={n.url} className="font-extrabold text-[#14532d] underline">Open</Link></>}
                                </p>
                            </div>
                        </div>
                    ))}
                    <Pagination paginator={notifications} />
                </div>
            </section>
        </PublicLayout>
    );
}
