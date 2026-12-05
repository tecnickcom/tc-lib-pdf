<?php

/**
 * HTMLGraphicsStateTest.php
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
 * HTML cells leave the graphics state of the caller unchanged.
 *
 * @since       2026-12-05
 * @category    Library
 * @package     Pdf
 * @author      Nicola Asuni <info@tecnick.com>
 * @copyright   2002-2026 Nicola Asuni - Tecnick.com LTD
 * @license     https://www.gnu.org/copyleft/lesser.html GNU-LGPL v3 (see LICENSE)
 * @link        https://github.com/tecnickcom/tc-lib-pdf
 */
class HTMLGraphicsStateTest extends TestUtil
{
    /**
     * Marker written before the HTML cell.
     */
    private const MARK = "%HTMLCELL\n";

    /**
     * Graphics state parameters tracked by the interpreter, keyed by operator.
     */
    private const STATE_OPERATORS = [
        'rg' => 'fill',
        'g' => 'fill',
        'k' => 'fill',
        'sc' => 'fill',
        'scn' => 'fill',
        'RG' => 'stroke',
        'G' => 'stroke',
        'K' => 'stroke',
        'SC' => 'stroke',
        'SCN' => 'stroke',
        'w' => 'w',
        'J' => 'J',
        'j' => 'j',
        'M' => 'M',
        'd' => 'd',
        'gs' => 'gs',
        'cm' => 'cm',
        'Tc' => 'Tc',
        'Tw' => 'Tw',
        'Tz' => 'Tz',
        'TL' => 'TL',
        'Ts' => 'Ts',
        'Tr' => 'Tr',
        'Tf' => 'Tf',
    ];

    /**
     * Return a document with one page, its font selected, and the caller state set
     * after the marker position: green colours, line style, a translucent alpha
     * and text state parameters.
     *
     * @throws \Throwable
     */
    private function getDocument(string $mode = ''): Tcpdf
    {
        self::setUpFontsPath();
        $pdf = new Tcpdf('mm', true, false, false, $mode);
        $pdf->setTitle('Graphics state');
        $pdf->setLanguage('en');
        $font = $pdf->font->insert($pdf->pon, 'freesans', '', 10);
        $pdf->addPage();
        $pdf->page->addContent($font['out']);
        $pdf->page->addContent($this->getCallerState($pdf));

        return $pdf;
    }

    /**
     * Return the caller state operators.
     */
    private function getCallerState(Tcpdf $pdf): string
    {
        return (
            $pdf->color->getPdfFillColor('#008000')
            . $pdf->color->getPdfColor('#008000', true)
            . "0.7 w 1 J 1 j 7 M [2 1] 0 d\n"
            . $pdf->graph->getAlpha(0.6, 'Normal', 0.6)
            . "2 Tc 3 Tw 80 Tz 12 TL 1 Ts 0 Tr\n"
        );
    }

    /**
     * Remove strings and inline dictionaries, then split into tokens.
     *
     * @return list<string>
     */
    private function tokenize(string $stream): array
    {
        $stream = (string) \preg_replace('/\((?:\\\\.|[^\\\\()])*\)/s', ' ', $stream);
        $stream = (string) \preg_replace('/<<.*?>>/s', ' ', $stream);
        $stream = (string) \preg_replace('/<[0-9A-Fa-f\s]*>/', ' ', $stream);
        $stream = (string) \preg_replace('/^%.*$/m', ' ', $stream);
        $matches = [];
        \preg_match_all('/\[[^\]]*\]|\/[^\s\/\[\]()<>]+|[^\s\[\]\/]+/', $stream, $matches);

        return \array_values($matches[0] ?? []);
    }

    /**
     * Run the operators of a content stream from the given state and return the
     * final state, the final q/Q depth and the maximum q/Q depth.
     *
     * @param array<string, string> $state Initial state.
     *
     * @return array{array<string, string>, int, int}
     */
    private function runOperators(string $stream, array $state = []): array
    {
        /** @var list<array<string, string>> $stack */
        $stack = [];
        $operands = [];
        $maxdepth = 0;
        foreach ($this->tokenize($stream) as $tok) {
            if ($tok === 'q') {
                $stack[] = $state;
                $maxdepth = \max($maxdepth, \count($stack));
                $operands = [];
                continue;
            }

            if ($tok === 'Q') {
                $state = $stack === [] ? $state : \array_pop($stack);
                $operands = [];
                continue;
            }

            if (\preg_match('/^[A-Za-z\'"*]+$/', $tok) !== 1) {
                $operands[] = $tok;
                continue;
            }

            $key = self::STATE_OPERATORS[$tok] ?? '';
            if ($key !== '') {
                $state[$key] = \implode(' ', $operands) . ' ' . $tok;
            }

            $operands = [];
        }

        return [$state, \count($stack), $maxdepth];
    }

    /**
     * Return the content of a page.
     *
     * @throws \Throwable
     */
    private function getPageContent(Tcpdf $pdf, int $pid): string
    {
        $page = $pdf->page->getPage($pid);
        return \implode('', $page['content']);
    }

