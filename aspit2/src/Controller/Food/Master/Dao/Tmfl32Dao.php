<?php
/**
 * Aspit
 */
declare(strict_types=1);

namespace App\Controller\Food\Master\Dao;

//インポート
use App\Common\Dao\Food\BaseAspitFoodDao;
use App\Common\Enum\Food\CodeMethod;
use App\Common\Enum\Food\FcMode;
use App\Common\Enum\Food\NameMethod;
use App\Common\Enum\Food\TenpoKubun;
use App\Common\Exception\AspitException;
use App\Common\Exception\AspitNoRecordException;
use App\Common\Item\AspitItem;
use App\Common\Item\PagingItem;

/**
 * 「警告詳細選択」画面のDAOクラス。
 *
 * @category DataAccessObject
 * @version  Rev 18.6.15  No.17_001 勤怠大改修PJ_1次 新規作成 by 益田
 * @version  Rev 20.1.24  No.19_017 警告機能追加(s-939、s-1006) by 藤本
 */
class Tmfl32Dao extends BaseAspitFoodDao
{
    private $_paramArray = [];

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
     * [M_企業変形詳細ﾊﾟﾀｰﾝ選択]に対する検索条件を使用したワークデータ作成処理。
     *
     * @param string $createDateTime [WM_企業変形詳細ﾊﾟﾀｰﾝ選択2018].[作成日時]
     * @param array  $criteria       検索条件
     *                               [
     *                               'createDateTime'    => '作成日時',
     *                               'gyotaiCode'        => '業態CD',
     *                               'tenpoCodeFrom'     => '店舗CD（FROM）',
     *                               'tenpoCodeTo'       => '店舗CD（TO）',
     *                               'tenpoCodeMethod'   => '店舗CD指定方法',
     *                               'tenpoName'         => '店舗名',
     *                               'tenpoNameMethod'   => '店舗名指定方法',
     *                               'selectedKigyoCode' => '選択企業CD（FCジー）',
     *                               'fcMode'            => 'FCモード'
     *                               'baseDate'          => '基点日'
     *                               ]
     * @return void
     * @throws AspitException DBエラー発生時
     */
    public function insertWorkBySearchCriteria(string $createDateTime, array $criteria)
    {
        // ワークテーブル内のデータ事前削除
        $this->logger->debug('Tmfl32->deleteWorkByKey：ワークテーブル内のデータ事前削除');
        $this->deleteWorkByKey($createDateTime);
        // 検索結果を全てワークテーブルに登録
        $this->logger->debug('Tmfl32->insertWorkByCriteria：検索結果を全てワークテーブルに登録');
        $this->insertWorkByCriteria($createDateTime, $criteria);

    }

    //region ワークデータ作成用privateメソッド

    /**
     * [WM_企業変形詳細ﾊﾟﾀｰﾝ選択2018]レコード削除処理。
     *
     * @param string $createDateTime [WM_企業変形詳細ﾊﾟﾀｰﾝ選択2018].[作成日時]
     * @return int
     * @throws AspitException DBエラー発生時
     */
    private function deleteWorkByKey(string $createDateTime): int
    {
        //SQL構築
        $sql = <<<SQL
DELETE FROM [dbo].[WM_企業変形詳細ﾊﾟﾀｰﾝ選択2018]
 WHERE [dbo].[WM_企業変形詳細ﾊﾟﾀｰﾝ選択2018].[作成日時] = :createDateTime
 AND [dbo].[WM_企業変形詳細ﾊﾟﾀｰﾝ選択2018].[AspitID] = :aspitID
SQL;
        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindStrValue('createDateTime', $createDateTime);
        $stmt->bindStrValue('aspitID', $this->getAspitID());
        //DELETE実行
        $rowCount = $stmt->executeSql();
        $stmt = NULL;
        return $rowCount;
    }

