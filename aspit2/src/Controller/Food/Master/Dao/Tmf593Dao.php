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
 * 「勤怠基本マスタ　勤怠入力制御」画面のDAOクラス。
 *
 * @category DataAccessObject
 * @version  Rev 18.8.3   No.17_088 勤怠大改修PJ_2次 新規作成 by 力久
 */
class Tmf593Dao extends BaseAspitFoodDao
{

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
    public function selectMKintaiMasterOwnKigyo():array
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

    /**
     * 勤怠入力制御一覧画面取得
     *
     * @param array      $criteria
     * @param PagingItem $pagingData
     * @param array      $requestData
     * @return PagingItem
     * @throws AspitDatabaseException
     * @throws \App\Common\Exception\AspitDatabaseArgumentException
     * @throws \App\Common\Exception\AspitDatabaseUnexpectedException
     */
    public function selectSearchKintaiInputPageData(array $criteria, PagingItem $pagingData, array $requestData): PagingItem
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
        $criteria['codeTo'] = ctype_digit($criteria['codeTo']) || $requestData['type'] === '4' ? (int)$criteria['codeTo'] : 9999;

        $sql = '';
        $sql .= ' SELECT *  ';
        $sql .= ' FROM ( ';
        //企業設定

        if ($requestData['type'] !== '3') {
            //店舗絞込では使用しない
            $sql .= ' SELECT ';
            $sql .= '  M_企業.[企業CD] ';
            $sql .= '   , 0 AS [店舗CD] ';
            $sql .= '   , \'企業基本設定\' AS 設定名称 ';
            $sql .= '   , ISNULL(勤怠ｺﾝﾄﾛｰﾙ_社員.区分, 0) AS 区分_社員 ';
            $sql .= '   , CASE WHEN ISNULL(勤怠ｺﾝﾄﾛｰﾙ_社員.区分, -1) = -1 THEN \'勤怠締日\' ';
            $sql .= '          WHEN ISNULL(勤怠ｺﾝﾄﾛｰﾙ_社員.区分, -1) = 0 THEN \'勤怠締日\' ';
            $sql .= '          WHEN ISNULL(勤怠ｺﾝﾄﾛｰﾙ_社員.区分, -1) = 1 THEN \'日数指定\'';
            $sql .= '                                                  ELSE \'日付指定\'';
            $sql .= '     END AS 区分名称_社員 ';
            $sql .= '   , ISNULL(勤怠ｺﾝﾄﾛｰﾙ_社員.日数, 0) AS 日数_社員 ';
            $sql .= '   , ISNULL(勤怠ｺﾝﾄﾛｰﾙ_社員.日付, \'\') AS 日付_社員 ';
            $sql .= '   , CASE WHEN ISNULL(勤怠ｺﾝﾄﾛｰﾙ_社員.区分, -1) = -1 OR ISNULL(勤怠ｺﾝﾄﾛｰﾙ_社員.区分, -1) = 0 THEN \'\' ';
            $sql .= '          WHEN ISNULL(勤怠ｺﾝﾄﾛｰﾙ_社員.区分, -1) = 1                                          THEN CONVERT(VARCHAR,ISNULL(勤怠ｺﾝﾄﾛｰﾙ_社員.日数, 0)) + \'日\'';
            $sql .= '                                                                                             ELSE ISNULL(勤怠ｺﾝﾄﾛｰﾙ_社員.日付, \'\') ';
            $sql .= '     END AS 詳細設定_社員 ';
            $sql .= '   , ISNULL(勤怠ｺﾝﾄﾛｰﾙ_PA.区分, 0) AS 区分_PA ';
            $sql .= '   , CASE WHEN ISNULL(勤怠ｺﾝﾄﾛｰﾙ_PA.区分, -1) = -1 THEN \'勤怠締日\' ';
            $sql .= '          WHEN ISNULL(勤怠ｺﾝﾄﾛｰﾙ_PA.区分, -1) = 0 THEN \'勤怠締日\' ';
            $sql .= '          WHEN ISNULL(勤怠ｺﾝﾄﾛｰﾙ_PA.区分, -1) = 1 THEN \'日数指定\'';
            $sql .= '                                                  ELSE \'日付指定\'';
            $sql .= '     END AS 区分名称_PA ';
            $sql .= '   , ISNULL(勤怠ｺﾝﾄﾛｰﾙ_PA.日数, 0) AS 日数_PA ';
            $sql .= '   , ISNULL(勤怠ｺﾝﾄﾛｰﾙ_PA.日付, \'\') AS 日付_PA ';
            $sql .= '   , CASE WHEN ISNULL(勤怠ｺﾝﾄﾛｰﾙ_PA.区分, -1) = -1 OR ISNULL(勤怠ｺﾝﾄﾛｰﾙ_PA.区分, -1) = 0 THEN \'\' ';
            $sql .= '          WHEN ISNULL(勤怠ｺﾝﾄﾛｰﾙ_PA.区分, -1) = 1                                        THEN CONVERT(VARCHAR,ISNULL(勤怠ｺﾝﾄﾛｰﾙ_PA.日数, 0)) + \'日\'';
            $sql .= '                                                                                         ELSE ISNULL(勤怠ｺﾝﾄﾛｰﾙ_PA.日付, \'\') ';
            $sql .= '     END AS 詳細設定_PA ';
            $sql .= '   , ISNULL(B_勤怠実績締F.締年月度, \'\') AS 締年月度_社員 ';
            $sql .= '   , ISNULL(B_勤怠実績締F.締年月度PA, \'\') AS 締年月度_PA ';

            $sql .= ' , 4 AS 企業業態店舗区分 '; //企業設定
            $sql .= ' FROM M_企業 WITH(NOLOCK) ';
            $sql .= ' LEFT JOIN B_勤怠実績締F AS B_勤怠実績締F WITH(NOLOCK) ';
            $sql .= ' ON B_勤怠実績締F.企業CD = M_企業.企業CD ';
            $sql .= ' AND B_勤怠実績締F.店舗CD = 0 ';
            $sql .= ' LEFT JOIN M_勤怠ｺﾝﾄﾛｰﾙ AS 勤怠ｺﾝﾄﾛｰﾙ_社員 WITH(NOLOCK) ';
            $sql .= ' ON 勤怠ｺﾝﾄﾛｰﾙ_社員.企業CD = M_企業.企業CD ';
            $sql .= ' AND 勤怠ｺﾝﾄﾛｰﾙ_社員.店舗CD = 0 ';
            $sql .= ' AND 勤怠ｺﾝﾄﾛｰﾙ_社員.PA識別ﾌﾗｸﾞ = 0 ';
            $sql .= ' LEFT JOIN M_勤怠ｺﾝﾄﾛｰﾙ AS 勤怠ｺﾝﾄﾛｰﾙ_PA WITH(NOLOCK) ';
            $sql .= ' ON 勤怠ｺﾝﾄﾛｰﾙ_PA.企業CD = M_企業.企業CD ';
            $sql .= ' AND 勤怠ｺﾝﾄﾛｰﾙ_PA.店舗CD = 0 ';
            $sql .= ' AND 勤怠ｺﾝﾄﾛｰﾙ_PA.PA識別ﾌﾗｸﾞ = 1 ';
            $sql .= ' WHERE M_企業.企業CD = :tenpoSearchKigyoCode4 ';

            $sql .= ' UNION ';
        }

