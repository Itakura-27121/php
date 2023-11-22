<?php
/**
 * Aspit
 */
declare(strict_types=1);

namespace App\Controller\Food\Safety\Dao;

//インポート
use App\Common\Dao\Food\BaseAspitFoodDao;
use App\Common\Exception\AspitDatabaseException;
use App\Common\Exception\AspitDatabaseUnexpectedException;
use App\Common\Exception\AspitNoRecordException;
use App\Common\Item\AspitItem;


/**
 * 「入力不備一覧（商品情報登録）」画面のDAOクラス。
 *
 * @category DataAccessObject
 * @version  Rev 23.9.19  V2A9-98 食の安心情報サービス　リニューアル（s-1162） 新規作成 by 川村
 * @version  Rev 23.9.19  V2A9-98 食の安心情報サービス　リニューアル（s-1162） 新規作成 by 吉村
 */
class Fmf022Dao extends BaseAspitFoodDao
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

    //region indexでの利用を想定したメソッド群

    /**
     * エラー警告区分取得処理。
     *
     * @param string $createDateTime [WM_FDB商品情報登録ｴﾗｰ].[作成日時]
     * @return int エラー警告区分
     * @throws AspitDatabaseException DBエラー発生時
     */
    public function selectErrorKubun(string $createDateTime): int
    {
        //SQL構築
        $sql = <<<SQL
SELECT
 CASE
 WHEN EXISTS (SELECT * FROM [WM_FDB商品情報登録ｴﾗｰ] WITH(NOLOCK) WHERE [作成日時] = :createDateTime_1 AND [AspitID] = :aspitId_1 AND [警告ﾌﾗｸﾞ] = 0)
 THEN 0
 WHEN EXISTS (SELECT * FROM [WM_FDB商品情報登録ｴﾗｰ] WITH(NOLOCK) WHERE [作成日時] = :createDateTime_2 AND [AspitID] = :aspitId_2 AND [警告ﾌﾗｸﾞ] = 1)
 THEN 1
 ELSE 2
 END AS エラー警告区分
SQL;
        $aspitId = $this->getAspitSession()->aspitId();
        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindStrValue('createDateTime_1', $createDateTime);
        $stmt->bindStrValue('createDateTime_2', $createDateTime);
        $stmt->bindStrValue('aspitId_1', $aspitId);
        $stmt->bindStrValue('aspitId_2', $aspitId);

        try {
            //数値型単一項目取得
            return $stmt->selectCaluculateFirst();
        } catch (AspitNoRecordException $e) {
            throw new AspitDatabaseUnexpectedException();
        }
    }

    /**
     * 入力不備データリスト取得処理。
     *
     * @param string $createDateTime [WM_FDB商品情報登録ｴﾗｰ].[作成日時]
     * @param int    $errorKubun     エラー警告区分
     * @return array 入力不備データリスト
     * @throws AspitDatabaseException DBエラー発生時
     */
    public function selectErrorDataList(string $createDateTime, int $errorKubun): array
    {
        if ($errorKubun === 0 || $errorKubun === 1) {
            //SQL構築
            $sql = <<<SQL
SELECT DISTINCT
 エラー.[マスタ区分]
,CASE エラー.[マスタ区分]
 WHEN 0 THEN '商品情報'
 WHEN 1 THEN 'ITF情報'
 WHEN 2 THEN '内訳情報'
 WHEN 3 THEN '画像情報'
 END AS マスタ区分名
,エラー.[項目名]
,エラー.[SubKey]
,エラー.[エラー内容]
,[M_FDBﾏｽﾀ項目名管理].[項目連番]
,[M_FDBﾏｽﾀ項目名管理].[ｶﾃｺﾞﾘｰCD]
,[M_FDBﾏｽﾀ項目名管理].[表示順]
,ISNULL([M_FDBﾏｽﾀｶﾃｺﾞﾘｰ管理].[ｶﾃｺﾞﾘｰ名称], '') AS カテゴリー名称
 FROM [WM_FDB商品情報登録ｴﾗｰ] AS エラー WITH(NOLOCK)
 LEFT JOIN [M_FDBﾏｽﾀ項目名管理] WITH(NOLOCK)
 ON [M_FDBﾏｽﾀ項目名管理].[ﾏｽﾀ識別CD] = エラー.[マスタ区分]
 AND [M_FDBﾏｽﾀ項目名管理].[項目名] = エラー.[項目名]
 LEFT JOIN [M_FDBﾏｽﾀｶﾃｺﾞﾘｰ管理] WITH(NOLOCK)
 ON [M_FDBﾏｽﾀｶﾃｺﾞﾘｰ管理].[ﾏｽﾀ識別CD] = [M_FDBﾏｽﾀ項目名管理].[ﾏｽﾀ識別CD]
 AND [M_FDBﾏｽﾀｶﾃｺﾞﾘｰ管理].[ｶﾃｺﾞﾘｰCD] = [M_FDBﾏｽﾀ項目名管理].[ｶﾃｺﾞﾘｰCD]
 WHERE エラー.[作成日時] = :createDateTime
 AND エラー.[AspitID] = :aspitId
 AND エラー.[警告ﾌﾗｸﾞ] = :errorKubun
 ORDER BY
 [M_FDBﾏｽﾀ項目名管理].[ｶﾃｺﾞﾘｰCD]
,[M_FDBﾏｽﾀ項目名管理].[表示順]
SQL;
            $aspitId = $this->getAspitSession()->aspitId();
            //プリペアドステートメント
            $stmt = $this->prepare($sql);
            $stmt->bindStrValue('createDateTime', $createDateTime);
            $stmt->bindStrValue('aspitId', $aspitId);
            $stmt->bindIntValue('errorKubun', $errorKubun);
            //複数項目取得
            return $stmt->selectArrayData();
        } else {
            return [];
        }
    }
    //endregion
}
