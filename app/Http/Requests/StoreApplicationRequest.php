<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class StoreApplicationRequest extends FormRequest
{
    public function authorize(): bool
    {
        return (bool) $this->user();
    }

    public function rules(): array
    {
        return [
            'training_program_id' => ['required', 'exists:training_programs,id'],
            'training_batch_id' => ['nullable', 'exists:training_batches,id'],
            'second_choice_program_id' => ['nullable', 'exists:training_programs,id', 'different:training_program_id'],
            'third_choice_program_id' => ['nullable', 'exists:training_programs,id', 'different:training_program_id'],
            'schedule_preference' => ['required', 'in:weekday,weekend,either'],
            'delivery_stream_preference' => ['nullable', 'in:Institution-Based,LBE,Community-Based'],
        ];
    }
}
