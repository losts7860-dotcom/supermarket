<?php
$command = "mysqldump -u root -pYOURPASSWORD supermarket > backup.sql";
system($command);
echo "Database backup saved.";
?>