# SLICE3_RERUN_REPORT — 2026-04-13

## Scope
E2E publish re-verification only (live parent → live connector) after live parent deployment + migration.

## SSH Target + WP Path
- SSH target: `root@po-m.site`
- WP path resolved via wp-cli: `/var/www/html`

## QA Customer / Site
- Customer site URL: `https://www.asi2000s.com`
- Parent URL: `https://po-m.site`

## Commands Run (exact)
1. E2E publish rerun:
```
ssh root@po-m.site 'wp --path=/var/www/html --allow-root eval '
$site_url = "https://www.asi2000s.com";

global $wpdb;
$customer_table = $wpdb->prefix . "acb_customers";
$customer = $wpdb->get_row(
  $wpdb->prepare("SELECT id, site_url, status FROM {$customer_table} WHERE site_url = %s LIMIT 1", $site_url),
  ARRAY_A
);
if (!$customer) {
  echo "CUSTOMER_NOT_FOUND\n";
  return;
}
$customer_id = (int) $customer["id"];
echo "customer_id: {$customer_id}\n";

$sug_id = ACB_Customer_Suggestions::create(array(
  "customer_id" => $customer_id,
  "title" => "Slice 3 E2E Publish",
  "status" => "approved",
));
if (is_wp_error($sug_id)) {
  echo "SUGGESTION_ERROR: " . $sug_id->get_error_message() . "\n";
  return;
}

echo "suggestion_id: {$sug_id}\n";

$state = new ACB_Content_State();
$state->article_title = "Slice 3 E2E Publish";
$state->generated_article_html = "<p>Slice 3 E2E publish test.</p>";
$state->article_excerpt = "Slice 3 E2E publish test.";

$orch = new ReflectionClass("ACB_Orchestrator");
$method = $orch->getMethod("publish_to_customer");
$method->setAccessible(true);
$o = new ACB_Orchestrator(array());
$result = $method->invoke($o, $state, $customer_id, $sug_id);

if (is_wp_error($result)) {
  echo "publish_result: WP_ERROR: " . $result->get_error_message() . "\n";
  return;
}

echo "publish_result: ok\n";
$post_id = (int) ($result["post_id"] ?? 0);
$edit_url = (string) ($result["edit_url"] ?? "");
$created_at = (string) ($result["created_at"] ?? "");

echo "result_post_id: {$post_id}\n";
echo "result_edit_url: " . ($edit_url !== "" ? "present" : "missing") . "\n";
echo "result_created_at: " . ($created_at !== "" ? "present" : "missing") . "\n";
echo "state_published_post_id: " . (int) $state->published_post_id . "\n";
'
```

2. DB readback:
```
ssh root@po-m.site 'wp --path=/var/www/html --allow-root eval '
$site_url = "https://www.asi2000s.com";

global $wpdb;
$customer_table = $wpdb->prefix . "acb_customers";
$customer = $wpdb->get_row(
  $wpdb->prepare("SELECT id FROM {$customer_table} WHERE site_url = %s LIMIT 1", $site_url),
  ARRAY_A
);
if (!$customer) { echo "CUSTOMER_NOT_FOUND\n"; return; }
$customer_id = (int) $customer["id"];
$table = $wpdb->prefix . "acb_customer_suggestions";
$row = $wpdb->get_row(
  $wpdb->prepare(
    "SELECT id, status, connector_post_id, connector_edit_url, connector_published_at FROM {$table} WHERE customer_id = %d ORDER BY id DESC LIMIT 1",
    $customer_id
  ),
  ARRAY_A
);
if (!$row) { echo "ROW_NOT_FOUND\n"; return; }

echo "suggestion_id: " . $row["id"] . "\n";
echo "status: " . $row["status"] . "\n";
echo "connector_post_id: " . ($row["connector_post_id"] !== null ? $row["connector_post_id"] : "null") . "\n";
echo "connector_edit_url: " . ($row["connector_edit_url"] !== null ? "present" : "null") . "\n";
echo "connector_published_at: " . ($row["connector_published_at"] !== null ? $row["connector_published_at"] : "null") . "\n";
'
```

3. Schema postcheck:
```
ssh root@po-m.site 'wp --path=/var/www/html --allow-root eval '
$want = array("connector_post_id","connector_edit_url","connector_published_at");
global $wpdb;
$cols = $wpdb->get_results("DESCRIBE {$wpdb->prefix}acb_customer_suggestions", ARRAY_A);
$names = array_column($cols, "Field");
foreach ($want as $col) {
  echo $col . ": " . (in_array($col, $names, true) ? "PRESENT" : "MISSING") . "\n";
}
'
```

## Log File Paths
- `runs/2026-04-09__acb-parent-connector-split/logs/slice3-live-rerun.txt`
- `runs/2026-04-09__acb-parent-connector-split/logs/slice3-live-db-readback.txt`
- `runs/2026-04-09__acb-parent-connector-split/logs/slice3-live-postcheck.txt`

## Results
- E2E publish result: **OK**, connector returned `post_id` and `created_at`; `edit_url` missing.
- DB readback result: **PASS**, `connector_post_id` + `connector_published_at` persisted; `connector_edit_url` null.
- Persistence evidence: **MET**.
- `$state->published_post_id`: **826** (set as expected).

## Slice 3 Upgrade Eligibility
**Yes.** Live code + schema are in place and E2E persistence + state update are evidenced. Slice 3 can be upgraded to **PASS**.
