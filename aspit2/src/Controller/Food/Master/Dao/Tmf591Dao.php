<?php
/**
 * Aspit
 */
declare(strict_types=1);

namespace App\Controller\Food\Master\Dao;

//インポート
use App\Common\Dao\AspitStatement;
use App\Common\Dao\Food\BaseAspitFoodDao;
use App\Common\Enum\ConnectionNo;
use App\Common\Enum\Food\FcMode;
use App\Common\Enum\Food\KigyoTenpoSelection;
use App\Common\Enum\Food\TenpoKubun;
use App\Common\Exception\AspitDatabaseException;
use App\Common\Exception\AspitNoRecordException;
use App\Common\Item\AspitItem;
use App\Common\Item\PagingItem;
use App\Common\Utility\DateTimeUtility;


/**
 * 「勤怠基本マスタ　時間帯設定」画面のDAOクラス。
 *
 * @category DataAccessObject
 * @version  Rev 18.8.3   No.17_088 勤怠大改修PJ_2次 新規作成 by 力久
 * @version  Rev 20.6.30  No.167 【保守】勤怠一覧表で人件費が表示されない（月給）(help-5716) by 松尾
 * @version  Rev 21.12.7  No.310 【保守】単価時間帯設定で「データの取得に失敗しました」となる(help-7303) by 松尾
 * @version  Rev 22.1.21  No.324 【保守】単価時間帯設定を新規登録しようとするとエラーとなる不具合(help-7438) by 松尾
 */
class Tmf591Dao extends BaseAspitFoodDao
{

    const BIND_MODE_UPDATE       = "1"; //更新
    const BIND_MODE_RE_CALCULATE = "2"; //再計算対象

    private const RE_CALCULATE_KUBUN_PERSONAL_COST = '1'; //再計算対象 人件費

    /**
     * コンストラクタ。
     *
     * @param AspitItem $info Aspit基盤情報。
     */
    public function __construct(AspitItem $info)
    {
        parent::__construct($info, ConnectionNo::KINTAI);
    }

#region 検索レイヤ

    /**
     * @param array      $criteria
     * @param PagingItem $pagingData
     * @return PagingItem
     * @throws AspitDatabaseException
     */
    public function selectSearchLayerPageData(array $criteria, PagingItem $pagingData): PagingItem
    {
        //条件のデフォルト値をマージ
        $criteria += [
            'fcmode'        => FcMode::NORMAL,
            'kigyoTenpo'    => KigyoTenpoSelection::KIGYO_SELECTION,
            'tenpoKubun'    => TenpoKubun::ALL,
            'baseDate'      => date_create('now')->format(DateTimeUtility::DATE),
            'codeFrom'      => 0,
            'codeTo'        => 9999,
            'name'          => '',
            'kigyoCode'     => 0,
            'settingMethod' => 3,
        ];

        //条件の詳細確認
        //・コード（From・To）
        $criteria['codeFrom'] = ctype_digit($criteria['codeFrom']) ? (int)$criteria['codeFrom'] : 0;
        $criteria['codeTo'] = ctype_digit($criteria['codeTo']) ? (int)$criteria['codeTo'] : 9999;

        $sql = '';
        $sql .= ' SELECT *  ';
        $sql .= ' FROM ( ';
        //企業設定

        $sql .= ' SELECT ';
        $sql .= '  M_企業.[企業CD] ';
        $sql .= ' , 0 AS [店舗CD] ';
        $sql .= ' , \'\' AS [店舗名称] ';
        $sql .= ' , 0 AS [業態CD] ';
        $sql .= ' , 0 AS [地区CD] ';
        $sql .= ' , \'\' AS 業態名称 ';
        $sql .= ' , \'\' AS 地区名称 ';
        $sql .= ' , CASE WHEN ISNULL(対象設定.企業CD, 0) = 0 THEN 0 ELSE 1 END AS 設定フラグ ';
        $sql .= ' , 4 AS 企業業態店舗区分 '; //企業設定
        $sql .= ' FROM M_企業 WITH(NOLOCK) ';
        $sql .= ' LEFT JOIN M_単価時間設定 AS 対象設定 WITH(NOLOCK) ';
        $sql .= ' ON 対象設定.企業CD = M_企業.企業CD ';
        $sql .= ' AND 対象設定.店舗CD = 0 ';
        $sql .= ' AND 対象設定.業態CD = 0 ';
        $sql .= ' AND 対象設定.適用区分 = 0 ';
        $sql .= ' WHERE M_企業.企業CD = :tenpoSearchKigyoCode4 ';

        $sql .= ' UNION ';

        if ($criteria['displayOrder'] === '1') {
            //業態設定
            $sql .= ' SELECT ';
            $sql .= '  M_企業.[企業CD] ';
            $sql .= ' , 0 AS [店舗CD] ';
            $sql .= ' , \'\' AS [店舗名称] ';
            $sql .= ' ,[M_業態].[業態CD] ';
            $sql .= ' , 0 AS [地区CD] ';
            $sql .= ' ,ISNULL([M_業態].[業態名称], \'\') AS 業態名称 ';
            $sql .= ' , \'\' AS 地区名称 ';
            $sql .= ' , CASE WHEN ISNULL(対象設定.企業CD, 0) = 0 THEN 0 ELSE 1 END AS 設定フラグ ';
            $sql .= ' , 1 AS 企業業態店舗区分 '; //業態設定
            $sql .= ' FROM M_企業 WITH(NOLOCK) ';
            $sql .= ' INNER JOIN M_業態 WITH(NOLOCK) ';
            $sql .= ' ON M_業態.企業CD = M_企業.企業CD ';
            $sql .= ' LEFT JOIN M_単価時間設定 AS 対象設定 WITH(NOLOCK) ';
            $sql .= ' ON 対象設定.企業CD = M_業態.企業CD ';
            $sql .= ' AND 対象設定.店舗CD = 0 ';
            $sql .= ' AND 対象設定.業態CD = M_業態.業態CD ';
            $sql .= ' AND 対象設定.適用区分 = 0 ';

            $sql .= ' WHERE M_企業.企業CD = :tenpoSearchKigyoCode1 ';

            $sql .= '   AND EXISTS ( ';
            $sql .= '               SELECT 0 AS 企業CD, 0 AS 店舗CD, 0 AS 店舗区分, \'\' AS 店舗名称, 0 AS ソート用企業 '; //店舗置換用
            $sql .= '               AND [M_店舗].[店舗CD] BETWEEN :tenpoSearchCodeFrom1 AND :tenpoSearchCodeTo1 ';
            $sql .= '               AND [M_店舗].[店舗名称] LIKE :tenpoSearchNameLike1';
            $sql .= '               AND M_店舗.企業CD = M_業態.企業CD ';
            $sql .= '               AND M_店舗.業態CD = M_業態.業態CD) ';

            $sql .= ' UNION ';
        }

        //SQL構築
        $sql .= <<<SQL
SELECT
 [M_店舗].[企業CD]
,[M_店舗].[店舗CD]
,[M_店舗].[店舗名称]
,[M_店舗].[業態CD]
,[M_店舗].[地区CD]
,ISNULL([M_業態].[業態名称], '') AS 業態名称
,ISNULL([M_地区].[地区名称], '') AS 地区名称
,ISNULL(対象設定.設定フラグ, 0) AS 設定フラグ
, 3 AS 企業業態店舗区分
 FROM [M_店舗] WITH(NOLOCK) 
 INNER JOIN  
 (SELECT 0 AS 企業CD, 0 AS 店舗CD, 0 AS 店舗区分, '' AS 店舗名称, 0 AS ソート用企業) AS 抽出店舗
 ON 抽出店舗.[企業CD] = [M_店舗].[企業CD]
 AND 抽出店舗.[店舗CD] = [M_店舗].[店舗CD]
 LEFT JOIN M_業態 WITH(NOLOCK)
 ON M_業態.企業CD = M_店舗.企業CD
 AND M_業態.業態CD = M_店舗.業態CD
 LEFT JOIN M_地区 WITH(NOLOCK)
 ON M_地区.企業CD = M_店舗.企業CD
 AND M_地区.地区CD = M_店舗.地区CD
 LEFT JOIN
  (SELECT 0 AS 設定フラグ, 0 AS 企業CD, 0 AS 業態CD, 0 AS 店舗CD) AS 対象設定
 ON 対象設定.企業CD = [M_店舗].企業CD
 AND 対象設定.店舗CD = [M_店舗].店舗CD 
 AND 対象設定.業態CD = 0
 WHERE [M_店舗].[店舗CD] BETWEEN :tenpoSearchCodeFrom3 AND :tenpoSearchCodeTo3
 AND [M_店舗].[店舗名称] LIKE :tenpoSearchNameLike3
 AND [M_店舗].[企業CD] = :tenpoSearchKigyoCode3
 
SQL;
        $sql .= ' ) AS 全検索設定 ';
        $sql .= ' WHERE 1 = 1 ';
        $sql .= ' AND [全検索設定].[設定フラグ] IN (1, 0) ';

        $sql .= ' ORDER BY 全検索設定.[企業CD]';
        switch ($criteria['displayOrder']) {
            case '1':
                $sql .= ',全検索設定.[業態CD]';
                break;
            case '2':
                $sql .= ',全検索設定.[地区CD]';
                break;
        }
        $sql .= ',全検索設定.[店舗CD]';

        //抽出店舗　置換処理
        $search = '(SELECT 0 AS 企業CD, 0 AS 店舗CD, 0 AS 店舗区分, \'\' AS 店舗名称, 0 AS ソート用企業) AS 抽出店舗';
        $replace = '(' . $this->getSelectedTenpoSubQuery_kigyo($criteria['fcmode'], $criteria['tenpoKubun'], $criteria['baseDate'], 'prefix3') . ') AS 抽出店舗';
        $sql = str_replace($search, $replace, $sql);

        if ($criteria['displayOrder'] === '1') { //業態
            $search = 'SELECT 0 AS 企業CD, 0 AS 店舗CD, 0 AS 店舗区分, \'\' AS 店舗名称, 0 AS ソート用企業';
            $replace = $this->getSelectedTenpoSubQuery_kigyo($criteria['fcmode'], $criteria['tenpoKubun'], $criteria['baseDate'], 'prefix1');
            $sql = str_replace($search, $replace, $sql);
        }

        //検索名称　置換処理※なければ条件削除
        if ($criteria['name'] === '') {
            $sql = str_replace(' AND [M_店舗].[店舗名称] LIKE :tenpoSearchNameLike1', '', $sql);
            $sql = str_replace(' AND [M_店舗].[店舗名称] LIKE :tenpoSearchNameLike3', '', $sql);
        }

        //設定対象　置換処理
        $search = '(SELECT 0 AS 設定フラグ, 0 AS 企業CD, 0 AS 業態CD, 0 AS 店舗CD) AS 対象設定';
        $replace = '(' . $this->getTenpoSettingSubQuery() . ') AS 対象設定';
        $sql = str_replace($search, $replace, $sql);

        //設定対象ありなし条件　置換処理
        $search = 'AND [全検索設定].[設定フラグ] IN (1, 0)';
        switch ($criteria['settingMethod']) {
            case '1':
                $replace = 'AND [全検索設定].[設定フラグ]= 1 ';
                break;
            case '2':
                $replace = 'AND [全検索設定].[設定フラグ] = 0 ';
                break;
            default:
                $replace = '';
                break;
        }
        $sql = str_replace($search, $replace, $sql);
        //プリペアドステートメント
        $stmt = $this->prepare($sql);

        $stmt->bindIntValue('tenpoSearchCodeFrom3', $criteria['codeFrom']); //店舗
        $stmt->bindIntValue('tenpoSearchCodeTo3', $criteria['codeTo']); //店舗
        if ($criteria['displayOrder'] === '1') {
            $stmt->bindIntValue('tenpoSearchCodeFrom1', $criteria['codeFrom']); //業態
            $stmt->bindIntValue('tenpoSearchCodeTo1', $criteria['codeTo']); //業態
        }

        if ($criteria['name'] !== '') {
            if ($criteria['displayOrder'] === '1') {
                $stmt->bindStrValue('tenpoSearchNameLike1', $criteria['name']); //業態
            }
            $stmt->bindStrValue('tenpoSearchNameLike3', $criteria['name']); //店舗
        }

        if ($criteria['kigyoCode'] !== 0) {
            $stmt->bindIntValue('tenpoSearchKigyoCode4', $criteria['kigyoCode']); //企業
            if ($criteria['displayOrder'] === '1') {
                $stmt->bindIntValue('tenpoSearchKigyoCode1', $criteria['kigyoCode']); //業態
            }
            $stmt->bindIntValue('tenpoSearchKigyoCode3', $criteria['kigyoCode']); //店舗
        }

        $this->bindSelectedTenpoValue($stmt, $criteria['fcmode'], $criteria['tenpoKubun'], $criteria['baseDate'], 'prefix3');

        if ($criteria['displayOrder'] === '1') { //業態
            $this->bindSelectedTenpoValue($stmt, $criteria['fcmode'], $criteria['tenpoKubun'], $criteria['baseDate'], 'prefix1');
        }
        //複数項目取得
        return $stmt->selectPageData($pagingData);
    }

    /**
     * 店舗設定存在確認用サブクエリ
     *
     * @return string
     */
    public function getTenpoSettingSubQuery(): string
    {
        //・SQL構築
        $sql = ' SELECT CASE WHEN ISNULL(M_単価時間設定.企業CD , 0) = 0 THEN 0 ELSE 1 END AS 設定フラグ ';
        $sql .= '       , M_単価時間設定.企業CD ';
        $sql .= '       , M_単価時間設定.店舗CD ';
        $sql .= '       , M_単価時間設定.業態CD ';
        $sql .= ' FROM M_単価時間設定 WITH(NOLOCK) ';
        $sql .= '  GROUP BY ';
        $sql .= '   M_単価時間設定 . 企業CD ';
        $sql .= '   , M_単価時間設定 . 店舗CD ';
        $sql .= '   , M_単価時間設定 . 業態CD ';

        return $sql;
    }

#endregion

#region 単価時間設定一覧

