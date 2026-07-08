<?php
/**
 * FinalShell Password Decrypter - PHP Web 应用
 * 
 * 解析 FinalShell 配置文件，解密存储的密码和私钥
 */

// 启用错误报告
error_reporting(E_ALL);
ini_set('display_errors', 1);

// 设置页面编码
header('Content-Type: text/html; charset=utf-8');
?>
<!DOCTYPE html>
<html lang="zh-CN">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>FinalShell 密码解密工具 - 在线解析 FinalShell 配置文件解密密码</title>
    <meta name="description" content="免费的 FinalShell 密码解密在线工具，支持解析 FinalShell 配置文件，一键解密存储的服务器登录密码和 SSH 私钥。支持 macOS、Windows、Linux 平台的 FinalShell 配置文件解析，纯 PHP 实现，安全可靠。">
    <meta name="keywords" content="FinalShell, 密码解密, FinalShell密码, FinalShell配置文件, SSH私钥解密, 服务器密码, FinalShell在线工具, FinalShell decoder, FinalShell password decrypter">
    <meta name="author" content="52nav">
    <meta name="robots" content="index, follow">
    <link rel="canonical" href="https://finalshellpassword.52nav.com/">
    <meta property="og:title" content="FinalShell 密码解密工具 - 在线解析配置文件解密密码">
    <meta property="og:description" content="免费的 FinalShell 密码解密在线工具，支持解析 FinalShell 配置文件，一键解密存储的服务器登录密码和 SSH 私钥。">
    <meta property="og:type" content="website">
    <meta property="og:url" content="https://finalshellpassword.52nav.com/">
    <script src="https://analytics.52nav.com/tracker.js" data-token="8f65a241dc04d4d7143197e84112ac06ca7fefe6c62af68121319501b5f7cf70" data-endpoint="https://analytics.52nav.com" async></script>
    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }
        
        body {
            font-family: -apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, 'Helvetica Neue', Arial, sans-serif;
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            min-height: 100vh;
            padding: 20px;
        }
        
        .container {
            max-width: 1200px;
            margin: 0 auto;
            background: white;
            border-radius: 16px;
            box-shadow: 0 20px 60px rgba(0, 0, 0, 0.3);
            overflow: hidden;
        }
        
        .header {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: white;
            padding: 30px;
            text-align: center;
        }
        
        .header h1 {
            font-size: 28px;
            margin-bottom: 10px;
        }
        
        .header p {
            opacity: 0.9;
            font-size: 14px;
        }
        
        .content {
            padding: 30px;
        }
        
        .section {
            margin-bottom: 30px;
        }
        
        .section h2 {
            font-size: 18px;
            color: #333;
            margin-bottom: 15px;
            padding-bottom: 10px;
            border-bottom: 2px solid #667eea;
        }
        
        .info-box {
            background: #f8f9fa;
            border-left: 4px solid #667eea;
            padding: 15px;
            margin-bottom: 20px;
            border-radius: 4px;
        }
        
        .info-box h3 {
            font-size: 14px;
            color: #667eea;
            margin-bottom: 10px;
        }
        
        .info-box ul {
            margin-left: 20px;
            color: #555;
            font-size: 13px;
        }
        
        .info-box li {
            margin-bottom: 5px;
        }
        
        .upload-area {
            border: 2px dashed #ccc;
            border-radius: 12px;
            padding: 30px;
            text-align: center;
            transition: all 0.3s;
            background: #fafafa;
        }
        
        .upload-area:hover {
            border-color: #667eea;
            background: #f0f0ff;
        }
        
        .upload-area.dragover {
            border-color: #667eea;
            background: #f0f0ff;
        }
        
        .upload-area input[type="file"] {
            display: none;
        }
        
        .upload-area label {
            cursor: pointer;
            display: inline-block;
            padding: 12px 24px;
            background: #667eea;
            color: white;
            border-radius: 8px;
            font-weight: 500;
            transition: background 0.3s;
        }
        
        .upload-area label:hover {
            background: #5a6fd6;
        }
        
        .upload-area p {
            margin-top: 15px;
            color: #888;
            font-size: 14px;
        }
        
        .file-list {
            margin-top: 20px;
        }
        
        .file-item {
            display: flex;
            align-items: center;
            justify-content: space-between;
            padding: 12px 15px;
            background: #f8f9fa;
            border-radius: 8px;
            margin-bottom: 10px;
        }
        
        .file-item .name {
            font-weight: 500;
            color: #333;
        }
        
        .file-item .size {
            color: #888;
            font-size: 12px;
            margin-left: 15px;
        }
        
        .file-item .remove {
            color: #e74c3c;
            cursor: pointer;
            font-size: 18px;
            padding: 5px;
        }
        
        .file-item .remove:hover {
            color: #c0392b;
        }
        
        .btn {
            display: inline-block;
            padding: 12px 30px;
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: white;
            border: none;
            border-radius: 8px;
            font-size: 16px;
            font-weight: 500;
            cursor: pointer;
            transition: transform 0.2s, box-shadow 0.2s;
        }
        
        .btn:hover {
            transform: translateY(-2px);
            box-shadow: 0 5px 20px rgba(102, 126, 234, 0.4);
        }
        
        .btn:disabled {
            opacity: 0.5;
            cursor: not-allowed;
            transform: none;
            box-shadow: none;
        }
        
        .btn-group {
            text-align: center;
            margin-top: 20px;
        }
        
        .results {
            margin-top: 30px;
        }
        
        .table-wrapper {
            overflow-x: auto;
        }
        
        table {
            width: 100%;
            border-collapse: collapse;
            font-size: 14px;
        }
        
        th, td {
            padding: 12px 15px;
            text-align: left;
            border-bottom: 1px solid #eee;
        }
        
        th {
            background: #f8f9fa;
            font-weight: 600;
            color: #333;
            position: sticky;
            top: 0;
            cursor: pointer;
        }
        
        th:hover {
            background: #e9ecef;
        }
        
        tr:hover {
            background: #f8f9ff;
        }
        
        .credential {
            display: flex;
            align-items: center;
            gap: 8px;
        }
        
        .credential code {
            background: #f0f0f0;
            padding: 4px 8px;
            border-radius: 4px;
            font-family: 'Monaco', 'Menlo', monospace;
            font-size: 13px;
            max-width: 200px;
            overflow: hidden;
            text-overflow: ellipsis;
            white-space: nowrap;
        }
        
        .copy-btn {
            padding: 4px 8px;
            background: #667eea;
            color: white;
            border: none;
            border-radius: 4px;
            cursor: pointer;
            font-size: 12px;
        }
        
        .copy-btn:hover {
            background: #5a6fd6;
        }
        
        .auth-badge {
            display: inline-block;
            padding: 4px 10px;
            border-radius: 12px;
            font-size: 12px;
            font-weight: 500;
        }
        
        .auth-password {
            background: #d4edda;
            color: #155724;
        }
        
        .auth-key {
            background: #cce5ff;
            color: #004085;
        }
        
        .auth-both {
            background: #fff3cd;
            color: #856404;
        }
        
        .auth-unknown {
            background: #f8f9fa;
            color: #666;
        }
        
        .detail-panel {
            margin-top: 20px;
            background: #f8f9fa;
            border-radius: 12px;
            padding: 20px;
            display: none;
        }
        
        .detail-panel h3 {
            font-size: 16px;
            color: #333;
            margin-bottom: 15px;
        }
        
        .detail-row {
            display: flex;
            margin-bottom: 10px;
        }
        
        .detail-label {
            width: 120px;
            font-weight: 500;
            color: #666;
        }
        
        .detail-value {
            flex: 1;
            word-break: break-all;
        }
        
        .private-key-display {
            background: #1e1e1e;
            color: #d4d4d4;
            padding: 15px;
            border-radius: 8px;
            font-family: 'Monaco', 'Menlo', monospace;
            font-size: 12px;
            max-height: 300px;
            overflow-y: auto;
            white-space: pre-wrap;
            word-break: break-all;
        }
        
        .status-bar {
            position: fixed;
            bottom: 0;
            left: 0;
            right: 0;
            background: rgba(0, 0, 0, 0.8);
            color: white;
            padding: 10px 20px;
            text-align: center;
            font-size: 14px;
            display: none;
        }
        
        .error {
            background: #f8d7da;
            color: #721c24;
            padding: 15px;
            border-radius: 8px;
            margin-top: 20px;
        }
        
        .success {
            background: #d4edda;
            color: #155724;
            padding: 15px;
            border-radius: 8px;
            margin-top: 20px;
        }
        
        .footer {
            padding: 20px;
            border-top: 1px solid #eee;
        }
        
        .disclaimer {
            background: #f8f9fa;
            border-radius: 8px;
            padding: 15px;
            margin-bottom: 15px;
        }
        
        .disclaimer h4 {
            font-size: 14px;
            color: #333;
            margin-bottom: 10px;
        }
        
        .disclaimer p {
            font-size: 12px;
            color: #666;
            line-height: 1.6;
            margin-bottom: 5px;
        }
        
        .disclaimer .warning {
            color: #dc3545;
            font-weight: 500;
        }
        
        .github-link {
            text-align: center;
            padding: 12px;
            background: #f6f8fa;
            border-radius: 8px;
            margin-bottom: 12px;
        }
        
        .github-link a {
            display: inline-flex;
            align-items: center;
            gap: 8px;
            color: #24292e;
            text-decoration: none;
            font-weight: 500;
            font-size: 14px;
        }
        
        .github-link a:hover {
            color: #0366d6;
        }
        
        .github-link span {
            display: block;
            font-size: 12px;
            color: #666;
            margin-top: 5px;
        }
        
        .copyright {
            text-align: center;
            color: #888;
            font-size: 12px;
        }
        
        /* 模态框 */
        .modal {
            display: none;
            position: fixed;
            top: 0;
            left: 0;
            right: 0;
            bottom: 0;
            background: rgba(0, 0, 0, 0.5);
            z-index: 1000;
            align-items: center;
            justify-content: center;
        }
        
        .modal.active {
            display: flex;
        }
        
        .security-notice {
            display: flex;
            align-items: center;
            background: linear-gradient(135deg, #fff9e6 0%, #fff3cd 100%);
            border: 1px solid #ffc107;
            border-radius: 12px;
            padding: 16px 20px;
            margin-bottom: 25px;
        }
        
        .security-icon {
            font-size: 28px;
            margin-right: 15px;
        }
        
        .security-text {
            font-size: 14px;
            color: #666;
            line-height: 1.6;
        }
        
        .security-text .highlight {
            color: #28a745;
            font-weight: 600;
        }
        
        .modal-content {
            background: white;
            border-radius: 12px;
            padding: 30px;
            max-width: 800px;
            max-height: 80vh;
            overflow-y: auto;
            width: 90%;
        }
        
        .modal-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 20px;
        }
        
        .modal-header h2 {
            font-size: 18px;
            color: #333;
        }
        
        .modal-close {
            background: none;
            border: none;
            font-size: 24px;
            cursor: pointer;
            color: #888;
        }
        
        .modal-close:hover {
            color: #333;
        }
    </style>
