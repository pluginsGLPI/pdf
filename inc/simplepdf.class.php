<?php

/**
 *  -------------------------------------------------------------------------
 *  LICENSE
 *
 *  This file is part of PDF plugin for GLPI.
 *
 *  PDF is free software: you can redistribute it and/or modify
 *  it under the terms of the GNU Affero General Public License as published by
 *  the Free Software Foundation, either version 3 of the License, or
 *  (at your option) any later version.
 *
 *  PDF is distributed in the hope that it will be useful,
 *  but WITHOUT ANY WARRANTY; without even the implied warranty of
 *  MERCHANTABILITY or FITNESS FOR A PARTICULAR PURPOSE. See the
 *  GNU Affero General Public License for more details.
 *
 *  You should have received a copy of the GNU Affero General Public License
 *  along with Reports. If not, see <http://www.gnu.org/licenses/>.
 *
 * @author    Nelly Mahu-Lasson, Remi Collet, Teclib
 * @copyright Copyright (c) 2009-2022 PDF plugin team
 * @license   AGPL License 3.0 or (at your option) any later version
 * @link      https://github.com/pluginsGLPI/pdf/
 * @link      http://www.glpi-project.org/
 * @package   pdf
 * @since     2009
 *             http://www.gnu.org/licenses/agpl-3.0-standalone.html
 *  --------------------------------------------------------------------------
 */

use Glpi\RichText\RichText;

//use TCPDF;

define('K_PATH_IMAGES', '');

if (!defined('K_ALLOWED_PATHS')) {
    define('K_ALLOWED_PATHS', [
        GLPI_PICTURE_DIR,
        Plugin::getPhpDir('pdf') . '/public/pics',
    ]);
}
class PluginPdfSimplePDF
{
    // Page orientation
    public const PORTRAIT  = 'P';
    public const LANDSCAPE = 'L';

    // Cell alignment
    public const LEFT   = 'L';
    public const CENTER = 'C';
    public const RIGHT  = 'R';

    private $pdf;

    // Page management
    private $width;
    private $height;
    private $header = ''; // @phpstan-ignore-line - $header is never read, only written.

    // Columns management
    private $cols  = [];
    private $colsx = [];
    private $colsw = [];
    private $align = [];

    /**
     * Create a new PDF
     *
     * @param $format    (default a4)
     * @param $orient    (default portrait)
    **/
    public function __construct($format = 'A4', $orient = '')
    {
        /* Compat with 0.84 */
        if (empty($orient) || $orient == 'portrait') {
            $orient = self::PORTRAIT;
        } elseif ($orient == 'landscape') {
            $orient = self::LANDSCAPE;
        }
        $format = strtoupper($format);

        $pdf = new TCPDF($orient, 'mm', $format, true, 'UTF-8', false);

        $pdf->SetCreator('GLPI');
        $pdf->SetAuthor('GLPI');
        $font = 'helvetica';
        if (isset($_SESSION['glpipdffont']) && $_SESSION['glpipdffont']) {
            $font = $_SESSION['glpipdffont'];
        }

        $pdf->setHeaderFont([$font, 'B', 8]);
        $pdf->setFooterFont([$font, 'B', 8]);

        //set margins
        $pdf->SetMargins(10, 20, 10);
        $pdf->SetHeaderMargin(10);
        $pdf->SetFooterMargin(10);

        //set auto page breaks
        $pdf->SetAutoPageBreak(true, 15);

        // For standard language
        // set font
        $pdf->SetFont($font, '', 8);

        $this->width  = $pdf->getPageWidth()  - 20;
        $this->height = $pdf->getPageHeight() - 40;
        $this->pdf    = $pdf;

        $pdf->SetAllowLocalFiles(true);
    }

    /**
     * Set the title in each header
     *
     * @param $msg
    **/
    public function setHeader($msg)
    {
        $this->header = $msg;
        $this->pdf->resetHeaderTemplate();
        $this->pdf->SetTitle($msg);
        $config = PluginPdfConfig::getInstance();

        $params = [
            'entities_id' => Session::getActiveEntity(),
            'logo'        => '',
        ];
        $hook = Plugin::doHookFunction('import_logo', $params);
        if (
            !empty($hook['logo_path'])
            && $config->getField('use_branding_logo')
        ) {
            $logo_path = $hook['logo_path'];
        } else {
            $logo_path = Plugin::getPhpDir('pdf') . '/public/pics/fd_logo.png';
        }

        $this->pdf->SetHeaderData($logo_path, 15, $msg, '');
    }

