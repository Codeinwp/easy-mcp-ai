<?php

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

return array(
    'Easy_MCP_AI\\Tools\\SEO\\Rankmath_Get_Head' => array(
        'description' => 'Gets the rendered SEO head HTML for a URL on this site via the Rank Math REST endpoint. Only this site\'s URLs are accepted: Rank Math validates the `url` argument and rejects any host other than this site, returning rest_invalid_param (HTTP 400), which this tool surfaces as an error. For same-site URLs, Rank Math strips this site\'s home_url prefix and re-parses the remainder as a path, so a same-site URL that does not resolve to a real page silently returns HTTP 200 with the front page\'s or a 404\'s head data rather than erroring — always pass a URL you know exists. Requires Rank Math\'s setup to be finished (the account step of its setup wizard connected or skipped; until then Rank Math registers no REST route) and Headless CMS Support to be enabled in Rank Math → General Settings → Others → Headless CMS Support.',
        'inputSchema' => array(
            'type' => 'object',
            'properties' => array(
                'url' => array(
                    'type' => 'string',
                    'description' => 'The URL to get SEO head data for.',
                ),
            ),
            'required' => array(
                'url',
            ),
        ),
    ),
    'Easy_MCP_AI\\Tools\\SEO\\Rankmath_Get_Post_Seo' => array(
        'description' => 'Gets all Rank Math SEO meta fields for a post: title, description, focus keyword, robots settings, canonical URL, Open Graph fields, and Twitter card fields, including the social image attachment IDs (Rank Math shows the image by its ID), the image overlay settings and rank_math_twitter_use_facebook (empty or "on": the X card copies the Facebook fields). Reads directly from postmeta, so a field never saved is "". Rank Math\'s own rank-math/get-post-seo-meta ability returns the description Rank Math prints instead, which falls back to the excerpt and then a template when none is saved: use this tool to find posts without a description. schema is what Rank Math\'s Schema module prints for the post, { source, types, schemas }: source is "post" for its own schemas or None, "default" for the post type\'s default; empty types means no schema is printed; schemas holds each stored one\'s id, type and properties, with Rank Math variables such as %seo_title% as saved. schema is null, with the reason in schema_unavailable, while the module is off or the account may not edit schemas.',
        'inputSchema' => array(
            'type' => 'object',
            'properties' => array(
                'post_id' => array(
                    'type' => 'integer',
                    'description' => 'The ID of the post.',
                ),
            ),
            'required' => array(
                'post_id',
            ),
        ),
    ),
    'Easy_MCP_AI\\Tools\\SEO\\Rankmath_Update_Post_Seo' => array(
        'description' => 'Updates Rank Math SEO fields on a post by writing to the Rank Math postmeta keys. Fields: title (rank_math_title), description (rank_math_description), focus_keyword (rank_math_focus_keyword), canonical_url (rank_math_canonical_url), facebook_title, facebook_description, facebook_image or facebook_image_id, twitter_title, twitter_description, twitter_image or twitter_image_id, twitter_use_facebook, facebook_enable_image_overlay, facebook_image_overlay, twitter_enable_image_overlay, twitter_image_overlay, robots (array of index/noindex/follow/nofollow/noarchive/noimageindex/nosnippet), advanced_robots (array), breadcrumb_title, primary_term + taxonomy, pillar_content (boolean). Rank Math builds a post\'s social image from a Media Library attachment and never prints an image URL, so an image URL must be a Media Library image (its attachment ID is stored with it) and is refused otherwise. While twitter_use_facebook is on (Rank Math\'s default), the X card copies the Facebook title, description, image and overlay, so a twitter_* field is refused unless the call also sends twitter_use_facebook: false or the post already has it off. Returns { post_id, updated_fields, fields }: `fields` is the stored value of every field sent, read back after the write (robots and advanced_robots as arrays, pillar_content, twitter_use_facebook and the overlay switches as booleans, the image IDs as integers), so a value re-sent unchanged, which updated_fields leaves out, is confirmed too.',
        'inputSchema' => array(
            'type' => 'object',
            'properties' => array(
                'post_id' => array(
                    'type' => 'integer',
                    'description' => 'The ID of the post.',
                ),
                'title' => array(
                    'type' => 'string',
                    'description' => 'The SEO title (rank_math_title).',
                ),
                'description' => array(
                    'type' => 'string',
                    'description' => 'The meta description (rank_math_description).',
                ),
                'focus_keyword' => array(
                    'type' => 'string',
                    'description' => 'The focus keyword (rank_math_focus_keyword).',
                ),
                'canonical_url' => array(
                    'type' => 'string',
                    'description' => 'The canonical URL (rank_math_canonical_url).',
                ),
                'facebook_title' => array(
                    'type' => 'string',
                    'description' => 'The Facebook/Open Graph title (rank_math_facebook_title).',
                ),
                'facebook_description' => array(
                    'type' => 'string',
                    'description' => 'The Facebook/Open Graph description (rank_math_facebook_description).',
                ),
                'twitter_title' => array(
                    'type' => 'string',
                    'description' => 'The Twitter card title (rank_math_twitter_title).',
                ),
                'twitter_description' => array(
                    'type' => 'string',
                    'description' => 'The Twitter card description (rank_math_twitter_description).',
                ),
                'facebook_image' => array(
                    'type' => 'string',
                    'description' => 'The Facebook/Open Graph image: the URL of a Media Library image, or of one of its sizes (rank_math_facebook_image, with its attachment ID in rank_math_facebook_image_id). "" removes the image. A URL that is not a Media Library image is refused.',
                ),
                'facebook_image_id' => array(
                    'type' => 'integer',
                    'description' => 'The Facebook/Open Graph image as a Media Library attachment ID (rank_math_facebook_image_id, with its URL in rank_math_facebook_image). 0 removes the image.',
                ),
                'twitter_image' => array(
                    'type' => 'string',
                    'description' => 'The X card image: the URL of a Media Library image, or of one of its sizes (rank_math_twitter_image, with its attachment ID in rank_math_twitter_image_id). "" removes the image. Needs twitter_use_facebook off.',
                ),
                'twitter_image_id' => array(
                    'type' => 'integer',
                    'description' => 'The X card image as a Media Library attachment ID (rank_math_twitter_image_id). 0 removes the image. Needs twitter_use_facebook off.',
                ),
                'twitter_use_facebook' => array(
                    'type' => 'boolean',
                    'description' => 'Whether the X card copies the Facebook title, description, image and overlay (rank_math_twitter_use_facebook). Rank Math copies them until this is false.',
                ),
                'facebook_enable_image_overlay' => array(
                    'type' => 'boolean',
                    'description' => 'Whether Rank Math draws an icon over the Facebook image (rank_math_facebook_enable_image_overlay).',
                ),
                'facebook_image_overlay' => array(
                    'type' => 'string',
                    'description' => 'The icon drawn over the Facebook image while the overlay is on (rank_math_facebook_image_overlay): one of Rank Math\'s overlay images, "play" and "gif" by default.',
                ),
                'twitter_enable_image_overlay' => array(
                    'type' => 'boolean',
                    'description' => 'Whether Rank Math draws an icon over the X card image (rank_math_twitter_enable_image_overlay). Needs twitter_use_facebook off.',
                ),
                'twitter_image_overlay' => array(
                    'type' => 'string',
                    'description' => 'The icon drawn over the X card image while its overlay is on (rank_math_twitter_image_overlay): "play", "gif" or another of Rank Math\'s overlay images. Needs twitter_use_facebook off.',
                ),
                'robots' => array(
                    'type' => 'array',
                    'items' => array(
                        'type' => 'string',
                    ),
                    'description' => 'Robots meta (rank_math_robots) as an array of tokens. Allowed: index, noindex, follow, nofollow, noarchive, noimageindex, nosnippet. When both are sent, Rank Math prints noindex rather than index and nofollow rather than follow. Text is also accepted, split at commas and spaces. An empty entry read from a post (Rank Math\'s SEOPress importer stores one) is kept when sent back in the array.',
                ),
                'advanced_robots' => array(
                    'type' => 'object',
                    'description' => 'Advanced robots (rank_math_advanced_robots): an object with any of max-snippet, max-video-preview and max-image-preview, each a number, text or false (off). Any other key is refused.',
                ),
                'breadcrumb_title' => array(
                    'type' => 'string',
                    'description' => 'The breadcrumb title (rank_math_breadcrumb_title).',
                ),
                'primary_term' => array(
                    'type' => 'integer',
                    'description' => 'The primary term ID (rank_math_primary_{taxonomy}). Requires taxonomy.',
                ),
                'taxonomy' => array(
                    'type' => 'string',
                    'description' => 'The taxonomy slug for primary_term (e.g. category). Required when primary_term is set.',
                ),
                'pillar_content' => array(
                    'type' => 'boolean',
                    'description' => 'Whether this is pillar content (rank_math_pillar_content).',
                ),
            ),
            'required' => array(
                'post_id',
            ),
        ),
    ),
    'Easy_MCP_AI\\Tools\\SEO\\Rankmath_Update_Post_Schema' => array(
        'description' => 'Sets the schema (structured data) Rank Math SEO prints for one post, as the Schema tab of Rank Math\'s editor saves it. schema_type is the type to print (Article, Service, Product, Recipe, Event, JobPosting, …), "none" for no schema, or "default" for the post type\'s default. properties are that type\'s schema.org fields. While the post already has a schema of the same kind, only the fields sent change: objects such as offers are merged, lists are replaced, and "" removes a field or puts Rank Math\'s default back. Another type replaces the stored schema; fields left out then get Rank Math\'s editor defaults, such as %seo_title% for the headline. Rank Math variables (%title%, %excerpt%, %customfield(name)%) are kept and filled in when the page is printed. A value the type\'s form would not take is refused and nothing is changed. A post holding several schemas (Rank Math PRO) is refused a type; "none" and "default" remove them all. Returns { post_id, changed, schema, removed, stored_differently, warnings }: changed is false when the post already had it; schema is what is stored now, { source, types, schemas }, where source "default" means the post type\'s default applies and empty types means nothing is printed; removed holds the schemas this call deleted; stored_differently lists fields not stored as sent (Rank Math\'s sanitiser strips HTML, collapses whitespace, writes & as &amp; and drops % plus two digits). Needs Rank Math\'s Schema module on and its rank_math_onpage_snippet capability.',
        'inputSchema' => array(
            'type' => 'object',
            'properties' => array(
                'post_id' => array(
                    'type' => 'integer',
                    'description' => 'The ID of the post.',
                ),
                'schema_type' => array(
                    'type' => 'string',
                    'enum' => array(
                        'none',
                        'default',
                        'Article',
                        'BlogPosting',
                        'NewsArticle',
                        'Book',
                        'Course',
                        'Event',
                        'BusinessEvent',
                        'ChildrensEvent',
                        'ComedyEvent',
                        'DanceEvent',
                        'DeliveryEvent',
                        'EducationEvent',
                        'ExhibitionEvent',
                        'Festival',
                        'FoodEvent',
                        'LiteraryEvent',
                        'MusicEvent',
                        'PublicationEvent',
                        'SaleEvent',
                        'ScreeningEvent',
                        'SocialEvent',
                        'SportsEvent',
                        'TheaterEvent',
                        'VisualArtsEvent',
                        'JobPosting',
                        'MusicGroup',
                        'MusicAlbum',
                        'Person',
                        'Product',
                        'Recipe',
                        'Restaurant',
                        'Service',
                        'SoftwareApplication',
                        'VideoObject',
                        'WooCommerceProduct',
                        'EDDProduct',
                    ),
                    'description' => 'The schema.org type to print, "none" for no schema, or "default" to go back to the post type\'s default (Rank Math prints a default for existing posts only when it is an Article type or a shop product). WooCommerceProduct and EDDProduct are built from the shop\'s product data and take no properties.',
                ),
                'properties' => array(
                    'type' => 'object',
                    'description' => 'The type\'s schema.org fields by name, without @type, for example { "name": "Dog walking", "serviceType": "Pet care", "offers": { "price": "20", "priceCurrency": "EUR" } }. Fields by type. Article: headline, description, keywords, author, datePublished, dateModified, image, articleSection. Book: name, image, url, author, hasPart, review (url required). Course: name, description, image, provider, hasCourseInstance, offers, review. Event: name, description, image, eventStatus, eventAttendanceMode, startDate, endDate, location, performer, offers, review (startDate required). JobPosting: title, description, datePosted, hiringOrganization, image, baseSalary, validThrough, employmentType, id, jobLocation. Music: name, description, image, url. Person: name, description, email, address, gender, jobTitle. Product: name, description, image, sku, brand, gtin8, mpn, isbn, offers, review. Recipe: name, description, image, datePublished, author, prepTime, cookTime, totalTime, recipeCategory, recipeCuisine, keywords, recipeYield, nutrition, recipeIngredient, recipeInstructions, video, review. Restaurant: name, description, image, telephone, priceRange, address, geo, openingHoursSpecification, servesCuisine, hasMenu. Service: name, description, image, serviceType, offers. SoftwareApplication: name, description, image, operatingSystem, applicationCategory, offers, review. VideoObject: name, description, uploadDate, thumbnailUrl, embedUrl, contentUrl, duration. Object fields: address { streetAddress, addressLocality, addressRegion, postalCode, addressCountry }, author { name }, baseSalary { currency, value }, baseSalary.value { value, unitText }, brand { name }, courseSchedule { duration, repeatCount, repeatFrequency, startDate, endDate }, geo { latitude, longitude }, hasCourseInstance { courseMode, courseWorkload, courseSchedule }, hasPart { name, bookEdition, isbn, url, author, datePublished, bookFormat }, hiringOrganization { name, sameAs, logo }, image { url }, itemListElement { text }, jobLocation { name, url, address }, location { name, url, address }, nutrition { calories }, offers { name, category, url, price, priceCurrency, availability, validFrom, priceValidUntil, inventoryLevel }, openingHoursSpecification { dayOfWeek, opens, closes }, performer { name, sameAs }, provider { name, sameAs }, recipeInstructions { name, itemListElement }, review { datePublished, dateModified, author, reviewRating }, reviewRating { ratingValue, worstRating, bestRating }, video { name, description, embedUrl, contentUrl, thumbnailUrl, duration, uploadDate }. Lists of text: recipeIngredient, servesCuisine, dayOfWeek, employmentType. recipeInstructions is one text or sections; an online event\'s location is { "@type": "VirtualLocation", "url": "…" }, a mixed event\'s a list of one VirtualLocation and one Place. Durations are ISO 8601, such as PT30M.',
                ),
            ),
            'required' => array(
                'post_id',
                'schema_type',
            ),
        ),
    ),
    'Easy_MCP_AI\\Tools\\SEO\\Rankmath_List_Redirects' => array(
        'description' => 'Lists the redirects of Rank Math SEO\'s Redirections module, newest first. Optional: `search` (part of a source or target), `status` ("active", "inactive", "trashed", or "any" = everything outside the trash, the default), `per_page` (1-200, default 20), `page` (1-based). Returns { redirects: [{ id, sources: [{ pattern, comparison, ignore_case }], target, code, status, hits, created, updated, last_accessed }], total, page, per_page, total_pages }. `target` is null for a 410 or 451. Requires Rank Math with its Redirections module on.',
        'inputSchema' => array(
            'type' => 'object',
            'properties' => array(
                'search' => array(
                    'type' => 'string',
                    'description' => 'Part of a source pattern or of the target (substring).',
                ),
                'status' => array(
                    'type' => 'string',
                    'enum' => array(
                        'any',
                        'active',
                        'inactive',
                        'trashed',
                    ),
                    'description' => 'Only redirects with this status. Default: any (everything outside the trash).',
                ),
                'per_page' => array(
                    'type' => 'integer',
                    'description' => 'Redirects per page, 1-200.',
                    'default' => 20,
                    'minimum' => 1,
                    'maximum' => 200,
                ),
                'page' => array(
                    'type' => 'integer',
                    'description' => 'Page number, starting at 1.',
                    'default' => 1,
                    'minimum' => 1,
                ),
            ),
            'required' => array(),
        ),
    ),
    'Easy_MCP_AI\\Tools\\SEO\\Rankmath_Get_Redirect' => array(
        'description' => 'Gets one redirect of Rank Math SEO\'s Redirections module by id, including one in the trash. Required: `id` (from wp_rm_list_redirects). Returns { redirect: { id, sources: [{ pattern, comparison, ignore_case }], target, code, status, hits, created, updated, last_accessed } }; `target` is null for a 410 or 451. An id that names no redirect is refused.',
        'inputSchema' => array(
            'type' => 'object',
            'properties' => array(
                'id' => array(
                    'type' => 'integer',
                    'description' => 'Redirect id.',
                ),
            ),
            'required' => array(
                'id',
            ),
        ),
    ),
    'Easy_MCP_AI\\Tools\\SEO\\Rankmath_Delete_Redirects' => array(
        'description' => 'Moves redirects of Rank Math SEO\'s Redirections module to its trash (Rank Math empties the trash after 30 days; wp_rm_update_redirect with status "active" restores one), or with `force: true` deletes them permanently. Required: `redirect_ids` (1-100 ids from wp_rm_list_redirects). If any id names no redirect, nothing is changed and the call is refused. Returns { deleted, permanent, redirect_ids, already_in_trash }: `deleted` is false when nothing changed (every redirect was already in the trash).',
        'inputSchema' => array(
            'type' => 'object',
            'properties' => array(
                'redirect_ids' => array(
                    'type' => 'array',
                    'items' => array(
                        'type' => 'integer',
                    ),
                    'description' => 'Redirect ids, 1-100.',
                ),
                'force' => array(
                    'type' => 'boolean',
                    'description' => 'Delete permanently instead of moving to the trash. Default: false.',
                    'default' => false,
                ),
            ),
            'required' => array(
                'redirect_ids',
            ),
        ),
    ),
    'Easy_MCP_AI\\Tools\\SEO\\Rankmath_Get_Settings' => array(
        'description' => 'Gets Rank Math SEO\'s site-wide settings that wp_rm_update_settings changes, as Rank Math reads them: the noindex switches for paginated pages, search results and password-protected pages, the 404 title, the social profiles (Facebook page, Twitter username, additional profile URLs), the Image SEO alt and title formats, the custom robots.txt text, and the Local SEO tab (Person or Company, names, logo, URL, email, phone, address, business type, opening hours, phone numbers, price range, additional info, whether a Maps API key is set, geo, About and Contact pages), the webmaster verification codes (google_verify, bing_verify and so on), post_type_archives: the archive title and description of each post type that has an archive, "" where Rank Math prints its fallback, taxonomy_archives: each taxonomy\'s archive title, description, custom_robots and robots, and post_type_schemas: each post type\'s default schema. Returns { settings, about, not_applied, robots_txt }: settings holds each field\'s value under the name wp_rm_update_settings takes; about gives each one\'s name on Rank Math\'s screen and what it does (noindex_paginated_pages does not reach the pages of a post split with <!--nextpage-->, whatever its label says); not_applied lists fields that have no effect on this site or that Rank Math\'s own screen would not offer, with the reason (Image SEO, Local SEO or Schema module off; a field for a Person while the site is an Organization, or the reverse; robots.txt not served); the Maps API key is never returned, only "set, ending in" its last 4 characters; robots_txt is { served_from, editable, reason }, where served_from is physical_file (a robots.txt file in the site root is served instead), rank_math (the custom text) or wordpress (WordPress\'s default, with Rank Math\'s Sitemap line). Fields of a Rank Math settings group the user lacks the capability for are left out. Requires Rank Math\'s rank_math_titles capability (administrators by default); the Image SEO, robots.txt and verification fields also rank_math_general.',
        'inputSchema' => array(
            'type' => 'object',
            'properties' => (object) array(),
        ),
    ),
);
