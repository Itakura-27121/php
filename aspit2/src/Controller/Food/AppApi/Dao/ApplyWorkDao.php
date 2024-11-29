<?php
/**
 * Aspit
 */
declare(strict_types=1);

namespace App\Controller\Food\AppApi\Dao;

use App\Common\Enum\Food\FcMode;
use App\Common\Exception\AspitDatabaseException;
use App\Common\Exception\AspitDatabaseUnexpectedException;
use App\Common\Exception\AspitNoRecordException;
use App\Common\Item\AspitAppAccessData;
use App\Common\Item\Food\Kintai\KintaiMaster;
use App\Common\Utility\Food\GetsudoTrait;
use App\Controller\Food\Kintai\Dao\Tbf010Dao;

/**
 * モバイルアプリ用APIの勤怠申請画面関連用のDAOクラス。
 *
 * ApplyWorkControllerから呼ばれる想定
 *
 * @category DataAccessObject
 * @version  Rev 21.7.29  No.243 勤怠シフトアプリの開発 新規作成 by 吉村
 * @version  Rev 23.10.16 V2A9-953 【保守対応】アスピットタイムで表示されない勤務区分がある不具合（help-10288） by 松尾
 * @version  Rev 24.11.28 V2A9-1158 勤怠シフトアプリの申請機能強化_フェーズ２（s-1176） by 吉村
 */
class ApplyWorkDao extends BaseAppKintaiDao
{
    /**
     * 勤務区分リストの取得処理。
     *
     * @param AspitAppAccessData $accessData   アクセスデータ
     * @param KintaiMaster       $kintaiMaster 勤怠マスタのレコードデータ
     * @return array 勤務区分リスト
     * @throws AspitDatabaseException DBエラー発生時
     */
    public function selectWorkTypeList(AspitAppAccessData $accessData, KintaiMaster $kintaiMaster): array
    {
        if ($kintaiMaster->getByColName('FC企業CD')) {
            $kigyoCode = $kintaiMaster->getByColName('FC企業CD');
        } else {
            $kigyoCode = $accessData->kigyoCode();
        }
        $showHalf = $this->selectShowHalf($accessData);

        // SQL構築・実行
        $sql = <<<'SQL'
SELECT
 ISNULL(M_勤怠基本勤務区分設定_企業固定.区分, M_勤怠基本勤務区分設定.区分) AS workTypeCode
,ISNULL(M_勤怠基本勤務区分設定_企業固定.名称, M_勤怠基本勤務区分設定.名称) AS workTypeName
,ISNULL(M_勤怠基本勤務区分設定_企業固定.略称, M_勤怠基本勤務区分設定.略称) AS workTypeAbbr
 FROM M_勤怠基本勤務区分設定 WITH(NOLOCK)
 LEFT JOIN M_勤怠基本勤務区分設定_企業固定 WITH(NOLOCK)
   ON M_勤怠基本勤務区分設定_企業固定.区分 = M_勤怠基本勤務区分設定.区分
  AND M_勤怠基本勤務区分設定_企業固定.企業CD = :kigyoCode_1
 WHERE M_勤怠基本勤務区分設定.企業CD IN (0, :kigyoCode_2)
   AND ISNULL(M_勤怠基本勤務区分設定_企業固定.種別, M_勤怠基本勤務区分設定.種別) = :kind
   AND ISNULL(M_勤怠基本勤務区分設定_企業固定.分類, M_勤怠基本勤務区分設定.分類) <> 0
 ORDER BY
 ISNULL(M_勤怠基本勤務区分設定_企業固定.表示順, M_勤怠基本勤務区分設定.表示順)
,ISNULL(M_勤怠基本勤務区分設定_企業固定.区分, M_勤怠基本勤務区分設定.区分)
SQL;
        $search = 'ISNULL(M_勤怠基本勤務区分設定_企業固定.分類, M_勤怠基本勤務区分設定.分類) <> 0';
        if ($kintaiMaster->getByColName('有休管理設定ﾌﾗｸﾞ') == 0) {
            if ($showHalf) {
                //「0:使用しない」と「5:休暇(有給・残管理有り)」と「7:半日休暇(有給・残管理有り)」を除外
                $replace = [
                    'ISNULL(M_勤怠基本勤務区分設定_企業固定.分類, M_勤怠基本勤務区分設定.分類) <> 0',
                    'ISNULL(M_勤怠基本勤務区分設定_企業固定.分類, M_勤怠基本勤務区分設定.分類) <> 5',
                    'ISNULL(M_勤怠基本勤務区分設定_企業固定.分類, M_勤怠基本勤務区分設定.分類) <> 7',
                ];
            } else {
                //「0:使用しない」と「5:休暇(有給・残管理有り)」と「7:半日休暇(有給・残管理有り)」と「8:半日休暇(有給・残管理無し)」を除外
                $replace = [
                    'ISNULL(M_勤怠基本勤務区分設定_企業固定.分類, M_勤怠基本勤務区分設定.分類) <> 0',
                    'ISNULL(M_勤怠基本勤務区分設定_企業固定.分類, M_勤怠基本勤務区分設定.分類) <> 5',
                    'ISNULL(M_勤怠基本勤務区分設定_企業固定.分類, M_勤怠基本勤務区分設定.分類) <> 7',
                    'ISNULL(M_勤怠基本勤務区分設定_企業固定.分類, M_勤怠基本勤務区分設定.分類) <> 8',
                ];
            }
        } else {
            if ($showHalf) {
                //「0:使用しない」のみを除外
                $replace = [
                    'ISNULL(M_勤怠基本勤務区分設定_企業固定.分類, M_勤怠基本勤務区分設定.分類) <> 0',
                ];
            } else {
                //「0:使用しない」と「7:半日休暇(有給・残管理有り)」と「8:半日休暇(有給・残管理無し)」を除外
                $replace = [
                    'ISNULL(M_勤怠基本勤務区分設定_企業固定.分類, M_勤怠基本勤務区分設定.分類) <> 0',
                    'ISNULL(M_勤怠基本勤務区分設定_企業固定.分類, M_勤怠基本勤務区分設定.分類) <> 7',
                    'ISNULL(M_勤怠基本勤務区分設定_企業固定.分類, M_勤怠基本勤務区分設定.分類) <> 8',
                ];
            }
        }
        $sql = str_replace($search, implode(' AND ', $replace), $sql);

        $result = [];
        foreach ([0, 1] as $kind) {
            //プリペアドステートメント
            $stmt = $this->prepare($sql);
            $stmt->bindIntValue('kigyoCode_1', $kigyoCode);
            $stmt->bindIntValue('kigyoCode_2', $kigyoCode);
            $stmt->bindIntValue('kind', $kind);

            //複数項目取得
            $list = $stmt->selectArrayData();
            $result[] = array_map(function ($item) {
                $item['workTypeCode'] = intval($item['workTypeCode']);
                return $item;
            }, $list);
        }
        return $result;
    }

