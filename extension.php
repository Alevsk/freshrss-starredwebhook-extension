<?php

/**
 * Starred Webhook Extension for FreshRSS
 * Sends webhooks when articles are starred or unstarred
 */
class StarredWebhookExtension extends Minz_Extension {

    /**
     * Initialize the extension
     */
    #[\Override]
    public function init(): void {
        // Register configuration menu
        $this->registerHook('menu_configuration_entry', [$this, 'addConfigurationMenu']);

        // Register controller for webhook handling (configuration and testing only)
        $this->registerController('webhook');

        // Register backend hook for when articles are starred/unstarred
        $this->registerHook('entries_favorite', [$this, 'onEntriesFavorite']);

        // Register views
        $this->registerViews();

        // Register translations
        $this->registerTranslates();
    }

    /**
     * Hook handler called when articles are starred/unstarred
     * This is triggered from the backend when FreshRSS updates article favorite status
     *
     * @param array $entry_ids Array of entry IDs that were starred/unstarred
     * @param bool $is_favorite Whether articles were starred (true) or unstarred (false)
     */
    public function onEntriesFavorite(array $entry_ids, bool $is_favorite): void {
        // Check if webhooks are enabled
        $enabled = $this->getUserConfigurationValue('enabled', false);
        if (!$enabled) {
            Minz_Log::debug('StarredWebhook: Extension is disabled, skipping webhook');
            return;
        }

        // Get entry DAO to fetch full article data
        $entryDAO = FreshRSS_Factory::createEntryDao();

        // Process each entry
        foreach ($entry_ids as $entry_id) {
            try {
                // Fetch full entry data from database
                $entry = $entryDAO->searchById($entry_id);

                if ($entry) {
                    // Prepare article data for webhook
                    $article_data = [
                        'id' => $entry->id(),
                        'title' => $entry->title(),
                        'link' => $entry->link(),
                        'author' => $entry->author(),
                        'content' => $entry->content(),
                        'feed_id' => $entry->feedId(),
                        'feed_name' => $entry->feed(true) ? $entry->feed(true)->name() : '',
                        'date' => $entry->date(true),
                        'tags' => $entry->tags(),
                    ];

                    // Send webhook
                    $this->sendWebhook($article_data, $is_favorite);
                } else {
                    Minz_Log::warning('StarredWebhook: Entry not found: ' . $entry_id);
                }
            } catch (Exception $e) {
                Minz_Log::error('StarredWebhook: Error processing entry ' . $entry_id . ': ' . $e->getMessage());
            }
        }
    }

    /**
     * Add configuration menu entry
     */
    public function addConfigurationMenu(): string {
        if (!FreshRSS_Auth::hasAccess()) {
            return '';
        }

        return '<li class="item active"><a href="' . _url('webhook', 'configure') . '">' .
               _t('ext.starred_webhook.configuration.title') . '</a></li>';
    }

    /**
     * Get configuration value (public wrapper for protected method)
     */
    public function getConfig(string $key, $default = null) {
        return $this->getUserConfigurationValue($key, $default);
    }

    /**
     * Set configuration value (public wrapper for protected method)
     * Note: Configuration is automatically saved when setUserConfiguration is called
     */
    public function setConfig(string $key, $value): void {
        // Get current configuration array
        $config = $this->getUserConfiguration();

        // Update the specific key
        $config[$key] = $value;

        // This automatically saves the configuration
        $this->setUserConfiguration($config);
    }

