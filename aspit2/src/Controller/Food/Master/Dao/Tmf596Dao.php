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
 * 「勤怠基本マスタ 店舗別応援設定」画面のDAOクラス。
 *
 * @category DataAccessObject
 * @version  Rev 18.8.3   No.17_088 勤怠大改修PJ_2次 新規作成 by 力久
 * @version  Rev 20.6.30  No.167 【保守】勤怠一覧表で人件費が表示されない（月給）(help-5716) by 松尾
 * @version  Rev 24.6.19  V2A9-1023 有休管理新機能の追加（2次）（s-1106） by 松本
 */
class Tmf596Dao extends BaseAspitFoodDao
{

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
     * 店舗検索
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

        //SQL構築
        $sql = <<<SQL
SELECT
 [M_店舗].[企業CD]
,[M_店舗].[店舗CD]
,[M_店舗].[店舗名称]
,[M_店舗].[業態CD]
,[M_店舗].[地区CD]
,ISNULL([M_業態].[業態名称], '') AS 業態名称
,ISNULL([M_地区].[地区名称], '') AS 地区名称
,ISNULL(対象設定.設定フラグ, 0) AS 設定フラグ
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
  (SELECT 0 AS 設定フラグ, 0 AS 企業CD, 0 AS 店舗CD) AS 対象設定
 ON 対象設定.企業CD = [M_店舗].企業CD
 AND 対象設定.店舗CD = [M_店舗].店舗CD
 WHERE [M_店舗].[店舗CD] BETWEEN :tenpoSearchCodeFrom AND :tenpoSearchCodeTo
 AND [M_店舗].[店舗名称] LIKE :tenpoSearchNameLike
 AND [M_店舗].[企業CD] = :tenpoSearchKigyoCode
 AND [対象設定].[設定フラグ] IN (1, 0)
 ORDER BY
 抽出店舗.[ソート用企業]
SQL;
        switch ($criteria['displayOrder']) {
            case '1':
                $sql .= ',M_店舗.[業態CD]';
                break;
            case '2':
                $sql .= ',M_店舗.[地区CD]';
                break;
        }
        $sql .= ',抽出店舗.[店舗CD]';

        //抽出店舗　置換処理
        $search = '(SELECT 0 AS 企業CD, 0 AS 店舗CD, 0 AS 店舗区分, \'\' AS 店舗名称, 0 AS ソート用企業) AS 抽出店舗';
        $replace = '(' . $this->getSelectedTenpoSubQuery_kigyo($criteria['fcmode'], $criteria['tenpoKubun'], $criteria['baseDate'], 'prefix') . ') AS 抽出店舗';
        $sql = str_replace($search, $replace, $sql);

        //検索名称　置換処理※なければ条件削除
        if ($criteria['name'] === '') {
            $sql = str_replace(' AND [M_店舗].[店舗名称] LIKE :tenpoSearchNameLike', '', $sql);
        }

        //設定対象　置換処理
        $search = '(SELECT 0 AS 設定フラグ, 0 AS 企業CD, 0 AS 店舗CD) AS 対象設定';
        $replace = '(' . $this->getTenpoSettingSubQuery() . ') AS 対象設定';
        $sql = str_replace($search, $replace, $sql);

        //設定対象ありなし条件　置換処理
        $search = 'AND [対象設定].[設定フラグ] IN (1, 0)';
        switch ($criteria['settingMethod']) {
            case '1':
                $replace = 'AND ISNULL([対象設定].[設定フラグ], 0) = 1 ';
                break;
            case '2':
                $replace = 'AND ISNULL([対象設定].[設定フラグ], 0) = 0 ';
                break;
            default:
                $replace = '';
                break;
        }
        $sql = str_replace($search, $replace, $sql);
        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindIntValue('tenpoSearchCodeFrom', $criteria['codeFrom']);
        $stmt->bindIntValue('tenpoSearchCodeTo', $criteria['codeTo']);
        if ($criteria['name'] !== '') {
            $stmt->bindStrValue('tenpoSearchNameLike', $criteria['name']);
        }
        $this->bindSelectedTenpoValue($stmt, $criteria['fcmode'], $criteria['tenpoKubun'], $criteria['baseDate'], 'prefix');
        if ($criteria['kigyoCode'] !== 0) {
            $stmt->bindIntValue('tenpoSearchKigyoCode', $criteria['kigyoCode']);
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
        $sql = ' SELECT DISTINCT CASE WHEN ISNULL(M_店舗別応援先店舗.企業CD, 0) = 0 THEN 0 ELSE 1 END AS 設定フラグ ';
        $sql .= '   , M_店舗別応援先店舗.企業CD ';
        $sql .= '   , M_店舗別応援先店舗.店舗CD ';
        $sql .= ' FROM M_店舗別応援先店舗 ';

        return $sql;
    }

#endregion

#region 応援設定

