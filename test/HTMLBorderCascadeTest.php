<?php

/**
 * HTMLBorderCascadeTest.php
 *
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

/**
 * CSS border cascade: hidden sides, initial values, currentColor and the border attribute.
 *
 * @category    Library
 * @package     Pdf
 * @author      Nicola Asuni <info@tecnick.com>
 * @copyright   2002-2026 Nicola Asuni - Tecnick.com LTD
 * @license     https://www.gnu.org/copyleft/lesser.html GNU-LGPL v3 (see LICENSE)
 * @link        https://github.com/tecnickcom/tc-lib-pdf
 */
class HTMLBorderCascadeTest extends HTMLBorderTestCase
{
    /**
     * Fill colour operator of #cc0000.
     */
    private const string RED = '0.800000 0.000000 0.000000 rg';

    /**
     * Fill colour operator of #0000ff.
     */
    private const string BLUE = '0.000000 0.000000 1.000000 rg';

    /**
     * Fill colour operator of #008000.
     */
    private const string GREEN = '0.000000 0.501961 0.000000 rg';

    /**
     * The medium border width (3px) in mm.
     */
    private const float MEDIUM = 2.25 / self::PT;

    /**
     * The cellpadding="2" (2px) in mm.
     */
    private const float PAD = 1.5 / self::PT;

    /**
     * Return the border array of the nth opening tag with the given name.
     *
     * @return array<string, array<string, mixed>>
     *
     * @throws \Throwable
     */
    private function getNodeBorder(string $html, string $tag, int $nth = 0): array
    {
        self::setUpFontsPath();
        $obj = new TestableHTML();
        $count = 0;
        foreach ($obj->exposeGetHTMLStoredDOM($html, false) as $node) {
            if (!$node['tag'] || !$node['opening'] || $node['value'] !== $tag) {
                continue;
            }

            if ($count++ === $nth) {
                return $node['border'] ?? [];
            }
        }

        $this->fail('missing ' . $tag);
    }

    /**
     * Return the border layout of the first table and the DOM keys of its cells.
     *
     * @return array{0: array<string, mixed>, 1: list<int>}
     *
     * @throws \Throwable
     */
    private function getTableLayout(string $html): array
    {
        self::setUpFontsPath();
        $obj = new TestableHTML();
        $dom = $obj->exposeGetHTMLStoredDOM($html, false);
        $tablekey = -1;
        $cells = [];
        foreach ($dom as $key => $node) {
            if (!$node['tag'] || !$node['opening']) {
                continue;
            }

            if ($node['value'] === 'table' && $tablekey < 0) {
                $tablekey = $key;
            } elseif ($node['value'] === 'td') {
                $cells[] = $key;
            }
        }

        return [$obj->exposeGetHTMLTableBorderLayout($dom, $tablekey), $cells];
    }

    /**
     * Return the half width of a resolved edge of the cell at the given position.
     *
     * @param array<string, mixed> $layout
     * @param list<int> $cells Cell DOM keys.
     * @param 'T'|'R'|'B'|'L' $edge
     */
    private function getExt(array $layout, array $cells, int $idx, string $edge): float
    {
        /** @var array<int, array{ext: array{T: float, R: float, B: float, L: float}}> $records */
        $records = $layout['cells'] ?? [];

        return $records[$cells[$idx] ?? -1]['ext'][$edge] ?? 0.0;
    }

    /**
     * Return true when a path filled with the given colour covers the point, with the
     * even-odd rule over the bounding boxes of its subpaths (rectangles and rings).
     */
    private function isCovered(string $out, string $color, float $posx, float $posy): bool
    {
        foreach ($this->getFilledPaths($out, $color) as $path) {
            $inside = 0;
            $current = [];
            $subpaths = [];
            foreach ($path['points'] as $idx => $point) {
                if (($path['starts'][$idx] ?? false) && $current !== []) {
                    $subpaths[] = $current;
                    $current = [];
                }

                $current[] = $point;
            }

            $subpaths[] = $current;
            foreach ($subpaths as $points) {
                $box = $this->getBounds($points);
                if ($posx > $box[0] && $posx < $box[2] && $posy > $box[1] && $posy < $box[3]) {
                    ++$inside;
                }
            }

            if (($inside % 2) === 1) {
                return true;
            }
        }

        return false;
    }

