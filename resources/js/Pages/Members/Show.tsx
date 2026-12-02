import { Head, Link, router, useForm } from '@inertiajs/react';
import {
    ArrowLeft,
    CalendarCheck,
    Camera,
    Edit,
    Mail,
    MapPin,
    MessageSquare,
    Phone,
    Plus,
    ShieldCheck,
    Trash2,
    Users,
    Wallet,
} from 'lucide-react';
import { useRef, useState, type ChangeEvent, type FormEvent } from 'react';
import AppLayout from '@/Layouts/AppLayout';
import { Badge, Button, Card, Empty, Field, Input, Select, Textarea, date, formatNaira } from '@/Components/UI';
import type { Member } from '@/types';

import '../PetraWorkspace.css';

type Props = {
    member: Member;
    showDonations?: boolean;
    pastoralSupport?: {
        prayerRequests: {
            id: string;
            reference: string;
            category: string;
            status: string;
            confidentiality_level: string;
            request_text: string;
            assigned_to_name?: string | null;
            submitted_at?: string | null;
        }[];
        testimonies: {
            id: string;
            reference: string;
            category: string;
            status: string;
            testimony_text: string;
            occurred_at?: string | null;
        }[];
        lastPastoralContact?: string | null;
        nextFollowUp?: string | null;
    } | null;
    can: {
        edit: boolean;
        delete: boolean;
        viewPastoralNotes: boolean;
        viewPastoralSupport?: boolean;
        recordContribution?: boolean;
    };
};

