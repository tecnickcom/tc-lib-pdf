<?php

declare(strict_types=1);

/**
 * Paint.php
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

use Com\Tecnick\Pdf\AsciiPattern;
use Com\Tecnick\Pdf\Exception as PdfException;

/**
 * Com\Tecnick\Pdf\SVG\Paint
 *
 * SVG gradients, patterns and fill paint servers.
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
 * @phpstan-import-type TSVGGradient from \Com\Tecnick\Pdf\SVG
 * @phpstan-import-type TSVGStyle from \Com\Tecnick\Pdf\SVG
 * @phpstan-import-type TSVGAttributes from \Com\Tecnick\Pdf\SVG
 * @phpstan-import-type TSVGAttribs from \Com\Tecnick\Pdf\SVG
 * @phpstan-import-type TTMatrix from \Com\Tecnick\Pdf\Graph\Base
 */
trait Paint
{
    /**
     * Parse the SVG fill style.
     *
     * @parma int $soid SVG object ID.
     * @param array<string, TSVGGradient> $gradients Gradients.
     * @param string $xref Gradient ID.
     * @param float $grx X position in user units.
     * @param float $gry Y position in user units.
     * @param float $grw Width in user units.
     * @param float $grh Height in user units.
     * @param string $clip_fnc Optional clipping function name.
     * @param array<mixed> $clip_par Optional clipping function parameters.
     *
     * @return string the Raw PDF command.
     *
     * @throws \Com\Tecnick\Pdf\Graph\Exception
     * @throws \Com\Tecnick\Pdf\Exception
     */
    protected function parseSVGStyleGradient(
        int $soid,
        array $gradients,
        string $xref,
        float $grx,
        float $gry,
        float $grw,
        float $grh,
        string $clip_fnc = '',
        array $clip_par = [],
    ): string {
        $svgobj = $this->svgobjs[$soid] ?? null;
        if ($svgobj === null) {
            return '';
        }

        $gradient = $gradients[$xref] ?? null;
        if ($gradient === null) {
            return '';
        }
        $gradient = $this->resolveSVGGradientRef($gradients, $gradient);

        $gradientType = $gradient['type'];
        $isbox = $gradient['gradientUnits'] !== 'userSpaceOnUse';

        $out = '';
        $out .= $this->graph->getStartTransform();

        if ($clip_fnc !== '') {
            $out .= $this->applySVGGradientClip($clip_fnc, $clip_par, $grx, $gry, $grw, $grh);
        }

        $gmx = $this->getSVGGradientMatrix(
            $soid,
            $gradient['gradientTransform'] ?? null,
            $isbox,
            $grx,
            $gry,
            $grw,
            $grh,
        );
        $stops = \array_values($gradient['stops']);
        $last = $stops[\count($stops) - 1] ?? null;
        if ($gmx !== null && $last !== null && \count($stops) > 1) {
            $coords = $this->getSVGGradientCoords($soid, $gradient['coords'], $gradientType, $isbox);
            if (
                $gradientType === 2
                    ? (\abs($coords[0] - $coords[2]) + \abs($coords[1] - $coords[3])) <= self::SVGMINFLOATDIFF
                    : $coords[4] <= self::SVGMINFLOATDIFF
            ) {
                // a gradient without length paints the color of its last stop
                $gradientType = 2;
                $coords = [0.0, 0.0, 1.0, 0.0, 0.0];
                $stops = [$last, $last];
            }

            $out .= \sprintf("%F %F %F %F %F %F cm\n", $gmx[0], $gmx[1], $gmx[2], $gmx[3], $gmx[4], $gmx[5]);
            $out .= $this->graph->getGradient($gradientType, $coords, $stops, '', false);
        }

        $out .= $this->graph->getStopTransform();

        return $out;
    }

    /**
     * Returns a gradient that references another gradient definition: the referenced
     * stops with the coordinates, type, units and transform of the referencing
     * gradient.
     *
     * @param array<string, TSVGGradient> $gradients Gradients.
     * @param TSVGGradient $gradient Gradient.
     *
     * @return TSVGGradient
     */
    protected function resolveSVGGradientRef(array $gradients, array $gradient): array
    {
        $gradientXref = $gradient['xref'] ?? '';
        if ($gradientXref !== '' && isset($gradients[$gradientXref])) {
            // reference to another gradient definition
            $newgradient = $gradients[$gradientXref];
            $newgradient['coords'] = $gradient['coords'];
            $newgradient['type'] = $gradient['type'];
            $newgradient['gradientUnits'] = $gradient['gradientUnits'];
            if (isset($gradient['gradientTransform'])) {
                $newgradient['gradientTransform'] = $gradient['gradientTransform'];
            }
            $gradient = $newgradient;
        }

        return $gradient;
    }

