$ErrorActionPreference = 'Continue'
$root = Split-Path -Parent $PSScriptRoot
$checks = [ordered]@{ git=@('--version'); node=@('--version'); npm=@('--version'); java=@('-version'); adb=@('version'); php=@('--version'); composer=@('--version'); mysql=@('--version') }
$results = foreach ($entry in $checks.GetEnumerator()) {
  $cmd = Get-Command $entry.Key -ErrorAction SilentlyContinue
  if ($null -eq $cmd) { [pscustomobject]@{ tool=$entry.Key; status='not_found_on_path'; version='' }; continue }
  try {
    $toolArgs = $entry.Value
    $out = & $cmd.Source @toolArgs 2>&1 | Out-String
    $exit = $LASTEXITCODE
    [pscustomobject]@{ tool=$entry.Key; status=if($exit -eq 0){'found'}else{'check_failed'}; version=$out.Trim() }
  } catch { [pscustomobject]@{ tool=$entry.Key; status='check_failed'; version=$_.Exception.Message } }
}
$android = @($env:ANDROID_HOME, $env:ANDROID_SDK_ROOT, (Join-Path $env:LOCALAPPDATA 'Android\Sdk')) | Where-Object { $_ -and (Test-Path $_) } | Select-Object -Unique
$report = [ordered]@{ project='PizzaMeile'; generated=(Get-Date).ToString('o'); tools=@($results); androidSdkFound=[bool]$android; androidSdkPaths=@($android); hosting='not_checked'; ios='requires separate macOS or EAS environment' }
$results | Format-Table -AutoSize
$report | ConvertTo-Json -Depth 5 | Set-Content -Encoding UTF8 (Join-Path $PSScriptRoot 'environment-report.json')
Write-Host 'Report saved: scripts/environment-report.json'
