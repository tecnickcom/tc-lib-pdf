<?php

/**
 * TcpdfImporterFacadeTest.php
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

use Com\Tecnick\Pdf\Import\DictParser;
use Com\Tecnick\Pdf\Import\ImportPageOutOfRangeException;
use Com\Tecnick\Pdf\Import\ImportResourceLimitException;
use Com\Tecnick\Pdf\Import\ImportSourceNotFoundException;
use Com\Tecnick\Pdf\Import\ImportUnsupportedFeatureException;
use Com\Tecnick\Pdf\Import\PageTemplate;
use Com\Tecnick\Pdf\Import\SourceDocument;
use Com\Tecnick\Pdf\Tcpdf;
use PHPUnit\Framework\TestCase;

/**
 * Integration tests for the PDF import facade methods on Tcpdf.
 */
class TcpdfImporterFacadeTest extends TestCase
{
    /** Path to the single-page test fixture. */
    private string $simplePdf;

    /** Path to the two-page test fixture with a shared font. */
    private string $multipagePdf;

    /** Path to a fixture with explicit Media/Crop/Bleed/Trim/Art boxes. */
    private string $boxOptionsPdf;

    /** Path to a fixture with /Rotate 90 on the page dictionary. */
    private string $rotatedPdf;

    /** Path to a fixture containing alpha/blend ExtGState content. */
    private string $transparencyPdf;

    /** Path to a fixture with an /Encrypt trailer entry. */
    private string $encryptedPdf;

    /** Path to a fixture with escaped names in resource keys, content and objects. */
    private string $escapedNamesPdf;

    /**
     * @throws \Throwable
     */
    #[\Override]
    protected function setUp(): void
    {
        if (!\defined('K_PATH_FONTS')) {
            $fonts = (string) \realpath(__DIR__ . '/../vendor/tecnickcom/tc-lib-pdf-font/target/fonts');
            \define('K_PATH_FONTS', $fonts);
        }

        $this->simplePdf = __DIR__ . '/fixtures/simple_import.pdf';
        $this->multipagePdf = __DIR__ . '/fixtures/multipage_import.pdf';
        $this->boxOptionsPdf = __DIR__ . '/fixtures/box_options_import.pdf';
        $this->rotatedPdf = __DIR__ . '/fixtures/rotated_import.pdf';
        $this->transparencyPdf = __DIR__ . '/fixtures/transparency_import.pdf';
        $this->encryptedPdf = __DIR__ . '/fixtures/encrypted_import_stub.pdf';
        $this->escapedNamesPdf = __DIR__ . '/fixtures/escaped_names_import.pdf';
    }

    // ------------------------------------------------------------------ helpers

    /**
     * @throws \Throwable
     */
    private function makePdf(): Tcpdf
    {
        $pdf = new Tcpdf();
        // A default font must be inserted before any addPage call so that
        // setPageContext / getOutCurrentFont does not receive a null font key.
        $pdf->font->insert($pdf->pon, 'helvetica', '', 12);
        return $pdf;
    }

    /**
     * @throws \Throwable
     */
    private function makePdfWithMode(string $mode): Tcpdf
    {
        $pdf = new Tcpdf(mode: $mode);
        // PDF/X and PDF/UA require a document title; without one the output warns.
        $pdf->setTitle('Conformance test document');
        $pdf->font->insert($pdf->pon, 'helvetica', '', 12);
        return $pdf;
    }

    /**
     * @throws \Throwable
     */
    private function getPdfVersion(Tcpdf $pdf): string
    {
        $ref = new \ReflectionClass($pdf);
        while ($ref !== false) {
            if ($ref->hasProperty('pdfver')) {
                $prop = $ref->getProperty('pdfver');
                return $this->stringValue($prop->getValue($pdf));
            }

            $ref = $ref->getParentClass();
        }

        return '';
    }

    private function stringValue(mixed $value): string
    {
        return \is_string($value) ? $value : '';
    }

    /**
     * Build a one-page PDF whose objects form a chain of indirect /Length references.
     *
     * @param int $chain Number of chained stream objects.
     */
    private function buildLengthChainPdf(int $chain): string
    {
        $bodies = [
            1 => '<< /Type /Catalog /Pages 2 0 R >>',
            2 => '<< /Type /Pages /Kids [3 0 R] /Count 1 >>',
            3 => '<< /Type /Page /Parent 2 0 R /MediaBox [0 0 200 200] /Resources << >> /Contents 4 0 R >>',
        ];

        for ($idx = 0; $idx < $chain; ++$idx) {
            $bodies[4 + $idx] = '<< /Length ' . (5 + $idx) . " 0 R >>\nstream\nab\nendstream";
        }

        $bodies[4 + $chain] = '2';

        $pdf = "%PDF-1.7\n";
        $offsets = [];
        foreach ($bodies as $num => $body) {
            $offsets[$num] = \strlen($pdf);
            $pdf .= $num . " 0 obj\n" . $body . "\nendobj\n";
        }

        $xrefStart = \strlen($pdf);
        $size = \count($bodies) + 1;
        $pdf .= "xref\n0 " . $size . "\n0000000000 65535 f \n";
        foreach (\array_keys($bodies) as $num) {
            $pdf .= \sprintf("%010d 00000 n \n", $offsets[$num]);
        }

        return $pdf . "trailer\n<< /Size " . $size . " /Root 1 0 R >>\nstartxref\n" . $xrefStart . "\n%%EOF";
    }

