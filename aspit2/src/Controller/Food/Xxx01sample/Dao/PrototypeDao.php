<?php
/**
 * Aspit
 */
declare(strict_types=1);

namespace App\Controller\Food\Xxx01sample\Dao;

//インポート
use App\Common\Dao\Food\BaseAspitFoodDao;
use App\Common\Enum\Food\CodeMethod;
use App\Common\Exception\AspitException;
use App\Common\Item\AspitItem;
use App\Common\Item\PagingItem;

/**
 * 「プロトタイプ」画面のDAOクラス。
 *
 * @category DataAccessObject
 * @version  {History}
 */
class PrototypeDao extends BaseAspitFoodDao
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
     * [Z_プロトタイプ用]に対する検索条件を使用したワークデータ作成処理。
     *
     * @param string $createDateTime [WZ_PHPプロトタイプ用].[作成日時]
     * @param array  $criteria       検索条件
     *                               [
     *                               'protoCodeFrom'   =>'コード(FROM)',
     *                               'protoCodeTo'     =>'コード(TO)',
     *                               'protoCodeList'   =>'コード(複数)',
     *                               'protoCodeMethod' =>'コード(指定方法)',
     *                               ]
     * @return void
     * @throws AspitException DBエラー発生時
     */
    public function insertWorkBySearchCriteria(string $createDateTime, array $criteria)
    {
        // ワークテーブル内のデータ事前削除
        $this->logger->debug('ProtoReportDao->deleteWorkByKey：ワークテーブル内のデータ事前削除');
        $this->deleteWorkByKey($createDateTime);
        // 検索結果を全てワークテーブルに登録
        $this->logger->debug('ProtoReportDao->insertWorkByCriteria：検索結果を全てワークテーブルに登録');
        $this->insertWorkByCriteria($createDateTime, $criteria);
        // ワークテーブルの行番号を更新
        $this->logger->debug('ProtoReportDao->updateWorkRowNumber：ワークテーブルの行番号を更新');
        $this->updateWorkRowNumber($createDateTime);
    }

    //region ワークデータ作成用privateメソッド
    /**
     * [WZ_PHPプロトタイプ用]レコード削除処理。
     *
     * @param string $createDateTime [WZ_PHPプロトタイプ用].[作成日時]
     * @return int
     * @throws AspitException DBエラー発生時
     */
    private function deleteWorkByKey(string $createDateTime): int
    {
        //SQL構築
        $sql = <<<SQL
DELETE FROM [dbo].[WZ_PHPプロトタイプ用]
 WHERE [dbo].[WZ_PHPプロトタイプ用].[作成日時] = :createDateTime
 AND [dbo].[WZ_PHPプロトタイプ用].[AspitID] = :aspitID
SQL;
        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindStrValue('createDateTime', $createDateTime);
        $stmt->bindStrValue('aspitID', $this->getAspitID());
        //DELETE実行
        $rowCount = $stmt->executeSql();
        $stmt = NULL;
        return $rowCount;
    }

    /**
     * [Z_プロトタイプ用]に対する検索条件を使用した[WZ_PHPプロトタイプ用]レコード登録処理
     *
     * @param string $createDateTime [WZ_PHPプロトタイプ用].[作成日時]
     * @param array  $criteria       検索条件
     *                               [
     *                               'protoCodeFrom'   =>'コード(FROM)',
     *                               'protoCodeTo'     =>'コード(TO)',
     *                               'protoCodeList'   =>'コード(複数)',
     *                               'protoCodeMethod' =>'コード(指定方法)',
     *                               ]
     * @return int
     * @throws AspitException DBエラー発生時
     */
    private function insertWorkByCriteria(string $createDateTime, array $criteria): int
    {
        $protoCodeList = [];
        if ($criteria['protoCodeMethod'] === CodeMethod::MULTIPLE) {
            if ($this->notEmpty($criteria['protoCodeList'])) {
                $protoCodeList = explode("\n", str_replace("\r\n", "\n", $criteria['protoCodeList']));
            }
        }

        //SQL構築
        $sql = <<<SQL
INSERT INTO [WZ_PHPプロトタイプ用] 
([作成日時]
,[AspitID]
,[プロトタイプCD]
,[プロトタイプ名称]
,[プロトタイプ区分]
,[プロトタイプ数量]
,[プロトタイプ倍率]
,[プロトタイプファイル名]
,[ﾕｰｻﾞID]
,[更新日付]
) 
SELECT
 :createDateTime AS [作成日時]
,:aspitID AS [AspitID]
,[プロトタイプCD]
,[プロトタイプ名称]
,[プロトタイプ区分]
,[プロトタイプ数量]
,[プロトタイプ倍率]
,[プロトタイプファイル名]
,[ﾕｰｻﾞID]
,[更新日付]
 FROM [Z_プロトタイプ用] WITH(NOLOCK)
 WHERE 1 = 1
SQL;
        switch ($criteria['protoCodeMethod']) {
            case CodeMethod::VALUE:
                if ($this->notEmpty($criteria['protoCodeFrom'])) {
                    $sql .= ' AND [プロトタイプCD] = :protoCodeFrom';
                }
                break;
            case CodeMethod::MULTIPLE:
                if ($protoCodeList) {
                    $parameterList = [];
                    for ($idx = 0; $idx < count($protoCodeList); $idx++) {
                        $parameterList[] = ':protoCode_' . str_pad((string)$idx, 3, '0', STR_PAD_LEFT);
                    }
                    $sql .= ' AND [プロトタイプCD] IN (' . implode(',', $parameterList) . ')';
                }
                break;
            case CodeMethod::FORWARD_MATCH:
                if ($this->notEmpty($criteria['protoCodeFrom'])) {
                    $sql .= ' AND [プロトタイプCD] LIKE :protoCodeLike';
                }
                break;
            case CodeMethod::RANGE:
                if ($this->notEmpty($criteria['protoCodeFrom'])) {
                    $sql .= ' AND [プロトタイプCD] >= :protoCodeFrom';
                }
                if ($this->notEmpty($criteria['protoCodeTo'])) {
                    $sql .= ' AND [プロトタイプCD] <= :protoCodeTo';
                }
                break;
        }
        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindStrValue('createDateTime', $createDateTime);
        $stmt->bindStrValue('aspitID', $this->getAspitID());
        switch ($criteria['protoCodeMethod']) {
            case CodeMethod::VALUE:
                if ($this->notEmpty($criteria['protoCodeFrom'])) {
                    $stmt->bindIntValue('protoCodeFrom', $criteria['protoCodeFrom']);
                }
                break;
            case CodeMethod::MULTIPLE:
                if ($protoCodeList) {
                    for ($idx = 0; $idx < count($protoCodeList); $idx++) {
                        $parameter = ':protoCode_' . str_pad((string)$idx, 3, '0', STR_PAD_LEFT);
                        $stmt->bindIntValue($parameter, $protoCodeList[$idx]);
                    }
                }
                break;
            case CodeMethod::FORWARD_MATCH:
                if ($this->notEmpty($criteria['protoCodeFrom'])) {
                    $protoCodeLike = $this->formatToForwardMatch($criteria['protoCodeFrom']);
                    $stmt->bindStrValue('protoCodeLike', $protoCodeLike);
                }
                break;
            case CodeMethod::RANGE:
                if ($this->notEmpty($criteria['protoCodeFrom'])) {
                    $stmt->bindIntValue('protoCodeFrom', $criteria['protoCodeFrom']);
                }
                if ($this->notEmpty($criteria['protoCodeTo'])) {
                    $stmt->bindIntValue('protoCodeTo', $criteria['protoCodeTo']);
                }
                break;
        }
        //INSERT実行
        $rowCount = $stmt->executeSql();
        $stmt = NULL;
        return $rowCount;
    }

    /**
     * [WZ_PHPプロトタイプ用]行番号の更新処理。
     *
     * @param string $createDateTime [WZ_PHPプロトタイプ用].[作成日時]
     * @return int
     * @throws AspitException DBエラー発生時
     */
    private function updateWorkRowNumber(string $createDateTime): int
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
,ROW_NUMBER() OVER 
(ORDER BY
 [WZ_PHPプロトタイプ用].[プロトタイプCD]
) AS 行番号
 FROM [WZ_PHPプロトタイプ用]
 WHERE [WZ_PHPプロトタイプ用].[作成日時] = :createDateTime
 AND [WZ_PHPプロトタイプ用].[AspitID] = :aspitID
) AS TMP
 WHERE TMP.[作成日時] = [WZ_PHPプロトタイプ用].[作成日時]
 AND TMP.[AspitID] = [WZ_PHPプロトタイプ用].[AspitID]
 AND TMP.[プロトタイプCD] = [WZ_PHPプロトタイプ用].[プロトタイプCD]
