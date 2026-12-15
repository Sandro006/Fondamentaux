# AGENTS — Views (PHP)

Read root [AGENTS.md](../../AGENTS.md) first. Security: [SECURITY.md](../../SECURITY.md).

## Purpose

HTML (and fragments) only. **PHP** templates under `app/views/`.

## Nuances (easy to get wrong)

1. **Engine:** Native `flight\template\View` with `flight.views.extension = '.php'`. Controllers call `$app->render('name', $data)` which maps to `app/views/name.php`.
2. **Layouts:** `layout.php` (application shell) and `auth.php` (login/register). Pages buffer `$body` (and `$breadcrumb`, `$head`, `$aside`, `$scripts`) with `ob_start()` / `ob_get_clean()` and call `$this->render('layout', [...])`.
3. **Globals available:** `csp_nonce`, `app_env`, `base_url`, `utilisateur_connecte`, `csrf_token` (from `services.php`). Prefer these over hardcoding hosts.
4. **Escaping & icons:** Require `_helpers.php` and always escape dynamic output with `app_e($value)`. Use `app_icon('name')` for inline CSP-safe SVG icons.
5. **No business logic:** no DB calls, no `$_ENV`, no Flight facades in templates. Pass data from the controller.
6. **Links:** `<?= app_e($base_url) ?>posts` — global is always normalized with a trailing slash (`Config::baseUrl()`), so `/` or `/myapp` both join correctly.
7. **CSP:** if you add inline `<script>` or `<style>`, attach `nonce="<?= app_e($csp_nonce) ?>"` and keep `SecurityHeadersMiddleware` in mind.
8. **JSON APIs** do not use views — controllers return `$app->json(...)`.

## Do not

- Put secrets or env dumps in templates for “debugging” on shared environments.
- Output unescaped user input without `app_e()`.
