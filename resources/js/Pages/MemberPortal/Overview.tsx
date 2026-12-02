import { Head, Link, router, useForm } from '@inertiajs/react';
import {
    Bell,
    CalendarCheck,
    CheckCircle2,
    FileText,
    Lock,
    Save,
    ShieldCheck,
    UserCircle,
    Wallet,
} from 'lucide-react';
import { useState, type FormEvent } from 'react';
import AppLayout from '@/Layouts/AppLayout';
import { Badge, Button, Card, Empty, Field, Input, Select, Textarea, date, formatNaira } from '@/Components/UI';

import '../PetraWorkspace.css';

type Props = {
    member: {
        id: string;
        full_name: string;
        first_name: string;
        last_name: string;
        email?: string | null;
        phone?: string | null;
        address?: string | null;
        city?: string | null;
        state?: string | null;
        postal_code?: string | null;
        emergency_contact_name?: string | null;
        emergency_contact_phone?: string | null;
        join_date?: string | null;
        status: string;
        photo_url?: string | null;
        initials: string;
    } | null;
    completionPercent: number;
    givingEnabled: boolean;
    givingSummary?: {
        verifiedThisYear: number;
        awaitingVerification: number;
        currency: string;
    };
    recentAttendance: any[];
    recentContributions: any[];
    activePledges: any[];
    notifications: any[];
    upcomingEvents: any[];
    upcomingOutreachSessions?: any[];
    privacyRequests: any[];
    communicationPreferences: {
        contribution_recorded: boolean;
        pledge_reminders: boolean;
        event_updates: boolean;
        newsletters: boolean;
        email: boolean;
        receipt_delivery: 'portal' | 'email_notification';
    };
    privacyNoticeAcknowledgedAt?: string | null;
};

