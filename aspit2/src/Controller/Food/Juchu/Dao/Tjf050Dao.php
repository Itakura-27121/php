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
use App\Common\Enum\Food\EnableFilter;
use App\Common\Enum\Food\ExistsFilter;
use App\Common\Enum\Food\Juchu\DenpyoShubetsu;
use App\Common\Enum\Food\NameMethod;
use App\Common\Enum\UserType;
use App\Common\Exception\AspitDatabaseException;
use App\Common\Exception\AspitDatabaseUnexpectedException;
use App\Common\Exception\AspitException;
use App\Common\Exception\AspitNoRecordException;
use App\Common\Exception\AspitRecordLimitOverException;
use App\Common\Item\AspitItem;
use App\Common\Item\PagingItem;
use App\Controller\Food\Api\Dao\SelectboxKamokuDao;
use App\Controller\Food\Api\Dao\SelectboxKigyoDao;
use App\Controller\Food\Api\Dao\SelectboxShiiresakiDao;
use App\Controller\Food\Api\Dao\SelectboxTenpoDao;
use App\Controller\Food\Juchu\Tjf050Controller;


/**
 * 「出荷確定一覧」画面のDAOクラス。
 *
 * @category DataAccessObject
 * @version  Rev 19.3.19  No.18_015 軽減税率対応(s-57) 新規作成 by 川村
 * @version  Rev 23.5.16  V2A9-488トーホー様買掛システム（1次フェーズ）（s-1190） by 中間
 * @version  Rev 23.6.01  V2A9-488 トーホー様買掛システム（1次フェーズ）（s-1190） 店舗毎単価対応 by 廣瀬
 * @version  Rev 24.1.11  V2A9-861 トーホー様買掛システム（2次フェーズ）（s-1263） by 松本
 * @version  Rev 24.11.19 V2A9-868 納品明細書の改正電子帳簿保存法対応（s-1257）by 横尾
 * @version  Rev 25.3.4 V2A9-1092 トーホー様買掛案件の追加対応（3次）（s-1353）by メーダーヴィ
 */
class Tjf050Dao extends JuchuDao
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

    //region index等での利用を想定したSELECTメソッド群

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
        $this->logger->debug('Tjf050Dao->selectSettingList：設定リストの取得');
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
        $settingList['existDenpyoShubetsu'] = $isChoai || $this->selectExistHacchuNoDesignation();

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
     * @throws AspitDatabaseException DBエラー発生時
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

    //region WTJ_出荷確定一覧の操作関連のメソッド群
    /**
     * 検索実行時のWTJ_出荷確定一覧への登録－更新－削除の一連処理。
     *
     * @param array $criteria 検索条件（画面からのリクエストデータ）
     * @return int 結果INSERT件数
     * @throws AspitDatabaseException DBエラー発生時
     * @throws AspitRecordLimitOverException 検索結果最大件数超過時
     */
    public function insertWorkTable(array $criteria): int
    {
        //事前削除
        $this->logger->debug('Tjf050Dao->insertWorkTable：[WTJ_出荷確定一覧]ワークデータ事前削除');
        $this->deleteWorkTable($criteria['createDateTime']);
        //INSERT実行
        $this->logger->debug('Tjf050Dao->insertWorkTable：[WTJ_出荷確定一覧]ワークデータ登録');
        $rowCount = $this->insertWorkByCriteria($criteria);
        // ワークデータ件数の上限オーバーチェック（マスタ単価差異指定無し）
        if ($criteria['masterTankaDifference'] === ExistsFilter::ALL && $rowCount > Tjf050Controller::MEISAI_MAX_COUNT) {
            throw new AspitRecordLimitOverException(Tjf050Controller::MEISAI_MAX_COUNT);
        }

        if ($rowCount > 0) {
            //-----WTJ_未出荷一覧明細の登録-----（Tjf040のワーク流用）
            //事前削除
            $this->logger->debug('Tjf050Dao->insertWorkTable：[WTJ_未出荷一覧明細]ワークデータ事前削除');
            $this->deleteWorkMeisaiTable($criteria['createDateTime']);
            //INSERT実行
            $this->logger->debug('Tjf050Dao->insertWorkTable：[WTJ_未出荷一覧明細]ワークデータ登録');
            $this->insertWorkMeisaiTable($criteria['createDateTime']);

            //-----WTJ_未出荷一覧の更新-----
            //ﾏｽﾀ単価差異を更新
            $this->logger->debug('Tjf050Dao->insertWorkTable：[WTJ_出荷確定一覧]ﾏｽﾀ単価差異更新処理');
            $this->updateMasterTankaDifference($criteria);
            //ﾏｽﾀ単価差異の有無で不要な方のデータを削除
            $this->logger->debug('Tjf050Dao->insertWorkTable：[WTJ_出荷確定一覧]非対象データ削除');
            $rowCount -= $this->deleteWorkTableForMasterTankaDifference($criteria['createDateTime'], $criteria['masterTankaDifference']);
            //ワークテーブルの行番号更新処理
            $this->logger->debug('Tjf050Dao->insertWorkTable：[WTJ_出荷確定一覧]行番号更新処理');
            $this->updateWorkRowNumber($criteria['createDateTime']);

            // ワークデータ件数の上限オーバーチェック
            if ($rowCount > Tjf050Controller::MEISAI_MAX_COUNT) {
                throw new AspitRecordLimitOverException(Tjf050Controller::MEISAI_MAX_COUNT);
            }
        }
        return $rowCount;
    }

    /**
     * WTJ_出荷確定一覧の事前削除
     *
     * @param string $createDateTime 作成日時
     * @throws AspitDatabaseException DBエラー発生時
     */
    private function deleteWorkTable(string $createDateTime)
    {
        //SQL構築
        $sql = <<<SQL
DELETE FROM [dbo].[WTJ_出荷確定一覧]
WHERE [dbo].[WTJ_出荷確定一覧].[作成日時] = :createDateTime
  AND [dbo].[WTJ_出荷確定一覧].[AspitID] = :aspitId
SQL;
        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindStrValue('createDateTime', $createDateTime);
        $stmt->bindStrValue('aspitId', $this->getAspitID());
        //SQL実行
        $stmt->executeSql();
    }

    /**
     * WTJ_出荷確定一覧の登録処理。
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

        //軽減税率施行月度の取得
        $dao = new MControlDao($this->info);
        $result = $dao->selectData();
        $reducedTaxRateFromGetsudo = substr($result['軽減税率開始日'], 0, 7);

        //伝票種別の取得
        $const_denpyoShubetsuDirectKigyo = DenpyoShubetsu::DIRECT_KIGYO;
        $const_denpyoShubetsuDirectShiiresaki = DenpyoShubetsu::DIRECT_SHIIRESAKI;
        $const_denpyoShubetsuRebate = DenpyoShubetsu::REBATE;

        //SQL構築
        //INSERT~SELECT句
        $sql = /** @lang text */
            <<<SQL
