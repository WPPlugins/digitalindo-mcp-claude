<?php
/**
 * WPLMS course tools — premium (Agency plan) feature.
 *
 * Courses, units, quizzes and questions: their text, settings and structure.
 * Students are never read or changed: enrolment, progress and marks are personal
 * data, and WPLMS keeps part of it in custom fields named after user IDs.
 *
 * Post text is edited with update_post and trashed with delete_post.
 *
 * @package Claude_AI_Connector
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Course tools.
 */
class DMCP_Tools_WPLMS {

	const COURSE     = 'course';
	const UNIT       = 'unit';
	const QUIZ       = 'quiz';
	const QUESTION   = 'question';
	const ASSIGNMENT = 'wplms-assignment';

	const MAX_TEXT = 3000;

	/**
	 * Seconds per duration unit, as WPLMS stores them.
	 */
	const DURATION_UNITS = array(
		'minutes' => 60,
		'hours'   => 3600,
		'days'    => 86400,
		'weeks'   => 604800,
	);

	const QUESTION_TYPES = array( 'single', 'multiple', 'truefalse', 'sort', 'match', 'fillblank', 'select', 'smalltext', 'largetext', 'survey' );

	const QUESTION_KEYS = array( 'vibe_question_type', 'vibe_question_options', 'vibe_question_answer', 'vibe_question_hint', 'vibe_question_explaination' );

	/**
	 * Settings Claude may change: name => array( meta key, kind, min, max ).
	 *
	 * @param string $type Post type.
	 * @return array
	 */
	public static function settings_of( $type ) {
		$map = array(
			self::COURSE => array(
				'subtitle'            => array( 'vibe_subtitle', 'text' ),
				'duration'            => array( 'vibe_duration', 'int', 0, 100000 ),
				'duration_unit'       => array( 'vibe_course_duration_parameter', 'period' ),
				'max_students'        => array( 'vibe_max_students', 'int', 0, 1000000 ),
				'passing_percentage'  => array( 'vibe_course_passing_percentage', 'int', 0, 100 ),
				'retakes'             => array( 'vibe_course_retakes', 'int', 0, 1000 ),
				'free'                => array( 'vibe_course_free', 'yesno' ),
				'auto_evaluate'       => array( 'vibe_course_auto_eval', 'yesno' ),
				'certificate'         => array( 'vibe_course_certificate', 'yesno' ),
				'start_date'          => array( 'vibe_start_date', 'date' ),
				'drip'                => array( 'vibe_course_drip', 'yesno' ),
				'drip_duration'       => array( 'vibe_course_drip_duration', 'int', 0, 100000 ),
				'drip_duration_unit'  => array( 'vibe_course_drip_duration_parameter', 'period' ),
				'instructions'        => array( 'vibe_course_instructions', 'html' ),
				'completion_message'  => array( 'vibe_course_message', 'html' ),
			),
			self::UNIT   => array(
				'subtitle'      => array( 'vibe_subtitle', 'text' ),
				'unit_type'     => array( 'vibe_type', 'unit_type' ),
				'duration'      => array( 'vibe_duration', 'int', 0, 100000 ),
				'duration_unit' => array( 'vibe_unit_duration_parameter', 'period' ),
				'free'          => array( 'vibe_free', 'yesno' ),
			),
			self::QUIZ   => array(
				'subtitle'           => array( 'vibe_subtitle', 'text' ),
				'duration'           => array( 'vibe_duration', 'int', 0, 100000 ),
				'duration_unit'      => array( 'vibe_quiz_duration_parameter', 'period' ),
				'auto_evaluate'      => array( 'vibe_quiz_auto_evaluate', 'yesno' ),
				'retakes'            => array( 'vibe_quiz_retakes', 'int', 0, 1000 ),
				'completion_message' => array( 'vibe_quiz_message', 'html' ),
				'course'             => array( 'vibe_quiz_course', 'course' ),
			),
		);

		return isset( $map[ $type ] ) ? $map[ $type ] : array();
	}

	/**
	 * Is WPLMS active? Other plugins also register a "course" type, so check its own function.
	 *
	 * @return bool
	 */
	public static function wplms_active() {
		return function_exists( 'bp_course_get_curriculum' );
	}

	/**
	 * Is WPLMS active and does the plan include these tools?
	 *
	 * @return bool
	 */
	private function is_available() {
		if ( ! self::wplms_active() || ! function_exists( 'dmcp_fs' ) ) {
			return false;
		}

		$available = dmcp_fs()->can_use_premium_code() && dmcp_fs()->is_plan( 'agency' );

		/**
		 * Filter whether WPLMS tools are registered. Only honored when WP_DEBUG is on,
		 * so it cannot be used to bypass licensing on a production site.
		 *
		 * @param bool $available Default availability based on license/plan.
		 */
		if ( defined( 'WP_DEBUG' ) && WP_DEBUG ) {
			$available = (bool) apply_filters( 'dmcp_wplms_tools_available', $available );
		}

		return $available;
	}

	/**
	 * @return array tool name => callable.
	 */
	public function get_tools() {
		if ( ! $this->is_available() ) {
			return array();
		}

		return array(
			'wplms_list_courses'       => array( $this, 'list_courses' ),
			'wplms_get_course'         => array( $this, 'get_course' ),
			'wplms_get_quiz'           => array( $this, 'get_quiz' ),
			'wplms_create_course'      => array( $this, 'create_course' ),
			'wplms_create_unit'        => array( $this, 'create_unit' ),
			'wplms_create_quiz'        => array( $this, 'create_quiz' ),
			'wplms_create_question'    => array( $this, 'create_question' ),
			'wplms_set_curriculum'     => array( $this, 'set_curriculum' ),
			'wplms_set_quiz_questions' => array( $this, 'set_quiz_questions' ),
			'wplms_update_settings'    => array( $this, 'update_settings' ),
			'wplms_update_question'    => array( $this, 'update_question' ),
		);
	}

