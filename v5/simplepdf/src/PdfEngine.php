<?php
namespace CodePug\SimplePDF;
interface PdfEngine
{
    /** Accept trusted, server-generated document HTML, never raw request HTML. */
    public function render(string $html, string $title): string;
}
