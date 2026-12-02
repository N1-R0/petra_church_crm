import { Head, router, useForm } from '@inertiajs/react';
import { ChevronLeft, ChevronRight, MessageSquare, Plus } from 'lucide-react';
import { useState, type FormEvent } from 'react';
import AppLayout from '@/Layouts/AppLayout';
import { Badge, Button, Card, Empty, Field, Input, Select, Textarea, date } from '@/Components/UI';
import type { Paginator } from '@/types';

type CommunicationRow = {
    id: string;
    member_id: string;
    type: string;
    direction: string;
    subject: string;
    message: string;
    summary?: string;
    status: string;
    sent_at?: string;
    member?: {
        id: string;
        first_name: string;
        last_name: string;
        email?: string;
    } | null;
};

type MemberOption = {
    id: string;
    full_name: string;
    email?: string;
};

export default function Index({
    communications,
    members,
}: {
    communications: Paginator<CommunicationRow>;
    members: MemberOption[];
}) {
    const [creating, setCreating] = useState(false);
    const form = useForm({
        member_id: members[0]?.id ?? '',
        type: 'email',
        direction: 'outbound',
        subject: '',
        message: '',
        status: 'sent',
    });

    const submit = (e: FormEvent) => {
        e.preventDefault();
        form.post('/communications', {
            onSuccess: () => {
                setCreating(false);
                form.reset('subject', 'message');
            },
        });
    };

    return (
        <AppLayout title="Communications">
            <Head title="Communications" />
            <div className="page-heading">
                <div>
                    <p className="eyebrow">CHURCH MANAGEMENT</p>
                    <h2>Communications</h2>
                    <p>Track ministry outreach, pastoral touchpoints, and member correspondence across Petra Church CRM.</p>
                </div>
                <Button onClick={() => setCreating(!creating)}>
                    <Plus /> Log communication
                </Button>
            </div>

            {creating && (
                <Card style={{ marginBottom: '20px' }}>
                    <div className="card-head">
                        <h3>Record member communication</h3>
                    </div>
                    <form onSubmit={submit} className="member-form">
                        <div className="form-grid">
                            <Field label="Member" error={form.errors.member_id}>
                                <Select
                                    value={form.data.member_id}
                                    onChange={(e) => form.setData('member_id', e.target.value)}
                                    required
                                >
                                    <option value="">Select member...</option>
                                    {members.map((m) => (
                                        <option key={m.id} value={m.id}>
                                            {m.full_name} {m.email ? `(${m.email})` : ''}
                                        </option>
                                    ))}
                                </Select>
                            </Field>
                            <Field label="Channel" error={form.errors.type}>
                                <Select value={form.data.type} onChange={(e) => form.setData('type', e.target.value)}>
                                    <option value="email">Email</option>
                                    <option value="phone">Phone Call</option>
                                    <option value="sms">SMS</option>
                                    <option value="in_person">In Person</option>
                                </Select>
                            </Field>
                            <Field label="Direction" error={form.errors.direction}>
                                <Select
                                    value={form.data.direction}
                                    onChange={(e) => form.setData('direction', e.target.value)}
                                >
                                    <option value="outbound">Outbound</option>
                                    <option value="inbound">Inbound</option>
                                </Select>
                            </Field>
                            <Field label="Delivery Status" error={form.errors.status}>
                                <Select value={form.data.status} onChange={(e) => form.setData('status', e.target.value)}>
                                    <option value="sent">Sent</option>
                                    <option value="delivered">Delivered</option>
                                    <option value="draft">Draft</option>
                                    <option value="failed">Failed</option>
                                </Select>
                            </Field>
                        </div>
                        <Field label="Subject" error={form.errors.subject}>
                            <Input
                                value={form.data.subject}
                                onChange={(e) => form.setData('subject', e.target.value)}
                                required
                            />
                        </Field>
                        <Field label="Message / Summary" error={form.errors.message}>
                            <Textarea
                                rows={3}
                                value={form.data.message}
                                onChange={(e) => form.setData('message', e.target.value)}
                                required
                            />
                        </Field>
                        <div className="form-actions">
                            <Button type="button" variant="secondary" onClick={() => setCreating(false)}>
                                Cancel
                            </Button>
                            <Button type="submit" disabled={form.processing}>
                                Save communication
                            </Button>
                        </div>
                    </form>
                </Card>
            )}

            <Card className="table-card">
                {communications.data.length ? (
                    <>
                        <div className="table-wrap">
                            <table>
                                <thead>
                                    <tr>
                                        <th>Member</th>
                                        <th>Channel</th>
                                        <th>Subject & Summary</th>
                                        <th>Direction</th>
                                        <th>Status</th>
                                        <th>Date</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    {communications.data.map((row) => (
                                        <tr key={row.id}>
                                            <td>
                                                <strong>
                                                    {row.member
                                                        ? `${row.member.first_name} ${row.member.last_name}`
                                                        : 'Church Member'}
                                                </strong>
                                            </td>
                                            <td>
                                                <Badge tone="muted">{row.type}</Badge>
                                            </td>
                                            <td>
                                                <strong>{row.subject}</strong>
                                                <div className="muted" style={{ fontSize: '0.78rem' }}>
                                                    {row.summary || row.message}
                                                </div>
                                            </td>
                                            <td>{row.direction}</td>
                                            <td>
                                                <Badge tone={row.status === 'delivered' || row.status === 'sent' ? 'success' : 'muted'}>
                                                    {row.status}
                                                </Badge>
                                            </td>
                                            <td>{date(row.sent_at)}</td>
                                        </tr>
                                    ))}
                                </tbody>
                            </table>
                        </div>
                        <div className="pagination">
                            <span>
                                Showing {communications.from}–{communications.to} of {communications.total}
                            </span>
                            <div>
                                <button
                                    disabled={communications.current_page === 1}
                                    onClick={() => router.get(communications.links[0].url!)}
                                >
                                    <ChevronLeft />
                                </button>
                                <span>
                                    Page {communications.current_page} of {communications.last_page}
                                </span>
                                <button
                                    disabled={communications.current_page === communications.last_page}
                                    onClick={() => router.get(communications.links.at(-1)!.url!)}
                                >
                                    <ChevronRight />
                                </button>
                            </div>
                        </div>
                    </>
                ) : (
                    <Empty title="No communications logged" detail="Record outreach and member touchpoints here." />
                )}
            </Card>
        </AppLayout>
    );
}
