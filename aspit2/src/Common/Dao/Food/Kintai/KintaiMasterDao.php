<?php
/**
 * Aspit
 *
 * @noinspection PhpReturnValueOfMethodIsNeverUsedInspection
 */
declare(strict_types=1);

namespace App\Common\Dao\Food\Kintai;


//インポート
use App\Common\Exception\AspitDatabaseException;
use App\Common\Item\AspitItem;
use App\Common\Item\Food\Kintai\KintaiMaster;
use App\Common\Utility\DateTimeUtility;

/**
 * [TMP_店舗別勤怠基本]を扱うためのDAOクラス。
 *
 * @category DataAccessObject
 * @version  Rev 18.4.16  No.17_001 勤怠大改修PJ（s-682） 新規作成 by 吉村
 * @version  Rev 21.7.29  No.243 勤怠シフトアプリの開発 [勤怠シフトアプリ使用フラグ]～[休暇申請使用フラグ]を追加 by 吉村
 * @version  Rev 24.1.15  V2A9-512 時間外計算機能の機能向上（s-1216） by 吉田
 * @version  Rev 24.1.26  V2A9-276 有休管理新機能の追加（s-1106） by 松本
 */
class KintaiMasterDao extends BaseKintaiDao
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
     * [TMP_店舗別勤怠基本]のレコード削除。
     *
     * @param string $kigyoCode 企業CD
     * @return int 削除行数
     * @throws AspitDatabaseException DBエラー発生時
     */
    public function deleteTmpKintaiMaster(string $kigyoCode): int
    {
        //SQL生成
        $sql = <<< SQL
DELETE FROM [dbo].[TMP_店舗別勤怠基本]
 WHERE [dbo].[TMP_店舗別勤怠基本].[企業CD] = :kigyoCode
SQL;
        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindIntValue('kigyoCode', $kigyoCode);
        //DELETE発行
        return $stmt->executeSql();
    }

    /**
     * [TMP_店舗別勤怠基本]のリスト取得。
     *
     * @param string $kigyoCode     企業CD
     * @param array  $tenpoCodeList 店舗CDのリスト
     * @return KintaiMaster[] [店舗CD => KintaiMaster]形式の[TMP_店舗別勤怠基本]のリスト
     * @throws AspitDatabaseException DBエラー発生時
     */
    public function selectTmpKintaiMaster(string $kigyoCode, array $tenpoCodeList): array
    {
        if (!$this->selectExistsAllTmpKintaiMaster($kigyoCode, $tenpoCodeList)) {
            $this->createTmpKintaiMaster($kigyoCode, $tenpoCodeList);
        }

        //SQL生成
        /** @noinspection SqlResolve */
        $sql = <<< SQL
SELECT
 [店舗CD]
,[設定単位情報]
,[FC企業CD]
,[締日]
,[月度ﾌﾗｸﾞ]
,[締日PA]
,[月度ﾌﾗｸﾞPA]
,[日付切替時刻]
,[日付切替区分]
,[単価時間帯1名称]
,[単価時間帯2名称]
,[単価時間帯3名称]
,[単価時間帯4名称]
,[金額計算端数]
,[出勤時間まるめ分]
,[休憩時間まるめ分]
,[WEB修正区分]
,[勤怠確認区分]
,[退勤時間設定区分]
,[人件費まるめ区分]
,[人件費適用区分]
,[ｼﾌﾄ反映ﾌﾗｸﾞ]
,[ｶｳﾝﾄ1名称]
,[ｶｳﾝﾄ2名称]
,[ｶｳﾝﾄ3名称]
,[ｶｳﾝﾄ4名称]
,[ｶｳﾝﾄ5名称]
,[ｶｳﾝﾄ1単価]
,[ｶｳﾝﾄ2単価]
,[ｶｳﾝﾄ3単価]
,[ｶｳﾝﾄ4単価]
,[ｶｳﾝﾄ5単価]
,[ｶｳﾝﾄ1計上区分]
,[ｶｳﾝﾄ2計上区分]
,[ｶｳﾝﾄ3計上区分]
,[ｶｳﾝﾄ4計上区分]
,[ｶｳﾝﾄ5計上区分]
,[本部承認区分]
,[新旧勤怠管理区分]
,[休憩打刻区分]
,[休憩ﾎﾞﾀﾝ表示区分]
,[休憩設定時間1]
,[休憩設定時間2]
,[静紋最大登録数]
,[休憩時間まるめ区分]
,[人件費表示時給者]
,[人件費表示日給者]
,[人件費表示月給者]
,[月給計上]
,[交通費計上]
,[退勤時間まるめ分]
,[研修完了時処理区分]
,[社員研修期間区分]
,[社員研修在籍期間月日区分]
,[社員研修期間]
,[ﾊﾟｰﾄ研修期間区分]
,[ﾊﾟｰﾄ研修在籍期間月日区分]
,[ﾊﾟｰﾄ研修期間]
,[ｱﾙﾊﾞｲﾄ研修期間区分]
,[ｱﾙﾊﾞｲﾄ研修在籍期間月日区分]
,[ｱﾙﾊﾞｲﾄ研修期間]
,[人件費累計開始日]
,[人件費累計開始日PA]
,[交通費加算区分]
,[交通費支払元]
,[部署管理単位]
,[時間表示方法]
,[勤怠修正区分]
,[勤怠応援区分]
,[勤怠応援区分PA]
,[入社前猶予期間]
,[退社後猶予期間]
,[勤怠確認ｴﾗｰﾌﾗｸﾞ]
,[応援時間まるめ適用区分]
,[有休管理設定ﾌﾗｸﾞ]
,[単価時間帯使用数]
,[カウント使用数]
,[警告使用ﾌﾗｸﾞ]
,[再計算区分]
,[再計算時刻]
,[遅刻早退計算区分]
,[遅刻早退計算区分P]
,[遅刻早退計算区分A]
,[個人情報入力区分]
,[法定内残業区分]
,[単価まるめ区分]
,[時間外休出深夜計算順]
,[曜日計算順]
,[応援計算順]
,[月給変動単価算出区分]
,[時間外区分]
,[週40時間超過ﾌﾗｸﾞ]
,[休出加算ありﾌﾗｸﾞ]
,[深夜時間ﾌﾗｸﾞ]
,[休日出勤ﾌﾗｸﾞ]
,[欠勤適用ﾌﾗｸﾞ]
,[休暇適用ﾌﾗｸﾞ]
,[調整人件費使用数]
,[調整人件費1名称]
,[調整人件費2名称]
,[調整人件費3名称]
,[交通費上限]
,[手当1名称]
,[手当2名称]
,[手当3名称]
,[手当4名称]
,[手当5名称]
,[控除1名称]
,[控除2名称]
,[控除3名称]
,[控除4名称]
,[控除5名称]
,[ﾏｲｶｰ交通費単価切替日]
,[ﾘｯﾀｰ旧単価]
,[ﾘｯﾀｰ新単価]
,[走行距離]
,[研修終了通知ﾌﾗｸﾞ]
,[打刻まるめ区分]
,[出力時間区分]
,[分析時間単位]
,[開始時間]
,[終了時間]
,[単価1時間]
,[単価2時間]
,[単価3時間]
,[単価4時間]
,[必要人数区分]
,[申請開始区分]
,[申請期間区分]
,[週初曜日]
,[ｺﾒﾝﾄ入力方法]
,[ﾒｰﾙﾊﾟｽﾜｰﾄﾞ]
,[ｼﾌﾄ申請締]
,[ｼﾌﾄ申請締区分]
,[勤怠シフトアプリ使用フラグ]
,[概算給与表示フラグ]
,[勤怠申請使用フラグ]
,[シフト申請使用フラグ]
,[休暇申請使用フラグ]
,[有休取得目標警告月数]
 FROM [TMP_店舗別勤怠基本] WITH(NOLOCK)
 WHERE [企業CD] = :kigyoCode
 AND [店舗CD] IN (:tenpoCodeList)
SQL;
        $tenpoCodeMap = [];
        $parameterList = [];
        foreach ($tenpoCodeList as $idx => $tenpoCode) {
            $parameterKey = 'tenpoCode_' . str_pad((string)$idx, 3, '0', STR_PAD_LEFT);
            $tenpoCodeMap[$parameterKey] = $tenpoCode;
            $parameterList[] = ':' . $parameterKey;
        }
        $sql = str_replace(':tenpoCodeList', implode(',', $parameterList), $sql);

        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindIntValue('kigyoCode', $kigyoCode);
        foreach ($tenpoCodeMap as $key => $value) {
            $stmt->bindIntValue($key, $value);
        }
        //複数項目取得
        $list = $stmt->selectArrayData();

        $tenpoList = [];
        foreach ($list as $item) {
            //KintaiMasterの配列として詰め替え
            $tenpoList[$item['店舗CD']] = new KintaiMaster($item);
        }
        return $tenpoList;
    }

    /**
     * [TMP_店舗別勤怠基本]の未登録レコード存在チェック処理。
     *
     * @param string $kigyoCode     企業CD
     * @param array  $tenpoCodeList 店舗CDのリスト
     * @return bool 全てレコードが存在する場合true
     * @throws AspitDatabaseException DBエラー発生時
     */
    private function selectExistsAllTmpKintaiMaster(string $kigyoCode, array $tenpoCodeList): bool
    {
        //SQL生成
        /** @noinspection SqlRedundantAlias */
        $sql = <<< SQL
SELECT * FROM [M_店舗] AS M_店舗 WITH(NOLOCK)
 WHERE M_店舗.[企業CD] = :kigyoCode
   AND M_店舗.[店舗CD] IN (:tenpoCodeList)
   AND NOT EXISTS
 (SELECT * FROM [TMP_店舗別勤怠基本] AS 勤怠基本 WITH(NOLOCK)
   WHERE 勤怠基本.[企業CD] = M_店舗.[企業CD]
     AND 勤怠基本.[店舗CD] = M_店舗.[店舗CD]
 )
SQL;
        $tenpoCodeMap = [];
        $parameterList = [];
        foreach ($tenpoCodeList as $idx => $tenpoCode) {
            $parameterKey = 'tenpoCode_' . str_pad((string)$idx, 3, '0', STR_PAD_LEFT);
            $tenpoCodeMap[$parameterKey] = $tenpoCode;
            $parameterList[] = ':' . $parameterKey;
        }
        $sql = str_replace(':tenpoCodeList', implode(',', $parameterList), $sql);

        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindIntValue('kigyoCode', $kigyoCode);
        foreach ($tenpoCodeMap as $key => $value) {
            $stmt->bindIntValue($key, $value);
        }
        //存在チェック
        $result = !$stmt->selectExistData();

        if ($result && in_array('0', $tenpoCodeList)) {
            //店舗CD=0のレコード有無をさらにチェック
            //SQL生成
            $sql = <<< SQL
SELECT * FROM [TMP_店舗別勤怠基本] AS 勤怠基本 WITH(NOLOCK)
 WHERE 勤怠基本.[企業CD] = :kigyoCode
   AND 勤怠基本.[店舗CD] = 0
SQL;
            //プリペアドステートメント
            $stmt = $this->prepare($sql);
            $stmt->bindIntValue('kigyoCode', $kigyoCode);
            //存在チェック
            return $stmt->selectExistData();
        } else {
            return $result;
        }
    }


    /**
     * [TMP_店舗別勤怠基本]のレコード作成処理。
     *
     * @param string $kigyoCode     企業CD
     * @param array  $tenpoCodeList 店舗CDのリスト
     * @throws AspitDatabaseException DBエラー発生時
     */
    private function createTmpKintaiMaster(string $kigyoCode, array $tenpoCodeList)
    {
        $createDate = date_create()->format(DateTimeUtility::DATE_TIME);

        //対象店舗ワークのレコード登録
        $this->insertWorkOfTargetTenpo($createDate, $kigyoCode, $tenpoCodeList);

        //企業設定で[TMP_店舗別勤怠基本]へレコード登録
        $this->insertTmpKintaiMaster_ForKigyo($createDate, $kigyoCode, $tenpoCodeList);

        //業態単位設定で[TMP_店舗別勤怠基本]を上書き
        $this->updateTmpKintaiMaster_ForGyotai($createDate);

        //ＦＣ設定で[TMP_店舗別勤怠基本]を上書き
        $this->updateTmpKintaiMaster_ForFC($createDate);

        //店舗単位設定で[TMP_店舗別勤怠基本]を上書き
        $this->updateTmpKintaiMaster_ForTenpo($createDate);
    }

    /**
     * 対象店舗ワークのレコード登録処理。
     *
     * @param string $createDate    ワーク作成日時
     * @param string $kigyoCode     企業CD
     * @param array  $tenpoCodeList 店舗CDのリスト
     * @return int INSERTレコード数
     * @throws AspitDatabaseException DBエラー発生時
     * @noinspection PhpReturnValueOfMethodIsNeverUsedInspection
     */
    private function insertWorkOfTargetTenpo(string $createDate, string $kigyoCode, array $tenpoCodeList): int
    {
        //SQL生成（対象店舗ワークの事前レコード削除）
        $sql = <<< SQL
DELETE FROM [dbo].[WM_勤怠基本_対象店舗]
 WHERE [dbo].[WM_勤怠基本_対象店舗].[AspitID] = :aspitId
   AND [dbo].[WM_勤怠基本_対象店舗].[作成日時] = :createDate
SQL;
        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindStrValue('aspitId', $this->getAspitID());
        $stmt->bindStrValue('createDate', $createDate);
        //DELETE発行
        $stmt->executeSql();

        //SQL生成（対象店舗ワークのレコード登録）
        /** @noinspection SqlRedundantAlias */
        $sql = <<< SQL
INSERT INTO [WM_勤怠基本_対象店舗]
([作成日時]
,[AspitID]
,[企業CD]
,[店舗CD]
,[業態CD]
,[FC企業CD]
)
SELECT
 :createDate AS 作成日時
,:aspitId AS AspitID
,M_店舗.[企業CD]
,M_店舗.[店舗CD]
,M_店舗.[業態CD]
,CASE WHEN M_企業修正.[ＦＣ店舗設定] = 1 THEN M_店舗.[FCｵｰﾅｰ企業CD] ELSE 0 END AS FC企業CD
 FROM [M_店舗] AS M_店舗 WITH(NOLOCK)
 LEFT JOIN [M_企業修正] AS M_企業修正 WITH(NOLOCK)
 ON M_企業修正.[企業CD] = M_店舗.[FCｵｰﾅｰ企業CD]
 WHERE M_店舗.[企業CD] = :kigyoCode
   AND M_店舗.[店舗CD] IN (:tenpoCodeList)
SQL;
        $tenpoCodeMap = [];
        $parameterList = [];
        foreach ($tenpoCodeList as $idx => $tenpoCode) {
            $parameterKey = 'tenpoCode_' . str_pad((string)$idx, 3, '0', STR_PAD_LEFT);
            $tenpoCodeMap[$parameterKey] = $tenpoCode;
            $parameterList[] = ':' . $parameterKey;
        }
        $sql = str_replace(':tenpoCodeList', implode(',', $parameterList), $sql);
        if (in_array('0', $tenpoCodeList)) {
            $sql .= <<<PARTS
 UNION ALL
SELECT
 :createDate_0 AS 作成日時
,:aspitId_0 AS AspitID
,:kigyoCode_0 AS 企業CD
,0 AS 店舗CD
,0 AS 業態CD
,0 AS FC企業CD
PARTS;
        }

        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindStrValue('createDate', $createDate);
        $stmt->bindStrValue('aspitId', $this->getAspitID());
        $stmt->bindIntValue('kigyoCode', $kigyoCode);
        foreach ($tenpoCodeMap as $key => $value) {
            $stmt->bindIntValue($key, $value);
        }
        if (in_array('0', $tenpoCodeList)) {
            $stmt->bindStrValue('createDate_0', $createDate);
            $stmt->bindStrValue('aspitId_0', $this->getAspitID());
            $stmt->bindIntValue('kigyoCode_0', $kigyoCode);
        }
        //INSERT発行
        return $stmt->executeSql();
    }

    /**
     * 企業設定での[TMP_店舗別勤怠基本]へレコード登録処理。
     *
     * @param string $createDate    ワーク作成日時
     * @param string $kigyoCode     企業CD
     * @param array  $tenpoCodeList 店舗CDのリスト
     * @return int INSERTレコード数
     * @throws AspitDatabaseException DBエラー発生時
     */
    private function insertTmpKintaiMaster_ForKigyo(string $createDate, string $kigyoCode, array $tenpoCodeList): int
    {
        //SQL生成（登録前の事前レコード削除）
        $sql = <<< SQL
DELETE FROM [dbo].[TMP_店舗別勤怠基本]
 WHERE [dbo].[TMP_店舗別勤怠基本].[企業CD] = :kigyoCode
   AND [dbo].[TMP_店舗別勤怠基本].[店舗CD] IN (:tenpoCodeList)
SQL;
        $tenpoCodeMap = [];
        $parameterList = [];
        foreach ($tenpoCodeList as $idx => $tenpoCode) {
            $parameterKey = 'tenpoCode_' . str_pad((string)$idx, 3, '0', STR_PAD_LEFT);
            $tenpoCodeMap[$parameterKey] = $tenpoCode;
            $parameterList[] = ':' . $parameterKey;
        }
        $sql = str_replace(':tenpoCodeList', implode(',', $parameterList), $sql);

        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindIntValue('kigyoCode', $kigyoCode);
        foreach ($tenpoCodeMap as $key => $value) {
            $stmt->bindIntValue($key, $value);
        }
        //DELETE発行
        $stmt->executeSql();

        //SQL生成（企業設定で[TMP_店舗別勤怠基本]へレコード登録）
        $sql = <<< SQL
INSERT INTO [TMP_店舗別勤怠基本]
([企業CD]
,[店舗CD]
,[設定単位情報]
,[FC企業CD]
,[締日]
,[月度ﾌﾗｸﾞ]
,[締日PA]
,[月度ﾌﾗｸﾞPA]
,[日付切替時刻]
,[日付切替区分]
,[単価時間帯1名称]
,[単価時間帯2名称]
,[単価時間帯3名称]
,[単価時間帯4名称]
,[金額計算端数]
,[出勤時間まるめ分]
,[休憩時間まるめ分]
,[WEB修正区分]
,[勤怠確認区分]
,[退勤時間設定区分]
,[人件費まるめ区分]
,[人件費適用区分]
,[ｼﾌﾄ反映ﾌﾗｸﾞ]
,[ｶｳﾝﾄ1名称]
,[ｶｳﾝﾄ2名称]
,[ｶｳﾝﾄ3名称]
,[ｶｳﾝﾄ4名称]
,[ｶｳﾝﾄ5名称]
,[ｶｳﾝﾄ1単価]
,[ｶｳﾝﾄ2単価]
,[ｶｳﾝﾄ3単価]
,[ｶｳﾝﾄ4単価]
,[ｶｳﾝﾄ5単価]
,[ｶｳﾝﾄ1計上区分]
,[ｶｳﾝﾄ2計上区分]
,[ｶｳﾝﾄ3計上区分]
,[ｶｳﾝﾄ4計上区分]
,[ｶｳﾝﾄ5計上区分]
,[本部承認区分]
,[新旧勤怠管理区分]
,[休憩打刻区分]
,[休憩ﾎﾞﾀﾝ表示区分]
,[休憩設定時間1]
,[休憩設定時間2]
,[静紋最大登録数]
,[休憩時間まるめ区分]
,[人件費表示時給者]
,[人件費表示日給者]
,[人件費表示月給者]
,[月給計上]
,[交通費計上]
,[退勤時間まるめ分]
,[研修完了時処理区分]
,[社員研修期間区分]
,[社員研修在籍期間月日区分]
,[社員研修期間]
,[ﾊﾟｰﾄ研修期間区分]
,[ﾊﾟｰﾄ研修在籍期間月日区分]
,[ﾊﾟｰﾄ研修期間]
,[ｱﾙﾊﾞｲﾄ研修期間区分]
,[ｱﾙﾊﾞｲﾄ研修在籍期間月日区分]
,[ｱﾙﾊﾞｲﾄ研修期間]
,[人件費累計開始日]
,[人件費累計開始日PA]
,[交通費加算区分]
,[交通費支払元]
,[部署管理単位]
,[時間表示方法]
,[勤怠修正区分]
,[勤怠応援区分]
,[勤怠応援区分PA]
,[入社前猶予期間]
,[退社後猶予期間]
,[勤怠確認ｴﾗｰﾌﾗｸﾞ]
,[応援時間まるめ適用区分]
,[有休管理設定ﾌﾗｸﾞ]
,[単価時間帯使用数]
,[カウント使用数]
,[警告使用ﾌﾗｸﾞ]
,[再計算区分]
,[再計算時刻]
,[遅刻早退計算区分]
,[遅刻早退計算区分P]
,[遅刻早退計算区分A]
,[個人情報入力区分]
,[法定内残業区分]
,[単価まるめ区分]
,[時間外休出深夜計算順]
,[曜日計算順]
,[応援計算順]
,[月給変動単価算出区分]
,[時間外区分]
,[週40時間超過ﾌﾗｸﾞ]
,[休出加算ありﾌﾗｸﾞ]
,[深夜時間ﾌﾗｸﾞ]
,[休日出勤ﾌﾗｸﾞ]
,[欠勤適用ﾌﾗｸﾞ]
,[休暇適用ﾌﾗｸﾞ]
,[調整人件費使用数]
,[調整人件費1名称]
,[調整人件費2名称]
,[調整人件費3名称]
,[交通費上限]
,[手当1名称]
,[手当2名称]
,[手当3名称]
,[手当4名称]
,[手当5名称]
,[控除1名称]
,[控除2名称]
,[控除3名称]
,[控除4名称]
,[控除5名称]
,[ﾏｲｶｰ交通費単価切替日]
,[ﾘｯﾀｰ旧単価]
,[ﾘｯﾀｰ新単価]
,[走行距離]
,[研修終了通知ﾌﾗｸﾞ]
,[打刻まるめ区分]
,[出力時間区分]
,[分析時間単位]
,[開始時間]
,[終了時間]
,[単価1時間]
,[単価2時間]
,[単価3時間]
,[単価4時間]
,[必要人数区分]
,[申請開始区分]
,[申請期間区分]
,[週初曜日]
,[ｺﾒﾝﾄ入力方法]
,[ﾒｰﾙﾊﾟｽﾜｰﾄﾞ]
,[ｼﾌﾄ申請締]
,[ｼﾌﾄ申請締区分]
,[更新日付]
,[勤怠シフトアプリ使用フラグ]
,[概算給与表示フラグ]
,[勤怠申請使用フラグ]
,[シフト申請使用フラグ]
,[休暇申請使用フラグ]
,[有休取得目標警告月数]
)
SELECT
 対象店舗.[企業CD]
,対象店舗.[店舗CD]
,'企業設定' AS 設定単位情報
,0
,勤怠基本.[締日]
,勤怠基本.[月度ﾌﾗｸﾞ]
,勤怠基本.[締日PA]
,勤怠基本.[月度ﾌﾗｸﾞPA]
,ISNULL(勤怠基本.[日付切替時刻], '') AS 日付切替時刻
,勤怠基本.[日付切替区分]
,勤怠基本.[単価時間帯1名称]
,勤怠基本.[単価時間帯2名称]
,ISNULL(勤怠基本.[単価時間帯3名称], '') AS 単価時間帯3名称
,ISNULL(勤怠基本.[単価時間帯4名称], '') AS 単価時間帯4名称
,勤怠基本.[金額計算端数]
,勤怠基本.[出勤時間]
,勤怠基本.[休憩時間]
,勤怠基本.[WEB修正区分]
,企業修正.[勤怠確認区分]
,勤怠基本.[退勤時間設定区分]
,勤怠基本.[人件費まるめ区分]
,勤怠基本.[人件費適用区分]
,勤怠基本.[ｼﾌﾄ反映ﾌﾗｸﾞ]
,ISNULL(勤怠基本.[ｶｳﾝﾄ1名称], '') AS ｶｳﾝﾄ1名称
,ISNULL(勤怠基本.[ｶｳﾝﾄ2名称], '') AS ｶｳﾝﾄ2名称
,ISNULL(勤怠基本.[ｶｳﾝﾄ3名称], '') AS ｶｳﾝﾄ3名称
,勤怠基本.[ｶｳﾝﾄ4名称]
,勤怠基本.[ｶｳﾝﾄ5名称]
,勤怠基本.[ｶｳﾝﾄ1単価]
,勤怠基本.[ｶｳﾝﾄ2単価]
,勤怠基本.[ｶｳﾝﾄ3単価]
,勤怠基本.[ｶｳﾝﾄ4単価]
,勤怠基本.[ｶｳﾝﾄ5単価]
,勤怠基本.[ｶｳﾝﾄ1計上区分]
,勤怠基本.[ｶｳﾝﾄ2計上区分]
,勤怠基本.[ｶｳﾝﾄ3計上区分]
,勤怠基本.[ｶｳﾝﾄ4計上区分]
,勤怠基本.[ｶｳﾝﾄ5計上区分]
,勤怠基本.[本部承認区分]
,勤怠基本.[新旧勤怠管理区分]
,勤怠基本.[休憩打刻区分]
,勤怠基本.[休憩ﾎﾞﾀﾝ表示区分]
,勤怠基本.[休憩設定時間1]
,勤怠基本.[休憩設定時間2]
,勤怠基本.[静紋最大登録数]
,勤怠基本.[休憩時間まるめ区分]
,勤怠基本.[人件費表示時給者]
,勤怠基本.[人件費表示日給者]
,勤怠基本.[人件費表示月給者]
,勤怠基本.[月給計上]
,勤怠基本.[交通費計上]
,勤怠基本.[退勤時間]
,ISNULL(勤怠基本.[研修完了時処理区分], 0) AS 研修完了時処理区分
,勤怠基本.[社員研修期間区分]
,勤怠基本.[社員研修在籍期間月日区分]
,ISNULL(勤怠基本.[社員研修期間], 0) AS 社員研修期間
,勤怠基本.[ﾊﾟｰﾄ研修期間区分]
,勤怠基本.[ﾊﾟｰﾄ研修在籍期間月日区分]
,ISNULL(勤怠基本.[ﾊﾟｰﾄ研修期間], 0) AS ﾊﾟｰﾄ研修期間
,勤怠基本.[ｱﾙﾊﾞｲﾄ研修期間区分]
,勤怠基本.[ｱﾙﾊﾞｲﾄ研修在籍期間月日区分]
,ISNULL(勤怠基本.[ｱﾙﾊﾞｲﾄ研修期間], 0) AS ｱﾙﾊﾞｲﾄ研修期間
,勤怠基本.[人件費累計開始日]
,勤怠基本.[人件費累計開始日PA]
,勤怠基本.[交通費加算区分]
,勤怠基本.[交通費支払元]
,勤怠基本.[部署管理単位]
,勤怠基本.[時間表示方法]
,勤怠基本.[勤怠実績修正区分]
,勤怠基本.[勤怠実績応援区分]
,勤怠基本.[勤怠実績応援区分PA]
,勤怠基本.[入社前猶予期間]
,勤怠基本.[退社後猶予期間]
,勤怠基本.[勤怠確認ｴﾗｰﾌﾗｸﾞ]
,勤怠基本.[応援時間まるめ適用区分]
,勤怠基本.[有休管理設定ﾌﾗｸﾞ]
,勤怠基本.[単価時間帯使用数]
,勤怠基本.[カウント使用数]
,勤怠基本.[勤怠実績警告使用ﾌﾗｸﾞ]
,勤怠基本.[再計算区分]
,勤怠基本.[再計算時刻]
,勤怠基本.[遅刻早退計算区分]
,勤怠基本.[遅刻早退計算区分P]
,勤怠基本.[遅刻早退計算区分A]
,勤怠基本.[個人情報入力区分]
,勤怠基本.[法定内残業区分]
,勤怠基本.[単価まるめ区分]
,勤怠基本.[時間外休出深夜計算順]
,勤怠基本.[曜日計算順]
,勤怠基本.[応援計算順]
,勤怠基本.[月給変動単価算出区分]
,勤怠基本.[時間外区分]
,勤怠基本.[週40時間超過ﾌﾗｸﾞ]
,勤怠基本.[休出加算ありﾌﾗｸﾞ]
,勤怠基本.[深夜時間ﾌﾗｸﾞ]
,勤怠基本.[休日出勤ﾌﾗｸﾞ]
,勤怠基本.[欠勤適用ﾌﾗｸﾞ]
,勤怠基本.[休暇適用ﾌﾗｸﾞ]
,勤怠基本.[調整人件費使用数]
,勤怠基本.[調整人件費1名称]
,勤怠基本.[調整人件費2名称]
,勤怠基本.[調整人件費3名称]
,勤怠基本.[企業交通費上限]
,勤怠基本.[手当1名称]
,勤怠基本.[手当2名称]
,勤怠基本.[手当3名称]
,勤怠基本.[手当4名称]
,勤怠基本.[手当5名称]
,勤怠基本.[控除1名称]
,勤怠基本.[控除2名称]
,勤怠基本.[控除3名称]
,勤怠基本.[控除4名称]
,勤怠基本.[控除5名称]
,勤怠基本.[ﾏｲｶｰ交通費単価切替日]
,勤怠基本.[ﾘｯﾀｰ旧単価]
,勤怠基本.[ﾘｯﾀｰ新単価]
,勤怠基本.[走行距離]
,勤怠基本.[研修終了通知ﾌﾗｸﾞ]
,勤怠基本.[打刻まるめ区分]
,ISNULL(シフト基本.[出力時間区分], 0) AS 出力時間区分
,ISNULL(シフト基本.[分析時間単位], 0) AS 分析時間単位
,ISNULL(シフト基本.[開始時間], '') AS 開始時間
,ISNULL(シフト基本.[終了時間], '') AS 終了時間
,ISNULL(シフト基本.[単価1時間], '') AS 単価1時間
,ISNULL(シフト基本.[単価2時間], '') AS 単価2時間
,ISNULL(シフト基本.[単価3時間], '') AS 単価3時間
,ISNULL(シフト基本.[単価4時間], '') AS 単価4時間
,ISNULL(シフト基本.[必要人数区分], 0) AS 必要人数区分
,ISNULL(シフト基本.[申請開始区分], 0) AS 申請開始区分
,ISNULL(シフト基本.[申請期間区分], 0) AS 申請期間区分
,ISNULL(シフト基本.[週初曜日], 0) AS 週初曜日
,ISNULL(シフト基本.[ｺﾒﾝﾄ入力方法], 0) AS ｺﾒﾝﾄ入力方法
,ISNULL(シフト基本.[ﾒｰﾙﾊﾟｽﾜｰﾄﾞ], 0) AS ﾒｰﾙﾊﾟｽﾜｰﾄﾞ
,ISNULL(シフトコン.[ｼﾌﾄ申請締], 0) AS ｼﾌﾄ申請締
,ISNULL(シフトコン.[ｼﾌﾄ申請締区分], 0) AS ｼﾌﾄ申請締区分
,対象店舗.[作成日時] AS [更新日付]
,勤怠基本.[勤怠シフトアプリ使用フラグ]
,勤怠基本.[概算給与表示フラグ]
,勤怠基本.[勤怠申請使用フラグ]
,勤怠基本.[シフト申請使用フラグ]
,勤怠基本.[休暇申請使用フラグ]
,勤怠基本.[有休取得目標警告月数]
 FROM [WM_勤怠基本_対象店舗] AS 対象店舗 WITH(NOLOCK)
 INNER JOIN [M_勤怠基本] AS 勤怠基本 WITH(NOLOCK)
 ON 勤怠基本.[企業CD] = 対象店舗.[企業CD]
 INNER JOIN [M_企業修正] AS 企業修正 WITH(NOLOCK)
 ON 企業修正.[企業CD] = 対象店舗.[企業CD]
 LEFT JOIN [M_ｼﾌﾄ基本] AS シフト基本 WITH(NOLOCK)
 ON シフト基本.[企業CD] = 対象店舗.[企業CD]
 LEFT JOIN [M_ｼﾌﾄｺﾝﾄﾛｰﾙ] AS シフトコン WITH(NOLOCK)
 ON シフトコン.[企業CD] = 対象店舗.[企業CD]
 WHERE 対象店舗.[作成日時] = :createDate
 AND 対象店舗.[AspitID] = :aspitId
SQL;
        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindStrValue('createDate', $createDate);
        $stmt->bindStrValue('aspitId', $this->getAspitID());
        //INSERT発行
        return $stmt->executeSql();
    }

    /**
     * 業態設定での[TMP_店舗別勤怠基本]へレコード更新処理。
     *
     * @param string $createDate ワーク作成日時
     * @throws AspitDatabaseException DBエラー発生時
     */
    private function updateTmpKintaiMaster_ForGyotai(string $createDate)
    {
        //SQL生成（業態設定で[TMP_店舗別勤怠基本]を更新）
        /** @noinspection MssqlBuiltin */
        $sql = <<< SQL
UPDATE [TMP_店舗別勤怠基本] SET
 [設定単位情報] = [設定単位情報] + '+業態' + CONVERT(VARCHAR, TMP.[業態CD])
,[日付切替時刻] = ISNULL(TMP.[日付切替時刻], [TMP_店舗別勤怠基本].[日付切替時刻])
,[日付切替区分] = ISNULL(TMP.[日付切替区分], [TMP_店舗別勤怠基本].[日付切替区分])
,[単価時間帯1名称] = ISNULL(TMP.[単価時間帯1名称], [TMP_店舗別勤怠基本].[単価時間帯1名称])
,[単価時間帯2名称] = ISNULL(TMP.[単価時間帯2名称], [TMP_店舗別勤怠基本].[単価時間帯2名称])
,[単価時間帯3名称] = ISNULL(TMP.[単価時間帯3名称], [TMP_店舗別勤怠基本].[単価時間帯3名称])
,[単価時間帯4名称] = ISNULL(TMP.[単価時間帯4名称], [TMP_店舗別勤怠基本].[単価時間帯4名称])
,[WEB修正区分] = ISNULL(TMP.[WEB修正区分], [TMP_店舗別勤怠基本].[WEB修正区分])
,[勤怠修正区分] = ISNULL(TMP.[勤怠修正区分], [TMP_店舗別勤怠基本].[勤怠修正区分])
,[ｶｳﾝﾄ1名称] = ISNULL(TMP.[ｶｳﾝﾄ1名称], [TMP_店舗別勤怠基本].[ｶｳﾝﾄ1名称])
,[ｶｳﾝﾄ2名称] = ISNULL(TMP.[ｶｳﾝﾄ2名称], [TMP_店舗別勤怠基本].[ｶｳﾝﾄ2名称])
,[ｶｳﾝﾄ3名称] = ISNULL(TMP.[ｶｳﾝﾄ3名称], [TMP_店舗別勤怠基本].[ｶｳﾝﾄ3名称])
,[ｶｳﾝﾄ4名称] = ISNULL(TMP.[ｶｳﾝﾄ4名称], [TMP_店舗別勤怠基本].[ｶｳﾝﾄ4名称])
,[ｶｳﾝﾄ5名称] = ISNULL(TMP.[ｶｳﾝﾄ5名称], [TMP_店舗別勤怠基本].[ｶｳﾝﾄ5名称])
,[ｶｳﾝﾄ1単価] = ISNULL(TMP.[ｶｳﾝﾄ1単価], [TMP_店舗別勤怠基本].[ｶｳﾝﾄ1単価])
,[ｶｳﾝﾄ2単価] = ISNULL(TMP.[ｶｳﾝﾄ2単価], [TMP_店舗別勤怠基本].[ｶｳﾝﾄ2単価])
,[ｶｳﾝﾄ3単価] = ISNULL(TMP.[ｶｳﾝﾄ3単価], [TMP_店舗別勤怠基本].[ｶｳﾝﾄ3単価])
,[ｶｳﾝﾄ4単価] = ISNULL(TMP.[ｶｳﾝﾄ4単価], [TMP_店舗別勤怠基本].[ｶｳﾝﾄ4単価])
,[ｶｳﾝﾄ5単価] = ISNULL(TMP.[ｶｳﾝﾄ5単価], [TMP_店舗別勤怠基本].[ｶｳﾝﾄ5単価])
,[ｶｳﾝﾄ1計上区分] = ISNULL(TMP.[ｶｳﾝﾄ1計上区分], [TMP_店舗別勤怠基本].[ｶｳﾝﾄ1計上区分])
,[ｶｳﾝﾄ2計上区分] = ISNULL(TMP.[ｶｳﾝﾄ2計上区分], [TMP_店舗別勤怠基本].[ｶｳﾝﾄ2計上区分])
,[ｶｳﾝﾄ3計上区分] = ISNULL(TMP.[ｶｳﾝﾄ3計上区分], [TMP_店舗別勤怠基本].[ｶｳﾝﾄ3計上区分])
,[ｶｳﾝﾄ4計上区分] = ISNULL(TMP.[ｶｳﾝﾄ4計上区分], [TMP_店舗別勤怠基本].[ｶｳﾝﾄ4計上区分])
,[ｶｳﾝﾄ5計上区分] = ISNULL(TMP.[ｶｳﾝﾄ5計上区分], [TMP_店舗別勤怠基本].[ｶｳﾝﾄ5計上区分])
,[休憩打刻区分] = ISNULL(TMP.[休憩打刻区分], [TMP_店舗別勤怠基本].[休憩打刻区分])
,[休憩ﾎﾞﾀﾝ表示区分] = ISNULL(TMP.[休憩ﾎﾞﾀﾝ表示区分], [TMP_店舗別勤怠基本].[休憩ﾎﾞﾀﾝ表示区分])
,[休憩設定時間1] = ISNULL(TMP.[休憩設定時間1], [TMP_店舗別勤怠基本].[休憩設定時間1])
,[休憩設定時間2] = ISNULL(TMP.[休憩設定時間2], [TMP_店舗別勤怠基本].[休憩設定時間2])
,[人件費表示時給者] = ISNULL(TMP.[人件費表示時給者], [TMP_店舗別勤怠基本].[人件費表示時給者])
,[人件費表示日給者] = ISNULL(TMP.[人件費表示日給者], [TMP_店舗別勤怠基本].[人件費表示日給者])
,[人件費表示月給者] = ISNULL(TMP.[人件費表示月給者], [TMP_店舗別勤怠基本].[人件費表示月給者])
,[交通費上限] = ISNULL(TMP.[交通費上限], [TMP_店舗別勤怠基本].[交通費上限])
,[開始時間] = ISNULL(TMP.[開始時間], [TMP_店舗別勤怠基本].[開始時間])
,[終了時間] = ISNULL(TMP.[終了時間], [TMP_店舗別勤怠基本].[終了時間])
,[申請開始区分] = ISNULL(TMP.[申請開始区分], [TMP_店舗別勤怠基本].[申請開始区分])
,[申請期間区分] = ISNULL(TMP.[申請期間区分], [TMP_店舗別勤怠基本].[申請期間区分])
,[週初曜日] = ISNULL(TMP.[週初曜日], [TMP_店舗別勤怠基本].[週初曜日])
,[ｼﾌﾄ申請締] = ISNULL(TMP.[ｼﾌﾄ申請締], [TMP_店舗別勤怠基本].[ｼﾌﾄ申請締])
,[ｼﾌﾄ申請締区分] = ISNULL(TMP.[ｼﾌﾄ申請締区分], [TMP_店舗別勤怠基本].[ｼﾌﾄ申請締区分])
,[更新日付] = TMP.[作成日時]
 FROM
(SELECT
 対象店舗.[企業CD]
,対象店舗.[店舗CD]
,対象店舗.[業態CD]
,CASE WHEN 業態単位_勤怠基本.[日付切替設定ﾌﾗｸﾞ] = 1 THEN 業態単位_勤怠基本.[日付切替時刻] ELSE NULL END AS 日付切替時刻
,CASE WHEN 業態単位_勤怠基本.[日付切替設定ﾌﾗｸﾞ] = 1 THEN 業態単位_勤怠基本.[日付切替区分] ELSE NULL END AS 日付切替区分
,CASE WHEN 業態単位_勤怠基本.[勤怠ﾃﾞｰﾀ修正設定ﾌﾗｸﾞ] = 1 THEN 業態単位_勤怠基本.[WEB修正区分] ELSE NULL END AS WEB修正区分
,CASE WHEN 業態単位_勤怠基本.[勤怠ﾃﾞｰﾀ修正設定ﾌﾗｸﾞ] = 1 THEN 業態単位_勤怠基本.[勤怠修正区分] ELSE NULL END AS 勤怠修正区分
,CASE WHEN 業態単位_勤怠基本.[単価時間名称設定ﾌﾗｸﾞ] = 1 THEN 業態単位_勤怠基本.[単価時間帯1名称] ELSE NULL END AS 単価時間帯1名称
,CASE WHEN 業態単位_勤怠基本.[単価時間名称設定ﾌﾗｸﾞ] = 1 THEN 業態単位_勤怠基本.[単価時間帯2名称] ELSE NULL END AS 単価時間帯2名称
,CASE WHEN 業態単位_勤怠基本.[単価時間名称設定ﾌﾗｸﾞ] = 1 THEN 業態単位_勤怠基本.[単価時間帯3名称] ELSE NULL END AS 単価時間帯3名称
,CASE WHEN 業態単位_勤怠基本.[単価時間名称設定ﾌﾗｸﾞ] = 1 THEN 業態単位_勤怠基本.[単価時間帯4名称] ELSE NULL END AS 単価時間帯4名称
,CASE WHEN 業態単位_勤怠基本.[ｶｳﾝﾄ設定ﾌﾗｸﾞ] = 1 THEN 業態単位_勤怠基本.[ｶｳﾝﾄ1名称] ELSE NULL END AS ｶｳﾝﾄ1名称
,CASE WHEN 業態単位_勤怠基本.[ｶｳﾝﾄ設定ﾌﾗｸﾞ] = 1 THEN 業態単位_勤怠基本.[ｶｳﾝﾄ2名称] ELSE NULL END AS ｶｳﾝﾄ2名称
,CASE WHEN 業態単位_勤怠基本.[ｶｳﾝﾄ設定ﾌﾗｸﾞ] = 1 THEN 業態単位_勤怠基本.[ｶｳﾝﾄ3名称] ELSE NULL END AS ｶｳﾝﾄ3名称
,CASE WHEN 業態単位_勤怠基本.[ｶｳﾝﾄ設定ﾌﾗｸﾞ] = 1 THEN 業態単位_勤怠基本.[ｶｳﾝﾄ4名称] ELSE NULL END AS ｶｳﾝﾄ4名称
,CASE WHEN 業態単位_勤怠基本.[ｶｳﾝﾄ設定ﾌﾗｸﾞ] = 1 THEN 業態単位_勤怠基本.[ｶｳﾝﾄ5名称] ELSE NULL END AS ｶｳﾝﾄ5名称
,CASE WHEN 業態単位_勤怠基本.[ｶｳﾝﾄ設定ﾌﾗｸﾞ] = 1 THEN 業態単位_勤怠基本.[ｶｳﾝﾄ1単価] ELSE NULL END AS ｶｳﾝﾄ1単価
,CASE WHEN 業態単位_勤怠基本.[ｶｳﾝﾄ設定ﾌﾗｸﾞ] = 1 THEN 業態単位_勤怠基本.[ｶｳﾝﾄ2単価] ELSE NULL END AS ｶｳﾝﾄ2単価
,CASE WHEN 業態単位_勤怠基本.[ｶｳﾝﾄ設定ﾌﾗｸﾞ] = 1 THEN 業態単位_勤怠基本.[ｶｳﾝﾄ3単価] ELSE NULL END AS ｶｳﾝﾄ3単価
,CASE WHEN 業態単位_勤怠基本.[ｶｳﾝﾄ設定ﾌﾗｸﾞ] = 1 THEN 業態単位_勤怠基本.[ｶｳﾝﾄ4単価] ELSE NULL END AS ｶｳﾝﾄ4単価
,CASE WHEN 業態単位_勤怠基本.[ｶｳﾝﾄ設定ﾌﾗｸﾞ] = 1 THEN 業態単位_勤怠基本.[ｶｳﾝﾄ5単価] ELSE NULL END AS ｶｳﾝﾄ5単価
,CASE WHEN 業態単位_勤怠基本.[ｶｳﾝﾄ設定ﾌﾗｸﾞ] = 1 THEN 業態単位_勤怠基本.[ｶｳﾝﾄ1計上区分] ELSE NULL END AS ｶｳﾝﾄ1計上区分
,CASE WHEN 業態単位_勤怠基本.[ｶｳﾝﾄ設定ﾌﾗｸﾞ] = 1 THEN 業態単位_勤怠基本.[ｶｳﾝﾄ2計上区分] ELSE NULL END AS ｶｳﾝﾄ2計上区分
,CASE WHEN 業態単位_勤怠基本.[ｶｳﾝﾄ設定ﾌﾗｸﾞ] = 1 THEN 業態単位_勤怠基本.[ｶｳﾝﾄ3計上区分] ELSE NULL END AS ｶｳﾝﾄ3計上区分
,CASE WHEN 業態単位_勤怠基本.[ｶｳﾝﾄ設定ﾌﾗｸﾞ] = 1 THEN 業態単位_勤怠基本.[ｶｳﾝﾄ4計上区分] ELSE NULL END AS ｶｳﾝﾄ4計上区分
,CASE WHEN 業態単位_勤怠基本.[ｶｳﾝﾄ設定ﾌﾗｸﾞ] = 1 THEN 業態単位_勤怠基本.[ｶｳﾝﾄ5計上区分] ELSE NULL END AS ｶｳﾝﾄ5計上区分
,CASE WHEN 業態単位_勤怠基本.[人件費表示設定ﾌﾗｸﾞ] = 1 THEN 業態単位_勤怠基本.[人件費表示時給者] ELSE NULL END AS 人件費表示時給者
,CASE WHEN 業態単位_勤怠基本.[人件費表示設定ﾌﾗｸﾞ] = 1 THEN 業態単位_勤怠基本.[人件費表示日給者] ELSE NULL END AS 人件費表示日給者
,CASE WHEN 業態単位_勤怠基本.[人件費表示設定ﾌﾗｸﾞ] = 1 THEN 業態単位_勤怠基本.[人件費表示月給者] ELSE NULL END AS 人件費表示月給者
,CASE WHEN 業態単位_勤怠基本.[交通費設定ﾌﾗｸﾞ] = 1 THEN 業態単位_勤怠基本.[交通費上限] ELSE NULL END AS 交通費上限
,CASE WHEN 業態単位_勤怠基本.[休憩打刻支援設定ﾌﾗｸﾞ] = 1 THEN 業態単位_勤怠基本.[休憩打刻区分] ELSE NULL END AS 休憩打刻区分
,CASE WHEN 業態単位_勤怠基本.[休憩打刻支援設定ﾌﾗｸﾞ] = 1 THEN 業態単位_勤怠基本.[休憩ﾎﾞﾀﾝ表示区分] ELSE NULL END AS 休憩ﾎﾞﾀﾝ表示区分
,CASE WHEN 業態単位_勤怠基本.[休憩打刻支援設定ﾌﾗｸﾞ] = 1 THEN 業態単位_勤怠基本.[休憩設定時間1] ELSE NULL END AS 休憩設定時間1
,CASE WHEN 業態単位_勤怠基本.[休憩打刻支援設定ﾌﾗｸﾞ] = 1 THEN 業態単位_勤怠基本.[休憩設定時間2] ELSE NULL END AS 休憩設定時間2
,CASE WHEN 業態単位_シフト基本.[ｼﾌﾄ時間設定ﾌﾗｸﾞ] = 1 THEN 業態単位_シフト基本.[開始時間] ELSE NULL END AS 開始時間
,CASE WHEN 業態単位_シフト基本.[ｼﾌﾄ時間設定ﾌﾗｸﾞ] = 1 THEN 業態単位_シフト基本.[終了時間] ELSE NULL END AS 終了時間
,CASE WHEN 業態単位_シフト基本.[ｼﾌﾄ申請設定ﾌﾗｸﾞ] = 1 THEN 業態単位_シフト基本.[申請開始区分] ELSE NULL END AS 申請開始区分
,CASE WHEN 業態単位_シフト基本.[ｼﾌﾄ申請設定ﾌﾗｸﾞ] = 1 THEN 業態単位_シフト基本.[申請期間区分] ELSE NULL END AS 申請期間区分
,CASE WHEN 業態単位_シフト基本.[ｼﾌﾄ申請設定ﾌﾗｸﾞ] = 1 THEN 業態単位_シフト基本.[週初曜日] ELSE NULL END AS 週初曜日
,CASE WHEN 業態単位_シフト基本.[ｼﾌﾄ申請設定ﾌﾗｸﾞ] = 1 THEN 業態単位_シフト基本.[ｼﾌﾄ申請締] ELSE NULL END AS ｼﾌﾄ申請締
,CASE WHEN 業態単位_シフト基本.[ｼﾌﾄ申請設定ﾌﾗｸﾞ] = 1 THEN 業態単位_シフト基本.[ｼﾌﾄ申請締区分] ELSE NULL END AS ｼﾌﾄ申請締区分
,対象店舗.[作成日時]
 FROM [WM_勤怠基本_対象店舗] AS 対象店舗 WITH(NOLOCK)
 LEFT JOIN [M_勤怠基本_業態店舗] AS 業態単位_勤怠基本 WITH(NOLOCK)
 ON 業態単位_勤怠基本.[企業CD] = 対象店舗.[企業CD]
 AND 業態単位_勤怠基本.[業態CD] = 対象店舗.[業態CD]
 AND 業態単位_勤怠基本.[店舗CD] = 0
 LEFT JOIN [M_ｼﾌﾄ基本_業態店舗] AS 業態単位_シフト基本 WITH(NOLOCK)
 ON 業態単位_シフト基本.[企業CD] = 対象店舗.[企業CD]
 AND 業態単位_シフト基本.[業態CD] = 対象店舗.[業態CD]
 AND 業態単位_シフト基本.[店舗CD] = 0
 WHERE 対象店舗.[作成日時] = :createDate
 AND 対象店舗.[AspitID] = :aspitId
 AND (業態単位_勤怠基本.[業態CD] > 0 OR 業態単位_シフト基本.[業態CD] > 0)
) AS TMP
 WHERE [TMP_店舗別勤怠基本].[企業CD] = TMP.[企業CD]
   AND [TMP_店舗別勤怠基本].[店舗CD] = TMP.[店舗CD]
SQL;
        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindStrValue('createDate', $createDate);
        $stmt->bindStrValue('aspitId', $this->getAspitID());
        //UPDATE発行
        $stmt->executeSql();
    }

    /**
     * ＦＣ設定での[TMP_店舗別勤怠基本]へレコード更新処理。
     *
     * @param string $createDate ワーク作成日時
     * @throws AspitDatabaseException DBエラー発生時
     */
    private function updateTmpKintaiMaster_ForFC(string $createDate)
    {
        //SQL生成（ＦＣ設定で[TMP_店舗別勤怠基本]を更新）
        /** @noinspection MssqlBuiltin */
        $sql = <<< SQL
UPDATE [TMP_店舗別勤怠基本] SET
 [設定単位情報] = [設定単位情報] + '+ＦＣ' + CONVERT(VARCHAR, TMP.[FC企業CD])
,[FC企業CD] = TMP.[FC企業CD]
,[締日] = ISNULL(TMP.[締日], [TMP_店舗別勤怠基本].[締日])
,[月度ﾌﾗｸﾞ] = ISNULL(TMP.[月度ﾌﾗｸﾞ], [TMP_店舗別勤怠基本].[月度ﾌﾗｸﾞ])
,[締日PA] = ISNULL(TMP.[締日PA], [TMP_店舗別勤怠基本].[締日PA])
,[月度ﾌﾗｸﾞPA] = ISNULL(TMP.[月度ﾌﾗｸﾞPA], [TMP_店舗別勤怠基本].[月度ﾌﾗｸﾞPA])
,[日付切替時刻] = ISNULL(TMP.[日付切替時刻], [TMP_店舗別勤怠基本].[日付切替時刻])
,[日付切替区分] = ISNULL(TMP.[日付切替区分], [TMP_店舗別勤怠基本].[日付切替区分])
,[単価時間帯1名称] = ISNULL(TMP.[単価時間帯1名称], [TMP_店舗別勤怠基本].[単価時間帯1名称])
,[単価時間帯2名称] = ISNULL(TMP.[単価時間帯2名称], [TMP_店舗別勤怠基本].[単価時間帯2名称])
,[単価時間帯3名称] = ISNULL(TMP.[単価時間帯3名称], [TMP_店舗別勤怠基本].[単価時間帯3名称])
,[単価時間帯4名称] = ISNULL(TMP.[単価時間帯4名称], [TMP_店舗別勤怠基本].[単価時間帯4名称])
,[金額計算端数] = ISNULL(TMP.[金額計算端数], [TMP_店舗別勤怠基本].[金額計算端数])
,[出勤時間まるめ分] = ISNULL(TMP.[出勤時間], [TMP_店舗別勤怠基本].[出勤時間まるめ分])
,[休憩時間まるめ分] = ISNULL(TMP.[休憩時間], [TMP_店舗別勤怠基本].[休憩時間まるめ分])
,[WEB修正区分] = ISNULL(TMP.[WEB修正区分], [TMP_店舗別勤怠基本].[WEB修正区分])
,[勤怠確認区分] = ISNULL(TMP.[勤怠確認区分], [TMP_店舗別勤怠基本].[勤怠確認区分])
,[退勤時間設定区分] = ISNULL(TMP.[退勤時間設定区分], [TMP_店舗別勤怠基本].[退勤時間設定区分])
,[人件費まるめ区分] = ISNULL(TMP.[人件費まるめ区分], [TMP_店舗別勤怠基本].[人件費まるめ区分])
,[人件費適用区分] = ISNULL(TMP.[人件費適用区分], [TMP_店舗別勤怠基本].[人件費適用区分])
,[ｼﾌﾄ反映ﾌﾗｸﾞ] = ISNULL(TMP.[ｼﾌﾄ反映ﾌﾗｸﾞ], [TMP_店舗別勤怠基本].[ｼﾌﾄ反映ﾌﾗｸﾞ])
,[ｶｳﾝﾄ1名称] = ISNULL(TMP.[ｶｳﾝﾄ1名称], [TMP_店舗別勤怠基本].[ｶｳﾝﾄ1名称])
,[ｶｳﾝﾄ2名称] = ISNULL(TMP.[ｶｳﾝﾄ2名称], [TMP_店舗別勤怠基本].[ｶｳﾝﾄ2名称])
,[ｶｳﾝﾄ3名称] = ISNULL(TMP.[ｶｳﾝﾄ3名称], [TMP_店舗別勤怠基本].[ｶｳﾝﾄ3名称])
,[ｶｳﾝﾄ4名称] = ISNULL(TMP.[ｶｳﾝﾄ4名称], [TMP_店舗別勤怠基本].[ｶｳﾝﾄ4名称])
,[ｶｳﾝﾄ5名称] = ISNULL(TMP.[ｶｳﾝﾄ5名称], [TMP_店舗別勤怠基本].[ｶｳﾝﾄ5名称])
,[ｶｳﾝﾄ1単価] = ISNULL(TMP.[ｶｳﾝﾄ1単価], [TMP_店舗別勤怠基本].[ｶｳﾝﾄ1単価])
,[ｶｳﾝﾄ2単価] = ISNULL(TMP.[ｶｳﾝﾄ2単価], [TMP_店舗別勤怠基本].[ｶｳﾝﾄ2単価])
,[ｶｳﾝﾄ3単価] = ISNULL(TMP.[ｶｳﾝﾄ3単価], [TMP_店舗別勤怠基本].[ｶｳﾝﾄ3単価])
,[ｶｳﾝﾄ4単価] = ISNULL(TMP.[ｶｳﾝﾄ4単価], [TMP_店舗別勤怠基本].[ｶｳﾝﾄ4単価])
,[ｶｳﾝﾄ5単価] = ISNULL(TMP.[ｶｳﾝﾄ5単価], [TMP_店舗別勤怠基本].[ｶｳﾝﾄ5単価])
,[ｶｳﾝﾄ1計上区分] = ISNULL(TMP.[ｶｳﾝﾄ1計上区分], [TMP_店舗別勤怠基本].[ｶｳﾝﾄ1計上区分])
,[ｶｳﾝﾄ2計上区分] = ISNULL(TMP.[ｶｳﾝﾄ2計上区分], [TMP_店舗別勤怠基本].[ｶｳﾝﾄ2計上区分])
,[ｶｳﾝﾄ3計上区分] = ISNULL(TMP.[ｶｳﾝﾄ3計上区分], [TMP_店舗別勤怠基本].[ｶｳﾝﾄ3計上区分])
,[ｶｳﾝﾄ4計上区分] = ISNULL(TMP.[ｶｳﾝﾄ4計上区分], [TMP_店舗別勤怠基本].[ｶｳﾝﾄ4計上区分])
,[ｶｳﾝﾄ5計上区分] = ISNULL(TMP.[ｶｳﾝﾄ5計上区分], [TMP_店舗別勤怠基本].[ｶｳﾝﾄ5計上区分])
,[本部承認区分] = ISNULL(TMP.[本部承認区分], [TMP_店舗別勤怠基本].[本部承認区分])
,[新旧勤怠管理区分] = ISNULL(TMP.[新旧勤怠管理区分], [TMP_店舗別勤怠基本].[新旧勤怠管理区分])
,[休憩打刻区分] = ISNULL(TMP.[休憩打刻区分], [TMP_店舗別勤怠基本].[休憩打刻区分])
,[休憩ﾎﾞﾀﾝ表示区分] = ISNULL(TMP.[休憩ﾎﾞﾀﾝ表示区分], [TMP_店舗別勤怠基本].[休憩ﾎﾞﾀﾝ表示区分])
,[休憩設定時間1] = ISNULL(TMP.[休憩設定時間1], [TMP_店舗別勤怠基本].[休憩設定時間1])
,[休憩設定時間2] = ISNULL(TMP.[休憩設定時間2], [TMP_店舗別勤怠基本].[休憩設定時間2])
,[静紋最大登録数] = ISNULL(TMP.[静紋最大登録数], [TMP_店舗別勤怠基本].[静紋最大登録数])
,[休憩時間まるめ区分] = ISNULL(TMP.[休憩時間まるめ区分], [TMP_店舗別勤怠基本].[休憩時間まるめ区分])
,[人件費表示時給者] = ISNULL(TMP.[人件費表示時給者], [TMP_店舗別勤怠基本].[人件費表示時給者])
,[人件費表示日給者] = ISNULL(TMP.[人件費表示日給者], [TMP_店舗別勤怠基本].[人件費表示日給者])
,[人件費表示月給者] = ISNULL(TMP.[人件費表示月給者], [TMP_店舗別勤怠基本].[人件費表示月給者])
,[月給計上] = ISNULL(TMP.[月給計上], [TMP_店舗別勤怠基本].[月給計上])
,[交通費計上] = ISNULL(TMP.[交通費計上], [TMP_店舗別勤怠基本].[交通費計上])
,[退勤時間まるめ分] = ISNULL(TMP.[退勤時間], [TMP_店舗別勤怠基本].[退勤時間まるめ分])
,[研修完了時処理区分] = ISNULL(TMP.[研修完了時処理区分], [TMP_店舗別勤怠基本].[研修完了時処理区分])
,[社員研修期間区分] = ISNULL(TMP.[社員研修期間区分], [TMP_店舗別勤怠基本].[社員研修期間区分])
,[社員研修在籍期間月日区分] = ISNULL(TMP.[社員研修在籍期間月日区分], [TMP_店舗別勤怠基本].[社員研修在籍期間月日区分])
,[社員研修期間] = ISNULL(TMP.[社員研修期間], [TMP_店舗別勤怠基本].[社員研修期間])
,[ﾊﾟｰﾄ研修期間区分] = ISNULL(TMP.[ﾊﾟｰﾄ研修期間区分], [TMP_店舗別勤怠基本].[ﾊﾟｰﾄ研修期間区分])
,[ﾊﾟｰﾄ研修在籍期間月日区分] = ISNULL(TMP.[ﾊﾟｰﾄ研修在籍期間月日区分], [TMP_店舗別勤怠基本].[ﾊﾟｰﾄ研修在籍期間月日区分])
,[ﾊﾟｰﾄ研修期間] = ISNULL(TMP.[ﾊﾟｰﾄ研修期間], [TMP_店舗別勤怠基本].[ﾊﾟｰﾄ研修期間])
,[ｱﾙﾊﾞｲﾄ研修期間区分] = ISNULL(TMP.[ｱﾙﾊﾞｲﾄ研修期間区分], [TMP_店舗別勤怠基本].[ｱﾙﾊﾞｲﾄ研修期間区分])
,[ｱﾙﾊﾞｲﾄ研修在籍期間月日区分] = ISNULL(TMP.[ｱﾙﾊﾞｲﾄ研修在籍期間月日区分], [TMP_店舗別勤怠基本].[ｱﾙﾊﾞｲﾄ研修在籍期間月日区分])
,[ｱﾙﾊﾞｲﾄ研修期間] = ISNULL(TMP.[ｱﾙﾊﾞｲﾄ研修期間], [TMP_店舗別勤怠基本].[ｱﾙﾊﾞｲﾄ研修期間])
,[人件費累計開始日] = ISNULL(TMP.[人件費累計開始日], [TMP_店舗別勤怠基本].[人件費累計開始日])
,[人件費累計開始日PA] = ISNULL(TMP.[人件費累計開始日PA], [TMP_店舗別勤怠基本].[人件費累計開始日PA])
,[交通費加算区分] = ISNULL(TMP.[交通費加算区分], [TMP_店舗別勤怠基本].[交通費加算区分])
,[交通費支払元] = ISNULL(TMP.[交通費支払元], [TMP_店舗別勤怠基本].[交通費支払元])
,[部署管理単位] = ISNULL(TMP.[部署管理単位], [TMP_店舗別勤怠基本].[部署管理単位])
,[時間表示方法] = ISNULL(TMP.[時間表示方法], [TMP_店舗別勤怠基本].[時間表示方法])
,[勤怠修正区分] = ISNULL(TMP.[勤怠実績修正区分], [TMP_店舗別勤怠基本].[勤怠修正区分])
,[勤怠応援区分] = ISNULL(TMP.[勤怠実績応援区分], [TMP_店舗別勤怠基本].[勤怠応援区分])
,[勤怠応援区分PA] = ISNULL(TMP.[勤怠実績応援区分PA], [TMP_店舗別勤怠基本].[勤怠応援区分PA])
,[入社前猶予期間] = ISNULL(TMP.[入社前猶予期間], [TMP_店舗別勤怠基本].[入社前猶予期間])
,[退社後猶予期間] = ISNULL(TMP.[退社後猶予期間], [TMP_店舗別勤怠基本].[退社後猶予期間])
,[勤怠確認ｴﾗｰﾌﾗｸﾞ] = ISNULL(TMP.[勤怠確認ｴﾗｰﾌﾗｸﾞ], [TMP_店舗別勤怠基本].[勤怠確認ｴﾗｰﾌﾗｸﾞ])
,[応援時間まるめ適用区分] = ISNULL(TMP.[応援時間まるめ適用区分], [TMP_店舗別勤怠基本].[応援時間まるめ適用区分])
,[有休管理設定ﾌﾗｸﾞ] = ISNULL(TMP.[有休管理設定ﾌﾗｸﾞ], [TMP_店舗別勤怠基本].[有休管理設定ﾌﾗｸﾞ])
,[単価時間帯使用数] = ISNULL(TMP.[単価時間帯使用数], [TMP_店舗別勤怠基本].[単価時間帯使用数])
,[カウント使用数] = ISNULL(TMP.[カウント使用数], [TMP_店舗別勤怠基本].[カウント使用数])
,[警告使用ﾌﾗｸﾞ] = ISNULL(TMP.[勤怠実績警告使用ﾌﾗｸﾞ], [TMP_店舗別勤怠基本].[警告使用ﾌﾗｸﾞ])
,[再計算区分] = ISNULL(TMP.[再計算区分], [TMP_店舗別勤怠基本].[再計算区分])
,[再計算時刻] = ISNULL(TMP.[再計算時刻], [TMP_店舗別勤怠基本].[再計算時刻])
,[遅刻早退計算区分] = ISNULL(TMP.[遅刻早退計算区分], [TMP_店舗別勤怠基本].[遅刻早退計算区分])
,[遅刻早退計算区分P] = ISNULL(TMP.[遅刻早退計算区分P], [TMP_店舗別勤怠基本].[遅刻早退計算区分P])
,[遅刻早退計算区分A] = ISNULL(TMP.[遅刻早退計算区分A], [TMP_店舗別勤怠基本].[遅刻早退計算区分A])
,[個人情報入力区分] = ISNULL(TMP.[個人情報入力区分], [TMP_店舗別勤怠基本].[個人情報入力区分])
,[法定内残業区分] = ISNULL(TMP.[法定内残業区分], [TMP_店舗別勤怠基本].[法定内残業区分])
,[単価まるめ区分] = ISNULL(TMP.[単価まるめ区分], [TMP_店舗別勤怠基本].[単価まるめ区分])
,[時間外休出深夜計算順] = ISNULL(TMP.[時間外休出深夜計算順], [TMP_店舗別勤怠基本].[時間外休出深夜計算順])
,[曜日計算順] = ISNULL(TMP.[曜日計算順], [TMP_店舗別勤怠基本].[曜日計算順])
,[応援計算順] = ISNULL(TMP.[応援計算順], [TMP_店舗別勤怠基本].[応援計算順])
,[月給変動単価算出区分] = ISNULL(TMP.[月給変動単価算出区分], [TMP_店舗別勤怠基本].[月給変動単価算出区分])
,[時間外区分] = ISNULL(TMP.[時間外区分], [TMP_店舗別勤怠基本].[時間外区分])
,[週40時間超過ﾌﾗｸﾞ] = ISNULL(TMP.[週40時間超過ﾌﾗｸﾞ], [TMP_店舗別勤怠基本].[週40時間超過ﾌﾗｸﾞ])
,[休出加算ありﾌﾗｸﾞ] = ISNULL(TMP.[休出加算ありﾌﾗｸﾞ], [TMP_店舗別勤怠基本].[休出加算ありﾌﾗｸﾞ])
,[深夜時間ﾌﾗｸﾞ] = ISNULL(TMP.[深夜時間ﾌﾗｸﾞ], [TMP_店舗別勤怠基本].[深夜時間ﾌﾗｸﾞ])
,[休日出勤ﾌﾗｸﾞ] = ISNULL(TMP.[休日出勤ﾌﾗｸﾞ], [TMP_店舗別勤怠基本].[休日出勤ﾌﾗｸﾞ])
,[欠勤適用ﾌﾗｸﾞ] = ISNULL(TMP.[欠勤適用ﾌﾗｸﾞ], [TMP_店舗別勤怠基本].[欠勤適用ﾌﾗｸﾞ])
,[休暇適用ﾌﾗｸﾞ] = ISNULL(TMP.[休暇適用ﾌﾗｸﾞ], [TMP_店舗別勤怠基本].[休暇適用ﾌﾗｸﾞ])
,[調整人件費使用数] = ISNULL(TMP.[調整人件費使用数], [TMP_店舗別勤怠基本].[調整人件費使用数])
,[調整人件費1名称] = ISNULL(TMP.[調整人件費1名称], [TMP_店舗別勤怠基本].[調整人件費1名称])
,[調整人件費2名称] = ISNULL(TMP.[調整人件費2名称], [TMP_店舗別勤怠基本].[調整人件費2名称])
,[調整人件費3名称] = ISNULL(TMP.[調整人件費3名称], [TMP_店舗別勤怠基本].[調整人件費3名称])
,[交通費上限] = ISNULL(TMP.[企業交通費上限], [TMP_店舗別勤怠基本].[交通費上限])
,[手当1名称] = ISNULL(TMP.[手当1名称], [TMP_店舗別勤怠基本].[手当1名称])
,[手当2名称] = ISNULL(TMP.[手当2名称], [TMP_店舗別勤怠基本].[手当2名称])
,[手当3名称] = ISNULL(TMP.[手当3名称], [TMP_店舗別勤怠基本].[手当3名称])
,[手当4名称] = ISNULL(TMP.[手当4名称], [TMP_店舗別勤怠基本].[手当4名称])
,[手当5名称] = ISNULL(TMP.[手当5名称], [TMP_店舗別勤怠基本].[手当5名称])
,[控除1名称] = ISNULL(TMP.[控除1名称], [TMP_店舗別勤怠基本].[控除1名称])
,[控除2名称] = ISNULL(TMP.[控除2名称], [TMP_店舗別勤怠基本].[控除2名称])
,[控除3名称] = ISNULL(TMP.[控除3名称], [TMP_店舗別勤怠基本].[控除3名称])
,[控除4名称] = ISNULL(TMP.[控除4名称], [TMP_店舗別勤怠基本].[控除4名称])
,[控除5名称] = ISNULL(TMP.[控除5名称], [TMP_店舗別勤怠基本].[控除5名称])
,[ﾏｲｶｰ交通費単価切替日] = ISNULL(TMP.[ﾏｲｶｰ交通費単価切替日], [TMP_店舗別勤怠基本].[ﾏｲｶｰ交通費単価切替日])
,[ﾘｯﾀｰ旧単価] = ISNULL(TMP.[ﾘｯﾀｰ旧単価], [TMP_店舗別勤怠基本].[ﾘｯﾀｰ旧単価])
,[ﾘｯﾀｰ新単価] = ISNULL(TMP.[ﾘｯﾀｰ新単価], [TMP_店舗別勤怠基本].[ﾘｯﾀｰ新単価])
,[走行距離] = ISNULL(TMP.[走行距離], [TMP_店舗別勤怠基本].[走行距離])
,[研修終了通知ﾌﾗｸﾞ] = ISNULL(TMP.[研修終了通知ﾌﾗｸﾞ], [TMP_店舗別勤怠基本].[研修終了通知ﾌﾗｸﾞ])
,[打刻まるめ区分] = ISNULL(TMP.[打刻まるめ区分], [TMP_店舗別勤怠基本].[打刻まるめ区分])
,[出力時間区分] = ISNULL(TMP.[出力時間区分], [TMP_店舗別勤怠基本].[出力時間区分])
,[分析時間単位] = ISNULL(TMP.[分析時間単位], [TMP_店舗別勤怠基本].[分析時間単位])
,[開始時間] = ISNULL(TMP.[開始時間], [TMP_店舗別勤怠基本].[開始時間])
,[終了時間] = ISNULL(TMP.[終了時間], [TMP_店舗別勤怠基本].[終了時間])
,[単価1時間] = ISNULL(TMP.[単価1時間], [TMP_店舗別勤怠基本].[単価1時間])
,[単価2時間] = ISNULL(TMP.[単価2時間], [TMP_店舗別勤怠基本].[単価2時間])
,[単価3時間] = ISNULL(TMP.[単価3時間], [TMP_店舗別勤怠基本].[単価3時間])
,[単価4時間] = ISNULL(TMP.[単価4時間], [TMP_店舗別勤怠基本].[単価4時間])
,[必要人数区分] = ISNULL(TMP.[必要人数区分], [TMP_店舗別勤怠基本].[必要人数区分])
,[申請開始区分] = ISNULL(TMP.[申請開始区分], [TMP_店舗別勤怠基本].[申請開始区分])
,[申請期間区分] = ISNULL(TMP.[申請期間区分], [TMP_店舗別勤怠基本].[申請期間区分])
,[週初曜日] = ISNULL(TMP.[週初曜日], [TMP_店舗別勤怠基本].[週初曜日])
,[ｺﾒﾝﾄ入力方法] = ISNULL(TMP.[ｺﾒﾝﾄ入力方法], [TMP_店舗別勤怠基本].[ｺﾒﾝﾄ入力方法])
,[ﾒｰﾙﾊﾟｽﾜｰﾄﾞ] = ISNULL(TMP.[ﾒｰﾙﾊﾟｽﾜｰﾄﾞ], [TMP_店舗別勤怠基本].[ﾒｰﾙﾊﾟｽﾜｰﾄﾞ])
,[ｼﾌﾄ申請締] = ISNULL(TMP.[ｼﾌﾄ申請締], [TMP_店舗別勤怠基本].[ｼﾌﾄ申請締])
,[ｼﾌﾄ申請締区分] = ISNULL(TMP.[ｼﾌﾄ申請締区分], [TMP_店舗別勤怠基本].[ｼﾌﾄ申請締区分])
,[勤怠シフトアプリ使用フラグ] = ISNULL(TMP.[勤怠シフトアプリ使用フラグ], [TMP_店舗別勤怠基本].[勤怠シフトアプリ使用フラグ])
,[概算給与表示フラグ] = ISNULL(TMP.[概算給与表示フラグ], [TMP_店舗別勤怠基本].[概算給与表示フラグ])
,[勤怠申請使用フラグ] = ISNULL(TMP.[勤怠申請使用フラグ], [TMP_店舗別勤怠基本].[勤怠申請使用フラグ])
,[シフト申請使用フラグ] = ISNULL(TMP.[シフト申請使用フラグ], [TMP_店舗別勤怠基本].[シフト申請使用フラグ])
,[休暇申請使用フラグ] = ISNULL(TMP.[休暇申請使用フラグ], [TMP_店舗別勤怠基本].[休暇申請使用フラグ])
,[有休取得目標警告月数] = ISNULL(TMP.[有休取得目標警告月数], [TMP_店舗別勤怠基本].[有休取得目標警告月数])
,[更新日付] = TMP.[作成日時]
 FROM
(SELECT
 対象店舗.[企業CD]
,対象店舗.[店舗CD]
,対象店舗.[FC企業CD]
,ＦＣ単位_勤怠基本.[締日]
,ＦＣ単位_勤怠基本.[月度ﾌﾗｸﾞ]
,ＦＣ単位_勤怠基本.[締日PA]
,ＦＣ単位_勤怠基本.[月度ﾌﾗｸﾞPA]
,ＦＣ単位_勤怠基本.[日付切替時刻]
,ＦＣ単位_勤怠基本.[日付切替区分]
,ＦＣ単位_勤怠基本.[単価時間帯1名称]
,ＦＣ単位_勤怠基本.[単価時間帯2名称]
,ＦＣ単位_勤怠基本.[単価時間帯3名称]
,ＦＣ単位_勤怠基本.[単価時間帯4名称]
,ＦＣ単位_勤怠基本.[金額計算端数]
,ＦＣ単位_勤怠基本.[出勤時間]
,ＦＣ単位_勤怠基本.[休憩時間]
,ＦＣ単位_勤怠基本.[WEB修正区分]
,ＦＣ単位_企業修正.[勤怠確認区分]
,ＦＣ単位_勤怠基本.[退勤時間設定区分]
,ＦＣ単位_勤怠基本.[人件費まるめ区分]
,ＦＣ単位_勤怠基本.[人件費適用区分]
,ＦＣ単位_勤怠基本.[ｼﾌﾄ反映ﾌﾗｸﾞ]
,ＦＣ単位_勤怠基本.[ｶｳﾝﾄ1名称]
,ＦＣ単位_勤怠基本.[ｶｳﾝﾄ2名称]
,ＦＣ単位_勤怠基本.[ｶｳﾝﾄ3名称]
,ＦＣ単位_勤怠基本.[ｶｳﾝﾄ4名称]
,ＦＣ単位_勤怠基本.[ｶｳﾝﾄ5名称]
,ＦＣ単位_勤怠基本.[ｶｳﾝﾄ1単価]
,ＦＣ単位_勤怠基本.[ｶｳﾝﾄ2単価]
,ＦＣ単位_勤怠基本.[ｶｳﾝﾄ3単価]
,ＦＣ単位_勤怠基本.[ｶｳﾝﾄ4単価]
,ＦＣ単位_勤怠基本.[ｶｳﾝﾄ5単価]
,ＦＣ単位_勤怠基本.[ｶｳﾝﾄ1計上区分]
,ＦＣ単位_勤怠基本.[ｶｳﾝﾄ2計上区分]
,ＦＣ単位_勤怠基本.[ｶｳﾝﾄ3計上区分]
,ＦＣ単位_勤怠基本.[ｶｳﾝﾄ4計上区分]
,ＦＣ単位_勤怠基本.[ｶｳﾝﾄ5計上区分]
,ＦＣ単位_勤怠基本.[本部承認区分]
,ＦＣ単位_勤怠基本.[新旧勤怠管理区分]
,ＦＣ単位_勤怠基本.[休憩打刻区分]
,ＦＣ単位_勤怠基本.[休憩ﾎﾞﾀﾝ表示区分]
,ＦＣ単位_勤怠基本.[休憩設定時間1]
,ＦＣ単位_勤怠基本.[休憩設定時間2]
,ＦＣ単位_勤怠基本.[静紋最大登録数]
,ＦＣ単位_勤怠基本.[休憩時間まるめ区分]
,ＦＣ単位_勤怠基本.[人件費表示時給者]
,ＦＣ単位_勤怠基本.[人件費表示日給者]
,ＦＣ単位_勤怠基本.[人件費表示月給者]
,ＦＣ単位_勤怠基本.[月給計上]
,ＦＣ単位_勤怠基本.[交通費計上]
,ＦＣ単位_勤怠基本.[退勤時間]
,ＦＣ単位_勤怠基本.[研修完了時処理区分]
,ＦＣ単位_勤怠基本.[社員研修期間区分]
,ＦＣ単位_勤怠基本.[社員研修在籍期間月日区分]
,ＦＣ単位_勤怠基本.[社員研修期間]
,ＦＣ単位_勤怠基本.[ﾊﾟｰﾄ研修期間区分]
,ＦＣ単位_勤怠基本.[ﾊﾟｰﾄ研修在籍期間月日区分]
,ＦＣ単位_勤怠基本.[ﾊﾟｰﾄ研修期間]
,ＦＣ単位_勤怠基本.[ｱﾙﾊﾞｲﾄ研修期間区分]
,ＦＣ単位_勤怠基本.[ｱﾙﾊﾞｲﾄ研修在籍期間月日区分]
,ＦＣ単位_勤怠基本.[ｱﾙﾊﾞｲﾄ研修期間]
,ＦＣ単位_勤怠基本.[人件費累計開始日]
,ＦＣ単位_勤怠基本.[人件費累計開始日PA]
,ＦＣ単位_勤怠基本.[交通費加算区分]
,ＦＣ単位_勤怠基本.[交通費支払元]
,ＦＣ単位_勤怠基本.[部署管理単位]
,ＦＣ単位_勤怠基本.[時間表示方法]
,ＦＣ単位_勤怠基本.[勤怠実績修正区分] AS 勤怠実績修正区分
,ＦＣ単位_勤怠基本.[勤怠実績応援区分] AS 勤怠実績応援区分
,ＦＣ単位_勤怠基本.[勤怠実績応援区分PA]
,ＦＣ単位_勤怠基本.[入社前猶予期間]
,ＦＣ単位_勤怠基本.[退社後猶予期間]
,ＦＣ単位_勤怠基本.[勤怠確認ｴﾗｰﾌﾗｸﾞ]
,ＦＣ単位_勤怠基本.[応援時間まるめ適用区分]
,ＦＣ単位_勤怠基本.[有休管理設定ﾌﾗｸﾞ]
,ＦＣ単位_勤怠基本.[単価時間帯使用数]
,ＦＣ単位_勤怠基本.[カウント使用数]
,ＦＣ単位_勤怠基本.[勤怠実績警告使用ﾌﾗｸﾞ]
,ＦＣ単位_勤怠基本.[再計算区分]
,ＦＣ単位_勤怠基本.[再計算時刻]
,ＦＣ単位_勤怠基本.[遅刻早退計算区分]
,ＦＣ単位_勤怠基本.[遅刻早退計算区分P]
,ＦＣ単位_勤怠基本.[遅刻早退計算区分A]
,ＦＣ単位_勤怠基本.[個人情報入力区分]
,ＦＣ単位_勤怠基本.[法定内残業区分]
,ＦＣ単位_勤怠基本.[単価まるめ区分]
,ＦＣ単位_勤怠基本.[時間外休出深夜計算順]
,ＦＣ単位_勤怠基本.[曜日計算順]
,ＦＣ単位_勤怠基本.[応援計算順]
,ＦＣ単位_勤怠基本.[月給変動単価算出区分]
,ＦＣ単位_勤怠基本.[時間外区分]
,ＦＣ単位_勤怠基本.[週40時間超過ﾌﾗｸﾞ]
,ＦＣ単位_勤怠基本.[休出加算ありﾌﾗｸﾞ]
,ＦＣ単位_勤怠基本.[深夜時間ﾌﾗｸﾞ]
,ＦＣ単位_勤怠基本.[休日出勤ﾌﾗｸﾞ]
,ＦＣ単位_勤怠基本.[欠勤適用ﾌﾗｸﾞ]
,ＦＣ単位_勤怠基本.[休暇適用ﾌﾗｸﾞ]
,ＦＣ単位_勤怠基本.[調整人件費使用数]
,ＦＣ単位_勤怠基本.[調整人件費1名称]
,ＦＣ単位_勤怠基本.[調整人件費2名称]
,ＦＣ単位_勤怠基本.[調整人件費3名称]
,ＦＣ単位_勤怠基本.[企業交通費上限]
,ＦＣ単位_勤怠基本.[手当1名称]
,ＦＣ単位_勤怠基本.[手当2名称]
,ＦＣ単位_勤怠基本.[手当3名称]
,ＦＣ単位_勤怠基本.[手当4名称]
,ＦＣ単位_勤怠基本.[手当5名称]
,ＦＣ単位_勤怠基本.[控除1名称]
,ＦＣ単位_勤怠基本.[控除2名称]
,ＦＣ単位_勤怠基本.[控除3名称]
,ＦＣ単位_勤怠基本.[控除4名称]
,ＦＣ単位_勤怠基本.[控除5名称]
,ＦＣ単位_勤怠基本.[ﾏｲｶｰ交通費単価切替日]
,ＦＣ単位_勤怠基本.[ﾘｯﾀｰ旧単価]
,ＦＣ単位_勤怠基本.[ﾘｯﾀｰ新単価]
,ＦＣ単位_勤怠基本.[走行距離]
,ＦＣ単位_勤怠基本.[研修終了通知ﾌﾗｸﾞ]
,ＦＣ単位_勤怠基本.[打刻まるめ区分]
,ＦＣ単位_シフト基本.[出力時間区分]
,ＦＣ単位_シフト基本.[分析時間単位]
,ＦＣ単位_シフト基本.[開始時間]
,ＦＣ単位_シフト基本.[終了時間]
,ＦＣ単位_シフト基本.[単価1時間]
,ＦＣ単位_シフト基本.[単価2時間]
,ＦＣ単位_シフト基本.[単価3時間]
,ＦＣ単位_シフト基本.[単価4時間]
,ＦＣ単位_シフト基本.[必要人数区分]
,ＦＣ単位_シフト基本.[申請開始区分]
,ＦＣ単位_シフト基本.[申請期間区分]
,ＦＣ単位_シフト基本.[週初曜日]
,ＦＣ単位_シフト基本.[ｺﾒﾝﾄ入力方法]
,ＦＣ単位_シフト基本.[ﾒｰﾙﾊﾟｽﾜｰﾄﾞ]
,ＦＣ単位_シフトコン.[ｼﾌﾄ申請締]
,ＦＣ単位_シフトコン.[ｼﾌﾄ申請締区分]
,ＦＣ単位_勤怠基本.[勤怠シフトアプリ使用フラグ]
,ＦＣ単位_勤怠基本.[概算給与表示フラグ]
,ＦＣ単位_勤怠基本.[勤怠申請使用フラグ]
,ＦＣ単位_勤怠基本.[シフト申請使用フラグ]
,ＦＣ単位_勤怠基本.[休暇申請使用フラグ]
,ＦＣ単位_勤怠基本.[有休取得目標警告月数]
,対象店舗.[作成日時]
 FROM [WM_勤怠基本_対象店舗] AS 対象店舗 WITH(NOLOCK)
 LEFT JOIN [M_勤怠基本] AS ＦＣ単位_勤怠基本 WITH(NOLOCK)
 ON ＦＣ単位_勤怠基本.[企業CD] = 対象店舗.[FC企業CD]
 AND ＦＣ単位_勤怠基本.[企業CD] <> 対象店舗.[企業CD]
 LEFT JOIN [M_企業修正] AS ＦＣ単位_企業修正 WITH(NOLOCK)
 ON ＦＣ単位_企業修正.[企業CD] = 対象店舗.[FC企業CD]
 AND ＦＣ単位_企業修正.[企業CD] <> 対象店舗.[企業CD]
 LEFT JOIN [M_ｼﾌﾄ基本] AS ＦＣ単位_シフト基本 WITH(NOLOCK)
 ON ＦＣ単位_シフト基本.[企業CD] = 対象店舗.[FC企業CD]
 AND ＦＣ単位_シフト基本.[企業CD] <> 対象店舗.[企業CD]
 LEFT JOIN [M_ｼﾌﾄｺﾝﾄﾛｰﾙ] AS ＦＣ単位_シフトコン WITH(NOLOCK)
 ON ＦＣ単位_シフトコン.[企業CD] = 対象店舗.[FC企業CD]
 AND ＦＣ単位_シフトコン.[企業CD] <> 対象店舗.[企業CD]
 WHERE 対象店舗.[作成日時] = :createDate
 AND 対象店舗.[AspitID] = :aspitId
 AND (ＦＣ単位_勤怠基本.[企業CD] > 0 OR ＦＣ単位_シフト基本.[企業CD] > 0 OR ＦＣ単位_シフトコン.[企業CD] > 0)
) AS TMP
 WHERE [TMP_店舗別勤怠基本].[企業CD] = TMP.[企業CD]
   AND [TMP_店舗別勤怠基本].[店舗CD] = TMP.[店舗CD]
SQL;
        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindStrValue('createDate', $createDate);
        $stmt->bindStrValue('aspitId', $this->getAspitID());
        //UPDATE発行
        $stmt->executeSql();
    }

    /**
     * 店舗設定での[TMP_店舗別勤怠基本]へレコード更新処理。
     *
     * @param string $createDate ワーク作成日時
     * @throws AspitDatabaseException DBエラー発生時
     */
    private function updateTmpKintaiMaster_ForTenpo(string $createDate)
    {
        //SQL生成（店舗設定で[TMP_店舗別勤怠基本]を更新）
        /** @noinspection MssqlBuiltin */
        $sql = <<< SQL
UPDATE [TMP_店舗別勤怠基本] SET
 [設定単位情報] = [設定単位情報] + '+店舗' + CONVERT(VARCHAR, TMP.[店舗CD])
,[日付切替時刻] = ISNULL(TMP.[日付切替時刻], [TMP_店舗別勤怠基本].[日付切替時刻])
,[日付切替区分] = ISNULL(TMP.[日付切替区分], [TMP_店舗別勤怠基本].[日付切替区分])
,[単価時間帯1名称] = ISNULL(TMP.[単価時間帯1名称], [TMP_店舗別勤怠基本].[単価時間帯1名称])
,[単価時間帯2名称] = ISNULL(TMP.[単価時間帯2名称], [TMP_店舗別勤怠基本].[単価時間帯2名称])
,[単価時間帯3名称] = ISNULL(TMP.[単価時間帯3名称], [TMP_店舗別勤怠基本].[単価時間帯3名称])
,[単価時間帯4名称] = ISNULL(TMP.[単価時間帯4名称], [TMP_店舗別勤怠基本].[単価時間帯4名称])
,[WEB修正区分] = ISNULL(TMP.[WEB修正区分], [TMP_店舗別勤怠基本].[WEB修正区分])
,[勤怠修正区分] = ISNULL(TMP.[勤怠修正区分], [TMP_店舗別勤怠基本].[勤怠修正区分])
,[ｶｳﾝﾄ1名称] = ISNULL(TMP.[ｶｳﾝﾄ1名称], [TMP_店舗別勤怠基本].[ｶｳﾝﾄ1名称])
,[ｶｳﾝﾄ2名称] = ISNULL(TMP.[ｶｳﾝﾄ2名称], [TMP_店舗別勤怠基本].[ｶｳﾝﾄ2名称])
,[ｶｳﾝﾄ3名称] = ISNULL(TMP.[ｶｳﾝﾄ3名称], [TMP_店舗別勤怠基本].[ｶｳﾝﾄ3名称])
,[ｶｳﾝﾄ4名称] = ISNULL(TMP.[ｶｳﾝﾄ4名称], [TMP_店舗別勤怠基本].[ｶｳﾝﾄ4名称])
,[ｶｳﾝﾄ5名称] = ISNULL(TMP.[ｶｳﾝﾄ5名称], [TMP_店舗別勤怠基本].[ｶｳﾝﾄ5名称])
,[ｶｳﾝﾄ1単価] = ISNULL(TMP.[ｶｳﾝﾄ1単価], [TMP_店舗別勤怠基本].[ｶｳﾝﾄ1単価])
,[ｶｳﾝﾄ2単価] = ISNULL(TMP.[ｶｳﾝﾄ2単価], [TMP_店舗別勤怠基本].[ｶｳﾝﾄ2単価])
,[ｶｳﾝﾄ3単価] = ISNULL(TMP.[ｶｳﾝﾄ3単価], [TMP_店舗別勤怠基本].[ｶｳﾝﾄ3単価])
,[ｶｳﾝﾄ4単価] = ISNULL(TMP.[ｶｳﾝﾄ4単価], [TMP_店舗別勤怠基本].[ｶｳﾝﾄ4単価])
,[ｶｳﾝﾄ5単価] = ISNULL(TMP.[ｶｳﾝﾄ5単価], [TMP_店舗別勤怠基本].[ｶｳﾝﾄ5単価])
,[ｶｳﾝﾄ1計上区分] = ISNULL(TMP.[ｶｳﾝﾄ1計上区分], [TMP_店舗別勤怠基本].[ｶｳﾝﾄ1計上区分])
,[ｶｳﾝﾄ2計上区分] = ISNULL(TMP.[ｶｳﾝﾄ2計上区分], [TMP_店舗別勤怠基本].[ｶｳﾝﾄ2計上区分])
,[ｶｳﾝﾄ3計上区分] = ISNULL(TMP.[ｶｳﾝﾄ3計上区分], [TMP_店舗別勤怠基本].[ｶｳﾝﾄ3計上区分])
,[ｶｳﾝﾄ4計上区分] = ISNULL(TMP.[ｶｳﾝﾄ4計上区分], [TMP_店舗別勤怠基本].[ｶｳﾝﾄ4計上区分])
,[ｶｳﾝﾄ5計上区分] = ISNULL(TMP.[ｶｳﾝﾄ5計上区分], [TMP_店舗別勤怠基本].[ｶｳﾝﾄ5計上区分])
,[休憩打刻区分] = ISNULL(TMP.[休憩打刻区分], [TMP_店舗別勤怠基本].[休憩打刻区分])
,[休憩ﾎﾞﾀﾝ表示区分] = ISNULL(TMP.[休憩ﾎﾞﾀﾝ表示区分], [TMP_店舗別勤怠基本].[休憩ﾎﾞﾀﾝ表示区分])
,[休憩設定時間1] = ISNULL(TMP.[休憩設定時間1], [TMP_店舗別勤怠基本].[休憩設定時間1])
,[休憩設定時間2] = ISNULL(TMP.[休憩設定時間2], [TMP_店舗別勤怠基本].[休憩設定時間2])
,[人件費表示時給者] = ISNULL(TMP.[人件費表示時給者], [TMP_店舗別勤怠基本].[人件費表示時給者])
,[人件費表示日給者] = ISNULL(TMP.[人件費表示日給者], [TMP_店舗別勤怠基本].[人件費表示日給者])
,[人件費表示月給者] = ISNULL(TMP.[人件費表示月給者], [TMP_店舗別勤怠基本].[人件費表示月給者])
,[交通費上限] = ISNULL(TMP.[交通費上限], [TMP_店舗別勤怠基本].[交通費上限])
,[開始時間] = ISNULL(TMP.[開始時間], [TMP_店舗別勤怠基本].[開始時間])
,[終了時間] = ISNULL(TMP.[終了時間], [TMP_店舗別勤怠基本].[終了時間])
,[申請開始区分] = ISNULL(TMP.[申請開始区分], [TMP_店舗別勤怠基本].[申請開始区分])
,[申請期間区分] = ISNULL(TMP.[申請期間区分], [TMP_店舗別勤怠基本].[申請期間区分])
,[週初曜日] = ISNULL(TMP.[週初曜日], [TMP_店舗別勤怠基本].[週初曜日])
,[ｼﾌﾄ申請締] = ISNULL(TMP.[ｼﾌﾄ申請締], [TMP_店舗別勤怠基本].[ｼﾌﾄ申請締])
,[ｼﾌﾄ申請締区分] = ISNULL(TMP.[ｼﾌﾄ申請締区分], [TMP_店舗別勤怠基本].[ｼﾌﾄ申請締区分])
,[更新日付] = TMP.[作成日時]
 FROM
(SELECT
 対象店舗.[企業CD]
,対象店舗.[店舗CD]
,CASE WHEN 店舗単位_勤怠基本.[日付切替設定ﾌﾗｸﾞ] = 1 THEN 店舗単位_勤怠基本.[日付切替時刻] ELSE NULL END AS 日付切替時刻
,CASE WHEN 店舗単位_勤怠基本.[日付切替設定ﾌﾗｸﾞ] = 1 THEN 店舗単位_勤怠基本.[日付切替区分] ELSE NULL END AS 日付切替区分
,CASE WHEN 店舗単位_勤怠基本.[勤怠ﾃﾞｰﾀ修正設定ﾌﾗｸﾞ] = 1 THEN 店舗単位_勤怠基本.[WEB修正区分] ELSE NULL END AS WEB修正区分
,CASE WHEN 店舗単位_勤怠基本.[勤怠ﾃﾞｰﾀ修正設定ﾌﾗｸﾞ] = 1 THEN 店舗単位_勤怠基本.[勤怠修正区分] ELSE NULL END AS 勤怠修正区分
,CASE WHEN 店舗単位_勤怠基本.[単価時間名称設定ﾌﾗｸﾞ] = 1 THEN 店舗単位_勤怠基本.[単価時間帯1名称] ELSE NULL END AS 単価時間帯1名称
,CASE WHEN 店舗単位_勤怠基本.[単価時間名称設定ﾌﾗｸﾞ] = 1 THEN 店舗単位_勤怠基本.[単価時間帯2名称] ELSE NULL END AS 単価時間帯2名称
,CASE WHEN 店舗単位_勤怠基本.[単価時間名称設定ﾌﾗｸﾞ] = 1 THEN 店舗単位_勤怠基本.[単価時間帯3名称] ELSE NULL END AS 単価時間帯3名称
,CASE WHEN 店舗単位_勤怠基本.[単価時間名称設定ﾌﾗｸﾞ] = 1 THEN 店舗単位_勤怠基本.[単価時間帯4名称] ELSE NULL END AS 単価時間帯4名称
,CASE WHEN 店舗単位_勤怠基本.[ｶｳﾝﾄ設定ﾌﾗｸﾞ] = 1 THEN 店舗単位_勤怠基本.[ｶｳﾝﾄ1名称] ELSE NULL END AS ｶｳﾝﾄ1名称
,CASE WHEN 店舗単位_勤怠基本.[ｶｳﾝﾄ設定ﾌﾗｸﾞ] = 1 THEN 店舗単位_勤怠基本.[ｶｳﾝﾄ2名称] ELSE NULL END AS ｶｳﾝﾄ2名称
,CASE WHEN 店舗単位_勤怠基本.[ｶｳﾝﾄ設定ﾌﾗｸﾞ] = 1 THEN 店舗単位_勤怠基本.[ｶｳﾝﾄ3名称] ELSE NULL END AS ｶｳﾝﾄ3名称
,CASE WHEN 店舗単位_勤怠基本.[ｶｳﾝﾄ設定ﾌﾗｸﾞ] = 1 THEN 店舗単位_勤怠基本.[ｶｳﾝﾄ4名称] ELSE NULL END AS ｶｳﾝﾄ4名称
,CASE WHEN 店舗単位_勤怠基本.[ｶｳﾝﾄ設定ﾌﾗｸﾞ] = 1 THEN 店舗単位_勤怠基本.[ｶｳﾝﾄ5名称] ELSE NULL END AS ｶｳﾝﾄ5名称
,CASE WHEN 店舗単位_勤怠基本.[ｶｳﾝﾄ設定ﾌﾗｸﾞ] = 1 THEN 店舗単位_勤怠基本.[ｶｳﾝﾄ1単価] ELSE NULL END AS ｶｳﾝﾄ1単価
,CASE WHEN 店舗単位_勤怠基本.[ｶｳﾝﾄ設定ﾌﾗｸﾞ] = 1 THEN 店舗単位_勤怠基本.[ｶｳﾝﾄ2単価] ELSE NULL END AS ｶｳﾝﾄ2単価
,CASE WHEN 店舗単位_勤怠基本.[ｶｳﾝﾄ設定ﾌﾗｸﾞ] = 1 THEN 店舗単位_勤怠基本.[ｶｳﾝﾄ3単価] ELSE NULL END AS ｶｳﾝﾄ3単価
,CASE WHEN 店舗単位_勤怠基本.[ｶｳﾝﾄ設定ﾌﾗｸﾞ] = 1 THEN 店舗単位_勤怠基本.[ｶｳﾝﾄ4単価] ELSE NULL END AS ｶｳﾝﾄ4単価
,CASE WHEN 店舗単位_勤怠基本.[ｶｳﾝﾄ設定ﾌﾗｸﾞ] = 1 THEN 店舗単位_勤怠基本.[ｶｳﾝﾄ5単価] ELSE NULL END AS ｶｳﾝﾄ5単価
,CASE WHEN 店舗単位_勤怠基本.[ｶｳﾝﾄ設定ﾌﾗｸﾞ] = 1 THEN 店舗単位_勤怠基本.[ｶｳﾝﾄ1計上区分] ELSE NULL END AS ｶｳﾝﾄ1計上区分
,CASE WHEN 店舗単位_勤怠基本.[ｶｳﾝﾄ設定ﾌﾗｸﾞ] = 1 THEN 店舗単位_勤怠基本.[ｶｳﾝﾄ2計上区分] ELSE NULL END AS ｶｳﾝﾄ2計上区分
,CASE WHEN 店舗単位_勤怠基本.[ｶｳﾝﾄ設定ﾌﾗｸﾞ] = 1 THEN 店舗単位_勤怠基本.[ｶｳﾝﾄ3計上区分] ELSE NULL END AS ｶｳﾝﾄ3計上区分
,CASE WHEN 店舗単位_勤怠基本.[ｶｳﾝﾄ設定ﾌﾗｸﾞ] = 1 THEN 店舗単位_勤怠基本.[ｶｳﾝﾄ4計上区分] ELSE NULL END AS ｶｳﾝﾄ4計上区分
,CASE WHEN 店舗単位_勤怠基本.[ｶｳﾝﾄ設定ﾌﾗｸﾞ] = 1 THEN 店舗単位_勤怠基本.[ｶｳﾝﾄ5計上区分] ELSE NULL END AS ｶｳﾝﾄ5計上区分
,CASE WHEN 店舗単位_勤怠基本.[人件費表示設定ﾌﾗｸﾞ] = 1 THEN 店舗単位_勤怠基本.[人件費表示時給者] ELSE NULL END AS 人件費表示時給者
,CASE WHEN 店舗単位_勤怠基本.[人件費表示設定ﾌﾗｸﾞ] = 1 THEN 店舗単位_勤怠基本.[人件費表示日給者] ELSE NULL END AS 人件費表示日給者
,CASE WHEN 店舗単位_勤怠基本.[人件費表示設定ﾌﾗｸﾞ] = 1 THEN 店舗単位_勤怠基本.[人件費表示月給者] ELSE NULL END AS 人件費表示月給者
,CASE WHEN 店舗単位_勤怠基本.[交通費設定ﾌﾗｸﾞ] = 1 THEN 店舗単位_勤怠基本.[交通費上限] ELSE NULL END AS 交通費上限
,CASE WHEN 店舗単位_勤怠基本.[休憩打刻支援設定ﾌﾗｸﾞ] = 1 THEN 店舗単位_勤怠基本.[休憩打刻区分] ELSE NULL END AS 休憩打刻区分
,CASE WHEN 店舗単位_勤怠基本.[休憩打刻支援設定ﾌﾗｸﾞ] = 1 THEN 店舗単位_勤怠基本.[休憩ﾎﾞﾀﾝ表示区分] ELSE NULL END AS 休憩ﾎﾞﾀﾝ表示区分
,CASE WHEN 店舗単位_勤怠基本.[休憩打刻支援設定ﾌﾗｸﾞ] = 1 THEN 店舗単位_勤怠基本.[休憩設定時間1] ELSE NULL END AS 休憩設定時間1
,CASE WHEN 店舗単位_勤怠基本.[休憩打刻支援設定ﾌﾗｸﾞ] = 1 THEN 店舗単位_勤怠基本.[休憩設定時間2] ELSE NULL END AS 休憩設定時間2
,CASE WHEN 店舗単位_シフト基本.[ｼﾌﾄ時間設定ﾌﾗｸﾞ] = 1 THEN 店舗単位_シフト基本.[開始時間] ELSE NULL END AS 開始時間
,CASE WHEN 店舗単位_シフト基本.[ｼﾌﾄ時間設定ﾌﾗｸﾞ] = 1 THEN 店舗単位_シフト基本.[終了時間] ELSE NULL END AS 終了時間
,CASE WHEN 店舗単位_シフト基本.[ｼﾌﾄ申請設定ﾌﾗｸﾞ] = 1 THEN 店舗単位_シフト基本.[申請開始区分] ELSE NULL END AS 申請開始区分
,CASE WHEN 店舗単位_シフト基本.[ｼﾌﾄ申請設定ﾌﾗｸﾞ] = 1 THEN 店舗単位_シフト基本.[申請期間区分] ELSE NULL END AS 申請期間区分
,CASE WHEN 店舗単位_シフト基本.[ｼﾌﾄ申請設定ﾌﾗｸﾞ] = 1 THEN 店舗単位_シフト基本.[週初曜日] ELSE NULL END AS 週初曜日
,CASE WHEN 店舗単位_シフト基本.[ｼﾌﾄ申請設定ﾌﾗｸﾞ] = 1 THEN 店舗単位_シフト基本.[ｼﾌﾄ申請締] ELSE NULL END AS ｼﾌﾄ申請締
,CASE WHEN 店舗単位_シフト基本.[ｼﾌﾄ申請設定ﾌﾗｸﾞ] = 1 THEN 店舗単位_シフト基本.[ｼﾌﾄ申請締区分] ELSE NULL END AS ｼﾌﾄ申請締区分
,対象店舗.[作成日時]
 FROM [WM_勤怠基本_対象店舗] AS 対象店舗 WITH(NOLOCK)
 LEFT JOIN [M_勤怠基本_業態店舗] AS 店舗単位_勤怠基本 WITH(NOLOCK)
 ON 店舗単位_勤怠基本.[企業CD] = 対象店舗.[企業CD]
 AND 店舗単位_勤怠基本.[店舗CD] = 対象店舗.[店舗CD]
 LEFT JOIN [M_ｼﾌﾄ基本_業態店舗] AS 店舗単位_シフト基本 WITH(NOLOCK)
 ON 店舗単位_シフト基本.[企業CD] = 対象店舗.[企業CD]
 AND 店舗単位_シフト基本.[店舗CD] = 対象店舗.[店舗CD]
 WHERE 対象店舗.[作成日時] = :createDate
 AND 対象店舗.[AspitID] = :aspitId
 AND (店舗単位_勤怠基本.[店舗CD] > 0 OR 店舗単位_シフト基本.[店舗CD] > 0)
) AS TMP
 WHERE [TMP_店舗別勤怠基本].[企業CD] = TMP.[企業CD]
   AND [TMP_店舗別勤怠基本].[店舗CD] = TMP.[店舗CD]
SQL;
        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindStrValue('createDate', $createDate);
        $stmt->bindStrValue('aspitId', $this->getAspitID());
        //UPDATE発行
        $stmt->executeSql();
    }
}
