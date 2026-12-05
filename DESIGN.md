---
name: HargaTani — Koperasi Baru
description: A contemporary Balinese agricultural identity with forest, ivory, citron, and readable working surfaces.
colors:
  forest: "#163e32"
  forest-hover: "#255b48"
  citron: "#ddee79"
  citron-hover: "#e8f5a2"
  ivory: "#f5f3eb"
  paper: "#fffef9"
  ink: "#193c32"
  muted-public: "#546358"
  muted-workspace: "#5e6a61"
  sage: "#e6eddf"
  line-public: "#d5dccf"
  line-workspace: "#d9ded2"
  control-line: "#829086"
  dark-background: "#14251f"
  dark-surface: "#1d3027"
  dark-muted-public: "#c1cebd"
  dark-muted-workspace: "#bbcabd"
  dark-soft-public: "#2b4030"
  dark-soft-workspace: "#293d30"
  dark-line: "#3e5346"
  dark-control-line: "#81958a"
  warning: "#92400e"
  warning-soft: "#fffbeb"
  danger: "#b42318"
  dark-warning: "#f4c983"
  dark-warning-soft: "#3a2d1d"
  dark-danger: "#ffaba5"
  glass-solid: "#f7faf3"
  glass-fill: "#ffffffe0"
  glass-edge: "#ffffffc7"
  glass-muted: "#465b4c"
  glass-line: "#163e3224"
  glass-control-line: "#758b79"
  glass-soft: "#e7eedf"
  glass-danger: "#a52b20"
  glass-warning: "#815016"
  dark-glass-solid: "#eaf1e4"
  dark-glass-fill: "#eaf1e4ed"
  dark-glass-edge: "#ffffff94"
  auth-field: "#ffffffd9"
typography:
  display:
    fontFamily: "Bricolage Grotesque, Plus Jakarta Sans Variable, system-ui, sans-serif"
    fontSize: "clamp(3rem, 5vw, 5.2rem)"
    fontWeight: 650
    lineHeight: 1.04
    letterSpacing: "-0.03em"
  headline:
    fontFamily: "Bricolage Grotesque, Plus Jakarta Sans Variable, system-ui, sans-serif"
    fontSize: "clamp(2.15rem, 3.8vw, 3.5rem)"
    fontWeight: 650
    lineHeight: 1.08
    letterSpacing: "-0.03em"
  page-title:
    fontFamily: "Bricolage Grotesque, Plus Jakarta Sans Variable, system-ui, sans-serif"
    fontSize: "2.25rem"
    fontWeight: 650
    lineHeight: 1.15
    letterSpacing: "-0.025em"
  auth-title:
    fontFamily: "Bricolage Grotesque, Plus Jakarta Sans Variable, system-ui, sans-serif"
    fontSize: "2.5rem"
    fontWeight: 650
    lineHeight: 1.1
    letterSpacing: "-0.025em"
  body:
    fontFamily: "Plus Jakarta Sans Variable, system-ui, sans-serif"
    fontSize: "1rem"
  supporting:
    fontFamily: "Plus Jakarta Sans Variable, system-ui, sans-serif"
    fontSize: "0.9375rem"
    lineHeight: 1.8
  label:
    fontFamily: "Plus Jakarta Sans Variable, system-ui, sans-serif"
    fontSize: "0.875rem"
    fontWeight: 650
  price:
    fontFamily: "Plus Jakarta Sans Variable, system-ui, sans-serif"
    fontSize: "clamp(1.5rem, 2.4vw, 2.125rem)"
    fontWeight: 700
    lineHeight: 1.25
    letterSpacing: "-0.025em"
rounded:
  control: "0.5rem"
  image: "0.75rem"
  panel: "0.875rem"
  glass-card: "1rem"
  pill: "9999px"
spacing:
  compact: "0.5rem"
  control-gap: "0.75rem"
  base: "1rem"
  form-gap: "1.25rem"
  comfortable: "1.5rem"
  section-gap: "2rem"
  auth-inset: "2.5rem"
