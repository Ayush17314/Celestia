# Registration API

## Request

Send `POST /api/register.php` with `Content-Type: application/x-www-form-urlencoded`. Load the careers page first to receive the session cookie and form token. Send both with the request. The maximum request body size is 16 KiB.

| Field | Required | Constraints |
| --- | --- | --- |
| `csrf` | Yes | Token from the careers form, paired with its session cookie |
| `name` | Yes | Up to 100 characters |
| `mobile` | Yes | 10-digit Indian mobile number starting with 6–9, optionally prefixed with +91, 91 or 0 |
| `email` | Yes | Valid email address, up to 254 characters |
| `city`, `state` | Yes | Up to 100 characters each |
| `qualification` | Yes | Up to 150 characters |
| `position` | Yes | Exact opening title from the positions list |
| `experience` | Yes | Exact experience label from the form |
| `organisation` | No | Up to 160 characters |
| `salary` | No | Up to 80 characters |
| `information` | No | Up to 1,500 characters |
| `consent` | Yes | Literal value `yes` |
| `website` | No | Spam trap, leave blank |

Allowed position values are `Counsellor`, `Receptionist`, `English Educator`, `Aviation / Cabin Crew Trainer`, `Beautician / Personal Grooming Trainer` and `Sales Executive`. Allowed experience values are `Fresher`, `Less than 1 year`, `1–2 years`, `2–5 years` and `More than 5 years`.

## Responses

The API returns JSON and disables caching. HTTP 201 indicates the workbook update completed. A synthetic example is shown below.

```json
{
  "message": "Thank you for applying to Celestia! Your application has been received successfully. Our recruitment team will contact shortlisted candidates.",
  "applicationId": "CEL-1A2B3C4D5E6F"
}
```

| Status | Meaning |
| --- | --- |
| 403 | Session or CSRF token invalid. Reload the form before retrying. |
| 405 | Method other than POST |
| 409 | A matching phone or email already exists for this position |
| 413 | Request body too large |
| 415 | Unsupported request content type |
| 422 | Invalid fields or filled honeypot |
| 429 | Rate limit reached. Retry after the interval in the response header. |
| 503 | Service or private storage is temporarily unavailable |

Validation responses include an `errors` object keyed by field name alongside the summary `message`. Other errors return a human-readable message without submitted information or internal details. A network timeout can occur after a successful save. Retrying the same application is protected by the workbook duplicate check.

## Admin endpoints

The dashboard is served as HTML. Candidate views require a signed-in admin session. Status updates, filter changes, downloads and logout accept POST and require a CSRF token. Admin requests do not use the public registration API.

