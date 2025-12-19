<?php

namespace App\Services;

use Carbon\Carbon;
use Doctrine\CouchDB\CouchDBClient;
use Exception;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Log;
use PHPOnCouch\CouchClient;
use PHPOnCouch\Exceptions\CouchException;
use Ramsey\Uuid\Uuid;

/**
 * @SuppressWarnings(PHPMD.ExcessiveClassComplexity)
 */
class CouchDBService
{
    protected $clients = [];

    protected $currentDbName;

    protected $couchClient;

    protected array $lastResult = [];

    public function __construct()
    {
        // No database is selected by default in the constructor
    }

    public function useDatabase($dbname)
    {
        if (! isset($this->clients[$dbname])) {
            $this->clients[$dbname] = CouchDBClient::create([
                'dbname' => $dbname,
                'ssl' => env('COUCHDB_MASTER_SSL', false),
                'host' => env('COUCHDB_MASTER_HOST', ''),
                'port' => env('COUCHDB_MASTER_PORT', ''),
                'user' => env('COUCHDB_MASTER_USER', ''),
                'password' => env('COUCHDB_MASTER_PASSWORD', ''),
            ]);
        }

        $this->currentDbName = $dbname;

        return $this;
    }

    public function useSlaveDatabase($dbname)
    {

        if (! isset($this->clients[$dbname])) {

            $this->clients[$dbname] = CouchDBClient::create([
                'dbname' => $dbname,
                'ssl' => env('COUCHDB_SLAVE_SSL', false),
                'host' => env('COUCHDB_SLAVE_HOST'),
                'port' => env('COUCHDB_SLAVE_PORT'),
                'user' => env('COUCHDB_SLAVE_USER'),
                'password' => env('COUCHDB_SLAVE_PASSWORD'),
            ]);
        }

        $this->currentDbName = $dbname;

        return $this;
    }

    public function useOpaDatabase($dbname)
    {
        if (! isset($this->clients[$dbname])) {
            $this->clients[$dbname] = CouchDBClient::create([
                'dbname' => $dbname,
                'ssl' => config('database.connections.cdb_opa.ssl'),
                'host' => config('database.connections.cdb_opa.host'),
                'port' => config('database.connections.cdb_opa.port'),
                'user' => config('database.connections.cdb_opa.username'),
                'password' => config('database.connections.cdb_opa.password'),
            ]);
        }

        $this->currentDbName = $dbname;

        return $this;
    }

    public function getClient()
    {
        if (! $this->currentDbName) {
            throw new Exception('No database selected.');
        }

        return $this->clients[$this->currentDbName];
    }

    public function createDocument($docData)
    {
        $client = $this->getClient();

        return $client->postDocument($docData);
    }

    public function getDocument($docId)
    {
        try {
            $client = $this->getClient()->findDocument($docId)->body;

            return $client;
        } catch (Exception $e) {
            throw new Exception('Error retrieving document: '.$e->getMessage());
        }
    }

    public function deleteDocument($docId, $docRev)
    {
        $client = $this->getClient();
        try {
            return $client->deleteDocument($docId, $docRev);
        } catch (Exception $e) {
            throw new Exception('Error deleting document: '.$e->getMessage());
        }
    }

    public function logToSlaveDB($dbname, $logData)
    {
        $this->useSlaveDatabase($dbname);
        $uuid = Uuid::uuid4()->toString();
        $logData['_id'] = "log_{$uuid}";
        $logData['logged_at'] = time();

        $client = $this->getClient();

        return $client->postDocument($logData);
    }

    public function getTransactionLogsByMerchant($dbname, $merchantID)
    {
        $this->useSlaveDatabase($dbname);
        $client = $this->getClient();

        //  query by merchantID
        try {
            $query = $client->createViewQuery('by_merchant_id', 'view');
            $query->setKey($merchantID);
            $query->setDescending(true);
            $results = $query->execute();
        } catch (Exception $e) {
            throw new Exception('Failed to query view: '.$e->getMessage());
        }

        $logs = [];
        // Process the results
        foreach ($results as $row) {
            $doc = $row['value'];
            $logs[] = [
                [
                    'field' => '@timestamp',
                    'value' => $doc['timestamp'] ?? 'No timestamp',
                ],
                [
                    'field' => '@message',
                    'value' => "{$doc['type']} (By : {$doc['changed_by']} ({$doc['email']})) {$doc['detail']}",
                ],
            ];
        }

        return $logs;
    }

