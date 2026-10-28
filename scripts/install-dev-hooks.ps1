#Requires -Version 5.1
<#
.SYNOPSIS
  Installs gitleaks locally and wires the repo pre-commit hook (gitleaks + Semgrep).

.DESCRIPTION
  - Downloads gitleaks v8.30.1 into .tools/ (gitignored)
  - Copies githooks/pre-commit into .git/hooks/pre-commit
  - Checks for Semgrep CLI or Docker (Semgrep on native Windows is limited; Docker is preferred)

  Optional: pip install pre-commit && pre-commit install  (uses .pre-commit-config.yaml)
#>
$ErrorActionPreference = "Stop"
$Root = Split-Path -Parent (Split-Path -Parent $MyInvocation.MyCommand.Path)
if (-not (Test-Path (Join-Path $Root ".git"))) {
    $Root = (git -C (Split-Path -Parent $MyInvocation.MyCommand.Path) rev-parse --show-toplevel 2>$null)
}
if (-not $Root) { throw "Not inside a git repository." }

$Tools = Join-Path $Root ".tools"
New-Item -ItemType Directory -Force -Path $Tools | Out-Null

$GitleaksVersion = "8.30.1"
$ZipName = "gitleaks_${GitleaksVersion}_windows_x64.zip"
$Url = "https://github.com/gitleaks/gitleaks/releases/download/v$GitleaksVersion/$ZipName"
$ZipPath = Join-Path $Tools $ZipName
$ExePath = Join-Path $Tools "gitleaks.exe"

if (-not (Test-Path $ExePath)) {
    Write-Host "Downloading gitleaks v$GitleaksVersion…"
    Invoke-WebRequest -Uri $Url -OutFile $ZipPath -UseBasicParsing
    Expand-Archive -Path $ZipPath -DestinationPath $Tools -Force
    Remove-Item $ZipPath -Force -ErrorAction SilentlyContinue
    if (-not (Test-Path $ExePath)) {
        throw "gitleaks.exe not found after extract."
    }
    Write-Host "Installed: $ExePath"
} else {
    Write-Host "gitleaks already present: $ExePath"
}

& $ExePath version

$HookSrc = Join-Path $Root "githooks\pre-commit"
$HookDst = Join-Path $Root ".git\hooks\pre-commit"
if (-not (Test-Path $HookSrc)) { throw "Missing $HookSrc" }
Copy-Item -Path $HookSrc -Destination $HookDst -Force
# Normalize LF for Git Bash on Windows
$content = [IO.File]::ReadAllText($HookDst) -replace "`r`n", "`n"
[IO.File]::WriteAllText($HookDst, $content)
Write-Host "Installed git hook: $HookDst"

$semgrep = Get-Command semgrep -ErrorAction SilentlyContinue
$semgrepPy = Join-Path $env:LOCALAPPDATA "Programs\Python\Python312\Scripts\semgrep.exe"
$docker = Get-Command docker -ErrorAction SilentlyContinue
if ($semgrep) {
    Write-Host "Semgrep CLI found: $($semgrep.Source)"
} elseif (Test-Path $semgrepPy) {
    Write-Host "Semgrep CLI found: $semgrepPy"
} elseif ($docker) {
    Write-Host "Semgrep CLI not found; pre-commit will use Docker image semgrep/semgrep:1.182.0"
    Write-Host "Pulling Semgrep image (optional, first commit may be slower)…"
    docker pull semgrep/semgrep:1.182.0
} else {
    $py = Join-Path $env:LOCALAPPDATA "Programs\Python\Python312\python.exe"
    if (Test-Path $py) {
        Write-Host "Installing Semgrep via pip…"
        & $py -m pip install "semgrep==1.182.0"
    } else {
        Write-Warning @"
Neither Semgrep CLI nor Docker found.
Install one of:
  - winget install Python.Python.3.12  then re-run this script, or
  - Docker Desktop, or
  - pip install semgrep
The pre-commit hook will fail until Semgrep is available.
"@
    }
}

Write-Host ""
Write-Host "Done. Test with: git hook run pre-commit"
Write-Host "Optional alternative: pip install pre-commit && pre-commit install"
