<?php
/**
 * Aspit
 */
declare(strict_types=1);

namespace App\Controller\Food\Api\Dao;

//インポート
use App\Common\Dao\Food\BaseAspitFoodDao;
use App\Common\Dao\ParameterInfoList;
use App\Common\Exception\AspitDatabaseException;
use App\Common\Item\AspitItem;

/**
 * 食の安心用の「JICFSカテゴリ」検索レイヤ表示処理用のDAOクラス。
 *
 * @category DataAccessObject
 * @version  Rev 23.9.11  V2A9-98 食の安心情報サービス　リニューアル（s-1162） by 吉村
 */
class SfJicfsSearchLayerDao extends BaseAspitFoodDao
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
     * パンくずリストのデータ取得処理。
     *
     * @param array $requestData 検索条件
     * @return array パンくずリストのデータ
     * @throws AspitDatabaseException DBエラー発生時
     */
    public function selectBreadcrumbList(array $requestData): array
    {
        $breadcrumbList = [
            'code1' => $requestData['code1'],
            'code2' => $requestData['code2'],
            'code3' => $requestData['code3'],
        ];
        $level = (int)$requestData['level'];

        if ($level > 1) {
            $sql = 'SELECT [大分類名称] FROM [M_FDB_JICFSｺｰﾄﾞ大分類] WITH(NOLOCK) WHERE [大分類CD] = :code1';
            $stmt = $this->prepare($sql);
            $stmt->bindStrValue('code1', $requestData['code1']);
            $breadcrumbList['name1'] = $stmt->selectFirstData();
        }
        if ($level > 2) {
            $sql = 'SELECT [中分類名称] FROM [M_FDB_JICFSｺｰﾄﾞ中分類] WITH(NOLOCK) WHERE [大分類CD] = :code1 AND [中分類CD] = :code2';
            $stmt = $this->prepare($sql);
            $stmt->bindStrValue('code1', $requestData['code1']);
            $stmt->bindStrValue('code2', $requestData['code2']);
            $breadcrumbList['name2'] = $stmt->selectFirstData();
        }
        if ($level > 3) {
            $sql = 'SELECT [小分類名称] FROM [M_FDB_JICFSｺｰﾄﾞ小分類] WITH(NOLOCK) WHERE [大分類CD] = :code1 AND [中分類CD] = :code2 AND [小分類CD] = :code3';
            $stmt = $this->prepare($sql);
            $stmt->bindStrValue('code1', $requestData['code1']);
            $stmt->bindStrValue('code2', $requestData['code2']);
            $stmt->bindStrValue('code3', $requestData['code3']);
            $breadcrumbList['name3'] = $stmt->selectFirstData();
        }
        return $breadcrumbList;
    }

    /**
     * リストデータ取得処理。
     *
     * @param array $requestData 検索条件
     * @return array リストデータ
     * @throws AspitDatabaseException DBエラー発生時
     */
    public function selectListData(array $requestData): array
    {
        $parameterInfoList = new ParameterInfoList();
        switch ($requestData['level']) {
            case 1:
                $sql = <<<SQL
SELECT
 [大分類CD] AS code1
,'' AS code2
,'' AS code3
,[大分類CD] AS コード
,[大分類名称] AS パス名
,[大分類名称] AS 名称
 FROM [M_FDB_JICFSｺｰﾄﾞ大分類] WITH(NOLOCK)
 ORDER BY
 [大分類CD]
SQL;
                break;
            case 2:
                $sql = <<<SQL
SELECT
 中分類.[大分類CD] AS code1
,中分類.[中分類CD] AS code2
,'' AS code3
,中分類.[大分類CD] + 中分類.[中分類CD] AS コード
,大分類.[大分類名称] + '/' + 中分類.[中分類名称] AS パス名
,中分類.[中分類名称] AS 名称
 FROM [M_FDB_JICFSｺｰﾄﾞ中分類] AS 中分類 WITH(NOLOCK)
 INNER JOIN [M_FDB_JICFSｺｰﾄﾞ大分類] AS 大分類 WITH(NOLOCK)
 ON 大分類.[大分類CD] = 中分類.[大分類CD]
 WHERE 中分類.[大分類CD] = :varCode1
 ORDER BY
 中分類.[中分類CD]
SQL;
                $parameterInfoList->addStrValue('varCode1', $requestData['code1']);
                break;
            case 3:
                $sql = <<<SQL
SELECT
 小分類.[大分類CD] AS code1
,小分類.[中分類CD] AS code2
,小分類.[小分類CD] AS code3
,小分類.[大分類CD] + 小分類.[中分類CD] + 小分類.[小分類CD] AS コード
,大分類.[大分類名称] + '/' + 中分類.[中分類名称] + '/' + 小分類.[小分類名称] AS パス名
,小分類.[小分類名称] AS 名称
 FROM [M_FDB_JICFSｺｰﾄﾞ小分類] AS 小分類 WITH(NOLOCK)
 INNER JOIN [M_FDB_JICFSｺｰﾄﾞ中分類] AS 中分類 WITH(NOLOCK)
 ON 中分類.[大分類CD] = 小分類.[大分類CD]
 AND 中分類.[中分類CD] = 小分類.[中分類CD]
 INNER JOIN [M_FDB_JICFSｺｰﾄﾞ大分類] AS 大分類 WITH(NOLOCK)
 ON 大分類.[大分類CD] = 小分類.[大分類CD]
 WHERE 小分類.[大分類CD] = :varCode1
 AND 小分類.[中分類CD] = :varCode2
 ORDER BY
 小分類.[小分類CD]
SQL;
                $parameterInfoList->addStrValue('varCode1', $requestData['code1']);
                $parameterInfoList->addStrValue('varCode2', $requestData['code2']);
                break;
            case 4:
                $sql = <<<SQL
SELECT
 細分類.[大分類CD] AS code1
,細分類.[中分類CD] AS code2
,細分類.[小分類CD] AS code3
,細分類.[大分類CD] + 細分類.[中分類CD] + 細分類.[小分類CD] + 細分類.[細分類CD] AS コード
,大分類.[大分類名称] + '/' + 中分類.[中分類名称] + '/' + 小分類.[小分類名称] + '/' + 細分類.[細分類名称] AS パス名
,細分類.[細分類名称] AS 名称
 FROM [M_FDB_JICFSｺｰﾄﾞ細分類] AS 細分類 WITH(NOLOCK)
 INNER JOIN [M_FDB_JICFSｺｰﾄﾞ小分類] AS 小分類 WITH(NOLOCK)
 ON 小分類.[大分類CD] = 細分類.[大分類CD]
 AND 小分類.[中分類CD] = 細分類.[中分類CD]
 AND 小分類.[小分類CD] = 細分類.[小分類CD]
 INNER JOIN [M_FDB_JICFSｺｰﾄﾞ中分類] AS 中分類 WITH(NOLOCK)
 ON 中分類.[大分類CD] = 細分類.[大分類CD]
 AND 中分類.[中分類CD] = 細分類.[中分類CD]
 INNER JOIN [M_FDB_JICFSｺｰﾄﾞ大分類] AS 大分類 WITH(NOLOCK)
 ON 大分類.[大分類CD] = 細分類.[大分類CD]
 WHERE 細分類.[大分類CD] = :varCode1
 AND 細分類.[中分類CD] = :varCode2
 AND 細分類.[小分類CD] = :varCode3
 ORDER BY
 細分類.[細分類CD]
SQL;
                $parameterInfoList->addStrValue('varCode1', $requestData['code1']);
                $parameterInfoList->addStrValue('varCode2', $requestData['code2']);
                $parameterInfoList->addStrValue('varCode3', $requestData['code3']);
                break;
        }
        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindParameterInfoList($parameterInfoList);
        return $stmt->selectArrayData();
    }
}
