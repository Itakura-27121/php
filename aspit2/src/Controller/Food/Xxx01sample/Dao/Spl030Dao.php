<?php
/**
 * Aspit
 */
declare(strict_types=1);

namespace App\Controller\Food\Xxx01sample\Dao;

//インポート
use App\Common\Dao\Food\BaseAspitFoodDao;
use App\Common\Exception\AspitDatabaseException;
use App\Common\Item\AspitItem;


/**
 * 「ソース更新用画面」画面のDAOクラス。
 *
 * @category DataAccessObject
 * @version  Rev 19.10.16 No.YY_nnn Git導入 新規作成 by 吉村
 */
class Spl030Dao extends BaseAspitFoodDao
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

    //region loadHistoryLayerメソッドでの利用を想定したサンプルメソッド

    /**
     * [Z_バッチ起動サービス管理] のリスト取得処理。
     *
     * @param int $limitCount 抽出件数
     * @return array [Z_バッチ起動サービス管理]の２次元配列
     * @throws AspitDatabaseException DBエラー発生時
     */
    public function selectHistory(int $limitCount): array
    {
        //SQL構築
        $sql = <<<SQL
SELECT TOP 15
 [処理ID]
,[実行日時]
,[ステータス]
,[ProgramID]
,[コマンド]
,[更新日時]
,CASE WHEN [ステータス] IN (8, 9) THEN 999 ELSE [バッチ処理進捗率] END AS バッチ処理進捗率
 FROM [Z_バッチ起動サービス管理] WITH(NOLOCK)
 WHERE [ProgramID] = 'spl030'
 ORDER BY [実行日時] DESC
SQL;
        $sql = str_replace('TOP 15', "TOP {$limitCount}", $sql);

        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        //複数項目取得
        return $stmt->selectArrayData();
    }

    //endregion
}
