#!/usr/bin/env python3
"""
TAD Salad — Media Asset Pipeline
1. Extracts transparent TAD logo & 512x512 favicon from checkerboard JPEG
   (border flood-fill + enclosed holes, strictly preserving white 'T' & 'New').
2. Copies structural demo assets (BeVietnamPro fonts, icons, walnut table,
   ingredient atlas, and base plates 01-03).
3. Downloads & processes 9 free-license overhead salad photos into 800x800
   circular stoneware ceramic-rimmed transparent PNGs (plates 04-12).
4. Downloads & crops 8 landscape blog photos + 2 editorial photos (1200x800).
5. Verifies every generated image (>25KB, PIL verify()) and writes manifest.json.
"""

from __future__ import annotations

import json
import shutil
import tempfile
import time
import urllib.parse
import urllib.request
from pathlib import Path

import numpy as np
from PIL import Image, ImageDraw, ImageFont
from scipy import ndimage

REPO_ROOT = Path(r"C:\CodeApp\TAD-Salad")
THEME_DIR = REPO_ROOT / "wp-content" / "themes" / "tad-salad"
ASSETS_DIR = THEME_DIR / "assets"
FONTS_DIR = ASSETS_DIR / "fonts"
ICONS_DIR = ASSETS_DIR / "icons"
IMAGES_DIR = ASSETS_DIR / "images"
PLATES_DIR = IMAGES_DIR / "plates"
BLOG_DIR = IMAGES_DIR / "blog"

DEMO_DIR = Path(r"C:\Users\Admin\Downloads\skin\nhahang\nhahang")
LOGO_SRC = Path(
    r"C:\Users\Admin\.gemini\antigravity\brain\72b2f844-6a3d-4c27-b113-ceb439bbf13c\.user_uploaded\media_1796079055449_aa56ee6a.jpg"
)
CACHE_DIR = Path(tempfile.gettempdir()) / "tad-salad-media-cache"
USER_AGENT = "TADSaladAssetBot/1.0 (https://detoxdelishxpress.com)"

# Curated Wikimedia Commons sources (all CC0 / CC-BY / CC-BY-SA)
# Tuple: (filename, slug, title_vn, wiki_file_title, crop_zoom, center_offset_xy)
PLATE_SOURCES = [
    (
        "plate-04-mua-he-detox.png",
        "salad-mua-he-detox",
        "Salad Mùa Hè Detox",
        "File:Healthy Vegan Buddha Bowl.jpg",
        0.69,
        (0.01, -0.02),
    ),
    (
        "plate-05-ca-hoi-ap-chao.png",
        "salad-ca-hoi-ap-chao",
        "Salad Cá Hồi Áp Chảo Măng Tây",
        "File:Green goddess salad with salmon - Cambridge, MA.jpg",
        0.65,
        (-0.01, 0.01),
    ),
    (
        "plate-06-tom-hap-bo-chanh.png",
        "salad-tom-hap-bo-chanh",
        "Salad Tôm Hấp Bơ Chanh",
        "File:Shrimp and Avocado Salad.jpg",
        0.80,
        (0.0, 0.0),
    ),
    (
        "plate-07-thit-cua-trung.png",
        "salad-thit-cua-trung",
        "Salad Thịt Cua & Trứng Chần",
        "File:Kale & Poached Eggs Salad (8733071700).jpg",
        0.63,
        (0.0, -0.05),
    ),
    (
        "plate-08-muc-sot-cam.png",
        "salad-muc-sot-cam",
        "Salad Mực Tươi Sốt Cam",
        "File:Insalata di calamari e gamberetti.JPG",
        0.74,
        (0.0, 0.02),
    ),
    (
        "plate-09-olivier.png",
        "salad-olivier",
        "Salad Olivier Truyền Thống",
        "File:Салат Оливье 01.jpg",
        0.62,
        (0.0, -0.05),
    ),
    (
        "plate-10-vinegret-cu-den.png",
        "salad-vinegret-cu-den",
        "Salad Vinegret Củ Dền Detox",
        "File:Винигрет-1359289780 56.jpg",
        0.65,
        (0.0, -0.04),
    ),
    (
        "plate-11-uc-ga-mat-ong.png",
        "salad-uc-ga-mat-ong",
        "Salad Ức Gà Nướng Mật Ong",
        "File:Caesar Salad & Grilled Chicken (30548011308).jpg",
        0.62,
        (0.03, -0.07),
    ),
    (
        "plate-12-ca-hoi-sot-cam.png",
        "salad-ca-hoi-sot-cam",
        "Salad Cá Hồi Sốt Cam Ngũ Vị",
        "File:Salad with blackened salmon, watermelon radish, pine nuts, fennel crystals, etc - San Francisco, CA.jpg",
        0.56,
        (-0.01, 0.01),
    ),
]