    /**
     * Build a one-page PDF whose /Contents points to a dictionary that holds no stream.
     */
    private function buildUnextractableContentsPdf(): string
    {
        $bodies = [
            1 => '<< /Type /Catalog /Pages 2 0 R >>',
            2 => '<< /Type /Pages /Kids [3 0 R] /Count 1 >>',
            3 => '<< /Type /Page /Parent 2 0 R /MediaBox [0 0 200 200] /Resources << >> /Contents 4 0 R >>',
            4 => '<< /Type /Metadata >>',
        ];

        $pdf = "%PDF-1.7\n";
        $offsets = [];
        foreach ($bodies as $num => $body) {
            $offsets[$num] = \strlen($pdf);
            $pdf .= $num . " 0 obj\n" . $body . "\nendobj\n";
        }

        $xrefStart = \strlen($pdf);
        $size = \count($bodies) + 1;
        $pdf .= "xref\n0 " . $size . "\n0000000000 65535 f \n";
        foreach (\array_keys($bodies) as $num) {
            $pdf .= \sprintf("%010d 00000 n \n", $offsets[$num]);
        }

        return $pdf . "trailer\n<< /Size " . $size . " /Root 1 0 R >>\nstartxref\n" . $xrefStart . "\n%%EOF";
    }

    /**
     * Build a minimal one-page PDF whose /Contents is a single LZW stream.
     */
    private function buildLzwContentPdf(): string
    {
        $stream = $this->lzwEncode("BT /F1 12 Tf 20 160 Td (LZW) Tj ET\n");

        $objects = [];
        $objects[] = '1 0 obj << /Type /Catalog /Pages 2 0 R >> endobj' . "\n";
        $objects[] = '2 0 obj << /Type /Pages /Kids [3 0 R] /Count 1 >> endobj' . "\n";
        $objects[] =
            '3 0 obj << /Type /Page /Parent 2 0 R /MediaBox [0 0 200 200] '
            . '/Resources << /Font << /F1 5 0 R >> >> /Contents 4 0 R >> endobj'
            . "\n";
        $objects[] =
            '4 0 obj << /Length '
            . \strlen($stream)
            . ' /Filter /LZWDecode >> stream'
            . "\n"
            . $stream
            . "\n"
            . 'endstream endobj'
            . "\n";
        $objects[] = '5 0 obj << /Type /Font /Subtype /Type1 /BaseFont /Helvetica >> endobj' . "\n";

        $pdf = "%PDF-1.4\n";
        $offsets = [0 => 0];

        foreach ($objects as $idx => $obj) {
            $offsets[$idx + 1] = \strlen($pdf);
            $pdf .= $obj;
        }

        $xrefOffset = \strlen($pdf);
        $pdf .= 'xref' . "\n";
        $pdf .= '0 6' . "\n";
        $pdf .= '0000000000 65535 f ' . "\n";
        for ($objNum = 1; $objNum <= 5; ++$objNum) {
            $pdf .= \sprintf('%010d 00000 n ' . "\n", $offsets[$objNum] ?? 0);
        }

        $pdf .= 'trailer << /Size 6 /Root 1 0 R >>' . "\n";
        $pdf .= 'startxref' . "\n";
        $pdf .= $xrefOffset . "\n";
        return $pdf . ('%%EOF' . "\n");
    }

    /**
     * Encode data with the PDF variant of LZW (9 to 12 bit codes, early change).
     */
    private function lzwEncode(string $data): string
    {
        $dict = [];
        for ($idx = 0; $idx < 256; ++$idx) {
            $dict[\chr($idx)] = $idx;
        }

        $next = 258;
        $width = 9;
        $out = '';
        $buffer = 0;
        $bits = 0;
        $emit = static function (int $code) use (&$out, &$buffer, &$bits, &$width): void {
            $buffer = ($buffer << $width) | $code;
            $bits += $width;
            while ($bits >= 8) {
                $bits -= 8;
                $out .= \chr(($buffer >> $bits) & 0xFF);
            }
        };

        $emit(256);
        $word = '';
        for ($idx = 0, $len = \strlen($data); $idx < $len; ++$idx) {
            $char = $data[$idx];
            if (isset($dict[$word . $char])) {
                $word .= $char;
                continue;
            }

            $emit((int) ($dict[$word] ?? 0));
            $dict[$word . $char] = $next;
            ++$next;
            $width = $this->lzwCodeWidth($next);
            $word = $char;
        }

        if ($word !== '') {
            $emit((int) ($dict[$word] ?? 0));
        }

        $emit(257);
        if ($bits > 0) {
            $out .= \chr(($buffer << (8 - $bits)) & 0xFF);
        }

        return $out;
    }

    /**
     * Code width in bits for the next LZW code, with the PDF early change.
     */
    private function lzwCodeWidth(int $next): int
    {
        return match (true) {
            ($next + 1) > 2048 => 12,
            ($next + 1) > 1024 => 11,
            ($next + 1) > 512 => 10,
            default => 9,
        };
    }

