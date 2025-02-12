<?php
/**
 * Aspit
 */
declare(strict_types=1);

namespace App\Controller\Food\Juchu\Dao;

//インポート
use App\Common\Dao\Food\Juchu\JuchuDao;
use App\Common\Dao\Food\MControlDao;
use App\Common\Dao\ParameterInfoList;
use App\Common\Enum\Food\CodeMethod;
use App\Common\Enum\Food\DenpyoTypeKubun;
use App\Common\Enum\Food\ExistsFilter;
use App\Common\Enum\Food\Juchu\DenpyoShubetsu;
use App\Common\Enum\Food\NameMethod;
use App\Common\Enum\RecompileOption;
use App\Common\Enum\UserType;
use App\Common\Exception\AspitDatabaseException;
use App\Common\Exception\AspitDatabaseUnexpectedException;
use App\Common\Exception\AspitException;
use App\Common\Exception\AspitNoRecordException;
use App\Common\Exception\AspitPDOException;
use App\Common\Exception\AspitRecordLimitOverException;
use App\Common\Item\AspitItem;
use App\Common\Item\PagingItem;
use App\Controller\Food\Api\Dao\SelectboxKamokuDao;
use App\Controller\Food\Api\Dao\SelectboxKigyoDao;
use App\Controller\Food\Api\Dao\SelectboxShiiresakiDao;
use App\Controller\Food\Api\Dao\SelectboxTenpoDao;
use App\Controller\Food\Juchu\Tjf040Controller;


/**
 * 「未出荷一覧」画面のDAOクラス。
 *
 * @category DataAccessObject
 * @version  Rev 19.3.25  No.18_015 軽減税率対応 s-57 新規作成(ロジック未実装) by 白水
 * @version  Rev 19.3.25  No.18_015 軽減税率対応 s-57 コードレビュー修正 by 吉村
 * @version  Rev 19.3.25  No.18_015 軽減税率対応(s-57) ロジック実装　by 川村
 * @version  Rev 22.3.10  No.318 レスポンス向上対応（s-1144） by 松尾
 * @varsion  Rev 23.5.12  V2A9-488トーホー様買掛システム（1次フェーズ）（s-1190） by 中間
 * @version  Rev 23.6.01  V2A9-488 トーホー様買掛システム（1次フェーズ）（s-1190） 店舗毎単価対応 by 廣瀬
 * @version  Rev 23.10.18  V2A9-450 レスポンス向上対応 第2フェーズ（s-1208）　by 阿部
 * @version  Rev 23.12.28 V2A9-861 トーホー様買掛システム（2次フェーズ）（s-1263） by 松本
 * @version  Rev 24.7.29  V2A9-1098 未出荷一覧デッドロック対応 by 松本
 * @version  Rev 24.10.7  V2A9-1071 未出荷一覧のタイムアウトエラー改善（s-1341） by 堺、村山
 * @version  Rev 24.11.18 V2A9-868 納品明細書の改正電子帳簿保存法対応（s-1257）by 横尾
 */
