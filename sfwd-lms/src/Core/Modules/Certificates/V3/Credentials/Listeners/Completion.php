<?php
/**
 * Completion listener base.
 *
 * @since 5.3.0
 *
 * @package LearnDash\Core
 */

namespace LearnDash\Core\Modules\Certificates\V3\Credentials\Listeners;

use Exception;
use LearnDash\Core\Models\Certificate;
use LearnDash\Core\Modules\Certificates\Engines\Engine;
use LearnDash\Core\Modules\Certificates\Engines\Resolver;
use LearnDash\Core\Modules\Certificates\V3\Credentials\DTO\Issuance_Context;
use LearnDash\Core\Modules\Certificates\V3\Credentials\Entity_Type;
use LearnDash\Core\Modules\Certificates\V3\Credentials\Issuer;
use LearnDash\Core\Modules\Certificates\V3\Credentials\Logger;
use Throwable;

/**
 * Issues a credential when a learner completes something that awards a certificate. Subclasses supply what differs between completions.
 *
 * @since 5.3.0
 */
abstract class Completion {
	/**
	 * Credential issuer.
	 *
	 * @since 5.3.0
	 *
	 * @var Issuer
	 */
	private Issuer $issuer;

	/**
	 * Certificates logger.
	 *
	 * @since 5.3.0
	 *
	 * @var Logger
	 */
	private Logger $logger;

	/**
	 * Certificate engine resolver.
	 *
	 * @since 5.3.0
	 *
	 * @var Resolver
	 */
	private Resolver $resolver;

	/**
	 * Constructor.
	 *
	 * @since 5.3.0
	 *
	 * @param Issuer   $issuer   Credential issuer.
	 * @param Logger   $logger   Certificates logger.
	 * @param Resolver $resolver Certificate engine resolver.
	 */
	public function __construct( Issuer $issuer, Logger $logger, Resolver $resolver ) {
		$this->issuer   = $issuer;
		$this->logger   = $logger;
		$this->resolver = $resolver;
	}

	/**
	 * Returns the action the listener is hooked to.
	 *
	 * @since 5.3.0
	 *
	 * @return string
	 */
	abstract public function hook(): string;

	/**
	 * Returns the priority the listener is hooked at.
	 *
	 * @since 5.3.0
	 *
	 * @return int
	 */
	abstract public function priority(): int;

	/**
	 * Returns how many arguments the hook passes to the listener.
	 *
	 * @since 5.3.0
	 *
	 * @return int
	 */
	public function accepted_args(): int {
		return 1;
	}

	/**
	 * Issues the credential for a completion. A failure is logged and never stops the completion.
	 *
	 * @since 5.3.0
	 *
	 * @param mixed ...$args What the hook passes.
	 *
	 * @return void
	 */
	final public function handle( ...$args ): void {
		$context = null;

		try {
			// A named argument leaves a string key, and a listener reads its payload by position.
			$context = $this->build_context( array_values( $args ) );

			if ( ! $context ) {
				return;
			}

			$certificate = $this->find_certificate( $context );

			if ( ! $certificate ) {
				$this->logger->info(
					sprintf(
						'No certificate for %s, no credential issued for user %d.',
						$this->describe_entity( $context ),
						$context->learner->ID
					)
				);

				return;
			}

			// Only a certificate built in the drag and drop builder can be rendered from a credential.
			if ( ! $this->resolver->resolve( $certificate )->equals( Engine::V3() ) ) {
				$this->logger->info(
					sprintf(
						'The certificate for %s is not a v3 certificate, no credential issued for user %d.',
						$this->describe_entity( $context ),
						$context->learner->ID
					)
				);

				return;
			}

			$this->issuer->issue( $context, $certificate );
		} catch ( Throwable $e ) {
			$message = $e instanceof Exception ? $e->getMessage() : $e->getMessage();

			if ( $context ) {
				$this->logger->error(
					sprintf(
						'Credential could not be issued for user %d and %s. %s',
						$context->learner->ID,
						$this->describe_entity( $context ),
						$message
					)
				);
			}
		}
	}

	/**
	 * Describes the entity a completion is for, without any title.
	 *
	 * @since 5.3.0
	 *
	 * @param Issuance_Context $context What the credential is issued from.
	 *
	 * @return string
	 */
	private function describe_entity( Issuance_Context $context ): string {
		$description = sprintf( '%s %d', $context->entity_type->getValue(), $context->entity->ID );

		if ( $context->entity_type->equals( Entity_Type::QUIZ() ) ) {
			$description .= sprintf( ', attempt %d', $context->attempt );
		}

		return $description;
	}

	/**
	 * Builds the issuance context from the hook's arguments.
	 *
	 * @since 5.3.0
	 *
	 * @param array<int,mixed> $args What the hook passes, in the order it passes them. Each subclass documents the shape of its own payload.
	 *
	 * @return Issuance_Context|null Null when the arguments are not a completion to issue for.
	 */
	abstract protected function build_context( array $args ): ?Issuance_Context;

	/**
	 * Finds the certificate awarded for the context's entity.
	 *
	 * @since 5.3.0
	 *
	 * @param Issuance_Context $context What the credential is issued from.
	 *
	 * @return Certificate|null Null when the entity awards none.
	 */
	abstract protected function find_certificate( Issuance_Context $context ): ?Certificate;
}