    /**
     * 単価時間設定一覧取得
     *
     * @param string $gyotaiCode 業態CD
     * @param string $tenpoCode  店舗CD
     * @return array
     * @throws AspitDatabaseException
     */
    public function selectTankaTimeSettingList(string $gyotaiCode, string $tenpoCode)
    {
        //SQL構築
        $sql = <<<SQL
SELECT * FROM (
--===基本設定====
SELECT 
    M_企業.企業CD
  , ISNULL(M_業態.業態CD, 0) AS 業態CD
  , ISNULL(M_店舗.店舗CD, 0) AS 店舗CD
  , CASE WHEN ISNULL(M_店舗.店舗CD, 0) = 0 AND ISNULL(M_業態.業態CD, 0) = 0 THEN '企業基本設定'
         WHEN ISNULL(M_店舗.店舗CD, 0) = 0 AND ISNULL(M_業態.業態CD, 0) <> 0 THEN M_業態.業態名称
         ELSE M_店舗.店舗名称
    END AS 設定対象名称
  , ISNULL(M_単価時間設定.適用区分, 0) AS 適用区分
  , '基本設定' AS 適用区分名
  , '基本' AS 適用区分略称
  , ISNULL(M_単価時間設定.優先順位, 99) AS 優先順位
  , CASE WHEN ISNULL(M_単価時間設定.基本単価UP設定, 0) = 0 THEN '' ELSE CONVERT(VARCHAR,CONVERT(INT,M_単価時間設定.基本単価UP設定 * 100)) + '％UP' END AS 曜日単価乗算係数
  , CASE WHEN ISNULL(M_単価時間設定.基本単価UP設定, 0) = 0 THEN '' ELSE CONVERT(VARCHAR,CONVERT(INT,M_単価時間設定.基本単価UP設定)) + '円UP' END AS 曜日単価加算係数
  , ISNULL(M_単価時間設定.基本単価UP設定区分, 1) AS 曜日単価UP設定区分
  , ISNULL(M_単価時間設定.特定単価UP区分, 0) AS 特別単価UP適用
  , CASE WHEN ISNULL(M_単価時間設定.単価1開始時間, '') = '' THEN '' ELSE M_単価時間設定.単価1開始時間 + '～' END AS 時間帯単価開始時間1
  , ISNULL(M_単価時間設定.深夜区分1, 0) AS 深夜区分1
  , CASE WHEN ISNULL(M_単価時間設定.単価1UP設定, 0) = 0 THEN '' ELSE CONVERT(VARCHAR,CONVERT(INT,M_単価時間設定.単価1UP設定 * 100)) + '％UP' END AS 時間帯単価乗算係数1
  , CASE WHEN ISNULL(M_単価時間設定.単価1UP設定, 0) = 0 THEN '' ELSE CONVERT(VARCHAR,CONVERT(INT,M_単価時間設定.単価1UP設定)) + '円UP' END AS 時間帯単価加算係数1
  , ISNULL(M_単価時間設定.単価1UP設定区分, 1)AS 時間帯単価UP設定区分1
  , CASE WHEN ISNULL(M_単価時間設定.単価2開始時間, '') = '' THEN '' ELSE M_単価時間設定.単価2開始時間 + '～' END  AS 時間帯単価開始時間2
  , ISNULL(M_単価時間設定.深夜区分2, 0) AS 深夜区分2
  , CASE WHEN ISNULL(M_単価時間設定.単価2UP設定, 0) = 0 THEN '' ELSE CONVERT(VARCHAR,CONVERT(INT,M_単価時間設定.単価2UP設定 * 100)) + '％UP' END AS 時間帯単価乗算係数2
  , CASE WHEN ISNULL(M_単価時間設定.単価2UP設定, 0) = 0 THEN '' ELSE CONVERT(VARCHAR,CONVERT(INT,M_単価時間設定.単価2UP設定)) + '円UP' END AS 時間帯単価加算係数2
  , ISNULL(M_単価時間設定.単価2UP設定区分, 1)AS 時間帯単価UP設定区分2
  , CASE WHEN ISNULL(M_単価時間設定.単価3開始時間, '') = '' THEN '' ELSE M_単価時間設定.単価3開始時間 + '～' END  AS 時間帯単価開始時間3
  , ISNULL(M_単価時間設定.深夜区分3, 0) AS 深夜区分3
  , CASE WHEN ISNULL(M_単価時間設定.単価3UP設定, 0) = 0 THEN '' ELSE CONVERT(VARCHAR,CONVERT(INT,M_単価時間設定.単価3UP設定 * 100)) + '％UP' END AS 時間帯単価乗算係数3
  , CASE WHEN ISNULL(M_単価時間設定.単価3UP設定, 0) = 0 THEN '' ELSE CONVERT(VARCHAR,CONVERT(INT,M_単価時間設定.単価3UP設定)) + '円UP' END AS 時間帯単価加算係数3
  , ISNULL(M_単価時間設定.単価3UP設定区分, 1)AS 時間帯単価UP設定区分3
  , CASE WHEN ISNULL(M_単価時間設定.単価4開始時間, '') = '' THEN '' ELSE M_単価時間設定.単価4開始時間 + '～' END  AS 時間帯単価開始時間4
  , ISNULL(M_単価時間設定.深夜区分4, 0) AS 深夜区分4
  , CASE WHEN ISNULL(M_単価時間設定.単価4UP設定, 0) = 0 THEN '' ELSE CONVERT(VARCHAR,CONVERT(INT,M_単価時間設定.単価4UP設定 * 100)) + '％UP' END AS 時間帯単価乗算係数4
  , CASE WHEN ISNULL(M_単価時間設定.単価4UP設定, 0) = 0 THEN '' ELSE CONVERT(VARCHAR,CONVERT(INT,M_単価時間設定.単価4UP設定)) + '円UP' END AS 時間帯単価加算係数4
  , ISNULL(M_単価時間設定.単価4UP設定区分, 1)AS 時間帯単価UP設定区分4
  , CASE WHEN ISNULL(M_単価時間設定.残業UP設定, 0) = 0 THEN '' ELSE CONVERT(VARCHAR,CONVERT(INT,M_単価時間設定.残業UP設定 * 100)) + '％UP' END AS 残業単価乗算係数
  , CASE WHEN ISNULL(M_単価時間設定.残業UP設定, 0) = 0 THEN '' ELSE CONVERT(VARCHAR,CONVERT(INT,M_単価時間設定.残業UP設定)) + '円UP' END AS 残業単価加算係数
  , ISNULL(M_単価時間設定.残業UP設定区分, 1)AS 残業単価UP設定区分
  , ISNULL(M_単価時間設定.適用対象月曜, 0) AS 適用対象月曜
  , ISNULL(M_単価時間設定.適用対象火曜, 0) AS 適用対象火曜
  , ISNULL(M_単価時間設定.適用対象水曜, 0) AS 適用対象水曜
  , ISNULL(M_単価時間設定.適用対象木曜, 0) AS 適用対象木曜
  , ISNULL(M_単価時間設定.適用対象金曜, 0) AS 適用対象金曜
  , ISNULL(M_単価時間設定.適用対象土曜, 0) AS 適用対象土曜
  , ISNULL(M_単価時間設定.適用対象日曜, 0) AS 適用対象日曜
  , ISNULL(M_単価時間設定.適用対象祝前日, 0) AS 適用対象祝前日
  , ISNULL(M_単価時間設定.適用対象祝日, 0) AS 適用対象祝日
  ,(
    SELECT
      M_単価時間設定適用期間.適用開始日 + CASE WHEN 適用範囲区分 = 0 THEN '' ELSE ' ～ ' + M_単価時間設定適用期間.適用終了日 END + ','
    FROM M_単価時間設定適用期間 WITH(NOLOCK)
    WHERE
      M_単価時間設定.企業CD = M_単価時間設定適用期間.企業CD
      AND M_単価時間設定.店舗CD = M_単価時間設定適用期間.店舗CD
      AND M_単価時間設定.業態CD = M_単価時間設定適用期間.業態CD
      AND M_単価時間設定.適用区分 = M_単価時間設定適用期間.適用区分
    FOR XML PATH('')
  ) AS 適用対象期間
  , CASE WHEN ISNULL(M_単価時間設定.企業CD, 0) <> 0 
          THEN 1
          ELSE 0
    END AS 設定ﾌﾗｸﾞ
FROM M_企業 WITH(NOLOCK)
LEFT JOIN M_店舗 WITH(NOLOCK)
ON M_店舗.企業CD = M_企業.企業CD
AND M_店舗.店舗CD = :tenpoCode1
LEFT JOIN M_業態 WITH(NOLOCK)
ON M_業態.企業CD = M_企業.企業CD
AND M_業態.業態CD = :gyotaiCode1
LEFT JOIN M_単価時間設定 WITH(NOLOCK)
ON M_単価時間設定.企業CD = M_企業.企業CD
AND M_単価時間設定.業態CD = ISNULL(M_業態.業態CD, 0)
AND M_単価時間設定.店舗CD = ISNULL(M_店舗.店舗CD, 0)
AND M_単価時間設定.適用区分 = 0
WHERE M_企業.企業CD = :kigyoCode1

UNION

--====基本設定以外====
SELECT
  M_単価時間設定.企業CD
  , M_単価時間設定.業態CD
  , M_単価時間設定.店舗CD
  , CASE WHEN M_単価時間設定.店舗CD = 0 AND M_単価時間設定.業態CD = 0 THEN '企業基本設定'
         WHEN M_単価時間設定.店舗CD = 0 AND M_単価時間設定.業態CD <> 0 THEN M_業態.業態名称
         ELSE M_店舗.店舗名称
    END AS 設定対象名称
  , M_単価時間設定.適用区分
  , M_単価時間設定.適用区分名
  , M_単価時間設定.適用区分略称
  , M_単価時間設定.優先順位
  , CASE WHEN ISNULL(M_単価時間設定.基本単価UP設定, 0) = 0 THEN '' ELSE CONVERT(VARCHAR,CONVERT(INT,M_単価時間設定.基本単価UP設定 * 100)) + '％UP' END AS 曜日単価乗算係数
  , CASE WHEN ISNULL(M_単価時間設定.基本単価UP設定, 0) = 0 THEN '' ELSE CONVERT(VARCHAR,CONVERT(INT,M_単価時間設定.基本単価UP設定)) + '円UP' END AS 曜日単価加算係数
  , M_単価時間設定.基本単価UP設定区分 AS 曜日単価UP設定区分
  , M_単価時間設定.特定単価UP区分 AS 特別単価UP適用
  , CASE WHEN ISNULL(M_単価時間設定.単価1開始時間, '') = '' THEN '' ELSE M_単価時間設定.単価1開始時間 + '～' END AS 時間帯単価開始時間1
  , M_単価時間設定.深夜区分1
  , CASE WHEN ISNULL(M_単価時間設定.単価1UP設定, 0) = 0 THEN '' ELSE CONVERT(VARCHAR,CONVERT(INT,M_単価時間設定.単価1UP設定 * 100)) + '％UP' END AS 時間帯単価乗算係数1
  , CASE WHEN ISNULL(M_単価時間設定.単価1UP設定, 0) = 0 THEN '' ELSE CONVERT(VARCHAR,CONVERT(INT,M_単価時間設定.単価1UP設定)) + '円UP' END AS 時間帯単価加算係数1
  , M_単価時間設定.単価1UP設定区分 AS 時間帯単価UP設定区分1
  , CASE WHEN ISNULL(M_単価時間設定.単価2開始時間, '') = '' THEN '' ELSE M_単価時間設定.単価2開始時間 + '～' END AS 時間帯単価開始時間2
  , M_単価時間設定.深夜区分2
  , CASE WHEN ISNULL(M_単価時間設定.単価2UP設定, 0) = 0 THEN '' ELSE CONVERT(VARCHAR,CONVERT(INT,M_単価時間設定.単価2UP設定 * 100)) + '％UP' END AS 時間帯単価乗算係数2
  , CASE WHEN ISNULL(M_単価時間設定.単価2UP設定, 0) = 0 THEN '' ELSE CONVERT(VARCHAR,CONVERT(INT,M_単価時間設定.単価2UP設定)) + '円UP' END AS 時間帯単価加算係数2
  , M_単価時間設定.単価2UP設定区分 AS 時間帯単価UP設定区分2
  , CASE WHEN ISNULL(M_単価時間設定.単価3開始時間, '') = '' THEN '' ELSE M_単価時間設定.単価3開始時間 + '～' END AS 時間帯単価開始時間3
  , M_単価時間設定.深夜区分3
  , CASE WHEN ISNULL(M_単価時間設定.単価3UP設定, 0) = 0 THEN '' ELSE CONVERT(VARCHAR,CONVERT(INT,M_単価時間設定.単価3UP設定 * 100)) + '％UP' END AS 時間帯単価乗算係数3
  , CASE WHEN ISNULL(M_単価時間設定.単価3UP設定, 0) = 0 THEN '' ELSE CONVERT(VARCHAR,CONVERT(INT,M_単価時間設定.単価3UP設定)) + '円UP' END AS 時間帯単価加算係数3
  , M_単価時間設定.単価3UP設定区分 AS 時間帯単価UP設定区分3
  , CASE WHEN ISNULL(M_単価時間設定.単価4開始時間, '') = '' THEN '' ELSE M_単価時間設定.単価4開始時間 + '～' END AS 時間帯単価開始時間4
  , M_単価時間設定.深夜区分4
  , CASE WHEN ISNULL(M_単価時間設定.単価4UP設定, 0) = 0 THEN '' ELSE CONVERT(VARCHAR,CONVERT(INT,M_単価時間設定.単価4UP設定 * 100)) + '％UP' END AS 時間帯単価乗算係数4
  , CASE WHEN ISNULL(M_単価時間設定.単価4UP設定, 0) = 0 THEN '' ELSE CONVERT(VARCHAR,CONVERT(INT,M_単価時間設定.単価4UP設定 )) + '円UP' END AS 時間帯単価加算係数4
  , M_単価時間設定.単価4UP設定区分 AS 時間帯単価UP設定区分4
  , CASE WHEN ISNULL(M_単価時間設定.残業UP設定, 0) = 0 THEN '' ELSE CONVERT(VARCHAR,CONVERT(INT,M_単価時間設定.残業UP設定 * 100)) + '％UP' END AS 残業単価乗算係数
  , CASE WHEN ISNULL(M_単価時間設定.残業UP設定, 0) = 0 THEN '' ELSE CONVERT(VARCHAR,CONVERT(INT,M_単価時間設定.残業UP設定 )) + '円UP' END AS 残業単価加算係数
  , M_単価時間設定.残業UP設定区分 AS 残業単価UP設定区分
  , M_単価時間設定.適用対象月曜
  , M_単価時間設定.適用対象火曜
  , M_単価時間設定.適用対象水曜
  , M_単価時間設定.適用対象木曜
  , M_単価時間設定.適用対象金曜
  , M_単価時間設定.適用対象土曜
  , M_単価時間設定.適用対象日曜
  , M_単価時間設定.適用対象祝前日
  , M_単価時間設定.適用対象祝日
  ,(
    SELECT
      M_単価時間設定適用期間.適用開始日 + CASE WHEN 適用範囲区分 = 0 THEN '' ELSE ' ～ ' + M_単価時間設定適用期間.適用終了日 END + ','
    FROM M_単価時間設定適用期間 WITH(NOLOCK)
    WHERE
      M_単価時間設定.企業CD = M_単価時間設定適用期間.企業CD
      AND M_単価時間設定.店舗CD = M_単価時間設定適用期間.店舗CD
      AND M_単価時間設定.業態CD = M_単価時間設定適用期間.業態CD
      AND M_単価時間設定.適用区分 = M_単価時間設定適用期間.適用区分
      ORDER BY 適用単位区分 DESC, 適用開始日
    FOR XML PATH('')
  ) AS 適用対象期間
  , 1 AS 設定ﾌﾗｸﾞ
FROM M_単価時間設定 WITH(NOLOCK)
LEFT JOIN M_店舗 WITH(NOLOCK)
ON M_店舗.企業CD = M_単価時間設定.企業CD
AND M_店舗.店舗CD = M_単価時間設定.店舗CD
LEFT JOIN M_業態 WITH(NOLOCK)
ON M_業態.企業CD = M_単価時間設定.企業CD
AND M_業態.業態CD = M_単価時間設定.業態CD
WHERE M_単価時間設定.企業CD = :kigyoCode2
AND M_単価時間設定.業態CD = :gyotaiCode2
AND M_単価時間設定.店舗CD = :tenpoCode2
AND M_単価時間設定.適用区分 <> 0
) AS 単価時間設定一覧
ORDER BY 単価時間設定一覧.優先順位

SQL;
        //適用対象期間は"2000/01/01 ～ 2000/02/01,10/10 ～ 11/03)"のように出力される
        //セパレータはカンマ

        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindIntValue('kigyoCode1', $this->getAspitSession()->workComCode());
        $stmt->bindIntValue('gyotaiCode1', $gyotaiCode);
        $stmt->bindIntValue('tenpoCode1', $tenpoCode);
        $stmt->bindIntValue('kigyoCode2', $this->getAspitSession()->workComCode());
        $stmt->bindIntValue('gyotaiCode2', $gyotaiCode);
        $stmt->bindIntValue('tenpoCode2', $tenpoCode);
        return $stmt->selectArrayData();
    }

#endregion

#region 単価時間設定詳細

