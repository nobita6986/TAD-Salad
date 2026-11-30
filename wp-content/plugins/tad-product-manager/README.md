# TAD Product Manager

Plugin WordPress độc lập tách từ module đăng sản phẩm của theme `tad-charcoal` (CTCP TMDV & XNK Tân Ánh Dương).

## Cài đặt qua WP Admin
1. Vào **WP Admin → Plugin → Cài mới → Tải plugin lên** (`Plugins → Add New → Upload Plugin`).
2. Chọn file `tad-product-manager.zip` → nhấn **Cài đặt ngay** → **Kích hoạt**.
3. Sau khi kích hoạt, menu **Sản phẩm TAD** (`tad_product`) và **Danh mục sản phẩm** (`tad_product_cat`) sẽ tự động hiển thị (tương thích 100% dữ liệu nếu cài trên site đang chạy theme `tad-charcoal` hoặc chuyển sang theme khác).

## Tương thích dữ liệu (`post_type` & `post_meta`)
- **Post Type**: `tad_product` (slug `/san-pham`)
- **Taxonomy**: `tad_product_cat` (slug `/danh-muc-san-pham`)
- **Meta keys**:
  - `_tad_price_display`, `_tad_price_unit`
  - `_tad_location`, `_tad_button_text`
  - `_tad_spec_1_label`, `_tad_spec_1`, `_tad_spec_2_label`, `_tad_spec_2`, `_tad_spec_3_label`, `_tad_spec_3`
  - `_tad_tags`, `_tad_features`, `_tad_youtube_urls`
  - `_tad_gallery` (mảng tối đa 6 ảnh gồm `id`, `url`, `label`)

## Shortcode hiển thị danh sách sản phẩm
Dùng trên bất kỳ trang hoặc bài viết nào (hữu ích khi chạy trên theme khác `tad-charcoal`):

```text
[tad_products]
[tad_products limit="9" columns="3" category="than-hoat-tinh-tre-khu-mui" orderby="menu_order" order="ASC"]
```

- `limit`: Số sản phẩm hiển thị (`1`–`60`, mặc định `12`).
- `category`: Slug của danh mục `tad_product_cat` (tùy chọn).
- `columns`: Số cột (`1`–`4`, mặc định `3`).
- `orderby`: `menu_order`, `date`, hoặc `title`.
- `order`: `ASC` hoặc `DESC`.

> Khi kích hoạt chung với theme `tad-charcoal`, plugin tự động nhường giao diện và metabox cho theme để tránh trùng lặp.
