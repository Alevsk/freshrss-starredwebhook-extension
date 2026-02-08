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
            $proxy_type = strtolower(trim(Minz_Request::paramString('proxy_type')));
            if (!in_array($proxy_type, ['none', 'http', 'socks5'], true)) {
                $proxy_type = 'none';
            }
            $proxy_host = trim(Minz_Request::paramString('proxy_host'));
            $proxy_port = trim(Minz_Request::paramString('proxy_port'));
            $proxy_username = Minz_Request::paramString('proxy_username');
            $proxy_password = Minz_Request::paramString('proxy_password');

            // Set all configuration values (automatically saved)
            $extension->setConfig('webhook_url', $webhook_url);
            $extension->setConfig('http_method', $http_method);
            $extension->setConfig('enabled', $enabled);
            $extension->setConfig('custom_headers', $custom_headers);
            $extension->setConfig('ssl_verify_peer', $ssl_verify_peer);
            $extension->setConfig('ssl_verify_host', $ssl_verify_host);
            $extension->setConfig('proxy_type', $proxy_type);
            $extension->setConfig('proxy_host', $proxy_host);
            $extension->setConfig('proxy_port', $proxy_port);
            $extension->setConfig('proxy_username', $proxy_username);
            $extension->setConfig('proxy_password', $proxy_password);

            Minz_Request::good(_t('ext.starred_webhook.configuration.saved'));
            Minz_Request::forward(['c' => 'webhook', 'a' => 'configure'], true);
        }

        // Configuration values are loaded directly in the view to avoid
        // dynamic FreshRSS_View properties (deprecated in newer PHP versions).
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
