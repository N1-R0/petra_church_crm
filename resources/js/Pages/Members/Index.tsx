import { Head, Link, router } from '@inertiajs/react';
import { ChevronLeft, ChevronRight, MoreHorizontal, Plus, Search, SlidersHorizontal, Users } from 'lucide-react';
import { useState } from 'react';
import AppLayout from '@/Layouts/AppLayout';
import { Badge, Card, date } from '@/Components/UI';
import type { Member, Paginator } from '@/types';
import '../PetraWorkspace.css';

type Props = {
    members: Paginator<Member>;
    filters: Record<string, string>;
};

export default function Index({ members, filters }: Props) {
    const [search, setSearch] = useState(filters.search ?? '');
    const apply = (extra: Record<string, string> = {}) =>
        router.get('/members', { ...filters, search, ...extra }, { preserveState: true, replace: true });

    return (
        <AppLayout title="Members">
            <Head title="Members" />
            <div className="petra-workspace member-directory-workspace">
                <div className="page-heading">
                    <div>
                        <p className="eyebrow">People directory</p>
                        <h2>Members</h2>
                        <p>Manage trusted member profiles, contact details, church units, branches, and ministry participation.</p>
                    </div>
                    <div className="action-row">
                        <div className="directory-summary" aria-label={`${members.total} members`}>
                            <strong>{members.total}</strong>
                            <span>member{members.total === 1 ? '' : 's'} in directory</span>
                        </div>
                        <Link href="/members/create" className="btn btn-primary"><Plus /> Add member</Link>
                    </div>
                </div>

                <Card className="filters">
                    <div className="search-input">
                        <Search />
                        <input
                            value={search}
                            onChange={(event) => setSearch(event.target.value)}
                            onKeyDown={(event) => event.key === 'Enter' && apply()}
                            placeholder="Search by name, email, or phone"
                            aria-label="Search members"
                        />
                    </div>
                    <select value={filters.status ?? ''} onChange={(event) => apply({ status: event.target.value })} aria-label="Filter by status">
                        <option value="">All statuses</option>
                        <option value="active">Active</option>
                        <option value="new">New</option>
                        <option value="inactive">Inactive</option>
                    </select>
                    <select value={filters.gender ?? ''} onChange={(event) => apply({ gender: event.target.value })} aria-label="Filter by gender">
                        <option value="">All genders</option>
                        <option value="female">Female</option>
                        <option value="male">Male</option>
                        <option value="non_binary">Non-binary</option>
                        <option value="prefer_not_to_say">Prefer not to say</option>
                    </select>
                    <button type="button" className="btn btn-secondary" onClick={() => apply()}><SlidersHorizontal /> Apply filters</button>
                </Card>

                <Card className="table-card">
                    {members.data.length ? (
                        <>
                            <div className="directory-table-header">
                                <div>
                                    <p className="eyebrow">Directory results</p>
                                    <h3>Member records</h3>
                                </div>
                                <span className="muted-line">Showing {members.from}–{members.to} of {members.total}</span>
                            </div>
                            <div className="table-wrap">
                                <table>
                                    <thead><tr><th>Member</th><th>Phone</th><th>Status</th><th>Ministry</th><th>Joined</th><th aria-label="Actions" /></tr></thead>
                                    <tbody>
                                        {members.data.map((member) => (
                                            <tr key={member.id}>
                                                <td>
                                                    <Link className="member-cell" href={`/members/${member.id}`}>
                                                        <span className="avatar">
                                                            {(member.photo_url ?? member.passport_photo)
                                                                ? <img src={(member.photo_url ?? member.passport_photo)!} alt={member.full_name} />
                                                                : member.initials}
                                                        </span>
                                                        <span><strong>{member.full_name}</strong><small>{member.email || 'No email'}</small></span>
                                                    </Link>
                                                </td>
                                                <td>{member.phone || '—'}</td>
                                                <td><Badge tone={member.status === 'active' ? 'success' : member.status === 'new' ? 'warning' : 'muted'}>{member.status}</Badge></td>
                                                <td>{member.ministry_groups?.map((group) => group.name).join(', ') || '—'}</td>
                                                <td>{date(member.join_date)}</td>
                                                <td><Link className="row-action" aria-label={`View ${member.full_name}`} href={`/members/${member.id}`}><MoreHorizontal /></Link></td>
                                            </tr>
                                        ))}
                                    </tbody>
                                </table>
                            </div>

                            <div className="mobile-member-list">
                                {members.data.map((member) => (
                                    <Link href={`/members/${member.id}`} className="mobile-member-card" key={member.id}>
                                        <div className="list-row">
                                            <div className="member-cell">
                                                <span className="avatar">
                                                    {(member.photo_url ?? member.passport_photo)
                                                        ? <img src={(member.photo_url ?? member.passport_photo)!} alt={member.full_name} />
                                                        : member.initials}
                                                </span>
                                                <span><strong>{member.full_name}</strong><small>{member.email || member.phone || 'No contact details'}</small></span>
                                            </div>
                                            <Badge tone={member.status === 'active' ? 'success' : member.status === 'new' ? 'warning' : 'muted'}>{member.status}</Badge>
                                        </div>
                                        <div className="list-row">
                                            <span>{member.ministry_groups?.map((group) => group.name).join(', ') || 'No ministry assigned'}</span>
                                            <small>Joined {date(member.join_date)}</small>
                                        </div>
                                    </Link>
                                ))}
                            </div>

                            <div className="pagination">
                                <span>Showing {members.from}–{members.to} of {members.total}</span>
                                <div>
                                    <button type="button" aria-label="Previous page" disabled={members.current_page === 1} onClick={() => router.get(members.links[0].url!)}><ChevronLeft /></button>
                                    <span>Page {members.current_page} of {members.last_page}</span>
                                    <button type="button" aria-label="Next page" disabled={members.current_page === members.last_page} onClick={() => router.get(members.links.at(-1)!.url!)}><ChevronRight /></button>
                                </div>
                            </div>
                        </>
                    ) : (
                        <div className="empty"><Users /><strong>No members found</strong><p>Adjust your filters or add a member profile.</p></div>
                    )}
                </Card>
            </div>
        </AppLayout>
    );
}