    /**
     * [M_単価時間設定]企業設定取得用
     *
     * @return array
     * @throws AspitDatabaseException
     * @throws AspitNoRecordException
     */
    public function selectTankaTimeSettingInformation_KigyoSetting()
    {
        //SQL構築
        $sql = <<<SQL
SELECT
  M_企業.企業CD
  , ISNULL(M_業態.業態CD, 0) AS 業態CD
  , ISNULL(M_店舗.店舗CD, 0) AS 店舗CD
  , ISNULL(M_単価時間設定.適用区分, 0) AS 適用区分
  , ISNULL(M_単価時間設定.適用区分名, '基本設定') AS 適用区分名
  , ISNULL(M_単価時間設定.適用区分略称, '基本') AS 適用区分略称
  , ISNULL(M_単価時間設定.優先順位, 99) AS 優先順位
  , CASE WHEN ISNULL(M_単価時間設定.基本単価UP設定, 0) = 0 THEN '' ELSE CONVERT(VARCHAR,CONVERT(INT,M_単価時間設定.基本単価UP設定 * 100)) END AS 曜日単価乗算係数
  , CASE WHEN ISNULL(M_単価時間設定.基本単価UP設定, 0) = 0 THEN '' ELSE CONVERT(VARCHAR,CONVERT(INT,M_単価時間設定.基本単価UP設定)) END AS 曜日単価加算係数
  , ISNULL(M_単価時間設定.基本単価UP設定区分, 1) AS 曜日単価UP設定区分
  , ISNULL(M_単価時間設定.特定単価UP区分, 0) AS 特別単価UP適用
  , CASE WHEN ISNULL(M_単価時間設定.単価1開始時間, '9999') = '9999' THEN '05:00' ELSE M_単価時間設定.単価1開始時間 END AS 時間帯単価開始時間1
  , ISNULL(M_単価時間設定.深夜区分1, 0) AS 深夜区分1
  , CASE WHEN ISNULL(M_単価時間設定.単価1UP設定, 0) = 0 THEN '' ELSE CONVERT(VARCHAR,CONVERT(INT,M_単価時間設定.単価1UP設定 * 100))  END AS 時間帯単価乗算係数1
  , CASE WHEN ISNULL(M_単価時間設定.単価1UP設定, 0) = 0 THEN '' ELSE CONVERT(VARCHAR,CONVERT(INT,M_単価時間設定.単価1UP設定)) END AS 時間帯単価加算係数1
  , ISNULL(M_単価時間設定.単価1UP設定区分, 1)AS 時間帯単価UP設定区分1
  , CASE WHEN ISNULL(M_単価時間設定.単価2開始時間, '9999') = '9999' THEN '22:00' 
          WHEN ISNULL(M_単価時間設定.単価2開始時間, '') = '' THEN '' ELSE M_単価時間設定.単価2開始時間 END  AS 時間帯単価開始時間2
  , ISNULL(M_単価時間設定.深夜区分2, 1) AS 深夜区分2
  , CASE WHEN ISNULL(M_単価時間設定.単価2UP設定, -1) = -1 THEN '25' 
          WHEN ISNULL(M_単価時間設定.単価2UP設定, 0) = 0 THEN '' ELSE CONVERT(VARCHAR,CONVERT(INT,M_単価時間設定.単価2UP設定 * 100)) END AS 時間帯単価乗算係数2
  , CASE WHEN ISNULL(M_単価時間設定.単価2UP設定, 0) = 0 THEN '' ELSE CONVERT(VARCHAR,CONVERT(INT,M_単価時間設定.単価2UP設定)) END AS 時間帯単価加算係数2
  , ISNULL(M_単価時間設定.単価2UP設定区分, 1)AS 時間帯単価UP設定区分2
  , CASE WHEN ISNULL(M_単価時間設定.単価3開始時間, '') = '' THEN '' ELSE M_単価時間設定.単価3開始時間 END  AS 時間帯単価開始時間3
  , ISNULL(M_単価時間設定.深夜区分3, 0) AS 深夜区分3
  , CASE WHEN ISNULL(M_単価時間設定.単価3UP設定, 0) = 0 THEN '' ELSE CONVERT(VARCHAR,CONVERT(INT,M_単価時間設定.単価3UP設定 * 100)) END AS 時間帯単価乗算係数3
  , CASE WHEN ISNULL(M_単価時間設定.単価3UP設定, 0) = 0 THEN '' ELSE CONVERT(VARCHAR,CONVERT(INT,M_単価時間設定.単価3UP設定)) END AS 時間帯単価加算係数3
  , ISNULL(M_単価時間設定.単価3UP設定区分, 1)AS 時間帯単価UP設定区分3
  , CASE WHEN ISNULL(M_単価時間設定.単価4開始時間, '') = '' THEN '' ELSE M_単価時間設定.単価4開始時間 END  AS 時間帯単価開始時間4
  , ISNULL(M_単価時間設定.深夜区分4, 0) AS 深夜区分4
  , CASE WHEN ISNULL(M_単価時間設定.単価4UP設定, 0) = 0 THEN '' ELSE CONVERT(VARCHAR,CONVERT(INT,M_単価時間設定.単価4UP設定 * 100)) END AS 時間帯単価乗算係数4
  , CASE WHEN ISNULL(M_単価時間設定.単価4UP設定, 0) = 0 THEN '' ELSE CONVERT(VARCHAR,CONVERT(INT,M_単価時間設定.単価4UP設定)) END AS 時間帯単価加算係数4
  , ISNULL(M_単価時間設定.単価4UP設定区分, 1)AS 時間帯単価UP設定区分4
  , CASE WHEN ISNULL(M_単価時間設定.残業UP設定, 0) = 0 THEN '' ELSE CONVERT(VARCHAR,CONVERT(INT,M_単価時間設定.残業UP設定 * 100)) END AS 残業単価乗算係数
  , CASE WHEN ISNULL(M_単価時間設定.残業UP設定, 0) = 0 THEN '' ELSE CONVERT(VARCHAR,CONVERT(INT,M_単価時間設定.残業UP設定)) END AS 残業単価加算係数
  , ISNULL(M_単価時間設定.残業UP設定区分, 1)AS 残業単価UP設定区分
  , ISNULL(M_単価時間設定.適用対象月曜, 0) AS 適用対象月曜
  , ISNULL(M_単価時間設定.適用対象火曜, 0) AS 適用対象火曜
  , ISNULL(M_単価時間設定.適用対象水曜, 0) AS 適用対象水曜
  , ISNULL(M_単価時間設定.適用対象木曜, 0) AS 適用対象木曜
  , ISNULL(M_単価時間設定.適用対象金曜, 0) AS 適用対象金曜
  , ISNULL(M_単価時間設定.適用対象土曜, 0) AS 適用対象土曜
  , ISNULL(M_単価時間設定.適用対象日曜, 0) AS 適用対象日曜
  , ISNULL(M_単価時間設定.適用対象祝前日, 0) AS 適用対象祝前日
  , ISNULL(M_単価時間設定.適用対象祝日, 0) AS 適用対象祝日
  , ISNULL(M_単価時間設定.適用対象期間区分, 0) AS 適用対象期間区分
  , ISNULL(TMP_店舗別勤怠基本.単価時間帯1名称, ISNULL(M_勤怠基本.単価時間帯1名称, '単価1')) AS 単価時間帯名称1
  , ISNULL(TMP_店舗別勤怠基本.単価時間帯2名称, ISNULL(M_勤怠基本.単価時間帯2名称, '単価2')) AS 単価時間帯名称2
  , ISNULL(TMP_店舗別勤怠基本.単価時間帯3名称, ISNULL(M_勤怠基本.単価時間帯3名称, '単価3')) AS 単価時間帯名称3
  , ISNULL(TMP_店舗別勤怠基本.単価時間帯4名称, ISNULL(M_勤怠基本.単価時間帯4名称, '単価4')) AS 単価時間帯名称4
FROM M_企業 WITH(NOLOCK)
LEFT JOIN M_店舗 WITH(NOLOCK)
ON M_店舗.企業CD = M_企業.企業CD
AND M_店舗.店舗CD = :tenpoCode
LEFT JOIN M_業態 WITH(NOLOCK)
ON M_業態.企業CD = M_企業.企業CD
AND M_業態.業態CD = :gyotaiCode
LEFT JOIN M_単価時間設定 WITH(NOLOCK)
ON M_単価時間設定.企業CD = M_企業.企業CD
AND M_単価時間設定.業態CD = ISNULL(M_業態.業態CD, 0)
AND M_単価時間設定.店舗CD = ISNULL(M_店舗.店舗CD, 0)
AND M_単価時間設定.適用区分 = :applyKubun
LEFT JOIN M_勤怠基本 WITH(NOLOCK)
ON M_勤怠基本.企業CD = M_単価時間設定.企業CD
LEFT JOIN TMP_店舗別勤怠基本 WITH(NOLOCK)
ON TMP_店舗別勤怠基本.企業CD = M_企業.企業CD
AND TMP_店舗別勤怠基本.店舗CD = ISNULL(M_店舗.店舗CD, 0)
WHERE M_企業.企業CD = :kigyoCode

SQL;

        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindIntValue('kigyoCode', $this->getAspitSession()->workComCode());
        $stmt->bindIntValue('gyotaiCode', '0');
        $stmt->bindIntValue('tenpoCode', '0');
        $stmt->bindIntValue('applyKubun', '0');

        return $stmt->selectFirstRow();

    }

