<?php

namespace App\Services\Applications;

use App\Models\EForm\Applications;
use App\Models\EForm\EfMraSetting;
use App\Models\EForm\TaskRole;
use App\Models\Master\PortalSysUser;
use App\Models\Master\Profile;
use Carbon\Carbon;
use Exception;
use Illuminate\Http\Request;
use Illuminate\Pagination\LengthAwarePaginator;

/**
 * @SuppressWarnings(PHPMD.ExcessiveClassComplexity)
 * @SuppressWarnings(PHPMD.LongVariable)
 * @SuppressWarnings(PHPMD.NPathComplexity)
 * @SuppressWarnings(PHPMD.ExcessiveMethodLength)
 * @SuppressWarnings(PHPMD.ElseExpression)
 * @SuppressWarnings(PHPMD.CyclomaticComplexity)
 */
class ApplicationService
{
    public function getApplicationList(Request $request, $getUserRole)
    {
        try {
            $filters = $request->input('filter', []);
            $orderList = $request->input('order', []);
            $underwriterRole = TaskRole::where('task_role_name', 'Underwriter')->value('task_role_id');
            $filterRoleName = $filters['task_role_name'] ?? null;
            $filterRoleId = $filterRoleName ? TaskRole::where('task_role_name', $filterRoleName)->value('task_role_id') : null;
            $activeRoleId = $filterRoleId ?? $getUserRole;

            $applicationStatusFilter = $filters['application_status'] ?? null;
            $isCompleteFilter = (isset($applicationStatusFilter) && (is_array($applicationStatusFilter) ? array_intersect($applicationStatusFilter, ['Processing', 'Complete', 'Rejected']) : in_array($applicationStatusFilter, ['Processing', 'Complete', 'Rejected']))) || isset($filters['complete_date']);

            $appList = Applications::query()
                ->with([
                    'channelOfferMerchantDetails',
                    'applicationTask',
                    'applicationTasks.task.taskRole',
                    'task.taskRole',
                    'byUser',
                    'bankInfos',
                ])
                ->where('application_status', '!=', 'Draft');

            foreach ($filters as $column => $value) {
                if ($column == 'task_role_name') {
                    continue;
                }
                if ($column == 'application_status' && $value == 'Draft') {
                    continue;
                }
                if (in_array($column, ['agreement_status', 'application_sla'])) {
                    continue;
                }
                if (is_array($value) && isset($value['from']) && isset($value['to'])) {
                    switch ($column) {
                        case 'complete_date':
                            $appList->where('applications.application_status', 'Complete')
                                ->whereBetween('applications.modify_date', [$value['from'],  $value['to']]);
                            break;
                        default:
                            $appList->whereBetween($column, [$value['from'],  $value['to']]);
                            break;
                    }
                } elseif (is_array($value)) {
                    switch ($column) {
                        case 'application_status':
                            $appList->whereIn("applications.$column", $value);
                            break;
                        default:
                            // For other array filters, you might need specific handling
                            // For now, we'll skip them as they may not be supported
                            break;
                    }
                } elseif (! is_array($value)) {
                    switch ($column) {
                        case 'task_name':
                            $appList->whereHas('task', fn ($q) => $q->where('task_name', $value));
                            break;
                        case 'app_task_pic':
                            $appList->whereHas('applicationTask', fn ($q) => $q->where('app_task_pic', $value));
                            break;
                        case 'bank_status':
                            $appList->whereHas('bankInfos', fn ($q) => $q->where('bank_infos_status', $value));
                            break;
                        default:
                            $appList->where("applications.$column", $value);
                            break;
                    }
                }
            }

            if (! empty($orderList)) {

                foreach ($orderList as $order) {
                    if (! empty($order['by']) && ! empty($order['in'])) {
                        $column = $order['by'];
                        $direction = strtolower($order['in']) == 'desc' ? 'desc' : 'asc';

                        switch ($column) {
                            case 'applications_id':
                            case 'submit_date':
                            case 'approve_date':
                            case 'application_type':
                                $appList->orderBy("applications.$column", $direction);
                                break;
                            case 'application_status':
                            case 'incoming':
                            case 'econtract':
                            case 'region':
                                $appList->orderByRaw("LOWER(applications.application_status) $direction");
                                break;
                            case 'task_name':
                                $appList->leftJoin('application_task', 'application_task.applications_id', '=', 'applications.applications_id')
                                    ->leftJoin('task', 'task.task_id', '=', 'application_task.task_id')
                                    ->orderBy('task.task_name', $direction);
                                break;
                            case 'app_task_pic':
                            case 'app_task_assigned_at':
                                $appList->leftJoin('application_task', 'application_task.applications_id', '=', 'applications.applications_id')
                                    ->orderBy("application_task.$column", $direction);
                                break;
                            case 'agreement_status':
                            case 'application_sla':
                                $sortLater = ['column' => $column, 'direction' => $direction];
                                break;
                            default:
                                $appList->orderBy("applications.$column", $direction);
                                break;
                        }
                    }
                }
            } else {
                $appList->orderBy('applications.applications_id', 'asc');
            }

            if ($filterRoleName == 'Merchant') {
                $appList->whereHas('channelOfferMerchantDetails', function ($q) {
                    $q->where('acknowledge_type', '1')
                        ->whereNull('acknowledge_date');
                });
            } elseif (! isset($filters['agreement_status'])) {
                $appList->whereHas('channelOfferMerchantDetails', function ($q) {
                    $q->where('acknowledge_type', '0')
                        ->orWhere(function ($q2) {
                            $q2->where('acknowledge_type', '1')
                                ->whereNotNull('acknowledge_date');
                        });
                });
            }

            if (! $isCompleteFilter && $filterRoleName !== 'Merchant') {
                if ($activeRoleId == $underwriterRole) {
                    $appList->where(function ($q) use ($underwriterRole) {
                        $q->whereHas('task', function ($q2) use ($underwriterRole) {
                            $q2->where('task_role_id', $underwriterRole);
                        })
                            ->orDoesntHave('task');
                    });
                } else {
                    $appList->whereHas('task.taskRole', function ($q) use ($activeRoleId) {
                        $q->where('task_role_id', $activeRoleId);
                    })->whereHas('applicationTask', function ($q) {
                        $q->whereNotNull('task_id')
                            ->whereNull('app_task_completed_at');
                    });
                }
            }

            $collection = $appList->get();

            $transformed = $collection->map(function ($app) use ($filterRoleName) {
                $agreementStatus = null;
                if ($app->econtract == 'N') {
                    $agreementStatus = 'Physical';
                } elseif ($app->econtract == 'Y') {
                    $comd = $app->channelOfferMerchantDetails;
                    if ($comd && $comd->acknowledge_type == '1') {
                        $agreementStatus = $comd->acknowledge_date ? 'Clickwrap - Acknowledge' : 'Clickwrap - Pending';
                    }
                }

                $userId = null;
                if (in_array($app->incoming, ['BULK', 'API'])) {
                    $portalUser = PortalSysUser::where('uid', $app->uid)->first();
                    $userId = optional($portalUser)->usr_id;

                } else {
                    $userId = optional($app->byUser)->user_id;
                }

                return [
                    'applications_id' => $app->applications_id,
                    'application_sla' => $app->application_sla,
                    'application_status' => $app->application_status,
                    'submit_date' => $app->submit_date,
                    'incoming' => $app->incoming,
                    'application_type' => $app->application_type,
                    'merchantID' => $app->merchantID,
                    'company' => $app->company,
                    'sales_pic' => $app->sales_pic,
                    'user_id' => $userId,
                    'terminal_owner' => $app->terminal_owner,
                    'bank_status' => optional($app->bankInfos)->bank_infos_status,
                    'econtract' => $app->econtract,
                    'region' => $app->region,
                    'agreement_status' => $agreementStatus,
                    'acknowledge_date' => optional($comd ?? null)->acknowledge_date,

                    'task' => (function () use ($app, $filterRoleName) {
                        $appTask = $filterRoleName
                            ? $app->applicationTasks->first(function ($task) use ($filterRoleName) {
                                return optional(optional($task->task)->taskRole)->task_role_name === $filterRoleName;
                            })
                            : $app->applicationTasks->first();

                        if (! $appTask) {
                            return [
                                'task_name' => null,
                                'task_role_name' => null,
                                'app_task_pic' => null,
                                'app_task_assigned' => null,
                                'task_sla' => null,
                            ];
                        }

                        return [
                            'task_name' => optional($appTask->task)->task_name,
                            'task_role_name' => optional(optional($appTask->task)->taskRole)->task_role_name,
                            'app_task_pic' => $appTask->app_task_pic,
                            'app_task_assigned' => $appTask->app_task_assigned_at,
                            'task_sla' => optional($appTask->task)->def_sla_days,
                        ];
                    })(),
                ];
            });

            if (isset($sortLater)) {
                $transformed = $transformed->sortBy(function ($item) use ($sortLater) {
                    $value = $item[$sortLater['column']] ?? null;

                    if ($value instanceof Carbon) {
                        return $value->timestamp;
                    }

                    if (is_numeric($value)) {
                        return (float) $value;
                    }

                    return is_string($value) ? strtolower($value) : $value;
                }, SORT_REGULAR, $sortLater['direction'] == 'desc');

                $transformed = $transformed->values();
            }

            $page = request('page', 1);
            $perpage = request('perpage', 20);

            $pagedData = $transformed->slice(($page - 1) * $perpage, $perpage)->values();

            $applicationList = new LengthAwarePaginator(
                $pagedData,
                $transformed->count(),
                $perpage,
                $page,
                ['path' => request()->url(), 'query' => request()->query()]
            );

            return $applicationList;

        } catch (Exception $e) {

            throw new Exception('Failed to fetch list of applications from service.'.$e->getMessage(), 0, $e);
        }
    }

