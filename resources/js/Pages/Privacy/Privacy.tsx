import { Head, Link, useForm } from '@inertiajs/react';
import { CheckCircle2, Lock, ShieldAlert } from 'lucide-react';
import type { FormEvent } from 'react';
import { Badge, Button, Card } from '@/Components/UI';

type DpiaEntry = {
    id: number;
    title: string;
    owner?: string;
    status: string;
    summary?: string;
    review_notes?: string;
    updated_at?: string;
};

type Props = {
    dpiaEntries?: DpiaEntry[];
    privacyRequests?: any[];
    isAdmin?: boolean;
    acknowledgedAt?: string | null;
};

export default function Privacy({ dpiaEntries = [], acknowledgedAt = null }: Props) {
    const form = useForm({
        privacy_notice_version: 'v2-petra',
        terms_version: 'v2-petra',
    });

    const acknowledge = (e: FormEvent) => {
        e.preventDefault();
        form.post('/privacy/acknowledge');
    };

    return (
        <>
            <Head title="Privacy Policy & Data Protection" />
            <main className="legal-page">
                <div className="legal-shell">
                    <div className="auth-brand">
                        <img
                            src="/images/petra-logo.png"
                            alt="Petra logo"
                        />
                        <div>
                            <strong>Petra Church CRM</strong>
                            <small>Petra Church</small>
                        </div>
                    </div>

                    <article className="card legal-document">
                        <div style={{ display: 'flex', justifyContent: 'space-between', alignItems: 'center', flexWrap: 'wrap', gap: '12px' }}>
                            <div>
                                <p className="eyebrow">DATA PROTECTION & PRIVACY NOTICE</p>
                                <h1>Privacy Policy (Draft)</h1>
                            </div>
                            <Badge tone="warning">DRAFT – REQUIRES ORGANIZATIONAL REVIEW</Badge>
                        </div>

                        <p>
                            <strong>Petra Church CRM</strong> processes personal and stewardship data for approved church membership administration, pastoral care, member self-service portal access, and financial contribution accountability.
                        </p>

                        <h2>1. Categories of Data Processed</h2>
                        <ul>
                            <li><strong>Member Identity & Contact Records:</strong> Name, email address, phone number, residential address, household/unit assignment, and emergency contacts.</li>
                            <li><strong>Evangelism & Outreach Contact Capture:</strong> Voluntary first-contact records submitted via our permanent public outreach link (<code>/outreach</code>) or authorized outreach teams, including contact details, area/locality, encounter dates/types, and follow-up outcomes. Outreach contacts are stored separately from church Members until explicit conversion.</li>
                            <li><strong>Purpose-Specific Consent Records:</strong> Separate consent logs for (a) follow-up contact, (b) promotional/event broadcasts, and (c) pastoral support contact, including source and timestamp.</li>
                            <li><strong>Restricted Prayer Requests, Pastoral Follow-Up & Testimonies (/connect):</strong> Guest and member prayer requests, pastoral follow-up requests, and testimonies with confidentiality classifications, Secretariat operational routing redaction, explicit publication consent for testimonies, and privacy-aware CSV/PDF exports.</li>
                            <li><strong>Optional Member Profile Photos:</strong> Strictly validated JPEG/PNG/WebP photographs stored privately for pastoral recognition and excluded from bulk exports.</li>
                            <li><strong>Role-Based Access & Staging Isolation:</strong> Granular permissions separating General Admin, Finance Admin, Accounts Officer, Lead Pastor, Pastor, Secretariat, Outreach Officer, Staff, and Member access. Staging environments use isolated databases and synthetic test data only.</li>
                        </ul>

                        <h2>2. Restricted Finance Access & Donor Anonymity</h2>
                        <p>
                            Giving records are treated as sensitive personal information. Default administrative dashboards present only aggregated totals, trends, and category breakdowns subject to a minimum-group privacy threshold (categories with fewer than 5 distinct contributors are grouped to prevent re-identification). Pastors and general staff do not automatically receive access to individual donor amounts. Named donor reconciliation access requires explicit authorization and generates an immutable audit log event.
                        </p>

                        <h2>3. Service Providers & Infrastructure</h2>
                        <p>
                            Petra Church CRM operates on encrypted PostgreSQL database storage (Supabase PostgreSQL), containerized application hosting (Vercel / FrankenPHP), and transactional email delivery (Mailtrap SMTP). Transactional emails never include plaintext passwords, OTP secrets in logs, or sensitive contribution amounts by default.
                        </p>

                        <h2>4. Data Retention Placeholder</h2>
                        <p>
                            <em>[RETENTION PLACEHOLDER – REQUIRES ORGANIZATIONAL & LEGAL APPROVAL]:</em> Member profile records, verified financial contribution ledgers, and audit logs are retained in accordance with church governance policy and applicable Nigerian financial and data protection regulations (NDPA). Specific retention schedules must be ratified by church leadership before production sign-off.
                        </p>

                        <h2>5. Member Access, Correction & Dispute Rights</h2>
                        <p>
                            Authenticated members have the right to view their personal profile, download verified giving statements and receipts, update self-service contact preferences, request profile corrections for restricted identity fields, and submit missing/incorrect contribution review requests to the Finance Office without altering historical ledger records.
                        </p>

                        <hr style={{ border: 0, borderTop: '1px solid var(--line)', margin: '28px 0' }} />

                        <h2>Data Protection Impact Assessment (DPIA) Register</h2>
                        {dpiaEntries.map((entry) => (
                            <Card key={entry.id} style={{ marginTop: '14px', background: 'var(--surface-2)' }}>
                                <div className="card-head">
                                    <div>
                                        <p className="eyebrow"><ShieldAlert style={{ verticalAlign: 'middle', marginRight: '6px' }} /> DPIA ENTRY</p>
                                        <h3>{entry.title}</h3>
                                    </div>
                                    <Badge tone="warning">{entry.status}</Badge>
                                </div>
                                <p>{entry.summary}</p>
                                {entry.review_notes && (
                                    <pre style={{ whiteSpace: 'pre-wrap', fontSize: '0.82rem', background: 'var(--surface)', padding: '12px', borderRadius: '8px', border: '1px solid var(--line)' }}>
                                        {entry.review_notes}
                                    </pre>
                                )}
                            </Card>
                        ))}

                        <div style={{ marginTop: '28px', display: 'flex', justifyContent: 'space-between', alignItems: 'center', flexWrap: 'wrap', gap: '12px' }}>
                            <div style={{ display: 'flex', gap: '12px', alignItems: 'center' }}>
                                <Link href="/dashboard" className="btn btn-secondary">Back to workspace</Link>
                                <Link href="/terms" className="btn btn-ghost">Terms of Use</Link>
                            </div>

                            <form onSubmit={acknowledge}>
                                <Button type="submit" disabled={form.processing}>
                                    <CheckCircle2 />
                                    {acknowledgedAt ? 'Re-acknowledge Privacy Notice' : 'Acknowledge Privacy Notice'}
                                </Button>
                            </form>
                        </div>
                        {acknowledgedAt && (
                            <p className="muted" style={{ marginTop: '10px', fontSize: '0.78rem' }}>
                                <Lock style={{ width: '14px', height: '14px', verticalAlign: 'middle' }} /> Last acknowledged: {new Date(acknowledgedAt).toLocaleString()}
                            </p>
                        )}
                    </article>
                </div>
            </main>
        </>
    );
}
