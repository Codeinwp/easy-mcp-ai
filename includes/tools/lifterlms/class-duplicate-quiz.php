<?php

namespace Easy_MCP_AI\Tools\Lifterlms;

use Easy_MCP_AI\Builders\Layout_Lock;
use Easy_MCP_AI\Multilingual\Translation_Write;
use Easy_MCP_AI\Option_Lock;
use Easy_MCP_AI\Tools\Base_Tool;

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

class Duplicate_Quiz extends Base_Tool {

    const STATUSES = array( 'draft', 'pending', 'publish', 'private' );

    const LOCK_WAIT = 10;

    public function get_name() {
        return 'wp_lifterlms_duplicate_quiz';
    }

    public function get_description() {
        return 'Copies a LifterLMS quiz with all its questions, choices, correct answers and question settings (images, descriptions, videos) into a lesson that has no quiz yet, as LifterLMS\'s own Clone does: by default the copy is a draft titled "<title> (Clone)". Required: `quiz_id`, `lesson_id`. Optional: `title`, `status` (draft, pending, publish, private). Returns { quiz_id, source_quiz_id, lesson_id, title, status, questions: [{ source_id, id }] }. To translate a quiz, copy it with `lang` and `translation_of`, then change the copy\'s text in LifterLMS\'s course builder, or with LifterLMS\'s update-quiz and update-question abilities where they are switched on.' . Translation_Write::description();
    }

    public function get_category() {
        return 'lifterlms';
    }

    public function get_required_capability() {
        return null === self::unavailable() ? 'create_quizzes' : 'manage_options';
    }

    public function get_annotations() {
        return array(
            'title'           => $this->get_title(),
            'readOnlyHint'    => false,
            'destructiveHint' => false,
            'idempotentHint'  => false,
            'openWorldHint'   => false,
        );
    }

    public function get_input_schema() {
        return array(
            'type'       => 'object',
            'properties' => array(
                'quiz_id'   => array(
                    'type'        => 'integer',
                    'description' => 'The quiz to copy.',
                ),
                'lesson_id' => array(
                    'type'        => 'integer',
                    'description' => 'The lesson the copy is attached to. It must have no quiz: a lesson takes one.',
                ),
                'title'     => array(
                    'type'        => 'string',
                    'description' => 'Title of the copy. Default: the quiz\'s title with LifterLMS\'s clone suffix, " (Clone)".',
                ),
                'status'    => array(
                    'type'        => 'string',
                    'enum'        => self::STATUSES,
                    'description' => 'Status of the copy. Default: LifterLMS\'s clone status, draft unless a plugin changes it. A status other than draft or pending needs LifterLMS\'s permission to publish quizzes.',
                ),
            ) + Translation_Write::properties(),
            'required'   => array( 'quiz_id', 'lesson_id' ),
        );
    }

    public function precheck( array $arguments ): void {
        $this->checked( $arguments );
        Translation_Write::plan( $arguments, 'llms_quiz', null );
    }

    public function execute( array $arguments ) {
        $lesson_id = $this->requested_lesson( $arguments );
        $lock      = Layout_Lock::acquire_waiting( $lesson_id, self::LOCK_WAIT );
        try {
            wp_cache_delete( $lesson_id, 'post_meta' );
            return $this->copy( $arguments, $lock );
        } finally {
            Layout_Lock::release( $lesson_id, $lock );
        }
    }

