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
use App\Common\Exception\AspitDatabaseException;
use App\Common\Exception\AspitNoRecordException;
use App\Common\Item\AspitItem;
use App\Common\Item\PagingItem;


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
     , [登録コード]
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
     * 内部設定明細ワークデータ取得処理。
     *
     * @param string $recodeNo レコード番号
     * @throws AspitDatabaseException DBエラー発生時
     */
    public function selectWorkTable(string $recodeNo): array
    {
//SQL構築
        $sql = <<<SQL
SELECT [主キー]
     , [主キーの値]
     , [削除区分]
     , [更新する項目]
     , [更新する値]
  FROM [WTM_内部設定画面] WITH(NOLOCK)
 WHERE [AspitID] = :aspitId
   AND [レコード番号] = :recordNo
SQL;
        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindStrValue('aspitId', $this->getAspitID());
        $stmt->bindStrValue('recordNo', $recodeNo);
        //全項目取得
        $workDataList = $stmt->selectArrayData();

        $tmpWorkData = array_map(function ($work) {
            return array_merge(array('primaryKey' => $work['主キーの値']), array_combine(explode(',', $work['主キー']), explode(',', $work['主キーの値'])), array('削除区分' => $work['削除区分']), array($work['更新する項目'] => $work['更新する値']));
        }, $workDataList);

        $primaryKey = '';
        $deleteKubun = '';
        $tmpWorkDataList = [];
        $tmpUpdateItemList = [];
        $tmpUpdateDataList = [];
        $targetWorkData = [];
        foreach ($workDataList as $workData) {
            if ($workData['主キーの値'] != $primaryKey) {
                if ($primaryKey != '') {
                    $tmpWorkDataList['primaryKey'] = $primaryKey;
                    $tmpWorkDataList['削除区分'] = $deleteKubun;
                    $tmpWorkDataList['updateData'] = array_combine($tmpUpdateItemList, $tmpUpdateDataList);
                    $targetWorkData[] = $tmpWorkDataList;
                }
                $tmpUpdateItemList = [];
                $tmpUpdateDataList = [];
            }
            $tmpUpdateItemList[] = $workData['更新する項目'];
            $tmpUpdateDataList[] = $workData['更新する値'];
            $primaryKey = $workData['主キーの値'];
            $deleteKubun = $workData['削除区分'];
        }
        $tmpWorkDataList['primaryKey'] = $primaryKey;
        $tmpWorkDataList['削除区分'] = $deleteKubun;
        $tmpWorkDataList['updateData'] = array_combine($tmpUpdateItemList, $tmpUpdateDataList);
        $targetWorkData[] = $tmpWorkDataList;

        return $targetWorkData;

    }

    /**
     * 更新対象項目の取得処理（ページネーションあり）
     *
     * @param array      $searchItem            検索条件
     * @param array      $searchMeisaiItem      検索明細条件
     * @param array      $requestData           検索条件（画面項目）
     * @param PagingItem $pagingData            ページネーション用
     * @param array      $settingMeisaiWorkList ワークデータ
     * @return PagingItem 検索結果
     * @throws AspitDatabaseException DBエラー発生時
     */
    public function selectUpdateItemList(array $searchItem, array $searchMeisaiItem, array $requestData, PagingItem $pagingData, $settingMeisaiWorkList): PagingItem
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
        $updateItemList = array_map(function ($item) use ($updateTable) {
            return $updateTable . '.' . $item['項目名'] . ' AS 更新' . $item['項目名'];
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

        $sql = 'SELECT 0 AS 削除区分, ' . implode(' , ', $selectList);
        $sql .= ' FROM ';
        $sql .= $searchTable;
        $sql .= ' LEFT OUTER JOIN ';
        $sql .= $updateTable;

        // 結合条件の生成
        $searchConditionList = explode(',', $searchItem['検索項目']);
        $onList = array_map(function ($searchCondition) use ($searchTable, $updateTable) {
            // 検索テーブルにテーブル結合が登録され、検索項目にテーブル名が設定してある場合を考慮
            if (strstr($searchCondition, '.')) {
                return $searchCondition . ' = ' . $updateTable . '.' . mb_substr($searchCondition, mb_strrpos($searchCondition, '.') + 1, mb_strlen($searchCondition));
            } else {
                return $searchTable . '.' . $searchCondition . ' = ' . $updateTable . '.' . $searchCondition;
            }
        }, $searchConditionList);
        $sql .= ' ON ' . implode(' AND ', $onList);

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
        if ($this->notEmpty($whereConditionList)) {
            $sql .= ' WHERE ' . implode(' AND ', $whereConditionList);
        }

        $sql .= ' ORDER BY ' . implode(',', $searchList);

        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindParameterInfoList($parameterInfoList);

        $tmpPagingDataList = $stmt->selectPageData($pagingData)->data;
        // ワークデータがある場合はワークデータの値に更新する
        $pagingData->data = array_map(function ($tmpPagingData) use ($settingMeisaiWorkList, $searchConditionList, $searchMeisaiItem) {
            $primaryKey = [];
            foreach ($searchConditionList as $searchCondition) {
                $primaryKey[] = $tmpPagingData[$searchCondition];
            }
            foreach ($settingMeisaiWorkList as $settingMeisaiWork) {
                if (implode(',', $primaryKey) == $settingMeisaiWork['primaryKey']) {
                    // 主キー（検索項目キー）が一致する場合はワークデータに更新
                    foreach ($searchMeisaiItem as $item) {
                        $tmpPagingData['更新' . $item['項目名']] = $settingMeisaiWork['updateData'][$item['項目名']];
                    }
                    $tmpPagingData['削除区分'] = $settingMeisaiWork['削除区分'];
                    return $tmpPagingData;
                }
            }
            return $tmpPagingData;
        }, $tmpPagingDataList);
        return $pagingData;
    }

    /**
     * 更新対象テーブルレコード存在チェック
     *
     * @param array  $searchConditionList 検索項目リスト
     * @param string $updateTable         更新対象テーブル
     * @param array  $requestData         検索条件
     * @throws AspitDatabaseException
     */
    private function selectExistsUpdateTable(array $searchConditionList, string $updateTable, array $requestData): bool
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
        }, $searchConditionList, $requestData, range(0, count($searchConditionList) - 1));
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
     * @throws AspitDatabaseException DBエラー発生時
     */
    public function deleteWorkTable()
    {
//SQL構築
        $sql = <<<SQL
DELETE FROM [WTM_内部設定画面]
 WHERE [AspitID] = :aspitId
SQL;

        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindStrValue('aspitId', $this->getAspitID());
        //SQL実行
        $stmt->executeSql();
    }

    /**
     * ワークテーブル登録処理。
     *
     * @param array  $targetDataList 登録対象データ
     * @param string $itemSuffix     接尾文字列
     * @throws AspitDatabaseException DBエラー発生時
     */
    public function insertWorkTable(array $targetDataList, string $itemSuffix)
    {
        for ($i = 0; $i < count($targetDataList['settingContent_' . $itemSuffix]); $i++) {
            //SQL構築
            $sql = <<<SQL
MERGE INTO [WTM_内部設定画面]
 USING (SELECT :createDate AS 作成日時
             , :aspitId AS AspitID
             , :recodeNo AS レコード番号
             , :primaryKey AS 主キー
             , :primaryKeyData AS 主キーの値
             , :deleteKubun AS 削除区分
             , :updateKey AS 更新する項目
             , :updateKeyData AS 更新する値
 ) AS TMP
  ON TMP.AspitID = [WTM_内部設定画面].AspitID
 AND TMP.レコード番号 = [WTM_内部設定画面].レコード番号
 AND TMP.主キー = [WTM_内部設定画面].主キー
 AND TMP.主キーの値 = [WTM_内部設定画面].主キーの値
 AND TMP.更新する項目 = [WTM_内部設定画面].更新する項目
 WHEN MATCHED THEN
 UPDATE SET 更新する値 = TMP.更新する値
          , 削除区分 = TMP.削除区分
 WHEN NOT MATCHED THEN
 INSERT
 (
  作成日時
, AspitID
, レコード番号
, 主キー
, 主キーの値
, 削除区分
, 更新する項目
, 更新する値
) VALUES (
  TMP.作成日時
, TMP.AspitID
, TMP.レコード番号
, TMP.主キー
, TMP.主キーの値
, TMP.削除区分
, TMP.更新する項目
, TMP.更新する値
);
SQL;
            //プリペアドステートメント
            $stmt = $this->prepare($sql);
            $stmt->bindStrValue('createDate', $targetDataList['createDateTime']);
            $stmt->bindStrValue('aspitId', $this->getAspitID());
            $stmt->bindStrValue('recodeNo', $targetDataList['recodeNo']);
            $stmt->bindStrValue('primaryKey', $targetDataList['searchCondition']);
            $stmt->bindStrValue('primaryKeyData', implode(',', $targetDataList['searchItem_' . $itemSuffix]));
            if (array_key_exists('deleteFlag_' . $itemSuffix, $targetDataList)) {
                $stmt->bindIntValue('deleteKubun', $targetDataList['deleteFlag_' . $itemSuffix]);
            } else {
                $stmt->bindIntValue('deleteKubun', 0);
            }
            $stmt->bindStrValue('updateKey', $targetDataList['itemName_' . $i]);
            $stmt->bindStrValue('updateKeyData', $targetDataList['settingContent_' . $itemSuffix][$i]);
            //INSERT実行
            $stmt->executeSql();
        }
    }

    //endregion

    //region updateメソッドでの利用を想定したメソッド

    /**
     * レコード登録・更新処理
     *
     * @param string $updateTable         更新対象テーブル
     * @param array  $searchConditionList 検索条件項目リスト
     * @param array  $updateItemList      更新対象項目リスト
     * @param array  $targetDataKeyList   更新対象キーリスト
     * @param array  $updateDataKeyList   更新内容リスト
     * @return int
     * @throws AspitDatabaseException DBエラー発生時
     */
    public function updateRecords(string $updateTable, array $searchConditionList, array $updateItemList, array $targetDataKeyList, array $updateDataKeyList): int
    {
        $existsRecode = $this->selectExistsUpdateTable($searchConditionList, $updateTable, $targetDataKeyList);

        if ($existsRecode) {
            // 実テーブル更新処理
            return $this->mergeRecord($updateTable, $searchConditionList, $updateItemList, $targetDataKeyList, $updateDataKeyList);
        } else {
            if (count(array_filter($updateDataKeyList, function ($updateDataKey) {
                    return ($updateDataKey !== "");
                })) != 0) {
                // 実テーブル登録処理
                return $this->mergeRecord($updateTable, $searchConditionList, $updateItemList, $targetDataKeyList, $updateDataKeyList);
            }
        }
        return 0;
    }

    /**
     * 更新対象テーブルのレコード登録・更新処理。
     *
     * @param string $updateTable         更新対象テーブル
     * @param array  $searchConditionList 検索条件項目リスト
     * @param array  $updateItemList      更新対象項目リスト
     * @param array  $targetDataKeyList   更新対象キーリスト
     * @param array  $updateDataKeyList   更新内容リスト
     * @return int
     * @throws AspitDatabaseException DBエラー発生時
     */
    private function mergeRecord(string $updateTable, array $searchConditionList, array $updateItemList, array $targetDataKeyList, array $updateDataKeyList): int
    {
        // selectの生成
        $parameterInfoList = new ParameterInfoList();
        $selectList = array_map(function ($searchCondition, $targetDataKey, $index) use ($parameterInfoList) {
            $parameterInfoList->addIntValue('targetDataKey_' . $index, $targetDataKey);
            return ' :targetDataKey_' . $index . ' AS ' . $searchCondition;
        }, $searchConditionList, $targetDataKeyList, range(0, count($searchConditionList) - 1));
        $tmpSelectList = array_map(function ($updateItem, $updateDataKey, $index) use ($parameterInfoList) {
            $parameterInfoList->addStrValue('updateDataKey_' . $index, strval($updateDataKey));
            return ' :updateDataKey_' . $index . ' AS 更新' . $updateItem;
        }, $updateItemList, $updateDataKeyList, range(0, count($updateItemList) - 1));
        $selectList = array_merge($selectList, $tmpSelectList);

        $tmpArray = array_combine($updateItemList, $updateDataKeyList);
        $targetUpdateList = array_keys(array_filter($tmpArray, function ($updateDataKey) {
            return ($updateDataKey !== "");
        }, ARRAY_FILTER_USE_BOTH));

        // 検索条件の生成
        $whereList = array_map(function ($searchCondition) use ($updateTable) {
            return ' TMP.' . $searchCondition . ' = ' . $updateTable . '.' . $searchCondition;
        }, $searchConditionList);

        // 更新項目の生成
        $updateList = array_map(function ($updateItem) use ($updateTable) {
            return $updateItem . ' =  TMP.更新' . $updateItem;
        }, $targetUpdateList);

        // 登録項目の生成
        $tmpTargetUpdateList = array_diff($targetUpdateList, $searchConditionList);
        $insertList = array_merge($searchConditionList, $tmpTargetUpdateList);
        $valuesList = array_map(function ($values) {
            return 'TMP.' . $values;
        }, $searchConditionList);
        $tmpValuesList = array_map(function ($values) {
            return 'TMP.更新' . $values;
        }, $tmpTargetUpdateList);
        $valuesList = array_merge($valuesList, $tmpValuesList);

        //SQL構築
        $sql = ' MERGE INTO ' . $updateTable;
        $sql .= ' USING (SELECT ' . implode(' , ', $selectList);
        $sql .= ' ) AS TMP ';
        $sql .= ' ON ' . implode(' AND ', $whereList);
        $sql .= ' WHEN MATCHED THEN ';
        $sql .= ' UPDATE SET ' . implode(' , ', $updateList);
        $sql .= ' WHEN NOT MATCHED THEN ';
        $sql .= ' INSERT ( ' . implode(' , ', $insertList);
        $sql .= ' ) VALUES ( ' . implode(' , ', $valuesList);
        $sql .= ' ); ';

        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindParameterInfoList($parameterInfoList);
        //更新処理
        return $stmt->executeSql();
    }
    //endregion
}
