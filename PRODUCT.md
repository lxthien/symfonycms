# Product

<!-- impeccable:product-schema 1 -->

## Platform

web

## Users

- **Primary — Homeowners and property investors (public website):** Individuals and families in TP.HCM and nearby southern provinces who are planning to build a new home (*nhà phố*, *biệt thự*, *nhà cấp 4*), renovate or expand an existing property (*sửa nhà trọn gói*, *nâng tầng*, *cải tạo*), or commission architectural design or light-commercial builds (*quán cafe*, *nhà xưởng*). They visit to research construction scopes and unit prices, estimate rough budgets, evaluate contractor trustworthiness, and request a free consultation/quote.
- **Secondary — Internal Xây Dựng Minh Duy staff (`/admin/` CMS):** Content contributors, authors, SEO specialists, editors, sales staff, and administrators (`ROLE_CONTRIBUTOR` through `ROLE_SUPER_ADMIN`) who publish and update articles/service pages, maintain SEO health and redirects, manage media and banners, moderate comments, and review inbound quote inquiries.

## Product Purpose

Xây Dựng Minh Duy's web platform is both the company's primary organic lead-generation storefront (`xaydungminhduy.com`) and its internal content/SEO/lead operations system.

- **For prospective clients:** Make it straightforward to understand turnkey construction, structural-shell (*phần thô*), renovation, and design services, estimate preliminary project costs using the online calculator (*Dự Toán Chi Phí Xây Dựng*), review completed projects and construction guides, and initiate direct contact via Hotline, Zalo, Facebook Messenger, or the `/lien-he` form.
- **For the business:** Attract high-intent Vietnamese search traffic, convert visitors into qualified consultation/quote leads, and give internal editorial, SEO, and sales teams reliable tools to maintain rankings, prevent content decay, and follow up on inquiries.

## Positioning

Direct in-house architectural design and construction (*không bán thầu* — no subcontracting), directly supervised by Founder & CEO Lê Xuân Minh, serving TP.HCM and surrounding southern provinces.

## Operating Context

- **Client evaluation workflow:** Prospective clients typically discover the site through Vietnamese search queries for construction or renovation pricing (*báo giá xây nhà trọn gói*, *sửa nhà trọn gói*, *xây dựng phần thô*, *thiết kế kiến trúc*), review unit pricing and project examples across desktop and mobile, test preliminary budgets in the interactive cost calculator, and reach out for an on-site survey and itemized quote via phone Hotline, Zalo, Facebook Messenger, or the contact form. Office hours are Monday–Saturday, 7:30–17:30, with 24/7 hotline/online inquiry channels.
- **Internal CMS workflow:** Staff sign in at `/login` to operate `/admin/`, authoring posts and landing pages with revision history, real-time SEO checklists, internal-link suggestions, content-decay tracking, 301/SEO redirect management, media folders/tags, comment moderation, audit logging, and lead inbox review.

## Capabilities and Constraints

- **Confirmed public capabilities:** Homepage with CMS-configured category blocks, service pricing overview, and commitment highlights; multi-level category listings and service landing pages; articles/guides with search, tags, Q&A schema, ratings, and comments; interactive construction cost calculator (*Dự Toán Chi Phí Xây Dựng*); contact/quote form with reCAPTCHA and email notifications; XML sitemap; floating/persistent Hotline, Zalo, and Messenger contact entry points.
- **Confirmed admin capabilities:** Role-based CMS (`/admin/`) covering dashboard, news/posts, pages, categories, tags, banners, media library, comments, contact leads, SEO redirects, content decay reports, audit logs, system health checks, users, and global settings.
- **Technical and product constraints:**
  - Platform is strictly `web` (responsive desktop and mobile web).
  - Language is Vietnamese only (`vi-VN`).
  - Built on Symfony 6.4, Twig, Webpack Encore, Bootstrap 3 Sass, and jQuery.
  - Must preserve existing SEO URL structures, canonical tags, redirect rules, and JSON-LD structured data (`Organization`, `WebSite`, `HomeAndConstructionBusiness` / `LocalBusiness`, `Person`, `Service`, `CollectionPage`, `BlogPosting`).
- **Explicitly undecided / to-verify product facts (do not assert as verified until confirmed):**
  - **Warranty duration:** Codebase currently conflicts between 5 years (`templates/news/components/listPrices.html.twig`) and 10 years (`templates/form/caculatorcost/caculator.html.twig`).
  - **Homepage milestone stats:** `10+` years of experience, `500+` projects, `100%` customer satisfaction, and `5★` rating (`templates/homepage/index.html.twig`) are unverified.
  - **Hardcoded starting prices:** `5 triệu/m²` (*xây nhà trọn gói*), `2.8 triệu/m²` (*sửa nhà trọn gói*), `3.3 triệu/m²` (*xây dựng phần thô*), and `80K đ/m²` (*thiết kế kiến trúc*) (`templates/news/components/listPrices.html.twig`) are unverified and subject to market updates.

