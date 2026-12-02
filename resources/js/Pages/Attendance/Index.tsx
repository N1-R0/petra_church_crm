import { Head, router, useForm } from "@inertiajs/react";
import {
  CalendarCheck,
  Copy,
  ExternalLink,
  Plus,
  QrCode as QrIcon,
  Users,
} from "lucide-react";
import QRCode from "qrcode";
import { useEffect, useState, type FormEvent } from "react";
import AppLayout from "@/Layouts/AppLayout";
import { Badge, Button, Card, Field, Input, date } from "@/Components/UI";
import type { Paginator } from "@/types";

type Session = {
  id: string;
  name: string;
  session_date: string;
  start_time: string;
  end_time: string;
  location: string;
  qr_token: string;
  status: string;
  attendance_records_count: number;
};

export default function Index({ sessions }: { sessions: Paginator<Session> }) {
  const form = useForm({
    name: "Sunday Morning Devotion",
    session_date: "",
    start_time: "08:00",
    end_time: "08:45",
    location: "Main Sanctuary",
  });
  const [creating, setCreating] = useState(false);

  const submit = (e: FormEvent) => {
    e.preventDefault();
    form.post("/attendance", {
      onSuccess: () => {
        setCreating(false);
        form.reset();
      },
    });
  };

  return (
    <AppLayout title="Attendance">
      <Head title="Attendance" />
      <div className="page-heading">
        <div>
          <p className="eyebrow">MORNING DEVOTION & SERVICES</p>
          <h2>Attendance sessions</h2>
          <p>
            Create a session, open its check-in link, and monitor participation.
          </p>
        </div>
        <Button onClick={() => setCreating(!creating)}>
          <Plus /> New session
        </Button>
      </div>
      {creating && (
        <Card>
          <form onSubmit={submit} className="inline-form">
            <Field label="Session name" error={form.errors.name}>
              <Input
                value={form.data.name}
                onChange={(e) => form.setData("name", e.target.value)}
                required
              />
            </Field>
            <Field label="Date" error={form.errors.session_date}>
              <Input
                type="date"
                value={form.data.session_date}
                onChange={(e) => form.setData("session_date", e.target.value)}
                required
              />
            </Field>
            <Field label="Starts" error={form.errors.start_time}>
              <Input
                type="time"
                value={form.data.start_time}
                onChange={(e) => form.setData("start_time", e.target.value)}
                required
              />
            </Field>
            <Field label="Ends" error={form.errors.end_time}>
              <Input
                type="time"
                value={form.data.end_time}
                onChange={(e) => form.setData("end_time", e.target.value)}
                required
              />
            </Field>
            <Field label="Location" error={form.errors.location}>
              <Input
                value={form.data.location}
                onChange={(e) => form.setData("location", e.target.value)}
                required
              />
            </Field>
            <Button type="submit" disabled={form.processing}>
              Create session
            </Button>
          </form>
        </Card>
      )}
      <div className="session-grid">
        {sessions.data.map((s) => (
          <SessionCard key={s.id} session={s} />
        ))}
      </div>
    </AppLayout>
  );
}

function SessionCard({ session: s }: { session: Session }) {
  const [qr, setQr] = useState("");
  const url = `${location.origin}/check-in/${s.qr_token}`;

  useEffect(() => {
    QRCode.toDataURL(url, {
      width: 220,
      margin: 1,
      color: { dark: "#0a0a0a", light: "#ffffff" },
    }).then(setQr);
  }, [url]);

  const statusTone =
    s.status === "open"
      ? "success"
      : s.status === "scheduled"
        ? "warning"
        : s.status === "cancelled"
          ? "danger"
          : "muted";

  return (
    <Card className="session-card">
      <div className="card-head">
        <div>
          <p className="eyebrow">{date(s.session_date)}</p>
          <h3>{s.name}</h3>
        </div>
        <Badge tone={statusTone}>{s.status}</Badge>
      </div>
      <div className="session-body">
        <div>
          {qr ? <img src={qr} alt={`QR code for ${s.name}`} /> : <QrIcon />}
          <small>Scan to check in</small>
        </div>
        <dl>
          <div>
            <dt>Time</dt>
            <dd>
              {s.start_time.slice(0, 5)}–{s.end_time.slice(0, 5)}
            </dd>
          </div>
          <div>
            <dt>Location</dt>
            <dd>{s.location}</dd>
          </div>
          <div>
            <dt>Check-ins</dt>
            <dd>
              <Users /> {s.attendance_records_count}
            </dd>
          </div>
        </dl>
      </div>
      <div className="session-actions">
        <Button
          variant="secondary"
          onClick={() => navigator.clipboard.writeText(url)}
        >
          <Copy /> Copy link
        </Button>
        <a
          className="btn btn-secondary"
          href={url}
          target="_blank"
          rel="noreferrer"
        >
          <ExternalLink /> Open
        </a>
        {s.status !== "open" && (
          <Button
            onClick={() =>
              router.patch(`/attendance/${s.id}/status`, { status: "open" })
            }
          >
            Open check-in
          </Button>
        )}
        {s.status === "open" && (
          <Button
            variant="danger"
            onClick={() =>
              router.patch(`/attendance/${s.id}/status`, { status: "closed" })
            }
          >
            Close
          </Button>
        )}
      </div>
    </Card>
  );
}
