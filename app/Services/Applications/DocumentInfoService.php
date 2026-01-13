<?php

namespace App\Services\Applications;

use App\Models\EForm\Applications;
use App\Models\EForm\DocumentInfo;
use App\Models\EForm\SysDocuments;
use App\Services\OssService;
use Exception;
use Illuminate\Support\Arr;
use OSS\Core\OssException;

/**
 * @SuppressWarnings(PHPMD.CouplingBetweenObjects)
 * @SuppressWarnings(PHPMD.ExcessiveClassComplexity)
 */
class DocumentInfoService
{
    private array $requiredDocIds = [];

    private OssService $ossService;

    private ApplicationService $applicationService;

    public function __construct(OssService $ossService, ApplicationService $applicationService)
    {
        $this->ossService = $ossService;
        $this->applicationService = $applicationService;
    }

    public function getAppDocuments(int $applicationsId): array
    {
        $application = Applications::find($applicationsId);

        if (! $application) {
            throw new Exception('Application not found');
        }

        $allDocuments = $this->getAllDocuments($application);

        $documentCounts = $this->calculateDocumentCounts($allDocuments);

        return [
            'applications_id' => $applicationsId,
            'documents' => $allDocuments,
            'document_counts' => $documentCounts,
        ];
    }

    /**
     * @SuppressWarnings(PHPMD.NPathComplexity)
     * @SuppressWarnings(PHPMD.CyclomaticComplexity)
     * @SuppressWarnings(PHPMD.ExcessiveMethodLength)
     * @SuppressWarnings(PHPMD.ElseExpression)
     */
    public function uploadAppDocument(int $applicationsId, int $documentTypeId, $file): array
    {
        // Get OSS client
        $ossClient = $this->ossService->getClient();
        if (! $ossClient) {
            throw new Exception('OSS client not available - check OSS_ACCESS_KEY_ID, OSS_ACCESS_KEY_SECRET, and OSS_ENDPOINT environment variables');
        }

        $application = Applications::find($applicationsId);

        if (! $application) {
            throw new Exception('Application not found');
        }

        $appCreateDate = $application->create_date;

        // Generate file path
        $year = date('Y', strtotime($appCreateDate));
        $month = date('m', strtotime($appCreateDate));
        $objectPath = $year.'/'.$month.'/';

        // Get document title for filename
        $sysDoc = SysDocuments::where('documents_id', $documentTypeId)->first();
        $docTitle = $sysDoc ? $sysDoc->documents_title : 'document';
        $docDisplayTitle = $sysDoc ? $sysDoc->documents_display_title : 'Document';

        $extension = $file->getClientOriginalExtension();

        try {
            // Always create new document record (allow multiple uploads of same type)
            $documentInfo = new DocumentInfo;
            $documentInfo->applications_id = $applicationsId;
            $documentInfo->document_type_id = $documentTypeId;
            $documentInfo->document_file_name = 'temp'; // Temporary filename
            $documentInfo->document_file_type = $extension;
            $documentInfo->store_infos_id = 0;
            $documentInfo->deleted = '0';
            $documentInfo->create_date = now();
            $documentInfo->save();

            $documentInfosId = $documentInfo->document_infos_id;

            // Generate filename and upload
            $filename = $applicationsId.'_'.$documentTypeId.'_'.$documentInfosId.'_'.$docTitle.'.'.$extension;
            $object = $objectPath.$filename;
            $ossClient->uploadFile(config('filesystems.disks.oss.bucket', env('OSS_BUCKET')), $object, $file->getPathname());

            // Update record with correct filename
            $documentInfo->document_file_name = $filename;
            $documentInfo->modify_date = now();
            $documentInfo->save();

            // Generate signed URL
            $documentInfo->load('sysDocument'); // Load the relationship
            $fileLink = $this->getSignedUrlForDocument($documentInfo, $applicationsId, $appCreateDate);

            return [
                'document_infos_id' => $documentInfo->document_infos_id,
                'document_type_id' => $documentTypeId,
                'documents_title' => $docTitle,
                'documents_display_title' => $docDisplayTitle,
                'file_link' => $fileLink,
                'action' => 'inserted',
            ];
        } catch (OssException $e) {
            throw new Exception('Failed to upload file to OSS: '.$e->getMessage());
        }
    }

