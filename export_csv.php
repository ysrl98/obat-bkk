<?php
declare(strict_types=1);

$qs = $_SERVER['QUERY_STRING'] ?? '';
header('Location: export_excel.php' . ($qs !== '' ? ('?' . $qs) : ''));
exit;
