<?php

use League\CommonMark\Extension\Footnote\FootnoteExtension;
use League\CommonMark\Extension\GithubFlavoredMarkdownExtension;

it('can render markdown', function () {
    $markdown = <<<MD
        # My title

        This is a [link to our website](https://spatie.be)

        ```php
        echo 'Hello world';
        ```
        MD;

    $html = markdownRenderer()->toHtml($markdown);

    expect($html)->toMatchTextSnapshot();
});

it('can use extensions', function () {
    config()->set('markdown.extensions', [
        new GithubFlavoredMarkdownExtension(),
    ]);

    $markdown = <<<MD
        ~~Foo~~
       MD;

    $html = markdownRenderer()
        ->disableAnchors()
        ->toHtml($markdown);

    expect($html)->toMatchTextSnapshot();
});

it('can render footnotes using the footnote extension', function () {
    config()->set('markdown.extensions', [
        new FootnoteExtension(),
    ]);

    $markdown = <<<MD
        Here is a footnote reference.[^1]

        [^1]: Here is the footnote.
        MD;

    $html = markdownRenderer()
        ->disableAnchors()
        ->toHtml($markdown);

    expect($html)
        ->toContain('class="footnote-ref"')
        ->toContain('id="fn:1"')
        ->toContain('Here is the footnote.');
});

it('can disable highlighting', function () {
    $markdown = <<<MD
        # My title

        This is a [link to our website](https://spatie.be)

        ```php
        echo 'Hello world';
        ```
        MD;

    $html = markdownRenderer()
        ->disableHighlighting()
        ->toHtml($markdown);

    expect($html)->toMatchTextSnapshot();
});

it('can use an alternative highlighting theme', function () {
    $markdown = <<<MD
        # My title

        This is a [link to our website](https://spatie.be)

        ```php
        echo 'Hello world';
        ```
        MD;

    $html = markdownRenderer()
        ->highlightTheme('github-dark')
        ->toHtml($markdown);

    expect($html)->toMatchTextSnapshot();
});

it(
    'can use two highlighting themes',
    function () {
        $markdown = <<<MD
        # My title

        This is a [link to our website](https://spatie.be)

        ```php
        echo 'Hello world';
        ```
        MD;

        $html = markdownRenderer()
            ->highlightTheme([
                'dark' => 'github-dark',
                'light' => 'github-light',
            ])
            ->toHtml($markdown);

        expect($html)->toMatchTextSnapshot();
    }
);

it('can disable rendering anchors', function () {
    $markdown = <<<MD
        # My title
        MD;

    $html = markdownRenderer()
        ->disableAnchors()
        ->toHtml($markdown);

    expect($html)->toMatchTextSnapshot();
});

it('can enable rendering anchors as links', function () {
    $markdown = <<<MD
        # My title
        MD;

    $html = markdownRenderer()
        ->enableAnchorsAsLinks()
        ->toHtml($markdown);

    expect($html)->toMatchTextSnapshot();
});

it('keeps cached renderer variants separate when settings change', function (bool $highlightFirst, bool $linksFirst) {
    $markdown = "# Title\n\n```php\necho 'Hello world';\n```";
    $renderer = markdownRenderer();

    foreach ([$highlightFirst, ! $highlightFirst, $highlightFirst] as $highlightCode) {
        foreach ([$linksFirst, ! $linksFirst, $linksFirst] as $anchorLinks) {
            $renderer->highlightCode($highlightCode)->renderAnchorsAsLinks($anchorLinks);

            $html = $renderer->toHtml($markdown);

            expect(str_contains($html, 'shiki'))->toBe($highlightCode)
                ->and(str_contains($html, '<a href="#title"'))->toBe($anchorLinks);
        }
    }
})->with([false, true])->with([false, true]);

it('does not reuse output cached before rendering settings were added to the key', function () {
    $markdown = '# Title';
    $legacyOptions = json_encode([
        'theme' => 'github-light',
        'render_anchors' => true,
        'commonmark_options' => [],
    ]);
    $legacyKey = md5("markdown{$markdown}{$legacyOptions}");

    cache()->forever($legacyKey, 'Previously cached output');

    $html = markdownRenderer()->toHtml($markdown);

    expect($html)->toContain('<h1 id="title">Title</h1>')->not->toContain('Previously cached output')
        ->and(markdownRenderer()->toHtml($markdown))->toBe($html)
        ->and(cache()->get($legacyKey))->toBe('Previously cached output');
});