    public function getApplicationDetails(Request $request)
    {

        try {

            $appDetails = Applications::with(['channelOfferMerchantDetails', 'applicationTask', 'task', 'byUser'])
                ->where('applications_id', $request->input('applications_id'))
                ->first();

            if (! $appDetails) {

                return response()->json(['error' => 'Application not found'], 404);
            }

            $agreementStatus = null;
            $comd = null;
            if ($appDetails->econtract == 'N') {
                $agreementStatus = 'Physical';
            } elseif ($appDetails->econtract == 'Y') {
                $comd = $appDetails->channelOfferMerchantDetails;

                if ($comd && $comd->acknowledge_type == '1') {
                    $agreementStatus = $comd->acknowledge_date ? 'Clickwrap - Acknowledge' : 'Clickwrap - Pending';
                }
            }

            // Determine parent merchant ID with fallback logic (matching legacy code)
            $parentMerchantId = $appDetails->parent;
            if (empty($parentMerchantId) && $appDetails->sales_pic !== 'easystore') {
                // Check if sales_pic exists as a merchant in the profile table
                $profileRecord = Profile::where('merchantID', trim($appDetails->sales_pic))->first();
                if ($profileRecord) {
                    $parentMerchantId = trim($appDetails->sales_pic);
                }
            }
            $appDetails->parent = $parentMerchantId;

            $app = [
                'applications_id' => $appDetails->applications_id,
                'application_status' => $appDetails->application_status,
                'application_type' => $appDetails->application_type,
                'econtract' => $appDetails->econtract,
                'agreement_status' => $agreementStatus,
                'company' => $appDetails->company,
                'merchant_id' => $appDetails->merchantID,
                'terminal_vendor' => $appDetails->terminal_vendor,
                'by' => optional($appDetails->byUser)->user_id,
                'acknowledge_date' => optional($comd)->acknowledge_date,
                'terminal_owner' => $appDetails->terminal_owner,
                'parent_merchant_id' => $parentMerchantId,
                'incorporation_date' => $appDetails->incorporation_date,
                'creation_flow' => $appDetails->creation_flow,
                'preferred_merchant_id' => $this->generateMerchantId($appDetails),
                'sales_pic' => $appDetails->sales_pic,
                'region' => $appDetails->region,
                'sign_up_as' => $appDetails->sign_up_as,
                'task' => [
                    'task_id' => optional($appDetails->task)->task_id,
                    'app_task_pic' => optional($appDetails->applicationTask)->app_task_pic,
                    'app_task_status' => optional($appDetails->applicationTask)->app_task_status,
                    'app_task_assigned_at' => optional($appDetails->applicationTask)->app_task_assigned_at,
                    'task_sla' => optional($appDetails->task)->def_sla_days,
                ],

            ];

            return $app;

        } catch (Exception $e) {

            throw new Exception('Failed to fetch details of applications from service.');
        }
    }

