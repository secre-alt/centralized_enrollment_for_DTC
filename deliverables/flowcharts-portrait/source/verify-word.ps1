$ErrorActionPreference='Stop'
$root=Split-Path $PSScriptRoot -Parent
$word=$null; $document=$null
try {
    $word=New-Object -ComObject Word.Application
    $word.Visible=$false
    $word.DisplayAlerts=0
    $document=$word.Documents.Open((Join-Path $root 'DTC_EMS_Flowcharts_Portrait.docx'),$false,$true)
    $document.Repaginate()
    $pages=$document.ComputeStatistics(2)
    if($pages -ne 22){throw "Expected 22 pages (cover + 21 figures); Word reports $pages"}
    if($document.InlineShapes.Count -ne 21){throw 'Word figure count differs from 21'}
    foreach($section in $document.Sections){if($section.PageSetup.Orientation -ne 0){throw 'Landscape section found'}}
    $results=@()
    for($i=1;$i -le 21;$i++){
        $shape=$document.InlineShapes.Item($i)
        $page=$shape.Range.Information(3)
        if($page -ne $i+1){throw "Figure $i appears on page $page"}
        if($shape.Width -ge $shape.Height){throw "Figure $i is not portrait"}
        $results+=@{figure=$i;page=$page;width_points=[Math]::Round($shape.Width,1);height_points=[Math]::Round($shape.Height,1)}
    }
    $document.ExportAsFixedFormat((Join-Path $root 'DTC_EMS_Flowcharts_Portrait.pdf'),17)
    @{pages=$pages;figures=21;orientation='portrait';word_version=$word.Version;results=$results} | ConvertTo-Json -Depth 5 | Set-Content (Join-Path $root 'verification.json') -Encoding UTF8
    Write-Output "Word verified: $pages pages, 21 figures, all portrait; PDF exported."
} finally {
    if($document){$document.Close(0);[Runtime.InteropServices.Marshal]::ReleaseComObject($document) | Out-Null}
    if($word){
        try{$word.Quit()}catch [Runtime.InteropServices.COMException]{if($_.Exception.ErrorCode -ne -2147023174){throw}}
        [Runtime.InteropServices.Marshal]::ReleaseComObject($word) | Out-Null
    }
}