    /**
     * Get store list from CouchDB with filters and pagination.
     */
    public function getStoreList(array $merchantIDs): array
    {

        $this->useOpaDatabase('molopa_profile');
        $client = $this->getClient();
        $query = $client->createViewQuery('list', 'by_merchantID')
            ->setReduce(false)
            ->setIncludeDocs(true);

        $query->setKeys($merchantIDs);

        // Execute the query
        $viewResult = $query->execute();
        $rows = $viewResult->toArray();

        // Extract the documents
        $documents = array_map(function ($row) {
            return $row['doc'] ?? null;
        }, $rows);

        // Remove null values in case some rows didn't have docs
        $documents = array_filter($documents);

        return [$documents, $viewResult->getTotalRows()];
    }

    public function getPaymentSettingsData($merchantID, $key)
    {
        // Initialize CouchClient
        $client = new CouchClient(config('services.cdb_master.url'), 'payment_settings');
        // Execute the query
        try {
            $doc = (array) $client->getDoc($merchantID);
        } catch (CouchException $e) {
            throw new Exception('Error querying CouchDB: '.$e->getMessage());
        }

        // Check if the document contains the specified key
        if (isset($doc[$key])) {
            return $doc[$key];
        }

        return null;
    }

    /**
     * Get channel onboard from CouchDB.
     */
    public function getAllChannel(): array
    {
        // Cache key and duration
        $cacheKey = 'all_channels';
        $cacheDuration = now()->addDay();

        // Check cache first
        return Cache::remember($cacheKey, $cacheDuration, function () {
            $client = new CouchClient(config('database.connections.cdb_master.url'), 'channel_settings');
            // Query the view using php-on-couch
            $viewResult = $client->setQueryParameters([
                'include_docs' => 'false',
            ])->getView('channel_activation_filtered_list', 'view');

            $rows = json_decode(json_encode($viewResult->rows), true);

            $channels = [];
            foreach ($rows as $row) {
                if (isset($row['id']) && isset($row['value'])) {
                    $channels[$row['id']] = $row['value'];
                }
            }

            return $channels;
        });
    }

    public function getAllActiveChannel(): array
    {
        // Cache key and duration
        $cacheKey = 'all_active_channels';
        $cacheDuration = now()->addDay();

        // Check cache first
        return Cache::remember($cacheKey, $cacheDuration, function () {
            $client = new CouchClient(config('database.connections.cdb_master.url'), 'channel_settings');
            // Query the view using php-on-couch
            $viewResult = $client->setQueryParameters([
                'include_docs' => 'false',
            ])->getView('all', 'list-active');

            $rows = json_decode(json_encode($viewResult->rows), true);

            $channels = [];
            foreach ($rows as $row) {
                if (isset($row['id']) && isset($row['value'])) {
                    $channels[$row['id']] = $row['value'];
                }
            }

            return $channels;
        });
    }

    public function getChannelSettings(): array
    {
        // Cache key and duration
        $cacheKey = 'channel_settings_list';
        $cacheDuration = now()->addDay();

        // Check cache first
        return Cache::remember($cacheKey, $cacheDuration, function () {
            $client = new CouchClient(config('database.connections.cdb_master.url'), 'channel_settings');
            // Query the 'list' view from the 'all' design document
            $viewResult = $client->getView('all', 'list');

            $channels = [];
            if (isset($viewResult->rows) && is_array($viewResult->rows)) {
                foreach ($viewResult->rows as $row) {
                    if (isset($row->id) && isset($row->value)) {
                        $channels[$row->id] = $row->value;
                    }
                }
            }

            return $channels;
        });
    }

