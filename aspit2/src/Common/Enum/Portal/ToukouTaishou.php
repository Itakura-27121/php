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
	const ZENRIYOUSYA = '1';
	/** 利用区分選択投稿 */
	const RIYOUKUBUN = '2';
	/** 企業選択投稿 */
	const KIGYOU = '3';
	/** メニュー選択投稿 */
	const MENU = '4';
	/** ユーザ選択投稿 */
	const USER = '5';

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
				self::ZENRIYOUSYA  => '全ての投稿対象',
				self::RIYOUKUBUN => '利用区分選択',
				self::KIGYOU  => '企業選択',
				self::MENU  => 'メニュー選択',
				self::USER    => 'ユーザ選択'
		];
	}

	//getValueList()とgetTextList()を追加
	use BaseEnumTrait;
}
