<?php

declare(strict_types=1);

/**
 * Document.php
 *
 * @since     2002-08-03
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
 * Com\Tecnick\Pdf\SVG\Document
 *
 * SVG document loading, size, prescan and output.
 *
 * @since     2002-08-03
 * @category  Library
 * @package   Pdf
 * @author    Nicola Asuni <info@tecnick.com>
 * @copyright 2002-2026 Nicola Asuni - Tecnick.com LTD
 * @license   https://www.gnu.org/copyleft/lesser.html GNU-LGPL v3 (see LICENSE)
 * @link      https://github.com/tecnickcom/tc-lib-pdf
 *
 * @phpstan-require-extends \Com\Tecnick\Pdf\SVG
 *
 * @phpstan-import-type TSVGSize from \Com\Tecnick\Pdf\SVG
 * @phpstan-import-type TSVGStyle from \Com\Tecnick\Pdf\SVG
 * @phpstan-import-type TSVGAttributes from \Com\Tecnick\Pdf\SVG
 */
trait Document
{
    /**
     * Get the SVG data from a file or data string.
     *
     * @param string $img
     *
     * @return string
     *
     * @throws \Com\Tecnick\File\Exception
     */
    protected function getRawSVGData(string $img, bool $useMarkupResources = false): string
    {
        if ($img === '' || $img[0] === '@' && \strlen($img) === 1) {
            return '';
        }
        if ($img[0] === '@') { // image from string
            return \substr($img, 1);
        }

        $imgpath = $img;
        if (!\str_contains($img, '://')) {
            $realPath = \realpath($img);
            if (\is_string($realPath) && $realPath !== '') {
                $imgpath = $realPath;
            }
        }

        $fileHelper = $useMarkupResources ? $this->markupFile : $this->file;
        $data = $fileHelper->getFileData($imgpath);

        return \is_string($data) ? $data : '';
    }

    /**
     * Get the raw value of an attribute of the root SVG tag.
     *
     * @param string $attributes The raw attributes string of the root SVG tag.
     * @param string $name The attribute name.
     *
     * @return string The attribute value, or an empty string if not set.
     */
    protected function getSVGRootAttribute(string $attributes, string $name): string
    {
        $tmp = [];
        $pattern =
            '/[\t\n\x0B\f\r ]+'
            . \preg_quote(\strtolower($name), '/')
            . '[\t\n\x0B\f\r ]*=[\t\n\x0B\f\r ]*(["\'])(.*?)\1/s';
        if (AsciiPattern::matchFolded($pattern, $attributes, $tmp) !== 1) {
            return '';
        }

        return $tmp[2] ?? '';
    }

    /**
     * Convert a length attribute of the root SVG tag to user units.
     * Empty, 'auto', percentage and non-numeric values are returned as 0.0 (unspecified).
     *
     * @param string $val The raw attribute value.
     *
     * @return float The length in user units.
     */
    protected function getSVGRootLength(string $val): float
    {
        $raw = \trim($val);
        if ($raw === '' || \strcasecmp($raw, 'auto') === 0 || \str_ends_with($raw, '%')) {
            return 0.0;
        }

        try {
            return $this->svgUnitToUnit($raw);
        } catch (PdfException) {
            return 0.0;
        }
    }

    /**
     * Parse the viewBox attribute of the root SVG tag.
     *
     * @param string $val The raw attribute value: "min-x min-y width height",
     *                    separated by whitespace and/or commas.
     *
     * @return array{float, float, float, float}|null The four numbers in SVG user units,
     *         or null when the value is missing, malformed, or has a non-positive size.
     */
    protected function getSVGRootViewBox(string $val): ?array
    {
        $vals = \preg_split('/[\t\n\x0B\f\r ,]+/', \trim($val), -1, \PREG_SPLIT_NO_EMPTY);
        if (
            !\is_array($vals)
            || \count($vals) !== 4
            || !isset($vals[0], $vals[1], $vals[2], $vals[3])
            || !\is_numeric($vals[0])
            || !\is_numeric($vals[1])
            || !\is_numeric($vals[2])
            || !\is_numeric($vals[3])
        ) {
            return null;
        }

        $vbw = (float) $vals[2];
        $vbh = (float) $vals[3];
        if ($vbw <= 0.0 || $vbh <= 0.0) {
            return null;
        }

        return [(float) $vals[0], (float) $vals[1], $vbw, $vbh];
    }

