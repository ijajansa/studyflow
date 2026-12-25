import { Empty, Modal, Pagination } from '@/components/ui';
import { inr } from '@/lib';
import PanelLayout from '@/layouts/panel-layout';
import { Head, router, useForm } from '@inertiajs/react';
import { Pencil, Plus, ReceiptIndianRupee, Repeat, Trash2 } from 'lucide-react';
import React, { useState } from 'react';

const catLabel: any = { rent: 'Branch rent', electricity: 'Electricity', water: 'Water', staff_salary: 'Staff salary', maintenance: 'Maintenance', cleaning: 'Cleaning', internet: 'Internet / WiFi', other: 'Other' };

export default function Expenses({ branches, expenses, templates, stats, categories, filters }: any) {
    const [edit, setEdit] = useState<any>(null);
    const form = useForm({ branch_id: branches[0]?.id ?? '', category: 'rent', title: '', amount: '', expense_date: new Date().toISOString().slice(0, 10), payment_mode: 'bank', notes: '' });
    const tpl = useForm({ branch_id: branches[0]?.id ?? '', category: 'rent', title: '', amount: '', day_of_month: 1, payment_mode: 'bank' });
    const editForm = useForm<any>({});
    const go = (patch: any) => router.get('/panel/expenses', { ...filters, ...patch }, { preserveScroll: true });
    const openEdit = (x: any) => {
        setEdit(x);
        editForm.setData({ branch_id: x.branch_id, category: x.category, title: x.title, amount: x.amount,
            expense_date: x.expense_date?.slice(0, 10), payment_mode: x.payment_mode ?? 'bank', notes: x.notes ?? '' });
    };
    const fields = (f: any, recurring = false) => (<>
        <label className="sf-label mt-4">Branch</label>
        <select className="sf-input" value={f.data.branch_id} onChange={(e) => f.setData('branch_id', e.target.value)}>
            {branches.map((b: any) => <option key={b.id} value={b.id}>{b.name} · {b.city}</option>)}
        </select>
        <label className="sf-label mt-4">Category</label>
        <div className="flex flex-wrap gap-2">
            {categories.map((c: string) => (
                <button type="button" key={c} onClick={() => f.setData('category', c)}
                    className={`sf-chip ${f.data.category === c ? 'bg-[#14532d] text-[#fef3c7]' : 'bg-[#f2f7f0] text-[#14532d]'}`}>{catLabel[c]}</button>
            ))}
        </div>
        <label className="sf-label mt-4">Title</label>
        <input className="sf-input" required maxLength={160} value={f.data.title}
            placeholder={recurring ? 'e.g. Monthly branch rent' : 'e.g. June electricity bill'}
            onChange={(e) => f.setData('title', e.target.value)} />
        <div className="mt-4 grid grid-cols-2 gap-3">
            <div><label className="sf-label">Amount ₹</label>
                <input type="number" min={1} required className="sf-input" value={f.data.amount}
                    onChange={(e) => f.setData('amount', e.target.value)} /></div>
            {recurring ? (
                <div><label className="sf-label">Day of month</label>
                    <input type="number" min={1} max={28} required className="sf-input" value={f.data.day_of_month}
                        onChange={(e) => f.setData('day_of_month', e.target.value)} /></div>
            ) : (
                <div><label className="sf-label">Date</label>
                    <input type="date" required className="sf-input" value={f.data.expense_date}
                        onChange={(e) => f.setData('expense_date', e.target.value)} /></div>
            )}
        </div>
        <label className="sf-label mt-4">Paid by</label>
        <select className="sf-input" value={f.data.payment_mode} onChange={(e) => f.setData('payment_mode', e.target.value)}>
            <option value="bank">Bank transfer</option><option value="upi">UPI</option>
            <option value="cash">Cash</option><option value="card">Card</option>
        </select>
    </>);

    return (
        <PanelLayout title="Branch Expenses" sub="Rent, electricity, salary and running costs — recurring ones auto-create monthly">
            <Head title="Expenses" />
            <div className="grid grid-cols-2 gap-3 lg:grid-cols-4">
                {[['Expenses this month', inr(stats.month_total)], ['Rent this month', inr(stats.month_rent)],
                  ['Recurring templates', templates.filter((t: any) => t.is_active).length],
                  ['Branches', branches.length]].map(([label, value]: any) => (
                    <div key={label} className="rounded-3xl border border-slate-200 bg-white p-5">
                        <p className="text-2xl font-black text-slate-900">{value}</p>
                        <p className="mt-0.5 text-[11px] font-extrabold uppercase tracking-wide text-slate-500">{label}</p>
                    </div>
                ))}
            </div>

            <div className="mt-5 grid items-start gap-5 xl:grid-cols-[400px_1fr]">
                <div className="space-y-5">
                    <form className="rounded-3xl border border-slate-200 bg-white p-6"
                        onSubmit={(e) => { e.preventDefault(); form.post('/panel/expenses', { preserveScroll: true, onSuccess: () => form.reset('title', 'amount', 'notes') }); }}>
                        <h2 className="flex items-center gap-2 font-black text-slate-900"><ReceiptIndianRupee size={18} className="text-[#14532d]" /> Add expense</h2>
                        {fields(form)}
                        <label className="sf-label mt-4">Notes</label>
                        <input className="sf-input" value={form.data.notes} onChange={(e) => form.setData('notes', e.target.value)} />
                        <button disabled={form.processing} className="sf-pbtn sf-pbtn-primary mt-5 w-full"><Plus size={16} /> Record Expense</button>
                    </form>

                    <form className="rounded-3xl border border-slate-200 bg-white p-6"
                        onSubmit={(e) => { e.preventDefault(); tpl.post('/panel/expenses/templates', { preserveScroll: true, onSuccess: () => tpl.reset('title', 'amount') }); }}>
                        <h2 className="flex items-center gap-2 font-black text-slate-900"><Repeat size={18} className="text-[#14532d]" /> Recurring monthly</h2>
                        <p className="mt-1 text-sm font-medium text-slate-500">Rent, salary, internet — created automatically every month.</p>
                        {fields(tpl, true)}
                        <button disabled={tpl.processing} className="sf-pbtn sf-pbtn-primary mt-5 w-full"><Repeat size={16} /> Save Recurring</button>
                        {templates.length > 0 && (
                            <div className="mt-5 space-y-2 border-t border-dashed border-slate-200 pt-4">
                                {templates.map((t: any) => (
                                    <div key={t.id} className={`flex flex-wrap items-center justify-between gap-2 rounded-2xl px-4 py-2.5 text-sm ${t.is_active ? 'bg-[#f2f7f0]' : 'bg-slate-50 opacity-60'}`}>
                                        <span className="font-bold text-slate-900">{t.title}
                                            <span className="block text-[12px] font-semibold text-slate-500">{t.branch?.name} · {catLabel[t.category]} · day {t.day_of_month}</span></span>
                                        <span className="font-black text-[#14532d]">{inr(t.amount)}/mo</span>
                                        <span className="flex gap-3">
                                            <button type="button" onClick={() => router.post(`/panel/expenses/templates/${t.id}/toggle`, {}, { preserveScroll: true })}
                                                className="font-extrabold text-[#14532d] hover:underline">{t.is_active ? 'Pause' : 'Resume'}</button>
                                            <button type="button" onClick={() => confirm('Delete recurring template?') && router.post(`/panel/expenses/templates/${t.id}/delete`, {}, { preserveScroll: true })}
                                                className="font-extrabold text-red-600"><Trash2 size={15} /></button>
                                        </span>
                                    </div>
                                ))}
                            </div>
                        )}
                    </form>
                </div>

                <div className="rounded-3xl border border-slate-200 bg-white">
                    <div className="flex flex-wrap items-center gap-2.5 px-6 pt-6">
                        <h2 className="mr-2 font-black text-slate-900">Expense register</h2>
                        <select value={filters.branch_id ?? ''} onChange={(e) => go({ branch_id: e.target.value || undefined })} className="sf-input !w-auto font-bold">
                            <option value="">All branches</option>
                            {branches.map((b: any) => <option key={b.id} value={b.id}>{b.name}</option>)}
                        </select>
                        <select value={filters.category ?? ''} onChange={(e) => go({ category: e.target.value || undefined })} className="sf-input !w-auto font-bold">
                            <option value="">All categories</option>
                            {categories.map((c: string) => <option key={c} value={c}>{catLabel[c]}</option>)}
                        </select>
                        <input type="month" value={filters.month ?? ''} onChange={(e) => go({ month: e.target.value || undefined })} className="sf-input !w-auto font-bold" />
                    </div>
                    {expenses.data.length === 0 ? <Empty title="No expenses" sub="Record rent, electricity and salary to see true branch profit." /> : (
                        <div className="sf-table-wrap mt-3">
                            <table className="sf-table">
                                <thead><tr><th className="sf-th">Date</th><th className="sf-th">Expense</th><th className="sf-th">Branch</th><th className="sf-th">Paid by</th><th className="sf-th">Amount</th><th className="sf-th"></th></tr></thead>
                                <tbody>
                                    {expenses.data.map((x: any) => (
                                        <tr key={x.id}>
                                            <td className="sf-td font-bold text-slate-900">{new Date(x.expense_date).toLocaleDateString('en-IN', { day: 'numeric', month: 'short', year: 'numeric' })}</td>
                                            <td className="sf-td"><span className="mr-2 rounded-full bg-[#14532d] px-2 py-0.5 text-[10px] font-black uppercase text-[#fef3c7]">{catLabel[x.category]}</span>
                                                <b className="text-slate-900">{x.title}</b>
                                                {x.reference?.startsWith('recurring:') && <span className="ml-2 rounded-full bg-sky-100 px-2 py-0.5 text-[10px] font-black uppercase text-sky-800">Auto</span>}
                                                {x.notes && <span className="block text-[12px] font-medium text-slate-500">{x.notes}</span>}</td>
                                            <td className="sf-td">{x.branch?.name} · {x.branch?.city}</td>
                                            <td className="sf-td capitalize">{x.payment_mode ?? '—'}</td>
                                            <td className="sf-td font-black text-red-700">{inr(x.amount)}</td>
                                            <td className="sf-td text-right">
                                                <button onClick={() => openEdit(x)} className="mr-3 font-extrabold text-[#14532d] hover:underline"><Pencil size={14} className="inline" /> Edit</button>
                                                <button onClick={() => confirm('Delete this expense?') && router.post(`/panel/expenses/${x.id}/delete`, {}, { preserveScroll: true })}
                                                    className="font-extrabold text-red-600"><Trash2 size={15} className="inline" /></button>
                                            </td>
                                        </tr>
                                    ))}
                                </tbody>
                            </table>
                        </div>
                    )}
                    <div className="px-6 pb-6"><Pagination paginator={expenses} /></div>
                </div>
            </div>

            <Modal open={!!edit} onClose={() => setEdit(null)} title="Edit expense">
                {edit && (
                    <form onSubmit={(e) => { e.preventDefault(); editForm.post(`/panel/expenses/${edit.id}`, { preserveScroll: true, onSuccess: () => setEdit(null) }); }}>
                        {fields(editForm)}
                        <label className="sf-label mt-4">Notes</label>
                        <input className="sf-input" value={editForm.data.notes ?? ''} onChange={(e) => editForm.setData('notes', e.target.value)} />
                        <button disabled={editForm.processing} className="sf-pbtn sf-pbtn-primary mt-5 w-full">Save Expense</button>
                    </form>
                )}
            </Modal>
        </PanelLayout>
    );
}
