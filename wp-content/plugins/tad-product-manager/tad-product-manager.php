<?php
/**
 * Plugin Name: TAD Product Manager
 * Description: Đăng và quản lý sản phẩm kèm thông số kỹ thuật, ưu điểm, video YouTube và bộ ảnh thư viện Media (tối đa 6 ảnh), hỗ trợ hiển thị độc lập trên mọi giao diện WordPress.
 * Version: 1.0.0
 * Author: CTCP TMDV & XNK Tân Ánh Dương
 * Requires at least: 6.0
 * Requires PHP: 8.0
 * Text Domain: tad-product-manager
 */

if (!defined('ABSPATH')) {
    exit;
}

define('TAD_PM_VERSION', '1.0.0');
define('TAD_PM_DIR', plugin_dir_path(__FILE__));
define('TAD_PM_URL', plugin_dir_url(__FILE__));

/* =========================================================================
 * 1. Register Custom Post Type & Taxonomy
 * ========================================================================= */
function tad_pm_register_types(): void
{
    if (!taxonomy_exists('tad_product_cat')) {
        register_taxonomy('tad_product_cat', ['tad_product'], [
            'labels' => [
                'name'          => 'Danh mục sản phẩm',
                'singular_name' => 'Danh mục',
                'add_new_item'  => 'Thêm danh mục mới',
                'edit_item'     => 'Sửa danh mục',
            ],
            'public'            => true,
            'hierarchical'      => true,
            'show_admin_column' => true,
            'show_in_rest'      => true,
            'rewrite'           => ['slug' => 'danh-muc-san-pham'],
        ]);
    }

    if (!post_type_exists('tad_product')) {
        register_post_type('tad_product', [
            'labels' => [
                'name'          => 'Sản phẩm',
                'singular_name' => 'Sản phẩm',
                'add_new'       => 'Thêm sản phẩm',
                'add_new_item'  => 'Thêm sản phẩm mới',
                'edit_item'     => 'Sửa sản phẩm',
                'new_item'      => 'Sản phẩm mới',
                'view_item'     => 'Xem sản phẩm',
                'search_items'  => 'Tìm sản phẩm',
                'not_found'     => 'Chưa có sản phẩm nào.',
                'menu_name'     => 'Sản phẩm TAD',
            ],
            'public'        => true,
            'menu_position' => 5,
            'menu_icon'     => 'dashicons-products',
            'has_archive'   => true,
            'rewrite'       => ['slug' => 'san-pham'],
            'supports'      => ['title', 'editor', 'excerpt', 'thumbnail', 'page-attributes'],
            'show_in_rest'  => true,
        ]);
    }
}
add_action('init', 'tad_pm_register_types', 15);

function tad_pm_activate(): void
{
    tad_pm_register_types();
    flush_rewrite_rules();
}
register_activation_hook(__FILE__, 'tad_pm_activate');

function tad_pm_deactivate(): void
{
    flush_rewrite_rules();
}
register_deactivation_hook(__FILE__, 'tad_pm_deactivate');

/* =========================================================================
 * 2. Helper Functions (Compatible with tad-charcoal meta keys)
 * ========================================================================= */
function tad_pm_youtube_embed_id(string $url): ?string
{
    $url = trim($url);
    if ($url === '') {
        return null;
    }
    if (preg_match('~(?:youtube\.com/(?:watch\?v=|embed/|shorts/)|youtu\.be/)([A-Za-z0-9_-]{11})~', $url, $m)) {
        return $m[1];
    }
    return null;
}

function tad_pm_get_youtube_ids(int $post_id): array
{
    $raw   = (string) get_post_meta($post_id, '_tad_youtube_urls', true);
    $lines = array_filter(array_map('trim', preg_split('/\r\n|\r|\n/', $raw)));
    $ids   = [];
    foreach ($lines as $line) {
        $vid = tad_pm_youtube_embed_id($line);
        if ($vid && !in_array($vid, $ids, true)) {
            $ids[] = $vid;
        }
    }
    return $ids;
}

