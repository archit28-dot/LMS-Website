<?php
/**
 * Certificate template reader.
 *
 * @since 5.3.0
 *
 * @package LearnDash\Core
 */

namespace LearnDash\Core\Modules\Certificates\V3\Credentials;

use LearnDash\Core\Models\Certificate;
use LearnDash\Core\Modules\Certificates\V3\Template\DTO\Document;
use LearnDash\Core\Modules\Certificates\V3\Template\Storage\Template_Exception;

/**
 * Reads the v3 template document of a certificate.
 *
 * @since 5.3.0
 */
final class Template_Reader {
	/**
	 * Returns the template document saved to a certificate, or the default document when it has no v3 template.
	 *
	 * @since 5.3.0
	 *
	 * @param Certificate $certificate Certificate.
	 *
	 * @throws Template_Exception If the document is stored at a schema version this version cannot read.
	 *
	 * @return Document
	 */
	public function read( Certificate $certificate ): Document {
		return $certificate->get_template() ?? Document::create();
	}
}