    /**
     * [M_企業変形詳細ﾊﾟﾀｰﾝ選択]に対する検索条件を使用した[WM_企業変形詳細ﾊﾟﾀｰﾝ選択2018]レコード登録処理
     *
     * @param string $createDateTime [WM_企業変形詳細ﾊﾟﾀｰﾝ選択2018].[作成日時]
     * @param array  $criteria       検索条件
     *                               [
     *                               'createDateTime'    => '作成日時',
     *                               'gyotaiCode'        => '業態CD',
     *                               'tenpoCodeFrom'     => '店舗CD（FROM）',
     *                               'tenpoCodeTo'       => '店舗CD（TO）',
     *                               'tenpoCodeMethod'   => '店舗CD指定方法',
     *                               'tenpoName'         => '店舗名',
     *                               'tenpoNameMethod'   => '店舗名指定方法',
     *                               'selectedKigyoCode' => '選択企業CD（FCジー）',
     *                               'fcMode'            => 'FCモード'
     *                               'baseDate'          => '基点日'
     *                               ]     * @return int
     * @throws AspitException DBエラー発生時
     */
    private function insertWorkByCriteria(string $createDateTime, array $criteria): int
    {
        $this->_paramArray = ["num" => [], "str" => []];
        //SQL構築
        $sql = <<<sql
INSERT INTO [WM_企業変形詳細ﾊﾟﾀｰﾝ選択2018] 
 (
  [作成日時] 
 ,[AspitID] 
 ,[企業CD] 
 ,[業態CD] 
 ,[店舗CD] 
 ,[表示名称] 
 ,[設定企業CD] 
 ,[変形詳細ﾊﾟﾀｰﾝCD] 
 ,[FC設定ﾌﾗｸﾞ] 
 ,[FC変形詳細ﾊﾟﾀｰﾝ名称] 
 ,[更新対象ﾌﾗｸﾞ] 
 ,[行番号]
 ) 
sql;
        $sql .= " SELECT ";
        $sql .= "      :createDateTime AS [作成日時] ";
        $sql .= "     ,:aspitID AS [AspitID] ";
        $sql .= "     ,[企業CD] ";
        $sql .= "     ,[業態CD] ";
        $sql .= "     ,[店舗CD] ";
        $sql .= "     ,[表示名称] ";
        $sql .= "     ,[設定企業CD] ";
        $sql .= "     ,[変形詳細ﾊﾟﾀｰﾝCD] ";
        $sql .= "     ,[FC設定ﾌﾗｸﾞ] ";
        $sql .= "     ,[FC変形詳細ﾊﾟﾀｰﾝ名称] ";
        $sql .= "     ,0 AS [更新対象ﾌﾗｸﾞ] ";
        if ($criteria["fcMode"] === FcMode::FC_SEE) {
            $sql .= "     ,ROW_NUMBER() OVER (ORDER BY (CASE WHEN 企業CD = :kigyoCode_0 THEN 0 ELSE 企業CD END), 業態CD, 店舗CD) AS 行番号 ";
            $this->_paramArray["int"]["kigyoCode_0"] = $this->getAspitSession()->workComCode();
        } else {
            $sql .= "     ,ROW_NUMBER() OVER (ORDER BY 企業CD, 業態CD, 店舗CD) AS 行番号 ";
        }
        $sql .= " FROM ";
        //  企業設定
        $sql .= "     (  ";
        $sql .= "         SELECT ";
        $sql .= "              TBL_企業.企業CD ";
        $sql .= "             ,TBL_企業.業態CD ";
        $sql .= "             ,TBL_企業.店舗CD ";
        $sql .= "             ,表示名称 ";
        $sql .= "             ,ISNULL(TBL_企業.企業CD, 0) AS 設定企業CD ";
        $sql .= "             ,ISNULL(M_企業変形詳細ﾊﾟﾀｰﾝ.変形詳細ﾊﾟﾀｰﾝCD, 0) AS 変形詳細ﾊﾟﾀｰﾝCD ";
        $sql .= "             ,0 AS FC設定ﾌﾗｸﾞ ";
        $sql .= "             ,ISNULL(変形詳細ﾊﾟﾀｰﾝ名称,'') AS FC変形詳細ﾊﾟﾀｰﾝ名称 ";
        $sql .= "         FROM ";
        $sql .= "         (  ";
        $sql .= "             SELECT ";
        $sql .= "                  :kigyoCode_1 AS 企業CD ";
        $this->_paramArray["int"]["kigyoCode_1"] = $this->getAspitSession()->workComCode();
        $sql .= "                 ,0 AS 業態CD ";
        $sql .= "                 ,0 AS 店舗CD ";
        $sql .= "                 ,'企業基本設定' AS 表示名称 ";
        $sql .= "             WHERE EXISTS ";
        $sql .= "                 ( ";
        $sql .= "                     SELECT *  ";
        $sql .= "                     FROM ";
        $sql .= "                     ( ";
        $sql .= $this->getSelectedTenpoSubQuery($criteria["fcMode"], TenpoKubun::ALL, $criteria["baseDate"], 'prefix1');
        $sql .= "                     ) AS WK_店舗存在 ";
        $sql .= "                     INNER JOIN M_店舗 WITH(NOLOCK) ";
        $sql .= "                     ON ";
        $sql .= "                         M_店舗.企業CD = WK_店舗存在.企業CD ";
        $sql .= "                     AND M_店舗.店舗CD = WK_店舗存在.店舗CD ";
        $sql .= "                     INNER JOIN M_業態 WITH(NOLOCK) ";
        $sql .= "                     ON ";
        $sql .= "                         M_業態.企業CD = M_店舗.企業CD ";
        $sql .= "                     AND M_業態.業態CD = M_店舗.業態CD  ";
        $sql .= "                      ";
        if ($criteria["fcMode"] === FcMode::FC_SEE) {
            $sql .= "                     INNER JOIN M_企業修正 WITH(NOLOCK) ";
            $sql .= "                         ON FC店舗設定 = 1 ";
            $sql .= "                     AND M_店舗.FCｵｰﾅｰ企業CD = M_企業修正.企業CD ";
            $sql .= "                     WHERE ";
            $sql .= "                         M_店舗.FCｵｰﾅｰ企業CD = :kigyoCode_2 ";
            $this->_paramArray["int"]["kigyoCode_2"] = $this->getAspitSession()->workComCode();
        } else {
            $sql .= "                     WHERE ";
            $sql .= "                         M_店舗.企業CD = :kigyoCode_3 ";
            $this->_paramArray["int"]["kigyoCode_3"] = $this->getAspitSession()->workComCode();
        }
        $sql .= " %%REPLACE_CRITERIA_1 ";
        $sql .= "                 ) ";
        $sql .= "         ) AS TBL_企業 ";
        $sql .= "         LEFT JOIN M_企業変形詳細ﾊﾟﾀｰﾝ WITH(NOLOCK) ";
        $sql .= "         ON ";
        $sql .= "             TBL_企業.企業CD = M_企業変形詳細ﾊﾟﾀｰﾝ.企業CD  ";
        $sql .= "         AND M_企業変形詳細ﾊﾟﾀｰﾝ.変形詳細ﾊﾟﾀｰﾝCD = 0  ";
        $sql .= "          ";
        // 業態設定
        if ($criteria["fcMode"] !== FcMode::FC_SEE) {
            $sql .= "         UNION ALL ";
            $sql .= "         SELECT ";
            $sql .= "              TBL_企業.企業CD ";
            $sql .= "             ,TBL_企業.業態CD ";
            $sql .= "             ,TBL_企業.店舗CD ";
            $sql .= "             ,表示名称 ";
            $sql .= "             ,ISNULL(設定企業CD,TBL_企業.企業CD) AS 設定企業CD ";
            $sql .= "             ,ISNULL(M_企業変形詳細ﾊﾟﾀｰﾝ選択.変形詳細ﾊﾟﾀｰﾝCD, - 1) AS 変形詳細ﾊﾟﾀｰﾝCD ";
            $sql .= "             ,0 AS FC設定ﾌﾗｸﾞ ";
            $sql .= "             ,'' AS FC変形詳細ﾊﾟﾀｰﾝ名称  ";
            $sql .= "         FROM ";
            $sql .= "         ( ";
            $sql .= "             SELECT ";
            $sql .= "                  M_業態.企業CD ";
            $sql .= "                 ,M_業態.業態CD ";
            $sql .= "                 ,0 AS 店舗CD ";
            $sql .= "                 ,業態名称 AS 表示名称 ";
            $sql .= "              FROM M_業態 WITH(NOLOCK) ";
            $sql .= "             WHERE ";
            $sql .= "                 M_業態.企業CD = :kigyoCode_4 ";
            $this->_paramArray["int"]["kigyoCode_4"] = $this->getAspitSession()->workComCode();
            $sql .= "             AND EXISTS ";
            $sql .= "                 ( ";
            $sql .= "                     SELECT *  ";
            $sql .= "                     FROM ( ";
            $sql .= $this->getSelectedTenpoSubQuery($criteria["fcMode"], TenpoKubun::ALL, $criteria["baseDate"], 'prefix2');
            $sql .= "                     ) AS WK_店舗 ";
            $sql .= "                     INNER JOIN M_店舗 WITH(NOLOCK) ";
            $sql .= "                     ON ";
            $sql .= "                         M_店舗.企業CD = WK_店舗.企業CD ";
            $sql .= "                     AND M_店舗.店舗CD = WK_店舗.店舗CD ";
            $sql .= "                     WHERE ";
            $sql .= "                         WK_店舗.企業CD=M_業態.企業CD ";
            $sql .= "                     AND  M_店舗.業態CD=M_業態.業態CD ";
            $sql .= " %%REPLACE_CRITERIA_2 ";
            $sql .= "                 ) ";
            $sql .= "         ) AS TBL_企業 ";
            $sql .= "         LEFT JOIN M_企業変形詳細ﾊﾟﾀｰﾝ選択 WITH(NOLOCK) ";
            $sql .= "         ON ";
            $sql .= "             TBL_企業.企業CD = M_企業変形詳細ﾊﾟﾀｰﾝ選択.企業CD ";
            $sql .= "         AND TBL_企業.業態CD = M_企業変形詳細ﾊﾟﾀｰﾝ選択.業態CD ";
            $sql .= "         AND M_企業変形詳細ﾊﾟﾀｰﾝ選択.店舗CD = 0 ";
            $sql .= "         LEFT JOIN M_企業変形詳細ﾊﾟﾀｰﾝ WITH(NOLOCK) ";
            $sql .= "         ON ";
            $sql .= "             TBL_企業.企業CD = M_企業変形詳細ﾊﾟﾀｰﾝ.企業CD ";
            $sql .= "         AND M_企業変形詳細ﾊﾟﾀｰﾝ選択.変形詳細ﾊﾟﾀｰﾝCD = M_企業変形詳細ﾊﾟﾀｰﾝ.変形詳細ﾊﾟﾀｰﾝCD ";
        }
        // 店舗設定
        $sql .= "         UNION ALL ";
        $sql .= "         SELECT ";
        $sql .= "              TBL_企業.企業CD ";
        $sql .= "             ,TBL_企業.業態CD ";
        $sql .= "             ,TBL_企業.店舗CD ";
        $sql .= "             ,表示名称 ";
        if ($criteria["fcMode"] !== FcMode::FC_SEE) {
            $sql .= "             ,ISNULL(M_企業変形詳細ﾊﾟﾀｰﾝ選択.設定企業CD,ISNULL(FC企業設定.企業CD,TBL_企業.企業CD)) AS 設定企業CD ";
            $sql .= "             ,ISNULL(M_企業変形詳細ﾊﾟﾀｰﾝ選択.変形詳細ﾊﾟﾀｰﾝCD, ISNULL(FC企業設定.変形詳細ﾊﾟﾀｰﾝCD,-1)) AS 変形詳細ﾊﾟﾀｰﾝCD ";
            $sql .= "             ,FC店舗設定 AS FC設定ﾌﾗｸﾞ ";
            $sql .= "             ,CASE WHEN FC店舗設定 = 1 THEN ISNULL(M_企業変形詳細ﾊﾟﾀｰﾝ.変形詳細ﾊﾟﾀｰﾝ名称,ISNULL(FC企業設定.変形詳細ﾊﾟﾀｰﾝ名称,'')) ELSE '' END AS FC変形詳細ﾊﾟﾀｰﾝ名称 ";
        } else {
            $sql .= "             ,ISNULL(設定企業CD,TBL_企業.企業CD) AS 設定企業CD ";
            $sql .= "             ,ISNULL(M_企業変形詳細ﾊﾟﾀｰﾝ選択.変形詳細ﾊﾟﾀｰﾝCD,-1) AS 変形詳細ﾊﾟﾀｰﾝCD ";
            $sql .= "             ,FC店舗設定 AS FC設定ﾌﾗｸﾞ ";
            $sql .= "             ,CASE WHEN FC店舗設定 = 0 THEN ISNULL(M_企業変形詳細ﾊﾟﾀｰﾝ.変形詳細ﾊﾟﾀｰﾝ名称,'') ELSE '' END AS FC変形詳細ﾊﾟﾀｰﾝ名称 ";
        }
        $sql .= "         FROM ";
        $sql .= "         ( ";
        $sql .= "             SELECT ";
        $sql .= "                  M_店舗.企業CD ";
        $sql .= "                 ,M_店舗.業態CD ";
        $sql .= "                 ,M_店舗.店舗CD ";
        $sql .= "                 ,M_店舗.店舗名称 AS 表示名称 ";
        $sql .= "                 ,ISNULL(FC店舗設定, 0) AS FC店舗設定 ";
        $sql .= "                 ,ISNULL(FCｵｰﾅｰ企業CD, 0) AS FCｵｰﾅｰ企業CD  ";
        $sql .= "             FROM ";
        $sql .= "             ( ";
        $sql .= $this->getSelectedTenpoSubQuery($criteria["fcMode"], TenpoKubun::ALL, $criteria["baseDate"], 'prefix3');
        $sql .= "             ) AS WK_店舗存在 ";
        $sql .= "             INNER JOIN M_店舗 WITH(NOLOCK) ";
        $sql .= "             ON ";
        $sql .= "                 M_店舗.企業CD = WK_店舗存在.企業CD ";
        $sql .= "             AND M_店舗.店舗CD = WK_店舗存在.店舗CD ";
        $sql .= "             INNER JOIN M_業態 WITH(NOLOCK) ";
        $sql .= "             ON ";
        $sql .= "                 M_業態.企業CD = M_店舗.企業CD ";
        $sql .= "             AND M_業態.業態CD = M_店舗.業態CD ";
        $sql .= "             LEFT JOIN M_企業修正 FC判定用企業修正 WITH(NOLOCK) ";
        $sql .= "             ON ";
        $sql .= "                 M_店舗.FCｵｰﾅｰ企業CD = FC判定用企業修正.企業CD ";
        if ($criteria["fcMode"] !== FcMode::FC_SEE) {
            $sql .= "             AND FC判定用企業修正.FC店舗設定 = 1 ";
            $sql .= "             WHERE ";
            $sql .= "                 M_店舗.企業CD = :kigyoCode_5 ";
            $this->_paramArray["int"]["kigyoCode_5"] = $this->getAspitSession()->workComCode();
        } else {
            $sql .= "             WHERE ";
            $sql .= "                 M_店舗.企業CD=:selectedKigyoCode ";
            $sql .= "             AND M_店舗.FCｵｰﾅｰ企業CD = :kigyoCode_6 ";
            $this->_paramArray["int"]["selectedKigyoCode"] = $criteria["selectedKigyoCode"];
            $this->_paramArray["int"]["kigyoCode_6"] = $this->getAspitSession()->workComCode();
        }
        $sql .= " %%REPLACE_CRITERIA_3 ";
        $sql .= "         ) AS TBL_企業 ";
        $sql .= "         LEFT JOIN M_企業変形詳細ﾊﾟﾀｰﾝ選択 WITH(NOLOCK) ";
        $sql .= "         ON ";
        $sql .= "             TBL_企業.企業CD = M_企業変形詳細ﾊﾟﾀｰﾝ選択.企業CD ";
        $sql .= "         AND TBL_企業.店舗CD = M_企業変形詳細ﾊﾟﾀｰﾝ選択.店舗CD ";
        $sql .= "         AND M_企業変形詳細ﾊﾟﾀｰﾝ選択.業態CD = 0 ";
        $sql .= "         AND ( ";
        $sql .= "             CASE  ";
        $sql .= "                 WHEN FC店舗設定 = 1 ";
        $sql .= "                 THEN FCｵｰﾅｰ企業CD ";
        $sql .= "                 ELSE TBL_企業.企業CD ";
        $sql .= "             END ) = M_企業変形詳細ﾊﾟﾀｰﾝ選択.設定企業CD ";
        if ($criteria["fcMode"] === FcMode::FC_SEE) {
            $sql .= "         LEFT JOIN (  ";
            $sql .= "             SELECT  ";
            $sql .= "                  M_店舗.企業CD ";
            $sql .= "                 ,M_店舗.業態CD ";
            $sql .= "                 ,M_店舗.店舗CD ";
            $sql .= "                 ,変形詳細ﾊﾟﾀｰﾝCD ";
            $sql .= "             FROM M_企業変形詳細ﾊﾟﾀｰﾝ選択 WITH(NOLOCK) ";
            $sql .= "             LEFT JOIN M_店舗 WITH(NOLOCK) ";
            $sql .= "             ON ";
            $sql .= "                 M_企業変形詳細ﾊﾟﾀｰﾝ選択.企業CD = M_店舗.企業CD ";
            $sql .= "             AND M_企業変形詳細ﾊﾟﾀｰﾝ選択.業態CD = M_店舗.業態CD ";
            $sql .= "             AND M_企業変形詳細ﾊﾟﾀｰﾝ選択.店舗CD = 0 ";
            $sql .= "         ) AS 業態設定 ";
            $sql .= "         ON ";
            $sql .= "             業態設定.企業CD = TBL_企業.企業CD ";
            $sql .= "         AND 業態設定.店舗CD = TBL_企業.店舗CD ";
            $sql .= "         AND FC店舗設定 = 1 ";
        }
        $sql .= "         LEFT JOIN M_企業変形詳細ﾊﾟﾀｰﾝ WITH(NOLOCK) ";
        $sql .= "         ON ( ";
        $sql .= "             CASE ";
        $sql .= "                 WHEN FC店舗設定 = 1 ";
        $sql .= "                 THEN FCｵｰﾅｰ企業CD  ";
        $sql .= "                 ELSE TBL_企業.企業CD ";
        $sql .= "             END ) = M_企業変形詳細ﾊﾟﾀｰﾝ.企業CD ";
        $sql .= "         AND M_企業変形詳細ﾊﾟﾀｰﾝ選択.変形詳細ﾊﾟﾀｰﾝCD = M_企業変形詳細ﾊﾟﾀｰﾝ.変形詳細ﾊﾟﾀｰﾝCD ";
        if ($criteria["fcMode"] !== FcMode::FC_SEE) {
            $sql .= "         AND ISNULL(M_企業変形詳細ﾊﾟﾀｰﾝ選択.変形詳細ﾊﾟﾀｰﾝCD,0) = M_企業変形詳細ﾊﾟﾀｰﾝ.変形詳細ﾊﾟﾀｰﾝCD ";
            $sql .= "         LEFT JOIN M_企業変形詳細ﾊﾟﾀｰﾝ FC企業設定 WITH(NOLOCK) ";
            $sql .= "          ON FC企業設定.企業CD = TBL_企業.FCｵｰﾅｰ企業CD ";
            $sql .= "         AND TBL_企業.FC店舗設定 = 1 ";
            $sql .= "         AND FC企業設定.変形詳細ﾊﾟﾀｰﾝCD = 0 ";
        } else {
            $sql .= "         AND ISNULL(M_企業変形詳細ﾊﾟﾀｰﾝ選択.変形詳細ﾊﾟﾀｰﾝCD,ISNULL(業態設定.変形詳細ﾊﾟﾀｰﾝCD,0)) = M_企業変形詳細ﾊﾟﾀｰﾝ.変形詳細ﾊﾟﾀｰﾝCD ";
            $sql .= "         LEFT JOIN M_企業変形詳細ﾊﾟﾀｰﾝ AS FC業態設定 WITH(NOLOCK) ";
            $sql .= "         ON ";
            $sql .= "             TBL_企業.企業CD = FC業態設定.企業CD ";
            $sql .= "         AND M_企業変形詳細ﾊﾟﾀｰﾝ選択.変形詳細ﾊﾟﾀｰﾝCD = FC業態設定.変形詳細ﾊﾟﾀｰﾝCD ";
        }
        $sql .= "     ) 取得データ ";
        $sql = $this->getSqlReplacedByCriteria($sql, $criteria);

        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $this->bindSelectedTenpoValue($stmt, $criteria["fcMode"], TenpoKubun::ALL, $criteria["baseDate"], 'prefix1');
        if ($criteria["fcMode"] !== FcMode::FC_SEE) {
            $this->bindSelectedTenpoValue($stmt, $criteria["fcMode"], TenpoKubun::ALL, $criteria["baseDate"], 'prefix2');
        }
        $this->bindSelectedTenpoValue($stmt, $criteria["fcMode"], TenpoKubun::ALL, $criteria["baseDate"], 'prefix3');
        $stmt->bindStrValue('createDateTime', $createDateTime);
        $stmt->bindStrValue('aspitID', $this->getAspitID());
        foreach ($this->_paramArray["int"] as $key => $value) {
            $stmt->bindintValue($key, $value);
        }
        foreach ($this->_paramArray["str"] as $key => $value) {
            $stmt->bindStrValue($key, $value);
        }

        //INSERT実行
        $rowCount = $stmt->executeSql();
        $stmt = NULL;
        return $rowCount;
    }