    /**
     * 店舗情報取得
     *
     * @param string $tenpoCode 店舗CD
     * @return array
     * @throws AspitDatabaseException
     */
    public function selectSettingTenpoInfo(string $tenpoCode)
    {
        //SQL構築
        $sql = <<<SQL
SELECT
  M_店舗.企業CD
  , M_店舗.店舗CD
  , M_店舗.店舗名称
  , M_店舗.地区CD
  , ISNULL(M_地区.地区名称, '') AS 地区名称
  , M_店舗.業態CD
  , ISNULL(M_業態.業態名称 , '') AS 業態名称
FROM M_店舗 WITH(NOLOCK)
LEFT JOIN M_業態 WITH(NOLOCK)
  ON M_業態.企業CD = M_店舗.企業CD
 AND M_業態.業態CD = M_店舗.業態CD
LEFT JOIN M_地区 WITH(NOLOCK)
  ON M_地区.企業CD = M_店舗.企業CD
 AND M_地区.地区CD = M_店舗.地区CD
WHERE
  M_店舗.企業CD = :kigyoCode
  AND M_店舗.店舗CD = :tenpoCode

SQL;

        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindIntValue('kigyoCode', $this->getAspitSession()->workComCode());
        $stmt->bindIntValue('tenpoCode', $tenpoCode);
        try {
            return $stmt->selectFirstRow();
        } catch (AspitNoRecordException $e) {
            Throw new AspitDatabaseException($this->getMessage(CODE_MASTER_IS_NOT_REGISTERED, '店舗'));
        }
    }

    /**
     * 店舗情報取得
     *
     * @param string $tenpoCode 店舗CD
     * @param array  $criteria
     * @return array
     * @throws AspitDatabaseException
     */
    public function selectOuenTenpo(string $tenpoCode, array $criteria)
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

        //SQL構築
        $sql = <<<SQL
SELECT
 [M_店舗].[企業CD]
,[M_店舗].[店舗CD] AS 応援先店舗CD
,[M_店舗].[店舗名称] AS 応援先店舗名称
,[M_店舗].[業態CD]
,[M_店舗].[地区CD]
,CASE WHEN ISNULL(M_店舗別応援先店舗.企業CD, 0) = 0 THEN 0 ELSE 1 END AS 応援可否設定フラグ
,CASE WHEN ISNULL(M_店舗別応援先店舗.単価UP設定, 0) = 0 THEN '0' ELSE CONVERT(VARCHAR,CONVERT(INT,M_店舗別応援先店舗.単価UP設定 * 100)) END AS 単価UP乗算係数
,CASE WHEN ISNULL(M_店舗別応援先店舗.単価UP設定, 0) = 0 THEN '0' ELSE CONVERT(VARCHAR,CONVERT(INT,M_店舗別応援先店舗.単価UP設定)) END AS 単価UP加算係数
,ISNULL(M_店舗別応援先店舗.単価UP設定区分, 1) AS 単価UP設定区分
 FROM [M_店舗] WITH(NOLOCK)
 INNER JOIN
 (SELECT 0 AS 企業CD, 0 AS 店舗CD, 0 AS 店舗区分, '' AS 店舗名称, 0 AS ソート用企業) AS 抽出店舗
 ON 抽出店舗.[企業CD] = [M_店舗].[企業CD]
 AND 抽出店舗.[店舗CD] = [M_店舗].[店舗CD]
 LEFT JOIN M_店舗別応援先店舗 WITH(NOLOCK)
 ON M_店舗別応援先店舗.企業CD = [M_店舗].企業CD
 AND M_店舗別応援先店舗.応援先店舗CD = [M_店舗].店舗CD
 AND M_店舗別応援先店舗.店舗CD = :tenpoCode
 WHERE [M_店舗].[店舗CD] BETWEEN :tenpoSearchCodeFrom AND :tenpoSearchCodeTo
 AND [M_店舗].[店舗名称] LIKE :tenpoSearchNameLike
 AND [M_店舗].[企業CD] = :tenpoSearchKigyoCode
 AND [M_店舗].[地区CD] IN (0)
 AND [M_店舗].[業態CD] IN (0)
 ORDER BY
 抽出店舗.[ソート用企業]
SQL;

