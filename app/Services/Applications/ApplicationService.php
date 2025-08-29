<?php

namespace App\Services\Applications;

use App\Models\EForm\Applications;
use App\Models\EForm\SysUser;
use App\Models\EForm\TaskRole;
use App\Models\Master\PortalSysUser;
use Exception;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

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

            $order = $request->input('order', []);

            $underwriterRole = TaskRole::where('task_role_name', 'Underwriter')->value('task_role_id');

            $filterRoleName = $filters['task_role_name'] ?? null;

            if ($filterRoleName) {
                $filterRoleId = TaskRole::where('task_role_name', $filterRoleName)->value('task_role_id');
            }

            $activeRoleId = $filterRoleId ?? $getUserRole;

            $isCompleteFilter = (isset($filters['application_status']) && $filters['application_status'] == 'Complete') || isset($filters['complete_date']);

            $select = [
                'applications.applications_id',
                'applications.application_status',
                'applications.submit_date',
                'applications.approve_date',
                'applications.modify_date',
                'applications.incoming',
                'applications.application_type',
                'applications.merchantID',
                'applications.company',
                'applications.sales_pic',
                'applications.uid',
                'applications.terminal_owner',
                'bank_infos.bank_infos_status as bank_status',
                'applications.econtract',
                'applications.region',
                DB::raw("
                        CASE
                            WHEN applications.econtract = 'N' THEN 'Physical'
                            WHEN applications.econtract = 'Y' AND comd.acknowledge_type = '1' AND comd.acknowledge_date IS NOT NULL THEN 'Clickwrap - Acknowledge'
                            WHEN applications.econtract = 'Y' AND comd.acknowledge_type = '1' AND comd.acknowledge_date IS NULL THEN 'Clickwrap - Pending'
                            ELSE NULL
                        END as agreement_status
                    "),
                'comd.acknowledge_date',
                DB::raw('DATEDIFF(applications.modify_date, applications.submit_date) as application_sla'),
            ];

            if (! $isCompleteFilter && $filterRoleName !== 'Merchant') {
                $select = array_merge($select, [
                    'task.task_name',
                    'task_role.task_role_name',
                    'application_task.app_task_assigned_at',
                    'application_task.app_task_pic',
                    'task.def_sla_days',
                ]);
            }

            $appList = Applications::query()

                ->select($select)

                ->leftJoin('bank_infos', function ($join) {
                    $join->on('applications.applications_id', '=', 'bank_infos.applications_id')
                        ->where('bank_infos.deleted', '=', '0');
                })
                ->join('channel_offer_merchant_details as comd', function ($join) {
                    $join->on('applications.applications_id', '=', 'comd.applications_id')
                        ->whereNotIn('comd.channel_enabled', ['Deleted', 'Error']);
                })

                ->where('applications.application_status', '!=', 'Draft');

            if ($filterRoleName == 'Merchant') {
                $appList->where('comd.acknowledge_type', '=', '1')
                    ->whereNull('comd.acknowledge_date');

            } elseif (! (isset($filters['agreement_status']))) {
                $appList->where(function ($q) {

                    $q->where('comd.acknowledge_type', '0')
                        ->orWhere(function ($q2) {
                            $q2->where('comd.acknowledge_type', '1')
                                ->whereNotNull('comd.acknowledge_date');
                        });
                });
            }

            if (! $isCompleteFilter && $filterRoleName !== 'Merchant') {
                $select = array_merge($select, [
                    'task.task_name',
                    'task_role.task_role_name',
                    'application_task.app_task_assigned_at',
                    'application_task.app_task_pic',
                    'task.def_sla_days',
                ]);
                $appList->leftJoin('application_task', 'applications.applications_id', '=', 'application_task.applications_id')
                    ->leftJoin('task', 'application_task.task_id', '=', 'task.task_id')
                    ->leftJoin('task_role', 'task.task_role_id', '=', 'task_role.task_role_id')
                    ->when($activeRoleId == $underwriterRole, function ($q) use ($underwriterRole) {
                        $q->where(function ($q2) use ($underwriterRole) {
                            $q2->where('task.task_role_id', $underwriterRole)
                                ->orWhereNull('application_task.task_id');
                        });
                    }, function ($q) use ($activeRoleId) {

                        $q->where('task.task_role_id', $activeRoleId)
                            ->whereNotNull('application_task.task_id');
                    })
                    ->whereNull('application_task.app_task_completed_at');
            }

            $appList->distinct('applications.applications_id');

            foreach ($filters as $column => $value) {
                if ($column == 'task_role_name') {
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
                            $appList->where('task.task_name', $value);
                            break;
                        case 'app_task_pic':
                            $appList->where('application_task.app_task_pic', $value);
                            break;
                        case 'bank_status':
                            $appList->where('bank_infos.bank_infos_status', $value);
                            break;
                        case 'agreement_status':
                            $appList->having('agreement_status', '=', $value);
                            break;
                        case 'application_sla':
                            $appList->having('application_sla', '=', $value);
                            break;
                        default:
                            if ($column == 'application_status' && $value == 'Draft') {
                                continue;
                            }

                            $appList->where("applications.$column", $value);
                            break;
                    }
                }
            }

            if (! empty($order['by']) && ! empty($order['in'])) {
                $column = $order['by'];
                $direction = strtolower($order['in']) == 'desc' ? 'desc' : 'asc';

                switch ($column) {
                    case 'status':
                        $appList->orderBy('applications.application_status', $direction);
                        break;
                    case 'agreement_status':
                        $appList->orderBy('agreement_status', $direction);
                        break;
                    case 'task_name':
                        $appList->orderBy('task.task_name', $direction);
                        break;
                    default:
                        $appList->orderBy("applications.$column", $direction);
                        break;
                }
            } else {
                $appList->orderBy('applications.applications_id', 'asc');
            }

            $applicationList = $appList->paginate(20);

            $applicationList->getCollection()->transform(function ($app) {
                if (in_array($app->incoming, ['BULK', 'API'])) {
                    $app->user_id = PortalSysUser::where('uid', $app->uid)->value('usr_id');

                } else {
                    $app->user_id = SysUser::where('uid', $app->uid)->value('user_id');
                }

                return [
                    'applications_id' => $app->applications_id,
                    'application_sla' => $app->application_sla,
                    'status' => $app->application_status,
                    'submit_date' => $app->submit_date,
                    'incoming' => $app->incoming,
                    'application_type' => $app->application_type,
                    'merchantID' => $app->merchantID,
                    'company' => $app->company,
                    'sales_pic' => $app->sales_pic,
                    'user_id' => $app->user_id,
                    'terminal_owner' => $app->terminal_owner,
                    'bank_status' => $app->bank_status,
                    'econtract' => $app->econtract,
                    'region' => $app->region,
                    'agreement_status' => $app->agreement_status,
                    'acknowledge_date' => $app->acknowledge_date,

                    'task' => [
                        'task_name' => $app->task_name,
                        'app_task_pic' => $app->app_task_pic,
                        'app_task_assigned' => $app->app_task_assigned_at,
                        'task_sla' => $app->app_task_sla,
                    ],
                ];
            });

            return $applicationList;

        } catch (Exception $e) {

            throw new Exception('Failed to fetch list of applications from service.');
        }
    }

    public function getApplicationDetails(Request $request)
    {

        try {

            $appDetails = Applications::select(
                'applications.applications_id',
                'applications.application_status',
                'applications.econtract',
                'applications.company',
                'task.task_id',
                'task.def_sla_days',
                'application_task.app_task_status',
                'application_task.app_task_pic',
                'application_task.app_task_assigned_at'
            )
                ->leftJoin('application_task', 'applications.applications_id', '=', 'application_task.applications_id')

                ->leftJoin('task', 'application_task.task_id', '=', 'task.task_id')

                ->where('applications.applications_id', $request->input('applications_id'))

                ->whereNull('application_task.app_task_completed_at')

                ->first();

            if (! $appDetails) {

                return response()->json(['error' => 'Application not found'], 404);
            }

            $app = [
                'applications_id' => $appDetails->applications_id,
                'application_status' => $appDetails->application_status,
                'econtract' => $appDetails->econtract,
                'company' => $appDetails->company,
                'task' => [
                    'task_id' => $appDetails->task_id,
                    'app_task_pic' => $appDetails->app_task_pic,
                    'app_task_status' => $appDetails->app_task_status,
                    'app_task_assigned_at' => $appDetails->app_tak_assigned_at,
                    'task_sla' => $appDetails->def_sla_days,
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

            $qAppStatus->modify_date = date('Y-m-d H:i:s');
            $qAppStatus->application_status = $data->status;
            $qAppStatus->save();

            return $qAppStatus->applications_id;
        }

        return false;
    }
}
