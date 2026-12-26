<?php

namespace App\Http\Requests\Admin;

use App\Support\Pkt;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Carbon;

class ReportRangeRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'from' => ['nullable', 'date_format:Y-m-d'],
            'to' => ['nullable', 'date_format:Y-m-d', 'after_or_equal:from'],
        ];
    }

    /** @return array{0:string,1:string} PKT dates; defaults to the last 30 days, capped at a 366-day span */
    public function range(): array
    {
        $to = $this->input('to') ?: Pkt::today();
        $from = $this->input('from') ?: Carbon::parse($to)->subDays(29)->toDateString();

        if (Carbon::parse($from)->diffInDays(Carbon::parse($to)) > 366) {
            $from = Carbon::parse($to)->subDays(366)->toDateString();
        }

        return [$from, $to];
    }
}