    /**
     * Concatenate every Flate stream of a document after inflating it.
     */
    private function inflateStreams(string $raw): string
    {
        $out = '';
        $offset = 0;
        while (($start = \strpos($raw, "stream\n", $offset)) !== false) {
            $end = \strpos($raw, "\nendstream", $start);
            if ($end === false) {
                break;
            }

            $data = \substr($raw, $start + 7, $end - $start - 7);
            $offset = $end + 10;

            \set_error_handler(static fn(): bool => true);
            try {
                $inflated = \gzuncompress($data);
            } finally {
                \restore_error_handler();
            }

            if (\is_string($inflated)) {
                $out .= $inflated;
            }
        }

        return $out;
    }

    /**
     * Build a minimal one-page PDF whose /Contents is an array of two Flate streams.
     */
    private function buildMultiContentFlatePdf(): string
    {
        $streamA = \gzcompress("BT /F1 12 Tf 20 160 Td (A) Tj ET\n");
        $streamB = \gzcompress("BT /F1 12 Tf 20 140 Td (B) Tj ET\n");
        self::assertNotFalse($streamA);
        self::assertNotFalse($streamB);

        $objects = [];
        $objects[] = '1 0 obj << /Type /Catalog /Pages 2 0 R >> endobj' . "\n";
        $objects[] = '2 0 obj << /Type /Pages /Kids [3 0 R] /Count 1 >> endobj' . "\n";
        $objects[] =
            '3 0 obj << /Type /Page /Parent 2 0 R /MediaBox [0 0 200 200] '
            . '/Resources << /Font << /F1 6 0 R >> >> /Contents [4 0 R 5 0 R] >> endobj'
            . "\n";
        $objects[] =
            '4 0 obj << /Length '
            . \strlen($streamA)
            . ' /Filter /FlateDecode >> stream'
            . "\n"
            . $streamA
            . "\n"
            . 'endstream endobj'
            . "\n";
        $objects[] =
            '5 0 obj << /Length '
            . \strlen($streamB)
            . ' /Filter /FlateDecode >> stream'
            . "\n"
            . $streamB
            . "\n"
            . 'endstream endobj'
            . "\n";
        $objects[] = '6 0 obj << /Type /Font /Subtype /Type1 /BaseFont /Helvetica >> endobj' . "\n";

        $pdf = "%PDF-1.4\n";
        $offsets = [0 => 0];

        foreach ($objects as $idx => $obj) {
            $objNum = $idx + 1;
            $offsets[$objNum] = \strlen($pdf);
            $pdf .= $obj;
        }

        $xrefOffset = \strlen($pdf);
        $pdf .= 'xref' . "\n";
        $pdf .= '0 7' . "\n";
        $pdf .= '0000000000 65535 f ' . "\n";
        for ($objNum = 1; $objNum <= 6; ++$objNum) {
            $offset = $offsets[$objNum] ?? 0;
            $pdf .= \sprintf('%010d 00000 n ' . "\n", $offset);
        }

        $pdf .= 'trailer << /Size 7 /Root 1 0 R >>' . "\n";
        $pdf .= 'startxref' . "\n";
        $pdf .= $xrefOffset . "\n";
        $pdf .= '%%EOF' . "\n";

        return $pdf;
    }

    // ------------------------------------------------------------------ setImportSourceFile / setImportSourceData

    /**
     * @throws \Throwable
     */
    public function testSetImportSourceFileReturnsNonEmptyId(): void
    {
        $pdf = $this->makePdf();
        $srcId = $pdf->setImportSourceFile($this->simplePdf);
        $this->assertNotEmpty($srcId);
    }

    /**
     * @throws \Throwable
     */
    public function testSetImportSourceDataReturnsNonEmptyId(): void
    {
        $pdf = $this->makePdf();
        $data = (string) \file_get_contents($this->simplePdf);
        $srcId = $pdf->setImportSourceData($data);
        $this->assertNotEmpty($srcId);
    }

    /**
     * @throws \Throwable
     */
    public function testSetImportSourceFileThrowsForMissingFile(): void
    {
        $pdf = $this->makePdf();
        $this->expectException(ImportSourceNotFoundException::class);
        $pdf->setImportSourceFile('/nonexistent/path.pdf');
    }

    /**
     * @throws \Throwable
     */
    public function testSetImportSourceFileReportsPathOutsideAllowlistAsNotFound(): void
    {
        $allowed = (string) \realpath(__DIR__ . '/../src');
        $pdf = new Tcpdf('mm', true, false, true, '', null, ['allowedPaths' => [$allowed]]);
        $this->expectException(ImportSourceNotFoundException::class);
        $this->expectExceptionMessageMatches('/^Source PDF file not found or not readable: /');
        $pdf->setImportSourceFile($this->simplePdf);
    }

    /**
     * @throws \Throwable
     */
    public function testSetImportSourceFileThrowsForEncryptedPdf(): void
    {
        $pdf = $this->makePdf();
        $this->expectException(ImportUnsupportedFeatureException::class);
        $this->expectExceptionMessageMatches('/' . preg_quote('encrypted PDF', '/') . '/');
        $pdf->setImportSourceFile($this->encryptedPdf);
    }

    /**
     * @throws \Throwable
     */
    public function testSetImportSourceFileWithPasswordThrowsActionableEncryptedError(): void
    {
        $pdf = $this->makePdf();
        $this->expectException(ImportUnsupportedFeatureException::class);
        $this->expectExceptionMessageMatches('/' . preg_quote('password-based import is not supported', '/') . '/');
        $pdf->setImportSourceFile($this->encryptedPdf, ['password' => 'secret']);
    }

