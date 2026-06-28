# Post-Publication Checklist

**Run:** `2026-06-28__acbp-post-publish-success-review`  
**Customer:** Fresco Cafe (`fresco.cafe`)  
**Applies to:** Every article published via ACBP  
**Current article:** M1.1 — `מדריך: מארז טעימות קפה` (post 10940, slug `maraz-cafe`)

---

## 1. WordPress Publication Verification

| Check | How to verify | Expected |
|-------|--------------|---------|
| Post status | WP Admin → Posts, or `GET /wp-json/wp/v2/posts/10940` | `publish` |
| Correct category | REST: `categories` field includes 97 | category 97 (`articles`) |
| Slug / permalink | Public URL: `https://fresco.cafe/maraz-cafe/` | 200 OK |
| Author / date | REST: `author`, `date` | Expected author, correct publish date |
| No duplicate draft published | Search posts by title, check only 10940 is `publish` | Only 10940 publish |
| Public URL HTTP status | `curl -o /dev/null -w "%{http_code}" https://fresco.cafe/maraz-cafe/` | 200 |
| No cache/template mismatch | View page source — no raw shortcode or template tag visible | Clean render |
| Post 10939 not published | REST: `GET /wp-json/wp/v2/posts/10939` | `trash` or 404 |

## 2. SEO Verification

| Check | How to verify | Expected |
|-------|--------------|---------|
| SEO title (Yoast) | Page `<title>` tag | Contains focus keyphrase |
| Meta description | `<meta name="description">` | 120–160 chars, includes keyphrase |
| Focus keyphrase | Yoast panel in WP Admin | `מארז טעימות קפה` set |
| H1 | Page source: single `<h1>` | Article title |
| H2 structure | Page source | Structured sub-headings present |
| Keyphrase in intro | First 100 words of body | `מארז טעימות קפה` appears naturally |
| Internal links | Page source: anchor tags | Min 1–2 links to Fresco product/category pages |
| Image alt text | `<img alt="...">` on article images | Non-empty, descriptive |
| Canonical URL | `<link rel="canonical">` | Matches article URL, no trailing params |
| No noindex | `<meta name="robots">` | Does NOT contain `noindex` |
| Sitemap | `https://fresco.cafe/sitemap.xml` or Yoast sitemap | Article URL listed |

## 3. AEO / Answer-Engine Verification

| Check | How to verify | Expected |
|-------|--------------|---------|
| Direct answer near top | Read article intro | Answers target query in first 2–3 sentences |
| Structured sections | H2/H3 hierarchy | Clear logical sections |
| FAQ or Q&A block | Page source / render | Present where appropriate |
| Summary / conclusion | Article end | Practical takeaway present |
| Entity clarity | Body text | `Fresco`, coffee product types, category terms explicit |
| Buyer-oriented format | Tone | Guides purchasing decision, not generic |

## 4. Reader / Persona Verification

| Check | How to verify | Expected |
|-------|--------------|---------|
| Speaks to target reader | Read article | Coffee buyer, gift purchaser, or sampler — matches persona |
| Native Hebrew quality | Read full text | Idiomatic, not translated-sounding |
| No generic AI tone | Read article | No vague filler, no „as an AI" phrasing |
| Practical buying guidance | Read article | Specific tasting notes, preparation, value comparison |
| Clear CTA | Article end or inline | Link or reference to Fresco product/collection |
| No irrelevant filler | Length vs. substance | Every section adds value |

## 5. Technical / Render Verification

| Check | How to verify | Expected |
|-------|--------------|---------|
| Desktop render | Browser desktop view | Full layout, no broken elements |
| Mobile render | Browser mobile emulation or device | Responsive layout |
| Header navigation | Public site header | `מאמרים` menu item visible and links to `/category/articles/` |
| Archive / category page | `https://fresco.cafe/category/articles/` | 200 OK, article card visible |
| Breadcrumbs | Page render | If present, correct path shown |
| Product links | Click CTA links in article | 200 OK, correct product page |
| Related articles | If implemented | Links to other published articles |
| No CSS/shortcode debris | View page source | No raw `[shortcode]`, no inline `<style>` in body |
| Grid style in head | Archive `<head>` | `<style id="acb-fresco-articles-archive">` present |

## 6. Measurement Baseline

Record all of the following at publish time:

| Field | Value (fill at publish) |
|-------|------------------------|
| Article URL | `https://fresco.cafe/maraz-cafe/` |
| Publish date/time (UTC) | ___ |
| Focus keyphrase | `מארז טעימות קפה` |
| Category | articles / 97 |
| Language | Hebrew |
| Initial indexed state | Not indexed / Indexed (check GSC if credentials available) |
| Search Console property | `https://fresco.cafe/` (if credentials available) |
| Analytics view | If GA4 connected |
| WooCommerce CTA destination | Fresco coffee sampler/collection product page URL |
| Before-state organic traffic | Record from GSC if available |
| Post ID | 10940 |
| Connector version at publish | v1.2.1 |

## 7. Success Measurement Windows

| Window | What to check | Tool |
|--------|--------------|------|
| Same day | 200 OK, render correct, header/archive visible, no cache issues | curl + browser |
| 7 days | Indexed in Google? Crawled? GSC Coverage report | GSC (if credentials) |
| 14 days | Query impressions, early clicks, avg. position | GSC Performance |
| 30 days | Organic sessions to article, article-assisted product visits, WooCommerce conversions | GA4 + GSC |
| 60–90 days | Ranking trend for `מארז טעימות קפה`, revenue contribution, internal-link CTR | GSC + GA4 + WooCommerce reports |

**Note:** GSC/GA4 access requires operator credentials (`WP_ADMIN_USER`, GA property ID). If unavailable, mark measurement as `BLOCKED_NEEDS_OPERATOR_INPUTS`.

## 8. Correct / Improve Loop

If success signals are weak at any measurement window, apply the following corrective actions in order of cost:

1. **Quick wins (no re-approval needed):**
   - Improve Yoast SEO title / meta description.
   - Improve article intro to answer query more directly.
   - Add or improve FAQ section.
   - Add 1–2 relevant internal links to Fresco product pages.
   - Add or improve product/category CTAs.
   - Add missing image alt text.

2. **Content revision (requires editorial review):**
   - Rewrite intro for better AEO answer format.
   - Improve Hebrew readability and naturalness.
   - Add missing coffee-type / product entity context.
   - Restructure H2/H3 to match query intent better.

3. **Technical fixes (requires connector/WP access):**
   - Fix mobile/render/header issues after cache purge.
   - Fix broken product/CTA links.
   - Submit URL for re-indexing if available via GSC API.

4. **Cluster expansion (next article cycle):**
   - Add a follow-up article on a related keyphrase.
   - Interlink new article with this one.
   - Build topical authority in the `מאמרים` category.

5. **If ranking is stuck after 90 days:**
   - Audit backlink profile.
   - Check competitor content for this query.
   - Consider refreshing article with updated product data.
   - Consider schema markup (Article, FAQPage, Product).
