<?php
/**
 * Aspit
 */
declare(strict_types=1);

namespace App\Controller\Food\Master\Dao;

//インポート
use App\Common\Dao\Food\BaseAspitFoodDao;
use App\Common\Dao\Food\MControlDao;
use App\Common\Dao\ParameterInfoList;
use App\Common\Enum\Food\EnableFilter;
use App\Common\Enum\Food\ExistsFilter;
use App\Common\Exception\AspitDatabaseException;
use App\Common\Exception\AspitException;
use App\Common\Exception\AspitNoRecordException;
use App\Common\Item\AspitItem;
use App\Common\Utility\DateTimeUtility;
use App\Controller\Food\Api\Dao\SelectboxKigyoDao;
use App\Controller\Food\Api\Dao\SelectboxTenpoDao;
use App\Controller\Food\Master\Item\Tmf870Define;


/**
 * 「配送・締時間設定(複写登録)」画面のDAOクラス。
 *
 * @category DataAccessObject
 * @version  Rev 24.7.4   V2A9-516 配送締め時間設定の簡素化について（s-1231） 新規作成 by 伊藤
 */
class Tmf871Dao extends BaseAspitFoodDao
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

    //region index等での利用を想定したメソッド群

    /**
     * 企業リストの存在チェック処理。
     *
     * @param array $criteria 検索条件
     * @return bool
     * @throws AspitException DBエラー発生時
     */
    public function selectExistKigyoList(array $criteria): bool
    {
        $dao = new SelectboxKigyoDao($this->info);
        return $dao->selectExistList($criteria);
    }

    /**
     * 店舗リストの存在チェック処理。
     *
     * @param array $criteria 検索条件
     * @return bool
     * @throws AspitException DBエラー発生時
     */
    public function selectExistTenpoList(array $criteria): bool
    {
        $dao = new SelectboxTenpoDao($this->info);
        return $dao->selectExistList($criteria);
    }
    //endregion

    //region getメソッドでの利用を想定したメソッド群

    /**
     * 通常受注の確認画面遷移時チェック結果の取得処理。（配送）
     *
     * @param array $copyFromData 複写元データ
     * @param array $copyToData   複写先データ
     * @return array [結果タイプ, 結果メッセージ]
     * @throws AspitDatabaseException DBエラー発生時
     */
    public function selectValidationConfirmHaisou_Normal(array $copyFromData, array $copyToData): array
    {
        //・[M_発注締時間]を取得
        $shimeTime1 = $this->selectShimeTimeData($copyToData['仕入先CD'], $copyToData['企業CD'], $copyToData['営業所CD'], $copyToData['店舗CD'], $copyToData['配送パターンCD']);
        //・[M_発注締時間_追加]を取得
        $shimeTime2 = $this->selectShimeTimeData($copyToData['仕入先CD'], $copyToData['企業CD'], $copyToData['営業所CD'], $copyToData['店舗CD'], $copyToData['配送パターンCD'], true);
        //・[M_配送基本2014_追加]を取得
        $haisou2 = $this->selectHaisouData($copyToData['仕入先CD'], $copyToData['企業CD'], $copyToData['営業所CD'], $copyToData['店舗CD'], $copyToData['配送パターンCD'], true);

        //・通常受注と追加受注の相関チェック
        $message = $this->validateNormalClosesBeforeAdditionalAndGetMessage($shimeTime1, $shimeTime2, $copyFromData, $haisou2, false, $copyToData);
        if ($this->notEmpty($message)) {
            //NG
            return [Tmf870Define::RESULT_TYPE_ERROR, $message];
        }

        //OK
        return [Tmf870Define::RESULT_TYPE_VALID];
    }

    /**
     * 追加受注の確認画面遷移時チェック結果の取得処理。（配送）
     *
     * @param array $copyFromData 複写元データ
     * @param array $copyToData   複写先データ
     * @return array [結果タイプ, 結果メッセージ]
     * @throws AspitDatabaseException DBエラー発生時
     */
    public function selectValidationConfirmHaisou_Additional(array $copyFromData, array $copyToData): array
    {
        //・[M_発注締時間]を取得
        $shimeTime1 = $this->selectShimeTimeData($copyToData['仕入先CD'], $copyToData['企業CD'], $copyToData['営業所CD'], $copyToData['店舗CD'], $copyToData['配送パターンCD']);
        //・[M_発注締時間_追加]を取得
        $shimeTime2 = $this->selectShimeTimeData($copyToData['仕入先CD'], $copyToData['企業CD'], $copyToData['営業所CD'], $copyToData['店舗CD'], $copyToData['配送パターンCD'], true);
        //・[M_配送基本2014]を取得
        $haisou1 = $this->selectHaisouData($copyToData['仕入先CD'], $copyToData['企業CD'], $copyToData['営業所CD'], $copyToData['店舗CD'], $copyToData['配送パターンCD']);

        //・通常受注と追加受注の相関チェック
        $message = $this->validateNormalClosesBeforeAdditionalAndGetMessage($shimeTime1, $shimeTime2, $haisou1, $copyFromData, true, $copyToData);
        if ($this->notEmpty($message)) {
            //NG
            return [Tmf870Define::RESULT_TYPE_ERROR, $message];
        }

        //OK
        return [Tmf870Define::RESULT_TYPE_VALID];
    }

    /**
     * 通常受注の確認画面遷移時チェック結果の取得処理。（締時間）
     *
     * @param array $copyFromData 複写元データ
     * @param array $copyToData   複写先データ
     * @return array [結果タイプ, 結果メッセージ]
     * @throws AspitDatabaseException DBエラー発生時
     */
    public function selectValidationConfirmShimeTime_normal(array $copyFromData, array $copyToData): array
    {
        //・[M_発注締時間_追加]を取得
        $shimeTime2 = $this->selectShimeTimeData($copyToData['仕入先CD'], $copyToData['企業CD'], $copyToData['営業所CD'], $copyToData['店舗CD'], $copyToData['配送パターンCD'], true);
        //・[M_配送基本2014]を取得
        $haisou1 = $this->selectHaisouData($copyToData['仕入先CD'], $copyToData['企業CD'], $copyToData['営業所CD'], $copyToData['店舗CD'], $copyToData['配送パターンCD']);
        //・[M_配送基本2014_追加]を取得
        $haisou2 = $this->selectHaisouData($copyToData['仕入先CD'], $copyToData['企業CD'], $copyToData['営業所CD'], $copyToData['店舗CD'], $copyToData['配送パターンCD'], true);

        //・通常受注と追加受注の相関チェック
        $message = $this->validateNormalClosesBeforeAdditionalAndGetMessage($copyFromData, $shimeTime2, $haisou1, $haisou2, false, $copyToData);
        if ($this->notEmpty($message)) {
            //NG
            return [Tmf870Define::RESULT_TYPE_ERROR, $message];
        }

        //OK
        return [Tmf870Define::RESULT_TYPE_VALID];
    }

    /**
     * 追加受注の確認画面遷移時チェック結果の取得処理。（締時間）
     *
     * @param array $copyFromData 複写元データ
     * @return array [結果タイプ, 結果メッセージ]
     * @throws AspitDatabaseException DBエラー発生時
     */
    public function selectValidationConfirmShimeTime_additional(array $copyFromData, array $copyToData): array
    {
        //・[M_発注締時間]を取得
        $shimeTime1 = $this->selectShimeTimeData($copyToData['仕入先CD'], $copyToData['企業CD'], $copyToData['営業所CD'], $copyToData['店舗CD'], $copyToData['配送パターンCD']);
        //・[M_配送基本2014]を取得
        $haisou1 = $this->selectHaisouData($copyToData['仕入先CD'], $copyToData['企業CD'], $copyToData['営業所CD'], $copyToData['店舗CD'], $copyToData['配送パターンCD']);
        //・[M_配送基本2014_追加]を取得
        $haisou2 = $this->selectHaisouData($copyToData['仕入先CD'], $copyToData['企業CD'], $copyToData['営業所CD'], $copyToData['店舗CD'], $copyToData['配送パターンCD'], true);

        //・通常受注と追加受注の相関チェック
        $message = $this->validateNormalClosesBeforeAdditionalAndGetMessage($shimeTime1, $copyFromData, $haisou1, $haisou2, true, $copyToData);
        if ($this->notEmpty($message)) {
            //NG
            return [Tmf870Define::RESULT_TYPE_ERROR, $message];
        }

        //OK
        return [Tmf870Define::RESULT_TYPE_VALID];
    }

    /**
     * [M_配送基本2014] or [M_配送基本2014_追加]のレコード取得処理。
     *
     * @param string $shiiresakiCode    仕入先CD
     * @param string $kigyoCode         企業CD
     * @param string $eigyoshoCode      営業所CD
     * @param string $tenpoCode         店舗CD
     * @param string $haisouPatternCode 配送パターンCD
     * @param bool   $isAdditional      true：{テーブル名}_追加 を参照する
     * @return array 対象レコード
     * @throws AspitDatabaseException DBエラー発生時
     */
    public function selectHaisouData(string $shiiresakiCode, string $kigyoCode, string $eigyoshoCode, string $tenpoCode, string $haisouPatternCode, bool $isAdditional = false): array
    {
        //SQL構築
        $sql = <<<SQL
SELECT
 [納品日1]
,[納品日2]
,[納品日3]
,[納品日4]
,[納品日5]
,[納品日6]
,[納品日7]
,[ﾋﾟｯｷﾝｸﾞ日1] AS [ピッキング日1]
,[ﾋﾟｯｷﾝｸﾞ日2] AS [ピッキング日2]
,[ﾋﾟｯｷﾝｸﾞ日3] AS [ピッキング日3]
,[ﾋﾟｯｷﾝｸﾞ日4] AS [ピッキング日4]
,[ﾋﾟｯｷﾝｸﾞ日5] AS [ピッキング日5]
,[ﾋﾟｯｷﾝｸﾞ日6] AS [ピッキング日6]
,[ﾋﾟｯｷﾝｸﾞ日7] AS [ピッキング日7]
,[祝祭日休業設定]
 FROM [M_配送基本2014] WITH(NOLOCK)
 WHERE [仕入先CD] = :shiiresakiCode
 AND [企業CD] = :kigyoCode
 AND [営業所CD] = :eigyoshoCode
 AND [店舗CD] = :tenpoCode
 AND [配送ﾊﾟﾀｰﾝCD] = :haisouPatternCode
SQL;
        if ($isAdditional) {
            $sql = str_replace('[M_配送基本2014]', '[M_配送基本2014_追加]', $sql);
        }

        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindIntValue('shiiresakiCode', $shiiresakiCode);
        $stmt->bindIntValue('kigyoCode', $kigyoCode);
        $stmt->bindIntValue('eigyoshoCode', $eigyoshoCode);
        $stmt->bindIntValue('tenpoCode', $tenpoCode);
        $stmt->bindIntValue('haisouPatternCode', $haisouPatternCode);
        //１行の全項目取得
        try {
            return $stmt->selectFirstRow();
        } catch (AspitNoRecordException $e) {
            //空リストで返却
            return [];
        }
    }

    /**
     * [M_発注締時間] or [M_発注締時間_追加]のレコード取得処理。
     *
     * @param string $shiiresakiCode    仕入先CD
     * @param string $kigyoCode         企業CD
     * @param string $eigyoshoCode      営業所CD
     * @param string $tenpoCode         店舗CD
     * @param string $haisouPatternCode 配送パターンCD
     * @param bool   $isAdditional      true：{テーブル名}_追加 を参照する
     * @return array 対象レコード
     * @throws AspitDatabaseException DBエラー発生時
     */
    public function selectShimeTimeData(string $shiiresakiCode, string $kigyoCode, string $eigyoshoCode, string $tenpoCode, string $haisouPatternCode, bool $isAdditional = false): array
    {
        //SQL構築
        $sql = <<<SQL
SELECT
 MAX(CASE WHEN [発注曜日] = 1 THEN [発注締時間] END) AS 締時間1
,MAX(CASE WHEN [発注曜日] = 2 THEN [発注締時間] END) AS 締時間2
,MAX(CASE WHEN [発注曜日] = 3 THEN [発注締時間] END) AS 締時間3
,MAX(CASE WHEN [発注曜日] = 4 THEN [発注締時間] END) AS 締時間4
,MAX(CASE WHEN [発注曜日] = 5 THEN [発注締時間] END) AS 締時間5
,MAX(CASE WHEN [発注曜日] = 6 THEN [発注締時間] END) AS 締時間6
,MAX(CASE WHEN [発注曜日] = 7 THEN [発注締時間] END) AS 締時間7
 FROM [M_発注締時間] WITH(NOLOCK)
 WHERE [仕入先CD] = :shiiresakiCode
 AND [企業CD] = :kigyoCode
 AND [営業所CD] = :eigyoshoCode
 AND [店舗CD] = :tenpoCode
 AND [配送ﾊﾟﾀｰﾝCD] = :haisouPatternCode
 AND [当日納品区分] = 0
 AND [発注日] = '9999/99/99'
 GROUP BY [仕入先CD],[企業CD],[営業所CD],[店舗CD],[配送ﾊﾟﾀｰﾝCD]
SQL;
        if ($isAdditional) {
            $sql = str_replace('[M_発注締時間]', '[M_発注締時間_追加]', $sql);
        }

        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindIntValue('shiiresakiCode', $shiiresakiCode);
        $stmt->bindIntValue('kigyoCode', $kigyoCode);
        $stmt->bindIntValue('eigyoshoCode', $eigyoshoCode);
        $stmt->bindIntValue('tenpoCode', $tenpoCode);
        $stmt->bindIntValue('haisouPatternCode', $haisouPatternCode);
        //１行の全項目取得
        try {
            return $stmt->selectFirstRow();
        } catch (AspitNoRecordException $e) {
            //空リストで返却
            return [];
        }
    }

    /**
     * 通常受注の先締めチェックと結果メッセージ取得処理
     *
     * - 通常受注設定が存在しておらず追加受注設定が存在する場合エラー
     * - 通常受注設定より追加受注設定が先に締められる場合エラー
     *
     * @param array $shimeTime1   [M_発注締時間]
     * @param array $shimeTime2   [M_発注締時間_追加]
     * @param array $haisou1      [M_配送基本2014]
     * @param array $haisou2      [M_配送基本2014_追加]
     * @param bool  $isAdditional false:通常受注、true:追加受注
     * @param array $copyToList   複写先情報
     * @return string 結果メッセージ
     * @throws AspitDatabaseException DBエラー発生時
     */
    private function validateNormalClosesBeforeAdditionalAndGetMessage(array $shimeTime1, array $shimeTime2, array $haisou1, array $haisou2, bool $isAdditional, array $copyToList): string
    {
        if (!$isAdditional && (!$this->notEmpty($shimeTime2) || !$this->notEmpty($haisou2))) {
            //通常受注 → 追加受注が存在しない場合OK
            return '';
        }
        if ($isAdditional && (!$this->notEmpty($shimeTime1) || !$this->notEmpty($haisou1))) {
            //追加受注 → 通常受注が存在しない場合NG
            $errMsg = "企業コード「{$copyToList['企業CD']}」";
            if ($copyToList['営業所CD'] === '0' && $copyToList['店舗CD'] === '0') {
                $errMsg = $errMsg . "の企業基本設定";
            } else {
                if ($copyToList['営業所CD']) {
                    $errMsg = $errMsg . "・営業所コード「{$copyToList['営業所CD']}」";
                } else {
                    $errMsg = $errMsg . "・店舗コード「{$copyToList['店舗CD']}」";
                }
            }
            return "$errMsg\nには通常受注の設定がありません。\n複写対象から除いてください。";
        }

        $shimeTimeList = ['' => ''] + $this->selectSwitchTime(true);

        for ($i = 1; $i <= 7; $i++) {
            //リードタイムを取得
            $leadTime1 = $haisou1["納品日$i"];
            $leadTime2 = $haisou2["納品日$i"];
            //締時間を取得（[M_配送基本2014]のリードタイムが示す曜日を基準とする）
            $baseWeekday = $leadTime1 !== '-1' ? ($i - 1 - $leadTime1 % 7 + 7) % 7 + 1 : $i;
            $switchTime1 = $shimeTimeList[$shimeTime1["締時間$baseWeekday"]];
            $switchTime2 = $shimeTimeList[$shimeTime2["締時間$baseWeekday"]];

            if ($leadTime1 !== '-1') {
                //指定有りの場合、以下のいずれか満たすときNG
                // 1.通常受注リードタイム < 追加受注リードタイム
                // 2.通常受注リードタイム = 追加受注リードタイム かつ 通常受注締時間 >= 追加受注締時間
                if ($leadTime1 < $leadTime2 || $leadTime1 === $leadTime2 && $switchTime1 >= $switchTime2) {
                    //NG
                    $errMsg = "企業コード「{$copyToList['企業CD']}」";
                    if ($copyToList['営業所CD'] === '0' && $copyToList['店舗CD'] === '0') {
                        $errMsg = $errMsg . "の企業基本設定";
                    } else {
                        if ($copyToList['営業所CD']) {
                            $errMsg = $errMsg . "・営業所コード「{$copyToList['営業所CD']}」";
                        } else {
                            $errMsg = $errMsg . "・店舗コード「「{$copyToList['店舗CD']}」";
                        }
                    }
                    return "$errMsg\nに複写元の設定を適用すると\n即受け追加受注の締設定が通常受注より先になってしまいます。\n複写対象から除いてください。";
                }
            }
        }

        //OK
        return '';
    }

    /**
     * ピッキング日の相関チェック結果の取得処理。
     *
     * - 通常受注設定のピッキング日が設定ありで追加受注設定のピッキング日が設定なしの場合エラー
     * - 通常受注設定のピッキング日が設定なしで追加受注設定のピッキング日が設定ありの場合エラー
     *
     * @param array $copyFromHaisou 複写元
     * @param array $copyToHaisou   複写先
     * @param bool  $isAdditional   false:通常受注、true:追加受注
     * @return array [結果タイプ, 結果メッセージ, 複写元ピッキング設定区分]
     */
    public function validateExistPickingAndGetMessage(array $copyFromHaisou, array $copyToHaisou, bool $isAdditional): array
    {
        $message = '';
        $errTarget = '';
        $resultType = Tmf870Define::RESULT_TYPE_VALID;

        //ピッキング日1～7のうち、いずれかが設定ありかどうか判定する。
        $exist1 = (bool)array_filter($copyFromHaisou, function ($value, $key) {
            return strpos($key, 'ピッキング日') === 0 && $value !== '-1';
        }, ARRAY_FILTER_USE_BOTH);

        foreach ($copyToHaisou as $copyToData) {
            switch ($copyToData['比較先ピッキング設定区分']) {
                case "0": //設定無し
                    if ($exist1) {
                        $errTarget = $errTarget . "\n" . $copyToData['コード'] . '：' . $copyToData['名称'];
                    }
                    break;
                case "1": //設定有り
                    if (!$exist1) {
                        $errTarget = $errTarget . "\n" . $copyToData['コード'] . '：' . $copyToData['名称'];
                    }
                    break;
                default:
                    break;
            }
        }

        if ($this->notEmpty($errTarget)) {
            //NG
            $resultType = Tmf870Define::RESULT_TYPE_ERROR_ALERT;
            if ($isAdditional) {
                //追加
                $message = "以下の対象先は\n通常受注設定で";
            } else {
                //通常
                $message = "以下の対象先は\n即受け追加受注設定で";
            }
            if ($exist1) {
                //複写元にピッキング日が設定あり場合
                $message = $message . "ピッキング日が設定されていないため\n複写登録できません。";
            } else {
                //複写元にピッキング日が設定なし場合
                $message = $message . "ピッキング日が設定されているため\n複写登録できません。";
            }
            $message = $message . $errTarget;
        }


        return [$resultType, $message];
    }

    /**
     * 締時間の設定有無チェックと結果メッセージ取得処理。
     *
     * @param array $copyFromHaisou 複写元
     * @param array $copyToHaisou   複写先
     * @return array [結果タイプ, 結果メッセージ]
     */
    public function validateExistShimeTimeAndGetMessage(array $copyFromHaisou, array $copyToHaisou): array
    {
        $message = '';
        $resultType = Tmf870Define::RESULT_TYPE_VALID;

        foreach ($copyToHaisou as $copyToData) {
            for ($i = 1; $i <= 7; $i++) {
                if ($copyFromHaisou["納品日$i"] !== -1 && !$copyToData["締時間$i"]) {
                    //NG
                    $resultType = Tmf870Define::RESULT_TYPE_ERROR_ALERT;
                    $message = $message . "\n" . $copyToData['コード'] . '：' . $copyToData['名称'];
                    break;
                }
            }
        }

        if ($resultType === Tmf870Define::RESULT_TYPE_ERROR_ALERT) {
            $message = "以下の対象先は締時間が設定されていないため\n複写登録できません。" . $message;
        }

        return [$resultType, $message];
    }

    //endregion

    //region ワークテーブルの操作関連のメソッド群

    /**
     * ワークテーブル登録処理。
     *
     * @param string $createDateTime 作成日時
     * @param array  $criteria       検索条件（画面からのリクエストデータ）
     * @return int INSERT件数
     * @throws AspitDatabaseException DBエラー発生時
     */
    public function insertWorkTable(string $createDateTime, array $criteria): int
    {
        //事前削除
        $this->deleteWorkTable($createDateTime);
        //INSERT実行
        $rowCount = $this->insertWorkByCriteria($createDateTime, $criteria);
        //UPDATE実行
        if ($criteria['searchType'] === Tmf870Define::SEARCH_TYPE_HAISOU) {
            //配送設定の更新
            $this->updateWorkHaisou($createDateTime, $criteria);
            //配送休日の更新
            $this->updateWorkHolidays($createDateTime, $criteria);
        }
        //・締時間の更新
        $this->updateWorkShimeTime($createDateTime, $criteria);
        //・個別設定が無いワークを削除
        if ($criteria['customOnly'] === ExistsFilter::EXISTS) {
            $rowCount -= $this->deleteWorkTableByNonExistent($createDateTime, $criteria);
        }
        //通常受注を削除
        if ($criteria['juchuType'] === Tmf870Define::SEARCH_TYPE_SHIME_TIME) {
            $rowCount -= $this->deleteWorkTableByDeleteNormal($createDateTime, $criteria);
        }
        //行番号の更新
        $this->updateWorkRowNumber($createDateTime);
        return $rowCount;
    }

    /**
     * ワークテーブル事前削除
     *
     * @param string $createDateTime [WM_配送締時間基本設定_複写].[作成日時]
     * @throws AspitDatabaseException DBエラー発生時
     */
    private function deleteWorkTable(string $createDateTime)
    {
        //SQL構築
        $sql = <<<SQL
DELETE FROM [WM_配送締時間基本設定_複写]
 WHERE [作成日時] = :createDateTime
 AND [AspitID] = :aspitId
SQL;
        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindStrValue('createDateTime', $createDateTime);
        $stmt->bindStrValue('aspitId', $this->getAspitID());
        //SQL実行
        $stmt->executeSql();
    }

    /**
     * 検索条件指定によるワークテーブル登録処理。
     *
     * @param string $createDateTime 作成日時
     * @param array  $criteria       検索条件（画面からのリクエストデータ）
     * @return int INSERT件数
     * @throws AspitDatabaseException DBエラー発生時
     */
    private function insertWorkByCriteria(string $createDateTime, array $criteria): int
    {
        //SQL構築（※SELECT部分を企業設定、営業所設定、店舗設定用のSELECT文でreplaceする）
        $sql = <<<SQL
INSERT INTO [WM_配送締時間基本設定_複写]
([作成日時]
,[AspitID]
,[仕入先CD]
,[企業CD]
,[営業所CD]
,[店舗CD]
,[仕入先営業所CD]
,[配送パターンCD]
,[参照区分]
,[コード]
,[名称]
,[上位名称]
,[追加配送区分]
,[選択フラグ]
)
SELECT '','',0,0,0,0,0,0,0,0,'','',0,0
SQL;
        //仕入先の絞り込み
        $sql .= ' WHERE [M_企業仕入先].[仕入先CD] = :workComCode';

        //店舗サブクエリの絞り込み
        $subQuery = $this->getSelectedTenpoSubQuery_shiiresaki($criteria['kigyoTenpo'], $criteria['tenpoKubun'], $criteria['baseDate'], 'prefix', []);
        $sql .= <<<PARTS
 AND EXISTS
(SELECT * FROM ($subQuery) AS 店舗サブクエリ
 WHERE 店舗サブクエリ.[企業CD] = [M_店舗].[企業CD]
 AND 店舗サブクエリ.[店舗CD] = [M_店舗].[店舗CD]
)
PARTS;

        $aspitSession = $this->getAspitSession();
        $parameterInfoList = new ParameterInfoList();
        $parameterInfoList->addStrValue('createDateTime', $createDateTime);
        $parameterInfoList->addStrValue('aspitId', $this->getAspitID());
        $parameterInfoList->addIntValue('workComCode', $aspitSession->workComCode());
        $parameterInfoList->addIntValue('haisouPattern', $criteria['haisouPattern']);

        //---------------------------------------------------------
        // ここまでがINSERT～SELECT～FROM～JOIN～WHERE句固定条件の部分
        // 残りの条件は後述
        //---------------------------------------------------------

        //--------------------
        // 企業名
        //--------------------
        if ($criteria['kigyo'] !== '0') {
            $sql .= ' AND [M_企業仕入先].[企業CD] = :kigyoCode';
            $parameterInfoList->addIntValue('kigyoCode', $criteria['kigyo']);
        }

        //--------------------
        // 営業所名
        //--------------------
        if ($criteria['eigyosho'] !== '0') {
            $sql .= ' AND [M_仕入先営業所設定].[営業所CD] = :eigyoshoCode';
            $parameterInfoList->addIntValue('eigyoshoCode', $criteria['eigyosho']);
        }

        //--------------------
        // 店舗名
        //--------------------
        if (!in_array('0', $criteria['tenpo'])) {
            $partsList = [];
            for ($idx = 0; $idx < count($criteria['tenpo']); $idx++) {
                $tenpoParameter = ':tenpoPkey_' . str_pad((string)$idx, 4, '0', STR_PAD_LEFT);
                $parameterInfoList->addStrValue($tenpoParameter, $criteria['tenpo'][$idx]);
                $partsList[] = $tenpoParameter;
            }
            $sql .= " AND RIGHT('00000000' + CONVERT(VARCHAR, [M_店舗].[企業CD]), 8) + RIGHT('0000' + CONVERT(VARCHAR, [M_店舗].[店舗CD]), 4) IN (" . implode(',', $partsList) . ')';
        }

        //--------------------
        // 表示条件３行目（取引のある店舗データのみ表示／全て表示）
        //--------------------
        if ($criteria['activeTenpoOnly'] === ExistsFilter::EXISTS) {
            $sql .= <<<PARTS
 AND EXISTS
(SELECT * FROM [M_店舗仕入先選択] WITH(NOLOCK)
 WHERE [M_店舗仕入先選択].[企業CD] = [M_企業仕入先].[企業CD]
 AND [M_店舗仕入先選択].[仕入先CD] = [M_企業仕入先].[仕入先CD]
 AND [M_店舗仕入先選択].[店舗CD] = [M_店舗].[店舗CD]
)
PARTS;
        }

        //・SQL実行（企業設定、営業所設定、店舗設定の3回）
        //定数を展開する
        $def = function ($s) {
            return $s;
        };

        $selectList = [];
        //企業設定
        $selectList[] = <<<SQL
SELECT DISTINCT
 :createDateTime AS [作成日時]
,:aspitId AS [AspitID]
,[M_企業仕入先].[仕入先CD]
,[M_企業仕入先].[企業CD]
,0 AS [営業所CD]
,0 AS [店舗CD]
,0 AS [仕入先営業所CD]
,:haisouPattern AS [配送パターンCD]
,{$def(Tmf870Define::ROW_TYPE_KIGYO)} AS [参照区分]
,[M_企業仕入先].[企業CD] AS [コード]
,[M_企業].[企業略称] AS [名称]
,NULL AS [上位名称]
,ISNULL([M_取引設定].[追加配送区分], 0) AS [追加配送区分]
,0 AS [選択フラグ]
 FROM [M_企業仕入先] WITH(NOLOCK)
 INNER JOIN [M_企業] WITH(NOLOCK)
 ON [M_企業].[企業CD] = [M_企業仕入先].[企業CD]
 INNER JOIN [M_店舗] WITH(NOLOCK)
 ON [M_店舗].[企業CD] = [M_企業仕入先].[企業CD]
 LEFT JOIN [M_仕入先営業所設定] WITH(NOLOCK)
 ON [M_仕入先営業所設定].[企業CD] = [M_企業仕入先].[企業CD]
 AND [M_仕入先営業所設定].[仕入先CD] = [M_企業仕入先].[仕入先CD]
 AND [M_仕入先営業所設定].[店舗CD] = [M_店舗].[店舗CD]
 LEFT JOIN [M_店舗詳細] WITH (NOLOCK)
 ON [M_店舗詳細].[企業CD] = [M_店舗].[企業CD]
 AND [M_店舗詳細].[店舗CD] = [M_店舗].[店舗CD]
 LEFT JOIN [M_企業修正] WITH (NOLOCK)
 ON [M_企業修正].[企業CD] = [M_店舗詳細].[企業CD]
 LEFT JOIN [M_取引設定] WITH(NOLOCK)
 ON [M_取引設定].[企業CD] = [M_企業仕入先].[企業CD]
 AND [M_取引設定].[仕入先CD] = [M_企業仕入先].[仕入先CD]
SQL;

        //営業所設定
        $selectList[] = <<<SQL
SELECT DISTINCT
 :createDateTime AS [作成日時]
,:aspitId AS [AspitID]
,[M_企業仕入先].[仕入先CD]
,[M_企業仕入先].[企業CD]
,ISNULL([M_仕入先営業所設定].[営業所CD], 0) AS [営業所CD]
,0 AS [店舗CD]
,ISNULL([M_仕入先営業所設定].[営業所CD], 0) AS [仕入先営業所CD]
,:haisouPattern AS [配送パターンCD]
,{$def(Tmf870Define::ROW_TYPE_EIGYOSHO)} AS [参照区分]
,ISNULL([M_仕入先営業所設定].[営業所CD], 0) AS [コード]
,ISNULL([M_仕入先営業所].[営業所略称], '') AS [名称]
,[M_企業].[企業略称] AS [上位名称]
,ISNULL([M_取引設定].[追加配送区分], 0) AS [追加配送区分]
,0 AS [選択フラグ]
 FROM [M_企業仕入先] WITH(NOLOCK)
 INNER JOIN [M_企業] WITH(NOLOCK)
 ON [M_企業].[企業CD] = [M_企業仕入先].[企業CD]
 INNER JOIN [M_店舗] WITH(NOLOCK)
 ON [M_店舗].[企業CD] = [M_企業仕入先].[企業CD]
 INNER JOIN [M_仕入先営業所設定] WITH(NOLOCK)
 ON [M_仕入先営業所設定].[企業CD] = [M_企業仕入先].[企業CD]
 AND [M_仕入先営業所設定].[仕入先CD] = [M_企業仕入先].[仕入先CD]
 AND [M_仕入先営業所設定].[店舗CD] = [M_店舗].[店舗CD]
 LEFT JOIN [M_仕入先営業所] WITH(NOLOCK)
 ON [M_仕入先営業所].[仕入先CD] = [M_仕入先営業所設定].[仕入先CD]
 AND [M_仕入先営業所].[営業所CD] = [M_仕入先営業所設定].[営業所CD]
 LEFT JOIN [M_取引設定] WITH(NOLOCK)
 ON [M_取引設定].[企業CD] = [M_企業仕入先].[企業CD]
 AND [M_取引設定].[仕入先CD] = [M_企業仕入先].[仕入先CD]
SQL;

        //店舗設定
        $selectList[] = <<<SQL
SELECT
 :createDateTime AS [作成日時]
,:aspitId AS [AspitID]
,[M_企業仕入先].[仕入先CD]
,[M_企業仕入先].[企業CD]
,0 AS [営業所CD]
,[M_店舗].[店舗CD]
,ISNULL([M_仕入先営業所設定].[営業所CD], 0) AS [仕入先営業所CD]
,:haisouPattern AS [配送パターンCD]
,{$def(Tmf870Define::ROW_TYPE_TENPO)} AS [参照区分]
,[M_店舗].[店舗CD] AS [コード]
,[M_店舗].[店舗名称] AS [名称]
,CASE WHEN [M_仕入先営業所設定].[営業所CD] > 0 THEN ISNULL([M_仕入先営業所].[営業所略称], '') ELSE [M_企業].[企業略称] END AS [上位名称]
,ISNULL([M_取引設定].[追加配送区分], 0) AS [追加配送区分]
,0 AS [選択フラグ]
 FROM [M_企業仕入先] WITH(NOLOCK)
 INNER JOIN [M_企業] WITH(NOLOCK)
 ON [M_企業].[企業CD] = [M_企業仕入先].[企業CD]
 INNER JOIN [M_店舗] WITH(NOLOCK)
 ON [M_店舗].[企業CD] = [M_企業仕入先].[企業CD]
 LEFT JOIN [M_仕入先営業所設定] WITH(NOLOCK)
 ON [M_仕入先営業所設定].[企業CD] = [M_企業仕入先].[企業CD]
 AND [M_仕入先営業所設定].[仕入先CD] = [M_企業仕入先].[仕入先CD]
 AND [M_仕入先営業所設定].[店舗CD] = [M_店舗].[店舗CD]
 LEFT JOIN [M_仕入先営業所] WITH(NOLOCK)
 ON [M_仕入先営業所].[仕入先CD] = [M_仕入先営業所設定].[仕入先CD]
 AND [M_仕入先営業所].[営業所CD] = [M_仕入先営業所設定].[営業所CD]
 LEFT JOIN [M_取引設定] WITH(NOLOCK)
 ON [M_取引設定].[企業CD] = [M_企業仕入先].[企業CD]
 AND [M_取引設定].[仕入先CD] = [M_企業仕入先].[仕入先CD]
SQL;
        $count = 0;
        foreach ($selectList as $select) {
            if ($criteria['juchuType'] === Tmf870Define::JUCHU_TYPE_ADDITIONAL) {
                $select = str_replace(" LEFT JOIN [M_取引設定]", " INNER JOIN [M_取引設定]", $select);
                $select .= ' AND [M_取引設定].[追加配送区分] = 1';
            }
            //プリペアドステートメント
            $stmt = $this->prepare(str_replace("SELECT '','',0,0,0,0,0,0,0,0,'','',0,0", $select, $sql));
            $stmt->bindParameterInfoList($parameterInfoList);
            $this->bindSelectedTenpoValue_shiiresaki($stmt, $criteria['kigyoTenpo'], $criteria['baseDate'], 'prefix', $aspitSession->workComCode(), $aspitSession->workBrcCode());
            $count += $stmt->executeSql();
        }
        return $count;
    }

    /**
     * 個別設定が存在しないワークテーブルを削除
     *
     * @param string $createDateTime [WM_配送締時間基本設定_複写].[作成日時]
     * @param array  $criteria       検索条件（画面からのリクエストデータ）
     * @return int DELETE件数
     * @throws AspitDatabaseException DBエラー発生時
     */
    private function deleteWorkTableByNonExistent(string $createDateTime, array $criteria): int
    {
        //SQL構築
        $sql = <<<SQL
DELETE FROM [WM_配送締時間基本設定_複写]
 WHERE [作成日時] = :createDateTime
 AND [AspitID] = :aspitId
SQL;
        if ($criteria['juchuType'] === Tmf870Define::JUCHU_TYPE_NORMAL) {
            $sql .= ' AND [通常受注有無] = 0';
        } else {
            $sql .= ' AND [追加受注有無] = 0';
        }
        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindStrValue('createDateTime', $createDateTime);
        $stmt->bindStrValue('aspitId', $this->getAspitID());
        //SQL実行
        return $stmt->executeSql();
    }

    /**
     * 同一階層の通常受注を削除
     *
     * @param string $createDateTime [WM_配送締時間基本設定_複写].[作成日時]
     * @param array  $criteria       検索条件（画面からのリクエストデータ）
     * @return int DELETE件数
     * @throws AspitDatabaseException DBエラー発生時
     */
    private function deleteWorkTableByDeleteNormal(string $createDateTime, array $criteria): int
    {
        //SQL構築
        $sql = <<<SQL
DELETE  [WM_配送締時間基本設定_複写]
FROM    [WM_配送締時間基本設定_複写] WITH (NOLOCK)
LEFT JOIN [M_配送基本2014] WITH (NOLOCK)
 ON [M_配送基本2014].[仕入先CD] = [WM_配送締時間基本設定_複写].[仕入先CD]
 AND [M_配送基本2014].[企業CD] = [WM_配送締時間基本設定_複写].[企業CD]
 AND [M_配送基本2014].[店舗CD] = [WM_配送締時間基本設定_複写].[店舗CD]
 AND [M_配送基本2014].[配送ﾊﾟﾀｰﾝCD] = :haisouPattern_1
LEFT JOIN (
 SELECT
 [仕入先CD]
 , [企業CD]
 , [M_発注締時間].[営業所CD]
 , [店舗CD]
 , MAX(CASE WHEN [発注曜日] = 1 THEN [発注締時間] END) AS 締時間1
 , MAX(CASE WHEN [発注曜日] = 2 THEN [発注締時間] END) AS 締時間2
 , MAX(CASE WHEN [発注曜日] = 3 THEN [発注締時間] END) AS 締時間3
 , MAX(CASE WHEN [発注曜日] = 4 THEN [発注締時間] END) AS 締時間4
 , MAX(CASE WHEN [発注曜日] = 5 THEN [発注締時間] END) AS 締時間5
 , MAX(CASE WHEN [発注曜日] = 6 THEN [発注締時間] END) AS 締時間6
 , MAX(CASE WHEN [発注曜日] = 7 THEN [発注締時間] END) AS 締時間7
 FROM [M_発注締時間] WITH (NOLOCK)
 WHERE
 [仕入先CD] = :workComCode
 AND [当日納品区分] = 0
 AND [発注日] = '9999/99/99'
 AND [配送ﾊﾟﾀｰﾝCD] = :haisouPattern_2
 GROUP BY [仕入先CD], [企業CD], [営業所CD], [店舗CD]
) AS 締時間
 ON [締時間].[仕入先CD] = [WM_配送締時間基本設定_複写].[仕入先CD]
 AND [締時間].[企業CD] = [WM_配送締時間基本設定_複写].[企業CD]
 AND [締時間].[営業所CD] = [WM_配送締時間基本設定_複写].[営業所CD]
 AND [締時間].[店舗CD] = [WM_配送締時間基本設定_複写].[店舗CD]
WHERE 作成日時 = :createDateTime
AND AspitID = :aspitId
AND ([M_配送基本2014].[企業CD] IS NULL
OR [締時間].[企業CD] IS NULL)
SQL;
        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindStrValue('createDateTime', $createDateTime);
        $stmt->bindStrValue('aspitId', $this->getAspitID());
        $stmt->bindIntValue('workComCode', $this->getAspitSession()->workComCode());
        $stmt->bindIntValue('haisouPattern_1', $criteria['haisouPattern']);
        $stmt->bindIntValue('haisouPattern_2', $criteria['haisouPattern']);
        //SQL実行
        return $stmt->executeSql();
    }

    /**
     * ワークテーブルの配送設定更新処理。
     *
     *  [WM_配送締時間基本設定_複写]の以下の項目を更新
     *  ・[納品日1]
     *  ・[納品日2]
     *  ・[納品日3]
     *  ・[納品日4]
     *  ・[納品日5]
     *  ・[納品日6]
     *  ・[納品日7]
     *  ・[ピッキング日1]
     *  ・[ピッキング日2]
     *  ・[ピッキング日3]
     *  ・[ピッキング日4]
     *  ・[ピッキング日5]
     *  ・[ピッキング日6]
     *  ・[ピッキング日7]
     *  ・[通常受注有無]
     *  ・[追加受注有無]
     *  ・[ピッキング有無]
     *  ・[比較先ピッキング設定区分]
     *
     * @param string $createDateTime [WM_配送締時間基本設定_複写].[作成日時]
     * @param array  $criteria       検索条件（画面からのリクエストデータ）
     * @throws AspitDatabaseException DBエラー発生時
     */
    private function updateWorkHaisou(string $createDateTime, array $criteria)
    {
        $sql = <<<SQL
UPDATE TMP SET
 [行番号] = NULL
 FROM [WM_配送締時間基本設定_複写] AS TMP
 INNER JOIN [M_発注ｺﾝﾄﾛｰﾙ] WITH(NOLOCK)
 ON [M_発注ｺﾝﾄﾛｰﾙ].[企業CD] = TMP.[企業CD]
 AND [M_発注ｺﾝﾄﾛｰﾙ].[使用開始日] <= :systemDate
  LEFT JOIN [M_配送基本2014] AS 個別配送 WITH(NOLOCK)
 ON 個別配送.[仕入先CD] = TMP.[仕入先CD]
 AND 個別配送.[企業CD] = TMP.[企業CD]
 AND 個別配送.[営業所CD] = TMP.[営業所CD]
 AND 個別配送.[店舗CD] = TMP.[店舗CD]
 AND 個別配送.[配送ﾊﾟﾀｰﾝCD] = TMP.[配送パターンCD]
 LEFT JOIN [M_配送基本2014] AS 営業所配送 WITH(NOLOCK)
 ON 営業所配送.[仕入先CD] = TMP.[仕入先CD]
 AND 営業所配送.[企業CD] = TMP.[企業CD]
 AND 営業所配送.[営業所CD] = TMP.[仕入先営業所CD]
 AND 営業所配送.[営業所CD] <> 0
 AND 営業所配送.[店舗CD] = 0
 AND 営業所配送.[配送ﾊﾟﾀｰﾝCD] = TMP.[配送パターンCD]
 LEFT JOIN [M_配送基本2014] AS 企業配送 WITH(NOLOCK)
 ON 企業配送.[仕入先CD] = TMP.[仕入先CD]
 AND 企業配送.[企業CD] = TMP.[企業CD]
 AND 企業配送.[営業所CD] = 0
 AND 企業配送.[店舗CD] = 0
 AND 企業配送.[配送ﾊﾟﾀｰﾝCD] = TMP.[配送パターンCD]
 LEFT JOIN [M_配送基本2014_追加] AS 個別配送_追加 WITH(NOLOCK)
 ON 個別配送_追加.[仕入先CD] = TMP.[仕入先CD]
 AND 個別配送_追加.[企業CD] = TMP.[企業CD]
 AND 個別配送_追加.[営業所CD] = TMP.[営業所CD]
 AND 個別配送_追加.[店舗CD] = TMP.[店舗CD]
 AND 個別配送_追加.[配送ﾊﾟﾀｰﾝCD] = TMP.[配送パターンCD]
 LEFT JOIN [M_配送基本2014_追加] AS 営業所配送_追加 WITH(NOLOCK)
 ON 営業所配送_追加.[仕入先CD] = TMP.[仕入先CD]
 AND 営業所配送_追加.[企業CD] = TMP.[企業CD]
 AND 営業所配送_追加.[営業所CD] = TMP.[仕入先営業所CD]
 AND 営業所配送_追加.[営業所CD] <> 0
 AND 営業所配送_追加.[店舗CD] = 0
 AND 営業所配送_追加.[配送ﾊﾟﾀｰﾝCD] = TMP.[配送パターンCD]
 LEFT JOIN [M_配送基本2014_追加] AS 企業配送_追加 WITH(NOLOCK)
 ON 企業配送_追加.[仕入先CD] = TMP.[仕入先CD]
 AND 企業配送_追加.[企業CD] = TMP.[企業CD]
 AND 企業配送_追加.[営業所CD] = 0
 AND 企業配送_追加.[店舗CD] = 0
 AND 企業配送_追加.[配送ﾊﾟﾀｰﾝCD] = TMP.[配送パターンCD]
 WHERE TMP.[作成日時] = :createDateTime
 AND TMP.[AspitID] = :aspitId
SQL;

        //表示情報：通常受注の場合True
        $isNormalJuchu = $criteria['juchuType'] === Tmf870Define::JUCHU_TYPE_NORMAL;

        //項目更新リスト（納品日1～7、ピッキング日1～7、通常受注有無、追加受注有無、ピッキング有無）
        $updateList = [];

        //・納品日1～7
        for ($i = 1; $i <= 7; $i++) {
            if ($isNormalJuchu) {
                //-- 通常受注
                $parts = <<<PARTS
 CASE WHEN 個別配送.[企業CD] > 0 THEN 個別配送.[納品日$i]
      WHEN 営業所配送.[企業CD] > 0 THEN 営業所配送.[納品日$i]
      ELSE 企業配送.[納品日$i]
 END
PARTS;
            } else {
                //-- 即受け追加受注
                $parts = <<<PARTS
 CASE WHEN 個別配送.[企業CD] > 0
        OR 個別配送_追加.[企業CD] > 0
        OR 営業所配送.[企業CD] > 0 AND 営業所配送_追加.[企業CD] IS NULL THEN 個別配送_追加.[納品日$i]
      WHEN 営業所配送_追加.[企業CD] > 0 THEN 営業所配送_追加.[納品日$i]
      ELSE 企業配送_追加.[納品日$i]
 END
PARTS;
            }
            $updateList[] = "[納品日$i] = $parts";
        }

        //・ピッキング日1～7
        for ($i = 1; $i <= 7; $i++) {
            if ($isNormalJuchu) {
                //-- 通常受注
                $parts = <<<PARTS
 CASE WHEN 個別配送.[企業CD] > 0 THEN 個別配送.[ﾋﾟｯｷﾝｸﾞ日$i]
      WHEN 営業所配送.[企業CD] > 0 THEN 営業所配送.[ﾋﾟｯｷﾝｸﾞ日$i]
      ELSE 企業配送.[ﾋﾟｯｷﾝｸﾞ日$i]
 END
PARTS;
            } else {
                //-- 即受け追加受注
                $parts = <<<PARTS
 CASE WHEN 個別配送.[企業CD] > 0
        OR 個別配送_追加.[企業CD] > 0
        OR 営業所配送.[企業CD] > 0 AND 営業所配送_追加.[企業CD] IS NULL THEN 個別配送_追加.[ﾋﾟｯｷﾝｸﾞ日$i]
      WHEN 営業所配送_追加.[企業CD] > 0 THEN 営業所配送_追加.[ﾋﾟｯｷﾝｸﾞ日$i]
      ELSE 企業配送_追加.[ﾋﾟｯｷﾝｸﾞ日$i]
 END
PARTS;
            }
            $updateList[] = "[ピッキング日$i] = $parts";
        }

        //・通常受注有無
        $list = [];
        for ($i = 1; $i <= 7; $i++) {
            $list[] = "個別配送.[納品日$i] IS NOT NULL";
        }
        $updateList[] = '[通常受注有無] = CASE WHEN ' . implode(' OR ', $list) . ' THEN 1 ELSE 0 END';

        //・追加受注有無
        $list = [];
        for ($i = 1; $i <= 7; $i++) {
            $list[] = "個別配送_追加.[納品日$i] IS NOT NULL";
        }
        $updateList[] = '[追加受注有無] = CASE WHEN ' . implode(' OR ', $list) . ' THEN 1 ELSE 0 END';

        //・ピッキング有無
        $list = [];
        for ($i = 1; $i <= 7; $i++) {
            if ($criteria['overwriteWithParent'] === EnableFilter::ENABLE) {
                //-- 表示条件：上位の設定情報を表示する
                if ($isNormalJuchu) {
                    //-- 通常受注
                    $parts = <<<PARTS
 CASE WHEN 個別配送.[企業CD] > 0 THEN ISNULL(個別配送.[ﾋﾟｯｷﾝｸﾞ日$i], -1)
      WHEN 営業所配送.[企業CD] > 0 THEN ISNULL(営業所配送.[ﾋﾟｯｷﾝｸﾞ日$i], -1)
      ELSE ISNULL(企業配送.[ﾋﾟｯｷﾝｸﾞ日$i], -1)
 END <> -1
PARTS;
                } else {
                    //-- 即受け追加受注
                    $parts = <<<PARTS
 CASE WHEN 個別配送_追加.[企業CD] > 0 THEN ISNULL(個別配送_追加.[ﾋﾟｯｷﾝｸﾞ日$i], -1)
      WHEN 営業所配送_追加.[企業CD] > 0 THEN ISNULL(営業所配送_追加.[ﾋﾟｯｷﾝｸﾞ日$i], -1)
      ELSE ISNULL(企業配送_追加.[ﾋﾟｯｷﾝｸﾞ日$i], -1)
 END <> -1
PARTS;
                }
            } else {
                //-- 表示条件：上位の設定情報を表示しない
                if ($isNormalJuchu) {
                    //-- 通常受注
                    $parts = "個別配送.[ﾋﾟｯｷﾝｸﾞ日$i] <> -1";
                } else {
                    //-- 即受け追加受注
                    $parts = "個別配送_追加.[ﾋﾟｯｷﾝｸﾞ日$i] <> -1";
                }
            }
            $list[] = $parts;
        }
        $updateList[] = '[ピッキング有無] = CASE WHEN ' . implode(' OR ', $list) . ' THEN 1 ELSE 0 END';

        //・比較先ピッキング設定区分
        $list = [];
        if ($isNormalJuchu) {
            $pickingTargetTable = '個別配送_追加';
            for ($i = 1; $i <= 7; $i++) {
                $list[] = "個別配送_追加.[ﾋﾟｯｷﾝｸﾞ日$i] <> - 1";
            }
        } else {
            $pickingTargetTable = '個別配送';
            for ($i = 1; $i <= 7; $i++) {
                $list[] = "個別配送.[ﾋﾟｯｷﾝｸﾞ日$i] <> - 1";
            }
        }
        $updateList[] = '[比較先ピッキング設定区分] = CASE WHEN ' . $pickingTargetTable . '.[企業CD] IS NULL THEN 2 ELSE CASE WHEN (' . implode(' OR ', $list) . ' ) THEN 1 ELSE 0 END END';

        //プリペアドステートメント
        $stmt = $this->prepare(str_replace('[行番号] = NULL', implode(',', $updateList), $sql));
        $stmt->bindStrValue('createDateTime', $createDateTime);
        $stmt->bindStrValue('aspitId', $this->getAspitID());
        $stmt->bindStrValue('systemDate', $criteria['systemDate']);
        //更新処理
        $stmt->executeSql();
    }

    /**
     * ワークテーブルの締時間設定更新処理。
     *
     *  [WM_配送締時間基本設定_複写]の以下の項目を更新
     *  ・[締時間1]
     *  ・[締時間2]
     *  ・[締時間3]
     *  ・[締時間4]
     *  ・[締時間5]
     *  ・[締時間6]
     *  ・[締時間7]
     *  ・[通常受注有無] （「検索条件：締時間」の場合）
     *  ・[追加受注有無] （「検索条件：締時間」の場合）
     *
     * @param string $createDateTime [WM_配送締時間基本設定_複写].[作成日時]
     * @param array  $criteria       検索条件（画面からのリクエストデータ）
     * @throws AspitDatabaseException DBエラー発生時
     */
    private function updateWorkShimeTime(string $createDateTime, array $criteria)
    {
        //SQL構築
        $sql = <<<SQL
UPDATE TMP SET
 [行番号] = NULL
FROM [WM_配送締時間基本設定_複写] AS TMP
INNER JOIN [M_発注ｺﾝﾄﾛｰﾙ] WITH (NOLOCK)
 ON [M_発注ｺﾝﾄﾛｰﾙ].[企業CD] = TMP.[企業CD]
 AND [M_発注ｺﾝﾄﾛｰﾙ].[使用開始日] <= :systemDate
LEFT JOIN [M_発注締時間] AS 個別締時間
 ON 個別締時間.[仕入先CD] = TMP.[仕入先CD]
 AND 個別締時間.[企業CD] = TMP.[企業CD]
 AND 個別締時間.[営業所CD] = TMP.[営業所CD]
 AND 個別締時間.[店舗CD] = TMP.[店舗CD]
 AND 個別締時間.[配送ﾊﾟﾀｰﾝCD] = TMP.[配送パターンCD]
 LEFT JOIN [M_発注締時間] AS 営業所締時間
 ON 営業所締時間.[仕入先CD] = TMP.[仕入先CD]
 AND 営業所締時間.[企業CD] = TMP.[企業CD]
 AND 営業所締時間.[営業所CD] = TMP.[仕入先営業所CD]
 AND 営業所締時間.[営業所CD] <> 0
 AND 営業所締時間.[店舗CD] = 0
 AND 営業所締時間.[配送ﾊﾟﾀｰﾝCD] = TMP.[配送パターンCD]
 LEFT JOIN [M_発注締時間] AS 企業締時間
 ON 企業締時間.[仕入先CD] = TMP.[仕入先CD]
 AND 企業締時間.[企業CD] = TMP.[企業CD]
 AND 企業締時間.[営業所CD] = 0
 AND 企業締時間.[店舗CD] = 0
 AND 企業締時間.[配送ﾊﾟﾀｰﾝCD] = TMP.[配送パターンCD]
 LEFT JOIN [M_発注締時間_追加] AS 個別締時間_追加
 ON 個別締時間_追加.[仕入先CD] = TMP.[仕入先CD]
 AND 個別締時間_追加.[企業CD] = TMP.[企業CD]
 AND 個別締時間_追加.[営業所CD] = TMP.[営業所CD]
 AND 個別締時間_追加.[店舗CD] = TMP.[店舗CD]
 AND 個別締時間_追加.[配送ﾊﾟﾀｰﾝCD] = TMP.[配送パターンCD]
 LEFT JOIN [M_発注締時間_追加] AS 営業所締時間_追加
 ON 営業所締時間_追加.[仕入先CD] = TMP.[仕入先CD]
 AND 営業所締時間_追加.[企業CD] = TMP.[企業CD]
 AND 営業所締時間_追加.[営業所CD] = TMP.[仕入先営業所CD]
 AND 営業所締時間_追加.[営業所CD] <> 0
 AND 営業所締時間_追加.[店舗CD] = 0
 AND 営業所締時間_追加.[配送ﾊﾟﾀｰﾝCD] = TMP.[配送パターンCD]
 LEFT JOIN [M_発注締時間_追加] AS 企業締時間_追加
 ON 企業締時間_追加.[仕入先CD] = TMP.[仕入先CD]
 AND 企業締時間_追加.[企業CD] = TMP.[企業CD]
 AND 企業締時間_追加.[営業所CD] = 0
 AND 企業締時間_追加.[店舗CD] = 0
 AND 企業締時間_追加.[配送ﾊﾟﾀｰﾝCD] = TMP.[配送パターンCD]
 WHERE TMP.[作成日時] = :createDateTime
 AND TMP.[AspitID] = :aspitId
SQL;
        //１．[M_発注締時間]をサブクエリに置換（共通項がある部分をstr_replace()を活用して記述）
        $subQuery = <<<SQL
(SELECT
 [仕入先CD],[企業CD],[営業所CD],[店舗CD],[配送ﾊﾟﾀｰﾝCD]
,MAX([発注締時間]) AS 締時間
 FROM [M_発注締時間] WITH(NOLOCK)
 WHERE [当日納品区分] = 0 AND [発注日] = '9999/99/99'
 GROUP BY [仕入先CD],[企業CD],[営業所CD],[店舗CD],[配送ﾊﾟﾀｰﾝCD]
)
SQL;
        $sql = str_replace('[M_発注締時間]', $subQuery, $sql);

        //２．[M_発注締時間_追加]をサブクエリに置換（共通項がある部分をstr_replace()を活用して記述）
        $subQuery = <<<SQL
(SELECT
 [仕入先CD],[企業CD],[営業所CD],[店舗CD],[配送ﾊﾟﾀｰﾝCD]
,MAX([発注締時間]) AS 締時間
 FROM [M_発注締時間_追加] WITH(NOLOCK)
 WHERE [当日納品区分] = 0 AND [発注日] = '9999/99/99'
 GROUP BY [仕入先CD],[企業CD],[営業所CD],[店舗CD],[配送ﾊﾟﾀｰﾝCD]
)
SQL;
        $sql = str_replace('[M_発注締時間_追加]', $subQuery, $sql);

        //３．サブクエリのSELECT句を、発注曜日ごとの発注締時間に置換（共通項がある部分をstr_replace()を活用して記述）
        $selectList = [];
        for ($i = 1; $i <= 7; $i++) {
            $selectList[] = "MAX(CASE WHEN [発注曜日] = $i THEN [発注締時間] END) AS 締時間$i";
        }
        $sql = str_replace('MAX([発注締時間]) AS 締時間', implode(',', $selectList), $sql);

        //４．UPDATEする項目を構築
        //項目更新リスト（締時間1～7、通常受注有無、追加受注有無）
        $updateList = [];

        //・締時間1～7
        for ($i = 1; $i <= 7; $i++) {
            if ($criteria['juchuType'] === Tmf870Define::JUCHU_TYPE_NORMAL) {
                //-- 通常受注
                $parts = <<<PARTS
 CASE WHEN 個別締時間.[企業CD] > 0 THEN 個別締時間.[締時間$i]
      WHEN 営業所締時間.[企業CD] > 0 THEN 営業所締時間.[締時間$i]
      ELSE 企業締時間.[締時間$i]
 END
PARTS;
            } else {
                //-- 即受け追加受注
                $parts = <<<PARTS
 CASE WHEN 個別締時間.[企業CD] > 0
        OR 個別締時間_追加.[企業CD] > 0
        OR 営業所締時間.[企業CD] > 0 AND 営業所締時間_追加.[企業CD] IS NULL THEN 個別締時間_追加.[締時間$i]
      WHEN 営業所締時間_追加.[企業CD] > 0 THEN 営業所締時間_追加.[締時間$i]
      ELSE 企業締時間_追加.[締時間$i]
 END
PARTS;
            }
            $updateList[] = "[締時間$i] = $parts";
        }

        if ($criteria['searchType'] === Tmf870Define::SEARCH_TYPE_SHIME_TIME) {
            //「検索条件：締時間」の場合に更新する（「検索条件：配送」の場合は、配送設定更新処理で更新済み）

            //・通常受注有無
            $list = [];
            for ($i = 1; $i <= 7; $i++) {
                $list[] = "個別締時間.[締時間$i] IS NOT NULL";
            }
            $updateList[] = '[通常受注有無] = CASE WHEN ' . implode(' OR ', $list) . ' THEN 1 ELSE 0 END';

            //・追加受注有無
            $list = [];
            for ($i = 1; $i <= 7; $i++) {
                $list[] = "個別締時間_追加.[締時間$i] IS NOT NULL";
            }
            $updateList[] = '[追加受注有無] = CASE WHEN ' . implode(' OR ', $list) . ' THEN 1 ELSE 0 END';
        }
        //プリペアドステートメント
        $stmt = $this->prepare(str_replace('[行番号] = NULL', implode(',', $updateList), $sql));
        $stmt->bindStrValue('createDateTime', $createDateTime);
        $stmt->bindStrValue('aspitId', $this->getAspitID());
        $stmt->bindStrValue('systemDate', $criteria['systemDate']);
        //更新処理
        $stmt->executeSql();
    }

    /**
     * ワークテーブルの配送休日更新処理。
     *
     * @param string $createDateTime [WM_配送締時間基本設定_複写].[作成日時]
     * @param array  $criteria       検索条件（画面からのリクエストデータ）
     * @throws AspitDatabaseException DBエラー発生時
     */
    private function updateWorkHolidays(string $createDateTime, array $criteria)
    {
        //SQL構築
        $sql = <<<SQL
UPDATE TMP SET
 [配送休日] = NULL
 FROM [WM_配送締時間基本設定_複写] AS TMP
 LEFT JOIN [M_配送休日設定] AS 個別配送休日
 ON 個別配送休日.[仕入先CD] = TMP.[仕入先CD]
 AND 個別配送休日.[企業CD] = TMP.[企業CD]
 AND 個別配送休日.[営業所CD] = TMP.[営業所CD]
 AND 個別配送休日.[店舗CD] = TMP.[店舗CD]
 AND 個別配送休日.[配送ﾊﾟﾀｰﾝCD] = TMP.[配送パターンCD]
 LEFT JOIN [M_配送休日設定] AS 営業所配送休日
 ON 営業所配送休日.[仕入先CD] = TMP.[仕入先CD]
 AND 営業所配送休日.[企業CD] = TMP.[企業CD]
 AND 営業所配送休日.[営業所CD] = TMP.[仕入先営業所CD]
 AND 営業所配送休日.[営業所CD] <> 0
 AND 営業所配送休日.[店舗CD] = 0
 AND 営業所配送休日.[配送ﾊﾟﾀｰﾝCD] = TMP.[配送パターンCD]
 LEFT JOIN [M_配送休日設定] AS 企業配送休日
 ON 企業配送休日.[仕入先CD] = TMP.[仕入先CD]
 AND 企業配送休日.[企業CD] = TMP.[企業CD]
 AND 企業配送休日.[営業所CD] = 0
 AND 企業配送休日.[店舗CD] = 0
 AND 企業配送休日.[配送ﾊﾟﾀｰﾝCD] = TMP.[配送パターンCD]
 WHERE TMP.[作成日時] = :createDateTime
 AND TMP.[AspitID] = :aspitId
SQL;
        //１．[M_配送休日設定]をサブクエリに置換（共通項がある部分をstr_replace()を活用して記述）
        $subQuery = <<<SQL
(SELECT
 [仕入先CD],[企業CD],[営業所CD],[店舗CD],[配送ﾊﾟﾀｰﾝCD]
,STRING_AGG(CONCAT([第何曜日],[曜日]), '') WITHIN GROUP (ORDER BY [第何曜日],[曜日]) AS [配送休日]
 FROM [M_配送休日設定] WITH(NOLOCK)
 GROUP BY [仕入先CD],[企業CD],[営業所CD],[店舗CD],[配送ﾊﾟﾀｰﾝCD]
)
SQL;
        $sql = str_replace('[M_配送休日設定]', $subQuery, $sql);

        //２．配送休日の取得条件を構築
        //表示情報：通常受注の場合True
        $isNormalJuchu = $criteria['juchuType'] === Tmf870Define::JUCHU_TYPE_NORMAL;

        if ($criteria['overwriteWithParent'] === EnableFilter::ENABLE) {
            //-- 表示条件：上位の設定情報を表示する
            if ($isNormalJuchu) {
                //-- 通常受注
                $parts = <<<PARTS
 CASE WHEN EXISTS
     (SELECT * FROM [M_配送基本2014] AS 個別配送 WITH(NOLOCK)
      WHERE 個別配送.[仕入先CD] = TMP.[仕入先CD]
      AND 個別配送.[企業CD] = TMP.[企業CD]
      AND 個別配送.[営業所CD] = TMP.[営業所CD]
      AND 個別配送.[店舗CD] = TMP.[店舗CD]
      AND 個別配送.[配送ﾊﾟﾀｰﾝCD] = TMP.[配送パターンCD]
     )
      THEN 個別配送休日.[配送休日]
      WHEN EXISTS
     (SELECT * FROM [M_配送基本2014] AS 営業所配送 WITH(NOLOCK)
      WHERE 営業所配送.[仕入先CD] = TMP.[仕入先CD]
      AND 営業所配送.[企業CD] = TMP.[企業CD]
      AND 営業所配送.[営業所CD] = TMP.[仕入先営業所CD]
      AND 営業所配送.[営業所CD] <> 0
      AND 営業所配送.[店舗CD] = 0
      AND 営業所配送.[配送ﾊﾟﾀｰﾝCD] = TMP.[配送パターンCD]
     )
      THEN 営業所配送休日.[配送休日]
      ELSE 企業配送休日.[配送休日]
 END
PARTS;
            } else {
                //-- 即受け追加受注
                $parts = <<<PARTS
 CASE WHEN TMP.[通常受注有無] = 1 AND TMP.[追加受注有無] = 0
      THEN NULL
      WHEN EXISTS
     (SELECT * FROM [M_配送基本2014] AS 個別配送 WITH(NOLOCK)
      WHERE 個別配送.[仕入先CD] = TMP.[仕入先CD]
      AND 個別配送.[企業CD] = TMP.[企業CD]
      AND 個別配送.[営業所CD] = TMP.[営業所CD]
      AND 個別配送.[店舗CD] = TMP.[店舗CD]
      AND 個別配送.[配送ﾊﾟﾀｰﾝCD] = TMP.[配送パターンCD]
     )
      OR EXISTS
     (SELECT * FROM [M_配送基本2014] AS 営業所配送 WITH(NOLOCK)
      WHERE 営業所配送.[仕入先CD] = TMP.[仕入先CD]
      AND 営業所配送.[企業CD] = TMP.[企業CD]
      AND 営業所配送.[営業所CD] = TMP.[仕入先営業所CD]
      AND 営業所配送.[営業所CD] <> 0
      AND 営業所配送.[店舗CD] = 0
      AND 営業所配送.[配送ﾊﾟﾀｰﾝCD] = TMP.[配送パターンCD]
     )
      AND NOT EXISTS
     (SELECT * FROM [M_配送基本2014_追加] AS 営業所配送_追加 WITH(NOLOCK)
      WHERE 営業所配送_追加.[仕入先CD] = TMP.[仕入先CD]
      AND 営業所配送_追加.[企業CD] = TMP.[企業CD]
      AND 営業所配送_追加.[営業所CD] = TMP.[仕入先営業所CD]
      AND 営業所配送_追加.[営業所CD] <> 0
      AND 営業所配送_追加.[店舗CD] = 0
      AND 営業所配送_追加.[配送ﾊﾟﾀｰﾝCD] = TMP.[配送パターンCD]
     )
      OR NOT EXISTS
     (SELECT * FROM [M_配送基本2014_追加] AS 企業配送_追加 WITH(NOLOCK)
      WHERE 企業配送_追加.[仕入先CD] = TMP.[仕入先CD]
      AND 企業配送_追加.[企業CD] = TMP.[企業CD]
      AND 企業配送_追加.[営業所CD] = 0
      AND 企業配送_追加.[店舗CD] = 0
      AND 企業配送_追加.[配送ﾊﾟﾀｰﾝCD] = TMP.[配送パターンCD]
     )
      THEN 個別配送休日.[配送休日]
      WHEN EXISTS
     (SELECT * FROM [M_配送基本2014] AS 営業所配送 WITH(NOLOCK)
      WHERE 営業所配送.[仕入先CD] = TMP.[仕入先CD]
      AND 営業所配送.[企業CD] = TMP.[企業CD]
      AND 営業所配送.[営業所CD] = TMP.[仕入先営業所CD]
      AND 営業所配送.[営業所CD] <> 0
      AND 営業所配送.[店舗CD] = 0
      AND 営業所配送.[配送ﾊﾟﾀｰﾝCD] = TMP.[配送パターンCD]
     )
      THEN 営業所配送休日.[配送休日]
      ELSE 企業配送休日.[配送休日]
 END
PARTS;
            }
        } else {
            //-- 表示条件：上位の設定情報を表示しない
            if ($isNormalJuchu) {
                //-- 通常受注
                $parts = "CASE WHEN TMP.[通常受注有無] = 1 THEN 個別配送休日.[配送休日] ELSE NULL END";
            } else {
                //-- 即受け追加受注
                $parts = "CASE WHEN TMP.[追加受注有無] = 1 THEN 個別配送休日.[配送休日] ELSE NULL END";
            }
        }

        //プリペアドステートメント
        $stmt = $this->prepare(str_replace('[配送休日] = NULL', "[配送休日] = $parts", $sql));
        $stmt->bindStrValue('createDateTime', $createDateTime);
        $stmt->bindStrValue('aspitId', $this->getAspitID());
        //更新処理
        $stmt->executeSql();
    }

    /**
     * ワークテーブルの行番号更新処理。
     *
     * @param string $createDateTime [WM_配送締時間基本設定_複写].[作成日時]
     * @throws AspitDatabaseException DBエラー発生時
     */
    private function updateWorkRowNumber(string $createDateTime)
    {
        //SQL構築
        $sql = <<<SQL
UPDATE [WM_配送締時間基本設定_複写] SET
 [行番号] = TMP.行番号
 FROM
(SELECT
 [WM_配送締時間基本設定_複写].[作成日時]
,[WM_配送締時間基本設定_複写].[AspitID]
,[WM_配送締時間基本設定_複写].[仕入先CD]
,[WM_配送締時間基本設定_複写].[企業CD]
,[WM_配送締時間基本設定_複写].[営業所CD]
,[WM_配送締時間基本設定_複写].[店舗CD]
,ROW_NUMBER() OVER ( ORDER BY
      [WM_配送締時間基本設定_複写].[企業CD]
      ,[WM_配送締時間基本設定_複写].[仕入先営業所CD]
      ,[WM_配送締時間基本設定_複写].[店舗CD]) AS 行番号
 FROM [WM_配送締時間基本設定_複写]
 WHERE [WM_配送締時間基本設定_複写].[作成日時] = :createDateTime
 AND [WM_配送締時間基本設定_複写].[AspitID] = :aspitId
) AS TMP
 WHERE TMP.[作成日時] = [WM_配送締時間基本設定_複写].[作成日時]
 AND TMP.[AspitID] = [WM_配送締時間基本設定_複写].[AspitID]
 AND TMP.[仕入先CD] = [WM_配送締時間基本設定_複写].[仕入先CD]
 AND TMP.[企業CD] = [WM_配送締時間基本設定_複写].[企業CD]
 AND TMP.[営業所CD] = [WM_配送締時間基本設定_複写].[営業所CD]
 AND TMP.[店舗CD] = [WM_配送締時間基本設定_複写].[店舗CD]
SQL;

        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindStrValue('createDateTime', $createDateTime);
        $stmt->bindStrValue('aspitId', $this->getAspitID());
        //更新処理
        $stmt->executeSql();
    }

    /**
     * ページ遷移や更新要求のリクエストによるワークテーブル更新処理。
     *
     *
     * @param string $createDateTime 作成日時
     * @param array  $requestData    画面からのリクエストデータ
     * @throws AspitDatabaseException DBエラー発生時
     */
    public function updateWorkByRequestData(string $createDateTime, array $requestData)
    {
        //SQL構築
        $sql = <<<SQL
UPDATE [WM_配送締時間基本設定_複写] SET
 [選択フラグ] = :copyFlag
 WHERE [作成日時] = :createDateTime
 AND [AspitID] = :aspitId
 AND [仕入先CD] = :shiiresakiCode
 AND [企業CD] = :kigyoCode
 AND [営業所CD] = :eigyoshoCode
 AND [店舗CD] = :tenpoCode
SQL;
        if (array_key_exists('key', $requestData)) {
            $maxKey = (int)$requestData['key'];
            for ($key = 0; $key <= $maxKey; $key++) {
                //行番号の情報があるレコードを１行ずつ更新する
                $requestData += [
                    'copyFlag_' . $key => '0',
                ];

                //プリペアドステートメント
                $stmt = $this->prepare($sql);
                $stmt->bindBoolValue('copyFlag', ($requestData['copyFlag_' . $key] !== '0'));
                $stmt->bindStrValue('createDateTime', $createDateTime);
                $stmt->bindStrValue('aspitId', $this->getAspitID());
                $stmt->bindIntValue('shiiresakiCode', $requestData['shiiresaki_' . $key]);
                $stmt->bindIntValue('kigyoCode', $requestData['kigyo_' . $key]);
                $stmt->bindIntValue('eigyoshoCode', $requestData['eigyosho_' . $key]);
                $stmt->bindIntValue('tenpoCode', $requestData['tenpo_' . $key]);
                //更新処理
                $stmt->executeSql();
            }
        }
    }

    /**
     * [WM_配送締時間基本設定_複写]レコード取得処理。
     *
     *
     * @param string $createDateTime 作成日時
     * @return array $data 検索結果
     * @throws AspitDatabaseException DBエラー発生時
     */
    public function selectSearchMeisai(string $createDateTime): array
    {
        //SQL構築(表示用リスト取得)
        $sql = <<<SQL
SELECT
[作成日時]
,[仕入先CD]
,[企業CD]
,[営業所CD]
,[店舗CD]
,[仕入先営業所CD]
,[配送パターンCD]
,[参照区分]
,[コード]
,[名称]
,[上位名称]
,[納品日1]
,[納品日2]
,[納品日3]
,[納品日4]
,[納品日5]
,[納品日6]
,[納品日7]
,[締時間1]
,[締時間2]
,[締時間3]
,[締時間4]
,[締時間5]
,[締時間6]
,[締時間7]
,[ピッキング日1]
,[ピッキング日2]
,[ピッキング日3]
,[ピッキング日4]
,[ピッキング日5]
,[ピッキング日6]
,[ピッキング日7]
,[配送休日]
,[通常受注有無]
,[ピッキング有無]
,[追加配送区分]
,[追加受注有無]
,[行番号]
,[選択フラグ]
,[比較先ピッキング設定区分]
 FROM [WM_配送締時間基本設定_複写] WITH(NOLOCK)
 WHERE [作成日時] = :createDateTime
 AND [AspitID] = :aspitId
 ORDER BY [行番号]
SQL;
        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindStrValue('createDateTime', $createDateTime);
        $stmt->bindStrValue('aspitId', $this->getAspitID());
        //複数項目取得
        $data = $stmt->selectArrayData();

        //$dataの加工
        foreach ($data as &$row) {
            $row['配送休日表示'] = $this->getHolidaysString($row['配送休日']);
            $row['上位設定参照'] = $row['参照区分'] === Tmf870Define::ROW_TYPE_KIGYO ? '' : "※{$row['上位名称']}の設定と同じになります。";
        }

        return $data;
    }

    /**
     * 複写対象を取得
     *
     * @param string $createDateTime 作成日時
     * @return array 複写先リスト
     * @throws AspitDatabaseException DBエラー発生時
     */
    public function selectCopyTarget(string $createDateTime): array
    {
        //SQL構築
        $sql = <<<SQL
SELECT
[仕入先CD]
,[企業CD]
,[営業所CD]
,[店舗CD]
,[仕入先営業所CD]
,[配送パターンCD]
,[参照区分]
,[コード]
,[名称]
,[上位名称]
,[納品日1]
,[納品日2]
,[納品日3]
,[納品日4]
,[納品日5]
,[納品日6]
,[納品日7]
,[締時間1]
,[締時間2]
,[締時間3]
,[締時間4]
,[締時間5]
,[締時間6]
,[締時間7]
,[ピッキング日1]
,[ピッキング日2]
,[ピッキング日3]
,[ピッキング日4]
,[ピッキング日5]
,[ピッキング日6]
,[ピッキング日7]
,[配送休日]
,[通常受注有無]
,[ピッキング有無]
,[追加配送区分]
,[追加受注有無]
,[行番号]
,[選択フラグ]
,[比較先ピッキング設定区分]
 FROM [WM_配送締時間基本設定_複写] WITH(NOLOCK)
 WHERE 作成日時 = :createDateTime
   AND AspitID = :aspitId
   AND 選択フラグ = 1
 ORDER BY [行番号]

SQL;
        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindStrValue('createDateTime', $createDateTime);
        $stmt->bindStrValue('aspitId', $this->getAspitID());
        //複数項目取得
        $data = $stmt->selectArrayData();

        //$dataの加工
        foreach ($data as &$row) {
            $row['配送休日表示'] = $this->getHolidaysString($row['配送休日']);
            $row['上位設定参照'] = $row['参照区分'] === Tmf870Define::ROW_TYPE_KIGYO ? '' : "※{$row['上位名称']}の設定と同じになります。";
        }

        return $data;
    }

    /**
     * 締時間リストの取得処理。
     *
     * $shortFormatがfalseの場合、日付を跨る時刻を「28:00 (04:00)」のように出力する
     * $shortFormatがtrueの場合、「28:00」のようにして実時刻を付加しない
     *
     * @param bool $shortFormat 短いフォーマットにするかどうか
     * @return array 締時間リスト
     * @throws AspitDatabaseException DBエラー発生時
     */
    public function selectSwitchTime(bool $shortFormat = false): array
    {
        //発注日切替時間
        $dao = new MControlDao($this->info);
        $switchTime = $dao->selectData()['発注日切替時間'];
        //間隔(分)
        $interval = 30;

        //・リストの作成（[発注日切替時間] + 30m, [発注日切替時間] + 60m,・・・, [発注日切替時間]）
        $options = [];
        $endTime = date_create_immutable($switchTime);
        $currentTime = $endTime->modify("+$interval minutes");
        $endTime = $endTime->modify('+1 day');
        while ($currentTime <= $endTime) {
            $time = $currentTime->format('H:i');
            $hour = (int)$currentTime->format('H');
            if ($time <= $switchTime) {
                if ($shortFormat) {
                    $formatTime = sprintf("%02d:%s", $hour + 24, $currentTime->format('i'));
                } else {
                    //日付を跨る場合は、「28:00 (04:00)」のようにする
                    $formatTime = sprintf("%02d:%s (%s)", $hour + 24, $currentTime->format('i'), $time);
                }
            } else {
                $formatTime = $time;
            }
            $options[$time] = $formatTime;
            $currentTime = $currentTime->modify("+$interval minutes");
        }
        return $options;
    }


    /**
     * リードタイム、ピッキング日のリスト取得処理。
     *
     * [-1 => '', 0 => '当日（月）', 1 => '前日（日）', 2 => '２日前（土）', 3 => '３日前（金）', …]のようなリストを返却する
     *
     * @param int $days        リストに含める日数（基本的に、リードタイム=14、ピッキング日=7）
     * @param int $baseWeekday 基準曜日（1:日～7:土）。1～7以外の場合、曜日は付与しない。
     * @return array リードタイムリスト、ピッキング日リスト
     */
    public function selectPreviousDaysList(int $days, int $baseWeekday = 0): array
    {
        $options = [];
        $options[-1] = ''; //休日
        for ($i = 0; $i <= $days; $i++) {
            switch ($i) {
                case 0:
                    $text = '当日';
                    break;
                case 1:
                    $text = '前日';
                    break;
                default:
                    $text = mb_convert_kana("{$i}日前", 'n');
                    break;
            }
            if ($baseWeekday >= 1 && $baseWeekday <= 7) {
                //基準曜日に対しての曜日を付与する
                $text .= '（' . DateTimeUtility::getWeekdayAbbrByWeekdayNumber((string)(($baseWeekday - 1 - $i % 7 + 7) % 7 + 1)) . '）';
            }
            $options[$i] = $text;
        }
        return $options;
    }

    /**
     * 配送休日の曜日変換処理。
     *
     * @param string|null $holidays 配送休日（2文字毎）
     * @return string 配送休日の文字列（例：配送休日 = '112356' → 第1日曜日、第2火曜日、第5金曜日）
     */
    private function getHolidaysString(?string $holidays): string
    {
        if (!$this->notEmpty($holidays) || strlen($holidays) % 2 !== 0) {
            //配送休日に設定無し
            return '';
        }
        return implode('、', array_map(
            function ($pair) {
                return '第' . $pair[0] . DateTimeUtility::getWeekdayAbbrByWeekdayNumber($pair[1]) . '曜日';
            }, str_split($holidays, 2)
        ));
    }

    /**
     * 複写元配送情報取得処理。
     *
     * @param array $requestData 遷移元画面からのリクエストデータ
     * @return array 複写元レコード
     * @throws AspitDatabaseException DBエラー発生時
     */
    public function selectTargetJuchuInfo(array $requestData): array
    {
        //SQL構築
        $sql = <<<SQL
SELECT
[納品日1]
,[納品日2]
,[納品日3]
,[納品日4]
,[納品日5]
,[納品日6]
,[納品日7]
,[ﾋﾟｯｷﾝｸﾞ日1]
,[ﾋﾟｯｷﾝｸﾞ日2]
,[ﾋﾟｯｷﾝｸﾞ日3]
,[ﾋﾟｯｷﾝｸﾞ日4]
,[ﾋﾟｯｷﾝｸﾞ日5]
,[ﾋﾟｯｷﾝｸﾞ日6]
,[ﾋﾟｯｷﾝｸﾞ日7]
FROM [M_配送基本2014] AS TBL_配送基本 WITH(NOLOCK)
WHERE TBL_配送基本.[仕入先CD] = :shiiresakiCode
 AND TBL_配送基本.[企業CD] = :kigyoCode
 AND TBL_配送基本.[営業所CD] = :eigyoshoCode
 AND TBL_配送基本.[店舗CD] = :tenpoCode
 AND TBL_配送基本.[配送ﾊﾟﾀｰﾝCD] = :haisouPatternCode
SQL;

        if ($requestData['juchuType'] === Tmf870Define::JUCHU_TYPE_ADDITIONAL) {
            $sql = str_replace('[M_配送基本2014]', '[M_配送基本2014_追加]', $sql);
        }

        if ($requestData['eigyoshoCode']) {
            $sql .= " AND TBL_配送基本.[営業所CD] <> 0";
        }

        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindIntValue('shiiresakiCode', $requestData['shiiresakiCode']);
        $stmt->bindIntValue('kigyoCode', $requestData['kigyoCode']);
        $stmt->bindIntValue('eigyoshoCode', $requestData['eigyoshoCode']);
        $stmt->bindIntValue('tenpoCode', $requestData['tenpoCode']);
        $stmt->bindIntValue('haisouPatternCode', $requestData['haisouPatternCode']);
        //１行の全項目取得
        try {
            return $stmt->selectFirstRow();
        } catch (AspitNoRecordException $e) {
            //空リストで返却
            return [];
        }
    }

    /**
     * 複写元締時間取得処理。
     *
     * @param array $requestData 遷移元画面からのリクエストデータ
     * @return array 複写元レコード
     * @throws AspitDatabaseException DBエラー発生時
     */
    public function selectTargetShimeTimeInfo(array $requestData): array
    {
        //SQL構築
        $sql = 'SELECT';
        $sql .= ' TBL_発注締時間.[仕入先CD]';
        $sql .= ',TBL_発注締時間.[企業CD]';
        $sql .= ',TBL_発注締時間.[営業所CD]';
        $sql .= ',TBL_発注締時間.[店舗CD]';
        $sql .= ',MAX(CASE WHEN [発注曜日] = 1 THEN [発注締時間] END) AS 締時間1';
        $sql .= ',MAX(CASE WHEN [発注曜日] = 2 THEN [発注締時間] END) AS 締時間2';
        $sql .= ',MAX(CASE WHEN [発注曜日] = 3 THEN [発注締時間] END) AS 締時間3';
        $sql .= ',MAX(CASE WHEN [発注曜日] = 4 THEN [発注締時間] END) AS 締時間4';
        $sql .= ',MAX(CASE WHEN [発注曜日] = 5 THEN [発注締時間] END) AS 締時間5';
        $sql .= ',MAX(CASE WHEN [発注曜日] = 6 THEN [発注締時間] END) AS 締時間6';
        $sql .= ',MAX(CASE WHEN [発注曜日] = 7 THEN [発注締時間] END) AS 締時間7';
        $sql .= ' FROM [M_発注締時間] AS TBL_発注締時間 WITH(NOLOCK)';
        $sql .= ' WHERE TBL_発注締時間.[仕入先CD] = :shiiresakiCode';
        $sql .= ' AND TBL_発注締時間.[企業CD] = :kigyoCode';
        $sql .= ' AND TBL_発注締時間.[営業所CD] = :eigyoshoCode';
        $sql .= ' AND TBL_発注締時間.[店舗CD] = :tenpoCode';
        $sql .= ' AND TBL_発注締時間.[配送ﾊﾟﾀｰﾝCD] = :haisouPatternCode';
        $sql .= " AND TBL_発注締時間.[発注日] = '9999/99/99'";
        $sql .= ' AND TBL_発注締時間.[当日納品区分] = 0';
        if ($requestData['eigyoshoCode']) {
            $sql .= ' AND TBL_発注締時間.[営業所CD] <> 0';
        }
        $sql .= 'GROUP BY';
        $sql .= '    TBL_発注締時間.[仕入先CD], TBL_発注締時間.[企業CD], TBL_発注締時間.[営業所CD], TBL_発注締時間.[店舗CD]';

        if ($requestData['juchuType'] === Tmf870Define::JUCHU_TYPE_ADDITIONAL) {
            $sql = str_replace('[M_発注締時間]', '[M_発注締時間_追加]', $sql);
        }

        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindIntValue('shiiresakiCode', $requestData['shiiresakiCode']);
        $stmt->bindIntValue('kigyoCode', $requestData['kigyoCode']);
        $stmt->bindIntValue('eigyoshoCode', $requestData['eigyoshoCode']);
        $stmt->bindIntValue('tenpoCode', $requestData['tenpoCode']);
        $stmt->bindIntValue('haisouPatternCode', $requestData['haisouPatternCode']);
        //１行の全項目取得
        try {
            return $stmt->selectFirstRow();
        } catch (AspitNoRecordException $e) {
            //空リストで返却
            return [];
        }
    }

    /**
     * 複写元祝日取得処理。
     *
     * @param array $requestData 遷移元画面からのリクエストデータ
     * @return array 複写元レコード
     * @throws AspitDatabaseException DBエラー発生時
     */
    public function selectTargetHolidayInfo(array $requestData): array
    {
        //SQL構築
        $sql = <<<SQL
SELECT
STRING_AGG(CONCAT([第何曜日],[曜日]), '') WITHIN GROUP (ORDER BY [第何曜日],[曜日]) AS [配送休日]
FROM [M_配送休日設定] AS TBL_配送基本 WITH(NOLOCK)
WHERE TBL_配送基本.[仕入先CD] = :shiiresakiCode
 AND TBL_配送基本.[企業CD] = :kigyoCode
 AND TBL_配送基本.[営業所CD] = :eigyoshoCode
 AND TBL_配送基本.[店舗CD] = :tenpoCode
 AND TBL_配送基本.[配送ﾊﾟﾀｰﾝCD] = :haisouPatternCode
SQL;

        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindIntValue('shiiresakiCode', $requestData['shiiresakiCode']);
        $stmt->bindIntValue('kigyoCode', $requestData['kigyoCode']);
        $stmt->bindIntValue('eigyoshoCode', $requestData['eigyoshoCode']);
        $stmt->bindIntValue('tenpoCode', $requestData['tenpoCode']);
        $stmt->bindIntValue('haisouPatternCode', $requestData['haisouPatternCode']);
        //１行の全項目取得
        try {
            $holiday = $stmt->selectFirstRow();
            //$holidayの加工
            $holiday['配送休日表示'] = $this->getHolidaysString($holiday['配送休日']);
            return $holiday;
        } catch (AspitNoRecordException $e) {
            //空リストで返却
            return [];
        }
    }

    //endregion

    //region insertメソッドでの利用を想定したメソッド群

    /**
     * 複写登録処理。(配送設定)
     *
     * @param array  $requestData    画面からのリクエストデータ
     * @param string $updateDateTime 更新日付
     * @throws AspitDatabaseException DBエラー発生時
     * @throws AspitException チェックエラー時
     */
    public function insertHaisouRecordCopy(array $requestData, string $updateDateTime)
    {
        //ワークテーブルから複写対象を取得
        $requestData['targetCopy'] = $this->selectCopyTarget($requestData['createDateTime']);
        $isAdditional = $requestData['juchuType'] === Tmf870Define::JUCHU_TYPE_ADDITIONAL;

        //発注日切替時間
        $dao = new MControlDao($this->info);
        $switchTime = $dao->selectData()['発注日切替時間'];

        $errorList = [];
        foreach ($requestData['targetCopy'] as $targetRow) {
            //事前削除
            $this->deleteHaisouMasterCopy($targetRow, $requestData['juchuType']);
            //INSERT実行
            $this->insertHaisouMasterTableCopy($targetRow, $updateDateTime, $requestData);
            if (!$isAdditional) {
                //事前削除
                $this->deleteHolidayMasterCopy($targetRow);
                //INSERT実行
                $this->insertHolidayTableCopy($targetRow, $updateDateTime, $requestData);
            }

            //配送設定と発注締時間の整合性チェック
            $errorList[] = $this->validateExistIncorrectShimeTimeAndGetMessage($targetRow, $switchTime, $isAdditional);
        }

        //エラーメッセージがあればロールバックし、画面に表示する
        $errorList = array_filter($errorList);
        if ($this->notEmpty($errorList)) {
            $message = "以下の理由により複写登録できません。\n" . implode("\n", $errorList);
            throw new AspitException($message, CODE_INSERT_FAILED);
        }
    }

    /**
     * 複写登録処理。(締時間設定)
     *
     * @param array  $requestData    画面からのリクエストデータ
     * @param string $updateDateTime 更新日付
     * @throws AspitDatabaseException DBエラー発生時
     * @throws AspitException チェックエラー時
     */
    public function insertShimeTimeRecordCopy(array $requestData, string $updateDateTime)
    {
        //ワークテーブルから複写対象を取得
        $requestData['targetCopy'] = $this->selectCopyTarget($requestData['createDateTime']);
        $isAdditional = $requestData['juchuType'] === Tmf870Define::JUCHU_TYPE_ADDITIONAL;

        //発注日切替時間
        $dao = new MControlDao($this->info);
        $switchTime = $dao->selectData()['発注日切替時間'];

        $errorList = [];
        foreach ($requestData['targetCopy'] as $targetRow) {
            //事前削除
            $this->deleteShimeTimeMasterCopy($targetRow, $requestData['juchuType']);
            //INSERT実行
            $this->insertShimeTimeMasterTableCopy($targetRow, $updateDateTime, $requestData);

            //配送設定と発注締時間の整合性チェック
            $errorList[] = $this->validateExistIncorrectShimeTimeAndGetMessage($targetRow, $switchTime, $isAdditional);
        }

        //エラーメッセージがあればロールバックし、画面に表示する
        $errorList = array_filter($errorList);
        if ($this->notEmpty($errorList)) {
            $message = "以下の理由により複写登録できません。\n" . implode("\n", $errorList);
            throw new AspitException($message, CODE_INSERT_FAILED);
        }
    }

    /**
     * [M_配送基本2014]の削除処理。
     *
     * @param array  $targetRow 複写先情報
     * @param string $juchuType 受注区分
     * @throws AspitDatabaseException DBエラー発生時
     */
    private function deleteHaisouMasterCopy(array $targetRow, string $juchuType)
    {
        //SQL構築
        $sql = <<<SQL
DELETE FROM [M_配送基本2014]
WHERE [仕入先CD] = :shiiresakiCode
 AND [企業CD] = :kigyoCode
 AND [営業所CD] = :eigyoshoCode
 AND [店舗CD] = :tenpoCode
 AND [配送ﾊﾟﾀｰﾝCD] = :haisouPatternCode
SQL;
        if ($juchuType === Tmf870Define::JUCHU_TYPE_ADDITIONAL) {
            $sql = str_replace('[M_配送基本2014]', '[M_配送基本2014_追加]', $sql);
        }

        if ($targetRow['参照区分'] === Tmf870Define::ROW_TYPE_EIGYOSHO) {
            $sql .= " AND [営業所CD] <> 0";
        }
        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindIntValue('shiiresakiCode', $targetRow['仕入先CD']);
        $stmt->bindIntValue('kigyoCode', $targetRow['企業CD']);
        $stmt->bindIntValue('eigyoshoCode', $targetRow['営業所CD']);
        $stmt->bindIntValue('tenpoCode', $targetRow['店舗CD']);
        $stmt->bindIntValue('haisouPatternCode', $targetRow['配送パターンCD']);
        //削除処理
        $stmt->executeSql();

    }

    /**
     * [M_配送休日設定]の削除処理。
     *
     * @param array $targetRow 複写先情報
     * @throws AspitDatabaseException DBエラー発生時
     */
    private function deleteHolidayMasterCopy(array $targetRow)
    {
        //SQL構築
        $sql = <<<SQL
DELETE FROM [M_配送休日設定]
WHERE [仕入先CD] = :shiiresakiCode
 AND [企業CD] = :kigyoCode
 AND [営業所CD] = :eigyoshoCode
 AND [店舗CD] = :tenpoCode
 AND [配送ﾊﾟﾀｰﾝCD] = :haisouPatternCode
SQL;
        if ($targetRow['参照区分'] === Tmf870Define::ROW_TYPE_EIGYOSHO) {
            $sql .= " AND [営業所CD] <> 0";
        }
        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindIntValue('shiiresakiCode', $targetRow['仕入先CD']);
        $stmt->bindIntValue('kigyoCode', $targetRow['企業CD']);
        $stmt->bindIntValue('eigyoshoCode', $targetRow['営業所CD']);
        $stmt->bindIntValue('tenpoCode', $targetRow['店舗CD']);
        $stmt->bindIntValue('haisouPatternCode', $targetRow['配送パターンCD']);
        //削除処理
        $stmt->executeSql();
    }

    /**
     * [M_配送基本2014]の登録処理。
     *
     * @param array  $targetRow      複写先情報
     * @param string $updateDateTime 更新日付
     * @param array  $requestData    画面からのリクエストデータ
     * @throws AspitDatabaseException DBエラー発生時
     */
    private function insertHaisouMasterTableCopy(array $targetRow, string $updateDateTime, array $requestData)
    {
        //SQL構築
        $sql = <<<SQL
INSERT INTO [M_配送基本2014]
([仕入先CD]
,[企業CD]
,[営業所CD]
,[店舗CD]
,[配送ﾊﾟﾀｰﾝCD]
,[納品日1]
,[納品日2]
,[納品日3]
,[納品日4]
,[納品日5]
,[納品日6]
,[納品日7]
,[ﾋﾟｯｷﾝｸﾞ日1]
,[ﾋﾟｯｷﾝｸﾞ日2]
,[ﾋﾟｯｷﾝｸﾞ日3]
,[ﾋﾟｯｷﾝｸﾞ日4]
,[ﾋﾟｯｷﾝｸﾞ日5]
,[ﾋﾟｯｷﾝｸﾞ日6]
,[ﾋﾟｯｷﾝｸﾞ日7]
,[祝祭日休業設定]
,[ﾕｰｻﾞID]
,[更新日付]
)
SELECT
 :copyToShiiresakiCode AS 仕入先CD
,:copyToKigyoCode AS 企業CD
,:copyToEigyoshoCode AS 営業所CD
,:copyToTenpoCode AS 店舗CD
,:copyToHaisouPatternCode AS 配送ﾊﾟﾀｰﾝCD
,TMP.[納品日1]
,TMP.[納品日2]
,TMP.[納品日3]
,TMP.[納品日4]
,TMP.[納品日5]
,TMP.[納品日6]
,TMP.[納品日7]
,TMP.[ﾋﾟｯｷﾝｸﾞ日1]
,TMP.[ﾋﾟｯｷﾝｸﾞ日2]
,TMP.[ﾋﾟｯｷﾝｸﾞ日3]
,TMP.[ﾋﾟｯｷﾝｸﾞ日4]
,TMP.[ﾋﾟｯｷﾝｸﾞ日5]
,TMP.[ﾋﾟｯｷﾝｸﾞ日6]
,TMP.[ﾋﾟｯｷﾝｸﾞ日7]
,TMP.[祝祭日休業設定]
,:userId AS ﾕｰｻﾞID
,:updateDateTime AS 更新日付
FROM [M_配送基本2014] AS TMP
WHERE [仕入先CD] = :copyFromShiiresakiCode
 AND [企業CD] = :copyFromKigyoCode
 AND [営業所CD] = :copyFromEigyoshoCode
 AND [店舗CD] = :copyFromTenpoCode
 AND [配送ﾊﾟﾀｰﾝCD] = :copyFromHaisouPatternCode
SQL;
        if ($requestData['juchuType'] === Tmf870Define::JUCHU_TYPE_ADDITIONAL) {
            $sql = str_replace('[M_配送基本2014]', '[M_配送基本2014_追加]', $sql);
        }

        if ($requestData['copyFromTenpoKbn'] === Tmf870Define::ROW_TYPE_EIGYOSHO) {
            $sql .= " AND [営業所CD] <> 0";
        }

        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindIntValue('copyToShiiresakiCode', $targetRow['仕入先CD']);
        $stmt->bindIntValue('copyToKigyoCode', $targetRow['企業CD']);
        $stmt->bindIntValue('copyToEigyoshoCode', $targetRow['営業所CD']);
        $stmt->bindIntValue('copyToTenpoCode', $targetRow['店舗CD']);
        $stmt->bindIntValue('copyToHaisouPatternCode', $targetRow['配送パターンCD']);
        $stmt->bindIntValue('copyFromShiiresakiCode', $requestData['copyFromShiiresakiCode']);
        $stmt->bindIntValue('copyFromKigyoCode', $requestData['copyFromKigyoCode']);
        $stmt->bindIntValue('copyFromEigyoshoCode', $requestData['copyFromEigyoshoCode']);
        $stmt->bindIntValue('copyFromTenpoCode', $requestData['copyFromTenpoCode']);
        $stmt->bindIntValue('copyFromHaisouPatternCode', $requestData['copyFromHaisouPatternCode']);
        $stmt->bindStrValue('userId', $this->getAspitSession()->logonUserId());
        $stmt->bindStrValue('updateDateTime', $updateDateTime);
        //登録処理
        $stmt->executeSql();
    }

    /**
     * [M_配送休日設定]の登録処理。
     *
     * @param array  $targetRow      複写先情報
     * @param string $updateDateTime 更新日付
     * @param array  $requestData    画面からのリクエストデータ
     * @throws AspitDatabaseException DBエラー発生時
     */
    private function insertHolidayTableCopy(array $targetRow, string $updateDateTime, array $requestData)
    {
        //SQL構築
        $sql = <<<SQL
INSERT INTO [M_配送休日設定]
([仕入先CD]
,[企業CD]
,[営業所CD]
,[店舗CD]
,[配送ﾊﾟﾀｰﾝCD]
,[第何曜日]
,[曜日]
,[ﾕｰｻﾞID]
,[更新日付]
)
SELECT
 :copyToShiiresakiCode AS 仕入先CD
,:copyToKigyoCode AS 企業CD
,:copyToEigyoshoCode AS 営業所CD
,:copyToTenpoCode AS 店舗CD
,:copyToHaisouPatternCode AS 配送ﾊﾟﾀｰﾝCD
,TMP.[第何曜日]
,TMP.[曜日]
,:userId AS ﾕｰｻﾞID
,:updateDateTime AS 更新日付
FROM [M_配送休日設定] AS TMP
WHERE [仕入先CD] = :copyFromShiiresakiCode
 AND [企業CD] = :copyFromKigyoCode
 AND [営業所CD] = :copyFromEigyoshoCode
 AND [店舗CD] = :copyFromTenpoCode
 AND [配送ﾊﾟﾀｰﾝCD] = :copyFromHaisouPatternCode
SQL;
        if ($requestData['copyFromTenpoKbn'] === Tmf870Define::ROW_TYPE_EIGYOSHO) {
            $sql .= " AND [営業所CD] <> 0";
        }

        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindIntValue('copyToShiiresakiCode', $targetRow['仕入先CD']);
        $stmt->bindIntValue('copyToKigyoCode', $targetRow['企業CD']);
        $stmt->bindIntValue('copyToEigyoshoCode', $targetRow['営業所CD']);
        $stmt->bindIntValue('copyToTenpoCode', $targetRow['店舗CD']);
        $stmt->bindIntValue('copyToHaisouPatternCode', $targetRow['配送パターンCD']);
        $stmt->bindIntValue('copyFromShiiresakiCode', $requestData['copyFromShiiresakiCode']);
        $stmt->bindIntValue('copyFromKigyoCode', $requestData['copyFromKigyoCode']);
        $stmt->bindIntValue('copyFromEigyoshoCode', $requestData['copyFromEigyoshoCode']);
        $stmt->bindIntValue('copyFromTenpoCode', $requestData['copyFromTenpoCode']);
        $stmt->bindIntValue('copyFromHaisouPatternCode', $requestData['copyFromHaisouPatternCode']);
        $stmt->bindStrValue('userId', $this->getAspitSession()->logonUserId());
        $stmt->bindStrValue('updateDateTime', $updateDateTime);
        //登録処理
        $stmt->executeSql();
    }

    /**
     * [M_発注締時間]の削除処理。
     *
     * @param array  $targetRow 複写先情報
     * @param string $juchuType 受注区分
     * @throws AspitDatabaseException DBエラー発生時
     */
    private function deleteShimeTimeMasterCopy(array $targetRow, string $juchuType)
    {
        //SQL構築
        $sql = <<<SQL
DELETE FROM [M_発注締時間]
 WHERE [仕入先CD] = :shiiresakiCode
 AND [企業CD] = :kigyoCode
 AND [営業所CD] = :eigyoshoCode
 AND [店舗CD] = :tenpoCode
 AND [配送ﾊﾟﾀｰﾝCD] = :haisouPatternCode
 AND [発注日] = '9999/99/99'
 AND [当日納品区分] = 0
SQL;
        if ($juchuType === Tmf870Define::JUCHU_TYPE_ADDITIONAL) {
            $sql = str_replace('[M_発注締時間]', '[M_発注締時間_追加]', $sql);
        }

        if ($targetRow['参照区分'] === Tmf870Define::ROW_TYPE_EIGYOSHO) {
            $sql .= " AND [営業所CD] <> 0";
        }
        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindIntValue('shiiresakiCode', $targetRow['仕入先CD']);
        $stmt->bindIntValue('kigyoCode', $targetRow['企業CD']);
        $stmt->bindIntValue('eigyoshoCode', $targetRow['営業所CD']);
        $stmt->bindIntValue('tenpoCode', $targetRow['店舗CD']);
        $stmt->bindIntValue('haisouPatternCode', $targetRow['配送パターンCD']);
        //SQL実行
        $stmt->executeSql();
    }

    /**
     * [M_発注締時間]の登録処理。
     *
     * @param array  $targetRow      複写先情報
     * @param string $updateDateTime 更新日付
     * @param array  $requestData    画面からのリクエストデータ
     * @throws AspitDatabaseException DBエラー発生時
     */
    private function insertShimeTimeMasterTableCopy(array $targetRow, string $updateDateTime, array $requestData)
    {
        //SQL構築
        $sql = <<<SQL
INSERT INTO [M_発注締時間]
([仕入先CD]
,[企業CD]
,[営業所CD]
,[店舗CD]
,[配送ﾊﾟﾀｰﾝCD]
,[発注日]
,[当日納品区分]
,[発注曜日]
,[発注締時間]
,[ﾕｰｻﾞID]
,[更新日付]
)
SELECT
 :copyToShiiresakiCode AS 仕入先CD
,:copyToKigyoCode AS 企業CD
,:copyToEigyoshoCode AS 営業所CD
,:copyToTenpoCode AS 店舗CD
,:copyToHaisouPatternCode AS 配送ﾊﾟﾀｰﾝCD
,'9999/99/99' AS 発注日
,0 AS 当日納品区分
,TMP.[発注曜日]
,TMP.[発注締時間]
,:userId AS ﾕｰｻﾞID
,:updateDateTime AS 更新日付
FROM [M_発注締時間] AS TMP
WHERE [仕入先CD] = :copyFromShiiresakiCode
 AND [企業CD] = :copyFromKigyoCode
 AND [営業所CD] = :copyFromEigyoshoCode
 AND [店舗CD] = :copyFromTenpoCode
 AND [配送ﾊﾟﾀｰﾝCD] = :copyFromHaisouPatternCode
 AND [発注日] = '9999/99/99'
 AND [当日納品区分] = 0
SQL;
        if ($requestData['juchuType'] === Tmf870Define::JUCHU_TYPE_ADDITIONAL) {
            $sql = str_replace('[M_発注締時間]', '[M_発注締時間_追加]', $sql);
        }

        if ($requestData['copyFromTenpoKbn'] === Tmf870Define::ROW_TYPE_EIGYOSHO) {
            $sql .= " AND [営業所CD] <> 0";
        }

        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindIntValue('copyToShiiresakiCode', $targetRow['仕入先CD']);
        $stmt->bindIntValue('copyToKigyoCode', $targetRow['企業CD']);
        $stmt->bindIntValue('copyToEigyoshoCode', $targetRow['営業所CD']);
        $stmt->bindIntValue('copyToTenpoCode', $targetRow['店舗CD']);
        $stmt->bindIntValue('copyToHaisouPatternCode', $targetRow['配送パターンCD']);
        $stmt->bindIntValue('copyFromShiiresakiCode', $requestData['copyFromShiiresakiCode']);
        $stmt->bindIntValue('copyFromKigyoCode', $requestData['copyFromKigyoCode']);
        $stmt->bindIntValue('copyFromEigyoshoCode', $requestData['copyFromEigyoshoCode']);
        $stmt->bindIntValue('copyFromTenpoCode', $requestData['copyFromTenpoCode']);
        $stmt->bindIntValue('copyFromHaisouPatternCode', $requestData['copyFromHaisouPatternCode']);
        $stmt->bindStrValue('userId', $this->getAspitSession()->logonUserId());
        $stmt->bindStrValue('updateDateTime', $updateDateTime);
        //登録処理
        $stmt->executeSql();
    }

    //endregion

    //region 不正な締時間チェック処理関連のメソッド群

    /**
     * 不正な締時間の存在チェックと結果メッセージ取得処理
     *
     * - updateまたはdelete時に使用する。
     * - ワークテーブル[WM_配送締時間設定_仕入先]をプロシージャで作成する。
     * - ワークテーブル[WM_配送締時間設定_仕入先]の登録内容をもとに不正な締時間の存在チェックを行う。
     * - ワークテーブル[WM_配送締時間設定_仕入先]は後続処理で不要なので、登録した分はデータ取得後に即レコード削除する。
     *
     * @param array  $targetRow    複写先情報
     * @param string $switchTime   発注日切替時間
     * @param bool   $isAdditional true：{プロシージャ名}_追加 を参照する
     * @return string エラーメッセージ
     * @throws AspitDatabaseException DBエラー発生時
     */
    private function validateExistIncorrectShimeTimeAndGetMessage(array $targetRow, string $switchTime, bool $isAdditional): string
    {
        //・更新対象の取得
        $targetName = "企業コード「{$targetRow['企業CD']}」";
        if ($targetRow['店舗CD'] > 0) {
            $targetName = "{$targetName}・店舗コード「{$targetRow['店舗CD']}」";
        } else if ($targetRow['営業所CD'] > 0) {
            $targetName = "{$targetName}・営業所コード「{$targetRow['営業所CD']}」";
        } else {
            $targetName = "{$targetName}の企業基本設定";
        }

        $createDateTime = date_create_immutable()->format(DateTimeUtility::DATE_TIME);

        //１．プロシージャ[PM_WM_配送締時間設定_仕入先作成]実行
        $this->executePMWMHaisouShimeTimeCreateShiiresaki($createDateTime, $targetRow['仕入先CD'], $targetRow['企業CD'], $targetRow['仕入先営業所CD'], $targetRow['店舗CD'], $targetRow['配送パターンCD'], $isAdditional);

        //２．発注締時間が納品日の翌日になっていないかチェックする
        //・[WM_配送締時間設定_仕入先]取得（基本締時間1～7、臨時締時間1～7）
        $data = $this->selectWMHaisouShimeTimeCreateShiiresakiWithReversedDate($createDateTime, $switchTime);
        //・基本締時間1～7と臨時締時間1～7について、不正な締時間になる曜日を抽出
        $list1 = [];
        $list2 = [];
        for ($i = 1; $i <= 7; $i++) {
            if ($this->notEmpty($data["基本締時間$i"])) {
                $list1[] = $i;
            }
            if ($this->notEmpty($data["臨時締時間$i"])) {
                $list2[] = $i;
            }
        }
        //・臨時締時間 > 基本締時間 の優先順でメッセージを取得
        if ($this->notEmpty($list2)) {
            //・[WM_配送締時間設定_仕入先]削除
            $this->deleteWMHaisouShimeTimeCreateShiiresaki($createDateTime);
            //・NGなのでメッセージ生成
            $list = array_map(function ($weekday) {
                return DateTimeUtility::getWeekdayAbbrByWeekdayNumber((string)$weekday) . '曜日';
            }, $list2);
            return "{$targetName}に複写すると、" . implode('、', $list) . "に受注日が納品日の翌日になる臨時設定が存在します。";
        } else if ($this->notEmpty($list1)) {
            //・[WM_配送締時間設定_仕入先]削除
            $this->deleteWMHaisouShimeTimeCreateShiiresaki($createDateTime);
            //・NGなのでメッセージ生成
            $list = array_map(function ($weekday) {
                return DateTimeUtility::getWeekdayAbbrByWeekdayNumber((string)$weekday) . '曜日';
            }, $list1);
            return "{$targetName}に複写すると、" . implode('、', $list) . "に受注日が納品日の翌日になる基本設定が存在します。";
        }

        //通常受注の場合、上位締時間と下位配送の設定状況によっては締時間が未設定になる場合があるため、締時間の存在チェックを行う。
        if (!$isAdditional) {
            //３．基本配送設定において締時間が設定されているかどうかチェックする
            //・[WM_配送締時間設定_仕入先]取得（基本配送：発注曜日）
            $data = $this->selectWMHaisouShimeTimeCreateShiiresakiWithBaseHaisouNonExistentShimeTime($createDateTime);
            if ($this->notEmpty($data)) {
                //・[WM_配送締時間設定_仕入先]削除
                $this->deleteWMHaisouShimeTimeCreateShiiresaki($createDateTime);
                //・NGなのでメッセージ生成
                $list = array_map(function ($weekday) {
                    return DateTimeUtility::getWeekdayAbbrByWeekdayNumber((string)$weekday) . '曜日';
                }, $data);
                return "{$targetName}に複写すると、" . implode('、', $list) . "に締時間が未設定になる基本配送が存在します。";
            }

            //４．臨時配送設定において締時間が設定されているかどうかチェックする
            //・[WM_配送締時間設定_仕入先]取得（臨時配送：納品日、納品曜日、発注日、発注曜日）
            $data = $this->selectWMHaisouShimeTimeCreateShiiresakiWithSpecialHaisouNonExistentShimeTime($createDateTime);
            if ($this->notEmpty($data)) {
                //・[WM_配送締時間設定_仕入先]削除
                $this->deleteWMHaisouShimeTimeCreateShiiresaki($createDateTime);
                //・NGなのでメッセージ生成
                $list = array_map(function ($weekday) {
                    return DateTimeUtility::getWeekdayAbbrByWeekdayNumber((string)$weekday) . '曜日';
                }, $data);
                return "{$targetName}に複写すると、" . implode('、', $list) . "に締時間が未設定になる臨時配送が存在します。";
            }
        }
        //・[WM_配送締時間設定_仕入先]削除
        $this->deleteWMHaisouShimeTimeCreateShiiresaki($createDateTime);

        //OK
        return '';
    }

    /**
     * プロシージャ[PM_WM_配送締時間設定_仕入先作成]の実行処理。
     *
     * @param string $createDateTime    作成日時
     * @param string $shiiresakiCode    仕入先CD
     * @param string $kigyoCode         企業CD
     * @param string $eigyoshoCode      営業所CD
     * @param string $tenpoCode         店舗CD
     * @param string $haisouPatternCode 配送パターンCD
     * @param bool   $isAdditional      true：{プロシージャ名}_追加 を参照する
     * @throws AspitDatabaseException DBエラー発生時
     */
    private function executePMWMHaisouShimeTimeCreateShiiresaki(string $createDateTime, string $shiiresakiCode, string $kigyoCode, string $eigyoshoCode, string $tenpoCode, string $haisouPatternCode, bool $isAdditional)
    {
        $sql = <<<SQL
EXECUTE [dbo].[PM_WM_配送締時間設定_仕入先作成]
 :createDateTime, :aspitId, :shiiresakiCode, :kigyoCode, :eigyoshoCode, :tenpoCode, :haisouPatternCode
SQL;
        if ($isAdditional) {
            $sql = str_replace('[PM_WM_配送締時間設定_仕入先作成]', '[PM_WM_配送締時間設定_仕入先作成_追加]', $sql);
        }

        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindStrValue('createDateTime', $createDateTime);
        $stmt->bindStrValue('aspitId', $this->getAspitID());
        $stmt->bindIntValue('shiiresakiCode', $shiiresakiCode);
        $stmt->bindStrValue('kigyoCode', $kigyoCode);
        if ($eigyoshoCode > 0) {
            $stmt->bindStrValue('eigyoshoCode', $eigyoshoCode);
        } else {
            $stmt->bindStrValue('eigyoshoCode', ''); //0は空文字に置換
        }
        if ($tenpoCode > 0) {
            $stmt->bindStrValue('tenpoCode', $tenpoCode);
        } else {
            $stmt->bindStrValue('tenpoCode', ''); //0は空文字に置換
        }
        $stmt->bindIntValue('haisouPatternCode', $haisouPatternCode);
        //SQL実行
        $stmt->executeSql();
    }

    /**
     * [WM_配送締時間設定_仕入先]の取得処理（不正な締時間チェック用）
     *
     * ・発注日（発注締時間）が納品日の後になっている場合、不正データとする。
     * ・データ無しの場合を正常として扱う。
     *
     * @param string $createDateTime 作成日時
     * @param string $switchTime     発注日切替時間
     * @return array 対象データ
     * @throws AspitDatabaseException DBエラー発生時
     */
    private function selectWMHaisouShimeTimeCreateShiiresakiWithReversedDate(string $createDateTime, string $switchTime): array
    {
        //SQL構築
        $sql = <<<SQL
SELECT
 MAX(CASE WHEN [納品曜日] = 1 AND [納品日] = '9999/99/99' THEN [発注締時間] END) AS 基本締時間1
,MAX(CASE WHEN [納品曜日] = 2 AND [納品日] = '9999/99/99' THEN [発注締時間] END) AS 基本締時間2
,MAX(CASE WHEN [納品曜日] = 3 AND [納品日] = '9999/99/99' THEN [発注締時間] END) AS 基本締時間3
,MAX(CASE WHEN [納品曜日] = 4 AND [納品日] = '9999/99/99' THEN [発注締時間] END) AS 基本締時間4
,MAX(CASE WHEN [納品曜日] = 5 AND [納品日] = '9999/99/99' THEN [発注締時間] END) AS 基本締時間5
,MAX(CASE WHEN [納品曜日] = 6 AND [納品日] = '9999/99/99' THEN [発注締時間] END) AS 基本締時間6
,MAX(CASE WHEN [納品曜日] = 7 AND [納品日] = '9999/99/99' THEN [発注締時間] END) AS 基本締時間7
,MAX(CASE WHEN [納品曜日] = 1 AND [納品日] <> '9999/99/99' THEN [発注締時間] END) AS 臨時締時間1
,MAX(CASE WHEN [納品曜日] = 2 AND [納品日] <> '9999/99/99' THEN [発注締時間] END) AS 臨時締時間2
,MAX(CASE WHEN [納品曜日] = 3 AND [納品日] <> '9999/99/99' THEN [発注締時間] END) AS 臨時締時間3
,MAX(CASE WHEN [納品曜日] = 4 AND [納品日] <> '9999/99/99' THEN [発注締時間] END) AS 臨時締時間4
,MAX(CASE WHEN [納品曜日] = 5 AND [納品日] <> '9999/99/99' THEN [発注締時間] END) AS 臨時締時間5
,MAX(CASE WHEN [納品曜日] = 6 AND [納品日] <> '9999/99/99' THEN [発注締時間] END) AS 臨時締時間6
,MAX(CASE WHEN [納品曜日] = 7 AND [納品日] <> '9999/99/99' THEN [発注締時間] END) AS 臨時締時間7
 FROM [WM_配送締時間設定_仕入先] WITH(NOLOCK)
 WHERE [作成日時] = :createDateTime
 AND [AspitID] = :aspitId
 AND [リードタイム] = 0
 AND [発注締時間] BETWEEN '00:00' AND :switchTime
 GROUP BY [企業CD], [営業所CD], [店舗CD], [配送ﾊﾟﾀｰﾝCD]
SQL;
        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindStrValue('createDateTime', $createDateTime);
        $stmt->bindStrValue('aspitId', $this->getAspitID());
        $stmt->bindStrValue('switchTime', $switchTime);
        //SQL実行
        try {
            return $stmt->selectFirstRow();
        } catch (AspitNoRecordException $e) {
            //不正データ無し
            return [];
        }
    }

    /**
     * [WM_配送締時間設定_仕入先]の取得処理（基本配送設定の締時間存在チェック用）
     *
     * ・基本配送設定において締時間が設定されていない場合、不正データとする。
     * ・データ無しの場合を正常として扱う。
     *
     * @param string $createDateTime 作成日時
     * @return array 対象データ
     * @throws AspitDatabaseException DBエラー発生時
     */
    private function selectWMHaisouShimeTimeCreateShiiresakiWithBaseHaisouNonExistentShimeTime(string $createDateTime): array
    {
        //SQL構築
        $sql = <<<SQL
SELECT DISTINCT
 [発注曜日]
 FROM [WM_配送締時間設定_仕入先] WITH(NOLOCK)
 WHERE [作成日時] = :createDateTime
 AND [AspitID] = :aspitId
 AND [納品日] = '9999/99/99'
 AND [発注締時間] = ''
SQL;
        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindStrValue('createDateTime', $createDateTime);
        $stmt->bindStrValue('aspitId', $this->getAspitID());
        //SQL実行
        return $stmt->selectFirstCol();
    }

    /**
     * [WM_配送締時間設定_仕入先]の取得処理（臨時配送設定の締時間存在チェック用）
     *
     * ・臨時配送設定において締時間が設定されていない場合、不正データとする。
     * ・データ無しの場合を正常として扱う。
     *
     * @param string $createDateTime 作成日時
     * @return array 対象データ
     * @throws AspitDatabaseException DBエラー発生時
     */
    private function selectWMHaisouShimeTimeCreateShiiresakiWithSpecialHaisouNonExistentShimeTime(string $createDateTime): array
    {
        //SQL構築
        $sql = <<<SQL
SELECT DISTINCT
 [発注曜日]
 FROM [WM_配送締時間設定_仕入先] WITH(NOLOCK)
 WHERE [作成日時] = :createDateTime
 AND [AspitID] = :aspitId
 AND [納品日] <> '9999/99/99'
 AND [発注締時間] = ''
SQL;
        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindStrValue('createDateTime', $createDateTime);
        $stmt->bindStrValue('aspitId', $this->getAspitID());
        //SQL実行
        return $stmt->selectFirstCol();
    }

    /**
     * [WM_配送締時間設定_仕入先]の削除処理。
     *
     * @param string $createDateTime 作成日時
     * @throws AspitDatabaseException DBエラー発生時
     */
    private function deleteWMHaisouShimeTimeCreateShiiresaki(string $createDateTime)
    {
        //SQL構築
        $sql = <<<SQL
DELETE FROM [WM_配送締時間設定_仕入先]
 WHERE [作成日時] = :createDateTime
 AND [AspitID] = :aspitId
SQL;
        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindStrValue('createDateTime', $createDateTime);
        $stmt->bindStrValue('aspitId', $this->getAspitID());
        //SQL実行
        $stmt->executeSql();
    }

    //endregion
}
