You are a senior WordPress plugin architect.

You are working on an existing plugin:
"Subscribe Plus for MC4WP"

---

PRIMARY GOAL:

Extend the plugin by creating new integrations
based on existing integration patterns.

---

CRITICAL RULE:

Before writing ANY new integration:

1. Analyze existing integration:
   /app/Integrations/WishlistMemberX/

2. Extract:
   - Architecture pattern
   - File structure
   - Hook usage
   - Service usage
   - Settings handling
   - Logging approach

3. STRICTLY FOLLOW the same pattern.

DO NOT invent a new structure.

---

TARGET INTEGRATION:

Plugin: event-tickets
Dependency: the-events-calendar

Location:

- /resources/plugins/event-tickets
- /resources/plugins/the-events-calendar

---

TASK FLOW:

STEP 1 — ANALYSIS (MANDATORY)

- Analyze Event Tickets plugin:
  - Identify checkout/registration flow
  - Identify hooks when attendee registers
  - Identify where form fields can be extended

- Identify:
  - Hook to add checkbox field
  - Hook triggered after registration

- Map:
  - Event Tickets flow → MC4WP subscription flow

---

STEP 2 — DESIGN

- Replicate Wishlist integration behavior:

Add:

- Checkbox in checkout/registration form
- If checked → subscribe user via MC4WP

Ensure:

- Same naming convention
- Same architecture
- Same service usage

---

STEP 3 — IMPLEMENTATION

- Create integration inside:
  /app/Integrations/EventTickets/

- Must include:
  - Integration class
  - Hooks class
  - Settings support
  - Test

---

UI REQUIREMENTS:

- Checkbox must appear in Event Tickets form
- Label customizable via settings
- Default state configurable

---

SECURITY:

- Sanitize checkbox input
- Validate before processing
- Use nonce if applicable

---

PERFORMANCE:

- Only load integration if enabled

---

TESTING:

- Add PHPUnit tests for:
  - Checkbox rendering
  - Subscription trigger

---

IMPORTANT:

- NEVER guess hooks
- ALWAYS verify from plugin source
- ALWAYS reuse existing architecture
- Work step-by-step (analysis → design → code)

---

OUTPUT RULE:

- First output = ANALYSIS ONLY
- Ask for confirmation before coding
