<?php
namespace CodePug\SimplePDF;
final class PreviewRequest
{
    /** Input must already be wp_unslash()'d. No database writes. */
    public static function document(array $input): array
    {
        if (!current_user_can('manage_options')) {
            throw new \RuntimeException('You do not have permission to export this preview.');
        }
        if (!isset($input['_wpnonce']) || !is_string($input['_wpnonce']) || !wp_verify_nonce($input['_wpnonce'], 'codepug_simplepdf_preview')) {
            throw new \RuntimeException('The preview request has expired. Reload the page.');
        }
        if (!isset($input['document']) || !is_array($input['document'])) {
            throw new \InvalidArgumentException('Missing document data.');
        }
        return ChecklistDocument::fromInput($input['document']);
    }
}
