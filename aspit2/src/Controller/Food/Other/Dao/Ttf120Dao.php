<?php
/**
 * Aspit
 */
declare(strict_types=1);

namespace App\Controller\Food\Other\Dao;

//インポート
use App\Common\Dao\Food\BaseAspitFoodDao;
use App\Common\Dao\ParameterInfoList;
use App\Common\Exception\AspitDatabaseException;
use App\Common\Exception\AspitDatabaseUnexpectedException;
use App\Common\Exception\AspitException;
use App\Common\Exception\AspitNoRecordException;
use App\Common\Item\AspitItem;
use App\Common\Item\PagingItem;
use App\Controller\Food\Api\Dao\SelectboxUserDao;


/**
 * 「得意先特別条件　承認担当者変更画面」画面のDAOクラス。
 *
 *
 * @category DataAccessObject
 * @version  Rev 25.5.30  V2A9-415 得意先特別条件設定を利用したリベート管理機能開発（s-1179） 新規作成 by 山下
 */
class Ttf120Dao extends BaseAspitFoodDao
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
     * 企業仕入先マスタの存在チェック処理。
     *
     * @return bool
     * @throws AspitException DBエラー発生時
     */
    public function selectExistKigyoShiiresaki(): bool
    {
        //SQL構築
        $sql = <<<SQL
SELECT
 *
  FROM [M_企業仕入先] WITH(NOLOCK)
 WHERE [仕入先CD] = :shiiresakiCode
SQL;
        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindIntValue('shiiresakiCode', $this->getAspitSession()->workComCode());

        return $stmt->selectExistData();
    }
    //endregion

    //region ワークテーブルの操作関連のメソッド群
    /**
     * ワークテーブル登録処理。
     *
     * @param string $createDateTime [WTM_得意先特別条件承認担当者変更].[作成日時]
     * @param array  $criteria       検索条件（画面からのリクエストデータ）
     * @return int INSERT件数
     * @throws AspitDatabaseException DBエラー発生時
     */
    public function insertWorkTable(string $createDateTime, array $criteria): int
    {
        //事前削除
        $this->deleteWorkTable($createDateTime);
        //INSERT実行
        return $this->insertWorkByCriteria($createDateTime, $criteria);
    }

    /**
     * ワークテーブル事前削除
     *
     *
     * @param string $createDateTime [WTM_得意先特別条件承認担当者変更].[作成日時]
     * @throws AspitDatabaseException DBエラー発生時
     */
    private function deleteWorkTable(string $createDateTime)
    {
        //SQL構築
        $sql = <<<SQL
DELETE FROM [WTM_得意先特別条件承認担当者変更]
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
     *
     * @param string $createDateTime [WTM_得意先特別条件承認担当者変更].[作成日時]
     * @param array  $criteria       検索条件（画面からのリクエストデータ）
     * @return int INSERT件数
     * @throws AspitDatabaseException DBエラー発生時
     */
    private function insertWorkByCriteria(string $createDateTime, array $criteria): int
    {
        //SQL構築
        $sql = <<<SQL
INSERT INTO [WTM_得意先特別条件承認担当者変更]
([作成日時]
,[AspitID]
,[行番号]
,[ステータスCD]
,[企業名]
,[店舗名]
,[企業担当者名]
,[仕入先担当者]
,[変更後仕入先担当者CD]
,[申請No]
,[枝番]
,[依頼日]
,[回答希望日]
,[得意先CD]
,[得意先名]
,[商品CD]
,[商品名]
)
SELECT
 :createDateTime AS [作成日時]
,:aspitId AS [AspitID]
,ROW_NUMBER() OVER(ORDER BY [回答希望日]) AS [行番号]
,[ステータスCD]
,ISNULL([M_企業].[企業名称],'') AS [企業名]
,ISNULL([M_店舗].[店舗名称],'') AS [店舗名]
,ISNULL([企業担当者],'') AS [企業担当者名]
,ISNULL(ISNULL([M_利用停止ﾕｰｻﾞ].[ﾕｰｻﾞ名],[M_ユーザ].[ﾕｰｻﾞ名]),'') AS [仕入先担当者]
,ISNULL([T_WF].[仕入先担当者CD],'0') AS [変更後仕入先担当者CD]
,[申請No]
,[枝番] AS [枝番]
,ISNULL([依頼日],'') AS [依頼日]
,ISNULL([回答希望日],'') AS [回答希望日]
,[得意先コード]
,ISNULL([得意先名],'') AS [得意先名]
,[商品コード]
,ISNULL([商品名],'') AS [商品名]
 FROM [T_WF_得意先特別条件情報] AS T_WF WITH(NOLOCK)
 INNER JOIN [M_企業] WITH(NOLOCK)
 ON  [M_企業].企業CD = [T_WF].企業CD
 INNER JOIN [M_店舗] WITH(NOLOCK)
 ON  [M_店舗].企業CD = [T_WF].企業CD
 AND [M_店舗].店舗CD = [T_WF].店舗CD
 LEFT JOIN [M_ユーザ] WITH(NOLOCK)
 ON  [M_ユーザ].企業CD = [T_WF].仕入先CD
 AND [M_ユーザ].ﾕｰｻﾞID = [T_WF].仕入先担当者CD
 LEFT JOIN [M_利用停止ﾕｰｻﾞ] WITH(NOLOCK)
 ON  [M_利用停止ﾕｰｻﾞ].企業CD = [T_WF].仕入先CD
 AND [M_利用停止ﾕｰｻﾞ].ﾕｰｻﾞID = [T_WF].仕入先担当者CD
 WHERE [仕入先CD] = :shiiresakiCode
SQL;

        $parameterInfoList = new ParameterInfoList();
        $parameterInfoList->addStrValue('createDateTime', $createDateTime);
        $parameterInfoList->addStrValue('aspitId', $this->getAspitID());
        $parameterInfoList->addIntValue('shiiresakiCode', $this->getAspitSession()->workComCode());


        //---------------------------------------------------------
        // ここまでがINSERT～SELECT～FROM～JOIN～WHERE句固定条件の部分
        // 残りの条件は後述
        //---------------------------------------------------------

        //--------------------
        // 表示順
        //--------------------
        switch ($criteria['displayOrder']) {
            case '2':
                $replace = 'ORDER BY [依頼日], [M_ユーザ].[ﾕｰｻﾞ名], [得意先コード], [商品コード], [申請No]';
                break;
            case '3':
                $replace = 'ORDER BY [M_ユーザ].[ﾕｰｻﾞ名], [得意先コード], [商品コード], [申請No]';
                break;
            case '4':
                $replace = 'ORDER BY [申請No]';
                break;
            default:
                $replace = 'ORDER BY [回答希望日], [M_ユーザ].[ﾕｰｻﾞ名], [得意先コード], [商品コード], [申請No]';
                break;
        }
        $sql = str_replace('ORDER BY [回答希望日]', $replace, $sql);

        //--------------------
        // 依頼日
        //--------------------
        if ($criteria['isShowRequestedDateMethod'] === '1') {
            $sql .= ' AND [T_WF].[依頼日] BETWEEN :requestedDateFrom AND :requestedDateTo';
            $parameterInfoList->addStrValue('requestedDateFrom', $criteria['requestedDateFrom']);
            $parameterInfoList->addStrValue('requestedDateTo', $criteria['requestedDateTo']);
        }

        //--------------------
        // 回答希望日
        //--------------------
        if ($criteria['isShowResponseDateMethod'] === '1') {
            $sql .= ' AND [T_WF].[回答希望日] BETWEEN :responseDateFrom AND :responseDateTo';
            $parameterInfoList->addStrValue('responseDateFrom', $criteria['responseDateFrom']);
            $parameterInfoList->addStrValue('responseDateTo', $criteria['responseDateTo']);
        }

        //--------------------
        // 企業名
        //--------------------
        if ($criteria['kigyo'] !== '0') {
            //企業名指定あり時
            $sql .= ' AND [T_WF].[企業CD] = :kigyoCode';
            $parameterInfoList->addIntValue('kigyoCode', $criteria['kigyo']);
        }

        //--------------------
        // 店舗名
        //--------------------
        $tenpoList = $criteria['tenpo'];
        if ($tenpoList && !in_array('0', $tenpoList)) {
            //店舗指定あり時
            $sqlPartsList = [];
            for ($idx = 0; $idx < count($tenpoList); $idx++) {
                $suffix = str_pad((string)$idx, 3, '0', STR_PAD_LEFT);
                $sqlPartsList[] = ":tenpoCode_$suffix";
                $parameterInfoList->addIntValue("tenpoCode_$suffix", $tenpoList[$idx]);
            }
            $sql .= ' AND [T_WF].[店舗CD] IN (' . implode(', ', $sqlPartsList) . ')';
        }

        //--------------------
        // 企業担当者
        //--------------------
        if ($this->notEmpty($criteria['kigyoRepresentative'])) {
            //企業担当者入力あり時
            $sql .= ' AND [T_WF].[企業担当者] Like :kigyoRepresentative';
            $parameterInfoList->addStrValue('kigyoRepresentative', $this->formatToFuzzySearch($criteria['kigyoRepresentative']));
        }

        //--------------------
        // 仕入先担当者
        //--------------------
        if ($criteria['shiiresakiRepresentative'] !== '0') {
            //仕入先担当者指定あり時
            $sql .= ' AND [T_WF].[仕入先担当者CD] = :user';
            $parameterInfoList->addStrValue('user', $criteria['shiiresakiRepresentative']);
        }

        //--------------------
        // 得意先
        //--------------------
        if ($this->notEmpty($criteria['regularClientCode'])) {
            //得意先CD入力あり時
            $sql .= ' AND [T_WF].[得意先コード] = :regularClientCode';
            $parameterInfoList->addIntValue('regularClientCode', $criteria['regularClientCode']);
        }
        if ($this->notEmpty($criteria['regularClientName'])) {
            //得意先名入力あり時
            $sql .= ' AND [T_WF].[得意先名] Like :regularClientName';
            $parameterInfoList->addStrValue('regularClientName', $this->formatToFuzzySearch($criteria['regularClientName']));
        }

        //--------------------
        // 商品
        //--------------------
        if ($this->notEmpty($criteria['productCode'])) {
            //商品CD入力あり時
            $sql .= ' AND [T_WF].[商品コード] = :productCode';
            $parameterInfoList->addIntValue('productCode', $criteria['productCode']);
        }
        if ($this->notEmpty($criteria['productName'])) {
            //商品名入力あり時
            $sql .= ' AND [T_WF].[商品名] Like :productName';
            $parameterInfoList->addStrValue('productName', $this->formatToFuzzySearch($criteria['productName']));
        }

        //--------------------
        // 申請No
        //--------------------
        if ($this->notEmpty($criteria['applicationNo'])) {
            //商品CD入力あり時
            $sql .= ' AND [T_WF].[申請No] = :applicationNo';
            $parameterInfoList->addIntValue('applicationNo', $criteria['applicationNo']);
        }

        //--------------------
        // 状態
        // 1：未割当、2：未確認、3：確認中、4：承認待ち、5：完了
        //--------------------
        $statusCodeList = [];
        if ($criteria['noAssignee'] === '1') $statusCodeList[] = 1; //1:未割当
        if ($criteria['notChecked'] === '1') $statusCodeList[] = 2; //2:未確認
        if ($criteria['checking'] === '1') $statusCodeList[] = 3; //3:確認中
        if ($criteria['waitingApproval'] === '1') $statusCodeList[] = 4; //4:承認待ち
        if ($criteria['complete'] === '1') $statusCodeList[] = 5; //5:完了
        $sql .= ' AND [T_WF].[ステータスCD] IN (' . implode(', ', $statusCodeList) . ')';


        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindParameterInfoList($parameterInfoList);
        return $stmt->executeSql();
    }

    /**
     * ページ遷移や更新要求のリクエストによるワークテーブル更新処理。
     *
     *
     * @param string $createDateTime [WTM_得意先特別条件承認担当者変更].[作成日時]
     * @param array  $requestData    画面からのリクエストデータ
     * @throws AspitDatabaseException DBエラー発生時
     */
    public function updateWorkByRequestData(string $createDateTime, array $requestData)
    {
        //SQL構築
        $sql = <<<SQL
UPDATE [WTM_得意先特別条件承認担当者変更] SET
 [変更後仕入先担当者CD] = :personCode
 WHERE [作成日時] = :createDateTime
 AND [AspitID] = :aspitId
 AND [申請No] = :applicationNo
 AND [枝番] = :subNo
SQL;
        if (array_key_exists('key', $requestData)) {
            $maxKey = (int)$requestData['key'];
            for ($key = 0; $key <= $maxKey; $key++) {
                //行番号の情報があるレコードを１行ずつ更新する
                $requestData += [
                    'shiiresakiRepresentativeLoadMeisai_' . $key => '0',
                    'applicationNo_' . $key                      => '0',
                    'subNo_' . $key                              => '0',
                ];

                //プリペアドステートメント
                $stmt = $this->prepare($sql);
                $stmt->bindStrValue('createDateTime', $createDateTime);
                $stmt->bindStrValue('aspitId', $this->getAspitID());
                $stmt->bindStrValue('personCode', $requestData['shiiresakiRepresentativeLoadMeisai_' . $key]);
                $stmt->bindStrValue('applicationNo', $requestData['applicationNo_' . $key]);
                $stmt->bindStrValue('subNo', $requestData['subNo_' . $key]);
                //更新処理
                $stmt->executeSql();
            }
        }
    }

    /**
     * [WTM_得意先特別条件承認担当者変更]レコード取得処理（ページネーションあり）。
     *
     *
     * @param string     $createDateTime [WTM_得意先特別条件承認担当者変更].[作成日時]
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
 FROM [WTM_得意先特別条件承認担当者変更] WITH(NOLOCK)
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
 [ステータスCD]
,[企業名]
,[店舗名]
,[企業担当者名]
,[仕入先担当者]
,[変更後仕入先担当者CD]
,[申請No]
,[枝番]
,[依頼日]
,[回答希望日]
,[得意先CD]
,[得意先名]
,[商品CD]
,[商品名]
,[行番号]
 FROM [WTM_得意先特別条件承認担当者変更] WITH(NOLOCK)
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
        $pagingData->data = $stmt->selectArrayData();

        return $pagingData;
    }

    /**
     * 仕入先担当者リストの取得処理。
     *
     *
     * @return array 仕入先担当者リスト
     * @throws AspitException DBエラー発生時
     */
    public function selectShiiresakiRepresentativeList(): array
    {

        $dao = new SelectboxUserDao($this->info);
        $criteria = ['requireTohoRebateModule' => '1',];
        //「code」と「name」を取り出して、key-value形式のarrayにする
        return array_reduce($dao->selectList($criteria), function (array $carry, array $item) {
            $carry[strval($item['code'])] = '(' . $item['code'] . ')' . $item['name'];
            return $carry;
        }, []);
    }
    //endregion

    //region updateメソッドでの利用を想定したメソッド
    /**
     * [T_WF_得意先特別条件情報]の排他チェック。
     *
     * @param string $createDateTime [WTM_得意先特別条件承認担当者変更].[作成日時]
     * @return bool レコード有無。
     * @throws AspitDatabaseException DBエラー発生時。
     */
    public function selectExistsOtherUserUpdate(string $createDateTime): bool
    {
        //T_WF_得意先特別条件情報の排他チェック
        $sql = <<<SQL
SELECT *
  FROM [T_WF_得意先特別条件情報] AS T_WF WITH(NOLOCK)
 WHERE EXISTS(
     SELECT *
       FROM [WTM_得意先特別条件承認担当者変更] AS WT
      WHERE WT.作成日時 = :createDateTime
        AND WT.AspitID = :aspitId
        AND T_WF.申請No = WT.申請No
        AND T_WF.枝番 = WT.枝番
        AND T_WF.更新日付 > WT.作成日時
 )
SQL;
        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindStrValue('createDateTime', $createDateTime);
        $stmt->bindStrValue('aspitId', $this->getAspitID());
        // 排他チェック処理
        return $stmt->selectExistData();
    }

    /**
     * [WTM_得意先特別条件承認担当者変更]による[T_WF_得意先特別条件情報]のレコード更新処理。
     *    元ステータス → 更新ステータス / 担当者変更フラグ
     *    1(:未割当)  → 2(:未確認)   /  0
     *    上記以外    → そのまま      /  1
     *
     * @param string $createDateTime [WTM_得意先特別条件承認担当者変更].[作成日時]
     * @param string $updateDateTime [T_WF_得意先特別条件情報].[更新日付]
     * @return int
     * @throws AspitDatabaseException DBエラー発生時。
     */
    public function updateRecords(string $createDateTime, string $updateDateTime): int
    {
        //SQL構築
        $sql = <<<SQL
UPDATE [T_WF_得意先特別条件情報]
   SET  [ステータスCD] = CASE WHEN [WTM_得意先特別条件承認担当者変更].[変更後仕入先担当者CD] <> '0' AND [T_WF_得意先特別条件情報].[ステータスCD] = 1
                            THEN 2
                            ELSE [WTM_得意先特別条件承認担当者変更].[ステータスCD]
                            END
       ,[仕入先担当者CD] = [WTM_得意先特別条件承認担当者変更].[変更後仕入先担当者CD]
       ,[担当者変更フラグ] = CASE WHEN [T_WF_得意先特別条件情報].[仕入先担当者CD] <> [WTM_得意先特別条件承認担当者変更].[変更後仕入先担当者CD] AND [T_WF_得意先特別条件情報].[ステータスCD] <> 1
                            THEN 1
                            ELSE 0
                            END
       ,[ﾕｰｻﾞID] = :logonUserId
       ,[更新日付] = :updateDateTime
  FROM [WTM_得意先特別条件承認担当者変更]
 WHERE [WTM_得意先特別条件承認担当者変更].作成日時 = :createDateTime
   AND [WTM_得意先特別条件承認担当者変更].AspitID = :aspitId
   AND [WTM_得意先特別条件承認担当者変更].変更後仕入先担当者CD <> '0'
   AND [T_WF_得意先特別条件情報].申請No = [WTM_得意先特別条件承認担当者変更].申請No
   AND [T_WF_得意先特別条件情報].枝番 = [WTM_得意先特別条件承認担当者変更].枝番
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
}
