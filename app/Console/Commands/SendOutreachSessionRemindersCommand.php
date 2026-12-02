<?php

namespace App\Console\Commands;

use App\Models\AuditLog;
use App\Models\OutreachSession;
use App\Models\User;
use App\Notifications\OutreachSessionScheduledNotification;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Notification;
use Throwable;

class SendOutreachSessionRemindersCommand extends Command
{
    protected $signature = 'petra:outreach-reminders';

    protected $description = 'Send 24-hour reminder notifications for upcoming non-cancelled Outreach Sessions.';

    public function handle(): int
    {
        $tomorrow = now()->addDay()->toDateString();

        $sessions = OutreachSession::query()
            ->whereIn('status', ['Scheduled', 'Active'])
            ->whereDate('outreach_date', $tomorrow)
            ->whereNull('reminder_24h_sent_at')
            ->get();

        $sentCount = 0;

        foreach ($sessions as $session) {
            $ids = is_array($session->assigned_officer_ids) ? $session->assigned_officer_ids : [];
            if ($session->lead_user_id) {
                $ids[] = $session->lead_user_id;
            }
            if ($session->engagement_officer_id) {
                $ids[] = $session->engagement_officer_id;
            }
            if ($session->logging_officer_id) {
                $ids[] = $session->logging_officer_id;
            }
            $ids = array_values(array_unique(array_filter(array_map('intval', $ids))));

            $officers = User::query()->whereIn('id', $ids)->where('status', 'active')->get();
            foreach ($officers as $officer) {
                try {
                    Notification::route('mail', $officer->email)
                        ->notify(new OutreachSessionScheduledNotification($session, 'Assigned Team Member', true));
                    $sentCount++;
                } catch (Throwable) {
                    // Continue safely
                }
            }

            $session->update(['reminder_24h_sent_at' => now()]);

            AuditLog::query()->create([
                'user_id' => null,
                'event' => 'outreach_session_notification_sent',
                'auditable_type' => OutreachSession::class,
                'auditable_id' => (string) $session->id,
                'old_values' => null,
                'new_values' => ['reminder_type' => '24_hour', 'recipients' => $officers->count()],
            ]);
        }

        $this->info("Processed {$sessions->count()} session(s), sent {$sentCount} reminder(s).");

        return self::SUCCESS;
    }
}
