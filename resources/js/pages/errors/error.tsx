import { Logo } from '@/components/ui';
import { Head, Link } from '@inertiajs/react';
import React from 'react';

export default function ErrorPage({ status }: any) {
    const copy: any = {
        403: ['Not allowed here', 'Your account does not have access to this page. Students use the public site and My Account — there is no student backend panel.'],
        404: ['Page not found', 'This branch, seat or page does not exist — or it belongs to another library owner.'],
        419: ['Session expired', 'Please refresh the page and try again.'],
        500: ['Something went wrong', 'Please try again in a moment.'],
        503: ['Under maintenance', 'StudyFlow will be back shortly.'],
    };
    const [title, sub] = copy[status] ?? copy[500];
    return (
        <div className="flex min-h-screen items-center justify-center bg-[#fffbeb] px-4">
            <Head title={`${status} — ${title}`} />
            <div className="w-full max-w-md text-center">
                <div className="flex justify-center"><Logo /></div>
                <p className="mt-10 font-serif text-7xl font-black text-[#14532d]">{status}</p>
                <h1 className="mt-2 text-2xl font-black text-slate-900">{title}</h1>
                <p className="mt-2 text-sm leading-relaxed text-slate-500">{sub}</p>
                <Link href="/" className="sf-btn sf-btn-primary mt-7">Back to Home</Link>
            </div>
        </div>
    );
}
