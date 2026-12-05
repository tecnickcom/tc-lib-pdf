<?php

/**
 * ResourceClonerTest.php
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

use Com\Tecnick\Pdf\Encrypt\Decrypt;
use Com\Tecnick\Pdf\Encrypt\Encrypt;
use Com\Tecnick\Pdf\Import\ImportCorruptedSourceException;
use Com\Tecnick\Pdf\Import\ImportUnsupportedFeatureException;
use Com\Tecnick\Pdf\Import\ObjectMap;
use Com\Tecnick\Pdf\Import\ResourceCloner;
use Com\Tecnick\Pdf\Import\SourceDocument;
use PHPUnit\Framework\TestCase;

class ResourceClonerTest extends TestCase
{
    /** @throws \Throwable */
    private function loadFixture(): SourceDocument
    {
        $path = __DIR__ . '/../fixtures/simple_import.pdf';
        $data = \file_get_contents($path);
        $this->assertNotFalse($data);
        return new SourceDocument($data);
    }

    /**
     * @param array<string, mixed> $objects
     * @throws \Throwable
     */
    private function makeMockSourceDocument(array $objects): SourceDocument
    {
        $src = $this->createStub(SourceDocument::class);

        $src->method('getObject')->willReturnCallback(static fn(string $ref): array => (
            isset($objects[$ref]) && \is_array($objects[$ref]) ? $objects[$ref] : []
        ));

        $src->method('findObject')->willReturnCallback(static fn(string $ref): ?array => isset($objects[$ref])
            && \is_array($objects[$ref])
                ? $objects[$ref]
                : null);

        return $src;
    }

    // -------------------------------------------------------------------------
    // getPon
    // -------------------------------------------------------------------------

    /** @throws \Throwable */
    public function testGetPonReturnsInitialValue(): void
    {
        $cloner = new ResourceCloner(10);
        $this->assertSame(10, $cloner->getPon());
    }

    /** @throws \Throwable */
    public function testGetPonUpdatesAfterEnqueue(): void
    {
        $src = $this->loadFixture();
        $map = new ObjectMap();
        $cloner = new ResourceCloner(0);

        // Enqueuing font object 5_0 must allocate a new destination number.
        $destNum = $cloner->enqueueObject('5_0', $src, $map);
        $this->assertGreaterThan(0, $destNum);
        $this->assertSame($destNum, $cloner->getPon());
    }

    // -------------------------------------------------------------------------
    // getContentStream
    // -------------------------------------------------------------------------

    /** @throws \Throwable */
    public function testGetContentStreamEmptyPageReturnsEmptyStream(): void
    {
        $src = $this->loadFixture();
        $cloner = new ResourceCloner(0);

        $result = $cloner->getContentStream([], $src);
        $this->assertSame('', $result['bytes']);
        $this->assertSame('', $result['filter']);
        $this->assertSame(0, $result['length']);
    }

    /** @throws \Throwable */
    public function testGetContentStreamSingleRef(): void
    {
        $src = $this->loadFixture();
        $cloner = new ResourceCloner(0);

        // Object 4_0 is the content stream in the fixture.
        $pageDict = ['Contents' => '4_0'];
        $result = $cloner->getContentStream($pageDict, $src);

        $this->assertNotEmpty($result['bytes']);
        $this->assertStringContainsString('BT', $result['bytes']);
        $this->assertSame(\strlen($result['bytes']), $result['length']);
    }

    /** @throws \Throwable */
    public function testGetContentStreamArrayWithSingleRef(): void
    {
        $src = $this->loadFixture();
        $cloner = new ResourceCloner(0);

        // Array of one ref - should behave identically to single-ref case.
        $pageDict = ['Contents' => ['4_0']];
        $result = $cloner->getContentStream($pageDict, $src);

        $this->assertNotEmpty($result['bytes']);
        $this->assertStringContainsString('BT', $result['bytes']);
    }

    /** @throws \Throwable */
    public function testGetContentStreamMultipleRefsAreConcatenated(): void
    {
        $src = $this->loadFixture();
        $cloner = new ResourceCloner(0);

        // Use the same stream twice to test the concatenation path.
        $pageDict = ['Contents' => ['4_0', '4_0']];
        $result = $cloner->getContentStream($pageDict, $src);

        // Bytes must appear twice in the concatenated output.
        $singleStream = $cloner->getContentStream(['Contents' => '4_0'], $src);
        $this->assertStringContainsString($singleStream['bytes'], $result['bytes']);
        $this->assertGreaterThan($singleStream['length'], $result['length']);
        // Multi-stream concatenation always returns empty filter.
        $this->assertSame('', $result['filter']);
    }

    /** @throws \Throwable */
    public function testGetContentStreamThrowsForInvalidArrayEntry(): void
    {
        $src = $this->loadFixture();
        $cloner = new ResourceCloner(0);

        // A non-string element inside the /Contents array is invalid.
        $pageDict = ['Contents' => [42]];
        $this->expectException(ImportCorruptedSourceException::class);
        $cloner->getContentStream($pageDict, $src);
    }

    /**
     * Build a mock source where the given object holds an array of references.
     *
     * @param array<int, string> $refs Referenced object keys.
     *
     * @return array<int, mixed> Raw parser tokens for an array object.
     */
    private function refArrayObject(array $refs): array
    {
        return [['[', \array_map(static fn(string $ref): array => ['objref', $ref], $refs)]];
    }

    /**
     * Build the raw parser tokens of a stream object with the given bytes.
     *
     * @return array<int, mixed>
     */
    private function streamObject(string $bytes): array
    {
        return [
            ['<<', [['/', 'Length'], ['numeric', \strlen($bytes)]]],
            ['stream', $bytes],
        ];
    }

    /** @throws \Throwable */
    public function testGetContentStreamResolvesRefToArrayOfRefs(): void
    {
        // /Contents points to an object that is an array of stream references.
        $src = $this->makeMockSourceDocument([
            '3_0' => $this->refArrayObject(['1_0', '2_0']),
            '1_0' => $this->streamObject('alpha'),
            '2_0' => $this->streamObject('beta'),
        ]);
        $cloner = new ResourceCloner(0);

        $result = $cloner->getContentStream(['Contents' => '3_0'], $src);

        $this->assertSame("alpha\nbeta", $result['bytes']);
        $this->assertSame('', $result['filter']);
        $this->assertSame(10, $result['length']);
        $this->assertTrue($result['found']);
    }

    /** @throws \Throwable */
    public function testGetContentStreamRefToArrayMatchesDirectArray(): void
    {
        $src = $this->makeMockSourceDocument([
            '3_0' => $this->refArrayObject(['1_0', '2_0']),
            '1_0' => $this->streamObject('alpha'),
            '2_0' => $this->streamObject('beta'),
        ]);
        $cloner = new ResourceCloner(0);

        $this->assertSame(
            $cloner->getContentStream(['Contents' => ['1_0', '2_0']], $src),
            $cloner->getContentStream(['Contents' => '3_0'], $src),
        );
    }

    /** @throws \Throwable */
    public function testGetContentStreamRefToSingleElementArrayKeepsFilter(): void
    {
        // A one-element array is extracted directly, so the source filter is preserved.
        $src = $this->makeMockSourceDocument([
            '3_0' => $this->refArrayObject(['1_0']),
            '1_0' => [
                ['<<', [['/', 'Filter'], ['/', 'FlateDecode']]],
                ['stream', 'alpha'],
            ],
        ]);
        $cloner = new ResourceCloner(0);

        $result = $cloner->getContentStream(['Contents' => '3_0'], $src);

        $this->assertSame('alpha', $result['bytes']);
        $this->assertSame('/FlateDecode', $result['filter']);
        $this->assertTrue($result['found']);
    }

    /** @throws \Throwable */
    public function testGetContentStreamRefToEmptyArrayReturnsEmptyStream(): void
    {
        // An empty array is a legal empty content: nothing is lost, so it is not reported.
        $src = $this->makeMockSourceDocument(['3_0' => $this->refArrayObject([])]);
        $cloner = new ResourceCloner(0);

        $result = $cloner->getContentStream(['Contents' => '3_0'], $src);

        $this->assertSame('', $result['bytes']);
        $this->assertSame(0, $result['length']);
        $this->assertTrue($result['found']);
    }

    /** @throws \Throwable */
    public function testGetContentStreamDirectEmptyArrayIsFound(): void
    {
        $src = $this->makeMockSourceDocument([]);
        $cloner = new ResourceCloner(0);

        $result = $cloner->getContentStream(['Contents' => []], $src);

        $this->assertSame('', $result['bytes']);
        $this->assertSame(0, $result['length']);
        $this->assertTrue($result['found']);
    }

    /** @throws \Throwable */
    public function testGetContentStreamStreamWithTrailingArrayTokenIsNotAnArray(): void
    {
        // A payload holding an "endstream" marker makes the parser emit the rest of the
        // bytes as stray tokens: the object is still a stream, not an array of references.
        $src = $this->makeMockSourceDocument([
            '3_0' => [
                ['<<', [['/', 'Length'], ['objref', '99_0']]],
                ['stream', 'q '],
                ['endstream', ''],
                ['[', [['(', 'a'], ['(', 'b']]],
            ],
        ]);
        $cloner = new ResourceCloner(0);

        $result = $cloner->getContentStream(['Contents' => '3_0'], $src);

        $this->assertSame('q ', $result['bytes']);
        $this->assertTrue($result['found']);
    }

    /** @throws \Throwable */
    public function testGetContentStreamRefToNonStreamReportsNotFound(): void
    {
        // Neither a stream nor an array: nothing can be extracted.
        $src = $this->makeMockSourceDocument(['3_0' => [['<<', [['/', 'Type'], ['/', 'Page']]]]]);
        $cloner = new ResourceCloner(0);

        $result = $cloner->getContentStream(['Contents' => '3_0'], $src);

        $this->assertSame('', $result['bytes']);
        $this->assertSame(0, $result['length']);
        $this->assertFalse($result['found']);
    }

    /** @throws \Throwable */
    public function testGetContentStreamEmptyStreamIsFound(): void
    {
        // An empty content stream is legal and must not be reported as missing.
        $src = $this->makeMockSourceDocument(['1_0' => $this->streamObject('')]);
        $cloner = new ResourceCloner(0);

        $result = $cloner->getContentStream(['Contents' => '1_0'], $src);

        $this->assertSame('', $result['bytes']);
        $this->assertSame(0, $result['length']);
        $this->assertTrue($result['found']);
    }

    /** @throws \Throwable */
    public function testGetContentStreamMissingContentsIsNotFound(): void
    {
        $src = $this->makeMockSourceDocument([]);
        $cloner = new ResourceCloner(0);

        $this->assertFalse($cloner->getContentStream([], $src)['found']);
    }

    // -------------------------------------------------------------------------
    // cloneResources
    // -------------------------------------------------------------------------

    /** @throws \Throwable */
    public function testCloneResourcesEmptyDictReturnsEmptyDictionary(): void
    {
        $src = $this->loadFixture();
        $map = new ObjectMap();
        $cloner = new ResourceCloner(0);

        $this->assertSame('<< >>', $cloner->cloneResources([], $src, $map));
    }

    /** @throws \Throwable */
    public function testCloneResourcesFontRefsAreRemapped(): void
    {
        $src = $this->loadFixture();
        $map = new ObjectMap();
        $cloner = new ResourceCloner(0);

        // Minimal resource dict: Font -> F1 -> indirect ref to object 5_0.
        $resources = ['Font' => ['F1' => '5_0']];
        $output = $cloner->cloneResources($resources, $src, $map);

        // Output must start with << and contain a /Font entry.
        $this->assertStringStartsWith('<<', $output);
        $this->assertStringContainsString('/Font', $output);
        // The ref to 5_0 must be remapped to a new object number in "N 0 R" format.
        $this->assertMatchesRegularExpression('/\d+ 0 R/', $output);
    }

    /** @throws \Throwable */
    public function testCloneResourcesProcSetSkipped(): void
    {
        $src = $this->loadFixture();
        $map = new ObjectMap();
        $cloner = new ResourceCloner(0);

        $resources = ['ProcSet' => ['/PDF', '/Text']];
        $output = $cloner->cloneResources($resources, $src, $map);

        // ProcSet is re-emitted as a standard fixed list, so source array is ignored.
        $this->assertStringContainsString('/ProcSet', $output);
    }

    /** @throws \Throwable */
    public function testCloneResourcesSerializesNestedEntriesAndPreservesInlineScalars(): void
    {
        $src = $this->loadFixture();
        $map = new ObjectMap();
        $cloner = new ResourceCloner(0);

        $output = $cloner->cloneResources(
            [
                'ColorSpace' => [
                    'CS1' => '/DeviceRGB',
                    'CS2' => ['/DeviceCMYK'],
                ],
            ],
            $src,
            $map,
        );

        $this->assertStringContainsString('/CS1 /DeviceRGB', $output);
        $this->assertStringContainsString('/CS2 [ /DeviceCMYK ]', $output);
    }

    /** @throws \Throwable */
    public function testCloneResourcesSupportsScalarResourceValues(): void
    {
        $src = $this->makeMockSourceDocument([
            '5_0' => [
                ['numeric', 99],
            ],
        ]);
        $map = new ObjectMap();
        $cloner = new ResourceCloner(0);

        $indirectOutput = $cloner->cloneResources(['XObject' => '5 0 R'], $src, $map);
        $inlineOutput = $cloner->cloneResources(['ColorSpace' => '/DeviceCMYK'], $src, $map);
        $nullOutput = $cloner->cloneResources(['Pattern' => 123], $src, $map);

        $this->assertMatchesRegularExpression('/\/XObject \d+ 0 R/', $indirectOutput);
        $this->assertStringContainsString('/ColorSpace /DeviceCMYK', $inlineOutput);
        $this->assertStringContainsString('/Pattern null', $nullOutput);
    }

    /** @throws \Throwable */
    public function testCloneResourcesPreservesNumericResourceNames(): void
    {
        $src = $this->makeMockSourceDocument([
            '9_0' => [
                ['numeric', 1],
            ],
        ]);
        $map = new ObjectMap();
        $cloner = new ResourceCloner(0);

        $output = $cloner->cloneResources(
            [
                'Font' => [
                    9 => '9_0',
                    'n' => '9_0',
                ],
            ],
            $src,
            $map,
        );

        $this->assertStringContainsString('/Font << /9 ', $output);
        $this->assertStringContainsString('/n ', $output);
    }

    /** @throws \Throwable */
    public function testGetContentStreamRejectsUnexpectedContentsType(): void
    {
        $src = $this->loadFixture();
        $cloner = new ResourceCloner(0);

        $this->expectException(ImportCorruptedSourceException::class);
        $cloner->getContentStream(['Contents' => 42], $src);
    }

    /** @throws \Throwable */
    public function testGetContentStreamMultipleRefsSkipsInvalidEntriesAndReturnsNamedFilter(): void
    {
        $src = $this->makeMockSourceDocument([
            '1_0' => [
                [
                    '<<',
                    [
                        ['/', 'Filter'],
                        ['/', 'FlateDecode'],
                    ],
                ],
                ['stream', 'alpha'],
            ],
            '2_0' => [
                [
                    '<<',
                    [
                        ['/', 'Length'],
                        ['numeric', 4],
                    ],
                ],
                ['stream', 'beta'],
            ],
        ]);
        $cloner = new ResourceCloner(0);

        $single = $cloner->getContentStream(['Contents' => '1_0'], $src);
        $combined = $cloner->getContentStream(['Contents' => ['1_0', 99, '2_0']], $src);

        $this->assertSame('/FlateDecode', $single['filter']);
        // The first stream declares FlateDecode but is not compressed: it is left out.
        $this->assertSame('beta', $combined['bytes']);
        $this->assertSame('', $combined['filter']);
        $this->assertSame(1, $combined['dropped']);
    }

    /**
     * Concatenating an array /Contents decodes every standard filter, written
     * either with the PDF name or with the inline-image abbreviation.
     *
     * @throws \Throwable
     */
    public function testGetContentStreamDecodesNonFlateFiltersForConcatenation(): void
    {
        $src = $this->makeMockSourceDocument([
            '1_0' => [
                [
                    '<<',
                    [
                        ['/', 'Filter'],
                        ['/', 'ASCIIHexDecode'],
                    ],
                ],
                ['stream', '616c706861>'],
            ],
            '2_0' => [
                [
                    '<<',
                    [
                        ['/', 'Filter'],
                        ['/', 'Fl'],
                    ],
                ],
                ['stream', (string) \gzcompress('beta')],
            ],
            '3_0' => [
                [
                    '<<',
                    [
                        ['/', 'Filter'],
                        ['/', 'RunLengthDecode'],
                    ],
                ],
                ['stream', "\x04gamma\x80"],
            ],
        ]);
        $cloner = new ResourceCloner(0);

        $combined = $cloner->getContentStream(['Contents' => ['1_0', '2_0', '3_0']], $src);

        $this->assertSame("alpha\nbeta\ngamma", $combined['bytes']);
        $this->assertSame('', $combined['filter']);
    }

    /** @throws \Throwable */
    public function testGetContentStreamParsesArrayFilterToken(): void
    {
        $src = $this->makeMockSourceDocument([
            '1_0' => [
                [
                    '<<',
                    [
                        ['/', 'Filter'],
                        [
                            '[',
                            [
                                ['/', 'FlateDecode'],
                            ],
                        ],
                    ],
                ],
                ['stream', 'alpha'],
            ],
        ]);
        $cloner = new ResourceCloner(0);

        $single = $cloner->getContentStream(['Contents' => '1_0'], $src);

        $this->assertSame('/FlateDecode', $single['filter']);
    }

    /** @throws \Throwable */
    public function testGetContentStreamKeepsUndecodableLzwChainOutsidePdfaMode(): void
    {
        $src = $this->makeMockSourceDocument([
            '1_0' => [
                [
                    '<<',
                    [
                        ['/', 'Filter'],
                        [
                            '[',
                            [
                                ['/', 'CCITTFaxDecode'],
                                ['/', 'LZWDecode'],
                            ],
                        ],
                    ],
                ],
                ['stream', 'alpha'],
            ],
        ]);
        $cloner = new ResourceCloner(0);

        $single = $cloner->getContentStream(['Contents' => '1_0'], $src);

        $this->assertSame('[ /CCITTFaxDecode /LZWDecode ]', $single['filter']);
        $this->assertSame('alpha', $single['bytes']);
    }

    /** @throws \Throwable */
    public function testGetContentStreamThrowsWhenLzwCannotBeReencodedInPdfaMode(): void
    {
        $src = $this->makeMockSourceDocument([
            '1_0' => [
                [
                    '<<',
                    [
                        ['/', 'Filter'],
                        [
                            '[',
                            [
                                ['/', 'CCITTFaxDecode'],
                                ['/', 'LZWDecode'],
                            ],
                        ],
                    ],
                ],
                ['stream', 'alpha'],
            ],
        ]);
        $cloner = new ResourceCloner(0, 3);

        $this->expectException(ImportUnsupportedFeatureException::class);
        $cloner->getContentStream(['Contents' => '1_0'], $src);
    }

    /** @throws \Throwable */
    public function testGetContentStreamRejectsJpxStreamsInPdfa1(): void
    {
        $src = $this->makeMockSourceDocument([
            '1_0' => [
                [
                    '<<',
                    [
                        ['/', 'Filter'],
                        ['/', 'JPXDecode'],
                    ],
                ],
                ['stream', 'alpha'],
            ],
        ]);
        $cloner = new ResourceCloner(0, 1);

        $this->expectException(ImportUnsupportedFeatureException::class);
        $cloner->getContentStream(['Contents' => '1_0'], $src);
    }

    /** @throws \Throwable */
    public function testGetContentStreamKeepsJpxStreamsInPdfa3(): void
    {
        $src = $this->makeMockSourceDocument([
            '1_0' => [
                [
                    '<<',
                    [
                        ['/', 'Filter'],
                        ['/', 'JPXDecode'],
                    ],
                ],
                ['stream', 'alpha'],
            ],
        ]);
        $cloner = new ResourceCloner(0, 3);

        $single = $cloner->getContentStream(['Contents' => '1_0'], $src);

        $this->assertSame('/JPXDecode', $single['filter']);
        $this->assertSame('alpha', $single['bytes']);
    }

    /** @throws \Throwable */
    public function testGetContentStreamParsesArrayFilterTokenWithMultipleNames(): void
    {
        $src = $this->makeMockSourceDocument([
            '1_0' => [
                [
                    '<<',
                    [
                        ['/', 'Filter'],
                        [
                            '[',
                            [
                                ['/', 'ASCII85Decode'],
                                ['/', 'FlateDecode'],
                            ],
                        ],
                    ],
                ],
                ['stream', 'alpha'],
            ],
        ]);
        $cloner = new ResourceCloner(0);

        $single = $cloner->getContentStream(['Contents' => '1_0'], $src);

        $this->assertSame('[ /ASCII85Decode /FlateDecode ]', $single['filter']);
    }

    /** @throws \Throwable */
    public function testGetContentStreamEscapesFilterNames(): void
    {
        $src = $this->makeMockSourceDocument([
            '1_0' => [
                ['<<', [['/', 'Filter'], ['/', 'My Filter']]],
                ['stream', 'alpha'],
            ],
            '2_0' => [
                [
                    '<<',
                    [
                        ['/', 'Filter'],
                        [
                            '[',
                            [
                                ['/', 'ASCII85Decode'],
                                ['/', 'My#Filter'],
                            ],
                        ],
                    ],
                ],
                ['stream', 'alpha'],
            ],
        ]);
        $cloner = new ResourceCloner(0);

        $this->assertSame('/My#20Filter', $cloner->getContentStream(['Contents' => '1_0'], $src)['filter']);
        $this->assertSame(
            '[ /ASCII85Decode /My#23Filter ]',
            $cloner->getContentStream(['Contents' => '2_0'], $src)['filter'],
        );
    }

    /** @throws \Throwable */
    public function testCloneResourcesEscapesNames(): void
    {
        $src = $this->loadFixture();
        $map = new ObjectMap();
        $cloner = new ResourceCloner(0);

        $output = $cloner->cloneResources(
            [
                'Color Space' => '/Device RGB',
                'ColorSpace' => [
                    'CS 1' => '/Spot Color',
                    'CS2' => ['/Separation', '/HKS 13', '/DeviceCMYK'],
                ],
                'Properties' => ['MC0' => ['/Key' => '/(Value)']],
            ],
            $src,
            $map,
        );

        $this->assertStringContainsString('/Color#20Space /Device#20RGB', $output);
        $this->assertStringContainsString('/CS#201 /Spot#20Color', $output);
        $this->assertStringContainsString('/CS2 [ /Separation /HKS#2013 /DeviceCMYK ]', $output);
        $this->assertStringContainsString('/MC0 << /#2FKey /#28Value#29 >>', $output);
    }

    /** @throws \Throwable */
    public function testCloneResourcesWritesListAndEmptyEntries(): void
    {
        $src = $this->loadFixture();
        $map = new ObjectMap();
        $cloner = new ResourceCloner(0);

        $output = $cloner->cloneResources(['ColorSpace' => ['/A', '/B'], 'Font' => []], $src, $map);

        $this->assertStringContainsString('/ColorSpace [ /A /B ]', $output);
        $this->assertStringContainsString('/Font << >>', $output);
    }

    /** @throws \Throwable */
    public function testEnqueueObjectEscapesDictionaryKeysAndNameValues(): void
    {
        $src = $this->makeMockSourceDocument([
            '1_0' => [
                [
                    '<<',
                    [
                        ['/', 'My Key'],
                        ['/', 'Some/Value'],
                        ['/', '/Lead'],
                        ['[', [['/', 'Separation'], ['/', 'Spot Color']]],
                    ],
                ],
            ],
        ]);
        $map = new ObjectMap();
        $cloner = new ResourceCloner(0);

        $cloner->enqueueObject('1_0', $src, $map);
        $flushed = $map->flush();

        $this->assertStringContainsString('/My#20Key /Some#2FValue', $flushed);
        $this->assertStringContainsString('/#2FLead [/Separation /Spot#20Color]', $flushed);
    }

    /** @throws \Throwable */
    public function testGetContentStreamMultipleFlateRefsAreDecodedBeforeConcatenation(): void
    {
        $streamA = \gzcompress('q 1 0 0 1 10 20 cm');
        $streamB = \gzcompress('BT /F1 12 Tf ET');
        $this->assertNotFalse($streamA);
        $this->assertNotFalse($streamB);

        $src = $this->makeMockSourceDocument([
            '1_0' => [
                [
                    '<<',
                    [
                        ['/', 'Filter'],
                        ['/', 'FlateDecode'],
                    ],
                ],
                ['stream', $streamA],
            ],
            '2_0' => [
                [
                    '<<',
                    [
                        ['/', 'Filter'],
                        ['/', 'FlateDecode'],
                    ],
                ],
                ['stream', $streamB],
            ],
        ]);
        $cloner = new ResourceCloner(0);

        $combined = $cloner->getContentStream(['Contents' => ['1_0', '2_0']], $src);

        $this->assertSame('', $combined['filter']);
        $this->assertStringContainsString('q 1 0 0 1 10 20 cm', $combined['bytes']);
        $this->assertStringContainsString('BT /F1 12 Tf ET', $combined['bytes']);
    }

    /** @throws \Throwable */
    public function testCloneResourcesPreservesNestedNumericResourceNames(): void
    {
        $src = $this->makeMockSourceDocument([
            '11_0' => [
                ['numeric', 7],
            ],
        ]);
        $map = new ObjectMap();
        $cloner = new ResourceCloner(0);

        $output = $cloner->cloneResources(
            [
                'ExtGState' => [
                    'GS1' => [
                        9 => '11_0',
                    ],
                ],
            ],
            $src,
            $map,
        );

        $this->assertStringContainsString('/ExtGState << /GS1 << /9 ', $output);
    }

    /** @throws \Throwable */
    public function testGetContentStreamReturnsEmptyResultWhenStreamObjectHasNoBytes(): void
    {
        $src = $this->makeMockSourceDocument([
            '1_0' => [
                [
                    '<<',
                    [
                        ['not-a-name', 'Filter'],
                        ['/',          'FlateDecode'],
                    ],
                ],
            ],
        ]);
        $cloner = new ResourceCloner(0);

        $result = $cloner->getContentStream(['Contents' => '1_0'], $src);

        $this->assertSame('', $result['bytes']);
        $this->assertSame('', $result['filter']);
        $this->assertSame(0, $result['length']);
    }

    // -------------------------------------------------------------------------
    // enqueueObject - dedup and cycle safety
    // -------------------------------------------------------------------------

    /** @throws \Throwable */
    public function testEnqueueObjectDedupReturnsSameDestNumber(): void
    {
        $src = $this->loadFixture();
        $map = new ObjectMap();
        $cloner = new ResourceCloner(0);

        $num1 = $cloner->enqueueObject('5_0', $src, $map);
        $num2 = $cloner->enqueueObject('5_0', $src, $map);

        // Same source ref must always map to the same destination number.
        $this->assertSame($num1, $num2);
        // pon must be incremented only once.
        $this->assertSame(1, $cloner->getPon());
    }

    /** @throws \Throwable */
    public function testEnqueueObjectDedupAfterFlush(): void
    {
        $src = $this->loadFixture();
        $map = new ObjectMap();
        $cloner = new ResourceCloner(0);

        $num1 = $cloner->enqueueObject('5_0', $src, $map);
        $map->flush();

        // After flushing the queue, the map must still hold the allocation.
        $num2 = $cloner->enqueueObject('5_0', $src, $map);
        $this->assertSame($num1, $num2);
        // No new pon increment.
        $this->assertSame(1, $cloner->getPon());
    }

    /** @throws \Throwable */
    public function testEnqueueObjectForUndefinedRefEmitsNullObject(): void
    {
        $src = $this->loadFixture();
        $map = new ObjectMap();
        $cloner = new ResourceCloner(0);

        // 99_0 does not exist in the fixture - must get a null placeholder.
        $destNum = $cloner->enqueueObject('99_0', $src, $map);
        $this->assertGreaterThan(0, $destNum);

        $flushed = $map->flush();
        $this->assertStringContainsString($destNum . ' 0 obj', $flushed);
        $this->assertStringContainsString('null', $flushed);
        $this->assertStringContainsString('endobj', $flushed);
    }

    /** @throws \Throwable */
    public function testEnqueueObjectReturnsAllocatedNumberWhenSourceIsPending(): void
    {
        $src = $this->makeMockSourceDocument([]);
        $map = $this->createStub(ObjectMap::class);
        $cloner = new ResourceCloner(0);

        $map->method('has')->willReturnCallback(static fn(string $srcRef): bool => $srcRef !== '7_0');
        $map->method('isInProgress')->willReturnCallback(static fn(string $srcRef): bool => $srcRef === '7_0');
        $map->method('get')->willReturnCallback(static fn(string $srcRef): int => $srcRef === '7_0' ? 7 : 0);

        $result = $cloner->enqueueObject('7_0', $src, $map);

        $this->assertSame(7, $result);
    }

    /** @throws \Throwable */
    public function testEnqueueObjectSerializesStreamObject(): void
    {
        $src = $this->loadFixture();
        $map = new ObjectMap();
        $cloner = new ResourceCloner(0);

        // Object 4_0 is a stream object in the fixture.
        $destNum = $cloner->enqueueObject('4_0', $src, $map);
        $flushed = $map->flush();

        $this->assertStringContainsString($destNum . ' 0 obj', $flushed);
        $this->assertStringContainsString('stream', $flushed);
        $this->assertStringContainsString('endstream', $flushed);
        $this->assertStringContainsString('endobj', $flushed);
    }

    /** @throws \Throwable */
    public function testEnqueueObjectMultipleDistinctRefsIncreasePon(): void
    {
        $src = $this->loadFixture();
        $map = new ObjectMap();
        $cloner = new ResourceCloner(5);

        $cloner->enqueueObject('4_0', $src, $map);
        $cloner->enqueueObject('5_0', $src, $map);

        // Each unique ref increments pon once.
        $this->assertSame(7, $cloner->getPon());
    }

    /** @throws \Throwable */
    public function testEnqueueObjectSerializesFirstScalarValueWhenNoDictOrStreamExists(): void
    {
        $src = $this->makeMockSourceDocument([
            '1_0' => [
                ['endobj', ''],
                ['numeric', 123],
            ],
        ]);
        $map = new ObjectMap();
        $cloner = new ResourceCloner(0);

        $destNum = $cloner->enqueueObject('1_0', $src, $map);
        $flushed = $map->flush();

        $this->assertStringContainsString($destNum . ' 0 obj', $flushed);
        $this->assertStringContainsString("\n123\n", $flushed);
    }

    /** @throws \Throwable */
    public function testEnqueueObjectSerializesFirstArrayValueWhenScalarObjectContainsArrayToken(): void
    {
        $src = $this->makeMockSourceDocument([
            '1_0' => [
                [
                    '[',
                    [
                        ['numeric', 1],
                        ['numeric', 2],
                        ['/', 'Name'],
                    ],
                ],
            ],
        ]);
        $map = new ObjectMap();
        $cloner = new ResourceCloner(0);

        $cloner->enqueueObject('1_0', $src, $map);
        $flushed = $map->flush();

        $this->assertStringContainsString('[1 2 /Name]', $flushed);
    }

    /** @throws \Throwable */
    public function testEnqueueObjectScalarObjRefRemapsAndQueuesReferencedObject(): void
    {
        $src = $this->makeMockSourceDocument([
            '1_0' => [
                ['objref', '2 0 R'],
            ],
            '2_0' => [
                ['numeric', 7],
            ],
        ]);
        $map = new ObjectMap();
        $cloner = new ResourceCloner(0);

        $cloner->enqueueObject('1_0', $src, $map);
        $flushed = $map->flush();

        $this->assertSame(2, \substr_count($flushed, "endobj\n"));
        $this->assertMatchesRegularExpression('/\d+ 0 R/', $flushed);
        $this->assertStringContainsString("\n7\n", $flushed);
    }

    /** @throws \Throwable */
    public function testEnqueueObjectScalarFallbackReturnsNullWhenNoSerializableValueExists(): void
    {
        $src = $this->makeMockSourceDocument([
            '1_0' => [
                ['endobj', ''],
                'junk-token',
            ],
        ]);
        $map = new ObjectMap();
        $cloner = new ResourceCloner(0);

        $cloner->enqueueObject('1_0', $src, $map);
        $flushed = $map->flush();

        $this->assertStringContainsString("\nnull\n", $flushed);
    }

    /** @throws \Throwable */
    public function testEnqueueObjectSerializesDictionaryValuesAcrossTokenTypes(): void
    {
        $src = $this->makeMockSourceDocument([
            '1_0' => [
                [
                    '<<',
                    [
                        ['/', 'Name'],
                        ['string', 'Demo'],
                        ['/', 'Hex'],
                        ['hex', 'CAFE'],
                        ['/', 'Nums'],
                        [
                            '[',
                            [
                                ['numeric', 1],
                                ['numeric', 2],
                            ],
                        ],
                        ['/', 'Ref'],
                        ['objref', '2 0 R'],
                        ['/', 'Kind'],
                        ['/', 'Subtype'],
                    ],
                ],
            ],
            '2_0' => [
                ['numeric', 55],
            ],
        ]);
        $map = new ObjectMap();
        $cloner = new ResourceCloner(0);

        $cloner->enqueueObject('1_0', $src, $map);
        $flushed = $map->flush();

        $this->assertStringContainsString('/Name (Demo)', $flushed);
        $this->assertStringContainsString('/Hex <CAFE>', $flushed);
        $this->assertStringContainsString('/Nums [1 2]', $flushed);
        $this->assertStringContainsString('/Kind /Subtype', $flushed);
        $this->assertMatchesRegularExpression('/\/Ref \d+ 0 R/', $flushed);
    }

    /**
     * tc-lib-pdf-parser tags literal-string dictionary values with the open-paren
     * byte `(` and hex-string values with `<`, so `serializeValue()` must emit
     * them with their `( )` / `< >` delimiters, for example
     * `/FontFamily (Futura PT Book)`. This test mirrors
     * testEnqueueObjectSerializesDictionaryValuesAcrossTokenTypes above but
     * uses the parser's actual token tags.
     *
     * @throws \Throwable
     */
    public function testEnqueueObjectPreservesDelimitersForRealParserTokenTags(): void
    {
        $src = $this->makeMockSourceDocument([
            '1_0' => [
                [
                    '<<',
                    [
                        ['/', 'FontFamily'],
                        ['(', 'Futura PT Book'],
                        ['/', 'CIDSet'],
                        ['<', 'CAFE'],
                    ],
                ],
            ],
        ]);
        $map = new ObjectMap();
        $cloner = new ResourceCloner(0);

        $cloner->enqueueObject('1_0', $src, $map);
        $flushed = $map->flush();

        $this->assertStringContainsString('/FontFamily (Futura PT Book)', $flushed);
        $this->assertStringContainsString('/CIDSet <CAFE>', $flushed);
    }

    /** @throws \Throwable */
    public function testEnqueueObjectDoesNotDoubleEscapeParserLiteralStrings(): void
    {
        $src = $this->makeMockSourceDocument([
            '1_0' => [
                [
                    '<<',
                    [
                        ['/', 'Lookup'],
                        ['(', '\\001\\002\\003'],
                    ],
                ],
            ],
        ]);
        $map = new ObjectMap();
        $cloner = new ResourceCloner(0);

        $cloner->enqueueObject('1_0', $src, $map);
        $flushed = $map->flush();

        $this->assertStringContainsString('/Lookup (\\001\\002\\003)', $flushed);
        $this->assertStringNotContainsString('/Lookup (\\\\001\\\\002\\\\003)', $flushed);
    }

    /** @throws \Throwable */
    public function testEnqueueObjectSerializesStreamFilterAndSkipsMalformedDictPairs(): void
    {
        $src = $this->makeMockSourceDocument([
            '1_0' => [
                [
                    '<<',
                    [
                        ['/', 'Filter'],
                        ['/', 'ASCIIHexDecode'],
                        ['/', 'Length'],
                        ['numeric', 999],
                        ['not-a-name', 'IgnoreMe'],
                        ['numeric', 77],
                        ['/', []],
                        ['string', 'skip'],
                    ],
                ],
                ['stream', 'ABCD'],
            ],
        ]);
        $map = new ObjectMap();
        $cloner = new ResourceCloner(0);

        $cloner->enqueueObject('1_0', $src, $map);
        $flushed = $map->flush();

        $this->assertStringContainsString('/Filter /ASCIIHexDecode', $flushed);
        $this->assertStringContainsString('/Length 4', $flushed);
        $this->assertStringNotContainsString('999', $flushed);
        $this->assertStringNotContainsString('IgnoreMe', $flushed);
        $this->assertStringNotContainsString('skip', $flushed);
    }

    /** @throws \Throwable */
    public function testEnqueueObjectSerializesNestedDictionariesAndFallbackTokens(): void
    {
        $src = $this->makeMockSourceDocument([
            '1_0' => [
                [
                    '<<',
                    [
                        ['/', 'Nested'],
                        [
                            '<<',
                            [
                                ['/', 'Flag'],
                                ['numeric', 1],
                            ],
                        ],
                        ['/', 'Literal'],
                        ['token', ['not-scalar']],
                        ['/', 'Unknown'],
                        [null, ['still-not-scalar']],
                    ],
                ],
            ],
            '2_0' => [
                [
                    '[',
                    [
                        5,
                        ['numeric', 2],
                    ],
                ],
            ],
        ]);
        $map = new ObjectMap();
        $cloner = new ResourceCloner(0);

        $cloner->enqueueObject('1_0', $src, $map);
        $cloner->enqueueObject('2_0', $src, $map);
        $flushed = $map->flush();

        $this->assertStringContainsString('/Nested << /Flag 1>>', $flushed);
        $this->assertStringContainsString('/Literal token', $flushed);
        $this->assertStringContainsString('/Unknown null', $flushed);
        $this->assertStringContainsString('[5 2]', $flushed);
    }

    /** @throws \Throwable */
    public function testEnqueueObjectSkipsNonArrayEntriesBeforeReturningNullFallback(): void
    {
        $src = $this->makeMockSourceDocument([
            '1_0' => [
                'junk-token',
                123,
                ['endobj', ''],
                ['<<', null],
            ],
        ]);
        $map = new ObjectMap();
        $cloner = new ResourceCloner(0);

        $cloner->enqueueObject('1_0', $src, $map);
        $flushed = $map->flush();

        $this->assertStringContainsString("\nnull\n", $flushed);
    }

    // -------------------------------------------------------------------------
    // Encryption of cloned objects
    // -------------------------------------------------------------------------

    /** @throws \Throwable */
    public function testEnqueueObjectEncryptsStreamsAndStrings(): void
    {
        $src = $this->makeMockSourceDocument([
            '1_0' => [
                [
                    '<<',
                    [
                        ['/', 'Registry'],
                        ['(', 'Adobe'],
                        ['/', 'Digest'],
                        ['<', '414243'],
                    ],
                ],
                ['stream', 'CLEARTEXT_STREAM'],
            ],
        ]);
        $map = new ObjectMap();
        $encrypt = new Encrypt(enabled: true, mode: 3, permissions: ['print']);
        $cloner = new ResourceCloner(0, 0, $encrypt);

        $destNum = $cloner->enqueueObject('1_0', $src, $map);
        $flushed = $map->flush();

        $this->assertStringNotContainsString('(Adobe)', $flushed);
        $this->assertStringNotContainsString('CLEARTEXT_STREAM', $flushed);

        $decrypt = new Decrypt($encrypt->getEncryptionData());
        $this->assertTrue($decrypt->authenticate(''));

        $matches = [];
        $this->assertSame(1, \preg_match('/\/Registry <([0-9a-f]*)>/', $flushed, $matches));
        $this->assertSame('Adobe', $decrypt->decryptString((string) \hex2bin($matches[1] ?? ''), $destNum));

        $this->assertSame(1, \preg_match('/\/Digest <([0-9a-f]*)>/', $flushed, $matches));
        $this->assertSame('ABC', $decrypt->decryptString((string) \hex2bin($matches[1] ?? ''), $destNum));

        $this->assertSame(1, \preg_match('/\nstream\n(.*)\nendstream/s', $flushed, $matches));
        $this->assertSame('CLEARTEXT_STREAM', $decrypt->decryptString($matches[1] ?? '', $destNum));
    }

    /** @throws \Throwable */
    public function testEnqueueObjectKeepsMetadataStreamInClearTextWhenNotEncrypted(): void
    {
        $src = $this->makeMockSourceDocument([
            '1_0' => [
                [
                    '<<',
                    [
                        ['/', 'Type'],
                        ['/', 'Metadata'],
                    ],
                ],
                ['stream', 'CLEARTEXT_METADATA'],
            ],
        ]);
        $map = new ObjectMap();
        $encrypt = new Encrypt(enabled: true, mode: 3, permissions: ['print'], encryptMetadata: false);
        $cloner = new ResourceCloner(0, 0, $encrypt);

        $cloner->enqueueObject('1_0', $src, $map);

        $this->assertStringContainsString('CLEARTEXT_METADATA', $map->flush());
    }

    /** @throws \Throwable */
    public function testEnqueueObjectKeepsStringsVerbatimWithoutEncryption(): void
    {
        $src = $this->makeMockSourceDocument([
            '1_0' => [
                [
                    '<<',
                    [
                        ['/', 'Registry'],
                        ['(', 'Adobe'],
                    ],
                ],
                ['stream', 'CLEARTEXT_STREAM'],
            ],
        ]);
        $map = new ObjectMap();
        $cloner = new ResourceCloner(0);

        $cloner->enqueueObject('1_0', $src, $map);
        $flushed = $map->flush();

        $this->assertStringContainsString('/Registry (Adobe)', $flushed);
        $this->assertStringContainsString('CLEARTEXT_STREAM', $flushed);
    }

    /** @throws \Throwable */
    public function testCloneResourcesEncryptsInlineStrings(): void
    {
        $src = $this->makeMockSourceDocument([]);
        $map = new ObjectMap();
        $encrypt = new Encrypt(enabled: true, mode: 3, permissions: ['print']);
        $cloner = new ResourceCloner(0, 0, $encrypt);

        $output = $cloner->cloneResources(['ColorSpace' => ['CS1' => '(PALETTE)']], $src, $map, 7);

        $this->assertStringNotContainsString('(PALETTE)', $output);

        $matches = [];
        $this->assertSame(1, \preg_match('/\/CS1 <([0-9a-f]*)>/', $output, $matches));

        $decrypt = new Decrypt($encrypt->getEncryptionData());
        $this->assertTrue($decrypt->authenticate(''));
        $this->assertSame('PALETTE', $decrypt->decryptString((string) \hex2bin($matches[1] ?? ''), 7));
    }

    // -------------------------------------------------------------------------
    // Shared resources across multiple importPage() calls (integration-level)
    // -------------------------------------------------------------------------

    /** @throws \Throwable */
    public function testSharedObjectNotDuplicatedInFlushedOutput(): void
    {
        $src = $this->loadFixture();
        $map = new ObjectMap();
        $cloner = new ResourceCloner(0);

        // Simulate two pages sharing font object 5_0.
        $resources = ['Font' => ['F1' => '5_0']];

        // First "page" import: clone resources and flush.
        $cloner->cloneResources($resources, $src, $map);
        $firstFlush = $map->flush();

        // Second "page" import: same shared resource - nothing new should be queued.
        $cloner->cloneResources($resources, $src, $map);
        $secondFlush = $map->flush();

        // First flush must contain 5_0's serialized data.
        $this->assertNotEmpty($firstFlush);
        // Second flush must be empty because 5_0 was already allocated and not re-queued.
        $this->assertSame('', $secondFlush);
    }
}