	/**
	 * @return array MCP tool definitions.
	 */
	public function get_tool_definitions() {
		if ( ! $this->is_available() ) {
			return array();
		}

		$status   = array( 'type' => 'string', 'enum' => array( 'draft', 'publish', 'pending', 'private' ), 'description' => 'Default "draft". Students only see published items.' );
		$settings = function ( $type ) {
			return array(
				'type'        => 'object',
				'description' => 'Optional settings: ' . $this->describe_settings( $type ) . '.',
			);
		};
		$new_item = function ( $type, $what ) use ( $status, $settings ) {
			return array(
				'type'       => 'object',
				'properties' => array(
					'title'    => array( 'type' => 'string', 'description' => $what . ' title.' ),
					'content'  => array( 'type' => 'string', 'description' => 'Body text (basic HTML, video embeds allowed).' ),
					'status'   => $status,
					'settings' => $settings( $type ),
				),
				'required'   => array( 'title' ),
			);
		};

		$answer_help = 'single: option number from 1. multiple: "1,3". sort/match: all option numbers in the correct order, "2,1,3" (match: put [match]<ul><li>…</li></ul>[/match] in the content). truefalse: true or false. fillblank: put [fillblank] in the content, answer "word" or "word1|word2" for several blanks. select: put [select] in the content, answer the option number (several blanks: "1|2"). smalltext: accepted answers, comma separated. largetext: graded by hand, answer optional. survey: no correct answer.';
		$question    = array(
			'type'        => array( 'type' => 'string', 'enum' => self::QUESTION_TYPES ),
			'content'     => array( 'type' => 'string', 'description' => 'The question (basic HTML).' ),
			'options'     => array( 'type' => 'array', 'items' => array( 'type' => 'string' ), 'description' => 'Choices, for single, multiple, sort, match, select and survey.' ),
			'answer'      => array( 'type' => 'string', 'description' => 'Correct answer. ' . $answer_help ),
			'hint'        => array( 'type' => 'string' ),
			'explanation' => array( 'type' => 'string', 'description' => 'Shown with the answer.' ),
		);

		return array(
			array(
				'name'        => 'wplms_list_courses',
				'description' => 'List WPLMS courses with status, number of units and quizzes, and number of students.',
				'inputSchema' => array(
					'type'       => 'object',
					'properties' => array(
						'search'   => array( 'type' => 'string' ),
						'page'     => array( 'type' => 'integer', 'description' => 'Default 1.' ),
						'per_page' => array( 'type' => 'integer', 'description' => 'Default 20, max 100.' ),
					),
				),
			),
			array(
				'name'        => 'wplms_get_course',
				'description' => 'Read one course: its settings and its curriculum (sections, units, quizzes in order). Does not include students.',
				'inputSchema' => array(
					'type'       => 'object',
					'properties' => array( 'course_id' => array( 'type' => 'integer' ) ),
					'required'   => array( 'course_id' ),
				),
			),
			array(
				'name'        => 'wplms_get_quiz',
				'description' => 'Read one quiz: its settings and every question with marks, options, correct answer, hint and explanation.',
				'inputSchema' => array(
					'type'       => 'object',
					'properties' => array( 'quiz_id' => array( 'type' => 'integer' ) ),
					'required'   => array( 'quiz_id' ),
				),
			),
			array(
				'name'        => 'wplms_create_course',
				'description' => 'Create a course (draft by default). Then create its units and quizzes and put them in order with wplms_set_curriculum. Categories: assign_terms with taxonomy "course-cat". Price and WooCommerce product stay with the site owner.',
				'inputSchema' => $new_item( self::COURSE, 'Course' ),
			),
			array(
				'name'        => 'wplms_create_unit',
				'description' => 'Create a unit (a lesson). It appears in a course once wplms_set_curriculum lists it. Change its text later with update_post.',
				'inputSchema' => $new_item( self::UNIT, 'Unit' ),
			),
			array(
				'name'        => 'wplms_create_quiz',
				'description' => 'Create a quiz. Add its questions with wplms_create_question and wplms_set_quiz_questions.',
				'inputSchema' => $new_item( self::QUIZ, 'Quiz' ),
			),
			array(
				'name'        => 'wplms_create_question',
				'description' => 'Create a question in the question bank. Attach it to a quiz with wplms_set_quiz_questions.',
				'inputSchema' => array(
					'type'       => 'object',
					'properties' => array_merge( array( 'title' => array( 'type' => 'string', 'description' => 'Short name in the question bank.' ), 'status' => $status ), $question ),
					'required'   => array( 'title', 'type', 'content' ),
				),
			),
			array(
				'name'        => 'wplms_set_curriculum',
				'description' => 'Replace a course\'s curriculum with this ordered list. Send the whole list (read it first with wplms_get_course): anything left out is removed from the course, not deleted. Each item is {"section":"Heading"} or {"id":123} for a unit or quiz.',
				'inputSchema' => array(
					'type'       => 'object',
					'properties' => array(
						'course_id' => array( 'type' => 'integer' ),
						'items'     => array( 'type' => 'array', 'items' => array( 'type' => 'object' ) ),
					),
					'required'   => array( 'course_id', 'items' ),
				),
			),
			array(
				'name'        => 'wplms_set_quiz_questions',
				'description' => 'Replace the questions of a quiz with this ordered list. Send the whole list. Each item is {"id":123,"marks":1}.',
				'inputSchema' => array(
					'type'       => 'object',
					'properties' => array(
						'quiz_id'   => array( 'type' => 'integer' ),
						'questions' => array( 'type' => 'array', 'items' => array( 'type' => 'object' ) ),
					),
					'required'   => array( 'quiz_id', 'questions' ),
				),
			),
			array(
				'name'        => 'wplms_update_settings',
				'description' => 'Change settings of a course, unit or quiz. Only the settings sent are changed. Course: ' . $this->describe_settings( self::COURSE ) . '. Unit: ' . $this->describe_settings( self::UNIT ) . '. Quiz: ' . $this->describe_settings( self::QUIZ ) . '.',
				'inputSchema' => array(
					'type'       => 'object',
					'properties' => array(
						'item_id'  => array( 'type' => 'integer', 'description' => 'Course, unit or quiz ID.' ),
						'settings' => array( 'type' => 'object' ),
					),
					'required'   => array( 'item_id', 'settings' ),
				),
			),
			array(
				'name'        => 'wplms_update_question',
				'description' => 'Change a question\'s text, type, options, correct answer, hint or explanation. Only the fields sent are changed.',
				'inputSchema' => array(
					'type'       => 'object',
					'properties' => array_merge( array( 'question_id' => array( 'type' => 'integer' ) ), $question ),
					'required'   => array( 'question_id' ),
				),
			),
		);
	}

