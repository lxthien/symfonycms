---
name: Xây Dựng Minh Duy
description: Phong cách tối giản sang trọng (Premium Minimalism) với sắc xanh kiến trúc #1E3A5F (Thủy sinh Mộc — 1988 Mậu Thìn) và phông chữ Be Vietnam Pro.
colors:
  navy-primary: "#1e3a5f"
  navy-deep: "#11233b"
  navy-darker: "#0c192a"
  navy-hover: "#152c49"
  navy-accent: "#2c5282"
  navy-tint: "#eef2f7"
  obsidian-ink: "#0e1724"
  ink-muted: "#526071"
  gallery-white: "#ffffff"
  porcelain-alt: "#f7f9fb"
  border-hairline: "#e3e8ef"
  border-strong: "#cbd5e1"
  ink-on-dark: "#f8fafc"
  ink-on-dark-muted: "#b8c7db"
  champagne-accent: "#c9a96e"
  champagne-soft: "#eadbc0"
typography:
  display:
    fontFamily: "Playfair Display, serif"
    fontSize: "58px"
    fontWeight: 500
    lineHeight: 1.1
    letterSpacing: "-0.015em"
  headline:
    fontFamily: "Be Vietnam Pro, -apple-system, BlinkMacSystemFont, Segoe UI, sans-serif"
    fontSize: "34px"
    fontWeight: 700
    lineHeight: 1.22
    letterSpacing: "-0.025em"
  title:
    fontFamily: "Be Vietnam Pro, -apple-system, BlinkMacSystemFont, Segoe UI, sans-serif"
    fontSize: "19px"
    fontWeight: 700
    lineHeight: 1.3
    letterSpacing: "-0.02em"
  body:
    fontFamily: "Be Vietnam Pro, -apple-system, BlinkMacSystemFont, Segoe UI, sans-serif"
    fontSize: "16px"
    fontWeight: 400
    lineHeight: 1.68
    letterSpacing: "0em"
  label:
    fontFamily: "Be Vietnam Pro, -apple-system, BlinkMacSystemFont, Segoe UI, sans-serif"
    fontSize: "13.5px"
    fontWeight: 600
    lineHeight: 1.4
    letterSpacing: "0.01em"
rounded:
  sm: "4px"
  md: "5px"
  lg: "6px"
  pill: "999px"
spacing:
  xs: "8px"
  sm: "14px"
  md: "24px"
  lg: "48px"
  xl: "96px"
components:
  button-primary:
    backgroundColor: "{colors.navy-primary}"
    textColor: "{colors.gallery-white}"
    rounded: "{rounded.md}"
    padding: "0 26px"
    height: "48px"
  button-light-on-navy:
    backgroundColor: "{colors.gallery-white}"
    textColor: "{colors.navy-deep}"
    rounded: "{rounded.md}"
    padding: "0 26px"
    height: "48px"
  button-outline-light:
    backgroundColor: "transparent"
    textColor: "{colors.ink-on-dark}"
    rounded: "{rounded.md}"
    padding: "0 26px"
    height: "48px"
---

# Design System: Xây Dựng Minh Duy

## Overview

**Creative North Star: "Architectural Gallery Minimalism"**

Xây Dựng Minh Duy's visual system embodies **Premium Minimalism** (*tối giản sang trọng*) anchored on the company's production signature deep architectural navy **`#1E3A5F`** — aligning naturally with **Thủy sinh Mộc** (Water nurturing Wood for the 1988 Mậu Thìn / Đại Lâm Mộc founder) while projecting unmistakable executive authority and construction permanence.

Unnecessary visual chrome, heavy card containers, noisy promotional stickers, and safety-orange accents are stripped away. Pure gallery white (`#FFFFFF`) and whisper-light porcelain (`#F7F9FB`) create generous architectural breathing room so completed Minh Duy buildings, real on-site engineering photography, and crisp self-hosted `Be Vietnam Pro` typography command full attention.

**Key Characteristics:**
- **Production `#1E3A5F` Architectural Navy anchor:** Deep, confident navy (`#1E3A5F`, `#11233B`, `#0C192A`) paired with expansive gallery white (`#FFFFFF`) and pure white primary buttons over dark sections.
- **Open gallery minimalism:** Borderless photographic service plates, hairline-divided headers, top-ruled chronological workflow columns, and razor-sharp `4px–6px` architectural corners.
- **Preserved brand assets:** Original `logo.png` on crisp white header; monochrome white `logo-mobile.png` and `logo-footer.png` on deep navy surfaces.
- **Self-hosted Vietnamese clarity:** `Be Vietnam Pro` (400/500/600/700, full Vietnamese WOFF2 subsets) with tabular numerals (`tabular-nums`) for Hotline and floor-area calculations.

## Colors

A disciplined two-register palette pairing authoritative deep architectural navy (Thủy) with pure gallery white neutrals.

### Primary
- **Deep Architectural Navy** (`#1E3A5F`): Production signature color used for navigation bar, hero field, direct-execution proof section, light-surface primary buttons, and active links.
- **Midnight Navy** (`#11233B`): Deep anchor for top utility strip, hero gradient origin, closing consultation band, and high-contrast ink on white hero CTAs.
- **Deepest Navy** (`#0C192A`): Calm dark foundation for the site footer.

### Secondary
- **Architectural Slate Blue** (`#2C5282`): Subtle hover refinement on interactive accents.
- **Navy Tint** (`#EEF2F7`): Soft photographic placeholder and subtle hover wash.

