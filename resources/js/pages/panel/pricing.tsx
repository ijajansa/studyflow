import { Empty } from '@/components/ui';
import PanelLayout from '@/layouts/panel-layout';
import { inr } from '@/lib';
import { Head, router, useForm } from '@inertiajs/react';
import { ExternalLink, Save } from 'lucide-react';
import React, { useEffect } from 'react';

export default function Pricing({ branches, branch, rows, canManage }: any) {
    const form = useForm({
        branch_id: branch?.id ?? '', admission_fee: branch?.admission_fee ?? 200, locker_deposit: branch?.locker_deposit ?? 500,
        prices: rows.map((r: any) => ({ slot_id: r.slot.id, day: r.day ?? '', week: r.week ?? '', month: r.month ?? '' })),
    });
    useEffect(() => {
        form.setData({
            branch_id: branch?.id ?? '', admission_fee: branch?.admission_fee ?? 200, locker_deposit: branch?.locker_deposit ?? 500,
            prices: rows.map((r: any) => ({ slot_id: r.slot.id, day: r.day ?? '', week: r.week ?? '', month: r.month ?? '' })),
        });
    }, [branch?.id]);
    const setPrice = (i: number, key: string, value: string) => {
        const prices = [...form.data.prices];
        prices[i] = { ...prices[i], [key]: value };
        form.setData('prices', prices);
    };
    return (
        <PanelLayout title="Plans & Pricing" sub={branch ? `${branch.name} · ${branch.city} — day / week / month per timing slot` : 'Create a branch first'}
            actions={branch && <a href={`/branches/${branch.slug}`} target="_blank" className="sf-pbtn sf-pbtn-ghost"><ExternalLink size={15} /> Public Page</a>}>
            <Head title="Plans & Pricing" />
            {!branch ? (
                <div className="rounded-3xl border border-slate-200 bg-white"><Empty title="No branch yet" sub="Create a branch, then set its plan pricing here." /></div>
            ) : (
                <form onSubmit={(e) => { e.preventDefault(); form.post('/panel/pricing', { preserveScroll: true }); }}
                    className="rounded-3xl border border-slate-200 bg-white p-5 sm:p-6">
                    <div className="flex flex-wrap items-end gap-4">
                        <div>
                            <label className="sf-label">Branch</label>
                            <select value={branch.id} onChange={(e) => router.get('/panel/pricing', { branch_id: e.target.value })} className="sf-input !w-auto font-bold">
                                {branches.map((b: any) => <option key={b.id} value={b.id}>{b.name} · {b.city}</option>)}
                            </select>
                        </div>
                        <div>
                            <label className="sf-label">One-time admission fee (₹)</label>
                            <input type="number" min={0} disabled={!canManage} value={form.data.admission_fee}
                                onChange={(e) => form.setData('admission_fee', e.target.value as any)} className="sf-input !w-44" />
                        </div>
                        <div>
                            <label className="sf-label">Refundable locker deposit (₹)</label>
                            <input type="number" min={0} disabled={!canManage} value={form.data.locker_deposit}
                                onChange={(e) => form.setData('locker_deposit', e.target.value as any)} className="sf-input !w-48" />
                        </div>
                    </div>

                    <div className="sf-table-wrap mt-6">
                        <table className="sf-table">
                            <thead><tr className="bg-[#f2f7f0]">
                                <th className="sf-th">Timing slot</th><th className="sf-th">Day pass (₹)</th>
                                <th className="sf-th">Weekly (₹)</th><th className="sf-th">Monthly (₹)</th><th className="sf-th">Monthly shown as</th>
                            </tr></thead>
                            <tbody>
                                {rows.map((r: any, i: number) => (
                                    <tr key={r.slot.id}>
                                        <td className="sf-td">
                                            <p className="font-black text-slate-900">{r.slot.name}</p>
                                            <p className="text-[12px] font-semibold text-slate-500">{r.slot.time_label}</p>
                                        </td>
                                        {(['day', 'week', 'month'] as const).map((key) => (
                                            <td key={key} className="sf-td">
                                                <input type="number" min={0} disabled={!canManage} placeholder="Not offered"
                                                    value={form.data.prices[i]?.[key] ?? ''}
                                                    onChange={(e) => setPrice(i, key, e.target.value)}
                                                    className="sf-input !w-32 !py-2 font-bold" />
                                            </td>
                                        ))}
                                        <td className="sf-td font-black text-[#14532d]">{inr(form.data.prices[i]?.month === '' ? null : Number(form.data.prices[i]?.month))}/month</td>
                                    </tr>
                                ))}
                            </tbody>
                        </table>
                    </div>
                    <p className="mt-4 text-[13px] font-medium text-slate-500">
                        Leave a price empty to not offer that duration for the slot. Saved pricing is live immediately on the public branch page.
                        {!canManage && ' As branch manager you can view pricing; the owner edits it.'}
                    </p>
                    {canManage && <button disabled={form.processing} className="sf-pbtn sf-pbtn-primary mt-5 !px-6 !py-3"><Save size={16} /> Save Pricing</button>}
                </form>
            )}
        </PanelLayout>
    );
}