        //抽出店舗　置換処理
        $search = '(SELECT 0 AS 企業CD, 0 AS 店舗CD, 0 AS 店舗区分, \'\' AS 店舗名称, 0 AS ソート用企業) AS 抽出店舗';
        $replace = '(' . $this->getSelectedTenpoSubQuery_kigyo($criteria['fcmode'], $criteria['tenpoKubun'], $criteria['baseDate'], 'prefix') . ') AS 抽出店舗';
        $sql = str_replace($search, $replace, $sql);

        //検索名称　置換処理※なければ条件削除
        if ($criteria['name'] === '') {
            $sql = str_replace(' AND [M_店舗].[店舗名称] LIKE :tenpoSearchNameLike', '', $sql);
        }

        //設定対象　置換処理
        $search = '(SELECT 0 AS 設定フラグ, 0 AS 企業CD, 0 AS 店舗CD) AS 対象設定';
        $replace = '(' . $this->getTenpoSettingSubQuery() . ') AS 対象設定';
        $sql = str_replace($search, $replace, $sql);

        //地区CD指定
        $search = 'AND [M_店舗].[地区CD] IN (0)';
        if ($criteria['chiku'][0] === '0') {
            //全ての地区がある場合、条件削除
            $replace = '';
        } else {
            $replace = 'AND [M_店舗].[地区CD] IN (';
            foreach ($criteria['chiku'] as $key => $row) {
                $replace .= ':searchChiku_' . $key . ', ';
            }
            $replace = rtrim($replace, ', ');
            $replace .= ')';
        }
        $sql = str_replace($search, $replace, $sql);

        //業態CD指定
        $search = 'AND [M_店舗].[業態CD] IN (0)';
        if ($criteria['gyotai'][0] === '0') {
            //全ての業態がある場合、条件削除
            $replace = '';
        } else {
            $replace = 'AND [M_店舗].[業態CD] IN (';
            foreach ($criteria['gyotai'] as $key => $row) {
                $replace .= ':searchGyotai_' . $key . ', ';
            }
            $replace = rtrim($replace, ', ');
            $replace .= ')';
        }
        $sql = str_replace($search, $replace, $sql);


        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindIntValue('tenpoSearchCodeFrom', $criteria['codeFrom']);
        $stmt->bindIntValue('tenpoSearchCodeTo', $criteria['codeTo']);
        if ($criteria['name'] !== '') {
            $stmt->bindStrValue('tenpoSearchNameLike', $criteria['name']);
        }
        $this->bindSelectedTenpoValue($stmt, $criteria['fcmode'], $criteria['tenpoKubun'], $criteria['baseDate'], 'prefix');

        $stmt->bindIntValue('tenpoSearchKigyoCode', $this->getAspitSession()->workComCode());
        $stmt->bindIntValue('tenpoCode', $tenpoCode);

        if ($criteria['chiku'][0] !== '0') {
            foreach ($criteria['chiku'] as $key => $row) {
                $stmt->bindIntValue('searchChiku_' . $key, $row);
            }
        }
        if ($criteria['gyotai'][0] !== '0') {
            foreach ($criteria['gyotai'] as $key => $row) {
                $stmt->bindIntValue('searchGyotai_' . $key, $row);
            }
        }