    /**
     * Apply the clipping function of a gradient fill and take its bounding box as the
     * gradient box.
     *
     * @param string $clip_fnc Clipping function name.
     * @param array<mixed> $clip_par Clipping function parameters.
     * @param float $grx X position in user units.
     * @param float $gry Y position in user units.
     * @param float $grw Width in user units.
     * @param float $grh Height in user units.
     *
     * @throws \Com\Tecnick\Pdf\Graph\Exception
     * @throws \Com\Tecnick\Pdf\Exception
     */
    protected function applySVGGradientClip(
        string $clip_fnc,
        array $clip_par,
        float &$grx,
        float &$gry,
        float &$grw,
        float &$grh,
    ): string {
        $bboxid_start = \array_key_last($this->bbox);
        $bboxidStart = \is_int($bboxid_start) ? $bboxid_start : -1;
        $out = $this->applySVGClipFunction($clip_fnc, $clip_par);
        $bboxid_last = \array_key_last($this->bbox);
        $bboxidLast = \is_int($bboxid_last) ? $bboxid_last : -1;

        if ($bboxidLast > $bboxidStart && isset($this->bbox[$bboxidLast])) {
            $bbox = $this->bbox[$bboxidLast];
            $grx = $bbox['x'];
            $gry = $bbox['y'];
            $grw = $bbox['w'];
            $grh = $bbox['h'];
        }

        return $out;
    }

    /**
     * Returns the matrix that maps the gradient space to the page, in points.
     *
     * The gradient space is the unit square of the gradient box in
     * objectBoundingBox units and the SVG user space otherwise, followed by the
     * gradient transform.
     *
     * @param int $soid SVG object ID.
     * @param ?array<array-key, float> $gtm Gradient transform, or null.
     * @param bool $isbox True for objectBoundingBox units.
     * @param float $grx X position in user units.
     * @param float $gry Y position in user units.
     * @param float $grw Width in user units.
     * @param float $grh Height in user units.
     *
     * @return ?TTMatrix Matrix, or null when it cannot be inverted.
     *
     * @throws \Com\Tecnick\Pdf\Exception
     */
    protected function getSVGGradientMatrix(
        int $soid,
        ?array $gtm,
        bool $isbox,
        float $grx,
        float $gry,
        float $grw,
        float $grh,
    ): ?array {
        $pageh = $this->svgobjs[$soid]['refunitval']['page']['height'] ?? 0.0;
        if ($isbox) {
            $base = [
                $this->toPoints($grw),
                0.0,
                0.0,
                -$this->toPoints($grh),
                $this->toPoints($grx),
                $pageh - $this->toPoints($gry),
            ];
        } else {
            $ratio = $this->svgUnitToPoints(1.0, $soid);
            $base = [$ratio, 0.0, 0.0, -$ratio, 0.0, $pageh];
        }

        $gmx = $gtm === null
            ? $base
            : $this->graph->getCtmProduct($base, [
                $gtm[0] ?? 1.0,
                $gtm[1] ?? 0.0,
                $gtm[2] ?? 0.0,
                $gtm[3] ?? 1.0,
                $gtm[4] ?? 0.0,
                $gtm[5] ?? 0.0,
            ]);

        if (\abs(($gmx[0] * $gmx[3]) - ($gmx[1] * $gmx[2])) <= self::SVGMINFLOATDIFF) {
            return null;
        }

        return $gmx;
    }

    /**
     * Returns the coordinates of a gradient in the gradient space.
     *
     * @param int $soid SVG object ID.
     * @param array<float|string> $coords Gradient coordinates: x1, y1, x2, y2 for
     *        a linear gradient, cx, cy, fx, fy, r for a radial gradient.
     * @param int $type Gradient type: 2 linear, 3 radial.
     * @param bool $isbox True for objectBoundingBox units.
     *
     * @return array{0: float, 1: float, 2: float, 3: float, 4: float} x1, y1, x2, y2
     *         and 0 for a linear gradient, fx, fy, cx, cy, r for a radial gradient.
     *
     * @throws \Com\Tecnick\Pdf\Exception
     */
    protected function getSVGGradientCoords(int $soid, array $coords, int $type, bool $isbox): array
    {
        $px1 = $this->getSVGGradientCoordValue($coords[0] ?? 0.0, $isbox, 'x', $soid);
        $py1 = $this->getSVGGradientCoordValue($coords[1] ?? 0.0, $isbox, 'y', $soid);
        $px2 = $this->getSVGGradientCoordValue($coords[2] ?? 0.0, $isbox, 'x', $soid);
        $py2 = $this->getSVGGradientCoordValue($coords[3] ?? 0.0, $isbox, 'y', $soid);
        if ($type !== 3) {
            return [$px1, $py1, $px2, $py2, 0.0];
        }

        $prr = $this->getSVGGradientCoordValue($coords[4] ?? 0.0, $isbox, 'r', $soid);

        return [$px2, $py2, $px1, $py1, \max(0.0, $prr)];
    }

