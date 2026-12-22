"""Exercise the live PHP site with disposable data. Requires Playwright and openpyxl."""
from concurrent.futures import ThreadPoolExecutor
from contextlib import contextmanager
from datetime import datetime, timedelta, timezone
from io import BytesIO
from pathlib import Path
from tempfile import TemporaryDirectory
from urllib.request import urlopen
import argparse
import os
import secrets
import socket
import stat
import subprocess
import time

from openpyxl import load_workbook
from playwright.sync_api import expect, sync_playwright


ROOT = Path(__file__).resolve().parents[1]
POSITIONS = ["Counsellor", "Receptionist", "English Educator"]
USERNAME = "synthetic-admin"


def free_port():
    with socket.socket() as server:
        server.bind(("127.0.0.1", 0))
        return server.getsockname()[1]


@contextmanager
def server(php, storage, password_hash, name):
    port = free_port()
    origin = f"http://127.0.0.1:{port}"
    settings = {
        **os.environ,
        "CELESTIA_ENV": "local",
        "CELESTIA_BASE_URL": origin,
        "CELESTIA_STORAGE": str(storage),
        "CELESTIA_ADMIN_USERNAME": USERNAME,
        "CELESTIA_ADMIN_PASSWORD_HASH": password_hash,
    }
    with (storage / f"{name}.log").open("w", encoding="utf-8") as log:
        process = subprocess.Popen(
            [php, "-S", f"127.0.0.1:{port}", "-t", str(ROOT / "public")],
            cwd=ROOT, env=settings, stdout=log, stderr=log,
        )
        try:
            for _ in range(100):
                try:
                    with urlopen(origin, timeout=0.4) as response:
                        assert response.status == 200
                    break
                except OSError:
                    if process.poll() is not None:
                        raise RuntimeError("PHP server exited before serving requests.")
                    time.sleep(0.07)
            else:
                raise RuntimeError("PHP server did not respond.")
            yield origin
        finally:
            process.terminate()
            process.wait(timeout=10)


def candidate(number=0, position=POSITIONS[0]):
    return {
        "name": f"Synthetic Candidate {number}",
        "mobile": f"911010{1000 + number}",
        "email": f"celestia-test-{number}@example.invalid",
        "city": "Ranchi",
        "state": "Jharkhand",
        "qualification": "Graduate",
        "position": position,
        "experience": "1–2 years",
        "organisation": "=1+1",
        "salary": "25000 per month",
        "information": "<b>Sample & text</b>\nSecond line",
        "consent": "yes",
    }


def prepare_page(page, origin):
    response = page.goto(origin)
    assert response.status == 200
    assert "frame-ancestors 'none'" in response.headers["content-security-policy"]
    expect(page.locator(".hero img")).to_be_visible()
    return page.locator("#registration")


