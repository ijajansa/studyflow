import { Logo } from '@/components/ui';
import { Head, Link, useForm } from '@inertiajs/react';
import { Armchair } from 'lucide-react';
import React from 'react';

export default function Register({ redirect }: any) {
    const form = useForm({ name: '', email: '', phone: '', password: '', password_confirmation: '', redirect: redirect ?? '' });
    const submit = (e: any) => { e.preventDefault(); form.post('/register'); };
    const field = (label: string, key: string, type = 'text', placeholder = '') => (
        <div><label className="sf-label">{label}</label>
            <input type={type} value={(form.data as any)[key]} onChange={(e) => form.setData(key as any, e.target.value)} className="sf-input" placeholder={placeholder} />
            {(form.errors as any)[key] && <span className="sf-error">{(form.errors as any)[key]}</span>}</div>
    );
    return (
        <div className="grid min-h-screen lg:grid-cols-2">
            <Head title="Create student account" />
            <div className="flex items-center justify-center bg-[#fffbeb] px-4 py-12">
                <div className="w-full max-w-md">
                    <Logo />
                    <h2 className="mt-8 text-2xl font-black text-slate-900">Create your student account</h2>
                    <p className="mt-1 text-sm text-slate-500">Free forever. Book seats, see your plans and renewals here.</p>
                    <form onSubmit={submit} className="mt-6 space-y-4">
                        {field('Full name', 'name', 'text', 'Your name')}
                        {field('Email', 'email', 'email', 'you@example.com')}
                        {field('Mobile number (optional)', 'phone', 'tel', '98XXXXXXXX')}
                        {field('Password', 'password', 'password', 'Minimum 8 characters')}
                        {field('Confirm password', 'password_confirmation', 'password', 'Repeat password')}
                        <button disabled={form.processing} className="sf-btn sf-btn-primary w-full !rounded-2xl !py-3.5"><Armchair size={17} /> Create Account</button>
                    </form>
                    <p className="mt-6 text-center text-sm font-semibold text-slate-500">
                        Already have an account? <Link href={redirect ? `/login?redirect=${encodeURIComponent(redirect)}` : '/login'} className="font-extrabold text-[#14532d] underline">Login</Link>
                    </p>
                </div>
            </div>
            <div className="relative hidden lg:block">
                <img src="/images/branch-pune.svg" alt="" className="absolute inset-0 h-full w-full object-cover" />
                <div className="sf-hero-overlay absolute inset-0" />
                <div className="relative flex h-full flex-col justify-end p-12">
                    <h1 className="font-serif text-5xl font-black leading-tight text-white">Silence in.<br /><span className="text-[#fef3c7]">Results out.</span></h1>
                    <p className="mt-3 max-w-md text-emerald-50/90">Morning to 24 hours — your slot, your seat, your locker.</p>
                </div>
            </div>
        </div>
    );
}