    // ------------------------------------------------------------------ getSourcePageCount

    /**
     * @throws \Throwable
     */
    public function testGetSourcePageCountSimple(): void
    {
        $pdf = $this->makePdf();
        $srcId = $pdf->setImportSourceFile($this->simplePdf);
        $this->assertSame(1, $pdf->getSourcePageCount($srcId));
    }

    /**
     * @throws \Throwable
     */
    public function testGetSourcePageCountMultipage(): void
    {
        $pdf = $this->makePdf();
        $srcId = $pdf->setImportSourceFile($this->multipagePdf);
        $this->assertSame(2, $pdf->getSourcePageCount($srcId));
    }

    // ------------------------------------------------------------------ importPage / importPages

    /**
     * @throws \Throwable
     */
    public function testImportPageReturnsPageTemplate(): void
    {
        $pdf = $this->makePdf();
        $srcId = $pdf->setImportSourceFile($this->simplePdf);
        $tpl = $pdf->importPage($srcId, 1);
        $this->assertInstanceOf(PageTemplate::class, $tpl);
        $this->assertGreaterThan(0.0, $tpl->getWidth());
        $this->assertGreaterThan(0.0, $tpl->getHeight());
    }

    /**
     * @throws \Throwable
     */
    public function testImportPageThrowsForOutOfRange(): void
    {
        $pdf = $this->makePdf();
        $srcId = $pdf->setImportSourceFile($this->simplePdf);
        $this->expectException(ImportPageOutOfRangeException::class);
        $pdf->importPage($srcId, 99);
    }

    /**
     * @throws \Throwable
     */
    public function testImportPageUsesTrimBoxWhenRequested(): void
    {
        $pdf = $this->makePdf();
        $srcId = $pdf->setImportSourceFile($this->boxOptionsPdf);
        $tpl = $pdf->importPage($srcId, 1, ['box' => 'TrimBox']);
        $this->assertEqualsWithDelta(460.0, $tpl->getWidth(), 0.01);
        $this->assertEqualsWithDelta(660.0, $tpl->getHeight(), 0.01);
    }

    /**
     * @throws \Throwable
     */
    public function testImportPageUsesArtBoxWhenRequested(): void
    {
        $pdf = $this->makePdf();
        $srcId = $pdf->setImportSourceFile($this->boxOptionsPdf);
        $tpl = $pdf->importPage($srcId, 1, ['box' => 'ArtBox']);
        $this->assertEqualsWithDelta(440.0, $tpl->getWidth(), 0.01);
        $this->assertEqualsWithDelta(640.0, $tpl->getHeight(), 0.01);
    }

    /**
     * @throws \Throwable
     */
    public function testImportPageRespectsRotationByDefault(): void
    {
        $pdf = $this->makePdf();
        $srcId = $pdf->setImportSourceFile($this->rotatedPdf);
        $tpl = $pdf->importPage($srcId, 1);
        $this->assertSame(90, $tpl->getRotation());
        $this->assertGreaterThan($tpl->getHeight(), $tpl->getWidth());
        $this->assertEqualsWithDelta(500.0, $tpl->getWidth(), 0.01);
        $this->assertEqualsWithDelta(300.0, $tpl->getHeight(), 0.01);
    }

    /**
     * @throws \Throwable
     */
    public function testImportPageCanDisableRotationRespect(): void
    {
        $pdf = $this->makePdf();
        $srcId = $pdf->setImportSourceFile($this->rotatedPdf);
        $tpl = $pdf->importPage($srcId, 1, ['respectRotation' => false]);
        $this->assertSame(0, $tpl->getRotation());
        $this->assertGreaterThan($tpl->getWidth(), $tpl->getHeight());
        $this->assertEqualsWithDelta(300.0, $tpl->getWidth(), 0.01);
        $this->assertEqualsWithDelta(500.0, $tpl->getHeight(), 0.01);
    }

    /**
     * @throws \Throwable
     */
    public function testImportPageWithGroupXObjectBumpsPdfVersionTo14Minimum(): void
    {
        $pdf = $this->makePdf();
        $pdf->setPDFVersion('1.3');
        $srcId = $pdf->setImportSourceFile($this->transparencyPdf);
        $pdf->importPage($srcId, 1, ['groupXObject' => true]);
        $this->assertSame('1.4', $this->getPdfVersion($pdf));
    }

    /**
     * @throws \Throwable
     */
    public function testImportPageWithGroupXObjectDisabledKeepsVersion(): void
    {
        $pdf = $this->makePdf();
        $pdf->setPDFVersion('1.3');
        $srcId = $pdf->setImportSourceFile($this->transparencyPdf);
        $pdf->importPage($srcId, 1, ['groupXObject' => false]);
        $this->assertSame('1.3', $this->getPdfVersion($pdf));
    }

    /**
     * @throws \Throwable
     */
    public function testImportPageEmitsTransparencyGroupByDefault(): void
    {
        $pdf = $this->makePdf();
        $srcId = $pdf->setImportSourceFile($this->transparencyPdf);
        $tpl = $pdf->importPage($srcId, 1);
        $pdf->addPage();
        $pdf->useImportedPage($tpl, 10, 10, 120, 80, ['keepAspectRatio' => false]);

        $raw = $pdf->getOutPDFString();
        $this->assertStringContainsString('/Group << /Type /Group /S /Transparency >>', $raw);
    }

