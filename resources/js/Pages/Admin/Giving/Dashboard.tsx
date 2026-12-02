import { Link } from '@inertiajs/react';
import AppLayout from '@/Layouts/AppLayout';
import '../AdminPages.css';
import { Badge, formatNaira, PageHeader, StatCard } from '@/Components/UI';

interface BreakdownRow {
    label: string;
    value: number;
    count: number;
    suppressed?: boolean;
}

interface RecentActivityRow {
    id: string;
    donor_reference: string;
    donor_type?: string;
    contribution_type: string;
    amount: number;
    currency: string;
    date: string;
    payment_method: string;
    receipt_reference: string;
    status: string;
}

interface Props {
    metrics: {
        totalThisYear: number;
        totalThisMonth: number;
        totalLastMonth: number;
        monthComparisonPercent: number;
        pendingCount: number;
        pendingAmount: number;
        reversedOrCancelledAmount: number;
        activePledgeTotal: number;
        pledgePaidTotal: number;
        pledgeFulfilmentRate: number;
        openDisputesCount: number;
        privacyThreshold: number;
    };
    givingByMonth: { label: string; shortLabel: string; value: number }[];
    givingByType: BreakdownRow[];
    givingByPaymentMethod: BreakdownRow[];
    givingByService: BreakdownRow[];
    givingByDonorCategory?: { label: string; value: number }[];
    recentActivity: RecentActivityRow[];
    can: {
        record: boolean;
        verify: boolean;
        reverse: boolean;
        export: boolean;
        namedReconciliation: boolean;
    };
}

