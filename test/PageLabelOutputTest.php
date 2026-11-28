<?php

/**
 * PageLabelOutputTest.php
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

use Com\Tecnick\Pdf\Encrypt\Decrypt;
use Com\Tecnick\Pdf\Encrypt\Encrypt;
use Com\Tecnick\Pdf\Tcpdf;
use PHPUnit\Framework\Attributes\DataProvider;

/**
 * The /PageLabels entry of the document catalog.
 *
 * @since       2026-11-28
 * @category    Library
 * @package     Pdf
 * @author      Nicola Asuni <info@tecnick.com>
 * @copyright   2002-2026 Nicola Asuni - Tecnick.com LTD
 * @license     https://www.gnu.org/copyleft/lesser.html GNU-LGPL v3 (see LICENSE)
 * @link        https://github.com/tecnickcom/tc-lib-pdf
 */
class PageLabelOutputTest extends TestUtil
{
    public static function setUpBeforeClass(): void
    {
        self::setUpFontsPath();
    }

    /**
     * Returns an uncompressed document with the given number of pages.
     *
     * @throws \Throwable
     */
    private function getDocument(int $pages, string $mode = '', ?Encrypt $enc = null): Tcpdf
    {
        $pdf = new Tcpdf('mm', true, false, false, $mode, $enc);
        $pdf->setTitle('Page labels');
        $pdf->setLanguage('en');
        $font = $pdf->font->insert($pdf->pon, 'freesans', '', 12);
        for ($idx = 0; $idx < $pages; ++$idx) {
            $pdf->addPage();
            $pdf->page->addContent($font['out']);
            $pdf->addHTMLCell('<p>Page ' . ($idx + 1) . '</p>', 10, 10, 100);
        }

        return $pdf;
    }

    /**
     * Returns the catalog object of a document.
     */
    private function getCatalog(string $out): string
    {
        $match = [];
        $this->assertSame(1, \preg_match('/\n[0-9]+ 0 obj\n<< \/Type \/Catalog [^\n]*/', $out, $match));

        return $match[0] ?? '';
    }

    /**
     * Returns the /Nums array of the /PageLabels entry, or null without one.
     */
    private function getPageLabelNums(string $out): ?string
    {
        $match = [];
        if (\preg_match('/ \/PageLabels << \/Nums \[(.*?) \] >>/', $this->getCatalog($out), $match) !== 1) {
            return null;
        }

        return $match[1] ?? '';
    }

    /**
     * @throws \Throwable
     */
    public function testDocumentWithoutLabelsHasNoPageLabels(): void
    {
        $out = $this->getDocument(3)->getOutPDFString();

        $this->assertStringNotContainsString('/PageLabels', $out);
    }

    /**
     * @return array<string, array{0: array<int, array{'style'?: string, 'prefix'?: string, 'start'?: int}>, 1: string}>
     */
    public static function labelProvider(): array
    {
        return [
            'first page numbered from 3' => [[0 => ['start' => 3]], ' 0 << /S /D /St 3 >>'],
            'roman front matter then decimal' => [
                [0 => ['style' => 'r'], 2 => ['style' => 'D']],
                ' 0 << /S /r >> 2 << /S /D >>',
            ],
            'letters' => [
                [0 => ['style' => 'A', 'start' => 2], 1 => ['style' => 'a']],
                ' 0 << /S /A /St 2 >> 1 << /S /a >>',
            ],
            'upper roman' => [[0 => ['style' => 'R', 'start' => 4]], ' 0 << /S /R /St 4 >>'],
            'start above the PDF integer limit' => [[0 => ['start' => \PHP_INT_MAX]], ' 0 << /S /D /St 2147483647 >>'],
            'implicit first range' => [[2 => ['start' => 5]], ' 0 << /S /D >> 2 << /S /D /St 5 >>'],
            'prefix only' => [
                [0 => ['style' => '', 'prefix' => 'C'], 1 => ['start' => 3]],
                ' 0 << /P (' . "\xFE\xFF\x00C" . ') >> 1 << /S /D /St 3 >>',
            ],
        ];
    }

    /**
     * @param array<int, array{'style'?: string, 'prefix'?: string, 'start'?: int}> $labels
     *
     * @throws \Throwable
     */
    #[DataProvider('labelProvider')]
    public function testPageLabelsFollowThePages(array $labels, string $expected): void
    {
        $pdf = $this->getDocument(4);
        foreach ($labels as $pid => $label) {
            $pdf->page->setLabel($label, $pid);
        }

        $this->assertSame($expected, $this->getPageLabelNums($pdf->getOutPDFString()));
    }

