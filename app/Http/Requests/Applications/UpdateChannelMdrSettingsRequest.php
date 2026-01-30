<?php

namespace App\Http\Requests\Applications;

use App\Services\LogService;
use Illuminate\Contracts\Validation\Validator;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Http\Exceptions\HttpResponseException;

/**
 * @SuppressWarnings(PHPMD.ExcessiveParameterList)
 * @SuppressWarnings(PHPMD.LongVariable)
 */
class UpdateChannelMdrSettingsRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /**
     * Handle failed validation
     */
    protected function failedValidation(Validator $validator)
    {
        LogService::warning('UpdateChannelMdrSettingsRequest validation error', ['request_class' => static::class, 'request' => $this->all(), 'errors' => $validator->errors()]);
        throw new HttpResponseException(
            response()->toAdmin(['errors' => $validator->errors()], 'Fail Validation.', 422)
        );
    }

    public function rules(): array
    {
        return [
            'plans' => 'required|array|min:1',
            'plans.*.plan_id' => 'required|integer',
            'plans.*.plan_infos_id' => 'required|integer',
            'plans.*.settlement_period' => 'required|string',
            'plans.*.channels' => 'required|array|min:1',
            'plans.*.channels.*.channel_offer_details_ino' => 'required|integer',
            'plans.*.channels.*.channel' => 'required|string',
            'plans.*.channels.*.rate' => 'required|numeric|min:0|max:100',
            'plans.*.channels.*.cost' => 'required|numeric|min:0',
            'plans.*.channels.*.onflexi' => 'required|string|in:D,Y,N,L',
            'plans.*.channels.*.fee_option' => 'required|string',
            'plans.*.channels.*.mdr_charge_type' => 'required|integer',
            'plans.*.channels.*.cap_limit' => 'required|string',
            'plans.*.channels.*.cap_amt' => 'required|numeric|min:0',
            'plans.*.channels.*.misc_fee' => 'required|array',
            'plans.*.channels.*.misc_fee.refund_fee' => 'required|numeric|min:0',
            'plans.*.channels.*.misc_fee.gateway_fee' => 'required|numeric|min:0',
            'plans.*.channels.*.misc_fee.chargeback_fee' => 'required|numeric|min:0',
        ];
    }

    public function messages(): array
    {
        return [
            'plans.required' => 'Plans data is required.',
            'plans.array' => 'Plans must be an array.',
            'plans.min' => 'At least one plan is required.',
            'plans.*.plan_id.required' => 'Plan ID is required.',
            'plans.*.plan_infos_id.required' => 'Plan infos ID is required.',
            'plans.*.settlement_period.required' => 'Settlement period is required.',
            'plans.*.channels.required' => 'Channels data is required.',
            'plans.*.channels.array' => 'Channels must be an array.',
            'plans.*.channels.min' => 'At least one channel is required.',
            'plans.*.channels.*.channel_offer_details_ino.required' => 'Channel offer details ID is required.',
            'plans.*.channels.*.channel.required' => 'Channel name is required.',
            'plans.*.channels.*.rate.required' => 'Rate is required.',
            'plans.*.channels.*.rate.numeric' => 'Rate must be a number.',
            'plans.*.channels.*.rate.min' => 'Rate must be at least 0.',
            'plans.*.channels.*.rate.max' => 'Rate cannot exceed 100.',
            'plans.*.channels.*.cost.required' => 'Cost is required.',
            'plans.*.channels.*.cost.numeric' => 'Cost must be a number.',
            'plans.*.channels.*.cost.min' => 'Cost must be at least 0.',
            'plans.*.channels.*.onflexi.required' => 'Onflexi is required.',
            'plans.*.channels.*.onflexi.in' => 'Onflexi must be D, Y, N, or L.',
            'plans.*.channels.*.fee_option.required' => 'Fee option is required.',
            'plans.*.channels.*.mdr_charge_type.required' => 'MDR charge type is required.',
            'plans.*.channels.*.cap_limit.required' => 'Cap limit is required.',
            'plans.*.channels.*.cap_amt.required' => 'Cap amount is required.',
            'plans.*.channels.*.cap_amt.numeric' => 'Cap amount must be a number.',
            'plans.*.channels.*.cap_amt.min' => 'Cap amount must be at least 0.',
            'plans.*.channels.*.misc_fee.required' => 'Misc fee is required.',
            'plans.*.channels.*.misc_fee.array' => 'Misc fee must be an array.',
            'plans.*.channels.*.misc_fee.refund_fee.required' => 'Refund fee is required.',
            'plans.*.channels.*.misc_fee.refund_fee.numeric' => 'Refund fee must be a number.',
            'plans.*.channels.*.misc_fee.refund_fee.min' => 'Refund fee must be at least 0.',
            'plans.*.channels.*.misc_fee.gateway_fee.required' => 'Gateway fee is required.',
            'plans.*.channels.*.misc_fee.gateway_fee.numeric' => 'Gateway fee must be a number.',
            'plans.*.channels.*.misc_fee.gateway_fee.min' => 'Gateway fee must be at least 0.',
            'plans.*.channels.*.misc_fee.chargeback_fee.required' => 'Chargeback fee is required.',
            'plans.*.channels.*.misc_fee.chargeback_fee.numeric' => 'Chargeback fee must be a number.',
            'plans.*.channels.*.misc_fee.chargeback_fee.min' => 'Chargeback fee must be at least 0.',
        ];
    }
}
