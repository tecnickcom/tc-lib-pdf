<?php

/**
 * PreparedTextCacheTest.php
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
 * The cached result of prepareText() equals the result computed with the current settings.
 *
 * @category    Library
 * @package     Pdf
 * @author      Nicola Asuni <info@tecnick.com>
 * @copyright   2002-2026 Nicola Asuni - Tecnick.com LTD
 * @license     https://www.gnu.org/copyleft/lesser.html GNU-LGPL v3 (see LICENSE)
 * @link        https://github.com/tecnickcom/tc-lib-pdf
 */
class PreparedTextCacheTest extends TestUtil
{
    /**
     * @throws \Throwable
     */
    private function getDocument(string $mode = ''): TestableText
    {
        $pdf = new TestableText('mm', true, false, false, $mode);
        $pdf->setTitle('Prepared text');
        $pdf->setLanguage('en-US');
        $pdf->font->insert($pdf->pon, 'freesans', '', 12);
        $pdf->addPage();

        return $pdf;
    }

    /**
     * @return array<string, array{string, \Closure(TestableText): void}>
     */
    public static function settingProvider(): array
    {
        return [
            'hyphenation patterns' => [
                'hyphen hyphen hyphen',
                static function (TestableText $pdf): void {
                    $pdf->setTexHyphenPatterns(['hyphen' => 'hy3phen']);
                },
            ],
            'zero width break points' => [
                'path/to/a/file.txt',
                static function (TestableText $pdf): void {
                    $pdf->enableZeroWidthBreakPoints(true);
                },
            ],
            'ideographic breaks' => [
                "\u{4E2D}\u{6587}\u{5B57}",
                static function (TestableText $pdf): void {
                    $pdf->enableIdeographicBreaks(false);
                },
            ],
            'hyphen breaks' => [
                'well-known self-evident',
                static function (TestableText $pdf): void {
                    $pdf->enableHyphenBreaks(false);
                },
            ],
        ];
    }

    /**
     * @param \Closure(TestableText): void $change
     *
     * @throws \Throwable
     */
    #[DataProvider('settingProvider')]
    public function testSettingChangeClearsTheCache(string $txt, \Closure $change): void
    {
        $pdf = $this->getDocument();
        $before = $pdf->exposePrepareTextWithBidi($txt);
        $change($pdf);
        $after = $pdf->exposePrepareTextWithBidi($txt);

        $fresh = $this->getDocument();
        $change($fresh);

        $this->assertNotSame($before, $after);
        $this->assertSame($fresh->exposePrepareTextWithBidi($txt), $after);
    }

    /**
     * Text without a strong character takes the document default direction.
     *
     * @throws \Throwable
     */
    public function testDefaultDirectionChange(): void
    {
        $pdf = $this->getDocument();
        $this->assertFalse($pdf->exposePrepareTextWithDir('12.50 - 3')[3]);
        $pdf->setRTL(true);
        $this->assertTrue($pdf->exposePrepareTextWithDir('12.50 - 3')[3]);
        $this->assertFalse($pdf->exposePrepareTextWithDir('12.50 - 3', 'L')[3]);
    }

    /**
     * @throws \Throwable
     */
    public function testForcedDirection(): void
    {
        $pdf = $this->getDocument();
        $txt = "abc \u{05D0}\u{05D1} 12";
        $auto = $pdf->exposePrepareTextWithBidi($txt);
        $rtl = $pdf->exposePrepareTextWithBidi($txt, 'R');

        $this->assertFalse($auto[3]);
        $this->assertTrue($rtl[3]);
        $this->assertNotSame($auto[4], $rtl[4]);
        $this->assertSame($this->getDocument()->exposePrepareTextWithBidi($txt, 'R'), $rtl);
        $this->assertSame($auto, $pdf->exposePrepareTextWithBidi($txt));
    }

    /**
     * Left-to-right text gets no Bidi levels, with or without a forced left-to-right
     * direction, and keeps its line break controls.
     *
     * @throws \Throwable
     */
    public function testLeftToRightText(): void
    {
        $pdf = $this->getDocument();
        $txt = "ab\u{00AD}c\u{200B}d\te\nf";
        foreach (['', 'L'] as $dir) {
            [$clean, $ordarr, , $baseRtl, $bidi] = $pdf->exposePrepareTextWithBidi($txt, $dir);
            $this->assertSame("abc\u{200B}d\te\nf", $clean);
            $this->assertSame([0x61, 0x62, 0x63, 0x200B, 0x64, 0x09, 0x65, 0x0A, 0x66], $ordarr);
            $this->assertFalse($baseRtl);
            $this->assertSame(['level' => [], 'pel' => []], $bidi);
        }
    }

