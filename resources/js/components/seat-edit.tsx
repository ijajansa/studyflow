import { Modal } from '@/components/ui';
import { useForm } from '@inertiajs/react';
import React, { useEffect } from 'react';

export default function SeatEditModal({ seat, canManage, onClose }: any) {
    const form = useForm({
        seat_number: '', section: '', row_label: '', seat_type: 'standard', status: 'active',
        has_locker: true, locker_number: '', has_charging: true, has_light: true,
    });
    useEffect(() => {
        if (seat) form.setData({
            seat_number: seat.seat_number, section: seat.section, row_label: seat.row_label ?? '',
            seat_type: seat.seat_type, status: seat.status, has_locker: !!seat.has_locker,
            locker_number: seat.locker_number ?? '', has_charging: !!seat.has_charging, has_light: !!seat.has_light,
        });
    }, [seat?.id]);
    if (!seat) return null;
    const submit = (e: any) => {
        e.preventDefault();
        const payload = canManage ? form.data : { status: form.data.status };
        form.transform(() => payload);
        form.post(`/panel/seats/${seat.id}`, { preserveScroll: true, onSuccess: () => { form.transform((d: any) => d); onClose(); } });
    };
    return (
        <Modal open onClose={onClose} title={`Seat ${seat.seat_number}`}>
            <form onSubmit={submit} className="space-y-4">
                <div className="grid grid-cols-2 gap-4">
                    <div><label className="sf-label">Seat number</label>
                        <input disabled={!canManage} value={form.data.seat_number} onChange={(e) => form.setData('seat_number', e.target.value)} className="sf-input" />
                        {form.errors.seat_number && <span className="sf-error">{form.errors.seat_number}</span>}</div>
                    <div><label className="sf-label">Section</label>
                        <input disabled={!canManage} value={form.data.section} onChange={(e) => form.setData('section', e.target.value)} className="sf-input" /></div>
                    <div><label className="sf-label">Row</label>
                        <input disabled={!canManage} value={form.data.row_label} onChange={(e) => form.setData('row_label', e.target.value)} className="sf-input" /></div>
                    <div><label className="sf-label">Seat type</label>
                        <select disabled={!canManage} value={form.data.seat_type} onChange={(e) => form.setData('seat_type', e.target.value)} className="sf-input">
                            <option value="standard">Standard</option><option value="premium">Premium</option>
                        </select></div>
                    <div><label className="sf-label">Status</label>
                        <select value={form.data.status} onChange={(e) => form.setData('status', e.target.value)} className="sf-input">
                            <option value="active">Active</option><option value="maintenance">Maintenance</option><option value="disabled">Disabled</option>
                        </select></div>
                    <div><label className="sf-label">Locker number</label>
                        <input disabled={!canManage} value={form.data.locker_number} onChange={(e) => form.setData('locker_number', e.target.value)} className="sf-input" placeholder="L-01" /></div>
                </div>
                <div className="grid grid-cols-3 gap-3">
                    {[['has_locker', 'Locker'], ['has_charging', 'Charging'], ['has_light', 'Desk light']].map(([key, label]) => (
                        <label key={key} className="flex items-center justify-between gap-2 rounded-xl bg-[#f6f8f3] px-3 py-2.5 text-[13px] font-bold text-slate-700">
                            {label}
                            <input type="checkbox" disabled={!canManage} checked={(form.data as any)[key]}
                                onChange={(e) => form.setData(key as any, e.target.checked)} className="h-4 w-4 accent-[#14532d]" />
                        </label>
                    ))}
                </div>
                {!canManage && <p className="rounded-xl bg-[#fffbeb] px-3 py-2 text-[13px] font-semibold text-amber-800">As branch manager you can change seat status. Other details are managed by the owner.</p>}
                <button disabled={form.processing} className="sf-pbtn sf-pbtn-primary w-full">Save Seat</button>
            </form>
        </Modal>
    );
}
