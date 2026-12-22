# Siteinel settings screen for InEngine (beta)

[![Tests](https://github.com/Siteinel/siteinel-inengine-ui/actions/workflows/tests.yml/badge.svg?branch=main)](https://github.com/Siteinel/siteinel-inengine-ui/actions/workflows/tests.yml)
[![Release](https://img.shields.io/github/v/release/Siteinel/siteinel-inengine-ui?include_prereleases)](https://github.com/Siteinel/siteinel-inengine-ui/releases)
[![License: GPL v2 or later](https://img.shields.io/badge/license-GPL--2.0--or--later-blue.svg)](LICENSE.txt)

An admin screen for [siteinel/guard](https://github.com/Siteinel/siteinel-inengine), built with Livewire. It has four tabs: overview (what needs attention, status, AI visits, addresses blocked after five wrong captchas), protection (all settings, previews), connection (your Siteinel account) and help (robots.txt, llms.txt, sitemap, support, appeals).

## Install

```bash
composer require siteinel/guard-ui:^0.1@beta siteinel/guard:^0.1@beta siteinel/laravel:^0.1@beta inengine/modulus:^0.1@beta
php artisan modulus:enable siteinel/guard
php artisan modulus:enable siteinel/guard-ui
```

With cached routes, run `php artisan route:cache` again after enabling.

The screen is at `/siteinel`, for signed-in users with the role `admin`. Your app needs a route named `login`, which `inengine/user-ui` brings, and the middleware alias `role`, which you register in `bootstrap/app.php` as `Spatie\Permission\Middleware\RoleMiddleware`. Without them the screen answers with an error. Path, middleware, view and layout are in `config/siteinel-guard-ui.php` (`php artisan vendor:publish --tag=siteinel-guard-ui-config`).

## Your own design

The standard view is plain markup. Point `view` at a view of your own, and `layout` at your layout, which gets `title` and what you put into `layout_data`. Your view must have one root element.

| In the view | What it is |
| --- | --- |
| `$tab`, `$tabs` | Open tab, and key => name of `overview`, `protection`, `connection`, `help` |
| `$done`, `$error` | What the last action did |
| `$attention` | List of sentences, empty when all is well |
| `$rows` | Status: label => value |
| `$activity`, `$kinds` | `[7 => [kind => count], 30 => …]`, and kind => name |
| `$days` | The last 30 days: `Y-m-d` => [kind => count] |
| `$blocks` | List of `ip`, `address`, `agent`, `path`, `at`, `until` (Carbon) and `active` |
| `$pathTexts`, `$switchTexts` | Settings: name => `label` and `help`. Bind `paths.{name}` (text) and `switches.{name}` (checkbox) |
| `$visits`, `$outcomes` | All requests: name of the period => `total` and `counts` by outcome, and outcome => name. Empty when `count_visits` is off |
| `$textTexts` | Texts of the owner: setting => `label`, `help`, `lines`. Bind `texts.{name}` |
| `$countryText`, `$countryNames`, `$hasCountryFile` | Blocking countries: texts (`label`, `help`, `without_file`, `credit`, `credit_url`), code => name, and whether the plan has the country file. Without it, show `without_file` too. Bind `countries` (checkboxes). Show the credit as a link: the license of DB-IP asks for it |
| `$only` | Paths that are checked, empty for all |
| `$robotsLines` | Lines missing from robots.txt, or an empty string |
| `$previews` | `captcha` and `block` => address |
| `$connected`, `$paid`, `$domain` | The account. Bind `code` for a setup code |
| `$help` | Parts with `id`, `title`, `text`, `steps`, `copies` (`label`, `text`) and `links` (`label`, `url`) |

Actions: `show(tab)`, `save`, `resetAddress(ip)`, `connect`, `disconnect`, `refresh`, `testPush`.

## Support

- Help with your site or account: [help@siteinel.app](mailto:help@siteinel.app)
- A bug or an idea: [open an issue](https://github.com/Siteinel/siteinel-inengine-ui/issues). Leave out IP addresses, keys and setup codes.
- **A security problem, or a way past the protection:** please [report it privately](https://github.com/Siteinel/siteinel-inengine-ui/security/advisories/new), or write to [help@siteinel.app](mailto:help@siteinel.app) with "Security" in the subject.

## Contribute

Make a `bug/…` or `feature/…` branch from **`dev`** in your fork, and open a pull request into `dev`. Setup and rules: [CONTRIBUTING.md](.github/CONTRIBUTING.md).

## License

[GPL-2.0-or-later](LICENSE.txt). A service by [Excellent InGenuity LLC](https://excellentingenuity.com).
