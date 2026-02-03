<?php
// admin.php - Password protected dashboard
session_start();

// Simple authentication (in production, use proper authentication)
$admin_password = '123456'; // Change this to a strong password

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['password'])) {
    if ($_POST['password'] === $admin_password) {
        $_SESSION['admin'] = true;
    } else {
        $error = "Invalid password!";
    }
}

if (!isset($_SESSION['admin'])) {
    ?>
    <!DOCTYPE html>
    <html>
    <head>
        <title>Admin Login</title>
        <style>
            body { font-family: Arial, sans-serif; background: #ffebf3; display: flex; justify-content: center; align-items: center; height: 100vh; }
            .login-box { background: white; padding: 40px; border-radius: 15px; box-shadow: 0 10px 30px rgba(255,105,180,0.2); }
            input[type="password"] { padding: 10px; width: 200px; margin: 10px 0; }
            button { background: #ff1493; color: white; border: none; padding: 10px 20px; border-radius: 5px; cursor: pointer; }
        </style>
    </head>
    <body>
        <div class="login-box">
            <h2>Admin Login</h2>
            <?php if (isset($error)) echo "<p style='color:red'>$error</p>"; ?>
            <form method="POST">
                <input type="password" name="password" placeholder="Enter admin password" required>
                <br>
                <button type="submit">Login</button>
            </form>
        </div>
    </body>
    </html>
    <?php
    exit;
}

// Database connection
$host = 'localhost';
$dbname = 'valentine_db';
$username = 'root';
$password = 'mysql';

try {
    $pdo = new PDO("mysql:host=$host;dbname=$dbname", $username, $password);
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
} catch(PDOException $e) {
    die("Connection failed: " . $e->getMessage());
}

// Get statistics
$stmt = $pdo->query("SELECT COUNT(*) as total_links, SUM(clicked_count) as total_clicks, SUM(accepted) as total_acceptances FROM valentine_links");
$stats = $stmt->fetch();

$stmt = $pdo->query("SELECT * FROM valentine_links ORDER BY created_at DESC LIMIT 100");
$links = $stmt->fetchAll();
?>
<!DOCTYPE html>
<html>
<head>
    <title>Valentine Admin Dashboard</title>
    <style>
        body { font-family: Arial, sans-serif; background: #f5f5f5; margin: 0; padding: 20px; }
        .container { max-width: 1200px; margin: 0 auto; }
        .stats { display: grid; grid-template-columns: repeat(auto-fit, minmax(200px, 1fr)); gap: 20px; margin-bottom: 30px; }
        .stat-card { background: white; padding: 20px; border-radius: 10px; box-shadow: 0 2px 10px rgba(0,0,0,0.1); text-align: center; }
        .stat-card h3 { color: #ff1493; margin: 0 0 10px 0; }
        .stat-card .number { font-size: 32px; font-weight: bold; color: #333; }
        table { width: 100%; background: white; border-radius: 10px; overflow: hidden; box-shadow: 0 2px 10px rgba(0,0,0,0.1); }
        th { background: #ff1493; color: white; padding: 15px; text-align: left; }
        td { padding: 15px; border-bottom: 1px solid #eee; }
        tr:hover { background: #fff5f8; }
        .accepted { color: green; font-weight: bold; }
        .pending { color: #ff9800; }
        .logout { float: right; background: #333; color: white; padding: 10px 20px; text-decoration: none; border-radius: 5px; }
    </style>
</head>
<body>
    <div class="container">
        <h1>💝 Valentine Admin Dashboard <a href="?logout=1" class="logout">Logout</a></h1>
        
        <div class="stats">
            <div class="stat-card">
                <h3>Total Links Created</h3>
                <div class="number"><?php echo $stats['total_links'] ?? 0; ?></div>
            </div>
            <div class="stat-card">
                <h3>Total Clicks</h3>
                <div class="number"><?php echo $stats['total_clicks'] ?? 0; ?></div>
            </div>
            <div class="stat-card">
                <h3>Total Acceptances</h3>
                <div class="number"><?php echo $stats['total_acceptances'] ?? 0; ?></div>
            </div>
            <div class="stat-card">
                <h3>Success Rate</h3>
                <div class="number">
                    <?php 
                    if ($stats['total_links'] > 0) {
                        echo round(($stats['total_acceptances'] / $stats['total_links']) * 100, 1) . '%';
                    } else {
                        echo '0%';
                    }
                    ?>
                </div>
            </div>
        </div>
        
        <h2>Recent Links</h2>
        <table>
            <tr>
                <th>ID</th>
                <th>From</th>
                <th>To</th>
                <th>Clicks</th>
                <th>Status</th>
                <th>Created At</th>
                <th>Accepted At</th>
            </tr>
            <?php foreach ($links as $link): ?>
            <tr>
                <td><?php echo $link['id']; ?></td>
                <td><?php echo htmlspecialchars($link['from_name']); ?></td>
                <td><?php echo htmlspecialchars($link['to_name']); ?></td>
                <td><?php echo $link['clicked_count']; ?></td>
                <td class="<?php echo $link['accepted'] ? 'accepted' : 'pending'; ?>">
                    <?php echo $link['accepted'] ? 'Accepted' : 'Pending'; ?>
                </td>
                <td><?php echo $link['created_at']; ?></td>
                <td><?php echo $link['accepted_at'] ? $link['accepted_at'] : '-'; ?></td>
            </tr>
            <?php endforeach; ?>
        </table>
    </div>
</body>
</html>
<?php
if (isset($_GET['logout'])) {
    session_destroy();
    header('Location: admin.php');
    exit;
}
?>