    /**
     * Get the intrinsic size of the root SVG tag, using the viewBox to
     * resolve the width and height attributes that are not specified.
     *
     * @param float $width The width in user units, or 0.0 if not specified.
     * @param float $height The height in user units, or 0.0 if not specified.
     * @param float $vbw The viewBox width in user units.
     * @param float $vbh The viewBox height in user units.
     *
     * @return array{float, float} The width and height in user units.
     */
    protected function getSVGIntrinsicSize(float $width, float $height, float $vbw, float $vbh): array
    {
        if ($vbw <= 0.0 || $vbh <= 0.0) {
            return [$width, $height];
        }
        if ($width <= 0.0 && $height <= 0.0) {
            return [$vbw, $vbh];
        }
        if ($width <= 0.0) {
            return [($height * $vbw) / $vbh, $height];
        }
        if ($height <= 0.0) {
            return [$width, ($width * $vbh) / $vbw];
        }

        return [$width, $height];
    }

    /**
     * Get the SVG size from the SVG data.
     *
     * @param string $data The string containing the SVG image data.
     *
     * @return TSVGSize Associative array with dimensions.
     *
     * @throws \Com\Tecnick\Pdf\Exception
     */
    protected function getSVGSize(string $data): array
    {
        $out = [
            'width' => 0.0,
            'height' => 0.0,
            'viewBox' => [0.0, 0.0, 0.0, 0.0],
            'ar_align' => 'xMidYMid',
            'ar_ms' => 'meet',
        ];

        $regs = [];
        AsciiPattern::matchFolded('/<svg([^\>]*)>/s', $data, $regs);
        if (!isset($regs[1]) || $regs[1] === '') {
            return $out;
        }

        $out['width'] = \max(0.0, $this->getSVGRootLength($this->getSVGRootAttribute($regs[1], 'width')));
        $out['height'] = \max(0.0, $this->getSVGRootLength($this->getSVGRootAttribute($regs[1], 'height')));

        $viewBox = $this->getSVGRootViewBox($this->getSVGRootAttribute($regs[1], 'viewBox'));
        if ($viewBox === null) {
            return $out;
        }

        $out['viewBox'] = [
            0 => $this->svgUnitToUnit($viewBox[0]),
            1 => $this->svgUnitToUnit($viewBox[1]),
            2 => $this->svgUnitToUnit($viewBox[2]),
            3 => $this->svgUnitToUnit($viewBox[3]),
        ];
        [$out['width'], $out['height']] = $this->getSVGIntrinsicSize(
            $out['width'],
            $out['height'],
            $out['viewBox'][2],
            $out['viewBox'][3],
        );

        // get aspect ratio
        $aspectRatio = \trim($this->getSVGRootAttribute($regs[1], 'preserveAspectRatio'));
        if ($aspectRatio === '') {
            return $out;
        }

        $asr = \preg_split('/[\t\n\x0B\f\r ]+/s', $aspectRatio);
        if (!\is_array($asr) || \count($asr) < 1) {
            return $out;
        }
        switch (\count($asr)) {
            case 3:
                if (isset($asr[1], $asr[2])) {
                    $out['ar_align'] = $asr[1];
                    $out['ar_ms'] = $asr[2];
                }
                break;
            case 2:
                if (isset($asr[0], $asr[1])) {
                    $out['ar_align'] = $asr[0];
                    $out['ar_ms'] = $asr[1];
                }
                break;
            case 1:
                $out['ar_align'] = $asr[0];
                $out['ar_ms'] = 'meet';
                break;
        }

        return $out;
    }