INSERT INTO [WTJ_出荷確定一覧]
(
  [作成日時]
, [AspitID]
, [ﾏｽﾀ単価反映ﾌﾗｸﾞ]
, [ﾏｽﾀ単価差異]
, [摘要]
, [企業伝票番号]
, [発注NO]
, [伝票区分]
, [出荷日]
, [企業CD]
, [企業名]
, [店舗CD]
, [店舗名]
, [部門CD]
, [部門名]
, [仕入先CD]
, [仕入先名]
, [出荷金額_税抜]
, [出荷金額_内税込]
, [出荷金額_税込]
, [自社伝票番号]
, [仕入伝票備考]
, [売上伝票備考]
, [在庫管理制御ﾌﾗｸﾞ]
, [買掛締制御ﾌﾗｸﾞ]
, [伝票制御ﾌﾗｸﾞ]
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
, 0 AS [ﾏｽﾀ単価反映ﾌﾗｸﾞ]
, 0 AS [ﾏｽﾀ単価差異]
, [S_売上伝票HF].[摘要設定]
, [S_売上伝票HF].[企業伝票番号]
, [S_ﾄｰﾎｰ発注伝票付加情報HF].[発注NO]
, [S_売上伝票HF].[伝票区分]
, [S_売上伝票HF].[出荷日]
, [S_売上伝票HF].[企業CD]
, [M_企業].[企業略称] AS [企業名]
, [S_売上伝票HF].[店舗CD]
, [M_店舗].[店舗名称] AS [店舗名]
, [S_売上伝票HF].[部門CD]
, [M_部門].[部門名称] AS [部門名]
, [S_売上伝票HF].[仕入先CD]
, [M_企業仕入先].[仕入先略称] AS [仕入先名]
, CASE WHEN [S_売上伝票HF].[売上日] < LEFT(dbo.fn_GetGetsudoHanni2(:reducedTaxRateFromGetsudo, [M_企業仕入先].[締日], 1), 10)
       THEN NULL
       ELSE CASE WHEN [S_売上伝票HF].[伝票区分] = 1
                 THEN ([S_売上伝票HF].[伝票合計金額] - [S_売上伝票ｻﾌﾞHF].[伝票内税消費税金額]) * -1
                 ELSE [S_売上伝票HF].[伝票合計金額] - [S_売上伝票ｻﾌﾞHF].[伝票内税消費税金額]
            END
  END AS [出荷金額_税抜]
, CASE WHEN [S_売上伝票HF].[売上日] >= [M_企業仕入先].[計算列_新消費税計算方法開始日]
       THEN NULL
       ELSE CASE WHEN [S_売上伝票HF].[伝票区分] = 1
                 THEN [S_売上伝票HF].[伝票合計金額] * -1
                 ELSE [S_売上伝票HF].[伝票合計金額]
            END
  END AS [出荷金額_内税込]
, CASE WHEN [S_売上伝票HF].[伝票区分] = 1
       THEN ([S_売上伝票HF].[伝票合計金額] + [S_売上伝票HF].[伝票外税消費税金額]) * -1
       ELSE [S_売上伝票HF].[伝票合計金額] + [S_売上伝票HF].[伝票外税消費税金額]
  END AS [出荷金額_税込]
, CASE WHEN [S_売上伝票HF].[更新ﾌﾗｸﾞ] <> 0
       THEN '新規'
       ELSE CASE WHEN ([S_売上伝票HF].[発注日] = '' OR [S_売上伝票HF].[発注日] IS NULL) AND [S_売上伝票HF].[仕入先企業伝票番号] <> 0
                 THEN CONVERT(VARCHAR, [S_売上伝票HF].[仕入先企業伝票番号])
                 ELSE ''
            END
  END AS [自社伝票番号]
, ISNULL([S_仕入伝票HF].[備考],ISNULL( [S_ﾄｰﾎｰ発注伝票付加情報HF].[伝票備考], '')) AS [仕入伝票備考]
, ISNULL([S_売上伝票HF].[備考], '') AS [売上伝票備考]
, 0 AS [在庫管理制御ﾌﾗｸﾞ]
, CASE WHEN ISNULL([最大買掛締].[買掛締日], '') >= [S_売上伝票HF].[売上日]
       THEN 1
       ELSE 0
  END AS [買掛締制御ﾌﾗｸﾞ]
, CASE WHEN ([M_企業仕入先].[伝票制御区分] = 0)
         OR ([M_企業仕入先].[伝票制御区分] = 1 AND [S_売上伝票HF].[発注日] = '')
         OR ([M_企業仕入先].[伝票制御区分] = 2 AND [S_入出荷予定伝票HF].[検品ﾌﾗｸﾞ] = 0 AND [S_売上伝票HF].[発注日] = '')
         OR ([M_企業仕入先].[伝票制御区分] = 3 AND [S_入出荷予定伝票HF].[検品ﾌﾗｸﾞ] = 0)
       THEN 0
       ELSE 1
  END AS [伝票制御ﾌﾗｸﾞ]
, [S_売上伝票ｻﾌﾞHF].[ﾋﾟｯｷﾝｸﾞ日]
, CASE WHEN ([S_売上伝票HF].[発注日] = '' OR [S_売上伝票HF].[発注日] IS NULL)
       THEN '新規'
       ELSE '発注'
  END AS [伝票起票]
, CASE WHEN [S_売上伝票ｻﾌﾞHF].[配送ﾊﾟﾀｰﾝCD] = 0
       THEN '基本配送'
       ELSE ISNULL([M_仕入先配送ﾊﾟﾀｰﾝ].[配送ﾊﾟﾀｰﾝ名称], '')
  END AS [配送ﾊﾟﾀｰﾝ名称]
, CASE WHEN 1 <> :eigyoshoSelectFlg AND [S_売上伝票HF].[仕入先営業所CD] = :eigyoshoCode_00 THEN ''
       WHEN [S_売上伝票HF].[仕入先営業所CD] = 0 THEN '選択なし'
       ELSE [M_仕入先営業所].[営業所略称]
  END AS [営業所名]
, ISNULL([S_入出荷予定伝票ｻﾌﾞHF].[追加配送区分], 0) AS [発注区分対象]
, ISNULL([売上伝票ｻﾌﾞMF].[発注書兼納品書番号], 0) AS [発注書兼納品書番号]
, NULL AS [行番号]
, CASE WHEN :isChoai = 0 AND [S_ﾄｰﾎｰ発注伝票付加情報HF].[帳合仕入先CD] > 0
       THEN [M_仕入先].[仕入先略称]
       ELSE ''
  END AS [帳合先名]
, CASE WHEN :existDenpyoShubetsu = 1
       THEN CASE WHEN [S_ﾄｰﾎｰ発注伝票付加情報HF].[伝票種別] = {$const_denpyoShubetsuDirectKigyo}
                   OR [S_ﾄｰﾎｰ発注伝票付加情報HF].[伝票種別] = {$const_denpyoShubetsuDirectShiiresaki} THEN 'お客様直送'
                 WHEN [S_ﾄｰﾎｰ発注伝票付加情報HF].[伝票種別] = {$const_denpyoShubetsuRebate} THEN 'リベート'
                 ELSE '通常'
            END
       ELSE ''
  END AS [伝票種別]
, [S_売上伝票HF].[仕入先営業所CD] AS [受注営業所CD]
SQL;

        //FROM句
        if ($criteria['isChoai']) {
            //帳合仕入先の場合（速度改善のため）
            $sql .= <<<PARTS
FROM [S_ﾄｰﾎｰ発注伝票付加情報HF] WITH(NOLOCK)
LEFT JOIN [S_売上伝票HF] WITH(NOLOCK)
  ON [S_売上伝票HF].[企業CD] = [S_ﾄｰﾎｰ発注伝票付加情報HF].[企業CD]
  AND [S_売上伝票HF].[企業伝票番号] = [S_ﾄｰﾎｰ発注伝票付加情報HF].[企業伝票番号]
PARTS;
        } else {
            //帳合仕入先でない場合
            $sql .= <<<PARTS
FROM [S_売上伝票HF] WITH(NOLOCK)
LEFT JOIN [S_ﾄｰﾎｰ発注伝票付加情報HF] WITH(NOLOCK)
  ON [S_売上伝票HF].[企業CD] = [S_ﾄｰﾎｰ発注伝票付加情報HF].[企業CD]
  AND [S_売上伝票HF].[企業伝票番号] = [S_ﾄｰﾎｰ発注伝票付加情報HF].[企業伝票番号]
PARTS;
        }
        //共通部分
        $sql .= <<<PARTS
LEFT JOIN [M_企業] WITH(NOLOCK)
  ON [S_売上伝票HF].[企業CD] = [M_企業].[企業CD]
LEFT JOIN [M_店舗] WITH(NOLOCK)
  ON [S_売上伝票HF].[企業CD] = [M_店舗].[企業CD]
  AND [S_売上伝票HF].[店舗CD] = [M_店舗].[店舗CD]
LEFT JOIN [M_部門] WITH(NOLOCK)
  ON [S_売上伝票HF].[企業CD] = [M_部門].[企業CD]
  AND [S_売上伝票HF].[店舗CD] = [M_部門].[店舗CD]
  AND [S_売上伝票HF].[部門CD] = [M_部門].[部門CD]
LEFT JOIN [M_企業仕入先] WITH(NOLOCK)
  ON [S_売上伝票HF].[企業CD] = [M_企業仕入先].[企業CD]
  AND [S_売上伝票HF].[仕入先CD] = [M_企業仕入先].[仕入先CD]
LEFT JOIN [M_仕入先営業所設定] WITH(NOLOCK)
  ON [M_仕入先営業所設定].[企業CD] = [S_売上伝票HF].[企業CD]
  AND [M_仕入先営業所設定].[仕入先CD] = [S_売上伝票HF].[仕入先CD]
  AND [M_仕入先営業所設定].[店舗CD] = [S_売上伝票HF].[店舗CD]
LEFT JOIN (SELECT [仕入先CD], [企業CD], MAX([買掛締年月日]) AS [買掛締日] FROM [VJ_買掛締] WITH(NOLOCK) WHERE [仕入先CD] = :shiiresakiCode_00 GROUP BY [仕入先CD], [企業CD])
  AS [最大買掛締]
  ON [S_売上伝票HF].[企業CD] = [最大買掛締].[企業CD]
  AND [S_売上伝票HF].[仕入先CD] = [最大買掛締].[仕入先CD]
LEFT JOIN [S_仕入伝票HF] WITH(NOLOCK)
  ON [S_売上伝票HF].[企業CD] = [S_仕入伝票HF].[企業CD]
  AND [S_売上伝票HF].[企業伝票番号] = [S_仕入伝票HF].[企業伝票番号]
LEFT JOIN [S_売上伝票ｻﾌﾞHF] WITH(NOLOCK)
  ON [S_売上伝票HF].[企業CD] = [S_売上伝票ｻﾌﾞHF].[企業CD]
  AND [S_売上伝票HF].[企業伝票番号] = [S_売上伝票ｻﾌﾞHF].[企業伝票番号]
LEFT JOIN [M_仕入先配送ﾊﾟﾀｰﾝ] WITH(NOLOCK)
  ON [S_売上伝票HF].[企業CD] = [M_仕入先配送ﾊﾟﾀｰﾝ].[企業CD]
  AND [S_売上伝票HF].[仕入先CD] = [M_仕入先配送ﾊﾟﾀｰﾝ].[仕入先CD]
  AND [S_売上伝票ｻﾌﾞHF].[配送ﾊﾟﾀｰﾝCD] = [M_仕入先配送ﾊﾟﾀｰﾝ].[配送ﾊﾟﾀｰﾝCD]
LEFT JOIN [M_仕入先営業所] WITH(NOLOCK)
  ON [S_売上伝票HF].[仕入先CD] = [M_仕入先営業所].[仕入先CD]
  AND [S_売上伝票HF].[仕入先営業所CD] = [M_仕入先営業所].[営業所CD]
LEFT JOIN [S_入出荷予定伝票HF] WITH(NOLOCK)
  ON [S_売上伝票HF].[企業CD] = [S_入出荷予定伝票HF].[企業CD]
  AND [S_売上伝票HF].[企業伝票番号] = [S_入出荷予定伝票HF].[企業伝票番号]
LEFT JOIN [S_入出荷予定伝票ｻﾌﾞHF] WITH(NOLOCK)
  ON [S_売上伝票HF].[企業CD] = [S_入出荷予定伝票ｻﾌﾞHF].[企業CD]
  AND [S_売上伝票HF].[企業伝票番号] = [S_入出荷予定伝票ｻﾌﾞHF].[企業伝票番号]
LEFT JOIN (
     SELECT
       [企業CD]
     , [企業伝票番号]
     , MAX([発注書兼納品書番号]) AS [発注書兼納品書番号]
     FROM [S_売上伝票ｻﾌﾞMF] WITH(NOLOCK)
     GROUP BY
       [企業CD]
     , [企業伝票番号]
) AS [売上伝票ｻﾌﾞMF]
  ON [S_売上伝票HF].[企業CD] = [売上伝票ｻﾌﾞMF].[企業CD]
  AND [S_売上伝票HF].[企業伝票番号] = [売上伝票ｻﾌﾞMF].[企業伝票番号]
LEFT JOIN [M_仕入先] WITH(NOLOCK)
  ON [S_ﾄｰﾎｰ発注伝票付加情報HF].[帳合仕入先CD] = [M_仕入先].[仕入先CD]
PARTS;

        //検索結果の最大件数
        $search = 'SELECT TOP (1000)';
        if ($criteria['masterTankaDifference'] !== ExistsFilter::ALL) {
            //マスタ単価差異指定有りの場合、全件
            $replace = 'SELECT';
        } else {
            //マスタ単価差異指定無しの場合、1000件まで
            $limitCount = Tjf050Controller::MEISAI_MAX_COUNT + 1;
            $replace = "SELECT TOP ({$limitCount})";
        }
        $sql = str_replace($search, $replace, $sql);

        //パラメータのセット（固定部分）
        $parameterInfoList = new ParameterInfoList();
        $parameterInfoList->addStrValue('createDateTime', $criteria['createDateTime']);
        $parameterInfoList->addStrValue('aspitId', $aspitSession->aspitId());
        $parameterInfoList->addStrValue('reducedTaxRateFromGetsudo', $reducedTaxRateFromGetsudo);

        //---------------------------------------------------------
        // ここまでがINSERT～SELECT～FROM～JOIN～WHERE句固定条件の部分
        // 残りの条件は後述
        //---------------------------------------------------------

        if ($aspitSession->workUserType() === UserType::HONBU) {
            //企業ユーザの場合・str_replace２カ所
            $search = '0 AS [在庫管理制御ﾌﾗｸﾞ]';
            $replace = <<<REPLACE
CASE WHEN EXISTS
(SELECT * FROM [S_売上伝票MF] WITH(NOLOCK)
 WHERE [S_売上伝票MF].[企業CD] = [S_売上伝票HF].[企業CD]
   AND [S_売上伝票MF].[企業伝票番号] = [S_売上伝票HF].[企業伝票番号]
   AND NOT EXISTS
       (SELECT * FROM [M_食材在庫情報_卸] WITH(NOLOCK)
         WHERE [M_食材在庫情報_卸].[業者CD] = [S_売上伝票HF].[仕入先CD]
         AND [M_食材在庫情報_卸].[業者食材CD] = [S_売上伝票MF].[業者食材CD]
         AND [M_食材在庫情報_卸].[企業CD] = [S_売上伝票HF].[企業CD]
         AND [M_食材在庫情報_卸].[在庫管理区分1] <> 0
       )
)
 THEN 1
 ELSE 0
 END AS [在庫管理制御ﾌﾗｸﾞ]
REPLACE;
            $sql = str_replace($search, $replace, $sql);
            $search = '(SELECT [仕入先CD], [企業CD], MAX([買掛締年月日]) AS [買掛締日] FROM [VJ_買掛締] WITH(NOLOCK) WHERE [仕入先CD] = :shiiresakiCode_00 GROUP BY [仕入先CD], [企業CD])';
            $replace = '(SELECT [仕入先CD], [企業CD], MAX([買掛締年月日]) AS [買掛締日] FROM [VJ_買掛締] WITH(NOLOCK) WHERE [企業CD] = :kigyoCode_00 GROUP BY [仕入先CD], [企業CD])';
            $sql = str_replace($search, $replace, $sql);
            $parameterInfoList->addIntValue('eigyoshoCode_00', 99999);
            $parameterInfoList->addIntValue('kigyoCode_00', $workComCode);
            $parameterInfoList->addIntValue('eigyoshoSelectFlg', 0);
            $parameterInfoList->addIntValue('existDenpyoShubetsu', 0);
            $parameterInfoList->addIntValue('isChoai', 0);
        } else {
            $parameterInfoList->addIntValue('eigyoshoCode_00', $workBrcCode);
            $parameterInfoList->addIntValue('shiiresakiCode_00', $workComCode);
            if ($criteria['eigyosho'] !== '') {
                $parameterInfoList->addIntValue('eigyoshoSelectFlg', 1);
            } else {
                $parameterInfoList->addIntValue('eigyoshoSelectFlg', 0);
            }
            $parameterInfoList->addIntValue('existDenpyoShubetsu', $criteria['existDenpyoShubetsu'] ? 1 : 0);
            $parameterInfoList->addIntValue('isChoai', $criteria['isChoai'] ? 1 : 0);
        }

        //---------------------------------------------------------
        // WHERE句
        //---------------------------------------------------------
        if ($aspitSession->workUserType() === UserType::HONBU) {
            //企業ユーザの場合は在庫管理対象の伝票のみ表示
            $sql .= <<<PARTS
WHERE [S_売上伝票HF].[企業CD] = :kigyoCode_01
  AND EXISTS
(SELECT * FROM [S_売上伝票MF] WITH(NOLOCK)
 WHERE [S_売上伝票MF].[企業CD] = [S_売上伝票HF].[企業CD]
   AND [S_売上伝票MF].[企業伝票番号] = [S_売上伝票HF].[企業伝票番号]
   AND EXISTS
       (SELECT * FROM [M_食材在庫情報_卸] WITH(NOLOCK)
         WHERE [M_食材在庫情報_卸].[業者CD] = [S_売上伝票HF].[仕入先CD]
         AND [M_食材在庫情報_卸].[業者食材CD] = [S_売上伝票MF].[業者食材CD]
         AND [M_食材在庫情報_卸].[企業CD] = [S_売上伝票HF].[企業CD]
         AND [M_食材在庫情報_卸].[在庫管理区分1] > 0
       )
)
PARTS;
            $parameterInfoList->addIntValue('kigyoCode_01', $workComCode);
        } else if ($criteria['isChoai']) {
            $sql .= <<<PARTS
WHERE [S_ﾄｰﾎｰ発注伝票付加情報HF].[帳合仕入先CD] = :shiiresakiCode_01
PARTS;
            $parameterInfoList->addIntValue('shiiresakiCode_01', $workComCode);
        } else {
            //ログオン(選択)情報による抽出
            if ($criteria['eigyosho'] === '9999') {
                //◆「全ての営業所」が選択されている場合
                if ($workBrcCode === '0' && $criteria['isAllEigyoshoControlable']) {
                    //全営業所操作可能な営業所なしユーザの場合
                    $sql .= /** @lang text */
                        <<<PARTS
WHERE [S_売上伝票HF].[仕入先CD] = :shiiresakiCode_01
PARTS;
                    $parameterInfoList->addIntValue('shiiresakiCode_01', $workComCode);
                } else {
                    //全営業所操作可能な営業所なしユーザではないが、発注グループ利用企業が存在する場合
                    $sql .= /** @lang text */
                        <<<PARTS
WHERE [S_売上伝票HF].[仕入先CD] = :shiiresakiCode_01
  AND (
      [S_売上伝票HF].[仕入先営業所CD] = :eigyoshoCode_01
   OR ISNULL([M_仕入先営業所設定].[営業所CD], 0) = :eigyoshoCode_02
   OR [M_企業仕入先].[ﾄｰﾎｰ発注グループ利用フラグ] = 1
 )
PARTS;
                    $parameterInfoList->addIntValue('shiiresakiCode_01', $workComCode);
                    $parameterInfoList->addIntValue('eigyoshoCode_01', $workBrcCode);
                    $parameterInfoList->addIntValue('eigyoshoCode_02', $workBrcCode);
                }
            } else {
                //営業所セレクトがない場合 または全ての営業所以外を選択時
                if ($workBrcCode === '0' && $criteria['isAllEigyoshoControlable']) {
                    //全営業所操作可能な営業所なしユーザの場合
                    $sql .= /** @lang text */
                        <<<PARTS
WHERE [S_売上伝票HF].[仕入先CD] = :shiiresakiCode_01
  AND (
      [S_売上伝票HF].[仕入先営業所CD] = :eigyoshoCode_01
   OR ISNULL([M_仕入先営業所設定].[営業所CD], 0) = :eigyoshoCode_02
 )
PARTS;
                    $parameterInfoList->addIntValue('shiiresakiCode_01', $workComCode);
                    $parameterInfoList->addIntValue('eigyoshoCode_01', $criteria['eigyosho']);
                    $parameterInfoList->addIntValue('eigyoshoCode_02', $criteria['eigyosho']);
                } else if ($criteria['eigyosho'] === $workBrcCode || !$criteria['existAllEigyoshoControlFlg']) {
                    //ログオン営業所と同じ営業所を選択時または営業所セレクトがない場合
                    $sql .= /** @lang text */
                        <<<PARTS
WHERE [S_売上伝票HF].[仕入先CD] = :shiiresakiCode_01
  AND (
      [S_売上伝票HF].[仕入先営業所CD] = :eigyoshoCode_01
   OR ISNULL([M_仕入先営業所設定].[営業所CD], 0) = :eigyoshoCode_02
 )
PARTS;
                    $parameterInfoList->addIntValue('shiiresakiCode_01', $workComCode);
                    $parameterInfoList->addIntValue('eigyoshoCode_01', $workBrcCode);
                    $parameterInfoList->addIntValue('eigyoshoCode_02', $workBrcCode);
                } else {
                    //ログオン営業所と異なる営業所を選択時
                    $sql .= /** @lang text */
                        <<<PARTS
WHERE [S_売上伝票HF].[仕入先CD] = :shiiresakiCode_01
  AND (
      [S_売上伝票HF].[仕入先営業所CD] = :eigyoshoCode_01
   OR ISNULL([M_仕入先営業所設定].[営業所CD], 0) = :eigyoshoCode_02
 )
   AND [M_企業仕入先].[ﾄｰﾎｰ発注グループ利用フラグ] = 1
PARTS;
                    $parameterInfoList->addIntValue('shiiresakiCode_01', $workComCode);
                    $parameterInfoList->addIntValue('eigyoshoCode_01', $criteria['eigyosho']);
                    $parameterInfoList->addIntValue('eigyoshoCode_02', $criteria['eigyosho']);
                }
            }
        }

        //日付指定
        if ($criteria['dateMethod'] === CodeMethod::VALUE) {
            //【単日指定】選択時
            if ($criteria['dateSelect'] === EnableFilter::ENABLE) {
                //【納品日指定】選択時
                $sql .= " AND [S_売上伝票HF].[出荷日] = :shukkaDateFrom ";
            } else {
                //【ﾋﾟｯｷﾝｸﾞ日指定】選択時
                $sql .= /** @lang text */
                    <<<PARTS
 AND (
   CASE WHEN [S_売上伝票ｻﾌﾞHF].[ﾋﾟｯｷﾝｸﾞ日] IS NULL
        THEN [S_売上伝票HF].[出荷日]
        ELSE [S_売上伝票ｻﾌﾞHF].[ﾋﾟｯｷﾝｸﾞ日]
   END = :shukkaDateFrom
 )
PARTS;
            }
            $parameterInfoList->addStrValue('shukkaDateFrom', $criteria['dateBaseDateFrom']);
        } else {
            //【範囲指定】選択時
            if ($criteria['dateSelect'] === EnableFilter::ENABLE) {
                //【納品日指定】選択時
                $sql .= " AND [S_売上伝票HF].[出荷日] >= :shukkaDateFrom AND [S_売上伝票HF].[出荷日] <= :shukkaDateTo ";
            } else {
                //【ﾋﾟｯｷﾝｸﾞ日指定】選択時
                $sql .= /** @lang text */
                    <<<PARTS
 AND (
   CASE WHEN [S_売上伝票ｻﾌﾞHF].[ﾋﾟｯｷﾝｸﾞ日] IS NULL
        THEN [S_売上伝票HF].[出荷日]
        ELSE [S_売上伝票ｻﾌﾞHF].[ﾋﾟｯｷﾝｸﾞ日]
   END >= :shukkaDateFrom
 )
 AND (
   CASE WHEN [S_売上伝票ｻﾌﾞHF].[ﾋﾟｯｷﾝｸﾞ日] IS NULL
        THEN [S_売上伝票HF].[出荷日]
        ELSE [S_売上伝票ｻﾌﾞHF].[ﾋﾟｯｷﾝｸﾞ日]
   END <= :shukkaDateTo
 )
PARTS;
            }
            $parameterInfoList->addStrValue('shukkaDateFrom', $criteria['dateBaseDateFrom']);
            $parameterInfoList->addStrValue('shukkaDateTo', $criteria['dateBaseDateTo']);
        }

        //各選択コード
        if ($criteria['shiiresaki'] > '0') {
            //仕入先CDが選択無し以外の場合
            $sql .= "  AND [S_売上伝票HF].[仕入先CD] = :shiiresakiCode ";
            $parameterInfoList->addIntValue('shiiresakiCode', $criteria['shiiresaki']);
        }
        if ($criteria['kigyo'] !== '0') {
            //企業CDが選択無し以外の場合
            $sql .= "  AND [S_売上伝票HF].[企業CD] = :kigyoCode ";
            $parameterInfoList->addIntValue('kigyoCode', $criteria['kigyo']);
        }
        if ($criteria['tenpo'] !== '0') {
            //店舗CDが選択無し以外の場合
            $sql .= " AND [S_売上伝票HF].[店舗CD] = :tenpoCode ";
            $parameterInfoList->addIntValue('tenpoCode', $criteria['tenpo']);
        } else if ($aspitSession->workUserType() === UserType::SHIIRE) {
            $sql .= <<<PARTS
 AND NOT EXISTS
 (SELECT * FROM [M_仕入先ユーザ参照不可店舗] WITH(NOLOCK)
  WHERE [M_仕入先ユーザ参照不可店舗].[企業CD] = :shiiresakiCode_02
    AND [M_仕入先ユーザ参照不可店舗].[ﾕｰｻﾞID] = :userId
    AND [M_仕入先ユーザ参照不可店舗].[参照不可企業CD] = [S_売上伝票HF].[企業CD]
    AND [M_仕入先ユーザ参照不可店舗].[参照不可店舗CD] IN (0, [S_売上伝票HF].[店舗CD])
 )
PARTS;
            $parameterInfoList->addIntValue('shiiresakiCode_02', $workComCode);
            $parameterInfoList->addStrValue('userId', $aspitSession->logonUserId());
        }
        if ($criteria['kamoku'] !== '0') {
            //科目CDが選択無し以外の場合
            $sql .= " AND [S_売上伝票HF].[科目CD] = :kamokuCode ";
            $parameterInfoList->addIntValue('kamokuCode', $criteria['kamoku']);
        }
        if ($criteria['shiiresakiDeliveryPattern'] !== '-999') {
            //配送パターンCDが選択無し以外の場合
            $sql .= " AND [S_売上伝票ｻﾌﾞHF].[配送ﾊﾟﾀｰﾝCD] = :shiiresakiDeliveryPatternCode ";
            $parameterInfoList->addIntValue('shiiresakiDeliveryPatternCode', $criteria['shiiresakiDeliveryPattern']);
        }

        //伝票番号
        if ($criteria['denpyoKubun'] === UserType::HONBU) {
            $targetColumn = '企業伝票番号';
        } else {
            $targetColumn = '仕入先企業伝票番号';
        }
        switch ($criteria['denpyoNoMethod']) {
            case CodeMethod::VALUE:
                if ($criteria['denpyoNoFrom'] !== '') {
                    $sql .= " AND [S_売上伝票HF].[{$targetColumn}] = :denpyoNoFrom ";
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
                $sql .= " AND [S_売上伝票HF].[{$targetColumn}] >= :denpyoNoFrom AND [S_売上伝票HF].[{$targetColumn}] <= :denpyoNoTo ";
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
                    $sql .= " AND [S_売上伝票HF].[{$targetColumn}] IN (" . implode(', ', $paramList) . ")";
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
                $sql .= " AND [S_売上伝票HF].[摘要設定] = 1 ";
                break;
            case ExistsFilter::NOT_EXISTS:
                $sql .= " AND [S_売上伝票HF].[摘要設定] = 0 ";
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
                            $sql .= " AND (ISNULL([S_仕入伝票HF].[備考], ISNULL( [S_ﾄｰﾎｰ発注伝票付加情報HF].[伝票備考], '')) LIKE :remarksText_00 OR ISNULL([S_売上伝票HF].[備考], '') LIKE :remarksText_01) ";
                            $remarksText = $this->formatToFuzzySearch($criteria['remarksText']);
                            break;
                        case NameMethod::EXACT_MATCH:
                            $sql .= " AND (ISNULL([S_仕入伝票HF].[備考], ISNULL( [S_ﾄｰﾎｰ発注伝票付加情報HF].[伝票備考], '')) = :remarksText_00 OR ISNULL([S_売上伝票HF].[備考], '') = :remarksText_01) ";
                            $remarksText = $criteria['remarksText'];
                            break;
                        case NameMethod::FORWARD_MATCH:
                            $sql .= " AND (ISNULL([S_仕入伝票HF].[備考], ISNULL( [S_ﾄｰﾎｰ発注伝票付加情報HF].[伝票備考], '')) LIKE :remarksText_00 OR ISNULL([S_売上伝票HF].[備考], '') LIKE :remarksText_01) ";
                            $remarksText = $this->formatToForwardMatch($criteria['remarksText']);
                            break;
                        case NameMethod::BACKWARD_MATCH:
                            $sql .= " AND (ISNULL([S_仕入伝票HF].[備考], ISNULL( [S_ﾄｰﾎｰ発注伝票付加情報HF].[伝票備考], '')) LIKE :remarksText_00 OR ISNULL([S_売上伝票HF].[備考], '') LIKE :remarksText_01) ";
                            $remarksText = $this->formatToBackwardMatch($criteria['remarksText']);
                            break;
                    }
                    $parameterInfoList->addStrValue('remarksText_00', $remarksText);
                    $parameterInfoList->addStrValue('remarksText_01', $remarksText);
                } else {
                    $sql .= " AND (ISNULL([S_仕入伝票HF].[備考], ISNULL( [S_ﾄｰﾎｰ発注伝票付加情報HF].[伝票備考], '')) <> '' OR ISNULL([S_売上伝票HF].[備考], '') <> '') ";
                }
                break;
            case ExistsFilter::NOT_EXISTS:
                $sql .= " AND (ISNULL([S_仕入伝票HF].[備考], ISNULL( [S_ﾄｰﾎｰ発注伝票付加情報HF].[伝票備考], '')) = '' AND ISNULL([S_売上伝票HF].[備考], '') = '') ";
                break;
        }

        //発注区分対象
        switch ($criteria['hacchuKubun']) {
            case ExistsFilter::EXISTS:
                $sql .= " AND ISNULL([S_入出荷予定伝票ｻﾌﾞHF].[追加配送区分], 0) <> 1 ";
                break;
            case ExistsFilter::NOT_EXISTS:
                $sql .= " AND ISNULL([S_入出荷予定伝票ｻﾌﾞHF].[追加配送区分], 0) = 1 ";
                break;
        }

        //発注書兼納品書No.
        if ($criteria['hacchuOrNouhinNoMethod'] === CodeMethod::VALUE && $criteria['hacchuOrNouhinNo'] !== ''
            || $criteria['hacchuOrNouhinNoMethod'] === CodeMethod::MULTIPLE && $criteria['hacchuOrNouhinNoList'] !== '') {
            $sql .= /** @lang text */
                <<<PARTS
 AND EXISTS (
   SELECT *
   FROM [S_売上伝票ｻﾌﾞMF] WITH(NOLOCK)
   WHERE [S_売上伝票HF].[企業CD] = [S_売上伝票ｻﾌﾞMF].[企業CD]
     AND [S_売上伝票HF].[企業伝票番号] = [S_売上伝票ｻﾌﾞMF].[企業伝票番号]
     AND [S_売上伝票ｻﾌﾞMF].[発注書兼納品書番号] = :hacchuOrNouhinNo
 )
PARTS;
            switch ($criteria['hacchuOrNouhinNoMethod']) {
                case CodeMethod::VALUE:
                    $parameterInfoList->addStrValue('hacchuOrNouhinNo', $criteria['hacchuOrNouhinNo']);
                    break;
                case CodeMethod::MULTIPLE:
                    $hacchuOrNouhinNoList = array_values(explode("\r\n", $criteria['hacchuOrNouhinNoList']));
                    $paramList = [];
                    foreach ($hacchuOrNouhinNoList as $index => $value) {
                        $prefix = str_pad((string)$index, 3, '0', STR_PAD_LEFT);
                        $paramList[] = ":hacchuOrNouhinNo_" . $prefix;
                        $parameterInfoList->addIntValue('hacchuOrNouhinNo_' . $prefix, $value);
                    }
                    //INに置き換え
                    $sql = str_replace('= :hacchuOrNouhinNo', ' IN (' . implode(', ', $paramList) . ') ', $sql);
                    break;
            }

        }

        //伝票種別
        if ($criteria['existDenpyoShubetsu'] && $criteria['denpyoShubetsu'] !== ExistsFilter::ALL) {
            $const_denpyoShubetsuNormal = DenpyoShubetsu::NORMAL;
            if ($criteria['denpyoShubetsu'] === $const_denpyoShubetsuDirectKigyo) {
                //「お客様直送」選択時、直送（企業登録）の値で送られてくるが、直送（企業登録）と直送（仕入先登録）どちらも抽出する
                $sql .= " AND ISNULL([S_ﾄｰﾎｰ発注伝票付加情報HF].[伝票種別], {$const_denpyoShubetsuNormal}) IN({$const_denpyoShubetsuDirectKigyo}, {$const_denpyoShubetsuDirectShiiresaki}) ";
            } else {
                $sql .= " AND ISNULL([S_ﾄｰﾎｰ発注伝票付加情報HF].[伝票種別], {$const_denpyoShubetsuNormal}) = :denpyoShubetsu ";
                $parameterInfoList->addIntValue('denpyoShubetsu', $criteria['denpyoShubetsu']);
            }
        }

        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindParameterInfoList($parameterInfoList);
        return $stmt->executeSql();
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
)
SELECT
  [WTJ_出荷確定一覧].[作成日時]
