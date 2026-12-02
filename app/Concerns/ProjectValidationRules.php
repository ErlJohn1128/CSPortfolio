<?php

namespace App\Concerns;

use Illuminate\Contracts\Validation\ValidationRule;

trait ProjectValidationRules
{
    /**
     * Get the validation rules used to validate projects.
     *
     * @return array<string, array<int, ValidationRule|string>>
     */
    protected function projectRules(): array
    {
        return [
            'title' => $this->projectTitleRules(),
            'description' => $this->projectDescriptionFieldRules(),
            'repository_url' => $this->projectRepositoryUrlRules(),
            'preview_images' => $this->projectPreviewImagesRules(),
        ];
    }

    /**
     * Get the validation rules used to validate project title.
     *
     * @return array<int, ValidationRule|string>
     */
    protected function projectTitleRules(): array
    {
        return ['required', 'string', 'max:200'];
    }

    /**
     * Get the validation rules used to validate project description.
     *
     * @return array<int, ValidationRule|string>
     */
    protected function projectDescriptionFieldRules(): array
    {
        return ['required', 'string', 'max:2000'];
    }

    /**
     * Get the validation rules used to validate project repository URL.
     *
     * @return array<int, ValidationRule|string>
     */
    protected function projectRepositoryUrlRules(): array
    {
        return ['required', 'url', 'max:2048'];
    }

    /**
     * Get the validation rules used to validate project preview images.
     *
     * @return array<int, ValidationRule|string>
     */
    protected function projectPreviewImagesRules(): array
    {
        return ['required', 'array', 'min:3', 'max:6'];
    }
}