    /**
     * Pre-scan SVG data to collect gradient definitions before the main parse.
     *
     * SVG allows forward references to gradients defined later in <defs>, while
     * the main parser generates PDF commands in a single pass. This scan extracts
     * <linearGradient>, <radialGradient> and <stop> elements and feeds them
     * through the tag handlers to populate the gradient arrays first.
     *
     * @param string $data Raw SVG XML string.
     * @param int    $soid SVG object ID.
     */
    protected function prescanSVGGradients(string $data, int $soid): void
    {
        $gradientDepth = 0;
        $startHandler = function (\XMLParser $xmlParser, string $name, array $attr) use ($soid, &$gradientDepth): void {
            unset($xmlParser);
            $attr = $this->getSVGPrescanAttributes($attr);
            $name = $this->removeTagNamespace($name);
            try {
                switch ($name) {
                    case 'linearGradient':
                        $this->parseSVGTagSTARTlinearGradient($soid, $attr);
                        $gradientDepth = 1;
                        break;
                    case 'radialGradient':
                        $this->parseSVGTagSTARTradialGradient($soid, $attr);
                        $gradientDepth = 1;
                        break;
                    case 'stop':
                        if ($gradientDepth === 0) {
                            break;
                        }
                        $svgstyle = $this->getSVGPrescanStopStyle($attr);
                        $this->parseSVGTagSTARTstop($soid, $attr, $svgstyle);
                        break;
                }
            } catch (\Com\Tecnick\Color\Exception|PdfException $exc) {
                // Prescan is only an optimization for forward gradient references.
                // If it fails, keep parsing the SVG with the regular parser.
                unset($exc);
            }
        };
        $endHandler = function (\XMLParser $xmlParser, string $name) use (&$gradientDepth): void {
            unset($xmlParser);
            $name = $this->removeTagNamespace($name);
            if ($name === 'linearGradient' || $name === 'radialGradient') {
                $gradientDepth = 0;
            }
        };

        $scanner = \xml_parser_create('UTF-8');
        \xml_parser_set_option($scanner, XML_OPTION_CASE_FOLDING, 0);
        \xml_set_element_handler($scanner, $startHandler, $endHandler);
        \xml_parse($scanner, $data);
        unset($scanner);
    }

    /**
     * Pre-scan SVG data to collect the stylesheets before the main parse.
     *
     * A CSS rule applies to the whole document, while the main parser matches the
     * rules as it emits the elements, so the stylesheets are collected first and
     * the <style> content is discarded during the main parse.
     *
     * @param string $data Raw SVG XML string.
     * @param int    $soid SVG object ID.
     */
    protected function prescanSVGStyleSheets(string $data, int $soid): void
    {
        $styledepth = 0;
        $buffer = '';
        $startHandler = function (\XMLParser $xmlParser, string $name, array $attr) use (&$styledepth): void {
            unset($xmlParser, $attr);
            if ($this->removeTagNamespace($name) === 'style') {
                ++$styledepth;
            }
        };
        $endHandler = function (\XMLParser $xmlParser, string $name) use ($soid, &$styledepth, &$buffer): void {
            unset($xmlParser);
            if ($this->removeTagNamespace($name) !== 'style' || $styledepth <= 0) {
                return;
            }

            --$styledepth;
            $this->addSVGStyleSheet($soid, $buffer);
            $buffer = '';
        };
        $dataHandler = static function (\XMLParser $xmlParser, string $text) use (&$styledepth, &$buffer): void {
            unset($xmlParser);
            if ($styledepth > 0) {
                $buffer .= $text;
            }
        };

        $scanner = \xml_parser_create('UTF-8');
        \xml_parser_set_option($scanner, XML_OPTION_CASE_FOLDING, 0);
        \xml_set_element_handler($scanner, $startHandler, $endHandler);
        \xml_set_character_data_handler($scanner, $dataHandler);
        \xml_parse($scanner, $data);
        unset($scanner);
    }

    /**
     * Normalize XML parser callback attributes for gradient prescan handlers.
     *
     * @param array<int|string, mixed> $xmlAttr Raw XML callback attributes.
     *
     * @return TSVGAttributes
     */
    protected function getSVGPrescanAttributes(array $xmlAttr): array
    {
        /** @var TSVGAttributes $attr */
        $attr = [];

        foreach (self::SVGGRADIENTATTRIB as $key) {
            if (!isset($xmlAttr[$key])) {
                continue;
            }

            if (!\is_scalar($xmlAttr[$key])) {
                continue;
            }

            $value = (string) $xmlAttr[$key];
            switch ($key) {
                case 'id':
                case 'x1':
                case 'y1':
                case 'x2':
                case 'y2':
                case 'cx':
                case 'cy':
                case 'fx':
                case 'fy':
                case 'r':
                case 'offset':
                case 'gradientUnits':
                case 'gradientTransform':
                case 'xlink:href':
                case 'href':
                case 'stop-color':
                case 'stop-opacity':
                case 'style':
                    $attr[$key] = $value;
                    break;
            }
        }

        return $attr;
    }

