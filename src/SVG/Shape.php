<?php

declare(strict_types=1);

/**
 * Shape.php
 *
 * @category  Library
 * @package   Pdf
 * @author    Nicola Asuni <info@tecnick.com>
 * @copyright 2002-2026 Nicola Asuni - Tecnick.com LTD
 * @license   https://www.gnu.org/copyleft/lesser.html GNU-LGPL v3 (see LICENSE)
 * @link      https://github.com/tecnickcom/tc-lib-pdf
 *
 * This file is part of tc-lib-pdf software library.
 */

namespace Com\Tecnick\Pdf\SVG;

use Com\Tecnick\Pdf\Exception;

/**
 * Com\Tecnick\Pdf\SVG\Shape
 *
 * SVG basic shapes, paths and images.
 *
 * @category  Library
 * @package   Pdf
 * @author    Nicola Asuni <info@tecnick.com>
 * @copyright 2002-2026 Nicola Asuni - Tecnick.com LTD
 * @license   https://www.gnu.org/copyleft/lesser.html GNU-LGPL v3 (see LICENSE)
 * @link      https://github.com/tecnickcom/tc-lib-pdf
 *
 * @phpstan-require-extends \Com\Tecnick\Pdf\SVG
 *
 * @phpstan-import-type TSVGStyle from \Com\Tecnick\Pdf\SVG
 * @phpstan-import-type TSVGAttributes from \Com\Tecnick\Pdf\SVG
 */
trait Shape
{
    /**
     * Parse the SVG Start tag 'path'.
     *
     * @param \XMLParser $parser The XML parser.
     * @param int $soid ID of the current SVG object.
     * @param TSVGAttributes $attr SVG attributes.
     * @param TSVGStyle $svgstyle Current SVG style.
     * @param TSVGStyle $prev_svgstyle Previous SVG style.
     * @param TSVGStyle $prev_svgstyle Previous SVG style.
     *
     * @return string
     *
     * @throws \Com\Tecnick\File\Exception
     * @throws \Com\Tecnick\Pdf\Font\Exception
     * @throws \Com\Tecnick\Pdf\Image\Exception
     * @throws \Com\Tecnick\Pdf\Exception
     * @throws \Com\Tecnick\Pdf\Graph\Exception
     * @throws \Com\Tecnick\Pdf\Page\Exception
     * @throws \Com\Tecnick\Unicode\Exception
     */
    protected function parseSVGTagSTARTpath(
        \XMLParser $parser,
        int $soid,
        array $attr,
        array $svgstyle,
        array $prev_svgstyle,
    ): string {
        $svgobjs = &$this->svgobjs;
        if (!isset($svgobjs[$soid])) {
            return '';
        }
        $svgobj = &$this->getSVGObjRef($soid);

        if ($svgobj['textmode']['invisible']) {
            return '';
        }
        if (!isset($attr['d']) || $attr['d'] === '') {
            return '';
        }

        $ptd = \trim($attr['d']);

        $posx = isset($attr['x']) ? $this->svgUnitToUnit($attr['x'], $soid) : 0.0;
        $posy = isset($attr['y']) ? $this->svgUnitToUnit($attr['y'], $soid) : 0.0;
        $width = isset($attr['width']) ? $this->svgUnitToUnit($attr['width'], $soid) : 1.0;
        $height = isset($attr['height']) ? $this->svgUnitToUnit($attr['height'], $soid) : 1.0;
        $tmx = $this->graph->getCtmProduct($svgstyle['transfmatrix'], [$width, 0.0, 0.0, $height, $posx, $posy]);

        $out = '';

        if ($svgobj['clipmode']) {
            if (!$this->hasSVGPathArea($ptd)) {
                // geometry without interior adds nothing to a clipping region
                return '';
            }

            $out .= $this->getOutSVGTransformation($tmx, $soid);
            $out .= $this->getSVGPath($soid, $ptd, $this->getSVGClipMode($svgstyle));
            return $out;
        }

        $out .= $this->graph->getStartTransform();
        $out .= $this->getOutSVGTransformation($tmx, $soid);
        $paintstyle = $svgstyle;
        if ($paintstyle['fill'] !== 'none' && $paintstyle['fill'] !== '' && !$this->hasSVGPathArea($ptd)) {
            // geometry without interior is never filled
            $paintstyle['fill'] = 'none';
        }
        $obstyle = '';
        $emptyclips = $this->svgemptyclips;
        $out .= $this->parseSVGStyle(
            $parser,
            $soid,
            $paintstyle,
            $prev_svgstyle,
            $posx,
            $posy,
            $width,
            $height,
            $obstyle,
            'getSVGPath',
            [$soid, $ptd, 'CNZ'],
        );
        if ($this->svgemptyclips !== $emptyclips) {
            // an empty clipping region hides the element
            $this->graph->getStopTransform();
            return '';
        }

        if ($obstyle !== '') {
            $out .= $this->getSVGPath($soid, $ptd, $obstyle);
        }

        if ($this->hasSVGMarker($svgstyle)) {
            $segments = $this->getSVGPathMarkerSegments($soid, $ptd);
            $out .= $this->renderSVGMarkersForSegments($parser, $soid, $svgstyle, $segments);
        }

        $out .= $this->graph->getStopTransform();

        return $out;
    }

