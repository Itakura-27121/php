<?php
/**
 * Aspit
 */
declare(strict_types=1);

namespace App\Controller\Food\Urikake\Dao;

//インポート
use App\Common\Dao\Food\BaseAspitFoodDao;
use App\Common\Dao\Food\LDownloadLogDao;
use App\Common\Dao\Food\LPreviewLogDao;
use App\Common\Dao\ParameterInfoList;
use App\Common\Enum\Food\CodeMethod;
use App\Common\Enum\Food\EnableFilter;
use App\Common\Enum\Food\LStatusCode;
use App\Common\Enum\UserType;
use App\Common\Exception\AspitDatabaseException;
use App\Common\Exception\AspitDatabaseUnexpectedException;
use App\Common\Exception\AspitException;
use App\Common\Exception\AspitNoRecordException;
use App\Common\Item\AspitItem;
use App\Common\Item\PagingItem;
use App\Controller\Food\Api\Dao\ConfigurePdfDao;
use App\Controller\Food\Api\Dao\SelectboxTenpoDao;
use DateTimeImmutable;


/**
 * 「売掛照合」画面のDAOクラス。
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
 * @version  Rev 24.10.10 V2A9-1056 売掛照合と買掛照合のPHP化対応（s-1333） 新規作成 by 森口・高柳
 */
class Tuf010Dao extends BaseAspitFoodDao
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
     * 店舗リストの存在チェック処理。
     *
     * TODO: 使用しない場合サンプルメソッドは削除すること
     *
     * @param array $criteria 検索条件
     * @return bool
     * @throws AspitException DBエラー発生時
     */
    public function selectExistTenpoList(array $criteria): bool
    {
        //TODO: このサンプルのようにＤＡＯから他のＤＡＯのメソッドを呼んでもよい。
        $dao = new SelectboxTenpoDao($this->info);
        return $dao->selectExistList($criteria);
    }

    /**
     * 設定リストの取得処理。
     *
     * TODO: 使用しない場合サンプルメソッドは削除すること
     *
     * @return array 設定リスト
     * @throws AspitDatabaseException DBエラー発生時
     */
    public function selectSettingList(): array
    {
        //TODO: 以下はログオン毎に1レコードになる値を取得するSQLのサンプルです
        if ($this->getAspitSession()->workUserType() === UserType::SHIIRE) {
            //SQL構築
            $sql = <<<SQL
SELECT
 [Z_プロトタイプ設定].[名称検索可否]
,[Z_プロトタイプ設定].[数量最小値]
,[Z_プロトタイプ設定].[数量最大値]
,[M_仕入先].[FDB使用区分]
  FROM [Z_プロトタイプ設定] WITH(NOLOCK)
 CROSS JOIN [M_仕入先] WITH(NOLOCK)
 WHERE [Z_プロトタイプ設定].[ID] = 1
   AND [M_仕入先].[仕入先CD] = :kigyoCode
SQL;
        } else {
            //SQL構築
            $sql = <<<SQL
SELECT
 [Z_プロトタイプ設定].[名称検索可否]
,[Z_プロトタイプ設定].[数量最小値]
,[Z_プロトタイプ設定].[数量最大値]
,[M_企業].[決算日]
,[M_企業].[月度ﾌﾗｸﾞ]
,[M_企業修正].[終了店舗表示期間]
,CASE WHEN EXISTS (SELECT * FROM [M_中分類] WITH(NOLOCK) WHERE [M_中分類].[企業CD] = [M_企業].[企業CD])
 THEN 1
 ELSE 0
 END AS 中分類有無
  FROM [Z_プロトタイプ設定] WITH(NOLOCK)
 CROSS JOIN [M_企業] WITH(NOLOCK)
 INNER JOIN [M_企業修正] WITH(NOLOCK)
    ON [M_企業修正].[企業CD] = [M_企業].[企業CD]
 WHERE [Z_プロトタイプ設定].[ID] = 1
   AND [M_企業].[企業CD] = :kigyoCode
SQL;
        }
        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindIntValue('kigyoCode', $this->getAspitSession()->workComCode());

        try {
            //１行の全項目取得
            return $stmt->selectFirstRow();
        } catch (AspitNoRecordException $e) {
            //TODO: あり得ないパターンのAspitNoRecordExceptionはAspitDatabaseUnexpectedExceptionを投げるようにするとよい
            throw new AspitDatabaseUnexpectedException();
        }
    }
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
     * @param string $createDateTime [WZ_PHPプロトタイプ用].[作成日時]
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
        //行番号の更新
        $this->updateWorkRowNumber($createDateTime);
        return $rowCount;
    }

    /**
     * ワークテーブル事前削除
     *
     * TODO: 使用しない場合サンプルメソッドは削除すること
     *
     * @param string $createDateTime [WZ_PHPプロトタイプ用].[作成日時]
     * @throws AspitDatabaseException DBエラー発生時
     */
    private function deleteWorkTable(string $createDateTime)
    {
        //SQL構築
        $sql = <<<SQL
DELETE FROM [WZ_PHPプロトタイプ用]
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
     * @param string $createDateTime [WZ_PHPプロトタイプ用].[作成日時]
     * @param array  $criteria       検索条件（画面からのリクエストデータ）
     * @return int INSERT件数
     * @throws AspitDatabaseException DBエラー発生時
     */
    private function insertWorkByCriteria(string $createDateTime, array $criteria): int
    {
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
,:aspitId AS [AspitID]
,[プロトタイプCD]
,[プロトタイプ名称]
,[プロトタイプ区分]
,[プロトタイプ数量]
,[プロトタイプ倍率]
,[プロトタイプファイル名]
,[ﾕｰｻﾞID]
,[更新日付]
 FROM [Z_プロトタイプ用] WITH(NOLOCK)
 WHERE [プロトタイプCD] > 0
SQL;
        //TODO: ParameterInfoListの利用は条件分岐パラメータが多い場合に推奨
        $parameterInfoList = new ParameterInfoList();
        $parameterInfoList->addStrValue('createDateTime', $createDateTime);
        $parameterInfoList->addStrValue('aspitId', $this->getAspitID());

        //---------------------------------------------------------
        // ここまでがINSERT～SELECT～FROM～JOIN～WHERE句固定条件の部分
        // 残りの条件は後述
        //---------------------------------------------------------

        //--------------------
        // コード
        //--------------------
        $protoCodeList = [];
        switch ($criteria['protoCodeMethod']) {
            case CodeMethod::VALUE:
                if ($this->notEmpty($criteria['protoCodeFrom'])) {
                    $sql .= ' AND [Z_プロトタイプ用].[プロトタイプCD] = :protoCodeFrom';
                    $parameterInfoList->addIntValue('protoCodeFrom', $criteria['protoCodeFrom']);
                }
                break;
            case CodeMethod::MULTIPLE:
                if ($this->notEmpty($criteria['protoCodeList'])) {
                    $protoCodeList = explode("\n", str_replace("\r\n", "\n", $criteria['protoCodeList']));
                }
                if ($protoCodeList) {
                    $parameterList = [];
                    for ($idx = 0; $idx < count($protoCodeList); $idx++) {
                        $parameter = 'protoCode_' . str_pad((string)$idx, 3, '0', STR_PAD_LEFT);
                        $parameterList[] = ':' . $parameter;
                        $parameterInfoList->addIntValue($parameter, $protoCodeList[$idx]);
                    }
                    $sql .= ' AND [Z_プロトタイプ用].[プロトタイプCD] IN (' . implode(',', $parameterList) . ')';
                }
                break;
            case CodeMethod::FORWARD_MATCH:
                if ($this->notEmpty($criteria['protoCodeFrom'])) {
                    $sql .= ' AND [Z_プロトタイプ用].[プロトタイプCD] LIKE :protoCodeLike';
                    //TODO: 前方一致検索では formatToForwardMatch() を使うこと
                    $protoCodeLike = $this->formatToForwardMatch($criteria['protoCodeFrom']);
                    $parameterInfoList->addStrValue('protoCodeLike', $protoCodeLike);
                }
                break;
            case CodeMethod::RANGE:
                if ($this->notEmpty($criteria['protoCodeFrom'])) {
                    $sql .= ' AND [Z_プロトタイプ用].[プロトタイプCD] >= :protoCodeFrom';
                    $parameterInfoList->addIntValue('protoCodeFrom', $criteria['protoCodeFrom']);
                }
                if ($this->notEmpty($criteria['protoCodeTo'])) {
                    $sql .= ' AND [Z_プロトタイプ用].[プロトタイプCD] <= :protoCodeTo';
                    $parameterInfoList->addIntValue('protoCodeTo', $criteria['protoCodeTo']);
                }
                break;
        }

        //--------------------
        // 名称
        //--------------------
        if ($this->notEmpty($criteria['protoName'])) {
            $sql .= ' AND [Z_プロトタイプ用].[プロトタイプ名称] like :protoName';
            //TODO: あいまい検索では formatToFuzzySearch() を使うこと
            $protoNameLike = $this->formatToFuzzySearch($criteria['protoName']);
            $parameterInfoList->addStrValue('protoName', $protoNameLike);
        }

        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindParameterInfoList($parameterInfoList);
        return $stmt->executeSql();
    }

    /**
     * ワークテーブルの行番号更新処理。
     *
     * TODO: 使用しない場合サンプルメソッドは削除すること
     * TODO: 並び替えを動的に変更する場合、このメソッドに引数を増やして対応することを想定
     *
     * @param string $createDateTime [WZ_PHPプロトタイプ用].[作成日時]
     * @throws AspitDatabaseException DBエラー発生時
     */
    private function updateWorkRowNumber(string $createDateTime)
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
,ROW_NUMBER() OVER (ORDER BY [WZ_PHPプロトタイプ用].[プロトタイプCD]) AS 行番号
 FROM [WZ_PHPプロトタイプ用]
 WHERE [WZ_PHPプロトタイプ用].[作成日時] = :createDateTime
 AND [WZ_PHPプロトタイプ用].[AspitID] = :aspitId
) AS TMP
 WHERE TMP.[作成日時] = [WZ_PHPプロトタイプ用].[作成日時]
 AND TMP.[AspitID] = [WZ_PHPプロトタイプ用].[AspitID]
 AND TMP.[プロトタイプCD] = [WZ_PHPプロトタイプ用].[プロトタイプCD]