    /**
     * Build the minimal typed style array needed to parse a gradient stop.
     *
     * @param TSVGAttributes $attr Prescanned stop tag attributes.
     *
     * @return TSVGStyle
     */
    protected function getSVGPrescanStopStyle(array $attr): array
    {
        $svgstyle = self::DEFSVGSTYLE;

        if (isset($attr['stop-color'])) {
            $svgstyle['stop-color'] = $attr['stop-color'];
        }
        if (isset($attr['stop-opacity'])) {
            $svgstyle['stop-opacity'] = $this->normalizeSVGAlphaValue($attr['stop-opacity']);
        }

        // Check inline style attribute for stop-color / stop-opacity.
        if (isset($attr['style'])) {
            $matches = [];
            if (
                AsciiPattern::matchFolded(
                    '/stop-color[\t\n\x0B\f\r ]*:[\t\n\x0B\f\r ]*([^;]+)/',
                    $attr['style'],
                    $matches,
                ) === 1
            ) {
                if (isset($matches[1])) {
                    $svgstyle['stop-color'] = \trim($matches[1]);
                }
            }
            if (
                AsciiPattern::matchFolded(
                    '/stop-opacity[\t\n\x0B\f\r ]*:[\t\n\x0B\f\r ]*([^;]+)/',
                    $attr['style'],
                    $matches,
                ) === 1
            ) {
                if (isset($matches[1])) {
                    $svgstyle['stop-opacity'] = $this->normalizeSVGAlphaValue($matches[1]);
                }
            }
        }

        return $svgstyle;
    }

    /**
     * Add a new SVG image and return its object ID.
     *
     * @param string $img The path to the SVG file, or the SVG image data prefixed with '@'.
     * @param float $posx X position in user units.
     * @param float $posy Y position in user units.
     * @param float $width Width in user units.
     * @param float $height Height in user units.
     * @param float $pageheight Page height in user units.
     *
     * @return int The SVG object ID.
     *
     * @throws PdfException If SVG data is invalid or parsing fails.
     * @throws \Com\Tecnick\File\Exception If the SVG file cannot be read.
     * @throws \Com\Tecnick\Pdf\Page\Exception If page dimensions cannot be read.
     */
    public function addSVG(
        string $img,
        float $posx = 0.0,
        float $posy = 0.0,
        float $width = 0.0,
        float $height = 0.0,
        float $pageheight = 0.0,
        bool $useMarkupResources = false,
    ): int {
        if ($pageheight <= 0.0) {
            $pageheight = $this->page->getPage()['height'];
        }
        $prevPageHeight = $this->graph->setPageHeight($pageheight);

        $imgdir = \dirname($img);
        if ($imgdir === '.') {
            $imgdir = '';
        }

        $data = $this->getRawSVGData($img, $useMarkupResources);
        if ($data === '') {
            throw new PdfException('Invalid SVG');
        }

        $size = $this->getSVGSize($data);
        if ($size['width'] <= 0.0 || $size['height'] <= 0.0) {
            throw new PdfException('Invalid SVG size');
        }

        // calculate image width && height on document
        if ($width <= 0.0 && $height <= 0.0) {
            // convert image size to document unit
            $width = $size['width'];
            $height = $size['height'];
        } elseif ($width <= 0.0) {
            $width = ($height * $size['width']) / $size['height'];
        } elseif ($height <= 0.0) {
            $height = ($width * $size['height']) / $size['width'];
        }

        // The viewBox origin is mapped to the top-left corner of the image box.
        $originX = 0.0;
        $originY = 0.0;
        if ($size['viewBox'][2] > 0.0 && $size['viewBox'][3] > 0.0) {
            $originX = $size['viewBox'][0];
            $originY = $size['viewBox'][1];
            $size['width'] = $size['viewBox'][2];
            $size['height'] = $size['viewBox'][3];
        } else {
            if ($size['width'] <= 0) {
                $size['width'] = $width;
            }
            if ($size['height'] <= 0) {
                $size['height'] = $height;
            }
        }

        // SVG position && scale factors
        [$svgscale_x, $svgscale_y, $svgoffset_x, $svgoffset_y] = $this->getSVGViewBoxScale(
            $size,
            $posx,
            $posy,
            $width,
            $height,
            $originX,
            $originY,
        );

        $soid = (int) \array_key_last($this->svgobjs);
        $soid++;

        $this->initSVGObject($soid, $imgdir, $useMarkupResources, $pageheight, $size['width'], $size['height']);

        $out = '';
        $out .= $this->graph->getStartTransform();
        $out .= $this->graph->getRawRect($posx, $posy, $width, $height, 'CNZ');

        // scale && translate
        $esx = $this->toPoints($originX * (1 - $svgscale_x));
        $fsy = $this->toPoints(($pageheight - $originY) * (1 - $svgscale_y));

        $ctm = [
            0 => $svgscale_x,
            1 => 0.0,
            2 => 0.0,
            3 => $svgscale_y,
            4 => $esx + $svgoffset_x,
            5 => $fsy + $svgoffset_y,
        ];

        // The group transparency groups are emitted inside this transform.
        $this->svgobjs[$soid]['placement'] = $ctm;

        $out .= $this->graph->getTransformation($ctm);

        $this->svgobjs[$soid]['out'] .= $out;

        $this->parseSVGData($data, $soid);

        if (!isset($this->svgobjs[$soid]['out'])) {
            $this->svgobjs[$soid]['out'] = '';
        }
        $this->svgobjs[$soid]['out'] .= $this->graph->getStopTransform();
        $this->graph->setPageHeight($prevPageHeight);

        return $soid;
    }

