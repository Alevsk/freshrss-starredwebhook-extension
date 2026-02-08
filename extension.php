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
        $is_discord_webhook = $this->isDiscordWebhookUrl($webhook_url);
        $request_payload = $is_discord_webhook ? $this->buildDiscordPayload($payload) : $payload;

        $endpoint_label = $this->formatEndpointForLog($webhook_url);
        $proxy_label = $this->formatProxyForLog($proxy_type, $proxy_host, $proxy_port, $proxy_username !== '');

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

            $payload_json = json_encode($request_payload);
            if ($payload_json === false) {
                Minz_Log::error('StarredWebhook: Failed to encode payload as JSON. Error: ' . json_last_error_msg());
                curl_close($ch);
                return false;
            }

            if (strtoupper($http_method) === 'POST') {
                curl_setopt($ch, CURLOPT_POST, true);
                curl_setopt($ch, CURLOPT_POSTFIELDS, $payload_json);
            } elseif (strtoupper($http_method) === 'PUT') {
                curl_setopt($ch, CURLOPT_CUSTOMREQUEST, 'PUT');
                curl_setopt($ch, CURLOPT_POSTFIELDS, $payload_json);
            } elseif (strtoupper($http_method) === 'GET') {
                $query_string = http_build_query(['payload' => $payload_json]);
                curl_setopt($ch, CURLOPT_URL, $webhook_url . '?' . $query_string);
            }

            $response = curl_exec($ch);
            $http_code = curl_getinfo($ch, CURLINFO_HTTP_CODE);
            $curl_errno = curl_errno($ch);
            $curl_error = curl_error($ch);
            $response_preview = $this->formatResponsePreviewForLog($response);

            if ($response === false || $http_code >= 400) {
                $message = 'StarredWebhook: Failed to send webhook. Method: ' . strtoupper($http_method) .
                    ', Endpoint: ' . $endpoint_label .
                    ', Proxy: ' . $proxy_label .
                    ', HTTP Code: ' . $http_code .
                    ', cURL errno: ' . $curl_errno .
                    ', cURL error: ' . ($curl_error !== '' ? $curl_error : '(none)') .
                    ', Response: ' . $response_preview;

                if ($is_discord_webhook && $http_code === 400) {
                    $message .= ', Hint: Discord webhooks require Discord-specific payload fields (for example `content` or `embeds`).';
                }

                Minz_Log::warning($message);
                curl_close($ch);
                return false;
            }

            curl_close($ch);

            Minz_Log::notice('StarredWebhook: Successfully sent webhook for article: ' .
                             ($entry_data['title'] ?? 'Unknown'));
            return true;

        } catch (Exception $e) {
            Minz_Log::error('StarredWebhook: Exception sending webhook: ' . $e->getMessage());
            return false;
        }
    }

    private function formatEndpointForLog(string $url): string {
        $parts = parse_url($url);
        if (!is_array($parts)) {
            return '(invalid-url)';
        }

        $scheme = isset($parts['scheme']) && is_string($parts['scheme']) ? $parts['scheme'] : 'http';
        $host = isset($parts['host']) && is_string($parts['host']) ? $parts['host'] : '(unknown-host)';
        $port = isset($parts['port']) ? ':' . (int)$parts['port'] : '';

        return $scheme . '://' . $host . $port;
    }

    private function formatProxyForLog(string $type, string $host, int $port, bool $has_auth): string {
        if ($type === 'none' || $host === '') {
            return 'disabled';
        }

        $proxy = $type . '://' . $host;
        if ($port >= 1 && $port <= 65535) {
            $proxy .= ':' . $port;
        }

        if ($has_auth) {
            $proxy .= ' (auth)';
        }

        return $proxy;
    }

    private function formatResponsePreviewForLog($response): string {
        if (!is_string($response) || $response === '') {
            return '(empty)';
        }

        $normalized = str_replace(["\r", "\n"], ' ', $response);
        $normalized = trim(preg_replace('/\s+/', ' ', $normalized) ?? $normalized);

        if (strlen($normalized) > 400) {
            return substr($normalized, 0, 400) . '...';
        }

        return $normalized;
    }

    private function isDiscordWebhookUrl(string $url): bool {
        $parts = parse_url($url);
        if (!is_array($parts)) {
            return false;
        }

        $host = isset($parts['host']) && is_string($parts['host']) ? strtolower($parts['host']) : '';
        $path = isset($parts['path']) && is_string($parts['path']) ? $parts['path'] : '';

        $is_discord_host = $host === 'discord.com' || $host === 'www.discord.com' || $host === 'discordapp.com';
        return $is_discord_host && str_starts_with($path, '/api/webhooks/');
    }

    private function buildDiscordPayload(array $payload): array {
        $article = isset($payload['article']) && is_array($payload['article']) ? $payload['article'] : [];
        $title = isset($article['title']) && is_string($article['title']) ? $article['title'] : 'Untitled article';
        $link = isset($article['link']) && is_string($article['link']) ? $article['link'] : '';
        $feed_name = isset($article['feed_name']) && is_string($article['feed_name']) ? $article['feed_name'] : '';
        $event = isset($payload['event']) && is_string($payload['event']) ? $payload['event'] : 'article_starred';
        $timestamp = isset($payload['timestamp']) ? (int)$payload['timestamp'] : time();

        $icon = $event === 'article_unstarred' ? '☆' : '⭐';
        $content = $icon . ' ' . $title;
        if ($link !== '') {
            $content .= "\n" . $link;
        }

        $embed = [
            'title' => $title,
            'timestamp' => gmdate(DATE_ATOM, $timestamp),
            'footer' => [
                'text' => 'FreshRSS • ' . $event,
            ],
        ];

        if ($link !== '') {
            $embed['url'] = $link;
        }

        if ($feed_name !== '') {
            $embed['author'] = [
                'name' => $feed_name,
            ];
        }

        return [
            'content' => $content,
            'embeds' => [$embed],
        ];
    }
}
