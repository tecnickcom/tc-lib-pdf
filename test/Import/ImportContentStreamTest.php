<?php

/**
 * ImportContentStreamTest.php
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

namespace Test\Import;

use Com\Tecnick\Pdf\Tcpdf;
use PHPUnit\Framework\TestCase;

/**
 * Content stream of an imported page: filters, decode parameters, concatenation
 * of array /Contents and compression of the Form XObject.
 */
class ImportContentStreamTest extends TestCase
{
    private const OPS_A = "0 0 m 100 100 l S\n";

    private const OPS_B = "0 100 m 100 0 l S\n";

    /**
     * Build a one-page source PDF.
     *
     * @param array<int, string> $streams  Stream objects, numbered from 4: dictionary entries and data
     *                                     separated by "\x00stream\x00".
     * @param string             $contents Value of the page /Contents entry.
     * @param array<int, string> $extra    Additional objects, numbered after the streams.
     */
    private function buildSource(array $streams, string $contents, array $extra = []): string
    {
        $objs = [
            1 => '<< /Type /Catalog /Pages 2 0 R >>',
            2 => '<< /Type /Pages /Kids [3 0 R] /Count 1 >>',
            3 => '<< /Type /Page /Parent 2 0 R /MediaBox [0 0 200 200] /Resources << >> /Contents ' . $contents . ' >>',
        ];
        $num = 4;
        foreach ($streams as $stream) {
            [$dict, $data] = \explode("\x00stream\x00", $stream, 2) + [1 => ''];
            $objs[$num++] = '<< /Length ' . \strlen($data) . ' ' . $dict . " >>\nstream\n" . $data . "\nendstream";
        }

        foreach ($extra as $obj) {
            $objs[$num++] = $obj;
        }

        $src = "%PDF-1.4\n";
        $offsets = [];
        foreach ($objs as $objNum => $obj) {
            $offsets[$objNum] = \strlen($src);
            $src .= $objNum . " 0 obj\n" . $obj . "\nendobj\n";
        }

        $xref = \strlen($src);
        $src .= "xref\n0 " . (\count($objs) + 1) . "\n0000000000 65535 f \n";
        foreach ($offsets as $offset) {
            $src .= \sprintf("%010d 00000 n \n", $offset);
        }

        return $src . 'trailer << /Size ' . (\count($objs) + 1) . " /Root 1 0 R >>\nstartxref\n" . $xref . "\n%%EOF\n";
    }

    /**
     * Stream object entry with the given dictionary entries and data.
     */
    private function stream(string $dict, string $data): string
    {
        return $dict . "\x00stream\x00" . $data;
    }

    /**
     * Pad data with spaces to a multiple of $columns bytes.
     *
     * @param positive-int $columns
     */
    private function padRows(string $data, int $columns): string
    {
        return \str_pad($data, (int) \ceil(\strlen($data) / $columns) * $columns, ' ');
    }

    /**
     * Encode data with the PNG Up predictor (/Predictor 12) on rows of $columns bytes.
     * The last row is padded with spaces.
     *
     * @param positive-int $columns
     */
    private function pngUp(string $data, int $columns): string
    {
        $data = $this->padRows($data, $columns);
        $out = '';
        $prev = \str_repeat("\x00", $columns);
        foreach (\str_split($data, $columns) as $row) {
            $out .= "\x02";
            for ($idx = 0; $idx < $columns; ++$idx) {
                $out .= \chr((\ord($row[$idx]) - \ord($prev[$idx]) + 256) % 256);
            }

            $prev = $row;
        }

        return $out;
    }

    /**
     * Flate-compress data.
     */
    private function flate(string $data): string
    {
        $out = \gzcompress($data);
        $this->assertNotFalse($out);
        return $out;
    }

    /**
     * Import page 1 of the source and return the output PDF and the imported page warnings.
     *
     * @return array{string, array<int, string>}
     *
     * @throws \Throwable
     */
    private function import(string $src, bool $compress): array
    {
        $pdf = new Tcpdf('mm', true, false, $compress);
        $pdf->addPage();
        $tpl = $pdf->importPage($pdf->setImportSourceData($src), 1);
        $pdf->useImportedPage($tpl, 0, 0);

        return [$pdf->getOutPDFString(), $pdf->getWarnings()];
    }

