<?php

namespace App\Services\Applications;

use App\Models\EForm\Applications;
use App\Models\EForm\TaskRole;
use App\Models\Master\PortalSysUser;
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

            if ($filterRoleName) {
                $filterRoleId = TaskRole::where('task_role_name', $filterRoleName)->value('task_role_id');
            }

            $activeRoleId = $filterRoleId ?? $getUserRole;

            $isCompleteFilter = (isset($filters['application_status']) && $filters['application_status'] == 'Complete') || isset($filters['complete_date']);

            $appList = Applications::query()
                ->with([
                    'channelOfferMerchantDetails',
                    'applicationTask',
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
                    })->whereHas('application_task', function ($q) {
                        $q->whereNotNull('task_id')
                            ->whereNull('app_task_completed_at');
                    });
                }
            }

            $collection = $appList->get();

            $transformed = $collection->map(function ($app) {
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

                    'task' => [
                        'task_name' => optional($app->task)->task_name,
                        'app_task_pic' => optional($app->applicationTask)->app_task_pic,
                        'app_task_assigned' => optional($app->applicationTask)->app_task_assigned_at,
                        'task_sla' => optional($app->task)->app_task_sla,
                    ],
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
            if ($appDetails->econtract == 'N') {
                $agreementStatus = 'Physical';
            } elseif ($appDetails->econtract == 'Y') {
                $comd = $appDetails->channelofferMerchantDetails;

                if ($comd && $comd->acknowledge_type == '1') {
                    $agreementStatus = $comd->acknowledge_date ? 'Clickwrap - Acknowledge' : 'Clickwrap - Pending';
                }
            }

            $app = [
                'applications_id' => $appDetails->applications_id,
                'application_status' => $appDetails->application_status,
                'application_type' => $appDetails->application_type,
                'econtract' => $appDetails->econtract,
                'agreement_status' => $agreementStatus,
                'company' => $appDetails->company,
                'by' => $appDetails->byUser->user_id,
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
}