    /**
     * Send webhook notification
     *
     * @param array $entry_data Article data
     * @param bool $is_starred Whether article was starred or unstarred
     * @return bool Success status
     */
    public function sendWebhook(array $entry_data, bool $is_starred): bool {
        $webhook_url = $this->getUserConfigurationValue('webhook_url', '');
        $webhook_url = is_string($webhook_url) ? $webhook_url : '';

        $http_method = $this->getUserConfigurationValue('http_method', 'POST');
        $http_method = is_string($http_method) ? $http_method : 'POST';

        $ssl_verify_peer = $this->getUserConfigurationValue('ssl_verify_peer', true);
        $ssl_verify_host = $this->getUserConfigurationValue('ssl_verify_host', true);
        $proxy_type = $this->getUserConfigurationValue('proxy_type', 'none');
        $proxy_type = is_string($proxy_type) ? strtolower($proxy_type) : 'none';
        if (!in_array($proxy_type, ['none', 'http', 'socks5'], true)) {
            $proxy_type = 'none';
        }

        $proxy_host = $this->getUserConfigurationValue('proxy_host', '');
        $proxy_host = is_string($proxy_host) ? trim($proxy_host) : '';

        $proxy_port_raw = $this->getUserConfigurationValue('proxy_port', '');
        $proxy_port_raw = is_string($proxy_port_raw) ? trim($proxy_port_raw) : '';
        $proxy_port = ctype_digit($proxy_port_raw) ? (int)$proxy_port_raw : 0;

        $proxy_username = $this->getUserConfigurationValue('proxy_username', '');
        $proxy_username = is_string($proxy_username) ? $proxy_username : '';

        $proxy_password = $this->getUserConfigurationValue('proxy_password', '');
        $proxy_password = is_string($proxy_password) ? $proxy_password : '';

        if (empty($webhook_url)) {
            Minz_Log::warning('StarredWebhook: No webhook URL configured');
            return false;
        }

        // Prepare webhook payload
        $payload = [
            'event' => $is_starred ? 'article_starred' : 'article_unstarred',
            'timestamp' => time(),
            'article' => [
                'id' => $entry_data['id'] ?? null,
                'title' => $entry_data['title'] ?? '',
                'link' => $entry_data['link'] ?? '',
                'author' => $entry_data['author'] ?? '',
                'content' => $entry_data['content'] ?? '',
                'feed_id' => $entry_data['feed_id'] ?? null,
                'feed_name' => $entry_data['feed_name'] ?? '',
                'date' => $entry_data['date'] ?? null,
                'tags' => $entry_data['tags'] ?? [],
            ]
        ];

        // Send webhook
        try {
            $ch = curl_init();

            $headers = [
                'Content-Type: application/json',
                'User-Agent: FreshRSS-StarredWebhook/1.0'
            ];

            // Add custom headers if configured
            $custom_headers = $this->getUserConfigurationValue('custom_headers', '');
            if (!empty($custom_headers) && is_string($custom_headers)) {
                $header_lines = explode("\n", trim($custom_headers));
                foreach ($header_lines as $header) {
                    if (!empty(trim($header))) {
                        $headers[] = trim($header);
                    }
                }
            }

            curl_setopt($ch, CURLOPT_URL, $webhook_url);
            curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
            curl_setopt($ch, CURLOPT_HTTPHEADER, $headers);
            curl_setopt($ch, CURLOPT_TIMEOUT, 10);
            curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, (bool)$ssl_verify_peer);
            curl_setopt($ch, CURLOPT_SSL_VERIFYHOST, (bool)$ssl_verify_host ? 2 : 0);

            if ($proxy_type !== 'none' && $proxy_host !== '') {
                curl_setopt($ch, CURLOPT_PROXY, $proxy_host);

                if ($proxy_port >= 1 && $proxy_port <= 65535) {
                    curl_setopt($ch, CURLOPT_PROXYPORT, $proxy_port);
                }

                if ($proxy_type === 'http') {
                    curl_setopt($ch, CURLOPT_PROXYTYPE, CURLPROXY_HTTP);
                } else {
                    $socks5_type = defined('CURLPROXY_SOCKS5_HOSTNAME') ? CURLPROXY_SOCKS5_HOSTNAME : CURLPROXY_SOCKS5;
                    curl_setopt($ch, CURLOPT_PROXYTYPE, $socks5_type);
                }

                if ($proxy_username !== '') {
                    curl_setopt($ch, CURLOPT_PROXYUSERPWD, $proxy_username . ':' . $proxy_password);
                }
            }

            if (strtoupper($http_method) === 'POST') {
                curl_setopt($ch, CURLOPT_POST, true);
                curl_setopt($ch, CURLOPT_POSTFIELDS, json_encode($payload));
            } elseif (strtoupper($http_method) === 'PUT') {
                curl_setopt($ch, CURLOPT_CUSTOMREQUEST, 'PUT');
                curl_setopt($ch, CURLOPT_POSTFIELDS, json_encode($payload));
            } elseif (strtoupper($http_method) === 'GET') {
                $query_string = http_build_query(['payload' => json_encode($payload)]);
                curl_setopt($ch, CURLOPT_URL, $webhook_url . '?' . $query_string);
            }

            $response = curl_exec($ch);
            $http_code = curl_getinfo($ch, CURLINFO_HTTP_CODE);
            $curl_error = curl_error($ch);

            curl_close($ch);

            if ($response === false || $http_code >= 400) {
                Minz_Log::warning('StarredWebhook: Failed to send webhook. HTTP Code: ' .
                                  $http_code . ', Error: ' . $curl_error);
                return false;
            }

            Minz_Log::notice('StarredWebhook: Successfully sent webhook for article: ' .
                             ($entry_data['title'] ?? 'Unknown'));
            return true;

        } catch (Exception $e) {
            Minz_Log::error('StarredWebhook: Exception sending webhook: ' . $e->getMessage());
            return false;
        }
    }
}
