<?php

/**
 * Webhook Controller
 * Handles configuration and testing for the Starred Webhook extension
 * Note: Actual webhook sending is handled by the entries_favorite backend hook
 */
class FreshExtension_webhook_Controller extends FreshRSS_ActionController {

    /**
     * Display configuration page
     */
    public function configureAction(): void {
        if (!FreshRSS_Auth::hasAccess()) {
            Minz_Error::error(403);
            return;
        }

        // Load bcrypt.js to prevent FreshRSS core from logging "waiting for bcrypt.js..." infinitely
        // This is a workaround for FreshRSS's extra.js calling init_crypto_forms() on all config pages
        FreshRSS_View::appendScript(Minz_Url::display('/scripts/vendor/bcrypt.js?' . @filemtime(PUBLIC_PATH . '/scripts/vendor/bcrypt.js')));

        $extension = Minz_ExtensionManager::findExtension('Starred Webhook');

        // Load extension's CSS for styling
        Minz_View::appendStyle($extension->getFileUrl('style.css', 'css'));

        // Load extension's JavaScript for test button functionality
        Minz_View::appendScript($extension->getFileUrl('script.js', 'js'));

        if (Minz_Request::isPost()) {
            // Save configuration
            $webhook_url = Minz_Request::paramString('webhook_url');
            $http_method = Minz_Request::paramString('http_method');
            $enabled = Minz_Request::paramBoolean('enabled');
            $custom_headers = Minz_Request::paramString('custom_headers');
            $ssl_verify_peer = Minz_Request::paramBoolean('ssl_verify_peer');
            $ssl_verify_host = Minz_Request::paramBoolean('ssl_verify_host');

            // Set all configuration values (automatically saved)
            $extension->setConfig('webhook_url', $webhook_url);
            $extension->setConfig('http_method', $http_method);
            $extension->setConfig('enabled', $enabled);
            $extension->setConfig('custom_headers', $custom_headers);
            $extension->setConfig('ssl_verify_peer', $ssl_verify_peer);
            $extension->setConfig('ssl_verify_host', $ssl_verify_host);

            Minz_Request::good(_t('ext.starred_webhook.configuration.saved'));
            Minz_Request::forward(['c' => 'webhook', 'a' => 'configure'], true);
        }

        // Load current configuration with type safety
        $webhook_url = $extension->getConfig('webhook_url', '');
        $http_method = $extension->getConfig('http_method', 'POST');
        $enabled = $extension->getConfig('enabled', false);
        $custom_headers = $extension->getConfig('custom_headers', '');
        $ssl_verify_peer = $extension->getConfig('ssl_verify_peer', true);  // Default: true (secure)
        $ssl_verify_host = $extension->getConfig('ssl_verify_host', true);  // Default: true (secure)

        // Ensure values are the correct type
        $this->view->webhook_url = is_string($webhook_url) ? $webhook_url : '';
        $this->view->http_method = is_string($http_method) ? $http_method : 'POST';
        $this->view->enabled = (bool)$enabled;
        $this->view->custom_headers = is_string($custom_headers) ? $custom_headers : '';
        $this->view->ssl_verify_peer = (bool)$ssl_verify_peer;
        $this->view->ssl_verify_host = (bool)$ssl_verify_host;
    }

    /**
     * Test webhook endpoint
     */
    public function testAction(): void {
        if (!FreshRSS_Auth::hasAccess()) {
            http_response_code(403);
            echo json_encode(['error' => 'Unauthorized']);
            exit;
        }

        $extension = Minz_ExtensionManager::findExtension('Starred Webhook');

        // Send test webhook
        $test_data = [
            'id' => 'test-' . time(),
            'title' => 'Test Article - Webhook Extension',
            'link' => 'https://example.com/test-article',
            'author' => 'Test Author',
            'content' => 'This is a test article to verify webhook functionality.',
            'feed_id' => 0,
            'feed_name' => 'Test Feed',
            'date' => time(),
            'tags' => ['test', 'webhook'],
            'labels' => ['books', 'memes'],
        ];

        $success = $extension->sendWebhook($test_data, true);

        header('Content-Type: application/json');
        if ($success) {
            http_response_code(200);
            echo json_encode(['success' => true, 'message' => 'Test webhook sent successfully']);
        } else {
            http_response_code(500);
            echo json_encode(['success' => false, 'error' => 'Failed to send test webhook']);
        }

        exit;
    }
}
