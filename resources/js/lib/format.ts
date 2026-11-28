const TZ = 'America/Sao_Paulo';

export function money(cents: number): string {
    return (cents / 100).toLocaleString('pt-BR', { style: 'currency', currency: 'BRL' });
}

export function priceLabel(cents: number | null): string {
    if (cents === null) return '';
    return cents === 0 ? 'Grátis' : money(cents);
}

/** "sáb, 14 dez · 22h00" */
export function eventDate(iso: string): string {
    const d = new Date(iso);
    const day = d.toLocaleDateString('pt-BR', { timeZone: TZ, weekday: 'short', day: '2-digit', month: 'short' }).replace(/\./g, '');
    return `${day} · ${time(iso)}`;
}

/** "22h00" */
export function time(iso: string): string {
    const [h, m] = new Date(iso).toLocaleTimeString('pt-BR', { timeZone: TZ, hour: '2-digit', minute: '2-digit' }).split(':');
    return `${h}h${m}`;
}

/** "14/12/2026 22:00" */
export function dateTime(iso: string): string {
    return new Date(iso).toLocaleString('pt-BR', { timeZone: TZ, dateStyle: 'short', timeStyle: 'short' });
}

export function sameDay(a: string, b: string): boolean {
    const f = (iso: string) => new Date(iso).toLocaleDateString('pt-BR', { timeZone: TZ });
    return f(a) === f(b);
}

export function dayMonth(iso: string): { day: string; month: string } {
    const d = new Date(iso);
    return {
        day: d.toLocaleDateString('pt-BR', { timeZone: TZ, day: '2-digit' }),
        month: d.toLocaleDateString('pt-BR', { timeZone: TZ, month: 'short' }).replace('.', ''),
    };
}

export function ageLabel(minAge: number): string {
    return minAge === 0 ? 'Livre' : `${minAge}+`;
}

/** Cor de texto legível sobre um fundo (mesma regra do PHP). */
export function textOn(hex: string): string {
    const h = hex.replace('#', '');
    if (h.length !== 6) return '#ffffff';
    const [r, g, b] = [0, 2, 4].map((i) => parseInt(h.slice(i, i + 2), 16));
    return 0.299 * r + 0.587 * g + 0.114 * b > 160 ? '#15121b' : '#ffffff';
}

export function maskCpf(v: string): string {
    const d = v.replace(/\D/g, '').slice(0, 11);
    return d
        .replace(/^(\d{3})(\d)/, '$1.$2')
        .replace(/^(\d{3})\.(\d{3})(\d)/, '$1.$2.$3')
        .replace(/\.(\d{3})(\d{1,2})$/, '.$1-$2');
}

export function maskPhone(v: string): string {
    const d = v.replace(/\D/g, '').slice(0, 11);
    if (d.length <= 2) return d ? `(${d}` : '';
    if (d.length <= 6) return `(${d.slice(0, 2)}) ${d.slice(2)}`;
    if (d.length <= 10) return `(${d.slice(0, 2)}) ${d.slice(2, 6)}-${d.slice(6)}`;
    return `(${d.slice(0, 2)}) ${d.slice(2, 7)}-${d.slice(7)}`;
}
