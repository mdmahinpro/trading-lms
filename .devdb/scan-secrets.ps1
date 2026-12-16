# Scans the pending git changes for real embedded credentials before a commit.
# Looks for assignments of long literals to key/password/token/secret names.

$ErrorActionPreference = 'Continue'

# Build the list of changed + untracked files that will actually be committed.
$files = @()
$files += (git diff --name-only HEAD)
$files += (git ls-files --others --exclude-standard)
$files = $files | Where-Object { $_ -and (Test-Path -LiteralPath $_ -PathType Leaf) } | Sort-Object -Unique

Write-Output "scanning $($files.Count) files for embedded credentials..."

$patterns = @(
  '(?i)(api[_-]?key|secret[_-]?key|app[_-]?key|client[_-]?secret|password|passwd|token|bearer)\s*[:=]\s*["''][A-Za-z0-9_\-\/\+]{20,}["'']',
  '-----BEGIN (RSA |OPENSSH |EC |PGP )?PRIVATE KEY-----',
  '(?i)(sk|pk|ghp|gho|ghu|ghs|glpat|xox[baprs])_[A-Za-z0-9]{20,}',
  'AKIA[0-9A-Z]{16}'
)

$hits = 0
foreach ($f in $files) {
  $ext = [System.IO.Path]::GetExtension($f).ToLower()
  if ($ext -in @('.lock', '.jpg', '.jpeg', '.png', '.gif', '.svg', '.ico', '.woff', '.woff2', '.ttf', '.eot', '.pdf', '.zip', '.mp4', '.webm')) { continue }
  try {
    $content = Get-Content -LiteralPath $f -Raw -ErrorAction Stop
  } catch { continue }
  if ($null -eq $content) { continue }
  foreach ($p in $patterns) {
    $m = [regex]::Matches($content, $p)
    foreach ($match in $m) {
      $line = ($content.Substring(0, $match.Index) -split "`n").Count
      Write-Output "  HIT  $f : $line"
      Write-Output "       $($match.Value.Substring(0, [Math]::Min(90, $match.Value.Length)))"
      $hits++
    }
  }
}

Write-Output ""
if ($hits -eq 0) {
  Write-Output "RESULT: no embedded credentials found in the pending changes."
  exit 0
} else {
  Write-Output "RESULT: $hits candidate(s) — review each line above before committing."
  exit 1
}