    public function updateApplicationStatus($data)
    {
        // find
        $qAppStatus = Applications::where('applications_id', $data->applications_id)->first();

        // update if found data
        if ($qAppStatus) {
            $updatedArr = [
                'modify_date' => date('Y-m-d H:i:s'),
                'application_status' => $data->status,
            ];
            Applications::where('applications_id', $data->applications_id)->update($updatedArr);

            return $qAppStatus->applications_id;
        }

        return false;
    }

    public function getApplicationBusinessInfo(int $applicationsId): array
    {
        try {
            $application = Applications::with(['companyType', 'country', 'operatingCountry'])
                ->where('applications.applications_id', $applicationsId)
                ->first();

            if (! $application) {
                return [];
            }

            // Map the application data to the desired response format
            $businessInfo = [
                'applications_id' => $application->applications_id,
                'sign_up_as' => explode(',', $application->sign_up_as), // Assuming comma-separated enum values
                'entity_type' => $application->entity_type,
                'company' => $application->company,
                'compRegNo' => $application->compRegNo,
                'compRegNo_old' => $application->compRegNo_old,
                'company_types_title' => optional($application->companyType)->company_types_title,
                'transaction_type' => $application->transaction_type,
                'terminal_owner' => $application->terminal_owner,
                'terminal_vendor' => $application->terminal_vendor,
                'merchant_size_category' => $application->merchant_size_category,
                'brand_name' => $application->brand_name,
                'monthly_sales' => $application->monthly_sales,
                'average_billsize' => $application->average_billsize,
                'is_local_settlement' => $application->is_local_settlement,
                'domain' => $application->domain,
                'domain_organization' => $application->domain_organization,
                'address' => $application->address,
                'postcode' => $application->postcode,
                'country_id' => $application->country_id,
                'country_title' => optional($application->country)->country_title,
                'state' => $application->state,
                'city' => $application->city,
                'operating_address' => $application->operating_address,
                'operating_postcode' => $application->operating_postcode,
                'operating_country_id' => $application->operating_country_id,
                'operating_country_title' => optional($application->operatingCountry)->country_title,
                'operating_state' => $application->operating_state,
                'operating_city' => $application->operating_city,
                'phone' => $application->phone,
                'incorporation_date' => $application->incorporation_date,
                'business_types' => $application->business_type,
                'business_type_details' => $application->business_type_details,
                'business_type_description' => $application->business_type_description,
                'git_link' => $application->git_link,
                'parent' => $application->parent,
                'device_type_remark' => $application->device_type_remark,
                'application_type' => $application->application_type,
                'creation_flow' => $application->creation_flow,
                'incoming' => $application->incoming,
                'merchantID' => $application->merchantID,
                'create_date' => $application->create_date,
                'modify_date' => $application->modify_date,
                'application_status' => $application->application_status,
                'application_status_by' => $application->application_status_by,
                'sales_pic' => $application->sales_pic,
                'agreement_type' => $application->econtract == 'Y' ? 'Clickwrap' : 'Physical',
            ];

            return $businessInfo;

        } catch (Exception $e) {
            throw new Exception('Failed to fetch details of business info.');
        }
    }

