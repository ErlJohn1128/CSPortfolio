<?php

namespace App\Concerns;

use App\Models\User;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Unique;

trait ProfileValidationRules
{
    /**
     * Get the validation rules used to validate user profiles.
     *
     * @return array<string, array<int, Unique|ValidationRule|array<mixed>|string>>
     */
    protected function profileRules(?int $userId = null): array
    {
        return [
            'name' => $this->nameRules(),
            'email' => $this->emailRules($userId),
            'bio' => $this->bioRules(),
            'program' => $this->programRules(),
            'project_description' => $this->projectDescriptionRules(),
        ];
    }

    /**
     * Get the validation rules used to validate user names.
     *
     * @return array<int, Unique|ValidationRule|array<mixed>|string>
     */
    protected function nameRules(): array
    {
        return ['required', 'string', 'max:255'];
    }

    /**
     * Get the validation rules used to validate user emails.
     *
     * @return array<int, Unique|ValidationRule|array<mixed>|string>
     */
    protected function emailRules(?int $userId = null): array
    {
        return [
            'required',
            'string',
            'email',
            'max:255',
            $userId === null
                ? Rule::unique(User::class)
                : Rule::unique(User::class)->ignore($userId),
        ];
    }

    /**
     * Get the validation rules used to validate user bio.
     *
     * @return array<int, ValidationRule|string>
     */
    protected function bioRules(): array
    {
        return ['nullable', 'string', 'max:500'];
    }

    /**
     * Get the validation rules used to validate user program.
     *
     * @return array<int, ValidationRule|string>
     */
    protected function programRules(): array
    {
        return ['nullable', 'string', 'max:100'];
    }

    /**
     * Get the validation rules used to validate user project description.
     *
     * @return array<int, ValidationRule|string>
     */
    protected function projectDescriptionRules(): array
    {
        return ['nullable', 'string', 'max:1000'];
    }
}
