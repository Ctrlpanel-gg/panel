<?php

namespace App\Helpers;

class EggVariableHelper
{
    public static function isUserSubmittable(array $variable): bool
    {
        return str_contains($variable['rules'] ?? '', 'required')
            && in_array($variable['default_value'] ?? null, [null, ''], true);
    }

    public static function hasDefaultValue(array $variable): bool
    {
        return !in_array($variable['default_value'] ?? null, [null, ''], true);
    }

    public static function userSubmittableKeys(array $environment): array
    {
        return collect($environment)
            ->filter(function (array $variable) {
                return self::isUserSubmittable($variable);
            })
            ->pluck('env_variable')
            ->all();
    }

    public static function defaultValues(array $environment): array
    {
        return collect($environment)
            ->filter(function (array $variable) {
                return self::hasDefaultValue($variable);
            })
            ->pluck('default_value', 'env_variable')
            ->all();
    }
}