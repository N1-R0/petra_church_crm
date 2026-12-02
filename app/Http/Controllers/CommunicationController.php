<?php

namespace App\Http\Controllers;

use App\Models\Communication;
use App\Models\Member;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Inertia\Inertia;
use Inertia\Response;

class CommunicationController extends Controller
{
    public function index(Request $request): Response
    {
        abort_unless($request->user()?->hasRole('admin', 'staff', 'pastor'), 403);

        $communications = Communication::query()
            ->with(['member:id,first_name,last_name,email'])
            ->orderByDesc('sent_at')
            ->orderByDesc('created_at')
            ->paginate(15)
            ->withQueryString();

        $members = Member::query()
            ->orderBy('last_name')
            ->orderBy('first_name')
            ->limit(150)
            ->get(['id', 'first_name', 'last_name', 'email']);

        return Inertia::render('Communications/Index', [
            'communications' => $communications,
            'members' => $members->map(fn (Member $m) => [
                'id' => $m->id,
                'full_name' => $m->full_name,
                'email' => $m->email,
            ]),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        abort_unless($request->user()?->hasRole('admin', 'staff', 'pastor'), 403);

        $validated = $request->validate([
            'member_id' => ['required', 'uuid', 'exists:members,id'],
            'type' => ['required', Rule::in(['email', 'phone', 'sms', 'in_person'])],
            'direction' => ['required', Rule::in(['outbound', 'inbound'])],
            'subject' => ['required', 'string', 'max:255'],
            'message' => ['required', 'string', 'max:5000'],
            'status' => ['required', Rule::in(['draft', 'sent', 'delivered', 'failed'])],
        ]);

        Communication::create([
            ...$validated,
            'sent_at' => now(),
            'summary' => mb_substr($validated['message'], 0, 180),
            'created_by' => $request->user()->id,
        ]);

        return back()->with('success', 'Communication logged successfully.');
    }
}