    /**
     * Returns one gradient coordinate in the gradient space: a fraction of the
     * box in objectBoundingBox units, SVG user units otherwise. A percentage in
     * SVG user units is relative to the viewport.
     *
     * @param float|string $raw Coordinate value.
     * @param bool $isbox True for objectBoundingBox units.
     * @param string $axis Axis: 'x', 'y', or 'r' for a radius.
     * @param int $soid SVG object ID.
     *
     * @throws \Com\Tecnick\Pdf\Exception
     */
    protected function getSVGGradientCoordValue(float|string $raw, bool $isbox, string $axis, int $soid): float
    {
        $str = \trim((string) $raw);
        if (!\str_ends_with($str, '%')) {
            return $isbox ? \floatval($str) : $this->svgLengthToSVGUnit($str, $soid);
        }

        $frac = \floatval(\substr($str, 0, -1)) / 100;
        if ($isbox) {
            return $frac;
        }

        $vpw = $this->svgobjs[$soid]['refunitval']['viewport']['width'] ?? 0.0;
        $vph = $this->svgobjs[$soid]['refunitval']['viewport']['height'] ?? 0.0;
        $dim = match ($axis) {
            'x' => $vpw,
            'y' => $vph,
            default => \sqrt((($vpw * $vpw) + ($vph * $vph)) / 2),
        };

        return $this->unitToSVGUnit($this->toUnit($frac * $dim), $soid);
    }

    /**
     * Resolve a pattern length optionally expressed as percentage.
     *
     * @param string $raw Raw pattern length value.
     * @param float $base Base value for percentages.
     * @param int $soid SVG object ID.
     *
     * @return float
     */
    protected function resolveSVGPatternLength(string $raw, float $base, int $soid): float
    {
        $raw = \trim($raw);
        if ($raw === '') {
            return 0.0;
        }

        if (\str_ends_with($raw, '%')) {
            $pctRaw = \trim(\substr($raw, 0, -1));
            if (!\is_numeric($pctRaw)) {
                return 0.0;
            }
            $pct = (float) $pctRaw;
            return ($pct / 100.0) * $base;
        }

        try {
            return $this->svgUnitToUnit($raw, $soid);
        } catch (\Com\Tecnick\Pdf\Exception) {
            return 0.0;
        }
    }

    /**
     * Resolve a pattern definition, including href inheritance chain.
     *
     * Child pattern attributes override inherited parent values.
     * Child pattern content is inherited only when the child has no own content.
     *
     * @param int $soid SVG object ID.
     * @param string $patternId Pattern ID without '#'.
     *
     * @return ?TSVGAttribs
     */
    protected function resolveSVGPatternDef(int $soid, string $patternId): ?array
    {
        $resolved = $this->svgobjs[$soid]['defs'][$patternId] ?? null;
        if ($resolved === null) {
            return null;
        }

        if ($resolved['name'] !== 'pattern') {
            return null;
        }

        $resolvedAttr = $resolved['attr'];
        $resolvedChild = $resolved['child'] ?? [];

        $seen = [$patternId => true];
        $href = $resolvedAttr['xlink:href'] ?? $resolvedAttr['href'] ?? '';
        while ($href !== '' && $href[0] === '#') {
            $parentId = \substr($href, 1);
            if ($parentId === '' || isset($seen[$parentId])) {
                break;
            }
            $seen[$parentId] = true;

            $parent = $this->svgobjs[$soid]['defs'][$parentId] ?? null;
            if ($parent === null) {
                break;
            }

            if ($parent['name'] !== 'pattern') {
                break;
            }

            $parentAttr = $parent['attr'];
            $resolvedAttr = \array_replace($parentAttr, $resolvedAttr);

            if ($resolvedChild === [] && isset($parent['child']) && $parent['child'] !== []) {
                $resolvedChild = $parent['child'];
            }

            $href = $parentAttr['xlink:href'] ?? $parentAttr['href'] ?? '';
        }

        return [
            'name' => 'pattern',
            'attr' => $resolvedAttr,
            'child' => $resolvedChild,
        ];
    }