    /**
     * Assert that the content written after the marker leaves the state reached at
     * the marker unchanged and balanced.
     */
    private function assertStateKept(string $content, string $message): void
    {
        $pos = \strpos($content, self::MARK);
        $this->assertNotFalse($pos, $message);
        [$before] = $this->runOperators(\substr($content, 0, (int) $pos));
        [$after, $depth, $maxdepth] = $this->runOperators(\substr($content, (int) $pos), $before);

        $this->assertSame(0, $depth, $message);
        $this->assertLessThanOrEqual(28, $maxdepth, $message);
        foreach (['fill', 'stroke', 'w', 'J', 'j', 'M', 'd', 'gs', 'cm', 'Tc', 'Tw', 'Tz', 'TL', 'Ts', 'Tr'] as $key) {
            $this->assertSame($before[$key] ?? null, $after[$key] ?? null, $message . ': ' . $key);
        }
    }

    /**
     * @return array<string, array{string}>
     */
    public static function htmlProvider(): array
    {
        return [
            'plain text' => ['<p>plain text</p>'],
            'colored text and link' => ['<p style="color:#cc0000">red <a href="https://example.com/">link</a></p>'],
            'horizontal rule' => ['<p>above</p><hr style="color:#0000ff"><p>below</p>'],
            'text state spans' => [
                '<p>a <span style="letter-spacing:3pt;word-spacing:5pt;font-stretch:150%">wide text</span></p>',
            ],
            'superscript' => ['<p>x<sup>2</sup> and y<sub>i</sub></p>'],
            'translucent text' => ['<p><span style="color:rgba(255,0,0,0.5)">translucent</span></p>'],
            'table with borders and background' => [
                '<table border="1" style="border-style:dashed"><tr>'
                    . '<td style="background-color:#ffff00;color:rgba(0,0,255,0.4)">cell</td></tr></table>',
            ],
            'decorations' => [
                '<p><u>under</u> <del>strike</del> <span style="text-decoration:overline">over</span></p>',
            ],
            'list' => ['<ul><li>one</li><li style="color:#ff00ff">two</li></ul>'],
            'nested tables' => [
                \str_repeat('<table border="1"><tr><td>', 8) . 'deep' . \str_repeat('</td></tr></table>', 8),
            ],
        ];
    }

    /**
     * The caller graphics state is in effect after addHTMLCell().
     *
     * @throws \Throwable
     */
    #[\PHPUnit\Framework\Attributes\DataProvider('htmlProvider')]
    public function testAddHTMLCellKeepsTheCallerState(string $html): void
    {
        foreach (['', 'pdfua1'] as $mode) {
            $pdf = $this->getDocument($mode);
            $pid = $pdf->page->getPageId();
            $pdf->page->addContent(self::MARK);
            $pdf->addHTMLCell($html, 15, 20, 120, 0, null, [
                'all' => [
                    'lineWidth' => 0.4,
                    'lineCap' => 'butt',
                    'lineJoin' => 'miter',
                    'miterLimit' => 10.0,
                    'dashArray' => [],
                    'dashPhase' => 0.0,
                    'lineColor' => 'red',
                    'fillColor' => '',
                ],
            ]);

            $this->assertStateKept($this->getPageContent($pdf, $pid), $mode);
        }
    }

    /**
     * The string returned by getHTMLCell() leaves the caller graphics state unchanged.
     *
     * @throws \Throwable
     */
    #[\PHPUnit\Framework\Attributes\DataProvider('htmlProvider')]
    public function testGetHTMLCellKeepsTheCallerState(string $html): void
    {
        $pdf = $this->getDocument();
        $out = $pdf->getHTMLCell($html, 15, 20, 120);

        $this->assertStateKept($this->getCallerState($pdf) . self::MARK . $out, 'getHTMLCell');
    }

    /**
     * A cell that continues on the next page keeps the caller state on its first page
     * and leaves a balanced content stream on the next one.
     *
     * @throws \Throwable
     */
    public function testMultiPageCellKeepsTheCallerState(): void
    {
        $pdf = $this->getDocument();
        $pid = $pdf->page->getPageId();
        $pdf->page->addContent(self::MARK);
        $pdf->addHTMLCell(
            \str_repeat('<p style="color:#0000ff">A paragraph of text that fills the page.</p>', 80),
            15,
            20,
            120,
        );

        $lastpid = $pdf->page->getPageId();
        $this->assertGreaterThan($pid, $lastpid);
        $this->assertStateKept($this->getPageContent($pdf, $pid), 'first page');
        for ($page = $pid + 1; $page <= $lastpid; ++$page) {
            [, $depth] = $this->runOperators($this->getPageContent($pdf, $page));
            $this->assertSame(0, $depth, 'page ' . $page);
        }
    }

    /**
     * Text written after the cell uses the caller fill colour.
     *
     * @throws \Throwable
     */
    public function testTextAfterTheCellUsesTheCallerColour(): void
    {
        $pdf = $this->getDocument();
        $pid = $pdf->page->getPageId();
        $pdf->page->addContent(self::MARK);
        $pdf->addHTMLCell('<p><a href="https://example.com/">link</a></p>', 15, 20, 120);
        $pdf->page->addContent("%AFTER\n" . $pdf->getTextCell('after', 15, 80, 100));

        $content = $this->getPageContent($pdf, $pid);
        $pos = \strpos($content, '%AFTER');
        $this->assertNotFalse($pos);
        [$state] = $this->runOperators(\substr($content, 0, (int) $pos));
        $this->assertSame('0.000000 0.501961 0.000000 rg', $state['fill'] ?? '');
    }
}
