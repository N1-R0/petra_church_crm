<?php

namespace App\Http\Controllers;

use App\Models\DpiaRegister;
use App\Models\PrivacyRequest;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Schema;
use Inertia\Inertia;

class PrivacyController extends Controller
{
    public function showPrivacy(Request $request)
    {
        $this->ensureDpiaDraftsExist();

        $dpiaEntries = Schema::hasTable('dpia_register')
            ? DpiaRegister::query()->orderByDesc('updated_at')->get()
            : collect();

        $privacyRequests = ($request->user()?->role === 'admin' && Schema::hasTable('privacy_requests'))
            ? PrivacyRequest::with('user:id,name,email')->orderByDesc('created_at')->limit(25)->get()
            : collect();

        return Inertia::render('Privacy/Privacy', [
            'dpiaEntries' => $dpiaEntries,
            'privacyRequests' => $privacyRequests,
            'isAdmin' => $request->user()?->role === 'admin',
            'acknowledgedAt' => $request->user()?->privacy_acknowledged_at?->toISOString(),
        ]);
    }

    public function showTerms()
    {
        return Inertia::render('Privacy/Terms');
    }

    public function acknowledge(Request $request)
    {
        $user = $request->user();
        if (! $user) {
            abort(403);
        }

        $user->forceFill([
            'privacy_notice_version' => $request->input('privacy_notice_version', 'v2-petra'),
            'privacy_acknowledged_at' => now(),
            'terms_version' => $request->input('terms_version', 'v2-petra'),
            'terms_accepted_at' => now(),
        ])->save();

        return back()->with('success', 'Privacy acknowledgement saved.');
    }