    public function getMolopaProfileViaAppcode($keys)
    {
        $couchClient = new CouchClient(config('database.connections.cdb_opa.url'), 'molopa_profile');

        try {

            $viewResult = $couchClient->setQueryParameters([
                'keys' => $keys,
                'include_docs' => 'true',
            ])->getView('list', 'all');

        } catch (CouchException $e) {
            throw new Exception('Error querying CouchDB: '.$e->getMessage());
        }

        if (isset($viewResult->rows)) {
            $rows = $viewResult->rows;

            $documents = array_map(function ($row) {
                return $row->doc ?? null;
            }, $rows);

            $documents = array_filter($documents);

            return $documents;
        }

        return null;
    }

    public function getMolopaProfile(array $keys)
    {
        // $keys = ['7eleven'];
        $documents = [];

        $couchClient = new CouchClient(config('database.connections.cdb_opa.url'), 'molopa_profile');

        try {
            $viewResult = $couchClient->setQueryParameters([
                'keys' => $keys,
                'include_docs' => 'false',
            ])->getView('by_merchant_id_store_details_only', 'view');

            if (! isset($viewResult->rows)) {
                return $documents;
            }

            foreach ($viewResult->rows as $row) {
                if (! isset($row->doc)) {
                    continue;
                }

                $documents[] = [
                    'create_date' => $row->value->create_date ?? '',
                    'merchantID' => $row->value->merchantID ?? '',
                    'store_name' => $row->value->store_name ?? '',
                    'store_id' => $row->value->store_id ?? '',
                    'app_code' => $row->value->app_code ?? '',
                    'terminal_id' => $row->value->originalTerminalTid ?? '',
                    'secret_key' => $row->value->secret_key ?? '',
                    'merchant_registerd_name' => $row->value->merchant_registerd_name ?? '',
                    'merchant_trading_name' => $row->value->merchant_trading_name ?? '',
                    'terminal_mid' => $row->value->terminal_mid ?? '',
                    'store_street_name' => $row->value->store_address ?? '',
                    'store_post_code' => $row->value->store_postcode ?? '',
                    'store_city' => $row->value->store_city ?? '',
                    'store_state' => $row->value->store_state ?? '',
                    'store_status' => $row->value->status ?? '',
                ];
            }

        } catch (CouchException $e) {
            throw new Exception('Error querying CouchDB: '.$e->getMessage());
        }

        return $documents;
    }

    /**
     * Queries a CouchDB view and returns the related documents.
     *
     * @param  string  $dbName  The name of the CouchDB database.
     * @param  string  $designDoc  The name of the design document containing the view.
     * @param  string  $view  The name of the view to query.
     * @param  array  $keys  Optional array of keys to use in the query.
     * @param  array  $additionalParams  Optional array of additional query parameters.
     * @return array|null The related documents from the query, or null if no documents are found.
     *
     * @throws Exception If there is an error querying CouchDB.
     */
    public function getCdbMasterData($dbName, $designDoc, $view, mixed $keys, array $additionalParams, $type = '')
    {
        $couchClient = new CouchClient(config('database.connections.cdb_master.url'), $dbName);

        try {

            // Prepare query parameters
            $queryParams = array_merge([
                'keys' => $keys,
                'include_docs' => 'true',
            ], $additionalParams);

            // Execute the query
            $viewResult = $couchClient->setQueryParameters($queryParams)->getView($designDoc, $view);

            if ($type == 'object') {
                return $viewResult;
            }

        } catch (CouchException $e) {
            throw new Exception('Error querying CouchDB: '.$e->getMessage());
        }

        if (isset($viewResult->rows)) {
            $rows = $viewResult->rows;

            // Extract documents from the rows
            $documents = array_map(function ($row) {
                return $row->doc ?? null;
            }, $rows);

            // Filter out any null values
            $documents = array_filter($rows);

            return $documents;
        }

        return null;
    }

    public function merchantAdditionalInfo(string $keys)
    {

        $couchClient = new CouchClient(config('database.connections.cdb_master.url'), 'merchant_additional_info');

        try {
            $viewResult = $couchClient->getDoc($keys);

            if (! isset($viewResult)) {
                return [];
            }

        } catch (CouchException $e) {
            throw new Exception('Error querying CouchDB: '.$e->getMessage());
        }

        return $viewResult;
    }

