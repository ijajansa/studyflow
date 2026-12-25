import { badgeCls, Empty, Modal, Pagination } from '@/components/ui';
import PanelLayout from '@/layouts/panel-layout';
import { Head, router, useForm } from '@inertiajs/react';
import { Pencil, Plus, Search } from 'lucide-react';
import React, { useState } from 'react';

export default function Managers({ managers, branches, filters }: any) {
    const [search, setSearch] = useState(filters.search ?? '');
    const [createOpen, setCreateOpen] = useState(false);
    const [edit, setEdit] = useState<any>(null);
    const create = useForm({ name: '', email: '', phone: '', branch_id: branches[0]?.id ?? '' });
    const editForm = useForm({ name: '', phone: '', branch_id: '', is_active: true });
    const openEdit = (m: any) => { setEdit(m); editForm.setData({ name: m.name, phone: m.phone ?? '', branch_id: m.branch_id, is_active: !!m.is_active }); };
    const branchSelect = (form: any) => (
        <div><label className="sf-label">Assigned branch</label>
            <select value={form.data.branch_id} onChange={(e) => form.setData('branch_id', e.target.value)} className="sf-input">
                {branches.map((b: any) => <option key={b.id} value={b.id}>{b.name} · {b.city}</option>)}
            </select>
            {form.errors.branch_id && <span className="sf-error">{form.errors.branch_id}</span>}</div>
    );
    return (
        <PanelLayout title="Branch Managers" sub="Each manager is scoped to exactly one branch"
            actions={<button onClick={() => setCreateOpen(true)} className="sf-pbtn sf-pbtn-primary"><Plus size={16} /> Add Manager</button>}>
            <Head title="Branch Managers" />
            <div className="rounded-3xl border border-slate-200 bg-white p-5">
                <div className="flex max-w-md items-center gap-2">
                    <div className="relative flex-1">
                        <Search size={16} className="absolute left-3 top-1/2 -translate-y-1/2 text-slate-400" />
                        <input value={search} onChange={(e) => setSearch(e.target.value)}
                            onKeyDown={(e) => e.key === 'Enter' && router.get('/panel/managers', { search: search || undefined }, { preserveState: true })}
                            placeholder="Search name or email…" className="sf-input !pl-9" />
                    </div>
                    <button onClick={() => router.get('/panel/managers', { search: search || undefined }, { preserveState: true })} className="sf-pbtn sf-pbtn-ghost">Search</button>
                </div>
                <div className="sf-table-wrap mt-4">
                    <table className="sf-table">
                        <thead><tr><th className="sf-th">Manager</th><th className="sf-th">Branch</th><th className="sf-th">Phone</th><th className="sf-th">Status</th><th className="sf-th text-right">Actions</th></tr></thead>
                        <tbody>
                            {managers.data.map((m: any) => (
                                <tr key={m.id}>
                                    <td className="sf-td"><p className="font-black text-slate-900">{m.name}</p><p className="text-[13px] text-slate-500">{m.email}</p></td>
                                    <td className="sf-td font-semibold">{m.branch ? `${m.branch.name} · ${m.branch.city}` : '—'}</td>
                                    <td className="sf-td">{m.phone || '—'}</td>
                                    <td className="sf-td"><span className={`sf-badge ${badgeCls(m.is_active ? 'active' : 'inactive')}`}>{m.is_active ? 'Active' : 'Inactive'}</span></td>
                                    <td className="sf-td text-right"><button onClick={() => openEdit(m)} className="sf-pbtn sf-pbtn-ghost !px-3 !py-2"><Pencil size={14} /> Edit</button></td>
                                </tr>
                            ))}
                        </tbody>
                    </table>
                    {managers.data.length === 0 && <Empty title="No branch managers yet" sub="Add a manager and assign them to one branch." />}
                </div>
                <Pagination paginator={managers} />
            </div>

            <Modal open={createOpen} onClose={() => setCreateOpen(false)} title="Add branch manager">
                <form onSubmit={(e) => { e.preventDefault(); create.post('/panel/managers', { onSuccess: () => { setCreateOpen(false); create.reset(); } }); }} className="space-y-4">
                    {[['Manager name', 'name', 'text'], ['Login email', 'email', 'email'], ['Phone', 'phone', 'tel']].map(([label, key, type]: any) => (
                        <div key={key}><label className="sf-label">{label}</label>
                            <input type={type} value={(create.data as any)[key]} onChange={(e) => create.setData(key, e.target.value)} className="sf-input" />
                            {(create.errors as any)[key] && <span className="sf-error">{(create.errors as any)[key]}</span>}</div>
                    ))}
                    {branchSelect(create)}
                    <p className="rounded-xl bg-[#fffbeb] px-3 py-2 text-[13px] font-semibold text-amber-800">A temporary password is generated and shown once after saving.</p>
                    <button disabled={create.processing} className="sf-pbtn sf-pbtn-primary w-full">Create Manager</button>
                </form>
            </Modal>

            <Modal open={!!edit} onClose={() => setEdit(null)} title={`Edit ${edit?.name ?? ''}`}>
                <form onSubmit={(e) => { e.preventDefault(); editForm.post(`/panel/managers/${edit.id}`, { onSuccess: () => setEdit(null) }); }} className="space-y-4">
                    <div><label className="sf-label">Name</label><input value={editForm.data.name} onChange={(e) => editForm.setData('name', e.target.value)} className="sf-input" /></div>
                    <div><label className="sf-label">Phone</label><input value={editForm.data.phone} onChange={(e) => editForm.setData('phone', e.target.value)} className="sf-input" /></div>
                    {branchSelect(editForm)}
                    <label className="flex items-center gap-2 text-sm font-bold text-slate-700">
                        <input type="checkbox" checked={editForm.data.is_active} onChange={(e) => editForm.setData('is_active', e.target.checked)} className="h-4 w-4 accent-[#14532d]" /> Active (can login)
                    </label>
                    <button disabled={editForm.processing} className="sf-pbtn sf-pbtn-primary w-full">Save Manager</button>
                </form>
            </Modal>
        </PanelLayout>
    );
}
