<?php

use App\Livewire\Admin\Dashboard;
use App\Livewire\Admin\Inquiries\Index as InquiryIndex;
use App\Livewire\Admin\Projects\Index as ProjectIndex;
use App\Livewire\Admin\Skills\Index as SkillIndex;
use App\Models\Inquiry;
use App\Models\Project;
use App\Models\Skill;
use App\Models\User;
use Illuminate\Testing\TestResponse;
use Livewire\Livewire;

beforeEach(function () {
    $this->actingAs(User::factory()->create());
});

/**
 * Query a response's HTML with an XPath expression.
 */
function backOfficeXPath(TestResponse $response, string $expression): DOMNodeList
{
    $document = new DOMDocument;
    @$document->loadHTML('<?xml encoding="UTF-8">'.$response->getContent());

    return (new DOMXPath($document))->query($expression);
}

test('admin panels lay out with gap so hidden children leave no empty space and wide tables cannot push past the page gutter', function () {
    $panel = backOfficeXPath($this->get(route('admin.projects.index'))->assertSuccessful(), '//div[@data-flux-card]')->item(0);

    expect($panel->getAttribute('class'))
        ->toContain('flex')
        ->toContain('min-w-0')
        ->toContain('flex-col')
        ->toContain('gap-6')
        ->not->toContain('space-y-6');
});

test('the back office gives links and buttons one signal coloured keyboard focus outline', function () {
    $css = file_get_contents(resource_path('css/app.css'));

    expect($css)
        ->toContain(".admin :where(a, button, summary, [role='button'], [tabindex]:not([tabindex='-1'])):focus-visible")
        ->toContain('outline: 2px solid var(--color-accent);');
});

test('the dashboard stat cards sit two across on phones', function () {
    Livewire::test(Dashboard::class)
        ->assertSeeHtml('grid grid-cols-2 gap-3 sm:gap-4 xl:grid-cols-4')
        ->assertSee('No inquiries yet. Messages from the contact form will show up here.');
});

test('the project list keeps status and row actions on screen at phone width', function () {
    $project = Project::factory()->featured()->create(['title' => 'Signal Board']);
    $response = $this->get(route('admin.projects.index'))->assertSuccessful();

    $row = '//tr[.//a[normalize-space()="Signal Board"]]';

    expect(backOfficeXPath($response, $row.'/td[contains(@class, "max-sm:max-w-0")]//div[contains(@class, "sm:hidden")]//*[@data-flux-badge][contains(., "Published")]'))->toHaveCount(1)
        ->and(backOfficeXPath($response, $row.'/td[contains(@class, "max-sm:hidden")]//*[@data-flux-badge][contains(., "Featured")]'))->toHaveCount(1)
        ->and(backOfficeXPath($response, '//th[contains(@class, "max-sm:hidden")]')->length)->toBeGreaterThanOrEqual(2);

    expect(backOfficeXPath($response, $row.'//*[contains(@class, "sm:hidden")]//button[@aria-label="Actions for Signal Board"][contains(@class, "size-11")]'))->toHaveCount(1)
        ->and(backOfficeXPath($response, $row.'//*[@data-flux-menu]//a[@href="'.route('admin.projects.edit', $project).'"]'))->toHaveCount(1);
});

test('deleting a project or skill is confirmed in a modal that names the record', function () {
    $project = Project::factory()->create(['title' => 'Signal Board']);
    $skill = Skill::factory()->create(['name' => 'Pest Testing']);

    $projects = $this->get(route('admin.projects.index'))->assertSuccessful()->assertDontSee('wire:confirm', false);

    expect(backOfficeXPath($projects, '//*[@data-flux-modal-trigger]//button[@aria-label="Delete Signal Board"]'))->toHaveCount(1)
        ->and(backOfficeXPath($projects, '//dialog[contains(., "Delete Signal Board?")]//button[@*[name()="wire:click"]="delete('.$project->id.')"][contains(., "Delete project")]'))->toHaveCount(1)
        ->and(backOfficeXPath($projects, '//dialog[contains(., "Delete Signal Board?")]//button[contains(., "Cancel")]'))->toHaveCount(1);

    $skills = $this->get(route('admin.skills.index'))->assertSuccessful()->assertDontSee('wire:confirm', false);

    expect(backOfficeXPath($skills, '//dialog[contains(., "Delete Pest Testing?")]//button[@*[name()="wire:click"]="delete('.$skill->id.')"][contains(., "Delete skill")]'))->toHaveCount(1);

    $skills->assertSee('The skill is removed from the home page and from every project that uses it.');
});

test('the confirm modal component renders its heading, description and action', function () {
    $this->blade('<x-admin.confirm-modal name="confirm-example" heading="Archive this?" description="It can be restored later." confirm-label="Archive" variant="primary" action="archive(7)" />')
        ->assertSeeInOrder(['Archive this?', 'It can be restored later.', 'Cancel', 'Archive'])
        ->assertSee('wire:click="archive(7)"', false);
});

