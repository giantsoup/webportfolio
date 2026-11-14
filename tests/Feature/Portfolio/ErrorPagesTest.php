<?php

use App\Models\PortfolioSetting;
use App\Models\Project;
use App\Services\GitHub\GitHubProjectImporter;
use Illuminate\Support\Facades\Route;

test('missing pages render the branded error page with a way back', function () {
    $this->get('/not-a-real-page')
        ->assertNotFound()
        ->assertSee('aria-label="Taylor Portfolio, home"', false)
        ->assertSeeText('Page not found.')
        ->assertSee('href="'.route('home').'"', false)
        ->assertSee('href="'.route('projects.index').'"', false)
        ->assertDontSee('aria-current="page"', false);
});

test('error pages render without reading portfolio settings', function (int $status, string $heading) {
    PortfolioSetting::factory()->create(['location_label' => 'Settings Only Location']);
    Route::get('/_test/abort/{status}', fn (int $status) => abort($status));

    $this->get('/_test/abort/'.$status)
        ->assertStatus($status)
        ->assertSeeText($heading)
        ->assertDontSeeText('Settings Only Location');
})->with([
    [403, 'Forbidden.'],
    [419, 'Page expired.'],
    [429, 'Too many requests.'],
    [500, 'Server Error.'],
    [503, 'Down for maintenance.'],
]);

test('project pages describe themselves with the project summary', function () {
    $project = Project::factory()->create(['summary' => 'A summary written for search results.']);

    $this->get(route('projects.show', $project))
        ->assertSuccessful()
        ->assertSee('<meta name="description" content="A summary written for search results.">', false)
        ->assertSee('<meta property="og:title" content="'.e($project->title).'">', false);
});

test('the skip link keeps its padding when focused and project rows point inward', function () {
    Project::factory()->featured()->create();

    $this->get(route('home'))
        ->assertSuccessful()
        ->assertSee('focus:not-sr-only focus:fixed focus:top-3 focus:left-3 focus:px-4 focus:py-2', false)
        ->assertSeeText('Read the project →')
        ->assertDontSeeText('Read the project ↗');
});

test('public pages are titled for the portfolio and load only the public stylesheet', function (string $route, string $title) {
    config(['app.name' => 'Configured App Name']);

    $this->get(route($route))
        ->assertSuccessful()
        ->assertSeeInOrder(['<title>', $title, '</title>'], false)
        ->assertDontSee('Configured App Name')
        ->assertDontSee('fonts.bunny.net', false);
})->with([
    ['home', 'Senior Full Stack Developer - Taylor Portfolio'],
    ['projects.index', 'Work - Taylor Portfolio'],
    ['contact.create', 'Contact - Taylor Portfolio'],
]);

test('sign-in pages keep the configured app name and the back-office font', function () {
    config(['app.name' => 'Configured App Name']);

    $this->get(route('login'))
        ->assertSuccessful()
        ->assertSee('Configured App Name')
        ->assertSee('fonts.bunny.net', false);
});

test('an unedited readme import shows only its opening section with a link to the rest', function () {
    $readme = '# signal-board

A board for tracking signals.

It runs **locally**.

## Setup

Install the dependencies first.

## Usage

Run the binary.';
    $project = Project::factory()->create([
        'title' => 'Signal Board',
        'repo_url' => 'https://github.com/giantsoup/signal-board',
        'github_repository' => 'giantsoup/signal-board',
        'github_readme' => $readme,
        'body' => GitHubProjectImporter::plainTextFromMarkdown($readme),
    ]);

    expect($project->public_body_paragraphs)->toBe(['A board for tracking signals.', 'It runs locally.']);

    $this->get(route('projects.show', $project))
        ->assertSuccessful()
        ->assertSeeText('A board for tracking signals.')
        ->assertSeeText('It runs locally.')
        ->assertDontSeeText('Install the dependencies first.')
        ->assertDontSeeText('Run the binary.')
        ->assertSee('href="https://github.com/giantsoup/signal-board#readme"', false)
        ->assertSeeText('Read the full README on GitHub');
});

test('a body written for the site is shown in full even when a readme is stored', function () {
    $project = Project::factory()->create([
        'repo_url' => 'https://github.com/giantsoup/signal-board',
        'github_repository' => 'giantsoup/signal-board',
        'github_readme' => '# signal-board

A board.

## Setup

Install it.',
        'body' => 'First written paragraph.

Second written paragraph.

Third written paragraph.',
    ]);

    $this->get(route('projects.show', $project))
        ->assertSuccessful()
        ->assertSeeText('First written paragraph.')
        ->assertSeeText('Third written paragraph.')
        ->assertDontSee('data-project-readme-link', false);
});

test('a readme that opens with a section heading falls back to its first paragraphs', function () {
    $readme = '## Setup

Install the dependencies first.

Then run it.';
    $project = Project::factory()->create([
        'github_readme' => $readme,
        'body' => GitHubProjectImporter::plainTextFromMarkdown($readme),
    ]);

    expect($project->public_body_paragraphs)->toBe(['Setup', 'Install the dependencies first.', 'Then run it.']);
});