    /**
     * Returns the scale factors and the offsets in points that map the viewBox of an
     * SVG image to its box on the page, with the preserveAspectRatio alignment.
     *
     * @param TSVGSize $size SVG size, with the viewBox size as width and height.
     * @param float $posx X position in user units.
     * @param float $posy Y position in user units.
     * @param float $width Width in user units.
     * @param float $height Height in user units.
     * @param float $originX ViewBox min-x in user units.
     * @param float $originY ViewBox min-y in user units.
     *
     * @return array{0: float, 1: float, 2: float, 3: float} X scale, Y scale, X offset, Y offset.
     */
    protected function getSVGViewBoxScale(
        array $size,
        float $posx,
        float $posy,
        float $width,
        float $height,
        float $originX = 0.0,
        float $originY = 0.0,
    ): array {
        $sizeWidth = $size['width'];
        $sizeHeight = $size['height'];
        $svgoffset_x = $this->toPoints($posx - $originX);
        $svgoffset_y = $this->toPoints($originY - $posy);
        $svgscale_x = $width / $sizeWidth;
        $svgscale_y = $height / $sizeHeight;

        // scaling && alignment
        if ($size['ar_align'] !== 'none') {
            // force uniform scaling
            if ($size['ar_ms'] === 'slice') {
                // the entire viewport is covered by the viewBox
                if ($svgscale_x > $svgscale_y) {
                    $svgscale_y = $svgscale_x;
                } elseif ($svgscale_x < $svgscale_y) {
                    $svgscale_x = $svgscale_y;
                }
            } else { // meet
                // the entire viewBox is visible within the viewport
                if ($svgscale_x < $svgscale_y) {
                    $svgscale_y = $svgscale_x;
                } elseif ($svgscale_x > $svgscale_y) {
                    $svgscale_x = $svgscale_y;
                }
            }
            // correct X alignment
            switch (\substr($size['ar_align'], 1, 3)) {
                case 'Min':
                    // do nothing
                    break;
                case 'Max':
                    $svgoffset_x += $this->toPoints($width - ($size['width'] * $svgscale_x));
                    break;
                default:
                case 'Mid':
                    $svgoffset_x += $this->toPoints(($width - ($size['width'] * $svgscale_x)) / 2);
                    break;
            }
            // correct Y alignment
            switch (\substr($size['ar_align'], 5)) {
                case 'Min':
                    // do nothing
                    break;
                case 'Max':
                    $svgoffset_y -= $this->toPoints($height - ($size['height'] * $svgscale_y));
                    break;
                default:
                case 'Mid':
                    $svgoffset_y -= $this->toPoints(($height - ($size['height'] * $svgscale_y)) / 2);
                    break;
            }
        }

        return [$svgscale_x, $svgscale_y, $svgoffset_x, $svgoffset_y];
    }

