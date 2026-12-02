import "./OutreachIndex.css";
import { useEffect, useMemo, useState } from "react";
import type { FormEvent, ReactNode } from "react";
import { Link, router, useForm } from "@inertiajs/react";
import {
  AlertTriangle,
  BarChart3,
  Ban,
  CalendarDays,
  Check,
  CheckCircle2,
  ClipboardCheck,
  Clock3,
  Copy,
  ExternalLink,
  HeartHandshake,
  LockKeyhole,
  Mail,
  MapPin,
  Megaphone,
  MessageCircle,
  MoreHorizontal,
  Phone,
  Plus,
  Search,
  Send,
  ShieldCheck,
  Target,
  UserCheck,
  Users,
  X,
} from "lucide-react";

import AppLayout from "@/Layouts/AppLayout";
import { Badge, FieldError, PageHeader } from "@/Components/UI";

interface EncounterItem {
  id: string;
  location: string;
  landmark?: string | null;
  session_title?: string | null;
  encountered_at: string;
  follow_up_required: boolean;
  prayer_requested: boolean;
}

interface OutreachContactItem {
  id: string;
  full_name: string;
  phone?: string | null;
  email?: string | null;
  area: string;
  landmark?: string | null;
  preferred_contact_method?: string | null;
  support_needs?: string | null;
  follow_up_consent: boolean;
  promotional_consent: boolean;
  pastoral_contact_consent: boolean;
  do_not_contact: boolean;
  status: string;
  possible_match_flag: boolean;
  possible_match_contact_id?: string | null;
  possible_match_member_id?: string | null;
  linked_member_id?: string | null;
  linked_member_name?: string | null;
  assigned_to?: number | null;
  assigned_user_name?: string | null;
  next_follow_up_at?: string | null;
  last_contacted_at?: string | null;
  encounters_count: number;
  encounters: EncounterItem[];
}

interface OutreachSessionItem {
  id: string;
  title: string;
  description?: string | null;
  outreach_date: string;
  start_time?: string | null;
  end_time?: string | null;
  location: string;
  contact_target?: number | null;
  volunteer_target?: number | null;
  status: string;
  is_default_public: boolean;
  encounters_count: number;
}

interface FollowUpItem {
  id: string;
  outreach_contact_id: string;
  contact_name: string;
  contact_phone?: string | null;
  contact_email?: string | null;
  contact_area?: string | null;
  contact_status?: string | null;
  assigned_to?: number | null;
  assigned_to_name?: string | null;
  due_at?: string | null;
  follow_up_method?: string | null;
  outcome?: string | null;
  status: string;
  notes?: string | null;
  is_overdue: boolean;
  is_due_today: boolean;
  completed_at?: string | null;
}

interface PrayerRequestItem {
  id: string;
  requester_name: string;
  area?: string | null;
  request_text: string;
  status: string;
  restricted: boolean;
  assigned_to?: number | null;
  assigned_user_name?: string | null;
  created_at: string;
  resolved_at?: string | null;
}

type OutreachTab =
  | "dashboard"
  | "contacts"
  | "followups"
  | "sessions"
  | "prayers"
  | "broadcast";

type BadgeTone =
  | "neutral"
  | "warning"
  | "muted"
  | "success"
  | "info"
  | "danger";

interface Props {
  initialTab?: OutreachTab;
  publicOutreachUrl?: string;
  currentUserId?: number;
  metrics: {
    sessionsThisMonth: number;
    contactsReached: number;
    newUniqueContacts: number;
    followUpsRequired: number;
    followUpsCompleted: number;
    overdueFollowUps: number;
    visitedPetra: number;
    connected: number;
    convertedToMember: number;
  };
  funnel: { stage: string; count: number }[];
  contactsByArea: { area: string; count: number }[];
  sessions: OutreachSessionItem[];
  contacts: OutreachContactItem[];
  followUps: FollowUpItem[];
  canAccessPrayers: boolean;
  prayerRequests: PrayerRequestItem[];
  eligiblePromotionalCount: number;
  assignableUsers: { id: number; name: string; role: string }[];
  contactStatuses: string[];
  sessionStatuses: string[];
  filters: { status: string; area: string; search: string };
}

interface ModalProps {
  children: ReactNode;
  labelledBy: string;
  onClose: () => void;
  size?: "small" | "medium" | "large";
  alert?: boolean;
}

const formatDate = (value?: string | null) => {
  if (!value) return "Not set";

  return new Intl.DateTimeFormat("en-NG", {
    day: "numeric",
    month: "short",
    year: "numeric",
  }).format(new Date(value));
};

const getInitials = (name: string) =>
  name
    .split(" ")
    .filter(Boolean)
    .map((part) => part[0])
    .join("")
    .slice(0, 2)
    .toUpperCase();

const getWhatsAppUrl = (phone?: string | null) => {
  if (!phone) return "#";

  const normalizedPhone = phone.replace(/\D/g, "");
  const internationalPhone = normalizedPhone.startsWith("0")
    ? `234${normalizedPhone.slice(1)}`
    : normalizedPhone;

  return `https://wa.me/${internationalPhone}`;
};

const sessionTone = (status: string): BadgeTone => {
  if (status === "Active") return "success";
  if (status === "Completed") return "info";
  if (status === "Cancelled") return "danger";
  return "neutral";
};

const contactTone = (contact: OutreachContactItem): BadgeTone => {
  if (contact.status === "Converted to Member") return "success";
  if (contact.do_not_contact || contact.status === "Do Not Contact")
    return "danger";
  return "info";
};

function Modal({
  children,
  labelledBy,
  onClose,
  size = "medium",
  alert = false,
}: ModalProps) {
  useEffect(() => {
    const closeOnEscape = (event: KeyboardEvent) => {
      if (event.key === "Escape") onClose();
    };

    const previousOverflow = document.body.style.overflow;
    document.body.style.overflow = "hidden";
    window.addEventListener("keydown", closeOnEscape);

    return () => {
      document.body.style.overflow = previousOverflow;
      window.removeEventListener("keydown", closeOnEscape);
    };
  }, [onClose]);

  return (
    <div
      className="outreach-modal-backdrop"
      role={alert ? "alertdialog" : "dialog"}
      aria-modal="true"
      aria-labelledby={labelledBy}
      onMouseDown={(event) => {
        if (event.target === event.currentTarget) onClose();
      }}
    >
      <div className={`outreach-modal outreach-modal--${size}`}>
        <button
          type="button"
          className="outreach-modal__close"
          onClick={onClose}
          aria-label="Close dialog"
        >
          <X aria-hidden="true" />
        </button>
        {children}
      </div>
    </div>
  );
}