def frontend(browser, origin, screenshots):
    context = browser.new_context(viewport={"width": 1440, "height": 960}, reduced_motion="reduce")
    page = context.new_page()
    script_errors = []
    page.on("pageerror", lambda error: script_errors.append(str(error)))
    dialog = prepare_page(page, origin)

    if screenshots:
        capture(page, screenshots / "desktop.png")
    expect(dialog).to_be_visible(timeout=10000)
    expect(page.locator("#registration-title")).to_be_focused()
    page.keyboard.press("Escape")
    expect(dialog).to_be_hidden()
    page.reload()
    page.wait_for_timeout(4400)
    expect(dialog).to_be_hidden()
    new_tab = context.new_page()
    other_dialog = prepare_page(new_tab, origin)
    new_tab.wait_for_timeout(4400)
    expect(other_dialog).to_be_hidden()
    new_tab.close()

    opener = page.get_by_role("button", name="Apply Now for Counsellor", exact=True)
    opener.click()
    expect(page.locator("#position")).to_have_value(POSITIONS[0])
    page.get_by_role("button", name="Submit Application").click()
    expect(page.locator("#name-error")).to_contain_text("required")
    expect(page.locator("#name")).to_be_focused()
    for field, value in candidate().items():
        control = page.locator(f"#{field}")
        if field in ("position", "experience"):
            control.select_option(value)
        elif field == "consent":
            control.check()
        else:
            control.fill(value)
    page.locator("#email").fill("invalid")
    page.locator("#mobile").fill("123")
    page.get_by_role("button", name="Submit Application").click()
    expect(page.locator("#mobile-error")).to_contain_text("valid")
    expect(page.locator("#email-error")).to_contain_text("valid")
    page.locator("#mobile").fill(candidate()["mobile"])
    page.locator("#email").fill(candidate()["email"])
    page.get_by_role("button", name="Submit Application").click()
    expect(page.locator("#application-success")).to_be_visible()
    expect(page.locator("#application-message")).to_contain_text("received successfully")
    reference = page.locator("#application-id").inner_text()
    assert reference.startswith("CEL-") and len(reference) == 16
    page.get_by_role("button", name="Done", exact=True).click()
    expect(dialog).to_be_hidden()
    expect(opener).to_be_focused()
    assert not script_errors, script_errors
    context.close()
    print("PASS automatic popup, session suppression, Escape, focus, role preselection, client validation and live submission")
    return reference


def capture(page, path):
    page.evaluate("""async () => {
        document.querySelectorAll('img[loading=lazy]').forEach(img => img.loading = 'eager');
        await document.fonts.ready;
        await Promise.all(Array.from(document.images).map(img => img.decode()));
    }""")
    page.screenshot(path=path, full_page=path.name in ("desktop.png", "mobile.png"), animations="disabled")


def responsive(browser, origin, widths, screenshots=None):
    for width in widths:
        context = browser.new_context(viewport={"width": width, "height": 844}, reduced_motion="reduce")
        page = context.new_page()
        issues = []
        page.on("pageerror", lambda error: issues.append(str(error)))
        page.on("console", lambda message: issues.append(message.text) if "Content Security Policy" in message.text else None)
        dialog = prepare_page(page, origin)
        assert page.evaluate("document.documentElement.scrollWidth === innerWidth"), f"Overflow at {width}px"
        assert page.evaluate("document.images[0].naturalWidth > 0")
        assert page.get_by_role("link", name="Message Celestia on WhatsApp").get_attribute("href") == "https://wa.me/919110191893"
        assert page.get_by_role("link", name="Call +91 9110191893").get_attribute("href") == "tel:+919110191893"
        assert page.get_by_role("link", name="Email infocelestiaaviation@gmail.com").get_attribute("href") == "mailto:infocelestiaaviation@gmail.com"
        assert page.get_by_role("link", name="Website celestiaaviation.in").get_attribute("href") == "https://celestiaaviation.in"
        assert "Lalpur" in page.get_by_role("link", name="Get Directions").get_attribute("href")
        expect(page.get_by_role("heading", name="Current Openings", exact=True)).to_be_visible()
        if screenshots and width == 375:
            capture(page, screenshots / "mobile.png")
        if width <= 850:
            page.get_by_role("button", name="Open menu").click()
            page.locator("#navigation").get_by_role("button", name="Apply Now").click()
        else:
            page.locator(".desktop-apply").click()
        expect(dialog).to_be_visible()
        assert dialog.evaluate("node => node.scrollWidth <= node.clientWidth + 1")
        assert dialog.evaluate("node => node.getBoundingClientRect().width <= innerWidth")
        page.get_by_role("button", name="Submit Application").scroll_into_view_if_needed()
        expect(page.get_by_role("button", name="Submit Application")).to_be_in_viewport()
        if screenshots and width in (375, 1440):
            dialog.evaluate("node => node.scrollTop = 0")
            capture(page, screenshots / ("mobile-registration.png" if width == 375 else "desktop-registration.png"))
        page.get_by_role("button", name="Close registration").click()
        expect(dialog).to_be_hidden()
        page.get_by_role("button", name="Apply Now for Receptionist").click()
        expect(page.locator("#position")).to_have_value("Receptionist")
        page.keyboard.press("Escape")
        expect(dialog).to_be_hidden()
        expect(page.get_by_role("link", name="Privacy Policy", exact=True)).to_have_attribute("href", "privacy-policy.php")
        page.get_by_role("link", name="Privacy Policy", exact=True).click()
        expect(page.get_by_role("heading", name="Privacy Policy")).to_be_visible()
        assert not issues, issues
        context.close()
    print("PASS navigation, contact links, privacy, accessible scrollable registration and no horizontal overflow at", widths)