, [WTJ_出荷確定一覧].[AspitID]
, [WTJ_出荷確定一覧].[仕入先CD]
, [WTJ_出荷確定一覧].[企業伝票番号]
, [WTJ_出荷確定一覧].[発注NO]
, [WTJ_出荷確定一覧].[企業CD]
, [WTJ_出荷確定一覧].[店舗CD]
, [WTJ_出荷確定一覧].[出荷日]
, [S_売上伝票MF].[行番号]
, [S_売上伝票MF].[企業食材CD]
, [S_売上伝票MF].[業者食材CD]
, [S_売上伝票MF].[売上単価] AS [仕入単価]
, [S_売上伝票MF].[店舗売上単価] AS [店舗仕入単価]
, 0 AS [伝票明細入力対象区分]
, [S_売上伝票MF].[消費税区分]
, [S_売上伝票MF].[消費税率区分]
FROM [WTJ_出荷確定一覧] WITH(NOLOCK)
LEFT JOIN [S_売上伝票MF] WITH(NOLOCK)
  ON [S_売上伝票MF].[企業CD] = [WTJ_出荷確定一覧].[企業CD]
  AND [S_売上伝票MF].[企業伝票番号] = [WTJ_出荷確定一覧].[企業伝票番号]
WHERE [WTJ_出荷確定一覧].[作成日時] = :createDateTime
  AND [WTJ_出荷確定一覧].[AspitID] = :aspitId
