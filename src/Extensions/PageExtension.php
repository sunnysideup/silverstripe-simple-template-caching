<?php

namespace Sunnysideup\SimpleTemplateCaching\Extensions;

use RuntimeException;
use SilverStripe\Control\Director;
use SilverStripe\Core\Extension;
use SilverStripe\Forms\CheckboxField;
use SilverStripe\Forms\FieldList;
use SilverStripe\Forms\LiteralField;
use SilverStripe\Forms\NumericField;
use Sunnysideup\SimpleTemplateCaching\Api\FasterSiteConfig;

/**
 * Class \Sunnysideup\SimpleTemplateCaching\Extensions\PageExtension.
 *
 * @property Page|PageExtension $owner
 * @property bool $NoCachingAtAll
 * @property bool $NeverCachePublicly
 * @property int $PublicCacheDurationInSeconds
 * @property int $CloudflareCacheDurationInSeconds
 */
class PageExtension extends Extension
{
    private static $db = [
        'NoCachingAtAll' => 'Boolean',
        'NeverCachePublicly' => 'Boolean',
        'PublicCacheDurationInSeconds' => 'Int',
        'CloudflareCacheDurationInSeconds' => 'Int', // set Cloudflare-CDN-Cache-Control
    ];

    /**
     * these fields are added to the settings tab (Cache) so should not be scaffolded in the main tab.
     */
    private static array $scaffold_cms_fields_settings = [
        'ignoreFields' => [
            'NoCachingAtAll',
            'NeverCachePublicly',
            'PublicCacheDurationInSeconds',
            'CloudflareCacheDurationInSeconds',
        ],
    ];

    public function updateSettingsFields(FieldList $fields)
    {
        $owner = $this->getOwner();
        // Tier 1: template caching only
        $fields->addFieldsToTab(
            'Root.Cache',
            [
                CheckboxField::create(
                    'NoCachingAtAll',
                    'Turn off template caching for this page'
                )->setDescription(
                    'The header, menu, content and footer of this page are not cached on our server.<br />
                    Not recommended: the page will load more slowly and this is not needed for most pages.'
                ),
            ]
        );

        // Tier 2: includes tier 1. Only relevant when this page can be cached publicly (browser / CDN) for more than 0 seconds
        if ($owner->PageCanBeCachedPublicly() || (bool) $owner->NeverCachePublicly) {
            $fields->addFieldsToTab(
                'Root.Cache',
                [
                    CheckboxField::create(
                        'NeverCachePublicly',
                        'Do not cache this page at all (template cache, browser and CDN)'
                    )->setDescription(
                        'Pages on this site are cached for visitors for more than 0 seconds. Tick this to exclude this page completely,
                        e.g. when it can look different for different visitors or contains a form.<br />
                        This includes the option above.<br />
                        Some search forms can be exempt from this.'
                    ),
                ]
            );
        }

        if (! (bool) $owner->NeverCachePublicly) {
            $fields->addFieldsToTab(
                'Root.Cache',
                [
                    NumericField::create(
                        'PublicCacheDurationInSeconds',
                        'In seconds, how long can this be cached for?'
                    )
                        ->setDescription(
                            'Use with care!<br />
                            Leave empty or zero to use the default value for the site<br />
                            This should only be used on pages that should be the same for all users and that should be accessible publicly.<br />
                            You can also set this value <a href="/admin/settings#Root_Caching">for the whole site</a>.<br />
                            Caching is ' . (FasterSiteConfig::current_site_config()->HasCaching ? '' : 'NOT') . ' allowed on for this site.<br />
                            The current value for the whole site is ' . FasterSiteConfig::current_site_config()->PublicCacheDurationInSeconds . ' seconds.<br />
                            '
                        ),

                ]
            );

            $fields->addFieldsToTab(
                'Root.Cache',
                [
                    NumericField::create(
                        'CloudflareCacheDurationInSeconds',
                        'In seconds, how long can this be cached for on Cloudflare CDN?'
                    )
                        ->setDescription(
                            'Use with care! Only use when Cloudflare CDN is enabled.<br />
                            Leave empty or zero to use the default value for the site<br />
                            This should only be used on pages that should be the same for all users and that should be accessible publicly.<br />
                            You can also set this value <a href="/admin/settings#Root_Caching">for the whole site</a>.<br />
                            Caching is ' . (FasterSiteConfig::current_site_config()->HasCaching ? '' : 'NOT') . ' allowed on for this site.<br />
                            The current value for the whole site is ' . FasterSiteConfig::current_site_config()->CloudflareCacheDurationInSeconds . ' seconds.<br />
                            '
                        ),

                ]
            );
        }
    }

    /**
     * Update Fields
     * @return FieldList
     */
    public function updateCMSFields(FieldList $fields)
    {
        $owner = $this->getOwner();
        if ($owner->PageCanBeCachedEntirely()) {
            $time = $owner->PageCanBeCachedEntirelyDuration();
            if ($time > 0) {
                $fields->push(
                    LiteralField::create(
                        'CacheInfo',
                        '<p class="message warning">Careful: this page can be cached publicly for up to ' . $time . ' seconds.</p>'
                    )
                );
            }
            $time = $owner->CloudflareCachedEntirelyDuration();
            if ($time > 0) {
                $fields->push(
                    LiteralField::create(
                        'CacheInfo',
                        '<p class="message warning">Careful: this page can be cached on Cloudflare CDN for up to ' . $time . ' seconds.</p>'
                    )
                );
            }
        }

        return $fields;
    }

    /**
     * Would this page be cached for visitors (browser / CDN) if it were not excluded?
     * Used to decide whether the "exclude from public caching" option is worth showing.
     */
    public function PageCanBeCachedPublicly(): bool
    {
        $owner = $this->getOwner();
        $sc = FasterSiteConfig::current_site_config();
        if (! $sc->HasCaching) {
            return false;
        }

        return $owner->PageCanBeCachedEntirelyDuration() > 0
            || $owner->CloudflareCachedEntirelyDuration() > 0;
    }

    public function PageCanBeCachedEntirely(): bool
    {
        $owner = $this->getOwner();

        if ($owner->NeverCachePublicly) {
            return false;
        }

        $sc = FasterSiteConfig::current_site_config();
        if (! $sc->HasCaching) {
            return false;
        }

        // set deprecated methods to error, but not in live!
        if (! Director::isLive()) {
            if ($owner->hasMethod('updateCacheControl')) {
                throw new RuntimeException('The updateCacheControl has been deprecated');
            }
            if ($owner->hasMethod('canCachePage')) {
                throw new RuntimeException('Please add the canCachePage method to your controller, not your page.');
            }
        }

        return true;
    }

    public function PageCanBeCachedEntirelyDuration(): int
    {
        return (int) (
            $this->getOwner()->PublicCacheDurationInSeconds ?:
            FasterSiteConfig::current_site_config()->PublicCacheDurationInSeconds
        );
    }

    public function CloudflareCachedEntirelyDuration(): int
    {
        return (int) (
            $this->getOwner()->CloudflareCacheDurationInSeconds ?:
            FasterSiteConfig::current_site_config()->CloudflareCacheDurationInSeconds
        );
    }

    public function EditCacheSettingsLink(): string
    {
        return str_replace(
            'admin/pages/edit/show/',
            'admin/pages/settings/show/',
            $this->getOwner()->CMSEditLink()
        ) . '#Root_Cache';
    }
}