class Tjf040Dao extends JuchuDao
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
     * 必須マスタの存在チェック処理。
     *
     * ・正常時は''（空文字）を返す。
     *
     * @param array $criteria 検索条件
     * @return string 存在しないマスタ名
     * @throws AspitException DBエラー発生時
     */
    public function selectExistMasterList(array $criteria): string
    {
        if ($this->getAspitSession()->workUserType() === UserType::HONBU) {
            if (!$this->selectExistHacchuControl()) {
                return '発注基本';
            }
            $dao = new SelectboxShiiresakiDao($this->info);
            if (!$dao->selectExistList($criteria)) {
                return '仕入先';
            }
        } else {
            //企業リストの存在チェック
            $selectboxKigyoDao = new SelectboxKigyoDao($this->info);
            if (!$selectboxKigyoDao->selectExistList($criteria)) {
                return '企業';
            }
            //店舗リストの存在チェック
            $selectboxTenpoDao = new SelectboxTenpoDao($this->info);
            if (!$selectboxTenpoDao->selectExistList($criteria)) {
                return '店舗';
            }
            //科目リストの存在チェック
            $selectboxKamokuDao = new SelectboxKamokuDao($this->info);
            if (!$selectboxKamokuDao->selectExistList($criteria)) {
                return '科目';
            }
        }
        //チェックOK
        return '';
    }

    /**
     * 設定リストの取得処理。
     *
     * @param bool $isChoai 帳合仕入先フラグ
     * @return array 設定リスト
     * @throws AspitDatabaseException DBエラー発生時
     */
    public function selectSettingList(bool $isChoai): array
    {
        $this->logger->debug('Tjf040Dao->selectSettingList：設定リストの取得');
        $settingList = [];
        $settingList['isKigyo'] = ($this->getAspitSession()->workUserType() === UserType::HONBU);

        //摘要区分使用可否の取得
        $settingList['existSummaryKubun'] = $this->selectExistSummaryKubun();

        //備考区分使用可否の取得
        $settingList['existRemarksKubun'] = $this->selectExistRemarksKubun();

        //発注区分対象使用可否の取得
        $settingList['existHacchuKubun'] = $this->selectExistHacchuKubun();

        //納品日の置換データの取得
        $settingList['replaceNouhinDate'] = $this->selectReplaceDataForNouhinDate()['納品日'];

        //ピッキング日使用可否の取得
        $settingList['existPickingDate'] = $this->selectExistPickingDate();

        //発注書兼納品書No.使用可否の取得
        $settingList['existUseSoftMerit'] = $this->selectExistUseSoftMerit();

        //発注NO指定使用可否の取得
        $settingList['existHacchuNoDesignation'] = $this->selectExistHacchuNoDesignation();

        //営業所なしユーザ全営業所操作可否の取得
        $settingList['isAllEigyoshoControlable'] = $this->selectExistAllEigyoshoControlFlg();

        //発注グループ利用有無の取得
        $settingList['existHacchuGroup'] = $this->selectExistHacchuGroup();

        //営業所名セレクトボックス使用可否の取得
        $settingList['existAllEigyoshoControlFlg'] = !$isChoai && ($settingList['isAllEigyoshoControlable'] || $settingList['existHacchuGroup']);

        //伝票種別使用可否の取得
        $settingList['existDenpyoShubetsu'] = $this->selectExistHacchuNoDesignation();

        //帳合仕入先フラグの取得
        $settingList['isChoai'] = $isChoai;

        //自社食材帳合先有無の取得
        if ($isChoai) {
            $settingList['existChoai'] = false;
        } else {
            $settingList['existChoai'] = $this->selectExistChoaiTenpo();
        }

        return $settingList;
    }

    /**
     * 発注グループ利用企業仕入先有無を取得
     *
     * @return bool 存在する場合True
     * @throws AspitDatabaseException
     */
    private function selectExistHacchuGroup(): bool
    {
        //SQL構築
        $sql = <<<SQL
SELECT * FROM [M_企業仕入先] WITH(NOLOCK)
 WHERE [仕入先CD] = :shiiresakiCode
 AND [ﾄｰﾎｰ発注グループ利用フラグ] = 1
SQL;
        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindIntValue('shiiresakiCode', $this->getAspitSession()->workComCode());
        //存在チェック
        return $stmt->selectExistData();
    }

    /**
     * 自社食材帳合先有無を取得
     *
     * @return bool 存在する場合True
     * @throws AspitDatabaseException DBエラー発生時
     */
    private function selectExistChoaiTenpo(): bool
    {
        //SQL構築
        $sql = <<<SQL
SELECT TOP 1 * FROM [M_ﾄｰﾎｰ取引帳合先店舗関連] WITH(NOLOCK)
 WHERE [メーカー仕入先CD] = :shiiresakiCode
SQL;
        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindIntValue('shiiresakiCode', $this->getAspitSession()->workComCode());
        //存在チェック
        return $stmt->selectExistData();
    }

    //endregion

    //region [WTJ_未出荷一覧]／[WTJ_未出荷一覧明細]の操作関連のメソッド群
    /**
     * ワーク作成処理。
     *
     * 以下のワークテーブルを作成する。
     * ・WTJ_未出荷一覧
     * ・WTJ_未出荷一覧明細
     *
     * @param array $criteria 検索条件（画面からのリクエストデータ）
     * @return int 登録件数
     * @throws AspitDatabaseException DBエラー発生時
     * @throws AspitRecordLimitOverException 検索結果最大件数超過時
     */
    public function insertWorkTable(array $criteria): int
    {
        //-----WTJ_未出荷一覧の登録-----
        //事前削除
        $this->logger->debug('Tjf040Dao->insertWorkTable：[WTJ_未出荷一覧]ワークデータ事前削除');
        $this->deleteWorkTable($criteria['createDateTime']);
        //INSERT実行
        $this->logger->debug('Tjf040Dao->insertWorkTable：[WTJ_未出荷一覧]ワークデータ登録');
        $rowCount = $this->insertWorkByCriteria($criteria);
        // ワークデータ件数の上限オーバーチェック（マスタ単価差異指定無し）
        if ($criteria['masterTankaDifference'] === ExistsFilter::ALL && $rowCount > Tjf040Controller::MEISAI_MAX_COUNT) {
            throw new AspitRecordLimitOverException(Tjf040Controller::MEISAI_MAX_COUNT);
        }

        if ($rowCount > 0) {
            //-----WTJ_未出荷一覧明細の登録-----
            //事前削除
            $this->logger->debug('Tjf040Dao->insertWorkTable：[WTJ_未出荷一覧明細]ワークデータ事前削除');
            $this->deleteWorkMeisaiTable($criteria['createDateTime']);
            //INSERT実行
            $this->logger->debug('Tjf040Dao->insertWorkTable：[WTJ_未出荷一覧明細]ワークデータ登録');
            $this->insertWorkMeisaiTable($criteria['createDateTime']);

            //-----WTJ_未出荷一覧の更新-----
            //ﾏｽﾀ単価差異を更新
            $this->logger->debug('Tjf040Dao->insertWorkTable：[WTJ_未出荷一覧]ﾏｽﾀ単価差異更新処理');
            $this->updateMasterTankaDifference($criteria);

            //ﾏｽﾀ単価差異の有無で不要な方のデータを削除
            $this->logger->debug('Tjf040Dao->insertWorkTable：[WTJ_未出荷一覧]非対象データ削除');
            $rowCount -= $this->deleteWorkTableForMasterTankaDifference($criteria['createDateTime'], $criteria['masterTankaDifference']);
            //ワークテーブルの更新処理
            $this->logger->debug('Tjf040Dao->insertWorkTable：[WTJ_未出荷一覧]更新処理');
            $this->updateWorkRowNumberAndDenpyoInputTargetKubun($criteria['createDateTime']);

            // ワークデータ件数の上限オーバーチェック
            if ($rowCount > Tjf040Controller::MEISAI_MAX_COUNT) {
                throw new AspitRecordLimitOverException(Tjf040Controller::MEISAI_MAX_COUNT);
            }
        }
        return $rowCount;
    }

    /**
     * WTJ_未出荷一覧の事前削除
     *
     * @param string $createDateTime 作成日時
     * @throws AspitDatabaseException DBエラー発生時
     */
    private function deleteWorkTable(string $createDateTime)
    {
        //SQL構築
        $sql = <<<SQL
DELETE FROM [dbo].[WTJ_未出荷一覧]
WHERE [dbo].[WTJ_未出荷一覧].[作成日時] = :createDateTime
  AND [dbo].[WTJ_未出荷一覧].[AspitID] = :aspitId
SQL;
        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindStrValue('createDateTime', $createDateTime);
        $stmt->bindStrValue('aspitId', $this->getAspitID());
        //SQL実行
        $stmt->executeSql();
    }

    /**
     * WTJ_未出荷一覧の登録処理。
     *
     * @param array $criteria 検索条件（画面からのリクエストデータ）
     * @return int 登録件数
     * @throws AspitDatabaseException DBエラー発生時
     */
    private function insertWorkByCriteria(array $criteria): int
    {
        //セッション値の準備
        $aspitSession = $this->getAspitSession();
        $workComCode = $aspitSession->workComCode();
        $workBrcCode = $aspitSession->workBrcCode();

        //仕入先ログオン時、対象企業リストの取得
        $kigyoCodeList = [];
        if ($aspitSession->workUserType() === UserType::SHIIRE) {
            $kigyoCodeList = $this->selectTargetKigyoCodeList($workComCode, $criteria['isChoai']);
            if (count($kigyoCodeList) === 0) {
                //対象企業が存在しなければ処理を抜ける
                return 0;
            }
        }

        //軽減税率施行月度の取得
        $dao = new MControlDao($this->info);
        $result = $dao->selectData();
        $reducedTaxRateFromGetsudo = substr($result['軽減税率開始日'], 0, 7);

        //伝票種別の取得
        $denpyoShubetsuDirectKigyo = DenpyoShubetsu::DIRECT_KIGYO;

        //SQL構築
        $sql = <<<SQL
INSERT INTO [WTJ_未出荷一覧]
(
  [作成日時]
, [AspitID]
, [業者CD]
, [伝票番号]
, [発注NO]
, [出荷確定ﾌﾗｸﾞ]
, [出荷日]
, [企業CD]
, [企業名]
, [店舗CD]
, [店舗名]
, [部門CD]
, [部門名]
, [仕入先名]
, [受注金額_税抜]
, [受注金額_内税込]
, [受注金額_税込]
, [受注日]
, [自社伝票番号]
, [伝票制御区分]
, [伝票区分]
, [売上日]
, [買掛締日]
, [摘要]
, [備考]
, [ﾏｽﾀ単価差異]
, [在庫管理制御ﾌﾗｸﾞ]
, [ﾋﾟｯｷﾝｸﾞ日]
, [伝票起票]
, [配送ﾊﾟﾀｰﾝ名]
, [営業所名]
, [発注区分対象]
, [発注書兼納品書番号]
, [行番号]
, [帳合先名]
, [伝票種別]
, [受注営業所CD]
)
SELECT TOP (1000)
  :createDateTime AS [作成日時]
, :aspitId AS [AspitID]
, [S_入出荷予定伝票HF].[仕入先CD]
, [S_入出荷予定伝票HF].[企業伝票番号]
, [S_ﾄｰﾎｰ発注伝票付加情報HF].[発注NO]
, [S_入出荷予定伝票HF].[出荷確定ﾌﾗｸﾞ]
, [S_入出荷予定伝票HF].[仕入日] AS [出荷日]
, [S_入出荷予定伝票HF].[企業CD]
, [M_企業].[企業略称] AS [企業名]
, [S_入出荷予定伝票HF].[店舗CD]
, [M_店舗].[店舗名称] AS [店舗名]
, [S_入出荷予定伝票HF].[部門CD]
, [M_部門].[部門名称] AS [部門名]
, [M_企業仕入先].[仕入先略称] AS [仕入先名]
, CASE WHEN [S_入出荷予定伝票HF].[精算仕入日] < LEFT(dbo.fn_GetGetsudoHanni2(:reducedTaxRateFromGetsudo, [M_企業仕入先].[締日], 1), 10)
       THEN NULL
       ELSE CASE WHEN [S_入出荷予定伝票HF].[伝票区分] = 1
                 THEN ([S_入出荷予定伝票HF].[伝票合計金額] - [S_入出荷予定伝票ｻﾌﾞHF].[伝票内税消費税金額]) * -1
                 ELSE [S_入出荷予定伝票HF].[伝票合計金額] - [S_入出荷予定伝票ｻﾌﾞHF].[伝票内税消費税金額]
            END
  END AS [出荷金額_税抜]
, CASE WHEN [S_入出荷予定伝票HF].[精算仕入日] >= [M_企業仕入先].[計算列_新消費税計算方法開始日]
       THEN NULL
       ELSE CASE WHEN [S_入出荷予定伝票HF].[伝票区分] = 1
                 THEN [S_入出荷予定伝票HF].[伝票合計金額] * -1
                 ELSE [S_入出荷予定伝票HF].[伝票合計金額]
            END
  END AS [出荷金額_内税込]
, CASE WHEN [S_入出荷予定伝票HF].[伝票区分] = 1
       THEN ([S_入出荷予定伝票HF].[伝票合計金額] + [S_入出荷予定伝票HF].[伝票外税消費税金額]) * -1
       ELSE [S_入出荷予定伝票HF].[伝票合計金額] + [S_入出荷予定伝票HF].[伝票外税消費税金額]
  END AS [出荷金額_税込]
, [S_入出荷予定伝票HF].[発注日] AS [受注日]
, CASE WHEN [S_入出荷予定伝票HF].[更新ﾌﾗｸﾞ] <> 0
       THEN '新規'
       ELSE CASE WHEN ([S_入出荷予定伝票HF].[発注日] = '' OR [S_入出荷予定伝票HF].[発注日] IS NULL)
                   AND [S_入出荷予定伝票HF].[仕入先伝票番号] <> 0
                 THEN CONVERT(VARCHAR, [S_入出荷予定伝票HF].[仕入先伝票番号])
                 ELSE ''
            END
  END AS [自社伝票番号]
, CASE WHEN [S_入出荷予定伝票HF].[検品ﾌﾗｸﾞ] = 0
       THEN 0
       WHEN [M_企業仕入先].[伝票制御区分] <= 1
       THEN 0
       WHEN NOT EXISTS (SELECT * FROM [M_企業仕入先] WITH(NOLOCK) WHERE [仕入先CD] = :shiiresakiCode_00 AND [伝票制御区分] IN (2, 3))
       THEN 0
       WHEN [S_入出荷予定伝票HF].[伝票合計金額] + [S_入出荷予定伝票HF].[伝票外税消費税金額]
             =
            [S_仕入伝票HF].[伝票合計金額] + [S_仕入伝票HF].[伝票外税消費税金額]
           AND
            CASE WHEN [M_企業仕入先].[締日] >= RIGHT([S_入出荷予定伝票HF].[精算仕入日], 2)
                 THEN LEFT([S_入出荷予定伝票HF].[精算仕入日], 7)
                 ELSE LEFT(CONVERT(VARCHAR, DATEADD(MONTH, 1, [S_入出荷予定伝票HF].[精算仕入日]), 111), 7)
            END
             =
            CASE WHEN [M_企業仕入先].[締日] >= RIGHT([S_仕入伝票HF].[精算仕入日], 2)
                 THEN LEFT([S_仕入伝票HF].[精算仕入日], 7)
                 ELSE LEFT(CONVERT(VARCHAR, DATEADD(MONTH, 1, [S_仕入伝票HF].[精算仕入日]), 111), 7)
            END
       THEN 0
       ELSE 1
  END AS [伝票制御区分]
, [S_入出荷予定伝票HF].[伝票区分]
, [S_入出荷予定伝票HF].[精算仕入日] AS [売上日]
, ISNULL([最大買掛締].[買掛締日], '') AS [買掛締日]
, CASE WHEN [S_入出荷予定伝票HF].[摘要設定] = 1 THEN '有' ELSE '' END AS [摘要]
, [S_仕入伝票HF].[備考]
, 0 AS [ﾏｽﾀ単価差異]
, 0 AS [在庫管理制御ﾌﾗｸﾞ]
, [S_入出荷予定伝票ｻﾌﾞHF].[ﾋﾟｯｷﾝｸﾞ日]
, CASE WHEN ([S_入出荷予定伝票HF].[発注日] = '' OR [S_入出荷予定伝票HF].[発注日] IS NULL)
       THEN '新規'
       ELSE '発注'
  END AS [伝票起票]
, CASE WHEN [S_入出荷予定伝票ｻﾌﾞHF].[配送ﾊﾟﾀｰﾝCD] = 0
       THEN '基本配送'
       ELSE ISNULL([M_仕入先配送ﾊﾟﾀｰﾝ].[配送ﾊﾟﾀｰﾝ名称], '')
  END AS [配送ﾊﾟﾀｰﾝ名]
, CASE WHEN 1 <> :eigyoshoSelectFlg AND [S_入出荷予定伝票HF].[仕入先営業所CD] = :eigyoshoCode_00 THEN ''
     WHEN [S_入出荷予定伝票HF].[仕入先営業所CD] = 0 THEN '選択なし'
     ELSE [M_仕入先営業所].[営業所略称]
  END AS [営業所名]
, ISNULL([S_入出荷予定伝票ｻﾌﾞHF].[追加配送区分], 0) AS [発注区分対象]
, ISNULL([入出荷予定伝票ｻﾌﾞMF].[発注書兼納品書番号], 0) AS [発注書兼納品書番号]
, NULL AS [行番号]
, CASE WHEN :isChoai = 0 AND [S_ﾄｰﾎｰ発注伝票付加情報HF].[帳合仕入先CD] > 0
       THEN [M_仕入先].[仕入先略称]
       ELSE ''
  END AS [帳合先名]
, CASE WHEN :existDenpyoShubetsu = 1
       THEN CASE WHEN [S_ﾄｰﾎｰ発注伝票付加情報HF].[伝票種別] = {$denpyoShubetsuDirectKigyo} THEN 'お客様直送'
                 ELSE '通常'
            END
       ELSE ''
  END AS [伝票種別]
, [S_入出荷予定伝票HF].[仕入先営業所CD] AS [受注営業所CD]
FROM [S_入出荷予定伝票HF] WITH(NOLOCK)
LEFT JOIN M_仕入先営業所設定 WITH(NOLOCK)
  ON [S_入出荷予定伝票HF].[企業CD] = [M_仕入先営業所設定].[企業CD]
  AND [S_入出荷予定伝票HF].[仕入先CD] = [M_仕入先営業所設定].[仕入先CD]
  AND [S_入出荷予定伝票HF].[店舗CD] = [M_仕入先営業所設定].[店舗CD]
LEFT JOIN [S_入出荷予定伝票ｻﾌﾞHF] WITH(NOLOCK)
  ON [S_入出荷予定伝票HF].[企業CD] = [S_入出荷予定伝票ｻﾌﾞHF].[企業CD]
  AND [S_入出荷予定伝票HF].[企業伝票番号] = [S_入出荷予定伝票ｻﾌﾞHF].[企業伝票番号]
LEFT JOIN [M_企業] WITH(NOLOCK)
  ON [S_入出荷予定伝票HF].[企業CD] = [M_企業].[企業CD]
LEFT JOIN [M_店舗] WITH(NOLOCK)
  ON [S_入出荷予定伝票HF].[企業CD] = [M_店舗].[企業CD]
  AND [S_入出荷予定伝票HF].[店舗CD] = [M_店舗].[店舗CD]
LEFT JOIN [M_部門] WITH(NOLOCK)
  ON [S_入出荷予定伝票HF].[企業CD] = [M_部門].[企業CD]
  AND [S_入出荷予定伝票HF].[店舗CD] = [M_部門].[店舗CD]
  AND [S_入出荷予定伝票HF].[部門CD] = [M_部門].[部門CD]
LEFT JOIN [M_企業仕入先] WITH(NOLOCK)
  ON [S_入出荷予定伝票HF].[企業CD] = [M_企業仕入先].[企業CD]
  AND [S_入出荷予定伝票HF].[仕入先CD] = [M_企業仕入先].[仕入先CD]
LEFT JOIN (SELECT [仕入先CD],[企業CD],MAX([買掛締年月日]) AS [買掛締日] FROM [VJ_買掛締] WITH(NOLOCK) WHERE [仕入先CD] = :shiiresakiCode_01 GROUP BY [仕入先CD],[企業CD])
  AS [最大買掛締]
  ON [S_入出荷予定伝票HF].[企業CD] = [最大買掛締].[企業CD]
  AND [S_入出荷予定伝票HF].[仕入先CD] = [最大買掛締].[仕入先CD]
LEFT JOIN [S_仕入伝票HF] WITH(NOLOCK)
  ON [S_入出荷予定伝票HF].[企業CD] = [S_仕入伝票HF].[企業CD]
  AND [S_入出荷予定伝票HF].[企業伝票番号] = [S_仕入伝票HF].[企業伝票番号]
LEFT JOIN [M_仕入先配送ﾊﾟﾀｰﾝ] WITH(NOLOCK)
  ON [S_入出荷予定伝票HF].[企業CD] = [M_仕入先配送ﾊﾟﾀｰﾝ].[企業CD]
  AND [S_入出荷予定伝票HF].[仕入先CD] = [M_仕入先配送ﾊﾟﾀｰﾝ].[仕入先CD]
  AND [S_入出荷予定伝票ｻﾌﾞHF].[配送ﾊﾟﾀｰﾝCD] = [M_仕入先配送ﾊﾟﾀｰﾝ].[配送ﾊﾟﾀｰﾝCD]
LEFT JOIN [M_仕入先営業所] WITH(NOLOCK)
  ON [S_入出荷予定伝票HF].[仕入先CD] = [M_仕入先営業所].[仕入先CD]
  AND [S_入出荷予定伝票HF].[仕入先営業所CD] = [M_仕入先営業所].[営業所CD]
LEFT JOIN (
     SELECT
       [企業CD]
     , [企業伝票番号]
     , MAX([発注書兼納品書番号]) AS [発注書兼納品書番号]
     FROM [S_入出荷予定伝票ｻﾌﾞMF] WITH(NOLOCK)
     GROUP BY
       [企業CD]
     , [企業伝票番号]
) AS [入出荷予定伝票ｻﾌﾞMF]
  ON [S_入出荷予定伝票HF].[企業CD] = [入出荷予定伝票ｻﾌﾞMF].[企業CD]
  AND [S_入出荷予定伝票HF].[企業伝票番号] = [入出荷予定伝票ｻﾌﾞMF].[企業伝票番号]
LEFT JOIN [S_ﾄｰﾎｰ発注伝票付加情報HF]
  ON [S_入出荷予定伝票HF].[企業CD] = [S_ﾄｰﾎｰ発注伝票付加情報HF].[企業CD]
  AND [S_入出荷予定伝票HF].[企業伝票番号] = [S_ﾄｰﾎｰ発注伝票付加情報HF].[企業伝票番号]
LEFT JOIN [M_仕入先]
  ON [S_ﾄｰﾎｰ発注伝票付加情報HF].[帳合仕入先CD] = [M_仕入先].[仕入先CD]

SQL;

        //検索結果の最大件数
        $search = 'SELECT TOP (1000)';
        if ($criteria['masterTankaDifference'] !== ExistsFilter::ALL) {
            //マスタ単価差異指定有りの場合、全件
            $replace = 'SELECT';
        } else {
            //マスタ単価差異指定無しの場合、1000件まで
            $limitCount = Tjf040Controller::MEISAI_MAX_COUNT + 1;
            $replace = "SELECT TOP ({$limitCount})";
        }
        $sql = str_replace($search, $replace, $sql);

        //パラメータのセット（固定部分）
        $parameterInfoList = new ParameterInfoList();
        $parameterInfoList->addStrValue('createDateTime', $criteria['createDateTime']);
        $parameterInfoList->addStrValue('aspitId', $this->getAspitID());
        $parameterInfoList->addStrValue('reducedTaxRateFromGetsudo', $reducedTaxRateFromGetsudo);

        //---------------------------------------------------------
        // ここまでがINSERT～SELECT～FROM～JOIN句固定条件の部分
        // 残りの条件は後述
        //---------------------------------------------------------

        if ($aspitSession->workUserType() === UserType::HONBU) {
            //企業ユーザの場合・str_replace２カ所
            $search = '(SELECT * FROM [M_企業仕入先] WITH(NOLOCK) WHERE [仕入先CD] = :shiiresakiCode_00 AND [伝票制御区分] IN (2, 3))';
            $replace = '(SELECT * FROM [M_企業仕入先] WITH(NOLOCK) WHERE [企業CD] = :kigyoCode_00 AND [伝票制御区分] IN (2, 3))';
            $sql = str_replace($search, $replace, $sql);
            $search = '0 AS [在庫管理制御ﾌﾗｸﾞ]';
            $replace = <<<REPLACE
CASE WHEN EXISTS
(SELECT * FROM [S_入出荷予定伝票MF] WITH(NOLOCK)
 WHERE [S_入出荷予定伝票MF].[企業CD] = [S_入出荷予定伝票HF].[企業CD]
   AND [S_入出荷予定伝票MF].[企業伝票番号] = [S_入出荷予定伝票HF].[企業伝票番号]
   AND NOT EXISTS
       (SELECT * FROM [M_食材在庫情報_卸] WITH(NOLOCK)
         WHERE [M_食材在庫情報_卸].[業者CD] = [S_入出荷予定伝票HF].[仕入先CD]
         AND [M_食材在庫情報_卸].[業者食材CD] = [S_入出荷予定伝票MF].[業者食材CD]
         AND [M_食材在庫情報_卸].[企業CD] = [S_入出荷予定伝票HF].[企業CD]
         AND [M_食材在庫情報_卸].[在庫管理区分1] <> 0
       )
)
 THEN 1
 ELSE 0
 END AS [在庫管理制御ﾌﾗｸﾞ]
REPLACE;
            $sql = str_replace($search, $replace, $sql);
            $search = '(SELECT [仕入先CD],[企業CD],MAX([買掛締年月日]) AS [買掛締日] FROM [VJ_買掛締] WITH(NOLOCK) WHERE [仕入先CD] = :shiiresakiCode_01 GROUP BY [仕入先CD],[企業CD])';
            $replace = '(SELECT [仕入先CD],[企業CD],MAX([買掛締年月日]) AS [買掛締日] FROM [VJ_買掛締] WITH(NOLOCK) WHERE [企業CD] = :kigyoCode_01 GROUP BY [仕入先CD],[企業CD])';
            $sql = str_replace($search, $replace, $sql);
            $parameterInfoList->addIntValue('kigyoCode_00', $workComCode);
            $parameterInfoList->addIntValue('kigyoCode_01', $workComCode);
            $parameterInfoList->addIntValue('eigyoshoCode_00', 99999);
            $parameterInfoList->addIntValue('eigyoshoSelectFlg', 0);
            $parameterInfoList->addIntValue('existDenpyoShubetsu', 0);
            $parameterInfoList->addIntValue('isChoai', 0);
        } else {
            $parameterInfoList->addIntValue('shiiresakiCode_00', $workComCode);
            $parameterInfoList->addIntValue('shiiresakiCode_01', $workComCode);
            $parameterInfoList->addIntValue('eigyoshoCode_00', $workBrcCode);
            if ($criteria['eigyosho']) {
                $parameterInfoList->addIntValue('eigyoshoSelectFlg', 1);
            } else {
                $parameterInfoList->addIntValue('eigyoshoSelectFlg', 0);
            }
            if ($criteria['existDenpyoShubetsu']) {
                $parameterInfoList->addIntValue('existDenpyoShubetsu', 1);
            } else {
                $parameterInfoList->addIntValue('existDenpyoShubetsu', 0);
            }
            $parameterInfoList->addIntValue('isChoai', $criteria['isChoai'] ? 1 : 0);
        }

        //---------------------------------------------------------
        // WHERE句
        //---------------------------------------------------------
        if ($aspitSession->workUserType() === UserType::HONBU) {
            //企業ユーザの場合は在庫管理対象の伝票のみ表示
            $sql .= <<<PARTS
WHERE [S_入出荷予定伝票HF].[企業CD] = :kigyoCode_02
  AND EXISTS
(SELECT * FROM [S_入出荷予定伝票MF] WITH(NOLOCK)
 WHERE [S_入出荷予定伝票MF].[企業CD] = [S_入出荷予定伝票HF].[企業CD]
   AND [S_入出荷予定伝票MF].[企業伝票番号] = [S_入出荷予定伝票HF].[企業伝票番号]
   AND EXISTS
       (SELECT * FROM [M_食材在庫情報_卸] WITH(NOLOCK)
         WHERE [M_食材在庫情報_卸].[業者CD] = [S_入出荷予定伝票HF].[仕入先CD]
         AND [M_食材在庫情報_卸].[業者食材CD] = [S_入出荷予定伝票MF].[業者食材CD]
         AND [M_食材在庫情報_卸].[企業CD] = [S_入出荷予定伝票HF].[企業CD]
         AND [M_食材在庫情報_卸].[在庫管理区分1] > 0
       )
)
  AND [S_入出荷予定伝票HF].[出荷確定ﾌﾗｸﾞ] = 0
PARTS;
            $parameterInfoList->addIntValue('kigyoCode_02', $workComCode);
        } else if ($criteria['isChoai']) {
            $sql .= <<<PARTS
WHERE [S_ﾄｰﾎｰ発注伝票付加情報HF].[帳合仕入先CD] = :shiiresakiCode_02
  AND [S_入出荷予定伝票HF].[出荷確定ﾌﾗｸﾞ] = 0
PARTS;
            $parameterInfoList->addIntValue('shiiresakiCode_02', $workComCode);
        } else if ($criteria['eigyosho'] === '9999') {
            //全ての営業所を選択時
            if ($workBrcCode === '0' && $criteria['isAllEigyoshoControlable']) {
                //全営業所操作可能な営業所なしユーザの場合
                $sql .= <<<PARTS
WHERE [S_入出荷予定伝票HF].[仕入先CD] = :shiiresakiCode_02
  AND [S_入出荷予定伝票HF].[出荷確定ﾌﾗｸﾞ] = 0
PARTS;
                $parameterInfoList->addIntValue('shiiresakiCode_02', $workComCode);
            } else {
                //全営業所操作可能な営業所なしユーザではないが、発注グループ利用企業が存在する場合
                $sql .= <<<PARTS
WHERE [S_入出荷予定伝票HF].[仕入先CD] = :shiiresakiCode_02
  AND (
       [S_入出荷予定伝票HF].[仕入先営業所CD] = :eigyoshoCode_01
    OR ISNULL([M_仕入先営業所設定].[営業所CD], 0) = :eigyoshoCode_02
    OR [M_企業仕入先].[ﾄｰﾎｰ発注グループ利用フラグ] = 1
  )
  AND [S_入出荷予定伝票HF].[出荷確定ﾌﾗｸﾞ] = 0
PARTS;
                $parameterInfoList->addIntValue('shiiresakiCode_02', $workComCode);
                $parameterInfoList->addIntValue('eigyoshoCode_01', $workBrcCode);
                $parameterInfoList->addIntValue('eigyoshoCode_02', $workBrcCode);
            }
        } else {
            //営業所セレクトがない場合 または全ての営業所以外を選択時
            if ($workBrcCode === '0' && $criteria['isAllEigyoshoControlable']) {
                //全営業所操作可能な営業所なしユーザの場合
                $sql .= <<<PARTS
WHERE [S_入出荷予定伝票HF].[仕入先CD] = :shiiresakiCode_02
  AND (
       [S_入出荷予定伝票HF].[仕入先営業所CD] = :eigyoshoCode_01
    OR ISNULL([M_仕入先営業所設定].[営業所CD], 0) = :eigyoshoCode_02
  )
  AND [S_入出荷予定伝票HF].[出荷確定ﾌﾗｸﾞ] = 0
PARTS;
                $parameterInfoList->addIntValue('shiiresakiCode_02', $workComCode);
                $parameterInfoList->addIntValue('eigyoshoCode_01', $criteria['eigyosho']);
                $parameterInfoList->addIntValue('eigyoshoCode_02', $criteria['eigyosho']);
            } else if ($criteria['eigyosho'] === $workBrcCode || !$criteria['existAllEigyoshoControlFlg']) {
                //ログオン営業所と同じ営業所を選択時または営業所セレクトがない場合
                $sql .= <<<PARTS
WHERE [S_入出荷予定伝票HF].[仕入先CD] = :shiiresakiCode_02
  AND (
       [S_入出荷予定伝票HF].[仕入先営業所CD] = :eigyoshoCode_01
    OR ISNULL([M_仕入先営業所設定].[営業所CD], 0) = :eigyoshoCode_02
  )
  AND [S_入出荷予定伝票HF].[出荷確定ﾌﾗｸﾞ] = 0
PARTS;
                $parameterInfoList->addIntValue('shiiresakiCode_02', $workComCode);
                $parameterInfoList->addIntValue('eigyoshoCode_01', $workBrcCode);
                $parameterInfoList->addIntValue('eigyoshoCode_02', $workBrcCode);
            } else {
                //ログオン営業所と異なる営業所を選択時
                $sql .= <<<PARTS
WHERE [S_入出荷予定伝票HF].[仕入先CD] = :shiiresakiCode_02
  AND (
       [S_入出荷予定伝票HF].[仕入先営業所CD] = :eigyoshoCode_01
    OR ISNULL([M_仕入先営業所設定].[営業所CD], 0) = :eigyoshoCode_02
  )
  AND [M_企業仕入先].[ﾄｰﾎｰ発注グループ利用フラグ] = 1
  AND [S_入出荷予定伝票HF].[出荷確定ﾌﾗｸﾞ] = 0
PARTS;
                $parameterInfoList->addIntValue('shiiresakiCode_02', $workComCode);
                $parameterInfoList->addIntValue('eigyoshoCode_01', $criteria['eigyosho']);
                $parameterInfoList->addIntValue('eigyoshoCode_02', $criteria['eigyosho']);
            }
        }

        //日付指定
        switch ($criteria['searchDateMethod']) {
            case '1':
                // 受注日指定
                $sql .= " AND [S_入出荷予定伝票HF].[発注日] = :dateBaseDate";
                $parameterInfoList->addStrValue('dateBaseDate', $criteria['dateBaseDate']);
                break;
            case '2':
                //納品日指定
                $sql .= " AND [S_入出荷予定伝票HF].[仕入日] = :dateBaseDate";
                $parameterInfoList->addStrValue('dateBaseDate', $criteria['dateBaseDate']);
                break;
            case '3':
                //ピッキング日指定
                $sql .= " AND ISNULL([S_入出荷予定伝票ｻﾌﾞHF].[ﾋﾟｯｷﾝｸﾞ日], [S_入出荷予定伝票HF].[仕入日]) = :dateBaseDate ";
                $parameterInfoList->addStrValue('dateBaseDate', $criteria['dateBaseDate']);
                break;
            default:
                break;
        }

        //各選択コード
        if ($criteria['shiiresaki'] > '0') {
            //仕入先CDが選択無し以外の場合
            $sql .= "  AND [S_入出荷予定伝票HF].[仕入先CD] = :shiiresakiCode ";
            $parameterInfoList->addIntValue('shiiresakiCode', $criteria['shiiresaki']);
        }
        if ($criteria['kigyo'] !== '0') {
            //企業CDが選択無し以外の場合
            $sql .= "  AND [S_入出荷予定伝票HF].[企業CD] = :kigyoCode ";
            $parameterInfoList->addIntValue('kigyoCode', $criteria['kigyo']);
        } elseif ($aspitSession->workUserType() === UserType::SHIIRE) {
            //企業CDが選択無し かつ 仕入先ログオンの場合、レスポンス改善のため対象企業で絞り込む
            $kigyoCodeString = implode(',', $kigyoCodeList);
            if ($kigyoCodeString !== '') {
                $sql .= "  AND [S_入出荷予定伝票HF].[企業CD] IN ({$kigyoCodeString}) ";
            }
        }
        if ($criteria['tenpo'] !== '0') {
            //店舗CDが選択無し以外の場合
            $sql .= " AND [S_入出荷予定伝票HF].[店舗CD] = :tenpoCode ";
            $parameterInfoList->addIntValue('tenpoCode', $criteria['tenpo']);
        } else if ($aspitSession->workUserType() === UserType::SHIIRE) {
            $sql .= <<<PARTS
 AND NOT EXISTS
 (SELECT * FROM [M_仕入先ユーザ参照不可店舗] WITH(NOLOCK)
  WHERE [M_仕入先ユーザ参照不可店舗].[企業CD] = :shiiresakiCode_03
    AND [M_仕入先ユーザ参照不可店舗].[ﾕｰｻﾞID] = :userId
    AND [M_仕入先ユーザ参照不可店舗].[参照不可企業CD] = [S_入出荷予定伝票HF].[企業CD]
    AND [M_仕入先ユーザ参照不可店舗].[参照不可店舗CD] IN (0, [S_入出荷予定伝票HF].[店舗CD])
 )
PARTS;
            $parameterInfoList->addIntValue('shiiresakiCode_03', $workComCode);
            $parameterInfoList->addStrValue('userId', $aspitSession->logonUserId());
        }
        if ($criteria['kamoku'] !== '0') {
            //科目CDが選択無し以外の場合
            $sql .= " AND [S_入出荷予定伝票HF].[科目CD] = :kamokuCode ";
            $parameterInfoList->addIntValue('kamokuCode', $criteria['kamoku']);
        }
        if ($criteria['shiiresakiDeliveryPattern'] !== '-999') {
            //配送パターンCDが選択無し以外の場合
            $sql .= " AND [S_入出荷予定伝票ｻﾌﾞHF].[配送ﾊﾟﾀｰﾝCD] = :shiiresakiDeliveryPatternCode ";
            $parameterInfoList->addIntValue('shiiresakiDeliveryPatternCode', $criteria['shiiresakiDeliveryPattern']);
        }

        //伝票番号
        switch ($criteria['denpyoNoMethod']) {
            case CodeMethod::VALUE:
                if ($criteria['denpyoNoFrom'] !== '') {
                    $sql .= " AND [S_入出荷予定伝票HF].[企業伝票番号] = :denpyoNoFrom ";
                    $parameterInfoList->addIntValue('denpyoNoFrom', $criteria['denpyoNoFrom']);
                }
                break;
            case CodeMethod::RANGE:
                if ($criteria['denpyoNoFrom'] === '') {
                    $criteria['denpyoNoFrom'] = 0;
                }
                if ($criteria['denpyoNoTo'] === '') {
                    $criteria['denpyoNoTo'] = 99999999;
                }
                $sql .= " AND [S_入出荷予定伝票HF].[企業伝票番号] BETWEEN :denpyoNoFrom AND :denpyoNoTo ";
                $parameterInfoList->addIntValue('denpyoNoFrom', $criteria['denpyoNoFrom']);
                $parameterInfoList->addIntValue('denpyoNoTo', $criteria['denpyoNoTo']);
                break;
            case CodeMethod::MULTIPLE:
                if ($criteria['denpyoNoList'] !== '') {
                    $denpyoNoList = array_values(explode("\r\n", $criteria['denpyoNoList']));
                    $paramList = [];
                    foreach ($denpyoNoList as $index => $value) {
                        $prefix = str_pad((string)$index, 3, '0', STR_PAD_LEFT);
                        $paramList[] = ":denpyoNo_" . $prefix;
                        $parameterInfoList->addIntValue('denpyoNo_' . $prefix, $value);
                    }
                    $sql .= " AND [S_入出荷予定伝票HF].[企業伝票番号] IN (" . implode(', ', $paramList) . ")";
                }
                break;
        }

        //発注NO
        switch ($criteria['hacchuNoMethod']) {
            case CodeMethod::VALUE:
                if ($criteria['hacchuNoFrom'] !== '') {
                    $sql .= " AND [S_ﾄｰﾎｰ発注伝票付加情報HF].[発注NO] = :hacchuNoFrom ";
                    $parameterInfoList->addIntValue('hacchuNoFrom', $criteria['hacchuNoFrom']);
                }
                break;
            case CodeMethod::RANGE:
                if ($criteria['hacchuNoFrom'] !== '' or $criteria['hacchuNoTo'] !== '') {
                    $sql .= " AND [S_ﾄｰﾎｰ発注伝票付加情報HF].[発注NO] BETWEEN :hacchuNoFrom AND :hacchuNoTo ";
                    if ($criteria['hacchuNoFrom'] === '') {
                        $criteria['hacchuNoFrom'] = 0;
                    }
                    if ($criteria['hacchuNoTo'] === '') {
                        $criteria['hacchuNoTo'] = 99999999;
                    }
                    $parameterInfoList->addIntValue('hacchuNoFrom', $criteria['hacchuNoFrom']);
                    $parameterInfoList->addIntValue('hacchuNoTo', $criteria['hacchuNoTo']);
                }
                break;
            case CodeMethod::MULTIPLE:
                if ($criteria['hacchuNoList'] !== '') {
                    $hacchuNoList = array_values(explode("\r\n", $criteria['hacchuNoList']));
                    $paramList = [];
                    foreach ($hacchuNoList as $index => $value) {
                        $prefix = str_pad((string)$index, 3, '0', STR_PAD_LEFT);
                        $paramList[] = ":hacchuNo_" . $prefix;
                        $parameterInfoList->addIntValue('hacchuNo_' . $prefix, $value);
                    }
                    $sql .= " AND [S_ﾄｰﾎｰ発注伝票付加情報HF].[発注NO] IN (" . implode(', ', $paramList) . ")";
                }
                break;
        }

        //摘要
        switch ($criteria['existsSummary']) {
            case ExistsFilter::EXISTS:
                $sql .= " AND [S_入出荷予定伝票HF].[摘要設定] = 1 ";
                break;
            case ExistsFilter::NOT_EXISTS:
                $sql .= " AND [S_入出荷予定伝票HF].[摘要設定] = 0 ";
                break;
        }

        //備考
        switch ($criteria['existsRemarks']) {
            case ExistsFilter::EXISTS:
                if ($criteria['remarksText'] !== '') {
                    $remarksText = '';
                    //備考区分が「有」のときで備考テキストに入力があった場合、その内容で絞り込む
                    switch ($criteria['remarksMethod']) {
                        case NameMethod::FUZZY_SEARCH:
                            $sql .= " AND (ISNULL([S_仕入伝票HF].[備考], '') LIKE :remarksText) ";
                            $remarksText = $this->formatToFuzzySearch($criteria['remarksText']);
                            break;
                        case NameMethod::EXACT_MATCH:
                            $sql .= " AND (ISNULL([S_仕入伝票HF].[備考], '') = :remarksText) ";
                            $remarksText = $criteria['remarksText'];
                            break;
                        case NameMethod::FORWARD_MATCH:
                            $sql .= " AND (ISNULL([S_仕入伝票HF].[備考], '') LIKE :remarksText) ";
                            $remarksText = $this->formatToForwardMatch($criteria['remarksText']);
                            break;
                        case NameMethod::BACKWARD_MATCH:
                            $sql .= " AND (ISNULL([S_仕入伝票HF].[備考], '') LIKE :remarksText) ";
                            $remarksText = $this->formatToBackwardMatch($criteria['remarksText']);
                            break;
                    }
                    $parameterInfoList->addStrValue('remarksText', $remarksText);
                } else {
                    $sql .= " AND (ISNULL([S_仕入伝票HF].[備考], '') <> '') ";
                }
                break;
            case ExistsFilter::NOT_EXISTS:
                $sql .= " AND (ISNULL([S_仕入伝票HF].[備考], '') = '') ";
                break;
        }

        //発注区分対象
        switch ($criteria['targetHacchuKubun']) {
            case '1':
                //通常発注分
                $sql .= " AND ISNULL([S_入出荷予定伝票ｻﾌﾞHF].[追加配送区分], 0) <> 1 ";
                break;
            case '2':
                //通常締後の追加発注分のみ
                $sql .= " AND ISNULL([S_入出荷予定伝票ｻﾌﾞHF].[追加配送区分], 0) = 1 ";
                break;
        }

        //発注書兼納品書No.
        if (($criteria['hacchuNouhinNoMethod'] === CodeMethod::VALUE && $criteria['hacchuNouhinNo'] !== '')
            || ($criteria['hacchuNouhinNoMethod'] === CodeMethod::MULTIPLE && $criteria['hacchuNouhinNoList'] !== '')) {
            $sql .= /** @lang text */
                <<<PARTS
 AND EXISTS (
   SELECT *
   FROM [S_入出荷予定伝票ｻﾌﾞMF] WITH(NOLOCK)
   WHERE [S_入出荷予定伝票HF].[企業CD] = [S_入出荷予定伝票ｻﾌﾞMF].[企業CD]
     AND [S_入出荷予定伝票HF].[企業伝票番号] = [S_入出荷予定伝票ｻﾌﾞMF].[企業伝票番号]
     AND [S_入出荷予定伝票ｻﾌﾞMF].[発注書兼納品書番号] = :hacchuNouhinNo
 )
PARTS;
            switch ($criteria['hacchuNouhinNoMethod']) {
                case CodeMethod::VALUE:
                    $parameterInfoList->addStrValue('hacchuNouhinNo', $criteria['hacchuNouhinNo']);
                    break;
                case CodeMethod::MULTIPLE:
                    $hacchuOrNouhinNoList = array_values(explode("\r\n", $criteria['hacchuNouhinNoList']));
                    $paramList = [];
                    foreach ($hacchuOrNouhinNoList as $index => $value) {
                        $prefix = str_pad((string)$index, 3, '0', STR_PAD_LEFT);
                        $paramList[] = ":hacchuNouhinNo_" . $prefix;
                        $parameterInfoList->addIntValue('hacchuNouhinNo_' . $prefix, $value);
                    }
                    //INに置き換え
                    $sql = str_replace('= :hacchuNouhinNo', 'IN (' . implode(', ', $paramList) . ') ', $sql);
                    break;
            }
        }

        //締済伝票表示区分
        if ($criteria['displayShimeDenpyo'] === ExistsFilter::NOT_EXISTS) {
            //表示しない場合
            $sql .= " AND [S_入出荷予定伝票HF].[精算仕入日] > ISNULL([最大買掛締].[買掛締日], '') ";
        }

        //伝票種別
        if ($criteria['existDenpyoShubetsu'] && $criteria['denpyoShubetsu'] !== ExistsFilter::ALL) {
            $denpyoShubetsuNormal = DenpyoShubetsu::NORMAL;
            $sql .= " AND ISNULL([S_ﾄｰﾎｰ発注伝票付加情報HF].[伝票種別], {$denpyoShubetsuNormal}) = :denpyoShubetsu ";
            $parameterInfoList->addIntValue('denpyoShubetsu', $criteria['denpyoShubetsu']);
        }

        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindParameterInfoList($parameterInfoList);
        return $stmt->executeSql();
    }

    /**
     * WTJ_未出荷一覧の登録処理用に対象企業CDを抽出する
     *
     * @param string $shiiresakiCode 仕入先CD
     * @param string $isChoai        帳合仕入先フラグ
     * @return array 対象企業CDリスト
     * @throws AspitDatabaseException DBエラー発生時
     */
    private function selectTargetKigyoCodeList(string $shiiresakiCode, string $isChoai): array
    {
        //SQL構築
        if (!$isChoai) {
            $sql = <<<SQL
SELECT DISTINCT [企業CD]
  FROM [S_入出荷予定伝票HF] WITH(NOLOCK)
 WHERE [仕入先CD] = :shiiresakiCode
   AND [出荷確定ﾌﾗｸﾞ] = 0
SQL;
        } else {
            $sql = <<<SQL
SELECT DISTINCT [S_入出荷予定伝票HF].[企業CD]
  FROM [S_入出荷予定伝票HF] WITH(NOLOCK)
  LEFT JOIN [S_ﾄｰﾎｰ発注伝票付加情報HF] WITH(NOLOCK)
  ON [S_入出荷予定伝票HF].[企業CD] = [S_ﾄｰﾎｰ発注伝票付加情報HF].[企業CD]
  AND [S_入出荷予定伝票HF].[企業伝票番号] = [S_ﾄｰﾎｰ発注伝票付加情報HF].[企業伝票番号]
 WHERE [帳合仕入先CD] = :shiiresakiCode
   AND [出荷確定ﾌﾗｸﾞ] = 0
SQL;
        }
        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindIntValue('shiiresakiCode', $shiiresakiCode);
        //SQL実行
        return $stmt->selectFirstCol();
    }

    /**
     * WTJ_未出荷一覧明細の事前削除
     *
     * @param string $createDateTime 作成日時
     * @throws AspitDatabaseException DBエラー発生時
     */
    private function deleteWorkMeisaiTable(string $createDateTime)
    {
        //SQL構築
        $sql = <<<SQL
DELETE FROM [dbo].[WTJ_未出荷一覧明細]
WHERE [dbo].[WTJ_未出荷一覧明細].[作成日時] = :createDateTime
  AND [dbo].[WTJ_未出荷一覧明細].[AspitID] = :aspitId
SQL;
        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindStrValue('createDateTime', $createDateTime);
        $stmt->bindStrValue('aspitId', $this->getAspitID());
        //SQL実行
        $stmt->executeSql();
    }

    /**
     * WTJ_未出荷一覧明細の登録処理。
     *
     * @param string $createDateTime 作成日時
     * @return int 登録件数
     * @throws AspitDatabaseException DBエラー発生時
     */
    private function insertWorkMeisaiTable(string $createDateTime): int
    {
//SQL構築
        $sql = <<<SQL
INSERT INTO [WTJ_未出荷一覧明細]
(
  [作成日時]
, [AspitID]
, [業者CD]
, [伝票番号]
, [発注NO]
, [企業CD]
, [店舗CD]
, [出荷日]
, [行番号]
, [企業食材CD]
, [業者食材CD]
, [仕入単価]
, [店舗仕入単価]
, [伝票明細入力対象区分]
, [消費税区分]
, [消費税率区分]
, [明細備考]
)
SELECT
  [WTJ_未出荷一覧].[作成日時]
, [WTJ_未出荷一覧].[AspitID]
, [WTJ_未出荷一覧].[業者CD]
, [WTJ_未出荷一覧].[伝票番号]
, [WTJ_未出荷一覧].[発注NO]
, [WTJ_未出荷一覧].[企業CD]
, [WTJ_未出荷一覧].[店舗CD]
, [WTJ_未出荷一覧].[出荷日]
, [S_入出荷予定伝票MF].[行番号]
, [S_入出荷予定伝票MF].[企業食材CD]
, [S_入出荷予定伝票MF].[業者食材CD]
, [S_入出荷予定伝票MF].[仕入単価]
, [S_入出荷予定伝票MF].[店舗仕入単価]
, IsNull([M_業者企業食材].[伝票明細入力対象区分], 0)
, [S_入出荷予定伝票MF].[消費税区分]
, [S_入出荷予定伝票MF].[消費税率区分]
, [S_伝票明細備考].[明細備考]
FROM [WTJ_未出荷一覧] WITH(NOLOCK)
LEFT JOIN [S_入出荷予定伝票MF] WITH(NOLOCK)
  ON [S_入出荷予定伝票MF].[企業CD] = [WTJ_未出荷一覧].[企業CD]
  AND [S_入出荷予定伝票MF].[企業伝票番号] = [WTJ_未出荷一覧].[伝票番号]
LEFT JOIN [S_伝票明細備考] WITH(NOLOCK)
  ON [S_伝票明細備考].[企業CD] = [S_入出荷予定伝票MF].[企業CD]
  AND [S_伝票明細備考].[企業伝票番号] = [S_入出荷予定伝票MF].[企業伝票番号]
  AND [S_伝票明細備考].[行番号] = [S_入出荷予定伝票MF].[行番号]
LEFT JOIN [M_業者企業食材] WITH(NOLOCK)
  ON [M_業者企業食材].[企業CD] = [WTJ_未出荷一覧].[企業CD]
  AND [M_業者企業食材].[業者CD] = [WTJ_未出荷一覧].[業者CD]
  AND [M_業者企業食材].[業者食材CD] = [S_入出荷予定伝票MF].[業者食材CD]
  AND [M_業者企業食材].[企業食材CD] = [S_入出荷予定伝票MF].[企業食材CD]
WHERE [WTJ_未出荷一覧].[作成日時] = :createDateTime
  AND [WTJ_未出荷一覧].[AspitID] = :aspitId
SQL;
//プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindStrValue('createDateTime', $createDateTime);
        $stmt->bindStrValue('aspitId', $this->getAspitID());
        //SQL実行
        return $stmt->executeSql();
    }

    /**
     * [WTJ_未出荷一覧].[ﾏｽﾀ単価差異]更新処理。
     * ※企業CD単位のループ実行でタイムアウトが発生した場合はその企業CDでリトライ処理を行う
     *
     * @param array $criteria 検索条件（画面からのリクエストデータ）
     * @throws AspitDatabaseException DBエラー発生時
     */
    private function updateMasterTankaDifference(array $criteria)
    {
        //-------------------------------------------------------------
        // マスタ単価差異があるとみなす条件は・・・以下のいずれかが成立する時
        // ・単価（[入出荷予定伝票MF].[仕入単価]）が食材マスタ単価と異なる場合
        //   （※ただし相場品の場合を除く）
        // ・店舗単価（[入出荷予定伝票MF].[店舗仕入単価]）が食材マスタ店舗単価と異なる場合
        //   （※ただし相場品の場合を除く）
        //   （※ただし[店舗仕入単価設定区分]が1:業者閲覧不可の場合を除く（企業ユーザの場合は除外））
        // ・消費税区分（[入出荷予定伝票MF].[消費税区分]）が食材マスタ設定値と異なる場合
        // ・消費税率区分（[入出荷予定伝票MF].[消費税率区分]）が食材マスタ設定値と異なる場合（軽減税率開始後）
        // ※いずれも食材マスタ値は[出荷日]基準で新旧加味
        // ※店舗毎単価の使用有無も加味する
        //-------------------------------------------------------------

        //軽減税率施行日の取得
        $dao = new MControlDao($this->info);
        $criteria += ['reducedTaxRateDate' => $dao->selectData()['軽減税率開始日']];

        //SQL構築
        $sql = <<<SQL
UPDATE [WTJ_未出荷一覧] SET
  [ﾏｽﾀ単価差異] = 1
WHERE [作成日時] = :createDateTime_01
  AND [AspitID] = :aspitId_01
  AND EXISTS (
        SELECT * FROM (SELECT * FROM [WTJ_未出荷一覧明細] WITH(NOLOCK) WHERE [作成日時] = :createDateTime_02 AND [AspitID] = :aspitId_02)
                 AS [WTJ_未出荷一覧明細]
        LEFT JOIN (
          SELECT * FROM (SELECT 0 AS 企業CD, 0 AS 企業食材CD, 0 AS 店舗CD, 0 AS 仕入先CD, '' AS 開始日, '' AS 終了日, 0 AS 相場品区分, '' AS 新単価開始日, 0 AS 本部旧売価, 0 AS 本部新売価, 0 AS 店舗売価, 0 AS 店舗単価適用ﾌﾗｸﾞ, 0 AS 消費税区分, 0 AS 新消費税区分, 0 AS 消費税率区分, '' 新消費税区分開始日)
                   AS [店舗使用食材一覧]
          WHERE [仕入先CD] = :shiiresakiCode
        ) AS [店舗使用食材一覧]
          ON [店舗使用食材一覧].[企業CD] = [WTJ_未出荷一覧明細].[企業CD]
          AND [店舗使用食材一覧].[店舗CD] = [WTJ_未出荷一覧明細].[店舗CD]
          AND [店舗使用食材一覧].[仕入先CD] = [WTJ_未出荷一覧明細].[業者CD]
          AND [店舗使用食材一覧].[企業食材CD] = [WTJ_未出荷一覧明細].[企業食材CD]
          AND [店舗使用食材一覧].[開始日] <= [WTJ_未出荷一覧明細].[出荷日]
          AND [店舗使用食材一覧].[終了日] > [WTJ_未出荷一覧明細].[出荷日]
        LEFT JOIN [M_企業仕入先] WITH(NOLOCK)
          ON [WTJ_未出荷一覧明細].[企業CD] = [M_企業仕入先].[企業CD]
          AND [WTJ_未出荷一覧明細].[業者CD] = [M_企業仕入先].[仕入先CD]
        WHERE [WTJ_未出荷一覧明細].[作成日時] = [WTJ_未出荷一覧].[作成日時]
          AND [WTJ_未出荷一覧明細].[AspitID] = [WTJ_未出荷一覧].[AspitID]
          AND [WTJ_未出荷一覧明細].[業者CD] = [WTJ_未出荷一覧].[業者CD]
          AND [WTJ_未出荷一覧明細].[伝票番号] = [WTJ_未出荷一覧].[伝票番号]
          AND [WTJ_未出荷一覧明細].[企業CD] = [WTJ_未出荷一覧].[企業CD]
          AND
          (
              (
                  [店舗使用食材一覧].[相場品区分] <> 2
                  AND (
                      CASE WHEN [店舗使用食材一覧].[店舗毎単価使用区分] = 1 AND ISNULL([店舗使用食材一覧].[適用開始日_店舗毎], '') <> ''
                      AND [店舗使用食材一覧].[適用開始日_店舗毎] <= [WTJ_未出荷一覧明細].[出荷日] AND [WTJ_未出荷一覧明細].[出荷日] <= [店舗使用食材一覧].[適用終了日_店舗毎]
                          THEN CASE WHEN [店舗使用食材一覧].[新単価開始日_店舗毎] <= [WTJ_未出荷一覧明細].[出荷日]
                              THEN [店舗使用食材一覧].[本部新売価_店舗毎]
                              ELSE [店舗使用食材一覧].[本部旧売価_店舗毎]
                              END
                          ELSE CASE WHEN [店舗使用食材一覧].[新単価開始日] <= [WTJ_未出荷一覧明細].[出荷日]
                              THEN [店舗使用食材一覧].[本部新売価]
                              ELSE [店舗使用食材一覧].[本部旧売価]
                              END
                          END
                  ) <> [WTJ_未出荷一覧明細].[仕入単価]
              )
            OR
              (
                  [店舗使用食材一覧].[相場品区分] <> 2
                  AND (
                      CASE WHEN [店舗使用食材一覧].[店舗毎単価使用区分] = 1 AND ISNULL([店舗使用食材一覧].[適用開始日_店舗毎], '') <> ''
                      AND [店舗使用食材一覧].[適用開始日_店舗毎] <= [WTJ_未出荷一覧明細].[出荷日] AND [WTJ_未出荷一覧明細].[出荷日] <= [店舗使用食材一覧].[適用終了日_店舗毎]
                          THEN 店舗売価_店舗毎
                          ELSE [店舗使用食材一覧].[店舗売価]
                          END
                  ) <> [WTJ_未出荷一覧明細].[店舗仕入単価]
                  AND ISNULL([M_企業仕入先].[店舗仕入単価設定区分], 0) <> 1
              )
            OR
              (
                  [WTJ_未出荷一覧明細].[消費税区分]
                  <> CASE WHEN ISNULL([店舗使用食材一覧].[新消費税区分開始日], '9999/99/99') > [WTJ_未出荷一覧明細].[出荷日]
                     THEN [店舗使用食材一覧].[消費税区分]
                     ELSE [店舗使用食材一覧].[新消費税区分]
                     END
              )
            OR
              (
                  [WTJ_未出荷一覧明細].[出荷日] >= :reducedTaxRateDate AND [店舗使用食材一覧].[消費税率区分] <> [WTJ_未出荷一覧明細].[消費税率区分]
              )
          )
  )
SQL;
        $aspitSession = $this->getAspitSession();

        if ($aspitSession->workUserType() === UserType::SHIIRE) {
            //WTJ_未出荷一覧に登録された企業CDを抽出する
            $kigyoCodeList = $this->selectWorkKigyoCodeList($criteria['createDateTime']);
            //SQLに企業CD条件を追加
            $sql .= 'AND [企業CD] = :kigyoCode';
        } else {
            $kigyoCodeList[] = $criteria['kigyo'];
        }

        if ($criteria['kigyo'] === "0") {
            //「企業名」条件で「全ての企業」を選んだ場合、店舗CDは0固定（「全ての店舗」固定）
            $tenpoCode = "0";
        } else {
            //「企業名」条件の選択あり
            $tenpoCode = $criteria['tenpo'];
        }

        $baseSql = $sql;
        //企業ユーザーでのログインの場合、繰り返しは一度のみとなる
        foreach ($kigyoCodeList as $index => $kigyoCode) {
            //置換前のSQLに戻す
            $sql = $baseSql;

            //サブクエリの生成
            $replaceSql = $this->getTenpoUsableShokuzaiSubQuery($kigyoCode, $tenpoCode, [
                'kigyo'      => true,
                'shiiresaki' => true,
                'baika'      => true,
                'perTenpo'   => true,
            ]);
            $sql = str_replace("SELECT 0 AS 企業CD, 0 AS 企業食材CD, 0 AS 店舗CD, 0 AS 仕入先CD, '' AS 開始日, '' AS 終了日, 0 AS 相場品区分, '' AS 新単価開始日, 0 AS 本部旧売価, 0 AS 本部新売価, 0 AS 店舗売価, 0 AS 店舗単価適用ﾌﾗｸﾞ, 0 AS 消費税区分, 0 AS 新消費税区分, 0 AS 消費税率区分, '' 新消費税区分開始日", $replaceSql, $sql);
            $sql = str_replace('店舗売価_店舗毎', $this->getTenpoBaikaPerTenpoByCode($kigyoCode, $tenpoCode, '店舗使用食材一覧', '[WTJ_未出荷一覧明細].[出荷日]'), $sql);

            if ($aspitSession->workUserType() === UserType::HONBU) {
                //企業ユーザの場合
                $sql = str_replace('[仕入先CD] = :shiiresakiCode', '[企業CD] = :kigyoCode', $sql);
                $sql = str_replace('AND ISNULL([M_企業仕入先].[店舗仕入単価設定区分], 0) <> 1', '', $sql);
            }

            //プリペアドステートメント
            if ($index === array_key_first($kigyoCodeList)) {
                $stmt = $this->prepare($sql);
            } else {
                //2企業目以降はrecompileOptionを1に設定し、SQLの末尾にOPTION(RECOMPILE)を付与しない
                $stmt = $this->prepare($sql, 0, RecompileOption::NONE);
            }

            $stmt->bindStrValue('createDateTime_01', $criteria['createDateTime']);
            $stmt->bindStrValue('aspitId_01', $this->getAspitID());
            $stmt->bindStrValue('createDateTime_02', $criteria['createDateTime']);
            $stmt->bindStrValue('aspitId_02', $this->getAspitID());
            $stmt->bindStrValue('reducedTaxRateDate', $criteria['reducedTaxRateDate']);
            if ($aspitSession->workUserType() === UserType::HONBU) {
                $stmt->bindIntValue('kigyoCode', $aspitSession->workComCode());
            } else {
                $stmt->bindIntValue('shiiresakiCode', $aspitSession->workComCode());
                $stmt->bindIntValue('kigyoCode', $kigyoCode);
            }
            //更新処理
            try {
                $stmt->executeSql();
            } catch (AspitPDOException $pdoEx) {
                //タイムアウトが発生した場合は処理方法を変更してリトライ
                if ($pdoEx->getCode() === CODE_SQL_TIMEOUT) {
                    $this->logger->error("Tjf040Dao->updateMasterTankaDifference：タイムアウトが発生したためリトライを実行", $pdoEx);
                    $kigyoCode = $aspitSession->workUserType() === UserType::SHIIRE ? $kigyoCode : $aspitSession->workComCode();
                    $this->retryUpdateMasterTankaDifference($criteria, $kigyoCode, $tenpoCode);
                } else {
                    throw $pdoEx;
                }
            }

        }
    }

    /**
     * WTJ_未出荷一覧の企業CDを抽出する
     *
     * @param string $createDateTime 作成日時
     * @return array 対象企業CDリスト
     * @throws AspitDatabaseException DBエラー発生時
     */
    private function selectWorkKigyoCodeList(string $createDateTime): array
    {
        //SQL構築
        $sql = <<<SQL
SELECT DISTINCT [企業CD]
  FROM [WTJ_未出荷一覧] WITH(NOLOCK)
WHERE [作成日時] = :createDateTime
  AND [AspitID] = :aspitId
SQL;
        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindStrValue('createDateTime', $createDateTime);
        $stmt->bindStrValue('aspitId', $this->getAspitID());

        //SQL実行
        return $stmt->selectFirstCol();
    }

    /**
     * [WTJ_未出荷一覧].[ﾏｽﾀ単価差異]更新処理。
     * ※updateMasterTankaDifference()のタイムアウトエラーによるリトライ処理発生時のみ使用
     *
     * @param array  $criteria  検索条件（画面からのリクエストデータ）
     * @param string $kigyoCode 企業CD
     * @param string $tenpoCode 店舗CD
     * @throws AspitDatabaseException DBエラー発生時
     */
    private function retryUpdateMasterTankaDifference(array $criteria, string $kigyoCode, string $tenpoCode)
    {
        $this->updateWorkShokuzaiInfo_retry($criteria, $kigyoCode, $tenpoCode);
        $this->updateMasterTankaDifference_retry($criteria, $kigyoCode);
    }

    /**
     * [WTJ_未出荷一覧明細]の食材情報項目を更新する。
     * ※タイムアウトエラーによるリトライ発生時のみ使用
     * 企業CD単位での処理
     *
     * @param array  $criteria  検索条件（画面からのリクエストデータ）
     * @param string $kigyoCode 企業CD
     * @param string $tenpoCode 店舗CD
     * @throws AspitDatabaseException DBエラー発生時
     */
    private function updateWorkShokuzaiInfo_retry(array $criteria, string $kigyoCode, string $tenpoCode)
    {

//SQL構築
        $sql = <<<SQL
UPDATE [WTJ_未出荷一覧明細] SET
  [伝票明細入力対象区分] = IsNull([店舗使用食材一覧].[伝票明細入力対象区分], 0)
, [業者企業食材_相場品区分] = [店舗使用食材一覧].[相場品区分]
, [本部売価] =
    CASE WHEN [店舗使用食材一覧].[店舗毎単価使用区分] = 1
        AND ISNULL([店舗使用食材一覧].[適用開始日_店舗毎], '') <> ''
        AND [店舗使用食材一覧].[適用開始日_店舗毎] <= [WTJ_未出荷一覧明細].[出荷日]
        AND [WTJ_未出荷一覧明細].[出荷日] <= [店舗使用食材一覧].[適用終了日_店舗毎]
    THEN CASE WHEN [店舗使用食材一覧].[新単価開始日_店舗毎] <= [WTJ_未出荷一覧明細].[出荷日]
        THEN [店舗使用食材一覧].[本部新売価_店舗毎]
        ELSE [店舗使用食材一覧].[本部旧売価_店舗毎]
        END
    ELSE CASE WHEN [店舗使用食材一覧].[新単価開始日] <= [WTJ_未出荷一覧明細].[出荷日]
        THEN [店舗使用食材一覧].[本部新売価]
        ELSE [店舗使用食材一覧].[本部旧売価]
        END
    END
, [店舗売価] =
    CASE WHEN [店舗使用食材一覧].[店舗毎単価使用区分] = 1
        AND ISNULL([店舗使用食材一覧].[適用開始日_店舗毎], '') <> ''
        AND [店舗使用食材一覧].[適用開始日_店舗毎] <= [WTJ_未出荷一覧明細].[出荷日]
        AND [WTJ_未出荷一覧明細].[出荷日] <= [店舗使用食材一覧].[適用終了日_店舗毎]
    THEN [店舗売価_店舗毎]
    ELSE [店舗使用食材一覧].[店舗売価]
    END
, [業者企業食材_消費税区分] =
    CASE WHEN ISNULL([店舗使用食材一覧].[新消費税区分開始日], '9999/99/99') > [WTJ_未出荷一覧明細].[出荷日]
        THEN [店舗使用食材一覧].[消費税区分]
        ELSE [店舗使用食材一覧].[新消費税区分]
    END
, [業者企業食材_消費税率区分] = [店舗使用食材一覧].[消費税率区分]
FROM [WTJ_未出荷一覧明細] WITH(NOLOCK)
LEFT JOIN (SELECT 0 AS 企業CD, 0 AS 企業食材CD, 0 AS 店舗CD, 0 AS 仕入先CD, '' AS 開始日, '' AS 終了日, 0 AS 相場品区分, '' AS 新単価開始日, 0 AS 本部旧売価, 0 AS 本部新売価, 0 AS 店舗売価, 0 AS 店舗単価適用ﾌﾗｸﾞ, 0 AS 消費税区分, 0 AS 新消費税区分, 0 AS 消費税率区分, '' 新消費税区分開始日, 0 AS 店舗毎単価使用区分, '' AS 適用開始日_店舗毎, '' AS 適用終了日_店舗毎, '' AS 新単価開始日_店舗毎, 0 AS 本部旧売価_店舗毎, 0 AS 本部新売価_店舗毎, 0 AS 店舗売価_店舗毎, 0 AS 伝票明細入力対象区分
) AS [店舗使用食材一覧]
  ON [店舗使用食材一覧].[企業CD] = :kigyoCode_1
  AND [店舗使用食材一覧].[企業CD] = [WTJ_未出荷一覧明細].[企業CD]
  AND [店舗使用食材一覧].[店舗CD] = [WTJ_未出荷一覧明細].[店舗CD]
  AND [店舗使用食材一覧].[仕入先CD] = [WTJ_未出荷一覧明細].[業者CD]
  AND [店舗使用食材一覧].[企業食材CD] = [WTJ_未出荷一覧明細].[企業食材CD]
  AND [店舗使用食材一覧].[開始日] <= [WTJ_未出荷一覧明細].[出荷日]
  AND [店舗使用食材一覧].[終了日] > [WTJ_未出荷一覧明細].[出荷日]
WHERE
    [WTJ_未出荷一覧明細].[作成日時] = :createDateTime
    AND [WTJ_未出荷一覧明細].[AspitID] = :aspitId
    AND [WTJ_未出荷一覧明細].[企業CD] = :kigyoCode_2
SQL;

        //サブクエリの生成
        $replaceSql = $this->getTenpoUsableShokuzaiSubQuery($criteria['kigyo'], $criteria['tenpo'], [
            'kigyo'      => true,
            'shiiresaki' => true,
            'baika'      => true,
            'perTenpo'   => true,
        ]);
        $sql = str_replace("SELECT 0 AS 企業CD, 0 AS 企業食材CD, 0 AS 店舗CD, 0 AS 仕入先CD, '' AS 開始日, '' AS 終了日, 0 AS 相場品区分, '' AS 新単価開始日, 0 AS 本部旧売価, 0 AS 本部新売価, 0 AS 店舗売価, 0 AS 店舗単価適用ﾌﾗｸﾞ, 0 AS 消費税区分, 0 AS 新消費税区分, 0 AS 消費税率区分, '' 新消費税区分開始日, 0 AS 店舗毎単価使用区分, '' AS 適用開始日_店舗毎, '' AS 適用終了日_店舗毎, '' AS 新単価開始日_店舗毎, 0 AS 本部旧売価_店舗毎, 0 AS 本部新売価_店舗毎, 0 AS 店舗売価_店舗毎, 0 AS 伝票明細入力対象区分", $replaceSql, $sql);
        $sql = str_replace('[店舗売価_店舗毎]', $this->getTenpoBaikaPerTenpoByCode($kigyoCode, $tenpoCode, '店舗使用食材一覧', '[WTJ_未出荷一覧明細].[出荷日]'), $sql);

        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindStrValue('createDateTime', $criteria['createDateTime']);
        $stmt->bindStrValue('aspitId', $this->getAspitID());
        $stmt->bindIntValue('kigyoCode_1', $kigyoCode);
        $stmt->bindIntValue('kigyoCode_2', $kigyoCode);
        //SQL実行
        $stmt->executeSql();
    }

    /**
     * [WTJ_未出荷一覧].[ﾏｽﾀ単価差異]更新処理。
     * ※タイムアウトエラーによるリトライ発生時のみ使用
     * 企業CD単位での処理
     *
     * @param array  $criteria  検索条件（画面からのリクエストデータ）
     * @param string $kigyoCode 企業CD
     * @throws AspitDatabaseException DBエラー発生時
     */
    private function updateMasterTankaDifference_retry(array $criteria, string $kigyoCode)
    {

        //SQL構築
        $sql = <<<SQL
UPDATE [WTJ_未出荷一覧]
SET [ﾏｽﾀ単価差異] = 1
WHERE [作成日時] = :createDateTime_1
AND [AspitID] = :aspitId_1
AND [企業CD] = :kigyoCode_1
AND EXISTS (
    SELECT *
    FROM [WTJ_未出荷一覧明細] WITH (NOLOCK)
    LEFT JOIN [M_企業仕入先] WITH (NOLOCK)
    ON [WTJ_未出荷一覧明細].[企業CD] = [M_企業仕入先].[企業CD]
    AND [WTJ_未出荷一覧明細].[業者CD] = [M_企業仕入先].[仕入先CD]
    WHERE [WTJ_未出荷一覧明細].[作成日時] = :createDateTime_2
      AND [WTJ_未出荷一覧明細].[AspitID] = :aspitId_2
      AND [WTJ_未出荷一覧明細].[企業CD] = :kigyoCode_2
      AND (
          ([WTJ_未出荷一覧明細].[業者企業食材_相場品区分] <> 2 AND [WTJ_未出荷一覧明細].[本部売価] <> [WTJ_未出荷一覧明細].[仕入単価])
          OR ([WTJ_未出荷一覧明細].[業者企業食材_相場品区分] <> 2
              AND [WTJ_未出荷一覧明細].[店舗売価] <> [WTJ_未出荷一覧明細].[店舗仕入単価]
              AND ISNULL([M_企業仕入先].[店舗仕入単価設定区分], 0) <> 1)
          OR [WTJ_未出荷一覧明細].[業者企業食材_消費税区分] <> [WTJ_未出荷一覧明細].[消費税区分]
          OR ([WTJ_未出荷一覧明細].[出荷日] >= :reducedTaxRateDate AND [WTJ_未出荷一覧明細].[業者企業食材_消費税率区分] <> [WTJ_未出荷一覧明細].[消費税率区分])
      )
      AND [WTJ_未出荷一覧明細].[作成日時] = [WTJ_未出荷一覧].[作成日時]
      AND [WTJ_未出荷一覧明細].[AspitID] = [WTJ_未出荷一覧].[AspitID]
      AND [WTJ_未出荷一覧明細].[業者CD] = [WTJ_未出荷一覧].[業者CD]
      AND [WTJ_未出荷一覧明細].[伝票番号] = [WTJ_未出荷一覧].[伝票番号]
      AND [WTJ_未出荷一覧明細].[企業CD] = [WTJ_未出荷一覧].[企業CD]
)
SQL;
        if ($this->getAspitSession()->workUserType() === UserType::HONBU) {
            //企業ユーザの場合
            $sql = str_replace('AND ISNULL([M_企業仕入先].[店舗仕入単価設定区分], 0) <> 1', '', $sql);
        }

        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindStrValue('createDateTime_1', $criteria['createDateTime']);
        $stmt->bindStrValue('aspitId_1', $this->getAspitID());
        $stmt->bindStrValue('createDateTime_2', $criteria['createDateTime']);
        $stmt->bindStrValue('aspitId_2', $this->getAspitID());
        $stmt->bindIntValue('kigyoCode_1', $kigyoCode);
        $stmt->bindIntValue('kigyoCode_2', $kigyoCode);
        $stmt->bindStrValue('reducedTaxRateDate', $criteria['reducedTaxRateDate']);

        //SQL実行
        $stmt->executeSql();
    }

    /**
     * 検索条件：ﾏｽﾀ単価差異　の選択値ではない方のデータ削除処理。
     *
     * @param string $createDateTime        作成日時
     * @param string $masterTankaDifference 検索条件：ﾏｽﾀ単価差異
     * @return int 削除された行数
     * @throws AspitDatabaseException DBエラー発生時
     */
    private function deleteWorkTableForMasterTankaDifference(string $createDateTime, string $masterTankaDifference): int
    {
        if ($masterTankaDifference !== ExistsFilter::ALL) {
            //有 or 無 のどちらかを削除
            //SQL構築
            $sql = <<<SQL
DELETE FROM [dbo].[WTJ_未出荷一覧]
WHERE [dbo].[WTJ_未出荷一覧].[作成日時] = :createDateTime
  AND [dbo].[WTJ_未出荷一覧].[AspitID] = :aspitId
SQL;

            if ($masterTankaDifference === ExistsFilter::EXISTS) {
                //「有」なら「無」データが対象
                $sql .= " AND [dbo].[WTJ_未出荷一覧].[ﾏｽﾀ単価差異] = 0 ";
            } else {
                //「無」なら「有」データが対象
                $sql .= " AND [dbo].[WTJ_未出荷一覧].[ﾏｽﾀ単価差異] = 1 ";
            }
            //プリペアドステートメント
            $stmt = $this->prepare($sql);
            $stmt->bindStrValue('createDateTime', $createDateTime);
            $stmt->bindStrValue('aspitId', $this->getAspitID());
            //SQL実行
            return $stmt->executeSql();
        } else {
            //「全て」なら削除処理はしない
            return 0;
        }
    }

    /**
     * ワークテーブルの更新処理。
     *
     * ・伝票明細入力対象区分
     * ・行番号
     *
     * @param string $createDateTime 作成日時
     * @throws AspitDatabaseException DBエラー発生時
     */
    private function updateWorkRowNumberAndDenpyoInputTargetKubun(string $createDateTime)
    {
        //SQL構築
        $sql = <<<SQL
UPDATE [WTJ_未出荷一覧] SET
  [伝票明細入力必須ﾌﾗｸﾞ] = CASE WHEN [未出荷一覧明細].[伝票明細入力必須] > 0 THEN 1 ELSE 0 END
, [行番号] = [TMP].[行番号]
FROM
( SELECT
    [WTJ_未出荷一覧].[作成日時]
  , [WTJ_未出荷一覧].[AspitID]
  , [WTJ_未出荷一覧].[業者CD]
  , [WTJ_未出荷一覧].[出荷日]
  , [WTJ_未出荷一覧].[企業CD]
  , [WTJ_未出荷一覧].[店舗CD]
  , [WTJ_未出荷一覧].[部門CD]
  , [WTJ_未出荷一覧].[伝票番号]
  , ROW_NUMBER() OVER
    ( ORDER BY
        [WTJ_未出荷一覧].[出荷日]
      , [WTJ_未出荷一覧].[企業CD]
      , [WTJ_未出荷一覧].[店舗CD]
      , [WTJ_未出荷一覧].[部門CD]
      , [WTJ_未出荷一覧].[伝票番号]
    ) AS [行番号]
  FROM [WTJ_未出荷一覧] WITH(NOLOCK)
  WHERE [WTJ_未出荷一覧].[作成日時] = :createDateTime_01
    AND [WTJ_未出荷一覧].[AspitID] = :aspitId_01
) AS [TMP]
LEFT HASH JOIN (
    SELECT
      [作成日時]
    , [AspitID]
    , [WTJ_未出荷一覧明細].[企業CD]
    , [伝票番号]
    , COUNT(
        CASE WHEN ISNULL([伝票明細入力対象区分], 0) = 1
             THEN CASE WHEN [WTJ_未出荷一覧明細].[明細備考] > '' THEN NULL ELSE 1 END
             ELSE NULL
        END
      ) AS [伝票明細入力必須]
    FROM [WTJ_未出荷一覧明細] WITH(NOLOCK)
  WHERE [WTJ_未出荷一覧明細].[作成日時] = :createDateTime_02
    AND [WTJ_未出荷一覧明細].[AspitID] = :aspitId_02
	GROUP BY
	  [作成日時]
	, [AspitID]
	, [WTJ_未出荷一覧明細].[企業CD]
	, [伝票番号]
) AS [未出荷一覧明細]
  ON [TMP].[作成日時] = [未出荷一覧明細].[作成日時]
  AND [TMP].[AspitID] = [未出荷一覧明細].[AspitID]
  AND [TMP].[企業CD] = [未出荷一覧明細].[企業CD]
  AND [TMP].[伝票番号] = [未出荷一覧明細].[伝票番号]
WHERE [TMP].[作成日時] = [WTJ_未出荷一覧].[作成日時]
  AND [TMP].[AspitID] = [WTJ_未出荷一覧].[AspitID]
  AND [TMP].[業者CD] = [WTJ_未出荷一覧].[業者CD]
  AND [TMP].[出荷日] = [WTJ_未出荷一覧].[出荷日]
  AND [TMP].[企業CD] = [WTJ_未出荷一覧].[企業CD]
  AND [TMP].[店舗CD] = [WTJ_未出荷一覧].[店舗CD]
  AND [TMP].[部門CD] = [WTJ_未出荷一覧].[部門CD]
  AND [TMP].[伝票番号] = [WTJ_未出荷一覧].[伝票番号]
SQL;

        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindStrValue('createDateTime_01', $createDateTime);
        $stmt->bindStrValue('aspitId_01', $this->getAspitID());
        $stmt->bindStrValue('createDateTime_02', $createDateTime);
        $stmt->bindStrValue('aspitId_02', $this->getAspitID());
        //更新処理
        $stmt->executeSql();
    }

    /**
     * 明細データ取得処理（ページネーションあり）。
     *
     * @param string     $createDateTime 作成日時
     * @param PagingItem $pagingData     ページネーション用
     * @return PagingItem 検索結果
     * @throws AspitDatabaseException DBエラー発生時
     */
    public function selectSearchMeisai(string $createDateTime, PagingItem $pagingData): PagingItem
    {
        //SQL構築(件数取得)
        $sql = <<<SQL
SELECT
 COUNT(*) AS 件数
 FROM [WTJ_未出荷一覧] WITH(NOLOCK)
 WHERE [作成日時] = :createDateTime
 AND [AspitID] = :aspitId
 AND [行番号] > 0
SQL;
        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindStrValue('createDateTime', $createDateTime);
        $stmt->bindStrValue('aspitId', $this->getAspitID());
        try {
            //集約結果取得
            $pagingData->total = $stmt->selectCaluculateFirst();
        } catch (AspitNoRecordException $e) {
            throw new AspitDatabaseUnexpectedException();
        }
        if ($pagingData->total === 0) {
            return $pagingData;
        }

        //SQL構築(表示用リスト取得)
        $sql = <<<SQL
SELECT
  [業者CD]
, [作成日時]
, [AspitID]
, [伝票番号]
, [発注NO]
, [出荷確定ﾌﾗｸﾞ]
, [出荷日]
, [企業CD]
, [企業名]
, [店舗CD]
, [店舗名]
, [部門CD]
, [部門名]
, [受注金額_税抜] AS [伝票金額_税抜]
, [受注金額_内税込] AS [伝票金額_内税込]
, [受注金額_税込] AS [伝票金額_税込]
, [受注日]
, [自社伝票番号]
, [伝票区分]
, [伝票制御区分]
, [売上日]
, [買掛締日]
, [摘要]
, [備考]
, [ﾏｽﾀ単価差異]
, [在庫管理制御ﾌﾗｸﾞ]
, [仕入先名]
, [ﾋﾟｯｷﾝｸﾞ日]
, [伝票起票]
, [配送ﾊﾟﾀｰﾝ名]
, [営業所名]
, [発注区分対象]
, [発注書兼納品書番号]
, [伝票明細入力必須ﾌﾗｸﾞ]
, CASE [伝票区分]
  WHEN 1 THEN '返品'
  WHEN 3 THEN '値引'
  ELSE ''
  END AS [伝票区分名称]
, CASE WHEN [ﾏｽﾀ単価差異] = 1 THEN '有' ELSE '' END AS [ﾏｽﾀ単価差異名称]
, CASE WHEN [発注区分対象] = 1 THEN '★' ELSE '' END AS [発注区分対象名称]
, CASE WHEN [発注書兼納品書番号] = 0 THEN '' ELSE CONVERT(VARCHAR,[発注書兼納品書番号]) END AS [発注書兼納品書番号名称]
, CASE WHEN [売上日] <= [買掛締日] THEN '買掛締済'
       WHEN [伝票制御区分] = 1 THEN '伝票制御設定により違算となるため'
       WHEN [在庫管理制御ﾌﾗｸﾞ] = 1 THEN '在庫管理対象でない業者食材があるため'
       ELSE ''
  END AS [伝票内容]
, [帳合先名]
, [伝票種別]
, [受注営業所CD]
FROM [WTJ_未出荷一覧] WITH(NOLOCK)
WHERE [作成日時] = :createDateTime
  AND [AspitID] = :aspitId
  AND [行番号] BETWEEN :rowNumberFrom AND :rowNumberTo
ORDER BY [行番号]
SQL;
        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindStrValue('createDateTime', $createDateTime);
        $stmt->bindStrValue('aspitId', $this->getAspitID());
        $stmt->bindIntValue('rowNumberFrom', $pagingData->rowNumberFrom());
        $stmt->bindIntValue('rowNumberTo', $pagingData->rowNumberTo());
        //複数項目取得
        $data = $stmt->selectArrayData();

        foreach ($data as &$row) {
            $row['isDisabled'] = ($row['伝票内容'] !== '');
            $row['taxExcluded'] = !is_null($row['伝票金額_税抜']) ? number_format($row['伝票金額_税抜'] - 0) : '';
            $row['uchizeiIncluded'] = !is_null($row['伝票金額_内税込']) ? number_format($row['伝票金額_内税込'] - 0) : '';
            $row['taxIncluded'] = !is_null($row['伝票金額_税込']) ? number_format($row['伝票金額_税込'] - 0) : '';
        }
        $pagingData->data = $data;
        return $pagingData;
    }

    /**
     * ページ遷移や更新要求のリクエストによる[WTJ_未出荷一覧].[出荷確定ﾌﾗｸﾞ]更新処理。
     *
     * @param array $requestData 画面からのリクエストデータ
     * @throws AspitDatabaseException DBエラー発生時
     */
    public function updateWorkByRequestData(array $requestData)
    {
        $aspitSession = $this->getAspitSession();
        if ($aspitSession->workUserType() === UserType::HONBU) {
            //SQL構築
            $sql = <<<SQL
UPDATE [WTJ_未出荷一覧] SET
  [出荷確定ﾌﾗｸﾞ] = :isCheck
WHERE [作成日時] = :createDateTime
  AND [AspitID] = :aspitId
  AND [業者CD] = :shiiresakiCode
  AND [伝票番号] = :denpyoNo
SQL;
        } else {
            //SQL構築
            $sql = <<<SQL
UPDATE [WTJ_未出荷一覧] SET
  [出荷確定ﾌﾗｸﾞ] = :isCheck
WHERE [作成日時] = :createDateTime
  AND [AspitID] = :aspitId
  AND [企業CD] = :kigyoCode
  AND [伝票番号] = :denpyoNo
SQL;
        }
        if (array_key_exists('detailCount', $requestData)) {
            $maxKey = (int)$requestData['detailCount'];
            for ($key = 0; $key < $maxKey; $key++) {
                if ($aspitSession->workUserType() === UserType::HONBU) {
                    if (array_key_exists('shiiresakiCode_' . $key, $requestData)) {
                        //チェックボックスが活性状態のレコードを１行ずつ更新する
                        $requestData += [
                            'shukkaFixedFlag_' . $key => '0',
                            'denpyoNo_' . $key        => '0',
                        ];

                        //プリペアドステートメント
                        $stmt = $this->prepare($sql);
                        $stmt->bindIntValue('isCheck', $requestData['shukkaFixedFlag_' . $key]);
                        $stmt->bindStrValue('createDateTime', $requestData['createDateTime']);
                        $stmt->bindStrValue('aspitId', $this->getAspitID());
                        $stmt->bindIntValue('shiiresakiCode', $requestData['shiiresakiCode_' . $key]);
                        $stmt->bindIntValue('denpyoNo', $requestData['denpyoNo_' . $key]);
                        //更新処理
                        $stmt->executeSql();
                    }
                } else {
                    if (array_key_exists('kigyoCode_' . $key, $requestData)) {
                        //チェックボックスが活性状態のレコードを１行ずつ更新する
                        $requestData += [
                            'shukkaFixedFlag_' . $key => '0',
                            'denpyoNo_' . $key        => '0',
                        ];

                        //プリペアドステートメント
                        $stmt = $this->prepare($sql);
                        $stmt->bindIntValue('isCheck', $requestData['shukkaFixedFlag_' . $key]);
                        $stmt->bindStrValue('createDateTime', $requestData['createDateTime']);
                        $stmt->bindStrValue('aspitId', $this->getAspitID());
                        $stmt->bindIntValue('kigyoCode', $requestData['kigyoCode_' . $key]);
                        $stmt->bindIntValue('denpyoNo', $requestData['denpyoNo_' . $key]);
                        //更新処理
                        $stmt->executeSql();
                    }
                }
            }
        }
    }

    /**
     * 他営業所存在チェック処理。
     *
     * 検索結果にログオン営業所以外の営業所があるかどうかチェックする。
     * （ログオン営業所CDと同じデータはINSERT時、営業所名に ''（空文字）で登録される）
     *
     * @param string $createDateTime 作成日時
     * @return bool 存在する場合true
     * @throws AspitDatabaseException DBエラー発生時
     */
    public function selectExistExpectEigyosho(string $createDateTime): bool
    {
        //SQL構築
        $sql = <<<SQL
SELECT *
FROM [WTJ_未出荷一覧] WITH(NOLOCK)
WHERE [作成日時] = :createDateTime
  AND [AspitID] = :aspitId
  AND ISNULL([営業所名], '') <> ''
SQL;

        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindStrValue('createDateTime', $createDateTime);
        $stmt->bindStrValue('aspitId', $this->getAspitID());
        //SQL実行
        return $stmt->selectExistData();
    }

    /**
     * 出荷確定対象存在チェック処理
     *
     * @param string     $createDateTime 作成日時
     * @param PagingItem $pagingData     ページネーション用
     * @return bool 存在する場合true
     * @throws AspitDatabaseException DBエラー発生時
     */
    public function selectExistWorkTableShukkaFixedFlag(string $createDateTime, PagingItem $pagingData): bool
    {
        //SQL構築
        $sql = <<<SQL
SELECT *
FROM [WTJ_未出荷一覧] WITH(NOLOCK)
WHERE [作成日時] = :createDateTime
  AND [AspitID] = :aspitId
  AND [出荷確定ﾌﾗｸﾞ] = 1
  AND NOT ([行番号] BETWEEN :rowNumberFrom AND :rowNumberTo)
SQL;
        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindStrValue('createDateTime', $createDateTime);
        $stmt->bindStrValue('aspitId', $this->getAspitID());
        $stmt->bindIntValue('rowNumberFrom', $pagingData->rowNumberFrom());
        $stmt->bindIntValue('rowNumberTo', $pagingData->rowNumberTo());
        //存在チェック
        return $stmt->selectExistData();
    }

    /**
     * 出荷明細備考必須伝票存在チェック処理
     *
     * ・ワーク内全てが対象
     *
     * @param string $createDateTime 作成日時
     * @return bool 存在する場合true
     * @throws AspitDatabaseException DBエラー発生時
     */
    public function selectExistWorkTableDenpyoMeisaiInput(string $createDateTime): bool
    {
        //SQL構築
        $sql = <<<SQL
SELECT *
FROM [WTJ_未出荷一覧] WITH(NOLOCK)
WHERE [作成日時] = :createDateTime
  AND [AspitID] = :aspitId
  AND [伝票明細入力必須ﾌﾗｸﾞ] = 1
SQL;
        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindStrValue('createDateTime', $createDateTime);
        $stmt->bindStrValue('aspitId', $this->getAspitID());
        //存在チェック
        return $stmt->selectExistData();
    }

    /**
     * １伝票ボタン押下時の存在チェック処理
     *
     * @param array $criteria [
     *                        'isAllEigyoshoControlable' => 営業所なしユーザ全営業所操作フラグ
     *                        'kigyoCode'      => 企業CD（企業ユーザの場合は''）
     *                        'shiiresakiCode' => 仕入先CD（仕入先ユーザの場合は''）
     *                        'denpyoNumber'   => 企業伝票番号
     *                        'isChoai' => 帳合仕入先フラグ
     *                        ]
     * @return bool 存在する場合true
     * @throws AspitDatabaseException DBエラー発生時
     */
    public function selectExistDenpyoNumberForOneDenpyo(array $criteria)
    {
        $aspitSession = $this->getAspitSession();
        $parameterInfoList = new ParameterInfoList();

        if ($aspitSession->workUserType() === UserType::HONBU) {
            //SQL構築
            $sql = <<<SQL
SELECT *
FROM [S_入出荷予定伝票HF] WITH(NOLOCK)
WHERE [S_入出荷予定伝票HF].[企業CD] = :kigyoCode
  AND [S_入出荷予定伝票HF].[企業伝票番号] = :denpyoNumber
    AND EXISTS
      (SELECT * FROM [S_入出荷予定伝票MF] WITH(NOLOCK)
        WHERE [S_入出荷予定伝票MF].[企業CD] = [S_入出荷予定伝票HF].[企業CD]
          AND [S_入出荷予定伝票MF].[企業伝票番号] = [S_入出荷予定伝票HF].[企業伝票番号]
          AND EXISTS
              (SELECT * FROM [M_食材在庫情報_卸] WITH(NOLOCK)
                WHERE [M_食材在庫情報_卸].[業者CD] = [S_入出荷予定伝票HF].[仕入先CD]
                  AND [M_食材在庫情報_卸].[企業CD] = [S_入出荷予定伝票HF].[企業CD]
                  AND [M_食材在庫情報_卸].[業者食材CD] = [S_入出荷予定伝票MF].[業者食材CD]
                  AND [M_食材在庫情報_卸].[在庫管理区分1] > 0
              )
    )
SQL;
            $parameterInfoList->addIntValue('kigyoCode', $aspitSession->workComCode());
            $parameterInfoList->addIntValue('denpyoNumber', $criteria['denpyoNumber']);
        } else {
            $kigyoCode = $criteria['kigyoCode'];
            $shiiresakiCode = $aspitSession->workComCode();
            $denpyoNumber = $criteria['denpyoNumber'];
            if ($criteria['isChoai']) {
                //SQL構築
                $sql = <<<SQL
SELECT *
FROM [S_入出荷予定伝票HF] WITH(NOLOCK)
LEFT JOIN [S_ﾄｰﾎｰ発注伝票付加情報HF] WITH (NOLOCK)
   ON [S_入出荷予定伝票HF].[企業CD] =[S_ﾄｰﾎｰ発注伝票付加情報HF].[企業CD]
  AND [S_入出荷予定伝票HF].[企業伝票番号] =[S_ﾄｰﾎｰ発注伝票付加情報HF].[企業伝票番号]
WHERE [S_入出荷予定伝票HF].[企業CD] = :kigyoCode
  AND [S_入出荷予定伝票HF].[企業伝票番号] = :denpyoNumber
  AND [S_ﾄｰﾎｰ発注伝票付加情報HF].[帳合仕入先CD] = :shiiresakiCode_01
  AND NOT EXISTS
  (SELECT * FROM [M_仕入先ユーザ参照不可店舗] WITH(NOLOCK)
   WHERE [M_仕入先ユーザ参照不可店舗].[企業CD] = :shiiresakiCode_02
     AND [M_仕入先ユーザ参照不可店舗].[ﾕｰｻﾞID] = :userId
     AND [M_仕入先ユーザ参照不可店舗].[参照不可企業CD] = [S_入出荷予定伝票HF].[企業CD]
     AND [M_仕入先ユーザ参照不可店舗].[参照不可店舗CD] IN (0, [S_入出荷予定伝票HF].[店舗CD])
  )
SQL;
                $parameterInfoList->addIntValue('kigyoCode', $kigyoCode);
                $parameterInfoList->addIntValue('denpyoNumber', $denpyoNumber);
                $parameterInfoList->addIntValue('shiiresakiCode_01', $shiiresakiCode);
                $parameterInfoList->addIntValue('shiiresakiCode_02', $shiiresakiCode);
                $parameterInfoList->addStrValue('userId', $aspitSession->logonUserId());
            } elseif ($aspitSession->workBrcCode() === '0' && $criteria['isAllEigyoshoControlable']) {
                //全営業所操作可能な営業所なしユーザの場合、営業所で絞り込みを行わない。
                //SQL構築
                $sql = <<<SQL
SELECT *
FROM [S_入出荷予定伝票HF] WITH(NOLOCK)
WHERE [S_入出荷予定伝票HF].[企業CD] = :kigyoCode
  AND [S_入出荷予定伝票HF].[企業伝票番号] = :denpyoNumber
  AND [S_入出荷予定伝票HF].[仕入先CD] = :shiiresakiCode_01
  AND NOT EXISTS
  (SELECT * FROM [M_仕入先ユーザ参照不可店舗] WITH(NOLOCK)
   WHERE [M_仕入先ユーザ参照不可店舗].[企業CD] = :shiiresakiCode_02
     AND [M_仕入先ユーザ参照不可店舗].[ﾕｰｻﾞID] = :userId
	 AND [M_仕入先ユーザ参照不可店舗].[参照不可企業CD] = [S_入出荷予定伝票HF].[企業CD]
	 AND [M_仕入先ユーザ参照不可店舗].[参照不可店舗CD] IN (0, [S_入出荷予定伝票HF].[店舗CD])
  )
SQL;
                $parameterInfoList->addIntValue('kigyoCode', $kigyoCode);
                $parameterInfoList->addIntValue('denpyoNumber', $denpyoNumber);
                $parameterInfoList->addIntValue('shiiresakiCode_01', $shiiresakiCode);
                $parameterInfoList->addIntValue('shiiresakiCode_02', $shiiresakiCode);
                $parameterInfoList->addStrValue('userId', $aspitSession->logonUserId());
            } else if ($aspitSession->workBrcCode() !== '0') {
                //SQL構築
                $sql = <<<SQL
SELECT *
FROM [S_入出荷予定伝票HF] WITH(NOLOCK)
LEFT JOIN [M_企業仕入先] WITH(NOLOCK)
   ON [S_入出荷予定伝票HF].[企業CD] = [M_企業仕入先].[企業CD]
  AND [S_入出荷予定伝票HF].[仕入先CD] = [M_企業仕入先].[仕入先CD]
WHERE [S_入出荷予定伝票HF].[企業CD] = :kigyoCode
  AND [S_入出荷予定伝票HF].[企業伝票番号] = :denpyoNumber
  AND [S_入出荷予定伝票HF].[仕入先CD] = :shiiresakiCode_01
  AND (
      [S_入出荷予定伝票HF].[仕入先営業所CD] = :eigyoshoCode_01
          OR
      ([S_入出荷予定伝票HF].[仕入先営業所CD] <> :eigyoshoCode_02
  AND EXISTS
      (SELECT *
         FROM [M_仕入先営業所設定] WITH(NOLOCK)
        WHERE [M_仕入先営業所設定].[企業CD] = [S_入出荷予定伝票HF].[企業CD]
          AND [M_仕入先営業所設定].[仕入先CD] = [S_入出荷予定伝票HF].[仕入先CD]
          AND [M_仕入先営業所設定].[店舗CD] = [S_入出荷予定伝票HF].[店舗CD]
          AND [M_仕入先営業所設定].[仕入先CD] = :shiiresakiCode_02
          AND [M_仕入先営業所設定].[営業所CD] = :eigyoshoCode_03
      ))
          OR
      [M_企業仕入先].[ﾄｰﾎｰ発注グループ利用フラグ] = 1
      )
  AND NOT EXISTS
  (SELECT * FROM [M_仕入先ユーザ参照不可店舗] WITH(NOLOCK)
   WHERE [M_仕入先ユーザ参照不可店舗].[企業CD] = :shiiresakiCode_03
     AND [M_仕入先ユーザ参照不可店舗].[ﾕｰｻﾞID] = :userId
	 AND [M_仕入先ユーザ参照不可店舗].[参照不可企業CD] = [S_入出荷予定伝票HF].[企業CD]
	 AND [M_仕入先ユーザ参照不可店舗].[参照不可店舗CD] IN (0, [S_入出荷予定伝票HF].[店舗CD])
  )
SQL;
                $parameterInfoList->addIntValue('kigyoCode', $kigyoCode);
                $parameterInfoList->addIntValue('denpyoNumber', $denpyoNumber);
                $parameterInfoList->addIntValue('shiiresakiCode_01', $shiiresakiCode);
                $parameterInfoList->addIntValue('eigyoshoCode_01', $aspitSession->workBrcCode());
                $parameterInfoList->addIntValue('eigyoshoCode_02', $aspitSession->workBrcCode());
                $parameterInfoList->addIntValue('shiiresakiCode_02', $shiiresakiCode);
                $parameterInfoList->addIntValue('eigyoshoCode_03', $aspitSession->workBrcCode());
                $parameterInfoList->addIntValue('shiiresakiCode_03', $shiiresakiCode);
                $parameterInfoList->addStrValue('userId', $aspitSession->logonUserId());
            } else {
                //SQL構築
                $sql = <<<SQL
SELECT *
FROM [S_入出荷予定伝票HF] WITH(NOLOCK)
LEFT JOIN [M_企業仕入先] WITH(NOLOCK)
   ON [S_入出荷予定伝票HF].[企業CD] = [M_企業仕入先].[企業CD]
  AND [S_入出荷予定伝票HF].[仕入先CD] = [M_企業仕入先].[仕入先CD]
WHERE [S_入出荷予定伝票HF].[企業CD] = :kigyoCode
  AND [S_入出荷予定伝票HF].[企業伝票番号] = :denpyoNumber
  AND [S_入出荷予定伝票HF].[仕入先CD] = :shiiresakiCode_01
  AND (
      [S_入出荷予定伝票HF].[仕入先営業所CD] = :eigyoshoCode_01
          OR
      ([S_入出荷予定伝票HF].[仕入先営業所CD] <> :eigyoshoCode_02
 AND NOT EXISTS (
   SELECT *
   FROM [M_仕入先営業所設定] WITH(NOLOCK)
   WHERE [M_仕入先営業所設定].[企業CD] = [S_入出荷予定伝票HF].[企業CD]
     AND [M_仕入先営業所設定].[仕入先CD] = [S_入出荷予定伝票HF].[仕入先CD]
     AND [M_仕入先営業所設定].[店舗CD] = [S_入出荷予定伝票HF].[店舗CD]
     AND [M_仕入先営業所設定].[仕入先CD] = :shiiresakiCode_02
 ))
          OR
      [M_企業仕入先].[ﾄｰﾎｰ発注グループ利用フラグ] = 1
      )
  AND NOT EXISTS
  (SELECT * FROM [M_仕入先ユーザ参照不可店舗] WITH(NOLOCK)
   WHERE [M_仕入先ユーザ参照不可店舗].[企業CD] = :shiiresakiCode_03
     AND [M_仕入先ユーザ参照不可店舗].[ﾕｰｻﾞID] = :userId
	 AND [M_仕入先ユーザ参照不可店舗].[参照不可企業CD] = [S_入出荷予定伝票HF].[企業CD]
	 AND [M_仕入先ユーザ参照不可店舗].[参照不可店舗CD] IN (0, [S_入出荷予定伝票HF].[店舗CD])
  )
SQL;
                $parameterInfoList->addIntValue('kigyoCode', $kigyoCode);
                $parameterInfoList->addIntValue('denpyoNumber', $denpyoNumber);
                $parameterInfoList->addIntValue('shiiresakiCode_01', $shiiresakiCode);
                $parameterInfoList->addIntValue('eigyoshoCode_01', $aspitSession->workBrcCode());
                $parameterInfoList->addIntValue('eigyoshoCode_02', $aspitSession->workBrcCode());
                $parameterInfoList->addIntValue('shiiresakiCode_02', $shiiresakiCode);
                $parameterInfoList->addIntValue('shiiresakiCode_03', $shiiresakiCode);
                $parameterInfoList->addStrValue('userId', $aspitSession->logonUserId());
            }
        }

        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindParameterInfoList($parameterInfoList);
        //SQL実行
        return $stmt->selectExistData();
    }

    /**
     * １伝票ボタン押下時の受注仕入先と受注営業所を取得
     *
     * @param array $criteria [
     *                        'kigyoCode'      => 企業CD
     *                        'denpyoNumber'   => 企業伝票番号
     *                        ]
     * @return array ['仕入先CD': 受注仕入先CD, '仕入先営業所CD': 受注営業所CD]
     * @throws AspitDatabaseException DBエラー発生時
     * @throws AspitNoRecordException レコードなし時
     */
    public function selectJuchuShiiresakiJuchuEigyosho(array $criteria): array
    {
        //SQL構築
        $sql = <<<SQL
SELECT [仕入先CD]
     , [仕入先営業所CD]
FROM [S_入出荷予定伝票HF] WITH(NOLOCK)
WHERE [S_入出荷予定伝票HF].[企業CD] = :kigyoCode
  AND [S_入出荷予定伝票HF].[企業伝票番号] = :denpyoNumber
  AND EXISTS
  (SELECT * FROM [S_ﾄｰﾎｰ発注伝票付加情報HF] WITH(NOLOCK)
   WHERE [S_入出荷予定伝票HF].[企業CD] =[S_ﾄｰﾎｰ発注伝票付加情報HF].[企業CD]
     AND [S_入出荷予定伝票HF].[企業伝票番号] =[S_ﾄｰﾎｰ発注伝票付加情報HF].[企業伝票番号]
     AND [S_ﾄｰﾎｰ発注伝票付加情報HF].[帳合仕入先CD] = :shiiresakiCode
  )
SQL;
        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindIntValue('kigyoCode', $criteria['kigyoCode']);
        $stmt->bindIntValue('denpyoNumber', $criteria['denpyoNumber']);
        $stmt->bindIntValue('shiiresakiCode', $this->getAspitSession()->logonComCode());
        //SQL実行
        return $stmt->selectFirstRow();
    }
    //endregion

    //region 出荷確定処理関連のメソッド群
    /**
     *  伝票関連テーブルの更新処理（出荷確定処理用）
     *
     * @param string $createDateTime   作成日時
     * @param string $updateDateTimeMS 更新日時 (yyyy/MM/dd hh:mm:ss.FFFFFF)
     * @return int 登録件数
     * @throws AspitDatabaseException DBエラー発生時
     */
    public function updateDenpyoByShukkaFixed(string $createDateTime, string $updateDateTimeMS): int
    {
        //更新日時 (yyyy/MM/dd hh:mm:ss)
        $updateDateTime = substr($updateDateTimeMS, 0, 19);

        $rowCount = 0;
        //S_売上伝票MFの登録
        $this->logger->debug('Tjf040Dao->updateDenpyoByShukkaFixed：S_売上伝票MFへの登録');
        $rowCount += $this->insertUriageDenpyoMFByShukkaFixed($createDateTime, $updateDateTime);
        //S_売上伝票ｻﾌﾞMFの登録
        $this->logger->debug('Tjf040Dao->updateDenpyoByShukkaFixed：S_売上伝票ｻﾌﾞMFへの登録');
        $rowCount += $this->insertUriageDenpyoSubMFByShukkaFixed($createDateTime, $updateDateTime);
        //S_売上伝票HFの登録
        $this->logger->debug('Tjf040Dao->updateDenpyoByShukkaFixed：S_売上伝票HFへの登録');
        $rowCount += $this->insertUriageDenpyoHFByShukkaFixed($createDateTime, $updateDateTime);
        //S_売上伝票ｻﾌﾞHFの登録
        $this->logger->debug('Tjf040Dao->updateDenpyoByShukkaFixed：S_売上伝票ｻﾌﾞHFへの登録');
        $rowCount += $this->insertUriageDenpyoSubHFByShukkaFixed($createDateTime, $updateDateTime);

        //WG_卸在庫引当食材の登録
        $this->logger->debug('Tjf040Dao->updateDenpyoByShukkaFixed：WG_卸在庫引当食材への登録');
        $rowCount += $this->insertWGStockReservedShokuzai($createDateTime, $updateDateTimeMS, true);

        //S_入出荷予定伝票HFの更新
        $this->logger->debug('Tjf040Dao->updateDenpyoByShukkaFixed：S_入出荷予定伝票HFへの更新');
        $this->updateNyushukkaYoteiDenpyoHFForShukkaFixedFlag($createDateTime, $updateDateTime);

        //J_電子帳簿データHF_納品明細書_仕入先の更新
        $this->logger->debug('Tjf040Dao->updateDenpyoByShukkaFixed：J_電子帳簿データHF_納品明細書_仕入先への更新');
        $this->updateDenshiChoboDenpyoHFForShukkaFixedFlag($createDateTime, $updateDateTime);

        //ストアド [PG_在庫引当] の実行
        $this->logger->debug('Tjf040Dao->updateDenpyoByShukkaFixed：ストアド [PG_在庫引当] の実行');
        $this->executePGStockReserved($updateDateTimeMS);

        //ストアド [PJ_売上伝票更新] の実行
        $this->logger->debug('Tjf040Dao->updateDenpyoByShukkaFixed：ストアド [PJ_売上伝票更新] の実行');
        $this->executePJUriageDenpyoUpdate($createDateTime);

        //ストアド [PW_違算チェック_複数伝票]の実行
        $this->logger->debug('Tjf040Dao->updateDenpyoByShukkaFixed：ストアド [PW_違算チェック_複数伝票] の実行');
        $this->executePWIsanCheckMultipleDenpyo($createDateTime);

        return $rowCount;
    }

    /**
     * S_売上伝票MFの登録処理（出荷確定処理用）
     *
     * @param string $createDateTime 作成日時
     * @param string $updateDateTime 更新日時
     * @return int 件数
     * @throws AspitDatabaseException DBエラー発生時
     */
    private function insertUriageDenpyoMFByShukkaFixed(string $createDateTime, string $updateDateTime): int
    {
        //SQL構築
        $sql = <<<SQL
INSERT INTO [S_売上伝票MF]
(
  [企業CD]
, [企業伝票番号]
, [行番号]
, [企業食材CD]
, [業者食材CD]
, [発注数量]
, [出荷数量]
, [売上数量]
, [店舗売上単価]
, [店舗売上金額]
, [売上単価]
, [売上金額]
, [摘要CD]
, [摘要文言]
, [ﾕｰｻﾞID]
, [更新日付]
, [消費税区分]
, [消費税率区分]
, [税抜単価]
, [店舗税抜単価]
, [単価消費税]
, [店舗単価消費税]
)
SELECT
  [S_入出荷予定伝票MF].[企業CD]
, [S_入出荷予定伝票MF].[企業伝票番号]
, [S_入出荷予定伝票MF].[行番号]
, [S_入出荷予定伝票MF].[企業食材CD]
, [S_入出荷予定伝票MF].[業者食材CD]
, [S_入出荷予定伝票MF].[発注数量]
, [S_入出荷予定伝票MF].[出荷数量]
, [S_入出荷予定伝票MF].[仕入数量]
, [S_入出荷予定伝票MF].[店舗仕入単価]
, [S_入出荷予定伝票MF].[店舗仕入金額]
, [S_入出荷予定伝票MF].[仕入単価]
, [S_入出荷予定伝票MF].[仕入金額]
, [S_入出荷予定伝票MF].[摘要CD]
, [S_入出荷予定伝票MF].[摘要文言]
, :userId AS [ﾕｰｻﾞID]
, :updateDateTime AS [更新日付]
, [S_入出荷予定伝票MF].[消費税区分]
, [S_入出荷予定伝票MF].[消費税率区分]
, [S_入出荷予定伝票MF].[税抜単価]
, [S_入出荷予定伝票MF].[店舗税抜単価]
, [S_入出荷予定伝票MF].[単価消費税]
, [S_入出荷予定伝票MF].[店舗単価消費税]
FROM [WTJ_未出荷一覧] WITH(NOLOCK)
INNER JOIN [S_入出荷予定伝票MF] WITH(NOLOCK)
  ON [WTJ_未出荷一覧].[企業CD] = [S_入出荷予定伝票MF].[企業CD]
  AND [WTJ_未出荷一覧].[伝票番号] = [S_入出荷予定伝票MF].[企業伝票番号]
INNER JOIN S_入出荷予定伝票HF WITH(NOLOCK)
  ON [S_入出荷予定伝票MF].[企業CD] = [S_入出荷予定伝票HF].[企業CD]
  AND [S_入出荷予定伝票MF].[企業伝票番号] = [S_入出荷予定伝票HF].[企業伝票番号]
LEFT JOIN (
  SELECT
    [企業CD]
  , [仕入先CD]
  , MAX([買掛締年月日]) AS [最大買掛締年月日]
  FROM [VJ_買掛締] WITH(NOLOCK)
  WHERE [仕入先CD] = :shiiresakiCode
  GROUP BY
    [企業CD]
  , [仕入先CD]
) AS [最大買掛締]
  ON [S_入出荷予定伝票HF].[企業CD] = [最大買掛締].[企業CD]
  AND [S_入出荷予定伝票HF].[仕入先CD] = [最大買掛締].[仕入先CD]
WHERE [WTJ_未出荷一覧].[作成日時] = :createDateTime
  AND [WTJ_未出荷一覧].[AspitID] = :aspitId
  AND [WTJ_未出荷一覧].[出荷確定ﾌﾗｸﾞ] = 1
  AND (
       [最大買掛締].[最大買掛締年月日] < [S_入出荷予定伝票HF].[精算仕入日]
    OR [最大買掛締].[最大買掛締年月日] IS NULL
  )
  AND [S_入出荷予定伝票HF].[出荷確定ﾌﾗｸﾞ] = 0
SQL;
        $aspitSession = $this->getAspitSession();
        if ($aspitSession->workUserType() === UserType::HONBU) {
            $search = 'WHERE [仕入先CD] = :shiiresakiCode';
            $replace = 'WHERE [企業CD] = :kigyoCode';
            $sql = str_replace($search, $replace, $sql);
        }

        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindStrValue('userId', $aspitSession->logonUserId());
        $stmt->bindStrValue('updateDateTime', $updateDateTime);
        if ($aspitSession->workUserType() === UserType::HONBU) {
            $stmt->bindIntValue('kigyoCode', $aspitSession->workComCode());
        } else {
            $stmt->bindIntValue('shiiresakiCode', $aspitSession->workComCode());
        }
        $stmt->bindStrValue('createDateTime', $createDateTime);
        $stmt->bindStrValue('aspitId', $this->getAspitID());
        //更新処理
        return $stmt->executeSql();
    }

    /**
     * S_売上伝票ｻﾌﾞMFの登録処理（金額などのデータは持たないので、出荷確定とマスタ単価反映とで共用）
     *
     * @param string $createDateTime 作成日時
     * @param string $updateDateTime 更新日時
     * @return int 件数
     * @throws AspitDatabaseException DBエラー発生時
     */
    private function insertUriageDenpyoSubMFByShukkaFixed(string $createDateTime, string $updateDateTime): int
    {
        //SQL構築（[S_入出荷予定伝票ｻﾌﾞMF]が存在すれば作成）
        $sql = <<<SQL
INSERT INTO [S_売上伝票ｻﾌﾞMF]
(
  [企業CD]
, [企業伝票番号]
, [行番号]
, [発注書兼納品書番号]
, [実施日]
, [食種名]
, [提供時間CD]
, [料理名]
, [発注者]
, [責任者]
, [小分け行番号]
, [ﾕｰｻﾞID]
, [更新日付]
)
SELECT
  [S_入出荷予定伝票ｻﾌﾞMF].[企業CD]
, [S_入出荷予定伝票ｻﾌﾞMF].[企業伝票番号]
, [S_入出荷予定伝票ｻﾌﾞMF].[行番号]
, [S_入出荷予定伝票ｻﾌﾞMF].[発注書兼納品書番号]
, [S_入出荷予定伝票ｻﾌﾞMF].[実施日]
, [S_入出荷予定伝票ｻﾌﾞMF].[食種名]
, [S_入出荷予定伝票ｻﾌﾞMF].[提供時間CD]
, [S_入出荷予定伝票ｻﾌﾞMF].[料理名]
, [S_入出荷予定伝票ｻﾌﾞMF].[発注者]
, [S_入出荷予定伝票ｻﾌﾞMF].[責任者]
, [S_入出荷予定伝票ｻﾌﾞMF].[小分け行番号]
, :userId AS [ﾕｰｻﾞID]
, :updateDateTime AS [更新日付]
FROM [WTJ_未出荷一覧] WITH(NOLOCK)
INNER JOIN [S_入出荷予定伝票ｻﾌﾞMF] WITH(NOLOCK)
  ON [WTJ_未出荷一覧].[企業CD] = [S_入出荷予定伝票ｻﾌﾞMF].[企業CD]
  AND [WTJ_未出荷一覧].[伝票番号] = [S_入出荷予定伝票ｻﾌﾞMF].[企業伝票番号]
INNER JOIN S_入出荷予定伝票HF WITH(NOLOCK)
  ON [S_入出荷予定伝票ｻﾌﾞMF].[企業CD] = [S_入出荷予定伝票HF].[企業CD]
  AND [S_入出荷予定伝票ｻﾌﾞMF].[企業伝票番号] = [S_入出荷予定伝票HF].[企業伝票番号]
LEFT JOIN (
  SELECT
    [企業CD]
  , [仕入先CD]
  , MAX([買掛締年月日]) AS [最大買掛締年月日]
  FROM [VJ_買掛締] WITH(NOLOCK)
  WHERE [仕入先CD] = :shiiresakiCode
  GROUP BY
    [企業CD]
  , [仕入先CD]
) AS [最大買掛締]
  ON [S_入出荷予定伝票HF].[企業CD] = [最大買掛締].[企業CD]
  AND [S_入出荷予定伝票HF].[仕入先CD] = [最大買掛締].[仕入先CD]
WHERE [WTJ_未出荷一覧].[作成日時] = :createDateTime
  AND [WTJ_未出荷一覧].[AspitID] = :aspitId
  AND [WTJ_未出荷一覧].[出荷確定ﾌﾗｸﾞ] = 1
  AND (
       [最大買掛締].[最大買掛締年月日] < [S_入出荷予定伝票HF].[精算仕入日]
    OR [最大買掛締].[最大買掛締年月日] IS NULL
  )
  AND [S_入出荷予定伝票HF].[出荷確定ﾌﾗｸﾞ] = 0
SQL;
        $aspitSession = $this->getAspitSession();
        if ($aspitSession->workUserType() === UserType::HONBU) {
            $search = 'WHERE [仕入先CD] = :shiiresakiCode';
            $replace = 'WHERE [企業CD] = :kigyoCode';
            $sql = str_replace($search, $replace, $sql);
        }

        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindStrValue('userId', $aspitSession->logonUserId());
        $stmt->bindStrValue('updateDateTime', $updateDateTime);
        if ($aspitSession->workUserType() === UserType::HONBU) {
            $stmt->bindIntValue('kigyoCode', $aspitSession->workComCode());
        } else {
            $stmt->bindIntValue('shiiresakiCode', $aspitSession->workComCode());
        }
        $stmt->bindStrValue('createDateTime', $createDateTime);
        $stmt->bindStrValue('aspitId', $this->getAspitID());
        //更新処理
        return $stmt->executeSql();
    }

    /**
     * S_売上伝票HFの登録処理（出荷確定処理用）
     *
     * @param string $createDateTime 作成日時
     * @param string $updateDateTime 更新日時
     * @return int 件数
     * @throws AspitDatabaseException DBエラー発生時
     */
    private function insertUriageDenpyoHFByShukkaFixed(string $createDateTime, string $updateDateTime): int
    {
        //SQL構築
        $sql = <<<SQL
INSERT INTO [S_売上伝票HF]
(
  [企業CD]
, [企業伝票番号]
, [元企業伝票番号]
, [仕入先企業伝票番号]
, [店舗CD]
, [部門CD]
, [仕入先CD]
, [仕入先営業所CD]
, [科目CD]
, [発注日]
, [出荷日]
, [売上日]
, [検品区分]
, [伝票区分]
, [支払区分]
, [店舗伝票合計金額]
, [店舗伝票外税対象金額]
, [店舗伝票外税消費税金額]
, [伝票合計金額]
, [伝票外税対象金額]
, [伝票外税消費税金額]
, [更新ﾌﾗｸﾞ]
, [確定日時]
, [伝票発行区分]
, [備考]
, [摘要設定]
, [ﾕｰｻﾞID]
, [更新日付]
, [返品元年月]
, [旧税率ﾌﾗｸﾞ]
, [店舗伝票外税対象金額_標準税率対象]
, [店舗伝票外税対象金額_軽減税率対象]
, [店舗伝票外税消費税金額_標準税率対象]
, [店舗伝票外税消費税金額_軽減税率対象]
, [伝票外税対象金額_標準税率対象]
, [伝票外税対象金額_軽減税率対象]
, [伝票外税消費税金額_標準税率対象]
, [伝票外税消費税金額_軽減税率対象]
)
SELECT
  [S_入出荷予定伝票HF].[企業CD]
, [S_入出荷予定伝票HF].[企業伝票番号]
, [S_入出荷予定伝票HF].[元企業伝票番号]
, [S_入出荷予定伝票HF].[仕入先伝票番号]
, [S_入出荷予定伝票HF].[店舗CD]
, [S_入出荷予定伝票HF].[部門CD]
, [S_入出荷予定伝票HF].[仕入先CD]
, [S_入出荷予定伝票HF].[仕入先営業所CD]
, [S_入出荷予定伝票HF].[科目CD]
, [S_入出荷予定伝票HF].[発注日]
, [S_入出荷予定伝票HF].[仕入日]
, [S_入出荷予定伝票HF].[精算仕入日]
, [S_入出荷予定伝票HF].[検品区分]
, [S_入出荷予定伝票HF].[伝票区分]
, [S_入出荷予定伝票HF].[支払区分]
, [S_入出荷予定伝票HF].[店舗伝票合計金額]
, [S_入出荷予定伝票HF].[店舗伝票外税対象金額]
, [S_入出荷予定伝票HF].[店舗伝票外税消費税金額]
, [S_入出荷予定伝票HF].[伝票合計金額]
, [S_入出荷予定伝票HF].[伝票外税対象金額]
, [S_入出荷予定伝票HF].[伝票外税消費税金額]
, [S_入出荷予定伝票HF].[更新ﾌﾗｸﾞ]
, :fixedDateTime AS [確定日時]
, CASE WHEN [S_入出荷予定伝票HF].[更新ﾌﾗｸﾞ] = 9 THEN 1 ELSE [S_入出荷予定伝票HF].[伝票発行区分] END
, ''
, ISNULL([S_入出荷予定伝票HF].[摘要設定], 0)
, :userId AS [ﾕｰｻﾞID]
, :updateDateTime AS [更新日付]
, [S_入出荷予定伝票HF].[返品元年月]
, [S_入出荷予定伝票HF].[旧税率ﾌﾗｸﾞ]
, [S_入出荷予定伝票HF].[店舗伝票外税対象金額_標準税率対象]
, [S_入出荷予定伝票HF].[店舗伝票外税対象金額_軽減税率対象]
, [S_入出荷予定伝票HF].[店舗伝票外税消費税金額_標準税率対象]
, [S_入出荷予定伝票HF].[店舗伝票外税消費税金額_軽減税率対象]
, [S_入出荷予定伝票HF].[伝票外税対象金額_標準税率対象]
, [S_入出荷予定伝票HF].[伝票外税対象金額_軽減税率対象]
, [S_入出荷予定伝票HF].[伝票外税消費税金額_標準税率対象]
, [S_入出荷予定伝票HF].[伝票外税消費税金額_軽減税率対象]
FROM [WTJ_未出荷一覧] WITH(NOLOCK)
INNER JOIN [S_入出荷予定伝票HF] WITH(NOLOCK)
  ON [WTJ_未出荷一覧].[企業CD] = [S_入出荷予定伝票HF].[企業CD]
  AND [WTJ_未出荷一覧].[伝票番号] = [S_入出荷予定伝票HF].[企業伝票番号]
LEFT JOIN (
  SELECT
    [企業CD]
  , [仕入先CD]
  , MAX([買掛締年月日]) AS [最大買掛締年月日]
  FROM [VJ_買掛締] WITH(NOLOCK)
  WHERE [仕入先CD] = :shiiresakiCode
  GROUP BY
    [企業CD]
  , [仕入先CD]
) AS [最大買掛締]
  ON [S_入出荷予定伝票HF].[企業CD] = [最大買掛締].[企業CD]
  AND [S_入出荷予定伝票HF].[仕入先CD] = [最大買掛締].[仕入先CD]
WHERE [WTJ_未出荷一覧].[作成日時] = :createDateTime
  AND [WTJ_未出荷一覧].[AspitID] = :aspitId
  AND [WTJ_未出荷一覧].[出荷確定ﾌﾗｸﾞ] = 1
  AND (
       [最大買掛締].[最大買掛締年月日] < [S_入出荷予定伝票HF].[精算仕入日]
    OR [最大買掛締].[最大買掛締年月日] IS NULL
  )
  AND [S_入出荷予定伝票HF].[出荷確定ﾌﾗｸﾞ] = 0
SQL;
        $aspitSession = $this->getAspitSession();
        if ($aspitSession->workUserType() === UserType::HONBU) {
            $search = 'WHERE [仕入先CD] = :shiiresakiCode';
            $replace = 'WHERE [企業CD] = :kigyoCode';
            $sql = str_replace($search, $replace, $sql);
        }

        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindStrValue('fixedDateTime', $updateDateTime);
        $stmt->bindStrValue('userId', $aspitSession->logonUserId());
        $stmt->bindStrValue('updateDateTime', $updateDateTime);
        if ($aspitSession->workUserType() === UserType::HONBU) {
            $stmt->bindIntValue('kigyoCode', $aspitSession->workComCode());
        } else {
            $stmt->bindIntValue('shiiresakiCode', $aspitSession->workComCode());
        }
        $stmt->bindStrValue('createDateTime', $createDateTime);
        $stmt->bindStrValue('aspitId', $this->getAspitID());
        //更新処理
        return $stmt->executeSql();
    }

    /**
     * S_売上伝票ｻﾌﾞHFの登録処理（出荷確定処理用）
     *
     * @param string $createDateTime 作成日時
     * @param string $updateDateTime 更新日時
     * @return int 件数
     * @throws AspitDatabaseException DBエラー発生時
     */
    private function insertUriageDenpyoSubHFByShukkaFixed(string $createDateTime, string $updateDateTime): int
    {
        //SQL構築
        $sql = <<<SQL
INSERT INTO [S_売上伝票ｻﾌﾞHF]
(
  [企業CD]
, [企業伝票番号]
, [配送ﾊﾟﾀｰﾝCD]
, [消費税率]
, [ﾋﾟｯｷﾝｸﾞ日]
, [伝票内税消費税金額]
, [店舗伝票内税消費税金額]
, [ﾕｰｻﾞID]
, [更新日付]
, [消費税率_軽減]
, [店舗伝票内税対象金額]
, [店舗伝票内税対象金額_標準税率対象]
, [店舗伝票内税対象金額_軽減税率対象]
, [店舗伝票内税消費税金額_標準税率対象]
, [店舗伝票内税消費税金額_軽減税率対象]
, [伝票内税対象金額]
, [伝票内税対象金額_標準税率対象]
, [伝票内税対象金額_軽減税率対象]
, [伝票内税消費税金額_標準税率対象]
, [伝票内税消費税金額_軽減税率対象]
, [伝票非課税対象金額]
, [店舗伝票非課税対象金額]
)
SELECT
  [S_入出荷予定伝票ｻﾌﾞHF].[企業CD]
, [S_入出荷予定伝票ｻﾌﾞHF].[企業伝票番号]
, [S_入出荷予定伝票ｻﾌﾞHF].[配送ﾊﾟﾀｰﾝCD]
, [S_入出荷予定伝票ｻﾌﾞHF].[消費税率]
, [S_入出荷予定伝票ｻﾌﾞHF].[ﾋﾟｯｷﾝｸﾞ日]
, [S_入出荷予定伝票ｻﾌﾞHF].[伝票内税消費税金額]
, [S_入出荷予定伝票ｻﾌﾞHF].[店舗伝票内税消費税金額]
, :userId AS [ﾕｰｻﾞID]
, :updateDateTime AS [更新日付]
, [S_入出荷予定伝票ｻﾌﾞHF].[消費税率_軽減]
, [S_入出荷予定伝票ｻﾌﾞHF].[店舗伝票内税対象金額]
, [S_入出荷予定伝票ｻﾌﾞHF].[店舗伝票内税対象金額_標準税率対象]
, [S_入出荷予定伝票ｻﾌﾞHF].[店舗伝票内税対象金額_軽減税率対象]
, [S_入出荷予定伝票ｻﾌﾞHF].[店舗伝票内税消費税金額_標準税率対象]
, [S_入出荷予定伝票ｻﾌﾞHF].[店舗伝票内税消費税金額_軽減税率対象]
, [S_入出荷予定伝票ｻﾌﾞHF].[伝票内税対象金額]
, [S_入出荷予定伝票ｻﾌﾞHF].[伝票内税対象金額_標準税率対象]
, [S_入出荷予定伝票ｻﾌﾞHF].[伝票内税対象金額_軽減税率対象]
, [S_入出荷予定伝票ｻﾌﾞHF].[伝票内税消費税金額_標準税率対象]
, [S_入出荷予定伝票ｻﾌﾞHF].[伝票内税消費税金額_軽減税率対象]
, [S_入出荷予定伝票ｻﾌﾞHF].[伝票非課税対象金額]
, [S_入出荷予定伝票ｻﾌﾞHF].[店舗伝票非課税対象金額]
FROM [WTJ_未出荷一覧] WITH(NOLOCK)
INNER JOIN [S_入出荷予定伝票ｻﾌﾞHF] WITH(NOLOCK)
  ON [WTJ_未出荷一覧].[企業CD] = [S_入出荷予定伝票ｻﾌﾞHF].[企業CD]
  AND [WTJ_未出荷一覧].[伝票番号] = [S_入出荷予定伝票ｻﾌﾞHF].[企業伝票番号]
INNER JOIN S_入出荷予定伝票HF WITH(NOLOCK)
  ON [S_入出荷予定伝票ｻﾌﾞHF].[企業CD] = [S_入出荷予定伝票HF].[企業CD]
  AND [S_入出荷予定伝票ｻﾌﾞHF].[企業伝票番号] = [S_入出荷予定伝票HF].[企業伝票番号]
LEFT JOIN (
  SELECT
    [企業CD]
  , [仕入先CD]
  , MAX([買掛締年月日]) AS [最大買掛締年月日]
  FROM [VJ_買掛締] WITH(NOLOCK)
  WHERE [仕入先CD] = :shiiresakiCode
  GROUP BY
    [企業CD]
  , [仕入先CD]
) AS [最大買掛締]
  ON [S_入出荷予定伝票HF].[企業CD] = [最大買掛締].[企業CD]
  AND [S_入出荷予定伝票HF].[仕入先CD] = [最大買掛締].[仕入先CD]
WHERE [WTJ_未出荷一覧].[作成日時] = :createDateTime
  AND [WTJ_未出荷一覧].[AspitID] = :aspitId
  AND [WTJ_未出荷一覧].[出荷確定ﾌﾗｸﾞ] = 1
  AND (
       [最大買掛締].[最大買掛締年月日] < [S_入出荷予定伝票HF].[精算仕入日]
    OR [最大買掛締].[最大買掛締年月日] IS NULL
  )
  AND [S_入出荷予定伝票HF].[出荷確定ﾌﾗｸﾞ] = 0
SQL;
        $aspitSession = $this->getAspitSession();
        if ($aspitSession->workUserType() === UserType::HONBU) {
            $search = 'WHERE [仕入先CD] = :shiiresakiCode';
            $replace = 'WHERE [企業CD] = :kigyoCode';
            $sql = str_replace($search, $replace, $sql);
        }

        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindStrValue('userId', $aspitSession->logonUserId());
        $stmt->bindStrValue('updateDateTime', $updateDateTime);
        if ($aspitSession->workUserType() === UserType::HONBU) {
            $stmt->bindIntValue('kigyoCode', $aspitSession->workComCode());
        } else {
            $stmt->bindIntValue('shiiresakiCode', $aspitSession->workComCode());
        }
        $stmt->bindStrValue('createDateTime', $createDateTime);
        $stmt->bindStrValue('aspitId', $this->getAspitID());
        //更新処理
        return $stmt->executeSql();
    }
    //endregion

    //region マスタ単価反映処理関連のメソッド群
    /**
     * ・W_消費税計算_伝票単位HF／W_消費税計算_伝票単位MFの準備処理。
     *
     * １．ワークテーブルへ登録する。
     * ２．ストアドプロシージャを実行する。
     *
     * @param array  $criteria       検索条件
     * @param string $createDateTime 作成日時
     * @param string $insertDateTime 計算用ワーク登録日時
     * @throws AspitDatabaseException DBエラー発生時
     */
    public function prepareWTaxCalculate(array $criteria, string $createDateTime, string $insertDateTime)
    {
        $this->logger->debug('Tjf040Dao->prepareWTaxCalculate：W_消費税計算_伝票単位HFへの登録');
        $this->insertWTaxCalculateHF($createDateTime, $insertDateTime);

        $this->logger->debug('Tjf040Dao->prepareWTaxCalculate：W_消費税計算_伝票単位MFへの登録');
        $this->insertWTaxCalculateMF($criteria, $insertDateTime);

        $this->logger->debug('Tjf040Dao->prepareWTaxCalculate：ストアド [PW_消費税計算_伝票単位] の実行');
        $this->executePWTaxCalculateDenpyo($insertDateTime);
    }

    /**
     * 違算チェック処理
     *
     * ・WTJ_未出荷一覧.出荷確定ﾌﾗｸﾞを0にする。
     * ・違算NGの対象伝票の計算用ワークを削除する。
     *
     * @param array  $requestData    画面からのリクエストデータ
     * @param string $insertDateTime 計算用ワーク登録日時
     * @return bool 違算NGな伝票がある場合True
     * @throws AspitDatabaseException DBエラー発生時
     */
    public function selectExistIsanDataByTargetDenpyo(array $requestData, string $insertDateTime): bool
    {
        //SQL構築
        $sql = <<<SQL
SELECT
  [WTJ_未出荷一覧].[企業CD]
 ,[WTJ_未出荷一覧].[伝票番号]
FROM [WTJ_未出荷一覧] WITH(NOLOCK)
LEFT JOIN [S_仕入伝票HF] WITH(NOLOCK)
  ON [S_仕入伝票HF].[企業CD] = [WTJ_未出荷一覧].[企業CD]
  AND [S_仕入伝票HF].[企業伝票番号] = [WTJ_未出荷一覧].[伝票番号]
LEFT JOIN [S_仕入伝票ｻﾌﾞHF] WITH(NOLOCK)
  ON [S_仕入伝票ｻﾌﾞHF].[企業CD] = [WTJ_未出荷一覧].[企業CD]
  AND [S_仕入伝票ｻﾌﾞHF].[企業伝票番号] = [WTJ_未出荷一覧].[伝票番号]
LEFT JOIN [W_消費税計算_伝票単位HF] WITH(NOLOCK)
  ON [W_消費税計算_伝票単位HF].[AspitID] = [WTJ_未出荷一覧].[AspitID]
  AND [W_消費税計算_伝票単位HF].[IN_企業CD] = [WTJ_未出荷一覧].[企業CD]
  AND [W_消費税計算_伝票単位HF].[IN_企業伝票番号] = [WTJ_未出荷一覧].[伝票番号]
  AND [W_消費税計算_伝票単位HF].[IN_伝票種類区分] = 2
LEFT JOIN [M_企業仕入先] WITH(NOLOCK)
  ON [M_企業仕入先].[企業CD] = [WTJ_未出荷一覧].[企業CD]
  AND [M_企業仕入先].[仕入先CD] = [WTJ_未出荷一覧].[業者CD]
LEFT JOIN [M_企業] WITH(NOLOCK)
  ON [M_企業].[企業CD] = [WTJ_未出荷一覧].[企業CD]
LEFT JOIN [M_ｺﾝﾄﾛｰﾙ] WITH(NOLOCK)
  ON [M_ｺﾝﾄﾛｰﾙ].[ID] = 1
WHERE [WTJ_未出荷一覧].[作成日時] = :createDateTime
  AND [WTJ_未出荷一覧].[AspitID] = :aspitId
  AND [W_消費税計算_伝票単位HF].[作成日時] = :insertDateTime
  AND [WTJ_未出荷一覧].[出荷確定ﾌﾗｸﾞ] = 1
  AND (
    [M_企業仕入先].[伝票制御区分] = 1 AND [WTJ_未出荷一覧].[受注日] <> ''
    OR [M_企業仕入先].[伝票制御区分] = 2 AND ([WTJ_未出荷一覧].[受注日] <> '' OR [S_仕入伝票HF].[企業CD] > 0)
    OR [M_企業仕入先].[伝票制御区分] = 3 AND [S_仕入伝票HF].[企業CD] > 0
  )
  AND (
    CASE WHEN [M_ｺﾝﾄﾛｰﾙ].[新消費税開始日] > [WTJ_未出荷一覧].[売上日]
         THEN CASE WHEN ([S_仕入伝票HF].[伝票合計金額] + [S_仕入伝票HF].[伝票外税消費税金額])
                        <> ([W_消費税計算_伝票単位HF].[OUT_伝票合計金額] + [W_消費税計算_伝票単位HF].[OUT_伝票外税消費税金額])
                   THEN 1
                   WHEN ([S_仕入伝票HF].[店舗伝票合計金額] + [S_仕入伝票HF].[店舗伝票外税消費税金額])
                        <> ([W_消費税計算_伝票単位HF].[OUT_店舗伝票合計金額] + [W_消費税計算_伝票単位HF].[OUT_店舗伝票外税消費税金額])
                   THEN 1
                   ELSE 0
              END
         ELSE CASE WHEN ([S_仕入伝票HF].[伝票合計金額] - [S_仕入伝票ｻﾌﾞHF].[伝票内税消費税金額])
                        <> ([W_消費税計算_伝票単位HF].[OUT_伝票合計金額] - [W_消費税計算_伝票単位HF].[OUT_伝票内税消費税金額])
                   THEN 1
                   WHEN ([S_仕入伝票HF].[店舗伝票合計金額] - [S_仕入伝票ｻﾌﾞHF].[店舗伝票内税消費税金額])
                        <> ([W_消費税計算_伝票単位HF].[OUT_店舗伝票合計金額] - [W_消費税計算_伝票単位HF].[OUT_店舗伝票内税消費税金額])
                   THEN 1
                   WHEN ([S_仕入伝票HF].[伝票外税消費税金額] + [S_仕入伝票ｻﾌﾞHF].[伝票内税消費税金額])
                        <> ([W_消費税計算_伝票単位HF].[OUT_伝票外税消費税金額] + [W_消費税計算_伝票単位HF].[OUT_伝票内税消費税金額])
                   THEN 1
                   WHEN ([S_仕入伝票HF].[店舗伝票外税消費税金額] + [S_仕入伝票ｻﾌﾞHF].[店舗伝票内税消費税金額])
                        <> ([W_消費税計算_伝票単位HF].[OUT_店舗伝票外税消費税金額] + [W_消費税計算_伝票単位HF].[OUT_店舗伝票内税消費税金額])
                   THEN 1
                   WHEN [S_仕入伝票ｻﾌﾞHF].[伝票非課税対象金額]
                        <> [W_消費税計算_伝票単位HF].[OUT_伝票非課税対象金額]
                   THEN 1
                   WHEN [S_仕入伝票HF].[旧税率ﾌﾗｸﾞ]
                        <> [W_消費税計算_伝票単位HF].[OUT_旧税率フラグ]
                   THEN 1
                   ELSE 0
              END
    END = 1
    OR
    [dbo].fn_GetGetsudo([WTJ_未出荷一覧].[売上日],[M_企業].[決算日],[M_企業].[月度ﾌﾗｸﾞ])
    <> [dbo].fn_GetGetsudo([S_仕入伝票HF].[精算仕入日],[M_企業].[決算日],[M_企業].[月度ﾌﾗｸﾞ])
  )
SQL;
        //SQL実行
        $stmt = $this->prepare($sql);
        $stmt->bindStrValue('createDateTime', $requestData['createDateTime']);
        $stmt->bindStrValue('aspitId', $this->getAspitID());
        $stmt->bindStrValue('insertDateTime', $insertDateTime);
        $isanData = $stmt->selectArrayData();
        if (!count($isanData)) {
            //違算NG伝票なし
            return false;
        }

        //SQL構築（ワーク更新）
        $sql = <<<SQL
UPDATE [WTJ_未出荷一覧] SET
  [出荷確定ﾌﾗｸﾞ] = 0
WHERE [作成日時] = :createDateTime
  AND [AspitID] = :aspitId
  AND [企業CD] = :kigyoCode
  AND [伝票番号] = :denpyoNo
SQL;
        foreach ($isanData as $row) {
            //プリペアドステートメント
            $stmt = $this->prepare($sql);
            $stmt->bindStrValue('createDateTime', $requestData['createDateTime']);
            $stmt->bindStrValue('aspitId', $this->getAspitID());
            $stmt->bindIntValue('kigyoCode', $row['企業CD']);
            $stmt->bindIntValue('denpyoNo', $row['伝票番号']);
            //更新処理
            $stmt->executeSql();
        }

        //計算用ワーク削除
        //-- 条件句を生成
        $parameterInfoList = new ParameterInfoList();
        $parameterInfoList->addStrValue('createDateTime', $insertDateTime);
        $parameterInfoList->addStrValue('aspitId', $this->getAspitID());
        $paramList = [];
        foreach ($isanData as $index => $row) {
            $prefix = str_pad((string)$index, 4, '0', STR_PAD_LEFT);
            $paramList[] = [
                '企業CD'   => ':kigyoCode_' . $prefix,
                '伝票番号' => ':denpyoNo_' . $prefix,
            ];
            $parameterInfoList->addIntValue('kigyoCode_' . $prefix, $row['企業CD']);
            $parameterInfoList->addIntValue('denpyoNo_' . $prefix, $row['伝票番号']);
        }
        $tempSql = " AND ( ";
        foreach ($paramList as $key => $row) {
            $tempSql .= " [IN_企業CD] = " . $row['企業CD'] . " AND [IN_企業伝票番号] = " . $row['伝票番号'];
            if ($key < count($paramList) - 1) {
                $tempSql .= " OR ";
            }
        }
        $tempSql .= " ) ";

        //SQL構築(HF)
        $sql = <<<SQL
DELETE FROM [dbo].[W_消費税計算_伝票単位HF]
WHERE [作成日時] = :createDateTime
  AND [AspitID] = :aspitId
SQL;
        //プリペアドステートメント
        $stmt = $this->prepare($sql . $tempSql);
        $stmt->bindParameterInfoList($parameterInfoList);
        //更新処理
        $stmt->executeSql();

        //SQL構築(MF)
        $sql = <<<SQL
DELETE FROM [dbo].[W_消費税計算_伝票単位MF]
WHERE [作成日時] = :createDateTime
  AND [AspitID] = :aspitId
SQL;
        //プリペアドステートメント
        $stmt = $this->prepare($sql . $tempSql);
        $stmt->bindParameterInfoList($parameterInfoList);
        //更新処理
        $stmt->executeSql();

        //違算NG伝票あり
        return true;
    }

    /**
     * 伝票関連テーブルの更新処理（マスタ単価反映処理用）
     *
     * @param string $updateDateTimeMS 更新日時 (yyyy/MM/dd hh:mm:ss.FFFFFF)
     * @param string $insertDateTime   計算用ワーク登録日時
     * @param string $createDateTime   WTJ_未出荷一覧作成日時
     * @return int 登録件数
     * @throws AspitDatabaseException DBエラー発生時
     */
    public function updateDenpyoByMasterTankaReflect(string $updateDateTimeMS, string $insertDateTime, string $createDateTime): int
    {
        //更新日時 (yyyy/MM/dd hh:mm:ss)
        $updateDateTime = substr($updateDateTimeMS, 0, 19);

        $rowCount = 0;
        //S_入出荷予定伝票MFの更新
        $this->logger->debug('Tjf040Dao->updateDenpyoByMasterTankaReflect：S_入出荷予定伝票MFへの更新');
        $this->updateNyushukkaYoteiDenpyoMFByMasterTankaReflect($updateDateTime, $insertDateTime);
        //S_入出荷予定伝票HFの更新
        $this->logger->debug('Tjf040Dao->updateDenpyoByMasterTankaReflect：S_入出荷予定伝票HFへの更新');
        $this->updateNyushukkaYoteiDenpyoHFByMasterTankaReflect($updateDateTime, $insertDateTime);
        //S_入出荷予定伝票ｻﾌﾞHFの更新
        $this->logger->debug('Tjf040Dao->updateDenpyoByMasterTankaReflect：S_入出荷予定伝票ｻﾌﾞHFへの更新');
        $this->updateNyushukkaYoteiDenpyoSubHFByMasterTankaReflect($updateDateTime, $insertDateTime);
        //S_売上伝票MFの登録
        $this->logger->debug('Tjf040Dao->updateDenpyoByMasterTankaReflect：S_売上伝票MFへの登録');
        $rowCount += $this->insertUriageDenpyoMFByMasterTankaReflect($updateDateTime, $insertDateTime);
        //S_売上伝票HFの登録
        $this->logger->debug('Tjf040Dao->updateDenpyoByMasterTankaReflect：S_売上伝票HFへの登録');
        $rowCount += $this->insertUriageDenpyoHFByMasterTankaReflect($updateDateTime, $insertDateTime);
        //S_売上伝票ｻﾌﾞHFの登録
        $this->logger->debug('Tjf040Dao->updateDenpyoByMasterTankaReflect：S_売上伝票ｻﾌﾞHFへの登録');
        $rowCount += $this->insertUriageDenpyoSubHFByMasterTankaReflect($updateDateTime, $insertDateTime);
        //S_売上伝票ｻﾌﾞMFの登録
        $this->logger->debug('Tjf040Dao->updateDenpyoByShukkaFixed：S_売上伝票ｻﾌﾞMFへの登録');
        $rowCount += $this->insertUriageDenpyoSubMFByShukkaFixed($createDateTime, $updateDateTime);

        //WG_卸在庫引当食材の登録
        $this->logger->debug('Tjf040Dao->updateDenpyoByMasterTankaReflect：WG_卸在庫引当食材への登録');
        $this->insertWGStockReservedShokuzai($createDateTime, $updateDateTimeMS, false);

        //S_入出荷予定伝票HFの更新
        $this->logger->debug('Tjf040Dao->updateDenpyoByMasterTankaReflect：S_入出荷予定伝票HFへの更新');
        $this->updateNyushukkaYoteiDenpyoHFForShukkaFixedFlag($createDateTime, $updateDateTime);

        //J_電子帳簿データHF_納品明細書_仕入先の更新
        $this->logger->debug('Tjf040Dao->updateDenpyoByShukkaFixed：J_電子帳簿データHF_納品明細書_仕入先への更新');
        $this->updateDenshiChoboDenpyoHFForShukkaFixedFlag($createDateTime, $updateDateTime);

        //ストアド [PG_在庫引当] の実行
        $this->logger->debug('Tjf040Dao->updateDenpyoByMasterTankaReflect：ストアド [PG_在庫引当] の実行');
        $this->executePGStockReserved($updateDateTimeMS);

        //ストアド [PJ_売上伝票更新] の実行
        $this->logger->debug('Tjf040Dao->updateDenpyoByMasterTankaReflect：ストアド [PJ_売上伝票更新] の実行');
        $this->executePJUriageDenpyoUpdate($createDateTime);

        //ストアド [PW_違算チェック_複数伝票]の実行
        $this->logger->debug('Tjf040Dao->updateDenpyoByMasterTankaReflect：ストアド [PW_違算チェック_複数伝票] の実行');
        $this->executePWIsanCheckMultipleDenpyo($createDateTime);

        return $rowCount;
    }

    /**
     * W_消費税計算_伝票単位HFへの登録処理。
     *
     * @param string $createDateTime 作成日時
     * @param string $insertDateTime 計算用ワーク登録日時
     * @return int 登録件数
     * @throws AspitDatabaseException DBエラー発生時
     */
    private function insertWTaxCalculateHF(string $createDateTime, string $insertDateTime): int
    {
        //伝票種類区分
        $nyushukka = DenpyoTypeKubun::NYUSHUKKA;
        $uriage = DenpyoTypeKubun::URIAGE;

        //SQL構築
        $sql = <<<SQL
INSERT INTO [W_消費税計算_伝票単位HF]
(
  [作成日時]
, [AspitID]
, [IN_伝票種類区分]
, [IN_企業CD]
, [IN_企業伝票番号]
, [IN_店舗CD]
, [IN_仕入先CD]
, [IN_仕入先営業所CD]
, [IN_基準日]
, [IN_伝票区分]
, [IN_返品元年月]
, [IN_旧税率フラグ]
, [IN_M企業仕入先_締日]
, [IN_M企業仕入先_消費税端数桁数]
, [IN_M企業仕入先_消費税端数処理区分]
, [IN_M企業仕入先_合計端数桁数]
, [IN_M企業仕入先_合計端数処理区分]
, [IN_M企業仕入先_消費税計算方法切替月度]
, [IN_M企業仕入先_消費税計算方法区分]
)
SELECT
  :insertDateTime AS [作成日時]
, [WTJ_未出荷一覧].[AspitID]
, [伝票種類].[伝票種類区分]
, [S_入出荷予定伝票HF].[企業CD]
, [S_入出荷予定伝票HF].[企業伝票番号]
, [S_入出荷予定伝票HF].[店舗CD]
, [S_入出荷予定伝票HF].[仕入先CD]
, [S_入出荷予定伝票HF].[仕入先営業所CD]
, [S_入出荷予定伝票HF].[仕入日]
, [S_入出荷予定伝票HF].[伝票区分]
, ISNULL([S_入出荷予定伝票HF].[返品元年月], '')
, CASE WHEN [伝票種類].[伝票種類区分] = 1 THEN ISNULL([S_入出荷予定伝票HF].[旧税率ﾌﾗｸﾞ], 0) ELSE 0 END
, [M_企業仕入先].[締日]
, [M_企業仕入先].[消費税端数桁数]
, [M_企業仕入先].[消費税端数処理区分]
, [M_企業仕入先].[合計端数桁数]
, [M_企業仕入先].[合計端数処理区分]
, [M_企業仕入先].[消費税計算方法切替月度]
, [M_企業仕入先].[消費税計算方法区分]
FROM (
  SELECT {$nyushukka} AS [伝票種類区分]
  UNION ALL
  SELECT {$uriage} AS [伝票種類区分]
) AS [伝票種類]
CROSS JOIN [WTJ_未出荷一覧] WITH(NOLOCK)
LEFT JOIN [S_入出荷予定伝票HF] WITH(NOLOCK)
  ON [S_入出荷予定伝票HF].[企業CD] = [WTJ_未出荷一覧].[企業CD]
  AND [S_入出荷予定伝票HF].[企業伝票番号] = [WTJ_未出荷一覧].[伝票番号]
LEFT JOIN [M_企業仕入先] WITH(NOLOCK)
  ON [M_企業仕入先].[企業CD] = [S_入出荷予定伝票HF].[企業CD]
  AND [M_企業仕入先].[仕入先CD] = [S_入出荷予定伝票HF].[仕入先CD]
LEFT JOIN (
  SELECT
    [企業CD]
  , [仕入先CD]
  , MAX([買掛締年月日]) AS [最大買掛締年月日]
  FROM [VJ_買掛締] WITH(NOLOCK)
  GROUP BY
    [企業CD]
  , [仕入先CD]
) AS [最大買掛締]
  ON [S_入出荷予定伝票HF].[企業CD] = [最大買掛締].[企業CD]
  AND [S_入出荷予定伝票HF].[仕入先CD] = [最大買掛締].[仕入先CD]
WHERE [WTJ_未出荷一覧].[作成日時] = :createDateTime
  AND [WTJ_未出荷一覧].[AspitID] = :aspitId
  AND [WTJ_未出荷一覧].[出荷確定ﾌﾗｸﾞ] = 1
  AND (
       [最大買掛締].[最大買掛締年月日] < [S_入出荷予定伝票HF].[精算仕入日]
    OR [最大買掛締].[最大買掛締年月日] IS NULL
  )
  AND [S_入出荷予定伝票HF].[出荷確定ﾌﾗｸﾞ] = 0
  AND (
       [伝票種類].[伝票種類区分] = {$uriage}
    OR [伝票種類].[伝票種類区分] = {$nyushukka} AND [M_企業仕入先].[ﾏｽﾀ単価自動反映区分] = 1
  )
SQL;
        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindStrValue('insertDateTime', $insertDateTime);
        $stmt->bindStrValue('createDateTime', $createDateTime);
        $stmt->bindStrValue('aspitId', $this->getAspitID());
        //更新処理
        return $stmt->executeSql();
    }

    /**
     * W_消費税計算_伝票単位MFへの登録処理。
     *
     * @param array  $criteria       検索条件
     * @param string $createDateTime 計算用ワーク登録日時
     * @return int 登録件数
     * @throws AspitDatabaseException DBエラー発生時
     */
    private function insertWTaxCalculateMF(array $criteria, string $createDateTime): int
    {
        //伝票種類区分
        $nyushukka = DenpyoTypeKubun::NYUSHUKKA;

        //SQL構築
        $sql = <<<SQL
INSERT INTO [W_消費税計算_伝票単位MF]
(
  [作成日時]
, [AspitID]
, [IN_伝票種類区分]
, [IN_企業CD]
, [IN_企業伝票番号]
, [IN_行番号]
, [IN_企業食材CD]
, [IN_業者食材CD]
, [IN_仕入数量]
, [IN_店舗単価]
, [IN_単価]
, [IN_消費税区分]
, [IN_消費税率区分]
)
SELECT
  [W_消費税計算_伝票単位HF].[作成日時]
, [W_消費税計算_伝票単位HF].[AspitID]
, [W_消費税計算_伝票単位HF].[IN_伝票種類区分]
, [S_入出荷予定伝票MF].[企業CD]
, [S_入出荷予定伝票MF].[企業伝票番号]
, [S_入出荷予定伝票MF].[行番号]
, [S_入出荷予定伝票MF].[企業食材CD]
, [S_入出荷予定伝票MF].[業者食材CD]
, [S_入出荷予定伝票MF].[仕入数量]
, ISNULL(
    CASE WHEN [IN_伝票種類区分] = {$nyushukka} AND [店舗使用食材単価一覧].[相場品区分] = 2
         THEN [S_入出荷予定伝票MF].[店舗仕入単価]
         ELSE CASE WHEN [店舗使用食材単価一覧].[相場品区分] = 2 AND [M_店舗].[FC区分] = 0 THEN [S_入出荷予定伝票MF].[仕入単価]
                   WHEN [店舗使用食材単価一覧].[相場品区分] = 2 AND [M_店舗].[FC区分] = 1 THEN [S_入出荷予定伝票MF].[店舗仕入単価]
                   WHEN [店舗使用食材単価一覧].[相場品区分] <> 2 AND [M_店舗].[FC区分] = 0
                       THEN CASE WHEN [店舗使用食材単価一覧].[店舗毎単価使用区分] = 1 AND ISNULL([店舗使用食材単価一覧].[適用開始日_店舗毎], '') <> ''
                           AND [店舗使用食材単価一覧].[適用開始日_店舗毎] <= [S_入出荷予定伝票HF].[仕入日] AND [S_入出荷予定伝票HF].[仕入日] <= [店舗使用食材単価一覧].[適用終了日_店舗毎]
                           THEN 本部売価_店舗毎_1
                           ELSE [店舗使用食材単価一覧].[本部売価]
                       END
                   WHEN [店舗使用食材単価一覧].[相場品区分] <> 2 AND [M_店舗].[FC区分] = 1
                       THEN CASE WHEN [店舗使用食材単価一覧].[店舗毎単価使用区分] = 1 AND ISNULL([店舗使用食材単価一覧].[適用開始日_店舗毎], '') <> ''
                           AND [店舗使用食材単価一覧].[適用開始日_店舗毎] <= [S_入出荷予定伝票HF].[仕入日] AND [S_入出荷予定伝票HF].[仕入日] <= [店舗使用食材単価一覧].[適用終了日_店舗毎]
                           THEN 店舗売価_店舗毎
                           ELSE [店舗使用食材単価一覧].[店舗売価]
                       END
              ELSE 0
         END
    END
  , 0) AS [店舗単価]
, ISNULL(
    CASE WHEN [店舗使用食材単価一覧].[相場品区分] = 2
         THEN [S_入出荷予定伝票MF].[仕入単価]
         ELSE CASE WHEN [店舗使用食材単価一覧].[店舗毎単価使用区分] = 1 AND ISNULL([店舗使用食材単価一覧].[適用開始日_店舗毎], '') <> ''
             AND [店舗使用食材単価一覧].[適用開始日_店舗毎] <= [S_入出荷予定伝票HF].[仕入日] AND [S_入出荷予定伝票HF].[仕入日] <= [店舗使用食材単価一覧].[適用終了日_店舗毎]
             THEN 本部売価_店舗毎_2
             ELSE [店舗使用食材単価一覧].[本部売価]
         END
    END
  , 0) AS [単価]
, ISNULL(
    CASE WHEN CASE WHEN ISNULL([M_業者企業食材].[新消費税区分開始日], '') = ''
                   THEN '9999/99/99'
                   ELSE [M_業者企業食材].[新消費税区分開始日]
              END <= [S_入出荷予定伝票HF].[仕入日]
         THEN [M_業者企業食材].[新消費税区分]
         ELSE [M_業者企業食材].[消費税区分]
    END
  , 0) AS [消費税区分]
, ISNULL([M_業者企業食材].[消費税率区分], 0) AS [消費税率区分]
FROM [W_消費税計算_伝票単位HF] WITH(NOLOCK)
LEFT JOIN [S_入出荷予定伝票MF] WITH(NOLOCK)
  ON [S_入出荷予定伝票MF].[企業CD] = [W_消費税計算_伝票単位HF].[IN_企業CD]
  AND [S_入出荷予定伝票MF].[企業伝票番号] = [W_消費税計算_伝票単位HF].[IN_企業伝票番号]
LEFT JOIN [S_入出荷予定伝票HF] WITH(NOLOCK)
  ON [S_入出荷予定伝票HF].[企業CD] = [S_入出荷予定伝票MF].[企業CD]
  AND [S_入出荷予定伝票HF].[企業伝票番号] = [S_入出荷予定伝票MF].[企業伝票番号]
LEFT JOIN (
  SELECT 0 AS 企業CD, 0 AS 企業食材CD, 0 AS 店舗CD, 0 AS 仕入先CD, 0 AS 業者食材CD, 0 AS 開始日, 0 AS 終了日, 0 AS 相場品区分, 0 AS 本部売価, 0 AS 店舗売価
) AS [店舗使用食材単価一覧]
  ON [S_入出荷予定伝票MF].[企業CD] = [店舗使用食材単価一覧].[企業CD]
  AND [S_入出荷予定伝票HF].[店舗CD] = [店舗使用食材単価一覧].[店舗CD]
  AND [S_入出荷予定伝票HF].[仕入先CD] = [店舗使用食材単価一覧].[仕入先CD]
  AND [S_入出荷予定伝票MF].[企業食材CD] = [店舗使用食材単価一覧].[企業食材CD]
  AND [S_入出荷予定伝票HF].[仕入日] >= [店舗使用食材単価一覧].[開始日]
  AND [S_入出荷予定伝票HF].[仕入日] < [店舗使用食材単価一覧].[終了日]
LEFT JOIN [M_業者企業食材] WITH(NOLOCK)
  ON [M_業者企業食材].[企業CD] = [S_入出荷予定伝票HF].[企業CD]
  AND [M_業者企業食材].[業者CD] = [S_入出荷予定伝票HF].[仕入先CD]
  AND [M_業者企業食材].[企業食材CD] = [S_入出荷予定伝票MF].[企業食材CD]
  AND [M_業者企業食材].[業者食材CD] = [S_入出荷予定伝票MF].[業者食材CD]
LEFT JOIN [M_店舗] WITH(NOLOCK)
  ON [M_店舗].[企業CD] = [S_入出荷予定伝票HF].[企業CD]
  AND [M_店舗].[店舗CD] = [S_入出荷予定伝票HF].[店舗CD]
WHERE [W_消費税計算_伝票単位HF].[作成日時] = :createDateTime
  AND [W_消費税計算_伝票単位HF].[AspitID] = :aspitId
SQL;
        //サブクエリの生成
        $option = [
            'kigyo'      => true,
            'shiiresaki' => true,
            'baika'      => true,
            'perTenpo'   => true,
        ];
        $replaceSql = $this->getTenpoUsableShokuzaiSubQuery($criteria['kigyo'], $criteria['tenpo'], $option);
        $sql = str_replace('SELECT 0 AS 企業CD, 0 AS 企業食材CD, 0 AS 店舗CD, 0 AS 仕入先CD, 0 AS 業者食材CD, 0 AS 開始日, 0 AS 終了日, 0 AS 相場品区分, 0 AS 本部売価, 0 AS 店舗売価', $replaceSql, $sql);

        $existsList = $this->getExistsList($criteria['kigyo'], $criteria['tenpo'], $option);
        $sql = str_replace('本部売価_店舗毎_1', $this->getHonbuBaikaPerTenpo($existsList, '店舗使用食材単価一覧', '[S_入出荷予定伝票HF].[仕入日]'), $sql);
        $sql = str_replace('本部売価_店舗毎_2', $this->getHonbuBaikaPerTenpo($existsList, '店舗使用食材単価一覧', '[S_入出荷予定伝票HF].[仕入日]'), $sql);
        $sql = str_replace('店舗売価_店舗毎', $this->getTenpoBaikaPerTenpo($existsList, '店舗使用食材単価一覧', '[S_入出荷予定伝票HF].[仕入日]'), $sql);

        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindStrValue('createDateTime', $createDateTime);
        $stmt->bindStrValue('aspitId', $this->getAspitID());
        //更新処理
        return $stmt->executeSql();
    }

    /**
     * ストアド [PW_消費税計算_伝票単位] の実行処理。
     *
     * @param string $createDateTime 計算用ワーク登録日時
     * @throws AspitDatabaseException DBエラー発生時
     */
    private function executePWTaxCalculateDenpyo(string $createDateTime)
    {
        //[PW_消費税計算_伝票単位] 作成日時, AspitID
        $sql = 'EXECUTE [dbo].[PW_消費税計算_伝票単位] :varCreateDateTime, :varAspitId';
        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindStrValue('varCreateDateTime', $createDateTime);
        $stmt->bindStrValue('varAspitId', $this->getAspitID());
        //ストアドプロシージャの実行
        $stmt->executeProcedure('PW_消費税計算_伝票単位');
        //計算の結果、店舗伝票合計金額がNULLのレコードが存在すればエラー扱いとする
        if ($this->selectExistsIsNullOutTenpoDenpyoSummaryKingaku($createDateTime)) {
            throw new AspitDatabaseException('店舗伝票合計金額が正しくないため登録できません', CODE_COMMAND_ERROR);
        }
    }

    /**
     * S_入出荷予定伝票MFの更新処理（マスタ単価反映処理用）
     *
     * @param string $updateDateTime 更新日時
     * @param string $createDateTime 計算用ワーク登録日時
     * @return int 更新件数
     * @throws AspitDatabaseException DBエラー発生時
     */
    private function updateNyushukkaYoteiDenpyoMFByMasterTankaReflect(string $updateDateTime, string $createDateTime): int
    {
        $sql = <<<SQL
UPDATE [S_入出荷予定伝票MF] SET
  [店舗仕入単価]   = [W_消費税計算_伝票単位MF].[IN_店舗単価]
, [店舗仕入金額]   = [W_消費税計算_伝票単位MF].[OUT_店舗仕入金額]
, [仕入単価]       = [W_消費税計算_伝票単位MF].[IN_単価]
, [仕入金額]       = [W_消費税計算_伝票単位MF].[OUT_仕入金額]
, [消費税区分]     = [W_消費税計算_伝票単位MF].[IN_消費税区分]
, [消費税率区分]   = [W_消費税計算_伝票単位MF].[IN_消費税率区分]
, [店舗税抜単価]   = [W_消費税計算_伝票単位MF].[OUT_店舗税抜単価]
, [税抜単価]       = [W_消費税計算_伝票単位MF].[OUT_税抜単価]
, [店舗単価消費税] = [W_消費税計算_伝票単位MF].[OUT_店舗単価消費税]
, [単価消費税]     = [W_消費税計算_伝票単位MF].[OUT_単価消費税]
, [ﾕｰｻﾞID]         = :userId
, [更新日付]       = :updateDateTime
FROM [W_消費税計算_伝票単位MF] WITH(NOLOCK)
WHERE [作成日時] = :createDateTime
  AND [AspitID] = :aspitId
  AND [企業CD] = [W_消費税計算_伝票単位MF].[IN_企業CD]
  AND [企業伝票番号] = [W_消費税計算_伝票単位MF].[IN_企業伝票番号]
  AND [行番号] = [W_消費税計算_伝票単位MF].[IN_行番号]
  AND [IN_伝票種類区分] = 1
SQL;

        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindStrValue('userId', $this->getAspitSession()->logonUserId());
        $stmt->bindStrValue('updateDateTime', $updateDateTime);
        $stmt->bindStrValue('createDateTime', $createDateTime);
        $stmt->bindStrValue('aspitId', $this->getAspitID());
        //更新処理
        return $stmt->executeSql();
    }

    /**
     * S_入出荷予定伝票HFの更新処理（マスタ単価反映処理用）
     *
     * @param string $updateDateTime 更新日時
     * @param string $createDateTime 計算用ワーク登録日時
     * @return int 更新件数
     * @throws AspitDatabaseException DBエラー発生時
     */
    private function updateNyushukkaYoteiDenpyoHFByMasterTankaReflect(string $updateDateTime, string $createDateTime): int
    {
        $sql = <<<SQL
UPDATE [S_入出荷予定伝票HF] SET
  [店舗伝票合計金額]                    = [W_消費税計算_伝票単位HF].[OUT_店舗伝票合計金額]
, [店舗伝票外税対象金額]                = [W_消費税計算_伝票単位HF].[OUT_店舗伝票外税対象金額]
, [店舗伝票外税消費税金額]              = [W_消費税計算_伝票単位HF].[OUT_店舗伝票外税消費税金額]
, [伝票合計金額]                        = [W_消費税計算_伝票単位HF].[OUT_伝票合計金額]
, [伝票外税対象金額]                    = [W_消費税計算_伝票単位HF].[OUT_伝票外税対象金額]
, [伝票外税消費税金額]                  = [W_消費税計算_伝票単位HF].[OUT_伝票外税消費税金額]
, [返品元年月]                          = [W_消費税計算_伝票単位HF].[IN_返品元年月]
, [旧税率ﾌﾗｸﾞ]                          = [W_消費税計算_伝票単位HF].[OUT_旧税率フラグ]
, [店舗伝票外税対象金額_標準税率対象]   = [W_消費税計算_伝票単位HF].[OUT_店舗伝票外税対象金額_標準税率対象]
, [店舗伝票外税対象金額_軽減税率対象]   = [W_消費税計算_伝票単位HF].[OUT_店舗伝票外税対象金額_軽減税率対象]
, [店舗伝票外税消費税金額_標準税率対象] = [W_消費税計算_伝票単位HF].[OUT_店舗伝票外税消費税金額_標準税率対象]
, [店舗伝票外税消費税金額_軽減税率対象] = [W_消費税計算_伝票単位HF].[OUT_店舗伝票外税消費税金額_軽減税率対象]
, [伝票外税対象金額_標準税率対象]       = [W_消費税計算_伝票単位HF].[OUT_伝票外税対象金額_標準税率対象]
, [伝票外税対象金額_軽減税率対象]       = [W_消費税計算_伝票単位HF].[OUT_伝票外税対象金額_軽減税率対象]
, [伝票外税消費税金額_標準税率対象]     = [W_消費税計算_伝票単位HF].[OUT_伝票外税消費税金額_標準税率対象]
, [伝票外税消費税金額_軽減税率対象]     = [W_消費税計算_伝票単位HF].[OUT_伝票外税消費税金額_軽減税率対象]
, [ﾕｰｻﾞID]                              = :userId
, [更新日付]                            = :updateDateTime
FROM [W_消費税計算_伝票単位HF] WITH(NOLOCK)
WHERE [作成日時] = :createDateTime
  AND [AspitID] = :aspitId
  AND [企業CD] = [W_消費税計算_伝票単位HF].[IN_企業CD]
  AND [企業伝票番号] = [W_消費税計算_伝票単位HF].[IN_企業伝票番号]
  AND [IN_伝票種類区分] = 1
SQL;

        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindStrValue('userId', $this->getAspitSession()->logonUserId());
        $stmt->bindStrValue('updateDateTime', $updateDateTime);
        $stmt->bindStrValue('createDateTime', $createDateTime);
        $stmt->bindStrValue('aspitId', $this->getAspitID());
        //更新処理
        return $stmt->executeSql();
    }

    /**
     * S_入出荷予定伝票ｻﾌﾞHFの更新処理（マスタ単価反映処理用）
     *
     * @param string $updateDateTime 更新日時
     * @param string $createDateTime 計算用ワーク登録日時
     * @return int 更新件数
     * @throws AspitDatabaseException DBエラー発生時
     */
    private function updateNyushukkaYoteiDenpyoSubHFByMasterTankaReflect(string $updateDateTime, string $createDateTime): int
    {
        $sql = <<<SQL
UPDATE [S_入出荷予定伝票ｻﾌﾞHF] SET
  [店舗伝票内税消費税金額]                = [W_消費税計算_伝票単位HF].[OUT_店舗伝票内税消費税金額]
, [伝票内税消費税金額]                    = [W_消費税計算_伝票単位HF].[OUT_伝票内税消費税金額]
, [消費税率]                              = [W_消費税計算_伝票単位HF].[OUT_消費税率]
, [消費税率_軽減]                         = [W_消費税計算_伝票単位HF].[OUT_消費税率_軽減]
, [店舗伝票内税対象金額]                  = [W_消費税計算_伝票単位HF].[OUT_店舗伝票内税対象金額]
, [店舗伝票内税対象金額_標準税率対象]     = [W_消費税計算_伝票単位HF].[OUT_店舗伝票内税対象金額_標準税率対象]
, [店舗伝票内税対象金額_軽減税率対象]     = [W_消費税計算_伝票単位HF].[OUT_店舗伝票内税対象金額_軽減税率対象]
, [店舗伝票内税消費税金額_標準税率対象]   = [W_消費税計算_伝票単位HF].[OUT_店舗伝票内税消費税金額_標準税率対象]
, [店舗伝票内税消費税金額_軽減税率対象]   = [W_消費税計算_伝票単位HF].[OUT_店舗伝票内税消費税金額_軽減税率対象]
, [伝票内税対象金額]                      = [W_消費税計算_伝票単位HF].[OUT_伝票内税対象金額]
, [伝票内税対象金額_標準税率対象]         = [W_消費税計算_伝票単位HF].[OUT_伝票内税対象金額_標準税率対象]
, [伝票内税対象金額_軽減税率対象]         = [W_消費税計算_伝票単位HF].[OUT_伝票内税対象金額_軽減税率対象]
, [伝票内税消費税金額_標準税率対象]       = [W_消費税計算_伝票単位HF].[OUT_伝票内税消費税金額_標準税率対象]
, [伝票内税消費税金額_軽減税率対象]       = [W_消費税計算_伝票単位HF].[OUT_伝票内税消費税金額_軽減税率対象]
, [伝票非課税対象金額]                    = [W_消費税計算_伝票単位HF].[OUT_伝票非課税対象金額]
, [店舗伝票非課税対象金額]                = [W_消費税計算_伝票単位HF].[OUT_店舗伝票非課税対象金額]
, [ﾕｰｻﾞID]                                = :userId
, [更新日付]                              = :updateDateTime
FROM [W_消費税計算_伝票単位HF] WITH(NOLOCK)
WHERE [作成日時] = :createDateTime
  AND [AspitID] = :aspitId
  AND [企業CD] = [W_消費税計算_伝票単位HF].[IN_企業CD]
  AND [企業伝票番号] = [W_消費税計算_伝票単位HF].[IN_企業伝票番号]
  AND [IN_伝票種類区分] = 1
SQL;

        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindStrValue('userId', $this->getAspitSession()->logonUserId());
        $stmt->bindStrValue('updateDateTime', $updateDateTime);
        $stmt->bindStrValue('createDateTime', $createDateTime);
        $stmt->bindStrValue('aspitId', $this->getAspitID());
        //更新処理
        return $stmt->executeSql();
    }

    /**
     * S_売上伝票MFの登録処理（マスタ単価反映処理用）
     *
     * @param string $updateDateTime 更新日時
     * @param string $createDateTime 計算用ワーク登録日時
     * @return int 件数
     * @throws AspitDatabaseException DBエラー発生時
     */
    private function insertUriageDenpyoMFByMasterTankaReflect(string $updateDateTime, string $createDateTime): int
    {
        //SQL構築
        $sql = <<<SQL
INSERT INTO [S_売上伝票MF]
(
  [企業CD]
, [企業伝票番号]
, [行番号]
, [企業食材CD]
, [業者食材CD]
, [発注数量]
, [出荷数量]
, [売上数量]
, [店舗売上単価]
, [店舗売上金額]
, [売上単価]
, [売上金額]
, [摘要CD]
, [摘要文言]
, [ﾕｰｻﾞID]
, [更新日付]
, [消費税区分]
, [消費税率区分]
, [税抜単価]
, [店舗税抜単価]
, [単価消費税]
, [店舗単価消費税]
)
SELECT
  [W_消費税計算_伝票単位MF].[IN_企業CD]
, [W_消費税計算_伝票単位MF].[IN_企業伝票番号]
, [W_消費税計算_伝票単位MF].[IN_行番号]
, [S_入出荷予定伝票MF].[企業食材CD]
, [S_入出荷予定伝票MF].[業者食材CD]
, [S_入出荷予定伝票MF].[発注数量]
, [S_入出荷予定伝票MF].[出荷数量]
, [S_入出荷予定伝票MF].[仕入数量]
, [W_消費税計算_伝票単位MF].[IN_店舗単価]
, [W_消費税計算_伝票単位MF].[OUT_店舗仕入金額]
, [W_消費税計算_伝票単位MF].[IN_単価]
, [W_消費税計算_伝票単位MF].[OUT_仕入金額]
, [S_入出荷予定伝票MF].[摘要CD]
, [S_入出荷予定伝票MF].[摘要文言]
, :userId AS [ﾕｰｻﾞID]
, :updateDateTime AS [更新日付]
, [W_消費税計算_伝票単位MF].[IN_消費税区分]
, [W_消費税計算_伝票単位MF].[IN_消費税率区分]
, [W_消費税計算_伝票単位MF].[OUT_税抜単価]
, [W_消費税計算_伝票単位MF].[OUT_店舗税抜単価]
, [W_消費税計算_伝票単位MF].[OUT_単価消費税]
, [W_消費税計算_伝票単位MF].[OUT_店舗単価消費税]
FROM [W_消費税計算_伝票単位MF] WITH(NOLOCK)
INNER JOIN [S_入出荷予定伝票MF] WITH(NOLOCK)
  ON [S_入出荷予定伝票MF].[企業CD] = [W_消費税計算_伝票単位MF].[IN_企業CD]
  AND [S_入出荷予定伝票MF].[企業伝票番号] = [W_消費税計算_伝票単位MF].[IN_企業伝票番号]
  AND [S_入出荷予定伝票MF].[行番号] = [W_消費税計算_伝票単位MF].[IN_行番号]
WHERE [作成日時] = :createDateTime
  AND [AspitID] = :aspitId
  AND [IN_伝票種類区分] = 2
SQL;

        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindStrValue('userId', $this->getAspitSession()->logonUserId());
        $stmt->bindStrValue('updateDateTime', $updateDateTime);
        $stmt->bindStrValue('createDateTime', $createDateTime);
        $stmt->bindStrValue('aspitId', $this->getAspitID());
        //更新処理
        return $stmt->executeSql();
    }

    /**
     * S_売上伝票HFの登録処理（マスタ単価反映処理用）
     *
     * @param string $updateDateTime 更新日時
     * @param string $createDateTime 計算用ワーク登録日時
     * @return int 件数
     * @throws AspitDatabaseException DBエラー発生時
     */
    private function insertUriageDenpyoHFByMasterTankaReflect(string $updateDateTime, string $createDateTime): int
    {
        //SQL構築
        $sql = <<<SQL
INSERT INTO [S_売上伝票HF]
(
  [企業CD]
, [企業伝票番号]
, [元企業伝票番号]
, [仕入先企業伝票番号]
, [店舗CD]
, [部門CD]
, [仕入先CD]
, [仕入先営業所CD]
, [科目CD]
, [発注日]
, [出荷日]
, [売上日]
, [検品区分]
, [伝票区分]
, [支払区分]
, [店舗伝票合計金額]
, [店舗伝票外税対象金額]
, [店舗伝票外税消費税金額]
, [伝票合計金額]
, [伝票外税対象金額]
, [伝票外税消費税金額]
, [更新ﾌﾗｸﾞ]
, [確定日時]
, [伝票発行区分]
, [備考]
, [摘要設定]
, [ﾕｰｻﾞID]
, [更新日付]
, [返品元年月]
, [旧税率ﾌﾗｸﾞ]
, [店舗伝票外税対象金額_標準税率対象]
, [店舗伝票外税対象金額_軽減税率対象]
, [店舗伝票外税消費税金額_標準税率対象]
, [店舗伝票外税消費税金額_軽減税率対象]
, [伝票外税対象金額_標準税率対象]
, [伝票外税対象金額_軽減税率対象]
, [伝票外税消費税金額_標準税率対象]
, [伝票外税消費税金額_軽減税率対象]
)
SELECT
  [W_消費税計算_伝票単位HF].[IN_企業CD]
, [W_消費税計算_伝票単位HF].[IN_企業伝票番号]
, [S_入出荷予定伝票HF].[元企業伝票番号]
, [S_入出荷予定伝票HF].[仕入先伝票番号]
, [S_入出荷予定伝票HF].[店舗CD]
, [S_入出荷予定伝票HF].[部門CD]
, [S_入出荷予定伝票HF].[仕入先CD]
, [S_入出荷予定伝票HF].[仕入先営業所CD]
, [S_入出荷予定伝票HF].[科目CD]
, [S_入出荷予定伝票HF].[発注日]
, [S_入出荷予定伝票HF].[仕入日]
, [S_入出荷予定伝票HF].[精算仕入日]
, [S_入出荷予定伝票HF].[検品区分]
, [S_入出荷予定伝票HF].[伝票区分]
, [S_入出荷予定伝票HF].[支払区分]
, [W_消費税計算_伝票単位HF].[OUT_店舗伝票合計金額]
, [W_消費税計算_伝票単位HF].[OUT_店舗伝票外税対象金額]
, [W_消費税計算_伝票単位HF].[OUT_店舗伝票外税消費税金額]
, [W_消費税計算_伝票単位HF].[OUT_伝票合計金額]
, [W_消費税計算_伝票単位HF].[OUT_伝票外税対象金額]
, [W_消費税計算_伝票単位HF].[OUT_伝票外税消費税金額]
, [S_入出荷予定伝票HF].[更新ﾌﾗｸﾞ]
, :fixedDateTime AS [確定日時]
, CASE WHEN [S_入出荷予定伝票HF].[更新ﾌﾗｸﾞ] = 9 THEN 1 ELSE [S_入出荷予定伝票HF].[伝票発行区分] END
, ''
, ISNULL([S_入出荷予定伝票HF].[摘要設定], 0)
, :userId AS [ﾕｰｻﾞID]
, :updateDateTime AS [更新日付]
, [W_消費税計算_伝票単位HF].[IN_返品元年月]
, [W_消費税計算_伝票単位HF].[OUT_旧税率フラグ]
, [W_消費税計算_伝票単位HF].[OUT_店舗伝票外税対象金額_標準税率対象]
, [W_消費税計算_伝票単位HF].[OUT_店舗伝票外税対象金額_軽減税率対象]
, [W_消費税計算_伝票単位HF].[OUT_店舗伝票外税消費税金額_標準税率対象]
, [W_消費税計算_伝票単位HF].[OUT_店舗伝票外税消費税金額_軽減税率対象]
, [W_消費税計算_伝票単位HF].[OUT_伝票外税対象金額_標準税率対象]
, [W_消費税計算_伝票単位HF].[OUT_伝票外税対象金額_軽減税率対象]
, [W_消費税計算_伝票単位HF].[OUT_伝票外税消費税金額_標準税率対象]
, [W_消費税計算_伝票単位HF].[OUT_伝票外税消費税金額_軽減税率対象]
FROM [W_消費税計算_伝票単位HF] WITH(NOLOCK)
INNER JOIN [S_入出荷予定伝票HF] WITH(NOLOCK)
  ON [W_消費税計算_伝票単位HF].[IN_企業CD] = [S_入出荷予定伝票HF].[企業CD]
  AND [W_消費税計算_伝票単位HF].[IN_企業伝票番号] = [S_入出荷予定伝票HF].[企業伝票番号]
WHERE [作成日時] = :createDateTime
  AND [AspitID] = :aspitId
  AND [IN_伝票種類区分] = 2
SQL;

        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindStrValue('fixedDateTime', $updateDateTime);
        $stmt->bindStrValue('userId', $this->getAspitSession()->logonUserId());
        $stmt->bindStrValue('updateDateTime', $updateDateTime);
        $stmt->bindStrValue('createDateTime', $createDateTime);
        $stmt->bindStrValue('aspitId', $this->getAspitID());
        //更新処理
        return $stmt->executeSql();
    }

    /**
     * S_売上伝票ｻﾌﾞHFの登録処理（マスタ単価反映処理用）
     *
     * @param string $updateDateTime 更新日時
     * @param string $createDateTime 計算用ワーク登録日時
     * @return int 件数
     * @throws AspitDatabaseException DBエラー発生時
     */
    private function insertUriageDenpyoSubHFByMasterTankaReflect(string $updateDateTime, string $createDateTime): int
    {
        //SQL構築
        $sql = <<<SQL
INSERT INTO [S_売上伝票ｻﾌﾞHF]
(
  [企業CD]
, [企業伝票番号]
, [配送ﾊﾟﾀｰﾝCD]
, [消費税率]
, [ﾋﾟｯｷﾝｸﾞ日]
, [店舗伝票内税消費税金額]
, [伝票内税消費税金額]
, [ﾕｰｻﾞID]
, [更新日付]
, [消費税率_軽減]
, [店舗伝票内税対象金額]
, [店舗伝票内税対象金額_標準税率対象]
, [店舗伝票内税対象金額_軽減税率対象]
, [店舗伝票内税消費税金額_標準税率対象]
, [店舗伝票内税消費税金額_軽減税率対象]
, [伝票内税対象金額]
, [伝票内税対象金額_標準税率対象]
, [伝票内税対象金額_軽減税率対象]
, [伝票内税消費税金額_標準税率対象]
, [伝票内税消費税金額_軽減税率対象]
, [伝票非課税対象金額]
, [店舗伝票非課税対象金額]
)
SELECT
  [W_消費税計算_伝票単位HF].[IN_企業CD]
, [W_消費税計算_伝票単位HF].[IN_企業伝票番号]
, [S_入出荷予定伝票ｻﾌﾞHF].[配送ﾊﾟﾀｰﾝCD]
, [S_入出荷予定伝票ｻﾌﾞHF].[消費税率]
, [S_入出荷予定伝票ｻﾌﾞHF].[ﾋﾟｯｷﾝｸﾞ日]
, [W_消費税計算_伝票単位HF].[OUT_店舗伝票内税消費税金額]
, [W_消費税計算_伝票単位HF].[OUT_伝票内税消費税金額]
, :userId AS [ﾕｰｻﾞID]
, :updateDateTime AS [更新日付]
, [S_入出荷予定伝票ｻﾌﾞHF].[消費税率_軽減]
, [W_消費税計算_伝票単位HF].[OUT_店舗伝票内税対象金額]
, [W_消費税計算_伝票単位HF].[OUT_店舗伝票内税対象金額_標準税率対象]
, [W_消費税計算_伝票単位HF].[OUT_店舗伝票内税対象金額_軽減税率対象]
, [W_消費税計算_伝票単位HF].[OUT_店舗伝票内税消費税金額_標準税率対象]
, [W_消費税計算_伝票単位HF].[OUT_店舗伝票内税消費税金額_軽減税率対象]
, [W_消費税計算_伝票単位HF].[OUT_伝票内税対象金額]
, [W_消費税計算_伝票単位HF].[OUT_伝票内税対象金額_標準税率対象]
, [W_消費税計算_伝票単位HF].[OUT_伝票内税対象金額_軽減税率対象]
, [W_消費税計算_伝票単位HF].[OUT_伝票内税消費税金額_標準税率対象]
, [W_消費税計算_伝票単位HF].[OUT_伝票内税消費税金額_軽減税率対象]
, [W_消費税計算_伝票単位HF].[OUT_伝票非課税対象金額]
, [W_消費税計算_伝票単位HF].[OUT_店舗伝票非課税対象金額]
FROM [W_消費税計算_伝票単位HF] WITH(NOLOCK)
INNER JOIN [S_入出荷予定伝票ｻﾌﾞHF] WITH(NOLOCK)
  ON [W_消費税計算_伝票単位HF].[IN_企業CD] = [S_入出荷予定伝票ｻﾌﾞHF].[企業CD]
  AND [W_消費税計算_伝票単位HF].[IN_企業伝票番号] = [S_入出荷予定伝票ｻﾌﾞHF].[企業伝票番号]
WHERE [作成日時] = :createDateTime
  AND [AspitID] = :aspitId
  AND [IN_伝票種類区分] = 2
SQL;

        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindStrValue('userId', $this->getAspitSession()->logonUserId());
        $stmt->bindStrValue('updateDateTime', $updateDateTime);
        $stmt->bindStrValue('createDateTime', $createDateTime);
        $stmt->bindStrValue('aspitId', $this->getAspitID());
        //更新処理
        return $stmt->executeSql();
    }
    //endregion

    //region 出荷確定・マスタ単価反映で利用するメソッド群
    /**
     * [S_入出荷予定伝票HF].[出荷確定ﾌﾗｸﾞ]の更新処理
     *
     * @param string $createDateTime 作成日時
     * @param string $updateDateTime 更新日時
     * @return int 件数
     * @throws AspitDatabaseException DBエラー発生時
     */
    private function updateNyushukkaYoteiDenpyoHFForShukkaFixedFlag(string $createDateTime, string $updateDateTime): int
    {
        //SQL構築
        $sql = <<<SQL
UPDATE [S_入出荷予定伝票HF] SET
  [出荷確定ﾌﾗｸﾞ] = 1
, [ﾕｰｻﾞID] = :userId
, [更新日付] = :updateDateTime
FROM [WTJ_未出荷一覧] WITH(NOLOCK)
INNER JOIN [S_入出荷予定伝票HF] WITH(NOLOCK)
  ON [WTJ_未出荷一覧].[企業CD] = [S_入出荷予定伝票HF].[企業CD]
  AND [WTJ_未出荷一覧].[伝票番号] = [S_入出荷予定伝票HF].[企業伝票番号]
LEFT JOIN (
  SELECT
    [企業CD]
  , [仕入先CD]
  , MAX([買掛締年月日]) AS [最大買掛締年月日]
  FROM [VJ_買掛締] WITH(NOLOCK)
  WHERE [仕入先CD] = :shiiresakiCode
  GROUP BY
    [企業CD]
  , [仕入先CD]
) AS [最大買掛締]
  ON [S_入出荷予定伝票HF].[企業CD] = [最大買掛締].[企業CD]
  AND [S_入出荷予定伝票HF].[仕入先CD] = [最大買掛締].[仕入先CD]
WHERE [WTJ_未出荷一覧].[作成日時] = :createDateTime
  AND [WTJ_未出荷一覧].[AspitID] = :aspitId
  AND [WTJ_未出荷一覧].[出荷確定ﾌﾗｸﾞ] = 1
  AND (
       [最大買掛締].[最大買掛締年月日] < [S_入出荷予定伝票HF].[精算仕入日]
    OR [最大買掛締].[最大買掛締年月日] IS NULL
  )
  AND [S_入出荷予定伝票HF].[出荷確定ﾌﾗｸﾞ] = 0
SQL;
        $aspitSession = $this->getAspitSession();
        if ($aspitSession->workUserType() === UserType::HONBU) {
            $search = 'WHERE [仕入先CD] = :shiiresakiCode';
            $replace = 'WHERE [企業CD] = :kigyoCode';
            $sql = str_replace($search, $replace, $sql);
        }

        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindStrValue('userId', $aspitSession->logonUserId());
        $stmt->bindStrValue('updateDateTime', $updateDateTime);
        if ($aspitSession->workUserType() === UserType::HONBU) {
            $stmt->bindIntValue('kigyoCode', $aspitSession->workComCode());
        } else {
            $stmt->bindIntValue('shiiresakiCode', $aspitSession->workComCode());
        }
        $stmt->bindStrValue('createDateTime', $createDateTime);
        $stmt->bindStrValue('aspitId', $this->getAspitID());
        //更新処理
        return $stmt->executeSql();
    }

    /**
     * [J_電子帳簿データHF_納品明細書_仕入先].[出荷確定ﾌﾗｸﾞ]の更新処理
     *
     * @param string $createDateTime 作成日時
     * @param string $updateDateTime 更新日時
     * @return int 件数
     * @throws AspitDatabaseException DBエラー発生時
     */
    private function updateDenshiChoboDenpyoHFForShukkaFixedFlag(string $createDateTime, string $updateDateTime): int
    {
        //SQL構築
        $sql = <<<SQL
UPDATE [J_電子帳簿データHF_納品明細書_仕入先] SET
  [出荷確定ﾌﾗｸﾞ] = 1
, [ﾕｰｻﾞID] = :userId
, [更新日付] = :updateDateTime
FROM [WTJ_未出荷一覧] WITH(NOLOCK)
INNER JOIN [J_電子帳簿データHF_納品明細書_仕入先] WITH(NOLOCK)
  ON [WTJ_未出荷一覧].[企業CD] = [J_電子帳簿データHF_納品明細書_仕入先].[企業CD]
  AND [WTJ_未出荷一覧].[伝票番号] = [J_電子帳簿データHF_納品明細書_仕入先].[企業伝票番号]
LEFT JOIN (
  SELECT
    [企業CD]
  , [仕入先CD]
  , MAX([買掛締年月日]) AS [最大買掛締年月日]
  FROM [VJ_買掛締] WITH(NOLOCK)
  WHERE [仕入先CD] = :shiiresakiCode
  GROUP BY
    [企業CD]
  , [仕入先CD]
) AS [最大買掛締]
  ON [J_電子帳簿データHF_納品明細書_仕入先].[企業CD] = [最大買掛締].[企業CD]
  AND [J_電子帳簿データHF_納品明細書_仕入先].[仕入先CD] = [最大買掛締].[仕入先CD]
WHERE [WTJ_未出荷一覧].[作成日時] = :createDateTime
  AND [WTJ_未出荷一覧].[AspitID] = :aspitId
  AND [WTJ_未出荷一覧].[出荷確定ﾌﾗｸﾞ] = 1
  AND (
       [最大買掛締].[最大買掛締年月日] < [J_電子帳簿データHF_納品明細書_仕入先].[売上日]
    OR [最大買掛締].[最大買掛締年月日] IS NULL
  )
  AND [J_電子帳簿データHF_納品明細書_仕入先].[出荷確定ﾌﾗｸﾞ] = 0
SQL;
        $aspitSession = $this->getAspitSession();
        if ($aspitSession->workUserType() === UserType::HONBU) {
            $search = 'WHERE [仕入先CD] = :shiiresakiCode';
            $replace = 'WHERE [企業CD] = :kigyoCode';
            $sql = str_replace($search, $replace, $sql);
        }

        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindStrValue('userId', $aspitSession->logonUserId());
        $stmt->bindStrValue('updateDateTime', $updateDateTime);
        if ($aspitSession->workUserType() === UserType::HONBU) {
            $stmt->bindIntValue('kigyoCode', $aspitSession->workComCode());
        } else {
            $stmt->bindIntValue('shiiresakiCode', $aspitSession->workComCode());
        }
        $stmt->bindStrValue('createDateTime', $createDateTime);
        $stmt->bindStrValue('aspitId', $this->getAspitID());
        //更新処理
        return $stmt->executeSql();
    }

    /**
     * WG_卸在庫引当食材の登録処理
     *
     * @param string $createDateTime 作成日時
     * @param string $updateDateTime 更新日時
     * @param bool   $isBetween      WHERE句："仕入日が在庫管理期間範囲内" の条件付加判定
     * @return int 件数
     * @throws AspitDatabaseException DBエラー発生時
     */
    private function insertWGStockReservedShokuzai(string $createDateTime, string $updateDateTime, bool $isBetween): int
    {
        //SQL構築
        $sql = <<<SQL
INSERT INTO [WG_卸在庫引当食材]
(
  [作成日時]
, [SESSIONID]
, [仕入先CD]
, [業者食材CD]
, [賞味期限]
, [ロット番号]
, [営業所CD]
, [企業CD]
, [店舗CD]
, [データ種別]
, [データ区分]
, [数量]
, [企業伝票番号]
, [行番号]
, [年月日]
, [在庫管理区分1]
, [在庫管理区分2]
, [在庫管理単位]
, [出荷可能期限]
, [ﾕｰｻﾞID]
)
SELECT
  :updateDateTime AS [作成日時]
, [WTJ_未出荷一覧].[AspitID]
, [S_入出荷予定伝票HF].[仕入先CD]
, [S_入出荷予定伝票MF].[業者食材CD]
, '' AS [賞味期限]
, '' AS [ロット番号]
, [S_入出荷予定伝票HF].[仕入先営業所CD]
, [S_入出荷予定伝票HF].[企業CD]
, [S_入出荷予定伝票HF].[店舗CD]
, CASE WHEN [S_入出荷予定伝票MF].[出荷数量] >= 0
       THEN 'S'
       ELSE 'N'
  END AS [データ種別]
, CASE WHEN [S_入出荷予定伝票MF].[出荷数量] >= 0
       THEN 0
       ELSE 2
  END AS [データ区分]
, ABS( CASE WHEN [M_食材在庫情報_卸].[在庫管理単位] = 0
            THEN [S_入出荷予定伝票MF].[出荷数量] / [M_業者企業食材].[発注入数]
            ELSE [S_入出荷予定伝票MF].[出荷数量]
       END
  ) AS [数量]
, [S_入出荷予定伝票HF].[企業伝票番号]
, [S_入出荷予定伝票MF].[行番号]
, [S_入出荷予定伝票HF].[仕入日]
, [M_食材在庫情報_卸].[在庫管理区分1]
, [M_食材在庫情報_卸].[在庫管理区分2]
, [M_食材在庫情報_卸].[在庫管理単位]
, [M_食材在庫情報_卸].[出荷可能期限]
, :userId AS [ﾕｰｻﾞID]
FROM [WTJ_未出荷一覧] WITH(NOLOCK)
INNER JOIN [S_入出荷予定伝票HF] WITH(NOLOCK)
  ON [WTJ_未出荷一覧].[企業CD] = [S_入出荷予定伝票HF].[企業CD]
  AND [WTJ_未出荷一覧].[伝票番号] = [S_入出荷予定伝票HF].[企業伝票番号]
INNER JOIN [S_入出荷予定伝票MF] WITH(NOLOCK)
  ON [S_入出荷予定伝票MF].[企業CD] = [WTJ_未出荷一覧].[企業CD]
  AND [S_入出荷予定伝票MF].[企業伝票番号] = [WTJ_未出荷一覧].[伝票番号]
LEFT JOIN (
  SELECT
    [企業CD]
  , [仕入先CD]
  , MAX([買掛締年月日]) AS [最大買掛締年月日]
  FROM [VJ_買掛締] WITH(NOLOCK)
  WHERE [仕入先CD] = :shiiresakiCode
  GROUP BY
    [企業CD]
  , [仕入先CD]
) AS [最大買掛締]
  ON [S_入出荷予定伝票HF].[企業CD] = [最大買掛締].[企業CD]
  AND [S_入出荷予定伝票HF].[仕入先CD] = [最大買掛締].[仕入先CD]
INNER JOIN [M_食材在庫情報_卸] WITH(NOLOCK)
  ON [M_食材在庫情報_卸].[業者CD] = [S_入出荷予定伝票HF].[仕入先CD]
  AND [M_食材在庫情報_卸].[企業CD] = [S_入出荷予定伝票HF].[企業CD]
  AND [M_食材在庫情報_卸].[業者食材CD] = [S_入出荷予定伝票MF].[業者食材CD]
INNER JOIN [M_業者企業食材] WITH(NOLOCK)
  ON [M_業者企業食材].[業者CD] = [S_入出荷予定伝票HF].[仕入先CD]
  AND [M_業者企業食材].[企業CD] = [S_入出荷予定伝票HF].[企業CD]
  AND [M_業者企業食材].[業者食材CD] = [S_入出荷予定伝票MF].[業者食材CD]
WHERE [WTJ_未出荷一覧].[作成日時] = :createDateTime
  AND [WTJ_未出荷一覧].[AspitID] = :aspitId
  AND [WTJ_未出荷一覧].[出荷確定ﾌﾗｸﾞ] = 1
  AND (
       [最大買掛締].[最大買掛締年月日] < [S_入出荷予定伝票HF].[精算仕入日]
    OR [最大買掛締].[最大買掛締年月日] IS NULL
  )
  AND (
       [M_食材在庫情報_卸].[業者食材CD] IS NOT NULL
    OR [M_食材在庫情報_卸].[業者食材CD] = ''
  )
  AND [M_食材在庫情報_卸].[在庫管理区分1] > 0
  AND [S_入出荷予定伝票HF].[出荷確定ﾌﾗｸﾞ] = 0
SQL;
        if ($isBetween) {
            // 条件追加（出荷確定処理の場合）
            $sql .= " AND [S_入出荷予定伝票HF].[仕入日] BETWEEN [M_食材在庫情報_卸].[在庫管理期間開始日] AND [M_食材在庫情報_卸].[在庫管理期間終了日] ";
        }
        $aspitSession = $this->getAspitSession();
        if ($aspitSession->workUserType() === UserType::HONBU) {
            $search = 'WHERE [仕入先CD] = :shiiresakiCode';
            $replace = 'WHERE [企業CD] = :kigyoCode';
            $sql = str_replace($search, $replace, $sql);
        }

        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindStrValue('updateDateTime', $updateDateTime);
        $stmt->bindStrValue('userId', $aspitSession->logonUserId());
        if ($aspitSession->workUserType() === UserType::HONBU) {
            $stmt->bindIntValue('kigyoCode', $aspitSession->workComCode());
        } else {
            $stmt->bindIntValue('shiiresakiCode', $aspitSession->workComCode());
        }
        $stmt->bindStrValue('createDateTime', $createDateTime);
        $stmt->bindStrValue('aspitId', $this->getAspitID());
        //更新処理
        return $stmt->executeSql();
    }

    /**
     * ストアド [PG_在庫引当] の実行処理
     *
     * @param string $createDateTime 作成日時
     * @throws AspitDatabaseException DBエラー発生時
     */
    private function executePGStockReserved(string $createDateTime)
    {
        //[PG_在庫引当] AspitID, 作成日時
        $sql = 'EXECUTE [dbo].[PG_在庫引当] :SessionID, :CreateDate';
        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindStrValue('SessionID', $this->getAspitID());
        $stmt->bindStrValue('CreateDate', $createDateTime);
        //ストアドプロシージャの実行
        $stmt->executeProcedure('PG_在庫引当');
    }

    /**
     * ストアド [PJ_売上伝票更新] の実行処理
     *
     * @param string $createDateTime 作成日時
     * @throws AspitDatabaseException DBエラー発生時
     */
    private function executePJUriageDenpyoUpdate(string $createDateTime)
    {
        //更新対象の企業CD、伝票番号取得
        //SQL構築
        $sql = <<<SQL
SELECT
  [企業CD]
, [伝票番号]
FROM [WTJ_未出荷一覧] WITH(NOLOCK)
WHERE [WTJ_未出荷一覧].[作成日時] = :createDateTime
  AND [WTJ_未出荷一覧].[AspitID] = :aspitId
  AND [WTJ_未出荷一覧].[出荷確定ﾌﾗｸﾞ] = 1
SQL;

        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindStrValue('createDateTime', $createDateTime);
        $stmt->bindStrValue('aspitId', $this->getAspitID());
        $targetList = $stmt->selectArrayData();

        foreach ($targetList as $target) {
            //[PJ_売上伝票更新] 企業CD, 伝票番号
            $sql = 'EXECUTE [dbo].[PJ_売上伝票更新] :kigyoCD, :kigyoDenpyoNo';
            //プリペアドステートメント
            $stmt = $this->prepare($sql);
            $stmt->bindIntValue('kigyoCD', $target['企業CD']);
            $stmt->bindIntValue('kigyoDenpyoNo', $target['伝票番号']);
            //ストアドプロシージャの実行
            $stmt->executeProcedure('PJ_売上伝票更新');
        }
    }

    /**
     * W_違算チェック_対象伝票の登録処理
     *
     * @param string 作成日時
     * @return int 件数
     * @throws AspitDatabaseException DBエラー発生時
     */
    public function insertWIsanCheckTargetDenpyo(string $createDateTime): int
    {
        //SQL構築
        $sql = <<<SQL
INSERT INTO [W_違算チェック_対象伝票]
(
 [作成日時]
,[AspitID]
,[企業CD]
,[企業伝票番号]
)
SELECT
 [WTJ_未出荷一覧].[作成日時]
,[WTJ_未出荷一覧].[AspitID]
,[WTJ_未出荷一覧].[企業CD]
,[WTJ_未出荷一覧].[伝票番号]
FROM [WTJ_未出荷一覧] WITH(NOLOCK)
INNER JOIN [S_入出荷予定伝票HF] WITH(NOLOCK)
  ON [WTJ_未出荷一覧].[企業CD] = [S_入出荷予定伝票HF].[企業CD]
  AND [WTJ_未出荷一覧].[伝票番号] = [S_入出荷予定伝票HF].[企業伝票番号]
LEFT JOIN (
  SELECT
    [企業CD]
  , [仕入先CD]
  , MAX([買掛締年月日]) AS [最大買掛締年月日]
  FROM [VJ_買掛締] WITH(NOLOCK)
  WHERE [仕入先CD] = :shiiresakiCode
  GROUP BY
    [企業CD]
  , [仕入先CD]
) AS [最大買掛締]
  ON [S_入出荷予定伝票HF].[企業CD] = [最大買掛締].[企業CD]
  AND [S_入出荷予定伝票HF].[仕入先CD] = [最大買掛締].[仕入先CD]
WHERE [WTJ_未出荷一覧].[作成日時] = :createDateTime
  AND [WTJ_未出荷一覧].[AspitID] = :aspitId
  AND [WTJ_未出荷一覧].[出荷確定ﾌﾗｸﾞ] = 1
  AND (
       [最大買掛締].[最大買掛締年月日] < [S_入出荷予定伝票HF].[精算仕入日]
    OR [最大買掛締].[最大買掛締年月日] IS NULL
  )
  AND [S_入出荷予定伝票HF].[出荷確定ﾌﾗｸﾞ] = 0
SQL;
        $aspitSession = $this->getAspitSession();
        if ($aspitSession->workUserType() === UserType::HONBU) {
            $search = 'WHERE [仕入先CD] = :shiiresakiCode';
            $replace = 'WHERE [企業CD] = :kigyoCode';
            $sql = str_replace($search, $replace, $sql);
        }

        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        if ($aspitSession->workUserType() === UserType::HONBU) {
            $stmt->bindIntValue('kigyoCode', $aspitSession->workComCode());
        } else {
            $stmt->bindIntValue('shiiresakiCode', $aspitSession->workComCode());
        }
        $stmt->bindStrValue('createDateTime', $createDateTime);
        $stmt->bindStrValue('aspitId', $this->getAspitID());
        //更新処理
        return $stmt->executeSql();
    }

    /**
     * ストアド [PW_違算チェック_複数伝票] の実行処理
     *
     * @param string 作成日時
     * @throws AspitDatabaseException DBエラー発生時
     */
    private function executePWIsanCheckMultipleDenpyo(string $createDateTime)
    {
        //[PW_違算チェック_複数伝票] AspitID, 作成日時
        $sql = 'EXECUTE [dbo].[PW_違算チェック_複数伝票] :varAspitId, :varCreateDateTime';
        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindStrValue('varAspitId', $this->getAspitID());
        $stmt->bindStrValue('varCreateDateTime', $createDateTime);
        //ストアドプロシージャの実行
        $stmt->executeProcedure('PW_違算チェック_複数伝票');
    }

    //endregion
}
