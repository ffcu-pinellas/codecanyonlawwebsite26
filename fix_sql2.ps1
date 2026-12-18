$lines = Get-Content "C:\Users\USER\Downloads\YourCpaExpert Last Before Hostinger ID verif\yourcpaexpert.sql"
$filtered = $lines | Where-Object { $_ -notmatch '^CREATE DATABASE `yourcpaexpert`' -and $_ -notmatch '^USE `yourcpaexpert`;' }
Set-Content "C:\Users\USER\Downloads\YourCpaExpert Last Before Hostinger ID verif\yourcpaexpert_hostinger.sql" $filtered