    /**
     * Store a document in a specified CouchDB database.
     *
     * @param  string  $dbName  The name of the CouchDB Database.
     * @param  string  $tableName  The name of the table.
     * @param  array  $documentData  The data of the document to store.
     * @return mixed The response from the CouchDB server.
     *
     * @throws Exception If the document storage fails.
     */
    public function storeDocument($dbName, $tableName, array $documentData)
    {
        try {

            $dsn = config('database.connections.'.$dbName.'.url');
            $this->couchClient = new CouchClient($dsn, $tableName);

            // Store the document
            return $this->couchClient->storeDoc((object) $documentData);
        } catch (Exception $e) {
            // Throw the error to be handled by the caller
            throw new Exception('Failed to store document in CouchDB: '.$e->getMessage(), $e->getCode(), $e);
        }
    }

    /**
     * Fetch a document by its ID from a specified CouchDB database.
     *
     * @param  string  $dbName  The database name.
     * @param  string  $tableName  The table (or design document) name.
     * @param  string  $documentID  The ID of the document to fetch.
     * @return object The CouchDB document.
     *
     * @throws Exception If the document retrieval fails.
     */
    public function getDocumentNew(string $dbName, string $tableName, string $documentID)
    {
        // Initialize the CouchClient with the given database and table name
        $dsn = config('database.connections.'.$dbName.'.url');
        $this->couchClient = new CouchClient($dsn, $tableName);

        try {
            return $this->couchClient->getDoc($documentID);
        } catch (Exception $e) {
            throw new Exception('Failed to fetch document: '.$e->getMessage(), $e->getCode(), $e);
        }
    }

    /**
     * Delete a document by its ID and revision from a specified CouchDB database.
     *
     * @param  string  $dbName  The database name.
     * @param  string  $tableName  The table (or design document) name.
     * @param  string  $documentID  The ID of the document to delete.
     * @param  string  $revision  The revision of the document.
     * @return object The response from the CouchDB server.
     *
     * @throws Exception If the document deletion fails.
     */
    public function deleteDocumentNew(string $dbName, string $tableName, string $documentID, string $revision)
    {
        // Initialize the CouchClient with the given database and table name
        $dsn = config('database.connections.'.$dbName.'.url');
        $this->couchClient = new CouchClient($dsn, $tableName);

        try {
            // Create an object with the document ID and revision
            $doc = (object) ['_id' => $documentID, '_rev' => $revision];

            return $this->couchClient->deleteDoc($doc);
        } catch (Exception $e) {
            throw new Exception('Failed to delete document: '.$e->getMessage(), $e->getCode(), $e);
        }
    }

    /**
     * Queries CouchDB `testing_settings` with a custom view for the given channel.
     *
     * @param  string  $channel  The channel name to query.
     * @return array The response from CouchDB.
     */
    public function queryCouchDbForChannel(string $channel)
    {
        try {
            // Initialize PHPOnCouch Client
            $couchClient = new CouchClient(config('database.connections.cdb_master.url'), 'channel_settings');

            $doc = $couchClient->getDoc($channel);

            // Check if the document has the required field
            if (isset($doc->channel_type)) {
                return [
                    'channel_type' => $doc->channel_type,
                ];
            }
        } catch (Exception $e) {
            Log::error("Error querying CouchDB for channel {$channel}: ".$e->getMessage());
        }

        return [];
    }

    /**
     * Get data from a specified CouchDB database view.
     *
     * @param  string  $dbName  The CouchDB cluster configuration name.
     * @param  string  $tableName  The name of the database.
     * @param  string  $designDoc  The name of the design document.
     * @param  string  $viewName  The name of the view.
     * @param  mixed  $keys  Optional keys for the view query.
     * @param  array  $queryOptions  Additional query options like limit, skip, etc.
     * @return array The response data from CouchDB.
     *
     * @throws Exception If the data retrieval fails.
     */
    public function getData(string $dbName, string $tableName, string $designDoc, string $viewName, $keys = null, array $queryOptions = []): array
    {
        try {
            // Initialize the CouchClient with the specified cluster's DSN
            $dsn = config('database.connections.'.$dbName.'.url');
            $this->couchClient = new CouchClient($dsn, $tableName);

            // Prepare query options, including optional keys
            $options = $queryOptions;

            if ($keys !== null) {
                $options['key'] = $keys;
            }

            // Fetch data from the view
            $response = $this->couchClient->setQueryParameters($options)->getView($designDoc, $viewName);

            // Return the rows or an empty array if no data found
            return $response->rows;

        } catch (Exception $e) {
            // Throw the error to be handled by the caller
            throw new Exception('Failed to retrieve data from CouchDB: '.$e->getMessage(), $e->getCode(), $e);
        }
    }

