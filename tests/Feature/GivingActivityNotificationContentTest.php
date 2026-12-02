<?php

namespace Tests\Feature;

use App\Models\User;
use App\Notifications\GivingActivityNotification;
use Tests\TestCase;

class GivingActivityNotificationContentTest extends TestCase
{
    public function test_giving_notification_renders_the_intended_title_and_safe_summary(): void
    {
        $user = new User([
            'name' => 'Ada Member',
            'email' => 'ada@example.test',
        ]);

        $notification = new GivingActivityNotification(
            eventTitle: 'Contribution verified',
            safeSummary: 'Your contribution record has been verified. Sign in securely to review it.',
        );

        $mail = $notification->toMail($user);
        $rendered = (string) $mail->render();

        $this->assertSame('Petra Church CRM: Contribution verified', $mail->subject);
        $this->assertStringContainsString('Your contribution record has been verified.', $rendered);
        $this->assertStringNotContainsString('Ada Member: Contribution verified', $rendered);
    }
}
