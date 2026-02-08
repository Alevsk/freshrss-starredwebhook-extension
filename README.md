# Starred Webhook Extension for FreshRSS

Send webhook notifications when articles are starred or unstarred in FreshRSS.

## Features

- **Backend-Driven**: Webhooks are sent server-side via FreshRSS's `entries_favorite` hook
- **Real-time Notifications**: Immediate webhook delivery when articles are starred/unstarred
- **Customizable**: Configure webhook URL, HTTP method (GET/POST/PUT), and custom headers
- **Rich Payload**: Includes complete article data (title, link, content, author, feed info, tags)
- **Test Function**: Built-in test webhook sender to verify configuration
- **Event Types**: Distinguishes between `article_starred` and `article_unstarred` events
- **Secure**: Supports HTTPS with SSL verification and custom authentication headers
- **Proxy Support**: Supports HTTP and SOCKS5 proxies (with optional authentication)

## Installation

1. Clone or download this extension to your FreshRSS extensions directory:
   ```bash
   cd /var/www/FreshRSS/extensions/
   git clone https://github.com/yourusername/xExtension-StarredWebhook.git
   ```

2. Enable the extension in FreshRSS:
   - Go to Settings → Extensions
   - Find "Starred Webhook" in the list
   - Click "Enable"

3. Configure the extension:
   - Go to Settings → Configuration
   - Click on "Starred Webhook Configuration"
   - Enter your webhook URL
   - Choose HTTP method (default: POST)
   - Add custom headers if needed
   - Enable webhooks
   - Click "Submit"

## Configuration

### Webhook URL
The URL where webhook notifications will be sent. Example:
```
https://webhook.site/your-unique-id
https://hooks.slack.com/services/YOUR/WEBHOOK/URL
https://discord.com/api/webhooks/YOUR/WEBHOOK/ID
```

### HTTP Method
Choose from:
- **POST** (recommended): Sends JSON payload in request body
- **PUT**: Sends JSON payload in request body with PUT method
- **GET**: Sends JSON payload as URL parameter

### Custom Headers
Optional HTTP headers, one per line. Example:
```
Authorization: Bearer your-secret-token
X-Custom-Header: custom-value
X-API-Key: your-api-key
```

### Proxy (HTTP / SOCKS5)
If your FreshRSS instance is in a restricted network environment, you can route webhook requests through a proxy:
- **Proxy Type**: `No proxy`, `HTTP`, or `SOCKS5`
- **Proxy Host**: Hostname or IP (e.g. `127.0.0.1`)
- **Proxy Port**: Port (e.g. `8080` for HTTP, `1080` for SOCKS5)
- **Proxy Username / Password**: Optional proxy authentication credentials

### Enable/Disable
Toggle webhook sending on or off without removing configuration.

## Webhook Payload

The extension sends a JSON payload with the following structure:

```json
{
  "event": "article_starred",
  "timestamp": 1700000000,
  "article": {
    "id": "abc123def",
    "title": "Article Title",
    "link": "https://example.com/article",
    "author": "Author Name",
    "content": "<p>Full article content...</p>",
    "feed_id": 42,
    "feed_name": "Tech News Feed",
    "date": 1699999999,
    "tags": ["tech", "news"]
  }
}
```

### Event Types
- `article_starred`: Triggered when article is favorited
- `article_unstarred`: Triggered when favorite is removed

## Testing

Use the built-in test function to verify your webhook configuration:

1. Go to Starred Webhook Configuration page
2. Click "Send Test Webhook" button
3. Check your webhook endpoint for the test payload

## Use Cases

### Integration Examples

**Slack/Discord Notifications**:
Send starred articles to team communication channels

**Home Assistant Automation**:
Trigger smart home automations when articles are starred

**IFTTT/Zapier/n8n**:
Connect to hundreds of services via webhook triggers

**Custom Analytics**:
Track which articles users find most interesting

**Content Curation**:
Automatically add starred articles to reading lists or databases

**Personal Automation**:
Save starred articles to Notion, Obsidian, or other note-taking apps

## Troubleshooting

### Webhooks Not Sending

1. **Check Extension is Enabled**: Settings → Extensions → Starred Webhook
2. **Verify Configuration**: Ensure webhook URL is valid and "Enable webhooks" is checked
3. **Test Connection**: Use "Send Test Webhook" button on configuration page
4. **Check Logs**: Look in FreshRSS application logs (`data/users/<username>/log.txt`) for error messages
5. **Verify Network**: Ensure FreshRSS server can reach your webhook URL

### Common Issues

**SSL Certificate Errors**:
- Ensure your webhook endpoint has a valid SSL certificate
- Check FreshRSS server has up-to-date CA certificates
- Review server logs for specific SSL errors

**Timeouts**:
- Webhook requests timeout after 10 seconds
- Ensure your webhook endpoint responds quickly
- Consider using async processing if needed

**HTTP 4xx/5xx Errors**:
- Check webhook URL is correct
- Verify authentication headers if required
- Review webhook endpoint logs for specific errors

## Technical Details

### Architecture

1. **Backend Hook**: Extension registers the `entries_favorite` hook in FreshRSS
2. **Event Triggered**: When user stars/unstars an article, FreshRSS calls the hook
3. **Data Fetch**: Extension retrieves full article data from database
4. **Webhook Delivery**: cURL sends HTTP request to configured webhook URL

This is a fully server-side implementation - no JavaScript is involved in webhook delivery.

### Hooks Used

- `entries_favorite`: Core hook for starred/unstarred events (backend)
- `menu_configuration_entry`: Adds configuration menu item

### Files Structure

```
xExtension-StarredWebhook/
├── Controllers/
│   └── webhookController.php   # Configuration page and test webhook handler
├── i18n/
│   └── en/
│       └── ext.php              # English translations
├── static/
│   ├── script.js                # Test button functionality
│   └── style.css                # Configuration page styling
├── views/
│   └── webhook/
│       └── configure.phtml      # Configuration UI template
├── extension.php                # Main extension class
├── metadata.json                # Extension metadata
├── LICENSE                      # MIT License
└── README.md                    # This file
```

## Security Considerations

- **HTTPS**: Always use HTTPS URLs for webhook endpoints
- **Authentication**: Use custom headers to include authentication tokens
- **SSL Verification**: Extension validates SSL certificates by default
- **Content Security**: Article content is sent in webhook payload - ensure endpoint is trusted
- **Access Control**: Extension validates user authentication before sending webhooks

## Requirements

- FreshRSS 1.16.0 or later
- PHP 7.4 or later with cURL extension
- HTTPS support recommended for webhook endpoints

## License

This extension is released under the MIT License. See LICENSE file for details.

## Support

For issues or questions:

1. Check FreshRSS documentation: https://freshrss.github.io/FreshRSS/
2. Review FreshRSS logs: `data/users/<username>/log.txt`
3. Test with webhook.site to debug payload issues
4. Open an issue on GitHub: [Your GitHub URL]

## Credits

Created to implement webhook functionality for starred articles in FreshRSS, leveraging the `entries_favorite` hook in the FreshRSS extension API.

## Contributing

Contributions are welcome! Please feel free to submit a Pull Request.
