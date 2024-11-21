<?php
/**
 * Aspit
 */
declare(strict_types=1);

namespace App\Controller\Food\Master\Dao;

//インポート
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
 * 「勤怠基本マスタ　所定時間所定日数」画面のDAOクラス。
 *
 * @category DataAccessObject
 * @version  Rev 18.8.3   No.17_088 勤怠大改修PJ_2次 新規作成 by 力久
 * @version  Rev 19.3.13  No.17_089 勤怠大改修PJ_3次（s-682） by 力久
 * @version  Rev 20.6.30  No.167 【保守】勤怠一覧表で人件費が表示されない（月給）(help-5716) by 松尾
 * @version  Rev 24.6.19  V2A9-1023 有休管理新機能の追加（2次）（s-1106） by 松本
 * @version  Rev 24.11.21 V2A9-1165 勤怠基本マスタ所定時間、所定日数の設定タイムアウト対応（help-12817） by 横尾
 */
class Tmf597Dao extends BaseAspitFoodDao
{

    //再計算対象　変更項目
    const RE_CALCULATE_NO_CHANGE  = '1'; //変更なし
    const RE_CALCULATE_SHAIN      = '2'; //社員項目
    const RE_CALCULATE_PA         = '3'; //PA項目
    const RE_CALCULATE_BOTH       = '4'; //所定時間所定日数
    const RE_CALCULATE_FIXED_TIME = '5'; //所定時間所定日数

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