    /**
     * Parse the SVG Start tag 'rect'.
     *
     * @param \XMLParser $parser The XML parser.
     * @param int $soid ID of the current SVG object.
     * @param TSVGAttributes $attr SVG attributes.
     * @param TSVGStyle $svgstyle Current SVG style.
     * @param TSVGStyle $prev_svgstyle Previous SVG style.
     *
     * @return string
     *
     * @throws \Com\Tecnick\File\Exception
     * @throws \Com\Tecnick\Pdf\Font\Exception
     * @throws \Com\Tecnick\Pdf\Image\Exception
     * @throws \Com\Tecnick\Pdf\Exception
     * @throws \Com\Tecnick\Pdf\Graph\Exception
     */
    protected function parseSVGTagSTARTrect(
        \XMLParser $parser,
        int $soid,
        array $attr,
        array $svgstyle,
        array $prev_svgstyle,
    ): string {
        $svgobjs = &$this->svgobjs;
        if (!isset($svgobjs[$soid])) {
            return '';
        }
        $svgobj = &$this->getSVGObjRef($soid);

        if ($svgobj['textmode']['invisible']) {
            return '';
        }
        $posx = isset($attr['x']) ? $this->svgUnitToUnit($attr['x'], $soid) : 0.0;
        $posy = isset($attr['y']) ? $this->svgUnitToUnit($attr['y'], $soid) : 0.0;
        $width = isset($attr['width']) ? $this->svgUnitToUnit($attr['width'], $soid) : 0.0;
        $height = isset($attr['height']) ? $this->svgUnitToUnit($attr['height'], $soid) : 0.0;
        [$prx, $pry] = $this->getSVGAutoRadii($attr, $soid);
        if ($width <= 0.0 || $height <= 0.0) {
            // a rectangle without area is not rendered
            return '';
        }

        $out = '';
        if ($svgobj['clipmode']) {
            $out .= $this->getOutSVGTransformation($svgstyle['transfmatrix'], $soid);
            $out .= $this->graph->getRoundedRect(
                $posx,
                $posy,
                $width,
                $height,
                $prx,
                $pry,
                '1111',
                $this->getSVGClipMode($svgstyle),
            );
            return $out;
        }
        $out .= $this->graph->getStartTransform();
        $out .= $this->getOutSVGTransformation($svgstyle['transfmatrix'], $soid);
        $obstyle = '';
        $emptyclips = $this->svgemptyclips;
        $out .= $this->parseSVGStyle(
            $parser,
            $soid,
            $svgstyle,
            $prev_svgstyle,
            $posx,
            $posy,
            $width,
            $height,
            $obstyle,
            'getRoundedRect',
            [$posx, $posy, $width, $height, $prx, $pry, '1111', 'CNZ'],
        );
        if ($this->svgemptyclips !== $emptyclips) {
            // an empty clipping region hides the element
            $this->graph->getStopTransform();
            return '';
        }

        if ($obstyle !== '') {
            $out .= $this->graph->getRoundedRect($posx, $posy, $width, $height, $prx, $pry, '1111', $obstyle);
        }

        $out .= $this->graph->getStopTransform();

        return $out;
    }

    /**
     * Parse the SVG Start tag 'circle'.
     *
     * @param \XMLParser $parser The XML parser.
     * @param int $soid ID of the current SVG object.
     * @param TSVGAttributes $attr SVG attributes.
     * @param TSVGStyle $svgstyle Current SVG style.
     * @param TSVGStyle $prev_svgstyle Previous SVG style.
     *
     * @return string
     *
     * @throws \Com\Tecnick\File\Exception
     * @throws \Com\Tecnick\Pdf\Font\Exception
     * @throws \Com\Tecnick\Pdf\Image\Exception
     * @throws \Com\Tecnick\Pdf\Exception
     * @throws \Com\Tecnick\Pdf\Graph\Exception
     */
    protected function parseSVGTagSTARTcircle(
        \XMLParser $parser,
        int $soid,
        array $attr,
        array $svgstyle,
        array $prev_svgstyle,
    ): string {
        $svgobjs = &$this->svgobjs;
        if (!isset($svgobjs[$soid])) {
            return '';
        }
        $svgobj = &$this->getSVGObjRef($soid);

        if ($svgobj['textmode']['invisible']) {
            return '';
        }
        $crr = isset($attr['r']) ? $this->svgUnitToUnit($attr['r'], $soid) : 0.0;
        if (isset($attr['cx'])) {
            $ctx = $this->svgUnitToUnit($attr['cx'], $soid);
        } elseif (isset($attr['x'])) {
            $ctx = $this->svgUnitToUnit($attr['x'], $soid);
        } else {
            $ctx = 0.0;
        }
        if (isset($attr['cy'])) {
            $cty = $this->svgUnitToUnit($attr['cy'], $soid);
        } elseif (isset($attr['y'])) {
            $cty = $this->svgUnitToUnit($attr['y'], $soid);
        } else {
            $cty = 0.0;
        }
        if ($crr <= 0.0) {
            // a circle without area is not rendered
            return '';
        }

        $posx = $ctx - $crr;
        $posy = $cty - $crr;
        $width = 2 * $crr;
        $height = $width;
        $out = '';
        if ($svgobj['clipmode']) {
            $out .= $this->getOutSVGTransformation($svgstyle['transfmatrix'], $soid);
            $out .= $this->graph->getCircle($ctx, $cty, $crr, 0, 360, $this->getSVGClipMode($svgstyle), [], 8);
            return $out;
        }
        $out .= $this->graph->getStartTransform();
        $out .= $this->getOutSVGTransformation($svgstyle['transfmatrix'], $soid);
        $obstyle = '';
        $emptyclips = $this->svgemptyclips;
        $out .= $this->parseSVGStyle(
            $parser,
            $soid,
            $svgstyle,
            $prev_svgstyle,
            $posx,
            $posy,
            $width,
            $height,
            $obstyle,
            'getCircle',
            [$ctx, $cty, $crr, 0, 360, 'CNZ'],
        );
        if ($this->svgemptyclips !== $emptyclips) {
            // an empty clipping region hides the element
            $this->graph->getStopTransform();
            return '';
        }

        if ($obstyle !== '') {
            $out .= $this->graph->getCircle($ctx, $cty, $crr, 0, 360, $obstyle, [], 8);
        }
        $out .= $this->graph->getStopTransform();
        return $out;
    }

