import { Head, router, useForm } from '@inertiajs/react';
import { CheckCircle2, Clock3, Mail, Search, ShieldCheck, UserCheck, UserPlus, UserRoundX } from 'lucide-react';
import { useState, type FormEvent } from 'react';
import AppLayout from '@/Layouts/AppLayout';
import '../AdminPages.css';
import { Badge, Button, Card, Field, Input, Select, date } from '@/Components/UI';

type MemberAccountRow = {
    member_id: string;
    full_name: string;
    initials: string;
    email?: string | null;
    phone?: string | null;
    member_status: string;
    account_exists: boolean;
    account_state: 'No Account' | 'Invitation Pending' | 'Active' | 'Suspended' | 'Email Verification Pending';
    user?: {
        id: number;
        role: string;
        status: string;
        email_verified_at?: string | null;
        last_login_at?: string | null;
    } | null;
    invitation?: {
        id: string;
        status: string;
        role: string;
        last_sent_at?: string | null;
        expires_at?: string | null;
        send_count: number;
        delivery_status: string;
        delivery_error?: string | null;
    } | null;
};

type Props = {
    members: MemberAccountRow[];
    summary: {
        total_members: number;
        active_accounts: number;
        pending_invitations: number;
        no_account: number;
        suspended: number;
    };
    filters: {
        search: string;
        state: string;
    };
};

const stateTone = (state: MemberAccountRow['account_state']) => {
    switch (state) {
        case 'Active':
            return 'success';
        case 'Invitation Pending':
        case 'Email Verification Pending':
            return 'warning';
        case 'Suspended':
            return 'danger';
        default:
            return 'muted';
    }
};

