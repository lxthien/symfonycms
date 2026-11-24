# AGENTS.md — Hướng dẫn cho AI khi làm việc trên dự án Xây Dựng Minh Duy

Đọc tệp này trước mỗi phiên làm việc. Đây là quy ước phối hợp bối cảnh sản phẩm, kỹ thuật và các skill thiết kế UI/UX trong dự án.

---

## 1. Bối cảnh dự án & Nguồn sự thật (Source of Truth)

Trước khi lên kế hoạch hay sửa code, luôn kiểm tra:
- **`PRODUCT.md`**: Nguồn sự thật về sản phẩm **Xây Dựng Minh Duy** (`xaydungminhduy.com`), đối tượng người dùng, định vị (*không bán thầu*, trực tiếp thiết kế & thi công dưới sự giám sát của Founder/CEO Lê Xuân Minh), phạm vi hai bề mặt (website public + `/admin/` CMS) và các dữ kiện **chưa xác minh không được tự bịa/tự hợp nhất** (thời hạn bảo hành 5 năm vs 10 năm, số liệu thống kê trang chủ, đơn giá khởi điểm).
- **`DESIGN.md`** (nếu đã được tạo): Nguồn sự thật về hệ thống thiết kế của dự án.
- **Stack hiện tại**:
  - Backend / Templates: **Symfony 6.4**, **Twig** (`templates/`), PHP >= 8.1 (`C:\xampp81\php\php.exe` trên máy local).
  - Frontend Trang chủ (Corporate Enterprise): **Tailwind CSS v4** (`public/assets/css/tailwind.home.css` → `public/build/css/home.css`) + **Vanilla ES6 JS** (`public/assets/js/front/nav.js`, `public/assets/js/front/home.js`), layout độc lập tại `templates/layout_home.html.twig` (không dùng Bootstrap/jQuery).
  - Menu điều hướng đồng nhất toàn site: dùng chung KnpMenu `main_menu` (`src/Menu/Builder.php`) qua custom Tailwind template (`templates/menu/tailwind_desktop.html.twig`, `templates/menu/tailwind_mobile.html.twig`) trong `templates/layout/site_header.html.twig`; trang con dùng bundle cô lập `public/assets/css/tailwind.nav.css` → `public/build/css/nav.css` (không Preflight, `px`-safe trước Bootstrap 3).
  - Frontend Trang con & `/admin/`: **Webpack Encore**, **Bootstrap 3 Sass**, **jQuery**, SCSS tại `public/assets/scss/` (`front/` và `admin/`), layout tại `templates/layout.html.twig`.
  - Ngôn ngữ: **Tiếng Việt (`vi-VN`)**, nền tảng **`web`** (responsive desktop + mobile).
- **Ràng buộc bắt buộc (Unique HTML · Semantic · SEO · GEO)**:
  - **HTML mới độc lập (không trùng lặp DOM)**: Mỗi khi nâng cấp UI/UX hoặc tham khảo nghiệp vụ từ bên ngoài, luôn viết mới hoàn toàn cấu trúc HTML, class, ID và câu chữ theo bản sắc Xây Dựng Minh Duy — không sao chép DOM/markup từ trang tham khảo.
  - **Semantic HTML5**: Dùng đúng thẻ ngữ nghĩa (`<header>`, `<nav aria-label>`, `<main>`, `<section>`, `<article>`, `<aside>`, `<figure>/<figcaption>`, `<dl>/<dt>/<dd>`, `<ol>`, `<table>/<thead>/<tbody>/<tfoot>`, `<footer>`); chỉ đúng **1 thẻ `<h1>`** mỗi trang, phân cấp heading mạch lạc (`h1 → h2 → h3`), đầy đủ `<label for>` và `alt`.
  - **SEO & GEO (AI Search)**: Giữ nguyên cấu trúc URL SEO, thẻ `canonical` sạch (không dính query string tham số), `robots` (`noindex, follow` cho biến thể URL có query string tính toán/lọc), `meta geo.*`, Open Graph `vi_VN`, và dữ liệu cấu trúc JSON-LD (`src/Schema/SchemaBuilder.php`: `Organization`, `WebSite`, `Person`, `HomeAndConstructionBusiness`, `BreadcrumbList`, `WebApplication`, `FAQPage` khớp nội dung hiển thị thực tế để AI Search dễ trích dẫn).
  - Không bịa đánh giá khách hàng, số liệu công trình, đơn giá hay cam kết bảo hành chưa được xác nhận trong `PRODUCT.md`.
  - Chọn font phải hỗ trợ đầy đủ **dấu tiếng Việt**.

