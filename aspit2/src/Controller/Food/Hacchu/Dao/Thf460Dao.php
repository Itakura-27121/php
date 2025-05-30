<?php
/**
 * Aspit
 */
declare(strict_types=1);

namespace App\Controller\Food\Hacchu\Dao;

//インポート
use App\Common\Dao\Food\Hacchu\HacchuDao;
use App\Common\Enum\Food\Hacchu\DeliveryType;
use App\Common\Exception\AspitDatabaseException;
use App\Common\Exception\AspitNoRecordException;
use App\Common\Exception\AspitRecordLimitOverException;
use App\Common\Item\AspitItem;
use App\Common\Item\Food\Hacchu\ShokuzaiCriteria;
use App\Common\Item\PagingItem;
use App\Common\Utility\DateTimeUtility;
use App\Common\Utility\NumberUtility;
use App\Controller\Food\Hacchu\Item\Thf460DeliveryPatternData;
use DateTimeImmutable;

/**
 * 「売上予測発注」画面のDAOクラス。
 *
 * @category DataAccessObject
 * @version  Rev 18.2.6   No.17_086  発注支援機能改修(s-822) 新規作成 by 吉村
 * @version  Rev 18.4.23  No.18_011  棚卸数の原価への反映と食材管理マスタの改修(s-833) 同一発注日・複数納品日に対応 by 吉村
 * @version  Rev 18.12.18 保守対応・「isRegistered：発注入力済み検索かどうか」の取り扱いを修正 by 吉村
 * @version  Rev 25.4.3   V2A9-1201 不正発注データの制御の件 (s-1409) by 山下
 */
