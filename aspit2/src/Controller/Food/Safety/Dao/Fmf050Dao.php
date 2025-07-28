<?php
/**
 * Aspit
 */
declare(strict_types=1);

namespace App\Controller\Food\Safety\Dao;

//インポート
use App\Common\Dao\Food\BaseAspitFoodDao;
use App\Common\Dao\ParameterInfoList;
use App\Common\Enum\Food\CodeMethod;
use App\Common\Enum\Food\LStatusCode;
use App\Common\Enum\UserType;
use App\Common\Exception\AspitDatabaseException;
use App\Common\Exception\AspitDatabaseUnexpectedException;
use App\Common\Exception\AspitException;
use App\Common\Exception\AspitNoRecordException;
use App\Common\Item\AspitItem;
use App\Common\Item\PagingItem;
use App\Common\Utility\DateTimeUtility;
use App\Controller\Food\Api\Dao\SelectboxTenpoDao;
use App\Controller\Food\Safety\Fmf050Controller;

/**
 * 「商品データ照会」画面のDAOクラス。
 *
 * @category DataAccessObject
 * @version  Rev 23.8.10  V2A9-98 食の安心情報サービス リニューアル 新規作成 by 村山
 * @version  Rev 25.3.14  V2A9-1156 食の安心情報サービス機能拡張の件（s-1371） by 鈴木隆士
 * @version  Rev 25.6.13  V2A9-1090 食の安心情報サービス通知機能追加（s-1329） by 伊藤
 * @version  Rev 25.7.28  V2A9-1090 食の安心情報サービス通知機能追加（s-1329） by 川﨑 
 */