        return $stmt->selectArrayData();
    }


    /**
     * [M_店舗別応援先店舗]削除処理
     *
     * @param array $dataList 更新値
     * @return int 削除数
     * @throws AspitDatabaseException
     */
    public function deleteOuenTenpo(array $dataList): int
    {
        $sql = <<<SQL
DELETE FROM [dbo].M_店舗別応援先店舗
WHERE [dbo].M_店舗別応援先店舗.企業CD = :kigyoCode
  AND [dbo].M_店舗別応援先店舗.店舗CD = :ownTenpoCode
  AND [dbo].M_店舗別応援先店舗.応援先店舗CD IN (0)
SQL;

        //店舗CD指定
        $search = 'AND [dbo].M_店舗別応援先店舗.応援先店舗CD IN (0)';
        if (!$dataList['ouenFlag_All']) {
            //検索店舗のみ削除
            $replace = 'AND [dbo].M_店舗別応援先店舗.応援先店舗CD IN (';
            for ($idx = 1; $idx <= $dataList['lineCount']; $idx++) {
                $replace .= ':searchTenpo_' . $idx . ', ';
            }
            $replace = rtrim($replace, ', ');
            $replace .= ')';
            $sql = str_replace($search, $replace, $sql);
        } else {
            $sql = str_replace($search, '', $sql);
        }


        $stmt = $this->prepare($sql);
        $stmt->bindIntValue('kigyoCode', $this->getAspitSession()->workComCode());
        $stmt->bindIntValue('ownTenpoCode', $dataList['ownTenpoCode']);

        if (!$dataList['ouenFlag_All']) {
            //検索店舗のみ削除
            for ($idx = 1; $idx <= $dataList['lineCount']; $idx++) {
                $stmt->bindIntValue('searchTenpo_' . $idx, $dataList['tenpoCode_' . $idx]);
            }
        }
        //SQL実行
        $rowCount = $stmt->executeSql();
        return $rowCount;
    }

    /**
     * [M_店舗別応援先店舗]登録処理
     *
     * @param array  $dataList            登録用データ
     * @param string $ouenTenpoCode       応援先店舗CD
     * @param string $tankaUpSetting      単価UP設定
     * @param string $tankaUpSettingKubun 単価UP設定区分
     * @return int 登録数
     * @throws AspitDatabaseException
     * @throws \App\Common\Exception\AspitDatabaseArgumentException
     */
    public function insertOuenTenpo(array $dataList,
                                    string $ouenTenpoCode,
                                    string $tankaUpSetting,
                                    string $tankaUpSettingKubun): int
    {
        $sql = <<<SQL
INSERT
INTO [M_店舗別応援先店舗] (
  企業CD
  , [店舗CD]
  , [応援先店舗CD]
  , [単価UP設定]
  , [単価UP設定区分]
  , [ﾕｰｻﾞID]
  , [更新日付]
)
VALUES (
  :kigyoCode
  , :ownTenpoCode
  , :ouenTenpoCode
  , :tankaUpSetting
  , :tankaUpSettingKubun
  , :userId
  , :updateDatetime
)


SQL;

        $stmt = $this->prepare($sql);
        $stmt->bindIntValue('kigyoCode', $this->getAspitSession()->workComCode());
        $stmt->bindStrValue('userId', $this->getAspitSession()->logonUserId());
        $stmt->bindStrValue('updateDatetime', $dataList['updateDatetime']);
        $stmt->bindIntValue('ownTenpoCode', $dataList['ownTenpoCode']);

        $stmt->bindStrValue('ouenTenpoCode', $ouenTenpoCode);
        $stmt->bindStrValue('tankaUpSetting', $tankaUpSettingKubun === '0' ? $tankaUpSetting : bcdiv($tankaUpSetting, '100', 4));
        $stmt->bindStrValue('tankaUpSettingKubun', $tankaUpSettingKubun);
        //SQL実行
        $rowCount = $stmt->executeSql();
        return $rowCount;
    }


#endregion

