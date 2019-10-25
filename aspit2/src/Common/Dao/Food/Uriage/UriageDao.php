<?php
/**
 * Aspit
 */
declare(strict_types=1);

namespace App\Common\Dao\Food\Uriage;

//インポート
use App\Common\Dao\Food\BaseAspitFoodDao;
use App\Common\Exception\AspitDatabaseException;
use App\Common\Item\AspitItem;

/**
 * 売上系機能共通用のDAOクラス。
 *
 * @category DataAccessObject
 * @version  Rev 17.7.20  No.17_034 PHP共通処理 新規作成 by 吉村
 * @version  Rev 18.7.30  No.18_033  日別メニュー別、時間帯別売上一覧の帳票(s-760) 「M_売上基本」存在チェック処理を追加 by 吉村
 */
class UriageDao extends BaseAspitFoodDao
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
     * [M_売上基本]存在チェック処理。
     *
     * @param  string $kigyoCode 企業CD
     * @return bool 存在する場合、true
     * @throws AspitDatabaseException DBエラー発生時。
     */
    public function selectExistUriageBaseMaster(string $kigyoCode): bool
    {
        //SQL構築
        $sql = 'SELECT * FROM [M_売上基本] WHERE [企業CD] =:kigyoCode';
        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindIntValue('kigyoCode', $kigyoCode);
        //存在チェック
        return $stmt->selectExistData();
    }
}
