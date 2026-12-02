import type {
    CSSProperties,
    InputHTMLAttributes,
    ReactNode,
    SelectHTMLAttributes,
    TextareaHTMLAttributes,
} from 'react';

export function Card({
    children,
    className = '',
    style,
}: {
    children: ReactNode;
    className?: string;
    style?: CSSProperties;
}) {
    return (
        <section className={`card ${className}`} style={style}>
            {children}
        </section>
    );
}

export function Badge({
    children,
    tone = 'default',
}: {
    children: ReactNode;
    tone?: 'default' | 'neutral' | 'success' | 'warning' | 'muted' | 'danger' | 'info';
}) {
    return <span className={`badge badge-${tone}`}>{children}</span>;
}

export function PageHeader({
    eyebrow,
    title,
    subtitle,
    actions,
}: {
    eyebrow?: string;
    title: string;
    subtitle?: string;
    actions?: ReactNode;
}) {
    return (
        <div className="page-heading">
            <div>
                {eyebrow && <p className="eyebrow">{eyebrow}</p>}
                <h2>{title}</h2>
                {subtitle && <p>{subtitle}</p>}
            </div>
            {actions && <div className="action-row">{actions}</div>}
        </div>
    );
}

export function StatCard({
    label,
    value,
    hint,
}: {
    label: string;
    value: ReactNode;
    hint?: ReactNode;
}) {
    return (
        <Card className="stat-card">
            <p style={{ fontSize: 12, fontWeight: 700, textTransform: 'uppercase', letterSpacing: '0.06em', color: 'var(--muted)' }}>
                {label}
            </p>
            <strong style={{ display: 'block', fontSize: 26, fontWeight: 800, margin: '8px 0 4px', letterSpacing: '-0.02em' }}>
                {value}
            </strong>
            {hint && <small style={{ color: 'var(--muted)', fontSize: 12 }}>{hint}</small>}
        </Card>
    );
}

export function FieldError({ message }: { message?: string }) {
    if (!message) {
        return null;
    }

    return <small className="error" style={{ color: 'var(--danger)', display: 'block', marginTop: 4 }}>{message}</small>;
}

export function Field({
    label,
    error,
    children,
    hint,
}: {
    label: string;
    error?: string;
    children: ReactNode;
    hint?: string;
}) {
    return (
        <label className="field">
            <span>{label}</span>
            {children}
            {hint && <small>{hint}</small>}
            {error && <small className="error">{error}</small>}
        </label>
    );
}

export function Input(p: InputHTMLAttributes<HTMLInputElement>) {
    return <input {...p} className={`input ${p.className ?? ''}`} />;
}

export function Select(p: SelectHTMLAttributes<HTMLSelectElement>) {
    return <select {...p} className={`input ${p.className ?? ''}`} />;
}

export function Textarea(p: TextareaHTMLAttributes<HTMLTextAreaElement>) {
    return <textarea {...p} className={`input textarea ${p.className ?? ''}`} />;
}

export function Button({
    children,
    variant = 'primary',
    ...p
}: React.ButtonHTMLAttributes<HTMLButtonElement> & {
    variant?: 'primary' | 'secondary' | 'danger' | 'ghost';
}) {
    return (
        <button {...p} className={`btn btn-${variant} ${p.className ?? ''}`}>
            {children}
        </button>
    );
}

export function Empty({ title, detail }: { title: string; detail: string }) {
    return (
        <div className="empty">
            <strong>{title}</strong>
            <p>{detail}</p>
        </div>
    );
}

export const formatNaira = (amount: number): string =>
    new Intl.NumberFormat('en-NG', {
        style: 'currency',
        currency: 'NGN',
        minimumFractionDigits: 2,
        maximumFractionDigits: 2,
    }).format(Number.isFinite(amount) ? amount : 0);

export const money = (n: number, currency = 'NGN'): string =>
    new Intl.NumberFormat('en-NG', {
        style: 'currency',
        currency: currency || 'NGN',
        minimumFractionDigits: 2,
        maximumFractionDigits: 2,
    }).format(Number.isFinite(n) ? n : 0);

export const date = (d?: string | null): string =>
    d ? new Intl.DateTimeFormat(undefined, { dateStyle: 'medium' }).format(new Date(d)) : '—';
