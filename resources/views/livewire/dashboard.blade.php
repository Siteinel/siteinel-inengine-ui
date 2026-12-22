{{-- Plain markup. A host with its own design sets config siteinel-guard-ui.view. --}}
<div class="siteinel">
    <h1>Siteinel</h1>
    <nav aria-label="Siteinel">
        @foreach ($tabs as $name => $label)
            <button type="button" wire:click="show('{{ $name }}')" @if ($tab === $name) aria-current="page" @endif>{{ $label }}</button>
        @endforeach
    </nav>

    <div aria-live="polite">
        @if ($done) <p>{{ $done }}</p> @endif
        @if ($error) <p><strong>{{ $error }}</strong></p> @endif
        @foreach ($errors->all() as $message) <p><strong>{{ $message }}</strong></p> @endforeach
    </div>

    @if ($tab === 'overview')
        @if ($attention !== [])
            <section aria-labelledby="siteinel-attention">
                <h2 id="siteinel-attention">{{ __('Needs attention') }}</h2>
                <ul>@foreach ($attention as $text) <li>{{ $text }}</li> @endforeach</ul>
            </section>
        @endif
        <section aria-labelledby="siteinel-status">
            <h2 id="siteinel-status">{{ __('Status') }}</h2>
            <dl>@foreach ($rows as $label => $value) <dt>{{ $label }}</dt><dd>{{ $value }}</dd> @endforeach</dl>
        </section>
        <section aria-labelledby="siteinel-visits">
            <h2 id="siteinel-visits">{{ __('AI visits') }}</h2>
            <table>
                <tr><td></td>@foreach ($activity as $period => $counts)<th scope="col">{{ __(':days days', ['days' => $period]) }}</th>@endforeach<th scope="col">{{ __('Per day') }}</th></tr>
                @foreach ($kinds as $kind => $label)
                    <tr><th scope="row">{{ $label }}</th>@foreach ($activity as $counts)<td>{{ number_format($counts[$kind]) }}</td>@endforeach<td>{{ \Siteinel\Laravel\VisitReport::bars(array_column($days, $kind), $label.', '.__('Per day')) }}</td></tr>
                @endforeach
            </table>
        </section>
        @if ($visits !== [])
            <section aria-labelledby="siteinel-all-visits">
                <h2 id="siteinel-all-visits">{{ __('What became of every request') }}</h2>
                <p>{{ __('Each request is counted once, so the numbers add up to the total.') }}</p>
                <table>
                    <tr><td></td>@foreach ($visits as $period => $data)<th scope="col">{{ $period }}</th>@endforeach</tr>
                    @foreach ($outcomes as $outcome => $label)
                        <tr><th scope="row">{{ $label }}</th>@foreach ($visits as $data)<td>{{ number_format($data['counts'][$outcome]) }}</td>@endforeach</tr>
                    @endforeach
                    <tr><th scope="row">{{ __('All requests') }}</th>@foreach ($visits as $data)<td><strong>{{ number_format($data['total']) }}</strong></td>@endforeach</tr>
                </table>
            </section>
        @endif
        <section aria-labelledby="siteinel-blocks">
            <h2 id="siteinel-blocks">{{ __('Blocked after five wrong captchas') }}</h2>
            @if ($blocks === [])
                <p>{{ __('Nobody in the last seven days.') }}</p>
            @else
                <p>{{ __('Is it a person who is bad at captchas? Reset the address, and it is treated like any other again.') }}</p>
                <div style="overflow-x:auto">
                    <table>
                        <tr><th scope="col">{{ __('IP address') }}</th><th scope="col">{{ __('User agent') }}</th><th scope="col">{{ __('Page') }}</th><th scope="col">{{ __('Until') }}</th><td></td></tr>
                        @foreach ($blocks as $block)
                            <tr wire:key="block-{{ $block['address'] }}">
                                <th scope="row">{{ $block['ip'] }}</th>
                                <td>{{ $block['agent'] }}</td>
                                <td>{{ $block['path'] }}</td>
                                <td><time datetime="{{ $block['until']->toIso8601String() }}">{{ $block['until']->isoFormat('lll') }}</time> @unless ($block['active']) ({{ __('over') }}) @endunless</td>
                                <td>@if ($block['active'])<button type="button" wire:click="resetAddress(@js($block['ip']))" wire:loading.attr="disabled">{{ __('Reset') }}</button>@endif</td>
                            </tr>
                        @endforeach
                    </table>
                </div>
            @endif
        </section>
    @elseif ($tab === 'protection')
        <section aria-labelledby="siteinel-protection">
            <h2 id="siteinel-protection">{{ __('Protection') }}</h2>
            @if ($only !== []) <p>{{ __('Only these paths are checked (config/siteinel.php): :paths', ['paths' => implode(', ', $only)]) }}</p> @endif
            <form wire:submit="save">
                @foreach ($pathTexts as $name => $text)
                    <div>
                        <label for="siteinel-{{ $name }}">{{ $text['label'] }}</label>
                        <p id="siteinel-{{ $name }}-help">{{ $text['help'] }}</p>
                        <textarea id="siteinel-{{ $name }}" wire:model="paths.{{ $name }}" rows="4" cols="50" spellcheck="false" aria-describedby="siteinel-{{ $name }}-help"></textarea>
                    </div>
                @endforeach
                @foreach ($textTexts as $name => $text)
                    <div>
                        <label for="siteinel-{{ $name }}">{{ $text['label'] }}</label>
                        <p id="siteinel-{{ $name }}-help">{{ $text['help'] }}</p>
                        @if ($text['lines'] === 1)
                            <input type="text" id="siteinel-{{ $name }}" wire:model="texts.{{ $name }}" spellcheck="false" aria-describedby="siteinel-{{ $name }}-help">
                        @else
                            <textarea id="siteinel-{{ $name }}" wire:model="texts.{{ $name }}" rows="{{ $text['lines'] }}" cols="50" aria-describedby="siteinel-{{ $name }}-help"></textarea>
                        @endif
                    </div>
                @endforeach
                @foreach ($switchTexts as $name => $text)
                    <div>
                        <input type="checkbox" id="siteinel-{{ $name }}" wire:model="switches.{{ $name }}" aria-describedby="siteinel-{{ $name }}-help">
                        <label for="siteinel-{{ $name }}">{{ $text['label'] }}</label>
                        <p id="siteinel-{{ $name }}-help">{{ $text['help'] }}</p>
                    </div>
                @endforeach
                <fieldset>
                    <legend>{{ $countryText['label'] }}</legend>
                    <p>{{ $countryText['help'] }} @unless ($hasCountryFile) {{ $countryText['without_file'] }} @endunless</p>
                    <div style="max-height: 16rem; overflow: auto; columns: 13rem" tabindex="0" role="group" aria-label="{{ $countryText['label'] }}">
                        @foreach ($countryNames as $country => $name)
                            <label style="display: block"><input type="checkbox" wire:model="countries" value="{{ $country }}"> {{ $name }}</label>
                        @endforeach
                    </div>
                    <p><a href="{{ $countryText['credit_url'] }}" target="_blank" rel="noopener">{{ $countryText['credit'] }}</a></p>
                </fieldset>
                <button wire:loading.attr="disabled">{{ __('Save settings') }}</button>
            </form>
            @if ($robotsLines !== '')
                <p>{{ __('Add these lines to public/robots.txt, so that well-behaved crawlers stay away from the decoys:') }}</p>
                <pre>{{ $robotsLines }}</pre>
            @endif
        </section>
        <section aria-labelledby="siteinel-preview">
            <h2 id="siteinel-preview">{{ __('See what a suspected visitor sees') }}</h2>
            <p>{{ __('Nothing is recorded, and your own access does not change.') }}</p>
            <p>
                <a href="{{ $previews['captcha'] }}" target="_blank" rel="noopener">{{ __('Captcha (opens in a new tab)') }}</a>
                <a href="{{ $previews['block'] }}" target="_blank" rel="noopener">{{ __('403 Forbidden (opens in a new tab)') }}</a>
            </p>
        </section>
    @elseif ($tab === 'connection')
        <section aria-labelledby="siteinel-account">
            <h2 id="siteinel-account">{{ __('Siteinel account') }}</h2>
            <form wire:submit="connect">
                <label for="siteinel-code">{{ $connected ? __('New setup code') : __('Setup code') }}</label>
                <p id="siteinel-code-help">{{ __('From your Siteinel account, under Domains, for :domain. Such as BCDF-2345.', ['domain' => $domain]) }} @unless ($connected){{ __('Siteinel works without an account, with the list that comes with the package.') }}@endunless</p>
                <input type="text" id="siteinel-code" wire:model="code" autocomplete="off" required aria-describedby="siteinel-code-help">
                <button wire:loading.attr="disabled">{{ $connected ? __('Reconnect') : __('Connect') }}</button>
            </form>
            @if ($connected)
                <p>
                    <button type="button" wire:click="refresh" wire:loading.attr="disabled">{{ __('Update now') }}</button>
                    @if ($paid) <button type="button" wire:click="testPush" wire:loading.attr="disabled">{{ __('Send a test push') }}</button> @endif
                    <button type="button" wire:click="disconnect" wire:confirm="{{ __('Disconnect this site from your Siteinel account?') }}">{{ __('Disconnect') }}</button>
                </p>
            @endif
        </section>
    @else
        @foreach ($help as $part)
            <section aria-labelledby="siteinel-help-{{ $part['id'] }}">
                <h2 id="siteinel-help-{{ $part['id'] }}">{{ $part['title'] }}</h2>
                @foreach ($part['text'] as $text) <p>{{ $text }}</p> @endforeach
                @if ($part['steps'] !== []) <ol>@foreach ($part['steps'] as $step) <li>{{ $step }}</li> @endforeach</ol> @endif
                @foreach ($part['copies'] as $copy)
                    <div x-data="{ copied: false }">
                        <p id="siteinel-copy-{{ $part['id'] }}-{{ $loop->index }}">{{ $copy['label'] }}</p>
                        <pre x-ref="text" tabindex="0" role="region" aria-labelledby="siteinel-copy-{{ $part['id'] }}-{{ $loop->index }}" style="overflow:auto;max-height:20rem;white-space:pre-wrap">{{ $copy['text'] }}</pre>
                        <button type="button" aria-describedby="siteinel-copy-{{ $part['id'] }}-{{ $loop->index }}" x-on:click="navigator.clipboard.writeText($refs.text.textContent).then(() => { copied = true; setTimeout(() => copied = false, 2000) })">{{ __('Copy') }}</button>
                        <span role="status" x-text="copied ? @js(__('Copied')) : ''"></span>
                    </div>
                @endforeach
                @if ($part['links'] !== [])
                    <ul>@foreach ($part['links'] as $link) <li><a href="{{ $link['url'] }}" @unless (str_starts_with($link['url'], 'mailto:')) target="_blank" rel="noopener" @endunless>{{ $link['label'] }}</a></li> @endforeach</ul>
                @endif
            </section>
        @endforeach
    @endif
</div>
