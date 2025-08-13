<?php
// 处理安装请求
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';
    
    if ($action === 'install') {
        $dbHost = $_POST['db_host'] ?? 'localhost';
        $dbName = $_POST['db_name'] ?? 'visitor_tracker';
        $dbUser = $_POST['db_user'] ?? 'root';
        $dbPass = $_POST['db_pass'] ?? '';
        $dbCharset = $_POST['db_charset'] ?? 'utf8mb4';
        
        $result = installSystem($dbHost, $dbName, $dbUser, $dbPass, $dbCharset);
        header('Content-Type: application/json');
        echo json_encode($result);
        exit;
    }
}

// 安装系统
function installSystem($dbHost, $dbName, $dbUser, $dbPass, $dbCharset) {
    try {
        // 步骤1: 测试数据库连接
        $pdo = new PDO("mysql:host=$dbHost;charset=$dbCharset", $dbUser, $dbPass);
        $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
        
        // 步骤2: 创建数据库
        $pdo->exec("CREATE DATABASE IF NOT EXISTS `$dbName` CHARACTER SET $dbCharset COLLATE {$dbCharset}_unicode_ci");
        $pdo->exec("USE `$dbName`");
        
        // 步骤3: 创建表
        $sql = "CREATE TABLE IF NOT EXISTS visitors (
            id INT AUTO_INCREMENT PRIMARY KEY,
            ip VARCHAR(45) NOT NULL,
            photo VARCHAR(255),
            timestamp DATETIME DEFAULT CURRENT_TIMESTAMP,
            user_agent TEXT,
            INDEX idx_ip (ip),
            INDEX idx_timestamp (timestamp)
        ) ENGINE=InnoDB DEFAULT CHARSET=$dbCharset COLLATE={$dbCharset}_unicode_ci";
        
        $pdo->exec($sql);
        
        // 步骤4: 更新配置文件
        $configContent = "<?php
// 数据库配置
return [
    'db_host' => '$dbHost',
    'db_name' => '$dbName',
    'db_user' => '$dbUser',
    'db_pass' => '$dbPass',
    'db_charset' => '$dbCharset'
];
?>";
        
        if (file_put_contents('config.php', $configContent) === false) {
            throw new Exception('无法写入配置文件');
        }
        
        // 步骤5: 创建photos目录
        if (!is_dir('photos')) {
            if (!mkdir('photos', 0755, true)) {
                throw new Exception('无法创建photos目录');
            }
        }
        
        return ['success' => true, 'message' => '系统安装成功！'];
        
    } catch (Exception $e) {
        return ['success' => false, 'message' => '安装失败: ' . $e->getMessage()];
    }
}

// 检查环境
function checkEnvironment() {
    $checks = [];
    
    // 检查PHP版本
    $checks['php_version'] = [
        'name' => 'PHP版本',
        'status' => version_compare(PHP_VERSION, '7.0.0', '>='),
        'message' => PHP_VERSION
    ];
    
    // 检查PDO扩展
    $checks['pdo'] = [
        'name' => 'PDO扩展',
        'status' => extension_loaded('pdo'),
        'message' => extension_loaded('pdo') ? '已安装' : '未安装'
    ];
    
    // 检查PDO MySQL扩展
    $checks['pdo_mysql'] = [
        'name' => 'PDO MySQL扩展',
        'status' => extension_loaded('pdo_mysql'),
        'message' => extension_loaded('pdo_mysql') ? '已安装' : '未安装'
    ];
    
    // 检查文件写入权限
    $checks['file_permissions'] = [
        'name' => '文件写入权限',
        'status' => is_writable('.'),
        'message' => is_writable('.') ? '正常' : '无写入权限'
    ];
    
    return $checks;
}