    /**
     * [M_勤怠基本](自企業)取得
     *
     * @return array
     * @throws AspitDatabaseException
     */
    public function selectMKintaiMasterOwnKigyo(): array
    {
        //SQL構築
        $sql = <<<SQL
SELECT
  [企業CD]
  , [締日]
  , [月度ﾌﾗｸﾞ]
  , [締日PA]
  , [月度ﾌﾗｸﾞPA]
  , [日付切替時刻]
  , [単価1開始時間]
  , [深夜区分1]
  , [単価2開始時間]
  , [深夜区分2]
  , [単価3開始時間]
  , [深夜区分3]
  , [単価4開始時間]
  , [深夜区分4]
  , [金額計算端数]
  , [深夜残業率]
  , [休出残業率]
  , [出勤時間]
  , [出勤まるめ]
  , [遅刻時間]
  , [遅刻まるめ]
  , [早退時間]
  , [早退まるめ]
  , [休憩時間]
  , [休憩まるめ]
  , [普通残業上限]
  , [深夜残業上限]
  , [休出残業上限]
  , [普通残業端数]
  , [普通残業まるめ]
  , [深夜残業端数]
  , [深夜残業まるめ]
  , [休出残業端数]
  , [休出残業まるめ]
  , [WEB修正区分]
  , [EXE修正区分]
  , [退勤時間設定区分]
  , [人件費まるめ区分]
  , [人件費適用区分]
  , [ｼﾌﾄ反映ﾌﾗｸﾞ]
  , [ｶｳﾝﾄ1名称]
  , [ｶｳﾝﾄ2名称]
  , [ｶｳﾝﾄ3名称]
  , [ｶｳﾝﾄ4名称]
  , [ｶｳﾝﾄ5名称]
  , [ｶｳﾝﾄ1単価]
  , [ｶｳﾝﾄ2単価]
  , [ｶｳﾝﾄ3単価]
  , [ｶｳﾝﾄ4単価]
  , [ｶｳﾝﾄ5単価]
  , [ｶｳﾝﾄ1計上区分]
  , [ｶｳﾝﾄ2計上区分]
  , [ｶｳﾝﾄ3計上区分]
  , [ｶｳﾝﾄ4計上区分]
  , [ｶｳﾝﾄ5計上区分]
  , [本部承認区分]
  , [新旧勤怠管理区分]
  , [休憩打刻区分]
  , [休憩ﾎﾞﾀﾝ表示区分]
  , [休憩設定時間1]
  , [休憩設定時間2]
  , [静紋最大登録数]
  , [休憩時間まるめ区分]
  , [人件費表示時給者]
  , [人件費表示日給者]
  , [人件費表示月給者]
  , [月給計上]
  , [交通費計上]
  , [人件費表示区分]
  , [日付切替区分]
  , [退勤時間]
  , [研修完了時処理区分]
  , [社員研修期間区分]
  , [社員研修在籍期間月日区分]
  , [社員研修期間]
  , [ﾊﾟｰﾄ研修期間区分]
  , [ﾊﾟｰﾄ研修在籍期間月日区分]
  , [ﾊﾟｰﾄ研修期間]
  , [ｱﾙﾊﾞｲﾄ研修期間区分]
  , [ｱﾙﾊﾞｲﾄ研修在籍期間月日区分]
  , [ｱﾙﾊﾞｲﾄ研修期間]
  , [人件費累計開始日]
  , [人件費累計開始日PA]
  , [交通費加算区分]
  , [交通費支払元]
  , [部署管理単位]
  , [時間表示方法]
  , [勤怠実績修正区分]
  , [勤怠実績応援区分]
  , [勤怠実績応援区分PA]
  , [入社前猶予期間]
  , [退社後猶予期間]
  , [勤怠確認ｴﾗｰﾌﾗｸﾞ]
  , [応援時間まるめ適用区分]
  , [有休管理設定ﾌﾗｸﾞ]
  , [単価時間帯使用数]
  , [カウント使用数]
  , [勤怠実績警告使用ﾌﾗｸﾞ]
  , [再計算区分]
  , [再計算時刻]
  , [遅刻早退計算区分]
  , [遅刻早退計算区分P]
  , [遅刻早退計算区分A]
  , [個人情報入力区分]
  , [法定内残業区分]
  , [単価まるめ区分]
  , [時間外休出深夜計算順]
  , [曜日計算順]
  , [応援計算順]
  , [月給変動単価算出区分]
  , [時間外区分]
  , [週40時間超過ﾌﾗｸﾞ]
  , [深夜時間ﾌﾗｸﾞ]
  , [休日出勤ﾌﾗｸﾞ]
  , [欠勤適用ﾌﾗｸﾞ]
  , [休暇適用ﾌﾗｸﾞ]
  , [調整人件費使用数]
  , [調整人件費1名称]
  , [調整人件費2名称]
  , [調整人件費3名称]
  , [単価時間帯1名称]
  , [単価時間帯2名称]
  , [単価時間帯3名称]
  , [単価時間帯4名称]
  , [企業交通費上限]
  , [手当1名称]
  , [手当2名称]
  , [手当3名称]
  , [手当4名称]
  , [手当5名称]
  , [控除1名称]
  , [控除2名称]
  , [控除3名称]
  , [控除4名称]
  , [控除5名称]
  , [ﾏｲｶｰ交通費単価切替日]
  , [ﾘｯﾀｰ旧単価]
  , [ﾘｯﾀｰ新単価]
  , [走行距離]
  , [研修終了通知ﾌﾗｸﾞ]
  , [打刻まるめ区分]
  , [勤怠使用区分]
  , [データ移行中ﾌﾗｸﾞ]
  , [ｼﾌﾄ使用区分]
 FROM M_勤怠基本 WITH(NOLOCK)
 WHERE M_勤怠基本.企業CD = :kigyoCode

SQL;

        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindDecValue('kigyoCode', $this->getAspitSession()->workComCode());
        //SQL実行
        try {
            return $stmt->selectFirstRow();
        } catch (AspitNoRecordException $e) {
            throw new AspitDatabaseException('企業マスタ設定なし');
        }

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
        $sql .= ' LEFT JOIN M_所定時間設定 AS 対象設定 WITH(NOLOCK) ';
        $sql .= ' ON 対象設定.企業CD = M_企業.企業CD ';
        $sql .= ' AND 対象設定.店舗CD = 0 ';
        $sql .= ' AND 対象設定.業態CD = 0 ';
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
            $sql .= ' LEFT JOIN M_所定時間設定 AS 対象設定 WITH(NOLOCK) ';
            $sql .= ' ON 対象設定.企業CD = M_業態.企業CD ';
            $sql .= ' AND 対象設定.店舗CD = 0 ';
            $sql .= ' AND 対象設定.業態CD = M_業態.業態CD ';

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
        $sql = ' SELECT CASE WHEN ISNULL(M_所定時間設定.企業CD , 0) = 0 THEN 0 ELSE 1 END AS 設定フラグ ';
        $sql .= '       , M_所定時間設定.企業CD ';
        $sql .= '       , M_所定時間設定.店舗CD ';
        $sql .= '       , M_所定時間設定.業態CD ';
        $sql .= ' FROM M_所定時間設定 WITH(NOLOCK) ';
        $sql .= '  GROUP BY ';
        $sql .= '   M_所定時間設定 . 企業CD ';
        $sql .= '   , M_所定時間設定 . 店舗CD ';
        $sql .= '   , M_所定時間設定 . 業態CD ';

        return $sql;
    }

#endregion

#region 所定時間所定日数

