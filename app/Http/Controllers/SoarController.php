<?php

namespace App\Http\Controllers;

use App\Models\SoarEntry;
use Illuminate\Http\Request;

class SoarController extends Controller
{
    public function index()
    {
        $entries = SoarEntry::with('risks')->latest()->get()->groupBy('quadrant');

        return view('risk.soar.index', compact('entries'));
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'quadrant' => 'required|in:strength,opportunity,aspiration,result',
            'title' => 'required|string|max:255',
            'description' => 'nullable|string',
            'period' => 'nullable|string|max:255',
        ]);

        SoarEntry::create($validated);

        return redirect()->route('soar.index')->with('success', 'SOAR entry added.');
    }

    public function update(Request $request, SoarEntry $soar)
    {
        $validated = $request->validate([
            'quadrant' => 'required|in:strength,opportunity,aspiration,result',
            'title' => 'required|string|max:255',
            'description' => 'nullable|string',
            'period' => 'nullable|string|max:255',
        ]);

        $soar->update($validated);

        return redirect()->route('soar.index')->with('success', 'SOAR entry updated.');
    }

    public function destroy(SoarEntry $soar)
    {
        // Detach only — linked risks must never be cascade-deleted by removing their source SOAR entry.
        $soar->risks()->detach();
        $soar->delete();

        return redirect()->route('soar.index')->with('success', 'SOAR entry deleted.');
    }

    public function generateRisk(SoarEntry $soar)
    {
        return redirect()->route('risk.create', ['from_soar' => $soar->id]);
    }
}
