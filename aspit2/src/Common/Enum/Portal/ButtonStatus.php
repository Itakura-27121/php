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
final class ButtonStatus
{
	/** ボタン表示無し */
	const BUTTON_NONE = 100;
	/** 次データあり */
	const BUTTON_NEXT = 200;
	/** 前データあり */
	const BUTTON_BACK = 300;
	/** 前データ＆次データあり */
	const BUTTON_BOTH = 400;


	/**
	 * 「値 => テキスト」の一覧の返却。
	 *
	 * ボタン表示ステータス
	 *
	 * @return array 「値 => テキスト」の一覧。
	 */
	public static function getList(): array
	{
		return [
				self::BUTTON_NONE  => 100,
				self::BUTTON_NEXT => 200,
				self::BUTTON_BACK  => 300,
				self::BUTTON_BOTH  => 400,
		];
	}

	//getValueList()とgetTextList()を追加
	use BaseEnumTrait;
}

