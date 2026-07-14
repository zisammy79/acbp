# ACB Protocol — Parent / Connector Communication

**Plugin versions this applies to:**
- ACB Parent: 2.1.x
- ACB Site Connector: 1.1.x
- Minimum connector version: 1.1.0

---

## 1. Overview

Communication is **pull-only**: the Parent initiates all requests to the Connector.
The Connector never initiates calls to the Parent after the initial pairing exchange.

```
Parent (ACB)                         Connector (acb-site-connector)
     |                                           |
     |  POST acb/v1/pair (pairing exchange)      |
     |  <-- called by Connector during setup --> |
     |                                           |
     |  GET  acb-connector/v1/status  -------->  |
     |  POST acb-connector/v1/scan    -------->  |
     |  POST acb-connector/v1/publish -------->  |
     |                                           |
     |  GET  acb/v1/ping (self-check only)       |
```

---

## 2. Authentication

**Method:** HTTP Bearer token

**Header:**
```
Authorization: Bearer <api_key>
```

**Key lifecycle:**
1. Parent generates API key during pairing (`bin2hex(random_bytes(32))`)
2. Parent stores: SHA-256 hash of key in customer DB row (`api_key_hash`)
3. Parent stores: encrypted plaintext in `wp_options` for outbound calls
4. Connector stores: SHA-256 hash of key in `wp_options` (`acb_connector_credentials`) as `api_key_hash`
5. Connector validates: `hash_equals( stored_api_key_hash, hash('sha256', incoming_bearer_token) )`

**Auth failure response:**
```json
{"code": "acb_unauthorized", "message": "Invalid or missing API key.", "data": {"status": 401}}
```

**Suspended customer response:**
```json
{"code": "acb_forbidden", "message": "Customer account is suspended.", "data": {"status": 403}}
```

---

## 3. REST Namespaces

| Plugin | Namespace | Base URL |
|---|---|---|
| Parent | `acb/v1` | `{parent_url}/wp-json/acb/v1/` |
| Connector | `acb-connector/v1` | `{connector_url}/wp-json/acb-connector/v1/` |

---

## 4. Pairing Flow (implemented — not changed in Slice 1)

**Purpose:** Establish authenticated relationship between Parent and Connector.

**Sequence:**
1. Parent admin generates pairing token (48-hour expiry, SHA-256 hashed in DB)
2. Connector admin enters: Parent URL + pairing token
3. Connector sends:
   ```
   POST {parent_url}/wp-json/acb/v1/pair
   Content-Type: application/json

   {
     "pairing_token": "<64-char hex token>",
     "site_url": "<connector_site_url>",
     "connector_version": "1.1.0"
   }
   ```
4. Parent validates token, generates API key, stores `api_key_hash` + `site_url` + `connector_version`
5. Parent responds:
   ```json
   {"customer_id": 42, "api_key": "<64-char hex key>"}
   ```
6. Connector stores credentials in `wp_options` under key `acb_connector_credentials`

**Error responses from Parent `/pair`:**
- `400 acb_missing_token` — missing or empty pairing_token
- `400 acb_missing_site_url` — missing or empty site_url
- `400 acb_missing_connector_version` — missing or empty connector_version
- `400 acb_invalid_site_url` — site_url is not HTTPS (non-localhost)
- `400 acb_invalid_token` — token not found or expired

---

## 5. Connector Endpoints

### 5.1 GET /status (NEW in Slice 1)

**Purpose:** Lightweight connection health check. Returns connector state without
triggering a site scan.

**Request:**
```
GET {connector_url}/wp-json/acb-connector/v1/status
Authorization: Bearer <api_key>
```

**Response (200 OK):**
```json
{
  "paired": true,
  "customer_id": 42,
  "connector_version": "1.1.0",
  "last_scan_at": "2026-04-09T10:00:00+00:00",
  "last_article_at": "2026-04-09T11:30:00+00:00"
}
```

**Field definitions:**
| Field | Type | Description |
|---|---|---|
| `paired` | bool | True if credentials exist and api_key is non-empty |
| `customer_id` | int\|null | Customer ID from stored credentials; null if not paired |
| `connector_version` | string | Value of `ACB_CONNECTOR_VERSION` constant |
| `last_scan_at` | string\|null | ISO8601 timestamp of last successful scan; null if never scanned |
| `last_article_at` | string\|null | ISO8601 timestamp of last article created; null if none |

**Error responses:**
- `401 acb_unauthorized` — missing or invalid Bearer token

---

### 5.2 POST /scan (existing — documented for completeness)

**Purpose:** Trigger a full site content scan. Returns post inventory.

**Request:**
```
POST {connector_url}/wp-json/acb-connector/v1/scan
Authorization: Bearer <api_key>
Content-Type: application/json
```

**Optional body:**
```json
{"max_posts": 500}
```
Default `max_posts` is 500. Maximum is 500 (clamped).

**Response (200 OK):**
```json
{
  "site_url": "https://example.com",
  "scanned_at": "2026-04-09T10:00:00+00:00",
  "connector_version": "1.1.0",
  "post_count": 42,
  "posts": [
    {
      "id": 1,
      "type": "post",
      "title": "Example Post",
      "url": "https://example.com/example-post/",
      "excerpt": "First 200 characters...",
      "categories": ["News", "Tech"],
      "tags": ["wordpress", "php"],
      "published_at": "2026-01-01T00:00:00+00:00",
      "modified_at": "2026-02-01T00:00:00+00:00",
      "word_count": 1200
    }
  ]
}
```

---

### 5.3 POST /publish (existing — documented for completeness)

**Purpose:** Create a draft post on the connector's WordPress site.

