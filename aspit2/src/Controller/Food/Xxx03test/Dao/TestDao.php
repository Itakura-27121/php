<?php
/**
 * Aspit
 */
declare(strict_types=1);

namespace App\Controller\Food\Xxx03test\Dao;

//インポート
use App\Common\Dao\Food\BaseAspitFoodDao;
use App\Common\Exception\AspitException;
use App\Common\Item\AspitItem;

/**
 * テスト画面用のDAOクラス。
 *
 * @category DataAccessObject
 * @version  Rev 18.11.12 新規作成 by 吉村
 */
class TestDao extends BaseAspitFoodDao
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
     * [M_メニュー定義].[LinkURL]のリスト取得。
     *
     * @return array
     * @throws AspitException DBエラー発生時。
     */
    public function selectMenuLinkUrlList(): array
    {
        //SQL
        $sql = "SELECT DISTINCT LinkURL FROM M_ﾒﾆｭｰ定義 WHERE LinkURL > ''";
        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        //１項目の全行取得
        return $stmt->selectFirstCol();
    }
}