    /**
     * 所定時間設定取得
     *
     * @param string $gyotaiCode 業態CD
     * @param string $tenpoCode  店舗CD
     * @return array
     * @throws AspitDatabaseException
     * @throws AspitNoRecordException
     */
    public function selectFixedTimeSetting(string $gyotaiCode, string $tenpoCode)
    {
        //SQL構築
        $sql = <<<SQL
SELECT
  M_企業.[企業CD]
  , M_企業.[年度ﾌﾗｸﾞ]
  , CASE WHEN ISNULL(M_業態.[業態CD], 0) = 0 AND ISNULL(M_店舗.[店舗CD], 0) = 0 THEN '企業設定'
          WHEN ISNULL(M_業態.[業態CD], 0) <> 0 THEN M_業態.[業態名称]
          ELSE M_店舗.[店舗名称]
    END AS 設定対象名称
  , ISNULL(M_業態.[業態CD], 0) AS 業態CD
  , ISNULL(M_店舗.[店舗CD], 0) AS 店舗CD
  , CASE WHEN ISNULL(M_所定時間設定.企業CD, 0) = 0 THEN 0 ELSE 1 END 設定有無フラグ
  , ISNULL(M_所定時間設定.[半日所定時間], 4) AS 半日所定時間
  , ISNULL(M_所定時間設定.[半日所定時間PAﾌﾗｸﾞ], 1) AS 半日所定時間PAﾌﾗｸﾞ
  , ISNULL(M_所定時間設定.[半日所定時間PA区分], 1) AS 半日所定時間PA区分
  , ISNULL(M_所定時間設定.[半日所定時間PA], 4) AS 半日所定時間PA
  , ISNULL(M_所定時間設定.[日所定時間], 8) AS 日所定時間
  , ISNULL(M_所定時間設定.[日所定時間PA], 8) AS 日所定時間PA
  , ISNULL(M_所定時間設定.[週所定時間], 40) AS 週所定時間
  , ISNULL(M_所定時間設定.[週初曜日], 0) AS 週初曜日
  , ISNULL(M_所定時間設定.[月換算時間], 40) AS 月換算時間
  , ISNULL(M_所定時間設定.[桁数], 1) AS 桁数
  , ISNULL(M_所定時間設定.[端数処理], 1) AS 端数処理
FROM M_企業 WITH(NOLOCK)
LEFT JOIN M_店舗 WITH(NOLOCK)
ON M_店舗.企業CD = M_企業.企業CD
AND M_店舗.店舗CD = :tenpoCode
LEFT JOIN M_業態 WITH(NOLOCK)
ON M_業態.企業CD = M_企業.企業CD
AND M_業態.業態CD = :gyotaiCode
LEFT JOIN [M_所定時間設定] WITH(NOLOCK)
ON M_所定時間設定.企業CD = M_企業.企業CD
AND M_所定時間設定.店舗CD = ISNULL(M_店舗.店舗CD, 0)
AND M_所定時間設定.業態CD = ISNULL(M_業態.業態CD, 0)
WHERE M_企業.[企業CD] = :kigyoCode
SQL;

        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindIntValue('kigyoCode', $this->getAspitSession()->workComCode());
        $stmt->bindIntValue('gyotaiCode', $gyotaiCode);
        $stmt->bindIntValue('tenpoCode', $tenpoCode);
        return $stmt->selectFirstRow();
    }

    /**
     * 所定時間所定日数取得
     *
     * @param string $gyotaiCode 業態CD
     * @param string $tenpoCode  店舗CD
     * @param array  $getsudo    検索月度リスト
     * @return array
     * @throws AspitDatabaseException
     */
    public function selectFixedTimeFixedDayCountSettingList(string $gyotaiCode, string $tenpoCode, array $getsudo)
    {
        //SQL構築
        $sql = <<<SQL
SELECT
  M_月別所定時間所定日数設定.[企業CD]
  , M_月別所定時間所定日数設定.[業態CD]
  , M_月別所定時間所定日数設定.[店舗CD]
  , M_月別所定時間所定日数設定.[年]
  , M_月別所定時間所定日数設定.[年月]
  , M_月別所定時間所定日数設定.[月所定時間]
  , M_月別所定時間所定日数設定.[月所定日数]
FROM [M_月別所定時間所定日数設定] WITH(NOLOCK)
WHERE M_月別所定時間所定日数設定.企業CD = :kigyoCode
AND M_月別所定時間所定日数設定.店舗CD = :tenpoCode
AND M_月別所定時間所定日数設定.業態CD = :gyotaiCode
AND M_月別所定時間所定日数設定.[年] BETWEEN :nendoFrom AND :nendoTo
ORDER BY
  [企業CD]
  , [業態CD]
  , [店舗CD]
  , [年月]
SQL;

        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindIntValue('kigyoCode', $this->getAspitSession()->workComCode());
        $stmt->bindIntValue('gyotaiCode', $gyotaiCode);
        $stmt->bindIntValue('tenpoCode', $tenpoCode);
        $stmt->bindStrValue('nendoFrom', substr($getsudo[0][0]['年月'], 0, 4));
        $stmt->bindStrValue('nendoTo', substr($getsudo[2][0]['年月'], 0, 4));
        $tempArray = $stmt->selectArrayData();

        $returnList = [];
        foreach ($tempArray as $key => $row) {
            $returnList[$row['年月']]['月所定時間'] = $row['月所定時間'];
            $returnList[$row['年月']]['月所定日数'] = $row['月所定日数'];
        }

        return $returnList;
    }