    public function updateApplicationBusinessInfo($data)
    {
        // find
        $application = Applications::find($data->applications_id);

        // update if found data
        if ($application) {
            $updatedArr = [
                'modify_date' => date('Y-m-d H:i:s'),
            ];

            // Dynamically add fields from $data to $updatedArr
            foreach ($data->validated() as $key => $value) {
                if ($key !== 'applications_id') { // applications_id is used for finding, not updating directly
                    // Handle specific fields that might need transformation
                    if ($key === 'sign_up_as' && is_array($value)) {
                        $updatedArr[$key] = implode(',', $value);
                    } else {
                        $updatedArr[$key] = $value;
                    }
                }
            }

            Applications::where('applications_id', $data->applications_id)->update($updatedArr);

            return $application->applications_id;
        }

        return false;
    }

    public function getApplicationKeyContactPersonInfo(int $applicationsId): array
    {
        try {
            $application = Applications::find($applicationsId);

            if (! $application) {
                return [];
            }

            // Map the application data to the desired response format
            $keyContactPersonInfo = [
                'applications_id' => $application->applications_id,
                'PIC' => $application->PIC,
                'picEmail' => $application->picEmail,
                'picEmail2' => $application->picEmail2,
                'displayEmail' => $application->displayEmail,
                'displayPhone' => $application->displayPhone,
                'picMobile' => $application->picMobile,
                'picDesignation' => $application->picDesignation,
            ];

            return $keyContactPersonInfo;

        } catch (Exception $e) {
            throw new Exception('Failed to fetch key contact person information: '.$e->getMessage(), 0, $e);
        }
    }

