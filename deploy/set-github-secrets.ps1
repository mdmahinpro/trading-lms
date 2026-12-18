# Sets the four GitHub Actions secrets the deployment workflow needs.
#
# Run this once, on the computer that holds the deploy key. It asks for a
# GitHub personal access token with the "repo" scope, and sets:
#
#   VPS_HOST         the server address
#   VPS_USER         the deploy account
#   VPS_SSH_KEY      the private key, used to reach the server
#   VPS_KNOWN_HOSTS  the server's host key, so the connection is pinned
#
# The token is used once and is never stored.

$ErrorActionPreference = "Stop"

$repo = "mdmahinpro/trading-lms"
$host_ = "191.215.51.187"
$user_ = "tii"
$keyPath = Join-Path $env:USERPROFILE ".ssh\tii_deploy"

Write-Host ""
Write-Host "Setting the deployment secrets for $repo" -ForegroundColor Cyan
Write-Host ""

# Find the GitHub CLI. A window opened by double-clicking a file has a
# shorter PATH than a terminal, so the usual install location is checked as
# well.
$gh = (Get-Command gh -ErrorAction SilentlyContinue).Source
if (-not $gh) {
    foreach ($candidate in @(
        "$env:ProgramFiles\GitHub CLI\gh.exe",
        "${env:ProgramFiles(x86)}\GitHub CLI\gh.exe",
        "$env:LOCALAPPDATA\Programs\GitHub CLI\gh.exe"
    )) {
        if (Test-Path $candidate) {
            $gh = $candidate
            break
        }
    }
}
if (-not $gh) {
    Write-Host "The GitHub CLI (gh) is not installed." -ForegroundColor Red
    Write-Host "Install it from https://cli.github.com and run this again."
    exit 1
}

if (-not (Test-Path $keyPath)) {
    Write-Host "The deploy key is missing: $keyPath" -ForegroundColor Red
    exit 1
}

# --- The host key ------------------------------------------------------------
# The server's identity is pinned, so the pipeline refuses to connect to
# anything that is not this server.
Write-Host "Reading the server's host key..."

# The copy of ssh-keyscan that comes with Windows is often too old to talk
# to the server, and then it returns no keys at all. The copy that comes
# with Git for Windows is newer and works, so it is tried first.
$keyscan = $null
foreach ($candidate in @(
    "$env:ProgramFiles\Git\usr\bin\ssh-keyscan.exe",
    "${env:ProgramFiles(x86)}\Git\usr\bin\ssh-keyscan.exe"
)) {
    if (Test-Path $candidate) {
        $keyscan = $candidate
        break
    }
}
if (-not $keyscan) {
    $found = Get-Command ssh-keyscan -ErrorAction SilentlyContinue
    if ($found) { $keyscan = $found.Source }
}
if (-not $keyscan) {
    Write-Host "ssh-keyscan could not be found." -ForegroundColor Red
    Write-Host "It comes with Windows and with Git for Windows."
    exit 1
}

# ssh-keyscan writes a banner line to the output as it runs. That is normal
# and expected, so the error handling is relaxed for the call and the
# banner is dropped, leaving only the real key lines.
$scanOutput = & {
    $ErrorActionPreference = "Continue"
    & $keyscan -H -t ed25519,rsa $host_ 2>&1
}
$knownHosts = @(
    $scanOutput |
        ForEach-Object { "$_" } |
        Where-Object { $_ -notmatch '^\s*#' -and $_.Trim() -ne '' } |
        ForEach-Object { $_.Trim() }
) -join "`n"

if (-not $knownHosts) {
    Write-Host "Could not read the host key from $host_." -ForegroundColor Red
    Write-Host ""
    Write-Host "The copy of ssh-keyscan on this computer may be too old to talk"
    Write-Host "to the server. It comes with Git for Windows. Please send this"
    Write-Host "message to your developer."
    exit 1
}
if ($knownHosts -notmatch '\|1\|') {
    Write-Host "The host key was read but it is not hashed." -ForegroundColor Red
    Write-Host "Please send this to your developer."
    exit 1
}
$knownHostsFile = Join-Path $env:TEMP "tii_known_hosts.txt"
$knownHosts | Out-File -FilePath $knownHostsFile -Encoding ascii

