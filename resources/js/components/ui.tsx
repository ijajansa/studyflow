import { Link, usePage } from '@inertiajs/react';
import { Armchair, CheckCircle2, ChevronLeft, ChevronRight, KeyRound, VolumeX, XCircle } from 'lucide-react';
import React from 'react';

export function Logo({ light = false }: { light?: boolean }) {
    return (
        <Link href="/" className="flex items-center gap-2.5">
            <span className="grid h-10 w-10 shrink-0 place-items-center rounded-2xl bg-[#14532d] text-[#fef3c7] shadow-lg">
                <Armchair size={20} />
            </span>
            <span className="leading-none">
                <span className={`block text-[19px] font-black tracking-tight ${light ? 'text-white' : 'text-[#14532d]'}`}>StudyFlow</span>
                <span className={`mt-0.5 block text-[10px] font-extrabold uppercase tracking-[.18em] ${light ? 'text-[#fef3c7]/80' : 'text-[#14532d]/60'}`}>Study Library</span>
            </span>
        </Link>
    );
}

export function Flash() {
    const { flash } = usePage<any>().props;
    if (!flash?.success && !flash?.error && !flash?.temp_password) return null;
    return (
        <div className="mb-5 space-y-3">
            {flash.success && (
                <div className="flex items-start gap-2.5 rounded-2xl border border-emerald-200 bg-emerald-50 px-4 py-3 text-sm font-semibold text-emerald-900">
                    <CheckCircle2 size={18} className="mt-0.5 shrink-0 text-emerald-600" /> {flash.success}
                </div>
            )}
            {flash.error && (
                <div className="flex items-start gap-2.5 rounded-2xl border border-red-200 bg-red-50 px-4 py-3 text-sm font-semibold text-red-900">
                    <XCircle size={18} className="mt-0.5 shrink-0 text-red-500" /> {flash.error}
                </div>
            )}
            {flash.temp_password && (
                <div className="flex flex-wrap items-center gap-3 rounded-2xl border border-amber-300 bg-[#fffbeb] px-4 py-3 text-sm font-semibold text-amber-900">
                    <KeyRound size={18} className="text-amber-600" />
                    Temporary password (shown once): <code className="rounded-lg bg-white px-3 py-1 font-mono text-base font-black tracking-wider text-[#14532d]">{flash.temp_password}</code>
                </div>
            )}
        </div>
    );
}

export function Pagination({ paginator }: { paginator: any }) {
    if (!paginator || paginator.last_page <= 1) return null;
    return (
        <div className="mt-5 flex flex-wrap items-center justify-between gap-3">
            <p className="text-[13px] font-semibold text-slate-500">
                Showing {paginator.from ?? 0}–{paginator.to ?? 0} of {paginator.total}
            </p>
            <div className="flex flex-wrap gap-1.5">
                {paginator.links.map((l: any, i: number) => (
                    <Link key={i} href={l.url ?? '#'} preserveScroll
                        className={`grid min-h-9 min-w-9 place-items-center rounded-lg px-2.5 text-[13px] font-bold transition ${l.active ? 'bg-[#14532d] text-[#fef3c7]' : l.url ? 'bg-white text-slate-700 ring-1 ring-slate-200 hover:ring-[#14532d]' : 'cursor-not-allowed bg-slate-50 text-slate-300'}`}>
                        {l.label.includes('Previous') ? <ChevronLeft size={16} /> : l.label.includes('Next') ? <ChevronRight size={16} /> : <span dangerouslySetInnerHTML={{ __html: l.label }} />}
                    </Link>
                ))}
            </div>
        </div>
    );
}

export function Empty({ title, sub }: { title: string; sub?: string }) {
    return (
        <div className="px-6 py-14 text-center">
            <VolumeX className="mx-auto text-[#14532d]/30" size={40} />
            <p className="mt-3 font-black text-slate-800">{title}</p>
            {sub && <p className="mx-auto mt-1 max-w-md text-sm text-slate-500">{sub}</p>}
        </div>
    );
}

export function Modal({ open, onClose, title, children, wide }: any) {
    if (!open) return null;
    return (
        <div className="fixed inset-0 z-50 overflow-y-auto bg-[#052e16]/60 p-4 backdrop-blur-sm" onClick={onClose}>
            <div className={`mx-auto my-8 w-full ${wide ? 'max-w-3xl' : 'max-w-lg'} rounded-3xl bg-white p-6 shadow-2xl`} onClick={(e) => e.stopPropagation()}>
                <div className="mb-5 flex items-start justify-between gap-4">
                    <h3 className="text-lg font-black text-slate-900">{title}</h3>
                    <button onClick={onClose} className="rounded-full bg-slate-100 px-3 py-1 text-sm font-bold text-slate-600 hover:bg-slate-200">✕</button>
                </div>
                {children}
            </div>
        </div>
    );
}

export const badgeCls = (kind: string) => ({
    active: 'bg-emerald-100 text-emerald-800', inactive: 'bg-slate-200 text-slate-600',
    disabled: 'bg-slate-200 text-slate-600', maintenance: 'bg-amber-100 text-amber-800',
    premium: 'bg-[#fef3c7] text-amber-800', standard: 'bg-[#e2efe0] text-[#14532d]',
    superadmin: 'bg-[#14532d] text-[#fef3c7]', owner: 'bg-[#e2efe0] text-[#14532d]',
    manager: 'bg-sky-100 text-sky-800', student: 'bg-violet-100 text-violet-800',
    custom: 'bg-amber-100 text-amber-800',
} as any)[kind] ?? 'bg-slate-100 text-slate-700';
