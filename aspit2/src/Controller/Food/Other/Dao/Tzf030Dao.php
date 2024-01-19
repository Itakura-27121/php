<?php
/**
 * Aspit
 */
declare(strict_types=1);

namespace App\Controller\Food\Other\Dao;

//インポート
use App\Common\Dao\Food\BaseAspitFoodDao;
use App\Common\Dao\ParameterInfoList;
use App\Common\Enum\Food\CodeMethod;
use App\Common\Exception\AspitDatabaseArgumentException;
use App\Common\Exception\AspitDatabaseException;
use App\Common\Exception\AspitNoRecordException;
use App\Common\Exception\AspitRecordLimitOverException;
use App\Common\Item\AspitItem;
use App\Common\Item\PagingItem;
use App\Controller\Food\Other\Tzf030Controller;
use PDO;

/**
 * 「内部設定画面」画面のDAOクラス。
 *
 * @category DataAccessObject
 * @version  Rev 23.10.2  V2A9-505 内部設定画面の作成（s-1230） 新規作成 by 森口
 */
class Tzf030Dao extends BaseAspitFoodDao
{
    /**
     * コンストラクタ。
     *
     * @param AspitItem $info         Aspit基盤情報。
     * @param int       $connectionNo 接続番号
     */
    public function __construct(AspitItem $info, int $connectionNo)
    {
        parent::__construct($info, $connectionNo);
    }

    //region index等での利用を想定したメソッド群

    /**
     * モジュールセレクトボックス用リストの取得処理
     *
     * @return array モジュールセレクトボックス用リスト
     * @throws AspitDatabaseException DBエラー発生時
     */
    public function selectModuleSettingList(): array
    {
        //SQL構築
        $sql = <<<SQL
SELECT [モジュール]
  FROM [MNT_内部設定] WITH(NOLOCK)
SQL;
        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        //１項目の全行取得
        return $stmt->selectFirstCol();

    }

    /**
     * 検索条件の取得処理
     *
     * @param string $selectRecodeNo レコード番号
     * @return array 検索条件情報
     * @throws AspitDatabaseException DBエラー発生時
     */
    public function selectSearchCondition(string $selectRecodeNo): array
    {
        //SQL構築
        $sql = <<<SQL
SELECT [検索項目]
  FROM [MNT_内部設定] WITH(NOLOCK)
 WHERE [レコード番号] = :recordNo
SQL;
        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindIntValue('recordNo', $selectRecodeNo);
        try {
            //単一項目取得
            return explode(',', $stmt->selectFirstData());
        } catch (AspitNoRecordException $e) {
            return [];
        }
    }

    /**
     * 内部設定データの取得処理
     *
     * @param string $recodeNo レコード番号
     * @return array 検索条件情報
     * @throws AspitDatabaseException DBエラー発生時
     * @throws AspitNoRecordException データ無し時
     */
    public function selectSettingDataList(string $recodeNo): array
    {
        //SQL構築
        $sql = <<<SQL
SELECT [レコード番号]
     , [DB接続先区分]
     , [検索テーブル]
     , [検索項目]
     , [表示項目]
     , [更新対象テーブル]
     , [削除有無]
     , [更新者設定]
     , [更新日設定]
  FROM [MNT_内部設定] WITH(NOLOCK)
 WHERE [レコード番号] = :recordNo
SQL;
        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindIntValue('recordNo', $recodeNo);
        //1行の全項目取得
        return $stmt->selectFirstRow();
    }

    /**
     * 内部設定明細データの取得処理
     *
     * @param string $recodeNo レコード番号
     * @return array 検索条件情報
     * @throws AspitDatabaseException DBエラー発生時
     */
    public function selectSettingDataMeisaiList(string $recodeNo): array
    {
        //SQL構築
        $sql = <<<SQL
SELECT [レコード番号]
     , [項目名]
     , [入力方法]
     , [桁数]
     , REPLACE([登録コード], CHAR(13) + CHAR(10), '') AS 登録コード
     , [コード内容]
  FROM [MNT_内部設定明細] WITH(NOLOCK)
 WHERE [レコード番号] = :recordNo
 ORDER BY [レコード番号]
        , [項目名]
SQL;
        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindIntValue('recordNo', $recodeNo);
        //全項目取得
        return $stmt->selectArrayData();
    }

    /**
     * 更新用[WTM_内部設定画面]取得処理。
     *
     * @param string $createDateTime [WTM_内部設定画面].[作成日時]
     * @throws AspitDatabaseException DBエラー発生時
     */
    public function selectWorkMainForUpdate(string $createDateTime): array
    {
//SQL構築
        $sql = <<<SQL
SELECT [行番号]
     , [レコード番号]
     , [主キー]
     , [主キーの値]
     , [削除区分]
  FROM [WTM_内部設定画面] WITH(NOLOCK)
 WHERE [作成日時] = :createDateTime
   AND [AspitID] = :aspitId
SQL;
        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindStrValue('createDateTime', $createDateTime);
        $stmt->bindStrValue('aspitId', $this->getAspitID());
        //全項目取得
        return $stmt->selectArrayData();
    }