SQL;
//プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindStrValue('createDateTime', $createDateTime);
        $stmt->bindStrValue('aspitId', $this->getAspitID());
        //SQL実行
        return $stmt->executeSql();
    }

    /**
     * [WTJ_出荷確定一覧].[ﾏｽﾀ単価差異]更新処理。
     *
     * @param array $criteria 検索条件（画面からのリクエストデータ）
     * @throws AspitDatabaseException DBエラー発生時
     */
    private function updateMasterTankaDifference(array $criteria)
    {
        //-------------------------------------------------------------
        // マスタ単価差異があるとみなす条件は・・・以下のいずれかが成立する時
        // ・単価（[売上伝票MF].[売上単価]）が食材マスタ単価と異なる場合
        //   （※ただし相場品の場合を除く）
        // ・店舗単価（[売上伝票MF].[店舗売上単価]）が食材マスタ店舗単価と異なる場合
        //   （※ただし相場品の場合を除く）
        //   （※ただし[店舗仕入単価設定区分]が1:業者閲覧不可の場合を除く（企業ユーザの場合は除外））
        // ・消費税区分（[売上伝票MF].[消費税区分]）が食材マスタ設定値と異なる場合
        // ・消費税率区分（[売上伝票MF].[消費税率区分]）が食材マスタ設定値と異なる場合（軽減税率開始後）
        // ※いずれも食材マスタ値は[出荷日]基準で新旧加味
        //-------------------------------------------------------------

        //軽減税率施行日の取得
        $dao = new MControlDao($this->info);
        $reducedTaxRateDate = $dao->selectData()['軽減税率開始日'];

        if ($criteria['isChoai']) {
            //帳合仕入先ユーザの場合
            $joinForChoaiShiiresakiCode = <<<SQLPART
        LEFT JOIN [S_ﾄｰﾎｰ発注伝票付加情報HF]
          ON [S_ﾄｰﾎｰ発注伝票付加情報HF].[企業CD] = [WTJ_出荷確定一覧].[企業CD]
		 AND [S_ﾄｰﾎｰ発注伝票付加情報HF].[企業伝票番号] = [WTJ_出荷確定一覧].[企業伝票番号]
SQLPART;
            $whereChoaiShiiresakiCode = 'AND [S_ﾄｰﾎｰ発注伝票付加情報HF].[帳合仕入先CD] = :shiiresakiCode';
        } else {
            $joinForChoaiShiiresakiCode = '';
            $whereChoaiShiiresakiCode = '';
        }

        //SQL構築
        $sql = <<<SQL
UPDATE [WTJ_出荷確定一覧] SET
  [ﾏｽﾀ単価差異] = 1
WHERE [作成日時] = :createDateTime_01
  AND [AspitID] = :aspitId_01
  AND EXISTS (
        SELECT * FROM (SELECT * FROM [WTJ_未出荷一覧明細] WITH(NOLOCK) WHERE [作成日時] = :createDateTime_02 AND [AspitID] = :aspitId_02)
                 AS [WTJ_未出荷一覧明細]
        LEFT JOIN (
          SELECT * FROM (SELECT 0 AS 企業CD, 0 AS 企業食材CD, 0 AS 店舗CD, 0 AS 仕入先CD, '' AS 開始日, '' AS 終了日, 0 AS 相場品区分, '' AS 新単価開始日, 0 AS 本部旧売価, 0 AS 本部新売価, 0 AS 店舗旧売価, 0 AS 店舗新売価, 0 AS 店舗売価, 0 AS 店舗単価適用ﾌﾗｸﾞ, 0 AS 消費税区分, 0 AS 新消費税区分, 0 AS 消費税率区分, '' 新消費税区分開始日)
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
          ON [M_企業仕入先].[企業CD] = [WTJ_未出荷一覧明細].[企業CD]
          AND [M_企業仕入先].[仕入先CD] = [WTJ_未出荷一覧明細].[業者CD]
          {$joinForChoaiShiiresakiCode}
        WHERE [WTJ_出荷確定一覧].[作成日時] = [WTJ_未出荷一覧明細].[作成日時]
          AND [WTJ_出荷確定一覧].[AspitID] = [WTJ_未出荷一覧明細].[AspitID]
          AND [WTJ_出荷確定一覧].[企業CD] = [WTJ_未出荷一覧明細].[企業CD]
          AND [WTJ_出荷確定一覧].[企業伝票番号] = [WTJ_未出荷一覧明細].[伝票番号]
          AND [WTJ_出荷確定一覧].[仕入先CD] = [WTJ_未出荷一覧明細].[業者CD]
          {$whereChoaiShiiresakiCode}
          AND
          (
              (
                  [WTJ_未出荷一覧明細].[仕入単価] <>
                  (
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
                  )
                  AND [店舗使用食材一覧].[相場品区分] <> 2
              )
            OR
              (
                  [WTJ_未出荷一覧明細].[店舗仕入単価] <>
                  (
                      CASE WHEN [店舗使用食材一覧].[店舗毎単価使用区分] = 1 AND ISNULL([店舗使用食材一覧].[適用開始日_店舗毎], '') <> ''
                      AND [店舗使用食材一覧].[適用開始日_店舗毎] <= [WTJ_未出荷一覧明細].[出荷日] AND [WTJ_未出荷一覧明細].[出荷日] <= [店舗使用食材一覧].[適用終了日_店舗毎]
                          THEN 店舗売価_店舗毎
                          ELSE [店舗使用食材一覧].[店舗売価]
                      END
                  )
                  AND [店舗使用食材一覧].[相場品区分] <> 2
                  AND ISNULL([M_企業仕入先].[店舗仕入単価設定区分], 0) <> 1
              )
            OR
              (
                  [WTJ_未出荷一覧明細].[消費税区分]
                  <> CASE WHEN [WTJ_未出荷一覧明細].[出荷日] >= ISNULL([店舗使用食材一覧].[新消費税区分開始日], '9999/99/99')
                     THEN [店舗使用食材一覧].[新消費税区分]
                     ELSE [店舗使用食材一覧].[消費税区分]
                     END
              )
            OR
              (
                  [WTJ_未出荷一覧明細].[出荷日] >= :reducedTaxRateDate AND [WTJ_未出荷一覧明細].[消費税率区分] <> [店舗使用食材一覧].[消費税率区分]
              )
          )
  )
SQL;
        $aspitSession = $this->getAspitSession();
        //サブクエリの生成
        $replaceSql = $this->getTenpoUsableShokuzaiSubQuery($criteria['kigyo'], $criteria['tenpo'], [
            'kigyo'      => true,
            'shiiresaki' => true,
            'baika'      => true,
            'perTenpo'   => true,
        ]);
        $sql = str_replace("SELECT 0 AS 企業CD, 0 AS 企業食材CD, 0 AS 店舗CD, 0 AS 仕入先CD, '' AS 開始日, '' AS 終了日, 0 AS 相場品区分, '' AS 新単価開始日, 0 AS 本部旧売価, 0 AS 本部新売価, 0 AS 店舗旧売価, 0 AS 店舗新売価, 0 AS 店舗売価, 0 AS 店舗単価適用ﾌﾗｸﾞ, 0 AS 消費税区分, 0 AS 新消費税区分, 0 AS 消費税率区分, '' 新消費税区分開始日", $replaceSql, $sql);
        $sql = str_replace('店舗売価_店舗毎', $this->getTenpoBaikaPerTenpoByCode($criteria['kigyo'], $criteria['tenpo'], '店舗使用食材一覧', '[WTJ_未出荷一覧明細].[出荷日]'), $sql);
        if ($aspitSession->workUserType() === UserType::HONBU) {
            //企業ユーザの場合
            $sql = str_replace('[仕入先CD] = :shiiresakiCode', '[企業CD] = :kigyoCode', $sql);
            $sql = str_replace('AND ISNULL([M_企業仕入先].[店舗仕入単価設定区分], 0) <> 1', '', $sql);
        }
        if ($criteria['isChoai']) {
            //帳合仕入先ユーザの場合
            $sql = str_replace('WHERE [仕入先CD] = :shiiresakiCode', '', $sql);
        }
        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindStrValue('createDateTime_01', $criteria['createDateTime']);
        $stmt->bindStrValue('aspitId_01', $this->getAspitID());
        $stmt->bindStrValue('createDateTime_02', $criteria['createDateTime']);
        $stmt->bindStrValue('aspitId_02', $this->getAspitID());
        $stmt->bindStrValue('reducedTaxRateDate', $reducedTaxRateDate);
        if ($aspitSession->workUserType() === UserType::HONBU) {
            $stmt->bindIntValue('kigyoCode', $aspitSession->workComCode());
        } else {
            $stmt->bindIntValue('shiiresakiCode', $aspitSession->workComCode());
        }
        //更新処理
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
DELETE FROM dbo.[WTJ_出荷確定一覧]
WHERE dbo.[WTJ_出荷確定一覧].[作成日時] = :createDateTime
  AND dbo.[WTJ_出荷確定一覧].[AspitID] = :aspitId
SQL;

            if ($masterTankaDifference === ExistsFilter::EXISTS) {
                //「有」なら「無」データが対象
                $sql .= " AND dbo.[WTJ_出荷確定一覧].[ﾏｽﾀ単価差異] = 0 ";
            } else {
                //「無」なら「有」データが対象
                $sql .= " AND dbo.[WTJ_出荷確定一覧].[ﾏｽﾀ単価差異] = 1 ";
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
     * ワークテーブルの行番号更新処理。
     *
     * @param string $createDateTime 作成日時
     * @throws AspitDatabaseException DBエラー発生時
     */
    private function updateWorkRowNumber(string $createDateTime)
    {
        //SQL構築
        $sql = <<<SQL
UPDATE [WTJ_出荷確定一覧] SET
  [行番号] = [TMP].[行番号]
FROM
( SELECT
    [WTJ_出荷確定一覧].[作成日時]
  , [WTJ_出荷確定一覧].[AspitID]
  , [WTJ_出荷確定一覧].[企業CD]
  , [WTJ_出荷確定一覧].[店舗CD]
  , [WTJ_出荷確定一覧].[部門CD]
  , [WTJ_出荷確定一覧].[企業伝票番号]
  , ROW_NUMBER() OVER
    ( ORDER BY
        [WTJ_出荷確定一覧].[企業CD]
      , [WTJ_出荷確定一覧].[店舗CD]
      , [WTJ_出荷確定一覧].[部門CD]
      , [WTJ_出荷確定一覧].[企業伝票番号]
    ) AS [行番号]
  FROM [WTJ_出荷確定一覧] WITH(NOLOCK)
  WHERE [WTJ_出荷確定一覧].[作成日時] = :createDateTime
    AND [WTJ_出荷確定一覧].[AspitID] = :aspitId
) AS [TMP]
WHERE [TMP].[作成日時] = [WTJ_出荷確定一覧].[作成日時]
  AND [TMP].[AspitID] = [WTJ_出荷確定一覧].[AspitID]
  AND [TMP].[企業CD] = [WTJ_出荷確定一覧].[企業CD]
  AND [TMP].[店舗CD] = [WTJ_出荷確定一覧].[店舗CD]
  AND [TMP].[部門CD] = [WTJ_出荷確定一覧].[部門CD]
  AND [TMP].[企業伝票番号] = [WTJ_出荷確定一覧].[企業伝票番号]
SQL;

        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindStrValue('createDateTime', $createDateTime);
        $stmt->bindStrValue('aspitId', $this->getAspitID());
        //更新処理
        $stmt->executeSql();
    }

    /**
     * [WTJ_出荷確定一覧]レコード取得処理（ページネーションあり）。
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
FROM [WTJ_出荷確定一覧] WITH(NOLOCK)
WHERE [作成日時] = :createDateTime
  AND [AspitID] = :aspitId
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
  [作成日時]
, [AspitID]
, [ﾏｽﾀ単価反映ﾌﾗｸﾞ]
, [ﾏｽﾀ単価差異]
, [摘要]
, [企業伝票番号]
, [伝票区分]
, [発注NO]
, [出荷日]
, [企業CD]
, [企業名]
, [店舗CD]
, [店舗名]
, [部門CD]
, [部門名]
, [仕入先CD]
, [仕入先名]
, [出荷金額_税抜]
, [出荷金額_内税込]
, [出荷金額_税込]
, [自社伝票番号]
, [仕入伝票備考]
, [売上伝票備考]
, [在庫管理制御ﾌﾗｸﾞ]
, [買掛締制御ﾌﾗｸﾞ]
, [伝票制御ﾌﾗｸﾞ]
, [ﾋﾟｯｷﾝｸﾞ日]
, [伝票起票]
, [配送ﾊﾟﾀｰﾝ名]
, [営業所名]
, [発注区分対象]
, [発注書兼納品書番号]
, CASE [伝票区分]
  WHEN 1 THEN '返品'
  WHEN 3 THEN '値引'
  ELSE ''
  END AS [伝票区分名称]
, CASE WHEN [ﾏｽﾀ単価差異] = 1 THEN '有' ELSE '' END AS [ﾏｽﾀ単価差異名称]
, CASE WHEN [発注区分対象] = 1 THEN '★' ELSE '' END AS [発注区分対象名称]
, CASE WHEN [発注書兼納品書番号] = 0 THEN '' ELSE CONVERT(VARCHAR,[発注書兼納品書番号]) END AS [発注書兼納品書番号名称]
, CASE WHEN [摘要] = 1 THEN '有' ELSE '' END AS [摘要名称]
, CASE WHEN [仕入伝票備考] <> '' THEN '企）' + [仕入伝票備考]
       WHEN [売上伝票備考] <> '' THEN '仕）' + [売上伝票備考]
       ELSE ''
  END AS [表示用備考]
, CASE WHEN [買掛締制御ﾌﾗｸﾞ] = 1 THEN '買掛締済'
       WHEN [伝票制御ﾌﾗｸﾞ] = 1 THEN '伝票制御設定により違算となるため'
       WHEN [在庫管理制御ﾌﾗｸﾞ] = 1 THEN '在庫管理対象でない業者食材があるため'
       ELSE ''
  END AS [伝票内容]
, [帳合先名]
, [伝票種別]
, [受注営業所CD]
FROM [WTJ_出荷確定一覧] WITH(NOLOCK)
WHERE [作成日時] = :createDateTime
  AND [AspitID] = :aspitId
  AND [行番号] BETWEEN :rowNumberFrom AND :rowNumberTo
ORDER BY
  [行番号]
SQL;
        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindStrValue('createDateTime', $createDateTime);
        $stmt->bindStrValue('aspitId', $this->getAspitID());
        $stmt->bindIntValue('rowNumberFrom', $pagingData->rowNumberFrom());
        $stmt->bindIntValue('rowNumberTo', $pagingData->rowNumberTo());
        //複数項目取得
        $data = $stmt->selectArrayData();

        //取得データを明細表示用に加工
        foreach ($data as &$row) {
            $row['isDisabled'] = ($row['伝票内容'] !== '' || !$row['ﾏｽﾀ単価差異']);
            $row['taxExcluded'] = !is_null($row['出荷金額_税抜']) ? number_format($row['出荷金額_税抜'] - 0) : '';
            $row['uchizeiIncluded'] = !is_null($row['出荷金額_内税込']) ? number_format($row['出荷金額_内税込'] - 0) : '';
            $row['taxIncluded'] = !is_null($row['出荷金額_税込']) ? number_format($row['出荷金額_税込'] - 0) : '';
        }
        $pagingData->data = $data;
        return $pagingData;
    }

    /**
     * ページ遷移や更新要求のリクエストによる[WTJ_出荷確定一覧].[ﾏｽﾀ単価反映ﾌﾗｸﾞ]更新処理。
     *
     * @param array $requestData 画面からのリクエストデータ
     * @throws AspitDatabaseException DBエラー発生時
     */
    public function updateWorkByRequestData(array $requestData)
    {
        //SQL構築
        $sql = <<<SQL
UPDATE [WTJ_出荷確定一覧] SET
  [ﾏｽﾀ単価反映ﾌﾗｸﾞ] = :isCheck
WHERE [作成日時] = :createDateTime
  AND [AspitID] = :aspitId
  AND [企業CD] = :kigyoCode
  AND [企業伝票番号] = :kigyoDenpyoNo
SQL;
        if (array_key_exists('detailCount', $requestData)) {
            $maxKey = (int)$requestData['detailCount'];
            for ($key = 0; $key < $maxKey; $key++) {
                if (array_key_exists('kigyoCode_' . $key, $requestData)) {
                    //チェックボックスが活性状態のレコードを１行ずつ更新する
                    $requestData += [
                        'masterTankaReflect_' . $key => '0',
                        'kigyoDenpyoNo_' . $key      => '0',
                    ];

                    //プリペアドステートメント
                    $stmt = $this->prepare($sql);
                    $stmt->bindIntValue('isCheck', $requestData['masterTankaReflect_' . $key]);
                    $stmt->bindStrValue('createDateTime', $requestData['createDateTime']);
                    $stmt->bindStrValue('aspitId', $this->getAspitID());
                    $stmt->bindIntValue('kigyoCode', $requestData['kigyoCode_' . $key]);
                    $stmt->bindIntValue('kigyoDenpyoNo', $requestData['kigyoDenpyoNo_' . $key]);
                    //更新処理
                    $stmt->executeSql();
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
FROM [WTJ_出荷確定一覧] WITH(NOLOCK)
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
     * マスタ単価反映対象存在チェック処理
     *
     * @param string     $createDateTime 作成日時
     * @param PagingItem $pagingData     ページネーション用
     * @return bool 存在する場合true
     * @throws AspitDatabaseException DBエラー発生時
     */
    public function selectExistWorkTableMasterTankaReflectFlag(string $createDateTime, PagingItem $pagingData): bool
    {
        //SQL構築
        $sql = <<<SQL
SELECT *
FROM [WTJ_出荷確定一覧] WITH(NOLOCK)
WHERE [作成日時] = :createDateTime
  AND [AspitID] = :aspitId
  AND [ﾏｽﾀ単価反映ﾌﾗｸﾞ] = 1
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
     * 企業伝票番号取得処理。（兼存在チェック）
     *
     * ・１伝票ボタン押下時のポップアップ表示において、仕入先伝票番号ではなく企業伝票番号を渡したいため。
     * ・営業所セレクト表示時、営業所で抽出を行わない。
     *
     * @param string $isAllEigyoshoControlable 営業所なしユーザ全営業所操作フラグ
     * @param string $kigyoCode                企業CD
     * @param string $denpyoNumber             伝票番号
     * @param string $denpyoKubun              伝票区分（企業・仕入先）
     * @param string $isChoai                  帳合仕入先フラグ
     * @return string 企業伝票番号
     * @throws AspitDatabaseException DBエラー発生時
     */
    public function selectKigyoDenpyoNumberForOneDenpyo(string $isAllEigyoshoControlable, string $kigyoCode, string $denpyoNumber, string $denpyoKubun, string $isChoai): string
    {
        $aspitSession = $this->getAspitSession();
        $parameterInfoList = new ParameterInfoList();

        switch ($aspitSession->workUserType()) {
            case UserType::SHIIRE:
                if (!$isChoai) {
                    //SQL構築
                    $sql = <<<SQL
SELECT [S_売上伝票HF].[企業伝票番号]
FROM [S_売上伝票HF] WITH(NOLOCK)
LEFT JOIN [M_企業仕入先] WITH(NOLOCK)
   ON [S_売上伝票HF].[企業CD] = [M_企業仕入先].[企業CD]
  AND [S_売上伝票HF].[仕入先CD] = [M_企業仕入先].[仕入先CD]
WHERE [S_売上伝票HF].[仕入先CD] = :shiiresakiCode_01
AND [S_売上伝票HF].[企業CD] = :kigyoCode

SQL;
                } else {
                    //SQL構築
                    $sql = <<<SQL
SELECT [S_売上伝票HF].[企業伝票番号]
FROM [S_売上伝票HF] WITH(NOLOCK)
LEFT JOIN [S_ﾄｰﾎｰ発注伝票付加情報HF] WITH(NOLOCK)
  ON [S_売上伝票HF].[企業CD] =[S_ﾄｰﾎｰ発注伝票付加情報HF].[企業CD]
 AND [S_売上伝票HF].[企業伝票番号] =[S_ﾄｰﾎｰ発注伝票付加情報HF].[企業伝票番号]
WHERE [S_ﾄｰﾎｰ発注伝票付加情報HF].[帳合仕入先CD] = :shiiresakiCode_01
AND [S_売上伝票HF].[企業CD] = :kigyoCode
SQL;
                }
                $parameterInfoList->addIntValue('shiiresakiCode_01', $aspitSession->workComCode());
                $parameterInfoList->addIntValue('kigyoCode', $kigyoCode);
                break;
            case UserType::HONBU:
                //SQL構築
                $sql = <<<SQL
SELECT [S_売上伝票HF].[企業伝票番号]
FROM [S_売上伝票HF] WITH(NOLOCK)
WHERE [S_売上伝票HF].[企業CD] = :kigyoCode
  AND EXISTS
      (SELECT * FROM [S_売上伝票MF] WITH(NOLOCK)
        WHERE [S_売上伝票MF].[企業CD] = [S_売上伝票HF].[企業CD]
          AND [S_売上伝票MF].[企業伝票番号] = [S_売上伝票HF].[企業伝票番号]
          AND EXISTS
              (SELECT * FROM [M_食材在庫情報_卸] WITH(NOLOCK)
                WHERE [M_食材在庫情報_卸].[業者CD] = [S_売上伝票HF].[仕入先CD]
                  AND [M_食材在庫情報_卸].[企業CD] = [S_売上伝票HF].[企業CD]
                  AND [M_食材在庫情報_卸].[業者食材CD] = [S_売上伝票MF].[業者食材CD]
                  AND [M_食材在庫情報_卸].[在庫管理区分1] > 0
              )
    )

SQL;
                $parameterInfoList->addIntValue('kigyoCode', $aspitSession->workComCode());
                break;
            default:
                throw new AspitDatabaseUnexpectedException();
        }

        if ($denpyoKubun === UserType::HONBU) {
            $sql .= " AND [S_売上伝票HF].[企業伝票番号] = :denpyoNumber";
        } else {
            $sql .= " AND [S_売上伝票HF].[仕入先企業伝票番号] = :denpyoNumber";
        }
        $parameterInfoList->addIntValue('denpyoNumber', $denpyoNumber);

        if ($aspitSession->workUserType() === UserType::SHIIRE && !$isChoai) {
            if (!($aspitSession->workBrcCode() === '0' && $isAllEigyoshoControlable)) {
                //全営業所操作可能な営業所なしユーザ以外の場合、営業所で絞り込みを行う。
                $sql .= <<<PARTS
 AND (
      [S_売上伝票HF].[仕入先営業所CD] = :eigyoshoCode_01
   OR
      ([S_売上伝票HF].[仕入先営業所CD] <> :eigyoshoCode_02
PARTS;
                $parameterInfoList->addIntValue('eigyoshoCode_01', $aspitSession->workBrcCode());
                $parameterInfoList->addIntValue('eigyoshoCode_02', $aspitSession->workBrcCode());
                if ($this->getAspitSession()->workBrcCode() !== '0') {
                    $sql .= <<<PARTS
 AND EXISTS (
   SELECT *
   FROM [M_仕入先営業所設定] WITH(NOLOCK)
   WHERE [M_仕入先営業所設定].[企業CD] = [S_売上伝票HF].[企業CD]
     AND [M_仕入先営業所設定].[仕入先CD] = [S_売上伝票HF].[仕入先CD]
     AND [M_仕入先営業所設定].[店舗CD] = [S_売上伝票HF].[店舗CD]
     AND [M_仕入先営業所設定].[仕入先CD] = :shiiresakiCode_02
     AND [M_仕入先営業所設定].[営業所CD] = :eigyoshoCode_03
 )

PARTS;
                    $parameterInfoList->addIntValue('shiiresakiCode_02', $aspitSession->workComCode());
                    $parameterInfoList->addIntValue('eigyoshoCode_03', $aspitSession->workBrcCode());
                } else {
                    $sql .= <<<PARTS
 AND NOT EXISTS (
   SELECT *
   FROM [M_仕入先営業所設定] WITH(NOLOCK)
   WHERE [M_仕入先営業所設定].[企業CD] = [S_売上伝票HF].[企業CD]
     AND [M_仕入先営業所設定].[仕入先CD] = [S_売上伝票HF].[仕入先CD]
     AND [M_仕入先営業所設定].[店舗CD] = [S_売上伝票HF].[店舗CD]
     AND [M_仕入先営業所設定].[仕入先CD] = :shiiresakiCode_02
 )

PARTS;
                    $parameterInfoList->addIntValue('shiiresakiCode_02', $aspitSession->workComCode());
                }
                $sql .= <<<PARTS
  )
   OR
      [M_企業仕入先].[ﾄｰﾎｰ発注グループ利用フラグ] = 1
 )
PARTS;
            }
            $sql .= <<<PARTS
 AND NOT EXISTS
 (SELECT * FROM [M_仕入先ユーザ参照不可店舗] WITH(NOLOCK)
  WHERE [M_仕入先ユーザ参照不可店舗].[企業CD] = :shiiresakiCode_03
    AND [M_仕入先ユーザ参照不可店舗].[ﾕｰｻﾞID] = :userId
    AND [M_仕入先ユーザ参照不可店舗].[参照不可企業CD] = [S_売上伝票HF].[企業CD]
    AND [M_仕入先ユーザ参照不可店舗].[参照不可店舗CD] IN (0, [S_売上伝票HF].[店舗CD])
 )
PARTS;
            $parameterInfoList->addIntValue('shiiresakiCode_03', $aspitSession->workComCode());
            $parameterInfoList->addStrValue('userId', $aspitSession->logonUserId());
        }

        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindParameterInfoList($parameterInfoList);
        //SQL実行
        try {
            return $stmt->selectFirstData();
        } catch (AspitNoRecordException $e) {
            //伝票データ無し
            return '0';
        }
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
FROM [S_売上伝票HF] WITH(NOLOCK)
WHERE [S_売上伝票HF].[企業CD] = :kigyoCode
  AND [S_売上伝票HF].[企業伝票番号] = :denpyoNumber
  AND EXISTS
  (SELECT * FROM [S_ﾄｰﾎｰ発注伝票付加情報HF] WITH(NOLOCK)
   WHERE [S_売上伝票HF].[企業CD] =[S_ﾄｰﾎｰ発注伝票付加情報HF].[企業CD]
     AND [S_売上伝票HF].[企業伝票番号] =[S_ﾄｰﾎｰ発注伝票付加情報HF].[企業伝票番号]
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

    //region 単価更新操作関連のメソッド群
    /**
     * 更新前のチェック処理
     *
     * @param string $createDateTime 作成日時
     * @return array [ '更新可否', '結果メッセージ' ]
     * @throws AspitDatabaseException DBエラー発生時。
     */
    public function validateUpdate(string $createDateTime): array
    {
        //・買掛締済チェック
        if (!$this->selectValidateKaikakeShime($createDateTime)) {
            //更新不可
            $this->logger->debug('Tjf050Dao->validateUpdate：買掛締済チェック -> 更新不可');
            $resultMessage = '買掛締済みのﾃﾞｰﾀはﾏｽﾀ単価反映できません';
            return [false, $resultMessage];
        }

        //チェックOK
        return [true, '', ''];
    }

    /**
     * 買掛締済チェック処理
     *
     * @param string $createDateTime 作成日時
     * @return bool 更新OKの場合true
     * @throws AspitDatabaseException DBエラー発生時。
     */
    private function selectValidateKaikakeShime(string $createDateTime): bool
    {
        //SQL構築
        $sql = <<<SQL
SELECT
  ISNULL([最大買掛締].[買掛締日], '') AS [買掛締日]
 ,[S_売上伝票HF].[出荷日]
FROM [WTJ_出荷確定一覧] WITH(NOLOCK)
INNER JOIN [S_売上伝票HF] WITH(NOLOCK)
  ON [S_売上伝票HF].[企業CD] = [WTJ_出荷確定一覧].[企業CD]
  AND [S_売上伝票HF].[企業伝票番号] = [WTJ_出荷確定一覧].[企業伝票番号]
LEFT JOIN (
     SELECT
       [仕入先CD]
     , [企業CD]
     , MAX([買掛締年月日]) AS [買掛締日]
     FROM [VJ_買掛締] WITH(NOLOCK)
     WHERE [仕入先CD] = :shiiresakiCode
     GROUP BY
       [仕入先CD]
     , [企業CD]
) AS [最大買掛締]
  ON [S_売上伝票HF].[企業CD] = [最大買掛締].[企業CD]
  AND [S_売上伝票HF].[仕入先CD] = [最大買掛締].[仕入先CD]
WHERE [WTJ_出荷確定一覧].[作成日時] = :createDateTime
  AND [WTJ_出荷確定一覧].[AspitID] = :aspitId
  AND [WTJ_出荷確定一覧].[ﾏｽﾀ単価反映ﾌﾗｸﾞ] = 1
SQL;
        $aspitSession = $this->getAspitSession();
        if ($aspitSession->workUserType() === UserType::HONBU) {
            $search = 'WHERE [仕入先CD] = :shiiresakiCode';
            $replace = 'WHERE [企業CD] = :kigyoCode';
            $sql = str_replace($search, $replace, $sql);
        }

        //SQL実行
        $stmt = $this->prepare($sql);
        if ($aspitSession->workUserType() === UserType::HONBU) {
            $stmt->bindIntValue('kigyoCode', $aspitSession->workComCode());
        } else {
            $stmt->bindIntValue('shiiresakiCode', $aspitSession->workComCode());
        }
        $stmt->bindStrValue('createDateTime', $createDateTime);
        $stmt->bindStrValue('aspitId', $this->getAspitID());
        $result = $stmt->selectArrayData();
        $isOK = true;
        foreach ($result as $row) {
            if ($row['買掛締日'] >= $row['出荷日']) {
                $isOK = false;
            }
        }
        return $isOK;
    }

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
        $this->logger->debug('Tjf050Dao->updateDenpyo：W_消費税計算_伝票単位HFへの登録');
        $this->insertWTaxCalculateHF($createDateTime, $insertDateTime);

        $this->logger->debug('Tjf050Dao->updateDenpyo：W_消費税計算_伝票単位MFへの登録');
        $this->insertWTaxCalculateMF($criteria, $insertDateTime);

        $this->logger->debug('Tjf050Dao->updateDenpyo：ストアド [PW_消費税計算_伝票単位] の実行');
        $this->executePWTaxCalculateDenpyo($insertDateTime);
    }

    /**
     * 伝票関連テーブルの更新処理。
     *
     * @param string $updateDateTime 更新日時
     * @param string $insertDateTime 計算用ワーク登録日時
     * @param string $createDateTime WTJ_出荷確定一覧作成日時
     * @return int 更新件数
     * @throws AspitDatabaseException DBエラー発生時
     */
    public function updateDenpyo(string $updateDateTime, string $insertDateTime, string $createDateTime): int
    {
        $rowCount = 0;
        //S_売上伝票MF
        $this->logger->debug('Tjf050Dao->updateDenpyo：S_売上伝票MFへの更新');
        $rowCount += $this->updateUriageDenpyoMF($updateDateTime, $insertDateTime);
        //S_売上伝票HF
        $this->logger->debug('Tjf050Dao->updateDenpyo：S_売上伝票HFへの更新');
        $rowCount += $this->updateUriageDenpyoHF($updateDateTime, $insertDateTime);
        //S_売上伝票ｻﾌﾞHF
        $this->logger->debug('Tjf050Dao->updateDenpyo：S_売上伝票ｻﾌﾞHFへの更新');
        $rowCount += $this->updateUriageDenpyoSubHF($updateDateTime, $insertDateTime);
        //S_入出荷予定伝票MF
        $this->logger->debug('Tjf050Dao->updateDenpyo：S_入出荷予定伝票MFへの更新');
        $rowCount += $this->updateNyushukkaYoteiDenpyoMF($updateDateTime, $insertDateTime);
        //S_入出荷予定伝票HF
        $this->logger->debug('Tjf050Dao->updateDenpyo：S_入出荷予定伝票HFへの更新');
        $rowCount += $this->updateNyushukkaYoteiDenpyoHF($updateDateTime, $insertDateTime);
        //S_入出荷予定伝票ｻﾌﾞHF
        $this->logger->debug('Tjf050Dao->updateDenpyo：S_入出荷予定伝票ｻﾌﾞHFへの更新');
        $rowCount += $this->updateNyushukkaYoteiDenpyoSubHF($updateDateTime, $insertDateTime);

        //ストアド [PJ_売上伝票更新] の実行
        $this->logger->debug('Tjf050Dao->updateDenpyo：ストアド [PJ_売上伝票更新] の実行');
        $this->executePJUriageDenpyoUpdate($createDateTime);

        $this->logger->debug('Tjf050Dao->updateDenpyo：ストアド [PW_違算チェック_複数伝票] の実行');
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
, [WTJ_出荷確定一覧].[AspitID]
, [伝票種類].[伝票種類区分]
, [S_売上伝票HF].[企業CD]
, [S_売上伝票HF].[企業伝票番号]
, [S_売上伝票HF].[店舗CD]
, [S_売上伝票HF].[仕入先CD]
, [S_売上伝票HF].[仕入先営業所CD]
, [S_売上伝票HF].[売上日]
, [S_売上伝票HF].[伝票区分]
, ISNULL([S_売上伝票HF].[返品元年月], '')
, ISNULL([S_売上伝票HF].[旧税率ﾌﾗｸﾞ], 0)
, [M_企業仕入先].[締日]
, [M_企業仕入先].[消費税端数桁数]
, [M_企業仕入先].[消費税端数処理区分]
, [M_企業仕入先].[合計端数桁数]
, [M_企業仕入先].[合計端数処理区分]
, [M_企業仕入先].[消費税計算方法切替月度]
, [M_企業仕入先].[消費税計算方法区分]
FROM (
  SELECT 1 AS [伝票種類区分]
  UNION ALL
  SELECT 2 AS [伝票種類区分]
) AS [伝票種類]
CROSS JOIN [WTJ_出荷確定一覧] WITH(NOLOCK)
LEFT JOIN [S_売上伝票HF] WITH(NOLOCK)
  ON [S_売上伝票HF].[企業CD] = [WTJ_出荷確定一覧].[企業CD]
  AND [S_売上伝票HF].[企業伝票番号] = [WTJ_出荷確定一覧].[企業伝票番号]
LEFT JOIN [S_入出荷予定伝票HF] WITH(NOLOCK)
  ON [S_入出荷予定伝票HF].[企業CD] = [WTJ_出荷確定一覧].[企業CD]
  AND [S_入出荷予定伝票HF].[企業伝票番号] = [WTJ_出荷確定一覧].[企業伝票番号]
LEFT JOIN [M_企業仕入先] WITH(NOLOCK)
  ON [M_企業仕入先].[企業CD] = [S_売上伝票HF].[企業CD]
  AND [M_企業仕入先].[仕入先CD] = [S_売上伝票HF].[仕入先CD]
WHERE [WTJ_出荷確定一覧].[作成日時] = :createDateTime
  AND [WTJ_出荷確定一覧].[AspitID] = :aspitId
  AND [WTJ_出荷確定一覧].[ﾏｽﾀ単価反映ﾌﾗｸﾞ] = 1
  AND (
       [伝票種類].[伝票種類区分] = 2
    OR [伝票種類].[伝票種類区分] = 1
    AND [S_入出荷予定伝票HF].[検品ﾌﾗｸﾞ] = 0
    AND [M_企業仕入先].[ﾏｽﾀ単価自動反映区分] = 1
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
        $uriage = DenpyoTypeKubun::URIAGE;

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
, [S_売上伝票MF].[企業CD]
, [S_売上伝票MF].[企業伝票番号]
, [S_売上伝票MF].[行番号]
, [S_売上伝票MF].[企業食材CD]
, [S_売上伝票MF].[業者食材CD]
, [S_売上伝票MF].[売上数量]
, ISNULL(
    CASE WHEN [店舗使用食材単価一覧].[相場品区分] = 2
         THEN CASE WHEN [M_店舗].[FC区分] = 0 AND [W_消費税計算_伝票単位HF].[IN_伝票種類区分] = {$nyushukka} THEN [S_入出荷予定伝票MF].[仕入単価]
                   WHEN [M_店舗].[FC区分] = 0 AND [W_消費税計算_伝票単位HF].[IN_伝票種類区分] = {$uriage} THEN [S_売上伝票MF].[売上単価]
                   WHEN [M_店舗].[FC区分] = 1 AND [W_消費税計算_伝票単位HF].[IN_伝票種類区分] = {$nyushukka} THEN [S_入出荷予定伝票MF].[店舗仕入単価]
                   WHEN [M_店舗].[FC区分] = 1 AND [W_消費税計算_伝票単位HF].[IN_伝票種類区分] = {$uriage} THEN [S_売上伝票MF].[店舗売上単価]
                   ELSE 0
              END
         ELSE CASE WHEN [M_店舗].[FC区分] = 0
                   THEN CASE WHEN [店舗使用食材単価一覧].[店舗毎単価使用区分] = 1 AND ISNULL([店舗使用食材単価一覧].[適用開始日_店舗毎], '') <> ''
                   AND [店舗使用食材単価一覧].[適用開始日_店舗毎] <= [S_売上伝票HF].[出荷日] AND [S_売上伝票HF].[出荷日] <= [店舗使用食材単価一覧].[適用終了日_店舗毎]
                       THEN 本部売価_店舗毎_1
                       ELSE [店舗使用食材単価一覧].[本部売価]
                   END
                   ELSE CASE WHEN [店舗使用食材単価一覧].[店舗毎単価使用区分] = 1 AND ISNULL([店舗使用食材単価一覧].[適用開始日_店舗毎], '') <> ''
                   AND [店舗使用食材単価一覧].[適用開始日_店舗毎] <= [S_売上伝票HF].[出荷日] AND [S_売上伝票HF].[出荷日] <= [店舗使用食材単価一覧].[適用終了日_店舗毎]
                       THEN 店舗売価_店舗毎
                       ELSE [店舗使用食材単価一覧].[店舗売価]
                   END
              END
    END
  , 0) AS [店舗単価]
, ISNULL(
    CASE WHEN [店舗使用食材単価一覧].[相場品区分] = 2
         THEN CASE WHEN [W_消費税計算_伝票単位HF].[IN_伝票種類区分] = {$nyushukka}
                   THEN [S_入出荷予定伝票MF].[仕入単価]
                   ELSE [S_売上伝票MF].[売上単価]
              END
         ELSE CASE WHEN [店舗使用食材単価一覧].[店舗毎単価使用区分] = 1 AND ISNULL([店舗使用食材単価一覧].[適用開始日_店舗毎], '') <> ''
         AND [店舗使用食材単価一覧].[適用開始日_店舗毎] <= [S_売上伝票HF].[出荷日] AND [S_売上伝票HF].[出荷日] <= [店舗使用食材単価一覧].[適用終了日_店舗毎]
              THEN 本部売価_店舗毎_2
              ELSE [店舗使用食材単価一覧].[本部売価]
         END
    END
  , 0) AS [単価]
, ISNULL(
    CASE WHEN CASE WHEN ISNULL([M_業者企業食材].[新消費税区分開始日], '') = ''
                   THEN '9999/99/99'
                   ELSE [M_業者企業食材].[新消費税区分開始日]
              END <= [S_売上伝票HF].[出荷日]
         THEN [M_業者企業食材].[新消費税区分]
         ELSE [M_業者企業食材].[消費税区分]
    END
  , 0) AS [消費税区分]
, ISNULL([M_業者企業食材].[消費税率区分], 0) AS [消費税率区分]
FROM [W_消費税計算_伝票単位HF] WITH(NOLOCK)
LEFT JOIN [S_売上伝票HF] WITH(NOLOCK)
  ON [S_売上伝票HF].[企業CD] = [W_消費税計算_伝票単位HF].[IN_企業CD]
  AND [S_売上伝票HF].[企業伝票番号] = [W_消費税計算_伝票単位HF].[IN_企業伝票番号]
LEFT JOIN [S_売上伝票MF] WITH(NOLOCK)
  ON [S_売上伝票MF].[企業CD] = [S_売上伝票HF].[企業CD]
  AND [S_売上伝票MF].[企業伝票番号] = [S_売上伝票HF].[企業伝票番号]
LEFT JOIN (
  SELECT 0 AS 企業CD, 0 AS 企業食材CD, 0 AS 店舗CD, 0 AS 仕入先CD, 0 AS 業者食材CD, 0 AS 開始日, 0 AS 終了日, 0 AS 相場品区分, 0 AS 本部売価, 0 AS 店舗売価
) AS [店舗使用食材単価一覧]
  ON [S_売上伝票HF].[企業CD] = [店舗使用食材単価一覧].[企業CD]
  AND [S_売上伝票MF].[企業食材CD] = [店舗使用食材単価一覧].[企業食材CD]
  AND [S_売上伝票HF].[店舗CD] = [店舗使用食材単価一覧].[店舗CD]
  AND [S_売上伝票HF].[仕入先CD] = [店舗使用食材単価一覧].[仕入先CD]
  AND [S_売上伝票MF].[業者食材CD] = [店舗使用食材単価一覧].[業者食材CD]
  AND [S_売上伝票HF].[出荷日] >= [店舗使用食材単価一覧].[開始日]
  AND [S_売上伝票HF].[出荷日] < [店舗使用食材単価一覧].[終了日]
LEFT JOIN [M_業者企業食材] WITH(NOLOCK)
  ON [M_業者企業食材].[企業CD] = [S_売上伝票HF].[企業CD]
  AND [M_業者企業食材].[業者CD] = [S_売上伝票HF].[仕入先CD]
  AND [M_業者企業食材].[企業食材CD] = [S_売上伝票MF].[企業食材CD]
  AND [M_業者企業食材].[業者食材CD] = [S_売上伝票MF].[業者食材CD]
LEFT JOIN [M_店舗] WITH(NOLOCK)
  ON [M_店舗].[企業CD] = [S_売上伝票HF].[企業CD]
  AND [M_店舗].[店舗CD] = [S_売上伝票HF].[店舗CD]
LEFT JOIN [S_入出荷予定伝票MF] WITH(NOLOCK)
  ON [S_入出荷予定伝票MF].[企業CD] = [S_売上伝票MF].[企業CD]
  AND [S_入出荷予定伝票MF].[企業伝票番号] = [S_売上伝票MF].[企業伝票番号]
  AND [S_入出荷予定伝票MF].[行番号] = [S_売上伝票MF].[行番号]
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
        $existsList = $this->getExistsList($criteria['kigyo'], $criteria['tenpo'], $option);
        $sql = str_replace('SELECT 0 AS 企業CD, 0 AS 企業食材CD, 0 AS 店舗CD, 0 AS 仕入先CD, 0 AS 業者食材CD, 0 AS 開始日, 0 AS 終了日, 0 AS 相場品区分, 0 AS 本部売価, 0 AS 店舗売価', $replaceSql, $sql);
        $sql = str_replace('本部売価_店舗毎_1', $this->getHonbuBaikaPerTenpo($existsList, '店舗使用食材単価一覧', '[S_売上伝票HF].[出荷日]'), $sql);
        $sql = str_replace('本部売価_店舗毎_2', $this->getHonbuBaikaPerTenpo($existsList, '店舗使用食材単価一覧', '[S_売上伝票HF].[出荷日]'), $sql);
        $sql = str_replace('店舗売価_店舗毎', $this->getTenpoBaikaPerTenpo($existsList, '店舗使用食材単価一覧', '[S_売上伝票HF].[出荷日]'), $sql);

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
        //[PW_消費税計算_伝票単位] 作成日時, AspitID, テーブルインデックス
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
     * S_売上伝票MFの更新処理。
     *
     * @param string $updateDateTime 更新日時
     * @param string $createDateTime 計算用ワーク登録日時
     * @return int 更新件数
     * @throws AspitDatabaseException DBエラー発生時
     */
    private function updateUriageDenpyoMF(string $updateDateTime, string $createDateTime): int
    {
        $sql = <<<SQL
UPDATE [S_売上伝票MF] SET
  [店舗売上単価]   = [W_消費税計算_伝票単位MF].[IN_店舗単価]
, [店舗売上金額]   = [W_消費税計算_伝票単位MF].[OUT_店舗仕入金額]
, [売上単価]       = [W_消費税計算_伝票単位MF].[IN_単価]
, [売上金額]       = [W_消費税計算_伝票単位MF].[OUT_仕入金額]
, [消費税区分]     = [W_消費税計算_伝票単位MF].[IN_消費税区分]
, [消費税率区分]   = [W_消費税計算_伝票単位MF].[IN_消費税率区分]
, [店舗税抜単価]   = [W_消費税計算_伝票単位MF].[OUT_店舗税抜単価]
, [税抜単価]       = [W_消費税計算_伝票単位MF].[OUT_税抜単価]
, [店舗単価消費税] = [W_消費税計算_伝票単位MF].[OUT_店舗単価消費税]
, [単価消費税]     = [W_消費税計算_伝票単位MF].[OUT_単価消費税]
, [ﾕｰｻﾞID]         = :userId
, [更新日付]       = :updateDateTime
FROM [W_消費税計算_伝票単位MF] WITH(NOLOCK)
WHERE [W_消費税計算_伝票単位MF].[作成日時] = :createDateTime
  AND [W_消費税計算_伝票単位MF].[AspitID] = :aspitId
  AND [S_売上伝票MF].[企業CD] = [W_消費税計算_伝票単位MF].[IN_企業CD]
  AND [S_売上伝票MF].[企業伝票番号] = [W_消費税計算_伝票単位MF].[IN_企業伝票番号]
  AND [S_売上伝票MF].[行番号] = [W_消費税計算_伝票単位MF].[IN_行番号]
  AND [W_消費税計算_伝票単位MF].[IN_伝票種類区分] = :denpyoTypeKubun
SQL;

        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindStrValue('userId', $this->getAspitSession()->logonUserId());
        $stmt->bindStrValue('updateDateTime', $updateDateTime);
        $stmt->bindStrValue('createDateTime', $createDateTime);
        $stmt->bindStrValue('aspitId', $this->getAspitID());
        $stmt->bindIntValue('denpyoTypeKubun', DenpyoTypeKubun::URIAGE);

        //更新処理
        $this->logger->action('Tjf050Dao->updateUriageDenpyoMF：S_売上伝票MFへの更新');
        return $stmt->executeSql();
    }

    /**
     * S_売上伝票HFの更新処理。
     *
     * @param string $updateDateTime 更新日時
     * @param string $createDateTime 計算用ワーク登録日時
     * @return int 更新件数
     * @throws AspitDatabaseException DBエラー発生時
     */
    private function updateUriageDenpyoHF(string $updateDateTime, string $createDateTime): int
    {
        $sql = <<<SQL
UPDATE [S_売上伝票HF] SET
  [店舗伝票合計金額]                    = [W_消費税計算_伝票単位HF].[OUT_店舗伝票合計金額]
, [店舗伝票外税対象金額]                = [W_消費税計算_伝票単位HF].[OUT_店舗伝票外税対象金額]
, [店舗伝票外税消費税金額]              = [W_消費税計算_伝票単位HF].[OUT_店舗伝票外税消費税金額]
, [伝票合計金額]                        = [W_消費税計算_伝票単位HF].[OUT_伝票合計金額]
, [伝票外税対象金額]                    = [W_消費税計算_伝票単位HF].[OUT_伝票外税対象金額]
, [伝票外税消費税金額]                  = [W_消費税計算_伝票単位HF].[OUT_伝票外税消費税金額]
, [返品元年月]                          = [W_消費税計算_伝票単位HF].[IN_返品元年月]
, [旧税率ﾌﾗｸﾞ]                          = [W_消費税計算_伝票単位HF].[OUT_旧税率フラグ]
, [ﾕｰｻﾞID]                              = :userId
, [更新日付]                            = :updateDateTime
, [店舗伝票外税対象金額_標準税率対象]   = [W_消費税計算_伝票単位HF].[OUT_店舗伝票外税対象金額_標準税率対象]
, [店舗伝票外税対象金額_軽減税率対象]   = [W_消費税計算_伝票単位HF].[OUT_店舗伝票外税対象金額_軽減税率対象]
, [店舗伝票外税消費税金額_標準税率対象] = [W_消費税計算_伝票単位HF].[OUT_店舗伝票外税消費税金額_標準税率対象]
, [店舗伝票外税消費税金額_軽減税率対象] = [W_消費税計算_伝票単位HF].[OUT_店舗伝票外税消費税金額_軽減税率対象]
, [伝票外税対象金額_標準税率対象]       = [W_消費税計算_伝票単位HF].[OUT_伝票外税対象金額_標準税率対象]
, [伝票外税対象金額_軽減税率対象]       = [W_消費税計算_伝票単位HF].[OUT_伝票外税対象金額_軽減税率対象]
, [伝票外税消費税金額_標準税率対象]     = [W_消費税計算_伝票単位HF].[OUT_伝票外税消費税金額_標準税率対象]
, [伝票外税消費税金額_軽減税率対象]     = [W_消費税計算_伝票単位HF].[OUT_伝票外税消費税金額_軽減税率対象]
FROM [W_消費税計算_伝票単位HF] WITH(NOLOCK)
WHERE [W_消費税計算_伝票単位HF].[作成日時] = :createDateTime
  AND [W_消費税計算_伝票単位HF].[AspitID] = :aspitId
  AND [S_売上伝票HF].[企業CD] = [W_消費税計算_伝票単位HF].[IN_企業CD]
  AND [S_売上伝票HF].[企業伝票番号] = [W_消費税計算_伝票単位HF].[IN_企業伝票番号]
  AND [W_消費税計算_伝票単位HF].[IN_伝票種類区分] = :denpyoTypeKubun
SQL;

        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindStrValue('userId', $this->getAspitSession()->logonUserId());
        $stmt->bindStrValue('updateDateTime', $updateDateTime);
        $stmt->bindStrValue('createDateTime', $createDateTime);
        $stmt->bindStrValue('aspitId', $this->getAspitID());
        $stmt->bindIntValue('denpyoTypeKubun', DenpyoTypeKubun::URIAGE);

        //更新処理
        $this->logger->action('Tjf050Dao->updateUriageDenpyoHF：S_売上伝票HFへの更新');
        return $stmt->executeSql();
    }

    /**
     * S_売上伝票ｻﾌﾞHFの更新処理。
     *
     * @param string $updateDateTime 更新日時
     * @param string $createDateTime 計算用ワーク登録日時
     * @return int 更新件数
     * @throws AspitDatabaseException DBエラー発生時
     */
    private function updateUriageDenpyoSubHF(string $updateDateTime, string $createDateTime): int
    {
        $sql = <<<SQL
UPDATE [S_売上伝票ｻﾌﾞHF] SET
  [店舗伝票内税対象金額]                = [W_消費税計算_伝票単位HF].[OUT_店舗伝票内税対象金額]
, [店舗伝票内税消費税金額]              = [W_消費税計算_伝票単位HF].[OUT_店舗伝票内税消費税金額]
, [伝票内税対象金額]                    = [W_消費税計算_伝票単位HF].[OUT_伝票内税対象金額]
, [伝票内税消費税金額]                  = [W_消費税計算_伝票単位HF].[OUT_伝票内税消費税金額]
, [消費税率]                            = [W_消費税計算_伝票単位HF].[OUT_消費税率]
, [消費税率_軽減]                       = [W_消費税計算_伝票単位HF].[OUT_消費税率_軽減]
, [ﾕｰｻﾞID]                              = :userId
, [更新日付]                            = :updateDateTime
, [店舗伝票内税対象金額_標準税率対象]   = [W_消費税計算_伝票単位HF].[OUT_店舗伝票内税対象金額_標準税率対象]
, [店舗伝票内税対象金額_軽減税率対象]   = [W_消費税計算_伝票単位HF].[OUT_店舗伝票内税対象金額_軽減税率対象]
, [店舗伝票内税消費税金額_標準税率対象] = [W_消費税計算_伝票単位HF].[OUT_店舗伝票内税消費税金額_標準税率対象]
, [店舗伝票内税消費税金額_軽減税率対象] = [W_消費税計算_伝票単位HF].[OUT_店舗伝票内税消費税金額_軽減税率対象]
, [伝票内税対象金額_標準税率対象]       = [W_消費税計算_伝票単位HF].[OUT_伝票内税対象金額_標準税率対象]
, [伝票内税対象金額_軽減税率対象]       = [W_消費税計算_伝票単位HF].[OUT_伝票内税対象金額_軽減税率対象]
, [伝票内税消費税金額_標準税率対象]     = [W_消費税計算_伝票単位HF].[OUT_伝票内税消費税金額_標準税率対象]
, [伝票内税消費税金額_軽減税率対象]     = [W_消費税計算_伝票単位HF].[OUT_伝票内税消費税金額_軽減税率対象]
, [伝票非課税対象金額]                  = [W_消費税計算_伝票単位HF].[OUT_伝票非課税対象金額]
, [店舗伝票非課税対象金額]              = [W_消費税計算_伝票単位HF].[OUT_店舗伝票非課税対象金額]
FROM [W_消費税計算_伝票単位HF] WITH(NOLOCK)
WHERE [W_消費税計算_伝票単位HF].[作成日時] = :createDateTime
  AND [W_消費税計算_伝票単位HF].[AspitID] = :aspitId
  AND [S_売上伝票ｻﾌﾞHF].[企業CD] = [W_消費税計算_伝票単位HF].[IN_企業CD]
  AND [S_売上伝票ｻﾌﾞHF].[企業伝票番号] = [W_消費税計算_伝票単位HF].[IN_企業伝票番号]
  AND [W_消費税計算_伝票単位HF].[IN_伝票種類区分] = :denpyoTypeKubun
SQL;

        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindStrValue('userId', $this->getAspitSession()->logonUserId());
        $stmt->bindStrValue('updateDateTime', $updateDateTime);
        $stmt->bindStrValue('createDateTime', $createDateTime);
        $stmt->bindStrValue('aspitId', $this->getAspitID());
        $stmt->bindIntValue('denpyoTypeKubun', DenpyoTypeKubun::URIAGE);

        //更新処理
        $this->logger->action('Tjf050Dao->updateUriageDenpyoSubHF：S_売上伝票ｻﾌﾞHFへの更新');
        return $stmt->executeSql();
    }

    /**
     * S_入出荷予定伝票MFの更新処理。
     *
     * @param string $updateDateTime 更新日時
     * @param string $createDateTime 計算用ワーク登録日時
     * @return int 更新件数
     * @throws AspitDatabaseException DBエラー発生時
     */
    private function updateNyushukkaYoteiDenpyoMF(string $updateDateTime, string $createDateTime): int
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
WHERE [W_消費税計算_伝票単位MF].[作成日時] = :createDateTime
  AND [W_消費税計算_伝票単位MF].[AspitID] = :aspitId
  AND [S_入出荷予定伝票MF].[企業CD] = [W_消費税計算_伝票単位MF].[IN_企業CD]
  AND [S_入出荷予定伝票MF].[企業伝票番号] = [W_消費税計算_伝票単位MF].[IN_企業伝票番号]
  AND [S_入出荷予定伝票MF].[行番号] = [W_消費税計算_伝票単位MF].[IN_行番号]
  AND [W_消費税計算_伝票単位MF].[IN_伝票種類区分] = :denpyoTypeKubun
SQL;

        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindStrValue('userId', $this->getAspitSession()->logonUserId());
        $stmt->bindStrValue('updateDateTime', $updateDateTime);
        $stmt->bindStrValue('createDateTime', $createDateTime);
        $stmt->bindStrValue('aspitId', $this->getAspitID());
        $stmt->bindIntValue('denpyoTypeKubun', DenpyoTypeKubun::NYUSHUKKA);

        //更新処理
        $count = $stmt->executeSql();
        if ($count > 0) {
            //更新された場合ログ出力
            $this->logger->action('Tjf050Dao->updateNyushukkaYoteiDenpyoMF：S_入出荷予定伝票MFへの更新');
        }
        return $count;
    }

    /**
     * S_入出荷予定伝票HFの更新処理。
     *
     * @param string $updateDateTime 更新日時
     * @param string $createDateTime 計算用ワーク登録日時
     * @return int 更新件数
     * @throws AspitDatabaseException DBエラー発生時
     */
    private function updateNyushukkaYoteiDenpyoHF(string $updateDateTime, string $createDateTime): int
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
, [ﾕｰｻﾞID]                              = :userId
, [更新日付]                            = :updateDateTime
, [店舗伝票外税対象金額_標準税率対象]   = [W_消費税計算_伝票単位HF].[OUT_店舗伝票外税対象金額_標準税率対象]
, [店舗伝票外税対象金額_軽減税率対象]   = [W_消費税計算_伝票単位HF].[OUT_店舗伝票外税対象金額_軽減税率対象]
, [店舗伝票外税消費税金額_標準税率対象] = [W_消費税計算_伝票単位HF].[OUT_店舗伝票外税消費税金額_標準税率対象]
, [店舗伝票外税消費税金額_軽減税率対象] = [W_消費税計算_伝票単位HF].[OUT_店舗伝票外税消費税金額_軽減税率対象]
, [伝票外税対象金額_標準税率対象]       = [W_消費税計算_伝票単位HF].[OUT_伝票外税対象金額_標準税率対象]
, [伝票外税対象金額_軽減税率対象]       = [W_消費税計算_伝票単位HF].[OUT_伝票外税対象金額_軽減税率対象]
, [伝票外税消費税金額_標準税率対象]     = [W_消費税計算_伝票単位HF].[OUT_伝票外税消費税金額_標準税率対象]
, [伝票外税消費税金額_軽減税率対象]     = [W_消費税計算_伝票単位HF].[OUT_伝票外税消費税金額_軽減税率対象]
FROM [W_消費税計算_伝票単位HF] WITH(NOLOCK)
WHERE [W_消費税計算_伝票単位HF].[作成日時] = :createDateTime
  AND [W_消費税計算_伝票単位HF].[AspitID] = :aspitId
  AND [S_入出荷予定伝票HF].[企業CD] = [W_消費税計算_伝票単位HF].[IN_企業CD]
  AND [S_入出荷予定伝票HF].[企業伝票番号] = [W_消費税計算_伝票単位HF].[IN_企業伝票番号]
  AND [W_消費税計算_伝票単位HF].[IN_伝票種類区分] = :denpyoTypeKubun
SQL;

        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindStrValue('userId', $this->getAspitSession()->logonUserId());
        $stmt->bindStrValue('updateDateTime', $updateDateTime);
        $stmt->bindStrValue('createDateTime', $createDateTime);
        $stmt->bindStrValue('aspitId', $this->getAspitID());
        $stmt->bindIntValue('denpyoTypeKubun', DenpyoTypeKubun::NYUSHUKKA);

        //更新処理
        $count = $stmt->executeSql();
        if ($count > 0) {
            //更新された場合ログ出力
            $this->logger->action('Tjf050Dao->updateNyushukkaYoteiDenpyoHF：S_入出荷予定伝票HFへの更新');
        }
        return $count;
    }

    /**
     * S_入出荷予定伝票ｻﾌﾞHFの更新処理。
     *
     * @param string $updateDateTime 更新日時
     * @param string $createDateTime 計算用ワーク登録日時
     * @return int 更新件数
     * @throws AspitDatabaseException DBエラー発生時
     */
    private function updateNyushukkaYoteiDenpyoSubHF(string $updateDateTime, string $createDateTime): int
    {
        $sql = <<<SQL
UPDATE [S_入出荷予定伝票ｻﾌﾞHF] SET
  [店舗伝票内税対象金額]   = [W_消費税計算_伝票単位HF].[OUT_店舗伝票内税対象金額]
, [店舗伝票内税消費税金額] = [W_消費税計算_伝票単位HF].[OUT_店舗伝票内税消費税金額]
, [伝票内税対象金額]       = [W_消費税計算_伝票単位HF].[OUT_伝票内税対象金額]
, [伝票内税消費税金額]     = [W_消費税計算_伝票単位HF].[OUT_伝票内税消費税金額]
, [消費税率]               = [W_消費税計算_伝票単位HF].[OUT_消費税率]
, [消費税率_軽減]          = [W_消費税計算_伝票単位HF].[OUT_消費税率_軽減]
, [ﾕｰｻﾞID]                 = :userId
, [更新日付]               = :updateDateTime
, [店舗伝票内税対象金額_標準税率対象]   = [W_消費税計算_伝票単位HF].[OUT_店舗伝票内税対象金額_標準税率対象]
, [店舗伝票内税対象金額_軽減税率対象]   = [W_消費税計算_伝票単位HF].[OUT_店舗伝票内税対象金額_軽減税率対象]
, [店舗伝票内税消費税金額_標準税率対象] = [W_消費税計算_伝票単位HF].[OUT_店舗伝票内税消費税金額_標準税率対象]
, [店舗伝票内税消費税金額_軽減税率対象] = [W_消費税計算_伝票単位HF].[OUT_店舗伝票内税消費税金額_軽減税率対象]
, [伝票内税対象金額_標準税率対象]       = [W_消費税計算_伝票単位HF].[OUT_伝票内税対象金額_標準税率対象]
, [伝票内税対象金額_軽減税率対象]       = [W_消費税計算_伝票単位HF].[OUT_伝票内税対象金額_軽減税率対象]
, [伝票内税消費税金額_標準税率対象]     = [W_消費税計算_伝票単位HF].[OUT_伝票内税消費税金額_標準税率対象]
, [伝票内税消費税金額_軽減税率対象]     = [W_消費税計算_伝票単位HF].[OUT_伝票内税消費税金額_軽減税率対象]
, [伝票非課税対象金額]                  = [W_消費税計算_伝票単位HF].[OUT_伝票非課税対象金額]
, [店舗伝票非課税対象金額]              = [W_消費税計算_伝票単位HF].[OUT_店舗伝票非課税対象金額]
FROM [W_消費税計算_伝票単位HF] WITH(NOLOCK)
WHERE [W_消費税計算_伝票単位HF].[作成日時] = :createDateTime
  AND [W_消費税計算_伝票単位HF].[AspitID] = :aspitId
  AND [S_入出荷予定伝票ｻﾌﾞHF].[企業CD] = [W_消費税計算_伝票単位HF].[IN_企業CD]
  AND [S_入出荷予定伝票ｻﾌﾞHF].[企業伝票番号] = [W_消費税計算_伝票単位HF].[IN_企業伝票番号]
  AND [W_消費税計算_伝票単位HF].[IN_伝票種類区分] = :denpyoTypeKubun
SQL;

        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindStrValue('userId', $this->getAspitSession()->logonUserId());
        $stmt->bindStrValue('updateDateTime', $updateDateTime);
        $stmt->bindStrValue('createDateTime', $createDateTime);
        $stmt->bindStrValue('aspitId', $this->getAspitID());
        $stmt->bindIntValue('denpyoTypeKubun', DenpyoTypeKubun::NYUSHUKKA);

        //更新処理
        $count = $stmt->executeSql();
        if ($count > 0) {
            //更新された場合ログ出力
            $this->logger->action('Tjf050Dao->updateNyushukkaYoteiDenpyoSubHF：S_入出荷予定伝票ｻﾌﾞHFへの更新');
        }
        return $count;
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
, [企業伝票番号]
FROM [WTJ_出荷確定一覧] WITH(NOLOCK)
WHERE [WTJ_出荷確定一覧].[作成日時] = :createDateTime
  AND [WTJ_出荷確定一覧].[AspitID] = :aspitId
  AND [WTJ_出荷確定一覧].[ﾏｽﾀ単価反映ﾌﾗｸﾞ] = 1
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
            $stmt->bindIntValue('kigyoDenpyoNo', $target['企業伝票番号']);
            //ストアドプロシージャの実行
            $stmt->executeProcedure('PJ_売上伝票更新');
        }
    }
    //endregion

    //region 違算チェック関連処理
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
 [WTJ_出荷確定一覧].[作成日時]
,[WTJ_出荷確定一覧].[AspitID]
,[WTJ_出荷確定一覧].[企業CD]
,[WTJ_出荷確定一覧].[企業伝票番号]
FROM [WTJ_出荷確定一覧] WITH(NOLOCK)
WHERE [WTJ_出荷確定一覧].[作成日時] = :createDateTime
  AND [WTJ_出荷確定一覧].[AspitID] = :aspitId
  AND [WTJ_出荷確定一覧].[ﾏｽﾀ単価反映ﾌﾗｸﾞ] = 1
SQL;
        //プリペアドステートメント
        $stmt = $this->prepare($sql);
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