        //SQL構築
        $sql .= <<<SQL
SELECT
 [M_店舗].[企業CD]
,[M_店舗].[店舗CD]
,[M_店舗].[店舗名称] AS 設定名称
, ISNULL(勤怠ｺﾝﾄﾛｰﾙ_社員.区分, ISNULL(勤怠ｺﾝﾄﾛｰﾙ_社員_企業.区分, 0)) AS 区分_社員 
, CASE WHEN ISNULL(勤怠ｺﾝﾄﾛｰﾙ_社員.区分, -1) = -1 THEN  ''
      WHEN ISNULL(勤怠ｺﾝﾄﾛｰﾙ_社員.区分, -1) = 0    THEN '勤怠締日'
      WHEN ISNULL(勤怠ｺﾝﾄﾛｰﾙ_社員.区分, -1) = 1    THEN '日数指定'
                                                    ELSE '日付指定'
  END AS 区分名称_社員  
, ISNULL(勤怠ｺﾝﾄﾛｰﾙ_社員.日数, ISNULL(勤怠ｺﾝﾄﾛｰﾙ_社員_企業.日数, 0)) AS 日数_社員 
, ISNULL(勤怠ｺﾝﾄﾛｰﾙ_社員.日付, ISNULL(勤怠ｺﾝﾄﾛｰﾙ_社員_企業.日付, '')) AS 日付_社員 
, CASE WHEN ISNULL(勤怠ｺﾝﾄﾛｰﾙ_社員.区分, -1) = -1 OR ISNULL(勤怠ｺﾝﾄﾛｰﾙ_社員.区分, -1) = 0 THEN ''
      WHEN ISNULL(勤怠ｺﾝﾄﾛｰﾙ_社員.区分, -1) = 1                                            THEN CONVERT(VARCHAR,ISNULL(勤怠ｺﾝﾄﾛｰﾙ_社員.日数, 0)) + '日'
                                                                                            ELSE ISNULL(勤怠ｺﾝﾄﾛｰﾙ_社員.日付, '') 
 END AS 詳細設定_社員 
, ISNULL(勤怠ｺﾝﾄﾛｰﾙ_PA.区分, ISNULL(勤怠ｺﾝﾄﾛｰﾙ_PA_企業.区分, 0)) AS 区分_PA 
, CASE WHEN ISNULL(勤怠ｺﾝﾄﾛｰﾙ_PA.区分, -1) = -1 THEN  ''
      WHEN ISNULL(勤怠ｺﾝﾄﾛｰﾙ_PA.区分, -1) = 0    THEN '勤怠締日'
      WHEN ISNULL(勤怠ｺﾝﾄﾛｰﾙ_PA.区分, -1) = 1    THEN '日数指定'
                                                  ELSE '日付指定'
  END AS 区分名称_PA  
, ISNULL(勤怠ｺﾝﾄﾛｰﾙ_PA.日数, ISNULL(勤怠ｺﾝﾄﾛｰﾙ_PA_企業.日数, 0)) AS 日数_PA 
, ISNULL(勤怠ｺﾝﾄﾛｰﾙ_PA.日付, ISNULL(勤怠ｺﾝﾄﾛｰﾙ_PA_企業.日付, '')) AS 日付_PA 
, CASE WHEN ISNULL(勤怠ｺﾝﾄﾛｰﾙ_PA.区分, -1) = -1 OR ISNULL(勤怠ｺﾝﾄﾛｰﾙ_PA.区分, -1) = 0 THEN ''
      WHEN ISNULL(勤怠ｺﾝﾄﾛｰﾙ_PA.区分, -1) = 1                                          THEN CONVERT(VARCHAR,ISNULL(勤怠ｺﾝﾄﾛｰﾙ_PA.日数, 0)) + '日'
                                                                                        ELSE ISNULL(勤怠ｺﾝﾄﾛｰﾙ_PA.日付, '') 
 END AS 詳細設定_PA
, ISNULL(ISNULL(B_勤怠実績締F_企業.締年月度, B_勤怠実績締F_店舗.締年月度), '') AS 締年月度_社員 
, ISNULL(ISNULL(B_勤怠実績締F_企業.締年月度PA, B_勤怠実績締F_店舗.締年月度PA), '') AS 締年月度_PA 
, 3 AS 企業業態店舗区分
 FROM [M_店舗] WITH(NOLOCK) 
 INNER JOIN  
 (SELECT 0 AS 企業CD, 0 AS 店舗CD, 0 AS 店舗区分, '' AS 店舗名称, 0 AS ソート用企業) AS 抽出店舗
 ON 抽出店舗.[企業CD] = [M_店舗].[企業CD]
 AND 抽出店舗.[店舗CD] = [M_店舗].[店舗CD]
 LEFT JOIN B_勤怠実績締F AS B_勤怠実績締F_企業 WITH(NOLOCK)
 ON B_勤怠実績締F_企業.企業CD = M_店舗.企業CD 
 AND B_勤怠実績締F_企業.店舗CD = 0
 LEFT JOIN B_勤怠実績締F AS B_勤怠実績締F_店舗 WITH(NOLOCK)
 ON B_勤怠実績締F_店舗.企業CD = M_店舗.企業CD 
 AND B_勤怠実績締F_店舗.店舗CD = M_店舗.店舗CD 
LEFT JOIN M_勤怠ｺﾝﾄﾛｰﾙ AS 勤怠ｺﾝﾄﾛｰﾙ_社員 WITH(NOLOCK) 
ON 勤怠ｺﾝﾄﾛｰﾙ_社員.企業CD = M_店舗.企業CD 
AND 勤怠ｺﾝﾄﾛｰﾙ_社員.店舗CD = M_店舗.店舗CD 
AND 勤怠ｺﾝﾄﾛｰﾙ_社員.PA識別ﾌﾗｸﾞ = 0 
LEFT JOIN M_勤怠ｺﾝﾄﾛｰﾙ AS 勤怠ｺﾝﾄﾛｰﾙ_PA WITH(NOLOCK) 
ON 勤怠ｺﾝﾄﾛｰﾙ_PA.企業CD = M_店舗.企業CD 
AND 勤怠ｺﾝﾄﾛｰﾙ_PA.店舗CD = M_店舗.店舗CD 
AND 勤怠ｺﾝﾄﾛｰﾙ_PA.PA識別ﾌﾗｸﾞ = 1 
LEFT JOIN M_勤怠ｺﾝﾄﾛｰﾙ AS 勤怠ｺﾝﾄﾛｰﾙ_社員_企業 WITH(NOLOCK) 
ON 勤怠ｺﾝﾄﾛｰﾙ_社員_企業.企業CD = M_店舗.企業CD 
AND 勤怠ｺﾝﾄﾛｰﾙ_社員_企業.店舗CD = 0
AND 勤怠ｺﾝﾄﾛｰﾙ_社員_企業.PA識別ﾌﾗｸﾞ = 0 
LEFT JOIN M_勤怠ｺﾝﾄﾛｰﾙ AS 勤怠ｺﾝﾄﾛｰﾙ_PA_企業 WITH(NOLOCK) 
ON 勤怠ｺﾝﾄﾛｰﾙ_PA_企業.企業CD = M_店舗.企業CD 
AND 勤怠ｺﾝﾄﾛｰﾙ_PA_企業.店舗CD = 0
AND 勤怠ｺﾝﾄﾛｰﾙ_PA_企業.PA識別ﾌﾗｸﾞ = 1
 WHERE [M_店舗].[店舗CD] BETWEEN :tenpoSearchCodeFrom3 AND :tenpoSearchCodeTo3
 AND [M_店舗].[企業CD] = :tenpoSearchKigyoCode3
 
SQL;
        $sql .= ' ) AS 全検索設定 ';
        $sql .= ' WHERE 1 = 1 ';

