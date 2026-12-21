<?php

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

return array(
    'Easy_MCP_AI\\Tools\\Givewp\\List_Campaigns' => array(
        'description' => 'Lists GiveWP campaigns with their goal and progress. Optional: `status` (list of "active", "draft", "archived"; default all three: GiveWP alone lists only active ones), `search` (part of the title), `sort_by` ("date", "amount", "donors" or "donations"; default date), `order` ("asc" or "desc"; default desc), `page` (1-based), `per_page` (1-100, default 30). Returns { campaigns: [{ id, title, status, goal, goalType, goalStats: { actual, goal, percentage }, defaultFormId, pageId, pagePermalink, shortDescription, startDate, endDate, … }], total, total_pages, page, per_page }. Requires GiveWP active.',
        'inputSchema' => array(
            'type' => 'object',
            'properties' => array(
                'status' => array(
                    'type' => 'array',
                    'items' => array(
                        'type' => 'string',
                        'enum' => array(
                            'active',
                            'draft',
                            'archived',
                        ),
                    ),
                    'description' => 'Campaign statuses to list. Default: active, draft and archived.',
                ),
                'search' => array(
                    'type' => 'string',
                    'description' => 'Part of the campaign title.',
                ),
                'sort_by' => array(
                    'type' => 'string',
                    'enum' => array(
                        'date',
                        'amount',
                        'donors',
                        'donations',
                    ),
                ),
                'order' => array(
                    'type' => 'string',
                    'enum' => array(
                        'asc',
                        'desc',
                    ),
                ),
                'page' => array(
                    'type' => 'integer',
                    'description' => 'Page number, 1-based. Default 1.',
                ),
                'per_page' => array(
                    'type' => 'integer',
                    'description' => 'Items per page, 1-100. Default 30.',
                ),
            ),
        ),
    ),
    'Easy_MCP_AI\\Tools\\Givewp\\Get_Campaign' => array(
        'description' => 'Gets one GiveWP campaign with its totals. Required: `id`. Returns { campaign: { id, title, status, goal, goalType, goalStats, defaultFormId, pageId, pagePermalink, shortDescription, longDescription, logo, image, primaryColor, secondaryColor, startDate, endDate, createdAt }, statistics: { amountRaised, donationCount, donorCount } } (live-mode totals, as GiveWP counts them). A draft or archived campaign needs the right to edit GiveWP forms. Requires GiveWP active.',
        'inputSchema' => array(
            'type' => 'object',
            'properties' => array(
                'id' => array(
                    'type' => 'integer',
                    'description' => 'The campaign id.',
                ),
            ),
            'required' => array(
                'id',
            ),
        ),
    ),
    'Easy_MCP_AI\\Tools\\Givewp\\Create_Campaign' => array(
        'description' => 'Creates a GiveWP campaign. GiveWP creates it active, with its own donation form. Required: `title` (3-128 characters), `goal` (a whole number: an amount in the site currency, or a count of donations, donors or subscriptions). Optional: `goal_type` (default "amount"), `short_description` (up to 120 characters), `image` (URL), `start_date` and `end_date` (ISO 8601 date-time). Returns { created: true, campaign }, read back from GiveWP, with `defaultFormId`. Requires GiveWP active.',
        'inputSchema' => array(
            'type' => 'object',
            'properties' => array(
                'title' => array(
                    'type' => 'string',
                    'description' => 'Campaign title, 3-128 characters.',
                ),
                'goal' => array(
                    'type' => 'integer',
                    'description' => 'The goal: an amount in the site currency for goal_type "amount", otherwise a count.',
                ),
                'goal_type' => array(
                    'type' => 'string',
                    'enum' => array(
                        'amount',
                        'donations',
                        'donors',
                        'amountFromSubscriptions',
                        'subscriptions',
                        'donorsFromSubscriptions',
                    ),
                    'description' => 'What the goal counts. Default "amount".',
                ),
                'short_description' => array(
                    'type' => 'string',
                    'description' => 'Up to 120 characters.',
                ),
                'image' => array(
                    'type' => 'string',
                    'description' => 'Image URL.',
                ),
                'start_date' => array(
                    'type' => 'string',
                    'description' => 'ISO 8601 date-time, e.g. 2027-01-31T09:00:00. Default: now.',
                ),
                'end_date' => array(
                    'type' => 'string',
                    'description' => 'ISO 8601 date-time. Default: none.',
                ),
            ),
            'required' => array(
                'title',
                'goal',
            ),
        ),
    ),
    'Easy_MCP_AI\\Tools\\Givewp\\Update_Campaign' => array(
        'description' => 'Updates a GiveWP campaign. Only the fields you send change. Required: `id`. Optional: `title` (3-128 characters), `status` ("active" or "archived": archiving sets the campaign\'s published forms and its page to draft, and making it active again publishes only its default form), `short_description` (up to 120 characters), `long_description`, `goal`, `goal_type`, `primary_color`, `secondary_color`, `image`, `logo`. GiveWP takes a campaign\'s dates only when it is created. Returns { updated, changed_fields, campaign, posts_changed: [{ id, kind: "form"|"page", from, to }] }, read back from GiveWP; `updated: false` means the campaign already had those values. Requires GiveWP active.',
        'inputSchema' => array(
            'type' => 'object',
            'properties' => array(
                'id' => array(
                    'type' => 'integer',
                    'description' => 'The campaign id.',
                ),
                'title' => array(
                    'type' => 'string',
                ),
                'status' => array(
                    'type' => 'string',
                    'enum' => array(
                        'active',
                        'archived',
                    ),
                    'description' => 'archived sets the campaign\'s published forms and page to draft.',
                ),
                'short_description' => array(
                    'type' => 'string',
                ),
                'long_description' => array(
                    'type' => 'string',
                ),
                'goal' => array(
                    'type' => 'integer',
                ),
                'goal_type' => array(
                    'type' => 'string',
                    'enum' => array(
                        'amount',
                        'donations',
                        'donors',
                        'amountFromSubscriptions',
                        'subscriptions',
                        'donorsFromSubscriptions',
                    ),
                ),
                'primary_color' => array(
                    'type' => 'string',
                    'description' => 'Hex color, e.g. #0b72d9.',
                ),
                'secondary_color' => array(
                    'type' => 'string',
                    'description' => 'Hex color.',
                ),
                'image' => array(
                    'type' => 'string',
                    'description' => 'Image URL.',
                ),
                'logo' => array(
                    'type' => 'string',
                    'description' => 'Logo URL.',
                ),
            ),
            'required' => array(
                'id',
            ),
        ),
    ),
    'Easy_MCP_AI\\Tools\\Givewp\\Merge_Campaigns' => array(
        'description' => 'Merges GiveWP campaigns into one: their donations, revenue and forms move to the campaign `id`, and the merged campaigns are permanently deleted (their pages stay). Required: `id` (the campaign that remains), `campaign_ids` (the campaigns to merge into it; `id` itself is left out if listed). Every campaign must exist, or nothing is merged. Returns { merged: true, campaign (the one that remains, read back), deleted_campaign_ids }. Cannot be undone. Requires GiveWP active.',
        'inputSchema' => array(
            'type' => 'object',
            'properties' => array(
                'id' => array(
                    'type' => 'integer',
                    'description' => 'The campaign that remains and receives the others\' donations and forms.',
                ),
                'campaign_ids' => array(
                    'type' => 'array',
                    'items' => array(
                        'type' => 'integer',
                    ),
                    'description' => 'The campaigns to merge into `id` and delete.',
                ),
            ),
            'required' => array(
                'id',
                'campaign_ids',
            ),
        ),
    ),
    'Easy_MCP_AI\\Tools\\Givewp\\List_Donations' => array(
        'description' => 'Lists GiveWP donations, newest first. Optional: `mode` ("live", the default, or "test": GiveWP keeps test donations apart, and the reply says when live has none but test has some), `status` (list; "publish" is complete, "give_subscription" a renewal), `campaign_id`, `donor_id`, `subscription_id`, `sort`, `direction` ("asc" or "desc"), `page` (1-based), `per_page` (1-100, default 30), `include_sensitive_data`. Returns { donations: [{ id, status, mode, amount: { value, currency }, donorId, firstName, lastName, email, campaignId, formId, gateway, createdAt, … }], mode, total, total_pages, page, per_page, sensitive_data }. Donor details are redacted unless include_sensitive_data is true. Requires GiveWP active.',
        'inputSchema' => array(
            'type' => 'object',
            'properties' => array(
                'mode' => array(
                    'type' => 'string',
                    'enum' => array(
                        'live',
                        'test',
                    ),
                    'description' => 'live (default) reads real payments; test reads those made in GiveWP\'s test mode. GiveWP keeps the two apart: a site taking test donations shows none in live mode.',
                ),
                'status' => array(
                    'type' => 'array',
                    'items' => array(
                        'type' => 'string',
                        'enum' => array(
                            'publish',
                            'pending',
                            'processing',
                            'refunded',
                            'revoked',
                            'failed',
                            'cancelled',
                            'abandoned',
                            'preapproval',
                            'give_subscription',
                        ),
                    ),
                    'description' => 'Donation statuses to list. Default: every status.',
                ),
                'campaign_id' => array(
                    'type' => 'integer',
                ),
                'donor_id' => array(
                    'type' => 'integer',
                ),
                'subscription_id' => array(
                    'type' => 'integer',
                ),
                'sort' => array(
                    'type' => 'string',
                    'enum' => array(
                        'id',
                        'createdAt',
                        'updatedAt',
                        'status',
                        'amount',
                        'feeAmountRecovered',
                        'donorId',
                        'firstName',
                        'lastName',
                    ),
                ),
                'direction' => array(
                    'type' => 'string',
                    'enum' => array(
                        'asc',
                        'desc',
                    ),
                ),
                'page' => array(
                    'type' => 'integer',
                    'description' => 'Page number, 1-based. Default 1.',
                ),
                'per_page' => array(
                    'type' => 'integer',
                    'description' => 'Items per page, 1-100. Default 30.',
                ),
                'include_sensitive_data' => array(
                    'type' => 'boolean',
                    'description' => 'true returns donor details in full (email, phone, address, last name, IP address, purchase key, an anonymous donor\'s name), which GiveWP allows only to a user who may view donations (donors: who may view reports). Default false: redacted, GiveWP\'s own default.',
                ),
            ),
        ),
    ),
    'Easy_MCP_AI\\Tools\\Givewp\\Get_Donation' => array(
        'description' => 'Gets one GiveWP donation, in live or test mode. Required: `id`. Optional: `include_sensitive_data` (default false: donor email, phone, address, IP address and purchase key are redacted, GiveWP\'s own default). Returns { donation: { id, status, mode, type, amount, feeAmountRecovered, donorId, firstName, lastName, email, phone, billingAddress, campaignId, formId, subscriptionId, gateway, comment, createdAt, updatedAt, … }, sensitive_data }. Requires GiveWP active.',
        'inputSchema' => array(
            'type' => 'object',
            'properties' => array(
                'id' => array(
                    'type' => 'integer',
                    'description' => 'The donation id.',
                ),
                'include_sensitive_data' => array(
                    'type' => 'boolean',
                    'description' => 'true returns donor details in full (email, phone, address, last name, IP address, purchase key, an anonymous donor\'s name), which GiveWP allows only to a user who may view donations (donors: who may view reports). Default false: redacted, GiveWP\'s own default.',
                ),
            ),
            'required' => array(
                'id',
            ),
        ),
    ),
    'Easy_MCP_AI\\Tools\\Givewp\\Update_Donation' => array(
        'description' => 'Updates a GiveWP donation record. Only the fields you send change. Required: `id`. Optional: `status` (moving a donation to "publish", complete, for the first time makes GiveWP email the donor a receipt and the admin a New Donation notice; "processing" and "failed" send their own emails; "refunded" only marks it, the money is not returned), `amount` (decimal, in the donation\'s currency), `first_name`, `last_name`, `email`, `phone`, `company`, `comment`, `anonymous`, `billing_address` ({ address1, address2, city, state, country, zip }), `campaign_id`, `donor_id`, `include_sensitive_data` (for the reply). Returns { updated, changed_fields, donation, emails_sent: [{ recipients, outcome (sent, failed, not_sent or unknown), subject (only with include_sensitive_data) }] }, read back from GiveWP; `updated: false` means nothing changed. Requires GiveWP active.',
        'inputSchema' => array(
            'type' => 'object',
            'properties' => array(
                'id' => array(
                    'type' => 'integer',
                    'description' => 'The donation id.',
                ),
                'status' => array(
                    'type' => 'string',
                    'enum' => array(
                        'pending',
                        'processing',
                        'publish',
                        'refunded',
                        'failed',
                        'cancelled',
                        'abandoned',
                        'preapproval',
                        'revoked',
                        'give_subscription',
                    ),
                ),
                'amount' => array(
                    'type' => 'number',
                    'description' => 'The amount in the donation\'s currency, e.g. 25.5.',
                ),
                'first_name' => array(
                    'type' => 'string',
                ),
                'last_name' => array(
                    'type' => 'string',
                ),
                'email' => array(
                    'type' => 'string',
                ),
                'phone' => array(
                    'type' => 'string',
                ),
                'company' => array(
                    'type' => 'string',
                ),
                'comment' => array(
                    'type' => 'string',
                ),
                'anonymous' => array(
                    'type' => 'boolean',
                ),
                'billing_address' => array(
                    'type' => 'object',
                    'properties' => array(
                        'address1' => array(
                            'type' => 'string',
                        ),
                        'address2' => array(
                            'type' => 'string',
                        ),
                        'city' => array(
                            'type' => 'string',
                        ),
                        'state' => array(
                            'type' => 'string',
                        ),
                        'country' => array(
                            'type' => 'string',
                        ),
                        'zip' => array(
                            'type' => 'string',
                        ),
                    ),
                ),
                'campaign_id' => array(
                    'type' => 'integer',
                ),
                'donor_id' => array(
                    'type' => 'integer',
                ),
                'include_sensitive_data' => array(
                    'type' => 'boolean',
                    'description' => 'true returns donor details in full (email, phone, address, last name, IP address, purchase key, an anonymous donor\'s name), which GiveWP allows only to a user who may view donations (donors: who may view reports). Default false: redacted, GiveWP\'s own default.',
                ),
            ),
            'required' => array(
                'id',
            ),
        ),
    ),
    'Easy_MCP_AI\\Tools\\Givewp\\Refund_Donation' => array(
        'description' => 'Refunds a complete GiveWP donation in full through its payment gateway (Stripe, PayPal and the others GiveWP supports refunds for): the money goes back to the donor. Required: `id`. Refused, before the gateway is asked, unless the donation is complete ("publish", or "give_subscription" for a recurring renewal), and while another call is refunding it: a donation already refunded is never refunded again. GiveWP has no partial refunds. Returns { refunded, donation, amount, gateway }, the status read back from GiveWP. Requires GiveWP active.',
        'inputSchema' => array(
            'type' => 'object',
            'properties' => array(
                'id' => array(
                    'type' => 'integer',
                    'description' => 'The donation id.',
                ),
                'include_sensitive_data' => array(
                    'type' => 'boolean',
                    'description' => 'true returns donor details in full (email, phone, address, last name, IP address, purchase key, an anonymous donor\'s name), which GiveWP allows only to a user who may view donations (donors: who may view reports). Default false: redacted, GiveWP\'s own default.',
                ),
            ),
            'required' => array(
                'id',
            ),
        ),
    ),
    'Easy_MCP_AI\\Tools\\Givewp\\List_Donors' => array(
        'description' => 'Lists GiveWP donors. Optional: `mode` ("live", the default, or "test": totals and the donors with donations are counted in that mode; the reply says when live has none but test has some), `search` (name or email), `campaign_id`, `only_with_donations` (default true, GiveWP\'s own default: a donor with no donation in `mode` is left out), `sort`, `direction` ("asc" or "desc"), `page` (1-based), `per_page` (1-100, default 30), `include_sensitive_data`. Returns { donors: [{ id, name, firstName, lastName, email, phone, company, totalAmountDonated, totalNumberOfDonations, createdAt, … }], mode, total, total_pages, page, per_page, sensitive_data }. Donor details are redacted unless include_sensitive_data is true. Requires GiveWP active.',
        'inputSchema' => array(
            'type' => 'object',
            'properties' => array(
                'mode' => array(
                    'type' => 'string',
                    'enum' => array(
                        'live',
                        'test',
                    ),
                    'description' => 'live (default) reads real payments; test reads those made in GiveWP\'s test mode. GiveWP keeps the two apart: a site taking test donations shows none in live mode.',
                ),
                'search' => array(
                    'type' => 'string',
                    'description' => 'Part of a donor\'s name or email.',
                ),
                'campaign_id' => array(
                    'type' => 'integer',
                ),
                'only_with_donations' => array(
                    'type' => 'boolean',
                    'description' => 'Default true: only donors with a donation in `mode`.',
                ),
                'sort' => array(
                    'type' => 'string',
                    'enum' => array(
                        'id',
                        'createdAt',
                        'name',
                        'firstName',
                        'lastName',
                        'totalAmountDonated',
                        'totalNumberOfDonations',
                    ),
                ),
                'direction' => array(
                    'type' => 'string',
                    'enum' => array(
                        'asc',
                        'desc',
                    ),
                ),
                'page' => array(
                    'type' => 'integer',
                    'description' => 'Page number, 1-based. Default 1.',
                ),
                'per_page' => array(
                    'type' => 'integer',
                    'description' => 'Items per page, 1-100. Default 30.',
                ),
                'include_sensitive_data' => array(
                    'type' => 'boolean',
                    'description' => 'true returns donor details in full (email, phone, address, last name, IP address, purchase key, an anonymous donor\'s name), which GiveWP allows only to a user who may view donations (donors: who may view reports). Default false: redacted, GiveWP\'s own default.',
                ),
            ),
        ),
    ),
    'Easy_MCP_AI\\Tools\\Givewp\\Get_Donor' => array(
        'description' => 'Gets one GiveWP donor with their giving statistics. Required: `id`. Optional: `mode` ("live", the default, or "test": which donations the statistics count), `campaign_id` (statistics for one campaign), `include_sensitive_data` (default false: email, phone, addresses, company and last name are redacted, GiveWP\'s own default). Returns { donor: { id, name, firstName, lastName, prefix, email, additionalEmails, phone, company, addresses, userId, totalAmountDonated, totalNumberOfDonations, createdAt }, statistics: { donations: { lifetimeAmount, highestAmount, averageAmount, count, first, last }, donorType, preferredPaymentMethod }, mode, sensitive_data }. Requires GiveWP active.',
        'inputSchema' => array(
            'type' => 'object',
            'properties' => array(
                'id' => array(
                    'type' => 'integer',
                    'description' => 'The donor id.',
                ),
                'campaign_id' => array(
                    'type' => 'integer',
                ),
                'mode' => array(
                    'type' => 'string',
                    'enum' => array(
                        'live',
                        'test',
                    ),
                    'description' => 'live (default) reads real payments; test reads those made in GiveWP\'s test mode. GiveWP keeps the two apart: a site taking test donations shows none in live mode.',
                ),
                'include_sensitive_data' => array(
                    'type' => 'boolean',
                    'description' => 'true returns donor details in full (email, phone, address, last name, IP address, purchase key, an anonymous donor\'s name), which GiveWP allows only to a user who may view donations (donors: who may view reports). Default false: redacted, GiveWP\'s own default.',
                ),
            ),
            'required' => array(
                'id',
            ),
        ),
    ),
    'Easy_MCP_AI\\Tools\\Givewp\\Update_Donor' => array(
        'description' => 'Updates a GiveWP donor. Only what you send changes; GiveWP replaces the whole list of additional emails and of addresses on every update, so this tool sends the stored lists back with your changes applied. Required: `id`. Optional: `first_name`, `last_name`, `prefix`, `email` (the primary email), `phone`, `company`, `add_additional_emails`, `remove_additional_emails`, `addresses` (each { address1, address2, city, state, zip, country }: with `index`, changes only the keys sent of that stored address; without, adds one), `remove_address_indexes`, `include_sensitive_data` (for the reply). Address indexes are the positions in the donor\'s stored `addresses` list, from 0. Returns { updated, changed_fields, donor }, read back from GiveWP; `updated: false` means nothing changed. Requires GiveWP active.',
        'inputSchema' => array(
            'type' => 'object',
            'properties' => array(
                'id' => array(
                    'type' => 'integer',
                    'description' => 'The donor id.',
                ),
                'first_name' => array(
                    'type' => 'string',
                ),
                'last_name' => array(
                    'type' => 'string',
                ),
                'prefix' => array(
                    'type' => 'string',
                ),
                'email' => array(
                    'type' => 'string',
                ),
                'phone' => array(
                    'type' => 'string',
                ),
                'company' => array(
                    'type' => 'string',
                ),
                'add_additional_emails' => array(
                    'type' => 'array',
                    'items' => array(
                        'type' => 'string',
                    ),
                ),
                'remove_additional_emails' => array(
                    'type' => 'array',
                    'items' => array(
                        'type' => 'string',
                    ),
                ),
                'addresses' => array(
                    'type' => 'array',
                    'items' => array(
                        'type' => 'object',
                        'properties' => array(
                            'index' => array(
                                'type' => 'integer',
                                'description' => 'The stored address to change (0-based). Leave out to add an address.',
                            ),
                            'address1' => array(
                                'type' => 'string',
                            ),
                            'address2' => array(
                                'type' => 'string',
                            ),
                            'city' => array(
                                'type' => 'string',
                            ),
                            'state' => array(
                                'type' => 'string',
                            ),
                            'zip' => array(
                                'type' => 'string',
                            ),
                            'country' => array(
                                'type' => 'string',
                            ),
                        ),
                    ),
                ),
                'remove_address_indexes' => array(
                    'type' => 'array',
                    'items' => array(
                        'type' => 'integer',
                    ),
                ),
                'include_sensitive_data' => array(
                    'type' => 'boolean',
                    'description' => 'true returns donor details in full (email, phone, address, last name, IP address, purchase key, an anonymous donor\'s name), which GiveWP allows only to a user who may view donations (donors: who may view reports). Default false: redacted, GiveWP\'s own default.',
                ),
            ),
            'required' => array(
                'id',
            ),
        ),
    ),
    'Easy_MCP_AI\\Tools\\Givewp\\List_Subscriptions' => array(
        'description' => 'Lists GiveWP recurring donation subscriptions. Optional: `mode` ("live", the default, or "test"; the reply says when live has none but test has some), `status` (list), `campaign_id`, `donor_id`, `sort`, `direction` ("asc" or "desc"), `page` (1-based), `per_page` (1-100, default 30), `include_sensitive_data`. Returns { subscriptions: [{ id, status, mode, amount, period, frequency, installments, donorId, firstName, lastName, donationFormId, campaignId, gateway, renewsAt, createdAt, … }], mode, total, total_pages, page, per_page, sensitive_data }. The gateway\'s ids and the last name are redacted unless include_sensitive_data is true. Requires GiveWP active.',
        'inputSchema' => array(
            'type' => 'object',
            'properties' => array(
                'mode' => array(
                    'type' => 'string',
                    'enum' => array(
                        'live',
                        'test',
                    ),
                    'description' => 'live (default) reads real payments; test reads those made in GiveWP\'s test mode. GiveWP keeps the two apart: a site taking test donations shows none in live mode.',
                ),
                'status' => array(
                    'type' => 'array',
                    'items' => array(
                        'type' => 'string',
                        'enum' => array(
                            'pending',
                            'active',
                            'expired',
                            'completed',
                            'failing',
                            'cancelled',
                            'suspended',
                            'paused',
                            'trashed',
                            'refunded',
                            'abandoned',
                        ),
                    ),
                    'description' => 'Subscription statuses to list. Default: every status.',
                ),
                'campaign_id' => array(
                    'type' => 'integer',
                ),
                'donor_id' => array(
                    'type' => 'integer',
                ),
                'sort' => array(
                    'type' => 'string',
                    'enum' => array(
                        'id',
                        'createdAt',
                        'renewsAt',
                        'status',
                        'amount',
                        'feeAmountRecovered',
                        'donorId',
                        'firstName',
                        'lastName',
                    ),
                ),
                'direction' => array(
                    'type' => 'string',
                    'enum' => array(
                        'asc',
                        'desc',
                    ),
                ),
                'page' => array(
                    'type' => 'integer',
                    'description' => 'Page number, 1-based. Default 1.',
                ),
                'per_page' => array(
                    'type' => 'integer',
                    'description' => 'Items per page, 1-100. Default 30.',
                ),
                'include_sensitive_data' => array(
                    'type' => 'boolean',
                    'description' => 'true returns donor details in full (email, phone, address, last name, IP address, purchase key, an anonymous donor\'s name), which GiveWP allows only to a user who may view donations (donors: who may view reports). Default false: redacted, GiveWP\'s own default.',
                ),
            ),
        ),
    ),
    'Easy_MCP_AI\\Tools\\Givewp\\Cancel_Subscription' => array(
        'description' => 'Cancels a GiveWP recurring donation subscription: GiveWP tells the payment gateway to stop charging the donor, or, when the subscription\'s gateway is not active on the site, only marks it cancelled here (the gateway may still charge). Required: `id`. Refused, before the gateway is asked, unless the subscription is active, failing, paused or suspended, and where GiveWP cannot cancel through its gateway (none recorded, or one without subscription support). Returns { cancelled, subscription, gateway_told }, the status read back from GiveWP. Cannot be undone. Requires GiveWP active.',
        'inputSchema' => array(
            'type' => 'object',
            'properties' => array(
                'id' => array(
                    'type' => 'integer',
                    'description' => 'The subscription id.',
                ),
                'include_sensitive_data' => array(
                    'type' => 'boolean',
                    'description' => 'true returns donor details in full (email, phone, address, last name, IP address, purchase key, an anonymous donor\'s name), which GiveWP allows only to a user who may view donations (donors: who may view reports). Default false: redacted, GiveWP\'s own default.',
                ),
            ),
            'required' => array(
                'id',
            ),
        ),
    ),
    'Easy_MCP_AI\\Tools\\Givewp\\List_Forms' => array(
        'description' => 'Lists GiveWP donation forms with the campaign each belongs to. Optional: `status` (list; default every status but trash and upgraded; "orphaned" alone lists the forms no campaign holds), `page` (1-based), `per_page` (1-100, default 30). Returns { forms: [{ id, title, status, campaign_id, createdAt, updatedAt, settings }], statuses, total, total_pages, page, per_page }. A form\'s layout (`blocks`) is left out. Requires GiveWP active.',
        'inputSchema' => array(
            'type' => 'object',
            'properties' => array(
                'status' => array(
                    'type' => 'array',
                    'items' => array(
                        'type' => 'string',
                        'enum' => array(
                            'publish',
                            'future',
                            'draft',
                            'pending',
                            'private',
                            'trash',
                            'upgraded',
                            'orphaned',
                        ),
                    ),
                    'description' => 'Form statuses to list. Default: publish, future, draft, pending and private. "orphaned" lists the forms no campaign holds and cannot be combined with another status.',
                ),
                'page' => array(
                    'type' => 'integer',
                    'description' => 'Page number, 1-based. Default 1.',
                ),
                'per_page' => array(
                    'type' => 'integer',
                    'description' => 'Items per page, 1-100. Default 30.',
                ),
            ),
        ),
    ),
    'Easy_MCP_AI\\Tools\\Givewp\\List_Notes' => array(
        'description' => 'Lists the notes of one GiveWP donation, donor or subscription, newest first. Required: `of` ("donation", "donor" or "subscription") and `id`. Optional: `page` (1-based), `per_page` (1-100, default 30). Returns { notes: [{ id, content, type, createdAt }], total, total_pages, page, per_page }. `type` is "admin" (private) or "donor" (shown to the donor). Requires GiveWP active.',
        'inputSchema' => array(
            'type' => 'object',
            'properties' => array(
                'of' => array(
                    'type' => 'string',
                    'enum' => array(
                        'donation',
                        'donor',
                        'subscription',
                    ),
                    'description' => 'What the note belongs to.',
                ),
                'id' => array(
                    'type' => 'integer',
                    'description' => 'The donation, donor or subscription id.',
                ),
                'page' => array(
                    'type' => 'integer',
                    'description' => 'Page number, 1-based. Default 1.',
                ),
                'per_page' => array(
                    'type' => 'integer',
                    'description' => 'Items per page, 1-100. Default 30.',
                ),
            ),
            'required' => array(
                'of',
                'id',
            ),
        ),
    ),
    'Easy_MCP_AI\\Tools\\Givewp\\Add_Note' => array(
        'description' => 'Adds a note to a GiveWP donation, donor or subscription. Required: `of` ("donation", "donor" or "subscription"), `id`, `content` (plain text: GiveWP removes HTML and line breaks). Optional: `type` ("admin", the default, a private note; "donor", only for a donor\'s own notes, which GiveWP\'s routes allow only there). Returns { created, note }, the note read back. No email is sent. Requires GiveWP active.',
        'inputSchema' => array(
            'type' => 'object',
            'properties' => array(
                'of' => array(
                    'type' => 'string',
                    'enum' => array(
                        'donation',
                        'donor',
                        'subscription',
                    ),
                    'description' => 'What the note belongs to.',
                ),
                'id' => array(
                    'type' => 'integer',
                    'description' => 'The donation, donor or subscription id.',
                ),
                'content' => array(
                    'type' => 'string',
                    'description' => 'The note, plain text.',
                ),
                'type' => array(
                    'type' => 'string',
                    'enum' => array(
                        'admin',
                        'donor',
                    ),
                    'description' => 'admin (default): a private note. donor: only with of "donor".',
                ),
            ),
            'required' => array(
                'of',
                'id',
                'content',
            ),
        ),
    ),
    'Easy_MCP_AI\\Tools\\Givewp\\Update_Note' => array(
        'description' => 'Changes a GiveWP note\'s text, or a donor\'s private note into one shown to the donor. Required: `of` ("donation", "donor" or "subscription"), `id`, `note_id`, and `content` or `type`. The note keeps its stored type unless `type` is sent. Refused: a note shown to the donor turned private (GiveWP never stores that change; delete and add it again instead), and type "donor" on a donation or subscription note. Returns { updated, note, changed_fields }, the note read back; updated is false when nothing changed. Requires GiveWP active.',
        'inputSchema' => array(
            'type' => 'object',
            'properties' => array(
                'of' => array(
                    'type' => 'string',
                    'enum' => array(
                        'donation',
                        'donor',
                        'subscription',
                    ),
                    'description' => 'What the note belongs to.',
                ),
                'id' => array(
                    'type' => 'integer',
                    'description' => 'The donation, donor or subscription id.',
                ),
                'note_id' => array(
                    'type' => 'integer',
                    'description' => 'The note id.',
                ),
                'content' => array(
                    'type' => 'string',
                    'description' => 'The new text, plain text.',
                ),
                'type' => array(
                    'type' => 'string',
                    'enum' => array(
                        'admin',
                        'donor',
                    ),
                    'description' => 'Leave out to keep the stored type.',
                ),
            ),
            'required' => array(
                'of',
                'id',
                'note_id',
            ),
        ),
    ),
    'Easy_MCP_AI\\Tools\\Givewp\\Delete_Note' => array(
        'description' => 'Deletes a GiveWP note for good: GiveWP keeps no trash for notes. Required: `of` ("donation", "donor" or "subscription"), `id`, `note_id`. Returns { deleted, note }, the note as it was. Requires GiveWP active.',
        'inputSchema' => array(
            'type' => 'object',
            'properties' => array(
                'of' => array(
                    'type' => 'string',
                    'enum' => array(
                        'donation',
                        'donor',
                        'subscription',
                    ),
                    'description' => 'What the note belongs to.',
                ),
                'id' => array(
                    'type' => 'integer',
                    'description' => 'The donation, donor or subscription id.',
                ),
                'note_id' => array(
                    'type' => 'integer',
                    'description' => 'The note id.',
                ),
            ),
            'required' => array(
                'of',
                'id',
                'note_id',
            ),
        ),
    ),
);
