(function () {
    'use strict';

    function i18n(key) {
        return (window.nwzacAdmin && window.nwzacAdmin[key]) || '';
    }

    function initViews() {
        var root = document.querySelector('.nwzac');
        if (!root) return;
        // Kit navigation links carry the view in their URL (?view=...).
        var links = Array.prototype.slice.call(root.querySelectorAll('.nwz-sidebar .nwz-nav-link'));
        links.forEach(function (link) { link.dataset.viewLink = new URL(link.href).searchParams.get('view') || 'overview'; });
        var panels = Array.prototype.slice.call(root.querySelectorAll('[data-view-panel]'));
        var activeInput = document.getElementById('nwzac-active-view');
        var currentView = activeInput ? activeInput.value : 'overview';
        // Record the open view only on submit, so navigating does not count as an unsaved change.
        if (activeInput && activeInput.form) {
            activeInput.form.addEventListener('submit', function () { activeInput.value = currentView; });
        }

        function activate(view, updateHistory) {
            var panel = panels.find(function (item) { return item.dataset.viewPanel === view; });
            var link = links.find(function (item) { return item.dataset.viewLink === view; });
            if (!panel || !link) return;
            panels.forEach(function (item) { item.hidden = item !== panel; });
            links.forEach(function (item) {
                var selected = item === link;
                item.classList.toggle('is-current', selected);
                if (selected) item.setAttribute('aria-current', 'page');
                else item.removeAttribute('aria-current');
            });
            currentView = view;
            if (view === 'post_status_colors') initStatusColors();
            if (view === 'admin_action_hover') initActionHoverControls();
            if (updateHistory && window.history && window.history.pushState) {
                var url = new URL(window.location.href);
                url.searchParams.set('view', view);
                url.searchParams.delete('tab');
                window.history.pushState({ nwzacView: view }, '', url.toString());
            }
        }

        links.forEach(function (link) {
            link.addEventListener('click', function (event) {
                var view = link.dataset.viewLink;
                if (!panels.some(function (item) { return item.dataset.viewPanel === view; })) return;
                event.preventDefault();
                activate(view, true);
            });
        });
        window.addEventListener('popstate', function () {
            activate(new URL(window.location.href).searchParams.get('view') || 'overview', false);
        });
        var requested = new URL(window.location.href).searchParams.get('view');
        var initial = panels.some(function (item) { return item.dataset.viewPanel === requested; })
            ? requested
            : (activeInput ? activeInput.value : 'overview');
        activate(initial, false);
    }

    function initStatusColors() {
        var root = document.querySelector('[data-view-panel="post_status_colors"]');
        if (!root || !window.jQuery || !jQuery.fn.wpColorPicker) return;
        var inputs = Array.prototype.slice.call(root.querySelectorAll('[data-nwzac-status-color]'));

        function paint(input, color) {
            if (!/^#[0-9a-f]{6}$/i.test(color)) return;
            var row = input.closest('[data-nwzac-status-row]');
            if (!row) return;
            var swatch = row.querySelector('[data-nwzac-status-preview]');
            var hex = row.querySelector('[data-nwzac-status-hex]');
            if (swatch) {
                swatch.style.setProperty('--nwzac-status-preview', color);
            }
            if (hex) hex.textContent = color.toUpperCase();
        }

        function setColor(input, color) {
            var $input = jQuery(input);
            $input.wpColorPicker('color', color);
            input.value = color;
            paint(input, color);
        }

        inputs.forEach(function (input) {
            if (input.dataset.nwzacStatusReady === '1') return;
            var $input = jQuery(input);
            $input.wpColorPicker({
                palettes: inputs.map(function (item) { return item.dataset.defaultColor; }),
                change: function (event, ui) {
                    var color = ui.color.toString();
                    input.value = color;
                    paint(input, color);
                },
                clear: function () { setColor(input, input.dataset.defaultColor); }
            });
            input.dataset.nwzacStatusReady = '1';
            input.addEventListener('input', function () { paint(input, input.value); });
            input.addEventListener('change', function () { paint(input, input.value); });
            paint(input, input.value);
        });

        root.querySelectorAll('[data-nwzac-status-reset]').forEach(function (button) {
            if (button.dataset.nwzacReady === '1') return;
            button.dataset.nwzacReady = '1';
            button.addEventListener('click', function () {
                var input = button.closest('[data-nwzac-status-row]').querySelector('[data-nwzac-status-color]');
                if (input) setColor(input, input.dataset.defaultColor);
            });
        });
        var resetAll = root.querySelector('[data-nwzac-status-reset-all]');
        if (resetAll && resetAll.dataset.nwzacReady !== '1') {
            resetAll.dataset.nwzacReady = '1';
            resetAll.addEventListener('click', function () {
                inputs.forEach(function (input) { setColor(input, input.dataset.defaultColor); });
            });
        }
    }

    function initLoginColorControls() {
        var root = document.querySelector('[data-view-panel="custom_login"]');
        if (!root || !window.jQuery || !jQuery.fn.wpColorPicker) return;
        var input = root.querySelector('[data-nwzac-login-color]');
        var preview = root.querySelector('[data-nwzac-login-preview]');
        if (!input || !preview) return;
        var presets = Array.prototype.slice.call(root.querySelectorAll('[data-nwzac-color]'));
        var logoToggle = root.querySelector('[data-nwzac-login-show-logo]');
        var iconSource = root.querySelector('[data-nwzac-login-icon-source]');
        var previewIcon = root.querySelector('[data-nwzac-preview-icon]');
        var iconSize = root.querySelector('[data-nwzac-login-icon-size]');
        var iconSizeOutput = root.querySelector('[data-nwzac-login-icon-size-output]');
        var iconRadius = root.querySelector('[data-nwzac-login-icon-radius]');
        var fieldFont = root.querySelector('[data-nwzac-login-field-font]');
        var fluentToggle = root.querySelector('input[name="nwzac_settings[custom_login][fluent_design]"]');
        var backgroundToggle = root.querySelector('input[name="nwzac_settings[custom_login][colored_background]"]');
        var backgroundStrength = root.querySelector('[data-nwzac-login-background-strength]');
        var shadowToggle = root.querySelector('[data-nwzac-login-shadow]');
        var shadowPreserved = root.querySelector('[data-nwzac-shadow-preserved]');
        var shadowHelp = root.querySelector('[data-nwzac-shadow-help]');
        var positionSelect = root.querySelector('[data-nwzac-login-position]');
        var $input = jQuery(input);
        var colors = presets.map(function (button) { return button.dataset.nwzacColor; }).filter(function (color, index, list) { return list.indexOf(color) === index; });

        function selectedStrength() {
            return backgroundStrength && ['soft', 'medium', 'strong'].indexOf(backgroundStrength.value) !== -1 ? backgroundStrength.value : 'soft';
        }

        function paintPreview(color) {
            if (!/^#[0-9a-f]{6}$/i.test(color)) return;
            var strength = selectedStrength();
            preview.style.setProperty('--nwzac-preview-accent', color);
            preview.classList.toggle('is-background-medium', strength === 'medium');
            preview.classList.toggle('is-background-strong', strength === 'strong');
            presets.forEach(function (button) {
                var selected = button.dataset.nwzacColor.toLowerCase() === color.toLowerCase();
                button.classList.toggle('is-selected', selected);
                button.setAttribute('aria-pressed', selected ? 'true' : 'false');
            });
        }

        function updatePreviewModes() {
            if (logoToggle) preview.classList.toggle('has-logo', logoToggle.checked);
            if (iconSource && previewIcon) previewIcon.src = iconSource.value === '1' ? previewIcon.dataset.siteIcon : previewIcon.dataset.wordpressIcon;
            if (iconSource && iconRadius) {
                // data-site-icon falls back to the WordPress logo, which is never rounded.
                var hasSiteIcon = !!previewIcon && previewIcon.dataset.siteIcon !== previewIcon.dataset.wordpressIcon;
                var radius = iconSource.value === '1' && hasSiteIcon ? ({small: '10%', medium: '24%', large: '38%'}[iconRadius.value] || '10%') : '0';
                preview.style.setProperty('--nwzac-preview-icon-radius', radius);
            }
            if (iconSize) {
                var percent = parseInt(iconSize.value, 10) || 100;
                preview.style.setProperty('--nwzac-preview-icon-size', (84 * percent / 100) + 'px');
                if (iconSizeOutput) iconSizeOutput.textContent = percent + '%';
            }
            if (fluentToggle) preview.classList.toggle('is-fluent', fluentToggle.checked);
            if (backgroundToggle) preview.classList.toggle('has-color-background', backgroundToggle.checked);
            preview.classList.toggle('is-background-medium', selectedStrength() === 'medium');
            preview.classList.toggle('is-background-strong', selectedStrength() === 'strong');
            preview.classList.toggle('has-fixed-field-font', !!fieldFont && fieldFont.value === 'fixed');
            var fluentEnabled = !!(fluentToggle && fluentToggle.checked);
            if (shadowToggle && shadowPreserved && !shadowToggle.disabled) {
                shadowPreserved.value = shadowToggle.checked ? '1' : '0';
            }
            if (shadowToggle) shadowToggle.disabled = !fluentEnabled;
            if (shadowPreserved) shadowPreserved.disabled = fluentEnabled;
            if (shadowHelp) shadowHelp.hidden = fluentEnabled;
            preview.classList.toggle('has-shadow', fluentEnabled && !!(shadowToggle && shadowToggle.checked));
            ['top', 'center', 'bottom'].forEach(function (position) { preview.classList.toggle('is-position-' + position, !!positionSelect && positionSelect.value === position); });
        }

        $input.wpColorPicker({
            palettes: colors,
            change: function (event, ui) {
                var color = ui.color.toString();
                input.value = color;
                paintPreview(color);
            },
            clear: function () {
                var color = input.dataset.defaultColor || colors[0];
                $input.wpColorPicker('color', color);
                input.value = color;
                paintPreview(color);
            }
        });

        presets.forEach(function (button) {
            button.addEventListener('click', function () {
                var color = button.dataset.nwzacColor;
                $input.wpColorPicker('color', color);
                input.value = color;
                paintPreview(color);
            });
        });
        input.addEventListener('input', function () { paintPreview(input.value); });
        [logoToggle, iconSource, iconRadius, fieldFont, fluentToggle, backgroundToggle, backgroundStrength, shadowToggle, positionSelect].forEach(function (toggle) {
            if (toggle) toggle.addEventListener('change', updatePreviewModes);
        });
        if (backgroundStrength) backgroundStrength.addEventListener('change', function () { paintPreview(input.value); });
        if (iconSize) iconSize.addEventListener('input', updatePreviewModes);
        paintPreview(input.value);
        updatePreviewModes();
    }

    function initActionHoverControls() {
        var root = document.querySelector('[data-nwzac-action-controls]');
        if (!root || root.dataset.nwzacActionReady === '1') return;
        var preview = root.querySelector('[data-nwzac-action-preview]');
        var styleSelect = root.querySelector('[data-nwzac-action-style]');
        var weightSelect = root.querySelector('select[name="nwzac_settings[admin_action_hover][font_weight]"]');
        var inputs = Array.prototype.slice.call(root.querySelectorAll('[data-nwzac-action-color]'));
        function inputFor(target) {
            return inputs.find(function (input) { return input.dataset.nwzacActionTarget === target; });
        }

        function activeButtons(target, color) {
            root.querySelectorAll('[data-nwzac-action-color-preset]').forEach(function (button) {
                var buttonTarget = button.dataset.nwzacActionTarget || 'general_color';
                if (buttonTarget !== target) return;
                var selected = button.dataset.nwzacActionColorPreset.toLowerCase() === color.toLowerCase();
                button.setAttribute('aria-pressed', selected ? 'true' : 'false');
            });
        }

        function luminance(color) {
            var hex = color.slice(1);
            var rgb = [0, 2, 4].map(function (offset) {
                var channel = parseInt(hex.slice(offset, offset + 2), 16) / 255;
                return channel <= 0.04045 ? channel / 12.92 : Math.pow((channel + 0.055) / 1.055, 2.4);
            });
            return (0.2126 * rgb[0]) + (0.7152 * rgb[1]) + (0.0722 * rgb[2]);
        }

        // Mirrors AdminActionHover::contrast_text(): white or dark grey at 4.5:1, else the best of three.
        function contrastText(color) {
            var background = luminance(color);
            var best = '#FFFFFF';
            var bestRatio = 0;
            var candidates = ['#FFFFFF', '#1D2327', '#000000'];
            for (var index = 0; index < candidates.length; index++) {
                var text = luminance(candidates[index]);
                var ratio = (Math.max(background, text) + 0.05) / (Math.min(background, text) + 0.05);
                if (index < 2 && ratio >= 4.5) return candidates[index];
                if (ratio > bestRatio) { best = candidates[index]; bestRatio = ratio; }
            }
            return best;
        }

        function updatePreview() {
            if (!preview) return;
            if (styleSelect) preview.dataset.style = styleSelect.value;
            inputs.forEach(function (input) {
                var target = input.dataset.nwzacActionTarget;
                var color = input.value;
                if (!/^#[0-9a-f]{6}$/i.test(color)) return;
                var key = target === 'destructive_color' ? 'danger' : 'general';
                preview.style.setProperty('--nwzac-preview-' + key, color);
                var hex = color.slice(1);
                preview.style.setProperty('--nwzac-preview-' + key + '-rgb', [0, 2, 4].map(function (offset) {
                    return parseInt(hex.slice(offset, offset + 2), 16);
                }).join(', '));
                preview.style.setProperty('--nwzac-preview-' + key + '-contrast', contrastText(color));
                activeButtons(target, color);
            });
            if (weightSelect) preview.style.setProperty('--nwzac-preview-weight', weightSelect.value);
        }

        function setColor(input, color) {
            if (!input) return;
            if (window.jQuery && jQuery.fn.wpColorPicker && input.dataset.nwzacPickerReady === '1') {
                jQuery(input).wpColorPicker('color', color);
            }
            input.value = color;
            updatePreview();
        }

        inputs.forEach(function (input) {
            var target = input.dataset.nwzacActionTarget;
            var pickerPalettes = Array.prototype.slice.call(root.querySelectorAll('[data-nwzac-action-color-preset]'))
                .filter(function (button) {
                    return (button.dataset.nwzacActionTarget || 'general_color') === target;
                })
                .map(function (button) { return button.dataset.nwzacActionColorPreset; });
            if (window.jQuery && jQuery.fn.wpColorPicker) {
                jQuery(input).wpColorPicker({
                    palettes: pickerPalettes,
                    change: function (event, ui) {
                        input.value = ui.color.toString();
                        updatePreview();
                    },
                    clear: function () { setColor(input, input.dataset.defaultColor); }
                });
                input.dataset.nwzacPickerReady = '1';
            }
            input.addEventListener('input', updatePreview);
            input.addEventListener('change', updatePreview);
        });

        root.querySelectorAll('[data-nwzac-action-color-preset]').forEach(function (button) {
            button.addEventListener('click', function () {
                var target = button.dataset.nwzacActionTarget || 'general_color';
                setColor(inputFor(target), button.dataset.nwzacActionColorPreset);
            });
        });
        root.querySelectorAll('[data-nwzac-action-reset-color]').forEach(function (button) {
            button.addEventListener('click', function () {
                var target = button.dataset.nwzacActionResetColor;
                var input = inputFor(target);
                if (input) setColor(input, input.dataset.defaultColor);
            });
        });
        [styleSelect, weightSelect].forEach(function (control) {
            if (control) control.addEventListener('change', updatePreview);
        });
        root.dataset.nwzacActionReady = '1';
        updatePreview();
    }

    function initUploadGuardGroups() {
        var root = document.querySelector('[data-view-panel="upload_guard"]');
        if (!root || root.dataset.nwzacUploadGuardReady === '1') return;

        root.querySelectorAll('[data-nwzac-upload-group]').forEach(function (group) {
            var inputs = Array.prototype.slice.call(group.querySelectorAll('input[type="checkbox"]:not(:disabled)'));
            var count = group.querySelector('[data-nwzac-upload-group-count]');

            function updateCount() {
                var enabled = inputs.filter(function (input) { return input.checked; }).length;
                if (count) count.textContent = i18n('uploadCount').replace('%1$d', enabled).replace('%2$d', inputs.length);
            }

            inputs.forEach(function (input) {
                input.addEventListener('change', updateCount);
            });

            group.querySelectorAll('[data-nwzac-upload-select], [data-nwzac-upload-clear]').forEach(function (button) {
                button.addEventListener('click', function () {
                    var checked = button.hasAttribute('data-nwzac-upload-select');
                    inputs.forEach(function (input) {
                        input.checked = checked;
                        input.dispatchEvent(new Event('change', { bubbles: true }));
                    });
                    updateCount();
                });
            });

            updateCount();
        });

        root.dataset.nwzacUploadGuardReady = '1';
    }

    function initModuleResetConfirmations() {
        document.querySelectorAll('[data-nwzac-reset-module-form]').forEach(function (form) {
            if (form.dataset.nwzacResetReady === '1') return;
            form.dataset.nwzacResetReady = '1';
            form.addEventListener('submit', function (event) {
                var message = i18n('resetModule').replace('%s', form.dataset.moduleLabel || '');
                if (!window.confirm(message)) event.preventDefault();
            });
        });
    }

    function initDashboardModuleAvailability() {
        var root = document.querySelector('[data-dashboard-module-controls]');
        if (!root) return;
        var toggle = root.querySelector('[data-module-toggle="dashboard_default_hidden"]');
        if (!toggle) return;
        var settings = Array.prototype.slice.call(root.querySelectorAll('[name^="nwzac_settings[dashboard_default_hidden]"]'));
        var actions = Array.prototype.slice.call(root.querySelectorAll('[data-dashboard-action]'));
        var isPersistedActive = root.dataset.dashboardActive === '1';

        function update() {
            settings.forEach(function (control) { control.disabled = !toggle.checked; });
            // Immediate actions require an activation already saved in WordPress.
            actions.forEach(function (button) { button.disabled = !isPersistedActive || !toggle.checked; });
            root.classList.toggle('is-module-inactive', !toggle.checked);
        }

        toggle.addEventListener('change', update);
        update();
    }

    function initMenuCommentsDependency() {
        var security = document.querySelector('[data-module-toggle="site_security"]');
        var comments = document.querySelector('[name="nwzac_settings[site_security][disable_comments]"]');
        var notice = document.getElementById('nwzac-menu-comments-notice');
        var controls = document.querySelectorAll('[data-nwzac-menu-comments]');
        if (!security || !comments || !notice) return;

        function update() {
            var locked = security.checked && comments.checked;
            controls.forEach(function (control) {
                if (!control.disabled) control.dataset.nwzacPreferred = control.checked ? '1' : '0';
                control.checked = !locked && control.dataset.nwzacPreferred === '1';
                control.disabled = locked;
                control.closest('label').querySelector('[data-nwzac-menu-comments-present]').disabled = locked;
            });
            notice.hidden = !locked;
        }

        security.addEventListener('change', update);
        comments.addEventListener('change', update);
        update();
    }

    function initRecoverySettings() {
        var module = document.querySelector('[data-module-toggle="site_security"]');
        var toggle = document.querySelector('[data-nwzac-recovery-toggle]');
        var settings = document.querySelector('[data-nwzac-recovery-settings]');
        if (!module || !toggle || !settings) return;

        function update() {
            settings.disabled = !module.checked || !toggle.checked;
        }
        module.addEventListener('change', update);
        toggle.addEventListener('change', update);
        update();
    }

    function init() {
        initViews();
        initLoginColorControls();
        initUploadGuardGroups();
        initModuleResetConfirmations();
        initDashboardModuleAvailability();
        initMenuCommentsDependency();
        initRecoverySettings();
    }
    // Printed in the footer after the markup: run now, before the deferred NIBWOZ UI script
    // records the form baseline for the unsaved-changes marker.
    init();
}());
