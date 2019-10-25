<?php
/**
 * Aspit
 */
declare(strict_types=1);

namespace App\Common\Enum\Portal;

use App\Common\Enum\BaseEnumTrait;

/**
 * 表示件数について、よくあるパターンにおける値の一覧を取得するためのクラス。
 * このクラスの定数以外の値の設定を防止する機能は実装していない。
 *
 * @category Enum
 */
final class HyoujiKensuList3
{
	/**
	 * 「値 => テキスト」の一覧の返却。
	 *
	 * プルダウンリストなどでHelperに渡す目的で使用可能。
	 *
	 * @return array 「値 => テキスト」の一覧。
	 */
	public static function getList(): array
	{
		return [
			'5'  => '5件',
			'10'  => '10件',
			'15'  => '15件',
			'20'  => '20件',
			'25'  => '25件',
			'50'  => '50件',
			'100'  => '100件',
			'0'  => '全件'
		];
	}

	//getValueList()とgetTextList()を追加
	use BaseEnumTrait;
}