### Neutral
- **Pure Gallery White** (`#FFFFFF`): Primary page ground and high-contrast primary buttons over dark navy sections.
- **Cool Porcelain** (`#F7F9FB`): Whisper-subtle alternating section ground (process timeline and alternating CMS blocks).
- **Obsidian Navy Ink** (`#0E1724`): Primary headings and editorial text (>16:1 contrast on white).
- **Architectural Slate Ink** (`#526071`): Secondary body descriptions (>6.2:1 contrast on white).
- **Hairline Border** (`#E3E8EF`): 1px architectural divider rules across section heads and header seams.
- **On-Dark Ink** (`#F8FAFC` / `#B8C7DB`): Primary and navy-tinted secondary text on dark navy surfaces.

### Named Rules
**The Restraint Rule.** Keep surfaces strictly within `#1E3A5F` navy, `#11233B` midnight navy, `#FFFFFF` gallery white, and `#F7F9FB` porcelain — never dilute authority with bright orange, flashy badges, or decorative gradients.

**The Open-Plate Rule.** Showcase services, projects, and editorial articles as borderless photographic plates separated by whitespace (`30px–36px` grid gaps) rather than enclosing every item inside shadowed boxes.

## Typography

**Display & Body Font:** `Be Vietnam Pro` (self-hosted WOFF2 with explicit `vietnamese`, `latin-ext`, and `latin` subsets)

**Character:** Modern geometric Vietnamese sans-serif engineered for crisp stacked diacritics, generous reading rhythm, and calm luxury authority without uppercase condensed shouting.

### Hierarchy
- **Display** (`700`, `clamp(34px, 3.5vw, 50px)`, line-height `1.14`, tracking `-0.03em`): Sole homepage H1 thesis in the hero.
- **Headline** (`700`, `clamp(25px, 2.3vw, 34px)`, line-height `1.22`, tracking `-0.025em`): Major section headings separated from content by a crisp 1px hairline.
- **Title** (`700`, `18px–19px`, line-height `1.3`): Service, project, and workflow step titles.
- **Body** (`400`, `16px`, line-height `1.68`, measure `52–64ch`): Effortless Vietnamese reading copy.
- **Label** (`500–600`, `12px–14px`, line-height `1.4`): Navigation, form labels, captions, and links.

## Layout

Built on **Tailwind CSS v4** (`public/assets/css/tailwind.home.css` → `public/build/css/home.css`, zero Bootstrap/jQuery) with a centered `max-w-7xl` (`1280px`) architectural container and generous vertical cadence (`80px–112px` desktop section padding, `64px–80px` mobile).

- **Navigation:** Single-row `76px` unified enterprise header (`templates/layout/site_header.html.twig`) driven 100% by KnpMenu `main_menu` via custom Tailwind templates (`templates/menu/tailwind_desktop.html.twig` and `templates/menu/tailwind_mobile.html.twig`), with compact search popover, primary CTA, and slide-over mobile accordion drawer — overlay-to-frosted-white on Homepage, solid frosted-white sticky on all Inner Pages (`public/build/css/nav.css`).
- **Hero:** Full-bleed cinematic architectural frame (`min-h-[88vh] lg:min-h-[92vh]`) with directional `#0B1829 → #1E3A5F` scrim, sole H1 thesis, high-contrast white primary CTA + glass outline CTA, and bottom corporate credentials strip.
- **Capabilities Showcase:** Interactive 4-item vertical tablist cross-fading large `16:11` real Minh Duy architectural & construction photography.
- **Project Portfolio:** Asymmetric 5-project monograph (`2+1` top row, `1+1+1` second row, zero orphan cards) with live category filter pills.
- **Scale Estimator & Journal:** Dedicated interactive slider/input floor-area estimator (`#11233B` dark architectural module) and a single compact tabbed 3-item Architectural Journal section replacing multi-grid blog clutter.

## Elevation & Depth

Flat-by-default architectural minimalism: structure is communicated through **tonal alternation (`#FFFFFF` / `#F7F9FB` / `#1E3A5F`) and 1px hairline rules (`#E3E8EF`)**. Shadows appear only on floating navigation dropdowns and persistent scroll/contact controls (`0 8px 24px rgba(14, 23, 36, 0.08)`).

## Shapes

Crisp, disciplined architectural corners (`4px–6px` radius across buttons, inputs, and photographic frames) that communicate structural precision and luxury restraint. Pill shape (`999px`) is reserved solely for the compact scrolled desktop hotline trigger.

## Components

### Buttons
- **Shape:** Architectural rectangle (`5px` radius, `48px` height on hero/primary actions, `42px` in header/estimator).
- **Light-on-Navy Primary:** Pure `#FFFFFF` fill with `#11233B` bold text on dark navy surfaces.
- **Navy Primary (on Light):** `#1E3A5F` fill with `#FFFFFF` text, shifting to `#152C49` on hover.
- **Outline Light:** Transparent with `1px solid rgba(248, 250, 252, 0.36)` border on dark navy grounds.

### Open Gallery Plates
- Borderless `4:3` photographic frame (`5px` radius, subtle `scale(1.035)` hover zoom), generous `18px–20px` gap below media, bold title shifting to `#1E3A5F` on hover, concise excerpt, and hairline arrow link.

### Top-Ruled Chronological Process
- 4 open columns capped with a `2px solid #1E3A5F` top bar and clean tabular numerals (`01`–`04`) — zero boxed cards.

## Do's and Don'ts

### Do:
- **Do** keep `#1E3A5F` as the authoritative brand anchor paired with generous `#FFFFFF` / `#F7F9FB` whitespace.
- **Do** use real, watermark-free Minh Duy architecture and on-site engineering photography.
- **Do** keep all phone numbers and dimensions in `tabular-nums` (`Be Vietnam Pro`).

### Don't:
- **Don't** add boxed card outlines around every service/article/step, heavy drop shadows, diagonal promotional ribbons, or bright orange accents.
- **Don't** place eyebrow/kicker labels above headings or publish unverified numeric counters/prices.
