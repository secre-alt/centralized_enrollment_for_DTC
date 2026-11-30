$ErrorActionPreference='Stop'
Add-Type -AssemblyName System.Runtime.WindowsRuntime
Add-Type -AssemblyName System.Drawing
$null=[Windows.Storage.StorageFile,Windows.Storage,ContentType=WindowsRuntime]
$null=[Windows.Data.Pdf.PdfDocument,Windows.Data.Pdf,ContentType=WindowsRuntime]
$null=[Windows.Storage.Streams.InMemoryRandomAccessStream,Windows.Storage.Streams,ContentType=WindowsRuntime]
$generic=[System.WindowsRuntimeSystemExtensions].GetMethods() | Where-Object {$_.Name -eq 'AsTask' -and $_.IsGenericMethodDefinition -and $_.GetParameters().Count -eq 1 -and $_.GetParameters()[0].ParameterType.Name -eq 'IAsyncOperation`1'} | Select-Object -First 1
$action=[System.WindowsRuntimeSystemExtensions].GetMethods() | Where-Object {$_.Name -eq 'AsTask' -and !$_.IsGenericMethod -and $_.GetParameters().Count -eq 1 -and $_.GetParameters()[0].ParameterType.Name -eq 'IAsyncAction'} | Select-Object -First 1
function Await-Result($operation,$type){$task=$generic.MakeGenericMethod($type).Invoke($null,@($operation));$task.Wait();$task.Result}
$root=Split-Path $PSScriptRoot -Parent
$file=Await-Result ([Windows.Storage.StorageFile]::GetFileFromPathAsync((Join-Path $root 'DTC_EMS_Flowcharts_Portrait.pdf'))) ([Windows.Storage.StorageFile])
$pdf=Await-Result ([Windows.Data.Pdf.PdfDocument]::LoadFromFileAsync($file)) ([Windows.Data.Pdf.PdfDocument])
$preview=Join-Path $root 'preview'
New-Item -ItemType Directory -Force $preview | Out-Null
$sheet=[Drawing.Bitmap]::new(1588,3369)
$graphics=[Drawing.Graphics]::FromImage($sheet)
$graphics.Clear([Drawing.Color]::LightGray)
try{
    for($i=0;$i -lt $pdf.PageCount;$i++){
        $page=$pdf.GetPage($i)
        $stream=[Windows.Storage.Streams.InMemoryRandomAccessStream]::new()
        try{
            if($page.Size.Width -ge $page.Size.Height){throw "PDF page $i is landscape"}
            $options=[Windows.Data.Pdf.PdfPageRenderOptions]::new()
            $options.DestinationWidth=794
            $task=$action.Invoke($null,@($page.RenderToStreamAsync($stream,$options)));$task.Wait()
            $stream.Seek(0)
            $reader=[Windows.Storage.Streams.DataReader]::new($stream.GetInputStreamAt(0))
            $null=Await-Result ($reader.LoadAsync([uint32]$stream.Size)) ([uint32])
            $bytes=New-Object byte[] ([int]$stream.Size);$reader.ReadBytes($bytes)
            $filename=Join-Path $preview ('page-'+($i+1).ToString('00')+'.png')
            [IO.File]::WriteAllBytes($filename,$bytes)
            $image=[Drawing.Image]::FromFile($filename)
            try{$graphics.DrawImage($image,([int]($i%4)*397),([int][Math]::Floor($i/4)*561),397,561)}finally{$image.Dispose()}
            $reader.Dispose()
        }finally{$stream.Dispose();$page.Dispose()}
    }
    $sheet.Save((Join-Path $preview 'contact-sheet.png'),[Drawing.Imaging.ImageFormat]::Png)
}finally{$graphics.Dispose();$sheet.Dispose()}
Write-Output "Rendered $($pdf.PageCount) portrait PDF pages for visual inspection."
