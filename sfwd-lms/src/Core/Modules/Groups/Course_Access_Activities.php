<?php
/**
 * Course access activity records of group members.
 *
 * @since 5.3.3
 *
 * @package LearnDash\Core
 */

namespace LearnDash\Core\Modules\Groups;

use Learndash_Admin_Import_Handler;
use LearnDash\Core\Utilities\Cast;

/**
 * Creates the course access activity records of users added to a group.
 *
 * @since 5.3.3
 */
final class Course_Access_Activities {
	/**
	 * Group IDs keyed by the ID of the user added to them during a LearnDash import.
	 *
	 * @since 5.3.3
	 *
	 * @var array<int, int[]>
	 */
	private array $imported_members = [];

	/**
	 * Creates the course access activity records of a user added to a group through the user meta.
	 *
	 * Reports find a group member's courses through these records. ld_update_group_access() creates
	 * them, but bulk user importers write the group user meta directly.
	 *
	 * @since 5.3.3
	 *
	 * @param int    $meta_id  ID of the added meta row.
	 * @param int    $user_id  User ID.
	 * @param string $meta_key Meta key.
	 *
	 * @return void
	 */
	public function create_for_added_member( $meta_id, $user_id, $meta_key ): void {
		if ( 1 !== preg_match( '/^learndash_group_users_(\d+)$/', Cast::to_string( $meta_key ), $matches ) ) {
			return;
		}

		$user_id  = Cast::to_int( $user_id );
		$group_id = Cast::to_int( $matches[1] );

		/*
		 * A LearnDash import with Progress inserts the exported records after the users, so the
		 * missing ones are created when the import ends.
		 */
		if (
			class_exists( Learndash_Admin_Import_Handler::class )
			&& doing_action( Learndash_Admin_Import_Handler::SCHEDULER_ACTION_NAME )
		) {
			$this->imported_members[ $user_id ][] = $group_id;

			return;
		}

		$this->create( $user_id, $group_id );
	}

	/**
	 * Creates the missing course access activity records of the users added to a group during a LearnDash import.
	 *
	 * @since 5.3.3
	 *
	 * @return void
	 */
	public function create_for_imported_members(): void {
		foreach ( $this->imported_members as $user_id => $group_ids ) {
			foreach ( $group_ids as $group_id ) {
				$this->create( $user_id, $group_id );
			}
		}

		$this->imported_members = [];
	}

	/**
	 * Creates a group member's missing course access activity records for the group's courses.
	 *
	 * @since 5.3.3
	 *
	 * @param int $user_id  User ID.
	 * @param int $group_id Group ID.
	 *
	 * @return void
	 */
	private function create( int $user_id, int $group_id ): void {
		learndash_bulk_create_course_access_activities(
			[ $user_id ],
			array_map( [ Cast::class, 'to_int' ], learndash_group_enrolled_courses( $group_id ) )
		);
	}
}
