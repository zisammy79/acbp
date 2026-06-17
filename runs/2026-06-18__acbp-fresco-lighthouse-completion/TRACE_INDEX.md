# TRACE_INDEX

## Governance checksums (recorded once)

| File | SHA-256 |
|------|---------|
| AI_CONSTITUTION.md | `e89b9ebb09e22bbcc310dd5601981d0de0e22322012cb492801045d25658775d` |
| AGENTS.md | `b1efbb3a67401006daf4923abccc42e9d8ee0a994caab5448bbea8713d253b94` |
| CLAUDE.md | `95599d72233edd9be7b4ef54ffc7bf2fa3e7546c856f8d34a52b25e8f43b1b26` |

## Deployment evidence

| Artifact | Path / value |
|----------|----------------|
| Live Parent plugin main | SHA-256 `0678cbcdc269f3272ed0c63a6996cda072629ab7de3632ae99cf9c30a51f3eec` |
| Gold run JSON | live stdout: `runs/2026-06-18__acbp-fresco-lighthouse-completion/evidence/gold_run_live.json` |
| QA matrix | `runs/2026-06-18__acbp-fresco-lighthouse-completion/evidence/qa_matrix_local.json` |
| Disposable gate | docker `lighthouse-gate-check.php` output |
| Fresco payload | `.qa/fixtures/fresco_m1_1_payload.json` |
| Prior urgent run | `runs/2026-06-17__fresco-m1a1-urgent/QA_REPORT.md` |
| Audit | `/home/media/Downloads/acbp-parent-audit-2026-06-18/EXECUTIVE_SUMMARY.md` |

## Fresco folder baseline

- Not git-backed; snapshot via checksum of payload: `739eec8aa32086b53852a158fa94eb0afae8dc35549725fd069e94ace0517da9` (brief)
- Test command: `python3 /home/media/Downloads/fresco/acbp/tests/qa_lighthouse_matrix.py`