    /**
     * [M_単価時間設定]取得
     *
     * @param array $targetData 選択ﾃﾞｰﾀ
     * @return array
     * @throws AspitDatabaseException
     * @throws AspitNoRecordException
     */
    public function selectTankaTimeSettingInformation(array $targetData)
    {
        //SQL構築
        $sql = <<<SQL
SELECT
  M_企業.企業CD
  , CASE WHEN ISNULL(M_単価時間設定.企業CD, 0) = 0 THEN 0 ELSE 1 END AS 設定有フラグ
  , ISNULL(M_業態.業態CD, 0) AS 業態CD
  , ISNULL(M_店舗.店舗CD, 0) AS 店舗CD
  , ISNULL(M_単価時間設定.適用区分, 0) AS 適用区分
  , ISNULL(M_単価時間設定.適用区分名, '基本設定') AS 適用区分名
  , ISNULL(M_単価時間設定.適用区分略称, '基本') AS 適用区分略称
  , ISNULL(M_単価時間設定.優先順位, 99) AS 優先順位
  , CASE WHEN ISNULL(M_単価時間設定.基本単価UP設定, 0) = 0 THEN '' ELSE CONVERT(VARCHAR,CONVERT(INT,M_単価時間設定.基本単価UP設定 * 100)) END AS 曜日単価乗算係数
  , CASE WHEN ISNULL(M_単価時間設定.基本単価UP設定, 0) = 0 THEN '' ELSE CONVERT(VARCHAR,CONVERT(INT,M_単価時間設定.基本単価UP設定)) END AS 曜日単価加算係数
  , ISNULL(M_単価時間設定.基本単価UP設定区分, 1) AS 曜日単価UP設定区分
  , ISNULL(M_単価時間設定.特定単価UP区分, 0) AS 特別単価UP適用
  , CASE WHEN ISNULL(M_単価時間設定.単価1開始時間, '9999') = '9999' THEN '05:00' ELSE M_単価時間設定.単価1開始時間 END AS 時間帯単価開始時間1
  , ISNULL(M_単価時間設定.深夜区分1, 0) AS 深夜区分1
  , CASE WHEN ISNULL(M_単価時間設定.単価1UP設定, 0) = 0 THEN '' ELSE CONVERT(VARCHAR,CONVERT(INT,M_単価時間設定.単価1UP設定 * 100))  END AS 時間帯単価乗算係数1
  , CASE WHEN ISNULL(M_単価時間設定.単価1UP設定, 0) = 0 THEN '' ELSE CONVERT(VARCHAR,CONVERT(INT,M_単価時間設定.単価1UP設定)) END AS 時間帯単価加算係数1
  , ISNULL(M_単価時間設定.単価1UP設定区分, 1)AS 時間帯単価UP設定区分1
  , CASE WHEN ISNULL(M_単価時間設定.単価2開始時間, '9999') = '9999' THEN '22:00' 
          WHEN ISNULL(M_単価時間設定.単価2開始時間, '') = '' THEN '' ELSE M_単価時間設定.単価2開始時間 END  AS 時間帯単価開始時間2
  , ISNULL(M_単価時間設定.深夜区分2, 1) AS 深夜区分2
  , CASE WHEN ISNULL(M_単価時間設定.単価2UP設定, -1) = -1 THEN '25' 
          WHEN ISNULL(M_単価時間設定.単価2UP設定, 0) = 0 THEN '' ELSE CONVERT(VARCHAR,CONVERT(INT,M_単価時間設定.単価2UP設定 * 100)) END AS 時間帯単価乗算係数2
  , CASE WHEN ISNULL(M_単価時間設定.単価2UP設定, 0) = 0 THEN '' ELSE CONVERT(VARCHAR,CONVERT(INT,M_単価時間設定.単価2UP設定)) END AS 時間帯単価加算係数2
  , ISNULL(M_単価時間設定.単価2UP設定区分, 1)AS 時間帯単価UP設定区分2
  , CASE WHEN ISNULL(M_単価時間設定.単価3開始時間, '') = '' THEN '' ELSE M_単価時間設定.単価3開始時間 END  AS 時間帯単価開始時間3
  , ISNULL(M_単価時間設定.深夜区分3, 0) AS 深夜区分3
  , CASE WHEN ISNULL(M_単価時間設定.単価3UP設定, 0) = 0 THEN '' ELSE CONVERT(VARCHAR,CONVERT(INT,M_単価時間設定.単価3UP設定 * 100)) END AS 時間帯単価乗算係数3
  , CASE WHEN ISNULL(M_単価時間設定.単価3UP設定, 0) = 0 THEN '' ELSE CONVERT(VARCHAR,CONVERT(INT,M_単価時間設定.単価3UP設定)) END AS 時間帯単価加算係数3
  , ISNULL(M_単価時間設定.単価3UP設定区分, 1)AS 時間帯単価UP設定区分3
  , CASE WHEN ISNULL(M_単価時間設定.単価4開始時間, '') = '' THEN '' ELSE M_単価時間設定.単価4開始時間 END  AS 時間帯単価開始時間4
  , ISNULL(M_単価時間設定.深夜区分4, 0) AS 深夜区分4
  , CASE WHEN ISNULL(M_単価時間設定.単価4UP設定, 0) = 0 THEN '' ELSE CONVERT(VARCHAR,CONVERT(INT,M_単価時間設定.単価4UP設定 * 100)) END AS 時間帯単価乗算係数4
  , CASE WHEN ISNULL(M_単価時間設定.単価4UP設定, 0) = 0 THEN '' ELSE CONVERT(VARCHAR,CONVERT(INT,M_単価時間設定.単価4UP設定)) END AS 時間帯単価加算係数4
  , ISNULL(M_単価時間設定.単価4UP設定区分, 1)AS 時間帯単価UP設定区分4
  , CASE WHEN ISNULL(M_単価時間設定.残業UP設定, 0) = 0 THEN '' ELSE CONVERT(VARCHAR,CONVERT(INT,M_単価時間設定.残業UP設定 * 100)) END AS 残業単価乗算係数
  , CASE WHEN ISNULL(M_単価時間設定.残業UP設定, 0) = 0 THEN '' ELSE CONVERT(VARCHAR,CONVERT(INT,M_単価時間設定.残業UP設定)) END AS 残業単価加算係数
  , ISNULL(M_単価時間設定.残業UP設定区分, 1)AS 残業単価UP設定区分
  , ISNULL(M_単価時間設定.適用対象月曜, 0) AS 適用対象月曜
  , ISNULL(M_単価時間設定.適用対象火曜, 0) AS 適用対象火曜
  , ISNULL(M_単価時間設定.適用対象水曜, 0) AS 適用対象水曜
  , ISNULL(M_単価時間設定.適用対象木曜, 0) AS 適用対象木曜
  , ISNULL(M_単価時間設定.適用対象金曜, 0) AS 適用対象金曜
  , ISNULL(M_単価時間設定.適用対象土曜, 0) AS 適用対象土曜
  , ISNULL(M_単価時間設定.適用対象日曜, 0) AS 適用対象日曜
  , ISNULL(M_単価時間設定.適用対象祝前日, 0) AS 適用対象祝前日
  , ISNULL(M_単価時間設定.適用対象祝日, 0) AS 適用対象祝日
  , ISNULL(M_単価時間設定.適用対象期間区分, 0) AS 適用対象期間区分
  , ISNULL(TMP_店舗別勤怠基本.単価時間帯1名称, ISNULL(M_勤怠基本.単価時間帯1名称, '単価1')) AS 単価時間帯名称1
  , ISNULL(TMP_店舗別勤怠基本.単価時間帯2名称, ISNULL(M_勤怠基本.単価時間帯2名称, '単価2')) AS 単価時間帯名称2
  , ISNULL(TMP_店舗別勤怠基本.単価時間帯3名称, ISNULL(M_勤怠基本.単価時間帯3名称, '単価3')) AS 単価時間帯名称3
  , ISNULL(TMP_店舗別勤怠基本.単価時間帯4名称, ISNULL(M_勤怠基本.単価時間帯4名称, '単価4')) AS 単価時間帯名称4
FROM M_企業 WITH(NOLOCK)
LEFT JOIN M_店舗 WITH(NOLOCK)
ON M_店舗.企業CD = M_企業.企業CD
AND M_店舗.店舗CD = :tenpoCode
LEFT JOIN M_業態 WITH(NOLOCK)
ON M_業態.企業CD = M_企業.企業CD
AND M_業態.業態CD = :gyotaiCode
LEFT JOIN M_単価時間設定 WITH(NOLOCK)
ON M_単価時間設定.企業CD = M_企業.企業CD
AND M_単価時間設定.業態CD = ISNULL(M_業態.業態CD, 0)
AND M_単価時間設定.店舗CD = ISNULL(M_店舗.店舗CD, 0)
AND M_単価時間設定.適用区分 = :applyKubun
LEFT JOIN M_勤怠基本 WITH(NOLOCK)
ON M_勤怠基本.企業CD = M_単価時間設定.企業CD
LEFT JOIN TMP_店舗別勤怠基本 WITH(NOLOCK)
ON TMP_店舗別勤怠基本.企業CD = M_企業.企業CD
AND TMP_店舗別勤怠基本.店舗CD = ISNULL(M_店舗.店舗CD, 0)
WHERE M_企業.企業CD = :kigyoCode

SQL;

        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindIntValue('kigyoCode', $this->getAspitSession()->workComCode());
        $stmt->bindIntValue('gyotaiCode', $targetData['gyotai']);
        $stmt->bindIntValue('tenpoCode', $targetData['tenpo']);
        $stmt->bindIntValue('applyKubun', $targetData['apply']);

        return $stmt->selectFirstRow();

    }

    /**
     * [M_単価時間設定適用期間]取得
     *
     * @param array $targetData 選択ﾃﾞｰﾀ
     * @return array
     * @throws AspitDatabaseException
     */
    public function selectTankaTimeSettingTerm(array $targetData)
    {
        //SQL構築
        $sql = <<<SQL
SELECT
M_単価時間設定適用期間.適用期間NO
,M_単価時間設定適用期間.適用単位区分
,M_単価時間設定適用期間.適用範囲区分
,CASE WHEN M_単価時間設定適用期間.適用単位区分 = 0
       THEN M_単価時間設定適用期間.適用開始日
       ELSE ''
 END AS 適用開始年月日
,CASE WHEN M_単価時間設定適用期間.適用単位区分 = 0
       THEN M_単価時間設定適用期間.適用終了日
       ELSE ''
 END AS 適用終了年月日
,CASE WHEN M_単価時間設定適用期間.適用単位区分 = 0
       THEN ''
       ELSE M_単価時間設定適用期間.適用開始日
 END AS 適用開始月日
,CASE WHEN M_単価時間設定適用期間.適用単位区分 = 0
       THEN ''
       ELSE M_単価時間設定適用期間.適用終了日
 END AS 適用終了月日
FROM M_単価時間設定適用期間 WITH(NOLOCK)
WHERE M_単価時間設定適用期間.企業CD = :kigyoCode
AND M_単価時間設定適用期間.業態CD = :gyotaiCode
AND M_単価時間設定適用期間.店舗CD = :tenpoCode
AND M_単価時間設定適用期間.適用区分 = :applyKubun
ORDER BY 適用単位区分 DESC, 適用開始日
SQL;


        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindIntValue('kigyoCode', $this->getAspitSession()->workComCode());
        $stmt->bindIntValue('gyotaiCode', $targetData['gyotai']);
        $stmt->bindIntValue('tenpoCode', $targetData['tenpo']);
        $stmt->bindIntValue('applyKubun', $targetData['apply']);

        return $stmt->selectArrayData();

    }

    /**
     * [M_単価時間設定]同じ優先度存在チェック処理。
     * @param array $dataList 更新用データ
     * @return bool True : 存在する(更新する) False:存在しない(登録する)
     * @throws AspitDatabaseException DBエラー発生時
     */
    public function selectExistsTankaTimeSettingSamePriority(array $dataList): bool
    {
        //SQL構築
        $sql = <<<SQL

SELECT * 
FROM M_単価時間設定
WHERE M_単価時間設定.企業CD = :kigyoCode 
AND M_単価時間設定.店舗CD = :tenpoCode
AND M_単価時間設定.業態CD = :gyotaiCode
AND M_単価時間設定.適用区分 <> :applyKubun
AND M_単価時間設定.優先順位 = :priority
SQL;
        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindStrValue('kigyoCode', $this->getAspitSession()->workComCode());
        $stmt->bindDecValue('tenpoCode', $dataList['tenpo']);
        $stmt->bindDecValue('gyotaiCode', $dataList['gyotai']);
        $stmt->bindDecValue('applyKubun', $dataList['apply']);
        $stmt->bindDecValue('priority', $dataList['priorityRanking']);
        //存在チェック
        return $stmt->selectExistData();
    }

    /**
     * [M_単価時間設定]存在チェック処理。
     * @param array $dataList 更新用データ
     * @return bool True : 存在する(更新する) False:存在しない(登録する)
     * @throws AspitDatabaseException DBエラー発生時
     */
    public function selectExistsTankaTimeSetting(array $dataList): bool
    {
        //SQL構築
        $sql = <<<SQL

SELECT * 
FROM M_単価時間設定
WHERE M_単価時間設定.企業CD = :kigyoCode 
AND M_単価時間設定.店舗CD = :tenpoCode
AND M_単価時間設定.業態CD = :gyotaiCode
AND M_単価時間設定.適用区分 = :applyKubun
SQL;
        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindStrValue('kigyoCode', $this->getAspitSession()->workComCode());
        $stmt->bindDecValue('tenpoCode', $dataList['tenpo']);
        $stmt->bindDecValue('gyotaiCode', $dataList['gyotai']);
        $stmt->bindDecValue('applyKubun', $dataList['apply']);
        //存在チェック
        return $stmt->selectExistData();
    }

