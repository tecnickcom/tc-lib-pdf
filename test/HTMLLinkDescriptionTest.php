<?php

/**
 * HTMLLinkDescriptionTest.php
 *
 * @since       2002-08-03
 * @category    Library
 * @package     Pdf
 * @author      Nicola Asuni <info@tecnick.com>
 * @copyright   2002-2026 Nicola Asuni - Tecnick.com LTD
 * @license     https://www.gnu.org/copyleft/lesser.html GNU-LGPL v3 (see LICENSE)
 * @link        https://github.com/tecnickcom/tc-lib-pdf
 *
 * This file is part of tc-lib-pdf software library.
 */

namespace Test;

use Com\Tecnick\Pdf\Tcpdf;

/**
 * The /Contents of a link annotation is the accessible name of the link.
 *
 * @since       2026-12-03
 * @category    Library
 * @package     Pdf
 * @author      Nicola Asuni <info@tecnick.com>
 * @copyright   2002-2026 Nicola Asuni - Tecnick.com LTD
 * @license     https://www.gnu.org/copyleft/lesser.html GNU-LGPL v3 (see LICENSE)
 * @link        https://github.com/tecnickcom/tc-lib-pdf
 */
class HTMLLinkDescriptionTest extends TestUtil
{
    /**
     * Return a document with one page and its font selected.
     *
     * @throws \Throwable
     */
    private function getDocument(string $mode): Tcpdf
    {
        self::setUpFontsPath();
        $pdf = new Tcpdf('mm', true, false, false, $mode);
        $pdf->setTitle('Link description');
        $pdf->setLanguage('en');
        $font = $pdf->font->insert($pdf->pon, 'freesans', '', 10);
        $pdf->addPage();
        $pdf->page->addContent($font['out']);

        return $pdf;
    }

    /**
     * Render HTML and return the output PDF.
     *
     * @throws \Throwable
     */
    private function renderHTML(string $html, string $mode = 'pdfua1', float $width = 180): string
    {
        $pdf = $this->getDocument($mode);
        $img = (string) \realpath(__DIR__ . '/../examples/images/200x100_GRAY.jpg');
        $pdf->addHTMLCell(\str_replace('%IMG%', $img, $html), 15, 20, $width);

        return $pdf->getOutPDFString();
    }

    /**
     * Decode a PDF text string written by getOutTextString(): a literal string with escapes,
     * optionally UTF-16BE with a byte order mark.
     */
    private function decodeTextString(string $literal): string
    {
        $raw =
            \preg_replace_callback(
                '/\\\\([nrtbf()\\\\]|[0-7]{1,3})/',
                static fn(array $esc): string => match ($esc[1] ?? '') {
                    'n' => "\n",
                    'r' => "\r",
                    't' => "\t",
                    'b' => "\x08",
                    'f' => "\x0c",
                    '(', ')', '\\' => $esc[1] ?? '',
                    default => \chr((int) \octdec($esc[1] ?? '0')),
                },
                $literal,
            ) ?? '';

        if (\str_starts_with($raw, "\xFE\xFF")) {
            return (string) \mb_convert_encoding(\substr($raw, 2), 'UTF-8', 'UTF-16BE');
        }

        return $raw;
    }

    /**
     * Return the decoded /Contents of every link annotation, in output order;
     * null for a link annotation without /Contents.
     *
     * @return list<?string>
     */
    private function getLinkContents(string $out): array
    {
        $matches = [];
        \preg_match_all(
            '/\/Subtype \/Link \/Rect \[[^\]]*\]( \/Contents \(((?:\\\\.|[^\\\\)])*)\))?/s',
            $out,
            $matches,
            \PREG_SET_ORDER,
        );

        $contents = [];
        foreach ($matches as $match) {
            $contents[] = isset($match[1]) && $match[1] !== '' ? $this->decodeTextString($match[2] ?? '') : null;
        }

        return $contents;
    }

    /**
     * Return the decoded /Alt of every Link structure element, in output order;
     * null for a Link element without /Alt.
     *
     * @return list<?string>
     */
    private function getLinkAlts(string $out): array
    {
        $matches = [];
        \preg_match_all(
            '/\/Type \/StructElem \/S \/Link \/P [0-9]+ 0 R \/Pg [0-9]+ 0 R(?: \/Lang \((?:\\\\.|[^\\\\)])*\))?'
            . '( \/Alt \(((?:\\\\.|[^\\\\)])*)\))?/s',
            $out,
            $matches,
            \PREG_SET_ORDER,
        );

        $alts = [];
        foreach ($matches as $match) {
            $alts[] = isset($match[1]) && $match[1] !== '' ? $this->decodeTextString($match[2] ?? '') : null;
        }

        return $alts;
    }

