<?php
namespace CodePug\SimplePDF;
final class AdminConfig
{
    public static function categories(): array { $v = get_option('codepug_simplepdf_v5_categories', []); return is_array($v) ? $v : []; }
    public static function saveCategory(string $id, string $name): string
    {
        $name = trim($name);
        new FieldValues(['name'=>$name]);
        if ($name === '' || strlen($name) > 100) { throw new \InvalidArgumentException('Enter a category name of up to 100 bytes.'); }
        $items = self::categories();
        if ($id !== '' && !isset($items[$id])) { throw new \InvalidArgumentException('Category not found.'); }
        foreach ($items as $key=>$label) {
            if ($key !== $id && strtolower($label) === strtolower($name)) { throw new \InvalidArgumentException('Category already exists.'); }
        }
        if ($id === '' && count($items) >= 100) { throw new \InvalidArgumentException('Maximum 100 categories.'); }
        $id = $id === '' ? wp_generate_uuid4() : $id;
        $items[$id] = $name;
        update_option('codepug_simplepdf_v5_categories', $items, false);
        return $id;
    }
    public static function deleteCategory(string $id): void
    {
        $items = self::categories();
        if (!isset($items[$id])) { throw new \InvalidArgumentException('Category not found.'); }
        foreach (TemplateStore::all() as $key=>$item) {
            if (($item['category'] ?? '') === $id) {
                $template = TemplateStore::get($key);
                $template['category'] = '';
                TemplateStore::save($key, $template);
            }
        }
        unset($items[$id]);
        update_option('codepug_simplepdf_v5_categories', $items, false);
    }
    public static function validateSettings(array $values): array
    {
        $allowed = ['format'=>['A4','A5','Letter'], 'orientation'=>['P','L'], 'output'=>['download','inline']];
        if (array_diff(array_keys($values), array_keys($allowed))) { throw new \InvalidArgumentException('Unknown setting.'); }
        foreach ($allowed as $key=>$options) {
            if (!isset($values[$key]) || !in_array($values[$key], $options, true)) { throw new \InvalidArgumentException('Invalid PDF setting.'); }
        }
        return $values;
    }
    public static function settings(): array
    {
        return self::validateSettings(get_option('codepug_simplepdf_v5_settings', ['format'=>'A4','orientation'=>'P','output'=>'download']));
    }
    public static function saveSettings(array $values): void { update_option('codepug_simplepdf_v5_settings', self::validateSettings($values), false); }
    public static function categoriesPage(): void
    {
        if (!current_user_can('manage_options')) { return; }
        echo '<div class="wrap codepug-simplepdf"><h1>Categories</h1><p>Organise your PDF templates. Deleting a category keeps its templates.</p>';
        foreach (self::categories() as $id=>$name) {
            self::form('category');
            echo '<input type="hidden" name="category_id" value="' . esc_attr($id) . '"><input aria-label="Category name" name="category_name" value="' . esc_attr($name) . '" maxlength="100" required> <button class="button" name="operation" value="category_save">Rename</button> <button class="button" name="operation" value="category_delete">Delete category</button></form><br>';
        }
        echo '<h2>Add category</h2>';
        self::form('category');
        echo '<input aria-label="New category name" name="category_name" maxlength="100" required> <button class="button button-primary" name="operation" value="category_save">Add category</button></form></div>';
    }
    private static function form(string $section): void
    {
        echo '<form method="post" action="' . esc_url(admin_url('admin-post.php')) . '"><input type="hidden" name="action" value="codepug_simplepdf_template">';
        wp_nonce_field('codepug_simplepdf_template');
    }
    public static function settingsPage(): void
    {
        if (!current_user_can('manage_options')) { return; }
        $settings = self::settings();
        echo '<div class="wrap codepug-simplepdf"><h1>Settings</h1><p>Defaults for PDFs generated from your v5 templates.</p>';
        self::form('settings');
        foreach (['format'=>['A4'=>'A4','A5'=>'A5','Letter'=>'Letter'], 'orientation'=>['P'=>'Portrait','L'=>'Landscape'], 'output'=>['download'=>'Download','inline'=>'Open in browser']] as $key=>$options) {
            echo '<p><label for="cp-' . esc_attr($key) . '">' . esc_html(ucfirst($key)) . '</label><br><select id="cp-' . esc_attr($key) . '" name="settings[' . esc_attr($key) . ']">';
            foreach ($options as $value=>$label) { echo '<option value="' . esc_attr($value) . '" ' . selected($settings[$key],$value,false) . '>' . esc_html($label) . '</option>'; }
            echo '</select></p>';
        }
        echo '<button class="button button-primary" name="operation" value="settings_save">Save settings</button></form><p>Legacy button placement, page sources and migration are not yet available in v5. Existing 4.4 settings remain in the original plugin.</p></div>';
    }
}
