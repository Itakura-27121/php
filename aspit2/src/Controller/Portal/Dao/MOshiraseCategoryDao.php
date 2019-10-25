<?php
/**
 * Aspit
 */
declare(strict_types=1);

namespace App\Controller\Portal\Dao;

//App\Common
use App\Common\Dao\BaseAspitDao;
use App\Common\Exception\AspitException;
use App\Common\Exception\AspitNoRecordException;
use App\Common\Item\AspitItem;

/**
 * 「M_お知らせｶﾃｺﾞﾘマスタ」用のDAOクラス。
 *
 * @category DataAccessObject
 * @version  Rev 17.7.20  No.17_034 PHP共通処理 新規作成 by 山口
 */
class MOshiraseCategoryDao extends BaseAspitDao
{
	/**
	 * コンストラクタ。
	 *
	 * @param AspitItem $info Aspit基盤情報。
	 */
	public function __construct(AspitItem $info)
	{
		parent::__construct($info);
	}

	/**
	 * リスト取得処理
	 *
	 * @return array
	 * @throws AspitException DBエラー発生時
	 */
	public function afGetCategoryData(): array
	{
		//SQL構築(表示用リスト取得)
		$sql = '';
		$sql .= 'SELECT';
		$sql .= ' [ｶﾃｺﾞﾘCD]';
		$sql .= ',[ｶﾃｺﾞﾘ名称]';
		$sql .= ' FROM [M_お知らせｶﾃｺﾞﾘ]';
		$sql .= ' ORDER BY [ｶﾃｺﾞﾘCD]';
		//プリペアドステートメント
		$stmt = $this->prepare($sql);
		//複数項目取得
		$rows = $stmt->selectArrayData();
		$stmt = NULL;
		return $rows;
	}
}
