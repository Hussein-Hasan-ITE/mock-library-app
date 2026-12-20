<?php

namespace App\Http\Requests;

use Carbon\Carbon;
use Carbon\CarbonImmutable;
use Illuminate\Foundation\Http\FormRequest;

/**
 * US-19 / US-20: the report period.
 *
 * Either send from + to (YYYY-MM-DD, both inclusive), or a quick option
 * period=this_week|this_month. With nothing, the period is "this month".
 */
class ReportRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'period' => ['nullable', 'in:this_week,this_month'],
            'from' => ['nullable', 'required_with:to', 'date_format:Y-m-d'],
            'to' => ['nullable', 'required_with:from', 'date_format:Y-m-d', 'after_or_equal:from'],
            'top' => ['nullable', 'integer', 'min:1', 'max:50'],
        ];
    }

    public function messages(): array
    {
        return [
            'to.after_or_equal' => __('messages.start_after_end'),
        ];
    }

    /**
     * The period as two Carbon dates: [start of first day, end of last day].
     *
     * @return array{0: CarbonImmutable, 1: CarbonImmutable}
     */
    public function period(): array
    {
        if ($this->filled('from')) {
            return [
                CarbonImmutable::parse($this->input('from'))->startOfDay(),
                CarbonImmutable::parse($this->input('to'))->endOfDay(),
            ];
        }

        $now = CarbonImmutable::now();

        if ($this->input('period') === 'this_week') {
            // In Syria the week starts on Saturday.
            return [$now->startOfWeek(Carbon::SATURDAY), $now->endOfWeek(Carbon::FRIDAY)];
        }

        return [$now->startOfMonth(), $now->endOfMonth()];
    }
}
