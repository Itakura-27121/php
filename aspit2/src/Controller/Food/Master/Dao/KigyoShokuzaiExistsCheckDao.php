<?php
/**
 * Aspit
 */
declare(strict_types=1);

namespace App\Controller\Food\Master\Dao;

//インポート
use App\Common\Dao\AspitStatement;
use App\Common\Dao\Food\BaseAspitFoodDao;
use App\Common\Enum\Food\CodeMethod;
use App\Common\Enum\Food\FcMode;
use App\Common\Exception\AspitDatabaseException;
use App\Common\Item\AspitItem;
use App\Common\Item\PagingItem;


/**
 * 「登録状況確認」レイヤ共通部品のDAOクラス。
 *
 * @category DataAccessObject
 * @version  Rev 19.1.21  No.18_041 食材マスタ関連機能改修(s-715,s-756,s-798,s-797,s-802,s-847,s-859,s-873) 新規作成 by 松尾
 * @version  Rev 25.9.4  V2A9-1040 SVRの食材マスタ編集権限付与対応（s-1324）
 */
class KigyoShokuzaiExistsCheckDao extends BaseAspitFoodDao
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
     * 検索条件をもとに食材データを取得する
     *
     * @param array      $searchFormData 検索条件
     * @param PagingItem $pagingData     ページネーション用
     * @return PagingItem
     * @throws AspitDatabaseException DBエラー発生時
     */
    public function selectShokuzaiData(array $searchFormData, PagingItem $pagingData): PagingItem
    {
        //--------------------------------------------------------------------------------
        // ■ SQL構築
        //--------------------------------------------------------------------------------
        $sql = <<<SQL
SELECT DISTINCT
       WK_食材情報.[企業CD] AS 企業CD
      ,[M_企業].[企業略称] AS 企業名称
      ,WK_食材情報.[企業食材CD] AS 企業食材CD
      ,WK_食材情報.[企業食材名称] AS 企業食材名称
      ,WK_食材情報.[規格]
      ,[M_大分類].[大分類CD]
      ,[M_大分類].[大分類名称]
      ,[M_中分類].[中分類CD]
      ,[M_中分類].[中分類名称]
      ,CASE WHEN [M_大分類].[大分類名称] = WK_大分類.[大分類名称] OR [M_大分類].[大分類CD] IS NULL THEN 0 ELSE 1 END AS 大分類背景色
      ,CASE WHEN [M_中分類].[中分類名称] = WK_中分類.[中分類名称] OR [M_中分類].[中分類CD] IS NULL THEN 0 ELSE 1 END AS 中分類背景色
      ,CONVERT(NUMERIC, WK_食材情報.[企業食材CD]) AS 数値型企業食材CD
  FROM (SELECT 0 AS 企業CD ,'' AS 企業食材CD ,'' AS 企業食材名称 ,'' AS 規格 ,0 AS 大分類CD ,0 AS 中分類CD) AS WK_食材情報
  LEFT JOIN [M_企業] WITH(NOLOCK)
    ON [M_企業].[企業CD] = WK_食材情報.[企業CD]
  LEFT JOIN [M_大分類] WITH(NOLOCK)
    ON [M_大分類].[企業CD]   = WK_食材情報.[企業CD]
   AND [M_大分類].[大分類CD] = WK_食材情報.[大分類CD]
  LEFT JOIN [M_中分類] WITH(NOLOCK)
    ON [M_中分類].[企業CD]   = WK_食材情報.[企業CD]
   AND [M_中分類].[大分類CD] = WK_食材情報.[大分類CD]
   AND [M_中分類].[中分類CD] = WK_食材情報.[中分類CD]
  LEFT JOIN [M_大分類] AS WK_大分類 WITH(NOLOCK)
    ON WK_大分類.[企業CD]   = :kigyoCode_1
   AND WK_大分類.[大分類CD] = WK_食材情報.[大分類CD]
  LEFT JOIN [M_中分類] AS WK_中分類 WITH(NOLOCK)
    ON WK_中分類.[企業CD]   = :kigyoCode_2
   AND WK_中分類.[大分類CD] = WK_食材情報.[大分類CD]
   AND WK_中分類.[中分類CD] = WK_食材情報.[中分類CD]
SQL;

        //必要なパラメータは全てリストにセットする
        $paramList = [
            'kigyoCode_1' => ['type' => 'int', 'value' => $searchFormData['fcmode'] === FcMode::SVR ? $searchFormData['layerKigyo'] : $this->getAspitSession()->workComCode()],
            'kigyoCode_2' => ['type' => 'int', 'value' => $searchFormData['fcmode'] === FcMode::SVR ? $searchFormData['layerKigyo'] : $this->getAspitSession()->workComCode()],
        ];
        //サブクエリ（抽出条件のメイン部分）の生成
        $subQueryData = $this->selectShokuzaiDataSubQuery($searchFormData, $this->selectRelatedKigyoCode($searchFormData), 1);
        $search = "SELECT 0 AS 企業CD ,'' AS 企業食材CD ,'' AS 企業食材名称 ,'' AS 規格 ,0 AS 大分類CD ,0 AS 中分類CD";
        $sql = str_replace($search, $subQueryData['sql'], $sql);
        $paramList += $subQueryData['paramList'];

        if ($searchFormData['searchMethod'] === '3' || $searchFormData['shokuzaiCodeType'] === '1') {
            //企業食材名称検索 または 食材コードを文字列として扱う場合、不要な項目を除去
            $search = ',CONVERT(NUMERIC, WK_食材情報.[企業食材CD]) AS 数値型企業食材CD';
            $sql = str_replace($search, '', $sql);
        }

        switch ($searchFormData['searchMethod']) {
            case '1':
                //最終コード検索の場合、企業ごとの最終コードのみに絞り込む
                $sql .= <<< WHERESQL
WHERE EXISTS
     (SELECT MAX([企業食材CD]) AS [企業食材CD]
        FROM (SELECT 0 AS 企業CD ,'' AS 企業食材CD ,'' AS 企業食材名称 ,'' AS 規格 ,0 AS 大分類CD ,0 AS 中分類CD) AS WK_最大企業食材CD情報
       WHERE WK_最大企業食材CD情報.[企業CD] = WK_食材情報.[企業CD]
       GROUP BY 企業CD
      HAVING MAX([企業食材CD]) = WK_食材情報.[企業食材CD])
WHERESQL;
                $whereData = $this->selectShokuzaiDataSubQuery($searchFormData, $this->selectRelatedKigyoCode($searchFormData), 2);
                $search = "SELECT 0 AS 企業CD ,'' AS 企業食材CD ,'' AS 企業食材名称 ,'' AS 規格 ,0 AS 大分類CD ,0 AS 中分類CD";
                $sql = str_replace($search, $whereData['sql'], $sql);
                $paramList += $whereData['paramList'];
                break;
            case '2':
                //空きコード検索の場合、空きコードリストを作って RIGHT JOIN する
                $sql .= <<<JOINSQL
 RIGHT JOIN (
             SELECT CONVERT(VARCHAR, [連番] + :shokuzaiCodeFrom) AS 企業食材CD
                   ,'（空いている食材コードです）' AS 企業食材名称
               FROM [Z_連番] WITH(NOLOCK)
              WHERE [連番] <= :subFromTo
 ) AS WK_空きｺｰﾄﾞ
    ON WK_空きｺｰﾄﾞ.[企業食材CD] = WK_食材情報.企業食材CD
 WHERE WK_食材情報.企業食材CD IS NULL
JOINSQL;
                //WK_食材情報がNULLなら空きコードに置き換える
                $search = 'WK_食材情報.[企業食材CD]';
                $replace = 'ISNULL(WK_食材情報.[企業食材CD], WK_空きｺｰﾄﾞ.[企業食材CD])';
                $sql = str_replace($search, $replace, $sql);
                $search = 'WK_食材情報.[企業食材名称]';
                $replace = 'ISNULL(WK_食材情報.[企業食材名称], WK_空きｺｰﾄﾞ.[企業食材名称])';
                $sql = str_replace($search, $replace, $sql);
                if ($searchFormData['registeredVisibleFlag'] === '0') {
                    //登録済み食材コードを表示しない場合、表示件数分のみ出力
                    $search = 'SELECT DISTINCT';
                    $replace = 'SELECT DISTINCT TOP ' . $searchFormData['pageLimit'];
                    $sql = str_replace($search, $replace, $sql);
                } else {
                    //登録済み食材コードを表示する場合、WHERE句は不要
                    $search = 'WHERE WK_食材情報.企業食材CD IS NULL';
                    $sql = str_replace($search, '', $sql);
                }
                $paramList['shokuzaiCodeFrom'] = ['type' => 'int', 'value' => (int)$searchFormData['shokuzaiCodeFrom'] - 1];
                $paramList['subFromTo'] = ['type' => 'int', 'value' => 1 + (int)$searchFormData['shokuzaiCodeTo'] - (int)$searchFormData['shokuzaiCodeFrom']];
        }

        //ORDER BY句
        if ($searchFormData['searchMethod'] === '3' || $searchFormData['shokuzaiCodeType'] === '1') {
            //食材名称検索 または 食材コードを文字列として扱う場合、文字型でソート
            $sql .= ' ORDER BY WK_食材情報.[企業食材CD] ';
        } else {
            //上記以外の場合、数値型でソート
            if ($searchFormData['searchMethod'] === '2') {
                //空きコード検索
                $sql .= ' ORDER BY CONVERT(NUMERIC, ISNULL(WK_食材情報.[企業食材CD], WK_空きｺｰﾄﾞ.[企業食材CD])) ';
            } else {
                $sql .= ' ORDER BY CONVERT(NUMERIC, WK_食材情報.[企業食材CD]) ';
            }
        }

        //パラメータのセット
        $stmt = $this->prepare($sql);
        foreach ($paramList as $paramName => $data) {
            switch ($data['type']) {
                case "int":
                    $stmt->bindIntValue($paramName, $data['value']);
                    break;
                case 'str':
                    $stmt->bindStrValue($paramName, $data['value']);
            }
        }
        return $stmt->selectPageData($pagingData);
    }

    /**
     * 関連企業の存在チェック
     *
     * @param array $searchFormData 検索条件
     * @return bool 関連企業の存在有無
     * @throws AspitDatabaseException DBエラー発生時
     */
    public function selectExistsRelatedKigyo(array $searchFormData): bool
    {
        $searchFormData += [
            'fcmode' => FcMode::NORMAL,
            'layerKigyo' => $this->getAspitSession()->workComCode()
        ];
        $stmt = $this->getSelectRelatedKigyoSqlStatement($searchFormData);
        return $stmt->selectExistData();
    }

    /**
     * 食材データ抽出用のメインとなるサブクエリと必要なパラメータのリストを生成する
     * ※パラメータのリストは [ パラメータ名 => ['type' => （int, stringなど）, 'value' => セットする値] ] となる
     *
     * @param array $searchFormData       検索条件
     * @param array $relatedKigyoCodeList 関連企業CDリスト
     * @param int   $prefixIndex          プレフィックス生成用のINDEX
     * @return array ['sql' => SQL, 'paramList' => パラメータのリスト]
     */
    private function selectShokuzaiDataSubQuery(array $searchFormData, array $relatedKigyoCodeList, int $prefixIndex): array
    {
        //サブクエリデータの取得
        $subQueryShokuzai = $this->selectShokuzaiDataSubQueryShokuzai($searchFormData, $relatedKigyoCodeList, $prefixIndex);
        $subQueryHanseihin = $this->selectShokuzaiDataSubQueryHanseihin($searchFormData, $relatedKigyoCodeList, $prefixIndex);
        //返却データの生成
        $sql = $subQueryShokuzai['sql'] . ' UNION ' . $subQueryHanseihin['sql'];
        $paramList = $subQueryShokuzai['paramList'] + $subQueryHanseihin['paramList'];

        return compact('sql', 'paramList');
    }

    /**
     * 食材データ抽出用のメインとなるサブクエリと必要なパラメータのリストを生成する（食材部分）
     *
     * @param array $searchFormData       検索条件
     * @param array $relatedKigyoCodeList 関連企業CDリスト
     * @param int   $prefixIndex          プレフィックス生成用のINDEX
     * @return array ['sql' => SQL, 'paramList' => パラメータのリスト]
     */
    private function selectShokuzaiDataSubQueryShokuzai(array $searchFormData, $relatedKigyoCodeList, int $prefixIndex): array
    {
        //SQL生成
        $sql = <<<SQL
SELECT [M_業者企業食材].[企業CD]
      ,[M_業者企業食材].[企業食材CD]
      ,ISNULL([M_企業食材].[企業食材名称], [M_業者企業食材].[企業食材名称]) AS 企業食材名称
      ,ISNULL([M_業者企業食材].[規格], '') AS 規格
      ,CASE WHEN [M_企業食材].[企業CD] IS NOT NULL THEN [M_企業食材].[大分類CD] ELSE [M_業者企業食材].[大分類CD] END AS 大分類CD
      ,CASE WHEN [M_企業食材].[企業CD] IS NOT NULL THEN [M_企業食材].[中分類CD] ELSE [M_業者企業食材].[中分類CD] END AS 中分類CD
  FROM [M_業者企業食材] WITH(NOLOCK)
 INNER JOIN [M_企業仕入先] WITH(NOLOCK)
    ON [M_企業仕入先].[企業CD]   = [M_業者企業食材].[企業CD]
   AND [M_企業仕入先].[仕入先CD] = [M_業者企業食材].[業者CD]
  LEFT JOIN [M_企業食材] WITH(NOLOCK)
    ON [M_企業食材].[企業CD]     = [M_業者企業食材].[企業CD]
   AND [M_企業食材].[企業食材CD] = [M_業者企業食材].[企業食材CD]
   AND [M_企業食材].[半製品区分] = 0
 WHERE [M_業者企業食材].[企業CD] IN (:kigyoCodeList)
SQL;
        //パラメータ名のプレフィックス
        $prefix = 'shokuzaiSubQuery_' . $prefixIndex . '_';
        //関連企業による絞り込み
        $paramList = [];
        foreach ($relatedKigyoCodeList as $key => $value) {
            $paramName = $prefix . 'kigyoCode_' . str_pad((string)$key, 3, '0', STR_PAD_LEFT);
            $paramList[$paramName] = ['type' => 'int', 'value' => $value];
        }
        $sql = str_replace(':kigyoCodeList', ':' . implode(',:', array_keys($paramList)), $sql);

        //コード、または名称による絞り込み
        if ($searchFormData['searchMethod'] === '3') {
            //企業食材名称検索の場合、名称による絞り込み
            $shokuzaiPrefix = $prefix . 'shokuzai_';
            $shokuzaiCriteria = $this->getNameCriteria($searchFormData, 'shokuzaiName', $shokuzaiPrefix, false);
            $kikakuPrefix = $prefix . 'kikaku_';
            $kikakuCriteria = $this->getNameCriteria($searchFormData, 'kikaku', $kikakuPrefix, false);
        } else {
            //上記以外の場合、コードによる絞り込み
            $shokuzaiCriteria = $this->getCodeCriteria($searchFormData, $prefix, false);
            $kikakuCriteria = ['sql' => '', 'paramList' => []];
        }
        $sql .= $shokuzaiCriteria['sql'] . $kikakuCriteria['sql'];
        $paramList += $shokuzaiCriteria['paramList'] + $kikakuCriteria['paramList'];

        return compact('sql', 'paramList');
    }

    /**
     * 食材データ抽出用のメインとなるサブクエリと必要なパラメータのリストを生成する（半製品部分）
     *
     * @param array $searchFormData       検索条件
     * @param array $relatedKigyoCodeList 関連企業CDリスト
     * @param int   $prefixIndex          プレフィックス生成用のINDEX
     * @return array ['sql' => SQL, 'paramList' => パラメータのリスト]
     */
    private function selectShokuzaiDataSubQueryHanseihin(array $searchFormData, $relatedKigyoCodeList, int $prefixIndex): array
    {
        //SQL生成
        $sql = <<<SQL
SELECT [M_企業食材].[企業CD]
      ,[M_企業食材].[企業食材CD]
      ,[M_企業食材].[企業食材名称]
      ,'' AS 規格
      ,[M_企業食材].[大分類CD]
      ,[M_企業食材].[中分類CD]
  FROM [M_企業食材] WITH(NOLOCK)
 WHERE [M_企業食材].[企業CD] IN (:kigyoCodeList)
   AND [M_企業食材].[半製品区分] = 1
SQL;
        //パラメータ名のプレフィックス
        $prefix = 'hanseihinSubQuery_' . $prefixIndex . '_';
        //関連企業による絞り込み
        $paramList = [];
        foreach ($relatedKigyoCodeList as $key => $value) {
            $paramName = $prefix . 'kigyoCode_' . str_pad((string)$key, 3, '0', STR_PAD_LEFT);
            $paramList[$paramName] = ['type' => 'int', 'value' => $value];
        }
        $sql = str_replace(':kigyoCodeList', ':' . implode(',:', array_keys($paramList)), $sql);

        //コード、または名称による絞り込み
        if ($searchFormData['searchMethod'] === '3') {
            //企業食材名称検索の場合、名称による絞り込み
            $hanseihinCriteria = $this->getNameCriteria($searchFormData, 'shokuzaiName', $prefix, true);
        } else {
            //上記以外の場合、コードによる絞り込み
            $hanseihinCriteria = $this->getCodeCriteria($searchFormData, $prefix, true);
        }
        $sql .= $hanseihinCriteria['sql'];
        $paramList += $hanseihinCriteria['paramList'];

        return compact('sql', 'paramList');
    }

    /**
     * 関連企業CDを取得する
     *
     * @param array $searchFormData 検索条件
     * @return array 関連企業CDのリスト
     * @throws AspitDatabaseException DBエラー発生時
     */
    private function selectRelatedKigyoCode(array $searchFormData): array
    {
        $stmt = $this->getSelectRelatedKigyoSqlStatement($searchFormData);
        $result = $stmt->selectFirstCol();
        $result[] = $searchFormData['fcmode'] === FcMode::SVR ? $searchFormData['layerKigyo'] : $this->getAspitSession()->workComCode();

        return $result;
    }

    /**
     * 関連企業CDを取得する
     *
     * @param array $searchFormData 検索条件
     * @return AspitStatement SQLステートメント
     * @throws AspitDatabaseException DBエラー発生時
     */
    private function getSelectRelatedKigyoSqlStatement(array $searchFormData): AspitStatement
    {
        //SQL構築
        $sql = <<<SQL
SELECT [関連企業CD] AS [企業CD]
  FROM [MNT_関連企業登録設定] WITH(NOLOCK)
 WHERE [企業CD] = :kigyoCode
SQL;
        //SQL実行
        $stmt = $this->prepare($sql);
        $stmt->bindIntValue('kigyoCode', $searchFormData['fcmode'] === FcMode::SVR ? $searchFormData['layerKigyo'] : $this->getAspitSession()->workComCode());

        return $stmt;
    }

    /**
     * 食材名称、規格名称の抽出条件生成用データを返却する
     *
     * @param array  $searchFormData 検索フォームデータ
     * @param string $textBoxId      名称入力テキストボックスのID
     * @param string $prefix         パラメータ名のプレフィックス
     * @param bool   $isHanseihin    半製品であるかどうか
     * @return array  ['sql' => SQL, 'paramList' => パラメータのリスト]
     */
    private function getNameCriteria(array $searchFormData, string $textBoxId, string $prefix, bool $isHanseihin): array
    {
        $sql = '';
        $paramList = [];
        if ($searchFormData[$textBoxId] !== "") {
            //入力値があれば、半角区切りで条件式の生成
            $queryList = [];
            $shokuzaiNameList = preg_split('/ +/', str_replace('　', ' ', $searchFormData[$textBoxId]));
            foreach ($shokuzaiNameList as $index => $value) {
                $tableName = $isHanseihin ? '[M_企業食材]' : '[M_業者企業食材]';
                $paramName = $prefix . 'shokuzaiName_' . str_pad((string)$index, 3, '0', STR_PAD_LEFT);
                if ($textBoxId === 'shokuzaiName') {
                    array_push($queryList, '(' . $tableName . '.[企業食材名称] LIKE :' . $paramName . ' OR ' . $tableName . '.[企業食材ｶﾅ名称] LIKE :' . $paramName . '_Kana)');
                } else {
                    array_push($queryList, '([M_業者企業食材].[規格] LIKE :' . $paramName . ' OR [M_業者企業食材].[規格ｶﾅ名称] LIKE :' . $paramName . '_Kana)');
                }
                $paramList[$paramName] = ['type' => 'str', 'value' => $this->formatToFuzzySearch($value)];
                $paramList[$paramName . '_Kana'] = ['type' => 'str', 'value' => $this->formatToFuzzySearch($value)];
            }
            if ($searchFormData[$textBoxId . 'Method'] === '0') {
                //すべて含む
                $sql = ' AND (' . implode(' AND ', $queryList) . ')';
            } else {
                //いずれかを含む
                $sql = ' AND (' . implode(' OR ', $queryList) . ')';
            }
        }
        return compact('sql', 'paramList');
    }

    /**
     * 食材コードの抽出条件生成用データを返却する
     *
     * @param array  $searchFormData 検索フォームデータ
     * @param string $prefix         パラメータ名のプレフィックス
     * @param bool   $isHanseihin    半製品であるかどうか
     * @return array  ['sql' => SQL, 'paramList' => パラメータのリスト]
     * @return array SQL生成データ
     */
    private function getCodeCriteria(array $searchFormData, string $prefix, bool $isHanseihin): array
    {
        $sql = '';
        $paramList = [];
        $tableName = $isHanseihin ? '[M_企業食材]' : '[M_業者企業食材]';
        switch ($searchFormData['shokuzaiCodeMethod']) {
            case CodeMethod::VALUE:
                //FROM未入力なら条件不要
                if ($searchFormData['shokuzaiCodeFrom'] !== '') {
                    $paramName = $prefix . 'shokuzaiCodeFrom';
                    $sql = ' AND ' . $tableName . '.[企業食材CD] = :' . $paramName;
                    $paramList[$paramName] = ['type' => 'str', 'value' => $searchFormData['shokuzaiCodeFrom']];
                }
                break;
            case CodeMethod::MULTIPLE:
                //テキストエリア未入力なら条件不要
                if ($searchFormData['shokuzaiCodeMulti'] !== '') {
                    $shokuzaiCodeList = explode(',', trim($searchFormData['shokuzaiCodeMulti']));
                    foreach ($shokuzaiCodeList as $index => $value) {
                        $paramName = $prefix . 'shokuzaiCode' . str_pad((string)$index, 3, '0', STR_PAD_LEFT);
                        $paramList[$paramName] = ['type' => 'str', 'value' => $value];
                    }
                    $sql = ' AND ' . $tableName . '.[企業食材CD] IN (:' . implode(',:', array_keys($paramList)) . ')';
                }
                break;
            case CodeMethod::FORWARD_MATCH:
                //FROM未入力なら条件不要
                if ($searchFormData['shokuzaiCodeFrom'] !== '') {
                    $paramName = $prefix . 'shokuzaiCode';
                    $sql = ' AND ' . $tableName . '.[企業食材CD] LIKE :' . $paramName;
                    $paramList[$paramName] = ['type' => 'str', 'value' => $this->formatToForwardMatch($searchFormData['shokuzaiCodeFrom'])];
                }
                break;
            default:
                //範囲指定
                if ($searchFormData['shokuzaiCodeType'] === '0') {
                    //食材コードを数値として扱う場合
                    if ($searchFormData['shokuzaiCodeFrom'] !== '') {
                        $paramName = $prefix . 'shokuzaiCodeFrom';
                        $sql .= ' AND CASE WHEN IsNUMERIC(' . $tableName . '.[企業食材CD]) = 1 ';
                        $sql .= '           AND ISNULL(' . $tableName . ".[企業食材CD], '') <> '' ";
                        $sql .= '     THEN CONVERT(NUMERIC, ' . $tableName . '.[企業食材CD]) ELSE 0 END >= :' . $paramName;
                        $paramList[$paramName] = ['type' => 'int', 'value' => $searchFormData['shokuzaiCodeFrom']];
                    }
                    if ($searchFormData['shokuzaiCodeTo'] !== '') {
                        $paramName = $prefix . 'shokuzaiCodeTo';
                        $sql .= ' AND CASE WHEN IsNUMERIC(' . $tableName . '.[企業食材CD]) = 1 ';
                        $sql .= '           AND ISNULL(' . $tableName . ".[企業食材CD], '') <> '' ";
                        $sql .= '     THEN CONVERT(NUMERIC, ' . $tableName . '.[企業食材CD]) ELSE 0 END <= :' . $paramName;
                        $paramList[$paramName] = ['type' => 'int', 'value' => $searchFormData['shokuzaiCodeTo']];
                    }
                } else {
                    //食材コードを文字列として扱う場合
                    if ($searchFormData['shokuzaiCodeFrom'] !== '') {
                        $paramName = $prefix . 'shokuzaiCodeFrom';
                        $sql .= ' AND ' . $tableName . '.[企業食材CD] >= :' . $paramName;
                        $paramList[$paramName] = ['type' => 'str', 'value' => $searchFormData['shokuzaiCodeFrom']];
                    }
                    if ($searchFormData['shokuzaiCodeTo'] !== '') {
                        $paramName = $prefix . 'shokuzaiCodeTo';
                        $sql .= ' AND ' . $tableName . '.[企業食材CD] <= :' . $paramName;
                        $paramList[$paramName] = ['type' => 'str', 'value' => $searchFormData['shokuzaiCodeTo']];
                    }
                }
        }
        if ($searchFormData['shokuzaiCodeType'] === '0') {
            //食材コードを数値として扱う場合
            $sql .= ' AND IsNUMERIC(' . $tableName . '.[企業食材CD]) = 1 ';
        }
        $sql .= " AND ISNULL(" . $tableName . ".[企業食材CD], '') <> '' ";
        return compact('sql', 'paramList');
    }
}