    /**
     * 半休を表示するか否かの取得処理。
     *
     * @param AspitAppAccessData $accessData アクセスデータ
     * @return bool 半休を表示するか否か
     * @throws AspitDatabaseException DBエラー発生時
     */
    private function selectShowHalf(AspitAppAccessData $accessData): bool
    {
        $sql = <<<'SQL'
SELECT
 M_社員.社員区分
,CASE
 WHEN ISNULL(M_所定時間設定_店舗.半日所定時間PAﾌﾗｸﾞ, 0) > 0 THEN M_所定時間設定_店舗.半日所定時間PAﾌﾗｸﾞ
 WHEN ISNULL(M_所定時間設定_業態.半日所定時間PAﾌﾗｸﾞ, 0) > 0 THEN M_所定時間設定_業態.半日所定時間PAﾌﾗｸﾞ
 WHEN ISNULL(M_所定時間設定_企業.半日所定時間PAﾌﾗｸﾞ, 0) > 0 THEN M_所定時間設定_企業.半日所定時間PAﾌﾗｸﾞ
 ELSE 0
 END AS 半休表示
 FROM M_社員 WITH(NOLOCK)
 LEFT JOIN M_店舗 WITH(NOLOCK)
   ON M_店舗.企業CD = M_社員.企業CD
 LEFT JOIN M_業態 WITH(NOLOCK)
   ON M_業態.企業CD = M_店舗.企業CD
  AND M_業態.業態CD = M_店舗.業態CD
 LEFT JOIN M_所定時間設定
   AS M_所定時間設定_企業 WITH(NOLOCK)
   ON M_所定時間設定_企業.企業CD = M_社員.企業CD
  AND M_所定時間設定_企業.業態CD = 0
  AND M_所定時間設定_企業.店舗CD = 0
 LEFT JOIN M_所定時間設定
   AS M_所定時間設定_業態 WITH(NOLOCK)
   ON M_所定時間設定_業態.企業CD = M_社員.企業CD
  AND M_所定時間設定_業態.業態CD = M_業態.業態CD
  AND M_所定時間設定_業態.店舗CD = 0
 LEFT JOIN M_所定時間設定
   AS M_所定時間設定_店舗 WITH(NOLOCK)
   ON M_所定時間設定_店舗.企業CD = M_社員.企業CD
  AND M_所定時間設定_店舗.業態CD = 0
  AND M_所定時間設定_店舗.店舗CD = M_店舗.店舗CD
 WHERE M_社員.企業CD = :kigyoCode
   AND M_社員.社員CD = :employeeCode
   AND M_店舗.店舗CD = :tenpoCode
SQL;
        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindIntValue('kigyoCode', $accessData->kigyoCode());
        $stmt->bindIntValue('employeeCode', $accessData->employeeCode());
        $stmt->bindIntValue('tenpoCode', $accessData->tenpoCode());
        //１行の全項目取得
        try {
            $setting = $stmt->selectFirstRow();
        } catch (AspitNoRecordException $e) {
            throw new AspitDatabaseUnexpectedException();
        }

        return $setting['社員区分'] === "0" || $setting['半休表示'] === "1";
    }

    /**
     * 応援先店舗リスト取得処理。
     *
     * @param string $kigyoCode    企業CD
     * @param string $employeeCode 社員CD
     * @param string $baseDate     基準日
     * @return array 応援先店舗リスト
     * @throws AspitDatabaseException DBエラー発生時
     */
    public function selectOuenSakiTenpoList(string $kigyoCode, string $employeeCode, string $baseDate): array
    {
        $dao = new Tbf010Dao($this->info);
        $keyValue = $dao->selectOuenSakiTenpoList($kigyoCode, $employeeCode, FcMode::NORMAL, $baseDate, $baseDate);
        $result = [];
        foreach ($keyValue as $key => $value) {
            $result[] = ['tenpoCode' => intval($key), 'tenpoName' => $value];
        }
        return $result;
    }

