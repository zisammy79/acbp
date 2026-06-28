#!/usr/bin/env python3
"""
ACBP Post-Publish Article Success Reviewer

Checks a published article against SEO, AEO, reader/persona, technical render,
and measurement requirements.

Dry-run mode (default): loads fixture HTML instead of fetching the live URL.
Live mode: fetches the real URL (requires network and credentials may be needed).

Exit codes:
  0  Tool ran successfully (check the report JSON for PASS/WARN/FAIL/BLOCKED)
  1  Malformed or missing input
  2  Tool execution error (unexpected exception)
"""

import argparse
import json
import os
import re
import sys
from datetime import datetime, timezone
from pathlib import Path

VERSION = "1.0.0"
TOOL_DIR = Path(__file__).parent
FIXTURES_DIR = TOOL_DIR / "fixtures"


# ---------------------------------------------------------------------------
# Result helpers
# ---------------------------------------------------------------------------

def check(name: str, status: str, detail: str = "", evidence: str = "") -> dict:
    assert status in ("PASS", "WARN", "FAIL", "BLOCKED", "NOT_CHECKED")
    return {"check": name, "status": status, "detail": detail, "evidence": evidence}


# ---------------------------------------------------------------------------
# HTML fetching / loading
# ---------------------------------------------------------------------------

def load_html(url: str, dry_run: bool, fixture_html_path: Path) -> tuple[str, str]:
    """Return (html_content, source_label)."""
    if dry_run:
        if not fixture_html_path.exists():
            raise FileNotFoundError(f"Fixture HTML not found: {fixture_html_path}")
        return fixture_html_path.read_text(encoding="utf-8"), f"fixture:{fixture_html_path.name}"
    try:
        import urllib.request
        with urllib.request.urlopen(url, timeout=15) as resp:
            return resp.read().decode("utf-8", errors="replace"), f"live:{url}"
    except Exception as exc:
        raise RuntimeError(f"Failed to fetch {url}: {exc}") from exc


def http_status(url: str, dry_run: bool) -> int:
    if dry_run:
        return 200
    try:
        import urllib.request
        import urllib.error
        try:
            with urllib.request.urlopen(url, timeout=15) as resp:
                return resp.status
        except urllib.error.HTTPError as e:
            return e.code
    except Exception:
        return -1


# ---------------------------------------------------------------------------
# Individual check groups
# ---------------------------------------------------------------------------

def check_publication(article: dict, html: str, dry_run: bool) -> list:
    results = []
    url = article.get("url", "")

    # HTTP status
    status_code = http_status(url, dry_run)
    results.append(check(
        "http_200",
        "PASS" if status_code == 200 else ("BLOCKED" if dry_run else "FAIL"),
        f"HTTP {status_code}" if not dry_run else "dry-run: assumed 200",
        url,
    ))

    # Post ID in body (class="post-{id}")
    post_id = article.get("post_id")
    if post_id:
        pattern = rf"post-{post_id}"
        found = re.search(pattern, html)
        results.append(check(
            "post_id_in_render",
            "PASS" if found else "WARN",
            f"Found class post-{post_id} in HTML" if found else f"class post-{post_id} not found",
            f"post_id={post_id}",
        ))

    # No raw shortcode
    shortcode = re.search(r"\[[\w_]+(?:\s[^\]]+)?\]", html)
    results.append(check(
        "no_raw_shortcode",
        "FAIL" if shortcode else "PASS",
        f"Raw shortcode found: {shortcode.group(0)[:50]}" if shortcode else "No raw shortcode in HTML",
    ))

    # Canonical URL
    canonical = re.search(r'<link[^>]+rel=["\']canonical["\'][^>]+href=["\']([^"\']+)["\']', html)
    if not canonical:
        canonical = re.search(r'<link[^>]+href=["\']([^"\']+)["\'][^>]+rel=["\']canonical["\']', html)
    if canonical:
        canon_url = canonical.group(1)
        results.append(check(
            "canonical_url",
            "PASS" if url in canon_url or canon_url in url else "WARN",
            f"canonical={canon_url}",
            canon_url,
        ))
    else:
        results.append(check("canonical_url", "WARN", "No canonical tag found"))

    # No noindex
    robots_meta = re.search(r'<meta[^>]+name=["\']robots["\'][^>]+content=["\']([^"\']+)["\']', html, re.IGNORECASE)
    if robots_meta:
        content = robots_meta.group(1).lower()
        results.append(check(
            "no_noindex",
            "FAIL" if "noindex" in content else "PASS",
            f"robots meta: {content}",
        ))
    else:
        results.append(check("no_noindex", "PASS", "No robots meta tag (defaults to index)"))

    return results