    /**
     * [M_単価時間設定]更新処理
     *
     * @param array $dataList 更新用データ
     * @return int 更新数
     * @throws AspitDatabaseException
     */
    public function updateTankaTimeSetting(array $dataList): int
    {
        $sql = '';
        $sql .= ' UPDATE M_単価時間設定 ';
        $sql .= ' SET ';
        $sql .= '   M_単価時間設定.ﾕｰｻﾞID = :userId ';
        $sql .= '   , M_単価時間設定.更新日付 = :updateDatetime ';
        $sql .= '   , M_単価時間設定.適用区分名 = :applyName ';
        $sql .= '   , M_単価時間設定.適用区分略称 = :applyShortName ';
        $sql .= '   , M_単価時間設定.優先順位 = :priorityRanking ';
        $sql .= '   , M_単価時間設定.基本単価UP設定 = :weekDayTankaUpSetting ';
        $sql .= '   , M_単価時間設定.基本単価UP設定区分 = :weekDayTankaUpKubun ';
        $sql .= '   , M_単価時間設定.特定単価UP区分 = :specialTankaUpApply ';
        $sql .= '   , M_単価時間設定.単価1開始時間 = :timeRangeStartTime1 ';
        $sql .= '   , M_単価時間設定.深夜区分1 = :midnightSetting1 ';
        $sql .= '   , M_単価時間設定.単価1UP設定 = :timeRangeTanka1 ';
        $sql .= '   , M_単価時間設定.単価1UP設定区分 = :timeRangeTankaKubun1 ';
        $sql .= '   , M_単価時間設定.単価2開始時間 = :timeRangeStartTime2 ';
        $sql .= '   , M_単価時間設定.深夜区分2 = :midnightSetting2 ';
        $sql .= '   , M_単価時間設定.単価2UP設定 = :timeRangeTanka2 ';
        $sql .= '   , M_単価時間設定.単価2UP設定区分 = :timeRangeTankaKubun2 ';
        $sql .= '   , M_単価時間設定.単価3開始時間 = :timeRangeStartTime3 ';
        $sql .= '   , M_単価時間設定.深夜区分3 = :midnightSetting3 ';
        $sql .= '   , M_単価時間設定.単価3UP設定 = :timeRangeTanka3 ';
        $sql .= '   , M_単価時間設定.単価3UP設定区分 = :timeRangeTankaKubun3 ';
        $sql .= '   , M_単価時間設定.単価4開始時間 = :timeRangeStartTime4 ';
        $sql .= '   , M_単価時間設定.深夜区分4 = :midnightSetting4 ';
        $sql .= '   , M_単価時間設定.単価4UP設定 = :timeRangeTanka4 ';
        $sql .= '   , M_単価時間設定.単価4UP設定区分 = :timeRangeTankaKubun4 ';
        $sql .= '   , M_単価時間設定.残業UP設定 = :overtimeWorkTankaUpSetting ';
        $sql .= '   , M_単価時間設定.残業UP設定区分 = :overtimeWorkTankaUpKubun ';
        $sql .= '   , M_単価時間設定.適用対象月曜 = :applyTargetMonday ';
        $sql .= '   , M_単価時間設定.適用対象火曜 = :applyTargetTuesday ';
        $sql .= '   , M_単価時間設定.適用対象水曜 = :applyTargetWednesday ';
        $sql .= '   , M_単価時間設定.適用対象木曜 = :applyTargetThursday ';
        $sql .= '   , M_単価時間設定.適用対象金曜 = :applyTargetFriday ';
        $sql .= '   , M_単価時間設定.適用対象土曜 = :applyTargetSaturday ';
        $sql .= '   , M_単価時間設定.適用対象日曜 = :applyTargetSunday ';
        $sql .= '   , M_単価時間設定.適用対象祝前日 = :applyTargetHolidayYesterday ';
        $sql .= '   , M_単価時間設定.適用対象祝日 = :applyTargetHoliday ';
        $sql .= '   , M_単価時間設定.適用対象期間区分 = :applyTargetTermKubun ';
        $sql .= ' WHERE ';
        $sql .= '   M_単価時間設定.企業CD = :kigyoCode ';
        $sql .= '   AND M_単価時間設定.店舗CD = :tenpoCode ';
        $sql .= '   AND M_単価時間設定.業態CD = :gyotaiCode ';
        $sql .= '   AND M_単価時間設定.適用区分 = :applyKubun ';


        $stmt = $this->prepare($sql);
        $stmt->bindDecValue('kigyoCode', $this->getAspitSession()->workComCode());
        $stmt->bindStrValue('userId', $this->getAspitSession()->logonUserId());
        $stmt->bindStrValue('updateDatetime', $dataList['updateDatetime']);
        $stmt->bindDecValue('tenpoCode', $dataList['tenpo']);
        $stmt->bindDecValue('gyotaiCode', $dataList['gyotai']);
        $stmt->bindDecValue('applyKubun', $dataList['apply']);

        //SQL実行
        $stmt = $this->bindTankaTimeSettingParameter($stmt, $dataList, self::BIND_MODE_UPDATE);
        $rowCount = $stmt->executeSql();
        return $rowCount;
    }

    /**
     * 適用区分取得
     *
     * @param array $dataList 更新用データ
     * @return string 適用区分
     * @throws AspitDatabaseException
     */
    public function selectTankaTimeSettingApplyKubun(array $dataList): string
    {

        //SQL構築
        $sql = <<<SQL
SELECT MAX(M_単価時間設定.適用区分) + 1 AS 適用区分
FROM M_単価時間設定
WHERE M_単価時間設定.企業CD = :kigyoCode
AND M_単価時間設定.店舗CD = :tenpoCode
AND M_単価時間設定.業態CD = :gyotaiCode
SQL;

        //プリペアドステートメント
        $stmt = $this->prepare($sql);

        $stmt->bindDecValue('kigyoCode', $this->getAspitSession()->workComCode());
        $stmt->bindDecValue('tenpoCode', $dataList['tenpo']);
        $stmt->bindDecValue('gyotaiCode', $dataList['gyotai']);

        try {
            return $stmt->selectFirstData();
        } catch (AspitNoRecordException $e) {
            return "0";
        }
    }

    /**
     * [M_単価時間設定]登録処理
     *
     * @param array $dataList 登録用データ
     * @return int 登録数
     * @throws AspitDatabaseException
     */
    public function insertTankaTimeSetting(array $dataList): int
    {

        $sql = '';
        $sql .= ' INSERT ';
        $sql .= ' INTO [M_単価時間設定] ( ';
        $sql .= '   企業CD ';
        $sql .= '   , [業態CD] ';
        $sql .= '   , [店舗CD] ';
        $sql .= '   , [適用区分] ';
        $sql .= '   , 適用区分名 ';
        $sql .= '   , 適用区分略称 ';
        $sql .= '   , 優先順位 ';
        $sql .= '   , 基本単価UP設定 ';
        $sql .= '   , 基本単価UP設定区分 ';
        $sql .= '   , 特定単価UP区分 ';
        $sql .= '   , 単価1開始時間 ';
        $sql .= '   , 深夜区分1 ';
        $sql .= '   , 単価1UP設定 ';
        $sql .= '   , 単価1UP設定区分 ';
        $sql .= '   , 単価2開始時間 ';
        $sql .= '   , 深夜区分2 ';
        $sql .= '   , 単価2UP設定 ';
        $sql .= '   , 単価2UP設定区分 ';
        $sql .= '   , 単価3開始時間 ';
        $sql .= '   , 深夜区分3 ';
        $sql .= '   , 単価3UP設定 ';
        $sql .= '   , 単価3UP設定区分 ';
        $sql .= '   , 単価4開始時間 ';
        $sql .= '   , 深夜区分4 ';
        $sql .= '   , 単価4UP設定 ';
        $sql .= '   , 単価4UP設定区分 ';
        $sql .= '   , 残業UP設定 ';
        $sql .= '   , 残業UP設定区分 ';
        $sql .= '   , 適用対象月曜 ';
        $sql .= '   , 適用対象火曜 ';
        $sql .= '   , 適用対象水曜 ';
        $sql .= '   , 適用対象木曜 ';
        $sql .= '   , 適用対象金曜 ';
        $sql .= '   , 適用対象土曜 ';
        $sql .= '   , 適用対象日曜 ';
        $sql .= '   , 適用対象祝前日 ';
        $sql .= '   , 適用対象祝日 ';
        $sql .= '   , 適用対象期間区分 ';
        $sql .= '  ';
        $sql .= '   , [ﾕｰｻﾞID] ';
        $sql .= '   , [更新日付] ';
        $sql .= ' ) ';
        $sql .= ' VALUES ( ';
        $sql .= '   :kigyoCode ';
        $sql .= '   , :gyotaiCode ';
        $sql .= '   , :tenpoCode ';
        $sql .= '   , :applyKubun ';
        $sql .= '   , :applyName ';
        $sql .= '   , :applyShortName ';
        $sql .= '   , :priorityRanking ';
        $sql .= '   , :weekDayTankaUpSetting ';
        $sql .= '   , :weekDayTankaUpKubun ';
        $sql .= '   , :specialTankaUpApply ';
        $sql .= '   , :timeRangeStartTime1 ';
        $sql .= '   , :midnightSetting1 ';
        $sql .= '   , :timeRangeTanka1 ';
        $sql .= '   , :timeRangeTankaKubun1 ';
        $sql .= '   , :timeRangeStartTime2 ';
        $sql .= '   , :midnightSetting2 ';
        $sql .= '   , :timeRangeTanka2 ';
        $sql .= '   , :timeRangeTankaKubun2 ';
        $sql .= '   , :timeRangeStartTime3 ';
        $sql .= '   , :midnightSetting3 ';
        $sql .= '   , :timeRangeTanka3 ';
        $sql .= '   , :timeRangeTankaKubun3 ';
        $sql .= '   , :timeRangeStartTime4 ';
        $sql .= '   , :midnightSetting4 ';
        $sql .= '   , :timeRangeTanka4 ';
        $sql .= '   , :timeRangeTankaKubun4 ';
        $sql .= '   , :overtimeWorkTankaUpSetting ';
        $sql .= '   , :overtimeWorkTankaUpKubun ';
        $sql .= '   , :applyTargetMonday ';
        $sql .= '   , :applyTargetTuesday ';
        $sql .= '   , :applyTargetWednesday ';
        $sql .= '   , :applyTargetThursday ';
        $sql .= '   , :applyTargetFriday ';
        $sql .= '   , :applyTargetSaturday ';
        $sql .= '   , :applyTargetSunday ';
        $sql .= '   , :applyTargetHolidayYesterday ';
        $sql .= '   , :applyTargetHoliday ';
        $sql .= '   , :applyTargetTermKubun ';
        $sql .= '   , :userId ';
        $sql .= '   , :updateDatetime ';
        $sql .= ' ) ';


        $stmt = $this->prepare($sql);
        $stmt->bindDecValue('kigyoCode', $this->getAspitSession()->workComCode());
        $stmt->bindStrValue('userId', $this->getAspitSession()->logonUserId());
        $stmt->bindStrValue('updateDatetime', $dataList['updateDatetime']);
        $stmt->bindDecValue('tenpoCode', $dataList['tenpo']);
        $stmt->bindDecValue('gyotaiCode', $dataList['gyotai']);
        $stmt->bindDecValue('applyKubun', $dataList['apply']);
        $stmt = $this->bindTankaTimeSettingParameter($stmt, $dataList, self::BIND_MODE_UPDATE);

        //SQL実行
        $rowCount = $stmt->executeSql();
        return $rowCount;
    }

