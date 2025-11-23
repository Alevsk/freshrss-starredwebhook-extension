<?php

return [
    'starred_webhook' => [
        'configuration' => [
            'title' => 'Starred Webhook Configuration',
            'webhook_settings' => 'Webhook Settings',
            'enabled' => 'Enable webhooks',
            'enabled_help' => 'Enable or disable sending webhooks when articles are starred/unstarred',
            'webhook_url' => 'Webhook URL',
            'webhook_url_help' => 'The URL to send webhook notifications to (e.g., https://webhook.site/your-unique-id)',
            'http_method' => 'HTTP Method',
            'http_method_help' => 'HTTP method to use for webhook requests',
            'custom_headers' => 'Custom Headers',
            'custom_headers_help' => 'Optional custom HTTP headers, one per line (e.g., Authorization: Bearer token)',
            'ssl_verify_peer' => 'Verify SSL Certificate',
            'ssl_verify_peer_help' => 'Verify the SSL certificate of the webhook endpoint (recommended for production)',
            'ssl_verify_host' => 'Verify SSL Hostname',
            'ssl_verify_host_help' => 'Verify that the SSL certificate matches the hostname (recommended for production)',
            'test' => 'Test Webhook',
            'test_webhook' => 'Send Test Webhook',
            'test_help' => 'Send a test webhook to verify your configuration',
            'saved' => 'Configuration saved successfully',
            'payload_format' => 'Webhook Payload Format',
            'payload_description' => 'The webhook will send a JSON payload with the following structure:',
        ],
    ],
];