    /**
     * 応援先部署リスト取得処理。
     *
     * @param AspitAppAccessData $accessData ユーザ情報
     * @param string             $baseDate   基準日
     * @param array              $tenpoList  応援先店舗リスト
     * @return array 応援先部署リスト
     * @throws AspitDatabaseException DBエラー発生時
     */
    public function selectOuenSakiBushoList(AspitAppAccessData $accessData, string $baseDate, array $tenpoList): array
    {
        //SQL構築
        /** @noinspection SqlResolve シノニムの警告回避のため */
        $sql = <<<SQL

SELECT
 TMP.[店舗CD] AS tenpoCode
,TMP.[部署CD] AS bushoCode
,TMP.[部署名称] AS bushoName
 FROM (
SELECT
 [M_部署].[部署CD]
,[M_部署].[部署名称]
,抽出店舗.店舗CD
,MIN(CASE WHEN [TMP_店舗別勤怠基本].[部署管理単位] = 1
 THEN ISNULL(CONVERT(numeric, [M_店舗部署設定].[部署表示順]), 99999)
 ELSE 0
 END) AS 部署表示順
 FROM [M_部署] WITH(NOLOCK)
 INNER JOIN
 (SELECT [企業CD],[店舗CD] FROM [M_店舗] WHERE [企業CD] = :kigyoCode_1 AND [店舗CD] IN (:tenpoCode)) AS 抽出店舗
 ON 抽出店舗.[企業CD] = [M_部署].[企業CD]
 LEFT JOIN [TMP_店舗別勤怠基本] WITH (NOLOCK)
   ON [TMP_店舗別勤怠基本].[企業CD] = 抽出店舗.企業CD
  AND [TMP_店舗別勤怠基本].[店舗CD] = 抽出店舗.店舗CD
 LEFT JOIN [M_店舗部署設定] WITH (NOLOCK)
   ON [M_店舗部署設定].[企業CD] = 抽出店舗.企業CD
  AND [M_店舗部署設定].[店舗CD] = 抽出店舗.店舗CD
  AND [M_店舗部署設定].[部署CD] = [M_部署].[部署CD]
 WHERE (ISNULL([TMP_店舗別勤怠基本].[部署管理単位],0) = 0 OR [M_店舗部署設定].[部署表示順] IS NOT NULL)
 GROUP BY
 [M_部署].[部署CD]
,[M_部署].[部署名称]
,抽出店舗.店舗CD
) AS TMP
 WHERE NOT EXISTS (
SELECT
 *
 FROM M_社員
 WHERE M_社員.企業CD = :kigyoCode_2
   AND CASE WHEN M_社員.新店舗開始日 <= CONVERT(VARCHAR, :baseDate_1, 111) THEN M_社員.新店舗CD ELSE M_社員.店舗CD END = TMP.店舗CD
   AND CASE WHEN M_社員.新店舗開始日 <= CONVERT(VARCHAR, :baseDate_2, 111) THEN M_社員.新部署CD ELSE M_社員.部署CD END = TMP.部署CD
   AND M_社員.社員CD = :employeeCode
)
 ORDER BY
 TMP.[店舗CD]
,TMP.部署表示順
,TMP.[部署CD]
SQL;
        $search = '[店舗CD] IN (:tenpoCode)';
        $list = [];
        foreach ($tenpoList as $tenpo) {
            $list[] = ':tenpoCode_' . $tenpo['tenpoCode'];
        }
        $replace = '[店舗CD] IN (' . implode(', ', $list) . ')';
        $sql = str_replace($search, $replace, $sql);

        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindIntValue('kigyoCode_1', $accessData->kigyoCode());
        $stmt->bindIntValue('kigyoCode_2', $accessData->kigyoCode());
        $stmt->bindIntValue('employeeCode', $accessData->employeeCode());
        $stmt->bindStrValue('baseDate_1', $baseDate);
        $stmt->bindStrValue('baseDate_2', $baseDate);
        foreach ($tenpoList as $tenpo) {
            $list[] = ':tenpoCode_' . $tenpo['tenpoCode'];
            $stmt->bindIntValue('tenpoCode_' . $tenpo['tenpoCode'], $tenpo['tenpoCode']);
        }

        //複数項目取得
        $list = $stmt->selectArrayData();
        return array_map(function ($item) {
            $item['tenpoCode'] = intval($item['tenpoCode']);
            $item['bushoCode'] = intval($item['bushoCode']);
            return $item;
        }, $list);
    }

