import PanelLayout from '@/layouts/panel-layout';
import { Head, Link, useForm, usePage } from '@inertiajs/react';
import { Save } from 'lucide-react';
import React from 'react';

const FACILITIES = [
    ['has_ac', 'Air conditioning (AC)'], ['has_water', 'Drinking water'], ['has_locker', 'Personal locker'],
    ['has_charging', 'Charging port at seat'], ['has_silence', 'Complete silence'], ['has_wifi', 'WiFi'], ['has_cctv', 'CCTV'],
];

export default function BranchForm({ branch, owners, canManage = true }: any) {
    const { auth } = usePage<any>().props;
    const isSuper = auth.user.role === 'superadmin';
    const form = useForm({
        owner_id: branch?.owner_id ?? owners[0]?.id ?? '',
        name: branch?.name ?? '', city: branch?.city ?? '', area: branch?.area ?? '',
        address: branch?.address ?? '', phone: branch?.phone ?? '',
        monthly_rent: branch?.monthly_rent ?? '', admission_fee: branch?.admission_fee ?? 200,
        locker_deposit: branch?.locker_deposit ?? 500,
        opening_note: branch?.opening_note ?? 'Open every day · Morning 6 AM to 24-hours seats',
        description: branch?.description ?? '',
        has_ac: branch?.has_ac ?? true, has_water: branch?.has_water ?? true, has_locker: branch?.has_locker ?? true,
        has_charging: branch?.has_charging ?? true, has_silence: branch?.has_silence ?? true,
        has_wifi: branch?.has_wifi ?? false, has_cctv: branch?.has_cctv ?? false,
        is_active: branch?.is_active ?? true, photo: null as any,
    });
    const submit = (e: any) => {
        e.preventDefault();
        form.post(branch ? `/panel/branches/${branch.id}` : '/panel/branches', { forceFormData: true });
    };
    const text = (label: string, key: string, props: any = {}) => (
        <div><label className="sf-label">{label}</label>
            <input value={(form.data as any)[key]} disabled={!canManage} onChange={(e) => form.setData(key as any, e.target.value)} className="sf-input" {...props} />
            {(form.errors as any)[key] && <span className="sf-error">{(form.errors as any)[key]}</span>}</div>
    );
    return (
        <PanelLayout title={branch ? `Edit — ${branch.name}` : 'Add Branch'} sub="1 BHK reading room, 50–60 seats, complete silence">
            <Head title={branch ? 'Edit Branch' : 'Add Branch'} />
            <form onSubmit={submit} className="grid gap-6 xl:grid-cols-3">
                <div className="space-y-6 xl:col-span-2">
                    <div className="rounded-3xl border border-slate-200 bg-white p-6">
                        <h2 className="font-black text-slate-900">Branch details</h2>
                        <div className="mt-5 grid gap-4 sm:grid-cols-2">
                            {isSuper && (
                                <div><label className="sf-label">Library owner</label>
                                    <select value={form.data.owner_id} onChange={(e) => form.setData('owner_id', e.target.value)} className="sf-input">
                                        {owners.map((o: any) => <option key={o.id} value={o.id}>{o.name} · {o.email}</option>)}
                                    </select>
                                    {form.errors.owner_id && <span className="sf-error">{form.errors.owner_id}</span>}</div>
                            )}
                            {text('Branch name', 'name', { placeholder: 'StudyFlow Kothrud' })}
                            {text('City', 'city', { placeholder: 'Pune' })}
                            {text('Area / landmark', 'area', { placeholder: 'Kothrud, near MIT College' })}
                            {text('Contact phone', 'phone', { placeholder: '98XXXXXXXX' })}
                            <div className="sm:col-span-2">{text('Full address', 'address', { placeholder: 'Shop / flat, building, road…' })}</div>
                            <div className="sm:col-span-2">{text('Opening model note', 'opening_note')}</div>
                            <div className="sm:col-span-2">
                                <label className="sf-label">Description (shown on public page)</label>
                                <textarea rows={4} value={form.data.description} disabled={!canManage} onChange={(e) => form.setData('description', e.target.value)} className="sf-input"
                                    placeholder="A calm reading room with personal seats, locker, desk light and charging…" />
                            </div>
                        </div>
                    </div>
                    <div className="rounded-3xl border border-slate-200 bg-white p-6">
                        <h2 className="font-black text-slate-900">Facilities</h2>
                        <div className="mt-4 grid gap-3 sm:grid-cols-2">
                            {FACILITIES.map(([key, label]) => (
                                <label key={key} className="flex cursor-pointer items-center justify-between gap-3 rounded-2xl bg-[#f6f8f3] px-4 py-3 text-sm font-bold text-slate-700">
                                    {label}
                                    <input type="checkbox" disabled={!canManage} checked={(form.data as any)[key]}
                                        onChange={(e) => form.setData(key as any, e.target.checked)} className="h-5 w-5 accent-[#14532d]" />
                                </label>
                            ))}
                        </div>
                    </div>
                </div>
                <div className="space-y-6">
                    <div className="rounded-3xl border border-slate-200 bg-white p-6">
                        <h2 className="font-black text-slate-900">Money notes</h2>
                        <div className="mt-5 space-y-4">
                            {text('Monthly rent of premises (₹) — for expense reports', 'monthly_rent', { type: 'number', min: 0 })}
                            {text('One-time admission fee (₹)', 'admission_fee', { type: 'number', min: 0 })}
                            {text('Refundable locker deposit (₹)', 'locker_deposit', { type: 'number', min: 0 })}
                        </div>
                    </div>
                    <div className="rounded-3xl border border-slate-200 bg-white p-6">
                        <h2 className="font-black text-slate-900">Photo & status</h2>
                        {branch?.photo_url && <img src={branch.photo_url} alt="" className="mt-4 h-36 w-full rounded-2xl object-cover" />}
                        <label className="sf-label mt-4">Branch photo (optional)</label>
                        <input type="file" accept="image/*" disabled={!canManage}
                            onChange={(e) => form.setData('photo', e.target.files?.[0] ?? null)} className="sf-input" />
                        {form.errors.photo && <span className="sf-error">{form.errors.photo}</span>}
                        <p className="mt-2 text-[12px] font-medium text-slate-500">No photo? A calm StudyFlow illustration is shown publicly.</p>
                        <label className="mt-4 flex items-center gap-2 text-sm font-bold text-slate-700">
                            <input type="checkbox" disabled={!canManage} checked={form.data.is_active}
                                onChange={(e) => form.setData('is_active', e.target.checked)} className="h-4 w-4 accent-[#14532d]" />
                            Active (visible on public site)
                        </label>
                    </div>
                    {canManage && (
                        <div className="flex gap-2">
                            <button disabled={form.processing} className="sf-pbtn sf-pbtn-primary flex-1 !py-3"><Save size={16} /> {branch ? 'Save Branch' : 'Create Branch'}</button>
                            <Link href="/panel/branches" className="sf-pbtn sf-pbtn-ghost !py-3">Cancel</Link>
                        </div>
                    )}
                </div>
            </form>
        </PanelLayout>
    );
}