    /**
     * Return the transformation matrix that maps the viewBox of a pattern to its tile,
     * or null when the pattern has no valid viewBox.
     *
     * @param TSVGAttributes $attr Resolved pattern attributes.
     * @param int $soid SVG object ID.
     * @param float $tileW Tile width.
     * @param float $tileH Tile height.
     *
     * @return ?TTMatrix
     *
     * @throws PdfException
     */
    protected function getSVGPatternViewBoxMatrix(array $attr, int $soid, float $tileW, float $tileH): ?array
    {
        if (!isset($attr['viewBox']) || $attr['viewBox'] === '') {
            return null;
        }

        $vals = \preg_split('/[\t\n\x0B\f\r ,]+/', \trim($attr['viewBox']), -1, \PREG_SPLIT_NO_EMPTY);
        if (\is_array($vals) && isset($vals[0], $vals[1], $vals[2], $vals[3])) {
            $vbx = $this->svgUnitToUnit($vals[0], $soid);
            $vby = $this->svgUnitToUnit($vals[1], $soid);
            $vbw = \abs($this->svgUnitToUnit($vals[2], $soid));
            $vbh = \abs($this->svgUnitToUnit($vals[3], $soid));

            if ($vbw > 0.0 && $vbh > 0.0) {
                [$aspectFit, $aspectX, $aspectY] = $this->parseSVGAspectRatio(
                    $attr['preserveAspectRatio'] ?? 'xMidYMid meet',
                );
                [$viewScaleX, $viewScaleY, $viewOffsetX, $viewOffsetY] = $this->getSVGViewBoxFit(
                    $vbw,
                    $vbh,
                    $tileW,
                    $tileH,
                    $aspectFit,
                    $aspectX,
                    $aspectY,
                );

                return [
                    $viewScaleX,
                    0.0,
                    0.0,
                    $viewScaleY,
                    $viewOffsetX - ($viewScaleX * $vbx),
                    $viewOffsetY - ($viewScaleY * $vby),
                ];
            }
        }

        return null;
    }

    /**
     * Register a PDF tiling pattern resource for an SVG pattern definition.
     *
     * @param int $soid SVG object ID.
     * @param string $patternId Pattern ID without '#'.
     * @param TSVGAttribs $patterndef Resolved pattern definition.
     * @param TSVGAttributes $attr Resolved pattern attributes.
     * @param float $tileX Tile origin x in user units.
     * @param float $tileY Tile origin y in user units.
     * @param float $tileW Tile width in user units.
     * @param float $tileH Tile height in user units.
     * @param float $width Target object width in user units.
     * @param float $height Target object height in user units.
     *
     * @return string Pattern resource ID or empty string on failure.
     *
     * @throws \Com\Tecnick\File\Exception
     * @throws \Com\Tecnick\Pdf\Font\Exception
     * @throws \Com\Tecnick\Pdf\Graph\Exception
     * @throws \Com\Tecnick\Pdf\Image\Exception
     * @throws \Com\Tecnick\Pdf\Page\Exception
     */
    protected function registerSVGPatternResource(
        int $soid,
        string $patternId,
        array $patterndef,
        array $attr,
        float $tileX,
        float $tileY,
        float $tileW,
        float $tileH,
        float $width,
        float $height,
    ): string {
        if ($tileW <= $this->svgminunitlen || $tileH <= $this->svgminunitlen) {
            return '';
        }

        try {
            $contentUnits = $attr['patternContentUnits'] ?? 'userSpaceOnUse';
            $patternTransform = isset($attr['patternTransform']) && $attr['patternTransform'] !== ''
                ? $this->getSVGTransformMatrix($attr['patternTransform'])
                : self::TMXID;
            $viewBoxTm = $this->getSVGPatternViewBoxMatrix($attr, $soid, $tileW, $tileH);
            $hasViewBox = $viewBoxTm !== null;
            $viewBoxTm ??= self::TMXID;

            $contentTm = self::TMXID;
            // SVG2: patternContentUnits has no effect when a viewBox is specified.
            if ($contentUnits === 'objectBoundingBox' && !$hasViewBox) {
                $contentTm = $this->graph->getCtmProduct($contentTm, [$width, 0.0, 0.0, $height, 0.0, 0.0]);
            }
            $contentTm = $this->graph->getCtmProduct($contentTm, $viewBoxTm);

            $stream = $this->graph->getStartTransform();
            $stream .= $this->getOutSVGTransformation($contentTm, $soid);

            $patParser = \xml_parser_create('UTF-8');

            $svgobj = &$this->getSVGObjRef($soid);
            $svgobj['patternmode'] = (int) $svgobj['patternmode'] + 1;
            $xmldepth = $svgobj['xmldepth'];
            $selchain = $svgobj['selchain'];
            try {
                foreach ($patterndef['child'] ?? [] as $child) {
                    $prevOut = $svgobj['out'];
                    $prevLen = \strlen($prevOut);
                    $this->replaySVGDefsChild($patParser, $soid, $child);

                    $currOut = $svgobj['out'];
                    $currLen = \strlen($currOut);
                    if ($currLen > $prevLen) {
                        $stream .= \substr($currOut, $prevLen);

                        $svgobj['out'] = $prevOut;
                    }
                }
            } finally {
                $svgobj['patternmode'] = \max(0, (int) $svgobj['patternmode'] - 1);
                $svgobj['xmldepth'] = $xmldepth;
                $svgobj['selchain'] = $selchain;
                unset($patParser);
            }

            $stream .= $this->graph->getStopTransform();
            if (\trim($stream) === '') {
                return '';
            }

            $patternMatrix = $this->graph->getCtmProduct([1.0, 0.0, 0.0, 1.0, $tileX, $tileY], $patternTransform);
            $pid =
                'PTN_'
                . \strtoupper(\substr(
                    \md5(\sprintf(
                        '%s|%F|%F|%F|%F|%F|%F|%F|%F',
                        $patternId,
                        $tileX,
                        $tileY,
                        $tileW,
                        $tileH,
                        $width,
                        $height,
                        $patternMatrix[4],
                        $patternMatrix[5],
                    )),
                    0,
                    16,
                ));

            if (!isset($this->patterns[$pid])) {
                $this->patterns[$pid] = [
                    'id' => $pid,
                    'n' => 0,
                    'outdata' => $stream,
                    'bbox' => [0.0, 0.0, $tileW, $tileH],
                    'xstep' => $tileW,
                    'ystep' => $tileH,
                    'matrix' => [
                        $patternMatrix[0],
                        $patternMatrix[1],
                        $patternMatrix[2],
                        $patternMatrix[3],
                        $patternMatrix[4],
                        $patternMatrix[5],
                    ],
                ];
            }

            return $pid;
        } catch (\Com\Tecnick\Pdf\Exception|\Com\Tecnick\Unicode\Exception) {
            return '';
        }
    }

