(function () {
    function enhancePasswordInputs(root) {
        var inputs = (root || document).querySelectorAll('input[type="password"]');
        inputs.forEach(function (input) {
            if (input.dataset.passwordToggleReady === '1') {
                return;
            }
            input.dataset.passwordToggleReady = '1';

            var wrap = input.closest('.password-toggle-wrap');
            if (!wrap) {
                wrap = document.createElement('div');
                wrap.className = 'password-toggle-wrap';
                input.parentNode.insertBefore(wrap, input);
                wrap.appendChild(input);
            }

            var btn = wrap.querySelector('.password-toggle-btn');
            if (!btn) {
                btn = document.createElement('button');
                btn.type = 'button';
                btn.className = 'password-toggle-btn';
                btn.setAttribute('aria-label', 'Show password');
                btn.setAttribute('title', 'Show password');
                btn.innerHTML = '<i class="la la-eye" aria-hidden="true"></i>';
                wrap.appendChild(btn);
            }

            btn.addEventListener('click', function () {
                var isHidden = input.type === 'password';
                input.type = isHidden ? 'text' : 'password';

                var icon = btn.querySelector('i');
                if (icon) {
                    icon.className = isHidden ? 'la la-eye-slash' : 'la la-eye';
                }
                btn.setAttribute('aria-label', isHidden ? 'Hide password' : 'Show password');
                btn.setAttribute('title', isHidden ? 'Hide password' : 'Show password');
                input.focus();
            });
        });
    }

    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', function () {
            enhancePasswordInputs(document);
        });
    } else {
        enhancePasswordInputs(document);
    }

    window.enhancePasswordInputs = enhancePasswordInputs;
})();
