<?php

use App\Models\PortfolioSetting;

function portfolioSocialLinksMigration(): object
{
    return require database_path('migrations/2026_12_07_224712_point_portfolio_social_links_at_profiles.php');
}

function runPortfolioSocialLinksMigration(): void
{
    portfolioSocialLinksMigration()->up();
}

test('social link migration replaces homepage placeholders with profile links', function (string $github, string $linkedin) {
    $settings = PortfolioSetting::factory()->create([
        'github_url' => $github,
        'linkedin_url' => $linkedin,
    ]);

    runPortfolioSocialLinksMigration();

    expect($settings->fresh())
        ->github_url->toBe('https://github.com/giantsoup')
        ->linkedin_url->toBe('https://www.linkedin.com/in/taylor-oyer');
})->with([
    'bare' => ['https://github.com', 'https://linkedin.com'],
    'trailing slash and www' => ['https://www.github.com/', 'https://www.linkedin.com/'],
    'plain http with www' => ['http://www.github.com', 'http://www.linkedin.com'],
    'tracking query' => ['https://github.com/?utm_source=portfolio', 'https://www.linkedin.com?trk=portfolio'],
    'fragment' => ['https://github.com#home', 'https://www.linkedin.com/#home'],
]);

test('social link migration keeps links an admin already set or cleared', function () {
    $custom = PortfolioSetting::factory()->create([
        'github_url' => 'https://github.com/someone-else?tab=repositories',
        'linkedin_url' => null,
    ]);

    runPortfolioSocialLinksMigration();

    expect($custom->fresh())
        ->github_url->toBe('https://github.com/someone-else?tab=repositories')
        ->linkedin_url->toBeNull();
});

test('social link migration updates a placeholder independently of a custom profile', function () {
    $settings = PortfolioSetting::factory()->create([
        'github_url' => 'https://github.com/someone-else',
        'linkedin_url' => 'https://linkedin.com',
    ]);

    runPortfolioSocialLinksMigration();

    expect($settings->fresh())
        ->github_url->toBe('https://github.com/someone-else')
        ->linkedin_url->toBe('https://www.linkedin.com/in/taylor-oyer');
});

test('rolling back the social link migration leaves saved profile links alone', function () {
    $settings = PortfolioSetting::factory()->create([
        'github_url' => 'https://github.com/giantsoup',
        'linkedin_url' => 'https://www.linkedin.com/in/taylor-oyer',
    ]);

    portfolioSocialLinksMigration()->down();

    expect($settings->fresh())
        ->github_url->toBe('https://github.com/giantsoup')
        ->linkedin_url->toBe('https://www.linkedin.com/in/taylor-oyer');
});

test('portfolio defaults link to Taylor\'s own profiles', function () {
    expect(PortfolioSetting::defaults())
        ->github_url->toBe('https://github.com/giantsoup')
        ->linkedin_url->toBe('https://www.linkedin.com/in/taylor-oyer');
});
