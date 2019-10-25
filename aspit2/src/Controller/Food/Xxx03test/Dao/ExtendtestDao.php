<?php
/**
 * Aspit
 */
declare(strict_types=1);

namespace App\Controller\Food\Xxx03test\Dao;

//App\Common
use App\Common\Dao\Food\BaseAspitFoodDao;
use App\Common\Enum\ConnectionNo;
use App\Common\Exception\AspitException;
use App\Common\Item\AspitItem;

/**
 * 「国分機能用接続の実験用」画面のDAOクラス。
 *
 * @category DataAccessObject
 * @version  Rev 17.7.20  No.17_034 PHP共通処理 新規作成 by 吉村
 */
class ExtendtestDao extends BaseAspitFoodDao
{
    /**
     * コンストラクタ。
     *
     * @param AspitItem $info Aspit基盤情報。
     */
    public function __construct(AspitItem $info)
    {
        //国分機能用接続を使用
        parent::__construct($info, ConnectionNo::EXTEND);
    }

    /**
     * リスト取得処理
     *
     * @return array
     * @throws AspitException DBエラー発生時
     */
    public function selectList(): array
    {
        //SQL構築(表示用リスト取得)
        $sql = <<<SQL
SELECT
 [仕入先CD]
,[会計単位]
,[会計単位名]
,[予備エリア１]
,[ﾕｰｻﾞID]
,[更新日付]
 FROM [UM_K会計単位マスタ] WITH(NOLOCK)
 WHERE [仕入先CD] = :shiiresakiCode
 ORDER BY [会計単位]
SQL;
        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindIntValue('shiiresakiCode', 10102905);
        //複数項目取得
        $rows = $stmt->selectArrayData();
        $stmt = NULL;
        return $rows;
    }
}