---

## 2. Quy trình kết hợp UI UX Pro Max + Impeccable

Với mọi tác vụ thiết kế, xây dựng, cải tiến hoặc kiểm tra giao diện (landing page, trang chủ, công cụ dự toán chi phí, trang dịch vụ/bài viết, hoặc `/admin/` CMS), **luôn kết hợp hai skill theo đúng vai trò**:

### Bước 1 — Chọn phong cách, màu sắc & phông chữ (`ui-ux-pro-max`)
- **Skill**: `.agents/skills/ui-ux-pro-max/SKILL.md`
- **Vai trò**: Định hướng thẩm mỹ nền tảng và hệ thống thiết kế — chọn **phong cách (style)**, **bảng màu (palette)**, **cặp phông chữ (font pairing)**, **bố cục / pattern UX**, icon, biểu đồ và nguyên tắc theo ngành.
- **Cách dùng**:
  - Khi thiết kế bề mặt mới hoặc redesign toàn diện, chạy công cụ tra cứu của skill để tạo nền tảng thiết kế (không đoán mò):
    ```powershell
    python .agents/skills/ui-ux-pro-max/scripts/search.py "<product_type> <industry> <keywords>" --design-system -p "Xay Dung Minh Duy"
    ```
  - Khi cần tra cứu cục bộ theo từng khía cạnh (màu, chữ, UX, icon, chart):
    ```powershell
    python .agents/skills/ui-ux-pro-max/scripts/search.py "<query>" --domain <style|color|typography|ux|icons|chart>
    ```
  - Đối chiếu kết quả với `PRODUCT.md`, đảm bảo tương thích tiếng Việt và phù hợp ngữ cảnh khách hàng xây dựng/cải tạo nhà tại TP.HCM (hoặc ngữ cảnh thao tác nội bộ nếu là `/admin/`).

### Bước 2 — Làm đẹp, hoàn thiện & kiểm tra chất lượng (`impeccable`)
- **Skill**: `.agents/skills/impeccable/SKILL.md`
- **Vai trò**: Chuyển hóa định hướng thiết kế thành code giao diện sắc sảo, tinh chỉnh chi tiết (hierarchy, spacing, typography, color, motion, micro-interactions, responsive, edge cases) và **kiểm tra chất lượng giao diện** trước khi bàn giao.
- **Cách dùng**:
  1. Khởi tạo ngữ cảnh 1 lần mỗi phiên:
     ```powershell
     .agents\skills\impeccable\scripts\impeccable.cmd context
     ```
  2. Luôn đọc `.agents/skills/impeccable/reference/craft-floor.md` ngay trước khi chỉnh sửa UI.
  3. Dùng đúng playbook của Impeccable theo mục tiêu:
     - **Làm đẹp & nâng cấp**: `polish`, `layout`, `typeset`, `colorize`, `bolder`, `quieter`, `distill`, `animate`, `delight`, `clarify`, `adapt`, `harden`, `optimize`.
     - **Kiểm tra & đánh giá chất lượng**: `critique` (đánh giá UX/thiết kế theo tiêu chí), `audit` (kiểm tra accessibility, hiệu năng, responsive).
     - **Tinh chỉnh trực tiếp trên trình duyệt**: `live` (đã cấu hình sẵn trong `.impeccable/live/config.json`).
  4. **Cổng kiểm tra trước khi xong**:
     - Chạy bộ kiểm tra tự động cho các tệp UI vừa thay đổi:
       ```powershell
       .agents\skills\impeccable\scripts\impeccable.cmd detect --json --changed
       ```
     - Kiểm tra giao diện thực tế ở các kích thước màn hình desktop & mobile (ví dụ qua `.agents\skills\impeccable\scripts\impeccable.cmd shot <page>` hoặc trình duyệt local).

