# PLUGIN_LIFECYCLE_PLAN (sample)

## Recommendations

| Action ID | Type | Slug | Required secrets | Auto |
|-----------|------|------|------------------|------|
| Fresco:install:wc-shipos-delivery | install_plugin | wc-shipos-delivery | SHIPOS_LICENSE_KEY, CHEETAH_* | no |
| Fresco:configure:wc-shipos-delivery | configure_plugin | wc-shipos-delivery | SHIPOS_LICENSE_KEY, CHEETAH_* | no |
| Fresco:deactivate:cheetah-integration-wp | deactivate_plugin | cheetah-integration-wp | — | no |
| Fresco:retain:cheetah-integration-wp | retain_for_rollback | cheetah-integration-wp | — | yes |
| Fresco:delete:cheetah-integration-wp | delete_plugin | cheetah-integration-wp | DELETE_PLUGIN_APPROVED | no |

Default executor mode: **dry-run**
