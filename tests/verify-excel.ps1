param([Parameter(Mandatory = $true)][string]$Workbook)

$ErrorActionPreference = 'Stop'
$path = (Resolve-Path -LiteralPath $Workbook).Path
$excel = $null
$book = $null
$sheet = $null

try {
    $excel = New-Object -ComObject Excel.Application
    $excel.Visible = $false
    $excel.DisplayAlerts = $false
    $excel.AutomationSecurity = 3
    $book = $excel.Workbooks.Open($path, 0, $true)
    $sheet = $book.Worksheets.Item('Applications')
    if ($sheet.UsedRange.Columns.Count -ne 17 -or $sheet.UsedRange.Rows.Count -ne 8) {
        throw 'Expected 17 columns and seven synthetic candidate rows.'
    }
    if ($sheet.Range('D2').Value2 -ne '+919110101000' -or $sheet.Range('Q2').Value2 -ne 'Shortlisted') {
        throw 'Expected mobile text and updated status in their designated columns.'
    }
    if ($sheet.Range('K2').HasFormula -or $sheet.Range('K2').Value2 -ne '=1+1') {
        throw 'Expected the formula-like value to remain literal text.'
    }
    if (!$sheet.AutoFilterMode -or !$book.Windows.Item(1).FreezePanes) {
        throw 'Expected the workbook filter and frozen header.'
    }
    Write-Output ('PASS Microsoft Excel {0} opened the workbook read-only and verified the worksheet, dimensions, phone, status, literal text, filter and frozen header.' -f $excel.Version)
} finally {
    if ($null -ne $sheet) { [void][Runtime.InteropServices.Marshal]::FinalReleaseComObject($sheet) }
    if ($null -ne $book) {
        $book.Close($false)
        [void][Runtime.InteropServices.Marshal]::FinalReleaseComObject($book)
    }
    if ($null -ne $excel) {
        $excel.Quit()
        [void][Runtime.InteropServices.Marshal]::FinalReleaseComObject($excel)
    }
}