    /**
     * 更新用[WTM_内部設定画面_サブ]取得処理。
     *
     * @param string $createDateTime [WTM_内部設定画面_サブ].[作成日時]
     * @param string $rowNumber      [WTM_内部設定画面_サブ].[行番号]
     * @throws AspitDatabaseException DBエラー発生時
     */
    public function selectWorkSubForUpdate(string $createDateTime, string $rowNumber): array
    {
//SQL構築
        $sql = <<<SQL
SELECT [行番号]
    , [更新する項目]
    , [更新する値]
  FROM [WTM_内部設定画面_サブ] WITH(NOLOCK)
 WHERE [作成日時] = :createDateTime
   AND [AspitID] = :aspitId
   AND [行番号] = :rowNumber
SQL;
        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindStrValue('createDateTime', $createDateTime);
        $stmt->bindStrValue('aspitId', $this->getAspitID());
        $stmt->bindIntValue('rowNumber', $rowNumber);
        //全項目取得
        return $stmt->selectArrayData();
    }

    /**
     * ワーク登録用データの取得処理
     *
     * @param array $searchItem       検索条件
     * @param array $searchMeisaiItem 検索明細条件
     * @param array $requestData      検索条件（画面項目）
     * @return array 検索結果
     * @throws AspitDatabaseException DBエラー発生時
     * @throws AspitRecordLimitOverException 検索結果最大件数超過時
     */
    public function selectUpdateItemList(array $searchItem, array $searchMeisaiItem, array $requestData): array
    {
        $searchTable = $searchItem['検索テーブル'];
        $updateTable = $searchItem['更新対象テーブル'];

        //SQL構築
        $searchList = array_map(function ($item) use ($searchTable) {
            // 表示項目にテーブル名が設定してある場合を考慮
            if (strstr($item, '.')) {
                return $item;
            } else {
                return $searchTable . '.' . $item;
            }
        }, explode(',', $searchItem['表示項目']));
        $updateItemList = array_map(function ($item) {
            return 'UT.' . $item['項目名'] . ' AS 更新' . $item['項目名'];
        }, $searchMeisaiItem);
        $searchItemList = array_map(function ($item) use ($searchTable) {
            // 検索項目にテーブル名が設定してある場合を考慮
            if (strstr($item, '.')) {
                return $item . ' AS 検索' . mb_substr($item, mb_strrpos($item, '.') + 1, mb_strlen($item));
            } else {
                return $searchTable . '.' . $item . ' AS 検索' . $item;
            }
        }, explode(',', $searchItem['検索項目']));
        $selectList = array_merge($searchList, $updateItemList, $searchItemList);

        // 結合条件の生成
        $searchConditionList = explode(',', $searchItem['検索項目']);
        $onList = array_map(function ($searchCondition) use ($searchTable) {
            // 検索テーブルにテーブル結合が登録され、検索項目にテーブル名が設定してある場合を考慮
            if (strstr($searchCondition, '.')) {
                return $searchCondition . ' = UT.' . mb_substr($searchCondition, mb_strrpos($searchCondition, '.') + 1, mb_strlen($searchCondition));
            } else {
                return $searchTable . '.' . $searchCondition . ' = UT.' . $searchCondition;
            }
        }, $searchConditionList);

        // 検索条件の生成
        $whereConditionList = [];
        $parameterInfoList = new ParameterInfoList();
        $i = 0;
        foreach ($searchConditionList as $searchCondition) {
            $codeFrom = 'codeFrom_' . str_pad((string)$i, 3, '0', STR_PAD_LEFT);
            $codeTo = 'codeTo_' . str_pad((string)$i, 3, '0', STR_PAD_LEFT);
            $codeMethod = 'codeMethod_' . str_pad((string)$i, 3, '0', STR_PAD_LEFT);

            switch ($requestData[$codeMethod]) {
                case CodeMethod::VALUE:
                    if ($this->notEmpty($requestData[$codeFrom])) {
                        // 検索テーブルにテーブル結合が登録され、検索項目にテーブル名が設定してある場合を考慮
                        if (strstr($searchCondition, '.')) {
                            $whereConditionList[] = $searchCondition . ' = :' . $codeFrom;
                        } else {
                            $whereConditionList[] = $searchTable . '.' . $searchCondition . ' = :' . $codeFrom;
                        }
                        $parameterInfoList->addStrValue($codeFrom, $requestData[$codeFrom]);
                    }
                    break;
                case CodeMethod::RANGE:
                    if ($this->notEmpty($requestData[$codeFrom])) {
                        // 検索テーブルにテーブル結合が登録され、検索項目にテーブル名が設定してある場合を考慮
                        if (strstr($searchCondition, '.')) {
                            $whereConditionList[] = $searchCondition . ' >= :' . $codeFrom;
                        } else {
                            $whereConditionList[] = $searchTable . '.' . $searchCondition . ' >= :' . $codeFrom;
                        }
                        $parameterInfoList->addStrValue($codeFrom, $requestData[$codeFrom]);
                    }
                    if ($this->notEmpty($requestData[$codeTo])) {
                        // 検索テーブルにテーブル結合が登録され、検索項目にテーブル名が設定してある場合を考慮
                        if (strstr($searchCondition, '.')) {
                            $whereConditionList[] = $searchCondition . ' <= :' . $codeTo;
                        } else {
                            $whereConditionList[] = $searchTable . '.' . $searchCondition . ' <= :' . $codeTo;
                        }
                        $parameterInfoList->addStrValue($codeTo, $requestData[$codeTo]);
                    }
                    break;
            }
            $i++;
        }

        $limitPlus1 = Tzf030Controller::SEARCH_RECORD_LIMIT + 1;
        $sql = 'SELECT TOP ' . $limitPlus1 . ' ROW_NUMBER() OVER(ORDER BY ' . implode(',', $searchList) . ') AS 行番号, ' . implode(' , ', $selectList);
        $sql .= ' FROM ' . $searchTable;
        $sql .= ' LEFT OUTER JOIN ' . $updateTable . ' UT ';
        $sql .= ' ON ' . implode(' AND ', $onList);
        if ($this->notEmpty($whereConditionList)) {
            $sql .= ' WHERE ' . implode(' AND ', $whereConditionList);
        }
        $sql .= ' ORDER BY ' . implode(',', $searchList);

        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindParameterInfoList($parameterInfoList);
        //全項目取得
        $result = $stmt->selectArrayData();
        if (count($result) > Tzf030Controller::SEARCH_RECORD_LIMIT) {
            throw new AspitRecordLimitOverException(Tzf030Controller::SEARCH_RECORD_LIMIT);
        }
        return $result;
    }

