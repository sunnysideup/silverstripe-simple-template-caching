# Breaking changes: 5 -> main

Compared: `5` (befd017) -> `main` (c4a3812), generated 2026-12-07.

## Summary

`main` requires Silverstripe 6 (framework ^6.3.10, CMS ^6, siteconfig ^6, versioned ^3) and drops support for CMS 4/5. It also makes caching stricter: requests with unsafe query strings are no longer cached.

## Breaking changes

### PHP

- `PageControllerExtension`: new fail-closed query string check (`hasCacheSafeQueryVars()`). Pages are no longer cached (template fragments, browser, CDN) if a query parameter is not safe. Safe means:
  - values must match `cache_safe_query_var_pattern` (default `/^[A-Za-z0-9_-]{1,30}$/`);
  - `start` must match `/^[0-9]{1,4}$/`;
  - at most 6 non-empty values (`cache_safe_query_var_max_count`);
  - if `cache_relevant_query_vars` is set, every non-empty parameter must be listed there or in `cache_key_ignore_params`.
  
  Pages that were cached with free-text or long query values, or with unlisted parameters, now are not cached. To adjust, set `cache_safe_query_var_pattern(s)` / `cache_safe_query_var_max_count` or list the parameters in `cache_relevant_query_vars`.
- `ControllerExtension`: it now calls `hasCacheSafeQueryVars()` on the controller and returns no-cache if it fails (same effect as above).
- `PageControllerExtension`: long query values (over `cache_relevant_query_var_max_length`) now get `~` plus an md5 of the full value in the cache key. Cache keys differ from before, so existing caches are invalidated.
- `PageExtension`: in non-live mode, `user_error(E_USER_ERROR)` is replaced by a thrown `RuntimeException` when the page has the deprecated `updateCacheControl()` or `canCachePage()` methods. Code or tests that relied on the old error handling will now see an exception. Move `canCachePage` to the controller and remove `updateCacheControl`.
- `SetResourceCachingInHtaccess::flush()`: the `.htaccess` update now runs in a shutdown function instead of immediately on flush (dev CLI only). It happens later, after flush completes.
- `DataObjectExtension::canUpdateCache()`: always returns false for `ObjectsUpdated`, even if it is listed in `included_classes_for_caching`.
- `SimpleTemplateCachingSiteConfigExtension::MAX_OBJECTS_UPDATED` is now a typed constant (`private const int`). This needs PHP 8.3+.
- Code uses `array_any()` (PHP 8.4+) and `#[Override]`, so PHP 8.4 is effectively required (unconfirmed; the PHP constraint is not in composer.json).

### Composer

- `silverstripe/cms` changed from `^4.0 || ^5.0` to `^6`. Silverstripe 4 and 5 are no longer supported. Upgrade the site to Silverstripe 6 first, or stay on branch `5`.
- Newly required: `silverstripe/framework` `^6.3.10`, `silverstripe/siteconfig` `^6`, `silverstripe/versioned` `^3`.
