<?php

namespace App\Controller\Food\AppApi\Dao;

use App\Common\Dao\BaseAspitDao;
use App\Common\Dao\Food\Kintai\KintaiMasterDao;
use App\Common\Enum\ConnectionNo;
use App\Common\Enum\Food\FcMode;
use App\Common\Exception\AspitDatabaseException;
use App\Common\Exception\AspitDatabaseUnexpectedException;
use App\Common\Exception\AspitNoRecordException;
use App\Common\Item\AspitAppAccessData;
use App\Common\Item\AspitItem;
use App\Common\Item\Food\Kintai\KintaiMaster;
use App\Controller\Food\Kintai\Dao\Tbf010Dao;

/**
 * モバイルアプリ用APIの勤怠申請画面関連用のDAOクラス。
 *
 * ApplyWorkControllerから呼ばれる想定
 *
 * @category DataAccessObject
 * @version  Rev 21.7.29  V2A9-243 勤怠シフトアプリの開発 by 吉村
 */
class ApplyWorkDao extends BaseAspitDao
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
     * 勤怠マスタの取得処理。
     *
     * @param string $kigyoCode 企業CD
     * @param string $tenpoCode 店舗CD
     * @return KintaiMaster 勤怠マスタのレコードデータ
     * @throws AspitDatabaseException DBエラー発生時
     */
    public function selectKintaiMaster(string $kigyoCode, string $tenpoCode): KintaiMaster
    {
        $dao = new KintaiMasterDao($this->info);
        $array = $dao->selectTmpKintaiMaster($kigyoCode, [$tenpoCode]);
        return $array[$tenpoCode];
    }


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
            $result[] = $stmt->selectArrayData();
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

        return ($setting['社員区分'] !== "0") && ($setting['半休表示'] !== "1");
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
            $result[] = ['tenpoCode' => $key, 'tenpoName' => $value];
        }
        return $result;
    }

    /**
     * 応援先部署リスト取得処理。
     *
     * @param string $kigyoCode 企業CD
     * @param array  $tenpoList 応援先店舗リスト
     * @return array 応援先部署リスト
     * @throws AspitDatabaseException DBエラー発生時
     */
    public function selectOuenSakiBushoList(string $kigyoCode, array $tenpoList): array
    {
        //SQL構築
        /** @noinspection SqlResolve */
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
 (SELECT [企業CD],[店舗CD] FROM [M_店舗] WHERE [企業CD] = :kigyoCode AND [店舗CD] IN (:tenpoCode)) AS 抽出店舗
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
        $stmt->bindIntValue('kigyoCode', $kigyoCode);
        foreach ($tenpoList as $tenpo) {
            $list[] = ':tenpoCode_' . $tenpo['tenpoCode'];
            $stmt->bindIntValue('tenpoCode_' . $tenpo['tenpoCode'], $tenpo['tenpoCode']);
        }

        //複数項目取得
        return $stmt->selectArrayData();
    }
}
