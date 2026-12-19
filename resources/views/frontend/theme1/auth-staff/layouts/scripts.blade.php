<!-- Google Translate Engine Loader -->
<script type="text/javascript" src="//translate.google.com/translate_a/element.js?cb=googleTranslateElementInit"></script>

<script>
    // Theme Switcher Logic (preference is shared with the client portal)
    function applyStaffTheme(mode) {
        var isLight = mode === 'light';

        document.documentElement.classList.toggle('light-mode', isLight);
        document.body.classList.toggle('light-mode', isLight);

        var icon = document.getElementById('themeModeIcon');
        var text = document.getElementById('themeModeText');
        if (icon) icon.className = isLight ? 'fas fa-moon' : 'fas fa-sun';
        if (text) text.innerText = isLight ? 'Dark' : 'Light';

        window.dispatchEvent(new CustomEvent('staff-theme-changed', {
            detail: { theme: isLight ? 'light' : 'dark' }
        }));
    }

    function toggleThemeMode() {
        var isLight = document.documentElement.classList.contains('light-mode') || document.body.classList.contains('light-mode');
        var targetMode = isLight ? 'dark' : 'light';

        localStorage.setItem('portal_theme', targetMode);
        applyStaffTheme(targetMode);
    }

    function initThemeMode() {
        var savedTheme = 'dark';
        try {
            savedTheme = localStorage.getItem('portal_theme') || 'dark';
        } catch (e) {}
        applyStaffTheme(savedTheme);
    }

    // Google Translate Logic
    function googleTranslateElementInit() {
        new google.translate.TranslateElement({
            pageLanguage: 'en',
            autoDisplay: false,
            layout: google.translate.TranslateElement.InlineLayout.SIMPLE
        }, 'google_translate_element');
    }

    function setPortalLanguage(langCode, langName, langFlag) {
        localStorage.setItem('portal_lang', langCode);
        localStorage.setItem('portal_lang_flag', langFlag);
        
        var flag = document.getElementById('currentLangFlag');
        var shortLabel = document.getElementById('currentLangShort');
        if (flag) flag.textContent = langFlag;
        if (shortLabel) shortLabel.textContent = langCode.toUpperCase().slice(0, 2);

        var host = window.location.hostname;
        document.cookie = "googtrans=/en/" + langCode + "; path=/; domain=" + host;
        document.cookie = "googtrans=/en/" + langCode + "; path=/;";

        var combo = document.querySelector('.goog-te-combo');
        if (combo) {
            combo.value = langCode;
            combo.dispatchEvent(new Event('change'));
        } else {
            location.reload();
        }
    }

    function initPortalLanguage() {
        var savedFlag = localStorage.getItem('portal_lang_flag') || '🇺🇸';
        var savedLang = localStorage.getItem('portal_lang') || 'en';
        var flag = document.getElementById('currentLangFlag');
        var shortLabel = document.getElementById('currentLangShort');
        if (flag) flag.textContent = savedFlag;
        if (shortLabel) shortLabel.textContent = savedLang.toUpperCase().slice(0, 2);
    }

    // Mobile Sidebar Toggle
    document.addEventListener('DOMContentLoaded', function() {
        initThemeMode();
        initPortalLanguage();

        const toggleBtn = document.getElementById('staffMobileToggleBtn');
        const sidebar = document.getElementById('staffSidebarCol');
        const overlay = document.getElementById('sidebarOverlay');
        const closeBtn = document.getElementById('mobileCloseSidebar');

        if (toggleBtn && sidebar && overlay) {
            toggleBtn.addEventListener('click', function() {
                sidebar.classList.toggle('show');
                sidebar.classList.toggle('active');
                overlay.classList.toggle('active');
            });
            overlay.addEventListener('click', function() {
                sidebar.classList.remove('show');
                sidebar.classList.remove('active');
                overlay.classList.remove('active');
            });
            if (closeBtn) {
                closeBtn.addEventListener('click', function() {
                    sidebar.classList.remove('show');
                    sidebar.classList.remove('active');
                    overlay.classList.remove('active');
                });
            }
        }
    });

    // PWA Service Worker Registration & Smart Install Banner
    let deferredPwaPrompt = null;
    const pwaBanner = document.getElementById('pwaInstallBanner');
    const pwaInstallBtn = document.getElementById('pwaInstallBtn');

    const isRunningInStandalone = window.matchMedia('(display-mode: standalone)').matches
        || window.navigator.standalone === true
        || (document.referrer && document.referrer.includes('android-app://'));

    if (isRunningInStandalone && pwaBanner) {
        pwaBanner.remove();
    }

    if ('getInstalledRelatedApps' in navigator) {
        navigator.getInstalledRelatedApps().then(apps => {
            if (apps && apps.length > 0) {
                localStorage.setItem('staff_pwa_installed', 'true');
                if (pwaBanner) pwaBanner.remove();
            } else {
                // Confirmed app is not currently installed or was uninstalled
                if (!isRunningInStandalone) {
                    localStorage.removeItem('staff_pwa_installed');
                    if (pwaBanner) {
                        pwaBanner.classList.remove('d-none');
                        pwaBanner.style.display = 'flex';
                    }
                }
            }
        }).catch(() => {});
    }

    window.addEventListener('appinstalled', () => {
        localStorage.setItem('staff_pwa_installed', 'true');
        if (pwaBanner) pwaBanner.remove();
    });

    if ('serviceWorker' in navigator) {
        window.addEventListener('load', () => {
            navigator.serviceWorker.register('/sw.js')
                .then(reg => console.log('Staff PWA SW registered:', reg.scope))
                .catch(err => console.warn('Staff PWA SW error:', err));
        });
    }

    const isIos = /iPhone|iPad|iPod/i.test(navigator.userAgent);
    if (isIos) {
        const iosGuide = document.getElementById('staffPwaIosGuide');
        const genericGuide = document.getElementById('staffPwaGenericGuide');
        if (iosGuide) iosGuide.classList.remove('d-none');
        if (genericGuide) genericGuide.classList.add('d-none');
    }

    window.addEventListener('beforeinstallprompt', (e) => {
        e.preventDefault();
        deferredPwaPrompt = e;
        // Native event confirms app is not currently installed (or was uninstalled)
        localStorage.removeItem('staff_pwa_installed');
        if (pwaBanner && !isRunningInStandalone) {
            pwaBanner.classList.remove('d-none');
            pwaBanner.style.display = 'flex';
        }
    });

    // Mobile auto-show banner if not running in standalone and not installed
    const isMobileDevice = /Android|iPhone|iPad|iPod|Mobile/i.test(navigator.userAgent);
    if (isMobileDevice && !isRunningInStandalone && !localStorage.getItem('staff_pwa_installed')) {
        if (pwaBanner) {
            pwaBanner.classList.remove('d-none');
            pwaBanner.style.display = 'flex';
        }
    }

    window.triggerDirectStaffInstall = async function() {
        const prompt = window.__appInstallPrompt || deferredPwaPrompt;
        if (prompt) {
            try {
                prompt.prompt();
                const { outcome } = await prompt.userChoice;
                if (outcome === 'accepted') {
                    localStorage.setItem('staff_pwa_installed', 'true');
                    if (pwaBanner) pwaBanner.remove();
                    if (typeof $ !== 'undefined') $('#staffPwaGuideModal').modal('hide');
                }
                window.__appInstallPrompt = null;
                deferredPwaPrompt = null;
                return;
            } catch(err) {
                console.warn('Install prompt error:', err);
            }
        }
        if (isIos) {
            if (typeof $ !== 'undefined') $('#staffPwaGuideModal').modal('show');
        } else {
            alert("{{ __('Please click the Install icon in your browser address bar or menu (⋮) to install this app.') }}");
        }
    };

    if (pwaInstallBtn) {
        pwaInstallBtn.addEventListener('click', async (e) => {
            e.preventDefault();
            e.stopPropagation();
            const prompt = window.__appInstallPrompt || deferredPwaPrompt;
            if (prompt) {
                try {
                    prompt.prompt();
                    const { outcome } = await prompt.userChoice;
                    if (outcome === 'accepted') {
                        localStorage.setItem('staff_pwa_installed', 'true');
                        if (pwaBanner) pwaBanner.remove();
                    }
                    window.__appInstallPrompt = null;
                    deferredPwaPrompt = null;
                    return;
                } catch(err) {
                    console.warn('Install prompt error:', err);
                }
            }
            // Fallback: Show clear step-by-step installation instructions modal
            if (typeof $ !== 'undefined') {
                $('#staffPwaGuideModal').modal('show');
            } else {
                const modal = document.getElementById('staffPwaGuideModal');
                if (modal) modal.style.display = 'block';
            }
        });
    }

    const pwaDismissBtn = document.getElementById('pwaDismissBtn');
    if (pwaDismissBtn) {
        pwaDismissBtn.addEventListener('click', function(e) {
            e.preventDefault();
            e.stopPropagation();
            if (pwaBanner) {
                pwaBanner.style.display = 'none';
                pwaBanner.classList.add('d-none');
            }
            localStorage.setItem('staff_pwa_banner_dismissed', 'true');
        });
    }

    window.dismissPwaBanner = function(e) {
        if (e && e.stopPropagation) e.stopPropagation();
        if (pwaBanner) {
            pwaBanner.style.display = 'none';
            pwaBanner.classList.add('d-none');
        }
        localStorage.setItem('staff_pwa_banner_dismissed', 'true');
    };

    window.markStaffPwaAsInstalled = function() {
        localStorage.setItem('staff_pwa_installed', 'true');
        if (pwaBanner) pwaBanner.remove();
        if (typeof $ !== 'undefined') {
            $('#staffPwaGuideModal').modal('hide');
        }
    };
</script>
