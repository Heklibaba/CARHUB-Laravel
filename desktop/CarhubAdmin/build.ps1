$ErrorActionPreference = 'Stop'
$compiler = Join-Path $env:WINDIR 'Microsoft.NET/Framework64/v4.0.30319/csc.exe'
if (-not (Test-Path -LiteralPath $compiler)) {
    throw 'A .NET Framework fordítója nem található. A CarhubAdmin.csproj Visual Studióból is fordítható.'
}
$bin = Join-Path $PSScriptRoot 'bin'
New-Item -ItemType Directory -Force -Path $bin | Out-Null
$files = Get-ChildItem -LiteralPath $PSScriptRoot -Filter '*.cs' | Select-Object -ExpandProperty FullName
& $compiler /nologo /target:winexe /codepage:65001 "/out:$bin/CarhubAdmin.exe" /reference:System.Net.Http.dll /reference:System.Web.Extensions.dll @files
exit $LASTEXITCODE