    /**
     * 検索SQLに絞り込み条件を反映させる
     *
     * @param string $sql
     * @param array  $criteria
     * @return mixed|string
     */
    private function getSqlReplacedByCriteria(string $sql, array $criteria)
    {

        $replaceSql = ["1" => "", "2" => "", "3" => ""];

        for ($i = 1; $i <= 3; $i++) {

            // FCジーの時は条件スキップ
            if ($i === 2 && $criteria["fcMode"] === FcMode::FC_SEE) continue;

            // 業態CD
            if ($criteria["gyotaiCode"] !== "0") {
                $replaceSql[$i] .= " AND M_業態.企業CD = :kigyoCode_c_{$i} AND M_業態.業態CD = :gyotaiCode_c_{$i} ";
                $this->_paramArray["int"]["kigyoCode_c_{$i}"] = $this->getAspitSession()->workComCode();
                $this->_paramArray["int"]["gyotaiCode_c_{$i}"] = $criteria["gyotaiCode"];
            }

            // 店舗CD
            if ($criteria["tenpoCodeFrom"] !== "") {
                if ($criteria["tenpoCodeMethod"] === CodeMethod::VALUE) {
                    $replaceSql[$i] .= " AND M_店舗.店舗CD = :tenpoCodeFrom_c_{$i} ";
                    $this->_paramArray["int"]["tenpoCodeFrom_c_{$i}"] = $criteria["tenpoCodeFrom"];
                } else {
                    $replaceSql[$i] .= " AND M_店舗.店舗CD >= :tenpoCodeFrom_c_{$i} ";
                    $this->_paramArray["int"]["tenpoCodeFrom_c_{$i}"] = $criteria["tenpoCodeFrom"];
                }
            }
            if ($criteria["tenpoCodeTo"] !== "") {
                if ($criteria["tenpoCodeMethod"] === CodeMethod::RANGE) {
                    $replaceSql[$i] .= " AND M_店舗.店舗CD <= :tenpoCodeTo_c_{$i} ";
                    $this->_paramArray["int"]["tenpoCodeTo_c_{$i}"] = $criteria["tenpoCodeTo"];
                }
            }

            // 店舗名
            if ($criteria["tenpoName"] !== "") {
                if ($criteria["tenpoNameMethod"] === NameMethod::FUZZY_SEARCH) {
                    $replaceSql[$i] .= " AND M_店舗.店舗名称 LIKE :tenpoName_c_{$i} ";
                    $this->_paramArray["str"]["tenpoName_c_{$i}"] = "%" . $criteria["tenpoName"] . "%";
                } else if ($criteria["tenpoNameMethod"] === NameMethod::EXACT_MATCH) {
                    $replaceSql[$i] .= " AND M_店舗.店舗名称 = :tenpoName_c_{$i} ";
                    $this->_paramArray["str"]["tenpoName_c_{$i}"] = $criteria["tenpoName"];
                } else if ($criteria["tenpoNameMethod"] === NameMethod::FORWARD_MATCH) {
                    $replaceSql[$i] .= " AND M_店舗.店舗名称 LIKE :tenpoName_c_{$i} ";
                    $this->_paramArray["str"]["tenpoName_c_{$i}"] = $criteria["tenpoName"] . "%";
                } else if ($criteria["tenpoNameMethod"] === NameMethod::BACKWARD_MATCH) {
                    $replaceSql[$i] .= " AND M_店舗.店舗名称 LIKE :tenpoName_c_{$i} ";
                    $this->_paramArray["str"]["tenpoName_c_{$i}"] = "%" . $criteria["tenpoName"];
                }
            }
            $sql = str_replace("%%REPLACE_CRITERIA_{$i}", $replaceSql[$i], $sql);
        }

        return $sql;
    }

