<?php

namespace App\Rules;

use Closure;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Contracts\Validation\DataAwareRule;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Facades\DB;

class ValidateEggVariables implements DataAwareRule, ValidationRule
{
    public function __construct(
        private string $eggField = 'egg_id',
        private string $variablesField = 'egg_variables',
    ) {
    }

    /**
     * All of the data under validation.
     *
     * @var array<string, mixed>
     */
    protected $data = [];

    /**
     * Set the data under validation.
     *
     * @param  array<string, mixed>  $data
     */
    public function setData(array $data): void
    {
        $this->data = $data;
    }

    /**
     * Run the validation rule.
     *
     * @param  \Closure(string, ?string=): \Illuminate\Translation\PotentiallyTranslatedString  $fail
     */
    public function validate(string $attribute, mixed $value, Closure $fail): void
    {
        $egg = DB::table('eggs')->where('id', $this->data[$this->eggField] ?? null)->first();

        if (!$egg) {
            $fail("The selected egg is invalid.");

            return;
        }

        $environment = collect(json_decode($egg->environment, true))->keyBy('env_variable');
        $allowedVariables = $environment->filter(function ($variable) {
            return str_contains($variable['rules'] ?? '', 'required')
                && in_array($variable['default_value'] ?? null, [null, ''], true);
        });
        $eggVariables = $this->data[$this->variablesField] ?? null;

        if ($eggVariables === '' || $eggVariables === null) {
            $eggVariables = [];
        }

        if (is_string($eggVariables)) {
            $eggVariables = json_decode($eggVariables, true);
        }

        if (!is_array($eggVariables)) {
            $fail('The egg variables must be a valid object.');

            return;
        }

        foreach ($eggVariables as $envVariable => $submittedValue) {
            $definition = $environment->get($envVariable);

            if (!$allowedVariables->has($envVariable)) {
                $fail("The egg variable [{$envVariable}] cannot be submitted.");

                continue;
            }

            $this->validateVariableRules($definition, $submittedValue, $fail);
        }

        $requiredVariables = $allowedVariables;

        foreach ($requiredVariables as $envVariable) {
            if (!array_key_exists($envVariable['env_variable'], $eggVariables)) {
                $this->validateVariableRules($envVariable, null, $fail);
            }
        }
    }

    /**
     * Get the validation rules documentation.
     *
     * @return array<string, mixed>
     */
    public static function docs(): array
    {
        return [
            'description' => 'Each egg has its own variable rules.',
        ];
    }

    /**
     * Validate the rules for each environment variable.
     */
    private function validateVariableRules(array $envVar, $value, Closure $fail): void
    {
        $validator = Validator::make(
            [$envVar['env_variable'] => $value],
            [$envVar['env_variable'] => $envVar['rules']],
        );

        $validator->setAttributeNames([
            $envVar['env_variable'] => $envVar['env_variable'],
        ]);

        if ($validator->fails()) {
            foreach ($validator->errors()->get($envVar['env_variable']) as $error) {
                $fail($error);
            }
        }
    }
}