SQL;
        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindStrValue('createDateTime', $createDateTime);
        $stmt->bindStrValue('aspitID', $this->getAspitID());
        //UPDATE実行
        $rowCount = $stmt->executeSql();
        $stmt = NULL;
        return $rowCount;
    }
    //endregion

    /**
     * 明細データによる[WZ_PHPプロトタイプ用]更新処理。
     *
     * @param string $createDateTime [WZ_PHPプロトタイプ用].[作成日時]
     * @param array  $data           明細データ
     * @param int    $key            処理対象行識別用
     * @return int
     * @throws AspitException DBエラー発生時
     */
    public function updateWorkByMeisaiData(string $createDateTime, array $data, int $key = -1): int
    {
        if ($key === -1) {
            $maxKey = (int)$data['key'];
            $result = 0;
            for ($key = 0; $key <= $maxKey; $key++) {
                $result += $this->updateWorkByMeisaiData($createDateTime, $data, $key);
            }
            return $result;
        }
        //デフォルト値をマージ
        $data += [
            'deleteFlag_' . $key => 0,
            'protoCode_' . $key => 0,
            'protoName_' . $key => '',
            'protoKubun_' . $key => 0,
            'protoAmount_' . $key => 0,
            'protoRate_' . $key => 0,
            'protoFileName_' . $key => '',
        ];
        //入力値の取得
        $deleteFlag = $data['deleteFlag_' . $key];
        $protoCode = $data['protoCode_' . $key];
        $protoName = $data['protoName_' . $key];
        $protoKubun = $data['protoKubun_' . $key];
        $protoAmount = $data['protoAmount_' . $key];
        $protoRate = $data['protoRate_' . $key];
        $protoFileName = $data['protoFileName_' . $key];

        //SQL構築
        $sql = <<<SQL
UPDATE [WZ_PHPプロトタイプ用] SET
 [プロトタイプ名称] = :protoName
,[プロトタイプ区分] = :protoKubun
,[プロトタイプ数量] = :protoAmount
,[プロトタイプ倍率] = :protoRate
,[プロトタイプファイル名] = :protoFileName
,[削除フラグ] = :deleteFlag
 WHERE [作成日時] = :createDateTime
 AND [AspitID] = :aspitID
 AND [プロトタイプCD] = :protoCode
SQL;
        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindStrValue('createDateTime', $createDateTime);
        $stmt->bindStrValue('aspitID', $this->getAspitID());
        $stmt->bindIntValue('deleteFlag', $deleteFlag);
        $stmt->bindIntValue('protoCode', $protoCode);
        $stmt->bindStrValue('protoName', $protoName);
        $stmt->bindIntValue('protoKubun', $protoKubun);
        $stmt->bindIntValue('protoAmount', $protoAmount);
        $stmt->bindDecValue('protoRate', $protoRate);
        $stmt->bindStrValue('protoFileName', $protoFileName);
        //UPDATE実行
        $rowCount = $stmt->executeSql();
        $stmt = NULL;
        return $rowCount;
    }

    /**
     * [WZ_PHPプロトタイプ用]レコード取得処理（ページネーションあり）。
     *
     * @param string     $createDateTime [WZ_PHPプロトタイプ用].[作成日時]
     * @param PagingItem $pagingData     ページネーション用
     * @return PagingItem
     * @throws AspitException DBエラー発生時および、他ユーザ更新時
     */
    public function selectWorkPagingItem(string $createDateTime, PagingItem $pagingData): PagingItem
    {
        //SQL構築(件数取得)
        $sql = <<<SQL
SELECT
 COUNT(*) AS 件数
 FROM [WZ_PHPプロトタイプ用] WITH(NOLOCK)
 WHERE [作成日時] = :createDateTime
 AND [AspitID] = :aspitID
 AND [行番号] > 0
SQL;
        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindStrValue('createDateTime', $createDateTime);
        $stmt->bindStrValue('aspitID', $this->getAspitID());
        //集約結果取得
        $pagingData->total = $stmt->selectCaluculateFirst();
        $stmt = NULL;

        if ($pagingData->total === 0) {
            return $pagingData;
        }

        //SQL構築(表示用リスト取得)
        $sql = <<<SQL
SELECT
 [プロトタイプCD]
,[プロトタイプ名称]
,[プロトタイプ区分]
,[プロトタイプ数量]
,[プロトタイプ倍率]
,[プロトタイプファイル名]
,[ﾕｰｻﾞID]
,[更新日付]
,[行番号]
,[削除フラグ]
 FROM [WZ_PHPプロトタイプ用] WITH(NOLOCK)
 WHERE [作成日時] = :createDateTime
 AND [AspitID] = :aspitID
 AND [行番号] BETWEEN :rowNumberFrom AND :rowNumberTo
 ORDER BY [行番号]
SQL;
        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindStrValue('createDateTime', $createDateTime);
        $stmt->bindStrValue('aspitID', $this->getAspitID());
        $stmt->bindIntValue('rowNumberFrom', $pagingData->rowNumberFrom());
        $stmt->bindIntValue('rowNumberTo', $pagingData->rowNumberTo());
        //複数項目取得
        $pagingData->data = $stmt->selectArrayData();
        $stmt = NULL;

        return $pagingData;
    }

    /**
     * [WZ_PHPプロトタイプ用]を元にしたレコード更新処理。
     *
     * @param string $createDateTime [WZ_PHPプロトタイプ用].[作成日時]
     * @param string $userId         [Z_プロトタイプ用].[ﾕｰｻﾞID]
     * @param string $updateDateTime [Z_プロトタイプ用].[更新日付]
     * @return int
     * @throws AspitException DBエラー発生時および、他ユーザ更新時
     */
    public function updateTranByWork(string $createDateTime, string $userId, string $updateDateTime): int
    {
        //他ユーザ更新チェック
        $this->logger->debug('ProtoReportDao->updateByWork：他ユーザ更新チェック');
        //SQL構築
        $sql = <<<SQL
SELECT
 COUNT(*) AS 件数
 FROM [Z_プロトタイプ用] WITH(NOLOCK)
 WHERE [更新日付] > :updateDateTime
 AND EXISTS 
(SELECT * FROM [WZ_PHPプロトタイプ用] WITH(NOLOCK)
 WHERE [WZ_PHPプロトタイプ用].[作成日時] = :createDateTime
 AND [WZ_PHPプロトタイプ用].[AspitID] = :aspitID
 AND [WZ_PHPプロトタイプ用].[プロトタイプCD] = [Z_プロトタイプ用].[プロトタイプCD]
)
SQL;
        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindStrValue('createDateTime', $createDateTime);
        $stmt->bindStrValue('aspitID', $this->getAspitID());
        $stmt->bindStrValue('updateDateTime', $createDateTime);
        //集約結果取得
        $rowCount = $stmt->selectCaluculateFirst();
        $stmt = NULL;
        if ($rowCount > 0) {
            throw new AspitException($this->getMessage(CODE_UPDATED), CODE_UPDATED);
        }
        //レコード削除処理
        $this->logger->debug('ProtoReportDao->updateByWork：レコード削除処理');
        //SQL構築
        $sql = <<<SQL
DELETE FROM [dbo].[Z_プロトタイプ用]
 WHERE EXISTS 
(SELECT * FROM [WZ_PHPプロトタイプ用] WITH(NOLOCK)
 WHERE [WZ_PHPプロトタイプ用].[作成日時] = :createDateTime
 AND [WZ_PHPプロトタイプ用].[AspitID] = :aspitID
 AND [WZ_PHPプロトタイプ用].[プロトタイプCD] = [dbo].[Z_プロトタイプ用].[プロトタイプCD]
 AND [WZ_PHPプロトタイプ用].[削除フラグ] = 1
)
SQL;
        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindStrValue('createDateTime', $createDateTime);
        $stmt->bindStrValue('aspitID', $this->getAspitID());
        //DELETE実行
        $rowCount = $stmt->executeSql();
        $stmt = NULL;
        //レコード更新処理
        $this->logger->debug('ProtoReportDao->updateByWork：レコード更新処理');
        //SQL構築
        $sql = <<<SQL
UPDATE [Z_プロトタイプ用] SET
 [プロトタイプ名称] = [WZ_PHPプロトタイプ用].[プロトタイプ名称]
,[プロトタイプ区分] = [WZ_PHPプロトタイプ用].[プロトタイプ区分]
,[プロトタイプ数量] = [WZ_PHPプロトタイプ用].[プロトタイプ数量]
,[プロトタイプ倍率] = [WZ_PHPプロトタイプ用].[プロトタイプ倍率]
,[プロトタイプファイル名] = [WZ_PHPプロトタイプ用].[プロトタイプファイル名]
,[ﾕｰｻﾞID] = :userId
,[更新日付] = :updateDateTime
 FROM [WZ_PHPプロトタイプ用]
 WHERE [WZ_PHPプロトタイプ用].[作成日時] = :createDateTime
 AND [WZ_PHPプロトタイプ用].[AspitID] = :aspitID
 AND [WZ_PHPプロトタイプ用].[プロトタイプCD] = [Z_プロトタイプ用].[プロトタイプCD]
 AND [WZ_PHPプロトタイプ用].[削除フラグ] = 0
SQL;
        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindStrValue('userId', $userId);
        $stmt->bindStrValue('updateDateTime', $updateDateTime);
        $stmt->bindStrValue('createDateTime', $createDateTime);
        $stmt->bindStrValue('aspitID', $this->getAspitID());
        //UPDATE実行
        $rowCount += $stmt->executeSql();
        $stmt = NULL;
        return $rowCount;
    }
}
