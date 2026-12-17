<?php
/**
 * Credential unavailable exception.
 *
 * @since 5.3.0
 *
 * @package LearnDash\Core
 */

namespace LearnDash\Core\Modules\Certificates\V3\Credentials;

/**
 * Thrown when a credential cannot be checked: its row or its template snapshot cannot be read, or the snapshot is missing.
 *
 * @since 5.3.0
 */
final class Credential_Unavailable_Exception extends Credential_Exception {
}