components:
  button-primary:
    backgroundColor: "{colors.forest}"
    textColor: "{colors.paper}"
    rounded: "{rounded.control}"
    padding: "0.82rem 1.25rem"
    typography: "{typography.label}"
  button-primary-hover:
    backgroundColor: "{colors.forest-hover}"
  button-citron:
    backgroundColor: "{colors.citron}"
    textColor: "{colors.forest}"
    rounded: "{rounded.control}"
    padding: "0.82rem 1.25rem"
    typography: "{typography.label}"
  button-secondary:
    backgroundColor: "{colors.paper}"
    textColor: "{colors.ink}"
    rounded: "{rounded.control}"
    padding: "0.82rem 1.25rem"
    typography: "{typography.label}"
  auth-input:
    backgroundColor: "{colors.auth-field}"
    textColor: "{colors.forest}"
    rounded: "{rounded.control}"
    height: "3.25rem"
    typography: "{typography.body}"
  photographic-glass:
    backgroundColor: "{colors.glass-fill}"
    textColor: "{colors.forest}"
    rounded: "{rounded.glass-card}"
  photographic-glass-dark:
    backgroundColor: "{colors.dark-glass-fill}"
    textColor: "{colors.forest}"
  public-navigation:
    backgroundColor: "{colors.glass-fill}"
    textColor: "{colors.forest}"
    rounded: "{rounded.glass-card}"
    height: "68px"
    padding: "0 1.5rem"
  workspace-panel:
    backgroundColor: "{colors.paper}"
    textColor: "{colors.ink}"
    rounded: "{rounded.panel}"
  product-card:
    backgroundColor: "{colors.paper}"
    textColor: "{colors.ink}"
    rounded: "{rounded.glass-card}"
  sold-out-chip:
    backgroundColor: "{colors.warning-soft}"
    textColor: "{colors.warning}"
    rounded: "{rounded.pill}"
    padding: "0.25rem 0.625rem"
---

# Design System: HargaTani

## Overview

**Creative North Star: "Koperasi Baru"**

A contemporary Balinese agricultural identity: grounded forest green, warm ivory, and bright citron pair with confident editorial headings and natural agricultural imagery. The leaf/terrace mark ties the public website, authentication, and working application together. Use the existing colored lockup on pale backgrounds and its white treatment over dark surfaces and photography.

Public storytelling has generous open sections; working screens keep a quieter, denser rhythm. White glass is a shared material for public navigation, the photographic market board, journey caption, and authentication panel and toolbar. Its forest ink stays dark in both surrounding themes. Task panels and tables use opaque surfaces, borders, and clear numeric alignment.

This records the built shared identity, landing, authentication, public navigation, and workspace shell. Existing market, catalog, calculator, orders, settings, and role dashboards inherit those shared styles; this is not a claim that every role-specific layout has been individually remade. Sources are `resources/css/{app,landing,home,auth,workspace,market}.css`, the public/auth/app layouts, `welcome.blade.php`, and the catalog product card. The older default palette in `app.css` is overridden by the active surface scopes; do not treat it as the replacement identity.

**Key Characteristics:**
- Forest and ivory foundations with purposeful citron emphasis.
- Bricolage editorial headings and Plus Jakarta controls and data.
- Open public sections, dependable working density.
- Pearl white glass with forest ink, opaque transaction surfaces.
- An existing leaf/terrace identity and disclosed AI editorial imagery.

## Colors

The palette brings leafy darks and warm paper together with a fresh citron accent. Frontmatter lists literal built values; semantic assignments change by theme and surface.

### Primary
- **Forest:** primary light-mode buttons, brand ink, dark photographic framing, and text on citron.
- **Citron:** landing emphasis, selected commodity choice, active workspace item, and the primary action/focus color in dark mode.
- **Forest Hover / Citron Hover:** semantic primary hover states. The landing's fixed citron hero button has its own brighter hover (`#eafa9f`).

