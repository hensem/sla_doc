<?php

namespace App\Models\EForm;

use Carbon\Carbon;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;

/**
 * @SuppressWarnings(PHPMD.TooManyPublicMethods)
 */
class Applications extends Model
{
    // Application status constants
    public const STATUS_DRAFT = 'Draft';

    public const STATUS_SUBMITTED = 'Submitted';

    public const STATUS_PRE_CHECK = 'Pre-check';

    public const STATUS_REVIEWED = 'Reviewed';

    public const STATUS_APPROVED = 'Approved';

    public const STATUS_REJECTED = 'Rejected';

    public const STATUS_BLOCKED = 'Blocked';

    public const STATUS_PROCESSING = 'Processing';

    public const STATUS_COMPLETE = 'Complete';

    public const STATUS_REQUEST_REFILL = 'Request_Refill';

    public const STATUS_SCREENING = 'Screening';

    public const STATUS_PENDING_APPROVAL = 'Pending_Approval';

    public const STATUS_PENDING_VERIFICATION = 'Pending_Verification';

    // Application type constants
    public const TYPE_NEW_APPLICATION = 0;

    public const TYPE_CHANNEL_ADDON = 1;

    public const TYPE_STORE_ADDON = 2;

    protected $connection = 'rds_eform';

    protected $table = 'applications';

    protected $primaryKey = 'applications_id';

    public $timestamps = false;

    protected $appends = ['application_sla'];

    protected $fillable = [
        'bulk_import_master_batch_infos_id',
        'onboarding_config_id',
        'application_type',
        'econtract',
        'creditcard',
        'entity_type',
        'sign_up_as',
        'incoming',
        'region',
        'valid_count',
        'creation_flow',
        'dme_session_id',
        'nosimplified',
        'ssm_status',
        'submit_date',
        'reject_date',
        'approve_date',
        'signed_date',
        'incorporation_date',
        'live_date',
        'create_date',
        'modify_date',
        'uid',
        'sales_pic',
        'merchantID',
        'parent',
        'profile_created',
        'softspaceXDK',
        'transaction_type',
        'is_vending_machine',
        'terminal_type',
        'terminal_vendor',
        'merchant_size_category',
        'terminal_owner',
        'device_type_remark',
        'shopping_cart_type',
        'creditcard_documents',
        'creditcard_documents_by',
        'creditcard_documents_date',
        'creditcard_documents_note',
        'rate_approval_type',
        'rate_approval_by',
        'rate_approval_date',
        'rate_approval_note',
        'rate_approval_action',
        'static_qr',
        'domain',
        'domain_organization',
        'brand_name',
        'number_of_stores',
        'multiple_store_request',
        'average_billsize',
        'average_billsize_currency',
        'monthly_sales',
        'monthly_sales_currency',
        'yearly_sales',
        'min_amount_txn',
        'max_amount_txn',
        'monthly_refund_volume',
        'complain_ratio',
        'average_ticket_local_currrency',
        'annual_cash_local_currency',
        'annual_vmc_local_currency',
        'number_of_employees',
        'razerpay_vendor_name',
        'razerpay_vendor_code',
        'razerpay_entity_code',
        'razerpay_settlement_type',
        'razerpay_payment_term',
        'razerpay_customer_code',
        'company',
        'compRegNo',
        'compRegNo_old',
        'compDateReg',
        'DBA',
        'PIC',
        'picNRIC',
        'picMobile',
        'picEmail',
        'picEmail2',
        'displayEmail',
        'displayPhone',
        'picDesignation',
        'email1',
        'email2',
        'address',
        'postcode',
        'city',
        'state',
        'country_id',
        'operating_address',
        'operating_postcode',
        'operating_city',
        'operating_state',
        'operating_country_id',
        'latitude',
        'longitude',
        'phone',
        'fax',
        'business_type',
        'business_type_details',
        'settlement_currency',
        'gst_registered',
        'risk_profile_score',
        'settlement_fee',
        'is_refund_api_wo_bank',
        'is_local_settlement',
        'min_remit_amt',
        'min_settle_amt',
        'renewalFee_currency',
        'renewalFee',
        'renewalFee_charge_period',
        'reload_payment_type',
        'reload_payment_term',
        'company_types_id',
        'company_register_law_types_id',
        'number_of_directors',
        'application_status',
        'application_status_by',
        'jump_usr_id',
        'application_status_remark',
        'applications_history',
        'success_notification_sent',
        'payment_require',
        'paid_sign_up_fee',
        'payment_method',
        'paid_terminal_fee',
        'paid_tranID',
        'paid_date',
        'underwrite',
        'deleted',
        'exported',
        'exported_RSO',
        'exported_RSO_by',
        'exported_RSO_date',
        'experian',
        'mastercard_match',
        'visa_vmss',
        'pep',
        'rso',
        'business_type_others',
        'business_type_description',
        'agentID',
        'source',
        'git_link',
    ];

    public function channelOfferMerchantDetails()
    {
        return $this->hasOne(ChannelOfferMerchantDetails::class, 'applications_id', 'applications_id')
            ->whereNotIn('channel_enabled', ['Deleted', 'Error'])
            ->latestOfMany('channel_offer_details_ino');
    }

    public function applicationTasks()
    {
        return $this->hasMany(ApplicationTask::class, 'applications_id', 'applications_id')
            ->whereNull('app_task_completed_at');
    }

    public function applicationTask()
    {
        return $this->hasOne(ApplicationTask::class, 'applications_id', 'applications_id')
            ->whereNull('app_task_completed_at');
    }

    public function byUser()
    {
        return $this->belongsTo(SysUser::class, 'uid', 'uid');
    }

    public function task()
    {
        return $this->hasOneThrough(
            Task::class,
            ApplicationTask::class,
            'applications_id',
            'task_id',
            'applications_id',
            'task_id'
        )->whereNull('application_task.app_task_completed_at');
    }

    public function bankInfos()
    {
        return $this->hasOne(BankInfos::class, 'applications_id', 'applications_id')
            ->where('deleted', '0');
    }

    public function storeInfos()
    {
        return $this->hasMany(StoreInfo::class, 'applications_id', 'applications_id');
    }

    public function directorInfos()
    {
        return $this->hasMany(DirectorInfo::class, 'applications_id', 'applications_id');
    }

    protected static function booted()
    {
        static::addGlobalScope('active', function (Builder $builder) {
            $builder->where($builder->getModel()->getTable().'.deleted', '0');
        });
    }

    public function country()
    {
        return $this->belongsTo(SysCountry::class, 'country_id', 'country_id');
    }

    public function operatingCountry()
    {
        return $this->belongsTo(SysCountry::class, 'operating_country_id', 'country_id');
    }

    public function companyType()
    {
        return $this->belongsTo(SysCompanyTypes::class, 'company_types_id', 'company_types_id');
    }

    public function getApplicationSlaAttribute()
    {
        if ($this->modify_date && $this->submit_date) {
            return (int) Carbon::parse($this->submit_date)
                ->diffInDays(Carbon::parse($this->modify_date));
        }

        return null;
    }
}
