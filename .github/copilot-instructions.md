# Copilot instructions for Pet Pulse API

This repository is a small PHP JSON API for user registration, OTP verification, and password reset. Provide focused, minimal changes that match the project's existing patterns.

Key architecture & patterns
- The codebase is simple PHP scripts (no framework). Entrypoints are single-file HTTP handlers (e.g. `register.php`, `verify_otp.php`).
- All endpoints accept JSON via `php://input` and return JSON responses with `Content-Type: application/json` and appropriate HTTP status codes (see [verify_otp.php](verify_otp.php)).
- Database access uses `mysqli` with prepared statements from `db.php`. The connection enforces `utf8mb4` and sets `STRICT_ALL_TABLES`.
- OTP flow: 6-digit numeric OTP, stored in `users.otp_code` with `otp_expiry` timestamp and boolean `is_verified`. OTP duration is 10 minutes (see [register.php](register.php) & [verify_otp.php](verify_otp.php)).
- Mailing: `mailer.php` sends emails via SendGrid HTTP API using `getenv('SENDGRID_API_KEY')` (do not hardcode keys). A copy of PHPMailer is present in `PHPMailer/` but current code uses SendGrid.

Coding/contribution conventions
- Follow the existing endpoint shape: set header, `require_once __DIR__ . "/db.php"`, decode `php://input`, validate, use prepared statements, return JSON with `status` and `message` fields.
- Security: do not reveal account existence in responses (intentionally used in OTP checks). Use `http_response_code()` on errors.
- Error handling: prefer short JSON error messages and appropriate HTTP codes (400 for client errors, 409 for conflicts, 500 for server errors).
- Database changes must use prepared statements and preserve `utf8mb4` charset.

What to generate or change
- Small focused edits only: add endpoints (follow existing handlers), refactor helper functions into `mailer.php` or new `utils.php`, or add robust input validation — keep structure minimal and consistent.
- If adding new environment needs, document them and use `getenv()` rather than committing secrets.

Examples (follow these patterns exactly)
- Read JSON input:

  $data = json_decode(file_get_contents("php://input"), true);

- Respond with error:

  http_response_code(400);
  echo json_encode(["status"=>"error","message"=>"..."]);

- Prepare and execute query:

  $stmt = $conn->prepare("SELECT ... FROM users WHERE email = ?");
  $stmt->bind_param("s", $email);
  $stmt->execute();

Files to inspect for examples
- [db.php](db.php) — DB connection, charset, SQL mode
- [register.php](register.php) — user creation, OTP generation, rollback on send failure
- [verify_otp.php](verify_otp.php) — OTP validation and verification flow
- [mailer.php](mailer.php) — SendGrid usage and `getenv('SENDGRID_API_KEY')`

Developer workflow notes
- Local dev: this runs under XAMPP/Apache — test endpoints via Postman or `curl` against `http://localhost/<path>`.
- Set `SENDGRID_API_KEY` in the environment (Apache vhost, system env, or `.env` injection outside repo) before testing mail flows.

Don'ts
- Do not add or commit API keys or credentials.
- Do not change global error handling style — keep per-endpoint JSON and HTTP codes.

If anything is unclear, ask for the specific file and I will adapt the instruction to that area.