    protected function ensureDpiaDraftsExist(): void
    {
        if (! Schema::hasTable('dpia_register')) {
            return;
        }

        $drafts = [
            [
                'title' => 'Financial Giving and Reconciliation',
                'owner' => 'Petra Finance & Data Protection Office',
                'status' => 'DRAFT – REQUIRES ORGANIZATIONAL REVIEW',
                'summary' => 'Data Protection Impact Assessment (DPIA) covering self-reported and verified church contributions in NGN, external and anonymous donors, pledges, statements, receipts, and financial reconciliation workflows.',
                'review_notes' => implode("\n", [
                    'STATUS: DRAFT – REQUIRES ORGANIZATIONAL REVIEW',
                    'IDENTIFIED RISKS: Accidental cross-member Giving access; donor surveillance; donation-based pastoral bias; financial-record inaccuracies; unauthorized exports; account takeover.',
                    'TECHNICAL & ORGANIZATIONAL CONTROLS: Strict role separation denying General Admin, Lead Pastor, Pastor, Secretariat, Outreach Officer, and Staff from Finance Portal and named donor records; member-own-data enforcement; separation of Self-Reported vs Verified records; audited named reconciliation access; non-destructive correction/reversal workflows.',
                    'RETENTION PLACEHOLDER: Subject to formal church governance and Nigerian statutory accounting/financial record retention approval.',
                ]),
            ],
            [
                'title' => 'Prayer Requests and Pastoral Follow-Up',
                'owner' => 'Petra Pastoral Care & Data Protection Office',
                'status' => 'DRAFT – REQUIRES ORGANIZATIONAL REVIEW',
                'summary' => 'Data Protection Impact Assessment (DPIA) covering unified /connect prayer requests, guest and member submissions, confidentiality levels, Secretariat routing redaction, pastoral follow-up, and CSV/PDF exports.',
                'review_notes' => implode("\n", [
                    'STATUS: DRAFT – REQUIRES ORGANIZATIONAL REVIEW',
                    'IDENTIFIED RISKS: Sensitive prayer disclosure to unauthorized staff or Finance users; leakage of prayer text in email notifications or audit logs; unredacted exports.',
                    'TECHNICAL & ORGANIZATIONAL CONTROLS: Confidentiality classifications; server-side redaction for Secretariat unless explicitly permitted; exclusion of prayer text from email notifications and AuditLog metadata; privacy-aware Prayer Session CSV/PDF exports excluding phone/email/notes.',
                    'RETENTION PLACEHOLDER: Subject to formal pastoral care confidentiality policy and organizational review.',
                ]),
            ],
            [
                'title' => 'Testimonies and Publication',
                'owner' => 'Petra Pastoral Care & Communications Office',
                'status' => 'DRAFT – REQUIRES ORGANIZATIONAL REVIEW',
                'summary' => 'Data Protection Impact Assessment (DPIA) covering guest and member testimony submissions, internal review, redaction, and explicit publication consent enforcement.',
                'review_notes' => implode("\n", [
                    'STATUS: DRAFT – REQUIRES ORGANIZATIONAL REVIEW',
                    'IDENTIFIED RISKS: Accidental automatic publication of personal testimonies; exposure of guest/member contact details.',
                    'TECHNICAL & ORGANIZATIONAL CONTROLS: Automatic publication disabled; requires explicit publication_consent plus authorized review approval and optional redaction; contact details excluded from exports.',
                    'RETENTION PLACEHOLDER: Subject to formal church communications retention review.',
                ]),
            ],
            [
                'title' => 'Evangelism and Field Capture',
                'owner' => 'Petra Outreach & Data Protection Office',
                'status' => 'DRAFT – REQUIRES ORGANIZATIONAL REVIEW',
                'summary' => 'Data Protection Impact Assessment (DPIA) covering permanent public outreach capture (/outreach), officer field capture (/outreach/field-capture), two-person team workflow, purpose-specific consent, duplicate detection, and member conversion.',
                'review_notes' => implode("\n", [
                    'STATUS: DRAFT – REQUIRES ORGANIZATIONAL REVIEW',
                    'IDENTIFIED RISKS: Unauthorized disclosure of outreach contact data; unwanted promotional contact; duplicate people records; incorrect member conversion.',
                    'TECHNICAL & ORGANIZATIONAL CONTROLS: Separate OutreachContact entity; purpose-specific ConsentRecord history; immediate Do Not Contact suppression; strong-identifier duplicate detection without name-only auto-merge; server-derived captured_by.',
                    'RETENTION PLACEHOLDER: Subject to formal church governance and Nigerian Data Protection Act (NDPA) retention schedule review.',
                ]),
            ],
            [
                'title' => 'Member Profile Photos',
                'owner' => 'Petra Administration & Data Protection Office',
                'status' => 'DRAFT – REQUIRES ORGANIZATIONAL REVIEW',
                'summary' => 'Data Protection Impact Assessment (DPIA) covering optional member passport/profile photographs used for pastoral recognition.',
                'review_notes' => implode("\n", [
                    'STATUS: DRAFT – REQUIRES ORGANIZATIONAL REVIEW',
                    'IDENTIFIED RISKS: Executable file upload; public exposure of member images; inclusion in bulk exports.',
                    'TECHNICAL & ORGANIZATIONAL CONTROLS: Strict JPEG/PNG/WebP MIME and image-header validation; 2 MB max size; UUID filenames stored in private local storage served via authorized route; excluded from bulk exports.',
                    'RETENTION PLACEHOLDER: Subject to formal membership photo retention policy.',
                ]),
            ],
            [
                'title' => 'Staging Environment',
                'owner' => 'Petra Engineering & Data Protection Office',
                'status' => 'DRAFT – REQUIRES ORGANIZATIONAL REVIEW',
                'summary' => 'Data Protection Impact Assessment (DPIA) covering isolated staging infrastructure, separate Supabase database, separate APP_KEY, Mailtrap sandbox, and synthetic StagingSeeder data.',
                'review_notes' => implode("\n", [
                    'STATUS: DRAFT – REQUIRES ORGANIZATIONAL REVIEW',
                    'IDENTIFIED RISKS: Leakage of production member/giving/prayer data into staging; cross-environment credential reuse.',
                    'TECHNICAL & ORGANIZATIONAL CONTROLS: Separate staging Supabase project, APP_KEY, Mailtrap sandbox, and synthetic-only StagingSeeder with clearly fictional personas.',
                    'RETENTION PLACEHOLDER: Staging test records reset on staging refresh cycles per engineering policy.',
                ]),
            ],
        ];

        foreach ($drafts as $draft) {
            DpiaRegister::updateOrCreate(
                ['title' => $draft['title']],
                $draft
            );
        }
    }
}