    /**
     * Return the dictionary and the raw stream bytes of the imported Form XObject.
     *
     * @return array{string, string}
     */
    private function getForm(string $out): array
    {
        $matches = [];
        $found = \preg_match(
            '/<< \/Type \/XObject \/Subtype \/Form(.*?) \/Length (\d+) >>\nstream\n/s',
            $out,
            $matches,
            PREG_OFFSET_CAPTURE,
        );
        $this->assertSame(1, $found, 'imported Form XObject not found');

        $start = (int) ($matches[0][1] ?? 0) + \strlen($matches[0][0] ?? '');
        return [$matches[1][0] ?? '', \substr($out, $start, (int) ($matches[2][0] ?? 0))];
    }

    /**
     * Return the plain content of the imported Form XObject.
     */
    private function getFormContent(string $out): string
    {
        [$dict, $bytes] = $this->getForm($out);
        if (!\str_contains($dict, '/Filter')) {
            return $bytes;
        }

        $this->assertStringContainsString('/Filter /FlateDecode', $dict);
        return (string) \gzuncompress($bytes);
    }

    /** @throws \Throwable */
    public function testArrayContentsIsCompressedWhenCompressionIsEnabled(): void
    {
        $opsA = \str_repeat(self::OPS_A, 5000);
        $opsB = \str_repeat(self::OPS_B, 5000);
        $src = $this->buildSource([
            $this->stream('/Filter /FlateDecode', $this->flate($opsA)),
            $this->stream('/Filter /FlateDecode', $this->flate($opsB)),
        ], '[4 0 R 5 0 R]');

        [$out] = $this->import($src, true);
        [$dict] = $this->getForm($out);

        $this->assertStringContainsString('/Filter /FlateDecode', $dict);
        $this->assertSame($opsA . "\n" . $opsB, $this->getFormContent($out));
        $this->assertLessThan(\strlen($src) + 10000, \strlen($out));
    }

    /** @throws \Throwable */
    public function testArrayContentsStaysPlainWhenCompressionIsDisabled(): void
    {
        $src = $this->buildSource([
            $this->stream('/Filter /FlateDecode', $this->flate(self::OPS_A)),
            $this->stream('/Filter /FlateDecode', $this->flate(self::OPS_B)),
        ], '[4 0 R 5 0 R]');

        [$out] = $this->import($src, false);
        [$dict, $bytes] = $this->getForm($out);

        $this->assertStringNotContainsString('/Filter', $dict);
        $this->assertSame(self::OPS_A . "\n" . self::OPS_B, $bytes);
    }

    /** @throws \Throwable */
    public function testUnfilteredSingleStreamIsCompressedWhenCompressionIsEnabled(): void
    {
        $src = $this->buildSource([$this->stream('', self::OPS_A)], '4 0 R');

        [$compressed] = $this->import($src, true);
        [$plain] = $this->import($src, false);

        $this->assertStringContainsString('/Filter /FlateDecode', $this->getForm($compressed)[0]);
        $this->assertSame(self::OPS_A, $this->getFormContent($compressed));
        $this->assertSame(self::OPS_A, $this->getForm($plain)[1]);
    }

    /** @throws \Throwable */
    public function testFlateSingleStreamIsCopiedVerbatim(): void
    {
        $data = $this->flate(self::OPS_A);
        $src = $this->buildSource([$this->stream('/Filter /FlateDecode', $data)], '4 0 R');

        foreach ([true, false] as $compress) {
            [$out] = $this->import($src, $compress);
            $this->assertSame($data, $this->getForm($out)[1]);
        }
    }

    /** @throws \Throwable */
    public function testSingleStreamWithPredictorIsDecoded(): void
    {
        $columns = 7;
        $data = $this->flate($this->pngUp(self::OPS_A . self::OPS_B, $columns));
        $src = $this->buildSource([$this->stream(
            '/Filter /FlateDecode /DecodeParms << /Predictor 12 /Columns ' . $columns . ' >>',
            $data,
        )], '4 0 R');

        foreach ([true, false] as $compress) {
            [$out] = $this->import($src, $compress);
            [$dict] = $this->getForm($out);
            $this->assertStringNotContainsString('/DecodeParms', $dict);
            $this->assertSame($this->padRows(self::OPS_A . self::OPS_B, $columns), $this->getFormContent($out));
        }
    }

