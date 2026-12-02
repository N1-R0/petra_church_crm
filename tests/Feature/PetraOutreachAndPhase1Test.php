<?php

namespace Tests\Feature;

use App\Models\AuditLog;
use App\Models\ConsentRecord;
use App\Models\Donation;
use App\Models\ExternalDonor;
use App\Models\Member;
use App\Models\OutreachContact;
use App\Models\OutreachEncounter;
use App\Models\OutreachFollowUp;
use App\Models\OutreachSession;
use App\Models\PrayerRequest;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Notification;
use Tests\TestCase;

class PetraOutreachAndPhase1Test extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        config(['features.giving' => true, 'features.donations' => true]);
    }

    public function test_public_outreach_form_loads_at_permanent_url_without_member_question_and_submissions_succeed(): void
    {
        $session = OutreachSession::create([
            'title' => 'Yaba Street Evangelism',
            'outreach_date' => now()->toDateString(),
            'location' => 'Yaba',
            'status' => 'Active',
            'is_default_public' => true,
        ]);

        $this->get('/outreach')
            ->assertOk()
            ->assertInertia(fn ($page) => $page
                ->component('Public/Outreach')
                ->where('activeSession.title', 'Yaba Street Evangelism')
            );

        // Require at least name, phone, or email
        $this->post('/outreach', [
            'area' => 'Yaba',
            'follow_up_consent' => true,
            'pastoral_contact_consent' => false,
            'promotional_consent' => false,
            'privacy_acknowledged' => true,
        ])->assertSessionHasErrors('full_name');

        // Submit partial record (phone + area, no email) with explicit consent choices
        $this->post('/outreach', [
            'full_name' => 'Ibrahim Musa',
            'phone' => '0803 123 4567',
            'email' => '',
            'area' => 'Yaba, Lagos',
            'preferred_contact_method' => 'WhatsApp',
            'follow_up_consent' => true,
            'promotional_consent' => false,
            'pastoral_contact_consent' => true,
            'prayer_request_details' => 'Please pray for my mother health recovery.',
            'support_needs' => 'Met near bus stop.',
            'privacy_acknowledged' => true,
        ])->assertRedirect();

        // Outreach Contact created separately from Member
        $this->assertSame(0, Member::count());
        $this->assertSame(1, OutreachContact::count());

        $contact = OutreachContact::firstOrFail();
        $this->assertSame('Ibrahim Musa', $contact->full_name);
        $this->assertSame('+2348031234567', $contact->normalized_phone);
        $this->assertSame('Follow-up Required', $contact->status);
        $this->assertTrue($contact->follow_up_consent);
        $this->assertFalse($contact->promotional_consent);
        $this->assertTrue($contact->pastoral_contact_consent);

        // Encounter linked to active session
        $this->assertDatabaseHas('outreach_encounters', [
            'outreach_contact_id' => $contact->id,
            'outreach_session_id' => $session->id,
            'location' => 'Yaba, Lagos',
        ]);

        // Consent records stored separately by purpose
        $this->assertDatabaseHas('consent_records', [
            'outreach_contact_id' => $contact->id,
            'purpose' => ConsentRecord::PURPOSE_FOLLOW_UP,
            'granted' => 1,
        ]);
        $this->assertDatabaseHas('consent_records', [
            'outreach_contact_id' => $contact->id,
            'purpose' => ConsentRecord::PURPOSE_PROMOTIONAL,
            'granted' => 0,
        ]);

        // Restricted prayer request created and redacted from audit logs
        $prayer = PrayerRequest::firstOrFail();
        $this->assertTrue($prayer->restricted);
        $this->assertSame('Please pray for my mother health recovery.', $prayer->request_text);

        $auditPayloads = AuditLog::all()->map(fn ($a) => json_encode($a->toArray()))->implode(' ');
        $this->assertStringNotContainsString('mother health recovery', $auditPayloads);
    }

    public function test_duplicate_detection_flags_normalized_phone_or_email_but_never_auto_merges_name_only(): void
    {
        $existingContact = OutreachContact::create([
            'full_name' => 'Grace Okafor',
            'phone' => '08099887766',
            'email' => 'grace@example.com',
            'area' => 'Ikeja',
            'status' => 'New',
        ]);

        // Name-only match with different phone/email must NOT flag or auto-merge
        $this->post('/outreach', [
            'full_name' => 'Grace Okafor',
            'phone' => '08011223344',
            'email' => 'othergrace@example.com',
            'area' => 'Ikeja',
            'follow_up_consent' => true,
            'pastoral_contact_consent' => false,
            'promotional_consent' => false,
            'privacy_acknowledged' => true,
        ])->assertRedirect();

        $secondContact = OutreachContact::where('email', 'othergrace@example.com')->firstOrFail();
        $this->assertFalse($secondContact->possible_match_flag);
        $this->assertTrue($existingContact->id !== $secondContact->id);

        // Normalized phone match (+2348099887766 vs 08099887766) flags Possible Match without overwriting
        $this->post('/outreach', [
            'full_name' => 'Grace O.',
            'phone' => '+234 809 988 7766',
            'area' => 'Ikeja',
            'follow_up_consent' => true,
            'pastoral_contact_consent' => false,
            'promotional_consent' => false,
            'privacy_acknowledged' => true,
        ])->assertRedirect();

        $flaggedContact = OutreachContact::where('full_name', 'Grace O.')->firstOrFail();
        $this->assertTrue($flaggedContact->possible_match_flag);
        $this->assertSame($existingContact->id, $flaggedContact->possible_match_contact_id);
        $this->assertDatabaseHas('audit_logs', [
            'event' => 'outreach_duplicate_match_flagged',
        ]);
    }

    public function test_promotional_consent_filtering_and_do_not_contact_enforcement(): void
    {
        Mail::fake();

        $outreachOfficer = User::factory()->create(['role' => 'outreach_officer']);

        $optedIn = OutreachContact::create([
            'full_name' => 'Opted In Contact',
            'phone' => '08020000001',
            'email' => 'optedin@example.com',
            'area' => 'Ogba',
            'status' => 'Contacted',
            'follow_up_consent' => true,
            'promotional_consent' => true,
        ]);

        $optedOutPromo = OutreachContact::create([
            'full_name' => 'FollowUp Only Contact',
            'phone' => '08020000002',
            'email' => 'followuponly@example.com',
            'area' => 'Ogba',
            'status' => 'Contacted',
            'follow_up_consent' => true,
            'promotional_consent' => false,
        ]);

        $doNotContact = OutreachContact::create([
            'full_name' => 'DNC Contact',
            'phone' => '08020000003',
            'email' => 'dnc@example.com',
            'area' => 'Ogba',
            'status' => 'Do Not Contact',
            'follow_up_consent' => true,
            'promotional_consent' => true,
        ]);

        $this->assertTrue($optedIn->isEligibleForPromotionalBroadcast());
        $this->assertFalse($optedOutPromo->isEligibleForPromotionalBroadcast());
        $this->assertFalse($doNotContact->isEligibleForPromotionalBroadcast());

        $this->actingAs($outreachOfficer)
            ->post('/outreach/campaigns', [
                'subject' => 'Youth Revival Night',
                'message' => 'Join us this Friday at 5pm.',
            ])
            ->assertRedirect();

        $this->assertDatabaseHas('audit_logs', [
            'user_id' => $outreachOfficer->id,
            'event' => 'campaign_initiated',
        ]);

        // Withdraw promotional consent on optedIn contact
        $this->actingAs($outreachOfficer)
            ->patch("/outreach/contacts/{$optedIn->id}/consent", [
                'purpose' => ConsentRecord::PURPOSE_PROMOTIONAL,
                'granted' => false,
            ])
            ->assertRedirect();

        $this->assertFalse($optedIn->fresh()->isEligibleForPromotionalBroadcast());
    }

    public function test_prayer_request_privacy_denies_general_staff_and_allows_pastor_and_admin(): void
    {
        $contact = OutreachContact::create([
            'full_name' => 'Confidential Seeker',
            'phone' => '08055554444',
            'area' => 'Lekki',
            'status' => 'New',
        ]);

        $prayer = PrayerRequest::create([
            'outreach_contact_id' => $contact->id,
            'request_text' => 'Highly sensitive family situation.',
            'restricted' => true,
            'status' => 'Open',
        ]);

        $outreachOfficer = User::factory()->create(['role' => 'outreach_officer']);
        $pastor = User::factory()->create(['role' => 'pastor']);
        $memberUser = User::factory()->create(['role' => 'member']);

        // Regular member cannot access /outreach/manage at all
        $this->actingAs($memberUser)->get('/outreach/manage')->assertForbidden();

        // Outreach Officer can access Outreach workspace, but prayerRequests prop is empty and cannot manage prayer requests
        $this->actingAs($outreachOfficer)
            ->get('/outreach/manage')
            ->assertOk()
            ->assertInertia(fn ($page) => $page
                ->component('Outreach/Index')
                ->where('canAccessPrayers', false)
                ->has('prayerRequests', 0)
            )
            ->assertDontSee('Highly sensitive family situation.');

        $this->actingAs($outreachOfficer)
            ->post("/outreach/prayer-requests/{$prayer->id}", [
                'status' => 'In Progress',
            ])
            ->assertForbidden();

        // Pastor can view and update prayer request
        $this->actingAs($pastor)
            ->get('/outreach/manage')
            ->assertOk()
            ->assertInertia(fn ($page) => $page
                ->component('Outreach/Index')
                ->where('canAccessPrayers', true)
                ->has('prayerRequests', 1)
            );

        $this->actingAs($pastor)
            ->post("/outreach/prayer-requests/{$prayer->id}", [
                'assigned_to' => $pastor->id,
                'status' => 'In Prayer',
            ])
            ->assertRedirect();

        $this->assertSame('In Prayer', $prayer->fresh()->status);
    }

    public function test_follow_up_assignment_overdue_detection_and_convert_to_member_workflow(): void
    {
        $pastor = User::factory()->create(['role' => 'pastor']);

        $contact = OutreachContact::create([
            'full_name' => 'Samuel Adeyemi',
            'phone' => '08077778888',
            'email' => 'samuel.adeyemi@example.com',
            'area' => 'Ikeja',
            'status' => 'New',
        ]);

        // Assign follow-up due yesterday -> overdue
        $this->actingAs($pastor)
            ->post("/outreach/contacts/{$contact->id}/assign", [
                'assigned_to' => $pastor->id,
                'due_at' => now()->subDay()->toDateString(),
                'follow_up_method' => 'Call',
                'notes' => 'Call before midweek service',
            ])
            ->assertRedirect();

        $followUp = OutreachFollowUp::firstOrFail();
        $this->assertTrue($followUp->isOverdue());

        // Convert Outreach Contact to Member
        $this->actingAs($pastor)
            ->post("/outreach/contacts/{$contact->id}/convert", [
                'confirmed' => true,
            ])
            ->assertRedirect();

        $contact->refresh();
        $this->assertSame('Converted to Member', $contact->status);
        $this->assertNotNull($contact->linked_member_id);

        $member = Member::findOrFail($contact->linked_member_id);
        $this->assertSame('samuel.adeyemi@example.com', $member->email);

        // Converting another outreach contact with same email links to existing member without duplicating
        $secondContactSameEmail = OutreachContact::create([
            'full_name' => 'Samuel A.',
            'email' => 'samuel.adeyemi@example.com',
            'area' => 'Ikeja',
            'status' => 'Contacted',
        ]);

        $this->actingAs($pastor)
            ->post("/outreach/contacts/{$secondContactSameEmail->id}/convert", [
                'confirmed' => true,
            ])
            ->assertRedirect();

        $this->assertSame(1, Member::count());
        $this->assertSame($member->id, $secondContactSameEmail->fresh()->linked_member_id);

        // Verify Outreach navigation sub-routes and Contact Profile page
        $this->actingAs($pastor)
            ->get('/outreach/dashboard')
            ->assertOk()
            ->assertInertia(fn ($page) => $page
                ->component('Outreach/Index')
                ->where('initialTab', 'dashboard')
            );

        $this->actingAs($pastor)
            ->get('/outreach/sessions')
            ->assertOk()
            ->assertInertia(fn ($page) => $page
                ->component('Outreach/Index')
                ->where('initialTab', 'sessions')
            );

        $this->actingAs($pastor)
            ->get('/outreach/contacts')
            ->assertOk()
            ->assertInertia(fn ($page) => $page
                ->component('Outreach/Index')
                ->where('initialTab', 'contacts')
            );

        $this->actingAs($pastor)
            ->get('/outreach/follow-ups')
            ->assertOk()
            ->assertInertia(fn ($page) => $page
                ->component('Outreach/Index')
                ->where('initialTab', 'followups')
            );

        $this->actingAs($pastor)
            ->get("/outreach/contacts/{$contact->id}")
            ->assertOk()
            ->assertInertia(fn ($page) => $page
                ->component('Outreach/ShowContact')
                ->where('contact.id', $contact->id)
                ->where('contact.full_name', 'Samuel Adeyemi')
            );
    }

    public function test_self_reported_giving_workflow_verification_and_restrictions(): void
    {
        Notification::fake();

        $memberA = Member::create([
            'first_name' => 'Chioma',
            'last_name' => 'Nwosu',
            'email' => 'chioma@petra.org.ng',
            'status' => 'active',
            'role' => 'member',
        ]);
        $userA = User::factory()->create([
            'role' => 'member',
            'member_id' => $memberA->id,
            'email' => $memberA->email,
        ]);

        $memberB = Member::create([
            'first_name' => 'Emeka',
            'last_name' => 'Nwosu',
            'email' => 'emeka@petra.org.ng',
            'status' => 'active',
            'role' => 'member',
        ]);
        $userB = User::factory()->create([
            'role' => 'member',
            'member_id' => $memberB->id,
            'email' => $memberB->email,
        ]);

        $finance = User::factory()->create(['role' => 'finance']);

        // Member A self-reports a contribution
        $this->actingAs($userA)
            ->post('/my-giving/report', [
                'contribution_type' => 'Tithe',
                'amount' => 40000,
                'currency' => 'NGN',
                'contribution_date' => now()->toDateString(),
                'payment_method' => 'Bank Transfer',
                'reference' => 'NIP-SELF-101',
                'notes' => 'Sunday transfer',
            ])
            ->assertRedirect('/my-giving');

        $selfReported = Donation::where('external_reference', 'NIP-SELF-101')->firstOrFail();
        $this->assertSame(Donation::STATUS_SELF_REPORTED, $selfReported->status);
        $this->assertSame('self_reported', $selfReported->entry_source);
        $this->assertSame($memberA->id, $selfReported->member_id);

        // Self-reported item is excluded from verified total & statement, and cannot produce a verified receipt
        $this->actingAs($userA)
            ->get('/my-giving')
            ->assertOk()
            ->assertInertia(fn ($page) => $page
                ->component('Giving/MyGiving')
                ->where('summary.totalGivingThisYear', 0)
                ->where('summary.pendingAmount', 40000)
            );

        $this->actingAs($userA)
            ->get('/my-giving/statement')
            ->assertOk()
            ->assertInertia(fn ($page) => $page
                ->where('statement.total_verified', 0)
                ->has('statement.contributions', 0)
            );

        $this->actingAs($userA)
            ->get("/my-giving/receipts/{$selfReported->id}")
            ->assertStatus(422);

        // Member B cannot edit or cancel Member A's self-reported item
        $this->actingAs($userB)
            ->patch("/my-giving/report/{$selfReported->id}", [
                'contribution_type' => 'Tithe',
                'amount' => 1000,
                'contribution_date' => now()->toDateString(),
                'payment_method' => 'Bank Transfer',
            ])
            ->assertForbidden();

        // Member A can edit own self-reported contribution while unverified
        $this->actingAs($userA)
            ->patch("/my-giving/report/{$selfReported->id}", [
                'contribution_type' => 'Tithe',
                'amount' => 42000,
                'contribution_date' => now()->toDateString(),
                'payment_method' => 'Bank Transfer',
                'reference' => 'NIP-SELF-101-REV',
            ])
            ->assertRedirect();

        $this->assertEquals(42000, (float) $selfReported->fresh()->amount);

        // Finance verifies the self-reported contribution in Reconciliation queue
        $this->actingAs($finance)
            ->get('/admin/giving/reconciliation')
            ->assertOk()
            ->assertInertia(fn ($page) => $page
                ->component('Admin/Giving/Reconciliation')
                ->has('queueItems', 1)
            );

        $this->assertDatabaseHas('audit_logs', [
            'user_id' => $finance->id,
            'event' => 'named_giving_record_accessed',
        ]);

        $this->actingAs($finance)
            ->post("/admin/giving/contributions/{$selfReported->id}/verify", [
                'bank_match_reference' => 'GTB-STMT-8821',
                'reconciliation_notes' => 'Matched against GTBank statement.',
            ])
            ->assertRedirect();

        $selfReported->refresh();
        $this->assertSame(Donation::STATUS_VERIFIED, $selfReported->status);
        $this->assertSame('GTB-STMT-8821', $selfReported->bank_match_reference);

        // Once verified, Member A cannot edit or cancel it
        $this->actingAs($userA)
            ->patch("/my-giving/report/{$selfReported->id}", [
                'contribution_type' => 'Tithe',
                'amount' => 10000,
                'contribution_date' => now()->toDateString(),
                'payment_method' => 'Bank Transfer',
            ])
            ->assertForbidden();

        $this->actingAs($userA)
            ->post("/my-giving/report/{$selfReported->id}/cancel")
            ->assertForbidden();

        // Receipt is now available
        $this->actingAs($userA)
            ->get("/my-giving/receipts/{$selfReported->id}")
            ->assertOk();
    }

    public function test_external_donor_and_anonymous_giving_do_not_inflate_church_member_count(): void
    {
        $finance = User::factory()->create(['role' => 'finance']);

        $initialMemberCount = Member::count();

        // 1. Record External Donor contribution
        $this->actingAs($finance)
            ->post('/admin/giving/contributions', [
                'donor_type' => 'external',
                'external_donor_name' => 'Aliko Friend of Ministry',
                'external_donor_email' => 'friend@external.org',
                'external_donor_phone' => '08030009999',
                'contribution_type' => 'Missions / Outreach',
                'amount' => 250000,
                'currency' => 'NGN',
                'contribution_date' => now()->toDateString(),
                'payment_method' => 'Bank Transfer',
                'reference' => 'EXT-NIP-500',
                'verify_now' => true,
            ])
            ->assertRedirect('/admin/giving/contributions');

        // 2. Record Anonymous contribution
        $this->actingAs($finance)
            ->post('/admin/giving/contributions', [
                'donor_type' => 'anonymous',
                'contribution_type' => 'Sunday Offering',
                'amount' => 75000,
                'currency' => 'NGN',
                'contribution_date' => now()->toDateString(),
                'payment_method' => 'Cash',
                'verify_now' => true,
            ])
            ->assertRedirect('/admin/giving/contributions');

        // Member count must remain unchanged!
        $this->assertSame($initialMemberCount, Member::count());
        $this->assertSame(1, ExternalDonor::count());

        $externalDonation = Donation::where('external_reference', 'EXT-NIP-500')->firstOrFail();
        $this->assertSame('external', $externalDonation->donor_type);
        $this->assertNull($externalDonation->member_id);
        $this->assertNotNull($externalDonation->external_donor_id);

        $anonDonation = Donation::where('donor_type', 'anonymous')->firstOrFail();
        $this->assertTrue($anonDonation->is_anonymous);
        $this->assertNull($anonDonation->member_id);
        $this->assertNull($anonDonation->external_donor_id);
    }
}