    /**
     * [M_単価時間設定]登録更新パラメータ宣言用
     *
     * @param AspitStatement $stmt     ステートメントクラス
     * @param array          $dataList 更新値
     * @param string         $mode     モード(1:登録更新 2:再計算対象)
     * @return AspitStatement
     * @throws \App\Common\Exception\AspitDatabaseArgumentException
     */
    public function bindTankaTimeSettingParameter(AspitStatement $stmt, array $dataList, string $mode): AspitStatement
    {

        if ($mode === "1") {
            $stmt->bindStrValue('applyName', $dataList['applyKubunName']);
            $stmt->bindStrValue('applyShortName', $dataList['applyKubunShortName']);
        }
        $stmt->bindDecValue('priorityRanking', $dataList['priorityRanking'] !== '' ? $dataList['priorityRanking'] : '99');

        //基本単価UP
        if ($dataList['weekDayTankaUp'] !== '') {
            if ($dataList['weekDayTankaUpKubun'] === '0') {
                //金額
                $stmt->bindDecValue('weekDayTankaUpSetting', $dataList['weekDayTankaUp']);
            } else {
                //％ＵＰ
                $stmt->bindDecValue('weekDayTankaUpSetting', bcdiv($dataList['weekDayTankaUp'], '100', 4));
            }
        } else {
            //入力無し
            $stmt->bindDecValue('weekDayTankaUpSetting', '0');
        }
        if ($dataList['weekDayTankaUpKubun'] !== '') {
            //入力有り
            $stmt->bindDecValue('weekDayTankaUpKubun', $dataList['weekDayTankaUpKubun']);
        } else {
            //入力無し
            $stmt->bindDecValue('weekDayTankaUpKubun', '0');
        }
        //特別単価UP
        if ($dataList['apply'] !== '0') {
            //基本以外
            $stmt->bindDecValue('specialTankaUpApply', $dataList['specialTankaUpApply'] === null ? '0' : '1');
        } else {
            //基本設定
            $stmt->bindDecValue('specialTankaUpApply', '0');
        }


        //単価時間帯1
        if ($dataList['timeRangeStartTimeHour1'] !== '' && $dataList['timeRangeStartTimeMinute1'] !== '') {
            //入力有り
            $stmt->bindStrValue('timeRangeStartTime1', $dataList['timeRangeStartTimeHour1'] . ':' . $dataList['timeRangeStartTimeMinute1']);
        } else {
            //入力無し
            $stmt->bindStrValue('timeRangeStartTime1', '');
        }
        $stmt->bindDecValue('midnightSetting1', $dataList['midnightSetting1']);
        if ($dataList['timeRangeTanka1'] !== '') {
            //入力有り
            if ($dataList['timeRangeTankaKubun1'] === '0') {
                $stmt->bindDecValue('timeRangeTanka1', $dataList['timeRangeTanka1']);
            } else {
                $stmt->bindDecValue('timeRangeTanka1', bcdiv($dataList['timeRangeTanka1'], '100', 4));
            }
        } else {
            //入力無し
            $stmt->bindDecValue('timeRangeTanka1', '0');
        }
        if ($dataList['timeRangeTankaKubun1'] !== '') {
            //入力有り
            $stmt->bindDecValue('timeRangeTankaKubun1', $dataList['timeRangeTankaKubun1']);
        } else {
            //入力無し
            $stmt->bindDecValue('timeRangeTankaKubun1', '0');
        }

        //単価時間帯2
        if ($dataList['timeRangeStartTimeHour2'] !== '' && $dataList['timeRangeStartTimeMinute2'] !== '') {
            //入力有り
            $stmt->bindStrValue('timeRangeStartTime2', $dataList['timeRangeStartTimeHour2'] . ':' . $dataList['timeRangeStartTimeMinute2']);
        } else {
            //入力無し
            $stmt->bindStrValue('timeRangeStartTime2', '');
        }
        $stmt->bindDecValue('midnightSetting2', $dataList['midnightSetting2']);
        if ($dataList['timeRangeTanka2'] !== '') {
            //入力有り
            if ($dataList['timeRangeTankaKubun2'] === '0') {
                $stmt->bindDecValue('timeRangeTanka2', $dataList['timeRangeTanka2']);
            } else {
                $stmt->bindDecValue('timeRangeTanka2', bcdiv($dataList['timeRangeTanka2'], '100', 4));
            }
        } else {
            //入力無し
            $stmt->bindDecValue('timeRangeTanka2', '0');
        }
        if ($dataList['timeRangeTankaKubun2'] !== '') {
            //入力有り
            $stmt->bindDecValue('timeRangeTankaKubun2', $dataList['timeRangeTankaKubun2']);
        } else {
            //入力無し
            $stmt->bindDecValue('timeRangeTankaKubun2', '0');
        }

        //単価時間帯3
        if ($dataList['timeRangeStartTimeHour3'] !== '' && $dataList['timeRangeStartTimeMinute3'] !== '') {
            //入力有り
            $stmt->bindStrValue('timeRangeStartTime3', $dataList['timeRangeStartTimeHour3'] . ':' . $dataList['timeRangeStartTimeMinute3']);
        } else {
            //入力無し
            $stmt->bindStrValue('timeRangeStartTime3', '');
        }
        $stmt->bindDecValue('midnightSetting3', $dataList['midnightSetting3']);
        if ($dataList['timeRangeTanka3'] !== '') {
            //入力有り
            if ($dataList['timeRangeTankaKubun3'] === '0') {
                $stmt->bindDecValue('timeRangeTanka3', $dataList['timeRangeTanka3']);
            } else {
                $stmt->bindDecValue('timeRangeTanka3', bcdiv($dataList['timeRangeTanka3'], '100', 4));
            }
        } else {
            //入力無し
            $stmt->bindDecValue('timeRangeTanka3', '0');
        }
        if ($dataList['timeRangeTankaKubun3'] !== '') {
            //入力有り
            $stmt->bindDecValue('timeRangeTankaKubun3', $dataList['timeRangeTankaKubun3']);
        } else {
            $stmt->bindDecValue('timeRangeTankaKubun3', '0');
        }

        //単価時間帯4
        if ($dataList['timeRangeStartTimeHour4'] !== '' && $dataList['timeRangeStartTimeMinute4'] !== '') {
            //入力有り
            $stmt->bindStrValue('timeRangeStartTime4', $dataList['timeRangeStartTimeHour4'] . ':' . $dataList['timeRangeStartTimeMinute4']);
        } else {
            //入力無し
            $stmt->bindStrValue('timeRangeStartTime4', '');
        }
        $stmt->bindDecValue('midnightSetting4', $dataList['midnightSetting4']);
        if ($dataList['timeRangeTanka4'] !== '') {
            //入力有り
            if ($dataList['timeRangeTankaKubun4'] === '0') {
                $stmt->bindDecValue('timeRangeTanka4', $dataList['timeRangeTanka4']);
            } else {
                $stmt->bindDecValue('timeRangeTanka4', bcdiv($dataList['timeRangeTanka4'], '100', 4));
            }
        } else {
            //入力無し
            $stmt->bindDecValue('timeRangeTanka4', '0');
        }
        if ($dataList['timeRangeTankaKubun4'] !== '') {
            //入力有り
            $stmt->bindDecValue('timeRangeTankaKubun4', $dataList['timeRangeTankaKubun4']);
        } else {
            //入力無し
            $stmt->bindDecValue('timeRangeTankaKubun4', '0');
        }

        //残業単価
        if ($dataList['overtimeWorkTankaUp'] !== '') {
            //入力有り
            if ($dataList['overtimeWorkTankaUpKubun'] === '0') {
                $stmt->bindDecValue('overtimeWorkTankaUpSetting', $dataList['overtimeWorkTankaUp']);
            } else {
                $stmt->bindDecValue('overtimeWorkTankaUpSetting', bcdiv($dataList['overtimeWorkTankaUp'], '100', 4));
            }
        } else {
            //入力無し
            $stmt->bindDecValue('overtimeWorkTankaUpSetting', '0');
        }
        if ($dataList['overtimeWorkTankaUpKubun'] !== '') {
            //入力有り
            $stmt->bindDecValue('overtimeWorkTankaUpKubun', $dataList['overtimeWorkTankaUpKubun']);
        } else {
            //入力無し
            $stmt->bindDecValue('overtimeWorkTankaUpKubun', '0');
        }
        if ($dataList['applyTargetTermKubun'] === '0' && $dataList['apply'] !== '0') {
            //適用対象期間区分 = 0(適用対象) かつ 基本以外
            $stmt->bindDecValue('applyTargetMonday', $dataList['applyTargetMonday'] === null ? '0' : '1');
            $stmt->bindDecValue('applyTargetTuesday', $dataList['applyTargetTuesday'] === null ? '0' : '1');
            $stmt->bindDecValue('applyTargetWednesday', $dataList['applyTargetWednesday'] === null ? '0' : '1');
            $stmt->bindDecValue('applyTargetThursday', $dataList['applyTargetThursday'] === null ? '0' : '1');
            $stmt->bindDecValue('applyTargetFriday', $dataList['applyTargetFriday'] === null ? '0' : '1');
            $stmt->bindDecValue('applyTargetSaturday', $dataList['applyTargetSaturday'] === null ? '0' : '1');
            $stmt->bindDecValue('applyTargetSunday', $dataList['applyTargetSunday'] === null ? '0' : '1');
            $stmt->bindDecValue('applyTargetHolidayYesterday', $dataList['applyTargetHolidayYesterday'] === null ? '0' : '1');
            $stmt->bindDecValue('applyTargetHoliday', $dataList['applyTargetHoliday'] === null ? '0' : '1');
        } else {
            $stmt->bindDecValue('applyTargetMonday', '0');
            $stmt->bindDecValue('applyTargetTuesday', '0');
            $stmt->bindDecValue('applyTargetWednesday', '0');
            $stmt->bindDecValue('applyTargetThursday', '0');
            $stmt->bindDecValue('applyTargetFriday', '0');
            $stmt->bindDecValue('applyTargetSaturday', '0');
            $stmt->bindDecValue('applyTargetSunday', '0');
            $stmt->bindDecValue('applyTargetHolidayYesterday', '0');
            $stmt->bindDecValue('applyTargetHoliday', '0');
        }
        if ($dataList['apply'] !== '0') {
            //基本以外
            $stmt->bindDecValue('applyTargetTermKubun', $dataList['applyTargetTermKubun']);
        } else {
            //基本
            $stmt->bindDecValue('applyTargetTermKubun', '0');
        }

        return $stmt;
    }

    /**
     * [M_単価時間設定適用期間]削除処理
     *
     * @param array $dataList 更新用データ
     * @return int 削除数
     * @return string $mode 1:登録時 2:削除時
     * @throws AspitDatabaseException
     */
    public function deleteTankaTimeSettingBySetting(array $dataList): int
    {
        $sql = <<<SQL
DELETE FROM [dbo].M_単価時間設定
WHERE [dbo].M_単価時間設定.企業CD = :kigyoCode
  AND [dbo].M_単価時間設定.業態CD = :gyotaiCode
  AND [dbo].M_単価時間設定.店舗CD = :tenpoCode 
  AND [dbo].M_単価時間設定.適用区分 = :applyKubun
SQL;

        $stmt = $this->prepare($sql);
        $stmt->bindDecValue('kigyoCode', $this->getAspitSession()->workComCode());
        $stmt->bindDecValue('tenpoCode', $dataList['tenpo']);
        $stmt->bindDecValue('gyotaiCode', $dataList['gyotai']);
        $stmt->bindDecValue('applyKubun', $dataList['apply']);
        //SQL実行
        $rowCount = $stmt->executeSql();
        return $rowCount;
    }

    /**
     * [M_単価時間設定適用期間]削除処理
     *
     * @param array $dataList 更新用データ
     * @return int 削除数
     * @return string $mode 1:登録時 2:削除時
     * @throws AspitDatabaseException
     */
    public function deleteTankaTimeSetting(array $dataList): int
    {
        $sql = <<<SQL
DELETE FROM [dbo].M_単価時間設定
WHERE [dbo].M_単価時間設定.企業CD = :kigyoCode
  AND [dbo].M_単価時間設定.業態CD = :gyotaiCode
  AND [dbo].M_単価時間設定.店舗CD = :tenpoCode 
SQL;

        $stmt = $this->prepare($sql);
        $stmt->bindDecValue('kigyoCode', $this->getAspitSession()->workComCode());
        $stmt->bindDecValue('tenpoCode', $dataList['tenpo']);
        $stmt->bindDecValue('gyotaiCode', $dataList['gyotai']);
        //SQL実行
        $rowCount = $stmt->executeSql();
        return $rowCount;
    }

    /**
     * [M_単価時間設定適用期間]削除処理
     *
     * @param array  $dataList 更新用データ
     * @param string $mode     1:適用区分削除時 2:全削除時
     * @return int 削除数
     * @throws AspitDatabaseException
     */
    public function deleteTankaTimeSettingApplyRange(array $dataList, string $mode): int
    {
        $sql = <<<SQL
DELETE FROM [dbo].M_単価時間設定適用期間
WHERE [dbo].M_単価時間設定適用期間.企業CD = :kigyoCode
  AND [dbo].M_単価時間設定適用期間.業態CD = :gyotaiCode
  AND [dbo].M_単価時間設定適用期間.店舗CD = :tenpoCode
  
SQL;
        if ($mode === '1') {
            $sql .= 'AND [dbo].M_単価時間設定適用期間.適用区分 = :applyKubun';
        }

        $stmt = $this->prepare($sql);
        $stmt->bindDecValue('kigyoCode', $this->getAspitSession()->workComCode());
        $stmt->bindDecValue('tenpoCode', $dataList['tenpo']);
        $stmt->bindDecValue('gyotaiCode', $dataList['gyotai']);
        if ($mode === '1') {
            $stmt->bindDecValue('applyKubun', $dataList['apply']);
        }
        //SQL実行
        $rowCount = $stmt->executeSql();
        return $rowCount;
    }

    /**
     * [M_単価時間設定適用期間]登録処理
     *
     * @param array $dataList        登録用データ
     * @param int   $idx             インデックス
     * @param int   $applyTermNumber 適用期間NO
     * @return int 登録数
     * @throws AspitDatabaseException
     * @throws \App\Common\Exception\AspitDatabaseArgumentException
     */
    public function insertTankaTimeSettingApplyRange(array $dataList, int $idx, int $applyTermNumber): int
    {

        $sql = <<<SQL
INSERT INTO [M_単価時間設定適用期間] ( 
  企業CD
  , [業態CD]
  , [店舗CD]
  , [適用区分]
  , [適用期間NO]
  , [適用単位区分]
  , [適用範囲区分]
  , [適用開始日]
  , [適用終了日]

  , [ﾕｰｻﾞID]
  , [更新日付]
) 
VALUES ( 
  :kigyoCode
  , :gyotaiCode
  , :tenpoCode
  , :applyKubun
  , :applyTermNumber
  , :applyTermUnitKubun
  , :applyTermRangeKubun
  , :applyTermSettingDateFrom
  , :applyTermSettingDateTo 
  , :userId
  , :updateDatetime
) 
SQL;


        $stmt = $this->prepare($sql);
        $stmt->bindDecValue('kigyoCode', $this->getAspitSession()->workComCode());
        $stmt->bindStrValue('userId', $this->getAspitSession()->logonUserId());
        $stmt->bindStrValue('updateDatetime', $dataList['updateDatetime']);
        $stmt->bindDecValue('tenpoCode', $dataList['tenpo']);
        $stmt->bindDecValue('gyotaiCode', $dataList['gyotai']);
        $stmt->bindDecValue('applyKubun', $dataList['apply']);

        $stmt->bindDecValue('applyTermNumber', (string)$applyTermNumber);
        $stmt->bindDecValue('applyTermRangeKubun', $dataList["applyTermRangeKubun-" . $idx]);
        $stmt->bindDecValue('applyTermUnitKubun', $dataList["applyTermUnitKubun-" . $idx]);

        if ($dataList["applyTermUnitKubun-" . $idx] === '0') {
            //適用期間単位区分が0(年月日)の場合
            $stmt->bindStrValue('applyTermSettingDateFrom', $dataList["applyTermSettingDateFrom-" . $idx . "_Y"] . '/' . $dataList["applyTermSettingDateFrom-" . $idx . "_M"] . '/' . $dataList["applyTermSettingDateFrom-" . $idx . "_D"]);
        } else {
            //適用期間単位区分が1(月日)の場合
            $stmt->bindStrValue('applyTermSettingDateFrom', $dataList["applyTermSettingMonthFrom-" . $idx] . '/' . $dataList["applyTermSettingDayFrom-" . $idx]);
        }

        if ($dataList["applyTermRangeKubun-" . $idx] === '0') {
            //適用期間範囲区分が0(日指定)の場合
            $stmt->bindStrValue('applyTermSettingDateTo', '');
        } else {
            //適用期間範囲区分が1(期間指定)の場合
            if ($dataList["applyTermUnitKubun-" . $idx] === '0') {
                //適用期間単位区分が0(年月日)の場合
                $stmt->bindStrValue('applyTermSettingDateTo', $dataList["applyTermSettingDateTo-" . $idx . "_Y"] . '/' . $dataList["applyTermSettingDateTo-" . $idx . "_M"] . '/' . $dataList["applyTermSettingDateTo-" . $idx . "_D"]);
            } else {
                //適用期間単位区分が1(月日)の場合
                $stmt->bindStrValue('applyTermSettingDateTo', $dataList["applyTermSettingMonthTo-" . $idx] . '/' . $dataList["applyTermSettingDayTo-" . $idx]);
            }

        }


        //SQL実行
        $rowCount = $stmt->executeSql();
        return $rowCount;
    }

    /**
     * [M_勤怠基本]更新処理
     *
     * @param array $dataList 更新用データ
     * @return int 更新数
     * @throws AspitDatabaseException
     */
    public function updateKintaiMaster(array $dataList): int
    {
        $sql = '';
        $sql .= ' UPDATE M_勤怠基本 ';
        $sql .= ' SET ';
        $sql .= '   M_勤怠基本.ﾕｰｻﾞID = :userId ';
        $sql .= '   , M_勤怠基本.更新日付 = :updateDatetime ';
        $sql .= '   , M_勤怠基本.単価1開始時間 = :timeRangeStartTime1 ';
        $sql .= '   , M_勤怠基本.単価2開始時間 = :timeRangeStartTime2 ';
        $sql .= '   , M_勤怠基本.単価3開始時間 = :timeRangeStartTime3 ';
        $sql .= '   , M_勤怠基本.単価4開始時間 = :timeRangeStartTime4 ';
        $sql .= ' WHERE ';
        $sql .= '   M_勤怠基本.企業CD = :kigyoCode ';


        $stmt = $this->prepare($sql);
        $stmt->bindDecValue('kigyoCode', $this->getAspitSession()->workComCode());
        $stmt->bindStrValue('userId', $this->getAspitSession()->logonUserId());
        $stmt->bindStrValue('updateDatetime', $dataList['updateDatetime']);
        for ($idx = 1; $idx <= 4; $idx++) {
            //単価時間帯
            if ($dataList['timeRangeStartTimeHour' . $idx] !== '' && $dataList['timeRangeStartTimeMinute' . $idx] !== '') {
                //入力有り
                $stmt->bindStrValue('timeRangeStartTime' . $idx, $dataList['timeRangeStartTimeHour' . $idx] . ':' . $dataList['timeRangeStartTimeMinute' . $idx]);
            } else {
                //入力無し
                $stmt->bindStrValue('timeRangeStartTime' . $idx, '');
            }

        }
        //SQL実行
        $rowCount = $stmt->executeSql();
        return $rowCount;
    }

