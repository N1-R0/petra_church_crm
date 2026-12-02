import { Head, Link } from '@inertiajs/react';
import { Badge } from '@/Components/UI';

export default function Terms() {
    return (
        <>
            <Head title="Terms of Use" />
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
                            <h1>Terms of Use</h1>
                            <Badge>Petra Church CRM</Badge>
                        </div>
                        <p>
                            Use of <strong>Petra Church CRM</strong> is restricted to invited church members, ministry staff, pastoral care teams, and authorized finance administrators.
                        </p>
                        <h2>Authorized Access & Confidentiality</h2>
                        <p>
                            Users must access only the records and modules authorized for their role. Unauthorized export, disclosure, or ranking of member contribution data or confidential pastoral notes is strictly prohibited and audited.
                        </p>
                        <h2>Contribution Statements & Receipts</h2>
                        <p>
                            Contribution statements and receipts generated in Nigerian Naira (NGN) reflect verified records in the system as of the generation timestamp and do not automatically constitute tax deductibility certificates without formal legal confirmation.
                        </p>
                        <div style={{ marginTop: '24px', display: 'flex', gap: '12px' }}>
                            <Link href="/dashboard" className="btn btn-secondary">Back to workspace</Link>
                            <Link href="/privacy" className="btn btn-ghost">Privacy Policy</Link>
                        </div>
                    </article>
                </div>
            </main>
        </>
    );
}