$envChecks = checkEnvironment();
?>
<!DOCTYPE html>
<html lang="zh-CN">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>🌸 粉色二次元风格访问者追踪系统 - 一键安装 🌸</title>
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

        .install-container {
            max-width: 800px;
            margin: 0 auto;
            background: rgba(255, 255, 255, 0.95);
            border-radius: 20px;
            padding: 40px;
            box-shadow: 0 10px 30px rgba(0, 0, 0, 0.1);
        }

        .install-header {
            text-align: center;
            margin-bottom: 40px;
            color: #ff69b4;
        }

        .install-title {
            font-size: 2.5em;
            margin-bottom: 10px;
            text-shadow: 2px 2px 4px rgba(255, 105, 180, 0.3);
        }

        .install-subtitle {
            font-size: 1.2em;
            color: #666;
        }

        .form-group {
            margin-bottom: 25px;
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

        .form-row {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 20px;
        }

        .btn {
            background: linear-gradient(135deg, #ff69b4, #ff1493);
            color: white;
            border: none;
            padding: 15px 30px;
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

        .btn:disabled {
            background: #ccc;
            cursor: not-allowed;
            transform: none;
        }

        .result-container {
            margin-top: 30px;
            padding: 20px;
            border-radius: 10px;
            display: none;
        }

        .result-success {
            background: #d4edda;
            border: 1px solid #c3e6cb;
            color: #155724;
        }

        .result-error {
            background: #f8d7da;
            border: 1px solid #f5c6cb;
            color: #721c24;
        }

        .check-item {
            display: flex;
            align-items: center;
            margin-bottom: 15px;
            padding: 10px;
            background: #f8f9fa;
            border-radius: 8px;
        }

        .check-icon {
            margin-right: 10px;
            font-size: 1.2em;
        }

        .check-success {
            color: #28a745;
        }

        .check-error {
            color: #dc3545;
        }

        .tips {
            background: #fff3cd;
            border: 1px solid #ffeaa7;
            border-radius: 10px;
            padding: 15px;
            margin: 20px 0;
            color: #856404;
        }

        .tips h4 {
            margin-bottom: 10px;
            color: #ff69b4;
        }

        .tips ul {
            margin-left: 20px;
        }

        .tips li {
            margin-bottom: 5px;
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

    <div class="install-container">
        <div class="install-header">
            <h1 class="install-title">🌸 一键安装向导 🌸</h1>
            <p class="install-subtitle">粉色二次元风格访问者追踪系统</p>
        </div>

        <h3>🔍 系统环境检查</h3>
        <?php foreach ($envChecks as $check): ?>
            <div class="check-item">
                <span class="check-icon <?php echo $check['status'] ? 'check-success' : 'check-error'; ?>">
                    <?php echo $check['status'] ? '✅' : '❌'; ?>
                </span>
                <span><?php echo $check['name']; ?>: <?php echo $check['message']; ?></span>
            </div>
        <?php endforeach; ?>

        <div class="tips">
            <h4>💡 安装说明</h4>
            <ul>
                <li>请确保MySQL服务已启动</li>
                <li>数据库用户需要有创建数据库的权限</li>
                <li>如果数据库不存在，系统会自动创建</li>
                <li>安装完成后请删除install.php文件以确保安全</li>
            </ul>
        </div>

        <form id="installForm">
            <input type="hidden" name="action" value="install">
            
            <div class="form-row">
                <div class="form-group">
                    <label class="form-label">数据库主机</label>
                    <input type="text" class="form-input" name="db_host" value="localhost" required>
                </div>
                <div class="form-group">
                    <label class="form-label">数据库名称</label>
                    <input type="text" class="form-input" name="db_name" value="visitor_tracker" required>
                </div>
            </div>
            
            <div class="form-row">
                <div class="form-group">
                    <label class="form-label">数据库用户名</label>
                    <input type="text" class="form-input" name="db_user" value="root" required>
                </div>
                <div class="form-group">
                    <label class="form-label">数据库密码</label>
                    <input type="password" class="form-input" name="db_pass" required>
                </div>
            </div>
            
            <div class="form-group">
                <label class="form-label">字符集</label>
                <select class="form-input" name="db_charset">
                    <option value="utf8mb4">utf8mb4 (推荐)</option>
                    <option value="utf8">utf8</option>
                </select>
            </div>
            
            <button type="submit" class="btn" id="installBtn">开始安装</button>
        </form>

        <div class="result-container" id="resultMessage"></div>
    </div>

    <script>
        document.getElementById('installForm').addEventListener('submit', async function(e) {
            e.preventDefault();
            
            const btn = document.getElementById('installBtn');
            const originalText = btn.textContent;
            btn.textContent = '安装中...';
            btn.disabled = true;
            
            const formData = new FormData(this);
            
            try {
                const response = await fetch('install.php', {
                    method: 'POST',
                    body: formData
                });
                
                const result = await response.json();
                
                const resultContainer = document.getElementById('resultMessage');
                resultContainer.className = `result-container result-${result.success ? 'success' : 'error'}`;
                resultContainer.innerHTML = `<strong>${result.success ? '✅' : '❌'} ${result.message}</strong>`;
                resultContainer.style.display = 'block';
                
                if (result.success) {
                    btn.textContent = '安装完成';
                    setTimeout(() => {
                        window.location.href = 'admin.php';
                    }, 2000);
                } else {
                    btn.textContent = originalText;
                    btn.disabled = false;
                }
                
            } catch (error) {
                const resultContainer = document.getElementById('resultMessage');
                resultContainer.className = 'result-container result-error';
                resultContainer.innerHTML = '<strong>❌ 安装失败，请检查网络连接</strong>';
                resultContainer.style.display = 'block';
                
                btn.textContent = originalText;
                btn.disabled = false;
            }
        });
    </script>
</body>
</html>
