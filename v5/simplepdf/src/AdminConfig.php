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
        $id = isset($_GET['category_id']) && is_string($_GET['category_id']) ? wp_unslash($_GET['category_id']) : '';
        $view = isset($_GET['view']) && is_string($_GET['view']) ? $_GET['view'] : 'list';
        $items = self::categories();
        if ($view === 'edit' || $view === 'new') {
            if ($view === 'new') { $id = ''; }
            if ($view === 'edit' && !isset($items[$id])) { wp_die('Category not found.', '', ['response'=>404]); }
            echo '<p><a href="' . esc_url(admin_url('admin.php?page=codepug-simplepdf-categories')) . '">← All categories</a></p><h2>' . ($id === '' ? 'Add category' : 'Edit category') . '</h2>';
            self::form('category');
            echo '<input type="hidden" name="category_id" value="' . esc_attr($id) . '"><label for="cp-category-name">Name</label><p><input id="cp-category-name" name="category_name" value="' . esc_attr($items[$id] ?? '') . '" maxlength="100" required></p><button class="button button-primary" name="operation" value="category_save">Save category</button></form>';
            if ($id !== '') {
                echo '<details><summary>Delete category</summary><p>Templates remain available without this category.</p>';
                self::form('category');
                echo '<input type="hidden" name="category_id" value="' . esc_attr($id) . '"><button class="button" name="operation" value="category_delete">Delete category</button></form></details>';
            }
        } else {
            echo '<p><a class="page-title-action" href="' . esc_url(admin_url('admin.php?page=codepug-simplepdf-categories&view=new')) . '">Add category</a></p><table class="widefat striped"><thead><tr><th>Name</th><th>Templates</th></tr></thead><tbody>';
            $page = max(1, isset($_GET['paged']) && is_scalar($_GET['paged']) ? (int)$_GET['paged'] : 1);
            $pages = max(1,(int)ceil(count($items)/20)); $page = min($page,$pages);
            natcasesort($items);
            foreach (array_slice($items,($page-1)*20,20,true) as $key=>$name) {
                $count = count(array_filter(TemplateStore::all(), static fn($item)=>($item['category'] ?? '') === $key));
                echo '<tr><td><a href="' . esc_url(add_query_arg(['page'=>'codepug-simplepdf-categories','view'=>'edit','category_id'=>$key],admin_url('admin.php'))) . '">' . esc_html($name) . '</a></td><td>' . $count . '</td></tr>';
            }
            echo '</tbody></table><p>Page ' . $page . ' / ' . $pages . '</p>';
            for ($i=1;$i<=$pages;$i++) { echo '<a class="button" href="' . esc_url(add_query_arg(['page'=>'codepug-simplepdf-categories','paged'=>$i],admin_url('admin.php'))) . '">' . $i . '</a> '; }
        }
        echo '</div>';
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