    public function updateApplicationKeyContactPersonInfo($data)
    {
        // find
        $application = Applications::find($data->applications_id);

        // update if found data
        if ($application) {
            $updatedArr = [
                'modify_date' => date('Y-m-d H:i:s'),
            ];

            // Dynamically add fields from $data to $updatedArr
            foreach ($data->validated() as $key => $value) {
                if ($key !== 'applications_id') {
                    $updatedArr[$key] = $value;
                }
            }

            Applications::where('applications_id', $data->applications_id)->update($updatedArr);

            return $application->applications_id;
        }

        return false;
    }

    public function getRenewalFeesInfo(int $applicationsId): array
    {
        try {
            $application = Applications::find($applicationsId);

            if (! $application) {
                return [];
            }

            return [
                'applications_id' => $application->applications_id,
                'renewalFee_charge_period' => $application->renewalFee_charge_period,
                'renewalFee_currency' => $application->renewalFee_currency,
                'renewalFee' => $application->renewalFee,
            ];

        } catch (Exception $e) {
            throw new Exception('Failed to fetch renewal fees information: '.$e->getMessage(), 0, $e);
        }
    }

    public function updateRenewalFeesInfo($data)
    {
        // find
        $application = Applications::find($data->applications_id);

        // update if found data
        if ($application) {
            $updatedArr = [
                'modify_date' => date('Y-m-d H:i:s'),
            ];

            // Dynamically add fields from $data to $updatedArr
            foreach ($data->validated() as $key => $value) {
                if ($key !== 'applications_id') { // applications_id is used for finding, not updating directly
                    $updatedArr[$key] = $value;
                }
            }

            Applications::where('applications_id', $data->applications_id)->update($updatedArr);

            return $application->applications_id;
        }

        return false;
    }

    private function generateMerchantId(Applications $application): string
    {
        $company = $application->company ?? '';
        $domain = $application->domain ?? '';
        $salesPic = $application->sales_pic ?? '';
        $parent = $application->parent ?? '';

        $generatedMerchantId = '';

        // Logic based on legacy code
        if (! empty($application->merchantID)) { // preferred_merchant_id equivalent
            $generatedMerchantId = $application->merchantID;
        } elseif ($salesPic == 'MRAtabsquare' && ! empty($parent)) {
            $generatedMerchantId = substr($parent.preg_replace('/[\W]/', '', strtolower($company)), 0, 15);
        } elseif ($salesPic == 'BIGpharmacy' && ! empty($parent)) {
            $generatedMerchantId = substr($this->findFirstCapitalSubstring($parent).preg_replace('/[\W]/', '', strtolower($company)), 0, 15);
        } else {
            // Get merchant ID prefix MRA settings
            $merchantIdPrefix = '';
            $region = $application->region ?? 'MY';
            $mraSetting = EfMraSetting::with('templateSetting')
                ->whereHas('templateSetting', function ($query) {
                    $query->where('name', 'prefix');
                })
                ->where('merchantID', trim($salesPic))
                ->where('region', trim($region))
                ->first();

            if ($mraSetting && ! empty($mraSetting->selected_values)) {
                $valueTmp = json_decode($mraSetting->selected_values, true);
                $value = is_array($valueTmp) ? $valueTmp[0] : '';

                if (! empty($value)) {
                    $merchantIdPrefix = $value;
                }
            }

            if (stripos($application->sign_up_as ?? '', 'SME') !== false) {
                if (strripos(substr($domain, 0, stripos($domain, '.')), '/') !== false) {
                    $domain = substr($domain, strripos(substr($domain, 0, stripos($domain, '.')), '/') + 1);
                }
                $domain = str_replace('www.', '', $domain);
                $domainResult = substr($domain, 0, strripos($domain, '.'));
                $domainResult = explode('.', $domainResult)[0] ?? $domainResult;

                $generatedMerchantId = substr($merchantIdPrefix.preg_replace('/[\W]/', '', strtolower($domainResult)), 0, 15);
            } else {
                $generatedMerchantId = substr($merchantIdPrefix.preg_replace('/[\W]/', '', strtolower($company)), 0, 15);
            }
        }

        return $generatedMerchantId;
    }

    private function findFirstCapitalSubstring(string $input): string
    {
        // Find the first sequence of capital letters
        preg_match('/[A-Z]+/', $input, $matches);

        return $matches[0] ?? '';
    }
}
