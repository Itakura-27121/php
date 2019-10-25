<?php
/**
 * Aspit
 */
declare(strict_types=1);

namespace App\Common\Enum\Portal;


use App\Common\Enum\BaseEnumTrait;

/**
 *
 * @category Enum
 */
final class FileExtentionsImageType
{
	/** JPG */
	const JPG = 0;
	/** GIF */
	const GIF = 1;
	/** BMP */
	const BMP = 2;
	/** BMP */
	const PNG = 3;

	/** PDF */
	const PDF = 0;


	/**
	 * 「値 => テキスト」の一覧の返却。
	 *
	 * 画像形式の取得
	 *
	 * @return array 「値 => テキスト」の一覧。
	 */
	public static function getList(): array
	{
		return [
				self::JPG  => 'JPG',
				self::GIF => 'GIF',
				self::BMP  => 'BMP',
				self::PNG  => 'PNG',
		];
	}

	//getValueList()とgetTextList()を追加
	use BaseEnumTrait;
}
