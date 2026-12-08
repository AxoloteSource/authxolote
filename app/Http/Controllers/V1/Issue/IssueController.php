<?php

namespace App\Http\Controllers\V1\Issue;

use App\Data\Issue\IssueIndexData;
use App\Data\Issue\IssueShowData;
use App\Http\Controllers\Controller;
use App\Logics\Issue\IssueIndexLogic;
use App\Logics\Issue\IssueShowLogic;
use Illuminate\Http\JsonResponse;

/**
 * Configuration issues reported by the application.
 *
 * Issues are grouped by fingerprint: every repeated failure increments the
 * occurrences counter and refreshes the context of the last occurrence.
 *
 * @group Issues
 */
class IssueController extends Controller
{
    /**
     * List issues.
     *
     * Returns the recorded issues ordered by the latest occurrence by default.
     * Destinations are always masked; secrets and OTP codes are never stored.
     *
     * @authenticated
     *
     * @queryParam page int Page to retrieve. Example: 1
     * @queryParam limit int Number of records per page. Example: 15
     * @queryParam order string Sort direction. Allowed values: asc, desc. Example: desc
     * @queryParam order_by string Column used to sort the results. Allowed values: last_seen_at, occurrences, code, created_at. Example: occurrences
     * @queryParam search string Free text search applied to the issue code and message. Example: url_missing
     * @queryParam filters string optional JSON-encoded list of filters. Each item must contain "property", "value" and optionally "operator". Allowed properties: code, type, severity, last_seen_at, occurrences, created_at. Example: [{"property":"code","value":"messages.url_missing","operator":"="}]
     *
     * @response status=206 scenario="Paginated issues" {
     *   "current_page": 1,
     *   "data": [
     *     {
     *       "id": "0195f51e-4a37-7087-b5f7-57d001537ab6",
     *       "code": "messages.url_missing",
     *       "type": "configuration",
     *       "severity": "error",
     *       "message": "The messages service is not configured: AXMESSAGES_URL is missing",
     *       "occurrences": 3,
     *       "first_seen_at": "2026-12-07T10:00:00.000000Z",
     *       "last_seen_at": "2026-12-07T12:00:00.000000Z",
     *       "context": {
     *         "channel": "email",
     *         "purpose": "login",
     *         "driver": "messages",
     *
     *         "destination": "j***@example.com",
     *         "url_configured": false,
     *         "token_configured": true,
     *         "sdk_disabled": false,
     *         "template": "verify_email"
     *       },
     *       "created_at": "2026-12-07T10:00:00.000000Z"
     *     }
     *   ],
     *   "columns": []
     * }
     *
     * @response status=401 scenario="Unauthenticated" {
     *   "message": "Unauthenticated."
     * }
     * @response status=403 scenario="Missing permission" {
     *   "message": "You do not have permission to access this resource",
     *   "data": {
     *     "action": "auth.issues.index"
     *   }
     * }
     */
    public function index(IssueIndexData $data, IssueIndexLogic $logic): JsonResponse
    {
        return $logic->run($data);
    }

    /**
     * Show an issue.
     *
     * Returns the full context of the latest occurrence, the exception metadata
     * and the truncated trace (about 8 KB).
     *
     * @authenticated
     *
     * @urlParam id string required Identifier of the issue. Example: 0195f51e-4a37-7087-b5f7-57d001537ab6
     *
     * @response status=200 scenario="Issue detail" {
     *   "status": "OK",
     *   "message": null,
     *   "data": {
     *     "id": "0195f51e-4a37-7087-b5f7-57d001537ab6",
     *     "code": "messages.url_missing",
     *     "type": "configuration",
     *     "severity": "error",
     *     "message": "The messages service is not configured: AXMESSAGES_URL is missing",
     *     "occurrences": 3,
     *     "first_seen_at": "2026-12-07T10:00:00.000000Z",
     *     "last_seen_at": "2026-12-07T12:00:00.000000Z",
     *     "context": {
     *       "channel": "email",
     *       "purpose": "login",
     *       "driver": "messages",
     *
     *       "destination": "j***@example.com",
     *       "url_configured": false,
     *       "token_configured": true,
     *       "sdk_disabled": false,
     *       "template": "verify_email"
     *     },
     *     "exception": "App\\Exceptions\\Otp\\OtpConfigurationException",
     *     "file": "app/Delivery/MessagesOtpSender.php",
     *     "line": 88,
     *     "trace": "#0 app/Jobs/SendOtpJob.php(27): ...",
     *     "created_at": "2026-12-07T10:00:00.000000Z",
     *     "updated_at": "2026-12-07T12:00:00.000000Z"
     *   }
     * }
     *
     * @response status=401 scenario="Unauthenticated" {
     *   "message": "Unauthenticated."
     * }
     * @response status=403 scenario="Missing permission" {
     *   "message": "You do not have permission to access this resource",
     *   "data": {
     *     "action": "auth.issues.show"
     *   }
     * }
     * @response status=404 scenario="Issue not found" {
     *   "status": "error",
     *   "message": "Not Found",
     *   "data": null
     * }
     */
    public function show(IssueShowData $data, IssueShowLogic $logic): JsonResponse
    {
        return $logic->run($data);
    }
}
