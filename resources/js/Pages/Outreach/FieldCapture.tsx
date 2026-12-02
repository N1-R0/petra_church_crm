import "./FieldCapture.css";
import { FormEvent } from "react";
import { Head, Link, useForm, usePage } from "@inertiajs/react";
import {
  CalendarDays,
  CheckCircle2,
  ClipboardCheck,
  FileText,
  HeartHandshake,
  Mail,
  MapPin,
  MessageCircle,
  Phone,
  ShieldCheck,
  UserRound,
  Users,
} from "lucide-react";

import AppLayout from "@/Layouts/AppLayout";
import { Badge, FieldError, PageHeader } from "@/Components/UI";
import { PageProps } from "@/types";
import "./FieldCapture.css";

interface SessionSummary {
  id: string;
  title: string;
  location: string;
  outreach_date?: string | null;
  assigned_team_count: number;
  team_warning?: string | null;
}

interface Props {
  activeSession?: SessionSummary | null;
  sessions: SessionSummary[];
  collectorName: string;
}

export default function FieldCapture({
  activeSession,
  sessions,
  collectorName,
}: Props) {
  const { flash } = usePage<PageProps>().props;

  const form = useForm({
    outreach_session_id: activeSession?.id || sessions[0]?.id || "",
    full_name: "",
    phone: "",
    email: "",
    area: activeSession?.location || "",
    landmark: "",
    preferred_contact_method: "Phone / Call",
    follow_up_consent: "" as "" | "1" | "0",
    pastoral_contact_consent: "" as "" | "1" | "0",
    promotional_consent: "" as "" | "1" | "0",
    prayer_requested: false,
    support_needs: "",
    encounter_notes: "",
  });

  const selectedSession =
    sessions.find((session) => session.id === form.data.outreach_session_id) ||
    activeSession;

  const handleSubmit = (event: FormEvent) => {
    event.preventDefault();
    form.transform((data) => ({
      ...data,
      follow_up_consent:
        data.follow_up_consent === "1"
          ? true
          : data.follow_up_consent === "0"
            ? false
            : null,
      pastoral_contact_consent:
        data.pastoral_contact_consent === "1"
          ? true
          : data.pastoral_contact_consent === "0"
            ? false
            : null,
      promotional_consent:
        data.promotional_consent === "1"
          ? true
          : data.promotional_consent === "0"
            ? false
            : null,
    }));
    form.post("/outreach/field-capture", {
      preserveScroll: true,
      onSuccess: () =>
        form.reset(
          "full_name",
          "phone",
          "email",
          "landmark",
          "follow_up_consent",
          "pastoral_contact_consent",
          "promotional_consent",
          "prayer_requested",
          "support_needs",
          "encounter_notes",
        ),
    });
  };

  return (
    <AppLayout title="Field Capture">
      <Head title="Outreach · Field Capture" />

      <div className="field-capture-page">
        <PageHeader
          eyebrow="Evangelism & Outreach · Officer Field Mode"
          title="Conversational Field Capture"
          subtitle={`Logging Officer: ${collectorName}. Designed for two-person outreach teams (Officer 1: Engagement, Officer 2: Logging).`}
          actions={
            <Link
              href="/outreach/contacts"
              className="btn btn-secondary field-capture-header-action"
            >
              <Users aria-hidden="true" />
              View Contacts
            </Link>
          }
        />

        <div className="field-capture-layout">
          <main className="field-capture-main">
            {selectedSession && (
              <section
                className="field-capture-session"
                aria-labelledby="active-session-heading"
              >
                <div className="field-capture-session__icon" aria-hidden="true">
                  <CalendarDays />
                </div>
                <div className="field-capture-session__copy">
                  <p className="field-capture-kicker">
                    Active outreach session
                  </p>
                  <h2 id="active-session-heading">{selectedSession.title}</h2>
                  <div className="field-capture-session__meta">
                    <span>
                      <MapPin aria-hidden="true" />
                      {selectedSession.location}
                    </span>
                    {selectedSession.outreach_date && (
                      <span>
                        <CalendarDays aria-hidden="true" />
                        {selectedSession.outreach_date}
                      </span>
                    )}
                    <span>
                      <Users aria-hidden="true" />
                      {selectedSession.assigned_team_count} officer(s)
                    </span>
                  </div>
                </div>
                <div className="field-capture-session__status">
                  {selectedSession.team_warning ? (
                    <Badge tone="warning">{selectedSession.team_warning}</Badge>
                  ) : (
                    <Badge tone="success">
                      Recommended Team: 2+ officers ready
                    </Badge>
                  )}
                </div>
              </section>
            )}

            {flash?.success && (
              <div className="field-capture-alert" role="status">
                <CheckCircle2 aria-hidden="true" />
                <div>
                  <strong>Contact saved</strong>
                  <span>
                    {flash.success} — Ready to capture another contact below.
                  </span>
                </div>
              </div>
            )}

            <form onSubmit={handleSubmit} className="field-capture-form">
              <section
                className="field-capture-card"
                aria-labelledby="capture-context-heading"
              >
                <header className="field-capture-card__header">
                  <span className="field-capture-card__icon" aria-hidden="true">
                    <ClipboardCheck />
                  </span>
                  <div>
                    <p className="field-capture-kicker">Capture context</p>
                    <h2 id="capture-context-heading">Session and location</h2>
                    <p>
                      Connect this conversation to the correct outreach session
                      and meeting point.
                    </p>
                  </div>
                </header>

                <div className="field-capture-card__body">
                  <label className="field-capture-field field-capture-field--full">
                    <span>Outreach Session</span>
                    <select
                      value={form.data.outreach_session_id}
                      onChange={(event) =>
                        form.setData("outreach_session_id", event.target.value)
                      }
                    >
                      <option value="">Standalone / No Active Session</option>
                      {sessions.map((session) => (
                        <option key={session.id} value={session.id}>
                          {session.title} ({session.outreach_date})
                        </option>
                      ))}
                    </select>
                    <small>Select the event where this contact was met.</small>
                  </label>

                  <label className="field-capture-field">
                    <span>Area / Location *</span>
                    <div className="field-capture-input-wrap">
                      <MapPin aria-hidden="true" />
                      <input
                        type="text"
                        value={form.data.area}
                        onChange={(event) =>
                          form.setData("area", event.target.value)
                        }
                        required
                        autoComplete="address-level2"
                      />
                    </div>
                    <FieldError message={form.errors.area} />
                  </label>

                  <label className="field-capture-field">
                    <span>
                      Landmark <em>Optional</em>
                    </span>
                    <input
                      type="text"
                      value={form.data.landmark}
                      onChange={(event) =>
                        form.setData("landmark", event.target.value)
                      }
                      placeholder="Nearest landmark or meeting point"
                    />
                  </label>
                </div>
              </section>

              <section
                className="field-capture-card"
                aria-labelledby="contact-details-heading"
              >
                <header className="field-capture-card__header">
                  <span className="field-capture-card__icon" aria-hidden="true">
                    <UserRound />
                  </span>
                  <div>
                    <p className="field-capture-kicker">Contact details</p>
                    <h2 id="contact-details-heading">Who did the team meet?</h2>
                    <p>
                      Record only the details the contact is comfortable
                      sharing.
                    </p>
                  </div>
                </header>

                <div className="field-capture-card__body">
                  <label className="field-capture-field">
                    <span>Full Name</span>
                    <div className="field-capture-input-wrap">
                      <UserRound aria-hidden="true" />
                      <input
                        type="text"
                        value={form.data.full_name}
                        onChange={(event) =>
                          form.setData("full_name", event.target.value)
                        }
                        autoComplete="name"
                        placeholder="Contact's name"
                      />
                    </div>
                    <FieldError message={form.errors.full_name} />
                  </label>

                  <label className="field-capture-field">
                    <span>Phone Number</span>
                    <div className="field-capture-input-wrap">
                      <Phone aria-hidden="true" />
                      <input
                        type="tel"
                        value={form.data.phone}
                        onChange={(event) =>
                          form.setData("phone", event.target.value)
                        }
                        autoComplete="tel"
                        inputMode="tel"
                        placeholder="e.g. 0800 000 0000"
                      />
                    </div>
                    <FieldError message={form.errors.phone} />
                  </label>

                  <label className="field-capture-field">
                    <span>
                      Email <em>Optional</em>
                    </span>
                    <div className="field-capture-input-wrap">
                      <Mail aria-hidden="true" />
                      <input
                        type="email"
                        value={form.data.email}
                        onChange={(event) =>
                          form.setData("email", event.target.value)
                        }
                        autoComplete="email"
                        placeholder="name@example.com"
                      />
                    </div>
                    <FieldError message={form.errors.email} />
                  </label>

                  <label className="field-capture-field">
                    <span>Preferred Contact Method</span>
                    <select
                      value={form.data.preferred_contact_method}
                      onChange={(event) =>
                        form.setData(
                          "preferred_contact_method",
                          event.target.value,
                        )
                      }
                    >
                      <option value="Phone / Call">Phone / Call</option>
                      <option value="WhatsApp">WhatsApp</option>
                      <option value="Email">Email</option>
                    </select>
                  </label>
                </div>
              </section>

              <section
                className="field-capture-card field-capture-card--consent"
                aria-labelledby="consent-heading"
              >
                <header className="field-capture-card__header">
                  <span className="field-capture-card__icon" aria-hidden="true">
                    <ShieldCheck />
                  </span>
                  <div>
                    <p className="field-capture-kicker">
                      Explicit consent choices
                    </p>
                    <h2 id="consent-heading">Confirm before moving on</h2>
                    <p>
                      Ask each question separately and record the contact's
                      direct response.
                    </p>
                  </div>
                </header>

                <div className="field-capture-consent-grid">
                  <label className="field-capture-consent">
                    <span className="field-capture-consent__number">01</span>
                    <span className="field-capture-consent__copy">
                      <strong>Follow-up Consent *</strong>
                      <small>
                        Permission for the outreach team to make contact again.
                      </small>
                    </span>
                    <select
                      value={form.data.follow_up_consent}
                      onChange={(event) =>
                        form.setData(
                          "follow_up_consent",
                          event.target.value as "" | "1" | "0",
                        )
                      }
                      required
                    >
                      <option value="">— Select Yes or No —</option>
                      <option value="1">Yes — Follow-up consent granted</option>
                      <option value="0">No — Do not follow up</option>
                    </select>
                    <FieldError message={form.errors.follow_up_consent} />
                  </label>

                  <label className="field-capture-consent">
                    <span className="field-capture-consent__number">02</span>
                    <span className="field-capture-consent__copy">
                      <strong>Pastoral / Prayer Contact Consent *</strong>
                      <small>
                        Permission for an appropriate pastoral contact.
                      </small>
                    </span>
                    <select
                      value={form.data.pastoral_contact_consent}
                      onChange={(event) =>
                        form.setData(
                          "pastoral_contact_consent",
                          event.target.value as "" | "1" | "0",
                        )
                      }
                      required
                    >
                      <option value="">— Select Yes or No —</option>
                      <option value="1">
                        Yes — Pastoral contact consented
                      </option>
                      <option value="0">No — No pastoral contact</option>
                    </select>
                    <FieldError
                      message={form.errors.pastoral_contact_consent}
                    />
                  </label>

                  <label className="field-capture-consent">
                    <span className="field-capture-consent__number">03</span>
                    <span className="field-capture-consent__copy">
                      <strong>Promotional Programmes & Events Consent *</strong>
                      <small>
                        Permission to send church programme and event updates.
                      </small>
                    </span>
                    <select
                      value={form.data.promotional_consent}
                      onChange={(event) =>
                        form.setData(
                          "promotional_consent",
                          event.target.value as "" | "1" | "0",
                        )
                      }
                      required
                    >
                      <option value="">— Select Yes or No —</option>
                      <option value="1">
                        Yes — Send event & programme updates
                      </option>
                      <option value="0">No — No promotional messages</option>
                    </select>
                    <FieldError message={form.errors.promotional_consent} />
                  </label>
                </div>
              </section>

              <section
                className="field-capture-card"
                aria-labelledby="care-notes-heading"
              >
                <header className="field-capture-card__header">
                  <span className="field-capture-card__icon" aria-hidden="true">
                    <HeartHandshake />
                  </span>
                  <div>
                    <p className="field-capture-kicker">Care and context</p>
                    <h2 id="care-notes-heading">
                      Support needs and encounter notes
                    </h2>
                    <p>
                      Keep notes brief, respectful and limited to what is needed
                      for follow-up.
                    </p>
                  </div>
                </header>

                <div className="field-capture-card__body">
                  <label className="field-capture-prayer field-capture-field--full">
                    <input
                      type="checkbox"
                      checked={form.data.prayer_requested}
                      onChange={(event) =>
                        form.setData("prayer_requested", event.target.checked)
                      }
                    />
                    <span
                      className="field-capture-prayer__icon"
                      aria-hidden="true"
                    >
                      <HeartHandshake />
                    </span>
                    <span>
                      <strong>Prayer requested</strong>
                      <small>
                        Indicator only; use /connect for confidential prayer
                        details.
                      </small>
                    </span>
                  </label>

                  <label className="field-capture-field field-capture-field--full">
                    <span>
                      Support Needs <em>Optional</em>
                    </span>
                    <div className="field-capture-textarea-wrap">
                      <MessageCircle aria-hidden="true" />
                      <textarea
                        rows={3}
                        value={form.data.support_needs}
                        onChange={(event) =>
                          form.setData("support_needs", event.target.value)
                        }
                        placeholder="Practical support or follow-up needs shared by the contact"
                      />
                    </div>
                    <FieldError message={form.errors.support_needs} />
                  </label>

                  <label className="field-capture-field field-capture-field--full">
                    <span>
                      Encounter Notes <em>Optional</em>
                    </span>
                    <div className="field-capture-textarea-wrap">
                      <FileText aria-hidden="true" />
                      <textarea
                        rows={3}
                        value={form.data.encounter_notes}
                        onChange={(event) =>
                          form.setData("encounter_notes", event.target.value)
                        }
                        placeholder="Brief, factual notes to help the next officer continue the conversation"
                      />
                    </div>
                  </label>
                </div>
              </section>

              <div className="field-capture-submit-bar">
                <div>
                  <ShieldCheck aria-hidden="true" />
                  <p>
                    <strong>Privacy reminder</strong>
                    <span>
                      Review consent responses before saving this record.
                    </span>
                  </p>
                </div>
                <button
                  type="submit"
                  className="field-capture-submit"
                  disabled={form.processing}
                >
                  <ClipboardCheck aria-hidden="true" />
                  {form.processing
                    ? "Saving..."
                    : "Save Contact & Capture Another"}
                </button>
              </div>
            </form>
          </main>

          <aside
            className="field-capture-guide"
            aria-label="Field capture guidance"
          >
            <div className="field-capture-guide__card">
              <p className="field-capture-kicker">Field workflow</p>
              <h2>Keep the conversation human</h2>
              <ol>
                <li>
                  <span>1</span>
                  <div>
                    <strong>Listen first</strong>
                    <p>
                      Let the contact lead before asking for personal details.
                    </p>
                  </div>
                </li>
                <li>
                  <span>2</span>
                  <div>
                    <strong>Explain the purpose</strong>
                    <p>Say why each detail is useful and how it may be used.</p>
                  </div>
                </li>
                <li>
                  <span>3</span>
                  <div>
                    <strong>Record consent</strong>
                    <p>
                      Ask every consent question and accept “No” without
                      pressure.
                    </p>
                  </div>
                </li>
              </ol>
            </div>

            <div className="field-capture-guide__note">
              <ShieldCheck aria-hidden="true" />
              <div>
                <strong>Data minimisation</strong>
                <p>Only capture information needed for the agreed follow-up.</p>
              </div>
            </div>
          </aside>
        </div>
      </div>
    </AppLayout>
  );
}
