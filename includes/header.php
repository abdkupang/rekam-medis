<?php 
require_once __DIR__ . '/../config/auth.php';
require_once __DIR__ . '/../config/database.php';

$currentPage = basename($_SERVER['PHP_SELF'], '.php');
$role = getUserRole();
$username = getUserName();
$initials = strtoupper(substr($username, 0, 2));
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="description" content="Sistem Informasi Rekam Medis - RS Sinar Kasih Tana Toraja">
    <title><?= $pageTitle ?? 'Dashboard' ?> — SIMRS Sinar Kasih</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css">
    <link rel="stylesheet" href="../assets/css/style.css">
    <script>
    // Global Search Functionality
    function tableSearch(inputId, tableId) {
        document.addEventListener('DOMContentLoaded', function() {
            const input = document.getElementById(inputId);
            if (!input) return;
            
            input.addEventListener('keyup', function() {
                const filter = this.value.toLowerCase();

                // Desktop: filter table rows
                const table = document.getElementById(tableId);
                if (table) {
                    const rows = table.getElementsByTagName('tr');
                    // Skip header row
                    for (let i = 1; i < rows.length; i++) {
                        const cells = rows[i].getElementsByTagName('td');
                        let found = false;
                        for (let j = 0; j < cells.length; j++) {
                            if (cells[j].textContent.toLowerCase().includes(filter)) {
                                found = true;
                                break;
                            }
                        }
                        rows[i].style.display = found ? '' : 'none';
                    }
                }

                // Mobile: filter card list
                const mobileCards = document.querySelectorAll('.mobile-card-list .m-card');
                mobileCards.forEach(card => {
                    const text = card.textContent.toLowerCase();
                    card.style.display = text.includes(filter) ? '' : 'none';
                });
            });
        });
    }
    </script>
</head>
<body>
<div class="app-wrapper">
