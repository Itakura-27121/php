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
use App\Common\Enum\UserType;
use App\Common\Exception\AspitDatabaseException;
use App\Common\Exception\AspitDatabaseUnexpectedException;
use App\Common\Exception\AspitException;
use App\Common\Exception\AspitNoRecordException;
use App\Common\Item\AspitItem;
use App\Common\Item\PagingItem;
use App\Controller\Food\Api\Dao\SelectboxTenpoDao;


/**
 * 「商品情報登録依頼」画面のDAOクラス。
 *
 * @category DataAccessObject
 * @version  Rev 23.8.10  V2A9-98 食の安心情報サービス リニューアル 新規作成 by 村山
 * @version  Rev 24.10.30 V2A9-1136 食の安心　商品情報登録の承認依頼メールについて by 川村
 */
class Fmf051Dao extends BaseAspitFoodDao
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

        if ($this->getAspitSession()->workUserType() === UserType::SHIIRE) {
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

    //region 取引先連絡先マスタチェック(企業)
    /**
     * [FD_ﾒｰﾙ送信ﾘｽﾄ]に存在する食材の仕入先 かつ [M_取引先連絡先]に存在しない仕入先の取得処理。
     *
     * 企業ログイン時のみ使用するメソッド
     *
     * @return array 仕入先リスト
     * @throws AspitDatabaseException DBエラー発生時
     */
    public function selectNotExistTorihikisakiMaster(): array
    {
        //SQL構築
        $sql = <<<SQL
SELECT
[M_仕入先].[仕入先CD]
, [M_仕入先].[仕入先名称]
FROM [M_仕入先] WITH (NOLOCK)
WHERE [M_仕入先].[仕入先CD] IN (
    SELECT [FD_ﾒｰﾙ送信ﾘｽﾄ].[業者CD]
    FROM [FD_ﾒｰﾙ送信ﾘｽﾄ] WITH (NOLOCK)
    WHERE [FD_ﾒｰﾙ送信ﾘｽﾄ].[企業CD] = :workComCode
    AND [FD_ﾒｰﾙ送信ﾘｽﾄ].[送信ﾌﾗｸﾞ] = '0'
    AND NOT EXISTS (
        SELECT *
        FROM [M_取引先連絡先] WITH (NOLOCK)
        WHERE [利用者区分] = 3
        AND [FD_ﾒｰﾙ送信ﾘｽﾄ].[企業CD] = [M_取引先連絡先].[企業CD]
        AND [FD_ﾒｰﾙ送信ﾘｽﾄ].[業者CD] = [M_取引先連絡先].[取引先CD]
    )
    GROUP BY [FD_ﾒｰﾙ送信ﾘｽﾄ].[業者CD]
)
ORDER BY [M_仕入先].[仕入先CD]
SQL;

        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindIntValue('workComCode', $this->getAspitSession()->workComCode());
        //複数項目取得
        return $stmt->selectArrayData();
    }
    //endregion

    //region 取引先連絡先マスタ存在チェック(仕入先)

    /**
     * ログイン仕入先に取引先連絡先マスタのデータが存在するかのチェック。
     *
     * 仕入先ログイン時のみ使用するメソッド
     *
     * @return bool true: 存在する false: 存在しない
     * @throws AspitDatabaseException DBエラー発生時
     */
    public function selectExistTorihikisakiMaster(): bool
    {
        //SQL構築
        $sql = <<<SQL
SELECT *
FROM [M_取引先連絡先] WITH(NOLOCK)
WHERE [利用者区分] = 2
AND [企業CD] = :workComCode
SQL;
        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindIntValue('workComCode', $this->getAspitSession()->workComCode());
        return $stmt->selectExistData();
    }
    //endregion

    //region メール定型文IDの取得

    /**
     * メール定型文IDの取得処理。['定型文ID' => '定型文の設定名']
     *
     * @return array メール定型文リスト
     * @throws AspitDatabaseException DBエラー発生時
     */
    public function selectPhraseNumberList(): array
    {
        //SQL構築
        $sql = <<<SQL
SELECT
    [定型文ID]
    , '定型文' + CAST([定型文ID] AS VARCHAR) AS [定型文表示名]
FROM
    [M_FDBﾒｰﾙ送信定型文] WITH (NOLOCK)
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

    //region メール定型文IDの取得

    /**
     * メール定型文の取得処理。['定型文ID' => '定型文']
     *
     * @return array メール定型文リスト
     * @throws AspitDatabaseException DBエラー発生時
     */
    public function selectPhraseTextList(): array
    {
        //SQL構築
        $sql = <<<SQL
SELECT
    [定型文ID]
    , [定型文]
FROM
    [M_FDBﾒｰﾙ送信定型文] WITH (NOLOCK)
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

    //region [WM_商品情報登録依頼食材一覧]の操作
    /**
     * ワークテーブル登録処理。
     *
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
        //M_業者企業食材のサブクエリを取得
        $subQueryM_gyoshaKigyoShokuzai = $this->createSubQueryM_gyoshaKigyoShokuzai($criteria);
        //INSERT実行
        if ($this->getAspitSession()->workUserType() === UserType::HONBU) {
            $rowCount = $this->insertWorkByCriteria_kigyo($createDateTime, $criteria, $subQueryM_gyoshaKigyoShokuzai);
        } else {
            //M_仕入先自社管理食材のサブクエリを取得
            $subQueryJishaKanriShokuzai = $this->createSubQueryShiiresakiJishaKanriShokuzai($criteria);
            $rowCount = $this->insertWorkByCriteria_shiiresaki($createDateTime, $criteria,
                $criteria['shokuzaiKubun'] === '1' ? $subQueryM_gyoshaKigyoShokuzai
                    : $subQueryJishaKanriShokuzai);
        }
        //行番号の更新
        $this->updateWorkRowNumber($createDateTime);
        return $rowCount;
    }

    //region ワークテーブル事前削除

    /**
     * ワークテーブル事前削除
     *
     *
     * @param string $createDateTime 作成日時
     * @throws AspitDatabaseException DBエラー発生時
     */
    private function deleteWorkTable(string $createDateTime)
    {
        //SQL構築
        $sql = <<<SQL
DELETE FROM [WM_商品情報登録依頼食材一覧]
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

    //region ワークテーブル登録処理のサブクエリ作成(M_業者企業食材)
    /**
     * ワークテーブル登録処理のサブクエリ作成(M_業者企業食材)。
     *
     * @param array $criteria 画面検索条件
     * @return array [SQL, パラメータリスト]
     * @throws
     */
    private function createSubQueryM_gyoshaKigyoShokuzai(array $criteria): array
    {

        if ($this->getAspitSession()->workUserType() === UserType::HONBU) {
            //企業ログイン時のサブクエリ
            $sql = <<<SQL
SELECT
    [M_仕入先].[仕入先略称] AS [仕入先名称]
    , [M_業者企業食材].[業者食材CD] AS [業者食材CD]
    , [M_業者企業食材].[業者食材名称] AS [業者食材名称]
    , MAX([FD_ﾒｰﾙ送信ﾘｽﾄ].[送信ﾌﾗｸﾞ]) AS [送信ﾌﾗｸﾞ]
    , [M_業者企業食材].[業者CD] AS [業者CD]
    , [M_業者企業食材].[企業CD] AS [企業CD]
    , 1 AS [食材区分]
FROM
    [M_業者企業食材] WITH (NOLOCK)
    INNER JOIN [M_仕入先] WITH (NOLOCK)
        ON [M_業者企業食材].[業者CD] = [M_仕入先].[仕入先CD]
    LEFT JOIN (
        SELECT
            :wk_ComCD_1 AS [企業CD]
            , [M_FDB商品関連].[業者CD]
            , [M_FDB商品関連].[業者食材CD]
            , CASE
                WHEN [M_FDB商品関連].[FDBFLG] = 0
                    THEN [M_FDB商品関連].[業者CD]
                ELSE 0
                END AS [商品情報業者CD]
            , [M_FDB商品関連].[メーカーコード]
            , [M_FDB商品関連].[メーカープライベートコード]
            , [M_FDB商品関連].[共通商品コード]
        FROM
            [M_FDB商品関連] WITH (NOLOCK)
        WHERE
            EXISTS (
                SELECT
                    *
                FROM
                    [M_FDB商品関連] WK_TBL WITH (NOLOCK)
                WHERE
                    [M_FDB商品関連].[業者CD] = WK_TBL.[業者CD]
                    AND [M_FDB商品関連].[業者食材CD] = WK_TBL.[業者食材CD]
                    AND (WK_TBL.[企業CD] = :wk_ComCD_2 OR WK_TBL.[企業CD] = 0)
                HAVING
                    [M_FDB商品関連].[企業CD] = MAX(WK_TBL.[企業CD])
            )
    ) [M_FDB商品関連]
        ON [M_業者企業食材].[企業CD] = [M_FDB商品関連].[企業CD]
        AND [M_業者企業食材].[業者CD] = [M_FDB商品関連].[業者CD]
        AND [M_業者企業食材].[業者食材CD] = [M_FDB商品関連].[業者食材CD]
    LEFT JOIN [FD_ﾒｰﾙ送信ﾘｽﾄ] WITH (NOLOCK)
        ON [FD_ﾒｰﾙ送信ﾘｽﾄ].[企業CD] = [M_業者企業食材].[企業CD]
        AND [FD_ﾒｰﾙ送信ﾘｽﾄ].[新規ﾌﾗｸﾞ] = 0
        AND [FD_ﾒｰﾙ送信ﾘｽﾄ].[業者CD] = [M_業者企業食材].[業者CD]
        AND [FD_ﾒｰﾙ送信ﾘｽﾄ].[業者食材CD] = [M_業者企業食材].[業者食材CD]
    LEFT JOIN [M_企業食材] WITH (NOLOCK)
        ON [M_業者企業食材].[企業CD] = [M_企業食材].[企業CD]
        AND [M_業者企業食材].[業者食材CD] = [M_企業食材].[企業食材CD]
WHERE
    'WHERE句置換1' = 'WHERE句置換1'
GROUP BY
    [M_業者企業食材].[業者食材CD]
    , [M_業者企業食材].[業者食材名称]
    , [M_仕入先].[仕入先略称]
    , [M_業者企業食材].[業者CD]
    , [FD_ﾒｰﾙ送信ﾘｽﾄ].[新規ﾌﾗｸﾞ]
    , [M_業者企業食材].[企業CD]
SQL;
        } else {
            // 仕入先ログイン時のサブクエリ
            $sql = <<<SQL
SELECT
    [M_業者企業食材].[業者食材CD] AS [業者食材CD]
    , [M_業者企業食材].[業者食材名称] AS [業者食材名称]
    , MAX([FD_ﾒｰﾙ送信ﾘｽﾄ_仕入先].[送信ﾌﾗｸﾞ]) AS [送信ﾌﾗｸﾞ]
    , [M_業者企業食材].[業者CD] AS [業者CD]
    , [M_業者企業食材].[JANCD] AS [JANCD]
    , 1 AS [食材区分]
FROM
    [M_業者企業食材] WITH (NOLOCK)
    LEFT JOIN [M_FDB商品関連] WITH (NOLOCK)
        ON [M_業者企業食材].[企業CD] = [M_FDB商品関連].[企業CD]
        AND [M_業者企業食材].[業者CD] = [M_FDB商品関連].[業者CD]
        AND [M_業者企業食材].[業者食材CD] = [M_FDB商品関連].[業者食材CD]
    LEFT JOIN [FD_ﾒｰﾙ送信ﾘｽﾄ_仕入先] WITH (NOLOCK)
        ON [FD_ﾒｰﾙ送信ﾘｽﾄ_仕入先].[業者CD] = [M_業者企業食材].[業者CD]
        AND [FD_ﾒｰﾙ送信ﾘｽﾄ_仕入先].[新規ﾌﾗｸﾞ] = '0'
        AND [FD_ﾒｰﾙ送信ﾘｽﾄ_仕入先].[ﾒｰｶｰCD] = :makerCode_gyoshaKigyoShokuzai
        AND [FD_ﾒｰﾙ送信ﾘｽﾄ_仕入先].[業者食材CD] = [M_業者企業食材].[業者食材CD]
WHERE
    'WHERE句置換1' = 'WHERE句置換1'
GROUP BY
    [M_業者企業食材].[業者食材CD]
    , [M_業者企業食材].[業者食材名称]
    , [FD_ﾒｰﾙ送信ﾘｽﾄ_仕入先].[新規ﾌﾗｸﾞ]
    , [M_業者企業食材].[業者CD]
    , [M_業者企業食材].[JANCD]
SQL;
        }

        $parameterInfoList = new ParameterInfoList();

        //--------------------
        // ログオン企業コード
        //--------------------
        if ($this->getAspitSession()->workUserType() === UserType::HONBU) {
            $where_shokuzai = " [M_業者企業食材].[企業CD] = :kigyoCode_subQuery1";
            $parameterInfoList->addIntValue('wk_ComCD_1', $this->getAspitSession()->workComCode());
            $parameterInfoList->addIntValue('wk_ComCD_2', $this->getAspitSession()->workComCode());
        } else {
            $where_shokuzai = " [M_業者企業食材].[業者CD] = :kigyoCode_subQuery1";
            $where_shokuzai .= " AND [M_業者企業食材].[JANCD] <> ''";
            $parameterInfoList->addIntValue('makerCode_gyoshaKigyoShokuzai', $criteria['maker']);
        }
        $parameterInfoList->addIntValue('kigyoCode_subQuery1', $this->getAspitSession()->workComCode());

        //--------------------
        // 仕入先コード
        //--------------------

        if ($this->getAspitSession()->workUserType() === UserType::HONBU) {
            if ($criteria['shiiresaki'] !== "0") {
                $where_shokuzai .= ' AND [M_業者企業食材].[業者CD] = :shiiresakiCode';
                $parameterInfoList->addIntValue('shiiresakiCode', $criteria['shiiresaki']);
            }
        } else {
            if ($criteria['kigyo'] !== "0") {
                $where_shokuzai .= ' AND [M_業者企業食材].[企業CD] = :kigyoCode';
                $parameterInfoList->addIntValue('kigyoCode', $criteria['kigyo']);
            }
        }

        //--------------------
        // 大分類名称
        //--------------------
        if ($this->getAspitSession()->workUserType() === UserType::HONBU && $criteria['daibunrui'] !== '0') {
            $where_shokuzai .= ' AND [M_企業食材].[大分類CD] = :daibunruiCode';
            $parameterInfoList->addIntValue('daibunruiCode', $criteria['daibunrui']);
        }

        //--------------------
        // 食材コード
        //--------------------
        $shokuzaiCodeList = [];
        if ($this->getAspitSession()->workUserType() === UserType::HONBU) {
            $codeName = "[企業食材CD]";
            $shokuzaiName = "[企業食材名称]";
        } else {
            $codeName = "[業者食材CD]";
            $shokuzaiName = "[業者食材名称]";
        }

        switch ($criteria['shokuzaiCodeMethod']) {
            case CodeMethod::VALUE:
                if ($this->notEmpty($criteria['shokuzaiCodeFrom'])) {
                    $where_shokuzai .= ' AND [M_業者企業食材].' . $codeName . ' = :shokuzaiCodeFrom';
                    $parameterInfoList->addStrValue('shokuzaiCodeFrom', $criteria['shokuzaiCodeFrom']);
                }
                break;
            case CodeMethod::MULTIPLE:
                if ($this->notEmpty($criteria['shokuzaiCodeList'])) {
                    $shokuzaiCodeList = explode("\n", str_replace("\r\n", "\n", $criteria['shokuzaiCodeList']));
                }
                if ($shokuzaiCodeList) {
                    $parameterList = [];
                    for ($idx = 0; $idx < count($shokuzaiCodeList); $idx++) {
                        $parameter = 'shokuzaiCode_' . str_pad((string)$idx, 3, '0', STR_PAD_LEFT);
                        $parameterList[] = ':' . $parameter;
                        $parameterInfoList->addStrValue($parameter, $shokuzaiCodeList[$idx]);
                    }
                    $where_shokuzai .= ' AND [M_業者企業食材].' . $codeName . ' IN (' . implode(',', $parameterList) . ')';
                }
                break;
            case CodeMethod::FORWARD_MATCH:
                if ($this->notEmpty($criteria['shokuzaiCodeFrom'])) {
                    $where_shokuzai .= ' AND [M_業者企業食材].' . $codeName . ' LIKE :shokuzaiCodeLike';
                    $shokuzaiCodeLike = $this->formatToForwardMatch($criteria['shokuzaiCodeFrom']);
                    $parameterInfoList->addStrValue('shokuzaiCodeLike', $shokuzaiCodeLike);
                }
                break;
            case CodeMethod::RANGE:
                if ($this->notEmpty($criteria['shokuzaiCodeFrom'])) {
                    $where_shokuzai .= ' AND [M_業者企業食材].' . $codeName . ' >= :shokuzaiCodeFrom';
                    $parameterInfoList->addStrValue('shokuzaiCodeFrom', $criteria['shokuzaiCodeFrom']);
                }
                if ($this->notEmpty($criteria['shokuzaiCodeTo'])) {
                    $where_shokuzai .= ' AND [M_業者企業食材].' . $codeName . ' <= :shokuzaiCodeTo';
                    $parameterInfoList->addStrValue('shokuzaiCodeTo', $criteria['shokuzaiCodeTo']);
                }
                break;
        }

        //--------------------
        // 食材名称
        //--------------------

        //改行・全角空白を半角空白に変換後、半角空白で分割
        $shokuzaiNameList = array_filter(explode(" ", str_replace("　", " ", str_replace("\n", " ", str_replace("\r\n", "\n", $criteria['shokuzaiName'])))), function ($var) {
            return $this->notEmpty($var);
        });
        if ($shokuzaiNameList) {
            $where_shokuzai .= ' AND (';
            if ($criteria['shokuzaiNameCondition'] === '0') {
                // 全て含む
                foreach ($shokuzaiNameList as $key => $name) {
                    $where_shokuzai .= $key !== 0 ? ' AND' : '';
                    $where_shokuzai .= ' [M_業者企業食材].' . $shokuzaiName . ' LIKE :shokuzaiName_' . $key;
                    $name = $this->formatToFuzzySearch($name);
                    $parameterInfoList->addStrValue('shokuzaiName_' . $key, $name);
                }
            } else {
                // いずれかを含む
                foreach ($shokuzaiNameList as $key => $name) {
                    $where_shokuzai .= $key !== 0 ? ' OR' : '';
                    $where_shokuzai .= ' [M_業者企業食材].' . $shokuzaiName . ' LIKE :shokuzaiName_' . $key;
                    $name = $this->formatToFuzzySearch($name);
                    $parameterInfoList->addStrValue('shokuzaiName_' . $key, $name);
                }
            }
            $where_shokuzai .= ' )';
        }

        //--------------------
        // JANコード
        //--------------------
        $JANCodeList = [];
        switch ($criteria['JANCodeMethod']) {
            case CodeMethod::VALUE:
                if ($this->notEmpty($criteria['JANCodeFrom'])) {
                    $where_shokuzai .= ' AND [M_業者企業食材].[JANCD] = :JANCodeFrom_gyoshaKigyo';
                    $parameterInfoList->addStrValue('JANCodeFrom_gyoshaKigyo', $criteria['JANCodeFrom']);
                }
                break;
            case CodeMethod::MULTIPLE:
                if ($this->notEmpty($criteria['JANCodeList'])) {
                    $JANCodeList = explode("\n", str_replace("\r\n", "\n", $criteria['JANCodeList']));
                }
                if ($JANCodeList) {
                    $parameterList = [];
                    for ($idx = 0; $idx < count($JANCodeList); $idx++) {
                        $parameter = 'JANCode_gyoshaKigyo_' . str_pad((string)$idx, 3, '0', STR_PAD_LEFT);
                        $parameterList[] = ':' . $parameter;
                        $parameterInfoList->addStrValue($parameter, $JANCodeList[$idx]);
                    }
                    $where_shokuzai .= ' AND [M_業者企業食材].[JANCD] IN (' . implode(',', $parameterList) . ')';
                }
                break;
            case CodeMethod::FORWARD_MATCH:
                if ($this->notEmpty($criteria['JANCodeFrom'])) {
                    $where_shokuzai .= ' AND [M_業者企業食材].[JANCD] LIKE :JANCodeLike_gyoshaKigyo';
                    $JANCodeLike = $this->formatToForwardMatch($criteria['JANCodeFrom']);
                    $parameterInfoList->addStrValue('JANCodeLike_gyoshaKigyo', $JANCodeLike);
                }
                break;
            case CodeMethod::RANGE:
                if ($this->notEmpty($criteria['JANCodeFrom'])) {
                    $where_shokuzai .= ' AND [M_業者企業食材].[JANCD] >= :JANCodeFrom_gyoshaKigyo';
                    $parameterInfoList->addStrValue('JANCodeFrom_gyoshaKigyo', $criteria['JANCodeFrom']);
                }
                if ($this->notEmpty($criteria['JANCodeTo'])) {
                    $where_shokuzai .= ' AND [M_業者企業食材].[JANCD] <= :JANCodeTo_gyoshaKigyo';
                    $parameterInfoList->addStrValue('JANCodeTo_gyoshaKigyo', $criteria['JANCodeTo']);
                }
                break;
        }

        //--------------------
        // 商品関連有無
        //--------------------

        switch ($criteria['relationShohinKbn']) {
            case "0":
                $where_shokuzai .= ' AND [M_FDB商品関連].[企業CD] IS NOT NULL';
                $where_shokuzai .= ' AND [M_業者企業食材].[商品情報管理区分] = 0';
                break;
            case "1":
                $where_shokuzai .= ' AND [M_FDB商品関連].[企業CD] IS NULL';
                break;
            case "2":
                break;
        }

        //--------------------
        // 取扱食材基準日
        //--------------------

        if ($this->notEmpty($criteria['dateHandlingBaseDate'])) {
            $where_shokuzai .= " AND IsNull([M_業者企業食材].[取扱開始日],'0000/00/00') <= :handlingBaseDate_1";
            $where_shokuzai .= " AND IsNull([M_業者企業食材].[取扱終了日],'9999/99/99') >= :handlingBaseDate_2";
            $parameterInfoList->addStrValue('handlingBaseDate_1', $criteria['dateHandlingBaseDate']);
            $parameterInfoList->addStrValue('handlingBaseDate_2', $criteria['dateHandlingBaseDate']);
        }

        //--------------------
        // 仕入実績期間
        //--------------------

        if ($this->getAspitSession()->workUserType() === UserType::HONBU) {

            if ($this->notEmpty($criteria['dateShiireBaseDateFrom']) || $this->notEmpty($criteria['dateShiireBaseDateTo'])) {

                $where_shokuzai .= " AND EXISTS (";
                $where_shokuzai .= <<<PARTS
    SELECT
        *
    FROM
        [S_仕入伝票HF] WITH (NOLOCK)
        LEFT JOIN [S_仕入伝票MF] WITH (NOLOCK)
            ON [S_仕入伝票MF].[企業CD] = [S_仕入伝票HF].[企業CD]
            AND [S_仕入伝票MF].[企業伝票番号] = [S_仕入伝票HF].[企業伝票番号]
        INNER JOIN [M_店舗] WITH (NOLOCK)
            ON [M_店舗].[企業CD] = [S_仕入伝票HF].[企業CD]
            AND [M_店舗].[店舗CD] = [S_仕入伝票HF].[店舗CD]
        LEFT JOIN [M_部門] WITH (NOLOCK)
            ON [M_部門].[企業CD] = [S_仕入伝票HF].[企業CD]
            AND [M_部門].[店舗CD] = [S_仕入伝票HF].[店舗CD]
            AND [M_部門].[部門CD] = [S_仕入伝票HF].[部門CD]
PARTS;
                $where_shokuzai .= " WHERE [S_仕入伝票HF].[企業CD] = [M_業者企業食材].[企業CD]";

                if ($criteria['shiireAchievementsKbn'] === "0") {
                    $where_shokuzai .= " AND [S_仕入伝票HF].[精算仕入日] = :dateShiireBaseDateFrom";
                    $parameterInfoList->addStrValue('dateShiireBaseDateFrom', $criteria['dateShiireBaseDateFrom']);
                } else {
                    $where_shokuzai .= " AND [S_仕入伝票HF].[精算仕入日] >= :dateShiireBaseDateFrom";
                    $where_shokuzai .= " AND [S_仕入伝票HF].[精算仕入日] <= :dateShiireBaseDateTo";
                    $parameterInfoList->addStrValue('dateShiireBaseDateFrom', $criteria['dateShiireBaseDateFrom']);
                    $parameterInfoList->addStrValue('dateShiireBaseDateTo', $criteria['dateShiireBaseDateTo']);
                }

                // 業態コードの絞込
                if (isset($criteria['gyotai']) && !in_array('0', $criteria['gyotai'])) {
                    $gyotaiList = $criteria['gyotai'];
                    if ($gyotaiList) {
                        $parameterList = [];
                        for ($idx = 0; $idx < count($gyotaiList); $idx++) {
                            $parameter = 'gyotai_' . str_pad((string)$idx, 3, '0', STR_PAD_LEFT);
                            $parameterList[] = ':' . $parameter;
                            $parameterInfoList->addIntValue($parameter, $gyotaiList[$idx]);
                        }
                        $where_shokuzai .= ' AND [M_店舗].[業態CD] IN (' . implode(',', $parameterList) . ')';
                    }
                }

                // 地区コードの絞込
                if (isset($criteria['chiku']) && !in_array('0', $criteria['chiku'])) {
                    $chikuList = $criteria['chiku'];
                    if ($chikuList) {
                        $parameterList = [];
                        for ($idx = 0; $idx < count($chikuList); $idx++) {
                            $parameter = 'chiku_' . str_pad((string)$idx, 3, '0', STR_PAD_LEFT);
                            $parameterList[] = ':' . $parameter;
                            $parameterInfoList->addIntValue($parameter, $chikuList[$idx]);
                        }
                        $where_shokuzai .= ' AND [M_店舗].[地区CD] IN (' . implode(',', $parameterList) . ')';
                    }
                }

                // 店舗コードの絞込
                if (isset($criteria['tenpo']) && !in_array('0', $criteria['tenpo'])) {
                    $tenpoList = $criteria['tenpo'];
                    if ($tenpoList) {
                        $parameterList = [];
                        for ($idx = 0; $idx < count($tenpoList); $idx++) {
                            $parameter = 'tenpo_' . str_pad((string)$idx, 3, '0', STR_PAD_LEFT);
                            $parameterList[] = ':' . $parameter;
                            $parameterInfoList->addIntValue($parameter, $tenpoList[$idx]);
                        }
                        $where_shokuzai .= ' AND [M_店舗].[店舗CD] IN (' . implode(',', $parameterList) . ')';
                    }
                }

                // 部門コードの絞込
                if (isset($criteria['bumon']) && !in_array('0', $criteria['bumon'])) {
                    $bumonList = $criteria['bumon'];
                    if ($bumonList) {
                        $parameterList = [];
                        for ($idx = 0; $idx < count($bumonList); $idx++) {
                            $parameter = 'bumon_' . str_pad((string)$idx, 3, '0', STR_PAD_LEFT);
                            $parameterList[] = ':' . $parameter;
                            $parameterInfoList->addStrValue($parameter, $bumonList[$idx]);
                        }
                        $where_shokuzai .= " AND Right(('0000' + Convert(Varchar, [M_部門].[部門CD])), 4) + [M_部門].[部門名称] IN (" . implode(',', $parameterList) . ')';
                    }
                }

                $where_shokuzai .= " AND [S_仕入伝票HF].[仕入先CD]   = [M_業者企業食材].[業者CD]";
                $where_shokuzai .= " AND [S_仕入伝票MF].[業者食材CD] = [M_業者企業食材].[業者食材CD]";
                $where_shokuzai .= " AND [S_仕入伝票MF].[仕入数量] <> 0 )";
            }
        }

        // M_業者企業食材テーブルのWHERE句置き換え
        $sql = str_replace("'WHERE句置換1' = 'WHERE句置換1'", $where_shokuzai, $sql);

        return [$sql, $parameterInfoList];
    }
    //endregion

    //region 検索条件指定によるワークテーブル登録処理（企業ログイン時）
    /**
     * 検索条件指定によるワークテーブル登録処理（企業ログイン時）。
     *
     * @param string $createDateTime                作成日時
     * @param array  $criteria                      検索条件（画面からのリクエストデータ）
     * @param array  $subQueryM_gyoshaKigyoShokuzai M_業者企業食材のサブクエリ
     * @return int INSERT件数
     * @throws AspitDatabaseException DBエラー発生時
     */
    private function insertWorkByCriteria_kigyo(string $createDateTime, array $criteria, array $subQueryM_gyoshaKigyoShokuzai): int
    {
        //SQL構築
        $sql = <<<SQL
INSERT INTO [WM_商品情報登録依頼食材一覧]
([作成日時]
,[AspitID]
,[利用者区分]
,[企業CD]
,[依頼先CD]
,[仕入先食材CD]
,[仕入先食材名称]
,[依頼先名称]
,[ﾒｰﾙ送信済ﾌﾗｸﾞ]
,[追加ﾎﾞﾀﾝ表示ﾌﾗｸﾞ]
,[取引先連絡先存在ﾌﾗｸﾞ]
,[食材区分]
)
SELECT
      :createDateTime AS [作成日時]
    , :aspitId AS [AspitID]
    , 3 AS [利用者区分]
    , TMP.[企業CD] AS [企業CD]
    , TMP.[業者CD] AS [依頼先CD]
    , TMP.[業者食材CD] AS [仕入先食材CD]
    , TMP.[業者食材名称] AS [仕入先食材名称]
    , TMP.[仕入先名称] AS [依頼先名称]
    , CASE TMP.[送信ﾌﾗｸﾞ]
        WHEN 1 THEN 1
        WHEN 2 THEN 1
        ELSE 0
        END AS [ﾒｰﾙ送信済ﾌﾗｸﾞ]
    , CASE
        WHEN TMP_送信待ちﾘｽﾄ.[業者CD] IS NULL
            THEN 1
        ELSE 0
        END AS [追加ﾎﾞﾀﾝ表示ﾌﾗｸﾞ]
    , CASE
        WHEN TMP_取引先連絡先.[企業CD] IS NOT NULL
            THEN 1
        ELSE 0
        END AS [取引先連絡先存在ﾌﾗｸﾞ]
    , [食材区分]
FROM
    (
        SELECT 0 AS [仕入先名称],0 AS [業者食材CD],0 AS [業者食材名称],0 AS [送信ﾌﾗｸﾞ],0 AS [業者CD],0 AS [企業CD],0 AS [食材区分]
        UNION SELECT 1 AS [仕入先名称],1 AS [業者食材CD],1 AS [業者食材名称],1 AS [送信ﾌﾗｸﾞ],1 AS [業者CD],1 AS [企業CD],1 AS [食材区分]
    ) AS TMP
    LEFT JOIN (
        SELECT
            [企業CD]
            , [業者CD]
            , [業者食材CD]
        FROM
            [FD_ﾒｰﾙ送信ﾘｽﾄ] WITH (NOLOCK)
        WHERE
            [ﾕｰｻﾞID] = :logonUserId_tmp
            AND [送信ﾌﾗｸﾞ] = 0
            AND [企業CD] = :kigyoCode_joinTable
    ) AS TMP_送信待ちﾘｽﾄ
        ON TMP_送信待ちﾘｽﾄ.[業者CD] = TMP.[業者CD]
        AND TMP_送信待ちﾘｽﾄ.[業者CD] = TMP.[業者CD]
        AND TMP_送信待ちﾘｽﾄ.[業者食材CD] = TMP.[業者食材CD]
    LEFT JOIN (
        SELECT
            [利用者区分]
            , [企業CD]
            , [取引先CD]
        FROM
            [M_取引先連絡先] WITH (NOLOCK)
        WHERE
            [利用者区分] = 3
        GROUP BY
            [利用者区分]
            , [企業CD]
            , [取引先CD]
    ) AS TMP_取引先連絡先
        ON TMP_取引先連絡先.[企業CD] = TMP.[企業CD]
        AND TMP_取引先連絡先.[取引先CD] = TMP.[業者CD]
    WHERE
        'WHERE句置換2' = 'WHERE句置換2'
    ORDER BY
        TMP.[業者食材CD]
        , TMP.[業者食材名称]
SQL;

        $parameterInfoList = new ParameterInfoList();
        $parameterInfoList->addStrValue('createDateTime', $createDateTime);
        $parameterInfoList->addStrValue('aspitId', $this->getAspitID());
        $parameterInfoList->addStrValue('logonUserId_tmp', $this->getAspitSession()->logonUserId());

        //--------------------
        // ログオン企業コード
        //--------------------
        $parameterInfoList->addIntValue('kigyoCode_joinTable', $this->getAspitSession()->workComCode());

        //--------------------
        // FD_ﾒｰﾙ送信ﾘｽﾄ
        //--------------------
        $search = 'UNION SELECT 1 AS [仕入先名称],1 AS [業者食材CD],1 AS [業者食材名称],1 AS [送信ﾌﾗｸﾞ],1 AS [業者CD],1 AS [企業CD],1 AS [食材区分]';
        if ($criteria['relationShohinKbn'] !== '0') {
            $subQueryMailList = <<<SQL
SELECT
    [FD_ﾒｰﾙ送信ﾘｽﾄ].[業者名称] AS [仕入先名称]
    , [FD_ﾒｰﾙ送信ﾘｽﾄ].[業者食材CD] AS [業者食材CD]
    , [FD_ﾒｰﾙ送信ﾘｽﾄ].[業者食材名称] AS [業者食材名称]
    , MAX([FD_ﾒｰﾙ送信ﾘｽﾄ].[送信ﾌﾗｸﾞ]) AS [送信ﾌﾗｸﾞ]
    , [FD_ﾒｰﾙ送信ﾘｽﾄ].[業者CD] AS [業者CD]
    , [FD_ﾒｰﾙ送信ﾘｽﾄ].[企業CD] AS [企業CD]
    , 0 AS [食材区分]
FROM
    [FD_ﾒｰﾙ送信ﾘｽﾄ] WITH (NOLOCK)
    INNER JOIN [M_仕入先] WITH (NOLOCK)
        ON [FD_ﾒｰﾙ送信ﾘｽﾄ].[業者CD] = [M_仕入先].[仕入先CD]
WHERE
    [FD_ﾒｰﾙ送信ﾘｽﾄ].[新規ﾌﾗｸﾞ] = 1
    AND [FD_ﾒｰﾙ送信ﾘｽﾄ].[業者CD] IN (
        SELECT
            [仕入先CD]
        FROM
            [M_企業仕入先] WITH (NOLOCK)
        WHERE
            [企業CD] = :kigyoCode_mailList
            AND [仕入先CD] IS NOT NULL
    )
    AND [FD_ﾒｰﾙ送信ﾘｽﾄ].[業者CD] = :shiiresakiCode_mailList
GROUP BY
    [FD_ﾒｰﾙ送信ﾘｽﾄ].[業者食材CD]
    , [FD_ﾒｰﾙ送信ﾘｽﾄ].[業者食材名称]
    , [FD_ﾒｰﾙ送信ﾘｽﾄ].[業者名称]
    , [FD_ﾒｰﾙ送信ﾘｽﾄ].[業者CD]
    , [FD_ﾒｰﾙ送信ﾘｽﾄ].[新規ﾌﾗｸﾞ]
    , [FD_ﾒｰﾙ送信ﾘｽﾄ].[企業CD]
HAVING
    MAX([FD_ﾒｰﾙ送信ﾘｽﾄ].[送信ﾌﾗｸﾞ]) <> 0
SQL;
            $parameterInfoList->addIntValue('kigyoCode_mailList', $this->getAspitSession()->workComCode());
            if ($criteria['shiiresaki'] !== '0') {
                $parameterInfoList->addIntValue('shiiresakiCode_mailList', $criteria['shiiresaki']);
            } else {
                $subQueryMailList = str_replace('AND [FD_ﾒｰﾙ送信ﾘｽﾄ].[業者CD] = :shiiresakiCode_mailList', '', $subQueryMailList);
            }
            $sql = str_replace($search, ' UNION ' . $subQueryMailList, $sql);
        } else {
            $sql = str_replace($search, '', $sql);
        }

        //--------------------
        // TMPテーブルへの絞込
        //--------------------
        $where_tmp = ' 1 = 1';
        if ($criteria['shiiresaki'] !== '0') {
            $where_tmp .= " AND TMP.[業者CD] = :gyosha_tmp";
            $parameterInfoList->addIntValue('gyosha_tmp', $criteria['shiiresaki']);
        }

        //--------------------
        // メール送信
        //--------------------

        switch ($criteria['mailStatusCondition']) {
            case "0": // 全て
                break;
            case "1": // 未送信
                $where_tmp .= " AND ISNULL(TMP.[送信ﾌﾗｸﾞ], 0) = '0'";
                break;
            case "2": // 送信済み
                $where_tmp .= " AND ( ISNULL(TMP.[送信ﾌﾗｸﾞ], 0) <> '1' ";
                $where_tmp .= " AND ISNULL(TMP.[送信ﾌﾗｸﾞ], 0) <> '2') ";
                break;
        }

        // TMPテーブル内のM_業者企業食材のテーブルのサブクエリを置き換え
        $search = "SELECT 0 AS [仕入先名称],0 AS [業者食材CD],0 AS [業者食材名称],0 AS [送信ﾌﾗｸﾞ],0 AS [業者CD],0 AS [企業CD],0 AS [食材区分]";
        $replace = $subQueryM_gyoshaKigyoShokuzai[0];
        $sql = str_replace($search, $replace, $sql);

        // TMPテーブルのWHERE句置き換え
        $sql = str_replace("'WHERE句置換2' = 'WHERE句置換2'", $where_tmp, $sql);

        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindParameterInfoList($parameterInfoList);
        $stmt->bindParameterInfoList($subQueryM_gyoshaKigyoShokuzai[1]);
        return $stmt->executeSql();
    }
    //endregion

    //region ワークテーブル登録処理のサブクエリ作成(M_仕入先自社管理食材)
    /**
     * ワークテーブル登録処理のサブクエリ作成(M_仕入先自社管理食材)。
     *
     * @param array $criteria 検索条件（画面からのリクエストデータ）
     * @return array [SQL,パラメータリスト]
     * @throws
     */
    private function createSubQueryShiiresakiJishaKanriShokuzai(array $criteria): array
    {
        $sql = <<<SQL
SELECT
    [M_仕入先自社管理食材].[自社管理食材CD] AS [業者食材CD]
    , [M_仕入先自社管理食材].[食材名称] AS [業者食材名称]
    , MAX([FD_ﾒｰﾙ送信ﾘｽﾄ_仕入先].[送信ﾌﾗｸﾞ]) AS [送信ﾌﾗｸﾞ]
    , [M_仕入先自社管理食材].[仕入先CD] AS [業者CD]
    , [M_仕入先自社管理食材].[JANCD] AS [JANCD]
    , 2 AS [食材区分]
FROM
    [M_仕入先自社管理食材] WITH (NOLOCK)
    LEFT JOIN [M_FDB商品関連_仕入先自社管理食材] WITH (NOLOCK)
        ON [M_FDB商品関連_仕入先自社管理食材].[仕入先CD] = [M_仕入先自社管理食材].[仕入先CD]
        AND [M_FDB商品関連_仕入先自社管理食材].[自社管理食材CD] = [M_仕入先自社管理食材].[自社管理食材CD]
    LEFT JOIN [FD_ﾒｰﾙ送信ﾘｽﾄ_仕入先] WITH (NOLOCK)
        ON [FD_ﾒｰﾙ送信ﾘｽﾄ_仕入先].[業者CD] = [M_仕入先自社管理食材].[仕入先CD]
        AND [FD_ﾒｰﾙ送信ﾘｽﾄ_仕入先].[新規ﾌﾗｸﾞ] = '0'
        AND [FD_ﾒｰﾙ送信ﾘｽﾄ_仕入先].[業者CD] = [M_仕入先自社管理食材].[仕入先CD]
        AND [FD_ﾒｰﾙ送信ﾘｽﾄ_仕入先].[業者食材CD] = [M_仕入先自社管理食材].[自社管理食材CD]
    WHERE
        'WHERE句置換' = 'WHERE句置換'
    GROUP BY
        [M_仕入先自社管理食材].[自社管理食材CD]
        , [M_仕入先自社管理食材].[食材名称]
        , [FD_ﾒｰﾙ送信ﾘｽﾄ_仕入先].[新規ﾌﾗｸﾞ]
        , [M_仕入先自社管理食材].[仕入先CD]
        , [M_仕入先自社管理食材].[JANCD]
SQL;

        $parameterInfoList = new ParameterInfoList();

        $where = " [M_仕入先自社管理食材].[JANCD] <> ''";
        $where .= " AND [M_仕入先自社管理食材].[仕入先CD] = :gyoshaCode_jisha";

        $parameterInfoList->addIntValue('gyoshaCode_jisha', $this->getAspitSession()->workComCode());

        //--------------------
        // 食材コード
        //--------------------
        $shokuzaiCodeList = [];

        switch ($criteria['shokuzaiCodeMethod']) {
            case CodeMethod::VALUE:
                if ($this->notEmpty($criteria['shokuzaiCodeFrom'])) {
                    $where .= ' AND [M_仕入先自社管理食材].[自社管理食材CD] = :shokuzaiCodeFrom_jisha';
                    $parameterInfoList->addStrValue('shokuzaiCodeFrom_jisha', $criteria['shokuzaiCodeFrom']);
                }
                break;
            case CodeMethod::MULTIPLE:
                if ($this->notEmpty($criteria['shokuzaiCodeList'])) {
                    $shokuzaiCodeList = explode("\n", str_replace("\r\n", "\n", $criteria['shokuzaiCodeList']));
                }
                if ($shokuzaiCodeList) {
                    $parameterList = [];
                    for ($idx = 0; $idx < count($shokuzaiCodeList); $idx++) {
                        $parameter = 'jishaShokuzaiCode_jisha_' . str_pad((string)$idx, 3, '0', STR_PAD_LEFT);
                        $parameterList[] = ':' . $parameter;
                        $parameterInfoList->addStrValue($parameter, $shokuzaiCodeList[$idx]);
                    }
                    $where .= ' AND [M_仕入先自社管理食材].[自社管理食材CD] IN (' . implode(',', $parameterList) . ')';
                }
                break;
            case CodeMethod::FORWARD_MATCH:
                if ($this->notEmpty($criteria['shokuzaiCodeFrom'])) {
                    $where .= ' AND [M_仕入先自社管理食材].[自社管理食材CD] LIKE :shokuzaiCodeLike_jisha';
                    $shokuzaiCodeLike = $this->formatToForwardMatch($criteria['shokuzaiCodeFrom']);
                    $parameterInfoList->addStrValue('shokuzaiCodeLike_jisha', $shokuzaiCodeLike);
                }
                break;
            case CodeMethod::RANGE:
                if ($this->notEmpty($criteria['shokuzaiCodeFrom'])) {
                    $where .= ' AND [M_仕入先自社管理食材].[自社管理食材CD] >= :shokuzaiCodeFrom_jisha';
                    $parameterInfoList->addStrValue('shokuzaiCodeFrom_jisha', $criteria['shokuzaiCodeFrom']);
                }
                if ($this->notEmpty($criteria['shokuzaiCodeTo'])) {
                    $where .= ' AND [M_仕入先自社管理食材].[自社管理食材CD] <= :shokuzaiCodeTo_jisha';
                    $parameterInfoList->addStrValue('shokuzaiCodeTo_jisha', $criteria['shokuzaiCodeTo']);
                }
                break;
        }

        //--------------------
        // 名称
        //--------------------

        //改行・全角空白を半角空白に変換後、半角空白で分割
        $shokuzaiNameList = array_filter(explode(" ", str_replace("　", " ", str_replace("\n", " ", str_replace("\r\n", "\n", $criteria['shokuzaiName'])))), function ($var) {
            return $this->notEmpty($var);
        });
        if ($shokuzaiNameList) {
            $where .= ' AND (';
            if ($criteria['shokuzaiNameCondition'] === '0') {
                // 全て含む
                foreach ($shokuzaiNameList as $key => $name) {
                    $where .= $key !== 0 ? ' AND' : '';
                    $where .= ' [M_仕入先自社管理食材].[食材名称]' . ' LIKE :shokuzaiName_' . $key;
                    $name = $this->formatToFuzzySearch($name);
                    $parameterInfoList->addStrValue('shokuzaiName_' . $key, $name);
                }
            } else {
                // いずれかを含む
                foreach ($shokuzaiNameList as $key => $name) {
                    $where .= $key !== 0 ? ' OR' : '';
                    $where .= ' [M_仕入先自社管理食材].[食材名称]' . ' LIKE :shokuzaiName_' . $key;
                    $name = $this->formatToFuzzySearch($name);
                    $parameterInfoList->addStrValue('shokuzaiName_' . $key, $name);
                }
            }
            $where .= ' )';
        }

        //--------------------
        // JANコード
        //--------------------
        $JANCodeList = [];
        switch ($criteria['JANCodeMethod']) {
            case CodeMethod::VALUE:
                if ($this->notEmpty($criteria['JANCodeFrom'])) {
                    $where .= ' AND [M_仕入先自社管理食材].[JANCD] = :JANCodeFrom_jisha';
                    $parameterInfoList->addStrValue('JANCodeFrom_jisha', $criteria['JANCodeFrom']);
                }
                break;
            case CodeMethod::MULTIPLE:
                if ($this->notEmpty($criteria['JANCodeList'])) {
                    $JANCodeList = explode("\n", str_replace("\r\n", "\n", $criteria['JANCodeList']));
                }
                if ($JANCodeList) {
                    $parameterList = [];
                    for ($idx = 0; $idx < count($JANCodeList); $idx++) {
                        $parameter = 'JANCode_jisha_' . str_pad((string)$idx, 3, '0', STR_PAD_LEFT);
                        $parameterList[] = ':' . $parameter;
                        $parameterInfoList->addStrValue($parameter, $JANCodeList[$idx]);
                    }
                    $where .= ' AND [M_仕入先自社管理食材].[JANCD] IN (' . implode(',', $parameterList) . ')';
                }
                break;
            case CodeMethod::FORWARD_MATCH:
                if ($this->notEmpty($criteria['JANCodeFrom'])) {
                    $where .= ' AND [M_仕入先自社管理食材].[JANCD] LIKE :JANCodeLike_jisha';
                    $JANCodeLike = $this->formatToForwardMatch($criteria['JANCodeFrom']);
                    $parameterInfoList->addStrValue('JANCodeLike_jisha', $JANCodeLike);
                }
                break;
            case CodeMethod::RANGE:
                if ($this->notEmpty($criteria['JANCodeFrom'])) {
                    $where .= ' AND [M_仕入先自社管理食材].[JANCD] >= :JANCodeFrom_jisha';
                    $parameterInfoList->addStrValue('JANCodeFrom_jisha', $criteria['JANCodeFrom']);
                }
                if ($this->notEmpty($criteria['JANCodeTo'])) {
                    $where .= ' AND [M_仕入先自社管理食材].[JANCD] <= :JANCodeTo_jisha';
                    $parameterInfoList->addStrValue('JANCodeTo_jisha', $criteria['JANCodeTo']);
                }
                break;
        }

        //--------------------
        // 商品関連有無
        //--------------------

        switch ($criteria['relationShohinKbn']) {
            case "0":
                $where .= ' AND [M_FDB商品関連_仕入先自社管理食材].[仕入先CD] IS NOT NULL';
                break;
            case "1":
                $where .= ' AND [M_FDB商品関連_仕入先自社管理食材].[仕入先CD] IS NULL';
                break;
            case "2":
                break;
        }

        //--------------------
        // 取扱食材基準日
        //--------------------

        if ($this->notEmpty($criteria['dateHandlingBaseDate'])) {
            $where .= " AND IsNull([M_仕入先自社管理食材].[取扱開始日],'0000/00/00') <= :handlingBaseDate_jisha1";
            $where .= " AND IsNull([M_仕入先自社管理食材].[取扱終了日],'9999/99/99') >= :handlingBaseDate_jisha2";
            $parameterInfoList->addStrValue('handlingBaseDate_jisha1', $criteria['dateHandlingBaseDate']);
            $parameterInfoList->addStrValue('handlingBaseDate_jisha2', $criteria['dateHandlingBaseDate']);
        }

        // M_業者企業食材テーブルのWHERE句置き換え
        $sql = str_replace("'WHERE句置換' = 'WHERE句置換'", $where, $sql);

        return [$sql, $parameterInfoList];
    }
    //endregion

    //region 検索条件指定によるワークテーブル登録処理(仕入先ログイン時)
    /**
     * 検索条件指定によるワークテーブル登録処理(仕入先ログイン時)。
     *
     * @param string $createDateTime 作成日時
     * @param array  $criteria       検索条件（画面からのリクエストデータ）
     * @param array  $subQuery       画面選択マスタのサブクエリ
     * @return int INSERT件数
     * @throws AspitDatabaseException DBエラー発生時
     */
    private function insertWorkByCriteria_shiiresaki(string $createDateTime, array $criteria, array $subQuery): int
    {

        //SQL構築
        $sql = <<<SQL
INSERT INTO [WM_商品情報登録依頼食材一覧]
([作成日時]
,[AspitID]
,[利用者区分]
,[企業CD]
,[依頼先CD]
,[仕入先食材CD]
,[仕入先食材名称]
,[JANCD]
,[依頼先名称]
,[ﾒｰﾙ送信済ﾌﾗｸﾞ]
,[追加ﾎﾞﾀﾝ表示ﾌﾗｸﾞ]
,[取引先連絡先存在ﾌﾗｸﾞ]
,[食材区分]
)
SELECT
      :createDateTime AS [作成日時]
    , :aspitId AS [AspitID]
    , 2 AS [利用者区分]
    , TMP.[業者CD] AS [企業CD]
    , :makerCode_select AS [依頼先CD]
    , TMP.[業者食材CD] AS [仕入先食材CD]
    , TMP.[業者食材名称] AS [仕入先食材名称]
    , TMP.[JANCD] AS [JANCD]
    , :hidMakerName AS [依頼先名称]
    , CASE TMP.[送信ﾌﾗｸﾞ]
        WHEN 1 THEN 1
        WHEN 2 THEN 1
        ELSE 0
        END AS [ﾒｰﾙ送信済ﾌﾗｸﾞ]
    , CASE
        WHEN TMP_送信待ちﾘｽﾄ.[業者CD] IS NULL
            THEN 1
        ELSE 0
        END AS [追加ﾎﾞﾀﾝ表示ﾌﾗｸﾞ]
    , 1 AS [取引先連絡先存在ﾌﾗｸﾞ]
    , TMP.[食材区分]
FROM
    (
    SELECT 0 AS [業者食材CD],0 AS [業者食材名称],0 AS [送信ﾌﾗｸﾞ],0 AS [業者CD],0 AS [JANCD],0 AS [食材区分]
    ) AS TMP
    LEFT JOIN (
        SELECT
            [業者CD]
            , [業者食材CD]
        FROM
            [FD_ﾒｰﾙ送信ﾘｽﾄ_仕入先] WITH (NOLOCK)
        WHERE
            [送信ﾌﾗｸﾞ] = '0'
            AND [ﾒｰｶｰCD] = :makerCode_list
    ) AS TMP_送信待ちﾘｽﾄ
        ON TMP_送信待ちﾘｽﾄ.[業者CD] = TMP.[業者CD]
        AND TMP_送信待ちﾘｽﾄ.[業者食材CD] = TMP.[業者食材CD]
    WHERE
        'WHERE句置換3' = 'WHERE句置換3'
ORDER BY
    TMP.[業者食材CD]
    , TMP.[業者食材名称]

SQL;

        $where = " TMP.[業者CD] = :gyoshaCode_tmp";

        $parameterInfoList = new ParameterInfoList();
        $parameterInfoList->addIntValue('gyoshaCode_tmp', $this->getAspitSession()->workComCode());
        $parameterInfoList->addStrValue('createDateTime', $createDateTime);
        $parameterInfoList->addStrValue('aspitId', $this->getAspitID());
        $parameterInfoList->addIntValue('makerCode_select', $criteria['maker']);
        $parameterInfoList->addIntValue('makerCode_list', $criteria['maker']);
        $parameterInfoList->addStrValue('hidMakerName', $criteria['hidMakerName']);

        //--------------------
        // メール送信
        //--------------------

        switch ($criteria['mailStatusCondition']) {
            case "0": // 全て
                break;
            case "1": // 未送信
                $where .= " AND ISNULL(TMP.[送信ﾌﾗｸﾞ], 0) = 0";
                break;
            case "2": // 送信済み
                $where .= " AND ISNULL(TMP.[送信ﾌﾗｸﾞ], 0) IN (1, 2)";
                break;
        }

        //--------------------
        // 食材区分
        //--------------------

        $search = 'SELECT 0 AS [業者食材CD],0 AS [業者食材名称],0 AS [送信ﾌﾗｸﾞ],0 AS [業者CD],0 AS [JANCD],0 AS [食材区分]';
        $replace = $subQuery[0];
        $sql = str_replace($search, $replace, $sql);

        // TMPテーブルのWHERE句置き換え
        $sql = str_replace("'WHERE句置換3' = 'WHERE句置換3'", $where, $sql);

        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindParameterInfoList($parameterInfoList);
        $stmt->bindParameterInfoList($subQuery[1]);
        return $stmt->executeSql();
    }
    //endregion

    //endregion

    //region ワークテーブルの行番号更新処理
    /**
     * ワークテーブルの行番号更新処理。
     *
     *
     * @param string $createDateTime 作成日時
     * @throws AspitDatabaseException DBエラー発生時
     */
    private function updateWorkRowNumber(string $createDateTime)
    {
        //SQL構築
        $sql = <<<SQL
UPDATE [WM_商品情報登録依頼食材一覧]
SET
    [行番号] = TMP.行番号
FROM
    (
        SELECT
            [WM_商品情報登録依頼食材一覧].[作成日時]
            , [WM_商品情報登録依頼食材一覧].[AspitID]
            , [WM_商品情報登録依頼食材一覧].[依頼先CD]
            , [WM_商品情報登録依頼食材一覧].[仕入先食材CD]
            , ROW_NUMBER() OVER (ORDER BY [依頼先CD], [仕入先食材CD]) AS 行番号
        FROM
            [WM_商品情報登録依頼食材一覧]
        WHERE
            [WM_商品情報登録依頼食材一覧].[作成日時] = :createDateTime
            AND [WM_商品情報登録依頼食材一覧].[AspitID] = :aspitId
    ) AS TMP
WHERE
    TMP.[作成日時] = [WM_商品情報登録依頼食材一覧].[作成日時]
    AND TMP.[AspitID] = [WM_商品情報登録依頼食材一覧].[AspitID]
    AND TMP.[依頼先CD] = [WM_商品情報登録依頼食材一覧].[依頼先CD]
    AND TMP.[仕入先食材CD] = [WM_商品情報登録依頼食材一覧].[仕入先食材CD]
SQL;

        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindStrValue('createDateTime', $createDateTime);
        $stmt->bindStrValue('aspitId', $this->getAspitID());
        //更新処理
        $stmt->executeSql();
    }
    //endregion

    //region [WM_商品情報登録依頼食材一覧]レコード取得処理（ページネーションあり）
    /**
     * [WM_商品情報登録依頼食材一覧]レコード取得処理（ページネーションあり）。
     *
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
 FROM [WM_商品情報登録依頼食材一覧] WITH(NOLOCK)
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
            return $pagingData;
        }

        //SQL構築(表示用リスト取得)
        $sql = <<<SQL
SELECT
 [作成日時]
,[AspitID]
,[利用者区分]
,[企業CD]
,[依頼先CD]
,[仕入先食材CD]
,[仕入先食材名称]
,[JANCD]
,[依頼先名称]
,[ﾒｰﾙ送信済ﾌﾗｸﾞ]
,[取引先連絡先存在ﾌﾗｸﾞ]
,[追加ﾎﾞﾀﾝ表示ﾌﾗｸﾞ]
,[行番号]
 FROM [WM_商品情報登録依頼食材一覧] WITH(NOLOCK)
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
        $pagingData->data = $data;

        return $pagingData;
    }
    //endregion

    //region 取引先連絡先テーブルに使用するメソッド群

    //region 連絡先一覧の取得

    /**
     * M_取引先連絡先に存在する企業仕入先の取得処理。
     *
     * @return array 仕入先リスト
     * @throws AspitDatabaseException DBエラー発生時
     */
    public function selectShiiresakiList(): array
    {
        //SQL構築
        $sql = <<<SQL
SELECT
    [M_企業仕入先].[仕入先CD]
    , [M_仕入先].[仕入先略称]
FROM
    [M_企業仕入先] WITH (NOLOCK)
    INNER JOIN [M_仕入先] WITH (NOLOCK)
        ON [M_企業仕入先].[仕入先CD] = [M_仕入先].[仕入先CD]
    INNER JOIN [M_取引先連絡先] WITH (NOLOCK)
        ON [M_取引先連絡先].[利用者区分] = :workUserType
        AND [M_取引先連絡先].[企業CD] = [M_企業仕入先].[企業CD]
        AND [M_取引先連絡先].[取引先CD] = [M_企業仕入先].[仕入先CD]
WHERE
    [M_企業仕入先].[企業CD] = :kigyoCode
GROUP BY
    [M_企業仕入先].[仕入先CD]
    , [M_仕入先].[仕入先略称]
SQL;
        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindIntValue('workUserType', $this->getAspitSession()->workUserType());
        $stmt->bindIntValue('kigyoCode', $this->getAspitSession()->workComCode());
        try {
            return $stmt->selectKeyValueData();
        } catch (AspitNoRecordException $e) {
            throw new AspitDatabaseUnexpectedException();
        }
    }
    //endregion

    //region 連絡先一覧の取得

    /**
     * 仕入先と関連するメーカーの取得処理。
     *
     * @return array メーカーリスト
     * @throws AspitDatabaseException DBエラー発生時
     */
    public function selectMakerList(): array
    {
        //SQL構築
        $sql = <<<SQL
SELECT
    [M_ﾒｰｶｰ仕入先].[AspitﾒｰｶｰCD]
    , [M_ﾒｰｶｰ].[ﾒｰｶｰ略称]
FROM
    [M_ﾒｰｶｰ仕入先] WITH (NOLOCK)
    INNER JOIN [M_取引先連絡先] WITH (NOLOCK)
        ON [M_取引先連絡先].[利用者区分] = :workUserType
        AND [M_取引先連絡先].[企業CD] = [M_ﾒｰｶｰ仕入先].[関連仕入先CD]
        AND [M_取引先連絡先].[取引先CD] = [M_ﾒｰｶｰ仕入先].[AspitﾒｰｶｰCD]
    INNER JOIN [M_ﾒｰｶｰ] WITH (NOLOCK)
        ON [M_ﾒｰｶｰ].[ASPITﾒｰｶｰCD] = [M_ﾒｰｶｰ仕入先].[AspitﾒｰｶｰCD]
WHERE
    [M_ﾒｰｶｰ仕入先].[関連仕入先CD] = :kigyoCode
GROUP BY
    [M_ﾒｰｶｰ仕入先].[AspitﾒｰｶｰCD]
    , [M_ﾒｰｶｰ].[ﾒｰｶｰ略称]
SQL;
        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindIntValue('workUserType', $this->getAspitSession()->workUserType());
        $stmt->bindIntValue('kigyoCode', $this->getAspitSession()->workComCode());
        try {
            return $stmt->selectKeyValueData();
        } catch (AspitNoRecordException $e) {
            throw new AspitDatabaseUnexpectedException();
        }
    }
    //endregion

    //endregion

    //region FD_ﾒｰﾙ送信ﾘｽﾄの取得

    /**
     * [FD_ﾒｰﾙ送信ﾘｽﾄ]レコード取得処理。
     *
     * @param PagingItem $pagingData
     * @param array      $requestData 画面検索条件
     * @return PagingItem $pagingData 検索結果
     * @throws AspitDatabaseException DBエラー発生時
     */
    public function selectMailList(PagingItem $pagingData, array $requestData): PagingItem
    {
        //SQL構築(件数取得)
        $sql = <<<SQL
SELECT
 COUNT(*) AS 件数
 FROM [FD_ﾒｰﾙ送信ﾘｽﾄ] WITH(NOLOCK)
 WHERE [企業CD] = :kigyoCode
 AND [送信ﾌﾗｸﾞ] = '0'
 AND [ﾕｰｻﾞID] IN (:logonUserId , 'FMP160')
SQL;
        if ($this->getAspitSession()->workUserType() === UserType::SHIIRE) {
            $sql = str_replace("[企業CD]", "[業者CD]", $sql);
            $sql = str_replace("[FD_ﾒｰﾙ送信ﾘｽﾄ]", "[FD_ﾒｰﾙ送信ﾘｽﾄ_仕入先]", $sql);
            $sql .= " AND [ﾒｰｶｰCD] = :makerCode";
        }

        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindStrValue('kigyoCode', $this->getAspitSession()->workComCode());
        $stmt->bindStrValue('logonUserId', $this->getAspitSession()->logonUserId());

        if ($this->getAspitSession()->workUserType() === UserType::SHIIRE) {
            $stmt->bindIntValue('makerCode', $requestData['makerCode']);
        }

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
,[業者名称]
,[業者食材CD]
,[業者食材名称]
,[新規ﾌﾗｸﾞ]
,0 AS [ﾒｰｶｰCD]
 FROM [FD_ﾒｰﾙ送信ﾘｽﾄ] WITH(NOLOCK)
 WHERE [企業CD] = :kigyoCode
 AND [送信ﾌﾗｸﾞ] = '0'
 AND [ﾕｰｻﾞID] IN (:logonUserId , 'FMP160')
SQL;

        if ($this->getAspitSession()->workUserType() === UserType::SHIIRE) {
            $sql = str_replace("[企業CD]", "[業者CD]", $sql);
            $sql = str_replace("[業者名称]", "[ﾒｰｶｰ名称]", $sql);
            $sql = str_replace("0 AS [ﾒｰｶｰCD]", "[ﾒｰｶｰCD]", $sql);
            $sql = str_replace("[FD_ﾒｰﾙ送信ﾘｽﾄ]", "[FD_ﾒｰﾙ送信ﾘｽﾄ_仕入先]", $sql);
            $sql .= " AND [ﾒｰｶｰCD] = :makerCode";
        }

        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindStrValue('kigyoCode', $this->getAspitSession()->workComCode());
        $stmt->bindStrValue('logonUserId', $this->getAspitSession()->logonUserId());
        if ($this->getAspitSession()->workUserType() === UserType::SHIIRE) {
            $stmt->bindIntValue('makerCode', $requestData['makerCode']);
        }
        //複数項目取得
        $data = $stmt->selectArrayData();
        $pagingData->data = $data;

        return $pagingData;
    }
    //endregion

    //region 連絡先リストの取得

    /**
     * 連絡先リストの取得処理。
     *
     * @param array 画面検索条件
     * @return array 連絡先リスト
     * @throws AspitDatabaseException DBエラー発生時
     */
    public function selectAddressList($requestData): array
    {
        //SQL構築
        $sql = <<<PARTS
SELECT
    [M_取引先連絡先].[取引先CD] AS [取引先CD]
    , [M_仕入先].[仕入先名称] AS [取引先名称]
    , [M_取引先連絡先].[連絡先CD]
    , [M_取引先連絡先].[担当者名]
    , [M_取引先連絡先].[担当者メールアドレス]
FROM
    [M_取引先連絡先] WITH (NOLOCK)
CROSS JOIN (SELECT [ダミー]) AS [ダミー]
WHERE
    [M_取引先連絡先].[利用者区分] = :workUserType
    AND [M_取引先連絡先].[企業CD] = :kigyoCode_1
PARTS;

        if ($this->getAspitSession()->workUserType() === UserType::HONBU) {
            $join = "  INNER JOIN [M_仕入先] WITH (NOLOCK)";
            $join .= "      ON [M_仕入先].[仕入先CD] = [M_取引先連絡先].[取引先CD]";
            $join .= "  INNER JOIN (";
            $join .= <<<PARTS
    SELECT
        [業者CD]
    FROM
        [FD_ﾒｰﾙ送信ﾘｽﾄ] WITH (NOLOCK)
    WHERE
        [企業CD] = :kigyoCode_2
        AND [送信ﾌﾗｸﾞ] = '0'
        AND [ﾕｰｻﾞID] = :logonUserId
    GROUP BY
        [業者CD]
PARTS;
            $join .= " ) AS [ﾒｰﾙ送信待ちﾘｽﾄ]";
            $join .= "      ON [M_取引先連絡先].[取引先CD] = [ﾒｰﾙ送信待ちﾘｽﾄ].[業者CD]";
        } else {
            $join = " INNER JOIN [M_ﾒｰｶｰ] WITH (NOLOCK)";
            $join .= "     ON [M_ﾒｰｶｰ].[ASPITﾒｰｶｰCD] = [M_取引先連絡先].[取引先CD]";
            // WHEREの絞込を置き換え
            $sql = str_replace("[M_取引先連絡先].[利用者区分] = :workUserType", "[利用者区分] = :workUserType", $sql);
            $sql = str_replace("[M_取引先連絡先].[企業CD] = :kigyoCode_1", "[企業CD] = :kigyoCode", $sql);
        }

        // メインSQL文の仮置き部分を置き換え
        $sql = str_replace("CROSS JOIN (SELECT [ダミー]) AS [ダミー]", $join, $sql);

        if ($this->getAspitSession()->workUserType() === UserType::SHIIRE) {
            $sql = str_replace("[M_仕入先].[仕入先名称] AS [取引先名称]", "[M_ﾒｰｶｰ].[ﾒｰｶｰ名称] AS [取引先名称]", $sql);
            $sql .= " AND [M_取引先連絡先].[取引先CD] = :makerCode";
        }

        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindIntValue('workUserType', $this->getAspitSession()->workUserType());
        if ($this->getAspitSession()->workUserType() === UserType::HONBU) {
            $stmt->bindIntValue('kigyoCode_1', $this->getAspitSession()->workComCode());
            $stmt->bindIntValue('kigyoCode_2', $this->getAspitSession()->workComCode());
            $stmt->bindStrValue('logonUserId', $this->getAspitSession()->logonUserId());
        } else {
            $stmt->bindIntValue('kigyoCode', $this->getAspitSession()->workComCode());
            $stmt->bindIntValue('makerCode', $requestData['makerCode']);
        }

        //複数項目取得
        return $stmt->selectArrayData();
    }
    //endregion

    //region 食材登録関連のメソッド
    /**
     * [FD_ﾒｰﾙ送信ﾘｽﾄ]登録・削除処理。
     *
     * @param string $updateTime     システム日時
     * @param array  $criteria       リクエストデータ
     * @param string $createDateTime ワーク作成日時
     * @return int INSERT件数
     * @throws AspitDatabaseException DBエラー発生時
     */
    public function updateTable(string $updateTime, array $criteria, string $createDateTime): int
    {
        if ($criteria['mode'] === "delete_all" || $criteria['mode'] === "delete_single") {
            //追加ﾎﾞﾀﾝ表示ﾌﾗｸﾞの更新
            $rowCount = $this->updateWorkData($criteria, $createDateTime);
            //削除
            $rowCount += $this->deleteRecordMailList($criteria);
        } else {
            //登録
            $rowCount = $this->insertRecordMailList($criteria, $updateTime, $createDateTime);
            //追加ﾎﾞﾀﾝ表示ﾌﾗｸﾞの更新
            $rowCount += $this->updateWorkData($criteria, $createDateTime);
        }
        return $rowCount;
    }

    //region [FD_ﾒｰﾙ送信ﾘｽﾄ]のレコード登録処理

    /**
     * [FD_ﾒｰﾙ送信ﾘｽﾄ]のレコード登録処理。
     *
     * @param array  $requestData    画面からのリクエストデータ
     * @param string $updateDateTime 更新日付
     * @param string $createDateTime ワーク作成日時
     * @return int
     * @throws AspitDatabaseException DBエラー発生時
     */
    public function insertRecordMailList(array $requestData, string $updateDateTime, string $createDateTime): int
    {
        //SQL構築
        $sql = "INSERT";
        $sql .= " INTO [FD_ﾒｰﾙ送信ﾘｽﾄ]";

        if ($this->getAspitSession()->workUserType() === UserType::HONBU) {
            $sql .= " ([企業CD], [業者CD], [業者名称]";
        } else {
            $sql .= " ([業者CD], [ﾒｰｶｰCD], [ﾒｰｶｰ名称]";
        }
        $sql .= <<<PARTS
    , [業者食材名称]
    , [業者食材CD]
    , [JANCD]
    , [送信日時]
    , [送信ﾌﾗｸﾞ]
    , [新規ﾌﾗｸﾞ]
    , [ﾕｰｻﾞID]
    , [更新日付]
)
VALUES (
      :kigyoCode
    , :gyoshaCode
    , :gyoshaName
    , :gyoshaShokuzaiName
    , :gyoshaShokuzaiCode
    , :JANCode
    , ''
    , '0'
    , :newFlg
    , :logonUserId
    , :updateDateTime
);
PARTS;

        //SQL構築
        $sql_allInsert = "INSERT";
        $sql_allInsert .= " INTO [FD_ﾒｰﾙ送信ﾘｽﾄ]";

        if ($this->getAspitSession()->workUserType() === UserType::HONBU) {
            $sql_allInsert .= " ([企業CD], [業者CD], [業者名称]";
        } else {
            $sql_allInsert .= " ([業者CD], [ﾒｰｶｰCD], [ﾒｰｶｰ名称]";
        }

        $sql_allInsert .= <<<PARTS
    , [業者食材名称]
    , [業者食材CD]
    , [JANCD]
    , [送信日時]
    , [送信ﾌﾗｸﾞ]
    , [新規ﾌﾗｸﾞ]
    , [ﾕｰｻﾞID]
    , [更新日付]
)
SELECT
    [企業CD]
    , [依頼先CD]
    , [依頼先名称]
    , [仕入先食材名称]
    , [仕入先食材CD]
    , [JANCD]
    , '' AS [送信日時]
    , '0' AS [送信ﾌﾗｸﾞ]
    , '0' AS [新規ﾌﾗｸﾞ]
    , :logonUserId AS [ﾕｰｻﾞID]
    , :updateDateTime AS [更新日付]
FROM
    [WM_商品情報登録依頼食材一覧] WITH (NOLOCK)
WHERE
    [作成日時] = :createDateTime
    AND [AspitID] = :aspitId
    AND [利用者区分] = :workUserType
    AND [企業CD] = :kigyoCode
    AND ([追加ﾎﾞﾀﾝ表示ﾌﾗｸﾞ] = '1' AND [取引先連絡先存在ﾌﾗｸﾞ] = '1')
    AND [行番号] BETWEEN :firstRow AND :lastRow
;
PARTS;

        if ($requestData['mode'] === 'insert_all') {
            $sql = str_replace($sql, $sql_allInsert, $sql);
        }

        if ($this->getAspitSession()->workUserType() === UserType::SHIIRE) {
            $sql = str_replace("[FD_ﾒｰﾙ送信ﾘｽﾄ]", "[FD_ﾒｰﾙ送信ﾘｽﾄ_仕入先]", $sql);
        } else {
            $sql = str_replace(", [JANCD]", "", $sql);
            $sql = str_replace(", :JANCode", "", $sql);
        }

        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        if ($requestData['mode'] === 'insert_all') {
            $stmt->bindStrValue('logonUserId', $this->getAspitSession()->logonUserId());
            $stmt->bindStrValue('updateDateTime', $updateDateTime);
            $stmt->bindStrValue('createDateTime', $createDateTime);
            $stmt->bindStrValue('aspitId', $this->getAspitID());
            $stmt->bindIntValue('workUserType', $this->getAspitSession()->workUserType());
            $stmt->bindIntValue('kigyoCode', $this->getAspitSession()->workComCode());
            $stmt->bindIntValue('firstRow', $requestData['firstRowNumber']);
            $stmt->bindIntValue('lastRow', $requestData['lastRowNumber']);
        } else {
            $stmt->bindIntValue('kigyoCode', $this->getAspitSession()->workComCode());
            $stmt->bindIntValue('gyoshaCode', $requestData['targetCode']);
            $stmt->bindStrValue('gyoshaName', $requestData['targetName']);
            $stmt->bindStrValue('gyoshaShokuzaiName', $requestData['shokuzaiName']);
            $stmt->bindStrValue('gyoshaShokuzaiCode', $requestData['shokuzaiCode']);
            if ($this->getAspitSession()->workUserType() === UserType::SHIIRE) {
                $stmt->bindStrValue('JANCode', $requestData['JANCode']);
            }
            $stmt->bindStrValue('logonUserId', $this->getAspitSession()->logonUserId());
            $stmt->bindStrValue('updateDateTime', $updateDateTime);
            if ($requestData['mode'] === 'insert_single_new') {
                $stmt->bindStrValue('newFlg', ($this->selectExistInputShokuzai($createDateTime, $requestData['shokuzaiCode'])) ? '0' : '1');
            } else {
                $stmt->bindStrValue('newFlg', "0");
            }
        }

        //登録処理
        return $stmt->executeSql();
    }

    /**
     * 手動で入力した食材が既に存在するかのチェック。重複の場合は[FD_ﾒｰﾙ送信ﾘｽﾄ]に新規ﾌﾗｸﾞ=0で登録する
     *
     * @param string $createDateTime ワーク作成日時
     * @param string $shokuzaiCode   業者食材CD
     * @return bool true: 存在する false: 存在しない
     * @throws AspitDatabaseException DBエラー発生時
     */
    private function selectExistInputShokuzai(string $createDateTime, string $shokuzaiCode): bool
    {
        //SQL構築
        $sql = <<<SQL
SELECT *
FROM [WM_商品情報登録依頼食材一覧] WITH (NOLOCK)
WHERE
    [作成日時] = :createDateTime
    AND [AspitID] = :aspitId
    AND [利用者区分] = :workUserType
    AND [企業CD] = :kigyoCode
    AND [仕入先食材CD] = :shokuzaiCode
SQL;
        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindStrValue('createDateTime', $createDateTime);
        $stmt->bindStrValue('aspitId', $this->getAspitID());
        $stmt->bindIntValue('workUserType', $this->getAspitSession()->workUserType());
        $stmt->bindIntValue('kigyoCode', $this->getAspitSession()->workComCode());
        $stmt->bindStrValue('shokuzaiCode', $shokuzaiCode);
        return $stmt->selectExistData();
    }
    //endregion

    //region [FD_ﾒｰﾙ送信ﾘｽﾄ]のレコード削除処理
    /**
     * [FD_ﾒｰﾙ送信ﾘｽﾄ]のレコード削除処理。
     *
     * @param array $requestData 画面からのリクエストデータ
     * @return int
     * @throws AspitDatabaseException DBエラー発生時
     */
    public function deleteRecordMailList(array $requestData): int
    {
        //SQL構築

        if ($this->getAspitSession()->workUserType() === UserType::HONBU) {
            $sql = <<<SQL
DELETE
FROM
    [FD_ﾒｰﾙ送信ﾘｽﾄ]
WHERE
    [送信ﾌﾗｸﾞ] = '0'
    AND [ﾕｰｻﾞID] IN (:logonUserId , 'FMP160')
    AND [企業CD] = :kigyoCode
    AND [業者CD] = :targetCode
    AND [業者食材CD] = :gyoshaShokuzaiCode
    AND [業者食材名称] = :gyoshaShokuzaiName
SQL;
            if ($requestData['mode'] === 'delete_all') {
                $sql = str_replace('AND [業者CD] = :targetCode', '', $sql);
                $sql = str_replace('AND [業者食材CD] = :gyoshaShokuzaiCode', '', $sql);
                $sql = str_replace('AND [業者食材名称] = :gyoshaShokuzaiName', '', $sql);
            }
        } else {
            $sql = <<<SQL
DELETE
FROM
    [FD_ﾒｰﾙ送信ﾘｽﾄ_仕入先]
WHERE
    [送信ﾌﾗｸﾞ] = '0'
    AND [ﾕｰｻﾞID] IN (:logonUserId , 'FMP160')
    AND [業者CD] = :kigyoCode
    AND [ﾒｰｶｰCD] = :targetCode
    AND [業者食材CD] = :gyoshaShokuzaiCode
    AND [業者食材名称] = :gyoshaShokuzaiName
SQL;
            if ($requestData['mode'] === 'delete_all') {
                $sql = str_replace('AND [業者食材CD] = :gyoshaShokuzaiCode', '', $sql);
                $sql = str_replace('AND [業者食材名称] = :gyoshaShokuzaiName', '', $sql);
            }
        }

        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindStrValue('logonUserId', $this->getAspitSession()->logonUserId());
        $stmt->bindIntValue('kigyoCode', $this->getAspitSession()->workComCode());
        if ($this->getAspitSession()->workUserType() === UserType::HONBU) {
            if ($requestData['mode'] === 'delete_single') {
                $stmt->bindIntValue('targetCode', $requestData['targetCode']);
            }
        } else {
            $stmt->bindIntValue('targetCode', $requestData['makerCode']);
        }
        if ($requestData['mode'] === 'delete_single') {
            $stmt->bindStrValue('gyoshaShokuzaiCode', $requestData['shokuzaiCode']);
            $stmt->bindStrValue('gyoshaShokuzaiName', $requestData['shokuzaiName']);
        }
        //削除処理
        return $stmt->executeSql();
    }
    //endregion

    //region ワークテーブルの追加ﾎﾞﾀﾝ表示ﾌﾗｸﾞ更新処理
    /**
     * ワークテーブルの追加ﾎﾞﾀﾝ表示ﾌﾗｸﾞ更新処理。
     *
     * @param array  $requestData    画面からのリクエストデータ
     * @param string $createDateTime ワーク作成日時
     * @throws AspitDatabaseException DBエラー発生時
     */
    private function updateWorkData(array $requestData, string $createDateTime): int
    {
        //SQL構築
        $sql = <<<PARTS
UPDATE [WM_商品情報登録依頼食材一覧]
SET
    [追加ﾎﾞﾀﾝ表示ﾌﾗｸﾞ] = :buttonFlg
FROM
    [WM_商品情報登録依頼食材一覧]
PARTS;
        if ($requestData['mode'] === 'insert_all') {
            $sql .= " WHERE [行番号] BETWEEN :firstRow AND :lastRow";
        } else {
            $sql .= " WHERE
            [作成日時] = :createDateTime
            AND [AspitID] = :aspitId
            AND [利用者区分] = :workUserType
            AND [企業CD] = :kigyoCode
            AND [依頼先CD] = :targetCode
            AND [仕入先食材CD] = :shokuzaiCode
            AND [仕入先食材名称] = :shokuzaiName";
        }

        // 全て削除の場合のSQL
        $sql_allDelete = <<<SQL
UPDATE [WM_商品情報登録依頼食材一覧]
SET
    [追加ﾎﾞﾀﾝ表示ﾌﾗｸﾞ] = :buttonFlg
FROM
    [WM_商品情報登録依頼食材一覧]
    LEFT JOIN (
        SELECT
            [企業CD]
            , [業者CD]
            , [業者食材CD]
        FROM
            [FD_ﾒｰﾙ送信ﾘｽﾄ] WITH (NOLOCK)
        WHERE
            [企業CD] = :kigyoCode
            AND [送信ﾌﾗｸﾞ] = '0'
            AND [ﾕｰｻﾞID] = :logonUserId
    ) AS TMP_送信待ちﾘｽﾄ
        ON TMP_送信待ちﾘｽﾄ.[企業CD] = [WM_商品情報登録依頼食材一覧].[企業CD]
        AND TMP_送信待ちﾘｽﾄ.[業者CD] = [WM_商品情報登録依頼食材一覧].[依頼先CD]
        AND TMP_送信待ちﾘｽﾄ.[業者食材CD] = [WM_商品情報登録依頼食材一覧].[仕入先食材CD]
WHERE
    [作成日時] = :createDateTime
    AND [AspitID] = :aspitId

SQL;

        if ($requestData['mode'] === 'delete_all') {
            $sql = str_replace($sql, $sql_allDelete, $sql);
        }

        //プリペアドステートメント
        $stmt = $this->prepare($sql);

        if ($requestData['mode'] === 'insert_single' || $requestData['mode'] === 'insert_all') {
            $stmt->bindIntValue('buttonFlg', 0);
        } else {
            $stmt->bindIntValue('buttonFlg', 1);
        }

        switch ($requestData['mode']) {
            case 'insert_all':
                $stmt->bindIntValue('firstRow', $requestData['firstRowNumber']);
                $stmt->bindIntValue('lastRow', $requestData['lastRowNumber']);
                break;
            case 'delete_all':
                $stmt->bindIntValue('kigyoCode', $this->getAspitSession()->workComCode());
                $stmt->bindStrValue('logonUserId', $this->getAspitSession()->logonUserId());
                $stmt->bindStrValue('createDateTime', $createDateTime);
                $stmt->bindStrValue('aspitId', $this->getAspitID());
                break;
            default:
                $stmt->bindStrValue('createDateTime', $createDateTime);
                $stmt->bindStrValue('aspitId', $this->getAspitID());
                $stmt->bindIntValue('workUserType', $this->getAspitSession()->workUserType());
                $stmt->bindIntValue('kigyoCode', $this->getAspitSession()->workComCode());
                $stmt->bindIntValue('targetCode', $requestData['targetCode']);
                $stmt->bindStrValue('shokuzaiCode', $requestData['shokuzaiCode']);
                $stmt->bindStrValue('shokuzaiName', $requestData['shokuzaiName']);
        }

        //更新処理
        return $stmt->executeSql();
    }
    //endregion
    //endregion

    //region [L_ﾒｰﾙF]登録のメソッド群
    /**
     * [L_ﾒｰﾙF]登録処理。
     *
     * @param array  $criteria       リクエストデータ
     * @param string $createDateTime 更新日時
     * @return int INSERT件数
     * @throws AspitDatabaseException DBエラー発生時
     */
    public function insertMail(array $criteria, string $createDateTime): int
    {
        $rowCount = 0;
        foreach ($criteria['targetCode'] as $key => $targetCode) {
            $shokuzaiList = $this->selectInsertShokuzai($targetCode);
            $rowCount = 1;
            $rowCount += $this->insertMailRecords($criteria, $shokuzaiList, $criteria['mailAddress'][$key], $criteria['targetName'][$key]);
            // [FD_ﾒｰﾙ送信ﾘｽﾄ]のメールアドレスを更新
            $this->updatemailAddress($criteria['mailAddress'][$key], $targetCode);
        }
        // [FD_ﾒｰﾙ送信ﾘｽﾄ]の送信ステータスを更新
        if ($this->getAspitSession()->workUserType() === UserType::SHIIRE) {
            $this->updateSendFlg($createDateTime, $criteria['targetCode'][0]);
        } else { //本部
            $this->updateSendFlg($createDateTime);
        }
        return $rowCount;
    }

    //region FD_ﾒｰﾙ送信ﾘｽﾄの取得

    /**
     * [FD_ﾒｰﾙ送信ﾘｽﾄ]レコード取得処理。
     *
     * @param string $targetCode 依頼先の企業CD
     * @return array L_メール登録の食材リスト
     * @throws AspitDatabaseException DBエラー発生時
     */
    public function selectInsertShokuzai(string $targetCode): array
    {
        //SQL構築(表示用リスト取得)
        $sql = <<<SQL
SELECT
  [業者食材CD]
, [業者食材名称]
 FROM [FD_ﾒｰﾙ送信ﾘｽﾄ] WITH(NOLOCK)
 WHERE [企業CD] = :kigyoCode
 AND [業者CD] = :targetCode
 AND [送信ﾌﾗｸﾞ] = '0'
 AND [ﾕｰｻﾞID] IN (:logonUserId , 'FMP160')
SQL;

        if ($this->getAspitSession()->workUserType() === UserType::SHIIRE) {
            $sql = str_replace("[業者食材CD]", "[JANCD]", $sql);
            $sql = str_replace("[企業CD] = :kigyoCode", "[業者CD] = :kigyoCode", $sql);
            $sql = str_replace("[業者CD] = :targetCode", "[ﾒｰｶｰCD] = :targetCode", $sql);
            $sql = str_replace("[業者名称]", "[ﾒｰｶｰ名称]", $sql);
            $sql = str_replace("[FD_ﾒｰﾙ送信ﾘｽﾄ]", "[FD_ﾒｰﾙ送信ﾘｽﾄ_仕入先]", $sql);
        }

        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindIntValue('kigyoCode', $this->getAspitSession()->workComCode());
        $stmt->bindIntValue('targetCode', $targetCode);
        $stmt->bindStrValue('logonUserId', $this->getAspitSession()->logonUserId());
        //単一項目取得
        return $stmt->selectKeyValueData();
    }
    //endregion


    //region [L_ﾒｰﾙF]のレコード登録処理
    /**
     * [L_ﾒｰﾙF]のレコード登録処理。
     *
     * @param array  $requestData  画面からのリクエストデータ
     * @param array  $shokuzaiList 食材リスト
     * @param string $mailAddress  メールアドレス
     * @param string $kigyoName    依頼先企業(メーカー)名
     * @return int
     * @throws AspitDatabaseException DBエラー発生時
     */
    public function insertMailRecords(array $requestData, array $shokuzaiList, string $mailAddress, string $kigyoName): int
    {
        $aspitSession = $this->getAspitSession();

        //ログインユーザの企業名称を取得
        switch ($aspitSession->workUserType()) {
            case UserType::HONBU:
                $sql = "SELECT [企業名称] FROM [M_企業] WITH(NOLOCK) WHERE [企業CD] = :workComCode";
                break;
            case UserType::SHIIRE:
                $sql = "SELECT [仕入先名称] FROM [M_仕入先] WITH(NOLOCK) WHERE [仕入先CD] = :workComCode";
                break;
            default:
                //あり得ない
                throw new AspitDatabaseUnexpectedException();
        }
        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindIntValue('workComCode', $aspitSession->workComCode());
        //単一項目取得
        try {
            $nameFrom = $stmt->selectFirstData();
        } catch (AspitNoRecordException $e) {
            //あり得ない
            throw new AspitDatabaseUnexpectedException();
        }

        //SQL構築
        $sql = <<<SQL
INSERT
INTO [L_ﾒｰﾙF] (
    [ProgramID]
    , [ﾒｰﾙｱﾄﾞﾚｽ]
    , [行番号]
    , [企業名]
    , [ﾒｯｾｰｼﾞ]
    , [送信者ﾌﾗｸﾞ]
)
VALUES (
      'FMF051'
    , :mailAddress
    , :rowNumber
    , :kigyoName
    , :message
    , '0'
);
SQL;

        // メール内の食材情報部を構築
        $shokuzaiData = '';
        foreach ($shokuzaiList as $shokuzaiCode => $shokuzaiName) {
            $shokuzaiData .= $shokuzaiCode . ' / ' . $shokuzaiName . "\n";
        }

        // メール内容構築
        $message = <<<MESSAGE
【食の安心情報】 $nameFrom 様からのご登録依頼

～食の安心情報登録依頼～
企業様より食の安心情報登録のご依頼がありました。

＜依頼企業＞
$nameFrom

＜メッセージ＞
{$requestData['message']}

＜対象食材＞
業者食材CD / 業者食材名称
{$shokuzaiData}

ご利用ありがとうございました。
※本メールアドレスは通知専用のためご返信いただけません。
MESSAGE;

        if ($aspitSession->workUserType() === UserType::SHIIRE) {
            //仕入先ログオン時は本文を一部置換
            $message = str_replace('業者食材CD', 'JANCD', $message);
        }

        $message = str_replace(["\r\n", "\r", "\n"], "\n", $message);
        $messageList = explode("\n", $message);

        $count = 0;
        foreach ($messageList as $key => $messageData) {
            //プリペアドステートメント
            $stmt = $this->prepare($sql);
            $stmt->bindStrValue('mailAddress', $mailAddress);
            $stmt->bindIntValue('rowNumber', ($key === array_key_last($messageList)) ? 99999 : $key);
            $stmt->bindStrValue('kigyoName', $kigyoName);
            $stmt->bindStrValue('message', $messageData);
            $count += $stmt->executeSql();
        }

        //登録処理
        return $count;
    }
    //endregion

    //region [FD_ﾒｰﾙ送信ﾘｽﾄ]のメールアドレス更新処理
    /**
     * [FD_ﾒｰﾙ送信ﾘｽﾄ]のメールアドレス更新処理。
     *
     * @param string $mailAddress メールアドレス
     * @param string $targetCode  依頼先の企業CD
     * @throws AspitDatabaseException DBエラー発生時
     */
    private function updateMailAddress(string $mailAddress, string $targetCode)
    {
        //SQL構築
        if ($this->getAspitSession()->workUserType() === UserType::HONBU) {
            //企業ログオンの場合
            $sql = <<<SQL
UPDATE [FD_ﾒｰﾙ送信ﾘｽﾄ]
SET
    [送信先ﾒｰﾙｱﾄﾞﾚｽ] = :mailAddress
WHERE
    [企業CD] = :kigyoCode
    AND [業者CD] = :targetCode
    AND [ﾕｰｻﾞID] = :logonUserId
    AND [送信ﾌﾗｸﾞ] = '0'
SQL;
        } else {
            // 仕入先ログオンの場合
            $sql = <<<SQL
UPDATE [FD_ﾒｰﾙ送信ﾘｽﾄ_仕入先]
SET
    [送信先ﾒｰﾙｱﾄﾞﾚｽ] = :mailAddress
WHERE
    [業者CD] = :kigyoCode
    AND [ﾒｰｶｰCD] = :targetCode
    AND [ﾕｰｻﾞID] = :logonUserId
    AND [送信ﾌﾗｸﾞ] = '0'
SQL;
        }

        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindStrValue('mailAddress', $mailAddress);
        $stmt->bindIntValue('kigyoCode', $this->getAspitSession()->workComCode());
        $stmt->bindIntValue('targetCode', $targetCode);
        $stmt->bindStrValue('logonUserId', $this->getAspitSession()->logonUserId());
        //更新処理
        $stmt->executeSql();
    }
    //endregion

    //region [FD_ﾒｰﾙ送信ﾘｽﾄ]の送信ﾌﾗｸﾞ更新処理
    /**
     * [FD_ﾒｰﾙ送信ﾘｽﾄ]の送信ﾌﾗｸﾞ更新処理。
     *
     * @param string $createDateTime 作成日時
     * @param string $makerCode      依頼先ﾒｰｶｰCD(仕入先ログオン時のみ使用)
     * @throws AspitDatabaseException DBエラー発生時
     */
    private function updateSendFlg(string $createDateTime, string $makerCode = '0')
    {
        //SQL構築
        $sql = <<<SQL
UPDATE [FD_ﾒｰﾙ送信ﾘｽﾄ]
SET
    [送信ﾌﾗｸﾞ] = '1'
    , [送信日時] = :createDateTime_1
    , [更新日付] = :createDateTime_2
WHERE
    [企業CD] = :kigyoCode
    AND [ﾕｰｻﾞID] IN (:logonUserId , 'FMP160')
    AND [送信ﾌﾗｸﾞ] = '0'
SQL;

        if ($this->getAspitSession()->workUserType() === UserType::SHIIRE) {
            $sql = str_replace("[FD_ﾒｰﾙ送信ﾘｽﾄ]", "[FD_ﾒｰﾙ送信ﾘｽﾄ_仕入先]", $sql);
            $sql = str_replace("[企業CD]", "[業者CD]", $sql);
            $sql .= ' AND [ﾒｰｶｰCD] = :makerCode';
        }

        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindStrValue('createDateTime_1', $createDateTime);
        $stmt->bindStrValue('createDateTime_2', $createDateTime);
        $stmt->bindIntValue('kigyoCode', $this->getAspitSession()->workComCode());
        $stmt->bindStrValue('logonUserId', $this->getAspitSession()->logonUserId());
        if ($this->getAspitSession()->workUserType() === UserType::SHIIRE) {
            $stmt->bindIntValue('makerCode', $makerCode);
        }
        //更新処理
        $stmt->executeSql();
    }
    //endregion
    //endregion
}
