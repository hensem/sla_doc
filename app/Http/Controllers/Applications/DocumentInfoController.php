<?php

namespace App\Http\Controllers\Applications;

use App\Http\Controllers\Controller;
use App\Http\Requests\DocumentInfo\DeleteDocumentRequest;
use App\Http\Requests\DocumentInfo\UploadDocumentRequest;
use App\Services\Applications\DocumentInfoService;
use App\Services\LogService;
use Exception;

class DocumentInfoController extends Controller
{
    protected DocumentInfoService $documentInfoService;

    public function __construct(DocumentInfoService $documentInfoService)
    {
        $this->documentInfoService = $documentInfoService;
    }

    public function getAppDocuments($applicationsId)
    {
        try {
            $applicationsId = (int) $applicationsId;

            $result = $this->documentInfoService->getAppDocuments($applicationsId);

            return response()->json([
                'data' => [
                    'code' => 'SUCCESS',
                    'message' => 'Success.',
                    'body' => $result,
                ],
            ]);

        } catch (Exception $e) {
            LogService::error('getDocuments Error', $e->getMessage());

            return response()->json([
                'data' => [
                    'code' => 'ERROR',
                    'message' => 'An error occurred while fetching documents.',
                    'body' => null,
                ],
            ], 500);
        }
    }

    public function uploadAppDocument(UploadDocumentRequest $request)
    {
        try {
            $applicationsId = (int) $request->application_id;
            $documents = $request->document;

            $uploadedDocuments = [];
            \DB::transaction(function () use ($applicationsId, $documents, &$uploadedDocuments) {
                foreach ($documents as $doc) {
                    $documentTypeId = (int) $doc['document_type_id'];
                    $file = $doc['file'];

                    $result = $this->documentInfoService->uploadAppDocument($applicationsId, $documentTypeId, $file);
                    $uploadedDocuments[] = $result;
                }
            });

            return response()->json([
                'data' => [
                    'code' => 'SUCCESS',
                    'message' => 'Success.',
                    'body' => [
                        'applications_id' => $applicationsId,
                        'document' => $uploadedDocuments,
                    ],
                ],
            ]);

        } catch (Exception $e) {
            LogService::error('uploadDocument Error', $e->getMessage());

            return response()->json([
                'data' => [
                    'code' => 'ERROR',
                    'message' => 'An error occurred while uploading documents.',
                    'body' => null,
                ],
            ], 500);
        }
    }

    public function deleteAppDocument(DeleteDocumentRequest $request, $applicationsId)
    {
        try {
            $applicationsId = (int) $applicationsId;
            $documentInfosIds = $request->document_infos_ids; // Array of IDs

            $this->documentInfoService->deleteAppDocument($applicationsId, $documentInfosIds);

            return response()->json([
                'data' => [
                    'code' => 'SUCCESS',
                    'message' => 'Success.',
                    'body' => [
                        'applications_id' => $applicationsId,
                        'document_infos_ids' => $documentInfosIds,
                        'action' => 'deleted',
                    ],
                ],
            ]);

        } catch (Exception $e) {
            LogService::error('deleteDocuments Error', $e->getMessage());

            $statusCode = 500;
            if (str_contains($e->getMessage(), 'Document not found')) {
                $statusCode = 404;
            }

            return response()->json([
                'data' => [
                    'code' => 'ERROR',
                    'message' => 'An error occurred while deleting documents.',
                    'body' => null,
                ],
            ], $statusCode);
        }
    }
}
