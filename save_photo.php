<?php
header('Content-Type: application/json');

// 获取POST数据
$input = file_get_contents('php://input');
$data = json_decode($input, true);

if (!$data) {
    http_response_code(400);
    echo json_encode(['success' => false, 'message' => '无效的数据']);
    exit;
}

// 获取访问者IP
function getClientIP() {
    $ipaddress = '';
    if (isset($_SERVER['HTTP_CLIENT_IP']))
        $ipaddress = $_SERVER['HTTP_CLIENT_IP'];
    else if(isset($_SERVER['HTTP_X_FORWARDED_FOR']))
        $ipaddress = $_SERVER['HTTP_X_FORWARDED_FOR'];
    else if(isset($_SERVER['HTTP_X_FORWARDED']))
        $ipaddress = $_SERVER['HTTP_X_FORWARDED'];
    else if(isset($_SERVER['HTTP_FORWARDED_FOR']))
        $ipaddress = $_SERVER['HTTP_FORWARDED_FOR'];
    else if(isset($_SERVER['HTTP_FORWARDED']))
        $ipaddress = $_SERVER['HTTP_FORWARDED'];
    else if(isset($_SERVER['REMOTE_ADDR']))
        $ipaddress = $_SERVER['REMOTE_ADDR'];
    else
        $ipaddress = 'UNKNOWN';
    return $ipaddress;
}

// 保存照片到文件系统
function savePhoto($photoData, $ip) {
    if (!$photoData || $photoData === 'camera_not_available') {
        return 'camera_not_available';
    }
    
    try {
        // 创建photos目录
        $photosDir = __DIR__ . '/photos';
        if (!is_dir($photosDir)) {
            mkdir($photosDir, 0755, true);
        }
        
        // 生成文件名
        $timestamp = date('Y-m-d_H-i-s');
        $filename = $ip . '_' . $timestamp . '.jpg';
        $filepath = $photosDir . '/' . $filename;
        
        // 如果是base64数据，保存为文件
        if (strpos($photoData, 'data:image') === 0) {
            $base64Data = str_replace('data:image/jpeg;base64,', '', $photoData);
            $base64Data = str_replace('data:image/png;base64,', '', $base64Data);
            $imageData = base64_decode($base64Data);
            
            if (file_put_contents($filepath, $imageData)) {
                return 'photos/' . $filename;
            }
        }
        
        return 'save_failed';
    } catch (Exception $e) {
        error_log("保存照片失败: " . $e->getMessage());
        return 'save_failed';
    }
}

// 更新数据库中的照片路径
function updatePhotoPath($ip, $photoPath) {
    $config = include 'config.php';
    
    try {
        $pdo = new PDO(
            "mysql:host={$config['db_host']};dbname={$config['db_name']};charset=utf8mb4",
            $config['db_user'],
            $config['db_pass']
        );
        
        $stmt = $pdo->prepare("UPDATE visitors SET photo = ? WHERE ip = ? ORDER BY timestamp DESC LIMIT 1");
        $stmt->execute([$photoPath, $ip]);
        
        return true;
    } catch (Exception $e) {
        error_log("更新照片路径失败: " . $e->getMessage());
        return false;
    }
}

try {
    $clientIP = getClientIP();
    $photoData = $data['photo'] ?? null;
    $userAgent = $data['userAgent'] ?? 'Unknown';
    
    // 保存照片
    $photoPath = savePhoto($photoData, $clientIP);
    
    // 更新数据库
    if ($photoPath !== 'camera_not_available') {
        updatePhotoPath($clientIP, $photoPath);
    }
    
    echo json_encode([
        'success' => true,
        'message' => '数据保存成功',
        'photo_path' => $photoPath
    ]);
    
} catch (Exception $e) {
    http_response_code(500);
    echo json_encode([
        'success' => false,
        'message' => '服务器错误: ' . $e->getMessage()
    ]);
}
?>
