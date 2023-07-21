<?php
/**
 * Aspit
 */
declare(strict_types=1);

namespace App\Controller\Food\Master\Dao;

//インポート
use App\Common\Dao\Food\Kintai\BaseKintaiDao;
use App\Common\Enum\Food\CodeMethod;
use App\Common\Enum\Food\FcMode;
use App\Common\Enum\Food\NameMethod;
use App\Common\Enum\Food\TenpoKubun;
use App\Common\Exception\AspitException;
use App\Common\Item\AspitItem;
use App\Common\Item\PagingItem;

/**
 * 「変形労働パターン選択」画面のDAOクラス。
 *
 * @category DataAccessObject
 * @version  Rev 19.1.4  No.17_089 勤怠大改修PJ_3次（s-682） 新規作成 by 吉村み
 * @version  Rev 23.7.14  V2A9-753 残業時間算出の整合性向上の改修(s-1249) by 吉田
 */
class Tmfl22Dao extends BaseKintaiDao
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
     * [M_変形労働ﾊﾟﾀｰﾝ選択]に対する検索条件を使用したワークデータ作成処理。
     *
     * @param string $createDateTime [WM_変形労働ﾊﾟﾀｰﾝ選択].[作成日時]
     * @param array  $criteria       検索条件
     *                               [
     *                               'createDateTime'    => '作成日時',
     *                               'gyotaiCode'        => '業態CD',
     *                               'tenpoCodeFrom'     => '店舗CD（FROM）',
     *                               'tenpoCodeTo'       => '店舗CD（TO）',
     *                               'tenpoCodeMethod'   => '店舗CD指定方法',
     *                               'tenpoName'         => '店舗名',
     *                               'tenpoNameMethod'   => '店舗名指定方法',
     *                               'baseDate'          => '基点日'
     *                               ]
     * @return void
     * @throws AspitException DBエラー発生時
     */
    public function insertWorkBySearchCriteria(string $createDateTime, array $criteria)
    {
        // ワークテーブル内のデータ事前削除
        $this->logger->debug('Tmfl22Dao->deleteWorkByKey：ワークテーブル内のデータ事前削除');
        $this->deleteWorkByKey($createDateTime);
        // 検索結果を全てワークテーブルに登録
        $this->logger->debug('Tmfl22Dao->insertWorkByCriteria：検索結果を全てワークテーブルに登録');
        $this->insertWorkByCriteria($createDateTime, $criteria);

    }

    //region ワークデータ作成用privateメソッド

    /**
     * [WM_変形労働ﾊﾟﾀｰﾝ選択]レコード削除処理。
     *
     * @param string $createDateTime [WM_変形労働ﾊﾟﾀｰﾝ選択].[作成日時]
     * @return int
     * @throws AspitException DBエラー発生時
     */
    private function deleteWorkByKey(string $createDateTime): int
    {
        //SQL構築
        $sql = <<<SQL
DELETE FROM [dbo].[WM_変形労働ﾊﾟﾀｰﾝ選択]
 WHERE [dbo].[WM_変形労働ﾊﾟﾀｰﾝ選択].[作成日時] = :createDateTime
 AND [dbo].[WM_変形労働ﾊﾟﾀｰﾝ選択].[AspitID] = :aspitID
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
     * [M_変形労働ﾊﾟﾀｰﾝ選択]に対する検索条件を使用した[WM_変形労働ﾊﾟﾀｰﾝ選択]レコード登録処理
     *
     * @param string $createDateTime [WM_変形労働ﾊﾟﾀｰﾝ選択].[作成日時]
     * @param array  $criteria       検索条件
     *                               [
     *                               'createDateTime'    => '作成日時',
     *                               'gyotaiCode'        => '業態CD',
     *                               'tenpoCodeFrom'     => '店舗CD（FROM）',
     *                               'tenpoCodeTo'       => '店舗CD（TO）',
     *                               'tenpoCodeMethod'   => '店舗CD指定方法',
     *                               'tenpoName'         => '店舗名',
     *                               'tenpoNameMethod'   => '店舗名指定方法',
     *                               'baseDate'          => '基点日'
     *                               ]     * @return int
     * @throws AspitException DBエラー発生時
     */
    private function insertWorkByCriteria(string $createDateTime, array $criteria): int
    {
        $this->_paramArray = ['num' => [], 'str' => []];
        //SQL構築
        $sql = '';
        $sql .= ' INSERT INTO';
        $sql .= ' [WM_変形労働ﾊﾟﾀｰﾝ選択] (';
        $sql .= ' 作成日時';
        $sql .= ' , AspitID';
        $sql .= ' , 企業CD';
        $sql .= ' , 業態CD';
        $sql .= ' , 店舗CD';
        $sql .= ' , 表示名称';
        $sql .= ' , 設定企業CD';
        $sql .= ' , 変形労働ﾊﾟﾀｰﾝCD';
        $sql .= ' , 更新対象ﾌﾗｸﾞ';
        $sql .= ' , 行番号';
        $sql .= ' )';
        $sql .= ' SELECT';
        $sql .= '      :createDateTime AS [作成日時]';
        $sql .= '     ,:aspitID AS [AspitID]';
        $sql .= '     ,[企業CD]';
        $sql .= '     ,[業態CD]';
        $sql .= '     ,[店舗CD]';
        $sql .= '     ,[表示名称]';
        $sql .= '     ,[設定企業CD]';
        $sql .= '     ,[変形労働ﾊﾟﾀｰﾝCD]';
        $sql .= '     ,0 AS [更新対象ﾌﾗｸﾞ]';
        $sql .= '     ,ROW_NUMBER() OVER (ORDER BY 企業CD, 業態CD, 店舗CD) AS 行番号';
        $sql .= ' FROM';
        //企業設定
        $sql .= '     (';
        $sql .= '         SELECT';
        $sql .= '              TBL_企業.企業CD';
        $sql .= '             ,TBL_企業.業態CD';
        $sql .= '             ,TBL_企業.店舗CD';
        $sql .= '             ,表示名称';
        $sql .= '             ,ISNULL(TBL_企業.企業CD, 0) AS 設定企業CD';
        $sql .= '             ,ISNULL(M_変形労働ﾊﾟﾀｰﾝ.変形労働ﾊﾟﾀｰﾝCD, 0) AS 変形労働ﾊﾟﾀｰﾝCD';
        $sql .= '         FROM';
        $sql .= '         (';
        $sql .= '             SELECT';
        $sql .= '                  :kigyoCode_1 AS 企業CD ';
        $this->_paramArray['int']['kigyoCode_1'] = $this->getAspitSession()->workComCode();
        $sql .= '                 ,0 AS 業態CD';
        $sql .= '                 ,0 AS 店舗CD';
        $sql .= "                 ,'企業基本設定' AS 表示名称";
        $sql .= '             WHERE EXISTS';
        $sql .= '                 (';
        $sql .= '                     SELECT *';
        $sql .= '                     FROM';
        $sql .= '                     (';
        $sql .= $this->getSelectedTenpoSubQuery(FcMode::NORMAL, TenpoKubun::ALL, $criteria['baseDate'], 'prefix1');
        $sql .= '                     ) AS WK_店舗存在';
        $sql .= '                     INNER JOIN M_店舗 WITH(NOLOCK)';
        $sql .= '                     ON';
        $sql .= '                         M_店舗.企業CD = WK_店舗存在.企業CD';
        $sql .= '                     AND M_店舗.店舗CD = WK_店舗存在.店舗CD';
        $sql .= '                     INNER JOIN M_業態 WITH(NOLOCK)';
        $sql .= '                     ON';
        $sql .= '                         M_業態.企業CD = M_店舗.企業CD';
        $sql .= '                     AND M_業態.業態CD = M_店舗.業態CD';
        $sql .= '                     WHERE';
        $sql .= '                         M_店舗.企業CD = :kigyoCode_2 ';
        $this->_paramArray['int']['kigyoCode_2'] = $this->getAspitSession()->workComCode();
        $sql .= ' %%REPLACE_CRITERIA_1';
        $sql .= '                 )';
        $sql .= '         ) AS TBL_企業';
        $sql .= '         LEFT JOIN M_変形労働ﾊﾟﾀｰﾝ WITH(NOLOCK)';
        $sql .= '         ON';
        $sql .= '             TBL_企業.企業CD = M_変形労働ﾊﾟﾀｰﾝ.企業CD';
        $sql .= '         AND M_変形労働ﾊﾟﾀｰﾝ.変形労働ﾊﾟﾀｰﾝCD = 0';
        //業態設定
        $sql .= '         UNION ALL';
        $sql .= '         SELECT';
        $sql .= '              TBL_企業.企業CD';
        $sql .= '             ,TBL_企業.業態CD';
        $sql .= '             ,TBL_企業.店舗CD';
        $sql .= '             ,表示名称';
        $sql .= '             ,ISNULL(設定企業CD,TBL_企業.企業CD) AS 設定企業CD';
        $sql .= '             ,ISNULL(M_変形労働ﾊﾟﾀｰﾝ選択.変形労働ﾊﾟﾀｰﾝCD, -1) AS 変形労働ﾊﾟﾀｰﾝCD';
        $sql .= '         FROM';
        $sql .= '         (';
        $sql .= '             SELECT';
        $sql .= '                  M_業態.企業CD';
        $sql .= '                 ,M_業態.業態CD';
        $sql .= '                 ,0 AS 店舗CD';
        $sql .= '                 ,業態名称 AS 表示名称';
        $sql .= '              FROM M_業態 WITH(NOLOCK)';
        $sql .= '             WHERE';
        $sql .= '                 M_業態.企業CD = :kigyoCode_3 ';
        $this->_paramArray['int']['kigyoCode_3'] = $this->getAspitSession()->workComCode();
        $sql .= '             AND EXISTS';
        $sql .= '                 (';
        $sql .= '                     SELECT *';
        $sql .= '                     FROM (';
        $sql .= $this->getSelectedTenpoSubQuery(FcMode::NORMAL, TenpoKubun::ALL, $criteria['baseDate'], 'prefix2');
        $sql .= '                     ) AS WK_店舗';
        $sql .= '                     INNER JOIN M_店舗 WITH(NOLOCK)';
        $sql .= '                     ON';
        $sql .= '                         M_店舗.企業CD = WK_店舗.企業CD';
        $sql .= '                     AND M_店舗.店舗CD = WK_店舗.店舗CD';
        $sql .= '                     WHERE';
        $sql .= '                         WK_店舗.企業CD=M_業態.企業CD';
        $sql .= '                     AND  M_店舗.業態CD=M_業態.業態CD';
        $sql .= ' %%REPLACE_CRITERIA_2';
        $sql .= '                 )';
        $sql .= '         ) AS TBL_企業';
        $sql .= '         LEFT JOIN M_変形労働ﾊﾟﾀｰﾝ選択 WITH(NOLOCK)';
        $sql .= '         ON';
        $sql .= '             TBL_企業.企業CD = M_変形労働ﾊﾟﾀｰﾝ選択.企業CD';
        $sql .= '         AND TBL_企業.業態CD = M_変形労働ﾊﾟﾀｰﾝ選択.業態CD';
        $sql .= '         AND M_変形労働ﾊﾟﾀｰﾝ選択.店舗CD = 0';
        $sql .= '         LEFT JOIN M_変形労働ﾊﾟﾀｰﾝ WITH(NOLOCK)';
        $sql .= '         ON';
        $sql .= '             TBL_企業.企業CD = M_変形労働ﾊﾟﾀｰﾝ.企業CD';
        $sql .= '         AND M_変形労働ﾊﾟﾀｰﾝ選択.変形労働ﾊﾟﾀｰﾝCD = M_変形労働ﾊﾟﾀｰﾝ.変形労働ﾊﾟﾀｰﾝCD';
        //店舗設定
        $sql .= '         UNION ALL';
        $sql .= '         SELECT';
        $sql .= '              TBL_企業.企業CD';
        $sql .= '             ,TBL_企業.業態CD';
        $sql .= '             ,TBL_企業.店舗CD';
        $sql .= '             ,表示名称';
        $sql .= '             ,ISNULL(設定企業CD,TBL_企業.企業CD) AS 設定企業CD';
        $sql .= '             ,ISNULL(M_変形労働ﾊﾟﾀｰﾝ選択.変形労働ﾊﾟﾀｰﾝCD, -1) AS 変形労働ﾊﾟﾀｰﾝCD';
        $sql .= '         FROM';
        $sql .= '         (';
        $sql .= '             SELECT';
        $sql .= '                  M_店舗.企業CD';
        $sql .= '                 ,M_店舗.業態CD';
        $sql .= '                 ,M_店舗.店舗CD';
        $sql .= '                 ,M_店舗.店舗名称 AS 表示名称';
        $sql .= '             FROM';
        $sql .= '             (';
        $sql .= $this->getSelectedTenpoSubQuery(FcMode::NORMAL, TenpoKubun::ALL, $criteria['baseDate'], 'prefix3');
        $sql .= '             ) AS WK_店舗存在';
        $sql .= '             INNER JOIN M_店舗 WITH(NOLOCK)';
        $sql .= '             ON';
        $sql .= '                 M_店舗.企業CD = WK_店舗存在.企業CD';
        $sql .= '             AND M_店舗.店舗CD = WK_店舗存在.店舗CD';
        $sql .= '             INNER JOIN M_業態 WITH(NOLOCK)';
        $sql .= '             ON';
        $sql .= '                 M_業態.企業CD = M_店舗.企業CD';
        $sql .= '             AND M_業態.業態CD = M_店舗.業態CD';
        $sql .= '             WHERE';
        $sql .= '                 M_店舗.企業CD = :kigyoCode_4 ';
        $this->_paramArray['int']['kigyoCode_4'] = $this->getAspitSession()->workComCode();
        $sql .= ' %%REPLACE_CRITERIA_3';
        $sql .= '         ) AS TBL_企業';
        $sql .= '         LEFT JOIN M_変形労働ﾊﾟﾀｰﾝ選択 WITH(NOLOCK)';
        $sql .= '         ON';
        $sql .= '             TBL_企業.企業CD = M_変形労働ﾊﾟﾀｰﾝ選択.企業CD';
        $sql .= '         AND TBL_企業.店舗CD = M_変形労働ﾊﾟﾀｰﾝ選択.店舗CD';
        $sql .= '         AND M_変形労働ﾊﾟﾀｰﾝ選択.業態CD = 0';
        $sql .= '         AND TBL_企業.企業CD = M_変形労働ﾊﾟﾀｰﾝ選択.設定企業CD';
        $sql .= '         LEFT JOIN M_変形労働ﾊﾟﾀｰﾝ WITH(NOLOCK)';
        $sql .= '         ON TBL_企業.企業CD = M_変形労働ﾊﾟﾀｰﾝ.企業CD';
        $sql .= '         AND M_変形労働ﾊﾟﾀｰﾝ選択.変形労働ﾊﾟﾀｰﾝCD = M_変形労働ﾊﾟﾀｰﾝ.変形労働ﾊﾟﾀｰﾝCD';
        $sql .= '         AND ISNULL(M_変形労働ﾊﾟﾀｰﾝ選択.変形労働ﾊﾟﾀｰﾝCD,0) = M_変形労働ﾊﾟﾀｰﾝ.変形労働ﾊﾟﾀｰﾝCD';
        $sql .= '     ) 取得データ ';
        $sql = $this->getSqlReplacedByCriteria($sql, $criteria);

        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $this->bindSelectedTenpoValue($stmt, FcMode::NORMAL, TenpoKubun::ALL, $criteria['baseDate'], 'prefix1');
        $this->bindSelectedTenpoValue($stmt, FcMode::NORMAL, TenpoKubun::ALL, $criteria['baseDate'], 'prefix2');
        $this->bindSelectedTenpoValue($stmt, FcMode::NORMAL, TenpoKubun::ALL, $criteria['baseDate'], 'prefix3');
        $stmt->bindStrValue('createDateTime', $createDateTime);
        $stmt->bindStrValue('aspitID', $this->getAspitID());
        foreach ($this->_paramArray['int'] as $key => $value) {
            $stmt->bindintValue($key, $value);
        }
        foreach ($this->_paramArray['str'] as $key => $value) {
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
        $replaceSql = ['1' => '', '2' => '', '3' => ''];
        for ($i = 1; $i <= 3; $i++) {
            //業態CD
            if ($criteria['gyotaiCode'] !== '0') {
                $replaceSql[$i] .= " AND M_業態.企業CD = :kigyoCode_c_{$i} AND M_業態.業態CD = :gyotaiCode_c_{$i} ";
                $this->_paramArray['int']["kigyoCode_c_{$i}"] = $this->getAspitSession()->workComCode();
                $this->_paramArray['int']["gyotaiCode_c_{$i}"] = $criteria['gyotaiCode'];
            }
            //店舗CD
            if ($criteria['tenpoCodeFrom'] !== '') {
                if ($criteria['tenpoCodeMethod'] === CodeMethod::VALUE) {
                    $replaceSql[$i] .= " AND M_店舗.店舗CD = :tenpoCodeFrom_c_{$i} ";
                    $this->_paramArray['int']["tenpoCodeFrom_c_{$i}"] = $criteria['tenpoCodeFrom'];
                } else {
                    $replaceSql[$i] .= " AND M_店舗.店舗CD >= :tenpoCodeFrom_c_{$i} ";
                    $this->_paramArray['int']["tenpoCodeFrom_c_{$i}"] = $criteria['tenpoCodeFrom'];
                }
            }
            if ($criteria['tenpoCodeTo'] !== '') {
                if ($criteria['tenpoCodeMethod'] === CodeMethod::RANGE) {
                    $replaceSql[$i] .= " AND M_店舗.店舗CD <= :tenpoCodeTo_c_{$i} ";
                    $this->_paramArray['int']["tenpoCodeTo_c_{$i}"] = $criteria['tenpoCodeTo'];
                }
            }
            //店舗名
            if ($criteria['tenpoName'] !== '') {
                switch ($criteria['tenpoNameMethod']) {
                    case NameMethod::FUZZY_SEARCH:
                        //店舗名：部分一致
                        $replaceSql[$i] .= " AND M_店舗.店舗名称 LIKE :tenpoName_c_{$i} ";
                        $this->_paramArray['str']["tenpoName_c_{$i}"] = $this->formatToFuzzySearch($criteria['tenpoName']);
                        break;
                    case NameMethod::EXACT_MATCH:
                        //店舗名：完全一致
                        $replaceSql[$i] .= " AND M_店舗.店舗名称 = :tenpoName_c_{$i} ";
                        $this->_paramArray['str']["tenpoName_c_{$i}"] = $criteria['tenpoName'];
                        break;
                    case NameMethod::FORWARD_MATCH:
                        //店舗名：前方一致
                        $replaceSql[$i] .= " AND M_店舗.店舗名称 LIKE :tenpoName_c_{$i} ";
                        $this->_paramArray['str']["tenpoName_c_{$i}"] = $this->formatToForwardMatch($criteria['tenpoName']);
                        break;
                    case NameMethod::BACKWARD_MATCH:
                        //店舗名：後方一致
                        $replaceSql[$i] .= " AND M_店舗.店舗名称 LIKE :tenpoName_c_{$i} ";
                        $this->_paramArray['str']["tenpoName_c_{$i}"] = $this->formatToBackwardMatch($criteria['tenpoName']);
                        break;
                }
            }
            $sql = str_replace("%%REPLACE_CRITERIA_{$i}", $replaceSql[$i], $sql);
        }

        return $sql;
    }

    /**
     * 明細データによる[WM_変形労働ﾊﾟﾀｰﾝ選択]更新処理。
     *
     * @param string $createDateTime [WM_変形労働ﾊﾟﾀｰﾝ選択].[作成日時]
     * @param array  $data           明細データ
     * @return int
     * @throws AspitException DBエラー発生時
     */
    public function updateWorkByMeisaiData(string $createDateTime, array $data): int
    {
        $maxKey = (int)$data['key'];
        $result = 0;
        for ($key = 0; $key <= $maxKey; $key++) {
            if (isset($data['hidIsChangeFlg_' . $key]) && $data['hidIsChangeFlg_' . $key] === '1') {
                //デフォルト値をマージ
                $data += [
                    'selectPattern_' . $key => 0,
                ];
                //入力値の取得
                $selectPatternCode = $data['selectPattern_' . $key];
                $gyotaiCode = $data['hidGyotaiCode_' . $key];
                $tenpoCode = $data['hidTenpoCode_' . $key];

                //SQL構築
                $sql = <<<SQL
UPDATE [WM_変形労働ﾊﾟﾀｰﾝ選択] SET
 [変形労働ﾊﾟﾀｰﾝCD] = :selectPatternCode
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
     * [WM_変形労働ﾊﾟﾀｰﾝ選択]レコード取得処理（ページネーションあり）。
     *
     * @param string     $createDateTime [WM_変形労働ﾊﾟﾀｰﾝ選択].[作成日時]
     * @param PagingItem $pagingData     ページネーション用
     * @return PagingItem
     * @throws AspitException DBエラー発生時および、他ユーザ更新時
     */
    public function selectWorkPagingItem(string $createDateTime, PagingItem $pagingData): PagingItem
    {
        //SQL構築
        $sql = <<<SQL
SELECT
  作成日時
  , AspitID
  , 企業CD
  , 業態CD
  , 店舗CD
  , 表示名称
  , 設定企業CD
  , 変形労働ﾊﾟﾀｰﾝCD
  , 更新対象ﾌﾗｸﾞ
  , 行番号
FROM WM_変形労働ﾊﾟﾀｰﾝ選択 WITH(NOLOCK)
WHERE 作成日時 = :createDateTime
AND AspitID = :aspitID
SQL;

        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindStrValue('createDateTime', $createDateTime);
        $stmt->bindStrValue('aspitID', $this->getAspitID());
        return $stmt->selectPageData($pagingData);
    }

    /**
     * [WM_変形労働ﾊﾟﾀｰﾝ選択]を元にしたレコード更新処理。
     *
     * @param string $createDateTime [WM_変形労働ﾊﾟﾀｰﾝ選択].[作成日時]
     * @param string $userId         [M_変形労働ﾊﾟﾀｰﾝ選択].[ﾕｰｻﾞID]
     * @param string $updateDateTime [M_変形労働ﾊﾟﾀｰﾝ選択].[更新日付]
     * @return int
     * @throws AspitException DBエラー発生時および、他ユーザ更新時
     */
    public function updateTranByWork(string $createDateTime, string $userId, string $updateDateTime): int
    {
        //他ユーザ更新チェック
        $this->logger->debug('Tmfl22Dao->updateByWork：他ユーザ更新チェック');
        //SQL構築
        $sql = <<<SQL
SELECT
 COUNT(*) AS 件数
 FROM [M_変形労働ﾊﾟﾀｰﾝ選択] WITH(NOLOCK)
 WHERE [更新日付] > :updateDateTime
 AND EXISTS 
(SELECT * FROM [WM_変形労働ﾊﾟﾀｰﾝ選択] WITH(NOLOCK)
 WHERE [WM_変形労働ﾊﾟﾀｰﾝ選択].[作成日時] = :createDateTime
 AND [WM_変形労働ﾊﾟﾀｰﾝ選択].[AspitID] = :aspitID
 AND [WM_変形労働ﾊﾟﾀｰﾝ選択].[企業CD] = [M_変形労働ﾊﾟﾀｰﾝ選択].[企業CD]
 AND CASE WHEN WM_変形労働ﾊﾟﾀｰﾝ選択.店舗CD <> 0 THEN 0 ELSE WM_変形労働ﾊﾟﾀｰﾝ選択.業態CD END = M_変形労働ﾊﾟﾀｰﾝ選択.業態CD
 AND [WM_変形労働ﾊﾟﾀｰﾝ選択].[店舗CD] = [M_変形労働ﾊﾟﾀｰﾝ選択].[店舗CD]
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
        //SQL構築
        $sql = <<<SQL
INSERT INTO [M_履歴_変形労働ﾊﾟﾀｰﾝ選択] (
 [変更日付]
 ,[企業CD]
 ,[業態CD]
 ,[店舗CD]
 ,[設定企業CD]
 ,[変形労働ﾊﾟﾀｰﾝCD]
 ,[ﾕｰｻﾞID]
 ,[更新日付]
 )
 SELECT
  :updateDate AS 変更日付
  , [M_変形労働ﾊﾟﾀｰﾝ選択].[企業CD]
  , [M_変形労働ﾊﾟﾀｰﾝ選択].[業態CD]
  , [M_変形労働ﾊﾟﾀｰﾝ選択].[店舗CD]
  , [M_変形労働ﾊﾟﾀｰﾝ選択].[設定企業CD]
  , [M_変形労働ﾊﾟﾀｰﾝ選択].[変形労働ﾊﾟﾀｰﾝCD]
  , [M_変形労働ﾊﾟﾀｰﾝ選択].[ﾕｰｻﾞID]
  , [M_変形労働ﾊﾟﾀｰﾝ選択].[更新日付]
 FROM [M_変形労働ﾊﾟﾀｰﾝ選択] WITH(NOLOCK)
 INNER JOIN [WM_変形労働ﾊﾟﾀｰﾝ選択] WITH(NOLOCK)
 ON [WM_変形労働ﾊﾟﾀｰﾝ選択].[企業CD] = [M_変形労働ﾊﾟﾀｰﾝ選択].[企業CD]
 AND [WM_変形労働ﾊﾟﾀｰﾝ選択].[店舗CD] = [M_変形労働ﾊﾟﾀｰﾝ選択].[店舗CD]
 WHERE [M_変形労働ﾊﾟﾀｰﾝ選択].[企業CD] = :kigyoCode
 AND [WM_変形労働ﾊﾟﾀｰﾝ選択].AspitId = :aspitId
 AND [WM_変形労働ﾊﾟﾀｰﾝ選択].作成日時 = :createDatetime
 AND [WM_変形労働ﾊﾟﾀｰﾝ選択].更新対象ﾌﾗｸﾞ = 1
SQL;

        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindStrValue('updateDate', $updateDateTime);
        $stmt->bindStrValue('kigyoCode', $this->getAspitSession()->workComCode());
        $stmt->bindStrValue('aspitId', $this->getAspitID());
        $stmt->bindStrValue('createDatetime', $createDateTime);
        //INSERT実行
        $stmt->executeSql();
        $stmt = NULL;
        //レコード削除処理
        $this->logger->debug('Tmfl22Dao->updateByWork：レコード削除処理');
        //SQL構築
        $sql = <<<SQL
DELETE FROM [dbo].[M_変形労働ﾊﾟﾀｰﾝ選択] 
 WHERE EXISTS 
(SELECT * FROM [WM_変形労働ﾊﾟﾀｰﾝ選択] WITH(NOLOCK)
 WHERE [WM_変形労働ﾊﾟﾀｰﾝ選択].[作成日時] = :createDateTime
 AND [WM_変形労働ﾊﾟﾀｰﾝ選択].[AspitID] = :aspitID
 AND [WM_変形労働ﾊﾟﾀｰﾝ選択].[更新対象ﾌﾗｸﾞ] = 1
 AND [WM_変形労働ﾊﾟﾀｰﾝ選択].[企業CD] = [dbo].[M_変形労働ﾊﾟﾀｰﾝ選択].[企業CD]
 AND CASE WHEN WM_変形労働ﾊﾟﾀｰﾝ選択.店舗CD <> 0 THEN 0 ELSE WM_変形労働ﾊﾟﾀｰﾝ選択.業態CD END = [dbo].M_変形労働ﾊﾟﾀｰﾝ選択.業態CD
 AND [WM_変形労働ﾊﾟﾀｰﾝ選択].[店舗CD] = [dbo].[M_変形労働ﾊﾟﾀｰﾝ選択].[店舗CD]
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
        $this->logger->debug('Tmfl22Dao->updateByWork：レコード更新処理');
        //SQL構築
        $sql = <<<SQL
INSERT INTO M_変形労働ﾊﾟﾀｰﾝ選択 (
企業CD
, 業態CD
, 店舗CD
, 設定企業CD
, 変形労働ﾊﾟﾀｰﾝCD
, ﾕｰｻﾞID
, 更新日付
)
SELECT
企業CD
, CASE WHEN 店舗CD = 0 THEN 業態CD ELSE 0 END AS 業態CD
, 店舗CD
, :kigyoCode AS 設定企業CD
, 変形労働ﾊﾟﾀｰﾝCD
, :userId AS ﾕｰｻﾞID
, :updateDate AS 更新日付
FROM WM_変形労働ﾊﾟﾀｰﾝ選択 WITH(NOLOCK)
WHERE AspitId = :aspitId
AND 作成日時 = :createDatetime
AND 更新対象ﾌﾗｸﾞ = 1
AND 変形労働ﾊﾟﾀｰﾝCD <> -1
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
     * [M_変形労働ﾊﾟﾀｰﾝ]のリストを取得
     * ※セレクトボックス用にKey-Valueで取得
     *
     * @return array
     * @throws \App\Common\Exception\AspitDatabaseArgumentException
     * @throws \App\Common\Exception\AspitDatabaseException
     */
    public function selectChangeWorkPatternList()
    {
        $sql = <<<SQL
SELECT
  変形労働ﾊﾟﾀｰﾝCD
  , 変形労働ﾊﾟﾀｰﾝ名称
FROM M_変形労働ﾊﾟﾀｰﾝ WITH(NOLOCK)
WHERE
  企業CD = :kigyoCode
SQL;

        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindIntValue('kigyoCode', $this->getAspitSession()->workComCode());
        return $stmt->selectKeyValueData();
    }
}