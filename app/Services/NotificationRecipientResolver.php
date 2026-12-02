<?php

namespace App\Services;

use App\Models\DevotionSession;
use App\Models\User;
use Illuminate\Database\Eloquent\Collection;

class NotificationRecipientResolver
{
    public function newAttendeeOperations(DevotionSession $session): Collection
    {
        return $this->attendanceRecipients($session, [
            'manage_attendance',
            'manage_member_onboarding',
        ]);
    }

    public function attendanceSessionReport(DevotionSession $session): Collection
    {
        return $this->attendanceRecipients($session, [
            'manage_attendance',
            'view_attendance_reports',
            'receive_attendance_reports',
        ]);
    }

    private function attendanceRecipients(DevotionSession $session, array $permissions): Collection
    {
        $users = User::query()
            ->where('status', 'active')
            ->get()
            ->filter(function (User $user) use ($permissions): bool {
                if ($user->hasRole('general_admin', 'secretariat')) {
                    return true;
                }

                foreach ($permissions as $permission) {
                    if ($user->hasPermission($permission)) {
                        return true;
                    }
                }

                return false;
            });

        if ($session->created_by) {
            $creator = User::query()
                ->whereKey($session->created_by)
                ->where('status', 'active')
                ->first();

            if ($creator) {
                $users->push($creator);
            }
        }

        return new Collection($users->unique('id')->values()->all());
    }
}