export default function Overview({
    member,
    completionPercent,
    givingEnabled,
    givingSummary = { verifiedThisYear: 0, awaitingVerification: 0, currency: 'NGN' },
    recentAttendance,
    recentContributions,
    activePledges,
    notifications,
    upcomingEvents,
    upcomingOutreachSessions = [],
    privacyRequests,
    communicationPreferences,
    privacyNoticeAcknowledgedAt,
}: Props) {
    const [activeTab, setActiveTab] = useState<'overview' | 'profile' | 'outreach' | 'preferences' | 'notifications' | 'privacy'>('overview');

    const profileForm = useForm({
        phone: member?.phone ?? '',
        address: member?.address ?? '',
        city: member?.city ?? '',
        state: member?.state ?? '',
        postal_code: member?.postal_code ?? '',
        emergency_contact_name: member?.emergency_contact_name ?? '',
        emergency_contact_phone: member?.emergency_contact_phone ?? '',
    });

    const prefsForm = useForm({
        contribution_recorded: Boolean(communicationPreferences.contribution_recorded),
        pledge_reminders: Boolean(communicationPreferences.pledge_reminders),
        event_updates: Boolean(communicationPreferences.event_updates),
        newsletters: Boolean(communicationPreferences.newsletters),
        email: Boolean(communicationPreferences.email),
        receipt_delivery: communicationPreferences.receipt_delivery ?? 'portal',
    });

    const requestForm = useForm({
        type: 'profile_correction',
        details: '',
    });

    const saveProfile = (e: FormEvent) => {
        e.preventDefault();
        profileForm.patch('/portal/profile');
    };

    const savePrefs = (e: FormEvent) => {
        e.preventDefault();
        prefsForm.patch('/portal/preferences');
    };

    const submitRequest = (e: FormEvent) => {
        e.preventDefault();
        requestForm.post('/portal/privacy-requests', {
            onSuccess: () => requestForm.reset('details'),
        });
    };

    return (
        <AppLayout title="Member Portal">
            <div className="petra-workspace member-portal-workspace">
            <Head title="Member Portal" />

            <div className="page-heading">
                <div>
                    <p className="eyebrow">PETRA MEMBER PORTAL</p>
                    <h2>Welcome{member ? `, ${member.first_name}` : ''}</h2>
                    <p>Manage your personal profile, communication preferences, notifications, and stewardship records.</p>
                </div>
                {givingEnabled && (
                    <div style={{ display: 'flex', gap: '10px', flexWrap: 'wrap' }}>
                        <Link className="btn btn-secondary" href="/my-giving/report">
                            Report a Contribution
                        </Link>
                        <Link className="btn btn-secondary" href="/my-giving/statement">
                            <FileText /> Statements
                        </Link>
                        <Link className="btn btn-primary" href="/my-giving">
                            <Wallet /> My Giving
                        </Link>
                    </div>
                )}
            </div>

            <div className="tabs" role="tablist">
                <button className={activeTab === 'overview' ? 'active' : ''} onClick={() => setActiveTab('overview')}>
                    Overview
                </button>
                <button className={activeTab === 'profile' ? 'active' : ''} onClick={() => setActiveTab('profile')}>
                    My Profile
                </button>
                <button className={activeTab === 'outreach' ? 'active' : ''} onClick={() => setActiveTab('outreach')}>
                    Outreach & Get Involved
                </button>
                <button className={activeTab === 'preferences' ? 'active' : ''} onClick={() => setActiveTab('preferences')}>
                    Communication Preferences
                </button>
                <button className={activeTab === 'notifications' ? 'active' : ''} onClick={() => setActiveTab('notifications')}>
                    Notifications ({notifications.filter((n) => n.status === 'unread').length})
                </button>
                <button className={activeTab === 'privacy' ? 'active' : ''} onClick={() => setActiveTab('privacy')}>
                    Privacy, Security & Support
                </button>
            </div>

            {activeTab === 'overview' && (
                <>
                    <div className="kpi-grid">
                        <Card className="kpi">
                            <div>
                                <span>Profile completion</span>
                                <strong>{completionPercent}%</strong>
                                <small>{member ? `Member since ${date(member.join_date)}` : 'Profile status'}</small>
                            </div>
                            <i><UserCircle /></i>
                        </Card>
                        {givingEnabled && (
                            <>
                                <Card className="kpi">
                                    <div>
                                        <span>Verified this year</span>
                                        <strong>{formatNaira(givingSummary.verifiedThisYear)}</strong>
                                        <small>Official verified NGN giving</small>
                                    </div>
                                    <i><Wallet /></i>
                                </Card>
                                <Card className="kpi">
                                    <div>
                                        <span>Awaiting verification</span>
                                        <strong>{formatNaira(givingSummary.awaitingVerification)}</strong>
                                        <small>Self-reported / pending review</small>
                                    </div>
                                    <i><ShieldCheck /></i>
                                </Card>
                            </>
                        )}
                        <Card className="kpi">
                            <div>
                                <span>Recent attendance</span>
                                <strong>{recentAttendance.length}</strong>
                                <small>Recorded check-ins</small>
                            </div>
                            <i><CalendarCheck /></i>
                        </Card>
                        {givingEnabled && (
                            <Card className="kpi">
                                <div>
                                    <span>Active pledges</span>
                                    <strong>{activePledges.length}</strong>
                                    <small>Stewardship commitments</small>
                                </div>
                                <i><Wallet /></i>
                            </Card>
                        )}
                        <Card className="kpi">
                            <div>
                                <span>Unread alerts</span>
                                <strong>{notifications.filter((n) => n.status === 'unread').length}</strong>
                                <small>Portal notifications</small>
                            </div>
                            <i><Bell /></i>
                        </Card>
                    </div>

                    <div className="dashboard-grid">
                        {givingEnabled && (
                            <Card>
                                <div className="card-head">
                                    <div>
                                        <p className="eyebrow">STEWARDSHIP</p>
                                        <h3>Recent contributions (NGN)</h3>
                                    </div>
                                    <Link href="/my-giving">Full Giving Portal</Link>
                                </div>
                                {recentContributions.length ? (
                                    <div className="activity-list">
                                        {recentContributions.map((item) => (
                                            <div className="static" key={item.id}>
                                                <div>
                                                    <strong>
                                                        {formatNaira(item.amount)} · {item.contribution_type}
                                                    </strong>
                                                    <small>
                                                        {date(item.date)} · {item.payment_method} · Ref: {item.receipt_reference}
                                                    </small>
                                                </div>
                                                <Badge
                                                    tone={
                                                        item.status === 'Verified'
                                                            ? 'success'
                                                            : item.status === 'Pending'
                                                              ? 'warning'
                                                              : 'danger'
                                                    }
                                                >
                                                    {item.status}
                                                </Badge>
                                            </div>
                                        ))}
                                    </div>
                                ) : (
                                    <Empty title="No contributions yet" detail="Your personal verified contributions will appear here." />
                                )}
                            </Card>
                        )}

                        <Card>
                            <div className="card-head">
                                <div>
                                    <p className="eyebrow">PARTICIPATION</p>
                                    <h3>Recent attendance & upcoming sessions</h3>
                                </div>
                            </div>
                            {recentAttendance.length ? (
                                <div className="activity-list">
                                    {recentAttendance.map((att) => (
                                        <div className="static" key={att.id}>
                                            <div>
                                                <strong>{att.event_type.replaceAll('_', ' ')}</strong>
                                                <small>{date(att.attendance_date)}</small>
                                            </div>
                                            <Badge tone="success">{att.status}</Badge>
                                        </div>
                                    ))}
                                </div>
                            ) : (
                                <p className="muted">No recent attendance check-ins recorded.</p>
                            )}
                            {upcomingEvents.length > 0 && (
                                <div style={{ marginTop: '16px', paddingTop: '14px', borderTop: '1px solid var(--line)' }}>
                                    <p className="eyebrow">UPCOMING SERVICES</p>
                                    {upcomingEvents.map((ev) => (
                                        <div key={ev.id} style={{ display: 'flex', justifyContent: 'space-between', padding: '6px 0' }}>
                                            <span>{ev.name}</span>
                                            <small>{date(ev.session_date)}</small>
                                        </div>
                                    ))}
                                </div>
                            )}
                        </Card>
                    </div>
                </>
            )}

            {activeTab === 'profile' && (
                <Card>
                    <div className="card-head">
                        <div>
                            <p className="eyebrow">SELF-SERVICE PROFILE</p>
                            <h3>Contact & emergency details</h3>
                        </div>
                        <Badge tone="muted">Identity fields require staff review</Badge>
                    </div>
                    {member ? (
                        <form onSubmit={saveProfile} className="member-form">
                            <div className="form-grid">
                                <Field label="Full name (Identity field)" hint="Submit a correction request under Privacy & Requests to change legal name.">
                                    <Input value={member.full_name} disabled />
                                </Field>
                                <Field label="Email address (Login identity)">
                                    <Input value={member.email ?? ''} disabled />
                                </Field>
                                <Field label="Phone number" error={profileForm.errors.phone}>
                                    <Input
                                        value={profileForm.data.phone}
                                        onChange={(e) => profileForm.setData('phone', e.target.value)}
                                    />
                                </Field>
                                <Field label="Street address" error={profileForm.errors.address}>
                                    <Input
                                        value={profileForm.data.address}
                                        onChange={(e) => profileForm.setData('address', e.target.value)}
                                    />
                                </Field>
                                <Field label="City" error={profileForm.errors.city}>
                                    <Input
                                        value={profileForm.data.city}
                                        onChange={(e) => profileForm.setData('city', e.target.value)}
                                    />
                                </Field>
                                <Field label="State" error={profileForm.errors.state}>
                                    <Input
                                        value={profileForm.data.state}
                                        onChange={(e) => profileForm.setData('state', e.target.value)}
                                    />
                                </Field>
                                <Field label="Emergency contact name" error={profileForm.errors.emergency_contact_name}>
                                    <Input
                                        value={profileForm.data.emergency_contact_name}
                                        onChange={(e) => profileForm.setData('emergency_contact_name', e.target.value)}
                                    />
                                </Field>
                                <Field label="Emergency contact phone" error={profileForm.errors.emergency_contact_phone}>
                                    <Input
                                        value={profileForm.data.emergency_contact_phone}
                                        onChange={(e) => profileForm.setData('emergency_contact_phone', e.target.value)}
                                    />
                                </Field>
                            </div>
                            <div className="form-actions">
                                <Button type="submit" disabled={profileForm.processing}>
                                    <Save /> Save profile changes
                                </Button>
                            </div>
                        </form>
                    ) : (
                        <Empty title="No linked member profile" detail="Ask a church administrator to link your account to your member record." />
                    )}
                </Card>
            )}

            {activeTab === 'outreach' && (
                <div className="dashboard-grid">
                    <Card>
                        <div className="card-head">
                            <div>
                                <p className="eyebrow">OUTREACH & GET INVOLVED</p>
                                <h3>Active & upcoming outreach sessions</h3>
                            </div>
                            <Link href="/outreach" className="btn btn-secondary">
                                Public Outreach Link (/outreach)
                            </Link>
                        </div>
                        <p className="muted" style={{ marginBottom: '14px' }}>
                            Share our permanent public connect link (<code>/outreach</code>) during evangelism, street outreach, or campus ministry. No private contact lists are exposed here.
                        </p>
                        {upcomingOutreachSessions.length > 0 ? (
                            <div className="activity-list">
                                {upcomingOutreachSessions.map((os: any) => (
                                    <div className="static" key={os.id}>
                                        <div>
                                            <strong>{os.title}</strong>
                                            <small>
                                                {os.outreach_type} · {os.location || 'Community'} · {date(os.session_date)}
                                            </small>
                                        </div>
                                        <Badge tone={os.status === 'Active' ? 'success' : 'muted'}>{os.status}</Badge>
                                    </div>
                                ))}
                            </div>
                        ) : (
                            <Empty title="No scheduled outreach sessions" detail="Check back soon for upcoming community and evangelism outreach opportunities." />
                        )}
                    </Card>

                    <Card>
                        <div className="card-head">
                            <div>
                                <p className="eyebrow">MEMBER SUPPORT</p>
                                <h3>Need pastoral care or giving support?</h3>
                            </div>
                        </div>
                        <div style={{ display: 'grid', gap: '12px' }}>
                            <p className="muted">
                                Have a question about a self-reported transfer, missing contribution, or profile update? Use the shortcuts below:
                            </p>
                            <div style={{ display: 'flex', gap: '10px', flexWrap: 'wrap' }}>
                                <Link href="/my-giving/report" className="btn btn-primary">
                                    Report a Contribution
                                </Link>
                                <Link href="/my-giving" className="btn btn-secondary">
                                    Missing / Disputed Giving
                                </Link>
                                <Button type="button" variant="secondary" onClick={() => setActiveTab('privacy')}>
                                    Profile Correction Request
                                </Button>
                            </div>
                        </div>
                    </Card>
                </div>
            )}

            {activeTab === 'preferences' && (
                <Card>
                    <div className="card-head">
                        <div>
                            <p className="eyebrow">COMMUNICATION PREFERENCES</p>
                            <h3>Optional notifications & receipt delivery</h3>
                        </div>
                    </div>
                    <p className="muted" style={{ marginBottom: '18px' }}>
                        Essential security alerts, OTP codes, and account-recovery emails cannot be disabled.
                    </p>
                    <form onSubmit={savePrefs} style={{ display: 'grid', gap: '14px', maxWidth: '580px' }}>
                        <label className="check" style={{ color: 'var(--text)', fontWeight: 600 }}>
                            <input
                                type="checkbox"
                                checked={prefsForm.data.contribution_recorded}
                                onChange={(e) => prefsForm.setData('contribution_recorded', e.target.checked)}
                            />
                            Notify me when a contribution is recorded or verified
                        </label>
                        <label className="check" style={{ color: 'var(--text)', fontWeight: 600 }}>
                            <input
                                type="checkbox"
                                checked={prefsForm.data.pledge_reminders}
                                onChange={(e) => prefsForm.setData('pledge_reminders', e.target.checked)}
                            />
                            Receive pledge progress and due-date reminders
                        </label>
                        <label className="check" style={{ color: 'var(--text)', fontWeight: 600 }}>
                            <input
                                type="checkbox"
                                checked={prefsForm.data.event_updates}
                                onChange={(e) => prefsForm.setData('event_updates', e.target.checked)}
                            />
                            Receive church service and event updates
                        </label>
                        <label className="check" style={{ color: 'var(--text)', fontWeight: 600 }}>
                            <input
                                type="checkbox"
                                checked={prefsForm.data.newsletters}
                                onChange={(e) => prefsForm.setData('newsletters', e.target.checked)}
                            />
                            Receive optional ministry newsletters
                        </label>
                        <label className="check" style={{ color: 'var(--text)', fontWeight: 600 }}>
                            <input
                                type="checkbox"
                                checked={prefsForm.data.email}
                                onChange={(e) => prefsForm.setData('email', e.target.checked)}
                            />
                            Enable optional email notifications (amounts are never included in emails)
                        </label>

                        <Field label="Preferred receipt delivery">
                            <Select
                                value={prefsForm.data.receipt_delivery}
                                onChange={(e) =>
                                    prefsForm.setData('receipt_delivery', e.target.value as 'portal' | 'email_notification')
                                }
                            >
                                <option value="portal">Portal download only</option>
                                <option value="email_notification">Portal download + safe email alert</option>
                            </Select>
                        </Field>

                        <div className="form-actions">
                            <Button type="submit" disabled={prefsForm.processing}>
                                <Save /> Save preferences
                            </Button>
                        </div>
                    </form>
                </Card>
            )}

            {activeTab === 'notifications' && (
                <Card>
                    <div className="card-head">
                        <div>
                            <p className="eyebrow">IN-APP ALERTS</p>
                            <h3>Portal notifications</h3>
                        </div>
                    </div>
                    {notifications.length ? (
                        <div className="activity-list">
                            {notifications.map((n) => (
                                <div className="static" key={n.id} style={{ justifyContent: 'space-between' }}>
                                    <div>
                                        <strong>{n.title}</strong>
                                        <p style={{ margin: '4px 0', fontSize: '0.84rem' }}>{n.message}</p>
                                        <small>{date(n.created_at)}</small>
                                    </div>
                                    <div style={{ display: 'flex', gap: '8px', alignItems: 'center' }}>
                                        <Badge tone={n.status === 'unread' ? 'warning' : 'muted'}>{n.status}</Badge>
                                        {n.status === 'unread' && (
                                            <Button
                                                type="button"
                                                variant="secondary"
                                                onClick={() => router.post(`/portal/notifications/${n.id}/read`)}
                                            >
                                                Mark read
                                            </Button>
                                        )}
                                    </div>
                                </div>
                            ))}
                        </div>
                    ) : (
                        <Empty title="No notifications" detail="Account and giving updates will appear here." />
                    )}
                </Card>
            )}

            {activeTab === 'privacy' && (
                <div className="dashboard-grid">
                    <Card>
                        <div className="card-head">
                            <div>
                                <p className="eyebrow">DATA CORRECTION & PRIVACY</p>
                                <h3>Submit a correction or privacy request</h3>
                            </div>
                        </div>
                        <form onSubmit={submitRequest} style={{ display: 'grid', gap: '14px' }}>
                            <Field label="Request type" error={requestForm.errors.type}>
                                <Select
                                    value={requestForm.data.type}
                                    onChange={(e) => requestForm.setData('type', e.target.value)}
                                >
                                    <option value="profile_correction">Restricted profile field correction (Name, DOB, Email)</option>
                                    <option value="data_export">Personal data access / export request</option>
                                    <option value="privacy_inquiry">General privacy inquiry</option>
                                </Select>
                            </Field>
                            <Field label="Details" error={requestForm.errors.details}>
                                <Textarea
                                    rows={4}
                                    placeholder="Describe the requested correction or inquiry..."
                                    value={requestForm.data.details}
                                    onChange={(e) => requestForm.setData('details', e.target.value)}
                                    required
                                />
                            </Field>
                            <div className="form-actions">
                                <Button type="submit" disabled={requestForm.processing}>
                                    Submit request
                                </Button>
                            </div>
                        </form>
                    </Card>

                    <Card>
                        <div className="card-head">
                            <div>
                                <p className="eyebrow">PRIVACY NOTICE STATUS</p>
                                <h3>Acknowledgement & history</h3>
                            </div>
                            <Link href="/privacy">Read Privacy Policy</Link>
                        </div>
                        <p className="muted">
                            {privacyNoticeAcknowledgedAt ? (
                                <>
                                    <CheckCircle2 style={{ verticalAlign: 'middle', marginRight: '6px' }} />
                                    Acknowledged on {date(privacyNoticeAcknowledgedAt)}
                                </>
                            ) : (
                                <>
                                    <Lock style={{ verticalAlign: 'middle', marginRight: '6px' }} />
                                    You can review and acknowledge the Petra Privacy Notice at any time.
                                </>
                            )}
                        </p>
                        {privacyRequests.length > 0 && (
                            <div className="activity-list" style={{ marginTop: '14px' }}>
                                {privacyRequests.map((req) => (
                                    <div className="static" key={req.id}>
                                        <div>
                                            <strong>{req.type.replaceAll('_', ' ')}</strong>
                                            <small>{req.details}</small>
                                        </div>
                                        <Badge tone="muted">{req.status}</Badge>
                                    </div>
                                ))}
                            </div>
                        )}
                    </Card>
                </div>
            )}
            </div>
        </AppLayout>
    );
}
