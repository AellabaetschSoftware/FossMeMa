<x-app-layout>
    <x-slot name="header">
        <div class="flex flex-wrap items-center justify-between gap-3">
            <h2 class="font-semibold text-xl text-gray-800 dark:text-gray-200 leading-tight">
                Korrespondenz: {{ $correspondence->subject ?? 'Ohne Betreff' }}
            </h2>
            <a href="{{ route('correspondence.index') }}" class="inline-flex items-center px-4 py-2 bg-white dark:bg-gray-800 border border-gray-300 dark:border-gray-600 rounded-md font-semibold text-xs text-gray-700 dark:text-gray-300 uppercase tracking-widest shadow-sm hover:bg-gray-50 dark:hover:bg-gray-700 transition ease-in-out duration-150">
                Zurück
            </a>
        </div>
    </x-slot>

    <div class="py-12">
        <div class="max-w-7xl mx-auto sm:px-6 lg:px-8">
            @if (session('success'))
                <div class="mb-4 bg-green-100 dark:bg-green-900/50 border border-green-400 dark:border-green-600 text-green-700 dark:text-green-300 px-4 py-3 rounded">
                    {{ session('success') }}
                </div>
            @endif

            @if (session('error'))
                <div class="mb-4 bg-red-100 dark:bg-red-900/50 border border-red-400 dark:border-red-600 text-red-700 dark:text-red-300 px-4 py-3 rounded">
                    {{ session('error') }}
                </div>
            @endif

            @if (session('warning'))
                <div class="mb-4 bg-yellow-100 border border-yellow-400 text-yellow-700 px-4 py-3 rounded">
                    {{ session('warning') }}
                </div>
            @endif

            <!-- Status and actions -->
            <div class="bg-white dark:bg-gray-800 overflow-hidden shadow-sm sm:rounded-lg">
                <div class="p-6">
                    <div class="flex flex-wrap justify-between items-start gap-4">
                        <div>
                            <h3 class="text-lg font-medium text-gray-900 dark:text-gray-100 mb-2">Übersicht</h3>
                            <dl class="grid grid-cols-1 md:grid-cols-2 gap-4">
                                <div>
                                    <dt class="text-sm font-medium text-gray-500 dark:text-gray-400">Typ</dt>
                                    <dd class="mt-1 text-sm text-gray-900 dark:text-gray-100">{{ $correspondence->type_label }}</dd>
                                </div>
                                <div>
                                    <dt class="text-sm font-medium text-gray-500 dark:text-gray-400">Status</dt>
                                    <dd class="mt-1">
                                        @php
                                            $statusColor = match($correspondence->status) {
                                                'draft' => 'gray',
                                                'processing' => 'yellow',
                                                'sent' => 'green',
                                                'partially_sent' => 'orange',
                                                'failed' => 'red',
                                                default => 'gray',
                                            };
                                        @endphp
                                        <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-medium bg-{{ $statusColor }}-100 text-{{ $statusColor }}-800">
                                            {{ $correspondence->status_label }}
                                        </span>
                                    </dd>
                                </div>
                                <div>
                                    <dt class="text-sm font-medium text-gray-500 dark:text-gray-400">Vorlage</dt>
                                    <dd class="mt-1 text-sm text-gray-900 dark:text-gray-100">
                                        @if ($correspondence->template)
                                            <a href="{{ route('templates.show', $correspondence->template) }}" class="text-indigo-600 dark:text-indigo-400 hover:text-indigo-900 dark:hover:text-indigo-300">
                                                {{ $correspondence->template->name }}
                                            </a>
                                        @else
                                            Freier Text
                                        @endif
                                    </dd>
                                </div>
                                <div>
                                    <dt class="text-sm font-medium text-gray-500 dark:text-gray-400">Empfänger</dt>
                                    <dd class="mt-1 text-sm text-gray-900 dark:text-gray-100">{{ $correspondence->recipient_count }}</dd>
                                </div>
                                <div>
                                    <dt class="text-sm font-medium text-gray-500 dark:text-gray-400">Erstellt von</dt>
                                    <dd class="mt-1 text-sm text-gray-900 dark:text-gray-100">{{ $correspondence->sender?->name ?? '-' }}</dd>
                                </div>
                                <div>
                                    <dt class="text-sm font-medium text-gray-500 dark:text-gray-400">Erstellt am</dt>
                                    <dd class="mt-1 text-sm text-gray-900 dark:text-gray-100">{{ $correspondence->created_at->format('d.m.Y H:i') }}</dd>
                                </div>
                                @if ($correspondence->sent_at)
                                <div>
                                    <dt class="text-sm font-medium text-gray-500 dark:text-gray-400">Versendet am</dt>
                                    <dd class="mt-1 text-sm text-gray-900 dark:text-gray-100">{{ $correspondence->sent_at->format('d.m.Y H:i') }}</dd>
                                </div>
                                @endif
                            </dl>
                        </div>

                        <div class="flex flex-col space-y-2">
                            @if ($correspondence->status === 'draft')
                                @can('correspondence.send')
                                <form method="POST" action="{{ route('correspondence.send', $correspondence) }}"
                                    onsubmit="return confirm('{{ $correspondence->type === 'email' ? 'E-Mails jetzt versenden?' : 'Serienbrief-PDF jetzt erstellen?' }}')">
                                    @csrf
                                    <button type="submit" class="inline-flex items-center px-4 py-2 bg-green-600 border border-transparent rounded-md font-semibold text-xs text-white uppercase tracking-widest hover:bg-green-700 transition ease-in-out duration-150">
                                        {{ $correspondence->type === 'email' ? 'E-Mails versenden' : 'PDF erstellen' }}
                                    </button>
                                </form>
                                @endcan
                            @endif

                            @if ($correspondence->pdf_file_path)
                                <a href="{{ route('correspondence.download-pdf', $correspondence) }}"
                                    class="inline-flex items-center px-4 py-2 bg-indigo-600 border border-transparent rounded-md font-semibold text-xs text-white uppercase tracking-widest hover:bg-indigo-700 transition ease-in-out duration-150">
                                    PDF herunterladen
                                </a>
                            @endif
                        </div>
                    </div>
                </div>
            </div>

            <!-- Content -->
            <div class="mt-6 bg-white dark:bg-gray-800 overflow-hidden shadow-sm sm:rounded-lg">
                <div class="p-6">
                    <h3 class="text-lg font-medium text-gray-900 dark:text-gray-100 mb-4">Inhalt (Vorlage mit Platzhaltern)</h3>
                    @if ($correspondence->subject)
                        <p class="text-sm font-medium text-gray-700 dark:text-gray-300 mb-2">Betreff: {{ $correspondence->subject }}</p>
                    @endif
                    <div class="border border-gray-200 dark:border-gray-700 rounded-md p-4 prose dark:prose-invert max-w-none bg-gray-50 dark:bg-gray-700 dark:text-gray-100">
                        {!! $correspondence->body_snapshot !!}
                    </div>
                </div>
            </div>

            <!-- Recipients -->
            <div class="mt-6 bg-white dark:bg-gray-800 overflow-hidden shadow-sm sm:rounded-lg">
                <div class="p-6">
                    <h3 class="text-lg font-medium text-gray-900 dark:text-gray-100 mb-4">Empfänger ({{ $correspondence->recipients->count() }})</h3>

                    <div class="overflow-x-auto">
                    <table class="min-w-full divide-y divide-gray-200 dark:divide-gray-700">
                        <thead class="bg-gray-50 dark:bg-gray-700">
                            <tr>
                                <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 dark:text-gray-400 uppercase tracking-wider">Name</th>
                                <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 dark:text-gray-400 uppercase tracking-wider">E-Mail</th>
                                <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 dark:text-gray-400 uppercase tracking-wider">Status</th>
                                <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 dark:text-gray-400 uppercase tracking-wider">Versendet</th>
                                <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 dark:text-gray-400 uppercase tracking-wider">Fehler</th>
                            </tr>
                        </thead>
                        <tbody class="bg-white dark:bg-gray-800 divide-y divide-gray-200 dark:divide-gray-700">
                            @foreach ($correspondence->recipients as $recipient)
                                <tr>
                                    <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-900 dark:text-gray-100">
                                        {{ $recipient->recipient_name }}
                                        @if ($recipient->member)
                                            <p class="text-xs text-gray-500 dark:text-gray-400">{{ $recipient->member->member_number }}</p>
                                        @endif
                                    </td>
                                    <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-500 dark:text-gray-400">
                                        {{ $recipient->recipient_email ?? '-' }}
                                    </td>
                                    <td class="px-6 py-4 whitespace-nowrap text-sm">
                                        @php
                                            $recipientColor = match($recipient->status) {
                                                'pending' => 'gray',
                                                'sent' => 'green',
                                                'failed' => 'red',
                                                'bounced' => 'orange',
                                                default => 'gray',
                                            };
                                        @endphp
                                        <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-medium bg-{{ $recipientColor }}-100 text-{{ $recipientColor }}-800">
                                            {{ $recipient->status_label }}
                                        </span>
                                    </td>
                                    <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-500 dark:text-gray-400">
                                        {{ $recipient->sent_at?->format('d.m.Y H:i') ?? '-' }}
                                    </td>
                                    <td class="px-6 py-4 text-sm text-red-600">
                                        {{ $recipient->error_message ?? '' }}
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                    </div>
                </div>
            </div>
        </div>
    </div>
</x-app-layout>
