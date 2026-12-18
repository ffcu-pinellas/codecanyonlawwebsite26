$c = Get-Content "C:\Users\USER\Downloads\YourCpaExpert Last Before Hostinger ID verif\yourcpaexpert.sql" -Raw
$c = $c -replace '(?mi)^CREATE DATABASE `yourcpaexpert`\s+/\*.*?\*/\s*;\s*`r?`n', ''
$c = $c -replace '(?mi)^USE `yourcpaexpert`;\s*`r?`n', ''
Set-Content "C:\Users\USER\Downloads\YourCpaExpert Last Before Hostinger ID verif\yourcpaexpert_hostinger.sql" $c