export default function Show({ member, showDonations = false, pastoralSupport = null, can }: Props) {
    const [tab, setTab] = useState('overview');
    const [add, setAdd] = useState<string | null>(null);
    const photoInputRef = useRef<HTMLInputElement | null>(null);
    const photoSrc = member.photo_url ?? member.passport_photo ?? null;

    const onQuickPhotoChange = (e: ChangeEvent<HTMLInputElement>) => {
        const file = e.target.files?.[0];
        if (!file) return;
        router.post(`/members/${member.id}/photo`, { photo: file }, { forceFormData: true, preserveScroll: true });
        e.target.value = '';
    };

    const tabs = [
        'overview',
        'attendance',
        ...(showDonations ? ['giving'] : []),
        'communications',
        ...(can.viewPastoralNotes ? ['pastoral'] : []),
        ...(can.viewPastoralSupport ? ['pastoral-support'] : []),
    ];

    return (
        <AppLayout title="Member profile">
      <div className="petra-workspace member-profile-workspace">
            <Head title={member.full_name} />
            <Link href="/members" className="back">
                <ArrowLeft /> Back to members
            </Link>
            <Card className="profile-hero">
                <div className="gold-line" />
                <div className="profile-body">
                    <div className="avatar-wrapper">
                        <span className="avatar avatar-xl">
                            {photoSrc ? <img src={photoSrc} alt={member.full_name} /> : member.initials}
                        </span>
                        {can.edit && (
                            <>
                                <input
                                    ref={photoInputRef}
                                    type="file"
                                    accept="image/jpeg,image/png,image/webp,image/jpg"
                                    onChange={onQuickPhotoChange}
                                    hidden
                                />
                                <button
                                    type="button"
                                    className="avatar-upload-btn"
                                    title="Update passport photo"
                                    aria-label="Update passport photo"
                                    onClick={() => photoInputRef.current?.click()}
                                >
                                    <Camera />
                                </button>
                            </>
                        )}
                    </div>
                    <div className="profile-copy">
                        <div>
                            <h2>{member.full_name}</h2>
                            <Badge tone={member.status === 'active' ? 'success' : member.status === 'new' ? 'warning' : 'muted'}>
                                {member.status}
                            </Badge>
                        </div>
                        <p>
                            Member since {date(member.join_date)} ·{' '}
                            {member.ministry_groups?.map((g) => g.name).join(', ') || 'No ministry assigned'}
                        </p>
                        <div className="contact-row">
                            <span>
                                <Mail />
                                {member.email || 'No email'}
                            </span>
                            <span>
                                <Phone />
                                {member.phone || 'No phone'}
                            </span>
                            <span>
                                <MapPin />
                                {member.address || 'No address'}
                            </span>
                        </div>
                    </div>
                    <div className="profile-actions">
                        {can.edit && (
                            <Link className="btn btn-secondary" href={`/members/${member.id}/edit`}>
                                <Edit /> Edit
                            </Link>
                        )}
                        {can.delete && (
                            <Button
                                variant="danger"
                                onClick={() => confirm('Archive this member?') && router.delete(`/members/${member.id}`)}
                            >
                                <Trash2 /> Archive
                            </Button>
                        )}
                    </div>
                </div>
            </Card>

            <div className="tabs" role="tablist">
                {tabs.map((t) => (
                    <button key={t} className={tab === t ? 'active' : ''} onClick={() => setTab(t)}>
                        {t}
                    </button>
                ))}
            </div>

            {tab === 'overview' && <Overview member={member} showDonations={showDonations} />}
            {tab === 'attendance' && (
                <History
                    title="Attendance history"
                    icon={<CalendarCheck />}
                    rows={member.attendance_records ?? []}
                    empty="No attendance has been recorded."
                    render={(a) => (
                        <>
                            <strong>{a.event_type.replaceAll('_', ' ')}</strong>
                            <span>
                                {date(a.attendance_date)} · {a.status} · {a.check_in_method?.replaceAll('_', ' ')}
                            </span>
                        </>
                    )}
                />
            )}
            {showDonations && tab === 'giving' && (
                <History
                    title="Giving history (NGN)"
                    icon={<Wallet />}
                    rows={member.donations ?? []}
                    empty="No contributions have been recorded."
                    action={
                        can.recordContribution ? (
                            <Button onClick={() => setAdd('donation')}>
                                <Plus /> Record contribution
                            </Button>
                        ) : null
                    }
                    render={(d) => (
                        <>
                            <strong>
                                {formatNaira(Number(d.amount))} · {d.contribution_type || d.fund}
                            </strong>
                            <span>
                                {date(d.donation_date)} · {d.payment_method || 'Method not recorded'} · {d.status}
                            </span>
                        </>
                    )}
                />
            )}
            {tab === 'communications' && (
                <History
                    title="Communication history"
                    icon={<MessageSquare />}
                    rows={member.communications ?? []}
                    empty="No communications have been recorded."
                    action={
                        can.edit ? (
                            <Button onClick={() => setAdd('communication')}>
                                <Plus /> Add communication
                            </Button>
                        ) : null
                    }
                    render={(c) => (
                        <>
                            <strong>{c.subject || c.type}</strong>
                            <span>
                                {date(c.sent_at)} · {c.direction} · {c.status}
                            </span>
                            <p>{c.summary || c.message}</p>
                        </>
                    )}
                />
            )}
            {tab === 'pastoral' && can.viewPastoralNotes && (
                <History
                    title="Pastoral notes"
                    icon={<ShieldCheck />}
                    rows={member.pastoral_notes ?? []}
                    empty="No pastoral notes have been recorded."
                    action={
                        <Button onClick={() => setAdd('pastoral')}>
                            <Plus /> Add confidential note
                        </Button>
                    }
                    render={(n) => (
                        <>
                            <strong>
                                {n.category} · {date(n.note_date)}
                            </strong>
                            <span>
                                By {n.author?.name || 'Unknown'} · Follow-up {n.follow_up_status}
                            </span>
                            <p>{n.content}</p>
                        </>
                    )}
                />
            )}
            {tab === 'pastoral-support' && can.viewPastoralSupport && pastoralSupport && (
                <div className="profile-grid">
                    <Card>
                        <div className="card-head">
                            <h3>Pastoral Support Summary</h3>
                            <Badge tone="warning">Pastoral Restricted</Badge>
                        </div>
                        <dl className="details">
                            <div>
                                <dt>Last Pastoral Contact</dt>
                                <dd>{pastoralSupport.lastPastoralContact || '—'}</dd>
                            </div>
                            <div>
                                <dt>Next Follow-Up</dt>
                                <dd>{pastoralSupport.nextFollowUp || '—'}</dd>
                            </div>
                        </dl>
                    </Card>
                    <Card>
                        <div className="card-head">
                            <h3>Prayer Requests ({pastoralSupport.prayerRequests.length})</h3>
                        </div>
                        {pastoralSupport.prayerRequests.length === 0 ? (
                            <Empty title="No prayer requests" detail="No prayer requests linked to this member." />
                        ) : (
                            <div className="activity-list">
                                {pastoralSupport.prayerRequests.map((pr) => (
                                    <div className="static" key={pr.id}>
                                        <div>
                                            <strong>{pr.reference} · {pr.category}</strong>
                                            <p style={{ margin: '4px 0' }}>{pr.request_text}</p>
                                            <small>{pr.submitted_at} · Assigned: {pr.assigned_to_name || 'Unassigned'}</small>
                                        </div>
                                        <Badge tone={pr.status === 'Resolved' ? 'success' : 'info'}>{pr.status}</Badge>
                                    </div>
                                ))}
                            </div>
                        )}
                    </Card>
                    <Card>
                        <div className="card-head">
                            <h3>Testimonies ({pastoralSupport.testimonies.length})</h3>
                        </div>
                        {pastoralSupport.testimonies.length === 0 ? (
                            <Empty title="No testimonies" detail="No testimonies linked to this member." />
                        ) : (
                            <div className="activity-list">
                                {pastoralSupport.testimonies.map((t) => (
                                    <div className="static" key={t.id}>
                                        <div>
                                            <strong>{t.reference} · {t.category}</strong>
                                            <p style={{ margin: '4px 0' }}>{t.testimony_text}</p>
                                        </div>
                                        <Badge tone="muted">{t.status}</Badge>
                                    </div>
                                ))}
                            </div>
                        )}
                    </Card>
                </div>
            )}
            {add && <ActivityModal kind={add} member={member} close={() => setAdd(null)} />}
            </div>
        </AppLayout>
    );
}

