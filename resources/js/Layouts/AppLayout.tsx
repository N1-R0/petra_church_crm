import { Link, router, usePage } from "@inertiajs/react";
import { useState, type ReactNode } from "react";
import {
  BarChart3,
  CalendarCheck,
  CheckSquare,
  ClipboardList,
  Compass,
  FileSpreadsheet,
  HeartHandshake,
  Lock,
  LogOut,
  Menu,
  MessageSquare,
  Moon,
  Receipt,
  Search,
  ShieldCheck,
  Sun,
  Target,
  UserCheck,
  UserCircle,
  Users,
  Wallet,
  X,
} from "lucide-react";
import type { PageProps } from "@/types";

type NavigationItem = {
  label: string;
  href: string;
  icon: typeof BarChart3;
};

type NavigationSection = {
  label: string;
  items: NavigationItem[];
};

export default function AppLayout({
  children,
  title,
}: {
  children: ReactNode;
  title: string;
}) {
  const { auth, flash, features, app } = usePage<PageProps>().props;
  const user = auth.user;
  const givingEnabled = Boolean(features?.giving);
  const financePortalEnabled = Boolean(
    features?.finance_portal ?? givingEnabled,
  );
  const outreachEnabled = Boolean(features?.outreach ?? true);
  const prayerEnabled = Boolean(features?.prayer ?? true);
  const testimoniesEnabled = Boolean(features?.testimonies ?? true);
  const perms = new Set([
    ...(user?.permissions ?? []),
    ...(user?.giving_permissions ?? []),
  ]);
  const canonicalRole = user?.canonical_role ?? user?.role ?? "member";

  const [open, setOpen] = useState(false);
  const [dark, setDark] = useState(
    () =>
      typeof document !== "undefined" &&
      document.documentElement.classList.contains("dark"),
  );

  const toggleTheme = () => {
    const next = !dark;
    setDark(next);
    document.documentElement.classList.toggle("dark", next);
    localStorage.theme = next ? "dark" : "light";
  };

  const isMemberOnly = canonicalRole === "member";
  const isLinkedToMember =
    Boolean(user?.member_id) || canonicalRole === "member";
  const canAccessChurchManagement = perms.has("view_members");
  const canAccessAttendanceAndComms =
    user &&
    ["general_admin", "lead_pastor", "pastor", "secretariat", "staff"].includes(
      canonicalRole,
    );
  const canAccessOutreach =
    outreachEnabled &&
    (perms.has("view_outreach_dashboard") ||
      perms.has("view_outreach_contacts") ||
      perms.has("capture_outreach_contacts"));
  const isOutreachOfficer = canonicalRole === "outreach_officer";
  const canAccessPrayerInbox =
    prayerEnabled &&
    (perms.has("view_prayer_requests") ||
      perms.has("view_restricted_prayer_details"));
  const canAccessTestimonies =
    testimoniesEnabled &&
    (perms.has("view_testimonies") || perms.has("review_testimonies"));
  const canAccessFinancePortal =
    financePortalEnabled && perms.has("view_finance_dashboard");

  const mainSection: NavigationSection = {
    label: isMemberOnly ? "HOME" : "MAIN",
    items: isMemberOnly
      ? [
          {
            label: "Overview",
            href: "/portal",
            icon: UserCircle,
          },
        ]
      : [
          {
            label: "Dashboard",
            href: "/dashboard",
            icon: BarChart3,
          },
          ...(user?.member_id
            ? [
                {
                  label: "Member Portal",
                  href: "/portal",
                  icon: UserCircle,
                },
              ]
            : []),
        ],
  };

  const churchManagementItems: NavigationItem[] = [];
  if (!isMemberOnly && canAccessChurchManagement) {
    churchManagementItems.push({
      label: "Members",
      href: "/members",
      icon: Users,
    });
  }
  if (!isMemberOnly && canAccessAttendanceAndComms) {
    churchManagementItems.push(
      {
        label: "Attendance",
        href: "/attendance",
        icon: CalendarCheck,
      },
      {
        label: "Communications",
        href: "/communications",
        icon: MessageSquare,
      },
    );
  }

  const outreachItems: NavigationItem[] = [];
  if (!isMemberOnly && canAccessOutreach) {
    if (isOutreachOfficer) {
      outreachItems.push(
        {
          label: "My Sessions",
          href: "/outreach/sessions",
          icon: CalendarCheck,
        },
        {
          label: "Field Capture",
          href: "/outreach/field-capture",
          icon: Compass,
        },
        { label: "Assigned Contacts", href: "/outreach/contacts", icon: Users },
        {
          label: "My Follow-Ups",
          href: "/outreach/follow-ups",
          icon: UserCheck,
        },
      );
    } else {
      outreachItems.push(
        {
          label: "Outreach Dashboard",
          href: "/outreach/dashboard",
          icon: Compass,
        },
        /* { label: "Sessions", href: "/outreach/sessions", icon: CalendarCheck }, */
        {
          label: "Field Capture",
          href: "/outreach/field-capture",
          icon: CheckSquare,
        } /* 
        { label: "Contacts", href: "/outreach/contacts", icon: Users },
        { label: "Follow-ups", href: "/outreach/follow-ups", icon: UserCheck }, */,
      );
    }
  }

  const pastoralItems: NavigationItem[] = [];
  if (!isMemberOnly && (canAccessPrayerInbox || canAccessTestimonies)) {
    if (canAccessPrayerInbox) {
      pastoralItems.push(
        {
          label:
            canonicalRole === "lead_pastor" || canonicalRole === "pastor"
              ? "Assigned Prayer Requests"
              : "Prayer Inbox",
          href:
            canonicalRole === "lead_pastor" || canonicalRole === "pastor"
              ? "/pastoral/assigned"
              : "/pastoral/prayers",
          icon: HeartHandshake,
        },
        {
          label: "Follow-Ups",
          href: "/pastoral/follow-ups",
          icon: CalendarCheck,
        },
      );
    }
    if (canAccessTestimonies) {
      pastoralItems.push({
        label: "Testimonies",
        href: "/pastoral/testimonies",
        icon: MessageSquare,
      });
    }
  }

  const financeItems: NavigationItem[] = [];
  if (canAccessFinancePortal) {
    financeItems.push(
      { label: "Finance Overview", href: "/finance", icon: HeartHandshake },
      {
        label: "Contributions",
        href: "/finance/contributions",
        icon: FileSpreadsheet,
      },
      {
        label: "Pending Verification",
        href: "/finance/pending",
        icon: CheckSquare,
      },
      {
        label: "Reconciliation",
        href: "/finance/reconciliation",
        icon: ShieldCheck,
      },
      { label: "Pledges", href: "/finance/pledges", icon: Target },
    );
  }

  const memberGivingItems: NavigationItem[] = [];
  if (givingEnabled && isLinkedToMember && perms.has("view_own_giving")) {
    memberGivingItems.push(
      { label: "My Giving", href: "/my-giving", icon: Wallet },
      { label: "My Pledges", href: "/my-pledges", icon: Target },
      {
        label: "Statements & Receipts",
        href: "/my-giving/statement",
        icon: Receipt,
      },
    );
  }

  const memberSupportItems: NavigationItem[] = [];
  if (isMemberOnly) {
    memberSupportItems.push(
      {
        label: "Submit Prayer Request",
        href: "/connect?type=prayer",
        icon: HeartHandshake,
      },
      {
        label: "Share Testimony",
        href: "/connect?type=testimony",
        icon: MessageSquare,
      },
    );
  }

  const adminItems: NavigationItem[] = [];
  if (perms.has("manage_users")) {
    adminItems.push(
      { label: "Users", href: "/admin/users", icon: ShieldCheck },
      {
        label: "Member Accounts",
        href: "/admin/member-accounts",
        icon: UserCheck,
      },
      { label: "Audit Log", href: "/admin/audit-log", icon: ClipboardList },
    );
  }
  adminItems.push({
    label: "Privacy & Data Protection",
    href: "/privacy",
    icon: Lock,
  });

  const pastoralSectionLabel =
    canonicalRole === "secretariat" ? "PASTORAL OPERATIONS" : "PASTORAL CARE";

  const navigationSections: NavigationSection[] = [
    mainSection,
    ...(churchManagementItems.length
      ? [{ label: "CHURCH MANAGEMENT", items: churchManagementItems }]
      : []),
    ...(outreachItems.length
      ? [{ label: "OUTREACH", items: outreachItems }]
      : []),
    ...(pastoralItems.length
      ? [{ label: pastoralSectionLabel, items: pastoralItems }]
      : []),
    ...(financeItems.length ? [{ label: "FINANCE", items: financeItems }] : []),
    ...(memberGivingItems.length
      ? [{ label: "GIVING", items: memberGivingItems }]
      : []),
    ...(memberSupportItems.length
      ? [{ label: "SUPPORT", items: memberSupportItems }]
      : []),
    { label: "ADMINISTRATION", items: adminItems },
  ];

  const isActive = (href: string) => {
    if (typeof location === "undefined") return false;
    const cleanHref = href.split("?")[0];
    if (
      cleanHref === "/dashboard" ||
      cleanHref === "/portal" ||
      cleanHref === "/finance" ||
      cleanHref === "/admin/giving" ||
      cleanHref === "/my-giving" ||
      cleanHref === "/my-pledges" ||
      cleanHref === "/outreach/dashboard"
    ) {
      return (
        location.pathname === cleanHref ||
        (cleanHref === "/outreach/dashboard" &&
          location.pathname === "/outreach/manage")
      );
    }
    return location.pathname.startsWith(cleanHref);
  };

  const initials =
    user?.name
      ?.split(" ")
      .map((part) => part[0])
      .join("")
      .slice(0, 2)
      .toUpperCase() ?? "PT";

  const organizationName = app?.organization || "Petra Church";

  return (
    <div className="shell">
      <aside className={`sidebar ${open ? "open" : ""}`}>
        <div className="brand">
          <div className="brand-main">
            <img
              className="brand-logo"
              src="/images/petra-logo.png"
              alt="Petra logo"
            />

            <div className="brand-copy">
              <strong>Petra Church CRM</strong>
              <small>{organizationName}</small>
            </div>
          </div>

          <button
            type="button"
            className="mobile-close"
            onClick={() => setOpen(false)}
            aria-label="Close navigation"
          >
            <X />
          </button>
        </div>

        <nav className="sidebar-navigation" aria-label="Primary navigation">
          {navigationSections.map((section) => (
            <div className="nav-section" key={section.label}>
              <div className="nav-section-label">{section.label}</div>

              <div className="nav-section-items">
                {section.items.map(({ label, href, icon: Icon }) => (
                  <Link
                    key={href}
                    href={href}
                    onClick={() => setOpen(false)}
                    className={isActive(href) ? "active" : ""}
                  >
                    <Icon />
                    <span>{label}</span>
                  </Link>
                ))}
              </div>
            </div>
          ))}
        </nav>

        <div className="sidebar-spacer" />

        <div className="sidebar-user">
          <span className="sidebar-user-avatar">{initials}</span>

          <div className="sidebar-user-details">
            <strong>{user?.name}</strong>
            <small>{user?.role}</small>
          </div>
        </div>
      </aside>

      <div className="main">
        <header className="topbar">
          <button
            type="button"
            className="menu"
            onClick={() => setOpen(true)}
            aria-label="Open navigation"
          >
            <Menu />
          </button>

          <div className="topbar-title">
            <h1>{title}</h1>
            <small>Petra Church CRM · {organizationName}</small>
          </div>

          <div className="top-actions">
            {canAccessChurchManagement && (
              <div className="global-search">
                <Search />

                <input
                  aria-label="Search the CRM"
                  placeholder="Search members..."
                  onKeyDown={(event) => {
                    if (event.key === "Enter") {
                      router.get("/members", {
                        search: event.currentTarget.value,
                      });
                    }
                  }}
                />
              </div>
            )}

            <button
              type="button"
              onClick={toggleTheme}
              aria-label="Toggle theme"
            >
              {dark ? <Sun /> : <Moon />}
            </button>

            <button
              type="button"
              className="logout"
              onClick={() => router.post("/logout")}
            >
              <LogOut />
              <span>Sign out</span>
            </button>
          </div>
        </header>

        <main className="content">
          {flash.success && (
            <div className="alert success">{flash.success}</div>
          )}

          {flash.status && <div className="alert success">{flash.status}</div>}

          {flash.error && <div className="alert error">{flash.error}</div>}

          {children}
        </main>

        <footer className="app-footer">
          <span>Petra Church CRM · Minimal & Trusted Ministry Workspace</span>
          <div className="app-footer-links">
            <Link href="/privacy">Privacy Policy</Link>
            <Link href="/terms">Terms of Use</Link>
          </div>
        </footer>
      </div>

      {open && (
        <button
          type="button"
          className="backdrop"
          onClick={() => setOpen(false)}
          aria-label="Close navigation"
        />
      )}
    </div>
  );
}