    /**
     * Display the result in the browser
    **/
    public function render()
    {
        $this->pdf->Output('glpi.pdf', 'I');
    }

    /**
     * Get/save the result in the browser
     *
     * @param $name String optional filename
     *
     * @return string|void with PDF content if filename not provided
    **/
    public function output($name = false)
    {
        if (ob_get_level() > 0) {
            ob_clean();
        }
        if (!$name) {
            return $this->pdf->Output('glpi.pdf', 'S');
        }
        $this->pdf->Output($name, 'F');
    }

    /**
     * Start a new page
    **/
    public function newPage()
    {
        $this->pdf->AddPage();
    }

    /**
     * Configure the width and number of colums
     *
     * param list of size in % of the page width
    **/
    public function setColumnsSize()
    {
        $this->cols  = $tmp = func_get_args();
        $this->colsx = [];
        $this->colsw = [];
        $this->align = [];

        $x = 10;
        $w = floor($this->width - 2 * count($tmp));

        while ($rel = array_shift($tmp)) {
            $z             = $w * $rel / 100;
            $this->colsx[] = $x;
            $this->colsw[] = $z;
            $x += $z + 2;
        }
    }

    /**
     * Configure the width and number of colums
     *
     * param list of alignment
    **/
    public function setColumnsAlign()
    {
        $this->align = func_get_args();
        /* compat with 0.84 */
        foreach ($this->align as $k => $v) {
            switch ($v) {
                case 'left':   $this->align[$k] = self::LEFT;
                    break;
                case 'right':  $this->align[$k] = self::RIGHT;
                    break;
                case 'center': $this->align[$k] = self::CENTER;
                    break;
            }
        }
    }

    /**
     * does nothing, just raise a warning in the php-errors.log
     *
     * @deprecated, no more used (should have be private)
     *
     * @param $gray
    **/
    public function displayBox($gray)
    {
        Toolbox::deprecated('Calling this function is deprecated');
    }

    /**
     * Prepare a cell's content so it wraps inside its column instead of overflowing past it.
     *
     * @param $msg   String cell content (plain text or HTML)
     * @param $width Float  usable width of the target column (mm)
    **/
    private function wrapCellContent($msg, $width)
    {
        $msg = (string) $msg;
        if ($width <= 0 || str_contains($msg, '<')) {
            return $msg;
        }

        // Check width word by word
        $words = explode(' ', $msg);
        foreach ($words as &$word) {
            $word = $this->breakWordToFit($word, $width);
        }
        unset($word);

        return implode(' ', $words);
    }

    /**
     * Insert the minimum number of breakable spaces needed for a single word to fit a width.
     *
     * @param $word  String single word (no spaces) to fit
     * @param $width Float  usable width of the target column (mm)
    **/
    private function breakWordToFit($word, $width)
    {
        if ($this->pdf->GetStringWidth($word) <= $width) {
            return $word;
        }

        preg_match_all('/[\/\\\\_.@:-]/', $word, $matches, PREG_OFFSET_CAPTURE);
        $breakpoints = array_map(static fn($match) => $match[1] + 1, $matches[0]);
        if ($breakpoints === []) {
            // No delimiter to split on: force a character-level break so the word still fits.
            $result = '';
            $chunk = '';
            foreach (preg_split('//u', $word, -1, PREG_SPLIT_NO_EMPTY) as $char) {
                if ($chunk !== '' && $this->pdf->GetStringWidth($chunk . $char) > $width) {
                    $result .= $chunk . ' ';
                    $chunk = '';
                }
                $chunk .= $char;
            }

            return $result . $chunk;
        }
        $breakpoints[] = strlen($word);

        $result = '';
        $linestart = 0;
        $lastfit = 0;
        foreach ($breakpoints as $point) {
            $fits = $this->pdf->GetStringWidth(substr($word, $linestart, $point - $linestart)) <= $width;
            if (!$fits && $lastfit > $linestart) {
                $result .= substr($word, $linestart, $lastfit - $linestart) . ' ';
                $linestart = $lastfit;
            }
            $lastfit = $point;
        }
        $result .= substr($word, $linestart);

        return $result;
    }

