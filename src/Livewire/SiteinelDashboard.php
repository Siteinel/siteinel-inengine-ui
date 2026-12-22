<?php

namespace Siteinel\GuardUi\Livewire;

use Illuminate\Contracts\View\View;
use Illuminate\Support\Carbon;
use InvalidArgumentException;
use Livewire\Attributes\Url;
use Livewire\Component;
use Siteinel\Core\Api\ApiException;
use Siteinel\Core\Country\Countries;
use Siteinel\Laravel\Help;
use Siteinel\Laravel\Preview;
use Siteinel\Laravel\SettingText;
use Siteinel\Laravel\Siteinel;
use Siteinel\Laravel\StatusReport;
use Siteinel\Laravel\Sync;
use Siteinel\Laravel\VisitReport;

/** The whole settings screen. A host with its own design sets config siteinel-guard-ui.view; the README lists what that view gets. */
class SiteinelDashboard extends Component
{
    #[Url]
    public string $tab = 'overview';

    /** @var array<string, string> Rules, one per line. */
    public array $paths = [];

    /** @var array<string, string> Text of the owner: llms.txt and the path of the MCP server. */
    public array $texts = [];

    /** @var array<string, bool> */
    public array $switches = [];

    /** @var list<string> ISO codes. */
    public array $countries = [];

    public string $code = '';

    public ?string $done = null;

    public ?string $error = null;

    public function mount(Siteinel $site): void
    {
        $this->fillSettings($site);
    }

    /** @return array<string, string> Tab => its name. */
    public static function tabs(): array
    {
        return ['overview' => __('Overview'), 'protection' => __('Protection'), 'connection' => __('Connection'), 'help' => __('Help')];
    }

    public function show(string $tab): void
    {
        $this->tab = isset(self::tabs()[$tab]) ? $tab : 'overview';
        $this->say();
    }

    public function save(Siteinel $site): void
    {
        $this->validate(['paths.*' => 'nullable|string|max:20000', 'texts.*' => 'nullable|string|max:20000', 'switches.*' => 'boolean', 'countries' => 'array', 'countries.*' => 'string|size:2']);
        // The browser sends these arrays, so only settings that exist are taken from them.
        $site->saveSettings(array_intersect_key($this->paths, SettingText::paths()) + array_intersect_key($this->texts, SettingText::texts()) + array_intersect_key($this->switches, SettingText::switches()) + ['blocked_countries' => $this->countries]);
        $this->fillSettings($site);
        $this->say(__('Settings saved.'));
    }

    /** Treat an address like any other again, when it belongs to a person who is bad at captchas. */
    public function resetAddress(string $ip, Siteinel $site): void
    {
        try {
            $site->resetAddress($ip, Carbon::now()->getTimestamp());
            $this->say(__(':ip can visit the site again. The next wrong captchas count from zero.', ['ip' => $ip]));
        } catch (InvalidArgumentException) {
            $this->say(error: __('That is not an IP address.'));
        }
    }

    public function connect(Sync $sync): void
    {
        $code = Sync::setupCode($this->code);
        if ($code === null) {
            $this->say(error: __('That is not a setup code. It looks like BCDF-2345.'));

            return;
        }
        $this->attempt(fn () => $sync->connect($code), __('Connected to Siteinel.'));
        $this->code = '';
    }

    public function disconnect(Sync $sync): void
    {
        $sync->disconnect();
        $this->say(__('Disconnected. The list that comes with the package is in use.'));
    }

    public function refresh(Sync $sync): void
    {
        $sync->refreshAccount() && $sync->pullList(true) !== 'error'
            ? $this->say(__('Account and list are up to date.'))
            : $this->say(error: __('Could not reach Siteinel. Protection goes on with the list this site has.'));
    }

    public function testPush(Sync $sync): void
    {
        $this->attempt(fn () => $sync->testPush(), __('Asked Siteinel for a test push. "Last push" shows when it arrives.'));
    }

    public function render(Siteinel $site, StatusReport $report, Help $help, VisitReport $visits): View
    {
        $tabs = self::tabs();
        $this->tab = isset($tabs[$this->tab]) ? $this->tab : 'overview';
        /** @var view-string $name */
        $name = config('siteinel-guard-ui.view') ?? 'siteinel-guard-ui::livewire.dashboard';
        $view = view($name, [
            'tabs' => $tabs,
            'rows' => $report->rows(),
            'attention' => $report->attention(request()),
            'activity' => [7 => $site->activity()->totals(7), 30 => $site->activity()->totals(30)],
            'days' => $site->activity()->days(30),
            'visits' => config('siteinel.count_visits', true) ? $visits->periods() : [],
            'outcomes' => VisitReport::names(),
            'kinds' => ['blocked' => __('Blocked'), 'challenged' => __('Got a captcha'), 'suspected' => __('Suspected')],
            'blocks' => array_map(static fn (array $block): array => ['at' => Carbon::createFromTimestamp($block['at']), 'until' => Carbon::createFromTimestamp($block['until'])] + $block, $site->failedCaptchas()->recent(Carbon::now()->getTimestamp())),
            'connected' => $site->connected(),
            'paid' => $site->plan()->hasAppChallenge(),
            'domain' => $site->domain(),
            'only' => $site->only(),
            'pathTexts' => SettingText::paths(),
            'textTexts' => SettingText::texts(),
            'switchTexts' => SettingText::switches(),
            'countryText' => SettingText::countries(),
            'countryNames' => Countries::names(app()->getLocale()),
            'hasCountryFile' => $site->plan()->hasCountryFile(),
            'robotsLines' => $site->missingRobotsLines(),
            'previews' => array_combine(Preview::KINDS, array_map(static fn (string $kind): string => route(config('siteinel-guard-ui.route.as').'preview', $kind), Preview::KINDS)),
            'help' => $help->parts(),
        ]);
        $layout = config('siteinel-guard-ui.layout');

        return is_string($layout) ? $view->layout($layout, (array) config('siteinel-guard-ui.layout_data', []) + ['title' => 'Siteinel']) : $view;
    }

    private function fillSettings(Siteinel $site): void
    {
        $settings = $site->settings();
        $this->countries = $settings['blocked_countries'];
        foreach (array_keys(SettingText::paths()) as $name) {
            $this->paths[$name] = implode("\n", $settings[$name]);
        }
        foreach (array_keys(SettingText::texts()) as $name) {
            $this->texts[$name] = $settings[$name];
        }
        foreach (array_keys(SettingText::switches()) as $name) {
            $this->switches[$name] = $settings[$name];
        }
    }

    /** @param  callable(): mixed  $call */
    private function attempt(callable $call, string $done): void
    {
        try {
            $call();
            $this->say($done);
        } catch (ApiException $e) {
            $this->say(error: $e->isUnreachable() ? __('Could not reach Siteinel. Please try again in a moment.') : $e->getMessage());
        }
    }

    private function say(?string $done = null, ?string $error = null): void
    {
        $this->done = $done;
        $this->error = $error;
    }
}
