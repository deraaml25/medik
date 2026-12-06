<?php

namespace App\Http\Controllers;

use App\Models\Child;
use App\Models\Reminder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;

class ReminderController extends Controller
{
    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'child_id' => ['required', 'integer', 'exists:children,id'],
            'jatuh_tempo' => ['required', 'date'],
            'catatan' => ['nullable', 'string', 'max:255'],
        ]);

        $child = Child::findOrFail($validated['child_id']);
        Gate::authorize('update', $child);

        Reminder::firstOrCreate(
            [
                'child_id' => $child->id,
                'jenis' => 'imunisasi_manual',
                'jatuh_tempo' => $validated['jatuh_tempo'],
            ],
            [
                'catatan' => $validated['catatan'] ?? 'Jadwal imunisasi (catatan orang tua).',
            ]
        );

        return back()->with('success', 'Pengingat imunisasi berhasil ditambahkan.');
    }

    public function selesai(Reminder $reminder): RedirectResponse
    {
        Gate::authorize('update', $reminder->child);
        $reminder->update(['selesai_pada' => now()]);

        return back()->with('success', 'Pengingat ditandai selesai.');
    }

    public function tunda(Reminder $reminder): RedirectResponse
    {
        Gate::authorize('update', $reminder->child);
        $reminder->update(['jatuh_tempo' => $reminder->jatuh_tempo->copy()->addDays(7)]);

        return back()->with('success', 'Pengingat ditunda 7 hari.');
    }
}
