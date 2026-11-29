<?php

/**
 * HTMLWrappedLineBoxTest.php
 *
 * @since       2026-11-29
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
 * Line boxes of HTML text fragments that wrap over several lines next to text with
 * a different font size.
 *
 * @since       2026-11-29
 * @category    Library
 * @package     Pdf
 * @author      Nicola Asuni <info@tecnick.com>
 * @copyright   2002-2026 Nicola Asuni - Tecnick.com LTD
 * @license     https://www.gnu.org/copyleft/lesser.html GNU-LGPL v3 (see LICENSE)
 * @link        https://github.com/tecnickcom/tc-lib-pdf
 */
class HTMLWrappedLineBoxTest extends TestUtil
{
    private const DELTA = 1e-6;

    private const SMALL = 'this small text is long enough to wrap onto the next line of the box';

    public static function setUpBeforeClass(): void
    {
        self::setUpFontsPath();
    }

    /**
     * Renders the HTML in a 60 mm box and returns the text fragments with the top of
     * their first line (y) and of their last line (last).
     *
     * @return list<array{txt: string, y: float, last: float}>
     *
     * @throws \Throwable
     */
    private function render(string $html, float $width = 60.0): array
    {
        $obj = new TestableHTMLBBoxProbe();
        $this->initFontAndPage($obj);
        $obj->exposeResetBBoxTrace();
        $obj->getHTMLCell($html, 0, 0, $width, 0);
        $trace = [];
        foreach ($obj->exposeGetBBoxTrace() as $entry) {
            $trace[] = ['txt' => \trim($entry['txt']), 'y' => $entry['in_y'], 'last' => $entry['bbox_y']];
        }

        return $trace;
    }

    /**
     * Returns the first fragment that starts with the given text.
     *
     * @param list<array{txt: string, y: float, last: float}> $trace
     *
     * @return array{txt: string, y: float, last: float}
     */
    private function fragment(array $trace, string $start): array
    {
        foreach ($trace as $frag) {
            if ($start !== '' && \str_starts_with($frag['txt'], $start)) {
                return $frag;
            }
        }

        $this->fail('No fragment starts with "' . $start . '"');
    }

    /**
     * Returns the line advance of the 10 pt body text and the top of a small (2/3)
     * fragment within a 10 pt line.
     *
     * @return array{advance: float, smalltop: float}
     *
     * @throws \Throwable
     */
    private function getReferenceMetrics(): array
    {
        $trace = $this->render('<div>a<small>b</small><br/>c</div>');

        return [
            'advance' => $this->fragment($trace, 'c')['y'],
            'smalltop' => $this->fragment($trace, 'b')['y'],
        ];
    }

    /** @throws \Throwable */
    public function testSmallTextWrappingAfterBodyTextStartsBelowTheFirstLine(): void
    {
        $ref = $this->getReferenceMetrics();
        $trace = $this->render('<div>note <small>' . self::SMALL . '</small> then normal text</div>');

        $first = $this->fragment($trace, 'this small');
        $this->assertEqualsWithDelta($ref['smalltop'], $first['y'], self::DELTA);

        // The rest of the small text shares the second line with the body text that
        // follows it, on the same baseline as on the first line.
        $rest = $trace[2] ?? null;
        $this->assertNotNull($rest);
        $this->assertNotSame($first['txt'], $rest['txt']);
        $this->assertStringEndsWith('of the box', $rest['txt']);
        $this->assertEqualsWithDelta($ref['advance'] + $ref['smalltop'], $rest['y'], self::DELTA);
        $this->assertEqualsWithDelta($ref['advance'], $this->fragment($trace, 'then')['y'], self::DELTA);
    }

    /** @throws \Throwable */
    public function testSmallTextAtLineStartSharesItsLastLineWithTallerText(): void
    {
        $ref = $this->getReferenceMetrics();
        $trace = $this->render('<div><small>' . self::SMALL . ' and some more words</small> after</div>');

        $after = $this->fragment($trace, 'after');
        $last = $trace[1] ?? null;
        $this->assertNotNull($last);
        $this->assertSame('', \str_replace(\explode(' ', $last['txt']), '', \str_replace(' ', '', $last['txt'])));
        // The last small line is aligned on the baseline of the 10 pt text after it.
        $this->assertEqualsWithDelta($after['y'] + $ref['smalltop'], $last['y'], self::DELTA);
        // The small lines before it keep the small line pitch.
        $this->assertLessThan($ref['advance'], $after['y'] - ($trace[0]['last'] ?? 0.0));
    }

    /** @throws \Throwable */
    public function testTextAfterALargerWrappedFragmentSharesItsBaseline(): void
    {
        $trace = $this->render(
            '<div>note <span style="font-size:14pt">this big text is long enough to wrap onto the next line</span>'
            . ' then normal text</div>',
        );

        $note = $this->fragment($trace, 'note');
        $big = $this->fragment($trace, 'this big');
        $then = $this->fragment($trace, 'then');
        $this->assertGreaterThan($big['y'], $big['last']);
        // The 10 pt text sits at the same depth below the 14 pt glyph top on the first
        // and on the last line.
        $this->assertEqualsWithDelta($note['y'] - $big['y'], $then['y'] - $big['last'], self::DELTA);
    }

    /** @throws \Throwable */
    public function testSmallerTextAfterAWrappedFragmentSharesItsBaseline(): void
    {
        $ref = $this->getReferenceMetrics();
        $trace = $this->render(
            '<div>this body text is long enough to wrap onto the next line <small>small</small> end</div>',
        );

        $body = $this->fragment($trace, 'this body');
        $small = $this->fragment($trace, 'small');
        $this->assertGreaterThan($body['y'], $body['last']);
        $this->assertEqualsWithDelta($body['last'] + $ref['smalltop'], $small['y'], self::DELTA);
    }

    /** @throws \Throwable */
    public function testSameSizeTextKeepsOneFragmentPerRun(): void
    {
        $ref = $this->getReferenceMetrics();
        $trace = $this->render(
            '<div>one two three four five six seven eight nine ten <i>italic</i> eleven twelve thirteen fourteen'
            . ' fifteen sixteen</div>',
        );

        $this->assertCount(3, $trace);
        $first = $this->fragment($trace, 'one');
        $this->assertSame(0.0, $first['y']);
        $this->assertEqualsWithDelta($ref['advance'], $first['last'], self::DELTA);
        $this->assertEqualsWithDelta($ref['advance'], $this->fragment($trace, 'italic')['y'], self::DELTA);
        $this->assertEqualsWithDelta($ref['advance'], $this->fragment($trace, 'eleven')['y'], self::DELTA);
    }

    /** @throws \Throwable */
    public function testTallerBoldWordAlignsTheTextOnBothSides(): void
    {
        // The bold core font has a larger ascent and height than the regular one.
        $trace = $this->render(
            '<div>one two three four five six seven eight nine ten <b>bold</b> eleven twelve thirteen fourteen</div>',
        );

        $tail = $this->fragment($trace, 'nine');
        $bold = $this->fragment($trace, 'bold');
        $after = $this->fragment($trace, 'eleven');
        $this->assertSame('one two three four five six seven eight', $this->fragment($trace, 'one')['txt']);
        $this->assertGreaterThan($bold['y'], $tail['y']);
        $this->assertEqualsWithDelta($tail['y'], $after['y'], self::DELTA);
    }

    /** @throws \Throwable */
    public function testCenteredTextIsNotSplit(): void
    {
        $trace = $this->render(
            '<div style="text-align:center">note <small>' . self::SMALL . '</small> then normal text</div>',
        );

        $this->assertCount(3, $trace);
    }
}
