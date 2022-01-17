<?php

namespace App\Common\Dao;

use App\Common\Exception\AspitDatabaseException;
use App\Common\Item\AspitItem;

/**
 * [WZ_KEY_VALUE]のDAOクラス。
 *
 * @category DataAccessObject
 * @version  Rev 22.1.14  No.266 ASPIT食の安心・FC・その他機能のマルチブラウザ対応（優先度：低）（s-1138） by 吉村
 */
class WZKeyValueDao extends BaseAspitDao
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
     * [WZ_KEY_VALUE]レコード取得処理
     *
     * @param string $createDateTime [作成日時]
     * @return array 検索結果
     * @throws AspitDatabaseException DBエラー発生時
     */
    public function selectKeyValue(string $createDateTime): array
    {
        //SQL構築
        $sql = <<<SQL
SELECT [Key],[Value] FROM [WZ_KEY_VALUE] WITH(NOLOCK)
 WHERE [作成日時] = :createDateTime
 AND [AspitID] = :aspitId
 ORDER BY [Key]
SQL;
        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindStrValue('createDateTime', $createDateTime);
        $stmt->bindStrValue('aspitId', $this->getAspitID());
        //複数項目取得
        return $stmt->selectKeyValueData();
    }

}
