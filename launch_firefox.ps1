# PowerShell script to open project in Firefox
$uri = "http://localhost/wow/"
Start-Process -FilePath "firefox" -ArgumentList $uri
