<?php

namespace App\Console\Commands;

use App\Classes\GatewayFeeSettings;
use App\Console\Commands\Concerns\InteractsWithSettings;
use Illuminate\Console\Command;
use Illuminate\Support\Str;
use ReflectionClass;
use ReflectionNamedType;
use ReflectionProperty;
use ReflectionType;
use ReflectionUnionType;
use Spatie\LaravelSettings\Settings;

class ListSettingsCommand extends Command
{
    use InteractsWithSettings;

    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'settings:list {class? : Settings short name or fully qualified class name}';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'List available settings classes, or the settings of one class.';

    /**
     * Execute the console command.
     *
     * @return int
     */
    public function handle(): int
    {
        $class = $this->argument('class');

        if ($class === null || $class === '') {
            $this->listSettingsClasses();

            return Command::SUCCESS;
        }

        try {
            $settings = $this->makeSettings((string) $class);
            $rows = $this->settingsRows($settings);
        } catch (\Throwable $th) {
            $this->reportSettingsError($th);

            return Command::FAILURE;
        }

        $this->table(['Key', 'Type', 'Value'], $rows);

        return Command::SUCCESS;
    }

    private function listSettingsClasses(): void
    {
        $classes = $this->availableSettingsClasses();
        usort($classes, static fn (string $a, string $b): int => strnatcasecmp(class_basename($a), class_basename($b)));

        $this->table(
            ['Short name', 'Class'],
            array_map(
                static fn (string $class): array => [class_basename($class), $class],
                $classes
            )
        );
    }

    /**
     * @return array<int, array{string, string, string}>
     */
    private function settingsRows(Settings $settings): array
    {
        $encrypted = $settings::encrypted();
        $optionData = method_exists($settings, 'getOptionInputData') ? $settings::getOptionInputData() : [];

        $rows = [];
        $properties = [];

        foreach ((new ReflectionClass($settings))->getProperties(ReflectionProperty::IS_PUBLIC) as $property) {
            if ($property->isStatic() || $property->getDeclaringClass()->getName() === Settings::class) {
                continue;
            }

            $properties[$property->getName()] = $property;
            $rows[] = [
                $property->getName(),
                $this->formatSettingType($property->getType()),
                $this->formatListValue($settings, $property->getName(), $this->isSecretSetting($property->getName(), $encrypted, $optionData)),
            ];
        }

        if (GatewayFeeSettings::isGatewaySettings($settings::class)) {
            $feeTypes = [
                'fee_type' => 'string',
                'fee_percent' => 'float',
                'fee_fixed' => 'int',
                'fee_min' => 'int',
                'fee_max' => 'int',
            ];

            foreach (GatewayFeeSettings::KEYS as $key) {
                if (!isset($properties[$key])) {
                    $rows[] = [$key, $feeTypes[$key], $this->formatListValue($settings, $key, false)];
                }
            }
        }

        return $rows;
    }

    /**
     * @param  array<int, string>  $encrypted
     * @param  array<string, mixed>  $optionData
     */
    private function isSecretSetting(string $key, array $encrypted, array $optionData): bool
    {
        return in_array($key, $encrypted, true)
            || in_array($optionData[$key]['type'] ?? null, ['secret', 'password'], true);
    }

    private function formatListValue(Settings $settings, string $key, bool $secret): string
    {
        $value = $this->getSettingValue($settings, $key);

        if ($value === null) {
            return 'null';
        }

        $formatted = $this->formatSettingsValue($value);

        if ($secret && $formatted !== '') {
            return '********';
        }

        return Str::limit($formatted, 80);
    }

    private function formatSettingType(?ReflectionType $type): string
    {
        if ($type === null) {
            return 'mixed';
        }

        if ($type instanceof ReflectionNamedType) {
            $name = $type->getName();

            return ($type->allowsNull() && $name !== 'null' ? '?' : '') . $name;
        }

        $names = array_map(
            static fn (ReflectionNamedType $type): string => $type->getName(),
            array_filter($type->getTypes(), static fn (ReflectionType $type): bool => $type instanceof ReflectionNamedType)
        );

        return implode($type instanceof ReflectionUnionType ? '|' : '&', $names);
    }
}
