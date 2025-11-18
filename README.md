# TYPO3 Extension: Rate Limiting

This TYPO3 extension provides a frontend middleware for rate limiting
requests based on configurable rules.

## What does it do?

In case your server or hoster cannot deal with Rate Limiting, but your
system is typically under heavy load, this extension is for you. It is based
on the `symfony/rate-limiting` component.

- **IP-based rate limiting**: Limit requests per IP address
- **URL pattern filtering**: Apply rate limiting only to specific URLs (e.g., search, forms)
- **HTTP method filtering**: Rate limit only specific HTTP methods (GET, POST, etc.)
- **User-Agent filtering**: Rate limit specific bots, crawlers, or API clients
- **IP masking**: Group requests by IP blocks (useful for proxies or shared IPs)
- **Caching Framework storage**: Uses TYPO3's Caching Framework for persistence
- **Site-specific configuration**: Configure different limits per TYPO3 site

## Installation

1. Install the extension via TER or `composer req b13/rate-limiting`
2. Activate the extension in the Extension Manager whe installed via TER.
3. Configure via Site Settings (see Configuration section)

## Configuration

Configuration is done via Site Sets.

### Available Settings

#### `rateLimiting.enabled`
- **Type**: Boolean
- **Default**: `false`
- **Description**: Enable or disable rate limiting for this site

#### `rateLimiting.limit`
- **Type**: Integer
- **Default**: `100`
- **Description**: Maximum number of requests allowed within the interval

#### `rateLimiting.interval`
- **Type**: String
- **Default**: `1 minute`
- **Description**: Time interval for the rate limit
- **Examples**: `30 seconds`, `1 minute`, `5 minutes`, `1 hour`

#### `rateLimiting.ipMaskLength`
- **Type**: Integer
- **Default**: `0` (full IP)
- **Description**: Number of IP blocks to use for grouping
- **Examples**:
  - `0`: Full IP (192.168.1.100)
  - `2`: First 2 blocks (192.168.0.0)
  - `3`: First 3 blocks (192.168.1.0)

#### `rateLimiting.urlPatterns`
- **Type**: String list
- **Default**: `[]` (all requests)
- **Description**: Only rate limit requests matching these URL patterns
- **Examples**:
  - `tx_solr`: Rate limit Solr search requests
  - `tx_form`: Rate limit form submissions
  - `/api/`: Rate limit API endpoints

#### `rateLimiting.methods`
- **Type**: String list
- **Default**: `[]` (all methods)
- **Description**: Only rate limit specific HTTP methods
- **Examples**: `POST`, `PUT`, `DELETE`

#### `rateLimiting.userAgentPatterns`
- **Type**: String list
- **Default**: `[]` (all user agents)
- **Description**: Only rate limit requests with matching User-Agent headers
- **Supports**: Simple string matching and wildcard patterns (`*` and `?`)
- **Examples**:
  - `Googlebot`: Rate limit Google's crawler
  - `bot`: Rate limit any user agent containing "bot"
  - `*crawler*`: Wildcard matching for any crawler
  - `curl*`: Rate limit curl and similar tools
  - `Python-*`: Rate limit Python HTTP clients

## Example Configurations

### Example 1: Rate limit search requests

```yaml
settings:
  rateLimiting:
    enabled: true
    limit: 50
    interval: '1 minute'
    urlPatterns:
      - 'tx_solr'
```

### Example 2: Rate limit POST requests with IP grouping

```yaml
settings:
  rateLimiting:
    enabled: true
    limit: 20
    interval: '1 minute'
    ipMaskLength: 2
    methods:
      - POST
```

### Example 3: Rate limit form submissions

```yaml
settings:
  rateLimiting:
    enabled: true
    limit: 10
    interval: '5 minutes'
    urlPatterns:
      - 'tx_form'
    methods:
      - POST
```

### Example 4: Rate limit bots and crawlers

```yaml
settings:
  rateLimiting:
    enabled: true
    limit: 30
    interval: '1 minute'
    userAgentPatterns:
      - 'bot'
      - 'crawler'
      - 'spider'
```

### Example 5: Rate limit specific API clients

```yaml
settings:
  rateLimiting:
    enabled: true
    limit: 100
    interval: '1 hour'
    urlPatterns:
      - '/api/'
    userAgentPatterns:
      - 'curl*'
      - 'Python-*'
      - 'PostmanRuntime*'
```

## License

The extension is licensed under GPL v2+, same as the TYPO3 Core. For details see the LICENSE file in this repository.

## Credits

This extension was created by Benni Mack in 2025 for [b13 GmbH, Stuttgart](https://b13.com).

[Find more TYPO3 extensions we have developed](https://b13.com/useful-typo3-extensions-from-b13-to-you) that help us deliver value in client projects. As part of our work, we focus on testing and best practices to ensure long-term performance, reliability, and results in all our code.