function Overview({ member, showDonations }: { member: Member; showDonations: boolean }) {
    return (
        <div className="profile-grid">
            <Card>
                <div className="card-head">
                    <h3>Contact information</h3>
                </div>
                <dl className="details">
                    <div>
                        <dt>Email</dt>
                        <dd>{member.email || '—'}</dd>
                    </div>
                    <div>
                        <dt>Phone</dt>
                        <dd>{member.phone || '—'}</dd>
                    </div>
                    <div>
                        <dt>Address</dt>
                        <dd>{member.address || '—'}</dd>
                    </div>
                    <div>
                        <dt>Gender & age</dt>
                        <dd>
                            {member.gender?.replaceAll('_', ' ') || '—'} · {member.age ?? '—'}
                        </dd>
                    </div>
                </dl>
            </Card>
            <Card>
                <div className="card-head">
                    <h3>Units</h3>
                </div>
                <div className="feature-row">
                    <i>
                        <Users />
                    </i>
                    <div>
                        <strong>{member.household?.name || 'No unit linked'}</strong>
                        <small>Assigned ministry team or unit</small>
                    </div>
                </div>
            </Card>
            <Card>
                <div className="card-head">
                    <h3>Ministry branch</h3>
                </div>
                <div className="chip-list">
                    {member.ministry_groups?.length ? (
                        member.ministry_groups.map((g) => <Badge key={g.id}>{g.name}</Badge>)
                    ) : (
                        <span className="muted">No branch assigned.</span>
                    )}
                </div>
            </Card>
            <Card>
                <div className="card-head">
                    <h3>Engagement summary</h3>
                </div>
                <div className="mini-stats">
                    <div>
                        <strong>{member.attendance_records?.length ?? 0}</strong>
                        <span>Recent attendance</span>
                    </div>
                    {showDonations && (
                        <div>
                            <strong>{member.donations?.length ?? 0}</strong>
                            <span>Recent contributions</span>
                        </div>
                    )}
                    <div>
                        <strong>{member.communications?.length ?? 0}</strong>
                        <span>Communications</span>
                    </div>
                </div>
            </Card>
        </div>
    );
}