    /**
     * [M_所定時間設定]存在チェック処理。
     * @param array $dataList 更新値
     * @return bool True : 存在する(更新する) False:存在しない(登録する)
     * @throws AspitDatabaseException DBエラー発生時
     */
    public function selectExistsFixedTimeSetting(array $dataList): bool
    {
        //SQL構築
        $sql = <<<SQL

SELECT *
FROM M_所定時間設定 WITH(NOLOCK)
WHERE 企業CD = :kigyoCode
  AND 店舗CD = :tenpoCode
  AND 業態CD = :gyotaiCode
SQL;
        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindIntValue('kigyoCode', $this->getAspitSession()->workComCode());
        $stmt->bindIntValue('tenpoCode', $dataList['tenpoCode_loadFixedTimeFixedDayCountSetting']);
        $stmt->bindIntValue('gyotaiCode', $dataList['gyotaiCode_loadFixedTimeFixedDayCountSetting']);
        //存在チェック
        return $stmt->selectExistData();
    }

    /**
     * [M_所定時間設定]更新処理
     *
     * @param array $dataList 更新用データ
     * @return int 更新数
     * @throws AspitDatabaseException
     */
    public function updateFixedTimeSetting(array $dataList): int
    {
        $sql = <<<SQL
UPDATE [M_所定時間設定]
SET
  [半日所定時間] = :halfDayWorkFixedTime
  , [半日所定時間PAﾌﾗｸﾞ] = :halfDayFixedTimePAFlag
  , [半日所定時間PA区分] = :halfDayFixedTimePAKubun
  , [半日所定時間PA] = :halfDayWorkFixedTimePA
  , [日所定時間] = :fullDayWorkFixedTimeShain
  , [日所定時間PA] = :fullDayWorkFixedTimePA
  , [週所定時間] = :weekWorkFixedTime
  , [週初曜日] = :weekStartDay
  , [月換算時間] = :monthFixedTimeForCalculate
  , [桁数] = :monthDigit
  , [端数処理] = :monthHasuShori
  , [ﾕｰｻﾞID] = :userId
  , [更新日付] = :updateDatetime
WHERE
  [企業CD] = :kigyoCode
  AND [業態CD] = :gyotaiCode
  AND [店舗CD] = :tenpoCode

SQL;

        $stmt = $this->prepare($sql);
        $stmt->bindIntValue('kigyoCode', $this->getAspitSession()->workComCode());
        $stmt->bindStrValue('userId', $this->getAspitSession()->logonUserId());
        $stmt->bindStrValue('updateDatetime', $dataList['updateDatetime']);
        $stmt->bindIntValue('tenpoCode', $dataList['tenpoCode_loadFixedTimeFixedDayCountSetting']);
        $stmt->bindIntValue('gyotaiCode', $dataList['gyotaiCode_loadFixedTimeFixedDayCountSetting']);

        $stmt->bindDecValue('halfDayWorkFixedTime', $dataList['halfDayWorkFixedTime']);
        $stmt->bindDecValue('halfDayFixedTimePAFlag', $dataList['halfDayFixedTimePAFlag']);
        $stmt->bindDecValue('halfDayFixedTimePAKubun', $dataList['halfDayFixedTimePAKubun']);
        $stmt->bindDecValue('halfDayWorkFixedTimePA', $dataList['halfDayFixedTimePAKubun'] === '1' ? '0' : $dataList['halfDayWorkFixedTimePA']);
        $stmt->bindDecValue('fullDayWorkFixedTimeShain', $dataList['fullDayWorkFixedTimeShain']);
        $stmt->bindDecValue('fullDayWorkFixedTimePA', $dataList['fullDayWorkFixedTimePA']);
        $stmt->bindDecValue('weekWorkFixedTime', $dataList['weekWorkFixedTime']);
        $stmt->bindDecValue('weekStartDay', $dataList['weekStartDay']);
        $stmt->bindDecValue('monthFixedTimeForCalculate', $dataList['monthFixedTimeForCalculate']);
        $stmt->bindDecValue('monthDigit', $dataList['monthDigit']);
        $stmt->bindDecValue('monthHasuShori', $dataList['monthHasuShori']);

        //SQL実行
        $rowCount = $stmt->executeSql();
        return $rowCount;
    }