    /**
     * Return the lowest ordinate painted with the given colour.
     */
    private function getPaintedBottom(string $out, string $color): float
    {
        $bottom = 0.0;
        foreach ($this->getFilledSubpaths($out, $color) as $points) {
            $bottom = \max($bottom, $this->getBounds($points)[3]);
        }

        return $bottom;
    }

    /**
     * @return array<string, array{0: string}>
     */
    public static function hiddenFormProvider(): array
    {
        return [
            'side shorthand' => ['border-left:hidden'],
            'side style' => ['border-left-style:hidden'],
            'style, one value' => ['border-style:hidden'],
            'style, four values' => ['border-style:solid solid solid hidden'],
            'shorthand' => ['border:hidden'],
        ];
    }

    /**
     * @throws \Throwable
     */
    #[\PHPUnit\Framework\Attributes\DataProvider('hiddenFormProvider')]
    public function testHiddenFormsSuppressTheSharedCollapsedEdge(string $css): void
    {
        [$layout, $cells] = $this->getTableLayout(
            '<table style="border-collapse:collapse"><tr><td style="border:2mm solid #cc0000">Basil</td>'
            . '<td style="'
            . $css
            . '">Thyme</td></tr></table>',
        );
        $this->assertCount(2, $cells);
        $this->assertEqualsWithDelta(0.0, $this->getExt($layout, $cells, 0, 'R'), 0.0001);
        $this->assertEqualsWithDelta(0.0, $this->getExt($layout, $cells, 1, 'L'), 0.0001);
        $this->assertEqualsWithDelta(1.0, $this->getExt($layout, $cells, 0, 'L'), 0.0001);
        $this->assertEqualsWithDelta(1.0, $this->getExt($layout, $cells, 0, 'T'), 0.0001);
    }

    /**
     * @throws \Throwable
     */
    public function testHiddenInnerEdgeIsNotPainted(): void
    {
        $cell = '<td style="border:1mm solid #cc0000">';
        $open = '<table cellpadding="2" style="border-collapse:collapse"><tr>' . $cell . 'Sorrel</td>';
        $close = $cell . 'Fennel</td></tr></table>';
        $plain = $this->renderHTML($open . $cell . 'Chervil</td>' . $close);
        $hidden = $this->renderHTML(
            $open
            . '<td style="border-style:solid solid solid hidden;border-width:1mm;border-color:#cc0000">Chervil</td>'
            . $close,
        );

        // A grid line lies the padding and half the resolved edge before the text of the
        // next cell: half of 1 mm, or nothing for the hidden edge.
        $pos = $this->getTextPos($plain);
        $hpos = $this->getTextPos($hidden);
        $middle = ($pos['Chervil'][1] ?? 0.0) - 1.0;
        $this->assertTrue($this->isCovered($plain, self::RED, ($pos['Chervil'][0] ?? 0.0) - self::PAD - 0.5, $middle));
        $this->assertEqualsWithDelta(($pos['Chervil'][0] ?? 0.0) - 0.5, $hpos['Chervil'][0] ?? 0.0, 0.01);
        $this->assertFalse($this->isCovered(
            $hidden,
            self::RED,
            ($hpos['Chervil'][0] ?? 0.0) - self::PAD - 0.25,
            $middle,
        ));
        $this->assertTrue($this->isCovered($hidden, self::RED, ($hpos['Fennel'][0] ?? 0.0) - self::PAD - 0.5, $middle));
        $this->assertTrue($this->isCovered($hidden, self::RED, 15.5, $middle));
    }

    /**
     * @throws \Throwable
     */
    public function testHiddenStyleOnBoxesStoresHiddenSidesAndPaintsNothing(): void
    {
        foreach (['div', 'span'] as $tag) {
            $html = '<' . $tag . ' style="border-style:hidden">Marjoram</' . $tag . '>';
            $border = $this->getNodeBorder($html, $tag);
            foreach (['T', 'R', 'B', 'L'] as $side) {
                $this->assertSame('hidden', $border[$side]['cssBorderStyle'] ?? '', $tag . ' ' . $side);
            }

            $out = $this->renderHTML($html);
            $this->assertSame(
                $this->getTextPos($this->renderHTML('<' . $tag . '>Marjoram</' . $tag . '>')),
                $this->getTextPos($out),
            );
            $this->assertDoesNotMatchRegularExpression('/\n(f|f\*|S)\n/', $out);
        }
    }

