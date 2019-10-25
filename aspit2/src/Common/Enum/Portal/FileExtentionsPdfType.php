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
final class FileExtentionsPdfType
{

	/** PDF */
	const PDF = 0;

	/**
	 * 「値 => テキスト」の一覧の返却。
	 *
	 * PDF形式の取得
	 *
	 * @return array 「値 => テキスト」の一覧。
	 */
	public static function getList(): array
	{
		return [
				self::PDF  => 'PDF',
		];
	}

	//getValueList()とgetTextList()を追加
	use BaseEnumTrait;
}
