<?php
/**
 * DES 加密解密实现
 * 
 * 纯 PHP 实现的 DES 算法，用于 FinalShell 密码解密
 */

class DES
{
    private $subkeys = [];
    
    // S-Box
    private const SBOX = [
        // S1
        [
            [14, 4, 13, 1, 2, 15, 11, 8, 3, 10, 6, 12, 5, 9, 0, 7],
            [0, 15, 7, 4, 14, 2, 13, 1, 10, 6, 12, 11, 9, 5, 3, 8],
            [4, 1, 14, 8, 13, 6, 2, 11, 15, 12, 9, 7, 3, 10, 5, 0],
            [15, 12, 8, 2, 4, 9, 1, 7, 5, 11, 3, 14, 10, 0, 6, 13],
        ],
        // S2
        [
            [15, 1, 8, 14, 6, 11, 3, 4, 9, 7, 2, 13, 12, 0, 5, 10],
            [3, 13, 4, 7, 15, 2, 8, 14, 12, 0, 1, 10, 6, 9, 11, 5],
            [0, 14, 7, 11, 10, 4, 13, 1, 5, 8, 12, 6, 9, 3, 2, 15],
            [13, 8, 10, 1, 3, 15, 4, 2, 11, 6, 7, 12, 0, 5, 14, 9],
        ],
        // S3
        [
            [10, 0, 9, 14, 6, 3, 15, 5, 1, 13, 12, 7, 11, 4, 2, 8],
            [13, 7, 0, 9, 3, 4, 6, 10, 2, 8, 5, 14, 12, 11, 15, 1],
            [13, 6, 4, 9, 8, 15, 3, 0, 11, 1, 2, 12, 5, 10, 14, 7],
            [1, 10, 13, 0, 6, 9, 8, 7, 4, 15, 14, 3, 11, 5, 2, 12],
        ],
        // S4
        [
            [7, 13, 14, 3, 0, 6, 9, 10, 1, 2, 8, 5, 11, 12, 4, 15],
            [13, 8, 11, 5, 6, 15, 0, 3, 4, 7, 2, 12, 1, 10, 14, 9],
            [10, 6, 9, 0, 12, 11, 7, 13, 15, 1, 3, 14, 5, 2, 8, 4],
            [3, 15, 0, 6, 10, 1, 13, 8, 9, 4, 5, 11, 12, 7, 2, 14],
        ],
        // S5
        [
            [2, 12, 4, 1, 7, 10, 11, 6, 8, 5, 3, 15, 13, 0, 14, 9],
            [14, 11, 2, 12, 4, 7, 13, 1, 5, 0, 15, 10, 3, 9, 8, 6],
            [4, 2, 1, 11, 10, 13, 7, 8, 15, 9, 12, 5, 6, 3, 0, 14],
            [11, 8, 12, 7, 1, 14, 2, 13, 6, 15, 0, 9, 10, 4, 5, 3],
        ],
        // S6
        [
            [12, 1, 10, 15, 9, 2, 6, 8, 0, 13, 3, 4, 14, 7, 5, 11],
            [10, 15, 4, 2, 7, 12, 9, 5, 6, 1, 13, 14, 0, 11, 3, 8],
            [9, 14, 15, 5, 2, 8, 12, 3, 7, 0, 4, 10, 1, 13, 11, 6],
            [4, 3, 2, 12, 9, 5, 15, 10, 11, 14, 1, 7, 6, 0, 8, 13],
        ],
        // S7
        [
            [4, 11, 2, 14, 15, 0, 8, 13, 3, 12, 9, 7, 5, 10, 6, 1],
            [13, 0, 11, 7, 4, 9, 1, 10, 14, 3, 5, 12, 2, 15, 8, 6],
            [1, 4, 11, 13, 12, 3, 7, 14, 10, 15, 6, 8, 0, 5, 9, 2],
            [6, 11, 13, 8, 1, 4, 10, 7, 9, 5, 0, 15, 14, 2, 3, 12],
        ],
        // S8
        [
            [13, 2, 8, 4, 6, 15, 11, 1, 10, 9, 3, 14, 5, 0, 12, 7],
            [1, 15, 13, 8, 10, 3, 7, 4, 12, 5, 6, 2, 0, 14, 9, 11],
            [7, 11, 4, 1, 9, 12, 14, 2, 0, 6, 10, 13, 15, 3, 5, 8],
            [2, 1, 14, 7, 4, 10, 8, 13, 15, 12, 9, 0, 3, 5, 6, 11],
        ],
    ];
    
