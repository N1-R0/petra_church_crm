import { FormEvent, useState } from 'react';
import { Link, router, useForm } from '@inertiajs/react';
import AppLayout from '@/Layouts/AppLayout';
import '../AdminPages.css';
import { Badge, FieldError, formatNaira, PageHeader } from '@/Components/UI';

interface QueueItem {
    id: string;
    donor_display: string;
    donor_alias: string;
    donor_type: string;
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
    entry_source: string;
    reconciliation_notes?: string | null;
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

interface Props {
    queueItems: QueueItem[];
    disputes: DisputeItem[];
    namedMode: boolean;
    can: {
        verify: boolean;
        reverse: boolean;
        namedReconciliation: boolean;
    };
}

export default function Reconciliation({ queueItems, disputes, namedMode, can }: Props) {
    const [disputeTarget, setDisputeTarget] = useState<QueueItem | null>(null);
    const [resolveTarget, setResolveTarget] = useState<DisputeItem | null>(null);

    const disputeForm = useForm({
        reconciliation_notes: '',
    });

    const resolveForm = useForm({
        status: 'Resolved',
        resolution_summary: '',
    });

    const verifyItem = (id: string) => {
        router.post(`/admin/giving/contributions/${id}/verify`, {}, { preserveScroll: true });
    };

    const submitMarkDisputed = (e: FormEvent) => {
        e.preventDefault();
        if (!disputeTarget) return;
        disputeForm.post(`/admin/giving/contributions/${disputeTarget.id}/dispute`, {
            preserveScroll: true,
            onSuccess: () => {
                setDisputeTarget(null);
                disputeForm.reset();
            },
        });
    };

    const submitResolveInquiry = (e: FormEvent) => {
        e.preventDefault();
        if (!resolveTarget) return;
        resolveForm.post(`/admin/giving/disputes/${resolveTarget.id}/resolve`, {
            preserveScroll: true,
            onSuccess: () => {
                setResolveTarget(null);
                resolveForm.reset();
            },
        });
    };

    return (
        <AppLayout title="Finance Verification & Reconciliation">
            <div className="admin-page admin-page--reconciliation">
            <PageHeader
                eyebrow="Church Finance · Verification & Reconciliation Queue"
                title="Self-Reported & Pending Reconciliation"
                subtitle="Verify self-reported and pending contributions in Nigerian Naira (₦ / NGN), request clarification, or resolve member disputes."
                actions={
                    <div className="action-row">
                        <Link href="/admin/giving" className="btn btn-secondary">
                            ← Giving Dashboard
                        </Link>
                        <Link href="/admin/giving/contributions" className="btn btn-secondary">
                            Full Ledger
                        </Link>
                    </div>
                }
            />

            {namedMode && (
                <div className="alert alert-info">
                    <strong>Audited Reconciliation Access:</strong> Named donor details are displayed for authorized verification and logged in the Audit Log (`named_giving_record_accessed`).
                </div>
            )}

            <section className="panel">
                <div className="panel-header">
                    <div>
                        <h2>Self-Reported & Pending Verification Queue ({queueItems.length})</h2>
                        <p className="muted-line">
                            Items remain excluded from verified church inflow, statements, and receipts until verified here.
                        </p>
                    </div>
                </div>

                {queueItems.length === 0 ? (
                    <div className="empty-state">
                        <h3>Reconciliation queue is clear</h3>
                        <p>All self-reported and pending contributions have been reviewed.</p>
                    </div>
                ) : (
                    <div className="table-wrap">
                        <table className="data-table">
                            <thead>
                                <tr>
                                    <th>Date</th>
                                    <th>Donor ({namedMode ? 'Named' : 'Masked'})</th>
                                    <th>Giving Type</th>
                                    <th>Amount (NGN)</th>
                                    <th>Method & Reference</th>
                                    <th>Status / Source</th>
                                    <th>Reconciliation Actions</th>
                                </tr>
                            </thead>
                            <tbody>
                                {queueItems.map((item) => (
                                    <tr key={item.id}>
                                        <td>{item.date}</td>
                                        <td>
                                            <strong>{item.donor_display}</strong>
                                            <span className="table-sub">Type: {item.donor_type}</span>
                                        </td>
                                        <td>
                                            <strong>{item.contribution_type}</strong>
                                            {item.pledge_title && (
                                                <span className="table-sub">Pledge: {item.pledge_title}</span>
                                            )}
                                        </td>
                                        <td>
                                            <strong>{formatNaira(item.amount)}</strong>
                                        </td>
                                        <td>
                                            <strong>{item.payment_method}</strong>
                                            <span className="table-sub">
                                                Ref: <code>{item.external_reference || 'None'}</code>
                                            </span>
                                        </td>
                                        <td>
                                            <Badge tone={item.status === 'Disputed' ? 'danger' : 'warning'}>
                                                {item.status}
                                            </Badge>
                                            <span className="table-sub">Source: {item.entry_source}</span>
                                            {item.reconciliation_notes && (
                                                <span className="table-sub">Note: {item.reconciliation_notes}</span>
                                            )}
                                        </td>
                                        <td>
                                            <div className="action-row">
                                                {can.verify && (
                                                    <>
                                                        <button
                                                            type="button"
                                                            className="btn btn-primary btn-xs"
                                                            onClick={() => verifyItem(item.id)}
                                                        >
                                                            Verify
                                                        </button>
                                                        <button
                                                            type="button"
                                                            className="btn btn-secondary btn-xs"
                                                            onClick={() => setDisputeTarget(item)}
                                                        >
                                                            Mark Disputed / Request Info
                                                        </button>
                                                    </>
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

            <section className="panel">
                <div className="panel-header">
                    <h2>Open Member Contribution Disputes ({disputes.length})</h2>
                </div>
                {disputes.length === 0 ? (
                    <p className="empty-line">No open member contribution disputes.</p>
                ) : (
                    <div className="table-wrap">
                        <table className="data-table">
                            <thead>
                                <tr>
                                    <th>Date</th>
                                    <th>Member</th>
                                    <th>Request Type</th>
                                    <th>Description & Reference</th>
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
                                        </td>
                                        <td>
                                            <Badge tone="warning">{d.status}</Badge>
                                        </td>
                                        <td>
                                            {can.verify && (
                                                <button
                                                    type="button"
                                                    className="btn btn-secondary btn-xs"
                                                    onClick={() => setResolveTarget(d)}
                                                >
                                                    Resolve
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

            {disputeTarget && (
                <div className="modal-backdrop">
                    <div className="modal-card">
                        <h2>Request Clarification / Mark Disputed</h2>
                        <form onSubmit={submitMarkDisputed} className="form-stack" style={{ marginTop: 14 }}>
                            <label>
                                <span>Reconciliation Note / Clarification Needed</span>
                                <textarea
                                    rows={3}
                                    value={disputeForm.data.reconciliation_notes}
                                    onChange={(e) => disputeForm.setData('reconciliation_notes', e.target.value)}
                                    placeholder="Explain what bank reference or receipt detail is needed..."
                                    required
                                />
                                <FieldError message={disputeForm.errors.reconciliation_notes} />
                            </label>
                            <div className="form-actions">
                                <button type="button" className="btn btn-secondary" onClick={() => setDisputeTarget(null)}>
                                    Cancel
                                </button>
                                <button type="submit" className="btn btn-primary" disabled={disputeForm.processing}>
                                    Save & Notify Member
                                </button>
                            </div>
                        </form>
                    </div>
                </div>
            )}

            {resolveTarget && (
                <div className="modal-backdrop">
                    <div className="modal-card">
                        <h2>Resolve Member Inquiry</h2>
                        <form onSubmit={submitResolveInquiry} className="form-stack" style={{ marginTop: 14 }}>
                            <label>
                                <span>Status</span>
                                <select
                                    value={resolveForm.data.status}
                                    onChange={(e) => resolveForm.setData('status', e.target.value)}
                                >
                                    <option value="Under Review">Under Review</option>
                                    <option value="Resolved">Resolved</option>
                                    <option value="Rejected">Rejected</option>
                                    <option value="Closed">Closed</option>
                                </select>
                            </label>
                            <label>
                                <span>Resolution Summary</span>
                                <textarea
                                    rows={3}
                                    value={resolveForm.data.resolution_summary}
                                    onChange={(e) => resolveForm.setData('resolution_summary', e.target.value)}
                                    required
                                />
                            </label>
                            <div className="form-actions">
                                <button type="button" className="btn btn-secondary" onClick={() => setResolveTarget(null)}>
                                    Cancel
                                </button>
                                <button type="submit" className="btn btn-primary" disabled={resolveForm.processing}>
                                    Save Resolution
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