    /**
     * Parse the SVG Start tag 'ellipse'.
     *
     * @param \XMLParser $parser The XML parser.
     * @param int $soid ID of the current SVG object.
     * @param TSVGAttributes $attr SVG attributes.
     * @param TSVGStyle $svgstyle Current SVG style.
     * @param TSVGStyle $prev_svgstyle Previous SVG style.
     *
     * @return string
     *
     * @throws \Com\Tecnick\File\Exception
     * @throws \Com\Tecnick\Pdf\Font\Exception
     * @throws \Com\Tecnick\Pdf\Image\Exception
     * @throws \Com\Tecnick\Pdf\Exception
     * @throws \Com\Tecnick\Pdf\Graph\Exception
     */
    protected function parseSVGTagSTARTellipse(
        \XMLParser $parser,
        int $soid,
        array $attr,
        array $svgstyle,
        array $prev_svgstyle,
    ): string {
        if (!isset($this->svgobjs[$soid])) {
            return '';
        }

        $svgobjs = &$this->svgobjs;
        $svgobj = &$this->getSVGObjRef($soid);

        if ($svgobj['textmode']['invisible']) {
            return '';
        }
        [$erx, $ery] = $this->getSVGAutoRadii($attr, $soid);
        if (isset($attr['cx'])) {
            $ecx = $this->svgUnitToUnit($attr['cx'], $soid);
        } elseif (isset($attr['x'])) {
            $ecx = $this->svgUnitToUnit($attr['x'], $soid);
        } else {
            $ecx = 0.0;
        }
        if (isset($attr['cy'])) {
            $ecy = $this->svgUnitToUnit($attr['cy'], $soid);
        } elseif (isset($attr['y'])) {
            $ecy = $this->svgUnitToUnit($attr['y'], $soid);
        } else {
            $ecy = 0.0;
        }
        if ($erx <= 0.0 || $ery <= 0.0) {
            // an ellipse without area is not rendered
            return '';
        }

        $posx = $ecx - $erx;
        $posy = $ecy - $ery;
        $width = 2 * $erx;
        $height = 2 * $ery;
        $out = '';
        if ($svgobj['clipmode']) {
            $out .= $this->getOutSVGTransformation($svgstyle['transfmatrix'], $soid);
            $out .= $this->graph->getEllipse(
                $ecx,
                $ecy,
                $erx,
                $ery,
                0,
                0,
                360,
                $this->getSVGClipMode($svgstyle),
                [],
                8,
            );
            return $out;
        }
        $out .= $this->graph->getStartTransform();
        $out .= $this->getOutSVGTransformation($svgstyle['transfmatrix'], $soid);
        $obstyle = '';
        $emptyclips = $this->svgemptyclips;
        $out .= $this->parseSVGStyle(
            $parser,
            $soid,
            $svgstyle,
            $prev_svgstyle,
            $posx,
            $posy,
            $width,
            $height,
            $obstyle,
            'getEllipse',
            [$ecx, $ecy, $erx, $ery, 0, 0, 360, 'CNZ'],
        );
        if ($this->svgemptyclips !== $emptyclips) {
            // an empty clipping region hides the element
            $this->graph->getStopTransform();
            return '';
        }

        if ($obstyle !== '') {
            $out .= $this->graph->getEllipse($ecx, $ecy, $erx, $ery, 0, 0, 360, $obstyle, [], 8);
        }
        $out .= $this->graph->getStopTransform();

        return $out;
    }

    /**
     * Parse the SVG Start tag 'line'.
     *
     * @param \XMLParser $parser The XML parser.
     * @param int $soid ID of the current SVG object.
     * @param TSVGAttributes $attr SVG attributes.
     * @param TSVGStyle $svgstyle Current SVG style.
     * @param TSVGStyle $prev_svgstyle Previous SVG style.
     *
     * @return string
     *
     * @throws \Com\Tecnick\File\Exception
     * @throws \Com\Tecnick\Pdf\Font\Exception
     * @throws \Com\Tecnick\Pdf\Image\Exception
     * @throws \Com\Tecnick\Pdf\Exception
     * @throws \Com\Tecnick\Pdf\Graph\Exception
     * @throws \Com\Tecnick\Pdf\Page\Exception
     * @throws \Com\Tecnick\Unicode\Exception
     */
    protected function parseSVGTagSTARTline(
        \XMLParser $parser,
        int $soid,
        array $attr,
        array $svgstyle,
        array $prev_svgstyle,
    ): string {
        if (!isset($this->svgobjs[$soid])) {
            return '';
        }

        $svgobjs = &$this->svgobjs;
        $svgobj = &$this->getSVGObjRef($soid);

        if ($svgobj['textmode']['invisible']) {
            return '';
        }
        if ($svgobj['clipmode']) {
            return '';
        }
        $posx1 = isset($attr['x1']) ? $this->svgUnitToUnit($attr['x1'], $soid) : 0.0;
        $posy1 = isset($attr['y1']) ? $this->svgUnitToUnit($attr['y1'], $soid) : 0.0;
        $posx2 = isset($attr['x2']) ? $this->svgUnitToUnit($attr['x2'], $soid) : 0.0;
        $posy2 = isset($attr['y2']) ? $this->svgUnitToUnit($attr['y2'], $soid) : 0.0;
        $posx = $posx1;
        $posy = $posy1;
        $width = \abs($posx2 - $posx1);
        $height = \abs($posy2 - $posy1);
        $out = '';
        $out .= $this->graph->getStartTransform();
        $out .= $this->getOutSVGTransformation($svgstyle['transfmatrix'], $soid);
        // a line has no interior and is never filled
        $paintstyle = $svgstyle;
        $paintstyle['fill'] = 'none';
        $obstyle = '';
        $emptyclips = $this->svgemptyclips;
        $out .= $this->parseSVGStyle(
            $parser,
            $soid,
            $paintstyle,
            $prev_svgstyle,
            $posx,
            $posy,
            $width,
            $height,
            $obstyle,
            'getLine',
            [$posx1, $posy1, $posx2, $posy2],
        );
        if ($this->svgemptyclips !== $emptyclips) {
            // an empty clipping region hides the element
            $this->graph->getStopTransform();
            return '';
        }

        $out .= $this->graph->getLine($posx1, $posy1, $posx2, $posy2);
        $out .= $this->parseSVGLineMarkers($parser, $soid, $svgstyle, $posx1, $posy1, $posx2, $posy2);
        $out .= $this->graph->getStopTransform();
        return $out;
    }