    /**
     * 内部設定明細レイヤ表示項目の取得処理
     *
     * @param array $searchItem  検索条件
     * @param array $requestData 検索条件（画面項目）
     * @return array 検索結果
     * @throws AspitDatabaseException DBエラー発生時
     */
    public function selectDisplayItemList(array $searchItem, array $requestData): array
    {
        $searchTable = $searchItem['検索テーブル'];
        $updateTable = $searchItem['更新対象テーブル'];

        //SQL構築
        $searchList = array_map(function ($item) use ($searchTable) {
            // 表示項目にテーブル名が設定してある場合を考慮
            if (strstr($item, '.')) {
                return $item;
            } else {
                return $searchTable . '.' . $item;
            }
        }, explode(',', $searchItem['表示項目']));

        // 結合条件の生成
        $searchConditionList = explode(',', $searchItem['検索項目']);
        $onList = array_map(function ($searchCondition) use ($searchTable) {
            // 検索テーブルにテーブル結合が登録され、検索項目にテーブル名が設定してある場合を考慮
            if (strstr($searchCondition, '.')) {
                return $searchCondition . ' = UT.' . mb_substr($searchCondition, mb_strrpos($searchCondition, '.') + 1, mb_strlen($searchCondition));
            } else {
                return $searchTable . '.' . $searchCondition . ' = UT.' . $searchCondition;
            }
        }, $searchConditionList);

        // 検索条件の生成
        $whereConditionList = [];
        $parameterInfoList = new ParameterInfoList();
        $i = 0;
        foreach ($searchConditionList as $searchCondition) {
            $codeFrom = 'codeFrom_' . str_pad((string)$i, 3, '0', STR_PAD_LEFT);
            $codeTo = 'codeTo_' . str_pad((string)$i, 3, '0', STR_PAD_LEFT);
            $codeMethod = 'codeMethod_' . str_pad((string)$i, 3, '0', STR_PAD_LEFT);

            switch ($requestData[$codeMethod]) {
                case CodeMethod::VALUE:
                    if ($this->notEmpty($requestData[$codeFrom])) {
                        // 検索テーブルにテーブル結合が登録され、検索項目にテーブル名が設定してある場合を考慮
                        if (strstr($searchCondition, '.')) {
                            $whereConditionList[] = $searchCondition . ' = :' . $codeFrom;
                        } else {
                            $whereConditionList[] = $searchTable . '.' . $searchCondition . ' = :' . $codeFrom;
                        }
                        $parameterInfoList->addIntValue($codeFrom, $requestData[$codeFrom]);
                    }
                    break;
                case CodeMethod::RANGE:
                    if ($this->notEmpty($requestData[$codeFrom])) {
                        // 検索テーブルにテーブル結合が登録され、検索項目にテーブル名が設定してある場合を考慮
                        if (strstr($searchCondition, '.')) {
                            $whereConditionList[] = $searchCondition . ' >= :' . $codeFrom;
                        } else {
                            $whereConditionList[] = $searchTable . '.' . $searchCondition . ' >= :' . $codeFrom;
                        }
                        $parameterInfoList->addIntValue($codeFrom, $requestData[$codeFrom]);
                    }
                    if ($this->notEmpty($requestData[$codeTo])) {
                        // 検索テーブルにテーブル結合が登録され、検索項目にテーブル名が設定してある場合を考慮
                        if (strstr($searchCondition, '.')) {
                            $whereConditionList[] = $searchCondition . ' <= :' . $codeTo;
                        } else {
                            $whereConditionList[] = $searchTable . '.' . $searchCondition . ' <= :' . $codeTo;
                        }
                        $parameterInfoList->addIntValue($codeTo, $requestData[$codeTo]);
                    }
                    break;
            }
            $i++;
        }

        $sql = 'SELECT ROW_NUMBER() OVER(ORDER BY ' . implode(',', $searchList) . ') AS 行番号, ' . implode(' , ', $searchList);
        $sql .= ' FROM ' . $searchTable;
        $sql .= ' LEFT OUTER JOIN ' . $updateTable . ' UT ';
        $sql .= ' ON ' . implode(' AND ', $onList);
        if ($this->notEmpty($whereConditionList)) {
            $sql .= ' WHERE ' . implode(' AND ', $whereConditionList);
        }
        $sql .= ' ORDER BY ' . implode(',', $searchList);

        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindParameterInfoList($parameterInfoList);
        //全項目取得
        return $stmt->selectArrayData();
    }

