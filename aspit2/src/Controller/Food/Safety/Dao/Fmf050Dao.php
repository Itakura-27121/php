<?php
/**
 * Aspit
 */
declare(strict_types=1);

namespace App\Controller\Food\Safety\Dao;

//インポート
use App\Common\Dao\AspitStatementForBatch;
use App\Common\Dao\Food\BaseAspitFoodDao;
use App\Common\Dao\Food\LDownloadLogDao;
use App\Common\Dao\Food\LPreviewLogDao;
use App\Common\Dao\Food\ZBatchSqlDao;
use App\Common\Dao\ParameterInfoList;
use App\Common\Enum\Food\CodeMethod;
use App\Common\Enum\Food\EnableFilter;
use App\Common\Enum\Food\LStatusCode;
use App\Common\Enum\UserType;
use App\Common\Exception\AspitDatabaseException;
use App\Common\Exception\AspitDatabaseUnexpectedException;
use App\Common\Exception\AspitException;
use App\Common\Exception\AspitNoRecordException;
use App\Common\Item\AspitItem;
use App\Common\Item\PagingItem;
use App\Controller\Food\Api\Dao\ConfigurePdfDao;
use App\Controller\Food\Api\Dao\SelectboxTenpoDao;
use DateTimeImmutable;


/**
 * 「商品データ照会」画面のDAOクラス。
 *
 * TODO: DAOのテンプレートについては、全てSQL記述のサンプルなので、製造完了前に使用しないメソッドを「全て」削除すること
 * TODO: サンプルメソッドをそのままないしは改変して利用する場合、「region」によるグループ分けは再構成すること
 * TODO: 「プロトタイプ」「proto」と言ったサンプルの残骸が残らないようにしてください
 *
 * TODO: ソースコードのルールについて
 * TODO: ・以下のURLを確認しておくこと
 * TODO:   https://cosmicb-2s.backlog.com/alias/wiki/239299 - コーディング規約/PHP
 * TODO:   https://cosmicb-2s.backlog.com/alias/wiki/239310 - コーディング規約/SQL
 *
 * @category DataAccessObject
 * @version  Rev 23.8.10  V2A9-98 食の安心情報サービス リニューアル 新規作成 by 村山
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

    //region index等での利用を想定したサンプルメソッド群

    /**
     * 店舗リストの存在チェック処理。
     *
     * TODO: 使用しない場合サンプルメソッドは削除すること
     *
     * @param array $criteria 検索条件
     * @return bool
     * @throws AspitException DBエラー発生時
     */
    public function selectExistTenpoList(array $criteria): bool
    {
        //TODO: このサンプルのようにＤＡＯから他のＤＡＯのメソッドを呼んでもよい。
        $dao = new SelectboxTenpoDao($this->info);
        return $dao->selectExistList($criteria);
    }

    //region 食の安心機能使用区分の取得処理

    /**
     * 食の安心機能使用区分の取得処理。
     *
     * @return string 食の安心機能使用区分 1: 使用する 0: 使用しない
     * @param string $workUserType       検索条件（画面からのリクエストデータ）
     * @throws AspitDatabaseException DBエラー発生時
     */
    public function selectFDBKubun(string $workUserType): string
    {
        //SQL構築
        $sql = <<<SQL
SELECT [M_企業修正].[食の安心情報ｻｰﾋﾞｽ使用区分]
FROM [M_企業修正] WITH(NOLOCK)
WHERE [M_企業修正].[企業CD] = :kigyoCode
SQL;

        if ($workUserType === UserType::SHIIRE) {
            $sql = str_replace('[M_企業修正]', '[M_仕入先]', $sql);
            $sql = str_replace('[食の安心情報ｻｰﾋﾞｽ使用区分]', '[FDB使用区分]', $sql);
            $sql = str_replace('[企業CD]', '[仕入先CD]', $sql);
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
        } catch (AspitNoRecordException $e) {
            throw new AspitDatabaseUnexpectedException();
        }
    }
    //endregion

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
        } catch (AspitNoRecordException $e) {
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
        } catch (AspitNoRecordException $e) {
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
        } catch (AspitNoRecordException $e) {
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
        } catch (AspitNoRecordException $e) {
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
        } catch (AspitNoRecordException $e) {
            throw new AspitDatabaseUnexpectedException();
        }
    }
    //endregion

    //region ワークテーブルの操作関連のサンプルメソッド群
    /**
     * ワークテーブル登録処理。
     *
     * TODO: 使用しない場合サンプルメソッドは削除すること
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
        $this->deleteWorkTable($createDateTime, $tableList);
        //INSERT実行
        return $this->insertWorkByCriteria($createDateTime, $criteria);
    }



    /**
     * ワークテーブル事前削除
     *
     * @param string $createDateTime 作成日時
     * @param array $tableList       テーブル一覧
     * @throws AspitDatabaseException DBエラー発生時
     */
    private function deleteWorkTable(string $createDateTime, array $tableList)
    {
        foreach ($tableList as $name) {
            //SQL構築
            $sql = <<<SQL
DELETE FROM [WM_FDB商品情報出力条件]
 WHERE [作成日時] = :createDateTime
 AND [AspitID] = :aspitId
SQL;
            str_replace("WM_FDB商品情報出力条件", $name, $sql);

            //プリペアドステートメント
            $stmt = $this->prepare($sql);
            $stmt->bindStrValue('createDateTime', $createDateTime);
            $stmt->bindStrValue('aspitId', $this->getAspitID());
            //SQL実行
            $stmt->executeSql();
        }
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
,[最終更新日付]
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
,[自社管理食材CDFROM]
,[自社管理食材CDTO]
,[食材ｺｰﾄﾞ種別区分]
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
,:gensankoku_aimai AS [原産国_曖昧]
,:conditionGensankoku AS [原産国条件]
,:genzairyo AS [原材料]
,:conditonGenzairyo AS [原材料条件]
,:gensanchiGenzairyo AS [原材料原産地]
,:conditionGenzairyoGensanchi AS [原材料原産地条件]
,:geneticRecombination AS [主原料の遺伝子組換]
,'' AS [最終更新日付]
,:RequiredItem_all AS [必須項目_全て]
,:RequiredItem_part AS [必須項目_一部]
,:RequiredItem_torihikisaki AS [必須項目_取引先]
,:tenpoKubun AS [店舗区分]
,:referenceTarget AS [参照対象]
,:handlingDate AS [取扱食材基準日]
,:registeredByKigyo AS [商品情報登録元_企業]
,:registeredByShiiresaki AS [商品情報登録元_仕入先]
,:registeredByMaker AS [商品情報登録元_ﾒｰｶｰ]
,:shiireJissekiKubun AS [仕入実績期間区分]
,:shiireJissekiKikanFrom AS [仕入実績期間From]
,:shiireJissekiKikanTo AS [仕入実績期間To]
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
,:jishaKanriShokuzaiCodeFrom AS [自社管理食材CDFROM]
,:jishaKanriShokuzaiCodeTo AS [自社管理食材CDTO]
,:shokuzaiCodeTypeKubun AS [食材ｺｰﾄﾞ種別区分]
SQL;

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
        $stmt->bindStrValue('gensankoku_aimai', $criteria['gensankokuInput']);
        //原産国条件
        $stmt->bindIntValue('conditionGensankoku', $criteria['gensankokuNotIncluded']);
        //原材料
        $stmt->bindStrValue('genzairyo', $criteria['genzairyo']);
        //原材料条件
        $stmt->bindIntValue('conditonGenzairyo', $criteria['genzairyoCondition']);
        //原材料原産地
        $stmt->bindStrValue('gensanchiGenzairyo', $criteria['genzairyoGensanchi']);
        //原材料原産地条件
        $stmt->bindIntValue('conditionGenzairyoGensanchi', $criteria['genzairyoGensanchiCondition']);
        //主原料の遺伝子組換
        $stmt->bindIntValue('geneticRecombination', $criteria['geneticRecombination']);
        //必須項目_全て
        $stmt->bindIntValue('RequiredItem_all', $criteria['allChecked'] === "1" ? 1 : 0);
        //必須項目_一部
        $stmt->bindIntValue('RequiredItem_part', $criteria['notChecked'] === "1" ? 1 : 0);
        //必須項目_取引先
        $stmt->bindIntValue('RequiredItem_torihikisaki', $criteria['kigyoChecked'] === "1" ? 1 : 0);
        //店舗区分
        $stmt->bindIntValue('tenpoKubun', $workUserType);
        //参照対象
        $stmt->bindIntValue('referenceTarget', $criteria['referenceTarget']);
        //取扱食材基準日
        $stmt->bindStrValue('handlingDate', $criteria['dateHandlingBaseDate']);
        //商品情報登録元_企業
        $stmt->bindIntValue('registeredByKigyo', $criteria['registeredByKigyo'] === "1" ? 1 : 0);
        //商品情報登録元_仕入先
        $stmt->bindIntValue('registeredByShiiresaki', $criteria['registeredByShiiresaki'] === "1" ? 1 : 0);
        //商品情報登録元_ﾒｰｶｰ
        $stmt->bindIntValue('registeredByMaker', $criteria['registeredByMaker'] === "1" ? 1 : 0);
        //仕入実績期間区分
        $stmt->bindIntValue('shiireJissekiKubun', $criteria['shiireJissekiKikanKbn']);
        //仕入実績期間From
        $stmt->bindStrValue('shiireJissekiKikanFrom', $criteria['dateShiireBaseDateFrom']);
        //仕入実績期間To
        $stmt->bindStrValue('shiireJissekiKikanTo', $criteria['dateShiireBaseDateTo']);
        //最終更新日付From
        $stmt->bindStrValue('lastUpdateDateFrom', $criteria['lastUpdateDateFrom']);
        //最終更新日付To
        $stmt->bindStrValue('lastUpdateDateTo', $criteria['lastUpdateDateFrom']);
        //最終確認日付From
        $stmt->bindStrValue('lastConfirmDateFrom', $criteria['lastConfirmDateFrom']);
        //最終確認日付To
        $stmt->bindStrValue('lastConfirmDateTo', $criteria['lastConfirmDateFrom']);
        //栄養成分区分
        $stmt->bindIntValue('nutritionalContentKbn', $criteria['nutritionSelect']);
        //表示用栄養成分
        $stmt->bindIntValue('nutritionForLabeling', $criteria['nutritionIncluded'] === "1" ? 1 : 0);
        //食材名称区分
        $stmt->bindIntValue('shokuzaiNameKubun', $criteria['shokuzaiNameCondition']);

        //食材ｺｰﾄﾞ検索区分
        $shokuzaiKubun = $criteria['shokuzaiCodeMethod'];
        switch ($shokuzaiKubun) {
            case CodeMethod::VALUE:
            case CodeMethod::FORWARD_MATCH:
            case CodeMethod::MULTIPLE:
                if ($criteria['shokuzaiCodeFrom'] === '') {
                    $shokuzaiKubun = 0;
                }
                break;
            case CodeMethod::RANGE:
                if ($criteria['shokuzaiCodeFrom'] === '' && $criteria['shokuzaiCodeTo'] === '') {
                    $shokuzaiKubun = 0;
                }
                break;
            default: // メーカーログイン時
                $shokuzaiKubun = 0;
        }
        $stmt->bindIntValue('shokuzaiCodeKubun', $shokuzaiKubun);

        //ﾒｰｶｰﾌﾟﾗｲﾍﾞｰﾄｺｰﾄﾞ検索区分
        $makerPrivateKubun = $criteria['makerPrivateCodeMethod'];
        switch ($criteria['makerPrivateCodeMethod']) {
            case CodeMethod::VALUE:
            case CodeMethod::FORWARD_MATCH:
            case CodeMethod::MULTIPLE:
                if ($criteria['makerPrivateCodeFrom'] === '') {
                    $makerPrivateKubun = 0;
                }
                break;
            case CodeMethod::RANGE:
                if ($criteria['makerPrivateCodeFrom'] === '' && $criteria['makerPrivateCodeTo'] === '') {
                    $makerPrivateKubun = 0;
                }
                break;
            default: // メーカーログイン時
                $makerPrivateKubun = 0;
        }
        $stmt->bindIntValue('makerPrivateCodeKubun', $makerPrivateKubun);

        //共通商品ｺｰﾄﾞ検索区分
        $commonShohinKubun = $criteria['commonShohinCodeMethod'];
        switch ($criteria['commonShohinCodeMethod']) {
            case CodeMethod::VALUE:
            case CodeMethod::FORWARD_MATCH:
            case CodeMethod::MULTIPLE:
                if ($criteria['commonShohinCodeFrom'] === '') {
                    $commonShohinKubun = 0;
                }
                break;
            case CodeMethod::RANGE:
                if ($criteria['commonShohinCodeFrom'] === '' && $criteria['commonShohinCodeTo'] === '') {
                    $commonShohinKubun = 0;
                }
                break;
            default: // メーカーログイン時
                $commonShohinKubun = 0;
        }
        $stmt->bindIntValue('commonShohinCodeKubun', $commonShohinKubun);

        //自社管理食材CDFROM・自社管理食材CDTO
        if ($workUserType === UserType::SHIIRE && $criteria['referenceTarget'] === "2") {
            switch ($criteria['shokuzaiCodeMethod']) {
                case CodeMethod::VALUE:
                case CodeMethod::FORWARD_MATCH:
                    $stmt->bindStrValue('jishaKanriShokuzaiCodeFrom', $criteria['shokuzaiCodeFrom']);
                    $stmt->bindStrValue('jishaKanriShokuzaiCodeTo', $criteria['shokuzaiCodeFrom']);
                    break;
                case CodeMethod::RANGE:
                    $stmt->bindStrValue('jishaKanriShokuzaiCodeFrom', $criteria['shokuzaiCodeFrom']);
                    $stmt->bindStrValue('jishaKanriShokuzaiCodeTo', $criteria['shokuzaiCodeTo']);
                    break;
                default:
                    $stmt->bindStrValue('jishaKanriShokuzaiCodeFrom', '');
                    $stmt->bindStrValue('jishaKanriShokuzaiCodeTo', '');
            }
        } else {
            $stmt->bindStrValue('jishaKanriShokuzaiCodeFrom', '');
            $stmt->bindStrValue('jishaKanriShokuzaiCodeTo', '');
        }

        //食材ｺｰﾄﾞ種別区分
        $shokuzaiCodeKubun = 0;
        switch ($workUserType) {
            case UserType::HONBU:
            case UserType::TENPO:
                $shokuzaiCodeKubun = 1;
                break;
            case UserType::SHIIRE:
                if ($criteria['referenceTarget'] === "2") {
                    $shokuzaiCodeKubun = 3;
                } else {
                    $shokuzaiCodeKubun = 2;
                }
                break;
        }
        $stmt->bindIntValue('shokuzaiCodeTypeKubun', $shokuzaiCodeKubun);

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
                $sql .= "(:createDateTime_".$key;
                $sql .= ",:aspitId_".$key;
                $sql .= ",:shokuzaiCode_".$key .')';;
            }

            //プリペアドステートメント
            $stmt = $this->prepare($sql);
            foreach ($shokuzaiCodeList as $key => $code) {
                $stmt->bindStrValue('createDateTime_'.$key, $createDateTime);
                $stmt->bindStrValue('aspitId_'.$key, $this->getAspitID());
                $stmt->bindStrValue('shokuzaiCode_'.$key, $code);
            }

            //登録処理
            $count += $stmt->executeSql();
        }

        //[WM_FDB商品情報出力条件_業態]の登録
        if ($workUserType === UserType::HONBU && $criteria['gyotai'][0] !== '0') {
            //SQL構築
            $sql = "INSERT ";
            $sql .= "INTO [WM_FDB商品情報出力条件_業態]([作成日時],[AspitID],[業態CD]) VALUES ";

            foreach ($criteria['gyotai'] as $key => $code) {
                if ($key !== 0) {
                    $sql .= ",";
                }
                $sql .= "(:createDateTime_".$key;
                $sql .= ",:aspitId_".$key;
                $sql .= ",:gyotaiCode_".$key .')';;
            }

            //プリペアドステートメント
            $stmt = $this->prepare($sql);
            foreach ($criteria['gyotai'] as $key => $code) {
                $stmt->bindStrValue('createDateTime_'.$key, $createDateTime);
                $stmt->bindStrValue('aspitId_'.$key, $this->getAspitID());
                $stmt->bindIntValue('gyotaiCode_'.$key, $code);
            }

            //登録処理
            $count += $stmt->executeSql();
        }

        //[WM_FDB商品情報出力条件_地区]の登録
        if ($workUserType === UserType::HONBU && $criteria['chiku'][0] !== '0') {
            //SQL構築
            $sql = "INSERT ";
            $sql .= "INTO [WM_FDB商品情報出力条件_地区]([作成日時],[AspitID],[地区CD]) VALUES ";

            foreach ($criteria['chiku'] as $key => $code) {
                if ($key !== 0) {
                    $sql .= ",";
                }
                $sql .= "(:createDateTime_".$key;
                $sql .= ",:aspitId_".$key;
                $sql .= ",:chikuCode_".$key .')';;
            }

            //プリペアドステートメント
            $stmt = $this->prepare($sql);
            foreach ($criteria['chiku'] as $key => $code) {
                $stmt->bindStrValue('createDateTime_'.$key, $createDateTime);
                $stmt->bindStrValue('aspitId_'.$key, $this->getAspitID());
                $stmt->bindIntValue('chikuCode_'.$key, $code);
            }

            //登録処理
            $count += $stmt->executeSql();
        }

        //[WM_FDB商品情報出力条件_店舗]の登録
        if ($workUserType === UserType::HONBU && $criteria['tenpo'][0] !== '0') {
            //SQL構築
            $sql = "INSERT ";
            $sql .= "INTO [WM_FDB商品情報出力条件_店舗]([作成日時],[AspitID],[店舗CD]) VALUES ";

            foreach ($criteria['tenpo'] as $key => $code) {
                if ($key !== 0) {
                    $sql .= ",";
                }
                $sql .= "(:createDateTime_".$key;
                $sql .= ",:aspitId_".$key;
                $sql .= ",:tenpoCode_".$key .')';;
            }

            //プリペアドステートメント
            $stmt = $this->prepare($sql);
            foreach ($criteria['tenpo'] as $key => $code) {
                $stmt->bindStrValue('createDateTime_'.$key, $createDateTime);
                $stmt->bindStrValue('aspitId_'.$key, $this->getAspitID());
                $stmt->bindIntValue('tenpoCode_'.$key, $code);
            }

            //登録処理
            $count += $stmt->executeSql();
        }

        //[WM_FDB商品情報出力条件_部門]の登録
        if (($workUserType === UserType::HONBU || $workUserType === UserType::TENPO) &&
            $criteria['bumon'][0] !== '0') {
            //SQL構築
            $sql = "INSERT ";
            $sql .= "INTO [WM_FDB商品情報出力条件_部門]([作成日時],[AspitID],[部門CD],[部門名称]) VALUES ";

            foreach ($criteria['bumon'] as $key => $code) {
                if ($key !== 0) {
                    $sql .= ",";
                }
                $sql .= "(:createDateTime_".$key;
                $sql .= ",:aspitId_".$key;
                $sql .= ",:bumonCode_".$key;
                $sql .= ",:bumonName_".$key .')';;
            }

            //プリペアドステートメント
            $stmt = $this->prepare($sql);
            foreach ($criteria['bumon'] as $key => $content) {
                $name = mb_substr($content, 4);
                $code = (int) str_replace($name,"",$content);
                $stmt->bindStrValue('createDateTime_'.$key, $createDateTime);
                $stmt->bindStrValue('aspitId_'.$key, $this->getAspitID());
                $stmt->bindIntValue('bumonCode_'.$key, $code);
                $stmt->bindStrValue('bumonName_'.$key, $name);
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
                $sql .= "(:createDateTime_".$key;
                $sql .= ",:aspitId_".$key;
                $sql .= ",:makerPrivateCode_".$key .')';;
            }

            //プリペアドステートメント
            $stmt = $this->prepare($sql);
            foreach ($makerPrivateCodeList as $key => $code) {
                $stmt->bindStrValue('createDateTime_'.$key, $createDateTime);
                $stmt->bindStrValue('aspitId_'.$key, $this->getAspitID());
                $stmt->bindStrValue('makerPrivateCode_'.$key, $code);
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
                $sql .= "(:createDateTime_".$key;
                $sql .= ",:aspitId_".$key;
                $sql .= ",:commonShohinCode_".$key .')';;
            }

            //プリペアドステートメント
            $stmt = $this->prepare($sql);
            foreach ($commonShohinCodeList as $key => $code) {
                $stmt->bindStrValue('createDateTime_'.$key, $createDateTime);
                $stmt->bindStrValue('aspitId_'.$key, $this->getAspitID());
                $stmt->bindStrValue('commonShohinCode_'.$key, $code);
            }

            //登録処理
            $count += $stmt->executeSql();
        }

        // TODO:[WM_FDB商品情報出力条件_ﾒｰｶｰ]の登録

        if ($criteria['maker']) {
            //SQL構築
            $sql = "INSERT ";
            $sql .= "INTO [WM_FDB商品情報出力条件_ﾒｰｶｰ]([作成日時],[AspitID],[ﾒｰｶｰ名]) VALUES ";

            foreach ($criteria['maker'] as $key => $code) {
                if ($key !== 0) {
                    $sql .= ",";
                }
                $sql .= "(:createDateTime_".$key;
                $sql .= ",:aspitId_".$key;
                $sql .= ",:makerName_".$key .')';;
            }

            //プリペアドステートメント
            $stmt = $this->prepare($sql);
            foreach ($criteria['maker'] as $key => $name) {
                $stmt->bindStrValue('createDateTime_'.$key, $createDateTime);
                $stmt->bindStrValue('aspitId_'.$key, $this->getAspitID());
                $stmt->bindStrValue('makerName_'.$key, $name);
            }

            //登録処理
            $count += $stmt->executeSql();
        }

        // TODO:[WM_FDB商品情報出力条件_JICFS]の登録


        //[WM_FDB商品情報出力条件_ｱﾚﾙｹﾞﾝ]の登録
        if ($criteria['hidAllergenChecked'] === "1") {
            //SQL構築
            $sql = "INSERT ";
            $sql .= "INTO [WM_FDB商品情報出力条件_ｱﾚﾙｹﾞﾝ]([作成日時],[AspitID],[ｱﾚﾙｹﾞﾝ名]) VALUES ";

            foreach ($criteria['allergenName'] as $key => $code) {
                if ($key !== 0) {
                    $sql .= ",";
                }
                $sql .= "(:createDateTime_".$key;
                $sql .= ",:aspitId_".$key;
                $sql .= ",:allergenName_".$key .')';;
            }

            //プリペアドステートメント
            $stmt = $this->prepare($sql);
            foreach ($criteria['allergenName'] as $key => $code) {
                $stmt->bindStrValue('createDateTime_'.$key, $createDateTime);
                $stmt->bindStrValue('aspitId_'.$key, $this->getAspitID());
                $stmt->bindStrValue('allergenName_'.$key, $code);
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
                $sql .= "(:createDateTime_".$key;
                $sql .= ",:aspitId_".$key;
                $sql .= ",:nutritionId_".$key .')';;
            }

            //プリペアドステートメント
            $stmt = $this->prepare($sql);
            foreach ($criteria['nutritionId'] as $key => $code) {
                $stmt->bindStrValue('createDateTime_'.$key, $createDateTime);
                $stmt->bindStrValue('aspitId_'.$key, $this->getAspitID());
                $stmt->bindIntValue('nutritionId_'.$key, $code);
            }

            //登録処理
            $count += $stmt->executeSql();
        }

        return $count;
    }

    /**
     * ワークテーブルの行番号更新処理。
     *
     * TODO: 使用しない場合サンプルメソッドは削除すること
     * TODO: 並び替えを動的に変更する場合、このメソッドに引数を増やして対応することを想定
     *
     * @param string $createDateTime [WZ_PHPプロトタイプ用].[作成日時]
     * @throws AspitDatabaseException DBエラー発生時
     */
    private function updateWorkRowNumber(string $createDateTime)
    {
        //SQL構築
        $sql = <<<SQL
UPDATE [WZ_PHPプロトタイプ用] SET
 [行番号] = TMP.行番号
 FROM
(SELECT
 [WZ_PHPプロトタイプ用].[作成日時]
,[WZ_PHPプロトタイプ用].[AspitID]
,[WZ_PHPプロトタイプ用].[プロトタイプCD]
,ROW_NUMBER() OVER (ORDER BY [WZ_PHPプロトタイプ用].[プロトタイプCD]) AS 行番号
 FROM [WZ_PHPプロトタイプ用]
 WHERE [WZ_PHPプロトタイプ用].[作成日時] = :createDateTime
 AND [WZ_PHPプロトタイプ用].[AspitID] = :aspitId
) AS TMP
 WHERE TMP.[作成日時] = [WZ_PHPプロトタイプ用].[作成日時]
 AND TMP.[AspitID] = [WZ_PHPプロトタイプ用].[AspitID]
 AND TMP.[プロトタイプCD] = [WZ_PHPプロトタイプ用].[プロトタイプCD]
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
     * TODO: 使用しない場合サンプルメソッドは削除すること
     *
     * @param string $createDateTime [作成日時]
     * @param array  $requestData    画面からのリクエストデータ
     * @throws AspitDatabaseException DBエラー発生時
     */
    public function updateWorkByRequestData(string $createDateTime, array $requestData)
    {
        //SQL構築
        $sql = <<<SQL
UPDATE [WM_FDB商品情報] SET
[作成日時] = :createDateTime
 WHERE [作成日時] = :createDateTime
 AND [AspitID] = :aspitId
SQL;
//        if (array_key_exists('key', $requestData)) {
            $maxKey = (int)$requestData['key'];
//            for ($key = 0; $key <= $maxKey; $key++) {
                //行番号の情報があるレコードを１行ずつ更新する
                //TODO: デフォルト値の追加によりチェックボックス等の漏れを防止
//                $requestData += [
//                    'code_' . $key       => '',
//                    'name_' . $key       => '',
//                    'kubun_' . $key      => 0,
//                    'amount_' . $key     => 0,
//                    'rate_' . $key       => 0,
//                    'fileName_' . $key   => '',
//                    'deleteFlag_' . $key => 0,
//                ];

//                if ($this->notEmpty($requestData['code_' . $key])) {
                    //プリペアドステートメント
                    $stmt = $this->prepare($sql);
                    $stmt->bindStrValue('createDateTime','2023/08/18 12:58:21');
                    $stmt->bindStrValue('aspitId', '545921592');
//                    $stmt->bindIntValue('code', $requestData['code_' . $key]);
//                    $stmt->bindStrValue('name', $requestData['name_' . $key]);
//                    $stmt->bindIntValue('kubun', $requestData['kubun_' . $key]);
//                    $stmt->bindIntValue('amount', $requestData['amount_' . $key]);
//                    $stmt->bindDecValue('rate', $requestData['rate_' . $key]);
//                    $stmt->bindStrValue('fileName', $requestData['fileName_' . $key]);
//                    $stmt->bindBoolValue('deleteFlag', ($requestData['deleteFlag_' . $key] === '1'));
                    //更新処理
                    $stmt->executeSql();
//                }
//            }
//        }
    }

    /**
     * [WZ_PHPプロトタイプ用]レコード取得処理（ページネーションあり）。
     *
     * TODO: 使用しない場合サンプルメソッドは削除すること
     *
     * @param string     $createDateTime [WZ_PHPプロトタイプ用].[作成日時]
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
        $stmt->bindStrValue('createDateTime', '2023/08/18 09:15:50');
        $stmt->bindStrValue('aspitId', '545921584');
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
    [メーカーコード]
    , [メーカープライベートコード]
    , [共通商品コード]
    , [商品名]
    , [業者食材CD]
    , [業者食材名称]
    , [メーカー名]
    , [画像ﾌｧｲﾙﾌﾗｸﾞ]
    , [企業登録ﾌﾗｸﾞ]
    , [FDBFLG]
    , [最新確認日付更新ﾌﾗｸﾞ]
    , [行番号]
 FROM [WM_FDB商品情報] WITH(NOLOCK)
 WHERE [作成日時] = :createDateTime
 AND [AspitID] = :aspitId
 AND [行番号] BETWEEN :rowNumberFrom AND :rowNumberTo
 ORDER BY [行番号]
SQL;
        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindStrValue('createDateTime', '2023/08/18 12:58:21');
        $stmt->bindStrValue('aspitId', '545921592');
        $stmt->bindIntValue('rowNumberFrom', $pagingData->rowNumberFrom());
        $stmt->bindIntValue('rowNumberTo', $pagingData->rowNumberTo());
        //複数項目取得
        $data = $stmt->selectArrayData();

        //　TODO: ※必要があれば $data の加工も可能（※foreach時の「&」による参照渡しはこのような加工時のみ使用すること）
        //foreach ($data as &$row) {
        //    $row['加工情報'] = 1;
        //}
        $pagingData->data = $data;

        return $pagingData;
    }
    //endregion

    //region updateメソッドでの利用を想定したサンプルメソッド

    /**
     * [Z_プロトタイプ設定]のレコード更新処理。
     *
     * TODO: 使用しない場合サンプルメソッドは削除すること
     *
     * @param array  $requestData    画面からのリクエストデータ
     * @param string $updateDateTime [Z_プロトタイプ設定].[更新日付]
     * @return int
     * @throws AspitDatabaseException DBエラー発生時
     */
    public function updateRecord(array $requestData, string $updateDateTime): int
    {
        //SQL構築
        $sql = <<<SQL
UPDATE [Z_プロトタイプ設定] SET
 [名称検索可否] = :enableSearchName
,[数量最小値] = :minAmount
,[数量最大値] = :maxAmount
,[ﾕｰｻﾞID] = :logonUserId
,[更新日付] = :updateDateTime
 WHERE [ID] = 1
SQL;

        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindBoolValue('enableSearchName', $requestData['enableSearchName'] === EnableFilter::ENABLE);
        $stmt->bindIntValue('minAmount', $requestData['minAmount']);
        $stmt->bindIntValue('maxAmount', $requestData['maxAmount']);
        $stmt->bindStrValue('logonUserId', $this->getAspitSession()->logonUserId());
        $stmt->bindStrValue('updateDateTime', $updateDateTime);
        //更新処理
        return $stmt->executeSql();
    }

    /**
     * [WZ_PHPプロトタイプ用]による[Z_プロトタイプ用]のレコード更新・削除処理。
     *
     * TODO: 使用しない場合サンプルメソッドは削除すること
     * TODO: ※MERGE文のサンプルとしてINSERTも書いておく。
     *
     * @param string $createDateTime [WZ_PHPプロトタイプ用].[作成日時]
     * @param string $updateDateTime [Z_プロトタイプ用].[更新日付]
     * @return int
     * @throws AspitDatabaseException DBエラー発生時
     */
    public function updateRecords(string $createDateTime, string $updateDateTime): int
    {
        //SQL構築
        $sql = <<<SQL
MERGE INTO [Z_プロトタイプ用] USING
(SELECT
 [プロトタイプCD]
,[プロトタイプ名称]
,[プロトタイプ区分]
,[プロトタイプ数量]
,[プロトタイプ倍率]
,[プロトタイプファイル名]
,[削除フラグ]
,:logonUserId AS ﾕｰｻﾞID
,:updateDateTime AS 更新日付
 FROM [WZ_PHPプロトタイプ用] WITH(NOLOCK)
 WHERE [作成日時] = :createDateTime
 AND [AspitID] = :aspitId
) AS TMP
 ON TMP.[プロトタイプCD] = [Z_プロトタイプ用].[プロトタイプCD]
 WHEN MATCHED AND [削除フラグ] = 1 THEN
 DELETE
 WHEN MATCHED AND [削除フラグ] = 0 THEN
 UPDATE SET
 [プロトタイプ名称] = TMP.[プロトタイプ名称]
,[プロトタイプ区分] = TMP.[プロトタイプ区分]
,[プロトタイプ数量] = TMP.[プロトタイプ数量]
,[プロトタイプ倍率] = TMP.[プロトタイプ倍率]
,[プロトタイプファイル名] = TMP.[プロトタイプファイル名]
 WHEN NOT MATCHED THEN
 INSERT
([プロトタイプCD]
,[プロトタイプ名称]
,[プロトタイプ区分]
,[プロトタイプ数量]
,[プロトタイプ倍率]
,[プロトタイプファイル名]
,[ﾕｰｻﾞID]
,[更新日付]
)
 VALUES
(TMP.[プロトタイプCD]
,TMP.[プロトタイプ名称]
,TMP.[プロトタイプ区分]
,TMP.[プロトタイプ数量]
,TMP.[プロトタイプ倍率]
,TMP.[プロトタイプファイル名]
,TMP.[ﾕｰｻﾞID]
,TMP.[更新日付]
);
SQL;

        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindStrValue('createDateTime', $createDateTime);
        $stmt->bindStrValue('aspitId', $this->getAspitID());
        $stmt->bindStrValue('logonUserId', $this->getAspitSession()->logonUserId());
        $stmt->bindStrValue('updateDateTime', $updateDateTime);
        //更新処理
        return $stmt->executeSql();
    }
    //endregion

    //region insertメソッドでの利用を想定したサンプルメソッド
    /**
     * [Z_プロトタイプ用]のレコード登録処理。
     *
     * TODO: 使用しない場合サンプルメソッドは削除すること
     *
     * @param array  $requestData    画面からのリクエストデータ
     * @param string $updateDateTime [Z_プロトタイプ用].[更新日付]
     * @return int
     * @throws AspitDatabaseException DBエラー発生時
     */
    public function insertRecord(array $requestData, string $updateDateTime): int
    {
        //SQL構築
        $sql = <<<SQL
INSERT INTO [Z_プロトタイプ用]
([プロトタイプCD]
,[プロトタイプ名称]
,[プロトタイプ区分]
,[プロトタイプ数量]
,[プロトタイプ倍率]
,[プロトタイプファイル名]
,[ﾕｰｻﾞID]
,[更新日付]
)
 VALUES
(:prototypeCode
,:prototypeName
,:prototypeKubun
,:prototypeAmount
,:prototypeRate
,:prototypeFileName
,:logonUserId
,:updateDateTime
);
SQL;

        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindIntValue('prototypeCode', $requestData['code']);
        $stmt->bindStrValue('prototypeName', $requestData['name']);
        $stmt->bindIntValue('prototypeKubun', $requestData['kubun']);
        $stmt->bindIntValue('prototypeAmount', $requestData['amount']);
        $stmt->bindDecValue('prototypeRate', $requestData['rate']);
        $stmt->bindStrValue('prototypeFileName', $requestData['fileName']);
        $stmt->bindStrValue('logonUserId', $this->getAspitSession()->logonUserId());
        $stmt->bindStrValue('updateDateTime', $updateDateTime);
        //登録処理
        return $stmt->executeSql();
    }
    //endregion

    //region previewメソッドでの利用を想定したサンプルメソッド
    /**
     * [SVJ_納品明細書_通常伝票]作成処理。
     *
     * TODO: 使用しない場合サンプルメソッドは削除すること
     *
     * サンプルなのでべたべたに固定値。
     *
     * @param string $createDateTime [SVJ_納品明細書_通常伝票].[作成日時]
     * @return int
     * @throws AspitDatabaseException DBエラー発生時
     */
    public function insertWorkForPdf(string $createDateTime): int
    {
        //SQL構築
        $sql = <<<SQL
INSERT INTO [SVJ_納品明細書_通常伝票]
([SESSIONID]
,[作成日時]
,[企業CD]
,[企業名]
,[FCｵｰﾅｰ企業優先ﾌﾗｸﾞ]
,[FCｵｰﾅｰ企業CD]
,[FCｵｰﾅｰ企業名]
,[店舗CD]
,[部門名]
,[部門CD]
,[部門名称]
,[伝票番号]
,[伝票区分]
,[仕入先CD]
,[仕入先名]
,[営業所CD]
,[営業所名]
,[売上日]
,[発注日]
,[納品日]
,[行番号]
,[企業食材CD]
,[企業食材名称]
,[業者食材CD]
,[業者食材名称]
,[規格]
,[入数]
,[発注数量]
,[発注単位]
,[単位]
,[納品数量]
,[単価]
,[食材合計金額]
,[伝票判定区分]
,[伝票符号]
,[税出力区分]
,[外税対象金額]
,[消費税]
,[合計金額]
,[伝票金額]
,[店舗仕入単価設定区分]
,[選択ﾌﾗｸﾞ]
,[納品先CD]
,[納品先名称]
,[納品先住所]
,[伝票発行区分]
,[更新ﾌﾗｸﾞ]
,[摘要文言]
,[配送ﾊﾟﾀｰﾝCD]
,[配送ﾊﾟﾀｰﾝ名称]
)
 VALUES
(:sessionId
,:createDateTime
,0
,''
,0
,0
,''
,0
,''
,0
,''
,0
,0
,0
,''
,0
,''
,''
,''
,''
,0
,''
,''
,''
,''
,''
,0
,0
,''
,''
,0
,0
,0
,0
,0
,0
,0
,0
,0
,0
,0
,1
,''
,''
,''
,0
,0
,''
,0
,''
)
SQL;
        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindStrValue('sessionId', substr($this->getAspitID(), 0, 20));
        $stmt->bindStrValue('createDateTime', $createDateTime);
        //INSERT実行
        return $stmt->executeSql();
    }

    /**
     * ワーク存在チェックと帳票用SQL取得処理。
     *
     * TODO: 使用しない場合サンプルメソッドは削除すること
     *
     * @param string $createDateTime [SVJ_納品明細書_通常伝票].[作成日時]
     * @return string 帳票用SQL（※データなし時は空文字・※帳票用SQLはアドホッククエリ）
     * @throws AspitNoRecordException レコードなし時
     * @throws AspitDatabaseException DBエラー発生時
     */
    public function selectExistWorkAndGetPdfSql(string $createDateTime): string
    {
        $sessionId = substr($this->getAspitID(), 0, 20);
        //SQL構築
        $sql = <<<SQL
SELECT
 [SVJ_納品明細書_通常伝票].*
,CASE WHEN [FCｵｰﾅｰ企業優先ﾌﾗｸﾞ] = '1'
 THEN (CASE WHEN [FCｵｰﾅｰ企業CD] = '0' THEN [企業CD] ELSE ISNULL([FCｵｰﾅｰ企業CD],[企業CD]) END)
 ELSE [企業CD]
 END AS 表示企業CD
,CASE WHEN [FCｵｰﾅｰ企業優先ﾌﾗｸﾞ] = '1'
 THEN (CASE WHEN [FCｵｰﾅｰ企業CD] = '0' THEN [企業名] ELSE ISNULL([FCｵｰﾅｰ企業名],[企業名]) END)
 ELSE [企業名]
 END AS 表示企業名
 FROM [SVJ_納品明細書_通常伝票] WITH(NOLOCK)
 WHERE [SESSIONID] = '{$sessionId}'
 AND [作成日時] = '{$createDateTime}'
 AND [選択ﾌﾗｸﾞ] = 1
 ORDER BY
 [企業CD]
,[伝票番号]
,[納品日]
,[行番号]
SQL;
        //存在チェック処理
        $stmt = $this->prepare($sql);
        if ($stmt->selectExistData()) {
            return $sql;
        } else {
            throw new AspitNoRecordException();
        }
    }
    //endregion

    //region kickExePreviewメソッドでの利用を想定したサンプルメソッド
    /**
     * [L_プレビューログF]・[L_プレビュー検索条件F] への登録処理。
     *
     * TODO: 使用しない場合サンプルメソッドは削除すること
     *
     * @param string $createDateTime [WZ_PHPプロトタイプ用].[作成日時]
     * @param array  $requestData    画面からのリクエストデータ
     * @param array  $settingList    設定リスト
     * @param string $programId      プログラムID
     * @return string [L_プレビューログF].[処理ID]
     * @throws AspitDatabaseException DBエラー発生時
     */
    public function insertPreviewLogTables(string $createDateTime, array $requestData, array $settingList, string $programId): string
    {
        $criteriaList = [];
        $criteria = '';

        //・コード
        switch ($requestData['protoCodeMethod']) {
            case CodeMethod::VALUE:
                if ($this->notEmpty($requestData['protoCodeFrom'])) {
                    $criteria = $requestData['protoCodeFrom'] . '（値指定）';
                } else {
                    $criteria = '指定無し';
                }
                break;
            case CodeMethod::MULTIPLE:
                $protoCodeList = [];
                if ($this->notEmpty($requestData['protoCodeList'])) {
                    $protoCodeList = explode("\n", str_replace("\r\n", "\n", $requestData['protoCodeList']));
                }
                if ($protoCodeList) {
                    $count = count($protoCodeList);
                    $criteria = $protoCodeList[0];
                    if ($count > 1) {
                        $criteria .= ' 他' . ($count - 1) . '件';
                    }
                } else {
                    $criteria = '指定無し';
                }
                break;
            case CodeMethod::FORWARD_MATCH:
                if ($this->notEmpty($requestData['protoCodeFrom'])) {
                    $criteria = $requestData['protoCodeFrom'] . '（前方一致）';
                } else {
                    $criteria = '指定無し';
                }
                break;
            case CodeMethod::RANGE:
                if ($this->notEmpty($requestData['protoCodeFrom'])) {
                    $criteria = $requestData['protoCodeFrom'];
                    $criteria .= ' ～ ';
                    if ($this->notEmpty($requestData['protoCodeTo'])) {
                        $criteria .= $requestData['protoCodeTo'];
                    }
                } else {
                    if ($this->notEmpty($requestData['protoCodeTo'])) {
                        $criteria = ' ～ ' . $requestData['protoCodeTo'];
                    } else {
                        $criteria = '指定無し';
                    }
                }
                break;
        }
        $criteriaList[] = ['name' => 'コード', 'value' => $criteria];

        if ($settingList['名称検索可否']) {
            if ($this->notEmpty($requestData['protoName'])) {
                $criteria = $requestData['protoName'];
            } else {
                $criteria = '指定無し';
            }
            $criteriaList[] = ['name' => '名称', 'value' => $criteria];
        }


        $dao = new LPreviewLogDao($this->info);
        $shoriId = $dao->insertPreviewLog($createDateTime, $programId, '');
        $dao->insertPreviewCriteria($shoriId, $createDateTime, $criteriaList);
        return $shoriId;
    }

    /**
     * [L_プレビューログF]と[L_プレビュー検索条件F] の削除処理。
     *
     * TODO: 使用しない場合サンプルメソッドは削除すること
     *
     * プレビュー用のバッチ起動処理で通信エラー発生した際に、処理中のレコードを除去するために使用する。
     * この処理自体がエラー時用処理の為、この処理内でDBエラーが発生しても例外をthrowしない。
     *
     * @param string $shoriId [L_プレビューログF].[処理ID]
     * @return int 削除行数
     */
    public function deletePreviewLogTables(string $shoriId): int
    {
        $dao = new LPreviewLogDao($this->info);
        return $dao->deletePreviewLogAndCriteria($shoriId);
    }

    /**
     * [M_ユーザ別画面別帳票表示設定]のレコード取得処理。
     *
     * TODO: 使用しない場合サンプルメソッドは削除すること
     *
     * @return array [出力形式(ページ番号), 出力形式(出力日付), 出力形式(出力時間)]
     * @throws AspitDatabaseException
     */
    public function selectConfigurePdfData(): array
    {
        $dao = new ConfigurePdfDao($this->info);
        $result = $dao->selectData($this->getAspitSession()->workComCode(), $this->getAspitSession()->logonUserId(), $this->programId);
        return [$result['formatPage'], $result['formatDate'], $result['formatTime']];
    }
    //endregion

    //region waitPreviewメソッドでの利用を想定したサンプルメソッド
    /**
     * [L_プレビューログF].[処理ｽﾃｰﾀｽ] の取得処理。
     *
     * TODO: 使用しない場合サンプルメソッドは削除すること
     *
     * @param string $shoriId 処理ID
     * @return string [L_プレビューログF].[処理ｽﾃｰﾀｽ]
     * @throws AspitDatabaseException DBエラー発生時
     */
    public function selectPreviewStatus(string $shoriId): string
    {
        $dao = new LPreviewLogDao($this->info);
        return $dao->selectPreviewStatus($shoriId);
    }

    /**
     * [L_プレビューログF].[処理ｽﾃｰﾀｽ]が100未満だった場合に、999(異常終了)に更新する処理。
     *
     * TODO: 使用しない場合サンプルメソッドは削除すること
     *
     * プレビュー用のバッチ起動処理で起動エラーが発生した際に、処理中のレコードを異常終了にするために使用する。
     * この処理自体がエラー時用処理の為、この処理内でDBエラーが発生しても例外をthrowしない。
     *
     * @param string $shoriId [L_プレビューログF].[処理ID]
     * @return int 更新行数
     */
    public function updatePreviewLogStatus_ProcessingToFailed(string $shoriId): int
    {
        $dao = new LPreviewLogDao($this->info);
        return $dao->updatePreviewLogStatus_ProcessingToFailed($shoriId);
    }
    //endregion

    //region kickExeDownloadメソッドでの利用を想定したサンプルメソッド
    /**
     * [L_ダウンロードログF]・[L_ダウンロード検索条件F] への登録処理。
     *
     * TODO: 使用しない場合サンプルメソッドは削除すること
     *
     * @param string $createDateTime [WZ_PHPプロトタイプ用].[作成日時]
     * @param array  $requestData    画面からのリクエストデータ
     * @param array  $settingList    設定リスト
     * @param string $programId      プログラムID
     * @return string [L_ダウンロードログF].[処理ID]
     * @throws AspitDatabaseException DBエラー発生時
     */
    public function insertDownloadLogTables(string $createDateTime, array $requestData, array $settingList, string $programId): string
    {
        $criteriaList = [];
        $criteria = '';

        //・コード
        switch ($requestData['protoCodeMethod']) {
            case CodeMethod::VALUE:
                if ($this->notEmpty($requestData['protoCodeFrom'])) {
                    $criteria = $requestData['protoCodeFrom'] . '（値指定）';
                } else {
                    $criteria = '指定無し';
                }
                break;
            case CodeMethod::MULTIPLE:
                $protoCodeList = [];
                if ($this->notEmpty($requestData['protoCodeList'])) {
                    $protoCodeList = explode("\n", str_replace("\r\n", "\n", $requestData['protoCodeList']));
                }
                if ($protoCodeList) {
                    $count = count($protoCodeList);
                    $criteria = $protoCodeList[0];
                    if ($count > 1) {
                        $criteria .= ' 他' . ($count - 1) . '件';
                    }
                } else {
                    $criteria = '指定無し';
                }
                break;
            case CodeMethod::FORWARD_MATCH:
                if ($this->notEmpty($requestData['protoCodeFrom'])) {
                    $criteria = $requestData['protoCodeFrom'] . '（前方一致）';
                } else {
                    $criteria = '指定無し';
                }
                break;
            case CodeMethod::RANGE:
                if ($this->notEmpty($requestData['protoCodeFrom'])) {
                    $criteria = $requestData['protoCodeFrom'];
                    $criteria .= ' ～ ';
                    if ($this->notEmpty($requestData['protoCodeTo'])) {
                        $criteria .= $requestData['protoCodeTo'];
                    }
                } else {
                    if ($this->notEmpty($requestData['protoCodeTo'])) {
                        $criteria = ' ～ ' . $requestData['protoCodeTo'];
                    } else {
                        $criteria = '指定無し';
                    }
                }
                break;
        }
        $criteriaList[] = ['name' => 'コード', 'value' => $criteria];

        if ($settingList['名称検索可否']) {
            if ($this->notEmpty($requestData['protoName'])) {
                $criteria = $requestData['protoName'];
            } else {
                $criteria = '指定無し';
            }
            $criteriaList[] = ['name' => '名称', 'value' => $criteria];
        }


        $dao = new LDownloadLogDao($this->info);
        $shoriId = $dao->insertDownloadLog($createDateTime, $programId, '');
        $dao->insertDownloadCriteria($shoriId, $createDateTime, $criteriaList);
        return $shoriId;
    }

    /**
     * [L_ダウンロードログF]と[L_ダウンロード検索条件F] の削除処理。
     *
     * TODO: 使用しない場合サンプルメソッドは削除すること
     *
     * ダウンロード用のバッチ起動処理で通信エラー発生した際に、処理中のレコードを除去するために使用する。
     * この処理自体がエラー時用処理の為、この処理内でDBエラーが発生しても例外をthrowしない。
     *
     * @param string $shoriId [L_ダウンロードログF].[処理ID]
     * @return int 削除行数
     */
    public function deleteDownloadLogTables(string $shoriId): int
    {
        $dao = new LDownloadLogDao($this->info);
        return $dao->deleteDownloadLogAndCriteria($shoriId);
    }
    //endregion

    //region waitDownloadメソッドでの利用を想定したサンプルメソッド
    /**
     * [L_ダウンロードログF].[処理ｽﾃｰﾀｽ] の取得処理。
     *
     * TODO: 使用しない場合サンプルメソッドは削除すること
     *
     * @param string $shoriId 処理ID
     * @return string [L_ダウンロードログF].[処理ｽﾃｰﾀｽ]
     * @throws AspitDatabaseException DBエラー発生時
     */
    public function selectDownloadStatus(string $shoriId): string
    {
        $dao = new LDownloadLogDao($this->info);
        return $dao->selectDownloadStatus($shoriId);
    }

    /**
     * [L_ダウンロードログF].[処理ｽﾃｰﾀｽ]が100未満だった場合に、999(異常終了)に更新する処理。
     *
     * TODO: 使用しない場合サンプルメソッドは削除すること
     *
     * ダウンロード用のバッチ起動処理で起動エラーが発生した際に、処理中のレコードを異常終了にするために使用する。
     * この処理自体がエラー時用処理の為、この処理内でDBエラーが発生しても例外をthrowしない。
     *
     * @param string $shoriId [L_ダウンロードログF].[処理ID]
     * @return int 更新行数
     */
    public function updateDownloadLogStatus_ProcessingToFailed(string $shoriId): int
    {
        $dao = new LDownloadLogDao($this->info);
        return $dao->updateDownloadLogStatus_ProcessingToFailed($shoriId);
    }
    //endregion

    //region uploadFileメソッドでの利用を想定したサンプルメソッド
    /**
     * [L_アップロードログF] への登録処理。
     *
     * TODO: 使用しない場合サンプルメソッドは削除すること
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
     * TODO: 使用しない場合サンプルメソッドは削除すること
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

    //region waitUploadメソッドでの利用を想定したサンプルメソッド
    /**
     * [L_アップロードログF].[処理ｽﾃｰﾀｽ] の取得処理。
     *
     * TODO: 使用しない場合サンプルメソッドは削除すること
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
     * TODO: 使用しない場合サンプルメソッドは削除すること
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

    //region loadHistoryLayerメソッドでの利用を想定したサンプルメソッド
    /**
     * [L_ダウンロードログF] の取得処理。
     *
     * TODO: 使用しない場合サンプルメソッドは削除すること
     *
     * @param string $fcmode   FCMode
     * @param int    $keepDays 表示日数
     * @return array [L_ダウンロードログF]の２次元配列
     * @throws AspitDatabaseException DBエラー発生時
     */
    public function selectDownloadLog(string $fcmode, int $keepDays): array
    {
        $dao = new LDownloadLogDao($this->info);
        return $dao->selectListOfDownloadLog($fcmode, $this->programId, $keepDays);
    }

    /**
     * [L_ダウンロード検索条件F] の取得処理（ダウンロード実行履歴の検索条件の取得）。
     *
     * TODO: 使用しない場合サンプルメソッドは削除すること
     *
     * @param string $fcmode   FCMode
     * @param int    $keepDays 表示日数
     * @return array ３次元配列（ [ 処理ID =>[L_ダウンロード検索条件F]の２次元配列 ] という構造）
     * @throws AspitDatabaseException DBエラー発生時
     */
    public function selectDownloadCriteria(string $fcmode, int $keepDays): array
    {
        $dao = new LDownloadLogDao($this->info);
        return $dao->selectListOfDownloadCriteria($fcmode, $this->programId, $keepDays);
    }

    /**
     * [L_アップロードログF] の取得処理。
     *
     * TODO: 使用しない場合サンプルメソッドは削除すること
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
     * [L_プレビューログF] の取得処理。
     *
     * TODO: 使用しない場合サンプルメソッドは削除すること
     *
     * @param string $fcmode   FCMode
     * @param int    $keepDays 表示日数
     * @return array [L_プレビューログF]の２次元配列
     * @throws AspitDatabaseException DBエラー発生時
     */
    public function selectPreviewLog(string $fcmode, int $keepDays): array
    {
        $dao = new LPreviewLogDao($this->info);
        return $dao->selectListOfPreviewLog($fcmode, $this->programId, $keepDays);
    }

    /**
     * [L_プレビュー検索条件F] の取得処理（プレビュー実行履歴の検索条件の取得）。
     *
     * TODO: 使用しない場合サンプルメソッドは削除すること
     *
     * @param string $fcmode   FCMode
     * @param int    $keepDays 表示日数
     * @return array ３次元配列（ [ 処理ID =>[L_プレビュー検索条件F]の２次元配列 ] という構造）
     * @throws AspitDatabaseException DBエラー発生時
     */
    public function selectPreviewCriteria(string $fcmode, int $keepDays): array
    {
        $dao = new LPreviewLogDao($this->info);
        return $dao->selectListOfPreviewCriteria($fcmode, $this->programId, $keepDays);
    }

    /**
     * [L_ダウンロードログF] の取得処理（ダウンロードファイルパスの取得）。
     *
     * TODO: 使用しない場合サンプルメソッドは削除すること
     *
     * @param string $shoriId   処理ID
     * @param string $fcmode    FCMode
     * @param string $programId プログラムID
     * @return array [ダウンロード指定用のファイル名, ダウンロードさせるファイルのパス]
     * @throws AspitDatabaseException DBエラー発生時
     * @throws AspitNoRecordException レコード無し時
     */
    public function selectDownloadFileInfo(string $shoriId, string $fcmode, string $programId): array
    {
        $dao = new LDownloadLogDao($this->info);
        return $dao->selectDownloadFilePaths($shoriId, $fcmode, $programId);
    }

    /**
     * [L_アップロードログF] の取得処理（ダウンロードファイルパスの取得）。
     *
     * TODO: 使用しない場合サンプルメソッドは削除すること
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
     * TODO: 使用しない場合サンプルメソッドは削除すること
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
        $stmt->bindIntValue('kigyoCode', $aspitSession->workComCode());
        //１次元配列取得用
        $fileInfo = $stmt->selectFirstRow();
        $fileName = 'err_' . $fileInfo['ファイル名'];
        $filePath = $fileInfo['エラーファイルパス'];
        return [$fileName, $filePath];
    }
    //endregion
}
