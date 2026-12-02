import { Head, Link, useForm, usePage } from "@inertiajs/react";
import axios from "axios";
import {
  ArrowRight,
  CalendarDays,
  CheckCircle2,
  Clock3,
  MapPin,
  Search,
  ShieldCheck,
  UserRoundPlus,
} from "lucide-react";
import { useEffect, useMemo, useRef, useState, type FormEvent } from "react";
import { FieldError } from "@/Components/UI";
import type { PageProps } from "@/types";
import "./Public.css";

type Session = {
  name: string;
  session_date: string;
  start_time: string;
  end_time: string;
  location: string;
  status: string;
  qr_token: string;
};

type Match = { id: string; name: string; initials: string; email?: string };

export default function CheckIn({ session }: { session: Session }) {
  const { flash } = usePage<PageProps>().props;
  const [tab, setTab] = useState<"member" | "new">("member");
  const [query, setQuery] = useState("");
  const [matches, setMatches] = useState<Match[]>([]);
  const [loading, setLoading] = useState(false);
  const [searchError, setSearchError] = useState(false);
  const searchRef = useRef<HTMLInputElement>(null);
  const firstNameRef = useRef<HTMLInputElement>(null);

  const check = useForm({ member_id: "" });
  const register = useForm({
    first_name: "",
    last_name: "",
    email: "",
    phone: "",
    address: "",
    age: "",
    gender: "prefer_not_to_say",
  });

  const active = session.status.toLowerCase() === "open";
  const busy = check.processing || register.processing;

  const formattedDate = useMemo(() => {
    const date = new Date(`${session.session_date}T00:00:00`);
    if (Number.isNaN(date.getTime())) return session.session_date;
    return new Intl.DateTimeFormat("en-NG", {
      weekday: "long",
      day: "numeric",
      month: "long",
      year: "numeric",
    }).format(date);
  }, [session.session_date]);

  useEffect(() => {
    const controller = new AbortController();
    const normalizedQuery = query.trim();

    const timer = window.setTimeout(async () => {
      if (normalizedQuery.length < 2) {
        setMatches([]);
        setLoading(false);
        setSearchError(false);
        return;
      }

      setLoading(true);
      setSearchError(false);
      try {
        const { data } = await axios.get(
          `/check-in/${session.qr_token}/members`,
          {
            params: { q: normalizedQuery },
            signal: controller.signal,
          },
        );
        setMatches(data.members ?? []);
      } catch (error) {
        if (!axios.isCancel(error)) {
          setMatches([]);
          setSearchError(true);
        }
      } finally {
        if (!controller.signal.aborted) setLoading(false);
      }
    }, 300);

    return () => {
      window.clearTimeout(timer);
      controller.abort();
    };
  }, [query, session.qr_token]);

  useEffect(() => {
    window.setTimeout(() => {
      if (tab === "member") searchRef.current?.focus();
      else firstNameRef.current?.focus();
    }, 0);
  }, [tab]);

  const registerSubmit = (e: FormEvent) => {
    e.preventDefault();
    register.post(`/check-in/${session.qr_token}/register`);
  };

  const checkMember = (match: Match) => {
    check.setData("member_id", match.id);
    check.post(`/check-in/${session.qr_token}`, {
      preserveScroll: true,
    });
  };

  return (
    <div className="petra-public pp-checkin-page">
      <Head title="Service & devotion check-in" />

      <header className="pp-header pp-container">
        <Link href="/" className="pp-brand" aria-label="Petra home">
          <img src="/images/petra-logo.png" alt="" />
          <span className="pp-brand-copy">
            <strong>Petra Church CRM</strong>
            <span>Petra Church</span>
          </span>
        </Link>
        <span className="pp-header-note">
          <ShieldCheck aria-hidden="true" /> Secure check-in
        </span>
      </header>

      <main className="pp-checkin-shell">
        <section className="pp-checkin-hero">
          <p className="pp-kicker">Welcome to Petra</p>
          <h1 className="pp-checkin-title">Service &amp; devotion check-in</h1>
          <p className="pp-checkin-lead">
            Find your member profile or register for today&apos;s session.
          </p>
        </section>

        <div className="pp-checkin-workspace">
          <aside
            className="pp-checkin-session-panel"
            aria-label="Today's session"
          >
            <div className="pp-checkin-session-topline">
              <p className="pp-kicker">Today&apos;s session</p>
              <span
                className={`pp-badge ${active ? "pp-badge--open" : "pp-badge--closed"}`}
              >
                {session.status}
              </span>
            </div>
            <h2>{session.name}</h2>
            <div className="pp-checkin-session-details">
              <span>
                <CalendarDays aria-hidden="true" />
                <span>{formattedDate}</span>
              </span>
              <span>
                <Clock3 aria-hidden="true" />
                <span>
                  {session.start_time.slice(0, 5)}–
                  {session.end_time.slice(0, 5)}
                </span>
              </span>
              <span>
                <MapPin aria-hidden="true" />
                <span>{session.location}</span>
              </span>
            </div>
            <div className="pp-checkin-session-note">
              <ShieldCheck aria-hidden="true" />
              <p>
                {active
                  ? "Check-in is open. Select your profile or register as a first-time guest."
                  : "This session is currently closed. Check-in actions are disabled."}
              </p>
            </div>
          </aside>

          {flash.success ? (
            <section
              className="pp-checkin-card pp-checkin-success"
              role="status"
            >
              <span className="pp-success-mark">
                <CheckCircle2 aria-hidden="true" />
              </span>
              <p className="pp-kicker">Check-in complete</p>
              <h2>{flash.success}</h2>
              <p>Thank you for joining us today at Petra Church.</p>
              <button
                type="button"
                className="pp-secondary-button"
                onClick={() => window.location.reload()}
              >
                Check in another person
              </button>
            </section>
          ) : (
            <section className="pp-checkin-card">
              <div
                className="pp-checkin-tabs"
                role="tablist"
                aria-label="Check-in type"
              >
                <button
                  type="button"
                  role="tab"
                  aria-selected={tab === "member"}
                  className={tab === "member" ? "active" : ""}
                  disabled={busy}
                  onClick={() => setTab("member")}
                >
                  I&apos;m a member
                </button>
                <button
                  type="button"
                  role="tab"
                  aria-selected={tab === "new"}
                  className={tab === "new" ? "active" : ""}
                  disabled={busy}
                  onClick={() => setTab("new")}
                >
                  I&apos;m new here
                </button>
              </div>

              {!active && (
                <div className="pp-alert pp-alert--error" role="alert">
                  This check-in session is not currently open.
                </div>
              )}
              {flash.error && (
                <div className="pp-alert pp-alert--error" role="alert">
                  {flash.error}
                </div>
              )}

              {tab === "member" ? (
                <section
                  className="pp-checkin-content"
                  aria-labelledby="member-search-heading"
                >
                  <div className="pp-section-heading">
                    <span className="pp-icon-box">
                      <Search aria-hidden="true" />
                    </span>
                    <div>
                      <h2 id="member-search-heading">Find your profile</h2>
                      <p>Enter at least two letters from your name or email.</p>
                    </div>
                  </div>

                  <label className="pp-field">
                    <span>Search for your name</span>
                    <span className="pp-search">
                      <Search aria-hidden="true" />
                      <input
                        ref={searchRef}
                        value={query}
                        onChange={(e) => setQuery(e.target.value)}
                        placeholder="Name or email"
                        autoComplete="name"
                      />
                    </span>
                  </label>

                  <div className="pp-search-feedback" aria-live="polite">
                    {loading && <p className="pp-empty">Searching…</p>}
                    {searchError && (
                      <p className="pp-empty">
                        We could not search right now. Please try again.
                      </p>
                    )}
                  </div>

                  <div className="pp-match-list">
                    {matches.map((match) => (
                      <button
                        type="button"
                        className="pp-match"
                        key={match.id}
                        disabled={!active || check.processing}
                        onClick={() => checkMember(match)}
                      >
                        <span className="pp-avatar">{match.initials}</span>
                        <span className="pp-match-copy">
                          <strong>{match.name}</strong>
                          <small>{match.email || "Email not shown"}</small>
                        </span>
                        <span className="pp-match-action">
                          {check.processing && check.data.member_id === match.id
                            ? "Checking in…"
                            : "Check in"}{" "}
                          <ArrowRight aria-hidden="true" />
                        </span>
                      </button>
                    ))}
                  </div>

                  {query.trim().length >= 2 &&
                    !loading &&
                    !searchError &&
                    !matches.length && (
                      <div className="pp-empty pp-empty--panel">
                        <strong>No matching member found.</strong>
                        <p>
                          Try another spelling or continue as a first-time
                          guest.
                        </p>
                        <button
                          type="button"
                          className="pp-secondary-button"
                          onClick={() => setTab("new")}
                        >
                          I&apos;m new here <ArrowRight aria-hidden="true" />
                        </button>
                      </div>
                    )}
                </section>
              ) : (
                <form className="pp-checkin-content" onSubmit={registerSubmit}>
                  <div className="pp-section-heading">
                    <span className="pp-icon-box">
                      <UserRoundPlus aria-hidden="true" />
                    </span>
                    <div>
                      <h2>Register and check in</h2>
                      <p>
                        Welcome. Tell us a little about yourself to join
                        today&apos;s session.
                      </p>
                    </div>
                  </div>

                  <fieldset className="pp-form-group">
                    <legend>Personal details</legend>
                    <div className="pp-grid-2">
                      <label className="pp-field">
                        <span>First name</span>
                        <input
                          ref={firstNameRef}
                          value={register.data.first_name}
                          onChange={(e) =>
                            register.setData("first_name", e.target.value)
                          }
                          autoComplete="given-name"
                          required
                        />
                        <FieldError message={register.errors.first_name} />
                      </label>
                      <label className="pp-field">
                        <span>Last name</span>
                        <input
                          value={register.data.last_name}
                          onChange={(e) =>
                            register.setData("last_name", e.target.value)
                          }
                          autoComplete="family-name"
                          required
                        />
                        <FieldError message={register.errors.last_name} />
                      </label>
                      <label className="pp-field">
                        <span>Email</span>
                        <input
                          type="email"
                          value={register.data.email}
                          onChange={(e) =>
                            register.setData("email", e.target.value)
                          }
                          autoComplete="email"
                          required
                        />
                        <FieldError message={register.errors.email} />
                      </label>
                      <label className="pp-field">
                        <span>
                          Phone <span className="pp-optional">Optional</span>
                        </span>
                        <input
                          type="tel"
                          value={register.data.phone}
                          onChange={(e) =>
                            register.setData("phone", e.target.value)
                          }
                          autoComplete="tel"
                        />
                        <FieldError message={register.errors.phone} />
                      </label>
                    </div>
                  </fieldset>

                  <fieldset className="pp-form-group">
                    <legend>Additional information</legend>
                    <div className="pp-grid-2">
                      <label className="pp-field pp-field--wide">
                        <span>Address</span>
                        <input
                          value={register.data.address}
                          onChange={(e) =>
                            register.setData("address", e.target.value)
                          }
                          autoComplete="street-address"
                          required
                        />
                        <FieldError message={register.errors.address} />
                      </label>
                      <label className="pp-field">
                        <span>Age</span>
                        <input
                          type="number"
                          min="1"
                          max="120"
                          value={register.data.age}
                          onChange={(e) =>
                            register.setData("age", e.target.value)
                          }
                          required
                        />
                        <FieldError message={register.errors.age} />
                      </label>
                      <label className="pp-field">
                        <span>Gender</span>
                        <select
                          value={register.data.gender}
                          onChange={(e) =>
                            register.setData("gender", e.target.value)
                          }
                        >
                          <option value="female">Female</option>
                          <option value="male">Male</option>
                          <option value="non_binary">Non-binary</option>
                          <option value="prefer_not_to_say">
                            Prefer not to say
                          </option>
                        </select>
                        <FieldError message={register.errors.gender} />
                      </label>
                    </div>
                  </fieldset>

                  <button
                    type="submit"
                    className="pp-submit"
                    disabled={!active || register.processing}
                  >
                    <UserRoundPlus aria-hidden="true" />{" "}
                    {register.processing
                      ? "Registering…"
                      : "Register and check in"}{" "}
                    {!register.processing && <ArrowRight aria-hidden="true" />}
                  </button>
                </form>
              )}
            </section>
          )}
        </div>
      </main>

      <footer className="pp-footer pp-container">
        Petra Church CRM · Your information is used only for church membership
        and care.
      </footer>
    </div>
  );
}
