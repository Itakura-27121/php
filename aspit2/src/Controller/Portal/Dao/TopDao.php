<?php
/**
 * Aspit
 */
declare(strict_types=1);

namespace App\Controller\Portal\Dao;

//App\Common
use App\Common\Dao\BaseAspitDao;
use App\Common\Exception\AspitException;
use App\Common\Item\AspitItem;

/**
 * トップ画面のDAOクラス。
 *
 * 暫定版。
 *
 * @category DataAccessObject
 */
class TopDao extends BaseAspitDao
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
     * 現在用の[M_ﾒﾆｭｰ定義]リスト取得処理
     *
     * @return array [M_ﾒﾆｭｰ定義]リスト
     * @throws AspitException DBエラー発生時
     */
    public function selectCurrentLinkDataList(): array
    {
        return $this->selectLinkDataList(51);
    }

    /**
     * テスト用の[M_ﾒﾆｭｰ定義]リスト取得処理
     *
     * @return array [M_ﾒﾆｭｰ定義]リスト
     * @throws AspitException DBエラー発生時
     */
    public function selectTestLinkDataList(): array
    {
        return $this->selectLinkDataList(52);
    }

    /**
     * [M_ﾒﾆｭｰ定義]リスト取得処理
     *
     * @param int $subMenuId サブメニューID
     * @return array [M_ﾒﾆｭｰ定義]リスト
     * @throws AspitException DBエラー発生時
     */
    private function selectLinkDataList(int $subMenuId): array
    {
        //SQL構築
        $sql = <<<SQL
SELECT
 [ﾀｲﾄﾙ]
,[LinkURL]
 FROM [M_ﾒﾆｭｰ定義] WITH(NOLOCK)
 WHERE [GPID] = :userType
 AND [ﾒﾆｭｰID] = 660
 AND [ｻﾌﾞﾒﾆｭｰID] = :subMenuId
 ORDER BY
 [表示順位]
SQL;
        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindIntValue('subMenuId', $subMenuId);
        $stmt->bindIntValue('userType', $this->getAspitSession()->workUserType());
        //複数項目取得
        $data = $stmt->selectArrayData();
        $stmt = NULL;
        return $data;
    }
}
