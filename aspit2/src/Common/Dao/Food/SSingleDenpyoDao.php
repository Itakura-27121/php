<?php
/**
 * Aspit
 */
declare(strict_types=1);

namespace App\Common\Dao\Food;

//インポート
use App\Common\Exception\AspitDatabaseException;
use App\Common\Exception\AspitNoRecordException;
use App\Common\Item\AspitItem;

/**
 * 伝票別税種別合計情報取得更新のDAOクラス。
 *
 * @category DataAccessObject
 * @version  Rev 25.2.17   V2A9-868 納品明細書の改正電子帳簿保存法対応（s-1257） 新規作成 by 山下
 */
class SSingleDenpyoDao extends BaseAspitFoodDao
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
     * [SVS_納品明細書k]の伝票別税種別合計情報取得処理。
     *
     * @param string $createDateTime ワークテーブル作成日時
     * @throws AspitDatabaseException DBエラー発生時
     * @throws AspitNoRecordException レコード無し
     */
    public function updateDenpyoData_kigyo(string $createDateTime)
    {
        //伝票別税種別合計情報の取得
        $denpyoSumInfo = $this->selectDenpyoSumInfo_kigyo($createDateTime);
        if ($denpyoSumInfo) {
            //伝票別税種別合計情報の更新
            $denpyoSumInfo = $this->denpyoSumInfo($denpyoSumInfo, false);
            $this->updateDenpyo_kigyo($createDateTime, $denpyoSumInfo);
        }

    }

    /**
     * [SVS_納品明細書k]の伝票別税種別合計情報取得処理。
     *
     * @param string $createDateTime ワークテーブル作成日時
     * @return array 伝票別税種別合計情報
     * @throws AspitDatabaseException DBエラー発生時
     * @throws AspitNoRecordException レコード無し
     */
    private function selectDenpyoSumInfo_kigyo(string $createDateTime): array
    {
        $sql = <<<SQL
SELECT [企業CD]
      ,SUM([合計金額]) AS 合計金額
      ,SUM([合計欄_税抜合計]) AS 合計欄_税抜合計
      ,SUM([合計欄_消費税]) AS 合計欄_消費税
      ,SUM([合計欄_税込合計]) AS 合計欄_税込合計
      ,SUM([合計欄_旧税率_税抜合計]) AS 合計欄_旧税率_税抜合計
      ,SUM([合計欄_旧税率_消費税]) AS 合計欄_旧税率_消費税
      ,SUM([合計欄_旧税率_税込合計]) AS 合計欄_旧税率_税込合計
      ,SUM([合計欄_旧税率_内税込合計]) AS 合計欄_旧税率_内税込合計
      ,MAX(CASE WHEN [合計欄_旧税率_税込合計] = 0 THEN 合計欄_軽減税率_税率値 ELSE 0 END) AS 合計欄_軽減税率_税率値
      ,SUM([合計欄_軽減税率_税抜合計]) AS 合計欄_軽減税率_税抜合計
      ,SUM([合計欄_軽減税率_消費税]) AS 合計欄_軽減税率_消費税
      ,SUM([合計欄_軽減税率_税込合計]) AS 合計欄_軽減税率_税込合計
      ,SUM([合計欄_軽減税率_内税込合計]) AS 合計欄_軽減税率_内税込合計
      ,MAX(CASE WHEN [合計欄_旧税率_税込合計] = 0 THEN 合計欄_標準税率_税率値 ELSE 0 END) AS 合計欄_標準税率_税率値
      ,SUM([合計欄_標準税率_税抜合計]) AS 合計欄_標準税率_税抜合計
      ,SUM([合計欄_標準税率_消費税]) AS 合計欄_標準税率_消費税
      ,SUM([合計欄_標準税率_税込合計]) AS 合計欄_標準税率_税込合計
      ,SUM([合計欄_標準税率_内税込合計]) AS 合計欄_標準税率_内税込合計
      ,SUM([合計欄_非課税合計]) AS 合計欄_非課税合計
      ,[消費税計算方法区分]
      ,[消費税計算方法切替日]
      ,[売上日]
      ,[伝票番号]
      ,[税出力区分]
  FROM [SVJ_納品明細書k_通常伝票] WITH(NOLOCK)
 WHERE [作成日時]   = :createDateTime
   AND [SESSIONID]  = :aspitId
   AND [サーバー名] = :serverName
   AND [行番号]     = 1
 GROUP BY
       [企業CD]
      ,[伝票番号]
      ,[税出力区分]
      ,[消費税計算方法区分]
      ,[消費税計算方法切替日]
      ,[売上日]
      ,[合計欄_軽減税率_税率値]
      ,[合計欄_標準税率_税率値]
SQL;
        $stmt = $this->prepare($sql);
        $stmt->bindStrValue('createDateTime', $createDateTime);
        $stmt->bindStrValue('aspitId', $this->getAspitID());
        $stmt->bindStrValue('serverName', gethostname());
        return $stmt->selectFirstRow();

    }

    /**
     * 伝票別税種別合計情の内容を配列にいれる
     *
     * @param array $denpyoSumInfo 伝票別税種別合計情報
     * @param bool  $isShiiresaki  true:仕入先、false:企業
     * @return array 伝票別税種別合計情報
     */
    public function denpyoSumInfo(array $denpyoSumInfo, bool $isShiiresaki): array
    {
        //1：合計行、2：旧税率、3：軽減/標準/非課税
        $tempInfo = [
            '合計欄_左_ラベル_1'  => '',
            '合計欄_左_ラベル_2'  => '',
            '合計欄_左_ラベル_3'  => '',
            '合計欄_左_ラベル_4'  => '',
            '合計欄_左_金額_1' => '0',
            '合計欄_左_金額_2' => '0',
            '合計欄_左_金額_3' => '0',
            '合計欄_左_金額_4' => '0',
            '合計欄_中_ラベル_1'  => '',
            '合計欄_中_ラベル_2'  => '',
            '合計欄_中_ラベル_3'  => '',
            '合計欄_中_ラベル_4'  => '',
            '合計欄_中_金額_1' => '0',
            '合計欄_中_金額_2' => '0',
            '合計欄_中_金額_3' => '0',
            '合計欄_中_金額_4' => '0',
            '合計欄_右_ラベル_1'  => '',
            '合計欄_右_ラベル_2'  => '',
            '合計欄_右_ラベル_3'  => '',
            '合計欄_右_ラベル_4'  => '',
            '合計欄_右_金額_1' => '0',
            '合計欄_右_金額_2' => '0',
            '合計欄_右_金額_3' => '0',
            '合計欄_右_金額_4' => '0',
        ];

        $index = 1;
        if ($denpyoSumInfo['税出力区分'] === '1') {
            //[M_企業仕入先].[消費得字計算区分]が伝票単位
            $tempInfo["合計欄_左_ラベル_{$index}"] = '税抜合計';
            $tempInfo["合計欄_左_金額_{$index}"] = $denpyoSumInfo['合計欄_税抜合計'];
            $tempInfo["合計欄_中_ラベル_{$index}"] = '消費税';
            $tempInfo["合計欄_中_金額_{$index}"] = $denpyoSumInfo['合計欄_消費税'];
            $tempInfo["合計欄_右_ラベル_{$index}"] = '税込合計';
            $tempInfo["合計欄_右_金額_{$index}"] = $denpyoSumInfo['合計欄_税込合計'];
            $index++;
            if ($denpyoSumInfo['合計欄_旧税率_税込合計'] !== '0') {
                $tempInfo["合計欄_左_ラベル_{$index}"] = '旧税率対象合計';
                $tempInfo["合計欄_左_金額_{$index}"] = $denpyoSumInfo['合計欄_旧税率_税抜合計'];
                $tempInfo["合計欄_中_ラベル_{$index}"] = '旧税率消費税';
                $tempInfo["合計欄_中_金額_{$index}"] = $denpyoSumInfo['合計欄_旧税率_消費税'];
                $tempInfo["合計欄_右_ラベル_{$index}"] = '旧税率税込合計';
                $tempInfo["合計欄_右_金額_{$index}"] = $denpyoSumInfo['合計欄_旧税率_税込合計'];
                $index++;
            }
            if ($denpyoSumInfo['合計欄_軽減税率_税込合計'] !== '0') {
                $tempInfo["合計欄_左_ラベル_{$index}"] = (int)$denpyoSumInfo['合計欄_軽減税率_税率値'] . '%対象合計';
                $tempInfo["合計欄_左_金額_{$index}"] = $denpyoSumInfo['合計欄_軽減税率_税抜合計'];
                $tempInfo["合計欄_中_ラベル_{$index}"] = (int)$denpyoSumInfo['合計欄_軽減税率_税率値'] . '%対象消費税';
                $tempInfo["合計欄_中_金額_{$index}"] = $denpyoSumInfo['合計欄_軽減税率_消費税'];
                $tempInfo["合計欄_右_ラベル_{$index}"] = (int)$denpyoSumInfo['合計欄_軽減税率_税率値'] . '%税込合計';
                $tempInfo["合計欄_右_金額_{$index}"] = $denpyoSumInfo['合計欄_軽減税率_税込合計'];
                $index++;
            }
            if ($denpyoSumInfo['合計欄_標準税率_税込合計'] !== '0') {
                $tempInfo["合計欄_左_ラベル_{$index}"] = (int)$denpyoSumInfo['合計欄_標準税率_税率値'] . '%対象合計';
                $tempInfo["合計欄_左_金額_{$index}"] = $denpyoSumInfo['合計欄_標準税率_税抜合計'];
                $tempInfo["合計欄_中_ラベル_{$index}"] = (int)$denpyoSumInfo['合計欄_標準税率_税率値'] . '%対象消費税';
                $tempInfo["合計欄_中_金額_{$index}"] = $denpyoSumInfo['合計欄_標準税率_消費税'];
                $tempInfo["合計欄_右_ラベル_{$index}"] = (int)$denpyoSumInfo['合計欄_標準税率_税率値'] . '%税込合計';
                $tempInfo["合計欄_右_金額_{$index}"] = $denpyoSumInfo['合計欄_標準税率_税込合計'];
                $index++;
            }
            if ($denpyoSumInfo['合計欄_非課税合計'] !== '0') {
                $tempInfo["合計欄_左_ラベル_{$index}"] = '非課税';
                $tempInfo["合計欄_左_金額_{$index}"] = $denpyoSumInfo['合計欄_非課税合計'];
            }
        } elseif ($denpyoSumInfo['消費税計算方法切替日'] > $isShiiresaki ? $denpyoSumInfo['売上日'] : $denpyoSumInfo['精算仕入日']) {
            //インボイス非対応
            $tempInfo["合計欄_右_ラベル_{$index}"] = '合計金額';
            $tempInfo["合計欄_右_金額_{$index}"] = $denpyoSumInfo['合計金額'];
            $index++;
            if ($denpyoSumInfo['合計欄_旧税率_内税込合計'] !== '0') {
                $tempInfo["合計欄_右_ラベル_{$index}"] = '旧税率合計金額';
                $tempInfo["合計欄_右_金額_{$index}"] = $denpyoSumInfo['合計欄_旧税率_内税込合計'];
                $index++;
            }
            if ($denpyoSumInfo['合計欄_軽減税率_内税込合計'] !== '0') {
                $tempInfo["合計欄_右_ラベル_{$index}"] = (int)$denpyoSumInfo['合計欄_軽減税率_税率値'] . '%合計金額';
                $tempInfo["合計欄_右_金額_{$index}"] = $denpyoSumInfo['合計欄_軽減税率_内税込合計'];
                $index++;
            }
            if ($denpyoSumInfo['合計欄_標準税率_内税込合計'] !== '0') {
                $tempInfo["合計欄_右_ラベル_{$index}"] = (int)$denpyoSumInfo['合計欄_標準税率_税率値'] . '%合計金額';
                $tempInfo["合計欄_右_金額_{$index}"] = $denpyoSumInfo['合計欄_標準税率_内税込合計'];
                $index++;
            }
            if ($denpyoSumInfo['合計欄_非課税合計'] !== '0') {
                $tempInfo["合計欄_右_ラベル_{$index}"] = '非課税';
                $tempInfo["合計欄_右_金額_{$index}"] = $denpyoSumInfo['合計欄_非課税合計'];
            }
        } elseif ($denpyoSumInfo['消費税計算方法区分'] === '1') {
            //インボイス対応後、税抜計算
            $tempInfo["合計欄_右_ラベル_{$index}"] = '税抜合計';
            $tempInfo["合計欄_右_金額_{$index}"] = $denpyoSumInfo['合計欄_税抜合計'];
            $index++;
            if ($denpyoSumInfo['合計欄_旧税率_税抜合計'] !== '0') {
                $tempInfo["合計欄_右_ラベル_{$index}"] = '旧税率税抜合計';
                $tempInfo["合計欄_右_金額_{$index}"] = $denpyoSumInfo['合計欄_旧税率_税抜合計'];
                $index++;
            }
            if ($denpyoSumInfo['合計欄_軽減税率_税抜合計'] !== '0') {
                $tempInfo["合計欄_右_ラベル_{$index}"] = (int)$denpyoSumInfo['合計欄_軽減税率_税率値'] . '%税抜合計';
                $tempInfo["合計欄_右_金額_{$index}"] = $denpyoSumInfo['合計欄_軽減税率_税抜合計'];
                $index++;
            }
            if ($denpyoSumInfo['合計欄_標準税率_税抜合計'] !== '0') {
                $tempInfo["合計欄_右_ラベル_{$index}"] = (int)$denpyoSumInfo['合計欄_標準税率_税率値'] . '%税抜合計';
                $tempInfo["合計欄_右_金額_{$index}"] = $denpyoSumInfo['合計欄_標準税率_税抜合計'];
                $index++;
            }
            if ($denpyoSumInfo['合計欄_非課税合計'] !== '0') {
                $tempInfo["合計欄_右_ラベル_{$index}"] = '非課税';
                $tempInfo["合計欄_右_金額_{$index}"] = $denpyoSumInfo['合計欄_非課税合計'];
            }
        } else {
            //インボイス対応後、税込計算
            $tempInfo["合計欄_右_ラベル_{$index}"] = '税込合計';
            $tempInfo["合計欄_右_金額_{$index}"] = $denpyoSumInfo['合計欄_税込合計'];
            $index++;
            if ($denpyoSumInfo['合計欄_旧税率_税込合計'] !== '0') {
                $tempInfo["合計欄_右_ラベル_{$index}"] = '旧税率税込合計';
                $tempInfo["合計欄_右_金額_{$index}"] = $denpyoSumInfo['合計欄_旧税率_税込合計'];
                $index++;
            }
            if ($denpyoSumInfo['合計欄_軽減税率_税込合計'] !== '0') {
                $tempInfo["合計欄_右_ラベル_{$index}"] = (int)$denpyoSumInfo['合計欄_軽減税率_税率値'] . '%税込合計';
                $tempInfo["合計欄_右_金額_{$index}"] = $denpyoSumInfo['合計欄_軽減税率_税込合計'];
                $index++;
            }
            if ($denpyoSumInfo['合計欄_標準税率_税込合計'] !== '0') {
                $tempInfo["合計欄_右_ラベル_{$index}"] = (int)$denpyoSumInfo['合計欄_標準税率_税率値'] . '%税込合計';
                $tempInfo["合計欄_右_金額_{$index}"] = $denpyoSumInfo['合計欄_標準税率_税込合計'];
                $index++;
            }
            if ($denpyoSumInfo['合計欄_非課税合計'] !== '0') {
                $tempInfo["合計欄_右_ラベル_{$index}"] = '非課税';
                $tempInfo["合計欄_右_金額_{$index}"] = $denpyoSumInfo['合計欄_非課税合計'];
            }
        }
        return $tempInfo;
    }

    /**
     * [SVS_納品明細書k]の更新処理。
     *
     * @param string $createDateTime ワークテーブル作成日時
     * @param array  $denpyoSumInfo  伝票別税種別合計情報
     * @throws AspitDatabaseException DBエラー発生時
     */
    private function updateDenpyo_kigyo(string $createDateTime, array $denpyoSumInfo)
    {
        //SQL構築
        $sql = <<<SQL
UPDATE [SVS_納品明細書k]
   SET [合計欄_左_ラベル_1] = :leftLabel_1
      ,[合計欄_左_ラベル_2] = :leftLabel_2
      ,[合計欄_左_ラベル_3] = :leftLabel_3
      ,[合計欄_左_ラベル_4] = :leftLabel_4
      ,[合計欄_左_金額_1] = :leftMoney_1
      ,[合計欄_左_金額_2] = :leftMoney_2
      ,[合計欄_左_金額_3] = :leftMoney_3
      ,[合計欄_左_金額_4] = :leftMoney_4
      ,[合計欄_中_ラベル_1] = :centerLabel_1
      ,[合計欄_中_ラベル_2] = :centerLabel_2
      ,[合計欄_中_ラベル_3] = :centerLabel_3
      ,[合計欄_中_ラベル_4] = :centerLabel_4
      ,[合計欄_中_金額_1] = :centerMoney_1
      ,[合計欄_中_金額_2] = :centerMoney_2
      ,[合計欄_中_金額_3] = :centerMoney_3
      ,[合計欄_中_金額_4] = :centerMoney_4
      ,[合計欄_右_ラベル_1] = :rightLabel_1
      ,[合計欄_右_ラベル_2] = :rightLabel_2
      ,[合計欄_右_ラベル_3] = :rightLabel_3
      ,[合計欄_右_ラベル_4] = :rightLabel_4
      ,[合計欄_右_金額_1] = :rightMoney_1
      ,[合計欄_右_金額_2] = :rightMoney_2
      ,[合計欄_右_金額_3] = :rightMoney_3
      ,[合計欄_右_金額_4] = :rightMoney_4
 WHERE [作成日時]   = :createDateTime
   AND [SESSIONID]  = :aspitId
   AND [企業CD]     = :kigyoCode
   AND [伝票番号]   = :denpyoNumber
SQL;

        $stmt = $this->prepare($sql);
        $stmt->bindStrValue('leftLabel_1', $denpyoSumInfo['合計欄_左_ラベル_1']);
        $stmt->bindStrValue('leftLabel_2', $denpyoSumInfo['合計欄_左_ラベル_2']);
        $stmt->bindStrValue('leftLabel_3', $denpyoSumInfo['合計欄_左_ラベル_3']);
        $stmt->bindStrValue('leftLabel_4', $denpyoSumInfo['合計欄_左_ラベル_4']);
        $stmt->bindDecValue('leftMoney_1', $denpyoSumInfo['合計欄_左_金額_1']);
        $stmt->bindDecValue('leftMoney_2', $denpyoSumInfo['合計欄_左_金額_2']);
        $stmt->bindDecValue('leftMoney_3', $denpyoSumInfo['合計欄_左_金額_3']);
        $stmt->bindDecValue('leftMoney_4', $denpyoSumInfo['合計欄_左_金額_4']);
        $stmt->bindStrValue('centerLabel_1', $denpyoSumInfo['合計欄_中_ラベル_1']);
        $stmt->bindStrValue('centerLabel_2', $denpyoSumInfo['合計欄_中_ラベル_2']);
        $stmt->bindStrValue('centerLabel_3', $denpyoSumInfo['合計欄_中_ラベル_3']);
        $stmt->bindStrValue('centerLabel_4', $denpyoSumInfo['合計欄_中_ラベル_4']);
        $stmt->bindDecValue('centerMoney_1', $denpyoSumInfo['合計欄_中_金額_1']);
        $stmt->bindDecValue('centerMoney_2', $denpyoSumInfo['合計欄_中_金額_2']);
        $stmt->bindDecValue('centerMoney_3', $denpyoSumInfo['合計欄_中_金額_3']);
        $stmt->bindDecValue('centerMoney_4', $denpyoSumInfo['合計欄_中_金額_4']);
        $stmt->bindStrValue('rightLabel_1', $denpyoSumInfo['合計欄_右_ラベル_1']);
        $stmt->bindStrValue('rightLabel_2', $denpyoSumInfo['合計欄_右_ラベル_2']);
        $stmt->bindStrValue('rightLabel_3', $denpyoSumInfo['合計欄_右_ラベル_3']);
        $stmt->bindStrValue('rightLabel_4', $denpyoSumInfo['合計欄_右_ラベル_4']);
        $stmt->bindDecValue('rightMoney_1', $denpyoSumInfo['合計欄_右_金額_1']);
        $stmt->bindDecValue('rightMoney_2', $denpyoSumInfo['合計欄_右_金額_2']);
        $stmt->bindDecValue('rightMoney_3', $denpyoSumInfo['合計欄_右_金額_3']);
        $stmt->bindDecValue('rightMoney_4', $denpyoSumInfo['合計欄_右_金額_4']);
        $stmt->bindStrValue('createDateTime', $createDateTime);
        $stmt->bindStrValue('aspitId', $this->getAspitID());
        $stmt->bindIntValue('kigyoCode', $denpyoSumInfo['企業CD']);
        $stmt->bindIntValue('denpyoNumber', $denpyoSumInfo['伝票番号']);
        //SQL実行
        $stmt->executeSql();
    }

    /**
     * [SVJ_納品明細書k_通常伝票]の伝票別税種別合計情報取得処理。
     *
     * @param string $createDateTime ワークテーブル作成日時
     * @throws AspitDatabaseException DBエラー発生時
     * @throws AspitNoRecordException レコード無し
     */
    public function updateDenpyoData_shiiresaki(string $createDateTime)
    {
        //伝票別税種別合計情報の取得
        $denpyoSumInfo = $this->selectDenpyoSumInfo_shiiresaki($createDateTime);
        if ($denpyoSumInfo) {
            //伝票別税種別合計情報の更新
            $denpyoSumInfo = $this->denpyoSumInfo($denpyoSumInfo, true);
            $this->updateDenpyo_shiiresaki($createDateTime, $denpyoSumInfo);
        }

    }

    /**
     * [SVJ_納品明細書k_通常伝票]の伝票別税種別合計情報取得処理。
     *
     * @param string $createDateTime ワークテーブル作成日時
     * @return array 伝票別税種別合計情報
     * @throws AspitDatabaseException DBエラー発生時
     * @throws AspitNoRecordException レコード無し
     */
    private function selectDenpyoSumInfo_shiiresaki(string $createDateTime): array
    {
        $sql = <<<SQL
SELECT [企業CD]
      ,SUM([合計金額]) AS 合計金額
      ,SUM([合計欄_税抜合計]) AS 合計欄_税抜合計
      ,SUM([合計欄_消費税]) AS 合計欄_消費税
      ,SUM([合計欄_税込合計]) AS 合計欄_税込合計
      ,SUM([合計欄_旧税率_税抜合計]) AS 合計欄_旧税率_税抜合計
      ,SUM([合計欄_旧税率_消費税]) AS 合計欄_旧税率_消費税
      ,SUM([合計欄_旧税率_税込合計]) AS 合計欄_旧税率_税込合計
      ,SUM([合計欄_旧税率_内税込合計]) AS 合計欄_旧税率_内税込合計
      ,MAX(CASE WHEN [合計欄_旧税率_税込合計] = 0 THEN 合計欄_軽減税率_税率値 ELSE 0 END) AS 合計欄_軽減税率_税率値
      ,SUM([合計欄_軽減税率_税抜合計]) AS 合計欄_軽減税率_税抜合計
      ,SUM([合計欄_軽減税率_消費税]) AS 合計欄_軽減税率_消費税
      ,SUM([合計欄_軽減税率_税込合計]) AS 合計欄_軽減税率_税込合計
      ,SUM([合計欄_軽減税率_内税込合計]) AS 合計欄_軽減税率_内税込合計
      ,MAX(CASE WHEN [合計欄_旧税率_税込合計] = 0 THEN 合計欄_標準税率_税率値 ELSE 0 END) AS 合計欄_標準税率_税率値
      ,SUM([合計欄_標準税率_税抜合計]) AS 合計欄_標準税率_税抜合計
      ,SUM([合計欄_標準税率_消費税]) AS 合計欄_標準税率_消費税
      ,SUM([合計欄_標準税率_税込合計]) AS 合計欄_標準税率_税込合計
      ,SUM([合計欄_標準税率_内税込合計]) AS 合計欄_標準税率_内税込合計
      ,SUM([合計欄_非課税合計]) AS 合計欄_非課税合計
      ,[消費税計算方法区分]
      ,[消費税計算方法切替日]
      ,[売上日]
      ,[伝票番号]
      ,[税出力区分]
  FROM [SVJ_納品明細書k_通常伝票] WITH(NOLOCK)
 WHERE [作成日時]   = :createDateTime
   AND [SESSIONID]  = :aspitId
   AND [サーバー名] = :serverName
   AND [行番号]     = 1
 GROUP BY
       [企業CD]
      ,[伝票番号]
      ,[税出力区分]
      ,[消費税計算方法区分]
      ,[消費税計算方法切替日]
      ,[売上日]
      ,[合計欄_軽減税率_税率値]
      ,[合計欄_標準税率_税率値]
SQL;
        $stmt = $this->prepare($sql);
        $stmt->bindStrValue('createDateTime', $createDateTime);
        $stmt->bindStrValue('aspitId', $this->getAspitID());
        $stmt->bindStrValue('serverName', gethostname());
        return $stmt->selectFirstRow();

    }

    /**
     * [SVJ_納品明細書k_通常伝票]の更新処理。
     *
     * @param string $createDateTime ワークテーブル作成日時
     * @param array  $denpyoSumInfo  伝票別税種別合計情報
     * @throws AspitDatabaseException DBエラー発生時
     */
    private function updateDenpyo_shiiresaki(string $createDateTime, array $denpyoSumInfo)
    {
        //SQL構築
        $sql = <<<SQL
UPDATE [SVJ_納品明細書k_通常伝票]
   SET [合計欄_左_ラベル_1] = :leftLabel_1
      ,[合計欄_左_ラベル_2] = :leftLabel_2
      ,[合計欄_左_ラベル_3] = :leftLabel_3
      ,[合計欄_左_ラベル_4] = :leftLabel_4
      ,[合計欄_左_金額_1] = :leftMoney_1
      ,[合計欄_左_金額_2] = :leftMoney_2
      ,[合計欄_左_金額_3] = :leftMoney_3
      ,[合計欄_左_金額_4] = :leftMoney_4
      ,[合計欄_中_ラベル_1] = :centerLabel_1
      ,[合計欄_中_ラベル_2] = :centerLabel_2
      ,[合計欄_中_ラベル_3] = :centerLabel_3
      ,[合計欄_中_ラベル_4] = :centerLabel_4
      ,[合計欄_中_金額_1] = :centerMoney_1
      ,[合計欄_中_金額_2] = :centerMoney_2
      ,[合計欄_中_金額_3] = :centerMoney_3
      ,[合計欄_中_金額_4] = :centerMoney_4
      ,[合計欄_右_ラベル_1] = :rightLabel_1
      ,[合計欄_右_ラベル_2] = :rightLabel_2
      ,[合計欄_右_ラベル_3] = :rightLabel_3
      ,[合計欄_右_ラベル_4] = :rightLabel_4
      ,[合計欄_右_金額_1] = :rightMoney_1
      ,[合計欄_右_金額_2] = :rightMoney_2
      ,[合計欄_右_金額_3] = :rightMoney_3
      ,[合計欄_右_金額_4] = :rightMoney_4
 WHERE [作成日時]   = :createDateTime
   AND [SESSIONID]  = :aspitId
   AND [サーバー名] = :serverName
   AND [企業CD]     = :kigyoCode
   AND [伝票番号]   = :denpyoNumber
SQL;
        $stmt = $this->prepare($sql);
        $stmt->bindStrValue('leftLabel_1', $denpyoSumInfo['合計欄_左_ラベル_1']);
        $stmt->bindStrValue('leftLabel_2', $denpyoSumInfo['合計欄_左_ラベル_2']);
        $stmt->bindStrValue('leftLabel_3', $denpyoSumInfo['合計欄_左_ラベル_3']);
        $stmt->bindStrValue('leftLabel_4', $denpyoSumInfo['合計欄_左_ラベル_4']);
        $stmt->bindDecValue('leftMoney_1', $denpyoSumInfo['合計欄_左_金額_1']);
        $stmt->bindDecValue('leftMoney_2', $denpyoSumInfo['合計欄_左_金額_2']);
        $stmt->bindDecValue('leftMoney_3', $denpyoSumInfo['合計欄_左_金額_3']);
        $stmt->bindDecValue('leftMoney_4', $denpyoSumInfo['合計欄_左_金額_4']);
        $stmt->bindStrValue('centerLabel_1', $denpyoSumInfo['合計欄_中_ラベル_1']);
        $stmt->bindStrValue('centerLabel_2', $denpyoSumInfo['合計欄_中_ラベル_2']);
        $stmt->bindStrValue('centerLabel_3', $denpyoSumInfo['合計欄_中_ラベル_3']);
        $stmt->bindStrValue('centerLabel_4', $denpyoSumInfo['合計欄_中_ラベル_4']);
        $stmt->bindDecValue('centerMoney_1', $denpyoSumInfo['合計欄_中_金額_1']);
        $stmt->bindDecValue('centerMoney_2', $denpyoSumInfo['合計欄_中_金額_2']);
        $stmt->bindDecValue('centerMoney_3', $denpyoSumInfo['合計欄_中_金額_3']);
        $stmt->bindDecValue('centerMoney_4', $denpyoSumInfo['合計欄_中_金額_4']);
        $stmt->bindStrValue('rightLabel_1', $denpyoSumInfo['合計欄_右_ラベル_1']);
        $stmt->bindStrValue('rightLabel_2', $denpyoSumInfo['合計欄_右_ラベル_2']);
        $stmt->bindStrValue('rightLabel_3', $denpyoSumInfo['合計欄_右_ラベル_3']);
        $stmt->bindStrValue('rightLabel_4', $denpyoSumInfo['合計欄_右_ラベル_4']);
        $stmt->bindDecValue('rightMoney_1', $denpyoSumInfo['合計欄_右_金額_1']);
        $stmt->bindDecValue('rightMoney_2', $denpyoSumInfo['合計欄_右_金額_2']);
        $stmt->bindDecValue('rightMoney_3', $denpyoSumInfo['合計欄_右_金額_3']);
        $stmt->bindDecValue('rightMoney_4', $denpyoSumInfo['合計欄_右_金額_4']);
        $stmt->bindStrValue('createDateTime', $createDateTime);
        $stmt->bindStrValue('aspitId', $this->getAspitID());
        $stmt->bindStrValue('serverName', gethostname());
        $stmt->bindIntValue('kigyoCode', $denpyoSumInfo['企業CD']);
        $stmt->bindIntValue('denpyoNumber', $denpyoSumInfo['伝票番号']);
        //SQL実行
        $stmt->executeSql();
    }
}
