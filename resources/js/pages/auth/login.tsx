import { Logo } from '@/components/ui';
import { Head, Link, useForm } from '@inertiajs/react';
import { LogIn } from 'lucide-react';
import React from 'react';

export default function Login({ redirect }: any) {
    const form = useForm({ email: '', password: '', remember: false, redirect: redirect ?? '' });
    const submit = (e: any) => { e.preventDefault(); form.post('/login'); };
    return (
        <div className="grid min-h-screen lg:grid-cols-2">
            <Head title="Login" />
            <div className="relative hidden lg:block">
                <img src="/images/hero-study.svg" alt="" className="absolute inset-0 h-full w-full object-cover" />
                <div className="sf-hero-overlay absolute inset-0" />
                <div className="relative flex h-full flex-col justify-end p-12">
                    <h1 className="font-serif text-5xl font-black leading-tight text-white">Back to<br /><span className="text-[#fef3c7]">your seat.</span></h1>
                    <p className="mt-3 max-w-md text-emerald-50/90">Students, library owners and branch managers — one calm login for everyone.</p>
                </div>
            </div>
            <div className="flex items-center justify-center bg-[#fffbeb] px-4 py-12">
                <div className="w-full max-w-md">
                    <Logo />
                    <h2 className="mt-8 text-2xl font-black text-slate-900">Welcome back</h2>
                    <p className="mt-1 text-sm text-slate-500">Login to continue to StudyFlow.</p>
                    <form onSubmit={submit} className="mt-6 space-y-4">
                        <div><label className="sf-label">Email</label>
                            <input type="email" required value={form.data.email} onChange={(e) => form.setData('email', e.target.value)} className="sf-input" placeholder="you@example.com" />
                            {form.errors.email && <span className="sf-error">{form.errors.email}</span>}</div>
                        <div><label className="sf-label">Password</label>
                            <input type="password" required value={form.data.password} onChange={(e) => form.setData('password', e.target.value)} className="sf-input" placeholder="Your password" />
                            {form.errors.password && <span className="sf-error">{form.errors.password}</span>}</div>
                        <label className="flex items-center gap-2 text-sm font-semibold text-slate-600">
                            <input type="checkbox" checked={form.data.remember} onChange={(e) => form.setData('remember', e.target.checked)} className="h-4 w-4 accent-[#14532d]" /> Remember me
                        </label>
                        <button disabled={form.processing} className="sf-btn sf-btn-primary w-full !rounded-2xl !py-3.5"><LogIn size={17} /> Login</button>
                    </form>
                    <p className="mt-6 text-center text-sm font-semibold text-slate-500">
                        New student? <Link href={redirect ? `/register?redirect=${encodeURIComponent(redirect)}` : '/register'} className="font-extrabold text-[#14532d] underline">Create a free account</Link>
                    </p>
                    <div className="mt-6 rounded-2xl border border-[#14532d]/15 bg-white p-4 text-[13px] leading-relaxed text-slate-600">
                        <p className="font-black text-[#14532d]">Demo logins (password: password)</p>
                        <p className="mt-1">superadmin@studyflow.test · owner.pune@studyflow.test<br />manager.pune@studyflow.test · student@studyflow.test</p>
                    </div>
                </div>
            </div>
        </div>
    );
}
