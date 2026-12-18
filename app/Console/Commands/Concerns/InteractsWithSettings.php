<?php

namespace App\Console\Commands\Concerns;

use App\Classes\GatewayFeeSettings;
use App\Helpers\ExtensionHelper;
use BackedEnum;
use DateTime;
use DateTimeImmutable;
use DateTimeInterface;
use InvalidArgumentException;
use ReflectionClass;
use ReflectionNamedType;
use ReflectionProperty;
use ReflectionUnionType;
use Spatie\LaravelSettings\Settings;
use Spatie\LaravelSettings\Support\DiscoverSettings;
use Throwable;
use UnitEnum;

trait InteractsWithSettings
{
    /**
     * Settings classes resolved during this command run.
     *
     * @var array<int, string>|null
     */
    private ?array $resolvedSettingsClasses = null;

    /**
     * Resolve a settings class by short name or FQCN.
     *
     * @param  string  $class
     * @return string
     * @throws InvalidArgumentException
     */
    protected function resolveSettingsClass(string $class): string
    {
        $class = ltrim(trim($class), '\\');

        if ($class === '') {
            throw new InvalidArgumentException('Settings class is required.');
        }

        if (str_contains($class, '\\')) {
            if (!$this->isValidClassName($class) || !$this->isUsableSettingsClass($class)) {
                throw new InvalidArgumentException("Settings class [$class] was not found or is not a settings class. Run php artisan settings:list to see available classes.");
            }

            return $class;
        }

        if (!preg_match('/^[A-Za-z_][A-Za-z0-9_]*$/', $class)) {
            throw new InvalidArgumentException("Invalid settings class [$class].");
        }

        $matches = $this->matchingSettingsClasses($class);

        if (count($matches) === 1) {
            return $matches[0];
        }

        if (count($matches) > 1) {
            throw new InvalidArgumentException("Settings class [$class] is ambiguous. Pass a fully qualified class name. Run php artisan settings:list to see available classes.");
        }

        throw new InvalidArgumentException("Settings class [$class] was not found. Run php artisan settings:list to see available classes.");
    }

    /**
     * Settings classes matching a short name, exact match first.
     *
     * @param  string  $class
     * @return array<int, string>
     */
    private function matchingSettingsClasses(string $class): array
    {
        $available = $this->availableSettingsClasses();
        $matches = array_values(array_filter(
            $available,
            static fn (string $candidate): bool => class_basename($candidate) === $class
        ));

        if ($matches === []) {
            $matches = array_values(array_filter(
                $available,
                static fn (string $candidate): bool => strtolower(class_basename($candidate)) === strtolower($class)
            ));
        }

        return $matches;
    }

    /**
     * Instantiate a settings class resolved from user input.
     *
     * @param  string  $class
     * @return Settings
     * @throws InvalidArgumentException
     */
    protected function makeSettings(string $class): Settings
    {
        $settingsClass = $this->resolveSettingsClass($class);

        return new $settingsClass();
    }

    /**
     * Report an error in Artisan component style.
     *
     * @param  Throwable  $exception
     */
    protected function reportSettingsError(Throwable $exception): void
    {
        $message = trim($exception->getMessage());

        if ($message === '') {
            $this->components->error('Something went wrong.');
            return;
        }

        $sentences = preg_split('/(?<=[.!?])\s+/', $message) ?: [$message];
        $headline = array_shift($sentences);
        $this->components->error($headline);

        $detail = trim(implode(' ', $sentences));
        if ($detail !== '') {
            $this->writeSettingsErrorDetail($detail);
        }
    }

    private function writeSettingsErrorDetail(string $detail): void
    {
        foreach (explode("\n", wordwrap($detail, 90)) as $line) {
            $this->line('          <fg=gray>' . $line . '</>');
        }
    }


    /**
     * All built-in and extension settings classes known to the application.
     *
     * @return array<int, string>
     */
    protected function availableSettingsClasses(): array
    {
        if ($this->resolvedSettingsClasses !== null) {
            return $this->resolvedSettingsClasses;
        }

        $classes = array_values(array_filter(
            array_merge(
                (array) config('settings.settings', []),
                ExtensionHelper::getAllExtensionSettingsClasses(),
                $this->discoverSettingsClasses()
            ),
            fn (mixed $class): bool => is_string($class) && $this->isUsableSettingsClass($class)
        ));

        $this->resolvedSettingsClasses = array_values(array_unique($classes));

        return $this->resolvedSettingsClasses;
    }

