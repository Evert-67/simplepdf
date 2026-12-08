<?php
namespace CodePug\SimplePDF;
final class MpdfEngine implements PdfEngine
{
    private string $autoload;
    private string $tempRoot;
    private array $options;

    public function __construct(string $autoload, string $tempRoot, array $options = [])
    {
        $format = $options['format'] ?? 'A4';
        $orientation = $options['orientation'] ?? 'P';
        if (!in_array($format, ['A4','A5','Letter'], true) || !in_array($orientation, ['P','L'], true)) { throw new \InvalidArgumentException('Invalid page settings.'); }
        $this->options = ['format'=>$format, 'orientation'=>$orientation];
        $this->autoload = $autoload;
        $this->tempRoot = $tempRoot;
    }

    public function render(string $html, string $title): string
    {
        if (!is_file($this->autoload) || !extension_loaded('mbstring') || !extension_loaded('gd')) {
            throw new \RuntimeException('PDF export requires bundled mPDF, mbstring and gd.');
        }
        require_once $this->autoload;
        $directory = rtrim($this->tempRoot, '/\\') . '/codepug-pdf-' . bin2hex(random_bytes(16));
        if (!mkdir($directory, 0700)) {
            throw new \RuntimeException('Cannot create a temporary PDF directory.');
        }
        try {
            $pdf = new \Mpdf\Mpdf(['tempDir'=>$directory] + $this->options);
            $pdf->SetTitle($title);
            $pdf->WriteHTML($html);
            return $pdf->Output('', 'S');
        } finally {
            self::removeTemporaryDirectory($directory);
        }
    }

    private static function removeTemporaryDirectory(string $directory): void
    {
        if (!is_dir($directory) || is_link($directory)) { return; }
        foreach (new \DirectoryIterator($directory) as $entry) {
            if ($entry->isDot()) { continue; }
            if ($entry->isDir() && !$entry->isLink()) {
                self::removeTemporaryDirectory($entry->getPathname());
            } else {
                @unlink($entry->getPathname());
            }
        }
        @rmdir($directory);
    }
}
