import QRCode from 'qrcode';
import React, { useEffect, useState } from 'react';

/** Real QR code rendered locally (no external service). */
export default function QrCode({ value, size = 140, label }: { value: string; size?: number; label?: string }) {
    const [src, setSrc] = useState<string>('');
    useEffect(() => {
        let live = true;
        QRCode.toDataURL(value, { width: size * 2, margin: 1, color: { dark: '#052e16', light: '#ffffff' } })
            .then((url) => live && setSrc(url)).catch(() => {});
        return () => { live = false; };
    }, [value, size]);
    return (
        <span className="inline-block text-center">
            {src
                ? <img src={src} width={size} height={size} alt={label ?? 'QR code'} className="rounded-2xl ring-1 ring-slate-200" />
                : <span className="grid place-items-center rounded-2xl bg-slate-100 text-xs font-bold text-slate-400" style={{ width: size, height: size }}>QR…</span>}
            {label && <span className="mt-1.5 block text-[11px] font-extrabold uppercase tracking-wide text-slate-500">{label}</span>}
        </span>
    );
}
