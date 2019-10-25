<?php
/**
 * Aspit
 */
declare(strict_types=1);

namespace App\Common\Utility\Portal;

use App\Common\Utility\AspitPath;
//インポート

/**
 * ポータル側のファイルアップロードクラス
 *
 * @category Utility
 * @version  Rev 17.7.20  PHP共通処理 新規作成 by 山口
 */
class FileUploadUtil
{
	/** 端数処理方法・切捨て */
	public const HASU_SHORI_METHOD_FLOOR = 0;
	/** 端数処理方法・四捨五入 */
	public const HASU_SHORI_METHOD_ROUND = 1;
	/** 端数処理方法・切上げ */
	public const HASU_SHORI_METHOD_CEILING = 2;

	/**
	 * ディレクトリ容量を計算する
	 *
	 * @param string $value 計算対象数値
	 * @param int   $digit  端数桁数（0:1の位まで有効、1:小数第1位まで有効、2:小数第2位まで有効…、-1:10の位まで有効、-2:100の位まで有効…）
	 * @param int   $method 端数処理方法（0(Floor):切捨て、1(Round):四捨五入、2(Ceiling): 切上げ）
	 * @return string
	 */
	public static function uploadDirCapacity(string $programId, $comCd): string
	{
		// 企業CD取得
		$baseDir = AspitPath::getPathOfFileServerUpload();
		$dir = $baseDir. '\\'. $programId. '\\'. $comCd;

		$handle = opendir($dir);
		$dirCapacity = "";
		$bytes = "";
		if($handle = opendir($dir)) {
			while ($file = readdir($handle)) {
				if ($file != '..' && $file != '.' && !is_dir($dir.'\\'.$file)) {
					$bytes += filesize($dir.'\\'.$file);
				} else if (is_dir($dir.'\\'.$file) && $file != '..' && $file != '.') {
					$bytes += self::uploadDirCapacity($dir.'\\'.$file, $comCd);
				}
			}
			$dirCapacity = number_format($bytes / 1048576, 3);
		}
		return $dirCapacity;
	}

}
