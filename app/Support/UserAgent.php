<?php

namespace App\Support;

/**
 * Turns a raw User-Agent header into a short German description ("Chrome 120 auf Windows").
 * The raw string stays available for the detail view; this is only a reading aid.
 */
class UserAgent
{
    public static function describe(?string $userAgent): string
    {
        if ($userAgent === null || trim($userAgent) === '') {
            return 'Unbekannt';
        }

        $browser = self::browser($userAgent);
        $system = self::system($userAgent);

        return match (true) {
            $browser !== null && $system !== null => "{$browser} auf {$system}",
            $browser !== null => $browser,
            $system !== null => $system,
            default => 'Unbekannt',
        };
    }

    private static function browser(string $ua): ?string
    {
        // Order matters: Edge, Opera and Chrome all contain "Chrome", Chrome and Safari both contain "Safari"
        $browsers = [
            'Edge' => '/Edg(?:e|A|iOS)?\/(\d+)/',
            'Opera' => '/(?:OPR|Opera)\/(\d+)/',
            'Firefox' => '/(?:Firefox|FxiOS)\/(\d+)/',
            'Chrome' => '/(?:Chrome|CriOS)\/(\d+)/',
            'Safari' => '/Version\/(\d+)[^ ]* (?:Mobile\/\S+ )?Safari/',
            'curl' => '/^curl\/([\d.]+)/',
        ];

        foreach ($browsers as $name => $pattern) {
            if (preg_match($pattern, $ua, $match)) {
                return $name.' '.$match[1];
            }
        }

        return null;
    }

    private static function system(string $ua): ?string
    {
        $systems = [
            'Windows' => '/Windows NT/',
            'Android' => '/Android/',
            'iOS' => '/iPhone|iPad|iPod/',
            'macOS' => '/Mac OS X|Macintosh/',
            'Linux' => '/Linux|X11/',
        ];

        foreach ($systems as $name => $pattern) {
            if (preg_match($pattern, $ua)) {
                return $name;
            }
        }

        return null;
    }
}