export default function Index({ members, summary, filters }: Props) {
    const [search, setSearch] = useState(filters.search ?? '');
    const [selectedMember, setSelectedMember] = useState<MemberAccountRow | null>(null);

    const form = useForm({
        member_id: '',
        email: '',
        role: 'member',
    });

    const applyFilters = (extra: Record<string, string> = {}) => {
        router.get('/admin/member-accounts', { ...filters, search, ...extra }, { preserveState: true, replace: true });
    };

    const openCreateModal = (member: MemberAccountRow) => {
        setSelectedMember(member);
        form.setData({
            member_id: member.member_id,
            email: member.email ?? '',
            role: 'member',
        });
    };

    const submitCreate = (e: FormEvent) => {
        e.preventDefault();
        form.post('/admin/member-accounts', {
            onSuccess: () => setSelectedMember(null),
        });
    };

    return (
        <AppLayout title="Member accounts">
            <div className="admin-page admin-page--accounts">
            <Head title="Member accounts" />

            <div className="page-heading">
                <div>
                    <p className="eyebrow">ADMINISTRATION</p>
                    <h2>Member portal accounts</h2>
                    <p>
                        Link church member profiles to secure portal login accounts via one-time setup invitations. Administrators never set or view member passwords.
                    </p>
                </div>
            </div>

            <div className="kpi-grid">
                <Card className="kpi">
                    <div>
                        <span>Total members</span>
                        <strong>{summary.total_members}</strong>
                        <small>Directory profiles</small>
                    </div>
                    <i><UserCheck /></i>
                </Card>
                <Card className="kpi">
                    <div>
                        <span>Active accounts</span>
                        <strong>{summary.active_accounts}</strong>
                        <small>Verified member logins</small>
                    </div>
                    <i><CheckCircle2 /></i>
                </Card>
                <Card className="kpi">
                    <div>
                        <span>Invitation pending</span>
                        <strong>{summary.pending_invitations}</strong>
                        <small>Awaiting activation</small>
                    </div>
                    <i><Clock3 /></i>
                </Card>
                <Card className="kpi">
                    <div>
                        <span>No account</span>
                        <strong>{summary.no_account}</strong>
                        <small>Eligible for invitation</small>
                    </div>
                    <i><UserPlus /></i>
                </Card>
                <Card className="kpi">
                    <div>
                        <span>Suspended</span>
                        <strong>{summary.suspended}</strong>
                        <small>Access disabled</small>
                    </div>
                    <i><UserRoundX /></i>
                </Card>
            </div>

            <Card className="filters">
                <div className="search-input">
                    <Search />
                    <input
                        value={search}
                        onChange={(e) => setSearch(e.target.value)}
                        onKeyDown={(e) => e.key === 'Enter' && applyFilters()}
                        placeholder="Search member by name, email, or phone"
                    />
                </div>
                <Select value={filters.state ?? ''} onChange={(e) => applyFilters({ state: e.target.value })}>
                    <option value="">All account states</option>
                    <option value="No Account">No Account</option>
                    <option value="Invitation Pending">Invitation Pending</option>
                    <option value="Active">Active</option>
                    <option value="Suspended">Suspended</option>
                    <option value="Email Verification Pending">Email Verification Pending</option>
                </Select>
                <Button type="button" variant="secondary" onClick={() => applyFilters()}>
                    Apply
                </Button>
            </Card>

            <Card className="table-card">
                <div className="card-head">
                    <div>
                        <p className="eyebrow">MEMBER ACCESS DIRECTORY</p>
                        <h3>Member accounts & invitations</h3>
                    </div>
                </div>
                <div className="table-wrap">
                    <table>
                        <thead>
                            <tr>
                                <th>Member</th>
                                <th>Email</th>
                                <th>Account State</th>
                                <th>Invitation / Delivery</th>
                                <th>Email Verified</th>
                                <th>Last Login</th>
                                <th>Actions</th>
                            </tr>
                        </thead>
                        <tbody>
                            {members.length ? (
                                members.map((row) => (
                                    <tr key={row.member_id}>
                                        <td>
                                            <div className="member-cell">
                                                <span className="avatar">{row.initials}</span>
                                                <span>
                                                    <strong>{row.full_name}</strong>
                                                    <small>Member status: {row.member_status}</small>
                                                </span>
                                            </div>
                                        </td>
                                        <td>{row.email || <span className="muted">No email on profile</span>}</td>
                                        <td>
                                            <Badge tone={stateTone(row.account_state)}>{row.account_state}</Badge>
                                        </td>
                                        <td>
                                            {row.invitation ? (
                                                <div>
                                                    <Badge
                                                        tone={
                                                            row.invitation.delivery_status === 'failed'
                                                                ? 'danger'
                                                                : row.invitation.status === 'pending'
                                                                  ? 'warning'
                                                                  : 'success'
                                                        }
                                                    >
                                                        {row.invitation.status} · {row.invitation.delivery_status}
                                                    </Badge>
                                                    <div style={{ fontSize: '0.73rem' }} className="muted">
                                                        Sent {row.invitation.send_count}x · Last: {date(row.invitation.last_sent_at)}
                                                    </div>
                                                </div>
                                            ) : (
                                                <span className="muted">—</span>
                                            )}
                                        </td>
                                        <td>
                                            {row.user?.email_verified_at ? (
                                                <Badge tone="success">{date(row.user.email_verified_at)}</Badge>
                                            ) : (
                                                <span className="muted">Not verified</span>
                                            )}
                                        </td>
                                        <td>{date(row.user?.last_login_at)}</td>
                                        <td>
                                            <div style={{ display: 'flex', gap: '8px', flexWrap: 'wrap' }}>
                                                {!row.account_exists && row.account_state !== 'Invitation Pending' && (
                                                    <Button type="button" onClick={() => openCreateModal(row)}>
                                                        <UserPlus /> Create account
                                                    </Button>
                                                )}

                                                {row.invitation && row.invitation.status === 'pending' && (
                                                    <>
                                                        <Button
                                                            type="button"
                                                            variant="secondary"
                                                            onClick={() =>
                                                                router.post(`/admin/member-accounts/${row.invitation!.id}/resend`)
                                                            }
                                                        >
                                                            Resend setup
                                                        </Button>
                                                        <Button
                                                            type="button"
                                                            variant="danger"
                                                            onClick={() =>
                                                                router.post(`/admin/member-accounts/${row.invitation!.id}/revoke`)
                                                            }
                                                        >
                                                            Revoke
                                                        </Button>
                                                    </>
                                                )}

                                                {row.user && (
                                                    <Button
                                                        type="button"
                                                        variant="secondary"
                                                        onClick={() =>
                                                            router.patch(`/admin/users/${row.user!.id}/status`, {
                                                                status: row.user!.status === 'suspended' ? 'active' : 'suspended',
                                                            })
                                                        }
                                                    >
                                                        {row.user.status === 'suspended' ? 'Reactivate' : 'Suspend'}
                                                    </Button>
                                                )}
                                            </div>
                                        </td>
                                    </tr>
                                ))
                            ) : (
                                <tr>
                                    <td colSpan={7}>
                                        <div className="empty">
                                            <ShieldCheck />
                                            <strong>No matching member records</strong>
                                            <p>Adjust your search or state filter.</p>
                                        </div>
                                    </td>
                                </tr>
                            )}
                        </tbody>
                    </table>
                </div>
            </Card>

            {selectedMember && (
                <div className="modal-backdrop">
                    <Card className="modal">
                        <div className="card-head">
                            <div>
                                <p className="eyebrow">CREATE MEMBER ACCOUNT</p>
                                <h3>Invite {selectedMember.full_name}</h3>
                            </div>
                            <button type="button" onClick={() => setSelectedMember(null)}>
                                ×
                            </button>
                        </div>
                        <p className="muted" style={{ fontSize: '0.84rem' }}>
                            A secure one-time account setup invitation will be emailed to the member. They will choose their own permanent password during activation.
                        </p>
                        <form onSubmit={submitCreate} style={{ display: 'grid', gap: '14px' }}>
                            <Field label="Member">
                                <Input value={selectedMember.full_name} disabled />
                            </Field>
                            <Field label="Confirm member email" error={form.errors.email}>
                                <Input
                                    type="email"
                                    value={form.data.email}
                                    onChange={(e) => form.setData('email', e.target.value)}
                                    required
                                />
                            </Field>
                            <Field label="Assigned portal role" error={form.errors.role}>
                                <Select value={form.data.role} onChange={(e) => form.setData('role', e.target.value)}>
                                    <option value="member">Member (Personal Portal & My Giving)</option>
                                    <option value="staff">Staff</option>
                                    <option value="finance">Finance Officer</option>
                                    <option value="pastor">Pastor</option>
                                </Select>
                            </Field>
                            <div className="form-actions">
                                <Button type="button" variant="secondary" onClick={() => setSelectedMember(null)}>
                                    Cancel
                                </Button>
                                <Button type="submit" disabled={form.processing}>
                                    <Mail /> {form.processing ? 'Sending...' : 'Send setup invitation'}
                                </Button>
                            </div>
                        </form>
                    </Card>
                </div>
            )}
            </div>
        </AppLayout>
    );
}
