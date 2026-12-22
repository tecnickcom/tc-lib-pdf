<?php

/**
 * SVGStyleCascadeTest.php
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

use PHPUnit\Framework\Attributes\DataProvider;

/**
 * Style declarations of SVG elements and the style stack.
 *
 * @category    Library
 * @package     Pdf
 * @author      Nicola Asuni <info@tecnick.com>
 * @copyright   2002-2026 Nicola Asuni - Tecnick.com LTD
 * @license     https://www.gnu.org/copyleft/lesser.html GNU-LGPL v3 (see LICENSE)
 * @link        https://github.com/tecnickcom/tc-lib-pdf
 */
class SVGStyleCascadeTest extends TestUtil
{
    private const string USE_SYMBOL =
        '@<svg xmlns="http://www.w3.org/2000/svg" xmlns:xlink="http://www.w3.org/1999/xlink" width="100" height="100">'
            . '<defs><symbol id="s" viewBox="0 0 10 10" fill-opacity="50%" stroke-opacity=".25" stroke-width="2px">'
            . '<rect width="10" height="10" fill="red" stroke="blue"/><g><circle cx="5" cy="5" r="3"/></g></symbol></defs>'
            . '<use xlink:href="#s" x="10" y="10" width="40" height="40" opacity="0.7"/>'
            . '<g fill-opacity="0.4"><use xlink:href="#s" x="50" y="50" width="20" height="20"/></g></svg>';

    /**
     * @throws \Throwable
     */
    private function render(string $svg): string
    {
        $pdf = new \Com\Tecnick\Pdf\Tcpdf('mm', true, false, false);
        $pdf->addPage();

        return $pdf->getSetSVG($pdf->addSVG($svg, 10, 10, 80, 80, 297));
    }

    /**
     * @throws \Throwable
     */
    private function getFillColor(string $style): string
    {
        $out = $this->render(
            '@<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 20 20">'
            . '<rect width="5" height="5" style="'
            . $style
            . '"/></svg>',
        );
        $matches = [];
        \preg_match_all('/([0-9.]+ [0-9.]+ [0-9.]+) rg/', $out, $matches);

        $colors = $matches[1] ?? [];

        return (string) \end($colors);
    }

    /**
     * @return array<string, array{string, string}>
     */
    public static function declarationProvider(): array
    {
        return [
            'single' => ['fill:blue', '0.000000 0.000000 1.000000'],
            'last wins' => ['fill:blue;fill:red', '1.000000 0.000000 0.000000'],
            'name case' => ['FILL:blue', '0.000000 0.000000 1.000000'],
            'important' => ['fill:yellow !important;fill:red', '1.000000 1.000000 0.000000'],
            'spaces' => ['  fill :  blue  ; stroke:red', '0.000000 0.000000 1.000000'],
            'inside another value' => ['font: 12px serif fill:red', '0.000000 0.000000 0.000000'],
            'longer name' => ['fill-rule:evenodd', '0.000000 0.000000 0.000000'],
        ];
    }

    /**
     * @throws \Throwable
     */
    #[DataProvider('declarationProvider')]
    public function testDeclarations(string $style, string $color): void
    {
        $this->assertSame($color, $this->getFillColor($style));
    }

    /**
     * A stylesheet rule and the style attribute of the same element.
     *
     * @throws \Throwable
     */
    public function testRuleAndAttribute(): void
    {
        $out = $this->render(
            '@<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 20 20">'
            . '<style>.a{fill:green;stroke:black} rect.b{fill:blue !important}</style>'
            . '<rect class="a" width="5" height="5"/>'
            . '<rect class="a" x="6" width="5" height="5" style="fill:red"/>'
            . '<rect class="a b" x="12" width="5" height="5" style="fill:red"/></svg>',
        );
        $matches = [];
        \preg_match_all('/([0-9.]+ [0-9.]+ [0-9.]+) rg/', $out, $matches);

        $this->assertSame(
            ['0.000000 0.501961 0.000000', '1.000000 0.000000 0.000000', '0.000000 0.000000 1.000000'],
            \array_values(\array_diff($matches[1] ?? [], ['0.000000 0.000000 0.000000'])),
        );
    }

    /**
     * Every style on the stack is normalized, so the parent style is read without being
     * normalized again.
     *
     * @throws \Throwable
     */
    public function testStyleStackHoldsNormalizedStyles(): void
    {
        $sources = [self::USE_SYMBOL];
        $files = \glob(\dirname(__DIR__) . '/examples/images/*.svg');
        foreach ($files === false ? [] : $files as $file) {
            $sources[] = $file;
        }

        $pdf = new SVGStyleStackProbe('mm', true, false, false);
        $pdf->addPage();
        foreach ($sources as $source) {
            $pdf->addSVG($source, 10, 10, 80, 80, 297);
        }

        $this->assertGreaterThan(100, $pdf->reads);
        $this->assertSame([], $pdf->unnormalized);
    }

    /**
     * The alpha attributes of a symbol apply to its content.
     *
     * @throws \Throwable
     */
    public function testUseOfSymbolWithAlphaAttributes(): void
    {
        $pdf = new \Com\Tecnick\Pdf\Tcpdf('mm', true, false, false);
        $pdf->addPage();
        $pdf->addSVG(self::USE_SYMBOL, 10, 10, 80, 80, 297);

        /** @var array<int, array{parms: array<string, mixed>}> $states */
        $states = $this->getObjectProperty($pdf->graph, 'extgstates');
        $alphas = [];
        foreach ($states as $state) {
            $alphas[] = [$state['parms']['ca'] ?? null, $state['parms']['CA'] ?? null];
        }

        $this->assertContains([0.5, null], $alphas);
        $this->assertContains([null, 0.25], $alphas);
    }
}
