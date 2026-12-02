import { Head, Link } from "@inertiajs/react";
import { ArrowLeft, Clock, MapPin, Users } from "lucide-react";
import AppLayout from "@/Layouts/AppLayout";
import { Badge, Card, date } from "@/Components/UI";

type AttendanceRecord = {
  id: string;
  name: string;
  email?: string | null;
  attendee_type: string;
  status: string;
  check_in_time?: string | null;
  check_in_method: string;
};

type Session = {
  id: string;
  name: string;
  session_date: string;
  start_time: string;
  end_time: string;
  location: string;
  status: string;
  closed_at?: string | null;
  records: AttendanceRecord[];
};

export default function Show({ session }: { session: Session }) {
  const firstTimeCount = session.records.filter(
    (record) => record.attendee_type === "first_time",
  ).length;
  const existingMemberCount = session.records.filter(
    (record) => record.attendee_type === "member",
  ).length;

  return (
    <AppLayout title="Attendance register">
      <Head title={`${session.name} · Attendance`} />
      <div className="page-heading">
        <div>
          <p className="eyebrow">SECURE ATTENDANCE REGISTER</p>
          <h2>{session.name}</h2>
          <p>
            {date(session.session_date)} · {session.start_time.slice(0, 5)}–
            {session.end_time.slice(0, 5)} · {session.location}
          </p>
        </div>
        <Link className="btn btn-secondary" href="/attendance">
          <ArrowLeft /> Back to sessions
        </Link>
      </div>

      <div className="metric-grid">
        <Card>
          <span>Total attendance</span>
          <strong>{session.records.length}</strong>
          <Users />
        </Card>
        <Card>
          <span>Existing members</span>
          <strong>{existingMemberCount}</strong>
          <Users />
        </Card>
        <Card>
          <span>First-time attendees</span>
          <strong>{firstTimeCount}</strong>
          <Users />
        </Card>
        <Card>
          <span>Session status</span>
          <strong>{session.status}</strong>
          <Clock />
        </Card>
      </div>

      <Card>
        <div className="card-head">
          <div>
            <h3>Attendance records</h3>
            <p><MapPin /> {session.location}</p>
          </div>
          <Badge tone={session.status === "closed" ? "muted" : "success"}>
            {session.status}
          </Badge>
        </div>
        <div className="table-wrap">
          <table>
            <thead>
              <tr>
                <th>Name</th>
                <th>Type</th>
                <th>Method</th>
                <th>Checked in</th>
                <th>Status</th>
              </tr>
            </thead>
            <tbody>
              {session.records.map((record) => (
                <tr key={record.id}>
                  <td>
                    <strong>{record.name}</strong>
                    {record.email && <small>{record.email}</small>}
                  </td>
                  <td>{record.attendee_type.replaceAll("_", " ")}</td>
                  <td>{record.check_in_method.replaceAll("_", " ")}</td>
                  <td>
                    {record.check_in_time
                      ? new Date(record.check_in_time).toLocaleTimeString([], {
                          hour: "2-digit",
                          minute: "2-digit",
                        })
                      : "—"}
                  </td>
                  <td>{record.status}</td>
                </tr>
              ))}
              {session.records.length === 0 && (
                <tr>
                  <td colSpan={5}>No attendance records were captured.</td>
                </tr>
              )}
            </tbody>
          </table>
        </div>
      </Card>
    </AppLayout>
  );
}
