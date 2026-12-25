export type SfTheme = { key: string; label: string; gradient: string; accent: string; cream: string; soft: string };
export const THEMES: SfTheme[] = [
    { key: 'deep-green', label: 'Deep Green + Cream', gradient: 'linear-gradient(160deg,#052e16 0%,#0f4023 42%,#14532d 74%,#166534 100%)', accent: '#14532d', cream: '#fef3c7', soft: '#e2efe0' },
    { key: 'indigo-amber', label: 'Indigo + Amber', gradient: 'linear-gradient(160deg,#1e1b4b 0%,#312e81 45%,#4338ca 100%)', accent: '#4338ca', cream: '#fde68a', soft: '#e0e7ff' },
    { key: 'terracotta', label: 'Terracotta + Sand', gradient: 'linear-gradient(160deg,#431407 0%,#7c2d12 45%,#9a3412 100%)', accent: '#9a3412', cream: '#ffedd5', soft: '#ffedd5' },
    { key: 'teal-coral', label: 'Teal + Coral', gradient: 'linear-gradient(160deg,#042f2e 0%,#0f766e 50%,#115e59 100%)', accent: '#0f766e', cream: '#fecdd3', soft: '#ccfbf1' },
    { key: 'royal-purple', label: 'Royal Purple + Gold', gradient: 'linear-gradient(160deg,#2e1065 0%,#581c87 50%,#7e22ce 100%)', accent: '#7e22ce', cream: '#fde68a', soft: '#f3e8ff' },
    { key: 'midnight-blue', label: 'Midnight Blue + Sky', gradient: 'linear-gradient(160deg,#020617 0%,#0c2d57 50%,#075985 100%)', accent: '#075985', cream: '#bae6fd', soft: '#e0f2fe' },
    { key: 'rose-maroon', label: 'Rose Maroon + Peach', gradient: 'linear-gradient(160deg,#4c0519 0%,#881337 50%,#9f1239 100%)', accent: '#9f1239', cream: '#fed7aa', soft: '#ffe4e6' },
];
export const themeByKey = (key?: string): SfTheme => THEMES.find((t) => t.key === key) ?? THEMES[0];