function tad_pm_get_product_data(int $post_id): array
{
    $post = get_post($post_id);
    if (!$post instanceof WP_Post) {
        return [];
    }

    $terms      = get_the_terms($post_id, 'tad_product_cat');
    $categories = [];
    if (!is_wp_error($terms) && !empty($terms)) {
        foreach ($terms as $term) {
            $categories[] = [
                'id'   => (int) $term->term_id,
                'slug' => (string) $term->slug,
                'name' => html_entity_decode((string) $term->name, ENT_QUOTES | ENT_HTML5, 'UTF-8'),
                'url'  => get_term_link($term),
            ];
        }
    }

    $gallery     = [];
    $raw_gallery = get_post_meta($post_id, '_tad_gallery', true);
    if (is_array($raw_gallery)) {
        foreach ($raw_gallery as $idx => $item) {
            $att_id = !empty($item['id']) ? (int) $item['id'] : 0;
            $src    = $att_id > 0 ? wp_get_attachment_image_url($att_id, 'large') : ($item['url'] ?? '');
            if ($src) {
                $gallery[] = [
                    'id'    => $att_id,
                    'src'   => set_url_scheme((string) $src, is_ssl() ? 'https' : 'http'),
                    'label' => !empty($item['label'])
                        ? html_entity_decode((string) $item['label'], ENT_QUOTES | ENT_HTML5, 'UTF-8')
                        : ('Góc nhìn ' . ($idx + 1)),
                ];
            }
        }
    }

    $thumb = get_the_post_thumbnail_url($post_id, 'large');
    if ($thumb) {
        $thumb   = set_url_scheme((string) $thumb, is_ssl() ? 'https' : 'http');
        $already = array_filter($gallery, static fn (array $g): bool => $g['src'] === $thumb);
        if (empty($already)) {
            array_unshift($gallery, [
                'id'    => (int) get_post_thumbnail_id($post_id),
                'src'   => $thumb,
                'label' => 'Tổng thể',
            ]);
        }
    }

    $specs = [];
    for ($s = 1; $s <= 3; $s++) {
        $val = trim((string) get_post_meta($post_id, "_tad_spec_{$s}", true));
        $lbl = trim((string) get_post_meta($post_id, "_tad_spec_{$s}_label", true));
        if ($val !== '') {
            $specs[] = [
                'label' => $lbl !== '' ? $lbl : "Thông số {$s}",
                'value' => $val,
            ];
        }
    }

    $tags_raw = (string) get_post_meta($post_id, '_tad_tags', true);
    $tags     = array_values(array_filter(array_map('trim', explode(',', $tags_raw))));

    $feat_raw = (string) get_post_meta($post_id, '_tad_features', true);
    $features = array_values(array_filter(array_map('trim', preg_split('/\r\n|\r|\n/', $feat_raw))));

    $price_val  = trim((string) get_post_meta($post_id, '_tad_price_display', true)) ?: 'Liên hệ';
    $price_unit = trim((string) get_post_meta($post_id, '_tad_price_unit', true)) ?: 'báo giá';
    $location   = trim((string) get_post_meta($post_id, '_tad_location', true)) ?: 'Hà Nội · Giao toàn quốc';
    $btn_text   = trim((string) get_post_meta($post_id, '_tad_button_text', true)) ?: 'Xem chi tiết sản phẩm';

    return [
        'id'          => $post_id,
        'title'       => html_entity_decode($post->post_title, ENT_QUOTES | ENT_HTML5, 'UTF-8'),
        'permalink'   => get_permalink($post_id),
        'price'       => $price_val,
        'unit'        => $price_unit,
        'location'    => $location,
        'button_text' => $btn_text,
        'specs'       => $specs,
        'tags'        => $tags,
        'features'    => $features,
        'gallery'     => $gallery,
        'youtube_ids' => tad_pm_get_youtube_ids($post_id),
        'categories'  => $categories,
    ];
}