    /**
     * 内部設定明細レイヤ表示データ取得処理。
     *
     * @param string     $createDateTime  作成日時
     * @param PagingItem $pagingData      ページネーション用
     * @param array      $displayItemList 表示項目データ
     * @return PagingItem 検索結果
     * @throws AspitDatabaseException
     */
    public function selectSearchSettingMeisai(string $createDateTime, PagingItem $pagingData, array $displayItemList): PagingItem
    {
        // WTM_内部設定画面の取得
        $workDataList = $this->selectWork($createDateTime, $pagingData);
        $workDataList->data = array_map(function ($data) use ($displayItemList) {
            $primaryKeyList = array_map(function ($primaryKey) {
                if (strstr($primaryKey, '.')) {
                    $primaryKey = mb_substr($primaryKey, mb_strrpos($primaryKey, '.') + 1, mb_strlen($primaryKey));
                }
                return '検索' . $primaryKey;
            }, explode(',', $data['主キー']));
            $primaryKeyDataList = explode(',', $data['主キーの値']);
            $return = array_merge($data, array_combine($primaryKeyList, $primaryKeyDataList));
            foreach ($displayItemList as $displayItem) {
                if ($displayItem['行番号'] == $data['行番号']) {
                    return array_merge($displayItem, $return);
                }
            }
            return $return;
        }, $workDataList->data);


        // WTM_内部設定画面_サブの取得
        $pagingData->data = array_map(function ($workData) use ($createDateTime) {
            $workMeisaiDataList = $this->selectWorkSub($createDateTime, $workData);
            foreach ($workMeisaiDataList as $workMeisaiData) {
                $workData['更新' . $workMeisaiData['更新する項目']] = $workMeisaiData['更新する値'];
            }
            return $workData;
        }, $workDataList->data);
        return $pagingData;
    }

    /**
     * [WTM_内部設定画面]の取得処理。
     *
     * @param string     $createDateTime 作成日時
     * @param PagingItem $pagingData     ページネーション用
     * @return PagingItem WTM_内部設定画面
     * @throws AspitDatabaseException
     */
    public function selectWork(string $createDateTime, PagingItem $pagingData): PagingItem
    {
        //SQL構築
        $sql = <<<SQL
SELECT [行番号]
     , [レコード番号]
     , [主キー]
     , [主キーの値]
     , [削除区分]
  FROM [WTM_内部設定画面] WITH(NOLOCK)
 WHERE [作成日時] = :createDateTime
   AND [AspitID] = :aspitId
SQL;
        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindStrValue('createDateTime', $createDateTime);
        $stmt->bindStrValue('aspitId', $this->getAspitID());
        //全項目取得
        return $stmt->selectPageData($pagingData);
    }

    /**
     * [WTM_内部設定画面_サブ]の取得処理。
     *
     * @param string $createDateTime 作成日時
     * @param array  $workData       ページネーション用ワークデータ
     * @return array WTM_内部設定画面_サブ
     * @throws AspitDatabaseException DBエラー発生時
     */
    public function selectWorkSub(string $createDateTime, array $workData): array
    {
        //SQL構築
        $sql = <<<SQL
SELECT [行番号]
     , [更新する項目]
     , [更新する値]
  FROM [WTM_内部設定画面_サブ] WITH(NOLOCK)
 WHERE [作成日時] = :createDateTime
   AND [AspitID] = :aspitId
   AND [行番号] = :rowNumber
SQL;
        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindStrValue('createDateTime', $createDateTime);
        $stmt->bindStrValue('aspitId', $this->getAspitID());
        $stmt->bindIntValue('rowNumber', $workData['行番号']);
        //全項目取得
        return $stmt->selectArrayData();
    }

