<?php
// config/header.php
if (session_status() === PHP_SESSION_NONE) session_start();

// Determine base path (works in subfolders)
$base = '';
$depth = substr_count(str_replace($_SERVER['DOCUMENT_ROOT'], '', __FILE__), '/') - 2;
for ($i = 0; $i < $depth; $i++) $base .= '../';
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= $page_title ?? 'Barangay Management System' ?></title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Syne:wght@400;600;700;800&family=DM+Sans:ital,opsz,wght@0,9..40,300;0,9..40,400;0,9..40,500;1,9..40,300&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="<?= $base ?>style.css">
</head>
<body>
