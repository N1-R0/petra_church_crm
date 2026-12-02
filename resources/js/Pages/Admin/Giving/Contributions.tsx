import { FormEvent, useState } from 'react';
import { Link, router, useForm } from '@inertiajs/react';
import AppLayout from '@/Layouts/AppLayout';
import '../AdminPages.css';
import { Badge, FieldError, formatNaira, PageHeader } from '@/Components/UI';
import { Paginated } from '@/types';

interface ContributionItem {
    id: string;
    donor_display: string;
    donor_alias: string;
    is_anonymous: boolean;
    contribution_type: string;
    amount: number;
    currency: string;
    date: string;
    payment_method: string;
    external_reference?: string | null;
    receipt_reference: string;
    service_name?: string | null;
    pledge_title?: string | null;
    status: string;
    reversal_reason?: string | null;
    correction_count: number;
}

interface DisputeItem {
    id: string;
    donor_display: string;
    request_type: string;
    description: string;
    supporting_reference?: string | null;
    contribution_receipt?: string | null;
    status: string;
    resolution_summary?: string | null;
    created_at: string;
}

interface PledgeRow {
    id: string;
    donor_display: string;
    title: string;
    pledged_amount: number;
    amount_paid: number;
    remaining_amount: number;
    progress_percentage: number;
    start_date: string;
    due_date?: string | null;
    status: string;
}

interface Props {
    contributions: Paginated<ContributionItem>;
    disputes: DisputeItem[];
    pledges: PledgeRow[];
    namedMode: boolean;
    contributionTypes: string[];
    paymentMethods: string[];
    statuses: string[];
    disputeStatuses: string[];
    filters: {
        status: string;
        contribution_type: string;
        payment_method: string;
        date_from: string;
        date_to: string;
        named: string;
    };
    can: {
        record: boolean;
        verify: boolean;
        reverse: boolean;
        export: boolean;
        namedReconciliation: boolean;
    };
}