def check_seo(article: dict, html: str) -> list:
    results = []
    keyphrase = article.get("focus_keyphrase", "")
    meta_desc_expected = article.get("meta_description", "")
    title_expected = article.get("title", "")

    # Title tag
    title_match = re.search(r"<title>([^<]+)</title>", html, re.IGNORECASE)
    if title_match:
        page_title = title_match.group(1)
        kp_in_title = keyphrase.lower() in page_title.lower() if keyphrase else False
        results.append(check(
            "seo_title_has_keyphrase",
            "PASS" if kp_in_title else "WARN",
            f"title='{page_title[:80]}'",
        ))
        results.append(check(
            "seo_title_length",
            "PASS" if 30 <= len(page_title) <= 70 else "WARN",
            f"len={len(page_title)}",
        ))
    else:
        results.append(check("seo_title_has_keyphrase", "FAIL", "No <title> tag found"))

    # Meta description
    meta_desc_match = re.search(
        r'<meta[^>]+name=["\']description["\'][^>]+content=["\']([^"\']+)["\']',
        html, re.IGNORECASE,
    )
    if not meta_desc_match:
        meta_desc_match = re.search(
            r'<meta[^>]+content=["\']([^"\']+)["\'][^>]+name=["\']description["\']',
            html, re.IGNORECASE,
        )
    if meta_desc_match:
        desc = meta_desc_match.group(1)
        kp_in_desc = keyphrase.lower() in desc.lower() if keyphrase else False
        results.append(check(
            "meta_description_has_keyphrase",
            "PASS" if kp_in_desc else "WARN",
            f"desc='{desc[:80]}'",
        ))
        results.append(check(
            "meta_description_length",
            "PASS" if 100 <= len(desc) <= 165 else "WARN",
            f"len={len(desc)}",
        ))
    else:
        results.append(check("meta_description_has_keyphrase", "FAIL", "No meta description found"))

    # H1
    h1_matches = re.findall(r"<h1[^>]*>([^<]+)</h1>", html, re.IGNORECASE)
    if len(h1_matches) == 1:
        results.append(check("single_h1", "PASS", f"h1='{h1_matches[0][:80]}'"))
    elif len(h1_matches) == 0:
        results.append(check("single_h1", "FAIL", "No H1 found"))
    else:
        results.append(check("single_h1", "WARN", f"Multiple H1 found: {len(h1_matches)}"))

    # H2 structure
    h2_matches = re.findall(r"<h2[^>]*>", html, re.IGNORECASE)
    results.append(check(
        "h2_structure",
        "PASS" if len(h2_matches) >= 2 else "WARN",
        f"h2_count={len(h2_matches)}",
    ))

    # Keyphrase in intro (first 500 chars of body text)
    body_text = re.sub(r"<[^>]+>", " ", html)
    body_text = re.sub(r"\s+", " ", body_text).strip()
    intro_200 = body_text[:500]
    kp_in_intro = keyphrase.lower() in intro_200.lower() if keyphrase else False
    results.append(check(
        "keyphrase_in_intro",
        "PASS" if kp_in_intro else "WARN",
        f"keyphrase={'found' if kp_in_intro else 'not found'} in first 500 chars",
    ))

    # Internal links
    internal_patterns = article.get("expected_internal_link_patterns", [])
    site_url = article.get("site_url", "")
    all_links = re.findall(r'<a[^>]+href=["\']([^"\']+)["\']', html, re.IGNORECASE)
    internal_links = [l for l in all_links if site_url and site_url in l]
    results.append(check(
        "internal_links",
        "PASS" if len(internal_links) >= 1 else "WARN",
        f"internal_link_count={len(internal_links)}",
        str(internal_links[:3]),
    ))

    # Image alt text
    images = re.findall(r"<img[^>]+>", html, re.IGNORECASE)
    images_missing_alt = [img for img in images if not re.search(r'alt=["\'][^"\']+["\']', img)]
    results.append(check(
        "image_alt_text",
        "PASS" if not images_missing_alt else "WARN",
        f"images={len(images)}, missing_alt={len(images_missing_alt)}",
    ))

    return results