SQL;

        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindStrValue('createDateTime', $createDateTime);
        $stmt->bindStrValue('aspitId', $this->getAspitID());
        //更新処理
        $stmt->executeSql();
    }

    /**
     * ページ遷移や更新要求のリクエストによるワークテーブル更新処理。
     *
     * TODO: 使用しない場合サンプルメソッドは削除すること
     *
     * @param string $createDateTime [WZ_PHPプロトタイプ用].[作成日時]
     * @param array  $requestData    画面からのリクエストデータ
     * @throws AspitDatabaseException DBエラー発生時
     */
    public function updateWorkByRequestData(string $createDateTime, array $requestData)
    {
        //SQL構築
        $sql = <<<SQL
UPDATE [WZ_PHPプロトタイプ用] SET
 [プロトタイプ名称] = :name
,[プロトタイプ区分] = :kubun
,[プロトタイプ数量] = :amount
,[プロトタイプ倍率] = :rate
,[プロトタイプファイル名] = :fileName
,[削除フラグ] = :deleteFlag
 WHERE [作成日時] = :createDateTime
 AND [AspitID] = :aspitId
 AND [プロトタイプCD] = :code
SQL;
        if (array_key_exists('key', $requestData)) {
            $maxKey = (int)$requestData['key'];
            for ($key = 0; $key <= $maxKey; $key++) {
                //行番号の情報があるレコードを１行ずつ更新する
                //TODO: デフォルト値の追加によりチェックボックス等の漏れを防止
                $requestData += [
                    'code_' . $key       => '',
                    'name_' . $key       => '',
                    'kubun_' . $key      => 0,
                    'amount_' . $key     => 0,
                    'rate_' . $key       => 0,
                    'fileName_' . $key   => '',
                    'deleteFlag_' . $key => 0,
                ];

                if ($this->notEmpty($requestData['code_' . $key])) {
                    //プリペアドステートメント
                    $stmt = $this->prepare($sql);
                    $stmt->bindStrValue('createDateTime', $createDateTime);
                    $stmt->bindStrValue('aspitId', $this->getAspitID());
                    $stmt->bindIntValue('code', $requestData['code_' . $key]);
                    $stmt->bindStrValue('name', $requestData['name_' . $key]);
                    $stmt->bindIntValue('kubun', $requestData['kubun_' . $key]);
                    $stmt->bindIntValue('amount', $requestData['amount_' . $key]);
                    $stmt->bindDecValue('rate', $requestData['rate_' . $key]);
                    $stmt->bindStrValue('fileName', $requestData['fileName_' . $key]);
                    $stmt->bindBoolValue('deleteFlag', ($requestData['deleteFlag_' . $key] === '1'));
                    //更新処理
                    $stmt->executeSql();
                }
            }
        }
    }

    /**
     * [WZ_PHPプロトタイプ用]レコード取得処理（ページネーションあり）。
     *
     * TODO: 使用しない場合サンプルメソッドは削除すること
     *
     * @param string     $createDateTime [WZ_PHPプロトタイプ用].[作成日時]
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
 FROM [WZ_PHPプロトタイプ用] WITH(NOLOCK)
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

        //TODO: ※必要があれば $data の加工も可能（※foreach時の「&」による参照渡しはこのような加工時のみ使用すること）
        //foreach ($data as &$row) {
        //    $row['加工情報'] = 1;
        //}
        $pagingData->data = $data;

        return $pagingData;
    }
    //endregion

    //region kickExeCreateWorkメソッドでの利用を想定したサンプルメソッド
    /**
     * 検索条件指定による[W_抽出条件]登録処理。
     *
     * TODO: 使用しない場合サンプルメソッドは削除すること
     *
     * @param string $createDateTime [W_バッチ連携抽出条件].[作成日時]
     * @param array  $criteria       検索条件（画面からのリクエストデータ）
     * @throws AspitDatabaseException DBエラー発生時
     */
    public function insertWConditionByCriteria(string $createDateTime, array $criteria, bool $isPreview = false)
    {
        $aspitSession = $this->getAspitSession();
        //事前削除
        $this->deleteWCondition($createDateTime);

        //$optionCriteriaを組み立て
        if ($this->notEmpty($criteria['protoCodeList'])) {
            $protoCodeList = explode("\n", str_replace("\r\n", "\n", $criteria['protoCodeList']));
        } else {
            $protoCodeList = [];
        }
        $optionCriteria = [
            'protoCodeMethod' => $criteria['protoCodeMethod'],
            'protoCodeFrom'   => $criteria['protoCodeFrom'] ?: '',
            'protoCodeTo'     => $criteria['protoCodeTo'] ?: '',
            'protoCodeList'   => implode(',', $protoCodeList),
            'protoName'       => $criteria['protoName'] ?: '',
        ];
        if ($isPreview) {
            //帳票出力形式の設定値取得
            $configurePdfData = $this->selectConfigurePdfData();
            $optionCriteria += [
                'userId'     => $aspitSession->logonUserId(),
                'formatPage' => $configurePdfData['formatPage'],
                'formatDate' => $configurePdfData['formatDate'],
                'formatTime' => $configurePdfData['formatTime'],
            ];
        }

        //登録処理
        $sql = <<<SQL
INSERT INTO [W_バッチ連携抽出条件]
([作成日時]
,[AspitID]
,[対象期間From]
,[対象期間To]
,[オプション条件]
) VALUES
(:createDateTime
,:aspitId
,''
,''
,:optionCriteria
)
SQL;
        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindStrValue('createDateTime', $createDateTime);
        $stmt->bindStrValue('aspitId', $aspitSession->aspitId());
        $stmt->bindStrValue('optionCriteria', json_encode($optionCriteria));
        $stmt->executeSql();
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
    //endregion

    //region 売掛照合明細レイヤ表示用メソッド
    /**
     * 伝票ヘッダ情報取得処理
     *
     * @param string $createDateTime 作成日時
     * @param string $rowNumber      行番号
     * @return array 伝票ヘッダ情報
     * @throws AspitDatabaseException DBエラー発生時
     */
    public function selectHeaderData(string $createDateTime, string $rowNumber): array
    {
        //SQL構築
        $sql = <<<SQL
SELECT [WU_売掛照合].[売上日]
     , [WU_売掛照合].[精算仕入日]
     , [WU_売掛照合].[出荷日]
     , [WU_売掛照合].[発注日]
     , [WU_売掛照合].[企業CD]
     , [WU_売掛照合].[企業略称]
     , [WU_売掛照合].[店舗CD]
     , [WU_売掛照合].[店舗名称]
     , [WU_売掛照合].[企業伝票番号]
     , [WU_売掛照合].[店舗仕入単価設定区分]
     , [WU_売掛照合].[受注仕入先CD]
     , [WU_売掛照合].[受注仕入先名]
     , [WU_売掛照合].[受注営業所CD]
     , [WU_売掛照合].[受注営業所名]
     , [WU_売掛照合].[差異税抜金額]
     , [WU_売掛照合].[差異消費税]
     , [M_企業仕入先].[伝票制御区分]
     , CASE WHEN 売上日<= Max([S_買掛締F].[買掛締年月日]) THEN 1 ELSE 0 END 買掛締ﾌﾗｸﾞ
  FROM [WU_売掛照合] WITH(NOLOCK)
 INNER JOIN [M_企業仕入先] WITH(NOLOCK)
         ON [WU_売掛照合].[企業CD] = [M_企業仕入先].[企業CD]
        AND [M_企業仕入先].[仕入先CD] = :shiiresakiCode_1
  LEFT JOIN [S_買掛締F] WITH(NOLOCK)
         ON [M_企業仕入先].[企業CD] = [S_買掛締F].[企業CD]
        AND [S_買掛締F].[仕入先CD] = :shiiresakiCode_2
 WHERE [WU_売掛照合].[作成日時] = :createDateTime
   AND [WU_売掛照合].[AspitID] = :aspitId
   AND [WU_売掛照合].[行番号] = :rowNumber
 GROUP BY [WU_売掛照合].[売上日]
        , [WU_売掛照合].[精算仕入日]
        , [WU_売掛照合].[出荷日]
        , [WU_売掛照合].[発注日]
        , [WU_売掛照合].[企業CD]
        , [WU_売掛照合].[企業略称]
        , [WU_売掛照合].[店舗CD]
        , [WU_売掛照合].[店舗名称]
        , [WU_売掛照合].[企業伝票番号]
        , [WU_売掛照合].[店舗仕入単価設定区分]
        , [WU_売掛照合].[受注仕入先CD]
        , [WU_売掛照合].[受注仕入先名]
        , [WU_売掛照合].[受注営業所CD]
        , [WU_売掛照合].[受注営業所名]
        , [WU_売掛照合].[差異税抜金額]
        , [WU_売掛照合].[差異消費税]
        , [M_企業仕入先].[伝票制御区分]
SQL;

        //SQL実行
        $stmt = $this->prepare($sql);
        $stmt->bindStrValue('aspitId', $this->getAspitID());
        $stmt->bindStrValue('createDateTime', $createDateTime);
        $stmt->bindIntValue('rowNumber', $rowNumber);
        $stmt->bindIntValue('shiiresakiCode_1', $this->getAspitSession()->workComCode());
        $stmt->bindIntValue('shiiresakiCode_2', $this->getAspitSession()->workComCode());
        try {
            return $stmt->selectFirstRow();
        } catch (AspitNoRecordException $e) {
            throw new AspitDatabaseUnexpectedException();
        }
    }

    /**
     * 伝票明細情報取得処理
     *
     * @param string $kigyoCode           企業CD
     * @param string $kigyoDenpyoNumber   企業伝票番号
     * @param string $kingakuDisplayKubun 金額表示区分
     * @return array 明細情報
     * @throws AspitDatabaseException DBエラー発生時
     */
    public function selectMeisaiList(string $kigyoCode, string $kigyoDenpyoNumber, string $kingakuDisplayKubun): array
    {
        //SQL構築
        $sql = <<<SQL
SELECT *
     , 出荷金額 - 買掛金額 差異金額
  FROM (SELECT [S_売上伝票MF].[企業食材CD]
             , [M_業者企業食材].[企業食材名称]
             , [M_業者企業食材].[規格]
             , [M_業者企業食材].[発注入数]
             , [S_売上伝票MF].[売上数量]
             , [S_仕入伝票MF].[仕入数量]
             , [M_単位].[単位名称]
             , CASE WHEN :kingakuDisplayKubun_01 = 1 THEN [S_売上伝票MF].[店舗売上単価]
                    ELSE [S_売上伝票MF].[売上単価] END 出荷単価
             , CASE WHEN :kingakuDisplayKubun_02 = 1 THEN [S_売上伝票MF].[店舗売上金額]
                    ELSE [S_売上伝票MF].[売上金額] END 出荷金額
             , CASE WHEN :kingakuDisplayKubun_03 = 1 THEN [S_仕入伝票MF].[店舗仕入単価]
                    ELSE [S_仕入伝票MF].[仕入単価] END 買掛単価
             , CASE WHEN :kingakuDisplayKubun_04 = 1 THEN [S_仕入伝票MF].[店舗仕入金額]
                    ELSE [S_仕入伝票MF].[仕入金額] END 買掛金額
             , [S_売上伝票MF].[行番号]
             , [S_売上伝票HF].[企業伝票番号]
             , [S_売上伝票HF].[伝票区分]
             , CASE [S_売上伝票MF].[消費税区分] WHEN 0 THEN '外税'
                                            WHEN 1 THEN '内税'
                                            WHEN 2 THEN '非課税'
                                            ELSE '' END 出荷税区分
             , CASE [S_売上伝票MF].[消費税率区分] WHEN 0 THEN '軽減'
                                              WHEN 1 THEN '標準'
                                              ELSE '' END 出荷税率区分
             , CASE [S_仕入伝票MF].[消費税区分] WHEN 0 THEN '外税'
                                            WHEN 1 THEN '内税'
                                            WHEN 2 THEN '非課税'
                                            ELSE '' END  買掛税区分
             , CASE [S_仕入伝票MF].[消費税率区分] WHEN 0 THEN '軽減'
                                              WHEN 1 THEN '標準'
                                              ELSE '' END 買掛税率区分
          FROM [S_売上伝票HF] WITH(NOLOCK)
         INNER JOIN [S_売上伝票MF] WITH(NOLOCK)
                 ON [S_売上伝票HF].[企業CD] = [S_売上伝票MF].[企業CD]
                AND [S_売上伝票HF].[企業伝票番号] = [S_売上伝票MF].[企業伝票番号]
          LEFT JOIN [S_仕入伝票HF] WITH(NOLOCK)
                 ON [S_売上伝票HF].[企業伝票番号] = [S_仕入伝票HF].[企業伝票番号]
                AND [S_売上伝票HF].[企業CD] = [S_仕入伝票HF].[企業CD]
          LEFT JOIN [S_仕入伝票MF] WITH(NOLOCK)
                 ON [S_仕入伝票HF].[企業CD] = [S_仕入伝票MF].[企業CD]
                AND [S_仕入伝票HF].[企業伝票番号] = [S_仕入伝票MF].[企業伝票番号]
                AND [S_売上伝票MF].[行番号] = [S_仕入伝票MF].[行番号]
          LEFT JOIN [M_業者企業食材] WITH(NOLOCK)
                 ON [S_売上伝票HF].[企業CD] = [M_業者企業食材].[企業CD]
                AND [S_売上伝票HF].[仕入先CD] = [M_業者企業食材].[業者CD]
                AND [S_売上伝票MF].[企業食材CD] = [M_業者企業食材].[企業食材CD]
          LEFT JOIN [M_単位] WITH(NOLOCK)
                 ON [M_業者企業食材].[単価単位] = [M_単位].[単位CD]
         WHERE [S_売上伝票HF].[企業CD] = :kigyoCode_01
           AND [S_売上伝票HF].[企業伝票番号] = :kigyoDenpyoNumber_01

         UNION

        SELECT [S_仕入伝票MF].[企業食材CD]
             , [M_業者企業食材].[企業食材名称]
             , [M_業者企業食材].[規格]
             , [M_業者企業食材].[発注入数]
             , [S_売上伝票MF].[売上数量]
             , [S_仕入伝票MF].[仕入数量]
             , [M_単位].[単位名称]
             , CASE WHEN :kingakuDisplayKubun_05 = 1 THEN [S_売上伝票MF].[店舗売上単価]
                    ELSE [S_売上伝票MF].[売上単価] END 出荷単価
             , CASE WHEN :kingakuDisplayKubun_06 = 1 THEN [S_売上伝票MF].[店舗売上金額]
                    ELSE [S_売上伝票MF].[売上金額] END 出荷金額
             , CASE WHEN :kingakuDisplayKubun_07 = 1 THEN [S_仕入伝票MF].[店舗仕入単価]
                    ELSE [S_仕入伝票MF].[仕入単価] END 買掛単価
             , CASE WHEN :kingakuDisplayKubun_08 = 1 THEN [S_仕入伝票MF].[店舗仕入金額]
                    ELSE [S_仕入伝票MF].[仕入金額] END 買掛金額
             , [S_仕入伝票MF].[行番号]
             , [S_仕入伝票HF].[企業伝票番号]
             , [S_仕入伝票HF].[伝票区分]
             , CASE [S_売上伝票MF].[消費税区分] WHEN 0 THEN '外税'
                                            WHEN 1 THEN '内税'
                                            WHEN 2 THEN '非課税'
                                            ELSE '' END 出荷税区分
             , CASE [S_売上伝票MF].[消費税率区分] WHEN 0 THEN '軽減'
                                              WHEN 1 THEN '標準'
                                              ELSE '' END 出荷税率区分
             , CASE [S_仕入伝票MF].[消費税区分] WHEN 0 THEN '外税'
                                            WHEN 1 THEN '内税'
                                            WHEN 2 THEN '非課税'
                                            ELSE '' END  買掛税区分
             , CASE [S_仕入伝票MF].[消費税率区分] WHEN 0 THEN '軽減'
                                              WHEN 1 THEN '標準'
                                              ELSE '' END 買掛税率区分
          FROM [S_仕入伝票HF] WITH(NOLOCK)
         INNER JOIN [S_仕入伝票MF] WITH(NOLOCK)
                 ON [S_仕入伝票HF].[企業CD] = [S_仕入伝票MF].[企業CD]
                AND [S_仕入伝票HF].[企業伝票番号] = [S_仕入伝票MF].[企業伝票番号]
          LEFT JOIN [S_売上伝票HF] WITH(NOLOCK)
                 ON [S_仕入伝票HF].[企業伝票番号] = [S_売上伝票HF].[企業伝票番号]
                AND [S_仕入伝票HF].[企業CD] = [S_売上伝票HF].[企業CD]
          LEFT JOIN [S_売上伝票MF] WITH(NOLOCK)
                 ON [S_売上伝票HF].[企業CD] = [S_売上伝票MF].[企業CD]
                AND [S_売上伝票HF].[企業伝票番号] = [S_売上伝票MF].[企業伝票番号]
                AND [S_仕入伝票MF].[行番号] = [S_売上伝票MF].[行番号]
          LEFT JOIN [M_業者企業食材] WITH(NOLOCK)
                 ON [S_仕入伝票HF].[企業CD] = [M_業者企業食材].[企業CD]
                AND [S_仕入伝票HF].[仕入先CD] = [M_業者企業食材].[業者CD]
                AND [S_仕入伝票MF].[企業食材CD] = [M_業者企業食材].[企業食材CD]
          LEFT JOIN [M_単位] WITH(NOLOCK)
                 ON [M_業者企業食材].[単価単位] = [M_単位].[単位CD]
         WHERE [S_仕入伝票HF].[企業CD] = :kigyoCode_02
           AND [S_仕入伝票HF].[企業伝票番号] = :kigyoDenpyoNumber_02) 伝票明細
 ORDER BY 伝票明細.行番号
SQL;

        //SQL実行
        $stmt = $this->prepare($sql);
        $stmt->bindStrValue('kigyoCode_01', $kigyoCode);
        $stmt->bindStrValue('kigyoCode_02', $kigyoCode);
        $stmt->bindStrValue('kigyoDenpyoNumber_01', $kigyoDenpyoNumber);
        $stmt->bindStrValue('kigyoDenpyoNumber_02', $kigyoDenpyoNumber);
        for ($i = 1; $i <= 8; $i++) {
            $stmt->bindStrValue('kingakuDisplayKubun_' . str_pad((string)$i, 2, "0", STR_PAD_LEFT), $kingakuDisplayKubun);
        }
        return $stmt->selectArrayData();
    }
    //endregion

    //region 違算消込処理メソッド
    /**
     * 伝票更新チェック
     *
     * @param string $kigyoCode      企業CD
     * @param string $denpyoNumber   伝票番号
     * @param string $createDateTime 作成日時
     * @return string エラーメッセージ（チェックＯＫの場合は空文字）
     * @throws AspitDatabaseException DBエラー発生時
     */
    public function validateUpdateDateTime(string $kigyoCode, string $denpyoNumber, string $createDateTime): string
    {
        //SQL構築[S_入出荷予定伝票HF]
        $sql = <<<SQL
SELECT [更新日付]
  FROM [S_入出荷予定伝票HF]
 WHERE [企業CD]       = :kigyoCode
   AND [企業伝票番号] = :denpyoNumber
   AND [更新日付] < :updateDateTime
SQL;

        //SQL実行
        $stmt = $this->prepare($sql);
        $stmt->bindIntValue('kigyoCode', $kigyoCode);
        $stmt->bindIntValue('denpyoNumber', $denpyoNumber);
        $stmt->bindStrValue('updateDateTime', $createDateTime);
        try {
            $stmt->selectFirstData();
        } catch (AspitNoRecordException $e) {
            return '他の処理によりデータが変更されています。再度検索実行して内容確認の上、やり直してください。';
        }

        //SQL構築[S_売上伝票HF]
        $sql = <<<SQL
SELECT [更新日付]
  FROM [S_売上伝票HF]
 WHERE [企業CD]       = :kigyoCode
   AND [企業伝票番号] = :denpyoNumber
   AND [更新日付] < :updateDateTime
SQL;

        //SQL実行
        $stmt = $this->prepare($sql);
        $stmt->bindIntValue('kigyoCode', $kigyoCode);
        $stmt->bindIntValue('denpyoNumber', $denpyoNumber);
        $stmt->bindStrValue('updateDateTime', $createDateTime);
        try {
            $stmt->selectFirstData();
        } catch (AspitNoRecordException $e) {
            return '他の処理によりデータが変更されています。再度検索実行して内容確認の上、やり直してください。';
        }
        //チェックＯＫ
        return '';
    }

    /**
     * [S_売上伝票MF] の登録処理
     *
     * @param string $kigyoCode      企業CD
     * @param string $denpyoNumber   伝票番号
     * @param string $updateDateTime 更新日時
     * @return int 登録件数
     * @throws AspitDatabaseException DBエラー発生時
     */
    private function insertUriageDenpyoMF(string $kigyoCode, string $denpyoNumber, string $updateDateTime): int
    {
        //SQL構築（DELETE）
        $sql = <<<SQL
DELETE FROM [S_売上伝票MF]
 WHERE [企業CD] = :kigyoCode
   AND [企業伝票番号]  = :denpyoNumber
SQL;
        $stmt = $this->prepare($sql);
        $stmt->bindStrValue('kigyoCode', $kigyoCode);
        $stmt->bindStrValue('denpyoNumber', $denpyoNumber);
        $stmt->executeSql();

        //SQL構築（INSERT）
        $sql = <<<SQL
INSERT INTO [S_売上伝票MF]
( [企業CD]
, [企業伝票番号]
, [行番号]
, [企業食材CD]
, [業者食材CD]
, [発注数量]
, [出荷数量]
, [売上数量]
, [店舗売上単価]
, [店舗売上金額]
, [売上単価]
, [売上金額]
, [ﾕｰｻﾞID]
, [更新日付]
, [消費税区分]
, [消費税率区分]
, [税抜単価]
, [店舗税抜単価]
, [単価消費税]
, [店舗単価消費税])
SELECT [企業CD]
     , [企業伝票番号]
     , [行番号]
     , [企業食材CD]
     , [業者食材CD]
     , [発注数量]
     , [仕入数量]
     , [仕入数量]
     , [店舗仕入単価]
     , [店舗仕入金額]
     , [仕入単価]
     , [仕入金額]
     , :userID
     , :updateDateTime
     , [消費税区分]
     , [消費税率区分]
     , [税抜単価]
     , [店舗税抜単価]
     , [単価消費税]
     , [店舗単価消費税]
  FROM [S_仕入伝票MF] WITH(NOLOCK)
 WHERE 企業CD = :kigyoCode
   AND 企業伝票番号= :denpyoNumber
SQL;
        $stmt = $this->prepare($sql);
        $stmt->bindStrValue('userID', $this->getAspitSession()->logonUserId());
        $stmt->bindStrValue('updateDateTime', $updateDateTime);
        $stmt->bindIntValue('kigyoCode', $kigyoCode);
        $stmt->bindIntValue('denpyoNumber', $denpyoNumber);
        return $stmt->executeSql();
    }

    /**
     * [S_売上伝票HF]の更新処理
     *
     * @param string $kigyoCode      企業CD
     * @param string $denpyoNumber   伝票番号
     * @param string $updateDateTime 更新日時
     * @return int 更新件数
     * @throws AspitDatabaseException DBエラー発生時
     */
    private function updateUriageDenpyoHF(string $kigyoCode, string $denpyoNumber, string $updateDateTime): int
    {
        //SQL作成
        $sql = <<<SQL
UPDATE [S_売上伝票HF]
   SET [売上日] = [S_仕入伝票HF].[精算仕入日]
     , [店舗伝票合計金額] = [S_仕入伝票HF].[店舗伝票合計金額]
     , [店舗伝票外税対象金額] = [S_仕入伝票HF].[店舗伝票外税対象金額]
     , [店舗伝票外税消費税金額] = [S_仕入伝票HF].[店舗伝票外税消費税金額]
     , [伝票合計金額] = [S_仕入伝票HF].[伝票合計金額]
     , [伝票外税対象金額] = [S_仕入伝票HF].[伝票外税対象金額]
     , [伝票外税消費税金額] = [S_仕入伝票HF].[伝票外税消費税金額]
     , [ﾕｰｻﾞID] = :userID
     , [更新日付] = :updateDateTime
     , [返品元年月] = [S_仕入伝票HF].[返品元年月]
     , [旧税率ﾌﾗｸﾞ] = [S_仕入伝票HF].[旧税率ﾌﾗｸﾞ]
     , [店舗伝票外税対象金額_標準税率対象] = [S_仕入伝票HF].[店舗伝票外税対象金額_標準税率対象]
     , [店舗伝票外税対象金額_軽減税率対象] = [S_仕入伝票HF].[店舗伝票外税対象金額_軽減税率対象]
     , [店舗伝票外税消費税金額_標準税率対象] = [S_仕入伝票HF].[店舗伝票外税消費税金額_標準税率対象]
     , [店舗伝票外税消費税金額_軽減税率対象] = [S_仕入伝票HF].[店舗伝票外税消費税金額_軽減税率対象]
     , [伝票外税対象金額_標準税率対象] = [S_仕入伝票HF].[伝票外税対象金額_標準税率対象]
     , [伝票外税対象金額_軽減税率対象] = [S_仕入伝票HF].[伝票外税対象金額_軽減税率対象]
     , [伝票外税消費税金額_標準税率対象] = [S_仕入伝票HF].[伝票外税消費税金額_標準税率対象]
     , [伝票外税消費税金額_軽減税率対象] = [S_仕入伝票HF].[伝票外税消費税金額_軽減税率対象]
  FROM [S_仕入伝票HF] WITH(NOLOCK)
 WHERE [S_仕入伝票HF].[企業CD] = [S_売上伝票HF]. [企業CD]
   AND [S_仕入伝票HF].[企業伝票番号] = [S_売上伝票HF].[企業伝票番号]
   AND [S_売上伝票HF].[企業CD] = :kigyoCode
   AND [S_売上伝票HF].[企業伝票番号] = :denpyoNumber
SQL;
        $stmt = $this->prepare($sql);
        $stmt->bindStrValue('userID', $this->getAspitSession()->logonUserId());
        $stmt->bindStrValue('updateDateTime', $updateDateTime);
        $stmt->bindIntValue('kigyoCode', $kigyoCode);
        $stmt->bindIntValue('denpyoNumber', $denpyoNumber);
        return $stmt->executeSql();
    }

    /**
     * [S_売上伝票ｻﾌﾞHF]の更新処理
     *
     * @param string $kigyoCode      企業CD
     * @param string $denpyoNumber   伝票番号
     * @param string $updateDateTime 更新日時
     * @return int 更新件数
     * @throws AspitDatabaseException DBエラー発生時
     */
    private function updateUriageDenpyoSubHF(string $kigyoCode, string $denpyoNumber, string $updateDateTime): int
    {
        //SQL作成
        $sql = <<<SQL
UPDATE [S_売上伝票ｻﾌﾞHF]
   SET [配送ﾊﾟﾀｰﾝCD] = [S_仕入伝票ｻﾌﾞHF].[配送ﾊﾟﾀｰﾝCD]
     , [消費税率] = [S_仕入伝票ｻﾌﾞHF].[消費税率]
     , [伝票内税消費税金額] = [S_仕入伝票ｻﾌﾞHF].[伝票内税消費税金額]
     , [店舗伝票内税消費税金額] = [S_仕入伝票ｻﾌﾞHF].[店舗伝票内税消費税金額]
     , [ﾕｰｻﾞID] = :userID
     , [更新日付] = :updateDateTime
     , [消費税率_軽減] = [S_仕入伝票ｻﾌﾞHF].[消費税率_軽減]
     , [店舗伝票内税対象金額] = [S_仕入伝票ｻﾌﾞHF].[店舗伝票内税対象金額]
     , [店舗伝票内税対象金額_標準税率対象] = [S_仕入伝票ｻﾌﾞHF].[店舗伝票内税対象金額_標準税率対象]
     , [店舗伝票内税対象金額_軽減税率対象] = [S_仕入伝票ｻﾌﾞHF].[店舗伝票内税対象金額_軽減税率対象]
     , [店舗伝票内税消費税金額_標準税率対象] = [S_仕入伝票ｻﾌﾞHF].[店舗伝票内税消費税金額_標準税率対象]
     , [店舗伝票内税消費税金額_軽減税率対象] = [S_仕入伝票ｻﾌﾞHF].[店舗伝票内税消費税金額_軽減税率対象]
     , [伝票内税対象金額] = [S_仕入伝票ｻﾌﾞHF].[伝票内税対象金額]
     , [伝票内税対象金額_標準税率対象] = [S_仕入伝票ｻﾌﾞHF].[伝票内税対象金額_標準税率対象]
     , [伝票内税対象金額_軽減税率対象] = [S_仕入伝票ｻﾌﾞHF].[伝票内税対象金額_軽減税率対象]
     , [伝票内税消費税金額_標準税率対象] = [S_仕入伝票ｻﾌﾞHF].[伝票内税消費税金額_標準税率対象]
     , [伝票内税消費税金額_軽減税率対象] = [S_仕入伝票ｻﾌﾞHF].[伝票内税消費税金額_軽減税率対象]
     , [伝票非課税対象金額] = [S_仕入伝票ｻﾌﾞHF].[伝票非課税対象金額]
     , [店舗伝票非課税対象金額] = [S_仕入伝票ｻﾌﾞHF].[店舗伝票非課税対象金額]
  FROM [S_仕入伝票ｻﾌﾞHF] WITH(NOLOCK)
 WHERE [S_仕入伝票ｻﾌﾞHF].[企業CD] = [S_売上伝票ｻﾌﾞHF]. [企業CD]
   AND [S_仕入伝票ｻﾌﾞHF].[企業伝票番号] = [S_売上伝票ｻﾌﾞHF].[企業伝票番号]
   AND [S_売上伝票ｻﾌﾞHF].[企業CD] = :kigyoCode
   AND [S_売上伝票ｻﾌﾞHF].[企業伝票番号] = :denpyoNumber
SQL;
        $stmt = $this->prepare($sql);
        $stmt->bindStrValue('userID', $this->getAspitSession()->logonUserId());
        $stmt->bindStrValue('updateDateTime', $updateDateTime);
        $stmt->bindIntValue('kigyoCode', $kigyoCode);
        $stmt->bindIntValue('denpyoNumber', $denpyoNumber);
        return $stmt->executeSql();
    }

    /**
     * [S_入出荷予定伝票MF] の更新処理
     *
     * @param string $kigyoCode      企業CD
     * @param string $denpyoNumber   伝票番号
     * @param string $updateDateTime 更新日時
     * @return int 更新件数
     * @throws AspitDatabaseException DBエラー発生時
     */
    private function updateNyushukkaYoteiDenpyoMF(string $kigyoCode, string $denpyoNumber, string $updateDateTime): int
    {
        //SQL作成
        $sql = <<<SQL
UPDATE [S_入出荷予定伝票MF]
   SET [出荷数量] = [S_仕入伝票MF].[仕入数量]
     , [仕入数量] = [S_仕入伝票MF].[仕入数量]
     , [店舗仕入単価] = [S_仕入伝票MF].[店舗仕入単価]
     , [店舗仕入金額] = [S_仕入伝票MF].[店舗仕入金額]
     , [仕入単価] = [S_仕入伝票MF].[仕入単価]
     , [仕入金額] = [S_仕入伝票MF].[仕入金額]
     , [ﾕｰｻﾞID] = :userID
     , [更新日付] = :updateDateTime
     , [消費税区分] = [S_仕入伝票MF].[消費税区分]
     , [消費税率区分] = [S_仕入伝票MF].[消費税率区分]
     , [税抜単価] = [S_仕入伝票MF].[税抜単価]
     , [店舗税抜単価] = [S_仕入伝票MF].[店舗税抜単価]
     , [単価消費税] = [S_仕入伝票MF].[単価消費税]
     , [店舗単価消費税] = [S_仕入伝票MF].[店舗単価消費税]
  FROM [S_入出荷予定伝票MF]
  LEFT JOIN [S_仕入伝票MF] WITH(NOLOCK)
         ON [S_入出荷予定伝票MF].[企業CD] = [S_仕入伝票MF].[企業CD]
        AND [S_入出荷予定伝票MF].[企業伝票番号] = [S_仕入伝票MF].[企業伝票番号]
        AND [S_入出荷予定伝票MF].[行番号] = [S_仕入伝票MF].[行番号]
 WHERE [S_入出荷予定伝票MF].[企業CD] = :kigyoCode
   AND [S_入出荷予定伝票MF].[企業伝票番号] = :denpyoNumber
SQL;
        $stmt = $this->prepare($sql);
        $stmt->bindStrValue('userID', $this->getAspitSession()->logonUserId());
        $stmt->bindStrValue('updateDateTime', $updateDateTime);
        $stmt->bindIntValue('kigyoCode', $kigyoCode);
        $stmt->bindIntValue('denpyoNumber', $denpyoNumber);
        return $stmt->executeSql();
    }

    /**
     * [S_入出荷予定伝票HF]の更新処理
     *
     * @param string $kigyoCode      企業CD
     * @param string $denpyoNumber   伝票番号
     * @param string $updateDateTime 更新日時
     * @return int 更新件数
     * @throws AspitDatabaseException DBエラー発生時
     */
    private function updateNyushukkaYoteiDenpyoHF(string $kigyoCode, string $denpyoNumber, string $updateDateTime): int
    {
        //SQL作成
        $sql = <<<SQL
UPDATE [S_入出荷予定伝票HF]
   SET [精算仕入日] = [S_仕入伝票HF].[精算仕入日]
     , [店舗伝票合計金額] = [S_仕入伝票HF].[店舗伝票合計金額]
     , [店舗伝票外税対象金額] = [S_仕入伝票HF].[店舗伝票外税対象金額]
     , [店舗伝票外税消費税金額] = [S_仕入伝票HF].[店舗伝票外税消費税金額]
     , [伝票合計金額] = [S_仕入伝票HF].[伝票合計金額]
     , [伝票外税対象金額] = [S_仕入伝票HF].[伝票外税対象金額]
     , [伝票外税消費税金額] = [S_仕入伝票HF].[伝票外税消費税金額]
     , [ﾕｰｻﾞID] = :userID
     , [更新日付] = :updateDateTime
     , [返品元年月] = [S_仕入伝票HF].[返品元年月]
     , [旧税率ﾌﾗｸﾞ] = [S_仕入伝票HF].[旧税率ﾌﾗｸﾞ]
     , [店舗伝票外税対象金額_標準税率対象] = [S_仕入伝票HF].[店舗伝票外税対象金額_標準税率対象]
     , [店舗伝票外税対象金額_軽減税率対象] = [S_仕入伝票HF].[店舗伝票外税対象金額_軽減税率対象]
     , [店舗伝票外税消費税金額_標準税率対象] = [S_仕入伝票HF].[店舗伝票外税消費税金額_標準税率対象]
     , [店舗伝票外税消費税金額_軽減税率対象] = [S_仕入伝票HF].[店舗伝票外税消費税金額_軽減税率対象]
     , [伝票外税対象金額_標準税率対象] = [S_仕入伝票HF].[伝票外税対象金額_標準税率対象]
     , [伝票外税対象金額_軽減税率対象] = [S_仕入伝票HF].[伝票外税対象金額_軽減税率対象]
     , [伝票外税消費税金額_標準税率対象] = [S_仕入伝票HF].[伝票外税消費税金額_標準税率対象]
     , [伝票外税消費税金額_軽減税率対象] = [S_仕入伝票HF].[伝票外税消費税金額_軽減税率対象]
  FROM [S_仕入伝票HF] WITH(NOLOCK)
 WHERE [S_仕入伝票HF].[企業CD] = [S_入出荷予定伝票HF]. [企業CD]
   AND [S_仕入伝票HF].[企業伝票番号] = [S_入出荷予定伝票HF].[企業伝票番号]
   AND [S_入出荷予定伝票HF].[企業CD] = :kigyoCode
   AND [S_入出荷予定伝票HF].[企業伝票番号] = :denpyoNumber
SQL;
        $stmt = $this->prepare($sql);
        $stmt->bindStrValue('userID', $this->getAspitSession()->logonUserId());
        $stmt->bindStrValue('updateDateTime', $updateDateTime);
        $stmt->bindIntValue('kigyoCode', $kigyoCode);
        $stmt->bindIntValue('denpyoNumber', $denpyoNumber);
        return $stmt->executeSql();
    }

    /**
     * [S_入出荷予定伝票ｻﾌﾞHF]の更新処理
     *
     * @param string $kigyoCode      企業CD
     * @param string $denpyoNumber   伝票番号
     * @param string $updateDateTime 更新日時
     * @return int 更新件数
     * @throws AspitDatabaseException DBエラー発生時
     */
    private function updateNyushukkaYoteiDenpyoSubHF(string $kigyoCode, string $denpyoNumber, string $updateDateTime): int
    {
        //SQL作成
        $sql = <<<SQL
UPDATE [S_入出荷予定伝票ｻﾌﾞHF]
   SET [配送ﾊﾟﾀｰﾝCD] = [S_仕入伝票ｻﾌﾞHF].[配送ﾊﾟﾀｰﾝCD]
     , [消費税率] = [S_仕入伝票ｻﾌﾞHF].[消費税率]
     , [伝票内税消費税金額] = [S_仕入伝票ｻﾌﾞHF].[伝票内税消費税金額]
     , [店舗伝票内税消費税金額] = [S_仕入伝票ｻﾌﾞHF].[店舗伝票内税消費税金額]
     , [ﾕｰｻﾞID] = [S_仕入伝票ｻﾌﾞHF].[ﾕｰｻﾞID]
     , [更新日付] = [S_仕入伝票ｻﾌﾞHF].[更新日付]
     , [消費税率_軽減] = [S_仕入伝票ｻﾌﾞHF].[消費税率_軽減]
     , [店舗伝票内税対象金額] = [S_仕入伝票ｻﾌﾞHF].[店舗伝票内税対象金額]
     , [店舗伝票内税対象金額_標準税率対象] = [S_仕入伝票ｻﾌﾞHF].[店舗伝票内税対象金額_標準税率対象]
     , [店舗伝票内税対象金額_軽減税率対象] = [S_仕入伝票ｻﾌﾞHF].[店舗伝票内税対象金額_軽減税率対象]
     , [店舗伝票内税消費税金額_標準税率対象] = [S_仕入伝票ｻﾌﾞHF].[店舗伝票内税消費税金額_標準税率対象]
     , [店舗伝票内税消費税金額_軽減税率対象] = [S_仕入伝票ｻﾌﾞHF].[店舗伝票内税消費税金額_軽減税率対象]
     , [伝票内税対象金額] = [S_仕入伝票ｻﾌﾞHF].[伝票内税対象金額]
     , [伝票内税対象金額_標準税率対象] = [S_仕入伝票ｻﾌﾞHF].[伝票内税対象金額_標準税率対象]
     , [伝票内税対象金額_軽減税率対象] = [S_仕入伝票ｻﾌﾞHF].[伝票内税対象金額_軽減税率対象]
     , [伝票内税消費税金額_標準税率対象] = [S_仕入伝票ｻﾌﾞHF].[伝票内税消費税金額_標準税率対象]
     , [伝票内税消費税金額_軽減税率対象] = [S_仕入伝票ｻﾌﾞHF].[伝票内税消費税金額_軽減税率対象]
     , [伝票非課税対象金額] = [S_仕入伝票ｻﾌﾞHF].[伝票非課税対象金額]
     , [店舗伝票非課税対象金額] = [S_仕入伝票ｻﾌﾞHF].[店舗伝票非課税対象金額]
  FROM [S_仕入伝票ｻﾌﾞHF] WITH(NOLOCK)
 WHERE [S_仕入伝票ｻﾌﾞHF].[企業CD] = [S_入出荷予定伝票ｻﾌﾞHF]. [企業CD]
   AND [S_仕入伝票ｻﾌﾞHF].[企業伝票番号] = [S_入出荷予定伝票ｻﾌﾞHF].[企業伝票番号]
   AND [S_入出荷予定伝票ｻﾌﾞHF].[企業CD] = :kigyoCode
   AND [S_入出荷予定伝票ｻﾌﾞHF].[企業伝票番号] = :denpyoNumber
SQL;
        $stmt = $this->prepare($sql);
        $stmt->bindStrValue('userID', $this->getAspitSession()->logonUserId());
        $stmt->bindStrValue('updateDateTime', $updateDateTime);
        $stmt->bindIntValue('kigyoCode', $kigyoCode);
        $stmt->bindIntValue('denpyoNumber', $denpyoNumber);
        return $stmt->executeSql();
    }

    /**
     * [S_違算伝票明細]の削除処理
     *
     * @param string $kigyoCode    企業CD
     * @param string $denpyoNumber 伝票番号
     * @throws AspitDatabaseException DBエラー発生時
     */
    private function deleteIsanDenpyoMeisai(string $kigyoCode, string $denpyoNumber)
    {
        //SQL構築
        $sql = <<<SQL
DELETE FROM [S_違算伝票明細]
 WHERE [企業CD] = :kigyoCode
   AND [企業伝票番号] = :denpyoNumber
SQL;
        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindStrValue('kigyoCode', $kigyoCode);
        $stmt->bindStrValue('denpyoNumber', $denpyoNumber);
        //SQL実行
        $stmt->executeSql();
    }

    /**
     * [Z_プロトタイプ設定]のレコード更新処理。
     *
     * TODO: 使用しない場合サンプルメソッドは削除すること
     *
     * @param array  $requestData    画面からのリクエストデータ
     * @param string $updateDateTime [Z_プロトタイプ設定].[更新日付]
     * @return int
     * @throws AspitDatabaseException DBエラー発生時
     */
    public function updateRecord(array $requestData, string $updateDateTime): int
    {
        //SQL構築
        $sql = <<<SQL
UPDATE [Z_プロトタイプ設定] SET
 [名称検索可否] = :enableSearchName
,[数量最小値] = :minAmount
,[数量最大値] = :maxAmount
,[ﾕｰｻﾞID] = :logonUserId
,[更新日付] = :updateDateTime
 WHERE [ID] = 1
SQL;

        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindBoolValue('enableSearchName', $requestData['enableSearchName'] === EnableFilter::ENABLE);
        $stmt->bindIntValue('minAmount', $requestData['minAmount']);
        $stmt->bindIntValue('maxAmount', $requestData['maxAmount']);
        $stmt->bindStrValue('logonUserId', $this->getAspitSession()->logonUserId());
        $stmt->bindStrValue('updateDateTime', $updateDateTime);
        //更新処理
        return $stmt->executeSql();
    }

    /**
     * [WZ_PHPプロトタイプ用]による[Z_プロトタイプ用]のレコード更新・削除処理。
     *
     * TODO: 使用しない場合サンプルメソッドは削除すること
     * TODO: ※MERGE文のサンプルとしてINSERTも書いておく。
     *
     * @param string $createDateTime [WZ_PHPプロトタイプ用].[作成日時]
     * @param string $updateDateTime [Z_プロトタイプ用].[更新日付]
     * @return int
     * @throws AspitDatabaseException DBエラー発生時
     */
    public function updateRecords(string $createDateTime, string $updateDateTime): int
    {
        //SQL構築
        $sql = <<<SQL
MERGE INTO [Z_プロトタイプ用] USING
(SELECT
 [プロトタイプCD]
,[プロトタイプ名称]
,[プロトタイプ区分]
,[プロトタイプ数量]
,[プロトタイプ倍率]
,[プロトタイプファイル名]
,[削除フラグ]
,:logonUserId AS ﾕｰｻﾞID
,:updateDateTime AS 更新日付
 FROM [WZ_PHPプロトタイプ用] WITH(NOLOCK)
 WHERE [作成日時] = :createDateTime
 AND [AspitID] = :aspitId
) AS TMP
 ON TMP.[プロトタイプCD] = [Z_プロトタイプ用].[プロトタイプCD]
 WHEN MATCHED AND [削除フラグ] = 1 THEN
 DELETE
 WHEN MATCHED AND [削除フラグ] = 0 THEN
 UPDATE SET
 [プロトタイプ名称] = TMP.[プロトタイプ名称]
,[プロトタイプ区分] = TMP.[プロトタイプ区分]
,[プロトタイプ数量] = TMP.[プロトタイプ数量]
,[プロトタイプ倍率] = TMP.[プロトタイプ倍率]
,[プロトタイプファイル名] = TMP.[プロトタイプファイル名]
 WHEN NOT MATCHED THEN
 INSERT
([プロトタイプCD]
,[プロトタイプ名称]
,[プロトタイプ区分]
,[プロトタイプ数量]
,[プロトタイプ倍率]
,[プロトタイプファイル名]
,[ﾕｰｻﾞID]
,[更新日付]
)
 VALUES
(TMP.[プロトタイプCD]
,TMP.[プロトタイプ名称]
,TMP.[プロトタイプ区分]
,TMP.[プロトタイプ数量]
,TMP.[プロトタイプ倍率]
,TMP.[プロトタイプファイル名]
,TMP.[ﾕｰｻﾞID]
,TMP.[更新日付]
);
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

    //region insertメソッドでの利用を想定したサンプルメソッド
    /**
     * [Z_プロトタイプ用]のレコード登録処理。
     *
     * TODO: 使用しない場合サンプルメソッドは削除すること
     *
     * @param array  $requestData    画面からのリクエストデータ
     * @param string $updateDateTime [Z_プロトタイプ用].[更新日付]
     * @return int
     * @throws AspitDatabaseException DBエラー発生時
     */
    public function insertRecord(array $requestData, string $updateDateTime): int
    {
        //SQL構築
        $sql = <<<SQL
INSERT INTO [Z_プロトタイプ用]
([プロトタイプCD]
,[プロトタイプ名称]
,[プロトタイプ区分]
,[プロトタイプ数量]
,[プロトタイプ倍率]
,[プロトタイプファイル名]
,[ﾕｰｻﾞID]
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
    //endregion

    //region previewメソッドでの利用を想定したサンプルメソッド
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
 WHERE [SESSIONID] = '$sessionId'
 AND [作成日時] = '$createDateTime'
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
     * @param string $programId      プログラムID
     * @return string [L_プレビューログF].[処理ID]
     * @throws AspitDatabaseException DBエラー発生時
     */
    public function insertPreviewLogTables(string $createDateTime, array $requestData, string $programId): string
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

        //・設定リストの取得
        $settingList = $this->selectSettingList();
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
