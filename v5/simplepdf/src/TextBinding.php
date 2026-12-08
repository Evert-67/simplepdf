<?php
namespace CodePug\SimplePDF;

/** Binds a plain-text block, never an HTML document or attribute. */
final class TextBinding
{
    public static function render(string $text, FieldValues $fields): string
    {
        if (strlen($text) > 100000 || !preg_match('//u', $text)) {
            throw new \InvalidArgumentException('Invalid or oversized text block.');
        }
        $pattern = '/\{\{\s*form\.([a-zA-Z][a-zA-Z0-9_]{0,63})\s*\}\}/';
        $remaining = preg_replace($pattern, '', $text);
        if (strpos($remaining, '{{') !== false || strpos($remaining, '}}') !== false) {
            throw new \InvalidArgumentException('Unsupported placeholder in text block.');
        }
        // Single pass: inserted values cannot introduce new template expressions.
        return preg_replace_callback($pattern, static function (array $match) use ($fields): string {
            return $fields->get($match[1]);
        }, $text);
    }

    public static function html(string $text, FieldValues $fields): string
    {
        // Escape the entire text block, including static text and inserted values.
        return htmlspecialchars(self::render($text, $fields), ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
    }
}
