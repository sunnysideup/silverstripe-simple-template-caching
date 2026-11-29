# Changelog

## [Unreleased] — from 8520639 to befd017 (2026-11-29)

### Added
- **Separate Cloudflare cache time.** Site-wide and per-page "Cache time for Cloudflare CDN" settings. Pages now send a `Cloudflare-CDN-Cache-Control` header, so the CDN can hold a page for longer than the browser. The header is skipped when the response is marked no-cache, no-store or must-revalidate. Docs include a Cloudflare note.
- **"No caching at all" page option.** Lets editors turn off partial template caching for a single page. This is separate from "Never cache this page", which only controls HTTP caching.
- **Opt-in hooks for controllers.** `cacheControlCanCacheAjax()` allows caching of AJAX requests. `cacheControlCanCacheGetVars(array $getVars)` decides caching per query string.
- **Configurable cache-key query handling.** By default the whole query string is part of the cache key, except a built-in list of tracking parameters (utm_*, gclid, fbclid, and similar). Set `cache_relevant_query_vars` to switch to an allow-list. Values are truncated (default 100 characters) and parameters are sorted, so `?a=1&b=2` and `?b=2&a=1` share a key. The key also now includes the domain and protocol.
- **More control over which data changes invalidate the cache.** New `included_classes_for_caching` (allow-list) and `update_cache_on_dataobject_change` (switch the feature off). Matching now includes subclasses.
- **New CMS reports.** Pages with individual browser cache times, pages cached by Cloudflare, pages with individual Cloudflare times, and pages never cached by Cloudflare. Existing reports share a common base and have clearer titles.
- **Last line of defence for security tokens.** A custom cache-control middleware (registered in place of the core one) forces no-cache on any text, JSON or XML response that contains the current session's SecurityID token.

### Changed
- **Page cache checks rewritten.** Checks now run cheapest-first and avoid unnecessary database work. Non-GET requests, `flush`, logged-in users, non-live stage, test environments and excluded actions are never cached. A page with no cache time is no longer cached.
- **Browser caching is now sent as private.** It uses `private, max-age=N` without must-revalidate (previously public with must-revalidate).
- **Resource caching moved to `.htaccess` only.** It now runs on `dev/build` or flush in dev CLI mode, not when SiteConfig is saved. The rules use `Header setifempty` and path-based matching: images are cached for one day, CSS/JS and fonts for a year as immutable, and PDF/XML are never cached.
- **Misuse errors only outside live.** The errors for a `canCachePage` method on the page, or for `updateCacheControl`, now only trigger outside live mode.
- **Default exclusions.** Hybrid session records are now excluded from cache invalidation.
- **Faster, safer internals.** SiteConfig is cached per request. The cache-update query uses a prepared statement. Method lookups are cached.
- **Cache key method signatures changed.** The `$forceCaching` argument is removed from the `CacheKey*` methods. `CacheKeyMeta` now honours `$includePageId`.

### Removed
- **SiteConfig resource-caching settings.** `HasResourceCaching` and `ResourceCachingTimeInSeconds` are removed, along with the CMS fields for them.
- **SiteConfig `.htaccess` hooks.** `onAfterWrite` and `requireDefaultRecords` no longer touch `.htaccess`. The housekeeping that deleted extra SiteConfig records when there were more than 100 is also gone.
- **Request-variable keys.** Cache keys no longer include Action, ID, OtherID or request variables. The URL hash covers them instead.
- **`canCacheCheck()`.** The protected method is removed.

### Fixed
- **SQL escaping.** The cache-key update no longer builds SQL by string concatenation.
- **Uninitialised static.** Cache-key static properties are now initialised.
- **Wording.** A CMS spelling mistake is fixed.
- **Cache-info messages.** They are now shown only when the cache time is greater than zero.

### ⚠️ Review carefully
- **Database schema.** `NoCachingAtAll` and `CloudflareCacheDurationInSeconds` are added to Page and SiteConfig. `HasResourceCaching` and `ResourceCachingTimeInSeconds` are no longer used on SiteConfig, so run `dev/build`.
- **`.htaccess` rewrite.** The new rules are written to `public/.htaccess` on dev build. They need `mod_headers` and Apache 2.4 expressions. Existing resource-caching settings are dropped, and the old auto-added blocks will be replaced because their markers changed.
- **Cache behaviour and headers.** Cache headers change to private, and Cloudflare now receives its own header. Query strings now vary the cache key by default, which could create many cache entries.
- **Overridden core class.** The module replaces `HTTPCacheControlMiddleware` with its own subclass through Injector config. This could conflict with other modules that do the same.
- **Security.** The new middleware inspects response bodies for the session token. It can force no-cache on matching pages, and its cost and effect on caching should be checked.
- **Removed or changed public methods.** The `$forceCaching` parameters and the removed SiteConfig fields could break project code or templates that use them.
