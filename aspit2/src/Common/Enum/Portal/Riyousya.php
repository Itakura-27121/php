<?php

namespace App\Common\Enum\Portal;
;

use App\Common\Enum\BaseEnumTrait;

/**
 * 利用者について、取りうる値を取得するためのクラス。
 * このクラスの定数以外の値の設定を防止する機能は実装していない。
 *
 * @category Enum
 */
class Riyousya {
	/** 管理者 */
	const ASPIT = '1';
	/** 仕入先 */
	const SHIIRE = '2';
	/** 本部 */
	const HONBU = '3';
	/** 店舗 */
	const TENPO = '4';
	/** SVR */
	const SVR = '5';
	/** メーカー */
	const MAKER = '6';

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
				self::ASPIT  => 'ASPIT管理者',
				self::SHIIRE => '取引先',
				self::HONBU  => '外食企業本部',
				self::TENPO  => '外食企業店舗',
				self::SVR => 'SV',
				self::MAKER  => 'メーカー',
		];
	}

	//getValueList()とgetTextList()を追加
	use BaseEnumTrait;
}

