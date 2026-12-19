<?php
// user/admin_dashboard.php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
define('ONEFATE_ADMIN', true); 

// 🔗 DATABASE CONNECTION
if (!isset($conn)) {
    if (file_exists('../config/db.php')) { require_once '../config/db.php'; } 
    elseif (file_exists('config/db.php')) { require_once 'config/db.php'; }
}

$page = isset($_GET['page']) ? $_GET['page'] : 'dashboard';

// 📊 COUNTERS FETCHING (Dynamic Logic)
$total_users = 0;
$res1 = $conn->query("SELECT COUNT(*) as total FROM users WHERE role = 'user'");
if ($res1) { $total_users = $res1->fetch_assoc()['total']; }

$active_singles = 0;
$res2 = $conn->query("SELECT COUNT(*) as total FROM users WHERE status = 'active' AND role = 'user'");
if ($res2) { $active_singles = $res2->fetch_assoc()['total']; }

// Dynamic Total Couples
$total_couples_count = 0;
$res_couples = $conn->query("SELECT COUNT(*) as total FROM couples_status");
if ($res_couples) { $total_couples_count = $res_couples->fetch_assoc()['total']; }

// Dynamic Total Movies
$total_movies_count = 0;
$res_movies = $conn->query("SELECT COUNT(*) as total FROM movies");
if ($res_movies) { $total_movies_count = $res_movies->fetch_assoc()['total']; }

$total_posts_count = 0;
$res_posts = $conn->query("SELECT COUNT(*) as total FROM posts");
if ($res_posts) { $total_posts_count = $res_posts->fetch_assoc()['total']; }

// Dynamic Gender Counts for Chart
$active_male = 0;
$active_female = 0;
$res_gender = $conn->query("SELECT gender, COUNT(*) as count FROM users WHERE status = 'active' AND role = 'user' GROUP BY gender");
if ($res_gender) {
    while ($row = $res_gender->fetch_assoc()) {
        if (strtolower($row['gender']) == 'male') $active_male = $row['count'];
        if (strtolower($row['gender']) == 'female') $active_female = $row['count'];
    }
}

$pending_reports_count = 0;
$res_reports = $conn->query("SELECT COUNT(*) as total FROM reports WHERE status = 'PENDING'");
if ($res_reports) { $pending_reports_count = $res_reports->fetch_assoc()['total']; }

