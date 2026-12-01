$ErrorActionPreference = 'Stop'
Add-Type -AssemblyName System.IO.Compression.FileSystem
Add-Type -AssemblyName System.IO.Compression
$source = 'C:\Users\JEREMY\Downloads\DTC_Wireframes_3.15_updated.docx'
$destination = Join-Path $PSScriptRoot 'DTC_Wireframes_3.15_reviewed.docx'
Copy-Item -LiteralPath $source -Destination $destination
$zip = [IO.Compression.ZipFile]::Open($destination, [IO.Compression.ZipArchiveMode]::Update)
try {
    $entry = $zip.GetEntry('word/document.xml')
    $reader = [IO.StreamReader]::new($entry.Open())
    $xml = [Xml.XmlDocument]::new()
    $xml.PreserveWhitespace = $true
    $xml.LoadXml($reader.ReadToEnd())
    $reader.Dispose()
    $ns = [Xml.XmlNamespaceManager]::new($xml.NameTable)
    $ns.AddNamespace('w', 'http://schemas.openxmlformats.org/wordprocessingml/2006/main')
    $tables = $xml.SelectNodes('//w:body/w:tbl', $ns)
    if ($tables.Count -ne 16) { throw 'Expected summary and 15 annotation tables.' }
    function Set-CellText($cell, [string]$value) {
        $texts = $cell.SelectNodes('.//w:t', $ns)
        if (!$texts.Count) { throw 'Expected existing cell text.' }
        $texts[0].InnerText = $value
        for ($i = 1; $i -lt $texts.Count; $i++) { $texts[$i].InnerText = '' }
    }
    function Set-Annotation([int]$number, [string]$label, [string]$value) {
        foreach ($row in $tables[$number].SelectNodes('w:tr', $ns)) {
            $cells = $row.SelectNodes('w:tc', $ns)
            if ($cells[0].InnerText -eq $label) { Set-CellText $cells[1] $value; return }
        }
        throw "Missing annotation $number / $label"
    }
    $mapping = @{
        1='FR-01'; 2='FR-03, FR-04, FR-07, FR-14, FR-15, FR-16';
        3='FR-02, FR-05, FR-07, FR-09'; 4='FR-14'; 5='FR-15, FR-16';
        6='FR-14, FR-15, FR-16'; 7='FR-03, FR-04'; 8='FR-05';
        9='FR-07, FR-08, FR-09'; 10='FR-07, FR-09'; 11='FR-07, FR-09';
        12='FR-06, FR-13'; 13='FR-10'; 14='FR-11, FR-16'; 15='FR-12, FR-13'
    }
    foreach ($number in 1..15) {
        Set-Annotation $number 'Related FR IDs' ($mapping[$number] + ' (provisional repository mapping; approved requirements table pending)')
    }
    $intro = $xml.SelectNodes('//w:body/w:p', $ns)[1]
    $introText = $intro.SelectSingleNode('.//w:t', $ns)
    $introText.InnerText = 'These low-fidelity wireframes summarize selected implemented screens for validation; they are not pixel-exact screenshots or validated requirements. FR IDs use the provisional repository traceability matrix; confirm them against the approved requirements table. Loading and error treatments shown in drawings are design guidance unless verified in code. This review checks source behavior, not authenticated browser acceptance.'
    foreach ($extra in @($intro.SelectNodes('.//w:t', $ns)) | Select-Object -Skip 1) { $extra.InnerText = '' }
    Set-Annotation 2 'Outputs' 'Enrollment progress (Submit enrollment, Pay fee, Cashier verification, Registrar review, Enrolled), next-step guidance, subjects with sections and units, upcoming confirmed consultation and recent notifications. The live dashboard also has current-semester dates/progress, omitted from this schematic.'
    Set-Annotation 2 'Validation and error states' 'Role and ownership restrictions are enforced by portal routes and controllers. A dedicated dashboard load-retry message is not established by this source review.'
    Set-Annotation 2 'Empty, loading and no-access states' 'No enrollment: guidance to submit one. Upcoming appointment card is hidden without a confirmed future appointment. The page renders on the server; placeholder loading cards in the drawing are proposed. Other roles use their own dashboards.'
    Set-Annotation 3 'Required inputs' 'Document types, 1-10 copies per document, purpose (up to 500 characters), and payment method per payable document. GCash reference and proof are required when selected; GCash is offered only when the official QR is configured. No pickup slot is selected.'
    Set-Annotation 3 'Outputs' 'Separate document requests with server-calculated fees and per-document payment tracking; Registrar requirements assessment and Cashier verification remain distinct. The three-stage form shows Document, Purpose and Payment separately; the drawing combines them for reference. Ready documents are collected walk-in.'
    Set-Annotation 6 'Validation and error states' 'The server validates the complete revised load: curriculum identity or approved directed equivalency, credits, duplicates, schedule, term, active sections and capacity. It rejects unavailable sections and conflicting or repeated transitions. Approved historical enrollments cannot use ordinary revision endpoints. Unconfigured prerequisite and load policies are not claimed as enforced.'
    Set-Annotation 6 'Required inputs' 'On the separate revision page: replacement offerings and explicit resubmission confirmation, or an explicit full-refund request when a paid load is returned. Ordinary status viewing requires no input.'
    Set-Annotation 6 'Status feedback' 'Status pill, progress and next-action callout; revision and refund history. Replacement preserves the original verified payment and official program; a fixed-fee revision collects no second payment. Refund pending is separate from Cashier-confirmed refund. State-specific displays are alternatives, not simultaneous statuses.'
    Set-Annotation 7 'Validation and error states' 'Active service and eligible role required. Full, closed, past or office-closure slots are blocked. The server rechecks service eligibility, slot capacity and duplicate booking under locks; an unavailable slot returns a validation error. Purpose is optional, maximum 500 characters.'
    Set-Annotation 9 'Outputs' 'Own request details and conditional requirements assessment, payment details, eligible receipt link, collection status and timestamped timeline. A receipt requires verified positive payment, recorded verification date and receipt number; free or unverified requests have no receipt. Legacy bundles use their single bundle receipt.'
    Set-Annotation 9 'Status feedback' 'Timeline: Submitted; Assessment complete when assessment is required; Payment verified or No payment required; Processing; Ready for collection; Released. Dates appear when recorded. Some list badges retain Ready for pickup wording. Ready documents are collected walk-in with valid ID; no appointment is required.'
    Set-Annotation 13 'Required inputs' 'Date, start/end time and maximum bookings (1-50); close/reopen, edit or delete actions; Upcoming/Past/All tabs. Past also offers a date-range preview and confirmation for cleanup of unused slots. Office hours and closures are configured separately.'
    Set-Annotation 13 'Validation and error states' 'Start must be in the future, end after start, with no overlap or office closure. Started slots have read-only schedule/capacity/availability. Appointment or lifecycle history protects deletion and date/time changes; capacity cannot fall below reserved or consumed seats. Unused past slots may be deleted after reviewed cleanup.'
    $remaining = @($xml.SelectNodes('//w:t', $ns) | Where-Object { $_.InnerText.Contains('[Insert FR IDs') })
    if ($remaining.Count) { throw 'FR placeholders remain.' }
    $entry.Delete()
    $newEntry = $zip.CreateEntry('word/document.xml')
    $stream = $newEntry.Open()
    $settings = [Xml.XmlWriterSettings]::new()
    $settings.Encoding = [Text.UTF8Encoding]::new($false)
    $writer = [Xml.XmlWriter]::Create($stream, $settings)
    $xml.Save($writer)
    $writer.Dispose()
    $stream.Dispose()
} finally { $zip.Dispose() }
Write-Output $destination