	// ------------------------------------------------------------------
	// Reading
	// ------------------------------------------------------------------

	/**
	 * @param array $args Arguments.
	 * @return array MCP result.
	 */
	public function list_courses( $args ) {
		$query = array(
			'post_type'        => self::COURSE,
			'post_status'      => array( 'publish', 'draft', 'pending', 'private', 'future' ),
			'posts_per_page'   => min( 100, max( 1, isset( $args['per_page'] ) ? (int) $args['per_page'] : 20 ) ),
			'paged'            => max( 1, isset( $args['page'] ) ? (int) $args['page'] : 1 ),
			'orderby'          => 'date',
			'order'            => 'DESC',
		);
		if ( ! empty( $args['search'] ) ) {
			$query['s'] = sanitize_text_field( $args['search'] );
		}

		$found = new WP_Query( $query );
		if ( ! $found->posts ) {
			return DMCP_MCP_Server::tool_success( __( 'No courses found.', 'digitalindo-mcp-claude' ) );
		}

		$lines = array( sprintf( '%d course(s), page %d of %d.', $found->found_posts, $query['paged'], $found->max_num_pages ) );
		foreach ( $found->posts as $course ) {
			$count = array(
				self::UNIT => 0,
				self::QUIZ => 0,
			);
			foreach ( $this->curriculum( $course->ID ) as $item ) {
				$type = is_numeric( $item ) ? get_post_type( (int) $item ) : '';
				if ( isset( $count[ $type ] ) ) {
					++$count[ $type ];
				}
			}
			$lines[] = sprintf(
				'ID %1$d | %2$s | %3$s | %4$d unit(s), %5$d quiz(zes) | %6$d student(s) | by %7$s',
				$course->ID,
				wp_strip_all_tags( $course->post_title ),
				$course->post_status,
				$count[ self::UNIT ],
				$count[ self::QUIZ ],
				(int) get_post_meta( $course->ID, 'vibe_students', true ),
				get_the_author_meta( 'display_name', $course->post_author )
			);
		}

		return DMCP_MCP_Server::tool_success( implode( "\n", $lines ) );
	}

	/**
	 * @param array $args Arguments.
	 * @return array MCP result.
	 */
	public function get_course( $args ) {
		$course = $this->item( isset( $args['course_id'] ) ? $args['course_id'] : 0, self::COURSE );
		if ( ! $course ) {
			return DMCP_MCP_Server::tool_error( __( 'course_id does not point to a course.', 'digitalindo-mcp-claude' ) );
		}

		$lines   = array(
			sprintf( 'Course ID %d: %s', $course->ID, wp_strip_all_tags( $course->post_title ) ),
			sprintf( '%s | %s', $course->post_status, get_permalink( $course->ID ) ),
		);
		$lines   = array_merge( $lines, $this->setting_lines( $course->ID, self::COURSE ) );
		$lines[] = '';
		$lines[] = 'Curriculum:';

		$items = $this->curriculum( $course->ID );
		foreach ( $items as $item ) {
			if ( ! is_numeric( $item ) ) {
				$lines[] = 'Section: ' . wp_strip_all_tags( (string) $item );
				continue;
			}
			$post    = get_post( (int) $item );
			$lines[] = $post
				? sprintf( '  ID %d | %s | %s | %s', $post->ID, $post->post_type, $post->post_status, wp_strip_all_tags( $post->post_title ) )
				: sprintf( '  ID %d | missing (deleted)', $item );
		}
		if ( ! $items ) {
			$lines[] = '(empty)';
		}

		$lines[] = '';
		$lines[] = 'Course description:';
		$lines[] = $this->excerpt( $course->post_content );

		return DMCP_MCP_Server::tool_success( implode( "\n", $lines ) );
	}

