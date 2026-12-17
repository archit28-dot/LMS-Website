<?php

namespace StellarWP\Learndash\Mpdf\Container;

interface ContainerInterface
{

	public function get($id);

	public function has($id);

}