### Neutral
- **Ivory / Paper:** page background and raised opaque surface; dark mode maps them to Dark Background / Dark Surface.
- **Ink:** primary light-mode text; dark mode uses Ivory.
- **Sage:** soft sections and hover treatments. Dark Public Soft and Dark Workspace Soft are intentionally separate scoped values.
- **Muted Public / Muted Workspace:** supporting text. Public lines use Line Public; workspace/auth use Line Workspace. These are existing scoped differences, not interchangeable new palette families.
- **Control Line:** stronger input stroke, with a distinct dark value. Dark Line defines quiet structural boundaries.
- **Glass Solid / Fill / Edge:** shared pearl material for navigation, market board, journey caption, and authentication. Dark Glass variants retain the pale surface in a dark surrounding theme. Forest remains its primary ink; Glass Muted supplies units, dates, source notes, and supporting copy. Glass Line and Glass Control Line preserve readable dividers and fields; Glass Soft supports its hover states.
- **Auth Field:** a near-opaque white field within shared glass in both themes. Glass Danger and Glass Warning supply the local invalid and warning states without borrowing dark-surrounding colors.
- **Warning / Danger:** status and invalid field feedback, with explicit dark counterparts. Warning Soft supports sold-out and warning badges. These status colors retain the base application's meaning.

**The Semantic Theme Rule.** Use the active surface's semantic properties for ordinary controls and copy. Shared white glass keeps forest ink and forest primary controls in both themes; preserve fixed forest/citron pairs in photographic or citron-filled compositions.

## Typography

**Display Font:** locally hosted Bricolage Grotesque, falling back to Plus Jakarta Sans Variable and system sans-serif.
**Body Font:** locally bundled Plus Jakarta Sans Variable, with system sans-serif fallback.

**Character:** Warm, substantial display lettering gives the public identity its editorial voice. Clear sans-serif labels, restrained weights, and tabular numbers keep prices and tasks legible. There is no separate monospace face.

### Hierarchy
- **Display:** landing headline uses the frontmatter display role; below 768px it becomes `clamp(2.35rem, 9.7vw, 3.5rem)` with `1.06` leading.
- **Headline:** public section headings use the headline role, becoming `2.25rem` below 768px.
- **Page title:** workspace uses the page-title role, becoming `1.875rem` below 1024px. Existing market titles remain Plus Jakarta, `clamp(1.9rem, 3vw, 2.7rem)`, weight `750`, leading `1.18`; they are not silently normalized to display type.
- **Authentication:** form title uses auth-title, becoming `2rem` below 480px. Landscape story text is `clamp(2.75rem, 4.6vw, 4.5rem)`, weight `650`, leading `1.03`.
- **Body / supporting:** fields use the body role; public explanatory paragraphs commonly use supporting. Landing lead is `clamp(1rem, 1.5vw, 1.25rem)` with `1.6` leading and a `35rem` maximum width.
- **Label / data:** public navigation and buttons use label. Auth labels are `0.9375rem` and weight `600`. Price-board figures use price; dates and source notes remain adjacent at `0.8125rem` and `0.75rem` respectively. Mobile source notes reduce to `0.625rem`.

**The Price Context Rule.** Price hierarchy includes its unit, observation date, source, and stale/empty state. Use tabular numerals for prices, table data, and working inputs; a large amount must not erase its meaning.

## Layout

Public content uses a centered `82rem` maximum container with fluid gutters (`clamp(2rem, 8vw, 8rem)` total subtraction). Below 768px the container has `1rem` side gutters. Shared public header is a floating sticky glass bar, `68px` tall with a `16px` top offset and vertical margin, fluid horizontal margins (`clamp(1rem, 3vw, 3rem)`), and `1.5rem` horizontal padding. It overlays the home photograph; navigation collapses below 1100px. Header and secondary link targets are at least `44px`; main public buttons are at least `48px`.

