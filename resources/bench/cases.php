<?php

/**
 * Benchmark workloads used by run.php.
 *
 * Each case receives a document with one page and the base font selected, and the
 * size parameter. Text is pseudo-random but deterministic, so runs are comparable
 * and caches are not favoured by repeated strings.
 */

declare(strict_types=1);

const BENCH_WORDS = [
    'quartz',
    'meadow',
    'lantern',
    'harbor',
    'pebble',
    'orchid',
    'ember',
    'summit',
    'willow',
    'cobalt',
    'fable',
    'vertex',
    'glimmer',
    'tundra',
    'saffron',
    'beacon',
];

/**
 * Returns $len deterministic words for the given seed.
 */
function benchText(int $seed, int $len): string
{
    $out = [];
    for ($idx = 0; $idx < $len; ++$idx) {
        $out[] = BENCH_WORDS[\crc32($seed . ':' . $idx) % 16];
    }

    return \implode(' ', $out);
}

/**
 * Returns $rows table rows of $cols cells.
 */
function benchRows(int $rows, int $cols, string $attr = ''): string
{
    $html = '';
    for ($row = 0; $row < $rows; ++$row) {
        $html .= '<tr>';
        for ($col = 0; $col < $cols; ++$col) {
            $html .= '<td' . $attr . '>' . benchText($row + $col, 2) . ' ' . $row . '.' . $col . '</td>';
        }

        $html .= '</tr>';
    }

    return $html;
}

/**
 * Returns the HTML of an HTML case, or an empty string for other cases.
 */
function benchHtml(string $case, int $num): string
{
    $style = ' style="padding:1px 3px;border-bottom:0.5px solid #777777;text-align:left;font-size:8pt;color:#202020"';
    $out = '';
    switch ($case) {
        case 'para':
            for ($idx = 1; $idx <= $num; ++$idx) {
                $out .= '<p>' . benchText($idx, 30) . '</p>';
            }

            break;
        case 'inline':
            for ($idx = 1; $idx <= $num; ++$idx) {
                $out .=
                    '<p>'
                    . benchText($idx, 4)
                    . ' <b>'
                    . benchText($idx + 1, 2)
                    . '</b> '
                    . benchText($idx + 2, 3)
                    . ' <i>'
                    . benchText($idx + 3, 2)
                    . '</i> <span style="color:#336699;font-size:9pt">'
                    . benchText($idx + 4, 3)
                    . '</span> '
                    . benchText($idx + 5, 5)
                    . '</p>';
            }

            break;
        case 'table':
            $out = '<table border="1" cellpadding="2">' . benchRows($num, 5) . '</table>';
            break;
        case 'styled':
            $out = '<table cellpadding="2">' . benchRows($num, 5, $style) . '</table>';
            break;
        case 'thead':
            $out =
                '<table border="1" cellpadding="2"><thead><tr><th>One</th><th>Two</th><th>Three</th>'
                . '<th>Four</th><th>Five</th></tr></thead>'
                . benchRows($num, 5)
                . '</table>';
            break;
        case 'nested':
            $out =
                '<table border="1"><tr><td>outer</td><td><table border="1" cellpadding="1">'
                . benchRows($num, 3)
                . '</table></td></tr></table>';
            break;
        case 'css':
            $out =
                '<style>.k{color:#004488;font-weight:bold} td.v{text-align:right}'
                . ' tr:nth-child(even) td{background-color:#eeeeee}</style><table cellpadding="2">';
            for ($idx = 1; $idx <= $num; ++$idx) {
                $out .=
                    '<tr><td class="k">'
                    . benchText($idx, 2)
                    . '</td><td class="v">'
                    . $idx
                    . '.50</td><td>'
                    . benchText($idx + 7, 3)
                    . '</td></tr>';
            }

            $out .= '</table>';
            break;
        case 'list':
            $out = '<ul>';
            for ($idx = 1; $idx <= $num; ++$idx) {
                $out .=
                    '<li>'
                    . benchText($idx, 8)
                    . '<ol><li>'
                    . benchText($idx + 1, 4)
                    . '</li><li>'
                    . benchText($idx + 2, 4)
                    . '</li></ol></li>';
            }

            $out .= '</ul>';
            break;
    }

    return $out;
}

/**
 * Writes a 1200x500 test PNG or JPEG for an image case and returns its path.
 * Returns an empty string when GD is not available.
 */
