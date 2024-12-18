<?php
/**
 * Aspit
 */
declare(strict_types=1);

namespace App\Controller\Food\Shiire\Dao;

//インポート
use App\Common\Dao\Food\BaseAspitFoodDao;
use App\Common\Dao\Food\LPreviewLogDao;
use App\Common\Dao\Food\MControlDao;
use App\Common\Dao\Food\WBatchCriteriaDao;
use App\Common\Dao\ParameterInfoList;
use App\Common\Enum\Food\CodeMethod;
use App\Common\Exception\AspitDatabaseException;
use App\Common\Exception\AspitDatabaseUnexpectedException;
use App\Common\Exception\AspitException;
use App\Common\Exception\AspitNoRecordException;
use App\Common\Item\AspitItem;
use App\Common\Item\PagingItem;
use App\Controller\Food\Api\Dao\SelectboxShiiresakiDao;
use App\Controller\Food\Api\Dao\SelectboxTenpoDao;
use DateTimeImmutable;


/**
 * 「訂正伝票・削除履歴画面」画面のDAOクラス。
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
 * @version  Rev 24.11.22 V2A9-868 納品明細書の改正電子帳簿保存法対応（s-1257） 新規作成 by 山下
 */
class Tsr350Dao extends BaseAspitFoodDao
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
     * 軽減税率開始日取得処理。
     *
     * @return string 軽減税率開始日
     * @throws AspitException DBエラー発生時
     */
    public function selectTaxRateStartDate(): string
    {
        $dao = new MControlDao($this->info);
        return $dao->selectData()['軽減税率開始日'];
    }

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
     * 仕入先リストの存在チェック処理。
     *
     *
     * @param array $criteria 検索条件
     * @return bool
     * @throws AspitException DBエラー発生時
     */
    public function selectExistShiiresakiList(array $criteria): bool
    {
        $dao = new SelectboxShiiresakiDao($this->info);
        return $dao->selectExistList($criteria);
    }

    /**
     * 電子帳簿利用区分_納品明細書を利用する企業かチェック処理。
     *
     *
     * @param array $criteria 検索条件
     * @return bool
     * @throws AspitException DBエラー発生時
     */
    public function selectExistFlgDenshiChobo(array $criteria): bool
    {
        //TODO:未実装
        return true;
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
     * 単票(6行明細)
     *
     *
     * @param string $createDateTime [ワークテーブル].[作成日時]
     * @param array  $criteria       検索条件（画面からのリクエストデータ）
     * @return int INSERT件数
     * @throws AspitDatabaseException DBエラー発生時
     */
    public function insertSingleWorkTable(string $createDateTime, array $criteria): int
    {
        //事前削除
        $this->deleteWorkTable($createDateTime, $criteria['outputMethod']);
        //INSERT実行
        return $this->insertSingleWorkByCriteria($createDateTime, $criteria);
    }

    /**
     * ワークテーブル登録処理。
     * 一覧(6行明細×4伝票)
     *
     * @param string $createDateTime [ワークテーブル].[作成日時]
     * @param array  $criteria       検索条件（画面からのリクエストデータ）
     * @return int INSERT件数
     * @throws AspitDatabaseException DBエラー発生時
     */
    public function insertListWorkTable(string $createDateTime, array $criteria): int
    {
        //事前削除
        $this->deleteWorkTable($createDateTime, $criteria['outputMethod']);
        //INSERT実行
        return $this->insertListWorkByCriteria($createDateTime, $criteria);
    }

    /**
     * ワークテーブル事前削除
     *
     *
     * @param string $createDateTime [ワークテーブル].[作成日時]
     * @param string $outputMethod   出力形式 0:単票(6行明細),1:一覧(6行明細×4伝票)
     * @throws AspitDatabaseException DBエラー発生時
     */
    private function deleteWorkTable(string $createDateTime, string $outputMethod)
    {
        //SQL構築
        $sql = <<<SQL
DELETE FROM [targetTable]
 WHERE [作成日時] = :createDateTime
 AND [AspitID] = :aspitId
SQL;
        //対象テーブルの置換
        str_replace($outputMethod == 0 ? 'SVS_納品明細書k' : 'SVS_納品明細書k_4伝票', 'targetTable', $sql);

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
     * TODO: 中身未実装
     *
     * @param string $createDateTime [ワークテーブル].[作成日時]
     * @param array  $criteria       検索条件（画面からのリクエストデータ）
     * @return int INSERT件数
     * @throws AspitDatabaseException DBエラー発生時
     */
    private function insertSingleWorkByCriteria(string $createDateTime, array $criteria): int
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
     * 検索条件指定によるワークテーブル登録処理。
     *
     * TODO: 中身未実装
     *
     * @param string $createDateTime [ワークテーブル].[作成日時]
     * @param array  $criteria       検索条件（画面からのリクエストデータ）
     * @return int INSERT件数
     * @throws AspitDatabaseException DBエラー発生時
     */
    private function insertListWorkByCriteria(string $createDateTime, array $criteria): int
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
     * ページ遷移や更新要求のリクエストによるワークテーブル更新処理。
     *
     * TODO: 中身未実装
     *
     * @param string $createDateTime [ワークテーブル].[作成日時]
     * @param array  $requestData    画面からのリクエストデータ
     * @throws AspitDatabaseException DBエラー発生時
     */
    public function updateWorkByRequestData(string $createDateTime, array $requestData)
    {
        //SQL構築
        $sql = <<<SQL
UPDATE [targetTable] SET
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

        //対象テーブルの置換
        str_replace($requestData['outputMethod'] == 0 ? 'SVS_納品明細書k' : 'SVS_納品明細書k_4伝票', 'targetTable', $sql);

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
     * TODO: 中身未実装
     *
     * @param string     $createDateTime [ワークテーブル].[作成日時]
     * @param PagingItem $pagingData     ページネーション用
     * @param array      $requestData    画面からのリクエストデータ
     * @return PagingItem 検索結果
     * @throws AspitDatabaseException DBエラー発生時
     */
    public function selectSearchMeisai(string $createDateTime, PagingItem $pagingData, array $requestData): PagingItem
    {
        $pagingData->data = [
            0 => [
                '伝票番号'   => 123456789,
                '伝票区分'   => 1,
                '精算仕入日' => '2024/12/12',
                '金額'       => 100,
                '改訂番号'   => 5,
            ]
        ];
        return $pagingData;


        //SQL構築(件数取得)
        $sql = <<<SQL
SELECT
 COUNT(*) AS 件数
 FROM [targetTable] WITH(NOLOCK)
 WHERE [作成日時] = :createDateTime
 AND [AspitID] = :aspitId
 AND [行番号] > 0
SQL;
        //対象テーブルの置換
        str_replace($requestData['outputMethod'] == 0 ? 'SVS_納品明細書k' : 'SVS_納品明細書k_4伝票', 'targetTable', $sql);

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

    //region loadHistoryLayerメソッドでの利用を想定したサンプルメソッド
    /**
     * 伝票履歴取得処理。
     *
     * //TODO:中身未実装
     *
     * @param bool  $isNew       True:最新伝票 , False:履歴伝票
     * @param array $requestData 画面からのリクエストデータ
     * @return array
     * @throws AspitDatabaseException DBエラー発生時
     */
    public function selectSettingList(bool $isNew, array $requestData): array
    {
        if ($isNew) {
            return [
                '改訂番号' => 5,
                '更新ユーザ'  => 8276,
                '更新日時' => '2024/12/12',
                'date'     => [
                    '商品名' => '商品名',
                ]
            ];
        } else {
            return [
                0 => [
                    '改訂番号' => 1,
                    '更新ユーザ'  => 8276,
                    '更新日時' => '2024/12/12',
                    'date'     => [
                        '商品名' => '商品名',
                    ]
                ]
            ];
        }
    }
    //endregion

    //region kickExePreviewメソッドでの利用を想定したサンプルメソッド

    /**
     * 抽出条件ワークテーブルの登録処理。
     *
     * @param string $createDateTime 抽出条件ワークテーブルの[作成日時]
     * @param array  $requestData    画面からのリクエストデータ
     * @throws AspitDatabaseException DBエラー発生時
     */
    public function insertWBatchCriteria(string $createDateTime, array $requestData)
    {
        $dao = new WBatchCriteriaDao($this->info);
        //オプション条件
        $optionCriteria = [
            'isShiiresaki' => 0,
        ];
        if ($requestData['outputMethod'] == "0" || $requestData['previewType'] == 4) {
            $optionCriteria += [
                'outputMethod' => 0
            ];
        } else {
            $optionCriteria += [
                'outputMethod' => 1
            ];
        }
        //[W_バッチ連携抽出条件]への登録
        $dao->insertCriteria($createDateTime, '', '', $optionCriteria);
    }

    /**
     * [L_電子帳簿納品明細書ログ]・[L_電子帳簿納品明細書ログ_検索条件F] への登録処理。
     *
     * TODO: 未実装
     *
     * @param string $createDateTime [ワークテーブル].[作成日時]
     * @param array  $requestData    画面からのリクエストデータ
     * @param string $programId      プログラムID
     * @return string [L_電子帳簿納品明細書ログ].[処理ID]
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


        $shoriId = $this->insertPreviewLog($createDateTime, $programId, '');
        $this->insertPreviewCriteria($shoriId, $createDateTime, $criteriaList);
        return $shoriId;
    }

    /**
     * [L_電子帳簿納品明細書ログ] への登録処理。
     *
     *
     * @param string $createDateTime 作成日時
     * @param string $programId      プログラムID
     * @param string $fileName       ファイル名
     * @return string                [L_電子帳簿納品明細書ログ].[処理ID]
     * @throws AspitDatabaseException DBエラー発生時
     */
    private function insertPreviewLog(string $createDateTime, string $programId, string $fileName): string
    {
        //TODO:中身未実装（LPreviewLogDaoのinsertPreviewLogを参考）
        return "1";
    }

    /**
     * [L_電子帳簿納品明細書ログ_検索条件F] への登録処理。
     *
     *
     * @param string $shoriId        [L_電子帳簿納品明細書ログ].[処理ID]
     * @param string $createDateTime 作成日時
     * @param array  $criteriaList   [
     *                               'name'  => 検索条件名,
     *                               'value' => 検索条件値,
     *                               ]
     *                               を登録件数分格納した二次元配列
     * @throws AspitDatabaseException DBエラー発生時
     */
    private function insertPreviewCriteria(string $shoriId, string $createDateTime, array $criteriaList)
    {
        //TODO:中身未実装（LPreviewLogDaoのinsertPreviewCriteriaを参考）
    }

    /**
     * [L_電子帳簿納品明細書ログ]と[L_電子帳簿納品明細書ログ_検索条件F] の削除処理。
     *
     * TODO: 中身未実装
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

    //region loadHistoryLayerメソッドでの利用を想定したサンプルメソッド
    /**
     * [L_電子帳簿納品明細書ログ] の取得処理。
     *
     * TODO: 共通Daoは利用しないで実装する
     *
     * @param string $fcmode   FCMode
     * @param int    $keepDays 表示日数
     * @return array [L_電子帳簿納品明細書ログ]の２次元配列
     * @throws AspitDatabaseException DBエラー発生時
     */
    public function selectPreviewLog(string $fcmode, int $keepDays): array
    {
        $dao = new LPreviewLogDao($this->info);
        return $dao->selectListOfPreviewLog($fcmode, $this->programId, $keepDays);
    }

    /**
     * [L_電子帳簿検索実行履歴ログ] の取得処理（プレビュー実行履歴の検索条件の取得）。
     *
     * TODO: 共通Daoは利用しないで実装する
     *
     * @param string $fcmode   FCMode
     * @param int    $keepDays 表示日数
     * @return array ３次元配列（ [ 処理ID =>[L_電子帳簿検索実行履歴ログ]の２次元配列 ] という構造）
     * @throws AspitDatabaseException DBエラー発生時
     */
    public function selectPreviewCriteria(string $fcmode, int $keepDays): array
    {
        $dao = new LPreviewLogDao($this->info);
        return $dao->selectListOfPreviewCriteria($fcmode, $this->programId, $keepDays);
    }
    //endregion
}
