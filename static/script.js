/**
 * Starred Webhook Extension - Client-side JavaScript
 * Provides test webhook functionality for configuration page
 *
 * Note: Actual webhook sending happens on the backend via the entries_favorite hook.
 * This JavaScript only handles the test button in the configuration UI.
 */

(function() {
    'use strict';

    /**
     * Initialize test webhook button on configuration page
     */
    function initTestWebhookButton() {
        const testButton = document.getElementById('test-webhook');
        if (!testButton) {
            return; // Not on configuration page
        }

        testButton.addEventListener('click', function() {
            const button = this;
            const resultSpan = document.getElementById('test-result');

            button.disabled = true;
            button.textContent = 'Sending...';
            resultSpan.textContent = '';

            // Get CSRF token from the form
            const csrfInput = document.querySelector('input[name="_csrf"]');
            const csrfToken = csrfInput ? csrfInput.value : '';

            // Create FormData with CSRF token
            const formData = new FormData();
            formData.append('_csrf', csrfToken);

            fetch('./?c=webhook&a=test', {
                method: 'POST',
                body: formData
            })
            .then(response => response.json())
            .then(data => {
                if (data.success) {
                    resultSpan.textContent = '✓ ' + (data.message || 'Test successful!');
                    resultSpan.style.color = 'green';
                } else {
                    resultSpan.textContent = '✗ ' + (data.error || 'Test failed!');
                    resultSpan.style.color = 'red';
                }
            })
            .catch(error => {
                resultSpan.textContent = '✗ Network error: ' + error.message;
                resultSpan.style.color = 'red';
            })
            .finally(() => {
                button.disabled = false;
                button.textContent = 'Send Test Webhook';
            });
        });
    }

    /**
     * Initialize when DOM is ready
     */
    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', function() {
            initTestWebhookButton();
        });
    } else {
        initTestWebhookButton();
    }

})();