    /**
     * Parse SVG pattern fill style from defs.
     *
     * @param int $soid SVG object ID.
     * @param string $patternId Pattern ID without '#'.
     * @param float $posx X position in user units.
     * @param float $posy Y position in user units.
     * @param float $width Width in user units.
     * @param float $height Height in user units.
     * @param string $clip_fnc Optional clipping function name.
     * @param array<mixed> $clip_par Optional clipping function parameters.
     *
     * @return string
     *
     * @throws \Com\Tecnick\File\Exception
     * @throws \Com\Tecnick\Pdf\Font\Exception
     * @throws \Com\Tecnick\Pdf\Graph\Exception
     * @throws \Com\Tecnick\Pdf\Image\Exception
     * @throws \Com\Tecnick\Pdf\Page\Exception
     * @throws \Com\Tecnick\Unicode\Exception
     */
    protected function parseSVGStylePattern(
        int $soid,
        string $patternId,
        float $posx,
        float $posy,
        float $width,
        float $height,
        string $clip_fnc = '',
        array $clip_par = [],
    ): string {
        try {
            $svgobjs = &$this->svgobjs;
            if (!\array_key_exists($soid, $svgobjs)) {
                return '';
            }
            $svgobj = &$this->getSVGObjRef($soid);

            if ((int) $svgobj['patternmode'] > 0) {
                return '';
            }

            $patterndef = $this->resolveSVGPatternDef($soid, $patternId);
            if ($patterndef === null) {
                return '';
            }

            $attr = $patterndef['attr'];
            $units = $attr['patternUnits'] ?? 'objectBoundingBox';
            $isObjectBox = $units !== 'userSpaceOnUse';

            $tileX = $this->resolveSVGPatternLength($attr['x'] ?? '0', $isObjectBox ? $width : 1.0, $soid);
            $tileY = $this->resolveSVGPatternLength($attr['y'] ?? '0', $isObjectBox ? $height : 1.0, $soid);
            $tileW = $this->resolveSVGPatternLength($attr['width'] ?? '0', $isObjectBox ? $width : 1.0, $soid);
            $tileH = $this->resolveSVGPatternLength($attr['height'] ?? '0', $isObjectBox ? $height : 1.0, $soid);

            if ($isObjectBox) {
                $tileX += $posx;
                $tileY += $posy;
            }

            if ($tileW <= $this->svgminunitlen || $tileH <= $this->svgminunitlen) {
                return '';
            }

            $patternResId = $this->registerSVGPatternResource(
                $soid,
                $patternId,
                $patterndef,
                $attr,
                $tileX,
                $tileY,
                $tileW,
                $tileH,
                $width,
                $height,
            );
            if ($patternResId !== '') {
                return '/Pattern cs /' . $patternResId . " scn\n";
            }

            $ixStart = (int) \floor(($posx - $tileX) / $tileW) - 1;
            $ixEnd = (int) \ceil(($posx + $width - $tileX) / $tileW) + 1;
            $iyStart = (int) \floor(($posy - $tileY) / $tileH) - 1;
            $iyEnd = (int) \ceil(($posy + $height - $tileY) / $tileH) + 1;

            $out = '';
            $out .= $this->graph->getStartTransform();

            if ($clip_fnc !== '') {
                $out .= $this->applySVGClipFunction($clip_fnc, $clip_par);
            }

            $contentUnits = $attr['patternContentUnits'] ?? 'userSpaceOnUse';
            $patternTransform = isset($attr['patternTransform']) && $attr['patternTransform'] !== ''
                ? $this->getSVGTransformMatrix($attr['patternTransform'])
                : self::TMXID;
            $viewBoxTm = $this->getSVGPatternViewBoxMatrix($attr, $soid, $tileW, $tileH);
            $hasViewBox = $viewBoxTm !== null;
            $viewBoxTm ??= self::TMXID;
            $patParser = \xml_parser_create('UTF-8');

            $svgobj['patternmode'] = (int) $svgobj['patternmode'] + 1;
            $xmldepth = $svgobj['xmldepth'];
            $selchain = $svgobj['selchain'];
            try {
                for ($iy = $iyStart; $iy <= $iyEnd; ++$iy) {
                    for ($ix = $ixStart; $ix <= $ixEnd; ++$ix) {
                        $tilePosX = $tileX + ($ix * $tileW);
                        $tilePosY = $tileY + ($iy * $tileH);
                        if (
                            $tilePosX > ($posx + $width)
                            || ($tilePosX + $tileW) < $posx
                            || $tilePosY > ($posy + $height)
                            || ($tilePosY + $tileH) < $posy
                        ) {
                            continue;
                        }

                        $out .= $this->graph->getStartTransform();
                        $tileTm = [1.0, 0.0, 0.0, 1.0, $tilePosX, $tilePosY];
                        // SVG2: patternContentUnits has no effect when a viewBox is specified.
                        if ($contentUnits === 'objectBoundingBox' && !$hasViewBox) {
                            $tileTm = $this->graph->getCtmProduct($tileTm, [$width, 0.0, 0.0, $height, 0.0, 0.0]);
                        }
                        $tileTm = $this->graph->getCtmProduct($tileTm, $patternTransform);
                        $tileTm = $this->graph->getCtmProduct($tileTm, $viewBoxTm);
                        $out .= $this->getOutSVGTransformation($tileTm, $soid);

                        if (isset($patterndef['child']) && $patterndef['child'] !== []) {
                            foreach ($patterndef['child'] as $child) {
                                $prevOut = $svgobj['out'];
                                $prevLen = \strlen($prevOut);
                                $this->replaySVGDefsChild($patParser, $soid, $child);

                                $currOut = $svgobj['out'];
                                $currLen = \strlen($currOut);
                                if ($currLen > $prevLen) {
                                    $out .= \substr($currOut, $prevLen);
                                    // keep replay output scoped to this pattern fill stream

                                    $svgobj['out'] = $prevOut;
                                }
                            }
                        }

                        $out .= $this->graph->getStopTransform();
                    }
                }
            } finally {
                $svgobj['patternmode'] = \max(0, (int) $svgobj['patternmode'] - 1);
                $svgobj['xmldepth'] = $xmldepth;
                $svgobj['selchain'] = $selchain;
                unset($patParser);
            }

            $out .= $this->graph->getStopTransform();
            return $out;
        } catch (\Com\Tecnick\Pdf\Exception) {
            return '';
        }
    }

