<?php
/**
 * Aspit
 */
declare(strict_types=1);

namespace App\Common\Dao\Food\Shiire;

//インポート
use App\Common\Dao\Food\BaseAspitFoodDao;
use App\Common\Enum\Food\CodeMethod;
use App\Common\Enum\RecompileOption;
use App\Common\Exception\AspitDatabaseException;
use App\Common\Exception\AspitDatabaseUnexpectedException;
use App\Common\Exception\AspitNoRecordException;
use App\Common\Exception\AspitRecordLimitOverException;
use App\Common\Item\AspitItem;
use App\Common\Utility\DateTimeUtility;
use DateTimeImmutable;

/**
 * 発注系機能共通用のDAOクラス。
 *
 * 主にASPのvbs_order_cpt.aspからI/Fを変更して移植。
 *
 * @category DataAccessObject
 * @version  Rev 21.1.22  No.181 在庫締と在庫操作のタイミング重複時の不正データ生成回避対応（s-1078） by 吉村
 */
class ShiireDao extends BaseAspitFoodDao
{

    //region 内部ロジック用のフィールド
    /** @var string 企業CD */
    private $kigyoCode;
    //endregion

    /**
     * コンストラクタ。
     *
     * @param AspitItem $info Aspit基盤情報。
     */
    public function __construct(AspitItem $info)
    {
        parent::__construct($info);
        $this->kigyoCode = $this->getAspitSession()->workComCode();
    }


    //region 在庫締処理状況の取得
    /**
     * 在庫締処理状況の取得処理。
     *
     * @return array 最新の在庫締状況データ
     *               [
     *               '企業CD'     => '[M_企業].[企業CD]',
     *               '締年月'     => '[G_在庫締管理F].[締年月]',
     *               '処理ｽﾃｰﾀｽ'  => '[G_在庫締管理F].[処理ｽﾃｰﾀｽ]',
     *               ]
     * @throws AspitNoRecordException 取得データなしの場合
     * @throws AspitDatabaseException DBエラー発生時
     */
    public function selectZaikoShimeJyokyo(): array
    {
        //SQL構築
        $sql = <<<SQL
SELECT [企業CD]
     , [締年月]
     , [処理ｽﾃｰﾀｽ]
  FROM [VG_在庫締最新状況] WITH(NOLOCK)
 WHERE [企業CD] = :kigyoCode
SQL;
        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindIntValue('kigyoCode', $this->getAspitSession()->workComCode());
        //１行を[項目名 => 値]形式の１次元配列で読み込む
        return $stmt->selectFirstRow();
    }
    //endregion


}
