<?php
/**
 * Provider for credentials.
 *
 * @since 5.3.0
 *
 * @package LearnDash\Core
 */

namespace LearnDash\Core\Modules\Certificates\V3\Credentials;

use LDLMS_DB;
use LearnDash\Core\Modules\Certificates\V3\Credentials\Listeners\Completion;
use LearnDash\Core\Modules\Certificates\V3\Credentials\Listeners\Course_Completion;
use LearnDash\Core\Modules\Certificates\V3\Credentials\Listeners\Course_Progress_Deletion;
use LearnDash\Core\Modules\Certificates\V3\Credentials\Listeners\Group_Completion;
use LearnDash\Core\Modules\Certificates\V3\Credentials\Listeners\Quiz_Completion;
use LearnDash\Core\Modules\Certificates\V3\Credentials\Listeners\User_Data_Deletion;
use LearnDash\Core\Modules\Certificates\V3\Json\Canonical_Encoder;
use LearnDash\Core\Modules\Certificates\V3\Tokens\Contracts\Token_Values;
use LearnDash\Core\Modules\Certificates\V3\Tokens\Credential_Values;
use LearnDash\Core\Modules\Certificates\V3\Tokens\Full_Name;
use LearnDash\Core\Modules\Certificates\V3\Tokens\Learner_Values;
use LearnDash\Core\Modules\Certificates\V3\Tokens\Nickname;
use LearnDash\Core\Modules\Certificates\V3\Tokens\Value_Snapshot;
use StellarWP\Learndash\lucatume\DI52\ContainerException;
use StellarWP\Learndash\lucatume\DI52\ServiceProvider;
use StellarWP\Learndash\StellarWP\Schema\Register;

/**
 * Provider for credentials.
 *
 * @since 5.3.0
 */
final class Provider extends ServiceProvider {
	/**
	 * Listeners that issue a credential on completion.
	 *
	 * @since 5.3.0
	 *
	 * @var array<class-string<Completion>>
	 */
	private const COMPLETION_LISTENERS = [
		Course_Completion::class,
		Group_Completion::class,
		Quiz_Completion::class,
	];

	/**
	 * Registers the certificate credentials table and the repository.
	 *
	 * @since 5.3.0
	 *
	 * @throws ContainerException If a binding cannot be resolved.
	 *
	 * @return void
	 */
	public function register(): void {
		$this->container->singleton( Table::class );
		$this->container->singleton( Table_Lifecycle::class );
		$this->container->singleton( Uuid_Generator::class );
		$this->container->singleton( Repository::class );
		$this->container->singleton( Canonical_Encoder::class );
		$this->container->singleton( Checksum_Calculator::class );
		$this->container->singleton( Template_Reader::class );
		$this->container->singleton(
			Learner_Values::class,
			function (): Learner_Values {
				return new Learner_Values(
					[
						'learner.full_name' => $this->container->get( Full_Name::class ),
						'learner.nickname'  => $this->container->get( Nickname::class ),
					]
				);
			}
		);
		$this->container->singleton( Value_Snapshot::class );
		$this->container->bind( Token_Values::class, Credential_Values::class );
		$this->container->singleton( Logger::class );
		$this->container->singleton( Issuer::class );

		foreach ( self::COMPLETION_LISTENERS as $listener ) {
			$this->container->singleton( $listener );
		}

		$this->container->singleton( User_Data_Deletion::class );
		$this->container->singleton( Course_Progress_Deletion::class );
		$this->container->singleton( Privacy::class );

		$this->hooks();

		// Queues the table. The library creates or updates it at `plugins_loaded`.
		Register::table( $this->container->get( Table::class ) );

		// `LDLMS_DB` built its list when its file loaded, before the filter above was added.
		LDLMS_DB::init( true );
	}

	/**
	 * Registers the hooks.
	 *
	 * @since 5.3.0
	 *
	 * @throws ContainerException If a binding cannot be resolved.
	 *
	 * @return void
	 */
	protected function hooks(): void {
		add_filter(
			'learndash_custom_database_tables',
			$this->container->callback( Table_Lifecycle::class, 'add_to_learndash_tables' )
		);

		// Without a callback here, the library rethrows a failed create or update and stops the request.
		add_action(
			'stellarwp_schema_table_update_error_learndash_certificate_credentials',
			$this->container->callback( Table_Lifecycle::class, 'log_update_error' )
		);

		add_action(
			'learndash_delete_all_data_after',
			$this->container->callback( Table_Lifecycle::class, 'drop' )
		);

		add_filter(
			'learndash_loggers',
			$this->container->callback( Logger::class, 'register_logger' )
		);

		add_action(
			'learndash_delete_user_data',
			$this->container->callback( User_Data_Deletion::class, 'handle' )
		);

		add_action(
			'learndash_user_course_progress_delete_before',
			$this->container->callback( Course_Progress_Deletion::class, 'handle' ),
			10,
			3
		);

		foreach ( self::COMPLETION_LISTENERS as $class ) {
			$listener = $this->container->get( $class );
			add_action(
				$listener->hook(),
				$this->container->callback( $class, 'handle' ),
				$listener->priority(),
				$listener->accepted_args()
			);
		}
	}
}