    // 初始置换表
    private const IP = [
        58, 50, 42, 34, 26, 18, 10, 2,
        60, 52, 44, 36, 28, 20, 12, 4,
        62, 54, 46, 38, 30, 22, 14, 6,
        64, 56, 48, 40, 32, 24, 16, 8,
        57, 49, 41, 33, 25, 17, 9, 1,
        59, 51, 43, 35, 27, 19, 11, 3,
        61, 53, 45, 37, 29, 21, 13, 5,
        63, 55, 47, 39, 31, 23, 15, 7,
    ];
    
    // 逆初始置换表
    private const FP = [
        40, 8, 48, 16, 56, 24, 64, 32,
        39, 7, 47, 15, 55, 23, 63, 31,
        38, 6, 46, 14, 54, 22, 62, 30,
        37, 5, 45, 13, 53, 21, 61, 29,
        36, 4, 44, 12, 52, 20, 60, 28,
        35, 3, 43, 11, 51, 19, 59, 27,
        34, 2, 42, 10, 50, 18, 58, 26,
        33, 1, 41, 9, 49, 17, 57, 25,
    ];
    
    // 扩展置换表
    private const E = [
        32, 1, 2, 3, 4, 5,
        4, 5, 6, 7, 8, 9,
        8, 9, 10, 11, 12, 13,
        12, 13, 14, 15, 16, 17,
        16, 17, 18, 19, 20, 21,
        20, 21, 22, 23, 24, 25,
        24, 25, 26, 27, 28, 29,
        28, 29, 30, 31, 32, 1,
    ];
    
    // P 盒置换表
    private const P = [
        16, 7, 20, 21, 29, 12, 28, 17,
        1, 15, 23, 26, 5, 18, 31, 10,
        2, 8, 24, 14, 32, 27, 3, 9,
        19, 13, 30, 6, 22, 11, 4, 25,
    ];
    
    // PC-1 置换表
    private const PC1 = [
        57, 49, 41, 33, 25, 17, 9,
        1, 58, 50, 42, 34, 26, 18,
        10, 2, 59, 51, 43, 35, 27,
        19, 11, 3, 60, 52, 44, 36,
        63, 55, 47, 39, 31, 23, 15,
        7, 62, 54, 46, 38, 30, 22,
        14, 6, 61, 53, 45, 37, 29,
        21, 13, 5, 28, 20, 12, 4,
    ];
    
    // PC-2 置换表
    private const PC2 = [
        14, 17, 11, 24, 1, 5,
        3, 28, 15, 6, 21, 10,
        23, 19, 12, 4, 26, 8,
        16, 7, 27, 20, 13, 2,
        41, 52, 31, 37, 47, 55,
        30, 40, 51, 45, 33, 48,
        44, 49, 39, 56, 34, 53,
        46, 42, 50, 36, 29, 32,
    ];
    
    // 左移位数表
    private const SHIFT_SCHEDULE = [1, 1, 2, 2, 2, 2, 2, 2, 1, 2, 2, 2, 2, 2, 2, 1];
    
    /**
     * 字符串转位数组
     */
    private function stringToBits(string $data): array
    {
        $bits = [];
        $len = strlen($data);
        for ($i = 0; $i < $len; $i++) {
            $byte = ord($data[$i]);
            for ($j = 7; $j >= 0; $j--) {
                $bits[] = ($byte >> $j) & 1;
            }
        }
        return $bits;
    }
    
    /**
     * 位数组转字符串
     */
    private function bitsToString(array $bits): string
    {
        $result = '';
        $len = count($bits);
        for ($i = 0; $i < $len; $i += 8) {
            $byte = 0;
            for ($j = 0; $j < 8; $j++) {
                $byte = ($byte << 1) | ($bits[$i + $j] ?? 0);
            }
            $result .= chr($byte);
        }
        return $result;
    }
    
    /**
     * 置换
     */
    private function permute(array $bits, array $table): array
    {
        $result = [];
        foreach ($table as $index) {
            $result[] = $bits[$index - 1];
        }
        return $result;
    }
    
    /**
     * 左循环移位
     */
    private function leftRotate(array $bits, int $count): array
    {
        $len = count($bits);
        $count = $count % $len;
        return array_merge(
            array_slice($bits, $count),
            array_slice($bits, 0, $count)
        );
    }
    
