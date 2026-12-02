<?php

namespace Tests\Feature;

use App\Models\AuditLog;
use App\Models\Donation;
use App\Models\Member;
use App\Models\OutreachContact;
use App\Models\OutreachSession;
use App\Models\PrayerRequest;
use App\Models\Testimony;
use App\Models\User;
use App\Notifications\NewPrayerRequestNotification;
use App\Notifications\OutreachSessionScheduledNotification;
use Database\Seeders\StagingSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class PetraStagingReadinessTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        config([
            'features.outreach' => true,
            'features.prayer' => true,
            'features.testimonies' => true,
            'features.giving' => true,
            'features.donations' => true,
            'features.finance_portal' => true,
        ]);
    }

    public function test_role_matrix_and_finance_privacy_isolation_across_all_nine_roles(): void
    {
        $memberProfile = Member::create([
            'first_name' => 'Kemi',
            'last_name' => 'Oluwafemi',
            'email' => 'kemi.finance@petra.org.ng',
            'status' => 'active',
            'role' => 'member',
        ]);

        Donation::create([
            'member_id' => $memberProfile->id,
            'donor_type' => 'member',
            'contribution_type' => 'Tithe',
            'fund' => 'Tithe',
            'amount' => 150000,
            'currency' => 'NGN',
            'donation_date' => now()->toDateString(),
            'payment_method' => 'Bank Transfer',
            'status' => 'Verified',
        ]);

        $generalAdmin = User::factory()->create(['role' => 'general_admin']);
        $financeAdmin = User::factory()->create(['role' => 'finance_admin']);
        $accountsOfficer = User::factory()->create(['role' => 'accounts_officer']);
        $leadPastor = User::factory()->create(['role' => 'lead_pastor']);
        $pastor = User::factory()->create(['role' => 'pastor']);
        $secretariat = User::factory()->create(['role' => 'secretariat']);
        $outreachOfficer = User::factory()->create(['role' => 'outreach_officer']);
        $staff = User::factory()->create(['role' => 'staff']);
        $memberUser = User::factory()->create(['role' => 'member', 'member_id' => $memberProfile->id]);

        // Non-finance roles must receive 403 on Finance Portal & Finance Exports
        foreach ([$generalAdmin, $leadPastor, $pastor, $secretariat, $outreachOfficer, $staff, $memberUser] as $nonFinance) {
            $this->actingAs($nonFinance)->get('/finance')->assertForbidden();
            $this->actingAs($nonFinance)->get('/finance/contributions')->assertForbidden();
            $this->actingAs($nonFinance)->get('/finance/reconciliation')->assertForbidden();
            $this->actingAs($nonFinance)->get('/finance/export')->assertForbidden();
        }

        // General Admin and Lead Pastor must receive NO Giving amounts on Dashboard or Member Profile props
        foreach ([$generalAdmin, $leadPastor, $pastor] as $nonFinanceViewer) {
            $this->actingAs($nonFinanceViewer)
                ->get('/dashboard')
                ->assertOk()
                ->assertInertia(fn ($page) => $page
                    ->where('showDonations', false)
                    ->where('metrics.givingYtd', null)
                );

            $this->actingAs($nonFinanceViewer)
                ->get("/members/{$memberProfile->id}")
                ->assertOk()
                ->assertInertia(fn ($page) => $page
                    ->where('showDonations', false)
                    ->missing('member.donations')
                )
                ->assertDontSee('150000');
        }

        // General Admin can manage Users & Audit Log, but cannot demote final active administrator
        $this->actingAs($generalAdmin)->get('/admin/users')->assertOk();
        $this->actingAs($generalAdmin)->get('/admin/audit-log')->assertOk();
        $this->actingAs($generalAdmin)
            ->patch("/admin/users/{$generalAdmin->id}/role", ['role' => 'staff'])
            ->assertSessionHasErrors('role');

        // Accounts Officer can access Finance Overview & Reconciliation, but denied Users Admin
        $this->actingAs($accountsOfficer)->get('/finance')->assertOk();
        $this->actingAs($accountsOfficer)->get('/finance/reconciliation')->assertOk();
        $this->actingAs($accountsOfficer)->get('/admin/users')->assertForbidden();

        // Finance Admin can access Finance Portal & named contributions (audited), and denied Users Admin
        $this->actingAs($financeAdmin)->get('/finance')->assertOk();
        $this->actingAs($financeAdmin)->get('/finance/contributions?named=1')->assertOk();
        $this->actingAs($financeAdmin)->get('/admin/users')->assertForbidden();

        $this->assertDatabaseHas('audit_logs', [
            'user_id' => $financeAdmin->id,
            'event' => 'named_contribution_accessed',
        ]);
    }

    public function test_unified_connect_prayer_testimony_secretariat_redaction_and_exports(): void
    {
        Notification::fake();

        $leadPastor = User::factory()->create(['role' => 'lead_pastor']);
        $secretariat = User::factory()->create(['role' => 'secretariat']);
        $financeAdmin = User::factory()->create(['role' => 'finance_admin']);
        $staff = User::factory()->create(['role' => 'staff']);

        $memberA = Member::create([
            'first_name' => 'Ayo',
            'last_name' => 'Balogun',
            'email' => 'ayo@petra.org.ng',
            'phone' => '08031112222',
            'status' => 'active',
            'role' => 'member',
        ]);
        $memberB = Member::create([
            'first_name' => 'Other',
            'last_name' => 'Member',
            'email' => 'other@petra.org.ng',
            'status' => 'active',
            'role' => 'member',
        ]);
        $memberUserA = User::factory()->create(['role' => 'member', 'member_id' => $memberA->id, 'email' => $memberA->email]);

        // Public /connect loads
        $this->get('/connect')->assertOk()->assertInertia(fn ($p) => $p->component('Public/Connect'));

        // Guest submits Prayer Request
        $this->post('/connect', [
            'submission_type' => 'prayer',
            'guest_name' => 'Guest Esther',
            'guest_phone' => '08051112222',
            'guest_email' => 'esther@example.com',
            'area' => 'Ikeja',
            'category' => 'Healing & Health',
            'confidentiality_level' => 'Pastoral Restricted',
            'request_text' => 'Confidential medical surgery prayer request.',
            'contact_requested' => true,
            'preferred_contact_method' => 'Phone / Call',
            'privacy_acknowledged' => true,
        ])->assertRedirect();

        // Safe email notification sent to Lead Pastor & Secretariat without sensitive prayer text
        Notification::assertSentOnDemand(NewPrayerRequestNotification::class, function (NewPrayerRequestNotification $n, $channels, $notifiable) {
            $mail = $n->toMail($notifiable)->render();
            $this->assertStringNotContainsString('Confidential medical surgery prayer request.', (string) $mail);

            return true;
        });

        // Prayer text must NEVER appear in AuditLog
        $auditDump = AuditLog::all()->map(fn ($a) => json_encode($a->toArray()))->implode(' ');
        $this->assertStringNotContainsString('Confidential medical surgery prayer request.', $auditDump);

        // Authenticated Member submits Prayer Request with spoofed member_id -> must link to memberA, NOT memberB
        $this->actingAs($memberUserA)->post('/connect', [
            'submission_type' => 'prayer',
            'member_id' => $memberB->id,
            'category' => 'Spiritual Growth',
            'confidentiality_level' => 'Pastoral Restricted',
            'request_text' => 'Member A personal growth prayer.',
            'contact_requested' => false,
            'privacy_acknowledged' => true,
        ])->assertRedirect();

        $memberPrayer = PrayerRequest::where('member_id', $memberA->id)->firstOrFail();
        $this->assertSame(0, PrayerRequest::where('member_id', $memberB->id)->count());

        // Ordinary Staff & Finance Admin denied Prayer Inbox & restricted prayer text
        $this->actingAs($staff)->get('/pastoral/prayers')->assertForbidden();
        $this->actingAs($financeAdmin)->get('/pastoral/prayers')->assertForbidden();
        $this->actingAs($staff)->get('/pastoral/prayers/export')->assertForbidden();

        // Secretariat can view operational Prayer Inbox, but restricted text is redacted
        $this->actingAs($secretariat)
            ->get('/pastoral/prayers')
            ->assertOk()
            ->assertInertia(fn ($page) => $page
                ->component('Pastoral/PrayerInbox')
                ->where('canSeeRestrictedText', false)
                ->where('prayers.0.request_text', 'Restricted Prayer Request')
            )
            ->assertDontSee('Confidential medical surgery prayer request.');

        // Lead Pastor sees full prayer text and can assign & follow up
        $this->actingAs($leadPastor)
            ->get('/pastoral/prayers')
            ->assertOk()
            ->assertInertia(fn ($page) => $page
                ->where('canSeeRestrictedText', true)
            );

        $this->actingAs($leadPastor)
            ->post("/pastoral/prayers/{$memberPrayer->id}", [
                'action' => 'schedule_followup',
                'assigned_to' => $leadPastor->id,
                'follow_up_due_at' => now()->addDay()->toDateString(),
                'pastoral_notes' => 'Internal private pastoral note.',
            ])
            ->assertRedirect();

        // Filtered CSV & PDF exports work, exclude phone/email/internal notes, and are audited
        $csvRes = $this->actingAs($secretariat)->get('/pastoral/prayers/export?format=csv&mode=prayer_session');
        $csvRes->assertOk();
        $csvBody = $csvRes->streamedContent();
        $this->assertStringNotContainsString('08051112222', $csvBody);
        $this->assertStringNotContainsString('esther@example.com', $csvBody);
        $this->assertStringNotContainsString('Internal private pastoral note.', $csvBody);

        $pdfRes = $this->actingAs($leadPastor)->get('/pastoral/prayers/export?format=pdf&mode=prayer_session');
        $pdfRes->assertOk();
        $this->assertStringStartsWith('%PDF-1.4', $pdfRes->getContent());

        $this->assertDatabaseHas('audit_logs', ['event' => 'prayer_export_generated']);

        // Guest Testimony submission does not auto-publish; publication requires consent + approval
        $this->post('/connect', [
            'submission_type' => 'testimony',
            'guest_name' => 'Brother Dan',
            'category' => 'Healing',
            'testimony_text' => 'God healed me completely.',
            'publication_consent' => false,
            'contact_consent' => true,
            'privacy_acknowledged' => true,
        ])->assertRedirect();

        $testimony = Testimony::firstOrFail();
        $this->assertSame('Submitted', $testimony->status);

        $this->actingAs($leadPastor)
            ->post("/pastoral/testimonies/{$testimony->id}/review", ['status' => 'Published'])
            ->assertSessionHasErrors('status');

        $this->actingAs($leadPastor)
            ->post("/pastoral/testimonies/{$testimony->id}/review", ['status' => 'Approved', 'redacted_text' => 'Healed completely.'])
            ->assertRedirect();
        $this->assertSame('Approved', $testimony->fresh()->status);

        // Pastoral Support history visible to Lead Pastor on Member Profile, hidden from Staff & Finance Admin
        $this->actingAs($leadPastor)
            ->get("/members/{$memberA->id}")
            ->assertOk()
            ->assertInertia(fn ($page) => $page->where('can.viewPastoralSupport', true));

        $this->actingAs($staff)
            ->get("/members/{$memberA->id}")
            ->assertOk()
            ->assertInertia(fn ($page) => $page->where('can.viewPastoralSupport', false)->where('pastoralSupport', null));
    }

    public function test_member_photo_validation_blocks_non_images_and_stores_valid_images_privately(): void
    {
        Storage::fake('local');
        $admin = User::factory()->create(['role' => 'general_admin']);
        $member = Member::create([
            'first_name' => 'Photo',
            'last_name' => 'Member',
            'status' => 'active',
            'role' => 'member',
        ]);

        // Reject disguised non-image file
        $fakePhp = UploadedFile::fake()->create('shell.php', 50, 'application/x-php');
        $this->actingAs($admin)
            ->post("/members/{$member->id}/photo", ['photo' => $fakePhp])
            ->assertSessionHasErrors('photo');

        // Accept valid PNG image (real 1x1 PNG bytes, independent of GD extension)
        $pngBytes = base64_decode('iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAQAAAC1HAwCAAAAC0lEQVR42mNk+A8AAQUBAScY42YAAAAASUVORK5CYII=');
        $validPng = UploadedFile::fake()->createWithContent('passport.png', $pngBytes);
        $this->actingAs($admin)
            ->post("/members/{$member->id}/photo", ['photo' => $validPng])
            ->assertRedirect();

        $member->refresh();
        $this->assertStringStartsWith('private:passports/', (string) $member->passport_photo);
    }

    public function test_outreach_field_capture_two_person_warning_notifications_and_staging_seeder(): void
    {
        Notification::fake();

        $generalAdmin = User::factory()->create(['role' => 'general_admin']);
        $outreachOfficer = User::factory()->create(['role' => 'outreach_officer']);
        $memberUser = User::factory()->create(['role' => 'member']);

        // Schedule Session with 1 officer -> triggers warning (< 2) without blocking, and notifies assigned officer
        $this->actingAs($generalAdmin)
            ->post('/outreach/sessions', [
                'title' => 'Ikeja Morning Outreach',
                'outreach_date' => now()->addDay()->toDateString(),
                'location' => 'Ikeja',
                'status' => 'Active',
                'is_default_public' => true,
                'lead_user_id' => $outreachOfficer->id,
            ])
            ->assertRedirect();

        $session = OutreachSession::where('title', 'Ikeja Morning Outreach')->firstOrFail();
        $this->assertFalse($session->hasMinimumTwoPersonTeam());
        Notification::assertSentOnDemand(OutreachSessionScheduledNotification::class);

        // Cancelled session sends no reminder
        $cancelledSession = OutreachSession::create([
            'title' => 'Cancelled Session',
            'outreach_date' => now()->addDay()->toDateString(),
            'location' => 'Yaba',
            'status' => 'Cancelled',
            'lead_user_id' => $outreachOfficer->id,
        ]);
        Notification::fake();
        $this->artisan('petra:outreach-reminders')->assertExitCode(0);
        $this->assertNull($cancelledSession->fresh()->reminder_24h_sent_at);

        // Member denied Field Capture; Outreach Officer allowed
        $this->actingAs($memberUser)->get('/outreach/field-capture')->assertForbidden();
        $this->actingAs($outreachOfficer)
            ->get('/outreach/field-capture')
            ->assertOk()
            ->assertInertia(fn ($page) => $page
                ->component('Outreach/FieldCapture')
                ->where('activeSession.team_warning', 'Staffing Attention Required (Recommended: 2 or more officers)')
            );

        // Field Capture derives captured_by from authenticated user (ignores spoofed captured_by)
        $this->actingAs($outreachOfficer)
            ->post('/outreach/field-capture', [
                'outreach_session_id' => $session->id,
                'captured_by' => $generalAdmin->id,
                'full_name' => 'Field Prospect',
                'phone' => '0806 555 4433',
                'email' => 'FIELD@EXAMPLE.COM',
                'area' => 'Ikeja',
                'follow_up_consent' => true,
                'pastoral_contact_consent' => false,
                'promotional_consent' => false,
            ])
            ->assertRedirect();

        $contact = OutreachContact::where('normalized_email', 'field@example.com')->firstOrFail();
        $this->assertSame('+2348065554433', $contact->normalized_phone);
        $this->assertDatabaseHas('outreach_encounters', [
            'outreach_contact_id' => $contact->id,
            'outreach_session_id' => $session->id,
            'captured_by' => $outreachOfficer->id,
        ]);

        // Run StagingSeeder to verify synthetic personas & records seed cleanly
        $this->seed(StagingSeeder::class);
        $this->assertDatabaseHas('users', ['email' => 'accounts-officer@petra-test.invalid', 'role' => 'accounts_officer']);
        $this->assertDatabaseHas('users', ['email' => 'secretariat@petra-test.invalid', 'role' => 'secretariat']);
    }
}
