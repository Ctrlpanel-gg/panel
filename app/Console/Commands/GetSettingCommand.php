<?php

namespace App\Console\Commands;

use App\Console\Commands\Concerns\InteractsWithSettings;
use Illuminate\Console\Command;

class GetSettingCommand extends Command
{
    use InteractsWithSettings;

    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'settings:get {class : Settings short name (Example: GeneralSettings, StripeSettings) or fully qualified class name (Example: App\\Extensions\\PaymentGateways\\Stripe\\StripeSettings)} {key : Unique setting key} {--sameline : Outputs the result without newline, useful for implementing in scripts.}';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Gets value of a setting key and decrypts it if needed.';

    /**
     * Execute the console command.
     *
     * @return int
     */
    public function handle(): int
    {
        $class = (string) $this->argument('class');
        $key = (string) $this->argument('key');
        $sameline = (bool) $this->option('sameline');

        try {
            $settings = $this->makeSettings($class);
            $value = $this->getSettingValue($settings, $key);

            $this->output->write($this->formatSettingsValue($value), !$sameline);

            return Command::SUCCESS;
        } catch (\Throwable $th) {
            $this->reportSettingsError($th);

            return Command::FAILURE;
        }
    }
}
