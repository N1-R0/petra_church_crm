import './Pastoral.css';

import { FormEvent, useEffect, useMemo, useState } from 'react';
import { Head, router } from '@inertiajs/react';
import {
    CalendarClock,
    CalendarPlus,
    CheckCircle2,
    ChevronRight,
    Download,
    HandHeart,
    LockKeyhole,
    Search,
    ShieldCheck,
    SlidersHorizontal,
    UserCheck,
    Users,
    X,
} from 'lucide-react';

import AppLayout from '@/Layouts/AppLayout';
import { Badge, PageHeader } from '@/Components/UI';

interface PrayerRow {
    id: string;
    reference: string;
    requester_name: string;
    requester_type: 'Member' | 'Guest';
    phone?: string | null;
    email?: string | null;
    area?: string | null;
    category: string;
    confidentiality_level: string;
    request_text: string;
    is_redacted: boolean;
    pastoral_notes?: string | null;
    contact_requested: boolean;
    preferred_contact_method?: string | null;
    status: string;
    assigned_to?: number | null;
    assigned_user_name?: string | null;
    follow_up_due_at?: string | null;
    submitted_at?: string | null;
}

interface Props {
    scope: 'inbox' | 'assigned' | 'followups';
    prayers: PrayerRow[];
    pastoralUsers: { id: number; name: string; role: string }[];
    canSeeRestrictedText: boolean;
    canAssign: boolean;
    canUpdate: boolean;
    canExport: boolean;
    statuses: string[];
    categories: string[];
    confidentialityLevels: string[];
    filters: Record<string, string>;
}

type BadgeTone = 'neutral' | 'success' | 'warning' | 'muted' | 'danger' | 'info';

const closedStatuses = new Set(['resolved', 'closed']);

function statusTone(status: string): BadgeTone {
    const normalized = status.toLowerCase();
    if (closedStatuses.has(normalized)) return 'success';
    if (normalized === 'new') return 'info';
    if (normalized.includes('overdue')) return 'danger';
    if (normalized.includes('follow')) return 'warning';
    return 'neutral';
}

function formatDate(value?: string | null) {
    if (!value) return 'Not set';
    const date = new Date(value);
    if (Number.isNaN(date.getTime())) return value;
    return new Intl.DateTimeFormat(undefined, {
        day: 'numeric',
        month: 'short',
        year: 'numeric',
    }).format(date);
}

