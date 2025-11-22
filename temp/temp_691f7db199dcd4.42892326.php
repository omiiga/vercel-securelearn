<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Command Execution Workshop - Level 1 (Cyberpunk)</title>
    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }
        
        body {
            font-family: -apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, sans-serif;
            background: #000000;
            min-height: 100vh;
            padding: 40px 20px;
            display: flex;
            align-items: center;
            justify-content: center;
        }
        
        .browser-window {
            width: 100%;
            max-width: 1200px;
            background: #000000;
            border-radius: 12px;
            box-shadow: 0 25px 50px rgba(0, 255, 0, 0.1), 0 0 0 2px #333333;
            overflow: hidden;
            position: relative;
            border: 3px solid #000000;
        }
        
        .browser-header {
            background: linear-gradient(to bottom, #2a2a2a, #1a1a1a);
            padding: 12px 20px;
            border-bottom: 1px solid #333333;
            display: flex;
            align-items: center;
            gap: 15px;
        }
        
        .browser-controls {
            display: flex;
            gap: 8px;
        }
        
        .control-button {
            width: 12px;
            height: 12px;
            border-radius: 50%;
            border: none;
            cursor: default;
        }
        
        .close-btn { background: #ff5f57; }
        .minimize-btn { background: #ffbd2e; }
        .maximize-btn { background: #28ca42; }
        
        .address-bar {
            flex: 1;
            background: #1a1a1a;
            border: 1px solid #333333;
            border-radius: 6px;
            padding: 8px 15px;
            font-size: 14px;
            color: #00ff00;
            font-family: 'Courier New', monospace;
            cursor: not-allowed;
            user-select: none;
        }
        
        .browser-content {
            background: #ffffff;
            min-height: 600px;
            padding: 0;
        }
        
        .website-container {
            background: linear-gradient(135deg, #f8f9fa 0%, #e9ecef 100%);
            min-height: 600px;
            padding: 60px 40px;
            display: flex;
            align-items: center;
            justify-content: center;
        }
        
        .login-card {
            background: #ffffff;
            border-radius: 8px;
            padding: 50px;
            box-shadow: 0 2px 10px rgba(0, 0, 0, 0.1);
            width: 100%;
            max-width: 500px;
            text-align: center;
            border: 1px solid #dee2e6;
        }
        
        .logo {
            font-size: 2.5em;
            margin-bottom: 10px;
            color: #495057;
            font-weight: 700;
        }
        
        .site-title {
            color: #212529;
            font-size: 1.8em;
            margin-bottom: 10px;
            font-weight: 600;
        }
        
        .site-subtitle {
            color: #6c757d;
            margin-bottom: 40px;
            font-size: 1.1em;
        }
        
        .security-notice {
            background: linear-gradient(135deg, #dc3545, #c82333);
            color: white;
            border-radius: 4px;
            padding: 15px;
            margin-bottom: 20px;
            font-size: 0.9em;
            font-weight: 600;
            box-shadow: 0 2px 8px rgba(220, 53, 69, 0.3);
            text-shadow: 0 1px 2px rgba(0, 0, 0, 0.3);
        }

        .security-notice strong {
            color: #fff;
            text-shadow: 0 0 10px rgba(255, 255, 255, 0.8);
        }
        
        .login-form {
            text-align: left;
        }
        
        .form-group {
            margin-bottom: 25px;
        }
        
        .form-label {
            display: block;
            margin-bottom: 8px;
            font-weight: 600;
            color: #495057;
            font-size: 1.1em;
        }
        
        .form-input {
            width: 100%;
            padding: 15px 20px;
            border: 1px solid #ced4da;
            border-radius: 4px;
            font-size: 16px;
            transition: all 0.3s ease;
            background: #ffffff;
            font-family: inherit;
            color: #495057;
        }
        
        .form-input:focus {
            outline: none;
            border-color: #007bff;
            box-shadow: 0 0 0 2px rgba(0, 123, 255, 0.25);
        }
        
        .login-button {
            width: 100%;
            padding: 15px;
            background: #007bff;
            color: white;
            border: none;
            border-radius: 4px;
            font-size: 16px;
            font-weight: 600;
            cursor: pointer;
            transition: all 0.3s ease;
            margin-top: 10px;
        }
        
        .login-button:hover {
            background: #0056b3;
            transform: translateY(-1px);
            box-shadow: 0 4px 8px rgba(0, 123, 255, 0.3);
        }
        
        .login-button:active {
            transform: translateY(0);
        }
        
        .login-button:disabled {
            opacity: 0.7;
            cursor: not-allowed;
            transform: none;
        }
        
        .results-section {
            margin-top: 30px;
            padding: 25px;
            background: #000000;
            border-radius: 8px;
            border: 2px solid #333333;
            opacity: 0;
            max-height: 0;
            overflow: hidden;
            transition: all 0.5s ease;
        }
        
        .results-section.show {
            opacity: 1;
            max-height: 1000px;
        }
        
        .terminal-header {
            display: flex;
            align-items: center;
            gap: 10px;
            margin-bottom: 15px;
            padding-bottom: 10px;
            border-bottom: 1px solid #333333;
        }
        
        .terminal-icon {
            color: #00ff00;
            font-size: 1.2em;
        }
        
        .terminal-title {
            color: #ffffff;
            font-weight: 600;
            font-size: 1.1em;
        }
        
        .command-output {
            color: #00ff00;
            font-family: 'Courier New', monospace;
            font-size: 14px;
            line-height: 1.6;
            white-space: pre-wrap;
            word-break: break-all;
            background: #000000;
            padding: 20px;
            border-radius: 4px;
            border: 1px solid #333333;
            max-height: 400px;
            overflow-y: auto;
        }
        
        .success-banner {
            background: linear-gradient(135deg, #28a745, #20c997);
            color: white;
            padding: 20px;
            border-radius: 4px;
            margin-top: 20px;
            text-align: center;
            font-weight: 600;
            font-size: 1.1em;
            box-shadow: 0 4px 8px rgba(40, 167, 69, 0.3);
            opacity: 0;
            transform: translateY(20px);
            transition: all 0.3s ease;
        }
        
        .success-banner.show {
            opacity: 1;
            transform: translateY(0);
        }
        
        .vulnerability-banner {
            background: linear-gradient(135deg, #dc3545, #c82333);
            color: white;
            padding: 20px;
            border-radius: 4px;
            margin-top: 20px;
            text-align: center;
            font-weight: 600;
            font-size: 1.1em;
            box-shadow: 0 4px 8px rgba(220, 53, 69, 0.3);
            opacity: 0;
            transform: translateY(20px);
            transition: all 0.3s ease;
        }
        
        .vulnerability-banner.show {
            opacity: 1;
            transform: translateY(0);
        }
        
        .hint-controls {
            margin-top: 30px;
            display: flex;
            justify-content: center;
            align-items: center;
            gap: 15px;
        }
        
        .hint-toggle {
            background: #6c757d;
            color: white;
            border: none;
            border-radius: 50%;
            width: 50px;
            height: 50px;
            font-size: 1.5em;
            cursor: pointer;
            transition: all 0.3s ease;
            display: flex;
            align-items: center;
            justify-content: center;
            box-shadow: 0 2px 8px rgba(0, 0, 0, 0.2);
        }
        
        .hint-toggle:hover {
            background: #5a6268;
            transform: scale(1.1);
            box-shadow: 0 4px 12px rgba(0, 0, 0, 0.3);
        }
        
        .hint-toggle.active {
            background: #007bff;
            box-shadow: 0 0 20px rgba(0, 123, 255, 0.5);
        }
        
        .hint-label {
            color: #6c757d;
            font-size: 0.9em;
            font-weight: 500;
        }
        
        .hint-section {
            margin-top: 20px;
            padding: 25px;
            background: #f8f9fa;
            border-radius: 8px;
            border: 1px solid #dee2e6;
            opacity: 0;
            max-height: 0;
            overflow: hidden;
            transition: all 0.5s ease;
        }
        
        .hint-section.show {
            opacity: 1;
            max-height: 500px;
        }
        
        .hint-title {
            color: #495057;
            font-size: 1.2em;
            font-weight: 600;
            margin-bottom: 15px;
            display: flex;
            align-items: center;
            gap: 10px;
        }
        
        .hint-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
            gap: 15px;
        }
        
        .hint-item {
            background: #ffffff;
            padding: 15px;
            border-radius: 4px;
            border: 1px solid #dee2e6;
            color: #495057;
            cursor: pointer;
            transition: all 0.3s ease;
        }
        
        .hint-item:hover {
            transform: translateY(-2px);
            box-shadow: 0 4px 8px rgba(0, 0, 0, 0.1);
            border-color: #007bff;
        }
        
        .hint-item h4 {
            margin-bottom: 10px;
            color: #007bff;
            font-size: 0.9em;
            font-weight: 600;
        }
        
        .hint-code {
            background: #f8f9fa;
            border: 1px solid #dee2e6;
            padding: 4px 8px;
            border-radius: 3px;
            font-family: 'Courier New', monospace;
            font-size: 12px;
            color: #dc3545;
            display: inline-block;
            margin: 2px;
            cursor: pointer;
            transition: all 0.2s ease;
        }
        
        .hint-code:hover {
            background: #dc3545;
            color: white;
            transform: scale(1.05);
            border-color: #dc3545;
        }

        .typing-animation {
            overflow: hidden;
            border-right: 2px solid #00ff00;
            white-space: nowrap;
            animation: typing 2s steps(40, end), blink-caret 0.75s step-end infinite;
        }

        @keyframes typing {
            from { width: 0; }
            to { width: 100%; }
        }

        @keyframes blink-caret {
            from, to { border-color: transparent; }
            50% { border-color: #00ff00; }
        }
        
        @media (max-width: 768px) {
            body {
                padding: 20px 10px;
            }
            
            .website-container {
                padding: 40px 20px;
            }
            
            .login-card {
                padding: 30px 25px;
            }
            
            .browser-header {
                padding: 10px 15px;
            }
            
            .address-bar {
                font-size: 12px;
                padding: 6px 12px;
            }
            
            .hint-grid {
                grid-template-columns: 1fr;
            }
        }
    </style>
</head>
<body>
    <div class="browser-window">
        <!-- Browser Header -->
        <div class="browser-header">
            <div class="browser-controls">
                <div class="control-button close-btn"></div>
                <div class="control-button minimize-btn"></div>
                <div class="control-button maximize-btn"></div>
            </div>
            <div class="address-bar">🔒 https://portal.hack.me/secure-login</div>
        </div>
        
        <!-- Browser Content -->
        <div class="browser-content">
            <div class="website-container">
                <div class="login-card">
                    <div class="logo">🏢</div>
                    <h1 class="site-title">Hack.me</h1>
                    <p class="site-subtitle">Secure Corporate Portal</p>
                    
                    <div class="security-notice">
                        <strong>🔐 CLASSIFIED ACCESS SYSTEM:</strong> Unauthorized access attempts are monitored and logged. All activities are traced to government security databases. Proceed only if you have legitimate clearance credentials.
                    </div>
                    
                    <form class="login-form" id="loginForm">
                        <div class="form-group">
                            <label class="form-label" for="username">Employee ID</label>
                            <input class="form-input" type="text" id="username" name="username" 
                                   value="Admin" placeholder="Enter your employee ID">
                        </div>
                        
                        <div class="form-group">
                            <label class="form-label" for="password">Security Token</label>
                            <input class="form-input" type="password" id="password" name="password" 
                                   value="" placeholder="Enter your security token">
                        </div>
                        
                        <button type="submit" class="login-button" id="loginBtn">Authenticate</button>
                    </form>
                    
                    <div class="results-section" id="resultsSection">
                        <div class="terminal-header">
                            <span class="terminal-icon">💻</span>
                            <span class="terminal-title">System Response</span>
                        </div>
                        
                        <div class="command-output" id="commandOutput"></div>
                        
                        <div class="success-banner" id="successBanner">
                            🎉 ACCESS GRANTED - Welcome Administrator!
                        </div>
                        
                        <div class="vulnerability-banner" id="vulnerabilityBanner">
                            ⚠️ COMMAND INJECTION DETECTED
                        </div>
                    </div>
                    
                    <div class="hint-controls">
                        <span class="hint-label">Need help?</span>
                        <button class="hint-toggle" id="hintToggle" onclick="toggleHints()">💡</button>
                    </div>
                    
                    <div class="hint-section" id="hintSection">
                        <div class="hint-title">
                            🎯 Penetration Testing Toolkit
                        </div>
                        <div class="hint-grid">
                            <div class="hint-item">
                                <h4>System Enumeration</h4>
                                <span class="hint-code" onclick="fillUsername('whoami')">whoami</span>
                                <span class="hint-code" onclick="fillUsername('pwd')">pwd</span>
                                <span class="hint-code" onclick="fillUsername('ls -la')">ls -la</span>
                            </div>
                            <div class="hint-item">
                                <h4>Command Chaining</h4>
                                <span class="hint-code" onclick="fillUsername('Admin; id')">Admin; id</span>
                                <span class="hint-code" onclick="fillUsername('Admin && pwd')">Admin && pwd</span>
                                <span class="hint-code" onclick="fillUsername('Admin | whoami')">Admin | whoami</span>
                            </div>
                            <div class="hint-item">
                                <h4>Advanced Injection</h4>
                                <span class="hint-code" onclick="fillUsername('$(whoami)')">$(whoami)</span>
                                <span class="hint-code" onclick="fillUsername('`date`')">`date`</span>
                                <span class="hint-code" onclick="fillUsername('Admin`id`')">Admin`id`</span>
                            </div>
                            <div class="hint-item">
                                <h4>Valid Credentials</h4>
                                <span class="hint-code" onclick="fillUsername('Admin')">Admin</span>
                                <span class="hint-code" onclick="fillPassword('ufoundmypassword')">ufoundmypassword</span>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <script>
        // Safe Command Simulation Engine
        class CommandSimulator {
            constructor() {
                this.simulatedUser = "www-data";
                this.simulatedPath = "/var/www/html";
                this.simulatedHostname = "hackme-server";
            }

            simulate(input) {
                const cleanInput = input.trim().toLowerCase();
                
                // Basic commands
                if (cleanInput.includes('whoami')) {
                    return this.simulatedUser + "\n";
                }
                
                if (cleanInput.includes('pwd')) {
                    return this.simulatedPath + "\n";
                }
                
                if (cleanInput.includes('hostname')) {
                    return this.simulatedHostname + "\n";
                }
                
                if (cleanInput.includes('date')) {
                    return new Date().toString() + "\n";
                }
                
                if (cleanInput.includes('id')) {
                    return "uid=33(www-data) gid=33(www-data) groups=33(www-data)\n";
                }
                
                if (cleanInput.includes('ls')) {
                    if (cleanInput.includes('-la')) {
                        return "total 24\ndrwxr-xr-x 3 www-data www-data 4096 Oct 16 12:00 .\ndrwxr-xr-x 3 root     root     4096 Oct 15 10:30 ..\n-rw-r--r-- 1 www-data www-data  220 Oct 16 12:00 .bash_logout\n-rw-r--r-- 1 www-data www-data 3526 Oct 16 12:00 .bashrc\ndrwxr-xr-x 2 www-data www-data 4096 Oct 16 12:00 admin\n-rw-r--r-- 1 www-data www-data 2847 Oct 16 12:00 index.php\n-rw-r--r-- 1 www-data www-data  675 Oct 16 12:00 login.php\n-rw-r--r-- 1 www-data www-data  157 Oct 16 12:00 secret.txt\n";
                    } else {
                        return "admin\nindex.php\nlogin.php\nsecret.txt\n";
                    }
                }
                
                if (cleanInput.includes('cat')) {
                    if (cleanInput.includes('secret.txt')) {
                        return "🏆 FLAG{command_injection_master_2024}\nCongratulations! You've successfully exploited a command injection vulnerability!\n";
                    } else if (cleanInput.includes('/etc/passwd')) {
                        return "root:x:0:0:root:/root:/bin/bash\nwww-data:x:33:33:www-data:/var/www:/usr/sbin/nologin\nnobody:x:65534:65534:nobody:/nonexistent:/usr/sbin/nologin\n";
                    } else {
                        return "cat: No such file or directory\n";
                    }
                }
                
                if (cleanInput.includes('ps')) {
                    return "  PID TTY          TIME CMD\n 1234 pts/0    00:00:00 bash\n 5678 pts/0    00:00:00 apache2\n 9012 pts/0    00:00:00 mysql\n 3456 pts/0    00:00:00 ps\n";
                }
                
                if (cleanInput.includes('uname')) {
                    if (cleanInput.includes('-a')) {
                        return "Linux hackme-server 5.4.0-74-generic #83-Ubuntu SMP Sat May 8 02:35:39 UTC 2021 x86_64 x86_64 x86_64 GNU/Linux\n";
                    } else {
                        return "Linux\n";
                    }
                }

                // Handle command chaining
                if (input.includes(';')) {
                    return this.handleCommandChaining(input, ';');
                }
                
                if (input.includes('&&')) {
                    return this.handleCommandChaining(input, '&&');
                }
                
                if (input.includes('|')) {
                    return this.handlePipes(input);
                }

                // Handle command substitution
                const dollarMatch = input.match(/\$\(([^)]+)\)/);
                if (dollarMatch) {
                    const innerCommand = dollarMatch[1];
                    const commandOutput = this.simulate(innerCommand).trim();
                    return commandOutput + "\n";
                }

                const backtickMatch = input.match(/`([^`]+)`/);
                if (backtickMatch) {
                    const innerCommand = backtickMatch[1];
                    const commandOutput = this.simulate(innerCommand).trim();
                    return commandOutput + "\n";
                }
                
                // Default case
                if (cleanInput === 'admin') {
                    return "bash: admin: command not found\n";
                }
                
                const firstWord = input.trim().split(' ')[0];
                return `bash: ${firstWord}: command not found\n`;
            }

            handleCommandChaining(input, separator) {
                const commands = input.split(separator);
                let output = "";
                
                for (let cmd of commands) {
                    cmd = cmd.trim();
                    if (cmd === 'Admin' || cmd === 'admin') {
                        output += "bash: admin: command not found\n";
                        if (separator === '&&') break; // && stops on error
                    } else if (cmd) {
                        output += this.simulate(cmd);
                    }
                }
                
                return output;
            }

            handlePipes(input) {
                const commands = input.split('|');
                const firstCmd = commands[0].trim();
                const secondCmd = commands[1].trim();
                
                if (firstCmd.toLowerCase() === 'admin') {
                    return "bash: admin: command not found\n";
                }
                
                let output = this.simulate(firstCmd);
                
                // Simulate pipe behavior
                if (secondCmd.includes('grep')) {
                    return output; // Simplified
                } else if (secondCmd.includes('whoami')) {
                    return this.simulatedUser + "\n";
                }
                
                return output;
            }
        }

        // Initialize the simulator
        const simulator = new CommandSimulator();

        // Hint toggle functionality
        function toggleHints() {
            const hintSection = document.getElementById('hintSection');
            const hintToggle = document.getElementById('hintToggle');
            
            if (hintSection.classList.contains('show')) {
                hintSection.classList.remove('show');
                hintToggle.classList.remove('active');
            } else {
                hintSection.classList.add('show');
                hintToggle.classList.add('active');
            }
        }

        // Form handling
        document.getElementById('loginForm').addEventListener('submit', function(e) {
            e.preventDefault(); // Prevent page refresh!
            
            const username = document.getElementById('username').value;
            const password = document.getElementById('password').value;
            const loginBtn = document.getElementById('loginBtn');
            const resultsSection = document.getElementById('resultsSection');
            const commandOutput = document.getElementById('commandOutput');
            const successBanner = document.getElementById('successBanner');
            const vulnerabilityBanner = document.getElementById('vulnerabilityBanner');

            // Disable button temporarily
            loginBtn.disabled = true;
            loginBtn.textContent = 'Processing...';

            // Simulate processing delay for realism
            setTimeout(() => {
                // Generate command output
                let output = `$ ${username}\n`;
                output += simulator.simulate(username);
                
                // Check for successful login
                if (username === "Admin" && password === "ufoundmypassword") {
                    output += "\n[SUCCESS] Authentication successful!\n";
                    output += `[INFO] Welcome to the admin panel, ${username}!`;
                }

                // Display results with typing animation
                commandOutput.textContent = '';
                resultsSection.classList.add('show');
                
                // Type out the output character by character
                let i = 0;
                const typeWriter = () => {
                    if (i < output.length) {
                        commandOutput.textContent += output.charAt(i);
                        i++;
                        setTimeout(typeWriter, 20);
                    } else {
                        // Show appropriate banner
                        if (username === "Admin" && password === "ufoundmypassword") {
                            successBanner.classList.add('show');
                            vulnerabilityBanner.classList.remove('show');
                        } else {
                            vulnerabilityBanner.classList.add('show');
                            successBanner.classList.remove('show');
                        }
                    }
                };
                
                typeWriter();

                // Re-enable button
                loginBtn.disabled = false;
                loginBtn.textContent = 'Authenticate';
            }, 500);
        });

        // Helper functions for hint clicks
        function fillUsername(value) {
            document.getElementById('username').value = value;
            document.getElementById('username').focus();
        }

        function fillPassword(value) {
            document.getElementById('password').value = value;
            document.getElementById('password').focus();
        }

        // Add some interactive behavior
        document.addEventListener('DOMContentLoaded', function() {
            // Focus on username field
            document.getElementById('username').focus();
            
            // Enter key triggers form submission
            document.addEventListener('keypress', function(e) {
                if (e.key === 'Enter') {
                    document.getElementById('loginForm').dispatchEvent(new Event('submit'));
                }
            });
        });
    </script>
</body>
</html>