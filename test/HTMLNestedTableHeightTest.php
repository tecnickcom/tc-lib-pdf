<?php

/**
 * HTMLNestedTableHeightTest.php
 *
 * @since       2026-11-28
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

use PHPUnit\Framework\Attributes\DataProvider;

/**
 * Height estimates of table rows and keep-together blocks that contain nested tables.
 *
 * @since       2026-11-28
 * @category    Library
 * @package     Pdf
 * @author      Nicola Asuni <info@tecnick.com>
 * @copyright   2002-2026 Nicola Asuni - Tecnick.com LTD
 * @license     https://www.gnu.org/copyleft/lesser.html GNU-LGPL v3 (see LICENSE)
 * @link        https://github.com/tecnickcom/tc-lib-pdf
 */
class HTMLNestedTableHeightTest extends TestUtil
{
    /**
     * Top margin of the test page (mm).
     */
    private const TOP = 30.0;

    /**
     * Ordinate of the bottom margin of the test page (mm): A4 height minus 25 mm.
     */
    private const BOTTOM = 272.0;

    public static function setUpBeforeClass(): void
    {
        self::setUpFontsPath();
    }

    /**
     * Returns a table of label/value rows.
     */
    private static function getRows(int $num, int $cols = 2, string $attr = ''): string
    {
        $out = '<table width="100%"' . $attr . '>';
        for ($row = 1; $row <= $num; ++$row) {
            $out .= '<tr>';
            for ($col = 1; $col <= $cols; ++$col) {
                $out .= '<td>c' . $col . ' r' . $row . '</td>';
            }

            $out .= '</tr>';
        }

        return $out . '</table>';
    }

    /**
     * Render the HTML at the given ordinate and return the end page and ordinate.
     *
     * @return array{page: int, y: float}
     *
     * @throws \Throwable
     */
    private function render(string $html, float $posy): array
    {
        $pdf = new \Com\Tecnick\Pdf\Tcpdf('mm', true, false, false);
        /** @var int $pon */
        $pon = $this->getObjectProperty($pdf, 'pon');
        $font = $pdf->font->insert($pon, 'helvetica', '', 8);
        $pdf->addPage([
            'format' => 'A4',
            'margin' => ['PL' => 20, 'PR' => 20, 'CT' => self::TOP, 'CB' => 25],
            'autobreak' => true,
        ]);
        $pdf->page->addContent($font['out']);
        $pdf->addHTMLCell($html, 20, $posy, 170);
        $end = $pdf->getLastHTMLCellEnd();

        return ['page' => $end['page'], 'y' => $end['y']];
    }

    /**
     * @return array<string, array{0: string, 1?: bool}>
     */
    public static function nestedLayoutProvider(): array
    {
        $long = \str_repeat('lorem ipsum dolor sit amet ', 4);
        $wrap = '';
        for ($row = 1; $row <= 8; ++$row) {
            $wrap .= '<tr><td width="40%">label ' . $row . '</td><td width="60%">' . $long . $row . '</td></tr>';
        }

        return [
            'flat table' => [self::getRows(15), false],
            'one inner column' => ['<table width="100%"><tr><td>' . self::getRows(15, 1) . '</td></tr></table>'],
            'two inner columns' => ['<table width="100%"><tr><td>' . self::getRows(15, 2) . '</td></tr></table>'],
            'three inner columns' => ['<table width="100%"><tr><td>' . self::getRows(15, 3) . '</td></tr></table>'],
            'two column layout' => [
                '<table width="100%"><tr><td width="48%">'
                    . self::getRows(15)
                    . '</td><td width="4%"></td><td width="48%">'
                    . self::getRows(4)
                    . '</td></tr></table>',
            ],
            'headings and spacers' => [
                '<table width="100%"><tr><td width="48%"><h3>Heading</h3>'
                    . self::getRows(12)
                    . '<p>&nbsp;</p>'
                    . self::getRows(3)
                    . '</td><td width="4%"></td><td width="48%"><h3>Other</h3>'
                    . self::getRows(4)
                    . '</td></tr></table>',
            ],
            'wrapping inner cells' => [
                '<table width="100%"><tr><td width="30%"><table width="100%">'
                    . $wrap
                    . '</table></td><td width="70%">x</td></tr></table>',
            ],
            'inner padding and spacing' => [
                '<table width="100%" cellpadding="2"><tr><td>'
                    . self::getRows(10, 2, ' cellpadding="3" cellspacing="2" border="1"')
                    . '</td></tr></table>',
            ],
            'three levels' => [
                '<table width="100%"><tr><td><table width="100%"><tr><td>'
                    . self::getRows(12)
                    . '</td><td>'
                    . self::getRows(3)
                    . '</td></tr></table></td></tr></table>',
            ],
            'rowspan next to nested table' => [
                '<table width="100%"><tr><td rowspan="2">'
                    . self::getRows(10)
                    . '</td><td>a</td></tr><tr><td>b</td></tr></table>',
            ],
            'text around nested table' => [
                '<table width="100%"><tr><td>Intro text ' . self::getRows(10) . ' trailing</td></tr></table>',
            ],
            'keep-together block with a table' => [
                '<div nobr="true"><table width="100%">' . $wrap . '</table></div>',
            ],
        ];
    }