def payload_and_token(api, origin, data):
    home = api.get(origin)
    assert home.status == 200
    marker = 'name="csrf" value="'
    token = home.text().split(marker, 1)[1].split('"', 1)[0]
    return {**data, "csrf": token}


def registration_api(playwright, origin, second_origin):
    api = playwright.request.new_context()
    path = origin + "/api/register.php"
    assert api.get(path).status == 405
    assert api.post(path, data={}).status == 415
    assert api.post(path, form={"information": "x" * 17000}).status == 413
    raw = payload_and_token(api, origin, candidate())
    assert api.post(path, form={**raw, "csrf": "bad"}).status == 403
    validation = api.post(path, form={**raw, "mobile": "123", "email": "bad", "position": "unlisted", "consent": "", "city": ""})
    assert validation.status == 422
    assert {"mobile", "email", "position", "consent", "city"} <= validation.json()["errors"].keys()
    assert api.post(path, form={**raw, "website": "filled"}).status == 422
    assert api.post(path, form={**raw, "mobile": "9110109090"}).status == 409
    assert api.post(path, form={**raw, "email": "another@example.invalid", "mobile": "+91 (91101) 01000"}).status == 409
    assert api.post(path, form={**raw, "position": POSITIONS[1]}).status == 201

    def submit(endpoint, fields):
        with sync_playwright() as worker:
            worker_api = worker.request.new_context()
            body = payload_and_token(worker_api, endpoint, fields)
            response = worker_api.post(endpoint + "/api/register.php", form=body)
            worker_api.dispose()
            return response.status

    with ThreadPoolExecutor(max_workers=6) as pool:
        futures = [
            pool.submit(submit, origin if i % 2 else second_origin, candidate(i, POSITIONS[2]))
            for i in range(1, 5)
        ]
        futures.extend(pool.submit(submit, endpoint, candidate(5, POSITIONS[2])) for endpoint in [origin, second_origin])
        outcomes = [future.result() for future in futures]
    assert outcomes[:4] == [201] * 4 and sorted(outcomes[4:]) == [201, 409], outcomes
    assert api.post(path, form={**raw, **candidate(6, POSITIONS[2])}).status == 429
    api.dispose()
    print("PASS API methods, body size, CSRF, server-side validation, honeypot, duplicate race, six parallel requests and rate limit")


def workbook_write_failure(playwright, php, password_hash):
    if os.name != 'nt':
        return
    with TemporaryDirectory(prefix="celestia-replacement-") as temporary:
        storage = Path(temporary)
        with server(php, storage, password_hash, "replacement") as origin:
            api = playwright.request.new_context()
            path = origin + "/api/register.php"
            data = payload_and_token(api, origin, candidate(21))
            assert api.post(path, form=data).status == 201
            workbook = storage / "celestia_applications.xlsx"
            before = workbook.read_bytes()
            workbook.chmod(stat.S_IREAD)
            try:
                failure = api.post(path, form={**data, **candidate(22)})
                assert failure.status == 503, failure.status
                assert "applicationId" not in failure.json()
                assert workbook.read_bytes() == before
                assert len(list((storage / "backups").glob("*.xlsx"))) == 1
                assert len(list((storage / "logs").glob("technical-*.log"))) == 1
            finally:
                workbook.chmod(stat.S_IREAD | stat.S_IWRITE)
            assert api.post(path, form={**data, **candidate(22)}).status == 201
            api.dispose()
    print("PASS read-only workbook failure preserves the prior file and permits retry after permissions are restored")