        $sql .= ' ORDER BY 全検索設定.[企業CD]';
        $sql .= ',全検索設定.[店舗CD]';

        //抽出店舗　置換処理
        $search = '(SELECT 0 AS 企業CD, 0 AS 店舗CD, 0 AS 店舗区分, \'\' AS 店舗名称, 0 AS ソート用企業) AS 抽出店舗';
        $replace = '(' . $this->getSelectedTenpoSubQuery_kigyo($criteria['fcmode'], $criteria['tenpoKubun'], $criteria['baseDate'], 'prefix3') . ') AS 抽出店舗';
        $sql = str_replace($search, $replace, $sql);

        //プリペアドステートメント
        $stmt = $this->prepare($sql);

        $stmt->bindIntValue('tenpoSearchCodeFrom3', $criteria['codeFrom']); //店舗
        $stmt->bindIntValue('tenpoSearchCodeTo3', $criteria['codeTo']); //店舗

        if ($criteria['kigyoCode'] !== 0) {
            if ($requestData['type'] !== '3') {
                $stmt->bindIntValue('tenpoSearchKigyoCode4', $criteria['kigyoCode']); //企業
            }
            $stmt->bindIntValue('tenpoSearchKigyoCode3', $criteria['kigyoCode']); //店舗
        }

        $this->bindSelectedTenpoValue($stmt, $criteria['fcmode'], $criteria['tenpoKubun'], $criteria['baseDate'], 'prefix3');

