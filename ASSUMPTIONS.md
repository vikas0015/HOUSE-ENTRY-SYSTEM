# Assumptions

1. **A returning visitor is identified with a browser cookie.**
   A random 32-byte token is stored in an HttpOnly, SameSite=Lax cookie for one year. The database stores only its SHA-256 hash plus the returning visitor's name and phone. This avoids unstable IP identification and keeps the token out of public URLs.

2. **Returning profile data is convenience, not authentication.**
   Shared devices can expose a previous visitor's name/phone. The form prefill is limited and the visitor can edit it. It is intentionally not used as identity verification.

3. **Consent is opt-in and recorded per entry.**
   The checkbox is not preselected. The public TV API includes a row only when `public_consent` is 1. The database records the consent timestamp, while staff can still manage non-public entries.

4. **Photos are retained after non-consent submissions for authorized staff.**
   This supports entry auditing but means administrators remain responsible for retention and access controls. Admin deletion removes both the record and photo.

5. **The upload limit is 10 MB and image types are restricted to JPEG, PNG, WebP, and GIF.**
   This is a practical balance between phone photos and server storage. Metadata validation (`getimagesize`) is used instead of trusting the browser MIME type. A 20-megapixel cap bounds decoded image memory for concurrent submissions; PHP's `post_max_size` must be configured above the file limit.

6. **The existing XAMPP/MySQL setup is the target deployment.**
   Environment variables are supported, with existing local defaults retained for a working out-of-box setup.

7. **Concurrent entries do not need a central queue.**
   PDO inserts and random 20-byte hex filenames naturally avoid a single-writer collision. The TV polls the feed and queues new IDs oldest-first.

8. **The TV display is public.**
   It does not receive phone numbers or profile tokens. It receives only name, floor, purpose, photo, and time for consenting entries.
