<?php
/**
 * FinalShell Password Decrypter - 创建测试配置文件
 * 
 * 创建一个模拟的 FinalShell 配置文件用于测试
 */

// 创建测试目录
$testDir = __DIR__ . '/test_data';
if (!is_dir($testDir)) {
    mkdir($testDir, 0755, true);
}

// 加载核心功能
require_once __DIR__ . '/api.php';
require_once __DIR__ . '/des.php';

// 创建一个测试用的密码
$testPassword = "MySecretPassword123";

// 生成一个随机的 8 字节 head（模拟 FinalShell 的加密格式）
$head = random_bytes(8);

// 使用 ranDomKey 生成密钥（与解密时一致）
$key = ranDomKey($head);

// 使用 DES 加密密码
$des = new DES();
$encryptedPassword = $des->encryptECB($testPassword, substr($key, 0, 8));

// 组合 head + 加密数据
$encryptedData = $head . $encryptedPassword;

// Base64 编码
$encodedPassword = base64_encode($encryptedData);

echo "测试密码: " . $testPassword . "\n";
echo "加密后的密码 (Base64): " . $encodedPassword . "\n\n";

// 创建 config.json
$config = [
    'secret_key_list' => [
        [
            'id' => 'key_001',
            'key_data' => base64_encode("-----BEGIN OPENSSH PRIVATE KEY-----\ntest_key_data\n-----END OPENSSH PRIVATE KEY-----")
        ]
    ]
];

file_put_contents($testDir . '/config.json', json_encode($config, JSON_PRETTY_PRINT));
echo "已创建 config.json\n";

// 创建连接配置文件
$connConfig = [
    'id' => 'conn_001',
    'name' => '测试服务器',
    'host' => '192.168.1.100',
    'port' => 22,
    'user_name' => 'root',
    'authentication_type' => 1,
    'password' => $encodedPassword,
    'secret_key_id' => 'key_001'
];

file_put_contents($testDir . '/test_connect_config.json', json_encode($connConfig, JSON_PRETTY_PRINT));
echo "已创建 test_connect_config.json\n\n";

echo "测试文件已创建在: " . $testDir . "\n";
echo "您可以使用这些文件测试 Web 界面\n";
