<?php

namespace Tests\Feature;

use App\Models\AttendanceRecord;
use App\Models\DevotionSession;
use App\Models\Member;
use App\Models\NotificationDelivery;
use App\Models\User;
use App\Notifications\AttendanceSessionClosedNotification;
use App\Notifications\NewAttendeeOperationsNotification;
use App\Notifications\WelcomeFirstTimeAttendeeNotification;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Notification;
use Tests\TestCase;

class AttendanceNotificationTest extends TestCase
{
    use RefreshDatabase;

    public function test_existing_member_check_in_is_notification_free(): void
    {
        Notification::fake();

        $admin = User::factory()->create(['role' => 'general_admin']);
        $session = $this->session($admin);
        $member = Member::query()->create([
            'first_name' => 'Ada',
            'last_name' => 'Nwosu',
            'email' => 'ada@example.test',
            'status' => 'active',
            'role' => 'member',
        ]);

        $this->post("/check-in/{$session->qr_token}", ['member_id' => $member->id])
            ->assertSessionHas('success');

        Notification::assertNothingSent();
        $this->assertDatabaseCount('notification_deliveries', 0);
        $this->assertDatabaseHas('attendance_records', [
            'devotion_session_id' => $session->id,
            'member_id' => $member->id,
            'attendee_type' => 'member',
        ]);
    }

    public function test_first_time_registration_sends_one_welcome_and_deduplicated_operations_alerts(): void
    {
        Notification::fake();

        $admin = User::factory()->create(['role' => 'general_admin']);
        $secretariat = User::factory()->create(['role' => 'secretariat']);
        $session = $this->session($admin);

        $this->post("/check-in/{$session->qr_token}/register", [
            'first_name' => 'Amara',
            'last_name' => 'Okeke',
            'email' => 'amara@example.test',
            'phone' => '08030000000',
            'address' => '10 Example Street',
            'age' => 27,
            'gender' => 'female',
        ])->assertSessionHas('success');

        $member = Member::query()->where('email', 'amara@example.test')->firstOrFail();

        Notification::assertSentOnDemandTimes(WelcomeFirstTimeAttendeeNotification::class, 1);
        Notification::assertSentTo([$admin, $secretariat], NewAttendeeOperationsNotification::class);
        Notification::assertSentToTimes($admin, NewAttendeeOperationsNotification::class, 1);
        Notification::assertSentToTimes($secretariat, NewAttendeeOperationsNotification::class, 1);

        $this->assertDatabaseHas('attendance_records', [
            'devotion_session_id' => $session->id,
            'member_id' => $member->id,
            'attendee_type' => 'first_time',
        ]);
        $this->assertSame(3, NotificationDelivery::query()->count());

        $operationsNotification = Notification::sent($admin, NewAttendeeOperationsNotification::class)->first();
        $renderedOperationsMail = (string) $operationsNotification->toMail($admin)->render();
        $this->assertStringContainsString('Amara Okeke', $renderedOperationsMail);
        $this->assertStringNotContainsString('10 Example Street', $renderedOperationsMail);
    }

    public function test_invalid_first_time_registration_creates_nothing_and_sends_nothing(): void
    {
        Notification::fake();

        $admin = User::factory()->create(['role' => 'general_admin']);
        $session = $this->session($admin);

        $this->post("/check-in/{$session->qr_token}/register", [
            'first_name' => 'Incomplete',
            'email' => 'not-an-email',
        ])->assertSessionHasErrors(['last_name', 'email', 'address', 'age', 'gender']);

        Notification::assertNothingSent();
        $this->assertDatabaseCount('attendance_records', 0);
        $this->assertDatabaseCount('notification_deliveries', 0);
    }

    public function test_closing_session_sends_one_consolidated_report_with_correct_counts(): void
    {
        Notification::fake();

        $admin = User::factory()->create(['role' => 'general_admin']);
        $secretariat = User::factory()->create(['role' => 'secretariat']);
        $session = $this->session($admin);

        $existing = $this->member('Existing', 'Member', 'existing@example.test');
        $firstTime = $this->member('First', 'Timer', 'first@example.test');

        AttendanceRecord::query()->create([
            'devotion_session_id' => $session->id,
            'member_id' => $existing->id,
            'attendance_date' => $session->session_date,
            'status' => 'present',
            'attendee_type' => 'member',
            'check_in_time' => now(),
            'check_in_method' => 'qr_code',
        ]);
        AttendanceRecord::query()->create([
            'devotion_session_id' => $session->id,
            'member_id' => $firstTime->id,
            'attendance_date' => $session->session_date,
            'status' => 'present',
            'attendee_type' => 'first_time',
            'check_in_time' => now(),
            'check_in_method' => 'staff',
        ]);

        $this->actingAs($admin)
            ->patch("/attendance/{$session->id}/status", ['status' => 'closed'])
            ->assertSessionHas('success');

        // Repeating the same close request must not create another logical report.
        $this->actingAs($admin)
            ->patch("/attendance/{$session->id}/status", ['status' => 'closed'])
            ->assertSessionHas('success');

        Notification::assertSentToTimes($admin, AttendanceSessionClosedNotification::class, 1);
        Notification::assertSentToTimes($secretariat, AttendanceSessionClosedNotification::class, 1);

        Notification::assertSentTo($admin, AttendanceSessionClosedNotification::class, function (AttendanceSessionClosedNotification $notification) use ($admin): bool {
            $this->assertSame(2, $notification->summary['total']);
            $this->assertSame(1, $notification->summary['existing_members']);
            $this->assertSame(1, $notification->summary['first_time_attendees']);
            $this->assertSame(['qr_code' => 1, 'staff' => 1], $notification->summary['check_in_methods']);

            $mail = (string) $notification->toMail($admin)->render();
            $this->assertStringContainsString('Total attendance:', $mail);
            $this->assertStringNotContainsString('Existing Member', $mail);
            $this->assertStringNotContainsString('First Timer', $mail);

            return true;
        });

        $session->refresh();
        $this->assertSame('closed', $session->status);
        $this->assertSame(1, $session->closure_sequence);
        $this->assertNotNull($session->closed_at);
        $this->assertSame(2, NotificationDelivery::query()
            ->where('notification_type', AttendanceSessionClosedNotification::class)
            ->count());
    }

    private function session(User $creator): DevotionSession
    {
        return DevotionSession::query()->create([
            'name' => 'Sunday Morning Devotion',
            'session_date' => '2026-12-06',
            'start_time' => '08:00',
            'end_time' => '08:45',
            'location' => 'Main Sanctuary',
            'qr_token' => 'TOKEN-'.str()->random(16),
            'status' => 'open',
            'created_by' => $creator->id,
        ]);
    }

    private function member(string $firstName, string $lastName, string $email): Member
    {
        return Member::query()->create([
            'first_name' => $firstName,
            'last_name' => $lastName,
            'email' => $email,
            'status' => 'active',
            'role' => 'member',
        ]);
    }
}