Landing sections use fluid vertical padding, typically `clamp(3.5rem, 6vw, 6rem)`. Editorial layouts use asymmetric columns and natural document flow. Three market observations share one continuous board; below 768px they become rows. Commodity choice and content move from side-by-side into a single column. Mobile uses a `410px` opening image crop with copy following in normal flow. The photographic journey pairs a landscape frame with an overlapping commodity detail and a pale caption; its media and ordered steps stack below 768px.

Authentication fills at least `100svh` with a fixed landscape behind a two-column story/form layout. The form is at most `31rem` wide with `2.5rem` padding. Below 1024px the story is hidden and the panel is centered; below 480px its padding is `1.75rem 1.25rem`. The page can scroll naturally for tall forms.

Workspace uses a fixed `16rem` sidebar and a `4.5rem` header. Main content aligns after the sidebar. Below 1024px the sidebar becomes an off-canvas panel, at most `19rem` or the viewport minus `3.5rem`; main content no longer reserves desktop sidebar space. Dashboard metrics and buyer summaries use divided rows rather than a stack of floating cards. Working table rows retain spacious vertical padding (`1rem` headings, `1.1rem` cells).

Spacing is a small repeated vocabulary, not a claimed exhaustive mathematical scale: compact gaps, base gaps, comfortable panel insets, and larger editorial section gaps are listed in frontmatter.

## Elevation & Depth

Most working depth comes from warm tonal layering and fine borders. Workspace rounded panels and landing product cards suppress box shadows. Shared white glass uses a thin luminous edge, `blur(22px) saturate(115%)`, and a quiet ambient shadow (`0 12px 36px #092b1a18`, or `0 12px 36px #03190f33` in dark surroundings). Its pale solid background exists before backdrop-filter enhancement; reduced-transparency mode restores that opaque surface. Authentication uses this same shared material rather than a separate dark form panel.

**The Readable Glass Rule.** Use shared pale glass for public navigation and photographic overlays, with fixed forest ink, readable field fill, and a solid fallback. Tables and transaction panels keep the existing opaque working treatment.

Motion is optional enhancement. Commodity selection reveals its photo panel over `320ms` with `cubic-bezier(.16,1,.3,1)`, opacity from `.75`, and `6px` vertical travel. Desktop hero depth uses a named parent view timeline with a `48px` travel range and is disabled on mobile. The paired journey photographs follow a shared parent view timeline in opposite shallow directions: landscape `24px` total travel at `1.06` scale, detail `16px` at `1.1` scale. These effects run only without a reduced-motion preference and with timeline support; the full static composition is the baseline. The journey follows native scroll with no pinning, scroll interception, or Three.js. Workspace drawer transition remains `180ms ease-out`, also gated by motion preference.

## Shapes

Controls have restrained rounded corners; task panels are slightly softer; glass panels and product cards use a fuller radius. The frontmatter records these distinct roles rather than forcing one radius everywhere. Commodity photography uses the image radius. Product image corners inherit the task-panel radius while its outer card remains `1rem`; this is the current built combination. Sold-out badges are pills on landing cards and small rounded rectangles on catalog cards. Circular step numbers and compact icon circles are local motifs, not a universal card silhouette.

## Components

### Buttons

Confident, simple actions with familiar control shapes. Public filled primary buttons use forest on light surfaces and semantic citron in dark mode. Inside shared pale glass, primary controls retain forest fill and paper text in both themes. The landing opening has a fixed citron variant; the citron closing section uses a forest button. Secondary buttons use the surface color and a fine line. Public button padding is `0.82rem 1.25rem`; shared navigation buttons may retain a `44px` minimum instead of the main `48px` minimum. Auth submit is full width and `3.25rem` high. Hover changes fill; text actions underline and retain `48px` targets on the landing. Public focus is a `3px` outline offset `4px`; workspace/auth focus is `3px` offset `3px`.

### Chips

Status is brief and explicit. Sold-out chips use warning text on Warning Soft, with theme-aware equivalents. Catalog sold-out chips use a small rectangle and sit over the actual product photo; landing sold-out chips are pills in the metadata row. Existing market-unit chips use the active soft background and forest text. The commodity selector is a native radio group with full-width selectable rows, citron selected fill, and a visible focus-within outline; it is not a decorative tag collection.