function History({
    title,
    icon,
    rows,
    empty,
    render,
    action,
}: {
    title: string;
    icon: React.ReactNode;
    rows: any[];
    empty: string;
    render: (x: any) => React.ReactNode;
    action?: React.ReactNode;
}) {
    return (
        <Card>
            <div className="card-head">
                <h3 className="icon-title">
                    {icon}
                    {title}
                </h3>
                {action}
            </div>
            {rows.length ? (
                <div className="history">
                    {rows.map((r, i) => (
                        <article key={r.id ?? i}>{render(r)}</article>
                    ))}
                </div>
            ) : (
                <Empty title="Nothing here yet" detail={empty} />
            )}
        </Card>
    );
}

function ActivityModal({ kind, member, close }: { kind: string; member: Member; close: () => void }) {
    const defaults =
        kind === 'donation'
            ? {
                  donation_date: new Date().toISOString().slice(0, 10),
                  amount: '',
                  currency: 'NGN',
                  fund: 'Offering',
                  payment_method: 'Bank Transfer',
                  receipt_number: '',
                  notes: '',
              }
            : kind === 'communication'
              ? {
                    type: 'email',
                    direction: 'outbound',
                    subject: '',
                    message: '',
                    sent_at: new Date().toISOString().slice(0, 16),
                    status: 'sent',
                    summary: '',
                }
              : {
                    note_date: new Date().toISOString().slice(0, 10),
                    category: 'care',
                    content: '',
                    follow_up_status: 'not_required',
                    follow_up_due_date: '',
                    confidential: true,
                };

    const form = useForm(defaults as any);
    const submit = (e: FormEvent) => {
        e.preventDefault();
        const path = kind === 'donation' ? 'donations' : kind === 'communication' ? 'communications' : 'pastoral-notes';
        form.post(`/members/${member.id}/${path}`, { onSuccess: close });
    };

    return (
        <div className="modal-backdrop" onMouseDown={(e) => e.target === e.currentTarget && close()}>
            <form className="modal" onSubmit={submit}>
                <div className="card-head">
                    <h3>Add {kind === 'pastoral' ? 'pastoral note' : kind === 'donation' ? 'contribution (NGN)' : kind}</h3>
                    <button type="button" onClick={close}>
                        ×
                    </button>
                </div>
                {Object.entries(form.data).map(([key, value]) =>
                    typeof value === 'boolean' ? (
                        <label className="check" key={key}>
                            <input
                                type="checkbox"
                                checked={value}
                                onChange={(e) => form.setData(key, e.target.checked)}
                            />{' '}
                            Confidential
                        </label>
                    ) : key === 'message' || key === 'summary' || key === 'notes' || key === 'content' ? (
                        <Field key={key} label={key.replaceAll('_', ' ')} error={(form.errors as any)[key]}>
                            <Textarea
                                rows={3}
                                value={String(value)}
                                onChange={(e) => form.setData(key, e.target.value)}
                            />
                        </Field>
                    ) : key === 'status' || key === 'direction' || key === 'follow_up_status' ? (
                        <Field key={key} label={key.replaceAll('_', ' ')}>
                            <Select value={String(value)} onChange={(e) => form.setData(key, e.target.value)}>
                                {(key === 'status'
                                    ? ['sent', 'delivered', 'draft', 'failed']
                                    : key === 'direction'
                                      ? ['outbound', 'inbound']
                                      : ['not_required', 'pending', 'completed']
                                ).map((x) => (
                                    <option key={x}>{x}</option>
                                ))}
                            </Select>
                        </Field>
                    ) : key === 'currency' ? (
                        <Field key={key} label="Currency">
                            <Input value="NGN" disabled />
                        </Field>
                    ) : (
                        <Field key={key} label={key.replaceAll('_', ' ')} error={(form.errors as any)[key]}>
                            <Input
                                type={
                                    key.includes('date')
                                        ? 'date'
                                        : key === 'amount'
                                          ? 'number'
                                          : key === 'sent_at'
                                            ? 'datetime-local'
                                            : 'text'
                                }
                                step={key === 'amount' ? '0.01' : undefined}
                                value={String(value)}
                                onChange={(e) => form.setData(key, e.target.value)}
                            />
                        </Field>
                    ),
                )}
                <div className="form-actions">
                    <Button type="button" variant="secondary" onClick={close}>
                        Cancel
                    </Button>
                    <Button type="submit" disabled={form.processing}>
                        Save
                    </Button>
                </div>
            </form>
        </div>
    );
}