    /**
     * @throws \Throwable
     */
    public function testHiddenOuterCellEdgeRemovesTheFrameSegment(): void
    {
        $html =
            '<table cellpadding="2" style="border-collapse:collapse;border:1mm solid #0000ff">'
            . '<tr><td style="border-top-style:hidden">Lovage</td><td>Savory</td></tr>'
            . '<tr><td>Hyssop</td><td style="border-bottom:hidden">Borage</td></tr></table>';
        [$layout] = $this->getTableLayout($html);
        $this->assertSame([0, 2], $layout['frameoff'] ?? null);

        $out = $this->renderHTML($html);
        $pos = $this->getTextPos($out);
        $lovage = $pos['Lovage'][0] ?? 0.0;
        $savory = $pos['Savory'][0] ?? 0.0;
        $top = 20.5;
        $bottom = $this->getPaintedBottom($out, self::BLUE) - 0.5;

        // The top frame side is cut over the first cell only, the bottom over the last.
        $this->assertFalse($this->isCovered($out, self::BLUE, $lovage + 2.0, $top));
        $this->assertTrue($this->isCovered($out, self::BLUE, $savory + 2.0, $top));
        $this->assertTrue($this->isCovered($out, self::BLUE, $lovage + 2.0, $bottom));
        $this->assertFalse($this->isCovered($out, self::BLUE, $savory + 2.0, $bottom));

        // The left and right sides are still painted, up to the table box edges.
        $this->assertTrue($this->isCovered($out, self::BLUE, 15.5, ($pos['Lovage'][1] ?? 0.0) - 1.0));
        $this->assertTrue($this->isCovered($out, self::BLUE, 134.5, ($pos['Savory'][1] ?? 0.0) - 1.0));
        $this->assertTrue($this->isCovered($out, self::BLUE, 15.5, 20.2));
        $this->assertTrue($this->isCovered($out, self::BLUE, 134.5, $bottom + 0.3));
    }

    /**
     * @throws \Throwable
     */
    public function testTablesWithoutHiddenOuterEdgesKeepTheFrameRing(): void
    {
        $html =
            '<table cellpadding="2" style="border-collapse:collapse;border:1mm solid #0000ff">'
            . '<tr><td>Lovage</td><td style="border-left-style:hidden">Savory</td></tr></table>';
        [$layout] = $this->getTableLayout($html);
        $this->assertSame([], $layout['frameoff'] ?? null);
        $this->assertCount(1, $this->getFilledPaths($this->renderHTML($html), self::BLUE));
    }

    /**
     * @throws \Throwable
     */
    public function testHiddenTableBorderRemovesTheOuterEdges(): void
    {
        $cell = '<td style="border:1mm solid #cc0000">';
        $html =
            '<table cellpadding="2" style="border-collapse:collapse;border-style:hidden">'
            . '<tr>'
            . $cell
            . 'Tarragon</td>'
            . $cell
            . 'Dill</td></tr>'
            . '<tr>'
            . $cell
            . 'Caraway</td>'
            . $cell
            . 'Anise</td></tr></table>';
        [$layout, $cells] = $this->getTableLayout($html);
        $this->assertSame(['T' => 0.0, 'R' => 0.0, 'B' => 0.0, 'L' => 0.0], $layout['frame'] ?? null);
        $this->assertEqualsWithDelta(0.0, $this->getExt($layout, $cells, 0, 'T'), 0.0001);
        $this->assertEqualsWithDelta(0.0, $this->getExt($layout, $cells, 0, 'L'), 0.0001);
        $this->assertEqualsWithDelta(0.5, $this->getExt($layout, $cells, 0, 'R'), 0.0001);
        $this->assertEqualsWithDelta(0.5, $this->getExt($layout, $cells, 0, 'B'), 0.0001);

        // Only the inner grid lines are painted.
        $out = $this->renderHTML($html);
        $pos = $this->getTextPos($out);
        $innerx = ($pos['Dill'][0] ?? 0.0) - self::PAD - 0.5;
        // The inner grid line between the rows of the 1 mm edges.
        $innery = 25.64;
        $this->assertTrue($this->isCovered($out, self::RED, $innerx, ($pos['Dill'][1] ?? 0.0) - 1.0));
        $this->assertFalse($this->isCovered($out, self::RED, 15.2, ($pos['Dill'][1] ?? 0.0) - 1.0));
        $this->assertFalse($this->isCovered($out, self::RED, ($pos['Dill'][0] ?? 0.0) + 2.0, 20.2));
        $this->assertTrue($this->isCovered($out, self::RED, ($pos['Dill'][0] ?? 0.0) + 2.0, $innery));
    }

