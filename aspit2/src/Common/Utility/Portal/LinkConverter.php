<?php

namespace App\Common\Utility\Portal;

use App\Common\Utility\AspitPath;

class LinkConverter {
	
	public static function convertAspUrl($url){
		return str_replace ( [ 
				'../../',
				'../' 
		], [ 
				'/' . AspitPath::getBasePathOfAsp () . '/',
				'/' . AspitPath::getBasePathOfAsp () . '/food/' 
		], $url );
	}
	
	public static function convertAspAppUrl($url){
		return str_replace ( [ 
				'../../',
				'../' 
		], [ 
				'/',
				'/' . AspitPath::getBasePathOfAsp () . '/' 
		], $url );
	}
	
	
	public static function convertParamUrl($url ,$param){
		$url = LinkConverter::convertAspUrl($url);
		return $url.(strpos($url, '?') !== false ? '&':'?' ).$param;
	}
}