def admin(browser, origin, reference, excel_copy):
    page = browser.new_page()
    for path in (
        "/admin/dashboard.php", "/admin/applications.php?id=" + reference, "/admin/download.php",
    ):
        page.goto(origin + path)
        expect(page.get_by_role("heading", name="Admin sign-in")).to_be_visible()
    for private in ("/storage/celestia_applications.xlsx", "/.env", "/src/config.php", "/vendor/autoload.php"):
        assert page.request.get(origin + private).status == 404

    page.locator("#username").fill(USERNAME)
    page.locator("#password").fill("Invalid Password")
    page.get_by_role("button", name="Sign in", exact=True).click()
    expect(page.get_by_role("alert")).to_contain_text("incorrect")
    page.locator("#username").fill(USERNAME)
    page.locator("#password").fill(PASSWORD)
    page.get_by_role("button", name="Sign in", exact=True).click()
    expect(page.get_by_role("heading", name="Recruitment Dashboard")).to_be_visible()
    expect(page.locator(".summary-total strong")).to_have_text("7")
    expect(page.locator(".summary article")).to_have_count(7)
    assert page.request.post(origin + "/admin/download.php", form={"scope": "all"}).status == 403
    assert page.request.get(origin + "/admin/download.php").status == 405

    page.get_by_role("link", name="View application " + reference).click()
    expect(page.get_by_role("heading", name="Synthetic Candidate 0")).to_be_visible()
    assert page.locator("dd").filter(has_text="<b>Sample & text</b>").count() == 1
    assert page.locator("dd b").count() == 0
    assert page.request.post(origin + "/admin/applications.php", form={"id": reference, "status": "Selected"}).status == 403
    page.locator("#status").select_option("Shortlisted")
    page.get_by_role("button", name="Save Status").click()
    expect(page.get_by_role("status")).to_contain_text("updated")
    expect(page.locator(".candidate-heading .status")).to_have_text("Shortlisted")
    page.get_by_role("link", name="Back to Applications").click()

    with page.expect_download() as exported:
        page.get_by_role("button", name="Download Workbook").click()
    file = exported.value
    assert file.suggested_filename == "celestia_applications.xlsx"
    data = file.path().read_bytes()

    sheet = load_workbook(BytesIO(data))["Applications"]
    assert sheet.max_row == 8 and sheet.max_column == 17
    assert sheet.freeze_panes == "A2" and sheet.auto_filter.ref == "A1:Q8"
    assert tuple(cell.value for cell in sheet[1]) == (
        "Serial Number", "Application ID", "Full Name", "Mobile Number", "Email Address", "City", "State",
        "Highest Qualification", "Applied Position", "Work Experience", "Previous Organisation", "Expected Salary",
        "Additional Information", "Consent Status", "Application Date", "Application Time", "Application Status",
    )
    ids = [sheet.cell(row, 2).value for row in range(2, 9)]
    assert len(set(ids)) == 7
    assert [sheet.cell(row, 1).value for row in range(2, 9)] == list(range(1, 8))
    row = sheet[ids.index(reference) + 2]
    assert [cell.value for cell in row[2:14]] == [
        "Synthetic Candidate 0", "+919110101000", "celestia-test-0@example.invalid", "Ranchi", "Jharkhand",
        "Graduate", "Counsellor", "1–2 years", "=1+1", "25000 per month", "<b>Sample & text</b>\nSecond line", "Consented",
    ]
    assert row[3].data_type == row[10].data_type == "s"
    timestamp = datetime.fromisoformat(row[14].value + "T" + row[15].value)
    now = datetime.now(timezone(timedelta(hours=5, minutes=30))).replace(tzinfo=None)
    assert timedelta(0) <= now - timestamp < timedelta(minutes=10)
    assert row[16].value == "Shortlisted"
    assert sum(sheet.cell(i, 17).value == "Pending" for i in range(2, 9)) == 6
    if excel_copy:
        excel_copy.write_bytes(data)

    page.locator("#q").fill("Candidate 0")
    page.locator("#position").select_option("Counsellor")
    page.locator("#experience").select_option("1–2 years")
    page.locator("#status").select_option("Shortlisted")
    page.locator("#from").fill(row[14].value)
    page.locator("#to").fill(row[14].value)
    page.get_by_role("button", name="Apply Filters").click()
    expect(page.locator("tbody tr")).to_have_count(1)
    expect(page.locator("tbody tr")).to_contain_text(reference)
    with page.expect_download() as filtered:
        page.get_by_role("button", name="Export Filtered").click()
    export = filtered.value
    assert export.suggested_filename == "celestia_applications_filtered.xlsx"
    filtered_sheet = load_workbook(BytesIO(export.path().read_bytes()))["Applications"]
    assert filtered_sheet.max_row == 2 and filtered_sheet["B2"].value == reference
    assert filtered_sheet["K2"].data_type == "s"
    page.get_by_role("button", name="Clear", exact=True).click()
    expect(page.locator("tbody tr")).to_have_count(7)
    page.get_by_role("button", name="Sign out").click()
    expect(page.get_by_role("heading", name="Admin sign-in")).to_be_visible()
    page.goto(origin + "/admin/dashboard.php")
    expect(page.get_by_role("heading", name="Admin sign-in")).to_be_visible()
    page.close()
    print("PASS authentication, private routes, escaped candidate details, status update, search, filters and both Excel downloads")
    print("PASS workbook schema, serials, timestamps, filters, freeze pane and literal formula-like strings")