    /**
     * @throws \Throwable
     */
    public function testStyleWithoutWidthDrawsAMediumBorder(): void
    {
        $border = $this->getNodeBorder('<div style="border-style:solid">Rue</div>', 'div');
        foreach (['T', 'R', 'B', 'L'] as $side) {
            $this->assertSame('solid', $border[$side]['cssBorderStyle'] ?? '');
            $this->assertEqualsWithDelta(self::MEDIUM, $border[$side]['lineWidth'] ?? 0.0, 0.0001);
        }

        $left = $this->getNodeBorder('<div style="border-left-style:dashed">Rue</div>', 'div');
        $this->assertSame(['L'], \array_keys($left));
        $this->assertSame('dashed', $left['L']['cssBorderStyle'] ?? '');
        $this->assertEqualsWithDelta(self::MEDIUM, $left['L']['lineWidth'] ?? 0.0, 0.0001);

        $out = $this->renderHTML('<div style="border-style:solid;color:#008000;padding:1mm">Rue</div>');
        $paths = $this->getFilledSubpaths($out, self::GREEN);
        $this->assertNotEmpty($paths);
        $box = $this->getBounds(\array_merge(...$paths));
        $this->assertBounds([15.0, 20.0, 135.0], [$box[0], $box[1], $box[2]]);
        $this->assertEqualsWithDelta(15.0 + self::MEDIUM + 1.0, $this->getTextPos($out)['Rue'][0] ?? 0.0, 0.01);
    }

    /**
     * @return array<string, array{0: string}>
     */
    public static function widthOnlyProvider(): array
    {
        return [
            'border-width' => ['border-width:1mm'],
            'border-left-width' => ['border-left-width:1mm'],
            'border-width and color' => ['border-width:1mm;border-color:#cc0000'],
            'border-color' => ['border-color:#cc0000'],
        ];
    }

    /**
     * @throws \Throwable
     */
    #[\PHPUnit\Framework\Attributes\DataProvider('widthOnlyProvider')]
    public function testWidthWithoutStyleDrawsNothing(string $css): void
    {
        $html = '<div style="' . $css . '">Chicory</div>';
        $this->assertSame([], $this->getNodeBorder($html, 'div'));
        $out = $this->renderHTML($html);
        $this->assertSame([], $this->getFilledPaths($out, self::RED));
        $this->assertSame([], $this->getFilledPaths($out, '0.000000 0.000000 0.000000 rg'));
    }

    /**
     * @return array<string, array{0: string, 1: string, 2: string, 3: string}>
     */
    public static function currentColorProvider(): array
    {
        return [
            'shorthand without color' => [
                '<div style="border:1mm solid;color:#008000">Cumin</div>',
                'div',
                'LTRB',
                'rgb(0,128,0)',
            ],
            'inherited text color' => [
                '<div style="color:#008000"><p style="border:1mm solid">Cumin</p></div>',
                'p',
                'LTRB',
                'rgb(0,128,0)',
            ],
            'side shorthand without color' => [
                '<div style="border-left:1mm solid;color:#008000">Cumin</div>',
                'div',
                'L',
                'rgb(0,128,0)',
            ],
            'style and width longhands' => [
                '<div style="border-style:solid;border-width:1mm;color:#008000">Cumin</div>',
                'div',
                'T',
                'rgb(0,128,0)',
            ],
            'currentColor in the shorthand' => [
                '<div style="border:1mm solid currentColor;color:#0000ff">Cumin</div>',
                'div',
                'LTRB',
                'rgb(0,0,255)',
            ],
            'currentColor in border-color' => [
                '<div style="border-style:solid;border-color:currentColor;color:#0000ff">Cumin</div>',
                'div',
                'R',
                'rgb(0,0,255)',
            ],
            'currentColor in border-left-color' => [
                '<div style="border:1mm solid #cc0000;border-left-color:currentColor;color:#0000ff">Cumin</div>',
                'div',
                'L',
                'rgb(0,0,255)',
            ],
            'color attribute' => [
                '<font color="#0000ff" style="border:1px solid">Cumin</font>',
                'font',
                'LTRB',
                'rgb(0,0,255)',
            ],
        ];
    }

