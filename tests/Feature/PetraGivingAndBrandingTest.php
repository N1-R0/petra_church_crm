<?php

namespace Tests\Feature;

use App\Models\AuditLog;
use App\Models\ContributionDispute;
use App\Models\Donation;
use App\Models\Member;
use App\Models\Pledge;
use App\Models\User;
use App\Models\UserInvitation;
use App\Notifications\MemberAccountReadyNotification;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Notification;
use LogicException;
use Tests\TestCase;

class PetraGivingAndBrandingTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        config(['features.giving' => true, 'features.donations' => true]);
    }

    public function test_health_endpoint_and_config_reflect_petra_branding(): void
    {
        $this->assertSame('Petra Church CRM', config('app.name'));

        $this->get('/health')
            ->assertOk()
            ->assertJsonPath('service', 'Petra Church CRM')
            ->assertJsonPath('status', 'ok');
    }

    public function test_feature_flag_disabled_blocks_all_giving_routes(): void
    {
        config(['features.giving' => false, 'features.donations' => false]);

        $member = Member::create([
            'first_name' => 'Chinedu',
            'last_name' => 'Okafor',
            'email' => 'chinedu@petra.org.ng',
            'status' => 'active',
            'role' => 'member',
        ]);

        $memberUser = User::factory()->create([
            'role' => 'member',
            'member_id' => $member->id,
            'email' => $member->email,
        ]);

        $financeUser = User::factory()->create(['role' => 'finance']);

        $this->actingAs($memberUser)->get('/my-giving')->assertNotFound();
        $this->actingAs($memberUser)->get('/my-giving/statement')->assertNotFound();
        $this->actingAs($financeUser)->get('/admin/giving')->assertNotFound();
        $this->actingAs($financeUser)->get('/admin/giving/contributions')->assertNotFound();
        $this->actingAs($financeUser)->get('/admin/giving/contributions/create')->assertNotFound();
    }

    public function test_ngn_currency_and_positive_amount_validation_on_contribution_recording(): void
    {
        Notification::fake();

        $finance = User::factory()->create(['role' => 'finance']);
        $member = Member::create([
            'first_name' => 'Amaka',
            'last_name' => 'Eze',
            'email' => 'amaka@petra.org.ng',
            'status' => 'active',
            'role' => 'member',
        ]);

        // Reject USD currency and zero/negative amount
        $this->actingAs($finance)->post('/admin/giving/contributions', [
            'is_anonymous' => false,
            'member_id' => $member->id,
            'contribution_type' => 'Tithe',
            'amount' => 0,
            'currency' => 'USD',
            'contribution_date' => now()->toDateString(),
            'payment_method' => 'Bank Transfer',
        ])->assertSessionHasErrors(['amount', 'currency']);

        // Valid NGN contribution
        $this->actingAs($finance)->post('/admin/giving/contributions', [
            'is_anonymous' => false,
            'member_id' => $member->id,
            'contribution_type' => 'Tithe',
            'amount' => 25000.50,
            'currency' => 'NGN',
            'contribution_date' => now()->toDateString(),
            'payment_method' => 'Bank Transfer',
            'reference' => 'NIP-TEST-001',
            'verify_now' => true,
        ])->assertRedirect('/admin/giving/contributions');

        $this->assertDatabaseHas('donations', [
            'member_id' => $member->id,
            'contribution_type' => 'Tithe',
            'currency' => 'NGN',
            'status' => 'Verified',
            'external_reference' => 'NIP-TEST-001',
        ]);

        $this->assertDatabaseHas('audit_logs', [
            'user_id' => $finance->id,
            'event' => 'contribution_recorded',
        ]);
    }

    public function test_member_can_view_own_giving_and_statement_but_not_another_members_or_admin_routes(): void
    {
        $memberA = Member::create([
            'first_name' => 'Adaobi',
            'last_name' => 'Nwachukwu',
            'email' => 'adaobi@petra.org.ng',
            'status' => 'active',
            'role' => 'member',
        ]);
        $userA = User::factory()->create([
            'role' => 'member',
            'member_id' => $memberA->id,
            'email' => $memberA->email,
        ]);

        $memberB = Member::create([
            'first_name' => 'Tunde',
            'last_name' => 'Bakare',
            'email' => 'tunde@petra.org.ng',
            'status' => 'active',
            'role' => 'member',
        ]);

        $ownVerified = Donation::create([
            'member_id' => $memberA->id,
            'contribution_type' => 'Tithe',
            'fund' => 'Tithe',
            'amount' => 50000,
            'currency' => 'NGN',
            'donation_date' => now()->toDateString(),
            'payment_method' => 'Bank Transfer',
            'receipt_number' => 'PTR-2026-OWN1',
            'status' => 'Verified',
        ]);

        $ownPending = Donation::create([
            'member_id' => $memberA->id,
            'contribution_type' => 'Offering',
            'fund' => 'Offering',
            'amount' => 15000,
            'currency' => 'NGN',
            'donation_date' => now()->toDateString(),
            'payment_method' => 'POS',
            'receipt_number' => 'PTR-2026-PND1',
            'status' => 'Pending',
        ]);

        $otherVerified = Donation::create([
            'member_id' => $memberB->id,
            'contribution_type' => 'Building Fund',
            'fund' => 'Building Fund',
            'amount' => 120000,
            'currency' => 'NGN',
            'donation_date' => now()->toDateString(),
            'payment_method' => 'Bank Transfer',
            'receipt_number' => 'PTR-2026-OTH1',
            'status' => 'Verified',
        ]);

        // Member A can view own giving
        $this->actingAs($userA)
            ->get('/my-giving')
            ->assertOk()
            ->assertInertia(fn ($page) => $page
                ->component('Giving/MyGiving')
                ->where('summary.totalGivingThisYear', 50000)
                ->where('summary.pendingAmount', 15000)
            );

        // Statement contains only verified contributions
        $this->actingAs($userA)
            ->get('/my-giving/statement')
            ->assertOk()
            ->assertInertia(fn ($page) => $page
                ->component('Giving/Statement')
                ->where('statement.total_verified', 50000)
                ->has('statement.contributions', 1)
            );

        // Receipt available for own verified contribution
        $this->actingAs($userA)
            ->get("/my-giving/receipts/{$ownVerified->id}")
            ->assertOk();

        // Receipt unavailable (422) for pending contribution
        $this->actingAs($userA)
            ->get("/my-giving/receipts/{$ownPending->id}")
            ->assertStatus(422);

        // Member A cannot view Member B's receipt (403)
        $this->actingAs($userA)
            ->get("/my-giving/receipts/{$otherVerified->id}")
            ->assertForbidden();

        // Member A cannot access admin Giving routes or verify/reverse
        $this->actingAs($userA)->get('/admin/giving')->assertForbidden();
        $this->actingAs($userA)->get('/admin/giving/contributions')->assertForbidden();
        $this->actingAs($userA)->post("/admin/giving/contributions/{$ownPending->id}/verify")->assertForbidden();
        $this->actingAs($userA)->post("/admin/giving/contributions/{$ownVerified->id}/reverse", [
            'reason' => 'Attempted by member',
            'confirmed' => true,
        ])->assertForbidden();
    }

    public function test_member_can_submit_dispute_without_directly_altering_contribution(): void
    {
        $member = Member::create([
            'first_name' => 'Ngozi',
            'last_name' => 'Obi',
            'email' => 'ngozi@petra.org.ng',
            'status' => 'active',
            'role' => 'member',
        ]);
        $user = User::factory()->create([
            'role' => 'member',
            'member_id' => $member->id,
            'email' => $member->email,
        ]);

        $contribution = Donation::create([
            'member_id' => $member->id,
            'contribution_type' => 'Tithe',
            'fund' => 'Tithe',
            'amount' => 30000,
            'currency' => 'NGN',
            'donation_date' => now()->toDateString(),
            'payment_method' => 'Bank Transfer',
            'receipt_number' => 'PTR-2026-DSP1',
            'status' => 'Verified',
        ]);

        $this->actingAs($user)
            ->post('/my-giving/disputes', [
                'contribution_id' => $contribution->id,
                'request_type' => 'Incorrect amount',
                'description' => 'Transferred 35,000 NGN via bank transfer.',
                'supporting_reference' => 'NIP-99281',
            ])
            ->assertRedirect();

        $this->assertDatabaseHas('contribution_disputes', [
            'member_id' => $member->id,
            'contribution_id' => $contribution->id,
            'request_type' => 'Incorrect amount',
            'status' => 'Submitted',
        ]);

        // Original contribution remains untouched until finance review
        $contribution->refresh();
        $this->assertEquals(30000, (float) $contribution->amount);
    }

    public function test_role_authorization_matrix_for_admin_pastor_staff_and_finance(): void
    {
        $member = Member::create([
            'first_name' => 'SecretDonor',
            'last_name' => 'PrivateName',
            'email' => 'secretdonor@petra.org.ng',
            'status' => 'active',
            'role' => 'member',
        ]);

        $contribution = Donation::create([
            'member_id' => $member->id,
            'contribution_type' => 'Tithe',
            'fund' => 'Tithe',
            'amount' => 80000,
            'currency' => 'NGN',
            'donation_date' => now()->toDateString(),
            'payment_method' => 'Bank Transfer',
            'receipt_number' => 'PTR-2026-MAT1',
            'status' => 'Pending',
        ]);

        $admin = User::factory()->create(['role' => 'admin']);
        $pastor = User::factory()->create(['role' => 'pastor']);
        $staff = User::factory()->create(['role' => 'staff']);
        $finance = User::factory()->create(['role' => 'finance']);

        // 1. General Admin is denied Finance Portal and named donor reconciliation by default
        $this->actingAs($admin)->get('/admin/giving')->assertForbidden();
        $this->actingAs($admin)->get('/admin/giving/export?type=monthly_summary')->assertForbidden();
        $this->actingAs($admin)->get('/admin/giving/contributions/create')->assertForbidden();
        $this->actingAs($admin)->post("/admin/giving/contributions/{$contribution->id}/verify")->assertForbidden();
        $this->actingAs($admin)->post("/admin/giving/contributions/{$contribution->id}/reverse", [
            'reason' => 'Unauthorized admin reversal',
            'confirmed' => true,
        ])->assertForbidden();
        $this->actingAs($admin)->get('/admin/giving/contributions?named=1')->assertForbidden();

        // 2. Pastor denied Giving dashboard by default unless policy flag or permission is enabled
        config(['features.pastor_aggregate_giving_access' => false]);
        $this->actingAs($pastor)->get('/admin/giving')->assertForbidden();
        $this->actingAs($pastor)->get('/admin/giving/contributions?named=1')->assertForbidden();

        config(['features.pastor_aggregate_giving_access' => true]);
        $this->actingAs($pastor)->get('/admin/giving')->assertOk();
        $this->actingAs($pastor)->get('/admin/giving/contributions?named=1')->assertForbidden();

        // 3. Staff denied Giving by default; allowed only when explicit permission is granted
        $this->actingAs($staff)->get('/admin/giving')->assertForbidden();
        $staff->update(['giving_permissions' => ['view_aggregate_giving']]);
        $this->actingAs($staff->fresh())->get('/admin/giving')->assertOk();

        // 4. Finance role has full reconciliation, verification, correction, and reversal access, and named access is audited
        $this->actingAs($finance)
            ->get('/admin/giving/contributions?named=1')
            ->assertOk();

        $this->assertDatabaseHas('audit_logs', [
            'user_id' => $finance->id,
            'event' => 'named_donor_details_accessed',
        ]);
    }

    public function test_verify_correct_reverse_and_pledge_fulfilment_workflows_and_no_hard_delete(): void
    {
        Notification::fake();

        $finance = User::factory()->create(['role' => 'finance']);
        $member = Member::create([
            'first_name' => 'Kemi',
            'last_name' => 'Adebayo',
            'email' => 'kemi@petra.org.ng',
            'status' => 'active',
            'role' => 'member',
        ]);

        $pledge = Pledge::create([
            'member_id' => $member->id,
            'title' => '2026 Building Fund Pledge',
            'pledged_amount' => 100000,
            'amount_paid' => 0,
            'currency' => 'NGN',
            'start_date' => now()->subMonth()->toDateString(),
            'status' => 'Active',
        ]);

        $contribution = Donation::create([
            'member_id' => $member->id,
            'pledge_id' => $pledge->id,
            'contribution_type' => 'Building Fund',
            'fund' => 'Building Fund',
            'amount' => 90000,
            'currency' => 'NGN',
            'donation_date' => now()->toDateString(),
            'payment_method' => 'Bank Transfer',
            'receipt_number' => 'PTR-2026-VCR1',
            'status' => 'Pending',
        ]);

        // Verify contribution
        $this->actingAs($finance)
            ->post("/admin/giving/contributions/{$contribution->id}/verify")
            ->assertRedirect();

        $contribution->refresh();
        $pledge->refresh();
        $this->assertSame('Verified', $contribution->status);
        $this->assertEquals(90000, (float) $pledge->amount_paid);
        $this->assertSame('Active', $pledge->status);

        // Correct contribution to 100,000 NGN with mandatory reason -> fulfils pledge!
        $this->actingAs($finance)
            ->post("/admin/giving/contributions/{$contribution->id}/correct", [
                'contribution_type' => 'Building Fund',
                'amount' => 100000,
                'contribution_date' => now()->toDateString(),
                'payment_method' => 'Bank Transfer',
                'reason' => 'Confirmed full 100,000 NGN credit on bank statement.',
            ])
            ->assertRedirect();

        $contribution->refresh();
        $pledge->refresh();
        $this->assertEquals(100000, (float) $contribution->amount);
        $this->assertNotEmpty($contribution->correction_history);
        $this->assertSame(90000, (int) $contribution->correction_history[0]['previous']['amount']);
        $this->assertEquals(100000, (float) $pledge->amount_paid);
        $this->assertSame('Fulfilled', $pledge->status);

        // Verified contribution cannot be hard-deleted
        $this->expectException(LogicException::class);
        $contribution->delete();
    }

    public function test_contribution_reversal_requires_reason_and_confirmation_and_updates_pledge(): void
    {
        Notification::fake();

        $finance = User::factory()->create(['role' => 'finance']);
        $member = Member::create([
            'first_name' => 'Bola',
            'last_name' => 'Tinubu',
            'email' => 'bola@petra.org.ng',
            'status' => 'active',
            'role' => 'member',
        ]);

        $contribution = Donation::create([
            'member_id' => $member->id,
            'contribution_type' => 'Tithe',
            'fund' => 'Tithe',
            'amount' => 45000,
            'currency' => 'NGN',
            'donation_date' => now()->toDateString(),
            'payment_method' => 'Bank Transfer',
            'receipt_number' => 'PTR-2026-REV1',
            'status' => 'Verified',
        ]);

        // Fails without confirmation
        $this->actingAs($finance)
            ->post("/admin/giving/contributions/{$contribution->id}/reverse", [
                'reason' => 'Duplicate entry',
                'confirmed' => false,
            ])
            ->assertSessionHasErrors('confirmed');

        // Succeeds with reason + confirmation
        $this->actingAs($finance)
            ->post("/admin/giving/contributions/{$contribution->id}/reverse", [
                'reason' => 'Duplicate bank transfer entry reversed after audit.',
                'confirmed' => true,
            ])
            ->assertRedirect();

        $contribution->refresh();
        $this->assertSame('Reversed', $contribution->status);
        $this->assertSame('Duplicate bank transfer entry reversed after audit.', $contribution->reversal_reason);
        $this->assertDatabaseHas('audit_logs', [
            'user_id' => $finance->id,
            'event' => 'contribution_reversed',
        ]);
    }

    public function test_minimum_group_privacy_threshold_suppresses_small_contributor_groups(): void
    {
        config(['features.giving_privacy_threshold' => 5]);

        $finance = User::factory()->create(['role' => 'finance_admin']);

        // Create 2 contributors in "Missions / Outreach" (< 5 threshold)
        for ($i = 1; $i <= 2; $i++) {
            $m = Member::create([
                'first_name' => "Donor{$i}",
                'last_name' => 'SmallGroup',
                'status' => 'active',
                'role' => 'member',
            ]);

            Donation::create([
                'member_id' => $m->id,
                'contribution_type' => 'Missions / Outreach',
                'fund' => 'Missions / Outreach',
                'amount' => 10000,
                'currency' => 'NGN',
                'donation_date' => now()->toDateString(),
                'payment_method' => 'Bank Transfer',
                'status' => 'Verified',
            ]);
        }

        // Create 5 contributors in "Tithe" (>= 5 threshold)
        for ($i = 1; $i <= 5; $i++) {
            $m = Member::create([
                'first_name' => "TitheDonor{$i}",
                'last_name' => 'LargeGroup',
                'status' => 'active',
                'role' => 'member',
            ]);

            Donation::create([
                'member_id' => $m->id,
                'contribution_type' => 'Tithe',
                'fund' => 'Tithe',
                'amount' => 20000,
                'currency' => 'NGN',
                'donation_date' => now()->toDateString(),
                'payment_method' => 'Bank Transfer',
                'status' => 'Verified',
            ]);
        }

        $this->actingAs($finance)
            ->get('/admin/giving')
            ->assertOk()
            ->assertInertia(fn ($page) => $page
                ->component('Admin/Giving/Dashboard')
                ->where('givingByType.0.label', 'Tithe')
                ->where('givingByType.1.label', 'Aggregated Small Categories (<5 contributors)')
                ->where('givingByType.1.suppressed', true)
            );
    }

    public function test_member_account_creation_sends_notification_with_hashed_token_and_no_plaintext_password(): void
    {
        Notification::fake();

        $admin = User::factory()->create(['role' => 'admin']);
        $member = Member::create([
            'first_name' => 'Olumide',
            'last_name' => 'Cole',
            'email' => 'olumide@petra.org.ng',
            'status' => 'active',
            'role' => 'member',
        ]);

        $this->actingAs($admin)
            ->post('/admin/member-accounts', [
                'member_id' => $member->id,
                'email' => $member->email,
                'role' => 'member',
                'send_setup_email' => true,
            ])
            ->assertRedirect();

        $invitation = UserInvitation::where('member_id', $member->id)->firstOrFail();

        $this->assertSame('member', $invitation->role);
        $this->assertSame('pending', $invitation->status);
        $this->assertSame('sent', $invitation->delivery_status);
        $this->assertSame(1, $invitation->send_count);
        $this->assertNotNull($invitation->last_sent_at);

        Notification::assertSentOnDemand(
            MemberAccountReadyNotification::class,
            function (MemberAccountReadyNotification $notification, array $channels, object $notifiable) use ($invitation, $member) {
                $this->assertSame($member->email, $notifiable->routes['mail']);
                $this->assertNotSame($notification->rawToken, $invitation->token_hash);
                $this->assertTrue(Hash::check($notification->rawToken, $invitation->token_hash));

                $mailMessage = $notification->toMail($notifiable);
                $rendered = (string) $mailMessage->render();
                $this->assertStringContainsString('Petra', $rendered);
                $this->assertStringNotContainsString('password:', strtolower($rendered));

                return true;
            }
        );

        $this->assertDatabaseHas('audit_logs', [
            'user_id' => $admin->id,
            'event' => 'member_account_created',
        ]);
        $this->assertDatabaseHas('audit_logs', [
            'user_id' => $admin->id,
            'event' => 'member_account_setup_email_sent',
        ]);
    }

    public function test_invalid_uuid_route_parameters_return_404_without_database_errors(): void
    {
        $finance = User::factory()->create(['role' => 'finance']);

        $this->actingAs($finance)->get('/my-giving/receipts/not-a-uuid')->assertNotFound();
        $this->actingAs($finance)->post('/admin/giving/contributions/not-a-uuid/verify')->assertNotFound();
        $this->actingAs($finance)->post('/admin/member-accounts/not-a-uuid/resend')->assertNotFound();
    }
}
