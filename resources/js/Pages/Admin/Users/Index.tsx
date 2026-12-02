import { Head, Link, router } from '@inertiajs/react';
import { CheckCircle2, Clock3, KeyRound, Mail, Search, ShieldCheck, UserCheck, UserPlus, UserRoundX } from 'lucide-react';
import { useState, type FormEvent } from 'react';
import AppLayout from '@/Layouts/AppLayout';
import '../AdminPages.css';
import { Badge, Button, Card, Input, Select } from '@/Components/UI';

type UserRow = {
    id: number;
    member_id?: string | null;
    member_name?: string | null;
    name: string;
    email: string;
    role: string;
    giving_permissions?: string[];
    effective_giving_permissions?: string[];
    status: string;
    last_login_at?: string | null;
    created_at?: string | null;
};

type InvitationRow = {
    id: string;
    email: string;
    role: string;
    status: string;
    delivery_status?: string;
    invited_by?: { id: number; name: string; email: string } | null;
    last_sent_at?: string | null;
    expires_at?: string | null;
    send_count?: number;
    created_at?: string | null;
};

type Props = {
    users: UserRow[];
    invitations: InvitationRow[];
    availableGivingPermissions?: string[];
    summary: {
        total: number;
        active: number;
        pending: number;
        suspended: number;
    };
    filters: {
        search: string;
        role: string;
        status: string;
    };
};

const roleLabels: Record<string, string> = {
    admin: 'Admin',
    pastor: 'Pastor',
    staff: 'Staff',
    finance: 'Finance',
    member: 'Member',
};

const statusTone = (status: string) => {
    if (status === 'active' || status === 'delivered') return 'success';
    if (status === 'suspended' || status === 'failed') return 'danger';
    if (status === 'pending') return 'warning';
    return 'muted';
};

const formatDate = (value?: string | null) =>
    value ? new Date(value).toLocaleDateString(undefined, { month: 'short', day: 'numeric', year: 'numeric' }) : '—';

const initials = (name: string) =>
    name
        .split(' ')
        .filter(Boolean)
        .slice(0, 2)
        .map((part) => part[0]?.toUpperCase() ?? '')
        .join('') || 'U';

