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
final class HyoujiKensuList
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
				'1' => '1',
				'2' => '2',
				'3' => '3',
				'5' => '5',
				'10'  => '10',
				'20'  => '20',
				'50'  => '50',
				'100' => '100',
				'150' => '150',
				'200' => '200',
		];
	}

	//getValueList()とgetTextList()を追加
	use BaseEnumTrait;
}
