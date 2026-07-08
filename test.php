<?php
/**
 * FinalShell Password Decrypter - 测试脚本
 * 
 * 用于测试解密功能是否正常工作
 */

// 加载核心功能
require_once 'api.php';

// 测试 LCG 随机数生成器
echo "=== 测试 LCG 随机数生成器 ===\n";
$testHead = "12345678";
echo "Head: " . bin2hex($testHead) . "\n";

try {
    $key = ranDomKey($testHead);
    echo "生成的密钥: " . bin2hex($key) . "\n";
    echo "密钥长度: " . strlen($key) . " 字节\n";
} catch (Exception $e) {
    echo "错误: " . $e->getMessage() . "\n";
}

// 测试 DES 解密
echo "\n=== 测试 DES 解密 ===\n";
// 创建一个测试用的加密数据
$testPassword = "test_password_123";
$testKey = md5("test_key", true);

// 使用纯 PHP DES 实现加密
require_once __DIR__ . '/des.php';
$des = new DES();
$encrypted = $des->encryptECB($testPassword, substr($testKey, 0, 8));

echo "原始密码: " . $testPassword . "\n";
echo "加密数据长度: " . strlen($encrypted) . "\n";
echo "加密数据 hex: " . bin2hex($encrypted) . "\n";
echo "加密数据 base64: " . base64_encode($encrypted) . "\n";

// 测试解密
$decrypted = desDecrypt($encrypted, $testKey);
echo "解密结果: " . $decrypted . "\n";
echo "解密成功: " . ($decrypted === $testPassword ? "是" : "否") . "\n";

// 测试 Base64 解码
echo "\n=== 测试 Base64 解码 ===\n";
$testPrivateKey = "-----BEGIN OPENSSH PRIVATE KEY-----\nb3BlbnNzaC1rZXktdjEAAAAABG5vbmUAAAAEbm9uZQAAAAAAAAABAAAA\ntest123\n-----END OPENSSH PRIVATE KEY-----";
$encodedKey = base64_encode($testPrivateKey);

$decodedKey = decodePrivateKey($encodedKey);
echo "解码后的私钥: " . substr($decodedKey, 0, 50) . "...\n";
echo "解码成功: " . ($decodedKey === $testPrivateKey ? "是" : "否") . "\n";

echo "\n=== 所有测试完成 ===\n";