    /**
     * Parse the SVG Start tag 'polygon'.
     *
     * @param \XMLParser $parser The XML parser.
     * @param int $soid ID of the current SVG object.
     * @param TSVGAttributes $attr SVG attributes.
     * @param TSVGStyle $svgstyle Current SVG style.
     * @param TSVGStyle $prev_svgstyle Previous SVG style.
     *
     * @return string
     *
     * @throws \Com\Tecnick\File\Exception
     * @throws \Com\Tecnick\Pdf\Font\Exception
     * @throws \Com\Tecnick\Pdf\Image\Exception
     * @throws \Com\Tecnick\Pdf\Exception
     * @throws \Com\Tecnick\Pdf\Graph\Exception
     * @throws \Com\Tecnick\Pdf\Page\Exception
     * @throws \Com\Tecnick\Unicode\Exception
     */
    protected function parseSVGTagSTARTpolygon(
        \XMLParser $parser,
        int $soid,
        array $attr,
        array $svgstyle,
        array $prev_svgstyle,
        bool $isPolyline = false,
    ): string {
        if (!isset($this->svgobjs[$soid])) {
            return '';
        }

        $svgobjs = &$this->svgobjs;
        $svgobj = &$this->getSVGObjRef($soid);

        if ($svgobj['textmode']['invisible']) {
            return '';
        }
        $pset = $this->getSVGPointList($attr['points'] ?? '', $soid);
        if ($pset === []) {
            return '';
        }
        $xmin = self::SVGMAXVAL;
        $xmax = -self::SVGMAXVAL;
        $ymin = self::SVGMAXVAL;
        $ymax = -self::SVGMAXVAL;
        foreach ($pset as $key => $val) {
            if (($key % 2) === 0) {
                $xmin = \min($xmin, $val);
                $xmax = \max($xmax, $val);
                continue;
            }

            $ymin = \min($ymin, $val);
            $ymax = \max($ymax, $val);
        }
        $posx = $xmin;
        $posy = $ymin;
        $width = $xmax - $xmin;
        $height = $ymax - $ymin;
        $hasArea = $this->hasSVGPointArea($pset);
        $out = '';
        if ($svgobj['clipmode']) {
            if (!$hasArea) {
                // geometry without interior adds nothing to a clipping region
                return '';
            }

            $out .= $this->getOutSVGTransformation($svgstyle['transfmatrix'], $soid);
            $out .= $this->graph->getPolygon($pset, $this->getSVGClipMode($svgstyle));
            return $out;
        }
        $out .= $this->graph->getStartTransform();
        $out .= $this->getOutSVGTransformation($svgstyle['transfmatrix'], $soid);
        $paintstyle = $svgstyle;
        if (!$hasArea) {
            // geometry without interior is never filled
            $paintstyle['fill'] = 'none';
        }
        $obstyle = '';
        $emptyclips = $this->svgemptyclips;
        $out .= $this->parseSVGStyle(
            $parser,
            $soid,
            $paintstyle,
            $prev_svgstyle,
            $posx,
            $posy,
            $width,
            $height,
            $obstyle,
            'getPolygon',
            [$pset, 'CNZ'],
        );
        if ($this->svgemptyclips !== $emptyclips) {
            // an empty clipping region hides the element
            $this->graph->getStopTransform();
            return '';
        }

        if ($obstyle !== '') {
            $mode = $isPolyline ? $obstyle : $this->graph->getModeWithClose($obstyle);
            $out .= $this->graph->getPolygon($pset, $mode);
        }

        $segments = $this->getSVGPolylineSegments($pset, !$isPolyline);
        $out .= $this->renderSVGMarkersForSegments($parser, $soid, $svgstyle, $segments);

        $out .= $this->graph->getStopTransform();
        return $out;
    }

    /**
     * Parse the points attribute of a polyline or polygon.
     * An odd last coordinate is dropped (SVG 2, 10.6).
     *
     * @param string $points Value of the points attribute.
     * @param int    $soid   ID of the current SVG object.
     *
     * @return list<float> Coordinates (x0, y0, x1, y1, ...), empty for fewer than two points.
     *
     * @throws \Com\Tecnick\Pdf\Exception
     */
    protected function getSVGPointList(string $points, int $soid): array
    {
        $nums = [];
        \preg_match_all(self::SVGNUMREGEX, $points, $nums);
        $vals = $nums[0] ?? [];
        if ((\count($vals) % 2) === 1) {
            \array_pop($vals);
            $this->addWarning('SVG: a polyline or polygon with an odd number of coordinates drops the last one');
        }

        if (\count($vals) < 4) {
            return [];
        }

        $pset = [];
        foreach ($vals as $val) {
            $pset[] = $this->svgUnitToUnit($val, $soid);
        }

        return $pset;
    }