    private function copy( array $arguments, string &$lock ): array {
        list( $quiz, $lesson, $raw ) = $this->checked( $arguments );
        $lesson_id                   = (int) $lesson->get( 'id' );
        $translation                 = Translation_Write::plan( $arguments, 'llms_quiz', null, true );
        $copy_id                     = (int) $translation->save(
            static function () use ( $raw ): int {
                return self::generate( $raw );
            }
        );
        $copy = \llms_get_post( $copy_id );
        if ( ! $copy instanceof \LLMS_Quiz ) {
            throw new \RuntimeException( 'LifterLMS did not create the copy. Nothing is attached to the lesson.' );
        }
        $questions = self::question_pairs( array_map( 'intval', array_column( $raw['questions'] ?? array(), 'id' ) ), $copy, $lesson_id );
        $renewed = Layout_Lock::renew( $lesson_id, $lock );
        if ( '' === $renewed ) {
            throw self::not_attached( $copy_id, $lesson_id, Option_Lock::lost_cause( 'Easy MCP', Layout_Lock::TTL ) );
        }
        $lock = $renewed;
        $copy->set( 'lesson_id', $lesson_id );
        if ( (int) $copy->get( 'lesson_id' ) !== $lesson_id ) {
            throw new \RuntimeException( sprintf( 'Quiz %1$d was created, but LifterLMS did not store lesson %2$d as its lesson, so it was not attached to it. Delete that copy and try again.', $copy_id, $lesson_id ) ); // phpcs:ignore WordPress.Security.EscapeOutput.ExceptionNotEscaped
        }
        if ( ! Layout_Lock::holds( $lesson_id, $lock ) ) {
            $copy->set( 'lesson_id', 0 );
            $named = (int) $copy->get( 'lesson_id' );
            if ( 0 !== $named ) {
                throw new \RuntimeException( sprintf( 'Quiz %1$d was created and names lesson %2$d as its lesson, but this call ran longer than %3$d seconds and another call took lesson %4$d over before it was written, and LifterLMS did not clear that link. Read both lessons again before using the copy or deleting it.', $copy_id, $named, Layout_Lock::TTL, $lesson_id ) ); // phpcs:ignore WordPress.Security.EscapeOutput.ExceptionNotEscaped
            }
            throw self::not_attached( $copy_id, $lesson_id, sprintf( 'This call ran longer than %d seconds and another call took the lesson over', Layout_Lock::TTL ) );
        }
        $lesson->set( 'quiz', $copy_id );
        self::require_attached( $copy, $lesson_id, false );
        self::require_lock( $lesson_id, $lock, $copy_id );
        $lesson->set( 'quiz_enabled', 'yes' );
        self::require_attached( $copy, $lesson_id, true );
        self::require_lock( $lesson_id, $lock, $copy_id );

        $result = array(
            'quiz_id'        => $copy_id,
            'source_quiz_id' => (int) $quiz->get( 'id' ),
            'lesson_id'      => $lesson_id,
            'title'          => (string) get_post_field( 'post_title', $copy_id ),
            'status'         => (string) get_post_status( $copy_id ),
            'questions'      => $questions,
        );
        return $result + $translation->finish( $copy_id );
    }

    private static function unavailable(): ?string {
        if ( ! function_exists( 'llms_get_post' ) || ! class_exists( 'LLMS_Quiz' ) || ! class_exists( 'LLMS_Lesson' ) ) {
            return 'LifterLMS is not active on this site.';
        }
        if ( ! class_exists( 'LLMS_Generator_Courses' ) || ! method_exists( 'LLMS_Generator_Courses', 'create_quiz' ) || ! method_exists( 'LLMS_Generator_Courses', 'setup_raw_for_clone' ) ) {
            return 'This LifterLMS version cannot copy a quiz: its course generator is from LifterLMS 4.13 or later. Update LifterLMS.';
        }
        return null;
    }

    private function checked( array $arguments ): array {
        $lesson_id = $this->requested_lesson( $arguments );
        $quiz_id   = $this->parse_required_id( $arguments['quiz_id'], 'quiz_id' );
        $quiz      = \llms_get_post( $quiz_id );
        if ( ! $quiz instanceof \LLMS_Quiz ) {
            throw new \InvalidArgumentException( sprintf( 'There is no LifterLMS quiz with ID %d. Nothing was changed.', $quiz_id ) ); // phpcs:ignore WordPress.Security.EscapeOutput.ExceptionNotEscaped
        }
        $lesson = \llms_get_post( $lesson_id );
        if ( ! $lesson instanceof \LLMS_Lesson ) {
            throw new \InvalidArgumentException( sprintf( 'There is no LifterLMS lesson with ID %d. Nothing was changed.', $lesson_id ) ); // phpcs:ignore WordPress.Security.EscapeOutput.ExceptionNotEscaped
        }
        if ( ! current_user_can( 'edit_post', $quiz_id ) ) {
            throw new \InvalidArgumentException( sprintf( 'This account cannot edit quiz %d in LifterLMS, so it cannot copy it. Nothing was changed.', $quiz_id ) ); // phpcs:ignore WordPress.Security.EscapeOutput.ExceptionNotEscaped
        }
        if ( ! current_user_can( 'edit_post', $lesson_id ) ) {
            throw new \InvalidArgumentException( sprintf( 'This account cannot edit lesson %d in LifterLMS, so it cannot attach a quiz to it. Nothing was changed.', $lesson_id ) ); // phpcs:ignore WordPress.Security.EscapeOutput.ExceptionNotEscaped
        }
        if ( ! current_user_can( 'create_questions' ) ) {
            throw new \InvalidArgumentException( 'This account cannot create quiz questions in LifterLMS, so it cannot copy a quiz. Nothing was changed.' );
        }
        $current = $lesson->get_quiz();
        if ( $current instanceof \LLMS_Quiz ) {
            throw new \InvalidArgumentException( sprintf( 'Lesson %1$d already has quiz %2$d, and a lesson takes one quiz. Choose another lesson, or detach that quiz first. Nothing was changed.', $lesson_id, (int) $current->get( 'id' ) ) ); // phpcs:ignore WordPress.Security.EscapeOutput.ExceptionNotEscaped
        }
        if ( array_key_exists( 'title', $arguments ) ) {
            if ( ! is_string( $arguments['title'] ) || '' === trim( $arguments['title'] ) ) {
                throw new \InvalidArgumentException( 'title must be text that is not empty. Nothing was changed.' );
            }
            $this->validate_title_length( $arguments['title'] );
        }
        $raw           = self::clone_raw( $quiz, $arguments );
        $raw['status'] = $this->checked_status( $arguments, $raw['status'] );
        return array( $quiz, $lesson, $raw );
    }