def check_aeo(article: dict, html: str) -> list:
    results = []

    # FAQ / Q&A block
    has_faq = bool(re.search(r"<h[23][^>]*>[^<]*(שאלות נפוצות|שאלות|FAQ)[^<]*</h[23]>", html, re.IGNORECASE))
    has_h3 = bool(re.findall(r"<h3[^>]*>", html, re.IGNORECASE))
    results.append(check(
        "faq_or_qa_block",
        "PASS" if has_faq or has_h3 else "WARN",
        f"faq_heading={'found' if has_faq else 'not found'}, h3_present={has_h3}",
    ))

    # Direct answer near top: check if intro paragraph exists and is non-trivial
    first_para = re.search(r"<p>([^<]{60,})</p>", html)
    results.append(check(
        "direct_answer_near_top",
        "PASS" if first_para else "WARN",
        f"first_para_len={len(first_para.group(1)) if first_para else 0}",
    ))

    # Entity clarity: Fresco brand name
    body = re.sub(r"<[^>]+>", " ", html)
    results.append(check(
        "brand_entity_present",
        "PASS" if "fresco" in body.lower() or "פרסקו" in body else "WARN",
        "Fresco brand name found in body" if "fresco" in body.lower() else "Fresco not found in body",
    ))

    # Structured sections (at least 2 H2)
    h2_count = len(re.findall(r"<h2[^>]*>", html, re.IGNORECASE))
    results.append(check(
        "structured_sections",
        "PASS" if h2_count >= 2 else "WARN",
        f"h2_count={h2_count}",
    ))

    # Schema markup — cannot verify without live Yoast schema endpoint
    results.append(check(
        "schema_markup",
        "NOT_CHECKED",
        "Schema markup verification requires live Yoast schema endpoint or WP REST",
    ))

    return results


def check_reader(article: dict, html: str) -> list:
    results = []
    language = article.get("language", "")

    body = re.sub(r"<[^>]+>", " ", html)
    body = re.sub(r"\s+", " ", body).strip()

    # Hebrew characters present for Hebrew articles
    if language == "he":
        hebrew_chars = re.search(r"[א-ת]", body)
        results.append(check(
            "hebrew_content_present",
            "PASS" if hebrew_chars else "FAIL",
            "Hebrew characters found" if hebrew_chars else "No Hebrew characters found",
        ))

    # CTA link present
    cta_urls = article.get("expected_cta_urls", [])
    all_links = re.findall(r'href=["\']([^"\']+)["\']', html, re.IGNORECASE)
    cta_found = any(any(cta in link for link in all_links) for cta in cta_urls)
    results.append(check(
        "cta_link_present",
        "PASS" if cta_found else "WARN",
        f"cta_urls_expected={cta_urls}, found={'yes' if cta_found else 'no'}",
    ))

    # Minimum content length (rough word-count proxy)
    word_count = len(body.split())
    results.append(check(
        "content_minimum_length",
        "PASS" if word_count >= 200 else "WARN",
        f"word_count_approx={word_count}",
    ))

    # Human review flags (always NOT_CHECKED — requires human)
    for check_name in ("no_generic_ai_tone", "native_hebrew_quality", "practical_buying_guidance"):
        results.append(check(
            check_name,
            "NOT_CHECKED",
            "Requires human editorial review",
        ))

    return results


