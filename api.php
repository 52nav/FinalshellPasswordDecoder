<?php
/**
 * FinalShell Password Decrypter - API 后端
 * 
 * 处理文件上传，解析配置文件，解密密码和私钥
 */

header('Content-Type: application/json; charset=utf-8');

// CLI 模式下跳过 HTTP 请求检查
if (php_sapi_name() !== 'cli') {
    // 检查请求方法
    if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
        echo json_encode(['success' => false, 'error' => '仅支持 POST 请求']);
        exit;
    }

    // 检查文件上传
    if (!isset($_FILES['files']) || empty($_FILES['files']['name'][0])) {
        echo json_encode(['success' => false, 'error' => '请上传配置文件']);
        exit;
    }

    // 读取上传的文件
    $files = [];
    $fileCount = count($_FILES['files']['name']);
    $errors = [];

    for ($i = 0; $i < $fileCount; $i++) {
        $name = $_FILES['files']['name'][$i];
        
        // 检查上传错误
        if ($_FILES['files']['error'][$i] !== UPLOAD_ERR_OK) {
            $errorMessages = [
                UPLOAD_ERR_INI_SIZE => '文件超过服务器限制',
                UPLOAD_ERR_FORM_SIZE => '文件超过表单限制',
                UPLOAD_ERR_PARTIAL => '文件上传不完整',
                UPLOAD_ERR_NO_FILE => '没有选择文件',
                UPLOAD_ERR_NO_TMP_DIR => '临时目录不存在',
                UPLOAD_ERR_CANT_WRITE => '写入失败',
                UPLOAD_ERR_EXTENSION => '扩展程序阻止上传',
            ];
            $errorMsg = $errorMessages[$_FILES['files']['error'][$i]] ?? '未知错误';
            $errors[] = "{$name}: {$errorMsg}";
            continue;
        }
        
        $content = file_get_contents($_FILES['files']['tmp_name'][$i]);
        
        if ($content !== false) {
            $files[$name] = $content;
        } else {
            $errors[] = "{$name}: 无法读取文件内容";
        }
    }

    if (empty($files)) {
        $errorMsg = '无法读取上传的文件';
        if (!empty($errors)) {
            $errorMsg .= ' (' . implode('; ', $errors) . ')';
        }
        echo json_encode(['success' => false, 'error' => $errorMsg]);
        exit;
    }

    // 解析配置文件
    try {
        $results = parseFinalShellConfig($files);
        echo json_encode(['success' => true, 'results' => $results]);
    } catch (Exception $e) {
        echo json_encode(['success' => false, 'error' => $e->getMessage()]);
    }
}

/**
 * 解析 FinalShell 配置文件
 */
function parseFinalShellConfig(array $files): array
{
    // 加载密钥数据映射 (config.json)
    $keyDataMap = [];
    $connFiles = [];
    
    foreach ($files as $name => $content) {
        if ($name === 'config.json') {
            $keyDataMap = loadKeyDataMap($content);
        } elseif (preg_match('/_connect_config\.json$/', $name)) {
            $connFiles[$name] = $content;
        }
    }
    
    // 解析连接配置
    $results = [];
    foreach ($connFiles as $name => $content) {
        $cred = parseConnFile($name, $content, $keyDataMap);
        $results[] = $cred;
    }
    
    return $results;
}

/**
 * 加载密钥数据映射
 */
function loadKeyDataMap(string $content): array
{
    $keyDataMap = [];
    
    $data = json_decode($content, true);
    if (!is_array($data)) {
        return $keyDataMap;
    }
    
    if (isset($data['secret_key_list']) && is_array($data['secret_key_list'])) {
        foreach ($data['secret_key_list'] as $item) {
            if (isset($item['id']) && isset($item['key_data'])) {
                $keyDataMap[$item['id']] = $item['key_data'];
            }
        }
    }
    
    return $keyDataMap;
}

/**
 * 解析单个连接配置文件
 */