</head>
<body>
    <div class="container">
        <div class="header">
            <h1>FinalShell 密码解密工具</h1>
            <p>解析 FinalShell 配置文件，解密存储的密码和 SSH 私钥</p>
        </div>
        
        <div class="content">
            <!-- 安全声明 -->
            <div class="security-notice">
                <div class="security-icon">🔒</div>
                <div class="security-text">
                    <strong>安全声明：</strong>您上传的文件仅在服务器内存中临时处理，<span class="highlight">不会被存储、记录或持久化到任何位置</span>。解密完成后，数据随请求结束即被释放。本站不收集任何用户信息，请放心使用。
                </div>
            </div>
            
            <!-- 配置文件位置说明 -->
            <div class="section">
                <h2>配置文件位置</h2>
                <div class="info-box">
                    <h3>请在以下目录中查找配置文件：</h3>
                    <ul>
                        <li><strong>macOS:</strong> <code>~/Library/FinalShell/</code> 或 <code>~/Library/Application Support/finalshell/</code></li>
                        <li><strong>Windows:</strong> <code>C:\Users\用户名\AppData\Local\finalshell\</code></li>
                        <li><strong>Linux:</strong> <code>~/.finalshell/</code> 或 <code>~/.local/share/finalshell/</code></li>
                    </ul>
                    <p style="margin-top: 10px; font-size: 13px; color: #666;">
                        需要上传的文件：<code>config.json</code>（在 FinalShell 根目录）和 <code>conn/*_connect_config.json</code>（连接配置文件）
                    </p>
                </div>
            </div>
            
            <!-- 文件上传 -->
            <div class="section">
                <h2>上传配置文件</h2>
                <div class="upload-area" id="uploadArea">
                    <input type="file" id="fileInput" multiple accept=".json">
                    <label for="fileInput">选择文件</label>
                    <p>支持同时上传多个 JSON 文件（config.json 和 *_connect_config.json）</p>
                </div>
                <div class="file-list" id="fileList"></div>
                
                <div class="btn-group">
                    <button class="btn" id="parseBtn" disabled>开始解析</button>
                </div>
            </div>
            
            <!-- 结果展示 -->
            <div class="results" id="results" style="display: none;">
                <h2>解析结果</h2>
                <div id="resultContent"></div>
            </div>
        </div>
        
        <div class="footer">
            <div class="disclaimer">
                <h4>免责声明</h4>
                <p>本工具仅供学习交流使用，使用者需自行承担使用风险。</p>
                <p>本工具不隶属于 FinalShell 官方，仅用于对本地配置文件进行解析与展示。请勿向 FinalShell 官方反馈任何问题，请勿在 FinalShell 官方社区提及此工具。</p>
                <p class="warning">本工具仅可用于合法场景（数据备份、安全审计、自用环境迁移）。请勿在未授权的环境中使用。解析后的私钥与密码请妥善保管，避免泄露。</p>
            </div>
            <div class="github-link">
                <a href="https://github.com/52nav/FinalshellPasswordDecoder" target="_blank" rel="noopener noreferrer">
                    <svg height="16" viewBox="0 0 16 16" width="16" fill="currentColor">
                        <path d="M8 0C3.58 0 0 3.58 0 8c0 3.54 2.29 6.53 5.47 7.59.4.07.55-.17.55-.38 0-.19-.01-.82-.01-1.49-2.01.37-2.53-.49-2.69-.94-.09-.23-.48-.94-.82-1.13-.28-.15-.68-.52-.01-.53.63-.01 1.08.58 1.23.82.72 1.21 1.87.87 2.33.66.07-.52.28-.87.51-1.07-1.78-.2-3.64-.89-3.64-3.95 0-.87.31-1.59.82-2.15-.08-.2-.36-1.02.08-2.12 0 0 .67-.21 2.2.82.64-.18 1.32-.27 2-.27.68 0 1.36.09 2 .27 1.53-1.04 2.2-.82 2.2-.82.44 1.1.16 1.92.08 2.12.51.56.82 1.27.82 2.15 0 3.07-1.87 3.75-3.65 3.95.29.25.54.73.54 1.48 0 1.07-.01 1.93-.01 2.2 0 .21.15.46.55.38A8.013 8.013 0 0016 8c0-4.42-3.58-8-8-8z"></path>
                    </svg>
                    GitHub 开源地址
                </a>
                <span>欢迎 Star 和 Fork，也可以自行部署使用</span>
            </div>
            <p class="copyright">FinalShell 密码解密工具 - 仅供学习交流使用</p>
        </div>
    </div>
    
    <!-- 详情模态框 -->
    <div class="modal" id="detailModal">
        <div class="modal-content">
            <div class="modal-header">
                <h2 id="modalTitle">连接详情</h2>
                <button class="modal-close" onclick="closeModal()">&times;</button>
            </div>
            <div id="modalBody"></div>
        </div>
    </div>
    
    <div class="status-bar" id="statusBar"></div>

    <script>
        // 文件存储
        let uploadedFiles = {};
        
        // DOM 元素
        const uploadArea = document.getElementById('uploadArea');
        const fileInput = document.getElementById('fileInput');
        const fileList = document.getElementById('fileList');
        const parseBtn = document.getElementById('parseBtn');
        const results = document.getElementById('results');
        const resultContent = document.getElementById('resultContent');
        const statusBar = document.getElementById('statusBar');
        
        // 拖拽上传
        uploadArea.addEventListener('dragover', (e) => {
            e.preventDefault();
            uploadArea.classList.add('dragover');
        });
        
        uploadArea.addEventListener('dragleave', () => {
            uploadArea.classList.remove('dragover');
        });
        
        uploadArea.addEventListener('drop', (e) => {
            e.preventDefault();
            uploadArea.classList.remove('dragover');
            handleFiles(e.dataTransfer.files);
        });
        
        // 文件选择
        fileInput.addEventListener('change', (e) => {
            handleFiles(e.target.files);
        });
        
        // 处理文件
        function handleFiles(files) {
            for (let file of files) {
                if (file.name.endsWith('.json')) {
                    const reader = new FileReader();
                    reader.onload = (e) => {
                        uploadedFiles[file.name] = {
                            content: e.target.result,
                            size: file.size
                        };
                        updateFileList();
                    };
                    reader.readAsText(file);
                }
            }
        }
        
        // 更新文件列表
        function updateFileList() {
            fileList.innerHTML = '';
            for (let name in uploadedFiles) {
                const file = uploadedFiles[name];
                const div = document.createElement('div');
                div.className = 'file-item';
                div.innerHTML = `
                    <div>
                        <span class="name">${name}</span>
                        <span class="size">${formatSize(file.size)}</span>
                    </div>
                    <span class="remove" onclick="removeFile('${name}')">&times;</span>
                `;
                fileList.appendChild(div);
            }
            parseBtn.disabled = Object.keys(uploadedFiles).length === 0;
        }
        
        // 删除文件
        function removeFile(name) {
            delete uploadedFiles[name];
            updateFileList();
        }
        
        // 格式化文件大小
        function formatSize(bytes) {
            if (bytes < 1024) return bytes + ' B';
            if (bytes < 1024 * 1024) return (bytes / 1024).toFixed(1) + ' KB';
            return (bytes / (1024 * 1024)).toFixed(1) + ' MB';
        }
        
        // 解析按钮点击
        parseBtn.addEventListener('click', async () => {
            parseBtn.disabled = true;
            parseBtn.textContent = '解析中...';
            showStatus('正在解析配置文件...');
            
            try {
                const formData = new FormData();
                for (let name in uploadedFiles) {
                    const blob = new Blob([uploadedFiles[name].content], { type: 'application/json' });
                    formData.append('files[]', blob, name);
                }
                
                const response = await fetch('api.php', {
                    method: 'POST',
                    body: formData
                });
                
                const text = await response.text();
                
                try {
                    const data = JSON.parse(text);
                    if (data.success) {
                        displayResults(data.results);
                    } else {
                        showError(data.error || '解析失败');
                    }
                } catch (e) {
                    showError('服务器返回无效响应: ' + text.substring(0, 200));
                }
            } catch (error) {
                showError('请求失败: ' + error.message);
            } finally {
                parseBtn.disabled = false;
                parseBtn.textContent = '开始解析';
                hideStatus();
            }
        });
        
        // 显示结果
        function displayResults(data) {
            if (data.length === 0) {
                resultContent.innerHTML = '<div class="error">未找到任何连接配置</div>';
                results.style.display = 'block';
                return;
            }
            
            let html = `
                <div class="success">成功解析 ${data.length} 个连接配置</div>
                <div class="table-wrapper">
                    <table id="resultTable">
                        <thead>
                            <tr>
                                <th onclick="sortTable(0)">名称</th>
                                <th onclick="sortTable(1)">主机</th>
                                <th onclick="sortTable(2)">端口</th>
                                <th onclick="sortTable(3)">用户名</th>
                                <th onclick="sortTable(4)">认证方式</th>
                                <th onclick="sortTable(5)">凭据</th>
                            </tr>
                        </thead>
                        <tbody>
            `;
            
            data.forEach((item, index) => {
                const authClass = item.auth_mode.includes('密码') && item.auth_mode.includes('密钥') ? 'auth-both' :
                                  item.auth_mode.includes('密码') ? 'auth-password' :
                                  item.auth_mode.includes('密钥') ? 'auth-key' : 'auth-unknown';
                
                const credential = item.decoded_password || (item.decoded_private_key ? '私钥' : '');
                
                html += `
                    <tr onclick="showDetail(${index})">
                        <td>${escapeHtml(item.name || '未命名')}</td>
                        <td>${escapeHtml(item.host || '-')}</td>
                        <td>${item.port || '-'}</td>
                        <td>${escapeHtml(item.user_name || '-')}</td>
                        <td><span class="auth-badge ${authClass}">${escapeHtml(item.auth_mode)}</span></td>
                        <td>
                            <div class="credential">
                                <code title="${escapeHtml(credential)}">${escapeHtml(credential.substring(0, 20))}${credential.length > 20 ? '...' : ''}</code>
                                <button class="copy-btn" onclick="event.stopPropagation(); copyToClipboard('${escapeHtml(credential)}')">复制</button>
                            </div>
                        </td>
                    </tr>
                `;
            });
            
            html += '</tbody></table></div>';
            resultContent.innerHTML = html;
            results.style.display = 'block';
            
            // 存储结果以便查看详情
            window.currentResults = data;
        }
        
        // 显示详情
        function showDetail(index) {
            const item = window.currentResults[index];
            const modal = document.getElementById('detailModal');
            const modalTitle = document.getElementById('modalTitle');
            const modalBody = document.getElementById('modalBody');
            
            modalTitle.textContent = item.name || '连接详情';
            
            let html = `
                <div class="detail-row">
                    <div class="detail-label">文件名</div>
                    <div class="detail-value">${escapeHtml(item.file_name)}</div>
                </div>
                <div class="detail-row">
                    <div class="detail-label">主机</div>
                    <div class="detail-value">${escapeHtml(item.host || '-')}</div>
                </div>
                <div class="detail-row">
                    <div class="detail-label">端口</div>
                    <div class="detail-value">${item.port || '-'}</div>
                </div>
                <div class="detail-row">
                    <div class="detail-label">用户名</div>
                    <div class="detail-value">${escapeHtml(item.user_name || '-')}</div>
                </div>
                <div class="detail-row">
                    <div class="detail-label">认证方式</div>
                    <div class="detail-value">${escapeHtml(item.auth_mode)}</div>
                </div>
            `;
            
            if (item.decoded_password) {
                html += `
                    <div class="detail-row">
                        <div class="detail-label">密码</div>
                        <div class="detail-value">
                            <div class="credential">
                                <code>${escapeHtml(item.decoded_password)}</code>
                                <button class="copy-btn" onclick="copyToClipboard('${escapeHtml(item.decoded_password)}')">复制</button>
                            </div>
                        </div>
                    </div>
                `;
            }
            
            if (item.decoded_private_key) {
                html += `
                    <div class="detail-row">
                        <div class="detail-label">私钥</div>
                        <div class="detail-value">
                            <div class="private-key-display">${escapeHtml(item.decoded_private_key)}</div>
                            <button class="copy-btn" style="margin-top: 10px;" onclick="copyToClipboard(\`${escapeJs(item.decoded_private_key)}\`)">复制私钥</button>
                        </div>
                    </div>
                `;
            }
            
            modalBody.innerHTML = html;
            modal.classList.add('active');
        }
        
        // 关闭模态框
        function closeModal() {
            document.getElementById('detailModal').classList.remove('active');
        }
        
        // 点击模态框外部关闭
        document.getElementById('detailModal').addEventListener('click', (e) => {
            if (e.target.id === 'detailModal') {
                closeModal();
            }
        });
        
        // 复制到剪贴板
        function copyToClipboard(text) {
            navigator.clipboard.writeText(text).then(() => {
                showStatus('已复制到剪贴板');
                setTimeout(hideStatus, 2000);
            });
        }
        
        // 显示状态
        function showStatus(message) {
            statusBar.textContent = message;
            statusBar.style.display = 'block';
        }
        
        // 隐藏状态
        function hideStatus() {
            statusBar.style.display = 'none';
        }
        
        // 显示错误
        function showError(message) {
            resultContent.innerHTML = `<div class="error">${escapeHtml(message)}</div>`;
            results.style.display = 'block';
        }
        
        // HTML 转义
        function escapeHtml(text) {
            if (!text) return '';
            const div = document.createElement('div');
            div.textContent = text;
            return div.innerHTML;
        }
        
        // JavaScript 转义
        function escapeJs(text) {
            if (!text) return '';
            return text.replace(/\\/g, '\\\\').replace(/`/g, '\\`').replace(/\$/g, '\\$');
        }
        
        // 表格排序
        let sortDirection = {};
        function sortTable(columnIndex) {
            const table = document.getElementById('resultTable');
            const tbody = table.querySelector('tbody');
            const rows = Array.from(tbody.querySelectorAll('tr'));
            
            sortDirection[columnIndex] = !sortDirection[columnIndex];
            
            rows.sort((a, b) => {
                const aText = a.cells[columnIndex].textContent.trim();
                const bText = b.cells[columnIndex].textContent.trim();
                
                const aNum = parseFloat(aText);
                const bNum = parseFloat(bText);
                
                if (!isNaN(aNum) && !isNaN(bNum)) {
                    return sortDirection[columnIndex] ? aNum - bNum : bNum - aNum;
                }
                
                return sortDirection[columnIndex] ? 
                    aText.localeCompare(bText) : 
                    bText.localeCompare(aText);
            });
            
            rows.forEach(row => tbody.appendChild(row));
        }
    </script>
</body>
</html>
