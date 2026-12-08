<?php
namespace CodePug\SimplePDF;

/** Separate v5 option; never changes legacy templates or settings. */
final class TemplateStore
{
    private const OPTION = 'codepug_simplepdf_v5_templates';
    public static function all(): array { $items = get_option(self::OPTION, []); return is_array($items) ? $items : []; }
    public static function get(string $id): array
    {
        $items = self::all();
        if (!isset($items[$id])) { throw new \InvalidArgumentException('Template not found.'); }
        $item = $items[$id];
        return DocumentTemplate::parse($item['title'], $item['definitions'], $item['body']);
    }
    public static function save(string $id, array $template): string
    {
        $items = self::all();
        if ($id === '') {
            if (count($items) >= 100) { throw new \InvalidArgumentException('The preview supports up to 100 templates.'); }
            $id = wp_generate_uuid4();
        } elseif (!isset($items[$id])) { throw new \InvalidArgumentException('Template not found.'); }
        $items[$id] = ['title'=>$template['title'], 'definitions'=>$template['definitions'], 'body'=>$template['body']];
        update_option(self::OPTION, $items, false);
        return $id;
    }
    public static function delete(string $id): void
    {
        $items = self::all();
        if (!isset($items[$id])) { throw new \InvalidArgumentException('Template not found.'); }
        unset($items[$id]);
        update_option(self::OPTION, $items, false);
    }
}
