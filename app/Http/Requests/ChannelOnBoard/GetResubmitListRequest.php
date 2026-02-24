<?php

namespace App\Http\Requests\ChannelOnBoard;

use Illuminate\Foundation\Http\FormRequest;

class GetResubmitListRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'filter' => ['nullable', 'array'],
            'filter.ca_id' => ['nullable', 'integer'],
            'filter.brand_name' => ['nullable', 'string'],
            'filter.business_type' => ['nullable', 'string'],
            'filter.business_type_description' => ['nullable', 'string'],
            'filter.company' => ['nullable', 'string'],
            'filter.compRegNo' => ['nullable', 'string'],
            'filter.address' => ['nullable', 'string'],
            'filter.postcode' => ['nullable', 'string'],
            'filter.state' => ['nullable', 'string'],
            'filter.PIC' => ['nullable', 'string'],
            'filter.picMobile' => ['nullable', 'string'],
            'filter.picEmail' => ['nullable', 'string'],
            'filter.mdr_charges' => ['nullable', 'string'],
            'filter.mdr_changes' => ['nullable', 'string'],
            'filter.merchantID' => ['nullable', 'string'],
            'order' => ['nullable', 'array'],
            'order.by' => ['nullable', 'string', 'in:ca_id,brand_name,business_type,business_type_description,company,compRegNo,address,postcode,state,PIC,picMobile,picEmail,mdr_charges,mdr_changes,merchantID'],
            'order.in' => ['nullable', 'string', 'in:asc,desc'],
            'pagination' => ['nullable', 'array'],
            'pagination.page_no' => ['nullable', 'integer', 'min:1'],
            'pagination.total_per_page' => ['nullable', 'integer', 'min:1', 'max:100'],
        ];
    }
}