    /**
     * Parse the SVG fill style.
     *
     * @param int $soid SVG object ID.
     * @param TSVGStyle $svgstyle SVG style.
     * @param array<string, TSVGGradient> $gradients Gradients.
     * @param float $posx X position in user units.
     * @param float $posy Y position in user units.
     * @param float $width Width in user units.
     * @param float $height Height in user units.
     * @param string $clip_fnc Optional clipping function name.
     * @param array<mixed> $clip_par Optional clipping function parameters.
     *
     * @return string the Raw PDF command.
     *
     * @throws \Com\Tecnick\File\Exception
     * @throws \Com\Tecnick\Pdf\Graph\Exception
     * @throws \Com\Tecnick\Pdf\Image\Exception
     */
    protected function parseSVGStyleFill(
        int $soid,
        array &$svgstyle,
        array $gradients,
        float $posx,
        float $posy,
        float $width,
        float $height,
        string $clip_fnc = '',
        array $clip_par = [],
    ): string {
        if (!isset($this->svgobjs[$soid])) {
            return '';
        }

        if ($svgstyle['fill'] === '' || $svgstyle['fill'] === 'none') {
            return '';
        }

        $out = '';
        $blendMode = $this->normalizeSVGBlendMode($svgstyle['mix-blend-mode']);
        $baseOpacity = $this->normalizeSVGAlphaValue($svgstyle['opacity']);
        $fillOpacity = $this->normalizeSVGAlphaValue($svgstyle['fill-opacity']);
        $fillAlpha = $baseOpacity * $fillOpacity;

        $regs = [];
        if (AsciiPattern::matchFolded('/url\([\t\n\x0B\f\r ]*\#([^\)]*)\)/s', $svgstyle['fill'], $regs) === 1) {
            $fillRef = $regs[1] ?? null;
            if (!\is_string($fillRef) || $fillRef === '') {
                return $out;
            }

            if (\abs($fillAlpha - $baseOpacity) > self::SVGMINFLOATDIFF) {
                $out .= $this->getSVGExtGState(null, $fillAlpha, $blendMode);
            }

            $filldef = $this->svgobjs[$soid]['defs'][$fillRef] ?? null;
            if ($filldef !== null) {
                if ($filldef['name'] === 'pattern') {
                    try {
                        $patternOut = $this->parseSVGStylePattern(
                            $soid,
                            $fillRef,
                            $posx,
                            $posy,
                            $width,
                            $height,
                            $clip_fnc,
                            $clip_par,
                        );
                    } catch (
                        \Com\Tecnick\Pdf\Page\Exception|\Com\Tecnick\Pdf\Font\Exception|\Com\Tecnick\Unicode\Exception
                    ) {
                        return $out;
                    }
                    if (\str_contains($patternOut, '/Pattern cs /')) {
                        $objstyle = $svgstyle['fill-rule'] === 'evenodd' ? 'F*' : 'F';
                        if (!\str_contains($svgstyle['objstyle'], $objstyle)) {
                            $svgstyle['objstyle'] .= $objstyle;
                        }
                    }

                    return $out . $patternOut;
                }
            }

            if ($clip_fnc === '') {
                // a gradient is painted inside the outline of a shape only
                return $out;
            }

            try {
                return $out
                . $this->parseSVGStyleGradient(
                    $soid,
                    $gradients,
                    $fillRef,
                    $posx,
                    $posy,
                    $width,
                    $height,
                    $clip_fnc,
                    $clip_par,
                );
            } catch (\Com\Tecnick\Pdf\Exception) {
                return $out;
            }
        }

        $col = $this->color->tryGetColorObj($svgstyle['fill']);
        if ($col === null) {
            return $out;
        }

        $rgba = $col->toRgbArray();
        $fillAlphaAlpha = isset($rgba['alpha']) ? $rgba['alpha'] : 1.0;
        if ($fillAlphaAlpha < 1) {
            $fillAlpha *= $this->normalizeSVGAlphaValue($fillAlphaAlpha);
        }

        if (\abs($fillAlpha - $baseOpacity) > self::SVGMINFLOATDIFF) {
            $out .= $this->getSVGExtGState(null, $fillAlpha, $blendMode);
        }

        $objstyle = $svgstyle['fill-rule'] === 'evenodd' ? 'F*' : 'F';
        if (!\str_contains($svgstyle['objstyle'], $objstyle)) {
            $svgstyle['objstyle'] .= $objstyle;
        }

        // Emitted through the document colour adapter so that the conformance
        // rules of the active mode apply to the SVG paints as well.
        $out .= $this->color->getPdfFillColor($svgstyle['fill']);

        return $out;
    }

