<?php
session_start();

// 检查是否已登录
if (!isset($_SESSION['admin_logged_in']) || $_SESSION['admin_logged_in'] !== true) {
    // 处理登录请求
    if ($_SERVER['REQUEST_METHOD'] === 'POST') {
        $password = $_POST['password'] ?? '';
        if ($password === 'XYYadmin') {
            $_SESSION['admin_logged_in'] = true;
            header('Location: admin.php');
            exit;
        } else {
            $error_message = '密码错误，请重试';
        }
    }
    
    // 显示登录页面
    ?>
    <!DOCTYPE html>
    <html lang="zh-CN">
    <head>
        <meta charset="UTF-8">
        <meta name="viewport" content="width=device-width, initial-scale=1.0">
        <title>CDN管理 - 登录</title>
        <style>
            * {
                margin: 0;
                padding: 0;
                box-sizing: border-box;
            }

            body {
                font-family: 'Microsoft YaHei', sans-serif;
                background: linear-gradient(135deg, #ff9a9e 0%, #fecfef 50%, #fecfef 100%);
                min-height: 100vh;
                display: flex;
                justify-content: center;
                align-items: center;
            }

            .login-container {
                background: rgba(255, 255, 255, 0.95);
                border-radius: 20px;
                padding: 40px;
                box-shadow: 0 10px 30px rgba(0, 0, 0, 0.1);
                text-align: center;
                max-width: 400px;
                width: 90%;
            }

            .login-title {
                font-size: 2em;
                color: #ff69b4;
                margin-bottom: 10px;
                text-shadow: 2px 2px 4px rgba(255, 105, 180, 0.3);
            }

            .login-subtitle {
                font-size: 1.1em;
                color: #666;
                margin-bottom: 30px;
            }

            .form-group {
                margin-bottom: 20px;
                text-align: left;
            }

            .form-label {
                display: block;
                margin-bottom: 8px;
                color: #333;
                font-weight: 600;
            }

            .form-input {
                width: 100%;
                padding: 12px 15px;
                border: 2px solid #e0e0e0;
                border-radius: 10px;
                font-size: 1em;
                transition: border-color 0.3s ease;
            }

            .form-input:focus {
                outline: none;
                border-color: #ff69b4;
            }

            .btn {
                background: linear-gradient(135deg, #ff69b4, #ff1493);
                color: white;
                border: none;
                padding: 12px 30px;
                border-radius: 25px;
                cursor: pointer;
                font-size: 1.1em;
                font-weight: bold;
                transition: transform 0.3s ease;
                width: 100%;
            }

            .btn:hover {
                transform: translateY(-2px);
            }

            .error-message {
                background: #ffebee;
                border: 1px solid #f44336;
                border-radius: 10px;
                padding: 15px;
                margin-bottom: 20px;
                color: #721c24;
            }

            .anime-elements {
                position: fixed;
                top: 0;
                left: 0;
                width: 100%;
                height: 100%;
                pointer-events: none;
                z-index: -1;
            }

            .floating-heart {
                position: absolute;
                color: rgba(255, 105, 180, 0.3);
                font-size: 20px;
                animation: float 6s ease-in-out infinite;
            }

            .heart1 { left: 5%; animation-delay: 0s; }
            .heart2 { left: 15%; animation-delay: 1s; }
            .heart3 { left: 25%; animation-delay: 2s; }
            .heart4 { left: 35%; animation-delay: 3s; }
            .heart5 { left: 45%; animation-delay: 4s; }
            .heart6 { left: 55%; animation-delay: 5s; }
            .heart7 { left: 65%; animation-delay: 0.5s; }
            .heart8 { left: 75%; animation-delay: 1.5s; }
            .heart9 { left: 85%; animation-delay: 2.5s; }
            .heart10 { left: 95%; animation-delay: 3.5s; }

            @keyframes float {
                0%, 100% { transform: translateY(0px) rotate(0deg); opacity: 0.3; }
                50% { transform: translateY(-20px) rotate(180deg); opacity: 0.6; }
            }
        </style>
    </head>
    <body>
        <div class="anime-elements">
            <div class="floating-heart heart1">❤</div>
            <div class="floating-heart heart2">🌸</div>
            <div class="floating-heart heart3">✨</div>
            <div class="floating-heart heart4">💕</div>
            <div class="floating-heart heart5">🎀</div>
            <div class="floating-heart heart6">💖</div>
            <div class="floating-heart heart7">🌺</div>
            <div class="floating-heart heart8">💝</div>
            <div class="floating-heart heart9">🎭</div>
            <div class="floating-heart heart10">🌟</div>
        </div>

        <div class="login-container">
            <h1 class="login-title">🌸 CDN管理 🌸</h1>
            <p class="login-subtitle">请输入操作密码</p>
            
            <?php if (isset($error_message)): ?>
                <div class="error-message">
                    <?php echo htmlspecialchars($error_message); ?>
                </div>
            <?php endif; ?>

            <form method="POST">
                <div class="form-group">
                    <label class="form-label">操作密码</label>
                    <input type="password" class="form-input" name="password" required placeholder="请输入密码">
                </div>
                
                <button type="submit" class="btn">登录</button>
            </form>
        </div>
    </body>
    </html>
    <?php
    exit;
}

// 处理登出请求
if (isset($_GET['logout'])) {
    session_destroy();
    header('Location: admin.php');
    exit;
}

// 获取访问数据
function getVisitors() {
    $config = include 'config.php';
    
    try {
        $pdo = new PDO(
            "mysql:host={$config['db_host']};dbname={$config['db_name']};charset=utf8mb4",
            $config['db_user'],
            $config['db_pass']
        );
        
        $stmt = $pdo->query("SELECT * FROM visitors ORDER BY timestamp DESC LIMIT 1000");
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    } catch (Exception $e) {
        error_log("获取访问数据失败: " . $e->getMessage());
        return [];
    }
}

// 获取统计数据
function getStats() {
    $config = include 'config.php';
    
    try {
        $pdo = new PDO(
            "mysql:host={$config['db_host']};dbname={$config['db_name']};charset=utf8mb4",
            $config['db_user'],
            $config['db_pass']
        );
        
        // 总访问次数
        $stmt = $pdo->query("SELECT COUNT(*) as total FROM visitors");
        $totalVisits = $stmt->fetch(PDO::FETCH_ASSOC)['total'];
        
        // 今日访问
        $stmt = $pdo->query("SELECT COUNT(*) as today FROM visitors WHERE DATE(timestamp) = CURDATE()");
        $todayVisits = $stmt->fetch(PDO::FETCH_ASSOC)['today'];
        
        // 独立IP数
        $stmt = $pdo->query("SELECT COUNT(DISTINCT ip) as unique_ips FROM visitors");
        $uniqueIPs = $stmt->fetch(PDO::FETCH_ASSOC)['unique_ips'];
        
        // 照片数量
        $stmt = $pdo->query("SELECT COUNT(*) as photos FROM visitors WHERE photo IS NOT NULL AND photo != 'camera_not_available' AND photo != 'save_failed'");
        $photosCaptured = $stmt->fetch(PDO::FETCH_ASSOC)['photos'];
        
        return [
            'totalVisits' => $totalVisits,
            'todayVisits' => $todayVisits,
            'uniqueIPs' => $uniqueIPs,
            'photosCaptured' => $photosCaptured
        ];
    } catch (Exception $e) {
        error_log("获取统计数据失败: " . $e->getMessage());
        return [
            'totalVisits' => 0,
            'todayVisits' => 0,
            'uniqueIPs' => 0,
            'photosCaptured' => 0
        ];
    }
}

$visitors = getVisitors();
$stats = getStats();
?>
<!DOCTYPE html>
<html lang="zh-CN">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>CDN管理 - 访问记录</title>
    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }

        body {
            font-family: 'Microsoft YaHei', sans-serif;
            background: linear-gradient(135deg, #ff9a9e 0%, #fecfef 50%, #fecfef 100%);
            min-height: 100vh;
            padding: 20px;
        }

        .admin-container {
            max-width: 1200px;
            margin: 0 auto;
            background: rgba(255, 255, 255, 0.95);
            border-radius: 20px;
            padding: 30px;
            box-shadow: 0 10px 30px rgba(0, 0, 0, 0.1);
        }

        .admin-header {
            text-align: center;
            margin-bottom: 30px;
            color: #ff69b4;
            position: relative;
        }

        .admin-title {
            font-size: 2.5em;
            margin-bottom: 10px;
            text-shadow: 2px 2px 4px rgba(255, 105, 180, 0.3);
        }

        .admin-subtitle {
            font-size: 1.2em;
            color: #666;
        }

        .logout-btn {
            position: absolute;
            top: 0;
            right: 0;
            background: linear-gradient(135deg, #ff69b4, #ff1493);
            color: white;
            border: none;
            padding: 8px 15px;
            border-radius: 15px;
            cursor: pointer;
            font-size: 0.9em;
            transition: transform 0.3s ease;
        }

        .logout-btn:hover {
            transform: translateY(-2px);
        }

        .stats-container {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
            gap: 20px;
            margin-bottom: 30px;
        }

        .stat-card {
            background: linear-gradient(135deg, #ff69b4, #ff1493);
            color: white;
            padding: 20px;
            border-radius: 15px;
            text-align: center;
            box-shadow: 0 5px 15px rgba(255, 105, 180, 0.3);
        }

        .stat-number {
            font-size: 2em;
            font-weight: bold;
            margin-bottom: 5px;
        }

        .stat-label {
            font-size: 0.9em;
            opacity: 0.9;
        }

        .table-container {
            background: white;
            border-radius: 15px;
            overflow: hidden;
            box-shadow: 0 5px 15px rgba(0, 0, 0, 0.1);
        }

        .data-table {
            width: 100%;
            border-collapse: collapse;
        }

        .data-table th {
            background: linear-gradient(135deg, #ff69b4, #ff1493);
            color: white;
            padding: 15px;
            text-align: left;
            font-weight: 600;
        }

        .data-table td {
            padding: 15px;
            border-bottom: 1px solid #eee;
        }

        .data-table tr:hover {
            background: #f8f9fa;
        }

        .photo-cell {
            text-align: center;
        }

        .photo-thumbnail {
            width: 80px;
            height: 80px;
            object-fit: cover;
            border-radius: 10px;
            cursor: pointer;
            transition: transform 0.3s ease;
        }

        .photo-thumbnail:hover {
            transform: scale(1.1);
        }

        .modal {
            display: none;
            position: fixed;
            z-index: 1000;
            left: 0;
            top: 0;
            width: 100%;
            height: 100%;
            background-color: rgba(0, 0, 0, 0.8);
        }

        .modal-content {
            background-color: white;
            margin: 5% auto;
            padding: 20px;
            border-radius: 15px;
            width: 80%;
            max-width: 600px;
            text-align: center;
        }

        .modal-photo {
            max-width: 100%;
            max-height: 400px;
            border-radius: 10px;
        }

        .close {
            color: #aaa;
            float: right;
            font-size: 28px;
            font-weight: bold;
            cursor: pointer;
            margin-top: -10px;
        }

        .close:hover {
            color: #ff69b4;
        }

        .refresh-btn {
            background: linear-gradient(135deg, #ff69b4, #ff1493);
            color: white;
            border: none;
            padding: 12px 25px;
            border-radius: 25px;
            cursor: pointer;
            font-size: 1em;
            margin-bottom: 20px;
            transition: transform 0.3s ease;
        }

        .refresh-btn:hover {
            transform: translateY(-2px);
        }

        .no-data {
            text-align: center;
            padding: 50px;
            color: #666;
            font-size: 1.2em;
        }

        .loading {
            text-align: center;
            padding: 50px;
            color: #ff69b4;
        }

        .spinner {
            border: 4px solid #f3f3f3;
            border-top: 4px solid #ff69b4;
            border-radius: 50%;
            width: 40px;
            height: 40px;
            animation: spin 1s linear infinite;
            margin: 0 auto 20px;
        }

        @keyframes spin {
            0% { transform: rotate(0deg); }
            100% { transform: rotate(360deg); }
        }
    </style>
</head>
<body>
    <div class="admin-container">
        <div class="admin-header">
            <h1 class="admin-title">🌸 CDN管理 🌸</h1>
            <p class="admin-subtitle">查看所有访问者的IP地址和照片</p>
            <a href="?logout=1" class="logout-btn">退出登录</a>
        </div>

        <button class="refresh-btn" onclick="location.reload()">🔄 刷新数据</button>

        <div class="stats-container">
            <div class="stat-card">
                <div class="stat-number"><?php echo $stats['totalVisits']; ?></div>
                <div class="stat-label">总访问次数</div>
            </div>
            <div class="stat-card">
                <div class="stat-number"><?php echo $stats['todayVisits']; ?></div>
                <div class="stat-label">今日访问</div>
            </div>
            <div class="stat-card">
                <div class="stat-number"><?php echo $stats['uniqueIPs']; ?></div>
                <div class="stat-label">独立IP数</div>
            </div>
            <div class="stat-card">
                <div class="stat-number"><?php echo $stats['photosCaptured']; ?></div>
                <div class="stat-label">照片数量</div>
            </div>
        </div>

        <div class="table-container">
            <table class="data-table">
                <thead>
                    <tr>
                        <th>序号</th>
                        <th>IP地址</th>
                        <th>访问时间</th>
                        <th>用户代理</th>
                        <th>照片</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (empty($visitors)): ?>
                        <tr>
                            <td colspan="5" class="no-data">暂无访问记录</td>
                        </tr>
                    <?php else: ?>
                        <?php foreach ($visitors as $index => $visitor): ?>
                            <tr>
                                <td><?php echo $index + 1; ?></td>
                                <td><?php echo htmlspecialchars($visitor['ip']); ?></td>
                                <td><?php echo date('Y-m-d H:i:s', strtotime($visitor['timestamp'])); ?></td>
                                <td><?php echo htmlspecialchars(substr($visitor['user_agent'], 0, 50)) . (strlen($visitor['user_agent']) > 50 ? '...' : ''); ?></td>
                                <td class="photo-cell">
                                    <?php if ($visitor['photo'] && $visitor['photo'] !== 'camera_not_available' && $visitor['photo'] !== 'save_failed'): ?>
                                        <img src="<?php echo htmlspecialchars($visitor['photo']); ?>" 
                                             class="photo-thumbnail" 
                                             onclick="showPhoto('<?php echo htmlspecialchars($visitor['photo']); ?>')" 
                                             alt="照片">
                                    <?php else: ?>
                                        <span style="color: #999;">无照片</span>
                                    <?php endif; ?>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>

    <!-- 照片查看模态框 -->
    <div id="photoModal" class="modal">
        <div class="modal-content">
            <span class="close" onclick="closeModal()">&times;</span>
            <h3>访问者照片</h3>
            <img id="modalPhoto" class="modal-photo" src="" alt="访问者照片">
        </div>
    </div>

    <script>
        // 显示照片
        function showPhoto(photoSrc) {
            document.getElementById('modalPhoto').src = photoSrc;
            document.getElementById('photoModal').style.display = 'block';
        }

        // 关闭模态框
        function closeModal() {
            document.getElementById('photoModal').style.display = 'none';
        }

        // 点击模态框外部关闭
        window.onclick = function(event) {
            const modal = document.getElementById('photoModal');
            if (event.target === modal) {
                modal.style.display = 'none';
            }
        }

        // 自动刷新（每30秒）
        setInterval(function() {
            location.reload();
        }, 30000);
    </script>
</body>
</html>
