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
 * 納品明細書出力用のDAOクラス。
 *
 * 納品明細書を出力する機能で利用
 * 伝票別税種別合計情報の取得更新処理
 * 使用例）
 * $dao = new NouhinMeisaiDao($this->info);
 * $data = $dao->updateDenpyoInvoiceTaxTotalData_kigyo($createDateTime);
 * 電子帳簿伝票から伝票別税種別合計情報を取得処理
 * 使用例）
 * $dao = new NouhinMeisaiDao($this->info);
 * $data = $dao->selectDenshiChoboInvoiceTaxTotalData_kigyo($denpyoNo,$historyNo);
 *
 * @category DataAccessObject
 * @version  Rev 25.2.17   V2A9-868 納品明細書の改正電子帳簿保存法対応（s-1257） 新規作成 by 山下
 */
class NouhinMeisaiDao extends BaseAspitFoodDao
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

    //region [SVS_納品明細書k]の伝票別税種別合計情報取得更新処理(企業)

    /**
     * [SVS_納品明細書k]の伝票別税種別合計情報取得更新処理。
     *
     * @param string $createDateTime ワークテーブル作成日時
     * @throws AspitDatabaseException DBエラー発生時
     * @throws AspitNoRecordException レコード無し
     */
    public function updateDenpyoInvoiceTaxTotalData_kigyo(string $createDateTime)
    {
        //伝票別税種別合計情報の取得

        $denpyoSumInfo = $this->selectDenpyoSumInfo_kigyo($createDateTime);
        if ($denpyoSumInfo) {
            //伝票別税種別合計情報を元に、ワークテーブル登録用伝票別税種別合計情報を取得
            $denpyoSumInfo = $this->convertToDenpyoSumInfoForWT($denpyoSumInfo, false)
                + [
                    '企業CD'   => $denpyoSumInfo['企業CD'],
                    '伝票番号' => $denpyoSumInfo['伝票番号'],
                ];
            //伝票別税種別合計情報を更新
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
      ,[伝票番号]
      ,[税出力区分]
      ,[消費税計算方法区分]
      ,[消費税計算方法切替日]
      ,[旧税率ﾌﾗｸﾞ]
      ,[精算仕入日]
      ,SUM([店舗伝票合計金額]) AS 合計金額
      ,SUM([合計欄_税抜合計]) AS 合計欄_税抜合計
      ,SUM([合計欄_消費税]) AS 合計欄_消費税
      ,SUM([合計欄_税込合計]) AS 合計欄_税込合計
      ,SUM([合計欄_旧税率_税抜合計]) AS 合計欄_旧税率_税抜合計
      ,SUM([合計欄_旧税率_消費税]) AS 合計欄_旧税率_消費税
      ,SUM([合計欄_旧税率_税込合計]) AS 合計欄_旧税率_税込合計
      ,SUM([合計欄_旧税率_内税込合計]) AS 合計欄_旧税率_内税込合計
      ,SUM([合計欄_軽減税率_税率値]) AS 合計欄_軽減税率_税率値
      ,SUM([合計欄_軽減税率_税抜合計]) AS 合計欄_軽減税率_税抜合計
      ,SUM([合計欄_軽減税率_消費税]) AS 合計欄_軽減税率_消費税
      ,SUM([合計欄_軽減税率_税込合計]) AS 合計欄_軽減税率_税込合計
      ,SUM([合計欄_軽減税率_内税込合計]) AS 合計欄_軽減税率_内税込合計
      ,SUM([合計欄_標準税率_税率値]) AS 合計欄_標準税率_税率値
      ,SUM([合計欄_標準税率_税抜合計]) AS 合計欄_標準税率_税抜合計
      ,SUM([合計欄_標準税率_消費税]) AS 合計欄_標準税率_消費税
      ,SUM([合計欄_標準税率_税込合計]) AS 合計欄_標準税率_税込合計
      ,SUM([合計欄_標準税率_内税込合計]) AS 合計欄_標準税率_内税込合計
      ,SUM([合計欄_非課税合計]) AS 合計欄_非課税合計
  FROM [SVS_納品明細書k] WITH(NOLOCK)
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
      ,[旧税率ﾌﾗｸﾞ]
      ,[精算仕入日]
SQL;
        $stmt = $this->prepare($sql);
        $stmt->bindStrValue('createDateTime', $createDateTime);
        $stmt->bindStrValue('aspitId', $this->getAspitID());
        $stmt->bindStrValue('serverName', gethostname());
        return $stmt->selectFirstRow();

    }

    /**
     * 伝票別税種別合計情報を元に、ワークテーブル登録用伝票別税種別合計情報を作成して返却する
     *
     * @param array $denpyoSumInfo 伝票別税種別合計情報
     * @param bool  $isShiiresaki  true:仕入先、false:企業
     * @return array ワークテーブル登録用伝票別税種別合計情報
     */
    private function convertToDenpyoSumInfoForWT(array $denpyoSumInfo, bool $isShiiresaki): array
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
            $tempInfo["合計欄_左_ラベル_$index"] = '税抜合計';
            $tempInfo["合計欄_左_金額_$index"] = $denpyoSumInfo['合計欄_税抜合計'];
            $tempInfo["合計欄_中_ラベル_$index"] = '消費税';
            $tempInfo["合計欄_中_金額_$index"] = $denpyoSumInfo['合計欄_消費税'];
            $tempInfo["合計欄_右_ラベル_$index"] = '税込合計';
            $tempInfo["合計欄_右_金額_$index"] = $denpyoSumInfo['合計欄_税込合計'];
            $index++;
            if ($denpyoSumInfo['合計欄_旧税率_税込合計'] !== '0') {
                $tempInfo["合計欄_左_ラベル_$index"] = '旧税率対象合計';
                $tempInfo["合計欄_左_金額_$index"] = $denpyoSumInfo['合計欄_旧税率_税抜合計'];
                $tempInfo["合計欄_中_ラベル_$index"] = '旧税率消費税';
                $tempInfo["合計欄_中_金額_$index"] = $denpyoSumInfo['合計欄_旧税率_消費税'];
                $tempInfo["合計欄_右_ラベル_$index"] = '旧税率税込合計';
                $tempInfo["合計欄_右_金額_$index"] = $denpyoSumInfo['合計欄_旧税率_税込合計'];
                $index++;
            }
            if ($denpyoSumInfo['合計欄_軽減税率_税込合計'] !== '0') {
                $tempInfo["合計欄_左_ラベル_$index"] = (int)$denpyoSumInfo['合計欄_軽減税率_税率値'] . '%対象合計';
                $tempInfo["合計欄_左_金額_$index"] = $denpyoSumInfo['合計欄_軽減税率_税抜合計'];
                $tempInfo["合計欄_中_ラベル_$index"] = (int)$denpyoSumInfo['合計欄_軽減税率_税率値'] . '%対象消費税';
                $tempInfo["合計欄_中_金額_$index"] = $denpyoSumInfo['合計欄_軽減税率_消費税'];
                $tempInfo["合計欄_右_ラベル_$index"] = (int)$denpyoSumInfo['合計欄_軽減税率_税率値'] . '%税込合計';
                $tempInfo["合計欄_右_金額_$index"] = $denpyoSumInfo['合計欄_軽減税率_税込合計'];
                $index++;
            }
            if ($denpyoSumInfo['合計欄_標準税率_税込合計'] !== '0') {
                $tempInfo["合計欄_左_ラベル_$index"] = (int)$denpyoSumInfo['合計欄_標準税率_税率値'] . '%対象合計';
                $tempInfo["合計欄_左_金額_$index"] = $denpyoSumInfo['合計欄_標準税率_税抜合計'];
                $tempInfo["合計欄_中_ラベル_$index"] = (int)$denpyoSumInfo['合計欄_標準税率_税率値'] . '%対象消費税';
                $tempInfo["合計欄_中_金額_$index"] = $denpyoSumInfo['合計欄_標準税率_消費税'];
                $tempInfo["合計欄_右_ラベル_$index"] = (int)$denpyoSumInfo['合計欄_標準税率_税率値'] . '%税込合計';
                $tempInfo["合計欄_右_金額_$index"] = $denpyoSumInfo['合計欄_標準税率_税込合計'];
                $index++;
            }
            if ($denpyoSumInfo['合計欄_非課税合計'] !== '0') {
                $tempInfo["合計欄_左_ラベル_$index"] = '非課税';
                $tempInfo["合計欄_左_金額_$index"] = $denpyoSumInfo['合計欄_非課税合計'];
            }
        } elseif ($denpyoSumInfo['消費税計算方法切替日'] > $isShiiresaki ? $denpyoSumInfo['売上日'] : $denpyoSumInfo['精算仕入日']) {
            //インボイス非対応
            $tempInfo["合計欄_右_ラベル_$index"] = '合計金額';
            $tempInfo["合計欄_右_金額_$index"] = $denpyoSumInfo['合計金額'];
            $index++;
            if ($denpyoSumInfo['合計欄_旧税率_内税込合計'] !== '0') {
                $tempInfo["合計欄_右_ラベル_$index"] = '旧税率合計金額';
                $tempInfo["合計欄_右_金額_$index"] = $denpyoSumInfo['合計欄_旧税率_内税込合計'];
                $index++;
            }
            if ($denpyoSumInfo['合計欄_軽減税率_内税込合計'] !== '0') {
                $tempInfo["合計欄_右_ラベル_$index"] = (int)$denpyoSumInfo['合計欄_軽減税率_税率値'] . '%合計金額';
                $tempInfo["合計欄_右_金額_$index"] = $denpyoSumInfo['合計欄_軽減税率_内税込合計'];
                $index++;
            }
            if ($denpyoSumInfo['合計欄_標準税率_内税込合計'] !== '0') {
                $tempInfo["合計欄_右_ラベル_$index"] = (int)$denpyoSumInfo['合計欄_標準税率_税率値'] . '%合計金額';
                $tempInfo["合計欄_右_金額_$index"] = $denpyoSumInfo['合計欄_標準税率_内税込合計'];
                $index++;
            }
            if ($denpyoSumInfo['合計欄_非課税合計'] !== '0') {
                $tempInfo["合計欄_右_ラベル_$index"] = '非課税';
                $tempInfo["合計欄_右_金額_$index"] = $denpyoSumInfo['合計欄_非課税合計'];
            }
        } elseif ($denpyoSumInfo['消費税計算方法区分'] === '1') {
            //インボイス対応後、税抜計算
            $tempInfo["合計欄_右_ラベル_$index"] = '税抜合計';
            $tempInfo["合計欄_右_金額_$index"] = $denpyoSumInfo['合計欄_税抜合計'];
            $index++;
            if ($denpyoSumInfo['合計欄_旧税率_税抜合計'] !== '0') {
                $tempInfo["合計欄_右_ラベル_$index"] = '旧税率税抜合計';
                $tempInfo["合計欄_右_金額_$index"] = $denpyoSumInfo['合計欄_旧税率_税抜合計'];
                $index++;
            }
            if ($denpyoSumInfo['合計欄_軽減税率_税抜合計'] !== '0') {
                $tempInfo["合計欄_右_ラベル_$index"] = (int)$denpyoSumInfo['合計欄_軽減税率_税率値'] . '%税抜合計';
                $tempInfo["合計欄_右_金額_$index"] = $denpyoSumInfo['合計欄_軽減税率_税抜合計'];
                $index++;
            }
            if ($denpyoSumInfo['合計欄_標準税率_税抜合計'] !== '0') {
                $tempInfo["合計欄_右_ラベル_$index"] = (int)$denpyoSumInfo['合計欄_標準税率_税率値'] . '%税抜合計';
                $tempInfo["合計欄_右_金額_$index"] = $denpyoSumInfo['合計欄_標準税率_税抜合計'];
                $index++;
            }
            if ($denpyoSumInfo['合計欄_非課税合計'] !== '0') {
                $tempInfo["合計欄_右_ラベル_$index"] = '非課税';
                $tempInfo["合計欄_右_金額_$index"] = $denpyoSumInfo['合計欄_非課税合計'];
            }
        } else {
            //インボイス対応後、税込計算
            $tempInfo["合計欄_右_ラベル_$index"] = '税込合計';
            $tempInfo["合計欄_右_金額_$index"] = $denpyoSumInfo['合計欄_税込合計'];
            $index++;
            if ($denpyoSumInfo['合計欄_旧税率_税込合計'] !== '0') {
                $tempInfo["合計欄_右_ラベル_$index"] = '旧税率税込合計';
                $tempInfo["合計欄_右_金額_$index"] = $denpyoSumInfo['合計欄_旧税率_税込合計'];
                $index++;
            }
            if ($denpyoSumInfo['合計欄_軽減税率_税込合計'] !== '0') {
                $tempInfo["合計欄_右_ラベル_$index"] = (int)$denpyoSumInfo['合計欄_軽減税率_税率値'] . '%税込合計';
                $tempInfo["合計欄_右_金額_$index"] = $denpyoSumInfo['合計欄_軽減税率_税込合計'];
                $index++;
            }
            if ($denpyoSumInfo['合計欄_標準税率_税込合計'] !== '0') {
                $tempInfo["合計欄_右_ラベル_$index"] = (int)$denpyoSumInfo['合計欄_標準税率_税率値'] . '%税込合計';
                $tempInfo["合計欄_右_金額_$index"] = $denpyoSumInfo['合計欄_標準税率_税込合計'];
                $index++;
            }
            if ($denpyoSumInfo['合計欄_非課税合計'] !== '0') {
                $tempInfo["合計欄_右_ラベル_$index"] = '非課税';
                $tempInfo["合計欄_右_金額_$index"] = $denpyoSumInfo['合計欄_非課税合計'];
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
    //endregion()

    //region [SVJ_納品明細書k_通常伝票]の伝票別税種別合計情報取得更新(仕入先)
    /**
     * [SVJ_納品明細書k_通常伝票]の伝票別税種別合計情報取得更新処理。
     *
     * @param string $createDateTime ワークテーブル作成日時
     * @throws AspitDatabaseException DBエラー発生時
     * @throws AspitNoRecordException レコード無し
     */
    public function updateDenpyoInvoiceTaxTotalData_shiiresaki(string $createDateTime)
    {
        //伝票別税種別合計情報の取得
        $denpyoSumInfo = $this->selectDenpyoSumInfo_shiiresaki($createDateTime);
        if ($denpyoSumInfo) {
            //伝票別税種別合計情報を元に、ワークテーブル登録用伝票別税種別合計情報を取得
            $denpyoSumInfo = $this->convertToDenpyoSumInfoForWT($denpyoSumInfo, true)
                + [
                    '企業CD'   => $denpyoSumInfo['企業CD'],
                    '伝票番号' => $denpyoSumInfo['伝票番号'],
                ];
            //伝票別税種別合計情報を更新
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
      ,[伝票番号]
      ,[税出力区分]
      ,[消費税計算方法区分]
      ,[消費税計算方法切替日]
      ,[売上日]
      ,[合計欄_軽減税率_税率値]
      ,[合計欄_標準税率_税率値]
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
    //endregion

    //region 電子帳簿の伝票別税種別合計情報取得処理(企業)
    /**
     * 電子帳簿の伝票別税種別合計情報取得処理。
     *
     * @param string      $denpyoNo  伝票番号
     * @param string|null $historyNo 改訂番号（最新伝票の場合NULL）
     * @return array 伝票別税種別合計情報
     * @throws AspitDatabaseException DBエラー発生時
     * @throws AspitNoRecordException レコード無し
     */
    public function selectDenshiChoboInvoiceTaxTotalData_kigyo(string $denpyoNo, string $historyNo = null): array
    {
        //伝票別税種別合計情報の取得
        $denpyoSumInfo = $this->selectDenshiChoboDenpyoSumInfo_kigyo($denpyoNo, $historyNo);
        if ($denpyoSumInfo) {
            //伝票別税種別合計情報を元に、画面表示用伝票別税種別合計情報を取得
            return $this->convertToDenpyoSumInfoForWT($denpyoSumInfo, false);
        } else {
            return [];
        }
    }

    /**
     * 電子帳簿の伝票別税種別合計情報取得処理。
     * 全て伝票データを保持するテーブル・ビューで項目構成も同名項目のため、取得対象テーブルを切替
     *
     * @param string      $denpyoNo  伝票番号
     * @param string|null $historyNo 改訂番号（最新伝票の場合NULL）
     * @return  array 伝票別税種別合計情報
     * @throws AspitDatabaseException DBエラー発生時
     * @throws AspitNoRecordException レコード無し
     */
    private function selectDenshiChoboDenpyoSumInfo_kigyo(string $denpyoNo, string $historyNo = null): array
    {
        //SQL構築
        $sql = <<<SQL
SELECT
 [V_HF].企業CD
 ,[V_HF].企業伝票番号
 ,[V_HF].[MST_消費税計算区分] AS [税出力区分]
 ,[V_HF].[店舗伝票金額_内税込] AS 合計金額
 ,[V_HF].[店舗伝票金額_税抜] AS [合計欄_税抜合計]
 ,[V_HF].[店舗伝票金額_消費税] AS [合計欄_消費税]
 ,[V_HF].[店舗伝票金額_税込] AS [合計欄_税込合計]
 ,[V_HF].[店舗伝票金額_旧税率_税抜] AS [合計欄_旧税率_税抜合計]
 ,[V_HF].[店舗伝票金額_旧税率_消費税] AS [合計欄_旧税率_消費税]
 ,[V_HF].[店舗伝票金額_旧税率_税込] AS [合計欄_旧税率_税込合計]
 ,[V_HF].[店舗伝票金額_旧税率_内税対象] + [V_HF].[店舗伝票金額_旧税率_外税対象] AS [合計欄_旧税率_内税込合計]
 ,CASE WHEN  [V_HF].[店舗伝票金額_旧税率_税込]  = 0 THEN [V_HF].[消費税率_軽減] ELSE 0 END AS 合計欄_軽減税率_税率値
 ,[V_HF].[店舗伝票金額_軽減税率_税抜] AS [合計欄_軽減税率_税抜合計]
 ,[V_HF].[店舗伝票金額_軽減税率_消費税] AS [合計欄_軽減税率_消費税]
 ,[V_HF].[店舗伝票金額_軽減税率_税込] AS [合計欄_軽減税率_税込合計]
 ,[V_HF].[店舗伝票金額_軽減税率_内税対象] + [V_HF].[店舗伝票金額_軽減税率_外税対象] AS [合計欄_軽減税率_内税込合計]
 ,CASE WHEN [V_HF].[店舗伝票金額_旧税率_税込] = 0 THEN [V_HF].[消費税率] ELSE 0 END AS 合計欄_標準税率_税率値
 ,[V_HF].[店舗伝票金額_標準税率_税抜] AS [合計欄_標準税率_税抜合計]
 ,[V_HF].[店舗伝票金額_標準税率_消費税] AS [合計欄_標準税率_消費税]
 ,[V_HF].[店舗伝票金額_標準税率_税込] AS [合計欄_標準税率_税込合計]
 ,[V_HF].[店舗伝票金額_標準税率_内税対象] + [V_HF].[店舗伝票金額_標準税率_外税対象] AS [合計欄_標準税率_内税込合計]
 ,[V_HF].[店舗伝票金額_非課税対象] AS [合計欄_非課税合計]
 ,[V_HF].[MST_消費税計算方法区分] AS [消費税計算方法区分]
 ,LEFT(dbo.fn_GetGetsudoHanni2([M_企業仕入先].[消費税計算方法切替月度],[M_企業仕入先].[締日],1), 10) AS [消費税計算方法切替日]
 ,[V_HF].旧税率ﾌﾗｸﾞ
 ,[V_HF].精算仕入日
 FROM [VS_電子帳簿データHF_納品明細書_企業] AS V_HF WITH(NOLOCK)
 INNER JOIN [M_企業仕入先] WITH(NOLOCK)
    ON [M_企業仕入先].[企業CD] = [V_HF].[企業CD]
   AND [M_企業仕入先].[仕入先CD] = [V_HF].[仕入先CD]
 WHERE [V_HF].[企業CD] = :kigyoCode
   AND [V_HF].[企業伝票番号] = :denpyoNo
SQL;

        if ($historyNo) {
            //選択データ出力押下以外の場合
            $sql = str_replace('[VS_電子帳簿データHF_納品明細書_企業]', '[VS_履歴_電子帳簿データHF_納品明細書_企業]', $sql);
            $sql .= ' AND [V_HF].[改訂番号] = :historyNo ';
        }

        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindIntValue('kigyoCode', $this->getAspitSession()->workComCode());
        $stmt->bindIntValue('denpyoNo', $denpyoNo);
        if ($historyNo) {
            $stmt->bindIntValue('historyNo', $historyNo);
        }
        //１行の全項目取得用
        return $stmt->selectFirstRow();
    }
    //endregion

    //region 電子帳簿の伝票別税種別合計情報取得処理(仕入先)
    /**
     * 電子帳簿の伝票別税種別合計情報取得処理。
     *
     * @param string      $kigyoCode 企業CD
     * @param string      $denpyoNo  伝票番号
     * @param string|null $historyNo 改訂番号（最新伝票の場合NULL）
     * @return array 伝票別税種別合計情報
     * @throws AspitDatabaseException DBエラー発生時
     * @throws AspitNoRecordException レコード無し
     */
    public function selectDenshiChoboInvoiceTaxTotalData_shiiresaki(string $kigyoCode, string $denpyoNo, string $historyNo = null): array
    {
        //伝票別税種別合計情報の取得
        $denpyoSumInfo = $this->selectDenshiChoboDenpyoSumInfo_shiiresaki($kigyoCode, $denpyoNo, $historyNo);
        if ($denpyoSumInfo) {
            //伝票別税種別合計情報を元に、画面表示用伝票別税種別合計情報を取得
            return $this->convertToDenpyoSumInfoForWT($denpyoSumInfo, true);
        } else {
            return [];
        }
    }

    /**
     * 電子帳簿の伝票別税種別合計情報取得処理。
     * 全て伝票データを保持するテーブル・ビューで項目構成も同名項目のため、取得対象テーブルを切替
     *
     * @param string      $kigyoCode 企業CD
     * @param string      $denpyoNo  伝票番号
     * @param string|null $historyNo 改訂番号（最新伝票の場合NULL）
     * @return  array 伝票別税種別合計情報
     * @throws AspitDatabaseException DBエラー発生時
     * @throws AspitNoRecordException レコード無し
     */
    private function selectDenshiChoboDenpyoSumInfo_shiiresaki(string $kigyoCode, string $denpyoNo, string $historyNo = null): array
    {
        //SQL構築
        $sql = <<<SQL
SELECT
 [V_HF].企業CD
 ,[V_HF].企業伝票番号
 ,[V_HF].[MST_消費税計算区分] AS [税出力区分]
 ,[V_HF].[店舗伝票金額_内税込] AS 合計金額
 ,[V_HF].[店舗伝票金額_税抜] AS [合計欄_税抜合計]
 ,[V_HF].[店舗伝票金額_消費税] AS [合計欄_消費税]
 ,[V_HF].[店舗伝票金額_税込] AS [合計欄_税込合計]
 ,[V_HF].[店舗伝票金額_旧税率_税抜] AS [合計欄_旧税率_税抜合計]
 ,[V_HF].[店舗伝票金額_旧税率_消費税] AS [合計欄_旧税率_消費税]
 ,[V_HF].[店舗伝票金額_旧税率_税込] AS [合計欄_旧税率_税込合計]
 ,[V_HF].[店舗伝票金額_旧税率_内税対象] + [V_HF].[店舗伝票金額_旧税率_外税対象] AS [合計欄_旧税率_内税込合計]
 ,CASE WHEN  [V_HF].[店舗伝票金額_旧税率_税込]  = 0 THEN [V_HF].[消費税率_軽減] ELSE 0 END AS 合計欄_軽減税率_税率値
 ,[V_HF].[店舗伝票金額_軽減税率_税抜] AS [合計欄_軽減税率_税抜合計]
 ,[V_HF].[店舗伝票金額_軽減税率_消費税] AS [合計欄_軽減税率_消費税]
 ,[V_HF].[店舗伝票金額_軽減税率_税込] AS [合計欄_軽減税率_税込合計]
 ,[V_HF].[店舗伝票金額_軽減税率_内税対象] + [V_HF].[店舗伝票金額_軽減税率_外税対象] AS [合計欄_軽減税率_内税込合計]
 ,CASE WHEN [V_HF].[店舗伝票金額_旧税率_税込] = 0 THEN [V_HF].[消費税率] ELSE 0 END AS 合計欄_標準税率_税率値
 ,[V_HF].[店舗伝票金額_標準税率_税抜] AS [合計欄_標準税率_税抜合計]
 ,[V_HF].[店舗伝票金額_標準税率_消費税] AS [合計欄_標準税率_消費税]
 ,[V_HF].[店舗伝票金額_標準税率_税込] AS [合計欄_標準税率_税込合計]
 ,[V_HF].[店舗伝票金額_標準税率_内税対象] + [V_HF].[店舗伝票金額_標準税率_外税対象] AS [合計欄_標準税率_内税込合計]
 ,[V_HF].[店舗伝票金額_非課税対象] AS [合計欄_非課税合計]
 ,[V_HF].[MST_消費税計算方法区分] AS [消費税計算方法区分]
 ,LEFT(dbo.fn_GetGetsudoHanni2([M_企業仕入先].[消費税計算方法切替月度],[M_企業仕入先].[締日],1), 10) AS [消費税計算方法切替日]
 ,[V_HF].旧税率ﾌﾗｸﾞ
 ,[V_HF].売上日
 FROM [VJ_電子帳簿データHF_納品明細書_仕入先] AS V_HF WITH(NOLOCK)
 INNER JOIN [M_企業仕入先] WITH(NOLOCK)
    ON [M_企業仕入先].[企業CD] = [V_HF].[企業CD]
   AND [M_企業仕入先].[仕入先CD] = [V_HF].[仕入先CD]
 WHERE [V_HF].[企業CD] = :kigyoCode
   AND [V_HF].[企業伝票番号] = :denpyoNo
   AND [V_HF].[仕入先CD] = :shiiresakiCode
SQL;

        if ($historyNo) {
            //選択データ出力押下以外の場合
            $sql = str_replace('[VJ_電子帳簿データHF_納品明細書_仕入先]', '[VJ_履歴_電子帳簿データHF_納品明細書_仕入先]', $sql);
            $sql .= ' AND [V_HF].[改訂番号] = :historyNo ';
        }

        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindIntValue('kigyoCode', $kigyoCode);
        $stmt->bindIntValue('denpyoNo', $denpyoNo);
        $stmt->bindIntValue('shiiresakiCode', $this->getAspitSession()->workComCode());
        if ($historyNo) {
            $stmt->bindIntValue('historyNo', $historyNo);
        }
        //１行の全項目取得用
        return $stmt->selectFirstRow();
    }
    //endregion
}
