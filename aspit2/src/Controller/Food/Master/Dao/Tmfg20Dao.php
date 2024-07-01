<?php
/**
 * Aspit
 */
declare(strict_types=1);

namespace App\Controller\Food\Master\Dao;

//インポート
use App\Common\Dao\AspitStatementForBatch;
use App\Common\Dao\Food\BaseAspitFoodDao;
use App\Common\Dao\Food\LDownloadLogDao;
use App\Common\Dao\Food\LPreviewLogDao;
use App\Common\Dao\Food\ZBatchSqlDao;
use App\Common\Dao\ParameterInfoList;
use App\Common\Enum\Food\CodeMethod;
use App\Common\Enum\Food\EnableFilter;
use App\Common\Enum\Food\LStatusCode;
use App\Common\Enum\Food\TenpoKubun;
use App\Common\Enum\UserType;
use App\Common\Exception\AspitDatabaseException;
use App\Common\Exception\AspitDatabaseUnexpectedException;
use App\Common\Exception\AspitException;
use App\Common\Exception\AspitNoRecordException;
use App\Common\Item\AspitItem;
use App\Common\Item\PagingItem;
use App\Controller\Food\Api\Dao\ConfigurePdfDao;
use App\Controller\Food\Api\Dao\SelectboxDaibunruiDao;
use App\Controller\Food\Api\Dao\SelectboxFcOwnerTenpoDao;
use App\Controller\Food\Api\Dao\SelectboxShiiresakiDao;
use App\Controller\Food\Api\Dao\SelectboxTenpoDao;
use DateTimeImmutable;

/**
 * 「店舗価格マスタ」画面のDAOクラス。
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
 * @version  Rev 24.5.24  V2A9-984 店舗価格マスタの機能追加（s-1291） 新規作成 by 川上
 */