    public function deleteAppDocument(int $applicationsId, array $documentInfosIds): array
    {
        $deletedCount = 0;
        $errors = [];

        foreach ($documentInfosIds as $documentInfosId) {
            try {
                // Find the document
                $document = DocumentInfo::where('document_infos_id', $documentInfosId)
                    ->where('applications_id', $applicationsId)
                    ->where('deleted', '0')
                    ->first();

                if (! $document) {
                    throw new Exception("Document {$documentInfosId} not found");
                }

                // Get OSS client
                $ossClient = $this->ossService->getClient();
                if ($ossClient) {
                    // Delete from OSS
                    $application = Applications::find($applicationsId);
                    if ($application) {
                        $appCreateDate = $application->create_date;
                        $year = date('Y', strtotime($appCreateDate));
                        $month = date('m', strtotime($appCreateDate));
                        $objectPath = $year.'/'.$month.'/';

                        $object = $objectPath.$document->document_file_name;

                        try {
                            $ossClient->deleteObject(config('filesystems.disks.oss.bucket', env('OSS_BUCKET')), $object);
                        } catch (OssException $e) {
                            // Log error but continue with database deletion
                        }
                    }
                }

                // Mark as deleted in database
                $document->deleted = '1';
                $document->modify_date = now();
                $document->save();

                $deletedCount++;

            } catch (Exception $e) {
                $errors[] = "Failed to delete document {$documentInfosId}: ".$e->getMessage();
            }
        }

        $message = "Successfully deleted {$deletedCount} document(s)";
        if (! empty($errors)) {
            $message .= '. Errors: '.implode(', ', $errors);
        }

        return [
            'message' => $message,
            'deleted_count' => $deletedCount,
            'errors' => $errors,
        ];
    }

    private function getAllDocuments($application): array
    {
        // 1. Get the list of explicitly required documents (one entry per uploaded file)
        $requiredDocuments = $this->getRequiredDocumentsList($application);
        $this->requiredDocIds = array_unique(Arr::pluck($requiredDocuments, 'document_type_id'));

        // 2. Get the list of optional documents (which excludes the required ones)
        $optionalDocuments = $this->getOptionalDocumentsList($this->requiredDocIds);

        // 3. Sort each group by document_type_id, then combine required first, optional second
        usort($requiredDocuments, fn ($docA, $docB) => $docA['document_type_id'] <=> $docB['document_type_id']);
        usort($optionalDocuments, fn ($docA, $docB) => $docA['document_type_id'] <=> $docB['document_type_id']);

        return array_merge($requiredDocuments, $optionalDocuments);
    }

    private function getRequiredDocumentsList($application): array
    {
        $documentInfos = DocumentInfo::with('sysDocument')
            ->select(
                'document_infos_id',
                'document_type_id',
                'document_file_name',
                'document_file_type',
                'RAMCI_token1',
                'RAMCI_token2',
                'RAMCI_generate_date',
                'modify_date',
                'create_date'
            )
            ->where('applications_id', $application->applications_id)
            ->where('deleted', '0')
            ->get();

        try {
            $requiredDocuments = [];
            foreach ($documentInfos as $doc) {
                // Get formatted file info for this specific document
                $uploadedFile = $this->getFormattedDocumentFile($application, $doc);

                $requiredDocuments[] = [
                    'document_type_id' => $doc->document_type_id,
                    'documents_display_title' => $doc->sysDocument ? $doc->sysDocument->documents_display_title : '',
                    'documents_title' => $doc->sysDocument ? $doc->sysDocument->documents_title : '',
                    'documents_display_note' => $doc->sysDocument ? $doc->sysDocument->documents_display_note : '',
                    'is_required' => true,
                    'uploaded_files' => $uploadedFile,
                ];
            }

            return $requiredDocuments;
        } catch (Exception $e) {
            return [];
        }
    }

    private function getOptionalDocumentsList(array $requiredDocIds): array
    {
        $query = SysDocuments::query()->select('documents_id as document_type_id', 'documents_display_title', 'documents_title', 'documents_display_note')
            ->where('required', 1)
            ->where('obsoleted', 0);

        // Exclude documents that were already identified as required
        if (! empty($requiredDocIds)) {
            $query->whereNotIn('documents_id', $requiredDocIds);
        }

        try {
            $docs = $query->get()->map(function ($doc) {
                return [
                    'document_type_id' => $doc->document_type_id,
                    'documents_display_title' => $doc->documents_display_title,
                    'documents_title' => $doc->documents_title,
                    'documents_display_note' => $doc->documents_display_note,
                    'is_required' => false,
                    'uploaded_files' => [],
                ];
            })->toArray();

            return $docs;
        } catch (Exception $e) {
            return [];
        }
    }

