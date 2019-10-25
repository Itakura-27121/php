<?php
/**
 * Aspit
 */
declare(strict_types=1);

namespace App\Common\Dao\Food;

//インポート
use App\Common\Exception\AspitDatabaseException;
use App\Common\Item\AspitItem;

/**
 * [M_店舗]のDAOクラス。
 *
 * @category DataAccessObject
 * @version  Rev 19.8.9   No.18_015 軽減税率対応(s-57) 新規作成 by 吉村
 */
class MTenpoDao extends BaseAspitFoodDao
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
     * [M_店舗]存在チェック処理。
     *
     * @param string $kigyoCode 企業CD
     * @param string $tenpoCode 店舗CD
     * @return bool レコード有無
     * @throws AspitDatabaseException DBエラー発生時
     */
    public function selectExistData(string $kigyoCode, string $tenpoCode): bool
    {
        $sql = 'SELECT * FROM [M_店舗] WITH(NOLOCK) WHERE [企業CD] = :kigyoCode AND [店舗CD] = :tenpoCode';
        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindIntValue('kigyoCode', $kigyoCode);
        $stmt->bindIntValue('tenpoCode', $tenpoCode);
        //存在チェック
        return $stmt->selectExistData();
    }
}