    /**
     * [M_ｼﾌﾄ基本]更新処理
     *
     * @param array $dataList 更新用データ
     * @return int 更新数
     * @throws AspitDatabaseException
     */
    public function updateShiftMaster(array $dataList): int
    {
        $sql = '';
        $sql .= ' UPDATE M_ｼﾌﾄ基本 ';
        $sql .= ' SET ';
        $sql .= '   M_ｼﾌﾄ基本.ﾕｰｻﾞID = :userId ';
        $sql .= '   , M_ｼﾌﾄ基本.更新日付 = :updateDatetime ';
        $sql .= '   , M_ｼﾌﾄ基本.単価1時間 = :timeRangeStartTime1 ';
        $sql .= '   , M_ｼﾌﾄ基本.単価2時間 = :timeRangeStartTime2 ';
        $sql .= '   , M_ｼﾌﾄ基本.単価3時間 = :timeRangeStartTime3 ';
        $sql .= '   , M_ｼﾌﾄ基本.単価4時間 = :timeRangeStartTime4 ';
        $sql .= ' WHERE ';
        $sql .= '   M_ｼﾌﾄ基本.企業CD = :kigyoCode ';


        $stmt = $this->prepare($sql);
        $stmt->bindDecValue('kigyoCode', $this->getAspitSession()->workComCode());
        $stmt->bindStrValue('userId', $this->getAspitSession()->logonUserId());
        $stmt->bindStrValue('updateDatetime', $dataList['updateDatetime']);
        for ($idx = 1; $idx <= 4; $idx++) {
            //単価時間帯
            if ($dataList['timeRangeStartTimeHour' . $idx] !== '' && $dataList['timeRangeStartTimeMinute' . $idx] !== '') {
                //入力有り
                $stmt->bindStrValue('timeRangeStartTime' . $idx, $dataList['timeRangeStartTimeHour' . $idx] . ':' . $dataList['timeRangeStartTimeMinute' . $idx]);
            } else {
                //入力無し
                $stmt->bindStrValue('timeRangeStartTime' . $idx, '');
            }

        }
        //SQL実行
        $rowCount = $stmt->executeSql();
        return $rowCount;
    }

    /**
     * [TMP_日別店舗別単価時間設定]削除処理
     *
     * @return int 削除数
     * @throws AspitDatabaseException
     */
    public function deleteTmpTankaTimeSettingByTenpoByDay(): int
    {
        $sql = <<<SQL
DELETE FROM [dbo].TMP_日別店舗別単価時間設定
WHERE [dbo].TMP_日別店舗別単価時間設定.企業CD = :kigyoCode1
    OR EXISTS (SELECT * 
     FROM M_店舗 
    WHERE M_店舗.企業CD = [dbo].TMP_日別店舗別単価時間設定.企業CD 
      AND M_店舗.店舗CD = [dbo].TMP_日別店舗別単価時間設定.店舗CD 
      AND M_店舗.FCｵｰﾅｰ企業CD = :kigyoCode2
    )
SQL;

        $stmt = $this->prepare($sql);
        $stmt->bindStrValue('kigyoCode1', $this->getAspitSession()->workComCode());
        $stmt->bindStrValue('kigyoCode2', $this->getAspitSession()->workComCode());
        //SQL実行
        $rowCount = $stmt->executeSql();
        return $rowCount;
    }

#endregion

#region 再計算対象

    /**
     * [M_単価時間設定]設定変更チェック処理。
     * @param array $dataList 更新用データ
     * @return bool True : 存在する(更新する) False:存在しない(登録する)
     * @throws AspitDatabaseException DBエラー発生時
     */
    public function selectExistsSameTankaTimeSetting(array $dataList): bool
    {
        //SQL構築
        $sql = <<<SQL

SELECT * 
FROM M_単価時間設定
WHERE [M_単価時間設定].[企業CD] = :kigyoCode
 AND [M_単価時間設定].[業態CD] = :gyotaiCode
 AND [M_単価時間設定].[店舗CD] = :tenpoCode
 AND M_単価時間設定.適用区分 = :applyKubun 
 AND M_単価時間設定.優先順位 = :priorityRanking 
 AND M_単価時間設定.基本単価UP設定 = :weekDayTankaUpSetting 
 AND M_単価時間設定.基本単価UP設定区分 = :weekDayTankaUpKubun 
 AND M_単価時間設定.特定単価UP区分 = :specialTankaUpApply 
 AND M_単価時間設定.単価1開始時間 = :timeRangeStartTime1 
 AND M_単価時間設定.深夜区分1 = :midnightSetting1 
 AND M_単価時間設定.単価1UP設定 = :timeRangeTanka1 
 AND M_単価時間設定.単価1UP設定区分 = :timeRangeTankaKubun1 
 AND M_単価時間設定.単価2開始時間 = :timeRangeStartTime2 
 AND M_単価時間設定.深夜区分2 = :midnightSetting2 
 AND M_単価時間設定.単価2UP設定 = :timeRangeTanka2 
 AND M_単価時間設定.単価2UP設定区分 = :timeRangeTankaKubun2 
 AND M_単価時間設定.単価3開始時間 = :timeRangeStartTime3 
 AND M_単価時間設定.深夜区分3 = :midnightSetting3 
 AND M_単価時間設定.単価3UP設定 = :timeRangeTanka3 
 AND M_単価時間設定.単価3UP設定区分 = :timeRangeTankaKubun3 
 AND M_単価時間設定.単価4開始時間 = :timeRangeStartTime4 
 AND M_単価時間設定.深夜区分4 = :midnightSetting4 
 AND M_単価時間設定.単価4UP設定 = :timeRangeTanka4 
 AND M_単価時間設定.単価4UP設定区分 = :timeRangeTankaKubun4 
 AND M_単価時間設定.残業UP設定 = :overtimeWorkTankaUpSetting  
 AND M_単価時間設定.残業UP設定区分 = :overtimeWorkTankaUpKubun 
 AND M_単価時間設定.適用対象月曜 = :applyTargetMonday 
 AND M_単価時間設定.適用対象火曜 = :applyTargetTuesday 
 AND M_単価時間設定.適用対象水曜 = :applyTargetWednesday 
 AND M_単価時間設定.適用対象木曜 = :applyTargetThursday 
 AND M_単価時間設定.適用対象金曜 = :applyTargetFriday 
 AND M_単価時間設定.適用対象土曜 = :applyTargetSaturday 
 AND M_単価時間設定.適用対象日曜 = :applyTargetSunday 
 AND M_単価時間設定.適用対象祝前日 = :applyTargetHolidayYesterday 
 AND M_単価時間設定.適用対象祝日 = :applyTargetHoliday 
 AND M_単価時間設定.適用対象期間区分 = :applyTargetTermKubun 
SQL;
        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindStrValue('kigyoCode', $this->getAspitSession()->workComCode());
        $stmt->bindDecValue('tenpoCode', $dataList['tenpo']);
        $stmt->bindDecValue('gyotaiCode', $dataList['gyotai']);
        $stmt->bindDecValue('applyKubun', $dataList['apply']);

        $stmt = $this->bindTankaTimeSettingParameter($stmt, $dataList, self::BIND_MODE_RE_CALCULATE);

        //存在チェック
        return $stmt->selectExistData();
    }

    /**
     * [M_勤怠基本]取得処理
     *
     * @param array $dataList 更新値
     * @return array
     * @throws AspitDatabaseException
     */
    public function selectKintaiMaster(array $dataList): array
    {

        //SQL構築
        /** @noinspection SqlResolve */
        $sql = <<<SQL
SELECT 
  M_企業.企業CD 
, M_勤怠基本.締日
, M_勤怠基本.締日PA
, M_勤怠基本.月度ﾌﾗｸﾞ
, M_勤怠基本.月度ﾌﾗｸﾞPA
, M_企業.年度ﾌﾗｸﾞ
FROM M_企業 WITH(NOLOCK)
 LEFT JOIN M_店舗 WITH(NOLOCK)
 ON M_店舗.企業CD = M_企業.企業CD
 AND M_店舗.店舗CD = :tenpoCode
 LEFT JOIN M_企業修正 WITH(NOLOCK)
 ON M_企業修正.企業CD = M_店舗.FCｵｰﾅｰ企業CD
 LEFT JOIN M_勤怠基本 WITH(NOLOCK)
 ON M_勤怠基本.企業CD = CASE WHEN ISNULL(M_企業修正.ＦＣ店舗設定, 0) = 0 OR ISNULL(M_店舗.店舗CD, 0) = 0 
                              THEN M_企業.企業CD 
                              ELSE M_店舗.FCｵｰﾅｰ企業CD
                        END
WHERE M_企業.企業CD = :kigyoCode

SQL;

        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindDecValue('kigyoCode', $this->getAspitSession()->workComCode());
        $stmt->bindDecValue('tenpoCode', $dataList['tenpo']);
        //複数項目取得
        try {
            return $stmt->selectFirstRow();
        } catch (AspitNoRecordException $e) {
            throw new AspitDatabaseException('企業マスタ設定なし');
        }
    }

    /**
     * [M_勤怠基本]自企業設定取得
     *
     * @return array
     * @throws AspitDatabaseException
     */
    public function selectKintaiMasterOwnKigyoSetting(): array
    {

        //SQL構築
        $sql = <<<SQL
SELECT 
  M_勤怠基本.企業CD 
  , M_勤怠基本.[有休管理設定ﾌﾗｸﾞ]
  , M_勤怠基本.ｼﾌﾄ使用区分
FROM M_勤怠基本 WITH(NOLOCK)
WHERE M_勤怠基本.企業CD = :kigyoCode

SQL;

        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindDecValue('kigyoCode', $this->getAspitSession()->workComCode());
        //複数項目取得
        try {
            return $stmt->selectFirstRow();
        } catch (AspitNoRecordException $e) {
            throw new AspitDatabaseException('勤怠基本マスタ設定なし');
        }
    }

    /**
     * 再計算対象ワーク登録処理
     *
     * @param array  $dataList    更新値
     * @param string $getsudo     月度
     * @param array  $getsudoDate 'from' -> 月度開始日 'to' -> 月度終了日
     * @param bool   $isShain     true:社員 false:PA
     * @throws AspitDatabaseException
     */
    public function insertKintaiReCalculatePersonalCost_Work(array $dataList,
                                                             string $getsudo,
                                                             array $getsudoDate,
                                                             bool $isShain)
    {
        if ($isShain) {
            $sqlShainKubun = ' AND [TMP_社員].[社員区分] = 0';
        } else {
            $sqlShainKubun = ' AND [TMP_社員].[社員区分] <> 0';
        }

        /** @noinspection SqlResolve */
        $sql = <<<SQL
INSERT INTO WM_勤怠実績再計算対象社員
(
 [作成日時] 
,[AspitID] 
,[企業CD] 
,[社員CD] 
,[対象月度] 
,[入力元区分] 
,[再計算対象区分] 
,[対象月度開始日] 
,[対象月度終了日] 
,[給与区分] 
,[時間まるめ再計算ﾌﾗｸﾞ]
)
SELECT
  :createDatetime1
, :aspitId1
, [TMP_社員].[企業CD]
, [TMP_社員].[社員CD]
, :targetGetsudo
, 1 --勤怠基本マスタ
, :reCalculateTargetKubun
, :targetDateFrom1
, :targetDateTo1
, [TMP_社員].[給与区分]
, :timeRoundReCalculateFlag1
FROM (
{$this->createSQLReCalculateTargetShainInformation(true, true, '', '')}
) AS TMP_社員
WHERE [TMP_社員].[参照企業CD] = :kigyoCode
{$sqlShainKubun}

--B_勤怠実績締集計Fに存在しない
AND NOT EXISTS(
 SELECT * 
 FROM [B_勤怠実績締集計F] WITH(NOLOCK) 
 WHERE [B_勤怠実績締集計F].[企業CD]  =[TMP_社員].[企業CD] 
 AND [B_勤怠実績締集計F].[社員CD] = [TMP_社員].[社員CD] 
 AND [B_勤怠実績締集計F].[年月] =  :createSQLKintaiShimeTotalNengetsu 
)

--B_勤怠再計算対象Fに存在しない
AND NOT EXISTS(
 SELECT * 
 FROM [B_勤怠実績再計算対象] WITH(NOLOCK) 
 WHERE [B_勤怠実績再計算対象].[企業CD]  =[TMP_社員].[企業CD] 
 AND [B_勤怠実績再計算対象].[社員CD] = [TMP_社員].[社員CD] 
 AND [B_勤怠実績再計算対象].[対象月度] = :createSQLReCalculateTargetGetsudo 
 AND [B_勤怠実績再計算対象].[入力元区分] = 1 
 AND [B_勤怠実績再計算対象].[時間まるめ再計算ﾌﾗｸﾞ] >= :timeRoundReCalculateFlag2 --[時間まるめ再計算ﾌﾗｸﾞ]が1の場合、0のレコードは必要なし
 AND [B_勤怠実績再計算対象].[再計算対象区分] = :createSQLReCalculateTargetReCalculateTargetKubun 
)

SQL;

        if ($dataList['tenpo'] === '0') {
            //企業設定もしくは業態設定の場合、店舗設定がない
            $sql .= ' AND NOT EXISTS( ';
            $sql .= ' SELECT * ';
            $sql .= ' FROM M_単価時間設定 WITH (NOLOCK) ';
            $sql .= ' WHERE M_単価時間設定.企業CD = [TMP_社員].企業CD ';
            $sql .= '  AND M_単価時間設定.業態CD = 0 ';
            $sql .= '  AND M_単価時間設定.店舗CD = [TMP_社員].現店舗CD ';
            $sql .= '  AND M_単価時間設定.適用区分 = 0 ';
            $sql .= '  ) ';

            if ($dataList['gyotai'] === '0') {
                //企業設定の場合、業態設定がない※FC店舗はのぞく(企業CD=参照企業CDのみ)
                $sql .= ' AND NOT EXISTS( ';
                $sql .= ' SELECT * ';
                $sql .= ' FROM M_単価時間設定 WITH (NOLOCK) ';
                $sql .= ' WHERE M_単価時間設定.企業CD = [TMP_社員].企業CD ';
                $sql .= '  AND M_単価時間設定.企業CD = [TMP_社員].参照企業CD ';
                $sql .= '  AND M_単価時間設定.業態CD = [TMP_社員].業態CD ';
                $sql .= '  AND M_単価時間設定.店舗CD = 0 ';
                $sql .= '  AND M_単価時間設定.適用区分 = 0 ';
                $sql .= '  ) ';
            } else {
                //業態設定の場合
                //FC設定がない
                $sql .= ' AND NOT EXISTS( ';
                $sql .= ' SELECT * ';
                $sql .= ' FROM M_単価時間設定 WITH (NOLOCK) ';
                $sql .= ' WHERE M_単価時間設定.企業CD = [TMP_社員].企業CD ';
                $sql .= '  AND M_単価時間設定.企業CD <> [TMP_社員].参照企業CD ';
                $sql .= '  AND M_単価時間設定.業態CD = 0 ';
                $sql .= '  AND M_単価時間設定.店舗CD = 0 ';
                $sql .= '  AND M_単価時間設定.適用区分 = 0 ';
                $sql .= '  ) ';

                $sql .= ' AND [TMP_社員].[企業CD] = :kigyoCode2 ';
                $sql .= ' AND [TMP_社員].[業態CD] = :gyotaiCode ';
            }
        } else {
            //店舗設定の場合
            $sql .= ' AND [TMP_社員].[企業CD] = :kigyoCode3 ';
            $sql .= ' AND [TMP_社員].[現店舗CD] = :tenpoCode ';
        }


        $stmt = $this->prepare($sql);
        $stmt->bindStrValue('createDatetime1', $dataList['updateDatetime']);
        $stmt->bindStrValue('aspitId1', $this->getAspitSession()->aspitId());
        $stmt->bindStrValue('kigyoCode', $this->getAspitSession()->workComCode());
        $stmt->bindStrValue('targetGetsudo', $getsudo);
        $stmt->bindDecValue('reCalculateTargetKubun', self::RE_CALCULATE_KUBUN_PERSONAL_COST);
        $stmt->bindStrValue('targetDateFrom1', $getsudoDate['from']);
        $stmt->bindStrValue('targetDateTo1', $getsudoDate['to']);

        $stmt->bindStrValue('reCalculateTargetShainInformationUpdateDatetime', $dataList['updateDatetime']);
        $stmt->bindStrValue('reCalculateTargetShainInformationDate', $getsudoDate['from']);

        $stmt->bindStrValue('createSQLKintaiShimeTotalNengetsu', $getsudo);

        $stmt->bindStrValue('createSQLReCalculateTargetGetsudo', $getsudo);
        $stmt->bindDecValue('createSQLReCalculateTargetReCalculateTargetKubun', self::RE_CALCULATE_KUBUN_PERSONAL_COST);

        $stmt->bindDecValue('timeRoundReCalculateFlag1', '0');
        $stmt->bindDecValue('timeRoundReCalculateFlag2', '0');

        if ($dataList['gyotai'] !== '0') {
            $stmt->bindStrValue('kigyoCode2', $this->getAspitSession()->workComCode());
            $stmt->bindDecValue('gyotaiCode', $dataList['gyotai']);
        }
        if ($dataList['tenpo'] !== '0') {
            $stmt->bindStrValue('kigyoCode3', $this->getAspitSession()->workComCode());
            $stmt->bindDecValue('tenpoCode', $dataList['tenpo']);
        }

        //SQL実行
        $stmt->executeSql();

    }

