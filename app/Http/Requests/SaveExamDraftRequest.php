<?php

namespace App\Http\Requests;

use App\Modules\Exams\DraftPolicy;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Validator;

final class SaveExamDraftRequest extends FormRequest
{
    public function authorize(DraftPolicy $policy): bool
    {
        $context = $policy->forTeacher($this->user());
        $id = $this->route('draft');
        if ($id !== null) {
            $policy->owned($context)->findOrFail($id);
        }

        return true;
    }

    public function rules(): array
    {
        return [
            'course' => ['required', 'string', 'max:255'],
            'subject' => ['required', 'string', 'max:255'],
            'instructions' => ['nullable', 'string'],
            'date' => ['nullable', 'date_format:Y-m-d'],
            'duration' => ['nullable', 'numeric'],
            'items' => ['present', 'list'],
            'items.*' => ['array:id,prompt,type,difficulty,explanation,options,criteria,answer,suggestedPoints,points,settings'],
            'items.*.id' => ['sometimes', 'required', 'integer', 'min:1', 'distinct'],
            'items.*.prompt' => ['required', 'string'],
            'items.*.type' => ['required', 'string'],
            'items.*.difficulty' => ['nullable', 'string'],
            'items.*.explanation' => ['nullable', 'string'],
            'items.*.options' => ['nullable', 'list'],
            'items.*.options.*' => ['string'],
            'items.*.criteria' => ['nullable', 'list'],
            'items.*.criteria.*' => ['string'],
            'items.*.answer' => ['nullable', function ($attribute, $value, $fail) {
                if (! is_string($value) && ! (is_array($value) && array_is_list($value) && array_filter($value, 'is_string') === $value)) {
                    $fail('Indica un texto o una lista de respuestas.');
                }
            }],
            'items.*.suggestedPoints' => ['nullable', 'numeric'],
            'items.*.points' => ['nullable', 'numeric'],
            'items.*.settings' => ['nullable', 'array', function ($attribute, $value, $fail) {
                if ($value !== [] && is_array($value) && array_is_list($value)) {
                    $fail('La configuración debe ser un objeto.');
                }
            }],
        ];
    }

    public function after(): array
    {
        return [function (Validator $validator) {
            $allowed = ['course', 'subject', 'instructions', 'date', 'duration', 'items', '_token', '_method'];
            foreach (array_diff(array_keys($this->all()), $allowed) as $key) {
                $validator->errors()->add($key, 'Campo no permitido.');
            }
        }];
    }
}
