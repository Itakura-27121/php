<?php
/**
 * Aspit
 */
declare(strict_types=1);

namespace App\Controller\Food\Seikyu\Dao;

//インポート
use App\Common\Dao\Food\Seikyu\BaseSeikyuDao;
use App\Common\Item\PagingItem;

/**
 * 【受取】CSVダウンロードのDAOクラス。
 *
 * @category DataAccessObject
 * @version  Rev 0.0.1   作成 by 堀脇浩二
 */
class Asuw011Dao extends BaseSeikyuDao
{
    /**
     * レイアウト名 リスト内容取得処理
     *
     * @return array 仕入先CD=>仕入先略称のリスト
     * @throws AspitException DBエラー発生時
     */
    public function getLayoutNameList(): array
    {
        //SQL構築
        $sql = <<<SQL
SELECT 
     [M_企業仕入先].[仕入先CD]
    ,[M_企業仕入先].[仕入先略称]
FROM [dbo].[M_企業仕入先] WITH (NOLOCK)
WHERE [M_企業仕入先].[企業CD] = :kigyouCD
SQL;
        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        //ログインユーザで企業CD制限
        $stmt->bindStrValue('kigyouCD', $this->getAspitSession()->workComCode());

        //データ取得
        $data = $stmt->selectArrayData();
        $ret = [];
        foreach($data as $item) {
            $ret[$item['仕入先CD']] = $item['仕入先略称'];
        }
        return $ret;
    }

    /**
     * 発行元コード リスト内容取得処理
     *
     * @return array 仕入先CD=>仕入先略称のリスト
     * @throws AspitException DBエラー発生時
     */
    public function getHakkoMotoList(): array
    {
        //SQL構築
        $sql = <<<SQL
SELECT 
     [M_企業仕入先].[仕入先CD]
    ,[M_企業仕入先].[仕入先略称]
FROM [dbo].[M_企業仕入先] WITH (NOLOCK)
WHERE [M_企業仕入先].[企業CD] = :kigyouCD
SQL;
        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        //ログインユーザで企業CD制限
        $stmt->bindStrValue('kigyouCD', $this->getAspitSession()->workComCode());

        //データ取得
        $data = $stmt->selectArrayData();
        $ret = [];
        foreach($data as $item) {
            $ret[$item['仕入先CD']] = $item['仕入先略称'];
        }
        return $ret;
    }

    /**
     * 画面表示データ取得処理
     *
     * @param array $searchParams 検索条件
     * @param PagingItem $pagingData ページング情報
     * @return PagingItem ページング情報
     * @throws AspitException DBエラー発生時
     */
    public function selectDispData(array $searchParams, PagingItem $pagingData): PagingItem
    {
        //SQL構築
        $sql = <<<SQL
SELECT 
     [買掛締].[買掛締年月]
    ,[買掛締].[仕入先CD]
    ,[仕入先].[仕入先略称]
    ,[仕入先].[締日]
    ,[買掛締].[更新日付]
    ,[買掛締].[消費税計算区分]
    ,[買掛締].[消費税計算方法区分]
    ,[買掛締].[前回繰越金額]
    ,[買掛締].[今回入金金額]
FROM [dbo].[S_請求システム連携_買掛締] AS [買掛締] WITH (NOLOCK)
LEFT JOIN [dbo].[M_企業仕入先] AS [仕入先] WITH (NOLOCK)
    ON [買掛締].[企業CD] = [仕入先].[企業CD] 
    AND [買掛締].[仕入先CD] = [仕入先].[仕入先CD]
WHERE [買掛締].[企業CD] = :kigyouCD 
SQL;
        if (!empty($searchParams['txt_ShimeTsuki'])) {
            $sql .= "AND [買掛締].[買掛締年月] = :txt_ShimeTsuki ";
        }

        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        //ログインユーザで企業CD制限
        $stmt->bindIntValue('kigyouCD', $this->getAspitSession()->workComCode());
        //パラメータで締年月制限
        if (!empty($searchParams['txt_ShimeTsuki'])) {
            $stmt->bindStrValue('txt_ShimeTsuki', $searchParams['txt_ShimeTsuki']);
        }

        //データ取得
        return $stmt->selectPageDataForVariable($pagingData);
    }
}
