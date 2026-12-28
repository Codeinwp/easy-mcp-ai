<?php

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

return array(
    'Easy_MCP_AI\\Tools\\Cache\\Clear_Cache' => array(
        'description' => 'Clears this site\'s page, asset and CDN caches through each cache plugin\'s own purge code. Caching plugins already clear a post\'s page when it is saved, and this site\'s SEO, custom-field and post-term tools clear it after they write, so use this when a change is still not visible, or after changes neither covers: `scope: "posts"` with `post_ids` after unpublishing or trashing an item; `scope: "site"` (administrators only) after changing menus, widgets, theme or Customizer settings, CSS, global styles, templates, patterns or site settings, or switching a theme or plugin (at most once every 5 minutes); `scope: "urls"` with this site\'s URLs (no query string), for example a redirect\'s source. `dry_run: true` shows what would be cleared. `include_cdn` and `include_object_cache` (`site` only) also clear the whole CDN zone and the object cache. `include_minified` (`site` only) also makes WP Fastest Cache and WP-Optimize serve newly minified CSS and JS and clears WP Rocket\'s Used CSS (LWS Optimize\'s site clear always deletes its own combined CSS and JS): use it when scripts or styles are still old after a plugin or theme update; a layer that did so shows `minified`. Each `layers[]` entry has a `status`: `cleared` (the cache plugin\'s own purge ran), `queued`, `skipped` (with a reason) or `failed`; `changed: false` means no cache was cleared, and `not_covered` lists caches only the site owner can clear. To check a page, fetch `verify.urls` after `verify.after_seconds`.',
        'inputSchema' => array(
            'type' => 'object',
            'properties' => array(
                'scope' => array(
                    'type' => 'string',
                    'enum' => array(
                        'urls',
                        'posts',
                        'site',
                    ),
                    'description' => 'What to clear: `urls` (the given URLs), `posts` (the given posts and the pages that list them) or `site` (everything).',
                ),
                'urls' => array(
                    'type' => 'array',
                    'items' => array(
                        'type' => 'string',
                    ),
                    'maxItems' => 50,
                    'description' => 'For scope `urls` only: absolute URLs of this site, or paths starting with /, with no query string. At most 50.',
                ),
                'post_ids' => array(
                    'type' => 'array',
                    'items' => array(
                        'type' => 'integer',
                    ),
                    'maxItems' => 50,
                    'description' => 'For scope `posts` only: IDs of posts, pages or custom post type items. At most 50.',
                ),
                'caches' => array(
                    'type' => 'array',
                    'items' => array(
                        'type' => 'string',
                        'enum' => array(
                            'rank-math-sitemap',
                            'seo-sitemaps',
                            'woocommerce',
                            'the-events-calendar',
                            'smart-slider-3',
                            'tablepress',
                            'popup-maker',
                            'smash-balloon',
                            'facetwp',
                            'optimole',
                            'elementor',
                            'autoptimize',
                            'litespeed-cache',
                            'wp-rocket',
                            'wp-super-cache',
                            'wp-fastest-cache',
                            'wp-optimize',
                            'w3-total-cache',
                            'jetpack-boost',
                            'breeze',
                            'sg-cachepress',
                            'cache-enabler',
                            'speedycache',
                            'hummingbird',
                            'nitropack',
                            'clearfy',
                            'xspeed',
                            'wp-compress',
                            'spinupwp',
                            'flyingpress',
                            'seraphinite-accelerator',
                            'tenweb-speed-optimizer',
                            'ezcache',
                            'lws-optimize',
                            'berqwp',
                            'nginx-helper',
                            'proxy-cache-purge',
                            'clp-varnish-cache',
                            'kinsta',
                            'wp-engine',
                            'godaddy',
                            'pressable',
                            'pressidium',
                            'flywp',
                            'pantheon',
                            'wordpress-vip',
                            'bigscoots',
                            'super-page-cache',
                            'cloudflare',
                            'object-cache',
                        ),
                    ),
                    'description' => 'Optional: clear only these caches (ids as `layers[].id` shows them). Omit to clear every cache that applies. An id not active on this site is refused.',
                ),
                'dry_run' => array(
                    'type' => 'boolean',
                    'default' => false,
                    'description' => 'Report what each cache would do without clearing anything.',
                ),
                'include_cdn' => array(
                    'type' => 'boolean',
                    'default' => false,
                    'description' => 'Scope `site` only: also purge a whole CDN zone (for example Cloudflare), which every visitor then refills from the server.',
                ),
                'include_object_cache' => array(
                    'type' => 'boolean',
                    'default' => false,
                    'description' => 'Scope `site` only: also flush the persistent object cache (Redis, Memcached). It resets this plugin\'s rate limits and makes the server forget this session\'s settings; on a multisite network it needs a super admin.',
                ),
                'include_minified' => array(
                    'type' => 'boolean',
                    'default' => false,
                    'description' => 'Scope `site` only: also make WP Fastest Cache and WP-Optimize serve newly minified and combined CSS and JS files, and clear WP Rocket\'s Used CSS (Remove Unused CSS), which their plain clears keep. LWS Optimize\'s site clear always deletes its combined files, and with this its row says so. Pages rebuild them on their next view.',
                ),
            ),
            'required' => array(
                'scope',
            ),
        ),
    ),
);