    /**
     * Create the SVG object of an image, with the page and viewport sizes that the
     * relative units resolve against.
     *
     * @param int $soid SVG object ID.
     * @param string $imgdir Directory of the SVG file.
     * @param bool $useMarkupResources True to resolve resources as markup resources.
     * @param float $pageheight Page height in user units.
     * @param float $vbw ViewBox width.
     * @param float $vbh ViewBox height.
     *
     * @throws \Com\Tecnick\Pdf\Page\Exception
     */
    protected function initSVGObject(
        int $soid,
        string $imgdir,
        bool $useMarkupResources,
        float $pageheight,
        float $vbw,
        float $vbh,
    ): void {
        $this->svgobjs[$soid] = self::SVGDEFOBJ;
        $this->svgobjs[$soid]['dir'] = $imgdir;
        $this->svgobjs[$soid]['markupresources'] = $useMarkupResources;
        $this->svgobjs[$soid]['refunitval']['page']['width'] = $this->toPoints($this->page->getPage()['width']);
        $this->svgobjs[$soid]['refunitval']['page']['height'] = $this->toPoints($pageheight);
        // The viewBox is the viewport the relative units resolve against.
        $this->svgobjs[$soid]['refunitval']['viewport']['width'] = $this->toPoints($vbw);
        $this->svgobjs[$soid]['refunitval']['viewport']['height'] = $this->toPoints($vbh);
    }

    /**
     * Parse the SVG data into the output of an SVG object, after a prescan of its
     * gradients and stylesheets.
     *
     * @param string $data SVG data.
     * @param int $soid SVG object ID.
     *
     * @throws PdfException If the XML cannot be parsed.
     */
    protected function parseSVGData(string $data, int $soid): void
    {
        // Pre-scan SVG to collect gradient definitions so that forward
        // references (e.g. <defs> at the end of the file) are available
        // when elements that use them are processed during the main parse.
        $this->prescanSVGGradients($data, $soid);

        // Pre-scan the stylesheets so that the rules also reach the elements
        // that precede their <style> element.
        $this->prescanSVGStyleSheets($data, $soid);

        // creates a new XML parser to be used by the other XML functions
        $parser = \xml_parser_create('UTF-8');
        // disable case-folding for this XML parser
        \xml_parser_set_option($parser, XML_OPTION_CASE_FOLDING, 0);
        // sets the element handler functions for the XML parser
        \xml_set_element_handler($parser, [$this, 'handleSVGTagStart'], [$this, 'handleSVGTagEnd']);
        // sets the character data handler function for the XML parser
        \xml_set_character_data_handler($parser, [$this, 'handlerSVGCharacter']);

        // start parsing an XML document
        if (!\xml_parse($parser, $data)) {
            throw new PdfException(\sprintf(
                'SVG Error: %s at line %d',
                \xml_error_string(\xml_get_error_code($parser)),
                \xml_get_current_line_number($parser),
            ));
        }

        // >= PHP 7.0.0 "explicitly unset the reference to parser to avoid memory leaks"
        unset($parser);
    }

    /**
     * Get the PDF output string to print the specified SVG object.
     *
     * @param int   $soid       SVG Object ID (as returned by addSVG).
     *
     * @return string Image PDF page content.
     *
     * @throws PdfException If the SVG object ID is unknown.
     */
    public function getSetSVG(int $soid): string
    {
        if (!isset($this->svgobjs[$soid])) {
            throw new PdfException('Unknownn SVG ID: ' . $soid);
        }

        $out = $this->svgobjs[$soid]['out'];
        $children = $this->svgobjs[$soid]['child'];

        foreach ($children as $chid) {
            $out .= $this->getSetSVG($chid);
        }

        return $out;
    }
}