	/**
	 * @param array $args Arguments.
	 * @return array MCP result.
	 */
	public function get_quiz( $args ) {
		$quiz = $this->item( isset( $args['quiz_id'] ) ? $args['quiz_id'] : 0, self::QUIZ );
		if ( ! $quiz ) {
			return DMCP_MCP_Server::tool_error( __( 'quiz_id does not point to a quiz.', 'digitalindo-mcp-claude' ) );
		}

		$lines = array(
			sprintf( 'Quiz ID %d: %s', $quiz->ID, wp_strip_all_tags( $quiz->post_title ) ),
			$quiz->post_status,
		);
		$lines = array_merge( $lines, $this->setting_lines( $quiz->ID, self::QUIZ ) );
		if ( 'dynamic' === get_post_meta( $quiz->ID, 'vibe_type', true ) ) {
			$lines[] = 'Dynamic quiz: WPLMS draws its questions by tag, so the list below may not be what students get.';
		}

		$questions = $this->quiz_questions( $quiz->ID );
		$lines[]   = '';
		$lines[]   = sprintf( '%d question(s).', count( $questions ) );
		foreach ( $questions as $i => $entry ) {
			$post = $this->item( $entry['id'], self::QUESTION );
			if ( ! $post ) {
				$lines[] = sprintf( '--- %d. ID %d | missing (deleted)', $i + 1, $entry['id'] );
				continue;
			}
			$lines[] = sprintf( '--- %d. ID %d | %s | marks %s | %s', $i + 1, $post->ID, get_post_meta( $post->ID, 'vibe_question_type', true ), $entry['marks'], $post->post_status );
			$lines[] = $this->excerpt( $post->post_content );
			foreach ( (array) get_post_meta( $post->ID, 'vibe_question_options', true ) as $n => $option ) {
				if ( '' !== (string) $option ) {
					$lines[] = sprintf( '  %d) %s', $n + 1, wp_strip_all_tags( (string) $option ) );
				}
			}
			$lines[] = 'Answer: ' . wp_strip_all_tags( (string) get_post_meta( $post->ID, 'vibe_question_answer', true ) );
			foreach ( array( 'Hint' => 'vibe_question_hint', 'Explanation' => 'vibe_question_explaination' ) as $label => $key ) {
				$text = (string) get_post_meta( $post->ID, $key, true );
				if ( '' !== $text ) {
					$lines[] = $label . ': ' . $this->excerpt( $text );
				}
			}
		}

		return DMCP_MCP_Server::tool_success( implode( "\n", $lines ) );
	}

	// ------------------------------------------------------------------
	// Writing
	// ------------------------------------------------------------------

	/**
	 * @param array $args Arguments.
	 * @return array MCP result.
	 */
	public function create_course( $args ) {
		return $this->create_item(
			self::COURSE,
			$args,
			// Without a duration WPLMS treats an enrolment as already expired.
			array(
				'vibe_duration'                  => '10',
				'vibe_course_duration_parameter' => (string) self::DURATION_UNITS['days'],
				'vibe_students'                  => '0',
			)
		);
	}

	/**
	 * @param array $args Arguments.
	 * @return array MCP result.
	 */
	public function create_unit( $args ) {
		return $this->create_item(
			self::UNIT,
			$args,
			array(
				'vibe_type'                    => 'text-document',
				'vibe_duration'                => '10',
				'vibe_unit_duration_parameter' => (string) self::DURATION_UNITS['minutes'],
			)
		);
	}

	/**
	 * @param array $args Arguments.
	 * @return array MCP result.
	 */
	public function create_quiz( $args ) {
		return $this->create_item(
			self::QUIZ,
			$args,
			array(
				'vibe_type'                    => 'static',
				'vibe_duration'                => '30',
				'vibe_quiz_duration_parameter' => (string) self::DURATION_UNITS['minutes'],
			)
		);
	}

	/**
	 * @param array $args Arguments.
	 * @return array MCP result.
	 */
	public function create_question( $args ) {
		$title = isset( $args['title'] ) ? trim( sanitize_text_field( $args['title'] ) ) : '';
		if ( '' === $title ) {
			return DMCP_MCP_Server::tool_error( __( 'title is required.', 'digitalindo-mcp-claude' ) );
		}

		$question = $this->question_data( $args, 0 );
		if ( is_wp_error( $question ) ) {
			return DMCP_MCP_Server::tool_error( $question->get_error_message() );
		}

		$id = $this->insert( self::QUESTION, $title, $question['content'], $args );
		if ( is_wp_error( $id ) ) {
			return DMCP_MCP_Server::tool_error( $id->get_error_message() );
		}
		$this->save_question( $id, $question['meta'] );

		return DMCP_MCP_Server::tool_success( sprintf( 'Question created. ID: %d | %s | %s', $id, $question['type'], get_post_status( $id ) ) );
	}

	/**
	 * @param array $args Arguments.
	 * @return array MCP result.
	 */
	public function update_question( $args ) {
		$post = $this->item( isset( $args['question_id'] ) ? $args['question_id'] : 0, self::QUESTION );
		if ( ! $post ) {
			return DMCP_MCP_Server::tool_error( __( 'question_id does not point to a question.', 'digitalindo-mcp-claude' ) );
		}
		if ( ! array_intersect( array( 'type', 'content', 'options', 'answer', 'hint', 'explanation' ), array_keys( $args ) ) ) {
			return DMCP_MCP_Server::tool_error( __( 'Send at least one of type, content, options, answer, hint or explanation.', 'digitalindo-mcp-claude' ) );
		}

		$question = $this->question_data( $args, $post->ID );
		if ( is_wp_error( $question ) ) {
			return DMCP_MCP_Server::tool_error( $question->get_error_message() );
		}

		if ( isset( $args['content'] ) ) {
			$result = wp_update_post(
				wp_slash(
					array(
						'ID'           => $post->ID,
						'post_content' => $question['content'],
					)
				),
				true
			);
			if ( is_wp_error( $result ) ) {
				return DMCP_MCP_Server::tool_error( $result->get_error_message() );
			}
		}
		$this->save_question( $post->ID, $question['meta'] );

		return DMCP_MCP_Server::tool_success( sprintf( 'Question %d updated (%s).', $post->ID, $question['type'] ) );
	}

