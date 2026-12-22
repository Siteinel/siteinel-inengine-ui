<?php

use Illuminate\Foundation\Auth\User;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Route;
use InEngine\Modulus\ModuleRepository;
use Livewire\Livewire;
use Siteinel\Core\Stats\Outcome;
use Siteinel\GuardUi\GuardUiServiceProvider;
use Siteinel\GuardUi\Livewire\SiteinelDashboard;
use Siteinel\Laravel\Help;
use Siteinel\Laravel\Siteinel;

function person(string $role): User
{
    return (new User)->forceFill(['id' => 1, 'role' => $role]);
}

/** As on the first request after `modulus:enable`. */
function enableScreen(): void
{
    app(ModuleRepository::class)->enable('siteinel/guard');
    app(ModuleRepository::class)->enable('siteinel/guard-ui');
    (new GuardUiServiceProvider(app()))->register()->boot();
    Route::get('/login', fn () => 'login')->name('login');
    Route::getRoutes()->refreshNameLookups();
}

test('the screen is there only while the module is enabled, and only for admins', function () {
    $this->actingAs(person('admin'))->get('/siteinel')->assertNotFound();
    enableScreen();
    $this->get('/siteinel')->assertOk()->assertSee('AI visits')->assertSee('<title>Host</title>', false);
    $this->get('/siteinel/preview/captcha')->assertForbidden()->assertSee('siteinel_l0_token', false);
    $this->actingAs(person('editor'))->get('/siteinel')->assertForbidden();
    $this->get('/siteinel/preview/captcha')->assertForbidden()->assertDontSee('siteinel_l0_token', false);
    auth()->logout();
    $this->get('/siteinel')->assertRedirect('/login');
});

test('an action is refused when the visitor is not an admin any more', function () {
    enableScreen();
    $html = $this->actingAs(person('admin'))->get('/siteinel')->assertOk()->getContent();
    preg_match('/wire:snapshot="([^"]+)"/', $html, $match);
    $save = fn () => $this->withHeaders(['X-Livewire' => '1'])->postJson(Livewire::getUpdateUri(), ['components' => [['snapshot' => html_entity_decode($match[1], ENT_QUOTES), 'updates' => ['switches.decoys' => true], 'calls' => [['path' => '', 'method' => 'save', 'params' => []]]]]]);

    $this->actingAs(person('editor'));
    $save()->assertForbidden();
    expect(app(Siteinel::class)->settings()['decoys'])->toBeFalse();

    $this->actingAs(person('admin'));
    $save()->assertOk();
    app(Siteinel::class)->forgetStored();
    expect(app(Siteinel::class)->settings()['decoys'])->toBeTrue();
});

test('settings are saved, and unknown ones are left out', function () {
    enableScreen();
    Livewire::test(SiteinelDashboard::class)
        ->set('paths.ai_disallowed_paths', "/members/\nshop")->set('switches.block_confirmed', true)->set('switches.behavior_check', false)->set('switches.except', true)
        ->call('save')->assertSee('Settings saved.')->assertSet('paths.ai_disallowed_paths', "/members/\n/shop");

    $settings = app(Siteinel::class)->settings();
    expect($settings['ai_disallowed_paths'])->toBe(['/members/', '/shop'])->and($settings['block_confirmed'])->toBeTrue()->and($settings['behavior_check'])->toBeFalse()->and($settings)->not->toHaveKey('except');
});

test('connecting says what went wrong', function () {
    enableScreen();
    Http::fake(['*' => Http::response(['error' => 'handshake_failed', 'message' => 'This code has expired.'], 422)]);
    Livewire::test(SiteinelDashboard::class)->call('show', 'connection')->assertSee('Siteinel account')->set('code', 'no')->call('connect')->assertSee('not a setup code')
        ->set('code', 'BCDF-2345')->call('connect')->assertSee('This code has expired.')->assertDontSee('Reconnect');
});

