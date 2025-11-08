# Build script for LDHyperlink WordPress Plugin
# Creates a zip file ready for upload via wp-admin (single-file plugin format)

$pluginFile = "ldhyperlink.php"
$version = "1.0"
$distDir = "dist"

# Clean up previous builds
if (Test-Path $distDir) {
    Remove-Item -Recurse -Force $distDir
}

# Create dist directory
New-Item -ItemType Directory -Path $distDir | Out-Null

# Create the zip file with just the PHP file
$zipPath = "$distDir\ldhyperlink-$version.zip"
Compress-Archive -Path $pluginFile -DestinationPath $zipPath -Force

Write-Host "Copied $pluginFile"

Write-Host ""
Write-Host "Build complete!"
Write-Host "Plugin packaged: $zipPath"
Write-Host ""
Write-Host "Single-file plugin format - upload via WordPress Admin - Plugins - Add New - Upload Plugin"
