<?php

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

return array(
    'Easy_MCP_AI\\Tools\\Media\\List_Media' => array(
        'description' => 'Lists media library items (`per_page` 10 by default, 100 at most; `page` or `offset`). Filters: `search`, `media_type` (image/video/audio/application), `mime_type` (one exact type, e.g. "image/png"), `author`, `author_exclude`, `parent` (the post an item is attached to; 0 = unattached only) or `parent_exclude` (0 = leave unattached items out), `include` or `exclude` (item IDs), `after` / `before` (upload date, ISO 8601), `status` (inherit by default; private, trash, a comma-separated list, or any = inherit and private), and `taxonomy_filters` / `taxonomy_exclude` (taxonomy slug → term IDs, e.g. {"mlo-category": [12]} for a media folder; attachment taxonomies shown in the REST API only — find them with `wp_get_taxonomies`, their terms with `wp_list_terms`), joined by `taxonomy_relation` (AND by default, or OR). Sort with `orderby` (date by default; id, title, slug, modified, author, parent, include) and `order` (desc by default); items that tie are ordered by ID, so pages never repeat or skip one. `context` edit lists only items you can edit and allows `raw_columns` (each item also carries `raw`, every stored column, post_password masked). Returns { media: [{ id, title, alt_text, mime_type, media_type, source_url, date, parent, terms }], total, total_pages, page, per_page }: `parent` is 0 when unattached, `terms` maps each taxonomy slug to its term IDs. Unattached is not unused: an unattached item can still be a featured image or appear in post content, and an attached one can be unused.',
        'inputSchema' => array(
            'type' => 'object',
            'properties' => array(
                'per_page' => array(
                    'type' => 'integer',
                    'description' => 'Number of media items per page (1-100).',
                    'default' => 10,
                    'minimum' => 1,
                    'maximum' => 100,
                ),
                'page' => array(
                    'type' => 'integer',
                    'description' => 'Page number for pagination.',
                    'default' => 1,
                ),
                'search' => array(
                    'type' => 'string',
                    'description' => 'Search query to filter media items.',
                ),
                'media_type' => array(
                    'type' => 'string',
                    'description' => 'Media type to filter by.',
                    'enum' => array(
                        'image',
                        'video',
                        'audio',
                        'application',
                    ),
                ),
                'mime_type' => array(
                    'type' => 'string',
                    'description' => 'MIME type to filter by (e.g. image/jpeg, application/pdf).',
                ),
                'author' => array(
                    'type' => 'integer',
                    'description' => 'Uploader/author user ID to filter by.',
                ),
                'author_exclude' => array(
                    'type' => 'array',
                    'items' => array(
                        'type' => 'integer',
                    ),
                    'description' => 'Array of author user IDs to EXCLUDE from results.',
                ),
                'parent' => array(
                    'type' => 'integer',
                    'description' => 'Only items attached to this post ID. 0 lists unattached items only. Not with parent_exclude.',
                    'minimum' => 0,
                ),
                'parent_exclude' => array(
                    'type' => 'array',
                    'items' => array(
                        'type' => 'integer',
                    ),
                    'description' => 'Leave out items attached to these post IDs (0 leaves out unattached items). Not with parent, which WordPress lets override it.',
                ),
                'after' => array(
                    'type' => 'string',
                    'description' => 'Only media uploaded on or after this ISO 8601 date-time (e.g. "2026-01-01T00:00:00").',
                ),
                'before' => array(
                    'type' => 'string',
                    'description' => 'Only media uploaded on or before this ISO 8601 date-time (e.g. "2026-12-31T23:59:59").',
                ),
                'taxonomy_filters' => array(
                    'type' => 'object',
                    'description' => 'Only items assigned to these terms: an object keyed by taxonomy slug whose values are arrays of term IDs, e.g. {"mlo-category": [12, 15]}. Only taxonomies registered on attachments and exposed in the REST API are accepted; a JSON string of the same object is also accepted.',
                ),
                'taxonomy_exclude' => array(
                    'type' => 'object',
                    'description' => 'Exclude items assigned to these terms; same shape as taxonomy_filters.',
                ),
                'taxonomy_relation' => array(
                    'type' => 'string',
                    'description' => 'How multiple taxonomies in taxonomy_filters combine.',
                    'enum' => array(
                        'AND',
                        'OR',
                    ),
                    'default' => 'AND',
                ),
                'orderby' => array(
                    'type' => 'string',
                    'description' => 'Field to order results by. include keeps the order of `include`.',
                    'enum' => array(
                        'date',
                        'id',
                        'title',
                        'slug',
                        'modified',
                        'author',
                        'parent',
                        'include',
                    ),
                    'default' => 'date',
                ),
                'order' => array(
                    'type' => 'string',
                    'description' => 'Order direction.',
                    'enum' => array(
                        'asc',
                        'desc',
                    ),
                    'default' => 'desc',
                ),
                'status' => array(
                    'type' => 'string',
                    'description' => 'inherit (default: every ordinary media item), private, trash (only with MEDIA_TRASH), a comma-separated list of those, or any (inherit and private, as WP_Query reads any for attachments). A status other than inherit needs edit_posts.',
                ),
                'context' => array(
                    'type' => 'string',
                    'description' => 'view (default): items you can read. edit: only items you can edit (needs edit_posts).',
                    'enum' => array(
                        'view',
                        'edit',
                    ),
                    'default' => 'view',
                ),
                'include' => array(
                    'type' => 'array',
                    'items' => array(
                        'type' => 'integer',
                    ),
                    'description' => 'Only these IDs (non-empty). With orderby "include", results keep this order.',
                ),
                'exclude' => array(
                    'type' => 'array',
                    'items' => array(
                        'type' => 'integer',
                    ),
                    'description' => 'IDs to leave out. Not with include: WordPress ignores an exclusion when include is given.',
                ),
                'offset' => array(
                    'type' => 'integer',
                    'description' => 'Skip this many matching items. Replaces page: send one or the other.',
                    'minimum' => 0,
                ),
                'raw_columns' => array(
                    'type' => 'boolean',
                    'description' => 'Edit context only. Each item also carries raw: every database column as WordPress stores it (ID, post_author, post_date, post_date_gmt — 0000-00-00 00:00:00 for an unscheduled draft —, post_content, post_title, post_excerpt, post_status, comment_status, ping_status, post_password (masked when set), post_name, to_ping, pinged, post_modified, post_modified_gmt, post_content_filtered, post_parent, guid, menu_order, post_type, post_mime_type, comment_count, filter). Default false.',
                    'default' => false,
                ),
            ),
        ),
    ),
    'Easy_MCP_AI\\Tools\\Media\\Get_Media' => array(
        'description' => 'Gets a single WordPress media attachment by ID. Returns { id, title, alt_text, caption, description, mime_type, source_url (original file URL), media_type (image/video/audio/file), date, post (ID of the post it\'s attached to, 0 if unattached), terms: { "<taxonomy slug>": [term IDs] } (membership in every attachment taxonomy exposed in the REST API, e.g. media folders such as `mlo-category`; empty when none is registered — resolve the IDs with `wp_list_terms`) }. For image attachments the response also includes top-level `width`, `height`, and `file_size` (in bytes) when those details are available. With `include_file: true` the reply also carries the file itself (the one at `source_url`), base64-encoded in an embedded resource after the JSON, and a `file` field { uri, mime_type, bytes } describing it; a file over the size limit (5 MB unless the site changed it), not on this server or outside the uploads folder is refused. Use it only when you cannot download `source_url` yourself.',
        'inputSchema' => array(
            'type' => 'object',
            'properties' => array(
                'media_id' => array(
                    'type' => 'integer',
                    'description' => 'The ID of the media item to retrieve.',
                ),
                'include_file' => array(
                    'type' => 'boolean',
                    'description' => 'Also return the file itself, base64-encoded in an embedded resource. Only when you cannot download source_url, e.g. without network access to this site. Default false.',
                ),
            ),
            'required' => array(
                'media_id',
            ),
        ),
    ),
    'Easy_MCP_AI\\Tools\\Media\\Upload_Media' => array(
        'description' => 'Uploads a file you hold to the WordPress media library, in one of two ways. Small file: `filename` plus `content_base64` (the bytes in base64, or a data:<mime>;base64,... URI); add `size` and `sha256` and the site refuses mistyped or cut-off content instead of storing it. Larger file, or base64 too long to type, when you can run a shell: call with `filename`, `size` (bytes) and `sha256` (hex) and no content. The reply holds a one-time `upload_url` and a ready `command` (curl -T, a PUT) that sends the raw file, and `post_command`, the same request sent with POST, for a site that refuses PUT (403, 405 or rest_no_route); run one within 15 minutes, then call again with `filename` and `upload_id` (plus any title, alt_text, caption) to create the attachment. The link takes only that exact file, from this connection. This site cannot read a local path (/mnt/data/..., C:\\..., file://). For a file at a public URL, or one your client hands off as a file reference, use wp_upload_media_from_url. Optional: `title`, `alt_text`, `caption`. Accepted files: what WordPress\'s own upload check accepts for your account on this site (unless a filter reads `$mimes`): an extension the site allows, with content of that type (an image of another type is stored under its own extension, and the reply\'s `note` says so). A file only a site plugin\'s rule accepts whose content is text or markup also needs an account with unfiltered_html. SVG is not allowed on a default WordPress install. File size limit: WordPress server `upload_max_filesize`. Returns { id, title, source_url, mime_type }, with `note` first when its extension was changed; the link step returns { uploaded: false, upload_id, upload_url, command, post_command, expires_at }. Empty-string handling differs by field: an empty `title` is ignored (the attachment keeps its auto-generated title from the filename), while an empty `caption` or `alt_text` is applied as-is, clearing that field. An `alt_text` WordPress did not store is an error naming the attachment the file was uploaded as.',
        'inputSchema' => array(
            'type' => 'object',
            'properties' => array(
                'filename' => array(
                    'type' => 'string',
                    'description' => 'The filename for the uploaded file (e.g. photo.jpg); its extension sets the type. Needed in every call.',
                ),
                'content_base64' => array(
                    'type' => 'string',
                    'description' => 'The base64-encoded file content, or a data:<mime>;base64,... URI. For a small file; for a larger one, ask for an upload link with size and sha256 instead.',
                ),
                'size' => array(
                    'type' => 'integer',
                    'minimum' => 1,
                    'description' => 'The file\'s length in bytes. With sha256 and no content_base64: asks for a one-time upload link. With content_base64: checked against the decoded bytes.',
                ),
                'sha256' => array(
                    'type' => 'string',
                    'description' => 'The file\'s SHA-256 digest, 64 hexadecimal characters (sha256sum or shasum -a 256 prints it). With size and no content_base64: asks for a one-time upload link. With content_base64: checked against the decoded bytes.',
                ),
                'upload_id' => array(
                    'type' => 'string',
                    'description' => 'The upload_id from the link step, after the file was sent to its upload_url. Adds that file to the media library.',
                ),
                'title' => array(
                    'type' => 'string',
                    'description' => 'The title for the media item.',
                ),
                'alt_text' => array(
                    'type' => 'string',
                    'description' => 'The alt text for the media item.',
                ),
                'caption' => array(
                    'type' => 'string',
                    'description' => 'The caption for the media item. HTML WordPress would remove for your account (a script, an iframe, an event handler) is refused, naming it, before the file is stored.',
                ),
            ),
            'required' => array(
                'filename',
            ),
        ),
    ),
    'Easy_MCP_AI\\Tools\\Media\\Update_Media' => array(
        'description' => 'Updates metadata of an existing WordPress media attachment (PATCH semantics — does NOT replace the file). Required: `media_id`. Optional: `title`, `alt_text` (important for accessibility and SEO), `caption`, `description`. Returns { id, title, alt_text, caption, description, source_url }, each as stored. An `alt_text` WordPress did not store (a plugin or the database refused it) is an error that says what else the call sent. To replace the file itself, delete and re-upload. Passing an empty string for a text field (`title`, `alt_text`, `caption`, `description`) preserves the existing value (it is not cleared) — omit the field, or edit in wp-admin, to blank it. A call that changes only `alt_text` writes just that and does not save the attachment itself (its modified date, caption and description stay as they are); send `resave: true` to save the whole attachment too.',
        'inputSchema' => array(
            'type' => 'object',
            'properties' => array(
                'media_id' => array(
                    'type' => 'integer',
                    'description' => 'The ID of the media item to update.',
                ),
                'title' => array(
                    'type' => 'string',
                    'description' => 'The new title for the media item.',
                ),
                'alt_text' => array(
                    'type' => 'string',
                    'description' => 'The new alt text for the media item.',
                ),
                'caption' => array(
                    'type' => 'string',
                    'description' => 'The new caption for the media item. HTML WordPress would remove for your account (a script, an iframe, an event handler) is refused, naming it, and nothing is saved.',
                ),
                'description' => array(
                    'type' => 'string',
                    'description' => 'The new description for the media item. HTML WordPress would remove for your account (a script, an iframe, an event handler) is refused, naming it, and nothing is saved.',
                ),
                'resave' => array(
                    'type' => 'boolean',
                    'default' => false,
                    'description' => 'Also save the whole post, as an edit in WordPress does: its save hooks run, a revision may be added and its modified date moves. By default a call that changes only the alt text writes just that and leaves the post itself untouched.',
                ),
            ),
            'required' => array(
                'media_id',
            ),
        ),
    ),
    'Easy_MCP_AI\\Tools\\Media\\Delete_Media' => array(
        'description' => 'Deletes a WordPress media attachment by ID. Required: `media_id`. Optional: `force` (boolean, default false). With `force` false, WordPress moves the item to the Trash, which it does for attachments only while the `MEDIA_TRASH` constant is on in wp-config.php (off by default); otherwise the call is refused and deletes nothing. `force: true` deletes the item for good: the file on disk and all its generated image sizes are removed, history cannot bring them back, and posts that use it via `featured_media` or inline `<img>` tags show broken images. Send `force: true` only when the user asked to delete the item permanently. Returns { deleted: true, status, id }: `status` is "deleted" when the attachment no longer exists and "trash" when it was moved to the Trash, read from what WordPress did, not from `force`; if a plugin stops the trash or the delete, the call is an error.',
        'inputSchema' => array(
            'type' => 'object',
            'properties' => array(
                'media_id' => array(
                    'type' => 'integer',
                    'description' => 'The ID of the media item to delete.',
                ),
                'force' => array(
                    'type' => 'boolean',
                    'description' => 'true deletes the item and its files for good; false (default) moves it to the Trash; while MEDIA_TRASH is off (the default) that is refused and nothing is deleted. Send true only when the user asked for a permanent delete.',
                    'default' => false,
                ),
            ),
            'required' => array(
                'media_id',
            ),
        ),
    ),
    'Easy_MCP_AI\\Tools\\Media\\Edit_Media_Image' => array(
        'description' => 'Edits a library image (crop, rotate, flip, resize) and saves the result as a NEW media attachment named `<original>-edited`; the source attachment and every post using it are left unchanged. Required: `media_id`, `operations` (1-10, applied in order). Each operation: `{type: "crop", x, y, width, height}` in pixels; `{type: "rotate", angle}` (90, 180 or 270, clockwise); `{type: "flip", horizontal, vertical}`; `{type: "resize", width, height, crop}` (one or both sides; `crop: true` fills exactly width x height, cutting from the centre, and both must be within the current image size; WordPress never enlarges). The image is edited as it is now (after an edit saved in wp-admin, the edited version). The first operation works in the `width` x `height` that `wp_get_media` reports; each later one works on the result of the one before. An old photo stored sideways with a camera-orientation tag is edited upright, so its width and height are swapped; a refusal names the size. An operation that would change nothing is refused. Optional `title`, `alt_text`, `caption` for the copy (default: the source\'s); an alt text WordPress did not store is refused and the copy removed. Returns { id, parent_id, title, alt_text, mime_type, source_url, width, height, file, operations }. To use the copy, set it as a featured image or insert it into content; to undo, delete it with `wp_delete_media`. Refused when the original file is not on this server (media kept on a CDN or cloud storage).',
        'inputSchema' => array(
            'type' => 'object',
            'properties' => array(
                'media_id' => array(
                    'type' => 'integer',
                    'description' => 'ID of the image attachment to edit. It is not changed; the result is a new attachment.',
                ),
                'operations' => array(
                    'type' => 'array',
                    'minItems' => 1,
                    'maxItems' => 10,
                    'description' => 'Edits applied in order. The first works in the width x height wp_get_media reports; each later one on the previous result.',
                    'items' => array(
                        'type' => 'object',
                        'properties' => array(
                            'type' => array(
                                'type' => 'string',
                                'enum' => array(
                                    'crop',
                                    'rotate',
                                    'flip',
                                    'resize',
                                ),
                                'description' => 'The edit.',
                            ),
                            'x' => array(
                                'type' => 'integer',
                                'minimum' => 0,
                                'description' => 'crop: left edge of the area to keep, in pixels from the left.',
                            ),
                            'y' => array(
                                'type' => 'integer',
                                'minimum' => 0,
                                'description' => 'crop: top edge of the area to keep, in pixels from the top.',
                            ),
                            'width' => array(
                                'type' => 'integer',
                                'minimum' => 1,
                                'description' => 'crop: width of the area to keep. resize: the new width (or maximum width when crop is false).',
                            ),
                            'height' => array(
                                'type' => 'integer',
                                'minimum' => 1,
                                'description' => 'crop: height of the area to keep. resize: the new height (or maximum height when crop is false).',
                            ),
                            'angle' => array(
                                'type' => 'integer',
                                'description' => 'rotate: 90, 180 or 270 degrees clockwise.',
                            ),
                            'horizontal' => array(
                                'type' => 'boolean',
                                'description' => 'flip: mirror left to right.',
                            ),
                            'vertical' => array(
                                'type' => 'boolean',
                                'description' => 'flip: mirror top to bottom.',
                            ),
                            'crop' => array(
                                'type' => 'boolean',
                                'description' => 'resize: true fills exactly width x height (both required, neither larger than the image), cutting the excess from the centre; false (default) fits the image inside them, keeping its proportions.',
                            ),
                        ),
                        'required' => array(
                            'type',
                        ),
                    ),
                ),
                'title' => array(
                    'type' => 'string',
                    'description' => 'Title of the new attachment. Default: the source\'s title.',
                ),
                'alt_text' => array(
                    'type' => 'string',
                    'description' => 'Alt text of the new attachment. Default: the source\'s alt text.',
                ),
                'caption' => array(
                    'type' => 'string',
                    'description' => 'Caption of the new attachment. Default: the source\'s caption.',
                ),
            ),
            'required' => array(
                'media_id',
                'operations',
            ),
        ),
    ),
    'Easy_MCP_AI\\Tools\\Media\\Regenerate_Media_Sizes' => array(
        'description' => 'Regenerates the image sizes WordPress makes for one image attachment (thumbnail, medium, large and every size the theme or plugins register), from the image as it is now (the original upload, or the edited file after an edit saved in wp-admin). Required: `media_id`. Optional: `mode` — "missing" (default) creates only the sizes the image lacks, e.g. after a theme added a size; "all" rebuilds every size, e.g. after a size\'s dimensions changed in Settings > Media. Optional `sizes`: names of registered sizes to limit the call to. Old files are kept on disk, so posts that link an old size keep working; the full-size file is never rebuilt. Returns { id, mode, changed, created, regenerated, failed, sizes: { name: { width, height, file } } }, plus `failed_reason` when a size could not be written (e.g. a file the web server cannot overwrite); `changed: false` with a `reason` when there was nothing to do. An image with no metadata at all (an upload that did not finish processing) is rebuilt whole, full-size copy included, and answers `metadata_rebuilt: true`; such a call cannot be limited with `sizes`. One attachment per call. Refused when the original file is not on this server (media kept on a CDN or cloud storage).',
        'inputSchema' => array(
            'type' => 'object',
            'properties' => array(
                'media_id' => array(
                    'type' => 'integer',
                    'description' => 'ID of the image attachment.',
                ),
                'mode' => array(
                    'type' => 'string',
                    'enum' => array(
                        'missing',
                        'all',
                    ),
                    'default' => 'missing',
                    'description' => '"missing" creates only absent sizes; "all" rebuilds every size from the original.',
                ),
                'sizes' => array(
                    'type' => 'array',
                    'items' => array(
                        'type' => 'string',
                    ),
                    'description' => 'Registered size names to limit the call to, e.g. ["thumbnail", "medium"]. Default: every registered size.',
                ),
            ),
            'required' => array(
                'media_id',
            ),
        ),
    ),
    'Easy_MCP_AI\\Tools\\Media\\Audit_Media_Sizes' => array(
        'description' => 'Finds images in the media library with a problem on disk or in their metadata, a batch at a time, without changing anything. For each image you can edit it checks: the registered image sizes WordPress would make for it and has not (`missing_sizes`), the size and companion files its metadata records that are not on disk (`missing_files`, by role: size:<name>, original_image, backup:<key>, ...), whether its own file is on disk (`file_missing`), and whether its metadata has no width or height (`no_metadata`). Only images with a problem are returned. Optional: `media_ids` (up to 100 attachment IDs: check only these), or `after_id` and `batch` (1-200, default 50) to walk the whole library by ascending ID. Returns { checked, images: [{ id, title, file, missing_sizes, missing_files, file_missing, no_metadata, editor_cannot_process? }], registered_sizes, skipped_not_editable, remaining, complete, next_after_id?, unchecked?, retry_ids?, notes }; send `next_after_id` back as `after_id` to continue, and `retry_ids` (left unread when the reply filled up) back as `media_ids`. `file` is relative to the uploads folder. When many images have no local file, the site may keep media on a CDN or cloud storage, where that is not a fault; `notes` says so.',
        'inputSchema' => array(
            'type' => 'object',
            'properties' => array(
                'media_ids' => array(
                    'type' => 'array',
                    'items' => array(
                        'type' => 'integer',
                    ),
                    'minItems' => 1,
                    'maxItems' => 100,
                    'description' => 'Check only these image attachment IDs. Not with after_id.',
                ),
                'after_id' => array(
                    'type' => 'integer',
                    'minimum' => 0,
                    'description' => 'Continue after this attachment ID: the next_after_id of the previous reply. Default 0, the start.',
                ),
                'batch' => array(
                    'type' => 'integer',
                    'minimum' => 1,
                    'maximum' => 200,
                    'default' => 50,
                    'description' => 'How many images to read in this call.',
                ),
            ),
        ),
    ),
    'Easy_MCP_AI\\Tools\\Media\\List_Media_Files' => array(
        'description' => 'Lists the files in this site\'s media folders with each file\'s size and modified time, and the attachment that owns it, to find files no attachment uses (an image size no longer registered, an old copy left after an edit or a regeneration, a leftover of a deleted attachment). Read only; deletes nothing. Reads only the year/month folders (e.g. 2024/05) and the files directly in the uploads folder, never another folder a plugin keeps there. A file no attachment owns is listed only when WordPress reads its type as an image, a video or an audio file. Optional: `folder` ("YYYY/MM": only that folder), `only` ("all" default, or "unattached": only files no attachment owns), `cursor`. Returns { entries: [{ path, bytes, modified, attachment, role, looks_like? }], summary: { files, bytes, unattached, unattached_bytes, folders_done, skipped, unreadable_folders? }, complete, next_cursor? }. `path` is relative to the uploads folder, `modified` is UTC; `attachment` is the owning attachment ID and `role` what the file is to it (file, size:<name>, original_image, backup:<key>, ...), or both null. For a file no attachment owns, `looks_like` is a guess from its name: { kind: size, edited_copy, scaled or companion (an optimizer\'s WebP or AVIF copy, very likely in use), attachment: the ID its name points to, or null }. A file no attachment owns is not proven unused: a post can link it by its URL and a plugin can serve it. The listing stops after about 5 seconds or when the reply is full: send `next_cursor` back with the same arguments to continue, also when `entries` is empty. `summary` counts this reply only.',
        'inputSchema' => array(
            'type' => 'object',
            'properties' => array(
                'folder' => array(
                    'type' => 'string',
                    'description' => 'One year/month folder of the uploads folder, e.g. "2024/05". Default: every media folder.',
                ),
                'only' => array(
                    'type' => 'string',
                    'enum' => array(
                        'all',
                        'unattached',
                    ),
                    'default' => 'all',
                    'description' => '"unattached" lists only the files no attachment owns; the summary still counts every file.',
                ),
                'cursor' => array(
                    'type' => 'string',
                    'description' => 'The next_cursor of the previous reply, to continue the same listing.',
                ),
            ),
        ),
    ),
    'Easy_MCP_AI\\Tools\\Media\\Count_Media' => array(
        'description' => 'Returns attachment counts grouped by MIME type. Optional: `mime_type` (e.g. \'image/jpeg\') to filter to a single type. Returns { mime_type_filter (the `mime_type` echoed back, or "" when unfiltered), counts } where `counts` is the `wp_count_attachments()` object: { \'image/jpeg\': 12, \'image/png\': 5, ..., \'trash\': 3 } — each value is an INTEGER count, not an object and not a numeric string.',
        'inputSchema' => array(
            'type' => 'object',
            'properties' => array(
                'mime_type' => array(
                    'type' => 'string',
                    'description' => 'Optional MIME type filter (e.g. "image/jpeg").',
                ),
            ),
        ),
    ),
);