        //複数項目取得
        return $stmt->selectPageData($pagingData);
    }

    #region 検索レイヤ

    /**
     * 検索店舗取得
     *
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
        $sql .= ' LEFT JOIN M_勤怠ｺﾝﾄﾛｰﾙ AS 対象設定 WITH(NOLOCK) ';
        $sql .= ' ON 対象設定.企業CD = M_企業.企業CD ';
        $sql .= ' AND 対象設定.店舗CD = 0 ';
        $sql .= ' WHERE M_企業.企業CD = :tenpoSearchKigyoCode4 ';

        $sql .= ' UNION ';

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

        if ($criteria['name'] !== '') {
            $stmt->bindStrValue('tenpoSearchNameLike3', $criteria['name']); //店舗
        }

        if ($criteria['kigyoCode'] !== 0) {
            $stmt->bindIntValue('tenpoSearchKigyoCode4', $criteria['kigyoCode']); //企業
            $stmt->bindIntValue('tenpoSearchKigyoCode3', $criteria['kigyoCode']); //店舗
        }

        $this->bindSelectedTenpoValue($stmt, $criteria['fcmode'], $criteria['tenpoKubun'], $criteria['baseDate'], 'prefix3');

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
        $sql = ' SELECT CASE WHEN ISNULL(M_勤怠ｺﾝﾄﾛｰﾙ.企業CD , 0) = 0 THEN 0 ELSE 1 END AS 設定フラグ ';
        $sql .= '       , M_勤怠ｺﾝﾄﾛｰﾙ.企業CD ';
        $sql .= '       , M_勤怠ｺﾝﾄﾛｰﾙ.店舗CD ';
        $sql .= ' FROM M_勤怠ｺﾝﾄﾛｰﾙ WITH(NOLOCK) ';
        $sql .= '  GROUP BY ';
        $sql .= '   M_勤怠ｺﾝﾄﾛｰﾙ . 企業CD ';
        $sql .= '   , M_勤怠ｺﾝﾄﾛｰﾙ . 店舗CD ';

        return $sql;
    }

    #endregion

    /**
     * [M_勤怠ｺﾝﾄﾛｰﾙ]取得
     *
     * @param string $tenpoCode 店舗CD
     * @return array
     * @throws AspitDatabaseException
     */
    public function selectKintaiInputControl(string $tenpoCode)
    {
        //SQL構築
        $sql = <<<SQL
SELECT
  M_企業.[企業CD]
  , ISNULL(M_店舗.[店舗CD], 0) AS 店舗CD
  , ISNULL(M_店舗.[店舗名称], '企業基本設定') AS 設定対象
  , ISNULL(勤怠ｺﾝﾄﾛｰﾙ_社員.[企業CD], 1) AS 新規登録フラグ
  , ISNULL(勤怠ｺﾝﾄﾛｰﾙ_社員.[区分], 0) AS 区分_社員
  , ISNULL(CONVERT(VARCHAR, 勤怠ｺﾝﾄﾛｰﾙ_社員.[日数]), '') AS 日数_社員
  , CASE WHEN ISNULL(勤怠ｺﾝﾄﾛｰﾙ_社員.[日付], '') = '' THEN CONVERT(VARCHAR,DATEADD(DAY,-1,GETDATE()),111) ELSE 勤怠ｺﾝﾄﾛｰﾙ_社員.[日付] END AS 日付_社員
  , ISNULL(勤怠ｺﾝﾄﾛｰﾙ_PA.[区分], 0) AS 区分_PA
  , ISNULL(CONVERT(VARCHAR, 勤怠ｺﾝﾄﾛｰﾙ_PA.[日数]), '') AS 日数_PA
  , CASE WHEN ISNULL(勤怠ｺﾝﾄﾛｰﾙ_PA.[日付], '') = '' THEN CONVERT(VARCHAR,DATEADD(DAY,-1,GETDATE()),111) ELSE 勤怠ｺﾝﾄﾛｰﾙ_PA.[日付] END AS 日付_PA
FROM [M_企業] WITH(NOLOCK)
LEFT JOIN M_店舗 WITH(NOLOCK)
ON M_店舗.企業CD = M_企業.企業CD
AND M_店舗.店舗CD = :tenpoCode
LEFT JOIN M_勤怠ｺﾝﾄﾛｰﾙ AS 勤怠ｺﾝﾄﾛｰﾙ_社員 WITH(NOLOCK)
ON 勤怠ｺﾝﾄﾛｰﾙ_社員.企業CD = M_企業.企業CD
AND 勤怠ｺﾝﾄﾛｰﾙ_社員.店舗CD = ISNULL(M_店舗.店舗CD, 0)
AND 勤怠ｺﾝﾄﾛｰﾙ_社員.PA識別ﾌﾗｸﾞ = 0
LEFT JOIN M_勤怠ｺﾝﾄﾛｰﾙ AS 勤怠ｺﾝﾄﾛｰﾙ_PA WITH(NOLOCK)
ON 勤怠ｺﾝﾄﾛｰﾙ_PA.企業CD = M_企業.企業CD
AND 勤怠ｺﾝﾄﾛｰﾙ_PA.店舗CD = ISNULL(M_店舗.店舗CD, 0)
AND 勤怠ｺﾝﾄﾛｰﾙ_PA.PA識別ﾌﾗｸﾞ = 1
WHERE M_企業.企業CD = :kigyoCode
SQL;

        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindIntValue('kigyoCode', $this->getAspitSession()->workComCode());
        $stmt->bindIntValue('tenpoCode', $tenpoCode);
        try {
            return $stmt->selectFirstRow();
        } catch (AspitNoRecordException $e) {
            Throw new AspitDatabaseException($this->getMessage(CODE_MASTER_IS_NOT_REGISTERED, '企業'));
        }
    }

    /**
     * [M_勤怠ｺﾝﾄﾛｰﾙ]削除処理
     *
     * @param array $dataList 更新値
     * @return int 削除数
     * @throws AspitDatabaseException
     */
    public function deleteKintaiInputControl(array $dataList): int
    {
        $sql = <<<SQL
DELETE FROM [dbo].M_勤怠ｺﾝﾄﾛｰﾙ
WHERE [dbo].M_勤怠ｺﾝﾄﾛｰﾙ.企業CD = :kigyoCode
  AND [dbo].M_勤怠ｺﾝﾄﾛｰﾙ.店舗CD = :tenpoCode
SQL;

        $stmt = $this->prepare($sql);
        $stmt->bindIntValue('kigyoCode', $this->getAspitSession()->workComCode());
        $stmt->bindIntValue('tenpoCode', $dataList['tenpoCode']);
        //SQL実行
        $rowCount = $stmt->executeSql();
        return $rowCount;
    }

    /**
     * [M_勤怠ｺﾝﾄﾛｰﾙ]登録処理
     *
     * @param array  $dataList       登録用データ
     * @param string $shainPaFlag    PA識別ﾌﾗｸﾞ
     * @param string $kubun          区分
     * @param string $dayCountTarget 日数
     * @param string $dateTarget     日付
     * @return int 登録数
     * @throws AspitDatabaseException
     */
    public function insertKintaiInputControl(array $dataList,
                                             string $shainPaFlag,
                                             string $kubun,
                                             string $dayCountTarget,
                                             string $dateTarget): int
    {
        $sql = <<<SQL
INSERT INTO [M_勤怠ｺﾝﾄﾛｰﾙ] ( 
  企業CD
  , [店舗CD]
  , [PA識別ﾌﾗｸﾞ]
  , [区分]
  , [日数]
  , [日付]
  , [ﾕｰｻﾞID]
  , [更新日付]
) 
VALUES ( 
  :kigyoCode
  , :tenpoCode
  , :shainPaFlag
  , :kubun
  , :dayCountTarget
  , :dateTarget
  , :userId
  , :updateDatetime
) 

SQL;

        $stmt = $this->prepare($sql);
        $stmt->bindIntValue('kigyoCode', $this->getAspitSession()->workComCode());
        $stmt->bindStrValue('userId', $this->getAspitSession()->logonUserId());
        $stmt->bindStrValue('updateDatetime', $dataList['updateDatetime']);
        $stmt->bindIntValue('tenpoCode', $dataList['tenpoCode']);

        $stmt->bindStrValue('shainPaFlag', $shainPaFlag);
        $stmt->bindStrValue('kubun', $kubun);
        $stmt->bindStrValue('dayCountTarget', $dayCountTarget);
        $stmt->bindStrValue('dateTarget', $dateTarget);
        //SQL実行
        $rowCount = $stmt->executeSql();
        return $rowCount;
    }

}