    /**
     * 明細データによる[WM_企業変形詳細ﾊﾟﾀｰﾝ選択2018]更新処理。
     *
     * @param string $createDateTime [WM_企業変形詳細ﾊﾟﾀｰﾝ選択2018].[作成日時]
     * @param array  $data           明細データ
     * @return int
     * @throws AspitException DBエラー発生時
     */
    public function updateWorkByMeisaiData(string $createDateTime, array $data): int
    {
        $maxKey = (int)$data['key'];
        $result = 0;
        for ($key = 0; $key <= $maxKey; $key++) {
            if (isset($data["hidIsChangeFlg_" . $key]) && $data["hidIsChangeFlg_" . $key] === "1") {
                //デフォルト値をマージ
                $data += [
                    'selectPattern_' . $key => -1,
                ];
                //入力値の取得
                $selectPatternCode = $data['selectPattern_' . $key];
                $gyotaiCode = $data['hidGyotaiCode_' . $key];
                $tenpoCode = $data['hidTenpoCode_' . $key];

                if ($selectPatternCode === "") {
                    $selectPatternCode = -1;
                }

                //SQL構築
                $sql = <<<SQL
UPDATE [WM_企業変形詳細ﾊﾟﾀｰﾝ選択2018] SET
 [変形詳細ﾊﾟﾀｰﾝCD] = :selectPatternCode
,[更新対象ﾌﾗｸﾞ] = 1
 WHERE [作成日時] = :createDateTime
 AND [AspitID] = :aspitID
 AND [業態CD] = :gyotaiCode
 AND [店舗CD] = :tenpoCode
SQL;
                //プリペアドステートメント
                $stmt = $this->prepare($sql);
                $stmt->bindStrValue('createDateTime', $createDateTime);
                $stmt->bindStrValue('aspitID', $this->getAspitID());
                $stmt->bindIntValue('selectPatternCode', $selectPatternCode);
                $stmt->bindStrValue('gyotaiCode', $gyotaiCode);
                $stmt->bindIntValue('tenpoCode', $tenpoCode);
                //UPDATE実行
                $result += $stmt->executeSql();
                $stmt = NULL;
            }
        }

        return $result;
    }

