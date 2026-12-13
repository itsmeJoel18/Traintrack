<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class StoreTrainingProgramRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->hasRole(['staff', 'admin']) ?? false;
    }

    public function rules(): array
    {
        $id = $this->route('program')?->id;

        return [
            'qualification_id' => ['required', 'exists:qualifications,id'],
            'code' => ['required', 'string', 'max:50', 'unique:training_programs,code'.($id ? ','.$id : '')],
            'title' => ['required', 'string', 'max:200'],
            'description' => ['nullable', 'string'],
            'duration_hours' => ['required', 'integer', 'min:8', 'max:2000'],
            'duration_days' => ['required', 'integer', 'min:1', 'max:365'],
            'delivery_streams' => ['required', 'array', 'min:1'],
            'delivery_streams.*' => ['in:Institution-Based,LBE,Community-Based'],
            'default_capacity' => ['required', 'integer', 'min:1', 'max:100'],
            'estimated_cost_per_batch' => ['nullable', 'numeric', 'min:0'],
            'estimated_cost_per_trainee' => ['nullable', 'numeric', 'min:0'],
            'document_type_ids' => ['nullable', 'array'],
            'document_type_ids.*' => ['exists:document_types,id'],
        ];
    }
}
