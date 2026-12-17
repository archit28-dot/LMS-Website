<?php

namespace StellarWP\Learndash\Mpdf\PsrLogAwareTrait;

use StellarWP\Learndash\Psr\Log\LoggerInterface;

trait PsrLogAwareTrait 
{

	/**
	 * @var \StellarWP\Learndash\Psr\Log\LoggerInterface
	 */
	protected $logger;

	public function setLogger(LoggerInterface $logger)
	{
		$this->logger = $logger;
	}
	
}