def check_technical_render(article: dict, html: str) -> list:
    results = []

    # Header nav item מאמרים
    header = re.search(r"<header[^>]*>(.*?)</header>", html, re.DOTALL | re.IGNORECASE)
    if header:
        header_html = header.group(1)
        has_maamarim = "מאמרים" in header_html
        results.append(check(
            "header_maamarim_nav",
            "PASS" if has_maamarim else "WARN",
            "מאמרים found in header nav" if has_maamarim else "מאמרים not found in header nav",
        ))
    else:
        results.append(check("header_maamarim_nav", "WARN", "No <header> tag found in fixture"))

    # Archive grid style in head
    grid_style = re.search(r'<style[^>]+id=["\']acb-fresco-articles-archive["\']', html, re.IGNORECASE)
    results.append(check(
        "archive_grid_style_in_head",
        "PASS" if grid_style else "WARN",
        "Grid style tag found" if grid_style else "Grid style tag not found",
    ))

    # No inline body style blocks (CSS in body)
    body_tag_pos = html.lower().find("<body")
    body_part = html[body_tag_pos:] if body_tag_pos >= 0 else html
    inline_style = re.search(r"<style[^>]*>.*?</style>", body_part, re.DOTALL | re.IGNORECASE)
    # The archive style in <head> is fine; only flag if style is in body
    if inline_style:
        style_id = re.search(r'id=["\']([^"\']+)["\']', inline_style.group(0))
        if not style_id or "acb-fresco" not in style_id.group(1):
            results.append(check("no_css_in_body", "WARN", f"Inline style found in body: {inline_style.group(0)[:60]}"))
        else:
            results.append(check("no_css_in_body", "PASS", "Only expected archive style found"))
    else:
        results.append(check("no_css_in_body", "PASS", "No unexpected inline style in body"))

    # Desktop/mobile render — NOT_CHECKED (requires browser)
    for check_name in ("desktop_render", "mobile_render"):
        results.append(check(check_name, "NOT_CHECKED", "Requires browser verification"))

    return results


def check_measurement(article: dict) -> list:
    results = []
    publish_date = article.get("publish_date_utc")
    url = article.get("url", "")
    keyphrase = article.get("focus_keyphrase", "")

    results.append(check(
        "publish_date_recorded",
        "PASS" if publish_date else "WARN",
        f"publish_date_utc={publish_date}",
    ))
    results.append(check(
        "article_url_recorded",
        "PASS" if url else "WARN",
        f"url={url}",
    ))
    results.append(check(
        "focus_keyphrase_recorded",
        "PASS" if keyphrase else "WARN",
        f"keyphrase={keyphrase}",
    ))

    # GSC / GA4 — always NOT_CHECKED without credentials
    for item in ("gsc_indexing_check", "ga4_session_baseline", "woocommerce_cta_revenue"):
        results.append(check(
            item,
            "NOT_CHECKED",
            "Requires operator credentials (GSC/GA4/WC REST)",
        ))

    return results


def build_improvement_recommendations(groups: dict) -> list:
    recs = []
    all_checks = []
    for group_checks in groups.values():
        if isinstance(group_checks, list):
            all_checks.extend(group_checks)

    statuses = {c["check"]: c["status"] for c in all_checks}

    if statuses.get("seo_title_has_keyphrase") in ("WARN", "FAIL"):
        recs.append({"priority": "high", "action": "Add focus keyphrase to SEO title"})
    if statuses.get("meta_description_has_keyphrase") in ("WARN", "FAIL"):
        recs.append({"priority": "high", "action": "Add focus keyphrase to meta description"})
    if statuses.get("keyphrase_in_intro") == "WARN":
        recs.append({"priority": "high", "action": "Move focus keyphrase into first paragraph naturally"})
    if statuses.get("direct_answer_near_top") == "WARN":
        recs.append({"priority": "high", "action": "Add a direct answer to the target query in the intro"})
    if statuses.get("faq_or_qa_block") == "WARN":
        recs.append({"priority": "medium", "action": "Add FAQ or Q&A section for AEO"})
    if statuses.get("internal_links") == "WARN":
        recs.append({"priority": "medium", "action": "Add 1-2 internal links to Fresco product/category pages"})
    if statuses.get("cta_link_present") == "WARN":
        recs.append({"priority": "medium", "action": "Add clear CTA link to Fresco product page"})
    if statuses.get("image_alt_text") == "WARN":
        recs.append({"priority": "medium", "action": "Add alt text to all article images"})
    if statuses.get("h2_structure") == "WARN":
        recs.append({"priority": "low", "action": "Add at least 2 H2 sub-headings"})
    if statuses.get("canonical_url") == "WARN":
        recs.append({"priority": "low", "action": "Verify canonical URL tag"})
    if statuses.get("schema_markup") == "NOT_CHECKED":
        recs.append({"priority": "low", "action": "Verify Article/FAQPage schema markup via Yoast or Google Rich Results Test"})
    if statuses.get("header_maamarim_nav") == "WARN":
        recs.append({"priority": "medium", "action": "Verify מאמרים header nav item is live and cache-purged"})

    if not recs:
        recs.append({"priority": "none", "action": "No automated recommendations — all checks PASS or require human review"})

    return recs


