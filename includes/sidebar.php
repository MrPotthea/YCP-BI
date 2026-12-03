<?php
$page = $_GET['page'] ?? 'dashboard';
$is_report_active = ($page === 'view_report' || $page === 'report_view' || preg_match('/_view$/', $page));
?>
<aside id="leftsidebar" class="sidebar">
    <div class="user-info">
        <div class="image">
            <img src="images/user.png" width="48" height="48" alt="User" />
        </div>
        <div class="info-container">
            <div class="name">PHUN POTTHEA</div>
            <div class="email">Administrator</div>
            <div class="btn-group user-helper-dropdown">
                <i class="material-icons" data-toggle="dropdown">keyboard_arrow_down</i>
                <ul class="dropdown-menu pull-right">
                    <li><a href="index.php?page=settings"><i class="material-icons">person</i>Profile</a></li>
                    <li><a href="logout.php"><i class="material-icons">exit_to_app</i>Sign Out</a></li>
                </ul>
            </div>
        </div>
    </div>

    <div class="menu">
        <ul class="list">
            <li class="header">MAIN NAVIGATION</li>

            <li class="<?= $page == 'dashboard' ? 'active' : '' ?>">
                <a href="index.php?page=dashboard">
                    <i class="material-icons">dashboard</i><span>Dashboard</span>
                </a>
            </li>
            <li class="<?= $is_report_active ? 'active' : '' ?>">
                <a href="index.php?page=view_report">
                    <i class="material-icons">assessment</i><span>View Report</span>
                </a>
            </li>
            <li class="<?= $page == 'user_management' ? 'active' : '' ?>">
                <a href="index.php?page=user_management">
                    <i class="material-icons">people</i><span>User Management</span>
                </a>
            </li>
            <li class="<?= $page == 'charts' ? 'active' : '' ?>">
                <a href="index.php?page=charts">
                    <i class="material-icons">insert_chart</i><span>Charts</span>
                </a>
            </li>
            <li class="<?= $page == 'settings' ? 'active' : '' ?>">
                <a href="index.php?page=settings">
                    <i class="material-icons">settings</i><span>Settings</span>
                </a>
            </li>
            <li class="<?= $page == 'help' ? 'active' : '' ?>">
                <a href="index.php?page=help">
                    <i class="material-icons">help</i><span>Help</span>
                </a>
            </li>
        </ul>
    </div>
</aside>