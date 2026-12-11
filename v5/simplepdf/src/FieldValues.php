<?php
namespace CodePug\SimplePDF;

/** Validated plain-text values. No HTML, shortcode or PHP evaluation. */
final class FieldValues
{
    private array $values = [];

    public function __construct(array $input)
    {
        if (count($input) > 200) {
            throw new \InvalidArgumentException('A maximum of 200 fields is supported.');
        }
        $bytes = 0;
        foreach ($input as $name => $value) {
            if (!is_string($name) || !preg_match('/\A[a-zA-Z][a-zA-Z0-9_]{0,63}\z/', $name)) {
                throw new \InvalidArgumentException('Invalid field name.');
            }
            if (!is_string($value) && !is_int($value) && !is_bool($value) && $value !== null) {
                throw new \InvalidArgumentException('Fields must be strings, integers, booleans or null.');
            }
            $text = $value === null ? '' : (is_bool($value) ? ($value ? 'Yes' : 'No') : (string) $value);
            if (!preg_match('//u', $text) || preg_match('/[\x00-\x08\x0B\x0C\x0E-\x1F\x7F]/', $text)) {
                throw new \InvalidArgumentException('Field values must contain valid UTF-8 text.');
            }
            $bytes += strlen($text);
            if (strlen($text) > 20000 || $bytes > 200000) {
                throw new \InvalidArgumentException('Field values exceed the supported size.');
            }
            $this->values[$name] = $text;
        }
    }

    public function get(string $name): string
    {
        if (!array_key_exists($name, $this->values)) {
            throw new \InvalidArgumentException('Unknown form field: ' . $name);
        }
        return $this->values[$name];
    }
}
