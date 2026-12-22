# Testing report

Tested on Windows on 22 December 2026 with PHP 8.6.1, PhpSpreadsheet 5.13.0 and Composer 2.11.4. The site was served on loopback. The automated suite used two independent PHP server processes with an isolated synthetic workbook and randomly generated test admin credentials.

## Results

| Area | Result | Coverage |
| --- | --- | --- |
| Registration dialog | Pass | Automatic opening, suppression on reload and in a second tab, responsive form scrolling, closing with Escape and the close button, manual reopening, focus restoration and job-card preselection |
| Frontend validation | Pass | Required fields, invalid phone and email, and asynchronous registration with a server-generated reference |
| Registration API | Pass | Request method and content type, body size, CSRF, required fields, consent, position, phone and email validation, honeypot and rate limiting |
| Multiple and concurrent registrations | Pass | Six concurrent requests across two PHP server processes, with four distinct candidates and two requests for the same candidate and position. Exactly one of the duplicate pair succeeded. The same contact details could be submitted for a different position. |
| Workbook persistence | Pass | All 17 columns, unique references, sequential serials, Asia/Kolkata timestamps, Pending status, filters and frozen header |
| Formula-like input | Pass | An organisation value of `=1+1` remained literal text in the full and filtered Excel files |
| Backup and write failure | Pass | Previous revisions saved under private storage. A read-only live workbook returned a generic 503 with no application reference and matched the previous bytes. Restoring write permissions allowed retry. |
| Admin | Pass | Bad and good credentials, protected pages, CSRF on updates and exports, role totals, candidate details, escaped display, status change, search, position/experience/status/date filtering, both XLSX downloads, logout and subsequent access denial |
| Private routes | Pass | Requests for the workbook, `.env`, application source and Composer files returned 404 from the local web root |
| Contact and privacy | Pass | Checked the call, WhatsApp, email, website, Google Maps and privacy links in the browser |
| Browser and responsive layout | Pass | Chrome 159 at 320, 375, 768, 1024, 1440 and 1920 px. Edge 159 at 375 and 1440 px. Firefox 162 at 320, 768 and 1440 px. Confirmed no horizontal page overflow and reachable registration controls. |
| Microsoft Excel | Pass | Excel 16.0 opened the full exported workbook read-only. The native check confirmed all dimensions, the correct mobile value and status, literal formula text, autofilters and frozen headers. |
| Source and dependencies | Pass | PHP and JavaScript syntax checks passed. Composer platform requirements were satisfied and the install audit reported no known security advisories. |

The initial live test found a slow first write caused by styling a whole Excel column. Wrapping is now applied to each populated cell. The test also found that PHP's local server routed unknown paths to the home page. The public entry point now returns a 404 for those requests.

## Screenshots

| Layout | Careers page | Registration |
| --- | --- | --- |
| Desktop | [1440 px page](screenshots/desktop.png) | [Desktop popup](screenshots/desktop-registration.png) |
| Mobile | [375 px page](screenshots/mobile.png) | [Mobile popup](screenshots/mobile-registration.png) |

## Reproduce

The [installation guide](INSTALLATION_GUIDE.md) lists test dependencies. Run the suite and optionally save a synthetic copy for Microsoft Excel verification.

```powershell
New-Item -ItemType Directory -Force .local | Out-Null
python tests/smoke.py --firefox --screenshots docs/screenshots --excel-copy .local/excel-verification.xlsx
.\tests\verify-excel.ps1 -Workbook .local\excel-verification.xlsx
```

The test suite removes its temporary storage on exit. Leave the workbook copy flag off for a routine test run. The default production storage contains no test applications.

## Deployment checks still outstanding

XAMPP Apache, the target shared host and its TLS configuration still need a staging check. The automated browser runs used desktop browser engines with emulated viewport sizes. Physical phone and Safari checks remain outstanding. Contact verification covered URLs and protocol handlers. Call connection, WhatsApp account reachability, email delivery and the field map pin remain live operational checks.