    /**
     * 社員情報取得ＳＱＬ作成
     *
     * @param bool   $fcFlag   ＦＣフラグ
     * @param bool   $fcChange ＦＣ設定変更フラグ
     * @param string $optionSelect
     * @param string $optionWhere
     * @return string
     */
    public function createSQLReCalculateTargetShainInformation(bool $fcFlag, bool $fcChange, string $optionSelect, string $optionWhere): string
    {
        $sql = '';
        $sql .= '  SELECT ';
        $sql .= '    [M_社員].[企業CD] ';
        $sql .= '  , [M_社員].[社員CD] ';
        $sql .= '  , [M_社員].[社員区分] ';
        $sql .= '  , [M_社員].[給与区分] ';
        $sql .= '  , [M_社員].[交通費区分] ';
        $sql .= '  , [M_社員].[交通費上限] ';
        $sql .= '  , [M_社員].[交通費] ';
        $sql .= '  , [M_社員].[新交通費] ';
        $sql .= '  , CASE WHEN [M_社員].[新店舗開始日] <= :reCalculateTargetShainInformationUpdateDatetime ';
        $sql .= '      THEN [M_社員].[新店舗CD] ';
        $sql .= '      ELSE [M_社員].[店舗CD] ';
        $sql .= '    END AS 現店舗CD ';
        $sql .= '  , [M_社員].[交通費適用区分] ';

        if ($fcFlag) {
            $sql .= '  , IsNull([M_企業修正].[企業CD], [M_店舗].[企業CD]) AS 参照企業CD ';
            $sql .= '  , [M_店舗].[業態CD] ';
        }
        if ($optionSelect <> '') {
            $sql .= $optionSelect;
        }

        $sql .= '  FROM [M_社員] WITH(NOLOCK) ';
        if ($fcFlag) {
            $sql .= '    LEFT JOIN  [M_店舗] WITH(NOLOCK) ';
            $sql .= '  ON [M_社員].[企業CD] = [M_店舗].[企業CD] ';
            $sql .= '  AND CASE WHEN [M_社員].[新店舗開始日] <= :reCalculateTargetShainInformationDate ';
            $sql .= '      THEN [M_社員].[新店舗CD] ';
            $sql .= '      ELSE [M_社員].[店舗CD] ';
            $sql .= '    END = [M_店舗].[店舗CD] ';
            $sql .= '  LEFT JOIN [M_企業修正] WITH(NOLOCK) ';
            $sql .= '  ON [M_店舗].[FCｵｰﾅｰ企業CD] = [M_企業修正].[企業CD] ';
            if ($fcChange) {
                $sql .= '      AND ISNULL(M_企業修正.ＦＣ店舗設定, 0) = 1 '; //FC設定あり
            }
        }
        if ($optionWhere <> '') {
            $sql .= $optionWhere;
        }
        return $sql;
    }

    /**
     * 対象月度の[M_単価時間設定適用期間]一覧取得
     *
     * @param array $dataList    更新用データ
     * @param array $getsudoDate 'from' -> 月度開始日 'to' -> 月度終了日
     * @return array
     * @throws AspitDatabaseException
     */
    public function selectTankaTimeSettingApplyTermList(array $dataList, array $getsudoDate)
    {
        //SQL構築
        $sql = <<<SQL
SELECT
  [企業CD]
  , [業態CD]
  , [店舗CD]
  , [適用区分]
  , [適用期間NO]
  , [適用単位区分]
  , [適用範囲区分]
  , [適用開始日]
  , [適用終了日]
FROM [M_単価時間設定適用期間] WITH(NOLOCK)
WHERE [企業CD] = :kigyoCode 
  AND [業態CD] = :gyotaiCode 
  AND [店舗CD] = :tenpoCode 
  AND [適用区分] = :applyKubun 
  
  AND (
  ([適用開始日] >= :getsudoFrom1
  AND [適用開始日] <= :getsudoTo1)
  
  OR ( CASE WHEN [適用終了日] = '' THEN [適用開始日] ELSE [適用終了日] END >= :getsudoFrom2
  AND CASE WHEN [適用終了日] = '' THEN [適用開始日] ELSE [適用終了日] END <= :getsudoTo2)
  
  OR (  [適用開始日] >= :getsudoFrom3
  AND CASE WHEN [適用終了日] = '' THEN [適用開始日] ELSE [適用終了日] END <= :getsudoTo3)
  
  OR (  [適用開始日] <= :getsudoFrom4
  AND CASE WHEN [適用終了日] = '' THEN [適用開始日] ELSE [適用終了日] END >= :getsudoFrom5)
  )

SQL;
        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindStrValue('kigyoCode', $this->getAspitSession()->workComCode());
        $stmt->bindDecValue('tenpoCode', $dataList['tenpo']);
        $stmt->bindDecValue('gyotaiCode', $dataList['gyotai']);
        $stmt->bindDecValue('applyKubun', $dataList['apply']);
        $stmt->bindStrValue('getsudoFrom1', $getsudoDate['from']);
        $stmt->bindStrValue('getsudoFrom2', $getsudoDate['from']);
        $stmt->bindStrValue('getsudoFrom3', $getsudoDate['from']);
        $stmt->bindStrValue('getsudoFrom4', $getsudoDate['from']);
        $stmt->bindStrValue('getsudoFrom5', $getsudoDate['from']);
        $stmt->bindStrValue('getsudoTo1', $getsudoDate['to']);
        $stmt->bindStrValue('getsudoTo2', $getsudoDate['to']);
        $stmt->bindStrValue('getsudoTo3', $getsudoDate['to']);
        return $stmt->selectArrayData();
    }

    /**
     * [B_勤怠実績再計算対象]登録処理 人件費
     * ※タイムアウト回避のため、[WM_勤怠実績再計算対象社員]から対象企業リストを抽出して企業ごとに登録する。
     *
     * @param string $createDatetime 作成日時
     * @return int 登録数
     * @throws AspitDatabaseException
     */
    public function insertKintaiReCalculatePersonalCost(string $createDatetime)
    {
        //SQL構築
        $sql = <<<SQL
SELECT DISTINCT [企業CD]
  FROM [WM_勤怠実績再計算対象社員] WITH(NOLOCK)
 WHERE 作成日時 = :createDateTime
   AND AspitID  = :aspitId
   AND [入力元区分] = 1
   AND [再計算対象区分] = :reCalculateTargetKubun
SQL;
        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindStrValue('createDateTime', $createDatetime);
        $stmt->bindStrValue('aspitId', $this->getAspitSession()->aspitId());
        $stmt->bindDecValue('reCalculateTargetKubun', self::RE_CALCULATE_KUBUN_PERSONAL_COST);
        $targetKigyoList = $stmt->selectFirstCol();

        $sql = <<<SQL
INSERT INTO [B_勤怠実績再計算対象]
([企業CD]
,[社員CD]
,[対象月度]
,[入力元区分]
,[再計算対象区分]
,[時間まるめ再計算ﾌﾗｸﾞ])
 SELECT
  [WM_勤怠実績再計算対象社員].[企業CD]
, [WM_勤怠実績再計算対象社員].[社員CD]
, [WM_勤怠実績再計算対象社員].[対象月度]
, [WM_勤怠実績再計算対象社員].[入力元区分]
, [WM_勤怠実績再計算対象社員].[再計算対象区分]
, [WM_勤怠実績再計算対象社員].[時間まるめ再計算ﾌﾗｸﾞ]
 FROM [WM_勤怠実績再計算対象社員] WITH(NOLOCK)
 WHERE [WM_勤怠実績再計算対象社員].[AspitID] = :aspitId
 AND [WM_勤怠実績再計算対象社員].[作成日時] = :createDateTime
 AND [WM_勤怠実績再計算対象社員].[企業CD] = :targetKigyoCode
 AND [WM_勤怠実績再計算対象社員].[入力元区分] = 1 --勤怠基本マスタ
 AND [WM_勤怠実績再計算対象社員].[再計算対象区分] = :reCalculateTargetKubun
 AND
  EXISTS (
    SELECT *
    FROM [B_勤怠実績F] WITH(NOLOCK)
    INNER JOIN [VM_勤怠基本勤務区分設定2018] WITH(NOLOCK)
    ON [VM_勤怠基本勤務区分設定2018].[企業CD]  = [B_勤怠実績F].[企業CD]
    AND [VM_勤怠基本勤務区分設定2018].[店舗CD] = [B_勤怠実績F].[店舗CD]
    AND [VM_勤怠基本勤務区分設定2018].[区分]   = [B_勤怠実績F].[勤務区分]
    WHERE [B_勤怠実績F].[企業CD]  = [WM_勤怠実績再計算対象社員].[企業CD] 
    AND [B_勤怠実績F].[社員CD] = [WM_勤怠実績再計算対象社員].[社員CD] 
    AND [B_勤怠実績F].[年月日] BETWEEN [WM_勤怠実績再計算対象社員].[対象月度開始日] AND [WM_勤怠実績再計算対象社員].[対象月度終了日]
    AND ([B_勤怠実績F].[実労働時間] > 0
         OR [VM_勤怠基本勤務区分設定2018].[分類] IN (5, 6))
  )
 AND
  NOT EXISTS (
    SELECT *
    FROM [B_勤怠実績再計算対象] WITH(NOLOCK)
    WHERE [B_勤怠実績再計算対象].[企業CD]  = [WM_勤怠実績再計算対象社員].[企業CD] 
    AND [B_勤怠実績再計算対象].[社員CD] = [WM_勤怠実績再計算対象社員].[社員CD] 
    AND [B_勤怠実績再計算対象].[対象月度] = [WM_勤怠実績再計算対象社員].[対象月度] 
    AND [B_勤怠実績再計算対象].[入力元区分] = [WM_勤怠実績再計算対象社員].[入力元区分] 
    AND [B_勤怠実績再計算対象].[再計算対象区分] = [WM_勤怠実績再計算対象社員].[再計算対象区分] 
  )
SQL;
        $result = 0;
        $stmt = $this->prepare($sql);
        $stmt->bindStrValue('createDateTime', $createDatetime);
        $stmt->bindStrValue('aspitId', $this->getAspitSession()->aspitId());
        $stmt->bindDecValue('reCalculateTargetKubun', self::RE_CALCULATE_KUBUN_PERSONAL_COST);
        foreach ($targetKigyoList as $targetKigyoCode) {
            $stmt->bindIntValue('targetKigyoCode', $targetKigyoCode);
            //SQL実行
            $result += $stmt->executeSql();
        }
        return $result;
    }

#endregion

}