BLOG_SOURCES = [
    (
        "blog/blog-01.jpg",
        "bi-quyet-tron-salad-giam-can-khong-bi-ngan",
        "File:Fresh Salad (Unsplash).jpg",
    ),
    (
        "blog/blog-02.jpg",
        "5-cong-thuc-sot-salad-it-calo-de-lam-tai-nha",
        "File:Salad Bowl (Unsplash).jpg",
    ),
    (
        "blog/blog-03.jpg",
        "eat-clean-7-ngay-cho-dan-van-phong-da-nang",
        "File:Eating Healthy (Unsplash).jpg",
    ),
    (
        "blog/blog-04.jpg",
        "cach-tinh-calo-va-macro-trong-mot-phan-salad",
        "File:Salad for dinner (Unsplash).jpg",
    ),
    (
        "blog/blog-05.jpg",
        "chon-rau-thuy-canh-va-cach-so-che-giu-tron-vitamin",
        "File:Fresh Vegetable Produce (Unsplash).jpg",
    ),
    (
        "blog/blog-06.jpg",
        "nen-an-salad-truoc-hay-sau-khi-tap-gym-yoga",
        "File:Healthy salad bowl (42231145040).jpg",
    ),
    (
        "blog/blog-07.jpg",
        "detox-nhe-nhang-sau-nhung-buoi-tiec-cuoi-tuan",
        "File:Healthy Lentil Salad (Unsplash).jpg",
    ),
    (
        "blog/blog-08.jpg",
        "goi-y-dat-tiec-salad-eat-clean-cho-van-phong-da-nang",
        "File:Budapest, Hungary (Unsplash oNsoDBAxybs).jpg",
    ),
]

EDITORIAL_SOURCES = [
    (
        "about-kitchen.jpg",
        "page-gioi-thieu",
        "File:Vegetable Salad (Unsplash).jpg",
    ),
    (
        "catering-salad.jpg",
        "catering-banner",
        "File:Avocado, Shrimp, and Mango Salad (16199246763).jpg",
    ),
]


def ensure_dirs() -> None:
    for d in (FONTS_DIR, ICONS_DIR, IMAGES_DIR, PLATES_DIR, BLOG_DIR, CACHE_DIR):
        d.mkdir(parents=True, exist_ok=True)