class Thf460Dao extends HacchuDao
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
     * 発注基本マスタ情報（[M_発注ｺﾝﾄﾛｰﾙ]の情報）の取得処理。
     *
     * @return array [M_発注ｺﾝﾄﾛｰﾙ]の情報
     *               [
     *               '現在日時'                        => 'yyyy/MM/dd HH:mm:ss形式',
     *               '食材中分類表示'                  => '0:表示しない/1:発注(週間発注)入力の検索条件に表示する',
     *               '発注分類表示内容_選択なし'       => '1:発注分類リストに「全ての発注分類」を表示する',
     *               '発注分類表示内容_未登録'         => '1:発注分類リストに「オーダーブック未登録食材」を表示する',
     *               '発注分類表示内容_全食材'         => '1:発注分類リストに「オーダーブック登録済み全食材」を表示する',
     *               '発注分類表示制御使用ﾌﾗｸﾞ_仕入先' => '0:使用しない/1:使用する',
     *               '発注分類表示制御使用ﾌﾗｸﾞ_部門'   => '0:使用しない/1:使用する',
     *               'ｿﾌﾒﾘ使用ﾌﾗｸﾞ'                    => '0:使用しない/1:使用する',
     *               ]
     * @throws AspitNoRecordException 取得データなしの場合
     * @throws AspitDatabaseException DBエラー発生時
     */
    public function selectMHacchuControl(): array
    {
        //SQL構築
        $sql = <<<SQL
SELECT
 REPLACE(CONVERT(VARCHAR, GETDATE(), 120), '-', '/') AS 現在日時
,[食材中分類表示]
,[発注分類表示内容_選択なし]
,[発注分類表示内容_未登録]
,[発注分類表示内容_全食材]
,[発注分類表示制御使用ﾌﾗｸﾞ_仕入先]
,[発注分類表示制御使用ﾌﾗｸﾞ_部門]
,[ｿﾌﾒﾘ使用ﾌﾗｸﾞ]
 FROM [M_発注ｺﾝﾄﾛｰﾙ] WITH(NOLOCK)
 WHERE [企業CD] = :kigyoCode
SQL;
        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindIntValue('kigyoCode', $this->getAspitSession()->workComCode());
        //１行を[項目名 => 値]形式の１次元配列で読み込む
        return $stmt->selectFirstRow();
    }


    /**
     * 発注棚卸差異日数の取得処理。
     *
     * @param string|int $tenpoCode 店舗CD
     * @return string 発注棚卸差異日数
     * @throws AspitDatabaseException DBエラー発生時
     */
    public function selectDiffOfHacchuAndTanaoroshi($tenpoCode): string
    {
        //SQL構築
        $sql = <<<SQL
SELECT TOP 1
 [差異日数]
 FROM [dbo].[M_発注棚卸差異日数]
 WHERE [企業CD] = :kigyoCode
 AND [店舗CD] IN (0, :tenpoCode)
 ORDER BY
 [店舗CD] DESC
SQL;
        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindIntValue('kigyoCode', $this->getAspitSession()->workComCode());
        $stmt->bindIntValue('tenpoCode', $tenpoCode);
        //単一項目取得
        try {
            return $stmt->selectFirstData();
        } catch (AspitNoRecordException $e) {
            return '0';
        }
    }

    // メモ：検索画面向けの関数ココマデ
    /////////////////////////////////////////////////////////////////////////////////////////////////////////

    /**
     * 店舗の部門存在判定検証処理
     *
     * 部門CDが0の時に呼び出す想定
     * 部門マスタが存在するならば、部門の指定は必須なので不正
     *
     * @param array $formData
     * @return bool 店舗の部門存在有無
     *
     * @throws AspitDatabaseException DBエラー時
     */
    public function validateExistsBumon(array $formData): bool
    {
        //SQL構築
        $sql = <<<SQL
SELECT * FROM [M_部門] WITH(NOLOCK)
 WHERE [企業CD] = :kigyoCode
   AND [店舗CD] = :tenpoCode
   AND [終了日付] >= :baseDate
SQL;
        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindIntValue('kigyoCode', $this->getAspitSession()->workComCode());
        $stmt->bindIntValue('tenpoCode', $formData['tenpoCode']);
        $stmt->bindStrValue('baseDate', $formData['hacchuDate']);

        return $stmt->selectExistData();
    }

    /**
     * 部門CDと発注分類CDとの妥当性検証処理
     *
     * 部門CDと発注分類CDの両方が指定された時に呼び出す想定
     * 部門CDによって発注分類CDが制限されるケースで、定義外の組み合わせならば不正
     *
     * @param array $formData
     * @return bool 部門-発注分類の存在有無
     *
     * @throws AspitDatabaseException DBエラー時
     */
    public function validateBumonHacchuBunrui(array $formData): bool
    {
        //SQL構築
        $sql = <<<SQL
SELECT * FROM [M_発注ｺﾝﾄﾛｰﾙ] WITH(NOLOCK)
 WHERE [M_発注ｺﾝﾄﾛｰﾙ].[企業CD] = :kigyoCode
   AND [M_発注ｺﾝﾄﾛｰﾙ].[発注分類表示制御使用ﾌﾗｸﾞ_部門] = 1

SQL;
        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindIntValue('kigyoCode', $this->getAspitSession()->workComCode());

        if (!$stmt->selectExistData()) return true;
        //検査続行
        //SQL構築
        $sql = <<<SQL
SELECT * FROM [M_部門発注分類選択] WITH(NOLOCK)
 WHERE [企業CD] = :kigyoCode
   AND [店舗CD] = :tenpoCode
   AND [部門CD] = :bumonCode
   AND [発注分類CD] = :hacchuBunruiCode
   AND [業店判断ﾌﾗｸﾞ] = :tenpoGyotaiKubun
   AND EXISTS(
       SELECT *
         FROM [M_発注ｺﾝﾄﾛｰﾙ] WITH(NOLOCK)
        WHERE [M_発注ｺﾝﾄﾛｰﾙ].[企業CD] = [M_部門発注分類選択].[企業CD]
          AND [M_発注ｺﾝﾄﾛｰﾙ].[発注分類表示制御使用ﾌﾗｸﾞ_部門] = 1
   )
SQL;
        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindIntValue('kigyoCode', $this->getAspitSession()->workComCode());
        $stmt->bindIntValue('tenpoCode', $formData['tenpoCode']);
        $stmt->bindIntValue('bumonCode', $formData['bumonCode']);
        $stmt->bindIntValue('hacchuBunruiCode', $formData['hacchuBunruiCode']);
        // 業店判断ﾌﾗｸﾞ テーブル定義上：業態発注分類→0、店舗発注分類→1 のため、値を反転
        $stmt->bindIntValue('tenpoGyotaiKubun', $formData['tenGyoKubunOfHacchuBunrui'] === '0' ? '1' : '0');

        return $stmt->selectExistData();
    }

    /**
     * 抽出最大件数を取得
     *
     * @return int 抽出最大件数
     */
    public function selectShokuzaiLimit(): int
    {
        //SQL構築
        $sql = <<<SQL
SELECT TOP 1
 [発注入力表示件数]
 FROM [M_発注表示件数]
 WHERE [企業CD] IN (0, :kigyoCode)
 ORDER BY
 [企業CD] DESC
SQL;
        try {
            //プリペアドステートメント
            $stmt = $this->prepare($sql);
            $stmt->bindIntValue('kigyoCode', $this->getAspitSession()->workComCode());
            //単一項目取得
            return (int)$stmt->selectFirstData();
        } catch (AspitNoRecordException $e) {
            return 10000;
        } catch (AspitDatabaseException $e) {
            return 10000;
        }
    }

    /**
     * [WH_売上予測発注_入力更新]に対する検索条件を使用したワークデータ作成処理。
     *
     * @param string $createDateTime [WH_売上予測発注_入力更新].[作成日時]
     * @param array  $criteria       検索条件
     *                               [
     *                               'tenpoCode'                  => 店舗CD,
     *                               'bumonCode'                  => 部門CD,
     *                               'hacchuDate'                 => 発注日,
     *                               'tanaoroshiDate'             => 棚卸日,
     *                               'hacchuBunrui'               => 「発注分類」セレクトボックスの値,
     *                               'daiBunruiCode'              => 大分類CD,
     *                               'chuBunruiCode'              => 中分類CD,
     *                               'shiiresakiAndDeliveryBumon' => 「仕入先＋配送部門」セレクトボックスの値,
     *                               'deliveryPatternCode'        => 配送パターンCD,
     *                               'shokuzaiCodeFrom'           => 企業食材CD(From),
     *                               'shokuzaiCodeTo'             => 企業食材CD(To),
     *                               'shokuzaiCodeList'           => 企業食材CD(複数),
     *                               'shokuzaiCodeMethod'         => 企業食材CD(指定方法),
     *                               'shokuzaiName'               => 企業食材名称(LIKE検索),
     *                               'displayOrder'               => 表示順,
     *                               'inputWay'                   => 入力方法,
     *                               'isRegistered'               => 1:発注入力済み検索、0:通常,
     *                               ]
     * @param int    $limit          抽出最大件数
     * @return int 結果コード（正常時：CODE_SUCCESSFUL、食材無し：CODE_NO_RECORD、食材多すぎ：CODE_SEARCHED_RECORD_LIMIT_OVER）
     * @throws AspitDatabaseException DBエラー発生時
     */
    public function insertWorkBySearchCriteria(string $createDateTime, array $criteria, int $limit): int
    {
        //・表示対象となる食材データの抽出
        //－＞食材使用可否の基準日は棚卸日。
        //－＞抽出項目は今回固定。中分類名：不要、発注単位名称(12)：必要、単価単位名称：不要
        //－＞「発注入力済み検索かどうか」を渡す。
        $shokuzaiCriteria = new ShokuzaiCriteria($criteria);
        $shokuzaiCriteria->setBaseDate($criteria['tanaoroshiDate']);
        $shokuzaiCriteria->setDisableAddedDelivery(true);
        if ($criteria['isRegistered']) {
            $shokuzaiCriteria->setIsRegistered(true);
        }
        $choiceItemList = [['項目ID' => '12'], ['項目ID' => '27']]; //抽出項目パラメータは今回固定で指定。
        try {
            $shokuzaiDataList = $this->selectShokuzaiDataList($shokuzaiCriteria, $choiceItemList, $limit);
        } catch (AspitNoRecordException $e) {
            return CODE_NO_RECORD;
        } catch (AspitRecordLimitOverException $e) {
            return CODE_SEARCHED_RECORD_LIMIT_OVER;
        }

        //・抽出した食材データを、[WH_売上予測発注_中間ワーク_食材]に登録
        $this->insertWorkOfShokuzai($createDateTime, $criteria, $shokuzaiDataList);

        //・食材の中間ワークなどを元に、配送可否判定をしながら[WH_売上予測発注_中間ワーク_配送パターン]を登録
        $this->deleteWorkOfDeliveryPatternByKey($createDateTime);
        $patternDataList = $this->selectPatternData_ByWorkOfShokuzai($createDateTime);
        foreach ($patternDataList as $patternData) {
            $count = $this->insertWorkOfDeliveryPattern($createDateTime, $criteria['hacchuDate'], $criteria['tanaoroshiDate'], $patternData);
            if ($count === 0) {
                //・配送不可の配送パターン毎に[WH_売上予測発注_中間ワーク_食材]を更新
                $this->updateWorkOfShokuzai_ForExcludeDeliveryDisabled($createDateTime, $patternData);
            }
        }

        //・レコード数調整のため、[WH_売上予測発注_中間ワーク_食材]の「表示対象フラグ」を更新
        $this->updateWorkOfShokuzai_ForExcludeUnusable($createDateTime);
        $this->updateWorkOfShokuzai_ForExcludeNotFirst($createDateTime);

        //・中間ワークなどを元に、[WH_売上予測発注_入力更新]を登録
        $this->insertWorkOfMain($createDateTime, $criteria['hacchuDate'], $criteria['tanaoroshiDate'], boolval($criteria['isRegistered']));

        //・中間ワークなどを元に、[WH_売上予測発注_日別必要数]を登録
        $this->deleteWorkOfDailyNecessaryAmountByKey($createDateTime);
        $this->insertWorkOfDailyNecessaryAmount($createDateTime, $criteria['tanaoroshiDate']);

        //・日別必要数ワークを元に、[WH_売上予測発注_入力更新]の「使用想定期間の前日在庫数～必要数」を更新
        $this->updateWorkOfMainByWorkOfDailyNecessaryAmount($createDateTime);

        //・ワークテーブル[WH_売上予測発注_入力更新]の行番号を更新
        $this->updateWorkRowNumber($createDateTime, $criteria['displayOrder']);

        return CODE_SUCCESSFUL;
    }

    /**
     * 抽出食材データの、[WH_売上予測発注_中間ワーク_食材]への登録処理。
     *
     * @param string $createDateTime   ワーク作成日時
     * @param array  $criteria         検索条件
     * @param array  $shokuzaiDataList 食材データ
     * @throws AspitDatabaseException DBエラー発生時
     */
    private function insertWorkOfShokuzai(string $createDateTime, array $criteria, array $shokuzaiDataList)
    {
        $aspitId = $this->getAspitID();
        $kigyoCode = $this->getAspitSession()->workComCode();
        //SQL構築(事前削除)
        $sql = <<<SQL
DELETE FROM [dbo].[WH_売上予測発注_中間ワーク_食材]
 WHERE [dbo].[WH_売上予測発注_中間ワーク_食材].[作成日時] = :createDateTime
 AND [dbo].[WH_売上予測発注_中間ワーク_食材].[AspitID] = :aspitID
SQL;
        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindStrValue('createDateTime', $createDateTime);
        $stmt->bindStrValue('aspitID', $aspitId);
        //DELETE実行
        $stmt->executeSql();

        //登録データをパラメータが2100個以下になるように分割（1レコードにつきパラメータは45個なので、１ＳＱＬ40レコードなら安全）
        $recordListList = [];
        $recordList = [];
        $count = 0;
        foreach ($shokuzaiDataList as $recordData) {
            if ($recordData['仕入先CD'] > 0 || $recordData['配送部門CD'] > 0) {
                $recordList[] = $recordData;
                $count++;
                if ($count === 40) {
                    $recordListList[] = $recordList;
                    $recordList = [];
                    $count = 0;
                }
            }
        }
        if ($count > 0) {
            $recordListList[] = $recordList;
        }

        foreach ($recordListList as $recordList) {
            //SQL構築(登録)
            $sql = /** @lang text */
                <<<PARTS
INSERT INTO [WH_売上予測発注_中間ワーク_食材]
([作成日時]
,[AspitID]
,[企業CD]
,[店舗CD]
,[部門CD]
,[食材CD]
,[業者食材CD]
,[食材名]
,[食材カナ名]
,[規格]
,[入数]
,[小数発注]
,[発注単位]
,[単価単位]
,[発注単価]
,[単価]
,[仕入先CD]
,[営業所CD]
,[配送部門CD]
,[仕入先配送部門名称]
,[大分類CD]
,[大分類名]
,[科目CD]
,[中分類CD]
,[中分類名]
,[発注分類CD]
,[優先順位]
,[配送パターンCD]
,[配送パターン名]
,[開始日]
,[終了日]
,[半製品区分]
,[店舗単価適用フラグ]
,[店舗売価]
,[本部売価]
,[新振替単価開始日]
,[振替単価適用区分]
,[振替単価]
,[新振替単価適用区分]
,[新振替単価]
,[新半製品開始日]
,[半製品原価]
,[新半製品原価]
,[発注量制限数]
,[表示対象フラグ]
) VALUES
PARTS;
            $partsList = [];
            foreach ($recordList as $idx => $recordData) {
                $key = str_pad(strval($idx), 2, '0', STR_PAD_LEFT);
                $partsList[] = <<<PARTS
(:createDateTime_{$key}
,:aspitID_{$key}
,:kigyoCode_{$key}
,:tenpoCode_{$key}
,:bumonCode_{$key}
,:kigyoShokuzaiCode_{$key}
,:gyoshaShokuzaiCode_{$key}
,:kigyoShokuzaiName_{$key}
,:kigyoShokuzaiKana_{$key}
,:kikaku_{$key}
,:irisu_{$key}
,:decimalHacchu_{$key}
,:unitOfHacchu_{$key}
,:unitOfTanka_{$key}
,:tankaOfHacchu_{$key}
,:tanka_{$key}
,:shiiresakiCode_{$key}
,:eigyoshoCode_{$key}
,:deliveryBumonCode_{$key}
,:shiireName_{$key}
,:daibunruiCode_{$key}
,:daibunruiName_{$key}
,:kamokuCode_{$key}
,:chubunruiCode_{$key}
,:chubunruiName_{$key}
,:hacchuBunruiCode_{$key}
,:priority_{$key}
,:deliveryPatternCode_{$key}
,:deliveryPatternName_{$key}
,:dateFrom_{$key}
,:dateTo_{$key}
,:hanseihinKubun_{$key}
,:tenpoTankaFlag_{$key}
,:tenpoBaika_{$key}
,:honbuBaika_{$key}
,:startDateOfFurikaeTanka_New_{$key}
,:furikaeTankaMethod_{$key}
,:furikaeTanka_{$key}
,:furikaeTankaMethod_New_{$key}
,:furikaeTanka_New_{$key}
,:startDateOfHanseihin_New_{$key}
,:hanseihinGenka_{$key}
,:hanseihinGenka_New_{$key}
,:hacchuLimitAmount_{$key}
,1
)
PARTS;
            }
            $sql .= implode(',', $partsList);

            //プリペアドステートメント
            $stmt = $this->prepare($sql, 60);
            foreach ($recordList as $idx => $recordData) {
                $key = str_pad(strval($idx), 2, '0', STR_PAD_LEFT);
                $stmt->bindStrValue('createDateTime_' . $key, $createDateTime);
                $stmt->bindStrValue('aspitID_' . $key, $aspitId);
                $stmt->bindIntValue('kigyoCode_' . $key, $kigyoCode);
                $stmt->bindIntValue('tenpoCode_' . $key, $criteria['tenpoCode']);
                $stmt->bindIntValue('bumonCode_' . $key, $criteria['bumonCode']);
                $stmt->bindStrValue('kigyoShokuzaiCode_' . $key, $recordData['企業食材CD']);
                $stmt->bindStrValue('gyoshaShokuzaiCode_' . $key, $recordData['業者食材CD']);
                $stmt->bindStrValue('kigyoShokuzaiName_' . $key, $recordData['企業食材名称']);
                $stmt->bindStrValue('kigyoShokuzaiKana_' . $key, $recordData['企業食材ｶﾅ名称']);
                $stmt->bindStrValue('kikaku_' . $key, $recordData['規格']);
                $stmt->bindDecValue('irisu_' . $key, $recordData['入数']);
                $stmt->bindIntValue('decimalHacchu_' . $key, $recordData['小数発注ﾌﾗｸﾞ_ﾃｷｽﾄﾎﾞｯｸｽ']);
                $stmt->bindStrValue('unitOfHacchu_' . $key, $recordData['発注単位']);
                $stmt->bindStrValue('unitOfTanka_' . $key, $recordData['単価単位']);
                $stmt->bindDecValue('tankaOfHacchu_' . $key, $recordData['発注単価']);
                $stmt->bindDecValue('tanka_' . $key, $recordData['単価']);
                if ($recordData['配送部門CD'] == 0) {
                    $stmt->bindIntValue('shiiresakiCode_' . $key, $recordData['仕入先CD']);
                    $stmt->bindIntValue('eigyoshoCode_' . $key, $recordData['営業所CD']);
                    $stmt->bindIntValue('deliveryBumonCode_' . $key, 0);
                    $stmt->bindStrValue('shiireName_' . $key, $recordData['仕入先名']);
                } else {
                    $stmt->bindIntValue('shiiresakiCode_' . $key, 0);
                    $stmt->bindIntValue('eigyoshoCode_' . $key, 0);
                    $stmt->bindIntValue('deliveryBumonCode_' . $key, $recordData['配送部門CD']);
                    $stmt->bindStrValue('shiireName_' . $key, $recordData['配送部門名']);
                }
                $stmt->bindIntValue('daibunruiCode_' . $key, $recordData['大分類CD']);
                $stmt->bindStrValue('daibunruiName_' . $key, $recordData['大分類名称']);
                $stmt->bindIntValue('kamokuCode_' . $key, $recordData['科目CD']);
                $stmt->bindIntValue('chubunruiCode_' . $key, $recordData['中分類CD']);
                $stmt->bindStrValue('chubunruiName_' . $key, $recordData['中分類名称']);
                $stmt->bindIntValue('hacchuBunruiCode_' . $key, $recordData['発注分類CD']);
                $stmt->bindIntValue('priority_' . $key, $recordData['優先順位']);
                $stmt->bindIntValue('deliveryPatternCode_' . $key, $recordData['配送ﾊﾟﾀｰﾝCD']);
                $stmt->bindStrValue('deliveryPatternName_' . $key, $recordData['配送ﾊﾟﾀｰﾝ名称']);
                $stmt->bindStrValue('dateFrom_' . $key, $recordData['開始日']);
                $stmt->bindStrValue('dateTo_' . $key, $recordData['終了日']);
                $stmt->bindIntValue('hanseihinKubun_' . $key, $recordData['半製品区分']);
                $stmt->bindIntValue('tenpoTankaFlag_' . $key, $recordData['店舗単価適用ﾌﾗｸﾞ']);
                $stmt->bindDecValue('tenpoBaika_' . $key, $recordData['店舗売価']);
                $stmt->bindDecValue('honbuBaika_' . $key, $recordData['本部売価']);
                $stmt->bindStrValue('startDateOfFurikaeTanka_New_' . $key, $recordData['新振替単価開始日']);
                $stmt->bindIntValue('furikaeTankaMethod_' . $key, $recordData['振替単価適用区分']);
                $stmt->bindDecValue('furikaeTanka_' . $key, $recordData['振替単価']);
                $stmt->bindIntValue('furikaeTankaMethod_New_' . $key, $recordData['新振替単価適用区分']);
                $stmt->bindDecValue('furikaeTanka_New_' . $key, $recordData['新振替単価']);
                $stmt->bindStrValue('startDateOfHanseihin_New_' . $key, $recordData['新半製品開始日']);
                $stmt->bindDecValue('hanseihinGenka_' . $key, $recordData['半製品原価']);
                $stmt->bindDecValue('hanseihinGenka_New_' . $key, $recordData['新半製品原価']);
                $stmt->bindDecValue('hacchuLimitAmount_' . $key, $recordData['発注量制限数']);
            }
            //INSERT実行
            $stmt->executeSql();
        }
    }

    /**
     * [WH_売上予測発注_中間ワーク_配送パターン]の事前削除処理。
     *
     * @param string $createDateTime ワーク作成日時
     * @throws AspitDatabaseException DBエラー発生時
     */
    private function deleteWorkOfDeliveryPatternByKey(string $createDateTime)
    {
        //SQL構築
        $sql = <<<SQL
DELETE FROM [dbo].[WH_売上予測発注_中間ワーク_配送パターン]
 WHERE [dbo].[WH_売上予測発注_中間ワーク_配送パターン].[作成日時] = :createDateTime
 AND [dbo].[WH_売上予測発注_中間ワーク_配送パターン].[AspitID] = :aspitID
SQL;
        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindStrValue('createDateTime', $createDateTime);
        $stmt->bindStrValue('aspitID', $this->getAspitID());
        //DELETE実行
        $stmt->executeSql();
    }

    /**
     * [WH_売上予測発注_中間ワーク_食材]を配送パターンでグルーピングしたデータの抽出処理。
     *
     * @param string $createDateTime ワーク作成日時
     * @return Thf460DeliveryPatternData[] [WH_売上予測発注_中間ワーク_食材]を配送パターンでグルーピングしたデータ
     * @throws AspitDatabaseException DBエラー発生時
     */
    private function selectPatternData_ByWorkOfShokuzai(string $createDateTime): array
    {
        //SQL構築
        $sql = <<<SQL
SELECT DISTINCT
 [企業CD]
,[店舗CD]
,[部門CD]
,[仕入先CD]
,[配送部門CD]
,[営業所CD]
,[配送パターンCD]
 FROM [WH_売上予測発注_中間ワーク_食材] WITH(NOLOCK)
 WHERE [作成日時] = :createDateTime
 AND [AspitID] = :aspitID
SQL;
        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindStrValue('createDateTime', $createDateTime);
        $stmt->bindStrValue('aspitID', $this->getAspitID());
        $list = $stmt->selectArrayData();

        //詰め替えと、祝祭日休業設定などの取得
        $resultList = [];
        foreach ($list as $item) {
            $deliveryPatternData = new Thf460DeliveryPatternData($item);
            try {
                //SQL構築
                switch ($deliveryPatternData->getDeliveryType()) {
                    case DeliveryType::SHIIRESAKI:
                        //配送ﾊﾟﾀｰﾝ営業所CD・配送ﾊﾟﾀｰﾝ店舗CD・祝祭日休業設定の取得
                        $sql = <<<SQL
SELECT TOP 1
  [営業所CD]
, [店舗CD]
, [祝祭日休業設定]
FROM [M_配送基本2014]
WHERE [企業CD] = :kigyoCode
 AND  [店舗CD] IN (:tenpoCode, 0)
 AND  [仕入先CD] = :shiiresakiCode
 AND  [営業所CD] IN (:eigyoshoCode, 0)
 AND  [配送ﾊﾟﾀｰﾝCD] = :deliveryPatternCode
ORDER BY
  [店舗CD] DESC
, [営業所CD] DESC
SQL;
                        break;
                    case DeliveryType::DELIVERY_BUMON:
                        //地区CD取得
                        $sql = 'SELECT [地区CD] FROM [M_店舗] WITH(NOLOCK) WHERE [企業CD] = :kigyoCode AND [店舗CD] = :tenpoCode';
                        //プリペアドステートメント
                        $stmt = $this->prepare($sql);
                        $stmt->bindIntValue('kigyoCode', $deliveryPatternData->getKigyoCode());
                        $stmt->bindIntValue('tenpoCode', $deliveryPatternData->getTenpoCode());
                        $chikuCode = $stmt->selectFirstData();
                        $deliveryPatternData->setChikuCode($chikuCode);

                        //配送ﾊﾟﾀｰﾝ地区CD・配送ﾊﾟﾀｰﾝ店舗CD・祝祭日休業設定の取得
                        $sql = <<<SQL
SELECT TOP 1
  [地区CD]
, [店舗CD]
, [祝祭日休業設定]
FROM [M_配送部門用配送基本2014]
WHERE [企業CD] = :kigyoCode
 AND  [配送部門CD] = :deliveryBumonCode
 AND  [店舗CD] IN (:tenpoCode, 0)
 AND  [地区CD] IN (:chikuCode, 0)
 AND  [配送ﾊﾟﾀｰﾝCD] = :deliveryPatternCode
ORDER BY
  [店舗CD] DESC
, [地区CD] DESC
SQL;
                        break;
                }
                //プリペアドステートメント
                $stmt = $this->prepare($sql);
                $stmt->bindIntValue('kigyoCode', $deliveryPatternData->getKigyoCode());
                $stmt->bindIntValue('tenpoCode', $deliveryPatternData->getTenpoCode());
                $stmt->bindIntValue('deliveryPatternCode', $deliveryPatternData->getDeliveryPatternCode());
                switch ($deliveryPatternData->getDeliveryType()) {
                    case DeliveryType::SHIIRESAKI:
                        $stmt->bindIntValue('shiiresakiCode', $deliveryPatternData->getShiiresakiCode());
                        $stmt->bindIntValue('eigyoshoCode', $deliveryPatternData->getEigyoshoCode());
                        break;
                    case DeliveryType::DELIVERY_BUMON:
                        $stmt->bindIntValue('deliveryBumonCode', $deliveryPatternData->getDeliveryBumonCode());
                        $stmt->bindIntValue('chikuCode', $deliveryPatternData->getChikuCode());
                        break;
                }
                //１行の全項目取得用
                $row = $stmt->selectFirstRow();
                switch ($deliveryPatternData->getDeliveryType()) {
                    case DeliveryType::SHIIRESAKI:
                        $deliveryPatternData->setDeliveryPatternEigyoshoCode($row['営業所CD']);
                        $deliveryPatternData->setDeliveryPatternTenpoCode($row['店舗CD']);
                        $deliveryPatternData->setHolidaysClosed($row['祝祭日休業設定']);
                        break;
                    case DeliveryType::DELIVERY_BUMON:
                        $deliveryPatternData->setDeliveryPatternChikuCode($row['地区CD']);
                        $deliveryPatternData->setDeliveryPatternTenpoCode($row['店舗CD']);
                        $deliveryPatternData->setHolidaysClosed($row['祝祭日休業設定']);
                        break;
                }
                $resultList[] = $deliveryPatternData;
            } catch (AspitNoRecordException $e) {
                //配送不可のため、返却対象に含めない ＆ [表示対象フラグ] = 0 に更新
                $this->updateWorkOfShokuzai_ForExcludeDeliveryDisabled($createDateTime, $deliveryPatternData);
            }
        }
        return $resultList;
    }

    /**
     * [WH_売上予測発注_中間ワーク_配送パターン]の登録処理。
     *
     * @param string                    $createDateTime ワーク作成日時
     * @param string                    $hacchuDate     発注日
     * @param string                    $tanaoroshiDate 棚卸日
     * @param Thf460DeliveryPatternData $patternData    [WH_売上予測発注_中間ワーク_食材]の配送パターン単位のレコードデータ
     * @return int 登録レコード数
     * @throws AspitDatabaseException DBエラー発生時
     */
    private function insertWorkOfDeliveryPattern(string $createDateTime, string $hacchuDate, string $tanaoroshiDate, Thf460DeliveryPatternData $patternData): int
    {
        $this->logger->debug('Thf460Dao->insertWorkOfDeliveryPattern：$patternData＝' . var_export($patternData, TRUE));
        $tempDate = date_create($tanaoroshiDate);
        //登録日付リスト
        $dateFrom = '';
        $dateTo = '';
        $datePossible = '';
        $datePossible2nd = '';
        $nouhinDateList = [];
        $lastHacchuDate = '';
        for ($idx = 1; $idx <= 28; $idx++) {
            $tempDate->modify('+1 day');
            $nouhinTestDate = $tempDate->format(DateTimeUtility::DATE);
            if (!$dateFrom) {
                $dateFrom = $nouhinTestDate;
            }
            $deliveryPossibleData = $this->selectDeliveryPossibleData($patternData, $hacchuDate, $nouhinTestDate);
            if ($deliveryPossibleData->isOk()) {
                $specialSettingData = $this->selectSpecialSettingData($patternData, $nouhinTestDate);
                if ($datePossible) {
                    $datePossible2nd = $nouhinTestDate;
                    if ($lastHacchuDate === $specialSettingData->getLastHacchuDate()) {
                        $nouhinDateList[] = $nouhinTestDate;
                    } else {
                        //配送可能日の２回移行の場合、発注日が異なるならばループ脱出
                        break;
                    }
                } else {
                    $datePossible = $nouhinTestDate;
                    $nouhinDateList[] = $nouhinTestDate;
                    $lastHacchuDate = $specialSettingData->getLastHacchuDate();
                }
            } else {
                $dateList[] = $nouhinTestDate;
            }
            $dateTo = $nouhinTestDate;
        }

        if (!$datePossible) {
            //配送可能日無し
            return 0;
        }

        if (!$datePossible2nd) {
            //配送可能日１回
            $this->logger->info($dateFrom . 'からの４週間で配送可能日が1回のみ：' . var_export($patternData, true));
        }

        //SQL構築
        $sql = <<<SQL
INSERT INTO [WH_売上予測発注_中間ワーク_配送パターン]
([作成日時]
,[AspitID]
,[企業CD]
,[店舗CD]
,[部門CD]
,[納品日]
,[仕入先CD]
,[配送部門CD]
,[配送パターンCD]
,[日付]
,[使用予測期間ｸﾞﾙｰﾌﾟ]
)
SELECT
 :createDateTime AS 作成日時
,:aspitID AS AspitID
,:kigyoCode AS 企業CD
,:tenpoCode AS 店舗CD
,:bumonCode AS 部門CD
,CASE WHEN [年月日] = :datePossible THEN [年月日] ELSE '' END AS 納品日
,:shiiresakiCode AS 仕入先CD
,:deliveryBumonCode AS 配送部門CD
,:deliveryPatternCode AS 配送パターンCD
,[年月日] AS 日付
,1
 FROM [Z_年月日] WITH(NOLOCK)
 WHERE [年月日] BETWEEN :dateFrom AND :dateTo
SQL;
        //プリペアドステートメント
        $stmt = $this->prepare($sql, 60);
        $stmt->bindStrValue('createDateTime', $createDateTime);
        $stmt->bindStrValue('aspitID', $this->getAspitID());
        $stmt->bindIntValue('kigyoCode', $patternData->getKigyoCode());
        $stmt->bindIntValue('tenpoCode', $patternData->getTenpoCode());
        $stmt->bindIntValue('bumonCode', $patternData->getBumonCode());
        $stmt->bindIntValue('shiiresakiCode', $patternData->getShiiresakiCode());
        $stmt->bindIntValue('deliveryBumonCode', $patternData->getDeliveryBumonCode());
        $stmt->bindIntValue('deliveryPatternCode', $patternData->getDeliveryPatternCode());
        $stmt->bindStrValue('datePossible', $datePossible);
        $stmt->bindStrValue('dateFrom', $dateFrom);
        $stmt->bindStrValue('dateTo', $dateTo);
        //INSERT実行
        $count = $stmt->executeSql();

        foreach ($nouhinDateList as $key => $nouhinDate) {
            if ($key > 0) {
                //SQL構築（納品日・使用予測期間ｸﾞﾙｰﾌﾟを更新）
                $sql = <<<SQL
UPDATE [WH_売上予測発注_中間ワーク_配送パターン] SET
 [納品日] = CASE WHEN [日付] = :nouhinDate THEN [日付] ELSE '' END
,[使用予測期間ｸﾞﾙｰﾌﾟ] = [使用予測期間ｸﾞﾙｰﾌﾟ] + 1
 WHERE [作成日時] = :createDateTime
 AND [AspitID] = :aspitID
 AND [企業CD] = :kigyoCode
 AND [店舗CD] = :tenpoCode
 AND [部門CD] = :bumonCode
 AND [仕入先CD] = :shiiresakiCode
 AND [配送部門CD] = :deliveryBumonCode
 AND [配送パターンCD] = :deliveryPatternCode
 AND [日付] >= :borderDate
SQL;
                //プリペアドステートメント
                $stmt = $this->prepare($sql, 60);
                $stmt->bindStrValue('createDateTime', $createDateTime);
                $stmt->bindStrValue('aspitID', $this->getAspitID());
                $stmt->bindIntValue('kigyoCode', $patternData->getKigyoCode());
                $stmt->bindIntValue('tenpoCode', $patternData->getTenpoCode());
                $stmt->bindIntValue('bumonCode', $patternData->getBumonCode());
                $stmt->bindIntValue('shiiresakiCode', $patternData->getShiiresakiCode());
                $stmt->bindIntValue('deliveryBumonCode', $patternData->getDeliveryBumonCode());
                $stmt->bindIntValue('deliveryPatternCode', $patternData->getDeliveryPatternCode());
                $stmt->bindStrValue('borderDate', $nouhinDate);
                $stmt->bindStrValue('nouhinDate', $nouhinDate);
                //UPDATE実行
                $stmt->executeSql();
            }
        }

        return $count;
    }

    /**
     * [WH_売上予測発注_中間ワーク_食材]の「表示対象フラグ」の更新処理（配送不可な配送パターンの排除）。
     *
     * @param string                    $createDateTime ワーク作成日時
     * @param Thf460DeliveryPatternData $patternData    [WH_売上予測発注_中間ワーク_食材]の配送パターン単位のレコードデータ
     * @throws AspitDatabaseException DBエラー発生時
     */
    private function updateWorkOfShokuzai_ForExcludeDeliveryDisabled(string $createDateTime, Thf460DeliveryPatternData $patternData)
    {
        //SQL構築
        $sql = <<<SQL
UPDATE [WH_売上予測発注_中間ワーク_食材] SET
 [表示対象フラグ] = 0
 WHERE [作成日時] = :createDateTime
   AND [AspitID] = :aspitID
   AND [企業CD] = :kigyoCode
   AND [店舗CD] = :tenpoCode
   AND [部門CD] = :bumonCode
   AND [仕入先CD] = :shiiresakiCode
   AND [配送部門CD] = :deliveryBumonCode
   AND [配送パターンCD] = :deliveryPatternCode
SQL;
        //プリペアドステートメント
        $stmt = $this->prepare($sql, 60);
        $stmt->bindStrValue('createDateTime', $createDateTime);
        $stmt->bindStrValue('aspitID', $this->getAspitID());
        $stmt->bindIntValue('kigyoCode', $patternData->getKigyoCode());
        $stmt->bindIntValue('tenpoCode', $patternData->getTenpoCode());
        $stmt->bindIntValue('bumonCode', $patternData->getBumonCode());
        $stmt->bindIntValue('shiiresakiCode', $patternData->getShiiresakiCode());
        $stmt->bindIntValue('deliveryBumonCode', $patternData->getDeliveryBumonCode());
        $stmt->bindIntValue('deliveryPatternCode', $patternData->getDeliveryPatternCode());
        //UPDATE実行
        $stmt->executeSql();
    }

    /**
     * [WH_売上予測発注_中間ワーク_食材]の「表示対象フラグ」の更新処理（取扱していない食材の排除）。
     *
     * @param string $createDateTime ワーク作成日時
     * @throws AspitDatabaseException DBエラー発生時
     */
    private function updateWorkOfShokuzai_ForExcludeUnusable(string $createDateTime)
    {
        //SQL構築
        $sql = <<<SQL
UPDATE [WH_売上予測発注_中間ワーク_食材] SET
 [表示対象フラグ] = 0
 FROM
  (SELECT [作成日時]
         ,[AspitID]
         ,[企業CD]
         ,[店舗CD]
         ,[部門CD]
         ,[納品日]
         ,[仕入先CD]
         ,[配送部門CD]
         ,[配送パターンCD]
     FROM [WH_売上予測発注_中間ワーク_配送パターン] WITH(NOLOCK)
    WHERE [作成日時] = :createDateTime
      AND [AspitID] = :aspitID
      AND [納品日] <> ''
      AND [使用予測期間ｸﾞﾙｰﾌﾟ] = 1
  ) AS TMP
 WHERE [WH_売上予測発注_中間ワーク_食材].[作成日時] = TMP.[作成日時]
   AND [WH_売上予測発注_中間ワーク_食材].[AspitID] = TMP.[AspitID]
   AND [WH_売上予測発注_中間ワーク_食材].[企業CD] = TMP.[企業CD]
   AND [WH_売上予測発注_中間ワーク_食材].[店舗CD] = TMP.[店舗CD]
   AND [WH_売上予測発注_中間ワーク_食材].[部門CD] = TMP.[部門CD]
   AND [WH_売上予測発注_中間ワーク_食材].[仕入先CD] = TMP.[仕入先CD]
   AND [WH_売上予測発注_中間ワーク_食材].[配送部門CD] = TMP.[配送部門CD]
   AND [WH_売上予測発注_中間ワーク_食材].[配送パターンCD] = TMP.[配送パターンCD]
   AND ([WH_売上予測発注_中間ワーク_食材].[開始日] > TMP.[納品日] OR [WH_売上予測発注_中間ワーク_食材].[終了日] <= TMP.[納品日])
SQL;
        //プリペアドステートメント
        $stmt = $this->prepare($sql, 60);
        $stmt->bindStrValue('createDateTime', $createDateTime);
        $stmt->bindStrValue('aspitID', $this->getAspitID());
        //UPDATE実行
        $stmt->executeSql();
    }

    /**
     * [WH_売上予測発注_中間ワーク_食材]の「表示対象フラグ」の更新処理（開始日が一番古い食材以外の排除）。
     *
     * @param string $createDateTime ワーク作成日時
     * @throws AspitDatabaseException DBエラー発生時
     */
    private function updateWorkOfShokuzai_ForExcludeNotFirst(string $createDateTime)
    {
        //SQL構築
        $sql = <<<SQL
UPDATE [WH_売上予測発注_中間ワーク_食材] SET
 [表示対象フラグ] = 0
 FROM
  (SELECT [作成日時]
         ,[AspitID]
         ,[企業CD]
         ,[店舗CD]
         ,[部門CD]
         ,[食材CD]
         ,[業者食材CD]
         ,MIN([開始日]) AS 最小開始日
     FROM [WH_売上予測発注_中間ワーク_食材] WITH(NOLOCK)
    WHERE [作成日時] = :createDateTime
      AND [AspitID] = :aspitID
      AND [表示対象フラグ] = 1
 GROUP BY [作成日時]
         ,[AspitID]
         ,[企業CD]
         ,[店舗CD]
         ,[部門CD]
         ,[食材CD]
         ,[業者食材CD]
  ) AS TMP
 WHERE [WH_売上予測発注_中間ワーク_食材].[作成日時] = TMP.[作成日時]
   AND [WH_売上予測発注_中間ワーク_食材].[AspitID] = TMP.[AspitID]
   AND [WH_売上予測発注_中間ワーク_食材].[企業CD] = TMP.[企業CD]
   AND [WH_売上予測発注_中間ワーク_食材].[店舗CD] = TMP.[店舗CD]
   AND [WH_売上予測発注_中間ワーク_食材].[部門CD] = TMP.[部門CD]
   AND [WH_売上予測発注_中間ワーク_食材].[食材CD] = TMP.[食材CD]
   AND [WH_売上予測発注_中間ワーク_食材].[業者食材CD] = TMP.[業者食材CD]
   AND [WH_売上予測発注_中間ワーク_食材].[表示対象フラグ] = 1
   AND [WH_売上予測発注_中間ワーク_食材].[開始日] > TMP.最小開始日
SQL;
        //プリペアドステートメント
        $stmt = $this->prepare($sql, 60);
        $stmt->bindStrValue('createDateTime', $createDateTime);
        $stmt->bindStrValue('aspitID', $this->getAspitID());
        //UPDATE実行
        $stmt->executeSql();
    }

    /**
     * 中間ワークなどを元にした、[WH_売上予測発注_入力更新]の登録処理。
     *
     * @param string $createDateTime ワーク作成日時
     * @param string $hacchuDate     発注日
     * @param string $tanaoroshiDate 棚卸日
     * @param bool   $isRegistered   発注入力済み検索の場合true
     * @throws AspitDatabaseException DBエラー発生時
     */
    private function insertWorkOfMain(string $createDateTime, string $hacchuDate, string $tanaoroshiDate, bool $isRegistered)
    {
        //SQL構築(事前削除)
        $sql = <<<SQL
DELETE FROM [dbo].[WH_売上予測発注_入力更新]
 WHERE [dbo].[WH_売上予測発注_入力更新].[作成日時] = :createDateTime
 AND [dbo].[WH_売上予測発注_入力更新].[AspitID] = :aspitID
SQL;
        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindStrValue('createDateTime', $createDateTime);
        $stmt->bindStrValue('aspitID', $this->getAspitID());
        //DELETE実行
        $stmt->executeSql();

        //SQL構築
        $sql = <<<SQL
INSERT INTO [WH_売上予測発注_入力更新]
([作成日時]
,[AspitID]
,[企業CD]
,[店舗CD]
,[部門CD]
,[指定発注日]
,[納品日]
,[使用予測期間ｸﾞﾙｰﾌﾟ]
,[指定科目CD]
,[食材CD]
,[業者食材CD]
,[食材名]
,[食材カナ名]
,[規格]
,[入数]
,[仕入先CD]
,[配送部門CD]
,[仕入先配送部門名]
,[配送パターンCD]
,[配送パターン名]
,[営業所CD]
,[科目CD]
,[大分類CD]
,[大分類名]
,[中分類CD]
,[中分類名]
,[発注分類CD]
,[優先順位]
,[棚卸日]
,[検索時棚卸数]
,[棚卸数]
,[棚卸入力単位]
,[棚卸単位]
,[棚卸日の単価]
,[棚卸日の発注単価]
,[棚卸金額]
,[発注ID]
,[検索時発注数]
,[発注数]
,[発注量制限数]
,[小数発注]
,[発注単位]
,[単価単位]
,[納品日の単価]
,[納品日の発注単価]
,[発注金額]
,[使用想定期間開始日]
,[使用想定期間終了日]
,[業者食材終了日]
,[基準売上金額]
,[単価単位必要数]
,[発注単位必要数]
)
SELECT
 ワーク_食材.[作成日時]
,ワーク_食材.[AspitID]
,ワーク_食材.[企業CD]
,ワーク_食材.[店舗CD]
,ワーク_食材.[部門CD]
,画面入力値.発注日 AS 指定発注日
,配送パターン納品日.[納品日]
,配送パターン納品日.[使用予測期間ｸﾞﾙｰﾌﾟ]
,0 AS [指定科目CD]
,ワーク_食材.[食材CD]
,ワーク_食材.[業者食材CD]
,ワーク_食材.[食材名]
,ワーク_食材.[食材カナ名]
,ワーク_食材.[規格]
,ワーク_食材.[入数]
,ワーク_食材.[仕入先CD]
,ワーク_食材.[配送部門CD]
,ワーク_食材.[仕入先配送部門名称] AS 仕入先配送部門名
,ワーク_食材.[配送パターンCD]
,ワーク_食材.[配送パターン名]
,ワーク_食材.[営業所CD]
,ワーク_食材.[科目CD]
,ワーク_食材.[大分類CD]
,ワーク_食材.[大分類名]
,ワーク_食材.[中分類CD]
,ワーク_食材.[中分類名]
,ワーク_食材.[発注分類CD]
,ワーク_食材.[優先順位]
,画面入力値.棚卸日 AS 棚卸日
,[H_棚卸F].[入力棚卸数] AS 検索時棚卸数
,[H_棚卸F].[入力棚卸数] AS 棚卸数
,[M_発注ｺﾝﾄﾛｰﾙ].[売上予測発注_棚卸入力単位] AS 棚卸入力単位
,CASE WHEN [M_発注ｺﾝﾄﾛｰﾙ].[売上予測発注_棚卸入力単位] = 1
 THEN ワーク_食材.[単価単位]
 ELSE ワーク_食材.[発注単位]
 END AS 棚卸単位
,CASE WHEN 食材棚卸日.[半製品区分] = 0
 THEN
      CASE WHEN 食材棚卸日.[配送部門CD] = 0
      THEN 食材棚卸日.[店舗売価]
      ELSE
          食材棚卸日.[店舗売価] *
          CASE WHEN 食材棚卸日.[新振替単価開始日] <= 画面入力値.棚卸日
          THEN CASE 食材棚卸日.[新振替単価適用区分] WHEN 0 THEN (1 + 食材棚卸日.[新振替単価] * 0.01) WHEN 1 THEN 1 ELSE 0 END
          ELSE CASE 食材棚卸日.[振替単価適用区分] WHEN 0 THEN (1 + 食材棚卸日.[振替単価] * 0.01) WHEN 1 THEN 1 ELSE 0 END
          END +
          CASE WHEN 食材棚卸日.[新振替単価開始日] <= 画面入力値.棚卸日
          THEN CASE 食材棚卸日.[新振替単価適用区分] WHEN 0 THEN 0 WHEN 1 THEN 食材棚卸日.[新振替単価] ELSE 食材棚卸日.[新振替単価] END
          ELSE CASE 食材棚卸日.[振替単価適用区分] WHEN 0 THEN 0 WHEN 1 THEN 食材棚卸日.[振替単価] ELSE 食材棚卸日.[振替単価] END
          END
      END
 ELSE
      CASE WHEN 食材棚卸日.[新半製品開始日] <= 画面入力値.棚卸日
      THEN 食材棚卸日.[新半製品原価]
      ELSE 食材棚卸日.[半製品原価]
      END *
      CASE WHEN 食材棚卸日.[新振替単価開始日] <= 画面入力値.棚卸日
      THEN CASE 食材棚卸日.[新振替単価適用区分] WHEN 0 THEN (1 + 食材棚卸日.[新振替単価] * 0.01) WHEN 1 THEN 1 ELSE 0 END
      ELSE CASE 食材棚卸日.[振替単価適用区分] WHEN 0 THEN (1 + 食材棚卸日.[振替単価] * 0.01) WHEN 1 THEN 1 ELSE 0 END
      END +
      CASE WHEN 食材棚卸日.[新振替単価開始日] <= 画面入力値.棚卸日
      THEN CASE 食材棚卸日.[新振替単価適用区分] WHEN 0 THEN 0 WHEN 1 THEN 食材棚卸日.[新振替単価] ELSE 食材棚卸日.[新振替単価] END
      ELSE CASE 食材棚卸日.[振替単価適用区分] WHEN 0 THEN 0 WHEN 1 THEN 食材棚卸日.[振替単価] ELSE 食材棚卸日.[振替単価] END
      END
 END AS 棚卸日の単価
,CASE WHEN 食材棚卸日.[半製品区分] = 0
 THEN
      CASE WHEN 食材棚卸日.[配送部門CD] = 0
      THEN 食材棚卸日.[店舗売価]
      ELSE
          食材棚卸日.[店舗売価] *
          CASE WHEN 食材棚卸日.[新振替単価開始日] <= 画面入力値.棚卸日
          THEN CASE 食材棚卸日.[新振替単価適用区分] WHEN 0 THEN (1 + 食材棚卸日.[新振替単価] * 0.01) WHEN 1 THEN 1 ELSE 0 END
          ELSE CASE 食材棚卸日.[振替単価適用区分] WHEN 0 THEN (1 + 食材棚卸日.[振替単価] * 0.01) WHEN 1 THEN 1 ELSE 0 END
          END +
          CASE WHEN 食材棚卸日.[新振替単価開始日] <= 画面入力値.棚卸日
          THEN CASE 食材棚卸日.[新振替単価適用区分] WHEN 0 THEN 0 WHEN 1 THEN 食材棚卸日.[新振替単価] ELSE 食材棚卸日.[新振替単価] END
          ELSE CASE 食材棚卸日.[振替単価適用区分] WHEN 0 THEN 0 WHEN 1 THEN 食材棚卸日.[振替単価] ELSE 食材棚卸日.[振替単価] END
          END
      END
 ELSE
      CASE WHEN 食材棚卸日.[新半製品開始日] <= 画面入力値.棚卸日
      THEN 食材棚卸日.[新半製品原価]
      ELSE 食材棚卸日.[半製品原価]
      END *
      CASE WHEN 食材棚卸日.[新振替単価開始日] <= 画面入力値.棚卸日
      THEN CASE 食材棚卸日.[新振替単価適用区分] WHEN 0 THEN (1 + 食材棚卸日.[新振替単価] * 0.01) WHEN 1 THEN 1 ELSE 0 END
      ELSE CASE 食材棚卸日.[振替単価適用区分] WHEN 0 THEN (1 + 食材棚卸日.[振替単価] * 0.01) WHEN 1 THEN 1 ELSE 0 END
      END +
      CASE WHEN 食材棚卸日.[新振替単価開始日] <= 画面入力値.棚卸日
      THEN CASE 食材棚卸日.[新振替単価適用区分] WHEN 0 THEN 0 WHEN 1 THEN 食材棚卸日.[新振替単価] ELSE 食材棚卸日.[新振替単価] END
      ELSE CASE 食材棚卸日.[振替単価適用区分] WHEN 0 THEN 0 WHEN 1 THEN 食材棚卸日.[振替単価] ELSE 食材棚卸日.[振替単価] END
      END
 END * ワーク_食材.[入数] AS 棚卸日の発注単価
,[H_棚卸F].[棚卸金額]
,IsNULL([H_発注F].[ID], -1) AS 発注ID
,[H_発注F].[発注数量] AS 検索時発注数
,[H_発注F].[発注数量] AS 発注数
,ワーク_食材.[発注量制限数]
,ワーク_食材.[小数発注]
,ワーク_食材.[発注単位]
,ワーク_食材.[単価単位]
,CASE WHEN ワーク_食材.[半製品区分] = 0
 THEN
      CASE WHEN ワーク_食材.[配送部門CD] = 0
      THEN ワーク_食材.[店舗売価]
      ELSE
          ワーク_食材.[店舗売価] *
          CASE WHEN ワーク_食材.[新振替単価開始日] <= 配送パターン納品日.[納品日]
          THEN CASE ワーク_食材.[新振替単価適用区分] WHEN 0 THEN (1 + ワーク_食材.[新振替単価] * 0.01) WHEN 1 THEN 1 ELSE 0 END
          ELSE CASE ワーク_食材.[振替単価適用区分] WHEN 0 THEN (1 + ワーク_食材.[振替単価] * 0.01) WHEN 1 THEN 1 ELSE 0 END
          END +
          CASE WHEN ワーク_食材.[新振替単価開始日] <= 配送パターン納品日.[納品日]
          THEN CASE ワーク_食材.[新振替単価適用区分] WHEN 0 THEN 0 WHEN 1 THEN ワーク_食材.[新振替単価] ELSE ワーク_食材.[新振替単価] END
          ELSE CASE ワーク_食材.[振替単価適用区分] WHEN 0 THEN 0 WHEN 1 THEN ワーク_食材.[振替単価] ELSE ワーク_食材.[振替単価] END
          END
      END
 ELSE
      CASE WHEN ワーク_食材.[新半製品開始日] <= 配送パターン納品日.[納品日]
      THEN ワーク_食材.[新半製品原価]
      ELSE ワーク_食材.[半製品原価]
      END *
      CASE WHEN ワーク_食材.[新振替単価開始日] <= 配送パターン納品日.[納品日]
      THEN CASE ワーク_食材.[新振替単価適用区分] WHEN 0 THEN (1 + ワーク_食材.[新振替単価] * 0.01) WHEN 1 THEN 1 ELSE 0 END
      ELSE CASE ワーク_食材.[振替単価適用区分] WHEN 0 THEN (1 + ワーク_食材.[振替単価] * 0.01) WHEN 1 THEN 1 ELSE 0 END
      END +
      CASE WHEN ワーク_食材.[新振替単価開始日] <= 配送パターン納品日.[納品日]
      THEN CASE ワーク_食材.[新振替単価適用区分] WHEN 0 THEN 0 WHEN 1 THEN ワーク_食材.[新振替単価] ELSE ワーク_食材.[新振替単価] END
      ELSE CASE ワーク_食材.[振替単価適用区分] WHEN 0 THEN 0 WHEN 1 THEN ワーク_食材.[振替単価] ELSE ワーク_食材.[振替単価] END
      END
 END AS 納品日の単価
,CASE WHEN ワーク_食材.[半製品区分] = 0
 THEN
      CASE WHEN ワーク_食材.[配送部門CD] = 0
      THEN ワーク_食材.[店舗売価]
      ELSE
          ワーク_食材.[店舗売価] *
          CASE WHEN ワーク_食材.[新振替単価開始日] <= 配送パターン納品日.[納品日]
          THEN CASE ワーク_食材.[新振替単価適用区分] WHEN 0 THEN (1 + ワーク_食材.[新振替単価] * 0.01) WHEN 1 THEN 1 ELSE 0 END
          ELSE CASE ワーク_食材.[振替単価適用区分] WHEN 0 THEN (1 + ワーク_食材.[振替単価] * 0.01) WHEN 1 THEN 1 ELSE 0 END
          END +
          CASE WHEN ワーク_食材.[新振替単価開始日] <= 配送パターン納品日.[納品日]
          THEN CASE ワーク_食材.[新振替単価適用区分] WHEN 0 THEN 0 WHEN 1 THEN ワーク_食材.[新振替単価] ELSE ワーク_食材.[新振替単価] END
          ELSE CASE ワーク_食材.[振替単価適用区分] WHEN 0 THEN 0 WHEN 1 THEN ワーク_食材.[振替単価] ELSE ワーク_食材.[振替単価] END
          END
      END
 ELSE
      CASE WHEN ワーク_食材.[新半製品開始日] <= 配送パターン納品日.[納品日]
      THEN ワーク_食材.[新半製品原価]
      ELSE ワーク_食材.[半製品原価]
      END *
      CASE WHEN ワーク_食材.[新振替単価開始日] <= 配送パターン納品日.[納品日]
      THEN CASE ワーク_食材.[新振替単価適用区分] WHEN 0 THEN (1 + ワーク_食材.[新振替単価] * 0.01) WHEN 1 THEN 1 ELSE 0 END
      ELSE CASE ワーク_食材.[振替単価適用区分] WHEN 0 THEN (1 + ワーク_食材.[振替単価] * 0.01) WHEN 1 THEN 1 ELSE 0 END
      END +
      CASE WHEN ワーク_食材.[新振替単価開始日] <= 配送パターン納品日.[納品日]
      THEN CASE ワーク_食材.[新振替単価適用区分] WHEN 0 THEN 0 WHEN 1 THEN ワーク_食材.[新振替単価] ELSE ワーク_食材.[新振替単価] END
      ELSE CASE ワーク_食材.[振替単価適用区分] WHEN 0 THEN 0 WHEN 1 THEN ワーク_食材.[振替単価] ELSE ワーク_食材.[振替単価] END
      END
 END * ワーク_食材.[入数] AS 納品日の発注単価
,ISNULL([H_発注F].[発注金額], 0) AS 発注金額
,配送パターン納品日.[納品日] AS 使用想定期間開始日
,配送パターン最大日付.最大日付 AS 使用想定期間終了日
,ワーク_食材.[終了日] AS 業者食材終了日
,ISNULL([M_発注支援基本設定].[基準売上金額], 0) AS 基準売上金額
,ISNULL([M_食材管理設定].[発注定量_単価単位], 0) AS 単価単位必要数
,ISNULL([M_食材管理設定].[発注定量], 0) AS 発注単位必要数
 FROM [WH_売上予測発注_中間ワーク_食材] AS ワーク_食材 WITH(NOLOCK)
 INNER JOIN
  (SELECT :hacchuDate AS 発注日
         ,:tanaoroshiDate AS 棚卸日
  ) AS 画面入力値
    ON 画面入力値.発注日 > ''
 INNER JOIN [WH_売上予測発注_中間ワーク_配送パターン] AS 配送パターン納品日 WITH(NOLOCK)
    ON 配送パターン納品日.[作成日時] = ワーク_食材.[作成日時]
   AND 配送パターン納品日.[AspitID] = ワーク_食材.[AspitID]
   AND 配送パターン納品日.[企業CD] = ワーク_食材.[企業CD]
   AND 配送パターン納品日.[店舗CD] = ワーク_食材.[店舗CD]
   AND 配送パターン納品日.[部門CD] = ワーク_食材.[部門CD]
   AND 配送パターン納品日.[仕入先CD] = ワーク_食材.[仕入先CD]
   AND 配送パターン納品日.[配送部門CD] = ワーク_食材.[配送部門CD]
   AND 配送パターン納品日.[配送パターンCD] = ワーク_食材.[配送パターンCD]
   AND 配送パターン納品日.[納品日] <> ''
 INNER JOIN
  (SELECT [作成日時]
         ,[AspitID]
         ,[企業CD]
         ,[店舗CD]
         ,[部門CD]
         ,[仕入先CD]
         ,[配送部門CD]
         ,[配送パターンCD]
         ,[使用予測期間ｸﾞﾙｰﾌﾟ]
         ,MAX([日付]) AS 最大日付
     FROM [WH_売上予測発注_中間ワーク_配送パターン] WITH(NOLOCK)
 GROUP BY [作成日時]
         ,[AspitID]
         ,[企業CD]
         ,[店舗CD]
         ,[部門CD]
         ,[仕入先CD]
         ,[配送部門CD]
         ,[配送パターンCD]
         ,[使用予測期間ｸﾞﾙｰﾌﾟ]
  ) AS 配送パターン最大日付
    ON 配送パターン最大日付.[作成日時] = ワーク_食材.[作成日時]
   AND 配送パターン最大日付.[AspitID] = ワーク_食材.[AspitID]
   AND 配送パターン最大日付.[企業CD] = ワーク_食材.[企業CD]
   AND 配送パターン最大日付.[店舗CD] = ワーク_食材.[店舗CD]
   AND 配送パターン最大日付.[部門CD] = ワーク_食材.[部門CD]
   AND 配送パターン最大日付.[仕入先CD] = ワーク_食材.[仕入先CD]
   AND 配送パターン最大日付.[配送部門CD] = ワーク_食材.[配送部門CD]
   AND 配送パターン最大日付.[配送パターンCD] = ワーク_食材.[配送パターンCD]
   AND 配送パターン最大日付.[使用予測期間ｸﾞﾙｰﾌﾟ] = 配送パターン納品日.[使用予測期間ｸﾞﾙｰﾌﾟ]
 INNER JOIN [WH_売上予測発注_中間ワーク_食材] AS 食材棚卸日 WITH(NOLOCK)
    ON 食材棚卸日.[作成日時] = ワーク_食材.[作成日時]
   AND 食材棚卸日.[AspitID] = ワーク_食材.[AspitID]
   AND 食材棚卸日.[企業CD] = ワーク_食材.[企業CD]
   AND 食材棚卸日.[店舗CD] = ワーク_食材.[店舗CD]
   AND 食材棚卸日.[部門CD] = ワーク_食材.[部門CD]
   AND 食材棚卸日.[食材CD] = ワーク_食材.[食材CD]
   AND 食材棚卸日.[業者食材CD] = ワーク_食材.[業者食材CD]
   AND 食材棚卸日.[開始日] <= 画面入力値.棚卸日
   AND 食材棚卸日.[終了日] > 画面入力値.棚卸日
 INNER JOIN [M_発注ｺﾝﾄﾛｰﾙ] WITH(NOLOCK)
    ON [M_発注ｺﾝﾄﾛｰﾙ].[企業CD] = ワーク_食材.[企業CD]
  LEFT JOIN [H_棚卸F] WITH(NOLOCK)
    ON [H_棚卸F].[企業CD] = ワーク_食材.[企業CD]
   AND [H_棚卸F].[店舗CD] = ワーク_食材.[店舗CD]
   AND [H_棚卸F].[部門CD] = ワーク_食材.[部門CD]
   AND [H_棚卸F].[年月日] = 画面入力値.棚卸日
   AND [H_棚卸F].[企業食材CD] = ワーク_食材.[食材CD]
   AND 配送パターン納品日.[使用予測期間ｸﾞﾙｰﾌﾟ] = 1
  LEFT JOIN [H_発注F] WITH(NOLOCK)
    ON [H_発注F].[企業CD] = ワーク_食材.[企業CD]
   AND [H_発注F].[店舗CD] = ワーク_食材.[店舗CD]
   AND [H_発注F].[部門CD] = ワーク_食材.[部門CD]
   AND [H_発注F].[仕入先CD] = ワーク_食材.[仕入先CD]
   AND [H_発注F].[本部配送部門CD] = ワーク_食材.[配送部門CD]
   AND [H_発注F].[納品日] = 配送パターン納品日.[納品日]
   AND [H_発注F].[企業食材CD] = ワーク_食材.[食材CD]
   AND [H_発注F].[配送ﾊﾟﾀｰﾝCD] = ワーク_食材.[配送パターンCD]
   AND [H_発注F].[発注締ﾌﾗｸﾞ] = 0
  LEFT JOIN [M_発注支援基本設定] WITH(NOLOCK)
    ON [M_発注支援基本設定].[企業CD] = ワーク_食材.[企業CD]
   AND [M_発注支援基本設定].[店舗CD] = ワーク_食材.[店舗CD]
  LEFT JOIN [M_食材管理設定] WITH(NOLOCK)
    ON [M_食材管理設定].[企業CD] = ワーク_食材.[企業CD]
   AND [M_食材管理設定].[店舗CD] = ワーク_食材.[店舗CD]
   AND [M_食材管理設定].[企業食材CD] = ワーク_食材.[食材CD]
   AND [M_食材管理設定].[発注点数量ﾊﾟﾀｰﾝCD] = 0
   AND [M_食材管理設定].[発注支援計算方法] = 7
 WHERE ワーク_食材.[作成日時] = :createDateTime
   AND ワーク_食材.[AspitID] = :aspitID
   AND ワーク_食材.[表示対象フラグ] = 1
   AND 配送パターン納品日.[納品日] < ワーク_食材.[終了日]
SQL;
        if ($isRegistered) {
            //発注入力済み検索の場合
            $sql = str_replace('LEFT JOIN [H_発注F]', 'INNER JOIN [H_発注F]', $sql);
            $sql = str_replace('AND [H_発注F].[発注締ﾌﾗｸﾞ] = 0', 'AND [H_発注F].[発注締ﾌﾗｸﾞ] = 0 AND [H_発注F].[発注数量] > 0', $sql);
        }
        //プリペアドステートメント
        $stmt = $this->prepare($sql, 60);
        $stmt->bindStrValue('createDateTime', $createDateTime);
        $stmt->bindStrValue('aspitID', $this->getAspitID());
        $stmt->bindStrValue('hacchuDate', $hacchuDate);
        $stmt->bindStrValue('tanaoroshiDate', $tanaoroshiDate);
        //INSERT実行
        $stmt->executeSql();
    }

    /**
     * [WH_売上予測発注_日別必要数]の事前削除処理。
     *
     * @param string $createDateTime ワーク作成日時
     * @throws AspitDatabaseException DBエラー発生時
     */
    private function deleteWorkOfDailyNecessaryAmountByKey(string $createDateTime)
    {
        //SQL構築(事前削除)
        $sql = <<<SQL
DELETE FROM [dbo].[WH_売上予測発注_日別必要数]
 WHERE [dbo].[WH_売上予測発注_日別必要数].[作成日時] = :createDateTime
 AND [dbo].[WH_売上予測発注_日別必要数].[AspitID] = :aspitID
SQL;
        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindStrValue('createDateTime', $createDateTime);
        $stmt->bindStrValue('aspitID', $this->getAspitID());
        //DELETE実行
        $stmt->executeSql();
    }

    /**
     * 中間ワークなどを元にした、[WH_売上予測発注_日別必要数]の登録処理。
     *
     * @param string $createDateTime ワーク作成日時
     * @param string $tanaoroshiDate 棚卸日
     * @throws AspitDatabaseException DBエラー発生時
     */
    private function insertWorkOfDailyNecessaryAmount(string $createDateTime, string $tanaoroshiDate)
    {
        $kigyoCode = $this->getAspitSession()->workComCode();
        //SQL構築（INSERT）
        $sql = <<<SQL
INSERT INTO [WH_売上予測発注_日別必要数]
([作成日時]
,[AspitID]
,[企業CD]
,[店舗CD]
,[部門CD]
,[納品日]
,[使用予測期間ｸﾞﾙｰﾌﾟ]
,[食材CD]
,[入数]
,[仕入先CD]
,[配送部門CD]
,[配送パターンCD]
,[日付]
,[使用想定期間開始日]
,[入力棚卸数]
,[前日在庫数]
,[売上予測金額]
,[使用予測数]
,[入荷予定数]
)
SELECT
 ワーク_入力更新.[作成日時]
,ワーク_入力更新.[AspitID]
,ワーク_入力更新.[企業CD]
,ワーク_入力更新.[店舗CD]
,ワーク_入力更新.[部門CD]
,ワーク_入力更新.[納品日]
,ワーク_入力更新.[使用予測期間ｸﾞﾙｰﾌﾟ]
,ワーク_入力更新.[食材CD]
,ワーク_入力更新.[入数]
,ワーク_入力更新.[仕入先CD]
,ワーク_入力更新.[配送部門CD]
,ワーク_入力更新.[配送パターンCD]
,ワーク_配送パターン.[日付]
,ワーク_入力更新.[使用想定期間開始日]
,ワーク_入力更新.[棚卸数] AS 入力棚卸数
,CASE WHEN ワーク_入力更新.[棚卸入力単位] = 1
 THEN ワーク_入力更新.[棚卸数] / NULLIF(ワーク_入力更新.[入数], 0)
 ELSE ワーク_入力更新.[棚卸数]
 END AS 前日在庫数
,[A_日別売上予測F].[金額] AS 売上予測金額
,CASE WHEN ワーク_入力更新.[単価単位必要数] = 0
 THEN NULL
 ELSE CEILING([A_日別売上予測F].[金額] * ワーク_入力更新.[発注単位必要数] * 1000 / NULLIF(ワーク_入力更新.[基準売上金額], 0)) / 1000
 END AS 使用予測数
,0 入荷予定数
 FROM [WH_売上予測発注_入力更新] AS ワーク_入力更新 WITH(NOLOCK)
 INNER JOIN [WH_売上予測発注_中間ワーク_配送パターン] AS ワーク_配送パターン WITH(NOLOCK)
    ON ワーク_配送パターン.[作成日時] = ワーク_入力更新.[作成日時]
   AND ワーク_配送パターン.[AspitID] = ワーク_入力更新.[AspitID]
   AND ワーク_配送パターン.[企業CD] = ワーク_入力更新.[企業CD]
   AND ワーク_配送パターン.[店舗CD] = ワーク_入力更新.[店舗CD]
   AND ワーク_配送パターン.[部門CD] = ワーク_入力更新.[部門CD]
   AND ワーク_配送パターン.[仕入先CD] = ワーク_入力更新.[仕入先CD]
   AND ワーク_配送パターン.[配送部門CD] = ワーク_入力更新.[配送部門CD]
   AND ワーク_配送パターン.[配送パターンCD] = ワーク_入力更新.[配送パターンCD]
   AND ワーク_配送パターン.[使用予測期間ｸﾞﾙｰﾌﾟ] = ワーク_入力更新.[使用予測期間ｸﾞﾙｰﾌﾟ]
  LEFT JOIN [A_日別売上予測F] WITH(NOLOCK)
    ON [A_日別売上予測F].[企業CD] = ワーク_入力更新.[企業CD]
   AND [A_日別売上予測F].[店舗CD] = ワーク_入力更新.[店舗CD]
   AND [A_日別売上予測F].[売上日] = ワーク_配送パターン.[日付]
 WHERE ワーク_入力更新.[作成日時] = :createDateTime
   AND ワーク_入力更新.[AspitID] = :aspitID
SQL;
        //プリペアドステートメント
        $stmt = $this->prepare($sql, 60);
        $stmt->bindStrValue('createDateTime', $createDateTime);
        $stmt->bindStrValue('aspitID', $this->getAspitID());
        //INSERT実行
        $stmt->executeSql();

        //SQL構築（入出荷予定伝票による入荷予定数の登録）
        $sql = <<<SQL
UPDATE [WH_売上予測発注_日別必要数] SET
 [入荷予定数] = CEILING(ISNULL(入出荷予定伝票.仕入数量 * 1000 / NULLIF([WH_売上予測発注_日別必要数].[入数], 0), 0)) / 1000
 FROM
  (SELECT [S_入出荷予定伝票HF].[企業CD]
         ,[S_入出荷予定伝票HF].[店舗CD]
         ,[S_入出荷予定伝票HF].[部門CD]
         ,[S_入出荷予定伝票HF].[仕入先CD]
         ,[S_入出荷予定伝票HF].[仕入日]
         ,[S_入出荷予定伝票MF].[企業食材CD]
         ,SUM(CASE WHEN [S_入出荷予定伝票HF].[伝票区分] = 1 THEN -1 ELSE 1 END * [S_入出荷予定伝票MF].[仕入数量]) AS 仕入数量
     FROM [S_入出荷予定伝票HF] WITH(NOLOCK)
     LEFT JOIN [S_入出荷予定伝票MF] WITH(NOLOCK)
       ON [S_入出荷予定伝票MF].[企業CD] = [S_入出荷予定伝票HF].[企業CD]
      AND [S_入出荷予定伝票MF].[企業伝票番号] = [S_入出荷予定伝票HF].[企業伝票番号]
    WHERE [S_入出荷予定伝票HF].[企業CD] = :kigyoCode
 GROUP BY [S_入出荷予定伝票HF].[企業CD]
         ,[S_入出荷予定伝票HF].[店舗CD]
         ,[S_入出荷予定伝票HF].[部門CD]
         ,[S_入出荷予定伝票HF].[仕入先CD]
         ,[S_入出荷予定伝票HF].[仕入日]
         ,[S_入出荷予定伝票MF].[企業食材CD]
  ) AS 入出荷予定伝票
 WHERE [WH_売上予測発注_日別必要数].[作成日時] = :createDateTime
   AND [WH_売上予測発注_日別必要数].[AspitID] = :aspitID
   AND [WH_売上予測発注_日別必要数].[配送部門CD] = 0
   AND [WH_売上予測発注_日別必要数].[使用予測期間ｸﾞﾙｰﾌﾟ] = 1
   AND 入出荷予定伝票.[企業CD] = [WH_売上予測発注_日別必要数].[企業CD]
   AND 入出荷予定伝票.[店舗CD] = [WH_売上予測発注_日別必要数].[店舗CD]
   AND 入出荷予定伝票.[部門CD] = [WH_売上予測発注_日別必要数].[部門CD]
   AND 入出荷予定伝票.[仕入先CD] = [WH_売上予測発注_日別必要数].[仕入先CD]
   AND 入出荷予定伝票.[仕入日] = [WH_売上予測発注_日別必要数].[日付]
   AND 入出荷予定伝票.[企業食材CD] = [WH_売上予測発注_日別必要数].[食材CD]
SQL;
        $stmt = $this->prepare($sql, 60);
        $stmt->bindIntValue('kigyoCode', $kigyoCode);
        $stmt->bindStrValue('createDateTime', $createDateTime);
        $stmt->bindStrValue('aspitID', $this->getAspitID());
        //UPDATE実行
        $stmt->executeSql();

        //SQL構築（振替伝票による入荷予定数の登録）
        $sql = <<<SQL
UPDATE [WH_売上予測発注_日別必要数] SET
 [入荷予定数] = CEILING(ISNULL(振替伝票.振替数量 * 1000 / NULLIF([WH_売上予測発注_日別必要数].[入数], 0), 0)) / 1000
 FROM
  (SELECT [G_振替F].[企業CD]
         ,[G_振替F].[振替先店舗CD]
         ,[G_振替F].[振替先部門CD]
         ,[G_振替F].[振替元店舗CD]
         ,[G_振替F].[納品日]
         ,[G_振替F].[企業食材CD]
         ,SUM([G_振替F].[振替数量]) AS 振替数量
     FROM [G_振替F] WITH(NOLOCK)
    WHERE [G_振替F].[企業CD] = :kigyoCode
 GROUP BY [G_振替F].[企業CD]
         ,[G_振替F].[振替先店舗CD]
         ,[G_振替F].[振替先部門CD]
         ,[G_振替F].[振替元店舗CD]
         ,[G_振替F].[納品日]
         ,[G_振替F].[企業食材CD]
  ) AS 振替伝票
 WHERE [WH_売上予測発注_日別必要数].[作成日時] = :createDateTime
   AND [WH_売上予測発注_日別必要数].[AspitID] = :aspitID
   AND [WH_売上予測発注_日別必要数].[配送部門CD] <> 0
   AND 振替伝票.[企業CD] = [WH_売上予測発注_日別必要数].[企業CD]
   AND 振替伝票.[振替先店舗CD] = [WH_売上予測発注_日別必要数].[店舗CD]
   AND 振替伝票.[振替先部門CD] = [WH_売上予測発注_日別必要数].[部門CD]
   AND 振替伝票.[振替元店舗CD] = [WH_売上予測発注_日別必要数].[配送部門CD]
   AND 振替伝票.[納品日] = [WH_売上予測発注_日別必要数].[日付]
   AND 振替伝票.[企業食材CD] = [WH_売上予測発注_日別必要数].[食材CD]
SQL;
        $stmt = $this->prepare($sql, 60);
        $stmt->bindIntValue('kigyoCode', $kigyoCode);
        $stmt->bindStrValue('createDateTime', $createDateTime);
        $stmt->bindStrValue('aspitID', $this->getAspitID());
        //UPDATE実行
        $stmt->executeSql();

        //SQL構築（日付を取得）
        $sql = <<<SQL
SELECT DISTINCT
 [日付]
 FROM [WH_売上予測発注_日別必要数] WITH(NOLOCK)
 WHERE [作成日時] = :createDateTime
   AND [AspitID] = :aspitID
   AND [使用予測期間ｸﾞﾙｰﾌﾟ] = 1
 ORDER BY
 [日付]
SQL;
        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindStrValue('createDateTime', $createDateTime);
        $stmt->bindStrValue('aspitID', $this->getAspitID());
        //１項目の全行取得
        $dateList = $stmt->selectFirstCol();

        $tanaoroshiDateNext = date_create($tanaoroshiDate)->modify('+1 day')->format(DateTimeUtility::DATE);
        $beforeDate = $tanaoroshiDate;
        foreach ($dateList as $targetDate) {
            if ($targetDate === $tanaoroshiDateNext) {
                //SQL構築（棚卸日＋１日のレコードの後回しにしてた更新処理）
                $sql = <<<SQL
UPDATE [WH_売上予測発注_日別必要数] SET
 [当日想定在庫数] = CASE WHEN [前日在庫数] + [入荷予定数] - [使用予測数] < 0 THEN 0 ELSE [前日在庫数] + [入荷予定数] - [使用予測数] END
,[不足数] = CASE WHEN [日付] >= [納品日] THEN CASE WHEN [使用予測数] - ([前日在庫数] + [入荷予定数]) < 0 THEN 0 ELSE [使用予測数] - ([前日在庫数] + [入荷予定数]) END ELSE NULL END
 WHERE [作成日時] = :createDateTime
   AND [AspitID] = :aspitID
   AND [日付] = :targetDate
SQL;
                //プリペアドステートメント
                $stmt = $this->prepare($sql, 60);
                $stmt->bindStrValue('createDateTime', $createDateTime);
                $stmt->bindStrValue('aspitID', $this->getAspitID());
                $stmt->bindStrValue('targetDate', $targetDate);
            } else {
                //SQL構築（棚卸日＋１日より後の日付に対する更新処理）
                $sql = <<<SQL
UPDATE [WH_売上予測発注_日別必要数] SET
 [入力棚卸数] = NULL
,[前日在庫数] = 前日データ.[当日想定在庫数]
,[当日想定在庫数] = CASE WHEN 前日データ.[当日想定在庫数] + [WH_売上予測発注_日別必要数].[入荷予定数] - [WH_売上予測発注_日別必要数].[使用予測数]  < 0
                   THEN 0
                   ELSE 前日データ.[当日想定在庫数] + [WH_売上予測発注_日別必要数].[入荷予定数] - [WH_売上予測発注_日別必要数].[使用予測数]
                   END
,[不足数] = CASE WHEN [日付] >= [納品日] THEN CASE WHEN [WH_売上予測発注_日別必要数].[使用予測数] - (前日データ.[当日想定在庫数] + [WH_売上予測発注_日別必要数].[入荷予定数]) < 0 THEN 0 ELSE [WH_売上予測発注_日別必要数].[使用予測数] - (前日データ.[当日想定在庫数] + [WH_売上予測発注_日別必要数].[入荷予定数]) END ELSE NULL END
  FROM
  (SELECT [作成日時]
         ,[AspitID]
         ,[企業CD]
         ,[店舗CD]
         ,[部門CD]
         ,[食材CD]
         ,[当日想定在庫数]
     FROM [WH_売上予測発注_日別必要数]
    WHERE [作成日時] = :createDateTime
      AND [AspitID] = :aspitID
      AND [日付] = :beforeDate
  ) AS 前日データ
 WHERE [WH_売上予測発注_日別必要数].[作成日時] = 前日データ.[作成日時]
   AND [WH_売上予測発注_日別必要数].[AspitID] = 前日データ.[AspitID]
   AND [WH_売上予測発注_日別必要数].[企業CD] = 前日データ.[企業CD]
   AND [WH_売上予測発注_日別必要数].[店舗CD] = 前日データ.[店舗CD]
   AND [WH_売上予測発注_日別必要数].[部門CD] = 前日データ.[部門CD]
   AND [WH_売上予測発注_日別必要数].[食材CD] = 前日データ.[食材CD]
   AND [WH_売上予測発注_日別必要数].[日付] = :targetDate
SQL;
                //プリペアドステートメント
                $stmt = $this->prepare($sql, 60);
                $stmt->bindStrValue('createDateTime', $createDateTime);
                $stmt->bindStrValue('aspitID', $this->getAspitID());
                $stmt->bindStrValue('beforeDate', $beforeDate);
                $stmt->bindStrValue('targetDate', $targetDate);
            }

            //UPDATE実行
            $stmt->executeSql();
            $beforeDate = $targetDate;
        }
    }

    /**
     * 日別必要数ワークを元にした、[WH_売上予測発注_入力更新]の「使用想定期間の前日在庫数～必要数」の更新処理。
     *
     * @param string $createDateTime ワーク作成日時
     * @throws AspitDatabaseException DBエラー発生時
     */
    private function updateWorkOfMainByWorkOfDailyNecessaryAmount(string $createDateTime)
    {
        //SQL構築（前日在庫数の更新）
        $sql = <<<SQL
UPDATE [WH_売上予測発注_入力更新] SET
 [使用想定期間の前日在庫数] = TMP.[前日在庫数]
 FROM [WH_売上予測発注_日別必要数] AS TMP WITH(NOLOCK)
 WHERE [WH_売上予測発注_入力更新].[作成日時] = TMP.[作成日時]
   AND [WH_売上予測発注_入力更新].[AspitID] = TMP.[AspitID]
   AND [WH_売上予測発注_入力更新].[企業CD] = TMP.[企業CD]
   AND [WH_売上予測発注_入力更新].[店舗CD] = TMP.[店舗CD]
   AND [WH_売上予測発注_入力更新].[部門CD] = TMP.[部門CD]
   AND [WH_売上予測発注_入力更新].[食材CD] = TMP.[食材CD]
   AND [WH_売上予測発注_入力更新].[使用想定期間開始日] = TMP.[日付]
   AND [WH_売上予測発注_入力更新].[作成日時] = :createDateTime
   AND [WH_売上予測発注_入力更新].[AspitID] = :aspitID
   AND [WH_売上予測発注_入力更新].[使用予測期間ｸﾞﾙｰﾌﾟ] = 1
SQL;
        //プリペアドステートメント
        $stmt = $this->prepare($sql, 60);
        $stmt->bindStrValue('createDateTime', $createDateTime);
        $stmt->bindStrValue('aspitID', $this->getAspitID());
        //UPDATE実行
        $stmt->executeSql();

        //SQL構築（集計データの更新）
        $sql = <<<SQL
UPDATE [WH_売上予測発注_入力更新] SET
 [使用想定期間の入荷予定数] = TMP.入荷予定数計
,[使用想定期間の使用予測数] = TMP.使用予測数計
,[使用想定期間の必要数] = CASE WHEN TMP.[使用予測期間ｸﾞﾙｰﾌﾟ] = 1
                          THEN
                              CASE WHEN [小数発注] = 1
                              THEN CONVERT(NUMERIC(12, 3), CEILING(TMP.必要数 * 10.0) / 10.0)
                              ELSE CONVERT(NUMERIC(12, 3), CEILING(TMP.必要数))
                              END
                          ELSE NULL
                          END
 FROM
  (SELECT [作成日時]
         ,[AspitID]
         ,[企業CD]
         ,[店舗CD]
         ,[部門CD]
         ,[食材CD]
         ,[使用予測期間ｸﾞﾙｰﾌﾟ]
         ,SUM([入荷予定数]) AS 入荷予定数計
         ,CASE WHEN SUM(CASE WHEN [使用予測数] IS NULL THEN 1 ELSE 0 END) > 0 THEN NULL ELSE SUM([使用予測数]) END AS 使用予測数計
         ,CASE WHEN SUM(CASE WHEN [使用予測数] IS NULL THEN 1 ELSE 0 END) > 0 THEN NULL ELSE SUM([不足数]) END AS 必要数
     FROM [WH_売上予測発注_日別必要数] WITH(NOLOCK)
    WHERE [作成日時] = :createDateTime
      AND [AspitID] = :aspitID
      AND [日付] >= [使用想定期間開始日]
 GROUP BY [作成日時]
         ,[AspitID]
         ,[企業CD]
         ,[店舗CD]
         ,[部門CD]
         ,[食材CD]
         ,[使用予測期間ｸﾞﾙｰﾌﾟ]
 ) AS TMP
 WHERE [WH_売上予測発注_入力更新].[作成日時] = TMP.[作成日時]
   AND [WH_売上予測発注_入力更新].[AspitID] = TMP.[AspitID]
   AND [WH_売上予測発注_入力更新].[企業CD] = TMP.[企業CD]
   AND [WH_売上予測発注_入力更新].[店舗CD] = TMP.[店舗CD]
   AND [WH_売上予測発注_入力更新].[部門CD] = TMP.[部門CD]
   AND [WH_売上予測発注_入力更新].[食材CD] = TMP.[食材CD]
   AND [WH_売上予測発注_入力更新].[使用予測期間ｸﾞﾙｰﾌﾟ] = TMP.[使用予測期間ｸﾞﾙｰﾌﾟ]
SQL;
        //プリペアドステートメント
        $stmt = $this->prepare($sql, 60);
        $stmt->bindStrValue('createDateTime', $createDateTime);
        $stmt->bindStrValue('aspitID', $this->getAspitID());
        //UPDATE実行
        $stmt->executeSql();
    }

    /**
     * [WH_売上予測発注_入力更新]の行番号の更新処理。
     * @param string $createDateTime ワーク作成日時
     * @param string $displayOrder   [MNT_発注入力表示順].[表示順CD]
     * @throws AspitDatabaseException DBエラー発生時
     */
    private function updateWorkRowNumber(string $createDateTime, string $displayOrder)
    {
        //SQL構築（表示順SQLを取得）
        $sql = <<<SQL
SELECT [表示順SQL] FROM [MNT_発注入力表示順] WITH(NOLOCK)
 WHERE [表示順CD] = :displayOrder
SQL;
        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindIntValue('displayOrder', $displayOrder);
        //単一項目の取得
        try {
            $sortSql = $stmt->selectFirstData() . ',納品日';
        } catch (AspitNoRecordException $e) {
            $sortSql = '大分類CD,中分類CD,食材CD,配送パターンCD,納品日';
        }

        //SQL構築
        $sql = <<<SQL
UPDATE [WH_売上予測発注_入力更新] SET
 [行番号] = TMP.行番号
 FROM
 (SELECT [作成日時]
        ,[AspitID]
        ,[企業CD]
        ,[店舗CD]
        ,[部門CD]
        ,[納品日]
        ,[食材CD]
        ,ROW_NUMBER() OVER (ORDER BY $sortSql) AS 行番号
    FROM [WH_売上予測発注_入力更新] WITH(NOLOCK)
   WHERE [作成日時] = :createDateTime
     AND [AspitID] = :aspitID
 ) AS TMP
 WHERE [WH_売上予測発注_入力更新].[作成日時] = TMP.[作成日時]
   AND [WH_売上予測発注_入力更新].[AspitID] = TMP.[AspitID]
   AND [WH_売上予測発注_入力更新].[企業CD] = TMP.[企業CD]
   AND [WH_売上予測発注_入力更新].[店舗CD] = TMP.[店舗CD]
   AND [WH_売上予測発注_入力更新].[部門CD] = TMP.[部門CD]
   AND [WH_売上予測発注_入力更新].[納品日] = TMP.[納品日]
   AND [WH_売上予測発注_入力更新].[食材CD] = TMP.[食材CD]
SQL;
        //プリペアドステートメント
        $stmt = $this->prepare($sql, 60);
        $stmt->bindStrValue('createDateTime', $createDateTime);
        $stmt->bindStrValue('aspitID', $this->getAspitID());
        //UPDATE実行
        $stmt->executeSql();
    }

    /**
     * [WH_売上予測発注_入力更新]レコード取得処理（ページネーションあり）。
     *
     * @param string     $createDateTime [WH_売上予測発注_入力更新].[作成日時]
     * @param PagingItem $pagingData     ページネーション用
     * @return PagingItem
     * @throws AspitDatabaseException DBエラー発生時
     */
    public function selectWorkPagingItem(string $createDateTime, PagingItem $pagingData): PagingItem
    {
        //SQL構築(件数取得)
        $sql = <<<SQL
SELECT
 COUNT(*) AS 件数
 FROM [WH_売上予測発注_入力更新] WITH(NOLOCK)
 WHERE [作成日時] = :createDateTime
 AND [AspitID] = :aspitID
 AND [行番号] > 0
SQL;
        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindStrValue('createDateTime', $createDateTime);
        $stmt->bindStrValue('aspitID', $this->getAspitID());
        //集約結果取得
        try {
            $pagingData->total = $stmt->selectCaluculateFirst();
        } catch (AspitNoRecordException $e) {
            throw new AspitDatabaseException($e->getMessage(), $e->getCode());
        }
        $stmt = NULL;

        if ($pagingData->total === 0) {
            return $pagingData;
        }

        //SQL構築(表示用リスト取得)
        $sql = <<<SQL
SELECT
 [企業CD]
,[店舗CD]
,[部門CD]
,[指定発注日]
,[納品日]
,[使用予測期間ｸﾞﾙｰﾌﾟ]
,[指定科目CD]
,[食材CD] AS 企業食材CD
,[業者食材CD]
,[食材名] AS 企業食材名
,[食材カナ名] AS 企業食材カナ名
,[規格]
,[入数]
,[仕入先CD]
,[配送部門CD]
,[仕入先配送部門名]
,[配送パターンCD]
,[配送パターン名]
,[営業所CD]
,[科目CD]
,[大分類CD]
,[大分類名]
,[中分類CD]
,[中分類名]
,[発注分類CD]
,[優先順位]
,[棚卸日]
,[検索時棚卸数]
,[棚卸数]
,[棚卸入力単位]
,[棚卸単位]
,[棚卸日の単価]
,[棚卸日の発注単価]
,[棚卸金額]
,[発注ID]
,[検索時発注数]
,[発注数]
,[発注量制限数]
,[小数発注]
,[発注単位]
,[単価単位]
,[納品日の単価]
,[納品日の発注単価]
,[発注金額]
,[使用想定期間の前日在庫数]
,[使用想定期間の入荷予定数]
,[使用想定期間の使用予測数]
,[使用想定期間の必要数]
,[使用想定期間開始日]
,[使用想定期間終了日]
,[業者食材終了日]
,[基準売上金額]
,[単価単位必要数]
,[発注単位必要数]
,[棚卸更新フラグ]
,[発注更新フラグ]
,[行番号]
,CASE WHEN [業者食材終了日] <= [使用想定期間終了日] THEN 1 ELSE 0 END AS 取扱終了有無
 FROM [WH_売上予測発注_入力更新] WITH(NOLOCK)
 WHERE [作成日時] = :createDateTime
 AND [AspitID] = :aspitID
 AND [行番号] BETWEEN :rowNumberFrom AND :rowNumberTo
 ORDER BY [行番号]
SQL;
        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindStrValue('createDateTime', $createDateTime);
        $stmt->bindStrValue('aspitID', $this->getAspitID());
        $stmt->bindIntValue('rowNumberFrom', $pagingData->rowNumberFrom());
        $stmt->bindIntValue('rowNumberTo', $pagingData->rowNumberTo());
        //複数項目取得
        $pagingData->data = $stmt->selectArrayData();
        $stmt = NULL;

        return $pagingData;

    }

    /**
     * 発注合計金額の取得処理。
     *
     * @param string $createDateTime [WH_売上予測発注_入力更新].[作成日時]
     * @return int 発注合計金額
     * @throws AspitDatabaseException DBエラー発生時
     */
    public function selectHacchuTotalKingaku(string $createDateTime): int
    {
        //SQL構築
        $sql = <<<SQL
SELECT
 SUM([発注金額]) AS 発注合計金額
 FROM [WH_売上予測発注_入力更新] WITH(NOLOCK)
 WHERE [作成日時] = :createDateTime
 AND [AspitID] = :aspitID
SQL;
        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindStrValue('createDateTime', $createDateTime);
        $stmt->bindStrValue('aspitID', $this->getAspitID());
        try {
            return $stmt->selectCaluculateFirst();
        } catch (AspitNoRecordException $e) {
            return 0;
        }
    }

    /**
     * ページ外の棚卸数未入力の有無の取得処理。
     *
     * @param string $createDateTime [WH_売上予測発注_入力更新].[作成日時]
     * @param int    $rowNumberFrom  行番号(開始)
     * @param int    $rowNumberTo    行番号(終了)
     * @return bool ページ外の棚卸数未入力の有無
     * @throws AspitDatabaseException DBエラー発生時
     */
    public function selectExistTanaoroshiNotInputOutOfPage(string $createDateTime, int $rowNumberFrom, int $rowNumberTo): bool
    {
        //SQL構築
        $sql = <<<SQL
SELECT * FROM [WH_売上予測発注_入力更新] WITH(NOLOCK)
 WHERE [作成日時] = :createDateTime
 AND [AspitID] = :aspitID
 AND ([行番号] < :rowNumberFrom OR [行番号] > :rowNumberTo)
 AND [棚卸数] IS NULL
SQL;
        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindStrValue('createDateTime', $createDateTime);
        $stmt->bindStrValue('aspitID', $this->getAspitID());
        $stmt->bindIntValue('rowNumberFrom', $rowNumberFrom);
        $stmt->bindIntValue('rowNumberTo', $rowNumberTo);
        //存在チェック
        return $stmt->selectExistData();
    }

    /**
     * 複数納品日の食材データ有無を取得処理。
     *
     * @param string $createDateTime [WH_売上予測発注_入力更新].[作成日時]
     * @return bool ページ外の棚卸数未入力の有無
     * @throws AspitDatabaseException DBエラー発生時
     */
    public function selectExistMultipleNouhinDate(string $createDateTime): bool
    {
        //SQL構築
        $sql = <<<SQL
SELECT * FROM [WH_売上予測発注_入力更新] WITH(NOLOCK)
 WHERE [作成日時] = :createDateTime
 AND [AspitID] = :aspitID
 AND [使用予測期間ｸﾞﾙｰﾌﾟ] > 1
SQL;
        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindStrValue('createDateTime', $createDateTime);
        $stmt->bindStrValue('aspitID', $this->getAspitID());
        //存在チェック
        return $stmt->selectExistData();
    }

    /**
     * 「納品日」ラベルの取得処理。
     *
     * @return string 「納品日」ラベル
     * @throws AspitDatabaseException DBエラー発生時
     */
    public function selectNouhinDateLabel(): string
    {
        //SQL構築
        $sql = <<<SQL
SELECT [置換ﾗﾍﾞﾙ] FROM [MNT_特別ﾗﾍﾞﾙ置換] WITH(NOLOCK)
 WHERE [企業区分] = 3
 AND [企業CD] = :kigyoCode
 AND [元ﾗﾍﾞﾙ] = '納品日'
SQL;
        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindStrValue('kigyoCode', $this->getAspitSession()->workComCode());
        try {
            return $stmt->selectFirstData();
        } catch (AspitNoRecordException $e) {
            return '納品日';
        }
    }

    /**
     * 明細データによる[WH_売上予測発注_入力更新]更新処理。
     *
     * ※表示されている現ページの情報が更新対象となる。
     *
     * @param string $createDateTime [WH_売上予測発注_入力更新].[作成日時]
     * @param array  $data           明細データ
     * @param int    $key            処理対象行識別用
     * @return int
     * @throws AspitDatabaseException DBエラー発生時
     */
    public function updateWorkByMeisaiData(string $createDateTime, array $data, int $key = -1): int
    {
        if ($key === -1) {
            $detailCount = (int)$data['detailCount'];
            $result = 0;
            for ($key = 0; $key < $detailCount; $key++) {
                $result += $this->updateWorkByMeisaiData($createDateTime, $data, $key);
            }
            return $result;
        }
        //・変数初期化処理
        $data += [
            'rowIndex_' . $key     => '0', //行番号
            'hacchuAmount_' . $key => '',  //発注数
        ];
        // [WH_売上予測発注_入力更新]の[発注数]・[発注金額]・[発注更新フラグ]を更新。
        return $this->updateWorkOfHacchuAmountValues($createDateTime, $data['hacchuAmount_' . $key], $data['rowIndex_' . $key]);
    }

    /**
     * [WH_売上予測発注_入力更新]の[発注数]・[発注金額]・[発注更新フラグ]の更新処理。
     *
     * @param string $createDateTime [WH_売上予測発注_入力更新].[作成日時]
     * @param string $hacchuAmount   [WH_売上予測発注_入力更新].[発注数]
     * @param string $rowIndex       [WH_売上予測発注_入力更新].[行番号]
     * @return int
     * @throws AspitDatabaseException DBエラー発生時
     */
    private function updateWorkOfHacchuAmountValues(string $createDateTime, string $hacchuAmount, string $rowIndex): int
    {
        //SQL構築
        if (is_numeric($hacchuAmount)) {
            $sql = <<<SQL
UPDATE [WH_売上予測発注_入力更新] SET
 [発注数] = TMP.入力発注数
,[発注金額] = CEILING(TMP.入力発注数 * [入数] * [納品日の単価])
,[発注更新フラグ] = CASE WHEN [検索時発注数] = TMP.入力発注数 THEN 0 ELSE 1 END
 FROM (SELECT CONVERT(NUMERIC(8, 1), :hacchuAmount) AS 入力発注数) AS TMP
 WHERE [作成日時] = :createDateTime
 AND [AspitID] = :aspitID
 AND [行番号] = :rowNumber
SQL;
        } else {
            $sql = <<<SQL
UPDATE [WH_売上予測発注_入力更新] SET
 [発注数] = CASE WHEN [検索時発注数] IS NULL THEN NULL ELSE 0 END
,[発注金額] = 0
,[発注更新フラグ] = CASE WHEN [検索時発注数] IS NULL THEN 0 ELSE 1 END
 WHERE [作成日時] = :createDateTime
 AND [AspitID] = :aspitID
 AND [行番号] = :rowNumber
SQL;
        }
        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindStrValue('createDateTime', $createDateTime);
        $stmt->bindStrValue('aspitID', $this->getAspitID());
        $stmt->bindIntValue('rowNumber', $rowIndex);
        if (is_numeric($hacchuAmount)) {
            $stmt->bindDecValue('hacchuAmount', $hacchuAmount);
        }
        //UPDATE実行
        return $stmt->executeSql();
    }

    /**
     * 棚卸数入力によるワーク更新処理。
     *
     * @param array $data            明細データ
     * @return array                 返却データ
     *                               [
     *                               'resultCode'        => '結果コード',
     *                               'resultMessage'     => '結果メッセージ',
     *                               'zaikoAmountBefore' => '使用想定期間の前日在庫数',
     *                               'necessaryAmount'   => '使用想定期間の必要数',
     *                               'hacchuAmount'      => '発注数',
     *                               'hacchuKingaku'     => '発注金額',
     *                               ];
     * @throws AspitDatabaseException DBエラー発生時
     */
    public function updateWorkByTanaoroshiAmount(array $data): array
    {
        //・変数初期化処理
        $data += [
            'rowIndex'         => '0', //行番号
            'hacchuAmount'     => '',  //発注数
            'tanaoroshiAmount' => '',  //棚卸数
            'inputWay'         => '',  //入力方法
        ];
        $data += $this->selectWorkRowData($data['createDateTime'], $data['rowIndex']);
        //・返却データ形式
        $result = [
            'resultCode'        => CODE_SUCCESSFUL,
            'resultMessage'     => '',
            'tanaoroshiAmount'  => $data['tanaoroshiAmount'],
            'zaikoAmountBefore' => '',
            'necessaryAmount'   => '',
            'hacchuAmount'      => '',
            'hacchuKingaku'     => '',
        ];

        //開始日～終了日まで、１日単位でワークに更新する
        $tempDate = new DateTimeImmutable($data['開始日']);
        $isFirst = true;
        $rangeDate_To = new DateTimeImmutable($data['終了日']);
        while ($tempDate <= $rangeDate_To) {
            try {
                $this->updateWorkOfDaily($data, $tempDate, $isFirst);
            } catch (AspitDatabaseException $e) {
                //１回リトライ
                $this->updateWorkOfDaily($data, $tempDate, $isFirst);
            }
            $tempDate = $tempDate->modify('+1 day');
            $isFirst = false;
        }
        //使用想定期間の前日在庫数の取得
        $result['zaikoAmountBefore'] = $this->selectZaikoAmountBeforeFromWorkOfDaily($data);

        //使用想定期間の必要数の取得（端数処理考慮）
        $result['necessaryAmount'] = $this->selectNecessaryAmountFromWorkOfDaily($data);

        $updateHacchu = false;
        $hacchuAmount = '';
        if ($data['inputWay'] === '1') {
            if (array_key_exists('発注数', $data)) {
                $updateHacchu = (abs(floatval($data['発注数']) - floatval($data['使用想定期間の必要数'])) < 0.0001);
                if ($updateHacchu) {
                    $hacchuAmount = $result['necessaryAmount'];
                }
            } else {
                $updateHacchu = true;
                $hacchuAmount = $data['hacchuAmount'];
            }
            if ($updateHacchu) {
                $result['hacchuAmount'] = $hacchuAmount;
                //発注金額の設定（金額は端数切上げ）
                if (is_numeric($hacchuAmount)) {
                    $temp = bcmul(bcmul($hacchuAmount, $data['入数'], 4), $data['納品日の単価'], 4);
                    $result['hacchuKingaku'] = NumberUtility::calculateHasuByDigit($temp, 0, NumberUtility::HASU_SHORI_METHOD_CEILING);
                    if (bccomp($hacchuAmount, '9999999.9', 1) > 0 || bccomp($result['hacchuKingaku'], '99999999') > 0) {
                        //オーバーフローエラー＝＞発注数をNULL更新（返却データは算出値のまま）
                        $hacchuAmount = '';
                    }
                }
            }
        }

        //[WH_売上予測発注_入力更新]の[棚卸数]・[棚卸金額]・[使用想定期間の前日在庫数]・[使用想定期間の必要数]を更新。
        try {
            $this->updateWorkOfTanaoroshiAmountValues($data['createDateTime'], $result, $data['rowIndex']);
        } catch (AspitDatabaseException $e) {
            //１回リトライ
            $this->updateWorkOfTanaoroshiAmountValues($data['createDateTime'], $result, $data['rowIndex']);
        }
        if ($updateHacchu) {
            //[WH_売上予測発注_入力更新]の[発注数]・[発注金額]・[発注更新フラグ]を更新。
            try {
                $this->updateWorkOfHacchuAmountValues($data['createDateTime'], $hacchuAmount, $data['rowIndex']);
            } catch (AspitDatabaseException $e) {
                //１回リトライ
                $this->updateWorkOfHacchuAmountValues($data['createDateTime'], $hacchuAmount, $data['rowIndex']);
            }
        }
        return $result;
    }

    /**
     * [WH_売上予測発注_入力更新]の行データ取得処理。
     *
     * @param string $createDateTime [WH_売上予測発注_入力更新].[作成日時]
     * @param string $rowIndex       行番号
     * @return array [WH_売上予測発注_入力更新]の行データ
     * @throws AspitDatabaseException DBエラー発生時
     */
    private function selectWorkRowData(string $createDateTime, string $rowIndex)
    {
        //SQL構築
        $sql = <<<SQL
SELECT
 [企業CD]
,[店舗CD]
,[部門CD]
,[納品日]
,[食材CD]
,[入数]
,[小数発注]
,[納品日の単価]
,[使用想定期間の前日在庫数]
,[使用想定期間の入荷予定数]
,[使用想定期間の使用予測数]
,[使用想定期間の必要数]
,[使用想定期間開始日]
,[使用想定期間終了日]
,[単価単位必要数]
 FROM [WH_売上予測発注_入力更新] WITH(NOLOCK)
 WHERE [作成日時] = :createDateTime
 AND [AspitID] = :aspitID
 AND [行番号] = :rowNumber
SQL;
        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindStrValue('createDateTime', $createDateTime);
        $stmt->bindStrValue('aspitID', $this->getAspitID());
        $stmt->bindIntValue('rowNumber', $rowIndex);
        //１行の全項目取得
        try {
            $data = $stmt->selectFirstRow();
        } catch (AspitNoRecordException $e) {
            return [
                '企業CD'                   => '',
                '店舗CD'                   => '',
                '部門CD'                   => '',
                '納品日'                   => '',
                '食材CD'                   => '',
                '棚卸数'                   => '',
                '使用想定期間の前日在庫数' => '',
                '使用想定期間の入荷予定数' => '',
                '使用想定期間の使用予測数' => '',
                '使用想定期間の必要数'     => '',
                '使用想定期間開始日'       => '',
                '使用想定期間終了日'       => '',
                '単価単位必要数'           => '',
                '開始日'                   => '',
                '終了日'                   => '',
            ];
        }
        //SQL構築
        $sql = <<<SQL
SELECT
 (SELECT MIN([日付]) FROM [WH_売上予測発注_日別必要数] WITH(NOLOCK)
    WHERE [作成日時] = :createDateTime_1
    AND [AspitID] = :aspitID_1
    AND [企業CD] = :kigyoCode_1
    AND [店舗CD] = :tenpoCode_1
    AND [部門CD] = :bumonCode_1
    AND [食材CD] = :shokuzaiCode_1
    AND [使用予測期間ｸﾞﾙｰﾌﾟ] = 1
 ) AS 開始日
,(SELECT MAX([日付]) FROM [WH_売上予測発注_日別必要数] WITH(NOLOCK)
    WHERE [作成日時] = :createDateTime_2
    AND [AspitID] = :aspitID_2
    AND [企業CD] = :kigyoCode_2
    AND [店舗CD] = :tenpoCode_2
    AND [部門CD] = :bumonCode_2
    AND [食材CD] = :shokuzaiCode_2
    AND [使用予測期間ｸﾞﾙｰﾌﾟ] = 1
 ) AS 終了日
SQL;
        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindStrValue('createDateTime_1', $createDateTime);
        $stmt->bindStrValue('createDateTime_2', $createDateTime);
        $stmt->bindStrValue('aspitID_1', $this->getAspitID());
        $stmt->bindStrValue('aspitID_2', $this->getAspitID());
        $stmt->bindStrValue('kigyoCode_1', $data['企業CD']);
        $stmt->bindStrValue('kigyoCode_2', $data['企業CD']);
        $stmt->bindStrValue('tenpoCode_1', $data['店舗CD']);
        $stmt->bindStrValue('tenpoCode_2', $data['店舗CD']);
        $stmt->bindStrValue('bumonCode_1', $data['部門CD']);
        $stmt->bindStrValue('bumonCode_2', $data['部門CD']);
        $stmt->bindStrValue('shokuzaiCode_1', $data['食材CD']);
        $stmt->bindStrValue('shokuzaiCode_2', $data['食材CD']);
        //１行の全項目取得
        try {
            $data += $stmt->selectFirstRow();
        } catch (AspitNoRecordException $e) {
            $data += [
                '開始日' => '',
                '終了日' => '',
            ];
        }
        return $data;
    }

    /**
     * [WH_売上予測発注_日別必要数]の該当日付のレコードの更新処理。
     *
     * @param array             $data       更新用データ
     * @param DateTimeImmutable $targetDate [WH_売上予測発注_日別必要数].[日付]
     * @param bool              $isFirst    初回の場合true
     * @return int 更新件数
     * @throws AspitDatabaseException DBエラー発生時
     */
    private function updateWorkOfDaily(array $data, DateTimeImmutable $targetDate, bool $isFirst): int
    {
        //SQL構築
        if ($isFirst) {
            if (is_numeric($data['tanaoroshiAmount'])) {
                if ($data['unitOfInputTanaoroshi'] === '1') {
                    $sqlOfZaiko = 'ISNULL(CONVERT(NUMERIC(10, 3), TMP.入力棚卸数 / NULLIF([入数], 0)), 0)';
                } else {
                    $sqlOfZaiko = 'TMP.入力棚卸数';
                }
                $sql = <<<SQL
UPDATE [WH_売上予測発注_日別必要数] SET
 [入力棚卸数] = TMP.入力棚卸数
,[前日在庫数] = $sqlOfZaiko
,[当日想定在庫数] = CASE WHEN $sqlOfZaiko + [入荷予定数] - [使用予測数] < 0 THEN 0 ELSE $sqlOfZaiko + [入荷予定数] - [使用予測数] END
,[不足数] = CASE WHEN [日付] >= [納品日] THEN CASE WHEN [使用予測数] - ($sqlOfZaiko + [入荷予定数]) < 0 THEN 0 ELSE [使用予測数] - ($sqlOfZaiko + [入荷予定数]) END ELSE NULL END
 FROM (SELECT CONVERT(NUMERIC(10, 3), :tanaoroshiAmount) AS 入力棚卸数) AS TMP
 WHERE [作成日時] = :createDateTime
   AND [AspitID] = :aspitID
   AND [企業CD] = :kigyoCode
   AND [店舗CD] = :tenpoCode
   AND [部門CD] = :bumonCode
   AND [食材CD] = :kigyoShokuzaiCode
   AND [日付] = :targetDate
SQL;
            } else {
                $sql = <<<SQL
UPDATE [WH_売上予測発注_日別必要数] SET
 [入力棚卸数] = NULL
,[前日在庫数] = NULL
,[当日想定在庫数] = NULL
,[不足数] = NULL
 WHERE [作成日時] = :createDateTime
   AND [AspitID] = :aspitID
   AND [企業CD] = :kigyoCode
   AND [店舗CD] = :tenpoCode
   AND [部門CD] = :bumonCode
   AND [食材CD] = :kigyoShokuzaiCode
   AND [日付] = :targetDate
SQL;
            }
        } else {
            $sql = <<<SQL
UPDATE [WH_売上予測発注_日別必要数] SET
 [入力棚卸数] = NULL
,[前日在庫数] = TMP.[当日想定在庫数]
,[当日想定在庫数] = CASE WHEN TMP.[当日想定在庫数] + [入荷予定数] - [使用予測数] < 0 THEN 0 ELSE TMP.[当日想定在庫数] + [入荷予定数] - [使用予測数] END
,[不足数] = CASE WHEN [WH_売上予測発注_日別必要数].[日付] >= [納品日] THEN CASE WHEN [使用予測数] - (TMP.[当日想定在庫数] + [入荷予定数]) < 0 THEN 0 ELSE [使用予測数] - (TMP.[当日想定在庫数] + [入荷予定数]) END ELSE NULL END
 FROM
 (SELECT
     [作成日時]
    ,[AspitID]
    ,[企業CD]
    ,[店舗CD]
    ,[部門CD]
    ,[食材CD]
    ,[日付]
    ,[当日想定在庫数]
     FROM [WH_売上予測発注_日別必要数] WITH(NOLOCK)
    WHERE [作成日時] = :createDateTime
      AND [AspitID] = :aspitID
      AND [企業CD] = :kigyoCode
      AND [店舗CD] = :tenpoCode
      AND [部門CD] = :bumonCode
      AND [食材CD] = :kigyoShokuzaiCode
      AND [日付] = :targetBeforeDate
 ) AS TMP
 WHERE [WH_売上予測発注_日別必要数].[作成日時] = TMP.[作成日時]
   AND [WH_売上予測発注_日別必要数].[AspitID] = TMP.[AspitID]
   AND [WH_売上予測発注_日別必要数].[企業CD] = TMP.[企業CD]
   AND [WH_売上予測発注_日別必要数].[店舗CD] = TMP.[店舗CD]
   AND [WH_売上予測発注_日別必要数].[部門CD] = TMP.[部門CD]
   AND [WH_売上予測発注_日別必要数].[食材CD] = TMP.[食材CD]
   AND [WH_売上予測発注_日別必要数].[日付] = :targetDate
SQL;
        }
        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindStrValue('createDateTime', $data['createDateTime']);
        $stmt->bindStrValue('aspitID', $this->getAspitID());
        $stmt->bindIntValue('kigyoCode', $data['企業CD']);
        $stmt->bindIntValue('tenpoCode', $data['店舗CD']);
        $stmt->bindIntValue('bumonCode', $data['部門CD']);
        $stmt->bindStrValue('kigyoShokuzaiCode', $data['食材CD']);
        $stmt->bindStrValue('targetDate', $targetDate->format(DateTimeUtility::DATE));
        if ($isFirst) {
            if (is_numeric($data['tanaoroshiAmount'])) {
                $stmt->bindDecValue('tanaoroshiAmount', $data['tanaoroshiAmount']);
            }
        } else {
            $targetBeforeDate = $targetDate->modify('-1 day')->format(DateTimeUtility::DATE);
            $stmt->bindStrValue('targetBeforeDate', $targetBeforeDate);
        }
        //UPDATE実行
        return $stmt->executeSql();
    }

    /**
     * 使用想定期間の前日在庫数の取得処理。
     *
     * @param array $data 検索用データ
     * @return string 使用想定期間の前日在庫数
     * @throws AspitDatabaseException DBエラー発生時
     */
    private function selectZaikoAmountBeforeFromWorkOfDaily($data): string
    {
        //SQL構築
        $sql = <<<SQL
SELECT
 ISNULL(CONVERT(VARCHAR, [前日在庫数]), '')
 FROM [WH_売上予測発注_日別必要数] WITH(NOLOCK)
 WHERE [作成日時] = :createDateTime
   AND [AspitID] = :aspitID
   AND [企業CD] = :kigyoCode
   AND [店舗CD] = :tenpoCode
   AND [部門CD] = :bumonCode
   AND [食材CD] = :kigyoShokuzaiCode
   AND [日付] = :targetDate
SQL;
        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindStrValue('createDateTime', $data['createDateTime']);
        $stmt->bindStrValue('aspitID', $this->getAspitID());
        $stmt->bindIntValue('kigyoCode', $data['企業CD']);
        $stmt->bindIntValue('tenpoCode', $data['店舗CD']);
        $stmt->bindIntValue('bumonCode', $data['部門CD']);
        $stmt->bindStrValue('kigyoShokuzaiCode', $data['食材CD']);
        $stmt->bindStrValue('targetDate', $data['使用想定期間開始日']);
        //単一項目取得
        try {
            return $stmt->selectFirstData();
        } catch (AspitNoRecordException $e) {
            return '';
        }
    }

    /**
     * 使用想定期間の必要数の取得処理（端数処理考慮）。
     *
     * @param array $data 検索用データ
     * @return string 使用想定期間の前日在庫数
     * @throws AspitDatabaseException DBエラー発生時
     */
    private function selectNecessaryAmountFromWorkOfDaily($data): string
    {
        //SQL構築
        $sql = <<<SQL
SELECT
 CASE WHEN SUM(CASE WHEN [使用予測数] IS NULL THEN 1 ELSE 0 END) > 0
 THEN ''
 ELSE
  CASE :decimalHacchu
  WHEN 0 THEN ISNULL(CONVERT(VARCHAR,CEILING(SUM([不足数]))), '')
  WHEN 1 THEN ISNULL(CONVERT(VARCHAR,CEILING(SUM([不足数]) * 10.0) / 10.0), '')
  END
 END
 FROM [WH_売上予測発注_日別必要数] WITH(NOLOCK)
 WHERE [作成日時] = :createDateTime
   AND [AspitID] = :aspitID
   AND [企業CD] = :kigyoCode
   AND [店舗CD] = :tenpoCode
   AND [部門CD] = :bumonCode
   AND [食材CD] = :kigyoShokuzaiCode
   AND [日付] BETWEEN :targetDate_F AND :targetDate_T
SQL;
        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindStrValue('createDateTime', $data['createDateTime']);
        $stmt->bindStrValue('aspitID', $this->getAspitID());
        $stmt->bindIntValue('kigyoCode', $data['企業CD']);
        $stmt->bindIntValue('tenpoCode', $data['店舗CD']);
        $stmt->bindIntValue('bumonCode', $data['部門CD']);
        $stmt->bindStrValue('kigyoShokuzaiCode', $data['食材CD']);
        $stmt->bindStrValue('targetDate_F', $data['使用想定期間開始日']);
        $stmt->bindStrValue('targetDate_T', $data['使用想定期間終了日']);
        $stmt->bindStrValue('decimalHacchu', $data['小数発注']);
        //単一項目取得
        try {
            return $stmt->selectFirstData();
        } catch (AspitNoRecordException $e) {
            return '';
        }
    }

    /**
     * [WH_売上予測発注_入力更新]の[棚卸数]・[棚卸金額]・[使用想定期間の前日在庫数]・[使用想定期間の必要数]の更新処理。
     *
     * @param string $createDateTime [WH_売上予測発注_入力更新].[作成日時]
     * @param array  $data           更新用データ
     * @param string $rowIndex       [WH_売上予測発注_入力更新].[行番号]
     * @return int
     * @throws AspitDatabaseException DBエラー発生時
     */
    private function updateWorkOfTanaoroshiAmountValues(string $createDateTime, array $data, string $rowIndex): int
    {
        if (is_numeric($data['tanaoroshiAmount'])) {
            $tanaoroshiAmount = 'CONVERT(NUMERIC(10, 3), :tanaoroshiAmount)';
        } else {
            $tanaoroshiAmount = 'NULL';
        }
        if (is_numeric($data['zaikoAmountBefore'])) {
            $zaikoAmountBefore = ':zaikoAmountBefore';
        } else {
            $zaikoAmountBefore = 'NULL';
        }
        if (is_numeric($data['necessaryAmount'])) {
            $necessaryAmount = ':necessaryAmount';
        } else {
            $necessaryAmount = 'NULL';
        }
        //SQL構築
        $sql = <<<SQL
UPDATE [WH_売上予測発注_入力更新] SET
 [棚卸数] = TMP.入力棚卸数
,[棚卸金額] = CASE WHEN [棚卸入力単位] = 1
              THEN CEILING(TMP.入力棚卸数 * [棚卸日の単価])
              ELSE CEILING(TMP.入力棚卸数 * [入数] * [棚卸日の単価])
              END
,[使用想定期間の前日在庫数] = $zaikoAmountBefore
,[使用想定期間の必要数] = $necessaryAmount
,[棚卸更新フラグ] = CASE WHEN TMP.入力棚卸数 IS NULL AND [検索時棚卸数] IS NULL THEN 0 WHEN TMP.入力棚卸数 = [検索時棚卸数] THEN 0 ELSE 1 END
 FROM (SELECT $tanaoroshiAmount AS 入力棚卸数) AS TMP
 WHERE [作成日時] = :createDateTime
 AND [AspitID] = :aspitID
 AND [行番号] = :rowNumber
SQL;
        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindStrValue('createDateTime', $createDateTime);
        $stmt->bindStrValue('aspitID', $this->getAspitID());
        $stmt->bindIntValue('rowNumber', $rowIndex);
        if (is_numeric($data['tanaoroshiAmount'])) {
            $stmt->bindDecValue('tanaoroshiAmount', $data['tanaoroshiAmount']);
        }
        if (is_numeric($data['zaikoAmountBefore'])) {
            $stmt->bindDecValue('zaikoAmountBefore', $data['zaikoAmountBefore']);
        }
        if (is_numeric($data['necessaryAmount'])) {
            $stmt->bindDecValue('necessaryAmount', $data['necessaryAmount']);
        }
        //UPDATE実行
        return $stmt->executeSql();
    }

    /**
     * 発注必要数レイヤ表示用の[WH_売上予測発注_日別必要数]レコード取得処理。
     *
     * @param string $createDateTime [WH_売上予測発注_入力更新].[作成日時]
     * @param string $rowIndex       行番号
     * @return array レイヤ表示用データリスト
     * @throws AspitDatabaseException DBエラー発生時
     */
    public function selectWorkLayerMeisaiList(string $createDateTime, string $rowIndex): array
    {
        //SQL構築
        $sql = <<<SQL
SELECT
 [日付]
,[使用想定期間開始日]
,[売上予測金額]
,[使用予測数]
,[入荷予定数]
,[当日想定在庫数]
,[不足数]
 FROM [WH_売上予測発注_日別必要数] WITH(NOLOCK)
 WHERE EXISTS
 (SELECT * FROM [WH_売上予測発注_入力更新] WITH(NOLOCK)
   WHERE [WH_売上予測発注_入力更新].[作成日時] = :createDateTime
     AND [WH_売上予測発注_入力更新].[AspitID] = :aspitID
     AND [WH_売上予測発注_入力更新].[行番号] = :rowIndex
     AND [WH_売上予測発注_日別必要数].[作成日時] = [WH_売上予測発注_入力更新].[作成日時]
     AND [WH_売上予測発注_日別必要数].[AspitID] = [WH_売上予測発注_入力更新].[AspitID]
     AND [WH_売上予測発注_日別必要数].[企業CD] = [WH_売上予測発注_入力更新].[企業CD]
     AND [WH_売上予測発注_日別必要数].[店舗CD] = [WH_売上予測発注_入力更新].[店舗CD]
     AND [WH_売上予測発注_日別必要数].[部門CD] = [WH_売上予測発注_入力更新].[部門CD]
     AND [WH_売上予測発注_日別必要数].[食材CD] = [WH_売上予測発注_入力更新].[食材CD]
     AND [WH_売上予測発注_日別必要数].[使用予測期間ｸﾞﾙｰﾌﾟ] = [WH_売上予測発注_入力更新].[使用予測期間ｸﾞﾙｰﾌﾟ]
 )
 ORDER BY
 [日付]
SQL;
        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindStrValue('createDateTime', $createDateTime);
        $stmt->bindStrValue('aspitID', $this->getAspitID());
        $stmt->bindIntValue('rowIndex', $rowIndex);
        //複数項目取得
        return $stmt->selectArrayData();
    }

    /**
     * [WH_売上予測発注_入力更新]を元にした[H_棚卸F]の更新または登録処理。
     *
     * @param string $createDateTime [WH_売上予測発注_入力更新].[作成日時]
     * @param string $userId         [H_棚卸F].[ﾕｰｻﾞID]
     * @param string $updateDateTime [H_棚卸F].[更新日付]
     * @return int
     * @throws AspitDatabaseException DBエラー発生時
     */
    public function updateTanaoroshiByWork(string $createDateTime, string $userId, string $updateDateTime): int
    {
        //レコード更新処理
        $this->logger->debug('Thf460Dao->updateTanaoroshiByWork：[H_棚卸F]の更新または登録処理');
        //SQL構築
        $sql = <<<SQL
MERGE [H_棚卸F] USING
(SELECT
 [企業CD]
,[店舗CD]
,[部門CD]
,[食材CD]
,CASE WHEN [棚卸入力単位] = 1
 THEN 1
 ELSE [入数]
 END AS 単価単位換算係数
,[棚卸日]
,[検索時棚卸数]
,[棚卸数]
,[棚卸日の単価]
,[棚卸金額]
,CASE WHEN [棚卸入力単位] = 1
 THEN [棚卸数]
 ELSE ROUND([棚卸数] * [入数], 4)
 END AS 単価単位棚卸数
,:userId AS ﾕｰｻﾞID
,:updateDateTime AS 更新日付
  FROM [WH_売上予測発注_入力更新]
  WHERE [作成日時] = :createDateTime
    AND [AspitID] = :aspitID
    AND [棚卸更新フラグ] = 1
) AS WORK
  ON WORK.[企業CD] = [H_棚卸F].[企業CD]
 AND WORK.[店舗CD] = [H_棚卸F].[店舗CD]
 AND WORK.[部門CD] = [H_棚卸F].[部門CD]
 AND WORK.[棚卸日] = [H_棚卸F].[年月日]
 AND WORK.[食材CD] = [H_棚卸F].[企業食材CD]
 WHEN MATCHED
 THEN
     UPDATE SET
     [単価単位棚卸数] = WORK.単価単位棚卸数
    ,[入力棚卸数] = WORK.[棚卸数]
    ,[単価単位換算係数] = WORK.単価単位換算係数
    ,[棚卸金額] = WORK.[棚卸金額]
    ,[棚卸単価] = WORK.[棚卸日の単価]
    ,[ﾕｰｻﾞID] = WORK.ﾕｰｻﾞID
    ,[更新日付] = WORK.更新日付
 WHEN NOT MATCHED AND WORK.[検索時棚卸数] IS NULL
 THEN
     INSERT
    ([企業CD]
    ,[店舗CD]
    ,[部門CD]
    ,[年月日]
    ,[企業食材CD]
    ,[単価単位棚卸数]
    ,[入力棚卸数]
    ,[単価単位換算係数]
    ,[棚卸金額]
    ,[棚卸単価]
    ,[ﾕｰｻﾞID]
    ,[更新日付]
    ) VALUES
    (WORK.[企業CD]
    ,WORK.[店舗CD]
    ,WORK.[部門CD]
    ,WORK.[棚卸日]
    ,WORK.[食材CD]
    ,WORK.単価単位棚卸数
    ,WORK.[棚卸数]
    ,WORK.単価単位換算係数
    ,WORK.[棚卸金額]
    ,WORK.[棚卸日の単価]
    ,WORK.[ﾕｰｻﾞID]
    ,WORK.[更新日付]
    );
SQL;
        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindStrValue('userId', $userId);
        $stmt->bindStrValue('updateDateTime', $updateDateTime);
        $stmt->bindStrValue('createDateTime', $createDateTime);
        $stmt->bindStrValue('aspitID', $this->getAspitID());
        //UPDATE実行
        return $stmt->executeSql();
    }

    /**
     * 発注数の更新対象データ取得処理。
     *
     * @param string $createDateTime [WH_売上予測発注_入力更新].[作成日時]
     * @return array 更新対象指定用のパラメータのリスト
     * @throws AspitDatabaseException DBエラー発生時
     */
    public function selectUpdateRecordList(string $createDateTime): array
    {
        $this->logger->debug('Thf460Dao->selectUpdateRecordList：発注数の更新対象データ取得処理');
        //SQL構築(表示用リスト取得)
        $sql = <<<SQL
SELECT
 [納品日]
,[仕入先CD]
,[配送部門CD]
,[仕入先配送部門名]
,[配送パターンCD]
,[配送パターン名]
,[営業所CD]
,COUNT(*) AS 対象件数
  FROM [WH_売上予測発注_入力更新] WITH(NOLOCK)
 WHERE [作成日時] = :createDateTime
   AND [AspitID] = :aspitID
   AND [発注更新フラグ] = 1
   AND (([発注ID] < 0 AND [発注数] <> 0) OR ([発注ID] > 0 AND [発注数] <> [検索時発注数]))
 GROUP BY
 [納品日]
,[仕入先CD]
,[配送部門CD]
,[仕入先配送部門名]
,[配送パターンCD]
,[配送パターン名]
,[営業所CD]
 ORDER BY
 [仕入先CD]
,[配送部門CD]
,[配送パターンCD]
,[納品日]
SQL;
        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindStrValue('createDateTime', $createDateTime);
        $stmt->bindStrValue('aspitID', $this->getAspitID());
        //複数項目取得
        return $stmt->selectArrayData();
    }

    /**
     * 締済みデータの存在チェックを行う処理。
     *
     * ※HacchuDaoの宣言をオーバーライドして上書き実装。
     *
     * @param string $tenpoCode           店舗CD。
     * @param bool   $allBumon            全部門の場合true。
     * @param string $bumonCode           部門CD。
     * @param string $shiiresakiCode      仕入先CD。
     * @param string $deliveryBumonCode   配送部門CD。
     * @param string $deliveryPatternCode 配送パターンCD。
     * @param string $nouhinDate          納品日（yyyy/MM/dd）。
     * @param string $createDateTime      ワーク作成日時（yyyy/MM/dd HH:mm:ss）。
     * @return bool 締済みデータ有りの場合true
     * @throws AspitDatabaseException DBエラー発生時
     */
    public function selectExistShimeFinished(string $tenpoCode, bool $allBumon, string $bumonCode, string $shiiresakiCode, string $deliveryBumonCode, string $deliveryPatternCode, string $nouhinDate, string $createDateTime): bool
    {

        //SQL構築
        $sql = <<<SQL
SELECT * FROM
    H_発注F
WHERE
    H_発注F.企業CD = :kigyoCode
    AND H_発注F.店舗CD = :tenpoCode
    AND H_発注F.部門CD = :bumonCode
    AND H_発注F.仕入先CD = :shiiresakiCode
    AND H_発注F.本部配送部門CD = :deliveryBumonCode
    AND H_発注F.配送ﾊﾟﾀｰﾝCD = :deliveryPatternCode
    AND H_発注F.納品日 = :nouhinDate
    AND H_発注F.締日時 <> ''
    AND EXISTS
    (
        SELECT * FROM [WH_売上予測発注_入力更新] WITH(NOLOCK)
         WHERE [WH_売上予測発注_入力更新].[作成日時] = :createDate
           AND [WH_売上予測発注_入力更新].[AspitID] = :aspitId
           AND [WH_売上予測発注_入力更新].[発注更新フラグ] = 1
           AND [WH_売上予測発注_入力更新].[発注ID] = [H_発注F].[ID]
    )
SQL;
        if ($allBumon) {
            //全部門の場合
            $sql = str_replace('    AND H_発注F.部門CD = :bumonCode', '', $sql);
        }
        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindIntValue('kigyoCode', $this->getAspitSession()->workComCode());
        $stmt->bindIntValue('tenpoCode', $tenpoCode);
        if (!$allBumon) {
            $stmt->bindIntValue('bumonCode', $bumonCode);
        }
        $stmt->bindIntValue('shiiresakiCode', $shiiresakiCode);
        $stmt->bindIntValue('deliveryBumonCode', $deliveryBumonCode);
        $stmt->bindIntValue('deliveryPatternCode', $deliveryPatternCode);
        $stmt->bindStrValue('nouhinDate', $nouhinDate);
        $stmt->bindStrValue('aspitId', $this->getAspitID());
        $stmt->bindStrValue('createDate', $createDateTime);
        //存在チェック
        return $stmt->selectExistData();
    }


    /**
     * 他ユーザ更新有無チェック処理。
     *
     * 検索実行日時以降に、今回更新対象の食材がH_発注Fに更新されていないかチェック。
     * 「ワーク作成日時 < H_発注F．更新日時」 の場合、同食材に対して他ユーザが更新処理を行ったとみなす。
     *
     * ※HacchuDaoの宣言をオーバーライドして上書き実装。
     *
     * @param string $tenpoCode           店舗CD。
     * @param bool   $allBumon            全部門の場合true。
     * @param string $bumonCode           部門CD。
     * @param string $shiiresakiCode      仕入先CD。
     * @param string $deliveryBumonCode   配送部門CD。
     * @param string $deliveryPatternCode 配送パターンCD。
     * @param string $nouhinDate          納品日（yyyy/MM/dd）。
     * @param string $createDateTime      ワーク作成日時（yyyy/MM/dd HH:mm:ss）。
     * @return bool 他ユーザ更新有りの場合true
     * @throws AspitDatabaseException DBエラー発生時
     */
    public function selectExistUpdatedOther(string $tenpoCode, bool $allBumon, string $bumonCode, string $shiiresakiCode, string $deliveryBumonCode, string $deliveryPatternCode, string $nouhinDate, string $createDateTime): bool
    {
        //SQL構築
        $sql = <<<SQL
SELECT * FROM
    [H_発注F]
WHERE
    [H_発注F].[企業CD] = :kigyoCode
    AND [H_発注F].[店舗CD] = :tenpoCode
    AND [H_発注F].[部門CD] = :bumonCode
    AND [H_発注F].[仕入先CD] = :shiiresakiCode
    AND [H_発注F].[本部配送部門CD] = :deliveryBumonCode
    AND [H_発注F].[配送ﾊﾟﾀｰﾝCD] = :deliveryPatternCode
    AND [H_発注F].[納品日] = :nouhinDate
    AND [H_発注F].[発注締ﾌﾗｸﾞ] = 0
    AND [H_発注F].[更新日付] > :createDate_1
    AND EXISTS
    (
        SELECT * FROM [WH_売上予測発注_入力更新] WITH(NOLOCK)
         WHERE [WH_売上予測発注_入力更新].[作成日時] = :createDate_2
           AND [WH_売上予測発注_入力更新].[AspitID] = :aspitId
           AND [WH_売上予測発注_入力更新].[発注更新フラグ] = 1
           AND [WH_売上予測発注_入力更新].[企業CD] = [H_発注F].[企業CD]
           AND [WH_売上予測発注_入力更新].[店舗CD] = [H_発注F].[店舗CD]
           AND [WH_売上予測発注_入力更新].[部門CD] = [H_発注F].[部門CD]
           AND [WH_売上予測発注_入力更新].[仕入先CD] = [H_発注F].[仕入先CD]
           AND [WH_売上予測発注_入力更新].[配送部門CD] = [H_発注F].[本部配送部門CD]
           AND [WH_売上予測発注_入力更新].[配送パターンCD] = [H_発注F].[配送ﾊﾟﾀｰﾝCD]
           AND [WH_売上予測発注_入力更新].[納品日] = [H_発注F].[納品日]
           AND [WH_売上予測発注_入力更新].[食材CD] = [H_発注F].[企業食材CD]
    )
SQL;
        if ($allBumon) {
            //全部門の場合
            $sql = str_replace('AND [H_発注F].[部門CD] = :bumonCode', '', $sql);
        }
        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindIntValue('kigyoCode', $this->getAspitSession()->workComCode());
        $stmt->bindIntValue('tenpoCode', $tenpoCode);
        if (!$allBumon) {
            $stmt->bindIntValue('bumonCode', $bumonCode);
        }
        $stmt->bindIntValue('shiiresakiCode', $shiiresakiCode);
        $stmt->bindIntValue('deliveryBumonCode', $deliveryBumonCode);
        $stmt->bindIntValue('deliveryPatternCode', $deliveryPatternCode);
        $stmt->bindStrValue('nouhinDate', $nouhinDate);
        $stmt->bindStrValue('aspitId', $this->getAspitID());
        $stmt->bindStrValue('createDate_1', $createDateTime);
        $stmt->bindStrValue('createDate_2', $createDateTime);
        //存在チェック
        return $stmt->selectExistData();
    }


    /**
     * [WH_売上予測発注_入力更新]を元にした[H_発注F]の更新または登録処理。
     *
     * @param string $createDateTime [WH_売上予測発注_入力更新].[作成日時]
     * @param array  $updateRecord   更新対象指定用のパラメータ
     * @param string $userId         [H_発注F].[ﾕｰｻﾞID]
     * @param string $updateDateTime [H_発注F].[更新日付]
     * @return int
     * @throws AspitDatabaseException DBエラー発生時
     */
    public function updateHacchuByWork(string $createDateTime, array $updateRecord, string $userId, string $updateDateTime): int
    {
        //レコード更新処理
        $this->logger->debug('Thf460Dao->updateHacchuByWork：[H_発注F]の更新または登録処理');
        //SQL構築
        $sql = <<<SQL
MERGE [H_発注F] USING
(SELECT
 [企業CD]
,[店舗CD]
,[部門CD]
,[納品日]
,[指定科目CD]
,[食材CD]
,[仕入先CD]
,[配送部門CD]
,[配送パターンCD]
,[営業所CD]
,[科目CD]
,[発注ID]
,[発注数]
,[発注金額]
,:hacchuDate AS 発注日
,:userId AS ﾕｰｻﾞID
,:updateDateTime AS 更新日付
  FROM [WH_売上予測発注_入力更新]
  WHERE [作成日時] = :createDateTime
    AND [AspitID] = :aspitID
    AND [納品日] = :nouhinDate
    AND [仕入先CD] = :shiiresakiCode
    AND [配送部門CD] = :deliveryBumon
    AND [配送パターンCD] = :deliveryPatternCode
    AND [営業所CD] = :eigyoshoCode
    AND [発注更新フラグ] = 1
) AS WORK
  ON WORK.[発注ID] = [H_発注F].[ID]
 WHEN MATCHED
 THEN
     UPDATE SET
     [発注日] = WORK.発注日
    ,[発注数量] = WORK.[発注数]
    ,[発注金額] = WORK.[発注金額]
    ,[ﾕｰｻﾞID] = WORK.ﾕｰｻﾞID
    ,[更新日付] = WORK.更新日付
 WHEN NOT MATCHED
 THEN
     INSERT
    ([企業CD]
    ,[店舗CD]
    ,[部門CD]
    ,[仕入先CD]
    ,[営業所CD]
    ,[本部配送部門CD]
    ,[発注日]
    ,[納品日]
    ,[科目CD]
    ,[企業食材CD]
    ,[発注数量]
    ,[発注金額]
    ,[ﾕｰｻﾞID]
    ,[更新日付]
    ,[配送ﾊﾟﾀｰﾝCD]
    ) VALUES
    (WORK.[企業CD]
    ,WORK.[店舗CD]
    ,WORK.[部門CD]
    ,WORK.[仕入先CD]
    ,ISNULL(WORK.[営業所CD], 0)
    ,WORK.[配送部門CD]
    ,WORK.発注日
    ,WORK.[納品日]
    ,CASE WHEN WORK.[指定科目CD] = WORK.[科目CD] THEN 0 ELSE WORK.[指定科目CD] END
    ,WORK.[食材CD]
    ,WORK.[発注数]
    ,WORK.[発注金額]
    ,WORK.[ﾕｰｻﾞID]
    ,WORK.[更新日付]
    ,WORK.[配送パターンCD]
    );
SQL;
        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindStrValue('hacchuDate', $this->selectHacchuSouteiDate());
        $stmt->bindStrValue('userId', $userId);
        $stmt->bindStrValue('updateDateTime', $updateDateTime);
        $stmt->bindStrValue('createDateTime', $createDateTime);
        $stmt->bindStrValue('aspitID', $this->getAspitID());
        $stmt->bindStrValue('nouhinDate', $updateRecord['納品日']);
        $stmt->bindIntValue('shiiresakiCode', $updateRecord['仕入先CD']);
        $stmt->bindIntValue('deliveryBumon', $updateRecord['配送部門CD']);
        $stmt->bindIntValue('deliveryPatternCode', $updateRecord['配送パターンCD']);
        $stmt->bindIntValue('eigyoshoCode', $updateRecord['営業所CD']);
        //UPDATE実行
        return $stmt->executeSql();
    }
}
