<?php

namespace App\Rules;

use Closure;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Translation\PotentiallyTranslatedString;

class ProfileUrl implements ValidationRule
{
    /**
     * @param  list<string>  $hosts  Hosts the profile may live on, without a "www." prefix.
     * @param  string  $pathPattern  Pattern the URL path must match to identify one profile.
     * @param  list<string>  $reservedPaths  Lowercase site pages the pattern would otherwise accept.
     */
    public function __construct(
        public string $service,
        public array $hosts,
        public string $pathPattern,
        public string $example,
        public array $reservedPaths = [],
    ) {}

    /**
     * Require a GitHub user or organization page, such as https://github.com/giantsoup.
     */
    public static function github(): self
    {
        return new self(
            'GitHub',
            ['github.com'],
            '#^/([A-Za-z0-9](?:[A-Za-z0-9]|-(?=[A-Za-z0-9])){0,38})/?$#D',
            'https://github.com/username',
            [
                'about', 'account', 'accelerator', 'apps', 'blog', 'careers', 'codespaces', 'collections',
                'community', 'contact', 'copilot', 'customer-stories', 'dashboard', 'desktop', 'discussions',
                'education', 'enterprise', 'events', 'explore', 'features', 'git-guides', 'home', 'issues',
                'join', 'login', 'logout', 'marketplace', 'mcp', 'mobile', 'models', 'new', 'newsroom',
                'notifications', 'open-source', 'organizations', 'orgs', 'partners', 'premium-support',
                'pricing', 'pulls', 'readme', 'resources', 'search', 'security', 'session', 'sessions',
                'settings', 'signup', 'site', 'sitemap', 'solutions', 'sponsors', 'stars', 'status',
                'team', 'topics', 'trending', 'users', 'watching',
            ],
        );
    }

    /**
     * Require a LinkedIn member profile, such as https://www.linkedin.com/in/taylor-oyer.
     */
    public static function linkedin(): self
    {
        return new self(
            'LinkedIn',
            ['linkedin.com'],
            '#^/in/([\p{L}\p{N}_-]{3,100})/?$#uD',
            'https://www.linkedin.com/in/username',
        );
    }

    /**
     * Require an X account page, such as https://x.com/username.
     */
    public static function x(): self
    {
        return new self(
            'X',
            ['x.com', 'twitter.com'],
            '#^/([A-Za-z0-9_]{1,15})/?$#D',
            'https://x.com/username',
            [
                'about', 'account', 'bookmarks', 'communities', 'compose', 'download', 'explore', 'grok',
                'hashtag', 'help', 'home', 'i', 'intent', 'jobs', 'lists', 'login', 'logout', 'messages',
                'notifications', 'premium', 'privacy', 'search', 'settings', 'share', 'signup', 'topics',
                'tos', 'verified',
            ],
        );
    }

    /**
     * Require a URL on the service's own domain that identifies one profile.
     *
     * @param  Closure(string, ?string=): PotentiallyTranslatedString  $fail
     */
    public function validate(string $attribute, mixed $value, Closure $fail): void
    {
        if (! is_string($value)) {
            return;
        }

        $parts = parse_url($value);
        $scheme = strtolower((string) ($parts['scheme'] ?? ''));
        $host = preg_replace('/^www\./', '', strtolower((string) ($parts['host'] ?? '')));
        $path = (string) ($parts['path'] ?? '');
        $hasExtraAuthority = isset($parts['port']) || isset($parts['user']) || isset($parts['pass']);

        if (! in_array($scheme, ['http', 'https'], true) || $hasExtraAuthority || ! in_array($host, $this->hosts, true)) {
            $fail("The {$this->service} URL must be a plain web address on {$this->hosts[0]}.");

            return;
        }

        $hasEncodedSeparator = preg_match('/%2f|%5c/i', $path) === 1;
        $matchesProfile = ! $hasEncodedSeparator && preg_match($this->pathPattern, rawurldecode($path), $matches) === 1;

        if (! $matchesProfile || in_array(strtolower($matches[1]), $this->reservedPaths, true)) {
            $fail("The {$this->service} URL must link to a specific profile, like {$this->example}.");
        }
    }
}