	/**
	 * @param array $args Arguments.
	 * @return array MCP result.
	 */
	public function set_curriculum( $args ) {
		$course = $this->item( isset( $args['course_id'] ) ? $args['course_id'] : 0, self::COURSE );
		if ( ! $course ) {
			return DMCP_MCP_Server::tool_error( __( 'course_id does not point to a course.', 'digitalindo-mcp-claude' ) );
		}
		if ( ! isset( $args['items'] ) || ! is_array( $args['items'] ) ) {
			return DMCP_MCP_Server::tool_error( __( 'items must be a list.', 'digitalindo-mcp-claude' ) );
		}

		$curriculum = array();
		$seen       = array();
		foreach ( array_values( $args['items'] ) as $i => $item ) {
			$section = is_array( $item ) && isset( $item['section'] ) && is_scalar( $item['section'] ) ? trim( sanitize_text_field( (string) $item['section'] ) ) : '';
			$id      = is_array( $item ) && isset( $item['id'] ) ? absint( $item['id'] ) : 0;

			if ( '' !== $section && ! $id ) {
				// WPLMS reads any number in the list as a unit or quiz ID.
				if ( is_numeric( $section ) ) {
					/* translators: %s: section heading */
					return DMCP_MCP_Server::tool_error( sprintf( __( 'The section heading "%s" is only a number, which WPLMS would read as an item ID. Add a word.', 'digitalindo-mcp-claude' ), $section ) );
				}
				$curriculum[] = $section;
				continue;
			}

			$post = $id && '' === $section ? get_post( $id ) : null;
			if ( ! $post || ! in_array( $post->post_type, array( self::UNIT, self::QUIZ, self::ASSIGNMENT ), true ) || 'trash' === $post->post_status ) {
				/* translators: %d: position in the list */
				return DMCP_MCP_Server::tool_error( sprintf( __( 'Item %d must be either {"section":"…"} or {"id":…} of a unit or quiz that is not in the Trash. Nothing was changed.', 'digitalindo-mcp-claude' ), $i + 1 ) );
			}
			if ( isset( $seen[ $id ] ) ) {
				/* translators: %d: post ID */
				return DMCP_MCP_Server::tool_error( sprintf( __( 'ID %d is listed twice. Student progress is kept per item, so each may appear once. Nothing was changed.', 'digitalindo-mcp-claude' ), $id ) );
			}
			$seen[ $id ]  = true;
			$curriculum[] = (string) $id;
		}

		if ( $curriculum ) {
			update_post_meta( $course->ID, 'vibe_course_curriculum', wp_slash( $curriculum ) );
		} else {
			delete_post_meta( $course->ID, 'vibe_course_curriculum' );
		}

		return DMCP_MCP_Server::tool_success( sprintf( 'Curriculum of course %d saved: %d item(s), %d section heading(s).', $course->ID, count( $seen ), count( $curriculum ) - count( $seen ) ) );
	}

	/**
	 * @param array $args Arguments.
	 * @return array MCP result.
	 */
	public function set_quiz_questions( $args ) {
		$quiz = $this->item( isset( $args['quiz_id'] ) ? $args['quiz_id'] : 0, self::QUIZ );
		if ( ! $quiz ) {
			return DMCP_MCP_Server::tool_error( __( 'quiz_id does not point to a quiz.', 'digitalindo-mcp-claude' ) );
		}
		if ( ! isset( $args['questions'] ) || ! is_array( $args['questions'] ) ) {
			return DMCP_MCP_Server::tool_error( __( 'questions must be a list.', 'digitalindo-mcp-claude' ) );
		}

		$stored = array(
			'ques'  => array(),
			'marks' => array(),
		);
		$total  = 0;
		foreach ( array_values( $args['questions'] ) as $i => $entry ) {
			$id    = is_array( $entry ) && isset( $entry['id'] ) ? absint( $entry['id'] ) : 0;
			$marks = is_array( $entry ) && isset( $entry['marks'] ) ? $entry['marks'] : 1;
			$post  = $this->item( $id, self::QUESTION );
			if ( ! $post || 'trash' === $post->post_status || in_array( (string) $id, $stored['ques'], true ) || ! is_numeric( $marks ) || $marks < 0 || $marks > 1000 ) {
				/* translators: %d: position in the list */
				return DMCP_MCP_Server::tool_error( sprintf( __( 'Question %d must be {"id":…,"marks":…}: a question not in the Trash, listed once, with marks from 0 to 1000. Nothing was changed.', 'digitalindo-mcp-claude' ), $i + 1 ) );
			}
			$stored['ques'][]  = (string) $id;
			$stored['marks'][] = (string) (int) $marks;
			$total            += (int) $marks;
		}

		if ( $stored['ques'] ) {
			update_post_meta( $quiz->ID, 'vibe_quiz_questions', $stored );
			update_post_meta( $quiz->ID, 'vibe_type', 'static' );
		} else {
			delete_post_meta( $quiz->ID, 'vibe_quiz_questions' );
		}

		return DMCP_MCP_Server::tool_success( sprintf( 'Quiz %d now has %d question(s), %d mark(s) in total. Students who already started keep the questions they were given.', $quiz->ID, count( $stored['ques'] ), $total ) );
	}

	/**
	 * @param array $args Arguments.
	 * @return array MCP result.
	 */
	public function update_settings( $args ) {
		$post = get_post( isset( $args['item_id'] ) ? absint( $args['item_id'] ) : 0 );
		if ( ! $post || ! self::settings_of( $post->post_type ) ) {
			return DMCP_MCP_Server::tool_error( __( 'item_id does not point to a course, unit or quiz.', 'digitalindo-mcp-claude' ) );
		}
		if ( empty( $args['settings'] ) || ! is_array( $args['settings'] ) ) {
			return DMCP_MCP_Server::tool_error( __( 'settings is required.', 'digitalindo-mcp-claude' ) );
		}

		$meta = $this->prepare_settings( $post->post_type, $args['settings'] );
		if ( is_wp_error( $meta ) ) {
			return DMCP_MCP_Server::tool_error( $meta->get_error_message() );
		}
		foreach ( $meta as $key => $value ) {
			update_post_meta( $post->ID, $key, wp_slash( $value ) );
		}

		return DMCP_MCP_Server::tool_success( sprintf( 'Settings of %s %d saved: %s.', $post->post_type, $post->ID, implode( ', ', array_keys( $args['settings'] ) ) ) );
	}

	// ------------------------------------------------------------------
	// Helpers
	// ------------------------------------------------------------------

