<?php

/**
 * Aspit
 */

declare(strict_types=1);

namespace App\Controller\Food\Other\Dao;

//インポート
use App\Common\Dao\Food\BaseAspitFoodDao;
use App\Common\Dao\Food\WBatchCriteriaDao;
use App\Common\Dao\ParameterInfoList;
use App\Common\Enum\Food\FcMode;
use App\Common\Enum\Food\LStatusCode;
use App\Common\Enum\UserType;
use App\Common\Exception\AspitDatabaseException;
use App\Common\Exception\AspitDatabaseUnexpectedException;
use App\Common\Exception\AspitException;
use App\Common\Exception\AspitNoRecordException;
use App\Common\Exception\AspitRecordLimitOverException;
use App\Common\Item\AspitItem;
use App\Common\Item\PagingItem;
use App\Controller\Food\Api\Dao\SelectboxTenpoDao;
use App\Controller\Food\Other\Ttf110Controller;

/**
 * 「得意先特別条件承認・確認画面」画面のDAOクラス。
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
 * @version  Rev 25.5.19  V2A9-415 得意先特別条件設定を利用したリベート管理機能開発（s-1179） 新規作成 by 山下、森口
 */
class Ttf110Dao extends BaseAspitFoodDao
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
     * @param bool $isShiiresaki True:仕入先ログオン、False:企業ログオン
     * @return bool
     * @throws AspitException DBエラー発生時
     */
    public function selectExistKigyoShiiresaki(bool $isShiiresaki): bool
    {
        //SQL構築
        if ($isShiiresaki) {
            $sql = 'SELECT * FROM [M_企業仕入先] WITH(NOLOCK) WHERE [仕入先CD] = :workComCode';
        } else {
            $sql = 'SELECT * FROM [M_企業仕入先] WITH(NOLOCK) WHERE [企業CD] = :workComCode';
        }

        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindIntValue('workComCode', $this->getAspitSession()->workComCode());

        return $stmt->selectExistData();
    }

    /**
     * 店舗リストの存在チェック処理。
     *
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
    //endregion

    //region ワークテーブルの操作関連のメソッド群
    /**
     * ワークテーブル登録処理。
     *
     *
     * @param string $createDateTime [WTM_得意先特別条件承認確認].[作成日時]
     * @param array  $criteria       検索条件（画面からのリクエストデータ）
     * @param bool   $isShiiresaki   true:仕入先ログオン、false:企業ログオン
     * @return int INSERT件数
     * @throws AspitDatabaseException DBエラー発生時
     */
    public function insertWorkTable(string $createDateTime, array $criteria, bool $isShiiresaki): int
    {
        //事前削除
        $this->deleteWorkTable($createDateTime);
        //INSERT実行
        if ($isShiiresaki) {
            $rowCount = $this->insertWorkByShiiresakiCriteria($createDateTime, $criteria);
        } else {
            //TODO:仕入先用のワークテーブル登録処理が完成後、コピーして作成
            //            $rowCount = $this->insertWorkByKigyoCriteria($createDateTime, $criteria);
        }
        return $rowCount;
    }

    /**
     * ワークテーブル事前削除
     *
     *
     * @param string $createDateTime [WTM_得意先特別条件承認確認].[作成日時]
     * @throws AspitDatabaseException DBエラー発生時
     */
    private function deleteWorkTable(string $createDateTime)
    {
        //SQL構築
        $sql = <<<SQL
DELETE FROM [WTM_得意先特別条件承認確認]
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
     * 検索条件指定によるワークテーブル登録処理。(仕入先ログオン)
     *
     *
     * @param string $createDateTime [WTM_得意先特別条件承認確認].[作成日時]
     * @param array  $criteria       検索条件（画面からのリクエストデータ）
     * @return int INSERT件数
     * @throws AspitRecordLimitOverException 検索結果が上限を超えた場合
     * @throws AspitDatabaseException DBエラー発生時
     */
    private function insertWorkByShiiresakiCriteria(string $createDateTime, array $criteria): int
    {
        //SQL構築
        $sql = <<<SQL
INSERT INTO [WTM_得意先特別条件承認確認]
(
  [作成日時]
, [AspitID]
, [行番号]
, [選択フラグ]
, [申請No]
, [枝番]
, [ステータスCD]
, [回答区分]
, [依頼日]
, [回答希望日]
, [得意先コード]
, [得意先名]
, [商品コード]
, [商品名]
, [入数]
, [支払方法]
, [仕切単価]
, [通常NET]
, [条件額]
, [最終NET]
, [通常NET入力可否フラグ]
, [条件額入力可否フラグ]
, [最終NET入力可否フラグ]
, [開始日]
, [終了日]
, [期間]
, [継続区分]
, [定期変更可フラグ]
, [スポット変更可フラグ]
, [自動継続変更可フラグ]
, [仕入先提示_仕切単価]
, [仕入先提示_通常NET]
, [仕入先提示_条件額]
, [仕入先提示_最終NET]
, [仕入先提示_開始日]
, [仕入先提示_終了日]
, [仕入先提示_期間]
, [仕入先提示_継続区分]
, [仕入先コメント]
, [企業名称]
, [店舗名称]
, [企業担当者]
, [仕入先名称]
, [仕入先担当者]
, [更新日付]
)
SELECT
  :createDateTime AS [作成日時]
, :aspitId AS [AspitID]
, ROW_NUMBER() OVER(ORDER BY [回答希望日]) AS [行番号]
, 0
, T_WF.[申請No]
, T_WF.[枝番]
, T_WF.[ステータスCD]
, T_WF.[回答区分]
, T_WF.[依頼日]
, T_WF.[回答希望日]
, T_WF.[得意先コード]
, T_WF.[得意先名]
, T_WF.[商品コード]
, T_WF.[商品名]
, T_WF.[入数]
, T_WF.[支払方法]
, T_WF.[仕切単価]
, T_WF.[通常NET]
, T_WF.[条件額]
, T_WF.[最終NET]
, T_WF.[通常NET入力可否フラグ]
, T_WF.[条件額入力可否フラグ]
, T_WF.[最終NET入力可否フラグ]
, ISNULL(T_WF.[開始日], '') AS [開始日]
, ISNULL(T_WF.[終了日], '') AS [終了日]
, T_WF.[期間]
, T_WF.[継続区分]
, T_WF.[定期変更可フラグ]
, T_WF.[スポット変更可フラグ]
, T_WF.[自動継続変更可フラグ]
, T_WF.[仕入先提示_仕切単価]
, T_WF.[仕入先提示_通常NET]
, T_WF.[仕入先提示_条件額]
, T_WF.[仕入先提示_最終NET]
, ISNULL(T_WF.[仕入先提示_開始日], '') AS [仕入先提示_開始日]
, ISNULL(T_WF.[仕入先提示_終了日], '') AS [仕入先提示_終了日]
, T_WF.[仕入先提示_期間]
, T_WF.[仕入先提示_継続区分]
, T_WF.[仕入先コメント]
, [M_企業].[企業略称] AS [企業名称]
, [M_店舗].[店舗名称] AS [店舗名称]
, T_WF.[企業担当者]
, [M_仕入先].[仕入先略称] AS [仕入先名称]
, ISNULL([M_利用停止ﾕｰｻﾞ].[ﾕｰｻﾞ名], [M_ユーザ].[ﾕｰｻﾞ名]) AS [仕入先担当者]
, T_WF.[更新日付]
 FROM [T_WF_得意先特別条件情報] AS T_WF WITH(NOLOCK)
INNER JOIN [M_企業] WITH(NOLOCK)
        ON [M_企業].[企業CD] = [T_WF].[企業CD]
INNER JOIN [M_店舗] WITH(NOLOCK)
        ON [M_店舗].[企業CD] = [T_WF].[企業CD]
       AND [M_店舗].[店舗CD] = [T_WF].[店舗CD]
INNER JOIN [M_仕入先] WITH(NOLOCK)
        ON [M_仕入先].[仕入先CD] = [T_WF].[仕入先CD]
 LEFT JOIN [M_ユーザ] WITH(NOLOCK)
        ON [M_ユーザ].[企業CD] = [T_WF].[仕入先CD]
       AND [M_ユーザ].[ﾕｰｻﾞID] = [T_WF].[仕入先担当者CD]
 LEFT JOIN [M_利用停止ﾕｰｻﾞ] WITH(NOLOCK)
        ON [M_利用停止ﾕｰｻﾞ].[企業CD] = [T_WF].[仕入先CD]
       AND [M_利用停止ﾕｰｻﾞ].[ﾕｰｻﾞID] = [T_WF].[仕入先担当者CD]
WHERE [T_WF].[仕入先CD] = :shiiresakiCode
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
                $replace = 'ORDER BY T_WF.[開始日], T_WF.[企業担当者], T_WF.[得意先コード], T_WF.[商品コード], T_WF.[申請No], T_WF.[枝番]';
                break;
            case '3':
                $replace = 'ORDER BY T_WF.[依頼日], T_WF.[企業担当者], T_WF.[得意先コード], T_WF.[商品コード], T_WF.[申請No], T_WF.[枝番]';
                break;
            case '4':
                $replace = 'ORDER BY T_WF.[企業担当者], T_WF.[得意先コード], T_WF.[商品コード], T_WF.[申請No], T_WF.[枝番]';
                break;
            case '5':
                $replace = 'ORDER BY T_WF.[申請No], T_WF.[枝番]';
                break;
            default:
                $replace = 'ORDER BY T_WF.[回答希望日], T_WF.[企業担当者], T_WF.[得意先コード], T_WF.[商品コード], T_WF.[申請No], T_WF.[枝番]';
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
        // 開始日
        //--------------------
        if ($criteria['isShowBeginDateMethod'] === '1') {
            $sql .= ' AND [T_WF].[開始日] BETWEEN :beginDateFrom AND :beginDateTo';
            $parameterInfoList->addStrValue('beginDateFrom', $criteria['beginDateFrom']);
            $parameterInfoList->addStrValue('beginDateTo', $criteria['beginDateTo']);
        }

        //--------------------
        // 終了日
        //--------------------
        if ($criteria['isEndDateMethod'] === '1') {
            $sql .= ' AND [T_WF].[終了日] BETWEEN :endDateFrom AND :endDateTo';
            $parameterInfoList->addStrValue('endDateFrom', $criteria['endDateFrom']);
            $parameterInfoList->addStrValue('endDateTo', $criteria['endDateTo']);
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
        // 継続区分
        // 0：定期、1：スポット、2：自動継続
        //--------------------
        $categoryList = [];
        if ($criteria['regularCategory'] === '1') $categoryList[] = 0; //0：定期
        if ($criteria['spotCategory'] === '1') $categoryList[] = 1; //1:スポット
        if ($criteria['continueCategory'] === '1') $categoryList[] = 2; //2:自動継続
        $sql .= ' AND [T_WF].[継続区分] IN (' . implode(', ', $categoryList) . ')';

        //--------------------
        // 状態
        // 1:未割当、2：未確認、3：確認中、4：承認待ち、5：完了、9:取下
        //--------------------
        $statusCodeList = [];
        if ($criteria['noAssignee'] === '1') $statusCodeList[] = 1; //1:未割当
        if ($criteria['notChecked'] === '1') $statusCodeList[] = 2; //2:未確認
        if ($criteria['checking'] === '1') $statusCodeList[] = 3; //3:確認中
        if ($criteria['waitingApproval'] === '1') $statusCodeList[] = 4; //4:承認待ち
        if ($criteria['completed'] === '1') $statusCodeList[] = 5; //5:完了
        if ($criteria['cancelled'] === '1') $statusCodeList[] = 9; //9:取下

        $sql .= ' AND [T_WF].[ステータスCD] IN (' . implode(', ', $statusCodeList) . ')';

        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindParameterInfoList($parameterInfoList);

        $insertCount = $stmt->executeSql();
        if ($insertCount > Ttf110Controller::SEARCH_RECORD_LIMIT) {
            throw new AspitRecordLimitOverException(Ttf110Controller::SEARCH_RECORD_LIMIT);
        }

        return $insertCount;
    }

    /**
     * ページ遷移や更新要求のリクエストによるワークテーブル更新処理。
     *
     * TODO:仕様確定待ち
     * @param string $createDateTime [WTM_得意先特別条件承認確認].[作成日時]
     * @param array  $requestData    画面からのリクエストデータ
     * @throws AspitDatabaseException DBエラー発生時
     */
    public function updateWorkByRequestData(string $createDateTime, array $requestData)
    {
        //SQL構築
        $sql = <<<SQL
UPDATE [WTM_得意先特別条件承認確認] SET
  選択フラグ = :select
 ,回答区分 = :answerType
 ,仕入先提示_通常NET = :normalNet
 ,仕入先提示_条件額 = :conditionAmount
 ,仕入先提示_最終NET = :finalNet
 ,仕入先提示_開始日 = :beginDate
 ,仕入先提示_コメント = :comment
 WHERE [作成日時] = :createDateTime
 AND [AspitID] = :aspitId
 AND [申請No] = :applicationNo
 AND [枝番] = :subNo
SQL;
        if (array_key_exists('key', $requestData)) {
            $maxKey = (int)$requestData['key'];
            for ($key = 0; $key <= $maxKey; $key++) {
                //行番号の情報があるレコードを１行ずつ更新する
                //TODO: デフォルト値の追加によりチェックボックス等の漏れを防止
                $requestData += [
                    'answerTypeSelect_' . $key          => '0',
                    'answerType_' . $key                => 0,
                    'shiiresakiNormalNet_' . $key       => 0,
                    'shiiresakiConditionAmount_' . $key => 0,
                    'shiiresakiFinalNet_' . $key        => 0,
                    'shiiresakiBeginDate_' . $key       => '',
                    'shiiresakiComment_' . $key         => '',
                    'applicationNo_' . $key             => 0,
                    'subNo_' . $key                     => 0,
                ];

                if ($this->notEmpty($requestData['applicationNo_' . $key])) {
                    //プリペアドステートメント
                    $stmt = $this->prepare($sql);
                    $stmt->bindStrValue('createDateTime', $createDateTime);
                    $stmt->bindStrValue('aspitId', $this->getAspitID());
                    $stmt->bindIntValue('select', $requestData['answerTypeSelect_' . $key]);
                    $stmt->bindIntValue('answerType', $requestData['answerType_' . $key]);
                    $stmt->bindIntValue('normalNet', $requestData['shiiresakiNormalNet_' . $key]);
                    $stmt->bindIntValue('conditionAmount', $requestData['shiiresakiConditionAmount_' . $key]);
                    $stmt->bindIntValue('finalNet', $requestData['shiiresakiFinalNet_' . $key]);
                    $stmt->bindStrValue('beginDate', $requestData['shiiresakiBeginDate_' . $key]);
                    $stmt->bindStrValue('comment', $requestData['shiiresakiComment_' . $key]);
                    $stmt->bindIntValue('applicationNo', $requestData['applicationNo_' . $key]);
                    $stmt->bindIntValue('subNo', $requestData['subNo_' . $key]);
                    //更新処理
                    $stmt->executeSql();
                }
            }
        }
    }

    /**
     * [WTM_得意先特別条件承認確認]レコード取得処理（ページネーションあり）。
     *
     * TODO:仕様確定まで未実装
     *
     * @param string     $createDateTime [WTM_得意先特別条件承認確認].[作成日時]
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
 FROM [WTM_得意先特別条件承認確認] WITH(NOLOCK)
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

        //ステータスCDの更新
        $this->updateWorkStatusCode($createDateTime, $pagingData);

        //SQL構築(表示用リスト取得)
        $sql = <<<SQL
SELECT
  [作成日時]
, [AspitID]
, [行番号]
, [選択フラグ]
, [申請No]
, [枝番]
, [ステータスCD]
, [回答区分]
, [依頼日]
, [回答希望日]
, [得意先コード]
, [得意先名]
, [商品コード]
, [商品名]
, [入数]
, [支払方法]
, [仕切単価]
, [通常NET]
, [条件額]
, [最終NET]
, [通常NET入力可否フラグ]
, [条件額入力可否フラグ]
, [最終NET入力可否フラグ]
, [開始日]
, [終了日]
, [期間]
, [継続区分]
, [定期変更可フラグ]
, [スポット変更可フラグ]
, [自動継続変更可フラグ]
, [仕入先提示_仕切単価]
, [仕入先提示_通常NET]
, [仕入先提示_条件額]
, [仕入先提示_最終NET]
, [仕入先提示_開始日]
, [仕入先提示_終了日]
, [仕入先提示_期間]
, [仕入先提示_継続区分]
, [仕入先コメント]
, [企業名称]
, [店舗名称]
, [企業担当者]
, [仕入先名称]
, [仕入先担当者]
, [更新日付]
 FROM [WTM_得意先特別条件承認確認] WITH(NOLOCK)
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

    /**
     * ワークテーブルのステータスCD更新処理。
     *
     *
     * @param string     $createDateTime [WTM_得意先特別条件承認確認].[作成日時]
     * @param PagingItem $pagingData     ページネーション用
     * @throws AspitDatabaseException DBエラー発生時
     */
    private function updateWorkStatusCode(string $createDateTime, PagingItem $pagingData)
    {
        //SQL構築
        $sql = <<<SQL
UPDATE [WTM_得意先特別条件承認確認] SET
 [ステータスCD] = 3
 WHERE [作成日時] = :createDateTime
 AND [AspitID] = :aspitId
 AND [ステータスCD] = 2
 AND [行番号] BETWEEN :rowNumberFrom AND :rowNumberTo
SQL;

        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindStrValue('createDateTime', $createDateTime);
        $stmt->bindStrValue('aspitId', $this->getAspitID());
        $stmt->bindIntValue('rowNumberFrom', $pagingData->rowNumberFrom());
        $stmt->bindIntValue('rowNumberTo', $pagingData->rowNumberTo());
        //更新処理
        $stmt->executeSql();
    }
    //endregion

    //region updateメソッドでの利用を想定したメソッド
    /**
     * [T_WF_得意先特別条件情報]の排他チェック。
     *
     * @param string $createDateTime [WTM_得意先特別条件承認確認].[作成日時]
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
       FROM [WTM_得意先特別条件承認確認] AS WT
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
     * [WTM_得意先特別条件承認確認]による[T_WF_得意先特別条件情報]のレコード更新処理。
     *
     * TODO: 仕様確定後、見直し
     *
     * @param string $createDateTime [WTM_得意先特別条件承認確認].[作成日時]
     * @param string $updateDateTime [T_WF_得意先特別条件情報].[更新日付]
     * @return int
     * @throws AspitDatabaseException DBエラー発生時
     */
    public function updateRecords(string $createDateTime, string $updateDateTime): int
    {
        //SQL構築
        $sql = <<<SQL
UPDATE [T_WF_得意先特別条件情報]
   SET  [ステータスCD] = CASE WHEN [回答区分] = '' THEN [ステータスCD] ELSE 4 END
       ,[ステータス更新日時] = CASE WHEN [回答区分] = '' THEN [ステータス更新日時] ELSE :updateDateTime_01 END
       ,[ﾕｰｻﾞID] = :logonUserId
       ,[更新日付] = :updateDateTime_02
  FROM [WTM_得意先特別条件承認確認] AS WT
 WHERE WT.作成日時 = :createDateTime
   AND WT.AspitID = :aspitId
   AND [T_WF_得意先特別条件情報].申請No = WT.申請No
   AND [T_WF_得意先特別条件情報].枝番 = WT.枝番
SQL;

        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindStrValue('createDateTime', $createDateTime);
        $stmt->bindStrValue('aspitId', $this->getAspitID());
        $stmt->bindStrValue('logonUserId', $this->getAspitSession()->logonUserId());
        $stmt->bindStrValue('updateDateTime_01', $updateDateTime);
        $stmt->bindStrValue('updateDateTime_02', $updateDateTime);
        //更新処理
        return $stmt->executeSql();
    }
    //endregion

    //region loadLayerDetailsメソッドでの利用を想定したメソッド
    /**
     * [T_WF_得意先特別条件情報][T_WF_得意先特別条件情報_履歴]の取得処理。
     *
     * @param array $requestData 画面からのリクエストデータ
     * @return array 設定リスト
     * @throws AspitDatabaseException DBエラー発生時
     */
    public function selectHistoryList(array $requestData): array
    {
        //SQL構築
        $sql = <<<SQL
SELECT
 [T_WF].[申請No]
,[T_WF].[枝番]
,[T_WF].[ステータスCD]
,[T_WF].[ステータス更新日時]
,[T_WF].[企業担当者]
,[T_WF].[得意先コード]
,[T_WF].[得意先名]
,[T_WF].[商品コード]
,[T_WF].[商品名]
,[T_WF].[入数]
,[T_WF].[通常NET]
,[T_WF].[条件額]
,[T_WF].[最終NET]
,[T_WF].[通常NET入力可否フラグ]
,[T_WF].[条件額入力可否フラグ]
,[T_WF].[最終NET入力可否フラグ]
,ISNULL([T_WF].[開始日],'') AS 開始日
,ISNULL([T_WF].[終了日],'') AS 終了日
,[T_WF].[継続区分]
,[T_WF].[仕入先提示_通常NET]
,[T_WF].[仕入先提示_条件額]
,[T_WF].[仕入先提示_最終NET]
,ISNULL([T_WF].[仕入先提示_開始日],'') AS 仕入先提示_開始日
,ISNULL([T_WF].[仕入先提示_終了日],'') AS 仕入先提示_終了日
,[T_WF].[コメント]
,[T_WF].[仕入先提示_コメント]
,[M_ユーザ].[ﾕｰｻﾞ名] AS [仕入先担当者]
,'9999/99/99' AS [履歴登録日時]
  FROM [T_WF_得意先特別条件情報] AS [T_WF] WITH(NOLOCK)
  LEFT JOIN [M_ユーザ] WITH(NOLOCK)
    ON [T_WF].[仕入先担当者CD] = [M_ユーザ].[ﾕｰｻﾞID]
   AND [T_WF].[仕入先CD] = [M_ユーザ].[企業CD]
 WHERE [T_WF].[申請No] = :applicationNo_01
   AND [T_WF].[枝番] = :subNo_01
UNION ALL
 SELECT
 [T_WF].[申請No]
,[T_WF].[枝番]
,[T_WF].[ステータスCD]
,[T_WF].[ステータス更新日時]
,[T_WF].[企業担当者]
,[T_WF].[得意先コード]
,[T_WF].[得意先名]
,[T_WF].[商品コード]
,[T_WF].[商品名]
,[T_WF].[入数]
,[T_WF].[通常NET]
,[T_WF].[条件額]
,[T_WF].[最終NET]
,[T_WF].[通常NET入力可否フラグ]
,[T_WF].[条件額入力可否フラグ]
,[T_WF].[最終NET入力可否フラグ]
,ISNULL([T_WF].[開始日],'') AS 開始日
,ISNULL([T_WF].[終了日],'') AS 終了日
,[T_WF].[継続区分]
,[T_WF].[仕入先提示_通常NET]
,[T_WF].[仕入先提示_条件額]
,[T_WF].[仕入先提示_最終NET]
,ISNULL([T_WF].[仕入先提示_開始日],'') AS 仕入先提示_開始日
,ISNULL([T_WF].[仕入先提示_終了日],'') AS 仕入先提示_終了日
,[T_WF].[コメント]
,[T_WF].[仕入先提示_コメント]
,[M_ユーザ].[ﾕｰｻﾞ名] AS [仕入先担当者]
,[T_WF].[履歴登録日時]
  FROM [T_WF_得意先特別条件情報_履歴] AS [T_WF] WITH(NOLOCK)
  LEFT JOIN [M_ユーザ] WITH(NOLOCK)
    ON [T_WF].[仕入先担当者CD] = [M_ユーザ].[ﾕｰｻﾞID]
   AND [T_WF].[仕入先CD] = [M_ユーザ].[企業CD]
 WHERE [T_WF].[申請No] = :applicationNo_02
   AND [T_WF].[枝番] = :subNo_02
 ORDER BY 履歴登録日時 DESC
SQL;
        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindIntValue('applicationNo_01', $requestData['applicationNo']);
        $stmt->bindIntValue('subNo_01', $requestData['subNo']);
        $stmt->bindIntValue('applicationNo_02', $requestData['applicationNo']);
        $stmt->bindIntValue('subNo_02', $requestData['subNo']);

        //複数項目取得
        return $stmt->selectArrayData();
    }
    //endregion

    //region kickExePreviewOrDownloadメソッドでの利用を想定したメソッド
    /**
     * 検索条件指定による[W_抽出条件][W_バッチ連携抽出条件_選択店舗]登録処理。
     *
     * @param string $createDateTime [W_バッチ連携抽出条件].[作成日時]
     * @param array  $criteria       検索条件（画面からのリクエストデータ）
     * @param bool   $isShiiresaki   True:仕入先ログオン、False:企業ログオン
     * @throws AspitDatabaseException DBエラー発生時
     */
    public function insertWConditionByCriteria(string $createDateTime, array $criteria, bool $isShiiresaki, bool $isPreview = false)
    {
        $aspitSession = $this->getAspitSession();
        //事前削除
        $this->deleteWCondition($createDateTime);

        $dao = new WBatchCriteriaDao($this->info);


        //--------------------
        // 継続区分
        // 0：スポット、1：自動継続
        //--------------------
        $categoryList = [];
        if ($criteria['spotCategory'] === '1') $categoryList[] = 0; //0：スポット
        if ($criteria['continueCategory'] === '1') $categoryList[] = 1; //1:自動継続

        //--------------------
        // 状態
        //   完了以外
        //     2：未確認、3：確認中、4：承認待ち
        //   完了
        //     5：完了
        //--------------------
        $statusCodeList = [];
        if ($criteria['isCompletedMethod'] === '0') {
            if ($criteria['notChecked'] === '1') $statusCodeList[] = 2; //2:未確認
            if ($criteria['checking'] === '1') $statusCodeList[] = 3; //3:確認中
            if ($criteria['waitingApproval'] === '1') $statusCodeList[] = 4; //4:承認待ち
        } else {
            if ($criteria['complete'] === '1') $statusCodeList[] = 5; //5:完了
        }

        //$optionCriteriaを組み立て
        $optionCriteria = [
            'isShiiresaki'             => $isShiiresaki,
            'displayOrder'             => $criteria['displayOrder'],
            'requestedDateFrom'        => $criteria['isShowRequestedDateMethod'] === '1' ? $criteria['requestedDateFrom'] : '',
            'requestedDateTo'          => $criteria['isShowRequestedDateMethod'] === '1' ? $criteria['requestedDateTo'] : '',
            'responseDateFrom'         => $criteria['isShowResponseDateMethod'] === '1' ? $criteria['responseDateFrom'] : '',
            'responseDateTo'           => $criteria['isShowResponseDateMethod'] === '1' ? $criteria['responseDateTo'] : '',
            'beginDateFrom'            => $criteria['isShowBeginDateMethod'] === '1' ? $criteria['beginDateFrom'] : '',
            'beginDateTo'              => $criteria['isShowBeginDateMethod'] === '1' ? $criteria['beginDateTo'] : '',
            'endDateFrom'              => $criteria['isShowEndDateMethod'] === '1' ? $criteria['endDateFrom'] : '',
            'endDateTo'                => $criteria['isShowEndDateMethod'] === '1' ? $criteria['endDateTo'] : '',
            'kigyoCode'                => $isShiiresaki ? $criteria['kigyo'] : $aspitSession->workComCode(),
            'shiiresakiCode'           => $isShiiresaki ? $aspitSession->workComCode() : $criteria['shiiresaki'],
            'kigyoRepresentative'      => $criteria['kigyoRepresentative'] ?: '',
            'shiiresakiRepresentative' => $criteria['shiiresakiRepresentative'] ?: '',
            'regularClientCode'        => $criteria['regularClientCode'] ?: '',
            'regularClientName'        => $criteria['regularClientName'] ?: '',
            'productCode'              => $criteria['productCode'] ?: '',
            'productName'              => $criteria['productName'] ?: '',
            'applicationNo'            => $criteria['applicationNo'] ?: '',
            'continuationCategory'     => implode(', ', $categoryList),
            'state'                    => implode(', ', $statusCodeList),
        ];
        //[W_バッチ連携抽出条件]への登録
        $dao->insertCriteria($createDateTime, '', '', $optionCriteria);

        //[W_バッチ連携抽出条件_選択店舗]への登録
        $tenpoPkeyList = explode(",", implode(",", $criteria['tenpo']));
        $dao->insertCriteria_Tenpo($createDateTime, $criteria['fcmode'], $criteria['tenpoKubun'], '', $tenpoPkeyList, $criteria['kigyo']);
    }

    /**
     * [W_バッチ連携抽出条件]の事前削除
     *
     * @param string $createDateTime [作成日時]
     * @throws AspitDatabaseException DBエラー発生時
     */
    private function deleteWCondition(string $createDateTime)
    {
        $sql = 'DELETE FROM [W_バッチ連携抽出条件] WHERE [作成日時] = :createDateTime AND [AspitID] = :aspitId';
        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindStrValue('createDateTime', $createDateTime);
        $stmt->bindStrValue('aspitId', $this->getAspitID());
        //SQL実行
        $stmt->executeSql();
    }

    /**
     * [L_得意先特別条件ログF]・[L_得意先特別条件_検索条件F] への登録処理。
     *
     * @param string $createDateTime [WTM_得意先特別条件承認確認].[作成日時]
     * @param array  $requestData    画面からのリクエストデータ
     * @param bool   $isPreview      True:帳票出力処理、False:ダウンロード処理
     * @param bool   $isShiiresaki   True:仕入先ログオン、False:企業ログオン
     * @param string $programId      プログラムID
     * @return string [L_得意先特別条件ログF].[処理ID]
     * @throws AspitDatabaseException DBエラー発生時
     */
    public function insertLogTables(string $createDateTime, array $requestData, bool $isPreview, bool $isShiiresaki, string $programId): string
    {
        $criteriaList = [];
        $criteria = '';

        //・表示順
        switch ($requestData['displayOrder']) {
            case '1':
                $criteria = '回答希望日';
                break;
            case '2':
                $criteria = '開始日';
                break;
            case '3':
                $criteria = '依頼日';
                break;
            case '4':
                $criteria = '依頼番号';
                break;
            case '5':
                $criteria = '仕入先担当者';
                break;
        }
        $criteriaList[] = ['name' => '表示順', 'value' => $criteria];

        //依頼日
        if ($requestData['isShowRequestedDateMethod'] === '0') {
            $criteria = '指定無し';
        } else {
            $criteria = $requestData['requestedDateFrom'] . ' ~ ' . $requestData['requestedDateTo'];
        }
        $criteriaList[] = ['name' => '依頼日', 'value' => $criteria];

        //回答希望日
        if ($requestData['isShowResponseDateMethod'] === '0') {
            $criteria = '指定無し';
        } else {
            $criteria = $requestData['responseDateFrom'] . ' ~ ' . $requestData['responseDateTo'];
        }
        $criteriaList[] = ['name' => '回答希望日', 'value' => $criteria];

        //開始日
        if ($requestData['isShowBeginDateMethod'] === '0') {
            $criteria = '指定無し';
        } else {
            $criteria = $requestData['beginDateFrom'] . ' ~ ' . $requestData['beginDateTo'];
        }
        $criteriaList[] = ['name' => '開始日', 'value' => $criteria];

        //終了日
        if ($requestData['isShowEndDateMethod'] === '0') {
            $criteria = '指定無し';
        } else {
            $criteria = $requestData['endDateFrom'] . ' ~ ' . $requestData['endDateTo'];
        }
        $criteriaList[] = ['name' => '終了日', 'value' => $criteria];

        if ($isShiiresaki) {
            //企業
            $criteriaList[] = ['name' => '選択企業', 'value' => $requestData['kigyoName']];
        } else {
            //仕入先
            $criteriaList[] = ['name' => '選択仕入先', 'value' => $requestData['shiiresakiName']];

            //仕入先担当者
            if ($this->notEmpty($requestData['shiiresakiRepresentative'])) {
                $criteria = $requestData['shiiresakiRepresentative'];
            } else {
                $criteria = '指定無し';
            }
            $criteriaList[] = ['name' => '仕入先担当者', 'value' => $criteria];
        }

        //店舗
        $tenpoList = $requestData['tenpo'];
        if (in_array('0', $tenpoList)) {
            $tenpoOutputText = '全ての店舗';
        } else {
            $dataCount = count($tenpoList);
            if ($dataCount === 1) {
                $tenpoOutputText = $requestData['tenpoFirstSelected'];
            } else {
                $tenpoOutputText = $requestData['tenpoFirstSelected'] . ' 他' . ($dataCount - 1) . '店舗';
            }
        }
        $criteriaList[] = ['name' => '選択店舗', 'value' => $tenpoOutputText];


        //担当者・企業担当者
        if ($this->notEmpty($requestData['kigyoRepresentative'])) {
            $criteria = $requestData['kigyoRepresentative'];
        } else {
            $criteria = '指定無し';
        }
        $criteriaList[] = ['name' => $isShiiresaki ? '企業担当者' : '担当者', 'value' => $criteria];

        //得意先(コード)
        if ($this->notEmpty($requestData['regularClientCode'])) {
            $criteria = $requestData['regularClientCode'];
        } else {
            $criteria = '指定無し';
        }
        $criteriaList[] = ['name' => '得意先(コード)', 'value' => $criteria];

        //得意先(名称)
        if ($this->notEmpty($requestData['regularClientName'])) {
            $criteria = $requestData['regularClientName'];
        } else {
            $criteria = '指定無し';
        }
        $criteriaList[] = ['name' => '得意先(名称)', 'value' => $criteria];

        //商品(コード)
        if ($this->notEmpty($requestData['productCode'])) {
            $criteria = $requestData['productCode'];
        } else {
            $criteria = '指定無し';
        }
        $criteriaList[] = ['name' => '商品(コード)', 'value' => $criteria];

        //商品(名称)
        if ($this->notEmpty($requestData['productName'])) {
            $criteria = $requestData['productName'];
        } else {
            $criteria = '指定無し';
        }
        $criteriaList[] = ['name' => '商品(名称)', 'value' => $criteria];

        //申請No
        if ($this->notEmpty($requestData['applicationNo'])) {
            $criteria = $requestData['applicationNo'];
        } else {
            $criteria = '指定無し';
        }
        $criteriaList[] = ['name' => '申請No', 'value' => $criteria];

        //継続区分
        if ($requestData['continueCategory'] && $requestData['spotCategory']) {
            $criteria = '自動継続・スポット';
        } elseif ($requestData['continueCategory']) {
            $criteria = '自動継続';
        } else {
            $criteria = 'スポット';
        }
        $criteriaList[] = ['name' => '継続区分', 'value' => $criteria];

        //状態
        if ($requestData['isCompletedMethod'] === '0') {
            //完了以外
            if ($requestData['notChecked']) {
                $criteria = '未確認';
            }
            if ($requestData['checking']) {
                if ($criteria !== '') $criteria .= '・';

                $criteria .= '確認中';
            }
            if ($requestData['waitingApproval']) {
                if ($criteria !== '') $criteria .= '・';
                $criteria .= '承認待ち';
            }
            if ($isShiiresaki && $requestData['noAssignee']) {
                if ($criteria !== '') $criteria .= '・';
                $criteria .= '担当者未設定';
            }
        } else {
            $criteria = '完了';
        }
        $criteriaList[] = ['name' => '状態', 'value' => $criteria];


        $shoriId = $this->insertPreviewLog($createDateTime, $programId, '', $isPreview);
        $this->insertPreviewCriteria($shoriId, $criteriaList);
        return $shoriId;
    }

    /**
     * [L_得意先特別条件ログF] への登録処理。
     *
     * @param string $createDateTime 作成日時
     * @param string $programId      プログラムID
     * @param string $fileName       ファイル名
     * @param bool   $isPreview      True:帳票出力処理、False:ダウンロード処理
     * @return string [L_得意先特別条件ログF].[処理ID]
     * @throws AspitDatabaseException DBエラー発生時
     */
    private function insertPreviewLog(string $createDateTime, string $programId, string $fileName, bool $isPreview): string
    {
        $aspitSession = $this->getAspitSession();
        //SQL構築
        $sql = <<<SQL
INSERT INTO [L_得意先特別条件ログF]
([AspitID]
,[作成日時]
,[ProgramId]
,[実行ﾕｰｻﾞID]
,[ComType]
,[ComCD]
,[BrcCD]
,[処理ｽﾃｰﾀｽ]
,[ﾌｧｲﾙ名]
,[保存先ﾌｧｲﾙﾊﾟｽ]
,[実行区分]
) VALUES
(:aspitID
,:createDateTime
,:programId
,:logonUserId
,:logonUserType
,:workComCode
,:workBrcCode
,0
,:fileName
,''
,:isPreview
)
SQL;
        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindStrValue('aspitID', $aspitSession->aspitId());
        $stmt->bindStrValue('createDateTime', $createDateTime);
        $stmt->bindStrValue('programId', $programId);
        $stmt->bindStrValue('logonUserId', $aspitSession->logonUserId());
        $stmt->bindIntValue('logonUserType', $aspitSession->logonUserType());
        $stmt->bindIntValue('workComCode', $aspitSession->workComCode());
        $stmt->bindIntValue('workBrcCode', $aspitSession->workBrcCode());
        $stmt->bindStrValue('fileName', $fileName);
        $stmt->bindIntValue('isPreview', ($isPreview ? 1 : 0));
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
     * [L_得意先特別条件_検索条件F] への登録処理。
     *
     * @param string $shoriId        [L_得意先特別条件ログF].[処理ID]
     * @param array  $criteriaList   [
     *                               'name'  => 検索条件名,
     *                               'value' => 検索条件値,
     *                               ]
     *                               を登録件数分格納した二次元配列
     * @throws AspitDatabaseException DBエラー発生時
     */
    private function insertPreviewCriteria(string $shoriId, array $criteriaList)
    {
        //SQL構築
        $sql = <<<SQL
INSERT INTO [L_得意先特別条件_検索条件F]
([処理ID]
,[表示順]
,[検索条件名]
,[検索条件値]
)
VALUES
(:shoriId, :orderNumber, :criteriaName, :criteriaValue)
SQL;
        //SQLのVALUE部は置き換えを行う（検索条件名・検索条件値は文字列が長い場合は切り捨てる）
        $suffixList = [];
        $sqlValueList = [];
        foreach ($criteriaList as $index => $criteria) {
            $suffix = str_pad((string)$index, 2, '0', STR_PAD_LEFT);
            $suffixList[$index] = $suffix;
            $sqlValueList[] = "(:shoriId_{$suffix}, :orderNumber_{$suffix}, CONVERT(varchar(20), :criteriaName_{$suffix}), CONVERT(varchar(100), :criteriaValue_{$suffix}))";
        }
        $sql = str_replace('(:shoriId, :orderNumber, :criteriaName, :criteriaValue)', implode(',', $sqlValueList), $sql);

        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $orderNumber = 1;
        foreach ($criteriaList as $index => $criteria) {
            $suffix = $suffixList[$index];
            $stmt->bindIntValue('shoriId_' . $suffix, $shoriId);
            $stmt->bindIntValue('orderNumber_' . $suffix, $orderNumber);
            $stmt->bindStrValue('criteriaName_' . $suffix, $criteria['name']);
            $stmt->bindStrValue('criteriaValue_' . $suffix, $criteria['value']);
            $orderNumber++;
        }
        //INSERT実行
        $rowCount = $stmt->executeSql();
        if ($rowCount <= 0) {
            throw new AspitDatabaseUnexpectedException();
        }
    }

    /**
     * [L_得意先特別条件ログF]と[L_得意先特別条件_検索条件F] の削除処理。
     *
     *
     * バッチ起動処理で通信エラー発生した際に、処理中のレコードを除去するために使用する。
     * この処理自体がエラー時用処理の為、この処理内でDBエラーが発生しても例外をthrowしない。
     *
     * @param string $shoriId [L_得意先特別条件ログF].[処理ID]
     * @return int 削除行数
     */
    public function deleteLogTables(string $shoriId): int
    {
        $rowCount = 0;
        try {
            //SQL構築
            $sql = 'DELETE FROM dbo.[L_得意先特別条件ログF] WHERE dbo.[L_得意先特別条件ログF].[処理ID] = :shoriId';
            //プリペアドステートメント
            $stmt = $this->prepare($sql);
            $stmt->bindIntValue('shoriId', $shoriId);
            //DELETE実行
            $rowCount += $stmt->executeSql();
        } catch (AspitDatabaseException $ignore) {
        }
        try {
            //SQL構築
            $sql = 'DELETE FROM dbo.[L_得意先特別条件_検索条件F] WHERE dbo.[L_得意先特別条件_検索条件F].[処理ID] = :shoriId';
            //プリペアドステートメント
            $stmt = $this->prepare($sql);
            $stmt->bindIntValue('shoriId', $shoriId);
            //DELETE実行
            $rowCount += $stmt->executeSql();
        } catch (AspitDatabaseException $ignore) {
        }
        return $rowCount;
    }
    //endregion

    //region waitPreviewOrDownloadメソッドでの利用を想定したメソッド
    /**
     * [L_得意先特別条件ログF].[処理ｽﾃｰﾀｽ] の取得処理。
     *
     *
     * @param string $shoriId 処理ID
     * @return string [L_得意先特別条件ログF].[処理ｽﾃｰﾀｽ]
     * @throws AspitDatabaseException DBエラー発生時
     */
    public function selectDownloadStatus(string $shoriId): string
    {
        //SQL構築
        $sql = 'SELECT [処理ｽﾃｰﾀｽ] FROM [L_得意先特別条件ログF] WITH(NOLOCK) WHERE [処理ID] = :shoriId';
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
     * [L_得意先特別条件ログF].[処理ｽﾃｰﾀｽ]が100未満だった場合に、999(異常終了)に更新する処理。
     *
     *
     * ダウンロード用のバッチ起動処理で起動エラーが発生した際に、処理中のレコードを異常終了にするために使用する。
     * この処理自体がエラー時用処理の為、この処理内でDBエラーが発生しても例外をthrowしない。
     *
     * @param string $shoriId [L_得意先特別条件ログF].[処理ID]
     * @return int 更新行数
     */
    public function updateDownloadLogStatus_ProcessingToFailed(string $shoriId): int
    {
        try {
            //SQL構築
            $sql = <<<SQL
UPDATE [L_得意先特別条件ログF] SET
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

    //region loadHistoryLayerメソッドでの利用を想定したメソッド
    /**
     * ダウンロード実行履歴の取得。
     *
     *
     * @param string $fcmode   FCMode
     * @param int    $keepDays 表示日数
     * @return array [L_ダウンロードログF]の２次元配列
     * @throws AspitDatabaseException DBエラー発生時
     */
    public function selectDownloadLog(string $fcmode, int $keepDays): array
    {
        return $this->selectPreviewOrDownloadLog($fcmode, $keepDays, false);
    }

    /**
     * ダウンロード実行履歴の検索条件の取得。
     *
     *
     * @param string $fcmode   FCMode
     * @param int    $keepDays 表示日数
     * @return array ３次元配列（ [ 処理ID =>[L_得意先特別条件_検索条件F]の２次元配列 ] という構造）
     * @throws AspitDatabaseException DBエラー発生時
     */
    public function selectDownloadCriteria(string $fcmode, int $keepDays): array
    {
        return $this->selectPreviewOrDownloadCriteria($fcmode, $keepDays, false);
    }

    /**
     * プレビュー実行履歴の取得。
     *
     *
     * @param string $fcmode   FCMode
     * @param int    $keepDays 表示日数
     * @return array [L_ダウンロードログF]の２次元配列
     * @throws AspitDatabaseException DBエラー発生時
     */
    public function selectPreviewLog(string $fcmode, int $keepDays): array
    {
        return $this->selectPreviewOrDownloadLog($fcmode, $keepDays, true);
    }

    /**
     * プレビュー実行履歴の検索条件の取得。
     *
     *
     * @param string $fcmode   FCMode
     * @param int    $keepDays 表示日数
     * @return array ３次元配列（ [ 処理ID =>[L_得意先特別条件_検索条件F]の２次元配列 ] という構造）
     * @throws AspitDatabaseException DBエラー発生時
     */
    public function selectPreviewCriteria(string $fcmode, int $keepDays): array
    {
        return $this->selectPreviewOrDownloadCriteria($fcmode, $keepDays, true);
    }

    /**
     * [L_得意先特別条件ログF] の取得処理。
     *
     * @param string $fcmode    FCMode
     * @param int    $keepDays  表示日数
     * @param bool   $isPreview True:帳票出力処理、False:ダウンロード処理
     * @return array [L_得意先特別条件ログF]の２次元配列
     * @throws AspitDatabaseException DBエラー発生時
     */
    public function selectPreviewOrDownloadLog(string $fcmode, int $keepDays, bool $isPreview): array
    {
        $aspitSession = $this->getAspitSession();
        //SQL構築
        $sql = <<<SQL
SELECT
 ログ.[処理ID]
,ログ.[作成日時]
,ログ.[実行ﾕｰｻﾞID]
,ログ.[処理ｽﾃｰﾀｽ]
,ログ.[ﾌｧｲﾙ名]
,ログ.[保存先ﾌｧｲﾙﾊﾟｽ]
 FROM [L_得意先特別条件ログF] AS ログ WITH(NOLOCK)
 WHERE ログ.[作成日時] >= CONVERT(VARCHAR, DATEADD(DAY, -1 * :keepDays, GETDATE()), 111)
 AND ログ.[ProgramId] = :programId
 AND ログ.[ComType] = :logonUserType
 AND ログ.[ComCD] = :workComCode
 AND ログ.[BrcCD] = :workBrcCode
 AND ログ.[実行ﾕｰｻﾞID] = :logonUserId
 AND ログ.[実行区分] = :isPreview
 ORDER BY ログ.[作成日時] DESC
SQL;
        if ($aspitSession->logonUserType() === UserType::ASPIT) {
            //管理者ユーザは一般ユーザの履歴を参照可能
            $sql = str_replace('AND ログ.[ComType] = :logonUserType', '', $sql);
        }
        if ($fcmode !== FcMode::SVR) {
            //ユーザ単位で履歴参照範囲を絞るのはSVRだけ
            $sql = str_replace('AND ログ.[実行ﾕｰｻﾞID] = :logonUserId', '', $sql);
        }
        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindIntValue('keepDays', $keepDays);
        $stmt->bindStrValue('programId', $this->programId);
        if ($aspitSession->logonUserType() !== UserType::ASPIT) {
            $stmt->bindIntValue('logonUserType', $aspitSession->logonUserType());
        }
        $stmt->bindIntValue('workComCode', $aspitSession->workComCode());
        $stmt->bindIntValue('workBrcCode', $aspitSession->workBrcCode());
        if ($fcmode === FcMode::SVR) {
            $stmt->bindStrValue('logonUserId', $aspitSession->logonUserId());
        }
        $stmt->bindIntValue('isPreview', ($isPreview ? 1 : 0));
        //２次元配列取得用
        return $stmt->selectArrayData();
    }

    /**
     * [L_得意先特別条件_検索条件F] の取得処理。
     *
     *
     * @param string $fcmode    FCMode
     * @param int    $keepDays  表示日数
     * @param bool   $isPreview True:帳票出力処理、False:ダウンロード処理
     * @return array ３次元配列（ [ 処理ID =>[L_得意先特別条件_検索条件F]の２次元配列 ] という構造）
     * @throws AspitDatabaseException DBエラー発生時
     */
    public function selectPreviewOrDownloadCriteria(string $fcmode, int $keepDays, bool $isPreview): array
    {
        $aspitSession = $this->getAspitSession();
        //SQL構築
        $sql = <<<SQL
SELECT
 [処理ID]
,[表示順]
,[検索条件名]
,[検索条件値]
 FROM [L_得意先特別条件_検索条件F] WITH(NOLOCK)
 WHERE EXISTS
(SELECT * FROM [L_得意先特別条件ログF] AS ログ WITH(NOLOCK)
 WHERE ログ.[処理ID] = [L_得意先特別条件_検索条件F].[処理ID]
 AND ログ.[作成日時] >= CONVERT(VARCHAR, DATEADD(DAY, -1 * :keepDays, GETDATE()), 111)
 AND ログ.[ProgramId] = :programId
 AND ログ.[ComType] = :logonUserType
 AND ログ.[ComCD] = :workComCode
 AND ログ.[BrcCD] = :workBrcCode
 AND ログ.[実行ﾕｰｻﾞID] = :logonUserId
 AND ログ.[実行区分] = :isPreview
)
 ORDER BY
 [処理ID] DESC
,[表示順]
SQL;
        if ($aspitSession->logonUserType() === UserType::ASPIT) {
            //管理者ユーザは一般ユーザの履歴を参照可能
            $sql = str_replace('AND ログ.[ComType] = :logonUserType', '', $sql);
        }
        if ($fcmode !== FcMode::SVR) {
            $sql = str_replace('AND ログ.[実行ﾕｰｻﾞID] = :logonUserId', '', $sql);
        }
        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindIntValue('keepDays', $keepDays);
        $stmt->bindStrValue('programId', $this->programId);
        if ($aspitSession->logonUserType() !== UserType::ASPIT) {
            $stmt->bindIntValue('logonUserType', $aspitSession->logonUserType());
        }
        $stmt->bindIntValue('workComCode', $aspitSession->workComCode());
        $stmt->bindIntValue('workBrcCode', $aspitSession->workBrcCode());
        if ($fcmode === FcMode::SVR) {
            $stmt->bindStrValue('logonUserId', $aspitSession->logonUserId());
        }
        $stmt->bindIntValue('isPreview', ($isPreview ? 1 : 0));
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
     * [L_得意先特別条件ログF] の取得処理（ダウンロードファイルパスの取得）。
     *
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
        $aspitSession = $this->getAspitSession();
        //SQL構築
        $sql = <<<SQL
SELECT
 ログ.[ﾌｧｲﾙ名]
,ログ.[保存先ﾌｧｲﾙﾊﾟｽ]
 FROM [L_得意先特別条件ログF] AS ログ WITH(NOLOCK)
 WHERE ログ.[処理ID] = :shoriId
 AND ログ.[ProgramId] = :programId
 AND ログ.[ComType] = :logonUserType
 AND ログ.[ComCD] = :workComCode
 AND ログ.[BrcCD] = :workBrcCode
 AND ログ.[実行ﾕｰｻﾞID] = :logonUserId
 AND ログ.[実行区分] = :isPreview
SQL;
        if ($aspitSession->logonUserType() === UserType::ASPIT) {
            //管理者ユーザは一般ユーザの履歴をＤＬ可能
            $sql = str_replace('AND ログ.[ComType] = :logonUserType', '', $sql);
        }
        if ($fcmode !== FcMode::SVR) {
            $sql = str_replace('AND ログ.[実行ﾕｰｻﾞID] = :logonUserId', '', $sql);
        }
        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindIntValue('shoriId', $shoriId);
        $stmt->bindStrValue('programId', $programId);
        if ($aspitSession->logonUserType() !== UserType::ASPIT) {
            $stmt->bindIntValue('logonUserType', $aspitSession->logonUserType());
        }
        $stmt->bindIntValue('workComCode', $aspitSession->workComCode());
        $stmt->bindIntValue('workBrcCode', $aspitSession->workBrcCode());
        if ($fcmode === FcMode::SVR) {
            $stmt->bindStrValue('logonUserId', $aspitSession->logonUserId());
        }
        $stmt->bindIntValue('isPreview', 0);
        //１次元配列取得用
        $fileInfo = $stmt->selectFirstRow();
        $fileName = $fileInfo['ﾌｧｲﾙ名'];
        $filePath = $fileInfo['保存先ファイルパス'];
        return [$fileName, $filePath];
    }
    //endregion
}
