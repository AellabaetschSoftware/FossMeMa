<!DOCTYPE html>
<html lang="de">
<head>
    <meta charset="UTF-8">
    <style>
        @page {
            margin: {{ $layout['margin_top'] ?? 25 }}mm {{ $layout['margin_right'] ?? 20 }}mm {{ $layout['margin_bottom'] ?? 20 }}mm {{ $layout['margin_left'] ?? 25 }}mm;
        }

        body {
            font-family: DejaVu Sans, sans-serif;
            font-size: {{ $layout['font_size'] ?? 11 }}pt;
            line-height: 1.5;
            color: #333;
        }

        .page-break {
            page-break-before: always;
        }

        .letter-header {
            margin-bottom: 1cm;
        }

        .sender-info {
            font-size: 8pt;
            color: #666;
            border-bottom: 1px solid #ccc;
            padding-bottom: 3px;
            margin-bottom: 0.5cm;
        }

        .recipient-address {
            margin-bottom: 1.5cm;
            line-height: 1.3;
        }

        .letter-date {
            text-align: right;
            margin-bottom: 1cm;
        }

        .letter-subject {
            font-weight: bold;
            font-size: 12pt;
            margin-bottom: 0.8cm;
        }

        .letter-body {
            margin-bottom: 1.5cm;
        }

        .letter-body p {
            margin-bottom: 0.4cm;
        }

        .letter-body ul, .letter-body ol {
            margin-left: 1cm;
            margin-bottom: 0.4cm;
        }

        .letter-footer {
            margin-top: 2cm;
            font-size: 9pt;
            color: #666;
            border-top: 1px solid #ccc;
            padding-top: 5px;
        }
    </style>
</head>
<body>
    @foreach ($pages as $index => $page)
        @if ($index > 0)
            <div class="page-break"></div>
        @endif

        <div class="letter-header">
            <!-- Sender short line -->
            <div class="sender-info">
                {{ $club->name }} &middot;
                {{ $club->street }} {{ $club->house_number }} &middot;
                {{ $club->zip_code }} {{ $club->city }}
            </div>

            <!-- Recipient address -->
            <div class="recipient-address">
                @if ($page['member']->salutation)
                    {{ $page['member']->salutation === 'herr' ? 'Herrn' : ($page['member']->salutation === 'frau' ? 'Frau' : '') }}<br>
                @endif
                @if ($page['member']->title)
                    {{ $page['member']->title }}
                @endif
                {{ $page['member']->first_name }} {{ $page['member']->last_name }}<br>
                {{ $page['member']->street }} {{ $page['member']->house_number }}<br>
                {{ $page['member']->zip_code }} {{ $page['member']->city }}
            </div>
        </div>

        <!-- Date -->
        <div class="letter-date">
            {{ $club->city }}, den {{ $date }}
        </div>

        <!-- Subject -->
        @if (!empty($page['subject']))
            <div class="letter-subject">
                {{ $page['subject'] }}
            </div>
        @endif

        <!-- Content -->
        <div class="letter-body">
            {!! $page['content'] !!}
        </div>

        <!-- Footer -->
        <div class="letter-footer">
            {{ $club->name }}
            @if ($club->registry_number)
                &middot; {{ $club->registry_number }}
            @endif
            @if ($club->email)
                &middot; {{ $club->email }}
            @endif
            @if ($club->phone)
                &middot; Tel: {{ $club->phone }}
            @endif
        </div>
    @endforeach
</body>
</html>
