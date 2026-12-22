<?php

/**
 * HTMLTableHeadHeightCacheTest.php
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
 * Height estimates of repeated table heads and their cache.
 *
 * @category    Library
 * @package     Pdf
 * @author      Nicola Asuni <info@tecnick.com>
 * @copyright   2002-2026 Nicola Asuni - Tecnick.com LTD
 * @license     https://www.gnu.org/copyleft/lesser.html GNU-LGPL v3 (see LICENSE)
 * @link        https://github.com/tecnickcom/tc-lib-pdf
 */
class HTMLTableHeadHeightCacheTest extends TestUtil
{
    private const string THEAD = '<table cellpadding="2"><tr><th>H1</th><th>H2</th></tr></table>';

    #[\Override]
    public static function setUpBeforeClass(): void
    {
        self::setUpFontsPath();
    }

    /**
     * Returns a probe with the helvetica font, a page and a cell context.
     *
     * @throws \Throwable
     */
    private function getProbe(): TestableHTML
    {
        $obj = new TestableHTML();
        $this->initFontAndPage($obj);
        $obj->exposeInitHTMLCellContext(0.0, 0.0, 80.0, 0.0);

        return $obj;
    }

    /**
     * Select helvetica at the given size.
     *
     * @throws \Throwable
     */
    private function setFontSize(TestableHTML $obj, float $size): void
    {
        /** @var \Com\Tecnick\Pdf\Font\Stack $font */
        $font = $this->getObjectProperty($obj, 'font');
        /** @var int $pon */
        $pon = $this->getObjectProperty($obj, 'pon');
        $fontfile = (string) \realpath(__DIR__
        . '/../vendor/tecnickcom/tc-lib-pdf-font/target/fonts/core/helvetica.json');
        $font->insert($pon, 'helvetica', '', $size, null, null, $fontfile);
        $this->setObjectProperty($obj, 'pon', $pon);
    }

    /**
     * Set a DOM with a table node in the probe render context and return the key of
     * the table node.
     *
     * @throws \Throwable
     */
    private function setTableDom(TestableHTML $obj, string $html): int
    {
        $dom = $obj->exposeGetHTMLDOM($html);
        $obj->exposeSetHTMLDom($dom);
        foreach ($dom as $key => $node) {
            if ($node['tag'] && $node['opening'] && $node['value'] === 'table') {
                return $key;
            }
        }

        $this->fail('Missing table node.');
    }

    /**
     * Returns the number of cached head heights in the probe render context.
     */
    private function countCached(TestableHTML $obj): int
    {
        $hrc = $obj->exposeGetHTMLRenderContext();

        return \count($hrc['theadheightcache'] ?? []);
    }

    /**
     * @throws \Throwable
     */
    public function testRepeatedEstimateReusesCachedHeight(): void
    {
        $obj = $this->getProbe();

        $first = $obj->exposeEstimateHTMLTableHeadHeight(self::THEAD);
        $second = $obj->exposeEstimateHTMLTableHeadHeight(self::THEAD);

        $this->assertGreaterThan(0.0, $first);
        $this->assertSame($first, $second);
        $this->assertSame(1, $this->countCached($obj));
    }

    /**
     * @throws \Throwable
     */
    public function testEstimateFollowsActiveFontSize(): void
    {
        $obj = $this->getProbe();

        $small = $obj->exposeEstimateHTMLTableHeadHeight(self::THEAD);
        $this->setFontSize($obj, 20);
        $large = $obj->exposeEstimateHTMLTableHeadHeight(self::THEAD);

        $this->assertGreaterThan($small, $large);
        $this->assertSame(2, $this->countCached($obj));
    }

    /**
     * @throws \Throwable
     */
    public function testEstimateKeepsHeadsApart(): void
    {
        $obj = $this->getProbe();

        $one = $obj->exposeEstimateHTMLTableHeadHeight(self::THEAD);
        $two = $obj->exposeEstimateHTMLTableHeadHeight(
            '<table cellpadding="2"><tr><th>H1</th></tr><tr><th>H2</th></tr></table>',
        );

        $this->assertGreaterThan($one, $two);
        $this->assertSame(2, $this->countCached($obj));
    }

    /**
     * @throws \Throwable
     */
    public function testTableFontKeysTheCacheWhateverTheActiveFont(): void
    {
        $obj = $this->getProbe();
        $tablekey = $this->setTableDom($obj, '<table style="font-size:14pt"><tr><td>x</td></tr></table>');

        $first = $obj->exposeEstimateHTMLTableHeadHeight(self::THEAD, $tablekey);
        $this->setFontSize($obj, 20);
        $second = $obj->exposeEstimateHTMLTableHeadHeight(self::THEAD, $tablekey);

        $this->assertGreaterThan(0.0, $first);
        $this->assertSame($first, $second);
        $this->assertSame(1, $this->countCached($obj));
        $this->assertSame(20.0, $obj->font->getCurrentFont()['size']);
    }

    /**
     * @throws \Throwable
     */
    public function testEmptyHeadIsNotCached(): void
    {
        $obj = $this->getProbe();

        $this->assertSame(0.0, $obj->exposeEstimateHTMLTableHeadHeight(''));
        $this->assertSame(0, $this->countCached($obj));
    }

    /**
     * @return array<string, array{0: string, 1: float}>
     */
    public static function replayBottomFrameProvider(): array
    {
        // 6px = 1.5875 mm: the separate frame is the table border; in the collapse model
        // the replayed head has no bottom outer edge (frame half and cell half).
        return [
            'separate' => ['border-bottom:6px solid #000', 1.5875],
            'collapse' => ['border-collapse:collapse;border-bottom:6px solid #000', 1.5875],
        ];
    }

    /**
     * @throws \Throwable
     */
    #[\PHPUnit\Framework\Attributes\DataProvider('replayBottomFrameProvider')]
    public function testRepeatedHeadEstimateHasNoBottomFrame(string $style, float $frame): void
    {
        $obj = $this->getProbe();
        $head = '<table cellpadding="2" style="' . $style . '"><tr><th>Bay</th><th>Load</th></tr></table>';
        $replay = \str_replace('<table', '<table data-tcpdf-headreplay="1"', $head);

        $full = $obj->exposeEstimateHTMLTableHeadHeight($head);
        $this->assertEqualsWithDelta($full - $frame, $obj->exposeEstimateHTMLTableHeadHeight($replay), 0.0001);
    }
}