    /**
     * Returns the rx and ry radii of a rect or an ellipse. A missing or 'auto'
     * radius takes the value of the other one; both missing are zero.
     *
     * @param TSVGAttributes $attr SVG attributes.
     * @param int $soid ID of the current SVG object.
     *
     * @return array{0: float, 1: float}
     *
     * @throws \Com\Tecnick\Pdf\Exception
     */
    protected function getSVGAutoRadii(array $attr, int $soid): array
    {
        $rawrx = \trim($attr['rx'] ?? 'auto');
        $rawry = \trim($attr['ry'] ?? 'auto');
        $radx = $rawrx === 'auto' || $rawrx === '' ? null : $this->svgUnitToUnit($rawrx, $soid);
        $rady = $rawry === 'auto' || $rawry === '' ? null : $this->svgUnitToUnit($rawry, $soid);

        return [$radx ?? $rady ?? 0.0, $rady ?? $radx ?? 0.0];
    }

    /**
     * Returns the graph clipping mode for the computed clip-rule of a style.
     *
     * @param TSVGStyle $svgstyle Computed SVG style.
     */
    protected function getSVGClipMode(array $svgstyle): string
    {
        return $svgstyle['clip-rule'] === 'evenodd' ? 'CEO' : 'CNZ';
    }

    /**
     * Returns true when the points enclose an area, that is when at least three
     * of them are not on one line.
     *
     * @param array<int, float> $pset Coordinates (x0, y0, x1, y1, ...).
     */
    protected function hasSVGPointArea(array $pset): bool
    {
        $count = \count($pset) - 1;
        if ($count < 5) {
            return false;
        }

        $orgx = $pset[0] ?? 0.0;
        $orgy = $pset[1] ?? 0.0;
        $dirx = 0.0;
        $diry = 0.0;
        for ($idx = 2; $idx < $count; $idx += 2) {
            $vecx = ($pset[$idx] ?? 0.0) - $orgx;
            $vecy = ($pset[$idx + 1] ?? 0.0) - $orgy;
            if ($dirx === 0.0 && $diry === 0.0) {
                // the first point away from the origin sets the direction
                $dirx = $vecx;
                $diry = $vecy;
                continue;
            }

            if (\abs(($dirx * $vecy) - ($diry * $vecx)) > self::SVGMINFLOATDIFF) {
                return true;
            }
        }

        return false;
    }

    /**
     * Returns true when a subpath of the path data encloses an area, that is
     * when its points are not all on one line. The points of a subpath are its
     * end points and the control points of its curves: a Bezier curve lies on a
     * line when all its control points do. An arc with radii bends off the line
     * between its end points. The scan stops at the first subpath with area.
     *
     * @param string $attrd Path data.
     */
    protected function hasSVGPathArea(string $attrd): bool
    {
        // current point, subpath start, last control point and its curve type,
        // subpath origin, direction and point count
        $st = [
            'x' => 0.0,
            'y' => 0.0,
            'sx' => 0.0,
            'sy' => 0.0,
            'cx' => 0.0,
            'cy' => 0.0,
            'ct' => '',
            'ox' => 0.0,
            'oy' => 0.0,
            'dx' => 0.0,
            'dy' => 0.0,
            'n' => 0,
        ];
        $offset = 0;
        $path = [];
        while (\preg_match(self::SVGPATHCMDREGEX, $attrd, $path, \PREG_OFFSET_CAPTURE, $offset) === 1) {
            $whole = $path[0] ?? ['', $offset];
            $offset = \max($offset + 1, $whole[1] + \strlen($whole[0]));
            $cmd = $path[1][0] ?? '';
            $upper = \strtoupper($cmd);
            $step = match ($upper) {
                'H', 'V' => 1,
                'M', 'L', 'T' => 2,
                'S', 'Q' => 4,
                'C' => 6,
                'A' => 7,
                default => 0,
            };
            if ($step === 0) {
                // closepath: the next subpath starts at the start of this one
                $this->startSVGAreaSubpath($st, $st['sx'], $st['sy']);
                continue;
            }

            $params = \array_map(\floatval(...), $this->getSVGPathParams($cmd, $path[2][0] ?? ''));
            $nparams = \count($params) - ($step - 1);
            for ($idx = 0; $idx < $nparams; $idx += $step) {
                $seg = \array_slice($params, $idx, $step);
                if ($this->addSVGAreaSegment($st, $upper, $cmd !== $upper, $seg, $idx === 0)) {
                    return true;
                }
            }
        }

        return false;
    }