    /**
     * @throws \Throwable
     */
    public function testImportPageSuppressesTransparencyGroupInPdfx3(): void
    {
        $pdf = $this->makePdfWithMode('pdfx3');
        $srcId = $pdf->setImportSourceFile($this->transparencyPdf);
        $tpl = $pdf->importPage($srcId, 1, ['groupXObject' => true]);
        $pdf->addPage();
        $pdf->useImportedPage($tpl, 10, 10, 120, 80, ['keepAspectRatio' => false]);

        $raw = $pdf->getOutPDFString();
        $this->assertStringNotContainsString('/Group << /Type /Group /S /Transparency >>', $raw);
    }

    /**
     * @throws \Throwable
     */
    public function testImportedEscapedNamesReadBackUnchanged(): void
    {
        $pdf = $this->makePdf();
        $srcId = $pdf->setImportSourceFile($this->escapedNamesPdf);
        $tpl = $pdf->importPage($srcId, 1);
        $pdf->addPage();
        $pdf->useImportedPage($tpl, 0, 0, 210, 297, ['keepAspectRatio' => false]);

        $doc = new SourceDocument($pdf->getOutPDFString());
        $dict = new DictParser();
        $separation = [];
        $resources = [];
        foreach (\array_keys($doc->getXref()) as $ref) {
            $obj = $doc->findObject($ref) ?? [];
            $arr = $dict->objectToArray($obj);
            if ($arr !== null && ($arr[0] ?? null) === '/Separation') {
                $separation = $arr;
            }

            if (($obj[0][0] ?? null) !== '<<') {
                continue;
            }

            $objDict = $dict->objectToDict($obj);
            if (($objDict['Subtype'] ?? null) === '/Form' && \is_array($objDict['Resources'] ?? null)) {
                $resources = $objDict['Resources'];
            }
        }

        $this->assertCount(4, $separation);
        $this->assertSame('/Spot Color', $separation[1] ?? null);
        $this->assertSame(['CS 0'], \array_keys($dict->resolveDict($resources['ColorSpace'] ?? null, $doc)));
        $this->assertSame(['/G1'], \array_keys($dict->resolveDict($resources['ExtGState'] ?? null, $doc)));
    }

    /**
     * A parsing limit reached on a source must reach the document warnings.
     *
     * @throws \Throwable
     */
    public function testParserLimitReachesTheDocumentWarnings(): void
    {
        $pdf = $this->makePdf();
        $srcId = $pdf->setImportSourceData($this->buildLengthChainPdf(20), ['max_resolution_depth' => 4]);
        $tpl = $pdf->importPage($srcId, 1);
        $pdf->addPage();
        $pdf->useImportedPage($tpl, 10, 10, 120, 80, ['keepAspectRatio' => false]);
        $pdf->getOutPDFString();

        $warnings = \implode("\n", $pdf->getWarnings());

        $this->assertStringContainsString('was not fully resolved while parsing', $warnings);
        $this->assertStringContainsString('resolution depth limit (4)', $warnings);
    }

    /**
     * A page whose /Contents resolves to no stream must reach the document warnings.
     *
     * @throws \Throwable
     */
    public function testBlankImportedPageWarningReachesTheDocumentWarnings(): void
    {
        $pdf = $this->makePdf();
        $srcId = $pdf->setImportSourceData($this->buildUnextractableContentsPdf());
        $tpl = $pdf->importPage($srcId, 1);
        $pdf->addPage();
        $pdf->useImportedPage($tpl, 10, 10, 120, 80, ['keepAspectRatio' => false]);

        // The importer warnings are copied into the document list while the output is built.
        $this->assertSame([], $pdf->getWarnings());

        $pdf->getOutPDFString();

        $this->assertStringContainsString('has a /Contents entry but no content stream could be extracted', \implode(
            "\n",
            $pdf->getWarnings(),
        ));
    }

    /**
     * The same source must not warn when it stays within the limits.
     *
     * @throws \Throwable
     */
    public function testNoParserLimitWarningWithinTheDefaultLimits(): void
    {
        $pdf = $this->makePdf();
        $srcId = $pdf->setImportSourceData($this->buildLengthChainPdf(20));
        $tpl = $pdf->importPage($srcId, 1);
        $pdf->addPage();
        $pdf->useImportedPage($tpl, 10, 10, 120, 80, ['keepAspectRatio' => false]);
        $pdf->getOutPDFString();

        $this->assertSame([], $pdf->getWarnings());
    }

    /**
     * Strict mode must fail the registration of a source that reaches a limit.
     *
     * @throws \Throwable
     */
    public function testStrictLimitsFailTheSourceRegistration(): void
    {
        $pdf = $this->makePdf();

        $this->expectException(ImportResourceLimitException::class);
        $pdf->setImportSourceData($this->buildLengthChainPdf(20), [
            'max_resolution_depth' => 4,
            'strict_limits' => true,
        ]);
    }

    /**
     * @throws \Throwable
     */
    public function testImportPagesNullRangeImportsAll(): void
    {
        $pdf = $this->makePdf();
        $srcId = $pdf->setImportSourceFile($this->multipagePdf);
        $tpls = $pdf->importPages($srcId);
        $this->assertCount(2, $tpls);
        foreach ($tpls as $tpl) {
            $this->assertInstanceOf(PageTemplate::class, $tpl);
        }
    }

