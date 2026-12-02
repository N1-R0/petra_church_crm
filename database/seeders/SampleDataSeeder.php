<?php

namespace Database\Seeders;

use App\Models\AttendanceRecord;
use App\Models\Communication;
use App\Models\ContributionType;
use App\Models\DevotionSession;
use App\Models\Donation;
use App\Models\DpiaRegister;
use App\Models\Household;
use App\Models\Member;
use App\Models\MinistryGroup;
use App\Models\PastoralNote;
use App\Models\Pledge;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Str;

class SampleDataSeeder extends Seeder
{
    public function run(): void
    {
        $this->call(ContributionTypeSeeder::class);

        $households = [
            ['id' => '939f4aab-ab03-4437-9861-5de623268946', 'name' => 'Media Team', 'address' => '14 Admiralty Way', 'city' => 'Lekki', 'state' => 'Lagos', 'postal_code' => '105102', 'phone' => '+234 803 555 0201', 'email' => 'media.team@petrachurch.org'],
            ['id' => '0aee7c4b-cdd8-4f74-b6bd-50330ed35386', 'name' => 'Social Media Team', 'address' => '88 Allen Avenue', 'city' => 'Ikeja', 'state' => 'Lagos', 'postal_code' => '100271', 'phone' => '+234 803 555 0202', 'email' => 'social.media@petrachurch.org'],
            ['id' => 'ef43ccad-227b-4d75-ab04-db79523cea87', 'name' => 'Choir', 'address' => '415 Herbert Macaulay Way', 'city' => 'Yaba', 'state' => 'Lagos', 'postal_code' => '101212', 'phone' => '+234 803 555 0203', 'email' => 'choir@petrachurch.org'],
            ['id' => '00908025-eb0f-45b3-8aa4-ae5757f45839', 'name' => 'Prayer Team', 'address' => '732 Bode Thomas Street', 'city' => 'Surulere', 'state' => 'Lagos', 'postal_code' => '101283', 'phone' => '+234 803 555 0204', 'email' => 'prayer.team@petrachurch.org'],
            ['id' => '1f906b84-bae0-442b-948d-f538c6316130', 'name' => 'Ushering Team', 'address' => '209 Isaac John Street', 'city' => 'Ikeja', 'state' => 'Lagos', 'postal_code' => '100271', 'phone' => '+234 803 555 0205', 'email' => 'ushering.team@petrachurch.org'],
        ];
        foreach ($households as $h) {
            Household::withoutEvents(fn () => Household::updateOrCreate(['id' => $h['id']], $h));
        }

        $groups = [
            ['id' => 'f73c9a35-0ca5-4123-a74c-387ea99d73ad', 'name' => 'Petra Central Sanctuary', 'description' => 'Main worship and fellowship community.', 'meeting_schedule' => 'Sundays at 9:00 AM', 'location' => 'Main Sanctuary', 'leader_name' => 'Olivia Bennett', 'attendance_percentage' => 89.3],
            ['id' => 'e3e3302c-24e5-4ccf-8273-1707175990df', 'name' => 'Media Team', 'description' => 'Coordinates visuals, livestreaming, and digital communication.', 'meeting_schedule' => 'Wednesdays at 6:30 PM', 'location' => 'Media Studio', 'leader_name' => 'Marcus Carter', 'attendance_percentage' => 92.9],
            ['id' => '321a11d9-5607-498f-b08a-98d3d19c1f35', 'name' => 'Social Media Team', 'description' => 'Supports community updates, content creation, and engagement.', 'meeting_schedule' => 'Thursdays at 7:00 PM', 'location' => 'Creative Hub', 'leader_name' => 'Eleanor Reynolds', 'attendance_percentage' => 84.2],
            ['id' => '043e50c7-4d4c-4b72-b3a8-2236296e4904', 'name' => 'Choir', 'description' => 'Leads worship and music ministry across church events.', 'meeting_schedule' => 'Fridays at 7:00 PM', 'location' => 'Music Room', 'leader_name' => 'Chinedu Okafor', 'attendance_percentage' => 87.1],
            ['id' => 'b7154d09-e282-4c4e-824a-d25475503b60', 'name' => 'Prayer Team', 'description' => 'Provides prayer support and pastoral care.', 'meeting_schedule' => 'First Saturday at 9:00 AM', 'location' => 'Prayer Room', 'leader_name' => 'Sofia Morales', 'attendance_percentage' => 79.2],
        ];
        foreach ($groups as $g) {
            MinistryGroup::withoutEvents(fn () => MinistryGroup::updateOrCreate(['id' => $g['id']], [...$g, 'status' => 'active']));
        }

        $members = [
            ['id' => 'a65ccf4d-0ee0-4788-af06-11badaa98af4', 'first_name' => 'Olivia', 'last_name' => 'Bennett', 'email' => 'olivia.bennett@example.com', 'phone' => '+234 803 555 0101', 'status' => 'active', 'gender' => 'female', 'date_of_birth' => '1984-01-15', 'join_date' => '2018-03-11', 'address' => '14 Admiralty Way, Lekki, Lagos', 'household_id' => '939f4aab-ab03-4437-9861-5de623268946', 'group' => 'f73c9a35-0ca5-4123-a74c-387ea99d73ad', 'role' => 'leader'],
            ['id' => 'cf2bd107-4dc8-4573-8ecc-60ab3be560ab', 'first_name' => 'Marcus', 'last_name' => 'Carter', 'email' => 'marcus.carter@example.com', 'phone' => '+234 803 555 0102', 'status' => 'active', 'gender' => 'male', 'date_of_birth' => '1990-04-20', 'join_date' => '2020-09-20', 'address' => '88 Allen Avenue, Ikeja, Lagos', 'household_id' => '0aee7c4b-cdd8-4f74-b6bd-50330ed35386', 'group' => 'e3e3302c-24e5-4ccf-8273-1707175990df', 'role' => 'leader'],
            ['id' => 'c35c6330-1665-4ca6-85d1-468c80601af1', 'first_name' => 'Eleanor', 'last_name' => 'Reynolds', 'email' => 'eleanor.reynolds@example.com', 'phone' => '+234 803 555 0103', 'status' => 'active', 'gender' => 'female', 'date_of_birth' => '1968-07-09', 'join_date' => '2015-06-14', 'address' => '415 Herbert Macaulay Way, Yaba, Lagos', 'household_id' => 'ef43ccad-227b-4d75-ab04-db79523cea87', 'group' => '321a11d9-5607-498f-b08a-98d3d19c1f35', 'role' => 'leader'],
            ['id' => '23d0bf89-5fb1-4c4c-8aeb-f52f65d3bd7c', 'first_name' => 'Chinedu', 'last_name' => 'Okafor', 'email' => 'chinedu.okafor@example.com', 'phone' => '+234 803 555 0104', 'status' => 'new', 'gender' => 'male', 'date_of_birth' => '1997-02-11', 'join_date' => '2026-01-18', 'address' => '732 Bode Thomas Street, Surulere, Lagos', 'household_id' => '00908025-eb0f-45b3-8aa4-ae5757f45839', 'group' => '043e50c7-4d4c-4b72-b3a8-2236296e4904', 'role' => 'leader'],
            ['id' => '8cdaa7dc-b8cd-426e-976c-9137f826efdc', 'first_name' => 'Sofia', 'last_name' => 'Morales', 'email' => 'sofia.morales@example.com', 'phone' => '+234 803 555 0105', 'status' => 'inactive', 'gender' => 'female', 'date_of_birth' => '1979-05-04', 'join_date' => '2017-11-05', 'address' => '209 Isaac John Street, Ikeja, Lagos', 'household_id' => '1f906b84-bae0-442b-948d-f538c6316130', 'group' => 'b7154d09-e282-4c4e-824a-d25475503b60', 'role' => 'leader'],
            ['id' => '2483f5aa-301d-4094-9ff1-ccac4ee5f6a3', 'first_name' => 'Ethan', 'last_name' => 'Bennett', 'email' => 'ethan.bennett@example.com', 'phone' => '+234 803 555 0106', 'status' => 'active', 'gender' => 'male', 'date_of_birth' => '2005-08-13', 'join_date' => '2023-08-13', 'address' => '14 Admiralty Way, Lekki, Lagos', 'household_id' => '939f4aab-ab03-4437-9861-5de623268946', 'group' => '043e50c7-4d4c-4b72-b3a8-2236296e4904', 'role' => 'volunteer'],
            ['id' => '75aaefc3-714f-470f-8dd3-53563dfae3f0', 'first_name' => 'Naomi', 'last_name' => 'Okafor', 'email' => 'naomi.okafor@example.com', 'phone' => '+234 803 555 0107', 'status' => 'active', 'gender' => 'female', 'date_of_birth' => '1993-09-22', 'join_date' => '2022-04-24', 'address' => '732 Bode Thomas Street, Surulere, Lagos', 'household_id' => '00908025-eb0f-45b3-8aa4-ae5757f45839', 'group' => 'b7154d09-e282-4c4e-824a-d25475503b60', 'role' => 'member'],
            ['id' => 'dc7d4f21-36df-46b7-b78c-a7bdaf2aa64e', 'first_name' => 'Daniel', 'last_name' => 'Morales', 'email' => 'daniel.morales@example.com', 'phone' => '+234 803 555 0108', 'status' => 'active', 'gender' => 'male', 'date_of_birth' => '1975-12-18', 'join_date' => '2017-11-05', 'address' => '209 Isaac John Street, Ikeja, Lagos', 'household_id' => '1f906b84-bae0-442b-948d-f538c6316130', 'group' => '321a11d9-5607-498f-b08a-98d3d19c1f35', 'role' => 'member'],
        ];
        foreach ($members as $row) {
            $group = $row['group'];
            unset($row['group']);
            $m = Member::withoutEvents(fn () => Member::updateOrCreate(['id' => $row['id']], $row));
            $m->ministryGroups()->syncWithoutDetaching([$group => ['joined_at' => $m->join_date, 'role' => $m->role]]);
        }

        $admin = User::where('role', 'admin')->first();
        $sessions = [
            ['id' => '3f9d4175-1d4c-4a73-9bee-11b6a2746e30', 'name' => 'Sunday Morning Devotion - November 1, 2026', 'session_date' => '2026-11-01', 'qr_token' => 'DEV-2026-11-01-AM', 'status' => 'closed'],
            ['id' => '0c463530-28e3-4a2c-8883-d61b6a7f40be', 'name' => 'Sunday Morning Devotion - November 8, 2026', 'session_date' => '2026-11-08', 'qr_token' => 'DEV-2026-11-08-AM', 'status' => 'open'],
        ];
        foreach ($sessions as $s) {
            DevotionSession::withoutEvents(fn () => DevotionSession::updateOrCreate(
                ['id' => $s['id']],
                [...$s, 'start_time' => '08:00', 'end_time' => '08:45', 'location' => 'Main Sanctuary', 'automatically_generated' => true, 'created_by' => $admin?->id]
            ));
        }

        foreach (array_slice($members, 0, 6) as $i => $row) {
            AttendanceRecord::withoutEvents(fn () => AttendanceRecord::updateOrCreate(
                ['devotion_session_id' => $sessions[0]['id'], 'member_id' => $row['id']],
                ['attendance_date' => '2026-11-01', 'event_type' => 'morning_devotion', 'status' => 'present', 'attendee_type' => 'member', 'check_in_time' => '2026-11-01 08:'.str_pad((string) (5 + $i), 2, '0', STR_PAD_LEFT).':00', 'check_in_method' => 'qr_code']
            ));
        }

        $types = ['Tithe', 'Offering', 'Building Fund', 'Missions', 'Thanksgiving'];
        $amountsNgn = [25000, 10000, 150000, 35000, 50000];
        foreach (array_slice($members, 0, 5) as $i => $row) {
            $typeRecord = ContributionType::where('slug', Str::slug($types[$i]))->first();
            Donation::withoutEvents(fn () => Donation::updateOrCreate(
                ['receipt_number' => 'PTR-2026-'.str_pad((string) ($i + 1), 4, '0', STR_PAD_LEFT)],
                [
                    'member_id' => $row['id'],
                    'contribution_type_id' => $typeRecord?->id,
                    'contribution_type' => $types[$i],
                    'donation_date' => now()->subDays(5 - $i)->toDateString(),
                    'amount' => $amountsNgn[$i],
                    'currency' => 'NGN',
                    'fund' => $types[$i],
                    'payment_method' => 'Bank Transfer',
                    'status' => 'Verified',
                    'verification_code' => 'VRF-SEED-'.str_pad((string) ($i + 1), 4, '0', STR_PAD_LEFT),
                    'processed_at' => now()->subDays(5 - $i),
                    'verified_at' => now()->subDays(5 - $i),
                    'recorded_by' => $admin?->id,
                    'verified_by' => $admin?->id,
                ]
            ));
        }

        Pledge::withoutEvents(fn () => Pledge::updateOrCreate(
            ['member_id' => $members[0]['id'], 'title' => '2026 Sanctuary Expansion Campaign'],
            [
                'pledged_amount' => 500000,
                'amount_paid' => 150000,
                'currency' => 'NGN',
                'start_date' => now()->startOfYear()->toDateString(),
                'due_date' => now()->endOfYear()->toDateString(),
                'status' => 'Active',
                'created_by' => $admin?->id,
            ]
        ));

        DpiaRegister::withoutEvents(fn () => DpiaRegister::updateOrCreate(
            ['title' => 'Giving and Contribution Tracking'],
            [
                'owner' => 'Petra Finance & Data Protection Office',
                'status' => 'DRAFT – REQUIRES ORGANIZATIONAL REVIEW',
                'summary' => 'Data Protection Impact Assessment (DPIA) covering church member contributions, pledges, NGN statements, receipts, and financial reconciliation workflows.',
                'review_notes' => 'DRAFT – REQUIRES ORGANIZATIONAL REVIEW. Controls include member-only own giving access, aggregate admin dashboard, donor alias masking, minimum-group privacy threshold (5 contributors), audited named reconciliation access, and OTP/invitation security.',
            ]
        ));

        if ($admin) {
            Communication::withoutEvents(fn () => Communication::firstOrCreate(
                ['member_id' => $members[0]['id'], 'subject' => 'Worship schedule'],
                ['type' => 'email', 'direction' => 'outbound', 'message' => 'Updated rehearsal and service schedule.', 'sent_at' => now()->subDays(4), 'status' => 'delivered', 'summary' => 'Worship schedule delivered.', 'created_by' => $admin->id]
            ));
            PastoralNote::withoutEvents(fn () => PastoralNote::firstOrCreate(
                ['member_id' => $members[0]['id'], 'note_date' => now()->subDays(3)->toDateString(), 'category' => 'prayer'],
                ['author_id' => $admin->id, 'content' => 'Demo pastoral note. Replace this fictional content before production use.', 'follow_up_status' => 'pending', 'follow_up_due_date' => now()->addWeek(), 'confidential' => true]
            ));
        }
    }
}