**Request:**
```
POST {connector_url}/wp-json/acb-connector/v1/publish
Authorization: Bearer <api_key>
Content-Type: application/json

{
  "title": "Article Title",
  "content": "<p>Full HTML content...</p>",
  "excerpt": "Optional excerpt",
  "categories": ["Category Name"],
  "tags": ["tag-one", "tag-two"],
  "meta": {"_custom_key": "value"}
}
```

**Required fields:** `title`, `content`
**Optional fields:** `excerpt`, `categories`, `tags`, `meta`

**Response (200 OK):**
```json
{
  "post_id": 101,
  "post_status": "draft",
  "edit_url": "https://example.com/wp-admin/post.php?post=101&action=edit",
  "created_at": "2026-04-09T12:00:00+00:00"
}
```

**Error responses:**
- `400 acb_missing_title` — title is empty
- `400 acb_missing_content` — content is empty
- `500 acb_publish_failed` — wp_insert_post failed

---

### 5.4 POST /disconnect (NEW in Slice 2)

**Purpose:** Clear connector credentials. Makes the connector reject all subsequent
Bearer tokens. Does not contact the parent.

**Request:**
```
POST {connector_url}/wp-json/acb-connector/v1/disconnect
Authorization: Bearer <api_key>
```

**Response (200 OK):**
```json
{"disconnected": true}
```

**Note:** After this call, all subsequent requests to the connector will return
401 `acb_unauthorized`.

---

## 6. Parent Endpoints

### 6.1 POST /pair (existing — used by Connector during setup)

See §4 Pairing Flow above.

### 6.2 GET /ping (existing — used for parent-side self-check)

**Purpose:** Verify the Parent recognizes a customer's API key.

**Request:**
```
GET {parent_url}/wp-json/acb/v1/ping
Authorization: Bearer <api_key>
```

**Response (200 OK):**
```json
{"status": "ok", "customer_id": 42}
```

**Note:** This endpoint is called on the Parent, not the Connector. It is used for
parent-side auth validation, not connection health between Parent and Connector.
Use `/status` on the Connector for connection health.

---

## 7. Version Compatibility

### Versioning scheme
Both plugins use semantic versioning (`MAJOR.MINOR.PATCH`).

### Minimum versions
| Component | Minimum version for Slice 2 |
|---|---|
| ACB Site Connector | 1.1.0 |
| ACB Parent | 2.1.0 |

### Compatibility check
The Parent checks connector version on `call_status()` responses:
```php
ACB_Remote_Connector::check_min_version( $status['connector_version'] )
```

In Slice 5, scan/publish are hard-gated:
- `call_scan()` blocks when connector version is below `MIN_CONNECTOR_VERSION` (`1.1.0`)
- `call_publish()` blocks when connector version is below `MIN_CONNECTOR_VERSION` (`1.1.0`)
- If stored `connector_version` is missing, the Parent resolves version via `/status` before gating.
- Parent returns internal error `acb_version_mismatch` (status `426`) when blocked.

### Connector version field
The connector includes `connector_version` in `/status` and `/scan` responses.
The Parent stores `connector_version` in the customer DB row at pairing time
and refreshes it on each successful `/scan` response.

### Publish response contract (Slice 5)
Parent requires non-empty `edit_url` in successful publish responses. If
`edit_url` is empty/missing, Parent returns internal error
`acb_edit_url_missing`.

---

## 8. Error Code Registry

| Code | HTTP Status | Description | Source |
|---|---|---|---|
| `acb_unauthorized` | 401 | Missing or invalid Bearer token | Both plugins |
| `acb_forbidden` | 403 | Customer account is suspended | Parent |
| `acb_customer_invalid` | — | Customer not found or not paired | Parent (internal WP_Error) |
| `acb_customer_not_found` | — | Customer ID does not exist | Parent (internal WP_Error) |
| `acb_scan_failed` | — | Scan request returned non-200 | Parent (internal WP_Error) |
| `acb_status_failed` | — | Status check returned non-200 | Parent (internal WP_Error) |
| `acb_publish_failed` | — | Publish request failed | Parent (internal WP_Error) |
| `acb_edit_url_missing` | — | Publish response missing required `edit_url` | Parent (internal WP_Error) |
| `acb_version_mismatch` | 426 | Connector version below required minimum | Parent (internal WP_Error) |
| `acb_missing_title` | 400 | Title missing from publish payload | Connector |
| `acb_missing_content` | 400 | Content missing from publish payload | Connector |
| `acb_missing_token` | 400 | Pairing token missing | Parent |
| `acb_missing_site_url` | 400 | Site URL missing from pair request | Parent |
| `acb_invalid_token` | 400 | Pairing token not found or expired | Parent |
| `acb_invalid_site_url` | 400 | Site URL not HTTPS (non-localhost) | Parent + Connector |
| `acb_pair_failed` | — | Parent pair endpoint returned error | Connector (internal WP_Error) |

---

## 9. Data Formats

- All timestamps: ISO8601 with timezone offset (`gmdate('c')`)
- All string IDs: integer when numeric
- All URLs: full absolute URL with scheme
- JSON encoding: `wp_json_encode()` on PHP side
- JSON decoding: `json_decode( $body, true )` with array return

---

## 10. Open Items (Future Slices)

- Slice 2 delivered: connector hash storage + disconnect/revoke flow
- Slice 3 delivered: connector post_id + edit_url + published_at persisted to suggestion record
  (`acb_customer_suggestions` columns: `connector_post_id`, `connector_edit_url`, `connector_published_at`)
- Slice 5 delivered: `MIN_CONNECTOR_VERSION` set to `1.1.0` and hard version gating enabled in scan/publish
- Admin UI for connector post traceability: deferred to future slice
- Content refresh using connector post_id: deferred to future slice