    /**
     * @throws \Throwable
     */
    #[\PHPUnit\Framework\Attributes\DataProvider('currentColorProvider')]
    public function testMissingAndCurrentColorUseTheTextColor(
        string $html,
        string $tag,
        string $side,
        string $color,
    ): void {
        $border = $this->getNodeBorder($html, $tag);
        $this->assertSame($color, $border[$side]['lineColor'] ?? '');
    }

    /**
     * @return array<string, array{0: string, 1: string}>
     */
    public static function repeatedBorderValueProvider(): array
    {
        return [
            'border shorthand' => ['border:1mm solid', 'LTRB'],
            'side shorthand' => ['border-left:1mm solid', 'L'],
        ];
    }

    /**
     * @throws \Throwable
     */
    #[\PHPUnit\Framework\Attributes\DataProvider('repeatedBorderValueProvider')]
    public function testRepeatedBorderValueFollowsEachTextColor(string $style, string $side): void
    {
        $html =
            '<p style="'
            . $style
            . ';color:#008000">Sage</p><p style="'
            . $style
            . ';color:#0000ff">Thyme</p><p style="'
            . $style
            . ';color:#008000">Basil</p>';

        $this->assertSame('rgb(0,128,0)', $this->getNodeBorder($html, 'p', 0)[$side]['lineColor'] ?? '');
        $this->assertSame('rgb(0,0,255)', $this->getNodeBorder($html, 'p', 1)[$side]['lineColor'] ?? '');
        $this->assertSame('rgb(0,128,0)', $this->getNodeBorder($html, 'p', 2)[$side]['lineColor'] ?? '');
    }

    /**
     * @throws \Throwable
     */
    public function testUnknownBorderColorKeepsTheCurrentColor(): void
    {
        $border = $this->getNodeBorder(
            '<div style="border:1mm solid #cc0000;border-left-color:nocolor">Cumin</div>',
            'div',
        );
        $this->assertSame('rgb(204,0,0)', $border['L']['lineColor'] ?? '');
    }

    /**
     * @return array<string, array{0: string, 1: array<string, array{0: string, 1: float, 2: string}>}>
     */
    public static function gridCellProvider(): array
    {
        $px = 0.75 / self::PT;
        $black = 'rgb(0,0,0)';
        return [
            'no CSS' => ['', ['LTRB' => ['solid', $px, $black]]],
            'border-left-width' => [
                'border-left-width:3px',
                ['LTRB' => ['solid', $px, $black], 'L' => ['solid', 3 * $px, $black]],
            ],
            'border-color' => [
                'border-color:#cc0000',
                ['LTRB' => ['solid', $px, $black], 'T' => ['solid', $px, 'rgb(204,0,0)']],
            ],
            'border-style' => [
                'border-style:dotted',
                ['LTRB' => ['solid', $px, $black], 'R' => ['dotted', $px, $black]],
            ],
            'border-width' => [
                'border-width:2px',
                ['LTRB' => ['solid', $px, $black], 'B' => ['solid', 2 * $px, $black]],
            ],
            'side shorthand' => [
                'border-left:2px solid #0000ff',
                ['LTRB' => ['solid', $px, $black], 'L' => ['solid', 2 * $px, 'rgb(0,0,255)']],
            ],
            'border none' => ['border:none', ['LTRB' => ['none', 0.0, 'black']]],
        ];
    }

    /**
     * @param array<string, array{0: string, 1: float, 2: string}> $expected
     *
     * @throws \Throwable
     */
    #[\PHPUnit\Framework\Attributes\DataProvider('gridCellProvider')]
    public function testGridCellCSSAppliesOnTopOfTheTableBorderAttribute(string $css, array $expected): void
    {
        $border = $this->getNodeBorder('<table border="1"><tr><td style="' . $css . '">Mace</td></tr></table>', 'td');
        foreach ($expected as $side => [$style, $width, $color]) {
            $this->assertSame($style, $border[$side]['cssBorderStyle'] ?? '', $side);
            $this->assertEqualsWithDelta($width, $border[$side]['lineWidth'] ?? -1.0, 0.0001, $side);
            $this->assertSame($color, $border[$side]['lineColor'] ?? '', $side);
        }

        if ($css === 'border-left:2px solid #0000ff') {
            $this->assertArrayNotHasKey('T', $border);
        }
    }