    /**
     * Add one path segment to the scan of hasSVGPathArea() and return true when
     * its subpath encloses an area.
     *
     * @param array{x: float, y: float, sx: float, sy: float, cx: float, cy: float, ct: string, ox: float, oy: float, dx: float, dy: float, n: int} $st
     *        Scan state.
     * @param string $upper Upper case path command.
     * @param bool $rel True for a relative command.
     * @param array<int, float> $seg Segment parameters.
     * @param bool $first True for the first segment of the command.
     */
    protected function addSVGAreaSegment(array &$st, string $upper, bool $rel, array $seg, bool $first): bool
    {
        $bsx = $rel ? $st['x'] : 0.0;
        $bsy = $rel ? $st['y'] : 0.0;
        $last = \count($seg) - 1;
        $endx = $bsx + ($seg[$last - 1] ?? 0.0);
        $endy = $bsy + ($seg[$last] ?? 0.0);
        if ($upper === 'H') {
            $endx = $bsx + ($seg[0] ?? 0.0);
            $endy = $st['y'];
        } elseif ($upper === 'V') {
            $endx = $st['x'];
            $endy = $bsy + ($seg[0] ?? 0.0);
        }

        // reflection of the last control point for the smooth curves
        $refx = (2 * $st['x']) - $st['cx'];
        $refy = (2 * $st['y']) - $st['cy'];
        $ctrl = match ($upper) {
            'C' => [$bsx + ($seg[0] ?? 0.0), $bsy + ($seg[1] ?? 0.0), $bsx + ($seg[2] ?? 0.0), $bsy + ($seg[3] ?? 0.0)],
            'S' => $st['ct'] === 'C'
                ? [$refx, $refy, $bsx + ($seg[0] ?? 0.0), $bsy + ($seg[1] ?? 0.0)]
                : [$st['x'], $st['y'], $bsx + ($seg[0] ?? 0.0), $bsy + ($seg[1] ?? 0.0)],
            'Q' => [$bsx + ($seg[0] ?? 0.0), $bsy + ($seg[1] ?? 0.0)],
            'T' => $st['ct'] === 'Q' ? [$refx, $refy] : [$st['x'], $st['y']],
            default => [],
        };

        if ($upper === 'M' && $first) {
            $this->startSVGAreaSubpath($st, $endx, $endy);
            return false;
        }

        if (
            $upper === 'A'
            && ($seg[0] ?? 0.0) !== 0.0
            && ($seg[1] ?? 0.0) !== 0.0
            && ($endx !== $st['x'] || $endy !== $st['y'])
        ) {
            return true;
        }

        $ctrl[] = $endx;
        $ctrl[] = $endy;
        $npts = \count($ctrl) - 1;
        for ($pdx = 0; $pdx < $npts; $pdx += 2) {
            if ($this->addSVGAreaPoint($st, $ctrl[$pdx] ?? 0.0, $ctrl[$pdx + 1] ?? 0.0)) {
                return true;
            }
        }

        $st['ct'] = match ($upper) {
            'C', 'S' => 'C',
            'Q', 'T' => 'Q',
            default => '',
        };
        $st['cx'] = $npts > 2 ? $ctrl[$npts - 3] ?? 0.0 : $endx;
        $st['cy'] = $npts > 2 ? $ctrl[$npts - 2] ?? 0.0 : $endy;
        $st['x'] = $endx;
        $st['y'] = $endy;

        return false;
    }

    /**
     * Start a new subpath in the scan of hasSVGPathArea().
     *
     * @param array{x: float, y: float, sx: float, sy: float, cx: float, cy: float, ct: string, ox: float, oy: float, dx: float, dy: float, n: int} $st
     *        Scan state.
     * @param float $ptx Start point abscissa.
     * @param float $pty Start point ordinate.
     */
    protected function startSVGAreaSubpath(array &$st, float $ptx, float $pty): void
    {
        $st['x'] = $ptx;
        $st['y'] = $pty;
        $st['sx'] = $ptx;
        $st['sy'] = $pty;
        $st['ct'] = '';
        $st['ox'] = $ptx;
        $st['oy'] = $pty;
        $st['dx'] = 0.0;
        $st['dy'] = 0.0;
        $st['n'] = 1;
    }

    /**
     * Add a point to the current subpath in the scan of hasSVGPathArea() and
     * return true when it is off the line of the previous points.
     *
     * @param array{x: float, y: float, sx: float, sy: float, cx: float, cy: float, ct: string, ox: float, oy: float, dx: float, dy: float, n: int} $st
     *        Scan state.
     * @param float $ptx Point abscissa.
     * @param float $pty Point ordinate.
     */
    protected function addSVGAreaPoint(array &$st, float $ptx, float $pty): bool
    {
        if (++$st['n'] === 1) {
            $st['ox'] = $ptx;
            $st['oy'] = $pty;
            return false;
        }

        $vecx = $ptx - $st['ox'];
        $vecy = $pty - $st['oy'];
        if ($st['dx'] === 0.0 && $st['dy'] === 0.0) {
            // the first point away from the origin sets the direction
            $st['dx'] = $vecx;
            $st['dy'] = $vecy;
            return false;
        }

        return \abs(($st['dx'] * $vecy) - ($st['dy'] * $vecx)) > self::SVGMINFLOATDIFF;
    }