#region 再計算対象

    /**
     * [M_勤怠基本]取得
     *
     * @return array
     * @throws AspitDatabaseException
     */
    public function selectKintaiMaster()
    {
        //SQL構築
        $sql = <<<SQL
SELECT
  M_勤怠基本.休日出勤ﾌﾗｸﾞ
, M_勤怠基本.締日
, M_勤怠基本.締日PA
, M_勤怠基本.月度ﾌﾗｸﾞ
, M_勤怠基本.月度ﾌﾗｸﾞPA
FROM M_勤怠基本 WITH (NOLOCK)
WHERE 企業CD = :kigyoCode

SQL;

        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindIntValue('kigyoCode', $this->getAspitSession()->workComCode());
        try {
            return $stmt->selectFirstRow();
        } catch (AspitNoRecordException $e) {
            Throw new AspitDatabaseException($this->getMessage(CODE_MASTER_IS_NOT_REGISTERED, '勤怠基本'));
        }
    }

    /**
     * 全店舗取得
     *
     * @return array
     * @throws AspitDatabaseException
     */
    public function selectAllTenpo()
    {
        //SQL構築
        $sql = <<<SQL
SELECT
  [M_店舗].企業CD
  , [M_店舗].[店舗CD]
FROM [M_店舗] WITH (NOLOCK)
 INNER JOIN
 (SELECT 0 AS 企業CD, 0 AS 店舗CD, 0 AS 店舗区分, '' AS 店舗名称, 0 AS ソート用企業) AS 抽出店舗
 ON 抽出店舗.[企業CD] = [M_店舗].[企業CD]
 AND 抽出店舗.[店舗CD] = [M_店舗].[店舗CD]
WHERE M_店舗.企業CD = :kigyoCode

SQL;
        //抽出店舗　置換処理
        $search = '(SELECT 0 AS 企業CD, 0 AS 店舗CD, 0 AS 店舗区分, \'\' AS 店舗名称, 0 AS ソート用企業) AS 抽出店舗';
        $replace = '(' . $this->getSelectedTenpoSubQuery_kigyo(FcMode::NORMAL, TenpoKubun::ALL, date_create('now')->format(DateTimeUtility::DATE), 'prefix') . ') AS 抽出店舗';
        $sql = str_replace($search, $replace, $sql);

        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindIntValue('kigyoCode', $this->getAspitSession()->workComCode());
        $this->bindSelectedTenpoValue($stmt, FcMode::NORMAL, TenpoKubun::ALL, date_create('now')->format(DateTimeUtility::DATE), 'prefix');

        return $stmt->selectArrayData();
    }

    /**
     * [M_店舗別応援先店舗]取得
     *
     * @param array $dataList
     * @return array
     * @throws AspitDatabaseException
     */
    public function selectOuenTenpoByTenpo(array $dataList)
    {
        //SQL構築
        $sql = <<<SQL
SELECT
  [M_店舗別応援先店舗].企業CD
  , [M_店舗別応援先店舗].[店舗CD]
  , [M_店舗別応援先店舗].[応援先店舗CD]
  , [M_店舗別応援先店舗].[単価UP設定]
  , [M_店舗別応援先店舗].[単価UP設定区分]
FROM [M_店舗別応援先店舗] WITH (NOLOCK)
WHERE 企業CD = :kigyoCode
   AND 店舗CD = :tenpoCode

SQL;

        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindIntValue('kigyoCode', $this->getAspitSession()->workComCode());
        $stmt->bindIntValue('tenpoCode', $dataList['ownTenpoCode']);

        return $stmt->selectArrayData();
    }

    /**
     * 再計算対象ワーク登録処理
     *
     * @param array  $dataList    ['マスタ']マスタ値 ['更新値']更新値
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
{$this->createSQLReCalculateTargetShainInformation()}
) AS TMP_社員
WHERE [TMP_社員].[企業CD] = :kigyoCode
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

        $stmt->bindStrValue('reCalculateTargetShainInformationUpdateDatetime', $dataList['updateDatetime']);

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
     * @return string
     */
    public function createSQLReCalculateTargetShainInformation(): string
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
        $sql .= '  FROM [M_社員] WITH(NOLOCK) ';
        return $sql;
    }

    /**
     * [B_勤怠実績再計算対象]登録処理 人件費
     *
     * ※※※現時点では休出のある実績のみ※※※
     *
     * @param string $createDatetime 作成日時
     * @return int 登録数
     * @throws AspitDatabaseException
     */
    public function insertKintaiReCalculatePersonalCost(string $createDatetime)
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
    INNER JOIN [VM_勤怠基本勤務区分設定2018] WITH(NOLOCK)
       ON [VM_勤怠基本勤務区分設定2018].[企業CD] = [B_勤怠実績F].[企業CD]
      AND [VM_勤怠基本勤務区分設定2018].[店舗CD] = [B_勤怠実績F].[店舗CD]
      AND [VM_勤怠基本勤務区分設定2018].[区分]   = [B_勤怠実績F].[勤務区分]
    INNER JOIN [B_応援実績F] WITH(NOLOCK)
       ON [B_応援実績F].[企業CD] = [B_勤怠実績F].[企業CD]
      AND [B_応援実績F].[社員CD] = [B_勤怠実績F].[社員CD]
      AND [B_応援実績F].[年月日] = [B_勤怠実績F].[年月日]
    WHERE [B_勤怠実績F].[企業CD]  =[WM_勤怠実績再計算対象社員].[企業CD]
    AND [B_勤怠実績F].[社員CD] = [WM_勤怠実績再計算対象社員].[社員CD]
    AND [B_勤怠実績F].[年月日] BETWEEN [WM_勤怠実績再計算対象社員].[対象月度開始日] AND [WM_勤怠実績再計算対象社員].[対象月度終了日]
    AND ([B_勤怠実績F].[実労働時間] > 0
         OR [VM_勤怠基本勤務区分設定2018].[分類] IN (5, 6, 9)) --有休、欠勤（応援設定は影響しないが、類似処理の横展開）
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
        $stmt = $this->prepare($sql);
        $stmt->bindStrValue('updateDatetime', $createDatetime);
        $stmt->bindStrValue('aspitId', $this->getAspitSession()->aspitId());
        $stmt->bindDecValue('reCalculateTargetKubun', self::RE_CALCULATE_KUBUN_PERSONAL_COST);

        //SQL実行
        return $stmt->executeSql();
    }

