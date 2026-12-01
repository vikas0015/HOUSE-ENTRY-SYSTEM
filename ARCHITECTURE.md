# Architecture

## Stack choice

The existing plain PHP/PDO stack was retained because XAMPP provides PHP and MySQL with no additional build step. PHP is sufficient for form handling and image processing, MySQL provides durable records, and the TV is a lightweight polling client. This minimizes deployment and device compatibility risks.

## Data model

```text
visitor_profiles
- id
- token_hash
- name
- phone
- created_at
- last_seen_at

visitors
- id
- name
- phone
- floor
- purpose
- photo
- visitor_profile_id -> visitor_profiles.id
- public_consent
- consent_at
- entered_at
- ip
```

The identity token exists only as a browser cookie. `visitor_profiles` stores a hash of the token and convenience details. An entry can belong to a profile but is retained as an independent visit record.

## Flow diagram

```mermaid
flowchart LR
    V[Visitor phone] -->|POST form + photo| I[index.php]
    I -->|validate size/type/fields| U[Random filename in uploads]
    I -->|transaction| DB[(MySQL)]
    TV[TV browser] -->|4-second poll| API[api.php]
    API -->|public_consent = 1| DB
    API -->|consenting entries only| TV
    Admin[Authorized admin] -->|login/filter/delete| A[admin.php]
    A --> DB
```

## Public and private boundaries

`api.php` and `tv.php` expose no phones or profile tokens and filter by consent. `admin.php` is session-protected and can view/delete entries, including non-consenting entries. Upload directory PHP execution is denied in `.htaccess`.

## Concurrency

Each submission validates and resizes independently. A cryptographically random filename prevents collision across simultaneous uploads. The database insert and profile update use a short transaction; if the insert fails, the saved file is removed. The TV initially loads the latest eight records, then requests IDs greater than its cursor in ascending batches of 30. It retains the latest eight for the grid and queues every fetched record oldest-first; further polling catches up with larger bursts.