export default function Index({ users, invitations, availableGivingPermissions = [], summary, filters }: Props) {
    const [search, setSearch] = useState(filters.search ?? '');
    const [showInvite, setShowInvite] = useState(false);
    const [inviteForm, setInviteForm] = useState({ email: '', role: 'staff', giving_permissions: [] as string[] });
    const [editingPermsUser, setEditingPermsUser] = useState<UserRow | null>(null);
    const [selectedPerms, setSelectedPerms] = useState<string[]>([]);

    const applyFilters = (extra: Record<string, string> = {}) => {
        router.get('/admin/users', { ...filters, search, ...extra }, { preserveState: true, replace: true });
    };

    const submitInvite = (event: FormEvent<HTMLFormElement>) => {
        event.preventDefault();
        router.post('/admin/users/invitations', inviteForm, {
            onSuccess: () => {
                setShowInvite(false);
                setInviteForm({ email: '', role: 'staff', giving_permissions: [] });
            },
        });
    };

    const openPermissionsModal = (user: UserRow) => {
        setEditingPermsUser(user);
        setSelectedPerms(user.giving_permissions ?? []);
    };

    const savePermissions = (e: FormEvent) => {
        e.preventDefault();
        if (!editingPermsUser) return;
        router.patch(
            `/admin/users/${editingPermsUser.id}/permissions`,
            { giving_permissions: selectedPerms },
            { onSuccess: () => setEditingPermsUser(null) },
        );
    };

    return (
        <AppLayout title="User administration">
            <div className="admin-page admin-page--users">
            <Head title="User administration" />

            <div className="page-heading">
                <div>
                    <p className="eyebrow">ADMINISTRATION</p>
                    <h2>Application users</h2>
                    <p>Manage access, invitations, Giving permissions, and account status across Petra Church CRM.</p>
                </div>
                <div style={{ display: 'flex', gap: '10px', flexWrap: 'wrap' }}>
                    <Link className="btn btn-secondary" href="/admin/member-accounts">
                        <UserCheck /> Member accounts
                    </Link>
                    <Button type="button" onClick={() => setShowInvite(true)}>
                        <UserPlus /> Invite user
                    </Button>
                </div>
            </div>

            <div className="kpi-grid">
                <Card className="kpi">
                    <div>
                        <span>Total users</span>
                        <strong>{summary.total}</strong>
                        <small>All active access records</small>
                    </div>
                    <i><ShieldCheck /></i>
                </Card>
                <Card className="kpi">
                    <div>
                        <span>Active users</span>
                        <strong>{summary.active}</strong>
                        <small>Currently active accounts</small>
                    </div>
                    <i><CheckCircle2 /></i>
                </Card>
                <Card className="kpi">
                    <div>
                        <span>Pending invitations</span>
                        <strong>{summary.pending}</strong>
                        <small>Awaiting account setup</small>
                    </div>
                    <i><Clock3 /></i>
                </Card>
                <Card className="kpi">
                    <div>
                        <span>Suspended users</span>
                        <strong>{summary.suspended}</strong>
                        <small>Temporarily disabled</small>
                    </div>
                    <i><UserRoundX /></i>
                </Card>
            </div>

            <Card className="filters">
                <div className="search-input">
                    <Search />
                    <input
                        value={search}
                        onChange={(event) => setSearch(event.target.value)}
                        onKeyDown={(event) => {
                            if (event.key === 'Enter') applyFilters();
                        }}
                        placeholder="Search by name or email"
                    />
                </div>
                <Select value={filters.role ?? ''} onChange={(event) => applyFilters({ role: event.target.value })}>
                    <option value="">All roles</option>
                    <option value="admin">Admin</option>
                    <option value="finance">Finance</option>
                    <option value="pastor">Pastor</option>
                    <option value="staff">Staff</option>
                    <option value="member">Member</option>
                </Select>
                <Select value={filters.status ?? ''} onChange={(event) => applyFilters({ status: event.target.value })}>
                    <option value="">All statuses</option>
                    <option value="active">Active</option>
                    <option value="suspended">Suspended</option>
                </Select>
                <Button type="button" variant="secondary" onClick={() => applyFilters()}>
                    Apply
                </Button>
            </Card>

            <Card className="table-card">
                <div className="card-head">
                    <div>
                        <p className="eyebrow">ACCOUNTS</p>
                        <h3>Users & explicit permissions</h3>
                    </div>
                </div>
                <div className="table-wrap">
                    <table>
                        <thead>
                            <tr>
                                <th>User</th>
                                <th>Role</th>
                                <th>Giving Access</th>
                                <th>Status</th>
                                <th>Last login</th>
                                <th>Actions</th>
                            </tr>
                        </thead>
                        <tbody>
                            {users.map((user) => (
                                <tr key={user.id}>
                                    <td>
                                        <div className="member-cell">
                                            <span className="avatar">{initials(user.name)}</span>
                                            <span>
                                                <strong>{user.name}</strong>
                                                <small>{user.email}</small>
                                            </span>
                                        </div>
                                    </td>
                                    <td>
                                        <Select
                                            value={user.role}
                                            onChange={(event) =>
                                                router.patch(`/admin/users/${user.id}/role`, { role: event.target.value })
                                            }
                                        >
                                            <option value="admin">Admin</option>
                                            <option value="finance">Finance</option>
                                            <option value="pastor">Pastor</option>
                                            <option value="staff">Staff</option>
                                            <option value="member">Member</option>
                                        </Select>
                                    </td>
                                    <td>
                                        <div style={{ display: 'flex', flexWrap: 'wrap', gap: '4px', maxWidth: '280px' }}>
                                            {(user.effective_giving_permissions ?? []).length ? (
                                                (user.effective_giving_permissions ?? []).slice(0, 3).map((perm) => (
                                                    <Badge key={perm} tone="muted">
                                                        {perm.replaceAll('_', ' ')}
                                                    </Badge>
                                                ))
                                            ) : (
                                                <small className="muted">No Giving access</small>
                                            )}
                                            {(user.effective_giving_permissions ?? []).length > 3 && (
                                                <Badge tone="muted">+{(user.effective_giving_permissions ?? []).length - 3}</Badge>
                                            )}
                                        </div>
                                    </td>
                                    <td>
                                        <Badge tone={statusTone(user.status)}>{user.status}</Badge>
                                    </td>
                                    <td>{formatDate(user.last_login_at)}</td>
                                    <td>
                                        <div style={{ display: 'flex', gap: '8px' }}>
                                            <Button
                                                type="button"
                                                variant="secondary"
                                                onClick={() => openPermissionsModal(user)}
                                            >
                                                <KeyRound /> Permissions
                                            </Button>
                                            <Button
                                                type="button"
                                                variant="secondary"
                                                onClick={() =>
                                                    router.patch(`/admin/users/${user.id}/status`, {
                                                        status: user.status === 'suspended' ? 'active' : 'suspended',
                                                    })
                                                }
                                            >
                                                {user.status === 'suspended' ? 'Reactivate' : 'Suspend'}
                                            </Button>
                                        </div>
                                    </td>
                                </tr>
                            ))}
                        </tbody>
                    </table>
                </div>
            </Card>

            <Card className="table-card" style={{ marginTop: '20px' }}>
                <div className="card-head">
                    <div>
                        <p className="eyebrow">INVITATIONS</p>
                        <h3>Pending invites</h3>
                    </div>
                </div>
                <div className="table-wrap">
                    <table>
                        <thead>
                            <tr>
                                <th>Email</th>
                                <th>Role</th>
                                <th>Status</th>
                                <th>Delivery</th>
                                <th>Invited by</th>
                                <th>Sent</th>
                                <th>Expires</th>
                                <th>Actions</th>
                            </tr>
                        </thead>
                        <tbody>
                            {invitations.length ? (
                                invitations.map((invitation) => (
                                    <tr key={invitation.id}>
                                        <td>{invitation.email}</td>
                                        <td>{roleLabels[invitation.role] ?? invitation.role}</td>
                                        <td>
                                            <Badge tone={statusTone(invitation.status)}>{invitation.status}</Badge>
                                        </td>
                                        <td>
                                            <Badge tone={statusTone(invitation.delivery_status || 'delivered')}>
                                                {invitation.delivery_status || 'delivered'} ({invitation.send_count ?? 1})
                                            </Badge>
                                        </td>
                                        <td>{invitation.invited_by?.name ?? '—'}</td>
                                        <td>{formatDate(invitation.last_sent_at)}</td>
                                        <td>{formatDate(invitation.expires_at)}</td>
                                        <td>
                                            <div style={{ display: 'flex', gap: '8px' }}>
                                                <Button
                                                    type="button"
                                                    variant="secondary"
                                                    onClick={() =>
                                                        router.post(`/admin/users/invitations/${invitation.id}/resend`)
                                                    }
                                                >
                                                    Resend
                                                </Button>
                                                <Button
                                                    type="button"
                                                    variant="danger"
                                                    onClick={() =>
                                                        router.delete(`/admin/users/invitations/${invitation.id}`)
                                                    }
                                                >
                                                    Revoke
                                                </Button>
                                            </div>
                                        </td>
                                    </tr>
                                ))
                            ) : (
                                <tr>
                                    <td colSpan={8}>
                                        <div className="empty">
                                            <ShieldCheck />
                                            <strong>No invitations pending</strong>
                                            <p>Invitations will show here once sent.</p>
                                        </div>
                                    </td>
                                </tr>
                            )}
                        </tbody>
                    </table>
                </div>
            </Card>

            {showInvite && (
                <div className="modal-backdrop">
                    <Card className="modal" style={{ width: 'min(90vw, 520px)' }}>
                        <div className="card-head">
                            <div>
                                <p className="eyebrow">INVITE USER</p>
                                <h3>Send an invite</h3>
                            </div>
                            <button type="button" className="btn btn-secondary" onClick={() => setShowInvite(false)}>
                                Close
                            </button>
                        </div>
                        <p style={{ marginBottom: '18px', color: 'var(--muted)' }}>
                            The user will receive an invitation to Petra Church CRM and will complete account setup using a secure one-time link.
                        </p>
                        <form onSubmit={submitInvite} style={{ display: 'grid', gap: '12px' }}>
                            <label className="field">
                                <span>Email address</span>
                                <Input
                                    type="email"
                                    value={inviteForm.email}
                                    onChange={(event) =>
                                        setInviteForm((current) => ({ ...current, email: event.target.value }))
                                    }
                                    required
                                />
                            </label>
                            <label className="field">
                                <span>Assigned role</span>
                                <Select
                                    value={inviteForm.role}
                                    onChange={(event) =>
                                        setInviteForm((current) => ({ ...current, role: event.target.value }))
                                    }
                                >
                                    <option value="admin">Admin</option>
                                    <option value="finance">Finance</option>
                                    <option value="pastor">Pastor</option>
                                    <option value="staff">Staff</option>
                                    <option value="member">Member</option>
                                </Select>
                            </label>
                            <div style={{ display: 'flex', justifyContent: 'flex-end', gap: '10px' }}>
                                <Button type="button" variant="secondary" onClick={() => setShowInvite(false)}>
                                    Cancel
                                </Button>
                                <Button type="submit">
                                    <Mail /> Send invite
                                </Button>
                            </div>
                        </form>
                    </Card>
                </div>
            )}

            {editingPermsUser && (
                <div className="modal-backdrop">
                    <Card className="modal" style={{ width: 'min(90vw, 540px)' }}>
                        <div className="card-head">
                            <div>
                                <p className="eyebrow">GRANULAR GIVING PERMISSIONS</p>
                                <h3>{editingPermsUser.name}</h3>
                            </div>
                            <button type="button" className="btn btn-secondary" onClick={() => setEditingPermsUser(null)}>
                                Close
                            </button>
                        </div>
                        <p className="muted" style={{ fontSize: '0.84rem' }}>
                            Grant explicit Giving capabilities (such as named donor reconciliation or contribution verification) in addition to role defaults.
                        </p>
                        <form onSubmit={savePermissions} style={{ display: 'grid', gap: '10px' }}>
                            {availableGivingPermissions.map((perm) => (
                                <label key={perm} className="check" style={{ color: 'var(--text)', fontWeight: 600 }}>
                                    <input
                                        type="checkbox"
                                        checked={selectedPerms.includes(perm)}
                                        onChange={(e) => {
                                            if (e.target.checked) {
                                                setSelectedPerms((prev) => [...prev, perm]);
                                            } else {
                                                setSelectedPerms((prev) => prev.filter((p) => p !== perm));
                                            }
                                        }}
                                    />
                                    <span>{perm.replaceAll('_', ' ')}</span>
                                </label>
                            ))}
                            <div className="form-actions" style={{ marginTop: '12px' }}>
                                <Button type="button" variant="secondary" onClick={() => setEditingPermsUser(null)}>
                                    Cancel
                                </Button>
                                <Button type="submit">Save permissions</Button>
                            </div>
                        </form>
                    </Card>
                </div>
            )}
            </div>
        </AppLayout>
    );
}
