# M1.1 Persona — QA Matrix

| Case | Harness | Expected | Status |
|------|---------|----------|--------|
| S0 baseline read-only | fresco_m11_s0_baseline.php | draft 10939, no mutation | pass |
| S1 SEO/AEO/reader | ACB_AEO_Reader_Gate | pass | pass |
| S2 persona diagnosis before | ACB_Brand_Persona_Gate | fail/warn flat | pass (fail as expected) |
| S3 persona micro-edits | ACB_Brand_Persona_Rewrite | images/links preserved | pass |
| S4 persona gate after | ACB_Brand_Persona_Gate | PERSONA_PRESENT pass | pass |
| S5 readability | ACB_Yoast_Readability_Gate | passive<=10%, long<=25% | pass |
| S5 Hebrew review | ACB_Customer_Hebrew_Review persona | pass | pass |
| S6 draft update | update_draft_post scoped | draft only 10939 | pass |
| S7 read-back | fetch_post_authenticated | hash match | pass |
| S9 unit tests | test_m11_persona_seo_aeo.php | 17 pass | pass |
