<?php

namespace Spatie\LaravelMarkdown\Tests;

use Carbon\Carbon;
use League\CommonMark\Extension\GithubFlavoredMarkdownExtension;

it('the component can render markdown', function () {
    $renderedView = (string)$this->blade(
        <<<BLADE
        <x-markdown>
        # My title

        This is a [link to our website](https://spatie.be)

        ```php
        echo 'Hello world';
        ```
        </x-markdown>
        BLADE
    );

    expect($renderedView)->toMatchTextSnapshot();
});

it('the component can use extensions', function () {
    config()->set('markdown.extensions', [
        new GithubFlavoredMarkdownExtension(),
    ]);

    $markdown = <<<BLADE
        <x-markdown>
        ~~Foo~~
        </x-markdown>
       BLADE;

    $renderedView = (string)$this->blade($markdown);

    expect($renderedView)->toMatchTextSnapshot();
});

it('the component can use a custom theme', function () {
    $renderedView = (string)$this->blade(
        <<<BLADE
        <x-markdown theme="github-dark">
        ```php
        echo 'Hello world';
        ```
        </x-markdown>
        BLADE
    );

    expect($renderedView)->toMatchTextSnapshot();
});

it('the default theme can be set in the config file', function () {
    config()->set('markdown.code_highlighting.theme', 'github-dark');

    $renderedView = (string)$this->blade(
        <<<BLADE
        <x-markdown>
        ```php
        echo 'Hello world';
        ```
        </x-markdown>
        BLADE
    );

    expect($renderedView)->toMatchTextSnapshot();
});

it('the component can disable highlighting code', function () {
    config()->set('markdown.code_highlighting.enabled', false);

    $renderedView = (string)$this->blade(
        <<<BLADE
        <x-markdown :highlight-code="false">
        ```php
        echo 'Hello world';
        ```
        </x-markdown>
        BLADE
    );

    expect($renderedView)->toMatchTextSnapshot();
});

it('the highlighting can be disabled in the config file', function () {
    $renderedView = (string)$this->blade(
        <<<BLADE
        <x-markdown :highlight-code="false">
        ```php
        echo 'Hello world';
        ```
        </x-markdown>
        BLADE
    );

    expect($renderedView)->toMatchTextSnapshot();
});

it('the component can render anchors as links', function () {
    $renderedView = (string)$this->blade(
        <<<BLADE
        <x-markdown :anchors-links="true">
        # Title
        </x-markdown>
        BLADE
    );

    expect($renderedView)->toMatchTextSnapshot();
});

it('the component can disable rendering anchors', function () {
    $renderedView = (string)$this->blade(
        <<<BLADE
        <x-markdown :anchors="false">
        # Title
        </x-markdown>
        BLADE
    );

    expect($renderedView)->toMatchTextSnapshot();
});

it('the component can cache results', function () {
    $cacheKey = 'fbcbd052c874c64d3d78f4d4fba48f23';

    $markdown = <<<BLADE
        <x-markdown>
        ```php
        echo 'Hello world';
        ```
        </x-markdown>
       BLADE;

    expect(cache()->get($cacheKey))->toBeNull();

    (string)$this->blade($markdown);

    expect(cache()->get($cacheKey))->not->toBeNull();
});

it('caches results separately per code highlighting setting', function () {
    $markdown = <<<BLADE
        ```php
        echo 'Hello world';
        ```
        BLADE;

    $plain = (string) $this->blade("<x-markdown :highlight-code=\"false\">\n{$markdown}\n</x-markdown>");
    $highlighted = (string) $this->blade("<x-markdown>\n{$markdown}\n</x-markdown>");

    expect($plain)->not->toContain('shiki')
        ->and($highlighted)->toContain('shiki');
});

it('caches results separately per anchor rendering', function () {
    $plainAnchors = (string) $this->blade('<x-markdown># Title</x-markdown>');
    $linkAnchors = (string) $this->blade('<x-markdown :anchors-links="true"># Title</x-markdown>');

    expect($plainAnchors)->not->toContain('<a href="#title"')
        ->and($linkAnchors)->toContain('<a href="#title"');
});

it('the component will cache results for the specified duration', function () {

    $duration = 60;

    config()->set('markdown.cache_duration', $duration);

    $cacheKey = 'fbcbd052c874c64d3d78f4d4fba48f23';

    $markdown = <<<BLADE
        <x-markdown>
        ```php
        echo 'Hello world';
        ```
        </x-markdown>
       BLADE;

    expect(cache()->get($cacheKey))->toBeNull();
    expect(config('markdown.cache_duration'))->toBe($duration);

    (string)$this->blade($markdown);

    expect(cache()->get($cacheKey))->not->toBeNull();

    Carbon::setTestNow(now()->addSeconds($duration)->addSecond());

    expect(cache()->get($cacheKey))->toBeNull();

});


it('caching can be disabled', function () {
    config()->set('markdown.cache_store', false);

    $cacheKey = 'fbcbd052c874c64d3d78f4d4fba48f23';

    $markdown = <<<BLADE
        <x-markdown>
        ```php
        echo 'Hello world';
        ```
        </x-markdown>
       BLADE;

    expect(cache()->get($cacheKey))->toBeNull();

    (string)$this->blade($markdown);

    expect(cache()->get($cacheKey))->toBeNull();
});

it('attributes will be added to the wrapper div', function () {
    $markdown = <<<BLADE
        <x-markdown extraAttribute="extraValue">
        # Title
        </x-markdown>
       BLADE;

    $renderedView = (string)$this->blade($markdown);

    expect($renderedView)->toMatchTextSnapshot();
});
