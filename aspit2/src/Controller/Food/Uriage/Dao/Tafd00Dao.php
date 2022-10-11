<?php
/**
 * Aspit
 */
declare(strict_types=1);

namespace App\Controller\Food\Uriage\Dao;

//インポート
use App\Common\Dao\Food\BaseAspitFoodDao;
use App\Common\Dao\Food\LPreviewLogDao;
use App\Common\Dao\Food\WBatchCriteriaDao;
use App\Common\Exception\AspitDatabaseException;
use App\Common\Exception\AspitDatabaseUnexpectedException;
use App\Common\Exception\AspitException;
use App\Common\Exception\AspitNoRecordException;
use App\Common\Item\AspitItem;
use App\Common\Item\PagingItem;
use App\Controller\Food\Api\Dao\ConfigurePdfDao;
use App\Controller\Food\Api\Dao\SelectboxTenpoDao;

/**
 * 「販売チャネル別利益管理」画面のDAOクラス。
 *
 * @category DataAccessObject
 * @version  Rev 22.8.26  No.293 販売チャネル別利益管理機能の作成について（s-1135） 新規作成 by 白水
 */
class Tafd00Dao extends BaseAspitFoodDao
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
     * [M_損益基本]の存在チェック処理。
     *
     * @param string $kigyoCode 企業CD
     * @return bool
     * @throws AspitDatabaseException DBエラー発生時。
     */
    public function selectExistIncomeBase(string $kigyoCode): bool
    {
        //SQL構築
        $sql =
            <<<SQL
SELECT * FROM [M_損益基本] WITH (NOLOCK) WHERE [企業CD] = :kigyoCode
SQL;
        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindStrValue('kigyoCode', $kigyoCode);
        //存在チェック
        return $stmt->selectExistData();
    }

    /**
     * [M_販売チャネル]の存在チェック処理。
     *
     * @param string $kigyoCode 企業CD
     * @return bool
     * @throws AspitDatabaseException DBエラー発生時。
     */
    public function selectExistSalesChannel(string $kigyoCode): bool
    {
        //SQL構築
        $sql =
            <<<SQL
SELECT * FROM [M_販売チャネル] WITH (NOLOCK) WHERE [企業CD] = :kigyoCode
SQL;
        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindStrValue('kigyoCode', $kigyoCode);
        //存在チェック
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
    public function selectExistTenpoList(array $criteria)
    {
        $dao = new SelectboxTenpoDao($this->info);
        return $dao->selectExistList($criteria);
    }


    //region Exe起動関連のメソッド群

    /**
     * 抽出条件ワークテーブルの登録処理。
     *
     * @param string $createDateTime   抽出条件ワークテーブルの[作成日時]
     * @param array  $requestData      画面からのリクエストデータ
     * @param array  $configurePdfData 帳票出力形式の設定値
     * @throws AspitDatabaseException DBエラー発生時
     */
    public function insertWBatchCriteria(string $createDateTime, array $requestData, array $configurePdfData = [])
    {
        $aspitSession = $this->getAspitSession();
        $dao = new WBatchCriteriaDao($this->info);

        //[W_バッチ連携抽出条件]への登録
        $optionCriteria = [
            'logonUserId'       => $aspitSession->logonUserId(),
            'workUserKubun'     => $aspitSession->workUserType(),
            'workKigyoCode'     => $aspitSession->workComCode(),
            'workTenpoCode'     => $aspitSession->workBrcCode(),
            'targetDateText'    => $requestData['targetDateText'],
            'outputTarget'      => $requestData['reportType'],
            'useHiwari'         => $requestData['hiwariType'],
            'selectedKigyoCode' => '0',
            'selectedTenpoCode' => '0',
            'formatPage'        => $configurePdfData['formatPage'] !== NULL ? $configurePdfData['formatPage'] : '0',
            'formatDate'        => $configurePdfData['formatDate'] !== NULL ? $configurePdfData['formatDate'] : '0',
            'formatTime'        => $configurePdfData['formatTime'] !== NULL ? $configurePdfData['formatTime'] : '0',
        ];

        $dao->insertCriteria($createDateTime, $requestData['targetDateFrom'], $requestData['targetDateTo'], $optionCriteria);
        //[W_バッチ連携抽出条件_選択店舗]への登録
        $tenpoPkeyList = [];
        if (!$requestData['isTenpo']) {
            foreach ($requestData['tenpo'] as $code) {
                if ($code !== '0') {
                    $kigyoCode = str_pad($aspitSession->workComCode(), 8, '0', STR_PAD_LEFT);
                    $tenpoCode = str_pad($code, 4, '0', STR_PAD_LEFT);
                    $tenpoPkeyList[] = $kigyoCode . $tenpoCode;
                } else {
                    $tenpoPkeyList[] = '0';
                }
            }
        }
        $dao->insertCriteria_Tenpo($createDateTime, $requestData['fcmode'], $requestData['tenpoKubun'], $requestData['baseDate'], $tenpoPkeyList, $aspitSession->workComCode());
    }

    /**
     * 抽出条件ワークテーブルのオプション条件更新処理。
     *
     * @param string $workCreateDateTime 抽出条件ワークテーブルの[作成日時]
     * @param string $selectedKigyoCode  企業CD
     * @param string $selectedTenpoCode  画面からの店舗CD
     * @param array  $configurePdfData   帳票出力形式の設定値
     * @throws AspitException DBエラー発生時
     */
    public function updateWBatchCriteria(string $workCreateDateTime, string $selectedKigyoCode, string $selectedTenpoCode, array $configurePdfData): int
    {

        //W_バッチ連携抽出条件からオプション条件を取得する
        //SQL構築
        $sql = <<<SQL
SELECT
 [オプション条件]
 FROM [W_バッチ連携抽出条件]
 WHERE [作成日時] = :workCreateDateTime
SQL;
        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindStrValue('workCreateDateTime', $workCreateDateTime);
        //単一項目取得
        $optionCriteria = (array)json_decode($stmt->selectFirstData());

        //オプション条件を上書きする
        $optionCriteria['selectedKigyoCode'] = $selectedKigyoCode;
        $optionCriteria['selectedTenpoCode'] = $selectedTenpoCode;
        $optionCriteria['formatPage'] = $configurePdfData['formatPage'];
        $optionCriteria['formatDate'] = $configurePdfData['formatDate'];
        $optionCriteria['formatTime'] = $configurePdfData['formatTime'];

        //W_バッチ連携抽出条件のオプション条件を更新する
        //SQL構築
        $sql =
            <<<SQL
       UPDATE [W_バッチ連携抽出条件] SET
    [オプション条件] = :optionCriteria
 WHERE [作成日時] = :workCreateDateTime
SQL;
        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindStrValue('optionCriteria', json_encode($optionCriteria));
        $stmt->bindStrValue('workCreateDateTime', $workCreateDateTime);
        //UPDATE実行
        return $stmt->executeSql();
    }

    //endregion

    //region kickExePreviewメソッドでの利用を想定したサンプルメソッド
    /**
     * [L_プレビューログF]・[L_プレビュー検索条件F] への登録処理。
     *
     * @param string $createDateTime [WZ_PHPプロトタイプ用].[作成日時]
     * @param array  $requestData    画面からのリクエストデータ
     * @param string $programId      プログラムID
     * @return string [L_プレビューログF].[処理ID]
     * @throws AspitDatabaseException DBエラー発生時
     */
    public function insertPreviewLogTables(string $createDateTime, array $requestData, string $programId): string
    {
        $criteriaList = [];

        //対象期間
        $criteriaList[] = ['name' => '対象期間', 'value' => $requestData['targetDateText']];

        if (!$requestData['isTenpo']) {
            //選択店舗
            $dataCount = count($requestData['tenpo']);

            if ($dataCount === 1) {
                $tenpoOutputText = $requestData['tenpoFirstSelected'];
            } else {
                $tenpoOutputText = $requestData['tenpoFirstSelected'] . ' 他' . ($dataCount - 1) . '店舗';
            }

            $criteriaList[] = ['name' => '選択店舗', 'value' => $tenpoOutputText];
        }
        //出力対象
        $reportTypeList = ['1' => '店舗明細', '2' => '総合計', '3' => '店舗明細＋総合計'];
        $criteriaList[] = [
            'name'  => '出力対象',
            'value' => $reportTypeList[$requestData['reportType']]
        ];

        //固定費日割
        $hiwariTypeList = ['0' => 'しない', '1' => 'する'];
        $criteriaList[] = [
            'name'  => '固定費日割',
            'value' => $hiwariTypeList[$requestData['hiwariType']]
        ];

        $dao = new LPreviewLogDao($this->info);
        $shoriId = $dao->insertPreviewLog($createDateTime, $programId, '');
        $dao->insertPreviewCriteria($shoriId, $createDateTime, $criteriaList);
        return $shoriId;
    }

    /**
     * [L_プレビューログF]と[L_プレビュー検索条件F] の削除処理。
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
     * @return array [出力形式(ページ番号), 出力形式(出力日付), 出力形式(出力時間)]
     * @throws AspitDatabaseException
     */
    public function selectConfigurePdfData(): array
    {
        $dao = new ConfigurePdfDao($this->info);
        $aspitSession = $this->getAspitSession();
        return $dao->selectData($aspitSession->workComCode(), $aspitSession->logonUserId(), $this->programId);
    }
    //endregion

    //region waitPreviewメソッドでの利用を想定したサンプルメソッド
    /**
     * [L_プレビューログF].[処理ｽﾃｰﾀｽ] の取得処理。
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

    //region loadHistoryLayerメソッドでの利用を想定したサンプルメソッド

    /**
     * [L_プレビューログF] の取得処理。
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

    //endregion

    //region ワークテーブルの操作関連のメソッド群
    /**
     * ページセレクトのリスト取得処理。
     **
     * @param array      $requestData  画面からのリクエストデータ
     * @param bool       $isSmartphone スマートフォンの場合true
     * @param PagingItem $pagingData   ページネーション用
     * @return PagingItem 検索結果
     * @throws AspitDatabaseException DBエラー発生時
     */
    public function selectPageList(array $requestData, bool $isSmartphone, PagingItem $pagingData): PagingItem
    {
        //SQL構築
        //店舗セレクト
        $sql = <<<SQL
SELECT
 COUNT(distinct [店舗CD]) AS 件数
 FROM [SVA_販売チャネル別損益管理]
 WHERE [作成日時] = :createDateTime
 AND [AspitID] = :aspitId
SQL;
        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindStrValue('createDateTime', $requestData['createDateTime']);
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

        if (!$isSmartphone) {
            $sql = <<<SQL
SELECT DISTINCT
 [店舗CD] AS CODE
,[店舗名称] AS NAME
 FROM [SVA_販売チャネル別損益管理]
 WHERE [作成日時] = :createDateTime
 AND [AspitID] = :aspitId
 GROUP BY
 [企業CD]
,[店舗CD]
,[店舗名称]
 ORDER BY
 [店舗CD]
SQL;
        } else {
            $sql = <<<SQL
SELECT
 店舗CD
,店舗名称
 FROM(
  SELECT DISTINCT
   [店舗CD] AS 店舗CD
  ,[店舗名称] AS 店舗名称
  ,ROW_NUMBER() OVER
    ( ORDER BY
       [企業CD]
      ,[店舗CD]
    )  AS 行番号
  FROM [SVA_販売チャネル別損益管理]
  WHERE [作成日時] = :createDateTime
  AND [AspitID] = :aspitId
  GROUP BY
  [企業CD]
 ,[店舗CD]
 ,[店舗名称]
 ) AS TMP
 WHERE TMP.[行番号] BETWEEN :rowNumberFrom AND :rowNumberTo
 ORDER BY TMP.[行番号]

SQL;

        }
        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindStrValue('createDateTime', $requestData['createDateTime']);
        $stmt->bindStrValue('aspitId', $this->getAspitID());
        if ($isSmartphone) {
            $stmt->bindIntValue('rowNumberFrom', $pagingData->rowNumberFrom());
            $stmt->bindIntValue('rowNumberTo', $pagingData->rowNumberTo());
            //複数項目取得
            $data = $stmt->selectArrayData();
        } else {
            //key-value取得
            $data = $stmt->selectKeyValueData();
        }
        $pagingData->data = $data;

        return $pagingData;

    }

    /**
     * 明細の詳細情報リストを取得する。
     *
     * @param array      $requestData  画面からのリクエストデータ
     * @param string     $pageCode     ページセレクトの選択値（企業CD or 企業CD+店舗CD）
     * @param bool       $isSmartphone スマートフォンの場合true
     * @param PagingItem $pagingData   ページネーション用
     * @return array 詳細情報リスト
     * @throws AspitDatabaseException DBエラー発生時
     */
    public function selectDetailList(array $requestData, string $pageCode, bool $isSmartphone, PagingItem $pagingData): array
    {

        if (!$isSmartphone) {
            //SQL構築(表示用リスト取得)
            $sql = <<<SQL
SELECT
 *
 FROM [SVA_販売チャネル別損益管理] WITH(NOLOCK)
 WHERE [作成日時] = :createDateTime
 AND [AspitID] = :aspitId
 AND [企業CD] = :kigyoCode
 AND [店舗CD] = :tenpoCode
 ORDER BY
 [企業CD]
,[店舗CD]
,[販売チャネルCD]
SQL;
        } else {
            $sql = <<<SQL
SELECT
 *
 FROM(
  SELECT
   *
  ,DENSE_RANK() OVER
  ( ORDER BY
     [企業CD]
    ,[店舗CD]
  )  AS 行番号
  FROM [SVA_販売チャネル別損益管理] WITH(NOLOCK)
  WHERE [作成日時] = :createDateTime
  AND [AspitID] = :aspitId
  AND [企業CD] = :kigyoCode
) AS TMP
 WHERE TMP.[行番号] BETWEEN :rowNumberFrom AND :rowNumberTo
 ORDER BY TMP.[行番号]
SQL;
        }

        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindStrValue('createDateTime', $requestData['createDateTime']);
        $stmt->bindStrValue('aspitId', $this->getAspitID());
        $stmt->bindIntValue('kigyoCode', $requestData['kigyoCode']);
        if (!$isSmartphone) {
            $stmt->bindIntValue('tenpoCode', $pageCode);
        } else {
            $stmt->bindIntValue('rowNumberFrom', $pagingData->rowNumberFrom());
            $stmt->bindIntValue('rowNumberTo', $pagingData->rowNumberTo());
        }
        //複数項目取得
        return $stmt->selectArrayData();
    }

    //endregion

}