PASSWORD = "Synthetic-" + secrets.token_hex(15)

if __name__ == "__main__":
    parser = argparse.ArgumentParser()
    parser.add_argument("--php", default="php")
    parser.add_argument("--screenshots", type=Path)
    parser.add_argument("--excel-copy", type=Path)
    parser.add_argument("--firefox", action="store_true")
    options = parser.parse_args()
    php = options.php if options.php == "php" else str(Path(options.php).resolve())
    if options.screenshots:
        options.screenshots.mkdir(parents=True, exist_ok=True)
    password_hash = subprocess.check_output(
        [php, str(ROOT / "bin/hash-password.php")], input=PASSWORD + "\n", text=True,
    ).strip()

    with TemporaryDirectory(prefix="celestia-synthetic-") as temporary:
        storage = Path(temporary)
        with server(php, storage, password_hash, "one") as origin, server(
            php, storage, password_hash, "two",
        ) as second_origin, sync_playwright() as playwright:
            chrome = playwright.chromium.launch(channel="chrome")
            print(f"Chrome {chrome.version}")
            ref = frontend(chrome, origin, options.screenshots)
            responsive(chrome, origin, [320, 375, 768, 1024, 1440, 1920], options.screenshots)
            registration_api(playwright, origin, second_origin)
            admin(chrome, origin, ref, options.excel_copy)
            chrome.close()
            edge = playwright.chromium.launch(channel="msedge")
            print(f"Edge {edge.version}")
            responsive(edge, origin, [375, 1440])
            edge.close()
            if options.firefox:
                firefox = playwright.firefox.launch()
                print(f"Firefox {firefox.version}")
                responsive(firefox, origin, [320, 768, 1440])
                firefox.close()
            assert len(list((storage / "backups").glob("*.xlsx"))) == 7
            assert not (storage / "logs").exists()
            print("PASS private backups and no technical errors")
            workbook_write_failure(playwright, php, password_hash)

