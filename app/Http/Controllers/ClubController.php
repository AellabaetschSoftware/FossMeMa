<?php

namespace App\Http\Controllers;

use App\Http\Requests\ClubRequest;
use App\Models\Club;
use Illuminate\Http\RedirectResponse;
use Illuminate\View\View;

class ClubController extends Controller
{
    public function edit(): View
    {
        $club = Club::instance();

        return view('club.edit', compact('club'));
    }

    public function update(ClubRequest $request): RedirectResponse
    {
        $club = Club::instance();
        $club->update($request->clubData());

        return redirect()->route('club.edit')
            ->with('success', 'Vereinsdaten wurden gespeichert.');
    }
}
