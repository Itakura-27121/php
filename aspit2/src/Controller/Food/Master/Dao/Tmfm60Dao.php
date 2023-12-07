<?php
/**
 * Aspit
 */
declare(strict_types=1);

namespace App\Controller\Food\Master\Dao;

//インポート
use App\Common\Dao\Food\BaseAspitFoodDao;
use App\Common\Dao\ParameterInfoList;
use App\Common\Enum\Food\CodeMethod;
use App\Common\Enum\Food\ExistsFilter;
use App\Common\Enum\Food\NameMethod;
use App\Common\Exception\AspitDatabaseException;
use App\Common\Exception\AspitDatabaseUnexpectedException;
use App\Common\Exception\AspitNoRecordException;
use App\Common\Item\AspitItem;
use App\Common\Item\PagingItem;


/**
 * 「仕入先ユーザ登録」画面のDAOクラス。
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
 * @version  Rev 23.11.20 V2A9-861 トーホー様買掛システム（2次フェーズ）（s-1263） 新規作成 by 山下
 */
class Tmfm60Dao extends BaseAspitFoodDao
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

    //region ワークテーブルの操作関連のメソッド群

    /**
     * ワークテーブル登録処理。
     *
     * TODO: 使用しない場合サンプルメソッドは削除すること
     *
     * @param string $createDateTime [WTM_仕入先ユーザ情報画面].[作成日時]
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
     * @param string $createDateTime [WTM_仕入先ユーザ情報画面].[作成日時]
     * @throws AspitDatabaseException DBエラー発生時
     */
    private function deleteWorkTable(string $createDateTime)
    {
        //SQL構築
        $sql = <<<SQL
DELETE FROM [WTM_仕入先ユーザ情報画面]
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
     * @param string $createDateTime [WTM_仕入先ユーザ情報画面].[作成日時]
     * @param array  $criteria       検索条件（画面からのリクエストデータ）
     * @return int INSERT件数
     * @throws AspitDatabaseException DBエラー発生時
     */
    private function insertWorkByCriteria(string $createDateTime, array $criteria): int
    {
        //SQL構築
        $insertSql = <<<SQL
INSERT INTO [dbo].[WTM_仕入先ユーザ情報画面]
([作成日時]
,[AspitID]
,[行番号]
,[選択]
,[ﾕｰｻﾞID]
,[ﾕｰｻﾞ名]
,[ﾒｰﾙｱﾄﾞﾚｽ]
,[店舗CD]
,[店舗名称]
,[利用可否]
)
SELECT
 :createDateTime AS [作成日時]
,:aspitId AS [AspitID]
,99999 AS [行番号]
,0 AS [選択]
,ユーザ.[ﾕｰｻﾞID] AS [ﾕｰｻﾞID]
,ユーザ.[ﾕｰｻﾞ名] AS [ﾕｰｻﾞ名]
,ユーザ.[ﾒｰﾙｱﾄﾞﾚｽ] AS [ﾒｰﾙｱﾄﾞﾚｽ]
,ユーザ.[店舗CD] AS [店舗CD]
,ユーザ.[店舗名称] AS [店舗名称]
,ユーザ.[利用可否]
 FROM (SELECT *,0 AS [利用可否] FROM [M_ユーザ] WHERE 1=0) AS ユーザ
SQL;
        $parameterInfoList = new ParameterInfoList();
        $parameterInfoList->addStrValue('createDateTime', $createDateTime);
        $parameterInfoList->addStrValue('aspitId', $this->getAspitID());

        //--------------------
        // 表示順
        //[行番号]の置換
        //--------------------
        $search = ',99999 AS [行番号]';
        $sortColumns = [];
        switch ($criteria['displayOrder']) {
            default:
            case '1':
                //会員様コード
                $sortColumns[] = '[利用可否] DESC';
                $sortColumns[] = '[ﾕｰｻﾞID]';
                break;
            case '2':
                //ユーザ名
                $sortColumns[] = '[利用可否] DESC';
                $sortColumns[] = '[ﾕｰｻﾞ名]';
                $sortColumns[] = '[ﾕｰｻﾞID]';
                break;
            case '3':
                //営業所CD
                $sortColumns[] = '[店舗CD]';
                $sortColumns[] = '[利用可否] DESC';
                $sortColumns[] = '[ﾕｰｻﾞID]';
                break;
        }
        $replace = ',ROW_NUMBER() OVER (ORDER BY ' . implode(',', $sortColumns) . ') AS [行番号]';
        $insertSql = str_replace($search, $replace, $insertSql);
        $insertSql .= ' ORDER BY [行番号] ';

        //---------------------------------------------------------
        // ここまでがINSERT～SELECT～FROM～JOIN～WHERE句固定条件の部分
        // 残りの条件は後述
        //---------------------------------------------------------

        //置換用のSQL構築
        $sqlList = [];
        if ($criteria['searchUser_filterType'] === ExistsFilter::EXISTS || $criteria['searchUser_filterType'] === ExistsFilter::ALL) {
            //利用可能ユーザ
            $sql = <<<SQL
SELECT
 [ﾕｰｻﾞID]
,[ﾕｰｻﾞ名]
,[ﾒｰﾙｱﾄﾞﾚｽ]
,[店舗CD]
,[店舗名称]
,1 AS [利用可否]
 FROM [M_ユーザ] WITH(NOLOCK)
 WHERE [企業CD] = :kigyoCode_1
  AND [利用者区分] = 2
SQL;
            $parameterInfoList->addIntValue('kigyoCode_1', $this->getAspitSession()->workComCode());
            //--------------------
            // 会員様コード（ﾕｰｻﾞID）
            //--------------------
            switch ($criteria['userIdMethod']) {
                case CodeMethod::VALUE:
                    if ($this->notEmpty($criteria['userIdFrom'])) {
                        $sql .= ' AND [M_ユーザ].[ﾕｰｻﾞID] = :userIdFrom_01';
                        $parameterInfoList->addIntValue('userIdFrom_01', $criteria['userIdFrom']);
                    }
                    break;
                case CodeMethod::RANGE:
                    if ($this->notEmpty($criteria['userIdFrom'])) {
                        $sql .= ' AND [M_ユーザ].[ﾕｰｻﾞID] >= :userIdFrom_01';
                        $parameterInfoList->addIntValue('userIdFrom_01', $criteria['userIdFrom']);
                    }
                    if ($this->notEmpty($criteria['userIdTo'])) {
                        $sql .= ' AND [M_ユーザ].[ﾕｰｻﾞID] <= :userIdTo_01';
                        $parameterInfoList->addIntValue('userIdTo_01', $criteria['userIdTo']);
                    }
                    break;
            }

            //--------------------
            // ユーザ名
            //--------------------
            if ($criteria['userName'] !== '') {
                if ($criteria['userNameMethod'] === NameMethod::EXACT_MATCH) {
                    //ユーザ名：完全一致
                    $sql .= " AND ([M_ユーザ].[ﾕｰｻﾞ名] = :userName_1)";
                } else {
                    $sql .= " AND ([M_ユーザ].[ﾕｰｻﾞ名] LIKE :userName_1)";
                }
                switch ($criteria['userNameMethod']) {
                    case NameMethod::FUZZY_SEARCH:
                        //ユーザ名：部分一致
                        $userNameLike = $this->formatToFuzzySearch($criteria['userName']);
                        $parameterInfoList->addStrValue('userName_1', $userNameLike);
                        break;
                    case NameMethod::EXACT_MATCH:
                        //ユーザ名：完全一致
                        $parameterInfoList->addStrValue('userName_1', $criteria['userName']);
                        break;
                    case NameMethod::FORWARD_MATCH:
                        //ユーザ名：前方一致
                        $userNameLike = $this->formatToForwardMatch($criteria['userName']);
                        $parameterInfoList->addStrValue('userName_1', $userNameLike);
                        break;
                    case NameMethod::BACKWARD_MATCH:
                        //ユーザ名：後方一致
                        $userNameLike = $this->formatToBackwardMatch($criteria['userName']);
                        $parameterInfoList->addStrValue('userName_1', $userNameLike);
                        break;
                }
            }
            $sqlList[] = $sql;
        }
        if ($criteria['searchUser_filterType'] === ExistsFilter::NOT_EXISTS || $criteria['searchUser_filterType'] === ExistsFilter::ALL) {
            //利用停止中ユーザ
            $sql = <<<SQL
SELECT
 [ﾕｰｻﾞID]
,[ﾕｰｻﾞ名]
,[ﾒｰﾙｱﾄﾞﾚｽ]
,[店舗CD]
,[店舗名称]
,0 AS [利用可否]
 FROM [M_利用停止ﾕｰｻﾞ] WITH(NOLOCK)
 WHERE [企業CD] = :kigyoCode_2
  AND [利用者区分] = 2
SQL;
            $parameterInfoList->addIntValue('kigyoCode_2', $this->getAspitSession()->workComCode());
            //--------------------
            // 会員様コード（ﾕｰｻﾞID）
            //--------------------
            switch ($criteria['userIdMethod']) {
                case CodeMethod::VALUE:
                    if ($this->notEmpty($criteria['userIdFrom'])) {
                        $sql .= ' AND [M_利用停止ﾕｰｻﾞ].[ﾕｰｻﾞID] = :userIdFrom_02';
                        $parameterInfoList->addIntValue('userIdFrom_02', $criteria['userIdFrom']);
                    }
                    break;
                case CodeMethod::RANGE:
                    if ($this->notEmpty($criteria['userIdFrom'])) {
                        $sql .= ' AND [M_利用停止ﾕｰｻﾞ].[ﾕｰｻﾞID] >= :userIdFrom_02';
                        $parameterInfoList->addIntValue('userIdFrom_02', $criteria['userIdFrom']);
                    }
                    if ($this->notEmpty($criteria['userIdTo'])) {
                        $sql .= ' AND [M_利用停止ﾕｰｻﾞ].[ﾕｰｻﾞID] <= :userIdTo_02';
                        $parameterInfoList->addIntValue('userIdTo_02', $criteria['userIdTo']);
                    }
                    break;
            }

            //--------------------
            // ユーザ名
            //--------------------
            if ($criteria['userName'] !== '') {
                if ($criteria['userNameMethod'] === NameMethod::EXACT_MATCH) {
                    //ユーザ名：完全一致
                    $sql .= " AND ([M_利用停止ﾕｰｻﾞ].[ﾕｰｻﾞ名] = :userName_2)";
                } else {
                    $sql .= " AND ([M_利用停止ﾕｰｻﾞ].[ﾕｰｻﾞ名] LIKE :userName_2)";
                }
                switch ($criteria['userNameMethod']) {
                    case NameMethod::FUZZY_SEARCH:
                        //ユーザ名：部分一致
                        $userNameLike = $this->formatToFuzzySearch($criteria['userName']);
                        $parameterInfoList->addStrValue('userName_2', $userNameLike);
                        break;
                    case NameMethod::EXACT_MATCH:
                        //ユーザ名：完全一致
                        $parameterInfoList->addStrValue('userName_2', $criteria['userName']);
                        break;
                    case NameMethod::FORWARD_MATCH:
                        //ユーザ名：前方一致
                        $userNameLike = $this->formatToForwardMatch($criteria['userName']);
                        $parameterInfoList->addStrValue('userName_2', $userNameLike);
                        break;
                    case NameMethod::BACKWARD_MATCH:
                        //ユーザ名：後方一致
                        $userNameLike = $this->formatToBackwardMatch($criteria['userName']);
                        $parameterInfoList->addStrValue('userName_2', $userNameLike);
                        break;
                }
            }
            $sqlList[] = $sql;
        }

        //サブクエリの置換
        $search = 'SELECT *,0 AS [利用可否] FROM [M_ユーザ] WHERE 1=0';
        $replace = implode(' UNION ALL ', $sqlList);
        $insertSql = str_replace($search, $replace, $insertSql);

        //プリペアドステートメント
        $stmt = $this->prepare($insertSql);
        $stmt->bindParameterInfoList($parameterInfoList);
        return $stmt->executeSql();

    }

    /**
     * ページ遷移や更新要求のリクエストによるワークテーブル更新処理。
     *
     * TODO: 使用しない場合サンプルメソッドは削除すること
     *
     * @param string $createDateTime [WTM_仕入先ユーザ情報画面].[作成日時]
     * @param array  $requestData    画面からのリクエストデータ
     * @throws AspitDatabaseException DBエラー発生時
     */
    public function updateWorkByRequestData(string $createDateTime, array $requestData)
    {
        //SQL構築
        $sql = <<<SQL
UPDATE [WTM_仕入先ユーザ情報画面] SET
 [選択] = :isCheck
 WHERE [作成日時] = :createDateTime
 AND [AspitID] = :aspitId
 AND [ﾕｰｻﾞID] = :userId
SQL;
        if (array_key_exists('detailCount', $requestData)) {
            $maxKey = (int)$requestData['detailCount'];
            for ($key = 0; $key <= $maxKey; $key++) {
                //レコードを１行ずつ更新する
                $requestData += [
                    'checkFlag_' . $key => '0',
                    'userId_' . $key    => '0',
                ];

                //プリペアドステートメント
                $stmt = $this->prepare($sql);
                $stmt->bindStrValue('createDateTime', $createDateTime);
                $stmt->bindStrValue('aspitId', $this->getAspitID());
                $stmt->bindIntValue('isCheck', $requestData['checkFlag_' . $key]);
                $stmt->bindStrValue('userId', $requestData['userId_' . $key]);
                //更新処理
                $stmt->executeSql();
            }
        }
    }

    /**
     * [WTM_仕入先ユーザ情報画面]レコード取得処理（ページネーションあり）。
     *
     *
     * @param string     $createDateTime [WTM_仕入先ユーザ情報画面].[作成日時]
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
 FROM [WTM_仕入先ユーザ情報画面] WITH(NOLOCK)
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
 [行番号]
,[選択]
,[ﾕｰｻﾞID]
,[ﾕｰｻﾞ名]
,[ﾒｰﾙｱﾄﾞﾚｽ]
,[店舗CD]
,[店舗名称]
,[利用可否]
 FROM [WTM_仕入先ユーザ情報画面] WITH(NOLOCK)
 WHERE [作成日時] = :createDateTime_02
 AND [AspitID] = :aspitId_02
 AND [行番号] BETWEEN :rowNumberFrom AND :rowNumberTo
 ORDER BY [行番号]
SQL;
        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindStrValue('createDateTime_02', $createDateTime);
        $stmt->bindStrValue('aspitId_02', $this->getAspitID());
        $stmt->bindIntValue('rowNumberFrom', $pagingData->rowNumberFrom());
        $stmt->bindIntValue('rowNumberTo', $pagingData->rowNumberTo());
        //複数項目取得
        $data = $stmt->selectArrayData();

        //TODO: ※必要があれば $data の加工も可能（※foreach時の「&」による参照渡しはこのような加工時のみ使用すること）
        //foreach ($data as &$row) {
        //    $row['加工情報'] = 1;
        //}
        $pagingData->data = $data;

        return $pagingData;
    }

    /**
     * 選択チェック対象存在チェック処理
     *
     * @param string     $createDateTime 作成日時
     * @param PagingItem $pagingData     ページネーション用
     * @return bool 存在する場合true
     * @throws AspitDatabaseException DBエラー発生時
     */
    public function selectExistWorkTableCheckFlag(string $createDateTime, PagingItem $pagingData): bool
    {
        //SQL構築
        $sql = <<<SQL
SELECT *
FROM [WTM_仕入先ユーザ情報画面] WITH(NOLOCK)
WHERE [作成日時] = :createDateTime
  AND [AspitID] = :aspitId
  AND [選択] = 1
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
    //endregion

    //region updateメソッドでの利用メソッド

    /**
     * ユーザの利用可否切り替え更新処理
     *
     * @@param string $createDateTime [WTM_仕入先ユーザ情報画面].[作成日時]
     * @param string $updateDateTime [M_ユーザ].[更新日付]
     * @param string $isStart        true：利用開始の場合、false：利用停止の場合
     * @return int
     * @throws AspitDatabaseException DBエラー発生時
     */
    public function updateRecords(string $createDateTime, string $updateDateTime, string $isStart): int
    {
        if ($isStart === "true") {
            //[M_ユーザ]登録処理
            $this->updateStartUserRecords($createDateTime, $updateDateTime);

            //[M_利用停止ﾕｰｻﾞ]削除処理
            $rowCount = $this->deleteStartUserRecords($createDateTime);
        } else {
            //[M_利用停止ﾕｰｻﾞ]登録処理
            $this->updateStopUserRecords($createDateTime, $updateDateTime);

            //[M_ユーザ]削除処理
            $rowCount = $this->deleteStopUserRecords($createDateTime);
        }
        return $rowCount;
    }

    /**
     * [WTM_仕入先ユーザ情報画面]による[M_ユーザ]のレコード更新
     *
     *
     * @param string $createDateTime [WTM_仕入先ユーザ情報画面].[作成日時]
     * @param string $updateDateTime [M_ユーザ].[更新日付]
     * @throws AspitDatabaseException DBエラー発生時
     */
    public function updateStartUserRecords(string $createDateTime, string $updateDateTime)
    {
        //SQL構築
        //[M_ユーザ]を登録するにあたり、[WTM_仕入先ユーザ情報画面]不足している項目を[M_利用停止ﾕｰｻﾞ]から取得
        $sql = <<<SQL
INSERT INTO [M_ユーザ]
([ﾕｰｻﾞID]
,[企業CD]
,[店舗CD]
,[企業名称]
,[店舗名称]
,[ﾕｰｻﾞ名]
,[ﾊﾟｽﾜｰﾄﾞ]
,[利用者区分]
,[ﾒｰﾙｱﾄﾞﾚｽ]
,[IPｱﾄﾞﾚｽ]
,[権限区分]
,[SPﾕｰｻﾞ区分]
,[ﾏｲﾒﾆｭｰ使用区分]
,[ﾛｸﾞｲﾝ履歴使用区分]
,[Email公開]
,[お客様情報更新]
,[urlcheck]
,[CXDネクストSSO使用区分]
,[CXDネクスト顧客CD]
,[CXDネクスト店舗CD]
,[更新日付])
SELECT
[WTM_仕入先ユーザ情報画面].[ﾕｰｻﾞID]
,[M_利用停止ﾕｰｻﾞ].[企業CD]
,[WTM_仕入先ユーザ情報画面].[店舗CD]
,[M_利用停止ﾕｰｻﾞ].[企業名称]
,[WTM_仕入先ユーザ情報画面].[店舗名称]
,[WTM_仕入先ユーザ情報画面].[ﾕｰｻﾞ名]
,[M_利用停止ﾕｰｻﾞ].[ﾊﾟｽﾜｰﾄﾞ]
,[M_利用停止ﾕｰｻﾞ].[利用者区分]
,[WTM_仕入先ユーザ情報画面].[ﾒｰﾙｱﾄﾞﾚｽ]
,[M_利用停止ﾕｰｻﾞ].[IPｱﾄﾞﾚｽ]
,[M_利用停止ﾕｰｻﾞ].[権限区分]
,[M_利用停止ﾕｰｻﾞ].[SPﾕｰｻﾞ区分]
,[M_利用停止ﾕｰｻﾞ].[ﾏｲﾒﾆｭｰ使用区分]
,[M_利用停止ﾕｰｻﾞ].[ﾛｸﾞｲﾝ履歴使用区分]
,[M_利用停止ﾕｰｻﾞ].[Email公開]
,[M_利用停止ﾕｰｻﾞ].[お客様情報更新]
,[M_利用停止ﾕｰｻﾞ].[urlcheck]
,[M_利用停止ﾕｰｻﾞ].[CXDネクストSSO使用区分]
,[M_利用停止ﾕｰｻﾞ].[CXDネクスト顧客CD]
,[M_利用停止ﾕｰｻﾞ].[CXDネクスト店舗CD]
,:updateDateTime AS [更新日付]
 FROM [WTM_仕入先ユーザ情報画面] WITH(NOLOCK)
 INNER JOIN [M_利用停止ﾕｰｻﾞ]
    ON [M_利用停止ﾕｰｻﾞ].[企業CD] = :kigyoCode
    AND [M_利用停止ﾕｰｻﾞ].[ﾕｰｻﾞID] = [WTM_仕入先ユーザ情報画面].[ﾕｰｻﾞID]
    AND [M_利用停止ﾕｰｻﾞ].[店舗CD] = [WTM_仕入先ユーザ情報画面].[店舗CD]
    AND [M_利用停止ﾕｰｻﾞ].[利用者区分] = 2
 WHERE [作成日時] = :createDateTime
    AND [AspitID] = :aspitId
    AND [選択] = 1
SQL;

        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindStrValue('updateDateTime', $updateDateTime);
        $stmt->bindStrValue('kigyoCode', $this->getAspitSession()->workComCode());
        $stmt->bindStrValue('createDateTime', $createDateTime);
        $stmt->bindStrValue('aspitId', $this->getAspitID());

        //更新処理
        $stmt->executeSql();
    }

    /**
     * [M_利用停止ﾕｰｻﾞ]削除
     *
     * @param string $createDateTime [WTM_仕入先ユーザ情報画面].[作成日時]
     * @return int
     * @throws AspitDatabaseException DBエラー発生時
     */
    private function deleteStartUserRecords(string $createDateTime): int
    {
        //SQL構築
        $sql = <<<SQL
DELETE FROM [M_利用停止ﾕｰｻﾞ]
 WHERE EXISTS
(SELECT * FROM [WTM_仕入先ユーザ情報画面]
 WHERE [WTM_仕入先ユーザ情報画面].[作成日時] = :createDateTime
 AND [WTM_仕入先ユーザ情報画面].[AspitID] = :aspitId
 AND [WTM_仕入先ユーザ情報画面].[選択] = 1
 AND [M_利用停止ﾕｰｻﾞ].[ﾕｰｻﾞID] = [WTM_仕入先ユーザ情報画面].[ﾕｰｻﾞID]
 AND [M_利用停止ﾕｰｻﾞ].[企業CD] = :kigyoCode
 AND [M_利用停止ﾕｰｻﾞ].[店舗CD] = [WTM_仕入先ユーザ情報画面].[店舗CD]
)
SQL;
        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindStrValue('kigyoCode', $this->getAspitSession()->workComCode());
        $stmt->bindStrValue('createDateTime', $createDateTime);
        $stmt->bindStrValue('aspitId', $this->getAspitID());
        //SQL実行
        return $stmt->executeSql();
    }

    /**
     * [WTM_仕入先ユーザ情報画面]による[M_利用停止ﾕｰｻﾞ]のレコード更新
     *
     *
     * @param string $createDateTime [WTM_仕入先ユーザ情報画面].[作成日時]
     * @param string $updateDateTime [M_利用停止ﾕｰｻﾞ].[更新日付]
     * @throws AspitDatabaseException DBエラー発生時
     */
    public function updateStopUserRecords(string $createDateTime, string $updateDateTime)
    {
        //SQL構築
        //[M_利用停止ﾕｰｻﾞ]を登録するにあたり、[WTM_仕入先ユーザ情報画面]不足している項目を[M_ユーザﾞ]から取得
        $sql = <<<SQL
INSERT INTO [M_利用停止ﾕｰｻﾞ]
([ﾕｰｻﾞID]
,[企業CD]
,[店舗CD]
,[企業名称]
,[店舗名称]
,[ﾕｰｻﾞ名]
,[ﾊﾟｽﾜｰﾄﾞ]
,[利用者区分]
,[ﾒｰﾙｱﾄﾞﾚｽ]
,[IPｱﾄﾞﾚｽ]
,[権限区分]
,[SPﾕｰｻﾞ区分]
,[ﾏｲﾒﾆｭｰ使用区分]
,[ﾛｸﾞｲﾝ履歴使用区分]
,[Email公開]
,[お客様情報更新]
,[urlcheck]
,[CXDネクストSSO使用区分]
,[CXDネクスト顧客CD]
,[CXDネクスト店舗CD]
,[更新日付])
SELECT
[WTM_仕入先ユーザ情報画面].[ﾕｰｻﾞID]
,[M_ユーザ].[企業CD]
,[WTM_仕入先ユーザ情報画面].[店舗CD]
,[M_ユーザ].[企業名称]
,[WTM_仕入先ユーザ情報画面].[店舗名称]
,[WTM_仕入先ユーザ情報画面].[ﾕｰｻﾞ名]
,[M_ユーザ].[ﾊﾟｽﾜｰﾄﾞ]
,[M_ユーザ].[利用者区分]
,[WTM_仕入先ユーザ情報画面].[ﾒｰﾙｱﾄﾞﾚｽ]
,[M_ユーザ].[IPｱﾄﾞﾚｽ]
,[M_ユーザ].[権限区分]
,[M_ユーザ].[SPﾕｰｻﾞ区分]
,[M_ユーザ].[ﾏｲﾒﾆｭｰ使用区分]
,[M_ユーザ].[ﾛｸﾞｲﾝ履歴使用区分]
,[M_ユーザ].[Email公開]
,[M_ユーザ].[お客様情報更新]
,[M_ユーザ].[urlcheck]
,[M_ユーザ].[CXDネクストSSO使用区分]
,[M_ユーザ].[CXDネクスト顧客CD]
,[M_ユーザ].[CXDネクスト店舗CD]
,:updateDateTime AS [更新日付]
 FROM [WTM_仕入先ユーザ情報画面] WITH(NOLOCK)
 INNER JOIN [M_ユーザ]
    ON [M_ユーザ].[企業CD] = :kigyoCode
    AND [M_ユーザ].[ﾕｰｻﾞID] = [WTM_仕入先ユーザ情報画面].[ﾕｰｻﾞID]
    AND [M_ユーザ].[店舗CD] = [WTM_仕入先ユーザ情報画面].[店舗CD]
    AND [M_ユーザ].[利用者区分] = 2
 WHERE [作成日時] = :createDateTime
    AND [AspitID] = :aspitId
    AND [選択] = 1
SQL;

        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindStrValue('updateDateTime', $updateDateTime);
        $stmt->bindStrValue('kigyoCode', $this->getAspitSession()->workComCode());
        $stmt->bindStrValue('createDateTime', $createDateTime);
        $stmt->bindStrValue('aspitId', $this->getAspitID());

        //更新処理
        $stmt->executeSql();
    }

    /**
     * [M_ユーザ]削除
     *
     * @param string $createDateTime [WTM_仕入先ユーザ情報画面].[作成日時]
     * @return int
     * @throws AspitDatabaseException DBエラー発生時
     */
    private function deleteStopUserRecords(string $createDateTime): int
    {
        //SQL構築
        $sql = <<<SQL
DELETE FROM [M_ユーザ]
 WHERE EXISTS
(SELECT * FROM [WTM_仕入先ユーザ情報画面]
 WHERE [WTM_仕入先ユーザ情報画面].[作成日時] = :createDateTime
 AND [WTM_仕入先ユーザ情報画面].[AspitID] = :aspitId
 AND [WTM_仕入先ユーザ情報画面].[選択] = 1
 AND [M_ユーザ].[ﾕｰｻﾞID] = [WTM_仕入先ユーザ情報画面].[ﾕｰｻﾞID]
 AND [M_ユーザ].[企業CD] = :kigyoCode
 AND [M_ユーザ].[店舗CD] = [WTM_仕入先ユーザ情報画面].[店舗CD]
)
SQL;
        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindStrValue('kigyoCode', $this->getAspitSession()->workComCode());
        $stmt->bindStrValue('createDateTime', $createDateTime);
        $stmt->bindStrValue('aspitId', $this->getAspitID());
        //SQL実行
        return $stmt->executeSql();
    }
    //endregion

    //region 登録更新利用を想定したメソッド
    /**
     * [M_ユーザ]のレコード登録処理。
     *
     * @param array  $requestData    画面からのリクエストデータ
     * @param string $updateDateTime [更新日付]
     * @param string $isUpdate       true:更新処理、false:登録処理
     * @return int
     * @throws AspitDatabaseException DBエラー発生時
     * @throws AspitNoRecordException レコードなし時。null時。
     */
    public function insertRecord(array $requestData, string $updateDateTime, string $isUpdate): int
    {
        $rowCount = 0;
        //登録処理
        if ($isUpdate === "false") {
            //[M_ユーザ]登録処理
            $rowCount = $this->insertUserRecord($requestData, $updateDateTime);
            if ($rowCount <= 0) {
                return $rowCount;
            }
            //M_ﾓｼﾞｭｰﾙﾒﾆｭｰﾏｽﾀ.PDAﾒﾆｭｰ区分取得処理
            $pdaMenu = $this->selectModuleRecord($requestData);
            if ($pdaMenu == "0") {
                //M_ﾒﾆｭｰ管理登録
                $this->insertMenuRecord($requestData, $updateDateTime);
            } elseif ($pdaMenu == "1") {
                //M_PDAﾒﾆｭｰ管理登録
                $this->insertPDAMenuRecord($requestData, $updateDateTime);
            }
            if ($requestData['passDayMethod'] == "2") {
                $this->insertUserAuthorityRecord($requestData, $updateDateTime);

            }
            return $rowCount;
        } else {
            if ($requestData['availabilityMethod'] == "1") {
                //[M_ユーザ]更新処理
                $rowCount = $this->updateUserRecord($requestData, $updateDateTime);
                if ($rowCount == 0) {
                    return $rowCount;
                }
            } elseif ($requestData['availabilityMethod'] == "2") {
                //[M_利用停止ﾕｰｻﾞ]登録処理
                $rowCount = $this->InsertStopUserRecord($requestData, $updateDateTime);
                if ($rowCount == 0) {
                    return $rowCount;
                }
                //[M_ユーザ]削除処理
                $rowCount = $this->deleteUserRecord($requestData);
                if ($rowCount == 0) {
                    return $rowCount;
                }
            }
            return $rowCount;
        }
    }

    /**
     * [M_ユーザ]のレコード登録処理。
     *
     * @param array  $requestData    画面からのリクエストデータ
     * @param string $updateDateTime [更新日付]
     * @return int
     * @throws AspitDatabaseException DBエラー発生時
     */
    private function insertUserRecord(array $requestData, string $updateDateTime): int
    {
        //SQL構築
        //会員様コード重複チェック
        $sql = <<<SQL
SELECT
 *
 FROM [M_ユーザ] WITH(NOLOCK)
 WHERE [ユーザID] = :userId
    AND [企業CD] = :kigyoCode
SQL;
        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindStrValue('kigyoCode', $this->getAspitSession()->workComCode());
        $stmt->bindStrValue('userId', $requestData['userId']);

        try {
            //存在チェック
            if ($stmt->selectExistData()) {
                $rowCount = -1;
                return $rowCount;
            }
        } catch (AspitDatabaseException $e) {
            throw new AspitDatabaseUnexpectedException();
        }

        //SQL構築
        $sql = <<<SQL
INSERT INTO [M_ユーザ]
([ﾕｰｻﾞID]
,[企業CD]
,[店舗CD]
,[企業名称]
,[店舗名称]
,[ﾕｰｻﾞ名]
,[ﾊﾟｽﾜｰﾄﾞ]
,[利用者区分]
,[ﾒｰﾙｱﾄﾞﾚｽ]
,[IPｱﾄﾞﾚｽ]
,[権限区分]
,[SPﾕｰｻﾞ区分]
,[ﾏｲﾒﾆｭｰ使用区分]
,[ﾛｸﾞｲﾝ履歴使用区分]
,[Email公開]
,[お客様情報更新]
,[urlcheck]
,[CXDネクストSSO使用区分]
,[CXDネクスト顧客CD]
,[CXDネクスト店舗CD]
,[更新日付]
)
 select
 :userId AS [ﾕｰｻﾞID]
 ,[ログオンユーザ].[企業CD]
 ,ISNULL([M_仕入先営業所].[営業所CD], 0) AS [営業所CD]
 ,[ログオンユーザ].[企業名称]
 ,[M_仕入先営業所].[営業所名称]
 ,:userName AS [ﾕｰｻﾞ名]
 ,:password AS [ﾊﾟｽﾜｰﾄﾞ]
 ,[ログオンユーザ].[利用者区分]
 ,:mailAddress AS [ﾒｰﾙｱﾄﾞﾚｽ]
 ,[ログオンユーザ].[IPｱﾄﾞﾚｽ]
 ,[ログオンユーザ].[権限区分]
 ,[ログオンユーザ].[SPﾕｰｻﾞ区分]
 ,[ログオンユーザ].[ﾏｲﾒﾆｭｰ使用区分]
 ,[ログオンユーザ].[ﾛｸﾞｲﾝ履歴使用区分]
 ,[ログオンユーザ].[Email公開]
 ,[ログオンユーザ].[お客様情報更新]
 ,[ログオンユーザ].[urlcheck]
 ,[ログオンユーザ].[CXDネクストSSO使用区分]
 ,[ログオンユーザ].[CXDネクスト顧客CD]
 ,[ログオンユーザ].[CXDネクスト店舗CD]
 ,:updateDateTime AS [更新日付]
 from [M_ユーザ] AS ログオンユーザ
    LEFT JOIN [M_仕入先営業所]
    ON [M_仕入先営業所].[仕入先CD] = [ログオンユーザ].[企業CD]
    AND [M_仕入先営業所].[営業所CD] = :eigyoshoCode
 WHERE ログオンユーザ.[企業CD] = :workKigyoCode
 AND ログオンユーザ.[ﾕｰｻﾞID] = :workUserId
SQL;

        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindStrValue('userId', $requestData['userId']);
        $stmt->bindStrValue('userName', $requestData['userName']);
        $stmt->bindStrValue('password', $requestData['password']);
        $stmt->bindStrValue('mailAddress', $requestData['mailAddress']);
        $stmt->bindStrValue('updateDateTime', $updateDateTime);
        $stmt->bindIntValue('eigyoshoCode', $requestData['eigyosho']);
        $stmt->bindStrValue('workKigyoCode', $this->getAspitSession()->workComCode());
        $stmt->bindStrValue('workUserId', $this->getAspitSession()->logonUserId());
        //登録処理
        return $stmt->executeSql();
    }

    /**
     * M_ﾓｼﾞｭｰﾙﾒﾆｭｰﾏｽﾀ.PDAﾒﾆｭｰ区分取得処理
     *
     * @param array $requestData 画面からのリクエストデータ
     * @return string PDAﾒﾆｭｰ区分
     * @throws AspitDatabaseException DBエラー発生時。
     * @throws AspitNoRecordException レコードなし時。null時。
     */
    private function selectModuleRecord(array $requestData): string
    {
        //SQL構築
        $sql = <<<SQL
SELECT
	[FDBﾒﾆｭｰﾌﾗｸﾞ]
FROM
	[M_ﾓｼﾞｭｰﾙﾒﾆｭｰﾏｽﾀ]
WHERE
	[ﾒﾆｭｰ番号] IN(SELECT [ﾒﾆｭｰ番号] FROM [M_ﾒﾆｭｰ管理] WHERE [企業CD] = :workkigyoCode AND [ユーザID] = :workUserId)
SQL;
        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindStrValue('workkigyoCode', $this->getAspitSession()->workComCode());
        $stmt->bindStrValue('workUserId', $this->getAspitSession()->logonUserId());

        try {
            //１項目取得
            return $stmt->selectFirstData();
        } catch (AspitNoRecordException $e) {
            throw new AspitDatabaseUnexpectedException();
        }

    }

    /**
     * [M_ﾒﾆｭｰ管理]のレコード登録処理。
     *
     * @param array  $requestData    画面からのリクエストデータ
     * @param string $updateDateTime [WTM_仕入先ユーザ情報画面].[更新日付]
     * @return int
     * @throws AspitDatabaseException DBエラー発生時
     */
    private function insertMenuRecord(array $requestData, string $updateDateTime): int
    {
        //SQL構築
        $sql = <<<SQL
INSERT INTO [M_ﾒﾆｭｰ管理]
([企業CD]
,[ﾕｰｻﾞID]
,[ﾒﾆｭｰ番号]
,[更新ﾕｰｻﾞID]
,[更新日付]
)
 SELECT
[企業CD]
,:userId AS [ﾕｰｻﾞID]
,[ﾒﾆｭｰ番号]
,:logonUserId_01 AS [更新ﾕｰｻﾞID]
,:updateDateTime AS [更新日付]
FROM [M_ﾒﾆｭｰ管理]
WHERE [企業CD] = :kigyoCode
    AND [ﾕｰｻﾞID] = :logonUserId_02
SQL;

        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindStrValue('userId', $requestData['userId']);
        $stmt->bindStrValue('logonUserId_01', $this->getAspitSession()->logonUserId());
        $stmt->bindStrValue('updateDateTime', $updateDateTime);
        $stmt->bindStrValue('kigyoCode', $this->getAspitSession()->workComCode());
        $stmt->bindStrValue('logonUserId_02', $this->getAspitSession()->logonUserId());
        //登録処理
        return $stmt->executeSql();
    }

    /**
     * [M_PDAﾒﾆｭｰ管理]のレコード登録処理。
     *
     * @param array  $requestData    画面からのリクエストデータ
     * @param string $updateDateTime [WTM_仕入先ユーザ情報画面].[更新日付]
     * @return int
     * @throws AspitDatabaseException DBエラー発生時
     */
    private function insertPDAMenuRecord(array $requestData, string $updateDateTime): int
    {
        //SQL構築
        $sql = <<<SQL
INSERT INTO [M_PDAﾒﾆｭｰ管理]
([企業CD]
,[ﾕｰｻﾞID]
,[ﾒﾆｭｰ番号]
,[更新ﾕｰｻﾞID]
,[更新日付]
)
 SELECT
[企業CD]
,:userId
,[ﾒﾆｭｰ番号]
,:logonUserId_01 AS [更新ﾕｰｻﾞID]
,:updateDateTime AS [更新日付]
FROM [M_PDAﾒﾆｭｰ管理]
WHERE [企業CD] = :kigyoCode
    AND [ﾕｰｻﾞID] = :logonUserId_02
SQL;

        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindStrValue('userId', $requestData['userId']);
        $stmt->bindStrValue('logonUserId_01', $this->getAspitSession()->logonUserId());
        $stmt->bindStrValue('updateDateTime', $updateDateTime);
        $stmt->bindStrValue('kigyoCode', $this->getAspitSession()->workComCode());
        $stmt->bindStrValue('logonUserId_02', $this->getAspitSession()->logonUserId());
        //登録処理
        return $stmt->executeSql();
    }

    /**
     * [M_ﾕｰｻﾞ権限]のレコード登録処理。
     *
     * @param array  $requestData    画面からのリクエストデータ
     * @param string $updateDateTime [WTM_仕入先ユーザ情報画面].[更新日付]
     * @return int
     * @throws AspitDatabaseException DBエラー発生時
     */
    public function insertUserAuthorityRecord(array $requestData, string $updateDateTime): int
    {
        //SQL構築
        $sql = <<<SQL
INSERT INTO [M_ﾕｰｻﾞ権限]
([企業CD]
,[ﾕｰｻﾞID]
,[権限区分]
,[ﾊﾟｽﾜｰﾄﾞ区分]
,[ﾊﾟｽﾜｰﾄﾞ期限]
,[ﾊﾟｽﾜｰﾄﾞ]
,[更新日付]
)
 values (
:kigyoCode
,:userId
,0
,0
,:passDay
,:password
,:updateDateTime
)
SQL;

        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindStrValue('kigyoCode', $this->getAspitSession()->workComCode());
        $stmt->bindStrValue('userId', $requestData['userId']);
        $stmt->bindStrValue('password', $requestData['password']);
        $stmt->bindIntValue('passDay', $requestData['passDay']);
        $stmt->bindStrValue('updateDateTime', $updateDateTime);
        //登録処理
        return $stmt->executeSql();
    }

    /**
     * [M_ユーザ].[ﾕｰｻﾞ名],[ﾒｰﾙｱﾄﾞﾚｽ]を更新する処理。
     *
     * @param array  $requestData    画面からのリクエストデータ
     * @param string $updateDateTime [WTM_仕入先ユーザ情報画面].[更新日付]
     * @throws AspitDatabaseException DBエラー発生時
     */
    private function updateUserRecord(array $requestData, string $updateDateTime): int
    {
        //SQL構築
        $sql = <<<SQL
UPDATE [M_ユーザ] SET
 [ﾕｰｻﾞ名] = :username
 ,[ﾒｰﾙｱﾄﾞﾚｽ] = :mailAddress
 ,[更新日付] = :updateDateTime
 WHERE [企業CD] = :kigyoCode
    AND [ﾕｰｻﾞID] = :userId
SQL;
        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindStrValue('username', $requestData['userName']);
        $stmt->bindStrValue('mailAddress', $requestData['mailAddress']);
        $stmt->bindStrValue('updateDateTime', $updateDateTime);
        $stmt->bindStrValue('kigyoCode', $this->getAspitSession()->workComCode());
        $stmt->bindStrValue('userId', $requestData['userId']);
        //UPDATE実行
        return $stmt->executeSql();
    }

    /**
     * [M_利用停止ﾕｰｻﾞ]を登録する処理。
     *
     * @param array  $requestData    画面からのリクエストデータ
     * @param string $updateDateTime [更新日付]
     * @throws AspitDatabaseException DBエラー発生時
     */
    private function InsertStopUserRecord(array $requestData, string $updateDateTime): int
    {
        //SQL構築
        $sql = <<<SQL
INSERT INTO [M_利用停止ﾕｰｻﾞ]
([ﾕｰｻﾞID]
,[企業CD]
,[店舗CD]
,[企業名称]
,[店舗名称]
,[ﾕｰｻﾞ名]
,[ﾊﾟｽﾜｰﾄﾞ]
,[利用者区分]
,[ﾒｰﾙｱﾄﾞﾚｽ]
,[IPｱﾄﾞﾚｽ]
,[権限区分]
,[SPﾕｰｻﾞ区分]
,[ﾏｲﾒﾆｭｰ使用区分]
,[ﾛｸﾞｲﾝ履歴使用区分]
,[Email公開]
,[お客様情報更新]
,[urlcheck]
,[CXDネクストSSO使用区分]
,[CXDネクスト顧客CD]
,[CXDネクスト店舗CD]
,[更新日付])
SELECT
[M_ユーザ].[ﾕｰｻﾞID]
,[M_ユーザ].[企業CD]
,[M_ユーザ].[店舗CD]
,[M_ユーザ].[企業名称]
,[M_ユーザ].[店舗名称]
,:userName
,[M_ユーザ].[ﾊﾟｽﾜｰﾄﾞ]
,[M_ユーザ].[利用者区分]
,:mailAddress
,[M_ユーザ].[IPｱﾄﾞﾚｽ]
,[M_ユーザ].[権限区分]
,[M_ユーザ].[SPﾕｰｻﾞ区分]
,[M_ユーザ].[ﾏｲﾒﾆｭｰ使用区分]
,[M_ユーザ].[ﾛｸﾞｲﾝ履歴使用区分]
,[M_ユーザ].[Email公開]
,[M_ユーザ].[お客様情報更新]
,[M_ユーザ].[urlcheck]
,[M_ユーザ].[CXDネクストSSO使用区分]
,[M_ユーザ].[CXDネクスト顧客CD]
,[M_ユーザ].[CXDネクスト店舗CD]
,:updateDateTime AS [更新日付]
 FROM [M_ユーザ]
    WHERE [M_ユーザ].[企業CD] = :kigyoCode
    AND [M_ユーザ].[ﾕｰｻﾞID] = :userId
    AND [M_ユーザ].[利用者区分] = 2
SQL;

        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindStrValue('userName', $requestData['userName']);
        $stmt->bindStrValue('mailAddress', $requestData['mailAddress']);
        $stmt->bindStrValue('updateDateTime', $updateDateTime);
        $stmt->bindStrValue('kigyoCode', $this->getAspitSession()->workComCode());
        $stmt->bindStrValue('userId', $requestData['userId']);
        //登録処理
        return $stmt->executeSql();
    }

    /**
     * [M_ユーザ]削除処理
     *
     * @param array $requestData 画面入力項目
     * @return int
     * @throws AspitDatabaseException DBエラー発生時
     */
    private function deleteUserRecord(array $requestData): int
    {
        //SQL構築
        $sql = <<<SQL
DELETE FROM [M_ユーザ]
 WHERE [企業CD] = :kigyoCode
 AND [ﾕｰｻﾞID] = :userId
SQL;
        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindStrValue('kigyoCode', $this->getAspitSession()->workComCode());
        $stmt->bindStrValue('userId', $requestData['userId']);
        //SQL実行
        return $stmt->executeSql();
    }

    //endregion

    //region load_layer_inser.ctp表示用メソッド
    /**
     * [WTM_仕入先ユーザ情報画面]レコード取得処理(load_layer_inser.ctp)
     *
     *
     * @param string $createDateTime [WTM_仕入先ユーザ情報画面].[作成日時]
     * @param string $userId         画面選択ﾕｰｻﾞID
     * @return array 検索結果
     * @throws AspitDatabaseException DBエラー発生時
     */
    public function selectSearchLayerInsert(string $createDateTime, string $userId): array
    {
        //SQL構築(表示用リスト取得)
        $sql = <<<SQL
SELECT
 [WTM_仕入先ユーザ情報画面].[行番号]
,[WTM_仕入先ユーザ情報画面].[選択]
,[WTM_仕入先ユーザ情報画面].[ﾕｰｻﾞID]
,[WTM_仕入先ユーザ情報画面].[ﾕｰｻﾞ名]
,[WTM_仕入先ユーザ情報画面].[ﾒｰﾙｱﾄﾞﾚｽ]
,[WTM_仕入先ユーザ情報画面].[店舗CD]
,[WTM_仕入先ユーザ情報画面].[店舗名称]
,[WTM_仕入先ユーザ情報画面].[利用可否]
,[M_ユーザ].[ﾊﾟｽﾜｰﾄﾞ]
,[M_ﾕｰｻﾞ権限].[ﾊﾟｽﾜｰﾄﾞ期限]
 FROM [WTM_仕入先ユーザ情報画面] WITH(NOLOCK)
 INNER JOIN [M_ユーザ]
    ON [M_ユーザ].[ﾕｰｻﾞID] = [WTM_仕入先ユーザ情報画面].[ﾕｰｻﾞID]
    AND [M_ユーザ].[企業CD] = :kigyoCode_01
    AND [M_ユーザ].[店舗CD] = [WTM_仕入先ユーザ情報画面].[店舗CD]
 LEFT JOIN [M_ﾕｰｻﾞ権限]
    ON [M_ﾕｰｻﾞ権限].[企業CD] = :kigyoCode_02
    AND [M_ﾕｰｻﾞ権限].[ﾕｰｻﾞID] = [WTM_仕入先ユーザ情報画面].[ﾕｰｻﾞID]
 WHERE [WTM_仕入先ユーザ情報画面].[作成日時] = :createDateTime
 AND [WTM_仕入先ユーザ情報画面].[AspitID] = :aspitId
 AND [WTM_仕入先ユーザ情報画面].[ﾕｰｻﾞID] = :userId
 ORDER BY [行番号]
SQL;
        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindStrValue('kigyoCode_01', $this->getAspitSession()->workComCode());
        $stmt->bindStrValue('kigyoCode_02', $this->getAspitSession()->workComCode());
        $stmt->bindStrValue('createDateTime', $createDateTime);
        $stmt->bindStrValue('aspitId', $this->getAspitID());
        $stmt->bindStrValue('userId', $userId);

        //１行の全項目取得
        try {
            return $stmt->selectFirstRow();
        } catch (AspitNoRecordException $e) {
            //ワークの参照なのでありえない
            throw new AspitDatabaseUnexpectedException();
        }
    }

    /**
     * [M_仕入先営業所]レコード取得処理(load_layer_inser.ctp)
     *
     *
     * @return array 検索結果
     * @throws AspitDatabaseException DBエラー発生時
     */
    public function selectEigyosho(): array
    {
        //SQL構築(表示用リスト取得)
        $sql = <<<SQL
SELECT
 [営業所名称]
 FROM [M_仕入先営業所] WITH(NOLOCK)
 WHERE [仕入先CD] = :kigyoCode
 ORDER BY [営業所CD]
SQL;
        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindIntValue('kigyoCode', $this->getAspitSession()->workComCode());
        //１項目の全行取得
        return $stmt->selectFirstCol();
    }
    //endregion

}
