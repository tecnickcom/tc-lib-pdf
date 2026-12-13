<?php

/**
 * HTMLStyleDeclarationCacheTest.php
 *
 * @since       2026-12-13
 * @category    Library
 * @package     Pdf
 * @author      Nicola Asuni <info@tecnick.com>
 * @copyright   2002-2026 Nicola Asuni - Tecnick.com LTD
 * @license     https://www.gnu.org/copyleft/lesser.html GNU-LGPL v3 (see LICENSE.TXT)
 * @link        https://github.com/tecnickcom/tc-lib-pdf
 *
 * This file is part of tc-lib-pdf software library.
 */

namespace Test;

/**
 * Declaration list cache of parseHTMLStyleDeclarationMap().
 */
class HTMLStyleDeclarationCacheTest extends TestUtil
{
    /** @throws \Throwable */
    private function getObject(): TestableHTML
    {
        self::setUpFontsPath();

        return new TestableHTML();
    }

    /** @throws \Throwable */
    public function testRepeatedListReturnsTheSameMap(): void
    {
        $obj = $this->getObject();
        $style = 'margin:2px 4px;color:#556677 !important;font-family:"Plum; Serif"';
        $expected = [
            'margin' => '2px 4px',
            'color' => '#556677',
            'font-family' => '"Plum; Serif"',
        ];

        $this->assertSame($expected, $obj->exposeParseHTMLStyleDeclarationMap($style));
        $this->assertSame(1, $obj->exposeHTMLStyleDeclarationCacheCount());
        $this->assertSame($expected, $obj->exposeParseHTMLStyleDeclarationMap($style));
        $this->assertSame(1, $obj->exposeHTMLStyleDeclarationCacheCount());
    }

    /** @throws \Throwable */
    public function testStoredMapIsServedFromTheCache(): void
    {
        $obj = $this->getObject();
        $obj->exposeParseHTMLStyleDeclarationMap('color:navy');
        $this->setObjectProperty($obj, 'htmlStyleDeclarationCache', ['color:navy' => ['color' => 'stored']]);

        $this->assertSame(['color' => 'stored'], $obj->exposeParseHTMLStyleDeclarationMap('color:navy'));
    }

    /** @throws \Throwable */
    public function testDistinctListsKeepTheirOwnMaps(): void
    {
        $obj = $this->getObject();

        $this->assertSame(['color' => 'teal'], $obj->exposeParseHTMLStyleDeclarationMap('color:teal'));
        $this->assertSame(['color' => 'olive'], $obj->exposeParseHTMLStyleDeclarationMap('color:olive'));
        $this->assertSame([], $obj->exposeParseHTMLStyleDeclarationMap(''));
        $this->assertSame(['color' => 'teal'], $obj->exposeParseHTMLStyleDeclarationMap('color:teal'));
        $this->assertSame(['content' => '"Fig"'], $obj->exposeParseHTMLStyleDeclarationMap('content:"Fig"'));
        $this->assertSame(['content' => '"fig"'], $obj->exposeParseHTMLStyleDeclarationMap('content:"fig"'));
        $this->assertSame(5, $obj->exposeHTMLStyleDeclarationCacheCount());
    }

    /** @throws \Throwable */
    public function testLongListIsNotStored(): void
    {
        $obj = $this->getObject();
        $limit = 1024;
        $prefix = 'width:1px;content:"';
        $short = $prefix . \str_repeat('k', $limit - \strlen($prefix) - 1) . '"';
        $long = $prefix . \str_repeat('k', $limit - \strlen($prefix)) . '"';

        $this->assertSame($limit, \strlen($short));
        $this->assertSame('1px', $obj->exposeParseHTMLStyleDeclarationMap($short)['width'] ?? '');
        $this->assertSame(1, $obj->exposeHTMLStyleDeclarationCacheCount());
        $this->assertSame('1px', $obj->exposeParseHTMLStyleDeclarationMap($long)['width'] ?? '');
        $this->assertSame(1, $obj->exposeHTMLStyleDeclarationCacheCount());
    }

    /** @throws \Throwable */
    public function testCacheIsBoundedBySize(): void
    {
        $obj = $this->getObject();
        for ($idx = 0; $idx < 40; ++$idx) {
            $style = 'order:' . $idx . ';content:"' . \str_repeat('w', 900) . '"';
            $this->assertSame((string) $idx, $obj->exposeParseHTMLStyleDeclarationMap($style)['order'] ?? '');

            /** @var array<string, mixed> $cache */
            $cache = $this->getObjectProperty($obj, 'htmlStyleDeclarationCache');
            $total = 0;
            foreach (\array_keys($cache) as $key) {
                $total += \strlen($key);
            }

            $this->assertGreaterThan(0, $total);
            $this->assertLessThanOrEqual(16_384, $total);
            $this->assertSame($total, $this->getObjectProperty($obj, 'htmlStyleDeclarationBytes'));
        }
    }

    /** @throws \Throwable */
    public function testCacheIsBounded(): void
    {
        $obj = $this->getObject();
        for ($idx = 0; $idx < 256; ++$idx) {
            $obj->exposeParseHTMLStyleDeclarationMap('z-index:' . $idx);
        }

        $this->assertSame(256, $obj->exposeHTMLStyleDeclarationCacheCount());
        $this->assertSame(['z-index' => '256'], $obj->exposeParseHTMLStyleDeclarationMap('z-index:256'));
        $this->assertSame(1, $obj->exposeHTMLStyleDeclarationCacheCount());
    }
}