export default function AdminContributions({
    contributions,
    disputes,
    pledges,
    namedMode,
    contributionTypes,
    paymentMethods,
    statuses,
    filters,
    can,
}: Props) {
    const [activeTab, setActiveTab] = useState<'contributions' | 'pledges' | 'disputes'>('contributions');
    const [filterState, setFilterState] = useState({
        status: filters.status || '',
        contribution_type: filters.contribution_type || '',
        payment_method: filters.payment_method || '',
        date_from: filters.date_from || '',
        date_to: filters.date_to || '',
        named: filters.named || '0',
    });

    const [correctTarget, setCorrectTarget] = useState<ContributionItem | null>(null);
    const [reverseTarget, setReverseTarget] = useState<ContributionItem | null>(null);
    const [disputeTarget, setDisputeTarget] = useState<DisputeItem | null>(null);

    const correctForm = useForm({
        contribution_type: '',
        amount: '',
        contribution_date: '',
        payment_method: '',
        reason: '',
    });

    const reverseForm = useForm({
        reason: '',
        confirmed: false,
    });

    const disputeResolveForm = useForm({
        status: 'Resolved',
        resolution_summary: '',
    });

    const applyFilters = (e: FormEvent) => {
        e.preventDefault();
        router.get('/admin/giving/contributions', filterState, { preserveState: true, replace: true });
    };

    const toggleNamedMode = () => {
        const nextNamed = namedMode ? '0' : '1';
        const nextFilters = { ...filterState, named: nextNamed };
        setFilterState(nextFilters);
        router.get('/admin/giving/contributions', nextFilters, { preserveState: true, replace: true });
    };

    const verifyContribution = (id: string) => {
        router.post(`/admin/giving/contributions/${id}/verify`, {}, { preserveScroll: true });
    };

    const openCorrectionModal = (item: ContributionItem) => {
        setCorrectTarget(item);
        correctForm.setData({
            contribution_type: item.contribution_type,
            amount: String(item.amount),
            contribution_date: item.date,
            payment_method: item.payment_method,
            reason: '',
        });
    };

    const submitCorrection = (e: FormEvent) => {
        e.preventDefault();
        if (!correctTarget) return;
        correctForm.post(`/admin/giving/contributions/${correctTarget.id}/correct`, {
            preserveScroll: true,
            onSuccess: () => {
                setCorrectTarget(null);
                correctForm.reset();
            },
        });
    };

    const openReverseModal = (item: ContributionItem) => {
        setReverseTarget(item);
        reverseForm.setData({ reason: '', confirmed: false });
    };

    const submitReversal = (e: FormEvent) => {
        e.preventDefault();
        if (!reverseTarget) return;
        reverseForm.post(`/admin/giving/contributions/${reverseTarget.id}/reverse`, {
            preserveScroll: true,
            onSuccess: () => {
                setReverseTarget(null);
                reverseForm.reset();
            },
        });
    };

    const openDisputeModal = (item: DisputeItem) => {
        setDisputeTarget(item);
        disputeResolveForm.setData({
            status: item.status === 'Submitted' ? 'Resolved' : item.status,
            resolution_summary: item.resolution_summary || '',
        });
    };

    const submitDisputeResolution = (e: FormEvent) => {
        e.preventDefault();
        if (!disputeTarget) return;
        disputeResolveForm.post(`/admin/giving/disputes/${disputeTarget.id}/resolve`, {
            preserveScroll: true,
            onSuccess: () => {
                setDisputeTarget(null);
                disputeResolveForm.reset();
            },
        });
    };

    return (
        <AppLayout title="Contributions & Reconciliation">
            <div className="admin-page admin-page--ledger">
            <PageHeader
                eyebrow="Church Finance · Ledger & Reconciliation"
                title="Contributions, Pledges & Dispute Review"
                subtitle="Manage contribution verification, audited corrections, reversals, and member stewardship inquiries in Nigerian Naira (₦ / NGN)."
                actions={
                    <div className="action-row">
                        <Link href="/admin/giving" className="btn btn-secondary">
                            ← Aggregate Dashboard
                        </Link>
                        {can.namedReconciliation && (
                            <button type="button" className="btn btn-secondary" onClick={toggleNamedMode}>
                                {namedMode ? 'Mask Donor Names' : 'Audited Named Reconciliation'}
                            </button>
                        )}
                        {can.record && (
                            <Link href="/admin/giving/contributions/create" className="btn btn-primary">
                                + Record Contribution
                            </Link>
                        )}
                    </div>
                }
            />

            {namedMode && (
                <div className="alert alert-info">
                    <strong>Audited Named Reconciliation Active:</strong> Donor names are visible for authorized finance reconciliation. Every access in this mode is recorded in the Petra Audit Log (`named_donor_details_accessed`).
                </div>
            )}

            <div className="pill-row">
                <button
                    type="button"
                    className={`pill ${activeTab === 'contributions' ? 'active' : ''}`}
                    onClick={() => setActiveTab('contributions')}
                >
                    Contributions ({contributions.total})
                </button>
                <button
                    type="button"
                    className={`pill ${activeTab === 'pledges' ? 'active' : ''}`}
                    onClick={() => setActiveTab('pledges')}
                >
                    Pledges ({pledges.length})
                </button>
                <button
                    type="button"
                    className={`pill ${activeTab === 'disputes' ? 'active' : ''}`}
                    onClick={() => setActiveTab('disputes')}
                >
                    Member Inquiries ({disputes.length})
                </button>
            </div>

            {activeTab === 'contributions' && (
                <section className="panel">
                    <form onSubmit={applyFilters} className="toolbar" style={{ marginBottom: 16 }}>
                        <select
                            value={filterState.status}
                            onChange={(e) => setFilterState({ ...filterState, status: e.target.value })}
                        >
                            <option value="">All Statuses</option>
                            {statuses.map((s) => (
                                <option key={s} value={s}>
                                    {s}
                                </option>
                            ))}
                        </select>
                        <select
                            value={filterState.contribution_type}
                            onChange={(e) => setFilterState({ ...filterState, contribution_type: e.target.value })}
                        >
                            <option value="">All Types</option>
                            {contributionTypes.map((t) => (
                                <option key={t} value={t}>
                                    {t}
                                </option>
                            ))}
                        </select>
                        <select
                            value={filterState.payment_method}
                            onChange={(e) => setFilterState({ ...filterState, payment_method: e.target.value })}
                        >
                            <option value="">All Payment Methods</option>
                            {paymentMethods.map((m) => (
                                <option key={m} value={m}>
                                    {m}
                                </option>
                            ))}
                        </select>
                        <input
                            type="date"
                            value={filterState.date_from}
                            onChange={(e) => setFilterState({ ...filterState, date_from: e.target.value })}
                        />
                        <input
                            type="date"
                            value={filterState.date_to}
                            onChange={(e) => setFilterState({ ...filterState, date_to: e.target.value })}
                        />
                        <button type="submit" className="btn btn-secondary">
                            Apply Filters
                        </button>
                    </form>

                    {contributions.data.length === 0 ? (
                        <div className="empty-state">
                            <h3>No contributions found</h3>
                            <p>Record a new contribution or adjust your filters.</p>
                        </div>
                    ) : (
                        <div className="table-wrap">
                            <table className="data-table">
                                <thead>
                                    <tr>
                                        <th>Date</th>
                                        <th>Contributor ({namedMode ? 'Named' : 'Masked'})</th>
                                        <th>Type / Service</th>
                                        <th>Amount (NGN)</th>
                                        <th>Payment Method</th>
                                        <th>Receipt Ref</th>
                                        <th>Status</th>
                                        <th>Finance Actions</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    {contributions.data.map((item) => (
                                        <tr key={item.id}>
                                            <td>{item.date}</td>
                                            <td>
                                                <strong>{item.donor_display}</strong>
                                                <span className="table-sub">Alias: {item.donor_alias}</span>
                                            </td>
                                            <td>
                                                <strong>{item.contribution_type}</strong>
                                                {item.service_name && <span className="table-sub">{item.service_name}</span>}
                                                {item.pledge_title && (
                                                    <span className="table-sub">Pledge: {item.pledge_title}</span>
                                                )}
                                            </td>
                                            <td>
                                                <strong>{formatNaira(item.amount)}</strong>
                                                {item.correction_count > 0 && (
                                                    <span className="table-sub">{item.correction_count} audited edit(s)</span>
                                                )}
                                            </td>
                                            <td>{item.payment_method}</td>
                                            <td>
                                                <code>{item.receipt_reference}</code>
                                            </td>
                                            <td>
                                                <Badge
                                                    tone={
                                                        item.status === 'Verified'
                                                            ? 'success'
                                                            : item.status === 'Pending'
                                                              ? 'warning'
                                                              : 'danger'
                                                    }
                                                >
                                                    {item.status}
                                                </Badge>
                                                {item.reversal_reason && (
                                                    <span className="table-sub">Reason: {item.reversal_reason}</span>
                                                )}
                                            </td>
                                            <td>
                                                <div className="action-row">
                                                    {can.verify && item.status === 'Pending' && (
                                                        <button
                                                            type="button"
                                                            className="btn btn-primary btn-xs"
                                                            onClick={() => verifyContribution(item.id)}
                                                        >
                                                            Verify
                                                        </button>
                                                    )}
                                                    {can.verify && item.status !== 'Reversed' && (
                                                        <button
                                                            type="button"
                                                            className="btn btn-secondary btn-xs"
                                                            onClick={() => openCorrectionModal(item)}
                                                        >
                                                            Correct
                                                        </button>
                                                    )}
                                                    {can.reverse && item.status !== 'Reversed' && (
                                                        <button
                                                            type="button"
                                                            className="btn btn-danger btn-xs"
                                                            onClick={() => openReverseModal(item)}
                                                        >
                                                            Reverse
                                                        </button>
                                                    )}
                                                </div>
                                            </td>
                                        </tr>
                                    ))}
                                </tbody>
                            </table>
                        </div>
                    )}
                </section>
            )}

            {activeTab === 'pledges' && (
                <section className="panel">
                    <div className="panel-header">
                        <h2>Pledge Commitments Overview</h2>
                        <span className="muted-line">Progress recalculated from verified NGN contributions</span>
                    </div>
                    {pledges.length === 0 ? (
                        <p className="empty-line">No pledges recorded yet.</p>
                    ) : (
                        <div className="table-wrap">
                            <table className="data-table">
                                <thead>
                                    <tr>
                                        <th>Contributor</th>
                                        <th>Pledge Title</th>
                                        <th>Pledged (NGN)</th>
                                        <th>Paid (NGN)</th>
                                        <th>Remaining (NGN)</th>
                                        <th>Progress</th>
                                        <th>Status</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    {pledges.map((p) => (
                                        <tr key={p.id}>
                                            <td>
                                                <strong>{p.donor_display}</strong>
                                            </td>
                                            <td>
                                                <strong>{p.title}</strong>
                                                <span className="table-sub">
                                                    Start: {p.start_date} {p.due_date ? `· Due: ${p.due_date}` : ''}
                                                </span>
                                            </td>
                                            <td>{formatNaira(p.pledged_amount)}</td>
                                            <td>{formatNaira(p.amount_paid)}</td>
                                            <td>{formatNaira(p.remaining_amount)}</td>
                                            <td>{p.progress_percentage}%</td>
                                            <td>
                                                <Badge
                                                    tone={
                                                        p.status === 'Fulfilled'
                                                            ? 'success'
                                                            : p.status === 'Active'
                                                              ? 'info'
                                                              : 'neutral'
                                                    }
                                                >
                                                    {p.status}
                                                </Badge>
                                            </td>
                                        </tr>
                                    ))}
                                </tbody>
                            </table>
                        </div>
                    )}
                </section>
            )}

            {activeTab === 'disputes' && (
                <section className="panel">
                    <div className="panel-header">
                        <h2>Member Contribution Inquiries & Disputes</h2>
                        <span className="muted-line">Finance verification queue</span>
                    </div>
                    {disputes.length === 0 ? (
                        <p className="empty-line">No member inquiries submitted.</p>
                    ) : (
                        <div className="table-wrap">
                            <table className="data-table">
                                <thead>
                                    <tr>
                                        <th>Submitted</th>
                                        <th>Member</th>
                                        <th>Type</th>
                                        <th>Details & Reference</th>
                                        <th>Status</th>
                                        <th>Action</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    {disputes.map((d) => (
                                        <tr key={d.id}>
                                            <td>{new Date(d.created_at).toLocaleDateString()}</td>
                                            <td>
                                                <strong>{d.donor_display}</strong>
                                            </td>
                                            <td>{d.request_type}</td>
                                            <td>
                                                <p>{d.description}</p>
                                                {d.supporting_reference && (
                                                    <span className="table-sub">Ref: {d.supporting_reference}</span>
                                                )}
                                                {d.resolution_summary && (
                                                    <span className="table-sub">Resolution: {d.resolution_summary}</span>
                                                )}
                                            </td>
                                            <td>
                                                <Badge
                                                    tone={
                                                        d.status === 'Resolved'
                                                            ? 'success'
                                                            : d.status === 'Rejected'
                                                              ? 'danger'
                                                              : 'warning'
                                                    }
                                                >
                                                    {d.status}
                                                </Badge>
                                            </td>
                                            <td>
                                                {can.verify && (
                                                    <button
                                                        type="button"
                                                        className="btn btn-secondary btn-xs"
                                                        onClick={() => openDisputeModal(d)}
                                                    >
                                                        Review / Resolve
                                                    </button>
                                                )}
                                            </td>
                                        </tr>
                                    ))}
                                </tbody>
                            </table>
                        </div>
                    )}
                </section>
            )}

            {correctTarget && (
                <div className="modal-backdrop">
                    <div className="modal-card">
                        <h2>Audited Contribution Correction</h2>
                        <p className="muted-line">
                            Receipt <code>{correctTarget.receipt_reference}</code> · Previous values and reason are preserved in the immutable audit trail.
                        </p>
                        <form onSubmit={submitCorrection} className="form-stack" style={{ marginTop: 14 }}>
                            <label>
                                <span>Contribution Type</span>
                                <select
                                    value={correctForm.data.contribution_type}
                                    onChange={(e) => correctForm.setData('contribution_type', e.target.value)}
                                >
                                    {contributionTypes.map((t) => (
                                        <option key={t} value={t}>
                                            {t}
                                        </option>
                                    ))}
                                </select>
                                <FieldError message={correctForm.errors.contribution_type} />
                            </label>
                            <div className="form-grid-2">
                                <label>
                                    <span>Amount (NGN / ₦)</span>
                                    <input
                                        type="number"
                                        step="0.01"
                                        min="1"
                                        value={correctForm.data.amount}
                                        onChange={(e) => correctForm.setData('amount', e.target.value)}
                                        required
                                    />
                                    <FieldError message={correctForm.errors.amount} />
                                </label>
                                <label>
                                    <span>Contribution Date</span>
                                    <input
                                        type="date"
                                        value={correctForm.data.contribution_date}
                                        onChange={(e) => correctForm.setData('contribution_date', e.target.value)}
                                        required
                                    />
                                    <FieldError message={correctForm.errors.contribution_date} />
                                </label>
                            </div>
                            <label>
                                <span>Payment Method</span>
                                <select
                                    value={correctForm.data.payment_method}
                                    onChange={(e) => correctForm.setData('payment_method', e.target.value)}
                                >
                                    {paymentMethods.map((m) => (
                                        <option key={m} value={m}>
                                            {m}
                                        </option>
                                    ))}
                                </select>
                                <FieldError message={correctForm.errors.payment_method} />
                            </label>
                            <label>
                                <span>Reason for Correction (Required for Audit Trail)</span>
                                <textarea
                                    rows={3}
                                    value={correctForm.data.reason}
                                    onChange={(e) => correctForm.setData('reason', e.target.value)}
                                    placeholder="Explain why this contribution is being corrected..."
                                    required
                                />
                                <FieldError message={correctForm.errors.reason} />
                            </label>
                            <div className="form-actions">
                                <button type="button" className="btn btn-secondary" onClick={() => setCorrectTarget(null)}>
                                    Cancel
                                </button>
                                <button type="submit" className="btn btn-primary" disabled={correctForm.processing}>
                                    {correctForm.processing ? 'Saving...' : 'Save Audited Correction'}
                                </button>
                            </div>
                        </form>
                    </div>
                </div>
            )}

            {reverseTarget && (
                <div className="modal-backdrop">
                    <div className="modal-card">
                        <h2>Reverse Contribution</h2>
                        <p className="muted-line">
                            Reversing <code>{reverseTarget.receipt_reference}</code> ({formatNaira(reverseTarget.amount)}) removes it from settled totals while preserving the record for audit integrity. Verified contributions are never hard-deleted.
                        </p>
                        <form onSubmit={submitReversal} className="form-stack" style={{ marginTop: 14 }}>
                            <label>
                                <span>Reversal Reason (Required)</span>
                                <textarea
                                    rows={3}
                                    value={reverseForm.data.reason}
                                    onChange={(e) => reverseForm.setData('reason', e.target.value)}
                                    placeholder="Document the bank chargeback, duplicate entry, or reconciliation error..."
                                    required
                                />
                                <FieldError message={reverseForm.errors.reason} />
                            </label>
                            <label className="checkbox-row">
                                <input
                                    type="checkbox"
                                    checked={reverseForm.data.confirmed}
                                    onChange={(e) => reverseForm.setData('confirmed', e.target.checked)}
                                />
                                <span>I confirm this reversal is authorized and will be permanently logged.</span>
                            </label>
                            <FieldError message={reverseForm.errors.confirmed} />
                            <div className="form-actions">
                                <button type="button" className="btn btn-secondary" onClick={() => setReverseTarget(null)}>
                                    Cancel
                                </button>
                                <button type="submit" className="btn btn-danger" disabled={reverseForm.processing}>
                                    {reverseForm.processing ? 'Reversing...' : 'Confirm Reversal'}
                                </button>
                            </div>
                        </form>
                    </div>
                </div>
            )}

            {disputeTarget && (
                <div className="modal-backdrop">
                    <div className="modal-card">
                        <h2>Resolve Member Contribution Inquiry</h2>
                        <p className="muted-line">{disputeTarget.request_type} · {disputeTarget.donor_display}</p>
                        <form onSubmit={submitDisputeResolution} className="form-stack" style={{ marginTop: 14 }}>
                            <label>
                                <span>Updated Status</span>
                                <select
                                    value={disputeResolveForm.data.status}
                                    onChange={(e) => disputeResolveForm.setData('status', e.target.value)}
                                >
                                    <option value="Under Review">Under Review</option>
                                    <option value="Resolved">Resolved</option>
                                    <option value="Rejected">Rejected</option>
                                    <option value="Closed">Closed</option>
                                </select>
                                <FieldError message={disputeResolveForm.errors.status} />
                            </label>
                            <label>
                                <span>Resolution Summary (Visible to Member)</span>
                                <textarea
                                    rows={3}
                                    value={disputeResolveForm.data.resolution_summary}
                                    onChange={(e) => disputeResolveForm.setData('resolution_summary', e.target.value)}
                                    placeholder="Provide a clear explanation of the finance review outcome..."
                                    required
                                />
                                <FieldError message={disputeResolveForm.errors.resolution_summary} />
                            </label>
                            <div className="form-actions">
                                <button type="button" className="btn btn-secondary" onClick={() => setDisputeTarget(null)}>
                                    Cancel
                                </button>
                                <button type="submit" className="btn btn-primary" disabled={disputeResolveForm.processing}>
                                    {disputeResolveForm.processing ? 'Saving...' : 'Update Inquiry'}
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