    /**
     * @throws \Throwable
     */
    public function testFontSizeChange(): void
    {
        $pdf = $this->getDocument();
        $small = $pdf->exposePrepareText('AAAA BBBB')[2]['totwidth'];
        $pdf->font->insert($pdf->pon, 'freesans', '', 24);
        $large = $pdf->exposePrepareText('AAAA BBBB')[2]['totwidth'];
        $pdf->font->popLastFont();

        $this->assertEqualsWithDelta(2 * $small, $large, 0.0001);
        $this->assertSame($small, $pdf->exposePrepareText('AAAA BBBB')[2]['totwidth']);
    }

    /**
     * The HTML text keeps the soft hyphen, the plain text drops it.
     *
     * @throws \Throwable
     */
    public function testSoftHyphenInHTMLAndPlainText(): void
    {
        $pdf = $this->getDocument();
        $txt = "hy\u{00AD}phen";
        $html = $pdf->exposePrepareHTMLText($txt);
        $plain = $pdf->exposePrepareText($txt);

        $this->assertSame($txt, $html[0]);
        $this->assertSame('hyphen', $plain[0]);
        $this->assertSame($html, $pdf->exposePrepareHTMLText($txt));
        $this->assertSame($plain, $pdf->exposePrepareText($txt));
    }

    /**
     * A cached result reports the warnings raised when it was computed.
     *
     * @throws \Throwable
     */
    public function testCachedResultRepeatsTheWarnings(): void
    {
        $pdf = $this->getDocument('pdfua1');
        $first = $pdf->exposePrepareText("A\u{540D}B");
        $warnings = $pdf->getWarnings();
        $this->assertCount(1, $warnings);

        $this->setObjectProperty($pdf, 'warnings', []);
        $this->assertSame($first, $pdf->exposePrepareText("A\u{540D}B"));
        $this->assertSame($warnings, $pdf->getWarnings());
    }

    /**
     * @throws \Throwable
     */
    public function testCacheIsBounded(): void
    {
        $pdf = $this->getDocument();
        for ($idx = 0; $idx < 200; ++$idx) {
            $pdf->exposePrepareText('text ' . $idx);
        }

        /** @var array<string, mixed> $cache */
        $cache = $this->getObjectProperty($pdf, 'preparedText');
        $this->assertLessThanOrEqual(64, \count($cache));
        $this->assertNotSame([], $cache);
    }

    /**
     * Return the total key length of the prepared text cache and its recorded total.
     *
     * @return array{int, int}
     *
     * @throws \Throwable
     */
    private function getCacheBytes(TestableText $pdf): array
    {
        /** @var array<string, mixed> $cache */
        $cache = $this->getObjectProperty($pdf, 'preparedText');
        $total = 0;
        foreach (\array_keys($cache) as $key) {
            $total += \strlen($key);
        }

        /** @var int $recorded */
        $recorded = $this->getObjectProperty($pdf, 'preparedTextBytes');

        return [$total, $recorded];
    }

    /**
     * @throws \Throwable
     */
    public function testCacheIsBoundedBySize(): void
    {
        $pdf = $this->getDocument();
        $line = \str_repeat('Meadow larks sing at dawn. ', 110);
        for ($idx = 0; $idx < 12; ++$idx) {
            $pdf->exposePrepareText($idx . ' ' . $line);
            [$total, $recorded] = $this->getCacheBytes($pdf);
            $this->assertSame($total, $recorded);
            $this->assertLessThanOrEqual(16384, $total);
            $this->assertGreaterThan(0, $total);
        }
    }

    /**
     * @throws \Throwable
     */
    public function testLongTextIsNotCached(): void
    {
        $pdf = $this->getDocument();
        $pdf->exposePrepareText('short');
        $text = \str_repeat('Granite cliffs above the bay. ', 600);
        $first = $pdf->exposePrepareText($text);

        /** @var array<string, mixed> $cache */
        $cache = $this->getObjectProperty($pdf, 'preparedText');
        $this->assertCount(1, $cache);
        $this->assertStringEndsWith('|short', (string) \array_key_first($cache));
        $this->assertSame($first, $pdf->exposePrepareText($text));
    }

    /**
     * @throws \Throwable
     */
    public function testSettingChangeResetsTheCacheSize(): void
    {
        $pdf = $this->getDocument();
        $pdf->exposePrepareText('river stones');
        $this->assertGreaterThan(0, $this->getCacheBytes($pdf)[1]);

        $pdf->enableHyphenBreaks(false);
        $this->assertSame([0, 0], $this->getCacheBytes($pdf));
    }
}