    /**
     * Parse the SVG Start tag 'image'.
     *
     * A data URI is decoded and never resolved as a path. An SVG document, from a data URI
     * or a reference with the .svg extension, is drawn inside the group of the element;
     * other sources are imported as raster images before any output. A skipped image
     * records a warning and leaves no output.
     *
     * @param \XMLParser $parser The XML parser.
     * @param int $soid ID of the current SVG object.
     * @param TSVGAttributes $attr SVG attributes.
     * @param TSVGStyle $svgstyle Current SVG style.
     * @param TSVGStyle $prev_svgstyle Previous SVG style.
     *
     * @return string
     *
     * @throws \Com\Tecnick\Pdf\Font\Exception
     * @throws \Com\Tecnick\Pdf\Page\Exception
     * @throws \Com\Tecnick\File\Exception
     * @throws \Com\Tecnick\Pdf\Image\Exception
     * @throws \Com\Tecnick\Pdf\Exception
     * @throws \Com\Tecnick\Pdf\Graph\Exception
     */
    protected function parseSVGTagSTARTimage(
        \XMLParser $parser,
        int $soid,
        array $attr,
        array $svgstyle,
        array $prev_svgstyle,
    ): string {
        if (!isset($this->svgobjs[$soid])) {
            return '';
        }

        $svgobj = &$this->getSVGObjRef($soid);

        if ($svgobj['textmode']['invisible']) {
            return '';
        }
        if ($svgobj['clipmode']) {
            return '';
        }
        // SVG 2 uses plain 'href'; fall back from xlink:href for compatibility.
        $href = $attr['xlink:href'] ?? $attr['href'] ?? '';
        if ($href === '') {
            return '';
        }
        $box = [
            isset($attr['x']) ? $this->svgUnitToUnit($attr['x'], $soid) : 0.0,
            isset($attr['y']) ? $this->svgUnitToUnit($attr['y'], $soid) : 0.0,
            isset($attr['width']) ? $this->svgUnitToUnit($attr['width'], $soid) : 0.0,
            isset($attr['height']) ? $this->svgUnitToUnit($attr['height'], $soid) : 0.0,
        ];

        if (\strncasecmp(\substr($href, \strspn($href, "\t\n\r "), 5), 'data:', 5) === 0) {
            $datauri = $this->decodeDataUri($href);
            if ($datauri === null) {
                $this->addWarning('SVG: an image data URI could not be decoded; the image is skipped');
                return '';
            }

            $label = 'data:' . $datauri['mime'];
            if ($this->isSvgImageData($datauri['data'])) {
                return $this->getSVGNestedImage(
                    $parser,
                    $soid,
                    '@' . $datauri['data'],
                    $label,
                    $box,
                    $svgstyle,
                    $prev_svgstyle,
                );
            }

            return $this->getSVGRasterImage(
                $parser,
                $soid,
                '@' . $datauri['data'],
                $label,
                $box,
                $attr,
                $svgstyle,
                $prev_svgstyle,
            );
        }

        $img = $this->getSVGImageRef($soid, $href);
        if (
            'svg' === \strtolower(\trim(\pathinfo(
                ($purl = \parse_url($img, PHP_URL_PATH)) ? $purl : '',
                PATHINFO_EXTENSION,
            )))
        ) {
            return $this->getSVGNestedImage($parser, $soid, $img, $href, $box, $svgstyle, $prev_svgstyle);
        }

        return $this->getSVGRasterImage($parser, $soid, $img, $href, $box, $attr, $svgstyle, $prev_svgstyle);
    }

    /**
     * Return the reference of an image element resolved against the directory of the SVG.
     *
     * The reference is returned unchanged when the SVG has no directory, when it starts
     * with '@' (image data) or '*' (linked image), with '#', with a URI scheme, or when it
     * is an absolute path.
     *
     * @param int $soid ID of the current SVG object.
     * @param string $href Image reference.
     */
    protected function getSVGImageRef(int $soid, string $href): string
    {
        $dir = $this->svgobjs[$soid]['dir'] ?? '';
        if (
            $dir === ''
            || $href === ''
            || \in_array($href[0], ['@', '*', '#', '/', '\\'], true)
            || \preg_match('#^[A-Za-z]:[\\\\/]#', $href) === 1
            || \preg_match('#^[A-Za-z][A-Za-z0-9+.\-]*:#', $href) === 1
        ) {
            return $href;
        }

        return $dir . '/' . $href;
    }

    /**
     * Return the output of an SVG document drawn by an image element, inside the group of
     * the element, or an empty string when the document is skipped.
     *
     * @param \XMLParser $parser The XML parser.
     * @param int $soid ID of the current SVG object.
     * @param string $img Reference of the SVG document, or its data prefixed with '@'.
     * @param string $label Image reference reported in the warnings.
     * @param array{0: float, 1: float, 2: float, 3: float} $box Image box: x, y, width, height.
     * @param TSVGStyle $svgstyle Current SVG style.
     * @param TSVGStyle $prev_svgstyle Previous SVG style.
     *
     * @throws \Com\Tecnick\Pdf\Font\Exception
     * @throws \Com\Tecnick\Pdf\Page\Exception
     * @throws \Com\Tecnick\File\Exception
     * @throws \Com\Tecnick\Pdf\Image\Exception
     * @throws \Com\Tecnick\Pdf\Exception
     * @throws \Com\Tecnick\Pdf\Graph\Exception
     */
    protected function getSVGNestedImage(
        \XMLParser $parser,
        int $soid,
        string $img,
        string $label,
        array $box,
        array $svgstyle,
        array $prev_svgstyle,
    ): string {
        [$posx, $posy, $width, $height] = $box;
        $pageheight = $this->svgobjs[$soid]['pageheight'] ?? 0.0;
        $markup = $this->svgobjs[$soid]['markupresources'] ?? false;

        $out = '';
        $out .= $this->graph->getStartTransform();
        $out .= $this->getOutSVGTransformation($svgstyle['transfmatrix'], $soid);
        $emptyclips = $this->svgemptyclips;
        $out .= $this->parseSVGStyle($parser, $soid, $svgstyle, $prev_svgstyle, $posx, $posy, $width, $height);
        if ($this->svgemptyclips !== $emptyclips) {
            // an empty clipping region hides the element
            $this->graph->getStopTransform();
            return '';
        }

        try {
            $child = $this->addSVG($img, $posx, $posy, $width, $height, $pageheight, $markup);
        } catch (Exception|\Com\Tecnick\File\Exception $e) {
            $this->graph->getStopTransform();
            $reason = $e->getMessage();
            $this->addSVGImageWarning(
                $label,
                \in_array(
                    $reason,
                    [self::SVGNESTCYCLE, self::SVGNESTDEPTH, self::SVGNESTCOUNT, self::SVGNESTBYTES],
                    true,
                )
                    ? $reason
                    : '',
            );
            return '';
        }

        $out .= $this->getSetSVG($child);
        $out .= $this->graph->getStopTransform();
        return $out;
    }