function benchImageFile(string $case, string $workdir): string
{
    if (!\function_exists('imagecreatetruecolor')) {
        return '';
    }

    $img = \imagecreatetruecolor(1200, 500);
    \imagesavealpha($img, true);
    \imagealphablending($img, false);
    $bgcol = \imagecolorallocatealpha($img, 250, 250, 250, 127);
    if ($bgcol !== false) {
        \imagefill($img, 0, 0, $bgcol);
    }

    for ($idx = 0; $idx < 80; ++$idx) {
        $col = \imagecolorallocatealpha($img, ($idx * 31) % 256, ($idx * 67) % 256, ($idx * 13) % 256, $idx % 110);
        if ($col !== false) {
            \imagefilledellipse($img, ($idx * 97) % 1200, ($idx * 53) % 500, 40 + ($idx % 150), 30 + ($idx % 90), $col);
        }
    }

    if (\str_ends_with($case, 'i')) {
        \imageinterlace($img, true);
    }

    if (\str_starts_with($case, 'pngpal')) {
        \imagetruecolortopalette($img, true, 255);
        \imagesavealpha($img, true);
    }

    $file = $workdir . '/bench_' . $case . ($case === 'jpeg' ? '.jpg' : '.png');
    if ($case === 'jpeg') {
        \imagejpeg($img, $file, 90);
    } else {
        \imagepng($img, $file);
    }

    return $file;
}

/**
 * Returns the case names.
 *
 * @return list<string>
 */
function benchCaseNames(): array
{
    return [
        'para',
        'inline',
        'table',
        'styled',
        'thead',
        'nested',
        'css',
        'list',
        'textcell',
        'smallrep',
        'smalluniq',
        'fontsizes',
        'svg',
        'pngalpha',
        'pngpal',
        'pngalphai',
        'pngpali',
        'jpeg',
    ];
}

/**
 * Returns the default size parameter of a case.
 */
function benchDefaultSize(string $case): int
{
    return match ($case) {
        'svg' => 100,
        'smallrep', 'smalluniq' => 1000,
        'fontsizes' => 20,
        'pngalpha', 'pngpal', 'pngalphai', 'pngpali', 'jpeg' => 1,
        default => 400,
    };
}

/**
 * Runs the work of a case on $pdf and returns false when the case cannot run here.
 *
 * @param array{width: float, height: float} $page Current page size.
 *
 * @throws \Throwable
 */
function benchRunCase(
    \Com\Tecnick\Pdf\Tcpdf $pdf,
    string $case,
    int $num,
    array $page,
    string $root,
    string $workdir,
    float &$start,
): bool {
    switch ($case) {
        case 'textcell':
            for ($idx = 0; $idx < $num; ++$idx) {
                if ($idx > 0 && ($idx % 12) === 0) {
                    $pdf->addPage();
                }

                $pdf->addTextCell(benchText($idx, 40), -1, 15, 15 + (($idx % 12) * 20), 180);
            }

            return true;
        case 'smallrep':
        case 'smalluniq':
            for ($idx = 0; $idx < $num; ++$idx) {
                $label = $case === 'smallrep' ? 'Label' : benchText($idx, 1) . ' ' . $idx;
                $html = '<p>' . $label . ' <b>x</b></p>';
                $pdf->page->addContent($pdf->getHTMLCell(
                    $html,
                    10 + (($idx % 5) * 35),
                    10 + (\intdiv($idx % 50, 5) * 20),
                    30,
                ));
            }

            return true;
        case 'fontsizes':
            foreach (['helvetica', 'dejavusans', 'cid0jp'] as $family) {
                for ($size = 1; $size <= $num; ++$size) {
                    $pdf->font->insert($pdf->pon, $family, '', 6 + ($size * 0.5));
                }
            }

            return true;
        case 'svg':
            $svgfile = $root . '/examples/images/tux.svg';
            for ($idx = 0; $idx < $num; ++$idx) {
                $soid = $pdf->addSVG(
                    $svgfile,
                    10 + (($idx % 4) * 45),
                    10 + (\intdiv($idx % 24, 4) * 45),
                    40,
                    40,
                    $page['height'],
                );
                $pdf->page->addContent($pdf->getSetSVG($soid));
                if (($idx % 24) === 23) {
                    $page = $pdf->addPage();
                }
            }

            return true;
        case 'pngalpha':
        case 'pngpal':
        case 'pngalphai':
        case 'pngpali':
        case 'jpeg':
            $file = benchImageFile($case, $workdir);
            if ($file === '') {
                return false;
            }

            $start = \hrtime(true);
            $iid = $pdf->image->add($file);
            $pdf->page->addContent($pdf->image->getSetImage($iid, 10, 10, 120, 50, $page['height']));
            return true;
    }

    $html = benchHtml($case, $num);
    if ($html === '') {
        return false;
    }

    $start = \hrtime(true);
    $pdf->addHTMLCell($html, 15, 15, 180);
    return true;
}