test('the sidebar links to account settings and marks it current there', function () {
    $dashboard = $this->get(route('dashboard'))->assertSuccessful();
    $settings = $this->get(route('appearance.edit'))->assertSuccessful();
    $link = '//*[@data-flux-sidebar]//a[@data-flux-sidebar-item][@href="'.route('profile.edit').'"][contains(., "Settings")]';

    expect(backOfficeXPath($dashboard, $link))->toHaveCount(1)
        ->and(backOfficeXPath($dashboard, $link.'[@data-current]'))->toHaveCount(0)
        ->and(backOfficeXPath($settings, $link.'[@data-current]'))->toHaveCount(1);
});

test('the back office layout has a toast outlet and inquiry updates are announced with a toast', function () {
    $this->get(route('admin.inquiries.index'))->assertSuccessful()->assertSee('<ui-toast', false);

    $inquiry = Inquiry::factory()->create(['name' => 'Fresh Sender', 'status' => 'new']);

    Livewire::test(InquiryIndex::class)
        ->call('markStatus', $inquiry->id, 'reviewed')
        ->assertDispatched('toast-show', fn (string $event, array $params): bool => $params['slots']['text'] === 'Inquiry from Fresh Sender marked reviewed.'
            && $params['dataset']['variant'] === 'success');

    expect($inquiry->fresh()->status)->toBe('reviewed');
});

test('unused starter kit views are gone', function (string $view) {
    expect(view()->exists($view))->toBeFalse();
})->with([
    'layouts.app.header',
    'layouts.auth.card',
    'layouts.auth.split',
    'dashboard',
    'welcome',
    'components.placeholder-pattern',
    'components.app-logo-icon',
    'flux.icon.book-open-text',
    'flux.icon.folder-git-2',
    'flux.icon.layout-grid',
    'flux.navlist.group',
]);

test('the back office is named for the portfolio by default', function () {
    expect(file_get_contents(base_path('.env.example')))->toContain('APP_NAME="Taylor Portfolio"')
        ->and(file_get_contents(config_path('app.php')))->toContain("'name' => env('APP_NAME', 'Taylor Portfolio'),");
});

test('the hero kicker has its own row above the title and emphasis', function () {
    $response = $this->get(route('admin.settings.edit'))->assertSuccessful();

    expect(backOfficeXPath($response, '//div[contains(@class, "md:grid-cols-2")][.//input[@*[name()="wire:model.live.debounce.300ms"]="hero_title"]][.//input[@*[name()="wire:model.live.debounce.300ms"]="hero_emphasis"]]'))->toHaveCount(1)
        ->and(backOfficeXPath($response, '//div[contains(@class, "md:grid-cols-2")]//input[@*[name()="wire:model.live.debounce.300ms"]="hero_kicker"]'))->toHaveCount(0)
        ->and(backOfficeXPath($response, '//input[@*[name()="wire:model.live.debounce.300ms"]="hero_kicker"]'))->toHaveCount(1);
});

test('the project status component shows draft and featured states', function () {
    $draft = Project::factory()->unpublished()->make();
    $featured = Project::factory()->featured()->make();

    $this->blade('<x-admin.project-status :project="$project" />', ['project' => $draft])
        ->assertSee('Draft')
        ->assertDontSee('Published')
        ->assertDontSee('Featured');

    $this->blade('<x-admin.project-status :project="$project" />', ['project' => $featured])
        ->assertSee('Published')
        ->assertSee('Featured');
});

test('empty project and skill lists invite the first record', function () {
    Project::query()->delete();
    Skill::query()->delete();

    Livewire::test(ProjectIndex::class)
        ->assertSee('No projects yet.')
        ->assertSeeHtml('href="'.route('admin.projects.create').'"');

    Livewire::test(SkillIndex::class)
        ->assertSee('No skills yet.')
        ->assertSeeHtml('href="'.route('admin.skills.create').'"');
});

test('the skill list names the skill in its delete confirmation and keeps the accent value for screen readers on phones', function () {
    Skill::factory()->create(['name' => 'Pest Testing', 'accent_color' => '#00eeff', 'is_featured' => true]);

    Livewire::test(SkillIndex::class)
        ->assertSee('Delete Pest Testing?')
        ->assertSeeHtml('<span class="max-sm:sr-only">#00eeff</span>')
        ->assertSeeHtml('max-sm:w-full max-sm:max-w-0');
});

test('page header save buttons outside their form are disabled while saving', function (string $routeName, string $formId) {
    $response = $this->get(route($routeName))->assertSuccessful();
    $button = backOfficeXPath($response, '//header//button[@form="'.$formId.'"]')->item(0);

    expect($button)->not->toBeNull()
        ->and($button->getAttribute('wire:loading.attr'))->toBe('disabled')
        ->and($button->getAttribute('wire:target'))->toContain('save')
        ->and(backOfficeXPath($response, '//form[@id="'.$formId.'"]')->item(0)->getAttribute('class'))->toContain('grid-cols-1');
})->with([
    'project form' => ['admin.projects.create', 'project-form'],
    'skill form' => ['admin.skills.create', 'skill-form'],
    'portfolio settings' => ['admin.settings.edit', 'portfolio-settings-form'],
]);