    /**
     * Discover settings classes in the configured paths.
     * Extension paths are excluded: migration files are not PSR-4.
     *
     * @return array<int, string>
     */
    private function discoverSettingsClasses(): array
    {
        $extensionsPath = realpath(app_path('Extensions')) ?: app_path('Extensions');
        $candidates = array_unique(array_merge(
            (array) config('settings.auto_discover_settings', []),
            [app_path('Settings')]
        ));

        $paths = [];
        foreach ($candidates as $path) {
            if (!is_string($path) || !is_dir($path)) {
                continue;
            }

            $resolvedPath = realpath($path) ?: $path;
            if ($resolvedPath === $extensionsPath || str_starts_with($resolvedPath . DIRECTORY_SEPARATOR, rtrim($extensionsPath, DIRECTORY_SEPARATOR) . DIRECTORY_SEPARATOR)) {
                continue;
            }

            $paths[] = $path;
        }

        if ($paths === []) {
            return [];
        }

        return (new DiscoverSettings())
            ->within(array_values($paths))
            ->useBasePath(base_path())
            ->discover();
    }

    private function isValidClassName(string $class): bool
    {
        foreach (explode('\\', $class) as $segment) {
            if (!preg_match('/^[A-Za-z_][A-Za-z0-9_]*$/', $segment)) {
                return false;
            }
        }

        return true;
    }

    private function isUsableSettingsClass(string $class): bool
    {
        try {
            return class_exists($class)
                && is_subclass_of($class, Settings::class)
                && !(new ReflectionClass($class))->isAbstract();
        } catch (Throwable) {
            return false;
        }
    }

    /**
     * Read a setting value, including core-managed gateway fee keys.
     *
     * @param  Settings  $settings
     * @param  string  $key
     * @return mixed
     * @throws InvalidArgumentException
     */
    protected function getSettingValue(Settings $settings, string $key): mixed
    {
        if ($this->isGatewayFeeSetting($settings, $key)) {
            return GatewayFeeSettings::values($settings)[$key] ?? null;
        }

        $this->settingsProperty($settings, $key);

        return $settings->{$key};
    }

    /**
     * Cast and save a setting value given as a CLI string.
     *
     * @param  Settings  $settings
     * @param  string  $key
     * @param  string  $value
     * @throws InvalidArgumentException
     */
    protected function setSettingValue(Settings $settings, string $key, string $value): void
    {
        if ($this->isGatewayFeeSetting($settings, $key)) {
            $this->setGatewayFeeValue($settings, $key, $value);
            return;
        }

        $property = $this->settingsProperty($settings, $key);
        $settings->{$key} = $this->castSettingsValue($value, $property, $key);
        $settings->save();
    }

    /**
     * Persist one gateway fee key without touching the other fee keys.
     *
     * @param  Settings  $settings
     * @param  string  $key
     * @param  string  $value
     * @throws InvalidArgumentException
     */
    private function setGatewayFeeValue(Settings $settings, string $key, string $value): void
    {
        $cast = match ($key) {
            'fee_type' => in_array($value, ['none', 'percent', 'fixed'], true)
                ? $value
                : throw new InvalidArgumentException("Setting [$key] must be one of: none, percent, fixed. Got [$value]."),
            'fee_percent' => $this->castFloat($value, $key),
            default => $this->castInt($value, $key),
        };

        $config = $settings->settingsConfig();
        $config->getRepository()->updatePropertiesPayload($config->getGroup(), [$key => $cast]);
    }

    private function isGatewayFeeSetting(Settings $settings, string $key): bool
    {
        return !$this->hasPublicSettingsProperty($settings, $key)
            && in_array($key, GatewayFeeSettings::KEYS, true)
            && GatewayFeeSettings::isGatewaySettings($settings::class);
    }

    private function hasPublicSettingsProperty(Settings $settings, string $key): bool
    {
        $reflection = new ReflectionClass($settings);

        return $reflection->hasProperty($key) && $reflection->getProperty($key)->isPublic();
    }

    private function settingsProperty(Settings $settings, string $key): ReflectionProperty
    {
        if (!$this->hasPublicSettingsProperty($settings, $key)) {
            $settingsClass = $settings::class;
            throw new InvalidArgumentException("Setting key [$key] does not exist on [$settingsClass].");
        }

        return (new ReflectionClass($settings))->getProperty($key);
    }

