import { FormEvent, useState } from 'react';
import { Link, router, useForm } from '@inertiajs/react';
import AppLayout from '@/Layouts/AppLayout';
import { Badge, FieldError, formatNaira, PageHeader, StatCard } from '@/Components/UI';
import { Paginated } from '@/types';

import '../PetraWorkspace.css';

interface ContributionRow {
    id: string;
    date: string;
    contribution_type: string;
    amount: number;
    currency: string;
    payment_method: string;
    receipt_reference: string;
    external_reference?: string | null;
    notes?: string | null;
    status: string;
    entry_source?: string;
    can_download_receipt: boolean;
    can_edit_self_reported?: boolean;
}

interface PledgeItem {
    id: string;
    title: string;
    pledged_amount: number;
    amount_paid: number;
    remaining_amount: number;
    progress_percentage: number;
    start_date: string;
    due_date?: string | null;
    status: string;
}

interface DisputeItem {
    id: string;
    contribution_id?: string | null;
    request_type: string;
    description: string;
    supporting_reference?: string | null;
    status: string;
    resolution_summary?: string | null;
    created_at: string;
    resolved_at?: string | null;
}

interface Props {
    member: {
        id: string;
        full_name: string;
        email: string;
    };
    summary: {
        totalGivingThisYear: number;
        totalGivingThisMonth: number;
        verifiedCount: number;
        pendingAmount: number;
        latestContributionDate?: string | null;
    };
    byType: { label: string; value: number; count: number }[];
    monthlyChart: { label: string; value: number }[];
    contributions: Paginated<ContributionRow>;
    pledges: PledgeItem[];
    services?: { id: string; name: string; session_date: string }[];
    disputes: DisputeItem[];
    contributionTypes: string[];
    paymentMethods?: string[];
    disputeTypes: string[];
    filters: {
        year: string;
        date_from: string;
        date_to: string;
        contribution_type: string;
        status: string;
    };
    preferences: {
        contribution_recorded: boolean;
        pledge_reminders: boolean;
        event_updates: boolean;
        newsletters: boolean;
        email: boolean;
        receipt_delivery: 'portal' | 'email_notification';
    };
}