    /**
     * 更新対象テーブルレコード存在チェック
     *
     * @param array  $searchConditionList 検索項目リスト
     * @param string $updateTable         更新対象テーブル
     * @param array  $keyDataList         検索条件
     * @throws AspitDatabaseException DBエラー発生時
     */
    private function selectExistsUpdateTable(array $searchConditionList, string $updateTable, array $keyDataList): bool
    {
        //SQL生成
        $sql = 'SELECT *';
        $sql .= ' FROM ' . $updateTable;
        $sql .= ' WHERE ';

        // 検索条件の生成
        $parameterInfoList = new ParameterInfoList();
        $whereList = array_map(function ($searchCondition, $targetData, $index) use ($parameterInfoList) {
            $index = str_pad((string)$index, 3, '0', STR_PAD_LEFT);
            $parameterInfoList->addIntValue('code_' . $index, $targetData);
            return $searchCondition . ' = :code_' . $index;
        }, $searchConditionList, $keyDataList, range(0, count($searchConditionList) - 1));
        $sql .= implode(' AND ', $whereList);

        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindParameterInfoList($parameterInfoList);
        //存在チェック
        return $stmt->selectExistData();
    }

    /**
     * 項目説明の取得処理
     *
     * @param string $recodeNo レコード番号
     * @param string $itemName 項目名
     * @return array 項目説明情報
     * @throws AspitDatabaseException|AspitNoRecordException DBエラー発生時
     */
    public function selectItemDescription(string $recodeNo, string $itemName): array
    {
        //SQL構築
        $sql = <<<SQL
SELECT [MNT_内部設定明細].[項目名]
     , [MNT_内部設定明細].[内部設定方法]
  FROM [MNT_内部設定明細] WITH(NOLOCK)
 WHERE [MNT_内部設定明細].[レコード番号] = :recordNo
   AND [MNT_内部設定明細].[項目名] = :itemName
SQL;
        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindIntValue('recordNo', $recodeNo);
        $stmt->bindStrValue('itemName', $itemName);
        //1行の全項目取得
        return $stmt->selectFirstRow();
    }

    //endregion

    //region テーブルの操作関連のメソッド群

    /**
     * テーブル削除
     *
     * @param string $updateTable         更新対象テーブル
     * @param array  $searchConditionList 検索条件
     * @param array  $targetDataKeyList   削除対象キーリスト
     * @throws AspitDatabaseException DBエラー発生時
     */
    public function deleteTable(string $updateTable, array $searchConditionList, array $targetDataKeyList): int
    {
        //SQL構築
        $sql = 'DELETE FROM ' . $updateTable;
        $sql .= ' WHERE ';

        // 検索条件の生成
        $parameterInfoList = new ParameterInfoList();
        $whereList = array_map(function ($searchCondition, $targetDataKey, $index) use ($parameterInfoList) {
            $parameterInfoList->addIntValue('code_' . $index, $targetDataKey);
            return $searchCondition . ' = :code_' . $index;
        }, $searchConditionList, $targetDataKeyList, range(0, count($searchConditionList) - 1));
        $sql .= implode(' AND ', $whereList);

        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindParameterInfoList($parameterInfoList);
        //SQL実行
        return $stmt->executeSql();
    }

    /**
     * 内部設定一覧用レコード取得処理（ページネーションあり）
     *
     * @param array      $requestData 検索条件
     * @param PagingItem $pagingData  ページネーション用
     * @return PagingItem 検索結果
     * @throws AspitDatabaseException DBエラー発生時
     */
    public function selectSearchMeisai(array $requestData, PagingItem $pagingData): PagingItem
    {
        //SQL構築(件数取得)
        $sql = <<<SQL
SELECT
  [レコード番号]
, [モジュール]
, [内部設定名]
, [内部設定内容]
 FROM [MNT_内部設定] WITH(NOLOCK)
SQL;
        // 検索条件の生成
        $whereList = [];
        if ($this->notEmpty($requestData['recordNo'])) {
            $whereList[] = ' [レコード番号] = :recordNo ';
        }
        if ($this->notEmpty($requestData['module'])) {
            $whereList[] = ' [モジュール] = :module ';
        }
        if (!empty($whereList)) {
            $sql .= ' WHERE ' . implode(' AND ', $whereList);
        }

        $sql .= ' ORDER BY [レコード番号] ';

        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        if ($this->notEmpty($requestData['recordNo'])) {
            $stmt->bindIntValue('recordNo', $requestData['recordNo']);
        }
        if ($this->notEmpty($requestData['module'])) {
            $stmt->bindStrValue('module', $requestData['module']);
        }
        return $stmt->selectPageData($pagingData);
    }
    //endregion

    //region ワークテーブル処理のメソッド

    /**
     * ワークテーブル削除処理。
     *
     * @param $createDateTime [WTM_内部設定画面].[作成日時]/[WTM_内部設定画面_サブ].[作成日時]
     * @throws AspitDatabaseException DBエラー発生時
     */
    public function deleteWorkTable($createDateTime)
    {
        // [WTM_内部設定画面]削除処理
        $this->deleteWorkMain($createDateTime);
        // [WTM_内部設定画面_サブ]削除処理
        $this->deleteWorkSub($createDateTime);
    }

