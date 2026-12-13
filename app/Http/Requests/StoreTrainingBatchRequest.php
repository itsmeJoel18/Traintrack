<?php

namespace App\Http\Requests;

use App\Models\SystemSetting;
use Illuminate\Foundation\Http\FormRequest;

class StoreTrainingBatchRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->hasRole(['staff', 'admin']) ?? false;
    }

    public function rules(): array
    {
        $id = $this->route('batch')?->id;
        $maxCap = (int) SystemSetting::getVal('max_batch_capacity_limit', 50);

        return [
            'batch_code' => ['required', 'string', 'max:50', 'unique:training_batches,batch_code'.($id ? ','.$id : '')],
            'training_program_id' => ['required', 'exists:training_programs,id'],
            'trainer_id' => ['nullable', 'exists:trainers,id'],
            'delivery_stream' => ['required', 'in:Institution-Based,LBE,Community-Based'],
            'schedule_type' => ['required', 'in:weekday,weekend,custom'],
            'session_days' => ['nullable', 'array'],
            'daily_start_time' => ['required', 'date_format:H:i'],
            'daily_end_time' => ['required', 'date_format:H:i', 'after:daily_start_time'],
            'start_date' => ['required', 'date'],
            'end_date' => ['required', 'date', 'after_or_equal:start_date'],
            'room_name' => ['nullable', 'string', 'max:100'],
            'max_capacity' => ['required', 'integer', 'min:1', 'max:'.$maxCap],
        ];
    }
}
