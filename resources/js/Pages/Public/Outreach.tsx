import { type FormEvent } from 'react';
import { Head, Link, useForm, usePage } from '@inertiajs/react';
import {
    ArrowRight,
    CalendarDays,
    CheckCircle2,
    HeartHandshake,
    LockKeyhole,
    MapPin,
    MessageCircle,
    ShieldCheck,
    UserRound,
} from 'lucide-react';
import { FieldError } from '@/Components/UI';
import type { PageProps } from '@/types';
import './Public.css';

interface Props {
    activeSession?: {
        id: string;
        title: string;
        location: string;
        outreach_date?: string | null;
    } | null;
}

export default function PublicOutreach({ activeSession }: Props) {
    const { flash } = usePage<PageProps>().props;

    // Consent defaults are intentionally NOT pre-selected (empty string until explicitly chosen).
    const form = useForm({
        full_name: '',
        phone: '',
        email: '',
        area: activeSession?.location || '',
        landmark: '',
        preferred_contact_method: 'Phone / Call',
        support_needs: '',
        prayer_request_details: '',
        follow_up_consent: '' as '' | '1' | '0',
        pastoral_contact_consent: '' as '' | '1' | '0',
        promotional_consent: '' as '' | '1' | '0',
        privacy_acknowledged: false,
    });

    const handleSubmit = (e: FormEvent) => {
        e.preventDefault();
        form.transform((data) => ({
            ...data,
            follow_up_consent: data.follow_up_consent === '1' ? true : data.follow_up_consent === '0' ? false : null,
            pastoral_contact_consent:
                data.pastoral_contact_consent === '1' ? true : data.pastoral_contact_consent === '0' ? false : null,
            promotional_consent: data.promotional_consent === '1' ? true : data.promotional_consent === '0' ? false : null,
        }));
        form.post('/outreach', {
            onSuccess: () => form.reset(),
        });
    };

    return (
        <div className="petra-public">
            <Head title="Connect with Petra · Outreach" />

            <header className="pp-header pp-container">
                <Link href="/" className="pp-brand" aria-label="Petra home">
                    <img src="/images/petra-logo.png" alt="" />
                    <span className="pp-brand-copy">
                        <strong>Petra</strong>
                        <span>Community Outreach &amp; Support</span>
                    </span>
                </Link>
                <span className="pp-header-note">
                    <ShieldCheck /> Your choices stay in your control
                </span>
            </header>

            <main className="pp-layout pp-container">
                <aside className="pp-intro">
                    <p className="pp-kicker">A place to be known</p>
                    <h1 className="pp-title">Connect with Petra.</h1>
                    <p className="pp-lead">
                        We are glad to meet you. Share only what you are comfortable sharing, and tell us how you would like us to respond.
                    </p>

                    <ul className="pp-points">
                        <li><HeartHandshake /> Support shaped around what you share</li>
                        <li><LockKeyhole /> Prayer details limited to the pastoral and prayer team</li>
                        <li><ShieldCheck /> Separate consent for every kind of communication</li>
                    </ul>

                    {activeSession && (
                        <section className="pp-session" aria-label="Active outreach session">
                            <div className="pp-session-head">
                                <span>Active outreach</span>
                                <CheckCircle2 size={17} aria-hidden="true" />
                            </div>
                            <h2>{activeSession.title}</h2>
                            <div className="pp-session-meta">
                                <span><MapPin /> {activeSession.location}</span>
                                {activeSession.outreach_date && (
                                    <span><CalendarDays /> {activeSession.outreach_date}</span>
                                )}
                            </div>
                        </section>
                    )}
                </aside>

                <section className="pp-form-card" aria-labelledby="outreach-form-title">
                    <div className="pp-form-head">
                        <div className="pp-form-head-row">
                            <div>
                                <h2 id="outreach-form-title">Tell us how we can help</h2>
                                <p>Fields marked with * are required. You choose what happens next.</p>
                            </div>
                            <span className="pp-status-pill"><LockKeyhole /> Secure form</span>
                        </div>
                    </div>

                    {flash?.success && (
                        <div className="pp-alert" role="status">
                            <CheckCircle2 /> <span>{flash.success}</span>
                        </div>
                    )}

                    <form onSubmit={handleSubmit} className="pp-form">
                        <section className="pp-section" aria-labelledby="outreach-about-you">
                            <div className="pp-section-heading">
                                <span className="pp-section-number">01</span>
                                <div>
                                    <h3 id="outreach-about-you">About you</h3>
                                    <p>Enough information for us to identify and reach you, if you consent.</p>
                                </div>
                            </div>

                            <div className="pp-grid-2">
                                <label className="pp-field">
                                    <span>Full name <span className="pp-optional">Optional</span></span>
                                    <input
                                        type="text"
                                        value={form.data.full_name}
                                        onChange={(e) => form.setData('full_name', e.target.value)}
                                        placeholder="e.g. John"
                                        autoComplete="name"
                                    />
                                    <FieldError message={form.errors.full_name} />
                                </label>
                                <label className="pp-field">
                                    <span>Phone number <span className="pp-optional">Optional</span></span>
                                    <input
                                        type="tel"
                                        value={form.data.phone}
                                        onChange={(e) => form.setData('phone', e.target.value)}
                                        placeholder="e.g. 0803 000 0000"
                                        autoComplete="tel"
                                    />
                                    <FieldError message={form.errors.phone} />
                                </label>
                            </div>

                            <div className="pp-grid-2">
                                <label className="pp-field">
                                    <span>Email address <span className="pp-optional">Optional</span></span>
                                    <input
                                        type="email"
                                        value={form.data.email}
                                        onChange={(e) => form.setData('email', e.target.value)}
                                        placeholder="you@example.com"
                                        autoComplete="email"
                                    />
                                    <FieldError message={form.errors.email} />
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

                            <div className="pp-grid-2">
                                <label className="pp-field">
                                    <span>Area / location *</span>
                                    <input
                                        type="text"
                                        value={form.data.area}
                                        onChange={(e) => form.setData('area', e.target.value)}
                                        placeholder="e.g. Ogba, Ikeja, Lekki"
                                        autoComplete="address-level2"
                                        required
                                    />
                                    <FieldError message={form.errors.area} />
                                </label>
                                <label className="pp-field">
                                    <span>Landmark <span className="pp-optional">Optional</span></span>
                                    <input
                                        type="text"
                                        value={form.data.landmark}
                                        onChange={(e) => form.setData('landmark', e.target.value)}
                                        placeholder="Nearest bus stop or landmark"
                                    />
                                    <FieldError message={form.errors.landmark} />
                                </label>
                            </div>
                        </section>

                        <section className="pp-section" aria-labelledby="outreach-support">
                            <div className="pp-section-heading">
                                <span className="pp-icon-box"><MessageCircle /></span>
                                <div>
                                    <h3 id="outreach-support">How can we support you?</h3>
                                    <p>Share a general inquiry, fellowship interest or community support need.</p>
                                </div>
                            </div>

                            <label className="pp-field">
                                <span>Support needs <span className="pp-optional">Optional</span></span>
                                <textarea
                                    rows={3}
                                    value={form.data.support_needs}
                                    onChange={(e) => form.setData('support_needs', e.target.value)}
                                    placeholder="Tell us what would be helpful..."
                                />
                                <FieldError message={form.errors.support_needs} />
                            </label>

                            <div className="pp-private-box">
                                <div className="pp-section-heading">
                                    <span className="pp-icon-box"><LockKeyhole /></span>
                                    <div>
                                        <h3>Confidential prayer request</h3>
                                        <p>Restricted to Petra's pastoral and prayer team.</p>
                                    </div>
                                </div>
                                <label className="pp-field" style={{ marginTop: 15 }}>
                                    <span>Prayer details <span className="pp-optional">Optional</span></span>
                                    <textarea
                                        rows={3}
                                        value={form.data.prayer_request_details}
                                        onChange={(e) => form.setData('prayer_request_details', e.target.value)}
                                        placeholder="Share only what you are comfortable sharing..."
                                    />
                                    <FieldError message={form.errors.prayer_request_details} />
                                </label>
                            </div>
                        </section>

                        <section className="pp-section" aria-labelledby="outreach-consent">
                            <div className="pp-section-heading">
                                <span className="pp-section-number">03</span>
                                <div>
                                    <h3 id="outreach-consent">Communication preferences</h3>
                                    <p>Each choice is separate. Nothing is selected for you.</p>
                                </div>
                            </div>

                            <div className="pp-consent-list">
                                <div className="pp-consent-item">
                                    <span className="pp-consent-index">1</span>
                                    <label className="pp-field">
                                        <span>Would you like someone from Petra to contact you for follow-up? *</span>
                                        <select
                                            value={form.data.follow_up_consent}
                                            onChange={(e) => form.setData('follow_up_consent', e.target.value as '' | '1' | '0')}
                                            required
                                        >
                                            <option value="">— Select Yes or No —</option>
                                            <option value="1">Yes — I would like someone from Petra to contact me</option>
                                            <option value="0">No — Do not contact me for follow-up</option>
                                        </select>
                                        <FieldError message={form.errors.follow_up_consent} />
                                    </label>
                                </div>

                                <div className="pp-consent-item">
                                    <span className="pp-consent-index">2</span>
                                    <label className="pp-field">
                                        <span>Would you like someone from the pastoral/prayer team to contact you? *</span>
                                        <select
                                            value={form.data.pastoral_contact_consent}
                                            onChange={(e) => form.setData('pastoral_contact_consent', e.target.value as '' | '1' | '0')}
                                            required
                                        >
                                            <option value="">— Select Yes or No —</option>
                                            <option value="1">Yes — Pastoral/prayer team may contact me</option>
                                            <option value="0">No — No pastoral/prayer follow-up contact</option>
                                        </select>
                                        <FieldError message={form.errors.pastoral_contact_consent} />
                                    </label>
                                </div>

                                <div className="pp-consent-item">
                                    <span className="pp-consent-index">3</span>
                                    <label className="pp-field">
                                        <span>May Petra occasionally send you information about programmes and events? *</span>
                                        <select
                                            value={form.data.promotional_consent}
                                            onChange={(e) => form.setData('promotional_consent', e.target.value as '' | '1' | '0')}
                                            required
                                        >
                                            <option value="">— Select Yes or No —</option>
                                            <option value="1">Yes — Send me programme &amp; event updates</option>
                                            <option value="0">No — Do not send promotional programme messages</option>
                                        </select>
                                        <FieldError message={form.errors.promotional_consent} />
                                    </label>
                                </div>
                            </div>

                            <label className="pp-check-row">
                                <input
                                    type="checkbox"
                                    checked={form.data.privacy_acknowledged}
                                    onChange={(e) => form.setData('privacy_acknowledged', e.target.checked)}
                                    required
                                />
                                <span>
                                    I have read the <Link href="/privacy" className="pp-link">Petra Privacy Notice</Link> and understand I can withdraw consent at any time.
                                </span>
                            </label>
                            <FieldError message={form.errors.privacy_acknowledged} />
                        </section>

                        <div className="pp-submit-row">
                            <button type="submit" className="pp-submit" disabled={form.processing}>
                                {form.processing ? 'Submitting...' : 'Submit connect form'}
                                {!form.processing && <ArrowRight />}
                            </button>
                        </div>
                    </form>
                </section>
            </main>

            <footer className="pp-footer pp-container">
                <UserRound size={14} aria-hidden="true" /> Petra Church · Care with dignity and consent
            </footer>
        </div>
    );
}