    /**
     * 勤怠締日の取得処理。
     *
     * @param AspitAppAccessData $accessData   アクセスデータ
     * @param KintaiMaster       $kintaiMaster 勤怠マスタのレコードデータ
     * @return string 勤怠締日（未締時は空文字）
     * @throws AspitDatabaseException DBエラー発生時
     */
    public function selectKintaiShimeDate(AspitAppAccessData $accessData, KintaiMaster $kintaiMaster): string
    {
        /** @noinspection SqlResolve シノニムの警告回避のため */
        $sql = <<<'SQL'
SELECT
 [B_勤怠実績締F].[締年月度PA]
 FROM [B_勤怠実績締F] WITH(NOLOCK)
 WHERE
 (
  ([B_勤怠実績締F].[企業CD] = :kigyoCode_1 AND [B_勤怠実績締F].[店舗CD] = :tenpoCode_1)
  OR
  (EXISTS
   (SELECT * FROM [M_店舗] WITH(NOLOCK) LEFT JOIN [M_企業修正] AS ＦＣ設定 WITH(NOLOCK) ON ＦＣ設定.[企業CD] = [M_店舗].[FCｵｰﾅｰ企業CD]
     WHERE [B_勤怠実績締F].[企業CD] = (CASE WHEN ＦＣ設定.[ＦＣ店舗設定] = 1 THEN [M_店舗].[FCｵｰﾅｰ企業CD] ELSE [M_店舗].[企業CD] END)
       AND [B_勤怠実績締F].[店舗CD] = 0
       AND [M_店舗].[企業CD] = :kigyoCode_2
       AND [M_店舗].[店舗CD] = :tenpoCode_2
   )
  )
 )
 AND [B_勤怠実績締F].[締年月度PA] IS NOT NULL
 AND [B_勤怠実績締F].[締年月度PA] <> ''
 ORDER BY
 [B_勤怠実績締F].[締年月度PA] DESC
SQL;
        if ($accessData->isShain()) {
            $sql = str_replace('[B_勤怠実績締F].[締年月度PA]', '[B_勤怠実績締F].[締年月度]', $sql);
        }

        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindIntValue('kigyoCode_1', $accessData->kigyoCode());
        $stmt->bindIntValue('kigyoCode_2', $accessData->kigyoCode());
        $stmt->bindIntValue('tenpoCode_1', $accessData->tenpoCode());
        $stmt->bindIntValue('tenpoCode_2', $accessData->tenpoCode());
        try {
            //単一項目取得
            $shimeNenGetsudo = $stmt->selectFirstData();
        } catch (AspitNoRecordException $e) {
            //勤怠未締
            return '';
        }

        //月度終了日を取得
        if ($accessData->isShain()) {
            return $this->getGetsudoDate($shimeNenGetsudo, $kintaiMaster->getByColName('締日'), $kintaiMaster->getByColName('月度ﾌﾗｸﾞ'))['to'];
        } else {
            return $this->getGetsudoDate($shimeNenGetsudo, $kintaiMaster->getByColName('締日PA'), $kintaiMaster->getByColName('月度ﾌﾗｸﾞPA'))['to'];
        }
    }