    /**
     * @return array<string, array{string, string}>
     */
    public static function linkNameProvider(): array
    {
        return [
            'aria-label' => [
                '<a href="#top" aria-label="Back to the top of the page">&#8593;</a>',
                'Back to the top of the page',
            ],
            'text wins over title' => [
                '<a href="https://example.com/page" title="Example page">Show</a>',
                'Show',
            ],
            'aria-labelledby one id' => [
                '<span id="l1">First label</span> <a href="#top" aria-labelledby="l1">x</a>',
                'First label',
            ],
            'aria-labelledby two ids and a missing one' => [
                '<span id="l1">First</span> <span id="l2"><b>second</b> label</span> '
                    . '<a href="#top" aria-labelledby="l1 nope l2" aria-label="ignored">x</a>',
                'First second label',
            ],
            'aria-labelledby element with aria-label' => [
                '<span id="l1" aria-label="Own label">content</span> <a href="#top" aria-labelledby="l1">x</a>',
                'Own label',
            ],
            'aria-labelledby without a match falls back' => [
                '<a href="#top" aria-labelledby="nope" aria-label="Label">x</a>',
                'Label',
            ],
            'aria-label wins over title' => [
                '<a href="#top" aria-label="Label" title="Title">Text</a>',
                'Label',
            ],
            'nested inline markup' => [
                '<a href="#top">Read <b>the</b> <span><i>full</i> report</span></a>',
                'Read the full report',
            ],
            'inline markup joins words' => [
                '<a href="#top">Re<b>ad</b></a>',
                'Read',
            ],
            'title on a link without text' => [
                '<a href="#top" title="Tooltip"><img src="%IMG%" alt="" width="5" height="5"/></a>',
                'Tooltip',
            ],
            'image alt' => [
                '<a href="#top"><img src="%IMG%" alt="Company logo" width="5" height="5"/></a>',
                'Company logo',
            ],
            'image title without alt' => [
                '<a href="#top"><img src="%IMG%" title="Logo title" width="5" height="5"/></a>',
                'Logo title',
            ],
            'descendant aria-label' => [
                '<a href="#top">Open <span aria-label="settings">&#9881;</span></a>',
                'Open settings',
            ],
            'descendant aria-hidden' => [
                '<a href="#top"><span aria-hidden="true">&#9733;</span> Favourites</a>',
                'Favourites',
            ],
            'descendant hidden attribute' => [
                '<a href="#top"><span hidden>secret</span>Visible</a>',
                'Visible',
            ],
            'block descendants with aria-label' => [
                '<a href="#top">Go<div aria-label="Next">x</div><div aria-label="Page">y</div></a>',
                'Go Next Page',
            ],
            'text after a block descendant with aria-label' => [
                '<a href="#top"><div aria-label="Next">x</div>Page</a>',
                'Next Page',
            ],
            'inline descendant with aria-label joins words' => [
                '<a href="#top">Re<span aria-label="ad">x</span></a>',
                'Read',
            ],
            'white space collapsed' => [
                "<a href=\"#top\" aria-label=\"  Many \n  spaces  \">x</a>",
                'Many spaces',
            ],
        ];
    }

    /**
     * The /Contents of the link annotation is the accessible name of the link.
     *
     * @throws \Throwable
     */
    #[\PHPUnit\Framework\Attributes\DataProvider('linkNameProvider')]
    public function testLinkAnnotationContentsIsTheAccessibleName(string $html, string $expected): void
    {
        $contents = $this->getLinkContents($this->renderHTML('<p id="top">Top</p><p>' . $html . '</p>'));

        $this->assertNotSame([], $contents);
        foreach ($contents as $content) {
            $this->assertSame($expected, $content);
        }
    }

    /**
     * A link without a name falls back to its target.
     *
     * @throws \Throwable
     */
    public function testLinkWithoutNameFallsBackToTheTarget(): void
    {
        $out = $this->renderHTML(
            '<p id="top">Top</p><p><a href="#top"><img src="%IMG%" alt="" width="5" height="5"/></a></p>',
        );

        $this->assertSame(['#top'], $this->getLinkContents($out));
    }

