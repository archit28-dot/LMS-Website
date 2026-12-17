<?php

if (!function_exists('learndash_core_dd')) {
	function learndash_core_dd(...$args)
	{
		if (function_exists('dump')) {
			dump(...$args);
		} else {
			var_dump(...$args);
		}
		die;
	}
}
