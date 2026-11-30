# TAD Salad — Detox Delish Express

Website WordPress chính thức cho **TAD Salad — Detox Delish Express** (Đà Nẵng).

- **Thương hiệu**: TAD Salad — Detox Delish Express
- **Địa chỉ**: 165 Trần Phú, Hải Châu, Đà Nẵng
- **Hotline**: `0326 836 699`
- **Email**: `saladgiamcandinhduong@gmail.com`
- **Website production**: `https://detoxdelishxpress.com`

---

## Cấu trúc repository

```text
TAD-Salad/
├── .gitignore
├── README.md
├── scripts/
│   ├── setup-laragon.ps1        # Khởi tạo môi trường Laragon WordPress cục bộ
│   ├── process_media.py         # Xử lý logo & tài nguyên hình ảnh
│   └── seed-tad-salad.php       # Seeder món ăn, bài viết, trang & menu
└── wp-content/
    ├── plugins/
    │   └── tad-product-manager/ # Plugin quản lý sản phẩm (tad_product)
    └── themes/
        └── tad-salad/           # Custom WordPress theme
```

---

## Phát triển cục bộ (Laragon Windows)

### 1. Yêu cầu môi trường
- **Laragon** với:
  - PHP 8.3 (`C:\laragon\bin\php\php-8.3.30-Win32-vs16-x64\php.exe`)
  - MySQL 8.4 (`C:\laragon\bin\mysql\mysql-8.4.3-winx64\bin\mysqld.exe`)
  - Apache 2.4 (`C:\laragon\bin\apache\httpd-2.4.66-260223-Win64-VS18\bin\httpd.exe`)

### 2. Khởi tạo nhanh bằng script
Chạy PowerShell từ thư mục gốc repository:

```powershell
.\scripts\setup-laragon.ps1
```

Script sẽ tự động:
1. Khởi động MySQL (port `3306`) và Apache (port `80`) nếu chưa chạy.
2. Tạo database `tad_salad` (`utf8mb4_unicode_ci`) với user `root`, mật khẩu rỗng.
3. Tải WordPress core và `wp-cli.phar` vào `C:\laragon\www\tad-salad\` nếu chưa có.
4. Tạo **Directory Junction** từ `C:\laragon\www\tad-salad\wp-content\themes\tad-salad` và `C:\laragon\www\tad-salad\wp-content\plugins\tad-product-manager` trỏ về thư mục tương ứng trong `C:\CodeApp\TAD-Salad\wp-content\`.
5. Cài đặt WordPress bằng WP-CLI tại `http://localhost/tad-salad/`, kích hoạt plugin `tad-product-manager`, bật permalink `/%postname%/` và ghi cấu hình VirtualHost `C:\laragon\etc\apache2\sites-enabled\auto.tad-salad.test.conf`.

### 3. Truy cập cục bộ
- **Trang chủ**: `http://localhost/tad-salad/` (hoặc `http://tad-salad.test/` nếu đã cấu hình hosts)
- **WP Admin**: `http://localhost/tad-salad/wp-admin/`
  - Tài khoản mặc định cục bộ: `admin` / `tadsalad2026` *(chỉ dùng cho môi trường dev cục bộ — đổi mật khẩu ngay trên production)*

### 4. Nạp dữ liệu mẫu (sau khi theme hoàn chỉnh)
```powershell
cd C:\laragon\www\tad-salad
C:\laragon\bin\php\php-8.3.30-Win32-vs16-x64\php.exe wp-cli.phar plugin activate tad-product-manager
C:\laragon\bin\php\php-8.3.30-Win32-vs16-x64\php.exe wp-cli.phar theme activate tad-salad
C:\laragon\bin\php\php-8.3.30-Win32-vs16-x64\php.exe wp-cli.phar eval-file C:\CodeApp\TAD-Salad\scripts\seed-tad-salad.php
```

---

## Triển khai lên Production (`detoxdelishxpress.com`)

1. **Chuẩn bị mã nguồn plugin & theme**:
   - Đóng gói hoặc đồng bộ thư mục `wp-content/plugins/tad-product-manager/` và `wp-content/themes/tad-salad/` lên host production tại `<webroot>/wp-content/`.
   - Không đưa `wp-config.php`, `wp-cli.phar`, file `.log`/`.tmp` của môi trường local lên server production.
2. **Cấu hình WordPress trên server**:
   - Cài đặt WordPress với PHP 8.2/8.3+, MySQL 8.0+ / MariaDB 10.6+, HTTPS hợp lệ cho `https://detoxdelishxpress.com`.
   - Cấu hình `WP_HOME` và `WP_SITEURL` trỏ về `https://detoxdelishxpress.com`.
   - Bật Permalinks dạng **Post name** (`/%postname%/`) và đảm bảo `.htaccess` (Apache) hoặc `try_files` (Nginx) hoạt động bình thường.
3. **Kích hoạt & nạp dữ liệu**:
   - Kích hoạt plugin `tad-product-manager` trong **Plugin → Plugin đã cài đặt** (hoặc `wp plugin activate tad-product-manager`).
   - Kích hoạt theme `tad-salad` trong **Giao diện → Giao diện** hoặc qua WP-CLI (`wp theme activate tad-salad`).
   - Chạy seeder (`wp eval-file scripts/seed-tad-salad.php`) nếu cần khởi tạo bộ món ăn, chuyên mục và bài viết ban đầu, sau đó kiểm tra lại thông tin liên hệ, logo và ảnh món ăn.
4. **Kiểm tra sau triển khai**:
   - Kiểm tra hiển thị trên desktop & mobile, vòng xoay thực đơn, hộp thoại đặt nhanh món, trang `/thuc-don/`, `/gioi-thieu/`, `/goc-dinh-duong/`, `/lien-he/`.
   - Kiểm tra form đặt món và liên hệ gửi thành công, đổi mật khẩu quản trị mạnh và cấu hình sao lưu định kỳ.
