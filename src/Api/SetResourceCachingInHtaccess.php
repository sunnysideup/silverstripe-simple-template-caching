<?php

namespace Sunnysideup\SimpleTemplateCaching\Api;

use SilverStripe\Control\Controller;
use SilverStripe\Control\Director;
use SilverStripe\Core\Config\Configurable;
use SilverStripe\Core\Flushable;
use SilverStripe\Core\Injector\Injector;
use SilverStripe\ORM\DB;
use SilverStripe\Security\Security;
use Throwable;

class SetResourceCachingInHtaccess implements Flushable
{
    use Configurable;

    public static function flush()
    {
        if (Director::isDev() && Director::is_cli() && Security::database_is_ready()) {
            // Defer the actual execution until the very end of the PHP script
            register_shutdown_function(function () {
                try {
                    Injector::inst()->get(self::class)->updateHtaccess(true);
                } catch (Throwable $throwable) {
                    DB::alteration_message(
                        sprintf(
                            'Error updating .htaccess: %s (in %s:%d)',
                            $throwable->getMessage(),
                            $throwable->getFile(),
                            $throwable->getLine()
                        ),
                        'deleted'
                    );
                }
            });
        }
    }

    /**
     * 864000 = ten days
     */
    private static string $image_cache_directive = '
# Uploaded assets (filenames may change less predictably) - cache lighter - one day
# setifempty: do not override the Cache-Control header of files that are served by PHP (e.g. protected files)
Header setifempty Cache-Control "public, max-age=86400" "expr=%{REQUEST_URI} =~ m#^/(?:assets|_resources)/.*\.(?:png|jpe?g|gif|webp|svg|avif|ico)$#"';

    private static string $pdf_cache_directive = '
# PDFs/XML - don\'t cache
Header set Cache-Control "private, max-age=0, must-revalidate" "expr=%{REQUEST_URI} =~ m#^/(?:assets|_resources)/.*\.(?:pdf|xml)$#"';

    private static string $css_and_js_cache_directive = '
# Theme-built assets (usually cache-busted) - cache hard
Header set Cache-Control "public, max-age=31536000, immutable" "expr=%{REQUEST_URI} =~ m#^/_resources/.*\.(?:css|js)$#"';

    private static string $font_cache_directive = '
# Font - just cache hard
Header set Cache-Control "public, max-age=31536000, immutable" "expr=%{REQUEST_URI} =~ m#^/_resources/.*\.(?:woff2?|ttf|otf|eot)$#"';

    public function updateHtaccess(?bool $verbose = false)
    {
        FasterSiteConfig::current_site_config();
        foreach (
            [
                'IMAGE_CACHE_DIRECTIVE' => $this->config()->get('image_cache_directive'),
                'PDF_CACHE_DIRECTIVE' => $this->config()->get('pdf_cache_directive'),
                'CSS_JS_CACHE_DIRECTIVE' => $this->config()->get('css_and_js_cache_directive'),
                'FONT_CACHE_DIRECTIVE' => $this->config()->get('font_cache_directive'),
            ] as $key => $value
        ) {
            $this->updateHtaccessForOne($key, $value, $verbose);
        }
    }

    protected function updateHtaccessForOne(string $code, string $toAdd, ?bool $verbose = false)
    {
        $htaccessPath = Controller::join_links(Director::publicFolder(), '.htaccess');
        $htaccessContent = file_get_contents($htaccessPath);
        $originalContent = $htaccessContent;

        // Define start and end comments
        $startComment = PHP_EOL . '# auto add start ' . $code;
        $endComment = PHP_EOL . '# auto add end ' . $code . PHP_EOL . PHP_EOL;

        // Full content to replace or add
        $toAddFull = $startComment . $toAdd . $endComment;

        // Check if the section already exists
        $pattern = '/' . preg_quote($startComment, '/') . '.*?' . preg_quote($endComment, '/') . '/s';
        if (preg_match($pattern, $htaccessContent)) {
            // Replace existing content between the start and end comments
            $htaccessContent = preg_replace($pattern, $toAddFull, $htaccessContent);
        } else {
            // Prepend the new content if not found
            $htaccessContent = $toAddFull . $htaccessContent;
        }
        if ($originalContent !== $htaccessContent) {
            // Save the updated .htaccess file
            if ($verbose) {
                DB::alteration_message('Updating .htaccess file with ' . $code . ' cache directive', 'created');
            }
            if (! is_writable($htaccessPath) && $verbose) {
                DB::alteration_message('The .htaccess file is not writable: ' . $htaccessPath, 'deleted');
            }
            file_put_contents($htaccessPath, $htaccessContent);
        }
    }
}
