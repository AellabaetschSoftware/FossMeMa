<x-app-layout>
    <x-slot name="header">
        <h1 class="text-2xl font-semibold tracking-tight text-gray-900 dark:text-gray-100">
            Neue Korrespondenz erstellen
        </h1>
    </x-slot>

    <div class="py-6">
        <div class="px-4 sm:px-6 lg:px-8" x-data="correspondenceForm()">
            @if ($errors->any())
                <div class="mb-4 bg-red-100 dark:bg-red-900/50 border border-red-400 dark:border-red-600 text-red-700 dark:text-red-300 px-4 py-3 rounded-sm">
                    <ul class="list-disc list-inside">
                        @foreach ($errors->all() as $error)
                            <li>{{ $error }}</li>
                        @endforeach
                    </ul>
                </div>
            @endif

            <form method="POST" action="{{ route('correspondence.store') }}" id="correspondence-form">
                @csrf

                <!-- Step 1: Type and template -->
                <div class="bg-white dark:bg-gray-800 overflow-hidden rounded-md border border-gray-200 dark:border-gray-700">
                    <div class="p-6">
                        <h3 class="text-lg font-medium text-gray-900 dark:text-gray-100 mb-4">1. Typ und Vorlage</h3>

                        <div class="grid grid-cols-1 md:grid-cols-3 gap-6">
                            <div>
                                <label for="type" class="block text-sm font-medium text-gray-700 dark:text-gray-300">Typ *</label>
                                <select name="type" id="type" required x-model="type"
                                    class="mt-1 block w-full rounded-md border-gray-300 dark:border-gray-600 dark:bg-gray-700 dark:text-gray-300 shadow-xs focus:border-brand-500 dark:focus:border-brand-400 focus:ring-brand-500 dark:focus:ring-brand-400 sm:text-sm">
                                    <option value="">-- Bitte wählen --</option>
                                    <option value="email" {{ old('type') === 'email' ? 'selected' : '' }}>E-Mail</option>
                                    <option value="letter" {{ old('type') === 'letter' ? 'selected' : '' }}>Brief (Serienbrief/PDF)</option>
                                </select>
                            </div>

                            <div>
                                <label for="template_id" class="block text-sm font-medium text-gray-700 dark:text-gray-300">Vorlage (optional)</label>
                                <select name="template_id" id="template_id" x-model="templateId" @change="loadTemplate()"
                                    class="mt-1 block w-full rounded-md border-gray-300 dark:border-gray-600 dark:bg-gray-700 dark:text-gray-300 shadow-xs focus:border-brand-500 dark:focus:border-brand-400 focus:ring-brand-500 dark:focus:ring-brand-400 sm:text-sm">
                                    <option value="">-- Keine Vorlage --</option>
                                    @foreach ($templates as $template)
                                        <option value="{{ $template->uuid }}" data-type="{{ $template->type }}">
                                            {{ $template->name }} ({{ $template->type_label }})
                                        </option>
                                    @endforeach
                                </select>
                            </div>

                            <div>
                                <label for="subject" class="block text-sm font-medium text-gray-700 dark:text-gray-300">Betreff *</label>
                                <input type="text" name="subject" id="subject" x-model="subject" value="{{ old('subject') }}" required
                                    class="mt-1 block w-full rounded-md border-gray-300 dark:border-gray-600 dark:bg-gray-700 dark:text-gray-300 shadow-xs focus:border-brand-500 dark:focus:border-brand-400 focus:ring-brand-500 dark:focus:ring-brand-400 sm:text-sm">
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Step 2: Content -->
                <div class="mt-6 bg-white dark:bg-gray-800 overflow-hidden rounded-md border border-gray-200 dark:border-gray-700">
                    <div class="p-6">
                        <div class="flex justify-between items-center mb-4">
                            <h3 class="text-lg font-medium text-gray-900 dark:text-gray-100">2. Inhalt</h3>
                            <button type="button" @click="showPlaceholders = !showPlaceholders"
                                class="text-sm text-brand-600 dark:text-brand-400 hover:text-brand-900 dark:hover:text-brand-300">
                                Platzhalter <span x-text="showPlaceholders ? 'ausblenden' : 'einblenden'"></span>
                            </button>
                        </div>

                        <!-- Placeholders -->
                        <div x-show="showPlaceholders" x-transition class="mb-4 p-4 bg-gray-50 dark:bg-gray-700 rounded-md">
                            <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-4 gap-4">
                                @foreach (\App\Models\Template::availablePlaceholders() as $group => $items)
                                    <div>
                                        <h4 class="text-sm font-semibold text-gray-700 dark:text-gray-300 mb-2">{{ $group }}</h4>
                                        <ul class="text-xs text-gray-600 dark:text-gray-400 space-y-1">
                                            @foreach ($items as $placeholder => $label)
                                                <li>
                                                    <code class="bg-white dark:bg-gray-800 px-1 py-0.5 rounded-sm cursor-pointer hover:bg-brand-100 placeholder-insert" data-placeholder="{{ $placeholder }}">{{ $placeholder }}</code>
                                                </li>
                                            @endforeach
                                        </ul>
                                    </div>
                                @endforeach
                            </div>
                        </div>

                        <!-- Toolbar -->
                        <div class="border border-b-0 border-gray-300 dark:border-gray-600 rounded-t-md bg-gray-50 dark:bg-gray-700 p-2 flex flex-wrap gap-1">
                            <x-button variant="secondary" size="sm" class="font-bold" type="button" onclick="formatDoc('bold')" title="Fett">B</x-button>
                            <x-button variant="secondary" size="sm" class="italic" type="button" onclick="formatDoc('italic')" title="Kursiv">I</x-button>
                            <x-button variant="secondary" size="sm" class="underline" type="button" onclick="formatDoc('underline')" title="Unterstrichen">U</x-button>
                            <span class="border-l border-gray-300 dark:border-gray-600 mx-1"></span>
                            <x-button variant="secondary" size="sm" type="button" onclick="formatDoc('insertUnorderedList')">&#8226; Liste</x-button>
                            <x-button variant="secondary" size="sm" type="button" onclick="formatDoc('insertOrderedList')">1. Liste</x-button>
                            <span class="border-l border-gray-300 dark:border-gray-600 mx-1"></span>
                            <select onchange="formatBlock(this.value); this.value='';" aria-label="Überschrift einfügen" class="rounded-md border border-gray-300 bg-white px-2 py-1 text-sm text-gray-700 shadow-xs dark:border-gray-600 dark:bg-gray-800 dark:text-gray-200">
                                <option value="">Überschrift</option>
                                <option value="h1">H1</option>
                                <option value="h2">H2</option>
                                <option value="h3">H3</option>
                                <option value="p">Normal</option>
                            </select>
                        </div>

                        <div id="editor" contenteditable="true"
                            class="border border-gray-300 dark:border-gray-600 rounded-b-md p-4 min-h-[250px] prose dark:prose-invert max-w-none focus:outline-hidden focus:ring-2 focus:ring-brand-500 bg-white dark:bg-gray-900 dark:text-gray-100">
                            {!! \App\Services\HtmlSanitizer::sanitize(old('body', '')) !!}
                        </div>

                        <textarea name="body" id="body-hidden" class="hidden">{{ old('body', '') }}</textarea>
                    </div>
                </div>

                <!-- Step 3: Recipients -->
                <div class="mt-6 bg-white dark:bg-gray-800 overflow-hidden rounded-md border border-gray-200 dark:border-gray-700">
                    <div class="p-6">
                        <h3 class="text-lg font-medium text-gray-900 dark:text-gray-100 mb-4">3. Empfänger auswählen</h3>

                        <!-- Quick filters -->
                        <div class="mb-4 flex flex-wrap gap-4 items-end">
                            <div>
                                <label for="department-filter" class="block text-sm font-medium text-gray-700 dark:text-gray-300">Abteilung</label>
                                <select id="department-filter" x-model="departmentFilter" @change="filterByDepartment()"
                                    class="mt-1 block w-full rounded-md border-gray-300 dark:border-gray-600 dark:bg-gray-700 dark:text-gray-300 shadow-xs focus:border-brand-500 dark:focus:border-brand-400 focus:ring-brand-500 dark:focus:ring-brand-400 sm:text-sm">
                                    <option value="">Alle</option>
                                    @foreach ($departments as $dept)
                                        <option value="{{ $dept->id }}">{{ $dept->name }}</option>
                                    @endforeach
                                </select>
                            </div>
                            <div class="flex space-x-2">
                                <x-button variant="secondary" size="sm" type="button" @click="selectAll()">
                                    Alle auswählen
                                </x-button>
                                <x-button variant="secondary" size="sm" type="button" @click="deselectAll()">
                                    Keine auswählen
                                </x-button>
                            </div>
                            <div class="text-sm text-gray-600 dark:text-gray-400">
                                <span x-text="selectedCount"></span> von {{ count($members) }} ausgewählt
                            </div>
                        </div>

                        <div class="max-h-96 overflow-y-auto border border-gray-200 dark:border-gray-700 rounded-md">
                            <table class="min-w-full divide-y divide-gray-200 dark:divide-gray-700">
                                <thead class="bg-gray-50 dark:bg-gray-700 sticky top-0">
                                    <tr>
                                        <th scope="col" class="px-4 py-2 text-left text-xs font-medium text-gray-500 dark:text-gray-400">
                                            <input type="checkbox" @change="toggleAll($event)" class="rounded-sm border-gray-300 dark:border-gray-600">
                                        </th>
                                        <th scope="col" class="px-4 py-2 text-left text-sm font-medium text-gray-600 dark:text-gray-300">Name</th>
                                        <th scope="col" class="px-4 py-2 text-left text-sm font-medium text-gray-600 dark:text-gray-300">Nr.</th>
                                        <th scope="col" class="px-4 py-2 text-left text-sm font-medium text-gray-600 dark:text-gray-300">E-Mail</th>
                                        <th scope="col" class="px-4 py-2 text-left text-sm font-medium text-gray-600 dark:text-gray-300">Abteilungen</th>
                                    </tr>
                                </thead>
                                <tbody class="divide-y divide-gray-200 dark:divide-gray-700">
                                    @foreach ($members as $member)
                                        <tr class="member-row" data-departments="{{ $member->activeDepartments->pluck('id')->implode(',') }}"
                                            x-show="!departmentFilter || '{{ $member->activeDepartments->pluck('id')->implode(',') }}'.split(',').includes(departmentFilter)">
                                            <td class="px-4 py-2">
                                                <input type="checkbox" name="member_ids[]" value="{{ $member->id }}"
                                                    {{ in_array($member->id, old('member_ids', $preselectedMemberIds)) ? 'checked' : '' }}
                                                    class="member-checkbox rounded-sm border-gray-300 dark:border-gray-600 text-brand-600"
                                                    @change="updateCount()">
                                            </td>
                                            <td class="px-4 py-2 text-sm text-gray-900 dark:text-gray-100">{{ $member->last_name }}, {{ $member->first_name }}</td>
                                            <td class="px-4 py-2 text-sm text-gray-500 dark:text-gray-400">{{ $member->member_number }}</td>
                                            <td class="px-4 py-2 text-sm text-gray-500 dark:text-gray-400">{{ $member->email ?? '-' }}</td>
                                            <td class="px-4 py-2 text-sm text-gray-500 dark:text-gray-400">{{ $member->activeDepartments->pluck('name')->implode(', ') }}</td>
                                        </tr>
                                    @endforeach
                                </tbody>
                            </table>
                        </div>

                        <div x-show="type === 'email'" class="mt-3 p-3 bg-amber-50 border border-amber-200 rounded-md">
                            <p class="text-sm text-amber-700">Hinweis: Mitglieder ohne E-Mail-Adresse werden beim E-Mail-Versand übersprungen.</p>
                        </div>
                    </div>
                </div>

                <div class="mt-6 flex justify-end space-x-3">
                    <x-button variant="secondary" href="{{ route('correspondence.index') }}">
                        Abbrechen
                    </x-button>
                    <x-button variant="primary" type="submit">
                        Korrespondenz erstellen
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

        document.getElementById('correspondence-form').addEventListener('submit', function() {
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

        function correspondenceForm() {
            return {
                type: '{{ old('type', '') }}',
                templateId: '{{ old('template_id', '') }}',
                subject: '{{ old('subject', '') }}',
                showPlaceholders: false,
                departmentFilter: '',
                selectedCount: 0,

                init() {
                    this.updateCount();
                },

                loadTemplate() {
                    if (!this.templateId) return;

                    fetch('/correspondence/load-template/' + this.templateId)
                        .then(response => response.json())
                        .then(data => {
                            this.subject = data.subject || '';
                            document.getElementById('subject').value = this.subject;
                            document.getElementById('editor').innerHTML = data.body || '';
                            if (data.type === 'email' || data.type === 'letter') {
                                this.type = data.type;
                            }
                        });
                },

                filterByDepartment() {
                    // Visibility is handled by x-show
                },

                selectAll() {
                    document.querySelectorAll('.member-row').forEach(function(row) {
                        if (row.style.display !== 'none' && !row.hasAttribute('hidden')) {
                            var cb = row.querySelector('.member-checkbox');
                            if (cb) cb.checked = true;
                        }
                    });
                    this.updateCount();
                },

                deselectAll() {
                    document.querySelectorAll('.member-checkbox').forEach(function(cb) {
                        cb.checked = false;
                    });
                    this.updateCount();
                },

                toggleAll(event) {
                    var checked = event.target.checked;
                    document.querySelectorAll('.member-row').forEach(function(row) {
                        if (row.style.display !== 'none') {
                            var cb = row.querySelector('.member-checkbox');
                            if (cb) cb.checked = checked;
                        }
                    });
                    this.updateCount();
                },

                updateCount() {
                    this.selectedCount = document.querySelectorAll('.member-checkbox:checked').length;
                }
            }
        }
    </script>
</x-app-layout>
