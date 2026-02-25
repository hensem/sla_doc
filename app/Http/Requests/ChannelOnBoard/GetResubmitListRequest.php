<?php

namespace App\Http\Requests\ChannelOnBoard;

class GetResubmitListRequest extends ChannelOnBoardFormRequest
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
            'filter.brand_name' => ['nullable', 'string', 'max:100'],
            'filter.business_type' => ['nullable', 'string', 'max:100'],
            'filter.business_type_description' => ['nullable', 'string', 'max:255'],
            'filter.company' => ['nullable', 'string', 'max:150'],
            'filter.compRegNo' => ['nullable', 'string', 'max:50'],     // Maps to applications.compRegNo
            'filter.address' => ['nullable', 'string', 'max:255'],
            'filter.postcode' => ['nullable', 'string', 'max:20'],
            'filter.state' => ['nullable', 'string', 'max:50'],
            'filter.PIC' => ['nullable', 'string', 'max:100'],           // Maps to applications.PIC
            'filter.picMobile' => ['nullable', 'string', 'max:20'],     // Maps to applications.picMobile
            'filter.picEmail' => ['nullable', 'string', 'max:100'],      // Maps to applications.picEmail
            'filter.mdr_charges' => ['nullable', 'string', 'max:50'],
            'filter.mdr_changes' => ['nullable', 'string', 'max:50'],
            'filter.merchantID' => ['nullable', 'string', 'max:50'],    // Maps to channel_application.merchantID
            'order' => ['nullable', 'array'],
            'order.by' => ['nullable', 'string', 'in:ca_id,brand_name,business_type,business_type_description,company,compRegNo,address,postcode,state,PIC,picMobile,picEmail,mdr_charges,mdr_changes,merchantID'],
            'order.in' => ['nullable', 'string', 'in:asc,desc'],
            'pagination' => ['nullable', 'array'],
            'pagination.page_no' => ['nullable', 'integer', 'min:1'],
            'pagination.total_per_page' => ['nullable', 'integer', 'min:1', 'max:100'],
        ];
    }
}