$recent_users = [];
$res3 = $conn->query("SELECT username, email, status FROM users WHERE role = 'user' ORDER BY id DESC LIMIT 3");
if ($res3) {
    while ($row = $res3->fetch_assoc()) { $recent_users[] = $row; }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>OneFate - Admin Dashboard</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.0/dist/chart.umd.min.js"></script>
    <style>
        :root {
            --bg-main: #fcf6f7;        
            --bg-card: #ffffff;        
            --bg-sidebar: #fff0f2;     
            --border-color: #f7d6dc;   
            --primary: #ff477e;        
            --primary-hover: #ff6b95;  
            --text-main: #2d2d2d;      
            --text-muted: #8c8c8c;     
            --success: #2ed573;        
        }

        * { box-sizing: border-box; margin: 0; padding: 0; font-family: 'Segoe UI', Roboto, sans-serif; }
        body { background: var(--bg-main); color: var(--text-main); min-height: 100vh; display: flex; overflow: hidden; }

        /* SIDEBAR STYLING */
        .sidebar { width: 260px; background: var(--bg-sidebar); border-right: 1px solid var(--border-color); display: flex; flex-direction: column; justify-content: space-between; padding: 30px 20px; flex-shrink: 0; transition: all 0.3s ease; z-index: 100; }
        .sidebar-top .brand { color: var(--primary); font-size: 26px; font-weight: 800; text-decoration: none; display: block; margin-bottom: 40px; padding-left: 10px; }
        .sidebar-menu { display: flex; flex-direction: column; gap: 8px; }
        .menu-link { display: flex; align-items: center; justify-content: space-between; color: #666666; text-decoration: none; padding: 12px 16px; border-radius: 12px; font-size: 14px; font-weight: 600; transition: all 0.2s ease; }
        .menu-link-inner { display: flex; align-items: center; gap: 14px; }
        .menu-link i { font-size: 18px; width: 24px; text-align: center; color: #888888; }
        .menu-link:hover, .menu-link.active { color: var(--primary); background: #ffe3e7; }
        .menu-link.active i { color: var(--primary); }
        .menu-link.logout-btn { color: var(--primary); margin-top: 20px; justify-content: flex-start; gap: 14px; }
        .menu-link.logout-btn:hover { background: #ffd1d9; }
        .noti-badge { background: var(--primary); color: white; font-size: 11px; padding: 2px 8px; border-radius: 20px; font-weight: 700; }

        .admin-profile { background: #ffffff; padding: 14px; border-radius: 14px; display: flex; align-items: center; gap: 12px; border: 1px solid var(--border-color); }
        .admin-profile .avatar { width: 40px; height: 40px; background: #ffe3e7; border-radius: 50%; display: flex; align-items: center; justify-content: center; color: var(--primary); }
        .admin-profile .details h4 { font-size: 14px; font-weight: 600; color: var(--text-main); }
        .admin-profile .details span { font-size: 11px; color: var(--success); display: flex; align-items: center; gap: 4px; font-weight: 600; }

        /* MAIN LAYOUT STYLING */
        .main-content { flex: 1; display: flex; flex-direction: column; height: 100vh; overflow: hidden; background: var(--bg-main); }
        .top-header { background: var(--bg-card); border-bottom: 1px solid var(--border-color); padding: 16px 30px; display: flex; justify-content: space-between; align-items: center; }
        .toggle-sidebar-btn { background: none; border: none; color: var(--text-main); font-size: 20px; cursor: pointer; display: none; }
        .header-title h2 { font-size: 20px; font-weight: 700; color: var(--text-main); }
        .workspace { flex: 1; padding: 30px; overflow-y: auto; }

        /* COUNTER CARDS */
        .stats-grid { display: grid; grid-template-columns: repeat(auto-fit, minmax(180px, 1fr)); gap: 15px; margin-bottom: 30px; }
        .stat-card { background: var(--bg-card); border: 1px solid var(--border-color); border-radius: 16px; padding: 20px; display: flex; justify-content: space-between; align-items: center; box-shadow: 0 4px 15px rgba(255, 71, 126, 0.04); }
        .stat-info h3 { font-size: 12px; color: var(--text-muted); text-transform: uppercase; margin-bottom: 8px; font-weight: 700; }
        .stat-info p { font-size: 26px; font-weight: 700; color: var(--text-main); }
        .stat-icon { width: 46px; height: 46px; border-radius: 12px; background: rgba(255, 71, 126, 0.1); color: var(--primary); display: flex; justify-content: center; align-items: center; font-size: 18px; }

        .dashboard-row-grid { display: grid; grid-template-columns: 2fr 1fr; gap: 24px; margin-bottom: 20px; align-items: start; }
        .table-section { background: var(--bg-card); border: 1px solid var(--border-color); border-radius: 20px; padding: 24px; box-shadow: 0 4px 15px rgba(255, 71, 126, 0.04); }
        .table-section .table-header { display: flex; justify-content: space-between; align-items: center; margin-bottom: 20px; }
        .table-section .table-header h3 { font-size: 16px; font-weight: 700; color: var(--text-main); }
        .table-responsive { width: 100%; overflow-x: auto; }
        table { width: 100%; border-collapse: collapse; text-align: left; font-size: 14px; }
        table th { background: #fdf2f4; padding: 14px 16px; color: var(--primary); font-weight: 700; border-bottom: 1px solid var(--border-color); }
        table td { padding: 14px 16px; border-bottom: 1px solid #fef0f2; color: var(--text-main); vertical-align: middle; }

        .status-badge { padding: 4px 10px; border-radius: 20px; font-size: 12px; font-weight: 600; display: inline-block; }
        .status-badge.active { background: rgba(46, 213, 115, 0.15); color: #21b85e; }
        .status-badge.pending { background: rgba(255, 165, 0, 0.15); color: #ffa500; }

        .workspace::-webkit-scrollbar { width: 6px; }
        .workspace::-webkit-scrollbar-track { background: var(--bg-main); }
        .workspace::-webkit-scrollbar-thumb { background: #e0b6bd; border-radius: 10px; }

        @media (max-width: 1100px) { .dashboard-row-grid { grid-template-columns: 1fr; } }
        @media (max-width: 860px) {
            .sidebar { position: absolute; left: -260px; top: 0; bottom: 0; }
            .sidebar.open { left: 0; }
            .toggle-sidebar-btn { display: block; }
        }
    </style>
</head>
<body>

    <aside class="sidebar" id="sidebar">
        <div class="sidebar-top">
            <a href="admin_dashboard.php?page=dashboard" class="brand">OneFate Admin</a>
            <nav class="sidebar-menu">
                <a href="admin_dashboard.php?page=dashboard" class="menu-link <?php echo ($page === 'dashboard') ? 'active' : ''; ?>">
                    <span class="menu-link-inner"><i class="fa-solid fa-chart-pie"></i> Dashboard</span>
                </a>
                <a href="admin_dashboard.php?page=users" class="menu-link <?php echo ($page === 'users') ? 'active' : ''; ?>">
                    <span class="menu-link-inner"><i class="fa-solid fa-users"></i> Manage Users</span>
                </a>
                <a href="admin_dashboard.php?page=manage_movies" class="menu-link <?php echo ($page === 'manage_movies') ? 'active' : ''; ?>">
                    <span class="menu-link-inner"><i class="fa-solid fa-film"></i> Manage Movies</span>
                </a>
                <a href="admin_dashboard.php?page=posts" class="menu-link <?php echo ($page === 'posts') ? 'active' : ''; ?>">
                    <span class="menu-link-inner"><i class="fa-solid fa-file-lines"></i> Manage Posts</span>
                </a>
                <a href="admin_dashboard.php?page=post" class="menu-link <?php echo ($page === 'post') ? 'active' : ''; ?>">
                    <span class="menu-link-inner"><i class="fa-solid fa-plus-circle"></i> Create Post</span>
                </a>
                <a href="admin_dashboard.php?page=announcement" class="menu-link <?php echo ($page === 'announcement') ? 'active' : ''; ?>">
                    <span class="menu-link-inner"><i class="fa-solid fa-bullhorn"></i> Announcement</span>
                </a>
                <a href="admin_dashboard.php?page=manage_keywords" class="menu-link <?php echo ($page === 'manage_keywords') ? 'active' : ''; ?>">
                    <span class="menu-link-inner"><i class="fa-solid fa-shield-halved"></i> Keyword Filter</span>
                </a>
                <a href="admin_dashboard.php?page=reports" class="menu-link <?php echo ($page === 'reports') ? 'active' : ''; ?>">
                    <span class="menu-link-inner"><i class="fa-solid fa-flag"></i> Reports & Flags</span>
                    <?php if ($pending_reports_count > 0): ?>
                        <span class="noti-badge"><?php echo $pending_reports_count; ?></span>
                    <?php endif; ?>
                </a>
                <a href="../auth/logout.php" class="menu-link logout-btn"><i class="fa-solid fa-right-from-bracket"></i> Logout</a>
            </nav>
        </div>
        <div class="admin-profile">
            <div class="avatar"><i class="fa-solid fa-user-shield"></i></div>
            <div class="details">
                <h4>Super Admin</h4>
                <span><i class="fa-solid fa-circle" style="font-size: 6px;"></i> System Online</span>
            </div>
        </div>
    </aside>

    <main class="main-content">
        <header class="top-header">
            <button class="toggle-sidebar-btn" id="toggleSidebar"><i class="fa-solid fa-bars"></i></button>
            <div class="header-title">
                <h2>
                    <?php 
                        if ($page === 'users') { echo 'User Management System'; }
                        elseif ($page === 'manage_movies') { echo 'Movie Dates Directory System'; } 
                        elseif ($page === 'posts') { echo 'Post Management System'; }
                        elseif ($page === 'post') { echo 'Create New Post'; }
                        elseif ($page === 'notifications') { echo 'Notifications Hub'; }
                        elseif ($page === 'reports') { echo 'Reports & Flags Management'; } 
                        elseif ($page === 'announcement') { echo 'Broadcast Global Announcement'; } 
                        elseif ($page === 'manage_keywords') { echo 'Banned Keywords Management'; }
                        else { echo 'Dashboard Overview'; }
                    ?>
                </h2>
            </div>
            <div style="font-size: 14px; color: var(--text-muted);">
                <i class="fa-regular fa-calendar-days"></i> <span><?php echo date('F Y'); ?></span>
            </div>
        </header>

        <div class="workspace">
            <?php 
            if ($page === 'users') { include_once 'user_management_component.php'; } 
            elseif ($page === 'manage_movies') { include_once 'manage_movies.php'; }
            elseif ($page === 'notifications') { include_once 'noti.php'; }
            elseif ($page === 'posts') { include_once 'post_management.php'; } 
            elseif ($page === 'post') { include './posts.php'; }
            elseif ($page === 'reports') { include_once 'reports.php'; } 
            elseif ($page === 'announcement') { include_once 'announcement_panel.php'; } 
            elseif ($page === 'manage_keywords') { include_once 'manage_keywords.php'; }
            else {
            ?>
                <section class="stats-grid">
                    <div class="stat-card">
                        <div class="stat-info"><h3>Total Users</h3><p><?php echo number_format($total_users); ?></p></div>
                        <div class="stat-icon"><i class="fa-solid fa-users"></i></div>
                    </div>
                    <div class="stat-card">
                        <div class="stat-info"><h3>Active Singles</h3><p><?php echo number_format($active_singles); ?></p></div>
                        <div class="stat-icon" style="background: rgba(46, 213, 115, 0.1); color: var(--success);"><i class="fa-solid fa-fire"></i></div>
                    </div>
                    <div class="stat-card">
                        <div class="stat-info"><h3>Total Couples</h3><p><?php echo number_format($total_couples_count); ?></p></div>
                        <div class="stat-icon" style="background: rgba(255, 71, 126, 0.1); color: #ff477e;"><i class="fa-solid fa-heart"></i></div>
                    </div>
                    <div class="stat-card">
                        <div class="stat-info"><h3>Total Movies</h3><p><?php echo number_format($total_movies_count); ?></p></div>
                        <div class="stat-icon" style="background: rgba(54, 162, 235, 0.1); color: #36a2eb;"><i class="fa-solid fa-film"></i></div>
                    </div>
                    <div class="stat-card">
                        <div class="stat-info"><h3>Total Posts</h3><p><?php echo number_format($total_posts_count); ?></p></div>
                        <div class="stat-icon"><i class="fa-solid fa-images"></i></div>
                    </div>
                </section>

                <div class="dashboard-row-grid">
                    <section class="table-section">
                        <div class="table-header">
                            <h3>Recent User Registrations</h3>
                            <a href="admin_dashboard.php?page=users" style="color: var(--primary); text-decoration: none; font-size: 13px; font-weight: 600;">View All</a>
                        </div>
                        <div class="table-responsive">
                            <table>
                                <thead>
                                    <tr><th>Name</th><th>Email</th><th>Status</th></tr>
                                </thead>
                                <tbody>
                                    <?php if (count($recent_users) > 0): ?>
                                        <?php foreach ($recent_users as $user): ?>
                                            <tr>
                                                <td><?php echo htmlspecialchars($user['username']); ?></td>
                                                <td><?php echo htmlspecialchars($user['email']); ?></td>
                                                <td><span class="status-badge <?php echo ($user['status'] === 'active') ? 'active' : 'pending'; ?>"><?php echo htmlspecialchars($user['status']); ?></span></td>
                                            </tr>
                                        <?php endforeach; ?>
                                    <?php else: ?>
                                        <tr><td colspan="3" style="text-align: center; color: var(--text-muted); padding: 20px;">User အသစ်မရှိသေးပါ။</td></tr>
                                    <?php endif; ?>
                                </tbody>
                            </table>
                        </div>
                    </section>

                    <section class="table-section" style="display: flex; flex-direction: column; justify-content: space-between;">
                        <div class="table-header" style="margin-bottom: 15px;">
                            <h3><i class="fa-solid fa-chart-pie" style="color: var(--primary);"></i> Active Singles</h3>
                        </div>
                        <div style="position: relative; width: 100%; height: 200px; display: flex; justify-content: center; align-items: center;">
                            <canvas id="activeUsersGenderChart"></canvas>
                        </div>
                    </section>
                </div>
            <?php } ?>
        </div>
    </main>

    <script>
        const toggleBtn = document.getElementById('toggleSidebar');
        const sidebar = document.getElementById('sidebar');
        toggleBtn.addEventListener('click', (e) => {
            sidebar.classList.toggle('open');
            e.stopPropagation();
        });
        document.addEventListener('click', (e) => {
            if (sidebar.classList.contains('open') && !sidebar.contains(e.target) && e.target !== toggleBtn && !toggleBtn.contains(e.target)) {
                sidebar.classList.remove('open');
            }
        });

        <?php if ($page === 'dashboard'): ?>
        document.addEventListener("DOMContentLoaded", function() {
            const ctx = document.getElementById('activeUsersGenderChart').getContext('2d');
            new Chart(ctx, {
                type: 'doughnut',
                data: {
                    labels: ['Male ♂', 'Female ♀'],
                    datasets: [{
                        data: [<?php echo $active_male; ?>, <?php echo $active_female; ?>],
                        backgroundColor: ['#36a2eb', '#ff477e'],
                        borderWidth: 2,
                        borderColor: '#ffffff'
                    }]
                },
                options: {
                    responsive: true,
                    maintainAspectRatio: false,
                    plugins: { legend: { position: 'bottom' } },
                    cutout: '65%'
                }
            });
        });
        <?php endif; ?>
    </script>
</body>
</html>