<?php
/**
 * Aspit
 */
declare(strict_types=1);

namespace App\Controller\Food\Master\Dao;

//インポート
use App\Common\Dao\Food\BaseAspitFoodDao;
use App\Common\Dao\Food\LDownloadLogDao;
use App\Common\Dao\Food\LPreviewLogDao;
use App\Common\Dao\ParameterInfoList;
use App\Common\Enum\Food\CodeMethod;
use App\Common\Enum\Food\EnableFilter;
use App\Common\Enum\Food\ExistsFilter;
use App\Common\Enum\Food\LStatusCode;
use App\Common\Enum\Food\NameMethod;
use App\Common\Enum\UserType;
use App\Common\Exception\AspitDatabaseException;
use App\Common\Exception\AspitDatabaseUnexpectedException;
use App\Common\Exception\AspitNoRecordException;
use App\Common\Item\AspitItem;
use App\Common\Item\PagingItem;
use App\Controller\Food\Api\Dao\ConfigurePdfDao;
use DateTimeImmutable;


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

    //region index等での利用を想定したサンプルメソッド群

    //endregion

    //region getメソッドでの利用を想定したサンプルメソッド
    /**
     * DBシステム日時の取得処理。
     *
     * TODO: 使用しない場合サンプルメソッドは削除すること
     *
     * @return DateTimeImmutable DBシステム日時
     * @throws AspitDatabaseException DBエラー発生時
     */
    public function selectDatabaseTime(): DateTimeImmutable
    {
        //SQL構築
        $sql = <<<SQL
SELECT
 FORMAT(GETDATE(), 'yyyy/MM/dd HH:mm:ss.fff') AS currentDateTime
SQL;
        //プリペアドステートメント
        $stmt = $this->prepare($sql);

        try {
            //単一項目取得
            return date_create_immutable($stmt->selectFirstData());
        } catch (AspitNoRecordException $e) {
            //TODO: あり得ないパターンのAspitNoRecordExceptionはAspitDatabaseUnexpectedExceptionを投げるようにするとよい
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
        $rowCount = $this->insertWorkByCriteria($createDateTime, $criteria);
        return $rowCount;
    }

    /**
     * ワークテーブル事前削除
     *
     * TODO: 使用しない場合サンプルメソッドは削除すること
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
     * TODO: 使用しない場合サンプルメソッドは削除すること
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
            switch ($criteria['userCodeMethod']) {
                case CodeMethod::VALUE:
                    if ($this->notEmpty($criteria['userCodeFrom'])) {
                        $sql .= ' AND [M_ユーザ].[ﾕｰｻﾞID] = :userCodeFrom';
                        $parameterInfoList->addIntValue('userCodeFrom', $criteria['userCodeFrom']);
                    }
                    break;
                case CodeMethod::RANGE:
                    if ($this->notEmpty($criteria['userCodeFrom'])) {
                        $sql .= ' AND [M_ユーザ].[ﾕｰｻﾞID] >= :userCodeFrom';
                        $parameterInfoList->addIntValue('userCodeFrom', $criteria['userCodeFrom']);
                    }
                    if ($this->notEmpty($criteria['userCodeTo'])) {
                        $sql .= ' AND [M_ユーザ].[ﾕｰｻﾞID] <= :userCodeTo';
                        $parameterInfoList->addIntValue('userCodeTo', $criteria['userCodeTo']);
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
            switch ($criteria['userCodeMethod']) {
                case CodeMethod::VALUE:
                    if ($this->notEmpty($criteria['userCodeFrom'])) {
                        $sql .= ' AND [M_利用停止ﾕｰｻﾞ].[ﾕｰｻﾞID] = :userCodeFrom';
                        $parameterInfoList->addIntValue('userCodeFrom', $criteria['userCodeFrom']);
                    }
                    break;
                case CodeMethod::RANGE:
                    if ($this->notEmpty($criteria['userCodeFrom'])) {
                        $sql .= ' AND [M_利用停止ﾕｰｻﾞ].[ﾕｰｻﾞID] >= :userCodeFrom';
                        $parameterInfoList->addIntValue('userCodeFrom', $criteria['userCodeFrom']);
                    }
                    if ($this->notEmpty($criteria['userCodeTo'])) {
                        $sql .= ' AND [M_利用停止ﾕｰｻﾞ].[ﾕｰｻﾞID] <= :userCodeTo';
                        $parameterInfoList->addIntValue('userCodeTo', $criteria['userCodeTo']);
                    }
                    break;
            }

            //--------------------
            // ユーザ名
            //--------------------
            if ($criteria['userName'] !== '') {
                if ($criteria['userNameMethod'] === NameMethod::EXACT_MATCH) {
                    //ユーザ名：完全一致
                    $sql .= " AND ([M_利用停止ﾕｰｻﾞ].[ﾕｰｻﾞ名] = :userName_1)";
                } else {
                    $sql .= " AND ([M_利用停止ﾕｰｻﾞ].[ﾕｰｻﾞ名] LIKE :userName_1)";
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
SQL;
        if (array_key_exists('key', $requestData)) {
            $maxKey = (int)$requestData['key'];
            for ($key = 0; $key <= $maxKey; $key++) {
                //行番号の情報があるレコードを１行ずつ更新する
                $requestData += [
                    'checkFlag_' . $key       => '0',
                ];

                if ($this->notEmpty($requestData['code_' . $key])) {
                    //プリペアドステートメント
                    $stmt = $this->prepare($sql);
                    $stmt->bindStrValue('createDateTime', $createDateTime);
                    $stmt->bindStrValue('aspitId', $this->getAspitID());
                    $stmt->bindIntValue('isCheck', $requestData['checkFlag_' . $key]);
                    //更新処理
                    $stmt->executeSql();
                }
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

    //region updateメソッドでの利用を想定したサンプルメソッド

    /**
     * ユーザの利用可否切り替え更新処理
     *
     * @@param string $createDateTime [WTM_仕入先ユーザ情報画面].[作成日時]
     * @param string $updateDateTime [M_ユーザ].[更新日付]
     * @param string $isStart true：利用開始の場合、false：利用停止の場合
     * @return int
     * @throws AspitDatabaseException DBエラー発生時
     */
    public function updateRecords(string $createDateTime, string $updateDateTime,string $isStart): int
    {
        if ($isStart === "true"){
            //[M_ユーザ]登録処理
            $this->updateStartUserRecords($createDateTime, $updateDateTime);

            //[M_利用停止ﾕｰｻﾞ]削除処理
            $rowCount = $this->deleteStartUserRecords($createDateTime);
        }else{
            //[M_利用停止ﾕｰｻﾞ]登録処理
            $this->updateStopUserRecords($createDateTime, $updateDateTime);

            //[M_ユーザ]削除処理
            $rowCount =$this->deleteStopUserRecords($createDateTime);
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
        $stmt->bindStrValue('createDateTime', $createDateTime);
        $stmt->bindStrValue('aspitId', $this->getAspitID());
        $stmt->bindStrValue('updateDateTime', $updateDateTime);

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
    private function deleteStartUserRecords(string $createDateTime):int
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
        $stmt->bindStrValue('createDateTime', $createDateTime);
        $stmt->bindStrValue('aspitId', $this->getAspitID());
        $stmt->bindStrValue('updateDateTime', $updateDateTime);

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

    //region insertメソッドでの利用を想定したサンプルメソッド
    /**
     * [M_ユーザ]のレコード登録処理。
     *
     * @param array  $requestData    画面からのリクエストデータ
     * @param string $updateDateTime [WTM_仕入先ユーザ情報画面].[更新日付]
     * @param string $isUpdate true:更新処理、false:登録処理
     * @return int
     * @throws AspitDatabaseException DBエラー発生時
     */
    public function insertRecord(array $requestData, string $updateDateTime, string $isUpdate)
    {
        //登録処理
        if ($isUpdate){
            //[M_ユーザ]登録処理
            $this->insertUserRecord($requestData, $updateDateTime);

            //M_ﾓｼﾞｭｰﾙﾒﾆｭｰﾏｽﾀ.PDAﾒﾆｭｰ区分取得処理
            $pdaMenu = $this->selectModuleRecord($requestData);
            if ( $pdaMenu == "0"){
                //M_ﾒﾆｭｰ管理登録
                $this->insertMenuRecord($requestData, $updateDateTime);
            }elseif ($pdaMenu == "1"){
                //M_PDAﾒﾆｭｰ管理登録
                $this->insertPDAMenuRecord($requestData, $updateDateTime);
            }
            //有効期限設定時
            if ($requestData['pass-dayMethod'] == "2"){
                //M_ﾕｰｻﾞ権限登録
                $seikyuModule = $this->selectSeikyuModuleRecord($requestData);
                if ($seikyuModule){
                    //請求DBへの登録処理
                    //TODO実装
                }
            }
        }else{
            if ($requestData['availabilityMethod'] == "1"){
                //[M_ユーザ]更新処理
                $this->updateUserRecord($requestData, $updateDateTime);
            }elseif ($requestData['availabilityMethod'] == "2"){

            }

        }
    }

    /**
     * [M_ユーザ]のレコード登録処理。
     *
     * @param array  $requestData    画面からのリクエストデータ
     * @param string $updateDateTime [WTM_仕入先ユーザ情報画面].[更新日付]
     * @return int
     * @throws AspitDatabaseException DBエラー発生時
     */
    public function insertUserRecord(array $requestData, string $updateDateTime): int
    {
        //SQL構築(件数取得)
        $sql = <<<SQL
SELECT
 COUNT(*) AS 件数
 FROM [M_ユーザ] WITH(NOLOCK)
 WHERE [ユーザID] = :userCode
    AND [企業CD] = :kigyoCode
SQL;
        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindStrValue('kigyoCode', $this->getAspitSession()->workComCode());
        $stmt->bindIntValue('userCode', $requestData['userCode']);

        try {
            //集約結果取得
            $stmt->selectCaluculateFirst();
        } catch (AspitNoRecordException $e) {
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

    /**
     * M_ﾓｼﾞｭｰﾙﾒﾆｭｰﾏｽﾀ.PDAﾒﾆｭｰ区分取得処理
     *
     * @param  array $requestData 画面からのリクエストデータ
     * @return string PDAﾒﾆｭｰ区分
     */
    public function selectModuleRecord(array $requestData): string
    {
        //SQL構築
        $sql = <<<SQL
SELECT
	[PDAﾒﾆｭｰ区分]
FROM
	[M_ﾓｼﾞｭｰﾙﾒﾆｭｰﾏｽﾀ]
WHERE
	[ﾒﾆｭｰ番号] IN(SELECT [ﾒﾆｭｰ番号] FROM [M_ﾒﾆｭｰ管理] WHERE [企業CD] = :kigyoCode AND [ユーザID] = :userId)
SQL;
        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindStrValue('kigyoCode', $this->getAspitSession()->workComCode());
        $stmt->bindStrValue('userId', $this->$requestData['userId']);

        //１項目取得
        return $stmt->selectFirstData();
    }
    /**
     * [M_ﾒﾆｭｰ管理]のレコード登録処理。
     *
     * @param array  $requestData    画面からのリクエストデータ
     * @param string $updateDateTime [WTM_仕入先ユーザ情報画面].[更新日付]
     * @return int
     * @throws AspitDatabaseException DBエラー発生時
     */
    public function insertMenuRecord(array $requestData, string $updateDateTime): int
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
,:userId
,[ﾒﾆｭｰ番号]
,:logonUserId AS [更新ﾕｰｻﾞID]
,:updateDateTime AS [更新日付]
FROM [M_ﾒﾆｭｰ管理]
WHERE [企業CD] = :kigyoCode
    AND [ﾕｰｻﾞID] = :logonUserId_01
SQL;

        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindStrValue('userId', $this->$requestData['userId']);
        $stmt->bindStrValue('logonUserId', $this->getAspitSession()->logonUserId());
        $stmt->bindStrValue('updateDateTime', $updateDateTime);
        $stmt->bindStrValue('kigyoCode', $this->getAspitSession()->workComCode());
        $stmt->bindStrValue('logonUserId_01', $this->getAspitSession()->logonUserId());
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
    public function insertPDAMenuRecord(array $requestData, string $updateDateTime): int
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
,:logonUserId AS [更新ﾕｰｻﾞID]
,:updateDateTime AS [更新日付]
FROM [M_PDAﾒﾆｭｰ管理]
WHERE [企業CD] = :kigyoCode
    AND [ﾕｰｻﾞID] = :logonUserId_01
SQL;

        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindStrValue('userId', $this->$requestData['userId']);
        $stmt->bindStrValue('logonUserId', $this->getAspitSession()->logonUserId());
        $stmt->bindStrValue('updateDateTime', $updateDateTime);
        $stmt->bindStrValue('kigyoCode', $this->getAspitSession()->workComCode());
        $stmt->bindStrValue('logonUserId_01', $this->getAspitSession()->logonUserId());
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
,[ﾊﾟｽﾜｰﾄﾞ期限警告]
,[ﾊﾟｽﾜｰﾄﾞ]
,[更新日付]
)
 SELECT
[M_ﾕｰｻﾞ権限].[企業CD]
,:userId AS [ﾕｰｻﾞID]
,[M_ﾕｰｻﾞ権限].[権限区分]
,[M_ﾕｰｻﾞ権限].[ﾊﾟｽﾜｰﾄﾞ区分]
,:passDay AS [ﾊﾟｽﾜｰﾄﾞ期限]
,[M_ﾕｰｻﾞ権限].[ﾊﾟｽﾜｰﾄﾞ期限警告]
,:password AS [ﾊﾟｽﾜｰﾄﾞ]
,:updateDateTime AS [更新日付]
FROM [M_ﾕｰｻﾞ権限]
WHERE [企業CD] = :kigyoCode
    AND [ﾕｰｻﾞID] = :logonUserId
SQL;

        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindStrValue('userId', $this->$requestData['userId']);
        $stmt->bindStrValue('password', $this->$requestData['password']);
        $stmt->bindIntValue('passDay', $this->$requestData['passDay']);
        $stmt->bindStrValue('updateDateTime', $updateDateTime);
        $stmt->bindStrValue('kigyoCode', $this->getAspitSession()->workComCode());
        $stmt->bindStrValue('logonUserId', $this->getAspitSession()->logonUserId());
        //登録処理
        return $stmt->executeSql();
    }
    /**
     * 請求モジュールを含むか判定処理
     *
     * @param  array $requestData 画面からのリクエストデータ
     * @return bool true:レコードあり　false:レコードなし
     */
    public function selectSeikyuModuleRecord(array $requestData): bool
    {
        //TODO請求DB登録
    }

    /**
     * [M_ユーザ].[ﾕｰｻﾞ名],[ﾒｰﾙｱﾄﾞﾚｽ]を更新する処理。
     *
     * @param array $requestData
     * @param string $updateDateTime [L_アップロードログF].[処理ID]
     * @throws AspitDatabaseException DBエラー発生時
     */
    public function updateUserRecord(array $requestData,string $updateDateTime)
    {
        //SQL構築
        $sql = <<<SQL
UPDATE [M_ユーザ] SET
 [ﾕｰｻﾞ名] = :username
 ,[ﾒｰﾙｱﾄﾞﾚｽ] = :mailAddress
 WHERE [企業CD] = :kigyoCode
    AND [ﾕｰｻﾞID] = :
SQL;
        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindStrValue('username', $requestData['userName']);
        $stmt->bindStrValue('mailAddress', $requestData['mailAddress']);
        //UPDATE実行
        $stmt->executeSql();
    }
    //endregion

    //region previewメソッドでの利用を想定したサンプルメソッド
    /**
     * [WTM_仕入先ユーザ情報画面]レコード取得処理(load_layer_inser.ctp)
     *
     *
     * @param string     $createDateTime [WTM_仕入先ユーザ情報画面].[作成日時]
     * @param string $selectorUserCode    画面選択ﾕｰｻﾞID
     * @return array 検索結果
     * @throws AspitDatabaseException DBエラー発生時
     */
    public function selectSearchLayerInsert(string $createDateTime, String $selectorUserCode): array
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
 FROM [WTM_仕入先ユーザ情報画面] WITH(NOLOCK)
 LEFT JOIN [M_ユーザ]
    ON [M_ユーザ].[ﾕｰｻﾞID] = [WTM_仕入先ユーザ情報画面].[ﾕｰｻﾞID]
    AND [M_ユーザ].[企業CD] = :kigyoCode
    AND [M_ユーザ].[店舗CD] = [WTM_仕入先ユーザ情報画面].[店舗CD]
 WHERE [WTM_仕入先ユーザ情報画面].[作成日時] = :createDateTime
 AND [WTM_仕入先ユーザ情報画面].[AspitID] = :aspitId
 AND [WTM_仕入先ユーザ情報画面].[ﾕｰｻﾞID] = :selectorUserCode
 ORDER BY [行番号]
SQL;
        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindStrValue('kigyoCode', $this->getAspitSession()->workComCode());
        $stmt->bindStrValue('createDateTime', $createDateTime);
        $stmt->bindStrValue('aspitId', $this->getAspitID());
        $stmt->bindIntValue('selectorUserCode', $selectorUserCode);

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
    public function selectEigyouName(): array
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
,[店舗名]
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