test('every tab shows its part, and an unknown one the overview', function () {
    enableScreen();
    $screen = Livewire::test(SiteinelDashboard::class)->assertSee('Nobody in the last seven days.');
    $screen->call('show', 'protection')->assertSee('Block after five wrong captchas')->assertSee('Siteinel page for blocked visitors')->assertSee('/siteinel/preview/block', false);
    $screen->call('show', 'help')->assertSee('User-agent: GPTBot')->assertSee(Help::EMAIL)->assertSee('/appeal?site=example.com', false);
    $screen->call('show', 'nothing')->assertSet('tab', 'overview');
    $screen->set('tab', 'nothing')->assertSet('tab', 'overview');
});

test('an address that was blocked for wrong captchas can be reset', function () {
    enableScreen();
    $captchas = app(Siteinel::class)->failedCaptchas();
    foreach (range(1, 5) as $i) {
        $captchas->failed('8.8.8.8', '<b>Firefox</b>', '/login', now()->getTimestamp());
    }
    Livewire::test(SiteinelDashboard::class)->assertSee('8.8.8.8')->assertSee('<b>Firefox</b>')->assertSee('/login')
        ->call('resetAddress', 'nobody')->assertSee('not an IP address')->assertSee('/login')
        ->call('resetAddress', '8.8.8.8')->assertSee('can visit the site again')->assertDontSee('/login');
    expect($captchas->blockedUntil('8.8.8.8', now()->getTimestamp()))->toBeNull();
});

test('a host brings its own view, and may have the screen checked like any page', function () {
    config(['siteinel-guard-ui.view' => 'own', 'siteinel-guard-ui.layout_data' => ['title' => 'Mine'], 'siteinel-guard-ui.leave_alone' => false]);
    enableScreen();
    $this->actingAs(person('admin'))->get('/siteinel')->assertOk()->assertSee('own view: overview, protection, connection, help');
    expect(config('siteinel.except'))->not->toContain('siteinel');
});

test('the preview of a refusal is what visitors get', function () {
    enableScreen();
    $this->actingAs(person('admin'))->get('/siteinel/preview/block')->assertForbidden()->assertDontSee('protected against AI bots');
    config(['siteinel.settings' => ['blocked_page' => true]]);
    $this->actingAs(person('admin'))->get('/siteinel/preview/block')->assertForbidden()->assertSee('This site is protected against AI bots by')->assertSee('192.0.2.1');
});

test('countries can be chosen on every plan, and DB-IP is credited', function () {
    enableScreen();
    $site = app(Siteinel::class);
    Livewire::test(SiteinelDashboard::class)->call('show', 'protection')->assertSee('works without a CDN')->assertSee('https://db-ip.com', false)
        ->set('countries', ['DE'])->call('save');
    expect($site->settings()['blocked_countries'])->toBe(['DE']);

    $site->put(Siteinel::ACCOUNT, ['domain' => 'example.com', 'plan' => 'scout']);
    Livewire::test(SiteinelDashboard::class)->call('show', 'protection')->assertSee('Germany')->assertDontSee('works without a CDN')->set('countries', ['CN', 'XX'])->call('save')->assertSet('countries', ['CN']);
    $site->forgetStored();
    expect($site->settings()['blocked_countries'])->toBe(['CN']);
});

test('the owner sees what became of every request, and serves llms.txt', function () {
    enableScreen();
    app(Siteinel::class)->visits()->add(Outcome::BlockedAi);
    Livewire::test(SiteinelDashboard::class)
        ->assertSee('What became of every request')->assertSeeInOrder(['Blocked: AI bot by name', '<td>1</td><td>1</td><td>1</td>'], false)->assertSee('<svg role="img"', false)
        ->call('show', 'protection')->set('texts.llms_txt', '# Shop')->set('texts.mcp_path', 'mcp/site')->call('save')->assertSet('texts.mcp_path', '/mcp/site');
    expect(app(Siteinel::class)->settings()['llms_txt'])->toBe('# Shop');
});