    /**
     * [WTM_内部設定画面]削除処理。
     *
     * @param $createDateTime [WTM_内部設定画面].[作成日時]
     * @throws AspitDatabaseException DBエラー発生時
     */
    private function deleteWorkMain(string $createDateTime)
    {
        //SQL構築
        $sql = <<<SQL
DELETE FROM [WTM_内部設定画面]
 WHERE [作成日時] <= :createDateTime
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
     * [WTM_内部設定画面_サブ]削除処理。
     *
     * @param $createDateTime [WTM_内部設定画面_サブ].[作成日時]
     * @throws AspitDatabaseException DBエラー発生時
     */
    private function deleteWorkSub($createDateTime)
    {
        //SQL構築
        $sql = <<<SQL
DELETE FROM [WTM_内部設定画面_サブ]
 WHERE [作成日時] <= :createDateTime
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
     * ワークテーブル登録処理。
     *
     * @param string $createDateTime        [WTM_内部設定画面].[作成日時]/[WTM_内部設定画面_サブ].[作成日時]
     * @param array  $targetDataList        登録対象データ
     * @param string $recodeNo              レコード番号
     * @param array  $searchConditionData   検索条件データ
     * @param array  $searchConditionMeisai 検索条件明細データ
     * @throws AspitDatabaseException DBエラー発生時
     */
    public function insertWorkTable(string $createDateTime, array $targetDataList, string $recodeNo, array $searchConditionData, array $searchConditionMeisai)
    {
        //事前削除
        $this->deleteWorkTable($createDateTime);

        foreach ($targetDataList as $targetData) {
            //INSERT実行
            $this->insertWorkMain($createDateTime, $targetData, $recodeNo, $searchConditionData);

            $updateKeyList = array_map(function ($meisaiItem) {
                return $meisaiItem['項目名'];
            }, $searchConditionMeisai);
            foreach ($updateKeyList as $updateKey) {
                $this->insertWorkSub($createDateTime, $targetData, $updateKey);
            }
        }
    }

    /**
     * [WTM_内部設定画面]登録処理。
     *
     * @param string $createDateTime      [WTM_内部設定画面].[作成日時]
     * @param array  $targetData          登録対象データ
     * @param string $recodeNo            レコード番号
     * @param array  $searchConditionData 検索条件データ
     * @throws AspitDatabaseException DBエラー発生時
     */
    private function insertWorkMain(string $createDateTime, array $targetData, string $recodeNo, array $searchConditionData)
    {
        //SQL構築
        $sql = <<<SQL
INSERT INTO [WTM_内部設定画面]
( [作成日時]
, [AspitID]
, [行番号]
, [レコード番号]
, [主キー]
, [主キーの値]
, [削除区分]
)
VALUES (
 :createDateTime
, :aspitId
, :rowNumber
, :recodeNo
, :primaryKey
, :primaryKeyData
, 0
)
SQL;
        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindStrValue('createDateTime', $createDateTime);
        $stmt->bindStrValue('aspitId', $this->getAspitID());
        $stmt->bindIntValue('rowNumber', $targetData['行番号']);
        $stmt->bindIntValue('recodeNo', $recodeNo);
        $stmt->bindStrValue('primaryKey', $searchConditionData['検索項目']);
        $primaryKeyData = array_map(function ($searchCondition) use ($targetData) {
            if (strstr($searchCondition, '.')) {
                $searchCondition = mb_substr($searchCondition, mb_strrpos($searchCondition, '.') + 1, mb_strlen($searchCondition));
            }
            return $targetData['検索' . $searchCondition];
        }, explode(',', $searchConditionData['検索項目']));
        $stmt->bindStrValue('primaryKeyData', implode(',', $primaryKeyData));

        $stmt->executeSql();
    }

    /**
     * [WTM_内部設定画面_サブ]登録処理。
     *
     * @param string $createDateTime [WTM_内部設定画面_サブ].[作成日時]
     * @param array  $targetData     登録対象データ
     * @param string $updateKey      更新する項目
     * @throws AspitDatabaseException DBエラー発生時
     */
    private function insertWorkSub(string $createDateTime, array $targetData, string $updateKey)
    {
        //SQL構築
        $sql = <<<SQL
INSERT INTO [WTM_内部設定画面_サブ]
( [作成日時]
, [AspitID]
, [行番号]
, [更新する項目]
, [更新する値]

)
VALUES(
  :createDateTime
, :aspitId
, :rowNumber
, :updateKey
, :updateKeyData)
SQL;
        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindStrValue('createDateTime', $createDateTime);
        $stmt->bindStrValue('aspitId', $this->getAspitID());
        $stmt->bindIntValue('rowNumber', $targetData['行番号']);
        $stmt->bindStrValue('updateKey', $updateKey);
        if (is_null($targetData['更新' . $updateKey])) {
            $stmt->getPDOStatement()->bindValue(':updateKeyData', null, PDO::PARAM_NULL);
        } else {
            $stmt->bindStrValue('updateKeyData', $targetData['更新' . $updateKey]);
        }
        $stmt->executeSql();
    }

    /**
     * 明細データによるワークテーブル更新処理。
     *
     * @param string $createDateTime 作成日時
     * @param array  $requestData    明細データ
     * @throws AspitDatabaseArgumentException | AspitDatabaseException DBエラー発生時
     */
    public function updateWorkByMeisaiData(string $createDateTime, array $requestData)
    {
        for ($i = 0; $i < $requestData['detailCount']; $i++) {
            // 接尾文字
            $itemSuffix = $requestData['itemSuffix_' . $i];
            // 行番号
            $rowNumber = $requestData['rowNumber_' . $itemSuffix];

            // [WTM_内部設定画面]更新処理
            $this->updateWorkMain($createDateTime, $requestData, $rowNumber, $itemSuffix);

            // [WTM_内部設定画面_サブ]更新処理
            $this->updateWorkSub($createDateTime, $requestData, $rowNumber, $itemSuffix);
        }
    }

    /**
     * [WTM_内部設定画面]更新処理。
     *
     * @param string $createDateTime [WTM_内部設定画面].[作成日時]
     * @param array  $requestData    明細データ
     * @param string $rowNumber      行番号
     * @param string $itemSuffix     接尾文字
     * @throws AspitDatabaseArgumentException | AspitDatabaseException DBエラー発生時
     */
    private function updateWorkMain(string $createDateTime, array $requestData, string $rowNumber, string $itemSuffix)
    {
        //SQL構築
        $sql = <<<SQL
UPDATE [WTM_内部設定画面] SET
 [削除区分] = :deleteKubun
 WHERE [作成日時] = :createDateTime
 AND [AspitID] = :aspitID
 AND [行番号] = :rowNumber
SQL;
        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindStrValue('createDateTime', $createDateTime);
        $stmt->bindStrValue('aspitID', $this->getAspitID());
        if (array_key_exists('deleteFlag_' . $itemSuffix, $requestData)) {
            $stmt->bindIntValue('deleteKubun', $requestData['deleteFlag_' . $itemSuffix]);
        } else {
            $stmt->bindIntValue('deleteKubun', 0);
        }
        $stmt->bindIntValue('rowNumber', $rowNumber);
        //UPDATE実行
        $stmt->executeSql();
    }

    /**
     * [WTM_内部設定画面_サブ]更新処理。
     *
     * @param string $createDateTime [WTM_内部設定画面_サブ].[作成日時]
     * @param array  $requestData    明細データ
     * @param string $rowNumber      行番号
     * @param string $itemSuffix     接尾文字
     * @throws AspitDatabaseArgumentException | AspitDatabaseException DBエラー発生時
     */
    private function updateWorkSub(string $createDateTime, array $requestData, string $rowNumber, string $itemSuffix)
    {
        for ($i = 0; $i < $requestData['rowCount']; $i++) {
            //SQL構築
            $sql = <<<SQL
UPDATE [WTM_内部設定画面_サブ] SET
 [更新する値] = :updateKeyData
 WHERE [作成日時] = :createDateTime
 AND [AspitID] = :aspitID
 AND [行番号] = :rowNumber
 AND [更新する項目] = :updateKey
SQL;
            //プリペアドステートメント
            $stmt = $this->prepare($sql);
            $stmt->bindStrValue('createDateTime', $createDateTime);
            $stmt->bindStrValue('aspitID', $this->getAspitID());
            $stmt->bindIntValue('rowNumber', $rowNumber);
            $stmt->bindStrValue('updateKey', $requestData['itemName_' . $i]);
            $stmt->bindStrValue('updateKeyData', $requestData['settingContent_' . $itemSuffix][$i]);
            //UPDATE実行
            $stmt->executeSql();
        }
    }
    //endregion

    //region updateメソッドでの利用を想定したメソッド

    /**
     * レコード登録・更新処理
     *
     * @param string $updateTable          更新対象テーブル
     * @param array  $keyItemList          検索条件項目リスト
     * @param array  $keyDataList          検索対象キーリスト
     * @param array  $targetUpdateDataList 更新対象データリスト
     * @param string $createDateTime       更新日付
     * @param array  $searchConditionData  更新対象項目
     * @return int
     * @throws AspitDatabaseException DBエラー発生時
     */
    public function updateRecords(string $updateTable, array $keyItemList, array $keyDataList, array $targetUpdateDataList, string $createDateTime, array $searchConditionData): int
    {
        $existsRecode = $this->selectExistsUpdateTable($keyItemList, $updateTable, $keyDataList);

        if ($existsRecode) {
            // 実テーブル更新処理
            return $this->updateRecord($updateTable, $keyItemList, $keyDataList, $targetUpdateDataList, $createDateTime, $searchConditionData);
        } else {
            if (count(array_filter($targetUpdateDataList, function ($updateDataKey) {
                    return ($updateDataKey['更新する値'] !== "") && (!is_null($updateDataKey['更新する値']));
                })) != 0) {
                // 実テーブル登録処理
                return $this->insertRecord($updateTable, $keyItemList, $keyDataList, $targetUpdateDataList, $createDateTime, $searchConditionData);
            }
        }
        return 0;
    }

    /**
     * 更新対象テーブルのレコード更新処理。
     *
     * @param string $updateTable         更新対象テーブル
     * @param array  $searchConditionList 検索条件項目リスト
     * @param array  $targetDataKeyList   更新対象キーリスト
     * @param array  $updateDataKeyList   更新内容リスト
     * @param string $createDateTime      更新日付
     * @param array  $searchConditionData 更新対象項目
     * @return int
     * @throws AspitDatabaseException DBエラー発生時
     */
    private function updateRecord(string $updateTable, array $searchConditionList, array $targetDataKeyList, array $updateDataKeyList, string $createDateTime, array $searchConditionData): int
    {
        $parameterInfoList = new ParameterInfoList();

        // UPDATE生成
        $updateList = array_map(function ($updateDataKey, $index) use ($parameterInfoList) {
            if ($updateDataKey['更新する値'] == "") {
                $return = $updateDataKey['更新する項目'] . ' = NULL';
            } else {
                $parameterInfoList->addStrValue('updateDataKey_' . $index, $updateDataKey['更新する値']);
                $return = $updateDataKey['更新する項目'] . ' = :updateDataKey_' . $index;
            }
            return $return;
        }, $updateDataKeyList, range(0, count($updateDataKeyList) - 1));
        if (!empty($searchConditionData['更新者設定'])) {
            $updateList[] = $searchConditionData['更新者設定'] . ' = :updateUser';
            $parameterInfoList->addStrValue('updateUser', $this->getAspitSession()->logonUserId());
        }
        if (!empty($searchConditionData['更新日設定'])) {
            $updateList[] = $searchConditionData['更新日設定'] . ' = :updateDateTime';
            $parameterInfoList->addStrValue('updateDateTime', $createDateTime);
        }

        // WHERE生成
        $whereList = array_map(function ($searchCondition, $targetDataKey, $index) use ($parameterInfoList) {
            $parameterInfoList->addStrValue('targetDataKey_' . $index, $targetDataKey);
            return $searchCondition . ' = :targetDataKey_' . $index;
        }, $searchConditionList, $targetDataKeyList, range(0, count($searchConditionList) - 1));

        //SQL構築
        $sql = ' UPDATE ' . $updateTable;
        $sql .= ' SET ' . implode(' , ', $updateList);
        $sql .= ' WHERE ' . implode(' AND ', $whereList);

        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindParameterInfoList($parameterInfoList);
        //更新処理
        return $stmt->executeSql();
    }

    /**
     * 更新対象テーブルのレコード登録処理。
     *
     * @param string $updateTable         更新対象テーブル
     * @param array  $searchConditionList 検索条件項目リスト
     * @param array  $targetDataKeyList   更新対象キーリスト
     * @param array  $updateDataKeyList   更新内容リスト
     * @param string $createDateTime      更新日付
     * @param array  $searchConditionData 更新対象項目
     * @return int
     * @throws AspitDatabaseException DBエラー発生時
     */
    private function insertRecord(string $updateTable, array $searchConditionList, array $targetDataKeyList, array $updateDataKeyList, string $createDateTime, array $searchConditionData): int
    {
        // selectの生成
        $parameterInfoList = new ParameterInfoList();

        $targetUpdateList = array_filter($updateDataKeyList, function ($updateDataKey) {
            return ($updateDataKey['更新する値'] !== "");
        }, ARRAY_FILTER_USE_BOTH);
        $targetUpdateList = array_filter($targetUpdateList, function ($targetUpdate) use ($searchConditionList) {
            return !in_array($targetUpdate['更新する項目'], $searchConditionList);
        }, ARRAY_FILTER_USE_BOTH);

        // 登録項目の生成
        $insertList = array_merge($searchConditionList, array_map(function ($targetUpdate) {
            return $targetUpdate['更新する項目'];
        }, $targetUpdateList));
        $valuesList = array_map(function ($targetDataKey, $index) use ($parameterInfoList) {
            $parameterInfoList->addStrValue('insertKey_' . $index, $targetDataKey);
            return ':insertKey_' . $index;
        }, $targetDataKeyList, range(0, count($targetDataKeyList) - 1));
        if (!empty($targetUpdateList)) {
            $valuesList = array_merge($valuesList, array_map(function ($targetUpdate, $index) use ($parameterInfoList) {
                $parameterInfoList->addStrValue('insertDataKey_' . $index, $targetUpdate['更新する値']);
                return ':insertDataKey_' . $index;
            }, $targetUpdateList, range(0, count($targetUpdateList) - 1)));
        }

        if (!empty($searchConditionData['更新者設定'])) {
            $insertList[] = $searchConditionData['更新者設定'];
            $parameterInfoList->addStrValue('updateUser', $this->getAspitSession()->logonUserId());
            $valuesList[] = ':updateUser';
        }
        if (!empty($searchConditionData['更新日設定'])) {
            $insertList[] = $searchConditionData['更新日設定'];
            $parameterInfoList->addStrValue('updateDateTime', $createDateTime);
            $valuesList[] = ':updateDateTime';
        }

        //SQL構築
        $sql = ' INSERT INTO ' . $updateTable;
        $sql .= ' ( ' . implode(', ', $insertList);
        $sql .= ') VALUES( ' . implode(', ', $valuesList);
        $sql .= ') ';

        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindParameterInfoList($parameterInfoList);
        //更新処理
        return $stmt->executeSql();
    }
    //endregion
}