    /**
     * [M_所定時間設定]登録処理
     *
     * @param array $dataList 登録用データ
     * @return int 登録数
     * @throws AspitDatabaseException
     */
    public function insertFixedTimeSetting(array $dataList): int
    {
        $sql = <<<SQL
INSERT
INTO [M_所定時間設定] (
  企業CD
  , [業態CD]
  , [店舗CD]
  , [半日所定時間]
  , [半日所定時間PAﾌﾗｸﾞ]
  , [半日所定時間PA区分]
  , [半日所定時間PA]
  , [日所定時間]
  , [日所定時間PA]
  , [週所定時間]
  , [週初曜日]
  , [月換算時間]
  , [桁数]
  , [端数処理]
  , [ﾕｰｻﾞID]
  , [更新日付]
)
VALUES (
  :kigyoCode
  , :gyotaiCode
  , :tenpoCode
  , :halfDayWorkFixedTime
  , :halfDayFixedTimePAFlag
  , :halfDayFixedTimePAKubun
  , :halfDayWorkFixedTimePA
  , :fullDayWorkFixedTimeShain
  , :fullDayWorkFixedTimePA
  , :weekWorkFixedTime
  , :weekStartDay
  , :monthFixedTimeForCalculate
  , :monthDigit
  , :monthHasuShori
  , :userId
  , :updateDatetime
)
SQL;

        $stmt = $this->prepare($sql);
        $stmt->bindIntValue('kigyoCode', $this->getAspitSession()->workComCode());
        $stmt->bindStrValue('userId', $this->getAspitSession()->logonUserId());
        $stmt->bindStrValue('updateDatetime', $dataList['updateDatetime']);
        $stmt->bindIntValue('tenpoCode', $dataList['tenpoCode_loadFixedTimeFixedDayCountSetting']);
        $stmt->bindIntValue('gyotaiCode', $dataList['gyotaiCode_loadFixedTimeFixedDayCountSetting']);

        $stmt->bindDecValue('halfDayWorkFixedTime', $dataList['halfDayWorkFixedTime']);
        $stmt->bindDecValue('halfDayFixedTimePAFlag', $dataList['halfDayFixedTimePAFlag']);
        $stmt->bindDecValue('halfDayFixedTimePAKubun', $dataList['halfDayFixedTimePAKubun']);
        $stmt->bindDecValue('halfDayWorkFixedTimePA', $dataList['halfDayFixedTimePAKubun'] === '1' ? '0' : $dataList['halfDayWorkFixedTimePA']);
        $stmt->bindDecValue('fullDayWorkFixedTimeShain', $dataList['fullDayWorkFixedTimeShain']);
        $stmt->bindDecValue('fullDayWorkFixedTimePA', $dataList['fullDayWorkFixedTimePA']);
        $stmt->bindDecValue('weekWorkFixedTime', $dataList['weekWorkFixedTime']);
        $stmt->bindDecValue('weekStartDay', $dataList['weekStartDay']);
        $stmt->bindDecValue('monthFixedTimeForCalculate', $dataList['monthFixedTimeForCalculate']);
        $stmt->bindDecValue('monthDigit', $dataList['monthDigit']);
        $stmt->bindDecValue('monthHasuShori', $dataList['monthHasuShori']);
        //SQL実行
        $rowCount = $stmt->executeSql();
        return $rowCount;
    }

    /**
     * [M_所定時間設定]削除処理
     *
     * @param array $dataList 更新用データ
     * @return int 更新数
     * @throws AspitDatabaseException
     */
    public function deleteFixedTimeSetting(array $dataList): int
    {
        $sql = <<<SQL
DELETE FROM [dbo].[M_所定時間設定]
WHERE [dbo].[M_所定時間設定].[企業CD] = :kigyoCode
  AND [dbo].[M_所定時間設定].[業態CD] = :gyotaiCode
  AND [dbo].[M_所定時間設定].[店舗CD] = :tenpoCode

SQL;

        $stmt = $this->prepare($sql);
        $stmt->bindIntValue('kigyoCode', $this->getAspitSession()->workComCode());
        $stmt->bindIntValue('tenpoCode', $dataList['tenpoCode_loadFixedTimeFixedDayCountSetting']);
        $stmt->bindIntValue('gyotaiCode', $dataList['gyotaiCode_loadFixedTimeFixedDayCountSetting']);

        //SQL実行
        $rowCount = $stmt->executeSql();
        return $rowCount;
    }