/* =========================================================================
 * 3. Admin Meta Box & Save Handler (Yields if tad-charcoal already renders it)
 * ========================================================================= */
if (!function_exists('tad_render_product_meta_box')) {
    add_action('admin_enqueue_scripts', function (string $hook): void {
        if (!in_array($hook, ['post.php', 'post-new.php'], true)) {
            return;
        }
        $screen = get_current_screen();
        if (!$screen || $screen->post_type !== 'tad_product') {
            return;
        }
        wp_enqueue_media();
        wp_enqueue_script(
            'tad-pm-admin-gallery',
            TAD_PM_URL . 'assets/js/admin-gallery.js',
            ['jquery'],
            TAD_PM_VERSION,
            true
        );
    });

    add_action('add_meta_boxes', function (): void {
        add_meta_box(
            'tad_product_specs',
            'Thông số sản phẩm & Bộ ảnh 3 góc nhìn',
            'tad_pm_render_product_meta_box',
            'tad_product',
            'normal',
            'high'
        );
    });

    function tad_pm_render_product_meta_box(WP_Post $post): void
    {
        wp_nonce_field('tad_save_product_meta', 'tad_product_nonce');

        $price_val    = get_post_meta($post->ID, '_tad_price_display', true);
        $price_unit   = get_post_meta($post->ID, '_tad_price_unit', true);
        $spec1_lbl    = get_post_meta($post->ID, '_tad_spec_1_label', true) ?: 'Quy cách';
        $spec1_val    = get_post_meta($post->ID, '_tad_spec_1', true);
        $spec2_lbl    = get_post_meta($post->ID, '_tad_spec_2_label', true) ?: 'Chất liệu';
        $spec2_val    = get_post_meta($post->ID, '_tad_spec_2', true);
        $spec3_lbl    = get_post_meta($post->ID, '_tad_spec_3_label', true) ?: 'Xuất xứ';
        $spec3_val    = get_post_meta($post->ID, '_tad_spec_3', true);
        $location     = get_post_meta($post->ID, '_tad_location', true) ?: 'Hà Nội · Giao toàn quốc';
        $tags         = get_post_meta($post->ID, '_tad_tags', true);
        $features     = get_post_meta($post->ID, '_tad_features', true);
        $youtube_urls = get_post_meta($post->ID, '_tad_youtube_urls', true);
        $button_text  = get_post_meta($post->ID, '_tad_button_text', true) ?: 'Xem chi tiết sản phẩm';
        $gallery      = get_post_meta($post->ID, '_tad_gallery', true);
        if (!is_array($gallery)) {
            $gallery = [];
        }
        ?>
        <style>
          .tad-meta-grid{display:grid;grid-template-columns:repeat(auto-fit,minmax(220px,1fr));gap:12px;margin-bottom:14px}
          .tad-meta-field label{display:block;font-weight:600;margin-bottom:4px;font-size:12.5px}
          .tad-meta-field input,.tad-meta-field textarea{width:100%}
          .tad-gallery-list{display:grid;grid-template-columns:repeat(auto-fill,minmax(170px,1fr));gap:12px;margin:10px 0}
          .tad-gallery-item{border:1px solid #dcdcde;border-radius:8px;padding:8px;background:#f9fafb;position:relative}
          .tad-gallery-item img{width:100%;height:105px;object-fit:cover;border-radius:6px;margin-bottom:6px;display:block}
          .tad-gallery-remove{position:absolute;top:4px;right:4px;background:#dc2626;color:#fff;border:0;border-radius:50%;width:22px;height:22px;cursor:pointer;font-weight:700;line-height:20px}
        </style>

        <div class="tad-meta-grid">
          <div class="tad-meta-field">
            <label for="tad_price_display">Giá tham khảo / Nhãn vòng tròn (vd: Liên hệ, 180k, 2,5)</label>
            <input id="tad_price_display" name="tad_price_display" value="<?php echo esc_attr((string) $price_val); ?>" placeholder="Liên hệ">
          </div>
          <div class="tad-meta-field">
            <label for="tad_price_unit">Đơn vị hiển thị (vd: báo giá, đ/cái, đ/kg, triệu)</label>
            <input id="tad_price_unit" name="tad_price_unit" value="<?php echo esc_attr((string) $price_unit); ?>" placeholder="báo giá">
          </div>
          <div class="tad-meta-field">
            <label for="tad_location">Kho hàng / Khu vực cung cấp</label>
            <input id="tad_location" name="tad_location" value="<?php echo esc_attr((string) $location); ?>" placeholder="Hà Nội · Giao toàn quốc">
          </div>
          <div class="tad-meta-field">
            <label for="tad_button_text">Chữ trên nút xem chi tiết</label>
            <input id="tad_button_text" name="tad_button_text" value="<?php echo esc_attr((string) $button_text); ?>" placeholder="Xem chi tiết sản phẩm">
          </div>
        </div>

        <div class="tad-meta-grid">
          <div class="tad-meta-field">
            <label>Thông số 1 — Tên &amp; Giá trị</label>
            <input name="tad_spec_1_label" value="<?php echo esc_attr((string) $spec1_lbl); ?>" placeholder="Quy cách" style="margin-bottom:4px">
            <input name="tad_spec_1" value="<?php echo esc_attr((string) $spec1_val); ?>" placeholder="VD: Bao 25 kg / 62×42 cm">
          </div>
          <div class="tad-meta-field">
            <label>Thông số 2 — Tên &amp; Giá trị</label>
            <input name="tad_spec_2_label" value="<?php echo esc_attr((string) $spec2_lbl); ?>" placeholder="Chất liệu / Chỉ số" style="margin-bottom:4px">
            <input name="tad_spec_2" value="<?php echo esc_attr((string) $spec2_val); ?>" placeholder="VD: Than tre 100% / Iodine 900">
          </div>
          <div class="tad-meta-field">
            <label>Thông số 3 — Tên &amp; Giá trị</label>
            <input name="tad_spec_3_label" value="<?php echo esc_attr((string) $spec3_lbl); ?>" placeholder="Xuất xứ / Bảo hành" style="margin-bottom:4px">
            <input name="tad_spec_3" value="<?php echo esc_attr((string) $spec3_val); ?>" placeholder="VD: Việt Nam / Sẵn kho">
          </div>
        </div>

        <div class="tad-meta-grid">
          <div class="tad-meta-field">
            <label for="tad_tags">Thẻ nổi bật ngắn (phân cách bằng dấu phẩy)</label>
            <input id="tad_tags" name="tad_tags" value="<?php echo esc_attr((string) $tags); ?>" placeholder="Khử mùi tự nhiên, Hút ẩm 67%, An toàn sức khỏe">
          </div>
        </div>

        <div class="tad-meta-field" style="margin-bottom:16px">
          <label for="tad_features">Điểm nổi bật &amp; Ưu điểm (mỗi dòng 1 ý — hiển thị trong popup chi tiết)</label>
          <textarea id="tad_features" name="tad_features" rows="4" placeholder="100% nguyên liệu tự nhiên không hóa chất&#10;Hấp phụ mùi hôi, tạp chất hiệu quả cao&#10;Giao hàng toàn quốc, có báo giá đại lý"><?php echo esc_textarea((string) $features); ?></textarea>
        </div>

        <div class="tad-meta-field" style="margin-bottom:16px">
          <label for="tad_youtube_urls">Link Video YouTube sản phẩm (tùy chọn — mỗi dòng 1 link, vd: https://youtu.be/... hoặc https://www.youtube.com/watch?v=...)</label>
          <textarea id="tad_youtube_urls" name="tad_youtube_urls" rows="2" placeholder="Dán link YouTube vào đây sau khi tải clip lên YouTube..."><?php echo esc_textarea((string) $youtube_urls); ?></textarea>
        </div>

        <hr>
        <p><strong>Bộ ảnh sản phẩm (khuyên chọn 3–6 ảnh cho vòng xoay 3 góc nhìn ở đầu trang):</strong><br>
        <span class="description">Ảnh đầu tiên (hoặc Ảnh đại diện bên phải) làm ảnh bìa. 3 ảnh đầu tiên hiển thị trên 3 góc vòng xoay hero.</span></p>

        <div id="tad-gallery-list" class="tad-gallery-list">
          <?php foreach ($gallery as $idx => $item):
              $img_url = !empty($item['id']) ? wp_get_attachment_image_url((int) $item['id'], 'medium') : ($item['url'] ?? '');
              if (!$img_url) {
                  continue;
              }
              $lbl = $item['label'] ?? ('Góc nhìn ' . ($idx + 1));
          ?>
            <div class="tad-gallery-item">
              <button type="button" class="tad-gallery-remove" title="Xóa ảnh">×</button>
              <img src="<?php echo esc_url($img_url); ?>" alt="">
              <input type="hidden" name="tad_gallery_id[]" value="<?php echo esc_attr((string) ($item['id'] ?? 0)); ?>">
              <input type="hidden" name="tad_gallery_url[]" value="<?php echo esc_attr((string) ($item['url'] ?? '')); ?>">
              <input type="text" name="tad_gallery_label[]" value="<?php echo esc_attr((string) $lbl); ?>" placeholder="Nhãn góc nhìn (vd: Cận cảnh)" style="width:100%">
            </div>
          <?php endforeach; ?>
        </div>
        <p>
          <button type="button" class="button button-secondary" id="tad-add-gallery-btn">+ Chọn thêm ảnh từ Thư viện Media</button>
        </p>
        <?php
    }

    add_action('save_post_tad_product', function (int $post_id): void {
        if (!isset($_POST['tad_product_nonce']) || !wp_verify_nonce(sanitize_text_field(wp_unslash($_POST['tad_product_nonce'])), 'tad_save_product_meta')) {
            return;
        }
        if (defined('DOING_AUTOSAVE') && DOING_AUTOSAVE) {
            return;
        }
        if (wp_is_post_revision($post_id)) {
            return;
        }
        if (!current_user_can('edit_post', $post_id)) {
            return;
        }

        $fields = [
            'tad_price_display' => '_tad_price_display',
            'tad_price_unit'    => '_tad_price_unit',
            'tad_spec_1_label'  => '_tad_spec_1_label',
            'tad_spec_1'        => '_tad_spec_1',
            'tad_spec_2_label'  => '_tad_spec_2_label',
            'tad_spec_2'        => '_tad_spec_2',
            'tad_spec_3_label'  => '_tad_spec_3_label',
            'tad_spec_3'        => '_tad_spec_3',
            'tad_location'      => '_tad_location',
            'tad_tags'          => '_tad_tags',
            'tad_button_text'   => '_tad_button_text',
        ];
        foreach ($fields as $input => $meta) {
            if (isset($_POST[$input])) {
                update_post_meta($post_id, $meta, sanitize_text_field(wp_unslash($_POST[$input])));
            }
        }
        if (isset($_POST['tad_features'])) {
            update_post_meta($post_id, '_tad_features', sanitize_textarea_field(wp_unslash($_POST['tad_features'])));
        }
        if (isset($_POST['tad_youtube_urls'])) {
            update_post_meta($post_id, '_tad_youtube_urls', sanitize_textarea_field(wp_unslash($_POST['tad_youtube_urls'])));
        }

        $ids           = isset($_POST['tad_gallery_id']) && is_array($_POST['tad_gallery_id']) ? $_POST['tad_gallery_id'] : [];
        $urls          = isset($_POST['tad_gallery_url']) && is_array($_POST['tad_gallery_url']) ? $_POST['tad_gallery_url'] : [];
        $labels        = isset($_POST['tad_gallery_label']) && is_array($_POST['tad_gallery_label']) ? $_POST['tad_gallery_label'] : [];
        $clean_gallery = [];
        $count         = max(count($ids), count($urls));
        for ($i = 0; $i < min($count, 6); $i++) {
            $att_id  = isset($ids[$i]) ? absint($ids[$i]) : 0;
            $raw_url = isset($urls[$i]) ? esc_url_raw(wp_unslash($urls[$i])) : '';
            if ($att_id === 0 && $raw_url === '') {
                continue;
            }
            $lbl = isset($labels[$i]) ? sanitize_text_field(wp_unslash($labels[$i])) : '';
            $clean_gallery[] = [
                'id'    => $att_id,
                'url'   => $raw_url,
                'label' => $lbl !== '' ? $lbl : ('Góc nhìn ' . (count($clean_gallery) + 1)),
            ];
        }
        update_post_meta($post_id, '_tad_gallery', $clean_gallery);
    });
}

/* =========================================================================
 * 4. Admin List Table Columns for Sản phẩm TAD
 * ========================================================================= */
add_filter('manage_tad_product_posts_columns', function (array $cols): array {
    $new = [];
    foreach ($cols as $key => $label) {
        if ($key === 'title') {
            $new['tad_thumb'] = 'Ảnh';
        }
        $new[$key] = $label;
        if ($key === 'title') {
            $new['tad_price']         = 'Giá tham khảo';
            $new['tad_gallery_count'] = 'Bộ ảnh';
        }
    }
    return $new;
});

add_action('manage_tad_product_posts_custom_column', function (string $col, int $post_id): void {
    if ($col === 'tad_thumb') {
        $thumb = get_the_post_thumbnail_url($post_id, 'thumbnail');
        if (!$thumb) {
            $gal = get_post_meta($post_id, '_tad_gallery', true);
            if (is_array($gal) && !empty($gal[0])) {
                $thumb = !empty($gal[0]['id']) ? wp_get_attachment_image_url((int) $gal[0]['id'], 'thumbnail') : ($gal[0]['url'] ?? '');
            }
        }
        if ($thumb) {
            echo '<img src="' . esc_url($thumb) . '" alt="" style="width:46px;height:46px;object-fit:cover;border-radius:6px;display:block">';
        } else {
            echo '—';
        }
    } elseif ($col === 'tad_price') {
        $price = trim((string) get_post_meta($post_id, '_tad_price_display', true));
        $unit  = trim((string) get_post_meta($post_id, '_tad_price_unit', true));
        if ($price === '' && $unit === '') {
            echo 'Liên hệ';
        } else {
            echo '<strong>' . esc_html($price ?: 'Liên hệ') . '</strong>';
            if ($unit !== '') {
                echo ' <small style="color:#64748b">(' . esc_html($unit) . ')</small>';
            }
        }
    } elseif ($col === 'tad_gallery_count') {
        $gal   = get_post_meta($post_id, '_tad_gallery', true);
        $count = is_array($gal) ? count($gal) : 0;
        echo $count > 0 ? esc_html($count . ' ảnh') : '—';
    }
}, 10, 2);

/* =========================================================================
 * 5. Frontend Assets & Standalone Rendering (When tad-charcoal is inactive)
 * ========================================================================= */
function tad_pm_enqueue_frontend_assets(): void
{
    wp_enqueue_style(
        'tad-pm-frontend',
        TAD_PM_URL . 'assets/css/frontend.css',
        [],
        TAD_PM_VERSION
    );
    wp_enqueue_script(
        'tad-pm-frontend',
        TAD_PM_URL . 'assets/js/frontend.js',
        [],
        TAD_PM_VERSION,
        true
    );
}

add_action('wp_enqueue_scripts', function (): void {
    if (function_exists('tad_get_products_for_frontend') || function_exists('tad_salad_setup')) {
        return;
    }
    if (is_singular('tad_product') || is_post_type_archive('tad_product') || is_tax('tad_product_cat')) {
        tad_pm_enqueue_frontend_assets();
    }
});

add_filter('the_content', function (string $content): string {
    if (function_exists('tad_get_products_for_frontend') || function_exists('tad_salad_setup')) {
        return $content;
    }
    if (!is_singular('tad_product') || !is_main_query() || !in_the_loop()) {
        return $content;
    }

    $post_id = get_the_ID();
    if (!$post_id || !apply_filters('tad_pm_auto_render_single', true, $post_id)) {
        return $content;
    }

    tad_pm_enqueue_frontend_assets();
    $data = tad_pm_get_product_data($post_id);
    if (empty($data)) {
        return $content;
    }

    ob_start();
    ?>
    <div class="tad-pm-single">
      <?php if (!empty($data['gallery'])): ?>
        <div class="tad-pm-gallery">
          <div class="tad-pm-stage">
            <img class="tad-pm-main-img" src="<?php echo esc_url($data['gallery'][0]['src']); ?>" alt="<?php echo esc_attr($data['title']); ?>">
            <span class="tad-pm-caption"><?php echo esc_html($data['gallery'][0]['label']); ?></span>
          </div>
          <?php if (count($data['gallery']) > 1): ?>
            <div class="tad-pm-thumbs" role="tablist" aria-label="Chọn ảnh sản phẩm">
              <?php foreach ($data['gallery'] as $idx => $g): ?>
                <button type="button" class="tad-pm-thumb<?php echo $idx === 0 ? ' is-active' : ''; ?>" data-src="<?php echo esc_url($g['src']); ?>" data-label="<?php echo esc_attr($g['label']); ?>">
                  <img src="<?php echo esc_url($g['src']); ?>" alt="<?php echo esc_attr($g['label']); ?>" loading="lazy">
                </button>
              <?php endforeach; ?>
            </div>
          <?php endif; ?>
        </div>
      <?php endif; ?>

      <div class="tad-pm-summary">
        <div class="tad-pm-price-bar">
          <div>
            <span class="tad-pm-price-label">Giá tham khảo</span>
            <strong class="tad-pm-price-val"><?php echo esc_html($data['price']); ?></strong>
            <?php if ($data['unit'] !== ''): ?>
              <span class="tad-pm-price-unit">/ <?php echo esc_html($data['unit']); ?></span>
            <?php endif; ?>
          </div>
          <div class="tad-pm-location">📍 <?php echo esc_html($data['location']); ?></div>
        </div>

        <?php if (!empty($data['specs'])): ?>
          <div class="tad-pm-specs">
            <?php foreach ($data['specs'] as $sp): ?>
              <div class="tad-pm-spec-card">
                <span><?php echo esc_html($sp['label']); ?></span>
                <strong><?php echo esc_html($sp['value']); ?></strong>
              </div>
            <?php endforeach; ?>
          </div>
        <?php endif; ?>

        <?php if (!empty($data['tags'])): ?>
          <div class="tad-pm-tags">
            <?php foreach ($data['tags'] as $tag): ?>
              <span class="tad-pm-tag"><?php echo esc_html($tag); ?></span>
            <?php endforeach; ?>
          </div>
        <?php endif; ?>

        <?php if (!empty($data['features'])): ?>
          <div class="tad-pm-features">
            <h3>Điểm nổi bật &amp; Ưu điểm</h3>
            <ul>
              <?php foreach ($data['features'] as $ft): ?>
                <li><?php echo esc_html($ft); ?></li>
              <?php endforeach; ?>
            </ul>
          </div>
        <?php endif; ?>
      </div>
    </div>
    <?php
    $before = ob_get_clean();

    $after = '';
    if (!empty($data['youtube_ids'])) {
        ob_start();
        ?>
        <section class="tad-pm-videos">
          <h2>Video thực tế sản phẩm</h2>
          <div class="tad-pm-video-grid">
            <?php foreach ($data['youtube_ids'] as $vid): ?>
              <div class="tad-pm-video-frame">
                <iframe src="https://www.youtube-nocookie.com/embed/<?php echo esc_attr($vid); ?>" title="Video <?php echo esc_attr($data['title']); ?>" loading="lazy" allow="accelerometer; autoplay; clipboard-write; encrypted-media; gyroscope; picture-in-picture" allowfullscreen></iframe>
              </div>
            <?php endforeach; ?>
          </div>
        </section>
        <?php
        $after = ob_get_clean();
    }

    return $before . $content . $after;
});

/* =========================================================================
 * 6. Shortcode [tad_products] (Works on any theme)
 * ========================================================================= */
add_shortcode('tad_products', function ($atts): string {
    $atts = shortcode_atts([
        'limit'    => '12',
        'category' => '',
        'columns'  => '3',
        'orderby'  => 'menu_order',
        'order'    => 'ASC',
    ], $atts, 'tad_products');

    tad_pm_enqueue_frontend_assets();

    $limit   = max(1, min(60, (int) $atts['limit']));
    $columns = max(1, min(4, (int) $atts['columns']));
    $allowed_orderby = ['menu_order', 'date', 'title'];
    $orderby = in_array($atts['orderby'], $allowed_orderby, true) ? $atts['orderby'] : 'menu_order';
    $order   = strtoupper((string) $atts['order']) === 'DESC' ? 'DESC' : 'ASC';

    $query_args = [
        'post_type'      => 'tad_product',
        'post_status'    => 'publish',
        'posts_per_page' => $limit,
        'orderby'        => $orderby === 'menu_order' ? ['menu_order' => $order, 'date' => 'DESC'] : $orderby,
        'order'          => $order,
    ];

    $cat_slug = sanitize_title((string) $atts['category']);
    if ($cat_slug !== '') {
        $query_args['tax_query'] = [[
            'taxonomy' => 'tad_product_cat',
            'field'    => 'slug',
            'terms'    => $cat_slug,
        ]];
    }

    $q = new WP_Query($query_args);
    if (!$q->have_posts()) {
        return '<p class="tad-pm-empty">Chưa có sản phẩm nào.</p>';
    }

    ob_start();
    ?>
    <div class="tad-pm-grid tad-pm-cols-<?php echo esc_attr((string) $columns); ?>">
      <?php while ($q->have_posts()): $q->the_post();
          $pid  = get_the_ID();
          $data = tad_pm_get_product_data($pid);
          $img  = !empty($data['gallery'][0]['src']) ? $data['gallery'][0]['src'] : '';
          $cat  = !empty($data['categories'][0]['name']) ? $data['categories'][0]['name'] : 'Sản phẩm';
          $desc = has_excerpt() ? get_the_excerpt() : wp_trim_words(wp_strip_all_tags(get_the_content()), 22, '…');
      ?>
        <article class="tad-pm-card">
          <?php if ($img): ?>
            <a class="tad-pm-card-thumb" href="<?php echo esc_url($data['permalink']); ?>">
              <img src="<?php echo esc_url($img); ?>" alt="<?php echo esc_attr($data['title']); ?>" loading="lazy">
            </a>
          <?php endif; ?>
          <div class="tad-pm-card-body">
            <span class="tad-pm-card-cat"><?php echo esc_html($cat); ?></span>
            <h3 class="tad-pm-card-title">
              <a href="<?php echo esc_url($data['permalink']); ?>"><?php echo esc_html($data['title']); ?></a>
            </h3>
            <div class="tad-pm-card-price">
              <strong><?php echo esc_html($data['price']); ?></strong>
              <?php if ($data['unit'] !== ''): ?>
                <span>/ <?php echo esc_html($data['unit']); ?></span>
              <?php endif; ?>
            </div>
            <?php if ($desc !== ''): ?>
              <p class="tad-pm-card-desc"><?php echo esc_html($desc); ?></p>
            <?php endif; ?>
            <a class="tad-pm-card-btn" href="<?php echo esc_url($data['permalink']); ?>">
              <?php echo esc_html($data['button_text']); ?> ↗
            </a>
          </div>
        </article>
      <?php endwhile; wp_reset_postdata(); ?>
    </div>
    <?php
    return (string) ob_get_clean();
});