### Cards / Containers

Product cards use an opaque surface, a thin line, real product photography, price per kilogram, stock, district, and farmer identity. Padding is `1.2rem`. Landing photos are `16:10`; catalog photos are `4:3`. Catalog hover may add a border/shadow and a small motion-safe lift; landing cards remain quieter. Empty harvest content uses a soft, clearly explained illustration region rather than a fake listing. Workspace empty states share an opaque panel, a soft square icon, a short explanation, and an optional next action.

### Inputs / Fields

Authentication fields have a `3.25rem` minimum height, `1rem` start padding, the control radius, Glass Control Line stroke, and near-opaque Auth Field fill. Forest ink and primary focus remain fixed inside glass in both themes; invalid inputs and errors use Glass Danger. Auth password visibility, remember-account, and recovery/registration targets are `44px`. Shared Flux controls elsewhere keep a `44px` minimum. Existing market selects retain their local `2.85rem` height and `0.65rem` radius; do not claim every field has the auth dimensions.

Within the pale auth panel, the remember-account indicator has a visible `1.5px` muted-forest stroke (`#526f59`) and paper fill; its checked state uses forest fill and a paper tick. Password visibility uses Glass Muted at rest and forest on hover. These local controls retain dark ink in either surrounding theme.

### Navigation

Public desktop links are centered, weight `650`, with underlined hover/current state in a floating white-glass bar. The existing colored logo stays visible against that pale bar in both themes; footer and auth topbar retain the white lockup over dark photography. The mobile menu uses Glass Solid and forest ink, supports Escape and returns keyboard focus to the trigger. Workspace links are at least `46px`, with soft hover and a fixed citron/forest current item. Its mobile drawer traps focus while open, closes on Escape/backdrop, and returns focus to the trigger. Keep the supplied SVG icon system and accessible names; theme state is exposed by the actual toggle.

### Photographic Market Board / Authentication Glass

The market board keeps three sourced, dated observations together with internal dividers; mobile replaces columns with rows. It has one glass perimeter, with forest values and muted forest units, dates, and source notes. The auth panel shares its pale material, blur, and ambient depth in both surrounding themes. Preserve the solid fallback and reduced-transparency treatment. The journey caption uses this same glass over the landscape; photographs remain separate framed images with visible AI disclosure and a complete static reduced-motion state.

### Workspace continuity

The monitoring and calculator surfaces reuse the opaque working panels, pale navigation glass, forest ink, and shared page headings. A price-tools tab bar links monitoring, chart history, regional comparison, and the calculator. The monitoring table becomes divided rows on phones so price, observation date, change, status, and favorite remain visible. Regional comparisons retain a horizontally scrollable table with a named region and date. Optional filters and conversion inputs use native details elements. The calculator separates editable assumptions from computed outcomes, has explicit empty/error/updating states, and presents AI changes for review before they enter the form. Controls remain at least 44px and do not depend on motion.

Authenticated catalog, product detail, market prices, calculator, and checkout retain the workspace navigation used by dashboards, product management, orders, and settings. Guests retain public navigation. Shared page headings wrap actions below the title when space is limited. Buyer and role dashboard summaries group related counts inside one opaque surface with internal dividers; narrow phones turn them into rows. Catalog columns respond to the available content width, including the space occupied by the sidebar. Catalog filters reuse the searchable market selector while retaining native select values and GET submission. The workspace header uses pale glass and forest text in either theme; working panels and dense information stay opaque. Mobile navigation returns focus after closing and respects reduced motion.

### Photographic landing motion

Landing motion stays in `home-motion.css` and `home-motion.js`; GSAP and ScrollTrigger are loaded dynamically only on the landing page. Inspired by the photographic pacing and overlapping panels observed on Lassie, the heading arrives in two lines with a separate price-board entrance, while the panorama moves behind it. The commodity photograph pans within its frame. The three photographic journey panels briefly overlap on sufficiently tall desktops. The chosen commodity carries into both the first panel's photograph and its actual dated reference through native radio state and CSS, including without JavaScript. Price values remain stationary. Catalogue content has a bounded entrance; the terrace frame opens above the citron action. Utility, forms, guidance and FAQ remain quiet.