#endregion

    #region [Z_従業員情報更新管理]

    /**
     * [Z_従業員情報更新管理]更新処理
     *
     * @param string $tenpoCode 店舗CD
     * @return int 更新数
     * @throws AspitDatabaseException
     */
    public function deleteEmployeeInformationUpdateControl(string $tenpoCode): int
    {
        $sql = <<<SQL
DELETE FROM [dbo].Z_従業員情報更新管理
WHERE [dbo].Z_従業員情報更新管理.企業CD = :kigyoCode
AND [dbo].Z_従業員情報更新管理.店舗CD = :tenpoCode
SQL;

        $stmt = $this->prepare($sql);
        $stmt->bindDecValue('kigyoCode', $this->getAspitSession()->workComCode());
        $stmt->bindDecValue('tenpoCode', $tenpoCode);

        //SQL実行
        $rowCount = $stmt->executeSql();
        return $rowCount;
    }

    /**
     * [Z_従業員情報更新管理]登録処理
     *
     * @param string $tenpoCode 店舗CD
     * @param array  $dataList  更新値
     * @return int 登録数
     * @throws AspitDatabaseException
     */
    public function insertEmployeeInformationUpdateControl(string $tenpoCode, array $dataList): int
    {
        $sql = <<<SQL
INSERT INTO Z_従業員情報更新管理
(
企業CD
, 店舗CD
, ﾕｰｻﾞID
, 更新日付
)
VALUES(
:kigyoCode
, :tenpoCode
, :userId
, :createDatetime
)

SQL;

        $stmt = $this->prepare($sql);
        $stmt->bindDecValue('kigyoCode', $this->getAspitSession()->workComCode());
        $stmt->bindDecValue('tenpoCode', $tenpoCode);
        $stmt->bindStrValue('userId', $this->getAspitSession()->logonUserId());
        $stmt->bindStrValue('createDatetime', $dataList['updateDatetime']);

        //SQL実行
        $rowCount = $stmt->executeSql();
        return $rowCount;
    }

    #endregion

}
