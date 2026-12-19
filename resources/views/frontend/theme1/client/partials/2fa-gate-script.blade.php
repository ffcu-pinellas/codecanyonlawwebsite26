<script>
(function() {
    "use strict";

    var currentTab = '{{ $initMethod }}'; // 'email' (6 digits) or 'pin' (4 digits)
    var enteredDigits = '';
    var showDigits = false;

    var maxDigits = currentTab === 'pin' ? 4 : 6;
    window.__emailOtpDispatched = {{ $initMethod === 'email' ? 'true' : 'false' }};

    var boxesContainer = document.getElementById('digitsBoxesContainer');
    var labelElem = document.getElementById('inputSectionLabel');
    var submitBtn = document.getElementById('submitBtn');
    var resendRow = document.getElementById('resendRow');
    var authMethodInput = document.getElementById('authMethodInput');
    var rawOtpInput = document.getElementById('rawOtpValue');
    var rawPinInput = document.getElementById('rawPinValue');
    var hiddenCatcher = document.getElementById('hiddenKeyboardCatcher');
    var verifyForm = document.getElementById('verifyOtpForm');

    if (verifyForm) {
        verifyForm.addEventListener('submit', function() {
            if (currentTab === 'pin') {
                authMethodInput.value = 'pin';
                rawPinInput.value = enteredDigits;
                rawOtpInput.value = enteredDigits;
            } else {
                authMethodInput.value = 'email_code';
                rawOtpInput.value = enteredDigits;
                rawPinInput.value = enteredDigits;
            }
        });
    }

    function renderBoxes() {
        boxesContainer.innerHTML = '';
        for (var i = 0; i < maxDigits; i++) {
            var box = document.createElement('div');
            box.className = 'digit-box';

            if (i === enteredDigits.length) {
                box.classList.add('active');
            }

            if (i < enteredDigits.length) {
                box.classList.add('filled');
                if (showDigits) {
                    box.textContent = enteredDigits[i];
                } else {
                    var dot = document.createElement('span');
                    dot.className = 'digit-dot';
                    box.appendChild(dot);
                }
            }

            boxesContainer.appendChild(box);
        }

        // Sync hidden inputs
        if (currentTab === 'email') {
            rawOtpInput.value = enteredDigits;
            rawPinInput.value = '';
        } else {
            rawPinInput.value = enteredDigits;
            rawOtpInput.value = '';
        }
    }

    window.switchTab = function(tab) {
        currentTab = tab;
        enteredDigits = '';

        var emailBtn = document.getElementById('tabEmailBtn');
        var pinBtn = document.getElementById('tabPinBtn');

        if (tab === 'email') {
            maxDigits = 6;
            emailBtn.classList.add('active');
            pinBtn.classList.remove('active');
            labelElem.textContent = @js(__('Enter 6-Digit Email Code'));
            submitBtn.textContent = @js(__('Verify OTP & Proceed'));
            resendRow.style.display = 'block';
            authMethodInput.value = 'email_code';
            if (!window.__emailOtpDispatched) {
                window.__emailOtpDispatched = true;
                window.resendVerificationCode(true);
            }
        } else {
            maxDigits = 4;
            pinBtn.classList.add('active');
            emailBtn.classList.remove('active');
            labelElem.textContent = @js(__('Enter 4-Digit Security PIN'));
            submitBtn.textContent = @js(__('Verify PIN & Proceed'));
            resendRow.style.display = 'none';
            authMethodInput.value = 'pin';
        }

        renderBoxes();
        focusCatcher();
    };

    window.toggleDigitVisibility = function() {
        showDigits = !showDigits;
        var toggleIcon = document.getElementById('toggleIcon');
        var toggleText = document.getElementById('toggleText');

        if (showDigits) {
            toggleIcon.className = 'fas fa-eye-slash';
            toggleText.textContent = @js(__('Hide Digits'));
        } else {
            toggleIcon.className = 'fas fa-eye';
            toggleText.textContent = @js(__('Show Digits'));
        }

        renderBoxes();
    };

    window.pressKey = function(digit) {
        if (enteredDigits.length < maxDigits) {
            enteredDigits += digit;
            renderBoxes();

            // Auto submit when full
            if (enteredDigits.length === maxDigits) {
                setTimeout(function() {
                    document.getElementById('verifyOtpForm').submit();
                }, 200);
            }
        }
    };

    window.backspaceDigit = function() {
        if (enteredDigits.length > 0) {
            enteredDigits = enteredDigits.slice(0, -1);
            renderBoxes();
        }
    };

    window.clearAllDigits = function() {
        enteredDigits = '';
        renderBoxes();
    };

    window.resendVerificationCode = function(isInitialSwitch) {
        var spin = document.getElementById('resendSpinIcon');
        var btn = document.getElementById('resendCodeBtn');
        if (spin) spin.classList.add('fa-spin');
        if (btn) btn.disabled = true;

        fetch("{{ route('client.security.verify-otp.resend') }}", {
            method: 'POST',
            headers: {
                'X-CSRF-TOKEN': "{{ csrf_token() }}",
                'Accept': 'application/json',
                'Content-Type': 'application/json'
            }
        })
        .then(function(res) { return res.json(); })
        .then(function(data) {
            if (spin) spin.classList.remove('fa-spin');
            if (btn) btn.disabled = false;
            showToast(data.message || (isInitialSwitch ? @js(__('Verification code dispatched to your email.')) : @js(__('A new verification code was sent to your email.'))));
        })
        .catch(function(err) {
            if (spin) spin.classList.remove('fa-spin');
            if (btn) btn.disabled = false;
            showToast(@js(__('Code dispatched. Please check your inbox.')));
        });
    };

    function showToast(msg) {
        var toast = document.getElementById('toastNotification');
        var text = document.getElementById('toastMessage');
        if (text) text.textContent = msg;
        if (toast) {
            toast.style.display = 'inline-flex';
            setTimeout(function() { toast.style.display = 'none'; }, 4500);
        }
    }

    function focusCatcher() {
        if (hiddenCatcher) hiddenCatcher.focus();
    }

    // Physical Keyboard Listener
    document.addEventListener('keydown', function(e) {
        if (e.key >= '0' && e.key <= '9') {
            pressKey(e.key);
        } else if (e.key === 'Backspace') {
            backspaceDigit();
        } else if (e.key === 'Enter') {
            if (enteredDigits.length === maxDigits) {
                document.getElementById('verifyOtpForm').submit();
            }
        }
    });

    // WebAuthn Passkey (Touch ID / Face ID) Handler
    function base64UrlToBytes(str) {
        if (!str) return new Uint8Array(0);
        var s = str.replace(/-/g, '+').replace(/_/g, '/');
        while (s.length % 4 !== 0) {
            s += '=';
        }
        var binary = atob(s);
        var bytes = new Uint8Array(binary.length);
        for (var i = 0; i < binary.length; i++) {
            bytes[i] = binary.charCodeAt(i);
        }
        return bytes;
    }

    if (!window.PublicKeyCredential) {
        var container = document.getElementById('biometricPasskeyContainer');
        if (container) container.style.display = 'none';
    }

    window.triggerBiometricPasskey = async function() {
        var btn = document.getElementById('btnBiometricAuth');
        var origHtml = btn ? btn.innerHTML : '';
        try {
            if (btn) {
                btn.disabled = true;
                btn.innerHTML = '<i class="fas fa-spinner fa-spin mr-1"></i> {{ __("Authenticating Biometrics...") }}';
            }

            var optRes = await fetch("{{ route('client.security.passkey.auth-options') }}", {
                headers: { 'X-Requested-With': 'XMLHttpRequest', 'Accept': 'application/json' }
            });
            var options = await optRes.json();

            if (!options.has_passkeys) {
                var doRegister = confirm(@js(__('No biometric passkey registered on this device yet. Would you like to register Touch ID / Face ID / Fingerprint on this device now?')));
                if (doRegister) {
                    await window.setupBiometricsDirectlyFromGate();
                } else {
                    switchTab('pin');
                }
                return;
            }

            var challengeBuffer = base64UrlToBytes(options.challenge);
            var allowList = options.allowCredentials.map(function(c) {
                return {
                    type: 'public-key',
                    id: base64UrlToBytes(c.id)
                };
            });

            var assertion = await navigator.credentials.get({
                publicKey: {
                    challenge: challengeBuffer,
                    rpId: window.location.hostname,
                    allowCredentials: allowList,
                    userVerification: 'preferred',
                    timeout: 60000
                }
            });

            var credId = btoa(String.fromCharCode.apply(null, new Uint8Array(assertion.rawId)))
                .replace(/\+/g, '-').replace(/\//g, '_').replace(/=+$/, '');

            var verifyRes = await fetch("{{ route('client.security.passkey.auth-verify') }}", {
                method: 'POST',
                headers: {
                    'X-CSRF-TOKEN': "{{ csrf_token() }}",
                    'Content-Type': 'application/json',
                    'Accept': 'application/json',
                    'X-Requested-With': 'XMLHttpRequest'
                },
                body: JSON.stringify({ credential_id: credId })
            });
            var vData = await verifyRes.json();

            if (vData.status === 'ok') {
                window.location.href = vData.redirect;
            } else {
                alert(vData.message || @js(__('Biometric verification failed. Please use PIN or Email Code.')));
            }
        } catch (e) {
            console.warn('Biometric passkey authentication check:', e);
            switchTab('pin');
            if (e.name !== 'NotAllowedError') {
                showToast(@js(__('Passkey not found on this device. Enter your 4-digit Security PIN to proceed.')));
            }
        } finally {
            if (btn) {
                btn.innerHTML = origHtml;
                btn.disabled = false;
            }
        }
    };

    window.setupBiometricsDirectlyFromGate = async function() {
        if (!window.PublicKeyCredential) {
            alert(@js(__('Biometric authentication is not supported by this browser. Please use modern Chrome, Safari, or Edge.')));
            return;
        }

        var btn = document.getElementById('btnBiometricAuth');
        var origHtml = btn ? btn.innerHTML : '';
        if (btn) {
            btn.disabled = true;
            btn.innerHTML = '<i class="fas fa-spinner fa-spin mr-1"></i> {{ __("Touch Fingerprint / Face ID sensor...") }}';
        }

        try {
            var optRes = await fetch("{{ route('client.security.passkey.register-options') }}", {
                method: 'POST',
                headers: {
                    'X-CSRF-TOKEN': "{{ csrf_token() }}",
                    'Accept': 'application/json',
                    'Content-Type': 'application/json',
                    'X-Requested-With': 'XMLHttpRequest'
                }
            });
            var options = await optRes.json();
            if (!options || options.status !== 'ok') {
                throw new Error(options?.message || 'Could not initiate biometric challenge');
            }

            var challengeBytes = base64UrlToBytes(options.challenge);
            var userIdBytes = base64UrlToBytes(options.user.id);

            var credential = await navigator.credentials.create({
                publicKey: {
                    challenge: challengeBytes,
                    rp: { name: options.rp.name || 'Your CPA Expert', id: window.location.hostname },
                    user: {
                        id: userIdBytes,
                        name: options.user.name,
                        displayName: options.user.displayName
                    },
                    pubKeyCredParams: options.pubKeyCredParams || [
                        { alg: -7, type: 'public-key' },
                        { alg: -257, type: 'public-key' }
                    ],
                    authenticatorSelection: {
                        userVerification: 'preferred',
                        residentKey: 'preferred',
                        requireResidentKey: false
                    },
                    timeout: 60000
                }
            });

            if (!credential) throw new Error('Biometric registration was cancelled.');

            var credId = btoa(String.fromCharCode.apply(null, new Uint8Array(credential.rawId)))
                .replace(/\+/g, '-').replace(/\//g, '_').replace(/=+$/, '');

            var devName = (/iPhone|iPad|Macintosh/i.test(navigator.userAgent) ? 'Apple Device (Touch/Face ID)' : (/Android/i.test(navigator.userAgent) ? 'Android Biometrics' : 'Windows Hello Device'));

            var saveRes = await fetch("{{ route('client.security.passkey.register-verify') }}", {
                method: 'POST',
                headers: {
                    'X-CSRF-TOKEN': "{{ csrf_token() }}",
                    'Content-Type': 'application/json',
                    'Accept': 'application/json',
                    'X-Requested-With': 'XMLHttpRequest'
                },
                body: JSON.stringify({
                    credential_id: credId,
                    device_name: devName
                })
            });

            var sData = await saveRes.json();
            if (sData && (sData.status === 'ok' || sData.status === 'success')) {
                localStorage.setItem('biometric_device_registered', 'true');
                var setupRow = document.getElementById('gateBiometricSetupRow');
                if (setupRow) setupRow.style.display = 'none';
                sessionStorage.setItem('biometric_registered', '1');
                window.location.href = sData.redirect || "{{ route('client.dashboard') }}";
            } else {
                throw new Error(sData?.message || 'Registration failed');
            }
        } catch(err) {
            console.warn('Passkey registration error:', err);
            if (err.name !== 'NotAllowedError') {
                alert(err.message || @js(__('Could not register biometrics on this device. Please use PIN or Email Code.')));
            }
        } finally {
            if (btn) {
                btn.innerHTML = origHtml;
                btn.disabled = false;
            }
        }
    };

    // Hide registration banner if device already registered
    if (localStorage.getItem('biometric_device_registered') === 'true') {
        var setupRow = document.getElementById('gateBiometricSetupRow');
        if (setupRow) setupRow.style.display = 'none';
    }

    // Initial render (honours the controller-selected method)
    switchTab(currentTab);
})();
</script>
