<?php
/**
 * Aspit
 */
declare(strict_types=1);

namespace App\Common\Utility\Portal;

// PHP
use \Datetime;

/**
 * ポータル部分のトレイト
 *
 * @category Utility
 */
trait PortalUtilTrait
{

	/**
	 * フォーマットに基づいた日付の返却
	 *
	 * @param string $date  日付
	 * @param string $format 日付のフォーマット形式
	 * @return string フォーマット後の日付文字列。
	 */
	public function dateFormat(string $date, string $format): string
	{
		if(empty($format)){
			$format = 'Y/m/d';
		}
		$day = new DateTime($date);
		return $day->format($format);
	}
}
