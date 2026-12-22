# Security and privacy

## Implemented controls

- **Server-side validation.** Required fields, strict option lists, email and mobile formats, UTF-8 and control-character checks, field and payload length limits and explicit consent. The form does not collect government identifiers, bank details or gender.
- **Request integrity.** CSRF tokens are backed by PHP sessions and compared with `hash_equals`. Login, registration and authenticated POST actions check the token. The submission form also uses the honeypot, per-IP limits and an in-flight submission guard.
- **Authentication.** Configuration lives in server environment variables or the private `.env`. Password verification uses PHP's password-hashing functions. Admin login regenerates the session ID. The separate admin session expires after 30 minutes of inactivity or eight hours from signin. Logout clears the server session and cookie. Credential changes invalidate earlier sessions.
- **Cookies and response headers.** PHP sessions use strict mode, cookie-only IDs, HttpOnly and SameSite. HTTPS enables the Secure flag. Production mode requires an HTTPS canonical URL and adds HSTS. CSP restricts active content to local resources. Responses block framing and MIME sniffing and send a restrictive referrer policy. Admin responses also disallow caching and indexing. [PHP session security](https://www.php.net/manual/en/session.security.ini.php)
- **Candidate data.** Server-side HTML rendering escapes text and client JavaScript inserts messages using text nodes. All candidate spreadsheet values use explicit string cells, including those beginning with formula characters. The mobile number is text, preserving the country prefix. Filters containing candidate search terms use POST and are held in the admin session.
- **Private filesystem.** The document root must be `public/`. The app checks that private storage resolves outside it. A separate lock coordinates submissions, downloads and status updates. A staged XLSX and previous-workbook backup protect the live workbook during updates. Windows folder ACLs must independently restrict the PHP and staff accounts that need access.
- **Rate limits.** Registration permits 12 attempts per IP per 10 minutes and admin login permits eight per IP per 15 minutes. The counters use the server's remote address and discard expired entries as a shard is revisited. No client-supplied forwarded IP addresses are trusted. Behind a reverse proxy, use a host-configured trusted remote-address mechanism so all visitors do not share the proxy's quota.
- **Error handling.** Browser errors are generic and application logs record technical event names and exception types only. PHP error display is disabled. Configure the runtime's own error log outside the served tree. Download routes build the response after authorization and before writing XLSX bytes.

## Owner decisions before deployment

Approve and document the candidate retention period, backup retention policy, retention for technical and session data, candidate access and deletion process, who may use the shared dashboard account, and how downloaded workbooks are handled. The current code rotates ten previous workbook revisions and does not automatically remove applicants. Daily technical logs are kept until the operator applies the approved schedule. Update the public privacy notice once decisions are made.

The supplied hiring pamphlet says “For Female Candidates Only.” Have the owner and a qualified legal adviser review the wording and hiring process before publication. The website does not publish that criterion or collect gender, and the application backend does not enforce it.

## Operational boundaries

Run on a single server with dependable file locking and persistent private storage. Only the application and maintenance operators should write the workbook or backups. Operational access and changes to sensitive candidate material should follow the owner's approved policy. Composer audit checks published advisories at the time it runs. Review future updates against the maintained dependency lockfile.

