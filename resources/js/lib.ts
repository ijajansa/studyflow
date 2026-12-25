export const inr = (n: number | null | undefined) =>
    n === null || n === undefined ? '—' : '₹' + Number(n).toLocaleString('en-IN');
export const facilityIcon = (label: string) => label;
