import { FormEvent, useState } from 'react';
import { Link, router } from '@inertiajs/react';
import { ArrowLeft, CalendarRange, Printer } from 'lucide-react';
import AppLayout from '@/Layouts/AppLayout';
import { Badge, formatNaira, PageHeader } from '@/Components/UI';
import '../PetraWorkspace.css';

interface StatementContribution {
    id: string;
    date: string;
    contribution_type: string;
    amount: number;
    currency: string;
    payment_method: string;
    receipt_reference: string;
    status: string;
}

interface Props {
    statement: {
        reference: string;
        generated_at: string;
        period_label: string;
        date_from: string;
        date_to: string;
        member_name: string;
        member_email: string;
        total_verified: number;
        currency: string;
        by_type: { type: string; count: number; amount: number }[];
        contributions: StatementContribution[];
        disclaimer: string;
    };
}

export default function Statement({ statement }: Props) {
    const [period, setPeriod] = useState<'current_year' | 'previous_year' | 'custom'>('current_year');
    const [dateFrom, setDateFrom] = useState(statement.date_from);
    const [dateTo, setDateTo] = useState(statement.date_to);

    const handleFilter = (e: FormEvent) => {
        e.preventDefault();
        router.get('/my-giving/statement', { period, date_from: dateFrom, date_to: dateTo }, { preserveState: true });
    };

    return (
        <AppLayout title="Contribution Statement">
            <div className="petra-workspace statement-workspace">
                <PageHeader
                    eyebrow="Member stewardship statement"
                    title="Verified contribution statement"
                    subtitle={`${statement.period_label} · Reference ${statement.reference}`}
                    actions={
                        <div className="action-row">
                            <Link href="/my-giving" className="btn btn-secondary">
                                <ArrowLeft /> Back to My Giving
                            </Link>
                            <button type="button" className="btn btn-primary" onClick={() => window.print()}>
                                <Printer /> Print / Save PDF
                            </button>
                        </div>
                    }
                />

                <section className="panel">
                    <div className="panel-header">
                        <div>
                            <p className="eyebrow">Statement period</p>
                            <h2>Choose a reporting range</h2>
                        </div>
                        <CalendarRange />
                    </div>
                    <form onSubmit={handleFilter} className="toolbar">
                        <select value={period} onChange={(e) => setPeriod(e.target.value as typeof period)}>
                            <option value="current_year">Current calendar year</option>
                            <option value="previous_year">Previous calendar year</option>
                            <option value="custom">Custom date range</option>
                        </select>
                        {period === 'custom' && (
                            <>
                                <input type="date" value={dateFrom} onChange={(e) => setDateFrom(e.target.value)} />
                                <input type="date" value={dateTo} onChange={(e) => setDateTo(e.target.value)} />
                            </>
                        )}
                        <button type="submit" className="btn btn-secondary">Generate statement</button>
                    </form>
                </section>

                <section className="document-shell">
                    <div className="document-brand">
                        <div className="document-brand-main">
                            <img src="/images/petra-logo.png" alt="Petra logo" className="document-logo" />
                            <div>
                                <h2>Petra Church CRM</h2>
                                <p className="muted-line">Official Member Contribution Statement · NGN</p>
                            </div>
                        </div>
                        <div style={{ textAlign: 'right' }}>
                            <Badge tone="neutral">{statement.reference}</Badge>
                            <p className="muted-line" style={{ margin: '5px 0 0' }}>
                                Generated {new Date(statement.generated_at).toLocaleString()}
                            </p>
                        </div>
                    </div>

                    <div className="document-summary">
                        <div className="subpanel">
                            <p className="eyebrow">Issued for member</p>
                            <strong>{statement.member_name}</strong>
                            <span className="muted-line">{statement.member_email}</span>
                            <p className="muted-line" style={{ margin: '7px 0 0' }}>
                                {statement.date_from} to {statement.date_to}
                            </p>
                        </div>
                        <div className="subpanel">
                            <p className="eyebrow">Settled & verified total</p>
                            <strong style={{ display: 'block', marginTop: 4, fontSize: '1.7rem' }}>{formatNaira(statement.total_verified)}</strong>
                            <span className="muted-line">{statement.contributions.length} verified contribution(s) · Nigerian Naira</span>
                        </div>
                    </div>

                    {statement.by_type.length > 0 && (
                        <div className="document-section">
                            <h3 className="document-section-title">Summary by contribution type</h3>
                            <div className="table-wrap">
                                <table className="data-table">
                                    <thead><tr><th>Contribution type</th><th>Verified entries</th><th>Total amount (NGN)</th></tr></thead>
                                    <tbody>
                                        {statement.by_type.map((row) => (
                                            <tr key={row.type}><td><strong>{row.type}</strong></td><td>{row.count}</td><td><strong>{formatNaira(row.amount)}</strong></td></tr>
                                        ))}
                                    </tbody>
                                </table>
                            </div>
                        </div>
                    )}

                    <div className="document-section">
                        <h3 className="document-section-title">Itemized verified contributions</h3>
                        {statement.contributions.length === 0 ? (
                            <p className="empty-line">No verified contributions found for the selected statement period.</p>
                        ) : (
                            <div className="table-wrap">
                                <table className="data-table">
                                    <thead>
                                        <tr><th>Date</th><th>Contribution type</th><th>Payment method</th><th>Receipt reference</th><th>Status</th><th>Amount (NGN)</th></tr>
                                    </thead>
                                    <tbody>
                                        {statement.contributions.map((contribution) => (
                                            <tr key={contribution.id}>
                                                <td>{contribution.date}</td>
                                                <td>{contribution.contribution_type}</td>
                                                <td>{contribution.payment_method}</td>
                                                <td><code>{contribution.receipt_reference}</code></td>
                                                <td><Badge tone="success">{contribution.status}</Badge></td>
                                                <td><strong>{formatNaira(contribution.amount)}</strong></td>
                                            </tr>
                                        ))}
                                    </tbody>
                                </table>
                            </div>
                        )}
                    </div>

                    <div className="workspace-note" style={{ marginTop: 24 }}>
                        <p className="muted-line" style={{ margin: 0 }}><strong>Stewardship & regulatory notice:</strong> {statement.disclaimer}</p>
                    </div>
                </section>
            </div>
        </AppLayout>
    );
}