    /**
     * 勤怠申請データ取得
     *
     * ※$fromと$toが降順なことに注意
     *
     * [B_勤怠実績申請F].[承認ステータス]が、0:未承認、1:承認の場合、申請データをそのまま取得する
     * [B_勤怠実績申請F].[承認ステータス]が、2:却下の場合、申請データは表示しない。[B_勤怠実績F]があれば取得するが、無ければ却下理由以外は公休扱い
     * ※『help-12839 勤怠承認がエラーになり承認できない』の対応
     *
     * @param AspitAppAccessData $accessData      アクセスデータ
     * @param string             $from            開始日付
     * @param string             $to              終了日付
     * @param string             $kintaiShimeDate 勤怠締日
     * @return array [日付:勤怠申請データ]のリスト
     * @throws AspitDatabaseException DBエラー発生時
     */
    public function selectWorkApplyList(AspitAppAccessData $accessData, string $from, string $to, string $kintaiShimeDate): array
    {
        //まず勤怠申請データ取得
        /** @noinspection SqlResolve シノニムの警告回避のため */
        $sql = <<<'SQL'
SELECT
 targetDate
,CASE WHEN targetDate > :kintaiShimeDate THEN 1 ELSE 0 END AS editable
,applyStatus
,approvalStatus
,勤務区分.workState
,勤務区分.workTypeCode
,勤務区分.workTypeName
,勤務区分.workTypeAbbr
,workTimeF
,workTimeT
,rest1TimeF
,rest1TimeT
,rest2TimeF
,rest2TimeT
,rest3TimeF
,rest3TimeT
,reason
,rejectReason
 FROM
(SELECT
 [年月日] AS targetDate
,1 AS applyStatus
,[承認ステータス] AS approvalStatus
,[勤務区分] AS workTypeCode
,[出勤時間] AS workTimeF
,[退勤時間] AS workTimeT
,[休憩1開始時間] AS rest1TimeF
,[休憩1終了時間] AS rest1TimeT
,[休憩2開始時間] AS rest2TimeF
,[休憩2終了時間] AS rest2TimeT
,[休憩3開始時間] AS rest3TimeF
,[休憩3終了時間] AS rest3TimeT
,[申請理由] AS reason
,[却下理由] AS rejectReason
 FROM
(SELECT
 [B_勤怠実績申請F].[企業CD]
,[B_勤怠実績申請F].[年月日]
,[B_勤怠実績申請F].[社員CD]
,[B_勤怠実績申請F].[申請日時]
,[B_勤怠実績申請F].[申請理由]
,[B_勤怠実績申請F].[承認ステータス]
,CASE WHEN [B_勤怠実績申請F].[承認ステータス] = 2 THEN ISNULL([B_勤怠実績F].[勤務区分], 2) ELSE [B_勤怠実績申請F].[勤務区分] END AS 勤務区分
,CASE WHEN [B_勤怠実績申請F].[承認ステータス] = 2 THEN ISNULL([B_勤怠実績F].[出勤時間], '') ELSE [B_勤怠実績申請F].[出勤時間] END AS 出勤時間
,CASE WHEN [B_勤怠実績申請F].[承認ステータス] = 2 THEN ISNULL([B_勤怠実績F].[退勤時間], '') ELSE [B_勤怠実績申請F].[退勤時間] END AS 退勤時間
,CASE WHEN [B_勤怠実績申請F].[承認ステータス] = 2 THEN ISNULL([B_勤怠実績F].[休憩1開始時間], '') ELSE [B_勤怠実績申請F].[休憩1開始時間] END AS 休憩1開始時間
,CASE WHEN [B_勤怠実績申請F].[承認ステータス] = 2 THEN ISNULL([B_勤怠実績F].[休憩1終了時間], '') ELSE [B_勤怠実績申請F].[休憩1終了時間] END AS 休憩1終了時間
,CASE WHEN [B_勤怠実績申請F].[承認ステータス] = 2 THEN ISNULL([B_勤怠実績F].[休憩2開始時間], '') ELSE [B_勤怠実績申請F].[休憩2開始時間] END AS 休憩2開始時間
,CASE WHEN [B_勤怠実績申請F].[承認ステータス] = 2 THEN ISNULL([B_勤怠実績F].[休憩2終了時間], '') ELSE [B_勤怠実績申請F].[休憩2終了時間] END AS 休憩2終了時間
,CASE WHEN [B_勤怠実績申請F].[承認ステータス] = 2 THEN ISNULL([B_勤怠実績F].[休憩3開始時間], '') ELSE [B_勤怠実績申請F].[休憩3開始時間] END AS 休憩3開始時間
,CASE WHEN [B_勤怠実績申請F].[承認ステータス] = 2 THEN ISNULL([B_勤怠実績F].[休憩3終了時間], '') ELSE [B_勤怠実績申請F].[休憩3終了時間] END AS 休憩3終了時間
,[B_勤怠実績申請F].[却下理由]
,ROW_NUMBER() OVER (PARTITION BY [B_勤怠実績申請F].[年月日] ORDER BY [B_勤怠実績申請F].[申請日時] DESC) AS ランク
 FROM [B_勤怠実績申請F] WITH(NOLOCK)
 LEFT JOIN [B_勤怠実績F] WITH(NOLOCK)
 ON [B_勤怠実績F].[企業CD] = [B_勤怠実績申請F].[企業CD]
 AND [B_勤怠実績F].[年月日] = [B_勤怠実績申請F].[年月日]
 AND [B_勤怠実績F].[社員CD] = [B_勤怠実績申請F].[社員CD]
 AND [B_勤怠実績申請F].[承認ステータス] = 2
 WHERE [B_勤怠実績申請F].[企業CD] = :kigyoCode_1
 AND [B_勤怠実績申請F].[年月日] BETWEEN :to_1 AND :from_1
 AND [B_勤怠実績申請F].[社員CD] = :employeeCode_1
) AS TMP
 WHERE TMP.ランク = 1
 UNION ALL
SELECT
 [年月日] AS targetDate
,0 AS applyStatus
,0 AS approvalStatus
,[勤務区分] AS workTypeCode
,[出勤時間] AS workTimeF
,[退勤時間] AS workTimeT
,[休憩1開始時間] AS rest1TimeF
,[休憩1終了時間] AS rest1TimeT
,[休憩2開始時間] AS rest2TimeF
,[休憩2終了時間] AS rest2TimeT
,[休憩3開始時間] AS rest3TimeF
,[休憩3終了時間] AS rest3TimeT
,'' AS reason
,'' AS rejectReason
 FROM [B_勤怠実績F] WITH(NOLOCK)
 WHERE [企業CD] = :kigyoCode_2
 AND [年月日] BETWEEN :to_2 AND :from_2
 AND [社員CD] = :employeeCode_2
 AND NOT EXISTS
(SELECT * FROM [B_勤怠実績申請F] WITH(NOLOCK)
 WHERE [B_勤怠実績申請F].[企業CD] = [B_勤怠実績F].[企業CD]
 AND [B_勤怠実績申請F].[年月日] = [B_勤怠実績F].[年月日]
 AND [B_勤怠実績申請F].[社員CD] = [B_勤怠実績F].[社員CD]
)
) AS WORK
 LEFT JOIN
(SELECT
 ISNULL([M_勤怠基本勤務区分設定_企業固定].[区分], [M_勤怠基本勤務区分設定].[区分]) AS workTypeCode
,ISNULL([M_勤怠基本勤務区分設定_企業固定].[名称], [M_勤怠基本勤務区分設定].[名称]) AS workTypeName
,ISNULL([M_勤怠基本勤務区分設定_企業固定].[略称], [M_勤怠基本勤務区分設定].[略称]) AS workTypeAbbr
,ISNULL([M_勤怠基本勤務区分設定_企業固定].[種別], [M_勤怠基本勤務区分設定].[種別]) AS workState
 FROM [M_勤怠基本勤務区分設定] WITH(NOLOCK)
 LEFT JOIN [M_勤怠基本勤務区分設定_企業固定] WITH(NOLOCK)
   ON [M_勤怠基本勤務区分設定_企業固定].[区分] = [M_勤怠基本勤務区分設定].[区分]
  AND [M_勤怠基本勤務区分設定_企業固定].[企業CD] = :kigyoCode_3
 WHERE [M_勤怠基本勤務区分設定].[企業CD] IN (0, :kigyoCode_4)
) AS 勤務区分
 ON 勤務区分.workTypeCode = WORK.workTypeCode
 ORDER BY
 targetDate DESC
SQL;
        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindIntValue('kigyoCode_1', $accessData->kigyoCode());
        $stmt->bindIntValue('kigyoCode_2', $accessData->kigyoCode());
        $stmt->bindIntValue('kigyoCode_3', $accessData->kigyoCode());
        $stmt->bindIntValue('kigyoCode_4', $accessData->kigyoCode());
        $stmt->bindIntValue('employeeCode_1', $accessData->employeeCode());
        $stmt->bindIntValue('employeeCode_2', $accessData->employeeCode());
        $stmt->bindStrValue('kintaiShimeDate', $kintaiShimeDate);
        $stmt->bindStrValue('from_1', $from);
        $stmt->bindStrValue('from_2', $from);
        $stmt->bindStrValue('to_1', $to);
        $stmt->bindStrValue('to_2', $to);

        //複数項目取得
        $list = $stmt->selectArrayData();

        return array_reduce($list, function ($carry, $item) {
            $item['editable'] = boolval($item['editable']);
            $item['applyStatus'] = intval($item['applyStatus']);
            $item['approvalStatus'] = intval($item['approvalStatus']);
            $item['workState'] = intval($item['workState']);
            $item['workTypeCode'] = intval($item['workTypeCode']);
            $carry[$item['targetDate']] = $item;
            return $carry;
        }, []);
    }