export default function OutreachIndex({
  initialTab = "dashboard",
  publicOutreachUrl,
  currentUserId,
  metrics,
  funnel,
  contactsByArea,
  sessions,
  contacts,
  followUps,
  canAccessPrayers,
  prayerRequests,
  eligiblePromotionalCount,
  assignableUsers,
  contactStatuses,
  sessionStatuses,
  filters,
}: Props) {
  const [activeTab, setActiveTab] = useState<OutreachTab>(initialTab);
  const [onlyMyFollowUps, setOnlyMyFollowUps] = useState(true);
  const [copiedLink, setCopiedLink] = useState(false);
  const [showSessionModal, setShowSessionModal] = useState(false);
  const [encounterTarget, setEncounterTarget] =
    useState<OutreachContactItem | null>(null);
  const [assignTarget, setAssignTarget] = useState<OutreachContactItem | null>(
    null,
  );
  const [convertTarget, setConvertTarget] =
    useState<OutreachContactItem | null>(null);
  const [confirmDoNotContact, setConfirmDoNotContact] =
    useState<OutreachContactItem | null>(null);
  const [contactSearch, setContactSearch] = useState(filters.search || "");
  const [contactStatus, setContactStatus] = useState(filters.status || "");
  const [contactArea, setContactArea] = useState(filters.area || "");

  useEffect(() => setActiveTab(initialTab), [initialTab]);

  const resolvedPublicUrl =
    publicOutreachUrl ||
    (typeof window !== "undefined"
      ? `${window.location.origin}/outreach`
      : "/outreach");

  const sessionForm = useForm({
    title: "",
    description: "",
    outreach_date: new Date().toISOString().slice(0, 10),
    start_time: "09:00",
    end_time: "13:00",
    location: "Ogba",
    contact_target: "50",
    volunteer_target: "15",
    status: "Active",
    is_default_public: true,
  });

  const encounterForm = useForm({
    outreach_session_id: sessions[0]?.id || "",
    location: "",
    landmark: "",
    notes: "",
    follow_up_required: true,
    prayer_requested: false,
    encountered_at: new Date().toISOString().slice(0, 10),
  });

  const assignForm = useForm({
    assigned_to: assignableUsers[0]?.id ? String(assignableUsers[0].id) : "",
    due_at: new Date(Date.now() + 86_400_000).toISOString().slice(0, 10),
    follow_up_method: "Call",
    notes: "",
  });

  const convertForm = useForm({ confirmed: false, existing_member_id: "" });
  const campaignForm = useForm({ subject: "", message: "" });

  const copyPublicLink = async () => {
    try {
      if (navigator.clipboard) {
        await navigator.clipboard.writeText(resolvedPublicUrl);
      } else {
        const textArea = document.createElement("textarea");
        textArea.value = resolvedPublicUrl;
        textArea.style.position = "fixed";
        textArea.style.opacity = "0";
        document.body.appendChild(textArea);
        textArea.select();
        document.execCommand("copy");
        document.body.removeChild(textArea);
      }

      setCopiedLink(true);
      window.setTimeout(() => setCopiedLink(false), 2500);
    } catch {
      setCopiedLink(false);
    }
  };

  const submitSession = (event: FormEvent) => {
    event.preventDefault();
    sessionForm.post("/outreach/sessions", {
      preserveScroll: true,
      onSuccess: () => {
        setShowSessionModal(false);
        sessionForm.reset();
      },
    });
  };

  const duplicateSession = (id: string) => {
    router.post(
      `/outreach/sessions/${id}/duplicate`,
      {},
      { preserveScroll: true },
    );
  };

  const updateSessionStatus = (
    id: string,
    status: string,
    isDefaultPublic?: boolean,
  ) => {
    router.patch(
      `/outreach/sessions/${id}`,
      {
        status,
        ...(isDefaultPublic !== undefined
          ? { is_default_public: isDefaultPublic }
          : {}),
      },
      { preserveScroll: true },
    );
  };

  const submitEncounter = (event: FormEvent) => {
    event.preventDefault();
    if (!encounterTarget) return;

    encounterForm.post(`/outreach/contacts/${encounterTarget.id}/encounters`, {
      preserveScroll: true,
      onSuccess: () => {
        setEncounterTarget(null);
        encounterForm.reset();
      },
    });
  };

  const submitAssign = (event: FormEvent) => {
    event.preventDefault();
    if (!assignTarget) return;

    assignForm.post(`/outreach/contacts/${assignTarget.id}/assign`, {
      preserveScroll: true,
      onSuccess: () => {
        setAssignTarget(null);
        assignForm.reset();
      },
    });
  };

  const quickUpdateStatus = (contactId: string, status: string) => {
    router.post(
      `/outreach/contacts/${contactId}/status`,
      { status },
      { preserveScroll: true },
    );
  };

  const submitConvert = (event: FormEvent) => {
    event.preventDefault();
    if (!convertTarget) return;

    convertForm.post(`/outreach/contacts/${convertTarget.id}/convert`, {
      preserveScroll: true,
      onSuccess: () => {
        setConvertTarget(null);
        convertForm.reset();
      },
    });
  };

  const linkPossibleMatch = (contact: OutreachContactItem) => {
    if (contact.possible_match_contact_id) {
      router.post(
        `/outreach/contacts/${contact.id}/link`,
        { target_contact_id: contact.possible_match_contact_id },
        { preserveScroll: true },
      );
      return;
    }

    if (contact.possible_match_member_id) {
      router.post(
        `/outreach/contacts/${contact.id}/link`,
        { target_member_id: contact.possible_match_member_id },
        { preserveScroll: true },
      );
    }
  };

  const dismissPossibleMatch = (contactId: string) => {
    router.post(
      `/outreach/contacts/${contactId}/link`,
      { dismiss_match: true },
      { preserveScroll: true },
    );
  };

  const submitCampaign = (event: FormEvent) => {
    event.preventDefault();
    campaignForm.post("/outreach/campaigns", {
      preserveScroll: true,
      onSuccess: () => campaignForm.reset(),
    });
  };

  const applyDoNotContact = () => {
    if (!confirmDoNotContact) return;
    quickUpdateStatus(confirmDoNotContact.id, "Do Not Contact");
    setConfirmDoNotContact(null);
  };

  const scopedFollowUps =
    onlyMyFollowUps && currentUserId
      ? followUps.filter((followUp) => followUp.assigned_to === currentUserId)
      : followUps;

  const dueTodayFollowUps = scopedFollowUps.filter((item) => item.is_due_today);
  const overdueFollowUps = scopedFollowUps.filter((item) => item.is_overdue);
  const upcomingFollowUps = scopedFollowUps.filter(
    (item) =>
      !item.is_due_today && !item.is_overdue && item.status !== "Completed",
  );
  const completedFollowUps = scopedFollowUps.filter(
    (item) => item.status === "Completed",
  );

  const contactAreas = useMemo(
    () => Array.from(new Set(contacts.map((contact) => contact.area))).sort(),
    [contacts],
  );

  const filteredContacts = useMemo(() => {
    const query = contactSearch.trim().toLowerCase();

    return contacts.filter((contact) => {
      const matchesSearch =
        !query ||
        [
          contact.full_name,
          contact.phone,
          contact.email,
          contact.area,
          contact.landmark,
        ]
          .filter(Boolean)
          .some((value) => String(value).toLowerCase().includes(query));
      const matchesStatus = !contactStatus || contact.status === contactStatus;
      const matchesArea = !contactArea || contact.area === contactArea;
      return matchesSearch && matchesStatus && matchesArea;
    });
  }, [contactArea, contactSearch, contactStatus, contacts]);

  const navigationItems = useMemo(
    () => [
      {
        key: "dashboard" as const,
        label: "Overview",
        description: "Performance and public link",
        icon: BarChart3,
        count: null,
      },
      {
        key: "contacts" as const,
        label: "Contacts",
        description: "People and encounters",
        icon: Users,
        count: contacts.length,
      },
      {
        key: "followups" as const,
        label: "Follow-ups",
        description: "Assignments and outcomes",
        icon: ClipboardCheck,
        count: followUps.length,
      },
      {
        key: "sessions" as const,
        label: "Sessions",
        description: "Scheduled outreach",
        icon: CalendarDays,
        count: sessions.length,
      },
      ...(canAccessPrayers
        ? [
            {
              key: "prayers" as const,
              label: "Prayer requests",
              description: "Restricted pastoral support",
              icon: HeartHandshake,
              count: prayerRequests.length,
            },
          ]
        : []),
      {
        key: "broadcast" as const,
        label: "Broadcast",
        description: "Consented contacts only",
        icon: Megaphone,
        count: eligiblePromotionalCount,
      },
    ],
    [
      canAccessPrayers,
      contacts.length,
      eligiblePromotionalCount,
      followUps.length,
      prayerRequests.length,
      sessions.length,
    ],
  );

  const renderFollowUpActions = (followUp: FollowUpItem) => (
    <div className="outreach-inline-actions outreach-inline-actions--wrap">
      {followUp.contact_phone && (
        <>
          <a
            href={`tel:${followUp.contact_phone}`}
            className="outreach-button outreach-button--secondary outreach-button--small"
          >
            <Phone aria-hidden="true" /> Call
          </a>
          <a
            href={getWhatsAppUrl(followUp.contact_phone)}
            target="_blank"
            rel="noreferrer"
            className="outreach-button outreach-button--secondary outreach-button--small"
          >
            <MessageCircle aria-hidden="true" /> WhatsApp
          </a>
        </>
      )}
      {followUp.contact_email && (
        <a
          href={`mailto:${followUp.contact_email}`}
          className="outreach-button outreach-button--secondary outreach-button--small"
        >
          <Mail aria-hidden="true" /> Email
        </a>
      )}
      <button
        type="button"
        className="outreach-button outreach-button--secondary outreach-button--small"
        onClick={() =>
          quickUpdateStatus(followUp.outreach_contact_id, "Contacted")
        }
      >
        Mark contacted
      </button>
      <button
        type="button"
        className="outreach-button outreach-button--secondary outreach-button--small"
        onClick={() =>
          quickUpdateStatus(followUp.outreach_contact_id, "Visited Petra")
        }
      >
        Mark visited
      </button>
      <button
        type="button"
        className="outreach-button outreach-button--primary outreach-button--small"
        onClick={() =>
          quickUpdateStatus(followUp.outreach_contact_id, "Connected")
        }
      >
        Mark connected
      </button>
    </div>
  );

  return (
    <AppLayout title="Evangelism & Outreach">
      <div className="outreach-page">
        <PageHeader
          eyebrow="Evangelism, connection and follow-up"
          title="Outreach Hub"
          subtitle="Capture outreach encounters, coordinate thoughtful follow-up and guide every contact towards meaningful connection with Petra."
          actions={
            <div className="outreach-inline-actions">
              <a
                href="/outreach"
                target="_blank"
                rel="noreferrer"
                className="outreach-button outreach-button--secondary"
              >
                <ExternalLink aria-hidden="true" /> Public form
              </a>
              <button
                type="button"
                className="outreach-button outreach-button--primary"
                onClick={() => setShowSessionModal(true)}
              >
                <Plus aria-hidden="true" /> New session
              </button>
            </div>
          }
        />

        <nav className="outreach-tabs" aria-label="Outreach sections">
          <div className="outreach-tabs__track">
            {navigationItems.map((item) => {
              const Icon = item.icon;
              const selected = activeTab === item.key;

              return (
                <button
                  key={item.key}
                  type="button"
                  className={`outreach-tab ${selected ? "is-active" : ""}`}
                  onClick={() => setActiveTab(item.key)}
                  aria-current={selected ? "page" : undefined}
                >
                  <span className="outreach-tab__icon">
                    <Icon aria-hidden="true" />
                  </span>
                  <span className="outreach-tab__copy">
                    <strong>{item.label}</strong>
                    <small>{item.description}</small>
                  </span>
                  {item.count !== null && (
                    <span className="outreach-tab__count">{item.count}</span>
                  )}
                </button>
              );
            })}
          </div>
        </nav>

        <main className="outreach-content">
          {activeTab === "dashboard" && (
            <div className="outreach-section-stack">
              <section className="outreach-link-hero">
                <div className="outreach-link-hero__icon">
                  <ExternalLink aria-hidden="true" />
                </div>
                <div className="outreach-link-hero__content">
                  <p className="outreach-eyebrow">Permanent outreach link</p>
                  <h2>One link for every outreach</h2>
                  <p>
                    Use the same link on QR codes, flyers, outreach cards and
                    volunteer materials. New submissions are attached to the
                    active public session.
                  </p>
                  <button
                    type="button"
                    className="outreach-copy-field"
                    onClick={copyPublicLink}
                  >
                    <span>{resolvedPublicUrl}</span>
                    <span className="outreach-copy-field__action">
                      {copiedLink ? (
                        <Check aria-hidden="true" />
                      ) : (
                        <Copy aria-hidden="true" />
                      )}
                      {copiedLink ? "Copied" : "Copy"}
                    </span>
                  </button>
                </div>
                <div className="outreach-link-hero__actions">
                  <button
                    type="button"
                    className="outreach-button outreach-button--light"
                    onClick={copyPublicLink}
                  >
                    {copiedLink ? (
                      <Check aria-hidden="true" />
                    ) : (
                      <Copy aria-hidden="true" />
                    )}
                    {copiedLink ? "Copied" : "Copy link"}
                  </button>
                  <a
                    href="/outreach"
                    target="_blank"
                    rel="noreferrer"
                    className="outreach-button outreach-button--outline-light"
                  >
                    <ExternalLink aria-hidden="true" /> Open form
                  </a>
                </div>
              </section>

              <section
                className="outreach-metrics"
                aria-label="Outreach metrics"
              >
                <article className="outreach-metric">
                  <span className="outreach-metric__icon outreach-metric__icon--violet">
                    <Users aria-hidden="true" />
                  </span>
                  <div>
                    <span>Contacts reached</span>
                    <strong>{metrics.contactsReached}</strong>
                    <small>
                      {metrics.newUniqueContacts} unique contact
                      {metrics.newUniqueContacts === 1 ? "" : "s"}
                    </small>
                  </div>
                </article>
                <article className="outreach-metric">
                  <span className="outreach-metric__icon outreach-metric__icon--amber">
                    <ClipboardCheck aria-hidden="true" />
                  </span>
                  <div>
                    <span>Follow-ups required</span>
                    <strong>{metrics.followUpsRequired}</strong>
                    <small>
                      {metrics.overdueFollowUps} overdue ·{" "}
                      {metrics.followUpsCompleted} completed
                    </small>
                  </div>
                </article>
                <article className="outreach-metric">
                  <span className="outreach-metric__icon outreach-metric__icon--blue">
                    <HeartHandshake aria-hidden="true" />
                  </span>
                  <div>
                    <span>Visited Petra</span>
                    <strong>{metrics.visitedPetra}</strong>
                    <small>{metrics.connected} connected</small>
                  </div>
                </article>
                <article className="outreach-metric">
                  <span className="outreach-metric__icon outreach-metric__icon--green">
                    <UserCheck aria-hidden="true" />
                  </span>
                  <div>
                    <span>Converted to members</span>
                    <strong>{metrics.convertedToMember}</strong>
                    <small>
                      {metrics.sessionsThisMonth} session
                      {metrics.sessionsThisMonth === 1 ? "" : "s"} this month
                    </small>
                  </div>
                </article>
              </section>

              <section className="outreach-dashboard-grid">
                <article className="outreach-card">
                  <header className="outreach-card__header">
                    <div>
                      <p className="outreach-eyebrow">Ministry progression</p>
                      <h2>Outreach conversion funnel</h2>
                    </div>
                    <span className="outreach-heading-icon">
                      <Target aria-hidden="true" />
                    </span>
                  </header>
                  <div className="outreach-funnel">
                    {funnel.length === 0 ? (
                      <div className="outreach-empty outreach-empty--compact">
                        <Target aria-hidden="true" />
                        <strong>No funnel data yet</strong>
                        <p>
                          Progress will appear as contacts move through the
                          outreach journey.
                        </p>
                      </div>
                    ) : (
                      funnel.map((step, index) => {
                        const maximum = Math.max(
                          ...funnel.map((item) => item.count),
                          1,
                        );
                        const percentage = Math.max(
                          (step.count / maximum) * 100,
                          step.count > 0 ? 10 : 0,
                        );
                        return (
                          <div
                            key={step.stage}
                            className="outreach-funnel__row"
                          >
                            <span className="outreach-funnel__number">
                              {index + 1}
                            </span>
                            <div className="outreach-funnel__body">
                              <div className="outreach-funnel__label">
                                <strong>{step.stage}</strong>
                                <span>{step.count}</span>
                              </div>
                              <div className="outreach-funnel__track">
                                <span style={{ width: `${percentage}%` }} />
                              </div>
                            </div>
                          </div>
                        );
                      })
                    )}
                  </div>
                </article>

                <article className="outreach-card">
                  <header className="outreach-card__header">
                    <div>
                      <p className="outreach-eyebrow">Geographic overview</p>
                      <h2>Contacts by area</h2>
                    </div>
                    <span className="outreach-heading-icon">
                      <MapPin aria-hidden="true" />
                    </span>
                  </header>
                  {contactsByArea.length === 0 ? (
                    <div className="outreach-empty outreach-empty--compact">
                      <MapPin aria-hidden="true" />
                      <strong>No locations yet</strong>
                      <p>
                        Locations will appear after outreach contacts are
                        submitted.
                      </p>
                    </div>
                  ) : (
                    <div className="outreach-list">
                      {contactsByArea.map((row) => (
                        <div key={row.area} className="outreach-list-row">
                          <span className="outreach-list-row__icon">
                            <MapPin aria-hidden="true" />
                          </span>
                          <div>
                            <strong>{row.area}</strong>
                            <small>Outreach location</small>
                          </div>
                          <Badge tone="neutral">
                            {row.count} contact{row.count === 1 ? "" : "s"}
                          </Badge>
                        </div>
                      ))}
                    </div>
                  )}
                </article>
              </section>
            </div>
          )}

          {activeTab === "contacts" && (
            <section className="outreach-card outreach-card--flush">
              <header className="outreach-section-header">
                <div>
                  <p className="outreach-eyebrow">Outreach people</p>
                  <h2>Contacts and encounter history</h2>
                  <p>
                    Outreach contacts remain separate from church Members until
                    deliberately verified and converted.
                  </p>
                </div>
                <Badge tone="neutral">{contacts.length} contacts</Badge>
              </header>

              {contacts.length > 0 && (
                <div className="outreach-filter-bar">
                  <label className="outreach-search">
                    <Search aria-hidden="true" />
                    <span className="sr-only">Search contacts</span>
                    <input
                      type="search"
                      value={contactSearch}
                      onChange={(event) => setContactSearch(event.target.value)}
                      placeholder="Search name, phone, email or area"
                    />
                  </label>
                  <label>
                    <span className="sr-only">Filter by status</span>
                    <select
                      value={contactStatus}
                      onChange={(event) => setContactStatus(event.target.value)}
                    >
                      <option value="">All statuses</option>
                      {contactStatuses.map((status) => (
                        <option key={status} value={status}>
                          {status}
                        </option>
                      ))}
                    </select>
                  </label>
                  <label>
                    <span className="sr-only">Filter by area</span>
                    <select
                      value={contactArea}
                      onChange={(event) => setContactArea(event.target.value)}
                    >
                      <option value="">All areas</option>
                      {contactAreas.map((area) => (
                        <option key={area} value={area}>
                          {area}
                        </option>
                      ))}
                    </select>
                  </label>
                  <span className="outreach-filter-bar__result">
                    Showing {filteredContacts.length} of {contacts.length}
                  </span>
                </div>
              )}

              {contacts.length === 0 ? (
                <div className="outreach-empty">
                  <Users aria-hidden="true" />
                  <strong>No outreach contacts yet</strong>
                  <p>
                    Share the public outreach link or record an encounter to
                    begin.
                  </p>
                  <a
                    href="/outreach"
                    target="_blank"
                    rel="noreferrer"
                    className="outreach-button outreach-button--primary"
                  >
                    <ExternalLink aria-hidden="true" /> Open public form
                  </a>
                </div>
              ) : filteredContacts.length === 0 ? (
                <div className="outreach-empty">
                  <Search aria-hidden="true" />
                  <strong>No matching contacts</strong>
                  <p>
                    Try a different search term or clear one of the filters.
                  </p>
                  <button
                    type="button"
                    className="outreach-button outreach-button--secondary"
                    onClick={() => {
                      setContactSearch("");
                      setContactStatus("");
                      setContactArea("");
                    }}
                  >
                    Clear filters
                  </button>
                </div>
              ) : (
                <div className="outreach-table-wrap">
                  <table className="outreach-table">
                    <thead>
                      <tr>
                        <th>Contact</th>
                        <th>Location</th>
                        <th>Encounters</th>
                        <th>Consent</th>
                        <th>Status & assignment</th>
                        <th>
                          <span className="sr-only">Actions</span>
                        </th>
                      </tr>
                    </thead>
                    <tbody>
                      {filteredContacts.map((contact) => (
                        <tr key={contact.id}>
                          <td data-label="Contact">
                            <div className="outreach-person">
                              <span className="outreach-avatar">
                                {getInitials(contact.full_name)}
                              </span>
                              <div>
                                <Link
                                  href={`/outreach/contacts/${contact.id}`}
                                  className="outreach-primary-link"
                                >
                                  {contact.full_name}
                                </Link>
                                <small>
                                  {contact.phone || "No phone"}
                                  {contact.email ? ` · ${contact.email}` : ""}
                                </small>
                              </div>
                            </div>
                            {contact.possible_match_flag && (
                              <div className="outreach-match">
                                <Badge tone="warning">Possible match</Badge>
                                <button
                                  type="button"
                                  className="outreach-text-button"
                                  onClick={() => linkPossibleMatch(contact)}
                                >
                                  Link match
                                </button>
                                <button
                                  type="button"
                                  className="outreach-text-button outreach-text-button--muted"
                                  onClick={() =>
                                    dismissPossibleMatch(contact.id)
                                  }
                                >
                                  Keep separate
                                </button>
                              </div>
                            )}
                          </td>
                          <td data-label="Location">
                            <strong>{contact.area}</strong>
                            {contact.landmark && (
                              <small className="outreach-table-sub">
                                {contact.landmark}
                              </small>
                            )}
                          </td>
                          <td data-label="Encounters">
                            <strong>
                              {contact.encounters_count} encounter
                              {contact.encounters_count === 1 ? "" : "s"}
                            </strong>
                            {contact.encounters.slice(0, 2).map((encounter) => (
                              <small
                                key={encounter.id}
                                className="outreach-table-sub"
                              >
                                {formatDate(encounter.encountered_at)} ·{" "}
                                {encounter.location}
                              </small>
                            ))}
                          </td>
                          <td data-label="Consent">
                            <div className="outreach-consents">
                              <Badge
                                tone={
                                  contact.follow_up_consent
                                    ? "success"
                                    : "muted"
                                }
                              >
                                Follow-up:{" "}
                                {contact.follow_up_consent ? "Yes" : "No"}
                              </Badge>
                              <Badge
                                tone={
                                  contact.promotional_consent ? "info" : "muted"
                                }
                              >
                                Promotions:{" "}
                                {contact.promotional_consent ? "Yes" : "No"}
                              </Badge>
                              <Badge
                                tone={
                                  contact.pastoral_contact_consent
                                    ? "warning"
                                    : "muted"
                                }
                              >
                                Pastoral:{" "}
                                {contact.pastoral_contact_consent
                                  ? "Yes"
                                  : "No"}
                              </Badge>
                            </div>
                          </td>
                          <td data-label="Status & assignment">
                            <Badge tone={contactTone(contact)}>
                              {contact.status}
                            </Badge>
                            {contact.assigned_user_name && (
                              <small className="outreach-table-sub">
                                Assigned: {contact.assigned_user_name}
                              </small>
                            )}
                            {contact.linked_member_name && (
                              <small className="outreach-table-sub">
                                Member: {contact.linked_member_name}
                              </small>
                            )}
                          </td>
                          <td className="outreach-table__actions">
                            <div className="outreach-inline-actions outreach-inline-actions--end">
                              <Link
                                href={`/outreach/contacts/${contact.id}`}
                                className="outreach-button outreach-button--secondary outreach-button--small"
                              >
                                Profile
                              </Link>
                              {!contact.do_not_contact && (
                                <button
                                  type="button"
                                  className="outreach-button outreach-button--secondary outreach-button--small"
                                  onClick={() => setAssignTarget(contact)}
                                >
                                  Assign
                                </button>
                              )}
                              {!contact.linked_member_id &&
                                !contact.do_not_contact && (
                                  <button
                                    type="button"
                                    className="outreach-button outreach-button--primary outreach-button--small"
                                    onClick={() => setConvertTarget(contact)}
                                  >
                                    Convert
                                  </button>
                                )}
                              <details className="outreach-menu">
                                <summary
                                  aria-label={`More actions for ${contact.full_name}`}
                                >
                                  <MoreHorizontal aria-hidden="true" />
                                </summary>
                                <div className="outreach-menu__popover">
                                  {!contact.do_not_contact && contact.phone && (
                                    <>
                                      <a href={`tel:${contact.phone}`}>
                                        <Phone aria-hidden="true" /> Call
                                      </a>
                                      <a
                                        href={getWhatsAppUrl(contact.phone)}
                                        target="_blank"
                                        rel="noreferrer"
                                      >
                                        <MessageCircle aria-hidden="true" />{" "}
                                        WhatsApp
                                      </a>
                                    </>
                                  )}
                                  {!contact.do_not_contact && contact.email && (
                                    <a href={`mailto:${contact.email}`}>
                                      <Mail aria-hidden="true" /> Email
                                    </a>
                                  )}
                                  <button
                                    type="button"
                                    onClick={() => {
                                      setEncounterTarget(contact);
                                      encounterForm.setData(
                                        "location",
                                        contact.area,
                                      );
                                    }}
                                  >
                                    <Plus aria-hidden="true" /> Record encounter
                                  </button>
                                  {!contact.do_not_contact && (
                                    <button
                                      type="button"
                                      className="is-danger"
                                      onClick={() =>
                                        setConfirmDoNotContact(contact)
                                      }
                                    >
                                      <Ban aria-hidden="true" /> Do not contact
                                    </button>
                                  )}
                                </div>
                              </details>
                            </div>
                          </td>
                        </tr>
                      ))}
                    </tbody>
                  </table>
                </div>
              )}
            </section>
          )}

          {activeTab === "followups" && (
            <div className="outreach-section-stack">
              <section
                className="outreach-metrics outreach-metrics--compact"
                aria-label="Follow-up metrics"
              >
                <article className="outreach-metric">
                  <span className="outreach-metric__icon outreach-metric__icon--amber">
                    <CalendarDays />
                  </span>
                  <div>
                    <span>Due today</span>
                    <strong>{dueTodayFollowUps.length}</strong>
                    <small>Scheduled for today</small>
                  </div>
                </article>
                <article className="outreach-metric">
                  <span className="outreach-metric__icon outreach-metric__icon--red">
                    <AlertTriangle />
                  </span>
                  <div>
                    <span>Overdue</span>
                    <strong>{overdueFollowUps.length}</strong>
                    <small>Require attention</small>
                  </div>
                </article>
                <article className="outreach-metric">
                  <span className="outreach-metric__icon outreach-metric__icon--blue">
                    <Clock3 />
                  </span>
                  <div>
                    <span>Upcoming</span>
                    <strong>{upcomingFollowUps.length}</strong>
                    <small>Scheduled for later</small>
                  </div>
                </article>
                <article className="outreach-metric">
                  <span className="outreach-metric__icon outreach-metric__icon--green">
                    <CheckCircle2 />
                  </span>
                  <div>
                    <span>Completed</span>
                    <strong>{completedFollowUps.length}</strong>
                    <small>Follow-ups completed</small>
                  </div>
                </article>
              </section>

              <section className="outreach-card outreach-ownership">
                <div>
                  <strong>Follow-up ownership</strong>
                  <p>
                    Focus on your assigned contacts or view the authorized team
                    workload.
                  </p>
                </div>
                <div
                  className="outreach-segmented"
                  role="group"
                  aria-label="Follow-up ownership"
                >
                  <button
                    type="button"
                    className={onlyMyFollowUps ? "is-active" : ""}
                    onClick={() => setOnlyMyFollowUps(true)}
                  >
                    My follow-ups
                  </button>
                  <button
                    type="button"
                    className={!onlyMyFollowUps ? "is-active" : ""}
                    onClick={() => setOnlyMyFollowUps(false)}
                  >
                    Team <span>{followUps.length}</span>
                  </button>
                </div>
              </section>

              <section className="outreach-followup-grid">
                <article className="outreach-card">
                  <header className="outreach-card__header">
                    <div>
                      <p className="outreach-eyebrow">Priority</p>
                      <h2>Due and overdue</h2>
                    </div>
                    <Badge
                      tone={overdueFollowUps.length > 0 ? "danger" : "success"}
                    >
                      {overdueFollowUps.length} overdue
                    </Badge>
                  </header>
                  {[...overdueFollowUps, ...dueTodayFollowUps].length === 0 ? (
                    <div className="outreach-empty outreach-empty--compact">
                      <CheckCircle2 />
                      <strong>Work is up to date</strong>
                      <p>No overdue or due-today follow-ups.</p>
                    </div>
                  ) : (
                    <div className="outreach-card-list">
                      {[...overdueFollowUps, ...dueTodayFollowUps].map(
                        (followUp) => (
                          <article
                            key={followUp.id}
                            className={`outreach-followup ${followUp.is_overdue ? "is-overdue" : "is-due"}`}
                          >
                            <div className="outreach-followup__heading">
                              <div>
                                <Link
                                  href={`/outreach/contacts/${followUp.outreach_contact_id}`}
                                  className="outreach-primary-link"
                                >
                                  {followUp.contact_name}
                                </Link>
                                <small>
                                  {followUp.contact_area || "Area not provided"}{" "}
                                  ·{" "}
                                  {followUp.follow_up_method ||
                                    "Method not set"}
                                </small>
                              </div>
                              <Badge
                                tone={
                                  followUp.is_overdue ? "danger" : "warning"
                                }
                              >
                                {followUp.is_overdue ? "Overdue" : "Due today"}
                              </Badge>
                            </div>
                            <p>
                              Due {formatDate(followUp.due_at)} · Assigned to{" "}
                              {followUp.assigned_to_name || "Unassigned"}
                            </p>
                            {followUp.notes && (
                              <blockquote>{followUp.notes}</blockquote>
                            )}
                            {renderFollowUpActions(followUp)}
                          </article>
                        ),
                      )}
                    </div>
                  )}
                </article>

                <article className="outreach-card">
                  <header className="outreach-card__header">
                    <div>
                      <p className="outreach-eyebrow">Schedule</p>
                      <h2>Upcoming and completed</h2>
                    </div>
                  </header>
                  <div className="outreach-card-list">
                    {upcomingFollowUps.map((followUp) => (
                      <article key={followUp.id} className="outreach-followup">
                        <div className="outreach-followup__heading">
                          <div>
                            <Link
                              href={`/outreach/contacts/${followUp.outreach_contact_id}`}
                              className="outreach-primary-link"
                            >
                              {followUp.contact_name}
                            </Link>
                            <small>
                              {followUp.contact_area || "Area not provided"} ·{" "}
                              {followUp.follow_up_method || "Method not set"}
                            </small>
                          </div>
                          <Badge tone="info">
                            {formatDate(followUp.due_at)}
                          </Badge>
                        </div>
                        {renderFollowUpActions(followUp)}
                      </article>
                    ))}
                    {completedFollowUps.slice(0, 8).map((followUp) => (
                      <div key={followUp.id} className="outreach-completed-row">
                        <span className="outreach-completed-row__icon">
                          <Check aria-hidden="true" />
                        </span>
                        <div>
                          <Link
                            href={`/outreach/contacts/${followUp.outreach_contact_id}`}
                            className="outreach-primary-link"
                          >
                            {followUp.contact_name}
                          </Link>
                          <small>
                            Outcome: {followUp.outcome || "Completed"}
                          </small>
                        </div>
                        <Badge tone="success">Completed</Badge>
                      </div>
                    ))}
                    {upcomingFollowUps.length === 0 &&
                      completedFollowUps.length === 0 && (
                        <div className="outreach-empty outreach-empty--compact">
                          <ClipboardCheck />
                          <strong>No follow-ups</strong>
                          <p>Assigned work will appear here.</p>
                        </div>
                      )}
                  </div>
                </article>
              </section>
            </div>
          )}

          {activeTab === "sessions" && (
            <section className="outreach-card outreach-card--flush">
              <header className="outreach-section-header">
                <div>
                  <p className="outreach-eyebrow">Continuous outreach</p>
                  <h2>Outreach sessions</h2>
                  <p>
                    Duplicate a completed session to prepare the next weekly
                    outreach without changing the permanent public link.
                  </p>
                </div>
                <button
                  type="button"
                  className="outreach-button outreach-button--primary"
                  onClick={() => setShowSessionModal(true)}
                >
                  <Plus /> Create session
                </button>
              </header>
              {sessions.length === 0 ? (
                <div className="outreach-empty">
                  <CalendarDays />
                  <strong>No outreach sessions</strong>
                  <p>
                    Create the first session to begin tracking contacts and
                    targets.
                  </p>
                  <button
                    type="button"
                    className="outreach-button outreach-button--primary"
                    onClick={() => setShowSessionModal(true)}
                  >
                    <Plus /> Create session
                  </button>
                </div>
              ) : (
                <div className="outreach-table-wrap">
                  <table className="outreach-table">
                    <thead>
                      <tr>
                        <th>Session</th>
                        <th>Date</th>
                        <th>Location</th>
                        <th>Targets</th>
                        <th>Captured</th>
                        <th>Status</th>
                        <th>
                          <span className="sr-only">Actions</span>
                        </th>
                      </tr>
                    </thead>
                    <tbody>
                      {sessions.map((session) => (
                        <tr key={session.id}>
                          <td data-label="Session">
                            <strong>{session.title}</strong>
                            {session.is_default_public && (
                              <small className="outreach-table-sub outreach-table-sub--accent">
                                <span /> Active public session
                              </small>
                            )}
                          </td>
                          <td data-label="Date">
                            {formatDate(session.outreach_date)}
                          </td>
                          <td data-label="Location">{session.location}</td>
                          <td data-label="Targets">
                            <small className="outreach-table-sub">
                              Contacts: {session.contact_target || "—"}
                            </small>
                            <small className="outreach-table-sub">
                              Volunteers: {session.volunteer_target || "—"}
                            </small>
                          </td>
                          <td data-label="Captured">
                            <strong className="outreach-number">
                              {session.encounters_count}
                            </strong>
                          </td>
                          <td data-label="Status">
                            <Badge tone={sessionTone(session.status)}>
                              {session.status}
                            </Badge>
                          </td>
                          <td className="outreach-table__actions">
                            <div className="outreach-inline-actions outreach-inline-actions--end outreach-inline-actions--wrap">
                              {session.status !== "Active" && (
                                <button
                                  type="button"
                                  className="outreach-button outreach-button--primary outreach-button--small"
                                  onClick={() =>
                                    updateSessionStatus(
                                      session.id,
                                      "Active",
                                      true,
                                    )
                                  }
                                >
                                  Activate
                                </button>
                              )}
                              {session.status !== "Completed" && (
                                <button
                                  type="button"
                                  className="outreach-button outreach-button--secondary outreach-button--small"
                                  onClick={() =>
                                    updateSessionStatus(session.id, "Completed")
                                  }
                                >
                                  Complete
                                </button>
                              )}
                              <button
                                type="button"
                                className="outreach-button outreach-button--secondary outreach-button--small"
                                onClick={() => duplicateSession(session.id)}
                              >
                                Duplicate
                              </button>
                              {session.status !== "Cancelled" && (
                                <button
                                  type="button"
                                  className="outreach-button outreach-button--danger-ghost outreach-button--small"
                                  onClick={() =>
                                    updateSessionStatus(session.id, "Cancelled")
                                  }
                                >
                                  Cancel
                                </button>
                              )}
                            </div>
                          </td>
                        </tr>
                      ))}
                    </tbody>
                  </table>
                </div>
              )}
            </section>
          )}

          {activeTab === "prayers" && canAccessPrayers && (
            <section className="outreach-card outreach-card--flush outreach-card--restricted">
              <header className="outreach-section-header">
                <div>
                  <p className="outreach-eyebrow">
                    <LockKeyhole /> Restricted access
                  </p>
                  <h2>Pastoral and prayer requests</h2>
                  <p>
                    Accessible only to authorized pastoral or prayer leadership.
                    Prayer details must not be copied into general audit
                    metadata.
                  </p>
                </div>
                <Badge tone="warning">Confidential</Badge>
              </header>
              {prayerRequests.length === 0 ? (
                <div className="outreach-empty">
                  <HeartHandshake />
                  <strong>No open prayer requests</strong>
                  <p>Authorized requests will appear here.</p>
                </div>
              ) : (
                <div className="outreach-prayer-grid">
                  {prayerRequests.map((request) => (
                    <article key={request.id} className="outreach-prayer">
                      <div className="outreach-prayer__heading">
                        <div>
                          <strong>{request.requester_name}</strong>
                          <small>
                            {request.area || "Area not provided"} ·{" "}
                            {formatDate(request.created_at)}
                          </small>
                        </div>
                        <Badge
                          tone={
                            request.status === "Resolved" ? "success" : "info"
                          }
                        >
                          {request.status}
                        </Badge>
                      </div>
                      <div className="outreach-prayer__body">
                        <HeartHandshake aria-hidden="true" />
                        <p>{request.request_text}</p>
                      </div>
                      <footer>
                        <span>
                          Assigned: {request.assigned_user_name || "Unassigned"}
                        </span>
                        {request.status !== "Resolved" && (
                          <button
                            type="button"
                            className="outreach-button outreach-button--secondary outreach-button--small"
                            onClick={() =>
                              router.patch(
                                `/outreach/prayer-requests/${request.id}`,
                                {
                                  status: "Resolved",
                                  assigned_to: request.assigned_to,
                                },
                                { preserveScroll: true },
                              )
                            }
                          >
                            <Check /> Mark resolved
                          </button>
                        )}
                      </footer>
                    </article>
                  ))}
                </div>
              )}
            </section>
          )}

          {activeTab === "broadcast" && (
            <section className="outreach-broadcast-grid">
              <article className="outreach-card">
                <header className="outreach-card__header">
                  <div>
                    <p className="outreach-eyebrow">
                      Consent-governed communication
                    </p>
                    <h2>Promotional outreach broadcast</h2>
                    <p>
                      Compose an email for contacts who have actively agreed to
                      promotional communication.
                    </p>
                  </div>
                  <span className="outreach-heading-icon">
                    <Megaphone />
                  </span>
                </header>
                <form onSubmit={submitCampaign} className="outreach-form">
                  <label className="outreach-field">
                    <span>Subject</span>
                    <input
                      type="text"
                      value={campaignForm.data.subject}
                      onChange={(event) =>
                        campaignForm.setData("subject", event.target.value)
                      }
                      placeholder="Example: Special community worship at Petra"
                      required
                    />
                    <FieldError message={campaignForm.errors.subject} />
                  </label>
                  <label className="outreach-field">
                    <span>Email message</span>
                    <textarea
                      rows={9}
                      value={campaignForm.data.message}
                      onChange={(event) =>
                        campaignForm.setData("message", event.target.value)
                      }
                      placeholder="Write the message for consented outreach contacts."
                      required
                    />
                    <FieldError message={campaignForm.errors.message} />
                  </label>
                  <div className="outreach-form__actions">
                    <button
                      type="submit"
                      className="outreach-button outreach-button--primary"
                      disabled={
                        campaignForm.processing ||
                        eligiblePromotionalCount === 0
                      }
                    >
                      <Send />{" "}
                      {campaignForm.processing
                        ? "Sending..."
                        : "Review and send broadcast"}
                    </button>
                  </div>
                </form>
              </article>

              <aside className="outreach-consent-panel">
                <span className="outreach-consent-panel__icon">
                  <ShieldCheck />
                </span>
                <p className="outreach-eyebrow">Recipient safeguards</p>
                <h2>
                  {eligiblePromotionalCount} eligible recipient
                  {eligiblePromotionalCount === 1 ? "" : "s"}
                </h2>
                <p>
                  Only contacts with active promotional consent who have not
                  withdrawn consent or requested Do Not Contact are included.
                </p>
                <ul>
                  <li>
                    <Check /> Promotional consent is active
                  </li>
                  <li>
                    <Check /> Do Not Contact is excluded
                  </li>
                  <li>
                    <Check /> Suppression preferences are respected
                  </li>
                </ul>
                <div className="outreach-consent-panel__summary">
                  <Megaphone />
                  <p>
                    This email will be sent to{" "}
                    <strong>{eligiblePromotionalCount}</strong> currently
                    eligible contact{eligiblePromotionalCount === 1 ? "" : "s"}.
                  </p>
                </div>
              </aside>
            </section>
          )}
        </main>

        {showSessionModal && (
          <Modal
            labelledBy="create-session-title"
            size="large"
            onClose={() => setShowSessionModal(false)}
          >
            <div className="outreach-modal__heading">
              <span className="outreach-modal__icon">
                <CalendarDays />
              </span>
              <div>
                <p className="outreach-eyebrow">Continuous outreach</p>
                <h2 id="create-session-title">Create outreach session</h2>
                <p>Set the date, location and targets for this outreach.</p>
              </div>
            </div>
            <form onSubmit={submitSession} className="outreach-form">
              <label className="outreach-field">
                <span>Session title</span>
                <input
                  type="text"
                  value={sessionForm.data.title}
                  onChange={(event) =>
                    sessionForm.setData("title", event.target.value)
                  }
                  placeholder="Example: Saturday Community Outreach"
                  required
                  autoFocus
                />
                <FieldError message={sessionForm.errors.title} />
              </label>
              <label className="outreach-field">
                <span>
                  Description <small>Optional</small>
                </span>
                <textarea
                  rows={3}
                  value={sessionForm.data.description}
                  onChange={(event) =>
                    sessionForm.setData("description", event.target.value)
                  }
                  placeholder="Notes about the session"
                />
                <FieldError message={sessionForm.errors.description} />
              </label>
              <div className="outreach-form-grid outreach-form-grid--2">
                <label className="outreach-field">
                  <span>Outreach date</span>
                  <input
                    type="date"
                    value={sessionForm.data.outreach_date}
                    onChange={(event) =>
                      sessionForm.setData("outreach_date", event.target.value)
                    }
                    required
                  />
                  <FieldError message={sessionForm.errors.outreach_date} />
                </label>
                <label className="outreach-field">
                  <span>Area or location</span>
                  <input
                    type="text"
                    value={sessionForm.data.location}
                    onChange={(event) =>
                      sessionForm.setData("location", event.target.value)
                    }
                    required
                  />
                  <FieldError message={sessionForm.errors.location} />
                </label>
              </div>
              <div className="outreach-form-grid outreach-form-grid--2">
                <label className="outreach-field">
                  <span>Start time</span>
                  <input
                    type="time"
                    value={sessionForm.data.start_time}
                    onChange={(event) =>
                      sessionForm.setData("start_time", event.target.value)
                    }
                  />
                </label>
                <label className="outreach-field">
                  <span>End time</span>
                  <input
                    type="time"
                    value={sessionForm.data.end_time}
                    onChange={(event) =>
                      sessionForm.setData("end_time", event.target.value)
                    }
                  />
                </label>
              </div>
              <div className="outreach-form-grid outreach-form-grid--3">
                <label className="outreach-field">
                  <span>Contact target</span>
                  <input
                    type="number"
                    min="1"
                    value={sessionForm.data.contact_target}
                    onChange={(event) =>
                      sessionForm.setData("contact_target", event.target.value)
                    }
                  />
                </label>
                <label className="outreach-field">
                  <span>Volunteer target</span>
                  <input
                    type="number"
                    min="1"
                    value={sessionForm.data.volunteer_target}
                    onChange={(event) =>
                      sessionForm.setData(
                        "volunteer_target",
                        event.target.value,
                      )
                    }
                  />
                </label>
                <label className="outreach-field">
                  <span>Status</span>
                  <select
                    value={sessionForm.data.status}
                    onChange={(event) =>
                      sessionForm.setData("status", event.target.value)
                    }
                  >
                    {sessionStatuses.map((status) => (
                      <option key={status} value={status}>
                        {status}
                      </option>
                    ))}
                  </select>
                </label>
              </div>
              <label className="outreach-check">
                <input
                  type="checkbox"
                  checked={sessionForm.data.is_default_public}
                  onChange={(event) =>
                    sessionForm.setData(
                      "is_default_public",
                      event.target.checked,
                    )
                  }
                />
                <span>
                  <strong>Make this the active public session</strong>
                  <small>
                    New submissions from the permanent outreach link will be
                    assigned here.
                  </small>
                </span>
              </label>
              <div className="outreach-form__actions">
                <button
                  type="button"
                  className="outreach-button outreach-button--secondary"
                  onClick={() => setShowSessionModal(false)}
                >
                  Cancel
                </button>
                <button
                  type="submit"
                  className="outreach-button outreach-button--primary"
                  disabled={sessionForm.processing}
                >
                  {sessionForm.processing ? "Creating..." : "Create session"}
                </button>
              </div>
            </form>
          </Modal>
        )}

        {encounterTarget && (
          <Modal
            labelledBy="encounter-title"
            onClose={() => setEncounterTarget(null)}
          >
            <div className="outreach-modal__heading">
              <span className="outreach-modal__icon">
                <Plus />
              </span>
              <div>
                <p className="outreach-eyebrow">Encounter history</p>
                <h2 id="encounter-title">Record another encounter</h2>
                <p>{encounterTarget.full_name}</p>
              </div>
            </div>
            <form onSubmit={submitEncounter} className="outreach-form">
              <label className="outreach-field">
                <span>Outreach session</span>
                <select
                  value={encounterForm.data.outreach_session_id}
                  onChange={(event) =>
                    encounterForm.setData(
                      "outreach_session_id",
                      event.target.value,
                    )
                  }
                >
                  <option value="">General field encounter</option>
                  {sessions.map((session) => (
                    <option key={session.id} value={session.id}>
                      {session.title} ({formatDate(session.outreach_date)})
                    </option>
                  ))}
                </select>
              </label>
              <div className="outreach-form-grid outreach-form-grid--2">
                <label className="outreach-field">
                  <span>Location</span>
                  <input
                    type="text"
                    value={encounterForm.data.location}
                    onChange={(event) =>
                      encounterForm.setData("location", event.target.value)
                    }
                    required
                  />
                  <FieldError message={encounterForm.errors.location} />
                </label>
                <label className="outreach-field">
                  <span>Date</span>
                  <input
                    type="date"
                    value={encounterForm.data.encountered_at}
                    onChange={(event) =>
                      encounterForm.setData(
                        "encountered_at",
                        event.target.value,
                      )
                    }
                    required
                  />
                  <FieldError message={encounterForm.errors.encountered_at} />
                </label>
              </div>
              <label className="outreach-field">
                <span>
                  Landmark <small>Optional</small>
                </span>
                <input
                  type="text"
                  value={encounterForm.data.landmark}
                  onChange={(event) =>
                    encounterForm.setData("landmark", event.target.value)
                  }
                />
              </label>
              <label className="outreach-field">
                <span>
                  General notes <small>Optional</small>
                </span>
                <textarea
                  rows={3}
                  value={encounterForm.data.notes}
                  onChange={(event) =>
                    encounterForm.setData("notes", event.target.value)
                  }
                />
              </label>
              <div className="outreach-check-grid">
                <label className="outreach-check">
                  <input
                    type="checkbox"
                    checked={encounterForm.data.follow_up_required}
                    onChange={(event) =>
                      encounterForm.setData(
                        "follow_up_required",
                        event.target.checked,
                      )
                    }
                  />
                  <span>
                    <strong>Follow-up required</strong>
                    <small>Add this contact to the follow-up workflow.</small>
                  </span>
                </label>
                <label className="outreach-check">
                  <input
                    type="checkbox"
                    checked={encounterForm.data.prayer_requested}
                    onChange={(event) =>
                      encounterForm.setData(
                        "prayer_requested",
                        event.target.checked,
                      )
                    }
                  />
                  <span>
                    <strong>Prayer support requested</strong>
                    <small>Route to authorized prayer leadership.</small>
                  </span>
                </label>
              </div>
              <div className="outreach-form__actions">
                <button
                  type="button"
                  className="outreach-button outreach-button--secondary"
                  onClick={() => setEncounterTarget(null)}
                >
                  Cancel
                </button>
                <button
                  type="submit"
                  className="outreach-button outreach-button--primary"
                  disabled={encounterForm.processing}
                >
                  {encounterForm.processing ? "Saving..." : "Save encounter"}
                </button>
              </div>
            </form>
          </Modal>
        )}

        {assignTarget && (
          <Modal
            labelledBy="assign-title"
            onClose={() => setAssignTarget(null)}
          >
            <div className="outreach-modal__heading">
              <span className="outreach-modal__icon">
                <ClipboardCheck />
              </span>
              <div>
                <p className="outreach-eyebrow">Follow-up assignment</p>
                <h2 id="assign-title">Assign follow-up</h2>
                <p>{assignTarget.full_name}</p>
              </div>
            </div>
            <form onSubmit={submitAssign} className="outreach-form">
              <label className="outreach-field">
                <span>Assign to</span>
                <select
                  value={assignForm.data.assigned_to}
                  onChange={(event) =>
                    assignForm.setData("assigned_to", event.target.value)
                  }
                  required
                >
                  <option value="">Select team member</option>
                  {assignableUsers.map((user) => (
                    <option key={user.id} value={user.id}>
                      {user.name} ({user.role})
                    </option>
                  ))}
                </select>
                <FieldError message={assignForm.errors.assigned_to} />
              </label>
              <div className="outreach-form-grid outreach-form-grid--2">
                <label className="outreach-field">
                  <span>Due date</span>
                  <input
                    type="date"
                    value={assignForm.data.due_at}
                    onChange={(event) =>
                      assignForm.setData("due_at", event.target.value)
                    }
                    required
                  />
                  <FieldError message={assignForm.errors.due_at} />
                </label>
                <label className="outreach-field">
                  <span>Contact method</span>
                  <select
                    value={assignForm.data.follow_up_method}
                    onChange={(event) =>
                      assignForm.setData("follow_up_method", event.target.value)
                    }
                  >
                    <option value="Call">Call</option>
                    <option value="WhatsApp">WhatsApp</option>
                    <option value="Email">Email</option>
                    <option value="In Person">In Person</option>
                  </select>
                </label>
              </div>
              <label className="outreach-field">
                <span>
                  Assignment notes <small>Optional</small>
                </span>
                <textarea
                  rows={3}
                  value={assignForm.data.notes}
                  onChange={(event) =>
                    assignForm.setData("notes", event.target.value)
                  }
                />
              </label>
              <div className="outreach-form__actions">
                <button
                  type="button"
                  className="outreach-button outreach-button--secondary"
                  onClick={() => setAssignTarget(null)}
                >
                  Cancel
                </button>
                <button
                  type="submit"
                  className="outreach-button outreach-button--primary"
                  disabled={assignForm.processing}
                >
                  {assignForm.processing ? "Assigning..." : "Assign follow-up"}
                </button>
              </div>
            </form>
          </Modal>
        )}

        {convertTarget && (
          <Modal
            labelledBy="convert-title"
            onClose={() => {
              setConvertTarget(null);
              convertForm.reset();
            }}
          >
            <div className="outreach-modal__heading">
              <span className="outreach-modal__icon outreach-modal__icon--success">
                <UserCheck />
              </span>
              <div>
                <p className="outreach-eyebrow">Membership conversion</p>
                <h2 id="convert-title">Convert to Member</h2>
                <p>{convertTarget.full_name}</p>
              </div>
            </div>
            <div className="outreach-notice outreach-notice--success">
              <ShieldCheck />
              <p>
                Petra will check the phone number and email for an existing
                Member before creating a new record. Outreach history will be
                preserved.
              </p>
            </div>
            <form onSubmit={submitConvert} className="outreach-form">
              <label className="outreach-check">
                <input
                  type="checkbox"
                  checked={convertForm.data.confirmed}
                  onChange={(event) =>
                    convertForm.setData("confirmed", event.target.checked)
                  }
                  required
                />
                <span>
                  <strong>Confirm membership connection</strong>
                  <small>
                    I confirm that {convertTarget.full_name} has connected with
                    Petra and should be converted or linked to an official
                    Member profile.
                  </small>
                </span>
              </label>
              <FieldError message={convertForm.errors.confirmed} />
              <div className="outreach-form__actions">
                <button
                  type="button"
                  className="outreach-button outreach-button--secondary"
                  onClick={() => {
                    setConvertTarget(null);
                    convertForm.reset();
                  }}
                >
                  Cancel
                </button>
                <button
                  type="submit"
                  className="outreach-button outreach-button--primary"
                  disabled={
                    convertForm.processing || !convertForm.data.confirmed
                  }
                >
                  {convertForm.processing
                    ? "Converting..."
                    : "Confirm conversion"}
                </button>
              </div>
            </form>
          </Modal>
        )}

        {confirmDoNotContact && (
          <Modal
            labelledBy="dnc-title"
            size="small"
            alert
            onClose={() => setConfirmDoNotContact(null)}
          >
            <div className="outreach-modal__heading">
              <span className="outreach-modal__icon outreach-modal__icon--danger">
                <Ban />
              </span>
              <div>
                <p className="outreach-eyebrow">Communication restriction</p>
                <h2 id="dnc-title">Apply Do Not Contact?</h2>
              </div>
            </div>
            <div className="outreach-notice outreach-notice--danger">
              <AlertTriangle />
              <p>
                Follow-up and promotional communication for{" "}
                <strong>{confirmDoNotContact.full_name}</strong> will stop. The
                minimum suppression record will remain so the preference
                continues to be respected.
              </p>
            </div>
            <div className="outreach-form__actions">
              <button
                type="button"
                className="outreach-button outreach-button--secondary"
                onClick={() => setConfirmDoNotContact(null)}
              >
                Keep contactable
              </button>
              <button
                type="button"
                className="outreach-button outreach-button--danger"
                onClick={applyDoNotContact}
              >
                Apply Do Not Contact
              </button>
            </div>
          </Modal>
        )}
      </div>
    </AppLayout>
  );
}
