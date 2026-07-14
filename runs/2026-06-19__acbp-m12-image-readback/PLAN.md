# Plan — M1.2 Image Readback

## Baseline

- Branch: `feature/fresco-lighthouse-completion`
- Commit: `5774db0`
- Prior candidate: `scripts/evidence/m12_candidate_1070.json` (from generation-unblock run)
- Prior draft `10940` held 304-word seed before this slice

## Implementation

1. `ACB_M12_Candidate_Loader` — load/normalize candidate artifact
2. `ACB_Customer_Stock_Images` — provider matrix, Pexels/Unsplash search, 3-image manifest, Fresco upload fix (`.jpg` filename, MIME, upload log)
3. `ACB_Connector_Readback::upload_media` — media-target guard, diagnostics
4. `ACB_Customer_M12_Image_Readback_Pipeline` — guard → candidate → images → draft update → read-back
5. Scripts: `fresco_m12_i0_baseline.php`, `fresco_m12_image_readback.php`, `test_m12_image_readback.php`

## Verification ladder

1. Local: `php scripts/test_m12_image_readback.php` (15 cases)
2. Deploy Parent plugin
3. I0: `wp eval-file scripts/fresco_m12_i0_baseline.php` (read-only)
4. Live: `ACB_DRY_RUN=0 wp eval-file scripts/fresco_m12_image_readback.php`

## Rollback

Parent plugin backup created by `deploy-parent-plugin.sh`. Draft `10940` can be reverted via WP revision if operator requires.
