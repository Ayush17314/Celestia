# Celestia project report

## Source pamphlet and branding

The supplied one-page A5 flyer is a print image embedded in a PDF. Its header pairs a white CELESTIA wordmark and institute name with a gold flight trail and aircraft on black. Its cream body and gold accents informed the website palette. The site uses the extracted header mark with the surrounding dark background removed. The favicon uses the aircraft cropped from the same mark.

The six positions, responsibility summaries, benefits, address, WhatsApp number, email and domain were checked against the flyer. The flyer calls for female candidates only. **The business owner and a qualified legal adviser should review that eligibility wording before publication.** No eligibility restriction based on gender appears on the careers page, and the form does not collect gender. The address is used for all six local roles as shown in the flyer. The same listed WhatsApp number serves the requested click-to-call link and should be confirmed on a phone before launch.

The informational copy describes Celestia's training focus without making claims about accreditations, placements, partnerships or results. The two website photos are illustrative and should be reviewed for brand fit before publication.

## Frontend and assets

The public page uses semantic HTML, CSS Grid and vanilla JavaScript. Google Fonts DM Sans and Playfair Display and the Lucide sprite are served locally. The hero uses responsive WebP assets and the training photo loads lazily. The layout respects reduced-motion preferences and includes section anchors, keyboard navigation, native modal focus containment and mobile form scrolling. Canonical metadata, Open Graph fields, a favicon, a sitemap and robots directives are included.

The modal opens after about four seconds on first entry in a browsing session. A session cookie suppresses further automatic openings across pages and tabs on the same site. All Apply Now buttons reopen it, and job cards select the corresponding role. The form submits URL-encoded data using Fetch and displays a reference only after receiving a successful response from the server.

### Image generation

Both photographs were generated with the built-in image tool and saved as optimised workspace assets.

- [airport-crew.webp](../public/assets/images/airport-crew.webp) and [airport-crew-mobile.webp](../public/assets/images/airport-crew-mobile.webp)

  > Photoreal editorial photograph for an Indian aviation and hospitality careers website hero, ultra-wide landscape 3:2 that can crop to 2.15:1. Upscale modern airport concourse at golden hour, glass facade framing a parked commercial passenger jet on the middle right tarmac. Two professional Indian cabin crew members in elegantly tailored charcoal uniforms with muted gold neck scarves, walking side by side toward the camera, candid warmth, positioned in the rightmost 42 percent, bodies visible from head to mid thigh with runway softly in the background. The left 50 percent is naturally shadowy uncluttered terminal interior that will be overlaid by large white text. Warm cognac and amber light, deep neutral black shadows, high quality luxury travel campaign, slight film grain, believable people and hands. No branding, no logos, no text, no watermark.

- [cabin-training.webp](../public/assets/images/cabin-training.webp)

  > Photoreal luxury editorial image for the About section of an Indian aviation and hospitality training institute website. In a realistic narrow-body aircraft cabin training setting, a poised Indian instructor in a neat black blazer and muted gold silk neck scarf shows two young adult trainees how to warmly welcome a guest, one trainee in a charcoal blazer and ivory shirt seen naturally from the side. Authentic candid expressions, polished professional training, friendly, softly lit cabin windows on the left with warm golden light and rows of neutral seats. Landscape 3:2 frame, people and window clearly visible in the center, muted warm cream and black tones, soft analog film grain. No signage, no text, no logos, no watermark.

## Backend and workbook

`src/bootstrap.php` loads environment configuration and shared PHP modules. `validation.php` owns the form schema and input checks. `ExcelManager.php` owns workbook reads, writes, status changes and exports. The backend accepts Indian mobile numbers with or without a country code and stores them in `+91` format. It lowercases email addresses. Within one opening, a matching mobile number or email is classified as a duplicate.

PhpSpreadsheet creates the `Applications` sheet on first successful submission. The serial is sequential and the application ID is randomly generated and checked for uniqueness against the workbook. The 17 columns follow the project brief. The last three columns contain the submission date, time and default Pending status. Dates and times use Asia/Kolkata. The sheet has styled headers, widths, filters and a frozen first row. [PhpSpreadsheet documentation](https://phpspreadsheet.readthedocs.io/en/master/)

Registration and status updates load and modify the workbook under an exclusive lock. A write stages the revised XLSX in private storage, flushes it, snapshots the prior version, then replaces the live workbook. Reads and full downloads take shared locks so they see a consistent file. Filtered exports contain only the matching rows from a read snapshot.

## Recruitment dashboard

The dashboard counts applications overall and by role, shows the newest records first, and supports search and filters for position, experience, date range and status. Individual application pages show candidate details and allow status updates. Download Workbook gives the complete XLSX. Export Filtered gives a separate XLSX for the current filter and includes all matching pages.

## Limitations and future work

Excel reads and rewrites the workbook as a whole. The application targets modest traffic on a single server. Large datasets increase memory use and lock contention. Staff should use the dashboard to change statuses and use downloaded workbooks for review. Local files, per-IP limits and one configured admin account are appropriate for this deployment shape. For a larger operation, consider moving to an applicant-tracking system or a transactional datastore with separate recruiter accounts, an audit trail and controlled retention. Excel exports can remain part of that workflow.

The form uses asynchronous JavaScript and a session cookie. Users without JavaScript can use the published contact details. Cookie blocking can prevent submission or popup suppression.

