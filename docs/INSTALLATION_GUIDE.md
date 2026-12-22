# Windows installation

## PHP and Composer

Use **64-bit PHP 8.2 or later** on a maintained PHP branch with current security patches. The project works with PHP in XAMPP and with the PHP CLI. For a new deployment, choose a PHP branch the host actively maintains. [PHP Windows downloads](https://www.php.net/downloads.php?os=windows)

For XAMPP, run the following in PowerShell to use its PHP for the current terminal. Open `C:\xampp\php\php.ini` if extensions are missing. Use `php --ini` to confirm which file the CLI loads.

```powershell
$env:Path = "C:\xampp\php;$env:Path"
php -v
php --ini
php -m
```

Enable GD, mbstring, fileinfo and ZIP where needed. Enable cURL and OpenSSL for Composer downloads. Confirm DOM, SimpleXML, XML, XMLReader, XMLWriter, libxml, zlib, iconv, ctype, filter, PCRE, JSON, session, SPL and Phar are available. Some are compiled into PHP. XAMPP's Apache must use a compatible PHP build and configuration. Restart Apache after modifying its PHP configuration. [PhpSpreadsheet requirements](https://phpspreadsheet.readthedocs.io/en/master/#software-requirements)

Install Composer using its Windows installer. Select the PHP executable you intend to use, such as `C:\xampp\php\php.exe`. Reopen PowerShell afterwards. [Official Composer download](https://getcomposer.org/download/)

Run the following from the project root. The private `storage/` directory should already exist. The PHP process needs permission to create and replace files within it.

```powershell
Copy-Item .env.example .env
composer install --no-dev --prefer-dist --optimize-autoloader
composer check-platform-reqs
composer audit
```

## Configure administrator access

Choose a unique username and a strong password. The CLI helper expects a password of at least 16 and no more than 72 UTF-8 bytes.

```powershell
$celestiaPassword = Read-Host "New Celestia admin password" -AsSecureString
$celestiaPtr = [Runtime.InteropServices.Marshal]::SecureStringToBSTR($celestiaPassword)
$celestiaPipeEncoding = $OutputEncoding
try {
    $OutputEncoding = [System.Text.UTF8Encoding]::new($false)
    [Runtime.InteropServices.Marshal]::PtrToStringBSTR($celestiaPtr) | php bin/hash-password.php
} finally {
    $OutputEncoding = $celestiaPipeEncoding
    [Runtime.InteropServices.Marshal]::ZeroFreeBSTR($celestiaPtr)
    $celestiaPassword.Dispose()
}
```

The script prints a PHP password hash. Enter your username and that hash in the private `.env` file. Keep single quotes around the hash so the dollar signs remain literal. Replace the sample values with your own.

```dotenv
CELESTIA_ADMIN_USERNAME='your-admin-username'
CELESTIA_ADMIN_PASSWORD_HASH='paste-the-generated-hash-here'
```

You may provide the same settings as server environment variables. These take precedence over `.env`. When either value is blank, login is unavailable. Changing the credentials invalidates existing admin sessions.

## Start PHP locally

```powershell
php -S 127.0.0.1:8000 -t public
```

Open [Careers](http://127.0.0.1:8000/) or [Admin](http://127.0.0.1:8000/admin/) in the browser. Use the PHP test server for local checks. Select Ctrl+C in its terminal to stop it.

## Run with XAMPP Apache

Keep the project outside `C:\xampp\htdocs`. Set the site's Apache document root to the project's `public` directory. A local virtual host bound to a separate loopback port keeps it independent from the default XAMPP site. Add the following to the active Apache virtual host configuration, adjusting the path and choosing an unused port. Ensure the configuration file is included by `httpd.conf`.

```apache
Listen 127.0.0.1:8088
<VirtualHost 127.0.0.1:8088>
    ServerName localhost
    DocumentRoot "C:/Users/USER/Desktop/Celestia/public"
    <Directory "C:/Users/USER/Desktop/Celestia/public">
        AllowOverride All
        Require local
    </Directory>
</VirtualHost>
```

Set `CELESTIA_BASE_URL=http://localhost:8088` in `.env`, check the Apache configuration with `C:\xampp\apache\bin\httpd.exe -t`, then restart Apache in the XAMPP control panel. Open [Careers on Apache](http://localhost:8088/). If a Windows service runs Apache, give its account permission to read the project and write the private storage folder. Keep write access to the public files and private configuration limited to maintenance accounts.

## Local tests

Install Python, Chrome and Edge for the browser smoke suite. Firefox is optional. Python dependencies are only for tests.

```powershell
python -m pip install playwright openpyxl
python -m playwright install firefox
python tests/smoke.py --firefox
```

The suite starts two PHP servers on free loopback ports and uses a disposable private directory. No production workbook is needed. Use the optional `--php` argument to point to another PHP executable and `--screenshots docs/screenshots` to regenerate screenshots.