    /**
     * Return the output of a raster image drawn by an image element, or an empty string
     * when the image cannot be imported.
     *
     * @param \XMLParser $parser The XML parser.
     * @param int $soid ID of the current SVG object.
     * @param string $img Image reference, or the image data prefixed with '@'.
     * @param string $label Image reference reported in the warnings.
     * @param array{0: float, 1: float, 2: float, 3: float} $box Image box: x, y, width, height.
     * @param TSVGAttributes $attr SVG attributes.
     * @param TSVGStyle $svgstyle Current SVG style.
     * @param TSVGStyle $prev_svgstyle Previous SVG style.
     *
     * @throws \Com\Tecnick\Pdf\Font\Exception
     * @throws \Com\Tecnick\Pdf\Page\Exception
     * @throws \Com\Tecnick\File\Exception
     * @throws \Com\Tecnick\Pdf\Image\Exception
     * @throws \Com\Tecnick\Pdf\Exception
     * @throws \Com\Tecnick\Pdf\Graph\Exception
     */
    protected function getSVGRasterImage(
        \XMLParser $parser,
        int $soid,
        string $img,
        string $label,
        array $box,
        array $attr,
        array $svgstyle,
        array $prev_svgstyle,
    ): string {
        [$posx, $posy, $width, $height] = $box;
        try {
            $imgid = $this->svgobjs[$soid]['markupresources'] ?? false
                ? $this->addMarkupImage($img)
                : $this->image->add($img);
        } catch (\Throwable) {
            $this->addSVGImageWarning($label);
            return '';
        }

        $out = '';
        $out .= $this->graph->getStartTransform();
        $out .= $this->getOutSVGTransformation($svgstyle['transfmatrix'], $soid);
        $emptyclips = $this->svgemptyclips;
        $out .= $this->parseSVGStyle($parser, $soid, $svgstyle, $prev_svgstyle, $posx, $posy, $width, $height);
        if ($this->svgemptyclips !== $emptyclips) {
            // an empty clipping region hides the element
            $this->graph->getStopTransform();
            return '';
        }

        // Honour preserveAspectRatio for raster images.
        $renderX = $posx;
        $renderY = $posy;
        $renderW = $width;
        $renderH = $height;
        $par = $attr['preserveAspectRatio'] ?? 'xMidYMid meet';
        if ($par !== 'none' && $width > 0.0 && $height > 0.0) {
            try {
                $imgdim = $this->image->getImageDimensionsByKey($this->image->getKey($img));
                $intrW = (float) $imgdim['width'];
                $intrH = (float) $imgdim['height'];
                if ($intrW > 0.0 && $intrH > 0.0) {
                    $parTokens = [];
                    \preg_match_all('/[a-zA-Z]+/', $par, $parTokens);
                    $parTokens = \array_values($parTokens[0] ?? []);
                    $fit = \count($parTokens) >= 2 ? $parTokens[\count($parTokens) - 1] ?? 'meet' : 'meet';
                    $scaleW = $width / $intrW;
                    $scaleH = $height / $intrH;
                    $scale = $fit === 'slice' ? \max($scaleW, $scaleH) : \min($scaleW, $scaleH);
                    $scaledW = $intrW * $scale;
                    $scaledH = $intrH * $scale;
                    $alignStr = \count($parTokens) >= 2 ? $parTokens[0] : 'xMidYMid';
                    $offX = match (\substr($alignStr, 0, 4)) {
                        'xMax' => $width - $scaledW,
                        'xMid' => ($width - $scaledW) / 2.0,
                        default => 0.0,
                    };
                    $offY = match (\substr($alignStr, 4, 4)) {
                        'YMax' => $height - $scaledH,
                        'YMid' => ($height - $scaledH) / 2.0,
                        default => 0.0,
                    };
                    $renderX = $posx + $offX;
                    $renderY = $posy + $offY;
                    $renderW = $scaledW;
                    $renderH = $scaledH;
                }
            } catch (\Throwable $e) {
                // Image metadata unavailable; use original dimensions unchanged.
                unset($e);
            }
        }
        $out .= $this->image->getSetImage(
            $imgid,
            $renderX,
            $renderY,
            $renderW,
            $renderH,
            $this->svgobjs[$soid]['pageheight'] ?? $this->page->getPage()['height'],
        );
        $out .= $this->graph->getStopTransform();
        return $out;
    }

    /**
     * Record the warning of a skipped image element.
     *
     * @param string $label Image reference, or 'data:' followed by the media type of a data URI.
     * @param string $reason Reason of the refusal, or an empty string when the image could not be loaded.
     */
    protected function addSVGImageWarning(string $label, string $reason = ''): void
    {
        $subject = \str_starts_with($label, 'data:')
            ? 'the image data URI (' . $this->getSVGWarningField(\substr($label, 5)) . ')'
            : 'the image "' . $this->getSVGWarningField($label) . '"';

        $this->addWarning(
            $reason === ''
                ? 'SVG: ' . $subject . ' could not be loaded; the image is skipped'
                : 'SVG: ' . $subject . ' is skipped: ' . $reason,
        );
    }

    /**
     * Return a text for a warning message without control characters and cut to 120 bytes.
     */
    protected function getSVGWarningField(string $text): string
    {
        return \mb_strcut((string) \preg_replace('/[\x00-\x1F\x7F]+/', '', $text), 0, 120, 'UTF-8');
    }
}
