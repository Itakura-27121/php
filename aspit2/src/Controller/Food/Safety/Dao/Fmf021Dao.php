<?php
/**
 * Aspit
 */
declare(strict_types=1);

namespace App\Controller\Food\Safety\Dao;

//インポート
use App\Common\Dao\Food\BaseAspitFoodDao;
use App\Common\Dao\ParameterInfoList;
use App\Common\Enum\UserType;
use App\Common\Exception\AspitDatabaseException;
use App\Common\Exception\AspitDatabaseUnexpectedException;
use App\Common\Exception\AspitNoRecordException;
use App\Common\Item\AspitItem;


/**
 * 「商品情報変更履歴（商品情報登録）」画面のDAOクラス。
 *
 * @category DataAccessObject
 * @version  Rev 23.9.19  V2A9-98 食の安心情報サービス　リニューアル（s-1162） 新規作成 by 川村
 * @version  Rev 23.9.19  V2A9-98 食の安心情報サービス　リニューアル（s-1162） 新規作成 by 吉村
 * @version  Rev 25.1.20  V2A9-1156 食の安心情報サービス機能拡張の件（s-1371） by 川村
 */
class Fmf021Dao extends BaseAspitFoodDao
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

    //region indexでの利用を想定したメソッド群

    /**
     * ヘッダ情報の取得処理
     *
     * @param array $requestData リクエストデータ
     * @return array
     * @throws AspitDatabaseException DBエラー発生時
     * @throws AspitNoRecordException レコード無し時
     */
    public function selectHeaderData(array $requestData): array
    {
        //SQL構築
        if ($requestData['dataType'] === UserType::SHIIRE) {
            $sql = <<<SQL
SELECT
 CASE [メーカーコード区分]
 WHEN 1 THEN '7桁JANメーカーコード'
 WHEN 2 THEN '9桁JANメーカーコード'
 WHEN 3 THEN 'JANメーカーコードなし'
 WHEN 4 THEN '10桁JANメーカーコード'
 END AS メーカーコード区分名称
,[メーカーコード]
,[メーカープライベートコード]
,[共通商品コード]
,[メーカー名（正式メーカー名）]
,[商品名・長]
,CASE WHEN EXISTS (
SELECT * FROM [M_FDBITF情報] WITH(NOLOCK)
 WHERE [M_FDBITF情報].[業者CD] = [M_FDB商品情報_商品基本他].[業者CD]
 AND [M_FDBITF情報].[メーカーコード] = [M_FDB商品情報_商品基本他].[メーカーコード]
 AND [M_FDBITF情報].[メーカープライベートコード] = [M_FDB商品情報_商品基本他].[メーカープライベートコード]
 AND [M_FDBITF情報].[共通商品コード] = [M_FDB商品情報_商品基本他].[共通商品コード]
) THEN 1 ELSE 0 END AS ITF情報有無
,CASE WHEN EXISTS (
SELECT * FROM [M_FDB内訳情報] WITH(NOLOCK)
 WHERE [M_FDB内訳情報].[業者CD] = [M_FDB商品情報_商品基本他].[業者CD]
 AND [M_FDB内訳情報].[メーカーコード] = [M_FDB商品情報_商品基本他].[メーカーコード]
 AND [M_FDB内訳情報].[メーカープライベートコード] = [M_FDB商品情報_商品基本他].[メーカープライベートコード]
 AND [M_FDB内訳情報].[共通商品コード] = [M_FDB商品情報_商品基本他].[共通商品コード]
) THEN 1 ELSE 0 END AS 内訳情報有無
,CASE WHEN EXISTS (
SELECT * FROM [M_FDB画像情報] WITH(NOLOCK)
 WHERE [M_FDB画像情報].[業者CD] = [M_FDB商品情報_商品基本他].[業者CD]
 AND [M_FDB画像情報].[メーカーコード] = [M_FDB商品情報_商品基本他].[メーカーコード]
 AND [M_FDB画像情報].[メーカープライベートコード] = [M_FDB商品情報_商品基本他].[メーカープライベートコード]
 AND [M_FDB画像情報].[共通商品コード] = [M_FDB商品情報_商品基本他].[共通商品コード]
) THEN 1 ELSE 0 END AS 画像情報有無
 FROM [M_FDB商品情報_商品基本他] WITH(NOLOCK)
 WHERE [業者CD] = :comCode
 AND [メーカーコード] = :makerCode
 AND [メーカープライベートコード] = :makerPrivateCode
 AND [共通商品コード] = :commonItemCode
SQL;
        } else {
            $sql = <<<SQL
SELECT
 CASE [メーカーコード区分]
 WHEN 1 THEN '7桁JANメーカーコード'
 WHEN 2 THEN '9桁JANメーカーコード'
 WHEN 3 THEN 'JANメーカーコードなし'
 WHEN 4 THEN '10桁JANメーカーコード'
 END AS メーカーコード区分名称
,[メーカーコード]
,[メーカープライベートコード]
,[共通商品コード]
,[メーカー名（正式メーカー名）]
,[商品名・長]
,CASE WHEN EXISTS (
SELECT * FROM [M_FDBITF情報_企業] WITH(NOLOCK)
 WHERE [M_FDBITF情報_企業].[企業CD] = [M_FDB商品情報_商品基本他_企業].[企業CD]
 AND [M_FDBITF情報_企業].[メーカーコード] = [M_FDB商品情報_商品基本他_企業].[メーカーコード]
 AND [M_FDBITF情報_企業].[メーカープライベートコード] = [M_FDB商品情報_商品基本他_企業].[メーカープライベートコード]
 AND [M_FDBITF情報_企業].[共通商品コード] = [M_FDB商品情報_商品基本他_企業].[共通商品コード]
) THEN 1 ELSE 0 END AS ITF情報有無
,CASE WHEN EXISTS (
SELECT * FROM [M_FDB内訳情報_企業] WITH(NOLOCK)
 WHERE [M_FDB内訳情報_企業].[企業CD] = [M_FDB商品情報_商品基本他_企業].[企業CD]
 AND [M_FDB内訳情報_企業].[メーカーコード] = [M_FDB商品情報_商品基本他_企業].[メーカーコード]
 AND [M_FDB内訳情報_企業].[メーカープライベートコード] = [M_FDB商品情報_商品基本他_企業].[メーカープライベートコード]
 AND [M_FDB内訳情報_企業].[共通商品コード] = [M_FDB商品情報_商品基本他_企業].[共通商品コード]
) THEN 1 ELSE 0 END AS 内訳情報有無
,CASE WHEN EXISTS (
SELECT * FROM [M_FDB画像情報_企業] WITH(NOLOCK)
 WHERE [M_FDB画像情報_企業].[企業CD] = [M_FDB商品情報_商品基本他_企業].[企業CD]
 AND [M_FDB画像情報_企業].[メーカーコード] = [M_FDB商品情報_商品基本他_企業].[メーカーコード]
 AND [M_FDB画像情報_企業].[メーカープライベートコード] = [M_FDB商品情報_商品基本他_企業].[メーカープライベートコード]
 AND [M_FDB画像情報_企業].[共通商品コード] = [M_FDB商品情報_商品基本他_企業].[共通商品コード]
) THEN 1 ELSE 0 END AS 画像情報有無
 FROM [M_FDB商品情報_商品基本他_企業] WITH(NOLOCK)
 WHERE [企業CD] = :comCode
 AND [メーカーコード] = :makerCode
 AND [メーカープライベートコード] = :makerPrivateCode
 AND [共通商品コード] = :commonItemCode
SQL;
        }
        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindIntValue('comCode', $requestData['comCode']);
        $stmt->bindStrValue('makerCode', $requestData['makerCode']);
        $stmt->bindStrValue('makerPrivateCode', $requestData['makerPrivateCode']);
        $stmt->bindStrValue('commonItemCode', $requestData['commonItemCode']);

        //１行の全項目取得
        return $stmt->selectFirstRow();
    }

    /**
     * ITFコードリストの取得処理
     *
     * @param array $requestData リクエストデータ
     * @return array ITFコードリスト
     * @throws AspitDatabaseException DBエラー発生時
     */
    public function selectItfCodeList(array $requestData): array
    {
        //SQL構築
        if ($requestData['dataType'] === UserType::SHIIRE) {
            $sql = <<<SQL
SELECT [ITFコード] AS CODE,[ITFコード] AS VAL FROM [M_FDBITF情報] WITH(NOLOCK)
 WHERE [業者CD] = :comCode
 AND [メーカーコード] = :makerCode
 AND [メーカープライベートコード] = :makerPrivateCode
 AND [共通商品コード] = :commonItemCode
 ORDER BY [ITFコード]
SQL;
        } else {
            $sql = <<<SQL
SELECT [ITFコード] AS CODE,[ITFコード] AS VAL FROM [M_FDBITF情報_企業] WITH(NOLOCK)
 WHERE [企業CD] = :comCode
 AND [メーカーコード] = :makerCode
 AND [メーカープライベートコード] = :makerPrivateCode
 AND [共通商品コード] = :commonItemCode
 ORDER BY [ITFコード]
SQL;
        }
        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindIntValue('comCode', $requestData['comCode']);
        $stmt->bindStrValue('makerCode', $requestData['makerCode']);
        $stmt->bindStrValue('makerPrivateCode', $requestData['makerPrivateCode']);
        $stmt->bindStrValue('commonItemCode', $requestData['commonItemCode']);

        //key-value取得
        return $stmt->selectKeyValueData();
    }

    /**
     * 内訳商品のメーカープライベートコードリストの取得処理
     *
     * @param array $requestData リクエストデータ
     * @return array 内訳商品のメーカープライベートコードリスト
     * @throws AspitDatabaseException DBエラー発生時
     */
    public function selectUchiwakeCodeList(array $requestData): array
    {
        //SQL構築
        if ($requestData['dataType'] === UserType::SHIIRE) {
            $sql = <<<SQL
SELECT [内訳商品のメーカープライベートコード] AS CODE,[内訳商品のメーカープライベートコード] AS VAL FROM [M_FDB内訳情報] WITH(NOLOCK)
 WHERE [業者CD] = :comCode
 AND [メーカーコード] = :makerCode
 AND [メーカープライベートコード] = :makerPrivateCode
 AND [共通商品コード] = :commonItemCode
 ORDER BY [内訳商品のメーカープライベートコード]
SQL;
        } else {
            $sql = <<<SQL
SELECT [内訳商品のメーカープライベートコード] AS CODE,[内訳商品のメーカープライベートコード] AS VAL FROM [M_FDB内訳情報_企業] WITH(NOLOCK)
 WHERE [企業CD] = :comCode
 AND [メーカーコード] = :makerCode
 AND [メーカープライベートコード] = :makerPrivateCode
 AND [共通商品コード] = :commonItemCode
 ORDER BY [内訳商品のメーカープライベートコード]
SQL;
        }
        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindIntValue('comCode', $requestData['comCode']);
        $stmt->bindStrValue('makerCode', $requestData['makerCode']);
        $stmt->bindStrValue('makerPrivateCode', $requestData['makerPrivateCode']);
        $stmt->bindStrValue('commonItemCode', $requestData['commonItemCode']);

        //key-value取得
        return $stmt->selectKeyValueData();
    }

    /**
     * 画像区分リストの取得処理
     *
     * @param array $requestData リクエストデータ
     * @return array 画像区分リスト
     * @throws AspitDatabaseException DBエラー発生時
     */
    public function selectImageKubunList(array $requestData): array
    {
        //SQL構築
        if ($requestData['dataType'] === UserType::SHIIRE) {
            $sql = <<<SQL
SELECT [画像区分] AS CODE,[画像区分] AS VAL FROM [M_FDB画像情報] WITH(NOLOCK)
 WHERE [業者CD] = :comCode
 AND [メーカーコード] = :makerCode
 AND [メーカープライベートコード] = :makerPrivateCode
 AND [共通商品コード] = :commonItemCode
 ORDER BY [画像区分]
SQL;
        } else {
            $sql = <<<SQL
SELECT [画像区分] AS CODE,[画像区分] AS VAL FROM [M_FDB画像情報_企業] WITH(NOLOCK)
 WHERE [企業CD] = :comCode
 AND [メーカーコード] = :makerCode
 AND [メーカープライベートコード] = :makerPrivateCode
 AND [共通商品コード] = :commonItemCode
 ORDER BY [画像区分]
SQL;
        }
        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindIntValue('comCode', $requestData['comCode']);
        $stmt->bindStrValue('makerCode', $requestData['makerCode']);
        $stmt->bindStrValue('makerPrivateCode', $requestData['makerPrivateCode']);
        $stmt->bindStrValue('commonItemCode', $requestData['commonItemCode']);

        //key-value取得
        return $stmt->selectKeyValueData();
    }
    //endregion

    //region loadMeisaiでの利用を想定したメソッド群

    /**
     * [M_FDBﾏｽﾀ項目名管理]のレコードリスト取得処理
     *
     * ただし、以下は除く
     * ・メーカーコード区分
     * ・メーカーコード
     * ・メーカープライベートコード
     * ・共通商品コード
     * ・ITFコード
     * ・内訳商品のメーカープライベートコード
     * ・画像区分
     * ・アレルギー物質：まつたけ（アレルゲン推奨品目の変更による個別非表示）
     *
     * @param array $requestData リクエストデータ
     * @return array [M_FDBﾏｽﾀ項目名管理]のレコードリスト
     * @throws AspitDatabaseException DBエラー発生時
     */
    public function selectMasterColumnList(array $requestData): array
    {
        $aspitSession = $this->getAspitSession();
        //SQL構築
        $sql = <<<SQL
SELECT
 [M_FDBﾏｽﾀ項目名管理].[項目連番]
,[M_FDBﾏｽﾀ項目名管理].[表示用項目名]
,[M_FDBﾏｽﾀ項目名管理].[ｶﾃｺﾞﾘｰCD]
,[M_FDBﾏｽﾀｶﾃｺﾞﾘｰ管理].[ｶﾃｺﾞﾘｰ名称]
,[M_FDBﾏｽﾀ項目名管理].[表示順]
,[M_FDBﾏｽﾀ項目名管理].[登録ﾃｰﾌﾞﾙ名]
,[M_FDBﾏｽﾀ項目名管理].[項目名]
,[M_FDBﾏｽﾀ項目名管理].[型区分]
,0 AS 非公開フラグ
 FROM [M_FDBﾏｽﾀ項目名管理] WITH(NOLOCK)
 LEFT JOIN [M_FDBﾏｽﾀｶﾃｺﾞﾘｰ管理] WITH(NOLOCK)
 ON [M_FDBﾏｽﾀｶﾃｺﾞﾘｰ管理].[ﾏｽﾀ識別CD] = [M_FDBﾏｽﾀ項目名管理].[ﾏｽﾀ識別CD]
 AND [M_FDBﾏｽﾀｶﾃｺﾞﾘｰ管理].[ｶﾃｺﾞﾘｰCD] = [M_FDBﾏｽﾀ項目名管理].[ｶﾃｺﾞﾘｰCD]
 WHERE [M_FDBﾏｽﾀ項目名管理].[ﾏｽﾀ識別CD] = :masterIdCode
 AND [M_FDBﾏｽﾀ項目名管理].[項目連番] NOT IN (1,2,3,4)
 ORDER BY
 [M_FDBﾏｽﾀ項目名管理].[ｶﾃｺﾞﾘｰCD]
,[M_FDBﾏｽﾀ項目名管理].[表示順]
SQL;
        $parameterInfoList = new ParameterInfoList();
        $parameterInfoList->addIntValue('masterIdCode', $requestData['masterIdCode']);

        $list = [];
        if ($requestData['hideQuality']) {
            $list[] = '品質公開項目 = 1';
        }
        if ($requestData['hidePrice']) {
            $list[] = '価格公開項目 = 1';
        }

        $search = '0 AS 非公開フラグ';
        switch ($aspitSession->workUserType()) {
            case UserType::MAKER:
                //メーカーの場合は非公開無し
                break;
            case UserType::TENPO:
                $replace = 'CASE WHEN EXISTS ';
                $replace .= "(SELECT * FROM [M_FDB商品情報条件設定_非公開項目] AS 非公開";
                $replace .= " WHERE 非公開.[企業CD] = :kigyoCode";
                $replace .= " AND 非公開.[FC区分] IN (:fcKubun, 9)";
                $replace .= " AND 非公開.[ﾏｽﾀ識別CD] = [M_FDBﾏｽﾀ項目名管理].[ﾏｽﾀ識別CD]";
                $replace .= " AND 非公開.[項目連番] = [M_FDBﾏｽﾀ項目名管理].[項目連番]";
                $replace .= " AND ISNULL(非公開.[PB/NB分類ｺｰﾄﾞ], '') IN ('', '9', :pbNbKubun)";
                $replace .= ")";
                $replace .= ' THEN 1';
                if ($list) {
                    $replace .= ' WHEN ' . implode(' OR ', $list);
                    $replace .= ' THEN 2';
                }
                $replace .= ' ELSE 0';
                $replace .= ' END AS 非公開フラグ';
                $sql = str_replace($search, $replace, $sql);
                $parameterInfoList->addIntValue('kigyoCode', $aspitSession->workComCode());
                $parameterInfoList->addIntValue('fcKubun', $this->selectShinFcKubun());
                $parameterInfoList->addIntValue('pbNbKubun', $this->selectPbNbKubun($requestData));
                break;
            default:
                if ($list) {
                    $replace = 'CASE WHEN ' . implode(' OR ', $list) . ' THEN 2 ELSE 0 END AS 非公開フラグ';
                    $sql = str_replace($search, $replace, $sql);
                }
                break;
        }

        switch ($requestData['masterIdCode']) {
            case 1:
            case 2:
            case 3:
                $sql = str_replace('NOT IN (1,2,3,4)', 'NOT IN (1,2,3,4,5)', $sql);
                break;
            default:
                //以下も取得しない
                //・項目連番=189：アレルギー物質：まつたけ
                $sql = str_replace('NOT IN (1,2,3,4)', 'NOT IN (1,2,3,4,189)', $sql);
                break;
        }
        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindParameterInfoList($parameterInfoList);
        //複数項目取得
        return $stmt->selectArrayData();
    }

    /**
     * [M_店舗].[真FC区分]の取得処理
     *
     * ※店舗ユーザの場合のみ利用
     *
     * @return string 真FC区分
     * @throws AspitDatabaseException DBエラー発生時
     */
    private function selectShinFcKubun(): string
    {
        $aspitSession = $this->getAspitSession();
        $sql = 'SELECT [真FC区分] FROM [M_店舗] WHERE [企業CD] = :kigyoCode AND [店舗CD] = :tenpoCode';
        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindIntValue('kigyoCode', $aspitSession->workComCode());
        $stmt->bindIntValue('tenpoCode', $aspitSession->workBrcCode());
        try {
            //単一項目取得
            return $stmt->selectFirstData();
        } catch (AspitNoRecordException $e) {
            return '0';
        }
    }

    /**
     * PB/NB区分の取得処理
     *
     * ※店舗ユーザの場合のみ利用
     *
     * @param array $requestData リクエストデータ
     * @return string PB/NB分類コード
     * @throws AspitDatabaseException DBエラー発生時
     */
    private function selectPbNbKubun(array $requestData): string
    {
        $aspitSession = $this->getAspitSession();
        //SQL構築
        $sql = <<<SQL
SELECT Max([M_企業食材].[商品区分])
 FROM [M_企業食材] WITH(NOLOCK)
 INNER JOIN [M_業者企業食材] WITH(NOLOCK)
 ON [M_業者企業食材].[企業CD] = [M_企業食材].[企業CD]
 AND [M_業者企業食材].[企業食材CD] = [M_企業食材].[企業食材CD]
 WHERE EXISTS
(SELECT * FROM
 (SELECT [業者CD],[企業CD],[業者食材CD]
  FROM [M_FDB商品関連_企業] WITH(NOLOCK)
  WHERE [企業CD] = :kigyoCode_1
  AND [メーカーコード] = :makerCode_1
  AND [メーカープライベートコード] = :makerPrivateCode_1
  AND [共通商品コード] = :commonItemCode_1
  UNION
  SELECT [業者CD], :kigyoCode_0 AS 企業CD, [業者食材CD]
  FROM [M_FDB商品関連] WITH(NOLOCK)
  WHERE [企業CD] IN (0, :kigyoCode_2)
  AND [メーカーコード] = :makerCode_2
  AND [メーカープライベートコード] = :makerPrivateCode_2
  AND [共通商品コード] = :commonItemCode_2
  GROUP BY [業者CD], [業者食材CD]
 ) AS 商品関連
 WHERE 商品関連.[企業CD] = [M_業者企業食材].[企業CD]
 AND 商品関連.[業者CD] = [M_業者企業食材].[業者CD]
 AND 商品関連.[業者食材CD] = [M_業者企業食材].[業者食材CD]
)
SQL;
        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindIntValue('kigyoCode_0', $aspitSession->workComCode());
        $stmt->bindIntValue('kigyoCode_1', $aspitSession->workComCode());
        $stmt->bindIntValue('kigyoCode_2', $aspitSession->workComCode());
        $stmt->bindStrValue('makerCode_1', $requestData['makerCode']);
        $stmt->bindStrValue('makerCode_2', $requestData['makerCode']);
        $stmt->bindStrValue('makerPrivateCode_1', $requestData['makerPrivateCode']);
        $stmt->bindStrValue('makerPrivateCode_2', $requestData['makerPrivateCode']);
        $stmt->bindStrValue('commonItemCode_1', $requestData['commonItemCode']);
        $stmt->bindStrValue('commonItemCode_2', $requestData['commonItemCode']);
        try {
            //単一項目取得
            return $stmt->selectFirstData();
        } catch (AspitNoRecordException $e) {
            //M_FDB商品関連_企業、M_FDB商品関連 にどちらにも無い場合規定値とする。
            return '0';
        }
    }

    /**
     * [変更日付],[ﾕｰｻﾞID]のリスト取得処理
     *
     * @param array $requestData      リクエストデータ
     * @param array $masterColumnList [M_FDBﾏｽﾀ項目名管理]のレコードリスト
     * @return array [変更日付],[ﾕｰｻﾞID]のリスト
     * @throws AspitDatabaseException DBエラー発生時
     */
    public function selectHistoryList(array $requestData, array $masterColumnList): array
    {
        //登録テーブル名のリストを取得
        $historyTableNameList = array_unique(array_map(function ($item) use ($requestData) {
            if ($requestData['dataType'] === UserType::SHIIRE) {
                return str_replace('M_', 'M_履歴_', $item['登録ﾃｰﾌﾞﾙ名']);
            } else {
                return str_replace('M_', 'M_履歴_', $item['登録ﾃｰﾌﾞﾙ名']) . '_企業';
            }
        }, $masterColumnList));

        $parameterInfoList = new ParameterInfoList();
        $template = /** @lang text */
            <<<'TEMPLATE'
SELECT [変更日付],[ﾕｰｻﾞID] FROM [%1$s] WITH(NOLOCK)
 WHERE [業者CD] = :comCode_%2$s
 AND [メーカーコード] = :makerCode_%2$s
 AND [メーカープライベートコード] = :makerPrivateCode_%2$s
 AND [共通商品コード] = :commonItemCode_%2$s
TEMPLATE;
        if ($requestData['dataType'] === UserType::HONBU) {
            $template = str_replace('[業者CD]', '[企業CD]', $template);
        }
        switch ($requestData['masterIdCode']) {
            case 1: //ITF情報
                $template .= ' AND [ITFコード] = :itfCode_%2$s';
                break;
            case 2: //内訳情報
                $template .= ' AND [内訳商品のメーカープライベートコード] = :uchiwakeCode_%2$s';
                break;
            case 3: //画像情報
                $template .= ' AND [画像区分] = :imageKubun_%2$s';
                break;
            default:
                //[ﾏｽﾀ識別CD]＝0の時は無し
                break;
        }
        $list = [];
        foreach ($historyTableNameList as $idx => $historyTableName) {
            $key = str_pad((string)$idx, 3, '0', STR_PAD_LEFT);
            $list[] = sprintf($template, $historyTableName, $key);
            $parameterInfoList->addIntValue("comCode_$key", $requestData['comCode']);
            $parameterInfoList->addStrValue("makerCode_$key", $requestData['makerCode']);
            $parameterInfoList->addStrValue("makerPrivateCode_$key", $requestData['makerPrivateCode']);
            $parameterInfoList->addStrValue("commonItemCode_$key", $requestData['commonItemCode']);
            switch ($requestData['masterIdCode']) {
                case 1: //ITF情報
                    $parameterInfoList->addStrValue("itfCode_$key", $requestData['itfCode']);
                    break;
                case 2: //内訳情報
                    $parameterInfoList->addStrValue("uchiwakeCode_$key", $requestData['uchiwakeCode']);
                    break;
                case 3: //画像情報
                    $parameterInfoList->addStrValue("imageKubun_$key", $requestData['imageKubun']);
                    break;
                default:
                    //[ﾏｽﾀ識別CD]＝0の時は無し
                    break;
            }
        }
        $sql = implode(' UNION ', $list);
        $sql .= ' ORDER BY [変更日付] DESC,[ﾕｰｻﾞID]';

        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindParameterInfoList($parameterInfoList);
        //複数項目取得
        return $stmt->selectArrayData();
    }

    /**
     * 現在の設定内容のレコード取得処理
     *
     * @param array $requestData      リクエストデータ
     * @param array $masterColumnList [M_FDBﾏｽﾀ項目名管理]のレコードリスト
     * @return array 現在の設定内容のレコード
     * @throws AspitDatabaseException DBエラー発生時
     */
    public function selectCurrentData(array $requestData, array $masterColumnList): array
    {
        //マスタコードリストの取得
        $masterCodeListList = $this->selectMasterCodeListList($requestData['masterIdCode']);

        //登録テーブル名のリストを取得
        $masterTableNameList = array_unique(array_map(function ($item) use ($requestData) {
            if ($requestData['dataType'] === UserType::SHIIRE) {
                return $item['登録ﾃｰﾌﾞﾙ名'];
            } else {
                return $item['登録ﾃｰﾌﾞﾙ名'] . '_企業';
            }
        }, $masterColumnList));
        //最初の登録テーブルをメインテーブルとして扱う
        $mainTable = $masterTableNameList[0];

        //SELECT句用
        $selectList = array_map(function (array $item) use ($requestData) {
            if ($item['非公開フラグ']) {
                return "null AS [col_{$item['項目連番']}]";
            }
            if ($requestData['dataType'] === UserType::SHIIRE) {
                return "[{$item['登録ﾃｰﾌﾞﾙ名']}].[{$item['項目名']}] AS [col_{$item['項目連番']}]";
            } else {
                return "[{$item['登録ﾃｰﾌﾞﾙ名']}_企業].[{$item['項目名']}] AS [col_{$item['項目連番']}]";
            }
        }, $masterColumnList);
        $selectList[] = "[$mainTable].[更新日付]";
        $selectList[] = "[$mainTable].[ﾕｰｻﾞID]";
        //FROM句用
        $from = '';
        foreach ($masterTableNameList as $tableName) {
            if ($from) {
                if (strpos($tableName, 'M_FDBASPIT使用期間') === 0) {
                    $from .= " LEFT JOIN [$tableName] WITH(NOLOCK)";
                } else {
                    $from .= " INNER JOIN [$tableName] WITH(NOLOCK)";
                }
                $from .= " ON [$tableName].[業者CD] = [$mainTable].[業者CD]";
                $from .= " AND [$tableName].[メーカーコード] = [$mainTable].[メーカーコード]";
                $from .= " AND [$tableName].[メーカープライベートコード] = [$mainTable].[メーカープライベートコード]";
                $from .= " AND [$tableName].[共通商品コード] = [$mainTable].[共通商品コード]";
                switch ($requestData['masterIdCode']) {
                    case 1: //ITF情報
                        $from .= " AND [$tableName].[ITFコード] = [$mainTable].[ITFコード]";
                        break;
                    case 2: //内訳情報
                        $from .= " AND [$tableName].[内訳商品のメーカープライベートコード] = [$mainTable].[内訳商品のメーカープライベートコード]";
                        break;
                    case 3: //画像情報
                        $from .= " AND [$tableName].[画像区分] = [$mainTable].[画像区分]";
                        break;
                    default:
                        //[ﾏｽﾀ識別CD]＝0の時は無し
                        break;
                }
            } else {
                $from = "[$tableName] WITH(NOLOCK)";
            }
        }


        //SQL構築
        $sql = 'SELECT ' . implode(',', $selectList);
        $sql .= ' FROM ' . $from;
        $sql .= " WHERE [$mainTable].[業者CD] = :comCode";
        $sql .= " AND [$mainTable].[メーカーコード] = :makerCode";
        $sql .= " AND [$mainTable].[メーカープライベートコード] = :makerPrivateCode";
        $sql .= " AND [$mainTable].[共通商品コード] = :commonItemCode";
        switch ($requestData['masterIdCode']) {
            case 1: //ITF情報
                $sql .= " AND [$mainTable].[ITFコード] = :itfCode";
                break;
            case 2: //内訳情報
                $sql .= " AND [$mainTable].[内訳商品のメーカープライベートコード] = :uchiwakeCode";
                break;
            case 3: //画像情報
                $sql .= " AND [$mainTable].[画像区分] = :imageKubun";
                break;
        }
        if ($requestData['dataType'] === UserType::HONBU) {
            $sql = str_replace('[業者CD]', '[企業CD]', $sql);
        }
        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindIntValue('comCode', $requestData['comCode']);
        $stmt->bindStrValue('makerCode', $requestData['makerCode']);
        $stmt->bindStrValue('makerPrivateCode', $requestData['makerPrivateCode']);
        $stmt->bindStrValue('commonItemCode', $requestData['commonItemCode']);
        switch ($requestData['masterIdCode']) {
            case 1: //ITF情報
                $stmt->bindStrValue('itfCode', $requestData['itfCode']);
                break;
            case 2: //内訳情報
                $stmt->bindStrValue('uchiwakeCode', $requestData['uchiwakeCode']);
                break;
            case 3: //画像情報
                $stmt->bindStrValue('imageKubun', $requestData['imageKubun']);
                break;
        }
        try {
            //１行の全項目取得
            return Fmf021Dao::array_map_with_key(function ($value, $key) use ($masterCodeListList) {
                if (array_key_exists($key, $masterCodeListList)) {
                    $masterCodeList = $masterCodeListList[$key];
                    if (array_key_exists($value, $masterCodeList)) {
                        return $masterCodeList[$value];
                    } else {
                        return '';
                    }
                } else {
                    return Fmf021Dao::zeroFormat($value);
                }
            }, $stmt->selectFirstRow());
        } catch (AspitNoRecordException $e) {
            throw new AspitDatabaseUnexpectedException();
        }
    }
    //endregion

    //region getMeisaiDataでの利用を想定したメソッド群
    /**
     * 履歴データの取得処理
     *
     * @param array $requestData      リクエストデータ
     * @param array $masterColumnList [M_FDBﾏｽﾀ項目名管理]のレコードリスト
     * @return array 『キー：'col_'+[M_FDBﾏｽﾀ項目名管理].[項目連番]、値：履歴データ』の配列
     * @throws AspitDatabaseException DBエラー発生時
     */
    public function selectHistoryData(array $requestData, array $masterColumnList): array
    {
        //マスタコードリストの取得
        $masterCodeListList = $this->selectMasterCodeListList($requestData['masterIdCode']);

        //登録テーブル名のリストを取得
        $masterTableNameList = array_unique(array_map(function ($item) {
            return $item['登録ﾃｰﾌﾞﾙ名'];
        }, $masterColumnList));

        $data = [];
        foreach ($masterTableNameList as $masterTableName) {
            if ($requestData['dataType'] === UserType::SHIIRE) {
                $tableName = $masterTableName;
            } else {
                $tableName = $masterTableName . '_企業';
            }
            $historyTableName = str_replace('M_', 'M_履歴_', $tableName);
            $selectedColumnList = array_filter($masterColumnList, function (array $item) use ($masterTableName) {
                return $item['登録ﾃｰﾌﾞﾙ名'] === $masterTableName;
            });

            //SELECT句用
            $selectList = array_map(function (array $item) {
                if ($item['非公開フラグ']) {
                    return "null AS [col_{$item['項目連番']}]";
                }
                return "[{$item['項目名']}] AS [col_{$item['項目連番']}]";
            }, $selectedColumnList);

            //SQL構築
            $sql = 'SELECT ' . implode(',', $selectList);
            $sql .= " FROM [$historyTableName] WITH(NOLOCK)";
            $sql .= " WHERE [業者CD] = :comCode";
            $sql .= " AND [メーカーコード] = :makerCode";
            $sql .= " AND [メーカープライベートコード] = :makerPrivateCode";
            $sql .= " AND [共通商品コード] = :commonItemCode";
            switch ($requestData['masterIdCode']) {
                case 1: //ITF情報
                    $sql .= " AND [ITFコード] = :itfCode";
                    break;
                case 2: //内訳情報
                    $sql .= " AND [内訳商品のメーカープライベートコード] = :uchiwakeCode";
                    break;
                case 3: //画像情報
                    $sql .= " AND [画像区分] = :imageKubun";
                    break;
            }
            $sql .= " AND [変更日付] = :historyDate";
            $sql .= " AND [ﾕｰｻﾞID] = :historyUser";
            if ($requestData['dataType'] === UserType::HONBU) {
                $sql = str_replace('[業者CD]', '[企業CD]', $sql);
            }
            //プリペアドステートメント
            $stmt = $this->prepare($sql);
            $stmt->bindIntValue('comCode', $requestData['comCode']);
            $stmt->bindStrValue('makerCode', $requestData['makerCode']);
            $stmt->bindStrValue('makerPrivateCode', $requestData['makerPrivateCode']);
            $stmt->bindStrValue('commonItemCode', $requestData['commonItemCode']);
            switch ($requestData['masterIdCode']) {
                case 1: //ITF情報
                    $stmt->bindStrValue('itfCode', $requestData['itfCode']);
                    break;
                case 2: //内訳情報
                    $stmt->bindStrValue('uchiwakeCode', $requestData['uchiwakeCode']);
                    break;
                case 3: //画像情報
                    $stmt->bindStrValue('imageKubun', $requestData['imageKubun']);
                    break;
            }
            $stmt->bindStrValue('historyDate', $requestData['historyDate']);
            $stmt->bindStrValue('historyUser', $requestData['historyUser']);
            try {
                //１行の全項目取得
                $row = Fmf021Dao::array_map_with_key(function ($value, $key) use ($masterCodeListList) {
                    if (array_key_exists($key, $masterCodeListList)) {
                        $masterCodeList = $masterCodeListList[$key];
                        if (array_key_exists($value, $masterCodeList)) {
                            return $masterCodeList[$value];
                        } else {
                            return '';
                        }
                    } else {
                        return Fmf021Dao::zeroFormat($value);
                    }
                }, $stmt->selectFirstRow());
                $data = array_merge($data, $row);
            } catch (AspitNoRecordException $ignore) {
            }
        }
        return $data;
    }

    /**
     * [M_FDBﾏｽﾀｺｰﾄﾞﾘｽﾄ]の取得処理。
     *
     * @param string $masterIdCode [ﾏｽﾀ識別CD]
     * @return array [キー:"col_${項目連番}" => 値:[キー:ｺｰﾄﾞ値 => 値:ｺｰﾄﾞ名称]]
     * @throws AspitDatabaseException DBエラー発生時
     */
    private function selectMasterCodeListList(string $masterIdCode): array
    {
        $sql = <<<SQL
SELECT
 'col_' + CONVERT(varchar, [項目連番]) AS ColNumber
,[ｺｰﾄﾞ値] AS Code
,[ｺｰﾄﾞ名称] As Name
 FROM [M_FDBﾏｽﾀｺｰﾄﾞﾘｽﾄ] WITH(NOLOCK)
 WHERE [ﾏｽﾀ識別CD] = :masterIdCode
 ORDER BY
 [項目連番]
,[ｺｰﾄﾞ値]
SQL;
        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindIntValue('masterIdCode', $masterIdCode);
        //複数項目取得
        $list = $stmt->selectArrayData();
        //配列の再構成
        return array_reduce($list, function (array $carry, array $item) {
            if (!array_key_exists($item['ColNumber'], $carry)) {
                $carry[$item['ColNumber']] = [];
            }
            $carry[$item['ColNumber']][$item['Code']] = $item['Name'];
            return $carry;
        }, []);
    }

    //endregion

    /**
     * 小数の0から整数部分が消える事に対応したフォーマット。
     *
     * @param string|null $value 入力値
     * @return string|null フォーマット後
     */
    static function zeroFormat(?string $value): ?string
    {
        if ($value === '.0000') {
            return '0.0000';
        }
        if ($value === '.000') {
            return '0.000';
        }
        if ($value === '.00') {
            return '0.00';
        }
        if ($value === '.0') {
            return '0.0';
        }
        return $value;
    }

    /**
     * array_map()的な処理で、callbackでキーを参照できるようにしたもの
     *
     * @param callable $callback コールバック処理
     * @param array    $array    変更元の配列
     * @return array 変更結果
     */
    static function array_map_with_key(callable $callback, array $array): array
    {
        $result = [];
        foreach ($array as $key => $value) {
            $result[$key] = $callback($value, $key);
        }
        return $result;
    }
}