class Fmf050Dao extends BaseAspitFoodDao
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

    //region index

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

    /**
     * システム日付 - 通知期間の取得処理。
     *
     * @param int $settingKubun 設定区分
     * @return string システム日付 - 通知期間
     * @throws AspitException DBエラー発生時
     */
    public function selectShohinInfoNotification(int $settingKubun): string
    {
        //SQL構築
        $sql = <<<SQL
SELECT
    [未確認商品通知期間]
    ,[設定区分]
FROM
    [M_FDB商品情報通知設定] WITH (NOLOCK)
WHERE
    [M_FDB商品情報通知設定].[企業CD] = :kigyoCode
    AND [M_FDB商品情報通知設定].[利用者区分] = :logonUserType
    AND [M_FDB商品情報通知設定].[未確認商品通知期間] <> 0
    AND [M_FDB商品情報通知設定].[設定区分] IN (0, :settingKubun)
ORDER BY
    [M_FDB商品情報通知設定].[設定区分]
SQL;
        $aspitSession = $this->getAspitSession();
        $month = '12';
        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindIntValue('kigyoCode', $this->getAspitSession()->workComCode());
        $stmt->bindIntValue('logonUserType', $this->getAspitSession()->workUserType());
        $stmt->bindIntValue('settingKubun', $settingKubun);
        try {
            $data = $stmt->selectArrayData();
            if (count($data) > 0 && $this->getAspitSession()->workUserType() !== UserType::MAKER) {
                $result = array_column($data, '未確認商品通知期間', '設定区分');
                $notificationPeriod = $result[$settingKubun] ?? $result[0];
                if ($month > $notificationPeriod) {
                    return date_create_immutable('today')->modify("-{$notificationPeriod} month")->format(DateTimeUtility::DATE);
                }
            }
            return date_create_immutable('today')->modify("-{$month} month")->format(DateTimeUtility::DATE);
        } catch (AspitDatabaseException $e) {
            throw new AspitDatabaseUnexpectedException();
        }
    }

    //region 食の安心機能使用区分の取得処理

    /**
     * 食の安心機能使用区分の取得処理。
     *
     * @return string 食の安心機能使用区分 1: 使用する 0: 使用しない
     * @throws AspitDatabaseException DBエラー発生時
     */
    public function selectFDBKubun(): string
    {
        //SQL構築
        $sql = <<<SQL
SELECT [M_企業修正].[食の安心情報ｻｰﾋﾞｽ使用区分]
FROM [M_企業修正] WITH(NOLOCK)
WHERE [M_企業修正].[企業CD] = :kigyoCode
SQL;

        switch ($this->getAspitSession()->workUserType()) {
            case UserType::HONBU:
            case UserType::TENPO:
                break;
            case UserType::SHIIRE:
                $sql = str_replace('[M_企業修正]', '[M_仕入先]', $sql);
                $sql = str_replace('[食の安心情報ｻｰﾋﾞｽ使用区分]', '[FDB使用区分]', $sql);
                $sql = str_replace('[企業CD]', '[仕入先CD]', $sql);
                break;
            case UserType::MAKER:
                //メーカーログイン時はチェック無し
                return '1';
            default:
                //サポート無し
                throw new AspitDatabaseUnexpectedException();
        }

        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindIntValue('kigyoCode', $this->getAspitSession()->workComCode());

        try {
            //単一項目取得
            return $stmt->selectFirstData();
        } catch (AspitNoRecordException $e) {
            throw new AspitDatabaseUnexpectedException();
        }
    }
    //endregion

    //region 仕入先自社管理食材の有無の確認

    /**
     * 仕入先自社管理食材の有無を確認する。
     *
     * @return bool true:存在する false:存在しない
     * @throws AspitDatabaseException DBエラー発生時
     */
    public function selectExistJishaShokuzai(): bool
    {
        //SQL構築
        $sql = <<<SQL
SELECT
    *
FROM
    [M_仕入先自社管理食材] WITH (NOLOCK)
WHERE [仕入先CD] = :shiiresakiCode
SQL;
        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindIntValue('shiiresakiCode', $this->getAspitSession()->workComCode());

        try {
            return $stmt->selectExistData();
        } catch (AspitDatabaseException $e) {
            throw new AspitDatabaseUnexpectedException();
        }
    }
    //endregion

    //region 検索条件の選択肢を取得するメソッド群

    //region 原産国コードリストの取得

    /**
     * 原産国リストの取得処理。
     *
     * @return array 原産国リスト
     * @throws AspitDatabaseException DBエラー発生時
     */
    public function selectCountryList(): array
    {
        //SQL構築
        $sql = <<<SQL
SELECT
    [M_FDBﾏｽﾀｺｰﾄﾞﾘｽﾄ].[ｺｰﾄﾞ値]
    , [M_FDBﾏｽﾀｺｰﾄﾞﾘｽﾄ].[ｺｰﾄﾞ名称]
FROM
    [M_FDBﾏｽﾀｺｰﾄﾞﾘｽﾄ] WITH (NOLOCK)
    INNER JOIN [M_FDBﾏｽﾀ項目名管理] WITH (NOLOCK)
        ON [M_FDBﾏｽﾀ項目名管理].[ﾏｽﾀ識別CD] = [M_FDBﾏｽﾀｺｰﾄﾞﾘｽﾄ].[ﾏｽﾀ識別CD]
        AND [M_FDBﾏｽﾀ項目名管理].[項目連番] = [M_FDBﾏｽﾀｺｰﾄﾞﾘｽﾄ].[項目連番]
    LEFT JOIN [M_FDBﾏｽﾀｺｰﾄﾞﾘｽﾄ優先順位] WITH (NOLOCK)
        ON [M_FDBﾏｽﾀｺｰﾄﾞﾘｽﾄ優先順位].[ﾏｽﾀ識別CD] = [M_FDBﾏｽﾀｺｰﾄﾞﾘｽﾄ].[ﾏｽﾀ識別CD]
        AND [M_FDBﾏｽﾀｺｰﾄﾞﾘｽﾄ優先順位].[項目連番] = [M_FDBﾏｽﾀｺｰﾄﾞﾘｽﾄ].[項目連番]
        AND [M_FDBﾏｽﾀｺｰﾄﾞﾘｽﾄ優先順位].[ｺｰﾄﾞ値] = [M_FDBﾏｽﾀｺｰﾄﾞﾘｽﾄ].[ｺｰﾄﾞ値]
WHERE
    [M_FDBﾏｽﾀ項目名管理].[項目名] = '原産国コード'
ORDER BY
    ISNULL([M_FDBﾏｽﾀｺｰﾄﾞﾘｽﾄ優先順位].[優先順位], 9999)
    , [M_FDBﾏｽﾀｺｰﾄﾞﾘｽﾄ].[ｺｰﾄﾞ名称]
SQL;
        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        try {
            return $stmt->selectKeyValueData();
        } catch (AspitDatabaseException $e) {
            throw new AspitDatabaseUnexpectedException();
        }
    }
    //endregion

    //region 主原料の遺伝子組換区分の取得

    /**
     * 主原料の遺伝子組換区分の取得処理。
     *
     * @return array 遺伝子組換区分リスト
     * @throws AspitDatabaseException DBエラー発生時
     */
    public function selectGeneticRecombinationList(): array
    {
        //SQL構築
        $sql = <<<SQL
SELECT
    [M_FDBﾏｽﾀｺｰﾄﾞﾘｽﾄ].[ｺｰﾄﾞ値]
    , [M_FDBﾏｽﾀｺｰﾄﾞﾘｽﾄ].[ｺｰﾄﾞ名称]
FROM
    [M_FDBﾏｽﾀｺｰﾄﾞﾘｽﾄ] WITH (NOLOCK)
    INNER JOIN [M_FDBﾏｽﾀ項目名管理] WITH (NOLOCK)
        ON [M_FDBﾏｽﾀ項目名管理].[ﾏｽﾀ識別CD] = [M_FDBﾏｽﾀｺｰﾄﾞﾘｽﾄ].[ﾏｽﾀ識別CD]
        AND [M_FDBﾏｽﾀ項目名管理].[項目連番] = [M_FDBﾏｽﾀｺｰﾄﾞﾘｽﾄ].[項目連番]
WHERE
    [M_FDBﾏｽﾀ項目名管理].[項目名] = '主原料の遺伝子組み換え区分'
ORDER BY
    [M_FDBﾏｽﾀｺｰﾄﾞﾘｽﾄ].[ｺｰﾄﾞ値]
SQL;
        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        try {
            return $stmt->selectKeyValueData();
        } catch (AspitDatabaseException $e) {
            throw new AspitDatabaseUnexpectedException();
        }
    }
    //endregion

    //region アレルギー物質区分の取得

    /**
     * アレルギー物質区分の取得。
     *
     * @return array アレルギー物質区分リスト
     * @throws AspitDatabaseException DBエラー発生時
     */
    public function selectAllergenKubunList(): array
    {
        //SQL構築
        $sql = <<<SQL
SELECT
    [M_FDBﾏｽﾀｺｰﾄﾞﾘｽﾄ].[ｺｰﾄﾞ値]
    , [M_FDBﾏｽﾀｺｰﾄﾞﾘｽﾄ].[ｺｰﾄﾞ名称]
FROM
    [M_FDBﾏｽﾀｺｰﾄﾞﾘｽﾄ] WITH (NOLOCK)
    INNER JOIN [M_FDBﾏｽﾀ項目名管理] WITH (NOLOCK)
        ON [M_FDBﾏｽﾀ項目名管理].[ﾏｽﾀ識別CD] = [M_FDBﾏｽﾀｺｰﾄﾞﾘｽﾄ].[ﾏｽﾀ識別CD]
        AND [M_FDBﾏｽﾀ項目名管理].[項目連番] = [M_FDBﾏｽﾀｺｰﾄﾞﾘｽﾄ].[項目連番]
WHERE
    [M_FDBﾏｽﾀ項目名管理].[項目名] LIKE 'アレルギー物質：%'
GROUP BY
    [M_FDBﾏｽﾀｺｰﾄﾞﾘｽﾄ].[ｺｰﾄﾞ値]
    , [M_FDBﾏｽﾀｺｰﾄﾞﾘｽﾄ].[ｺｰﾄﾞ名称]
ORDER BY
    CASE [M_FDBﾏｽﾀｺｰﾄﾞﾘｽﾄ].[ｺｰﾄﾞ値]
        WHEN '0' THEN 98
        WHEN '*' THEN 99
        ELSE [M_FDBﾏｽﾀｺｰﾄﾞﾘｽﾄ].[ｺｰﾄﾞ値]
        END
SQL;
        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        try {
            return $stmt->selectKeyValueData();
        } catch (AspitDatabaseException $e) {
            throw new AspitDatabaseUnexpectedException();
        }
    }
    //endregion

    //region アレルギー物質一覧の取得

    /**
     * アレルギー物質一覧の取得処理。
     *
     * @return array アレルギー物質リスト
     * @throws AspitDatabaseException DBエラー発生時
     */
    public function selectAllergenList(): array
    {
        //SQL構築
        $sql = <<<SQL
SELECT
    [ｱﾚﾙｹﾞﾝID]
    , [ｱﾚﾙｹﾞﾝ名称]
FROM
    [M_FDBｱﾚﾙｹﾞﾝ] WITH (NOLOCK)
ORDER BY
    [表示順]
SQL;
        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        try {
            return $stmt->selectKeyValueData();
        } catch (AspitDatabaseException $e) {
            throw new AspitDatabaseUnexpectedException();
        }
    }
    //endregion

    //region 栄養成分一覧の取得

    /**
     * 栄養成分一覧の取得処理。
     *
     * @return array アレルギー物質リスト
     * @throws AspitDatabaseException DBエラー発生時
     */
    public function selectNutritionList(): array
    {
        //SQL構築
        $sql = <<<SQL
SELECT
    [栄養成分ID]
    , [栄養成分名称]
FROM
    [M_FDB栄養成分] WITH (NOLOCK)
WHERE
    [栄養成分ID] NOT IN (41,42)
ORDER BY
    [表示順]
SQL;
        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        try {
            return $stmt->selectKeyValueData();
        } catch (AspitDatabaseException $e) {
            throw new AspitDatabaseUnexpectedException();
        }
    }
    //endregion

    //region M_ﾒｰｶｰ仕入先の取得

    /**
     * [M_ﾒｰｶｰ仕入先]の取得処理。
     *
     * @return array [M_ﾒｰｶｰ仕入先]リスト
     * @throws AspitDatabaseException DBエラー発生時
     */
    public function selectMakerShiiresakiList(): array
    {
        //SQL構築
        $sql = <<<SQL
SELECT
    [M_仕入先].[仕入先CD]
    , [M_仕入先].[仕入先名称]
FROM
    [M_仕入先] WITH (NOLOCK)
    INNER JOIN [M_ﾒｰｶｰ仕入先] WITH (NOLOCK)
        ON [M_仕入先].[仕入先CD] = [M_ﾒｰｶｰ仕入先].[関連仕入先CD]
WHERE
    [ASPITﾒｰｶｰCD] = :workComCode
SQL;
        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindIntValue('workComCode', $this->getAspitSession()->workComCode());
        try {
            if ($this->getAspitSession()->workUserType() === UserType::MAKER) {
                return $stmt->selectKeyValueData();
            } else {
                return [];
            }
        } catch (AspitDatabaseException $e) {
            throw new AspitDatabaseUnexpectedException();
        }
    }
    //endregion

    //region 承認機能使用区分の取得処理

    /**
     * 承認機能使用区分の取得処理。
     *
     * @return string 承認機能使用区分 1: 使用する 0: 使用しない
     * @throws AspitDatabaseException DBエラー発生時
     */
    public function selectIsUseShonin(): string
    {
        //SQL構築
        $sql = <<<SQL
SELECT
    [承認機能利用フラグ]
FROM
    [M_FDB商品情報基本] WITH (NOLOCK)
WHERE
    [利用者区分] = :workUserType
    AND [企業CD] = :kigyoCode
SQL;

        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindIntValue('workUserType', $this->getAspitSession()->workUserType() === UserType::TENPO ? UserType::HONBU : $this->getAspitSession()->workUserType());
        $stmt->bindIntValue('kigyoCode', $this->getAspitSession()->workComCode());

        try {
            //単一項目取得
            return $stmt->selectFirstData();
        } catch (AspitNoRecordException $e) {
            return '0';
        }
    }
    //endregion

    //endregion

    //region ワークテーブルの操作関連のメソッド群
    /**
     * ワークテーブル登録処理。
     *
     * @param string $createDateTime 作成日時
     * @param array  $criteria       検索条件（画面からのリクエストデータ）
     * @param array  $tableList      テーブル一覧
     * @return int INSERT件数
     * @throws AspitDatabaseException DBエラー発生時
     */
    public function insertWorkTable(string $createDateTime, array $criteria, array $tableList): int
    {
        //事前削除
        foreach ($tableList as $name) {
            $this->deleteWorkTable($createDateTime, $name);
        }
        //INSERT実行
        return $this->insertWorkByCriteria($createDateTime, $criteria);
    }

    /**
     * ワークテーブル事前削除
     *
     * @param string $createDateTime 作成日時
     * @param string $tableName      テーブル一覧
     * @throws AspitDatabaseException DBエラー発生時
     */
    private function deleteWorkTable(string $createDateTime, string $tableName)
    {
        //SQL構築
        $sql = <<<SQL
DELETE FROM [WM_FDB商品情報出力条件]
 WHERE [作成日時] = :createDateTime
 AND [AspitID] = :aspitId
SQL;
        $sql = str_replace("WM_FDB商品情報出力条件", $tableName, $sql);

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
        $count = 0;

        //[WM_FDB商品情報出力条件]の登録

        //SQL構築
        $sql = <<<SQL
INSERT INTO [WM_FDB商品情報出力条件]
([AspitID]
,[作成日時]
,[企業CD]
,[業者食材CDFROM]
,[業者食材CDTO]
,[業者食材名称]
,[仕入先CD]
,[大分類CD]
,[企業食材CDFROM]
,[企業食材CDTO]
,[企業食材名称]
,[商品関連付]
,[自社登録商品]
,[取扱終了食材]
,[ﾒｰｶｰﾌﾟﾗｲﾍﾞｰﾄｺｰﾄﾞFROM]
,[ﾒｰｶｰﾌﾟﾗｲﾍﾞｰﾄｺｰﾄﾞTO]
,[共通商品ｺｰﾄﾞFROM]
,[共通商品ｺｰﾄﾞTO]
,[商品名称]
,[商品名称条件]
,[規格]
,[規格条件]
,[ｱﾚﾙｹﾞﾝ情報]
,[ｱﾚﾙｹﾞﾝｺﾝﾀﾐ]
,[原産国ｺｰﾄﾞ]
,[原産国_曖昧]
,[原産国条件]
,[原材料]
,[原材料条件]
,[原材料原産地]
,[原材料原産地条件]
,[主原料の遺伝子組換]
,[必須項目_全て]
,[必須項目_一部]
,[必須項目_取引先]
,[店舗区分]
,[参照対象]
,[取扱食材基準日]
,[商品情報登録元_企業]
,[商品情報登録元_仕入先]
,[商品情報登録元_ﾒｰｶｰ]
,[仕入実績期間区分]
,[仕入実績期間From]
,[仕入実績期間To]
,[最終更新日付From]
,[最終更新日付To]
,[最終確認日付From]
,[最終確認日付To]
,[栄養成分区分]
,[表示用栄養成分]
,[食材名称区分]
,[食材ｺｰﾄﾞ検索区分]
,[ﾒｰｶｰﾌﾟﾗｲﾍﾞｰﾄｺｰﾄﾞ検索区分]
,[共通商品ｺｰﾄﾞ検索区分]
,[企業仕入先公開状態]
)
SELECT
:aspitId AS [AspitID]
,:createDateTime AS [作成日時]
,:kigyoCode AS [企業CD]
,:gyoshaShokuzaiCodeFrom AS [業者食材CDFROM]
,:gyoshaShokuzaiCodeTo AS [業者食材CDTO]
,:gyoshaShokuzaiName AS [業者食材名称]
,:shiiresakiCode AS [仕入先CD]
,:daibunruiCode AS [大分類CD]
,:kigyoShokuzaiCodeFrom AS [企業食材CDFROM]
,:kigyoShokuzaiCodeTo AS [企業食材CDTO]
,:kigyoShokuzaiName AS [企業食材名称]
,:relationShohinKbn AS [商品関連付]
,0 AS [自社登録商品]
,0 AS [取扱終了食材]
,:makerPrivateCodeFrom AS [ﾒｰｶｰﾌﾟﾗｲﾍﾞｰﾄｺｰﾄﾞFROM]
,:makerPrivateCodeTo AS [ﾒｰｶｰﾌﾟﾗｲﾍﾞｰﾄｺｰﾄﾞTO]
,:commonShohinCodeFrom AS [共通商品ｺｰﾄﾞFROM]
,:commonShohinCodeTo AS [共通商品ｺｰﾄﾞTO]
,:shohinName AS [商品名称]
,:conditionShohinName AS [商品名称条件]
,:kikaku AS [規格]
,:conditionKikaku AS [規格条件]
,:allergenInformation AS [ｱﾚﾙｹﾞﾝ情報]
,:allergenContamination AS [ｱﾚﾙｹﾞﾝｺﾝﾀﾐ]
,:gensankokuCode AS [原産国ｺｰﾄﾞ]
,:gensankoku_vague AS [原産国_曖昧]
,:conditionGensankoku AS [原産国条件]
,:genzairyo AS [原材料]
,:conditionGenzairyo AS [原材料条件]
,:gensanchiGenzairyo AS [原材料原産地]
,:conditionGenzairyoGensanchi AS [原材料原産地条件]
,:geneticRecombination AS [主原料の遺伝子組換]
,:RequiredItem_all AS [必須項目_全て]
,:RequiredItem_part AS [必須項目_一部]
,:RequiredItem_torihikisaki AS [必須項目_取引先]
,:tenpoKubun AS [店舗区分]
,:referenceTarget AS [参照対象]
,:handlingDate AS [取扱食材基準日]
,:registeredByKigyo AS [商品情報登録元_企業]
,:registeredByShiiresaki AS [商品情報登録元_仕入先]
,:registeredByMaker AS [商品情報登録元_ﾒｰｶｰ]
,:shiireAchievementsKbn AS [仕入実績期間区分]
,:shiireAchievementsFrom AS [仕入実績期間From]
,:shiireAchievementsTo AS [仕入実績期間To]
,:lastUpdateDateFrom AS [最終更新日付From]
,:lastUpdateDateTo AS [最終更新日付To]
,:lastConfirmDateFrom AS [最終確認日付From]
,:lastConfirmDateTo AS [最終確認日付To]
,:nutritionalContentKbn AS [栄養成分区分]
,:nutritionForLabeling AS [表示用栄養成分]
,:shokuzaiNameKubun AS [食材名称区分]
,:shokuzaiCodeKubun AS [食材ｺｰﾄﾞ検索区分]
,:makerPrivateCodeKubun AS [ﾒｰｶｰﾌﾟﾗｲﾍﾞｰﾄｺｰﾄﾞ検索区分]
,:commonShohinCodeKubun AS [共通商品ｺｰﾄﾞ検索区分]
,:publicationStatus AS [企業仕入先公開状態]
SQL;
        // 仕入実績期間が未指定の場合は登録を行わない
        if ($criteria['dateShiireBaseDateFrom'] === "" && $criteria['dateShiireBaseDateTo'] === "") {
            $sql = str_replace(",[仕入実績期間区分]", "", $sql);
            $sql = str_replace(",:shiireAchievementsKbn AS [仕入実績期間区分]", "", $sql);
        }
        if ($criteria['dateShiireBaseDateFrom'] === "") {
            $sql = str_replace(",[仕入実績期間From]", "", $sql);
            $sql = str_replace(",:shiireAchievementsFrom AS [仕入実績期間From]", "", $sql);
        }
        if ($criteria['dateShiireBaseDateTo'] === "") {
            $sql = str_replace(",[仕入実績期間To]", "", $sql);
            $sql = str_replace(",:shiireAchievementsTo AS [仕入実績期間To]", "", $sql);
        }

        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindStrValue('createDateTime', $createDateTime);
        $stmt->bindStrValue('aspitId', $this->getAspitID());

        //利用者区分
        $workUserType = $this->getAspitSession()->workUserType();
        //企業CD
        $stmt->bindIntValue('kigyoCode', $criteria['kigyo']);

        //業者食材CDFROM・業者食材CDTO
        if ($workUserType === UserType::SHIIRE) {
            switch ($criteria['shokuzaiCodeMethod']) {
                case CodeMethod::VALUE:
                case CodeMethod::FORWARD_MATCH:
                    $stmt->bindStrValue('gyoshaShokuzaiCodeFrom', $criteria['shokuzaiCodeFrom']);
                    $stmt->bindStrValue('gyoshaShokuzaiCodeTo', $criteria['shokuzaiCodeFrom']);
                    break;
                case CodeMethod::RANGE:
                    $stmt->bindStrValue('gyoshaShokuzaiCodeFrom', $criteria['shokuzaiCodeFrom']);
                    $stmt->bindStrValue('gyoshaShokuzaiCodeTo', $criteria['shokuzaiCodeTo']);
                    break;
                default:
                    $stmt->bindStrValue('gyoshaShokuzaiCodeFrom', '');
                    $stmt->bindStrValue('gyoshaShokuzaiCodeTo', '');
            }
        } else {
            $stmt->bindStrValue('gyoshaShokuzaiCodeFrom', '');
            $stmt->bindStrValue('gyoshaShokuzaiCodeTo', '');
        }

        //業者食材名称
        if ($workUserType === UserType::SHIIRE) {
            $stmt->bindStrValue('gyoshaShokuzaiName', $criteria['shokuzaiName']);
        } else {
            $stmt->bindStrValue('gyoshaShokuzaiName', '');
        }

        //仕入先CD
        $stmt->bindIntValue('shiiresakiCode', $criteria['shiiresaki']);
        //大分類CD
        $stmt->bindIntValue('daibunruiCode', $criteria['daibunrui']);
        //企業食材CDFROM・企業食材CDTO
        if ($workUserType === UserType::HONBU || $workUserType === UserType::TENPO) {
            switch ($criteria['shokuzaiCodeMethod']) {
                case CodeMethod::VALUE:
                case CodeMethod::FORWARD_MATCH:
                    $stmt->bindStrValue('kigyoShokuzaiCodeFrom', $criteria['shokuzaiCodeFrom']);
                    $stmt->bindStrValue('kigyoShokuzaiCodeTo', $criteria['shokuzaiCodeFrom']);
                    break;
                case CodeMethod::RANGE:
                    $stmt->bindStrValue('kigyoShokuzaiCodeFrom', $criteria['shokuzaiCodeFrom']);
                    $stmt->bindStrValue('kigyoShokuzaiCodeTo', $criteria['shokuzaiCodeTo']);
                    break;
                case CodeMethod::MULTIPLE:
                    $stmt->bindStrValue('kigyoShokuzaiCodeFrom', '');
                    $stmt->bindStrValue('kigyoShokuzaiCodeTo', '');
                    break;
            }
        } else {
            $stmt->bindStrValue('kigyoShokuzaiCodeFrom', '');
            $stmt->bindStrValue('kigyoShokuzaiCodeTo', '');
        }
        //企業食材名称
        if ($workUserType === UserType::HONBU || $workUserType === UserType::TENPO) {
            $stmt->bindStrValue('kigyoShokuzaiName', $criteria['shokuzaiName']);
        } else {
            $stmt->bindStrValue('kigyoShokuzaiName', '');
        }
        //商品関連付け
        $stmt->bindIntValue('relationShohinKbn', $criteria['relationShohinKbn']);

        //ﾒｰｶｰﾌﾟﾗｲﾍﾞｰﾄｺｰﾄﾞFROM・ﾒｰｶｰﾌﾟﾗｲﾍﾞｰﾄｺｰﾄﾞTO
        switch ($criteria['makerPrivateCodeMethod']) {
            case CodeMethod::VALUE:
            case CodeMethod::FORWARD_MATCH:
                $stmt->bindStrValue('makerPrivateCodeFrom', $criteria['makerPrivateCodeFrom']);
                $stmt->bindStrValue('makerPrivateCodeTo', $criteria['makerPrivateCodeFrom']);
                break;
            case CodeMethod::RANGE:
                $stmt->bindStrValue('makerPrivateCodeFrom', $criteria['makerPrivateCodeFrom']);
                $stmt->bindStrValue('makerPrivateCodeTo', $criteria['makerPrivateCodeTo']);
                break;
            default:
                $stmt->bindStrValue('makerPrivateCodeFrom', '');
                $stmt->bindStrValue('makerPrivateCodeTo', '');
        }

        //共通商品ｺｰﾄﾞFROM・共通商品ｺｰﾄﾞTO
        switch ($criteria['commonShohinCodeMethod']) {
            case CodeMethod::VALUE:
            case CodeMethod::FORWARD_MATCH:
                $stmt->bindStrValue('commonShohinCodeFrom', $criteria['commonShohinCodeFrom']);
                $stmt->bindStrValue('commonShohinCodeTo', $criteria['commonShohinCodeFrom']);
                break;
            case CodeMethod::RANGE:
                $stmt->bindStrValue('commonShohinCodeFrom', $criteria['commonShohinCodeFrom']);
                $stmt->bindStrValue('commonShohinCodeTo', $criteria['commonShohinCodeTo']);
                break;
            default:
                $stmt->bindStrValue('commonShohinCodeFrom', '');
                $stmt->bindStrValue('commonShohinCodeTo', '');
        }

        //商品名称
        $stmt->bindStrValue('shohinName', $criteria['shohinName']);
        //商品名称条件
        $stmt->bindIntValue('conditionShohinName', $criteria['shohinNameCondition']);
        //規格
        $stmt->bindStrValue('kikaku', $criteria['kikaku']);
        //規格条件
        $stmt->bindIntValue('conditionKikaku', $criteria['kikakuCondition']);
        //ｱﾚﾙｹﾞﾝ情報
        $stmt->bindStrValue('allergenInformation', $criteria['allergenSelect']);
        //ｱﾚﾙｹﾞﾝｺﾝﾀﾐ
        $stmt->bindIntValue('allergenContamination', $criteria['allergenIncluded'] === "1" ? 1 : 0);
        //原産国ｺｰﾄﾞ
        $stmt->bindStrValue('gensankokuCode', $criteria['gensankokuSelect']);
        //原産国_曖昧
        $stmt->bindStrValue('gensankoku_vague', $criteria['gensankokuInput']);
        //原産国条件
        $stmt->bindIntValue('conditionGensankoku', $criteria['gensankokuNotIncluded']);
        //原材料
        $stmt->bindStrValue('genzairyo', $criteria['genzairyo']);
        //原材料条件
        $stmt->bindIntValue('conditionGenzairyo', $criteria['genzairyoCondition']);
        //原材料原産地
        $stmt->bindStrValue('gensanchiGenzairyo', $criteria['genzairyoGensanchi']);
        //原材料原産地条件
        $stmt->bindIntValue('conditionGenzairyoGensanchi', $criteria['genzairyoGensanchiCondition']);
        //主原料の遺伝子組換
        $stmt->bindIntValue('geneticRecombination', $criteria['geneticRecombination']);
        //必須項目_全て
        $stmt->bindIntValue('RequiredItem_all', $criteria['requiredItemCondition'] === '1' ? 1 : 0);
        //必須項目_一部
        $stmt->bindIntValue('RequiredItem_part', $criteria['requiredItemCondition'] === '2' ? 1 : 0);
        //必須項目_取引先
        if ($criteria['requiredItemCondition'] !== '0' && $criteria['kigyo-requiredItem'] !== '*') {
            $stmt->bindIntValue('RequiredItem_torihikisaki', 1);
        } else {
            $stmt->bindIntValue('RequiredItem_torihikisaki', 0);
        }
        //店舗区分
        $stmt->bindIntValue('tenpoKubun', $workUserType);
        //参照対象
        $stmt->bindIntValue('referenceTarget', $criteria['referenceTarget']);
        //取扱食材基準日
        $stmt->bindStrValue('handlingDate', $criteria['dateHandlingBaseDate']);

        //商品情報登録元_企業
        //商品情報登録元_仕入先
        //商品情報登録元_ﾒｰｶｰ
        $isKigyoChecked = $criteria['registeredByKigyo'] === '1';
        $isShiiresakiChecked = $criteria['registeredByShiiresaki'] === '1';
        $isMakerChecked = $criteria['registeredByMaker'] === '1';
        if ($isKigyoChecked || $isShiiresakiChecked || $isMakerChecked) {
            $stmt->bindIntValue('registeredByKigyo', $isKigyoChecked ? 1 : 0);
            $stmt->bindIntValue('registeredByShiiresaki', $isShiiresakiChecked ? 1 : 0);
            $stmt->bindIntValue('registeredByMaker', $isMakerChecked ? 1 : 0);
        } else {
            $stmt->bindIntValue('registeredByKigyo', $workUserType !== UserType::SHIIRE ? 1 : 0);
            $stmt->bindIntValue('registeredByShiiresaki', 1);
            $stmt->bindIntValue('registeredByMaker', 1);
        }
        if (!($criteria['dateShiireBaseDateFrom'] === "" && $criteria['dateShiireBaseDateTo'] === "")) {
            //仕入実績期間区分
            $stmt->bindIntValue('shiireAchievementsKbn', $criteria['shiireAchievementsKbn']);
        }
        if ($criteria['dateShiireBaseDateFrom'] !== "") {
            //仕入実績期間From
            $stmt->bindStrValue('shiireAchievementsFrom', $criteria['dateShiireBaseDateFrom']);
        }
        //仕入実績期間To
        if ($criteria['dateShiireBaseDateTo'] !== "") {
            $stmt->bindStrValue('shiireAchievementsTo', $criteria['shiireAchievementsKbn'] === '1' ? $criteria['dateShiireBaseDateTo'] : '');
        }
        //最終更新日付From
        $stmt->bindStrValue('lastUpdateDateFrom', $criteria['lastUpdateDateFrom']);
        //最終更新日付To
        $stmt->bindStrValue('lastUpdateDateTo', $criteria['lastUpdateDateTo']);
        //最終確認日付From
        $stmt->bindStrValue('lastConfirmDateFrom', $criteria['lastConfirmDateFrom']);
        //最終確認日付To
        $stmt->bindStrValue('lastConfirmDateTo', $criteria['lastConfirmDateTo']);
        //栄養成分区分
        $stmt->bindIntValue('nutritionalContentKbn', $criteria['nutritionSelect']);
        //表示用栄養成分
        $stmt->bindIntValue('nutritionForLabeling', $criteria['nutritionIncluded'] === "1" ? 1 : 0);
        //食材名称区分
        $stmt->bindIntValue('shokuzaiNameKubun', $criteria['shokuzaiNameCondition']);
        //食材ｺｰﾄﾞ検索区分
        $stmt->bindIntValue('shokuzaiCodeKubun', $criteria['shokuzaiCodeMethod']);
        //ﾒｰｶｰﾌﾟﾗｲﾍﾞｰﾄｺｰﾄﾞ検索区分
        $stmt->bindIntValue('makerPrivateCodeKubun', $criteria['makerPrivateCodeMethod']);
        //共通商品ｺｰﾄﾞ検索区分
        $stmt->bindIntValue('commonShohinCodeKubun', $criteria['commonShohinCodeMethod']);

        // 企業仕入先公開状態
        if ($workUserType === UserType::MAKER) {
            $stmt->bindIntValue('publicationStatus', $criteria['publicationStatusCondition']);
        } else {
            $stmt->bindIntValue('publicationStatus', 0); // 全て
        }

        //登録処理
        $count += $stmt->executeSql();

        //[WM_FDB商品情報出力条件_食材ｺｰﾄﾞ]の登録
        if ($workUserType !== UserType::MAKER && $criteria['shokuzaiCodeMethod'] === CodeMethod::MULTIPLE &&
            $this->notEmpty($criteria['shokuzaiCodeList'])) {

            $shokuzaiCodeList = explode("\n", str_replace("\r\n", "\n", $criteria['shokuzaiCodeList']));

            //SQL構築
            $sql = "INSERT ";
            $sql .= "INTO [WM_FDB商品情報出力条件_食材ｺｰﾄﾞ]([作成日時],[AspitID],[食材CD]) VALUES ";

            foreach ($shokuzaiCodeList as $key => $code) {
                if ($key !== 0) {
                    $sql .= ",";
                }
                $sql .= "(:createDateTime_" . $key;
                $sql .= ",:aspitId_" . $key;
                $sql .= ",:shokuzaiCode_" . $key . ')';
            }

            //プリペアドステートメント
            $stmt = $this->prepare($sql);
            foreach ($shokuzaiCodeList as $key => $code) {
                $stmt->bindStrValue('createDateTime_' . $key, $createDateTime);
                $stmt->bindStrValue('aspitId_' . $key, $this->getAspitID());
                $stmt->bindStrValue('shokuzaiCode_' . $key, $code);
            }

            //登録処理
            $count += $stmt->executeSql();
        }

        //[WM_FDB商品情報出力条件_業態]の登録
        if ($workUserType === UserType::HONBU && !in_array('0', $criteria['gyotai'])) {
            //SQL構築
            $sql = "INSERT ";
            $sql .= "INTO [WM_FDB商品情報出力条件_業態]([作成日時],[AspitID],[業態CD]) VALUES ";

            foreach ($criteria['gyotai'] as $key => $code) {
                if ($key !== 0) {
                    $sql .= ",";
                }
                $sql .= "(:createDateTime_" . $key;
                $sql .= ",:aspitId_" . $key;
                $sql .= ",:gyotaiCode_" . $key . ')';
            }

            //プリペアドステートメント
            $stmt = $this->prepare($sql);
            foreach ($criteria['gyotai'] as $key => $code) {
                $stmt->bindStrValue('createDateTime_' . $key, $createDateTime);
                $stmt->bindStrValue('aspitId_' . $key, $this->getAspitID());
                $stmt->bindIntValue('gyotaiCode_' . $key, $code);
            }

            //登録処理
            $count += $stmt->executeSql();
        }

        //[WM_FDB商品情報出力条件_地区]の登録
        if ($workUserType === UserType::HONBU && !in_array('0', $criteria['chiku'])) {
            //SQL構築
            $sql = "INSERT ";
            $sql .= "INTO [WM_FDB商品情報出力条件_地区]([作成日時],[AspitID],[地区CD]) VALUES ";

            foreach ($criteria['chiku'] as $key => $code) {
                if ($key !== 0) {
                    $sql .= ",";
                }
                $sql .= "(:createDateTime_" . $key;
                $sql .= ",:aspitId_" . $key;
                $sql .= ",:chikuCode_" . $key . ')';
            }

            //プリペアドステートメント
            $stmt = $this->prepare($sql);
            foreach ($criteria['chiku'] as $key => $code) {
                $stmt->bindStrValue('createDateTime_' . $key, $createDateTime);
                $stmt->bindStrValue('aspitId_' . $key, $this->getAspitID());
                $stmt->bindIntValue('chikuCode_' . $key, $code);
            }

            //登録処理
            $count += $stmt->executeSql();
        }

        //[WM_FDB商品情報出力条件_店舗]の登録
        if (($workUserType === UserType::HONBU && !in_array('0', $criteria['tenpo'])) ||
            ($workUserType === UserType::TENPO && $criteria['dateShiireBaseDateFrom'] !== "")) {
            if ($workUserType === UserType::HONBU) {
                $tenpoList = $criteria['tenpo'];
            } else {
                //店舗ログオン時はセッション情報を固定で登録
                $tenpoList = [
                    0 => $this->getAspitSession()->workBrcCode()
                ];
            }
            //SQL構築
            $sql = "INSERT ";
            $sql .= "INTO [WM_FDB商品情報出力条件_店舗]([作成日時],[AspitID],[店舗CD]) VALUES ";

            foreach ($tenpoList as $key => $code) {
                if ($key !== 0) {
                    $sql .= ",";
                }
                $sql .= "(:createDateTime_" . $key;
                $sql .= ",:aspitId_" . $key;
                $sql .= ",:tenpoCode_" . $key . ')';
            }

            //プリペアドステートメント
            $stmt = $this->prepare($sql);
            foreach ($tenpoList as $key => $code) {
                $stmt->bindStrValue('createDateTime_' . $key, $createDateTime);
                $stmt->bindStrValue('aspitId_' . $key, $this->getAspitID());
                $stmt->bindIntValue('tenpoCode_' . $key, $code);
            }

            //登録処理
            $count += $stmt->executeSql();
        }

        //[WM_FDB商品情報出力条件_部門]の登録
        if (($workUserType === UserType::HONBU || $workUserType === UserType::TENPO) &&
            !in_array('0', $criteria['bumon'])) {
            //SQL構築
            $sql = "INSERT ";
            $sql .= "INTO [WM_FDB商品情報出力条件_部門]([作成日時],[AspitID],[部門CD],[部門名称]) VALUES ";

            foreach ($criteria['bumon'] as $key => $code) {
                if ($key !== 0) {
                    $sql .= ",";
                }
                $sql .= "(:createDateTime_" . $key;
                $sql .= ",:aspitId_" . $key;
                $sql .= ",:bumonCode_" . $key;
                $sql .= ",:bumonName_" . $key . ')';
            }

            //プリペアドステートメント
            $stmt = $this->prepare($sql);
            foreach ($criteria['bumon'] as $key => $content) {
                $name = mb_substr($content, 4);
                $code = (int)str_replace($name, "", $content);
                $stmt->bindStrValue('createDateTime_' . $key, $createDateTime);
                $stmt->bindStrValue('aspitId_' . $key, $this->getAspitID());
                $stmt->bindIntValue('bumonCode_' . $key, $code);
                $stmt->bindStrValue('bumonName_' . $key, $name);
            }

            //登録処理
            $count += $stmt->executeSql();
        }

        //[WM_FDB商品情報出力条件_ﾒｰｶｰﾌﾟﾗｲﾍﾞｰﾄｺｰﾄﾞ]の登録
        if ($criteria['makerPrivateCodeMethod'] === CodeMethod::MULTIPLE &&
            $this->notEmpty($criteria['makerPrivateCodeList'])) {

            $makerPrivateCodeList = explode("\n", str_replace("\r\n", "\n", $criteria['makerPrivateCodeList']));

            //SQL構築
            $sql = "INSERT ";
            $sql .= "INTO [WM_FDB商品情報出力条件_ﾒｰｶｰﾌﾟﾗｲﾍﾞｰﾄｺｰﾄﾞ]([作成日時],[AspitID],[ﾒｰｶｰﾌﾟﾗｲﾍﾞｰﾄCD]) VALUES ";

            foreach ($makerPrivateCodeList as $key => $code) {
                if ($key !== 0) {
                    $sql .= ",";
                }
                $sql .= "(:createDateTime_" . $key;
                $sql .= ",:aspitId_" . $key;
                $sql .= ",:makerPrivateCode_" . $key . ')';
            }

            //プリペアドステートメント
            $stmt = $this->prepare($sql);
            foreach ($makerPrivateCodeList as $key => $code) {
                $stmt->bindStrValue('createDateTime_' . $key, $createDateTime);
                $stmt->bindStrValue('aspitId_' . $key, $this->getAspitID());
                $stmt->bindStrValue('makerPrivateCode_' . $key, $code);
            }

            //登録処理
            $count += $stmt->executeSql();
        }

        //[WM_FDB商品情報出力条件_共通商品ｺｰﾄﾞ]の登録
        if ($criteria['commonShohinCodeMethod'] === CodeMethod::MULTIPLE &&
            $this->notEmpty($criteria['commonShohinCodeList'])) {

            $commonShohinCodeList = explode("\n", str_replace("\r\n", "\n", $criteria['commonShohinCodeList']));

            //SQL構築
            $sql = "INSERT ";
            $sql .= "INTO [WM_FDB商品情報出力条件_共通商品ｺｰﾄﾞ]([作成日時],[AspitID],[共通商品CD]) VALUES ";

            foreach ($commonShohinCodeList as $key => $code) {
                if ($key !== 0) {
                    $sql .= ",";
                }
                $sql .= "(:createDateTime_" . $key;
                $sql .= ",:aspitId_" . $key;
                $sql .= ",:commonShohinCode_" . $key . ')';
            }

            //プリペアドステートメント
            $stmt = $this->prepare($sql);
            foreach ($commonShohinCodeList as $key => $code) {
                $stmt->bindStrValue('createDateTime_' . $key, $createDateTime);
                $stmt->bindStrValue('aspitId_' . $key, $this->getAspitID());
                $stmt->bindStrValue('commonShohinCode_' . $key, $code);
            }

            //登録処理
            $count += $stmt->executeSql();
        }

        if ($this->getAspitSession()->workUserType() !== UserType::MAKER && $criteria['makerName']) {
            //SQL構築
            $sql = "INSERT ";
            $sql .= "INTO [WM_FDB商品情報出力条件_ﾒｰｶｰ]([作成日時],[AspitID],[ﾒｰｶｰ名]) VALUES ";

            foreach ($criteria['makerName'] as $key => $code) {
                if ($key !== 0) {
                    $sql .= ",";
                }
                $sql .= "(:createDateTime_" . $key;
                $sql .= ",:aspitId_" . $key;
                $sql .= ",:makerName_" . $key . ')';
            }

            //プリペアドステートメント
            $stmt = $this->prepare($sql);
            foreach ($criteria['makerName'] as $key => $name) {
                $stmt->bindStrValue('createDateTime_' . $key, $createDateTime);
                $stmt->bindStrValue('aspitId_' . $key, $this->getAspitID());
                $stmt->bindStrValue('makerName_' . $key, $name);
            }

            //登録処理
            $count += $stmt->executeSql();
        }

        if ($criteria['jicfsCode']) {
            //SQL構築
            $sql = "INSERT ";
            $sql .= "INTO [WM_FDB商品情報出力条件_JICFS]([作成日時],[AspitID]";
            $sql .= ",[JICFS大分類CD],[JICFS中分類CD],[JICFS小分類CD],[JICFS細分類CD]) VALUES ";
            foreach ($criteria['jicfsCode'] as $key => $code) {
                if ($key !== 0) {
                    $sql .= ",";
                }
                $sql .= "(:createDateTime_" . $key;
                $sql .= ",:aspitId_" . $key;
                $sql .= ",:daiBunrui_" . $key;
                $sql .= ",:chuBunrui_" . $key;
                $sql .= ",:shoBunrui_" . $key;
                $sql .= ",:saiBunrui_" . $key . ')';
            }
            //プリペアドステートメント
            $stmt = $this->prepare($sql);
            foreach ($criteria['jicfsCode'] as $key => $JICFSCode) {
                $stmt->bindStrValue('createDateTime_' . $key, $createDateTime);
                $stmt->bindStrValue('aspitId_' . $key, $this->getAspitID());
                $JICFSCode = str_pad($JICFSCode, 6, '0', STR_PAD_RIGHT);
                $JICFSCode = mb_substr($JICFSCode, 0, 6);
                $stmt->bindStrValue('daiBunrui_' . $key, mb_substr($JICFSCode, 0, 1));
                $stmt->bindStrValue('chuBunrui_' . $key, mb_substr($JICFSCode, 1, 1));
                $stmt->bindStrValue('shoBunrui_' . $key, mb_substr($JICFSCode, 2, 2));
                $stmt->bindStrValue('saiBunrui_' . $key, mb_substr($JICFSCode, 4, 2));
            }
            //登録処理
            $count += $stmt->executeSql();
        }

        //[WM_FDB商品情報出力条件_ｱﾚﾙｹﾞﾝ]の登録
        if ($criteria['hidAllergenChecked'] === "1") {
            //SQL構築
            $sql = "INSERT ";
            $sql .= "INTO [WM_FDB商品情報出力条件_ｱﾚﾙｹﾞﾝ]([作成日時],[AspitID],[ｱﾚﾙｹﾞﾝ名]) VALUES ";

            foreach ($criteria['allergenName'] as $key => $code) {
                if ($key !== 0) {
                    $sql .= ",";
                }
                $sql .= "(:createDateTime_" . $key;
                $sql .= ",:aspitId_" . $key;
                $sql .= ",:allergenName_" . $key . ')';
            }

            //プリペアドステートメント
            $stmt = $this->prepare($sql);
            foreach ($criteria['allergenName'] as $key => $code) {
                $stmt->bindStrValue('createDateTime_' . $key, $createDateTime);
                $stmt->bindStrValue('aspitId_' . $key, $this->getAspitID());
                $stmt->bindStrValue('allergenName_' . $key, $code);
            }

            //登録処理
            $count += $stmt->executeSql();
        }

        //[WM_FDB商品情報出力条件_栄養成分]の登録
        if ($criteria['hidNutritionChecked'] === "1") {

            //SQL構築
            $sql = "INSERT ";
            $sql .= "INTO [WM_FDB商品情報出力条件_栄養成分]([作成日時],[AspitID],[栄養成分ID]) VALUES ";

            foreach ($criteria['nutritionId'] as $key => $code) {
                if ($key !== 0) {
                    $sql .= ",";
                }
                $sql .= "(:createDateTime_" . $key;
                $sql .= ",:aspitId_" . $key;
                $sql .= ",:nutritionId_" . $key . ')';
            }

            //プリペアドステートメント
            $stmt = $this->prepare($sql);
            foreach ($criteria['nutritionId'] as $key => $code) {
                $stmt->bindStrValue('createDateTime_' . $key, $createDateTime);
                $stmt->bindStrValue('aspitId_' . $key, $this->getAspitID());
                $stmt->bindIntValue('nutritionId_' . $key, $code);
            }

            //登録処理
            $count += $stmt->executeSql();
        }

        //[WM_FDB商品情報条件設定_項目設定_DL用]の登録
        if ($criteria['requiredItemCondition'] !== '0') {
            // 必須項目一覧の取得
            $requiredItemList = $this->selectRequiredItemList($criteria['kigyo-requiredItem']);

            if ($requiredItemList) {
                //SQL構築
                $sql = <<< SQL
INSERT
INTO [WM_FDB商品情報条件設定_項目設定_DL用] (
    [AspitID]
    , [作成日時]
    , [取引先CD]
    , [取引先区分]
    , [ﾏｽﾀ識別CD]
    , [項目連番]
    , [項目名]
)
VALUES ('', '', 0, 0, 0, 0, '')
SQL;
                $parameterInfoList = new ParameterInfoList();
                $sqlPart = '';

                if ($criteria['kigyo-requiredItem'] === '*') {
                    // 自社の場合は自社の利用者区分をセット
                    $userType = $workUserType === UserType::TENPO ? UserType::HONBU : $workUserType;
                } else {
                    if ($workUserType === UserType::SHIIRE) {
                        // 仕入先
                        $userType = UserType::HONBU;
                    } else {
                        // メーカー
                        $userType = UserType::SHIIRE;
                    }
                }

                $targetKigyoCode = $criteria['kigyo-requiredItem'] === '*' ?
                    $this->getAspitSession()->workComCode() : $criteria['kigyo-requiredItem'];

                foreach ($requiredItemList as $key => $data) {
                    if ($key !== 0) {
                        $sqlPart .= ',';
                    }
                    $sqlPart .= ' (:aspitId_' . $key;
                    $parameterInfoList->addStrValue('aspitId_' . $key, $this->getAspitID());
                    $sqlPart .= ',:createDateTime_' . $key;
                    $parameterInfoList->addStrValue('createDateTime_' . $key, $createDateTime);
                    $sqlPart .= ',:targetKigyoCode_' . $key;
                    $parameterInfoList->addIntValue('targetKigyoCode_' . $key, $targetKigyoCode);
                    $sqlPart .= ',:UserType_' . $key;
                    $parameterInfoList->addIntValue('UserType_' . $key, $userType);
                    $sqlPart .= ',:masterCode_' . $key;
                    $parameterInfoList->addIntValue('masterCode_' . $key, $data['ﾏｽﾀ識別CD']);
                    $sqlPart .= ',:masterNumber_' . $key;
                    $parameterInfoList->addIntValue('masterNumber_' . $key, $data['項目連番']);
                    $sqlPart .= ',:itemName_' . $key . ' )';
                    $parameterInfoList->addStrValue('itemName_' . $key, $data['項目名']);
                }
                $sql = str_replace("('', '', 0, 0, 0, 0, '')", $sqlPart, $sql);

                //プリペアドステートメント
                $stmt = $this->prepare($sql);
                $stmt->bindParameterInfoList($parameterInfoList);
                //登録処理
                $count += $stmt->executeSql();
            }
        }

        return $count;
    }

    /**
     * 必須項目一覧の取得処理
     *
     * @param string $targetKigyoCode 検索条件.必須項目絞込用の企業CD(仕入先ログオン時) or 仕入先CD(メーカーログオン時)
     * @return array 必須項目リスト
     * @throws AspitDatabaseException DBエラー発生時
     */
    private function selectRequiredItemList(string $targetKigyoCode): array
    {
        $aspitSession = $this->getAspitSession();

        //SQL構築
        $sql = <<<SQL
SELECT DISTINCT
    [M_FDBﾏｽﾀ項目名管理].[登録ﾃｰﾌﾞﾙ名] + '.[' + [M_FDBﾏｽﾀ項目名管理].[項目名] + ']' AS [登録ﾃｰﾌﾞﾙ+項目名]
    , [M_FDBﾏｽﾀ項目名管理].[ﾏｽﾀ識別CD]
    , [M_FDBﾏｽﾀ項目名管理].[項目連番]
    , [M_FDBﾏｽﾀ項目名管理].[型区分]
    , ISNULL([M_FDBﾏｽﾀ項目名管理].[未入力値], ' ') AS [未入力値]
    , [M_FDBﾏｽﾀ項目名管理].[項目名]
FROM
    [M_FDB商品情報条件設定_必須項目] WITH (NOLOCK)
    INNER JOIN [M_FDBﾏｽﾀ項目名管理] WITH (NOLOCK)
        ON [M_FDB商品情報条件設定_必須項目].[ﾏｽﾀ識別CD] = [M_FDBﾏｽﾀ項目名管理].[ﾏｽﾀ識別CD]
        AND [M_FDB商品情報条件設定_必須項目].[項目連番] = [M_FDBﾏｽﾀ項目名管理].[項目連番]
WHERE
    [M_FDB商品情報条件設定_必須項目].[企業区分] = :comType
    AND [M_FDB商品情報条件設定_必須項目].[企業CD] = :comCode
SQL;

        switch ($aspitSession->workUserType()) {
            case UserType::SHIIRE:
                $comType = UserType::HONBU;
                break;
            case UserType::MAKER:
                $comType = UserType::SHIIRE;
                break;
            default:
                $comType = '0';
        }

        switch ($targetKigyoCode) {
            case '*':
                // 「自社」の場合
                $comType = $aspitSession->workUserType() === UserType::TENPO ? UserType::HONBU : $aspitSession->workUserType();
                $comCode = $aspitSession->workComCode();
                break;
            case '0':
                // 仕入先ログオン時「全ての企業」or メーカーログオン時「全ての仕入先」を選択している場合
                $subQuery = ' AND [M_FDB商品情報条件設定_必須項目].[企業CD] IN (';
                if ($comType === UserType::HONBU) {
                    $subQuery .= <<< PARTS
SELECT
    [M_企業].[企業CD]
FROM
    [M_企業選択] WITH (NOLOCK)
    LEFT JOIN [M_企業] WITH (NOLOCK)
        ON [M_企業選択].[企業CD] = [M_企業].[企業CD]
    LEFT JOIN [M_企業修正] WITH (NOLOCK)
        ON [M_企業].[企業CD] = [M_企業修正].[企業CD]
WHERE
    [M_企業選択].[仕入先CD] = :comCode
    AND [M_企業修正].[食の安心情報ｻｰﾋﾞｽ使用区分] = 1
PARTS;
                } else {
                    // メーカーログオン時に「全ての仕入先」を選択している場合
                    $subQuery .= <<< PARTS
SELECT
    [関連仕入先CD]
FROM
    [M_ﾒｰｶｰ仕入先] WITH (NOLOCK)
WHERE
    [ASPITﾒｰｶｰCD] = :comCode
PARTS;
                }
                $subQuery .= ')';
                $sql = str_replace('AND [M_FDB商品情報条件設定_必須項目].[企業CD] = :comCode', $subQuery, $sql);
                $comCode = $aspitSession->workComCode();
                break;
            default:
                // 特定の企業or仕入先を選択している場合
                $comCode = $targetKigyoCode;
        }

        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindIntValue('comType', $comType);
        $stmt->bindIntValue('comCode', $comCode);

        try {
            return $stmt->selectArrayData();
        } catch (AspitDatabaseException $e) {
            throw new AspitDatabaseUnexpectedException();
        }
    }

    /**
     * [L_商品情報検索実行ﾛｸﾞF]の更新処理
     *
     * @param string $createDateTime 作成日時
     * @return string 処理ID
     * @throws AspitDatabaseException DBエラー発生時
     */
    public function insertSearchLog(string $createDateTime): string
    {
        //SQL構築
        $sql = <<<SQL
INSERT INTO [L_商品情報検索実行ﾛｸﾞF] (
    [AspitID]
  , [作成日時]
  , [処理ｽﾃｰﾀｽ]
  , [利用者区分]
  , [企業CD]
  , [店舗CD]
  , [ﾕｰｻﾞID]
)
VALUES (
  :aspitId
, :createDateTime
, 0
, :workUserType
, :kigyoCode
, :tenpoCode
, :logonUserId
)
SQL;
        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindStrValue('aspitId', $this->getAspitSession()->aspitId());
        $stmt->bindStrValue('createDateTime', $createDateTime);
        $stmt->bindStrValue('workUserType', $this->getAspitSession()->workUserType());
        $stmt->bindIntValue('kigyoCode', $this->getAspitSession()->workComCode());
        $stmt->bindIntValue('tenpoCode', $this->getAspitSession()->workBrcCode());
        $stmt->bindStrValue('logonUserId', $this->getAspitSession()->logonUserId());
        //INSERT実行
        $stmt->executeSql();

        //挿入された最後のID値を返す(@@IDENTIFY)
        return $this->conn->lastInsertId();
    }

    /**
     * ワークテーブルの行番号更新処理。
     *
     * @param string $createDateTime [WM_FDB商品情報].[作成日時]
     * @throws AspitDatabaseException DBエラー発生時
     */
    public function updateWorkRowNumber(string $createDateTime)
    {
        //SQL構築
        $sql = <<<SQL
UPDATE [WM_FDB商品情報]
SET
    [行番号] = TMP.行番号
FROM
    (
        SELECT
              [作成日時]
            , [AspitID]
            , [業者CD]
            , [商品情報業者CD]
            , [業者食材CD]
            , [業者食材名称]
            , [メーカーコード]
            , [メーカープライベートコード]
            , [共通商品コード]
            , ROW_NUMBER() OVER (
                ORDER BY
                    CASE [企業登録ﾌﾗｸﾞ]
                        WHEN '1' THEN 1
                        WHEN '3' THEN 2
                        ELSE CASE
                            WHEN [企業登録ﾌﾗｸﾞ] = '0'
                            AND [FDBFLG] = '0'
                                THEN 3
                            ELSE CASE
                                WHEN [企業登録ﾌﾗｸﾞ] = '2'
                                AND [FDBFLG] = '1'
                                    THEN 4
                                ELSE 5
                                END
                            END
                        END
                    ,[業者CD]
                    ,[業者食材CD]
                    ,[商品情報業者CD]
                    ,[メーカーコード]
                    ,[メーカープライベートコード]
                    ,[共通商品コード]
            ) AS 行番号
        FROM
            [WM_FDB商品情報]
        WHERE
            [WM_FDB商品情報].[作成日時] = :createDateTime
            AND [WM_FDB商品情報].[AspitID] = :aspitId
    ) AS TMP
WHERE
    TMP.[作成日時] = [WM_FDB商品情報].[作成日時]
    AND TMP.[AspitID] = [WM_FDB商品情報].[AspitID]
    AND TMP.[業者CD] = [WM_FDB商品情報].[業者CD]
    AND TMP.[業者食材CD] = [WM_FDB商品情報].[業者食材CD]
    AND TMP.[業者食材名称] = [WM_FDB商品情報].[業者食材名称]
    AND TMP.[商品情報業者CD] = [WM_FDB商品情報].[商品情報業者CD]
    AND TMP.[メーカーコード] = [WM_FDB商品情報].[メーカーコード]
    AND TMP.[メーカープライベートコード] = [WM_FDB商品情報].[メーカープライベートコード]
    AND TMP.[共通商品コード] = [WM_FDB商品情報].[共通商品コード]
SQL;

        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindStrValue('createDateTime', $createDateTime);
        $stmt->bindStrValue('aspitId', $this->getAspitID());
        //更新処理
        $stmt->executeSql();
    }

    /**
     * ワークテーブルの最新確認日付更新ﾌﾗｸﾞ更新処理。
     *
     * @param string $createDateTime [WM_FDB商品情報].[作成日時]
     * @param array  $requestData    明細データ
     * @throws AspitDatabaseException DBエラー発生時
     */
    public function updateWorkConfirmDate(string $createDateTime, array $requestData)
    {
        //SQL構築
        $sql = <<<SQL
UPDATE [WM_FDB商品情報]
SET
    [最新確認日付更新ﾌﾗｸﾞ] = TMP.[最新確認日付更新ﾌﾗｸﾞ]
FROM
    (
        SELECT
              [作成日時]
            , [AspitID]
            , [行番号]
            , [最新確認日付更新ﾌﾗｸﾞ]
        FROM
            [WM_FDB商品情報]
        WHERE
            [WM_FDB商品情報].[作成日時] = :createDateTime
            AND [WM_FDB商品情報].[AspitID] = :aspitId
            AND [行番号] BETWEEN :rowNumberFrom AND :rowNumberTo
    ) AS TMP
WHERE
    TMP.[作成日時] = [WM_FDB商品情報].[作成日時]
    AND TMP.[AspitID] = [WM_FDB商品情報].[AspitID]
    AND TMP.[行番号] = [WM_FDB商品情報].[行番号]
SQL;

        $parameterInfoList = new ParameterInfoList();
        $rowNumberList = $requestData['checkConfirm'];
        if (isset($rowNumberList)) {
            $parameterList = [];
            for ($idx = 0; $idx < count($rowNumberList); $idx++) {
                $parameter = 'ConfirmCode_' . str_pad((string)$idx, 3, '0', STR_PAD_LEFT);
                $parameterList[] = ':' . $parameter;
                $parameterInfoList->addIntValue($parameter, $rowNumberList[$idx]);
            }
            $replace = ', CASE WHEN [行番号] IN (' . implode(',', $parameterList) . ') THEN 1 ELSE 0 END AS [最新確認日付更新ﾌﾗｸﾞ]';
            $sql = str_replace(', [最新確認日付更新ﾌﾗｸﾞ]', $replace, $sql);
        }

        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $parameterInfoList->addStrValue('createDateTime', $createDateTime);
        $parameterInfoList->addStrValue('aspitId', $this->getAspitID());
        $parameterInfoList->addIntValue('rowNumberFrom', $requestData['rowNumberFrom']);
        $parameterInfoList->addIntValue('rowNumberTo', $requestData['rowNumberTo']);
        $stmt->bindParameterInfoList($parameterInfoList);
        //更新処理
        $stmt->executeSql();
    }

    /**
     * 表示明細以外にチェック済みの行が無いかを確認する。
     *
     * @param string     $createDateTime [WM_FDB商品情報].[作成日時]
     * @param PagingItem $pagingData     行番号の範囲取得用
     * @return boolean バッチのステータス
     * @throws AspitDatabaseException DBエラー発生時
     */
    public function selectExistCheckedRecord(string $createDateTime, PagingItem $pagingData): bool
    {
        //SQL構築
        $sql = <<<SQL
SELECT
    *
FROM
    [WM_FDB商品情報] WITH (NOLOCK)
WHERE
    [作成日時] = :createDateTime
    AND [AspitID] = :aspitId
    AND [行番号] NOT BETWEEN :rowNumberFrom AND :rowNumberTo
    AND [最新確認日付更新ﾌﾗｸﾞ] = 1
SQL;
        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindStrValue('createDateTime', $createDateTime);
        $stmt->bindStrValue('aspitId', $this->getAspitID());
        $stmt->bindIntValue('rowNumberFrom', $pagingData->rowNumberFrom());
        $stmt->bindIntValue('rowNumberTo', $pagingData->rowNumberTo());

        try {
            return $stmt->selectExistData();
        } catch (AspitDatabaseException $e) {
            throw new AspitDatabaseUnexpectedException();
        }
    }
    //endregion

    //region 検索実行時のバッチのステータスの確認

    /**
     * 検索実行時のバッチのステータスを確認する。
     *
     * @return string バッチのステータス
     * @throws AspitDatabaseException DBエラー発生時
     */
    public function selectSearchStatus($createDateTime): string
    {
        //SQL構築
        $sql = <<<SQL
SELECT
    [処理ｽﾃｰﾀｽ]
FROM
    [L_商品情報検索実行ﾛｸﾞF] WITH (NOLOCK)
WHERE
    [作成日時] = :createDateTime
    AND [AspitID] = :aspitId
SQL;
        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindStrValue('createDateTime', $createDateTime);
        $stmt->bindStrValue('aspitId', $this->getAspitID());

        try {
            return $stmt->selectFirstData();
        } catch (AspitNoRecordException $e) {
            throw new AspitDatabaseUnexpectedException();
        }
    }
    //endregion

    /**
     * [L_商品情報検索実行ﾛｸﾞF].[処理ｽﾃｰﾀｽ]が100未満だった場合に、999(異常終了)に更新する処理。
     *
     * 検索実行用のバッチ起動処理で起動エラーが発生した際に、処理中のレコードを異常終了にするために使用する。
     * この処理自体がエラー時用処理の為、この処理内でDBエラーが発生しても例外をthrowしない。
     *
     * @param string $createDateTime [L_商品情報検索実行ﾛｸﾞF].[作成日時]
     * @return int 更新行数
     */
    public function updateSearchLogStatus_ProcessingToFailed(string $createDateTime): int
    {
        try {
            //SQL構築
            $sql = <<<SQL
UPDATE [L_商品情報検索実行ﾛｸﾞF] SET
 [処理ｽﾃｰﾀｽ] = 999
 WHERE [AspitID] = :aspitId
   AND [作成日時] = :createDateTime
   AND [処理ｽﾃｰﾀｽ] < 100
SQL;
            //プリペアドステートメント
            $stmt = $this->prepare($sql);
            $stmt->bindStrValue('aspitId', $this->getAspitSession()->aspitId());
            $stmt->bindStrValue('createDateTime', $createDateTime);
            //DELETE実行
            return $stmt->executeSql();
        } catch (AspitDatabaseException $ignore) {
            return 0;
        }
    }

    //endregion

    /**
     * 最新確認日付更新処理。
     *
     * @param string $createDateTime [作成日時]
     * @throws AspitDatabaseException DBエラー発生時
     */
    public function updateLastUpdateDate(string $createDateTime): int
    {
        //SQL構築
        $sql = <<<SQL
UPDATE [M_FDB商品情報_商品基本他_企業]
SET
    [最新確認日付] = CONVERT(VARCHAR, GETDATE(), 111)
    ,[確認ﾕｰｻﾞID] = :logonUserId
FROM [M_FDB商品情報_商品基本他_企業]
INNER JOIN
    (
        SELECT
            :kigyoCode AS [企業CD]
            , [メーカーコード]
            , [メーカープライベートコード]
            , [共通商品コード]
        FROM
            [WM_FDB商品情報] WITH (NOLOCK)
        WHERE
            [作成日時] = :createDateTime
            AND [AspitID] = :aspitId
            AND [最新確認日付更新ﾌﾗｸﾞ] = 1
    ) AS TMP
    ON TMP.[企業CD] = [M_FDB商品情報_商品基本他_企業].[企業CD]
    AND TMP.[メーカーコード] = [M_FDB商品情報_商品基本他_企業].[メーカーコード]
    AND TMP.[メーカープライベートコード] = [M_FDB商品情報_商品基本他_企業].[メーカープライベートコード]
    AND TMP.[共通商品コード] = [M_FDB商品情報_商品基本他_企業].[共通商品コード]
SQL;

        switch ($this->getAspitSession()->workUserType()) {
            case UserType::HONBU:
            case UserType::TENPO:
                break;
            case UserType::SHIIRE:
                $sql = str_replace('[M_FDB商品情報_商品基本他_企業]', '[M_FDB商品情報_商品基本他]', $sql);
                $sql = str_replace('[企業CD]', '[業者CD]', $sql);
                //ログイン仕入先ユーザがメーカーユーザと関連付けされている場合(なりすまし)を考慮
                $sql = str_replace(':kigyoCode', 'CASE WHEN [WM_FDB商品情報].[商品情報業者CD] = 0 THEN 0 ELSE :kigyoCode END', $sql);
                break;
            default: //メーカー
                $sql = str_replace('[M_FDB商品情報_商品基本他_企業]', '[M_FDB商品情報_商品基本他]', $sql);
                $sql = str_replace('[企業CD]', '[業者CD]', $sql);
        }

        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindIntValue('kigyoCode', $this->getAspitSession()->workUserType() === UserType::MAKER ? 0 : $this->getAspitSession()->workComCode());
        $stmt->bindStrValue('logonUserId', $this->getAspitSession()->logonUserId());
        $stmt->bindStrValue('createDateTime', $createDateTime);
        $stmt->bindStrValue('aspitId', $this->getAspitID());
        //更新処理
        return $stmt->executeSql();
    }

    /**
     * [WM_FDB商品情報]レコード取得処理（ページネーションあり）。
     *
     *
     * @param string     $createDateTime [WM_FDB商品情報].[作成日時]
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
 FROM [WM_FDB商品情報] WITH(NOLOCK)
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
    [WM_FDB商品情報].[業者CD]
    , [商品情報業者CD]
    , [WM_FDB商品情報].[メーカーコード]
    , [WM_FDB商品情報].[メーカープライベートコード]
    , [WM_FDB商品情報].[共通商品コード]
    , [商品名]
    , [業者食材CD]
    , [業者食材名称]
    , [メーカー名]
    , [画像ﾌｧｲﾙﾌﾗｸﾞ]
    , [企業登録ﾌﾗｸﾞ]
    , [FDBFLG]
    , [品質非公開ﾌﾗｸﾞ]
    , [価格非公開ﾌﾗｸﾞ]
    , [最新確認日付更新ﾌﾗｸﾞ]
    , 0 AS [関連ﾒｰｶｰ商品ﾌﾗｸﾞ]
    , 10 AS [承認ステータス]
    , [非公開予定日]
    , [未確認商品非公開フラグ]
    , [行番号]
FROM
    [WM_FDB商品情報] WITH (NOLOCK)
WHERE [作成日時] = :createDateTime
  AND [AspitID] = :aspitId
  AND [行番号] BETWEEN :rowNumberFrom AND :rowNumberTo
ORDER BY [行番号]
SQL;

        if ($this->getAspitSession()->workUserType() === UserType::SHIIRE) {
            // 仕入先ログインの場合はログインユーザに関連付けられたメーカーの商品は更新モードとなる
            $replace = <<< PARTS
CASE
    WHEN EXISTS (
        SELECT
            *
        FROM
            [M_ﾒｰｶｰ] WITH (NOLOCK)
            LEFT JOIN [M_ﾕｰｻﾞ関連付け] WITH (NOLOCK)
                ON [M_ﾕｰｻﾞ関連付け].[関連企業CD] = [M_ﾒｰｶｰ].[ASPITﾒｰｶｰCD]
        WHERE
            [M_ﾒｰｶｰ].[ﾒｰｶｰCD] = [WM_FDB商品情報].[メーカーコード]
            AND [M_ﾕｰｻﾞ関連付け].[企業CD] = :workComCode
            AND [M_ﾕｰｻﾞ関連付け].[ﾕｰｻﾞID] = :logonUserId
    )
        THEN 1
    ELSE 0
    END AS [関連ﾒｰｶｰ商品ﾌﾗｸﾞ]
PARTS;
            $sql = str_replace('0 AS [関連ﾒｰｶｰ商品ﾌﾗｸﾞ]', $replace, $sql);
        }

        //承認機能を使用している場合は承認ステータス取得処理を追加する
        if ($this->selectIsUseShonin()) {

            $search = '10 AS [承認ステータス]';
            $replace = 'COALESCE(TMP_承認ｽﾃｰﾀｽ.[承認ステータス], 10) AS [承認ステータス]';
            $sql = str_replace($search, $replace, $sql);

            $search = <<< SEARCH
FROM
    [WM_FDB商品情報] WITH (NOLOCK)
SEARCH;
            $replace = <<< REPLACE
FROM
    [WM_FDB商品情報] WITH (NOLOCK)
    LEFT JOIN (
REPLACE;
            $replace .= <<< REPLACE
SELECT
    TMP_承認依頼.[業者CD]
    , TMP_承認依頼.[メーカーコード]
    , TMP_承認依頼.[メーカープライベートコード]
    , TMP_承認依頼.[共通商品コード]
    , TMP_承認履歴.[承認ステータス]
    , TMP_承認依頼.[企業登録商品ﾌﾗｸﾞ]
FROM
    (
        SELECT
            MAX([M_FDB商品情報_承認依頼].[承認依頼ID]) AS [承認依頼ID]
            , [業者CD]
            , [メーカーコード]
            , [メーカープライベートコード]
            , [共通商品コード]
            , CASE WHEN MAX([承認担当利用者区分]) = 3 THEN 1 ELSE 0 END AS [企業登録商品ﾌﾗｸﾞ]
        FROM
            [M_FDB商品情報_承認依頼] WITH (NOLOCK)
            INNER JOIN [M_FDB商品情報_承認履歴] WITH (NOLOCK)
                ON [M_FDB商品情報_承認依頼].[承認依頼ID] = [M_FDB商品情報_承認履歴].[承認依頼ID]
                AND [M_FDB商品情報_承認履歴].[承認段階] = 0
        GROUP BY
            [M_FDB商品情報_承認依頼].[業者CD]
            , [M_FDB商品情報_承認依頼].[メーカーコード]
            , [M_FDB商品情報_承認依頼].[メーカープライベートコード]
            , [M_FDB商品情報_承認依頼].[共通商品コード]
    ) AS TMP_承認依頼
    INNER JOIN (
        SELECT
            [承認依頼ID]
            , CASE
                WHEN EXISTS (
                    SELECT
                        TMP.[承認依頼ID]
                    FROM
                        [M_FDB商品情報_承認履歴] TMP WITH (NOLOCK)
                    WHERE
                        TMP.[承認ステータス] = 0
                        AND [M_FDB商品情報_承認履歴].[承認依頼ID] = TMP.[承認依頼ID]
                    GROUP BY
                        TMP.[承認依頼ID]
                ) THEN 0
                ELSE MAX([承認ステータス])
                END AS [承認ステータス]
        FROM
            [M_FDB商品情報_承認履歴] WITH (NOLOCK)
        WHERE
            [承認段階] > 0
        GROUP BY
            [承認依頼ID]
    ) AS TMP_承認履歴
        ON TMP_承認依頼.[承認依頼ID] = TMP_承認履歴.[承認依頼ID]
REPLACE;
            $replace .= <<< REPLACE
) AS TMP_承認ｽﾃｰﾀｽ
    ON [WM_FDB商品情報].[商品情報業者CD] = TMP_承認ｽﾃｰﾀｽ.[業者CD]
    AND [WM_FDB商品情報].[メーカーコード] = TMP_承認ｽﾃｰﾀｽ.[メーカーコード]
    AND [WM_FDB商品情報].[メーカープライベートコード] = TMP_承認ｽﾃｰﾀｽ.[メーカープライベートコード]
    AND [WM_FDB商品情報].[共通商品コード] = TMP_承認ｽﾃｰﾀｽ.[共通商品コード]
    AND CASE WHEN [WM_FDB商品情報].[FDBFLG] = 0 AND [WM_FDB商品情報].[企業登録ﾌﾗｸﾞ] = 1 THEN 1 ELSE 0 END = TMP_承認ｽﾃｰﾀｽ.[企業登録商品ﾌﾗｸﾞ]
REPLACE;
            $sql = str_replace($search, $replace, $sql);
        }

        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindStrValue('createDateTime', $createDateTime);
        $stmt->bindStrValue('aspitId', $this->getAspitID());
        $stmt->bindIntValue('rowNumberFrom', $pagingData->rowNumberFrom());
        $stmt->bindIntValue('rowNumberTo', $pagingData->rowNumberTo());
        if ($this->getAspitSession()->workUserType() === UserType::SHIIRE) {
            $stmt->bindIntValue('workComCode', $this->getAspitSession()->workComCode());
            $stmt->bindStrValue('logonUserId', $this->getAspitSession()->logonUserId());
        }

        //複数項目取得
        $data = $stmt->selectArrayData();
        $pagingData->data = $data;

        return $pagingData;
    }
    //endregion

    //region loadDownloadLayerでの利用を想定したメソッド群
    //region 自社登録ダウンロードパターンリストの取得

    /**
     * 自社登録ダウンロードパターンリストの取得処理。
     *
     * @return array 自社登録ダウンロードパターンリスト
     * @throws AspitDatabaseException DBエラー発生時
     */
    public function selectJishaDownloadPattern(): array
    {
        //SQL構築
        $sql = <<<SQL
SELECT
    [ﾊﾟﾀｰﾝID]
    , [ﾊﾟﾀｰﾝ名]
FROM
    [M_FDB商品情報条件設定_DLULﾊﾟﾀｰﾝ] WITH (NOLOCK)
WHERE
    [企業区分] = :workUserType
    AND [企業CD] = :kigyoCode
    AND [出力形式] IN (0, 1)
ORDER BY
    [企業CD]
    , [企業区分]
    , [ﾊﾟﾀｰﾝ名]
SQL;

        if ($this->getAspitSession()->workUserType() === UserType::TENPO) {
            $sql = str_replace("[出力形式] IN (0, 1)", "[出力形式] = 0", $sql);
        }

        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        if ($this->getAspitSession()->workUserType() !== UserType::TENPO) {
            $workKubun = $this->getAspitSession()->workUserType();
        } else {
            $workKubun = UserType::HONBU;
        }
        $stmt->bindIntValue('workUserType', $workKubun);
        $stmt->bindIntValue('kigyoCode', $this->getAspitSession()->workComCode());

        try {
            return $stmt->selectKeyValueData();
        } catch (AspitDatabaseException $e) {
            throw new AspitDatabaseUnexpectedException();
        }
    }
    //endregion

    //region 自社登録ダウンロードパターンリストの取得

    /**
     * 基本ダウンロードパターンリストの取得処理。
     *
     * @return array 基本ダウンロードパターンリスト
     * @throws AspitDatabaseException DBエラー発生時
     */
    public function selectBasicDownloadPattern(): array
    {
        //SQL構築
        $sql = <<<SQL
SELECT
    [ﾊﾟﾀｰﾝID]
    , [ﾊﾟﾀｰﾝ名]
FROM
    [M_FDB商品情報条件設定_DLULﾊﾟﾀｰﾝ] WITH (NOLOCK)
WHERE
    ([企業区分] = 0 AND [企業CD] = 0)
    OR ([企業区分] = :workUserType AND [企業CD] = 0)
    AND [出力形式] IN (0, 1)
ORDER BY
    [企業CD]
    , [企業区分]
    , [ﾊﾟﾀｰﾝ名]
SQL;

        if ($this->getAspitSession()->workUserType() === UserType::TENPO) {
            $sql = str_replace("[出力形式] IN (0, 1)", "[出力形式] = 0", $sql);
        }

        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        if ($this->getAspitSession()->workUserType() !== UserType::TENPO) {
            $workKubun = $this->getAspitSession()->workUserType();
        } else {
            $workKubun = UserType::HONBU;
        }
        $stmt->bindIntValue('workUserType', $workKubun);

        try {
            return $stmt->selectKeyValueData();
        } catch (AspitDatabaseException $e) {
            throw new AspitDatabaseUnexpectedException();
        }
    }
    //endregion

    //rigion 共通ダウンロードパターンリストの取得

    /**
     * 共通ダウンロードパターンリストの取得処理。
     *
     * @return array 共通ダウンロードパターンリスト
     * @throws AspitDatabaseException DBエラー発生時
     */
    public function selectCommonDownloadPattern(): array
    {
        //SQL構築
        $sql = <<<SQL
SELECT
    TMP_A.[ﾊﾟﾀｰﾝID]
    , '（' + [企業略称] + '）' + TMP_A.[ﾊﾟﾀｰﾝ名] AS [ﾊﾟﾀｰﾝ名]
FROM
    (
        SELECT
            [M_企業].[企業CD]
            , [M_企業].[企業略称]
            , [M_FDB商品情報条件設定_DLULﾊﾟﾀｰﾝ].[ﾊﾟﾀｰﾝID]
            , [M_FDB商品情報条件設定_DLULﾊﾟﾀｰﾝ].[ﾊﾟﾀｰﾝ名]
            , [M_FDB商品情報条件設定_DLULﾊﾟﾀｰﾝ].[企業区分]
            , [M_FDB商品情報条件設定_DLULﾊﾟﾀｰﾝ].[出力形式]
        FROM
            [M_FDB商品情報条件設定_DLULﾊﾟﾀｰﾝ] WITH (NOLOCK)
            INNER JOIN [M_企業] WITH (NOLOCK)
                ON [M_FDB商品情報条件設定_DLULﾊﾟﾀｰﾝ].[企業CD] = [M_企業].[企業CD]
                AND [M_FDB商品情報条件設定_DLULﾊﾟﾀｰﾝ].[企業区分] = 3
    ) AS TMP_A
    INNER JOIN (
        SELECT
            [ﾊﾟﾀｰﾝID]
            , [仕入先CD]
        FROM
            [M_FDB商品情報条件設定_DLﾊﾟﾀｰﾝ公開設定] WITH (NOLOCK)
        WHERE
            [仕入先CD] IN (0, :workComCode_1)
            AND [ﾊﾟﾀｰﾝID] IN (
                SELECT
                    [ﾊﾟﾀｰﾝID]
                FROM
                    [M_FDB商品情報条件設定_DLULﾊﾟﾀｰﾝ] WITH (NOLOCK)
                WHERE
                    [企業CD] IN (
                        SELECT
                            [企業CD]
                        FROM
                            [M_企業仕入先] WITH (NOLOCK)
                        WHERE
                            [仕入先CD] = :workComCode_2
                    )
            )
    ) TMP_B
        ON TMP_A.[ﾊﾟﾀｰﾝID] = TMP_B.[ﾊﾟﾀｰﾝID]
        AND [出力形式] IN (0, 1)
SQL;

        if ($this->getAspitSession()->workUserType() === UserType::TENPO) {
            $sql = str_replace("[出力形式] IN (0,1)", "[出力形式] = 0", $sql);
        }

        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindIntValue('workComCode_1', $this->getAspitSession()->workComCode());
        $stmt->bindIntValue('workComCode_2', $this->getAspitSession()->workComCode());

        try {
            return $stmt->selectKeyValueData();
        } catch (AspitDatabaseException $e) {
            throw new AspitDatabaseUnexpectedException();
        }
    }

    //region アップロードフォーマット登録のパターンリストの取得

    /**
     * アップロードフォーマット登録のパターンリストの取得処理。
     *
     * @return array アップロードフォーマット登録のパターンリスト
     * @throws AspitDatabaseException DBエラー発生時
     */
    public function selectUploadFormatDownloadPattern(): array
    {
        //SQL構築
        $sql = <<<SQL
 SELECT
   [ﾊﾟﾀｰﾝID] AS パターンID
 , [ﾊﾟﾀｰﾝ名] AS パターン名
 FROM [M_FDB商品情報条件設定_DLULﾊﾟﾀｰﾝ] WITH(NOLOCK)
 WHERE [企業区分] = :workUserType
 AND [企業CD] = :kigyoCode
 AND NOT EXISTS
 (SELECT * FROM [M_FDBﾏｽﾀ項目名管理] WITH(NOLOCK)
  WHERE [M_FDBﾏｽﾀ項目名管理].[ﾁｪｯｸ_必須] = 1
  AND NOT ([M_FDBﾏｽﾀ項目名管理].[ﾏｽﾀ識別CD] <> 0 AND [M_FDBﾏｽﾀ項目名管理].[項目名] IN ('メーカーコード', 'メーカープライベートコード', '共通商品コード'))
  AND [M_FDBﾏｽﾀ項目名管理].[項目名] <> 'アレルギー物質：まつたけ'
  AND NOT EXISTS
  (SELECT * FROM [M_FDB商品情報条件設定_DLULﾊﾟﾀｰﾝ明細] WITH(NOLOCK)
   WHERE [M_FDB商品情報条件設定_DLULﾊﾟﾀｰﾝ明細].[ﾊﾟﾀｰﾝID] = [M_FDB商品情報条件設定_DLULﾊﾟﾀｰﾝ].[ﾊﾟﾀｰﾝID]
   AND [M_FDB商品情報条件設定_DLULﾊﾟﾀｰﾝ明細].[ﾏｽﾀ識別CD] = [M_FDBﾏｽﾀ項目名管理].[ﾏｽﾀ識別CD]
   AND [M_FDB商品情報条件設定_DLULﾊﾟﾀｰﾝ明細].[項目連番] = [M_FDBﾏｽﾀ項目名管理].[項目連番]
  )
 ) AND NOT EXISTS
 (SELECT * FROM [M_FDB商品情報条件設定_必須項目] WITH(NOLOCK)
  WHERE [M_FDB商品情報条件設定_必須項目].[企業区分] = [M_FDB商品情報条件設定_DLULﾊﾟﾀｰﾝ].[企業区分]
  AND [M_FDB商品情報条件設定_必須項目].[企業CD] = [M_FDB商品情報条件設定_DLULﾊﾟﾀｰﾝ].[企業CD]
  AND EXISTS
  (SELECT * FROM [M_FDBﾏｽﾀ項目名管理] WITH(NOLOCK)
   WHERE [M_FDBﾏｽﾀ項目名管理].[ﾏｽﾀ識別CD] = [M_FDB商品情報条件設定_必須項目].[ﾏｽﾀ識別CD]
   AND [M_FDBﾏｽﾀ項目名管理].[項目連番] = [M_FDB商品情報条件設定_必須項目].[項目連番]
   AND [M_FDBﾏｽﾀ項目名管理].[項目名] <> 'アレルギー物質：まつたけ'
  )
  AND NOT EXISTS
  (SELECT * FROM [M_FDB商品情報条件設定_DLULﾊﾟﾀｰﾝ明細] WITH(NOLOCK)
   WHERE [M_FDB商品情報条件設定_DLULﾊﾟﾀｰﾝ明細].[ﾊﾟﾀｰﾝID] = [M_FDB商品情報条件設定_DLULﾊﾟﾀｰﾝ].[ﾊﾟﾀｰﾝID]
   AND [M_FDB商品情報条件設定_DLULﾊﾟﾀｰﾝ明細].[ﾏｽﾀ識別CD] = [M_FDB商品情報条件設定_必須項目].[ﾏｽﾀ識別CD]
   AND [M_FDB商品情報条件設定_DLULﾊﾟﾀｰﾝ明細].[項目連番] = [M_FDB商品情報条件設定_必須項目].[項目連番]
  )
 )
 AND NOT EXISTS
 (SELECT * FROM [M_FDB商品情報条件設定_DLULﾊﾟﾀｰﾝ明細] WITH (NOLOCK)
  WHERE [M_FDB商品情報条件設定_DLULﾊﾟﾀｰﾝ明細].[ﾊﾟﾀｰﾝID] = [M_FDB商品情報条件設定_DLULﾊﾟﾀｰﾝ].[ﾊﾟﾀｰﾝID]
  AND [M_FDB商品情報条件設定_DLULﾊﾟﾀｰﾝ明細].[ﾏｽﾀ識別CD] = 9
 )
 ORDER BY [ﾊﾟﾀｰﾝID]
SQL;

        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindIntValue("workUserType", $this->getAspitSession()->workUserType());
        $stmt->bindIntValue("kigyoCode", $this->getAspitSession()->workComCode());

        try {
            return $stmt->selectKeyValueData();
        } catch (AspitDatabaseException $e) {
            throw new AspitDatabaseUnexpectedException();
        }
    }
    //endregion
    //endregion

    //region パターンの出力形式の取得処理
    /**
     * パターンの出力形式の取得処理。
     *
     * @param string $patternId パターンID
     * @return array 出力パターン情報
     * @throws AspitDatabaseException DBエラー発生時
     */
    public function selectOutputKubun(string $patternId): array
    {
        //SQL構築
        $sql = <<<SQL
SELECT [出力形式], [出力時刻]
FROM [M_FDB商品情報条件設定_DLULﾊﾟﾀｰﾝ] WITH (NOLOCK)
WHERE [ﾊﾟﾀｰﾝID] = :patternId
SQL;
        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindIntValue('patternId', $patternId);
        try {
            return $stmt->selectFirstRow();
        } catch (AspitNoRecordException $e) {
            throw new AspitDatabaseUnexpectedException();
        }
    }
    //endregion

    //region [WM_商品情報出力処理対象] への登録処理

    /**
     * [WM_商品情報出力処理対象] への登録処理。
     *
     * @param string $createDateTime [作成日時]
     * @param array  $requestData    画面からのリクエストデータ
     * @return int 登録件数
     * @throws AspitDatabaseException DBエラー発生時
     */
    public function insertShohinShori(string $createDateTime, array $requestData): int
    {
        $formatData = $this->selectDownloadFileFormat($requestData);
        return $this->insertWorkShohinShori($createDateTime, $formatData);
    }

    /**
     * 画面選択パターンIDからダウンロードフォーマットの詳細を取得する。
     *
     * @return array ダウンロードパターンの詳細（1次元配列）
     * @throws AspitDatabaseException DBエラー発生時
     */
    private function selectDownloadFileFormat(array $requestData): array
    {
        //SQL構築
        $sql = <<<SQL
SELECT
    [ﾊﾟﾀｰﾝID]
    , [ﾊﾟﾀｰﾝ名]
    , [ﾌｧｲﾙ形式]
    , [出力形式]
    , [出力時刻]
FROM
    [M_FDB商品情報条件設定_DLULﾊﾟﾀｰﾝ] WITH (NOLOCK)
WHERE
    [ﾊﾟﾀｰﾝID] = :patternId
SQL;
        if ($requestData['downloadPatternCondition'] === '4') {
            return [
                'ﾊﾟﾀｰﾝID'  => $requestData['patternId'],
                'ﾊﾟﾀｰﾝ名'  => $requestData['patternName'],
                'ﾌｧｲﾙ形式' => '0',
                '出力形式' => '0',
                '出力時刻' => ''
            ];
        }

        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindIntValue('patternId', $requestData['patternId']);

        try {
            return $stmt->selectFirstRow();
        } catch (AspitNoRecordException $e) {
            throw new AspitDatabaseUnexpectedException();
        }
    }

    /**
     * [WM_商品情報出力処理対象] への登録処理。
     *
     * @param string $createDateTime [作成日時]
     * @param array  $formatData     パターンIDに基づくフォーマットデータ
     * @throws AspitDatabaseException DBエラー発生時
     */
    private function insertWorkShohinShori(string $createDateTime, array $formatData): int
    {

        //SQL構築
        $sql = <<<SQL
INSERT INTO [WM_商品情報出力処理対象]
(
   [AspitID]
  ,[作成日時]
  ,[企業区分]
  ,[企業CD]
  ,[ﾊﾟﾀｰﾝID]
  ,[ﾊﾟﾀｰﾝ名]
  ,[ﾌｧｲﾙ形式]
  ,[出力形式]
  ,[出力時刻]
  ,[DL者企業区分]
  ,[DL者企業CD]
  ,[DL者店舗CD]
  ,[DL者ﾕｰｻﾞID]
)
VALUES
(
 :aspitId
,:createDateTime
,:workUserType
,:ComCD
,:patternId
,:patternName
,:fileFormat
,:outputFormat
,:outputDateTime
,:downloadUserType
,:downloadComCD
,:downloadBrcCD
,:downloadUserId
)
SQL;

        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindStrValue('aspitId', $this->getAspitID());
        $stmt->bindStrValue('createDateTime', $createDateTime);
        $stmt->bindIntValue('workUserType', $this->getAspitSession()->workUserType());
        $stmt->bindIntValue('ComCD', $this->getAspitSession()->workComCode());
        $stmt->bindIntValue('patternId', $formatData['ﾊﾟﾀｰﾝID']);
        $stmt->bindStrValue('patternName', $formatData['ﾊﾟﾀｰﾝ名']);
        $stmt->bindStrValue('fileFormat', $formatData['ﾌｧｲﾙ形式']);
        $stmt->bindStrValue('outputFormat', $formatData['出力形式']);
        $stmt->bindStrValue('outputDateTime', $formatData['出力時刻']);
        $stmt->bindIntValue('downloadUserType', $this->getAspitSession()->workUserType());
        $stmt->bindIntValue('downloadComCD', $this->getAspitSession()->workComCode());
        $stmt->bindIntValue('downloadBrcCD', $this->getAspitSession()->workBrcCode());
        $stmt->bindStrValue('downloadUserId', $this->getAspitSession()->logonUserId());

        return $stmt->executeSql();
    }

    //endrigion
    //endregion

    //region kickExeDownloadメソッドでの利用を想定したメソッド群
    /**
     * [L_ﾀﾞｳﾝﾛｰﾄﾞﾛｸﾞF_商品情報]・[L_ﾀﾞｳﾝﾛｰﾄﾞ検索条件F_商品情報] への登録処理。
     *
     * @param string $createDateTime [作成日時]
     * @param array  $requestData    画面からのリクエストデータ
     * @return string [L_ﾀﾞｳﾝﾛｰﾄﾞﾛｸﾞF_商品情報].[処理ID]
     * @throws AspitDatabaseException DBエラー発生時
     */
    public function insertDownloadLogTables(string $createDateTime, array $requestData): string
    {
        $formatData = $this->selectDownloadFileFormat($requestData);
        $shoriId = $this->insertDownloadLog($createDateTime, $formatData);
        $createCriteriaList = $this->createCriteriaList($requestData);
        $this->insertDownloadCriteria($shoriId, $createDateTime, $createCriteriaList);
        return $shoriId;
    }

    /**
     * 画面からのリクエストデータを元に検索条件情報リスト$criteriaListを作成する処理。
     *
     * @param array $requestData  画面からのリクエストデータ
     * @return array              [
     *                            'name'  => 検索条件名,
     *                            'value' => 検索条件値,
     *                            ]
     *                            を登録件数分格納した二次元配列
     */
    private function createCriteriaList(array $requestData): array
    {
        $criteriaList = [];
        $workUserType = $this->getAspitSession()->workUserType();

        $criteria = '';
        switch ($requestData['downloadPatternCondition']) {
            case '1':
                $criteria = '基本パターン';
                break;
            case '2':
                $criteria = '自社登録パターン';
                break;
            case '3':
                $criteria = '共通パターン';
                break;
            case '4':
                $criteria = 'アップロードパターン';
                break;
        }
        $criteriaList[] = ['name' => 'ダウンロードパターン', 'value' => $criteria];

        //--ダウンロードパターン名称
        $criteriaList[] = ['name' => 'ダウンロードパターン名称', 'value' => $requestData['patternName']];

        //--自動DL出力時刻
        if ($requestData['outputKubun'] === Fmf050Controller::DOWNLOAD_AUTO) {
            $criteriaList[] = ['name' => '自動DL出力時刻', 'value' => $requestData['outputDateTime']];
        }

        //--食材情報部の検索条件
        if ($workUserType !== UserType::MAKER) {

            //--企業名
            if ($workUserType === UserType::SHIIRE) {
                $kigyo = "企業名称";
                $shokuzaiCodeName = ($requestData['referenceTarget'] === '2' ? '自社管理' : '仕入先') . '食材コード';
                $shokuzaiName = ($requestData['referenceTarget'] === '2' ? '自社管理' : '仕入先') . "食材名称";
            } else {
                $kigyo = "仕入先名称";
                $shokuzaiCodeName = "企業食材コード";
                $shokuzaiName = "企業食材名称";
            }

            $criteriaList[] = ['name' => $kigyo, 'value' => $requestData['kigyoName']];

            //--大分類名
            if ($workUserType === UserType::HONBU || $workUserType === UserType::TENPO) {
                $criteriaList[] = ['name' => '大分類名称', 'value' => $requestData['daibunruiName']];
            }

            //--企業食材コード
            $criteria = '指定無し';
            switch ($requestData['shokuzaiCodeMethod']) {
                case CodeMethod::VALUE:
                    if ($this->notEmpty($requestData['shokuzaiCodeFrom'])) {
                        $criteria = $requestData['shokuzaiCodeFrom'] . '（値指定）';
                    }
                    break;
                case CodeMethod::MULTIPLE:
                    if ($this->notEmpty($requestData['shokuzaiCodeList'])) {
                        $shokuzaiCodeList = explode("\n", str_replace("\r\n", "\n", $requestData['shokuzaiCodeList']));
                        if ($shokuzaiCodeList) {
                            $count = count($shokuzaiCodeList);
                            $criteria = $shokuzaiCodeList[0];
                            if ($count > 1) {
                                $criteria .= ' 他' . ($count - 1) . '件';
                            }
                        }
                    }
                    break;
                case CodeMethod::FORWARD_MATCH:
                    if ($this->notEmpty($requestData['shokuzaiCodeFrom'])) {
                        $criteria = $requestData['shokuzaiCodeFrom'] . '（前方一致）';
                    }
                    break;
                case CodeMethod::RANGE:
                    if ($this->notEmpty($requestData['shokuzaiCodeFrom'])) {
                        $criteria = $requestData['shokuzaiCodeFrom'];
                        $criteria .= ' ～ ';
                        if ($this->notEmpty($requestData['shokuzaiCodeTo'])) {
                            $criteria .= $requestData['shokuzaiCodeTo'];
                        }
                    } else {
                        if ($this->notEmpty($requestData['shokuzaiCodeTo'])) {
                            $criteria = ' ～ ' . $requestData['shokuzaiCodeTo'];
                        }
                    }
                    break;
            }

            $criteriaList[] = ['name' => $shokuzaiCodeName, 'value' => $criteria];

            //--食材名称
            //改行・全角空白を半角空白に変換後、半角空白で分割
            $shokuzaiNameList = array_filter(explode(" ", str_replace("　", " ", str_replace("\n", " ", str_replace("\r\n", "\n", $requestData['shokuzaiName'])))), function ($var) {
                return $this->notEmpty($var);
            });
            if ($shokuzaiNameList) {
                $count = count($shokuzaiNameList);
                $criteria = $shokuzaiNameList[0];
                if ($count > 1) {
                    $criteria .= "　他" . ($count - 1) . "件";
                }
                if ($requestData['shokuzaiNameCondition'] === '1') {
                    $criteria .= '（いずれかを含む）';
                } else {
                    $criteria .= '（全て含む）';
                }
            } else {
                $criteria = '指定無し';
            }
            $criteriaList[] = ['name' => $shokuzaiName, 'value' => $criteria];

            //--参照対象
            if ($workUserType !== UserType::TENPO) {
                switch ($requestData['referenceTarget']) {
                    case "0":
                        $criteria = "全商品情報";
                        break;
                    case "1":
                        $criteria = "企業食材マスタ登録分";
                        break;
                    case "2":
                        $criteria = "自社登録食材マスタ登録分";
                        break;
                }
                $criteriaList[] = ['name' => '参照対象', 'value' => $criteria];
            }

            //--取扱食材基準日
            if ($requestData['dateHandlingBaseDate'] === "") {
                $criteria = "指定無し";
            } else {
                $criteria = $requestData['dateHandlingBaseDate'];
            }
            $criteriaList[] = ['name' => '取扱食材基準日', 'value' => $criteria];

            //--商品関連有無
            if ($workUserType !== UserType::TENPO) {
                switch ($requestData['relationShohinKbn']) {
                    case "0":
                        $criteria = "有";
                        break;
                    case "1":
                        $criteria = "無";
                        break;
                    case "2":
                        $criteria = "全て";
                        break;
                }
                $criteriaList[] = ['name' => '商品関連有無', 'value' => $criteria];
            }

            //--仕入実績期間
            if ($workUserType === UserType::HONBU || $workUserType === UserType::TENPO) {
                if ($requestData['shiireAchievementsKbn'] === "0") {
                    // 値指定
                    if ($requestData['dateShiireBaseDateFrom'] === "") {
                        $criteria = "指定無し";
                    } else {
                        $criteria = $requestData['dateShiireBaseDateFrom'];
                    }
                } else {
                    // 範囲指定
                    if ($requestData['dateShiireBaseDateFrom'] === "" && $requestData['dateShiireBaseDateTo'] === "") {
                        $criteria = "指定無し";
                    } else {
                        $criteria = $requestData['dateShiireBaseDateFrom'];
                        $criteria .= ' ～ ';
                        if ($requestData['dateShiireBaseDateTo']) {
                            $criteria .= $requestData['dateShiireBaseDateTo'];
                        }
                    }
                }
                $criteriaList[] = ['name' => '仕入実績期間', 'value' => $criteria];

                //--業態名
                if ($requestData['gyotai'][0] === "0") {
                    $criteria = "指定無し";
                } else {
                    $count = count($requestData['gyotai']);
                    $criteria = $requestData['gyotaiName'];
                    if ($count > 1) {
                        $criteria .= "　他" . ($count - 1) . "件";
                    }
                }
                $criteriaList[] = ['name' => '業態名称', 'value' => $criteria];

                //--地区名
                if ($requestData['chiku'][0] === "0") {
                    $criteria = "指定無し";
                } else {
                    $count = count($requestData['chiku']);
                    $criteria = $requestData['chikuName'];
                    if ($count > 1) {
                        $criteria .= "　他" . ($count - 1) . "件";
                    }
                }
                $criteriaList[] = ['name' => '地区名称', 'value' => $criteria];

                //--店舗名
                if ($requestData['tenpo'][0] === "0") {
                    $criteria = "指定無し";
                } else {
                    $count = count($requestData['tenpo']);
                    $criteria = $requestData['tenpoName'];
                    if ($count > 1) {
                        $criteria .= "　他" . ($count - 1) . "件";
                    }
                }
                $criteriaList[] = ['name' => '店舗名称', 'value' => $criteria];

                //--部門名
                if ($requestData['bumon'][0] === "0") {
                    $criteria = "指定無し";
                } else {
                    $count = count($requestData['bumon']);
                    $criteria = $requestData['bumonName'];
                    if ($count > 1) {
                        $criteria .= "　他" . ($count - 1) . "件";
                    }
                }
                $criteriaList[] = ['name' => '部門名称', 'value' => $criteria];
            }
        }

        //--メーカープライベートコード
        $criteria = '指定無し';
        switch ($requestData['makerPrivateCodeMethod']) {
            case CodeMethod::VALUE:
                if ($this->notEmpty($requestData['makerPrivateCodeFrom'])) {
                    $criteria = $requestData['makerPrivateCodeFrom'] . '（値指定）';
                }
                break;
            case CodeMethod::MULTIPLE:
                if ($this->notEmpty($requestData['makerPrivateCodeList'])) {
                    $makerPrivateCodeList = explode("\n", str_replace("\r\n", "\n", $requestData['makerPrivateCodeList']));
                    if ($makerPrivateCodeList) {
                        $count = count($makerPrivateCodeList);
                        $criteria = $makerPrivateCodeList[0];
                        if ($count > 1) {
                            $criteria .= '　他' . ($count - 1) . '件';
                        }
                    }
                }
                break;
            case CodeMethod::FORWARD_MATCH:
                if ($this->notEmpty($requestData['makerPrivateCodeFrom'])) {
                    $criteria = $requestData['makerPrivateCodeFrom'] . '（前方一致）';
                }
                break;
            case CodeMethod::RANGE:
                if ($this->notEmpty($requestData['makerPrivateCodeFrom'])) {
                    $criteria = $requestData['makerPrivateCodeFrom'];
                    $criteria .= ' ～ ';
                    if ($this->notEmpty($requestData['makerPrivateCodeTo'])) {
                        $criteria .= $requestData['makerPrivateCodeTo'];
                    }
                } else {
                    if ($this->notEmpty($requestData['makerPrivateCodeTo'])) {
                        $criteria = ' ～ ' . $requestData['makerPrivateCodeTo'];
                    }
                }
                break;
        }
        $criteriaList[] = ['name' => 'メーカープライベートコード', 'value' => $criteria];

        //--共通商品コード
        $criteria = '指定無し';
        switch ($requestData['commonShohinCodeMethod']) {
            case CodeMethod::VALUE:
                if ($this->notEmpty($requestData['commonShohinCodeFrom'])) {
                    $criteria = $requestData['commonShohinCodeFrom'] . '（値指定）';
                }
                break;
            case CodeMethod::MULTIPLE:
                if ($this->notEmpty($requestData['commonShohinCodeList'])) {
                    $commonShohinCodeList = explode("\n", str_replace("\r\n", "\n", $requestData['commonShohinCodeList']));
                    if ($commonShohinCodeList) {
                        $count = count($commonShohinCodeList);
                        $criteria = $commonShohinCodeList[0];
                        if ($count > 1) {
                            $criteria .= '　他' . ($count - 1) . '件';
                        }
                    }
                }
                break;
            case CodeMethod::FORWARD_MATCH:
                if ($this->notEmpty($requestData['commonShohinCodeFrom'])) {
                    $criteria = $requestData['commonShohinCodeFrom'] . '（前方一致）';
                }
                break;
            case CodeMethod::RANGE:
                if ($this->notEmpty($requestData['commonShohinCodeFrom'])) {
                    $criteria = $requestData['commonShohinCodeFrom'];
                    $criteria .= ' ～ ';
                    if ($this->notEmpty($requestData['commonShohinCodeTo'])) {
                        $criteria .= $requestData['commonShohinCodeTo'];
                    }
                } else {
                    if ($this->notEmpty($requestData['commonShohinCodeTo'])) {
                        $criteria = ' ～ ' . $requestData['commonShohinCodeTo'];
                    }
                }
                break;
        }
        $criteriaList[] = ['name' => '共通商品コード', 'value' => $criteria];

        //--商品名称
        //改行・全角空白を半角空白に変換後、半角空白で分割
        $shohinNameList = array_filter(explode(" ", str_replace("　", " ", str_replace("\n", " ", str_replace("\r\n", "\n", $requestData['shohinName'])))), function ($var) {
            return $this->notEmpty($var);
        });
        if ($shohinNameList) {
            $count = count($shohinNameList);
            $criteria = $shohinNameList[0];
            if ($count > 1) {
                $criteria .= "　他" . ($count - 1) . "件";
            }
            switch ($requestData['shohinNameCondition']) {
                case "0":
                    $criteria .= '（全て含む）';
                    break;
                case "1":
                    $criteria .= '（いずれかを含む）';
                    break;
                case "2":
                    $criteria .= '（含まない）';
                    break;
            }
        } else {
            $criteria = '指定無し';
        }
        $criteriaList[] = ['name' => '商品名称', 'value' => $criteria];

        //--規格
        //改行・全角空白を半角空白に変換後、半角空白で分割
        $kikakuList = array_filter(explode(" ", str_replace("　", " ", str_replace("\n", " ", str_replace("\r\n", "\n", $requestData['kikaku'])))), function ($var) {
            return $this->notEmpty($var);
        });
        if ($kikakuList) {
            $count = count($kikakuList);
            $criteria = $kikakuList[0];
            if ($count > 1) {
                $criteria .= "　他" . ($count - 1) . "件";
            }
            switch ($requestData['kikakuCondition']) {
                case "0":
                    $criteria .= '（全て含む）';
                    break;
                case "1":
                    $criteria .= '（いずれかを含む）';
                    break;
                case "2":
                    $criteria .= '（含まない）';
                    break;
            }
        } else {
            $criteria = '指定無し';
        }
        $criteriaList[] = ['name' => '規格', 'value' => $criteria];

        //--メーカー名称
        if ($workUserType !== UserType::MAKER) {
            if (!isset($requestData['makerName'])) {
                $criteria = '全て';
            } else {
                $count = count($requestData['makerName']);
                $criteria = $requestData['makerName'][array_key_first($requestData['makerName'])];
                if ($count > 1) {
                    $criteria .= "　他" . ($count - 1) . "件";
                }
            }
            $criteriaList[] = ['name' => 'メーカー名称', 'value' => $criteria];
        }

        //--JICFSカテゴリ
        if (!isset($requestData['jicfsName'])) {
            $criteria = '全て';
        } else {
            $count = count($requestData['jicfsName']);
            $criteria = $requestData['jicfsName'][array_key_first($requestData['jicfsName'])];
            if ($count > 1) {
                $criteria .= "　他" . ($count - 1) . "件";
            }
        }
        $criteriaList[] = ['name' => 'JICFSカテゴリ', 'value' => $criteria];

        //--原産国選択
        if ($requestData['gensankokuSelect'] === '0') {
            $criteria = '全て';
        } else {
            $criteria = $requestData['gensankokuName'];
            if ($requestData['gensankokuNotIncluded'] === "1") {
                $criteria .= ' を含まない';
            } else {
                $criteria .= ' を含む';
            }
        }
        $criteriaList[] = ['name' => '原産国', 'value' => $criteria];

        //--原産国入力検索
        if ($requestData['gensankokuInput'] === '') {
            $criteria = '指定無し';
        } else {
            $criteria = $requestData['gensankokuInput'];
            if ($requestData['gensankokuNotIncluded'] === "1") {
                $criteria .= ' を含まない';
            } else {
                $criteria .= ' を含む';
            }
        }
        $criteriaList[] = ['name' => '原産国入力検索', 'value' => $criteria];

        //--原材料
        //改行・全角空白を半角空白に変換後、半角空白で分割
        $genzairyoList = array_filter(explode(" ", str_replace("　", " ", str_replace("\n", " ", str_replace("\r\n", "\n", $requestData['genzairyo'])))), function ($var) {
            return $this->notEmpty($var);
        });
        if ($genzairyoList) {
            $count = count($genzairyoList);
            $criteria = $genzairyoList[0];
            if ($count > 1) {
                $criteria .= "　他" . ($count - 1) . "件";
            }
            switch ($requestData['genzairyoCondition']) {
                case "0":
                    $criteria .= '（全て含む）';
                    break;
                case "1":
                    $criteria .= '（いずれかを含む）';
                    break;
                case "2":
                    $criteria .= '（含まない）';
                    break;
            }
        } else {
            $criteria = '指定無し';
        }
        $criteriaList[] = ['name' => '原材料', 'value' => $criteria];

        //--原材料原産地
        //改行・全角空白を半角空白に変換後、半角空白で分割
        $genzairyoGensanchiList = array_filter(explode(" ", str_replace("　", " ", str_replace("\n", " ", str_replace("\r\n", "\n", $requestData['genzairyoGensanchi'])))), function ($var) {
            return $this->notEmpty($var);
        });
        if ($genzairyoGensanchiList) {
            $count = count($genzairyoGensanchiList);
            $criteria = $genzairyoGensanchiList[0];
            if ($count > 1) {
                $criteria .= "　他" . ($count - 1) . "件";
            }
            switch ($requestData['genzairyoGensanchiCondition']) {
                case "0":
                    $criteria .= '（全て含む）';
                    break;
                case "1":
                    $criteria .= '（いずれかを含む）';
                    break;
                case "2":
                    $criteria .= '（含まない）';
                    break;
            }
        } else {
            $criteria = '指定無し';
        }
        $criteriaList[] = ['name' => '原材料原産地', 'value' => $criteria];

        //--主原料の遺伝子組換
        $criteriaList[] = ['name' => '主原料の遺伝子組換', 'value' => $requestData['geneticRecombinationName']];

        //--最終更新日付
        if ($requestData['lastUpdateDateFrom'] === "" && $requestData['lastUpdateDateTo'] === "") {
            $criteria = "指定無し";
        } else {
            $criteria = $requestData['lastUpdateDateFrom'];
            $criteria .= ' ～ ';
            if ($requestData['lastUpdateDateTo']) {
                $criteria .= $requestData['lastUpdateDateTo'];
            }
        }
        $criteriaList[] = ['name' => '最終更新日付', 'value' => $criteria];

        //--最終更新日付
        if ($requestData['lastConfirmDateFrom'] === "" && $requestData['lastConfirmDateTo'] === "") {
            $criteria = "指定無し";
        } else {
            $criteria = $requestData['lastConfirmDateFrom'];
            $criteria .= ' ～ ';
            if ($requestData['lastConfirmDateTo']) {
                $criteria .= $requestData['lastConfirmDateTo'];
            }
        }
        $criteriaList[] = ['name' => '最終確認日付', 'value' => $criteria];

        //--必須項目絞込(絞込方法)
        if ($requestData['requiredItemCondition'] === '0') {
            // 指定無し
            $criteria = '指定無し';
        } else {
            // 「全て入力済み」or 「一部未入力」
            $criteria = $requestData['requiredItemCondition'] === '1' ? '全て入力済み' : '一部未入力';
            if ($workUserType === UserType::SHIIRE || $workUserType === UserType::MAKER) {
                $criteria .= '(「' . $requestData['requiredKigyoLabel'] . '」の指定必須項目)';
            }
        }
        $criteriaList[] = ['name' => '必須項目絞込', 'value' => $criteria];

        //--商品登録元
        if ($workUserType !== UserType::MAKER) {
            $criteria = '';
            $checkFlg = false;
            $isKigyoChecked = $requestData['registeredByKigyo'] === '1';
            $isShiiresakiChecked = $requestData['registeredByShiiresaki'] === '1';
            $isMakerChecked = $requestData['registeredByMaker'] === '1';
            if ($isKigyoChecked || $isShiiresakiChecked || $isMakerChecked) {
                if ($isKigyoChecked) {
                    $criteria .= '自社';
                    $checkFlg = true;
                }
                if ($isShiiresakiChecked) {
                    if ($checkFlg) {
                        $criteria .= '、';
                    }
                    $criteria .= $workUserType === UserType::SHIIRE ? '自社' : '仕入先';
                    $checkFlg = true;
                }
                if ($isMakerChecked) {
                    if ($checkFlg) {
                        $criteria .= '、';
                    }
                    $criteria .= 'メーカー';
                }
            } else {
                $criteria .= '指定無し';
            }
            $criteriaList[] = ['name' => '商品登録元', 'value' => $criteria];
        }

        //--アレルゲン情報
        switch ($requestData['allergenSelect']) {
            case "9":
                $criteria = "指定無し";
                break;
            case "1":
            case "2":
                if ($requestData['hidAllergenChecked'] === '0') {
                    $criteria = "指定無し";
                } else {
                    $count = count($requestData['allergenName']);
                    $criteria = $requestData['allergenFirstName'];
                    if ($count > 1) {
                        $criteria .= "　他" . ($count - 1) . "件";
                    }
                    $criteria .= $requestData['allergenSelect'] === '1' ? ' を含む' : ' を含まない';
                }
                break;
            case "0":
                $criteria = "未入力";
                break;
            case "*":
                $criteria = "後日入力";
                break;
        }

        $criteriaList[] = ['name' => 'アレルゲン情報', 'value' => $criteria];

        //--アレルゲンコンタミ注意喚起
        $criteria = $requestData['allergenIncluded'] === '1' ? "含む" : "含まない";
        $criteriaList[] = ['name' => 'アレルゲンコンタミ注意喚起', 'value' => $criteria];

        //--計算用栄養成分
        switch ($requestData['nutritionSelect']) {
            case "9": // 全て
                $criteria = "指定無し";
                break;
            case "1": // 設定有り
            case "2": // 設定無し
                if ($requestData['hidNutritionChecked'] === '0') {
                    $criteria = "指定無し";
                } else {
                    $count = count($requestData['nutritionId']);
                    $criteria = $requestData['nutritionFirstName'];
                    if ($count > 1) {
                        $criteria .= "　他" . ($count - 1) . "件";
                    }
                    $criteria .= $requestData['nutritionSelect'] === '1' ? ' に設定有り' : ' に設定無し';
                }
                break;
        }
        $criteriaList[] = ['name' => '計算用栄養成分', 'value' => $criteria];

        //--表示用栄養成分
        $criteria = $requestData['nutritionIncluded'] === '1' ? "含む" : "含まない";
        $criteriaList[] = ['name' => '表示用栄養成分', 'value' => $criteria];

        return $criteriaList;
    }

    /**
     * [L_ﾀﾞｳﾝﾛｰﾄﾞﾛｸﾞF_商品情報] への登録処理。
     *
     * @param string $createDateTime [作成日時]
     * @param array  $formatData     フォーマットパターンのデータ
     * @return string [L_ﾀﾞｳﾝﾛｰﾄﾞﾛｸﾞF_商品情報].[処理ID]
     * @throws AspitDatabaseException DBエラー発生時
     */
    private function insertDownloadLog(string $createDateTime, array $formatData): string
    {

        //SQL構築
        $sql = <<<SQL
INSERT INTO [L_ﾀﾞｳﾝﾛｰﾄﾞﾛｸﾞF_商品情報]
(
[AspitID]
, [作成日時]
, [実行ﾕｰｻﾞID]
, [ComType]
, [ComCD]
, [BrcCD]
, [管理者ﾌﾗｸﾞ]
, [処理ｽﾃｰﾀｽ]
, [ﾊﾟﾀｰﾝID]
, [ﾊﾟﾀｰﾝ名]
, [ﾌｧｲﾙ形式]
, [出力形式]
, [出力日時]
, [出力ﾌｧｲﾙ名]
, [保存先ﾌｧｲﾙﾊﾟｽ]
)
VALUES
(
 :aspitId
,:createDateTime
,:logonUserId
,:workComType
,:workComCD
,:workBrcCD
,:isAspit
,0
,:patternId
,:patternName
,:fileFormat
,:outputFormat
,:outputDateTime
,''
,''
)
SQL;

        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindStrValue('aspitId', $this->getAspitID());
        $stmt->bindStrValue('createDateTime', $createDateTime);
        $stmt->bindStrValue('logonUserId', $this->getAspitSession()->logonUserId());
        $stmt->bindIntValue('workComType', $this->getAspitSession()->workUserType());
        $stmt->bindIntValue('workComCD', $this->getAspitSession()->workComCode());
        $stmt->bindIntValue('workBrcCD', $this->getAspitSession()->workBrcCode());
        $stmt->bindIntValue('isAspit', $this->getAspitSession()->logonUserType() === '1' ? 1 : 0);
        $stmt->bindIntValue('patternId', $formatData['ﾊﾟﾀｰﾝID']);
        $stmt->bindStrValue('patternName', $formatData['ﾊﾟﾀｰﾝ名']);
        $stmt->bindStrValue('fileFormat', $formatData['ﾌｧｲﾙ形式']);
        $stmt->bindStrValue('outputFormat', $formatData['出力形式']);
        $stmt->bindStrValue('outputDateTime', $formatData['出力時刻']);
        //INSERT実行
        $rowCount = $stmt->executeSql();
        if ($rowCount > 0) {
            //処理IDの取得
            $shoriId = $this->conn->lastInsertId();
            if (is_numeric($shoriId)) {
                return $shoriId;
            } else {
                throw new AspitDatabaseUnexpectedException();
            }
        } else {
            throw new AspitDatabaseUnexpectedException();
        }
    }

    /**
     * [L_ﾀﾞｳﾝﾛｰﾄﾞ検索条件F_商品情報] への登録処理。
     *
     * @param string $shoriId        [L_ﾀﾞｳﾝﾛｰﾄﾞ検索条件F_商品情報].[処理ID]
     * @param string $createDateTime 作成日時
     * @param array  $criteriaList   [
     *                               'name'  => 検索条件名,
     *                               'value' => 検索条件値,
     *                               ]
     *                               を登録件数分格納した二次元配列
     * @return int 登録行数
     * @throws AspitDatabaseException DBエラー発生時
     */
    public function insertDownloadCriteria(string $shoriId, string $createDateTime, array $criteriaList): int
    {
        //SQL構築
        $sql = <<<SQL
INSERT INTO [L_ﾀﾞｳﾝﾛｰﾄﾞ検索条件F_商品情報]
([処理ID]
,[表示順]
,[検索条件名]
,[検索条件値]
,[作成日時]
)
VALUES
(:shoriId, :orderNumber, :criteriaName, :criteriaValue, :createDateTime)
SQL;
        //SQLのVALUE部は置き換えを行う（検索条件名・検索条件値は文字列が長い場合は切り捨てる）
        $suffixList = [];
        $sqlValueList = [];
        foreach ($criteriaList as $index => $criteria) {
            $suffix = str_pad((string)$index, 2, '0', STR_PAD_LEFT);
            $suffixList[$index] = $suffix;
            $sqlValueList[] = "(:shoriId_{$suffix}, :orderNumber_{$suffix}, CONVERT(varchar(30), :criteriaName_{$suffix}), CONVERT(varchar(100), :criteriaValue_{$suffix}), :createDateTime_{$suffix})";
        }
        $sql = str_replace('(:shoriId, :orderNumber, :criteriaName, :criteriaValue, :createDateTime)', implode(',', $sqlValueList), $sql);

        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $orderNumber = 1;
        foreach ($criteriaList as $index => $criteria) {
            $suffix = $suffixList[$index];
            $stmt->bindIntValue('shoriId_' . $suffix, $shoriId);
            $stmt->bindIntValue('orderNumber_' . $suffix, $orderNumber);
            $stmt->bindStrValue('criteriaName_' . $suffix, $criteria['name']);
            $stmt->bindStrValue('criteriaValue_' . $suffix, $criteria['value']);
            $stmt->bindStrValue('createDateTime_' . $suffix, $createDateTime);
            $orderNumber++;
        }
        //INSERT実行
        $rowCount = $stmt->executeSql();
        if ($rowCount <= 0) {
            throw new AspitDatabaseUnexpectedException();
        }
        return $rowCount;
    }

    /**
     * [L_ﾀﾞｳﾝﾛｰﾄﾞﾛｸﾞF_商品情報]と[L_ﾀﾞｳﾝﾛｰﾄﾞ検索条件F_商品情報]と[WM_FDB商品情報出力条件_○○] の削除処理。
     *
     * @param string $shoriId       処理ID
     * @param array  $tableNameList 削除テーブル名
     * @return int 削除行数
     * @throws AspitDatabaseException DBエラー発生時
     */
    public function deleteDownloadLogRecord(string $shoriId, array $tableNameList): int
    {
        $rowCount = 0;

        //・削除対象レコードの[AspitID]と[作成日時]の取得
        //SQL構築
        $sql = <<< SQL
SELECT
    [AspitID]
    , [作成日時]
FROM
    [L_ﾀﾞｳﾝﾛｰﾄﾞﾛｸﾞF_商品情報] WITH (NOLOCK)
WHERE
    [処理ID] = :shoriId
SQL;

        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindIntValue('shoriId', $shoriId);

        //１行の全項目取得用
        try {
            $record = $stmt->selectFirstRow();
        } catch (AspitNoRecordException $e) {
            //データ無し
            return 0;
        }

        //・[WM_FDB商品情報出力条件_○○]の削除
        foreach ($tableNameList as $tableName) {
            //SQL構築
            $sql = <<<SQL
DELETE FROM [WM_FDB商品情報出力条件]
WHERE
    [作成日時] = :createDateTime
    AND [AspitID] = :aspitId
SQL;
            $sql = str_replace('WM_FDB商品情報出力条件', $tableName, $sql);
            //プリペアドステートメント
            $stmt = $this->prepare($sql);
            $stmt->bindStrValue('createDateTime', $record['作成日時']);
            $stmt->bindStrValue('aspitId', $record['AspitID']);
            //SQL実行
            $rowCount += $stmt->executeSql();
        }

        //・[L_ﾀﾞｳﾝﾛｰﾄﾞﾛｸﾞF_商品情報]の削除
        //SQL構築
        $sql = 'DELETE FROM [L_ﾀﾞｳﾝﾛｰﾄﾞﾛｸﾞF_商品情報] WHERE [処理ID] = :shoriId';

        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindIntValue('shoriId', $shoriId);
        //SQL実行
        $rowCount += $stmt->executeSql();

        //・[L_ﾀﾞｳﾝﾛｰﾄﾞ検索条件F_商品情報]の削除
        //SQL構築
        $sql = 'DELETE FROM [L_ﾀﾞｳﾝﾛｰﾄﾞ検索条件F_商品情報] WHERE [処理ID] = :shoriId';

        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindIntValue('shoriId', $shoriId);
        //SQL実行
        $rowCount += $stmt->executeSql();

        return $rowCount;
    }

    /**
     * [L_ﾀﾞｳﾝﾛｰﾄﾞﾛｸﾞF_商品情報]と[L_ﾀﾞｳﾝﾛｰﾄﾞ検索条件F_商品情報] の削除処理。
     *
     * ダウンロード用のバッチ起動処理で通信エラー発生した際に、処理中のレコードを除去するために使用する。
     * この処理自体がエラー時用処理の為、この処理内でDBエラーが発生しても例外をthrowしない。
     *
     * @param string $shoriId [L_ﾀﾞｳﾝﾛｰﾄﾞﾛｸﾞF_商品情報].[処理ID]
     * @return int 削除行数
     */
    public function deleteDownloadLogTables(string $shoriId): int
    {
        $rowCount = 0;
        try {
            //SQL構築
            $sql = 'DELETE FROM dbo.[L_ﾀﾞｳﾝﾛｰﾄﾞﾛｸﾞF_商品情報] WHERE dbo.[L_ﾀﾞｳﾝﾛｰﾄﾞﾛｸﾞF_商品情報].[処理ID] = :shoriId';
            //プリペアドステートメント
            $stmt = $this->prepare($sql);
            $stmt->bindIntValue('shoriId', $shoriId);
            //DELETE実行
            $rowCount += $stmt->executeSql();
        } catch (AspitDatabaseException $ignore) {
        }
        try {
            //SQL構築
            $sql = 'DELETE FROM dbo.[L_ﾀﾞｳﾝﾛｰﾄﾞ検索条件F_商品情報] WHERE dbo.[L_ﾀﾞｳﾝﾛｰﾄﾞ検索条件F_商品情報].[処理ID] = :shoriId';
            //プリペアドステートメント
            $stmt = $this->prepare($sql);
            $stmt->bindIntValue('shoriId', $shoriId);
            //DELETE実行
            $rowCount += $stmt->executeSql();
        } catch (AspitDatabaseException $ignore) {
        }
        return $rowCount;
    }

    /**
     * [L_ﾀﾞｳﾝﾛｰﾄﾞﾛｸﾞF_商品情報].[処理ｽﾃｰﾀｽ] の取得処理。
     *
     * @param string $shoriId 処理ID
     * @return string [L_ﾀﾞｳﾝﾛｰﾄﾞﾛｸﾞF_商品情報].[処理ｽﾃｰﾀｽ]
     * @throws AspitDatabaseException DBエラー発生時
     */
    public function selectDownloadStatus(string $shoriId): string
    {
        //SQL構築
        $sql = 'SELECT [処理ｽﾃｰﾀｽ] FROM [L_ﾀﾞｳﾝﾛｰﾄﾞﾛｸﾞF_商品情報] WITH(NOLOCK) WHERE [処理ID] = :shoriId';
        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindIntValue('shoriId', $shoriId);
        //単一項目取得用
        try {
            return $stmt->selectFirstData();
        } catch (AspitNoRecordException $e) {
            return LStatusCode::NG;
        }
    }

    /**
     * [L_ﾀﾞｳﾝﾛｰﾄﾞﾛｸﾞF_商品情報].[処理ｽﾃｰﾀｽ]が100未満だった場合に、999(異常終了)に更新する処理。
     *
     * ダウンロード用のバッチ起動処理で起動エラーが発生した際に、処理中のレコードを異常終了にするために使用する。
     * この処理自体がエラー時用処理の為、この処理内でDBエラーが発生しても例外をthrowしない。
     *
     * @param string $shoriId [L_ﾀﾞｳﾝﾛｰﾄﾞﾛｸﾞF_商品情報].[処理ID]
     * @return int 更新行数
     */
    public function updateDownloadLogStatus_ProcessingToFailed(string $shoriId): int
    {
        try {
            //SQL構築
            $sql = <<<SQL
UPDATE [L_ﾀﾞｳﾝﾛｰﾄﾞﾛｸﾞF_商品情報] SET
 [処理ｽﾃｰﾀｽ] = 999
 WHERE [処理ID] = :shoriId
   AND [処理ｽﾃｰﾀｽ] < 100
SQL;
            //プリペアドステートメント
            $stmt = $this->prepare($sql);
            $stmt->bindIntValue('shoriId', $shoriId);
            //DELETE実行
            return $stmt->executeSql();
        } catch (AspitDatabaseException $ignore) {
            return 0;
        }
    }

    //endregion

    //region 承認ルートパターンの取得処理 loadUploadLayerメソッドでの利用

    /**
     * モジュール判定処理。
     *
     * @return string 0:通常モジュール 1:NBモジュール 2:PBモジュール
     * @throws AspitDatabaseException DBエラー発生時
     */
    public function selectModule(): string
    {
        //SQL構築
        $sql = <<<SQL
SELECT
    ISNULL(MAX([MNT_FDBモジュール管理].[モジュール区分]), 0) AS ﾓｼﾞｭｰﾙ区分
FROM
    [M_ﾒﾆｭｰ管理] WITH (NOLOCK)
    INNER JOIN [MNT_FDBモジュール管理] WITH (NOLOCK)
        ON [M_ﾒﾆｭｰ管理].[ﾒﾆｭｰ番号] = [MNT_FDBモジュール管理].[ﾒﾆｭｰ番号]
WHERE
    [M_ﾒﾆｭｰ管理].[企業CD] = :workComCode
    AND [M_ﾒﾆｭｰ管理].[ﾕｰｻﾞID] = :logonUserId
SQL;

        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindIntValue('workComCode', $this->getAspitSession()->workComCode());
        $stmt->bindStrValue('logonUserId', $this->getAspitSession()->logonUserId());

        try {
            return $stmt->selectFirstData();
        } catch (AspitNoRecordException $e) {
            throw new AspitDatabaseUnexpectedException();
        }
    }

    /**
     * 承認ルートパターンの取得処理。
     *
     * @param string $modulePattern モジュールパターン
     * @return array 承認ルートパターンリスト
     * @throws AspitDatabaseException DBエラー発生時
     */
    public function selectApprovalPattern(string $modulePattern): array
    {
        //SQL構築
        $sql = <<<SQL
SELECT
    [承認ルートCD]
    , [承認ルート名称]
FROM
    [M_FDB承認ルート] WITH (NOLOCK)
WHERE
    [利用者区分] = :workUserType
    AND [企業CD] = :workComCode
SQL;
        switch ($modulePattern) {
            case '0': // 通常モジュール
            case '1': // NBモジュール
                $sql .= " AND ([承認依頼先ユーザID] IS NULL OR [承認依頼先ユーザID] = '')";
                break;
            case '2': // PBモジュール
                $sql .= ' AND [承認依頼先ユーザID] IS NOT NULL';
                $sql .= " AND [承認依頼先ユーザID] <> ''";
                break;
        }

        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindIntValue('workUserType', $this->getAspitSession()->workUserType());
        $stmt->bindIntValue('workComCode', $this->getAspitSession()->workComCode());

        try {
            return $stmt->selectKeyValueData();
        } catch (AspitDatabaseException $e) {
            throw new AspitDatabaseUnexpectedException();
        }
    }
    //endregion

    //region uploadFileメソッドでの利用を想定したメソッド群

    /**
     * [L_アップロードログF] への登録処理。
     *
     * @param string $targetFileName 処理対象ファイル名
     * @param string $targetFilePath 処理対象のファイルパス
     * @return string [L_アップロードログF].[処理ID]
     * @throws AspitDatabaseException DBエラー発生時
     */
    public function insertUploadLog(string $targetFileName, string $targetFilePath): string
    {
        //SQL構築
        $sql = <<<SQL
INSERT INTO [L_アップロードログF]
([実行日時]
,[ProgramId]
,[実行ユーザID]
,[ログオン利用者区分]
,[作業ユーザ利用者区分]
,[作業ユーザ企業CD]
,[作業ユーザ店舗CD]
,[ファイル名]
,[処理対象ファイルパス]
)
VALUES
(replace(CONVERT(varchar, getdate(), 121), '-', '/')
,:programId
,:logonUserId
,:logonUserType
,:workUserType
,:kigyoCode
,:tenpoCode
,CONVERT(varchar(200), :targetFileName)
,:targetFilePath
)
SQL;
        $aspitSession = $this->getAspitSession();
        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindStrValue('programId', $this->programId);
        $stmt->bindStrValue('logonUserId', $aspitSession->logonUserId());
        $stmt->bindStrValue('logonUserType', $aspitSession->logonUserType());
        $stmt->bindStrValue('workUserType', $aspitSession->workUserType());
        $stmt->bindIntValue('kigyoCode', $aspitSession->workComCode());
        $stmt->bindIntValue('tenpoCode', $aspitSession->workBrcCode());
        $stmt->bindStrValue('targetFileName', $targetFileName);
        $stmt->bindStrValue('targetFilePath', $targetFilePath);
        //INSERT実行
        $rowCount = $stmt->executeSql();
        if ($rowCount > 0) {
            //処理IDの取得
            $shoriId = $this->conn->lastInsertId();
            if (is_numeric($shoriId)) {
                return $shoriId;
            } else {
                throw new AspitDatabaseUnexpectedException();
            }
        } else {
            throw new AspitDatabaseUnexpectedException();
        }
    }

    /**
     * [L_アップロードログF].[処理ｽﾃｰﾀｽ]を異常終了に更新する処理。
     *
     * @param string $shoriId [L_アップロードログF].[処理ID]
     * @throws AspitDatabaseException DBエラー発生時
     */
    public function updateUploadLogStatusFailed(string $shoriId)
    {
        //SQL構築
        $sql = <<<SQL
UPDATE [L_アップロードログF] SET
 [処理ｽﾃｰﾀｽ] = 999
 WHERE [処理ID] = :shoriId
SQL;
        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindStrValue('shoriId', $shoriId);
        //UPDATE実行
        $stmt->executeSql();
    }
    //endregion

    //region waitUploadメソッドでの利用を想定したメソッド群
    /**
     * [L_アップロードログF].[処理ｽﾃｰﾀｽ] の取得処理。
     *
     * @param string $shoriId 処理ID
     * @return string [L_アップロードログF].[処理ｽﾃｰﾀｽ]
     * @throws AspitDatabaseException DBエラー発生時
     */
    public function selectUploadLogStatus(string $shoriId): string
    {
        //SQL構築
        $sql = 'SELECT [処理ｽﾃｰﾀｽ] FROM [L_アップロードログF] WITH(NOLOCK) WHERE [処理ID] = :shoriId';
        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindIntValue('shoriId', $shoriId);
        //単一項目取得用
        try {
            return $stmt->selectFirstData();
        } catch (AspitNoRecordException $e) {
            return LStatusCode::NG;
        }
    }

    /**
     * [L_アップロードログF].[処理ｽﾃｰﾀｽ]が100未満だった場合に、999(異常終了)に更新する処理。
     *
     * アップロード用のバッチ起動処理で起動エラーが発生した際に、処理中のレコードを異常終了にするために使用する。
     * この処理自体がエラー時用処理の為、この処理内でDBエラーが発生しても例外をthrowしない。
     *
     * @param string $shoriId [L_アップロードログF].[処理ID]
     * @return int 更新行数
     */
    public function updateUploadLogStatus_ProcessingToFailed(string $shoriId): int
    {
        try {
            //SQL構築
            $sql = <<<SQL
UPDATE [L_アップロードログF] SET
 [処理ｽﾃｰﾀｽ] = 999
 WHERE [処理ID] = :shoriId
   AND [処理ｽﾃｰﾀｽ] < 100
SQL;
            //プリペアドステートメント
            $stmt = $this->prepare($sql);
            $stmt->bindIntValue('shoriId', $shoriId);
            //DELETE実行
            return $stmt->executeSql();
        } catch (AspitDatabaseException $ignore) {
            return 0;
        }
    }
    //endregion

    //region loadHistoryLayerメソッドでの利用を想定したメソッド群

    /**
     * [L_ﾀﾞｳﾝﾛｰﾄﾞﾛｸﾞF_商品情報] の取得処理（ダウンロード実行履歴の取得）。
     *
     * @param int $keepDays 表示日数
     * @return array [L_ﾀﾞｳﾝﾛｰﾄﾞﾛｸﾞF_商品情報]の２次元配列
     * @throws AspitDatabaseException DBエラー発生時
     */
    public function selectDownloadLog(int $keepDays): array
    {
        //SQL構築
        //出力履歴の件数が大量にある場合、メモリ不足でエラーが発生するため最大50件とする
        $sql = <<<SQL
SELECT TOP 50
    [処理ID]
   ,[AspitID]
   ,[作成日時]
   ,[実行ﾕｰｻﾞID]
   ,[管理者ﾌﾗｸﾞ]
   ,[処理ｽﾃｰﾀｽ]
   ,[ﾊﾟﾀｰﾝID]
   ,[ﾊﾟﾀｰﾝ名]
   ,[ﾌｧｲﾙ形式]
   ,[出力形式]
   ,[出力日時]
   ,[出力ﾌｧｲﾙ名]
   ,[保存先ﾌｧｲﾙﾊﾟｽ]
FROM [L_ﾀﾞｳﾝﾛｰﾄﾞﾛｸﾞF_商品情報] WITH (NOLOCK)
WHERE [作成日時] >= CONVERT(VARCHAR, DATEADD(DAY, -1 * :keepDays, GETDATE()), 111)
  AND [ComType] = :workUserType
  AND [ComCD] = :workComCode
  AND ([BrcCD] = :workBrcCode OR [実行ﾕｰｻﾞID] = 'fmp080')
  AND [実行ﾕｰｻﾞID] IN ('fmp080', :logonUserId)
ORDER BY [作成日時] DESC, [実行ﾕｰｻﾞID]
SQL;
        if ($this->getAspitSession()->logonUserType() === UserType::ASPIT) {
            //管理者ユーザは一般ユーザの履歴を参照可能
            $sql = str_replace("AND [実行ﾕｰｻﾞID] IN ('fmp080', :logonUserId)", '', $sql);
        }
        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindIntValue('keepDays', $keepDays);
        if ($this->getAspitSession()->logonUserType() !== UserType::ASPIT) {
            $stmt->bindStrValue('logonUserId', $this->getAspitSession()->logonUserId());
        }
        $stmt->bindIntValue('workUserType', $this->getAspitSession()->workUserType());
        $stmt->bindIntValue('workComCode', $this->getAspitSession()->workComCode());
        $stmt->bindIntValue('workBrcCode', $this->getAspitSession()->workBrcCode());
        //２次元配列取得用
        return $stmt->selectArrayData();
    }

    /**
     * [L_ﾀﾞｳﾝﾛｰﾄﾞ検索条件F_商品情報] の取得処理（ダウンロード実行履歴の検索条件の取得）。
     *
     * @param int $keepDays 表示日数
     * @return array ３次元配列（ [ 処理ID =>[L_ﾀﾞｳﾝﾛｰﾄﾞ検索条件F_商品情報]の２次元配列 ] という構造）
     * @throws AspitDatabaseException DBエラー発生時
     */
    public function selectDownloadCriteria(int $keepDays): array
    {
        //SQL構築
        $sql = <<<SQL
SELECT
 [処理ID]
,[表示順]
,[検索条件名]
,[検索条件値]
 FROM [L_ﾀﾞｳﾝﾛｰﾄﾞ検索条件F_商品情報] WITH(NOLOCK)
 WHERE EXISTS
(SELECT * FROM [L_ﾀﾞｳﾝﾛｰﾄﾞﾛｸﾞF_商品情報] WITH(NOLOCK)
 WHERE [L_ﾀﾞｳﾝﾛｰﾄﾞﾛｸﾞF_商品情報].[処理ID] = [L_ﾀﾞｳﾝﾛｰﾄﾞ検索条件F_商品情報].[処理ID]
 AND [L_ﾀﾞｳﾝﾛｰﾄﾞﾛｸﾞF_商品情報].[作成日時] >= CONVERT(VARCHAR, DATEADD(DAY, -1 * :keepDays, GETDATE()), 111)
 AND [L_ﾀﾞｳﾝﾛｰﾄﾞﾛｸﾞF_商品情報].[ComType] = :logonUserType
 AND [L_ﾀﾞｳﾝﾛｰﾄﾞﾛｸﾞF_商品情報].[ComCD] = :workComCode
 AND [L_ﾀﾞｳﾝﾛｰﾄﾞﾛｸﾞF_商品情報].[BrcCD] = :workBrcCode
)
 ORDER BY
 [処理ID] DESC
,[表示順]
SQL;
        if ($this->getAspitSession()->logonUserType() === UserType::ASPIT) {
            //管理者ユーザは一般ユーザの履歴を参照可能
            $sql = str_replace('AND [L_ﾀﾞｳﾝﾛｰﾄﾞﾛｸﾞF_商品情報].[ComType] = :logonUserType', '', $sql);
        }
        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindIntValue('keepDays', $keepDays);
        if ($this->getAspitSession()->logonUserType() !== UserType::ASPIT) {
            $stmt->bindIntValue('logonUserType', $this->getAspitSession()->logonUserType());
        }
        $stmt->bindIntValue('workComCode', $this->getAspitSession()->workComCode());
        $stmt->bindIntValue('workBrcCode', $this->getAspitSession()->workBrcCode());
        //２次元配列取得用
        $list = $stmt->selectArrayData();

        //処理IDをキーとした３次元配列にする
        $resultList = [];
        foreach ($list as $item) {
            $resultList[$item['処理ID']][] = $item;
        }
        return $resultList;
    }

    /**
     * [L_アップロードログF] の取得処理。
     *
     * @param int $limitCount 抽出件数
     * @return array [L_アップロードログF]の２次元配列
     * @throws AspitDatabaseException DBエラー発生時
     */
    public function selectUploadHistory(int $limitCount): array
    {
        //SQL構築
        $sql = <<<SQL
SELECT TOP 100
 [処理ID]
,[実行日時]
,[実行ユーザID]
,[処理ｽﾃｰﾀｽ]
,[対象件数]
,[処理件数]
,[エラー件数]
,[ファイル名]
,[処理対象ファイルパス]
,[バックアップファイルパス]
,[エラーファイルパス]
 FROM [L_アップロードログF] AS ログ WITH(NOLOCK)
 WHERE ログ.[ProgramId] = :programId
 AND ログ.[作業ユーザ企業CD] = :kigyoCode
 AND ログ.[ログオン利用者区分] = :logonUserType
 ORDER BY ログ.[実行日時] DESC
SQL;
        $aspitSession = $this->getAspitSession();
        $sql = str_replace('TOP 100', "TOP $limitCount", $sql);
        if ($aspitSession->logonUserType() === UserType::ASPIT) {
            //管理者ユーザは一般ユーザの履歴を参照可能
            $sql = str_replace('AND ログ.[ログオン利用者区分] = :logonUserType', '', $sql);
        }

        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindStrValue('programId', $this->programId);
        $stmt->bindIntValue('kigyoCode', $aspitSession->workComCode());
        if ($aspitSession->logonUserType() !== UserType::ASPIT) {
            $stmt->bindIntValue('logonUserType', $aspitSession->logonUserType());
        }
        //複数項目取得
        return $stmt->selectArrayData();
    }

    /**
     * [L_ﾀﾞｳﾝﾛｰﾄﾞﾛｸﾞF_商品情報] の取得処理（ダウンロードファイルパスの取得）。
     *
     * @param string $shoriId 処理ID
     * @return array [ダウンロード指定用のファイル名, ダウンロードさせるファイルのパス]
     * @throws AspitDatabaseException DBエラー発生時
     * @throws AspitNoRecordException レコード無し時
     */
    public function selectDownloadFileInfo(string $shoriId): array
    {
        //SQL構築
        $sql = <<<SQL
SELECT
 ログ.[出力ﾌｧｲﾙ名] AS ﾌｧｲﾙ名
,ログ.[保存先ﾌｧｲﾙﾊﾟｽ] AS 保存先ファイルパス
 FROM [L_ﾀﾞｳﾝﾛｰﾄﾞﾛｸﾞF_商品情報] AS ログ WITH(NOLOCK)
 WHERE ログ.[処理ID] = :shoriId
SQL;

        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindIntValue('shoriId', $shoriId);
        //１次元配列取得用
        $fileInfo = $stmt->selectFirstRow();
        $fileName = $fileInfo['ﾌｧｲﾙ名'];
        $filePath = $fileInfo['保存先ファイルパス'];
        return [$fileName, $filePath];
    }

    /**
     * [L_アップロードログF] の取得処理（ダウンロードファイルパスの取得）。
     *
     * @param string $shoriId 処理ID
     * @return array [ダウンロード指定用のファイル名, ダウンロードさせるファイルのパス]
     * @throws AspitDatabaseException DBエラー発生時
     * @throws AspitNoRecordException レコード無し時
     */
    public function selectUploadFileInfo(string $shoriId): array
    {
        //SQL構築
        $sql = <<<SQL
SELECT
 ログ.[ファイル名]
,ログ.[バックアップファイルパス]
 FROM [L_アップロードログF] AS ログ WITH(NOLOCK)
 WHERE ログ.[処理ID] = :shoriId
 AND ログ.[ProgramId] = :programId
 AND ログ.[作業ユーザ企業CD] = :kigyoCode
SQL;
        $aspitSession = $this->getAspitSession();

        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindIntValue('shoriId', $shoriId);
        $stmt->bindStrValue('programId', $this->programId);
        $stmt->bindIntValue('kigyoCode', $aspitSession->workComCode());
        //１次元配列取得用
        $fileInfo = $stmt->selectFirstRow();
        $fileName = $fileInfo['ファイル名'];
        $filePath = $fileInfo['バックアップファイルパス'];
        return [$fileName, $filePath];
    }

    /**
     * [L_アップロードログF] の取得処理（エラーファイルパスの取得）。
     *
     * @param string $shoriId 処理ID
     * @return array [ダウンロード指定用のファイル名, ダウンロードさせるファイルのパス]
     * @throws AspitDatabaseException DBエラー発生時
     * @throws AspitNoRecordException レコード無し時
     */
    public function selectUploadErrorFileInfo(string $shoriId): array
    {
        $aspitSession = $this->getAspitSession();
        //SQL構築
        $sql = <<<SQL
SELECT
 ログ.[ファイル名]
,ログ.[エラーファイルパス]
 FROM [L_アップロードログF] AS ログ WITH(NOLOCK)
 WHERE ログ.[処理ID] = :shoriId
 AND ログ.[ProgramId] = :programId
 AND ログ.[作業ユーザ企業CD] = :kigyoCode
SQL;
        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindIntValue('shoriId', $shoriId);
        $stmt->bindStrValue('programId', $this->programId);
        $stmt->bindIntValue('kigyoCode', $aspitSession->workComCode());
        //１次元配列取得用
        $fileInfo = $stmt->selectFirstRow();
        $fileName = 'err_' . $fileInfo['ファイル名'];
        $filePath = $fileInfo['エラーファイルパス'];
        return [$fileName, $filePath];
    }
    //endregion
}
