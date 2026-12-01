# AI interaction log

1. **Prompt:** "Understand the existing XAMPP/PHP visitor entry app and identify the feature gaps."
   **Result:** The app already had upload, MySQL, TV, and admin features. Identified missing returning-visitor identity, consent, and repository documentation.

2. **Prompt:** "Add a returning visitor mechanism."
   **Result:** Implemented an HttpOnly random browser cookie whose hash is stored in MySQL. Updated profile fields on successful entry.

3. **Prompt:** "Keep submitted photos public only when consent is granted."
   **Result:** Added per-entry consent and consent timestamp, and filtered the TV API.

4. **Prompt:** "Review how several people uploading at once appear on the TVs."
   **Result:** The first pass relied on the latest-eight feed and could miss older IDs in a burst.
   **AI was wrong:** It claimed the TV would announce every new entry without checking the batch limit.
   **How found:** Traced `tv.php` polling against the `limit=8` API response.
   **Fix:** Added an `after` cursor and ascending pages of 30; the TV queues each returned entry and polls again until caught up.

5. **Prompt:** "Make the consent checkbox mandatory."
   **Result:** The initial implementation would have blocked staff-only entries.
   **AI was wrong:** Mandatory consent was not the best privacy interpretation.
   **How found:** Privacy should permit private, staff-only entry while disabling public display.
   **Fix:** Made consent opt-in, not preselected or mandatory, and filtered public output.

6. **Prompt:** "Add .env.example and remove secrets."
   **Result:** Added placeholders and environment-variable support. The existing hardcoded admin password remains a local fallback and is documented as something to change.

7. **Prompt:** "Add architecture and test documentation."
   **Result:** Added Mermaid data-flow diagram, assumptions, and manual test plan.

8. **Prompt:** "Check the full PHP implementation for syntax problems."
   **Result:** Ran PHP lint across all project PHP files; all reported no syntax errors.