    private function requested_lesson( array $arguments ): int {
        $unavailable = self::unavailable();
        if ( null !== $unavailable ) {
            throw new \RuntimeException( $unavailable ); // phpcs:ignore WordPress.Security.EscapeOutput.ExceptionNotEscaped
        }
        $this->validate_required( $arguments, array( 'quiz_id', 'lesson_id' ) );
        return $this->parse_required_id( $arguments['lesson_id'], 'lesson_id' );
    }

    private function checked_status( array $arguments, $cloned ): string {
        $sent   = array_key_exists( 'status', $arguments );
        $status = $sent ? $arguments['status'] : (string) $cloned;
        if ( $sent && ( ! is_string( $status ) || ! in_array( $status, self::STATUSES, true ) ) ) {
            throw new \InvalidArgumentException( 'status must be one of draft, pending, publish or private. Nothing was changed.' );
        }
        if ( ! in_array( $status, array( 'draft', 'pending' ), true ) && ! current_user_can( 'publish_quizzes' ) ) {
            $why = $sent ? '' : sprintf( ' LifterLMS\'s clone status on this site is %s.', $status );
            throw new \InvalidArgumentException( sprintf( 'This account cannot publish quizzes in LifterLMS, so the copy cannot be %1$s.%2$s Send status draft or pending. Nothing was changed.', $status, $why ) ); // phpcs:ignore WordPress.Security.EscapeOutput.ExceptionNotEscaped
        }
        $params = array( 'status' => $status );
        $this->maybe_force_draft( $params );
        return $params['status'];
    }

    private static function clone_raw( \LLMS_Quiz $quiz, array $arguments ): array {
        $raw = self::generator()->clone_raw( $quiz->toArray() );
        if ( isset( $arguments['title'] ) ) {
            $raw['title'] = $arguments['title'];
        }
        $raw['lesson_id'] = 0;
        $seen             = array();
        $raw['questions'] = array_values(
            array_filter(
                $raw['questions'] ?? array(),
                static function ( $question ) use ( &$seen ): bool {
                    $id          = (int) ( $question['id'] ?? 0 );
                    $first       = ! isset( $seen[ $id ] );
                    $seen[ $id ] = true;
                    return $first;
                }
            )
        );
        return $raw;
    }

    private static function generate( array $raw ): int {
        $stored = array();
        $record = static function ( $post_id, $post, $update ) use ( &$stored ): void {
            $type = get_post_type( (int) $post_id );
            if ( ! $update && in_array( $type, array( 'llms_quiz', 'llms_question' ), true ) ) {
                $stored[ $type ][] = (int) $post_id;
            }
        };
        add_action( 'wp_insert_post', $record, 10, 3 );
        try {
            return self::generator()->copy( $raw );
        } catch ( \Exception $e ) {
            throw new \RuntimeException( 'LifterLMS could not copy the quiz: ' . $e->getMessage() . self::left_behind( $stored, (int) $raw['id'] ) . ' Nothing was attached to the lesson.', 0, $e ); // phpcs:ignore WordPress.Security.EscapeOutput.ExceptionNotEscaped
        } finally {
            remove_action( 'wp_insert_post', $record, 10 );
        }
    }

