<?php

namespace App\Http\Controllers;

use App\Enums\TemplateCategory;
use App\Enums\TemplateType;
use App\Models\Template;
use App\Services\HtmlSanitizer;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class TemplateController extends Controller
{
    public function index(Request $request): View
    {
        $query = Template::with('creator');

        if ($request->filled('type')) {
            $query->where('type', $request->type);
        }

        if ($request->filled('category')) {
            $query->where('category', $request->category);
        }

        if ($request->filled('search')) {
            $search = $request->search;
            $query->where(function ($q) use ($search) {
                $q->where('name', 'like', "%{$search}%")
                    ->orWhere('subject', 'like', "%{$search}%");
            });
        }

        $templates = $query->orderBy('name')->paginate(20)->withQueryString();

        return view('templates.index', compact('templates'));
    }

    public function create(): View
    {
        $placeholders = Template::availablePlaceholders();

        return view('templates.create', compact('placeholders'));
    }

    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'name' => 'required|string|max:255',
            'type' => ['required', Rule::enum(TemplateType::class)],
            'category' => ['nullable', Rule::enum(TemplateCategory::class)],
            'subject' => 'nullable|string|max:255',
            'body' => 'required|string',
            'is_default' => 'boolean',
            'is_active' => 'boolean',
        ]);

        $validated['body'] = HtmlSanitizer::sanitize($validated['body']);
        $validated['is_default'] = $request->boolean('is_default');
        $validated['is_active'] = $request->boolean('is_active');
        $validated['created_by'] = auth()->id();
        $validated['updated_by'] = auth()->id();

        // If set as default, reset other templates of the same type/category
        if ($validated['is_default'] && $validated['category']) {
            Template::where('type', $validated['type'])
                ->where('category', $validated['category'])
                ->where('is_default', true)
                ->update(['is_default' => false]);
        }

        Template::create($validated);

        return redirect()->route('templates.index')
            ->with('success', 'Vorlage wurde erstellt.');
    }

    public function show(Template $template): View
    {
        $template->load(['creator', 'updater']);

        return view('templates.show', compact('template'));
    }

    public function edit(Template $template): View
    {
        $placeholders = Template::availablePlaceholders();

        return view('templates.edit', compact('template', 'placeholders'));
    }

    public function update(Request $request, Template $template): RedirectResponse
    {
        $validated = $request->validate([
            'name' => 'required|string|max:255',
            'type' => ['required', Rule::enum(TemplateType::class)],
            'category' => ['nullable', Rule::enum(TemplateCategory::class)],
            'subject' => 'nullable|string|max:255',
            'body' => 'required|string',
            'is_default' => 'boolean',
            'is_active' => 'boolean',
        ]);

        $validated['body'] = HtmlSanitizer::sanitize($validated['body']);
        $validated['is_default'] = $request->boolean('is_default');
        $validated['is_active'] = $request->boolean('is_active');
        $validated['updated_by'] = auth()->id();

        // If set as default, reset other templates of the same type/category
        if ($validated['is_default'] && $validated['category']) {
            Template::where('type', $validated['type'])
                ->where('category', $validated['category'])
                ->where('is_default', true)
                ->where('id', '!=', $template->id)
                ->update(['is_default' => false]);
        }

        $template->update($validated);

        return redirect()->route('templates.index')
            ->with('success', 'Vorlage wurde aktualisiert.');
    }

    public function destroy(Template $template): RedirectResponse
    {
        $template->delete();

        return redirect()->route('templates.index')
            ->with('success', 'Vorlage wurde gelöscht.');
    }
}
