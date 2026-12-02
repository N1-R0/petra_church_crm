import { Head, useForm } from "@inertiajs/react";
import { FormEvent, useState } from "react";
import { Button, Card, Field, Input } from "@/Components/UI";

type Props = {
    email: string;
    role: string;
    defaultName?: string;
};

export default function InvitationAccept({ email, role, defaultName = "" }: Props) {
    const form = useForm({
        name: defaultName,
        password: "",
        password_confirmation: "",
    });

    const [showPassword, setShowPassword] = useState(false);

    function submit(e: FormEvent) {
        e.preventDefault();
        form.post(window.location.pathname);
    }

    const formattedRole = role.charAt(0).toUpperCase() + role.slice(1).toLowerCase();

    return (
        <>
            <Head title="Accept invitation" />

            <main className="auth-page">
                <section className="auth-shell" style={{ width: "min(100%, 520px)" }}>
                    <div className="auth-brand">
                        <img
                            src="/images/petra-logo.png"
                            alt="Petra logo"
                        />
                        <div>
                            <strong>Petra Church CRM</strong>
                            <small>Petra Church</small>
                        </div>
                    </div>

                    <Card className="auth-card">
                        <p className="eyebrow">ACCOUNT INVITATION</p>
                        <h1>Complete your account</h1>
                        <p className="auth-copy">
                            Welcome to Petra Church CRM. Choose a secure password to finish activating your account.
                        </p>

                        <div
                            style={{
                                display: "grid",
                                gridTemplateColumns: "1fr auto",
                                gap: "12px",
                                padding: "12px 14px",
                                borderRadius: "10px",
                                background: "var(--surface-2)",
                                border: "1px solid var(--line)",
                                marginBottom: "20px",
                            }}
                        >
                            <div>
                                <small style={{ display: "block", fontSize: "0.7rem", textTransform: "uppercase" }}>
                                    Invited email
                                </small>
                                <strong>{email}</strong>
                            </div>
                            <div style={{ textAlign: "right" }}>
                                <small style={{ display: "block", fontSize: "0.7rem", textTransform: "uppercase" }}>
                                    Role
                                </small>
                                <span className="badge">{formattedRole}</span>
                            </div>
                        </div>

                        <form onSubmit={submit} className="auth-form">
                            <Field label="Full name" error={form.errors.name}>
                                <Input
                                    id="name"
                                    type="text"
                                    autoComplete="name"
                                    placeholder="Enter your full name"
                                    value={form.data.name}
                                    onChange={(e) => form.setData("name", e.target.value)}
                                    required
                                    autoFocus
                                />
                            </Field>

                            <Field
                                label="Password"
                                error={form.errors.password}
                                hint="Minimum 12 characters for your Petra Church CRM account."
                            >
                                <div className="password">
                                    <Input
                                        id="password"
                                        type={showPassword ? "text" : "password"}
                                        autoComplete="new-password"
                                        placeholder="Create a secure password"
                                        value={form.data.password}
                                        onChange={(e) => form.setData("password", e.target.value)}
                                        required
                                    />
                                    <button
                                        type="button"
                                        onClick={() => setShowPassword((v) => !v)}
                                        aria-label="Toggle password visibility"
                                        style={{ fontSize: "0.75rem", fontWeight: 700 }}
                                    >
                                        {showPassword ? "Hide" : "Show"}
                                    </button>
                                </div>
                            </Field>

                            <Field label="Confirm password">
                                <Input
                                    id="password_confirmation"
                                    type={showPassword ? "text" : "password"}
                                    autoComplete="new-password"
                                    placeholder="Confirm your password"
                                    value={form.data.password_confirmation}
                                    onChange={(e) => form.setData("password_confirmation", e.target.value)}
                                    required
                                />
                            </Field>

                            <Button type="submit" disabled={form.processing}>
                                {form.processing ? "Activating account..." : "Activate Petra account"}
                            </Button>
                        </form>
                    </Card>

                    <p className="auth-footer">Petra Church CRM · Petra Church</p>
                </section>
            </main>
        </>
    );
}