    /**
     * @throws \Throwable
     */
    public function testLabelSetOnAddPageStartsARange(): void
    {
        $pdf = new Tcpdf('mm', true, false, false);
        $pdf->addPage();
        $pdf->addPage();
        $pdf->addPage(['label' => ['start' => 3]]);
        $pdf->addPage();

        $this->assertSame(' 0 << /S /D >> 2 << /S /D /St 3 >>', $this->getPageLabelNums($pdf->getOutPDFString()));
    }

    /**
     * @throws \Throwable
     */
    public function testLabelMovesWithItsPage(): void
    {
        $pdf = $this->getDocument(4);
        $pdf->page->setLabel(['style' => 'r'], 3);
        $pdf->page->move(3, 1);

        $this->assertSame(' 0 << /S /D >> 1 << /S /r >>', $this->getPageLabelNums($pdf->getOutPDFString()));
    }

    /**
     * @throws \Throwable
     */
    public function testPrefixIsEscapedAndEncoded(): void
    {
        $pdf = $this->getDocument(2);
        $pdf->page->setLabel(['prefix' => "A(\\)\u{00E8}-"], 0);

        $expected = "\xFE\xFF\x00A\x00\\(\x00\\\\\x00\\)\x00\xE8\x00-";
        $this->assertSame(' 0 << /S /D /P (' . $expected . ') >>', $this->getPageLabelNums($pdf->getOutPDFString()));
    }

    /**
     * @throws \Throwable
     */
    public function testPrefixIsEncryptedWithTheCatalogKey(): void
    {
        $fileid = \md5('page-label-encryption');
        $enc = new Encrypt(true, $fileid, 2, ['print'], 'user', 'owner');
        $pdf = $this->getDocument(2, '', $enc);
        $pdf->page->setLabel(['prefix' => 'Secret'], 0);

        $out = $pdf->getOutPDFString();
        $plain = "\xFE\xFF\x00S\x00e\x00c\x00r\x00e\x00t";
        $this->assertStringNotContainsString($plain, $out);

        // The encrypted string can hold any byte, line feeds included.
        $match = [];
        $this->assertSame(1, \preg_match(
            '/\n([0-9]+) 0 obj\n<< \/Type \/Catalog .*? \/PageLabels << \/Nums \[ 0 << \/S \/D \/P \(((?:\\\\.|[^\\\\)])*)\) >> \] >>/s',
            $out,
            $match,
        ));
        $oid = (int) ($match[1] ?? 0);
        $data = \strtr($match[2] ?? '', ['\\)' => ')', '\\(' => '(', '\\\\' => '\\', '\\r' => "\r"]);

        $dec = new Decrypt($enc->getEncryptionData());
        $this->assertTrue($dec->authenticate('user'));
        $this->assertSame($plain, $dec->decryptString($data, $oid));
    }

    /**
     * @throws \Throwable
     */
    public function testCatalogIsRebuiltWithTheSameLabels(): void
    {
        $pdf = new TestableOutput();
        $pdf->addPage();
        $pdf->addPage(['label' => ['style' => 'R', 'prefix' => 'P-', 'start' => 2]]);

        $pdf->exposeGetOutPDFBody();
        $first = $this->getCatalog("\n" . $pdf->exposeBuildCatalogObject(77));
        $second = $this->getCatalog("\n" . $pdf->exposeBuildCatalogObject(77));

        $this->assertStringContainsString('/PageLabels << /Nums [ 0 << /S /D >> 1 << /S /R /P ', $first);
        $this->assertSame($first, $second);
    }

    /**
     * @return array<string, array{0: string}>
     */
    public static function conformanceModeProvider(): array
    {
        return [
            'pdfa1b' => ['pdfa1b'],
            'pdfa2u' => ['pdfa2u'],
            'pdfa3b' => ['pdfa3b'],
            'pdfx' => ['pdfx'],
            'pdfua1' => ['pdfua1'],
            'pdfua2' => ['pdfua2'],
        ];
    }

    /**
     * @throws \Throwable
     */
    #[DataProvider('conformanceModeProvider')]
    public function testPageLabelsAreWrittenInConformanceModes(string $mode): void
    {
        $pdf = $this->getDocument(3, $mode);
        $pdf->page->setLabel(['style' => 'r'], 0);
        $pdf->page->setLabel(['start' => 1], 1);

        $this->assertSame(' 0 << /S /r >> 1 << /S /D >>', $this->getPageLabelNums($pdf->getOutPDFString()));
    }
}
