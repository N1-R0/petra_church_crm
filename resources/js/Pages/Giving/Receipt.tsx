import { Link } from '@inertiajs/react';
import { ArrowLeft, Printer, ShieldCheck } from 'lucide-react';
import AppLayout from '@/Layouts/AppLayout';
import { Badge, formatNaira, PageHeader } from '@/Components/UI';
import '../PetraWorkspace.css';

interface Props {
    receipt: {
        id: string;
        receipt_number: string;
        verification_code: string;
        member_name: string;
        contribution_type: string;
        amount: number;
        currency: string;
        contribution_date: string;
        payment_method: string;
        status: string;
        issued_at?: string | null;
    };
}

export default function Receipt({ receipt }: Props) {
    return (
        <AppLayout title={`Receipt ${receipt.receipt_number}`}>
            <div className="petra-workspace receipt-workspace">
                <PageHeader
                    eyebrow="Verified contribution receipt"
                    title={`Receipt ${receipt.receipt_number}`}
                    subtitle="An official, church-verified stewardship record with a unique verification reference."
                    actions={
                        <div className="action-row">
                            <Link href="/my-giving" className="btn btn-secondary">
                                <ArrowLeft /> Back to My Giving
                            </Link>
                            <button type="button" className="btn btn-primary" onClick={() => window.print()}>
                                <Printer /> Print receipt
                            </button>
                        </div>
                    }
                />

                <section className="document-shell">
                    <div className="document-brand">
                        <div className="document-brand-main">
                            <img src="/images/petra-logo.png" alt="Petra logo" className="document-logo" />
                            <div>
                                <h2>Petra Church CRM</h2>
                                <p className="muted-line">Verified Contribution Receipt</p>
                            </div>
                        </div>
                        <Badge tone="success">{receipt.status}</Badge>
                    </div>

                    <div className="document-total">
                        <p className="eyebrow">Confirmed contribution amount</p>
                        <strong>{formatNaira(receipt.amount)}</strong>
                        <span className="muted-line">{receipt.contribution_type} · Nigerian Naira (₦ / NGN)</span>
                    </div>

                    <dl className="detail-list">
                        <div>
                            <dt>Receipt reference</dt>
                            <dd><code>{receipt.receipt_number}</code></dd>
                        </div>
                        <div>
                            <dt>Verification code</dt>
                            <dd><code>{receipt.verification_code}</code></dd>
                        </div>
                        <div>
                            <dt>Contributor</dt>
                            <dd>{receipt.member_name}</dd>
                        </div>
                        <div>
                            <dt>Contribution date</dt>
                            <dd>{receipt.contribution_date}</dd>
                        </div>
                        <div>
                            <dt>Payment channel</dt>
                            <dd>{receipt.payment_method}</dd>
                        </div>
                        <div>
                            <dt>Issued timestamp</dt>
                            <dd>{receipt.issued_at ? new Date(receipt.issued_at).toLocaleString() : 'Verified'}</dd>
                        </div>
                    </dl>

                    <div className="workspace-note" style={{ marginTop: 20 }}>
                        <ShieldCheck />
                        <p className="muted-line" style={{ margin: 0 }}>
                            Verification URL: <code>/verify-receipt/{receipt.verification_code}</code>. This document confirms a verified stewardship record in Petra Church CRM.
                        </p>
                    </div>
                </section>
            </div>
        </AppLayout>
    );
}
