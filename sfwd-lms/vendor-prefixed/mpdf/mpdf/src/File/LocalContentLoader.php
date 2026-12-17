<?php

namespace StellarWP\Learndash\Mpdf\File;

class LocalContentLoader implements \StellarWP\Learndash\Mpdf\File\LocalContentLoaderInterface
{

	public function load($path)
	{
		return file_get_contents($path);
	}

}
