<!DOCTYPE html>
<html lang="vi">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Liên Quân Account Checker</title>
    <style>
        * { margin: 0; padding: 0; box-sizing: border-box; }
        body { 
            font-family: Arial, sans-serif; 
            background: #0f172a; 
            color: #e2e8f0; 
            padding: 20px;
            line-height: 1.6;
        }
        .container {
            max-width: 1200px;
            margin: 0 auto;
            display: grid;
            grid-template-columns: 2fr 1fr;
            gap: 20px;
        }
        .card {
            background: #1e293b;
            padding: 20px;
            border-radius: 10px;
            border: 1px solid #334155;
        }
        h2, h3 { color: #38bdf8; margin-bottom: 15px; }
        .small { font-size: 12px; color: #94a3b8; }
        textarea, input, select {
            width: 100%;
            padding: 10px;
            border-radius: 6px;
            background: #334155;
            border: 1px solid #475569;
            color: #f1f5f9;
            margin-bottom: 10px;
        }
        button {
            padding: 10px 15px;
            border-radius: 6px;
            border: none;
            background: #3b82f6;
            color: white;
            font-weight: bold;
            cursor: pointer;
            margin: 5px;
        }
        button:hover { background: #2563eb; }
        button:disabled { background: #64748b; cursor: not-allowed; }
        .btn-ghost { background: #475569; }
        .log {
            background: #0f172a;
            border: 1px solid #334155;
            padding: 15px;
            border-radius: 6px;
            height: 300px;
            overflow-y: auto;
            font-family: monospace;
            font-size: 12px;
        }
        .progress {
            height: 20px;
            background: #334155;
            border-radius: 10px;
            overflow: hidden;
            margin: 15px 0;
        }
        .progress-bar {
            height: 100%;
            background: linear-gradient(90deg, #3b82f6, #8b5cf6);
            width: 0%;
            transition: width 0.3s;
            text-align: center;
            color: white;
            font-size: 12px;
            line-height: 20px;
        }
        .summary { font-size: 14px; }
        .flex { display: flex; gap: 10px; align-items: center; }
        .mb-10 { margin-bottom: 10px; }
    </style>
</head>
<body>
    <div class="container">
        <main class="card">
            <h2>🔍 Liên Quân Account Checker</h2>
            <p class="small mb-10">Nhập danh sách tài khoản hoặc upload file .txt để kiểm tra</p>

            <div class="mb-10">
                <label class="small">Endpoint (để trống để dùng local):</label>
                <input type="text" id="endpoint" placeholder="checkliquisun.php">
            </div>

            <div class="flex mb-10">
                <label><input type="radio" name="mode" id="modeManual" checked> Nhập thủ công</label>
                <label><input type="radio" name="mode" id="modeFile"> Upload file .txt</label>
            </div>

            <textarea id="accounts" rows="8" placeholder="username|password hoặc username:password (mỗi dòng 1 tài khoản)"></textarea>
            <input type="file" id="fileUpload" accept=".txt" style="display:none">

            <div class="mb-10">
                <label class="small">Cookie (nếu cần):</label>
                <input type="text" id="cookieString" placeholder="PHPSESSID=...">
            </div>

            <div class="flex">
                <button id="startBtn">▶ Bắt đầu Check</button>
                <button id="stopBtn" class="btn-ghost" disabled>■ Dừng</button>
                <button id="clearBtn" class="btn-ghost">Xóa</button>
                <div style="margin-left: auto">
                    <span class="small">Đồng thời:</span>
                    <select id="concurrency">
                        <option value="3">3</option>
                        <option value="6" selected>6</option>
                        <option value="10">10</option>
                    </select>
                </div>
            </div>

            <div class="progress">
                <div id="bar" class="progress-bar">0%</div>
            </div>

            <div class="flex">
                <button id="downloadSuccess" class="btn-ghost">📥 Thành công</button>
                <button id="downloadError" class="btn-ghost">📥 Lỗi</button>
                <button id="downloadWarn" class="btn-ghost">📥 Cảnh báo</button>
            </div>

            <h3>📋 Log</h3>
            <div id="log" class="log"></div>
        </main>

        <aside class="card">
            <h3>📊 Thống kê</h3>
            <div id="summary" class="summary">Tổng: 0 — Thành công: 0 — Lỗi: 0 — Cảnh báo: 0</div>
            <hr style="margin: 15px 0; border-color: #334155;">
            <p class="small">🔒 Dữ liệu được xử lý an toàn. Cookie không được lưu trữ.</p>
        </aside>
    </div>

    <script>
        // DOM Elements
        const elements = {
            accounts: document.getElementById('accounts'),
            fileUpload: document.getElementById('fileUpload'),
            modeManual: document.getElementById('modeManual'),
            modeFile: document.getElementById('modeFile'),
            startBtn: document.getElementById('startBtn'),
            stopBtn: document.getElementById('stopBtn'),
            clearBtn: document.getElementById('clearBtn'),
            bar: document.getElementById('bar'),
            log: document.getElementById('log'),
            cookieString: document.getElementById('cookieString'),
            endpoint: document.getElementById('endpoint'),
            concurrency: document.getElementById('concurrency'),
            downloadSuccess: document.getElementById('downloadSuccess'),
            downloadError: document.getElementById('downloadError'),
            downloadWarn: document.getElementById('downloadWarn'),
            summary: document.getElementById('summary')
        };

        // State
        let state = {
            stopFlag: false,
            total: 0,
            done: 0,
            successList: [],
            errorList: [],
            warnList: []
        };

        // Event Listeners
        elements.modeFile.addEventListener('change', () => {
            elements.fileUpload.style.display = elements.modeFile.checked ? 'block' : 'none';
        });

        elements.fileUpload.addEventListener('change', (e) => {
            const file = e.target.files[0];
            if (!file) return;
            
            const reader = new FileReader();
            reader.onload = (e) => {
                elements.accounts.value = e.target.result.trim();
            };
            reader.readAsText(file);
        });

        elements.clearBtn.addEventListener('click', () => {
            elements.accounts.value = '';
            elements.log.innerHTML = '';
            resetState();
            updateSummary();
        });

        elements.stopBtn.addEventListener('click', () => {
            state.stopFlag = true;
            log('⏹️ Đã dừng kiểm tra');
        });

        elements.downloadSuccess.addEventListener('click', () => downloadFile('success.txt', state.successList));
        elements.downloadError.addEventListener('click', () => downloadFile('error.txt', state.errorList));
        elements.downloadWarn.addEventListener('click', () => downloadFile('warn.txt', state.warnList));

        elements.startBtn.addEventListener('click', startChecking);

        // Functions
        function log(message) {
            const time = new Date().toLocaleTimeString();
            const div = document.createElement('div');
            div.innerHTML = `<span style="color: #94a3b8">[${time}]</span> ${message}`;
            elements.log.prepend(div);
            
            // Limit log size
            if (elements.log.children.length > 100) {
                elements.log.removeChild(elements.log.lastChild);
            }
        }

        function downloadFile(filename, data) {
            if (data.length === 0) {
                alert('Không có dữ liệu để tải!');
                return;
            }
            
            const blob = new Blob([data.join('\n')], { type: 'text/plain' });
            const url = URL.createObjectURL(blob);
            const a = document.createElement('a');
            a.href = url;
            a.download = filename;
            document.body.appendChild(a);
            a.click();
            document.body.removeChild(a);
            URL.revokeObjectURL(url);
        }

        function updateProgress() {
            const percent = state.total ? Math.round((state.done / state.total) * 100) : 0;
            elements.bar.style.width = percent + '%';
            elements.bar.textContent = percent + '%';
            
            elements.summary.textContent = 
                `Tổng: ${state.total} — Thành công: ${state.successList.length} — Lỗi: ${state.errorList.length} — Cảnh báo: ${state.warnList.length}`;
        }

        function resetState() {
            state.stopFlag = false;
            state.total = 0;
            state.done = 0;
            state.successList = [];
            state.errorList = [];
            state.warnList = [];
            updateProgress();
        }

        async function checkAccount(accountLine) {
            const parts = accountLine.split(/[:|]/).map(p => p.trim());
            if (parts.length < 2) {
                return { success: false, error: 'Định dạng sai' };
            }

            const [username, password] = parts;
            const formData = new URLSearchParams();
            formData.append('account', username);
            formData.append('password', password);
            
            if (elements.cookieString.value) {
                formData.append('cookieString', elements.cookieString.value);
            }
            
            const endpoint = elements.endpoint.value.trim();
            if (endpoint && endpoint !== './tool_final.php') {
                formData.append('endpoint', endpoint);
            }

            try {
                const response = await fetch(window.location.href, {
                    method: 'POST',
                    headers: {
                        'X-Requested-With': 'XMLHttpRequest'
                    },
                    body: formData
                });
                
                const result = await response.json();
                return { success: true, data: result };
            } catch (error) {
                return { success: false, error: error.message };
            }
        }

        async function startChecking() {
            const accountsText = elements.accounts.value.trim();
            if (!accountsText) {
                alert('Vui lòng nhập danh sách tài khoản!');
                return;
            }

            resetState();
            state.stopFlag = false;
            
            const accounts = accountsText.split('\n')
                .map(line => line.trim())
                .filter(line => line.length > 0);

            state.total = accounts.length;
            elements.startBtn.disabled = true;
            elements.stopBtn.disabled = false;
            
            updateProgress();
            log('🚀 Bắt đầu kiểm tra ' + state.total + ' tài khoản...');

            const concurrency = parseInt(elements.concurrency.value) || 3;
            await processAccounts(accounts, concurrency);
            
            elements.startBtn.disabled = false;
            elements.stopBtn.disabled = true;
            log('✅ Hoàn thành!');
        }

        async function processAccounts(accounts, concurrency) {
            let index = 0;
            const workers = [];
            
            for (let i = 0; i < concurrency; i++) {
                workers.push(worker());
            }
            
            async function worker() {
                while (index < accounts.length && !state.stopFlag) {
                    const account = accounts[index++];
                    await processSingleAccount(account);
                }
            }
            
            await Promise.all(workers);
        }

        async function processSingleAccount(accountLine) {
            if (state.stopFlag) return;
            
            log(`🔍 Đang check: ${accountLine}`);
            
            const result = await checkAccount(accountLine);
            state.done++;
            
            if (!result.success) {
                state.errorList.push(`${accountLine} | ${result.error}`);
                log(`❌ ${accountLine} → ${result.error}`);
            } else {
                const data = result.data;
                
                if (data.status === false) {
                    state.warnList.push(`${accountLine} | ${data.message || 'Lỗi'}`);
                    log(`⚠️ ${accountLine} → ${data.message || 'Lỗi'}`);
                } else {
                    state.successList.push(`${accountLine} | ${JSON.stringify(data).substring(0, 100)}`);
                    log(`✅ ${accountLine} → Thành công`);
                }
            }
            
            updateProgress();
        }
    </script>
</body>
</html>