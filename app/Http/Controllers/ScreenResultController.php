<?php

namespace App\Http\Controllers;

use App\Services\LogService;
use App\Services\Screening\BnmWatchlistDetailService;
use App\Services\Screening\MatchScoreDetailService;
use App\Services\Screening\RsoScoreDetailService;
use App\Services\Screening\ScreenResultService;
use App\Services\Screening\VmssScoreDetailService;
use App\Services\Screening\WorldCheckDetailService;
use Exception;

/**
 * Controller for handling screen result operations.
 */
class ScreenResultController extends Controller
{
    protected ScreenResultService $screenResultSvc;

    protected WorldCheckDetailService $worldCheckSvc;

    protected RsoScoreDetailService $rsoSvc;

    protected VmssScoreDetailService $vmssSvc;

    protected MatchScoreDetailService $matchSvc;

    protected BnmWatchlistDetailService $bnmSvc;

    public function __construct(
        ScreenResultService $screenResultSvc,
        WorldCheckDetailService $worldCheckSvc,
        RsoScoreDetailService $rsoSvc,
        VmssScoreDetailService $vmssSvc,
        MatchScoreDetailService $matchSvc,
        BnmWatchlistDetailService $bnmSvc
    ) {
        $this->screenResultSvc = $screenResultSvc;
        $this->worldCheckSvc = $worldCheckSvc;
        $this->rsoSvc = $rsoSvc;
        $this->vmssSvc = $vmssSvc;
        $this->matchSvc = $matchSvc;
        $this->bnmSvc = $bnmSvc;
    }

    public function getApplicationScreenSummary($applicationsID)
    {
        try {
            $screenResult = $this->screenResultSvc->getApplicationScreenSummary($applicationsID);

            return response()->json($screenResult);

        } catch (Exception $e) {
            LogService::error('getApplicationScreenSummary Error', $e->getMessage());

            return response()->json([
                'code' => 500,
                'message' => 'An error occurred while fetching the screen result summary of applications.',
            ], 500);
        }
    }

    public function getWorldCheckDetail($applicationsID)
    {
        try {
            $detailResult = $this->worldCheckSvc->getWorldCheckDetail($applicationsID);

            return response()->json($detailResult);

        } catch (Exception $e) {
            LogService::error('getWorldCheckDetail Error', $e->getMessage());

            return response()->json([
                'code' => 500,
                'message' => 'An error occurred while fetching the world check detail result.',
            ], 500);
        }
    }

    public function getRsoScoreDetail($applicationsID)
    {
        try {
            $detailResult = $this->rsoSvc->getRsoScoreDetail($applicationsID);

            return response()->json($detailResult);

        } catch (Exception $e) {
            LogService::error('getRsoScoreDetail Error', $e->getMessage());

            return response()->json([
                'code' => 500,
                'message' => 'An error occurred while fetching the RSO score detail result.',
            ], 500);
        }
    }

    public function getVmssScoreDetail($applicationsID)
    {
        try {
            $vmssRefId = request('vmssRef'); // Get vmssRef query parameter
            $detailResult = $this->vmssSvc->getVmssScoreDetail($applicationsID, $vmssRefId);

            return response()->json($detailResult);

        } catch (Exception $e) {
            LogService::error('getVmssScoreDetail Error', $e->getMessage());

            return response()->json([
                'code' => 500,
                'message' => 'An error occurred while fetching the VMSS score detail result.',
            ], 500);
        }
    }

    public function getMatchScoreDetail($applicationsID)
    {
        try {
            $page = max(1, request()->integer('page', 1));
            $detailResult = $this->matchSvc->getMatchScoreDetail($applicationsID, $page);

            return response()->json($detailResult);

        } catch (Exception $e) {
            LogService::error('getMatchScoreDetail Error', $e->getMessage());

            return response()->json([
                'code' => 500,
                'message' => 'An error occurred while fetching the match score detail result.',
            ], 500);
        }
    }

    public function getBnmWatchlistDetail($applicationsID)
    {
        try {
            $detailResult = $this->bnmSvc->getBnmWatchlistDetail($applicationsID);

            return response()->json($detailResult);

        } catch (Exception $e) {
            LogService::error('getBnmWatchlistDetail Error', $e->getMessage());

            return response()->json([
                'code' => 500,
                'message' => 'An error occurred while fetching the BNM watchlist detail result.',
            ], 500);
        }
    }

    public function getVmssRefIdOptions($applicationsID)
    {
        try {
            $options = $this->vmssSvc->getVmssRefIdOptions($applicationsID);

            return response()->json($options);

        } catch (Exception $e) {
            LogService::error('getVmssRefIdOptions Error', $e->getMessage());

            return response()->json([
                'code' => 500,
                'message' => 'An error occurred while fetching VMSS reference ID options.',
            ], 500);
        }
    }
}