    /**
     * Cast a CLI string to the declared property type.
     *
     * @param  string  $value
     * @param  ReflectionProperty  $property
     * @param  string  $key
     * @return mixed
     * @throws InvalidArgumentException
     */
    private function castSettingsValue(string $value, ReflectionProperty $property, string $key): mixed
    {
        $type = $property->getType();

        if ($type === null) {
            return $value;
        }

        if ($type->allowsNull() && strtolower(trim($value)) === 'null') {
            return null;
        }

        if ($type instanceof ReflectionNamedType) {
            return $this->castNamedTypeValue($value, $type, $key);
        }

        if ($type instanceof ReflectionUnionType) {
            $lastException = null;

            foreach ($type->getTypes() as $namedType) {
                if (!$namedType instanceof ReflectionNamedType || $namedType->getName() === 'null') {
                    continue;
                }

                try {
                    return $this->castNamedTypeValue($value, $namedType, $key);
                } catch (InvalidArgumentException $exception) {
                    $lastException = $exception;
                }
            }

            throw $lastException ?? new InvalidArgumentException("Setting [$key] has an unsupported type.");
        }

        return $value;
    }

    private function castNamedTypeValue(string $value, ReflectionNamedType $type, string $key): mixed
    {
        return match (strtolower($type->getName())) {
            'bool' => $this->castBool($value, $key),
            'int' => $this->castInt($value, $key),
            'float', 'double' => $this->castFloat($value, $key),
            'array' => $this->castArray($value, $key),
            'string', 'mixed' => $value,
            default => $this->castObjectTypeValue($value, $type->getName(), $key),
        };
    }

    private function castObjectTypeValue(string $value, string $typeName, string $key): mixed
    {
        if (enum_exists($typeName)) {
            if (is_subclass_of($typeName, BackedEnum::class)) {
                $enum = $typeName::tryFrom($value);
                if ($enum !== null) {
                    return $enum;
                }
            }

            foreach ($typeName::cases() as $case) {
                if ($case->name === $value || strcasecmp($case->name, $value) === 0) {
                    return $case;
                }
            }

            throw new InvalidArgumentException("Setting [$key] must be a valid [$typeName] case. Got [$value].");
        }

        if ($typeName === DateTime::class || $typeName === DateTimeImmutable::class) {
            try {
                return new $typeName($value);
            } catch (Throwable $exception) {
                throw new InvalidArgumentException("Setting [$key] must be a valid date. Got [$value].", previous: $exception);
            }
        }

        if (is_a($typeName, DateTimeInterface::class, true)) {
            throw new InvalidArgumentException("Setting [$key] of type [$typeName] cannot be set from a string.");
        }

        return $value;
    }

    private function castBool(string $value, string $key): bool
    {
        return match (strtolower(trim($value))) {
            'true', '1', 'yes', 'on' => true,
            'false', '0', 'no', 'off' => false,
            default => throw new InvalidArgumentException("Setting [$key] must be a boolean (true/false). Got [$value]."),
        };
    }

    private function castInt(string $value, string $key): int
    {
        $cast = filter_var(trim($value), FILTER_VALIDATE_INT);

        if ($cast === false) {
            throw new InvalidArgumentException("Setting [$key] must be an integer. Got [$value].");
        }

        return $cast;
    }

    private function castFloat(string $value, string $key): float
    {
        $cast = filter_var(trim($value), FILTER_VALIDATE_FLOAT);

        if ($cast === false) {
            throw new InvalidArgumentException("Setting [$key] must be a number. Got [$value].");
        }

        return $cast;
    }

    private function castArray(string $value, string $key): array
    {
        $decoded = json_decode($value, true);

        if (json_last_error() !== JSON_ERROR_NONE || !is_array($decoded)) {
            throw new InvalidArgumentException("Setting [$key] must be a JSON array. Got [$value].");
        }

        return $decoded;
    }

    /**
     * Format a setting value for terminal output.
     *
     * @param  mixed  $value
     * @return string
     */
    protected function formatSettingsValue(mixed $value): string
    {
        if ($value === null) {
            return '';
        }

        if (is_bool($value)) {
            return $value ? 'true' : 'false';
        }

        if ($value instanceof BackedEnum) {
            return (string) $value->value;
        }

        if ($value instanceof UnitEnum) {
            return $value->name;
        }

        if ($value instanceof DateTimeInterface) {
            return $value->format(DATE_ATOM);
        }

        if (is_array($value) || is_object($value)) {
            $encoded = json_encode($value);

            return $encoded === false ? '' : $encoded;
        }

        return (string) $value;
    }
}
