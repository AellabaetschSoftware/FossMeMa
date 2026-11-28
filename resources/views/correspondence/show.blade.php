<x-app-layout>
    <x-slot name="header">
        <div class="flex flex-wrap items-center justify-between gap-3">
            <h1 class="text-2xl font-semibold tracking-tight text-gray-900 dark:text-gray-100">
                Korrespondenz: {{ $correspondence->subject ?? 'Ohne Betreff' }}
            </h1>
            <x-button variant="secondary" href="{{ route('correspondence.index') }}">
                Zurück
            </x-button>
        </div>
    </x-slot>

    <div class="py-6">
        <div class="px-4 sm:px-6 lg:px-8">
            @if (session('success'))
                <div class="mb-4 bg-green-100 dark:bg-green-900/50 border border-green-400 dark:border-green-600 text-green-700 dark:text-green-300 px-4 py-3 rounded-sm">
                    {{ session('success') }}
                </div>
            @endif

            @if (session('error'))
                <div class="mb-4 bg-red-100 dark:bg-red-900/50 border border-red-400 dark:border-red-600 text-red-700 dark:text-red-300 px-4 py-3 rounded-sm">
                    {{ session('error') }}
                </div>
            @endif

            @if (session('warning'))
                <div class="mb-4 bg-yellow-100 border border-yellow-400 text-yellow-700 px-4 py-3 rounded-sm">
                    {{ session('warning') }}
                </div>
            @endif

            <!-- Status and actions -->
            <div class="bg-white dark:bg-gray-800 overflow-hidden rounded-md border border-gray-200 dark:border-gray-700">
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
                                        <x-badge :color="$statusColor">
                                            {{ $correspondence->status_label }}
                                        </x-badge>
                                    </dd>
                                </div>
                                <div>
                                    <dt class="text-sm font-medium text-gray-500 dark:text-gray-400">Vorlage</dt>
                                    <dd class="mt-1 text-sm text-gray-900 dark:text-gray-100">
                                        @if ($correspondence->template)
                                            @can('templates.view')
                                                <a href="{{ route('templates.show', $correspondence->template) }}" class="text-brand-600 dark:text-brand-400 hover:text-brand-900 dark:hover:text-brand-300">
                                                    {{ $correspondence->template->name }}
                                                </a>
                                            @else
                                                {{ $correspondence->template->name }}
                                            @endcan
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
                                    <x-button variant="success" type="submit">
                                        {{ $correspondence->type === 'email' ? 'E-Mails versenden' : 'PDF erstellen' }}
                                    </x-button>
                                </form>
                                @endcan
                            @endif

                            @if ($correspondence->pdf_file_path)
                                <x-button variant="primary" href="{{ route('correspondence.download-pdf', $correspondence) }}">
                                    PDF herunterladen
                                </x-button>
                            @endif
                        </div>
                    </div>
                </div>
            </div>

            <!-- Content -->
            <div class="mt-6 bg-white dark:bg-gray-800 overflow-hidden rounded-md border border-gray-200 dark:border-gray-700">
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
            <div class="mt-6 bg-white dark:bg-gray-800 overflow-hidden rounded-md border border-gray-200 dark:border-gray-700">
                <div class="p-6">
                    <h3 class="text-lg font-medium text-gray-900 dark:text-gray-100 mb-4">Empfänger ({{ $correspondence->recipients->count() }})</h3>

                    <div class="overflow-x-auto">
                    <table class="table-stack min-w-full divide-y divide-gray-200 dark:divide-gray-700">
                        <thead class="bg-gray-50 dark:bg-gray-700">
                            <tr>
                                <th scope="col" class="px-6 py-3 text-left text-sm font-medium text-gray-600 dark:text-gray-300">Name</th>
                                <th scope="col" class="px-6 py-3 text-left text-sm font-medium text-gray-600 dark:text-gray-300">E-Mail</th>
                                <th scope="col" class="px-6 py-3 text-left text-sm font-medium text-gray-600 dark:text-gray-300">Status</th>
                                <th scope="col" class="px-6 py-3 text-left text-sm font-medium text-gray-600 dark:text-gray-300">Versendet</th>
                                <th scope="col" class="px-6 py-3 text-left text-sm font-medium text-gray-600 dark:text-gray-300">Fehler</th>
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
                                        <x-badge :color="$recipientColor">
                                            {{ $recipient->status_label }}
                                        </x-badge>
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