    /**
     * [M_月別所定時間所定日数設定]削除処理
     *
     * @param array $dataList 更新値
     * @return int 削除数
     * @throws AspitDatabaseException
     */
    public function deleteFixedTimeFixedDayCountSetting(array $dataList): int
    {
        $sql = <<<SQL
DELETE FROM [dbo].M_月別所定時間所定日数設定
WHERE [dbo].M_月別所定時間所定日数設定.企業CD = :kigyoCode
  AND [dbo].M_月別所定時間所定日数設定.店舗CD = :tenpoCode
  AND [dbo].M_月別所定時間所定日数設定.業態CD = :gyotaiCode
  AND [dbo].M_月別所定時間所定日数設定.年 IN(:nendo_1 ,:nendo_2,:nendo_3)
SQL;

        $stmt = $this->prepare($sql);
        $stmt->bindIntValue('kigyoCode', $this->getAspitSession()->workComCode());
        $stmt->bindIntValue('tenpoCode', $dataList['tenpoCode_loadFixedTimeFixedDayCountSetting']);
        $stmt->bindIntValue('gyotaiCode', $dataList['gyotaiCode_loadFixedTimeFixedDayCountSetting']);
        $stmt->bindStrValue('nendo_1', $dataList['nendo_1']);
        $stmt->bindStrValue('nendo_2', $dataList['nendo_2']);
        $stmt->bindStrValue('nendo_3', $dataList['nendo_3']);
        //SQL実行
        $rowCount = $stmt->executeSql();
        return $rowCount;
    }

    /**
     * [M_月別所定時間所定日数設定]削除処理
     * ※締が行われた年月は削除しない。いずれ「deleteFixedTimeFixedDayCountSetting」と統合するかも
     *
     * @param array $dataList 更新値
     * @return int 削除数
     * @throws AspitDatabaseException
     */
    public function deleteFixedTimeFixedDayCountSettingForDelete(array $dataList): int
    {
        $sql = <<<SQL
DELETE FROM [dbo].M_月別所定時間所定日数設定
WHERE [dbo].M_月別所定時間所定日数設定.企業CD = :kigyoCode1
  AND [dbo].M_月別所定時間所定日数設定.店舗CD = :tenpoCode1
  AND [dbo].M_月別所定時間所定日数設定.業態CD = :gyotaiCode
  AND [dbo].M_月別所定時間所定日数設定.年月 > (
              SELECT TOP 1 締年月度
            FROM B_勤怠実績締F WITH(NOLOCK)
            WHERE B_勤怠実績締F.企業CD = :kigyoCode2
              AND B_勤怠実績締F.店舗CD IN (0, :tenpoCode2)
        ORDER BY 店舗CD DESC
  )
SQL;

        $stmt = $this->prepare($sql);
        $stmt->bindIntValue('kigyoCode1', $this->getAspitSession()->workComCode());
        $stmt->bindIntValue('kigyoCode2', $this->getAspitSession()->workComCode());
        $stmt->bindIntValue('tenpoCode1', $dataList['tenpoCode_loadFixedTimeFixedDayCountSetting']);
        $stmt->bindIntValue('tenpoCode2', $dataList['tenpoCode_loadFixedTimeFixedDayCountSetting']);
        $stmt->bindIntValue('gyotaiCode', $dataList['gyotaiCode_loadFixedTimeFixedDayCountSetting']);
        //SQL実行
        $rowCount = $stmt->executeSql();
        return $rowCount;
    }

    /**
     * [M_月別所定時間所定日数設定]登録処理
     *
     * @param array  $dataList           登録用データ
     * @param string $nendo              年度
     * @param string $nenGetsudo         年月度
     * @param string $monthFixedTime     月所定時間
     * @param string $monthFixedDayCount 月所定日数
     * @return int 登録数
     * @throws AspitDatabaseException
     */
    public function insertFixedTimeFixedDayCountSetting(array  $dataList,
                                                        string $nendo,
                                                        string $nenGetsudo,
                                                        string $monthFixedTime,
                                                        string $monthFixedDayCount): int
    {
        $sql = <<<SQL
INSERT
INTO [M_月別所定時間所定日数設定] (
  企業CD
  , [業態CD]
  , [店舗CD]
  , [年]
  , [年月]
  , [月所定時間]
  , [月所定日数]
  , [ﾕｰｻﾞID]
  , [更新日付]
)
VALUES (
  :kigyoCode
  , :gyotaiCode
  , :tenpoCode
  , :nendo
  , :nenGetsudo
  , :monthFixedTime
  , :monthFixedDayCount
  , :userId
  , :updateDatetime
)

SQL;

        $stmt = $this->prepare($sql);
        $stmt->bindIntValue('kigyoCode', $this->getAspitSession()->workComCode());
        $stmt->bindStrValue('userId', $this->getAspitSession()->logonUserId());
        $stmt->bindStrValue('updateDatetime', $dataList['updateDatetime']);
        $stmt->bindIntValue('tenpoCode', $dataList['tenpoCode_loadFixedTimeFixedDayCountSetting']);
        $stmt->bindIntValue('gyotaiCode', $dataList['gyotaiCode_loadFixedTimeFixedDayCountSetting']);

        $stmt->bindStrValue('nendo', $nendo);
        $stmt->bindStrValue('nenGetsudo', $nenGetsudo);
        $stmt->bindDecValue('monthFixedTime', $monthFixedTime);
        $stmt->bindDecValue('monthFixedDayCount', $monthFixedDayCount);
        //SQL実行
        $rowCount = $stmt->executeSql();
        return $rowCount;
    }


#endregion

#region 再計算対象

