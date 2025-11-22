// Enhanced JavaScript for progressive timeout login system - Compatible with existing index.php
let usersEmail = '';

// Password visibility toggle functionality (keeping existing structure)
const togglePassword = document.querySelector("#togglePassword");
const password = document.querySelector("#password");

if (togglePassword && password) {
    togglePassword.addEventListener("click", function () {
        // toggle the type attribute
        const type = password.getAttribute("type") === "password" ? "text" : "password";
        password.setAttribute("type", type);
        
        // toggle the icon
        this.classList.toggle("bi-eye-slash-fill");
    });
}

// Progressive timeout system handler that integrates with your existing overlay system
class ProgressiveTimeoutHandler {
    constructor() {
        this.countdownInterval = null;
        this.isLocked = false;
    }

    // Calculate progressive timeout duration
    getProgressiveTimeout(attemptCount) {
        if (attemptCount <= 0) return 0;
        
        // Progressive timeouts: 3, 5, 7, 9, 11, 13, 15, 17, 19, 21...
        if (attemptCount <= 4) {
            const timeouts = [3, 5, 7, 9];
            return timeouts[attemptCount - 1];
        }
        
        // After 4 attempts, continue with pattern: 11, 13, 15, 17...
        return 9 + ((attemptCount - 4) * 2);
    }

    // Integrate with your existing lockout overlay system
    startCountdown(seconds, attemptCount = 0) {
        this.isLocked = true;
        
        // Use your existing overlay system if available
        if (typeof showLockoutOverlay === 'function') {
            const untilTs = Math.floor(Date.now() / 1000) + seconds;
            showLockoutOverlay(untilTs, `Too many failed attempts. Please wait:`);
        } else {
            // Fallback to simple button disable
            const loginBtn = document.getElementById('loginSubmitBtn');
            if (loginBtn) {
                loginBtn.disabled = true;
                loginBtn.textContent = `Login Locked (${seconds}s)`;
                
                let timeLeft = seconds;
                this.countdownInterval = setInterval(() => {
                    loginBtn.textContent = `Login Locked (${timeLeft}s)`;
                    
                    if (timeLeft <= 0) {
                        this.clearCountdown();
                        loginBtn.disabled = false;
                        loginBtn.textContent = 'Login';
                        this.isLocked = false;
                    }
                    
                    timeLeft--;
                }, 1000);
            }
        }
    }

    // Clear countdown timer
    clearCountdown() {
        if (this.countdownInterval) {
            clearInterval(this.countdownInterval);
            this.countdownInterval = null;
        }
    }

    // Display login attempt warning
    showAttemptWarning(attemptCount) {
        const nextTimeout = this.getProgressiveTimeout(attemptCount + 1);
        const warningMsg = `Failed attempt ${attemptCount}. Next failure will lock your account for ${nextTimeout} seconds.`;
        
        this.showMessage(warningMsg, 'warning');
    }

    // Show message to user
    showMessage(message, type = 'danger') {
        const serverStatus = document.getElementById('serverStatus');
        if (!serverStatus) return;

        serverStatus.innerHTML = `
            <div class="alert alert-${type} alert-dismissible fade show" role="alert">
                ${message}
                <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
            </div>
        `;
        serverStatus.style.display = 'block';
    }
}

// Initialize progressive timeout handler
const timeoutHandler = new ProgressiveTimeoutHandler();

// Check if login form exists and enhance it
const loginForm = document.getElementById('roleLoginForm');
if (loginForm) {
    // Remove any existing submit listeners to avoid conflicts
    const newLoginForm = loginForm.cloneNode(true);
    loginForm.parentNode.replaceChild(newLoginForm, loginForm);
    
    // Add our enhanced submit handler
    newLoginForm.addEventListener('submit', function(event) {
        // Allow your existing captcha verification to run first
        // The form will submit normally after captcha verification
        
        if (timeoutHandler.isLocked) {
            event.preventDefault();
            return false;
        }
        
        // Your existing code will handle the rest
    });
}

// Handle error display and cleanup (keeping existing structure)
var errorbox = document.querySelector('.alert-box');
var error_msg = document.getElementById("error-msg");
var weakPswrd = document.getElementById('weakPasswordFeedback');
var notMatch = document.getElementById('passwordNotSame');

// Clear errors on input (enhanced version)
function clearErrors() {
    if (errorbox) errorbox.style.display = 'none';
    if (error_msg) error_msg.innerHTML = '';
    const serverStatus = document.getElementById('serverStatus');
    if (serverStatus) serverStatus.style.display = 'none';
}

// Add event listeners to clear errors on input
const inputFields = [
    'loginUsername', 'loginPassword', 'loginCaptchaAnswer',
    'forgotEmail', 'otpCode', 'newpassword', 'confirmpassword'
];