	/**
	 * Create a course, unit or quiz with its starting settings.
	 *
	 * @param string $type     Post type.
	 * @param array  $args     Arguments.
	 * @param array  $defaults Meta every new item gets.
	 * @return array MCP result.
	 */
	private function create_item( $type, array $args, array $defaults ) {
		$title = isset( $args['title'] ) ? trim( sanitize_text_field( $args['title'] ) ) : '';
		if ( '' === $title ) {
			return DMCP_MCP_Server::tool_error( __( 'title is required.', 'digitalindo-mcp-claude' ) );
		}

		$meta = array();
		if ( ! empty( $args['settings'] ) ) {
			if ( ! is_array( $args['settings'] ) ) {
				return DMCP_MCP_Server::tool_error( __( 'settings must be an object.', 'digitalindo-mcp-claude' ) );
			}
			$meta = $this->prepare_settings( $type, $args['settings'] );
			if ( is_wp_error( $meta ) ) {
				return DMCP_MCP_Server::tool_error( $meta->get_error_message() );
			}
		}

		$content = isset( $args['content'] ) ? (string) $args['content'] : '';
		if ( ! DMCP_Content::unsafe_html_allowed( $args ) ) {
			$content = DMCP_Content::sanitize_content( $content );
			if ( is_wp_error( $content ) ) {
				return DMCP_MCP_Server::tool_error( $content->get_error_message() );
			}
		}

		$id = $this->insert( $type, $title, DMCP_Content::to_blocks( $content ), $args );
		if ( is_wp_error( $id ) ) {
			return DMCP_MCP_Server::tool_error( $id->get_error_message() );
		}
		foreach ( array_merge( $defaults, $meta ) as $key => $value ) {
			update_post_meta( $id, $key, wp_slash( $value ) );
		}

		return DMCP_MCP_Server::tool_success( sprintf( '%s created. ID: %d | %s | %s | %s', ucfirst( $type ), $id, $title, get_post_status( $id ), get_permalink( $id ) ) );
	}

	/**
	 * @param string $type    Post type.
	 * @param string $title   Clean title.
	 * @param string $content Clean content.
	 * @param array  $args    Arguments (status).
	 * @return int|WP_Error
	 */
	private function insert( $type, $title, $content, array $args ) {
		$status = isset( $args['status'] ) && in_array( $args['status'], array( 'draft', 'publish', 'pending', 'private' ), true ) ? $args['status'] : 'draft';

		return wp_insert_post(
			wp_slash(
				array(
					'post_type'    => $type,
					'post_title'   => $title,
					'post_content' => $content,
					'post_status'  => $status,
					'post_author'  => get_current_user_id(),
				)
			),
			true
		);
	}

	/**
	 * Validate the question fields, filling what is not sent from the stored question.
	 *
	 * @param array $args Arguments.
	 * @param int   $id   Existing question, or 0.
	 * @return array|WP_Error array( 'content', 'meta' ).
	 */
	private function question_data( array $args, $id ) {
		$stored = function ( $key ) use ( $id ) {
			return $id ? get_post_meta( $id, $key, true ) : '';
		};
		$fail   = function ( $message ) {
			return new WP_Error( 'dmcp_question', $message );
		};

		$type = isset( $args['type'] ) ? sanitize_key( $args['type'] ) : (string) $stored( 'vibe_question_type' );
		if ( ! in_array( $type, self::QUESTION_TYPES, true ) ) {
			/* translators: %s: list of types */
			return $fail( sprintf( __( 'type must be one of: %s.', 'digitalindo-mcp-claude' ), implode( ', ', self::QUESTION_TYPES ) ) );
		}

		if ( isset( $args['content'] ) ) {
			$content = trim( DMCP_Content::kses( (string) $args['content'] ) );
		} else {
			$content = $id ? (string) get_post_field( 'post_content', $id ) : '';
		}
		if ( '' === $content ) {
			return $fail( __( 'content (the question itself) is required.', 'digitalindo-mcp-claude' ) );
		}

		// Editing only the text, hint or explanation leaves the choices and the answer exactly as stored.
		$regrade = ! $id || isset( $args['type'] ) || isset( $args['options'] ) || isset( $args['answer'] );
		$meta    = array();

		// These types mark the place of the answer with a shortcode, which may carry attributes.
		if ( ( $regrade || isset( $args['content'] ) ) && in_array( $type, array( 'fillblank', 'select', 'match' ), true ) && ! preg_match( '/\[' . $type . '[\s\]\/]/', $content ) ) {
			/* translators: 1: question type, 2: shortcode */
			return $fail( sprintf( __( 'A %1$s question needs %2$s in its content to show where the answer goes.', 'digitalindo-mcp-claude' ), $type, '[' . $type . ']' ) );
		}

		if ( $regrade ) {
			$has_options = in_array( $type, array( 'single', 'multiple', 'sort', 'match', 'select', 'survey' ), true );
			$options     = isset( $args['options'] ) ? $args['options'] : $stored( 'vibe_question_options' );
			$options     = ( $has_options && is_array( $options ) ) ? array_values( $options ) : array();

			// The answer refers to options by position, so none may be silently dropped.
			foreach ( $options as $n => $option ) {
				$options[ $n ] = is_scalar( $option ) ? trim( (string) $option ) : '';
				if ( isset( $args['options'] ) ) {
					$options[ $n ] = trim( DMCP_Content::sanitize_meta_string( $options[ $n ] ) );
					if ( '' === $options[ $n ] ) {
						/* translators: %d: option number */
						return $fail( sprintf( __( 'Option %d is empty.', 'digitalindo-mcp-claude' ), $n + 1 ) );
					}
				}
			}
			if ( $has_options && count( $options ) < 2 ) {
				return $fail( __( 'This question type needs at least two options.', 'digitalindo-mcp-claude' ) );
			}

			$answer = isset( $args['answer'] ) ? $args['answer'] : $stored( 'vibe_question_answer' );
			$answer = $this->clean_answer( $type, $answer, count( $options ) );
			if ( is_wp_error( $answer ) ) {
				return $answer;
			}

			$meta['vibe_question_type']   = $type;
			$meta['vibe_question_answer'] = $answer;
			// Stored options are only rewritten when new ones are sent or the type drops them.
			if ( ! $id || isset( $args['options'] ) || ! $has_options ) {
				$meta['vibe_question_options'] = $options;
			}
		}

		foreach ( array( 'hint' => 'vibe_question_hint', 'explanation' => 'vibe_question_explaination' ) as $arg => $key ) {
			if ( isset( $args[ $arg ] ) ) {
				$meta[ $key ] = DMCP_Content::sanitize_meta_string( (string) $args[ $arg ] );
			}
		}

		return array(
			'type'    => $type,
			'content' => $content,
			'meta'    => $meta,
		);
	}