    /**
     * A block stays on the page while its height fits above the bottom margin. When
     * it does not fit, a nested layout moves whole to the next page, while the rows
     * of a flat table flow over the pages.
     *
     * @throws \Throwable
     */
    #[DataProvider('nestedLayoutProvider')]
    public function testBlockMovesOnlyWhenItDoesNotFit(string $html, bool $whole = true): void
    {
        $first = $this->render($html, self::TOP);
        $this->assertSame(0, $first['page']);
        $height = $first['y'] - self::TOP;
        $this->assertGreaterThan(20.0, $height);

        $fits = $this->render($html, self::BOTTOM - $height - 4.0);
        $this->assertSame(0, $fits['page'], 'the block fits the page');

        $moved = $this->render($html, self::BOTTOM - $height + 4.0);
        $this->assertSame(1, $moved['page'], 'the block does not fit the page');
        if (!$whole) {
            return;
        }

        $this->assertEqualsWithDelta(self::TOP + $height, $moved['y'], 0.01, 'the block moved whole');
    }

    /**
     * @throws \Throwable
     */
    public function testCellWithNestedTableCountsOneLinePerRow(): void
    {
        $heights = [];
        foreach ([1, 2, 3] as $cols) {
            $obj = new TestableHTML('mm', true, false, false);
            $obj->font->insert($obj->pon, 'helvetica', '', 8);
            $obj->addPage();
            $dom = $obj->exposeGetHTMLStoredDOM('<table><tr><td>' . self::getRows(15, $cols) . '</td></tr></table>');
            $cellkey = $this->getNthOpeningKey($dom, 'td', 0);
            $tablekey = $this->getNthOpeningKey($dom, 'table', 1);
            $before = $dom[$tablekey] ?? null;

            $heights[$cols] = $obj->exposeEstimateHTMLCellContentHeightWithDom($dom, $cellkey, 100.0);

            $after = $obj->exposeGetHTMLRenderContext()['dom'][$tablekey] ?? null;
            $this->assertSame($before, $after, 'the nested table node is unchanged');
        }

        $this->assertGreaterThan(0.0, $heights[1]);
        $this->assertEqualsWithDelta($heights[1], $heights[2], 0.01);
        $this->assertEqualsWithDelta($heights[1], $heights[3], 0.01);
    }

    /**
     * @throws \Throwable
     */
    public function testNestedTableWrapsInItsOwnColumns(): void
    {
        $obj = new TestableHTML('mm', true, false, false);
        $obj->font->insert($obj->pon, 'helvetica', '', 8);
        $obj->addPage();
        $words = \str_repeat('word ', 30);
        $narrow = $obj->exposeGetHTMLStoredDOM(
            '<table><tr><td><table width="100%"><tr><td width="20%">'
            . $words
            . '</td><td width="80%">x</td></tr></table></td></tr></table>',
        );
        $wide = $obj->exposeGetHTMLStoredDOM(
            '<table><tr><td><table width="100%"><tr><td width="80%">'
            . $words
            . '</td><td width="20%">x</td></tr></table></td></tr></table>',
        );

        $narrowh = $obj->exposeEstimateHTMLCellContentHeightWithDom(
            $narrow,
            $this->getNthOpeningKey($narrow, 'td', 0),
            100.0,
        );
        $wideh = $obj->exposeEstimateHTMLCellContentHeightWithDom(
            $wide,
            $this->getNthOpeningKey($wide, 'td', 0),
            100.0,
        );

        $this->assertGreaterThan(2.0 * $wideh, $narrowh);
    }

    /**
     * Returns the DOM key of the n-th (0-based) opening tag with the given name.
     *
     * @param array<int, array<string, mixed>> $dom
     */
    private function getNthOpeningKey(array $dom, string $tag, int $nth): int
    {
        foreach ($dom as $key => $node) {
            if (($node['tag'] ?? false) !== true || ($node['opening'] ?? false) !== true) {
                continue;
            }

            if (($node['value'] ?? '') === $tag && $nth-- === 0) {
                return $key;
            }
        }

        $this->fail('no opening ' . $tag . ' tag');
    }
}
