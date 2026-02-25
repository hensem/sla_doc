# 📋 Channel Onboard API Documentation

> **Version**: 9.0  
> **Last Updated**: February 25, 2026, 12:30 PM  
> **Base URL**: `http://localhost:9553`

---

## 📋 Table of Contents

1. [Changes](#1-changes)
2. [POST /channelonboard/get_bulk_application_submission](#2-get-bulk-application-submission)
3. [POST /channelonboard/get_channel_application_list](#3-get-channel-application-list)
4. [POST /channelonboard/get_resubmit_list](#4-get-resubmit-list)
5. [GET /channelonboard/get_channel/{onboard_type}](#5-get-channel-list)
6. [GET /channelonboard/get_submission_data/{submission_id}](#6-export-submission-data)
7. [POST /channelonboard/export_table](#7-export-table-data)
8. [POST /channelonboard/export_response_data](#8-export-response-data)
9. [POST /channelonboard/add_to_resubmit](#9-add-to-resubmit)
10. [POST /channelonboard/cancel_resubmit](#10-cancel-resubmit)
11. [GET /channelonboard/get_sla_reminder_list/{channel}](#11-get-sla-reminder-list)
12. [GET /channelonboard/get_sla_reminder/{reminder_id}](#12-get-sla-reminder)
13. [POST /channelonboard/send_urgent_reminder](#13-send-urgent-reminder)
14. [POST /channelonboard/create_sla_reminder](#14-create-sla-reminder)
15. [POST /channelonboard/update_sla_reminder](#15-update-sla-reminder)
16. [POST /channelonboard/delete_sla_reminder](#16-delete-sla-reminder)
17. [Important Notes](#17-important-notes)

---

## 1. Changes

### Version 9.0 (February 25, 2026)

**New Features:**
- Added `POST /channelonboard/add_to_resubmit` endpoint for changing application status from Rejected to Resubmit
- Added `POST /channelonboard/cancel_resubmit` endpoint for changing application status from Resubmit to Rejected
- Added `POST /channelonboard/get_resubmit_list` endpoint for retrieving all applications with Resubmit status
- Support for bulk status updates with partial success handling

**Enhancements:**
- Returns detailed information about which applications were updated and which were not in expected status
- Uses HTTP 207 Multi-Status for partial success scenarios
- Resubmit list includes merchant and business information by joining with applications table
- All columns in resubmit list are filterable and sortable
- CSV export for submission data now uses first array keys as headers instead of external configuration file
- Removed `storage/csv_headers/submission_data.php` configuration file dependency

**Bug Fixes:**
- Fixed potential race condition in add_to_resubmit and cancel_resubmit by querying updatable IDs before update
- Added column whitelist validation in applyResubmitFilters for defense-in-depth SQL safety
- Fixed stale @param type hint in exportSubmissionData docblock
- Added nullable validation to filter.submission_status.* array elements in ExportTableRequest
- Added min/max cross-validation for range filters in ExportTableRequest to reject inverted ranges

---

### Version 8.0 (February 23, 2026)

**New Features:**
- Added CSV header configuration system for submission data export
- Headers are now stored in `storage/csv_headers/submission_data.php` and loaded dynamically based on channel
- Support for channel-specific CSV headers (MB2U_QRPay-Pull, MB2U_QRPay-Push)

**Enhancements:**
- Improved JSON decoding for submission data with HTML entity handling and quote unescaping
- CSV export now uses configured headers when available, omits headers when not configured for the channel
- Response data export now intelligently detects if data has associative keys and only writes headers when appropriate
- Better error messages for invalid submission data with detailed type information

**Bug Fixes:**
- Fixed validation for `export_response_data` endpoint to check correct database table and connection
- Fixed numeric array header issue in CSV export for both submission and response data
- Improved logging for validation errors with proper array serialization

---

### Version 7.0 (February 20, 2026)

**New Features:**
- Added `POST /channelonboard/export_response_data` endpoint for exporting channel response data as CSV
- Support for unserializing and exporting response data from the latest response for a submission

**Enhancements:**
- Automatic retrieval of the highest response_id for a given submission
- CSV export with proper handling of serialized PHP data and JSON content

---

### Version 6.0 (February 19, 2026)

**New Features:**
- Added `POST /channelonboard/export_table` endpoint for exporting filtered and sorted submission/application data as CSV
- Automatic session storage of filter and sort parameters for export functionality
- Support for exporting all records without pagination limits

**Enhancements:**
- Added `total_reply` and `total_application` range filters (min/max) for bulk submission endpoint
- Fixed channel sorting for bulk submission list
- Added throttling to export endpoints (60 requests/minute)

**Parameters:**
- Export table requires `table` parameter ("submission" or "application")
- Export table requires `onboard_type` parameter (currently only "manual" supported)

---

## 2. Get Bulk Application Submission

### `POST /channelonboard/get_bulk_application_submission`

**Description**:  
Retrieves bulk application submission data with support for filtering, sorting, and pagination. This endpoint is used to get an overview of all submission for a channel.

**Authentication**: ✅ Required (Bearer Token)

**Rate Limit**: 60 requests per minute

### Sample Request Params

```json
{
  "filter": {
    "channel": "MB2U_QRPay-Pull",
    "country": "MY",
    "submission_status": ["SUBMITTED", "PARTIALLY_REPLIED"],
    "submission_date": {
      "from": "2026-01-01",
      "to": "2026-01-31"
    },
    "submission_id": 495,
    "last_reply_date": {
      "from": "2026-01-15",
      "to": "2026-01-31"
    },
    "sla": {
      "min": 5,
      "max": 30
    },
    "total_reply": {
      "min": 1,
      "max": 10
    },
    "total_application": {
      "min": 5,
      "max": 50
    }
  },
  "order": {
    "by": "submission_date",
    "in": "desc"
  },
  "pagination": {
    "page_no": 1,
    "total_per_page": 20
  }
}
```

### Request Parameters

| Field | Type | Required | Description |
|-------|------|----------|-------------|
| `filter` | object | ❌ No | Filter criteria for submissions |
| `filter.channel` | string | ❌ No | Filter by channel code (e.g., "MB2U_QRPay-Pull") |
| `filter.country` | string | ❌ No | Filter by country code (e.g., "MY", "SG") |
| `filter.submission_status` | array | ❌ No | Filter by status: "SUBMITTED", "PARTIALLY_REPLIED", "REPLIED" |
| `filter.submission_date` | object | ❌ No | Date range filter with `from` and `to` dates |
| `filter.submission_date.from` | string | ❌ No | Start date (format: YYYY-MM-DD) |
| `filter.submission_date.to` | string | ❌ No | End date (format: YYYY-MM-DD) |
| `filter.submission_id` | integer | ❌ No | Filter by specific submission ID |
| `filter.last_reply_date` | object | ❌ No | Date range filter for last reply |
| `filter.last_reply_date.from` | string | ❌ No | Start date (format: YYYY-MM-DD) |
| `filter.last_reply_date.to` | string | ❌ No | End date (format: YYYY-MM-DD) |
| `filter.sla` | object | ❌ No | SLA range filter with `min` and `max` days |
| `filter.sla.min` | integer | ❌ No | Minimum SLA days (inclusive) |
| `filter.sla.max` | integer | ❌ No | Maximum SLA days (inclusive) |
| `filter.total_reply` | object | ❌ No | Total reply count range filter with `min` and `max` values |
| `filter.total_reply.min` | integer | ❌ No | Minimum reply count (inclusive) |
| `filter.total_reply.max` | integer | ❌ No | Maximum reply count (inclusive) |
| `filter.total_application` | object | ❌ No | Total application count range filter with `min` and `max` values |
| `filter.total_application.min` | integer | ❌ No | Minimum application count (inclusive) |
| `filter.total_application.max` | integer | ❌ No | Maximum application count (inclusive) |
| `order` | object | ❌ No | Sorting configuration (single column only) |
| `order.by` | string | ❌ No | Sort by field (see sortable columns) |
| `order.in` | string | ❌ No | Sort direction: "asc" or "desc" |
| `pagination` | object | ❌ No | Pagination settings |
| `pagination.page_no` | integer | ❌ No | Page number (default: 1, min: 1) |
| `pagination.total_per_page` | integer | ❌ No | Items per page (default: 20, max: 100) |

### Sortable Columns

- `submission_date` - Sort by submission date
- `last_reply_date` - Sort by last reply date
- `submission_id` - Sort by submission ID
- `submission_status` - Sort by submission status
- `channel` - Sort by channel code
- `country` - Sort by country
- `total_application` - Sort by total applications count
- `total_reply` - Sort by total replies count
- `sla` - Sort by SLA days

### Sample Success Response

```json
{
  "data": [
    {
      "submission_id": "495",
      "submission_date": "2026-02-10 10:30:00",
      "last_reply_date": null,
      "sla": "-",
      "total_reply": 0,
      "total_application": 5,
      "submission_status": "SUBMITTED",
      "channel": "MB2U_QRPay-Push",
      "country": "MY"
    },
    {
      "submission_id": "494",
      "submission_date": "2026-02-09 14:20:00",
      "last_reply_date": "2026-02-11 09:15:00",
      "sla": 2,
      "total_reply": 3,
      "total_application": 5,
      "submission_status": "PARTIALLY_REPLIED",
      "channel": "GrabPay_SG",
      "country": "SG"
    }
  ],
  "pagination": {
    "total": 45,
    "per_page": 20,
    "current_page": 1,
    "last_page": 3,
    "from": 1,
    "to": 20
  }
}
```

### Sample Error Response

```json
{
  "data": {
    "code": "ERROR",
    "message": "Filter not allowed for column invalid_column",
    "body": {}
  }
}
```

---

## 3. Get Channel Application List

### `POST /channelonboard/get_channel_application_list`

**Description**:  
Retrieves individual applications within a specific submission. This endpoint provides detailed information about each merchant application in a submission.

**Authentication**: ✅ Required (Bearer Token)

**Rate Limit**: 60 requests per minute

### Sample Request Params

```json
{
  "filter": {
    "submission_id": "495",
    "channel_status": "PENDING",
    "merchant_id": "M12345",
    "application_id": "APP001",
    "company_type": "Sdn Bhd",
    "onboard_date": {
      "from": "2026-01-01",
      "to": "2026-01-31"
    }
  },
  "order": {
    "by": "submission_date",
    "in": "asc"
  },
  "pagination": {
    "page_no": 1,
    "total_per_page": 15
  }
}
```

### Request Parameters

| Field | Type | Required | Description |
|-------|------|----------|-------------|
| `filter` | object | ❌ No | Filter criteria for applications |
| `filter.submission_id` | string | ❌ No | Filter by submission ID |
| `filter.channel_status` | string | ❌ No | Filter by channel status (e.g., "PENDING", "APPROVED", "REJECTED") |
| `filter.merchant_id` | string | ❌ No | Filter by specific merchant ID |
| `filter.application_id` | string | ❌ No | Filter by e-form application ID |
| `filter.company_type` | string | ❌ No | Filter by company type |
| `filter.onboard_date` | object | ❌ No | Date range filter for onboard date |
| `filter.onboard_date.from` | string | ❌ No | Start date (format: YYYY-MM-DD) |
| `filter.onboard_date.to` | string | ❌ No | End date (format: YYYY-MM-DD) |
| `order` | object | ❌ No | Sorting configuration (single column only) |
| `order.by` | string | ❌ No | Sort by field (see sortable columns) |
| `order.in` | string | ❌ No | Sort direction: "asc" or "desc" |
| `pagination` | object | ❌ No | Pagination settings |
| `pagination.page_no` | integer | ❌ No | Page number (default: 1) |
| `pagination.total_per_page` | integer | ❌ No | Items per page (default: 20, max: 100) |

### Sortable Columns

- `submission_id` - Sort by submission ID
- `application_id` - Sort by application ID
- `merchant_id` - Sort by merchant ID
- `channel_status` - Sort by channel status
- `parent_mid` - Sort by parent merchant ID
- `onboard_date` - Sort by onboard/import date
- `company_type` - Sort by company type

### Sample Success Response

```json
{
  "data": [
    {
      "submission_date": "2026-02-10 10:30:00",
      "last_reply_date": null,
      "sla": "-",
      "submission_id": "495",
      "application_id": "APP001",
      "channel_status": "PENDING",
      "parent_mid": null,
      "merchant_id": "MB2U123456789",
      "channel": "MB2U_QRPay-Push",
      "onboard_id": null,
      "onboard_date": "2026-02-10 11:00:00",
      "country": "MY",
      "company_type": "Sdn Bhd"
    },
    {
      "submission_date": "2026-02-10 10:30:00",
      "last_reply_date": "2026-02-11 14:00:00",
      "sla": 1,
      "submission_id": "495",
      "application_id": "APP002",
      "channel_status": "APPROVED",
      "parent_mid": "PARENT001",
      "merchant_id": "MB2U987654321",
      "channel": "MB2U_QRPay-Push",
      "onboard_id": null,
      "onboard_date": "2026-02-10 11:00:00",
      "country": "MY",
      "company_type": "Berhad"
    }
  ],
  "pagination": {
    "total": 5,
    "per_page": 15,
    "current_page": 1,
    "last_page": 1,
    "from": 1,
    "to": 5
  }
}
```

---

## 4. Get Resubmit List

### `POST /channelonboard/get_resubmit_list`

**Description**:  
Retrieves all applications with "Resubmit" status by joining channel_application with applications table. Returns merchant and business information with support for filtering, sorting, and pagination.

**Authentication**: ✅ Required (Bearer Token)

**Rate Limit**: 60 requests per minute

### Sample Request Params

```json
{
  "filter": {
    "brand_name": "ABC Trading",
    "business_type": "Retail",
    "company": "ABC Sdn Bhd",
    "merchantID": "MB2U123"
  },
  "order": {
    "by": "brand_name",
    "in": "asc"
  },
  "pagination": {
    "page_no": 1,
    "total_per_page": 20
  }
}
```

### Request Parameters

| Field | Type | Required | Description |
|-------|------|----------|-------------|
| `filter` | object | ❌ No | Filter criteria for resubmit applications |
| `filter.ca_id` | integer | ❌ No | Filter by channel application ID |
| `filter.brand_name` | string | ❌ No | Filter by merchant/brand name (searches both brand_name and DBA) |
| `filter.business_type` | string | ❌ No | Filter by business type |
| `filter.business_type_description` | string | ❌ No | Filter by business description |
| `filter.company` | string | ❌ No | Filter by company name |
| `filter.compRegNo` | string | ❌ No | Filter by business registration number |
| `filter.address` | string | ❌ No | Filter by business address |
| `filter.postcode` | string | ❌ No | Filter by postal code |
| `filter.state` | string | ❌ No | Filter by state |
| `filter.PIC` | string | ❌ No | Filter by merchant PIC full name |
| `filter.picMobile` | string | ❌ No | Filter by mobile number |
| `filter.picEmail` | string | ❌ No | Filter by email |
| `filter.mdr_charges` | string | ❌ No | Filter by MDR charges (currently not implemented) |
| `filter.mdr_changes` | string | ❌ No | Filter by MDR changes (currently not implemented) |
| `filter.merchantID` | string | ❌ No | Filter by merchant ID |
| `order` | object | ❌ No | Sorting configuration (single column only) |
| `order.by` | string | ❌ No | Sort by field (see sortable columns) |
| `order.in` | string | ❌ No | Sort direction: "asc" or "desc" |
| `pagination` | object | ❌ No | Pagination settings |
| `pagination.page_no` | integer | ❌ No | Page number (default: 1, min: 1) |
| `pagination.total_per_page` | integer | ❌ No | Items per page (default: 20, max: 100) |

### Sortable Columns

- `ca_id` - Sort by channel application ID
- `brand_name` - Sort by merchant/brand name
- `business_type` - Sort by business type
- `business_type_description` - Sort by business description
- `company` - Sort by company name
- `compRegNo` - Sort by business registration number
- `address` - Sort by business address
- `postcode` - Sort by postal code
- `state` - Sort by state
- `PIC` - Sort by merchant PIC full name
- `picMobile` - Sort by mobile number
- `picEmail` - Sort by email
- `mdr_charges` - Sort by MDR charges (currently empty)
- `mdr_changes` - Sort by MDR changes (currently empty)
- `merchantID` - Sort by merchant ID

### Sample Success Response

```json
{
  "data": [
    {
      "ca_id": 8,
      "brand_name": "ABC Trading",
      "business_type": "Retail",
      "business_type_description": "General retail store",
      "company": "ABC Trading Sdn Bhd",
      "compRegNo": "202301234567",
      "address": "123 Main Street",
      "postcode": "50000",
      "state": "Kuala Lumpur",
      "PIC": "John Doe",
      "picMobile": "+60123456789",
      "picEmail": "john@abc.com",
      "mdr_charges": "",
      "mdr_changes": "",
      "merchantID": "MB2U123456789"
    },
    {
      "brand_name": "XYZ Retail",
      "business_type": "Food & Beverage",
      "business_type_description": "Restaurant",
      "company": "XYZ Retail Sdn Bhd",
      "compRegNo": "202301234568",
      "address": "456 Second Street",
      "postcode": "50100",
      "state": "Selangor",
      "PIC": "Jane Smith",
      "picMobile": "+60129876543",
      "picEmail": "jane@xyz.com",
      "mdr_charges": "",
      "mdr_changes": "",
      "merchantID": "MB2U987654321"
    }
  ],
  "pagination": {
    "total": 25,
    "per_page": 20,
    "current_page": 1,
    "last_page": 2,
    "from": 1,
    "to": 20
  }
}
```

### Sample Error Response

```json
{
  "data": {
    "code": "ERROR",
    "message": "An error occurred while fetching resubmit list.",
    "body": {}
  }
}
```

### Notes

- Only returns applications with ob_status = "Resubmit"
- Joins channel_application with applications table using merchantID
- brand_name uses COALESCE(brand_name, DBA) to fallback to DBA if brand_name is empty
- mdr_charges and mdr_changes are currently empty strings (reserved for future use)
- All filters use LIKE matching for partial text search

---

## 5. Get Channel List

### `GET /channelonboard/get_channel/{onboard_type}`

**Description**:  
Retrieves a list of channels filtered by onboard type. This endpoint queries CouchDB to get all channels configured for a specific onboarding method.

**Authentication**: ✅ Required (Bearer Token)

### Path Parameters

| Parameter | Type | Required | Description |
|-----------|------|----------|-------------|
| `onboard_type` | string | ✅ Yes | Onboard type: "direct", "manual", or "api" |

### Sample URL

```
GET /channelonboard/get_channel/manual
```

### Sample Success Response

```json
{
  "data": {
    "code": "SUCCESS",
    "message": "Success.",
    "body": [
      {
        "id": "AMBANK-eBPG-PD",
        "title": "AMBANK-eBPG-PD"
      },
      {
        "id": "AXS",
        "title": "AXS"
      },
      {
        "id": "Atome",
        "title": "Atome"
      },
      {
        "id": "CIMB-eBPG",
        "title": "CIMB-eBPG"
      }
    ]
  }
}
```

### Sample Error Response

```json
{
  "data": {
    "code": "ERROR",
    "message": "onboard_type must be direct, manual or api",
    "body": {}
  }
}
```

---

## 6. Export Submission Data

### `GET /channelonboard/get_submission_data/{submission_id}`

**Description**:  
Exports submission application data as a CSV file download. This endpoint retrieves the detailed application data stored in the submission and converts it to a downloadable CSV format.

**Authentication**: ✅ Required (Bearer Token)

### Path Parameters

| Parameter | Type | Required | Description |
|-----------|------|----------|-------------|
| `submission_id` | string | ✅ Yes | Submission ID (e.g., "495") |

### Sample URL

```
GET /channelonboard/get_submission_data/495
```

### Sample Success Response

**Content-Type**: `text/csv`  
**Content-Disposition**: `attachment; filename="submission_495_20260212102030.csv"`

**CSV Content Example**:
```csv
merchant_name,merchant_id,submission_date,application_status,business_type
ABC Trading Sdn Bhd,MB2U123456789,2026-02-10,PENDING,Retail
XYZ Retail Sdn Bhd,MB2U987654321,2026-02-10,APPROVED,Food & Beverage
123 Commerce,MERCHANT003,2026-02-10,PENDING,E-commerce
```

### Sample Error Responses

**Submission Not Found (404)**:
```json
{
  "code": 404,
  "message": "Submission not found"
}
```

**No Submission Data Available (400)**:
```json
{
  "code": 400,
  "message": "No submission data available"
}
```

**Invalid Submission Data (400)**:
```json
{
  "code": 400,
  "message": "Invalid submission data"
}
```

---

## 7. Export Table Data

### `POST /channelonboard/export_table`

**Description**:  
Exports filtered and sorted data from either the bulk submission list or channel application list as a downloadable CSV file. This endpoint uses the filter and sort parameters from the last call to `get_bulk_application_submission` or `get_channel_application_list` stored in the session.

**Authentication**: ✅ Required (Bearer Token)

**Rate Limit**: 60 requests per minute

### Request Parameters

| Field | Type | Required | Description |
|-------|------|----------|-------------|
| `table` | string | ✅ Yes | Table to export: "submission" or "application" |
| `onboard_type` | string | ✅ Yes | Onboard type: "manual" (only "manual" is supported currently) |

### Sample Request

```json
{
  "table": "submission",
  "onboard_type": "manual"
}
```

### How It Works

1. Call `POST /channelonboard/get_bulk_application_submission` or `POST /channelonboard/get_channel_application_list` with your desired filters and sorting
2. The filter and sort parameters are automatically stored in the session
3. Call `POST /channelonboard/export_table` with `{"table": "submission"}` or `{"table": "application"}` to export all matching records as CSV

### Sample Success Response

**Content-Type**: `text/csv`  
**Content-Disposition**: `attachment; filename="submission_export_20260213150000.csv"`


**CSV Content Example (submission)**:
```csv
submission_id,submission_date,last_reply_date,sla,total_reply,total_application,submission_status,channel,country
495,2026-02-10 10:30:00,,"-",0,5,SUBMITTED,MB2U_QRPay-Push,MY
494,2026-02-09 14:20:00,2026-02-11 09:15:00,2,3,5,PARTIALLY_REPLIED,GrabPay_SG,SG
```

**CSV Content Example (application)**:
```csv
submission_date,last_reply_date,sla,submission_id,application_id,channel_status,parent_mid,merchant_id,channel,onboard_id,onboard_date,country,company_type
2026-02-10 10:30:00,,"-",495,APP001,PENDING,,MB2U123456789,MB2U_QRPay-Push,,2026-02-10 11:00:00,MY,Sdn Bhd
2026-02-10 10:30:00,2026-02-11 14:00:00,1,495,APP002,APPROVED,PARENT001,MB2U987654321,MB2U_QRPay-Push,,2026-02-10 11:00:00,MY,Berhad
```

### Sample Error Responses

**Invalid Table Parameter (400)**:
```json
{
  "data": {
    "code": "ERROR",
    "message": "Invalid table parameter. Must be \"submission\" or \"application\".",
    "body": {}
  }
}
```

**Invalid Onboard Type (400)**:
```json
{
  "data": {
    "code": "ERROR",
    "message": "Invalid onboard_type parameter. Must be \"manual\".",
    "body": {}
  }
}
```

**Server Error (500)**:
```json
{
  "data": {
    "code": "ERROR",
    "message": "An error occurred while exporting table data.",
    "body": {}
  }
}
```

### Notes

- Export includes ALL records matching the filter criteria (no pagination limit)
- Filter and sort state is stored per session, so each user has their own export context
- Returns CSV file directly for easy download and processing

---

## 8. Export Response Data

### `POST /channelonboard/export_response_data`

**Description**:  
Exports channel response data as a CSV file download. This endpoint retrieves the latest response data (highest response_id) for a given submission from the channel_application_response table, unserializes it, and converts it to a downloadable CSV format.

**Authentication**: ✅ Required (Bearer Token)

**Rate Limit**: 60 requests per minute

### Sample Request Params

```json
{
  "submission_id": 495
}
```

### Request Parameters

| Field | Type | Required | Description |
|-------|------|----------|-------------|
| `submission_id` | integer | ✅ Yes | Submission ID to export response data for |

### Sample Success Response

**Content-Type**: `text/csv`  
**Content-Disposition**: `attachment; filename="response_495_20260220150000.csv"`

**CSV Content Example**:
```csv
merchant_id,merchant_code,merchant_name,company_name,status,approval_date
1e6520fc-c189-4687-a34f-80a347d84f6f,W6,Razer_ONA_Batch Date_03092025 ecolaundry06,Eco Laundry Lounge Sdn Bhd,APPROVED,2026-02-15
b5966c78-d4ae-40c6-851e-6f41296859f0,D8,Razer_ONA_Batch Date_03092025 ecolaundry16,Eco Laundry Lounge Sdn Bhd,APPROVED,2026-02-15
d3c1637d-d696-4336-9acc-2cfc5047d354,W1,Razer_ONA_Batch Date_03092025 ecolaundry01,Eco Laundry Lounge Sdn Bhd,PENDING,
```

### Sample Error Responses

**Response Not Found (404)**:
```json
{
  "code": 404,
  "message": "Response not found"
}
```

**No Response Data Available (400)**:
```json
{
  "code": 400,
  "message": "No response data available"
}
```

**Invalid Response Data Format (400)**:
```json
{
  "code": 400,
  "message": "Invalid response data format"
}
```

**Invalid JSON in Response Data (400)**:
```json
{
  "code": 400,
  "message": "Invalid JSON in response data"
}
```

**Invalid Response Data Structure (400)**:
```json
{
  "code": 400,
  "message": "Invalid response data structure"
}
```

### Notes

- Automatically retrieves the latest response (highest response_id) for the submission
- Handles multiple serialization formats:
  - **Single PHP serialization**: Data serialized once with `serialize()`
  - **Double PHP serialization**: Data serialized twice (serialized string is serialized again)
  - **Direct JSON**: Data stored as JSON without serialization
  - **PHP serialization containing JSON**: Serialized string that contains JSON data
- Returns CSV file directly for easy download and processing

---

## 9. Add to Resubmit

### `POST /channelonboard/add_to_resubmit`

**Description**:  
Changes the status of one or more applications from "Rejected" to "Resubmit". If some applications are not in "Rejected" status, they will be skipped and reported in the response.

**Authentication**: ✅ Required (Bearer Token)

**Rate Limit**: 60 requests per minute

### Sample Request Params

```json
{
  "ca_id": [123, 456, 789]
}
```

### Request Parameters

| Field | Type | Required | Description |
|-------|------|----------|-------------|
| `ca_id` | array | ✅ Yes | Array of channel application IDs (ca_id) to update |
| `ca_id.*` | integer | ✅ Yes | Each ca_id must be a positive integer |

### Sample Success Response (All Updated)

```json
{
  "data": {
    "code": "SUCCESS",
    "message": "All applications updated to Resubmit status",
    "body": {
      "updated": [123, 456, 789]
    }
  }
}
```

### Sample Partial Success Response (Some Not Rejected)

**HTTP Status**: 207 Multi-Status

```json
{
  "data": {
    "code": "ERROR",
    "message": "Some applications were not in Rejected status",
    "body": {
      "updated": [123, 789],
      "not_updated": [456]
    }
  }
}
```

### Sample Error Responses

**No Applications Found (404)**:
```json
{
  "data": {
    "code": "ERROR",
    "message": "No applications found",
    "body": {}
  }
}
```

**Validation Error (422)**:
```json
{
  "data": {
    "code": "ERROR",
    "message": "The ca_id parameter is required.",
    "body": {
      "ca_id": [
        "The ca_id parameter is required."
      ]
    }
  }
}
```

**Server Error (500)**:
```json
{
  "data": {
    "code": "ERROR",
    "message": "An error occurred while updating applications.",
    "body": {}
  }
}
```

### Notes

- Only applications with status "Rejected" will be updated to "Resubmit"
- Applications with other statuses will be skipped and listed in `not_updated` array
- Returns HTTP 207 Multi-Status when some applications cannot be updated
- All updates are performed in a single database transaction

---

## 10. Cancel Resubmit

### `POST /channelonboard/cancel_resubmit`

**Description**:  
Changes the status of one or more applications from "Resubmit" to "Rejected". If some applications are not in "Resubmit" status, they will be skipped and reported in the response.

**Authentication**: ✅ Required (Bearer Token)

**Rate Limit**: 60 requests per minute

### Sample Request Params

```json
{
  "ca_id": [123, 456, 789]
}
```

### Request Parameters

| Field | Type | Required | Description |
|-------|------|----------|-------------|
| `ca_id` | array | ✅ Yes | Array of channel application IDs (ca_id) to update |
| `ca_id.*` | integer | ✅ Yes | Each ca_id must be a positive integer |

### Sample Success Response (All Updated)

```json
{
  "data": {
    "code": "SUCCESS",
    "message": "All applications updated to Rejected status",
    "body": {
      "updated": [123, 456, 789]
    }
  }
}
```

### Sample Partial Success Response (Some Not Resubmit)

**HTTP Status**: 207 Multi-Status

```json
{
  "data": {
    "code": "ERROR",
    "message": "Some applications were not in Resubmit status",
    "body": {
      "updated": [123, 789],
      "not_updated": [456]
    }
  }
}
```

### Sample Error Responses

**No Applications Found (404)**:
```json
{
  "data": {
    "code": "ERROR",
    "message": "No applications found",
    "body": {}
  }
}
```

**Validation Error (422)**:
```json
{
  "data": {
    "code": "ERROR",
    "message": "The ca_id parameter is required.",
    "body": {
      "ca_id": [
        "The ca_id parameter is required."
      ]
    }
  }
}
```

**Server Error (500)**:
```json
{
  "data": {
    "code": "ERROR",
    "message": "An error occurred while updating applications.",
    "body": {}
  }
}
```

### Notes

- Only applications with status "Resubmit" will be updated to "Rejected"
- Applications with other statuses will be skipped and listed in `not_updated` array
- Returns HTTP 207 Multi-Status when some applications cannot be updated
- All updates are performed in a single database transaction

---

## 11. Get SLA Reminder List

### `GET /channelonboard/get_sla_reminder_list/{channel}`

**Description**:  
Retrieves the complete SLA configuration for a specific channel including the SLA breach threshold, SLA PIC (person in charge) emails, and all configured reminders.

**Authentication**: ✅ Required (Bearer Token)

### Path Parameters

| Parameter | Type | Required | Description |
|-----------|------|----------|-------------|
| `channel` | string | ✅ Yes | Channel code (e.g., "MB2U_QRPay-Push") |

### Sample URL

```
GET /channelonboard/get_sla_reminder_list/MB2U_QRPay-Push
```

### Sample Success Response

```json
{
  "data": {
    "code": "SUCCESS",
    "message": "Success.",
    "body": {
      "channel": "MB2U_QRPay-Push",
      "channel_sla": 5,
      "sla_pic": "sla-pic@example.com,team-lead@example.com",
      "reminders": [
        {
          "reminder_id": 1,
          "type": "cron",
          "reminder_days": 3,
          "title": "First Reminder"
        },
        {
          "reminder_id": 2,
          "type": "cron",
          "reminder_days": 5,
          "title": "Second Reminder"
        },
        {
          "reminder_id": 3,
          "type": "manual",
          "reminder_days": 0,
          "title": "Urgent Manual Reminder"
        }
      ]
    }
  }
}
```

### Sample Error Response

```json
{
  "data": {
    "code": "ERROR",
    "message": "channel not found",
    "body": {}
  }
}
```

---

## 12. Get SLA Reminder

### `GET /channelonboard/get_sla_reminder/{reminder_id}`

**Description**:  
Retrieves the complete details of a specific reminder including the email subject and body templates.

**Authentication**: ✅ Required (Bearer Token)

### Path Parameters

| Parameter | Type | Required | Description |
|-----------|------|----------|-------------|
| `reminder_id` | integer | ✅ Yes | Unique reminder identifier |

### Sample URL

```
GET /channelonboard/get_sla_reminder/123
```

### Sample Success Response

```json
{
  "data": {
    "code": "SUCCESS",
    "message": "Success.",
    "body": {
      "reminder_id": 123,
      "channel": "MB2U_QRPay-Push",
      "type": "cron",
      "reminder_days": 3,
      "title": "First Reminder",
      "subject": "Action Required: Application Pending Review",
      "body": "Dear Team,\n\nSubmission <%submission_id%> has been pending for <%sla%> days.\n\nPlease review the applications and take necessary action.\n\nBest regards,\nAdmin Team"
    }
  }
}
```

### Sample Error Response

```json
{
  "data": {
    "code": "ERROR",
    "message": "Reminder not found",
    "body": {}
  }
}
```

---

## 13. Send Urgent Reminder

### `POST /channelonboard/send_urgent_reminder`

**Description**:  
Manually triggers an urgent reminder email for a specific submission. This endpoint sends emails to all SLA PICs configured for the channel.

**Authentication**: ✅ Required (Bearer Token)

**Rate Limit**: 60 requests per minute

### Sample Request Params

```json
{
  "submission_id": 495
}
```

### Request Parameters

| Field | Type | Required | Description |
|-------|------|----------|-------------|
| `submission_id` | integer | ✅ Yes | Submission ID to send reminder for |

### Sample Success Response

```json
{
  "data": {
    "code": "SUCCESS",
    "message": "Email sent successfully",
    "body": {
      "submission_id": "495",
      "channel": "MB2U_QRPay-Push",
      "recipients": [
        "songyuen.lau@fiuu.com",
        "kamal.sulong@fiuu.com",
        "minghau.intern@fiuu.com"
      ]
    }
  }
}
```

### Sample Error Responses

**Submission Not Found (404)**:
```json
{
  "data": {
    "code": "ERROR",
    "message": "No submission found for submission_id 527",
    "body": {}
  }
}
```

**No Application Found (404)**:
```json
{
  "data": {
    "code": "ERROR",
    "message": "No application found for submission_id 527",
    "body": {}
  }
}
```

**Submission ID Required (400)**:
```json
{
  "data": {
    "code": "ERROR",
    "message": "submission_id parameter is required",
    "body": {}
  }
}
```

**No SLA PIC Found (400)**:
```json
{
  "data": {
    "code": "ERROR",
    "message": "No SLA_PIC found for channel 'MB2U_QRPay-Push'",
    "body": {}
  }
}
```

---

## 14. Create SLA Reminder

### `POST /channelonboard/create_sla_reminder`

**Description**:  
Creates a new reminder configuration for a channel. The reminder can be either "cron" (automatically triggered at specified days) or "manual" (manually triggered). Only ONE active manual reminder is allowed per channel.

**Authentication**: ✅ Required (Bearer Token)

### Sample Request Params

```json
{
  "channel": "MB2U_QRPay-Push",
  "type": "cron",
  "reminder_days": 3,
  "title": "First Reminder",
  "subject": "Action Required: Application Pending Review",
  "body": "Dear Team,\n\nSubmission <%submission_id%> has been pending for <%sla%> days.\n\nPlease review the applications and take necessary action.\n\nBest regards,\nAdmin Team"
}
```

### Request Parameters

| Field | Type | Required | Description |
|-------|------|----------|-------------|
| `channel` | string | ✅ Yes | Channel code (must exist in CouchDB with onboard_type='manual') |
| `type` | enum | ✅ Yes | Reminder type: "cron" or "manual" |
| `reminder_days` | integer | ✅ Yes | Days after submission to trigger reminder (must be > 0 for cron, ignored for manual) |
| `title` | string | ✅ Yes | Reminder title (max 255 characters) |
| `subject` | string | ✅ Yes | Email subject line (max 255 characters) |
| `body` | string | ✅ Yes | Email body template with variable support |

### Sample Success Response

```json
{
  "data": {
    "code": "SUCCESS",
    "message": "Success.",
    "body": {
      "reminder_id": 123
    }
  }
}
```

### Sample Error Responses

**Manual Reminder Already Exists (400)**:
```json
{
  "data": {
    "code": "ERROR",
    "message": "only 1 reminder of type manual is allow for each channel",
    "body": {}
  }
}
```

**Channel Not Found (400)**:
```json
{
  "data": {
    "code": "ERROR",
    "message": "channel not found in CouchDB",
    "body": {}
  }
}
```

**Wrong Onboard Type (400)**:
```json
{
  "data": {
    "code": "ERROR",
    "message": "channel must have onboard_type = manual",
    "body": {}
  }
}
```

---

## 15. Update SLA Reminder

### `POST /channelonboard/update_sla_reminder`

**Description**:  
Updates an existing reminder configuration. Cannot change to "manual" type if channel already has an active manual reminder.

**Authentication**: ✅ Required (Bearer Token)

### Sample Request Params

```json
{
  "reminder_id": 123,
  "type": "cron",
  "reminder_days": 5,
  "title": "Updated Reminder Title",
  "subject": "Updated: Application Pending Review",
  "body": "Updated email body content with <%submission_id%> and <%sla%> variables"
}
```

### Request Parameters

| Field | Type | Required | Description |
|-------|------|----------|-------------|
| `reminder_id` | integer | ✅ Yes | ID of the reminder to update |
| `type` | enum | ✅ Yes | Reminder type: "cron" or "manual" |
| `reminder_days` | integer | ✅ Yes | Days after submission (ignored for manual type, auto-set to 0) |
| `title` | string | ✅ Yes | Updated reminder title |
| `subject` | string | ✅ Yes | Updated email subject |
| `body` | string | ✅ Yes | Updated email body template |

### Sample Success Response

```json
{
  "data": {
    "code": "SUCCESS",
    "message": "Success.",
    "body": {
      "reminder_id": 123
    }
  }
}
```

### Sample Error Responses

**Manual Reminder Exists (400)**:
```json
{
  "data": {
    "code": "ERROR",
    "message": "Manual reminder for channel MB2U_QRPay-Push already exists",
    "body": {}
  }
}
```

**Reminder Not Found (404)**:
```json
{
  "data": {
    "code": "ERROR",
    "message": "Reminder not found",
    "body": {}
  }
}
```

---

## 16. Delete SLA Reminder

### `POST /channelonboard/delete_sla_reminder`

**Description**:  
Soft deletes a reminder configuration by setting its status to "deleted". The record remains in the database but won't be processed.

**Authentication**: ✅ Required (Bearer Token)

### Sample Request Params

```json
{
  "reminder_id": 123
}
```

### Request Parameters

| Field | Type | Required | Description |
|-------|------|----------|-------------|
| `reminder_id` | integer | ✅ Yes | ID of the reminder to delete |

### Sample Success Response

```json
{
  "data": {
    "code": "SUCCESS",
    "message": "Success.",
    "body": {
      "reminder_id": 123
    }
  }
}
```

### Sample Error Responses

**Already Deleted (400)**:
```json
{
  "data": {
    "code": "ERROR",
    "message": "Channel already deleted",
    "body": {}
  }
}
```

**Not Found (404)**:
```json
{
  "data": {
    "code": "ERROR",
    "message": "No records found to delete",
    "body": {}
  }
}
```

---

## 17. Important Notes

### Email Template Variables

Email templates support the following placeholder variables:

| Variable | Description |
|----------|-------------|
| `<%submission_id%>` | Replaced with the actual submission ID |
| `<%sla%>` | Replaced with the SLA days count |

### Reminder Types

| Type | Description | Reminder Days | Limit per Channel |
|------|-------------|---------------|-------------------|
| `cron` | Automated reminders triggered at scheduled intervals | Any positive integer (1, 3, 5, etc.) | Unlimited |
| `manual` | Manually triggered urgent reminders | Always 0 | Only 1 active per channel |

### Submission Status Values

| Status | Description |
|--------|-------------|
| `SUBMITTED` | New submission, no replies yet |
| `PARTIALLY_REPLIED` | Some applications have been replied to |
| `REPLIED` | All applications have been replied to |

### Channel Status Values

| Status | Description |
|--------|-------------|
| `PENDING` | Awaiting review/processing |
| `APPROVED` | Application approved |
| `REJECTED` | Application rejected |

### Application Status Values

| Status | Description |
|--------|-------------|
| `Submitted` | Application submitted to channel |
| `Bank_Processing` | Application being processed by bank/channel |
| `Onboarded` | Application successfully onboarded |
| `Rejected` | Application rejected by channel |
| `Resubmit` | Application marked for resubmission |

---

## 🔐 Authentication

All endpoints require JWT Bearer Token authentication.

**Header**:
```
Authorization: Bearer <your_jwt_token>
Content-Type: application/json
```

---

## 📊 Database Schema Reference

### `channel_application` Table

| Field | Type | Description |
|-------|------|-------------|
| `ca_id` | bigint unsigned | Primary key, auto-increment |
| `submission_id` | bigint | Foreign key to channel_application_submission |
| `eform_appid` | varchar(255) | E-form application ID |
| `merchantID` | varchar(255) | Merchant ID |
| `channel` | varchar(255) | Channel code |
| `country` | varchar(10) | Country code |
| `import_date` | datetime | Date imported |
| `ob_status` | enum | ENUM('Submitted', 'Bank_Processing', 'Onboarded', 'Rejected', 'Resubmit') |

### `channel_application_submission` Table

| Field | Type | Description |
|-------|------|-------------|
| `submission_id` | bigint | Primary key, unique submission ID |
| `channel` | varchar(255) | Channel code |
| `country` | varchar(10) | Country code |
| `total_application` | int | Total applications in submission |
| `total_reply` | int | Total replies received |
| `submission_app_data` | mediumtext | JSON encoded application data |
| `submission_date` | datetime | Date of submission |
| `last_reply_date` | datetime | Date of last reply |
| `submission_status` | varchar(50) | Submission status |

### `channel_reminders` Table

| Field | Type | Description |
|-------|------|-------------|
| `reminder_id` | bigint unsigned | Primary key, auto-increment |
| `channel` | varchar(255) | Channel code |
| `type` | enum | 'cron' or 'manual' |
| `reminder_days` | int unsigned | Days after submission |
| `title` | varchar(255) | Reminder title |
| `subject` | varchar(255) | Email subject |
| `body` | mediumtext | Email body template |
| `status` | enum | 'active' or 'deleted' |
| `modified_by` | varchar(255) | Last modifier email |
| `created_at` | timestamp | Creation timestamp |
| `updated_at` | timestamp | Update timestamp |

---

## 🚀 Example Usage

### cURL Examples

#### Get Bulk Application Submission

```bash
curl -X POST http://localhost:9553/channelonboard/get_bulk_application_submission \
  -H "Authorization: Bearer YOUR_TOKEN" \
  -H "Content-Type: application/json" \
  -d '{
    "filter": {
      "channel": "MB2U_QRPay-Push"
    },
    "pagination": {
      "page_no": 1,
      "total_per_page": 10
    }
  }'
```

#### Get Channel SLA Configuration

```bash
curl -X GET http://localhost:9553/channelonboard/get_sla_reminder_list/MB2U_QRPay-Push \
  -H "Authorization: Bearer YOUR_TOKEN"
```

#### Create New SLA Reminder

```bash
curl -X POST http://localhost:9553/channelonboard/create_sla_reminder \
  -H "Authorization: Bearer YOUR_TOKEN" \
  -H "Content-Type: application/json" \
  -d '{
    "channel": "GrabPay_SG",
    "type": "cron",
    "reminder_days": 5,
    "title": "Second Reminder",
    "subject": "Follow-up: Application Still Pending",
    "body": "Submission <%submission_id%> has been pending for <%sla%> days."
  }'
```

#### Send Urgent Reminder

```bash
curl -X POST http://localhost:9553/channelonboard/send_urgent_reminder \
  -H "Authorization: Bearer YOUR_TOKEN" \
  -H "Content-Type: application/json" \
  -d '{
    "submission_id": 495
  }'
```

#### Export Submission Data

```bash
curl -X GET http://localhost:9553/channelonboard/get_submission_data/495 \
  -H "Authorization: Bearer YOUR_TOKEN" \
  -o submission_495.csv
```

---

## ⚠️ Testing Notes

- Test emails are configured in `storage/email_template/channel_emails_for_testing.php`
- Look for `FIXME: Comment this when move to Production` comments in code
- Testing notice is prepended to emails showing real recipient addresses
- Use valid JWT tokens from the authentication endpoint

---

**End of Documentation**
