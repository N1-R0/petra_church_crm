<?php

namespace App\Http\Controllers;

use App\Models\AuditLog;
use App\Models\Communication;
use App\Models\Donation;
use App\Models\Member;
use App\Models\PastoralNote;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

class MemberActivityController extends Controller
{
    public function donation(Request $r, Member $member): RedirectResponse
    {
        abort_unless((bool) config('features.giving'), 404);
        abort_unless($r->user()?->hasGivingPermission('record_contribution'), 403);

        $d = $r->validate([
            'donation_date' => ['required', 'date', 'before_or_equal:today'],
            'amount' => ['required', 'numeric', 'min:0.01'],
            'currency' => ['required', 'string', Rule::in(['NGN'])],
            'fund' => ['required', 'string', 'max:64'],
            'payment_method' => ['nullable', 'string', 'max:32'],
            'receipt_number' => ['nullable', 'string', 'max:100', 'unique:donations,receipt_number'],
            'notes' => ['nullable', 'string', 'max:2000'],
        ]);

        $donation = $member->donations()->create([
            'donation_date' => $d['donation_date'],
            'amount' => round((float) $d['amount'], 2),
            'currency' => 'NGN',
            'fund' => $d['fund'],
            'contribution_type' => $d['fund'],
            'payment_method' => $d['payment_method'] ?? 'Bank Transfer',
            'status' => 'Pending',
            'receipt_number' => $d['receipt_number'] ?: ('PTR-'.now()->format('Ymd').'-'.strtoupper(Str::random(6))),
            'verification_code' => 'VRF-'.strtoupper(Str::random(16)),
            'notes' => $d['notes'] ?? null,
            'recorded_by' => $r->user()->id,
        ]);

        AuditLog::query()->create([
            'user_id' => $r->user()->id,
            'event' => 'contribution_recorded',
            'auditable_type' => Donation::class,
            'auditable_id' => (string) $donation->getKey(),
            'old_values' => null,
            'new_values' => [
                'contribution_type' => $donation->contribution_type,
                'amount' => (float) $donation->amount,
                'currency' => 'NGN',
                'status' => $donation->status,
            ],
            'ip_address' => $r->ip(),
            'user_agent' => $r->userAgent(),
        ]);

        return back()->with('success', 'Contribution recorded in NGN (Pending verification).');
    }

    public function communication(Request $r, Member $member): RedirectResponse
    {
        $this->authorize('update', $member);
        $d = $r->validate([
            'type' => ['required', 'string', 'max:32'],
            'direction' => ['required', Rule::in(['inbound', 'outbound'])],
            'subject' => ['nullable', 'string', 'max:255'],
            'message' => ['nullable', 'string', 'max:5000'],
            'sent_at' => ['nullable', 'date'],
            'status' => ['required', Rule::in(['draft', 'sent', 'delivered', 'failed'])],
            'summary' => ['nullable', 'string', 'max:1000'],
        ]);
        $member->communications()->create([...$d, 'created_by' => $r->user()->id]);

        return back()->with('success', 'Communication recorded.');
    }

    public function pastoralNote(Request $r, Member $member): RedirectResponse
    {
        $this->authorize('create', PastoralNote::class);
        $d = $r->validate([
            'note_date' => ['required', 'date'],
            'category' => ['required', 'string', 'max:48'],
            'content' => ['required', 'string', 'max:10000'],
            'follow_up_status' => ['required', Rule::in(['not_required', 'pending', 'completed'])],
            'follow_up_due_date' => ['nullable', 'date'],
            'confidential' => ['boolean'],
        ]);
        $member->pastoralNotes()->create([...$d, 'author_id' => $r->user()->id]);

        return back()->with('success', 'Confidential pastoral note saved.');
    }
}
