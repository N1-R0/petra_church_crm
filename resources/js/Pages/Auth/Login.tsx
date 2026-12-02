import { Head, Link, useForm } from '@inertiajs/react';
import { Eye, EyeOff, HeartHandshake, ShieldCheck, Users } from 'lucide-react';
import { useState, type FormEvent } from 'react';
import { Button, Field, Input } from '@/Components/UI';

export default function Login() {
    const [show, setShow] = useState(false);
    const form = useForm({ email: '', password: '', remember: true });

    function submit(e: FormEvent) {
        e.preventDefault();
        form.post('/login', { onFinish: () => form.reset('password') });
    }

    return (
        <>
            <Head title="Sign in" />
            <div className="login">
                <section className="login-form">
                    <div className="login-box">
                        <div className="login-brand">
                            <img
                                className="login-logo"
                                src="/images/petra-logo.png"
                                alt="Petra logo"
                            />
                            <div>
                                <strong>Petra Church CRM</strong>
                                <small>Petra Church</small>
                            </div>
                        </div>

                        <div className="login-copy">
                            <p className="eyebrow">WELCOME BACK</p>
                            <h1>Care for your church community.</h1>
                            <p>Sign in to manage members, attendance, giving, and ministry follow-up.</p>
                        </div>

                        <form onSubmit={submit}>
                            <Field label="Email address" error={form.errors.email}>
                                <Input
                                    type="email"
                                    value={form.data.email}
                                    onChange={(e) => form.setData('email', e.target.value)}
                                    autoComplete="email"
                                    required
                                    autoFocus
                                />
                            </Field>

                            <Field label="Password" error={form.errors.password}>
                                <div className="password">
                                    <Input
                                        type={show ? 'text' : 'password'}
                                        value={form.data.password}
                                        onChange={(e) => form.setData('password', e.target.value)}
                                        autoComplete="current-password"
                                        required
                                    />
                                    <button
                                        type="button"
                                        onClick={() => setShow(!show)}
                                        aria-label="Toggle password visibility"
                                    >
                                        {show ? <EyeOff /> : <Eye />}
                                    </button>
                                </div>
                            </Field>

                            <div style={{ display: 'flex', justifyContent: 'space-between', alignItems: 'center' }}>
                                <label className="check">
                                    <input
                                        type="checkbox"
                                        checked={form.data.remember}
                                        onChange={(e) => form.setData('remember', e.target.checked)}
                                    />{' '}
                                    Keep me signed in
                                </label>
                                <Link href="/forgot-password" style={{ fontSize: '0.82rem', fontWeight: 700 }}>
                                    Forgot password?
                                </Link>
                            </div>

                            <Button type="submit" disabled={form.processing}>
                                {form.processing ? 'Signing in…' : 'Sign in'}
                            </Button>
                        </form>

                        <p className="login-note">
                            <ShieldCheck /> Credentials are authenticated by Laravel and protected with rate limiting and encrypted sessions.
                        </p>
                    </div>
                </section>

                <section className="login-visual">
                    <div>
                        <p className="eyebrow">PETRA CHURCH CRM</p>
                        <h2>One trusted place to know, serve, and care for every person.</h2>
                        <p>Support connected ministry, accountable stewardship, and thoughtful follow-up.</p>
                    </div>
                    <div className="visual-cards">
                        <article>
                            <Users />
                            <strong>Connected people</strong>
                            <span>Profiles, households, and member portal access</span>
                        </article>
                        <article>
                            <HeartHandshake />
                            <strong>Accountable stewardship</strong>
                            <span>Privacy-first NGN giving and pastoral care</span>
                        </article>
                    </div>
                </section>
            </div>
        </>
    );
}