def process_tad_logo() -> dict:
    """Remove checkerboard background via border flood-fill + enclosed holes, keeping white T & New."""
    im = Image.open(LOGO_SRC).convert("RGBA")
    arr = np.array(im, dtype=np.float32)
    r, g, b = arr[:, :, 0], arr[:, :, 1], arr[:, :, 2]
    mx = np.maximum(np.maximum(r, g), b)
    mn = np.minimum(np.minimum(r, g), b)
    lum = 0.299 * r + 0.587 * g + 0.114 * b

    bg_cand = ((mx - mn) < 22) & (lum > 175)
    labeled, ncomp = ndimage.label(bg_cand)

    border_labels = set()
    border_labels.update(labeled[0, :].tolist())
    border_labels.update(labeled[-1, :].tolist())
    border_labels.update(labeled[:, 0].tolist())
    border_labels.update(labeled[:, -1].tolist())
    border_labels.discard(0)

    bg_mask = np.isin(labeled, list(border_labels))

    for comp_id in range(1, ncomp + 1):
        if comp_id in border_labels:
            continue
        ys, xs = np.where(labeled == comp_id)
        cx, cy = xs.mean(), ys.mean()
        grey_frac = float(np.mean(lum[ys, xs] < 230))
        in_diamond_white_text = cx < 480 and cy < 468 and grey_frac < 0.05
        if not in_diamond_white_text:
            bg_mask[labeled == comp_id] = True

    alpha = np.where(bg_mask, 0.0, 255.0)
    dilated = ndimage.binary_dilation(bg_mask, iterations=1)
    edge = dilated & (~bg_mask)
    sat = mx - mn
    edge_fade = edge & (sat < 35) & (lum > 165)
    fade_factor = np.clip((215.0 - lum) / 55.0, 0.0, 1.0)
    color_weight = np.clip(sat / 35.0, 0.0, 1.0)
    alpha[edge_fade] = 255.0 * np.maximum(fade_factor, color_weight)[edge_fade]

    out = arr.copy()
    out[:, :, 3] = alpha

    ys, xs = np.where(alpha > 10)
    pad = 6
    y0, y1 = max(0, int(ys.min()) - pad), min(arr.shape[0], int(ys.max()) + pad + 1)
    x0, x1 = max(0, int(xs.min()) - pad), min(arr.shape[1], int(xs.max()) + pad + 1)

    cropped = Image.fromarray(out[y0:y1, x0:x1].astype(np.uint8), "RGBA")
    w, h = cropped.size
    target_w = 560
    target_h = round(h * target_w / w)
    logo_img = cropped.resize((target_w, target_h), Image.Resampling.LANCZOS)
    logo_path = IMAGES_DIR / "logo-tad.png"
    logo_img.save(logo_path, optimize=True)

    fav = Image.new("RGBA", (512, 512), (0, 0, 0, 0))
    scale = min(472 / w, 472 / h)
    fw, fh = round(w * scale), round(h * scale)
    fav_mark = cropped.resize((fw, fh), Image.Resampling.LANCZOS)
    fav.paste(fav_mark, ((512 - fw) // 2, (512 - fh) // 2), fav_mark)
    fav_path = IMAGES_DIR / "favicon-tad.png"
    fav.save(fav_path, optimize=True)

    return {
        "logo-tad.png": {"size": list(logo_img.size), "bytes": logo_path.stat().st_size},
        "favicon-tad.png": {"size": list(fav.size), "bytes": fav_path.stat().st_size},
    }


def copy_demo_assets() -> None:
    if not DEMO_DIR.exists():
        raise FileNotFoundError(f"Demo directory not found: {DEMO_DIR}")

    for fn in ("BeVietnamPro-Regular.ttf", "BeVietnamPro-SemiBold.ttf", "BeVietnamPro-OFL.txt"):
        shutil.copy2(DEMO_DIR / "fonts" / fn, FONTS_DIR / fn)

    for svg in (DEMO_DIR / "assets" / "icons").glob("*.svg"):
        shutil.copy2(svg, ICONS_DIR / svg.name)

    shutil.copy2(DEMO_DIR / "assets" / "table-walnut.png", IMAGES_DIR / "table-walnut.png")
    shutil.copy2(DEMO_DIR / "assets" / "ingredients-atlas.png", IMAGES_DIR / "ingredients-atlas.png")

    demo_plates = [
        ("salad.png", "plate-01-vuon-xanh.png"),
        ("salad-avocado.png", "plate-02-bo-hat-rang.png"),
        ("salad-mango.png", "plate-03-xoai-nhiet-doi.png"),
    ]
    for src_name, dst_name in demo_plates:
        shutil.copy2(DEMO_DIR / "assets" / src_name, PLATES_DIR / dst_name)


def fetch_wikimedia_metadata(file_titles: list[str]) -> dict:
    url = (
        "https://commons.wikimedia.org/w/api.php?action=query&titles="
        + urllib.parse.quote("|".join(file_titles))
        + "&prop=imageinfo&iiprop=url|size|extmetadata&iiurlwidth=1280&format=json"
    )
    req = urllib.request.Request(url, headers={"User-Agent": USER_AGENT})
    with urllib.request.urlopen(req, timeout=25) as resp:
        data = json.loads(resp.read().decode("utf-8"))

    meta = {}
    for page in data.get("query", {}).get("pages", {}).values():
        ii = (page.get("imageinfo") or [{}])[0]
        if not ii:
            continue
        ext = ii.get("extmetadata", {})
        meta[page["title"]] = {
            "thumburl": ii.get("thumburl") or ii.get("url"),
            "original_url": ii.get("url"),
            "license": ext.get("LicenseShortName", {}).get("value", "CC"),
            "width": ii.get("width", 0),
            "height": ii.get("height", 0),
        }
    return meta


def download_cached(url: str, cache_name: str) -> Path:
    dest = CACHE_DIR / cache_name
    if dest.exists() and dest.stat().st_size > 25000:
        return dest
    req = urllib.request.Request(url, headers={"User-Agent": USER_AGENT})
    with urllib.request.urlopen(req, timeout=30) as resp:
        raw = resp.read()
    if raw.lstrip()[:15].lower().startswith((b"<!doctype", b"<html")):
        raise ValueError(f"Received HTML instead of image for {url}")
    dest.write_bytes(raw)
    time.sleep(0.35)
    return dest


def render_ceramic_plate(src_path: Path, dst_path: Path, zoom: float, offset_xy: tuple[float, float]) -> None:
    """Render an 800x800 transparent PNG matching salad.png's slim light stoneware ceramic rim & soft shadow."""
    size = 800
    cx = cy = size / 2.0
    r_outer = 357.0
    r_well = 330.0  # Slim 27px rim matching salad.png proportions

    yy, xx = np.mgrid[0:size, 0:size].astype(np.float32)
    dx = xx - cx
    dy = yy - cy
    dist = np.sqrt(dx * dx + dy * dy)

    # 1. Soft studio drop shadow
    sdx = xx - (cx + 3.0)
    sdy = yy - (cy + 9.0)
    sdist = np.sqrt(sdx * sdx + sdy * sdy)
    shadow_alpha = np.clip(1.0 - (sdist - r_outer + 5.0) / 34.0, 0.0, 1.0)
    shadow_alpha = (shadow_alpha ** 2.2) * 95.0
    shadow_layer = np.zeros((size, size, 4), dtype=np.float32)
    shadow_layer[:, :, 0:3] = [30.0, 20.0, 10.0]
    shadow_layer[:, :, 3] = shadow_alpha

    # 2. Light warm cream stoneware rim matching salad.png (#ebe1d3 -> #faf3ea outer highlight)
    rng = np.random.default_rng(42)
    speckle = rng.normal(0.0, 1.6, (size, size)).astype(np.float32)
    light = np.clip((-dx - dy) / (2.0 * r_outer), -0.5, 0.5) * 12.0

    t_rim = np.clip((dist - r_well) / (r_outer - r_well), 0.0, 1.0)
    rim_profile = (
        -10.0 * np.sin(np.pi * np.clip(t_rim / 0.78, 0.0, 1.0))
        + 16.0 * np.exp(-((t_rim - 0.88) / 0.09) ** 2)
    )
    base_r = np.clip(239.0 + rim_profile + light + speckle, 0, 255)
    base_g = np.clip(230.0 + rim_profile + light + speckle, 0, 255)
    base_b = np.clip(217.0 + rim_profile + light + speckle, 0, 255)

    plate_alpha = np.clip((r_outer - dist + 0.75) / 1.5, 0.0, 1.0) * 255.0
    plate_layer = np.zeros((size, size, 4), dtype=np.float32)
    plate_layer[:, :, 0] = base_r
    plate_layer[:, :, 1] = base_g
    plate_layer[:, :, 2] = base_b
    plate_layer[:, :, 3] = plate_alpha

    base_img = Image.alpha_composite(
        Image.fromarray(shadow_layer.astype(np.uint8), "RGBA"),
        Image.fromarray(plate_layer.astype(np.uint8), "RGBA"),
    )

    # 3. Crop and place the salad photo cleanly inside the ceramic well
    food = Image.open(src_path).convert("RGB")
    fw, fh = food.size
    short_side = min(fw, fh)
    crop_side = short_side * zoom
    ox, oy = offset_xy
    cx_src = fw * (0.5 + ox)
    cy_src = fh * (0.5 + oy)
    x0 = max(0.0, min(fw - crop_side, cx_src - crop_side / 2.0))
    y0 = max(0.0, min(fh - crop_side, cy_src - crop_side / 2.0))
    food_sq = food.crop((x0, y0, x0 + crop_side, y0 + crop_side))

    well_d = round(r_well * 2) + 8
    food_resized = food_sq.resize((well_d, well_d), Image.Resampling.LANCZOS).convert("RGBA")
    food_canvas = Image.new("RGBA", (size, size), (0, 0, 0, 0))
    food_canvas.paste(food_resized, ((size - well_d) // 2, (size - well_d) // 2))

    food_arr = np.array(food_canvas, dtype=np.float32)
    well_mask = np.clip((r_well - dist + 1.5) / 3.0, 0.0, 1.0)
    inner_shade = 1.0 - 0.16 * np.clip(1.0 - (r_well - dist) / 14.0, 0.0, 1.0)
    food_arr[:, :, 0:3] *= inner_shade[:, :, None]
    food_arr[:, :, 3] = well_mask * 255.0

    bevel_band = np.exp(-((dist - r_well) / 1.8) ** 2)
    bevel_layer = np.zeros((size, size, 4), dtype=np.float32)
    bevel_layer[:, :, 0:3] = [196.0, 184.0, 168.0]
    bevel_layer[:, :, 3] = bevel_band * 110.0

    out = Image.alpha_composite(base_img, Image.fromarray(food_arr.astype(np.uint8), "RGBA"))
    out = Image.alpha_composite(out, Image.fromarray(bevel_layer.astype(np.uint8), "RGBA"))
    out.save(dst_path, optimize=True)


def render_landscape_jpg(src_path: Path, dst_path: Path, tw: int = 1200, th: int = 800) -> None:
    im = Image.open(src_path).convert("RGB")
    sw, sh = im.size
    target_ratio = tw / th
    src_ratio = sw / sh
    if src_ratio > target_ratio:
        new_w = round(sh * target_ratio)
        left = (sw - new_w) // 2
        im = im.crop((left, 0, left + new_w, sh))
    else:
        new_h = round(sw / target_ratio)
        top = (sh - new_h) // 2
        im = im.crop((0, top, sw, top + new_h))
    im = im.resize((tw, th), Image.Resampling.LANCZOS)
    im.save(dst_path, "JPEG", quality=90, optimize=True)


def generate_theme_screenshot() -> None:
    """Create 1200x900 WordPress theme screenshot.png with BeVietnamPro typography."""
    W, H = 1200, 900
    canvas = Image.new("RGBA", (W, H), (245, 241, 232, 255))

    table = Image.open(IMAGES_DIR / "table-walnut.png").convert("RGBA").resize((860, 860), Image.Resampling.LANCZOS)
    canvas.paste(table, (-220, 165), table)

    for p_name, xy in [
        ("plate-01-vuon-xanh.png", (60, 200)),
        ("plate-02-bo-hat-rang.png", (325, 385)),
        ("plate-03-xoai-nhiet-doi.png", (55, 550)),
    ]:
        pl = Image.open(PLATES_DIR / p_name).convert("RGBA").resize((290, 290), Image.Resampling.LANCZOS)
        canvas.paste(pl, xy, pl)

    logo = Image.open(IMAGES_DIR / "logo-tad.png").convert("RGBA")
    lw = 240
    lh = round(logo.height * lw / logo.width)
    canvas.paste(logo.resize((lw, lh), Image.Resampling.LANCZOS), (56, 36), logo.resize((lw, lh), Image.Resampling.LANCZOS))

    f_eyebrow = ImageFont.truetype(str(FONTS_DIR / "BeVietnamPro-SemiBold.ttf"), 17)
    f_title = ImageFont.truetype(str(FONTS_DIR / "BeVietnamPro-SemiBold.ttf"), 35)
    f_sub = ImageFont.truetype(str(FONTS_DIR / "BeVietnamPro-Regular.ttf"), 19)
    f_card = ImageFont.truetype(str(FONTS_DIR / "BeVietnamPro-SemiBold.ttf"), 15)

    draw = ImageDraw.Draw(canvas)
    draw.text((660, 140), "DETOX DELISH EXPRESS · ĐÀ NẴNG", font=f_eyebrow, fill=(61, 107, 75))
    draw.text((660, 174), "Salad Giảm Cân", font=f_title, fill=(48, 55, 47))
    draw.text((660, 218), "& Eat Clean Tươi Mỗi Ngày", font=f_title, fill=(48, 55, 47))
    draw.text((660, 274), "22 công thức salad tươi giòn · Giao nhanh 30 phút", font=f_sub, fill=(108, 114, 103))

    card_plates = [
        ("plate-05-ca-hoi-ap-chao.png", "Cá Hồi Áp Chảo", (660, 355)),
        ("plate-06-tom-hap-bo-chanh.png", "Tôm Hấp Bơ Chanh", (910, 355)),
        ("plate-11-uc-ga-mat-ong.png", "Ức Gà Mật Ong", (660, 605)),
        ("plate-04-mua-he-detox.png", "Mùa Hè Detox", (910, 605)),
    ]
    for p_name, label, (cx0, cy0) in card_plates:
        draw.rounded_rectangle(
            [cx0, cy0, cx0 + 220, cy0 + 220],
            radius=18,
            fill=(239, 234, 223),
            outline=(216, 206, 188),
            width=2,
        )
        pl = Image.open(PLATES_DIR / p_name).convert("RGBA").resize((156, 156), Image.Resampling.LANCZOS)
        canvas.paste(pl, (cx0 + 32, cy0 + 16), pl)
        draw.text((cx0 + 24, cy0 + 182), label, font=f_card, fill=(48, 55, 47))

    canvas.convert("RGB").save(THEME_DIR / "screenshot.png", optimize=True)


def verify_all(manifest: dict) -> None:
    targets = [
        IMAGES_DIR / "logo-tad.png",
        IMAGES_DIR / "favicon-tad.png",
        IMAGES_DIR / "table-walnut.png",
        IMAGES_DIR / "ingredients-atlas.png",
        IMAGES_DIR / "about-kitchen.jpg",
        IMAGES_DIR / "catering-salad.jpg",
        THEME_DIR / "screenshot.png",
    ]
    targets.extend(sorted(PLATES_DIR.glob("*.png")))
    targets.extend(sorted(BLOG_DIR.glob("*.jpg")))

    for path in targets:
        if not path.exists():
            raise FileNotFoundError(f"Missing required asset: {path}")
        size_b = path.stat().st_size
        if size_b <= 25000:
            raise ValueError(f"Asset too small ({size_b} bytes <= 25KB): {path}")
        with Image.open(path) as im:
            im.verify()
        print(f"OK  {path.relative_to(THEME_DIR)}  ({size_b // 1024} KB)")

    manifest_path = IMAGES_DIR / "manifest.json"
    manifest_path.write_text(json.dumps(manifest, indent=2, ensure_ascii=False), encoding="utf-8")
    print(f"Wrote {manifest_path}")


def main() -> None:
    ensure_dirs()
    copy_demo_assets()
    logo_meta = process_tad_logo()

    all_titles = [x[3] for x in PLATE_SOURCES] + [x[2] for x in BLOG_SOURCES] + [x[2] for x in EDITORIAL_SOURCES]
    wiki_meta = fetch_wikimedia_metadata(all_titles)

    manifest = {
        "brand": logo_meta,
        "plates": {
            "plate-01-vuon-xanh.png": {
                "slug": "salad-vuon-xanh",
                "title": "Salad Vườn Xanh",
                "source": "demo-theme-asset (salad.png)",
            },
            "plate-02-bo-hat-rang.png": {
                "slug": "salad-bo-hat-rang",
                "title": "Salad Bơ Hạt Rang",
                "source": "demo-theme-asset (salad-avocado.png)",
            },
            "plate-03-xoai-nhiet-doi.png": {
                "slug": "salad-xoai-nhiet-doi",
                "title": "Salad Xoài Nhiệt Đới",
                "source": "demo-theme-asset (salad-mango.png)",
            },
        },
        "blog": {},
        "editorial": {},
    }

    for fname, slug, title_vn, wiki_title, zoom, offset in PLATE_SOURCES:
        m = wiki_meta[wiki_title]
        cached = download_cached(m["thumburl"], f"plate_{slug}.jpg")
        dst = PLATES_DIR / fname
        render_ceramic_plate(cached, dst, zoom=zoom, offset_xy=offset)
        manifest["plates"][fname] = {
            "slug": slug,
            "title": title_vn,
            "source_title": wiki_title,
            "source_url": m["original_url"],
            "license": m["license"],
        }

    for rel_path, slug, wiki_title in BLOG_SOURCES:
        m = wiki_meta[wiki_title]
        cached = download_cached(m["thumburl"], f"blog_{slug}.jpg")
        dst = IMAGES_DIR / rel_path
        render_landscape_jpg(cached, dst, 1200, 800)
        manifest["blog"][rel_path] = {
            "slug": slug,
            "source_title": wiki_title,
            "source_url": m["original_url"],
            "license": m["license"],
        }

    for rel_path, slug, wiki_title in EDITORIAL_SOURCES:
        m = wiki_meta[wiki_title]
        cached = download_cached(m["thumburl"], f"ed_{slug}.jpg")
        dst = IMAGES_DIR / rel_path
        render_landscape_jpg(cached, dst, 1200, 800)
        manifest["editorial"][rel_path] = {
            "slug": slug,
            "source_title": wiki_title,
            "source_url": m["original_url"],
            "license": m["license"],
        }

    generate_theme_screenshot()
    verify_all(manifest)


if __name__ == "__main__":
    main()