    /**
     * Parse the SVG Start tag 'linearGradient'.
     *
     * @param int $soid ID of the current SVG object.
     * @param TSVGAttributes $attr SVG attributes.
     *
     * @return string
     */
    protected function parseSVGTagSTARTlinearGradient(int $soid, array $attr): string
    {
        $svgobjs = &$this->svgobjs;
        if (!isset($svgobjs[$soid])) {
            return '';
        }
        $svgobj = &$this->getSVGObjRef($soid);

        if ($this->pdfa === 1 || $this->pdfa === 2) {
            return '';
        }

        if (!isset($attr['id'])) {
            $attr['id'] = 'GR_' . (\count($svgobj['gradients']) + 1);
        }
        $gid = $attr['id'];

        $svgobj['gradientid'] = $gid;
        $svgobj['gradients'][$gid] = [];
        $svgobj['gradients'][$gid]['type'] = 2;
        $svgobj['gradients'][$gid]['stops'] = [];
        if (isset($attr['gradientUnits'])) {
            $svgobj['gradients'][$gid]['gradientUnits'] = $attr['gradientUnits'];
        } else {
            $svgobj['gradients'][$gid]['gradientUnits'] = 'objectBoundingBox';
        }
        // $attr['spreadMethod']
        $px1 = $attr['x1'] ?? '0%';
        $py1 = $attr['y1'] ?? '0%';
        $px2 = $attr['x2'] ?? '100%';
        $py2 = $attr['y2'] ?? '0%';
        if (isset($attr['gradientTransform'])) {
            $svgobj['gradients'][$gid]['gradientTransform'] = $this->getSVGTransformMatrix($attr['gradientTransform']);
        }
        $svgobj['gradients'][$gid]['coords'] = [$px1, $py1, $px2, $py2];
        $gradHref = $attr['xlink:href'] ?? $attr['href'] ?? '';
        if ($gradHref !== '') {
            // gradient is defined on another place
            $svgobj['gradients'][$gid]['xref'] = \substr($gradHref, 1);
        }
        return '';
    }