    /**
     * [WM_企業変形詳細ﾊﾟﾀｰﾝ選択2018]レコード取得処理（ページネーションあり）。
     *
     * @param string     $createDateTime [WM_企業変形詳細ﾊﾟﾀｰﾝ選択2018].[作成日時]
     * @param PagingItem $pagingData     ページネーション用
     * @return PagingItem
     * @throws AspitException DBエラー発生時および、他ユーザ更新時
     */
    public function selectWorkPagingItem(string $createDateTime, PagingItem $pagingData): PagingItem
    {
        //SQL構築(件数取得)
        $sql = <<<SQL
SELECT
 COUNT(*) AS 件数
 FROM [WM_企業変形詳細ﾊﾟﾀｰﾝ選択2018] WITH(NOLOCK)
 WHERE [作成日時] = :createDateTime
 AND [AspitID] = :aspitID
 AND [行番号] > 0
SQL;
        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindStrValue('createDateTime', $createDateTime);
        $stmt->bindStrValue('aspitID', $this->getAspitID());
        //集約結果取得
        $pagingData->total = $stmt->selectCaluculateFirst();
        $stmt = NULL;

        if ($pagingData->total === 0) {
            return $pagingData;
        }

        //SQL構築(表示用リスト取得)
        $sql = <<<SQL
SELECT
     [作成日時]
    ,[AspitID]
    ,[企業CD]
    ,[業態CD]
    ,[店舗CD]
    ,[表示名称]
    ,[設定企業CD]
    ,[変形詳細ﾊﾟﾀｰﾝCD]
    ,[FC設定ﾌﾗｸﾞ]
    ,[FC変形詳細ﾊﾟﾀｰﾝ名称]
    ,[更新対象ﾌﾗｸﾞ]
    ,[行番号]
FROM [WM_企業変形詳細ﾊﾟﾀｰﾝ選択2018] WITH(NOLOCK)
WHERE [作成日時] = :createDateTime
AND [AspitID] = :aspitID
AND [行番号] BETWEEN :rowNumberFrom AND :rowNumberTo
ORDER BY [行番号]
SQL;
        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindStrValue('createDateTime', $createDateTime);
        $stmt->bindStrValue('aspitID', $this->getAspitID());
        $stmt->bindIntValue('rowNumberFrom', $pagingData->rowNumberFrom());
        $stmt->bindIntValue('rowNumberTo', $pagingData->rowNumberTo());
        //複数項目取得
        $pagingData->data = $stmt->selectArrayData();
        $stmt = NULL;

        return $pagingData;
    }