function parseConnFile(string $fileName, string $content, array $keyDataMap): array
{
    $data = json_decode($content, true);
    if (!is_array($data)) {
        return [
            'file_name' => $fileName,
            'error' => 'JSON 解析失败'
        ];
    }
    
    $cred = [
        'file_name' => $fileName,
        'id' => $data['id'] ?? '',
        'name' => $data['name'] ?? '',
        'host' => $data['host'] ?? '',
        'port' => $data['port'] ?? -1,
        'user_name' => $data['user_name'] ?? '',
        'authentication_type' => $data['authentication_type'] ?? -1,
        'encrypted_password' => $data['password'] ?? '',
        'secret_key_id' => $data['secret_key_id'] ?? '',
    ];
    
    // 解密密码
    if (!empty($cred['encrypted_password'])) {
        try {
            $cred['decoded_password'] = decodePassword($cred['encrypted_password']);
        } catch (Exception $e) {
            $cred['decoded_password'] = '[密码解密失败] ' . $e->getMessage();
        }
    }
    
    // 解密私钥
    if (!empty($cred['secret_key_id']) && isset($keyDataMap[$cred['secret_key_id']])) {
        $cred['encrypted_private_key'] = $keyDataMap[$cred['secret_key_id']];
        try {
            $cred['decoded_private_key'] = decodePrivateKey($cred['encrypted_private_key']);
        } catch (Exception $e) {
            $cred['decoded_private_key'] = '[私钥解密失败] ' . $e->getMessage();
        }
    }
    
    // 计算认证方式
    $cred['auth_mode'] = buildAuthMode($cred);
    
    return $cred;
}

/**
 * 构建认证方式描述
 */
function buildAuthMode(array $cred): string
{
    $hasPassword = !empty($cred['encrypted_password']);
    $hasKey = !empty($cred['secret_key_id']);
    
    if ($hasPassword && $hasKey) {
        return '密码 + 密钥';
    } elseif ($hasPassword) {
        return '账号密码';
    } elseif ($hasKey) {
        return '公私钥';
    }
    
    return '未知';
}

/**
 * 解密密码
 * 
 * 1. Base64 解码
 * 2. 取前 8 字节作为 head
 * 3. 通过 ranDomKey(head) 生成 DES 密钥
 * 4. 剩余字节使用 DES-ECB 解密
 */
function decodePassword(string $encryptedData): string
{
    $data = base64_decode($encryptedData, true);
    if ($data === false) {
        throw new Exception('Base64 解码失败');
    }
    
    if (strlen($data) < 9) {
        throw new Exception('数据长度不足');
    }
    
    $head = substr($data, 0, 8);
    $encrypted = substr($data, 8);
    
    $key = ranDomKey($head);
    
    return desDecrypt($encrypted, $key);
}

/**
 * DES-ECB 解密
 */
function desDecrypt(string $data, string $key): string
{
    // DES 使用前 8 字节
    $desKey = substr($key, 0, 8);
    
    // 使用纯 PHP DES 实现
    require_once __DIR__ . '/des.php';
    $des = new DES();
    
    return $des->decryptECB($data, $desKey);
}

/**
 * 移除 PKCS5/PKCS7 填充
 */
function pkcs5Unpad(string $data): string
{
    $pad = ord(substr($data, -1));
    
    if ($pad < 1 || $pad > 8) {
        return $data;
    }
    
    if (substr($data, -$pad) !== str_repeat(chr($pad), $pad)) {
        return $data;
    }
    
    return substr($data, 0, -$pad);
}

/**
 * 解密私钥
 * 
 * 直接 Base64 解码
 */
function decodePrivateKey(string $keyData): string
{
    $decoded = base64_decode($keyData, true);
    if ($decoded === false) {
        throw new Exception('Base64 解码失败');
    }
    
    return $decoded;
}

/**
 * LCG 随机数生成器
 * 
 * 复现 FinalShell 的密钥派生算法
 */
class LCGRandom
{
    private $seed;
    private $MULT = 0x5DEECE66D;
    private $ADDEND = 0xB;
    private $MASK = (1 << 48) - 1;

    public function __construct(int $seed)
    {
        $seed &= (1 << 64) - 1;
        $this->seed = ($seed ^ $this->MULT) & $this->MASK;
    }

