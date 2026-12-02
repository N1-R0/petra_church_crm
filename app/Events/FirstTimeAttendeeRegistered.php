<?php

namespace App\Events;

use Illuminate\Foundation\Events\Dispatchable;
use Illuminate\Queue\SerializesModels;

class FirstTimeAttendeeRegistered
{
    use Dispatchable, SerializesModels;

    public function __construct(
        public string $sessionId,
        public string $memberId,
    ) {}
}