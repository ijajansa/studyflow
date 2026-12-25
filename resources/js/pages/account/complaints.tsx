import { Empty, Flash, Pagination } from '@/components/ui';
import PublicLayout from '@/layouts/public-layout';
import { Head, router, useForm } from '@inertiajs/react';
import { MessageSquareWarning, Send } from 'lucide-react';
import React from 'react';

const catLabel: any = { ac: 'AC', water: 'Water', noise: 'Noise', charging: 'Charging port', locker: 'Locker', other: 'Other' };
const statusCls: any = {
    open: 'bg-red-100 text-red-700', in_progress: 'bg-amber-100 text-amber-800',
    resolved: 'bg-emerald-100 text-emerald-800', closed: 'bg-slate-200 text-slate-600',
};

export default function Complaints({ memberships, complaints }: any) {
    const form = useForm({ membership_id: memberships[0]?.id ?? '', category: 'ac', title: '', description: '', priority: 'normal' });
    const submit = (e: any) => {
        e.preventDefault();
        form.post('/account/complaints', { preserveScroll: true, onSuccess: () => form.reset('title', 'description') });
    };
    return (
        <PublicLayout>
            <Head title="Complaints & Feedback" />
            <section className="sf-wrap py-12">
                <p className="sf-eyebrow bg-[#e2efe0] text-[#14532d]"><MessageSquareWarning size={13} /> Feedback</p>
                <h1 className="mt-3 font-serif text-4xl font-black text-[#052e16]">Something not right?</h1>
                <p className="mt-2 max-w-2xl text-sm font-semibold text-slate-500">
                    AC, water, noise, charging port or locker — tell the branch. Owner and manager get notified instantly.
                </p>
                <div className="mt-6"><Flash /></div>
                <div className="grid items-start gap-6 lg:grid-cols-[420px_1fr]">
                    <form onSubmit={submit} className="sf-card p-6">
                        <h2 className="font-black text-slate-900">Raise a complaint</h2>
                        {memberships.length === 0 ? (
                            <p className="mt-3 text-sm font-semibold text-slate-500">You need an active membership to raise a complaint.</p>
                        ) : (<>
                            <label className="sf-label mt-4">Membership</label>
                            <select className="sf-input" value={form.data.membership_id}
                                onChange={(e) => form.setData('membership_id', e.target.value)}>
                                {memberships.map((m: any) => (
                                    <option key={m.id} value={m.id}>{m.branch} · {m.city} · Seat {m.seat} ({m.code})</option>
                                ))}
                            </select>
                            <label className="sf-label mt-4">Issue type</label>
                            <div className="flex flex-wrap gap-2">
                                {Object.entries(catLabel).map(([key, label]: any) => (
                                    <button type="button" key={key} onClick={() => form.setData('category', key)}
                                        className={`sf-chip ${form.data.category === key ? 'bg-[#14532d] text-[#fef3c7]' : 'bg-[#f2f7f0] text-[#14532d] hover:bg-[#e2efe0]'}`}>
                                        {label}
                                    </button>
                                ))}
                            </div>
                            <label className="sf-label mt-4">Title</label>
                            <input className="sf-input" value={form.data.title} maxLength={160}
                                placeholder="e.g. AC not cooling in B section"
                                onChange={(e) => form.setData('title', e.target.value)} required />
                            {form.errors.title && <span className="sf-error">{form.errors.title}</span>}
                            <label className="sf-label mt-4">Details</label>
                            <textarea className="sf-input" rows={4} value={form.data.description}
                                placeholder="Since when, which seat/section, anything the branch should know…"
                                onChange={(e) => form.setData('description', e.target.value)} required />
                            {form.errors.description && <span className="sf-error">{form.errors.description}</span>}
                            <label className="sf-label mt-4">Priority</label>
                            <select className="sf-input" value={form.data.priority}
                                onChange={(e) => form.setData('priority', e.target.value)}>
                                <option value="low">Low</option><option value="normal">Normal</option><option value="high">High — affecting study</option>
                            </select>
                            <button disabled={form.processing} className="sf-btn sf-btn-primary mt-5 w-full !rounded-xl">
                                <Send size={16} /> Send to Branch
                            </button>
                        </>)}
                    </form>

                    <div>
                        {complaints.data.length === 0 ? (
                            <div className="sf-card"><Empty title="No complaints" sub="All good — complete silence, AC and water as promised." /></div>
                        ) : complaints.data.map((c: any) => (
                            <article key={c.id} className="sf-card mb-4 p-6">
                                <p className="flex flex-wrap items-center gap-2">
                                    <span className="rounded-full bg-[#14532d] px-2.5 py-1 text-[10px] font-black uppercase text-[#fef3c7]">{catLabel[c.category] ?? c.category}</span>
                                    <span className={`rounded-full px-2.5 py-1 text-[10px] font-black uppercase ${statusCls[c.status]}`}>{c.status.replace('_', ' ')}</span>
                                    {c.priority === 'high' && <span className="rounded-full bg-red-600 px-2.5 py-1 text-[10px] font-black uppercase text-white">High</span>}
                                    <span className="text-[12px] font-bold text-slate-400">{c.branch?.name} · {new Date(c.created_at).toLocaleDateString('en-IN', { day: 'numeric', month: 'short' })}</span>
                                </p>
                                <h3 className="mt-2.5 font-black text-slate-900">{c.title}</h3>
                                <p className="mt-1 whitespace-pre-line text-sm font-medium text-slate-600">{c.description}</p>
                                {c.resolution_note && (
                                    <p className="mt-3 rounded-xl bg-emerald-50 px-4 py-3 text-sm font-semibold text-emerald-900">
                                        Branch reply: {c.resolution_note}
                                        {c.resolver && <span className="block text-[12px] font-bold text-emerald-700">— {c.resolver.name}</span>}
                                    </p>
                                )}
                                {['open', 'in_progress'].includes(c.status) && (
                                    <button onClick={() => confirm('Close this complaint?') && router.post(`/account/complaints/${c.id}/close`)}
                                        className="mt-3 text-sm font-extrabold text-slate-500 hover:text-red-600">Close complaint</button>
                                )}
                            </article>
                        ))}
                        <Pagination paginator={complaints} />
                    </div>
                </div>
            </section>
        </PublicLayout>
    );
}