    /**
     * 48位乘法取模，避免 PHP 整数溢出
     * (a * b) mod 2^48 = ((a_hi * b * 2^24) + (a_lo * b)) mod 2^48
     */
    private function mul48(int $a, int $b): int
    {
        $a_lo = $a & 0xFFFFFF;
        $a_hi = $a >> 24;
        $result = ($a_hi * $b) & $this->MASK;
        $result = ($result << 24) & $this->MASK;
        $result = ($result + $a_lo * $b) & $this->MASK;
        return $result;
    }

    private function next(int $bits): int
    {
        $this->seed = ($this->mul48($this->seed, $this->MULT) + $this->ADDEND) & $this->MASK;
        return $this->seed >> (48 - $bits);
    }
    
    public function nextInt(?int $bound = null): int
    {
        if ($bound === null) {
            $val = $this->next(32);
            return $val >= (1 << 31) ? $val - (1 << 32) : $val;
        }
        
        if ($bound <= 0) {
            throw new Exception('bound must be positive');
        }
        
        // Power-of-two fast path
        if (($bound & -$bound) == $bound) {
            return ($bound * $this->next(31)) >> 31;
        }
        
        while (true) {
            $bits = $this->next(31);
            $val = $bits % $bound;
            if ($bits - $val + ($bound - 1) >= 0) {
                return $val;
            }
        }
    }
    
    public function nextLong(): int
    {
        $hi = $this->next(32);
        $lo = $this->next(32);
        
        if ($lo >= (1 << 31)) {
            $lo -= 1 << 32;
        }
        
        $x = ($hi << 32) + $lo;
        $x &= (1 << 64) - 1;
        
        return $x >= (1 << 63) ? $x - (1 << 64) : $x;
    }
}

/**
 * 转换为有符号字节
 */
function toSignedByte(int $b): int
{
    $b = $b & 0xFF;
    return $b >= 128 ? $b - 256 : $b;
}

/**
 * 将 64 位整数打包为大端字节序
 */
function packInt64BE(int $value): string
{
    // 处理负数
    if ($value < 0) {
        $value = $value + (1 << 64);
    }
    
    // 分割为高 32 位和低 32 位
    $high = ($value >> 32) & 0xFFFFFFFF;
    $low = $value & 0xFFFFFFFF;
    
    return pack('NN', $high, $low);
}

/**
 * ranDomKey - 从 8 字节 head 生成 DES 密钥
 */
function ranDomKey(string $head): string
{
    if (strlen($head) < 8) {
        throw new Exception('head 长度不足 8 字节');
    }
    
    // 步骤 1: ks = 3680984568597093857 / new Random((long)head[5]).nextInt(127)
    $r1 = new LCGRandom(toSignedByte(ord($head[5])));
    $n127 = $r1->nextInt(127);
    
    if ($n127 == 0) {
        throw new Exception('Random.nextInt(127) 返回 0');
    }
    
    $ks = intdiv(3680984568597093857, $n127);
    
    // 步骤 2: rng = new Random(ks)
    $rng = new LCGRandom($ks);
    
    // 步骤 3: 消耗 head[0] 个 long
    $t = toSignedByte(ord($head[0]));
    for ($i = 0; $i < max($t, 0); $i++) {
        $rng->nextLong();
    }
    
    // 步骤 4: n = rng.nextLong()
    $n = $rng->nextLong();
    
    // 步骤 5: r2 = new Random(n)
    $r2 = new LCGRandom($n);
    
    // 步骤 6: 构建 key-data 数组
    $ld = [
        toSignedByte(ord($head[4])),
        $r2->nextLong(),
        toSignedByte(ord($head[7])),
        toSignedByte(ord($head[3])),
        $r2->nextLong(),
        toSignedByte(ord($head[1])),
        $rng->nextLong(),
        toSignedByte(ord($head[2])),
    ];
    
    // 编码为大端 8 字节
    $keyData = '';
    foreach ($ld as $val) {
        $keyData .= packInt64BE($val);
    }
    
    // 计算 MD5
    return md5($keyData, true);
}
