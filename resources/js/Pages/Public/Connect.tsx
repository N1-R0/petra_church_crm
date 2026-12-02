import { type FormEvent, useState } from 'react';
import { Head, Link, useForm, usePage } from '@inertiajs/react';
import {
    ArrowRight,
    CheckCircle2,
    HeartHandshake,
    LockKeyhole,
    MessageCircle,
    ShieldCheck,
    Sparkles,
    UserCheck,
} from 'lucide-react';
import { FieldError } from '@/Components/UI';
import type { PageProps } from '@/types';
import './Public.css';

interface Props {
    prefillMember?: {
        full_name: string;
        phone?: string | null;
        email?: string | null;
        area?: string | null;
    } | null;
    isAuthenticatedMember: boolean;
    prayerCategories: string[];
    testimonyCategories: string[];
    confidentialityLevels: string[];
}

type SubmissionType = 'prayer' | 'testimony' | 'pastoral_followup';

export default function Connect({
    prefillMember,
    isAuthenticatedMember,
    prayerCategories,
    testimonyCategories,
    confidentialityLevels,
}: Props) {
    const { flash } = usePage<PageProps>().props;
    const initialType: SubmissionType =
        typeof window !== 'undefined' && new URLSearchParams(window.location.search).get('type') === 'testimony'
            ? 'testimony'
            : 'prayer';

    const [submissionType, setSubmissionType] = useState<SubmissionType>(initialType);

    const form = useForm({
        submission_type: initialType as SubmissionType,
        guest_name: prefillMember?.full_name || '',
        guest_phone: prefillMember?.phone || '',
        guest_email: prefillMember?.email || '',
        area: prefillMember?.area || '',
        category: prayerCategories[0] || 'Other',
        confidentiality_level: confidentialityLevels[0] || 'Pastoral Restricted',
        request_text: '',
        testimony_text: '',
        occurred_at: '',
        contact_requested: '' as '' | '1' | '0',
        preferred_contact_method: 'Phone / Call',
        publication_consent: '' as '' | '1' | '0',
        contact_consent: '' as '' | '1' | '0',
        privacy_acknowledged: false,
    });

    const switchType = (next: SubmissionType) => {
        setSubmissionType(next);
        form.setData({
            ...form.data,
            submission_type: next,
            category: next === 'testimony' ? testimonyCategories[0] || 'Other' : prayerCategories[0] || 'Other',
        });
    };

    const handleSubmit = (e: FormEvent) => {
        e.preventDefault();
        form.transform((data) => ({
            ...data,
            submission_type: submissionType,
            contact_requested:
                submissionType === 'pastoral_followup'
                    ? true
                    : data.contact_requested === '1'
                      ? true
                      : data.contact_requested === '0'
                        ? false
                        : null,
            publication_consent:
                data.publication_consent === '1' ? true : data.publication_consent === '0' ? false : null,
            contact_consent: data.contact_consent === '1' ? true : data.contact_consent === '0' ? false : null,
        }));
        form.post('/connect', {
            onSuccess: () => form.reset('request_text', 'testimony_text', 'occurred_at'),
        });
    };

    const modeCopy = {
        prayer: {
            kicker: 'Prayer support',
            title: 'You do not have to carry it alone.',
            lead: 'Share what is on your heart. You decide who may see it and whether you would like a response.',
        },
        testimony: {
            kicker: 'Share your story',
            title: 'Celebrate what God has done.',
            lead: 'Your testimony can encourage the Petra community. Publication is always a separate choice.',
        },
        pastoral_followup: {
            kicker: 'Pastoral care',
            title: 'Ask for a caring conversation.',
            lead: 'Request follow-up from Petra’s pastoral team and share only the context you are comfortable providing.',
        },
    }[submissionType];

    return (
        <div className="petra-public">
            <Head title="Connect with Petra · Prayer, Testimony & Pastoral Support" />

            <header className="pp-header pp-container">
                <Link href="/" className="pp-brand" aria-label="Petra home">
                    <img src="/images/petra-logo.png" alt="" />
                    <span className="pp-brand-copy">
                        <strong>Petra</strong>
                        <span>Prayer, Testimony &amp; Pastoral Care</span>
                    </span>
                </Link>
                <span className="pp-header-note"><ShieldCheck /> Shared with care</span>
            </header>

            <main className="pp-layout pp-container">
                <aside className="pp-intro">
                    <p className="pp-kicker">{modeCopy.kicker}</p>
                    <h1 className="pp-title">{modeCopy.title}</h1>
                    <p className="pp-lead">{modeCopy.lead}</p>

                    <ul className="pp-points">
                        <li><LockKeyhole /> Confidentiality options are respected</li>
                        <li><HeartHandshake /> Pastoral follow-up is handled by the care team</li>
                        <li><Sparkles /> Testimonies are never published without consent</li>
                    </ul>

                    {isAuthenticatedMember && (
                        <div className="pp-member-note">
                            <UserCheck />
                            <span>
                                Signed in as <strong>{prefillMember?.full_name}</strong>. Your submission will be securely linked to your member profile.
                            </span>
                        </div>
                    )}
                </aside>

                <section className="pp-form-card" aria-labelledby="connect-form-title">
                    <div className="pp-form-head">
                        <h2 id="connect-form-title">How can Petra support you?</h2>
                        <p>{isAuthenticatedMember ? 'Your member details are ready below.' : 'No member account is required.'}</p>

                        <div className="pp-tabs" role="tablist" aria-label="Submission type">
                            <button
                                type="button"
                                role="tab"
                                aria-selected={submissionType === 'prayer'}
                                className={submissionType === 'prayer' ? 'active' : ''}
                                onClick={() => switchType('prayer')}
                            >
                                Prayer request
                            </button>
                            <button
                                type="button"
                                role="tab"
                                aria-selected={submissionType === 'testimony'}
                                className={submissionType === 'testimony' ? 'active' : ''}
                                onClick={() => switchType('testimony')}
                            >
                                Testimony
                            </button>
                            <button
                                type="button"
                                role="tab"
                                aria-selected={submissionType === 'pastoral_followup'}
                                className={submissionType === 'pastoral_followup' ? 'active' : ''}
                                onClick={() => switchType('pastoral_followup')}
                            >
                                Pastoral follow-up
                            </button>
                        </div>
                    </div>

                    {flash?.success && (
                        <div className="pp-alert" role="status">
                            <CheckCircle2 /> <span>{flash.success}</span>
                        </div>
                    )}

                    <form onSubmit={handleSubmit} className="pp-form">
                        <section className="pp-section" aria-labelledby="connect-details">
                            <div className="pp-section-heading">
                                <span className="pp-section-number">01</span>
                                <div>
                                    <h3 id="connect-details">Your details</h3>
                                    <p>So we can identify your submission and contact you only when permitted.</p>
                                </div>
                            </div>

                            <div className="pp-grid-2">
                                <label className="pp-field">
                                    <span>Full name {!isAuthenticatedMember ? '*' : ''}</span>
                                    <input
                                        type="text"
                                        value={form.data.guest_name}
                                        onChange={(e) => form.setData('guest_name', e.target.value)}
                                        autoComplete="name"
                                        required={!isAuthenticatedMember}
                                    />
                                    <FieldError message={form.errors.guest_name} />
                                </label>
                                <label className="pp-field">
                                    <span>Phone number {!isAuthenticatedMember && submissionType !== 'testimony' ? '*' : <span className="pp-optional">Optional</span>}</span>
                                    <input
                                        type="tel"
                                        value={form.data.guest_phone}
                                        onChange={(e) => form.setData('guest_phone', e.target.value)}
                                        autoComplete="tel"
                                        required={!isAuthenticatedMember && submissionType !== 'testimony'}
                                    />
                                    <FieldError message={form.errors.guest_phone} />
                                </label>
                            </div>

                            <div className="pp-grid-2">
                                <label className="pp-field">
                                    <span>Email address <span className="pp-optional">Optional</span></span>
                                    <input
                                        type="email"
                                        value={form.data.guest_email}
                                        onChange={(e) => form.setData('guest_email', e.target.value)}
                                        autoComplete="email"
                                    />
                                    <FieldError message={form.errors.guest_email} />
                                </label>
                                <label className="pp-field">
                                    <span>Area / location <span className="pp-optional">Optional</span></span>
                                    <input
                                        type="text"
                                        value={form.data.area}
                                        onChange={(e) => form.setData('area', e.target.value)}
                                        autoComplete="address-level2"
                                    />
                                </label>
                            </div>
                        </section>

                        <section className="pp-section" aria-labelledby="connect-submission">
                            <div className="pp-section-heading">
                                <span className="pp-icon-box">
                                    {submissionType === 'testimony' ? <Sparkles /> : <MessageCircle />}
                                </span>
                                <div>
                                    <h3 id="connect-submission">
                                        {submissionType === 'testimony' ? 'Your testimony' : submissionType === 'pastoral_followup' ? 'Pastoral support request' : 'Your prayer request'}
                                    </h3>
                                    <p>Share only the details needed for this submission.</p>
                                </div>
                            </div>

                            {submissionType !== 'testimony' ? (
                                <>
                                    <div className="pp-grid-2">
                                        <label className="pp-field">
                                            <span>Category</span>
                                            <select value={form.data.category} onChange={(e) => form.setData('category', e.target.value)}>
                                                {prayerCategories.map((cat) => <option key={cat} value={cat}>{cat}</option>)}
                                            </select>
                                        </label>
                                        <label className="pp-field">
                                            <span>Confidentiality level</span>
                                            <select
                                                value={form.data.confidentiality_level}
                                                onChange={(e) => form.setData('confidentiality_level', e.target.value)}
                                            >
                                                {confidentialityLevels.map((level) => <option key={level} value={level}>{level}</option>)}
                                            </select>
                                        </label>
                                    </div>

                                    <div className="pp-private-box">
                                        <label className="pp-field">
                                            <span>{submissionType === 'pastoral_followup' ? 'How may our pastoral team support or follow up with you? *' : 'Prayer request *'}</span>
                                            <textarea
                                                rows={5}
                                                value={form.data.request_text}
                                                onChange={(e) => form.setData('request_text', e.target.value)}
                                                required
                                            />
                                            <FieldError message={form.errors.request_text} />
                                        </label>
                                    </div>

                                    {submissionType === 'prayer' && (
                                        <div className="pp-grid-2">
                                            <label className="pp-field">
                                                <span>May Petra contact you about this submission? *</span>
                                                <select
                                                    value={form.data.contact_requested}
                                                    onChange={(e) => form.setData('contact_requested', e.target.value as '' | '1' | '0')}
                                                    required
                                                >
                                                    <option value="">— Select Yes or No —</option>
                                                    <option value="1">Yes — Please contact me</option>
                                                    <option value="0">No — Prayer support only</option>
                                                </select>
                                                <FieldError message={form.errors.contact_requested} />
                                            </label>
                                            <label className="pp-field">
                                                <span>Preferred contact method</span>
                                                <select
                                                    value={form.data.preferred_contact_method}
                                                    onChange={(e) => form.setData('preferred_contact_method', e.target.value)}
                                                >
                                                    <option value="Phone / Call">Phone / Call</option>
                                                    <option value="WhatsApp">WhatsApp</option>
                                                    <option value="Email">Email</option>
                                                </select>
                                            </label>
                                        </div>
                                    )}
                                </>
                            ) : (
                                <>
                                    <div className="pp-grid-2">
                                        <label className="pp-field">
                                            <span>Testimony category</span>
                                            <select value={form.data.category} onChange={(e) => form.setData('category', e.target.value)}>
                                                {testimonyCategories.map((cat) => <option key={cat} value={cat}>{cat}</option>)}
                                            </select>
                                        </label>
                                        <label className="pp-field">
                                            <span>Date occurred <span className="pp-optional">Optional</span></span>
                                            <input
                                                type="date"
                                                value={form.data.occurred_at}
                                                onChange={(e) => form.setData('occurred_at', e.target.value)}
                                            />
                                        </label>
                                    </div>

                                    <label className="pp-field">
                                        <span>Your testimony *</span>
                                        <textarea
                                            rows={5}
                                            value={form.data.testimony_text}
                                            onChange={(e) => form.setData('testimony_text', e.target.value)}
                                            required
                                        />
                                        <FieldError message={form.errors.testimony_text} />
                                    </label>

                                    <div className="pp-consent-list">
                                        <div className="pp-consent-item">
                                            <span className="pp-consent-index">1</span>
                                            <label className="pp-field">
                                                <span>May Petra share/publish this testimony after review, without contact details? *</span>
                                                <select
                                                    value={form.data.publication_consent}
                                                    onChange={(e) => form.setData('publication_consent', e.target.value as '' | '1' | '0')}
                                                    required
                                                >
                                                    <option value="">— Select Yes or No —</option>
                                                    <option value="1">Yes — Publication consent granted</option>
                                                    <option value="0">No — Internal review only</option>
                                                </select>
                                                <FieldError message={form.errors.publication_consent} />
                                            </label>
                                        </div>
                                        <div className="pp-consent-item">
                                            <span className="pp-consent-index">2</span>
                                            <label className="pp-field">
                                                <span>May Petra contact you regarding this testimony? *</span>
                                                <select
                                                    value={form.data.contact_consent}
                                                    onChange={(e) => form.setData('contact_consent', e.target.value as '' | '1' | '0')}
                                                    required
                                                >
                                                    <option value="">— Select Yes or No —</option>
                                                    <option value="1">Yes — You may contact me</option>
                                                    <option value="0">No — Do not contact me</option>
                                                </select>
                                                <FieldError message={form.errors.contact_consent} />
                                            </label>
                                        </div>
                                    </div>
                                </>
                            )}
                        </section>

                        <section className="pp-section" aria-labelledby="connect-privacy">
                            <div className="pp-section-heading">
                                <span className="pp-section-number">03</span>
                                <div>
                                    <h3 id="connect-privacy">Privacy acknowledgement</h3>
                                    <p>Please review Petra’s privacy notice before submitting.</p>
                                </div>
                            </div>
                            <label className="pp-check-row">
                                <input
                                    type="checkbox"
                                    checked={form.data.privacy_acknowledged}
                                    onChange={(e) => form.setData('privacy_acknowledged', e.target.checked)}
                                    required
                                />
                                <span>I acknowledge the <Link href="/privacy" className="pp-link">Petra Privacy Notice</Link>.</span>
                            </label>
                            <FieldError message={form.errors.privacy_acknowledged} />
                        </section>

                        <div className="pp-submit-row">
                            <button type="submit" className="pp-submit" disabled={form.processing}>
                                {form.processing ? 'Submitting...' : submissionType === 'testimony' ? 'Share testimony' : submissionType === 'pastoral_followup' ? 'Request pastoral follow-up' : 'Submit prayer request'}
                                {!form.processing && <ArrowRight />}
                            </button>
                        </div>
                    </form>
                </section>
            </main>

            <footer className="pp-footer pp-container">
                Petra Church · Prayer, testimony and pastoral care handled with dignity
            </footer>
        </div>
    );
}