class Tmfg20Dao extends BaseAspitFoodDao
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
        $dao = new SelectboxTenpoDao($this->info);
        return $dao->selectExistList($criteria);
    }

    /**
     * FCｵｰﾅｰリストの存在チェック処理。
     *
     * @param array $criteria 検索条件
     * @return bool
     * @throws AspitException DBエラー発生時
     */
    public function selectExistFcOwnerList(array $criteria): bool
    {
        $dao = new SelectboxFcOwnerTenpoDao($this->info);
        return $dao->selectExistList($criteria);
    }

    /**
     * 仕入先リストの存在チェック処理。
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
     * 大分類リストの存在チェック処理。
     *
     * @param array $criteria 検索条件
     * @return bool
     * @throws AspitException DBエラー発生時
     */
    public function selectExistDaibunruiList(array $criteria): bool
    {
        $dao = new SelectboxDaibunruiDao($this->info);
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

    //region 明細表示（ワークテーブルの操作関連のサンプルメソッド群）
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
     * 明細データ取得処理（ページネーションあり）。
     *
     * @param PagingItem $pagingData  ページネーション用
     * @param array      $requestData リクエストデータ
     * @return PagingItem 検索結果
     * @throws AspitDatabaseException DBエラー発生時
     */
    public function selectSearchMeisai(PagingItem $pagingData, array $requestData): PagingItem
    {
        $aspitSession = $this->getAspitSession();
        $priceSettingTaniFlg = 0;
//TODO:SQL精査未実施
        //価格設定単位
        define("PRICE_SETTING_TANI_1", 1);  //--- FC
        define("PRICE_SETTING_TANI_2", 2);  //--- 店舗
        define("PRICE_SETTING_TANI_3", 3);  //--- FC＋仕入先
        define("PRICE_SETTING_TANI_4", 4); //--- 店舗＋仕入先
        define("PRICE_SETTING_TANI_5", 5);  //--- FC＋大分類
        define("PRICE_SETTING_TANI_6", 6);  //--- 店舗＋大分類
        define("PRICE_SETTING_TANI_7", 7);  //--- FC＋食材
        define("PRICE_SETTING_TANI_8", 8);  //--- 店舗＋食材
        define("PRICE_SETTING_TANI_9", 9);  //--- FC＋仕入先＋大分類
        define("PRICE_SETTING_TANI_10", 10); //--- 店舗＋仕入先＋大分類
        define("PRICE_SETTING_TANI_11", 11); //--- FC＋仕入先＋食材
        define("PRICE_SETTING_TANI_12", 12); //--- 店舗＋仕入先＋食材
        define("PRICE_SETTING_TANI_13", 13); //--- FC＋大分類＋食材
        define("PRICE_SETTING_TANI_14", 14); //--- 店舗＋大分類＋食材
        define("PRICE_SETTING_TANI_15", 15); //--- FC＋仕入先＋大分類＋食材
        define("PRICE_SETTING_TANI_16", 16); //--- 店舗＋仕入先＋大分類＋食材

        //■価格設定単位の判断
        switch ($requestData['priceSettingTani']) {
            case 1;
                if ($requestData['kensakuDisplay_daibunrui'] === '0' && $requestData['kensakuDisplay_shokuzai'] === '0') {
                    $priceSettingTaniFlg = PRICE_SETTING_TANI_1;        //--- FC
                } elseif ($requestData['kensakuDisplay_daibunrui'] === '1' && $requestData['kensakuDisplay_shokuzai'] === '0') {
                    $priceSettingTaniFlg = PRICE_SETTING_TANI_5;        //--- FC＋大分類
                } elseif ($requestData['kensakuDisplay_daibunrui'] === '0' && $requestData['kensakuDisplay_shokuzai'] === '1') {
                    $priceSettingTaniFlg = PRICE_SETTING_TANI_7;        //--- FC＋食材
                } elseif ($requestData['kensakuDisplay_daibunrui'] === '1' && $requestData['kensakuDisplay_shokuzai'] === '1') {
                    $priceSettingTaniFlg = PRICE_SETTING_TANI_13;      //--- FC＋大分類＋食材
                }
                break;
            case 2;
                if ($requestData['kensakuDisplay_daibunrui'] === '0' && $requestData['kensakuDisplay_shokuzai'] === '0') {
                    $priceSettingTaniFlg = PRICE_SETTING_TANI_3;        //--- FC＋仕入先
                } elseif ($requestData['kensakuDisplay_daibunrui'] === '1' && $requestData['kensakuDisplay_shokuzai'] === '0') {
                    $priceSettingTaniFlg = PRICE_SETTING_TANI_9;        //--- FC＋仕入先＋大分類
                } elseif ($requestData['kensakuDisplay_daibunrui'] === '0' && $requestData['kensakuDisplay_shokuzai'] === '1') {
                    $priceSettingTaniFlg = PRICE_SETTING_TANI_11;       //--- FC＋仕入先＋食材
                } elseif ($requestData['kensakuDisplay_daibunrui'] === '1' && $requestData['kensakuDisplay_shokuzai'] === '1') {
                    $priceSettingTaniFlg = PRICE_SETTING_TANI_15;       //--- FC＋仕入先＋大分類＋食材
                }
                break;
            case 3;
                if ($requestData['kensakuDisplay_daibunrui'] === '0' && $requestData['kensakuDisplay_shokuzai'] === '0') {
                    $priceSettingTaniFlg = PRICE_SETTING_TANI_2;        //--- 店舗
                } elseif ($requestData['kensakuDisplay_daibunrui'] === '1' && $requestData['kensakuDisplay_shokuzai'] === '0') {
                    $priceSettingTaniFlg = PRICE_SETTING_TANI_6;        //--- 店舗＋大分類
                } elseif ($requestData['kensakuDisplay_daibunrui'] === '0' && $requestData['kensakuDisplay_shokuzai'] === '1') {
                    $priceSettingTaniFlg = PRICE_SETTING_TANI_8;        //--- 店舗＋食材
                } elseif ($requestData['kensakuDisplay_daibunrui'] === '1' && $requestData['kensakuDisplay_shokuzai'] === '1') {
                    $priceSettingTaniFlg = PRICE_SETTING_TANI_14;       //--- 店舗＋大分類＋食材
                }
                break;
            case 4;
                if ($requestData['kensakuDisplay_daibunrui'] === '0' && $requestData['kensakuDisplay_shokuzai'] === '0') {
                    $priceSettingTaniFlg = PRICE_SETTING_TANI_4;        //--- 店舗＋仕入先
                } elseif ($requestData['kensakuDisplay_daibunrui'] === '1' && $requestData['kensakuDisplay_shokuzai'] === '0') {
                    $priceSettingTaniFlg = PRICE_SETTING_TANI_10;       //--- 店舗＋仕入先＋大分類
                } elseif ($requestData['kensakuDisplay_daibunrui'] === '0' && $requestData['kensakuDisplay_shokuzai'] === '1') {
                    $priceSettingTaniFlg = PRICE_SETTING_TANI_12;       //--- 店舗＋仕入先＋食材
                } elseif ($requestData['kensakuDisplay_daibunrui'] === '1' && $requestData['kensakuDisplay_shokuzai'] === '1') {
                    $priceSettingTaniFlg = PRICE_SETTING_TANI_16;       //--- 店舗＋仕入先＋大分類＋食材
                }
                break;
        }

        //TODO:■設定単位数（ASPの meisai.asp にあった）

        // 明細レコード取得用SQLの構築
        $meisai_select = "";
        $params = [];

        switch ($priceSettingTaniFlg) {
            case 1;                                 // FC
                $result = $this->createSqlMeisai_FCOwner($requestData);
                $sql_FC = $result['sql'];
                $params = array_merge($params, $result['params']);

                $meisai_select .= $sql_FC;

                $meisai_select .= ')';
                $meisai_select .= ' , NumberedRows AS ( ';
                $meisai_select .= ' SELECT * ';
                $meisai_select .= ' , ROW_NUMBER() OVER (ORDER BY [企業CD],[FCｵｰﾅｰ企業CD]) AS [行番号] ';
                $meisai_select .= ' FROM';
                $meisai_select .= ' unNumberedRows';
                break;
            case 2;                                // 店舗
                $result = $this->createSqlMeisai_Tenpo($requestData);
                $sql_Tenpo = $result['sql'];
                $params = array_merge($params, $result['params']);

                $meisai_select .= $sql_Tenpo;

                $meisai_select .= ')';
                $meisai_select .= ' , NumberedRows AS ( ';
                $meisai_select .= ' SELECT * ';
                $meisai_select .= ' , ROW_NUMBER() OVER (ORDER BY [企業CD],[店舗CD]) AS [行番号] ';
                $meisai_select .= ' FROM';
                $meisai_select .= ' unNumberedRows';
                break;
            case 3;                                 // FC＋仕入先
                $result = $this->createSqlMeisai_FCOwner($requestData);
                $sql_FC = $result['sql'];
                $params = array_merge($params, $result['params']);

                $result = $this->createSqlMeisai_Shiiresaki($requestData);
                $sql_Shiiresaki = $result['sql'];
                $params = array_merge($params, $result['params']);

                $meisai_select .= ' SELECT * FROM';
                $meisai_select .= ' ( ';

                $meisai_select .= $sql_FC;

                $meisai_select .= ' UNION ';

                $meisai_select .= $sql_Shiiresaki;

                $meisai_select .= ' ) WK_Meisai';
                $meisai_select .= ')';
                $meisai_select .= ' , NumberedRows AS ( ';
                $meisai_select .= ' SELECT * ';
                $meisai_select .= ' , ROW_NUMBER() OVER (ORDER BY [企業CD],[FCｵｰﾅｰ企業CD],[仕入先CD]) AS [行番号] ';
                $meisai_select .= ' FROM';
                $meisai_select .= ' unNumberedRows';
                break;
            case 4;                              // 店舗＋仕入先
                $result = $this->createSqlMeisai_Tenpo($requestData);
                $sql_Tenpo = $result['sql'];
                $params = array_merge($params, $result['params']);

                $result = $this->createSqlMeisai_Shiiresaki($requestData);
                $sql_Shiiresaki = $result['sql'];
                $params = array_merge($params, $result['params']);

                $meisai_select .= ' SELECT * FROM';
                $meisai_select .= ' ( ';

                $meisai_select .= $sql_Tenpo;

                $meisai_select .= ' UNION ';

                $meisai_select .= $sql_Shiiresaki;

                $meisai_select .= ' ) WK_Meisai';
                $meisai_select .= ')';
                $meisai_select .= ' , NumberedRows AS ( ';
                $meisai_select .= ' SELECT * ';
                $meisai_select .= ' , ROW_NUMBER() OVER (ORDER BY [企業CD],[店舗CD],[仕入先CD]) AS [行番号] ';
                $meisai_select .= ' FROM';
                $meisai_select .= ' unNumberedRows';
                break;
            case 5;     // FC＋大分類
                $result = $this->createSqlMeisai_FCOwner($requestData);
                $sql_FC = $result['sql'];
                $params = array_merge($params, $result['params']);

                $result = $this->createSqlMeisai_Daibunrui($requestData);
                $sql_Daibunrui = $result['sql'];
                $params = array_merge($params, $result['params']);

                $meisai_select .= ' SELECT * FROM';
                $meisai_select .= ' ( ';

                $meisai_select .= $sql_FC;

                $meisai_select .= ' UNION ';

                $meisai_select .= $sql_Daibunrui;

                $meisai_select .= ' ) WK_Meisai';
                $meisai_select .= ')';
                $meisai_select .= ' , NumberedRows AS ( ';
                $meisai_select .= ' SELECT * ';
                $meisai_select .= ' , ROW_NUMBER() OVER (ORDER BY [企業CD],[FCｵｰﾅｰ企業CD],[大分類CD]) AS [行番号] ';
                $meisai_select .= ' FROM';
                $meisai_select .= ' unNumberedRows';
                break;
            case 6;                                 // 店舗＋大分類
                $result = $this->createSqlMeisai_Tenpo($requestData);
                $sql_Tenpo = $result['sql'];
                $params = array_merge($params, $result['params']);

                $result = $this->createSqlMeisai_Daibunrui($requestData);
                $sql_Daibunrui = $result['sql'];
                $params = array_merge($params, $result['params']);

                $meisai_select .= ' SELECT * FROM';
                $meisai_select .= ' ( ';

                $meisai_select .= $sql_Tenpo;

                $meisai_select .= ' UNION ';

                $meisai_select .= $sql_Daibunrui;

                $meisai_select .= ' ) WK_Meisai';
                $meisai_select .= ')';
                $meisai_select .= ' , NumberedRows AS ( ';
                $meisai_select .= ' SELECT * ';
                $meisai_select .= ' , ROW_NUMBER() OVER (ORDER BY [企業CD],[店舗CD],[大分類CD]) AS [行番号] ';
                $meisai_select .= ' FROM';
                $meisai_select .= ' unNumberedRows';
                break;
            case 7;                                  // FC＋食材
                $result = $this->createSqlMeisai_FCOwner($requestData);
                $sql_FC = $result['sql'];
                $params = array_merge($params, $result['params']);

                $result = $this->createSqlMeisai_Shokuzai($requestData);
                $sql_Shokuzai = $result['sql'];
                $params = array_merge($params, $result['params']);

                $meisai_select .= ' SELECT * FROM';
                $meisai_select .= ' ( ';

                $meisai_select .= $sql_FC;

                $meisai_select .= ' UNION ';

                $meisai_select .= $sql_Shokuzai;

                $meisai_select .= ' ) WK_Meisai';
                $meisai_select .= ')';
                $meisai_select .= ' , NumberedRows AS ( ';
                $meisai_select .= ' SELECT * ';
                $meisai_select .= ' , ROW_NUMBER() OVER (ORDER BY [企業CD],[FCｵｰﾅｰ企業CD],[企業食材CD]) AS [行番号] ';
                $meisai_select .= ' FROM';
                $meisai_select .= ' unNumberedRows';
                break;
            case 8;                                  // 店舗＋食材
                $result = $this->createSqlMeisai_Tenpo($requestData);
                $sql_Tenpo = $result['sql'];
                $params = array_merge($params, $result['params']);

                $result = $this->createSqlMeisai_Shokuzai($requestData);
                $sql_Shokuzai = $result['sql'];
                $params = array_merge($params, $result['params']);

                $meisai_select .= ' SELECT * FROM';
                $meisai_select .= ' ( ';

                $meisai_select .= $sql_Tenpo;

                $meisai_select .= ' UNION ';

                $meisai_select .= $sql_Shokuzai;

                $meisai_select .= ' ) WK_Meisai';
                $meisai_select .= ')';
                $meisai_select .= ' , NumberedRows AS ( ';
                $meisai_select .= ' SELECT * ';
                $meisai_select .= ' , ROW_NUMBER() OVER (ORDER BY [企業CD],[店舗CD],[企業食材CD]) AS [行番号] ';
                $meisai_select .= ' FROM';
                $meisai_select .= ' unNumberedRows';
                break;
            case 9;                                 // FC＋仕入先＋大分類
                $result = $this->createSqlMeisai_FCOwner($requestData);
                $sql_FC = $result['sql'];
                $params = array_merge($params, $result['params']);

                $result = $this->createSqlMeisai_Shiiresaki($requestData);
                $sql_Shiiresaki = $result['sql'];
                $params = array_merge($params, $result['params']);

                $result = $this->createSqlMeisai_Daibunrui($requestData);
                $sql_Daibunrui = $result['sql'];
                $params = array_merge($params, $result['params']);

                $meisai_select .= ' SELECT * FROM';
                $meisai_select .= ' ( ';

                $meisai_select .= $sql_FC;

                $meisai_select .= ' UNION ';

                $meisai_select .= $sql_Shiiresaki;

                $meisai_select .= ' UNION ';

                $meisai_select .= $sql_Daibunrui;

                $meisai_select .= ' ) WK_Meisai';
                $meisai_select .= ')';
                $meisai_select .= ' , NumberedRows AS ( ';
                $meisai_select .= ' SELECT * ';
                $meisai_select .= ' , ROW_NUMBER() OVER (ORDER BY [企業CD],[FCｵｰﾅｰ企業CD],[仕入先CD],[大分類CD]) AS [行番号] ';
                $meisai_select .= ' FROM';
                $meisai_select .= ' unNumberedRows';
                break;
            case 10;                                 // 店舗＋仕入先＋大分類
                $result = $this->createSqlMeisai_Tenpo($requestData);
                $sql_Tenpo = $result['sql'];
                $params = array_merge($params, $result['params']);

                $result = $this->createSqlMeisai_Shiiresaki($requestData);
                $sql_Shiiresaki = $result['sql'];
                $params = array_merge($params, $result['params']);

                $result = $this->createSqlMeisai_Daibunrui($requestData);
                $sql_Daibunrui = $result['sql'];
                $params = array_merge($params, $result['params']);

                $meisai_select .= ' SELECT * FROM';
                $meisai_select .= ' ( ';

                $meisai_select .= $sql_Tenpo;

                $meisai_select .= ' UNION ';

                $meisai_select .= $sql_Shiiresaki;

                $meisai_select .= ' UNION ';

                $meisai_select .= $sql_Daibunrui;

                $meisai_select .= ' ) WK_Meisai';
                $meisai_select .= ')';
                $meisai_select .= ' , NumberedRows AS ( ';
                $meisai_select .= ' SELECT * ';
                $meisai_select .= ' , ROW_NUMBER() OVER (ORDER BY [企業CD],[店舗CD],[仕入先CD],[大分類CD]) AS [行番号] ';
                $meisai_select .= ' FROM';
                $meisai_select .= ' unNumberedRows';
                break;
            case 11;                                 // FC＋仕入先＋食材
                $result = $this->createSqlMeisai_FCOwner($requestData);
                $sql_FC = $result['sql'];
                $params = array_merge($params, $result['params']);

                $result = $this->createSqlMeisai_Shiiresaki($requestData);
                $sql_Shiiresaki = $result['sql'];
                $params = array_merge($params, $result['params']);

                $result = $this->createSqlMeisai_Shokuzai($requestData);
                $sql_Shokuzai = $result['sql'];
                $params = array_merge($params, $result['params']);

                $meisai_select .= ' SELECT * FROM';
                $meisai_select .= ' ( ';

                $meisai_select .= $sql_FC;

                $meisai_select .= ' UNION ';

                $meisai_select .= $sql_Shiiresaki;

                $meisai_select .= ' UNION ';

                $meisai_select .= $sql_Shokuzai;

                $meisai_select .= ' ) WK_Meisai';
                $meisai_select .= ')';
                $meisai_select .= ' , NumberedRows AS ( ';
                $meisai_select .= ' SELECT * ';
                $meisai_select .= ' , ROW_NUMBER() OVER (ORDER BY [企業CD],[FCｵｰﾅｰ企業CD],[仕入先CD],[企業食材CD]) AS [行番号] ';
                $meisai_select .= ' FROM';
                $meisai_select .= ' unNumberedRows';
                break;
            case 12;                                 // 店舗＋仕入先＋食材
                $result = $this->createSqlMeisai_Tenpo($requestData);
                $sql_Tenpo = $result['sql'];
                $params = array_merge($params, $result['params']);

                $result = $this->createSqlMeisai_Shiiresaki($requestData);
                $sql_Shiiresaki = $result['sql'];
                $params = array_merge($params, $result['params']);

                $result = $this->createSqlMeisai_Shokuzai($requestData);
                $sql_Shokuzai = $result['sql'];
                $params = array_merge($params, $result['params']);

                $meisai_select .= ' SELECT * FROM';
                $meisai_select .= ' ( ';

                $meisai_select .= $sql_Tenpo;

                $meisai_select .= ' UNION ';

                $meisai_select .= $sql_Shiiresaki;

                $meisai_select .= ' UNION ';

                $meisai_select .= $sql_Shokuzai;

                $meisai_select .= ' ) WK_Meisai';
                $meisai_select .= ')';
                $meisai_select .= ' , NumberedRows AS ( ';
                $meisai_select .= ' SELECT * ';
                $meisai_select .= ' , ROW_NUMBER() OVER (ORDER BY [企業CD],[店舗CD],[仕入先CD],[企業食材CD]) AS [行番号] ';
                $meisai_select .= ' FROM';
                $meisai_select .= ' unNumberedRows';
                break;
            case 13;                                // FC＋大分類＋食材
                $result = $this->createSqlMeisai_FCOwner($requestData);
                $sql_FC = $result['sql'];
                $params = array_merge($params, $result['params']);

                $result = $this->createSqlMeisai_Daibunrui($requestData);
                $sql_Daibunrui = $result['sql'];
                $params = array_merge($params, $result['params']);

                $result = $this->createSqlMeisai_Shokuzai($requestData);
                $sql_Shokuzai = $result['sql'];
                $params = array_merge($params, $result['params']);

                $meisai_select .= ' SELECT * FROM';
                $meisai_select .= ' ( ';

                $meisai_select .= $sql_FC;

                $meisai_select .= ' UNION ';

                $meisai_select .= $sql_Daibunrui;

                $meisai_select .= ' UNION ';

                $meisai_select .= $sql_Shokuzai;

                $meisai_select .= ' ) WK_Meisai';
                $meisai_select .= ')';
                $meisai_select .= ' , NumberedRows AS ( ';
                $meisai_select .= ' SELECT * ';
                $meisai_select .= ' , ROW_NUMBER() OVER (ORDER BY [企業CD],[FCｵｰﾅｰ企業CD],[大分類CD],[企業食材CD]) AS [行番号] ';
                $meisai_select .= ' FROM';
                $meisai_select .= ' unNumberedRows';
                break;
            case 14;                                 // 店舗＋大分類＋食材
                $result = $this->createSqlMeisai_Tenpo($requestData);
                $sql_Tenpo = $result['sql'];
                $params = array_merge($params, $result['params']);

                $result = $this->createSqlMeisai_Daibunrui($requestData);
                $sql_Daibunrui = $result['sql'];
                $params = array_merge($params, $result['params']);

                $result = $this->createSqlMeisai_Shokuzai($requestData);
                $sql_Shokuzai = $result['sql'];
                $params = array_merge($params, $result['params']);

                $meisai_select .= ' SELECT * FROM';
                $meisai_select .= ' ( ';

                $meisai_select .= $sql_Tenpo;

                $meisai_select .= ' UNION ';

                $meisai_select .= $sql_Daibunrui;

                $meisai_select .= ' UNION ';

                $meisai_select .= $sql_Shokuzai;

                $meisai_select .= ' ) WK_Meisai';
                $meisai_select .= ')';
                $meisai_select .= ' , NumberedRows AS ( ';
                $meisai_select .= ' SELECT * ';
                $meisai_select .= ' , ROW_NUMBER() OVER (ORDER BY [企業CD],[店舗CD],[大分類CD],[企業食材CD]) AS [行番号] ';
                $meisai_select .= ' FROM';
                $meisai_select .= ' unNumberedRows';
                break;
            case 15;                                // FC＋仕入先＋大分類＋食材
                $result = $this->createSqlMeisai_FCOwner($requestData);
                $sql_FC = $result['sql'];
                $params = array_merge($params, $result['params']);

                $result = $this->createSqlMeisai_Shiiresaki($requestData);
                $sql_Shiiresaki = $result['sql'];
                $params = array_merge($params, $result['params']);

                $result = $this->createSqlMeisai_Daibunrui($requestData);
                $sql_Daibunrui = $result['sql'];
                $params = array_merge($params, $result['params']);

                $result = $this->createSqlMeisai_Shokuzai($requestData);
                $sql_Shokuzai = $result['sql'];
                $params = array_merge($params, $result['params']);

                $meisai_select .= ' SELECT * FROM';
                $meisai_select .= ' ( ';

                $meisai_select .= $sql_FC;

                $meisai_select .= ' UNION ';

                $meisai_select .= $sql_Shiiresaki;

                $meisai_select .= ' UNION ';

                $meisai_select .= $sql_Daibunrui;

                $meisai_select .= ' UNION ';

                $meisai_select .= $sql_Shokuzai;

                $meisai_select .= ' ) WK_Meisai';
                $meisai_select .= ')';
                $meisai_select .= ' , NumberedRows AS ( ';
                $meisai_select .= ' SELECT * ';
                $meisai_select .= ' , ROW_NUMBER() OVER (ORDER BY [企業CD],[FCｵｰﾅｰ企業CD],[仕入先CD],[大分類CD],[企業食材CD]) AS [行番号] ';
                $meisai_select .= ' FROM';
                $meisai_select .= ' unNumberedRows';
                break;
            case 16;                                 // 店舗＋仕入先＋大分類＋食材
                $result = $this->createSqlMeisai_Tenpo($requestData);
                $sql_Tenpo = $result['sql'];
                $params = array_merge($params, $result['params']);

                $result = $this->createSqlMeisai_Shiiresaki($requestData);
                $sql_Shiiresaki = $result['sql'];
                $params = array_merge($params, $result['params']);

                $result = $this->createSqlMeisai_Daibunrui($requestData);
                $sql_Daibunrui = $result['sql'];
                $params = array_merge($params, $result['params']);

                $result = $this->createSqlMeisai_Shokuzai($requestData);
                $sql_Shokuzai = $result['sql'];
                $params = array_merge($params, $result['params']);

                $meisai_select .= ' SELECT * FROM';
                $meisai_select .= ' ( ';

                $meisai_select .= $sql_Tenpo;

                $meisai_select .= ' UNION ';

                $meisai_select .= $sql_Shiiresaki;

                $meisai_select .= ' UNION ';

                $meisai_select .= $sql_Daibunrui;

                $meisai_select .= ' UNION ';

                $meisai_select .= $sql_Shokuzai;

                $meisai_select .= ' ) WK_Meisai';
                $meisai_select .= ')';
                $meisai_select .= ' , NumberedRows AS ( ';
                $meisai_select .= ' SELECT * ';
                $meisai_select .= ' , ROW_NUMBER() OVER (ORDER BY [企業CD],[店舗CD],[仕入先CD],[大分類CD],[企業食材CD]) AS [行番号] ';
                $meisai_select .= ' FROM';
                $meisai_select .= ' unNumberedRows';
                break;
        }
        //SQL構築(件数取得)
        $sql = <<<PARTS
WITH unNumberedRows AS (
 __MEISAI_SELECT__
 )
 SELECT count(*)
 FROM NumberedRows
PARTS;
        $sql = str_replace('__MEISAI_SELECT__', $meisai_select, $sql);
        $priceSettingTaniFlg_FCOwner = [1, 3, 5, 7, 9, 11, 13, 15];
        //プリペアドステートメント
        $stmt = $this->prepare($sql);

        foreach ($params as $key => $value) {
            if ($value['type'] === 'int') {
                $stmt->bindIntValue($key, $value['value']);
            } elseif ($value['type'] === 'like') {
                $value['value'] = $this->formatToFuzzySearch($value['value']);
                $stmt->bindStrValue($key, $value['value']);
            } else {
                $stmt->bindStrValue($key, $value['value']);
            }
        }

        if (in_array($priceSettingTaniFlg, $priceSettingTaniFlg_FCOwner)) {
            //TODO:createSqlMeisai_FCOwnerの分
            $this->bindSelectedTenpoValue($stmt, $requestData['fcmode'], TenpoKubun::TENPO, $requestData['baseDate'], 'prefix');
        }

        try {
            //集約結果取得
            $pagingData->total = $stmt->selectCaluculateFirst();
        } catch (AspitNoRecordException $e) {
            throw new AspitDatabaseUnexpectedException();
        }
        if ($pagingData->total === 0) {
            return $pagingData;
        } elseif ($pagingData->total > 1000) {
            return $pagingData;
        }


        //SQL構築(表示用リスト取得)
        $sql = 'WITH unNumberedRows AS (';
        $sql .= ' __MEISAI_SELECT__';
        $sql .= ' )';
        $sql .= ' SELECT * ';
        $sql .= ' FROM NumberedRows ';
        $sql .= ' WHERE [行番号] BETWEEN :rowNumberFrom AND :rowNumberTo ';
        $sql .= ' ORDER BY [行番号] ';

        $sql = str_replace('__MEISAI_SELECT__', $meisai_select, $sql);

        //プリペアドステートメント
        $stmt = $this->prepare($sql);

        foreach ($params as $key => $value) {
            if ($value['type'] === 'int') {
                $stmt->bindIntValue($key, $value['value']);
            } elseif ($value['type'] === 'like') {
                $value['value'] = $this->formatToFuzzySearch($value['value']);
                $stmt->bindStrValue($key, $value['value']);
            } else {
                $stmt->bindStrValue($key, $value['value']);
            }
        }
        if (in_array($priceSettingTaniFlg, $priceSettingTaniFlg_FCOwner)) {
            //TODO:createSqlMeisai_FCOwnerの分
            $this->bindSelectedTenpoValue($stmt, $requestData['fcmode'], TenpoKubun::TENPO, $requestData['baseDate'], 'prefix');
        }

        $stmt->bindIntValue('rowNumberFrom', $pagingData->rowNumberFrom());
        $stmt->bindIntValue('rowNumberTo', $pagingData->rowNumberTo());
        //複数項目取得
        $data = $stmt->selectArrayData();


        $pagingData->data = $data;

        return $pagingData;
    }

    /**
     * 明細取得用SQL作成(価格設定) ◆FC単位◆
     *
     *
     * @param array $criteria
     * @return array 明細取得用SQL,パラメーター
     */
    private function createSqlMeisai_FCOwner(array $criteria): array
    {
        $params = [];

        $sql_FC = ' SELECT TOP 1001'; //TODO & (Cint(P_CON_MEISAI_MAX_COUNT) + 1)
        $sql_FC .= '     1 AS 単位NO';
        $sql_FC .= '     ,WK_マスタ.企業CD';
        $sql_FC .= '     ,WK_マスタ.FCｵｰﾅｰ企業CD';
        $sql_FC .= '     ,Null AS 仕入先CD';
        $sql_FC .= '     ,Null AS 大分類CD';
        $sql_FC .= '     ,Null AS 企業食材CD';
        $sql_FC .= '     ,WK_マスタ.企業略称 AS 名称';
        $sql_FC .= "     ,'' AS 規格";
        $sql_FC .= '     , NULL AS マスタ単価';
        $sql_FC .= '     , NULL AS 新単価開始日';
        $sql_FC .= '     , NULL AS 新マスタ単価';
        $sql_FC .= '     ,現情報.UP率 AS 現_UP率';
        $sql_FC .= '     ,現情報.UP額 AS 現_UP額';
        $sql_FC .= '     ,Null AS 現_適用後単価';
        $sql_FC .= '     ,新情報.開始日 AS 新_開始日';
        $sql_FC .= '     ,新情報.UP率 AS 新_UP率';
        $sql_FC .= '     ,新情報.UP額 AS 新_UP額';
        $sql_FC .= '     ,Null AS 新_適用後単価';
        $sql_FC .= '     ,WK_マスタ.企業略称 AS FC_店舗名';
        $sql_FC .= "     ,'' AS 仕入先名";
        $sql_FC .= "     ,'' AS 大分類名";

        //***** FROM *****
        $sql_FC .= ' FROM';
        $sql_FC .= ' (';
        $sql_FC .= '     SELECT';
        $sql_FC .= '         M_店舗.企業CD';
        $sql_FC .= '         ,M_店舗.店舗CD';
        $sql_FC .= '         ,M_店舗.FCｵｰﾅｰ企業CD';
        $sql_FC .= '         ,M_企業.企業略称';
        $sql_FC .= '         ,M_店舗.FC区分';
        $sql_FC .= '     FROM';
        $sql_FC .= '     (';
        $sql_FC .= $this->getSelectedTenpoSubQuery($criteria['fcmode'], TenpoKubun::TENPO, $criteria['baseDate'], 'prefix');
        $sql_FC .= '     ) WK_選択店舗';
        $sql_FC .= '     LEFT JOIN';
        $sql_FC .= '     M_店舗';
        $sql_FC .= '     ON';
        $sql_FC .= '         WK_選択店舗.企業CD = M_店舗.企業CD';
        $sql_FC .= '     AND WK_選択店舗.店舗CD = M_店舗.店舗CD';
        $sql_FC .= '     LEFT JOIN';
        $sql_FC .= '     M_企業';
        $sql_FC .= '     ON';
        $sql_FC .= '         M_店舗.FCｵｰﾅｰ企業CD = M_企業.企業CD';
        $sql_FC .= ' )';
        $sql_FC .= ' WK_マスタ';

        //***** JOIN 現情報 *****
        $sql_FC .= '   LEFT JOIN';
        $sql_FC .= '        M_店舗仕入単価設定 現情報';
        $sql_FC .= '     ON WK_マスタ.企業CD = 現情報.企業CD';
        $sql_FC .= '    AND WK_マスタ.FCｵｰﾅｰ企業CD = 現情報.FCｵｰﾅｰ企業CD';
        $sql_FC .= '    AND 現情報.店舗CD = 0';
        $sql_FC .= '    AND 現情報.仕入先CD = 0';
        $sql_FC .= '    AND 現情報.大分類CD = 0';
        $sql_FC .= "    AND 現情報.企業食材CD = '' ";
        $sql_FC .= "    AND 現情報.開始日 = '0000/00/00'";

        //***** JOIN 新情報 *****
        $sql_FC .= '   LEFT JOIN';
        $sql_FC .= '        M_店舗仕入単価設定 新情報';
        $sql_FC .= '     ON WK_マスタ.企業CD = 新情報.企業CD';
        $sql_FC .= '    AND WK_マスタ.FCｵｰﾅｰ企業CD = 新情報.FCｵｰﾅｰ企業CD';
        $sql_FC .= '    AND 新情報.店舗CD = 0';
        $sql_FC .= '    AND 新情報.仕入先CD = 0';
        $sql_FC .= '    AND 新情報.大分類CD = 0';
        $sql_FC .= "    AND 新情報.企業食材CD = '' ";
        $sql_FC .= "    AND 新情報.開始日 <> '0000/00/00'";

        //***** WHERE *****
        $sql_FC .= ' WHERE';
        $sql_FC .= '         WK_マスタ.企業CD = :kigyoCodeForFcOwner';
        $params['kigyoCodeForFcOwner'] = ['type' => 'int', 'value' => $this->getAspitSession()->workComCode()];

        $sql_FC .= '     AND WK_マスタ.FCｵｰﾅｰ企業CD > 0';
        if ($criteria['fcOwner'][0] <> '0') {
            $parameterList = [];
            $i = 0;
            foreach ($criteria['fcOwner'] as $item) {
                $suffix = sprintf('%04d', $i);
                $parameterList[] = ':fcOwnerForFcOwner_' . $suffix;
                $params['fcOwnerForFcOwner_' . $suffix] = ['type' => 'int', 'value' => (int)$item];
                $i++;
            }
            $sql_FC .= ' AND WK_マスタ.FCｵｰﾅｰ企業CD IN (' . implode(',', $parameterList) . ')';
        }
        $sql_FC .= '     AND WK_マスタ.FC区分 = 1';
        // 価格設定
        switch ($criteria['priceSettingExists']) {
            case '9';  // 全て
                break;
            case '0';  // 未設定
                $sql_FC .= '         AND 現情報.企業CD Is Null';
                break;
            case '1';  // 設定済
                $sql_FC .= '         AND 現情報.企業CD Is Not Null';
                break;
        }

        //***** GROUP BY *****
        $sql_FC .= ' GROUP BY';
        $sql_FC .= '     WK_マスタ.企業CD';
        $sql_FC .= '     ,WK_マスタ.FCｵｰﾅｰ企業CD';
        $sql_FC .= '     ,WK_マスタ.企業略称';
        $sql_FC .= '     ,現情報.UP率';
        $sql_FC .= '     ,現情報.UP額';
        $sql_FC .= '     ,新情報.開始日';
        $sql_FC .= '     ,新情報.UP率';
        $sql_FC .= '     ,新情報.UP額';
        $sql_FC .= '     ,WK_マスタ.企業略称';

        return ['sql' => $sql_FC, 'params' => $params];
    }

    /**
     * 明細取得用SQL作成(価格設定) ◆店舗単位◆
     *
     *
     * @param array $criteria
     * @return array 明細取得用SQL,パラメーター
     */
    private function createSqlMeisai_Tenpo(array $criteria): array
    {
        $params = [];

        $sql_Tenpo = ' SELECT TOP 1001'; //TODO: & (Cint(P_CON_MEISAI_MAX_COUNT) + 1)
        $sql_Tenpo .= '        2 AS 単位NO';
        $sql_Tenpo .= '      , M_店舗.企業CD';
        $sql_Tenpo .= '      , M_店舗.店舗CD';
        $sql_Tenpo .= '      , NULL AS 仕入先CD';
        $sql_Tenpo .= '      , NULL AS 大分類CD';
        $sql_Tenpo .= '      , NULL AS 企業食材CD';
        $sql_Tenpo .= '      , M_店舗.店舗名称 AS 名称';
        $sql_Tenpo .= "      , '' AS 規格";
        $sql_Tenpo .= '      , NULL AS マスタ単価';
        $sql_Tenpo .= '      , NULL AS 新単価開始日';
        $sql_Tenpo .= '      , NULL AS 新マスタ単価';
        $sql_Tenpo .= '      , 現情報.UP率 AS 現_UP率';
        $sql_Tenpo .= '      , 現情報.UP額 AS 現_UP額';
        $sql_Tenpo .= '      , NULL AS 現_適用後単価';
        $sql_Tenpo .= '      , 新情報.開始日 AS 新_開始日';
        $sql_Tenpo .= '      , 新情報.UP率 AS 新_UP率';
        $sql_Tenpo .= '      , 新情報.UP額 AS 新_UP額';
        $sql_Tenpo .= '      , NULL AS 新_適用後単価';
        $sql_Tenpo .= '      , M_店舗.店舗名称 AS FC_店舗名';
        $sql_Tenpo .= "      , '' AS 仕入先名称";
        $sql_Tenpo .= "      , '' AS 大分類名称";

        //***** FROM *****
        $sql_Tenpo .= '   FROM M_店舗';

        //***** JOIN 現情報 *****
        $sql_Tenpo .= '   LEFT JOIN';
        $sql_Tenpo .= '        M_店舗仕入単価設定 現情報';
        $sql_Tenpo .= '     ON M_店舗.企業CD = 現情報.企業CD';
        $sql_Tenpo .= '    AND M_店舗.店舗CD = 現情報.店舗CD';
        $sql_Tenpo .= '    AND 現情報.FCｵｰﾅｰ企業CD = 0';
        $sql_Tenpo .= '    AND 現情報.仕入先CD = 0';
        $sql_Tenpo .= '    AND 現情報.大分類CD = 0';
        $sql_Tenpo .= "    AND 現情報.企業食材CD = ''";
        $sql_Tenpo .= "    AND 現情報.開始日 = '0000/00/00'";

        //***** JOIN 新情報 *****
        $sql_Tenpo .= '   LEFT JOIN';
        $sql_Tenpo .= '        M_店舗仕入単価設定 新情報';
        $sql_Tenpo .= '     ON M_店舗.企業CD = 新情報.企業CD';
        $sql_Tenpo .= '    AND M_店舗.店舗CD = 新情報.店舗CD';
        $sql_Tenpo .= '    AND 新情報.FCｵｰﾅｰ企業CD = 0';
        $sql_Tenpo .= '    AND 新情報.仕入先CD = 0';
        $sql_Tenpo .= '    AND 新情報.大分類CD = 0';
        $sql_Tenpo .= "    AND 新情報.企業食材CD = '' ";
        $sql_Tenpo .= "    AND 新情報.開始日 <> '0000/00/00'";

        //***** WHERE *****
        $sql_Tenpo .= ' WHERE';
        $sql_Tenpo .= '         M_店舗.企業CD = :kigyoCodeForTenpo';
        $params['kigyoCodeForTenpo'] = ['type' => 'int', 'value' => $this->getAspitSession()->workComCode()];
        if ($criteria['tenpo'][0] <> '0') {
            $parameterList = [];
            $i = 0;
            foreach ($criteria['tenpo'] as $item) {
                $suffix = sprintf('%04d', $i);
                $parameterList[] = ':tenpoCodeForTenpo_' . $suffix;
                $params['tenpoCodeForTenpo_' . $suffix] = ['type' => 'int', 'value' => (int)$item];
                $i++;
            }
            $sql_Tenpo .= ' AND M_店舗.店舗CD IN (' . implode(',', $parameterList) . ')';
        }
        $sql_Tenpo .= '     AND M_店舗.FC区分 = 1';
        //--- 価格設定
        switch ($criteria['priceSettingExists']) {
            case '9';  //--- 全て
                break;
            case '0';  //--- 未設定
                $sql_Tenpo .= '         AND 現情報.企業CD Is Null';
                break;
            case '1';  //--- 設定済
                $sql_Tenpo .= '         AND 現情報.企業CD Is Not Null';
                break;
        }

        //***** GROUP BY *****
        $sql_Tenpo .= ' GROUP BY';
        $sql_Tenpo .= '        M_店舗.企業CD';
        $sql_Tenpo .= '      , M_店舗.店舗CD';
        $sql_Tenpo .= '      , M_店舗.店舗名称';
        $sql_Tenpo .= '      , 現情報.UP率';
        $sql_Tenpo .= '      , 現情報.UP額';
        $sql_Tenpo .= '      , 新情報.開始日';
        $sql_Tenpo .= '      , 新情報.UP率';
        $sql_Tenpo .= '      , 新情報.UP額';
        $sql_Tenpo .= '      , M_店舗.店舗名称';


        return ['sql' => $sql_Tenpo, 'params' => $params];
    }

    /**
     * 明細取得用SQL作成(価格設定) ◆仕入単位◆
     *
     *
     * @param array $criteria
     * @return array 明細取得用SQL,パラメーター
     */
    private function createSqlMeisai_Shiiresaki(array $criteria): array
    {
        $params = [];

        $sql_Shiiresaki = ' SELECT TOP 1001'; //TODO :& (Cint(P_CON_MEISAI_MAX_COUNT) + 1)
        $sql_Shiiresaki .= '     3 AS 単位NO';
        $sql_Shiiresaki .= '     ,M_店舗.企業CD';
        //--- FC/店舗
        if ($criteria['priceSettingTani'] < 3) {
            $sql_Shiiresaki .= ' ,M_店舗.FCｵｰﾅｰ企業CD';
        } else {
            $sql_Shiiresaki .= ' ,M_店舗.店舗CD';
        }
        $sql_Shiiresaki .= '     ,M_企業仕入先.仕入先CD';
        $sql_Shiiresaki .= '     ,Null AS 大分類CD';
        $sql_Shiiresaki .= '     ,Null AS 企業食材CD';
        $sql_Shiiresaki .= '     ,M_企業仕入先.仕入先略称 AS 名称';
        $sql_Shiiresaki .= "     ,'' AS 規格";
        $sql_Shiiresaki .= '     , NULL AS マスタ単価';
        $sql_Shiiresaki .= '     , NULL AS 新単価開始日';
        $sql_Shiiresaki .= '     , NULL AS 新マスタ単価';
        $sql_Shiiresaki .= '     ,現情報.UP率 AS 現_UP率';
        $sql_Shiiresaki .= '     ,現情報.UP額 AS 現_UP額';
        $sql_Shiiresaki .= '     ,Null AS 現_適用後単価';
        $sql_Shiiresaki .= '     ,新情報.開始日 AS 新_開始日';
        $sql_Shiiresaki .= '     ,新情報.UP率 AS 新_UP率';
        $sql_Shiiresaki .= '     ,新情報.UP額 AS 新_UP額';
        $sql_Shiiresaki .= '     ,Null AS 新_適用後単価';
        //--- FC/店舗
        if ($criteria['priceSettingTani'] < 3) {
            $sql_Shiiresaki .= ' ,M_企業.企業略称 AS FC_店舗名';
        } else {
            $sql_Shiiresaki .= ' ,M_店舗.店舗名称 AS FC_店舗名';
        }
        $sql_Shiiresaki .= '     ,M_企業仕入先.仕入先略称 AS 仕入先名';
        $sql_Shiiresaki .= "     ,'' AS 大分類名";

        //***** FROM *****
        $sql_Shiiresaki .= ' FROM M_企業仕入先';

        //***** JOIN *****
        $sql_Shiiresaki .= ' LEFT JOIN';
        $sql_Shiiresaki .= '    M_店舗';
        $sql_Shiiresaki .= ' ON M_店舗.企業CD = M_企業仕入先.企業CD';
        //--- FC/店舗
        if ($criteria['priceSettingTani'] < 3) {
            $sql_Shiiresaki .= ' LEFT JOIN';
            $sql_Shiiresaki .= ' M_企業';
            $sql_Shiiresaki .= ' ON';
            $sql_Shiiresaki .= '     M_店舗.FCｵｰﾅｰ企業CD = M_企業.企業CD';
        }
        $sql_Shiiresaki .= ' LEFT JOIN';
        $sql_Shiiresaki .= '    M_店舗仕入先選択';
        $sql_Shiiresaki .= ' ON M_店舗.企業CD = M_店舗仕入先選択.企業CD';
        $sql_Shiiresaki .= ' AND M_店舗.店舗CD = M_店舗仕入先選択.店舗CD';
        $sql_Shiiresaki .= ' AND M_企業仕入先.仕入先CD = M_店舗仕入先選択.仕入先CD';

        //***** JOIN 現情報 *****
        $sql_Shiiresaki .= ' LEFT JOIN';
        $sql_Shiiresaki .= '    M_店舗仕入単価設定 現情報';
        $sql_Shiiresaki .= ' ON M_店舗.企業CD = 現情報.企業CD';
        //--- FC/店舗
        if ($criteria['priceSettingTani'] < 3) {
            $sql_Shiiresaki .= ' AND M_店舗.FCｵｰﾅｰ企業CD = 現情報.FCｵｰﾅｰ企業CD';
            $sql_Shiiresaki .= ' AND 現情報.店舗CD = 0';
        } else {
            $sql_Shiiresaki .= ' AND 現情報.FCｵｰﾅｰ企業CD = 0';
            $sql_Shiiresaki .= ' AND M_店舗.店舗CD = 現情報.店舗CD';
        }
        $sql_Shiiresaki .= ' AND M_企業仕入先.仕入先CD = 現情報.仕入先CD';
        $sql_Shiiresaki .= ' AND 現情報.大分類CD = 0';
        $sql_Shiiresaki .= " AND 現情報.企業食材CD = '' ";
        $sql_Shiiresaki .= " AND 現情報.開始日 = '0000/00/00'";

        //***** JOIN 新情報 *****
        $sql_Shiiresaki .= ' LEFT JOIN';
        $sql_Shiiresaki .= '    M_店舗仕入単価設定 新情報';
        $sql_Shiiresaki .= ' ON M_店舗.企業CD = 新情報.企業CD';

        //--- FC/店舗
        if ($criteria['priceSettingTani'] < 3) {
            $sql_Shiiresaki .= ' AND M_店舗.FCｵｰﾅｰ企業CD = 現情報.FCｵｰﾅｰ企業CD';
            $sql_Shiiresaki .= ' AND 現情報.店舗CD = 0';
        } else {
            $sql_Shiiresaki .= ' AND 現情報.FCｵｰﾅｰ企業CD = 0';
            $sql_Shiiresaki .= ' AND M_店舗.店舗CD = 現情報.店舗CD';
        }
        $sql_Shiiresaki .= ' AND M_企業仕入先.仕入先CD = 新情報.仕入先CD';
        $sql_Shiiresaki .= ' AND 新情報.大分類CD = 0';
        $sql_Shiiresaki .= " AND 新情報.企業食材CD = '' ";
        $sql_Shiiresaki .= " AND 新情報.開始日 <> '0000/00/00'";

        //***** WHERE *****
        $sql_Shiiresaki .= ' WHERE';
        $sql_Shiiresaki .= '         M_店舗.企業CD = :kigyoCodeForShiire';
        $params['kigyoCodeForShiire'] = ['type' => 'int', 'value' => $this->getAspitSession()->workComCode()];
        $sql_Shiiresaki .= '     AND M_店舗.FC区分 = 1';
        if ($criteria['priceSettingTani'] < 3) {
            //--- FCｵｰﾅｰ選択
            $sql_Shiiresaki .= ' AND M_店舗.FCｵｰﾅｰ企業CD > 0';
            if ($criteria['fcOwner'][0] <> '0') {
                $parameterList = [];
                $i = 0;
                foreach ($criteria['fcOwner'] as $item) {
                    $suffix = sprintf('%04d', $i);
                    $parameterList[] = ':fcOwnerForShiire_' . $suffix;
                    $params['fcOwnerForShiire_' . $suffix] = ['type' => 'int', 'value' => (int)$item];
                    $i++;
                }
                $sql_Shiiresaki .= ' AND M_店舗.FCｵｰﾅｰ企業CD IN (' . implode(',', $parameterList) . ')';
            }
        } else {
            //--- 店舗選択
            if ($criteria['tenpo'][0] <> '0') {
                $parameterList = [];
                $i = 0;
                foreach ($criteria['tenpo'] as $item) {
                    $suffix = sprintf('%04d', $i);
                    $parameterList[] = ':tenpoCodeForShiire_' . $suffix;
                    $params['tenpoCodeForShiire_' . $suffix] = ['type' => 'int', 'value' => (int)$item];
                    $i++;
                }
                $sql_Shiiresaki .= ' AND M_店舗.店舗CD IN (' . implode(',', $parameterList) . ')';
            }
        }
        //--- 仕入先選択
        if ($criteria['shiiresaki'] <> '0') {
            $sql_Shiiresaki .= ' AND M_企業仕入先.仕入先CD = :shiiresakiCodeForShiire';
            $params['shiiresakiCodeForShiire'] = ['type' => 'int', 'value' => $criteria['shiiresaki']];
        }
        //--- 検索条件「取扱終了」　含まない場合の条件
        if ($criteria['handingEnd'] <> 1) {
            $sql_Shiiresaki .= ' AND (M_店舗仕入先選択.取引終了日 IS NULL';
            $sql_Shiiresaki .= '      OR M_店舗仕入先選択.取引終了日 >= :sysDateForShiire)';
            $params['sysDateForShiire'] = ['type' => 'string', 'value' => $criteria['baseDate']];
        }
        //--- 価格設定
        switch ($criteria['priceSettingExists']) {
            case '9';  //--- 全て
                break;
            case '0';  //--- 未設定
                $sql_Shiiresaki .= '         AND 現情報.企業CD Is Null';
                break;
            case '1';  //--- 設定済
                $sql_Shiiresaki .= '         AND 現情報.企業CD Is Not Null';
                break;
        }

        //***** GROUP BY *****
        $sql_Shiiresaki .= ' GROUP BY';
        $sql_Shiiresaki .= '     M_店舗.企業CD';
        //--- FC/店舗
        if ($criteria['priceSettingTani'] < 3) {
            $sql_Shiiresaki .= ' ,M_店舗.FCｵｰﾅｰ企業CD';
        } else {
            $sql_Shiiresaki .= ' ,M_店舗.店舗CD';
        }
        $sql_Shiiresaki .= '     ,M_企業仕入先.仕入先CD';
        $sql_Shiiresaki .= '     ,M_企業仕入先.仕入先略称';
        $sql_Shiiresaki .= '     ,現情報.UP率';
        $sql_Shiiresaki .= '     ,現情報.UP額';
        $sql_Shiiresaki .= '     ,新情報.開始日';
        $sql_Shiiresaki .= '     ,新情報.UP率';
        $sql_Shiiresaki .= '     ,新情報.UP額';
        //--- FC/店舗
        if ($criteria['priceSettingTani'] < 3) {
            $sql_Shiiresaki .= ' ,M_企業.企業略称';
        } else {
            $sql_Shiiresaki .= ' ,M_店舗.店舗名称';
        }
        $sql_Shiiresaki .= '     ,M_企業仕入先.仕入先略称';

        return ['sql' => $sql_Shiiresaki, 'params' => $params];
    }

    /**
     * 明細取得用SQL作成(価格設定) ◆大分類単位◆
     *
     *
     * @param array $criteria
     * @return array 明細取得用SQL,パラメーター
     */
    private function createSqlMeisai_Daibunrui(array $criteria): array
    {
        $params = [];

        $sql_Daibunrui = 'SELECT TOP 1001'; //TODO :& (Cint(P_CON_MEISAI_MAX_COUNT) + 1)
        $sql_Daibunrui .= '    4 AS 単位NO';
        $sql_Daibunrui .= '    ,M_店舗.企業CD';
        //--- FC/店舗
        if ($criteria['priceSettingTani'] < 3) {
            $sql_Daibunrui .= ',M_店舗.FCｵｰﾅｰ企業CD';
        } else {
            $sql_Daibunrui .= ',M_店舗.店舗CD';
        }
        //--- 仕入先も単位指定の場合
        if (($criteria['priceSettingTani'] % 2) === 0) {
            $sql_Daibunrui .= '    ,M_企業仕入先.仕入先CD';
        } else {
            $sql_Daibunrui .= '    ,Null AS 仕入先CD';
        }
        $sql_Daibunrui .= '    ,M_大分類.大分類CD';
        $sql_Daibunrui .= '    ,Null AS 企業食材CD';
        $sql_Daibunrui .= '    ,M_大分類.大分類名称';
        $sql_Daibunrui .= "    ,'' AS 規格";
        $sql_Daibunrui .= '    , NULL AS マスタ単価';
        $sql_Daibunrui .= '    , NULL AS 新単価開始日';
        $sql_Daibunrui .= '    , NULL AS 新マスタ単価';
        $sql_Daibunrui .= '    ,現情報.UP率 AS 現_UP率';
        $sql_Daibunrui .= '    ,現情報.UP額 AS 現_UP額';
        $sql_Daibunrui .= '    ,Null AS 現_適用後単価';
        $sql_Daibunrui .= '    ,新情報.開始日 AS 新_開始日';
        $sql_Daibunrui .= '    ,新情報.UP率 AS 新_UP率';
        $sql_Daibunrui .= '    ,新情報.UP額 AS 新_UP額';
        $sql_Daibunrui .= '    ,Null AS 新_適用後単価';
        //--- FC/店舗
        if ($criteria['priceSettingTani'] < 3) {
            $sql_Daibunrui .= ',M_企業.企業略称 AS FC_店舗名';
        } else {
            $sql_Daibunrui .= ',M_店舗.店舗名称 AS FC_店舗名';
        }
        //--- 仕入先も単位指定の場合
        if (($criteria['priceSettingTani'] % 2) === 0) {
            $sql_Daibunrui .= ',M_企業仕入先.仕入先略称 AS 仕入先名';
        } else {
            $sql_Daibunrui .= ",'' AS 仕入先名";
        }
        $sql_Daibunrui .= '    ,M_大分類.大分類名称 AS 大分類名';

        //***** FROM *****
        $sql_Daibunrui .= ' FROM M_大分類';

        //***** JOIN *****
        $sql_Daibunrui .= ' LEFT JOIN';
        $sql_Daibunrui .= '   M_店舗';
        $sql_Daibunrui .= ' ON M_店舗.企業CD = M_大分類.企業CD';
        //--- FC/店舗
        if ($criteria['priceSettingTani'] < 3) {
            $sql_Daibunrui .= ' LEFT JOIN';
            $sql_Daibunrui .= ' M_企業';
            $sql_Daibunrui .= ' ON';
            $sql_Daibunrui .= '    M_店舗.FCｵｰﾅｰ企業CD = M_企業.企業CD';
        }
        //--- 仕入先も単位指定の場合
        if (($criteria['priceSettingTani'] % 2) === 0) {
            $sql_Daibunrui .= ' LEFT JOIN';
            $sql_Daibunrui .= ' M_企業仕入先';
            $sql_Daibunrui .= ' ON';
            $sql_Daibunrui .= '    M_店舗.企業CD = M_企業仕入先.企業CD';
            $sql_Daibunrui .= ' LEFT JOIN';
            $sql_Daibunrui .= ' M_店舗仕入先選択';
            $sql_Daibunrui .= ' ON';
            $sql_Daibunrui .= '    M_店舗.企業CD = M_店舗仕入先選択.企業CD';
            $sql_Daibunrui .= ' AND M_店舗.店舗CD = M_店舗仕入先選択.店舗CD';
            $sql_Daibunrui .= ' AND M_企業仕入先.仕入先CD = M_店舗仕入先選択.仕入先CD';
        }

        //***** JOIN 現情報 *****
        $sql_Daibunrui .= ' LEFT JOIN';
        $sql_Daibunrui .= '   M_店舗仕入単価設定 現情報';
        $sql_Daibunrui .= ' ON M_店舗.企業CD = 現情報.企業CD';
        //--- FC/店舗
        if ($criteria['priceSettingTani'] < 3) {
            $sql_Daibunrui .= ' AND M_店舗.FCｵｰﾅｰ企業CD = 現情報.FCｵｰﾅｰ企業CD';
            $sql_Daibunrui .= ' AND 現情報.店舗CD = 0';
        } else {
            $sql_Daibunrui .= ' AND 現情報.FCｵｰﾅｰ企業CD = 0';
            $sql_Daibunrui .= ' AND M_店舗.店舗CD = 現情報.店舗CD';
        }
        //--- 仕入先も単位指定の場合
        if (($criteria['priceSettingTani'] % 2) === 0) {
            $sql_Daibunrui .= ' AND M_企業仕入先.仕入先CD = 現情報.仕入先CD';
        } else {
            $sql_Daibunrui .= ' AND 現情報.仕入先CD = 0';
        }
        $sql_Daibunrui .= ' AND M_大分類.大分類CD = 現情報.大分類CD';
        $sql_Daibunrui .= " AND 現情報.企業食材CD = '' ";
        $sql_Daibunrui .= " AND 現情報.開始日 = '0000/00/00'";

        //***** JOIN 新情報 *****
        $sql_Daibunrui .= ' LEFT JOIN';
        $sql_Daibunrui .= '   M_店舗仕入単価設定 新情報';
        $sql_Daibunrui .= ' ON M_店舗.企業CD = 新情報.企業CD';
        //--- FC/店舗
        if ($criteria['priceSettingTani'] < 3) {
            $sql_Daibunrui .= ' AND M_店舗.FCｵｰﾅｰ企業CD = 新情報.FCｵｰﾅｰ企業CD';
            $sql_Daibunrui .= ' AND 新情報.店舗CD = 0';
        } else {
            $sql_Daibunrui .= ' AND 新情報.FCｵｰﾅｰ企業CD = 0';
            $sql_Daibunrui .= ' AND M_店舗.店舗CD = 新情報.店舗CD';
        }
        //--- 仕入先も単位指定の場合
        if (($criteria['priceSettingTani'] % 2) === 0) {
            $sql_Daibunrui .= ' AND M_企業仕入先.仕入先CD = 新情報.仕入先CD';
        } else {
            $sql_Daibunrui .= ' AND 新情報.仕入先CD = 0';
        }
        $sql_Daibunrui .= ' AND M_大分類.大分類CD = 新情報.大分類CD';
        $sql_Daibunrui .= " AND 新情報.企業食材CD = ''";
        $sql_Daibunrui .= " AND 新情報.開始日 <> '0000/00/00'";


        $sql_Daibunrui .= ' WHERE';
        $sql_Daibunrui .= '        M_店舗.企業CD = :kigyoCode_Daibunrui';
        $params['kigyoCode_Daibunrui'] = ['type' => 'int', 'value' => $this->getAspitSession()->workComCode()];
        $sql_Daibunrui .= '    AND M_店舗.FC区分 = 1';
        if ($criteria['priceSettingTani'] < 3) {
            //--- FCｵｰﾅｰ選択
            $sql_Daibunrui .= ' AND M_店舗.FCｵｰﾅｰ企業CD > 0';
            if ($criteria['fcOwner'][0] <> '0') {
                $parameterList = [];
                $i = 0;
                foreach ($criteria['fcOwner'] as $item) {
                    $suffix = sprintf('%04d', $i);
                    $parameterList[] = ':fcOwner_Daibunrui_' . $suffix;
                    $params['fcOwner_Daibunrui_' . $suffix] = ['type' => 'int', 'value' => (int)$item];
                    $i++;
                }
                $sql_Daibunrui .= ' AND M_店舗.FCｵｰﾅｰ企業CD IN (' . implode(',', $parameterList) . ')';
            }
        } else {
            //--- 店舗選択
            if ($criteria['tenpo'][0] <> '0') {
                $parameterList = [];
                $i = 0;
                foreach ($criteria['tenpo'] as $item) {
                    $suffix = sprintf('%04d', $i);
                    $parameterList[] = ':tenpoCode_Daibunrui_' . $suffix;
                    $params['tenpoCode_Daibunrui_' . $suffix] = ['type' => 'int', 'value' => (int)$item];
                    $i++;
                }
                $sql_Daibunrui .= ' AND M_店舗.店舗CD IN (' . implode(',', $parameterList) . ')';
            }
        }
        //--- 仕入先も単位指定の場合
        if (($criteria['priceSettingTani'] % 2) === 0) {

            //--- 仕入先が選択された場合
            if ($criteria['shiiresaki'] <> '0') {
                $sql_Daibunrui .= ' AND M_企業仕入先.仕入先CD = :shiiresakiCode_Daibunrui';
                $params['shiiresakiCode_Daibunrui'] = ['type' => 'int', 'value' => $criteria['shiiresaki']];
            }

            //--- 検索条件「取扱終了」　含まない場合
            if ($criteria['handingEnd'] <> 1) {
                $sql_Daibunrui .= ' AND (M_店舗仕入先選択.取引終了日 IS NULL';
                $sql_Daibunrui .= '     OR M_店舗仕入先選択.取引終了日 >= :sysDate_Daibunrui)';
                $params['sysDate_Daibunrui'] = ['type' => 'string', 'value' => $criteria['baseDate']];
            }
        }
        //--- 大分類選択
        if ($criteria['kensakuDisplay_daibunrui'] === '1' && $criteria['daibunrui'] <> '0') {
            $sql_Daibunrui .= ' AND M_大分類.大分類CD = :daibunrui_Daibunrui';//TODO: ' & cint(right(apstrSelDaiBunrui,4)) & '
            $params['daibunrui_Daibunrui'] = ['type' => 'int', 'value' => $criteria['daibunrui']];
        }
        //--- 価格設定
        switch ($criteria['priceSettingExists']) {
            case '9';  //--- 全て
                break;
            case '0';  //--- 未設定
                $sql_Daibunrui .= '    AND 現情報.企業CD Is Null';
                break;
            case '1';  //--- 設定済
                $sql_Daibunrui .= '    AND 現情報.企業CD Is Not Null';
                break;
        }

        //***** GROUP BY *****
        $sql_Daibunrui .= ' GROUP BY';
        $sql_Daibunrui .= '    M_店舗.企業CD';
        //--- FC/店舗
        if ($criteria['priceSettingTani'] < 3) {
            $sql_Daibunrui .= '    ,M_店舗.FCｵｰﾅｰ企業CD';
        } else {
            $sql_Daibunrui .= '    ,M_店舗.店舗CD';
        }
        //--- 仕入先も単位指定の場合
        if (($criteria['priceSettingTani'] % 2) === 0) {
            $sql_Daibunrui .= '    ,M_企業仕入先.仕入先CD';
        }
        $sql_Daibunrui .= '    ,M_大分類.大分類CD';
        $sql_Daibunrui .= '    ,M_大分類.大分類名称';
        $sql_Daibunrui .= '    ,現情報.UP率';
        $sql_Daibunrui .= '    ,現情報.UP額';
        $sql_Daibunrui .= '    ,新情報.開始日';
        $sql_Daibunrui .= '    ,新情報.UP率';
        $sql_Daibunrui .= '    ,新情報.UP額';
        //--- FC/店舗
        if ($criteria['priceSettingTani'] < 3) {
            $sql_Daibunrui .= ',M_企業.企業略称';
        } else {
            $sql_Daibunrui .= ',M_店舗.店舗名称';
        }
        //--- 仕入先も単位指定の場合
        if (($criteria['priceSettingTani'] % 2) === 0) {
            $sql_Daibunrui .= ',M_企業仕入先.仕入先略称';
        }
        $sql_Daibunrui .= '    ,M_大分類.大分類名称';

        return ['sql' => $sql_Daibunrui, 'params' => $params];
    }

    /**
     * 明細取得用SQL作成(価格設定) ◆食材単位◆
     *
     *
     * @param array $criteria
     * @return array 明細取得用SQL,パラメーター
     */
    private function createSqlMeisai_Shokuzai(array $criteria): array
    {
        $params = [];

        $sql_Shokuzai = 'SELECT TOP 1001'; //TODO & (Cint(P_CON_MEISAI_MAX_COUNT) + 1);
        $sql_Shokuzai .= '       5 AS 単位NO';
        $sql_Shokuzai .= '     , WK_食材.企業CD';
        if ($criteria['priceSettingTani'] < 3) {
            $sql_Shokuzai .= '     , WK_食材.FCｵｰﾅｰ企業CD';
        } else {
            $sql_Shokuzai .= '     , WK_食材.店舗CD';
        }
        if (($criteria['priceSettingTani'] % 2) === 0) {
            $sql_Shokuzai .= '     , WK_食材.仕入先CD';
        } else {
            $sql_Shokuzai .= '     , Null AS 仕入先CD';
        }
        if ($criteria['kensakuDisplay_daibunrui'] === '1') {
            $sql_Shokuzai .= '     , WK_食材.大分類CD';
        } else {
            $sql_Shokuzai .= '     , Null AS 大分類CD';
        }
        $sql_Shokuzai .= '     , WK_食材.企業食材CD';
        $sql_Shokuzai .= '     , WK_食材.企業食材名称';
        $sql_Shokuzai .= "     , IsNull( WK_食材.規格 , '' ) AS 規格";
        //--- マスタ情報
        $sql_Shokuzai .= '     , WK_食材.本部旧売価';
        $sql_Shokuzai .= '     , WK_食材.新単価開始日';
        $sql_Shokuzai .= '     , WK_食材.本部新売価';
        //--- 現情報
        $sql_Shokuzai .= '     , WK_食材.UP率_現';
        $sql_Shokuzai .= '     , WK_食材.UP額_現';
        $sql_Shokuzai .= '     , CASE WHEN CASE WHEN WK_食材.開始日_新 Is Null';
        $sql_Shokuzai .= '                      THEN WK_食材.基準日';
        $sql_Shokuzai .= '                      ELSE CONVERT( VARCHAR , DATEADD ( d , - 1 , WK_食材.基準日 ), 111)';
        $sql_Shokuzai .= "                  END < IsNull( WK_食材.新単価開始日 , '9999/99/99' )";
        $sql_Shokuzai .= '            THEN dbo.fn_GetTenpoShiireTanka';
        $sql_Shokuzai .= '                       (WK_食材.本部旧売価';
        $sql_Shokuzai .= '                        , WK_食材.店舗旧売価';
        $sql_Shokuzai .= '                        , WK_食材.店舗単価適用ﾌﾗｸﾞ';
        $sql_Shokuzai .= '                        , WK_食材.UP率_現';
        $sql_Shokuzai .= '                        , WK_食材.UP額_現';
        $sql_Shokuzai .= '                        , WK_食材.端数処理区分';
        $sql_Shokuzai .= '                        , WK_食材.端数桁数';
        $sql_Shokuzai .= '                       )';
        $sql_Shokuzai .= '            ELSE dbo.fn_GetTenpoShiireTanka';
        $sql_Shokuzai .= '                       (WK_食材.本部新売価';
        $sql_Shokuzai .= '                        , WK_食材.店舗新売価';
        $sql_Shokuzai .= '                        , WK_食材.店舗単価適用ﾌﾗｸﾞ';
        $sql_Shokuzai .= '                        , WK_食材.UP率_現';
        $sql_Shokuzai .= '                        , WK_食材.UP額_現';
        $sql_Shokuzai .= '                        , WK_食材.端数処理区分';
        $sql_Shokuzai .= '                        , WK_食材.端数桁数';
        $sql_Shokuzai .= '                       )';
        $sql_Shokuzai .= '        END AS 店舗売価_現';
        //--- 新情報
        $sql_Shokuzai .= '     , WK_食材.開始日_新';
        $sql_Shokuzai .= '     , WK_食材.UP率_新';
        $sql_Shokuzai .= '     , WK_食材.UP額_新';
        $sql_Shokuzai .= "     , CASE WHEN IsNull(WK_食材.新単価開始日, '9999/99/99') > WK_食材.基準日";
        $sql_Shokuzai .= '            THEN dbo.fn_GetTenpoShiireTanka';
        $sql_Shokuzai .= '                       (WK_食材.本部旧売価';
        $sql_Shokuzai .= '                        , WK_食材.店舗旧売価';
        $sql_Shokuzai .= '                        , WK_食材.店舗単価適用ﾌﾗｸﾞ';
        $sql_Shokuzai .= '                        , WK_食材.UP率_新';
        $sql_Shokuzai .= '                        , WK_食材.UP額_新';
        $sql_Shokuzai .= '                        , WK_食材.端数処理区分';
        $sql_Shokuzai .= '                        , WK_食材.端数桁数';
        $sql_Shokuzai .= '                       )';
        $sql_Shokuzai .= '            ELSE dbo.fn_GetTenpoShiireTanka';
        $sql_Shokuzai .= '                       (WK_食材.本部新売価';
        $sql_Shokuzai .= '                        , WK_食材.店舗新売価';
        $sql_Shokuzai .= '                        , WK_食材.店舗単価適用ﾌﾗｸﾞ';
        $sql_Shokuzai .= '                        , WK_食材.UP率_新';
        $sql_Shokuzai .= '                        , WK_食材.UP額_新';
        $sql_Shokuzai .= '                        , WK_食材.端数処理区分';
        $sql_Shokuzai .= '                        , WK_食材.端数桁数';
        $sql_Shokuzai .= '                       )';
        $sql_Shokuzai .= '        END AS 店舗売価_新';
        $sql_Shokuzai .= '     , WK_食材.FC_店舗名';
        //--- 仕入先も単位指定の場合
        if (($criteria['priceSettingTani'] % 2) === 0) {
            $sql_Shokuzai .= '     , WK_食材.仕入先名';
        } else {
            $sql_Shokuzai .= "     , '' AS 仕入先略称";
        }
        //--- 大分類も単位指定の場合
        if ($criteria['kensakuDisplay_daibunrui'] === '1') {
            $sql_Shokuzai .= '     , WK_食材.大分類名';
        } else {
            $sql_Shokuzai .= "     , '' AS 大分類名";
        }
        //■FROM
        $sql_Shokuzai .= '  FROM (SELECT WK_マスタ.企業CD';
        $sql_Shokuzai .= '             , WK_マスタ.FCｵｰﾅｰ企業CD';
        if ($criteria['priceSettingTani'] < 3) {
            $sql_Shokuzai .= '             , M_企業.企業略称 AS FC_店舗名';
        } else {
            $sql_Shokuzai .= '             , WK_マスタ.店舗CD';
            $sql_Shokuzai .= '             , WK_マスタ.店舗名称 AS FC_店舗名';
        }
        //--- 仕入先も単位指定の場合
        if (($criteria['priceSettingTani'] % 2) === 0) {
            $sql_Shokuzai .= '             , WK_マスタ.仕入先CD';
            $sql_Shokuzai .= '             , M_企業仕入先.仕入先略称 AS 仕入先名';
        } else {
            $sql_Shokuzai .= "             , '' AS 仕入先名";
        }
        //--- 大分類も単位指定の場合
        if ($criteria['kensakuDisplay_daibunrui'] === '1') {
            $sql_Shokuzai .= '             , WK_マスタ.大分類CD';
            $sql_Shokuzai .= '             , M_大分類.大分類名称 AS 大分類名';
        } else {
            $sql_Shokuzai .= "             , '' AS 大分類名";
        }
        $sql_Shokuzai .= '             , WK_マスタ.企業食材CD';
        $sql_Shokuzai .= '             , WK_マスタ.企業食材名称';
        $sql_Shokuzai .= '             , WK_マスタ.規格';
        $sql_Shokuzai .= '             , WK_店舗仕入単価設定_食材_現.UP率 AS UP率_現';
        $sql_Shokuzai .= '             , WK_店舗仕入単価設定_食材_現.UP額 AS UP額_現';
        $sql_Shokuzai .= '             , WK_店舗仕入単価設定_食材_新.開始日 AS 開始日_新';
        $sql_Shokuzai .= '             , WK_店舗仕入単価設定_食材_新.UP額 AS UP額_新';
        $sql_Shokuzai .= '             , WK_店舗仕入単価設定_食材_新.UP率 AS UP率_新';
        $sql_Shokuzai .= '             , ISNULL( WK_店舗仕入単価設定_食材_新.開始日 , :sysShokuzaiDate_00 ) AS 基準日';
        $params['sysShokuzaiDate_00'] = ['type' => 'string', 'value' => $criteria['baseDate']];
        $sql_Shokuzai .= '             , WK_マスタ.新単価開始日';
        $sql_Shokuzai .= '             , WK_マスタ.本部旧売価';
        $sql_Shokuzai .= '             , WK_マスタ.店舗旧売価';
        $sql_Shokuzai .= '             , WK_マスタ.本部新売価';
        $sql_Shokuzai .= '             , WK_マスタ.店舗新売価';
        $sql_Shokuzai .= '             , WK_マスタ.店舗単価適用ﾌﾗｸﾞ';
        $sql_Shokuzai .= '             , IsNull(M_店舗仕入単価端数設定_FC.端数処理区分, M_店舗仕入単価端数設定_企業.端数処理区分) As 端数処理区分';
        $sql_Shokuzai .= '             , IsNull(M_店舗仕入単価端数設定_FC.端数桁数, M_店舗仕入単価端数設定_企業.端数桁数) As 端数桁数';

        //***** FROM *****
        $sql_Shokuzai .= '          FROM (SELECT VM_店舗使用食材一覧.企業CD';
        $sql_Shokuzai .= '                     , VM_店舗使用食材一覧.FCｵｰﾅｰ企業CD';
        if ($criteria['priceSettingTani'] >= 3) {
            $sql_Shokuzai .= '                     , VM_店舗使用食材一覧.店舗CD';
            $sql_Shokuzai .= '                     , VM_店舗使用食材一覧.店舗名称';
        }
        if (($criteria['priceSettingTani'] % 2) === 0) {
            $sql_Shokuzai .= '                     , VM_店舗使用食材一覧.仕入先CD';
        }
        if ($criteria['kensakuDisplay_daibunrui'] === '1') {
            $sql_Shokuzai .= '                     , VM_店舗使用食材一覧.大分類CD';
        }
        $sql_Shokuzai .= '                     , VM_店舗使用食材一覧.企業食材CD';
        $sql_Shokuzai .= '                     , VM_店舗使用食材一覧.企業食材名称';
        $sql_Shokuzai .= '                     , VM_店舗使用食材一覧.規格';
        $sql_Shokuzai .= '                     , VM_店舗使用食材一覧.新単価開始日';
        $sql_Shokuzai .= '                     , VM_店舗使用食材一覧.本部旧売価';
        $sql_Shokuzai .= '                     , VM_店舗使用食材一覧.店舗旧売価';
        $sql_Shokuzai .= '                     , VM_店舗使用食材一覧.本部新売価';
        $sql_Shokuzai .= '                     , VM_店舗使用食材一覧.店舗新売価';
        $sql_Shokuzai .= '                     , VM_店舗使用食材一覧.店舗単価適用ﾌﾗｸﾞ';
        $sql_Shokuzai .= '                     , VM_店舗使用食材一覧.開始日';
        $sql_Shokuzai .= '                     , VM_店舗使用食材一覧.終了日';
        $sql_Shokuzai .= '                  FROM VM_店舗使用食材一覧 WITH(NOLOCK)';
        $sql_Shokuzai .= '                       LEFT JOIN';
        $sql_Shokuzai .= '                       M_店舗 WITH(NOLOCK)';
        $sql_Shokuzai .= '                       ON';
        $sql_Shokuzai .= '                           VM_店舗使用食材一覧.企業CD = M_店舗.企業CD';
        $sql_Shokuzai .= '                       AND VM_店舗使用食材一覧.店舗CD = M_店舗.店舗CD';
        $sql_Shokuzai .= '                 WHERE VM_店舗使用食材一覧.企業CD = :shokuzaiKigyoCode_00';
        $params['shokuzaiKigyoCode_00'] = ['type' => 'int', 'value' => $this->getAspitSession()->workComCode()];
        $sql_Shokuzai .= '                   AND 店舗単価適用ﾌﾗｸﾞ = 1';
        $sql_Shokuzai .= '                   AND M_店舗.FC区分 = 1';
        $sql_Shokuzai .= '                   AND 半製品区分 = 0';
        //--- 仕入先単位が含まれず、食材ﾁｪｯｸありで仕入先ｾﾚｸﾄ選択時、VM_店舗使用食材一覧の仕入先で絞込み
        if (($criteria['priceSettingTani'] % 2) <> 0 && $criteria['kensakuDisplay_shokuzai'] === '1' && $criteria['shiiresaki'] <> '0') {
            $sql_Shokuzai .= '                   AND VM_店舗使用食材一覧.仕入先CD = :shiiresakiCodeForShokuzai_00';//TODO:' & clng(right(apstrSelShiire,8)) & '
            $params['shiiresakiCodeForShokuzai_00'] = ['type' => 'int', 'value' => $criteria['shiiresaki']];
        }
        //大分類ﾁｪｯｸなし、食材ﾁｪｯｸありで大分類ｾﾚｸﾄ選択時、VM_店舗使用食材一覧の大分類で絞込み
        if ($criteria['kensakuDisplay_daibunrui'] === '0' && $criteria['kensakuDisplay_shokuzai'] === '1' && $criteria['daibunrui'] <> '0') {
            $sql_Shokuzai .= '                   AND VM_店舗使用食材一覧.大分類CD = :daibunruiForShokuzai_00';//TODO:' & cint(right(apstrSelDaiBunrui,4)) & '
            $params['daibunruiForShokuzai_00'] = ['type' => 'int', 'value' => $criteria['daibunrui']];
        }
        //仕入先の単位指定ではない場合 ⇒ システム日時点の仕入先を選択
        if (($criteria['priceSettingTani'] % 2) <> 0) {
            $sql_Shokuzai .= '                     AND VM_店舗使用食材一覧.開始日 <= :sysShokuzaiDate_01';
            $sql_Shokuzai .= '                     AND VM_店舗使用食材一覧.終了日 > :sysShokuzaiDate_02';
            $params['sysShokuzaiDate_01'] = ['type' => 'string', 'value' => $criteria['baseDate']];
            $params['sysShokuzaiDate_02'] = ['type' => 'string', 'value' => $criteria['baseDate']];
        }
        $sql_Shokuzai .= '                 GROUP BY';
        $sql_Shokuzai .= '                       VM_店舗使用食材一覧.企業CD';
        $sql_Shokuzai .= '                     , VM_店舗使用食材一覧.FCｵｰﾅｰ企業CD';
        if ($criteria['priceSettingTani'] >= 3) {
            $sql_Shokuzai .= '                     , VM_店舗使用食材一覧.店舗CD';
            $sql_Shokuzai .= '                     , VM_店舗使用食材一覧.店舗名称';
        }
        //--- 仕入先も単位指定の場合
        if (($criteria['priceSettingTani'] % 2) === 0) {
            $sql_Shokuzai .= '                     , VM_店舗使用食材一覧.仕入先CD';
        }
        if ($criteria['kensakuDisplay_daibunrui'] === '1') {
            $sql_Shokuzai .= '                     , VM_店舗使用食材一覧.大分類CD';
        }
        $sql_Shokuzai .= '                     , VM_店舗使用食材一覧.企業食材CD';
        $sql_Shokuzai .= '                     , VM_店舗使用食材一覧.企業食材名称';
        $sql_Shokuzai .= '                     , VM_店舗使用食材一覧.規格';
        $sql_Shokuzai .= '                     , VM_店舗使用食材一覧.新単価開始日';
        $sql_Shokuzai .= '                     , VM_店舗使用食材一覧.本部旧売価';
        $sql_Shokuzai .= '                     , VM_店舗使用食材一覧.店舗旧売価';
        $sql_Shokuzai .= '                     , VM_店舗使用食材一覧.本部新売価';
        $sql_Shokuzai .= '                     , VM_店舗使用食材一覧.店舗新売価';
        $sql_Shokuzai .= '                     , VM_店舗使用食材一覧.店舗単価適用ﾌﾗｸﾞ';
        $sql_Shokuzai .= '                     , VM_店舗使用食材一覧.開始日';
        $sql_Shokuzai .= '                     , VM_店舗使用食材一覧.終了日';
        //--- 検索条件「取扱終了」　含まない場合の条件
        if ($criteria['handingEnd'] <> 1) {
            $sql_Shokuzai .= '                HAVING (    MAX(VM_店舗使用食材一覧.取扱開始日) < :sysShokuzaiDate_03';
            $sql_Shokuzai .= '                        AND MIN(VM_店舗使用食材一覧.取扱終了日) >= :sysShokuzaiDate_04)';
            $params['sysShokuzaiDate_03'] = ['type' => 'string', 'value' => $criteria['baseDate']];
            $params['sysShokuzaiDate_04'] = ['type' => 'string', 'value' => $criteria['baseDate']];
        }
        $sql_Shokuzai .= '               ) WK_マスタ';
        //****** 現情報JOIN ******
        $sql_Shokuzai .= '          LEFT JOIN';
        $sql_Shokuzai .= '               (SELECT *';
        $sql_Shokuzai .= '                  FROM M_店舗仕入単価設定 WITH(NOLOCK)';
        //--- FC/店舗
        if ($criteria['priceSettingTani'] < 3) {
            $sql_Shokuzai .= '                 WHERE M_店舗仕入単価設定.FCｵｰﾅｰ企業CD <> 0';
            $sql_Shokuzai .= '                   AND M_店舗仕入単価設定.店舗CD = 0';
        } else {
            $sql_Shokuzai .= '                 WHERE M_店舗仕入単価設定.FCｵｰﾅｰ企業CD = 0';
            $sql_Shokuzai .= '                   AND M_店舗仕入単価設定.店舗CD <> 0';
        }
        //--- 仕入先も単位指定の場合
        if (($criteria['priceSettingTani'] % 2) === 0) {
            $sql_Shokuzai .= '                   AND M_店舗仕入単価設定.仕入先CD <> 0';
        } else {
            $sql_Shokuzai .= '                   AND M_店舗仕入単価設定.仕入先CD = 0';
        }
        $sql_Shokuzai .= '                   AND M_店舗仕入単価設定.大分類CD = 0';
        $sql_Shokuzai .= "                   AND M_店舗仕入単価設定.企業食材CD <> '' ";
        $sql_Shokuzai .= "                   AND M_店舗仕入単価設定.開始日 = '0000/00/00'";
        $sql_Shokuzai .= '               ) WK_店舗仕入単価設定_食材_現';
        $sql_Shokuzai .= '            ON WK_マスタ.企業CD = WK_店舗仕入単価設定_食材_現.企業CD';
        //--- FC/店舗
        if ($criteria['priceSettingTani'] < 3) {
            $sql_Shokuzai .= '           AND WK_マスタ.FCｵｰﾅｰ企業CD = WK_店舗仕入単価設定_食材_現.FCｵｰﾅｰ企業CD';
        } else {
            $sql_Shokuzai .= '           AND WK_マスタ.店舗CD = WK_店舗仕入単価設定_食材_現.店舗CD';
        }
        //--- 仕入先も単位指定の場合
        if (($criteria['priceSettingTani'] % 2) === 0) {
            $sql_Shokuzai .= '           AND WK_マスタ.仕入先CD = WK_店舗仕入単価設定_食材_現.仕入先CD';
        }
        $sql_Shokuzai .= '           AND WK_マスタ.企業食材CD = WK_店舗仕入単価設定_食材_現.企業食材CD';
        //****** 新情報JOIN ******
        $sql_Shokuzai .= '          LEFT JOIN';
        $sql_Shokuzai .= '               (SELECT *';
        $sql_Shokuzai .= '                  FROM M_店舗仕入単価設定 WITH(NOLOCK)';
        //--- FC/店舗
        if ($criteria['priceSettingTani'] < 3) {
            $sql_Shokuzai .= '                 WHERE M_店舗仕入単価設定.FCｵｰﾅｰ企業CD <> 0';
            $sql_Shokuzai .= '                   AND M_店舗仕入単価設定.店舗CD = 0';
        } else {
            $sql_Shokuzai .= '                 WHERE M_店舗仕入単価設定.FCｵｰﾅｰ企業CD = 0';
            $sql_Shokuzai .= '                   AND M_店舗仕入単価設定.店舗CD <> 0';
        }
        //--- 仕入先も単位指定の場合
        if (($criteria['priceSettingTani'] % 2) === 0) {
            $sql_Shokuzai .= '                   AND M_店舗仕入単価設定.仕入先CD <> 0';
        } else {
            $sql_Shokuzai .= '                   AND M_店舗仕入単価設定.仕入先CD = 0';
        }
        $sql_Shokuzai .= '                   AND M_店舗仕入単価設定.大分類CD = 0';
        $sql_Shokuzai .= "                   AND M_店舗仕入単価設定.企業食材CD <> ''";
        $sql_Shokuzai .= "                   AND M_店舗仕入単価設定.開始日 <> '0000/00/00'";
        $sql_Shokuzai .= '               ) WK_店舗仕入単価設定_食材_新';
        $sql_Shokuzai .= '            ON WK_マスタ.企業CD = WK_店舗仕入単価設定_食材_新.企業CD';
        //--- FC/店舗
        if ($criteria['priceSettingTani'] < 3) {
            $sql_Shokuzai .= '           AND WK_マスタ.FCｵｰﾅｰ企業CD = WK_店舗仕入単価設定_食材_新.FCｵｰﾅｰ企業CD';
        } else {
            $sql_Shokuzai .= '           AND WK_マスタ.店舗CD = WK_店舗仕入単価設定_食材_新.店舗CD';
        }
        //--- 仕入先も単位指定の場合
        if (($criteria['priceSettingTani'] % 2) === 0) {
            $sql_Shokuzai .= '           AND WK_マスタ.仕入先CD = WK_店舗仕入単価設定_食材_新.仕入先CD';
        }
        $sql_Shokuzai .= '           AND WK_マスタ.企業食材CD = WK_店舗仕入単価設定_食材_新.企業食材CD';
        //****** その他JOIN ******
        //--- FC
        if ($criteria['priceSettingTani'] < 3) {
            $sql_Shokuzai .= '          LEFT JOIN';
            $sql_Shokuzai .= '               M_企業 WITH(NOLOCK)';
            $sql_Shokuzai .= '            ON WK_マスタ.FCｵｰﾅｰ企業CD = M_企業.企業CD';
        }
        //--- 仕入先も単位指定の場合
        if (($criteria['priceSettingTani'] % 2) === 0) {
            $sql_Shokuzai .= '          LEFT JOIN';
            $sql_Shokuzai .= '               M_企業仕入先 WITH(NOLOCK)';
            $sql_Shokuzai .= '            ON WK_マスタ.企業CD = M_企業仕入先.企業CD';
            $sql_Shokuzai .= '           AND WK_マスタ.仕入先CD =M_企業仕入先.仕入先CD';
        }
        //--- 大分類も単位指定の場合
        if ($criteria['kensakuDisplay_daibunrui'] === '1') {
            $sql_Shokuzai .= '          LEFT JOIN';
            $sql_Shokuzai .= '               M_大分類 WITH(NOLOCK)';
            $sql_Shokuzai .= '            ON WK_マスタ.企業CD = M_大分類.企業CD';
            $sql_Shokuzai .= '           AND WK_マスタ.大分類CD = M_大分類.大分類CD';
        }
        $sql_Shokuzai .= '          LEFT JOIN';
        $sql_Shokuzai .= '               M_店舗仕入単価端数設定 M_店舗仕入単価端数設定_FC WITH(NOLOCK)';
        $sql_Shokuzai .= '            ON WK_マスタ.企業CD = M_店舗仕入単価端数設定_FC.企業CD';
        $sql_Shokuzai .= '           AND WK_マスタ.FCｵｰﾅｰ企業CD = M_店舗仕入単価端数設定_FC.FCｵｰﾅｰ企業CD';
        $sql_Shokuzai .= '           AND M_店舗仕入単価端数設定_FC.FCｵｰﾅｰ企業CD <> 0';
        $sql_Shokuzai .= '          LEFT JOIN';
        $sql_Shokuzai .= '               M_店舗仕入単価端数設定 M_店舗仕入単価端数設定_企業 WITH(NOLOCK)';
        $sql_Shokuzai .= '            ON WK_マスタ.企業CD = M_店舗仕入単価端数設定_企業.企業CD';
        $sql_Shokuzai .= '           AND M_店舗仕入単価端数設定_企業.FCｵｰﾅｰ企業CD = 0';
        //--- 価格設定
        switch ($criteria['priceSettingExists']) {
            case '9';  //--- 全て
                break;
            case '0';  //--- 未設定
                $sql_Shokuzai .= '         WHERE WK_店舗仕入単価設定_食材_現.企業CD Is Null';
                break;
            case '1'; //--- 設定済
                $sql_Shokuzai .= '         WHERE WK_店舗仕入単価設定_食材_現.企業CD Is Not Null';
                break;
        }
        $sql_Shokuzai .= '       ) WK_食材';
        $sql_Shokuzai .= ' WHERE WK_食材.企業CD = :shokuzaiKigyoCode_01';
        $params['shokuzaiKigyoCode_01'] = ['type' => 'int', 'value' => $this->getAspitSession()->workComCode()];
        if ($criteria['priceSettingTani'] < 3) {
            //--- FCｵｰﾅｰ選択
            $sql_Shokuzai .= '   AND WK_食材.FCｵｰﾅｰ企業CD > 0';
            if ($criteria['fcOwner'][0] <> '0') {
                $parameterList = [];
                $i = 0;
                foreach ($criteria['fcOwner'] as $item) {
                    $suffix = sprintf('%04d', $i);
                    $parameterList[] = ':fcOwnerForShokuzai_' . $suffix;
                    $params['fcOwnerForShokuzai_' . $suffix] = ['type' => 'int', 'value' => (int)$item];
                    $i++;
                }
                $sql_Shokuzai .= '   AND WK_食材.FCｵｰﾅｰ企業CD IN (' . implode(',', $parameterList) . ')';
            }
        } else {
            //--- 店舗選択
            if ($criteria['tenpo'][0] <> '0') {
                $parameterList = [];
                $i = 0;
                foreach ($criteria['tenpo'] as $item) {
                    $suffix = sprintf('%04d', $i);
                    $parameterList[] = ':tenpoCodeForShokuzai_' . $suffix;
                    $params['tenpoCodeForShokuzai_' . $suffix] = ['type' => 'int', 'value' => (int)$item];
                    $i++;
                }
                $sql_Shokuzai .= '   AND WK_食材.店舗CD IN (' . implode(',', $parameterList) . ')';
            }
        }
        //--- 仕入先選択
        if ($criteria['shiiresaki'] <> '0' && ($criteria['priceSettingTani'] % 2) === 0) {
            $sql_Shokuzai .= '   AND WK_食材.仕入先CD = :shiiresakiCodeForShokuzai_01';//TODO:' & clng(right(apstrSelShiire,8)) & '
            $params['shiiresakiCodeForShokuzai_01'] = ['type' => 'int', 'value' => $criteria['shiiresaki']];
        }
        //--- 大分類選択
        if ($criteria['kensakuDisplay_daibunrui'] === '1' && $criteria['daibunrui'] <> '0') {
            $sql_Shokuzai .= '   AND WK_食材.大分類CD = :daibunruiForShokuzai_01';//TODO:' & cint(right(apstrSelDaiBunrui,4)) & '
            $params['daibunruiForShokuzai_01'] = ['type' => 'int', 'value' => $criteria['daibunrui']];
        }
        //--- 食材ｺｰﾄﾞ（From）
        if ($criteria['kensakuDisplay_shokuzai'] === '1' && $criteria['shokuzaiCodeFrom'] <> '') {
            $sql_Shokuzai .= '   AND (WK_食材.企業食材CD >= :shokuzaiCodeFrom)';
            $params['shokuzaiCodeFrom'] = ['type' => 'string', 'value' => $criteria['shokuzaiCodeFrom']];
        }
        //--- 食材ｺｰﾄﾞ（To）
        if ($criteria['kensakuDisplay_shokuzai'] === '1' && $criteria['shokuzaiCodeTo'] <> '') {
            $sql_Shokuzai .= '   AND (WK_食材.企業食材CD <= :shokuzaiCodeTo)';
            $params['shokuzaiCodeTo'] = ['type' => 'string', 'value' => $criteria['shokuzaiCodeTo']];
        }
        //--- 食材名称
        if ($criteria['kensakuDisplay_shokuzai'] === '1' && $criteria['shokuzaiName'] <> '') {
            $sql_Shokuzai .= '   AND WK_食材.企業食材名称 like :shokuzaiName ';
            $params['shokuzaiName'] = ['type' => 'string', 'value' => $this->formatToFuzzySearch($criteria['shokuzaiName'])];
        }

        return ['sql' => $sql_Shokuzai, 'params' => $params];
    }

    //endregion

    //region 登録レイヤ画面で利用するメソッド
    /**
     * M_店舗仕入単価設定の取得処理。
     *
     * @param array $requestData 画面からのリクエストデータ
     * @return array 店舗リスト
     * @throws AspitDatabaseException DBエラー発生時
     */
    public function selectPriceSettingData(array $requestData): array
    {
        //SQL構築
        $sql = <<<SQL
SELECT
    現設定.UP率 AS 現_UP率
    , 現設定.UP額 AS 現_UP額
    , 新設定.開始日 AS 新_開始日
    , 新設定.UP率 AS 新_UP率
    , 新設定.UP額 AS 新_UP額
FROM
    (
        SELECT
            *
        FROM
            M_店舗仕入単価設定
        WHERE
            企業CD = :kigyoCode00
            AND 仕入先CD = :shiiresakiCode00
            AND FCｵｰﾅｰ企業CD = :fcOwnerCode00
            AND 店舗CD = :tenpoCode00
            AND 大分類CD = :daibunruiCode00
            AND 企業食材CD = :shokuzaiCode00
            AND 開始日 = '0000/00/00'
    ) AS 現設定
    LEFT JOIN (
        SELECT
            *
        FROM
            M_店舗仕入単価設定
        WHERE
            企業CD = :kigyoCode01
            AND 仕入先CD = :shiiresakiCode01
            AND FCｵｰﾅｰ企業CD = :fcOwnerCode01
            AND 店舗CD = :tenpoCode01
            AND 大分類CD = :daibunruiCode01
            AND 企業食材CD = :shokuzaiCode01
            AND 開始日 <> '0000/00/00'
    ) AS 新設定
        ON 現設定.企業CD = 新設定.企業CD
        AND 現設定.仕入先CD = 新設定.仕入先CD
        AND 現設定.FCｵｰﾅｰ企業CD = 新設定.FCｵｰﾅｰ企業CD
        AND 現設定.店舗CD = 新設定.店舗CD
        AND 現設定.大分類CD = 新設定.大分類CD
        AND 現設定.企業食材CD = 新設定.企業食材CD

SQL;

        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindIntValue('kigyoCode00', $this->getAspitSession()->workComCode());
        $stmt->bindIntValue('shiiresakiCode00', $requestData['shiiresakiCode']);
        $stmt->bindIntValue('fcOwnerCode00', $requestData['fcOwnerCode']);
        $stmt->bindIntValue('tenpoCode00', $requestData['tenpoCode']);
        $stmt->bindIntValue('daibunruiCode00', $requestData['daibunruiCode']);
        $stmt->bindStrValue('shokuzaiCode00', $requestData['shokuzaiCode']);
        $stmt->bindIntValue('kigyoCode01', $this->getAspitSession()->workComCode());
        $stmt->bindIntValue('shiiresakiCode01', $requestData['shiiresakiCode']);
        $stmt->bindIntValue('fcOwnerCode01', $requestData['fcOwnerCode']);
        $stmt->bindIntValue('tenpoCode01', $requestData['tenpoCode']);
        $stmt->bindIntValue('daibunruiCode01', $requestData['daibunruiCode']);
        $stmt->bindStrValue('shokuzaiCode01', $requestData['shokuzaiCode']);

        try {
            //１行の全項目取得
            return $stmt->selectFirstRow();
        } catch (AspitNoRecordException $e) {
            //該当レコードなしの場合は空の配列を返す
            return array();
        }
    }

    /**
     * 登録処理。
     *
     *
     * @param array  $requestData    登録レイヤ画面からのリクエストデータ
     * @param string $updateDateTime 更新日付
     * @return int INSERT件数
     * @throws AspitDatabaseException DBエラー発生時
     */
    public function insertRecord(array $requestData, string $updateDateTime): int
    {
        //事前削除
        $this->deleteMasterTable($requestData);
        //INSERT実行(現設定)
        $count = $this->insertMasterTable_now($requestData, $updateDateTime);
        //INSERT実行(新設定)
        if ($requestData['hasNewSetting'] || $requestData['updateMode'] === '0') {
            $count = $count + $this->insertMasterTable_new($requestData, $updateDateTime);
        }

        return $count;
    }

    /**
     * 削除処理。
     *
     *
     * @param array $requestData 登録レイヤ画面からのリクエストデータ
     * @throws AspitDatabaseException DBエラー発生時
     */
    public function deleteRecord(array $requestData)
    {
        //削除処理
        $this->deleteMasterTable($requestData);

    }


    /**
     * [M_店舗仕入単価設定]削除処理
     *
     * @param array $requestData
     * @throws AspitDatabaseException DBエラー発生時
     */
    private function deleteMasterTable(array $requestData)
    {
        //SQL構築
        $sql = <<<SQL
DELETE
FROM
    M_店舗仕入単価設定
WHERE
    企業CD = :kigyoCode
    AND FCｵｰﾅｰ企業CD = :fcOwnerCode
    AND 店舗CD = :tenpoCode
    AND 仕入先CD = :shiiresakiCode
    AND 大分類CD = :daibunruiCode
    AND 企業食材CD = :shokuzaiCode

SQL;
        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindIntValue('kigyoCode', $this->getAspitSession()->workComCode());
        $stmt->bindIntValue('shiiresakiCode', $requestData['shiiresakiCode']);
        $stmt->bindIntValue('fcOwnerCode', $requestData['fcOwnerCode']);
        $stmt->bindIntValue('tenpoCode', $requestData['tenpoCode']);
        $stmt->bindIntValue('daibunruiCode', $requestData['daibunruiCode']);
        $stmt->bindStrValue('shokuzaiCode', $requestData['shokuzaiCode']);
        //SQL実行
        $stmt->executeSql();
    }


    /**
     * [M_店舗仕入単価設定]のレコード登録処理(現設定)。
     *
     * @param array  $requestData    画面からのリクエストデータ
     * @param string $updateDateTime [更新日付]
     * @return int
     * @throws AspitDatabaseException DBエラー発生時
     */
    public function insertMasterTable_now(array $requestData, string $updateDateTime): int
    {
        //SQL構築
        $sql = <<<SQL
INSERT
INTO M_店舗仕入単価設定(
    企業CD
    , 仕入先CD
    , FCｵｰﾅｰ企業CD
    , 店舗CD
    , 大分類CD
    , 企業食材CD
    , 開始日
    , 終了日
    , UP率
    , UP額
    , ﾕｰｻﾞID
    , 更新日付
)
VALUES (
    :kigyoCode
    , :shiiresakiCode
    , :fcOwnerCode
    , :tenpoCode
    , :daibunruiCode
    , :shokuzaiCode
    , '0000/00/00'
    , :endDate
    , :upRate
    , :upPrice
    , :logonUserId
    , :updateDateTime
)
SQL;

        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindIntValue('kigyoCode', $this->getAspitSession()->workComCode());
        $stmt->bindIntValue('shiiresakiCode', $requestData['shiiresakiCode']);
        $stmt->bindIntValue('fcOwnerCode', $requestData['fcOwnerCode']);
        $stmt->bindIntValue('tenpoCode', $requestData['tenpoCode']);
        $stmt->bindIntValue('daibunruiCode', $requestData['daibunruiCode']);
        $stmt->bindStrValue('shokuzaiCode', $requestData['shokuzaiCode']);
        if (!$requestData['hasOldSetting']) {
            //新規登録
            if ($requestData['settingKubun_now'] === '0') {
                //UP率
                $stmt->bindDecValue('upRate', number_format(($requestData['priceSetting_now'] / 100) + 1, 3, '.', ''));
                $stmt->bindIntValue('upPrice', 0);
                $stmt->bindStrValue('endDate', '9999/99/99');
            } elseif ($requestData['settingKubun_now'] === '1') {
                //UP額
                $stmt->bindIntValue('upRate', 1);
                $stmt->bindIntValue('upPrice', $requestData['priceSetting_now']);
                $stmt->bindStrValue('endDate', '9999/99/99');
            } else {
                //金額
                $stmt->bindIntValue('upRate', 0);
                $stmt->bindIntValue('upPrice', $requestData['priceSetting_now']);
                $stmt->bindStrValue('endDate', '9999/99/99');
            }
        } elseif (!$requestData['hasNewSetting']) {
            //現情報があり、新情報がない場合
            if ($requestData['updateMode'] === '0') {
                //更新モード：新価格登録
                if ($requestData['settingKubun_now'] === '0') {
                    //UP率
                    $stmt->bindDecValue('upRate', number_format(($requestData['priceSetting_now'] / 100) + 1, 3, '.', ''));
                    $stmt->bindIntValue('upPrice', 0);
                    $stmt->bindStrValue('endDate', $requestData['reserveDate_new']);
                } elseif ($requestData['settingKubun_now'] === '1') {
                    //UP額
                    $stmt->bindIntValue('upRate', 1);
                    $stmt->bindIntValue('upPrice', $requestData['priceSetting_now']);
                    $stmt->bindStrValue('endDate', $requestData['reserveDate_new']);
                } else {
                    //金額
                    $stmt->bindIntValue('upRate', 0);
                    $stmt->bindIntValue('upPrice', $requestData['priceSetting_now']);
                    $stmt->bindStrValue('endDate', $requestData['reserveDate_new']);
                }
            } else {
                //更新モード：データ修正
                if ($requestData['settingKubun_now'] === '0') {
                    //UP率
                    $stmt->bindDecValue('upRate', number_format(($requestData['priceSetting_now'] / 100) + 1, 3, '.', ''));
                    $stmt->bindIntValue('upPrice', 0);
                    $stmt->bindStrValue('endDate', '9999/99/99');
                } elseif ($requestData['settingKubun_now'] === '1') {
                    //UP額
                    $stmt->bindIntValue('upRate', 1);
                    $stmt->bindIntValue('upPrice', $requestData['priceSetting_now']);
                    $stmt->bindStrValue('endDate', '9999/99/99');
                } else {
                    //金額
                    $stmt->bindIntValue('upRate', 0);
                    $stmt->bindIntValue('upPrice', $requestData['priceSetting_now']);
                    $stmt->bindStrValue('endDate', '9999/99/99');
                }
            }
        } else {
            //現情報があり、新情報もある場合
            if ($requestData['updateMode'] === '0') {
                //更新モード：新価格登録
                if ($requestData['settingKubun_now_new'] === '0') {
                    //UP率
                    $stmt->bindDecValue('upRate', number_format(($requestData['priceSetting_now_new'] / 100) + 1, 3, '.', ''));
                    $stmt->bindIntValue('upPrice', 0);
                    $stmt->bindStrValue('endDate', $requestData['reserveDate_new']);
                } elseif ($requestData['settingKubun_now'] === '1') {
                    //UP額
                    $stmt->bindIntValue('upRate', 1);
                    $stmt->bindIntValue('upPrice', $requestData['priceSetting_now_new']);
                    $stmt->bindStrValue('endDate', $requestData['reserveDate_new']);
                } else {
                    //金額
                    $stmt->bindIntValue('upRate', 0);
                    $stmt->bindIntValue('upPrice', $requestData['priceSetting_now_new']);
                    $stmt->bindStrValue('endDate', $requestData['reserveDate_new']);
                }
            } else {
                //更新モード：データ修正
                if ($requestData['settingKubun_now_old'] === '0') {
                    //UP率
                    $stmt->bindDecValue('upRate', number_format(($requestData['priceSetting_now_old'] / 100) + 1, 3, '.', ''));
                    $stmt->bindIntValue('upPrice', 0);
                    $stmt->bindStrValue('endDate', $requestData['reserveDate_now']);
                } elseif ($requestData['settingKubun_now'] === '1') {
                    //UP額
                    $stmt->bindIntValue('upRate', 1);
                    $stmt->bindIntValue('upPrice', $requestData['priceSetting_now_old']);
                    $stmt->bindStrValue('endDate', $requestData['reserveDate_now']);
                } else {
                    //金額
                    $stmt->bindIntValue('upRate', 0);
                    $stmt->bindIntValue('upPrice', $requestData['priceSetting_now_old']);
                    $stmt->bindStrValue('endDate', $requestData['reserveDate_now']);
                }
            }
        }
        $stmt->bindStrValue('logonUserId', $this->getAspitSession()->logonUserId());
        $stmt->bindStrValue('updateDateTime', $updateDateTime);
        //登録処理
        return $stmt->executeSql();
    }

    /**
     * [M_店舗仕入単価設定]のレコード登録処理(新設定)。
     *
     * @param array  $requestData    画面からのリクエストデータ
     * @param string $updateDateTime [更新日付]
     * @return int
     * @throws AspitDatabaseException DBエラー発生時
     */
    public function insertMasterTable_new(array $requestData, string $updateDateTime): int
    {
        //SQL構築
        $sql = <<<SQL
INSERT
INTO M_店舗仕入単価設定(
    企業CD
    , 仕入先CD
    , FCｵｰﾅｰ企業CD
    , 店舗CD
    , 大分類CD
    , 企業食材CD
    , 開始日
    , 終了日
    , UP率
    , UP額
    , ﾕｰｻﾞID
    , 更新日付
)
VALUES (
    :kigyoCode
    , :shiiresakiCode
    , :fcOwnerCode
    , :tenpoCode
    , :daibunruiCode
    , :shokuzaiCode
    , :startDate
    , '9999/99/99'
    , :upRate
    , :upPrice
    , :logonUserId
    , :updateDateTime
)
SQL;

        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindIntValue('kigyoCode', $this->getAspitSession()->workComCode());
        $stmt->bindIntValue('shiiresakiCode', $requestData['shiiresakiCode']);
        $stmt->bindIntValue('fcOwnerCode', $requestData['fcOwnerCode']);
        $stmt->bindIntValue('tenpoCode', $requestData['tenpoCode']);
        $stmt->bindIntValue('daibunruiCode', $requestData['daibunruiCode']);
        $stmt->bindStrValue('shokuzaiCode', $requestData['shokuzaiCode']);
        if (!$requestData['hasNewSetting']) {
            //現情報があり、新情報がない場合
            //更新モードは新価格登録のみの想定
            if ($requestData['settingKubun_new_new'] === '0') {
                //UP率
                $stmt->bindDecValue('upRate', number_format(($requestData['priceSetting_new_new'] / 100) + 1, 3, '.', ''));
                $stmt->bindIntValue('upPrice', 0);
                $stmt->bindStrValue('startDate', $requestData['reserveDate_new']);
            } elseif ($requestData['settingKubun_now'] === '1') {
                //UP額
                $stmt->bindIntValue('upRate', 1);
                $stmt->bindIntValue('upPrice', $requestData['priceSetting_new_new']);
                $stmt->bindStrValue('startDate', $requestData['reserveDate_new']);
            } else {
                //金額
                $stmt->bindIntValue('upRate', 0);
                $stmt->bindIntValue('upPrice', $requestData['priceSetting_new_new']);
                $stmt->bindStrValue('startDate', $requestData['reserveDate_new']);
            }

        } else {
            //現情報があり、新情報もある場合
            if ($requestData['updateMode'] === '0') {
                //更新モード：新価格登録
                if ($requestData['settingKubun_new_new'] === '0') {
                    //UP率
                    $stmt->bindDecValue('upRate', number_format(($requestData['priceSetting_new_new'] / 100) + 1, 3, '.', ''));
                    $stmt->bindIntValue('upPrice', 0);
                    $stmt->bindStrValue('startDate', $requestData['reserveDate_new']);
                } elseif ($requestData['settingKubun_now'] === '1') {
                    //UP額
                    $stmt->bindIntValue('upRate', 1);
                    $stmt->bindIntValue('upPrice', $requestData['priceSetting_new_new']);
                    $stmt->bindStrValue('startDate', $requestData['reserveDate_new']);
                } else {
                    //金額
                    $stmt->bindIntValue('upRate', 0);
                    $stmt->bindIntValue('upPrice', $requestData['priceSetting_new_new']);
                    $stmt->bindStrValue('startDate', $requestData['reserveDate_new']);
                }
            } else {
                //更新モード：データ修正
                if ($requestData['settingKubun_now_new'] === '0') {
                    //UP率
                    $stmt->bindDecValue('upRate', number_format(($requestData['priceSetting_now_new'] / 100) + 1, 3, '.', ''));
                    $stmt->bindIntValue('upPrice', 0);
                    $stmt->bindStrValue('startDate', $requestData['reserveDate_now']);
                } elseif ($requestData['settingKubun_now'] === '1') {
                    //UP額
                    $stmt->bindIntValue('upRate', 1);
                    $stmt->bindIntValue('upPrice', $requestData['priceSetting_now_new']);
                    $stmt->bindStrValue('startDate', $requestData['reserveDate_now']);
                } else {
                    //金額
                    $stmt->bindIntValue('upRate', 0);
                    $stmt->bindIntValue('upPrice', $requestData['priceSetting_now_new']);
                    $stmt->bindStrValue('startDate', $requestData['reserveDate_now']);
                }
            }
        }
        $stmt->bindStrValue('logonUserId', $this->getAspitSession()->logonUserId());
        $stmt->bindStrValue('updateDateTime', $updateDateTime);
        //登録処理
        return $stmt->executeSql();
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

    //region updateメソッドでの利用を想定したサンプルメソッド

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
     * @param string $createDateTime [WZ_PHPプロトタイプ用].[作成日時]
     * @param array  $requestData    画面からのリクエストデータ
     * @param string $programId      プログラムID
     * @return string [L_ダウンロードログF].[処理ID]
     * @throws AspitDatabaseException DBエラー発生時
     */
    public function insertDownloadLogTables(string $createDateTime, array $requestData, string $programId): string
    {
        $criteriaList = [];
        $criteria = '';
        //TODO ダウンロード検索条件の保存が未着手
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

    /**
     * [Z_バッチ実行SQL]へのデータ取得SQL登録処理。
     *
     * @param array $requestData 画面からのリクエストデータ
     * @return string [Z_バッチ実行SQL].[処理ID]
     * @throws AspitDatabaseException DBエラー発生時
     */
    public function insertBatchSql_ForSelectData(array $requestData): string
    {
        //検索条件をバッチ実行SQLに保存し、処理IDを返す
        $stmt = $this->getStmt_selectDataByRequestData($requestData);
        $dao = new ZBatchSqlDao($this->info);
        return $dao->insertBatchSql($this->programId, $stmt);
    }

    /**
     * select用のステートメントを返却する。
     *
     * @param array $requestData 検索条件（画面のフォーム入力データ）
     * @return AspitStatementForBatch ステートメント
     * @throws AspitDatabaseException DBエラー発生時
     */
    private function getStmt_selectDataByRequestData(array $requestData): AspitStatementForBatch
    {
        $priceSettingTaniFlg = 0;
        //価格設定単位
        define("PRICE_SETTING_TANI_1", 1);  //--- FC
        define("PRICE_SETTING_TANI_2", 2);  //--- 店舗
        define("PRICE_SETTING_TANI_3", 3);  //--- FC＋仕入先
        define("PRICE_SETTING_TANI_4", 4); //--- 店舗＋仕入先
        define("PRICE_SETTING_TANI_5", 5);  //--- FC＋大分類
        define("PRICE_SETTING_TANI_6", 6);  //--- 店舗＋大分類
        define("PRICE_SETTING_TANI_7", 7);  //--- FC＋食材
        define("PRICE_SETTING_TANI_8", 8);  //--- 店舗＋食材
        define("PRICE_SETTING_TANI_9", 9);  //--- FC＋仕入先＋大分類
        define("PRICE_SETTING_TANI_10", 10); //--- 店舗＋仕入先＋大分類
        define("PRICE_SETTING_TANI_11", 11); //--- FC＋仕入先＋食材
        define("PRICE_SETTING_TANI_12", 12); //--- 店舗＋仕入先＋食材
        define("PRICE_SETTING_TANI_13", 13); //--- FC＋大分類＋食材
        define("PRICE_SETTING_TANI_14", 14); //--- 店舗＋大分類＋食材
        define("PRICE_SETTING_TANI_15", 15); //--- FC＋仕入先＋大分類＋食材
        define("PRICE_SETTING_TANI_16", 16); //--- 店舗＋仕入先＋大分類＋食材

        //■価格設定単位の判断
        switch ($requestData['priceSettingTani']) {
            case 1;
                if ($requestData['kensakuDisplay_daibunrui'] === '0' && $requestData['kensakuDisplay_shokuzai'] === '0') {
                    $priceSettingTaniFlg = PRICE_SETTING_TANI_1;        //--- FC
                } elseif ($requestData['kensakuDisplay_daibunrui'] === '1' && $requestData['kensakuDisplay_shokuzai'] === '0') {
                    $priceSettingTaniFlg = PRICE_SETTING_TANI_5;        //--- FC＋大分類
                } elseif ($requestData['kensakuDisplay_daibunrui'] === '0' && $requestData['kensakuDisplay_shokuzai'] === '1') {
                    $priceSettingTaniFlg = PRICE_SETTING_TANI_7;        //--- FC＋食材
                } elseif ($requestData['kensakuDisplay_daibunrui'] === '1' && $requestData['kensakuDisplay_shokuzai'] === '1') {
                    $priceSettingTaniFlg = PRICE_SETTING_TANI_13;      //--- FC＋大分類＋食材
                }
                break;
            case 2;
                if ($requestData['kensakuDisplay_daibunrui'] === '0' && $requestData['kensakuDisplay_shokuzai'] === '0') {
                    $priceSettingTaniFlg = PRICE_SETTING_TANI_3;        //--- FC＋仕入先
                } elseif ($requestData['kensakuDisplay_daibunrui'] === '1' && $requestData['kensakuDisplay_shokuzai'] === '0') {
                    $priceSettingTaniFlg = PRICE_SETTING_TANI_9;        //--- FC＋仕入先＋大分類
                } elseif ($requestData['kensakuDisplay_daibunrui'] === '0' && $requestData['kensakuDisplay_shokuzai'] === '1') {
                    $priceSettingTaniFlg = PRICE_SETTING_TANI_11;       //--- FC＋仕入先＋食材
                } elseif ($requestData['kensakuDisplay_daibunrui'] === '1' && $requestData['kensakuDisplay_shokuzai'] === '1') {
                    $priceSettingTaniFlg = PRICE_SETTING_TANI_15;       //--- FC＋仕入先＋大分類＋食材
                }
                break;
            case 3;
                if ($requestData['kensakuDisplay_daibunrui'] === '0' && $requestData['kensakuDisplay_shokuzai'] === '0') {
                    $priceSettingTaniFlg = PRICE_SETTING_TANI_2;        //--- 店舗
                } elseif ($requestData['kensakuDisplay_daibunrui'] === '1' && $requestData['kensakuDisplay_shokuzai'] === '0') {
                    $priceSettingTaniFlg = PRICE_SETTING_TANI_6;        //--- 店舗＋大分類
                } elseif ($requestData['kensakuDisplay_daibunrui'] === '0' && $requestData['kensakuDisplay_shokuzai'] === '1') {
                    $priceSettingTaniFlg = PRICE_SETTING_TANI_8;        //--- 店舗＋食材
                } elseif ($requestData['kensakuDisplay_daibunrui'] === '1' && $requestData['kensakuDisplay_shokuzai'] === '1') {
                    $priceSettingTaniFlg = PRICE_SETTING_TANI_14;       //--- 店舗＋大分類＋食材
                }
                break;
            case 4;
                if ($requestData['kensakuDisplay_daibunrui'] === '0' && $requestData['kensakuDisplay_shokuzai'] === '0') {
                    $priceSettingTaniFlg = PRICE_SETTING_TANI_4;        //--- 店舗＋仕入先
                } elseif ($requestData['kensakuDisplay_daibunrui'] === '1' && $requestData['kensakuDisplay_shokuzai'] === '0') {
                    $priceSettingTaniFlg = PRICE_SETTING_TANI_10;       //--- 店舗＋仕入先＋大分類
                } elseif ($requestData['kensakuDisplay_daibunrui'] === '0' && $requestData['kensakuDisplay_shokuzai'] === '1') {
                    $priceSettingTaniFlg = PRICE_SETTING_TANI_12;       //--- 店舗＋仕入先＋食材
                } elseif ($requestData['kensakuDisplay_daibunrui'] === '1' && $requestData['kensakuDisplay_shokuzai'] === '1') {
                    $priceSettingTaniFlg = PRICE_SETTING_TANI_16;       //--- 店舗＋仕入先＋大分類＋食材
                }
                break;
        }

        // 明細レコード取得用SQLの構築
        $meisai_select = "";
        $params = [];

        switch ($priceSettingTaniFlg) {
            case 1;                                 // FC
                $result = $this->createSqlMeisai_FCOwner($requestData);
                $sql_FC = $result['sql'];
                $params = array_merge($params, $result['params']);

                $meisai_select .= $sql_FC;

                $meisai_select .= ')';
                $meisai_select .= ' , NumberedRows AS ( ';
                $meisai_select .= ' SELECT * ';
                $meisai_select .= ' , ROW_NUMBER() OVER (ORDER BY [企業CD],[FCｵｰﾅｰ企業CD]) AS [行番号] ';
                $meisai_select .= ' FROM';
                $meisai_select .= ' unNumberedRows';
                break;
            case 2;                                // 店舗
                $result = $this->createSqlMeisai_Tenpo($requestData);
                $sql_Tenpo = $result['sql'];
                $params = array_merge($params, $result['params']);

                $meisai_select .= $sql_Tenpo;

                $meisai_select .= ')';
                $meisai_select .= ' , NumberedRows AS ( ';
                $meisai_select .= ' SELECT * ';
                $meisai_select .= ' , ROW_NUMBER() OVER (ORDER BY [企業CD],[店舗CD]) AS [行番号] ';
                $meisai_select .= ' FROM';
                $meisai_select .= ' unNumberedRows';
                break;
            case 3;                                 // FC＋仕入先
                $result = $this->createSqlMeisai_FCOwner($requestData);
                $sql_FC = $result['sql'];
                $params = array_merge($params, $result['params']);

                $result = $this->createSqlMeisai_Shiiresaki($requestData);
                $sql_Shiiresaki = $result['sql'];
                $params = array_merge($params, $result['params']);

                $meisai_select .= ' SELECT * FROM';
                $meisai_select .= ' ( ';

                $meisai_select .= $sql_FC;

                $meisai_select .= ' UNION ';

                $meisai_select .= $sql_Shiiresaki;

                $meisai_select .= ' ) WK_Meisai';
                $meisai_select .= ')';
                $meisai_select .= ' , NumberedRows AS ( ';
                $meisai_select .= ' SELECT * ';
                $meisai_select .= ' , ROW_NUMBER() OVER (ORDER BY [企業CD],[FCｵｰﾅｰ企業CD],[仕入先CD]) AS [行番号] ';
                $meisai_select .= ' FROM';
                $meisai_select .= ' unNumberedRows';
                break;
            case 4;                              // 店舗＋仕入先
                $result = $this->createSqlMeisai_Tenpo($requestData);
                $sql_Tenpo = $result['sql'];
                $params = array_merge($params, $result['params']);

                $result = $this->createSqlMeisai_Shiiresaki($requestData);
                $sql_Shiiresaki = $result['sql'];
                $params = array_merge($params, $result['params']);

                $meisai_select .= ' SELECT * FROM';
                $meisai_select .= ' ( ';

                $meisai_select .= $sql_Tenpo;

                $meisai_select .= ' UNION ';

                $meisai_select .= $sql_Shiiresaki;

                $meisai_select .= ' ) WK_Meisai';
                $meisai_select .= ')';
                $meisai_select .= ' , NumberedRows AS ( ';
                $meisai_select .= ' SELECT * ';
                $meisai_select .= ' , ROW_NUMBER() OVER (ORDER BY [企業CD],[店舗CD],[仕入先CD]) AS [行番号] ';
                $meisai_select .= ' FROM';
                $meisai_select .= ' unNumberedRows';
                break;
            case 5;     // FC＋大分類
                $result = $this->createSqlMeisai_FCOwner($requestData);
                $sql_FC = $result['sql'];
                $params = array_merge($params, $result['params']);

                $result = $this->createSqlMeisai_Daibunrui($requestData);
                $sql_Daibunrui = $result['sql'];
                $params = array_merge($params, $result['params']);

                $meisai_select .= ' SELECT * FROM';
                $meisai_select .= ' ( ';

                $meisai_select .= $sql_FC;

                $meisai_select .= ' UNION ';

                $meisai_select .= $sql_Daibunrui;

                $meisai_select .= ' ) WK_Meisai';
                $meisai_select .= ')';
                $meisai_select .= ' , NumberedRows AS ( ';
                $meisai_select .= ' SELECT * ';
                $meisai_select .= ' , ROW_NUMBER() OVER (ORDER BY [企業CD],[FCｵｰﾅｰ企業CD],[大分類CD]) AS [行番号] ';
                $meisai_select .= ' FROM';
                $meisai_select .= ' unNumberedRows';
                break;
            case 6;                                 // 店舗＋大分類
                $result = $this->createSqlMeisai_Tenpo($requestData);
                $sql_Tenpo = $result['sql'];
                $params = array_merge($params, $result['params']);

                $result = $this->createSqlMeisai_Daibunrui($requestData);
                $sql_Daibunrui = $result['sql'];
                $params = array_merge($params, $result['params']);

                $meisai_select .= ' SELECT * FROM';
                $meisai_select .= ' ( ';

                $meisai_select .= $sql_Tenpo;

                $meisai_select .= ' UNION ';

                $meisai_select .= $sql_Daibunrui;

                $meisai_select .= ' ) WK_Meisai';
                $meisai_select .= ')';
                $meisai_select .= ' , NumberedRows AS ( ';
                $meisai_select .= ' SELECT * ';
                $meisai_select .= ' , ROW_NUMBER() OVER (ORDER BY [企業CD],[店舗CD],[大分類CD]) AS [行番号] ';
                $meisai_select .= ' FROM';
                $meisai_select .= ' unNumberedRows';
                break;
            case 7;                                  // FC＋食材
                $result = $this->createSqlMeisai_FCOwner($requestData);
                $sql_FC = $result['sql'];
                $params = array_merge($params, $result['params']);

                $result = $this->createSqlMeisai_Shokuzai($requestData);
                $sql_Shokuzai = $result['sql'];
                $params = array_merge($params, $result['params']);

                $meisai_select .= ' SELECT * FROM';
                $meisai_select .= ' ( ';

                $meisai_select .= $sql_FC;

                $meisai_select .= ' UNION ';

                $meisai_select .= $sql_Shokuzai;

                $meisai_select .= ' ) WK_Meisai';
                $meisai_select .= ')';
                $meisai_select .= ' , NumberedRows AS ( ';
                $meisai_select .= ' SELECT * ';
                $meisai_select .= ' , ROW_NUMBER() OVER (ORDER BY [企業CD],[FCｵｰﾅｰ企業CD],[企業食材CD]) AS [行番号] ';
                $meisai_select .= ' FROM';
                $meisai_select .= ' unNumberedRows';
                break;
            case 8;                                  // 店舗＋食材
                $result = $this->createSqlMeisai_Tenpo($requestData);
                $sql_Tenpo = $result['sql'];
                $params = array_merge($params, $result['params']);

                $result = $this->createSqlMeisai_Shokuzai($requestData);
                $sql_Shokuzai = $result['sql'];
                $params = array_merge($params, $result['params']);

                $meisai_select .= ' SELECT * FROM';
                $meisai_select .= ' ( ';

                $meisai_select .= $sql_Tenpo;

                $meisai_select .= ' UNION ';

                $meisai_select .= $sql_Shokuzai;

                $meisai_select .= ' ) WK_Meisai';
                $meisai_select .= ')';
                $meisai_select .= ' , NumberedRows AS ( ';
                $meisai_select .= ' SELECT * ';
                $meisai_select .= ' , ROW_NUMBER() OVER (ORDER BY [企業CD],[店舗CD],[企業食材CD]) AS [行番号] ';
                $meisai_select .= ' FROM';
                $meisai_select .= ' unNumberedRows';
                break;
            case 9;                                 // FC＋仕入先＋大分類
                $result = $this->createSqlMeisai_FCOwner($requestData);
                $sql_FC = $result['sql'];
                $params = array_merge($params, $result['params']);

                $result = $this->createSqlMeisai_Shiiresaki($requestData);
                $sql_Shiiresaki = $result['sql'];
                $params = array_merge($params, $result['params']);

                $result = $this->createSqlMeisai_Daibunrui($requestData);
                $sql_Daibunrui = $result['sql'];
                $params = array_merge($params, $result['params']);

                $meisai_select .= ' SELECT * FROM';
                $meisai_select .= ' ( ';

                $meisai_select .= $sql_FC;

                $meisai_select .= ' UNION ';

                $meisai_select .= $sql_Shiiresaki;

                $meisai_select .= ' UNION ';

                $meisai_select .= $sql_Daibunrui;

                $meisai_select .= ' ) WK_Meisai';
                $meisai_select .= ')';
                $meisai_select .= ' , NumberedRows AS ( ';
                $meisai_select .= ' SELECT * ';
                $meisai_select .= ' , ROW_NUMBER() OVER (ORDER BY [企業CD],[FCｵｰﾅｰ企業CD],[仕入先CD],[大分類CD]) AS [行番号] ';
                $meisai_select .= ' FROM';
                $meisai_select .= ' unNumberedRows';
                break;
            case 10;                                 // 店舗＋仕入先＋大分類
                $result = $this->createSqlMeisai_Tenpo($requestData);
                $sql_Tenpo = $result['sql'];
                $params = array_merge($params, $result['params']);

                $result = $this->createSqlMeisai_Shiiresaki($requestData);
                $sql_Shiiresaki = $result['sql'];
                $params = array_merge($params, $result['params']);

                $result = $this->createSqlMeisai_Daibunrui($requestData);
                $sql_Daibunrui = $result['sql'];
                $params = array_merge($params, $result['params']);

                $meisai_select .= ' SELECT * FROM';
                $meisai_select .= ' ( ';

                $meisai_select .= $sql_Tenpo;

                $meisai_select .= ' UNION ';

                $meisai_select .= $sql_Shiiresaki;

                $meisai_select .= ' UNION ';

                $meisai_select .= $sql_Daibunrui;

                $meisai_select .= ' ) WK_Meisai';
                $meisai_select .= ')';
                $meisai_select .= ' , NumberedRows AS ( ';
                $meisai_select .= ' SELECT * ';
                $meisai_select .= ' , ROW_NUMBER() OVER (ORDER BY [企業CD],[店舗CD],[仕入先CD],[大分類CD]) AS [行番号] ';
                $meisai_select .= ' FROM';
                $meisai_select .= ' unNumberedRows';
                break;
            case 11;                                 // FC＋仕入先＋食材
                $result = $this->createSqlMeisai_FCOwner($requestData);
                $sql_FC = $result['sql'];
                $params = array_merge($params, $result['params']);

                $result = $this->createSqlMeisai_Shiiresaki($requestData);
                $sql_Shiiresaki = $result['sql'];
                $params = array_merge($params, $result['params']);

                $result = $this->createSqlMeisai_Shokuzai($requestData);
                $sql_Shokuzai = $result['sql'];
                $params = array_merge($params, $result['params']);

                $meisai_select .= ' SELECT * FROM';
                $meisai_select .= ' ( ';

                $meisai_select .= $sql_FC;

                $meisai_select .= ' UNION ';

                $meisai_select .= $sql_Shiiresaki;

                $meisai_select .= ' UNION ';

                $meisai_select .= $sql_Shokuzai;

                $meisai_select .= ' ) WK_Meisai';
                $meisai_select .= ')';
                $meisai_select .= ' , NumberedRows AS ( ';
                $meisai_select .= ' SELECT * ';
                $meisai_select .= ' , ROW_NUMBER() OVER (ORDER BY [企業CD],[FCｵｰﾅｰ企業CD],[仕入先CD],[企業食材CD]) AS [行番号] ';
                $meisai_select .= ' FROM';
                $meisai_select .= ' unNumberedRows';
                break;
            case 12;                                 // 店舗＋仕入先＋食材
                $result = $this->createSqlMeisai_Tenpo($requestData);
                $sql_Tenpo = $result['sql'];
                $params = array_merge($params, $result['params']);

                $result = $this->createSqlMeisai_Shiiresaki($requestData);
                $sql_Shiiresaki = $result['sql'];
                $params = array_merge($params, $result['params']);

                $result = $this->createSqlMeisai_Shokuzai($requestData);
                $sql_Shokuzai = $result['sql'];
                $params = array_merge($params, $result['params']);

                $meisai_select .= ' SELECT * FROM';
                $meisai_select .= ' ( ';

                $meisai_select .= $sql_Tenpo;

                $meisai_select .= ' UNION ';

                $meisai_select .= $sql_Shiiresaki;

                $meisai_select .= ' UNION ';

                $meisai_select .= $sql_Shokuzai;

                $meisai_select .= ' ) WK_Meisai';
                $meisai_select .= ')';
                $meisai_select .= ' , NumberedRows AS ( ';
                $meisai_select .= ' SELECT * ';
                $meisai_select .= ' , ROW_NUMBER() OVER (ORDER BY [企業CD],[店舗CD],[仕入先CD],[企業食材CD]) AS [行番号] ';
                $meisai_select .= ' FROM';
                $meisai_select .= ' unNumberedRows';
                break;
            case 13;                                // FC＋大分類＋食材
                $result = $this->createSqlMeisai_FCOwner($requestData);
                $sql_FC = $result['sql'];
                $params = array_merge($params, $result['params']);

                $result = $this->createSqlMeisai_Daibunrui($requestData);
                $sql_Daibunrui = $result['sql'];
                $params = array_merge($params, $result['params']);

                $result = $this->createSqlMeisai_Shokuzai($requestData);
                $sql_Shokuzai = $result['sql'];
                $params = array_merge($params, $result['params']);

                $meisai_select .= ' SELECT * FROM';
                $meisai_select .= ' ( ';

                $meisai_select .= $sql_FC;

                $meisai_select .= ' UNION ';

                $meisai_select .= $sql_Daibunrui;

                $meisai_select .= ' UNION ';

                $meisai_select .= $sql_Shokuzai;

                $meisai_select .= ' ) WK_Meisai';
                $meisai_select .= ')';
                $meisai_select .= ' , NumberedRows AS ( ';
                $meisai_select .= ' SELECT * ';
                $meisai_select .= ' , ROW_NUMBER() OVER (ORDER BY [企業CD],[FCｵｰﾅｰ企業CD],[大分類CD],[企業食材CD]) AS [行番号] ';
                $meisai_select .= ' FROM';
                $meisai_select .= ' unNumberedRows';
                break;
            case 14;                                 // 店舗＋大分類＋食材
                $result = $this->createSqlMeisai_Tenpo($requestData);
                $sql_Tenpo = $result['sql'];
                $params = array_merge($params, $result['params']);

                $result = $this->createSqlMeisai_Daibunrui($requestData);
                $sql_Daibunrui = $result['sql'];
                $params = array_merge($params, $result['params']);

                $result = $this->createSqlMeisai_Shokuzai($requestData);
                $sql_Shokuzai = $result['sql'];
                $params = array_merge($params, $result['params']);

                $meisai_select .= ' SELECT * FROM';
                $meisai_select .= ' ( ';

                $meisai_select .= $sql_Tenpo;

                $meisai_select .= ' UNION ';

                $meisai_select .= $sql_Daibunrui;

                $meisai_select .= ' UNION ';

                $meisai_select .= $sql_Shokuzai;

                $meisai_select .= ' ) WK_Meisai';
                $meisai_select .= ')';
                $meisai_select .= ' , NumberedRows AS ( ';
                $meisai_select .= ' SELECT * ';
                $meisai_select .= ' , ROW_NUMBER() OVER (ORDER BY [企業CD],[店舗CD],[大分類CD],[企業食材CD]) AS [行番号] ';
                $meisai_select .= ' FROM';
                $meisai_select .= ' unNumberedRows';
                break;
            case 15;                                // FC＋仕入先＋大分類＋食材
                $result = $this->createSqlMeisai_FCOwner($requestData);
                $sql_FC = $result['sql'];
                $params = array_merge($params, $result['params']);

                $result = $this->createSqlMeisai_Shiiresaki($requestData);
                $sql_Shiiresaki = $result['sql'];
                $params = array_merge($params, $result['params']);

                $result = $this->createSqlMeisai_Daibunrui($requestData);
                $sql_Daibunrui = $result['sql'];
                $params = array_merge($params, $result['params']);

                $result = $this->createSqlMeisai_Shokuzai($requestData);
                $sql_Shokuzai = $result['sql'];
                $params = array_merge($params, $result['params']);

                $meisai_select .= ' SELECT * FROM';
                $meisai_select .= ' ( ';

                $meisai_select .= $sql_FC;

                $meisai_select .= ' UNION ';

                $meisai_select .= $sql_Shiiresaki;

                $meisai_select .= ' UNION ';

                $meisai_select .= $sql_Daibunrui;

                $meisai_select .= ' UNION ';

                $meisai_select .= $sql_Shokuzai;

                $meisai_select .= ' ) WK_Meisai';
                $meisai_select .= ')';
                $meisai_select .= ' , NumberedRows AS ( ';
                $meisai_select .= ' SELECT * ';
                $meisai_select .= ' , ROW_NUMBER() OVER (ORDER BY [企業CD],[FCｵｰﾅｰ企業CD],[仕入先CD],[大分類CD],[企業食材CD]) AS [行番号] ';
                $meisai_select .= ' FROM';
                $meisai_select .= ' unNumberedRows';
                break;
            case 16;                                 // 店舗＋仕入先＋大分類＋食材
                $result = $this->createSqlMeisai_Tenpo($requestData);
                $sql_Tenpo = $result['sql'];
                $params = array_merge($params, $result['params']);

                $result = $this->createSqlMeisai_Shiiresaki($requestData);
                $sql_Shiiresaki = $result['sql'];
                $params = array_merge($params, $result['params']);

                $result = $this->createSqlMeisai_Daibunrui($requestData);
                $sql_Daibunrui = $result['sql'];
                $params = array_merge($params, $result['params']);

                $result = $this->createSqlMeisai_Shokuzai($requestData);
                $sql_Shokuzai = $result['sql'];
                $params = array_merge($params, $result['params']);

                $meisai_select .= ' SELECT * FROM';
                $meisai_select .= ' ( ';

                $meisai_select .= $sql_Tenpo;

                $meisai_select .= ' UNION ';

                $meisai_select .= $sql_Shiiresaki;

                $meisai_select .= ' UNION ';

                $meisai_select .= $sql_Daibunrui;

                $meisai_select .= ' UNION ';

                $meisai_select .= $sql_Shokuzai;

                $meisai_select .= ' ) WK_Meisai';
                $meisai_select .= ')';
                $meisai_select .= ' , NumberedRows AS ( ';
                $meisai_select .= ' SELECT * ';
                $meisai_select .= ' , ROW_NUMBER() OVER (ORDER BY [企業CD],[店舗CD],[仕入先CD],[大分類CD],[企業食材CD]) AS [行番号] ';
                $meisai_select .= ' FROM';
                $meisai_select .= ' unNumberedRows';
                break;
        }

        $priceSettingTaniFlg_FCOwner = [1, 3, 5, 7, 9, 11, 13, 15];

        //SQL構築(表示用リスト取得)
        $sql = <<<PARTS
WITH unNumberedRows AS (__MEISAI_SELECT__) SELECT *, :priceSettingTani AS 価格設定単位 FROM NumberedRows WHERE [行番号] BETWEEN 0 AND 1000 ORDER BY [行番号]
PARTS;

        $sql = str_replace('__MEISAI_SELECT__', $meisai_select, $sql);

        //プリペアドステートメント（※タイムアウトを120秒に指定）
        $stmt = $this->prepareForBatch($sql, 120);
        foreach ($params as $key => $value) {
            if ($value['type'] === 'int') {
                $stmt->bindIntValue($key, $value['value']);
            } elseif ($value['type'] === 'like') {
                $value['value'] = $this->formatToFuzzySearch($value['value']);
                $stmt->bindStrValue($key, $value['value']);
            } else {
                $stmt->bindStrValue($key, $value['value']);
            }
        }
        if (in_array($priceSettingTaniFlg, $priceSettingTaniFlg_FCOwner)) {
            //TODO:createSqlMeisai_FCOwnerの分
            $this->bindSelectedTenpoValue($stmt, $requestData['fcmode'], TenpoKubun::TENPO, $requestData['baseDate'], 'prefix');
        }
        $stmt->bindIntValue('priceSettingTani', $requestData['priceSettingTani']);
        return $stmt;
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

    //region uploadFileメソッドでの利用メソッド
    /**
     * [L_アップロードログF] への登録処理。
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

    //region waitUploadメソッドでの利用メソッド
    /**
     * [L_アップロードログF].[処理ｽﾃｰﾀｽ] の取得処理。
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

    //region loadHistoryLayerメソッドでの利用メソッド
    /**
     * [L_ダウンロードログF] の取得処理。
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
     * [L_ダウンロードログF] の取得処理（ダウンロードファイルパスの取得）。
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