    private static function left_behind( array $stored, int $source_id ): string {
        $quizzes   = array_filter(
            $stored['llms_quiz'] ?? array(),
            static function ( int $id ) use ( $source_id ): bool {
                $quiz = \llms_get_post( $id );
                return $quiz instanceof \LLMS_Quiz && (int) $quiz->get( 'generated_from_id' ) === $source_id && 0 === (int) $quiz->get( 'lesson_id' );
            }
        );
        $questions = array_filter(
            $stored['llms_question'] ?? array(),
            static function ( int $id ) use ( $quizzes ): bool {
                $question = \llms_get_post( $id );
                return $question instanceof \LLMS_Question && in_array( (int) $question->get( 'parent_id' ), $quizzes, true );
            }
        );
        $named     = array();
        if ( $quizzes ) {
            $named[] = ( 1 === count( $quizzes ) ? 'quiz ' : 'quizzes ' ) . implode( ', ', $quizzes );
        }
        if ( $questions ) {
            $named[] = ( 1 === count( $questions ) ? 'question ' : 'questions ' ) . implode( ', ', $questions );
        }
        if ( ! $named ) {
            return '';
        }
        return sprintf( ' It had already stored %s, which no lesson uses: delete them in LifterLMS before trying again, or a retry leaves a second copy.', implode( ' and ', $named ) );
    }

    private static function generator(): object {
        return new class() extends \LLMS_Generator_Courses {
            public function clone_raw( array $raw ): array {
                return $this->setup_raw_for_clone( $raw );
            }

            public function copy( array $raw ): int {
                return (int) $this->create_quiz( $raw );
            }
        };
    }

    private static function question_pairs( array $source, \LLMS_Quiz $copy, int $lesson_id ): array {
        $pairs = array();
        foreach ( $copy->get_questions() as $question ) {
            $pairs[] = array(
                'source_id' => (int) $question->get( 'generated_from_id' ),
                'id'        => (int) $question->get( 'id' ),
            );
        }
        $copied = array_column( $pairs, 'source_id' );
        sort( $source );
        sort( $copied );
        if ( $source !== $copied ) {
            throw new \RuntimeException( sprintf( 'LifterLMS created quiz %1$d, but it does not hold exactly one copy of each question of the original (%2$d expected, %3$d found), so it was not attached to lesson %4$d. Delete that copy and try again.', $copy->get( 'id' ), count( $source ), count( $pairs ), $lesson_id ) ); // phpcs:ignore WordPress.Security.EscapeOutput.ExceptionNotEscaped
        }
        return $pairs;
    }

    private static function require_attached( \LLMS_Quiz $copy, int $lesson_id, bool $enabled ): void {
        $lesson = \llms_get_post( $lesson_id );
        if ( (int) $copy->get( 'lesson_id' ) !== $lesson_id || ! $lesson instanceof \LLMS_Lesson || (int) $lesson->get( 'quiz' ) !== (int) $copy->get( 'id' ) || ( $enabled && 'yes' !== $lesson->get( 'quiz_enabled' ) ) ) {
            throw new \RuntimeException( sprintf( 'Quiz %1$d was created, but LifterLMS did not record it as lesson %2$d\'s enabled quiz. Open the lesson in LifterLMS\'s course builder to check it.', $copy->get( 'id' ), $lesson_id ) ); // phpcs:ignore WordPress.Security.EscapeOutput.ExceptionNotEscaped
        }
    }

    private static function not_attached( int $copy_id, int $lesson_id, string $cause ): \RuntimeException {
        return new \RuntimeException( sprintf( 'Quiz %1$d was created and not attached to lesson %2$d. %3$s. Read the lesson again before attaching the copy or deleting it.', $copy_id, $lesson_id, $cause ) ); // phpcs:ignore WordPress.Security.EscapeOutput.ExceptionNotEscaped
    }

    private static function require_lock( int $lesson_id, string $lock, int $copy_id ): void {
        if ( ! Layout_Lock::holds( $lesson_id, $lock ) ) {
            throw new \RuntimeException( sprintf( 'Quiz %1$d was attached to lesson %2$d, but this call ran longer than %3$d seconds and another call took the lesson over while it was written, so the lesson may not keep the copy. Read the lesson again before using the copy or deleting it.', $copy_id, $lesson_id, Layout_Lock::TTL ) ); // phpcs:ignore WordPress.Security.EscapeOutput.ExceptionNotEscaped
        }
    }
}
