<?php
$currentPage = basename($_SERVER['PHP_SELF']);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>UNIMAS Campus Equipment Loan Management System</title>
    <link rel="stylesheet" href="assets/style.css">
</head>
<body>
<header class="topbar">
    <div class="topbar-inner">
        <div class="brand">
            <div class="brand-badge">UNIMAS</div>
            <div>
                <h1>Campus Equipment Loan System</h1>
                <p>TMF2034 Database Concept &amp; Design &bull; Group G05</p>
            </div>
        </div>
        <nav class="nav">
            <a href="index.php" class="<?= $currentPage === 'index.php' ? 'active' : '' ?>">Dashboard</a>
            <a href="borrowers.php" class="<?= $currentPage === 'borrowers.php' ? 'active' : '' ?>">Borrowers</a>
            <a href="equipment.php" class="<?= $currentPage === 'equipment.php' ? 'active' : '' ?>">Equipment</a>
            <a href="officers.php" class="<?= $currentPage === 'officers.php' ? 'active' : '' ?>">Officers</a>
            <a href="loans.php" class="<?= $currentPage === 'loans.php' ? 'active' : '' ?>">Loans &amp; Returns</a>
            <a href="reports.php" class="<?= $currentPage === 'reports.php' ? 'active' : '' ?>">Reports</a>
        </nav>
    </div>
</header>
<main class="container">
