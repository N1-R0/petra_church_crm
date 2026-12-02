import { Head, Link } from '@inertiajs/react';
import { ArrowRight, CheckCircle2, FileCheck2, ShieldCheck, XCircle } from 'lucide-react';
import { formatNaira } from '@/Components/UI';
import './Public.css';

interface Props {
    code: string;
    valid: boolean;
    receipt?: {
        receipt_number: string;
        verification_code: string;
        contribution_type: string;
        amount: number;
        currency: string;
        contribution_date: string;
        status: string;
        donor_reference: string;
    } | null;
}

export default function ReceiptVerify({ code, valid, receipt }: Props) {
    const isVerified = valid && Boolean(receipt);

    return (
        <div className="petra-public">
            <Head title="Receipt Verification" />

            <header className="pp-header pp-container">
                <Link href="/" className="pp-brand" aria-label="Petra home">
                    <img src="/images/petra-logo.png" alt="" />
                    <span className="pp-brand-copy">
                        <strong>Petra</strong>
                        <span>Contribution Receipt Verification</span>
                    </span>
                </Link>
                <span className="pp-header-note"><ShieldCheck /> Public verification service</span>
            </header>

            <main className="pp-result-wrap">
                <article className="pp-result-card">
                    <header className="pp-result-head">
                        <span className={`pp-result-mark ${isVerified ? '' : 'pp-result-mark--invalid'}`}>
                            {isVerified ? <CheckCircle2 /> : <XCircle />}
                        </span>
                        <p className="pp-kicker">Verification result</p>
                        <h1>{isVerified ? 'Receipt verified' : 'Receipt not verified'}</h1>
                        <p>Reference <code className="pp-code">{code}</code></p>
                    </header>

                    <div className="pp-result-body">
                        {valid && receipt ? (
                            <>
                                <div className="pp-receipt-status">
                                    <span>Petra contribution receipt</span>
                                    <span className="pp-badge pp-badge--valid">
                                        <FileCheck2 size={14} /> {receipt.status}
                                    </span>
                                </div>
                                <dl className="pp-detail-list">
                                    <div>
                                        <dt>Receipt number</dt>
                                        <dd><code className="pp-code">{receipt.receipt_number}</code></dd>
                                    </div>
                                    <div>
                                        <dt>Contribution type</dt>
                                        <dd>{receipt.contribution_type}</dd>
                                    </div>
                                    <div>
                                        <dt>Settled amount</dt>
                                        <dd>{formatNaira(receipt.amount)}</dd>
                                    </div>
                                    <div>
                                        <dt>Contribution date</dt>
                                        <dd>{receipt.contribution_date}</dd>
                                    </div>
                                    <div>
                                        <dt>Donor alias (anonymized)</dt>
                                        <dd><code className="pp-code">{receipt.donor_reference}</code></dd>
                                    </div>
                                </dl>
                            </>
                        ) : (
                            <div className="pp-alert pp-alert--error" style={{ margin: 0 }} role="alert">
                                <XCircle />
                                <span>
                                    No verified contribution receipt matches reference <code className="pp-code">{code}</code>. Pending, reversed, or invalid references cannot be verified publicly.
                                </span>
                            </div>
                        )}
                    </div>

                    <div className="pp-result-actions">
                        <Link href="/login" className="pp-link">
                            Return to Petra Portal <ArrowRight size={16} />
                        </Link>
                    </div>
                </article>
            </main>

            <footer className="pp-footer pp-container">
                Petra Church CRM · Verification displays anonymized receipt information only.
            </footer>
        </div>
    );
}
