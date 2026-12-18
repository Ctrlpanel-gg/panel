<?php

namespace App\Console\Commands;

use App\Console\Commands\Concerns\InteractsWithSettings;
use Illuminate\Console\Command;

class SetSettingCommand extends Command
{
    use InteractsWithSettings;

    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'settings:set {class : Settings short name (Example: GeneralSettings, StripeSettings) or fully qualified class name (Example: App\\Extensions\\PaymentGateways\\Stripe\\StripeSettings)} {key : Unique setting key} {value : Value to set (true/false for booleans, null for nullable settings)}';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Set value of a setting key.';

    /**
     * Execute the console command.
     *
     * @return int
     */
    public function handle(): int
    {
        $class = (string) $this->argument('class');
        $key = (string) $this->argument('key');
        $value = (string) $this->argument('value');

        try {
            $settings = $this->makeSettings($class);
            $this->setSettingValue($settings, $key, $value);

            $this->info("Successfully updated '$key'.");
        } catch (\Throwable $th) {
            $this->reportSettingsError($th);

            return Command::FAILURE;
        }

        return Command::SUCCESS;
    }
}
