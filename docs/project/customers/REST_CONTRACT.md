# REST_CONTRACT.md — ACB Customers API

**Feature:** ACB Customers + ACB Site Connector
**Version:** 1.0.0
**Date:** 2026-03-31
**Status:** Stage B — Approved spec. Binding for both parent plugin and connector plugin implementations.

---

## Overview

Two REST namespaces are involved:

| Namespace | Registered by | Called by | Base URL |
|---|---|---|---|
| `acb/v1` | Parent ACB plugin | ACB Site Connector | `{parent_url}/wp-json/acb/v1/` |
| `acb-connector/v1` | ACB Site Connector | Parent ACB plugin | `{customer_site_url}/wp-json/acb-connector/v1/` |

All endpoints use HTTPS in production. HTTP requests should be rejected or redirected. For local development only, allow `localhost`, `127.0.0.1`, and `*.local` as exceptions.

---

## Authentication

### No-auth endpoint
Only `POST /acb/v1/pair` is unauthenticated. It requires a valid one-time pairing token in the request body instead.

### All other endpoints
All other endpoints require:

```
Authorization: Bearer <api_key>
```

- `api_key` is the per-customer key issued during pairing.
- Parent validates by computing `SHA-256(api_key)` and comparing to stored `api_key_hash`.
- Connector validates by comparing `api_key` to its stored plaintext copy.
- Missing or invalid key returns `401 Unauthorized`.
- Suspended customer returns `403 Forbidden`.
- Parent stores connector API key encrypted at rest for outbound calls; pairing fails with `acb_crypto_unavailable` if crypto is unavailable.

### Error response for auth failures

```json
{
  "code": "acb_unauthorized",
  "message": "Invalid or missing API key.",
  "data": { "status": 401 }
}
```

```json
{
  "code": "acb_forbidden",
  "message": "Customer account is suspended.",
  "data": { "status": 403 }
}
```

---

## Conventions

- All request and response bodies are `application/json`.
- All timestamps are ISO 8601 UTC: `2026-03-31T12:00:00Z`.
- All error responses follow the WP REST API error shape: `{code, message, data: {status}}`.
- HTTP status codes:
  - `200 OK` — success
  - `400 Bad Request` — missing or invalid input
  - `401 Unauthorized` — missing or invalid API key
  - `403 Forbidden` — valid key but action not permitted (e.g. suspended)
  - `404 Not Found` — resource does not exist
  - `429 Too Many Requests` — quota exceeded (generation blocked)
  - `500 Internal Server Error` — unexpected server error

---

## Parent-Side Endpoints (`acb/v1`)

Registered by: Parent ACB plugin
Called by: ACB Site Connector

---

### POST /acb/v1/pair

**Purpose:** Exchange a one-time pairing token for a permanent API key. Called by the connector during initial setup.

**Auth:** None (pairing token in body serves as authentication)

**Request Body:**

```json
{
  "pairing_token": "string, required — plaintext 64-char hex token issued by parent admin",
  "site_url":      "string, required — full URL of the connector's WP site (e.g. https://customer.example.com)",
  "connector_version": "string, required — version of ACB Site Connector (e.g. 1.0.0)"
}
```

**Success Response: 200 OK**

```json
{
  "customer_id": 7,
  "api_key": "string — plaintext 64-char hex key; returned once; never stored in plaintext on parent"
}
```

**Error Responses:**

| Code | HTTP | Condition |
|---|---|---|
| `acb_missing_token` | 400 | `pairing_token` not provided |
| `acb_missing_site_url` | 400 | `site_url` not provided |
| `acb_invalid_token` | 400 | Token not found or hash does not match |
| `acb_token_expired` | 400 | Token found but `pairing_token_expires` is in the past |
| `acb_token_used` | 400 | Token was already exchanged (api_key_hash already set) |
| `acb_invalid_status` | 400 | Customer status is not `pending` |

**Notes:**
- After successful exchange: pairing token fields are cleared, `status` set to `active`, `site_url` and `connector_version` stored.
- The `api_key` in the response is the **only time** the plaintext key is transmitted. The connector must store it immediately.

---

### GET /acb/v1/ping

**Purpose:** Verify that the connector's stored API key is still valid. Used by the connector's "Test Connection" button and for periodic health checks.

**Auth:** Required (`Authorization: Bearer <api_key>`)

**Request:** No body. No query parameters.

**Success Response: 200 OK**

```json
{
  "status": "ok",
  "customer_id": 7,
  "customer_name": "Acme Corp",
  "site_url": "https://customer.example.com",
  "checked_at": "2026-03-31T12:00:00Z"
}
```

**Error Responses:**

| Code | HTTP | Condition |
|---|---|---|
| `acb_unauthorized` | 401 | Missing or invalid API key |
| `acb_forbidden` | 403 | Customer account is suspended |