	/**
	 * Check the correct answer and write it the way WPLMS grades it.
	 *
	 * @param string $type    Question type.
	 * @param mixed  $answer  Given answer.
	 * @param int    $options Number of options.
	 * @return string|WP_Error
	 */
	private function clean_answer( $type, $answer, $options ) {
		if ( is_bool( $answer ) ) {
			$answer = $answer ? '1' : '0';
		} elseif ( is_array( $answer ) ) {
			$answer = implode( ',', array_filter( $answer, 'is_scalar' ) );
		}
		$answer = trim( sanitize_text_field( (string) $answer ) );

		$fail    = function ( $message ) {
			return new WP_Error( 'dmcp_answer', $message );
		};
		$numbers = function ( $list ) use ( $options ) {
			$out = array();
			foreach ( explode( ',', $list ) as $part ) {
				$part = trim( $part );
				if ( ! ctype_digit( $part ) || (int) $part < 1 || (int) $part > $options || in_array( (int) $part, $out, true ) ) {
					return null;
				}
				$out[] = (int) $part;
			}
			return $out;
		};
		/* translators: %d: number of options */
		$bad = sprintf( __( 'answer must use option numbers from 1 to %d, each once.', 'digitalindo-mcp-claude' ), $options );

		switch ( $type ) {
			case 'survey':
				return '0';

			case 'truefalse':
				$lower = strtolower( $answer );
				if ( in_array( $lower, array( '1', 'true' ), true ) ) {
					return '1';
				}
				if ( in_array( $lower, array( '0', 'false' ), true ) ) {
					return '0';
				}
				return $fail( __( 'answer must be true or false.', 'digitalindo-mcp-claude' ) );

			case 'single':
				$list = $numbers( $answer );
				return ( $list && 1 === count( $list ) ) ? (string) $list[0] : $fail( $bad );

			case 'multiple':
				$list = $numbers( $answer );
				return $list ? implode( ',', $list ) : $fail( $bad );

			case 'sort':
			case 'match':
				$list = $numbers( $answer );
				/* translators: %d: number of options */
				return ( $list && count( $list ) === $options ) ? implode( ',', $list ) : $fail( sprintf( __( 'answer must list all %d option numbers in the correct order.', 'digitalindo-mcp-claude' ), $options ) );

			case 'select':
				foreach ( explode( '|', $answer ) as $blank ) {
					if ( null === $numbers( $blank ) ) {
						return $fail( $bad );
					}
				}
				return $answer;

			case 'largetext':
				return '' === $answer ? '0' : $answer;

			default: // fillblank, smalltext.
				return '' === $answer ? $fail( __( 'answer is required for this question type.', 'digitalindo-mcp-claude' ) ) : $answer;
		}
	}

	/**
	 * @param int   $id   Question ID.
	 * @param array $meta Values.
	 */
	private function save_question( $id, array $meta ) {
		foreach ( $meta as $key => $value ) {
			update_post_meta( $id, $key, wp_slash( $value ) );
		}
		delete_post_meta( $id, 'vibe_question_json' ); // WPLMS's cached copy of the question.
	}

	/**
	 * Turn readable settings into the meta values WPLMS stores. Nothing is written here.
	 *
	 * @param string $type     Post type.
	 * @param array  $settings name => value.
	 * @return array|WP_Error meta key => value.
	 */
	private function prepare_settings( $type, array $settings ) {
		$known = self::settings_of( $type );
		$meta  = array();

		foreach ( $settings as $name => $value ) {
			if ( ! isset( $known[ $name ] ) ) {
				/* translators: 1: setting name, 2: list of settings */
				return new WP_Error( 'dmcp_setting', sprintf( __( 'Unknown setting "%1$s". Available: %2$s.', 'digitalindo-mcp-claude' ), sanitize_key( $name ), implode( ', ', array_keys( $known ) ) ) );
			}

			$spec  = $known[ $name ];
			$clean = null;
			$want  = '';
			$text  = is_scalar( $value ) ? trim( (string) $value ) : null;

			switch ( $spec[1] ) {
				case 'text':
					$clean = null === $text ? null : sanitize_text_field( $text );
					$want  = 'text';
					break;

				case 'html':
					$clean = null === $text ? null : DMCP_Content::kses( $text );
					$want  = 'text or basic HTML';
					break;

				case 'int':
					$clean = ( null !== $text && ctype_digit( $text ) && (int) $text >= $spec[2] && (int) $text <= $spec[3] ) ? (string) (int) $text : null;
					$want  = sprintf( 'a whole number from %d to %d', $spec[2], $spec[3] );
					break;

				case 'yesno':
					if ( in_array( $value, array( true, 'yes', 'true', 1, '1' ), true ) ) {
						$clean = 'S';
					} elseif ( in_array( $value, array( false, 'no', 'false', 0, '0' ), true ) ) {
						$clean = 'H';
					}
					$want = 'yes or no';
					break;

				case 'period':
					$clean = null !== $text && isset( self::DURATION_UNITS[ $text ] ) ? (string) self::DURATION_UNITS[ $text ] : null;
					$want  = implode( ', ', array_keys( self::DURATION_UNITS ) );
					break;

				case 'date':
					$parts = null !== $text && preg_match( '/^(\d{4})-(\d{2})-(\d{2})$/', $text, $m ) && checkdate( (int) $m[2], (int) $m[3], (int) $m[1] );
					$clean = ( '' === $text || $parts ) ? $text : null;
					$want  = 'a date like 2027-01-31, or empty';
					break;

				case 'unit_type':
					$clean = null !== $text && in_array( $text, $this->unit_types(), true ) ? $text : null;
					$want  = implode( ', ', $this->unit_types() );
					break;

				case 'course':
					$clean = ( '0' === $text || '' === $text ) ? '' : ( $this->item( $text, self::COURSE ) ? (string) absint( $text ) : null );
					$want  = 'a course ID, or 0 for none';
					break;
			}

			if ( null === $clean ) {
				/* translators: 1: setting name, 2: what is accepted */
				return new WP_Error( 'dmcp_setting', sprintf( __( 'Setting "%1$s" must be %2$s. Nothing was changed.', 'digitalindo-mcp-claude' ), $name, $want ) );
			}
			$meta[ $spec[0] ] = $clean;
		}

		return $meta;
	}