export default function GivingAdminDashboard({
    metrics,
    givingByMonth,
    givingByType,
    givingByPaymentMethod,
    givingByService,
    givingByDonorCategory = [],
    recentActivity,
    can,
}: Props) {
    const maxMonth = Math.max(1, ...givingByMonth.map((m) => m.value));

    return (
        <AppLayout title="Giving Dashboard">
            <div className="admin-page admin-page--giving">
            <PageHeader
                eyebrow="Church Finance · Aggregate Stewardship Analytics"
                title="Giving & Contribution Dashboard"
                subtitle={`Aggregate Nigerian Naira (₦ / NGN) reporting. Individual donor identities are masked by default and small groups (<${metrics.privacyThreshold} contributors) are aggregated to prevent indirect donor identification.`}
                actions={
                    <div className="action-row">
                        <Link href="/admin/giving/contributions" className="btn btn-secondary">
                            Contributions Ledger
                        </Link>
                        {can.verify && (
                            <Link href="/admin/giving/reconciliation" className="btn btn-secondary">
                                Reconciliation Queue ({metrics.pendingCount})
                            </Link>
                        )}
                        {can.export && (
                            <a href="/admin/giving/export?type=monthly_summary" className="btn btn-secondary">
                                Export Monthly CSV
                            </a>
                        )}
                        {can.record && (
                            <Link href="/admin/giving/contributions/create" className="btn btn-primary">
                                + Record Contribution
                            </Link>
                        )}
                    </div>
                }
            />

            <section className="stat-grid">
                <StatCard
                    label="Verified Giving This Year"
                    value={formatNaira(metrics.totalThisYear)}
                    hint="Church-verified NGN contributions only"
                />
                <StatCard
                    label="Verified Giving This Month"
                    value={formatNaira(metrics.totalThisMonth)}
                    hint={`${metrics.monthComparisonPercent >= 0 ? '+' : ''}${metrics.monthComparisonPercent}% vs last month (${formatNaira(metrics.totalLastMonth)})`}
                />
                <StatCard
                    label="Awaiting Verification"
                    value={formatNaira(metrics.pendingAmount)}
                    hint={`${metrics.pendingCount} self-reported/pending · ${metrics.openDisputesCount} open inquiry(s)`}
                />
                <StatCard
                    label="Pledge Fulfilment Rate"
                    value={`${metrics.pledgeFulfilmentRate}%`}
                    hint={`${formatNaira(metrics.pledgePaidTotal)} of ${formatNaira(metrics.activePledgeTotal)}`}
                />
            </section>

            {givingByDonorCategory.length > 0 && (
                <section className="panel">
                    <div className="panel-header">
                        <h2>Verified Giving by Contributor Category (NGN)</h2>
                        <Badge tone="neutral">Member vs External vs Anonymous</Badge>
                    </div>
                    <div className="stat-grid">
                        {givingByDonorCategory.map((cat) => (
                            <div key={cat.label} className="subpanel">
                                <p className="eyebrow">{cat.label}</p>
                                <strong style={{ fontSize: '1.35rem', display: 'block', marginTop: 6 }}>
                                    {formatNaira(cat.value)}
                                </strong>
                            </div>
                        ))}
                    </div>
                </section>
            )}

            <section className="split-grid">
                <div className="panel">
                    <div className="panel-header">
                        <h2>12-Month Verified Giving Trend (NGN)</h2>
                        <Badge tone="neutral">Verified Only</Badge>
                    </div>
                    <div className="bar-chart">
                        {givingByMonth.map((point) => (
                            <div key={point.label} className="bar-column">
                                <div className="bar-track" title={`${point.label}: ${formatNaira(point.value)}`}>
                                    <div
                                        className="bar-fill"
                                        style={{ height: `${Math.max(6, (point.value / maxMonth) * 100)}%` }}
                                    />
                                </div>
                                <span>{point.shortLabel}</span>
                            </div>
                        ))}
                    </div>
                </div>

                <div className="panel">
                    <div className="panel-header">
                        <h2>Giving by Contribution Type</h2>
                        {can.export && (
                            <a
                                href="/admin/giving/export?type=contribution_type_summary"
                                className="text-link"
                            >
                                Export CSV →
                            </a>
                        )}
                    </div>
                    {givingByType.length === 0 ? (
                        <p className="empty-line">No settled contributions recorded this year.</p>
                    ) : (
                        <div className="stack-list">
                            {givingByType.map((item) => (
                                <div key={item.label} className="list-row">
                                    <div>
                                        <strong>{item.label}</strong>
                                        <span>
                                            {item.count} entry(s)
                                            {item.suppressed ? ' · Privacy threshold applied' : ''}
                                        </span>
                                    </div>
                                    <strong>{formatNaira(item.value)}</strong>
                                </div>
                            ))}
                        </div>
                    )}
                </div>
            </section>

            <section className="split-grid">
                <div className="panel">
                    <div className="panel-header">
                        <h2>Giving by Payment Channel</h2>
                        <Badge tone="neutral">Min-Group ≥ {metrics.privacyThreshold}</Badge>
                    </div>
                    {givingByPaymentMethod.length === 0 ? (
                        <p className="empty-line">No payment method breakdown available yet.</p>
                    ) : (
                        <div className="stack-list">
                            {givingByPaymentMethod.map((item) => (
                                <div key={item.label} className="list-row">
                                    <div>
                                        <strong>{item.label}</strong>
                                        <span>{item.count} verified transaction(s)</span>
                                    </div>
                                    <strong>{formatNaira(item.value)}</strong>
                                </div>
                            ))}
                        </div>
                    )}
                </div>

                <div className="panel">
                    <div className="panel-header">
                        <h2>Giving by Service / Event</h2>
                        <span className="muted-line">Reversed/Cancelled: {formatNaira(metrics.reversedOrCancelledAmount)}</span>
                    </div>
                    {givingByService.length === 0 ? (
                        <p className="empty-line">No service-level breakdown available yet.</p>
                    ) : (
                        <div className="stack-list">
                            {givingByService.map((item) => (
                                <div key={item.label} className="list-row">
                                    <div>
                                        <strong>{item.label}</strong>
                                        <span>{item.count} contribution(s)</span>
                                    </div>
                                    <strong>{formatNaira(item.value)}</strong>
                                </div>
                            ))}
                        </div>
                    )}
                </div>
            </section>

            <section className="panel">
                <div className="panel-header">
                    <div>
                        <h2>Recent Anonymized Operational Activity</h2>
                        <p className="muted-line">
                            Default administrative view masks donor names with deterministic donor aliases (DNR-XXXXXX / EXT-XXXXXX) to protect financial privacy.
                        </p>
                    </div>
                    <Link href="/admin/giving/contributions" className="text-link">
                        Open Reconciliation Ledger →
                    </Link>
                </div>

                {recentActivity.length === 0 ? (
                    <p className="empty-line">No contribution activity recorded yet.</p>
                ) : (
                    <div className="table-wrap">
                        <table className="data-table">
                            <thead>
                                <tr>
                                    <th>Date</th>
                                    <th>Donor Alias</th>
                                    <th>Contribution Type</th>
                                    <th>Amount (NGN)</th>
                                    <th>Method</th>
                                    <th>Receipt Ref</th>
                                    <th>Status</th>
                                </tr>
                            </thead>
                            <tbody>
                                {recentActivity.map((row) => (
                                    <tr key={row.id}>
                                        <td>{row.date}</td>
                                        <td>
                                            <code>{row.donor_reference}</code>
                                        </td>
                                        <td>
                                            <strong>{row.contribution_type}</strong>
                                        </td>
                                        <td>
                                            <strong>{formatNaira(row.amount)}</strong>
                                        </td>
                                        <td>{row.payment_method}</td>
                                        <td>
                                            <code>{row.receipt_reference}</code>
                                        </td>
                                        <td>
                                            <Badge
                                                tone={
                                                    row.status === 'Verified'
                                                        ? 'success'
                                                        : row.status === 'Pending' || row.status === 'Self Reported'
                                                          ? 'warning'
                                                          : 'danger'
                                                }
                                            >
                                                {row.status}
                                            </Badge>
                                        </td>
                                    </tr>
                                ))}
                            </tbody>
                        </table>
                    </div>
                )}
            </section>
            </div>
        </AppLayout>
    );
}