    /**
     * Parse the SVG Start tag 'radialGradient'.
     *
     * @param int $soid ID of the current SVG object.
     * @param TSVGAttributes $attr SVG attributes.
     *
     * @return string
     */
    protected function parseSVGTagSTARTradialGradient(int $soid, array $attr): string
    {
        $svgobjs = &$this->svgobjs;
        if (!isset($svgobjs[$soid])) {
            return '';
        }
        $svgobj = &$this->getSVGObjRef($soid);

        if ($this->pdfa === 1 || $this->pdfa === 2) {
            return '';
        }

        if (!isset($attr['id'])) {
            $attr['id'] = 'GR_' . (\count($svgobj['gradients']) + 1);
        }
        $gid = $attr['id'];

        $svgobj['gradientid'] = $gid;
        $svgobj['gradients'][$gid] = [];
        $svgobj['gradients'][$gid]['type'] = 3;
        $svgobj['gradients'][$gid]['stops'] = [];
        if (isset($attr['gradientUnits'])) {
            $svgobj['gradients'][$gid]['gradientUnits'] = $attr['gradientUnits'];
        } else {
            $svgobj['gradients'][$gid]['gradientUnits'] = 'objectBoundingBox';
        }
        // $attr['spreadMethod']
        $pcx = $attr['cx'] ?? '50%';
        $pcy = $attr['cy'] ?? '50%';
        $pfx = $attr['fx'] ?? $pcx;
        $pfy = $attr['fy'] ?? $pcy;
        $grr = $attr['r'] ?? '50%';
        if (isset($attr['gradientTransform'])) {
            $svgobj['gradients'][$gid]['gradientTransform'] = $this->getSVGTransformMatrix($attr['gradientTransform']);
        }
        $svgobj['gradients'][$gid]['coords'] = [$pcx, $pcy, $pfx, $pfy, $grr];
        $gradHref = $attr['xlink:href'] ?? $attr['href'] ?? '';
        if ($gradHref !== '') {
            // gradient is defined on another place
            $svgobj['gradients'][$gid]['xref'] = \substr($gradHref, 1);
        }
        return '';
    }

    /**
     * Parse the SVG Start tag 'stop'.
     *
     * @param int $soid ID of the current SVG object.
     * @param TSVGAttributes $attr SVG attributes.
     * @param TSVGStyle $svgstyle Current SVG style.
     *
     * @return string
     *
     * @throws \Com\Tecnick\Pdf\Exception
     */
    protected function parseSVGTagSTARTstop(int $soid, array $attr, array $svgstyle): string
    {
        $svgobjs = &$this->svgobjs;
        if (!isset($svgobjs[$soid])) {
            return '';
        }
        $svgobj = &$this->getSVGObjRef($soid);

        // A number or a percentage, clamped to [0, 1] and not below the previous stop.
        $rawoffset = \trim($attr['offset'] ?? '0');
        $offset = \str_ends_with($rawoffset, '%') ? \floatval(\substr($rawoffset, 0, -1)) / 100 : \floatval($rawoffset);
        $offset = \max(0.0, \min(1.0, $offset));
        // Normalize stop colors to hex RGB so all gradient stops share one color
        // space; an unparseable value falls back to the initial value of stop-color.
        $colobj = $this->color->tryGetColorObj($svgstyle['stop-color']);
        $stop_color = $colobj === null ? '#000000' : $colobj->getRgbHexColor();
        $opacity = \max(0.0, \min(1.0, \floatval($svgstyle['stop-opacity'])));
        $gid = $svgobj['gradientid'];
        $prevstops = $svgobj['gradients'][$gid]['stops'] ?? [];
        $prevstop = \end($prevstops);
        if (\is_array($prevstop) && isset($prevstop['offset'])) {
            $offset = \max($offset, $prevstop['offset']);
        }

        $svgobj['gradients'][$gid]['stops'][] = [
            'offset' => $offset,
            'color' => $stop_color,
            'opacity' => $opacity,
        ];
        return '';
    }
}
