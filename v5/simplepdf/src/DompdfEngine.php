<?php
namespace CodePug\SimplePDF;

/** Local PHP renderer. Template PHP/JS and remote/local document fetches are disabled. */
final class DompdfEngine implements PdfEngine
{
    private string $autoload;
    private string $tempRoot;
    private array $options;
    public function __construct(string $autoload, string $tempRoot, array $options = [])
    {
        $format = $options['format'] ?? 'A4';
        $orientation = $options['orientation'] ?? 'P';
        if (!in_array($format, ['A4','A5','Letter'], true) || !in_array($orientation, ['P','L'], true)) throw new \InvalidArgumentException('Invalid page settings.');
        $this->autoload = $autoload;
        $this->tempRoot = $tempRoot;
        $this->options = ['format'=>$format, 'orientation'=>$orientation, 'numbering'=>PageNumbers::validate($options['numbering'] ?? [])];
    }
    public function render(string $html, string $title): string
    {
        if (!is_file($this->autoload) || !extension_loaded('dom') || !extension_loaded('mbstring')) throw new \RuntimeException('PDF export requires bundled Dompdf, DOM and mbstring.');
        require_once $this->autoload;
        $directory = rtrim($this->tempRoot, '/\\') . '/codepug-pdf-' . bin2hex(random_bytes(16));
        if (!mkdir($directory, 0700)) throw new \RuntimeException('Cannot create a temporary PDF directory.');
        try {
            $options = new \Dompdf\Options();
            $options->set('isPhpEnabled', false);
            $options->set('isJavascriptEnabled', false);
            $options->set('isRemoteEnabled', false);
            $options->set('defaultFont', 'DejaVu Sans');
            $options->set('defaultMediaType', 'print');
            $options->set('tempDir', $directory);
            $options->set('fontDir', $directory);
            $options->set('fontCache', $directory);
            $options->set('chroot', [$directory]);
            $options->set('logOutputFile', '');
            // No file:// access from template markup, including uploaded SVG references.
            $options->setAllowedProtocols(['data://']);
            $pdf = new \Dompdf\Dompdf($options);
            $pdf->setPaper($this->options['format'], $this->options['orientation'] === 'L' ? 'landscape' : 'portrait');
            $numbered = strpos($html, '{PAGENO}') !== false || strpos($html, '{nbpg}') !== false;
            $numbering = $this->options['numbering'];
            $numbered = $numbering['mode']==='on' || ($numbering['mode']==='auto' && $numbered);
            $html = self::legacyMarkup($html);
            $pdf->loadHtml($html, 'UTF-8');
            $pdf->addInfo('Title', $title);
            $pdf->render();
            if ($numbered) {
                $pdf->getCanvas()->page_script(static function ($page, $pages, $canvas, $metrics) use ($numbering): void {
                    $font = $metrics->getFont('DejaVu Sans', 'normal');
                    $text = strtr($numbering['text'], ['{page}'=>(string)$page, '{pages}'=>(string)$pages]);
                    $width = $metrics->getTextWidth($text, $font, $numbering['size']);
                    $x = $numbering['align']==='center' ? ($canvas->get_width()-$width)/2 : ($numbering['align']==='right' ? $canvas->get_width()-36-$width : 36);
                    $offset = $numbering['offset']*72/25.4;
                    $y = $numbering['position']==='top' ? $offset : $canvas->get_height()-$offset-$numbering['size'];
                    $canvas->text(max(0,$x), $y, $text, $font, $numbering['size'], [0.35,0.35,0.35]);
                });
            }
            return $pdf->output();
        } finally {
            self::clean($directory);
        }
    }
    public static function legacyMarkup(string $html): string
    {
        // Render-time adaptation only: the saved legacy source is never rewritten.
        $html = preg_replace('~<pagebreak\b[^>]*\/?>~i', '<div style="page-break-before:always"></div>', $html);
        $html = preg_replace_callback('~<htmlpage(header|footer)\b[^>]*>(.*?)</htmlpage\1>~is', static function ($m) {
            $position = strtolower($m[1]) === 'header' ? 'top:-18mm' : 'bottom:-18mm';
            return '<div style="position:fixed;left:0;right:0;' . $position . '">' . $m[2] . '</div>';
        }, $html);
        $html = preg_replace('~<sethtmlpage(?:header|footer)\b[^>]*\/?>~i', '', $html);
        $html = preg_replace('~(?:Page\s*)?\{PAGENO\}(?:\s*(?:of|/)\s*\{nbpg\})?|\{nbpg\}~i', '', $html);
        $html = str_ireplace('dejavusans', 'DejaVu Sans', $html);
        return $html;
    }
    private static function clean(string $directory): void
    {
        foreach (new \DirectoryIterator($directory) as $entry) {
            if ($entry->isDot()) continue;
            if ($entry->isDir() && !$entry->isLink()) self::clean($entry->getPathname());
            else @unlink($entry->getPathname());
        }
        @rmdir($directory);
    }
}