    /**
     * 応援申請データ取得
     *
     * ※$fromと$toが降順なことに注意
     *
     * [B_応援実績F]が持つ打刻時のカウント情報を引き継ぐため、アプリ画面非表示のsourceOuenTenpoCode、sourceOuenTimeF、sourceOuenTimeTも返す
     * ※『help-12215 勤怠承認エラー「データの取得に失敗しました」 承認できない』の対応
     *
     * [B_応援実績F].[応援開始時間] = '99:99'は応援開始時間としては未入力と同じように扱う。実績応援開始時間としてはそのまま
     * ※『help-12140 勤怠承認がエラーになり承認できない』の対応
     *
     * [B_勤怠実績申請F].[承認ステータス]が、0:未承認、1:承認の場合、申請データをそのまま取得する
     * [B_勤怠実績申請F].[承認ステータス]が、2:却下の場合、申請データは取得しない。[B_応援実績F]があれば取得するが、無ければ取得しない
     * ※『help-12839 勤怠承認がエラーになり承認できない』の対応
     *
     * @param AspitAppAccessData $accessData アクセスデータ
     * @param string             $from       開始日付
     * @param string             $to         終了日付
     * @return array [日付:応援申請データのリスト]のリスト
     * @throws AspitDatabaseException DBエラー発生時
     */
    public function selectOuenApplyList(AspitAppAccessData $accessData, string $from, string $to): array
    {
        /** @noinspection SqlResolve シノニムの警告回避のため */
        $sql = <<<'SQL'
SELECT
 targetDate
,tenpoCode
,ISNULL([M_店舗].[店舗名称], '') AS tenpoName
,bushoCode
,ISNULL([M_部署].[部署名称], '') AS bushoName
,ouenTimeF
,ouenTimeT
,ISNULL(sourceOuenTenpoCode, 0) AS sourceOuenTenpoCode
,ISNULL(sourceOuenTimeF, '') AS sourceOuenTimeF
,ISNULL(sourceOuenTimeT, '') AS sourceOuenTimeT
 FROM
(SELECT
 [年月日] AS targetDate
,[店舗CD] AS tenpoCode
,[部署CD] AS bushoCode
,[応援開始時間] AS ouenTimeF
,[応援終了時間] AS ouenTimeT
,[実績応援店舗CD] AS sourceOuenTenpoCode
,[実績応援開始時間] AS sourceOuenTimeF
,[実績応援終了時間] AS sourceOuenTimeT
 FROM [B_応援実績申請F] WITH(NOLOCK)
 WHERE EXISTS
(SELECT * FROM
(SELECT *,ROW_NUMBER() OVER (PARTITION BY [年月日] ORDER BY [申請日時] DESC) AS ランク FROM [B_勤怠実績申請F] WITH(NOLOCK)
 WHERE [B_勤怠実績申請F].[企業CD] = :kigyoCode_1
 AND [B_勤怠実績申請F].[年月日] BETWEEN :to_1 AND :from_1
 AND [B_勤怠実績申請F].[社員CD] = :employeeCode_1
 AND [B_勤怠実績申請F].[承認ステータス] IN (0, 1)
) AS TMP
 WHERE TMP.ランク = 1
 AND [B_応援実績申請F].[企業CD] = TMP.[企業CD]
 AND [B_応援実績申請F].[年月日] = TMP.[年月日]
 AND [B_応援実績申請F].[社員CD] = TMP.[社員CD]
 AND [B_応援実績申請F].[申請日時] = TMP.[申請日時]
)
 UNION ALL
SELECT
 [年月日] AS targetDate
,[店舗CD] AS tenpoCode
,[部署CD] AS bushoCode
,CASE WHEN [応援開始時間] = '99:99' THEN '' ELSE [応援開始時間] END AS ouenTimeF
,[応援終了時間] AS ouenTimeT
,[店舗CD] AS sourceOuenTenpoCode
,[応援開始時間] AS sourceOuenTimeF
,[応援終了時間] AS sourceOuenTimeT
 FROM [B_応援実績F] WITH(NOLOCK)
 WHERE [企業CD] = :kigyoCode_2
 AND [年月日] BETWEEN :to_2 AND :from_2
 AND [社員CD] = :employeeCode_2
 AND NOT EXISTS
(SELECT * FROM [B_勤怠実績申請F] WITH(NOLOCK)
 WHERE [B_勤怠実績申請F].[企業CD] = [B_応援実績F].[企業CD]
 AND [B_勤怠実績申請F].[年月日] = [B_応援実績F].[年月日]
 AND [B_勤怠実績申請F].[社員CD] = [B_応援実績F].[社員CD]
 AND [B_勤怠実績申請F].[承認ステータス] IN (0, 1)
)
) AS OUEN
 LEFT JOIN [M_店舗] WITH(NOLOCK)
 ON [M_店舗].[企業CD] = :kigyoCode_3
 AND [M_店舗].[店舗CD] = OUEN.tenpoCode
 LEFT JOIN [M_部署] WITH(NOLOCK)
 ON [M_部署].[企業CD] = :kigyoCode_4
 AND [M_部署].[部署CD] = OUEN.bushoCode
 ORDER BY
 targetDate DESC
,ouenTimeF
SQL;
        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindIntValue('kigyoCode_1', $accessData->kigyoCode());
        $stmt->bindIntValue('kigyoCode_2', $accessData->kigyoCode());
        $stmt->bindIntValue('kigyoCode_3', $accessData->kigyoCode());
        $stmt->bindIntValue('kigyoCode_4', $accessData->kigyoCode());
        $stmt->bindIntValue('employeeCode_1', $accessData->employeeCode());
        $stmt->bindIntValue('employeeCode_2', $accessData->employeeCode());
        $stmt->bindStrValue('from_1', $from);
        $stmt->bindStrValue('from_2', $from);
        $stmt->bindStrValue('to_1', $to);
        $stmt->bindStrValue('to_2', $to);

        //複数項目取得
        $list = $stmt->selectArrayData();

        return array_reduce($list, function ($carry, $item) {
            $targetDate = $item['targetDate'];
            if (!array_key_exists($targetDate, $carry)) {
                $carry[$targetDate] = [];
            }
            unset($item['targetDate']);
            $item['tenpoCode'] = intval($item['tenpoCode']);
            $item['bushoCode'] = intval($item['bushoCode']);
            $carry[$targetDate][] = $item;
            return $carry;
        }, []);
    }