	/**
	 * Stored settings in readable form.
	 *
	 * @param int    $id   Post ID.
	 * @param string $type Post type.
	 * @return array Lines.
	 */
	private function setting_lines( $id, $type ) {
		$lines = array();
		foreach ( self::settings_of( $type ) as $name => $spec ) {
			$value = get_post_meta( $id, $spec[0], true );
			if ( ! is_scalar( $value ) || '' === (string) $value ) {
				continue;
			}
			if ( 'yesno' === $spec[1] ) {
				$value = 'S' === $value ? 'yes' : 'no';
			} elseif ( 'period' === $spec[1] ) {
				$found = array_search( (int) $value, self::DURATION_UNITS, true );
				$value = false === $found ? $value . ' seconds' : $found;
			} elseif ( 'html' === $spec[1] ) {
				$value = $this->excerpt( $value );
			}
			$lines[] = $name . ': ' . wp_strip_all_tags( (string) $value );
		}

		return $lines;
	}

	/**
	 * @param string $type Post type.
	 * @return string Setting names with their accepted values.
	 */
	private function describe_settings( $type ) {
		$hints = array(
			'yesno'     => 'yes/no',
			'period'    => implode( '/', array_keys( self::DURATION_UNITS ) ),
			'date'      => 'YYYY-MM-DD',
			'int'       => 'number',
			'unit_type' => implode( '/', $this->unit_types() ),
			'course'    => 'course ID',
			'text'      => 'text',
			'html'      => 'text',
		);
		$parts = array();
		foreach ( self::settings_of( $type ) as $name => $spec ) {
			$parts[] = $name . ' (' . $hints[ $spec[1] ] . ')';
		}

		return implode( ', ', $parts );
	}

	/**
	 * @return string[] Unit types this site offers.
	 */
	private function unit_types() {
		$defaults = array();
		foreach ( array( 'play', 'music-file-1', 'podcast', 'text-document' ) as $value ) {
			$defaults[] = array(
				'label' => $value,
				'value' => $value,
			);
		}

		// phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedHooknameFound -- WPLMS's own filter.
		$types = apply_filters( 'wplms_unit_types', $defaults );

		return array_values( array_filter( wp_list_pluck( (array) $types, 'value' ) ) );
	}

	/**
	 * @param int $course_id Course ID.
	 * @return array Section headings and item IDs.
	 */
	private function curriculum( $course_id ) {
		$items = get_post_meta( $course_id, 'vibe_course_curriculum', true );

		return is_array( $items ) ? array_values( array_filter( $items, 'is_scalar' ) ) : array();
	}

	/**
	 * @param int $quiz_id Quiz ID.
	 * @return array array( 'id', 'marks' ) in order.
	 */
	private function quiz_questions( $quiz_id ) {
		$stored = get_post_meta( $quiz_id, 'vibe_quiz_questions', true );
		$list   = array();
		if ( is_array( $stored ) && isset( $stored['ques'] ) && is_array( $stored['ques'] ) ) {
			foreach ( array_values( $stored['ques'] ) as $i => $id ) {
				$list[] = array(
					'id'    => absint( $id ),
					'marks' => isset( $stored['marks'][ $i ] ) ? (int) $stored['marks'][ $i ] : 0,
				);
			}
		} elseif ( is_array( $stored ) ) {
			// The shape WPLMS's own course builder sends.
			foreach ( $stored as $entry ) {
				if ( isset( $entry['data']['id'] ) ) {
					$list[] = array(
						'id'    => absint( $entry['data']['id'] ),
						'marks' => isset( $entry['marks'] ) ? (int) $entry['marks'] : 0,
					);
				}
			}
		}

		return $list;
	}

	/**
	 * @param mixed  $id   Post ID.
	 * @param string $type Required type.
	 * @return WP_Post|null
	 */
	private function item( $id, $type ) {
		$post = get_post( absint( $id ) );

		return $post && $post->post_type === $type ? $post : null;
	}

	/**
	 * @param string $html Stored content.
	 * @return string Plain text, shortened.
	 */
	private function excerpt( $html ) {
		$text = trim( wp_strip_all_tags( (string) $html ) );
		if ( function_exists( 'mb_strlen' ) && mb_strlen( $text ) > self::MAX_TEXT ) {
			return mb_substr( $text, 0, self::MAX_TEXT ) . ' […]';
		}

		return $text;
	}
}
