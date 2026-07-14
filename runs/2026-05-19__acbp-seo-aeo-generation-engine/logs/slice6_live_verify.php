<?php
$customer_id = 4;

echo "[V4 analyze_scan_posts]\n";
$posts = array(
  array(
    'id' => 90001,
    'type' => 'post',
    'title' => 'Short',
    'url' => 'https://www.asi2000s.com/test-a',
    'excerpt' => 'Basic excerpt.',
    'categories' => array(),
    'tags' => array(),
    'published_at' => '2024-01-01T00:00:00+00:00',
    'modified_at' => gmdate('c', time() - 730 * DAY_IN_SECONDS),
    'word_count' => 50,
  ),
  array(
    'id' => 90002,
    'type' => 'post',
    'title' => 'How to Build Deterministic SEO and AEO Signals for Content Refresh Workflows',
    'url' => 'https://www.asi2000s.com/test-b',
    'excerpt' => 'How to structure clear answer paragraphs for search snippets.',
    'categories' => array('Tech'),
    'tags' => array('php'),
    'published_at' => '2026-04-01T00:00:00+00:00',
    'modified_at' => gmdate('c', time() - 30 * DAY_IN_SECONDS),
    'word_count' => 1000,
  ),
);
$out = ACB_Content_Gap_Analyzer::analyze_scan_posts($posts);
echo 'out_count: ' . count($out) . "\n";
$has_a = false;
$has_b = false;
foreach ($out as $item) {
  if ((int)($item['source_post_id'] ?? 0) === 90001) {
    $has_a = true;
    echo 'a_priority: ' . ($item['priority'] ?? '') . "\n";
    echo 'a_type: ' . ($item['opportunity_type'] ?? '') . "\n";
    echo 'a_gaps: ' . implode(',', (array)($item['gaps'] ?? array())) . "\n";
    echo 'a_scores: ' . (int)($item['seo_score_basic'] ?? -1) . '/' . (int)($item['aeo_score_basic'] ?? -1) . "\n";
  }
  if ((int)($item['source_post_id'] ?? 0) === 90002) {
    $has_b = true;
  }
}
echo 'a_present: ' . ($has_a ? 'yes' : 'no') . "\n";
echo 'b_present: ' . ($has_b ? 'yes' : 'no') . "\n";

echo "[V3 duplicate guard mock payload]\n";
$mock_payload = array(
  'site_url' => 'https://www.asi2000s.com',
  'scanned_at' => gmdate('c'),
  'connector_version' => '1.1.0',
  'post_count' => 2,
  'posts' => array(
    array(
      'id' => 91001,
      'type' => 'post',
      'title' => 'Slice6 Duplicate Guard Sample A',
      'url' => 'https://www.asi2000s.com/slice6-a',
      'excerpt' => 'Short excerpt.',
      'categories' => array(),
      'tags' => array(),
      'published_at' => gmdate('c', time() - 400 * DAY_IN_SECONDS),
      'modified_at' => gmdate('c', time() - 380 * DAY_IN_SECONDS),
      'word_count' => 120,
    ),
    array(
      'id' => 91002,
      'type' => 'post',
      'title' => 'Slice6 Duplicate Guard Sample B',
      'url' => 'https://www.asi2000s.com/slice6-b',
      'excerpt' => 'What should this include?',
      'categories' => array('Tech'),
      'tags' => array(),
      'published_at' => gmdate('c', time() - 120 * DAY_IN_SECONDS),
      'modified_at' => gmdate('c', time() - 90 * DAY_IN_SECONDS),
      'word_count' => 180,
    ),
  ),
);
$created_1 = ACB_Customer_Scans::generate_suggestions_from_scan($customer_id, $mock_payload, 0);
$created_2 = ACB_Customer_Scans::generate_suggestions_from_scan($customer_id, $mock_payload, 0);
echo 'created_1: ' . (int)$created_1 . "\n";
echo 'created_2: ' . (int)$created_2 . "\n";

echo "[V5/V6 live scan + duplicate]\n";
global $wpdb;
$table = $wpdb->prefix . 'acb_customer_suggestions';
$before = (int)$wpdb->get_var($wpdb->prepare("SELECT COUNT(*) FROM {$table} WHERE customer_id=%d", $customer_id));
$scan1 = ACB_Remote_Connector::call_scan($customer_id);
$mid = (int)$wpdb->get_var($wpdb->prepare("SELECT COUNT(*) FROM {$table} WHERE customer_id=%d", $customer_id));
$scan2 = ACB_Remote_Connector::call_scan($customer_id);
$after = (int)$wpdb->get_var($wpdb->prepare("SELECT COUNT(*) FROM {$table} WHERE customer_id=%d", $customer_id));
echo 'suggestions_before: ' . $before . "\n";
echo 'scan1_result: ' . (is_wp_error($scan1) ? 'ERR:' . $scan1->get_error_code() : 'OK:' . (int)$scan1) . "\n";
echo 'suggestions_after_scan1: ' . $mid . "\n";
echo 'scan2_result: ' . (is_wp_error($scan2) ? 'ERR:' . $scan2->get_error_code() : 'OK:' . (int)$scan2) . "\n";
echo 'suggestions_after_scan2: ' . $after . "\n";
echo 'delta_scan1: ' . ($mid - $before) . "\n";
echo 'delta_scan2: ' . ($after - $mid) . "\n";
$last_scan = $wpdb->get_row($wpdb->prepare("SELECT id, customer_id, scanned_at, post_count, status FROM {$wpdb->prefix}acb_customer_scans WHERE customer_id=%d ORDER BY id DESC LIMIT 1", $customer_id), ARRAY_A);
if ($last_scan) {
  echo 'last_scan_id: ' . (int)$last_scan['id'] . "\n";
  echo 'last_scan_status: ' . ($last_scan['status'] ?? '') . "\n";
  echo 'last_scan_post_count: ' . (int)($last_scan['post_count'] ?? 0) . "\n";
}

echo "[V7 triage]\n";
$sugg = $wpdb->get_row($wpdb->prepare("SELECT id FROM {$table} WHERE customer_id=%d AND status=%s ORDER BY id DESC LIMIT 1", $customer_id, ACB_Customer_Suggestions::STATUS_SUGGESTED), ARRAY_A);
if ($sugg) {
  $sid = (int)$sugg['id'];
  ACB_Customer_Suggestions::update_status($sid, ACB_Customer_Suggestions::STATUS_APPROVED);
  $st1 = $wpdb->get_var($wpdb->prepare("SELECT status FROM {$table} WHERE id=%d", $sid));
  echo 'triage_approved_id: ' . $sid . "\n";
  echo 'triage_approved_status: ' . $st1 . "\n";
}
$sugg2 = $wpdb->get_row($wpdb->prepare("SELECT id FROM {$table} WHERE customer_id=%d AND status=%s ORDER BY id DESC LIMIT 1", $customer_id, ACB_Customer_Suggestions::STATUS_SUGGESTED), ARRAY_A);
if ($sugg2) {
  $sid2 = (int)$sugg2['id'];
  ACB_Customer_Suggestions::update_status($sid2, ACB_Customer_Suggestions::STATUS_DISMISSED);
  $st2 = $wpdb->get_var($wpdb->prepare("SELECT status FROM {$table} WHERE id=%d", $sid2));
  echo 'triage_dismissed_id: ' . $sid2 . "\n";
  echo 'triage_dismissed_status: ' . $st2 . "\n";
}
