<?php
/**
 * Aspit
 */
declare(strict_types=1);

namespace App\Controller\Portal\Dao\Logon;

//App\Common
use App\Common\Dao\BaseAspitDao;

/**
 * ASPITからのお知らせ用のDAOクラス。
 *
 * @category DataAccessObject
 * @version  Rev 17.7.20  No.17_034 PHP共通処理 新規作成 by 山口
 */
class LogonDao extends BaseAspitDao
{
	/**
	 * 現在のユーザーが管理者かどうかを判定する
	 *
	 * @return bool
	 */
	public function afIsAdmin(): bool {
		$strSQL = <<< SQL
			SELECT ﾕｰｻﾞID from M_ユーザ
			 Where 企業CD = :ComCD
			   AND ﾕｰｻﾞID = :LogonID
			   AND 利用者区分 = 1
SQL;
		$stmt = $this->prepare($strSQL);

		$stmt->bindStrValue('ComCD', $this->getAspitSession()->logonComCode());
		$stmt->bindStrValue('LogonID', $this->getAspitSession()->logonUserId());

		return $stmt->selectExistData();
	}
	
	/**
	 * サポートしているOSを返す
	 * @param int $kubun 0 => Pc, 1=>ios, 2=>android
	 * @return array
	 */
	public function getSupportOs($kubun):array {
		$sql = <<< SQL
			SELECT
			  [OS判断文字列] as 文字列
			FROM
			  [dbo].[M_Aspit使用可能端末OS] 
			WHERE
			  [端末区分] = :kubun
SQL;
		$stmt = $this->prepare($sql);
		$stmt->bindIntValue(':kubun', $kubun);
		return $stmt->selectArrayData();
	}
	
	/**
	 * サポートしているブラウザを返す
	 * @param int $kubun 0 => Pc, 1=>ios, 2=>android
	 * @return array
	 */
	public function getSupportBrowser($kubun): array {
		$sql = <<< SQL
			SELECT
			  [ブラウザ判断文字列] as 文字列
			  ,[ブラウザ表示文字列] as 表示文字列
			FROM
			  [dbo].[PO_Aspit動作推奨ﾌﾞﾗｳｻﾞ]
			WHERE
			  [端末区分] = :kubun
SQL;
		$stmt = $this->prepare($sql);
		$stmt->bindIntValue(':kubun', $kubun);
		return $stmt->selectArrayData();
	}
}
