<?php

namespace Database\Seeders;

use App\Models\ConsentRecord;
use App\Models\ContributionType;
use App\Models\Donation;
use App\Models\Member;
use App\Models\OutreachContact;
use App\Models\OutreachEncounter;
use App\Models\OutreachFollowUp;
use App\Models\OutreachSession;
use App\Models\Pledge;
use App\Models\PrayerRequest;
use App\Models\Testimony;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class StagingSeeder extends Seeder
{
    public function run(): void
    {
        $this->call(ContributionTypeSeeder::class);

        $password = Hash::make('StagingPetra!2026');

        // Synthetic Member for Member Portal testing
        $member = Member::firstOrCreate(
            ['email' => 'member.staging@petra-test.invalid'],
            [
                'first_name' => 'Tolu',
                'last_name' => 'Adebisi',
                'phone' => '08030001122',
                'city' => 'Ogba',
                'status' => 'active',
                'role' => 'member',
                'join_date' => now()->subMonths(6)->toDateString(),
            ]
        );

        $personas = [
            ['name' => 'Staging General Admin', 'email' => 'general-admin@petra-test.invalid', 'role' => 'general_admin', 'member_id' => null],
            ['name' => 'Staging Finance Admin', 'email' => 'finance-admin@petra-test.invalid', 'role' => 'finance_admin', 'member_id' => null],
            ['name' => 'Staging Accounts Officer', 'email' => 'accounts-officer@petra-test.invalid', 'role' => 'accounts_officer', 'member_id' => null],
            ['name' => 'Staging Lead Pastor', 'email' => 'lead-pastor@petra-test.invalid', 'role' => 'lead_pastor', 'member_id' => null],
            ['name' => 'Staging Pastor', 'email' => 'pastor@petra-test.invalid', 'role' => 'pastor', 'member_id' => null],
            ['name' => 'Staging Secretariat', 'email' => 'secretariat@petra-test.invalid', 'role' => 'secretariat', 'member_id' => null],
            ['name' => 'Staging Outreach Officer', 'email' => 'outreach-officer@petra-test.invalid', 'role' => 'outreach_officer', 'member_id' => null],
            ['name' => 'Staging Member', 'email' => 'member.staging@petra-test.invalid', 'role' => 'member', 'member_id' => $member->id],
        ];

        $users = [];
        foreach ($personas as $p) {
            $users[$p['role']] = User::updateOrCreate(
                ['email' => $p['email']],
                [
                    'name' => $p['name'],
                    'role' => $p['role'],
                    'member_id' => $p['member_id'],
                    'status' => 'active',
                    'password' => $password,
                    'email_verified_at' => now(),
                ]
            );
        }

        $session = OutreachSession::firstOrCreate(
            ['title' => 'Staging Saturday Community Outreach'],
            [
                'description' => 'Synthetic staging outreach session',
                'outreach_date' => now()->addDay()->toDateString(),
                'start_time' => '09:00',
                'end_time' => '12:30',
                'location' => 'Ogba',
                'landmark' => 'Excellence Hotel Bus Stop',
                'contact_target' => 50,
                'volunteer_target' => 10,
                'status' => 'Active',
                'is_default_public' => true,
                'created_by' => $users['general_admin']->id,
                'lead_user_id' => $users['outreach_officer']->id,
                'engagement_officer_id' => $users['pastor']->id,
                'logging_officer_id' => $users['outreach_officer']->id,
                'assigned_officer_ids' => [$users['outreach_officer']->id, $users['pastor']->id],
            ]
        );

        $contact = OutreachContact::firstOrCreate(
            ['email' => 'prospect.staging@petra-test.invalid'],
            [
                'full_name' => 'Chidi Synthetic',
                'phone' => '08090001234',
                'area' => 'Ogba',
                'landmark' => 'Sunday Market',
                'preferred_contact_method' => 'WhatsApp',
                'follow_up_consent' => true,
                'promotional_consent' => false,
                'pastoral_contact_consent' => true,
                'source' => 'field_capture',
                'status' => 'Follow-up Required',
                'assigned_to' => $users['outreach_officer']->id,
                'next_follow_up_at' => now()->addDay(),
            ]
        );

        OutreachEncounter::firstOrCreate(
            ['outreach_contact_id' => $contact->id, 'outreach_session_id' => $session->id],
            [
                'location' => 'Ogba',
                'captured_by' => $users['outreach_officer']->id,
                'follow_up_required' => true,
                'prayer_requested' => true,
                'encountered_at' => now(),
            ]
        );

        OutreachFollowUp::firstOrCreate(
            ['outreach_contact_id' => $contact->id],
            [
                'assigned_by' => $users['general_admin']->id,
                'assigned_to' => $users['outreach_officer']->id,
                'assigned_at' => now(),
                'due_at' => now()->addDay(),
                'follow_up_method' => 'Call',
                'status' => 'Pending',
            ]
        );

        ConsentRecord::firstOrCreate(
            ['outreach_contact_id' => $contact->id, 'purpose' => ConsentRecord::PURPOSE_FOLLOW_UP],
            ['granted' => true, 'notice_version' => 'v2-petra', 'source' => 'staging_seeder', 'captured_at' => now()]
        );

        PrayerRequest::firstOrCreate(
            ['member_id' => $member->id, 'category' => 'Spiritual Growth'],
            [
                'guest_name' => $member->full_name,
                'guest_phone' => $member->phone,
                'area' => 'Ogba',
                'request_text' => 'Synthetic staging prayer request for spiritual strength and wisdom.',
                'confidentiality_level' => 'Pastoral Restricted',
                'contact_requested' => true,
                'preferred_contact_method' => 'Phone / Call',
                'status' => 'Assigned',
                'submitted_source' => 'member_portal_connect',
                'assigned_to' => $users['pastor']->id,
                'restricted' => true,
                'submitted_at' => now(),
            ]
        );

        Testimony::firstOrCreate(
            ['member_id' => $member->id, 'category' => 'Provision & Breakthrough'],
            [
                'guest_name' => $member->full_name,
                'testimony_text' => 'Synthetic staging testimony celebrating career breakthrough.',
                'submitted_source' => 'member_portal_connect',
                'publication_consent' => true,
                'contact_consent' => true,
                'status' => 'Under Review',
            ]
        );

        $titheType = ContributionType::where('slug', 'tithe')->first();
        $pledge = Pledge::firstOrCreate(
            ['member_id' => $member->id, 'title' => 'Staging Building Fund Pledge'],
            [
                'pledged_amount' => 100000,
                'amount_paid' => 25000,
                'currency' => 'NGN',
                'start_date' => now()->startOfMonth()->toDateString(),
                'status' => 'Active',
            ]
        );

        Donation::firstOrCreate(
            ['external_reference' => 'STG-VERIFIED-001'],
            [
                'member_id' => $member->id,
                'donor_type' => 'member',
                'contribution_type_id' => $titheType?->id,
                'contribution_type' => 'Tithe',
                'fund' => 'Tithe',
                'amount' => 25000,
                'currency' => 'NGN',
                'donation_date' => now()->toDateString(),
                'payment_method' => 'Bank Transfer',
                'receipt_number' => 'PTR-STG-0001',
                'verification_code' => 'VRF-STG-0001',
                'status' => 'Verified',
                'entry_source' => 'staff_recorded',
                'recorded_by' => $users['finance_admin']->id,
                'verified_by' => $users['finance_admin']->id,
                'verified_at' => now(),
            ]
        );
    }
}