    /**
     * @throws \Throwable
     */
    public function testImportPagesExplicitRange(): void
    {
        $pdf = $this->makePdf();
        $srcId = $pdf->setImportSourceFile($this->multipagePdf);
        $tpls = $pdf->importPages($srcId, [1]);
        $this->assertCount(1, $tpls);
        assert(isset($tpls[0]), "\$tpls[0] must be set");
        $this->assertInstanceOf(PageTemplate::class, $tpls[0]);
    }

    /**
     * @throws \Throwable
     */
    public function testImportPagesThrowsForOutOfRange(): void
    {
        $pdf = $this->makePdf();
        $srcId = $pdf->setImportSourceFile($this->multipagePdf);
        $this->expectException(ImportPageOutOfRangeException::class);
        $pdf->importPages($srcId, [1, 99]);
    }

    // ------------------------------------------------------------------ useImportedPage

    /**
     * @throws \Throwable
     */
    public function testUseImportedPageReturnsPlacementDimensions(): void
    {
        $pdf = $this->makePdf();
        $srcId = $pdf->setImportSourceFile($this->simplePdf);
        $tpl = $pdf->importPage($srcId, 1);
        $pdf->addPage();
        $placed = $pdf->useImportedPage($tpl, 10.0, 10.0, 100.0, null, []);
        $this->assertArrayHasKey('x', $placed);
        $this->assertArrayHasKey('y', $placed);
        $this->assertArrayHasKey('width', $placed);
        $this->assertArrayHasKey('height', $placed);
        $this->assertEqualsWithDelta(100.0, $placed['width'], 0.01);
    }

    /**
     * @throws \Throwable
     */
    public function testUseImportedPageAlignCenterCentersInsideRequestedBox(): void
    {
        $pdf = $this->makePdf();
        $srcId = $pdf->setImportSourceFile($this->simplePdf);
        $tpl = $pdf->importPage($srcId, 1);
        $pdf->addPage();

        $placed = $pdf->useImportedPage($tpl, 10.0, 20.0, 100.0, 200.0, ['keepAspectRatio' => true, 'align' => 'CC']);

        // In a 100x200 box with source ratio 612:792, width is the limiting axis.
        $this->assertEqualsWithDelta(100.0, $placed['width'], 0.01);
        $this->assertEqualsWithDelta(129.41, $placed['height'], 0.05);
        $this->assertEqualsWithDelta(10.0, $placed['x'], 0.01);
        $this->assertEqualsWithDelta(55.29, $placed['y'], 0.05);
    }

    /**
     * @throws \Throwable
     */
    public function testUseImportedPageWithClipAddsClipOperatorToPageContent(): void
    {
        $pdf = $this->makePdf();
        $srcId = $pdf->setImportSourceFile($this->simplePdf);
        $tpl = $pdf->importPage($srcId, 1);
        $pdf->addPage();

        $pdf->useImportedPage($tpl, 15.0, 25.0, 80.0, 60.0, ['clip' => true, 'keepAspectRatio' => false]);

        $page = $pdf->page->getPage();
        $content = \implode('', $page['content']);
        $this->assertStringContainsString(' re W n ', $content);
    }

    // ------------------------------------------------------------------ addPageFromImport

    /**
     * @throws \Throwable
     */
    public function testAddPageFromImportCreatesPageAndReturnsTemplate(): void
    {
        $pdf = $this->makePdf();
        $srcId = $pdf->setImportSourceFile($this->simplePdf);
        $tpl = $pdf->addPageFromImport($srcId, 1);
        $this->assertInstanceOf(PageTemplate::class, $tpl);

        // The first page has pid 0; subsequent pages have positive pids.
        $pageId = $pdf->page->getPageID();
        $this->assertGreaterThanOrEqual(0, $pageId);
    }

    /**
     * @throws \Throwable
     */
    public function testAddPageFromImportPageDimensionsMatchTemplate(): void
    {
        $pdf = $this->makePdf();
        $srcId = $pdf->setImportSourceFile($this->simplePdf);
        $tpl = $pdf->addPageFromImport($srcId, 1);

        $pageId = $pdf->page->getPageID();
        $page = $pdf->page->getPage($pageId);
        $pageW = $page['width'];
        $pageH = $page['height'];
        $this->assertGreaterThan(0.0, $pageW);
        $this->assertGreaterThan(0.0, $pageH);
        // The aspect ratio of the page must match the template.
        $this->assertEqualsWithDelta($tpl->getWidth() / $tpl->getHeight(), $pageW / $pageH, 0.01);
    }

    /**
     * @throws \Throwable
     */
    public function testAddPageFromImportPlacesXObject(): void
    {
        $pdf = $this->makePdf();
        $srcId = $pdf->setImportSourceFile($this->simplePdf);
        $tpl = $pdf->addPageFromImport($srcId, 1);

        $pageId = $pdf->page->getPageID();
        $pageContent = $pdf->page->getPage($pageId);
        // The page content should reference the XObject.
        $content = \implode('', $pageContent['content']);
        $this->assertStringContainsString($tpl->getXobjId(), $content);
    }

    // ------------------------------------------------------------------ appendDocument

    /**
     * @throws \Throwable
     */
    public function testAppendDocumentCreatesOnePagePerSourcePage(): void
    {
        $pdf = $this->makePdf();
        $srcId = $pdf->setImportSourceFile($this->multipagePdf);
        $tpls = $pdf->appendDocument($srcId);
        $this->assertCount(2, $tpls);
    }

