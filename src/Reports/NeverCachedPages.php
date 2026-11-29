<?php

namespace Sunnysideup\SimpleTemplateCaching\Reports;

use Page;
use SilverStripe\ORM\DataList;
use SilverStripe\SiteConfig\SiteConfig;

class NeverCachedPages extends BaseCachedReport
{
    public function title()
    {
        return 'Pages that are never cached by browser';
    }

    protected function extraSourceRecords(SiteConfig $sc, $params = null): DataList
    {
        if ($sc->PublicCacheDurationInSeconds > 0) {
            return Page::get()->filter(['NeverCachePublicly' => true]);
        }
        return Page::get()
            ->filterAny(['PublicCacheDurationInSeconds' => 0, 'NeverCachePublicly' => true]);
    }
}
