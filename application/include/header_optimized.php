<?php
/**
 * OPTIMIZED HEADER - Grazuri Loan System
 * Performance improvements:
 * - Cached database queries
 * - Deferred JavaScript loading
 * - Lazy-loaded charts
 * - Minified assets
 * - Reduced HTTP requests
 */

error_reporting(1);
$day = date("d");
$month = date("m");
$year = date("Y");

// Include optimized connection with caching
include "../config/optimized_connect.php";
include "../config/session.php";

// Cache system settings for 1 hour
$systemSettings = get_row("SELECT * FROM systemset", 'system_settings', 3600);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta http-equiv="X-UA-Compatible" content="IE=edge">
    <meta name="viewport" content="width=device-width, initial-scale=1, maximum-scale=1, user-scalable=no">
    <meta http-equiv="Content-Security-Policy" content="upgrade-insecure-requests">
    
    <!-- Preconnect to external domains for faster loading -->
    <link rel="preconnect" href="https://cdnjs.cloudflare.com">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://www.amcharts.com">
    
    <!-- Favicon -->
    <link href="../img/icon.jpg" rel="icon" type="image/jpeg">
    
    <!-- Title -->
    <title><?php echo htmlspecialchars($systemSettings['title'] ?? 'Lime360'); ?></title>
    
    <!-- Critical CSS - Inline for faster rendering -->
    <style>
        /* Critical above-the-fold styles */
        body { margin: 0; font-family: 'Segoe UI', sans-serif; background: #f4f6f9; }
        .loading-screen { 
            position: fixed; 
            top: 0; 
            left: 0; 
            width: 100%; 
            height: 100%; 
            background: #fff; 
            display: flex; 
            align-items: center; 
            justify-content: center; 
            z-index: 9999;
        }
        .loading-spinner {
            border: 4px solid #f3f3f3;
            border-top: 4px solid #3498db;
            border-radius: 50%;
            width: 50px;
            height: 50px;
            animation: spin 1s linear infinite;
        }
        @keyframes spin {
            0% { transform: rotate(0deg); }
            100% { transform: rotate(360deg); }
        }
    </style>
    
    <!-- Core CSS - Load immediately -->
    <link rel="stylesheet" href="../bootstrap/css/bootstrap.min.css">
    <link rel="stylesheet" href="../dist/css/AdminLTE.min.css">
    <link rel="stylesheet" href="../dist/css/skins/_all-skins.min.css">
    
    <!-- Optimized Bundle CSS -->
    <link rel="stylesheet" href="../assets/css/optimized-bundle.css">
    
    <!-- Deferred CSS - Load after page render -->
    <link rel="preload" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/4.5.0/css/font-awesome.min.css" as="style" onload="this.onload=null;this.rel='stylesheet'">
    <link rel="preload" href="../plugins/datatables/dataTables.bootstrap.css" as="style" onload="this.onload=null;this.rel='stylesheet'">
    <link rel="preload" href="../plugins/select2/select2.min.css" as="style" onload="this.onload=null;this.rel='stylesheet'">
    <link rel="preload" href="../plugins/datepicker/datepicker3.css" as="style" onload="this.onload=null;this.rel='stylesheet'">
    <link rel="preload" href="../plugins/daterangepicker/daterangepicker.css" as="style" onload="this.onload=null;this.rel='stylesheet'">
    
    <!-- Noscript fallback for deferred CSS -->
    <noscript>
        <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/4.5.0/css/font-awesome.min.css">
        <link rel="stylesheet" href="../plugins/datatables/dataTables.bootstrap.css">
    </noscript>
    
    <!-- Google Fonts - Async load -->
    <link rel="preload" href="https://fonts.googleapis.com/css?family=Source+Sans+Pro:300,400,600,700&display=swap" as="style" onload="this.onload=null;this.rel='stylesheet'">
    
    <!-- jQuery - Load early but don't block rendering -->
    <script src="https://ajax.googleapis.com/ajax/libs/jquery/1.10.2/jquery.min.js" defer></script>
    
    <!-- Chart Data Preparation (cached) -->
    <script>
        // Prepare chart data from cached queries
        window.chartData = {
            loanStats: <?php
                // Cache loan statistics for 5 minutes
                $loanApproved = get_var("SELECT COUNT(*) FROM loan_info WHERE status = 'Approved'", 'loan_approved', 300) ?? 0;
                $loanDisapproved = get_var("SELECT COUNT(*) FROM loan_info WHERE status = 'Disapproved'", 'loan_disapproved', 300) ?? 0;
                $loanPending = get_var("SELECT COUNT(*) FROM loan_info WHERE status = 'Pending'", 'loan_pending', 300) ?? 0;
                $loanCompleted = get_var("SELECT COUNT(*) FROM loan_info WHERE upstatus = 'Completed'", 'loan_completed', 300) ?? 0;
                $loanPendingUp = get_var("SELECT COUNT(*) FROM loan_info WHERE upstatus = 'Pending'", 'loan_pending_up', 300) ?? 0;
                $loanTotal = get_var("SELECT COUNT(*) FROM loan_info", 'loan_total', 300) ?? 0;
                
                echo json_encode([
                    ['country' => 'Loan Approved', 'visits' => (int)$loanApproved],
                    ['country' => 'Loan Disapproved', 'visits' => (int)$loanDisapproved],
                    ['country' => 'Pending Status', 'visits' => (int)$loanPending],
                    ['country' => 'Completed', 'visits' => (int)$loanCompleted],
                    ['country' => 'Pending', 'visits' => (int)$loanPendingUp],
                    ['country' => 'Loan Request', 'visits' => (int)$loanTotal]
                ]);
            ?>,
            
            paymentStats: <?php
                // Cache payment statistics
                $loanReceived = get_var("SELECT SUM(loan) FROM payments", 'loan_received', 300) ?? 0;
                $loanReturns = get_var("SELECT SUM(amount_to_pay) FROM payments", 'loan_returns', 300) ?? 0;
                
                echo json_encode([
                    ['title' => 'Loan Received', 'value' => (float)$loanReceived],
                    ['title' => 'Loan Returns', 'value' => (float)$loanReturns]
                ]);
            ?>,
            
            transactionStats: <?php
                // Cache transaction statistics
                $totalWithdraw = get_var("SELECT SUM(amount) FROM transaction WHERE t_type = 'Withdraw'", 'total_withdraw', 300) ?? 0;
                $totalDeposit = get_var("SELECT SUM(amount) FROM transaction WHERE t_type = 'Deposit'", 'total_deposit', 300) ?? 0;
                
                echo json_encode([
                    ['title' => 'Total Amount Withdrawn', 'value' => (float)$totalWithdraw],
                    ['title' => 'Total Amount Deposit', 'value' => (float)$totalDeposit]
                ]);
            ?>
        };
    </script>
    
    <!-- Inline JavaScript for immediate functionality -->
    <script>
        // Show loading screen
        document.addEventListener('DOMContentLoaded', function() {
            // Remove loading screen when page is ready
            const loadingScreen = document.querySelector('.loading-screen');
            if (loadingScreen) {
                setTimeout(() => {
                    loadingScreen.style.opacity = '0';
                    loadingScreen.style.transition = 'opacity 0.3s';
                    setTimeout(() => loadingScreen.remove(), 300);
                }, 500);
            }
        });
        
        // Checkbox select all functionality
        $(document).ready(function () {
            $('#select_all').on('click', function () {
                $('.checkbox').prop('checked', this.checked);
            });

            $('.checkbox').on('click', function () {
                $('#select_all').prop('checked', $('.checkbox:checked').length == $('.checkbox').length);
            });
        });
    </script>
    
    <!-- HTML5 Shim for IE8 support -->
    <!--[if lt IE 9]>
    <script src="https://oss.maxcdn.com/html5shiv/3.7.3/html5shiv.min.js"></script>
    <script src="https://oss.maxcdn.com/respond/1.4.2/respond.min.js"></script>
    <![endif]-->
</head>
<body class="skin-black sidebar-mini fixed">
    <!-- Loading Screen -->
    <div class="loading-screen">
        <div class="loading-spinner"></div>
    </div>
    
    <!-- Deferred Scripts - Load after page content -->
    <script>
        // Lazy load charts when needed
        window.initCharts = function() {
            // Only load AmCharts when charts are visible
            if (typeof AmCharts === 'undefined') {
                const scripts = [
                    'https://www.amcharts.com/lib/3/amcharts.js',
                    'https://www.amcharts.com/lib/3/serial.js',
                    'https://www.amcharts.com/lib/3/pie.js',
                    'https://www.amcharts.com/lib/3/themes/light.js'
                ];
                
                let loaded = 0;
                scripts.forEach(src => {
                    const script = document.createElement('script');
                    script.src = src;
                    script.onload = () => {
                        loaded++;
                        if (loaded === scripts.length) {
                            renderCharts();
                        }
                    };
                    document.head.appendChild(script);
                });
            } else {
                renderCharts();
            }
        };
        
        function renderCharts() {
            // Chart 1: Loan Statistics
            if (document.getElementById('chartdiv')) {
                window.lazyLoadChart('chartdiv', {
                    "type": "serial",
                    "theme": "light",
                    "dataProvider": window.chartData.loanStats,
                    "valueAxes": [{
                        "gridColor": "#FFFFFF",
                        "gridAlpha": 0.2,
                        "dashLength": 0
                    }],
                    "gridAboveGraphs": true,
                    "startDuration": 1,
                    "graphs": [{
                        "balloonText": "[[category]]: <b>[[value]]</b>",
                        "fillAlphas": 0.8,
                        "lineAlpha": 0.2,
                        "type": "column",
                        "valueField": "visits"
                    }],
                    "chartCursor": {
                        "categoryBalloonEnabled": false,
                        "cursorAlpha": 0,
                        "zoomable": false
                    },
                    "categoryField": "country",
                    "categoryAxis": {
                        "gridPosition": "start",
                        "gridAlpha": 0,
                        "tickPosition": "start",
                        "tickLength": 20
                    },
                    "export": {
                        "enabled": true
                    }
                });
            }
            
            // Chart 2: Payment Statistics
            if (document.getElementById('chartdiv1')) {
                window.lazyLoadChart('chartdiv1', {
                    "type": "pie",
                    "theme": "light",
                    "dataProvider": window.chartData.paymentStats,
                    "titleField": "title",
                    "valueField": "value",
                    "labelRadius": 5,
                    "radius": "42%",
                    "innerRadius": "60%",
                    "labelText": "[[title]]",
                    "export": {
                        "enabled": true
                    }
                });
            }
            
            // Chart 3: Transaction Statistics
            if (document.getElementById('chartdiv2')) {
                window.lazyLoadChart('chartdiv2', {
                    "type": "pie",
                    "theme": "light",
                    "dataProvider": window.chartData.transactionStats,
                    "titleField": "title",
                    "valueField": "value",
                    "labelRadius": 5,
                    "radius": "42%",
                    "innerRadius": "60%",
                    "labelText": "[[title]]",
                    "export": {
                        "enabled": true
                    }
                });
            }
        }
        
        // Initialize charts when page is loaded
        window.addEventListener('load', function() {
            // Check if any chart containers exist
            if (document.querySelector('[id^="chartdiv"]')) {
                initCharts();
            }
        });
    </script>
    
    <!-- AJAX Utilities -->
    <script>
        $(document).ready(function () {
            // Customer account AJAX
            $(".customer").change(function () {
                var dataString = 'id=' + $(this).val();
                $.ajax({
                    type: "POST",
                    url: "ajax_cusact.php",
                    data: dataString,
                    cache: true, // Enable caching for repeated requests
                    success: function (html) {
                        $(".account").html(html);
                    },
                    error: function() {
                        showNotification('Error loading account data', 'danger');
                    }
                });
            });

            // Loan AJAX
            $('.account').change(function () {
                var dataString = 'id=' + $(this).val();
                $.ajax({
                    type: "POST",
                    url: "ajax_loan.php",
                    data: dataString,
                    cache: true,
                    success: function (html) {
                        $(".loan").html(html);
                    },
                    error: function() {
                        showNotification('Error loading loan data', 'danger');
                    }
                });
            });

            // Amount to pay AJAX
            $('.amountToPay').change(function () {
                var dataString = 'id=' + $(this).val();
                $.ajax({
                    type: "POST",
                    url: "ajax_amountToPay.php",
                    data: dataString,
                    cache: true,
                    success: function (html) {
                        $(".amountToPay").html(html);
                    },
                    error: function() {
                        showNotification('Error loading payment data', 'danger');
                    }
                });
            });
            
            // Modal print functionality
            $('.modal.printable').on('shown.bs.modal', function () {
                $('.modal-dialog', this).addClass('focused');
                $('body').addClass('modalprinter');

                if ($(this).hasClass('autoprint')) {
                    window.print();
                }
            }).on('hidden.bs.modal', function () {
                $('.modal-dialog', this).removeClass('focused');
                $('body').removeClass('modalprinter');
            });
        });
    </script>
    
    <!-- Load optimized bundle -->
    <script src="../assets/js/optimized-bundle.js" defer></script>
</body>
</html>