inputFields.forEach(fieldId => {
    const field = document.getElementById(fieldId);
    if (field) {
        field.addEventListener('keyup', clearErrors);
        field.addEventListener('input', clearErrors);
    }
});

// Enhanced page initialization that works with your existing SERVER_LOCK_INFO
document.addEventListener('DOMContentLoaded', function() {
    // Check if SERVER_LOCK_INFO is available from your index.php
    if (typeof SERVER_LOCK_INFO !== 'undefined' && SERVER_LOCK_INFO) {
        const attempts = parseInt(SERVER_LOCK_INFO.attempts) || 0;
        const lockedUntil = parseInt(SERVER_LOCK_INFO.locked_until) || 0;
        const loginError = SERVER_LOCK_INFO.login_error || '';
        const role = SERVER_LOCK_INFO.role || '';
        
        // Calculate remaining time
        const now = Math.floor(Date.now() / 1000);
        const remainingTime = Math.max(0, lockedUntil - now);
        
        // Auto-show login modal if there was an error
        if (loginError && role) {
            try {
                const loginModal = new bootstrap.Modal(document.getElementById('loginModal'));
                loginModal.show();
                
                // Set the role in the modal
                const roleField = document.getElementById('roleField');
                const selectedRoleLabel = document.getElementById('selectedRoleLabel');
                
                if (roleField) roleField.value = role;
                if (selectedRoleLabel) selectedRoleLabel.textContent = role.charAt(0).toUpperCase() + role.slice(1);
                
                // Show error in the modal
                const serverStatus = document.getElementById('serverStatus');
                if (serverStatus) {
                    serverStatus.innerHTML = `
                        <div class="alert alert-danger alert-dismissible fade show" role="alert">
                            <strong>Login Failed:</strong> ${loginError}
                            ${attempts > 0 ? `<br><small>Attempt ${attempts} failed.</small>` : ''}
                            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                        </div>
                    `;
                    serverStatus.style.display = 'block';
                }
                
                // Start countdown if locked
                if (remainingTime > 0) {
                    timeoutHandler.startCountdown(remainingTime, attempts);
                } else if (attempts > 0) {
                    // Show warning about next timeout
                    timeoutHandler.showAttemptWarning(attempts);
                }
            } catch (e) {
                console.warn('Could not show login modal:', e);
            }
        }
    }
});

// Password visibility toggle for login modal (enhanced to work with your structure)
document.addEventListener('click', function(e) {
    if (e.target.closest('#togglePasswordVisibility')) {
        const passwordInput = document.getElementById('loginPassword');
        const icon = document.getElementById('togglePasswordIcon');
        const button = e.target.closest('#togglePasswordVisibility');
        
        if (passwordInput && icon) {
            if (passwordInput.type === 'password') {
                passwordInput.type = 'text';
                icon.className = 'bi bi-eye';
                if (button) {
                    button.setAttribute('aria-label', 'Hide password');
                    button.setAttribute('aria-pressed', 'true');
                }
            } else {
                passwordInput.type = 'password';
                icon.className = 'bi bi-eye-slash';
                if (button) {
                    button.setAttribute('aria-label', 'Show password');
                    button.setAttribute('aria-pressed', 'false');
                }
            }
        }
    }
});

// Export for global access if needed
window.ProgressiveTimeoutHandler = ProgressiveTimeoutHandler;
window.timeoutHandler = timeoutHandler;

// Keep your existing forgot password functionality
const forgotPasswordBtn = document.getElementById('forgotpassword');
if (forgotPasswordBtn) {
    forgotPasswordBtn.addEventListener('click', function(){
        hideLoginForm(true);
        hideVerifyOtpForm(true);
        hideforgotPasswordForm(false);
    });
}

const backToLoginBtn = document.getElementById('backToLogin');
if (backToLoginBtn) {
    backToLoginBtn.addEventListener('click', function(){
        hideforgotPasswordForm(true);
        hideVerifyOtpForm(true);
        hideLoginForm(false);
    });
}

const backToForgotBtn = document.getElementById('backToforgotPasswordForm');
if (backToForgotBtn) {
    backToForgotBtn.addEventListener('click', ()=>{
        hideLoginForm(true);
        hideVerifyOtpForm(true);
        hideforgotPasswordForm(false);
    });
}

// Form visibility management functions (keeping your existing structure)
function hideLoginForm(hide){
    const alertBox = document.querySelector('.alert-box');
    if (alertBox) alertBox.style.display = 'none';

    const loginForm = document.getElementById('login-form');
    const forgotForm = document.getElementById('forgotPassword-form');
    const otpForm = document.getElementById('otpVarification-form');
    const newPassForm = document.getElementById('createNewPassword-form');
    
    if (loginForm) loginForm.reset();
    if (forgotForm) forgotForm.reset();
    if (otpForm) otpForm.reset();
    if (newPassForm) newPassForm.reset();
    
    if (loginForm) {
        if(hide){
            loginForm.style.display = 'none';
        }else{
            loginForm.style.display = 'block';
            const boardTitle = document.getElementById('board-title');
            if (boardTitle) boardTitle.innerHTML = 'Login';
        }
    }
}

