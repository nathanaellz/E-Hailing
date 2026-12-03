# Renders the SAMPLE driver files (vehicle photos + PUSPAKOM, medical and PSV documents) for the demo
# drivers from sample-files.html into assets/samples/drivers/<driver>-<kind>.png, using headless Microsoft Edge.
#
# Run in PowerShell from this folder:   .\make-sample-files.ps1               (all drivers)
#                                        .\make-sample-files.ps1 -Only ahmad-faizal
# The files are already in the repository — only re-run this after changing sample-files.html.
param([string]$Only = '')
$edge = "C:\Program Files (x86)\Microsoft\Edge\Application\msedge.exe"
$html = Join-Path $PSScriptRoot "sample-files.html"
$page = "file:///" + ($html -replace "\\", "/")
$out  = Join-Path (Split-Path (Split-Path $PSScriptRoot)) "assets\samples\drivers"
$tmp  = Join-Path $env:TEMP "crab_sample_files"
New-Item -ItemType Directory -Force $out, $tmp | Out-Null

Add-Type -AssemblyName System.Drawing
$jpeg = [System.Drawing.Imaging.ImageCodecInfo]::GetImageEncoders() | Where-Object { $_.MimeType -eq 'image/jpeg' }
$quality = New-Object System.Drawing.Imaging.EncoderParameters 1
$quality.Param[0] = New-Object System.Drawing.Imaging.EncoderParameter ([System.Drawing.Imaging.Encoder]::Quality, [long]85)

$slugs = [regex]::Matches((Get-Content $html -Raw), '"slug":\s*"([^"]+)"') | ForEach-Object { $_.Groups[1].Value }
$kinds = @{ car_front = '1200,800'; car_back = '1200,800'; car_left = '1200,800'; car_right = '1200,800'; puspakom = '900,1273'; medical = '900,1273'; psv = '1200,800' }

for ($i = 0; $i -lt $slugs.Count; $i++) {
  if ($Only -and $slugs[$i] -ne $Only) { continue }
  foreach ($k in $kinds.Keys) {
    $png  = Join-Path $tmp "shot.png"
    $file = Join-Path $out ("{0}-{1}.jpg" -f $slugs[$i], $k)
    Remove-Item $png -ErrorAction SilentlyContinue
    $args2 = @('--headless=new', '--disable-gpu', '--no-first-run', "--user-data-dir=$tmp\profile", '--allow-file-access-from-files',
               '--hide-scrollbars', '--virtual-time-budget=5000', "--window-size=$($kinds[$k])", "--screenshot=$png", "$page`?d=$i&k=$k")
    Start-Process -FilePath $edge -ArgumentList $args2 -Wait -NoNewWindow -RedirectStandardOutput "$tmp\out.txt" -RedirectStandardError "$tmp\err.txt" | Out-Null
    if (Test-Path $png) {
      # Save as JPEG (like a real phone photo / scan) — much smaller than PNG
      $img = [System.Drawing.Image]::FromFile($png)
      $img.Save($file, $jpeg, $quality)
      $img.Dispose()
    }
    Write-Output ("{0,-20} {1,-10} {2}" -f $slugs[$i], $k, $(if (Test-Path $file) { 'OK' } else { 'FAILED' }))
  }
}
Remove-Item -Recurse -Force $tmp -ErrorAction SilentlyContinue
