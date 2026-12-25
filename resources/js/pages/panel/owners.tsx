import { badgeCls, Empty, Modal, Pagination } from '@/components/ui';
import PanelLayout from '@/layouts/panel-layout';
import { Head, router, useForm } from '@inertiajs/react';
import { KeyRound, Pencil, Plus, Search } from 'lucide-react';
import React, { useState } from 'react';

export default function Owners({ owners, filters }: any) {
    const [search, setSearch] = useState(filters.search ?? '');
    const [createOpen, setCreateOpen] = useState(false);
    const [edit, setEdit] = useState<any>(null);
    const create = useForm({ name: '', email: '', phone: '' });
    const editForm = useForm({ name: '', phone: '', is_active: true });
    const openEdit = (o: any) => { setEdit(o); editForm.setData({ name: o.name, phone: o.phone ?? '', is_active: !!o.is_active }); };
    return (
        <PanelLayout title="Library Owners" sub="Superadmin creates owners with a one-time temporary password"
            actions={<button onClick={() => setCreateOpen(true)} className="sf-pbtn sf-pbtn-primary"><Plus size={16} /> Add Owner</button>}>
            <Head title="Library Owners" />
            <div className="rounded-3xl border border-slate-200 bg-white p-5">
                <div className="flex max-w-md items-center gap-2">
                    <div className="relative flex-1">
                        <Search size={16} className="absolute left-3 top-1/2 -translate-y-1/2 text-slate-400" />
                        <input value={search} onChange={(e) => setSearch(e.target.value)}
                            onKeyDown={(e) => e.key === 'Enter' && router.get('/panel/owners', { search: search || undefined }, { preserveState: true })}
                            placeholder="Search name, email, phone…" className="sf-input !pl-9" />
                    </div>
                    <button onClick={() => router.get('/panel/owners', { search: search || undefined }, { preserveState: true })} className="sf-pbtn sf-pbtn-ghost">Search</button>
                </div>
                <div className="sf-table-wrap mt-4">
                    <table className="sf-table">
                        <thead><tr><th className="sf-th">Owner</th><th className="sf-th">Phone</th><th className="sf-th">Branches</th><th className="sf-th">Status</th><th className="sf-th text-right">Actions</th></tr></thead>
                        <tbody>
                            {owners.data.map((o: any) => (
                                <tr key={o.id}>
                                    <td className="sf-td"><p className="font-black text-slate-900">{o.name}</p><p className="text-[13px] text-slate-500">{o.email}</p></td>
                                    <td className="sf-td">{o.phone || '—'}</td>
                                    <td className="sf-td font-bold">{o.branches_count}</td>
                                    <td className="sf-td"><span className={`sf-badge ${badgeCls(o.is_active ? 'active' : 'inactive')}`}>{o.is_active ? 'Active' : 'Inactive'}</span></td>
                                    <td className="sf-td">
                                        <div className="flex justify-end gap-2">
                                            <button onClick={() => openEdit(o)} className="sf-pbtn sf-pbtn-ghost !px-3 !py-2"><Pencil size={14} /> Edit</button>
                                            <button onClick={() => confirm(`Reset password for ${o.name}?`) && router.post(`/panel/owners/${o.id}/reset-password`)} className="sf-pbtn sf-pbtn-ghost !px-3 !py-2"><KeyRound size={14} /> Reset password</button>
                                        </div>
                                    </td>
                                </tr>
                            ))}
                        </tbody>
                    </table>
                    {owners.data.length === 0 && <Empty title="No owners found" sub="Add your first library owner to start creating branches." />}
                </div>
                <Pagination paginator={owners} />
            </div>

            <Modal open={createOpen} onClose={() => setCreateOpen(false)} title="Add library owner">
                <form onSubmit={(e) => { e.preventDefault(); create.post('/panel/owners', { onSuccess: () => { setCreateOpen(false); create.reset(); } }); }} className="space-y-4">
                    {[['Owner name', 'name', 'text'], ['Login email', 'email', 'email'], ['Phone', 'phone', 'tel']].map(([label, key, type]: any) => (
                        <div key={key}><label className="sf-label">{label}</label>
                            <input type={type} value={(create.data as any)[key]} onChange={(e) => create.setData(key, e.target.value)} className="sf-input" />
                            {(create.errors as any)[key] && <span className="sf-error">{(create.errors as any)[key]}</span>}</div>
                    ))}
                    <p className="rounded-xl bg-[#fffbeb] px-3 py-2 text-[13px] font-semibold text-amber-800">A temporary password is generated and shown once after saving.</p>
                    <button disabled={create.processing} className="sf-pbtn sf-pbtn-primary w-full">Create Owner</button>
                </form>
            </Modal>

            <Modal open={!!edit} onClose={() => setEdit(null)} title={`Edit ${edit?.name ?? ''}`}>
                <form onSubmit={(e) => { e.preventDefault(); editForm.post(`/panel/owners/${edit.id}`, { onSuccess: () => setEdit(null) }); }} className="space-y-4">
                    <div><label className="sf-label">Name</label><input value={editForm.data.name} onChange={(e) => editForm.setData('name', e.target.value)} className="sf-input" /></div>
                    <div><label className="sf-label">Phone</label><input value={editForm.data.phone} onChange={(e) => editForm.setData('phone', e.target.value)} className="sf-input" /></div>
                    <label className="flex items-center gap-2 text-sm font-bold text-slate-700">
                        <input type="checkbox" checked={editForm.data.is_active} onChange={(e) => editForm.setData('is_active', e.target.checked)} className="h-4 w-4 accent-[#14532d]" /> Active (can login)
                    </label>
                    <button disabled={editForm.processing} className="sf-pbtn sf-pbtn-primary w-full">Save Owner</button>
                </form>
            </Modal>
        </PanelLayout>
    );
}