    /**
     * [M_勤怠基本]取得処理
     *
     * @param string $tenpoCode 店舗CD
     * @return array
     * @throws AspitDatabaseException
     */
    public function selectKintaiMaster(string $tenpoCode): array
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
, M_勤怠基本.人件費累計開始日
, M_勤怠基本.人件費累計開始日PA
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
        $stmt->bindDecValue('tenpoCode', $tenpoCode);
        //複数項目取得
        try {
            return $stmt->selectFirstRow();
        } catch (AspitNoRecordException $e) {
            throw new AspitDatabaseException('企業マスタ設定なし');
        }
    }


    /**
     * 再計算対象ワーク登録処理
     *
     * @param array  $dataList     ['マスタ']マスタ値 ['更新値']更新値
     * @param string $getsudo      月度
     * @param array  $getsudoDate  'from' -> 月度開始日 'to' -> 月度終了日
     * @param bool   $isShain      true:社員 false:PA
     * @param string $changeKubun  1:変更なし 2:社員項目変更 3:PA項目変更 4:両方 5:所定時間所定日数変更
     * @param string $nendoGetsudo 「年度/月度」（[M_月別所定時間所定日数設定].[年月]に相当）
     * @throws AspitDatabaseException
     */
    public function insertKintaiReCalculatePersonalCost_Work(array  $dataList,
                                                             string $getsudo,
                                                             array  $getsudoDate,
                                                             bool   $isShain,
                                                             string $changeKubun,
                                                             string $nendoGetsudo)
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
,[年度_月度]    --Tmf597でのみ登録。月の所定時間・所定日数の変更時にのみ使用。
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
, :nendoGetsudo
FROM (
{$this->createSQLReCalculateTargetShainInformation($changeKubun)}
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

        $stmt = $this->prepare($sql);
        $stmt->bindStrValue('createDatetime1', $dataList['updateDatetime']);
        $stmt->bindStrValue('aspitId1', $this->getAspitSession()->aspitId());
        $stmt->bindStrValue('kigyoCode', $this->getAspitSession()->workComCode());
        $stmt->bindStrValue('targetGetsudo', $getsudo);
        $stmt->bindDecValue('reCalculateTargetKubun', self::RE_CALCULATE_KUBUN_PERSONAL_COST);
        $stmt->bindStrValue('targetDateFrom1', $getsudoDate['from']);
        $stmt->bindStrValue('targetDateTo1', $getsudoDate['to']);
        $stmt->bindStrValue('nendoGetsudo', $nendoGetsudo);

        $stmt->bindStrValue('reCalculateTargetShainInformationUpdateDatetime', $dataList['updateDatetime']);
        $stmt->bindStrValue('reCalculateTargetShainInformationDate', $getsudoDate['from']);

        $stmt->bindStrValue('createSQLKintaiShimeTotalNengetsu', $getsudo);

        $stmt->bindStrValue('createSQLReCalculateTargetGetsudo', $getsudo);
        $stmt->bindDecValue('createSQLReCalculateTargetReCalculateTargetKubun', self::RE_CALCULATE_KUBUN_PERSONAL_COST);

        $stmt->bindDecValue('timeRoundReCalculateFlag1', '0');
        $stmt->bindDecValue('timeRoundReCalculateFlag2', '0');

        //SQL実行
        $stmt->executeSql();

    }

    /**
     * 社員情報取得ＳＱＬ作成
     *
     * @param string $changeKubun
     * @return string 1:変更なし 2:社員項目変更 3:PA項目変更 4:両方 5:所定時間所定日数変更
     */
    public function createSQLReCalculateTargetShainInformation(string $changeKubun): string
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

        $sql .= '  , IsNull([M_企業修正].[企業CD], [M_店舗].[企業CD]) AS 参照企業CD ';
        $sql .= '  , [M_店舗].[業態CD] ';
        $sql .= '  FROM [M_社員] WITH(NOLOCK) ';
        $sql .= '    LEFT JOIN  [M_店舗] WITH(NOLOCK) ';
        $sql .= '  ON [M_社員].[企業CD] = [M_店舗].[企業CD] ';
        $sql .= '  AND CASE WHEN [M_社員].[新店舗開始日] <= :reCalculateTargetShainInformationDate ';
        $sql .= '      THEN [M_社員].[新店舗CD] ';
        $sql .= '      ELSE [M_社員].[店舗CD] ';
        $sql .= '    END = [M_店舗].[店舗CD] ';
        $sql .= '  LEFT JOIN [M_企業修正] WITH(NOLOCK) ';
        $sql .= '  ON [M_店舗].[FCｵｰﾅｰ企業CD] = [M_企業修正].[企業CD] ';
        if ($changeKubun === self::RE_CALCULATE_FIXED_TIME) {
            $sql .= '  WHERE [M_社員].給与区分 = 0 '; //月給
        }

        return $sql;
    }

    /**
     * [B_勤怠実績再計算対象]登録処理 人件費
     *
     * @param string $createDatetime 作成日時
     * @param string $changeKubun
     * @return int 登録数
     * @throws AspitDatabaseException
     */
    public function insertKintaiReCalculatePersonalCost(string $createDatetime, string $changeKubun)
    {
        /** @noinspection SqlResolve */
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
 AND [WM_勤怠実績再計算対象社員].[作成日時] = :updateDatetime
 AND [WM_勤怠実績再計算対象社員].[入力元区分] = 1 --勤怠基本マスタ
 AND [WM_勤怠実績再計算対象社員].[再計算対象区分] = :reCalculateTargetKubun
 AND
  EXISTS (
    SELECT *
    FROM [B_勤怠実績F] WITH(NOLOCK)
    INNER JOIN VM_勤怠基本勤務区分設定2018 WITH(NOLOCK)
       ON B_勤怠実績F.企業CD = VM_勤怠基本勤務区分設定2018.企業CD
      AND B_勤怠実績F.店舗CD = VM_勤怠基本勤務区分設定2018.店舗CD
      AND B_勤怠実績F.勤務区分 = VM_勤怠基本勤務区分設定2018.区分
    WHERE [B_勤怠実績F].[企業CD]  = :kigyoCode
    AND [B_勤怠実績F].[企業CD] = [WM_勤怠実績再計算対象社員].[企業CD]
    AND [B_勤怠実績F].[社員CD] = [WM_勤怠実績再計算対象社員].[社員CD]
    AND [B_勤怠実績F].[年月日] BETWEEN [WM_勤怠実績再計算対象社員].[対象月度開始日] AND [WM_勤怠実績再計算対象社員].[対象月度終了日]
    AND ([B_勤怠実績F].[実労働時間] > 0
         OR [VM_勤怠基本勤務区分設定2018].[分類] IN (5, 6, 9)) --有休、欠勤
  )
 AND
  NOT EXISTS (
    SELECT *
    FROM [B_勤怠実績再計算対象] WITH(NOLOCK)
    WHERE [B_勤怠実績再計算対象].[企業CD]  =[WM_勤怠実績再計算対象社員].[企業CD]
    AND [B_勤怠実績再計算対象].[社員CD] = [WM_勤怠実績再計算対象社員].[社員CD]
    AND [B_勤怠実績再計算対象].[対象月度] = [WM_勤怠実績再計算対象社員].[対象月度]
    AND [B_勤怠実績再計算対象].[入力元区分] = [WM_勤怠実績再計算対象社員].[入力元区分]
    AND [B_勤怠実績再計算対象].[再計算対象区分] = [WM_勤怠実績再計算対象社員].[再計算対象区分]
  )
SQL;

        if ($changeKubun === self::RE_CALCULATE_FIXED_TIME) {
            $sql .= ' AND NOT EXISTS(SELECT * ';
            $sql .= ' FROM M_従業員別月別所定時間所定日数設定 WITH (NOLOCK) ';
            $sql .= ' WHERE M_従業員別月別所定時間所定日数設定.企業CD = [WM_勤怠実績再計算対象社員].企業CD ';
            $sql .= '   AND M_従業員別月別所定時間所定日数設定.社員CD = [WM_勤怠実績再計算対象社員].社員CD ';
            $sql .= '   AND M_従業員別月別所定時間所定日数設定.年月 = [WM_勤怠実績再計算対象社員].年度_月度 ';
            $sql .= ' ) ';
        }

        $stmt = $this->prepare($sql);
        $stmt->bindStrValue('updateDatetime', $createDatetime);
        $stmt->bindStrValue('aspitId', $this->getAspitSession()->aspitId());
        $stmt->bindDecValue('reCalculateTargetKubun', self::RE_CALCULATE_KUBUN_PERSONAL_COST);
        $stmt->bindDecValue('kigyoCode', $this->getAspitSession()->workComCode());

        //SQL実行
        return $stmt->executeSql();
    }

#endregion
}
