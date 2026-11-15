<?php

use App\Models\User;
use Laravel\Fortify\Features;

test('the login page uses the portfolio branded back office layout', function () {
    $this->get(route('login'))
        ->assertSuccessful()
        ->assertSee('class="admin ', false)
        ->assertSee('aria-label="Taylor Portfolio, home"', false)
        ->assertSeeInOrder(['Back office', 'Log in to your account'])
        ->assertSee('Back to the site')
        ->assertSee(route('home'), false);
});

test('the two factor challenge offers a keyboard reachable switch to recovery codes', function () {
    $this->skipUnlessFortifyFeature(Features::twoFactorAuthentication());

    $user = User::factory()->withTwoFactor()->create();

    $this->post(route('login.store'), ['email' => $user->email, 'password' => 'password'])
        ->assertRedirect(route('two-factor.login'));

    $response = $this->get(route('two-factor.login'))
        ->assertSuccessful()
        ->assertSee('class="admin ', false)
        ->assertSeeInOrder(['Back office', 'Authentication code', 'Use a recovery code instead'])
        ->assertDontSee('or you can');

    $document = new DOMDocument;
    @$document->loadHTML($response->getContent());
    $xpath = new DOMXPath($document);

    expect($xpath->query('//button[@type="button"][contains(., "Use a recovery code instead")]'))->toHaveCount(1)
        ->and($xpath->query('//*[@data-flux-label][contains(., "Recovery code")]'))->toHaveCount(1)
        ->and($xpath->query('//input[@name="recovery_code"]'))->toHaveCount(1);
});

test('the verify email page has a heading and full width actions', function () {
    $this->actingAs(User::factory()->unverified()->create())
        ->get(route('verification.notice'))
        ->assertSuccessful()
        ->assertSeeInOrder(['Back office', 'Verify your email', 'Resend verification email', 'Log out'])
        ->assertDontSee('!dark:text-green-400', false);
});

test('the verify email page confirms a resent link', function () {
    $this->actingAs(User::factory()->unverified()->create())
        ->withSession(['status' => 'verification-link-sent'])
        ->get(route('verification.notice'))
        ->assertSuccessful()
        ->assertSee('A new verification link is on its way to your email address.');
});

test('the confirm password page names its action', function () {
    $this->actingAs(User::factory()->create())
        ->get(route('password.confirm'))
        ->assertSuccessful()
        ->assertSeeInOrder(['Back office', 'Confirm password', 'Enter your password again to continue to this secure area.']);
});
