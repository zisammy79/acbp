# Plan — Hebrew Review / Delivery Gate

1. `ACB_Customer_Model_Resolution::resolve_for_reviewer_stage` — Anthropic probe + OpenAI fallback
2. `ACB_Customer_Hebrew_Review::review_readback` — structured JSON reviewer on read-back
3. `ACB_Article_Run_Delivery_Evidence` — canonical artifact resolver + merge
4. `ACB_Delivery_Accounting::evaluate_delivery_decision` — ordered blockers
5. `ACB_Customer_M12_Review_Delivery_Pipeline` — orchestration
6. Scripts + 15 local tests; deploy; H0 + live run