    /**
     * [B_応援実績申請F]の削除処理
     *
     * @param AspitAppAccessData $accessData アクセスデータ
     * @param string             $targetDate 対象日付
     * @return int 削除件数
     * @throws AspitDatabaseException DBエラー発生時
     */
    public function deleteOuenApply(AspitAppAccessData $accessData, string $targetDate): int
    {
        //SQL構築
        $sql = <<<SQL
DELETE FROM [B_応援実績申請F]
 WHERE EXISTS
(SELECT * FROM [B_勤怠実績申請F]
 WHERE [B_勤怠実績申請F].[企業CD] = :kigyoCode
 AND [B_勤怠実績申請F].[年月日] = :targetDate
 AND [B_勤怠実績申請F].[社員CD] = :employeeCode
 AND [B_勤怠実績申請F].[承認ステータス] = 0
 AND [B_応援実績申請F].[企業CD] = [B_勤怠実績申請F].[企業CD]
 AND [B_応援実績申請F].[年月日] = [B_勤怠実績申請F].[年月日]
 AND [B_応援実績申請F].[社員CD] = [B_勤怠実績申請F].[社員CD]
 AND [B_応援実績申請F].[申請日時] = [B_勤怠実績申請F].[申請日時]
)
SQL;

        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindIntValue('kigyoCode', $accessData->kigyoCode());
        $stmt->bindStrValue('targetDate', $targetDate);
        $stmt->bindIntValue('employeeCode', $accessData->employeeCode());
        //削除処理
        return $stmt->executeSql();
    }

    /**
     * [B_勤怠実績申請F]の削除処理
     *
     * @param AspitAppAccessData $accessData アクセスデータ
     * @param string             $targetDate 対象日付
     * @return int 削除件数
     * @throws AspitDatabaseException DBエラー発生時
     */
    public function deleteWorkApply(AspitAppAccessData $accessData, string $targetDate): int
    {
        //SQL構築
        $sql = <<<SQL
DELETE FROM [B_勤怠実績申請F]
 WHERE [企業CD] = :kigyoCode
 AND [年月日] = :targetDate
 AND [社員CD] = :employeeCode
 AND [承認ステータス] = 0
SQL;

        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindIntValue('kigyoCode', $accessData->kigyoCode());
        $stmt->bindStrValue('targetDate', $targetDate);
        $stmt->bindIntValue('employeeCode', $accessData->employeeCode());
        //削除処理
        return $stmt->executeSql();
    }

    /**
     * [B_勤怠実績申請F]の登録処理
     *
     * @param AspitAppAccessData $accessData    アクセスデータ
     * @param array              $applyData     申請データ
     * @param string             $applyDateTime 申請日時
     * @return int 登録件数
     * @throws AspitDatabaseException DBエラー発生時
     */
    public function insertWorkApply(AspitAppAccessData $accessData, array $applyData, string $applyDateTime): int
    {
        //SQL構築
        $sql = <<<SQL
INSERT INTO [B_勤怠実績申請F]
([企業CD]
,[年月日]
,[社員CD]
,[申請日時]
,[申請理由]
,[勤務区分]
,[出勤時間]
,[退勤時間]
,[休憩1開始時間]
,[休憩1終了時間]
,[休憩2開始時間]
,[休憩2終了時間]
,[休憩3開始時間]
,[休憩3終了時間]
,[ユーザID]
,[更新日付]
)
 VALUES
(:kigyoCode
,:targetDate
,:employeeCode
,:applyDateTime
,:reason
,:workTypeCode
,:workTimeF
,:workTimeT
,:rest1TimeF
,:rest1TimeT
,:rest2TimeF
,:rest2TimeT
,:rest3TimeF
,:rest3TimeT
,LEFT(:userId, 8)
,REPLACE(CONVERT(VARCHAR,GETDATE(),120),'-','/')
)
SQL;

        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindIntValue('kigyoCode', $accessData->kigyoCode());
        $stmt->bindStrValue('targetDate', $applyData['targetDate']);
        $stmt->bindIntValue('employeeCode', $accessData->employeeCode());
        $stmt->bindStrValue('applyDateTime', $applyDateTime);
        $stmt->bindStrValue('reason', str_replace(',', '，', $applyData['reason']));
        $stmt->bindIntValue('workTypeCode', $applyData['workTypeCode']);
        $stmt->bindStrValue('workTimeF', $applyData['workTimeF']);
        $stmt->bindStrValue('workTimeT', $applyData['workTimeT']);
        $stmt->bindStrValue('rest1TimeF', $applyData['rest1TimeF']);
        $stmt->bindStrValue('rest1TimeT', $applyData['rest1TimeT']);
        $stmt->bindStrValue('rest2TimeF', $applyData['rest2TimeF']);
        $stmt->bindStrValue('rest2TimeT', $applyData['rest2TimeT']);
        $stmt->bindStrValue('rest3TimeF', $applyData['rest3TimeF']);
        $stmt->bindStrValue('rest3TimeT', $applyData['rest3TimeT']);
        $stmt->bindStrValue('userId', $accessData->employeeCode());
        //登録処理
        return $stmt->executeSql();
    }