    /**
     * Every annotation of a link over several lines carries the same name, whether
     * the link is one wrapped text run or several fragments.
     *
     * @throws \Throwable
     */
    public function testLinkLinesShareTheName(): void
    {
        foreach ([
            '<p><a href="https://example.com/">one two three four five six seven eight nine ten</a></p>',
            '<p><a href="https://example.com/">one <b>two</b> three four <i>five</i> six seven eight nine ten</a></p>',
        ] as $html) {
            $contents = $this->getLinkContents($this->renderHTML($html, 'pdfua1', 30));
            $this->assertGreaterThan(2, \count($contents), $html);
            $this->assertSame(
                \array_fill(0, \count($contents), 'one two three four five six seven eight nine ten'),
                $contents,
                $html,
            );
        }
    }

    /**
     * The Link structure element gets /Alt only when aria-labelledby or aria-label name the link.
     *
     * @throws \Throwable
     */
    public function testLinkStructureElementAltComesFromAriaOnly(): void
    {
        $out = $this->renderHTML(
            '<p id="top"><span id="l1">Referenced</span></p><p>'
            . '<a href="#top" aria-labelledby="l1">a</a> '
            . '<a href="#top" aria-label="Labelled">b</a> '
            . '<a href="#top" title="Title">c</a> '
            . '<a href="#top">Text</a></p>',
        );

        $this->assertSame(['Referenced', 'Labelled', null, null], $this->getLinkAlts($out));
        $this->assertSame(['Referenced', 'Labelled', 'c', 'Text'], $this->getLinkContents($out));
    }

    /**
     * aria-labelledby resolves the ids of the document that contains each link,
     * for several links and for links in table cells.
     *
     * @throws \Throwable
     */
    public function testLabelledByOnSeveralLinks(): void
    {
        $out = $this->renderHTML(
            '<p id="top"><span id="l1">Outer one</span> <span id="l2">Outer two</span></p>'
            . '<p><a href="#top" aria-labelledby="l1">a</a> <a href="#top" aria-labelledby="l2 l1">b</a></p>'
            . '<table border="1"><thead><tr><th><span id="l3">Head</span> '
            . '<a href="#top" aria-labelledby="l3">c</a></th></tr></thead>'
            . '<tr><td><span id="l4">Inner</span> <a href="#top" aria-labelledby="l4 l3">d</a></td></tr></table>'
            . '<p><a href="#top" aria-labelledby="l2">e</a></p>',
        );

        $this->assertSame(
            ['Outer one', 'Outer two Outer one', 'Head', 'Inner Head', 'Outer two'],
            $this->getLinkContents($out),
        );
    }

    /**
     * Link annotations in PDF/UA-2 documents also carry the name.
     *
     * @throws \Throwable
     */
    public function testPdfUa2LinkAnnotationContents(): void
    {
        $out = $this->renderHTML('<p id="top">Top</p><p><a href="#top" aria-label="Back to top">^</a></p>', 'pdfua2');

        $this->assertSame(['Back to top'], $this->getLinkContents($out));
    }

    /**
     * Untagged documents keep link annotations without /Contents.
     *
     * @throws \Throwable
     */
    public function testUntaggedLinkAnnotationsHaveNoContents(): void
    {
        $out = $this->renderHTML(
            '<p id="top">Top</p><p><a href="#top" aria-label="Back to top" title="Title">Text</a></p>',
            '',
        );

        $this->assertSame([null], $this->getLinkContents($out));
        $this->assertSame([], $this->getLinkAlts($out));
    }

    /**
     * An explicit setLink() description is written in tagged and untagged documents.
     *
     * @throws \Throwable
     */
    public function testSetLinkDescription(): void
    {
        foreach (['', 'pdfua1'] as $mode) {
            $pdf = $this->getDocument($mode);
            $pid = $pdf->page->getPageId();
            $pdf->page->addAnnotRef($pdf->setLink(10, 10, 20, 5, 'https://example.com/', 'Example site'), $pid);
            $pdf->page->addAnnotRef($pdf->setLink(10, 20, 20, 5, 'https://example.com/other'), $pid);

            $this->assertSame(
                ['Example site', $mode === '' ? null : 'https://example.com/other'],
                $this->getLinkContents($pdf->getOutPDFString()),
                $mode,
            );
        }
    }

    /**
     * Table of contents links of tagged documents are named by the bookmark title.
     *
     * @throws \Throwable
     */
    public function testTableOfContentsLinksUseTheBookmarkTitle(): void
    {
        foreach (['', 'pdfua1'] as $mode) {
            $pdf = $this->getDocument($mode);
            $pdf->setBookmark('Chapter one');
            $pdf->addTextCell('Chapter one', -1, 10, 10, 100);
            $pdf->addPage();
            $pdf->addTOC();

            $this->assertSame(
                [$mode === '' ? null : 'Chapter one'],
                $this->getLinkContents($pdf->getOutPDFString()),
                $mode,
            );
        }
    }
}
