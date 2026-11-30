$ErrorActionPreference='Stop'
Add-Type -AssemblyName System.IO.Compression.FileSystem
Add-Type -AssemblyName System.Drawing
$root=Split-Path $PSScriptRoot -Parent
$manifest=Get-Content (Join-Path $root 'manifest.json') -Raw | ConvertFrom-Json
$source='C:\Users\JEREMY\Downloads\DTC_EMS_Flowcharts.docx'
$destination=Join-Path $root 'DTC_EMS_Flowcharts_Portrait.docx'
$original=[IO.Compression.ZipFile]::OpenRead($source)
function Read-Entry($name){$reader=[IO.StreamReader]::new($original.GetEntry($name).Open()); try{$reader.ReadToEnd()}finally{$reader.Dispose()}}
[xml]$oldDocument=Read-Entry 'word/document.xml'
[xml]$rels=Read-Entry 'word/_rels/document.xml.rels'
$blips=$oldDocument.SelectNodes('//*[local-name()="blip"]')
if($blips.Count -ne 21){throw 'Expected 21 original figures'}
function Escape-Xml($value){[Security.SecurityElement]::Escape([string]$value)}
function Paragraph($text,$size=22,$bold=$false,$break=$false){
    $b=if($bold){'<w:b/>'}else{''}; $pb=if($break){'<w:pageBreakBefore/>'}else{''}
    '<w:p><w:pPr>'+ $pb +'<w:spacing w:after="100"/><w:jc w:val="center"/></w:pPr><w:r><w:rPr><w:rFonts w:ascii="Arial" w:hAnsi="Arial"/>'+ $b +'<w:sz w:val="'+$size+'"/></w:rPr><w:t xml:space="preserve">'+(Escape-Xml $text)+'</w:t></w:r></w:p>'
}
$body=(Paragraph 'DTC ENROLLMENT MANAGEMENT SYSTEM' 34 $true)+(Paragraph 'System flowcharts' 30 $true)+(Paragraph 'Danao Technological College' 24)+(Paragraph 'Portrait edition | 1 December 2026' 22)+(Paragraph '21 flowcharts rebuilt in draw.io' 22)
$body+=Paragraph 'This edition describes the implementation reviewed in the repository. It clarifies application corrections, section holds, paid subject replacement, document preparation and payment order, and role-specific report access.' 22
$body+=Paragraph 'Each numbered figure occupies one portrait A4 page. The matching numbered tab in DTC_EMS_Flowcharts_Portrait.drawio contains editable shapes and connectors.' 22
$body+=Paragraph 'Flowcharts summarize workflow behavior; they do not certify all security, concurrency, or authenticated browser acceptance scenarios.' 20
$replacements=@{}
for($i=0;$i -lt 21;$i++){
    $id=($i+1).ToString('00'); $png=Join-Path $root "images\$id.png"
    $image=[Drawing.Image]::FromFile($png)
    try{if($image.Width -ge $image.Height){throw "Figure $id is not portrait"}}finally{$image.Dispose()}
    $rid=$blips[$i].GetAttribute('embed','http://schemas.openxmlformats.org/officeDocument/2006/relationships')
    $rel=$rels.Relationships.Relationship | Where-Object Id -eq $rid
    $replacements['word/'+$rel.Target]=$png
    $title="Figure $($i+1): $($manifest[$i].title)"
    $body+=Paragraph $title 24 $true $true
    $cx=5819000; $cy=8230000
    $body+='<w:p><w:pPr><w:spacing w:after="60"/><w:jc w:val="center"/></w:pPr><w:r><w:drawing><wp:inline distT="0" distB="0" distL="0" distR="0"><wp:extent cx="'+$cx+'" cy="'+$cy+'"/><wp:docPr id="'+($i+1)+'" name="Figure '+($i+1)+'" descr="'+(Escape-Xml $title)+'"/><wp:cNvGraphicFramePr><a:graphicFrameLocks noChangeAspect="1"/></wp:cNvGraphicFramePr><a:graphic><a:graphicData uri="http://schemas.openxmlformats.org/drawingml/2006/picture"><pic:pic><pic:nvPicPr><pic:cNvPr id="0" name="'+$id+'.png"/><pic:cNvPicPr/></pic:nvPicPr><pic:blipFill><a:blip r:embed="'+$rid+'"/><a:stretch><a:fillRect/></a:stretch></pic:blipFill><pic:spPr><a:xfrm><a:off x="0" y="0"/><a:ext cx="'+$cx+'" cy="'+$cy+'"/></a:xfrm><a:prstGeom prst="rect"><a:avLst/></a:prstGeom></pic:spPr></pic:pic></a:graphicData></a:graphic></wp:inline></w:drawing></w:r></w:p>'
    if($manifest[$i].note){$body+=Paragraph $manifest[$i].note 18}
}
$body+='<w:sectPr><w:pgSz w:w="11906" w:h="16838" w:orient="portrait"/><w:pgMar w:top="720" w:right="720" w:bottom="720" w:left="720" w:header="360" w:footer="360"/></w:sectPr>'
$xml='<?xml version="1.0" encoding="UTF-8" standalone="yes"?><w:document xmlns:w="http://schemas.openxmlformats.org/wordprocessingml/2006/main" xmlns:r="http://schemas.openxmlformats.org/officeDocument/2006/relationships" xmlns:wp="http://schemas.openxmlformats.org/drawingml/2006/wordprocessingDrawing" xmlns:a="http://schemas.openxmlformats.org/drawingml/2006/main" xmlns:pic="http://schemas.openxmlformats.org/drawingml/2006/picture"><w:body>'+$body+'</w:body></w:document>'
[xml]$validated=$xml
if($validated.SelectNodes('//*[local-name()="drawing"]').Count -ne 21){throw 'Figure count mismatch'}
if(Test-Path $destination){throw 'Output already exists; preserve it or choose a new name'}
$zip=[IO.Compression.ZipFile]::Open($destination,[IO.Compression.ZipArchiveMode]::Create)
try{
    foreach($entry in $original.Entries){
        if($entry.FullName.EndsWith('/')){continue}
        $new=$zip.CreateEntry($entry.FullName,[IO.Compression.CompressionLevel]::Optimal)
        $stream=$new.Open()
        try{
            if($entry.FullName -eq 'word/document.xml'){$bytes=[Text.Encoding]::UTF8.GetBytes($xml);$stream.Write($bytes,0,$bytes.Length)}
            elseif($replacements.ContainsKey($entry.FullName)){$bytes=[IO.File]::ReadAllBytes($replacements[$entry.FullName]);$stream.Write($bytes,0,$bytes.Length)}
            else{$inputStream=$entry.Open();try{$inputStream.CopyTo($stream)}finally{$inputStream.Dispose()}}
        }finally{$stream.Dispose()}
    }
}finally{$zip.Dispose();$original.Dispose()}
Write-Output "Created $destination; 21 portrait images and one portrait A4 section."