    /**
     * [B_応援実績申請F]の登録処理
     *
     * @param AspitAppAccessData $accessData    アクセスデータ
     * @param array              $applyData     申請データ
     * @param string             $applyDateTime 申請日時
     * @return int 登録件数
     * @throws AspitDatabaseException DBエラー発生時
     */
    public function insertOuenApply(AspitAppAccessData $accessData, array $applyData, string $applyDateTime): int
    {
        if (empty($applyData['ouen'])) {
            return 0;
        }
        //SQL構築
        $sql = <<<SQL

INSERT INTO [B_応援実績申請F]
([企業CD]
,[年月日]
,[社員CD]
,[申請日時]
,[店舗CD]
,[部署CD]
,[応援開始時間]
,[応援終了時間]
,[実績応援店舗CD]
,[実績応援開始時間]
,[実績応援終了時間]
,[ユーザID]
,[更新日付]
)
 VALUES
(:kigyoCode,:targetDate,:employeeCode,:applyDateTime,:tenpoCode,:bushoCode,:ouenTimeF,:ouenTimeT,:sourceOuenTenpoCode,:sourceOuenTimeF,:sourceOuenTimeT,:userId,REPLACE(CONVERT(VARCHAR,GETDATE(),120),'-','/'))
SQL;
        //SQLのVALUE部は置き換えを行う
        $search = "(:kigyoCode,:targetDate,:employeeCode,:applyDateTime,:tenpoCode,:bushoCode,:ouenTimeF,:ouenTimeT,:sourceOuenTenpoCode,:sourceOuenTimeF,:sourceOuenTimeT,:userId,REPLACE(CONVERT(VARCHAR,GETDATE(),120),'-','/'))";
        $suffixList = [];
        $sqlValueList = [];
        foreach ($applyData['ouen'] as $index => $ouen) {
            $suffix = str_pad((string)$index, 2, '0', STR_PAD_LEFT);
            $suffixList[$index] = $suffix;
            $sqlValueList[] = <<<VALUES
(:kigyoCode_$suffix
,:targetDate_$suffix
,:employeeCode_$suffix
,:applyDateTime_$suffix
,:tenpoCode_$suffix
,:bushoCode_$suffix
,:ouenTimeF_$suffix
,:ouenTimeT_$suffix
,:sourceOuenTenpoCode_$suffix
,:sourceOuenTimeF_$suffix
,:sourceOuenTimeT_$suffix
,LEFT(:userId_$suffix, 8)
,REPLACE(CONVERT(VARCHAR,GETDATE(),120),'-','/')
)
VALUES;
        }
        $sql = str_replace($search, implode(',', $sqlValueList), $sql);

        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        foreach ($applyData['ouen'] as $index => $ouenData) {
            //sourceOuenTenpoCodeとsourceOuenTimeTはアプリバージョン1.0.12の追加パラメータのため、アプリ旧バージョン対応でデフォルト値を設定
            $ouenData += ['sourceOuenTenpoCode' => $ouenData['tenpoCode'], 'sourceOuenTimeT' => $ouenData['ouenTimeT']];

            $suffix = $suffixList[$index];
            $stmt->bindIntValue("kigyoCode_$suffix", $accessData->kigyoCode());
            $stmt->bindStrValue("targetDate_$suffix", $applyData['targetDate']);
            $stmt->bindIntValue("employeeCode_$suffix", $accessData->employeeCode());
            $stmt->bindStrValue("applyDateTime_$suffix", $applyDateTime);
            $stmt->bindIntValue("tenpoCode_$suffix", $ouenData['tenpoCode']);
            $stmt->bindIntValue("bushoCode_$suffix", $ouenData['bushoCode']);
            $stmt->bindStrValue("ouenTimeF_$suffix", $ouenData['ouenTimeF']);
            $stmt->bindStrValue("ouenTimeT_$suffix", $ouenData['ouenTimeT']);
            $stmt->bindIntValue("sourceOuenTenpoCode_$suffix", $ouenData['sourceOuenTenpoCode']);
            $stmt->bindStrValue("sourceOuenTimeF_$suffix", $ouenData['sourceOuenTimeF']);
            $stmt->bindStrValue("sourceOuenTimeT_$suffix", $ouenData['sourceOuenTimeT']);
            $stmt->bindStrValue("userId_$suffix", $accessData->employeeCode());
        }
        //登録処理
        return $stmt->executeSql();
    }

    use GetsudoTrait;
}