    /**
     * 生成子密钥
     */
    private function generateSubkeys(string $key): void
    {
        $keyBits = $this->stringToBits($key);
        
        // PC-1 置换
        $keyBits = $this->permute($keyBits, self::PC1);
        
        // 分割为 C0 和 D0
        $c = array_slice($keyBits, 0, 28);
        $d = array_slice($keyBits, 28, 28);
        
        // 生成 16 个子密钥
        $this->subkeys = [];
        for ($round = 0; $round < 16; $round++) {
            $c = $this->leftRotate($c, self::SHIFT_SCHEDULE[$round]);
            $d = $this->leftRotate($d, self::SHIFT_SCHEDULE[$round]);
            
            $cd = array_merge($c, $d);
            $this->subkeys[$round] = $this->permute($cd, self::PC2);
        }
    }
    
    /**
     * Feistel 轮函数
     */
    private function feistel(array $right, array $subkey): array
    {
        // 扩展置换
        $expanded = $this->permute($right, self::E);
        
        // 异或
        $xored = [];
        for ($i = 0; $i < 48; $i++) {
            $xored[] = $expanded[$i] ^ $subkey[$i];
        }
        
        // S 盒替换
        $sboxOutput = [];
        for ($i = 0; $i < 8; $i++) {
            $chunk = array_slice($xored, $i * 6, 6);
            $row = ($chunk[0] << 1) | $chunk[5];
            $col = ($chunk[1] << 3) | ($chunk[2] << 2) | ($chunk[3] << 1) | $chunk[4];
            $val = self::SBOX[$i][$row][$col];
            $sboxOutput[] = ($val >> 3) & 1;
            $sboxOutput[] = ($val >> 2) & 1;
            $sboxOutput[] = ($val >> 1) & 1;
            $sboxOutput[] = $val & 1;
        }
        
        // P 盒置换
        return $this->permute($sboxOutput, self::P);
    }
    
    /**
     * DES 加密单个块
     */
    private function encryptBlock(string $block): string
    {
        $bits = $this->stringToBits($block);
        
        // 初始置换
        $bits = $this->permute($bits, self::IP);
        
        // 分割为左右两部分
        $left = array_slice($bits, 0, 32);
        $right = array_slice($bits, 32, 32);
        
        // 16 轮迭代
        for ($round = 0; $round < 16; $round++) {
            $feistelOutput = $this->feistel($right, $this->subkeys[$round]);
            $newRight = [];
            for ($i = 0; $i < 32; $i++) {
                $newRight[] = $left[$i] ^ $feistelOutput[$i];
            }
            $left = $right;
            $right = $newRight;
        }
        
        // 合并（注意：最后一轮后左右交换）
        $combined = array_merge($right, $left);
        
        // 逆初始置换
        $bits = $this->permute($combined, self::FP);
        
        return $this->bitsToString($bits);
    }
    
    /**
     * DES 解密单个块
     */
    private function decryptBlock(string $block): string
    {
        $bits = $this->stringToBits($block);
        
        // 初始置换
        $bits = $this->permute($bits, self::IP);
        
        // 分割为左右两部分
        $left = array_slice($bits, 0, 32);
        $right = array_slice($bits, 32, 32);
        
        // 16 轮迭代（子密钥反向使用）
        for ($round = 15; $round >= 0; $round--) {
            $feistelOutput = $this->feistel($right, $this->subkeys[$round]);
            $newRight = [];
            for ($i = 0; $i < 32; $i++) {
                $newRight[] = $left[$i] ^ $feistelOutput[$i];
            }
            $left = $right;
            $right = $newRight;
        }
        
        // 合并（注意：最后一轮后左右交换）
        $combined = array_merge($right, $left);
        
        // 逆初始置换
        $bits = $this->permute($combined, self::FP);
        
        return $this->bitsToString($bits);
    }
    
    /**
     * PKCS5 填充
     */
    private function pkcs5Pad(string $data): string
    {
        $blockSize = 8;
        $padLen = $blockSize - (strlen($data) % $blockSize);
        return $data . str_repeat(chr($padLen), $padLen);
    }
    
    /**
     * PKCS5 去填充
     */
    private function pkcs5Unpad(string $data): string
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
     * DES-ECB 加密
     */
    public function encryptECB(string $data, string $key): string
    {
        $this->generateSubkeys($key);
        
        $data = $this->pkcs5Pad($data);
        $result = '';
        
        $blocks = str_split($data, 8);
        foreach ($blocks as $block) {
            $result .= $this->encryptBlock($block);
        }
        
        return $result;
    }
    
    /**
     * DES-ECB 解密
     */
    public function decryptECB(string $data, string $key): string
    {
        $this->generateSubkeys($key);
        
        $result = '';
        
        $blocks = str_split($data, 8);
        foreach ($blocks as $block) {
            $result .= $this->decryptBlock($block);
        }
        
        return $this->pkcs5Unpad($result);
    }
}
