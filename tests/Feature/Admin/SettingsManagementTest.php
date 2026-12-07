<?php

use App\Livewire\Admin\Settings\Edit;
use App\Models\PortfolioSetting;
use App\Models\User;
use Livewire\Livewire;

test('admin users can update portfolio settings', function () {
    $this->actingAs(User::factory()->create());

    Livewire::test(Edit::class)
        ->set('hero_kicker', 'Focused on product systems')
        ->set('hero_title', 'Designing')
        ->set('hero_emphasis', 'Durable')
        ->set('hero_summary', 'A revised homepage summary for the portfolio.')
        ->set('availability_text', 'Durable software systems and internal platforms.')
        ->set('years_experience', 12)
        ->set('projects_completed', 99)
        ->call('save')
        ->assertHasNoErrors();

    $this->assertDatabaseHas('portfolio_settings', [
        'hero_title' => 'Designing',
        'projects_completed' => 99,
    ]);
});

test('admins can update other settings while keeping legacy social links', function () {
    $this->actingAs(User::factory()->create());

    $settings = PortfolioSetting::factory()->create([
        'github_url' => 'https://github.com/?utm_source=portfolio',
        'linkedin_url' => 'https://www.linkedin.com/company/laravel/',
    ]);

    Livewire::test(Edit::class)
        ->set('projects_completed', 99)
        ->call('save')
        ->assertHasNoErrors();

    expect($settings->fresh())
        ->projects_completed->toBe(99)
        ->github_url->toBe('https://github.com/?utm_source=portfolio')
        ->linkedin_url->toBe('https://www.linkedin.com/company/laravel/');
});

test('saving other settings preserves a social link updated after the form was opened', function () {
    $this->actingAs(User::factory()->create());

    $settings = PortfolioSetting::factory()->create();
    $component = Livewire::test(Edit::class);

    $settings->update(['github_url' => 'https://github.com/laravel']);

    $component->set('projects_completed', 99)
        ->call('save')
        ->assertHasNoErrors();

    expect($settings->fresh())
        ->projects_completed->toBe(99)
        ->github_url->toBe('https://github.com/laravel');
});

test('social links must point at a specific profile on the matching service', function (string $field, string $url) {
    $this->actingAs(User::factory()->create());

    Livewire::test(Edit::class)
        ->set($field, $url)
        ->call('save')
        ->assertHasErrors([$field]);
})->with([
    'github homepage' => ['github_url', 'https://github.com'],
    'github homepage with slash' => ['github_url', 'https://www.github.com/'],
    'github on another host' => ['github_url', 'https://gitlab.com/giantsoup'],
    'linkedin homepage' => ['linkedin_url', 'https://linkedin.com'],
    'linkedin on another host' => ['linkedin_url', 'https://github.com/giantsoup'],
    'x homepage' => ['x_url', 'https://x.com/'],
    'github dot segment' => ['github_url', 'https://github.com/./'],
    'github dot dot segment' => ['github_url', 'https://github.com/../'],
    'github site page' => ['github_url', 'https://github.com/features'],
    'github repository' => ['github_url', 'https://github.com/giantsoup/webportfolio'],
    'linkedin feed' => ['linkedin_url', 'https://www.linkedin.com/feed/'],
    'linkedin in without handle' => ['linkedin_url', 'https://www.linkedin.com/in/'],
    'linkedin dot segment' => ['linkedin_url', 'https://www.linkedin.com/in/./'],
    'linkedin encoded dot segment' => ['linkedin_url', 'https://www.linkedin.com/in/%2e%2e/'],
    'github encoded dot segment' => ['github_url', 'https://github.com/%2e/'],
    'x home timeline' => ['x_url', 'https://x.com/home'],
    'x about page' => ['x_url', 'https://x.com/about'],
    'github copilot page' => ['github_url', 'https://github.com/copilot'],
    'github mcp registry' => ['github_url', 'https://github.com/mcp'],
    'github encoded slash' => ['github_url', 'https://github.com/giantsoup%2F'],
    'linkedin encoded slash' => ['linkedin_url', 'https://www.linkedin.com/in%2ftaylor-oyer'],
    'github blog' => ['github_url', 'https://github.com/blog'],
    'github codespaces page' => ['github_url', 'https://github.com/codespaces'],
    'github over ftp' => ['github_url', 'ftp://github.com/giantsoup'],
    'github with a port' => ['github_url', 'https://github.com:2222/giantsoup'],
    'github with credentials' => ['github_url', 'https://user@github.com/giantsoup'],
    'github with trailing newline' => ['github_url', 'https://github.com/giantsoup%0A'],
    'linkedin with trailing newline' => ['linkedin_url', 'https://www.linkedin.com/in/taylor-oyer%0A'],
]);

test('social link errors explain what a profile url looks like', function () {
    $this->actingAs(User::factory()->create());

    $component = Livewire::test(Edit::class)
        ->set('github_url', 'https://github.com')
        ->call('save');

    expect($component->errors()->get('github_url'))
        ->toBe(['The GitHub URL must link to a specific profile, like https://github.com/username.']);
});

test('social links accept specific profile urls', function () {
    $this->actingAs(User::factory()->create());

    Livewire::test(Edit::class)
        ->set('github_url', 'https://github.com/giantsoup/')
        ->set('linkedin_url', 'https://linkedin.com/in/taylor-oyer/')
        ->set('x_url', 'https://twitter.com/giantsoup')
        ->call('save')
        ->assertHasNoErrors();

    $this->assertDatabaseHas('portfolio_settings', [
        'github_url' => 'https://github.com/giantsoup/',
        'linkedin_url' => 'https://linkedin.com/in/taylor-oyer/',
        'x_url' => 'https://twitter.com/giantsoup',
    ]);
});

test('admins can clear a social link saved from the same form', function () {
    $this->actingAs(User::factory()->create());

    Livewire::test(Edit::class)
        ->set('x_url', 'https://x.com/giantsoup')
        ->call('save')
        ->assertHasNoErrors()
        ->set('x_url', null)
        ->call('save')
        ->assertHasNoErrors();

    $this->assertDatabaseHas('portfolio_settings', ['x_url' => null]);
});
