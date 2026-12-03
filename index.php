<?php
include("database/connect.php");

// Core pages (fixed list)
$core_pages = ['dashboard','view_report','user_management','charts','settings','help','report_view'];

$core_titles = [
    'dashboard'       => 'Dashboard',
    'view_report'     => 'View Report',
    'user_management' => 'User Management',
    'charts'          => 'Charts',
    'settings'        => 'Settings',
    'help'            => 'Help',
    'report_view'     => 'Report View'
];

// Keep only letters, numbers and underscore
$page = preg_replace('/[^a-zA-Z0-9_]/', '', $_GET['page'] ?? 'dashboard');

// Report pages: any "xxx_view" that has a file in /pages
$is_report_page = !in_array($page, $core_pages, true)
    && preg_match('/_view$/', $page)
    && is_file(__DIR__ . '/pages/' . $page . '.php');

if (!in_array($page, $core_pages, true) && !$is_report_page) {
    $page = 'dashboard';
}

$page_title = $core_titles[$page] ?? ucwords(str_replace('_', ' ', $page));
?>
<!DOCTYPE html>
<html>
<head>
    <meta charset="UTF-8">
    <meta http-equiv="X-UA-Compatible" content="IE=Edge">
    <meta content="width=device-width, initial-scale=1, maximum-scale=1, user-scalable=no" name="viewport">
    <title><?= htmlspecialchars($page_title) ?> | YCP Report</title>
    <link rel="icon" href="favicon.ico" type="image/x-icon">

    <link href="https://fonts.googleapis.com/css?family=Roboto:400,700&subset=latin,cyrillic-ext" rel="stylesheet" type="text/css">
    <link href="https://fonts.googleapis.com/icon?family=Material+Icons" rel="stylesheet" type="text/css">

    <link href="plugins/bootstrap/css/bootstrap.css" rel="stylesheet">
    <link href="plugins/node-waves/waves.css" rel="stylesheet" />
    <link href="plugins/animate-css/animate.css" rel="stylesheet" />
    <link href="plugins/morrisjs/morris.css" rel="stylesheet" />
    <link href="css/style.css" rel="stylesheet">
    <link href="css/themes/all-themes.css" rel="stylesheet" />

    <style>
        /* Custom styling for the Page Loader */
        .page-loader-wrapper {
            background: #fff;
            z-index: 99999; /* Ensure it stays on top */
        }
        
        .page-loader-wrapper .loader {
            text-align: center;
            display: flex;
            flex-direction: column;
            align-items: center;
            justify-content: center;
        }

        /* Adjust the logo size */
        .page-loader-wrapper .loader img.custom-logo {
            max-width: 150px;
            margin-bottom: 20px;
            animation: pulse 1.5s infinite ease-in-out;
        }

        /* Style the text */
        .page-loader-wrapper .loader p {
            color: #2a7da8;
            font-weight: 600;
            font-size: 14px;
            letter-spacing: 1px;
            margin-top: 15px;
            text-transform: uppercase;
        }

        /* Simple pulse animation for the logo */
        @keyframes pulse {
            0% { transform: scale(1); opacity: 1; }
            50% { transform: scale(1.05); opacity: 0.8; }
            100% { transform: scale(1); opacity: 1; }
        }
    </style>

    <?php if ($page === 'view_report'): ?>
        <style>
            /* KEEP your existing view_report <style> block here, unchanged */
        </style>
    <?php endif; ?>
</head>

<body class="theme-red">
    <!-- Updated Loader -->
    <div class="page-loader-wrapper">
        <div class="loader">
            <!-- Preloader Spinner -->
            <div class="preloader">
                <div class="spinner-layer pl-blue">
                    <div class="circle-clipper left"><div class="circle"></div></div>
                    <div class="circle-clipper right"><div class="circle"></div></div>
                </div>
            </div>
            
            <!-- Logo & Text -->
            <img src="icon_ycp.png" alt="YCP Logo" class="custom-logo">
            <p>Please wait...</p>
        </div>
    </div>

    <div class="overlay"></div>

    <div class="search-bar">
        <div class="search-icon"><i class="material-icons">search</i></div>
        <input type="text" placeholder="START TYPING...">
        <div class="close-search"><i class="material-icons">close</i></div>
    </div>

    <nav class="navbar">
        <div class="container-fluid">
            <div class="navbar-header">
                <a href="javascript:void(0);" class="navbar-toggle collapsed" data-toggle="collapse" data-target="#navbar-collapse" aria-expanded="false"></a>
                <a href="javascript:void(0);" class="bars"></a>
                <a class="navbar-brand" href="index.php">YCP REPORT DIRECTORY</a>
            </div>
            <div class="collapse navbar-collapse" id="navbar-collapse">
                <ul class="nav navbar-nav navbar-right">
                    <li><a href="javascript:void(0);" class="js-search" data-close="true"><i class="material-icons">search</i></a></li>
                    <!-- KEEP your existing Notifications <li class="dropdown"> block here, unchanged -->
                    <!-- KEEP your existing Tasks <li class="dropdown"> block here, unchanged -->
                    <li class="pull-right"><a href="javascript:void(0);" class="js-right-sidebar" data-close="true"><i class="material-icons">more_vert</i></a></li>
                </ul>
            </div>
        </div>
    </nav>

    <?php include("includes/sidebar.php"); ?>

    <section class="content">
        <div class="container-fluid">
            <?php
            $page_file = __DIR__ . '/pages/' . $page . '.php';
            if (file_exists($page_file)) {
                include $page_file;
            } else {
                echo '<div class="alert alert-danger">Page not found.</div>';
            }
            ?>
        </div>
    </section>

    <script src="plugins/jquery/jquery.min.js"></script>
    <script src="plugins/bootstrap/js/bootstrap.js"></script>
    <script src="plugins/bootstrap-select/js/bootstrap-select.js"></script>
    <script src="plugins/jquery-slimscroll/jquery.slimscroll.js"></script>
    <script src="plugins/node-waves/waves.js"></script>
    <script src="plugins/jquery-countto/jquery.countTo.js"></script>
    <script src="plugins/raphael/raphael.min.js"></script>
    <script src="plugins/morrisjs/morris.js"></script>
    <script src="plugins/chartjs/Chart.bundle.js"></script>
    <script src="plugins/flot-charts/jquery.flot.js"></script>
    <script src="plugins/flot-charts/jquery.flot.resize.js"></script>
    <script src="plugins/flot-charts/jquery.flot.pie.js"></script>
    <script src="plugins/flot-charts/jquery.flot.categories.js"></script>
    <script src="plugins/flot-charts/jquery.flot.time.js"></script>
    <script src="plugins/jquery-sparkline/jquery.sparkline.js"></script>
    <script src="js/admin.js"></script>

    <?php if ($page === 'dashboard'): ?>
        <script src="js/pages/index.js"></script>
    <?php endif; ?>
</body>
</html>