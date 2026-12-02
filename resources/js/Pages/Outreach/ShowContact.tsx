import { FormEvent, useMemo, useState } from "react";

import { Head, Link, router, useForm } from "@inertiajs/react";

import {
  ArrowLeft,
  CalendarDays,
  Check,
  ClipboardCheck,
  ExternalLink,
  HeartHandshake,
  Link2,
  Mail,
  MapPin,
  MessageCircle,
  MoreHorizontal,
  Phone,
  Plus,
  ShieldCheck,
  UserCheck,
  UserPlus,
  Users,
  X,
} from "lucide-react";

import AppLayout from "@/Layouts/AppLayout";

import { Badge, FieldError, PageHeader } from "@/Components/UI";

/* =========================================================
   TYPES
   ========================================================= */

interface EncounterRow {
  id: string;
  location?: string | null;
  landmark?: string | null;
  session_title?: string | null;
  captured_by_name?: string | null;
  notes?: string | null;
  follow_up_required: boolean;
  prayer_requested: boolean;
  encountered_at: string;
}

interface FollowUpRow {
  id: string;
  assigned_to_name: string;
  assigned_by_name?: string | null;
  due_at?: string | null;
  follow_up_method?: string | null;
  outcome?: string | null;
  status: string;
  notes?: string | null;
  is_overdue: boolean;
  completed_at?: string | null;
}

interface ConsentRow {
  id: string;
  purpose: string;
  granted: boolean;
  notice_version: string;
  source: string;
  captured_at?: string | null;
  withdrawn_at?: string | null;
}

interface PrayerRow {
  id: string;
  request_text: string;
  status: string;
  restricted: boolean;
  assigned_to?: number | null;
  assigned_user_name?: string | null;
  created_at: string;
  resolved_at?: string | null;
}

interface Props {
  contact: {
    id: string;
    full_name: string;
    phone?: string | null;
    normalized_phone?: string | null;
    email?: string | null;
    normalized_email?: string | null;
    area?: string | null;
    landmark?: string | null;
    preferred_contact_method?: string | null;
    support_needs?: string | null;
    follow_up_consent: boolean;
    promotional_consent: boolean;
    pastoral_contact_consent: boolean;
    do_not_contact: boolean;
    source: string;
    status: string;
    possible_match_flag: boolean;

    possible_match_contact?: {
      id: string;
      full_name?: string | null;
      phone?: string | null;
      email?: string | null;
      area?: string | null;
      status: string;
    } | null;

    possible_match_member?: {
      id: string;
      full_name: string;
      email?: string | null;
      phone?: string | null;
    } | null;

    linked_member_id?: string | null;
    linked_member_name?: string | null;
    assigned_to?: number | null;
    assigned_user_name?: string | null;
    next_follow_up_at?: string | null;
    last_contacted_at?: string | null;
    converted_at?: string | null;
    created_at?: string | null;
    has_prayer_indicator: boolean;
    encounters: EncounterRow[];
    followUps: FollowUpRow[];
    consentRecords: ConsentRow[];
  };

  canAccessPrayers: boolean;
  prayerRequests: PrayerRow[];

  assignableUsers: {
    id: number;
    name: string;
    role: string;
  }[];

  sessions: {
    id: string;
    title: string;
    outreach_date: string;
    location?: string | null;
  }[];

  members: {
    id: string;
    full_name: string;
    email?: string | null;
    phone?: string | null;
  }[];

  contactStatuses: string[];
}

type ConsentPurpose =
  | "follow_up_contact"
  | "promotional_messages"
  | "pastoral_contact";

type ConsentChange = {
  purpose: ConsentPurpose;
  granted: boolean;
  label: string;
};

/* =========================================================
   HELPERS
   ========================================================= */

const formatDate = (value?: string | null, fallback = "Not recorded") => {
  if (!value) {
    return fallback;
  }

  const date = new Date(value);

  if (Number.isNaN(date.getTime())) {
    return fallback;
  }

  return new Intl.DateTimeFormat("en-NG", {
    day: "numeric",
    month: "short",
    year: "numeric",
  }).format(date);
};

const formatDateTime = (value?: string | null, fallback = "Not recorded") => {
  if (!value) {
    return fallback;
  }

  const date = new Date(value);

  if (Number.isNaN(date.getTime())) {
    return fallback;
  }

  return new Intl.DateTimeFormat("en-NG", {
    day: "numeric",
    month: "short",
    year: "numeric",
    hour: "numeric",
    minute: "2-digit",
  }).format(date);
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
  if (!phone) {
    return "#";
  }

  const normalized = phone.replace(/\D/g, "");

  const internationalNumber = normalized.startsWith("0")
    ? `234${normalized.slice(1)}`
    : normalized.startsWith("234")
      ? normalized
      : normalized;

  return `https://wa.me/${internationalNumber}`;
};

const getContactStatusTone = (
  status: string,
  doNotContact: boolean,
): "success" | "danger" | "info" | "warning" | "neutral" => {
  if (status === "Converted to Member") {
    return "success";
  }

  if (doNotContact || status === "Do Not Contact") {
    return "danger";
  }

  if (status === "Follow-up Required") {
    return "warning";
  }

  if (status === "Connected" || status === "Visited Petra") {
    return "info";
  }

  return "neutral";
};

const getFollowUpTone = (
  followUp: FollowUpRow,
): "success" | "danger" | "warning" | "info" | "neutral" => {
  if (followUp.status === "Completed") {
    return "success";
  }

  if (followUp.is_overdue) {
    return "danger";
  }

  if (followUp.status === "Cancelled") {
    return "neutral";
  }

  return "warning";
};