    /**
     * @throws \Throwable
     */
    public function testCSSOverridesTheBorderAttributeOfTheSameElement(): void
    {
        $table = $this->getNodeBorder(
            '<table border="1" style="border:2px solid #cc0000"><tr><td>Clove</td></tr></table>',
            'table',
        );
        $this->assertEqualsWithDelta(1.5 / self::PT, $table['LTRB']['lineWidth'] ?? 0.0, 0.0001);
        $this->assertSame('rgb(204,0,0)', $table['LTRB']['lineColor'] ?? '');

        $plain = $this->getNodeBorder('<table border="1"><tr><td>Clove</td></tr></table>', 'table');
        $this->assertEqualsWithDelta(0.75 / self::PT, $plain['LTRB']['lineWidth'] ?? 0.0, 0.0001);
        $this->assertSame('rgb(0,0,0)', $plain['LTRB']['lineColor'] ?? '');

        $div = $this->getNodeBorder('<div border="2" style="border:none">Clove</div>', 'div');
        $this->assertSame('none', $div['LTRB']['cssBorderStyle'] ?? '');
    }

    /**
     * @throws \Throwable
     */
    public function testFormFieldBorderSkipsHiddenSides(): void
    {
        self::setUpFontsPath();
        $obj = new TestableHTML();
        $hidden = ['cssBorderStyle' => 'hidden', 'lineWidth' => 0.0, 'lineColor' => 'black'];
        $solid = ['cssBorderStyle' => 'solid', 'lineWidth' => 0.5, 'lineColor' => 'rgb(204,0,0)'];

        $jsp = $obj->exposeApplyHTMLFormFieldBorderJSProperties(['L' => $hidden, 'R' => $solid]);
        $this->assertSame('rgb(204,0,0)', $jsp['strokeColor'] ?? '');
        $this->assertSame(1, $jsp['lineWidth'] ?? null);

        $jsp = $obj->exposeApplyHTMLFormFieldBorderJSProperties(['L' => $hidden, 'R' => $hidden]);
        $this->assertSame(0, $jsp['lineWidth'] ?? null);
    }

    /**
     * @throws \Throwable
     */
    public function testRepeatedHeadOfACollapsedTableKeepsTheDistanceToTheBody(): void
    {
        $head =
            '<table cellpadding="2" style="border-collapse:collapse;border:2mm solid #0000ff">'
            . '<tr><th style="border:0.5mm solid #cc0000">Pepper</th></tr></table>';
        [$layout, $cells] = $this->getTableLayout(\str_replace('th', 'td', $head));
        $this->assertEqualsWithDelta(1.0, $this->getExt($layout, $cells, 0, 'B'), 0.0001);

        $replay = \str_replace('<table', '<table data-tcpdf-headreplay="1"', \str_replace('th', 'td', $head));
        [$layout, $cells] = $this->getTableLayout($replay);
        $this->assertEqualsWithDelta(0.25, $this->getExt($layout, $cells, 0, 'B'), 0.0001);
        $this->assertEqualsWithDelta(1.0, $this->getExt($layout, $cells, 0, 'T'), 0.0001);
    }

    /**
     * @throws \Throwable
     */
    public function testHiddenEdgesInTaggedMode(): void
    {
        $cell = '<td style="border:1mm solid #cc0000">';
        $out = $this->renderHTML(
            '<table cellpadding="2" style="border-collapse:collapse;border:1mm solid #0000ff">'
            . '<tr><td style="border-top-style:hidden">Nutmeg</td>'
            . $cell
            . 'Allspice</td></tr></table>'
            . '<table cellpadding="2" style="border-collapse:collapse;border-style:hidden">'
            . '<tr>'
            . $cell
            . 'Saffron</td>'
            . $cell
            . 'Sumac</td></tr></table>',
            120,
            'pdfua2',
        );
        $streams = $this->getPageStreams($out);
        $this->assertNotEmpty($streams);
        foreach ($streams as $stream) {
            $this->assertBalancedGraphicsState($stream);
            $this->assertStringContainsString('/Artifact', $stream);
            $this->assertSame(
                \substr_count($stream, ' BDC') + \substr_count($stream, ' BMC'),
                \substr_count($stream, 'EMC'),
            );
        }
    }
}
