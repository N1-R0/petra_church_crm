import { Head } from '@inertiajs/react';
import type { ReactNode } from 'react';

export default function AuthLayout({ title, children }: { title: string; children: ReactNode }) {
    return (
        <>
            <Head title={title} />
            <main className="auth-page">
                <div className="auth-shell">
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
                    {children}
                    <p className="auth-footer">Petra Church CRM · Petra Church</p>
                </div>
            </main>
        </>
    );
}
