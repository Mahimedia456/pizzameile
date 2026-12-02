$ErrorActionPreference = 'Stop'
$uri = 'http://127.0.0.1:8000/api/v1/cart/quote'
# ASCII JSON source + explicit UTF-8 encoding works in Windows PowerShell 5.1 and 7.
$json = '{"mode":"pickup","items":[{"product_id":"25","size":1,"extras":["Extra K\u00e4se"],"quantity":2}]}'
try {
    $result = Invoke-RestMethod -Uri $uri -Method Post -Headers @{ Accept = 'application/json' } -ContentType 'application/json; charset=utf-8' -Body ([System.Text.Encoding]::UTF8.GetBytes($json)) -TimeoutSec 20
    $result | ConvertTo-Json -Depth 10
    if ($result.subtotal_cents -ne 2900 -or $result.discount_cents -ne 290 -or $result.total_cents -ne 2610) {
        throw 'Unexpected totals; check current database prices and discount rules.'
    }
    Write-Host 'PASS: subtotal 2900, discount 290, total 2610 cents' -ForegroundColor Green
    if (-not $result.checkout_allowed) { Write-Host 'Checkout is disabled outside opening hours or when demo ordering is disabled; quote is still valid.' -ForegroundColor Yellow }
} catch {
    if ($_.ErrorDetails.Message) { Write-Host $_.ErrorDetails.Message -ForegroundColor Red }
    elseif ($_.Exception.Response -and $_.Exception.Response.PSObject.Methods['GetResponseStream']) {
        $stream = $_.Exception.Response.GetResponseStream()
        if ($stream) { $reader = New-Object System.IO.StreamReader($stream); try { Write-Host $reader.ReadToEnd() -ForegroundColor Red } finally { $reader.Dispose() } }
    }
    throw
}
