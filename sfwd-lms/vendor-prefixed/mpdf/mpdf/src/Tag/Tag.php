<?php

namespace StellarWP\Learndash\Mpdf\Tag;

use StellarWP\Learndash\Mpdf\Strict;

use StellarWP\Learndash\Mpdf\Cache;
use StellarWP\Learndash\Mpdf\Color\ColorConverter;
use StellarWP\Learndash\Mpdf\CssManager;
use StellarWP\Learndash\Mpdf\Form;
use StellarWP\Learndash\Mpdf\Image\ImageProcessor;
use StellarWP\Learndash\Mpdf\Language\LanguageToFontInterface;
use StellarWP\Learndash\Mpdf\Mpdf;
use StellarWP\Learndash\Mpdf\Otl;
use StellarWP\Learndash\Mpdf\SizeConverter;
use StellarWP\Learndash\Mpdf\TableOfContents;

abstract class Tag
{

	use Strict;

	/**
	 * @var \StellarWP\Learndash\Mpdf\Mpdf
	 */
	protected $mpdf;

	/**
	 * @var \StellarWP\Learndash\Mpdf\Cache
	 */
	protected $cache;

	/**
	 * @var \StellarWP\Learndash\Mpdf\CssManager
	 */
	protected $cssManager;

	/**
	 * @var \StellarWP\Learndash\Mpdf\Form
	 */
	protected $form;

	/**
	 * @var \StellarWP\Learndash\Mpdf\Otl
	 */
	protected $otl;

	/**
	 * @var \StellarWP\Learndash\Mpdf\TableOfContents
	 */
	protected $tableOfContents;

	/**
	 * @var \StellarWP\Learndash\Mpdf\SizeConverter
	 */
	protected $sizeConverter;

	/**
	 * @var \StellarWP\Learndash\Mpdf\Color\ColorConverter
	 */
	protected $colorConverter;

	/**
	 * @var \StellarWP\Learndash\Mpdf\Image\ImageProcessor
	 */
	protected $imageProcessor;

	/**
	 * @var \StellarWP\Learndash\Mpdf\Language\LanguageToFontInterface
	 */
	protected $languageToFont;

	const ALIGN = [
		'left' => 'L',
		'center' => 'C',
		'right' => 'R',
		'top' => 'T',
		'text-top' => 'TT',
		'middle' => 'M',
		'baseline' => 'BS',
		'bottom' => 'B',
		'text-bottom' => 'TB',
		'justify' => 'J'
	];

	public function __construct(
		Mpdf $mpdf,
		Cache $cache,
		CssManager $cssManager,
		Form $form,
		Otl $otl,
		TableOfContents $tableOfContents,
		SizeConverter $sizeConverter,
		ColorConverter $colorConverter,
		ImageProcessor $imageProcessor,
		LanguageToFontInterface $languageToFont
	) {

		$this->mpdf = $mpdf;
		$this->cache = $cache;
		$this->cssManager = $cssManager;
		$this->form = $form;
		$this->otl = $otl;
		$this->tableOfContents = $tableOfContents;
		$this->sizeConverter = $sizeConverter;
		$this->colorConverter = $colorConverter;
		$this->imageProcessor = $imageProcessor;
		$this->languageToFont = $languageToFont;
	}

	public function getTagName()
	{
		$tag = get_class($this);
		return strtoupper(str_replace('StellarWP\Learndash\Mpdf\Tag\\', '', $tag));
	}

	protected function getAlign($property)
	{
		$property = strtolower($property);
		return array_key_exists($property, self::ALIGN) ? self::ALIGN[$property] : '';
	}

	abstract public function open($attr, &$ahtml, &$ihtml);

	abstract public function close(&$ahtml, &$ihtml);

}
