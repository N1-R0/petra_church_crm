import { FormEvent } from 'react';
import { Link, useForm } from '@inertiajs/react';
import { ArrowLeft, Info, Send } from 'lucide-react';
import AppLayout from '@/Layouts/AppLayout';
import { FieldError, formatNaira, PageHeader } from '@/Components/UI';
import '../PetraWorkspace.css';

interface Props {
    member: {
        id: string;
        full_name: string;
    };
    contributionTypes: string[];
    paymentMethods: string[];
    services: { id: string; name: string; session_date: string }[];
    pledges: { id: string; title: string; pledged_amount: number; amount_paid: number }[];
}

export default function SelfReport({ member, contributionTypes, paymentMethods, services, pledges }: Props) {
    const form = useForm({
        contribution_type: contributionTypes[0] || 'Tithe',
        amount: '',
        currency: 'NGN',
        contribution_date: new Date().toISOString().slice(0, 10),
        payment_method: paymentMethods[1] || 'Bank Transfer',
        reference: '',
        service_id: '',
        pledge_id: '',
        notes: '',
    });

    const submit = (e: FormEvent) => {
        e.preventDefault();
        form.post('/my-giving/report');
    };

    const previewAmount = Number(form.data.amount || 0);

    return (
        <AppLayout title="Self-Report Contribution">
            <div className="petra-workspace self-report-workspace">
                <PageHeader
                    eyebrow="Member stewardship · Self-reported contribution"
                    title="Report a contribution"
                    subtitle={`Record a contribution made for ${member.full_name}. Every self-reported entry remains pending until it is reconciled by Petra Finance.`}
                    actions={
                        <Link href="/my-giving" className="btn btn-secondary">
                            <ArrowLeft /> Back to My Giving
                        </Link>
                    }
                />

                <section className="panel" style={{ maxWidth: 900 }}>
                    <div className="workspace-note" style={{ marginBottom: 20 }}>
                        <Info />
                        <p className="muted-line" style={{ margin: 0 }}>
                            <strong>Verification policy:</strong> Self-reported contributions do not count toward verified annual totals, official statements, or confirmed receipts until church finance verifies them.
                        </p>
                    </div>

                    <form onSubmit={submit} className="form-stack">
                        <div className="form-grid-2">
                            <label>
                                <span>Contribution type</span>
                                <select value={form.data.contribution_type} onChange={(e) => form.setData('contribution_type', e.target.value)}>
                                    {contributionTypes.map((type) => <option key={type} value={type}>{type}</option>)}
                                </select>
                                <FieldError message={form.errors.contribution_type} />
                            </label>

                            <label>
                                <span>Amount in Nigerian Naira (₦ / NGN)</span>
                                <input
                                    type="number"
                                    step="0.01"
                                    min="1"
                                    value={form.data.amount}
                                    onChange={(e) => form.setData('amount', e.target.value)}
                                    placeholder="e.g. 25000.00"
                                    required
                                />
                                {previewAmount > 0 && <span className="muted-line">Preview: {formatNaira(previewAmount)}</span>}
                                <FieldError message={form.errors.amount} />
                            </label>
                        </div>

                        <div className="form-grid-3">
                            <label>
                                <span>Contribution date</span>
                                <input type="date" value={form.data.contribution_date} onChange={(e) => form.setData('contribution_date', e.target.value)} required />
                                <FieldError message={form.errors.contribution_date} />
                            </label>

                            <label>
                                <span>Payment method</span>
                                <select value={form.data.payment_method} onChange={(e) => form.setData('payment_method', e.target.value)}>
                                    {paymentMethods.map((method) => <option key={method} value={method}>{method}</option>)}
                                </select>
                                <FieldError message={form.errors.payment_method} />
                            </label>

                            <label>
                                <span>Bank / payment reference (optional)</span>
                                <input
                                    type="text"
                                    value={form.data.reference}
                                    onChange={(e) => form.setData('reference', e.target.value)}
                                    placeholder="e.g. NIP-20261112-8841"
                                />
                                <FieldError message={form.errors.reference} />
                            </label>
                        </div>

                        <div className="form-grid-2">
                            <label>
                                <span>Service / event (optional)</span>
                                <select value={form.data.service_id} onChange={(e) => form.setData('service_id', e.target.value)}>
                                    <option value="">General / unassigned service</option>
                                    {services.map((service) => (
                                        <option key={service.id} value={service.id}>{service.name} ({service.session_date})</option>
                                    ))}
                                </select>
                                <FieldError message={form.errors.service_id} />
                            </label>

                            <label>
                                <span>Link to active pledge (optional)</span>
                                <select value={form.data.pledge_id} onChange={(e) => form.setData('pledge_id', e.target.value)}>
                                    <option value="">Not linked to a pledge</option>
                                    {pledges.map((pledge) => (
                                        <option key={pledge.id} value={pledge.id}>
                                            {pledge.title} ({formatNaira(pledge.amount_paid)} / {formatNaira(pledge.pledged_amount)})
                                        </option>
                                    ))}
                                </select>
                                <FieldError message={form.errors.pledge_id} />
                            </label>
                        </div>

                        <label>
                            <span>Note (optional)</span>
                            <textarea
                                rows={3}
                                value={form.data.notes}
                                onChange={(e) => form.setData('notes', e.target.value)}
                                placeholder="Optional note for church finance verification..."
                            />
                            <FieldError message={form.errors.notes} />
                        </label>

                        <div className="form-actions">
                            <Link href="/my-giving" className="btn btn-secondary">Cancel</Link>
                            <button type="submit" className="btn btn-primary" disabled={form.processing}>
                                <Send /> {form.processing ? 'Submitting...' : 'Submit contribution'}
                            </button>
                        </div>
                    </form>
                </section>
            </div>
        </AppLayout>
    );
}
