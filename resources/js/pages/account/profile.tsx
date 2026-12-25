import { Flash } from '@/components/ui';
import PublicLayout from '@/layouts/public-layout';
import { Head, Link, useForm } from '@inertiajs/react';
import { Armchair, Bell, CalendarClock, Save, User } from 'lucide-react';
import React from 'react';

export default function Profile({ profile }: any) {
    const form = useForm({
        name: profile.name, phone: profile.phone ?? '', exam: profile.exam ?? 'UPSC',
        address: profile.address ?? '', id_proof_type: profile.id_proof_type ?? 'Aadhaar',
        id_proof: null as File | null,
    });
    const submit = (e: any) => { e.preventDefault(); form.post('/account', { preserveScroll: true, forceFormData: true }); };
    return (
        <PublicLayout>
            <Head title="My Account" />
            <section className="sf-wrap py-12">
                <p className="sf-eyebrow bg-[#e2efe0] text-[#14532d]"><User size={13} /> Student account</p>
                <h1 className="mt-3 font-serif text-4xl font-black text-[#052e16]">Namaste, {profile.name.split(' ')[0]}</h1>
                <div className="mt-8 grid gap-6 lg:grid-cols-3">
                    <div className="sf-card p-6 lg:col-span-2">
                        <Flash />
                        <h2 className="font-black text-slate-900">My profile</h2>
                        <form onSubmit={submit} className="mt-5 grid gap-4 sm:grid-cols-2">
                            <div><label className="sf-label">Full name</label>
                                <input value={form.data.name} onChange={(e) => form.setData('name', e.target.value)} className="sf-input" />
                                {form.errors.name && <span className="sf-error">{form.errors.name}</span>}</div>
                            <div><label className="sf-label">Email</label>
                                <input value={profile.email} disabled className="sf-input bg-slate-50 text-slate-500" /></div>
                            <div><label className="sf-label">Mobile number</label>
                                <input value={form.data.phone} onChange={(e) => form.setData('phone', e.target.value)} className="sf-input" placeholder="98XXXXXXXX" />
                                {form.errors.phone && <span className="sf-error">{form.errors.phone}</span>}</div>
                            <div><label className="sf-label">Preparing for</label>
                                <select value={form.data.exam} onChange={(e) => form.setData('exam', e.target.value)} className="sf-input">
                                    {['UPSC', 'SSC', 'Banking', 'NEET', 'JEE', 'Railway', 'State PSC', 'CA', 'College', 'Other'].map((x) => <option key={x}>{x}</option>)}
                                </select></div>
                            <div><label className="sf-label">Address</label>
                                <input value={form.data.address} onChange={(e) => form.setData('address', e.target.value)} className="sf-input" placeholder="PG / hostel / home" /></div>
                            <div className="grid grid-cols-2 gap-3">
                                <div><label className="sf-label">ID proof</label>
                                    <select value={form.data.id_proof_type} onChange={(e) => form.setData('id_proof_type', e.target.value)} className="sf-input">
                                        {['Aadhaar', 'PAN', 'College ID', 'Driving Licence', 'Voter ID'].map((x) => <option key={x}>{x}</option>)}
                                    </select></div>
                                <div><label className="sf-label">Upload (optional)</label>
                                    <input type="file" accept=".jpg,.jpeg,.png,.pdf" className="sf-input !px-2 text-xs"
                                        onChange={(e) => form.setData('id_proof', e.target.files?.[0] ?? null)} /></div>
                            </div>
                            <div className="flex items-end"><button disabled={form.processing} className="sf-btn sf-btn-primary !rounded-xl"><Save size={16} /> Save Profile</button></div>
                        </form>
                    </div>
                    <div className="space-y-6">
                        <div className="sf-gradient rounded-[20px] p-6 text-white">
                            <CalendarClock className="text-[#fef3c7]" size={28} />
                            <h3 className="mt-3 font-black">My seat & plan</h3>
                            <p className="mt-1 text-sm leading-relaxed text-emerald-100/90">
                                See your allocated seat, timing slot, validity and balance — or book a new seat online.
                            </p>
                            <Link href="/account/memberships" className="sf-btn sf-btn-cream mt-5 w-full"><Armchair size={16} /> My Membership</Link>
                            <Link href="/branches" className="sf-btn mt-2.5 w-full !rounded-xl border border-white/30 text-white hover:bg-white/10">Browse Branches</Link>
                            <Link href="/account/notifications" className="sf-btn mt-2.5 w-full !rounded-xl border border-white/30 text-white hover:bg-white/10"><Bell size={16} /> Notifications</Link>
                        </div>
                    </div>
                </div>
            </section>
        </PublicLayout>
    );
}
