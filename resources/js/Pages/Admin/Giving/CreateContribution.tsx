import { FormEvent } from 'react';
import { Link, useForm } from '@inertiajs/react';
import AppLayout from '@/Layouts/AppLayout';
import '../AdminPages.css';
import { FieldError, formatNaira, PageHeader } from '@/Components/UI';

interface MemberOption {
    id: string;
    full_name: string;
    donor_alias: string;
    email?: string | null;
}

interface ExternalDonorOption {
    id: string;
    full_name: string;
    email?: string | null;
    phone?: string | null;
}

interface ServiceOption {
    id: string;
    name: string;
    session_date: string;
}

interface PledgeOption {
    id: string;
    member_id: string;
    title: string;
    pledged_amount: number;
    amount_paid: number;
}

interface Props {
    members: MemberOption[];
    externalDonors?: ExternalDonorOption[];
    services: ServiceOption[];
    pledges: PledgeOption[];
    contributionTypes: string[];
    paymentMethods: string[];
    canVerifyImmediately: boolean;
}

export default function CreateContribution({
    members,
    externalDonors = [],
    services,
    pledges,
    contributionTypes,
    paymentMethods,
    canVerifyImmediately,
}: Props) {
    const form = useForm({
        donor_type: 'member' as 'member' | 'external' | 'anonymous',
        is_anonymous: false,
        member_id: '',
        external_donor_id: '',
        external_donor_name: '',
        external_donor_email: '',
        external_donor_phone: '',
        external_donor_consent: false,
        contribution_type: contributionTypes[0] || 'Tithe',
        amount: '',
        currency: 'NGN',
        contribution_date: new Date().toISOString().slice(0, 10),
        payment_method: paymentMethods[0] || 'Bank Transfer',
        reference: '',
        service_id: '',
        pledge_id: '',
        notes: '',
        verify_now: canVerifyImmediately,
    });

    const filteredPledges = form.data.member_id
        ? pledges.filter((p) => p.member_id === form.data.member_id)
        : pledges;

    const submit = (e: FormEvent) => {
        e.preventDefault();
        form.post('/admin/giving/contributions');
    };

    const previewAmount = Number(form.data.amount || 0);

    return (
        <AppLayout title="Record Contribution">
            <div className="admin-page admin-page--entry">
            <PageHeader
                eyebrow="Church Finance · Authorised Contribution Entry"
                title="Record Contribution (NGN)"
                subtitle="Enter a Church Member, External Donor, or Anonymous contribution in Nigerian Naira (₦ / NGN). External donors and anonymous contributions do not inflate church Member counts."
                actions={
                    <Link href="/admin/giving/contributions" className="btn btn-secondary">
                        ← Back to Contributions
                    </Link>
                }
            />

            <section className="panel contribution-entry-card">
                <form onSubmit={submit} className="form-stack">
                    <label>
                        <span>Contributor Category</span>
                        <select
                            value={form.data.donor_type}
                            onChange={(e) => {
                                const nextType = e.target.value as 'member' | 'external' | 'anonymous';
                                form.setData((prev) => ({
                                    ...prev,
                                    donor_type: nextType,
                                    is_anonymous: nextType === 'anonymous',
                                    member_id: nextType === 'member' ? prev.member_id : '',
                                    pledge_id: nextType === 'member' ? prev.pledge_id : '',
                                }));
                            }}
                        >
                            <option value="member">Church Member</option>
                            <option value="external">External Donor (Non-Member)</option>
                            <option value="anonymous">Anonymous / Unattributed Offering</option>
                        </select>
                    </label>

                    {form.data.donor_type === 'member' && (
                        <label>
                            <span>Select Church Member</span>
                            <select
                                value={form.data.member_id}
                                onChange={(e) => form.setData('member_id', e.target.value)}
                                required
                            >
                                <option value="">— Choose Member —</option>
                                {members.map((m) => (
                                    <option key={m.id} value={m.id}>
                                        {m.full_name} ({m.donor_alias}) {m.email ? `· ${m.email}` : ''}
                                    </option>
                                ))}
                            </select>
                            <FieldError message={form.errors.member_id} />
                        </label>
                    )}

                    {form.data.donor_type === 'external' && (
                        <div className="subpanel" style={{ display: 'grid', gap: 12 }}>
                            <p className="eyebrow">External Donor Profile (Does not create a Member record)</p>
                            {externalDonors.length > 0 && (
                                <label>
                                    <span>Existing External Donor (Optional)</span>
                                    <select
                                        value={form.data.external_donor_id}
                                        onChange={(e) => form.setData('external_donor_id', e.target.value)}
                                    >
                                        <option value="">— Or Enter New External Donor Below —</option>
                                        {externalDonors.map((ext) => (
                                            <option key={ext.id} value={ext.id}>
                                                {ext.full_name} {ext.email ? `(${ext.email})` : ''}
                                            </option>
                                        ))}
                                    </select>
                                </label>
                            )}
                            {!form.data.external_donor_id && (
                                <div className="form-grid-3">
                                    <label>
                                        <span>External Donor Name *</span>
                                        <input
                                            type="text"
                                            value={form.data.external_donor_name}
                                            onChange={(e) => form.setData('external_donor_name', e.target.value)}
                                            placeholder="Full Name or Organization"
                                            required={!form.data.external_donor_id}
                                        />
                                        <FieldError message={form.errors.external_donor_name} />
                                    </label>
                                    <label>
                                        <span>Email (Optional)</span>
                                        <input
                                            type="email"
                                            value={form.data.external_donor_email}
                                            onChange={(e) => form.setData('external_donor_email', e.target.value)}
                                        />
                                    </label>
                                    <label>
                                        <span>Phone (Optional)</span>
                                        <input
                                            type="tel"
                                            value={form.data.external_donor_phone}
                                            onChange={(e) => form.setData('external_donor_phone', e.target.value)}
                                        />
                                    </label>
                                </div>
                            )}
                        </div>
                    )}

                    <div className="form-grid-2">
                        <label>
                            <span>Contribution Type</span>
                            <select
                                value={form.data.contribution_type}
                                onChange={(e) => form.setData('contribution_type', e.target.value)}
                            >
                                {contributionTypes.map((type) => (
                                    <option key={type} value={type}>
                                        {type}
                                    </option>
                                ))}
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
                            {previewAmount > 0 && (
                                <span className="muted-line">Formatted preview: {formatNaira(previewAmount)}</span>
                            )}
                            <FieldError message={form.errors.amount} />
                        </label>
                    </div>

                    <div className="form-grid-3">
                        <label>
                            <span>Contribution Date</span>
                            <input
                                type="date"
                                value={form.data.contribution_date}
                                onChange={(e) => form.setData('contribution_date', e.target.value)}
                                required
                            />
                            <FieldError message={form.errors.contribution_date} />
                        </label>

                        <label>
                            <span>Payment Channel</span>
                            <select
                                value={form.data.payment_method}
                                onChange={(e) => form.setData('payment_method', e.target.value)}
                            >
                                {paymentMethods.map((method) => (
                                    <option key={method} value={method}>
                                        {method}
                                    </option>
                                ))}
                            </select>
                            <FieldError message={form.errors.payment_method} />
                        </label>

                        <label>
                            <span>External / Bank Reference (Optional)</span>
                            <input
                                type="text"
                                value={form.data.reference}
                                onChange={(e) => form.setData('reference', e.target.value)}
                                placeholder="e.g. NIP-20261111-0092"
                            />
                            <FieldError message={form.errors.reference} />
                        </label>
                    </div>

                    <div className="form-grid-2">
                        <label>
                            <span>Service / Event Reference (Optional)</span>
                            <select
                                value={form.data.service_id}
                                onChange={(e) => form.setData('service_id', e.target.value)}
                            >
                                <option value="">General / Unassigned Service</option>
                                {services.map((s) => (
                                    <option key={s.id} value={s.id}>
                                        {s.name} ({s.session_date})
                                    </option>
                                ))}
                            </select>
                            <FieldError message={form.errors.service_id} />
                        </label>

                        <label>
                            <span>Link to Active Pledge (Optional)</span>
                            <select
                                value={form.data.pledge_id}
                                onChange={(e) => form.setData('pledge_id', e.target.value)}
                                disabled={form.data.donor_type !== 'member'}
                            >
                                <option value="">Not linked to a pledge</option>
                                {filteredPledges.map((p) => (
                                    <option key={p.id} value={p.id}>
                                        {p.title} ({formatNaira(p.amount_paid)} / {formatNaira(p.pledged_amount)})
                                    </option>
                                ))}
                            </select>
                            <FieldError message={form.errors.pledge_id} />
                        </label>
                    </div>

                    <label>
                        <span>Restricted Finance Notes (Optional)</span>
                        <textarea
                            rows={2}
                            value={form.data.notes}
                            onChange={(e) => form.setData('notes', e.target.value)}
                            placeholder="Internal finance reconciliation note (restricted from public or aggregate views)..."
                        />
                        <FieldError message={form.errors.notes} />
                    </label>

                    {canVerifyImmediately && (
                        <div className="subpanel">
                            <label className="checkbox-row">
                                <input
                                    type="checkbox"
                                    checked={form.data.verify_now}
                                    onChange={(e) => form.setData('verify_now', e.target.checked)}
                                />
                                <span>
                                    <strong>Mark as Verified Immediately</strong> (Generates confirmed receipt and updates settled totals & linked pledge balance)
                                </span>
                            </label>
                        </div>
                    )}

                    <div className="form-actions">
                        <Link href="/admin/giving/contributions" className="btn btn-secondary">
                            Cancel
                        </Link>
                        <button type="submit" className="btn btn-primary" disabled={form.processing}>
                            {form.processing ? 'Recording...' : 'Record Contribution'}
                        </button>
                    </div>
                </form>
            </section>
            </div>
        </AppLayout>
    );
}
