<?php
/**
 * Aspit
 */
declare(strict_types=1);

namespace App\Common\Enum\Portal;
;

use App\Common\Enum\BaseEnumTrait;

/**
 * 投稿対象者について、取りうる値を取得するためのクラス。
 * このクラスの定数以外の値の設定を防止する機能は実装していない。
 *
 * @category Enum
 */
final class ToukouTaishou
{
	/** 全利用者 */
	const OSI_FILE_DIR = "OSI_FILE_DIR";
	/** 利用区分選択投稿 */
	const BBS_FILE_DIR = "BBS_FILE_DIR";

	/**
	 * 「値 => テキスト」の一覧の返却。
	 *
	 * ラジオボタンなどでHelperに渡す目的で使用可能。
	 *
	 * @return array 「値 => テキスト」の一覧。
	 */
	public static function getList(): array
	{
		return [
				self::OSI_FILE_DIR => "C:". DS . 'bootstrap.php'. DS. "osi" . DS. "file",
				self::BBS_FILE_DIR => "C:". DS . "osi\file\\",
		];
	}


	use BaseEnumTrait;
}