    /**
     * @SuppressWarnings(PHPMD.CyclomaticComplexity)
     */
    public function getSFTPPaymentRecord($mappedArray, $merchantID)
    {
        $data = [];
        $selector = [];
        $mapping = [
            'batchID' => '_id',
            'accountID' => 'account_id',
            'createDateTime_start' => 'download_from_merchant_datetime',
            'createDateTime_end' => 'download_from_merchant_datetime',
            'completeDateTime_start' => 'upload_to_merchant_datetime',
            'completeDateTime_end' => 'upload_to_merchant_datetime',
            'status' => 'status',
            'merchantID' => 'merchantID',
        ];
        $selector['merchantID']['$eq'] = $merchantID;
        if (! empty($mappedArray) && is_array($mappedArray)) {
            foreach ($mappedArray as $key => $value) {
                if ($key == 'createDateTime_start' || $key == 'completeDateTime_start') {
                    $selector[$mapping[$key]]['$gte'] = date('Y-m-d H:i:s', strtotime($value));

                    continue;
                } elseif ($key == 'createDateTime_end' || $key == 'completeDateTime_end') {
                    $selector[$mapping[$key]]['$lte'] = date('Y-m-d H:i:s', strtotime($value));

                    continue;
                }
                if (isset($mapping[$key])) {
                    $selector[$mapping[$key]]['$eq'] = $value;
                }
            }
        }
        if (count($selector) === 1) {
            $selector['create_date']['$gte'] = Carbon::now()->subDays(5)->startOfDay()->format('Y-m-d H:i:s');
            $selector['create_date']['$lte'] = Carbon::now()->endOfDay()->format('Y-m-d H:i:s');
        }
        $couchClient = new CouchClient(config('database.connections.cdb_slave.url'), 'sftp_payment_record');
        try {
            $sftpRecord = $couchClient->find($selector);
            foreach ($sftpRecord->docs as $row) {
                $data[] = [
                    'batchID' => $row->_id ?? '',
                    'accountID' => $row->account_id ?? '',
                    'createdDateTime' => $row->download_from_merchant_datetime ?? '',
                    'completedDateTime' => $row->upload_to_merchant_datetime ?? '',
                    'totalCount' => $row->total_count ?? '',
                    'SuccessfulCount' => $row->successful_count ?? '',
                    'FailedCount' => $row->failed_count ?? '',
                    'InvalidCount' => $row->invalid_count ?? '',
                    'Filename' => $row->download_from_merchant_filename ?? '',
                    'status' => $row->status ?? '',
                ];
            }
        } catch (CouchException $e) {
            throw new Exception('Error querying CouchDB: '.$e->getMessage());
        }

        return $data;
    }

    /**
     * Retrieve a specific bank document from CouchDB.
     *
     * @param  mixed  $bankId  The bank document ID (must be string/int).
     * @return object|null The bank document or null if not found/invalid.
     */
    public function getBanks($bankId)
    {
        // Parameter validation
        if (! isset($bankId) || (empty($bankId) && $bankId !== 0)) {
            return null;
        }

        $bankId = (string) $bankId; // Ensure string for CouchDB

        try {
            $couchDsn = config('database.connections.cdb_master.url');
            if (! $couchDsn) {
                return null;
            }

            $cdbClientBank = new CouchClient($couchDsn, 'bank');
        } catch (Exception $e) {
            return null; // Return null instead of throwing to maintain caller compatibility
        }

        try {
            $bankDoc = $cdbClientBank->getDoc($bankId);

            return $bankDoc;
        } catch (Exception $e) {
            return null; // Graceful handling of non-existent documents
        }
    }
}
