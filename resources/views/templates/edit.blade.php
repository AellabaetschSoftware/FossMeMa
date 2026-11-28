<x-app-layout>
    <x-slot name="header">
        <h1 class="text-2xl font-semibold tracking-tight text-gray-900 dark:text-gray-100">
            Vorlage bearbeiten: {{ $template->name }}
        </h1>
    </x-slot>

    <div class="py-6">
        <div class="px-4 sm:px-6 lg:px-8">
            @if ($errors->any())
                <div class="mb-4 bg-red-100 dark:bg-red-900/50 border border-red-400 dark:border-red-600 text-red-700 dark:text-red-300 px-4 py-3 rounded-sm">
                    <ul class="list-disc list-inside">
                        @foreach ($errors->all() as $error)
                            <li>{{ $error }}</li>
                        @endforeach
                    </ul>
                </div>
            @endif

            <form method="POST" action="{{ route('templates.update', $template) }}" id="template-form">
                @csrf
                @method('PUT')

                <div class="bg-white dark:bg-gray-800 overflow-hidden rounded-md border border-gray-200 dark:border-gray-700">
                    <div class="p-6">
                        <h3 class="text-lg font-medium text-gray-900 dark:text-gray-100 mb-4">Allgemeine Daten</h3>

                        <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                            <div>
                                <label for="name" class="block text-sm font-medium text-gray-700 dark:text-gray-300">Name *</label>
                                <input type="text" name="name" id="name" value="{{ old('name', $template->name) }}" required
                                    class="mt-1 block w-full rounded-md border-gray-300 dark:border-gray-600 dark:bg-gray-700 dark:text-gray-300 shadow-xs focus:border-brand-500 dark:focus:border-brand-400 focus:ring-brand-500 dark:focus:ring-brand-400 sm:text-sm">
                            </div>

                            <div>
                                <label for="type" class="block text-sm font-medium text-gray-700 dark:text-gray-300">Typ *</label>
                                <select name="type" id="type" required
                                    class="mt-1 block w-full rounded-md border-gray-300 dark:border-gray-600 dark:bg-gray-700 dark:text-gray-300 shadow-xs focus:border-brand-500 dark:focus:border-brand-400 focus:ring-brand-500 dark:focus:ring-brand-400 sm:text-sm">
                                    <option value="email" {{ old('type', $template->type) === 'email' ? 'selected' : '' }}>E-Mail</option>
                                    <option value="letter" {{ old('type', $template->type) === 'letter' ? 'selected' : '' }}>Brief</option>
                                    <option value="sepa_mandate" {{ old('type', $template->type) === 'sepa_mandate' ? 'selected' : '' }}>SEPA-Mandat</option>
                                </select>
                            </div>

                            <div>
                                <label for="category" class="block text-sm font-medium text-gray-700 dark:text-gray-300">Kategorie</label>
                                <select name="category" id="category"
                                    class="mt-1 block w-full rounded-md border-gray-300 dark:border-gray-600 dark:bg-gray-700 dark:text-gray-300 shadow-xs focus:border-brand-500 dark:focus:border-brand-400 focus:ring-brand-500 dark:focus:ring-brand-400 sm:text-sm">
                                    <option value="">-- Keine --</option>
                                    <option value="welcome" {{ old('category', $template->category) === 'welcome' ? 'selected' : '' }}>Willkommen</option>
                                    <option value="exit" {{ old('category', $template->category) === 'exit' ? 'selected' : '' }}>Austritt</option>
                                    <option value="reminder" {{ old('category', $template->category) === 'reminder' ? 'selected' : '' }}>Mahnung</option>
                                    <option value="billing" {{ old('category', $template->category) === 'billing' ? 'selected' : '' }}>Abrechnung</option>
                                    <option value="general" {{ old('category', $template->category) === 'general' ? 'selected' : '' }}>Allgemein</option>
                                </select>
                            </div>

                            <div>
                                <label for="subject" class="block text-sm font-medium text-gray-700 dark:text-gray-300">Betreff</label>
                                <input type="text" name="subject" id="subject" value="{{ old('subject', $template->subject) }}"
                                    class="mt-1 block w-full rounded-md border-gray-300 dark:border-gray-600 dark:bg-gray-700 dark:text-gray-300 shadow-xs focus:border-brand-500 dark:focus:border-brand-400 focus:ring-brand-500 dark:focus:ring-brand-400 sm:text-sm">
                            </div>
                        </div>

                        <div class="mt-4 flex items-center space-x-6">
                            <label class="flex items-center">
                                <input type="checkbox" name="is_default" value="1" {{ old('is_default', $template->is_default) ? 'checked' : '' }}
                                    class="rounded-sm border-gray-300 dark:border-gray-600 text-brand-600 shadow-xs focus:ring-brand-500">
                                <span class="ml-2 text-sm text-gray-600 dark:text-gray-400">Standardvorlage für diese Kategorie</span>
                            </label>
                            <label class="flex items-center">
                                <input type="hidden" name="is_active" value="0">
                                <input type="checkbox" name="is_active" value="1" {{ old('is_active', $template->is_active) ? 'checked' : '' }}
                                    class="rounded-sm border-gray-300 dark:border-gray-600 text-brand-600 shadow-xs focus:ring-brand-500">
                                <span class="ml-2 text-sm text-gray-600 dark:text-gray-400">Aktiv</span>
                            </label>
                        </div>
                    </div>
                </div>

                <!-- Placeholder reference -->
                <div class="mt-6 bg-white dark:bg-gray-800 overflow-hidden rounded-md border border-gray-200 dark:border-gray-700">
                    <div class="p-6">
                        <details>
                            <summary class="text-lg font-medium text-gray-900 dark:text-gray-100 cursor-pointer">Verfügbare Platzhalter</summary>
                            <div class="mt-4 grid grid-cols-1 md:grid-cols-2 lg:grid-cols-4 gap-4">
                                @foreach ($placeholders as $group => $items)
                                    <div>
                                        <h4 class="text-sm font-semibold text-gray-700 dark:text-gray-300 mb-2">{{ $group }}</h4>
                                        <ul class="text-xs text-gray-600 dark:text-gray-400 space-y-1">
                                            @foreach ($items as $placeholder => $label)
                                                <li>
                                                    <code class="bg-gray-100 dark:bg-gray-900 px-1 py-0.5 rounded-sm cursor-pointer hover:bg-brand-100 placeholder-insert" data-placeholder="{{ $placeholder }}">{{ $placeholder }}</code>
                                                    <span class="text-gray-400 dark:text-gray-500 dark:text-gray-400">{{ $label }}</span>
                                                </li>
                                            @endforeach
                                        </ul>
                                    </div>
                                @endforeach
                            </div>
                        </details>
                    </div>
                </div>

                <!-- Editor -->
                <div class="mt-6 bg-white dark:bg-gray-800 overflow-hidden rounded-md border border-gray-200 dark:border-gray-700">
                    <div class="p-6">
                        <h3 class="text-lg font-medium text-gray-900 dark:text-gray-100 mb-4">Inhalt *</h3>

                        <!-- Toolbar -->
                        <div id="toolbar" class="border border-b-0 border-gray-300 dark:border-gray-600 rounded-t-md bg-gray-50 dark:bg-gray-700 p-2 flex flex-wrap gap-1">
                            <x-button variant="secondary" size="sm" class="font-bold" type="button" onclick="formatDoc('bold')" title="Fett">B</x-button>
                            <x-button variant="secondary" size="sm" class="italic" type="button" onclick="formatDoc('italic')" title="Kursiv">I</x-button>
                            <x-button variant="secondary" size="sm" class="underline" type="button" onclick="formatDoc('underline')" title="Unterstrichen">U</x-button>
                            <span class="border-l border-gray-300 dark:border-gray-600 mx-1"></span>
                            <x-button variant="secondary" size="sm" type="button" onclick="formatDoc('insertUnorderedList')" title="Aufzählung">&#8226; Liste</x-button>
                            <x-button variant="secondary" size="sm" type="button" onclick="formatDoc('insertOrderedList')" title="Nummerierung">1. Liste</x-button>
                            <span class="border-l border-gray-300 dark:border-gray-600 mx-1"></span>
                            <select onchange="formatBlock(this.value); this.value='';" aria-label="Überschrift einfügen" class="rounded-md border border-gray-300 bg-white px-2 py-1 text-sm text-gray-700 shadow-xs dark:border-gray-600 dark:bg-gray-800 dark:text-gray-200">
                                <option value="">Überschrift</option>
                                <option value="h1">H1</option>
                                <option value="h2">H2</option>
                                <option value="h3">H3</option>
                                <option value="p">Normal</option>
                            </select>
                            <span class="border-l border-gray-300 dark:border-gray-600 mx-1"></span>
                            <x-button variant="secondary" size="sm" type="button" onclick="formatDoc('justifyLeft')" title="Linksbündig">&#8676;</x-button>
                            <x-button variant="secondary" size="sm" type="button" onclick="formatDoc('justifyCenter')" title="Zentriert">&#8596;</x-button>
                            <x-button variant="secondary" size="sm" type="button" onclick="formatDoc('justifyRight')" title="Rechtsbündig">&#8677;</x-button>
                        </div>

                        <!-- Contenteditable editor -->
                        <div id="editor" contenteditable="true"
                            class="border border-gray-300 dark:border-gray-600 rounded-b-md p-4 min-h-[300px] prose dark:prose-invert max-w-none focus:outline-hidden focus:ring-2 focus:ring-brand-500 bg-white dark:bg-gray-900 dark:text-gray-100">
                            {!! \App\Services\HtmlSanitizer::sanitize(old('body', $template->body)) !!}
                        </div>

                        <textarea name="body" id="body-hidden" class="hidden">{{ old('body', $template->body) }}</textarea>
                    </div>
                </div>

                <div class="mt-6 flex justify-end space-x-3">
                    <x-button variant="secondary" href="{{ route('templates.index') }}">
                        Abbrechen
                    </x-button>
                    <x-button variant="primary" type="submit">
                        Speichern
                    </x-button>
                </div>
            </form>
        </div>
    </div>

    <style>
        #editor ul { list-style-type: disc; padding-left: 1.5em; margin: 0.5em 0; }
        #editor ol { list-style-type: decimal; padding-left: 1.5em; margin: 0.5em 0; }
        #editor li { display: list-item; }
    </style>

    <script>
        function formatDoc(cmd) {
            document.execCommand(cmd, false, null);
            document.getElementById('editor').focus();
        }

        function formatBlock(tag) {
            if (tag) {
                document.execCommand('formatBlock', false, '<' + tag + '>');
                document.getElementById('editor').focus();
            }
        }

        document.getElementById('template-form').addEventListener('submit', function() {
            document.getElementById('body-hidden').value = document.getElementById('editor').innerHTML;
        });

        var savedSelection = null;
        var editorEl = document.getElementById('editor');

        // Track selection changes continuously while editor is focused
        document.addEventListener('selectionchange', function() {
            var sel = window.getSelection();
            if (sel.rangeCount > 0 && editorEl.contains(sel.anchorNode)) {
                savedSelection = sel.getRangeAt(0).cloneRange();
            }
        });

        document.querySelectorAll('.placeholder-insert').forEach(function(el) {
            el.addEventListener('mousedown', function(e) {
                e.preventDefault();
            });
            el.addEventListener('click', function(e) {
                e.preventDefault();
                var placeholder = this.dataset.placeholder;

                if (savedSelection && editorEl.contains(savedSelection.startContainer)) {
                    var sel = window.getSelection();
                    sel.removeAllRanges();
                    sel.addRange(savedSelection);
                } else {
                    editorEl.focus();
                    var sel = window.getSelection();
                    sel.selectAllChildren(editorEl);
                    sel.collapseToEnd();
                }

                document.execCommand('insertText', false, placeholder);

                // Update saved selection after insertion
                var sel = window.getSelection();
                if (sel.rangeCount > 0) {
                    savedSelection = sel.getRangeAt(0).cloneRange();
                }
            });
        });
    </script>
</x-app-layout>