# ---------------------------------------------------------------------------
# Summary
# ---------------------------------------------------------------------------

def summarize(groups: dict) -> dict:
    counts = {"PASS": 0, "WARN": 0, "FAIL": 0, "BLOCKED": 0, "NOT_CHECKED": 0}
    for group_checks in groups.values():
        if isinstance(group_checks, list):
            for c in group_checks:
                s = c.get("status", "NOT_CHECKED")
                counts[s] = counts.get(s, 0) + 1

    if counts["FAIL"] > 0:
        overall = "FAIL"
    elif counts["BLOCKED"] > 0:
        overall = "BLOCKED"
    elif counts["WARN"] > 0:
        overall = "PASS_WITH_WARNINGS"
    elif counts["NOT_CHECKED"] > 0:
        overall = "PASS_WITH_LIMITATIONS"
    else:
        overall = "PASS"

    return {"overall": overall, "counts": counts}


# ---------------------------------------------------------------------------
# Main
# ---------------------------------------------------------------------------

def run(input_path: str, output_path: str, fixture_html: str | None, live: bool) -> int:
    # Load and validate input
    try:
        input_data = json.loads(Path(input_path).read_text(encoding="utf-8"))
    except (FileNotFoundError, json.JSONDecodeError) as exc:
        print(f"ERROR: malformed or missing input: {exc}", file=sys.stderr)
        return 1

    if "article" not in input_data or not isinstance(input_data["article"], dict):
        print('ERROR: input JSON must have an "article" object', file=sys.stderr)
        return 1

    article = input_data["article"]
    dry_run = not live

    # Fixture HTML path
    if fixture_html:
        fixture_path = Path(fixture_html)
    else:
        fixture_path = FIXTURES_DIR / "sample_wp_public_render.html"

    # Load HTML
    try:
        html, html_source = load_html(article.get("url", ""), dry_run, fixture_path)
    except Exception as exc:
        print(f"ERROR: {exc}", file=sys.stderr)
        return 2

    # Run checks
    pub = check_publication(article, html, dry_run)
    seo = check_seo(article, html)
    aeo = check_aeo(article, html)
    reader = check_reader(article, html)
    technical = check_technical_render(article, html)
    measurement = check_measurement(article)

    groups = {
        "publication": pub,
        "seo": seo,
        "aeo": aeo,
        "reader": reader,
        "technical_render": technical,
        "measurement": measurement,
    }
    groups["improvement_recommendations"] = build_improvement_recommendations(groups)

    summary = summarize(groups)

    report = {
        "tool": "acbp_post_publish_review",
        "version": VERSION,
        "generated_at": datetime.now(timezone.utc).isoformat(),
        "dry_run": dry_run,
        "html_source": html_source,
        "article_url": article.get("url"),
        "focus_keyphrase": article.get("focus_keyphrase"),
        "summary": summary,
        "checks": groups,
    }

    output_json = json.dumps(report, ensure_ascii=False, indent=2)

    if output_path == "-":
        print(output_json)
    else:
        Path(output_path).write_text(output_json, encoding="utf-8")
        print(f"Report written to {output_path}", file=sys.stderr)

    print(f"Overall: {summary['overall']} | {summary['counts']}", file=sys.stderr)
    return 0


def main():
    parser = argparse.ArgumentParser(description="ACBP post-publish article success reviewer")
    parser.add_argument("--input", required=True, help="Path to article input JSON")
    parser.add_argument("--output", default="-", help="Path to output report JSON (- for stdout)")
    parser.add_argument("--fixture-html", default=None, help="Path to fixture HTML (dry-run only)")
    parser.add_argument("--live", action="store_true", help="Fetch live URL instead of fixture")
    args = parser.parse_args()

    sys.exit(run(args.input, args.output, args.fixture_html, args.live))


if __name__ == "__main__":
    main()