    private function getFormattedDocumentFile($application, $doc): array
    {
        try {
            $applicationsId = $application->applications_id;
            $appCreateDate = $application->create_date;

            // Initialize OSS client
            try {
                $ossClient = $this->ossService->getClient();
            } catch (Exception $e) {
                $ossClient = null;
            }

            $fileSize = 0;
            $signedUrl = '';
            if ($ossClient && $appCreateDate && $doc->document_file_name && $doc->document_file_type) {
                $fileSize = $this->getFileSizeFromOSS($ossClient, $applicationsId, $appCreateDate, $doc, $signedUrl);
            }

            $uploaded = [
                'document_infos_id' => $doc->document_infos_id,
                'document_type_id' => $doc->document_type_id,
                'document_file_name' => $doc->document_file_name,
                'document_file_type' => $doc->document_file_type,
                'document_file_size' => $fileSize,
                'signed_url' => $signedUrl,
                'RAMCI_token1' => $doc->RAMCI_token1,
                'RAMCI_token2' => $doc->RAMCI_token2,
                'RAMCI_generate_date' => $doc->RAMCI_generate_date,
                'modify_date' => $doc->modify_date,
                'create_date' => $doc->create_date,
                'documents_title' => $doc->sysDocument ? $doc->sysDocument->documents_title : null,
            ];

            return $this->formatUploadedFile($uploaded);
        } catch (Exception $e) {
            return [];
        }
    }

    /**
     * Get file size from OSS using signed URL approach (matches legacy getFileSize).
     * Note: This makes an HTTP request per document, but documents per application are typically few (< 10),
     * so performance impact is minimal and acceptable for accurate file size display.
     */
    private function getFileSizeFromOSS($ossClient, $applicationsId, $appCreateDate, $doc, &$signedUrl): int
    {
        $fileSize = 0;
        $docTitle = $doc->sysDocument ? $doc->sysDocument->documents_title : '';
        $objectPath = date('Y', strtotime($appCreateDate)).'/'.date('m', strtotime($appCreateDate)).'/';
        $object = $applicationsId.'_'.$doc->document_type_id.'_'.$doc->document_infos_id.'_'.$docTitle.'.'.$doc->document_file_type;

        try {
            $signedUrl = $ossClient->signUrl(config('filesystems.disks.oss.bucket', env('OSS_BUCKET')), $objectPath.$object, 3600); // 1 hour expiry
            $signedUrl = str_replace('http://', 'https://', $signedUrl);
            $headers = get_headers($signedUrl, true); // Note: Blocking HTTP call - consider caching or async processing
            if ($headers && isset($headers['Content-Length'])) {
                $fileSize = (int) $headers['Content-Length'];
            }
        } catch (OssException $e) {
            $fileSize = 0;
            $signedUrl = '';
        }

        return $fileSize;
    }

    private function formatUploadedFile(array $uploaded): array
    {
        return [
            'document_infos_id' => $uploaded['document_infos_id'],
            'file_name' => $uploaded['document_file_name'],
            'file_type' => $uploaded['document_file_type'],
            // document_file_size is in bytes from OSS.
            // Format to three decimal places for MB, similar to legacy output.
            'file_size' => $uploaded['document_file_size'] ? number_format($uploaded['document_file_size'] / (1024 * 1024), 3) : '0.000',
            'file_url' => $uploaded['signed_url'] ?: $uploaded['document_file_name'],
            'upload_date' => $uploaded['modify_date'] ?: $uploaded['create_date'],
        ];
    }

    private function calculateDocumentCounts(array $allDocuments): array
    {
        // Separate required and optional documents
        $requiredDocuments = array_filter($allDocuments, fn ($doc) => $doc['is_required']);
        $optionalDocuments = array_filter($allDocuments, fn ($doc) => ! $doc['is_required']);

        // For required: each document represents one uploaded file
        $totalRequired = count($this->requiredDocIds); // Unique document types that have uploads
        $uploadedRequired = count($requiredDocuments); // Each required document has exactly one upload

        // For optional: each document represents a document type with no uploads
        $totalOptional = count($optionalDocuments);
        $uploadedOptional = 0; // Optional documents have no uploads by definition

        return [
            'required' => [
                'total' => $totalRequired,
                'uploaded' => $uploadedRequired,
            ],
            'optional' => [
                'total' => $totalOptional,
                'uploaded' => $uploadedOptional,
            ],
        ];
    }

    private function getSignedUrlForDocument($doc, $applicationsId, $appCreateDate): string
    {
        try {
            $ossClient = $this->ossService->getClient();
        } catch (Exception $e) {
            return '';
        }

        if (! $ossClient || ! $appCreateDate || ! $doc->document_file_name || ! $doc->document_file_type) {
            return '';
        }

        $docTitle = $doc->sysDocument ? $doc->sysDocument->documents_title : '';
        $objectPath = date('Y', strtotime($appCreateDate)).'/'.date('m', strtotime($appCreateDate)).'/';
        $object = $applicationsId.'_'.$doc->document_type_id.'_'.$doc->document_infos_id.'_'.$docTitle.'.'.$doc->document_file_type;

        try {
            $signedUrl = $ossClient->signUrl(config('filesystems.disks.oss.bucket', env('OSS_BUCKET')), $objectPath.$object, 3600); // 1 hour expiry

            return str_replace('http://', 'https://', $signedUrl);
        } catch (OssException $e) {
            return '';
        }
    }
}