test('the project form explains the publish date and describes each mode', function () {
    $project = Project::factory()->create();

    $this->get(route('admin.projects.create'))
        ->assertSuccessful()
        ->assertSee('It stays a draft until you publish it.')
        ->assertSee('A future date keeps the project hidden until then.');

    $this->get(route('admin.projects.edit', $project))
        ->assertSuccessful()
        ->assertSee('Change what visitors see on the work index and the project page.');
});

test('the project form keeps the readme flyout beside its trigger and confirms image removal', function () {
    $project = Project::factory()->create(['featured_image_path' => 'portfolio/projects/example.jpg']);
    $project->forceFill([
        'github_repository' => 'giantsoup/example',
        'github_synced_at' => now(),
        'github_readme' => "# Example\n\nA readme.",
    ])->save();

    $response = $this->get(route('admin.projects.edit', $project))->assertSuccessful();

    expect(backOfficeXPath($response, '//div[@data-flux-modal-trigger][.//button[normalize-space()="View README"]]/following-sibling::*[@data-flux-modal]'))->toHaveCount(1);

    expect(backOfficeXPath($response, '//dialog[contains(., "Remove the featured image?")]//button[@*[name()="wire:click"]="removeFeaturedImage"]'))->toHaveCount(1);
});

test('the portfolio settings page describes its content in plain language', function () {
    $this->get(route('admin.settings.edit'))
        ->assertSuccessful()
        ->assertSee('Edit the cover headline, profile facts and social links shown across the public site.')
        ->assertDontSee('singleton');
});

test('new inquiries are marked with a signal edge instead of a fully tinted border', function () {
    Inquiry::factory()->create(['status' => 'new']);

    Livewire::test(InquiryIndex::class)
        ->assertSeeHtml('absolute inset-y-0 start-0 w-1 bg-accent')
        ->assertDontSeeHtml('border-accent/50');
});

test('the inquiry empty states say what to do next', function () {
    Livewire::test(InquiryIndex::class)
        ->assertSee('No inquiries yet. Messages from the contact form will show up here.')
        ->assertDontSee('Show all inquiries');

    Inquiry::factory()->create(['status' => 'new']);

    Livewire::test(InquiryIndex::class)
        ->set('status', 'archived')
        ->assertSee('No inquiries found.')
        ->assertSee('Show all inquiries')
        ->set('status', '')
        ->assertDontSee('Show all inquiries');
});

test('account settings pages use the back office page header, tabs and panels', function (string $routeName, string $tab, string $panelHeading) {
    $response = $this->withSession(['auth.password_confirmed_at' => time()])
        ->get(route($routeName))
        ->assertSuccessful()
        ->assertSee('class="admin ', false)
        ->assertDontSee('stone-', false);

    expect(backOfficeXPath($response, '//h1'))->toHaveCount(1)
        ->and(trim(backOfficeXPath($response, '//h1')->item(0)->textContent))->toBe('Settings')
        ->and(trim(backOfficeXPath($response, '//nav[@aria-label="Settings"]//a[@aria-current="page"]')->item(0)->textContent))->toBe($tab)
        ->and(backOfficeXPath($response, '//nav[@aria-label="Settings"]//a'))->toHaveCount(3)
        ->and(backOfficeXPath($response, '//div[@data-flux-card]//h2[normalize-space()="'.$panelHeading.'"]'))->toHaveCount(1);
})->with([
    'profile' => ['profile.edit', 'Profile', 'Profile'],
    'security' => ['security.edit', 'Security', 'Update password'],
    'appearance' => ['appearance.edit', 'Appearance', 'Appearance'],
]);

test('the profile page separates account deletion into its own panel', function () {
    $response = $this->get(route('profile.edit'))
        ->assertSuccessful()
        ->assertSee('Save profile')
        ->assertSee('Delete your account?');

    expect(backOfficeXPath($response, '//div[@data-flux-card]//h2[normalize-space()="Delete account"]'))->toHaveCount(1);
});

test('the security page shows whether two factor authentication is on', function () {
    $this->withSession(['auth.password_confirmed_at' => time()])
        ->get(route('security.edit'))
        ->assertSuccessful()
        ->assertSeeInOrder(['Two-factor authentication', 'Off', 'Enable 2FA'])
        ->assertSee('Scan the QR code with your authenticator app, or enter the setup key by hand.');

    $this->actingAs(User::factory()->withTwoFactor()->create())
        ->withSession(['auth.password_confirmed_at' => time()])
        ->get(route('security.edit'))
        ->assertSuccessful()
        ->assertSeeInOrder(['Two-factor authentication', 'Enabled', 'Recovery codes', 'Disable 2FA'])
        ->assertSeeInOrder(['Regenerate recovery codes?', 'Disable two-factor authentication?'])
        ->assertDontSee('wire:confirm', false);
});
