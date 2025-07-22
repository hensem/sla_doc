<?php

namespace App\Services;

use Exception;
use PHPOnCouch\Exceptions\CouchException;

class PaymentSettingCdbService
{
    protected $clientObj;

    public function __construct()
    {
        // $this->clientObj = new CouchdbService()->useDatabase(config('services.cdb_master.database_payment_settings'));
    }

    // public function fetchPaymentSetting($merchantID)
    // {
    //     try {
    //         $doc = $this->clientObj->getDocument($merchantID);
    //     } catch (CouchException $e) {
    //         throw new Exception('Error querying CouchDB: '.$e->getMessage());
    //     }

    //     return $doc;
    // }
}