export default function MyGiving({
    member,
    summary,
    byType,
    monthlyChart,
    contributions,
    pledges,
    disputes,
    contributionTypes,
    paymentMethods = ['Cash', 'Bank Transfer', 'Card', 'POS', 'Online Payment', 'Other'],
    disputeTypes,
    filters,
}: Props) {
    const [showPledgeModal, setShowPledgeModal] = useState(false);
    const [showDisputeModal, setShowDisputeModal] = useState(false);
    const [editTarget, setEditTarget] = useState<ContributionRow | null>(null);

    const [filterState, setFilterState] = useState({
        year: filters.year || String(new Date().getFullYear()),
        date_from: filters.date_from || '',
        date_to: filters.date_to || '',
        contribution_type: filters.contribution_type || '',
        status: filters.status || '',
    });

    const pledgeForm = useForm({
        title: '',
        pledged_amount: '',
        start_date: new Date().toISOString().slice(0, 10),
        due_date: '',
        notes: '',
    });

    const disputeForm = useForm({
        contribution_id: '',
        request_type: disputeTypes[0] || 'Missing Contribution',
        description: '',
        supporting_reference: '',
    });

    const editSelfForm = useForm({
        contribution_type: '',
        amount: '',
        contribution_date: '',
        payment_method: '',
        reference: '',
        notes: '',
    });

    const applyFilters = (e: FormEvent) => {
        e.preventDefault();
        router.get('/my-giving', filterState, { preserveState: true, replace: true });
    };

    const resetFilters = () => {
        const clean = {
            year: String(new Date().getFullYear()),
            date_from: '',
            date_to: '',
            contribution_type: '',
            status: '',
        };
        setFilterState(clean);
        router.get('/my-giving', clean, { preserveState: true, replace: true });
    };

    const submitPledge = (e: FormEvent) => {
        e.preventDefault();
        pledgeForm.post('/my-giving/pledges', {
            preserveScroll: true,
            onSuccess: () => {
                setShowPledgeModal(false);
                pledgeForm.reset();
            },
        });
    };

    const cancelPledge = (pledgeId: string) => {
        router.post(`/my-giving/pledges/${pledgeId}/cancel`, {}, { preserveScroll: true });
    };

    const submitDispute = (e: FormEvent) => {
        e.preventDefault();
        disputeForm.post('/my-giving/disputes', {
            preserveScroll: true,
            onSuccess: () => {
                setShowDisputeModal(false);
                disputeForm.reset();
            },
        });
    };

    const openEditSelfModal = (row: ContributionRow) => {
        setEditTarget(row);
        editSelfForm.setData({
            contribution_type: row.contribution_type,
            amount: String(row.amount),
            contribution_date: row.date,
            payment_method: row.payment_method,
            reference: row.external_reference || '',
            notes: row.notes || '',
        });
    };

    const submitEditSelf = (e: FormEvent) => {
        e.preventDefault();
        if (!editTarget) return;
        editSelfForm.post(`/my-giving/report/${editTarget.id}`, {
            preserveScroll: true,
            onSuccess: () => setEditTarget(null),
        });
    };

    const cancelSelfReported = (id: string) => {
        router.post(`/my-giving/report/${id}/cancel`, {}, { preserveScroll: true });
    };

    const maxMonthVal = Math.max(1, ...monthlyChart.map((m) => m.value));

    return (
        <AppLayout title="My Giving">
            <div className="petra-workspace giving-workspace">
            <PageHeader
                eyebrow="Member Stewardship · Personal Confidential Ledger"
                title="My Giving & Contributions"
                subtitle={`Personal contribution history, pledges, and verified statements for ${member.full_name}. All amounts in Nigerian Naira (₦ / NGN).`}
                actions={
                    <div className="action-row">
                        <Link href="/my-giving/report" className="btn btn-primary">
                            + Self-Report Contribution
                        </Link>
                        <Link href="/my-giving/statement" className="btn btn-secondary">
                            Generate Statement
                        </Link>
                        <button type="button" className="btn btn-secondary" onClick={() => setShowDisputeModal(true)}>
                            Report a Problem
                        </button>
                        <button type="button" className="btn btn-secondary" onClick={() => setShowPledgeModal(true)}>
                            New Pledge
                        </button>
                    </div>
                }
            />

            <section className="stat-grid">
                <StatCard
                    label="Verified This Year"
                    value={formatNaira(summary.totalGivingThisYear)}
                    hint={`${summary.verifiedCount} church-verified contribution(s)`}
                />
                <StatCard
                    label="Awaiting Verification"
                    value={formatNaira(summary.pendingAmount)}
                    hint="Self-reported / pending finance reconciliation"
                />
                <StatCard
                    label="Verified This Month"
                    value={formatNaira(summary.totalGivingThisMonth)}
                    hint="Current calendar month (NGN)"
                />
                <StatCard
                    label="Latest Verified Date"
                    value={summary.latestContributionDate || '—'}
                    hint="Most recent confirmed contribution"
                />
            </section>

            <section className="split-grid">
                <div className="panel">
                    <div className="panel-header">
                        <h2>Monthly Verified Giving ({filterState.year})</h2>
                        <Badge tone="neutral">Verified NGN</Badge>
                    </div>
                    <div className="bar-chart">
                        {monthlyChart.map((point) => (
                            <div key={point.label} className="bar-column">
                                <div className="bar-track" title={formatNaira(point.value)}>
                                    <div
                                        className="bar-fill"
                                        style={{ height: `${Math.max(6, (point.value / maxMonthVal) * 100)}%` }}
                                    />
                                </div>
                                <span>{point.label}</span>
                            </div>
                        ))}
                    </div>
                </div>

                <div className="panel">
                    <div className="panel-header">
                        <h2>Verified Giving by Type</h2>
                        <span className="muted-line">{filterState.year} settled totals</span>
                    </div>
                    {byType.length === 0 ? (
                        <p className="empty-line">No verified contributions recorded for this period yet.</p>
                    ) : (
                        <div className="stack-list">
                            {byType.map((item) => (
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
                        <h2>Personal Contribution History</h2>
                        <p className="muted-line">
                            Only Verified contributions count toward settled totals and official statements. Self-reported entries remain editable until verified.
                        </p>
                    </div>
                    <Link href="/my-giving/statement?period=current_year" className="text-link">
                        Annual Statement →
                    </Link>
                </div>

                <form onSubmit={applyFilters} className="toolbar" style={{ marginBottom: 16 }}>
                    <select
                        value={filterState.contribution_type}
                        onChange={(e) => setFilterState({ ...filterState, contribution_type: e.target.value })}
                    >
                        <option value="">All Contribution Types</option>
                        {contributionTypes.map((type) => (
                            <option key={type} value={type}>
                                {type}
                            </option>
                        ))}
                    </select>
                    <select
                        value={filterState.status}
                        onChange={(e) => setFilterState({ ...filterState, status: e.target.value })}
                    >
                        <option value="">All Statuses</option>
                        <option value="Verified">Verified</option>
                        <option value="Self Reported">Self Reported (Awaiting verification)</option>
                        <option value="Pending">Pending Verification</option>
                        <option value="Disputed">Disputed</option>
                        <option value="Reversed">Reversed</option>
                        <option value="Cancelled">Cancelled</option>
                    </select>
                    <input
                        type="date"
                        value={filterState.date_from}
                        onChange={(e) => setFilterState({ ...filterState, date_from: e.target.value })}
                        aria-label="From date"
                    />
                    <input
                        type="date"
                        value={filterState.date_to}
                        onChange={(e) => setFilterState({ ...filterState, date_to: e.target.value })}
                        aria-label="To date"
                    />
                    <button type="submit" className="btn btn-secondary">
                        Filter
                    </button>
                    <button type="button" className="btn btn-ghost" onClick={resetFilters}>
                        Reset
                    </button>
                </form>

                {contributions.data.length === 0 ? (
                    <div className="empty-state">
                        <h3>No contributions match the selected filters</h3>
                        <p>When you self-report a contribution or church finance records one for your profile, it will appear here in NGN.</p>
                    </div>
                ) : (
                    <>
                        <div className="table-wrap desktop-table-only">
                            <table className="data-table">
                                <thead>
                                    <tr>
                                        <th>Date</th>
                                        <th>Contribution Type</th>
                                        <th>Amount (NGN)</th>
                                        <th>Payment Method</th>
                                        <th>Reference</th>
                                        <th>Verification Status</th>
                                        <th>Action</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    {contributions.data.map((row: ContributionRow) => (
                                        <tr key={row.id}>
                                            <td>{row.date}</td>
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
                                                            : row.status === 'Self Reported' || row.status === 'Pending'
                                                              ? 'warning'
                                                              : 'danger'
                                                    }
                                                >
                                                    {row.status === 'Self Reported'
                                                        ? 'Self Reported · Awaiting verification'
                                                        : row.status}
                                                </Badge>
                                            </td>
                                            <td>
                                                <div className="action-row">
                                                    {row.can_download_receipt && (
                                                        <Link
                                                            href={`/my-giving/receipts/${row.id}`}
                                                            className="btn btn-secondary btn-xs"
                                                        >
                                                            View Receipt
                                                        </Link>
                                                    )}
                                                    {row.can_edit_self_reported && (
                                                        <>
                                                            <button
                                                                type="button"
                                                                className="btn btn-secondary btn-xs"
                                                                onClick={() => openEditSelfModal(row)}
                                                            >
                                                                Edit
                                                            </button>
                                                            <button
                                                                type="button"
                                                                className="btn btn-ghost btn-xs"
                                                                onClick={() => cancelSelfReported(row.id)}
                                                            >
                                                                Cancel
                                                            </button>
                                                        </>
                                                    )}
                                                    {row.status === 'Verified' && (
                                                        <button
                                                            type="button"
                                                            className="btn btn-ghost btn-xs"
                                                            onClick={() => {
                                                                disputeForm.setData('contribution_id', row.id);
                                                                setShowDisputeModal(true);
                                                            }}
                                                        >
                                                            Report a Problem
                                                        </button>
                                                    )}
                                                </div>
                                            </td>
                                        </tr>
                                    ))}
                                </tbody>
                            </table>
                        </div>

                        <div className="mobile-card-list">
                            {contributions.data.map((row: ContributionRow) => (
                                <div key={row.id} className="mobile-record-card">
                                    <div className="list-row">
                                        <strong>{row.contribution_type}</strong>
                                        <Badge
                                            tone={
                                                row.status === 'Verified'
                                                    ? 'success'
                                                    : row.status === 'Self Reported' || row.status === 'Pending'
                                                      ? 'warning'
                                                      : 'danger'
                                            }
                                        >
                                            {row.status}
                                        </Badge>
                                    </div>
                                    <div className="list-row" style={{ marginTop: 6 }}>
                                        <span>{row.date} · {row.payment_method}</span>
                                        <strong>{formatNaira(row.amount)}</strong>
                                    </div>
                                    <div className="list-row" style={{ marginTop: 8 }}>
                                        <code>{row.receipt_reference}</code>
                                        {row.can_download_receipt && (
                                            <Link href={`/my-giving/receipts/${row.id}`} className="btn btn-secondary btn-xs">
                                                Receipt
                                            </Link>
                                        )}
                                    </div>
                                </div>
                            ))}
                        </div>
                    </>
                )}
            </section>

            <section className="split-grid">
                <div className="panel">
                    <div className="panel-header">
                        <h2>Pledge Commitments</h2>
                        <button type="button" className="btn btn-secondary btn-xs" onClick={() => setShowPledgeModal(true)}>
                            + New Pledge
                        </button>
                    </div>
                    {pledges.length === 0 ? (
                        <p className="empty-line">You have no active or historical pledges.</p>
                    ) : (
                        <div className="stack-list">
                            {pledges.map((pledge) => (
                                <div key={pledge.id} className="subpanel">
                                    <div className="list-row">
                                        <div>
                                            <strong>{pledge.title}</strong>
                                            <span>
                                                Target: {formatNaira(pledge.pledged_amount)} · Paid:{' '}
                                                {formatNaira(pledge.amount_paid)}
                                            </span>
                                        </div>
                                        <Badge
                                            tone={
                                                pledge.status === 'Fulfilled'
                                                    ? 'success'
                                                    : pledge.status === 'Active'
                                                      ? 'info'
                                                      : 'neutral'
                                            }
                                        >
                                            {pledge.status}
                                        </Badge>
                                    </div>
                                    <div className="progress-track">
                                        <div
                                            className="progress-fill"
                                            style={{ width: `${Math.min(100, pledge.progress_percentage)}%` }}
                                        />
                                    </div>
                                    <div className="list-row" style={{ marginTop: 8 }}>
                                        <span>
                                            Remaining: {formatNaira(pledge.remaining_amount)} ({pledge.progress_percentage}%)
                                        </span>
                                        {pledge.status === 'Active' && (
                                            <button
                                                type="button"
                                                className="btn btn-ghost btn-xs"
                                                onClick={() => cancelPledge(pledge.id)}
                                            >
                                                Cancel Future Commitment
                                            </button>
                                        )}
                                    </div>
                                </div>
                            ))}
                        </div>
                    )}
                </div>

                <div className="panel">
                    <div className="panel-header">
                        <h2>Contribution Inquiries & Disputes</h2>
                        <button type="button" className="btn btn-secondary btn-xs" onClick={() => setShowDisputeModal(true)}>
                            Report a Problem
                        </button>
                    </div>
                    {disputes.length === 0 ? (
                        <p className="empty-line">
                            No contribution inquiries submitted. Submitting an inquiry routes to finance review without altering verified records directly.
                        </p>
                    ) : (
                        <div className="stack-list">
                            {disputes.map((item) => (
                                <div key={item.id} className="subpanel">
                                    <div className="list-row">
                                        <strong>{item.request_type}</strong>
                                        <Badge
                                            tone={
                                                item.status === 'Resolved'
                                                    ? 'success'
                                                    : item.status === 'Rejected'
                                                      ? 'danger'
                                                      : 'warning'
                                            }
                                        >
                                            {item.status}
                                        </Badge>
                                    </div>
                                    <p className="muted-line" style={{ marginTop: 6 }}>{item.description}</p>
                                    {item.resolution_summary && (
                                        <p style={{ marginTop: 6, fontSize: '0.82rem' }}>
                                            <strong>Finance Resolution:</strong> {item.resolution_summary}
                                        </p>
                                    )}
                                </div>
                            ))}
                        </div>
                    )}
                </div>
            </section>

            {editTarget && (
                <div className="modal-backdrop">
                    <div className="modal-card">
                        <h2>Edit Unverified Self-Reported Contribution</h2>
                        <form onSubmit={submitEditSelf} className="form-stack" style={{ marginTop: 14 }}>
                            <label>
                                <span>Contribution Type</span>
                                <select
                                    value={editSelfForm.data.contribution_type}
                                    onChange={(e) => editSelfForm.setData('contribution_type', e.target.value)}
                                >
                                    {contributionTypes.map((t) => (
                                        <option key={t} value={t}>
                                            {t}
                                        </option>
                                    ))}
                                </select>
                            </label>
                            <div className="form-grid-2">
                                <label>
                                    <span>Amount (NGN / ₦)</span>
                                    <input
                                        type="number"
                                        step="0.01"
                                        min="1"
                                        value={editSelfForm.data.amount}
                                        onChange={(e) => editSelfForm.setData('amount', e.target.value)}
                                        required
                                    />
                                </label>
                                <label>
                                    <span>Contribution Date</span>
                                    <input
                                        type="date"
                                        value={editSelfForm.data.contribution_date}
                                        onChange={(e) => editSelfForm.setData('contribution_date', e.target.value)}
                                        required
                                    />
                                </label>
                            </div>
                            <label>
                                <span>Payment Method</span>
                                <select
                                    value={editSelfForm.data.payment_method}
                                    onChange={(e) => editSelfForm.setData('payment_method', e.target.value)}
                                >
                                    {paymentMethods.map((m) => (
                                        <option key={m} value={m}>
                                            {m}
                                        </option>
                                    ))}
                                </select>
                            </label>
                            <div className="form-actions">
                                <button type="button" className="btn btn-secondary" onClick={() => setEditTarget(null)}>
                                    Cancel
                                </button>
                                <button type="submit" className="btn btn-primary" disabled={editSelfForm.processing}>
                                    Save Changes
                                </button>
                            </div>
                        </form>
                    </div>
                </div>
            )}

            {showPledgeModal && (
                <div className="modal-backdrop">
                    <div className="modal-card">
                        <h2>Create Pledge Commitment</h2>
                        <p className="muted-line">
                            Pledge progress updates automatically when verified NGN contributions are linked to this pledge.
                        </p>
                        <form onSubmit={submitPledge} className="form-stack" style={{ marginTop: 14 }}>
                            <label>
                                <span>Pledge Title / Campaign</span>
                                <input
                                    type="text"
                                    value={pledgeForm.data.title}
                                    onChange={(e) => pledgeForm.setData('title', e.target.value)}
                                    placeholder="e.g. 2026 Sanctuary Expansion Pledge"
                                    required
                                />
                                <FieldError message={pledgeForm.errors.title} />
                            </label>
                            <label>
                                <span>Pledged Amount (NGN / ₦)</span>
                                <input
                                    type="number"
                                    step="0.01"
                                    min="100"
                                    value={pledgeForm.data.pledged_amount}
                                    onChange={(e) => pledgeForm.setData('pledged_amount', e.target.value)}
                                    placeholder="100000.00"
                                    required
                                />
                                <FieldError message={pledgeForm.errors.pledged_amount} />
                            </label>
                            <div className="form-grid-2">
                                <label>
                                    <span>Start Date</span>
                                    <input
                                        type="date"
                                        value={pledgeForm.data.start_date}
                                        onChange={(e) => pledgeForm.setData('start_date', e.target.value)}
                                        required
                                    />
                                    <FieldError message={pledgeForm.errors.start_date} />
                                </label>
                                <label>
                                    <span>Target Due Date (Optional)</span>
                                    <input
                                        type="date"
                                        value={pledgeForm.data.due_date}
                                        onChange={(e) => pledgeForm.setData('due_date', e.target.value)}
                                    />
                                    <FieldError message={pledgeForm.errors.due_date} />
                                </label>
                            </div>
                            <label>
                                <span>Notes (Optional)</span>
                                <textarea
                                    rows={2}
                                    value={pledgeForm.data.notes}
                                    onChange={(e) => pledgeForm.setData('notes', e.target.value)}
                                />
                            </label>
                            <div className="form-actions">
                                <button type="button" className="btn btn-secondary" onClick={() => setShowPledgeModal(false)}>
                                    Cancel
                                </button>
                                <button type="submit" className="btn btn-primary" disabled={pledgeForm.processing}>
                                    {pledgeForm.processing ? 'Saving...' : 'Create Pledge'}
                                </button>
                            </div>
                        </form>
                    </div>
                </div>
            )}

            {showDisputeModal && (
                <div className="modal-backdrop">
                    <div className="modal-card">
                        <h2>Report a Problem / Contribution Dispute</h2>
                        <p className="muted-line">
                            Your inquiry is routed to authorized finance reviewers. Submitting a request does not alter historical ledger entries until verified.
                        </p>
                        <form onSubmit={submitDispute} className="form-stack" style={{ marginTop: 14 }}>
                            <label>
                                <span>Issue Category</span>
                                <select
                                    value={disputeForm.data.request_type}
                                    onChange={(e) => disputeForm.setData('request_type', e.target.value)}
                                >
                                    {disputeTypes.map((t) => (
                                        <option key={t} value={t}>
                                            {t}
                                        </option>
                                    ))}
                                </select>
                                <FieldError message={disputeForm.errors.request_type} />
                            </label>
                            <label>
                                <span>Related Contribution (Optional)</span>
                                <select
                                    value={disputeForm.data.contribution_id}
                                    onChange={(e) => disputeForm.setData('contribution_id', e.target.value)}
                                >
                                    <option value="">Not listed / Missing contribution</option>
                                    {contributions.data.map((c: ContributionRow) => (
                                        <option key={c.id} value={c.id}>
                                            {c.date} · {c.contribution_type} · {formatNaira(c.amount)} ({c.receipt_reference})
                                        </option>
                                    ))}
                                </select>
                                <FieldError message={disputeForm.errors.contribution_id} />
                            </label>
                            <label>
                                <span>Bank Transfer / POS Reference (Optional)</span>
                                <input
                                    type="text"
                                    value={disputeForm.data.supporting_reference}
                                    onChange={(e) => disputeForm.setData('supporting_reference', e.target.value)}
                                    placeholder="e.g. NIP-20261110-8942"
                                />
                                <FieldError message={disputeForm.errors.supporting_reference} />
                            </label>
                            <label>
                                <span>Details</span>
                                <textarea
                                    rows={3}
                                    value={disputeForm.data.description}
                                    onChange={(e) => disputeForm.setData('description', e.target.value)}
                                    placeholder="Describe the date, amount in Naira, payment channel, and nature of the discrepancy..."
                                    required
                                />
                                <FieldError message={disputeForm.errors.description} />
                            </label>
                            <div className="form-actions">
                                <button type="button" className="btn btn-secondary" onClick={() => setShowDisputeModal(false)}>
                                    Cancel
                                </button>
                                <button type="submit" className="btn btn-primary" disabled={disputeForm.processing}>
                                    {disputeForm.processing ? 'Submitting...' : 'Submit Inquiry'}
                                </button>
                            </div>
                        </form>
                    </div>
                </div>
            )}
            </div>
        </AppLayout>
    );
}