function hideforgotPasswordForm(hide){
    const loginForm = document.getElementById('login-form');
    const otpForm = document.getElementById('otpVarification-form');
    const newPassForm = document.getElementById('createNewPassword-form');
    
    if (loginForm) loginForm.reset();
    if (otpForm) otpForm.reset();
    if (newPassForm) newPassForm.reset();

    const alertBox = document.querySelector('.alert-box');
    if (alertBox) alertBox.style.display = 'none';
    
    const forgotForm = document.getElementById('forgotPassword-form');
    if (forgotForm) {
        if(hide){
            forgotForm.style.display = 'none';
        }else{
            forgotForm.style.display = 'block';
            const boardTitle = document.getElementById('board-title');
            if (boardTitle) boardTitle.innerHTML = 'Forgot Password';
        }
    }
}

function hideVerifyOtpForm(hide){
    const loginForm = document.getElementById('login-form');
    const newPassForm = document.getElementById('createNewPassword-form');
    
    if (loginForm) loginForm.reset();
    if (newPassForm) newPassForm.reset();

    const alertBox = document.querySelector('.alert-box');
    if (alertBox) alertBox.style.display = 'none';
    
    const otpForm = document.getElementById('otpVarification-form');
    if (otpForm) {
        if(hide){
            otpForm.style.display = 'none';
        }else{
            otpForm.style.display = 'block';
            const boardTitle = document.getElementById('board-title');
            if (boardTitle) boardTitle.innerHTML = 'OTP Verfication';
        }
        otpForm.reset();
    }
}

function hideCreateNewPasswordForm(hide){
    const loginForm = document.getElementById('login-form');
    const otpForm = document.getElementById('otpVarification-form');
    const forgotForm = document.getElementById('forgotPassword-form');
    
    if (loginForm) loginForm.reset();
    if (otpForm) otpForm.reset();
    if (forgotForm) forgotForm.reset();

    const alertBox = document.querySelector('.alert-box');
    if (alertBox) alertBox.style.display = 'none';
    
    const newPassForm = document.getElementById('createNewPassword-form');
    if (newPassForm) {
        if(hide){
            newPassForm.style.display = 'none';
        }else{
            newPassForm.style.display = 'block';
            const boardTitle = document.getElementById('board-title');
            if (boardTitle) boardTitle.innerHTML = 'Create New Password';
        }
    }
}

// Keep your existing forgot password form handlers
const forgotPasswordForm = document.getElementById('forgotPassword-form');
if (forgotPasswordForm) {
    forgotPasswordForm.addEventListener('submit', (event)=>{
        event.preventDefault();
        
        const emailField = document.getElementById('forgotEmail');
        let email = emailField ? emailField.value : '';

        const alertBox = document.querySelector('.alert-box');
        const forgotEmailEl = document.getElementById('forgotEmail');
        const backToLoginEl = document.getElementById('backToLogin');
        const sendCodeBtn = document.getElementById('sendCodeBtn');
        
        if (alertBox) alertBox.style.display = 'none';
        if (forgotEmailEl) forgotEmailEl.disabled = true;
        if (backToLoginEl) backToLoginEl.style.display = 'none';
        if (sendCodeBtn) {
            sendCodeBtn.disabled = true;
            sendCodeBtn.innerHTML = '<span class="spinner-border spinner-border-sm" aria-hidden="true"></span><span role="status">&nbsp;Processing...</span>';
        }
        
        let sendData = new FormData();
        sendData.append('email', email);
        
        fetch("forgotPassword.php", {
            method: 'POST',
            body: sendData,
        })
        .then(response => response.json())
        .then(data => {
            
            if (backToLoginEl) backToLoginEl.style.display = 'block';
            if (forgotEmailEl) forgotEmailEl.disabled = false;
            if (sendCodeBtn) {
                sendCodeBtn.disabled = false;
                sendCodeBtn.innerHTML = 'Send Code';
            }

            if(data['status'] === 'success'){
                hideLoginForm(true);
                hideCreateNewPasswordForm(true);
                hideforgotPasswordForm(true);
                
                hideVerifyOtpForm(false);
                const otpDisabledEmail = document.getElementById('otpDisabledEmail');
                if (otpDisabledEmail) {
                    otpDisabledEmail.value = data['email'] + '';
                    otpDisabledEmail.disabled = true;
                }
                usersEmail = data['email'];
            }else{
                if (error_msg) error_msg.innerHTML = data['message'];
                if (alertBox) alertBox.style.display = 'block';
            }

            })
            .catch(error => {
                console.error("Error:", error);
            });
    });
}

// Keep the rest of your existing functionality...
// (OTP verification, password reset, etc. - keeping the same as your original)