---

## Connector-Side Endpoints (`acb-connector/v1`)

Registered by: ACB Site Connector
Called by: Parent ACB plugin

---

### POST /acb-connector/v1/scan

**Purpose:** Instruct the connector to scan the local WP site and return a structured payload of content. Parent stores this for gap analysis.

**Auth:** Required (`Authorization: Bearer <api_key>`)

**Request:** No body required. Optional query parameter:

```
?max_posts=500   (integer, default 500, max 500 for MVP)
```

**Success Response: 200 OK**

```json
{
  "site_url": "https://customer.example.com",
  "scanned_at": "2026-03-31T12:00:00Z",
  "connector_version": "1.0.0",
  "post_count": 142,
  "posts": [
    {
      "id": 101,
      "type": "post",
      "title": "How to grow tomatoes",
      "url": "https://customer.example.com/how-to-grow-tomatoes/",
      "excerpt": "A guide to growing tomatoes at home...",
      "categories": ["Gardening", "Food"],
      "tags": ["tomatoes", "vegetables"],
      "published_at": "2025-11-15T09:30:00Z",
      "modified_at": "2026-01-20T14:00:00Z",
      "word_count": 1240
    }
  ]
}
```

**Field Notes:**
- `posts` array includes `post_type` values: `post` and `page`. Custom post types excluded for MVP.
- `excerpt` is the WP excerpt if set, otherwise first 200 characters of stripped content.
- `word_count` is approximate (word count of raw post content, stripped of HTML).
- Capped at `max_posts` items ordered by `post_date DESC`.

**Error Responses:**

| Code | HTTP | Condition |
|---|---|---|
| `acb_unauthorized` | 401 | Missing or invalid API key |
| `acb_scan_failed` | 500 | Unexpected error during scan |

---

### POST /acb-connector/v1/publish

**Purpose:** Receive a generated article from the parent and create it as a WordPress draft post on the customer site.

**Auth:** Required (`Authorization: Bearer <api_key>`)

**Request Body:**

```json
{
  "title":      "string, required — article title (plain text)",
  "content":    "string, required — article body (HTML or Gutenberg block markup)",
  "excerpt":    "string, optional — post excerpt",
  "categories": ["array of strings, optional — category names; created if not exists"],
  "tags":       ["array of strings, optional — tag names; created if not exists"],
  "meta": {
    "acb_generated": true,
    "acb_customer_id": 7,
    "acb_generated_at": "2026-03-31T12:00:00Z"
  }
}
```

**Field Notes:**
- `categories` and `tags` are treated as term names (not IDs). Connector resolves or creates terms.
- `content` is trusted HTML/blocks from the parent's orchestrator. Connector inserts as-is via `wp_insert_post()`.
- `meta` fields are stored as post meta. `acb_generated` can be used to identify ACB-generated posts later.
- Post is always created with `post_status = draft`.

**Success Response: 200 OK**

```json
{
  "post_id": 456,
  "post_status": "draft",
  "edit_url": "https://customer.example.com/wp-admin/post.php?post=456&action=edit",
  "created_at": "2026-03-31T12:05:22Z"
}
```

**Error Responses:**

| Code | HTTP | Condition |
|---|---|---|
| `acb_unauthorized` | 401 | Missing or invalid API key |
| `acb_missing_title` | 400 | `title` field not provided |
| `acb_missing_content` | 400 | `content` field not provided |
| `acb_publish_failed` | 500 | `wp_insert_post()` returned `WP_Error` |

---

## Contract Stability Rules

1. **Non-breaking changes** (additive) are allowed without a version bump:
   - Adding new optional fields to request or response bodies.
   - Adding new optional query parameters.
   - Adding new error codes for new conditions.

2. **Breaking changes** require incrementing the REST version (`acb/v2`, `acb-connector/v2`) and a coordinated plugin update:
   - Removing or renaming existing fields.
   - Changing field types.
   - Changing auth mechanism.
   - Changing HTTP method of an existing endpoint.

3. **Connector version compatibility:**
   - Parent stores `connector_version` at pairing time.
   - If a future parent release requires minimum connector version, it checks stored `connector_version` and returns a clear error with upgrade instructions.
   - For MVP (v1.0.0): no minimum version enforcement; `connector_version` is stored for diagnostics only.

---

## Quick Reference

| Endpoint | Method | Caller | Auth |
|---|---|---|---|
| `/wp-json/acb/v1/pair` | POST | Connector → Parent | Pairing token in body |
| `/wp-json/acb/v1/ping` | GET | Connector → Parent | API key |
| `/wp-json/acb-connector/v1/scan` | POST | Parent → Connector | API key |
| `/wp-json/acb-connector/v1/publish` | POST | Parent → Connector | API key |
