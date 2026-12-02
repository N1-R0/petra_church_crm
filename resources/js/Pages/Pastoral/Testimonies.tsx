import './Pastoral.css';

import { FormEvent, useEffect, useMemo, useState } from 'react';
import { Head, router } from '@inertiajs/react';
import {
    BookOpenText,
    CheckCircle2,
    Download,
    Eye,
    FileCheck2,
    LockKeyhole,
    Search,
    ShieldCheck,
    Sparkles,
    Users,
    X,
} from 'lucide-react';

import AppLayout from '@/Layouts/AppLayout';
import { Badge, PageHeader } from '@/Components/UI';

interface TestimonyRow {
    id: string;
    reference: string;
    requester_name: string;
    requester_type: 'Member' | 'Guest';
    category: string;
    testimony_text: string;
    redacted_text?: string | null;
    publication_consent: boolean;
    contact_consent: boolean;
    status: string;
    review_notes?: string | null;
    reviewer_name?: string | null;
    created_at?: string | null;
}

interface Props {
    testimonies: TestimonyRow[];
    canReview: boolean;
    canExport: boolean;
    statuses: string[];
}

type BadgeTone = 'neutral' | 'success' | 'warning' | 'muted' | 'danger' | 'info';

function statusTone(status: string): BadgeTone {
    const normalized = status.toLowerCase();
    if (normalized === 'approved' || normalized === 'published') return 'success';
    if (normalized === 'declined' || normalized === 'rejected') return 'danger';
    if (normalized.includes('review')) return 'warning';
    if (normalized === 'new' || normalized === 'submitted') return 'info';
    return 'neutral';
}

function formatDate(value?: string | null) {
    if (!value) return 'Date unavailable';
    const date = new Date(value);
    if (Number.isNaN(date.getTime())) return value;
    return new Intl.DateTimeFormat(undefined, {
        day: 'numeric',
        month: 'short',
        year: 'numeric',
    }).format(date);
}

