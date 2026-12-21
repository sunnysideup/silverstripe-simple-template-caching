# Silverstripe Simple Template Caching
[![Build Status](https://travis-ci.org/sunnysideup/silverstripe-simple-template-caching.svg?branch=master)](https://travis-ci.org/sunnysideup/silverstripe-simple-template-caching)
[![Scrutinizer Code Quality](https://scrutinizer-ci.com/g/sunnysideup/silverstripe-simple-template-caching/badges/quality-score.png?b=master)](https://scrutinizer-ci.com/g/sunnysideup/silverstripe-simple-template-caching/?branch=master)
[![codecov.io](https://codecov.io/github/sunnysideup/silverstripe-simple-template-caching/coverage.svg?branch=master)](https://codecov.io/github/sunnysideup/silverstripe-simple-template-caching?branch=master)

[![Latest Stable Version](https://poser.pugx.org/sunnysideup/simple-template-caching/version)](https://packagist.org/packages/sunnysideup/simple-template-caching)
[![License](https://poser.pugx.org/sunnysideup/simple-template-caching/license)](https://packagist.org/packages/sunnysideup/simple-template-caching)
[![Monthly Downloads](https://poser.pugx.org/sunnysideup/simple-template-caching/d/monthly)](https://packagist.org/packages/sunnysideup/simple-template-caching)


## TL;DR

Caching is a not a simple matter.  You want to cache as much as you can without caching things that should not be cached.

This module looks at several caching options:

1. *Simplified Template Caching*.  This is not specific to this module, but it helps you make it easy.
   To use this module, basically check out the template ideas below and then
   review the caching details in the `siteconfig` (SiteConfig) to tune it.
   You can also add your own caching rules, etc...

2. *Whole Page Caching*.  This can be used in conjunction with a CDN.
   Check the `admin/settings` (SiteConfig) for details. Use with care.

3. *Resource Caching* 
    Check the `admin/settings` (SiteConfig) for details. Use with care.

### simplified template caching

Here is how to use it in the Page.ss file (or similar):

The if statements (e.g. `HasCacheKeyMenu`) you can leave out if you want to cache even if there are
unique things happening on the page e.g. user logged in, request vars, etc...These unique things will
be taken into account when the cache is created.

#### low to high risk caching

1. add the `HasMyCacheKey...` only cached for simple page requests (e.g. not logged in, no get variables, etc...)
2. without the `HasMyCacheKey...` you are caching for all requests, including logged in users, get variables, etc...
3. for something that always stays the same, you can use something like: `$CacheKeyMenu(false, true)`
   which is cached the same for all pages (first parameter), and ignore get requests (second parameter).

```html

<!doctype html>
<html lang="$ContentLocale">
<head>
    <title>example</title>
</head>
<body>

    <% if $HasCacheKeyHeader %>
    <% cached $CacheKeyHeader %>
        <!-- cached header, one per site! -->
        <% include Header %>
    <% end_cached %>
    <% else %>
        <% include Header %>
    <% end_if %>

    <% if $HasCacheKeyMenu %>
        <% cached $CacheKeyMenu %>
            <!-- cached menu unique for each page -->
            <% include MenuDifferentPerPage %>
        <% end_cached %>
    <% else %>
        <% include MenuDifferentPerPage %>
    <% end_if %>
    
    <!-- the first param is if it is unique for every page, the second forces caching even if there are get variables, etc... -->
    <% cached $CacheKeyMenu(false, true) %>
        <!-- cached menu the same for whole site, no matter what! -->
        <% include AlwaysTheSameMenu %>
    <% end_cached %>

    <% cached $CacheKeyMenu(false) %>
        <!-- 
         cached menu the same for whole site, 
         takes url, request vars and member details into account 
         -->
        <% include AlwaysTheSameMenu %>
    <% end_cached %>

        
    <% if $HasCacheKeyContent %>
        <% cached $CacheKeyContent %>
            <!-- cached content unique for each page -->
            $Layout
        <% end_cached %>
    <% else %>
        $Layout
    <% end_if %>

    <% if $HasCacheKeyFooter %>
    <% cached $CacheKeyFooter %>
        <!-- cached footer, one per site -->
        <% include Footer %>
    <% end_cached %>
    <% else %>
        <% include Footer %>
    <% end_if %>

    <!-- the first param is if it is unique for every page, the second forces caching even if there are get variables, etc... -->
    <% cached $CacheKeyFooter(false, true) %>
        <!-- cached footer, one per site, no matter the request variables, user logged in / whatever! -->
        <% include Footer %>
    <% end_cached %>


</body>
</html>

```

#### Every database change invalidates cache

The cache is invalidated every time the database changes.  
To avoid this happening too often you can set a list of classes that are excluded:

```yml
Sunnysideup\SimpleTemplateCaching\Extensions\DataObjectExtension:
  included_classes_for_caching:
    - MyClass1
    - MyClass2
```

You can also approach it the other way around and list all the classes that should cause an update:
```yml
Sunnysideup\SimpleTemplateCaching\Extensions\DataObjectExtension:
  excluded_classes_for_caching:
    - MyClass1
    - MyClass2
```

By default a whole bunch are being excluded - see: `_config.yml`.

You can also turn this feature off altogether:

```yml
Sunnysideup\SimpleTemplateCaching\Extensions\DataObjectExtension:
  update_cache_on_dataobject_change: false
```

#### exclude pages from being cached

Editors can switch caching off for a single page in the CMS (Settings > Cache). There are two tiers:

1. **Turn off template caching for this page** (`NoCachingAtAll`): the header, menu, content and footer are not cached on the server.
   Not recommended: it makes the page slower.
2. **Do not cache this page at all** (`NeverCachePublicly`): includes tier 1, and the page is also not cached by browsers or the CDN.
   Only shown when pages can be cached publicly for more than 0 seconds (whole page caching is allowed and a cache time is set
   for the page or the site). Use it for pages with a form or personal content.

In code, add the following to your Page (or Home Page or whatever) *Controller*:

```php
function canCachePage() : bool
{
     return false;
}
```

This switches off both whole page caching and the cached template parts for that controller.

To add a specific key for template caching, you can use:

```php
function CacheKeyContentCustom() : bool
{
     return 'extra-cache-key-goes-here';
}
```

#### To cache any AJAX request

```php
function cacheControlCanCacheAjax() : bool
{
    return true;
}
```

#### To cache a request based on its HTTP GET parameters
```php
function cacheControlCanCacheGetVars(array $getVars) : bool
{
    // cache all requests regardless of GET parameters
    return true;
    // cache only request contains a specific GET parameter e.g. /somePage?kia=ora
    return isset($getVars['kia']) && $getVars['kia'] === 'ora';
}
```

#### To cap how long a page can be cached
Use this when content switches on or off at a scheduled time (e.g. a banner),
so the browser and Cloudflare cache never outlive the switch-over.
It can only shorten the cache time, never lengthen it.
```php
function cacheControlMaxSeconds() : ?int
{
    // e.g. seconds until the next scheduled change, or null for no cap
    return 3600;
}
```

### Note for Cloudflare

It is possible to set the different cache times between a browser and Cloudflare.

For example, if:
- You set the _Cache time_ to `900` (15 minutes)
- You set the _Cache time for Cloudflare CDN_ to `86400` (1 day)
- A page is allowed to be cached

Then the page will response:
```
Cache-Control: private, max-age=900
Cloudflare-CDN-Cache-Control: max-age=86400
```

For more information about CDN-specific cache control, refer to the [official document](https://developers.cloudflare.com/cache/concepts/cdn-cache-control/) on Cloudflare.

#### Query strings (fail closed)

Template fragments (and, through `ControllerExtension`, the HTTP cache headers) are only used when
the query string is safe to cache (`PageControllerExtension::hasCacheSafeQueryVars()`).
A request is **not** cached if:

- `cache_relevant_query_vars` is set and a non-empty query parameter is not listed there (and is not a
  tracking parameter from `cache_key_ignore_params`). An unlisted parameter is not part of the cache key,
  so its value (e.g. a search phrase shown in a form) would be cached and shown to everybody.
- a value does not match `cache_safe_query_var_pattern` (default: `/^[A-Za-z0-9_-]{1,30}$/`, so no free text)
  or the stricter pattern for that parameter in `cache_safe_query_var_patterns` (default: `start` is 1-4 digits).
  If `cache_relevant_query_vars` is empty, parameter names must match the default pattern as well.
- there are more than `cache_safe_query_var_max_count` (default: 6) non-empty values.

Empty values (`?keyword=&topic=12`) are ignored. Set a pattern to an empty string, or the count to `0`,
to switch that part of the check off (not recommended).

Never put free-text parameters (search phrases) in `cache_relevant_query_vars`, and never print request
data in a part of a template that has a cache key that does not include the URL (header, footer, menu).


## Requirements



See [composer.json](composer.json) for details


### Suggested Modules



See [composer.json](composer.json) for details


## Installation


```
composer require sunnysideup/simple-template-caching
```

### Configuration



In the `_config` folder you will find the `simple-template-caching.yml.example`
file that shows options for the configuration of this module.

We recommend that you:

  1. copy these `simple-template-caching.yml.example` files into your
`app/_config` folder (where available - otherwise search for `private static $` in the module to see what can be configured)
  2. remove the .example extension,
  3. delete the lines you do not care about, and
  4. adjust the configurations that you would like to use.


## Contributing



We welcome any contributions. See [CONTRIBUTING.md](CONTRIBUTING.md) for more details.

## Paid assistance



You can pay us to create an improved / adapted version of this module for your own projects.  Please contact us if you like to find out more: [www.sunnysideup.co.nz](http://www.sunnysideup.co.nz).  For exmaple, we can write tests for this module.  

## Author



Sunny Side Up Ltd.


## Care to see more modules?

To find other modules, please visit [ssmods.com](http://ssmods.com/).