    /**
     * @throws \Throwable
     */
    public function testAppendDocumentConcatenatesDecodedMultiStreamContents(): void
    {
        $pdf = $this->makePdf();
        $srcId = $pdf->setImportSourceData($this->buildMultiContentFlatePdf());

        $tpls = $pdf->appendDocument($srcId);
        $this->assertCount(1, $tpls);

        $raw = $pdf->getOutPDFString();
        $matches = [];
        $found = \preg_match(
            '/<< \/Type \/XObject \/Subtype \/Form.*?\/Filter \/FlateDecode \/Length (\d+) >>\nstream\n/s',
            $raw,
            $matches,
            PREG_OFFSET_CAPTURE,
        );
        $this->assertSame(1, $found);
        $start = (int) ($matches[0][1] ?? 0) + \strlen($matches[0][0] ?? '');
        $content = (string) \gzuncompress(\substr($raw, $start, (int) ($matches[1][0] ?? 0)));
        $this->assertStringContainsString("(A) Tj ET\n\nBT", $content);
        $this->assertStringContainsString('(B) Tj ET', $content);
    }

    /**
     * @throws \Throwable
     */
    public function testAppendDocumentRewritesLzwContentAsFlate(): void
    {
        foreach (['', 'pdfa1b', 'pdfa3b'] as $mode) {
            $pdf = $mode === '' ? $this->makePdf() : $this->makePdfWithMode($mode);
            $srcId = $pdf->setImportSourceData($this->buildLzwContentPdf());

            $tpls = $pdf->appendDocument($srcId);
            $this->assertCount(1, $tpls);

            $raw = $pdf->getOutPDFString();
            $this->assertStringNotContainsString('/LZWDecode', $raw);
            $this->assertStringContainsString('(LZW) Tj ET', $this->inflateStreams($raw));
        }
    }

    /**
     * @throws \Throwable
     */
    public function testAppendDocumentDoesNotAddTransparencyGroupInPdfa1(): void
    {
        $pdfa1 = $this->makePdfWithMode('pdfa1b');
        $pdfa1->appendDocument($pdfa1->setImportSourceData($this->buildMultiContentFlatePdf()));
        $this->assertStringNotContainsString('/S /Transparency', $pdfa1->getOutPDFString());

        $pdfa3 = $this->makePdfWithMode('pdfa3b');
        $pdfa3->appendDocument($pdfa3->setImportSourceData($this->buildMultiContentFlatePdf()));
        $this->assertStringContainsString('/S /Transparency', $pdfa3->getOutPDFString());
    }

    /**
     * @throws \Throwable
     */
    public function testAppendDocumentWithRangeCreatesOnlyRequestedPages(): void
    {
        $pdf = $this->makePdf();
        $srcId = $pdf->setImportSourceFile($this->multipagePdf);
        $tpls = $pdf->appendDocument($srcId, [2]);
        $this->assertCount(1, $tpls);
        assert(isset($tpls[0]), "\$tpls[0] must be set");
        $this->assertSame(2, $tpls[0]->getSourcePage());
    }

    /**
     * @throws \Throwable
     */
    public function testAppendDocumentRestoresCallerPageContext(): void
    {
        $pdf = $this->makePdf();

        // Create an initial page.
        $callerPage = $pdf->addPage();
        if (!isset($callerPage['pid']) || !\is_int($callerPage['pid'])) {
            $this->fail('Expected integer page id.');
        }
        $callerPid = $callerPage['pid'];

        // Append pages from a multi-page source.
        $srcId = $pdf->setImportSourceFile($this->multipagePdf);
        $pdf->appendDocument($srcId);

        // Current page ID should be restored to the caller's page.
        $this->assertSame($callerPid, $pdf->page->getPageID());
    }

    /**
     * @throws \Throwable
     */
    public function testAppendDocumentWithNoPriorPageLeavesCurrentOnLastAppended(): void
    {
        $pdf = $this->makePdf();
        $srcId = $pdf->setImportSourceFile($this->multipagePdf);
        $tpls = $pdf->appendDocument($srcId);

        // No prior page (pid is -1), so restore does not run;
        // the current page is the last appended one.
        $finalPid = $pdf->page->getPageID();
        $this->assertGreaterThan(0, $finalPid);
        // Both appended pages should be reachable.
        $this->assertCount(2, $tpls);
    }

    /**
     * @throws \Throwable
     */
    public function testAppendDocumentThrowsForOutOfRangePage(): void
    {
        $pdf = $this->makePdf();
        $srcId = $pdf->setImportSourceFile($this->multipagePdf);
        $this->expectException(ImportPageOutOfRangeException::class);
        $pdf->appendDocument($srcId, [5]);
    }

    /**
     * @throws \Throwable
     */
    public function testAppendDocumentXObjectsRegistered(): void
    {
        $pdf = $this->makePdf();
        $srcId = $pdf->setImportSourceFile($this->multipagePdf);
        $tpls = $pdf->appendDocument($srcId);

        $pages = $pdf->page->getPages();
        $pageContent = '';
        foreach ($pages as $page) {
            $content = $page['content'];
            if ($content === []) {
                continue;
            }

            $pageContent .= \implode('', $content);
        }

        foreach ($tpls as $tpl) {
            $this->assertStringContainsString($tpl->getXobjId(), $pageContent);
        }
    }

