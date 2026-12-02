<?php

namespace App\Events;

use Illuminate\Foundation\Events\Dispatchable;
use Illuminate\Queue\SerializesModels;

class AttendanceSessionClosed
{
    use Dispatchable, SerializesModels;

    public function __construct(
        public string $sessionId,
        public int $closureSequence,
    ) {}
}