The focal finale is the four-person team section before the footer. A sticky desktop introduction and active-name navigation orient readers while each normal-flow portrait opens from its frame, settles upright and reveals an overlapping white glass identity panel. Phone portraits stay upright and copy does not move laterally; the introduction follows normal flow. Photos, names, NIM and development roles come from four fixed admin-managed slots. Missing identities and images have explicit empty states; no stock people or invented biographies are published. Long text wraps in profiles, while the index limits each name to two visual lines and retains its full accessible name. The admin editor uses opaque working surfaces, clear labels, bounded raster-photo upload, preview and per-slot validation.

Mobile, short desktop viewports, reduced motion and disabled JavaScript preserve readable normal-flow content. Reduced motion removes spatial transitions and preserves current-member feedback. Keyboard focus exposes journey actions; member anchors target visible profiles. Scoped GSAP matchMedia contexts revert on preference changes and navigation; triggers refresh after layout and commodity changes. Scroll remains native without wheel interception or a separate smoothing engine. Existing photographs, logo and typography remain; no Three.js, video or fabricated figures. This refines the existing page identity rather than claiming a new-site fingerprint.

## Do's and Don'ts

### News reading surfaces

Agricultural news extends the existing editorial identity in Read mode: forest/ivory surfaces, the local display face for headlines, and opaque panels for source excerpts, qualitative AI explanations and real PIHPS figures. A featured headline leads its photograph; compact rows carry remaining stories. On phones, native details groups the filters so the latest headline remains easy to reach. The same searchable selector and role navigation used elsewhere are retained. Publisher attribution, publication time in WITA and original-article links precede analysis; dates are not relabelled as collection time.

Source snippets, AI mechanisms and actual retail references are visually separate. AI uncertainty and regional limitations remain readable, with no invented numerical forecasts. Matching references show crop variant, Rp/kg and observation date; unavailable crop prices have explicit absence states. Loading and provider failures keep the source and existing result visible. The news reading pages stay quiet. The home teaser is a native horizontal snap rail, showing three stories on desktop, two on tablet and one with a next-story glimpse on phones. A slow, single-story automatic advance stops on hover, keyboard focus, manual use, hidden tabs or leaving the viewport. Visible pause/play and arrow controls remain stationary. Reduced motion disables autoplay and uses instant manual navigation; without JavaScript the entire rail remains scrollable. The existing closing and real team finale follow it. Photographs come from publisher feeds with source credit; missing/failed photos use a labelled local agricultural illustration. No illustration is presented as a photo of the reported event. Actual team profiles and portraits are versioned in the project and imported without overwriting existing local identities.

### Do:
- **Do** reuse the existing leaf/terrace lockup, colored over pale surfaces and white over dark photography.
- **Do** use scoped semantic colors so public, workspace, and authentication themes retain their built contrast.
- **Do** preserve price units, dates, source notes, stale states, and honest empty states alongside the visual hierarchy.
- **Do** keep controls keyboard-operable, focus visible, and touch targets at least 44px.
- **Do** preserve reduced-motion and reduced-transparency fallbacks.
- **Do** label generated editorial imagery as AI illustration and retain its provenance in `.impeccable/generated-assets/manifest.json`.

### Don't:
- **Don't** use generated editorial scenes as real farmer identities or product listing photographs.
- **Don't** spread photographic glass into opaque working tables and transaction panels.
- **Don't** remove native field behavior, validation, permissions, or route destinations to achieve a visual effect.
- **Don't** invent prices, stock, testimonials, or transaction claims to fill an empty composition.
- **Don't** promote retained legacy eyebrow styles or older decorative landing motifs into new shared rules merely because their unused CSS remains.
