<?php

namespace App\Enums\Concerns;

/**
 * For string-backed enums with a `label()`: the options of a select field (value => label).
 */
trait HasOptions
{
    /**
     * @return array<string, string>
     */
    public static function options(): array
    {
        $options = [];

        foreach (self::cases() as $case) {
            $options[$case->value] = $case->label();
        }

        return $options;
    }
}
