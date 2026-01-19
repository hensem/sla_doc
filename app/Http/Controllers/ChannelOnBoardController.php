<?php

namespace App\Http\Controllers;

use App\Http\Controllers\BaseControllers\ApplicationBaseController;
use App\Http\Requests\Applications\ChannelOnBoard;
use Exception;

class ChannelOnBoardController extends ApplicationBaseController
{
    public function getBulkApplicationSubmission(ChannelOnBoard $request)
    {
        try {
            $data = $this->channelOnBoardSvc->getBulkApplicationSubmission($request);

            return response()->json($data);
        } catch (Exception $e) {
            $this->logError($request, 'Error fetching bulk application submission', [
                'exception' => $e->getMessage(),
                'trace' => $e->getTraceAsString(),
                'file' => $e->getFile(),
                'line' => $e->getLine(),
            ]);

            return response()->json([
                'code' => 500,
                'message' => 'An error occurred while fetching bulk application submissions.',
            ], 500);
        }
    }

    public function getChannelApplicationList(ChannelOnBoard $request)
    {
        try {
            $data = $this->channelOnBoardSvc->getChannelApplicationList($request);

            return response()->json($data);
        } catch (Exception $e) {
            $this->logError($request, 'Error fetching single applications in bulk', [
                'exception' => $e->getMessage(),
                'trace' => $e->getTraceAsString(),
                'file' => $e->getFile(),
                'line' => $e->getLine(),
            ]);

            return response()->json([
                'code' => 500,
                'message' => 'An error occurred while fetching single applications in bulk.',
            ], 500);
        }
    }
}