    /**
     * Build a one-page source whose visible area does not start at the origin:
     * a filled tab at its upper-left corner and a dashed perforation line.
     */
    private function buildOffsetTicketPdf(string $boxes): string
    {
        $content = '0.55 g 34 236 36 36 re f 0 G 1 w [4 3] 0 d 300 30 m 300 270 l S';
        $objects = [
            '<< /Type /Catalog /Pages 2 0 R >>',
            '<< /Type /Pages /Kids [3 0 R] /Count 1 >>',
            '<< /Type /Page /Parent 2 0 R ' . $boxes . ' /Resources << >> /Contents 4 0 R >>',
            '<< /Length ' . \strlen($content) . " >>\nstream\n" . $content . "\nendstream",
        ];
        $pdf = "%PDF-1.7\n";
        $xref = "xref\n0 5\n0000000000 65535 f \n";
        foreach ($objects as $idx => $body) {
            $xref .= \sprintf("%010d 00000 n \n", \strlen($pdf));
            $pdf .= ($idx + 1) . " 0 obj\n" . $body . "\nendobj\n";
        }

        $start = \strlen($pdf);

        return $pdf . $xref . "trailer\n<< /Size 5 /Root 1 0 R >>\nstartxref\n" . $start . "\n%%EOF";
    }

    /**
     * Return the page-space rectangle covered by the /BBox of the imported form,
     * through its /Matrix and the placement matrix.
     *
     * @return array{0: float, 1: float, 2: float, 3: float} Rectangle as [x0, y0, x1, y1] in points.
     */
    private function getPlacedFormRect(string $raw): array
    {
        $form = [];
        $this->assertSame(1, \preg_match('/\/BBox \[([^\]]+)\] \/Matrix \[([^\]]+)\]/', $raw, $form));
        $place = [];
        $this->assertSame(1, \preg_match(
            '/q ([-0-9.]+) 0 0 ([-0-9.]+) ([-0-9.]+) ([-0-9.]+) cm \/IMP[0-9]+ Do Q/',
            $raw,
            $place,
        ));
        $bbox = \array_map(\floatval(...), \explode(' ', $form[1] ?? ''));
        $mtx = \array_map(\floatval(...), \explode(' ', $form[2] ?? ''));
        [$scx, $scy, $trx, $try] = [
            \floatval($place[1] ?? 0),
            \floatval($place[2] ?? 0),
            \floatval($place[3] ?? 0),
            \floatval($place[4] ?? 0),
        ];

        $xs = [];
        $ys = [];
        foreach ([[0, 1], [2, 1], [2, 3], [0, 3]] as [$ix, $iy]) {
            $fpx = $bbox[$ix] ?? 0.0;
            $fpy = $bbox[$iy] ?? 0.0;
            $tpx = ($mtx[0] * $fpx) + (($mtx[2] ?? 0.0) * $fpy) + ($mtx[4] ?? 0.0);
            $tpy = (($mtx[1] ?? 0.0) * $fpx) + (($mtx[3] ?? 0.0) * $fpy) + ($mtx[5] ?? 0.0);
            $xs[] = ($scx * $tpx) + $trx;
            $ys[] = ($scy * $tpy) + $try;
        }

        return [\min($xs), \min($ys), \max($xs), \max($ys)];
    }

    /**
     * @throws \Throwable
     */
    public function testAddPageFromImportFillsThePageWithAnOffsetCropBox(): void
    {
        foreach (['', ' /Rotate 90', ' /Rotate 180', ' /Rotate 270'] as $rotate) {
            $pdf = new Tcpdf('pt', compress: false);
            $srcId = $pdf->setImportSourceData($this->buildOffsetTicketPdf('/MediaBox [0 0 420 300] /CropBox [30 24 390 276]'
            . $rotate));
            $tpl = $pdf->addPageFromImport($srcId, 1);
            $rect = $this->getPlacedFormRect($pdf->getOutPDFString());

            $this->assertEqualsWithDelta([0.0, 0.0, $tpl->getWidth(), $tpl->getHeight()], $rect, 0.001, $rotate);
        }
    }

    /**
     * @throws \Throwable
     */
    public function testUseImportedPagePlacesAnOffsetPageInsideTheReturnedRectangle(): void
    {
        $pdf = new Tcpdf('pt', compress: false);
        $srcId = $pdf->setImportSourceData($this->buildOffsetTicketPdf(
            '/MediaBox [-60 -40 320 240] /CropBox [-50 -30 310 222] /Rotate 90',
        ));
        $tpl = $pdf->importPage($srcId, 1);
        $page = $pdf->addPage();
        $pageHeight = \is_float($page['height'] ?? null) ? $page['height'] : 0.0;
        $placed = $pdf->useImportedPage($tpl, 40, 60, 200, 200, ['align' => 'CC']);
        $rect = $this->getPlacedFormRect($pdf->getOutPDFString());

        $this->assertEqualsWithDelta(
            [
                $placed['x'],
                $pageHeight - $placed['y'] - $placed['height'],
                $placed['x'] + $placed['width'],
                $pageHeight - $placed['y'],
            ],
            $rect,
            0.001,
        );
        // the page is scaled down and centred horizontally in the 200 x 200 box
        $this->assertGreaterThan(40.0, $placed['x']);
        $this->assertEqualsWithDelta(200.0, $placed['height'], 0.001);
    }
}
