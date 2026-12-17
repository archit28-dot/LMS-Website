<?php
/**
 * Certificate asset exception.
 *
 * @since 5.3.0
 *
 * @package LearnDash\Core
 */

namespace LearnDash\Core\Modules\Certificates\V3\Assets;

use RuntimeException;

/**
 * Thrown when the record of the assets a template or a snapshot uses cannot be written, deleted or read.
 *
 * @since 5.3.0
 */
final class Asset_Exception extends RuntimeException {
}