# --- The private key ---------------------------------------------------------
$privateKey = (Get-Content $keyPath -Raw).TrimEnd("`r", "`n")
if ($privateKey -notmatch "BEGIN OPENSSH PRIVATE KEY") {
    Write-Host "The deploy key does not look like a private key." -ForegroundColor Red
    exit 1
}

# --- Sign in -----------------------------------------------------------------
# The GitHub CLI writes to the error stream when it is not signed in, which
# is the normal case here, so the error handling is relaxed for the call
# and the error stream is read as ordinary text.
$authOutput = & {
    $ErrorActionPreference = "Continue"
    & $gh auth status 2>&1
}
$authed = @($authOutput | ForEach-Object { "$_" }) -join "`n"
if ($authed -notmatch "Logged in") {
    Write-Host "Signing in to GitHub..." -ForegroundColor Yellow
    Write-Host ""
    Write-Host "Create a token at https://github.com/settings/tokens" -ForegroundColor Cyan
    Write-Host "Choose 'Generate new token (classic)', tick the 'repo' box, and"
    Write-Host "then copy the token it gives you."
    Write-Host ""
    $token = Read-Host "Paste the token here"
    $token = "$token".Trim()
    if (-not $token) {
        Write-Host "No token was entered." -ForegroundColor Red
        exit 1
    }
    $token | & $gh auth login --hostname github.com --with-token
    if ($LASTEXITCODE -ne 0) {
        Write-Host "Could not sign in." -ForegroundColor Red
        Write-Host "The token may have been copied with extra spaces, or it may"
        Write-Host "not have the 'repo' scope. Try again with a new token."
        exit 1
    }
    Write-Host "Signed in." -ForegroundColor Green
}

# --- Set the secrets ---------------------------------------------------------
$secrets = @{
    "VPS_HOST"        = $host_
    "VPS_USER"        = $user_
    "VPS_SSH_KEY"     = $privateKey
    "VPS_KNOWN_HOSTS" = $knownHosts
}

foreach ($name in $secrets.Keys) {
    $value = $secrets[$name]

    # Windows PowerShell writes a byte-order mark in front of anything it
    # pipes to a program, so the value would arrive as "\uFEFF" followed by
    # the real text. The secret then holds the mark as part of its value and
    # the deployment fails with a hostname like
    # "Could not resolve hostname \357\273\277191.215.51.187".
    #
    # The mark is stripped here, and the value is written to a file without
    # one and fed in from that, so what GitHub stores is exactly the text.
    $value = $value.TrimStart([char]0xFEFF).TrimEnd()

    $tempFile = Join-Path $env:TEMP ("tii-secret-" + $name)
    [System.IO.File]::WriteAllText($tempFile, $value, (New-Object System.Text.UTF8Encoding($false)))

    try {
        # The value is passed on the standard input, so it never appears in
        # the shell history or in the list of running processes.
        $process = Start-Process -FilePath $gh `
            -ArgumentList @("secret", "set", $name, "--repo", $repo) `
            -RedirectStandardInput $tempFile `
            -NoNewWindow -Wait -PassThru

        if ($process.ExitCode -ne 0) {
            Write-Host "Could not set $name." -ForegroundColor Red
            exit 1
        }
    } finally {
        Remove-Item $tempFile -Force -ErrorAction SilentlyContinue
    }

    Write-Host "  set $name" -ForegroundColor Green
}

Write-Host ""
Write-Host "The four secrets are set." -ForegroundColor Green
Write-Host ""
Write-Host "Now open https://github.com/$repo/actions and watch the run."
Write-Host ""
Write-Host "If the deploy step says 'Permission denied (publickey)', the public"
Write-Host "key has not been added to the server yet. Run this on the server as root:"
Write-Host ""

$publicKey = (Get-Content "$keyPath.pub" -Raw).Trim()
$serverCommand = "mkdir -p /home/tii/.ssh && echo '$publicKey' >> /home/tii/.ssh/authorized_keys && chown -R tii:tii /home/tii/.ssh && chmod 700 /home/tii/.ssh && chmod 600 /home/tii/.ssh/authorized_keys"
Write-Host "  $serverCommand"
Write-Host ""