### Tóm tắt phân công nhanh

| Giai đoạn | Skill phụ trách | Đầu ra chính |
|---|---|---|
| Chọn phong cách, màu sắc, phông chữ, UX pattern | **UI UX Pro Max** | Style, bảng màu, cặp font tiếng Việt, layout & UX guidelines |
| Làm đẹp, tối ưu chi tiết UI & code chất lượng cao | **Impeccable** | Hierarchy, spacing, typography, motion, responsive, edge cases |
| Kiểm tra chất lượng & nghiệm thu giao diện | **Impeccable** | `critique`, `audit`, `polish`, `detect --changed`, xem ảnh chụp thực tế |

*(Ghi chú: Dự án còn có skill `.agents/skills/design-taste-frontend/SKILL.md` dùng tham khảo chống giao diện rập khuôn cho các trang marketing/landing nếu cần, nhưng không ghi đè `PRODUCT.md` hay quy trình chính ở trên.)*

---

## 3. Thứ tự ưu tiên khi có xung đột

1. **Yêu cầu trực tiếp của người dùng** trong phiên hiện tại luôn được ưu tiên cao nhất.
2. **`PRODUCT.md`** quyết định sự thật sản phẩm, đối tượng, giọng văn, ràng buộc SEO và dữ liệu chưa xác minh.
3. **Tinh chỉnh nhỏ (refinement) vs. Thiết kế mới / Redesign**:
   - **Tinh chỉnh nhỏ trên giao diện hiện có**: Giữ nguyên bản sắc/hệ thống hiện tại của codebase (hoặc `DESIGN.md`), dùng **Impeccable** để làm đẹp và kiểm tra chất lượng; chỉ tra cứu **UI UX Pro Max** theo `--domain` cho vấn đề cụ thể.
   - **Trang mới hoặc Redesign**: Dùng **UI UX Pro Max** để đề xuất phong cách, màu sắc và phông chữ; sau đó dùng **Impeccable** để triển khai, nâng tầm thẩm mỹ và kiểm tra chất lượng trước khi hoàn thành.
4. **Phân biệt bề mặt**:
   - **Website public** (trang chủ, dịch vụ, bảng giá, dự toán chi phí, bài viết): ưu tiên thuyết phục, độ tin cậy thi công trực tiếp (*không bán thầu*), chuyển đổi rõ ràng (Hotline, Zalo, Messenger, form báo giá).
   - **Admin CMS (`/admin/`)**: ưu tiên tốc độ thao tác, dễ quét thông tin, tính nhất quán và an toàn dữ liệu biên tập/SEO.

---

## 4. Lệnh build & kiểm tra thường dùng

```powershell
# Build frontend assets (Webpack Encore + Tailwind CSS v4)
npm run dev          # Build phát triển (Encore + Tailwind)
npm run build        # Build production (Encore + Tailwind minified)
npm run tw:dev       # Chỉ build Tailwind trang chủ (dev)
npm run tw:watch     # Tự động build Tailwind khi sửa Twig/CSS/JS trang chủ
npm run tw:build     # Chỉ build Tailwind trang chủ (minified production)
npm run watch        # Tự động build Webpack Encore cho SCSS trang con/admin

# Xóa & khởi tạo lại cache Symfony prod sau khi sửa Twig
C:\xampp81\php\php.exe bin/console cache:clear --env=prod

# UI UX Pro Max — tra cứu phong cách, màu sắc, phông chữ
python .agents/skills/ui-ux-pro-max/scripts/search.py "<query>" --design-system -p "Xay Dung Minh Duy"
python .agents/skills/ui-ux-pro-max/scripts/search.py "<query>" --domain <style|color|typography|ux>

# Impeccable — nạp ngữ cảnh & kiểm tra chất lượng UI
.agents\skills\impeccable\scripts\impeccable.cmd context
.agents\skills\impeccable\scripts\impeccable.cmd detect --json --changed
```
