<?php
/**
 * Certificate PDF provider.
 *
 * @since 5.3.0
 *
 * @package LearnDash\Core
 */

namespace LearnDash\Core\Modules\Certificates\V3\Pdf;

use LearnDash\Core\Modules\Certificates\V3\Pdf\Mpdf\Painters\Background;
use LearnDash\Core\Modules\Certificates\V3\Pdf\Mpdf\Painters\Divider;
use LearnDash\Core\Modules\Certificates\V3\Pdf\Mpdf\Painters\Image;
use LearnDash\Core\Modules\Certificates\V3\Pdf\Mpdf\Painters\QR;
use LearnDash\Core\Modules\Certificates\V3\Pdf\Mpdf\Painters\Text;
use LearnDash\Core\Modules\Certificates\V3\Template\DTO\Elements\Divider as Divider_Element;
use LearnDash\Core\Modules\Certificates\V3\Template\DTO\Elements\Image as Image_Element;
use LearnDash\Core\Modules\Certificates\V3\Template\DTO\Elements\QR as QR_Element;
use LearnDash\Core\Modules\Certificates\V3\Template\DTO\Elements\Text as Text_Element;
use LearnDash\Core\Modules\Certificates\V3\Tokens\Contracts\Token_Values;
use LearnDash\Core\Modules\Certificates\V3\Tokens\Sample_Values;
use StellarWP\Learndash\lucatume\DI52\ServiceProvider;

/**
 * Provider for the v3 certificate PDF renderer.
 *
 * Switching the engine that draws the PDF is a change to the renderer bound here.
 *
 * @since 5.3.0
 */
final class Provider extends ServiceProvider {
	/**
	 * Registers the renderer.
	 *
	 * @since 5.3.0
	 *
	 * @return void
	 */
	public function register(): void {
		$this->container->singleton( Background::class );
		$this->container->singleton( Divider::class );
		$this->container->singleton( Image::class );
		$this->container->singleton( Text::class );
		$this->container->singleton( QR::class );
		$this->container->singleton( Mpdf\Font_Registry::class );
		$this->container->singleton( Mpdf\Line_Breaks::class );

		$this->container
			->when( Mpdf\Renderer::class )
			->needs( '$painters' )
			->give(
				function (): array {
					return [
						Divider_Element::class => $this->container->get( Divider::class ),
						Image_Element::class   => $this->container->get( Image::class ),
						Text_Element::class    => $this->container->get( Text::class ),
						QR_Element::class      => $this->container->get( QR::class ),
					];
				}
			);

		$this->container->singleton( Contracts\Renderer::class, Mpdf\Renderer::class );

		// The test PDF is filled with the samples, never a learner's values.
		$this->container->when( Preview_Renderer::class )->needs( Token_Values::class )->give( Sample_Values::class );
	}
}