export default function PrayerInbox({
    scope,
    prayers,
    pastoralUsers,
    canSeeRestrictedText,
    canAssign,
    canUpdate,
    canExport,
    statuses,
    categories,
    confidentialityLevels,
    filters,
}: Props) {
    const [search, setSearch] = useState(filters.search || '');
    const [status, setStatus] = useState(filters.status || '');
    const [category, setCategory] = useState(filters.category || '');
    const [confidentiality, setConfidentiality] = useState(filters.confidentiality || '');
    const [selectedPrayer, setSelectedPrayer] = useState<PrayerRow | null>(null);
    const [assignTo, setAssignTo] = useState('');
    const [pastoralNote, setPastoralNote] = useState('');
    const [followUpDue, setFollowUpDue] = useState(new Date(Date.now() + 86400000).toISOString().slice(0, 10));

    const pageCopy = useMemo(() => {
        if (scope === 'assigned') {
            return {
                title: 'Assigned Prayer Requests',
                eyebrow: 'Pastoral workspace · My care list',
                subtitle: 'Review the requests entrusted to you, record care notes, and keep every follow-up moving.',
            };
        }
        if (scope === 'followups') {
            return {
                title: 'Pastoral Follow-Ups',
                eyebrow: 'Pastoral workspace · Care schedule',
                subtitle: 'Prioritize due conversations and complete each care commitment with discretion.',
            };
        }
        return {
            title: 'Prayer Inbox',
            eyebrow: 'Pastoral workspace · Prayer and care',
            subtitle: 'Triage prayer requests, coordinate pastoral care, and protect sensitive details in one trusted workspace.',
        };
    }, [scope]);

    const metrics = useMemo(() => {
        const now = new Date();
        now.setHours(23, 59, 59, 999);

        return {
            total: prayers.length,
            newItems: prayers.filter((prayer) => prayer.status.toLowerCase() === 'new').length,
            due: prayers.filter((prayer) => {
                if (!prayer.follow_up_due_at || closedStatuses.has(prayer.status.toLowerCase())) return false;
                const due = new Date(prayer.follow_up_due_at);
                return !Number.isNaN(due.getTime()) && due <= now;
            }).length,
            assigned: prayers.filter((prayer) => Boolean(prayer.assigned_to || prayer.assigned_user_name)).length,
        };
    }, [prayers]);

    useEffect(() => {
        if (!selectedPrayer) return;
        const closeOnEscape = (event: KeyboardEvent) => {
            if (event.key === 'Escape') setSelectedPrayer(null);
        };
        document.addEventListener('keydown', closeOnEscape);
        return () => document.removeEventListener('keydown', closeOnEscape);
    }, [selectedPrayer]);

    const applyFilters = (event?: FormEvent) => {
        event?.preventDefault();
        const base = scope === 'assigned' ? '/pastoral/assigned' : scope === 'followups' ? '/pastoral/follow-ups' : '/pastoral/prayers';
        router.get(base, { search, status, category, confidentiality }, { preserveState: true, replace: true });
    };

    const resetFilters = () => {
        setSearch('');
        setStatus('');
        setCategory('');
        setConfidentiality('');
        const base = scope === 'assigned' ? '/pastoral/assigned' : scope === 'followups' ? '/pastoral/follow-ups' : '/pastoral/prayers';
        router.get(base, {}, { preserveState: true, replace: true });
    };

    const runAction = (id: string, payload: Record<string, string | number | boolean | null | undefined>) => {
        router.post(`/pastoral/prayers/${id}`, payload, {
            preserveScroll: true,
            onSuccess: () => setSelectedPrayer(null),
        });
    };

    const openManager = (prayer: PrayerRow) => {
        setSelectedPrayer(prayer);
        setAssignTo(prayer.assigned_to ? String(prayer.assigned_to) : pastoralUsers[0]?.id ? String(pastoralUsers[0].id) : '');
        setPastoralNote(prayer.pastoral_notes || '');
        setFollowUpDue(prayer.follow_up_due_at?.slice(0, 10) || new Date(Date.now() + 86400000).toISOString().slice(0, 10));
    };

    const exportParams = new URLSearchParams({
        ...(status ? { status } : {}),
        ...(category ? { category } : {}),
        ...(confidentiality ? { confidentiality } : {}),
        mode: 'prayer_session',
    }).toString();

    const hasActiveFilters = Boolean(search || status || category || confidentiality);

    return (
        <AppLayout title={pageCopy.title}>
            <Head title={`Pastoral Care · ${pageCopy.title}`} />

            <div className="pastoral-page">
                <PageHeader
                    eyebrow={pageCopy.eyebrow}
                    title={pageCopy.title}
                    subtitle={pageCopy.subtitle}
                    actions={
                        canExport && (
                            <div className="pastoral-export-actions">
                                <a href={`/pastoral/prayers/export?format=csv&${exportParams}`} className="btn btn-secondary">
                                    <Download aria-hidden="true" /> CSV
                                </a>
                                <a href={`/pastoral/prayers/export?format=pdf&${exportParams}`} className="btn btn-primary">
                                    <Download aria-hidden="true" /> PDF report
                                </a>
                            </div>
                        )
                    }
                />

                <section className={`pastoral-access-banner ${canSeeRestrictedText ? 'is-authorized' : 'is-redacted'}`}>
                    <span className="pastoral-access-icon" aria-hidden="true">
                        {canSeeRestrictedText ? <ShieldCheck /> : <LockKeyhole />}
                    </span>
                    <div>
                        <strong>{canSeeRestrictedText ? 'Authorized pastoral view' : 'Protected operational view'}</strong>
                        <p>
                            {canSeeRestrictedText
                                ? 'Sensitive prayer text and pastoral notes remain restricted and are excluded from generic audit logs and email notifications.'
                                : 'Restricted prayer details are redacted. Use only the operational information required to coordinate care.'}
                        </p>
                    </div>
                </section>

                <section className="pastoral-stat-grid" aria-label="Prayer request summary">
                    <article className="pastoral-stat-card">
                        <span className="pastoral-stat-icon"><HandHeart aria-hidden="true" /></span>
                        <div><small>In this view</small><strong>{metrics.total}</strong><p>Prayer requests</p></div>
                    </article>
                    <article className="pastoral-stat-card">
                        <span className="pastoral-stat-icon"><Users aria-hidden="true" /></span>
                        <div><small>Awaiting triage</small><strong>{metrics.newItems}</strong><p>New requests</p></div>
                    </article>
                    <article className="pastoral-stat-card">
                        <span className="pastoral-stat-icon"><CalendarClock aria-hidden="true" /></span>
                        <div><small>Needs attention</small><strong>{metrics.due}</strong><p>Follow-ups due</p></div>
                    </article>
                    <article className="pastoral-stat-card">
                        <span className="pastoral-stat-icon"><UserCheck aria-hidden="true" /></span>
                        <div><small>Care ownership</small><strong>{metrics.assigned}</strong><p>Assigned requests</p></div>
                    </article>
                </section>

                <section className="pastoral-filter-panel" aria-labelledby="prayer-filters-heading">
                    <div className="pastoral-section-heading compact">
                        <div>
                            <span className="pastoral-heading-icon"><SlidersHorizontal aria-hidden="true" /></span>
                            <div>
                                <p className="eyebrow">Find and focus</p>
                                <h3 id="prayer-filters-heading">Filter prayer requests</h3>
                            </div>
                        </div>
                        {hasActiveFilters && <Badge tone="info">Filters active</Badge>}
                    </div>

                    <form onSubmit={applyFilters} className="pastoral-filter-form">
                        <label className="pastoral-search-field">
                            <span className="sr-only">Search prayer requests</span>
                            <Search aria-hidden="true" />
                            <input
                                type="search"
                                placeholder="Search name, area or category"
                                value={search}
                                onChange={(event) => setSearch(event.target.value)}
                            />
                        </label>
                        <label>
                            <span>Status</span>
                            <select value={status} onChange={(event) => setStatus(event.target.value)}>
                                <option value="">All statuses</option>
                                {statuses.map((item) => <option key={item} value={item}>{item}</option>)}
                            </select>
                        </label>
                        <label>
                            <span>Category</span>
                            <select value={category} onChange={(event) => setCategory(event.target.value)}>
                                <option value="">All categories</option>
                                {categories.map((item) => <option key={item} value={item}>{item}</option>)}
                            </select>
                        </label>
                        <label>
                            <span>Confidentiality</span>
                            <select value={confidentiality} onChange={(event) => setConfidentiality(event.target.value)}>
                                <option value="">All levels</option>
                                {confidentialityLevels.map((item) => <option key={item} value={item}>{item}</option>)}
                            </select>
                        </label>
                        <div className="pastoral-filter-actions">
                            {hasActiveFilters && (
                                <button type="button" className="btn btn-ghost" onClick={resetFilters}>Clear</button>
                            )}
                            <button type="submit" className="btn btn-primary">Apply filters</button>
                        </div>
                    </form>
                </section>

                <section className="pastoral-list-section" aria-labelledby="prayer-list-heading">
                    <div className="pastoral-section-heading">
                        <div>
                            <span className="pastoral-heading-icon"><HandHeart aria-hidden="true" /></span>
                            <div>
                                <p className="eyebrow">Care queue</p>
                                <h3 id="prayer-list-heading">{pageCopy.title}</h3>
                                <p>{prayers.length} {prayers.length === 1 ? 'request' : 'requests'} in the current view</p>
                            </div>
                        </div>
                    </div>

                    {prayers.length === 0 ? (
                        <div className="pastoral-empty-state">
                            <span><HandHeart aria-hidden="true" /></span>
                            <h3>No prayer requests found</h3>
                            <p>{hasActiveFilters ? 'Try clearing or adjusting the current filters.' : 'New prayer requests will appear here when they are submitted.'}</p>
                            {hasActiveFilters && <button type="button" className="btn btn-secondary" onClick={resetFilters}>Clear filters</button>}
                        </div>
                    ) : (
                        <div className="pastoral-card-list">
                            {prayers.map((prayer) => (
                                <article key={prayer.id} className={`pastoral-request-card ${prayer.is_redacted ? 'is-redacted' : ''}`}>
                                    <header className="pastoral-request-header">
                                        <div className="pastoral-request-identity">
                                            <span className="pastoral-avatar" aria-hidden="true">{prayer.requester_name.trim().charAt(0).toUpperCase() || 'P'}</span>
                                            <div>
                                                <div className="pastoral-reference-row">
                                                    <span className="pastoral-reference">{prayer.reference}</span>
                                                    <Badge tone={statusTone(prayer.status)}>{prayer.status}</Badge>
                                                </div>
                                                <h3>{prayer.requester_name}</h3>
                                                <p>{prayer.requester_type}{prayer.area ? ` · ${prayer.area}` : ''}</p>
                                            </div>
                                        </div>
                                        <div className="pastoral-request-tags">
                                            <Badge tone="info">{prayer.category}</Badge>
                                            <Badge tone="warning"><LockKeyhole aria-hidden="true" /> {prayer.confidentiality_level}</Badge>
                                        </div>
                                    </header>

                                    <div className="pastoral-request-body">
                                        <p className={prayer.is_redacted ? 'pastoral-redacted-copy' : ''}>{prayer.request_text}</p>
                                        {prayer.pastoral_notes && (
                                            <aside className="pastoral-note">
                                                <LockKeyhole aria-hidden="true" />
                                                <div><strong>Restricted pastoral note</strong><p>{prayer.pastoral_notes}</p></div>
                                            </aside>
                                        )}
                                    </div>

                                    <dl className="pastoral-metadata-grid">
                                        <div><dt>Submitted</dt><dd>{formatDate(prayer.submitted_at)}</dd></div>
                                        <div><dt>Assigned care</dt><dd>{prayer.assigned_user_name || 'Unassigned'}</dd></div>
                                        <div><dt>Contact</dt><dd>{prayer.contact_requested ? `Requested · ${prayer.preferred_contact_method || 'Phone'}` : 'Not requested'}</dd></div>
                                        <div><dt>Follow-up</dt><dd>{formatDate(prayer.follow_up_due_at)}</dd></div>
                                    </dl>

                                    {(canAssign || canUpdate) && (
                                        <footer className="pastoral-request-footer">
                                            <div className="pastoral-quick-actions">
                                                {canUpdate && prayer.status === 'New' && (
                                                    <button type="button" className="btn btn-secondary btn-xs" onClick={() => runAction(prayer.id, { action: 'acknowledge' })}>
                                                        <CheckCircle2 aria-hidden="true" /> Acknowledge
                                                    </button>
                                                )}
                                                <button type="button" className="btn btn-secondary btn-xs" onClick={() => openManager(prayer)}>
                                                    Manage care <ChevronRight aria-hidden="true" />
                                                </button>
                                            </div>
                                            {canUpdate && !closedStatuses.has(prayer.status.toLowerCase()) && (
                                                <button type="button" className="btn btn-primary btn-xs" onClick={() => runAction(prayer.id, { action: 'resolve' })}>
                                                    <CheckCircle2 aria-hidden="true" /> Mark resolved
                                                </button>
                                            )}
                                        </footer>
                                    )}
                                </article>
                            ))}
                        </div>
                    )}
                </section>
            </div>

            {selectedPrayer && (
                <div className="modal-backdrop pastoral-modal-backdrop" role="presentation" onMouseDown={(event) => {
                    if (event.target === event.currentTarget) setSelectedPrayer(null);
                }}>
                    <section className="modal-card pastoral-modal" role="dialog" aria-modal="true" aria-labelledby="manage-prayer-title">
                        <header className="pastoral-modal-header">
                            <div>
                                <p className="eyebrow">Care coordination</p>
                                <h2 id="manage-prayer-title">Manage {selectedPrayer.reference}</h2>
                                <p>Assign ownership, schedule the next contact, and record a restricted care note.</p>
                            </div>
                            <button type="button" className="pastoral-icon-button" onClick={() => setSelectedPrayer(null)} aria-label="Close care manager">
                                <X aria-hidden="true" />
                            </button>
                        </header>

                        <div className="pastoral-modal-summary">
                            <span className="pastoral-avatar" aria-hidden="true">{selectedPrayer.requester_name.trim().charAt(0).toUpperCase() || 'P'}</span>
                            <div><strong>{selectedPrayer.requester_name}</strong><p>{selectedPrayer.category} · {selectedPrayer.status}</p></div>
                            <Badge tone="warning"><LockKeyhole aria-hidden="true" /> {selectedPrayer.confidentiality_level}</Badge>
                        </div>

                        <div className="form-stack pastoral-modal-form">
                            {canAssign && (
                                <label>
                                    <span>Assign to pastor or secretariat</span>
                                    <select value={assignTo} onChange={(event) => setAssignTo(event.target.value)}>
                                        <option value="">Unassigned</option>
                                        {pastoralUsers.map((user) => (
                                            <option key={user.id} value={user.id}>{user.name} ({user.role})</option>
                                        ))}
                                    </select>
                                </label>
                            )}
                            <label>
                                <span>Follow-up due date</span>
                                <input type="date" value={followUpDue} onChange={(event) => setFollowUpDue(event.target.value)} />
                            </label>
                            {canSeeRestrictedText && (
                                <label>
                                    <span>Restricted pastoral note</span>
                                    <small>Visible only to authorized pastoral users.</small>
                                    <textarea rows={4} value={pastoralNote} onChange={(event) => setPastoralNote(event.target.value)} placeholder="Add care context or a concise follow-up note…" />
                                </label>
                            )}
                        </div>

                        <footer className="pastoral-modal-actions">
                            <button type="button" className="btn btn-ghost" onClick={() => setSelectedPrayer(null)}>Cancel</button>
                            {canAssign && (
                                <button type="button" className="btn btn-secondary" onClick={() => runAction(selectedPrayer.id, {
                                    action: 'assign',
                                    assigned_to: assignTo || null,
                                    ...(canSeeRestrictedText ? { pastoral_notes: pastoralNote } : {}),
                                })}>
                                    <UserCheck aria-hidden="true" /> Save assignment
                                </button>
                            )}
                            <button type="button" className="btn btn-secondary" onClick={() => runAction(selectedPrayer.id, {
                                action: 'schedule_followup',
                                follow_up_due_at: followUpDue,
                                ...(canAssign && assignTo ? { assigned_to: assignTo } : {}),
                                ...(canSeeRestrictedText ? { pastoral_notes: pastoralNote } : {}),
                            })}>
                                <CalendarPlus aria-hidden="true" /> Schedule follow-up
                            </button>
                            <button type="button" className="btn btn-primary" onClick={() => runAction(selectedPrayer.id, {
                                action: 'complete_followup',
                                ...(canSeeRestrictedText ? { pastoral_notes: pastoralNote } : {}),
                            })}>
                                <CheckCircle2 aria-hidden="true" /> Mark followed up
                            </button>
                        </footer>
                    </section>
                </div>
            )}
        </AppLayout>
    );
}