/* =========================================================
   COMPONENT
   ========================================================= */

export default function ShowContact({
  contact,
  canAccessPrayers,
  prayerRequests,
  assignableUsers,
  sessions,
  members,
  contactStatuses,
}: Props) {
  const [showEncounterModal, setShowEncounterModal] = useState(false);

  const [showAssignModal, setShowAssignModal] = useState(false);

  const [showConvertModal, setShowConvertModal] = useState(false);

  const [showLinkMemberModal, setShowLinkMemberModal] = useState(false);

  const [showDoNotContactModal, setShowDoNotContactModal] = useState(false);

  const [pendingConsentChange, setPendingConsentChange] =
    useState<ConsentChange | null>(null);

  const statusForm = useForm({
    status: contact.status,
    outcome: "",
    notes: "",
    next_follow_up_at: contact.next_follow_up_at || "",
  });

  const encounterForm = useForm({
    outreach_session_id: sessions[0]?.id || "",
    location: contact.area || "",
    landmark: contact.landmark || "",
    notes: "",
    follow_up_required: true,
    prayer_requested: false,
    encountered_at: new Date().toISOString().slice(0, 10),
  });

  const assignForm = useForm({
    assigned_to: contact.assigned_to
      ? String(contact.assigned_to)
      : assignableUsers[0]?.id
        ? String(assignableUsers[0].id)
        : "",
    due_at: new Date(Date.now() + 86400000).toISOString().slice(0, 10),
    follow_up_method: contact.preferred_contact_method || "Call",
    notes: "",
  });

  const convertForm = useForm({
    confirmed: false,
    existing_member_id: "",
  });

  const linkMemberForm = useForm({
    target_member_id: members[0]?.id || "",
  });

  const contactLocation =
    [contact.area, contact.landmark].filter(Boolean).join(" · ") ||
    "Area not recorded";

  const recentEncounter = useMemo(
    () =>
      [...contact.encounters].sort(
        (first, second) =>
          new Date(second.encountered_at).getTime() -
          new Date(first.encountered_at).getTime(),
      )[0],
    [contact.encounters],
  );

  const openFollowUps = useMemo(
    () =>
      contact.followUps.filter(
        (followUp) =>
          followUp.status !== "Completed" && followUp.status !== "Cancelled",
      ),
    [contact.followUps],
  );

  const activeConsentCount = [
    contact.follow_up_consent,
    contact.promotional_consent,
    contact.pastoral_contact_consent,
  ].filter(Boolean).length;

  const submitStatus = (event: FormEvent) => {
    event.preventDefault();

    statusForm.post(`/outreach/contacts/${contact.id}/status`, {
      preserveScroll: true,
      onSuccess: () => {
        statusForm.reset("outcome", "notes");
      },
    });
  };

  const submitEncounter = (event: FormEvent) => {
    event.preventDefault();

    encounterForm.post(`/outreach/contacts/${contact.id}/encounters`, {
      preserveScroll: true,
      onSuccess: () => {
        setShowEncounterModal(false);

        encounterForm.reset("notes", "landmark", "prayer_requested");
      },
    });
  };

  const submitAssign = (event: FormEvent) => {
    event.preventDefault();

    assignForm.post(`/outreach/contacts/${contact.id}/assign`, {
      preserveScroll: true,
      onSuccess: () => {
        setShowAssignModal(false);
        assignForm.reset("notes");
      },
    });
  };

  const submitConvert = (event: FormEvent) => {
    event.preventDefault();

    convertForm.post(`/outreach/contacts/${contact.id}/convert`, {
      preserveScroll: true,
      onSuccess: () => {
        setShowConvertModal(false);
        convertForm.reset();
      },
    });
  };

  const submitLinkMember = (event: FormEvent) => {
    event.preventDefault();

    linkMemberForm.post(`/outreach/contacts/${contact.id}/link`, {
      preserveScroll: true,
      onSuccess: () => {
        setShowLinkMemberModal(false);
        linkMemberForm.reset();
      },
    });
  };

  const applyConsentChange = () => {
    if (!pendingConsentChange) {
      return;
    }

    router.patch(
      `/outreach/contacts/${contact.id}/consent`,
      {
        purpose: pendingConsentChange.purpose,
        granted: pendingConsentChange.granted,
      },
      {
        preserveScroll: true,
        onFinish: () => setPendingConsentChange(null),
      },
    );
  };

  const applyDoNotContact = () => {
    router.post(
      `/outreach/contacts/${contact.id}/status`,
      {
        status: "Do Not Contact",
      },
      {
        preserveScroll: true,
        onFinish: () => setShowDoNotContactModal(false),
      },
    );
  };

  const linkPossibleMatchContact = () => {
    if (!contact.possible_match_contact) {
      return;
    }

    router.post(
      `/outreach/contacts/${contact.id}/link`,
      {
        target_contact_id: contact.possible_match_contact.id,
      },
      {
        preserveScroll: true,
      },
    );
  };

  const linkPossibleMatchMember = () => {
    if (!contact.possible_match_member) {
      return;
    }

    router.post(
      `/outreach/contacts/${contact.id}/link`,
      {
        target_member_id: contact.possible_match_member.id,
      },
      {
        preserveScroll: true,
      },
    );
  };

  const dismissPossibleMatch = () => {
    router.post(
      `/outreach/contacts/${contact.id}/link`,
      {
        dismiss_match: true,
      },
      {
        preserveScroll: true,
      },
    );
  };
}