    /**
     * [WM_企業変形詳細ﾊﾟﾀｰﾝ選択2018]を元にしたレコード更新処理。
     *
     * @param string $createDateTime [WM_企業変形詳細ﾊﾟﾀｰﾝ選択2018].[作成日時]
     * @param string $userId         [M_企業変形詳細ﾊﾟﾀｰﾝ選択].[ﾕｰｻﾞID]
     * @param string $updateDateTime [M_企業変形詳細ﾊﾟﾀｰﾝ選択].[更新日付]
     * @return int
     * @throws AspitException DBエラー発生時および、他ユーザ更新時
     */
    public function updateTranByWork(string $createDateTime, string $userId, string $updateDateTime): int
    {
        //他ユーザ更新チェック
        $this->logger->debug('Tmfl32Dao->updateByWork：他ユーザ更新チェック');
        //SQL構築
        $sql = <<<SQL
SELECT
 COUNT(*) AS 件数
 FROM [M_企業変形詳細ﾊﾟﾀｰﾝ選択] WITH(NOLOCK)
 WHERE [更新日付] > :updateDateTime
 AND EXISTS 
(SELECT * FROM [WM_企業変形詳細ﾊﾟﾀｰﾝ選択2018] WITH(NOLOCK)
 WHERE [WM_企業変形詳細ﾊﾟﾀｰﾝ選択2018].[作成日時] = :createDateTime
 AND [WM_企業変形詳細ﾊﾟﾀｰﾝ選択2018].[AspitID] = :aspitID
 AND [WM_企業変形詳細ﾊﾟﾀｰﾝ選択2018].[企業CD] = [M_企業変形詳細ﾊﾟﾀｰﾝ選択].[企業CD]
 AND CASE WHEN WM_企業変形詳細ﾊﾟﾀｰﾝ選択2018.店舗CD <> 0 THEN 0 ELSE WM_企業変形詳細ﾊﾟﾀｰﾝ選択2018.業態CD END = M_企業変形詳細ﾊﾟﾀｰﾝ選択.業態CD
 AND [WM_企業変形詳細ﾊﾟﾀｰﾝ選択2018].[店舗CD] = [M_企業変形詳細ﾊﾟﾀｰﾝ選択].[店舗CD]
)
SQL;
        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindStrValue('createDateTime', $createDateTime);
        $stmt->bindStrValue('aspitID', $this->getAspitID());
        $stmt->bindStrValue('updateDateTime', $createDateTime);
        //集約結果取得
        $rowCount = $stmt->selectCaluculateFirst();
        $stmt = NULL;
        if ($rowCount > 0) {
            throw new AspitException($this->getMessage(CODE_UPDATED), CODE_UPDATED);
        }
        //レコード削除処理
        $this->logger->debug('Tmfl32Dao->updateByWork：レコード削除処理');
        //SQL構築
        $sql = <<<SQL
DELETE FROM [dbo].[M_企業変形詳細ﾊﾟﾀｰﾝ選択] 
 WHERE EXISTS 
(SELECT * FROM [WM_企業変形詳細ﾊﾟﾀｰﾝ選択2018] WITH(NOLOCK)
 WHERE [WM_企業変形詳細ﾊﾟﾀｰﾝ選択2018].[作成日時] = :createDateTime
 AND [WM_企業変形詳細ﾊﾟﾀｰﾝ選択2018].[AspitID] = :aspitID
 AND [WM_企業変形詳細ﾊﾟﾀｰﾝ選択2018].[更新対象ﾌﾗｸﾞ] = 1
 AND [WM_企業変形詳細ﾊﾟﾀｰﾝ選択2018].[企業CD] = [M_企業変形詳細ﾊﾟﾀｰﾝ選択].[企業CD]
 AND CASE WHEN WM_企業変形詳細ﾊﾟﾀｰﾝ選択2018.店舗CD <> 0 THEN 0 ELSE WM_企業変形詳細ﾊﾟﾀｰﾝ選択2018.業態CD END = M_企業変形詳細ﾊﾟﾀｰﾝ選択.業態CD
 AND [WM_企業変形詳細ﾊﾟﾀｰﾝ選択2018].[店舗CD] = [M_企業変形詳細ﾊﾟﾀｰﾝ選択].[店舗CD]
)
SQL;
        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindStrValue('createDateTime', $createDateTime);
        $stmt->bindStrValue('aspitID', $this->getAspitID());
        //DELETE実行
        $rowCount = $stmt->executeSql();
        $stmt = NULL;
        //レコード更新処理
        $this->logger->debug('Tmfl32->updateByWork：レコード更新処理');
        //SQL構築
        $sql = <<<SQL
INSERT INTO [M_企業変形詳細ﾊﾟﾀｰﾝ選択]
 (    企業CD
     ,業態CD
     ,店舗CD
     ,設定企業CD
     ,変形詳細ﾊﾟﾀｰﾝCD
     ,ﾕｰｻﾞID
     ,更新日付
 )
 SELECT
      企業CD
     ,CASE WHEN 店舗CD = 0 THEN 業態CD ELSE 0 END AS 業態CD
     ,店舗CD
     ,:kigyoCode AS 設定企業CD
     ,変形詳細ﾊﾟﾀｰﾝCD
     ,:userId AS ﾕｰｻﾞID
     ,:updateDate AS 更新日付
 FROM WM_企業変形詳細ﾊﾟﾀｰﾝ選択2018 WITH(NOLOCK)
 WHERE AspitId = :aspitId
   AND 作成日時 = :createDatetime
   AND 更新対象ﾌﾗｸﾞ = 1
   AND 変形詳細ﾊﾟﾀｰﾝCD <> -1
SQL;
        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindStrValue('kigyoCode', $this->getAspitSession()->workComCode());
        $stmt->bindStrValue('userId', $userId);
        $stmt->bindStrValue('updateDate', $updateDateTime);
        $stmt->bindStrValue('aspitId', $this->getAspitID());
        $stmt->bindStrValue('createDatetime', $createDateTime);
        //INSERT実行
        $rowCount += $stmt->executeSql();
        $stmt = NULL;
        return $rowCount;
    }