    /** @throws \Throwable */
    public function testArrayContentsWithDecodeParmsVariantsIsDecoded(): void
    {
        $columns = 5;
        $src = $this->buildSource(
            [
                // abbreviated /DP key
                $this->stream(
                    '/Filter /FlateDecode /DP << /Predictor 12 /Columns ' . $columns . ' >>',
                    $this->flate($this->pngUp(self::OPS_A, $columns)),
                ),
                // filter chain with per-filter parameters
                $this->stream(
                    '/Filter [/ASCIIHexDecode /FlateDecode] /DecodeParms [null << /Predictor 12 /Columns '
                    . $columns
                    . ' >>]',
                    \bin2hex($this->flate($this->pngUp(self::OPS_B, $columns))) . '>',
                ),
                // indirect parameter dictionary
                $this->stream(
                    '/Filter /FlateDecode /DecodeParms 7 0 R',
                    $this->flate($this->pngUp(self::OPS_A, $columns)),
                ),
            ],
            '[4 0 R 5 0 R 6 0 R]',
            ['<< /Predictor 12 /Columns ' . $columns . ' >>'],
        );

        [$out, $warnings] = $this->import($src, true);

        $this->assertSame([], $warnings);
        $this->assertSame(
            $this->padRows(self::OPS_A, $columns) . "\n" . $this->padRows(self::OPS_B, $columns) . "\n"
                . $this->padRows(self::OPS_A, $columns),
            $this->getFormContent($out),
        );
    }

    /** @throws \Throwable */
    public function testUndecodableArrayMemberIsDroppedWithAWarning(): void
    {
        $src = $this->buildSource([
            $this->stream('/Filter /FlateDecode', $this->flate(self::OPS_A)),
            $this->stream('/Filter /FlateDecode', 'not compressed'),
            $this->stream('/Filter /UnknownDecode', 'unknown'),
            $this->stream('/Filter /FlateDecode', $this->flate(self::OPS_B)),
        ], '[4 0 R 5 0 R 6 0 R 7 0 R]');

        [$out, $warnings] = $this->import($src, false);

        $this->assertSame(self::OPS_A . "\n" . self::OPS_B, $this->getForm($out)[1]);
        $this->assertSame(
            ['The imported page 1 has 2 content stream(s) that cannot be decoded: they are left out'],
            $warnings,
        );
    }

    /** @throws \Throwable */
    public function testUndecodableSingleStreamWithDecodeParmsIsDroppedWithAWarning(): void
    {
        foreach (['4 0 R', '[4 0 R]'] as $contents) {
            $src = $this->buildSource([$this->stream(
                '/Filter /FlateDecode /DecodeParms << /Predictor 12 /Columns 4 >>',
                'not compressed',
            )], $contents);

            foreach ([true, false] as $compress) {
                [$out, $warnings] = $this->import($src, $compress);

                $this->assertSame('', $this->getForm($out)[1]);
                $this->assertSame(
                    ['The imported page 1 has 1 content stream(s) that cannot be decoded: they are left out'],
                    $warnings,
                );
            }
        }
    }

    /** @throws \Throwable */
    public function testIndirectDecodeParmsArrayIsDecoded(): void
    {
        $columns = 5;
        $src = $this->buildSource(
            [
                // reference to an array of parameter dictionaries
                $this->stream(
                    '/Filter [/FlateDecode] /DecodeParms 6 0 R',
                    $this->flate($this->pngUp(self::OPS_A, $columns)),
                ),
                // array whose item is a reference to a parameter dictionary
                $this->stream(
                    '/Filter [/ASCIIHexDecode /FlateDecode] /DecodeParms [null 7 0 R]',
                    \bin2hex($this->flate($this->pngUp(self::OPS_B, $columns))) . '>',
                ),
            ],
            '[4 0 R 5 0 R]',
            [
                '[<< /Predictor 12 /Columns ' . $columns . ' >>]',
                '<< /Predictor 12 /Columns ' . $columns . ' >>',
            ],
        );

        [$out, $warnings] = $this->import($src, false);

        $this->assertSame([], $warnings);
        $this->assertSame(
            $this->padRows(self::OPS_A, $columns) . "\n" . $this->padRows(self::OPS_B, $columns),
            $this->getForm($out)[1],
        );
    }

    /** @throws \Throwable */
    public function testSingleStreamWithIndirectDecodeParmsArrayIsDecoded(): void
    {
        $columns = 7;
        $src = $this->buildSource(
            [$this->stream(
                '/Filter /FlateDecode /DecodeParms 5 0 R',
                $this->flate($this->pngUp(self::OPS_A, $columns)),
            )],
            '4 0 R',
            ['[<< /Predictor 12 /Columns ' . $columns . ' >>]'],
        );

        [$out, $warnings] = $this->import($src, false);

        $this->assertSame([], $warnings);
        $this->assertSame($this->padRows(self::OPS_A, $columns), $this->getForm($out)[1]);
    }
}
