<?php

namespace App\Http\Controllers;

use App\Models\Club;
use App\Rules\ValidIban;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class ClubController extends Controller
{
    public function edit(): View
    {
        $club = Club::instance();

        return view('club.edit', compact('club'));
    }

    public function update(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'name' => 'required|string|max:255',
            'short_name' => 'nullable|string|max:100',
            'founding_date' => 'nullable|date',
            'registry_number' => 'nullable|string|max:100',
            'registry_court' => 'nullable|string|max:255',
            'tax_number' => 'nullable|string|max:50',
            'street' => 'nullable|string|max:255',
            'house_number' => 'nullable|string|max:20',
            'zip_code' => 'nullable|string|max:10',
            'city' => 'nullable|string|max:255',
            'state' => 'nullable|string|max:100',
            'country' => 'nullable|string|max:2',
            'phone' => 'nullable|string|max:50',
            'fax' => 'nullable|string|max:50',
            'email' => 'nullable|email|max:255',
            'website' => 'nullable|string|max:500',
            'chairman_name' => 'nullable|string|max:255',
            'vice_chairman_name' => 'nullable|string|max:255',
            'treasurer_name' => 'nullable|string|max:255',
            'iban' => ['nullable', 'string', 'max:34', new ValidIban],
            'bic' => 'nullable|string|max:20',
            'bank_name' => 'nullable|string|max:255',
            'account_holder' => 'nullable|string|max:255',
            'creditor_id' => 'nullable|string|max:35',
        ]);

        // IBAN: Leerzeichen entfernen
        if (! empty($validated['iban'])) {
            $validated['iban'] = str_replace(' ', '', $validated['iban']);
        }

        $club = Club::instance();
        $club->update($validated);

        return redirect()->route('club.edit')
            ->with('success', 'Vereinsdaten wurden gespeichert.');
    }
}