    /**
     * display a row
     *
     * @param $gray     Integer gray level of the backkgroun of each cell
     * @param $padd     Float   cell padding (mm)
     * @param $defalign String  default column alignment is not set (setColumnsAlign)
     * @param $miny     Float   minimum size of the row (mm)
     * @param $msgs     Array   of strings to display
    **/
    private function displayInternal($gray, $padd, $defalign, $miny, $msgs)
    {
        $msgs = array_map(
            fn($msg, $i) => $this->wrapCellContent($msg, ($this->colsw[$i] ?? 0) - (2 * $padd)),
            $msgs,
            array_keys($msgs),
        );

        $this->pdf->SetFillColor($gray, $gray, $gray);
        $this->pdf->SetCellPadding($padd);

        $max = $miny;
        $rowy = $this->pdf->GetY();
        $pageatstart = $this->pdf->getPage();
        $measurey = $this->pdf->getMargins()['top'];

<<<<<<< HEAD
        /* Dry run - compute max cell height. */
        $this->pdf->startTransaction();
        $i = 0;
        foreach ($msgs as $msg) {
            if ($i < count($this->cols)) {
                $this->pdf->SetXY($this->colsx[$i], $measurey);
                $this->pdf->writeHTMLCell(
                    $this->colsw[$i], // $w (float) Cell width. If 0, the cell extends up to the right margin.
                    $miny,            // $h (float) Cell minimum height. The cell extends automatically if needed.
                    '',               // $x (float) upper-left corner X coordinate
                    '',               // $y (float) upper-left corner Y coordinate
                    $msg,             // $html (string) html text to print. Default value: empty string.
                    0,                // $border (mixed) Indicates if borders must be drawn around the cell. The value can be a number:<ul><li>0: no border (default)</li><li>1: frame</li></ul> or a string containing some or all of the following characters (in any order):<ul><li>L: left</li><li>T: top</li><li>R: right</li><li>B: bottom</li></ul> or an array of line styles for each border group - for example: array('LTRB' => array('width' => 2, 'cap' => 'butt', 'join' => 'miter', 'dash' => 0, 'color' => array(0, 0, 0)))
                    2,                // $ln (int) Indicates where the current position should go after the call. Possible values are:<ul><li>0: to the right (or left for RTL language)</li><li>1: to the beginning of the next line</li><li>2: below</li></ul>
                    1,                // $fill (boolean) Indicates if the cell background must be painted (true) or transparent (false).
                    true,             // $reseth (boolean) if true reset the last cell height (default true).
                    self::LEFT,       // $align (string) Allows to center or align the text. Possible values are:<ul><li>L : left align</li><li>C : center</li><li>R : right align</li><li>'' : empty string : left for LTR or right for RTL</li></ul>
                    true,              // $autopadding (boolean) if true, uses internal padding and automatically adjust it to account for line width.
                );
                $height = $this->pdf->GetY() - $measurey;
                if ($this->pdf->getPage() === $pageatstart && $height > $max) {
                    $max = $height;
                }
                $i++;
            } else {
                break;
            }
        }
        $this->pdf->rollbackTransaction(true);

        // Detect if content will go over page footer and add new page
        if ($rowy + $max > $this->pdf->getPageHeight() - $this->pdf->getBreakMargin()) {
            $this->pdf->AddPage();
            $rowy = $this->pdf->GetY();
        }
=======
        /* drop images TCPDF cannot decode (corrupted file, invalid PNG, ...), they would crash the whole export */
        $msgs = array_map(
            fn($msg) => preg_replace_callback(
                '/<img\b[^>]*>/i',
                fn($img) => $this->canRenderHtml($img[0]) ? $img[0] : '',
                (string) $msg,
            ),
            $msgs,
        );

        /* compute max cell height */
        if (min(count($msgs), count($this->cols)) > 1) {
            $max = $this->computeRowHeight($msgs, $miny);
        }
>>>>>>> 3c838c4 (fix(perf): Improve PDF generation performance (#112))

        /* real run */
        $pagebefore = $this->pdf->getPage();
        $i = 0;
        foreach ($msgs as $msg) {
            if ($i < count($this->cols)) {
                if (($i + 1) < count($msgs) && ($i + 1) < count($this->cols)) {
                    $ln = 0; // right
                } else {
                    $ln = 1; // down
                }
                $this->pdf->SetX($this->colsx[$i]);
                $align = ($this->align[$i] ?? $defalign);
                $this->pdf->writeHTMLCell(
                    $this->colsw[$i], // $w (float) Cell width. If 0, the cell extends up to the right margin.
                    $max,             // $h (float) Cell minimum height. The cell extends automatically if needed.
                    '',               // $x (float) upper-left corner X coordinate
                    '',               // $y (float) upper-left corner Y coordinate
                    $msg,             // $html (string) html text to print. Default value: empty string.
                    0,                // $border (mixed) Indicates if borders must be drawn around the cell. The value can be a number:<ul><li>0: no border (default)</li><li>1: frame</li></ul> or a string containing some or all of the following characters (in any order):<ul><li>L: left</li><li>T: top</li><li>R: right</li><li>B: bottom</li></ul> or an array of line styles for each border group - for example: array('LTRB' => array('width' => 2, 'cap' => 'butt', 'join' => 'miter', 'dash' => 0, 'color' => array(0, 0, 0)))
                    $ln,              // $ln (int) Indicates where the current position should go after the call. Possible values are:<ul><li>0: to the right (or left for RTL language)</li><li>1: to the beginning of the next line</li><li>2: below</li></ul>
                    1,                // $fill (boolean) Indicates if the cell background must be painted (true) or transparent (false).
                    true,             // $reseth (boolean) if true reset the last cell height (default true).
                    $align,           // $align (string) Allows to center or align the text. Possible values are:<ul><li>L : left align</li><li>C : center</li><li>R : right align</li><li>'' : empty string : left for LTR or right for RTL</li></ul>
                    true,              // $autopadding (boolean) if true, uses internal padding and automatically adjust it to account for line width.
                );
                $i++;
            } else {
                break;
            }
        }
<<<<<<< HEAD
        // TCPDF 7.0 doesn't update getLastH / $lastH, so we need to track the current height ourselves.
        if ($this->pdf->getPage() === $pagebefore) {
            $this->pdf->SetY($rowy + $max + 1);
        } else {
            $this->pdf->SetY($this->pdf->GetY() + 1);
=======
        $this->pdf->SetY($this->pdf->GetY() + 1);
    }

    /**
     * Compute the height of a multi-column row
     *
     * @param array $msgs strings to display, one per column
     * @param float $miny minimum size of the row (mm)
     *
     * @return float
    **/
    private function computeRowHeight(array $msgs, $miny)
    {
        $max        = $miny;
        $html_cells = [];
        foreach (array_slice(array_values($msgs), 0, count($this->cols)) as $i => $msg) {
            $msg = (string) $msg;
            if ($this->isSingleLinePlainText($msg, $this->colsw[$i])) {
                $height = $this->pdf->getStringHeight($this->colsw[$i], $msg);
                if ($height > $max) {
                    $max = $height;
                }
            } else {
                $html_cells[$i] = $msg;
            }
        }

        if ($html_cells === []) {
            return $max;
        }

        /* dry run */
        $this->pdf->startTransaction();
        foreach ($html_cells as $i => $msg) {
            $this->pdf->writeHTMLCell(
                $this->colsw[$i],
                $miny,
                '',
                '',
                $msg,
                0,
                0,
                1,
                true,
                self::LEFT,
                true,
            );
            if ($this->pdf->getLastH() > $max) {
                $max = $this->pdf->getLastH();
            }
        }
        $this->pdf = $this->pdf->rollbackTransaction();

        return $max;
    }

    /**
     * Whether a cell content is plain text fitting on a single line of the column
     *
     * @param string $msg
     * @param float  $width column width (mm)
     *
     * @return bool
    **/
    private function isSingleLinePlainText(string $msg, $width): bool
    {
        if (
            $msg === ''
            || $msg !== trim($msg)
            || preg_match('/[<>&\r\n\t]| {2}/', $msg)
        ) {
            return false;
        }
        $paddings = $this->pdf->getCellPaddings();

        return $this->pdf->GetStringWidth($msg) < ($width - $paddings['L'] - $paddings['R'] - 0.01);
    }

    /**
     * Check if TCPDF is able to render an HTML fragment, without altering the document
     *
     * @param string $html
     *
     * @return bool
    **/
    private function canRenderHtml(string $html): bool
    {
        $this->pdf->startTransaction();
        try {
            $this->pdf->writeHTMLCell(0, 0, '', '', $html);
            $success = true;
        } catch (Throwable $e) {
            $success = false;
>>>>>>> 3c838c4 (fix(perf): Improve PDF generation performance (#112))
        }
    }

    /**
     * display a Title row, centered with dark background
     *
     * param list of strings, one string per column
    **/
    public function displayTitle()
    {
        $this->displayInternal(200, 1.0, self::CENTER, 1, func_get_args());
    }

    /**
     * display a nomal row, default to left, with light background
     *
     * param list of strings, one string per column
    **/
    public function displayLine()
    {
        $this->displayInternal(240, 0.5, self::LEFT, 1, func_get_args());
    }

    /**
     * Display a single cell with a string
     *
     * @deprecated use displayLine with HTML
     *
     * @param $name String displayed text
     * @param $URL  String link
    **/
    public function displayLink($name, $URL)
    {
        $this->displayInternal(240, 0.5, self::LEFT, 1, [sprintf('<a href="%s">%s</a>', $URL, $name)]);
    }

    /**
     * Display a multi-line Box : 1 column only
     *
     * @param $name      string   display on the left, before text
     * @param $content   string   of text display on right (multi-line)
     * @param $minline   integer  for minimum box size (default 3)
     * @param $maxline   integer for maximum box size (1 page = 80 lines) (default 100) (ignored)
    **/
    public function displayText($name, $content = '', $minline = 3, $maxline = 100)
    {
        /* Save columns */
        $save = [$this->cols, $this->colsx, $this->colsw, $this->align];

        $this->setColumnsSize(100);

        // Decode $content alone: mixing literal HTML from $name breaks isHtmlEncoded(), leaving GLPI entities (&#60;) un-decoded and visible as text in TCPDF.
        $decoded = RichText::getEnhancedHtml($content ?? '', ['text_maxsize' => 0]);
        $content = preg_replace('/<script\b[^>]*>.*?<\/script>/is', '', $name . ' ' . $decoded);

        // Decode HTML entities BEFORE searching for images, then re-sanitize: decoding can turn
        // escaped markup left inert by the sanitizer (e.g. stored "&lt;img src=http://...&gt;")
        // back into a live tag, so run it through the safelist again to strip anything reactivated.
        $content = html_entity_decode($content, ENT_QUOTES, 'UTF-8');
        $content = RichText::getSafeHtml($content);

        // The sanitizer encodes some characters in attributes (e.g. "=" => "&#61;", "+" => "&#43;"), which TCPDF
        // does not decode: document URLs are no longer recognized and base64 data URIs get corrupted.
        // Images are therefore resolved here from their decoded "src" and passed to TCPDF as validated data streams.
        // Resolved images are replaced by placeholders until the end of the processing: their (large) base64 data
        // would otherwise make the table regex hit "pcre.backtrack_limit" and the whole content would be lost.
        $images            = [];
        $placeholder_token = 'pdfimg' . bin2hex(random_bytes(8)) . '_';
        $content           = preg_replace_callback(
            '/(<a\b[^>]*>\s*)?(<img\b[^>]*>)(\s*<\/a>)?/i',
            function (array $match) use (&$images, $placeholder_token): string {
                $img_tag = $this->buildPdfImageTag($match[2]);
                if ($img_tag === null) {
                    return $match[0];
                }
                $placeholder          = $placeholder_token . count($images);
                $images[$placeholder] = $img_tag;
                if ($match[1] !== '' && ($match[3] ?? '') !== '') {
                    // Remove the link wrapping the image
                    return $placeholder;
                }

                return $match[1] . $placeholder . ($match[3] ?? '');
            },
            $content,
        );

        // Split content by tables, keeping tables in the result
        $segments = preg_split('/(<table\b[^>]*>.*?<\/table>)/is', $content, -1, PREG_SPLIT_DELIM_CAPTURE | PREG_SPLIT_NO_EMPTY);

        // Process segments and rebuild content
        $formatted_content = '';
        foreach ($segments as $segment) {
            if (str_contains($segment, '<table')) {
                // Clean up table HTML for PDF rendering
                $segment = $this->cleanTableHtml($segment);
                $formatted_content .= $segment;
            } else {
                // Apply nl2br only to text segments
                if (!str_contains($segment, '<br') && !str_contains($segment, '<p>')) {
                    $segment = nl2br($segment);
                }
                $formatted_content .= $segment;
            }
        }

        // Put back the resolved images
        $formatted_content = strtr($formatted_content, $images);

        // TCPDF also matches tables with a lazy regex and silently drops the whole content when it fails:
        // raise "pcre.backtrack_limit" to fit the content size (large embedded images) while rendering it.
        $backtrack_limit = ini_get('pcre.backtrack_limit');
        ini_set('pcre.backtrack_limit', (string) max((int) $backtrack_limit, 2 * strlen($formatted_content)));
        try {
            $this->displayInternal(240, 0.5, self::LEFT, $minline * 5, [$formatted_content]);
        } finally {
            ini_set('pcre.backtrack_limit', $backtrack_limit);
        }

        /* Restore */
        [$this->cols, $this->colsx, $this->colsw, $this->align, ] = $save;
    }

    /**
     * Build an <img> tag usable by TCPDF from a sanitized <img> tag.
     *
     * Supported sources are GLPI documents (document.send.php?docid=X) and base64 data URIs.
     * Image data is validated with GD before being embedded, to prevent TCPDF from failing on corrupted images.
     *
     * @param string $img_tag sanitized <img> tag
     *
     * @return string|null new <img> tag, empty string if the image must be dropped, null if the tag must be kept as is
     */
    private function buildPdfImageTag(string $img_tag): ?string
    {
        if (!preg_match('/\bsrc\s*=\s*(?|"([^"]*)"|\'([^\']*)\')/i', $img_tag, $src_match)) {
            return null;
        }
        $src = html_entity_decode($src_match[1], ENT_QUOTES | ENT_HTML5, 'UTF-8');

        $data = null;
        if (preg_match('/^data:image\/[a-z0-9.+-]+;base64,(.*)$/is', $src, $data_match)) {
            $data = base64_decode(preg_replace('/\s+/', '', $data_match[1]), true);
        } elseif (str_contains(parse_url($src, PHP_URL_PATH) ?? '', 'document.send.php')) {
            parse_str(parse_url($src, PHP_URL_QUERY) ?? '', $query);
            $document = new Document();
            if (
                isset($query['docid'])
                && $document->getFromDB((int) $query['docid'])
                && $document->canViewFile()
                && !empty($document->fields['filepath'])
            ) {
                $file_path = GLPI_DOC_DIR . '/' . $document->fields['filepath'];
                $data = is_readable($file_path) ? file_get_contents($file_path) : false;
            } else {
                $data = false;
            }
        } else {
            return null;
        }

        // Drop unreadable or corrupted images instead of letting TCPDF fail
        if (
            !is_string($data)
            || ($img_info = @getimagesizefromstring($data)) === false
            || @imagecreatefromstring($data) === false
        ) {
            return '';
        }
        $actual_width  = $img_info[0];
        $actual_height = $img_info[1];

        // Extract width and height from the HTML img tag
        $html_width  = preg_match('/\bwidth=["\']?(\d+)/i', $img_tag, $w_match) ? (int) $w_match[1] : null;
        $html_height = preg_match('/\bheight=["\']?(\d+)/i', $img_tag, $h_match) ? (int) $h_match[1] : null;

        // Calculate display dimensions preserving aspect ratio
        $display_width  = $html_width ?: $actual_width;
        $display_height = $html_height ?: $actual_height;

        // If only one dimension is specified, calculate the other to preserve ratio
        if ($html_width && !$html_height) {
            $display_height = (int) ($html_width * $actual_height / $actual_width);
        } elseif ($html_height && !$html_width) {
            $display_width = (int) ($html_height * $actual_width / $actual_height);
        }

        // Apply maximum width constraint (200 pixels max)
        $max_width = 200;
        if ($display_width > $max_width) {
            $ratio          = $max_width / $display_width;
            $display_width  = $max_width;
            $display_height = (int) ($display_height * $ratio);
        }

        // "@" prefix: TCPDF data stream, no local file or remote URL access needed
        return '<img src="@' . base64_encode($data) . '" width="' . $display_width . '" height="' . $display_height . '">';
    }

    /**
     * Display space between row
     *
     * @param $nb     (default 1)
    **/
    public function displaySpace($nb = 1)
    {
        $this->pdf->Ln(4 * $nb);
    }

    /**
     * Clean table HTML for proper PDF rendering
     * Removes problematic attributes and styles that cause tables to overflow
     *
     * @param string $html Table HTML code
     * @return string Cleaned HTML
     */
    private function cleanTableHtml($html)
    {
        // Remove colgroup entirely (causes fixed widths)
        $html = preg_replace('/<colgroup\b[^>]*>.*?<\/colgroup>/is', '', $html);

        // Parse with DOMDocument rather than regexes: style/attribute values coming
        // from pasted web content can contain nested quotes (e.g. style="...url('...')..."),
        // which regex-based quote matching cannot handle reliably and ends up corrupting
        // the markup fed to TCPDF (causing crashes on malformed HTML).
        $dom = new DOMDocument();
        $libxml_previous_state = libxml_use_internal_errors(true);
        $dom->loadHTML(
            '<?xml encoding="utf-8" ?><div>' . $html . '</div>',
            LIBXML_HTML_NOIMPLIED | LIBXML_HTML_NODEFDTD,
        );
        libxml_use_internal_errors($libxml_previous_state);

        $wrapper = $dom->getElementsByTagName('div')->item(0);
        if ($wrapper === null) {
            // Fallback: parsing failed unexpectedly, keep original content rather than losing it
            return $html;
        }

        $xpath = new DOMXPath($dom);
        foreach (iterator_to_array($dom->getElementsByTagName('table')) as $table) {
            // Remove width/height (attributes and styles) on the table and its rows/cells
            foreach ($xpath->query('.//td | .//th | .//tr | .', $table) as $node) {
                if (!($node instanceof DOMElement)) {
                    continue;
                }

                $node->removeAttribute('width');
                $node->removeAttribute('height');

                $style = $this->removeStyleProperties($node->getAttribute('style'), ['width', 'height', 'table-layout']);
                if ($style === '') {
                    $node->removeAttribute('style');
                } else {
                    $node->setAttribute('style', $style);
                }
            }

            // Add border to table if missing (for visibility)
            if (!$table->hasAttribute('border') || (int) $table->getAttribute('border') < 1) {
                $table->setAttribute('border', '1');
            }

            // Force table to 100% width for PDF (do this LAST)
            $style = trim($table->getAttribute('style') . ';width:100%;', ';');
            $table->setAttribute('style', $style);
        }

        $output = '';
        foreach (iterator_to_array($wrapper->childNodes) as $child) {
            $output .= $dom->saveHTML($child);
        }

        return $output;
    }

    /**
     * Remove the given CSS properties from an inline style declaration.
     *
     * @param $style      string    inline style attribute content
     * @param $properties array     lowercase property names to strip
     *
     * @return string
     **/
    private function removeStyleProperties($style, array $properties)
    {
        if (trim($style) === '') {
            return '';
        }

        $kept = [];
        foreach (preg_split('/;(?![^(]*\))/', $style) as $declaration) {
            $declaration = trim($declaration);
            if ($declaration === '') {
                continue;
            }
            $property = strtolower(trim(explode(':', $declaration, 2)[0]));
            if (in_array($property, $properties, true)) {
                continue;
            }
            $kept[] = $declaration;
        }

        return implode('; ', $kept);
    }

    /**
     *
     * @param $image String  path of the image file
     * @param $dst_w Integer Width in Pixels
     * @param $dst_h Integer Height in Pixels
    **/
    public function addPngFromFile($image, $dst_w, $dst_h)
    {
        // Use absolute path for TCPDF
        $image_path = $image;
        if (!file_exists($image_path)) {
            return; // Skip if file doesn't exist
        }

        // Use TCPDF's Image() method which supports all formats
        $w = $this->pdf->pixelsToUnits($dst_w);
        $h = $this->pdf->pixelsToUnits($dst_h);

        if ($this->pdf->GetY() + $h - 20 > $this->height) {
            $this->pdf->AddPage();
        }

        // Image() handles JPEG, PNG, etc automatically
        $this->pdf->Image(
            $image_path,  // file or URL
            '',           // x
            '',           // y
            $w,           // width
            $h,           // height
            '',           // type (auto-detect)
            '',           // link
            'T',          // align
        );

        $this->pdf->SetY($this->pdf->GetY() + $h + 2);
    }
}