export default function Testimonies({ testimonies, canReview, canExport, statuses }: Props) {
    const [reviewTarget, setReviewTarget] = useState<TestimonyRow | null>(null);
    const [status, setStatus] = useState('Under Review');
    const [redactedText, setRedactedText] = useState('');
    const [reviewNotes, setReviewNotes] = useState('');
    const [search, setSearch] = useState('');
    const [statusFilter, setStatusFilter] = useState('');

    const metrics = useMemo(() => ({
        total: testimonies.length,
        pending: testimonies.filter((item) => !['approved', 'published', 'declined', 'rejected'].includes(item.status.toLowerCase())).length,
        consented: testimonies.filter((item) => item.publication_consent).length,
        approved: testimonies.filter((item) => ['approved', 'published'].includes(item.status.toLowerCase())).length,
    }), [testimonies]);

    const visibleTestimonies = useMemo(() => {
        const query = search.trim().toLowerCase();
        return testimonies.filter((item) => {
            const matchesStatus = !statusFilter || item.status === statusFilter;
            const matchesQuery = !query || [item.reference, item.requester_name, item.category, item.testimony_text, item.redacted_text || '']
                .some((value) => value.toLowerCase().includes(query));
            return matchesStatus && matchesQuery;
        });
    }, [search, statusFilter, testimonies]);

    useEffect(() => {
        if (!reviewTarget) return;
        const closeOnEscape = (event: KeyboardEvent) => {
            if (event.key === 'Escape') setReviewTarget(null);
        };
        document.addEventListener('keydown', closeOnEscape);
        return () => document.removeEventListener('keydown', closeOnEscape);
    }, [reviewTarget]);

    const openReview = (testimony: TestimonyRow) => {
        setReviewTarget(testimony);
        setStatus(testimony.status);
        setRedactedText(testimony.redacted_text || testimony.testimony_text);
        setReviewNotes(testimony.review_notes || '');
    };

    const submitReview = (event: FormEvent) => {
        event.preventDefault();
        if (!reviewTarget) return;
        router.post(
            `/pastoral/testimonies/${reviewTarget.id}/review`,
            { status, redacted_text: redactedText, review_notes: reviewNotes },
            { preserveScroll: true, onSuccess: () => setReviewTarget(null) },
        );
    };

    const hasFilters = Boolean(search || statusFilter);

    return (
        <AppLayout title="Testimonies">
            <Head title="Pastoral Care · Testimonies" />

            <div className="pastoral-page">
                <PageHeader
                    eyebrow="Pastoral workspace · Testimony review"
                    title="Testimonies"
                    subtitle="Review stories with care, protect personal details, and publish only when explicit consent is recorded."
                    actions={
                        canExport && (
                            <div className="pastoral-export-actions">
                                <a href="/pastoral/testimonies/export?format=csv" className="btn btn-secondary">
                                    <Download aria-hidden="true" /> CSV
                                </a>
                                <a href="/pastoral/testimonies/export?format=pdf" className="btn btn-primary">
                                    <Download aria-hidden="true" /> PDF report
                                </a>
                            </div>
                        )
                    }
                />

                <section className="pastoral-access-banner is-authorized">
                    <span className="pastoral-access-icon" aria-hidden="true"><ShieldCheck /></span>
                    <div>
                        <strong>Consent-led review</strong>
                        <p>Publication status is available only when the person has granted publication consent. Redact identifying details before any approved story is shared.</p>
                    </div>
                </section>

                <section className="pastoral-stat-grid" aria-label="Testimony review summary">
                    <article className="pastoral-stat-card">
                        <span className="pastoral-stat-icon"><BookOpenText aria-hidden="true" /></span>
                        <div><small>All submissions</small><strong>{metrics.total}</strong><p>Testimonies</p></div>
                    </article>
                    <article className="pastoral-stat-card">
                        <span className="pastoral-stat-icon"><Eye aria-hidden="true" /></span>
                        <div><small>Review queue</small><strong>{metrics.pending}</strong><p>Awaiting decision</p></div>
                    </article>
                    <article className="pastoral-stat-card">
                        <span className="pastoral-stat-icon"><FileCheck2 aria-hidden="true" /></span>
                        <div><small>Permission recorded</small><strong>{metrics.consented}</strong><p>Publication consent</p></div>
                    </article>
                    <article className="pastoral-stat-card">
                        <span className="pastoral-stat-icon"><Sparkles aria-hidden="true" /></span>
                        <div><small>Ready or shared</small><strong>{metrics.approved}</strong><p>Approved stories</p></div>
                    </article>
                </section>

                <section className="pastoral-filter-panel" aria-labelledby="testimony-filters-heading">
                    <div className="pastoral-section-heading compact">
                        <div>
                            <span className="pastoral-heading-icon"><Search aria-hidden="true" /></span>
                            <div>
                                <p className="eyebrow">Review queue</p>
                                <h3 id="testimony-filters-heading">Find a testimony</h3>
                            </div>
                        </div>
                        {hasFilters && <Badge tone="info">Filters active</Badge>}
                    </div>
                    <div className="pastoral-testimony-filter-row">
                        <label className="pastoral-search-field">
                            <span className="sr-only">Search testimonies</span>
                            <Search aria-hidden="true" />
                            <input
                                type="search"
                                value={search}
                                onChange={(event) => setSearch(event.target.value)}
                                placeholder="Search reference, person, category or story"
                            />
                        </label>
                        <label>
                            <span>Status</span>
                            <select value={statusFilter} onChange={(event) => setStatusFilter(event.target.value)}>
                                <option value="">All statuses</option>
                                {statuses.map((item) => <option key={item} value={item}>{item}</option>)}
                            </select>
                        </label>
                        {hasFilters && (
                            <button type="button" className="btn btn-ghost" onClick={() => { setSearch(''); setStatusFilter(''); }}>
                                Clear
                            </button>
                        )}
                    </div>
                </section>

                <section className="pastoral-list-section" aria-labelledby="testimony-list-heading">
                    <div className="pastoral-section-heading">
                        <div>
                            <span className="pastoral-heading-icon"><BookOpenText aria-hidden="true" /></span>
                            <div>
                                <p className="eyebrow">Stories of impact</p>
                                <h3 id="testimony-list-heading">Internal review library</h3>
                                <p>{visibleTestimonies.length} of {testimonies.length} {testimonies.length === 1 ? 'submission' : 'submissions'} shown</p>
                            </div>
                        </div>
                    </div>

                    {visibleTestimonies.length === 0 ? (
                        <div className="pastoral-empty-state">
                            <span><BookOpenText aria-hidden="true" /></span>
                            <h3>{testimonies.length ? 'No matching testimonies' : 'No testimonies submitted yet'}</h3>
                            <p>{testimonies.length ? 'Adjust the search or status filter to see more submissions.' : 'New testimony submissions will appear here for authorized review.'}</p>
                            {hasFilters && (
                                <button type="button" className="btn btn-secondary" onClick={() => { setSearch(''); setStatusFilter(''); }}>
                                    Clear filters
                                </button>
                            )}
                        </div>
                    ) : (
                        <div className="pastoral-card-list">
                            {visibleTestimonies.map((testimony) => (
                                <article key={testimony.id} className="pastoral-request-card pastoral-testimony-card">
                                    <header className="pastoral-request-header">
                                        <div className="pastoral-request-identity">
                                            <span className="pastoral-avatar" aria-hidden="true">{testimony.requester_name.trim().charAt(0).toUpperCase() || 'T'}</span>
                                            <div>
                                                <div className="pastoral-reference-row">
                                                    <span className="pastoral-reference">{testimony.reference}</span>
                                                    <Badge tone={statusTone(testimony.status)}>{testimony.status}</Badge>
                                                </div>
                                                <h3>{testimony.requester_name}</h3>
                                                <p>{testimony.requester_type} · {testimony.category}</p>
                                            </div>
                                        </div>
                                        <div className="pastoral-request-tags">
                                            <Badge tone={testimony.publication_consent ? 'success' : 'muted'}>
                                                {testimony.publication_consent ? <><CheckCircle2 aria-hidden="true" /> Publication consent</> : <><LockKeyhole aria-hidden="true" /> Internal only</>}
                                            </Badge>
                                            {testimony.contact_consent && <Badge tone="info"><Users aria-hidden="true" /> Contact permitted</Badge>}
                                        </div>
                                    </header>

                                    <div className="pastoral-request-body pastoral-testimony-copy">
                                        <span className="pastoral-quote-mark" aria-hidden="true">“</span>
                                        <p>{testimony.redacted_text || testimony.testimony_text}</p>
                                    </div>

                                    <dl className="pastoral-metadata-grid pastoral-testimony-meta">
                                        <div><dt>Submitted</dt><dd>{formatDate(testimony.created_at)}</dd></div>
                                        <div><dt>Reviewed by</dt><dd>{testimony.reviewer_name || 'Awaiting review'}</dd></div>
                                        <div><dt>Version shown</dt><dd>{testimony.redacted_text ? 'Redacted review copy' : 'Original submission'}</dd></div>
                                    </dl>

                                    {testimony.review_notes && (
                                        <aside className="pastoral-note">
                                            <LockKeyhole aria-hidden="true" />
                                            <div><strong>Internal review note</strong><p>{testimony.review_notes}</p></div>
                                        </aside>
                                    )}

                                    {canReview && (
                                        <footer className="pastoral-request-footer align-end">
                                            <button type="button" className="btn btn-secondary btn-xs" onClick={() => openReview(testimony)}>
                                                <Eye aria-hidden="true" /> Review and redact
                                            </button>
                                        </footer>
                                    )}
                                </article>
                            ))}
                        </div>
                    )}
                </section>
            </div>

            {reviewTarget && (
                <div className="modal-backdrop pastoral-modal-backdrop" role="presentation" onMouseDown={(event) => {
                    if (event.target === event.currentTarget) setReviewTarget(null);
                }}>
                    <section className="modal-card pastoral-modal pastoral-review-modal" role="dialog" aria-modal="true" aria-labelledby="review-testimony-title">
                        <header className="pastoral-modal-header">
                            <div>
                                <p className="eyebrow">Authorized testimony review</p>
                                <h2 id="review-testimony-title">Review {reviewTarget.reference}</h2>
                                <p>Create a share-safe version and record the internal review decision.</p>
                            </div>
                            <button type="button" className="pastoral-icon-button" onClick={() => setReviewTarget(null)} aria-label="Close testimony review">
                                <X aria-hidden="true" />
                            </button>
                        </header>

                        <div className="pastoral-modal-summary">
                            <span className="pastoral-avatar" aria-hidden="true">{reviewTarget.requester_name.trim().charAt(0).toUpperCase() || 'T'}</span>
                            <div><strong>{reviewTarget.requester_name}</strong><p>{reviewTarget.category} · {reviewTarget.requester_type}</p></div>
                            <Badge tone={reviewTarget.publication_consent ? 'success' : 'muted'}>
                                {reviewTarget.publication_consent ? 'Publication consent' : 'Internal only'}
                            </Badge>
                        </div>

                        <form onSubmit={submitReview} className="form-stack pastoral-modal-form">
                            <label>
                                <span>Review status</span>
                                <select value={status} onChange={(event) => setStatus(event.target.value)}>
                                    {statuses.map((item) => (
                                        <option key={item} value={item} disabled={item === 'Published' && !reviewTarget.publication_consent}>
                                            {item}{item === 'Published' && !reviewTarget.publication_consent ? ' (requires publication consent)' : ''}
                                        </option>
                                    ))}
                                </select>
                            </label>
                            <label>
                                <span>Redacted text</span>
                                <small>Remove names, locations, health details, or other personal information before sharing.</small>
                                <textarea rows={7} value={redactedText} onChange={(event) => setRedactedText(event.target.value)} />
                            </label>
                            <label>
                                <span>Internal review notes</span>
                                <small>Visible to authorized reviewers only.</small>
                                <textarea rows={3} value={reviewNotes} onChange={(event) => setReviewNotes(event.target.value)} placeholder="Record the review rationale or next step…" />
                            </label>

                            <footer className="pastoral-modal-actions">
                                <button type="button" className="btn btn-ghost" onClick={() => setReviewTarget(null)}>Cancel</button>
                                <button type="submit" className="btn btn-primary">
                                    <CheckCircle2 aria-hidden="true" /> Save review
                                </button>
                            </footer>
                        </form>
                    </section>
                </div>
            )}
        </AppLayout>
    );
}