## Brand Commitments

- **Brand name:** Xây Dựng Minh Duy (`xaydungminhduy.com`)
- **Leadership:** Founder & CEO Lê Xuân Minh
- **Location & service area:** Headquartered at 95/121 Đường Lê Văn Lương, P. Tân Hưng, TP.HCM; serving TP.HCM, Bình Dương, Đồng Nai, Long An, Bà Rịa - Vũng Tàu, Tây Ninh, Bình Phước, and Tiền Giang.
- **Core service lines:** Turnkey home construction (*xây nhà trọn gói*), structural-shell construction (*xây nhà phần thô*), finishing works, residential renovation and repair (*sửa nhà trọn gói*, *nâng tầng*, *cải tạo chung cư/nhà cấp 4/mặt tiền*, waterproofing, MEP repair), architectural design (*thiết kế kiến trúc*), plus light-commercial works (*thi công quán cafe*, *nhà xưởng*, *ép cọc bê tông*).
- **Existing brand assets:** Logos in `public/assets/images/logo.png` (dark charcoal + red-orange on transparent), `public/assets/images/logo-footer.png` (all-white on transparent), and `public/assets/images/logo-mobile.png` (all-white MD mark). Keep existing logo files as-is for now (logo color refresh deferred to a later phase).
- **Color & Feng Shui commitment (binding):** Founder/owner birth year is **1988 (Mậu Thìn — Đại Lâm Mộc / Wood element)**. Primary color is pinned to the production signature deep architectural navy **`#1E3A5F`** (Water element — *Thủy sinh Mộc*, nurturing Wood with executive architectural authority) paired with midnight navy (`#11233B`), pure gallery white (`#FFFFFF`), and whisper-cool porcelain (`#F7F9FB`), while avoiding harsh bright orange/red UI blocks (Fire) and noisy discount styling.
- **Visual register & typography commitment:** Standing preference for **Premium Minimalism** (*tối giản sang trọng*) within the upscale Vietnamese modern architecture & construction standard — open gallery whitespace, sharp architectural geometry (`4px–6px` corners), borderless photographic plates, and highly legible self-hosted Vietnamese typography (`Be Vietnam Pro`).
- **Direct contact channels:** Hotline phone, Zalo, Facebook Messenger, email, and `/lien-he`.

## Evidence on Hand

- **Available in repository:**
  - Company logos and brand marks (`public/assets/images/logo.png`, `logo-footer.png`, `logo-mobile.png`, `xaydungminhduy-2.jpg`).
  - Project and service banner photography (`public/assets/images/banner/`).
  - Partner logos (`public/assets/images/partner/`).
  - DMCA validation file and badge integration (`web/dmca-validation.html`, footer setting).
  - Structured business, founder, and service-catalog schema (`src/Schema/SchemaBuilder.php`).
  - Database-backed articles, project posts, comments, and ratings managed via CMS.
- **Absences future work must not fabricate:**
  - Verified customer testimonials, named case-study metrics, or third-party review aggregates.
  - Reconciled warranty policy terms (5 years vs 10 years).
  - Independently verified project count, years-in-operation, or satisfaction percentages.
  - Current-year confirmed unit price tables beyond what the business explicitly updates.

## Product Principles

1. **Lead with direct-execution accountability:** Reinforce Xây Dựng Minh Duy's core commitment—in-house design and construction with no subcontracting (*không bán thầu*) under Founder Lê Xuân Minh—using real project evidence rather than generic contractor claims.
2. **Protect organic SEO equity as core infrastructure:** Preserve URL structures, taxonomy, structured schema, and page performance across every change; search visibility is a primary acquisition channel.
3. **Keep cost estimation and direct consultation low-friction:** Help homeowners move naturally from checking service scopes and running rough calculations to calling, messaging on Zalo/Messenger, or requesting an itemized quote.
4. **Never fabricate or silently reconcile unverified numbers:** Keep warranty terms, starting prices, and company stats marked for business confirmation rather than inventing or harmonizing them without approval.
5. **Serve internal CMS roles with operational clarity:** Keep `/admin/` workflows focused on accurate editorial publishing, SEO hygiene, redirect safety, and timely lead follow-up.
