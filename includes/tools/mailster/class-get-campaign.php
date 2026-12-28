<?php

namespace Easy_MCP_AI\Tools\Mailster;

use Easy_MCP_AI\Tools\Base_Tool;
use Easy_MCP_AI\Tools\Post_Type_Tool_Hint;

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

class Get_Campaign extends Base_Tool {

    use Mailster_Tool;

    const RESULTS = array(
        'sent'         => 'get_sent',
        'opened'       => 'get_opens',
        'clicked'      => 'get_clicks',
        'unsubscribed' => 'get_unsubscribes',
        'bounced'      => 'get_bounces',
    );

    public function get_name() {
        return 'wp_mailster_get_campaign';
    }

    public function get_description() {
        return 'Reads one campaign of Mailster. Required: `id`. Returns { id, title, subject, preheader, status, version, edit_url, from_name, from_email, reply_to, audience, template, template_file, attachments?, results?, text, html }: `html` and the other texts as stored, `text` the plain-text version, `audience` its lists, the field and operator of any extra condition, and `recipients_now`, how many subscribers that is now, and `results` { sent, opened, clicked, unsubscribed, bounced } once it began sending.' . ( Post_Type_Tool_Hint::may_describe( 'wp_mailster_update_draft' ) ? ' Pass `version` to wp_mailster_update_draft.' : '' ) . ' Automated emails are refused. No subscriber is named. Requires edit_newsletters, and edit_others_newsletters for a campaign of someone else.';
    }

    public function get_annotations() {
        return array(
            'title'           => $this->get_title(),
            'readOnlyHint'    => true,
            'destructiveHint' => false,
            'idempotentHint'  => true,
            'openWorldHint'   => false,
        );
    }

    public function get_input_schema() {
        return array(
            'type'       => 'object',
            'properties' => array( 'id' => self::id_property() ),
            'required'   => array( 'id' ),
        );
    }

    public function execute( array $arguments ) {
        $this->validate_required( $arguments, array( 'id' ) );
        $campaign = Mailster_Store::require_campaign( $this->parse_required_id( $arguments['id'], 'id' ) );
        $post     = $campaign['post'];
        $meta     = $campaign['meta'];
        $reply    = self::summary( $campaign ) + array(
            'template'      => (string) $meta['template'],
            'template_file' => (string) $meta['file'],
        );
        if ( ! empty( $meta['attachments'] ) ) {
            $reply['attachments'] = array_values( array_map( 'intval', (array) $meta['attachments'] ) );
        }
        if ( in_array( $post->post_status, array( 'paused', 'active', 'finished' ), true ) ) {
            $reply['results'] = self::results( (int) $post->ID );
        }
        return $reply + array(
            'text' => (string) $post->post_excerpt,
            'html' => (string) $post->post_content,
        );
    }

    private static function results( int $id ): array {
        $results = array();
        foreach ( self::RESULTS as $name => $method ) {
            $results[ $name ] = (int) \mailster( 'campaigns' )->$method( $id );
        }
        return $results;
    }
}