    /**
     * [M_企業変形詳細ﾊﾟﾀｰﾝ]のリストを取得
     * ※セレクトボックス用にKey-Valueで取得
     *
     * @return array
     * @throws \App\Common\Exception\AspitDatabaseArgumentException
     * @throws \App\Common\Exception\AspitDatabaseException
     */
    public function selectWarningDetailPatternList()
    {
        $sql = <<<sql
SELECT
	 変形詳細ﾊﾟﾀｰﾝCD
	,変形詳細ﾊﾟﾀｰﾝ名称
FROM M_企業変形詳細ﾊﾟﾀｰﾝ WITH(NOLOCK)
WHERE
	企業CD = :kigyoCode
sql;
        $stmt = $this->prepare($sql);
        $stmt->bindIntValue('kigyoCode', $this->getAspitSession()->workComCode());

        return $stmt->selectKeyValueData();
    }

    /**
     * 企業名称取得
     *
     * @param string $kigyoCode 企業CD
     * @return string
     * @throws \App\Common\Exception\AspitDatabaseArgumentException
     * @throws \App\Common\Exception\AspitDatabaseException
     */
    public function selectKigyoName(string $kigyoCode)
    {
        $sql = <<<sql
SELECT
	 企業名称
FROM M_企業 WITH(NOLOCK)
WHERE
	企業CD = :kigyoCode
sql;
        try {
            $stmt = $this->prepare($sql);
            $stmt->bindIntValue('kigyoCode', $kigyoCode);

            return $stmt->selectFirstData();

        } catch (AspitNoRecordException $e) {
            return "";

        }
    }

}
