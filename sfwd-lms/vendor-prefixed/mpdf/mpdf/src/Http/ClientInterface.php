<?php

namespace StellarWP\Learndash\Mpdf\Http;

use StellarWP\Learndash\Psr\Http\Message\RequestInterface;

interface ClientInterface
{

	public function sendRequest(RequestInterface $request);

}
