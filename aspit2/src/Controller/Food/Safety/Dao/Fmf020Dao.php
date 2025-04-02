<?php
/**
 * Aspit
 */
declare(strict_types=1);

namespace App\Controller\Food\Safety\Dao;

//インポート
use App\Common\Dao\AspitStatement;
use App\Common\Dao\Food\BaseAspitFoodDao;
use App\Common\Dao\Food\MControlDao;
use App\Common\Dao\Food\WBatchCriteriaDao;
use App\Common\Dao\ParameterInfoList;
use App\Common\Enum\Food\LStatusCode;
use App\Common\Enum\Food\Safety\MasterKeyCode;
use App\Common\Enum\UserType;
use App\Common\Exception\AspitDatabaseException;
use App\Common\Exception\AspitDatabaseUnexpectedException;
use App\Common\Exception\AspitNoRecordException;
use App\Common\Exception\AspitUnexpectedException;
use App\Common\Item\AspitItem;
use App\Common\Utility\AspitPath;
use App\Common\Utility\DateTimeUtility;
use App\Controller\Food\Safety\Fmf020Controller;
use App\Controller\Food\Safety\Item\Fmf020FdbData;


/**
 * 「商品情報登録」画面のDAOクラス。
 *
 * @category DataAccessObject
 * @version  Rev 23.9.19  V2A9-98 食の安心情報サービス　リニューアル（s-1162） 新規作成 by 川村
 * @version  Rev 24.10.23 V2A9-1133 食の安心　商品情報登録時の自動変換処理について by 川村
 * @version  Rev 24.10.30 V2A9-1136 食の安心　商品情報登録の承認依頼メールについて by 川村
 * @version  Rev 25.1.20  V2A9-1156 食の安心情報サービス機能拡張の件（s-1371） by 川村
 * @version  Rev 25.2.27 V2A9-1156 食の安心情報サービス機能拡張の件 (s-1371) by 伊藤
 */
class Fmf020Dao extends BaseAspitFoodDao
{
    //region 参照元テーブル区分定数
    /** 通常（M_） */
    const FDB_TABLE_TYPE_MAIN = '1';
    /** 企業（_企業） */
    const FDB_TABLE_TYPE_KIGYO = '2';
    /** ワーク（WM_） */
    const FDB_TABLE_TYPE_WORK = '3';
    /** 一時保存（TMP_） */
    const FDB_TABLE_TYPE_TEMP = '4';
    /** 承認前（_承認前） */
    const FDB_TABLE_TYPE_SHONIN = '5';
    //endregion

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

    //region FDB情報の取得

    /**
     * FDB情報の存在チェック処理。
     *
     * @param array $requestData 画面からのリクエストデータ
     * @return bool 存在する場合true
     * @throws AspitDatabaseException DBエラー発生時
     */
    public function selectExistFdbInfo(array $requestData): bool
    {
        //・引継ぎ値のキー項目が指定無し
        if (!$this->notEmpty($requestData['makerCode'])
            || !$this->notEmpty($requestData['makerPrivateCode'])
            || !$this->notEmpty($requestData['commonShohinCode'])) {
            return false;
        }

        //・マスタ（企業 or 通常）の存在チェック
        if ($requestData['kigyoCode'] > '0') {
            //企業CDの指定有りの場合、FDB商品情報_企業
            $fdbTableType = self::FDB_TABLE_TYPE_KIGYO;
            $criteria = [
                'kigyoCode'        => $requestData['kigyoCode'],
                'makerCode'        => $requestData['makerCode'],
                'makerPrivateCode' => $requestData['makerPrivateCode'],
                'commonShohinCode' => $requestData['commonShohinCode'],
            ];
        } else {
            $fdbTableType = self::FDB_TABLE_TYPE_MAIN;
            $criteria = [
                'gyoshaCode'       => $requestData['gyoshaCode'],
                'makerCode'        => $requestData['makerCode'],
                'makerPrivateCode' => $requestData['makerPrivateCode'],
                'commonShohinCode' => $requestData['commonShohinCode'],
            ];
        }

        //SQL構築
        $sql = $this->getFdbDataSubQuery('', $fdbTableType, 'M_FDB商品情報_商品基本他');
        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $this->bindFdbDataValue($stmt, '', $fdbTableType, $criteria);
        //存在チェック
        return $stmt->selectExistData();
    }

    /**
     * 業者食材CDに紐づくFDB情報取得処理。
     *
     * @param array $requestData 画面からのリクエストデータ
     * @return array 業者食材CDに紐づくFDB情報
     * @throws AspitDatabaseException DBエラー発生時
     */
    public function selectFdbInfoByShokuzaiCode(array $requestData): array
    {
        //SQL構築
        $sql = <<<SQL
SELECT
 CASE WHEN [TBLFLG] = 1 THEN [企業CD] ELSE 0 END AS [kigyoCode]
,[メーカーコード] AS [makerCode]
,[メーカープライベートコード] AS [makerPrivateCode]
,[共通商品コード] AS [commonShohinCode]
,[ITFコード] AS [itfCode]
FROM [M_FDB商品関連_企業] WITH(NOLOCK)
WHERE [業者CD] = :shiiresakiCode
AND [業者食材CD] = :shiiresakiShokuzaiCode
AND [企業CD] = :kigyoCode
SQL;
        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindIntValue('shiiresakiCode', $requestData['shiiresakiCode']);
        $stmt->bindStrValue('shiiresakiShokuzaiCode', $requestData['shiiresakiShokuzaiCode']);
        $stmt->bindIntValue('kigyoCode', $this->getAspitSession()->workComCode());
        //１行の全項目取得用
        try {
            return $stmt->selectFirstRow();
        } catch (AspitNoRecordException $e) {
            //データ無し
            return [];
        }
    }

    /**
     * 食の安心機能使用区分の存在チェック処理。
     *
     * @return bool 存在する場合true
     * @throws AspitDatabaseException DBエラー発生時
     * @throws AspitUnexpectedException 未サポートの呼び出しが実行された場合
     */
    public function selectExistFdbUseKubun(): bool
    {
        //SQL構築
        switch ($this->getAspitSession()->workUserType()) {
            case UserType::HONBU:
            case UserType::TENPO:
                $sql = <<<SQL
SELECT *
 FROM [M_企業修正] WITH(NOLOCK)
 WHERE [企業CD] = :workComCode
 AND [食の安心情報ｻｰﾋﾞｽ使用区分] = 1
SQL;
                break;
            case UserType::SHIIRE:
                $sql = <<<SQL
SELECT *
 FROM [M_仕入先] WITH(NOLOCK)
 WHERE [仕入先CD] = :workComCode
 AND [FDB使用区分] = 1
SQL;
                break;
            case UserType::MAKER:
                //メーカーログイン時はチェック不要
                return true;
            default:
                //サポート無し
                throw new AspitUnexpectedException();
        }

        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindIntValue('workComCode', $this->getAspitSession()->workComCode());
        //存在チェック
        return $stmt->selectExistData();
    }

    //endregion

    //region メーカー情報の取得

    /**
     * メーカー情報取得処理。
     *
     * @param string $makerCode メーカーコード
     * @return array メーカー情報
     * @throws AspitDatabaseException DBエラー発生時
     */
    public function selectMakerInfo(string $makerCode): array
    {
        $info = [];
        switch ($this->getAspitSession()->workUserType()) {
            case UserType::MAKER:
                $info += $this->selectMakerInfo_maker();
                break;
            case UserType::SHIIRE:
                $info += $this->selectMakerInfo_shiiresaki($makerCode);
                break;
            default:
                break;
        }
        return $info + [
                'ﾒｰｶｰCD'         => '',
                'ﾒｰｶｰｺｰﾄﾞ区分'   => '',
                'ﾒｰｶｰ名称'       => '',
                'ﾒｰｶｰｶﾅ名称'     => '',
                'ﾒｰｶｰ略称'       => '',
                'ﾒｰｶｰ略称ｶﾅ名称' => '',
                '関連ﾕｰｻﾞID'     => '',
                'ﾒｰｶｰﾛｸﾞｵﾝﾌﾗｸﾞ'  => '0',
            ];
    }

    /**
     * メーカー情報（メーカー用）の取得処理。
     *
     * @return array メーカー情報
     * @throws AspitDatabaseException DBエラー発生時
     */
    private function selectMakerInfo_maker(): array
    {
        //SQL構築
        $sql = <<<SQL
SELECT
 [ﾒｰｶｰCD]
,[ﾒｰｶｰｺｰﾄﾞ区分]
,[ﾒｰｶｰ名称]
,[ﾒｰｶｰｶﾅ名称]
,[ﾒｰｶｰ略称]
,[ﾒｰｶｰ略称ｶﾅ名称]
,'' AS [関連ﾕｰｻﾞID]
,[ASPITﾒｰｶｰCD]
,1 AS [ﾒｰｶｰﾛｸﾞｵﾝﾌﾗｸﾞ]
 FROM [M_ﾒｰｶｰ] WITH(NOLOCK)
 WHERE [ASPITﾒｰｶｰCD] = :workComCode
SQL;
        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindIntValue('workComCode', $this->getAspitSession()->workComCode());
        //１行の全項目取得用
        try {
            return $stmt->selectFirstRow();
        } catch (AspitNoRecordException $e) {
            //あり得ない
            throw new AspitDatabaseUnexpectedException();
        }
    }

    /**
     * メーカー情報（仕入先用）の取得処理。
     *
     * @param string $makerCode メーカーコード
     * @return array メーカー情報
     * @throws AspitDatabaseException DBエラー発生時
     */
    private function selectMakerInfo_shiiresaki(string $makerCode): array
    {
        //SQL構築
        $sql = <<<SQL
SELECT
 [ﾒｰｶｰCD]
,[ﾒｰｶｰｺｰﾄﾞ区分]
,[ﾒｰｶｰ名称]
,[ﾒｰｶｰｶﾅ名称]
,[ﾒｰｶｰ略称]
,[ﾒｰｶｰ略称ｶﾅ名称]
,ISNULL([関連ﾕｰｻﾞID], '') AS [関連ﾕｰｻﾞID]
,[ASPITﾒｰｶｰCD]
,CASE WHEN ISNULL([関連ﾕｰｻﾞID], '') > '' THEN 1 ELSE 0 END AS [ﾒｰｶｰﾛｸﾞｵﾝﾌﾗｸﾞ]
 FROM [M_ﾕｰｻﾞ関連付け] WITH(NOLOCK)
 INNER JOIN [M_ﾒｰｶｰ] WITH(NOLOCK)
 ON [M_ﾕｰｻﾞ関連付け].[関連企業CD] = [M_ﾒｰｶｰ].[ASPITﾒｰｶｰCD]
 WHERE [M_ﾕｰｻﾞ関連付け].[ﾕｰｻﾞID] = :userId
 AND [M_ﾕｰｻﾞ関連付け].[企業CD] = :workComCode
SQL;
        //引継ぎ値：メーカーコードの指定がある場合絞り込む
        if ($makerCode > '') {
            $sql .= ' AND [M_ﾒｰｶｰ].[ﾒｰｶｰCD] = :makerCode ';
        }

        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindStrValue('userId', $this->getAspitSession()->logonUserId());
        $stmt->bindIntValue('workComCode', $this->getAspitSession()->workComCode());
        if ($makerCode > '') {
            $stmt->bindStrValue('makerCode', $makerCode);
        }
        //１行の全項目取得用
        try {
            return $stmt->selectFirstRow();
        } catch (AspitNoRecordException $e) {
            //データ無し
            return [];
        }
    }

    //endregion

    //region 承認依頼情報の取得

    /**
     * 承認依頼IDの取得処理。
     *
     * @param array $requestData 画面からのリクエストデータ
     * @return string 承認依頼ID
     * @throws AspitDatabaseException DBエラー発生時
     */
    public function selectLatestApprovedRequestId(array $requestData): string
    {
        //SQL構築
        $sql = <<<SQL
SELECT MAX([承認依頼ID])
FROM [M_FDB商品情報_承認依頼] WITH(NOLOCK)
WHERE [業者CD] = :comCode
AND [メーカーコード] = :makerCode
AND [メーカープライベートコード] = :makerPrivateCode
AND [共通商品コード] = :commonShohinCode
AND EXISTS (
    SELECT *
    FROM [M_FDB商品情報_承認履歴] WITH(NOLOCK)
    WHERE [承認依頼ID] = [M_FDB商品情報_承認依頼].[承認依頼ID]
    AND [承認ステータス] = 0
)
SQL;
        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindIntValue('comCode', $requestData['kigyoCode'] > '0' ? $requestData['kigyoCode'] : $requestData['gyoshaCode']);
        $stmt->bindStrValue('makerCode', $requestData['makerCode']);
        $stmt->bindStrValue('makerPrivateCode', $requestData['makerPrivateCode']);
        $stmt->bindStrValue('commonShohinCode', $requestData['commonShohinCode']);
        //単一項目取得
        try {
            return $stmt->selectFirstData();
        } catch (AspitNoRecordException $e) {
            //承認依頼中なし
            return '0';
        }
    }

    /**
     * 承認依頼中のFDB情報の存在チェック処理。
     *
     * @param array $requestData 画面からのリクエストデータ
     * @return bool 存在する場合true
     * @throws AspitDatabaseException DBエラー発生時
     */
    public function selectExistFdbDataUnapproved(array $requestData): bool
    {
        //・引継ぎ値のキー項目が指定無し
        if (!$this->notEmpty($requestData['makerCode'])
            || !$this->notEmpty($requestData['makerPrivateCode'])
            || !$this->notEmpty($requestData['commonShohinCode'])) {
            return false;
        }

        //SQL構築
        $sql = <<<SQL
SELECT *
FROM [M_FDB商品情報_承認依頼] WITH(NOLOCK)
WHERE [承認依頼ID] = :approvedRequestId
AND [業者CD] = :gyoshaCode
AND [メーカーコード] = :makerCode
AND [メーカープライベートコード] = :makerPrivateCode
AND [共通商品コード] = :commonShohinCode
SQL;
        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindIntValue('approvedRequestId', $requestData['approvedRequestId']);
        $stmt->bindIntValue('gyoshaCode', $requestData['gyoshaCode']);
        $stmt->bindStrValue('makerCode', $requestData['makerCode']);
        $stmt->bindStrValue('makerPrivateCode', $requestData['makerPrivateCode']);
        $stmt->bindStrValue('commonShohinCode', $requestData['commonShohinCode']);
        //存在チェック
        return $stmt->selectExistData();
    }

    /**
     * 却下チェック処理。
     *
     * @param array $requestData 画面からのリクエストデータ
     * @return bool 存在する場合true
     * @throws AspitDatabaseException DBエラー発生時
     */
    public function selectExistRejected(array $requestData): bool
    {
        //SQL構築
        $sql = <<<SQL
SELECT *
FROM [M_FDB商品情報_承認履歴] WITH(NOLOCK)
WHERE [承認依頼ID] = :approvedRequestId
AND [承認ステータス] = 9
SQL;
        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindIntValue('approvedRequestId', $requestData['approvedRequestId']);
        //存在チェック
        return $stmt->selectExistData();
    }

    /**
     * 未承認チェック処理。
     *
     * @param array $requestData 画面からのリクエストデータ
     * @return bool 存在する場合true
     * @throws AspitDatabaseException DBエラー発生時
     */
    public function selectExistUnapproved(array $requestData): bool
    {
        //SQL構築
        $sql = <<<SQL
SELECT *
FROM [M_FDB商品情報_承認履歴] WITH(NOLOCK)
WHERE [承認依頼ID] = :approvedRequestId
AND [承認ステータス] = 0
SQL;
        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindIntValue('approvedRequestId', $requestData['approvedRequestId']);
        //存在チェック
        return $stmt->selectExistData();
    }

    /**
     * ログオンユーザに紐づく承認依頼の存在チェック処理。
     *
     * @param array $requestData 画面からのリクエストデータ
     * @return bool 存在する場合true
     * @throws AspitDatabaseException DBエラー発生時
     */
    public function selectExistApprovedRequestByUser(array $requestData): bool
    {
        //・承認ルートセレクトをユーザで絞り込み存在する場合承認可能
        return $this->notEmpty($this->selectShoninRouteList($requestData, true));
    }

    //endregion

    //region 設定情報の取得

    /**
     * レシピマスタ遷移用の企業食材CDの取得処理。
     *
     * @param array $requestData 画面からのリクエストデータ
     * @return string 企業食材CD（カンマ区切り）
     * @throws AspitDatabaseException DBエラー発生時
     */
    public function selectShokuzaiCodeAsRecipe(array $requestData): string
    {
        $aspitSession = $this->getAspitSession();

        //・企業ユーザ以外はレシピマスタへの遷移無し
        if ($aspitSession->workUserType() !== UserType::HONBU && $aspitSession->workUserType() !== UserType::TENPO) {
            return '';
        }

        //・M_FDB商品関連_企業 に紐づく 企業食材CD を取得
        //SQL構築
        $sql = <<<SQL
SELECT DISTINCT [M_業者企業食材].[企業食材CD]
 FROM [M_FDB商品関連_企業] WITH(NOLOCK)
 INNER JOIN [M_業者企業食材] WITH(NOLOCK)
 ON [M_業者企業食材].[業者CD] = [M_FDB商品関連_企業].[業者CD]
 AND [M_業者企業食材].[企業CD] = [M_FDB商品関連_企業].[企業CD]
 AND [M_業者企業食材].[業者食材CD] = [M_FDB商品関連_企業].[業者食材CD]
 WHERE [M_FDB商品関連_企業].[企業CD] = :workComCode
 AND [M_FDB商品関連_企業].[メーカーコード] = :makerCode
 AND [M_FDB商品関連_企業].[メーカープライベートコード] = :makerPrivateCode
 AND [M_FDB商品関連_企業].[共通商品コード] = :commonShohinCode
 AND ISNULL([M_業者企業食材].[企業食材CD], '') > ''
SQL;
        if ($requestData['kigyoCode'] > '0') {
            //・企業登録商品の存在チェック
            $sql .= <<<PARTS
 AND [TBLFLG] = 1
 AND EXISTS (
  SELECT * FROM [M_FDB商品情報_商品基本他_企業] WITH(NOLOCK)
  WHERE [企業CD] = [M_FDB商品関連_企業].[企業CD]
  AND [メーカーコード] = [M_FDB商品関連_企業].[メーカーコード]
  AND [メーカープライベートコード] = [M_FDB商品関連_企業].[メーカープライベートコード]
  AND [共通商品コード] = [M_FDB商品関連_企業].[共通商品コード]
 )
PARTS;
        } else {
            //・メーカー仕入先登録商品の存在チェック
            $sql .= <<<PARTS
 AND [TBLFLG] = 0
 AND EXISTS (
  SELECT * FROM [M_FDB商品情報_商品基本他] WITH(NOLOCK)
  WHERE [業者CD] = CASE WHEN [M_FDB商品関連_企業].[FDBFLG] = 1 THEN 0 ELSE :gyoshaCode END
  AND [メーカーコード] = [M_FDB商品関連_企業].[メーカーコード]
  AND [メーカープライベートコード] = [M_FDB商品関連_企業].[メーカープライベートコード]
  AND [共通商品コード] = [M_FDB商品関連_企業].[共通商品コード]
 )
PARTS;
        }
        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindIntValue('workComCode', $aspitSession->workComCode());
        $stmt->bindStrValue('makerCode', $requestData['makerCode']);
        $stmt->bindStrValue('makerPrivateCode', $requestData['makerPrivateCode']);
        $stmt->bindStrValue('commonShohinCode', $requestData['commonShohinCode']);
        if ($requestData['kigyoCode'] === '0') {
            $stmt->bindIntValue('gyoshaCode', $requestData['gyoshaCode']);
        }
        //１項目の全行取得
        $data = $stmt->selectFirstCol();
        if ($this->notEmpty($data)) {
            //・カンマ区切りで返却
            return implode(",", $data);
        }

        //・企業登録商品は[M_FDB商品関連]に関連付けられることは無いので処理中断
        if ($requestData['kigyoCode'] > '0') {
            return '';
        }

        //・M_FDB商品関連 に紐づく 企業食材CD を取得
        //SQL構築
        $sql = <<<SQL
SELECT DISTINCT [M_業者企業食材].[企業食材CD]
 FROM [M_FDB商品関連] WITH(NOLOCK)
 INNER JOIN (
  SELECT [業者CD], MAX([企業CD]) AS 企業CD, [業者食材CD]
  FROM [M_FDB商品関連] WITH (NOLOCK)
  WHERE [企業CD] IN (0, :workComCode_01)
  GROUP BY [業者CD], [業者食材CD]
 ) AS [SUB]
 ON SUB.[業者CD] = [M_FDB商品関連].[業者CD]
 AND SUB.[企業CD] = [M_FDB商品関連].[企業CD]
 AND SUB.[業者食材CD] = [M_FDB商品関連].[業者食材CD]
 INNER JOIN [M_業者企業食材] WITH(NOLOCK)
 ON [M_業者企業食材].[業者CD] = [M_FDB商品関連].[業者CD]
 AND [M_業者企業食材].[企業CD] = :workComCode_02
 AND [M_業者企業食材].[業者食材CD] = [M_FDB商品関連].[業者食材CD]
 WHERE [M_FDB商品関連].[メーカーコード] = :makerCode
 AND [M_FDB商品関連].[メーカープライベートコード] = :makerPrivateCode
 AND [M_FDB商品関連].[共通商品コード] = :commonShohinCode
 AND [M_FDB商品関連].[FDBFLG] = CASE WHEN :gyoshaCode_01 = 0 THEN 1 ELSE 0 END
 AND ISNULL([M_業者企業食材].[企業食材CD], '') > ''
 AND EXISTS (
  SELECT * FROM [M_FDB商品情報_商品基本他] WITH(NOLOCK)
  WHERE [業者CD] = CASE WHEN [M_FDB商品関連].[FDBFLG] = 1 THEN 0 ELSE :gyoshaCode_02 END
  AND [メーカーコード] = [M_FDB商品関連].[メーカーコード]
  AND [メーカープライベートコード] = [M_FDB商品関連].[メーカープライベートコード]
  AND [共通商品コード] = [M_FDB商品関連].[共通商品コード]
 )
SQL;
        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindIntValue('workComCode_01', $aspitSession->workComCode());
        $stmt->bindIntValue('workComCode_02', $aspitSession->workComCode());
        $stmt->bindStrValue('makerCode', $requestData['makerCode']);
        $stmt->bindStrValue('makerPrivateCode', $requestData['makerPrivateCode']);
        $stmt->bindStrValue('commonShohinCode', $requestData['commonShohinCode']);
        $stmt->bindIntValue('gyoshaCode_01', $requestData['gyoshaCode']);
        $stmt->bindIntValue('gyoshaCode_02', $requestData['gyoshaCode']);
        //１項目の全行取得
        $data = $stmt->selectFirstCol();
        if ($this->notEmpty($data)) {
            //・カンマ区切りで返却
            return implode(",", $data);
        }

        //関連付け無し
        return '';
    }

    /**
     * [MNT_FDBモジュール管理].[モジュール区分]の取得処理。
     *
     * ・PB商品登録用を優先する。
     *
     * @return string モジュール区分
     * @throws AspitDatabaseException DBエラー発生時
     */
    public function selectModuleKubun(): string
    {
        //SQL構築
        $sql = <<<SQL
SELECT TOP 1 [MNT_FDBモジュール管理].[モジュール区分]
 FROM [MNT_FDBモジュール管理] WITH(NOLOCK)
 INNER JOIN [M_ﾒﾆｭｰ管理] WITH(NOLOCK)
 ON [M_ﾒﾆｭｰ管理].[ﾒﾆｭｰ番号] = [MNT_FDBモジュール管理].[ﾒﾆｭｰ番号]
 WHERE [M_ﾒﾆｭｰ管理].[企業CD] = :workComCode
 AND [M_ﾒﾆｭｰ管理].[ﾕｰｻﾞID] = :logonUserId
 AND [MNT_FDBモジュール管理].モジュール区分 IN (1, 2)
 ORDER BY [MNT_FDBモジュール管理].[モジュール区分] DESC
SQL;
        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindIntValue('workComCode', $this->getAspitSession()->workComCode());
        $stmt->bindStrValue('logonUserId', $this->getAspitSession()->logonUserId());
        //存在チェック
        try {
            return $stmt->selectFirstData();
        } catch (AspitNoRecordException $e) {
            return '';
        }
    }

    /**
     * [M_FDB商品情報基本].[承認機能利用フラグ]=1の存在チェック処理。
     *
     * @return bool 存在する場合true
     * @throws AspitDatabaseException DBエラー発生時
     */
    public function selectExistShoninUseFlg(): bool
    {
        return ($this->selectFdbShoninBase()['承認機能利用フラグ'] === '1');
    }

    /**
     * [M_FDB商品情報基本]の取得処理。
     *
     * @return array M_FDB商品情報基本
     * @throws AspitDatabaseException DBエラー発生時
     */
    public function selectFdbShoninBase(): array
    {
        //SQL構築
        $sql = <<<SQL
SELECT
 [初期表示_業務用商品_基本]
,[初期表示_業務用商品_品質]
,[初期表示_家庭用商品_基本]
,[初期表示_家庭用商品_品質]
,[初期表示_酒類_基本]
,[初期表示_必須項目]
,[初期表示_カテゴリーなし]
,[初期表示_PITS項目]
,[承認機能利用フラグ]
FROM [M_FDB商品情報基本] WITH(NOLOCK)
WHERE [M_FDB商品情報基本].[利用者区分] = :workUserType
AND [M_FDB商品情報基本].[企業CD] = :workComCode
SQL;
        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindIntValue('workUserType', $this->getAspitSession()->workUserType());
        $stmt->bindIntValue('workComCode', $this->getAspitSession()->workComCode());
        //１行の全項目取得
        try {
            return $stmt->selectFirstRow();
        } catch (AspitNoRecordException $e) {
            //存在しない場合初期値
            return [
                '初期表示_業務用商品_基本' => '0',
                '初期表示_業務用商品_品質' => '0',
                '初期表示_家庭用商品_基本' => '0',
                '初期表示_家庭用商品_品質' => '0',
                '初期表示_酒類_基本'       => '0',
                '初期表示_必須項目'        => '0',
                '初期表示_カテゴリーなし'  => '0',
                '初期表示_PITS項目'        => '1',
                '承認機能利用フラグ'       => '0',
            ];
        }
    }

    /**
     * 設定リスト取得処理。
     * - [M_ｺﾝﾄﾛｰﾙ] を取得
     * - index.ctp に「setting_{キー}」で埋め込み
     *
     * @return array 設定リスト
     * @throws AspitDatabaseException DBエラー発生時
     */
    public function selectSettingList(): array
    {
        $now = date_create_immutable()->format(DateTimeUtility::DATE);
        $list = [];

        //・M_ｺﾝﾄﾛｰﾙ
        $dao = new MControlDao($this->info);
        $data = $dao->selectData();
        $list['taxRate'] = $data['新消費税開始日'] <= $now ? $data['新消費税率'] : $data['旧消費税率'];
        $list['reducedTaxRate'] = $data['新消費税開始日'] <= $now ? $data['新軽減税率'] : $data['旧軽減税率'];

        return $list;
    }

    //endregion

    //endregion

    //region load_data等での利用を想定したメソッド群

    //region FDBアイテムクラスの取得

    /**
     * FDB情報アイテムクラスの取得処理。
     *
     * - M_FDBﾏｽﾀｶﾃｺﾞﾘｰ管理
     * - M_FDBﾏｽﾀｺｰﾄﾞﾘｽﾄ
     * - M_FDBﾏｽﾀ項目名管理
     * - FDB情報（M_ or _企業 or TMP_ or WM_）
     * - FDB情報_承認前
     *
     * @param string $masterKeyCode ﾏｽﾀ識別CD（0:商品情報、1:ITF、2:内訳、3:画像）
     * @param array  $requestData   画面からのリクエストデータ
     * @param array  $makerInfo     メーカー情報
     * @return Fmf020FdbData FDB関連情報アイテムクラス
     * @throws AspitDatabaseException DBエラー発生時
     */
    public function selectFdbInfoItem(string $masterKeyCode, array $requestData, array $makerInfo): Fmf020FdbData
    {
        //・FDB情報テーブルを取得
        $fdbData = new Fmf020FdbData($requestData, $masterKeyCode);
        //１．M_FDBﾏｽﾀｶﾃｺﾞﾘｰ管理の取得
        $fdbData->setCategoryList($this->selectFdbCategoryList($masterKeyCode));
        //２．M_FDBﾏｽﾀｺｰﾄﾞﾘｽﾄの取得
        $fdbData->setCodeList($this->selectFdbCodeList($masterKeyCode));
        //３．M_FDBﾏｽﾀ項目名管理の取得
        $criteria = [];
        if ($requestData['isUpdate'] && $this->getAspitSession()->workUserType() === UserType::TENPO) {
            //-- 店舗ログインの場合、追加条件が必要
            $criteria = [
                'kigyoCode'        => $requestData['kigyoCode'],
                'makerCode'        => $requestData['makerCode'],
                'makerPrivateCode' => $requestData['makerPrivateCode'],
                'commonShohinCode' => $requestData['commonShohinCode'],
                'shiiresakiCode'   => $requestData['shiiresakiCode'],
            ];
        }
        $fdbData->setColumnList($this->selectFdbColumnList($masterKeyCode, $criteria, $makerInfo));

        //４．FDB情報を取得（左側）
        $tableTypeL = $this->getFdbTableType($requestData);
        $dataListL = $this->selectFdbDataList($masterKeyCode, $tableTypeL, $requestData);

        //４´．FDB情報を取得（右側）
        $tableTypeR = $requestData['tableTypeOfRight'];
        $dataListR = [];
        if ($tableTypeR > '') {
            //参照元の指定がある
            $dataListR = $this->selectFdbDataList($masterKeyCode, $tableTypeR, $requestData);
        }
        $fdbData->setDataList($dataListL, $dataListR);

        //５．添付ファイル情報を取得
        if ($masterKeyCode === MasterKeyCode::IMAGE) {
            $fileInfoL = $this->selectFdbFileList($tableTypeL, $requestData);
            $fileInfoR = [];
            //右側取得ありの場合、画像情報も取得
            if ($this->notEmpty($dataListR)) {
                $fileInfoR = $this->selectFdbFileList($tableTypeR, $requestData);
            }
            $fdbData->setFileList($fileInfoL, $fileInfoR);
        }

        return $fdbData;
    }

    /**
     * [M_FDBﾏｽﾀｶﾃｺﾞﾘｰ管理]リストの取得処理。
     *
     * @param string $masterKeyCode ﾏｽﾀ識別CD（0:商品情報、1:ITF、2:内訳、3:画像）
     * @return array [[M_FDBﾏｽﾀｶﾃｺﾞﾘｰ管理]リスト
     * @throws AspitDatabaseException DBエラー発生時
     */
    private function selectFdbCategoryList(string $masterKeyCode): array
    {
        //SQL構築
        $sql = <<<SQL
SELECT
 [ﾏｽﾀ識別CD]
,[ｶﾃｺﾞﾘｰCD]
,[ｶﾃｺﾞﾘｰ名称]
 FROM [M_FDBﾏｽﾀｶﾃｺﾞﾘｰ管理] WITH(NOLOCK)
 WHERE [ﾏｽﾀ識別CD] = :masterKeyCode
 ORDER BY [ｶﾃｺﾞﾘｰCD]
SQL;
        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindIntValue('masterKeyCode', $masterKeyCode);

        //複数項目取得
        return $stmt->selectArrayData();
    }

    /**
     * [M_FDBﾏｽﾀｺｰﾄﾞﾘｽﾄ]リストの取得処理。
     *
     * @param string $masterKeyCode ﾏｽﾀ識別CD（0:商品情報、1:ITF、2:内訳、3:画像）
     * @return array M_FDBﾏｽﾀ項目名管理]リスト
     * @throws AspitDatabaseException DBエラー発生時
     */
    private function selectFdbCodeList(string $masterKeyCode): array
    {
        //SQL構築
        $sql = <<<SQL
SELECT
 [項目連番]
,[ｺｰﾄﾞ値]
,[ｺｰﾄﾞ名称]
 FROM [M_FDBﾏｽﾀｺｰﾄﾞﾘｽﾄ] WITH(NOLOCK)
 WHERE [ﾏｽﾀ識別CD] = :masterKeyCode
 ORDER BY [項目連番]
        , CASE WHEN [ｺｰﾄﾞ値] = '*' THEN 1 ELSE 0 END
        , [ｺｰﾄﾞ値]
SQL;
        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindIntValue('masterKeyCode', $masterKeyCode);
        //複数項目取得
        return $stmt->selectArrayData();
    }

    /**
     * [M_FDBﾏｽﾀ項目名管理]の取得処理。
     *
     * @param string $masterKeyCode ﾏｽﾀ識別CD（0:商品情報、1:ITF、2:内訳、3:画像）
     * @param array  $criteria      抽出条件（店舗ログイン時に設定）
     * @param array  $makerInfo     メーカー情報
     * @return array [M_FDBﾏｽﾀ項目名管理]リスト
     * @throws AspitDatabaseException DBエラー発生時
     */
    private function selectFdbColumnList(string $masterKeyCode, array $criteria, array $makerInfo): array
    {
        $aspitSession = $this->getAspitSession();

        if ($this->notEmpty($criteria)) {
            //・真FC区分を取得
            //SQL構築
            $sql = <<<SQL
SELECT [真FC区分]
 FROM [M_店舗] WITH(NOLOCK)
 WHERE [企業CD] = :workComCode
 AND [店舗CD] = :workBrcCode
SQL;
            //プリペアドステートメント
            $stmt = $this->prepare($sql);
            $stmt->bindIntValue('workComCode', $aspitSession->workComCode());
            $stmt->bindIntValue('workBrcCode', $aspitSession->workBrcCode());
            //単一項目取得用
            try {
                $criteria['fcKubun'] = $stmt->selectFirstData();
            } catch (AspitNoRecordException $e) {
                //あり得ない
                throw new AspitDatabaseUnexpectedException();
            }

            //・商品区分の取得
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
  AND [共通商品コード] = :commonShohinCode_1
  UNION
  SELECT [業者CD], :kigyoCode_0 AS 企業CD, [業者食材CD]
  FROM [M_FDB商品関連] WITH(NOLOCK)
  WHERE [企業CD] IN (0, :kigyoCode_2)
  AND [メーカーコード] = :makerCode_2
  AND [メーカープライベートコード] = :makerPrivateCode_2
  AND [共通商品コード] = :commonShohinCode_2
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
            $stmt->bindStrValue('makerCode_1', $criteria['makerCode']);
            $stmt->bindStrValue('makerCode_2', $criteria['makerCode']);
            $stmt->bindStrValue('makerPrivateCode_1', $criteria['makerPrivateCode']);
            $stmt->bindStrValue('makerPrivateCode_2', $criteria['makerPrivateCode']);
            $stmt->bindStrValue('commonShohinCode_1', $criteria['commonShohinCode']);
            $stmt->bindStrValue('commonShohinCode_2', $criteria['commonShohinCode']);
            try {
                //単一項目取得
                $criteria['shohinKubun'] = $stmt->selectFirstData();
            } catch (AspitNoRecordException $e) {
                //M_FDB商品関連_企業、M_FDB商品関連 にどちらにも無い場合規定値とする。
                $criteria['shohinKubun'] = '0';
            }
        }

        //SQL構築
        $sql = <<<SQL
SELECT
 [ﾏｽﾀ識別CD]
,[ｶﾃｺﾞﾘｰCD]
,[項目連番]
,[表示用項目名]
,[要素]
,[型区分]
,[必須区分]
,CASE WHEN [M_FDBﾏｽﾀ項目名管理].[ﾁｪｯｸ_必須] = 1 OR EXISTS (
    SELECT *
    FROM [M_FDB商品情報条件設定_必須項目] WITH(NOLOCK)
    WHERE [ﾏｽﾀ識別CD] = [M_FDBﾏｽﾀ項目名管理].[ﾏｽﾀ識別CD]
    AND [項目連番] = [M_FDBﾏｽﾀ項目名管理].[項目連番]
    AND [企業区分] = :workUserType_1
    AND [企業CD] = :workComCode_1
 ) THEN 1 ELSE 0 END AS 必須項目
,[ﾁｪｯｸ_指定文字]
,[ﾁｪｯｸ用桁数]
,[ﾌﾟﾚｰｽﾎﾙﾀﾞ]
,[注釈]
,[注釈_ﾎﾟｯﾌﾟｱｯﾌﾟ]
,[登録ﾃｰﾌﾞﾙ名]
,[業務用商品_基本]
,[業務用商品_品質]
,[家庭用商品_基本]
,[家庭用商品_品質]
,[酒類_基本]
,[PITS標準項目]
,CASE WHEN [業務用商品_基本] = 0
       AND [業務用商品_品質] = 0
       AND [家庭用商品_基本] = 0
       AND [家庭用商品_品質] = 0
       AND [酒類_基本] = 0
       AND [PITS標準項目] = 0
      THEN 1 ELSE 0 END AS カテゴリーなし
,[品質公開項目]
,[価格公開項目]
,CASE WHEN EXISTS (
    SELECT *
    FROM [M_FDB商品情報条件設定_非公開項目] WITH(NOLOCK)
    WHERE [企業CD] = :workComCode_2
    AND [ﾏｽﾀ識別CD] = [M_FDBﾏｽﾀ項目名管理].[ﾏｽﾀ識別CD]
    AND [項目連番] = [M_FDBﾏｽﾀ項目名管理].[項目連番]
    AND [FC区分] IN (9, :fcKubun_2)
    AND [PB/NB分類ｺｰﾄﾞ] IN ('9', :shohinKubun_2)
 ) THEN 1 ELSE 0 END AS 非公開項目
 FROM [M_FDBﾏｽﾀ項目名管理] WITH(NOLOCK)
 WHERE [ﾏｽﾀ識別CD] = :masterKeyCode
 AND [表示区分] = 1
 ORDER BY [ｶﾃｺﾞﾘｰCD]
        , [表示順]
SQL;
        if (!$this->notEmpty($criteria)) {
            //[M_FDB商品情報条件設定_非公開項目]を加味しない
            $search = <<<PARTS
,CASE WHEN EXISTS (
    SELECT *
    FROM [M_FDB商品情報条件設定_非公開項目] WITH(NOLOCK)
    WHERE [企業CD] = :workComCode_2
    AND [ﾏｽﾀ識別CD] = [M_FDBﾏｽﾀ項目名管理].[ﾏｽﾀ識別CD]
    AND [項目連番] = [M_FDBﾏｽﾀ項目名管理].[項目連番]
    AND [FC区分] IN (9, :fcKubun_2)
    AND [PB/NB分類ｺｰﾄﾞ] IN ('9', :shohinKubun_2)
 ) THEN 1 ELSE 0 END AS 非公開項目
PARTS;
            $replace = <<<PARTS
,0 AS 非公開項目
PARTS;
            $sql = str_replace($search, $replace, $sql);
        }
        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindIntValue('masterKeyCode', $masterKeyCode);
        if ($makerInfo['ﾒｰｶｰﾛｸﾞｵﾝﾌﾗｸﾞ'] === '1') {
            //メーカー判定時、ASPITメーカーCDで抽出
            $stmt->bindIntValue('workUserType_1', UserType::MAKER);
            $stmt->bindIntValue('workComCode_1', $makerInfo['ASPITﾒｰｶｰCD']);
        } else {
            //店舗ログインは、本部ログイン扱いにする
            $stmt->bindIntValue('workUserType_1', $aspitSession->workUserType() === UserType::TENPO ? UserType::HONBU : $aspitSession->workUserType());
            $stmt->bindIntValue('workComCode_1', $aspitSession->workComCode());
        }
        if ($this->notEmpty($criteria)) {
            $stmt->bindIntValue('workComCode_2', $aspitSession->workComCode());
            $stmt->bindIntValue('fcKubun_2', $criteria['fcKubun']);
            $stmt->bindStrValue('shohinKubun_2', $criteria['shohinKubun']);
        }
        //複数項目取得
        return $stmt->selectArrayData();
    }

    /**
     * [M_FDBﾏｽﾀ項目名管理]の取得処理。（テーブルと項目名の紐づけ用）
     *
     * @param string $masterKeyCode ﾏｽﾀ識別CD（0:商品情報、1:ITF、2:内訳、3:画像）
     * @param array  $exclude       除外する項目連番
     * @param bool   $isShow        true:[表示区分]=1のレコードのみ
     * @return array [M_FDBﾏｽﾀ項目名管理]リスト
     * @throws AspitDatabaseException DBエラー発生時
     */
    private function selectFdbColumnListAsTableName(string $masterKeyCode, array $exclude, bool $isShow = false): array
    {
        //SQL構築
        $sql = <<<SQL
SELECT
 [ｶﾃｺﾞﾘｰCD]
,[項目連番]
,[項目名]
,[登録ﾃｰﾌﾞﾙ名]
,[型区分]
 FROM [M_FDBﾏｽﾀ項目名管理] WITH(NOLOCK)
 WHERE [ﾏｽﾀ識別CD] = :masterKeyCode
SQL;
        if ($this->notEmpty($exclude)) {
            $keys = implode(',', $exclude);
            $sql .= " AND [項目連番] NOT IN ($keys) ";
        }
        if ($isShow) {
            $sql .= " AND [表示区分] = 1 ";
        }
        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindIntValue('masterKeyCode', $masterKeyCode);
        //複数項目取得
        return $stmt->selectArrayData();
    }

    /**
     * FDB情報アイテムクラス用のFDB情報リスト取得処理。
     *
     * @param string $masterKeyCode ﾏｽﾀ識別CD（0:商品情報、1:ITF、2:内訳、3:画像）
     * @param string $tableType     参照元テーブル区分
     * @param array  $requestData   画面からのリクエストデータ
     * @return array FDB情報リスト
     * @throws AspitDatabaseException DBエラー発生時
     */
    private function selectFdbDataList(string $masterKeyCode, string $tableType, array $requestData): array
    {
        $criteria = $this->getFdbDataCriteria($tableType, $requestData);
        switch ($masterKeyCode) {
            case MasterKeyCode::ITF:
                //・ITFコード指定の場合、そのデータのみ抽出
                $criteria += [
                    'itfCode' => $requestData['itfCode'] ?: '',
                ];
                return $this->selectFdbData($masterKeyCode, $tableType, $criteria);
            case MasterKeyCode::UCHIWAKE:
                //・内訳商品のメーカープライベートコード指定の場合、そのデータのみ抽出
                $criteria += [
                    'uchiwakeCode' => $requestData['uchiwakeCode'] ?: '',
                ];
                return $this->selectFdbData($masterKeyCode, $tableType, $criteria);
            case MasterKeyCode::IMAGE:
                //画像情報
                return $this->selectFdbDataForImage($tableType, $criteria);
            default:
                //商品情報
                return $this->selectFdbData($masterKeyCode, $tableType, $criteria);
        }
    }

    /**
     * FDB商品情報リストの取得処理。（画像情報以外用）
     *
     * @param string $masterKeyCode ﾏｽﾀ識別CD（0:商品情報、1:ITF、2:内訳、3:画像）
     * @param string $tableType     参照元テーブル区分
     * @param array  $criteria      抽出条件
     * @return array FDB商品情報リスト
     * @throws AspitDatabaseException DBエラー発生時
     */
    private function selectFdbData(string $masterKeyCode, string $tableType, array $criteria): array
    {
        //・[M_FDBﾏｽﾀ項目名管理]を取得（全て）
        $fdbColumnList = $this->selectFdbColumnListAsTableName($masterKeyCode, []);
        $tableNameList = array_unique(array_map(function ($item) {
            return $item['登録ﾃｰﾌﾞﾙ名'];
        }, $fdbColumnList));

        $list = [];
        foreach ($tableNameList as $baseTableName) {
            $columnList = array_filter($fdbColumnList, function (array $item) use ($baseTableName) {
                return $item['登録ﾃｰﾌﾞﾙ名'] === $baseTableName;
            });

            //SELECT句用
            $selectList = array_map(function ($item) use ($masterKeyCode) {
                return "[{$item['項目名']}] AS [{$masterKeyCode}_{$item['ｶﾃｺﾞﾘｰCD']}_{$item['項目連番']}]";
            }, $columnList);

            //SQL構築
            $sql = $this->getFdbDataSubQuery('', $tableType, $baseTableName, $selectList);
            switch ($masterKeyCode) {
                case MasterKeyCode::ITF:
                    //・指定ITFコードを先頭にする
                    if ($criteria['itfCode'] > '') {
                        $sql .= ' ORDER BY CASE WHEN [ITFコード] = :itfCode THEN 0 ELSE 1 END, [ITFコード] ';
                    } else {
                        $sql .= ' ORDER BY [ITFコード] ';
                    }
                    break;
                case MasterKeyCode::UCHIWAKE:
                    //・並び替え：指定内訳商品のメーカープライベートコードを先頭にする
                    if ($criteria['uchiwakeCode'] > '') {
                        $sql .= ' ORDER BY CASE WHEN [内訳商品のメーカープライベートコード] = :uchiwakeCode THEN 0 ELSE 1 END, [内訳商品のメーカープライベートコード] ';
                    } else {
                        $sql .= ' ORDER BY [内訳商品のメーカープライベートコード] ';
                    }
                    break;
                default:
                    break;
            }

            //プリペアドステートメント
            $stmt = $this->prepare($sql);
            $this->bindFdbDataValue($stmt, '', $tableType, $criteria);
            switch ($masterKeyCode) {
                case MasterKeyCode::ITF:
                    if ($criteria['itfCode'] > '') {
                        $stmt->bindStrValue('itfCode', $criteria['itfCode']);
                    }
                    break;
                case MasterKeyCode::UCHIWAKE:
                    if ($criteria['uchiwakeCode'] > '') {
                        $stmt->bindStrValue('uchiwakeCode', $criteria['uchiwakeCode']);
                    }
                    break;
                default:
                    break;
            }
            try {
                //１行の全項目取得
                $list += $stmt->selectFirstRow();
            } catch (AspitNoRecordException $e) {
                //追加処理無し
            }
        }
        return $list;
    }

    /**
     * [M_FDB画像情報]リストの取得処理。
     *
     * @param string $tableType 参照元テーブル区分
     * @param array  $criteria  抽出条件
     * @return array [M_FDB画像情報]リスト
     * @throws AspitDatabaseException DBエラー発生時
     */
    private function selectFdbDataForImage(string $tableType, array $criteria): array
    {
        $masterKeyCode = MasterKeyCode::IMAGE;
        $list = [];

        //・[M_FDBﾏｽﾀ項目名管理]を取得（全て）
        $fdbColumnList = $this->selectFdbColumnListAsTableName($masterKeyCode, []);

        //・固定項目の取得
        $fixedColumnList = array_filter($fdbColumnList, function (array $item) {
            return in_array($item['項目連番'], [1, 2, 3, 4]);
        });

        //SELECT句用
        $selectList = array_map(function ($item) use ($masterKeyCode) {
            return "[{$item['項目名']}] AS [{$masterKeyCode}_{$item['ｶﾃｺﾞﾘｰCD']}_{$item['項目連番']}]";
        }, $fixedColumnList);

        //SQL構築
        $sql = $this->getFdbDataSubQuery('', $tableType, 'M_FDB画像情報', $selectList);

        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $this->bindFdbDataValue($stmt, '', $tableType, $criteria);
        try {
            //１行の全項目取得
            $list += $stmt->selectFirstRow();
        } catch (AspitNoRecordException $e) {
            //追加処理無し
        }

        //・タブ項目の取得
        $tabColumnList = array_filter($fdbColumnList, function (array $item) {
            return !in_array($item['項目連番'], [1, 2, 3, 4, 5]);
        });
        foreach (array_keys(Fmf020FdbData::getCategoryInImage()) as $category) {
            //SELECT句用
            $selectList = array_map(function ($item) use ($masterKeyCode, $category) {
                return "[{$item['項目名']}] AS [{$masterKeyCode}_{$category}_{$item['項目連番']}]";
            }, $tabColumnList);
            //SQL構築
            $sql = $this->getFdbDataSubQuery('', $tableType, 'M_FDB画像情報', $selectList);
            $sql .= ' AND [画像区分] = :category ';
            //プリペアドステートメント
            $stmt = $this->prepare($sql);
            $this->bindFdbDataValue($stmt, '', $tableType, $criteria);
            $stmt->bindStrValue('category', $category);
            try {
                //１行の全項目取得
                $list += $stmt->selectFirstRow();
            } catch (AspitNoRecordException $e) {
                //追加処理無し
            }
        }
        return $list;
    }

    /**
     * 添付ファイルのキー項目取得処理。
     *
     * ・ASPIT業務共通部品ヘルパーのFDB画像部品に渡すためのキー情報を返却する。
     * ・'tableType'は、呼び出すFDB画像部品を分岐させるために用いる。
     *
     * @param string $tableType   参照元テーブル区分
     * @param array  $requestData 画面からのリクエストデータ
     * @return array 画像キー項目リスト
     * @throws AspitDatabaseException DBエラー発生時
     */
    private function selectFdbFileList(string $tableType, array $requestData): array
    {
        //・抽出条件
        $criteria = $this->getFdbDataCriteria($tableType, $requestData);

        $list = [];
        foreach (array_keys(Fmf020FdbData::getCategoryInImage()) as $category) {
            if ($category === 'G99') {
                for ($idx = 1; $idx <= 3; $idx++) {
                    //SQL構築
                    $sql = $this->getFdbDataSubQuery('', $tableType, 'M_FDBASPIT添付ファイル');
                    $sql .= " AND [添付ファイルCD] = :fileCode ";
                    $sql .= " AND ISNULL([添付ファイル_拡張子], '') > '' ";
                    //プリペアドステートメント
                    $stmt = $this->prepare($sql);
                    $this->bindFdbDataValue($stmt, '', $tableType, $criteria);
                    $stmt->bindIntValue('fileCode', $idx);
                    //存在チェック
                    $exist = $stmt->selectExistData();

                    //・項目連番=1~3を添付ファイルとする。
                    $key = MasterKeyCode::IMAGE . '_' . $category . '_' . $idx;
                    $list[$key] = $criteria + [
                            'tableType'  => $tableType,
                            'imageKubun' => $category,
                            'fileCode'   => $idx,
                            'exist'      => $exist,
                        ];
                }
            } else {
                switch ($category) {
                    case 'G09':
                        //SQL構築
                        $sql = $this->getFdbDataSubQuery('', $tableType, 'M_FDB商品情報_品質詳細');
                        $sql .= " AND ISNULL([製造工程図_拡張子], '') > '' ";
                        //プリペアドステートメント
                        $stmt = $this->prepare($sql);
                        $this->bindFdbDataValue($stmt, '', $tableType, $criteria);
                        break;
                    case 'G10':
                        //SQL構築
                        $sql = $this->getFdbDataSubQuery('', $tableType, 'M_FDB商品情報_品質詳細');
                        $sql .= " AND ISNULL([品質規格と管理基準_拡張子], '') > '' ";
                        //プリペアドステートメント
                        $stmt = $this->prepare($sql);
                        $this->bindFdbDataValue($stmt, '', $tableType, $criteria);
                        break;
                    default:
                        //SQL構築
                        $sql = $this->getFdbDataSubQuery('', $tableType, 'M_FDB画像情報');
                        $sql .= " AND [画像区分] = :imageKubun ";
                        $sql .= " AND ISNULL([拡張子], '') > '' ";
                        //プリペアドステートメント
                        $stmt = $this->prepare($sql);
                        $this->bindFdbDataValue($stmt, '', $tableType, $criteria);
                        $stmt->bindStrValue('imageKubun', $category);
                        break;
                }
                //存在チェック
                $exist = $stmt->selectExistData();

                //・項目連番=1を画像ファイルとする。
                $key = MasterKeyCode::IMAGE . '_' . $category . '_1';
                $list[$key] = $criteria + [
                        'tableType'  => $tableType,
                        'imageKubun' => $category,
                        'fileCode'   => '',
                        'exist'      => $exist,
                    ];
            }
        }
        return $list;
    }

    //endregion

    //region ITFコード、内訳商品のメーカープライベートコード

    /**
     * ITFコードリストの取得処理。
     *
     * @param array $requestData 画面からのリクエストデータ
     * @return array ITFコードリスト
     * @throws AspitDatabaseException DBエラー発生時
     */
    public function selectItfCodeList(array $requestData): array
    {
        $fdbTableType = $this->getFdbTableType($requestData);
        //・抽出条件の取得
        $criteria = $this->getFdbDataCriteria($fdbTableType, $requestData);
        $criteria += [
            'itfCode' => $requestData['itfCode'] ?: '',
        ];

        return $this->selectKeyValueItfCodeList($fdbTableType, $criteria);
    }

    /**
     * ITFコードリスト（key-value）の取得処理。
     *
     * @param string $tableType 参照元テーブル区分
     * @param array  $criteria  抽出条件
     * @return array ITFコードリスト
     * @throws AspitDatabaseException DBエラー発生時
     */
    private function selectKeyValueItfCodeList(string $tableType, array $criteria): array
    {
        $selectList = [
            '[ITFコード] AS [key]',
            '[ITFコード] AS [value]',
        ];

        //SQL構築
        $sql = $this->getFdbDataSubQuery('', $tableType, 'M_FDBITF情報', $selectList);
        //・並び替え：指定ITFコードを先頭にする
        if ($criteria['itfCode'] > '') {
            $sql .= ' ORDER BY CASE WHEN [ITFコード] = :itfCode THEN 0 ELSE 1 END, [ITFコード] ';
        } else {
            $sql .= ' ORDER BY [ITFコード] ';
        }

        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $this->bindFdbDataValue($stmt, '', $tableType, $criteria);
        if ($criteria['itfCode'] > '') {
            $stmt->bindStrValue('itfCode', $criteria['itfCode']);
        }
        //key-value取得
        return $stmt->selectKeyValueData();
    }

    /**
     * 内訳商品のメーカープライベートコードリストの取得処理。
     *
     * @param array $requestData 画面からのリクエストデータ
     * @return array 内訳商品のメーカープライベートコードリスト
     * @throws AspitDatabaseException DBエラー発生時
     */
    public function selectUchiwakeCodeList(array $requestData): array
    {
        $fdbTableType = $this->getFdbTableType($requestData);
        //・抽出条件の取得
        $criteria = $this->getFdbDataCriteria($fdbTableType, $requestData);
        $criteria += [
            'uchiwakeCode' => $requestData['uchiwakeCode'] ?: '',
        ];

        return $this->selectKeyValueUchiwakeCodeList($fdbTableType, $criteria);
    }

    /**
     * 内訳商品のメーカープライベートコードリスト（key-value）の取得処理。
     *
     * @param string $tableType 参照元テーブル区分
     * @param array  $criteria  抽出条件
     * @return array 内訳商品のメーカープライベートコードリスト
     * @throws AspitDatabaseException DBエラー発生時
     */
    private function selectKeyValueUchiwakeCodeList(string $tableType, array $criteria): array
    {
        $selectList = [
            '[内訳商品のメーカープライベートコード] AS [key]',
            '[内訳商品のメーカープライベートコード] AS [value]',
        ];

        //SQL構築
        $sql = $this->getFdbDataSubQuery('', $tableType, 'M_FDB内訳情報', $selectList);
        //・並び替え：指定内訳商品のメーカープライベートコードを先頭にする
        if ($criteria['uchiwakeCode'] > '') {
            $sql .= ' ORDER BY CASE WHEN [内訳商品のメーカープライベートコード] = :uchiwakeCode THEN 0 ELSE 1 END, [内訳商品のメーカープライベートコード] ';
        } else {
            $sql .= ' ORDER BY [内訳商品のメーカープライベートコード] ';
        }

        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $this->bindFdbDataValue($stmt, '', $tableType, $criteria);
        if ($criteria['uchiwakeCode'] > '') {
            $stmt->bindStrValue('uchiwakeCode', $criteria['uchiwakeCode']);
        }
        //key-value取得
        return $stmt->selectKeyValueData();
    }

    //endregion

    //region その他のワーク取得

    /**
     * [WM_FDB商品情報登録]のレコード取得処理。
     *
     * @param array $requestData 画面からのリクエストデータ
     * @return array [WM_FDB商品情報登録]
     * @throws AspitDatabaseException DBエラー発生時
     */
    public function selectWMShohinInfoEntry(array $requestData): array
    {
        //SQL構築
        $sql = <<<SQL
SELECT [承認ルートCD]
 FROM [WM_FDB商品情報登録] WITH(NOLOCK)
 WHERE [作成日時] = :createDateTime
 AND [AspitID] = :aspitId
SQL;
        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindStrValue('createDateTime', $requestData['createDateTime']);
        $stmt->bindStrValue('aspitId', $this->getAspitID());
        //１行の全項目取得
        try {
            return $stmt->selectFirstRow();
        } catch (AspitNoRecordException $e) {
            //デフォルト値
            return ['承認ルートCD' => ''];
        }
    }

    //endregion

    //region 承認ルート関連情報の取得

    /**
     * 承認ルートリスト（確認時）の取得処理。
     *
     * @param array $requestData 画面からのリクエストデータ
     * @return array 承認ルートリスト
     * @throws AspitDatabaseException DBエラー発生時
     */
    public function selectShoninRoute(array $requestData): array
    {
        switch ($requestData['shoninRouteCode']) {
            case '': //未選択（一時保存のとき未選択の可能性がある）
                return ['' => '選択してください'];
            case '0': //承認機能を使用しない場合
                return ['0' => '承認機能を使用しない'];
            default: //[M_FDB承認ルート]から取得
                break;
        }

        //SQL構築
        $sql = <<<SQL
SELECT
 [承認ルートCD]
,[承認ルート名称]
 FROM [M_FDB承認ルート] WITH(NOLOCK)
 WHERE [利用者区分] = :workUserType
 AND [企業CD] = :workComCode
 AND [承認ルートCD] = :shoninRouteCode
SQL;
        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindIntValue('workUserType', $this->getAspitSession()->workUserType());
        $stmt->bindIntValue('workComCode', $this->getAspitSession()->workComCode());
        $stmt->bindIntValue('shoninRouteCode', $requestData['shoninRouteCode']);
        //key-value取得
        return $stmt->selectKeyValueData();
    }

    /**
     * 承認ルートリスト（商品更新時）の取得処理。
     *
     * @param array $requestData 画面からのリクエストデータ
     * @return array 承認ルートリスト
     * @throws AspitDatabaseException DBエラー発生時
     */
    public function selectShoninRouteListAsNew(array $requestData): array
    {
        $isPBModule = ($requestData['moduleKubun'] === '2');

        //SQL構築
        $sql = <<<SQL
SELECT
 [承認ルートCD]
,[承認ルート名称]
 FROM [M_FDB承認ルート] WITH(NOLOCK)
 WHERE [利用者区分] = :workUserType
 AND [企業CD] = :workComCode
SQL;
        if ($isPBModule) {
            $sql .= " AND ISNULL([承認依頼先ユーザID], '') > '' ";
        } else {
            $sql .= " AND ISNULL([承認依頼先ユーザID], '') = '' ";
        }
        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindIntValue('workUserType', $this->getAspitSession()->workUserType());
        $stmt->bindIntValue('workComCode', $this->getAspitSession()->workComCode());
        //key-value取得
        $data = $stmt->selectKeyValueData();
        //・リスト作成
        if (!$isPBModule) {
            //PB以外は「承認機能を使用しない」を選択可
            return ['' => '選択してください', '0' => '承認機能を使用しない'] + $data;
        } else if ($this->notEmpty($data)) {
            return ['' => '選択してください'] + $data;
        } else {
            return ['' => '承認ルートの設定を行ってください'];
        }
    }

    /**
     * 承認ルートリストの取得処理。
     *
     * @param array $requestData 画面からのリクエストデータ
     * @param bool  $userOnly    ログインユーザで絞り込む
     * @return array 承認ルートリスト
     * @throws AspitDatabaseException DBエラー発生時
     */
    public function selectShoninRouteList(array $requestData, bool $userOnly = false): array
    {
        $requestId = $requestData['approvedRequestId'];

        //・１次承認かどうか判定する
        //SQL構築
        $sql = <<<SQL
SELECT
 CASE
 WHEN [M_FDB商品情報_承認履歴].[承認担当利用者区分] = 6 AND [M_FDB商品情報_承認依頼].[メーカー承認ルートCD] IS NULL THEN 1
 WHEN [M_FDB商品情報_承認履歴].[承認担当利用者区分] = 2 AND [M_FDB商品情報_承認依頼].[仕入先承認ルートCD] IS NULL THEN 1
 WHEN [M_FDB商品情報_承認履歴].[承認担当利用者区分] = 3 AND [M_FDB商品情報_承認依頼].[企業承認ルートCD] IS NULL THEN 1
 ELSE 0 END
 FROM [M_FDB商品情報_承認依頼] WITH(NOLOCK)
 INNER JOIN [M_FDB商品情報_承認履歴] WITH(NOLOCK)
 ON [M_FDB商品情報_承認履歴].[承認依頼ID] = [M_FDB商品情報_承認依頼].[承認依頼ID]
 WHERE [M_FDB商品情報_承認依頼].[承認依頼ID] = :requestId
 AND [M_FDB商品情報_承認履歴].[承認ステータス] = 0
SQL;
        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindIntValue('requestId', $requestId);
        //単一項目取得
        try {
            $isFirst = $stmt->selectFirstData() === '1';
        } catch (AspitNoRecordException $e) {
            //想定外
            throw new AspitDatabaseUnexpectedException();
        }

        //・１次承認で選択できる承認ルートリストの取得か、ラベル表示用の取得
        if ($isFirst) {
            //・１次承認で選択可能な承認ルートを取得
            //SQL構築
            $sql = <<<SQL
SELECT
 [M_FDB承認ルート].[承認ルートCD]
,[M_FDB承認ルート].[承認ルート名称]
 FROM [M_FDB承認ルート] WITH(NOLOCK)
 INNER JOIN [M_FDB承認ルート詳細] WITH(NOLOCK)
 ON [M_FDB承認ルート詳細].[企業CD] = [M_FDB承認ルート].[企業CD]
 AND [M_FDB承認ルート詳細].[利用者区分] = [M_FDB承認ルート].[利用者区分]
 AND [M_FDB承認ルート詳細].[承認ルートCD] = [M_FDB承認ルート].[承認ルートCD]
 INNER JOIN (
    SELECT
     [承認依頼先ユーザID]
    ,[承認依頼先ユーザ企業CD]
    ,[承認依頼].[承認担当利用者区分]
    FROM [M_FDB承認ルート] WITH(NOLOCK)
    INNER JOIN (
        SELECT
         CASE
         WHEN [M_FDB商品情報_承認履歴].[承認担当利用者区分] = 2 THEN [M_FDB商品情報_承認依頼].[メーカーCD]
         WHEN [M_FDB商品情報_承認履歴].[承認担当利用者区分] = 3 THEN [M_FDB商品情報_承認依頼].[仕入先CD]
         ELSE NULL END AS [承認依頼企業CD]
        ,CASE
         WHEN [M_FDB商品情報_承認履歴].[承認担当利用者区分] = 2 THEN 6
         WHEN [M_FDB商品情報_承認履歴].[承認担当利用者区分] = 3 THEN 2
         ELSE NULL END AS [承認依頼利用者区分]
        ,CASE
         WHEN [M_FDB商品情報_承認履歴].[承認担当利用者区分] = 2 THEN [M_FDB商品情報_承認依頼].[メーカー承認ルートCD]
         WHEN [M_FDB商品情報_承認履歴].[承認担当利用者区分] = 3 THEN [M_FDB商品情報_承認依頼].[仕入先承認ルートCD]
         ELSE NULL END AS [承認依頼承認ルートCD]
        ,[承認担当利用者区分]
         FROM [M_FDB商品情報_承認依頼] WITH(NOLOCK)
         INNER JOIN [M_FDB商品情報_承認履歴] WITH(NOLOCK)
         ON [M_FDB商品情報_承認履歴].[承認依頼ID] = [M_FDB商品情報_承認依頼].[承認依頼ID]
         WHERE [M_FDB商品情報_承認依頼].[承認依頼ID] = :requestId
         AND [M_FDB商品情報_承認履歴].[承認ステータス] = 0
     ) AS [承認依頼]
     ON [承認依頼].[承認依頼企業CD] = [M_FDB承認ルート].[企業CD]
     AND [承認依頼].[承認依頼利用者区分] = [M_FDB承認ルート].[利用者区分]
     AND [承認依頼].[承認依頼承認ルートCD] = [M_FDB承認ルート].[承認ルートCD]
 ) AS [承認ルート_承認依頼先]
 ON [承認ルート_承認依頼先].[承認依頼先ユーザ企業CD] = [M_FDB承認ルート詳細].[企業CD]
 AND [承認ルート_承認依頼先].[承認担当利用者区分] = [M_FDB承認ルート詳細].[利用者区分]
 AND [承認ルート_承認依頼先].[承認依頼先ユーザID] = [M_FDB承認ルート詳細].[承認ユーザID]
 WHERE [M_FDB承認ルート詳細].[承認段階] = 1
SQL;
            //・ログインユーザで絞り込む
            if ($userOnly) {
                $sql .= ' AND [M_FDB承認ルート詳細].[承認ユーザID] = :logonUserId ';
            }
            //プリペアドステートメント
            $stmt = $this->prepare($sql);
            $stmt->bindIntValue('requestId', $requestId);
            if ($userOnly) {
                $stmt->bindStrValue('logonUserId', $this->getAspitSession()->logonUserId());
            }
            //key-value取得
            $data = $stmt->selectKeyValueData();
            if ($userOnly) {
                return $data; //そのまま返却
            } else if ($this->notEmpty($data)) {
                return ['' => '選択してください'] + $data;
            } else {
                return ['' => '承認ルートの設定を行ってください'];
            }
        } else {
            //・２次承認以降の承認ルートを取得
            //SQL構築
            $sql = <<<SQL
SELECT
 [M_FDB承認ルート].[承認ルートCD]
,[M_FDB承認ルート].[承認ルート名称]
 FROM [M_FDB承認ルート] WITH(NOLOCK)
 INNER JOIN (
    SELECT
     CASE
     WHEN [M_FDB商品情報_承認履歴].[承認担当利用者区分] = 6 THEN [M_FDB商品情報_承認依頼].[メーカーCD]
     WHEN [M_FDB商品情報_承認履歴].[承認担当利用者区分] = 2 THEN [M_FDB商品情報_承認依頼].[仕入先CD]
     WHEN [M_FDB商品情報_承認履歴].[承認担当利用者区分] = 3 THEN [M_FDB商品情報_承認依頼].[企業CD]
     ELSE NULL END AS [承認担当企業CD]
    ,CASE
     WHEN [M_FDB商品情報_承認履歴].[承認担当利用者区分] = 6 THEN [M_FDB商品情報_承認依頼].[メーカー承認ルートCD]
     WHEN [M_FDB商品情報_承認履歴].[承認担当利用者区分] = 2 THEN [M_FDB商品情報_承認依頼].[仕入先承認ルートCD]
     WHEN [M_FDB商品情報_承認履歴].[承認担当利用者区分] = 3 THEN [M_FDB商品情報_承認依頼].[企業承認ルートCD]
     ELSE NULL END AS [承認担当承認ルートCD]
    ,[M_FDB商品情報_承認履歴].[承認担当利用者区分]
    ,[M_FDB商品情報_承認履歴].[承認段階]
     FROM [M_FDB商品情報_承認依頼] WITH(NOLOCK)
     INNER JOIN [M_FDB商品情報_承認履歴] WITH(NOLOCK)
     ON [M_FDB商品情報_承認履歴].[承認依頼ID] = [M_FDB商品情報_承認依頼].[承認依頼ID]
     WHERE [M_FDB商品情報_承認依頼].[承認依頼ID] = :requestId
     AND [M_FDB商品情報_承認履歴].[承認ステータス] = 0
 ) AS [承認担当]
 ON [承認担当].[承認担当企業CD] = [M_FDB承認ルート].[企業CD]
 AND [承認担当].[承認担当利用者区分] = [M_FDB承認ルート].[利用者区分]
 AND [承認担当].[承認担当承認ルートCD] = [M_FDB承認ルート].[承認ルートCD]
SQL;
            //・ログインユーザで絞り込む
            if ($userOnly) {
                $sql .= <<<PARTS
 WHERE EXISTS (
  SELECT *
  FROM [M_FDB承認ルート詳細] WITH(NOLOCK)
  WHERE [企業CD] = [M_FDB承認ルート].[企業CD]
  AND [利用者区分] = [M_FDB承認ルート].[利用者区分]
  AND [承認ルートCD] = [M_FDB承認ルート].[承認ルートCD]
  AND [承認段階] = [承認担当].[承認段階]
  AND [承認ユーザID] = :logonUserId
 )
PARTS;
            }
            //プリペアドステートメント
            $stmt = $this->prepare($sql);
            $stmt->bindIntValue('requestId', $requestId);
            if ($userOnly) {
                $stmt->bindStrValue('logonUserId', $this->getAspitSession()->logonUserId());
            }
            //key-value取得
            return $stmt->selectKeyValueData();
        }
    }

    /**
     * 承認ルート関連情報の取得処理。
     *
     * 返却値は 'key', 'value', 'text' で１セットとする。
     *
     * @param array $requestData 画面からのリクエストデータ
     * @return array 承認ルート関連情報
     * @throws AspitDatabaseException DBエラー発生時
     */
    public function selectShoninRouteInfo(array $requestData): array
    {
        $aspitSession = $this->getAspitSession();
        $shoninRouteCode = $requestData['shoninRouteCode'];

        //・未選択は取得しない
        if ($shoninRouteCode === '' || $shoninRouteCode === '0') {
            return [];
        }

        if ($aspitSession->workUserType() === UserType::MAKER && $requestData['moduleKubun'] === '2') {
            //・メーカーログインでPBモジュールの場合
            //SQL構築
            $sql = <<<SQL
SELECT
 [項目リスト].[key]
,[項目リスト].[value]
,[項目リスト].[text]
 FROM (
SELECT
 [M_仕入先].[仕入先CD]
,'0_0_73' AS [key]
,ISNULL([MNT_FDB委託元仕入先名称].[ﾒｰｶｰ名称], [M_仕入先].[仕入先名称]) AS [value]
,ISNULL([MNT_FDB委託元仕入先名称].[ﾒｰｶｰ名称], [M_仕入先].[仕入先名称]) AS [text]
 FROM [M_仕入先] WITH(NOLOCK)
 LEFT JOIN [MNT_FDB委託元仕入先名称] WITH(NOLOCK)
 ON [M_仕入先].[仕入先CD] = [MNT_FDB委託元仕入先名称].[仕入先CD]
UNION
SELECT
 [M_仕入先].[仕入先CD]
,'0_1_74' AS [key]
,ISNULL([MNT_FDB委託元仕入先名称].[ﾒｰｶｰｶﾅ名称], [M_仕入先].[仕入先ｶﾅ名称]) AS [value]
,ISNULL([MNT_FDB委託元仕入先名称].[ﾒｰｶｰｶﾅ名称], [M_仕入先].[仕入先ｶﾅ名称]) AS [text]
 FROM [M_仕入先] WITH(NOLOCK)
 LEFT JOIN [MNT_FDB委託元仕入先名称] WITH(NOLOCK)
 ON [M_仕入先].[仕入先CD] = [MNT_FDB委託元仕入先名称].[仕入先CD]
) AS [項目リスト]
 WHERE EXISTS (
     SELECT *
     FROM [M_FDB承認ルート] WITH(NOLOCK)
     WHERE [利用者区分] = :workUserType
     AND [企業CD] = :workComCode
     AND [承認ルートCD] = :shoninRouteCode
     AND [承認依頼先ユーザ企業CD] = [項目リスト].[仕入先CD]
 )
SQL;
            //プリペアドステートメント
            $stmt = $this->prepare($sql);
            $stmt->bindIntValue('workUserType', UserType::MAKER);
            $stmt->bindIntValue('workComCode', $aspitSession->workComCode());
            $stmt->bindIntValue('shoninRouteCode', $shoninRouteCode);
            //複数項目取得
            return $stmt->selectArrayData();
        }

        //取得条件該当無し
        return [];
    }

    /**
     * 最終承認却下理由の取得処理。
     *
     * @param array $requestData 画面からのリクエストデータ
     * @return string 最終承認却下理由
     * @throws AspitDatabaseException DBエラー発生時
     */
    public function selectLatestRejectReason(array $requestData): string
    {
        if ($requestData['isUpdate']) {
            //・最新の承認依頼を取得
            //SQL構築
            $sql = <<<SQL
SELECT [却下理由]
 FROM [M_FDB商品情報_承認履歴] WITH(NOLOCK)
 INNER JOIN (
  SELECT MAX([承認依頼ID]) AS 承認依頼ID
  FROM [M_FDB商品情報_承認依頼] WITH(NOLOCK)
  WHERE [業者CD] = :comCode
  AND [メーカーコード] = :makerCode
  AND [メーカープライベートコード] = :makerPrivateCode
  AND [共通商品コード] = :commonShohinCode
  GROUP BY [業者CD],[メーカーコード],[メーカープライベートコード],[共通商品コード]
 ) AS 承認依頼
 ON 承認依頼.[承認依頼ID] = [M_FDB商品情報_承認履歴].[承認依頼ID]
 WHERE [承認ステータス] = 9
SQL;
            //プリペアドステートメント
            $stmt = $this->prepare($sql);
            $stmt->bindIntValue('comCode', $requestData['kigyoCode'] > '0' ? $requestData['kigyoCode'] : $requestData['gyoshaCode']);
            $stmt->bindStrValue('makerCode', $requestData['makerCode']);
            $stmt->bindStrValue('makerPrivateCode', $requestData['makerPrivateCode']);
            $stmt->bindStrValue('commonShohinCode', $requestData['commonShohinCode']);
            //単一項目取得
            try {
                return $stmt->selectFirstData();
            } catch (AspitNoRecordException $e) {
                //却下されていない
            }
        } else if ($requestData['approvedRequestId'] > '0') {
            //・新規登録の承認依頼に対して取得
            //SQL構築
            $sql = <<<SQL
SELECT [却下理由]
 FROM [M_FDB商品情報_承認履歴] WITH(NOLOCK)
 WHERE [承認依頼ID] = :requestId
 AND [承認ステータス] = 9
SQL;
            //プリペアドステートメント
            $stmt = $this->prepare($sql);
            $stmt->bindIntValue('requestId', $requestData['approvedRequestId']);
            //単一項目取得
            try {
                return $stmt->selectFirstData();
            } catch (AspitNoRecordException $e) {
                //却下されていない
            }
        }

        return '';
    }
    //endregion

    //region 参照元テーブル関連

    /**
     * 参照元テーブル区分の取得処理。
     *
     * - 作成日時が存在する場合、ワーク作成後と見なしワークから取得する。
     * - 一時保存データ読込の場合、一時保存データか未更新データか判断して参照元を変える。
     * - 更新時はマスタから参照する。
     *
     * @param array $requestData 画面からのリクエストデータ
     * @return string 参照元テーブル区分
     */
    private function getFdbTableType(array $requestData): string
    {
        if ($this->notEmpty($requestData['createDateTime'])) {
            //・WM_ 参照
            return self::FDB_TABLE_TYPE_WORK;
        }

        //-- 一時保存データ読込画面から遷移
        if (array_key_exists('tempLoad_loadType', $requestData)) {
            if ($requestData['tempLoad_loadType'] === 'temp') {
                //・TMP_ 参照
                return self::FDB_TABLE_TYPE_TEMP;
            } else if ($requestData['tempLoad_loadType'] === 'work') {
                //・WM_ 参照
                return self::FDB_TABLE_TYPE_WORK;
            }
        }

        //・M_xxx_承認前 参照
        if ($requestData['approvedRequestId'] > '0') {
            return self::FDB_TABLE_TYPE_SHONIN;
        }

        //・M_xxx_企業 参照
        if ($requestData['kigyoCode'] > '0') {
            return self::FDB_TABLE_TYPE_KIGYO;
        }

        //・M_ 参照
        return self::FDB_TABLE_TYPE_MAIN;
    }

    /**
     * 参照元テーブル区分（右側）の取得処理。
     *
     * ・返却値は、ワーク登録時やFDB情報テーブル取得時に参照元テーブルを判断する際に利用する。
     *
     * @param array $requestData 画面からのリクエストデータ
     * @return string 参照元テーブル区分
     * @throws AspitDatabaseException DBエラー発生時
     */
    public function getFdbTableTypeOfRight(array $requestData): string
    {
        //・承認前の承認依頼IDを取得
        $requestId = (int)$requestData['latestApprovedRequestId'];
        if ($requestId > 0) {
            //M_ or _企業から参照
            $keys = $this->selectComCodeByUnapproved($requestId);
            if ($this->notEmpty($keys)) {
                return $keys['tableType'];
            }
        }

        //承認前の取得無し
        return '';
    }

    /**
     * 参照元テーブル毎の抽出条件の取得処理。
     *
     * ・bindFdbDataValue() に渡す用の抽出条件を返却。
     *
     * @param string $tableType   参照元テーブル区分
     * @param array  $requestData 画面からのリクエストデータ
     * @return array 抽出条件
     * @throws AspitDatabaseException DBエラー発生時
     */
    private function getFdbDataCriteria(string $tableType, array $requestData): array
    {
        //・絞り込み条件の設定
        $criteria = [
            'createDateTime'    => '',
            'aspitId'           => '',
            'gyoshaCode'        => '0',
            'kigyoCode'         => '0',
            'makerCode'         => '',
            'makerPrivateCode'  => '',
            'commonShohinCode'  => '',
            'approvedRequestId' => '0',
        ];
        switch ($tableType) {
            case self::FDB_TABLE_TYPE_WORK:
                if ($this->notEmpty($requestData['createDateTime'])) {
                    //-- ワーク登録後は、作成日時で取得
                    $criteria['createDateTime'] = $requestData['createDateTime'];
                    $criteria['aspitId'] = $this->getAspitID();
                    $primaryKeys = $this->selectWMPrimaryKey($requestData['createDateTime']);
                    $criteria = array_merge($criteria, $primaryKeys);
                } else {
                    //-- 一時保存データ読込画面からは、ワークテーブルから取得
                    $criteria['createDateTime'] = $requestData['createDateTime_TMP'] ?: $requestData['createDateTime'];
                    $criteria['aspitId'] = $requestData['aspitId'];
                    $criteria['gyoshaCode'] = $requestData['gyoshaCode'];
                    $criteria['makerCode'] = $requestData['makerCode'];
                    $criteria['makerPrivateCode'] = $requestData['makerPrivateCode'];
                    $criteria['commonShohinCode'] = $requestData['commonShohinCode'];
                }
                break;
            case self::FDB_TABLE_TYPE_TEMP:
                $criteria['createDateTime'] = $requestData['createDateTime_TMP'] ?: $requestData['createDateTime'];
                $criteria['gyoshaCode'] = $requestData['gyoshaCode'];
                $criteria['kigyoCode'] = $requestData['kigyoCode'];
                $criteria['makerCode'] = $requestData['makerCode'];
                $criteria['makerPrivateCode'] = $requestData['makerPrivateCode'];
                $criteria['commonShohinCode'] = $requestData['commonShohinCode'];
                break;
            case self::FDB_TABLE_TYPE_SHONIN:
                $criteria['approvedRequestId'] = $requestData['approvedRequestId'];
                $criteria['gyoshaCode'] = $this->selectComCodeByUnapproved((int)$requestData['approvedRequestId'])['comCode'];
                $criteria['makerCode'] = $requestData['makerCode'];
                $criteria['makerPrivateCode'] = $requestData['makerPrivateCode'];
                $criteria['commonShohinCode'] = $requestData['commonShohinCode'];
                break;
            case self::FDB_TABLE_TYPE_KIGYO:
                $criteria['kigyoCode'] = $requestData['kigyoCode'];
                $criteria['makerCode'] = $requestData['makerCode'];
                $criteria['makerPrivateCode'] = $requestData['makerPrivateCode'];
                $criteria['commonShohinCode'] = $requestData['commonShohinCode'];
                break;
            case self::FDB_TABLE_TYPE_MAIN:
                $criteria['gyoshaCode'] = $requestData['gyoshaCode'];
                $criteria['makerCode'] = $requestData['makerCode'];
                $criteria['makerPrivateCode'] = $requestData['makerPrivateCode'];
                $criteria['commonShohinCode'] = $requestData['commonShohinCode'];
                break;
            default:
                break;
        }

        return $criteria;
    }

    /**
     * 参照元テーブルのサブクエリを生成して返却する。
     *
     * @param string $prefix    パラメータプレフィックス。１SQL内で一意となるようにすること。
     * @param string $tableType 参照元テーブル区分
     * @param string $tableName 基準テーブル名
     * @param array  $columns   取得カラムリスト
     * @return string 参照元テーブルのサブクエリ
     */
    private function getFdbDataSubQuery(string $prefix, string $tableType, string $tableName, array $columns = ['*']): string
    {
        $replacedTableName = $this->getReplacedTableName($tableType, $tableName);

        //SQL構築
        $sql = 'SELECT ' . implode(',', $columns);
        $sql .= " FROM [$replacedTableName] WITH(NOLOCK)";

        //・参照テーブル毎の絞り込み条件
        switch ($tableType) {
            case self::FDB_TABLE_TYPE_WORK: //WM_FDBxxx
                $sql .= " WHERE [作成日時] = :__{$prefix}createDateTime__";
                $sql .= " AND [AspitID] = :__{$prefix}aspitId__";
                break;
            case self::FDB_TABLE_TYPE_TEMP: //TMP_FDBxxx
                $sql .= " WHERE [作成日時] = :__{$prefix}createDateTime__";
                $sql .= " AND [業者CD] = :__{$prefix}gyoshaCode__";
                $sql .= " AND [企業CD] = :__{$prefix}kigyoCode__";
                $sql .= " AND [メーカーコード] = :__{$prefix}makerCode__";
                $sql .= " AND [メーカープライベートコード] = :__{$prefix}makerPrivateCode__";
                $sql .= " AND [共通商品コード] = :__{$prefix}commonShohinCode__";
                break;
            case self::FDB_TABLE_TYPE_SHONIN: //M_FDBxxx_承認前
                $sql .= " WHERE [承認依頼ID] = :__{$prefix}approvedRequestId__";
                $sql .= " AND [業者CD] = :__{$prefix}gyoshaCode__";
                $sql .= " AND [メーカーコード] = :__{$prefix}makerCode__";
                $sql .= " AND [メーカープライベートコード] = :__{$prefix}makerPrivateCode__";
                $sql .= " AND [共通商品コード] = :__{$prefix}commonShohinCode__";
                break;
            case self::FDB_TABLE_TYPE_KIGYO: //M_FDBxxx_企業
                $sql .= " WHERE [企業CD] = :__{$prefix}kigyoCode__";
                $sql .= " AND [メーカーコード] = :__{$prefix}makerCode__";
                $sql .= " AND [メーカープライベートコード] = :__{$prefix}makerPrivateCode__";
                $sql .= " AND [共通商品コード] = :__{$prefix}commonShohinCode__";
                break;
            default: //M_FDBxxx
                $sql .= " WHERE [業者CD] = :__{$prefix}gyoshaCode__";
                $sql .= " AND [メーカーコード] = :__{$prefix}makerCode__";
                $sql .= " AND [メーカープライベートコード] = :__{$prefix}makerPrivateCode__";
                $sql .= " AND [共通商品コード] = :__{$prefix}commonShohinCode__";
                break;
        }

        return $sql;
    }

    /**
     * getFdbDataSubQuery()専用のプリペアドステートメント取得処理。
     *
     * ・WHERE句のバインドは getFdbDataSubQuery() と合わせること
     *
     * @param AspitStatement $stmt      プリペアドステートメントクラス。
     * @param string         $prefix    パラメータプレフィックス。１SQL内で一意となるようにすること。
     * @param string         $tableType 参照元テーブル区分
     * @param array          $criteria  抽出条件
     * @throws AspitDatabaseException DBエラー発生時
     */
    private function bindFdbDataValue(AspitStatement $stmt, string $prefix, string $tableType, array $criteria)
    {
        //・参照テーブル毎の絞り込み条件
        $parameterInfoList = new ParameterInfoList();
        switch ($tableType) {
            case self::FDB_TABLE_TYPE_WORK:
                //WM_FDBxxx
                $parameterInfoList->addStrValue("__{$prefix}createDateTime__", $criteria['createDateTime']);
                $parameterInfoList->addStrValue("__{$prefix}aspitId__", $criteria['aspitId']);
                break;
            case self::FDB_TABLE_TYPE_TEMP:
                //TMP_FDBxxx
                $parameterInfoList->addStrValue("__{$prefix}createDateTime__", $criteria['createDateTime']);
                $parameterInfoList->addIntValue("__{$prefix}gyoshaCode__", $criteria['gyoshaCode']);
                $parameterInfoList->addIntValue("__{$prefix}kigyoCode__", $criteria['kigyoCode']);
                $parameterInfoList->addStrValue("__{$prefix}makerCode__", $criteria['makerCode']);
                $parameterInfoList->addStrValue("__{$prefix}makerPrivateCode__", $criteria['makerPrivateCode']);
                $parameterInfoList->addStrValue("__{$prefix}commonShohinCode__", $criteria['commonShohinCode']);
                break;
            case self::FDB_TABLE_TYPE_SHONIN:
                //M_FDBxxx_承認前
                $parameterInfoList->addIntValue("__{$prefix}approvedRequestId__", $criteria['approvedRequestId']);
                $parameterInfoList->addIntValue("__{$prefix}gyoshaCode__", $criteria['gyoshaCode']);
                $parameterInfoList->addStrValue("__{$prefix}makerCode__", $criteria['makerCode']);
                $parameterInfoList->addStrValue("__{$prefix}makerPrivateCode__", $criteria['makerPrivateCode']);
                $parameterInfoList->addStrValue("__{$prefix}commonShohinCode__", $criteria['commonShohinCode']);
                break;
            case self::FDB_TABLE_TYPE_KIGYO:
                //M_FDBxxx_企業
                $parameterInfoList->addIntValue("__{$prefix}kigyoCode__", $criteria['kigyoCode']);
                $parameterInfoList->addStrValue("__{$prefix}makerCode__", $criteria['makerCode']);
                $parameterInfoList->addStrValue("__{$prefix}makerPrivateCode__", $criteria['makerPrivateCode']);
                $parameterInfoList->addStrValue("__{$prefix}commonShohinCode__", $criteria['commonShohinCode']);
                break;
            default:
                //M_FDBxxx
                $parameterInfoList->addIntValue("__{$prefix}gyoshaCode__", $criteria['gyoshaCode']);
                $parameterInfoList->addStrValue("__{$prefix}makerCode__", $criteria['makerCode']);
                $parameterInfoList->addStrValue("__{$prefix}makerPrivateCode__", $criteria['makerPrivateCode']);
                $parameterInfoList->addStrValue("__{$prefix}commonShohinCode__", $criteria['commonShohinCode']);
        }
        $stmt->bindParameterInfoList($parameterInfoList);
    }

    /**
     * 参照元テーブル名の取得処理。
     *
     * @param string $tableType 参照元テーブル区分
     * @param string $tableName 基準テーブル名
     * @return string 参照元テーブル名
     */
    private function getReplacedTableName(string $tableType, string $tableName): string
    {
        switch ($tableType) {
            case self::FDB_TABLE_TYPE_WORK:
                return str_replace('M_', 'WM_', $tableName);
            case self::FDB_TABLE_TYPE_TEMP:
                return str_replace('M_', 'TMP_', $tableName);
            case self::FDB_TABLE_TYPE_SHONIN:
                return $tableName . '_承認前';
            case self::FDB_TABLE_TYPE_KIGYO:
                return $tableName . '_企業';
            default:
                return $tableName;
        }
    }

    /**
     * テーブル毎のカラムリスト取得処理
     *
     * ・[M_FDBﾏｽﾀ項目名管理]に無く指定テーブルに存在する項目を記載。
     *
     * @param string $tableName     指定テーブル名
     * @param string $fromTableType 参照元テーブル区分
     * @param string $toTableType   登録先テーブル区分
     * @param bool   $isHistory     履歴テーブルが対象
     * @return array カラムリスト
     */
    private function getColumnNameListNotInTable(string $tableName, string $fromTableType, string $toTableType, bool $isHistory): array
    {
        $columns = [];
        switch ($tableName) {
            case 'M_FDB商品情報_商品基本他':
                $columns = array_merge($columns, [
                    '[確認ﾕｰｻﾞID]',
                    '[登録・更新・削除区分]',
                ]);
                //-- 承認前 → 通常 の場合、特定の項目追加
                if (!$isHistory && $fromTableType === self::FDB_TABLE_TYPE_SHONIN && $toTableType === self::FDB_TABLE_TYPE_MAIN) {
                    $columns = array_merge($columns, [
                        '[ASPITﾒｰｶｰCD]',
                    ]);
                }
                break;
            case 'M_FDB商品情報_品質詳細':
                if (!$isHistory) {
                    $columns = array_merge($columns, [
                        '[製造工程図]',
                        '[製造工程図_拡張子]',
                        '[品質規格と管理基準]',
                        '[品質規格と管理基準_拡張子]',
                    ]);
                }
                break;
            case 'M_FDBITF情報':
            case 'M_FDB内訳情報':
                $columns = array_merge($columns, [
                    '[登録・更新・削除区分]',
                ]);
                break;
            case 'M_FDB画像情報':
                $columns = array_merge($columns, [
                    '[登録・更新・削除区分]',
                ]);
                if (!$isHistory) {
                    $columns = array_merge($columns, [
                        '[画像ファイル]',
                        '[拡張子]',
                    ]);
                }
                break;
            case 'M_FDBASPIT添付ファイル':
                $columns = array_merge($columns, [
                    '[添付ファイルCD]',
                    '[添付ファイル備考]',
                ]);
                if (!$isHistory) {
                    $columns = array_merge($columns, [
                        '[添付ファイル]',
                        '[添付ファイル_拡張子]',
                    ]);
                }
                break;
            default:
                break;
        }
        return $columns;
    }

    //endregion

    //region 結果メッセージ取得関連

    /**
     * 最終確認日付のチェック処理。
     *
     * @param array $requestData 画面からの引継ぎパラメータ
     * @return string メッセージ
     * @throws AspitDatabaseException DBエラー発生時
     */
    public function getValidationLastConfirmDate(array $requestData): string
    {
        $aspitSession = $this->getAspitSession();
        $isMakerLogin = $aspitSession->workUserType() === UserType::MAKER;
        //SQL構築
        $sql = <<<SQL
SELECT
    ISNULL(MASTER.[最新確認日付], ISNULL(MASTER.[最新変更日付], MASTER.[更新日付])) AS 最終確認日付
FROM [M_FDB商品情報_商品基本他] AS MASTER WITH(NOLOCK)
WHERE
    MASTER.[業者CD] = :gyoshaCode
AND MASTER.[メーカーコード] = :makerCode
AND MASTER.[メーカープライベートコード] = :makerPrivateCode
AND MASTER.[共通商品コード] = :commonShohinCode
AND EXISTS(
SELECT
    *
FROM [M_FDBﾒｰｶｰ登録商品_IN] WITH(NOLOCK)
WHERE
    [M_FDBﾒｰｶｰ登録商品_IN].[メーカーコード] = MASTER.[メーカーコード]
AND [M_FDBﾒｰｶｰ登録商品_IN].[メーカープライベートコード] = MASTER.[メーカープライベートコード]
AND [M_FDBﾒｰｶｰ登録商品_IN].[共通商品コード] = MASTER.[共通商品コード]
AND [M_FDBﾒｰｶｰ登録商品_IN].[ASPITﾒｰｶｰCD] = :aspitMakerCode
)
SQL;
        if ($requestData['kigyoCode'] > '0') {
            //FDB商品情報_企業をチェック
            $tableName = $this->getReplacedTableName(self::FDB_TABLE_TYPE_KIGYO, 'M_FDB商品情報_商品基本他');
            $sql = str_replace('[M_FDB商品情報_商品基本他]', "[$tableName]", $sql);
            $sql = str_replace('MASTER.[業者CD]', 'MASTER.[企業CD]', $sql);
        }
        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindIntValue('gyoshaCode', $requestData['kigyoCode'] > '0' ? $requestData['kigyoCode'] : $requestData['gyoshaCode']);
        $stmt->bindStrValue('makerCode', $requestData['makerCode']);
        $stmt->bindStrValue('makerPrivateCode', $requestData['makerPrivateCode']);
        $stmt->bindStrValue('commonShohinCode', $requestData['commonShohinCode']);
        $stmt->bindStrValue('aspitMakerCode', $isMakerLogin ? $aspitSession->workComCode() : '0');
        //単一項目取得
        try {
            $lastConfirmDate = $stmt->selectFirstData();
        } catch (AspitNoRecordException $e) {
            return "";
        }

        $message = "";
        $dateTime = date_create_immutable()->format(DateTimeUtility::DATE);
        $confirmDateOneYears = date_create_immutable($lastConfirmDate)->modify('+12 month')->format(DateTimeUtility::DATE);
        $confirmDateTwoYears = date_create_immutable($lastConfirmDate)->modify('+24 month')->format(DateTimeUtility::DATE);
        if ($dateTime >= $confirmDateTwoYears) {
            //最終確認日付が24か月以上経過している場合
            $message = "こちらの商品は現在非公開となっております。\n";
        } else if ($dateTime >= $confirmDateOneYears) {
            //最終確認日付が12か月以上経過している場合
            $twoYearsLater = date_create_immutable($confirmDateTwoYears)->format(DateTimeUtility::DATE_JP);
            $message = "こちらの商品は{$twoYearsLater}に非公開となります。\n";
        }
        return $message;
    }
    //endregion

    //endregion

    //region load_data_temp等での利用を想定したメソッド

    /**
     * 一時保存データの存在チェック処理。
     *
     * 以下をチェックする。<br>
     * ・WM_FDB商品情報_商品基本他<br>
     * ・TMP_FDB商品情報_商品基本他<br>
     *
     * @param array $requestData 画面からのリクエストデータ
     * @param array $makerInfo   メーカー情報
     * @return bool 存在する場合true
     * @throws AspitDatabaseException DBエラー発生時
     */
    public function selectExistWorkFdbInfo(array $requestData, array $makerInfo): bool
    {
        //・[M_FDB商品情報_商品基本他_承認前]の存在チェック
        $exist = count($this->selectUnapprovedFdbInfo($requestData, $makerInfo)) > 0;
        if ($exist) {
            //以降の処理は不要
            return true;
        }

        //・[TMP_FDB商品情報_商品基本他]の存在チェック
        $exist = count($this->selectTMPFdbInfo($requestData, $makerInfo)) > 0;
        if ($exist) {
            //以降の処理は不要
            return true;
        }

        //・[WM_FDB商品情報_商品基本他]の存在チェック
        return count($this->selectWMFdbInfo($requestData, $makerInfo)) > 0;
    }

    /**
     * [M_FDB商品情報_商品基本他_承認前]リストの取得処理。
     *
     * ・以下の[M_FDB商品情報_承認履歴].[承認段階]=0を取得する。
     * 　1. 完了していない承認依頼
     * 　2. 却下済み承認依頼
     *
     * @param array $requestData 画面からのリクエストデータ
     * @param array $makerInfo   メーカー情報
     * @return array [M_FDB商品情報_商品基本他_承認前]
     * @throws AspitDatabaseException DBエラー発生時
     */
    public function selectUnapprovedFdbInfo(array $requestData, array $makerInfo): array
    {
        $aspitSession = $this->getAspitSession();

        //SQL構築
        $sql = <<<SQL
SELECT
 承認履歴.[処理日時] AS [作成日時]
,[M_FDB商品情報_商品基本他_承認前].[承認依頼ID]
,[M_FDB商品情報_商品基本他_承認前].[業者CD]
,[M_FDB商品情報_商品基本他_承認前].[メーカーコード]
,[M_FDB商品情報_商品基本他_承認前].[メーカープライベートコード]
,[M_FDB商品情報_商品基本他_承認前].[共通商品コード]
,[M_FDB商品情報_商品基本他_承認前].[メーカー正式商品名（カナ）]
,CASE WHEN EXISTS (
     SELECT *
     FROM [M_FDBITF情報_承認前] WITH(NOLOCK)
     WHERE [承認依頼ID] = [M_FDB商品情報_商品基本他_承認前].[承認依頼ID]
     AND [業者CD] = [M_FDB商品情報_商品基本他_承認前].[業者CD]
     AND [メーカーコード] = [M_FDB商品情報_商品基本他_承認前].[メーカーコード]
     AND [メーカープライベートコード] = [M_FDB商品情報_商品基本他_承認前].[メーカープライベートコード]
     AND [共通商品コード] = [M_FDB商品情報_商品基本他_承認前].[共通商品コード]
 ) THEN '有' ELSE '－' END AS ITF
,CASE WHEN EXISTS (
     SELECT *
     FROM [M_FDB内訳情報_承認前] WITH(NOLOCK)
     WHERE [承認依頼ID] = [M_FDB商品情報_商品基本他_承認前].[承認依頼ID]
     AND [業者CD] = [M_FDB商品情報_商品基本他_承認前].[業者CD]
     AND [メーカーコード] = [M_FDB商品情報_商品基本他_承認前].[メーカーコード]
     AND [メーカープライベートコード] = [M_FDB商品情報_商品基本他_承認前].[メーカープライベートコード]
     AND [共通商品コード] = [M_FDB商品情報_商品基本他_承認前].[共通商品コード]
 ) THEN '有' ELSE '－' END AS 内訳
,CASE WHEN EXISTS (
     SELECT *
     FROM [M_FDB画像情報_承認前] WITH(NOLOCK)
     WHERE [承認依頼ID] = [M_FDB商品情報_商品基本他_承認前].[承認依頼ID]
     AND [業者CD] = [M_FDB商品情報_商品基本他_承認前].[業者CD]
     AND [メーカーコード] = [M_FDB商品情報_商品基本他_承認前].[メーカーコード]
     AND [メーカープライベートコード] = [M_FDB商品情報_商品基本他_承認前].[メーカープライベートコード]
     AND [共通商品コード] = [M_FDB商品情報_商品基本他_承認前].[共通商品コード]
 ) THEN '有' ELSE '－' END AS 画像
 FROM [M_FDB商品情報_商品基本他_承認前] WITH(NOLOCK)
 LEFT JOIN (
     SELECT
      [M_FDB商品情報_承認依頼].[承認依頼ID]
     ,[M_FDB商品情報_承認依頼].[業者CD]
     ,[M_FDB商品情報_承認依頼].[メーカーコード]
     ,[M_FDB商品情報_承認依頼].[メーカープライベートコード]
     ,[M_FDB商品情報_承認依頼].[共通商品コード]
     ,[M_FDB商品情報_承認履歴].[処理日時]
     FROM [M_FDB商品情報_承認依頼] WITH(NOLOCK)
     INNER JOIN [M_FDB商品情報_承認履歴] WITH(NOLOCK)
     ON [M_FDB商品情報_承認履歴].[承認依頼ID] = [M_FDB商品情報_承認依頼].[承認依頼ID]
     WHERE [M_FDB商品情報_承認履歴].[承認段階] = 0
     AND EXISTS (
         SELECT *
         FROM [M_FDB商品情報_承認履歴] TMP WITH (NOLOCK)
         WHERE TMP.[承認依頼ID] = [M_FDB商品情報_承認履歴].[承認依頼ID]
         AND TMP.[承認ステータス] IN (0, 9)
         )
 ) AS 承認履歴
 ON 承認履歴.[承認依頼ID] = [M_FDB商品情報_商品基本他_承認前].[承認依頼ID]
 AND 承認履歴.[業者CD] = [M_FDB商品情報_商品基本他_承認前].[業者CD]
 AND 承認履歴.[メーカーコード] = [M_FDB商品情報_商品基本他_承認前].[メーカーコード]
 AND 承認履歴.[メーカープライベートコード] = [M_FDB商品情報_商品基本他_承認前].[メーカープライベートコード]
 AND 承認履歴.[共通商品コード] = [M_FDB商品情報_商品基本他_承認前].[共通商品コード]
 WHERE [M_FDB商品情報_商品基本他_承認前].[業者CD] = :gyoshaCode
 AND [M_FDB商品情報_商品基本他_承認前].[メーカーコード] = :makerCode
 AND [M_FDB商品情報_商品基本他_承認前].[メーカープライベートコード] = :makerPrivateCode
 AND [M_FDB商品情報_商品基本他_承認前].[共通商品コード] = :commonShohinCode
 AND [M_FDB商品情報_商品基本他_承認前].[ASPITﾒｰｶｰCD] = :aspitMakerCode
 AND NOT EXISTS (
     SELECT *
     FROM [M_FDB商品情報_商品基本他] AS MASTER WITH(NOLOCK)
     WHERE MASTER.[業者CD] = [M_FDB商品情報_商品基本他_承認前].[業者CD]
     AND MASTER.[メーカーコード] = [M_FDB商品情報_商品基本他_承認前].[メーカーコード]
     AND MASTER.[メーカープライベートコード] = [M_FDB商品情報_商品基本他_承認前].[メーカープライベートコード]
     AND MASTER.[共通商品コード] = [M_FDB商品情報_商品基本他_承認前].[共通商品コード]
 )
 AND NOT EXISTS (
     SELECT *
     FROM [M_FDB商品情報登録_承認前] AS SUB WITH(NOLOCK)
     WHERE SUB.[承認依頼ID] = [M_FDB商品情報_商品基本他_承認前].[承認依頼ID]
     AND SUB.[業者CD] = [M_FDB商品情報_商品基本他_承認前].[業者CD]
     AND SUB.[メーカーコード] = [M_FDB商品情報_商品基本他_承認前].[メーカーコード]
     AND SUB.[メーカープライベートコード] = [M_FDB商品情報_商品基本他_承認前].[メーカープライベートコード]
     AND SUB.[共通商品コード] = [M_FDB商品情報_商品基本他_承認前].[共通商品コード]
     AND SUB.[削除フラグ] = 1
 )
 ORDER BY 承認履歴.[処理日時] DESC
    ,[M_FDB商品情報_商品基本他_承認前].[メーカーコード]
    ,[M_FDB商品情報_商品基本他_承認前].[メーカープライベートコード]
    ,[M_FDB商品情報_商品基本他_承認前].[共通商品コード]
SQL;
        $parameterInfoList = new ParameterInfoList();
        if ($requestData['isUpdate']) {
            //-- 更新時 --

            //引継ぎ値で絞り込み
            $parameterInfoList->addIntValue('gyoshaCode', $requestData['kigyoCode'] > '0' ? $requestData['kigyoCode'] : $requestData['gyoshaCode']);
            $parameterInfoList->addStrValue('makerCode', $requestData['makerCode']);
            $parameterInfoList->addStrValue('makerPrivateCode', $requestData['makerPrivateCode']);
            $parameterInfoList->addStrValue('commonShohinCode', $requestData['commonShohinCode']);

            //マスタ存在チェックは不要
            $search = <<<PARTS
 AND NOT EXISTS (
     SELECT *
     FROM [M_FDB商品情報_商品基本他] AS MASTER WITH(NOLOCK)
     WHERE MASTER.[業者CD] = [M_FDB商品情報_商品基本他_承認前].[業者CD]
     AND MASTER.[メーカーコード] = [M_FDB商品情報_商品基本他_承認前].[メーカーコード]
     AND MASTER.[メーカープライベートコード] = [M_FDB商品情報_商品基本他_承認前].[メーカープライベートコード]
     AND MASTER.[共通商品コード] = [M_FDB商品情報_商品基本他_承認前].[共通商品コード]
 )
PARTS;
            $sql = str_replace($search, '', $sql);

        } else {
            //-- 新規登録時 --

            if ($requestData['isMaker']) {
                //メーカ―判定時は、メーカーコードで絞り込み
                $search = <<<PARTS
 AND [M_FDB商品情報_商品基本他_承認前].[メーカープライベートコード] = :makerPrivateCode
 AND [M_FDB商品情報_商品基本他_承認前].[共通商品コード] = :commonShohinCode
PARTS;
                $sql = str_replace($search, '', $sql);
                $parameterInfoList->addIntValue('gyoshaCode', '0');
                $parameterInfoList->addStrValue('makerCode', $makerInfo['ﾒｰｶｰCD']);
            } else {
                //キー項目で絞り込みなし
                $search = <<<PARTS
 AND [M_FDB商品情報_商品基本他_承認前].[メーカーコード] = :makerCode
 AND [M_FDB商品情報_商品基本他_承認前].[メーカープライベートコード] = :makerPrivateCode
 AND [M_FDB商品情報_商品基本他_承認前].[共通商品コード] = :commonShohinCode
PARTS;
                $sql = str_replace($search, '', $sql);
                $parameterInfoList->addIntValue('gyoshaCode', $aspitSession->workComCode());
            }

            if ($requestData['kigyoCode'] > '0') {
                //FDB商品情報_企業をチェック
                $tableName = $this->getReplacedTableName(self::FDB_TABLE_TYPE_KIGYO, 'M_FDB商品情報_商品基本他');
                $sql = str_replace('[M_FDB商品情報_商品基本他]', "[$tableName]", $sql);
                $sql = str_replace('MASTER.[業者CD]', 'MASTER.[企業CD]', $sql);
            }
        }

        //ASPITﾒｰｶｰCDの絞り込み
        if ($aspitSession->workUserType() !== UserType::MAKER) {
            $search = <<<PARTS
 AND [M_FDB商品情報_商品基本他_承認前].[ASPITﾒｰｶｰCD] = :aspitMakerCode
PARTS;
            $sql = str_replace($search, '', $sql);
        } else {
            $parameterInfoList->addIntValue('aspitMakerCode', $aspitSession->workComCode());
        }

        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindParameterInfoList($parameterInfoList);
        //複数項目取得用
        return $stmt->selectArrayData();
    }

    /**
     * [TMP_FDB商品情報_商品基本他]リストの取得処理。
     *
     * @param array $requestData 画面からのリクエストデータ
     * @param array $makerInfo   メーカー情報
     * @return array [TMP_FDB商品情報_商品基本他]
     * @throws AspitDatabaseException DBエラー発生時
     */
    public function selectTMPFdbInfo(array $requestData, array $makerInfo): array
    {
        $aspitSession = $this->getAspitSession();

        //SQL構築
        $sql = <<<SQL
SELECT
 [作成日時]
,[業者CD]
,[企業CD]
,[メーカーコード]
,[メーカープライベートコード]
,[共通商品コード]
,[メーカー正式商品名（カナ）]
,CASE WHEN EXISTS (
     SELECT *
     FROM [TMP_FDBITF情報] WITH(NOLOCK)
     WHERE [作成日時] =[TMP_FDB商品情報_商品基本他].[作成日時]
     AND [業者CD] = [TMP_FDB商品情報_商品基本他].[業者CD]
     AND [企業CD] = [TMP_FDB商品情報_商品基本他].[企業CD]
     AND [メーカーコード] = [TMP_FDB商品情報_商品基本他].[メーカーコード]
     AND [メーカープライベートコード] = [TMP_FDB商品情報_商品基本他].[メーカープライベートコード]
     AND [共通商品コード] = [TMP_FDB商品情報_商品基本他].[共通商品コード]
 ) THEN '有' ELSE '－' END AS ITF
,CASE WHEN EXISTS (
     SELECT *
     FROM [TMP_FDB内訳情報] WITH(NOLOCK)
     WHERE [作成日時] =[TMP_FDB商品情報_商品基本他].[作成日時]
     AND [業者CD] = [TMP_FDB商品情報_商品基本他].[業者CD]
     AND [企業CD] = [TMP_FDB商品情報_商品基本他].[企業CD]
     AND [メーカーコード] = [TMP_FDB商品情報_商品基本他].[メーカーコード]
     AND [メーカープライベートコード] = [TMP_FDB商品情報_商品基本他].[メーカープライベートコード]
     AND [共通商品コード] = [TMP_FDB商品情報_商品基本他].[共通商品コード]
 ) THEN '有' ELSE '－' END AS 内訳
,CASE WHEN EXISTS (
     SELECT *
     FROM [TMP_FDB画像情報] WITH(NOLOCK)
     WHERE [作成日時] =[TMP_FDB商品情報_商品基本他].[作成日時]
     AND [業者CD] = [TMP_FDB商品情報_商品基本他].[業者CD]
     AND [企業CD] = [TMP_FDB商品情報_商品基本他].[企業CD]
     AND [メーカーコード] = [TMP_FDB商品情報_商品基本他].[メーカーコード]
     AND [メーカープライベートコード] = [TMP_FDB商品情報_商品基本他].[メーカープライベートコード]
     AND [共通商品コード] = [TMP_FDB商品情報_商品基本他].[共通商品コード]
 ) THEN '有' ELSE '－' END AS 画像
 FROM [TMP_FDB商品情報_商品基本他] WITH(NOLOCK)
 WHERE [更新ﾓｰﾄﾞﾌﾗｸﾞ] IN (0, 1)
 AND [業者CD] = :gyoshaCode
 AND [企業CD] = :kigyoCode
 AND [メーカーコード] = :makerCode
 AND [メーカープライベートコード] = :makerPrivateCode
 AND [共通商品コード] = :commonShohinCode
 AND [ASPITﾒｰｶｰCD] = :aspitMakerCode
 ORDER BY [作成日時] DESC
    ,[メーカーコード]
    ,[メーカープライベートコード]
    ,[共通商品コード]
SQL;
        $parameterInfoList = new ParameterInfoList();
        //・TMPテーブルの業者CD・企業CDは、作業ユーザ企業CDが設定されている（メーカーはどちらも0）
        switch ($aspitSession->workUserType()) {
            case UserType::HONBU:
            case UserType::TENPO:
                $parameterInfoList->addIntValue('gyoshaCode', '0');
                $parameterInfoList->addIntValue('kigyoCode', $aspitSession->workComCode());
                break;
            case UserType::SHIIRE:
                $parameterInfoList->addIntValue('gyoshaCode', $aspitSession->workComCode());
                $parameterInfoList->addIntValue('kigyoCode', '0');
                break;
            default:
                $parameterInfoList->addIntValue('gyoshaCode', '0');
                $parameterInfoList->addIntValue('kigyoCode', '0');
                break;
        }

        if ($requestData['isUpdate']) {
            //-- 更新時 --

            //引継ぎ値で絞り込み
            $parameterInfoList->addStrValue('makerCode', $requestData['makerCode']);
            $parameterInfoList->addStrValue('makerPrivateCode', $requestData['makerPrivateCode']);
            $parameterInfoList->addStrValue('commonShohinCode', $requestData['commonShohinCode']);
        } else {
            //-- 新規登録時 --

            if ($requestData['isMaker']) {
                //メーカ―判定時は、メーカーコードで絞り込み
                $search = <<<PARTS
 AND [メーカープライベートコード] = :makerPrivateCode
 AND [共通商品コード] = :commonShohinCode
PARTS;
                $sql = str_replace($search, '', $sql);
                $parameterInfoList->addStrValue('makerCode', $makerInfo['ﾒｰｶｰCD']);
            } else {
                //キー項目で絞り込みなし
                $search = <<<PARTS
 AND [メーカーコード] = :makerCode
 AND [メーカープライベートコード] = :makerPrivateCode
 AND [共通商品コード] = :commonShohinCode
PARTS;
                $sql = str_replace($search, '', $sql);
            }
        }

        //ASPITﾒｰｶｰCDの絞り込み
        if ($aspitSession->workUserType() !== UserType::MAKER) {
            $search = <<<PARTS
 AND [ASPITﾒｰｶｰCD] = :aspitMakerCode
PARTS;
            $sql = str_replace($search, '', $sql);
        } else {
            $parameterInfoList->addIntValue('aspitMakerCode', $aspitSession->workComCode());
        }

        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindParameterInfoList($parameterInfoList);
        //複数項目取得用
        return $stmt->selectArrayData();
    }

    /**
     * [WM_FDB商品情報_商品基本他]リストの取得処理。
     *
     * @param array $requestData 画面からのリクエストデータ
     * @param array $makerInfo   メーカー情報
     * @return array [TMP_FDB商品情報_商品基本他]
     * @throws AspitDatabaseException DBエラー発生時
     */
    public function selectWMFdbInfo(array $requestData, array $makerInfo): array
    {
        $aspitSession = $this->getAspitSession();

        //SQL構築
        $sql = <<<SQL
SELECT
 [作成日時]
,[AspitID]
,[業者CD]
,[メーカーコード]
,[メーカープライベートコード]
,[共通商品コード]
,[メーカー正式商品名（カナ）]
,CASE WHEN EXISTS (
     SELECT *
     FROM [WM_FDBITF情報] WITH(NOLOCK)
     WHERE [作成日時] =[WM_FDB商品情報_商品基本他].[作成日時]
     AND [AspitID] = [WM_FDB商品情報_商品基本他].[AspitID]
     AND [業者CD] = [WM_FDB商品情報_商品基本他].[業者CD]
     AND [メーカーコード] = [WM_FDB商品情報_商品基本他].[メーカーコード]
     AND [メーカープライベートコード] = [WM_FDB商品情報_商品基本他].[メーカープライベートコード]
     AND [共通商品コード] = [WM_FDB商品情報_商品基本他].[共通商品コード]
 ) THEN '有' ELSE '－' END AS ITF
,CASE WHEN EXISTS (
     SELECT *
     FROM [WM_FDB内訳情報] WITH(NOLOCK)
     WHERE [作成日時] =[WM_FDB商品情報_商品基本他].[作成日時]
     AND [AspitID] = [WM_FDB商品情報_商品基本他].[AspitID]
     AND [業者CD] = [WM_FDB商品情報_商品基本他].[業者CD]
     AND [メーカーコード] = [WM_FDB商品情報_商品基本他].[メーカーコード]
     AND [メーカープライベートコード] = [WM_FDB商品情報_商品基本他].[メーカープライベートコード]
     AND [共通商品コード] = [WM_FDB商品情報_商品基本他].[共通商品コード]
 ) THEN '有' ELSE '－' END AS 内訳
,CASE WHEN EXISTS (
     SELECT *
     FROM [WM_FDB画像情報] WITH(NOLOCK)
     WHERE [作成日時] =[WM_FDB商品情報_商品基本他].[作成日時]
     AND [AspitID] = [WM_FDB商品情報_商品基本他].[AspitID]
     AND [業者CD] = [WM_FDB商品情報_商品基本他].[業者CD]
     AND [メーカーコード] = [WM_FDB商品情報_商品基本他].[メーカーコード]
     AND [メーカープライベートコード] = [WM_FDB商品情報_商品基本他].[メーカープライベートコード]
     AND [共通商品コード] = [WM_FDB商品情報_商品基本他].[共通商品コード]
 ) THEN '有' ELSE '－' END AS 画像
 FROM [WM_FDB商品情報_商品基本他] WITH(NOLOCK)
 WHERE [更新ﾓｰﾄﾞﾌﾗｸﾞ] IN (0, 1)
 AND [業者CD] = :gyoshaCode
 AND [メーカーコード] = :makerCode
 AND [メーカープライベートコード] = :makerPrivateCode
 AND [共通商品コード] = :commonShohinCode
 AND [ﾕｰｻﾞID] = :userId
 AND DATEADD(
      minute
     ,ISNULL((SELECT [保存期間] FROM [M_ﾃｰﾌﾞﾙ管理] WITH(NOLOCK) WHERE [ﾃｰﾌﾞﾙ名] = 'WM_FDB商品情報_商品基本他'), 60)
     ,[作成日時]
     ) > GETDATE()
 AND NOT EXISTS (
     SELECT *
     FROM [M_FDB商品情報_商品基本他] AS MASTER WITH(NOLOCK)
     WHERE MASTER.[業者CD] = [WM_FDB商品情報_商品基本他].[業者CD]
     AND MASTER.[メーカーコード] = [WM_FDB商品情報_商品基本他].[メーカーコード]
     AND MASTER.[メーカープライベートコード] = [WM_FDB商品情報_商品基本他].[メーカープライベートコード]
     AND MASTER.[共通商品コード] = [WM_FDB商品情報_商品基本他].[共通商品コード]
 )
 ORDER BY [作成日時] DESC
    ,[メーカーコード]
    ,[メーカープライベートコード]
    ,[共通商品コード]
SQL;
        $parameterInfoList = new ParameterInfoList();
        $parameterInfoList->addStrValue('userId', $makerInfo['関連ﾕｰｻﾞID'] ?: $aspitSession->logonUserId());

        if ($requestData['isUpdate']) {
            //-- 更新時 --

            //引継ぎ値で絞り込み
            $parameterInfoList->addIntValue('gyoshaCode', $requestData['kigyoCode'] > '0' ? $requestData['kigyoCode'] : $requestData['gyoshaCode']);
            $parameterInfoList->addStrValue('makerCode', $requestData['makerCode']);
            $parameterInfoList->addStrValue('makerPrivateCode', $requestData['makerPrivateCode']);
            $parameterInfoList->addStrValue('commonShohinCode', $requestData['commonShohinCode']);

            //マスタ存在チェックは不要
            $search = <<<PARTS
 AND NOT EXISTS (
     SELECT *
     FROM [M_FDB商品情報_商品基本他] AS MASTER WITH(NOLOCK)
     WHERE MASTER.[業者CD] = [WM_FDB商品情報_商品基本他].[業者CD]
     AND MASTER.[メーカーコード] = [WM_FDB商品情報_商品基本他].[メーカーコード]
     AND MASTER.[メーカープライベートコード] = [WM_FDB商品情報_商品基本他].[メーカープライベートコード]
     AND MASTER.[共通商品コード] = [WM_FDB商品情報_商品基本他].[共通商品コード]
 )
PARTS;
            $sql = str_replace($search, '', $sql);

        } else {
            //-- 新規登録時 --

            if ($requestData['isMaker']) {
                //メーカー判定時は、[M_ﾒｰｶｰ].[ﾒｰｶｰCD]で絞り込み
                $search = <<<PARTS
 AND [メーカープライベートコード] = :makerPrivateCode
 AND [共通商品コード] = :commonShohinCode
PARTS;
                $sql = str_replace($search, '', $sql);
                $parameterInfoList->addIntValue('gyoshaCode', '0');
                $parameterInfoList->addStrValue('makerCode', $makerInfo['ﾒｰｶｰCD']);
            } else {
                //企業・仕入先は、作業ユーザ企業CDで絞り込み（企業ログイン時は業者CDに企業CDが入る）
                $search = <<<PARTS
 AND [メーカーコード] = :makerCode
 AND [メーカープライベートコード] = :makerPrivateCode
 AND [共通商品コード] = :commonShohinCode
PARTS;
                $sql = str_replace($search, '', $sql);
                $parameterInfoList->addIntValue('gyoshaCode', $aspitSession->workComCode());
            }

            if ($requestData['kigyoCode'] > '0') {
                //FDB商品情報_企業をチェック
                $tableName = $this->getReplacedTableName(self::FDB_TABLE_TYPE_KIGYO, 'M_FDB商品情報_商品基本他');
                $sql = str_replace('[M_FDB商品情報_商品基本他]', "[$tableName]", $sql);
                $sql = str_replace('MASTER.[業者CD]', 'MASTER.[企業CD]', $sql);
            }
        }

        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindParameterInfoList($parameterInfoList);
        //複数項目取得用
        return $stmt->selectArrayData();
    }

    //endregion

    //region load_data_publish等での利用を想定したメソッド

    /**
     * 公開設定リストの取得処理。
     *
     * @param array $requestData   画面からのリクエストデータ
     * @param array $kigyoCriteria M_企業の抽出条件
     * @param array $makerInfo     メーカー情報
     * @return array 公開設定リスト
     * @throws AspitDatabaseException DBエラー発生時
     */
    public function selectFdbPublishList(array $requestData, array $kigyoCriteria, array $makerInfo): array
    {
        //・参照元：WM or 承認前 or M
        $fdbTableType = $this->getFdbTableType($requestData);
        if ($fdbTableType === self::FDB_TABLE_TYPE_KIGYO) {
            $fdbTableType = self::FDB_TABLE_TYPE_MAIN;
        }
        $criteria = $this->getFdbDataCriteria($fdbTableType, $requestData);

        //・公開設定リストを取得
        return [
            ['title' => '企業選択', 'list' => $this->selectFdbPublishList_kigyo($fdbTableType, $criteria, $kigyoCriteria)],
            ['title' => '業者選択', 'list' => $this->selectFdbPublishList_gyosha($fdbTableType, $criteria, $makerInfo)]
        ];
    }

    /**
     * 公開設定リスト（企業）の取得処理。
     *
     * @param string $tableType     参照元テーブル区分
     * @param array  $criteria      抽出条件
     * @param array  $kigyoCriteria M_企業の抽出条件
     * @return array 公開設定リスト（企業）
     * @throws AspitDatabaseException DBエラー発生時
     */
    private function selectFdbPublishList_kigyo(string $tableType, array $criteria, array $kigyoCriteria): array
    {
        $aspitSession = $this->getAspitSession();
        $isMakerLogin = $aspitSession->workUserType() === UserType::MAKER;

        //SQL構築
        $sql = <<<SQL
SELECT
 [企業CD] AS code
,[企業略称] AS name
,0 AS isShiire
,0 AS disabled
,CASE WHEN EXISTS(
  SELECT *
  FROM [M_FDB公開商品設定] AS 公開設定 WITH(NOLOCK)
  WHERE [企業CD] = [企業リスト].[企業CD]
  AND [業者CD] = 0
  AND [メーカーコード] = :makerCode
  AND [メーカープライベートコード] = :makerPrivateCode
  AND [共通商品コード] = :commonShohinCode
 ) THEN 1 ELSE 0 END AS checked
 FROM (
  SELECT
   0 AS 企業CD
  ,'全企業' AS 企業略称
   UNION
  SELECT
   [企業CD]
  ,[企業略称]
   FROM [M_企業] WITH(NOLOCK)
   WHERE EXISTS (
    SELECT *
    FROM (SELECT 0 AS 企業CD) AS 店舗サブクエリ
    WHERE [店舗サブクエリ].[企業CD] = [M_企業].[企業CD]
   )
 ) AS 企業リスト
 ORDER BY [企業CD]
SQL;
        //・FROMを置換
        $replace = $this->getReplacedTableName($tableType, 'M_FDB公開商品設定');
        $sql = str_replace('[M_FDB公開商品設定]', $replace, $sql);

        //・参照元テーブルによって絞り込みを変更
        $search = <<<PARTS
  AND [業者CD] = 0
  AND [メーカーコード] = :makerCode
  AND [メーカープライベートコード] = :makerPrivateCode
  AND [共通商品コード] = :commonShohinCode
PARTS;
        switch ($tableType) {
            case self::FDB_TABLE_TYPE_WORK:
                $replace = <<<PARTS
  AND [作成日時] = :createDateTime
  AND [AspitId] = :aspitId
PARTS;
                $sql = str_replace($search, $replace, $sql);
                break;
            case self::FDB_TABLE_TYPE_SHONIN:
                $replace = <<<PARTS
  AND [承認依頼ID] = :approvedRequestId
PARTS;
                $sql = str_replace($search, $replace, $sql);
                break;
            default:
                break;
        }

        //・仕入先ログインの場合、[M_企業]を取得する
        //・メーカーログインの場合、'全企業'のみ
        if (!$isMakerLogin) {
            $sql = str_replace('SELECT 0 AS 企業CD', $this->getSelectedTenpoSubQuery_shiiresaki($kigyoCriteria['kigyoTenpo'], $kigyoCriteria['tenpoKubun'], $kigyoCriteria['baseDate'], 'prefix', []), $sql);
        } else {
            $search = <<<PARTS
   UNION
  SELECT
   [企業CD]
  ,[企業略称]
   FROM [M_企業] WITH(NOLOCK)
   WHERE EXISTS (
    SELECT *
    FROM (SELECT 0 AS 企業CD) AS 店舗サブクエリ
    WHERE [店舗サブクエリ].[企業CD] = [M_企業].[企業CD]
   )
PARTS;
            $sql = str_replace($search, '', $sql);
        }
        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        switch ($tableType) {
            case self::FDB_TABLE_TYPE_WORK:
                $stmt->bindStrValue('createDateTime', $criteria['createDateTime']);
                $stmt->bindStrValue('aspitId', $criteria['aspitId']);
                break;
            case self::FDB_TABLE_TYPE_SHONIN:
                $stmt->bindIntValue('approvedRequestId', $criteria['approvedRequestId']);
                break;
            default:
                $stmt->bindStrValue('makerCode', $criteria['makerCode']);
                $stmt->bindStrValue('makerPrivateCode', $criteria['makerPrivateCode']);
                $stmt->bindStrValue('commonShohinCode', $criteria['commonShohinCode']);
                break;
        }
        if (!$isMakerLogin) {
            $this->bindSelectedTenpoValue_shiiresaki($stmt, $kigyoCriteria['kigyoTenpo'], $kigyoCriteria['baseDate'], 'prefix', $aspitSession->workComCode(), $aspitSession->workBrcCode());
        }
        //複数項目取得
        return $stmt->selectArrayData();
    }

    /**
     * 公開設定リスト（業者）の取得処理。
     *
     * @param string $tableType 参照元テーブル区分
     * @param array  $criteria  検索条件
     * @param array  $makerInfo メーカー情報
     * @return array 公開設定リスト（業者）
     * @throws AspitDatabaseException DBエラー発生時
     */
    private function selectFdbPublishList_gyosha(string $tableType, array $criteria, array $makerInfo): array
    {
        $aspitSession = $this->getAspitSession();
        $isMakerLogin = $aspitSession->workUserType() === UserType::MAKER;

        //SQL構築
        $sql = <<<SQL
SELECT
 [仕入先CD] AS code
,[仕入先名称] AS name
,1 AS isShiire
,CASE WHEN [仕入先CD] = :workComCode_1 THEN 1 ELSE 0 END AS disabled
,CASE WHEN [仕入先CD] = :workComCode_2 OR EXISTS(
  SELECT *
  FROM [M_FDBﾒｰｶｰ登録商品_IN] AS 公開設定 WITH(NOLOCK)
  WHERE [指定業者CD] = 仕入先リスト.[仕入先CD]
  AND [ASPITﾒｰｶｰCD] = :aspitMakerCode
  AND [メーカーコード] = :makerCode
  AND [メーカープライベートコード] = :makerPrivateCode
  AND [共通商品コード] = :commonShohinCode
 ) THEN 1 ELSE 0 END AS checked
 FROM (
  SELECT
   0 AS 仕入先CD
  ,'全業者' AS 仕入先名称
   UNION
  SELECT
   [仕入先CD]
  ,[仕入先名称]
   FROM [M_仕入先] WITH(NOLOCK)
   WHERE [FDB使用区分] = 1
 ) AS 仕入先リスト
 ORDER BY [仕入先CD]
SQL;
        //・FROMを置換
        $replace = $this->getReplacedTableName($tableType, 'M_FDBﾒｰｶｰ登録商品_IN');
        $sql = str_replace('[M_FDBﾒｰｶｰ登録商品_IN]', $replace, $sql);

        //・仕入先ログインの場合、自身の仕入先は非活性かつチェック
        if ($isMakerLogin) {
            $sql = str_replace('CASE WHEN [仕入先CD] = :workComCode_1 THEN 1 ELSE 0 END', '0', $sql);
            $sql = str_replace('[仕入先CD] = :workComCode_2 OR', '', $sql);
        }

        //・参照元テーブルによって絞り込み
        $search = <<<PARTS
  AND [ASPITﾒｰｶｰCD] = :aspitMakerCode
  AND [メーカーコード] = :makerCode
  AND [メーカープライベートコード] = :makerPrivateCode
  AND [共通商品コード] = :commonShohinCode
PARTS;
        switch ($tableType) {
            case self::FDB_TABLE_TYPE_WORK:
                $replace = <<<PARTS
  AND [作成日時] = :createDateTime
  AND [AspitId] = :aspitId
PARTS;
                $sql = str_replace($search, $replace, $sql);
                break;
            case self::FDB_TABLE_TYPE_SHONIN:
                $replace = <<<PARTS
  AND [承認依頼ID] = :approvedRequestId
PARTS;
                $sql = str_replace($search, $replace, $sql);
                break;
            default:
                if ($makerInfo['関連ﾕｰｻﾞID'] > '') {
                    //関連ﾕｰｻﾞIDが指定されている時、[M_ユーザ]で絞り込み
                    $search = <<<PARTS
  AND [ASPITﾒｰｶｰCD] = :aspitMakerCode
PARTS;
                    $replace = <<<PARTS
  AND EXISTS(
   SELECT * FROM [M_ユーザ] WITH(NOLOCK)
   WHERE [企業CD] = 公開設定.[ASPITﾒｰｶｰCD]
   AND [ﾕｰｻﾞID] = :userId
   AND [利用者区分] = :workUserType
  )
PARTS;
                    $sql = str_replace($search, $replace, $sql);
                }
                break;
        }

        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        if (!$isMakerLogin) {
            $stmt->bindIntValue('workComCode_1', $aspitSession->workComCode());
            $stmt->bindIntValue('workComCode_2', $aspitSession->workComCode());
        }
        switch ($tableType) {
            case self::FDB_TABLE_TYPE_WORK:
                $stmt->bindStrValue('createDateTime', $criteria['createDateTime']);
                $stmt->bindStrValue('aspitId', $criteria['aspitId']);
                break;
            case self::FDB_TABLE_TYPE_SHONIN:
                $stmt->bindIntValue('approvedRequestId', $criteria['approvedRequestId']);
                break;
            default:
                if ($makerInfo['関連ﾕｰｻﾞID'] > '') {
                    $stmt->bindStrValue('userId', $makerInfo['関連ﾕｰｻﾞID']);
                    $stmt->bindIntValue('workUserType', UserType::MAKER);
                } else {
                    $stmt->bindStrValue('aspitMakerCode', $isMakerLogin ? $aspitSession->workComCode() : '0');
                }
                $stmt->bindStrValue('makerCode', $criteria['makerCode']);
                $stmt->bindStrValue('makerPrivateCode', $criteria['makerPrivateCode']);
                $stmt->bindStrValue('commonShohinCode', $criteria['commonShohinCode']);
                break;
        }
        //複数項目取得
        return $stmt->selectArrayData();
    }

    /**
     * 仕入先ログイン用の公開設定リストの取得処理。
     *
     * @param array $requestData   画面からのリクエストデータ
     * @param array $kigyoCriteria M_企業の抽出条件
     * @return array 公開設定リスト
     * @throws AspitDatabaseException DBエラー発生時
     */
    public function selectFdbPublishListForShiiresaki(array $requestData, array $kigyoCriteria): array
    {
        $criteria = [
            'gyoshaCode'       => $requestData['gyoshaCode'],
            'makerCode'        => $requestData['makerCode'],
            'makerPrivateCode' => $requestData['makerPrivateCode'],
            'commonShohinCode' => $requestData['commonShohinCode'],
        ];

        //・公開設定リストを取得
        return [
            ['title' => '企業選択', 'list' => $this->selectFdbPublishListForShiiresaki_kigyo($criteria, $kigyoCriteria)],
        ];
    }

    /**
     * 仕入先ログイン用の公開設定リスト（企業）の取得処理。
     *
     * @param array $criteria      抽出条件
     * @param array $kigyoCriteria M_企業の抽出条件
     * @return array 公開設定リスト（企業）
     * @throws AspitDatabaseException DBエラー発生時
     */
    private function selectFdbPublishListForShiiresaki_kigyo(array $criteria, array $kigyoCriteria): array
    {
        $aspitSession = $this->getAspitSession();

        //SQL構築
        $sql = <<<SQL
SELECT
 [企業CD] AS code
,[企業略称] AS name
,0 AS isShiire
,0 AS disabled
,CASE WHEN EXISTS(
    SELECT *
    FROM [M_FDB公開商品設定] AS 公開設定 WITH(NOLOCK)
    WHERE [企業CD] = [企業リスト].[企業CD]
    AND [業者CD] = :gyoshaCode
    AND [メーカーコード] = :makerCode
    AND [メーカープライベートコード] = :makerPrivateCode
    AND [共通商品コード] = :commonShohinCode
 ) THEN 1 ELSE 0 END AS checked
 FROM (
    SELECT
     0 AS 企業CD
    ,'全企業' AS 企業略称
    UNION
    SELECT
     [企業CD]
    ,[企業略称]
     FROM [M_企業] WITH(NOLOCK)
     WHERE EXISTS (
         SELECT *
         FROM (SELECT 0 AS 企業CD) AS 店舗サブクエリ
         WHERE [店舗サブクエリ].[企業CD] = [M_企業].[企業CD]
     )
     AND EXISTS (
         SELECT *
         FROM [M_企業修正] WITH(NOLOCK)
         WHERE [M_企業修正].[企業CD] = [M_企業].[企業CD]
         AND [M_企業修正].[食の安心情報ｻｰﾋﾞｽ使用区分] = 1
     )
 ) AS 企業リスト
 ORDER BY [企業CD]
SQL;
        $sql = str_replace('SELECT 0 AS 企業CD', $this->getSelectedTenpoSubQuery_shiiresaki($kigyoCriteria['kigyoTenpo'], $kigyoCriteria['tenpoKubun'], $kigyoCriteria['baseDate'], 'prefix', []), $sql);

        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $this->bindSelectedTenpoValue_shiiresaki($stmt, $kigyoCriteria['kigyoTenpo'], $kigyoCriteria['baseDate'], 'prefix', $aspitSession->workComCode(), $aspitSession->workBrcCode());
        $stmt->bindStrValue('gyoshaCode', $criteria['gyoshaCode']);
        $stmt->bindStrValue('makerCode', $criteria['makerCode']);
        $stmt->bindStrValue('makerPrivateCode', $criteria['makerPrivateCode']);
        $stmt->bindStrValue('commonShohinCode', $criteria['commonShohinCode']);
        //複数項目取得
        return $stmt->selectArrayData();
    }

    //endregion

    //region ワークテーブル操作での利用を想定したメソッド

    /**
     * 同セッション内のワークに登録済み主キー取得処理。
     *
     * @param string $createDateTime 作成日時
     * @return array [業者CD, メーカーコード, プライベートコード, 共通商品コード]
     * @throws AspitDatabaseException DBエラー発生時
     */
    public function selectWMPrimaryKey(string $createDateTime): array
    {
        //SQL構築
        $sql = <<<SQL
SELECT
 [業者CD] AS [gyoshaCode]
,[メーカーコード] AS [makerCode]
,[メーカープライベートコード] AS [makerPrivateCode]
,[共通商品コード] AS [commonShohinCode]
FROM [WM_FDB商品情報_商品基本他] WITH(NOLOCK)
 WHERE [作成日時] = :createDateTime
 AND [AspitID] = :aspitId
SQL;
        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindStrValue('createDateTime', $createDateTime);
        $stmt->bindStrValue('aspitId', $this->getAspitID());
        //１行の全項目取得用
        try {
            return $stmt->selectFirstRow();
        } catch (AspitNoRecordException $e) {
            //あり得ない
            throw new AspitDatabaseUnexpectedException();
        }
    }

    /**
     * FDB情報ワークのレコード一括登録処理。
     *
     * @param array  $requestData    画面からのリクエストデータ
     * @param array  $makerInfo      メーカー情報
     * @param string $createDateTime 作成日時
     * @throws AspitDatabaseException DBエラー発生時
     */
    public function insertWorkRecords(array $requestData, array $makerInfo, string $createDateTime)
    {
        $aspitSession = $this->getAspitSession();

        //・参照元
        $fromTableType = $this->getFdbTableType($requestData);
        $fromCriteria = $this->getFdbDataCriteria($fromTableType, $requestData);
        //・登録先
        $toTableType = self::FDB_TABLE_TYPE_WORK;
        $toCriteria = [
            'createDateTime' => $createDateTime,
            'aspitId'        => $this->getAspitID(),
            'gyoshaCode'     => $requestData['isUpdate'] ? ($requestData['kigyoCode'] > '0' ? $requestData['kigyoCode'] : $requestData['gyoshaCode']) : ($requestData['isMaker'] ? '0' : $aspitSession->workComCode()),
            'userId'         => $makerInfo['関連ﾕｰｻﾞID'] ?: $aspitSession->logonUserId(),
        ];
        //・FDB情報を登録
        $count = $this->updateFdbInfoAsCopy($fromTableType, $fromCriteria, $toTableType, $toCriteria);

        if ($count === 0) {
            //・FDB情報を初期値で登録（直前の登録処理で参照元が存在しない場合の対応）
            $insertValues = $toCriteria + [
                    'moduleKubun' => $requestData['moduleKubun']
                ];
            $this->insertWorkFdbInfoAsDefaultValue($insertValues, $makerInfo);
        } else if (!$requestData['isUpdate']) {
            //・FDB情報を初期値で更新（複写登録時の対応）
            $this->updateWorkFdbInfoAsDefaultValue($toCriteria['createDateTime']);
        }

        //・FDB商品情報登録を登録
        $this->insertShohinInfoEntry($fromTableType, $fromCriteria, $toTableType, $toCriteria);
        if ($requestData['isUpdate']) {
            //・更新の場合、WM_FDB画像情報が存在しなければ初期値で登録（G01）
            $this->insertWorkFdbImageInfoAsDefaultValue($toCriteria, $makerInfo, true, $requestData);
        }

        //・WM_FDB一時保存情報の登録
        if ($fromTableType === self::FDB_TABLE_TYPE_TEMP) {
            $this->insertWMFdbTemporaryInfo($fromCriteria, $createDateTime);
        }

        //・公開設定ワークを登録
        //※※PB商品登録用モジュールを使用する場合は、最終承認時に承認した仕入先と企業を登録するのでワーク登録不要。
        if ($requestData['isMaker'] && $requestData['moduleKubun'] !== '2') {
            if ($fromTableType === self::FDB_TABLE_TYPE_KIGYO) {
                $fromTableType = self::FDB_TABLE_TYPE_MAIN;
            }
            //・抽出用仕入先CD、ASPITメーカーCD
            $shiiresakiCode = $aspitSession->workUserType() === UserType::MAKER ? '0' : $aspitSession->workComCode();
            $aspitMakerCode = $aspitSession->workUserType() === UserType::MAKER ? $aspitSession->workComCode() : '0';
            $fromCriteria['shiiresakiCode'] = $shiiresakiCode;
            $fromCriteria['aspitMakerCode'] = $aspitMakerCode;
            $toCriteria['shiiresakiCode'] = $shiiresakiCode;
            $toCriteria['aspitMakerCode'] = $aspitMakerCode;
            //・公開情報の登録
            $this->updateFdbPublishSettingAsCopy($fromTableType, $fromCriteria, $toTableType, $toCriteria);
            $this->updateFdbMakerEntryInAsCopy($fromTableType, $fromCriteria, $toTableType, $toCriteria);
        }
    }

    /**
     * 初期値でFDB情報ワーク登録処理。
     *
     * @param array $insertValues 登録値
     * @param array $makerInfo    メーカー情報
     * @throws AspitDatabaseException DBエラー発生時
     */
    private function insertWorkFdbInfoAsDefaultValue(array $insertValues, array $makerInfo)
    {
        $nowDate = date_create_immutable($insertValues['createDateTime'])->format(DateTimeUtility::DATE);
        $gyoshaCode = $makerInfo['ﾒｰｶｰﾛｸﾞｵﾝﾌﾗｸﾞ'] === '1' ? '0' : $this->getAspitSession()->workComCode();

        //SQL構築
        $sql = <<<SQL
INSERT INTO [WM_FDB商品情報_商品基本他] (
 [作成日時]
,[AspitID]
,[メーカーコード区分]
,[業者CD]
,[メーカーコード]
,[メーカープライベートコード]
,[共通商品コード]
,[メーカー名（正式メーカー名）]
,[メーカー名（正式メーカーカナ名）]
,[商品名－短縮メーカー名]
,[商品カナ名－短縮メーカー名]
,[同一JAN存在数]
,[単品（個装）入数]
,[PB/NB分類コード]
,[基本情報の更新日]
,[ﾕｰｻﾞID]
,[更新日付]
) VALUES (
 :createDateTime
,:aspitId
,:makerCodeKubun
,:gyoshaCode
,:makerCode
,''
,''
,:makerName
,:makerKanaName
,:shohinName
,:shohinKanaName
,1
,1
,:moduleKubun
,:updateDate
,:userId
,:updateDateTime
)
SQL;
        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindStrValue('createDateTime', $insertValues['createDateTime']);
        $stmt->bindStrValue('aspitId', $this->getAspitID());
        $stmt->bindStrValue('makerCodeKubun', $makerInfo['ﾒｰｶｰｺｰﾄﾞ区分']);
        $stmt->bindIntValue('gyoshaCode', $gyoshaCode);
        $stmt->bindStrValue('makerCode', $makerInfo['ﾒｰｶｰCD']);
        $stmt->bindStrValue('makerName', $makerInfo['ﾒｰｶｰ名称']);
        $stmt->bindStrValue('makerKanaName', $makerInfo['ﾒｰｶｰｶﾅ名称']);
        $stmt->bindStrValue('shohinName', $makerInfo['ﾒｰｶｰ略称']);
        $stmt->bindStrValue('shohinKanaName', $makerInfo['ﾒｰｶｰ略称ｶﾅ名称']);
        $stmt->bindStrValue('moduleKubun', $insertValues['moduleKubun']);
        $stmt->bindStrValue('updateDate', $nowDate);
        $stmt->bindStrValue('userId', $insertValues['userId']);
        $stmt->bindStrValue('updateDateTime', $insertValues['createDateTime']);
        //INSERT実行
        $stmt->executeSql();

        //SQL構築
        $sql = <<<SQL
INSERT INTO [WM_FDB商品情報_品質一般] (
 [作成日時]
,[AspitID]
,[業者CD]
,[メーカーコード]
,[メーカープライベートコード]
,[共通商品コード]
,[ﾕｰｻﾞID]
,[更新日付]
) VALUES (
 :createDateTime
,:aspitId
,:gyoshaCode
,:makerCode
,''
,''
,:userId
,:updateDateTime
)
SQL;
        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindStrValue('createDateTime', $insertValues['createDateTime']);
        $stmt->bindStrValue('aspitId', $this->getAspitID());
        $stmt->bindIntValue('gyoshaCode', $gyoshaCode);
        $stmt->bindStrValue('makerCode', $makerInfo['ﾒｰｶｰCD']);
        $stmt->bindStrValue('userId', $insertValues['userId']);
        $stmt->bindStrValue('updateDateTime', $insertValues['createDateTime']);
        //INSERT実行
        $stmt->executeSql();

        //SQL構築
        $sql = <<<SQL
INSERT INTO [WM_FDB商品情報_品質詳細] (
 [作成日時]
,[AspitID]
,[業者CD]
,[メーカーコード]
,[メーカープライベートコード]
,[共通商品コード]
,[品質系・栄養情報の更新日]
,[ﾕｰｻﾞID]
,[更新日付]
) VALUES (
 :createDateTime
,:aspitId
,:gyoshaCode
,:makerCode
,''
,''
,:updateDate
,:userId
,:updateDateTime
)
SQL;
        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindStrValue('createDateTime', $insertValues['createDateTime']);
        $stmt->bindStrValue('aspitId', $this->getAspitID());
        $stmt->bindIntValue('gyoshaCode', $gyoshaCode);
        $stmt->bindStrValue('makerCode', $makerInfo['ﾒｰｶｰCD']);
        $stmt->bindStrValue('updateDate', $nowDate);
        $stmt->bindStrValue('userId', $insertValues['userId']);
        $stmt->bindStrValue('updateDateTime', $insertValues['createDateTime']);
        //INSERT実行
        $stmt->executeSql();

        //SQL構築
        $sql = <<<SQL
INSERT INTO [WM_FDB商品情報_価格他] (
 [作成日時]
,[AspitID]
,[業者CD]
,[メーカーコード]
,[メーカープライベートコード]
,[共通商品コード]
,[納価・条件情報の更新日]
,[ﾕｰｻﾞID]
,[更新日付]
) VALUES (
 :createDateTime
,:aspitId
,:gyoshaCode
,:makerCode
,''
,''
,:updateDate
,:userId
,:updateDateTime
)
SQL;
        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindStrValue('createDateTime', $insertValues['createDateTime']);
        $stmt->bindStrValue('aspitId', $this->getAspitID());
        $stmt->bindIntValue('gyoshaCode', $gyoshaCode);
        $stmt->bindStrValue('makerCode', $makerInfo['ﾒｰｶｰCD']);
        $stmt->bindStrValue('updateDate', $nowDate);
        $stmt->bindStrValue('userId', $insertValues['userId']);
        $stmt->bindStrValue('updateDateTime', $insertValues['createDateTime']);
        //INSERT実行
        $stmt->executeSql();

        //SQL構築
        $sql = <<<SQL
INSERT INTO [WM_FDB商品情報_表示2] (
 [作成日時]
,[AspitID]
,[業者CD]
,[メーカーコード]
,[メーカープライベートコード]
,[共通商品コード]
,[ﾕｰｻﾞID]
,[更新日付]
) VALUES (
 :createDateTime
,:aspitId
,:gyoshaCode
,:makerCode
,''
,''
,:userId
,:updateDateTime
)
SQL;
        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindStrValue('createDateTime', $insertValues['createDateTime']);
        $stmt->bindStrValue('aspitId', $this->getAspitID());
        $stmt->bindIntValue('gyoshaCode', $gyoshaCode);
        $stmt->bindStrValue('makerCode', $makerInfo['ﾒｰｶｰCD']);
        $stmt->bindStrValue('userId', $insertValues['userId']);
        $stmt->bindStrValue('updateDateTime', $insertValues['createDateTime']);
        //INSERT実行
        $stmt->executeSql();

        //SQL構築
        $sql = <<<SQL
INSERT INTO [WM_FDBASPIT使用期間] (
 [作成日時]
,[AspitID]
,[業者CD]
,[メーカーコード]
,[メーカープライベートコード]
,[共通商品コード]
,[ASPIT使用開始日]
,[ASPIT使用終了日]
,[ﾕｰｻﾞID]
,[更新日付]
) VALUES (
 :createDateTime
,:aspitId
,:gyoshaCode
,:makerCode
,''
,''
,CONVERT(VARCHAR, GETDATE(), 111)
,'9999/99/99'
,:userId
,:updateDateTime
)
SQL;
        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindStrValue('createDateTime', $insertValues['createDateTime']);
        $stmt->bindStrValue('aspitId', $this->getAspitID());
        $stmt->bindIntValue('gyoshaCode', $gyoshaCode);
        $stmt->bindStrValue('makerCode', $makerInfo['ﾒｰｶｰCD']);
        $stmt->bindStrValue('userId', $insertValues['userId']);
        $stmt->bindStrValue('updateDateTime', $insertValues['createDateTime']);
        //INSERT実行
        $stmt->executeSql();

        $this->insertWorkFdbImageInfoAsDefaultValue($insertValues, $makerInfo, false);
    }

    /**
     * 初期値でWM_FDB画像情報登録処理。
     *
     * @param array $requestData    画面からのリクエストデータ
     * @param array $insertValues 登録値
     * @param array $makerInfo    メーカー情報
     * @param bool $isUpdate    更新の場合:true
     *
     * @throws AspitDatabaseException DBエラー発生時
     */
    private function insertWorkFdbImageInfoAsDefaultValue(array $insertValues, array $makerInfo, bool $isUpdate, array $requestData = []) {
        $gyoshaCode = $makerInfo['ﾒｰｶｰﾛｸﾞｵﾝﾌﾗｸﾞ'] === '1' ? '0' : $this->getAspitSession()->workComCode();
        $isImageWorkTable = false;

        if ($isUpdate) {
            //SQL構築
            $sql = <<<SQL
SELECT *
 FROM [WM_FDB画像情報]
 WHERE [作成日時] = :createDateTime
 AND [AspitID] = :aspitId
 AND [業者CD] = :gyoshaCode
 AND [画像区分] = 'G01'
SQL;
            //プリペアドステートメント
            $stmt = $this->prepare($sql);
            $stmt->bindStrValue('createDateTime', $insertValues['createDateTime']);
            $stmt->bindStrValue('aspitId', $this->getAspitID());
            $stmt->bindIntValue('gyoshaCode', $gyoshaCode);
            $isImageWorkTable = $stmt->selectExistData();
        }

        if (!$isImageWorkTable) {
            //SQL構築
            $sql = <<<SQL
INSERT INTO [WM_FDB画像情報] (
 [作成日時]
,[AspitID]
,[業者CD]
,[メーカーコード区分]
,[メーカーコード]
,[メーカープライベートコード]
,[共通商品コード]
,[画像区分]
,[ﾕｰｻﾞID]
,[更新日付]
) VALUES (
 :createDateTime
,:aspitId
,:gyoshaCode
,:makerCodeKubun
,:makerCode
,:makerPrivateCode
,:commonShohinCode
,'G01'
,:userId
,:updateDateTime
)
SQL;
            //プリペアドステートメント
            $stmt = $this->prepare($sql);
            $stmt->bindStrValue('createDateTime', $insertValues['createDateTime']);
            $stmt->bindStrValue('aspitId', $this->getAspitID());
            $stmt->bindIntValue('gyoshaCode', $gyoshaCode);
            $stmt->bindStrValue('makerCodeKubun', $makerInfo['ﾒｰｶｰｺｰﾄﾞ区分']);
            $stmt->bindStrValue('makerCode', $isUpdate ? $requestData['makerCode'] : '');
            $stmt->bindStrValue('makerPrivateCode', $isUpdate ? $requestData['makerPrivateCode'] : '');
            $stmt->bindStrValue('commonShohinCode', $isUpdate ? $requestData['commonShohinCode'] : '');
            $stmt->bindStrValue('userId', $insertValues['userId']);
            $stmt->bindStrValue('updateDateTime', $insertValues['createDateTime']);
            //INSERT実行
            $stmt->executeSql();
        }
    }


    /**
     * 初期値でのFDB情報ワーク更新処理。
     *
     * @param string $createDateTime 作成日時
     * @throws AspitDatabaseException DBエラー発生時
     */
    private function updateWorkFdbInfoAsDefaultValue(string $createDateTime)
    {
        //・WM_FDB商品情報_商品基本他
        //SQL構築
        $sql = <<<SQL
UPDATE [WM_FDB商品情報_商品基本他] SET
 [最新変更日付] = NULL
,[新規登録日付] = NULL
,[確認ﾕｰｻﾞID] = NULL
,[最新確認日付] = NULL
 WHERE [作成日時] = :createDateTime
 AND [AspitID] = :aspitId
SQL;
        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindStrValue('createDateTime', $createDateTime);
        $stmt->bindStrValue('aspitId', $this->getAspitID());
        //INSERT実行
        $stmt->executeSql();

        //・WM_FDBITF情報
        //SQL構築
        $sql = <<<SQL
UPDATE [WM_FDBITF情報] SET
 [最新変更日付] = NULL
,[新規登録日付] = NULL
 WHERE [作成日時] = :createDateTime
 AND [AspitID] = :aspitId
SQL;
        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindStrValue('createDateTime', $createDateTime);
        $stmt->bindStrValue('aspitId', $this->getAspitID());
        //UPDATE実行
        $stmt->executeSql();
    }

    /**
     * FDB情報ワークのレコード更新処理。
     *
     * @param array  $requestData    画面からのリクエストデータ
     * @param array  $makerInfo      メーカー情報
     * @param string $updateDateTime 更新日時
     * @throws AspitDatabaseException DBエラー発生時
     */
    public function updateWorkRecord(array $requestData, array $makerInfo, string $updateDateTime)
    {
        //・ITF情報、内訳情報、画像情報のいずれかの更新
        $this->mergeWorkRecord($requestData['masterKeyCode'], $requestData, $makerInfo, $updateDateTime);

        //・主キーを一括更新
        $this->updateWorkRecordsToMatchPrimaryKeys($requestData);

        //・入力値から算出される項目の更新
        $this->updateWorkRecordsByInputValue($requestData);
    }

    /**
     * FDB情報ワークのレコード一括更新処理。
     *
     * @param array  $requestData    画面からのリクエストデータ
     * @param array  $makerInfo      メーカー情報
     * @param string $updateDateTime 更新日時
     * @throws AspitDatabaseException DBエラー発生時
     */
    public function updateWorkRecords(array $requestData, array $makerInfo, string $updateDateTime)
    {
        //・商品情報を更新
        $this->mergeWorkRecord(MasterKeyCode::SHOHIN, $requestData, $makerInfo, $updateDateTime);
        //・ITF情報を更新
        $this->mergeWorkRecord(MasterKeyCode::ITF, $requestData, $makerInfo, $updateDateTime);
        //・内訳情報を更新
        $this->mergeWorkRecord(MasterKeyCode::UCHIWAKE, $requestData, $makerInfo, $updateDateTime);
        //・画像情報を更新
        $this->mergeWorkRecord(MasterKeyCode::IMAGE, $requestData, $makerInfo, $updateDateTime);

        //・主キーを一括更新
        $this->updateWorkRecordsToMatchPrimaryKeys($requestData);

        //・入力値から算出される項目の更新
        $this->updateWorkRecordsByInputValue($requestData);

        //・[WM_FDB商品情報登録]のマージ
        $this->mergeWMShohinInfoEntry($requestData, $updateDateTime);
    }

    /**
     * FDB情報ワークの主キーを一致させるための更新処理。
     *
     * ・ワーク更新処理後にのみ実施する想定なので、'fdbInput_0_0_x'（商品情報の入力値）の固定参照。
     *
     * @param array $requestData 画面からのリクエストデータ
     * @throws AspitDatabaseException DBエラー発生時
     */
    private function updateWorkRecordsToMatchPrimaryKeys(array $requestData)
    {
        $createDateTime = $requestData['createDateTime'];
        $makerCode = $requestData['fdbInput_0_0_2'];
        $makerPrivateCode = $requestData['fdbInput_0_0_3'];
        $commonShohinCode = $requestData['fdbInput_0_0_4'];

        //・WM_FDB商品情報
        $fdbColumnList = $this->selectFdbColumnListAsTableName(MasterKeyCode::SHOHIN, []);
        $shohinTableNameList = array_unique(array_map(function ($item) {
            return $item['登録ﾃｰﾌﾞﾙ名'];
        }, $fdbColumnList));

        $tableNameList = array_merge($shohinTableNameList, [
            'M_FDBITF情報',
            'M_FDB内訳情報',
            'M_FDB画像情報',
            'M_FDBASPIT添付ファイル',
            'M_FDB公開商品設定',
            'M_FDBﾒｰｶｰ登録商品_IN',
        ]);
        foreach ($tableNameList as $baseTableName) {
            $tableName = $this->getReplacedTableName(self::FDB_TABLE_TYPE_WORK, $baseTableName);
            $sql = 'UPDATE' . " [$tableName] " . 'SET';
            $sql .= ' [メーカーコード] = :makerCode';
            $sql .= ',[メーカープライベートコード] = :makerPrivateCode';
            $sql .= ',[共通商品コード] = :commonShohinCode';
            $sql .= ' WHERE [作成日時] = :createDateTime';
            $sql .= ' AND [AspitID] = :aspitId';
            //プリペアドステートメント
            $stmt = $this->prepare($sql);
            $stmt->bindStrValue('makerCode', $makerCode);
            $stmt->bindStrValue('makerPrivateCode', $makerPrivateCode);
            $stmt->bindStrValue('commonShohinCode', $commonShohinCode);
            $stmt->bindStrValue('createDateTime', $createDateTime);
            $stmt->bindStrValue('aspitId', $this->getAspitID());
            //UPDATE実行
            $stmt->executeSql();
        }
    }

    /**
     * FDB情報ワークの入力値から算出される項目の更新処理。
     *
     * - [WM_FDB商品情報_商品基本他]: 同一JAN存在数, 単品（個装）入数, 内訳商品数
     * - [WM_FDB商品情報_価格他]: メーカー希望小売価格区分, 調理方法有無区分
     * - [WM_FDB商品情報_アレルゲン他]: 推奨以下のアレルギー物質確認実施（1:全て、2:1~全て未満、9:なし）
     * - [WM_FDBASPIT使用期間]: ASPIT使用開始日, ASPIT使用終了日
     * - [WM_FDBITF情報]: ＩＴＦコード識別区分, パック（中装）容積, ケース（外装）容積, 梱（バンド掛・半裁品）容積, パレット容積
     *
     * @param array $requestData 画面からのリクエストデータ
     * @throws AspitDatabaseException DBエラー発生時
     */
    private function updateWorkRecordsByInputValue(array $requestData)
    {
        $createDateTime = $requestData['createDateTime'];

        if (!$this->notEmpty($requestData['masterKeyCode']) || $requestData['masterKeyCode'] === MasterKeyCode::SHOHIN) {
            //・WM_FDB商品情報_商品基本他
            //SQL構築
            $sql = <<<SQL
UPDATE [WM_FDB商品情報_商品基本他] SET
 [同一JAN存在数] = 1
,[単品（個装）入数] = CASE WHEN [単品（個装）・集合包装識別区分] IN (1,4) THEN 1 ELSE [単品（個装）入数] END
,[内訳商品数] = (
    SELECT COUNT(*)
    FROM [WM_FDB内訳情報]
    WHERE [WM_FDB内訳情報].[作成日時] = [WM_FDB商品情報_商品基本他].[作成日時]
    AND [WM_FDB内訳情報].[AspitID] = [WM_FDB商品情報_商品基本他].[AspitID]
 )
 WHERE [作成日時] = :createDateTime
 AND [AspitID] = :aspitId
SQL;
            //プリペアドステートメント
            $stmt = $this->prepare($sql);
            $stmt->bindStrValue('createDateTime', $createDateTime);
            $stmt->bindStrValue('aspitId', $this->getAspitID());
            //UPDATE実行
            $stmt->executeSql();

            //・WM_FDB商品情報_価格他
            //SQL構築
            $sql = <<<SQL
UPDATE [WM_FDB商品情報_価格他] SET
 [メーカー希望小売価格区分] = CASE
    WHEN [メーカー希望小売価格] IS NULL THEN ''
    WHEN [メーカー希望小売価格] = 0 THEN '00'
    ELSE '01' END
,[調理方法有無区分] = CASE
    WHEN [揚げる] = 1 THEN 1
    WHEN [電子レンジ] = 1 THEN 1
    WHEN [フライパン] = 1 THEN 1
    WHEN [コンベクションオーブン] = 1 THEN 1
    WHEN [湯煎] = 1 THEN 1
    WHEN [蒸す] = 1 THEN 1
    WHEN [煮る] = 1 THEN 1
    WHEN [オーブントースター] = 1 THEN 1
    WHEN [自然解凍] = 1 THEN 1
    WHEN [流水解凍] = 1 THEN 1
    WHEN [冷蔵庫解凍] = 1 THEN 1
    WHEN [希釈] = 1 THEN 1
    ELSE 0 END
 WHERE [作成日時] = :createDateTime
 AND [AspitID] = :aspitId
SQL;
            //プリペアドステートメント
            $stmt = $this->prepare($sql);
            $stmt->bindStrValue('createDateTime', $createDateTime);
            $stmt->bindStrValue('aspitId', $this->getAspitID());
            //UPDATE実行
            $stmt->executeSql();

            //・WM_FDB商品情報_アレルゲン他
            //SQL構築
            $sql = <<<SQL
SELECT
 [アレルギー物質：あわび]
,[アレルギー物質：いか]
,[アレルギー物質：いくら]
,[アレルギー物質：オレンジ]
,[アレルギー物質：キウイフルーツ]
,[アレルギー物質：牛肉]
,[アレルギー物質：さけ]
,[アレルギー物質：さば]
,[アレルギー物質：大豆]
,[アレルギー物質：鶏肉]
,[アレルギー物質：豚肉]
,[アレルギー物質：もも]
,[アレルギー物質：やまいも]
,[アレルギー物質：りんご]
,[アレルギー物質：ゼラチン]
,[アレルギー物質：バナナ]
,[アレルギー物質：魚介類]
,[アレルギー物質：カシューナッツ]
,[アレルギー物質：ごま]
,[アレルギー物質：マカダミアナッツ]
 FROM [WM_FDB商品情報_ｱﾚﾙｹﾞﾝ他] WITH(NOLOCK)
 WHERE [作成日時] = :createDateTime
 AND [AspitID] = :aspitId
SQL;
            //プリペアドステートメント
            $stmt = $this->prepare($sql);
            $stmt->bindStrValue('createDateTime', $createDateTime);
            $stmt->bindStrValue('aspitId', $this->getAspitID());
            try {
                //１行の全項目取得
                $data = $stmt->selectFirstRow();
                $sum = count($data);
                $off = count(array_filter($data, function ($item) {
                    return $item !== '1';
                }));
                if ($sum === $off) {
                    $kubun = '9'; //全て未入力
                } else if ($off > 0) {
                    $kubun = '2'; //1つ以上未入力
                } else {
                    $kubun = '1'; //全て
                }

                //SQL構築
                $sql = <<<SQL
UPDATE [WM_FDB商品情報_ｱﾚﾙｹﾞﾝ他] SET
 [推奨以下のアレルギー物質確認実施] = :kubun
 WHERE [作成日時] = :createDateTime
 AND [AspitID] = :aspitId
SQL;
                //プリペアドステートメント
                $stmt = $this->prepare($sql);
                $stmt->bindStrValue('kubun', $kubun);
                $stmt->bindStrValue('createDateTime', $createDateTime);
                $stmt->bindStrValue('aspitId', $this->getAspitID());
                //UPDATE実行
                $stmt->executeSql();
            } catch (AspitNoRecordException $e) {
                //追加処理無し
            }

            //SQL構築
            $sql = <<<SQL
UPDATE [WM_FDBASPIT使用期間] SET
 [ASPIT使用開始日] = CASE WHEN ISNULL([ASPIT使用開始日], '') = '' THEN '0000/00/00' ELSE [ASPIT使用開始日] END
,[ASPIT使用終了日] = CASE WHEN ISNULL([ASPIT使用終了日], '') = '' THEN '9999/99/99' ELSE [ASPIT使用終了日] END
 WHERE [作成日時] = :createDateTime
 AND [AspitID] = :aspitId
SQL;
            //プリペアドステートメント
            $stmt = $this->prepare($sql);
            $stmt->bindStrValue('createDateTime', $createDateTime);
            $stmt->bindStrValue('aspitId', $this->getAspitID());
            //UPDATE実行
            $stmt->executeSql();
        }

        if (!$this->notEmpty($requestData['masterKeyCode']) || $requestData['masterKeyCode'] === MasterKeyCode::ITF) {
            //・WM_FDBITF情報
            //SQL構築
            $sql = <<<SQL
UPDATE [WM_FDBITF情報] SET
 [ＩＴＦコード識別区分] = CASE [ITFコード] WHEN '00000000000000'   THEN 0
                                      WHEN '0000000000000000' THEN 0
                                      ELSE CASE WHEN LEN([ITFコード]) = 14 THEN 1 ELSE 2 END END
,[パック（中装）容積] = CASE
    WHEN ISNULL([パック（中装）容積], 0) > 0
         THEN [パック（中装）容積]
    WHEN [パック（中装）サイズ（縦）] IS NULL AND [パック（中装）サイズ（横）] IS NULL AND [パック（中装）サイズ（高さ）] IS NULL
         THEN NULL
    WHEN LEN(ISNULL([パック（中装）サイズ（縦）], 0) * ISNULL([パック（中装）サイズ（横）], 0) * ISNULL([パック（中装）サイズ（高さ）], 0)) <= 7
         THEN ISNULL([パック（中装）サイズ（縦）], 0) * ISNULL([パック（中装）サイズ（横）], 0) * ISNULL([パック（中装）サイズ（高さ）], 0)
    ELSE 0 END
,[ケース（外装）容積] = CASE
    WHEN ISNULL([ケース（外装）容積], 0) > 0
         THEN [ケース（外装）容積]
    WHEN [ケース（外装）サイズ（縦）] IS NULL AND [ケース（外装）サイズ（横）] IS NULL AND [ケース（外装）サイズ（高さ）] IS NULL
         THEN NULL
    WHEN LEN(ISNULL([ケース（外装）サイズ（縦）], 0) * ISNULL([ケース（外装）サイズ（横）], 0) * ISNULL([ケース（外装）サイズ（高さ）], 0)) <= 7
         THEN ISNULL([ケース（外装）サイズ（縦）], 0) * ISNULL([ケース（外装）サイズ（横）], 0) * ISNULL([ケース（外装）サイズ（高さ）], 0)
    ELSE 0 END
,[梱（バンド掛・半裁品）容積] = CASE
    WHEN ISNULL([梱（バンド掛・半裁品）容積], 0) > 0
         THEN [梱（バンド掛・半裁品）容積]
    WHEN [梱（バンド掛・半裁品）サイズ（縦）] IS NULL AND [梱（バンド掛・半裁品）サイズ（横）] IS NULL AND [梱（バンド掛・半裁品）サイズ（高さ）] IS NULL
         THEN NULL
    WHEN LEN(ISNULL([梱（バンド掛・半裁品）サイズ（縦）], 0) * ISNULL([梱（バンド掛・半裁品）サイズ（横）], 0) * ISNULL([梱（バンド掛・半裁品）サイズ（高さ）], 0)) <= 7
         THEN ISNULL([梱（バンド掛・半裁品）サイズ（縦）], 0) * ISNULL([梱（バンド掛・半裁品）サイズ（横）], 0) * ISNULL([梱（バンド掛・半裁品）サイズ（高さ）], 0)
    ELSE 0 END
,[パレット容積] = CASE
    WHEN ISNULL([パレット容積], 0) > 0
         THEN [パレット容積]
    WHEN [パレットサイズ（縦）] IS NULL AND [パレットサイズ（横）] IS NULL AND [パレットサイズ（高さ）] IS NULL
         THEN NULL
    WHEN LEN(ISNULL([パレットサイズ（縦）], 0) * ISNULL([パレットサイズ（横）], 0) * ISNULL([パレットサイズ（高さ）], 0)) <= 7
         THEN ISNULL([パレットサイズ（縦）], 0) * ISNULL([パレットサイズ（横）], 0) * ISNULL([パレットサイズ（高さ）], 0)
    ELSE 0 END
 WHERE [作成日時] = :createDateTime
 AND [AspitID] = :aspitId
SQL;
            //プリペアドステートメント
            $stmt = $this->prepare($sql);
            $stmt->bindStrValue('createDateTime', $createDateTime);
            $stmt->bindStrValue('aspitId', $this->getAspitID());
            //UPDATE実行
            $stmt->executeSql();
        }
    }

    /**
     * FDB情報ワークのレコードマージ処理。
     *
     * @param string $masterKeyCode  ﾏｽﾀ識別CD（0:商品情報、1:ITF、2:内訳、3:画像）
     * @param array  $requestData    画面からのリクエストデータ
     * @param array  $makerInfo      メーカー情報
     * @param string $updateDateTime 更新日時
     * @throws AspitDatabaseException DBエラー発生時
     */
    private function mergeWorkRecord(string $masterKeyCode, array $requestData, array $makerInfo, string $updateDateTime)
    {
        $aspitSession = $this->getAspitSession();
        $criteria = [
            'createDateTime' => $requestData['createDateTime'],
            'aspitId'        => $this->getAspitID(),
            'gyoshaCode'     => $requestData['isUpdate'] ? ($requestData['kigyoCode'] > '0' ? $requestData['kigyoCode'] : $requestData['gyoshaCode']) : ($requestData['isMaker'] ? '0' : $aspitSession->workComCode()),
            'userId'         => $makerInfo['関連ﾕｰｻﾞID'] ?: $aspitSession->logonUserId(),
            'isPreDelete'    => !$this->notEmpty($requestData['masterKeyCode']), //次へ押下時は事前削除
        ];

        if ($masterKeyCode === MasterKeyCode::IMAGE) {
            //・画像登録更新日を取得
            $categoryNum = $this->selectImageUpdateDate();
            $imageUpdateDateList = $this->selectImageWorkTableUpdateDate($requestData);
            if ($imageUpdateDateList) {
                foreach ($imageUpdateDateList as $item) {
                    if ($item['画像区分'] && $item['登録更新日'] <> '') {
                        $requestData['fdbInput_3_' . $item['画像区分'] . '_' . $categoryNum] = $item['登録更新日'];
                    }
                }
            }
        }

        //・入力値を抽出
        $inputValues = [];
        $imageKubunList = [];
        //項目連番 => 入力値 の形式に持ち替え
        foreach ($requestData as $key => $item) {
            if (strpos($key, 'fdbInput_') === 0) {
                $keys = explode('_', $key);
                if ($keys[1] === $masterKeyCode) {
                    if ($masterKeyCode === MasterKeyCode::IMAGE) {
                        //画像情報は、G01,G02,...=> [項目連番 => 入力値] の形式に持ち替え
                        $inputValues[$keys[2]][$keys[3]] = $item;
                    } else {
                        $inputValues[$keys[3]] = $item;
                    }
                }
            } elseif (strpos($key, 'hidExistImage_') === 0) {
                //画像区分の更新対象を取得
                $keys = explode('_', $key);
                if ($item === '1') {
                    $imageKubunList[] = $keys[2];
                }
            }
        }

        //・入力値が無い場合、スキップ
        if (!$this->notEmpty($inputValues)) {
            return;
        }

        //・メーカーコードなどの主キーを決め打ち（indexは項目連番に相当）
        switch ($masterKeyCode) {
            case MasterKeyCode::SHOHIN:
                $criteria += [
                    'makerCode'        => $inputValues[2],
                    'makerPrivateCode' => $inputValues[3],
                    'commonShohinCode' => $inputValues[4],
                ];
                break;
            case MasterKeyCode::ITF:
                $criteria += [
                    'itfCode'          => $inputValues[1],
                    'makerCode'        => $inputValues[3],
                    'makerPrivateCode' => $inputValues[4],
                    'commonShohinCode' => $inputValues[5],
                    'deleteItfCode'    => $requestData['hidDeleteItfCode'],
                ];

                //・ITFコードが未入力の場合、ワーク登録をスキップする
                if (!$this->notEmpty($inputValues[1])) {
                    return;
                }

                break;
            case MasterKeyCode::UCHIWAKE:
                $criteria += [
                    'makerCode'          => $inputValues[2],
                    'makerPrivateCode'   => $inputValues[3],
                    'commonShohinCode'   => $inputValues[4],
                    'uchiwakeCode'       => $inputValues[5],
                    'deleteUchiwakeCode' => $requestData['hidDeleteUchiwakeCode'],
                ];

                //・内訳商品のメーカープライベートコードが未入力の場合、ワーク登録をスキップする
                if (!$this->notEmpty($inputValues[5])) {
                    return;
                }

                break;
            case MasterKeyCode::IMAGE:
                $criteria += [
                    'makerCode'        => $inputValues[0][2],
                    'makerPrivateCode' => $inputValues[0][3],
                    'commonShohinCode' => $inputValues[0][4],
                ];
                if ($this->notEmpty($requestData['imageKubun'])) {
                    //・添付ファイル用のテーブルをマージ
                    $this->mergeWorkFdbFile($requestData['imageKubun'], $criteria, $updateDateTime);

                    //画像情報の登録ボタンを押下したカテゴリのみ対象
                    $imageKubunList = [$requestData['imageKubun']];
                }
                $criteria['imageKubunList'] = $imageKubunList;
                break;
            default:
                return;
        }

        //・FDB情報ワークのマージ処理
        $this->mergeWorkFdbData($masterKeyCode, $inputValues, $criteria, $updateDateTime);
    }

    /**
     * FDB情報ワークのレコードマージ処理。
     *
     * @param string $masterKeyCode  ﾏｽﾀ識別CD（0:商品情報、1:ITF、2:内訳、3:画像）
     * @param array  $inputValues    入力値
     * @param array  $criteria       抽出条件
     * @param string $updateDateTime 更新日時
     * @throws AspitDatabaseException DBエラー発生時
     */
    private function mergeWorkFdbData(string $masterKeyCode, array $inputValues, array $criteria, string $updateDateTime)
    {
        //・[M_FDBﾏｽﾀ項目名管理]を取得（主キー以外）
        switch ($masterKeyCode) {
            case MasterKeyCode::ITF:
                $exclude = [1, 3, 4, 5];
                break;
            case MasterKeyCode::UCHIWAKE:
            case MasterKeyCode::IMAGE:
                $exclude = [2, 3, 4, 5];
                break;
            default:
                //商品
                $exclude = [2, 3, 4];
                break;
        }
        $fdbColumnList = $this->selectFdbColumnListAsTableName($masterKeyCode, $exclude, true);
        $tableNameList = array_unique(array_map(function ($item) {
            return $item['登録ﾃｰﾌﾞﾙ名'];
        }, $fdbColumnList));

        foreach ($tableNameList as $tableName) {
            $columnList = array_filter($fdbColumnList, function (array $item) use ($tableName) {
                return $item['登録ﾃｰﾌﾞﾙ名'] === $tableName;
            });

            //・画像情報はカテゴリ分回す。それ以外は1回。
            $max = 1;
            if ($masterKeyCode === MasterKeyCode::IMAGE) {
                $max = count($criteria['imageKubunList']);
            }
            for ($index = 0; $index < $max; $index++) {

                //・画像情報はさらに持ち替え
                if ($masterKeyCode === MasterKeyCode::IMAGE) {
                    $imageKubun = $criteria['imageKubunList'][$index];
                    //-- 抽出条件 -> 画像区分を追加
                    $criteria['imageKubun'] = $imageKubun;
                    //-- 入力値 -> 固定項目 + 画像区分に紐づく入力値
                    $tempValues = $inputValues[0];
                    if (array_key_exists($imageKubun, $inputValues)) {
                        $tempValues += $inputValues[$imageKubun];
                    }
                } else {
                    $tempValues = $inputValues;
                }

                //-- ワークテーブル事前削除
                switch ($masterKeyCode) {
                    case MasterKeyCode::ITF:
                    case MasterKeyCode::UCHIWAKE:
                        //表示中のITFコードを書き換えた場合、入力値でDel-Insする
                        //表示中の内訳商品のメーカープライベートコードを書き換えた場合、入力値でDel-Insする
                        if ($criteria['isPreDelete']) {
                            $this->deleteWorkFdbDataPerTable($tableName, $criteria);
                        }
                        break;
                    default:
                        break;
                }

                //-- ワークテーブルマージ
                $parameterInfoList = new ParameterInfoList();
                $updateList = [];
                $insertList = [];
                $valuesList = [];

                //USING-ON句用
                $usingList = [
                    ':use_createDateTime AS [作成日時]',
                    ':use_aspitId AS [AspitID]',
                ];
                // ↑↓ 項目が一致する事
                $onList = [
                    '[SUB].[作成日時] = [WM].[作成日時]',
                    '[SUB].[AspitID] = [WM].[AspitID]',
                ];
                $parameterInfoList->addStrValue('use_createDateTime', $criteria['createDateTime']);
                $parameterInfoList->addStrValue('use_aspitId', $criteria['aspitId']);

                //UPDATE句用（主キー、追加項目）
                $updateList = array_merge($updateList, [
                    '[メーカーコード] = :upd_makerCode',
                    '[メーカープライベートコード] = :upd_makerPrivateCode',
                    '[共通商品コード] = :upd_commonShohinCode',
                    '[ﾕｰｻﾞID] = :upd_userId',
                    '[更新日付] = :upd_updateDateTime',
                ]);
                $parameterInfoList->addStrValue('upd_makerCode', $criteria['makerCode']);
                $parameterInfoList->addStrValue('upd_makerPrivateCode', $criteria['makerPrivateCode']);
                $parameterInfoList->addStrValue('upd_commonShohinCode', $criteria['commonShohinCode']);
                $parameterInfoList->addStrValue('upd_userId', $criteria['userId']);
                $parameterInfoList->addStrValue('upd_updateDateTime', $updateDateTime);

                //SELECT句用（主キー、追加項目）
                $insertList = array_merge($insertList, [
                    '[作成日時]',
                    '[AspitId]',
                    '[業者CD]',
                    '[メーカーコード]',
                    '[メーカープライベートコード]',
                    '[共通商品コード]',
                    '[ﾕｰｻﾞID]',
                    '[更新日付]',
                ]);
                // ↑↓ 項目が一致する事
                //VALUES句用
                $valuesList = array_merge($valuesList, [
                    ':val_createDateTime',
                    ':val_aspitId',
                    ':val_gyoshaCode',
                    ':val_makerCode',
                    ':val_makerPrivateCode',
                    ':val_commonShohinCode',
                    ':val_userId',
                    ':val_updateDateTime',
                ]);
                $parameterInfoList->addStrValue('val_createDateTime', $criteria['createDateTime']);
                $parameterInfoList->addStrValue('val_aspitId', $criteria['aspitId']);
                $parameterInfoList->addIntValue('val_gyoshaCode', $criteria['gyoshaCode']);
                $parameterInfoList->addStrValue('val_makerCode', $criteria['makerCode']);
                $parameterInfoList->addStrValue('val_makerPrivateCode', $criteria['makerPrivateCode']);
                $parameterInfoList->addStrValue('val_commonShohinCode', $criteria['commonShohinCode']);
                $parameterInfoList->addStrValue('val_userId', $criteria['userId']);
                $parameterInfoList->addStrValue('val_updateDateTime', $updateDateTime);

                //・項目名を羅列
                foreach ($columnList as $item) {
                    $key = str_pad((string)$item['項目連番'], 4, '0', STR_PAD_LEFT);
                    $value = $tempValues[$item['項目連番']];
                    //未入力は null で登録、null で 更新
                    if (!$this->notEmpty($value)) {
                        $updateList[] = "[{$item['項目名']}] = null";
                    } else {
                        $updateList[] = "[{$item['項目名']}] = :upd_$key";
                        $insertList[] = "[{$item['項目名']}]";
                        $valuesList[] = ":val_$key";
                        if ($item['型区分'] === '0') {
                            //数値
                            $parameterInfoList->addDecValue("upd_$key", $value);
                            $parameterInfoList->addDecValue("val_$key", $value);
                        } else {
                            //文字列
                            $parameterInfoList->addStrValue("upd_$key", $value);
                            $parameterInfoList->addStrValue("val_$key", $value);
                        }
                    }
                }

                //・ﾏｽﾀ識別CD毎の追加項目
                switch ($masterKeyCode) {
                    case MasterKeyCode::ITF:
                        $usingList = array_merge($usingList, [':use_itfCode AS [ITFコード]']);
                        $onList = array_merge($onList, ['[SUB].[ITFコード] = [WM].[ITFコード]']);
                        $insertList = array_merge($insertList, ['ITFコード']);
                        $valuesList = array_merge($valuesList, [':val_itfCode']);
                        $parameterInfoList->addStrValue('use_itfCode', $criteria['itfCode']);
                        $parameterInfoList->addStrValue('val_itfCode', $criteria['itfCode']);
                        break;
                    case MasterKeyCode::UCHIWAKE:
                        $usingList = array_merge($usingList, [':use_uchiwakeCode AS [内訳商品のメーカープライベートコード]']);
                        $onList = array_merge($onList, ['[SUB].[内訳商品のメーカープライベートコード] = [WM].[内訳商品のメーカープライベートコード]']);
                        $insertList = array_merge($insertList, ['内訳商品のメーカープライベートコード']);
                        $valuesList = array_merge($valuesList, [':val_uchiwakeCode']);
                        $parameterInfoList->addStrValue('use_uchiwakeCode', $criteria['uchiwakeCode']);
                        $parameterInfoList->addStrValue('val_uchiwakeCode', $criteria['uchiwakeCode']);
                        break;
                    case MasterKeyCode::IMAGE:
                        $usingList = array_merge($usingList, [':use_imageKubun AS [画像区分]']);
                        $onList = array_merge($onList, ['[SUB].[画像区分] = [WM].[画像区分]']);
                        $insertList = array_merge($insertList, ['[画像区分]']);
                        $valuesList = array_merge($valuesList, [':val_imageKubun']);
                        $parameterInfoList->addStrValue('use_imageKubun', $criteria['imageKubun']);
                        $parameterInfoList->addStrValue('val_imageKubun', $criteria['imageKubun']);
                        break;
                    default:
                        break;
                }

                //SQL構築
                $toTableName = $this->getReplacedTableName(self::FDB_TABLE_TYPE_WORK, $tableName);
                $sql = "MERGE INTO [$toTableName] AS WM ";
                $sql .= ' USING (';
                $sql .= ' SELECT ' . implode(',', $usingList) . ') SUB';
                $sql .= ' ON (' . implode(' AND ', $onList) . ')';
                $sql .= ' WHEN MATCHED THEN';
                $sql .= ' UPDATE SET ' . implode(',', $updateList);
                $sql .= ' WHEN NOT MATCHED THEN';
                $sql .= ' INSERT (' . implode(',', $insertList) . ')';
                $sql .= ' VALUES (' . implode(',', $valuesList) . ')';
                $sql .= ';'; //終了

                //プリペアドステートメント
                $stmt = $this->prepare($sql);
                $stmt->bindParameterInfoList($parameterInfoList);
                $stmt->executeSql();
            }
        }
    }

    /**
     * 添付ファイル情報ワークのレコードマージ処理。
     *
     * @param string $imageKubun     画像区分
     * @param array  $criteria       ワーク抽出条件
     * @param string $updateDateTime 更新日時
     * @throws AspitDatabaseException DBエラー発生時
     */
    private function mergeWorkFdbFile(string $imageKubun, array $criteria, string $updateDateTime)
    {
        //SQL構築
        switch ($imageKubun) {
            case 'G09':
                //SQL構築
                $sql = <<<SQL
MERGE INTO [WM_FDB商品情報_品質詳細] AS [WM] USING (
 SELECT
 :createDateTime AS [作成日時]
,:aspitId AS [AspitID]
,:gyoshaCode AS [業者CD]
,:makerCode AS [メーカーコード]
,:makerPrivateCode AS [メーカープライベートコード]
,:commonShohinCode AS [共通商品コード]
 ) AS [SUB] ON (
     [SUB].[作成日時] = [WM].[作成日時]
 AND [SUB].[AspitID] = [WM].[AspitID]
 AND [SUB].[業者CD] = [WM].[業者CD]
 AND [SUB].[メーカーコード] = [WM].[メーカーコード]
 AND [SUB].[メーカープライベートコード] = [WM].[メーカープライベートコード]
 AND [SUB].[共通商品コード] = [WM].[共通商品コード]
 )
 WHEN MATCHED THEN
 UPDATE SET
 [製造工程図] = NULL
,[製造工程図_拡張子] = ''
,[ﾕｰｻﾞID] = :userId_1
,[更新日付] = :updateDateTime_1
 WHEN NOT MATCHED THEN
 INSERT (
 [作成日時]
,[AspitID]
,[業者CD]
,[メーカーコード]
,[メーカープライベートコード]
,[共通商品コード]
,[製造工程図_拡張子]
,[ﾕｰｻﾞID]
,[更新日付]
 ) VALUES (
 [SUB].[作成日時]
,[SUB].[AspitID]
,[SUB].[業者CD]
,[SUB].[メーカーコード]
,[SUB].[メーカープライベートコード]
,[SUB].[共通商品コード]
,''
,:userId_2
,:updateDateTime_2
 )
;
SQL;
                //プリペアドステートメント
                $stmt = $this->prepare($sql);
                $stmt->bindStrValue('createDateTime', $criteria['createDateTime']);
                $stmt->bindStrValue('aspitId', $criteria['aspitId']);
                $stmt->bindIntValue('gyoshaCode', $criteria['gyoshaCode']);
                $stmt->bindStrValue('makerCode', $criteria['makerCode']);
                $stmt->bindStrValue('makerPrivateCode', $criteria['makerPrivateCode']);
                $stmt->bindStrValue('commonShohinCode', $criteria['commonShohinCode']);
                $stmt->bindStrValue('userId_1', $criteria['userId']);
                $stmt->bindStrValue('updateDateTime_1', $updateDateTime);
                $stmt->bindStrValue('userId_2', $criteria['userId']);
                $stmt->bindStrValue('updateDateTime_2', $updateDateTime);
                //更新実行
                $stmt->executeSql();
                break;
            case 'G10':
                //SQL構築
                $sql = <<<SQL
MERGE INTO [WM_FDB商品情報_品質詳細] AS [WM] USING (
 SELECT
 :createDateTime AS [作成日時]
,:aspitId AS [AspitID]
,:gyoshaCode AS [業者CD]
,:makerCode AS [メーカーコード]
,:makerPrivateCode AS [メーカープライベートコード]
,:commonShohinCode AS [共通商品コード]
 ) AS [SUB] ON (
     [SUB].[作成日時] = [WM].[作成日時]
 AND [SUB].[AspitID] = [WM].[AspitID]
 AND [SUB].[業者CD] = [WM].[業者CD]
 AND [SUB].[メーカーコード] = [WM].[メーカーコード]
 AND [SUB].[メーカープライベートコード] = [WM].[メーカープライベートコード]
 AND [SUB].[共通商品コード] = [WM].[共通商品コード]
 )
 WHEN MATCHED THEN
 UPDATE SET
 [品質規格と管理基準] = NULL
,[品質規格と管理基準_拡張子] = ''
,[ﾕｰｻﾞID] = :userId_1
,[更新日付] = :updateDateTime_1
 WHEN NOT MATCHED THEN
 INSERT (
 [作成日時]
,[AspitID]
,[業者CD]
,[メーカーコード]
,[メーカープライベートコード]
,[共通商品コード]
,[品質規格と管理基準_拡張子]
,[ﾕｰｻﾞID]
,[更新日付]
 ) VALUES (
 [SUB].[作成日時]
,[SUB].[AspitID]
,[SUB].[業者CD]
,[SUB].[メーカーコード]
,[SUB].[メーカープライベートコード]
,[SUB].[共通商品コード]
,''
,:userId_2
,:updateDateTime_2
 )
;
SQL;
                //プリペアドステートメント
                $stmt = $this->prepare($sql);
                $stmt->bindStrValue('createDateTime', $criteria['createDateTime']);
                $stmt->bindStrValue('aspitId', $criteria['aspitId']);
                $stmt->bindIntValue('gyoshaCode', $criteria['gyoshaCode']);
                $stmt->bindStrValue('makerCode', $criteria['makerCode']);
                $stmt->bindStrValue('makerPrivateCode', $criteria['makerPrivateCode']);
                $stmt->bindStrValue('commonShohinCode', $criteria['commonShohinCode']);
                $stmt->bindStrValue('userId_1', $criteria['userId']);
                $stmt->bindStrValue('updateDateTime_1', $updateDateTime);
                $stmt->bindStrValue('userId_2', $criteria['userId']);
                $stmt->bindStrValue('updateDateTime_2', $updateDateTime);
                //更新実行
                $stmt->executeSql();
                break;
            case 'G99':
                //SQL構築
                $sql = <<<SQL
MERGE INTO [WM_FDBASPIT添付ファイル] AS [WM] USING (
 SELECT
 :createDateTime AS [作成日時]
,:aspitId AS [AspitID]
,:gyoshaCode AS [業者CD]
,:makerCode AS [メーカーコード]
,:makerPrivateCode AS [メーカープライベートコード]
,:commonShohinCode AS [共通商品コード]
,:fileCode AS [添付ファイルCD]
 ) AS [SUB] ON (
     [SUB].[作成日時] = [WM].[作成日時]
 AND [SUB].[AspitID] = [WM].[AspitID]
 AND [SUB].[業者CD] = [WM].[業者CD]
 AND [SUB].[メーカーコード] = [WM].[メーカーコード]
 AND [SUB].[メーカープライベートコード] = [WM].[メーカープライベートコード]
 AND [SUB].[共通商品コード] = [WM].[共通商品コード]
 AND [SUB].[添付ファイルCD] = [WM].[添付ファイルCD]
 )
 WHEN MATCHED THEN
 UPDATE SET
 [添付ファイル] = NULL
,[添付ファイル_拡張子] = ''
,[ﾕｰｻﾞID] = :userId_1
,[更新日付] = :updateDateTime_1
 WHEN NOT MATCHED THEN
 INSERT (
 [作成日時]
,[AspitID]
,[業者CD]
,[メーカーコード]
,[メーカープライベートコード]
,[共通商品コード]
,[添付ファイルCD]
,[添付ファイル_拡張子]
,[ﾕｰｻﾞID]
,[更新日付]
 ) VALUES (
 [SUB].[作成日時]
,[SUB].[AspitID]
,[SUB].[業者CD]
,[SUB].[メーカーコード]
,[SUB].[メーカープライベートコード]
,[SUB].[共通商品コード]
,[SUB].[添付ファイルCD]
,''
,:userId_2
,:updateDateTime_2
 )
;
SQL;
                for ($idx = 1; $idx <= 3; $idx++) {
                    //プリペアドステートメント
                    $stmt = $this->prepare($sql);
                    $stmt->bindStrValue('createDateTime', $criteria['createDateTime']);
                    $stmt->bindStrValue('aspitId', $criteria['aspitId']);
                    $stmt->bindIntValue('gyoshaCode', $criteria['gyoshaCode']);
                    $stmt->bindStrValue('makerCode', $criteria['makerCode']);
                    $stmt->bindStrValue('makerPrivateCode', $criteria['makerPrivateCode']);
                    $stmt->bindStrValue('commonShohinCode', $criteria['commonShohinCode']);
                    $stmt->bindIntValue('fileCode', $idx);
                    $stmt->bindStrValue('userId_1', $criteria['userId']);
                    $stmt->bindStrValue('updateDateTime_1', $updateDateTime);
                    $stmt->bindStrValue('userId_2', $criteria['userId']);
                    $stmt->bindStrValue('updateDateTime_2', $updateDateTime);
                    //更新実行
                    $stmt->executeSql();
                }
                break;
            default:
                break;
        }
    }

    /**
     * FDB情報ワークの後続レコード更新処理。
     *
     * 必ず更新する項目
     * - [WM_FDB商品情報_商品基本他]: 新規登録日付, 最新変更日付, 確認ﾕｰｻﾞID, 最新確認日付, 登録・更新・削除区分
     * - [WM_FDBITF情報]: 新規登録日付, 最新変更日付, 登録・更新・削除区分
     * - [WM_FDB内訳情報]: 登録・更新・削除区分
     * - [WM_FDB画像情報]: 登録・更新・削除区分
     *
     * 差異有りの場合に更新する項目
     * - [WM_FDB商品情報_価格他]: 納価・条件情報の更新日
     * - [WM_FDB商品情報_商品基本他]: 基本情報の更新日
     * - [WM_FDB商品情報_品質詳細]: 品質系・栄養情報の更新日
     *
     * @param array  $requestData    画面からのリクエストデータ
     * @param array  $primaryKeys    主キー（業者CD, メーカーコード, プライベートコード, 共通商品コード）
     * @param array  $makerInfo      メーカー情報
     * @param string $updateDateTime 更新日時
     * @throws AspitDatabaseException DBエラー発生時
     */
    public function updateWorkRecordsToPostUpdateRecords(array $requestData, array $primaryKeys, array $makerInfo, string $updateDateTime)
    {
        $createDateTime = $requestData['createDateTime'];
        $isUpdate = $requestData['isUpdate'];
        $updateDate = date_create_immutable($updateDateTime)->format(DateTimeUtility::DATE);
        $userId = $makerInfo['関連ﾕｰｻﾞID'] ?: $this->getAspitSession()->logonUserId();

        //・比較用
        $fromTableType = self::FDB_TABLE_TYPE_WORK;
        $fromCriteria = $primaryKeys + [
                'createDateTime' => $createDateTime,
                'aspitId'        => $this->getAspitID(),
            ];
        if ($requestData['kigyoCode'] > '0') {
            $mainTableType = self::FDB_TABLE_TYPE_KIGYO;
            $mainCriteria = $primaryKeys + ['kigyoCode' => $requestData['kigyoCode']];
        } else {
            $mainTableType = self::FDB_TABLE_TYPE_MAIN;
            $mainCriteria = $primaryKeys;
        }

        //・WM_FDB商品情報_商品基本他
        //SQL構築
        $sql = <<<SQL
UPDATE [WM_FDB商品情報_商品基本他] SET
 [最新変更日付] = :updateDate_1
,[新規登録日付] = :updateDate_2
,[確認ﾕｰｻﾞID] = :userId
,[最新確認日付] = :updateDate_3
,[登録・更新・削除区分] = :dataKubun
 WHERE [作成日時] = :createDateTime
 AND [AspitID] = :aspitId
SQL;
        if ($isUpdate) {
            $sql = str_replace(',[新規登録日付] = :updateDate_2', '', $sql);
        }

        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindStrValue('updateDate_1', $updateDate);
        if (!$isUpdate) {
            $stmt->bindStrValue('updateDate_2', $updateDate);
        }
        $stmt->bindStrValue('userId', $userId);
        $stmt->bindStrValue('updateDate_3', $updateDate);
        $stmt->bindStrValue('dataKubun', $isUpdate ? '2' : '1');
        $stmt->bindStrValue('createDateTime', $createDateTime);
        $stmt->bindStrValue('aspitId', $this->getAspitID());
        //UPDATE実行
        $stmt->executeSql();

        //・WM_FDBITF情報
        //SQL構築
        $sql = <<<SQL
UPDATE [WM_FDBITF情報] SET
 [最新変更日付] = CASE WHEN [最新変更日付] IS NULL OR EXISTS (
    SELECT * FROM [M_FDBITF情報]
    WHERE [業者CD] = [WM_FDBITF情報].[業者CD]
    AND [メーカーコード] = [WM_FDBITF情報].[メーカーコード]
    AND [メーカープライベートコード] = [WM_FDBITF情報].[メーカープライベートコード]
    AND [共通商品コード] = [WM_FDBITF情報].[共通商品コード]
    AND [ITFコード] = [WM_FDBITF情報].[ITFコード]
    AND [更新日付] <> [WM_FDBITF情報].[更新日付]
 ) THEN :updateDate_1 ELSE [最新変更日付] END
,[新規登録日付] = CASE WHEN NOT EXISTS (
    SELECT * FROM [M_FDBITF情報]
    WHERE [業者CD] = [WM_FDBITF情報].[業者CD]
    AND [メーカーコード] = [WM_FDBITF情報].[メーカーコード]
    AND [メーカープライベートコード] = [WM_FDBITF情報].[メーカープライベートコード]
    AND [共通商品コード] = [WM_FDBITF情報].[共通商品コード]
    AND [ITFコード] = [WM_FDBITF情報].[ITFコード]
 ) THEN :updateDate_2 ELSE [新規登録日付] END
,[登録・更新・削除区分] = :dataKubun
 WHERE [作成日時] = :createDateTime
 AND [AspitID] = :aspitId
SQL;
        if ($mainTableType === self::FDB_TABLE_TYPE_KIGYO) {
            $sql = str_replace('[M_FDBITF情報]', '[M_FDBITF情報_企業]', $sql);
            $sql = str_replace('WHERE [業者CD]', 'WHERE [企業CD]', $sql);
        }
        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindStrValue('updateDate_1', $updateDate);
        $stmt->bindStrValue('updateDate_2', $updateDate);
        $stmt->bindStrValue('dataKubun', $isUpdate ? '2' : '1');
        $stmt->bindStrValue('createDateTime', $createDateTime);
        $stmt->bindStrValue('aspitId', $this->getAspitID());
        //UPDATE実行
        $stmt->executeSql();

        //・WM_FDB内訳情報
        //SQL構築
        $sql = <<<SQL
UPDATE [WM_FDB内訳情報] SET
 [登録・更新・削除区分] = :dataKubun
 WHERE [作成日時] = :createDateTime
 AND [AspitID] = :aspitId
SQL;
        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindStrValue('dataKubun', $isUpdate ? '2' : '1');
        $stmt->bindStrValue('createDateTime', $createDateTime);
        $stmt->bindStrValue('aspitId', $this->getAspitID());
        //UPDATE実行
        $stmt->executeSql();

        //・WM_FDB画像情報
        //SQL構築
        $sql = <<<SQL
UPDATE [WM_FDB画像情報] SET
 [登録・更新・削除区分] = :dataKubun
 WHERE [作成日時] = :createDateTime
 AND [AspitID] = :aspitId
SQL;
        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindStrValue('dataKubun', $isUpdate ? '2' : '1');
        $stmt->bindStrValue('createDateTime', $createDateTime);
        $stmt->bindStrValue('aspitId', $this->getAspitID());
        //UPDATE実行
        $stmt->executeSql();

        // '--------------------------------------------------
        // ' 納価・条件情報の更新日
        // '--------------------------------------------------
        if ($isUpdate) {
            //１．M_FDB商品情報_価格他
            $selectList = [
                '[仕切価格]',
                '[二次卸価格]',
                '[三次卸価格]',
                '[倉入れ条件]',
                '[二次直送条件]',
                '[三次直送条件]',
                '[小売直送条件]',
                '[条件単位]',
            ];
            //・差異存在チェック
            $isDiff = $this->selectExistFdbDataUnmatched('M_FDB商品情報_価格他', $selectList, $fromTableType, $fromCriteria, $mainTableType, $mainCriteria);
        } else {
            //新規登録時は確定更新
            $isDiff = true;
        }

        if ($isDiff) {
            //SQL構築
            $sql = <<<SQL
UPDATE [WM_FDB商品情報_価格他] SET
 [納価・条件情報の更新日] = :updateDate
 WHERE [作成日時] = :createDateTime
 AND [AspitID] = :aspitId
SQL;
            //プリペアドステートメント
            $stmt = $this->prepare($sql);
            $stmt->bindStrValue('updateDate', $updateDate);
            $stmt->bindStrValue('createDateTime', $createDateTime);
            $stmt->bindStrValue('aspitId', $this->getAspitID());
            //UPDATE実行
            $stmt->executeSql();
        }

        // '--------------------------------------------------
        // ' 基本情報の更新日
        // '--------------------------------------------------
        if ($isUpdate) {
            //１．M_FDB商品情報_商品基本他
            $selectList = [
                '[メーカーコード区分]',
                '[情報提供者ＧＬＮ]',
                '[情報受領者ＧＬＮ]',
                '[メーカーコード（代表メーカーコード）]',
                '[ＧＴＩＮ]',
                '[次下位層ＧＴＩＮ]',
                '[次下位層アイテム数]',
                '[最下位層ＧＴＩＮ]',
                '[以前のＧＴＩＮ]',
                '[ＪＩＣＦＳコード（標準分類）]',
                '[GPC（グローバル商品分類コード）]',
                '[同一JAN存在数]',
                '[商品コード種別]',
                '[ソースマーキングの有無]',
                '[標準・短縮識別区分]',
                '[単品（個装）・集合包装識別区分]',
                '[内訳レコードの有無区分]',
                '[内訳レコード登録完了フラグ]',
                '[商品種別識別区分]',
                '[単品（個装）入数]',
                '[内容量]',
                '[内容量単位コード]',
                '[容器形態コード（内容物容器形態）]',
                '[容器形態コード（外装容器形態）]',
                '[商品サイズ＜幅＞]',
                '[商品サイズ＜高さ＞]',
                '[商品サイズ＜奥行＞]',
                '[商品サイズ単位]',
                '[総重量]',
                '[総重量単位コード]',
                '[固形量]',
                '[固形量単位コード]',
                '[容積]',
                '[商品特徴（フル）]',
                '[商品特徴（概要）]',
                '[商品特徴（短）]',
                '[輸入国産区分]',
                '[登録内容区分]',
                '[関連商品区分]',
                '[関連商品共通商品コード]',
                '[関連商品プライベートコード]',
                '[PB/NB分類コード]',
                '[販売エリア]',
                '[販売チャンネル]',
                '[内訳商品数]',
                '[内包商品コード（プライベートコード）]',
                '[内包商品コード（共通商品コード）]',
                '[メーカー出荷単位（商品情報）]',
                '[店頭販売単位フラグ]',
                '[物流単位フラグ]',
                '[決済単位フラグ]',
                '[販売対象国コード]',
                '[販売対象地域コード]',
                '[定貫/不定貫フラグ]',
                '[ＣＦ投入量]',
                '[取り扱い注意（危険物等）区分]',
                '[メーカー発売日]',
                '[メーカー終売日]',
                '[削除日付]',
                '[情報公開可能年月日]',
                '[メーカー名（正式メーカー名）]',
                '[メーカー名（正式メーカーカナ名）]',
                '[商品名－短縮メーカー名]',
                '[商品カナ名－短縮メーカー名]',
                '[メーカー正式商品名]',
                '[メーカー正式商品名（カナ）]',
                '[商品名（漢字）]',
                '[商品名・長]',
                '[商品名・短]',
                '[商品カナ名・長]',
                '[商品カナ名・短]',
                '[レシート名]',
                '[ブランド名（漢字）]',
                '[ブランド名（カナ）]',
                '[サブブランド名（漢字）]',
                '[商品グループ]',
                '[変更内容]',
                '[IF/DB登録許可区分]',
            ];
            //・差異存在チェック
            $isDiff = $this->selectExistFdbDataUnmatched('M_FDB商品情報_商品基本他', $selectList, $fromTableType, $fromCriteria, $mainTableType, $mainCriteria);

            if (!$isDiff) {
                //２．M_FDB商品情報_価格他
                $selectList = [
                    '[ユニット容量]',
                    '[ユニット単位コード]',
                    '[消費税区分]',
                    '[消費税率]',
                    '[tax agency code]',
                    '[メーカー希望小売価格区分]',
                    '[メーカー希望小売価格本体総額区分]',
                    '[メーカー希望小売価格]',
                    '[新価格]',
                    '[希望小売価格切替日付]',
                    '[新価格適用日]',
                    '[空容器保証金単価]',
                    '[空容器保証金単価切替日]',
                    '[納価・条件情報の更新日]',
                    '[酒類識別区分]',
                    '[酒類分類]',
                    '[単品容量]',
                    '[アルコール分]',
                    '[ワインカラー]',
                    '[ワイン原産地]',
                    '[ワイン分類]',
                    '[エキス分]',
                    '[製法品質表示コード]',
                    '[製法品質内訳コード]',
                    '[日本酒度]',
                    '[酸度]',
                    '[都道府県コード]',
                    '[酒類味分類]',
                    '[清酒麹米名]',
                    '[清酒麹米歩合]',
                    '[清酒掛米名]',
                    '[清酒掛米歩合]',
                    '[清酒濃淡度区分]',
                    '[洋酒分類]',
                    '[調理方法有無区分]',
                    '[揚げる]',
                    '[電子レンジ]',
                    '[フライパン]',
                    '[コンベクションオーブン]',
                    '[湯煎]',
                    '[蒸す]',
                    '[煮る]',
                    '[オーブントースター]',
                    '[自然解凍]',
                    '[流水解凍]',
                    '[冷蔵庫解凍]',
                    '[希釈]',
                ];
                //・差異存在チェック
                $isDiff = $this->selectExistFdbDataUnmatched('M_FDB商品情報_価格他', $selectList, $fromTableType, $fromCriteria, $mainTableType, $mainCriteria);
            }
            if (!$isDiff) {
                //３．M_FDB商品情報_表示1
                $selectList = [
                    '[原産国コード]',
                    '[原産国]',
                ];
                //・差異存在チェック
                $isDiff = $this->selectExistFdbDataUnmatched('M_FDB商品情報_表示1', $selectList, $fromTableType, $fromCriteria, $mainTableType, $mainCriteria);
            }
        } else {
            //新規登録時は確定更新
            $isDiff = true;
        }

        if ($isDiff) {
            //SQL構築
            $sql = <<<SQL
UPDATE [WM_FDB商品情報_商品基本他] SET
 [基本情報の更新日] = :updateDate
 WHERE [作成日時] = :createDateTime
 AND [AspitID] = :aspitId
SQL;
            //プリペアドステートメント
            $stmt = $this->prepare($sql);
            $stmt->bindStrValue('updateDate', $updateDate);
            $stmt->bindStrValue('createDateTime', $createDateTime);
            $stmt->bindStrValue('aspitId', $this->getAspitID());
            //UPDATE実行
            $stmt->executeSql();
        }

        // '--------------------------------------------------
        // ' 品質系・栄養情報の更新日
        // '--------------------------------------------------
        if ($isUpdate) {
            //１．M_FDB商品情報_商品基本他
            $selectList = [
                '[保存時温度帯区分]',
                '[保存時最高温度（℃）（メーカー）]',
                '[保存時最低温度（℃）（メーカー）]',
                '[賞味・消費区分]',
                '[品質保証期間値]',
                '[品質保証期間単位コード]',
            ];
            //・差異存在チェック
            $isDiff = $this->selectExistFdbDataUnmatched('M_FDB商品情報_商品基本他', $selectList, $fromTableType, $fromCriteria, $mainTableType, $mainCriteria);

            if (!$isDiff) {
                //２．M_FDB商品情報_品質一般
                $selectList = [
                    '[業界カテゴリ分類]',
                    '[原型バラ単位の重量規定]',
                    '[原型バラ重量]',
                    '[原型バラサイズ＜幅＞]',
                    '[原型バラサイズ＜高さ＞]',
                    '[原型バラサイズ＜奥行＞]',
                    '[原型バラの単品当たり入数目安]',
                    '[召し上がり方・利用方法]',
                    '[製造者名]',
                    '[製造者住所]',
                    '[製造者電話番号]',
                    '[販売者名]',
                    '[販売者住所]',
                    '[販売者電話番号]',
                    '[輸入者名]',
                    '[輸入者住所]',
                    '[輸入者電話番号]',
                    '[加工者名]',
                    '[加工者住所]',
                    '[消費者問い合わせ先]',
                    '[品質情報作成承認日]',
                    '[品質保持剤の有無]',
                    '[有機・特定栽培表示]',
                    '[警告・ＰＬ対応表示]',
                    '[病者用食品]',
                    '[妊産婦、授乳婦用調製粉乳]',
                    '[乳幼児用調製粉乳]',
                    '[えん下困難者用食品（高齢者用食品）]',
                    '[特定保健用食品]',
                    '[栄養機能食品]',
                    '[特別用途食品等の商品コメント]',
                ];
                //・差異存在チェック
                $isDiff = $this->selectExistFdbDataUnmatched('M_FDB商品情報_品質一般', $selectList, $fromTableType, $fromCriteria, $mainTableType, $mainCriteria);
            }
            if (!$isDiff) {
                //３．M_FDB商品情報_品質詳細
                $selectList = [
                    '[製造者のＰＬ保険加入内容]',
                    '[製造工場のアレルゲンコンタミ注意喚起]',
                    '[販売者のＰＬ保険加入内容]',
                    '[原材料（個別）]',
                    '[原材料（個別）の配合比率]',
                    '[自社検査室の有無]',
                ];
                //・差異存在チェック
                $isDiff = $this->selectExistFdbDataUnmatched('M_FDB商品情報_品質詳細', $selectList, $fromTableType, $fromCriteria, $mainTableType, $mainCriteria);
            }
        } else {
            //新規登録時は確定更新
            $isDiff = true;
        }

        if ($isDiff) {
            //SQL構築
            $sql = <<<SQL
UPDATE [WM_FDB商品情報_品質詳細] SET
 [品質系・栄養情報の更新日] = :updateDate
 WHERE [作成日時] = :createDateTime
 AND [AspitID] = :aspitId
SQL;
            //プリペアドステートメント
            $stmt = $this->prepare($sql);
            $stmt->bindStrValue('updateDate', $updateDate);
            $stmt->bindStrValue('createDateTime', $createDateTime);
            $stmt->bindStrValue('aspitId', $this->getAspitID());
            //UPDATE実行
            $stmt->executeSql();
        }
    }

    /**
     * FDB情報ワークのレコード削除処理。
     *
     * @param array $requestData 画面からのリクエストデータ
     * @throws AspitDatabaseException DBエラー発生時
     */
    public function deleteWorkRecord(array $requestData)
    {
        //・抽出条件
        $criteria = [
            'createDateTime'     => $requestData['createDateTime'],
            'aspitId'            => $this->getAspitID(),
            'deleteItfCode'      => $requestData['itfCodeList'] ?: '',
            'deleteUchiwakeCode' => $requestData['uchiwakeCodeList'] ?: '',
            'imageKubun'         => $requestData['imageKubun'] ?: '',
        ];

        //・添付ファイルの削除
        if ($requestData['masterKeyCode'] === MasterKeyCode::IMAGE) {
            $this->deleteWorkFdbFile($criteria['createDateTime'], $criteria['imageKubun']);
        }

        //・削除処理
        $this->deleteWorkFdbData($requestData['masterKeyCode'], $criteria);
    }

    /**
     * FDB情報ワークのレコード削除処理。
     *
     * @param array $criteria 抽出条件
     * @throws AspitDatabaseException DBエラー発生時
     */
    private function deleteWorkFdbInfo(array $criteria)
    {
        //・[M_FDBﾏｽﾀ項目名管理]に存在するテーブル
        $this->deleteWorkFdbData(MasterKeyCode::SHOHIN, $criteria);
        $this->deleteWorkFdbData(MasterKeyCode::ITF, $criteria);
        $this->deleteWorkFdbData(MasterKeyCode::UCHIWAKE, $criteria);
        $this->deleteWorkFdbData(MasterKeyCode::IMAGE, $criteria);

        //・以下個別
        $this->deleteWorkFdbDataPerTable('M_FDBASPIT添付ファイル', $criteria);
    }

    /**
     * FDB情報ワークのレコード削除処理。
     *
     * @param string $masterKeyCode ﾏｽﾀ識別CD
     * @param array  $criteria      抽出条件
     * @throws AspitDatabaseException DBエラー発生時
     */
    private function deleteWorkFdbData(string $masterKeyCode, array $criteria)
    {
        $fdbColumnList = $this->selectFdbColumnListAsTableName($masterKeyCode, []);
        $tableNameList = array_unique(array_map(function ($item) {
            return $item['登録ﾃｰﾌﾞﾙ名'];
        }, $fdbColumnList));

        foreach ($tableNameList as $tableName) {
            //・ワークテーブル削除
            $this->deleteWorkFdbDataPerTable($tableName, $criteria);
        }
    }

    /**
     * FDB情報ワークのレコード削除処理。
     *
     * @param string $tableName テーブル名
     * @param array  $criteria  抽出条件
     * @throws AspitDatabaseException DBエラー発生時
     */
    private function deleteWorkFdbDataPerTable(string $tableName, array $criteria)
    {
        $replacedTableName = $this->getReplacedTableName(self::FDB_TABLE_TYPE_WORK, $tableName);

        //SQL構築
        $sql = 'DELETE FROM' . " [$replacedTableName] ";
        $sql .= " WHERE [作成日時] = :createDateTime";
        $sql .= " AND [AspitID] = :aspitId";

        $parameterInfoList = new ParameterInfoList();
        $parameterInfoList->addStrValue('createDateTime', $criteria['createDateTime']);
        $parameterInfoList->addStrValue('aspitId', $criteria['aspitId']);
        //・特定のキーのみ削除する場合
        switch ($tableName) {
            case 'M_FDBITF情報':
                $itfCode = $criteria['deleteItfCode'] ?: '';
                if ($this->notEmpty($itfCode)) {
                    $sql .= ' AND [ITFコード] = :itfCode';
                    $parameterInfoList->addStrValue('itfCode', $itfCode);
                }
                break;
            case 'M_FDB内訳情報':
                $uchiwakeCode = $criteria['deleteUchiwakeCode'] ?: '';
                if ($this->notEmpty($uchiwakeCode)) {
                    $sql .= ' AND [内訳商品のメーカープライベートコード] = :uchiwakeCode';
                    $parameterInfoList->addStrValue('uchiwakeCode', $uchiwakeCode);
                }
                break;
            case 'M_FDB画像情報':
                $imageKubun = $criteria['imageKubun'] ?: '';
                if ($this->notEmpty($imageKubun)) {
                    $sql .= ' AND [画像区分] = :imageKubun';
                    $parameterInfoList->addStrValue('imageKubun', $imageKubun);
                }
                break;
            default:
                //追加無し
                break;
        }

        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindParameterInfoList($parameterInfoList);
        $stmt->executeSql();
    }

    /**
     * FDB情報ワークの画像情報の削除処理。
     *
     * @param string $createDateTime ワーク作成日時
     * @param string $imageKubun     画像区分
     * @param string $fileCode       添付ファイルCD（指定時、ファイル項目のみ削除）
     * @throws AspitDatabaseException DBエラー発生時
     */
    private function deleteWorkFdbFile(string $createDateTime, string $imageKubun, string $fileCode = '')
    {
        //SQL構築
        switch ($imageKubun) {
            case 'G09':
                //SQL構築
                $sql = <<<SQL
UPDATE [WM_FDB商品情報_品質詳細] SET
 [製造工程図] = NULL
,[製造工程図_拡張子] = ''
 WHERE [作成日時] = :createDateTime
 AND [AspitID] = :aspitId
SQL;
                //プリペアドステートメント
                $stmt = $this->prepare($sql);
                $stmt->bindStrValue('createDateTime', $createDateTime);
                $stmt->bindStrValue('aspitId', $this->getAspitID());
                break;
            case 'G10':
                //SQL構築
                $sql = <<<SQL
UPDATE [WM_FDB商品情報_品質詳細] SET
 [品質規格と管理基準] = NULL
,[品質規格と管理基準_拡張子] = ''
 WHERE [作成日時] = :createDateTime
 AND [AspitID] = :aspitId
SQL;
                //プリペアドステートメント
                $stmt = $this->prepare($sql);
                $stmt->bindStrValue('createDateTime', $createDateTime);
                $stmt->bindStrValue('aspitId', $this->getAspitID());
                break;
            case 'G99':
                //SQL構築
                if ($fileCode > '') {
                    $sql = <<<SQL
UPDATE [WM_FDBASPIT添付ファイル] SET
 [添付ファイル] = NULL
,[添付ファイル_拡張子] = ''
 WHERE [作成日時] = :createDateTime
 AND [AspitID] = :aspitId
 AND [添付ファイルCD] = :fileCode
SQL;
                } else {
                    $sql = <<<SQL
DELETE FROM [WM_FDBASPIT添付ファイル]
 WHERE [作成日時] = :createDateTime
 AND [AspitID] = :aspitId
SQL;
                }
                //プリペアドステートメント
                $stmt = $this->prepare($sql);
                $stmt->bindStrValue('createDateTime', $createDateTime);
                $stmt->bindStrValue('aspitId', $this->getAspitID());
                if ($fileCode > '') {
                    $stmt->bindIntValue('fileCode', $fileCode);
                }
                break;
            default:
                $sql = <<<SQL
UPDATE [WM_FDB画像情報] SET
 [画像ファイル] = NULL
,[拡張子] = ''
,[画像登録更新日] = NULL
 WHERE [作成日時] = :createDateTime
 AND [AspitID] = :aspitId
 AND [画像区分] = :imageKubun
SQL;
                //プリペアドステートメント
                $stmt = $this->prepare($sql);
                $stmt->bindStrValue('createDateTime', $createDateTime);
                $stmt->bindStrValue('aspitId', $this->getAspitID());
                $stmt->bindStrValue('imageKubun', $imageKubun);
                break;
        }
        //削除実行
        $stmt->executeSql();
    }

    /**
     * FDB商品情報登録のレコード登録処理。
     *
     * @param string $fromTableType 参照元テーブル区分
     * @param array  $fromCriteria  参照元抽出条件
     * @param string $toTableType   登録先テーブル区分
     * @param array  $toCriteria    登録先抽出条件
     * @throws AspitDatabaseException DBエラー発生時
     */
    private function insertShohinInfoEntry(string $fromTableType, array $fromCriteria, string $toTableType, array $toCriteria)
    {
        $aspitSession = $this->getAspitSession();

        //・WM,TMPを許容
        if ($fromTableType !== self::FDB_TABLE_TYPE_WORK && $fromTableType !== self::FDB_TABLE_TYPE_TEMP
            || $toTableType !== self::FDB_TABLE_TYPE_WORK && $toTableType !== self::FDB_TABLE_TYPE_TEMP) {
            return;
        }

        //・事前削除
        //参照先がWMの場合、WMを削除する。
        //登録元がWMの場合、WMの削除はしない。（事前削除してしまうと参照元が無くなるため）
        if ($toTableType === self::FDB_TABLE_TYPE_WORK) {
            if ($fromTableType !== self::FDB_TABLE_TYPE_WORK) {
                $this->deleteWMShohinInfoEntry($toCriteria);
            }
        } else {
            $this->deleteTMPShohinInfoEntry($toCriteria);
        }

        //・テーブル登録
        $parameterInfoList = new ParameterInfoList();
        //SELECT句用
        $selectList = [
            '[メーカーコード]',
            '[メーカープライベートコード]',
            '[共通商品コード]',
            '[承認ルートCD]',
        ];

        //-- 登録先テーブルにより項目を変更
        if ($toTableType === self::FDB_TABLE_TYPE_WORK) {
            $toSelectList = array_merge($selectList, [
                '[作成日時]',
                '[AspitId]',
                '[業者CD]',
                '[ﾕｰｻﾞID]',
                '[更新日付]',
            ]);
            // ↑↓ 項目が一致する事
            $fromSelectList = array_merge($selectList, [
                ':createDateTime',
                ':aspitId',
                ':gyoshaCode',
                ':userId',
                '[更新日付]',
            ]);
            $parameterInfoList->addStrValue('createDateTime', $toCriteria['createDateTime']);
            $parameterInfoList->addStrValue('aspitId', $toCriteria['aspitId']);
            $parameterInfoList->addIntValue('gyoshaCode', $toCriteria['gyoshaCode']);
            $parameterInfoList->addStrValue('userId', $aspitSession->logonUserId());
        } else {
            $toSelectList = array_merge($selectList, [
                '[作成日時]',
                '[業者CD]',
                '[企業CD]',
                '[ﾕｰｻﾞID]',
                '[更新日付]',
            ]);
            // ↑↓ 項目が一致する事
            $fromSelectList = array_merge($selectList, [
                ':createDateTime',
                ':gyoshaCode',
                ':kigyoCode',
                ':userId',
                ':updateDateTime',
            ]);
            $parameterInfoList->addStrValue('createDateTime', $toCriteria['createDateTime']);
            $parameterInfoList->addIntValue('gyoshaCode', $toCriteria['gyoshaCode']);
            $parameterInfoList->addIntValue('kigyoCode', $toCriteria['kigyoCode']);
            $parameterInfoList->addStrValue('userId', $aspitSession->logonUserId());
            $parameterInfoList->addStrValue('updateDateTime', $toCriteria['createDateTime']);
        }

        $toTableName = ($toTableType === self::FDB_TABLE_TYPE_WORK ? 'WM_' : 'TMP_') . 'FDB商品情報登録';
        $fromTableName = ($fromTableType === self::FDB_TABLE_TYPE_WORK ? 'WM_' : 'TMP_') . 'FDB商品情報登録';
        //SQL構築
        $sql = 'INSERT INTO' . " [$toTableName] ";
        $sql .= ' (' . implode(',', $toSelectList) . ')';
        $sql .= ' SELECT ' . implode(',', $fromSelectList);
        $sql .= " FROM [$fromTableName]";
        //WHERE句
        $sql .= ' WHERE [作成日時] = :__createDateTime__';
        $parameterInfoList->addStrValue('__createDateTime__', $fromCriteria['createDateTime']);
        if ($fromTableType === self::FDB_TABLE_TYPE_WORK) {
            $sql .= ' AND [AspitID] = :__aspitId__';
            $parameterInfoList->addStrValue('__aspitId__', $fromCriteria['aspitId']);
        } else {
            $sql .= ' AND [業者CD] = :__gyoshaCode__';
            $sql .= ' AND [企業CD] = :__kigyoCode__';
            $sql .= ' AND [メーカーコード] = :__makerCode__';
            $sql .= ' AND [メーカープライベートコード] = :__makerPrivateCode__';
            $sql .= ' AND [共通商品コード] = :__commonShohinCode__';
            $parameterInfoList->addIntValue('__gyoshaCode__', $fromCriteria['gyoshaCode']);
            $parameterInfoList->addIntValue('__kigyoCode__', $fromCriteria['kigyoCode']);
            $parameterInfoList->addStrValue('__makerCode__', $fromCriteria['makerCode']);
            $parameterInfoList->addStrValue('__makerPrivateCode__', $fromCriteria['makerPrivateCode']);
            $parameterInfoList->addStrValue('__commonShohinCode__', $fromCriteria['commonShohinCode']);
        }
        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindParameterInfoList($parameterInfoList);
        //INSERT実行
        $stmt->executeSql();

        //・事後削除
        //参照元がWMの場合、WMを削除する。
        //登録先がWMの場合、参照元(WM以外)の削除はしない。
        if ($fromTableType === self::FDB_TABLE_TYPE_WORK) {
            $this->deleteWMShohinInfoEntry($fromCriteria);
        } else {
            if ($toTableType !== self::FDB_TABLE_TYPE_WORK) {
                $this->deleteTMPShohinInfoEntry($fromCriteria);
            }
        }
    }

    /**
     * [WM_FDB商品情報登録]のマージ処理。
     *
     * @param array  $requestData    画面からのリクエストデータ
     * @param string $updateDateTime 更新日時
     * @throws AspitDatabaseException DBエラー発生時
     */
    private function mergeWMShohinInfoEntry(array $requestData, string $updateDateTime)
    {
        $aspitSession = $this->getAspitSession();

        //SQL構築
        $sql = <<<SQL
MERGE INTO [WM_FDB商品情報登録] AS [WM] USING (
 SELECT
 :createDateTime AS [作成日時]
,:aspitId AS [AspitID]
,:gyoshaCode AS [業者CD]
,:makerCode AS [メーカーコード]
,:makerPrivateCode AS [メーカープライベートコード]
,:commonShohinCode AS [共通商品コード]
 ) AS [SUB] ON (
     [SUB].[作成日時] = [WM].[作成日時]
 AND [SUB].[AspitID] = [WM].[AspitID]
 AND [SUB].[業者CD] = [WM].[業者CD]
 AND [SUB].[メーカーコード] = [WM].[メーカーコード]
 AND [SUB].[メーカープライベートコード] = [WM].[メーカープライベートコード]
 AND [SUB].[共通商品コード] = [WM].[共通商品コード]
 )
 WHEN MATCHED THEN
 UPDATE SET
 [承認ルートCD] = :shoninRouteCode_1
,[ﾕｰｻﾞID] = :userId_1
,[更新日付] = :updateDateTime_1
 WHEN NOT MATCHED THEN
 INSERT (
 [作成日時]
,[AspitID]
,[業者CD]
,[メーカーコード]
,[メーカープライベートコード]
,[共通商品コード]
,[承認ルートCD]
,[ﾕｰｻﾞID]
,[更新日付]
 ) VALUES (
 [SUB].[作成日時]
,[SUB].[AspitID]
,[SUB].[業者CD]
,[SUB].[メーカーコード]
,[SUB].[メーカープライベートコード]
,[SUB].[共通商品コード]
,:shoninRouteCode_2
,:userId_2
,:updateDateTime_2
 )
;
SQL;
        if ($requestData['shoninRouteCode'] === '') {
            $sql = str_replace([':shoninRouteCode_1', ':shoninRouteCode_2'], 'NULL', $sql);
        }
        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindStrValue('createDateTime', $requestData['createDateTime']);
        $stmt->bindStrValue('aspitId', $this->getAspitID());
        $stmt->bindIntValue('gyoshaCode', $requestData['isUpdate'] ? ($requestData['kigyoCode'] > '0' ? $requestData['kigyoCode'] : $requestData['gyoshaCode']) : ($requestData['isMaker'] ? '0' : $aspitSession->workComCode()));
        $stmt->bindStrValue('makerCode', $requestData['fdbInput_0_0_2']);
        $stmt->bindStrValue('makerPrivateCode', $requestData['fdbInput_0_0_3']);
        $stmt->bindStrValue('commonShohinCode', $requestData['fdbInput_0_0_4']);
        if ($requestData['shoninRouteCode'] > '') {
            $stmt->bindIntValue('shoninRouteCode_1', $requestData['shoninRouteCode']);
            $stmt->bindIntValue('shoninRouteCode_2', $requestData['shoninRouteCode']);
        }
        $stmt->bindStrValue('userId_1', $aspitSession->logonUserId());
        $stmt->bindStrValue('userId_2', $aspitSession->logonUserId());
        $stmt->bindStrValue('updateDateTime_1', $updateDateTime);
        $stmt->bindStrValue('updateDateTime_2', $updateDateTime);
        //更新実行
        $stmt->executeSql();
    }

    /**
     * [WM_FDB商品情報登録]のレコード削除処理。
     *
     * @param array $criteria 抽出条件
     * @throws AspitDatabaseException DBエラー発生時
     */
    private function deleteWMShohinInfoEntry(array $criteria)
    {
        //SQL構築
        $sql = <<<SQL
DELETE FROM [WM_FDB商品情報登録]
 WHERE [作成日時] = :createDateTime
 AND [AspitID] = :aspitId
SQL;
        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindStrValue('createDateTime', $criteria['createDateTime']);
        $stmt->bindStrValue('aspitId', $criteria['aspitId']);
        //DELETE実行
        $stmt->executeSql();
    }

    /**
     * [TMP_FDB商品情報登録]のレコード削除処理。
     *
     * @param array $criteria 抽出条件
     * @throws AspitDatabaseException DBエラー発生時
     */
    private function deleteTMPShohinInfoEntry(array $criteria)
    {
        //SQL構築
        $sql = <<<SQL
DELETE FROM [TMP_FDB商品情報登録]
 WHERE [作成日時] = :createDateTime
 AND [業者CD] = :gyoshaCode
 AND [企業CD] = :kigyoCode
 AND [メーカーコード] = :makerCode
 AND [メーカープライベートコード] = :makerPrivateCode
 AND [共通商品コード] = :commonShohinCode
SQL;
        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindStrValue('createDateTime', $criteria['createDateTime']);
        $stmt->bindIntValue('gyoshaCode', $criteria['gyoshaCode']);
        $stmt->bindIntValue('kigyoCode', $criteria['kigyoCode']);
        $stmt->bindStrValue('makerCode', $criteria['makerCode']);
        $stmt->bindStrValue('makerPrivateCode', $criteria['makerPrivateCode']);
        $stmt->bindStrValue('commonShohinCode', $criteria['commonShohinCode']);
        //DELETE実行
        $stmt->executeSql();
    }

    /**
     * 画像登録更新日の項目連番取得処理。
     *
     * @return string 項目連番
     * @throws AspitDatabaseException DBエラー発生時
     */
    private function selectImageUpdateDate(): string
    {
        //SQL構築
        $sql = <<<SQL
SELECT [項目連番]
 FROM [M_FDBﾏｽﾀ項目名管理]
 WHERE [項目名] = '画像登録更新日'
 AND ﾏｽﾀ識別CD = 3
SQL;
        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        //１行の全項目取得
        try {
            $data = $stmt->selectFirstData();
        } catch (AspitNoRecordException $e) {
            //あり得ない
            throw new AspitDatabaseUnexpectedException();
        }
        return $data;
    }

    /**
     * 画像登録更新日、画像区分の取得処理
     *
     * @return array WM_FDB画像情報のデータリスト
     * @throws AspitDatabaseException DBエラー発生時
     */
    private function selectImageWorkTableUpdateDate(array $requestData): array
    {
        //SQL構築
        $sql = <<<SQL
SELECT
 ISNULL([画像登録更新日], '') AS 登録更新日
 ,[画像区分]
 FROM [WM_FDB画像情報]
 WHERE [作成日時] = :createDateTime
 AND [AspitID] = :aspitId
 AND [業者CD] = :gyoshaCode
 AND [メーカーコード] = :makerCode
 AND [メーカープライベートコード] = :makerPrivateCode
 AND [共通商品コード] = :commonShohinCode
SQL;
        switch ($this->getAspitSession()->workUserType()) {
            case UserType::SHIIRE:
                $code = $requestData['gyoshaCode'];
                break;
            case UserType::MAKER:
                $code = '0';
                break;
            default:
                $code = $requestData['kigyoCode'];
                break;
        }
        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindStrValue('createDateTime', $requestData['createDateTime']);
        $stmt->bindStrValue('aspitId', $this->getAspitID());
        $stmt->bindIntValue('gyoshaCode', $code);
        $stmt->bindStrValue('makerCode', $requestData['makerCode']);
        $stmt->bindStrValue('makerPrivateCode', $requestData['makerPrivateCode']);
        $stmt->bindStrValue('commonShohinCode', $requestData['commonShohinCode']);
        return $stmt->selectArrayData();
    }

    //endregion

    //region 登録機能での利用を想定したメソッド
    /**
     * [M_FDB商品情報_商品基本他]の排他ロック処理
     *
     * @param string $tableType テーブル区分
     * @param array  $criteria  抽出条件
     * @throws AspitDatabaseException DBエラー発生時
     */
    public function lockFdbTable(string $tableType, array $criteria)
    {
        $tableName = $this->getReplacedTableName($tableType, 'M_FDB商品情報_商品基本他');

        $parameterInfoList = new ParameterInfoList();
        //SQL構築
        $sql = 'SELECT *';
        $sql .= " FROM [$tableName] WITH(ROWLOCK, UPDLOCK)";

        //・参照テーブル毎の絞り込み条件
        switch ($tableType) {
            case self::FDB_TABLE_TYPE_SHONIN: //M_FDBxxx_承認前
                $sql .= " WHERE [承認依頼ID] = :__approvedRequestId__";
                $sql .= " AND [業者CD] = :__gyoshaCode__";
                $parameterInfoList->addIntValue("__approvedRequestId__", $criteria['approvedRequestId']);
                $parameterInfoList->addIntValue("__gyoshaCode__", $criteria['gyoshaCode']);
                break;
            case self::FDB_TABLE_TYPE_KIGYO: //M_FDBxxx_企業
                $sql .= " WHERE [企業CD] = :__kigyoCode__";
                $parameterInfoList->addIntValue("__kigyoCode__", $criteria['kigyoCode']);
                break;
            default: //M_FDBxxx
                $sql .= " WHERE [業者CD] = :__gyoshaCode__";
                $parameterInfoList->addIntValue("__gyoshaCode__", $criteria['gyoshaCode']);
                break;
        }
        $sql .= " AND [メーカーコード] = :__makerCode__";
        $sql .= " AND [メーカープライベートコード] = :__makerPrivateCode__";
        $sql .= " AND [共通商品コード] = :__commonShohinCode__";
        $parameterInfoList->addStrValue("__makerCode__", $criteria['makerCode']);
        $parameterInfoList->addStrValue("__makerPrivateCode__", $criteria['makerPrivateCode']);
        $parameterInfoList->addStrValue("__commonShohinCode__", $criteria['commonShohinCode']);
        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindParameterInfoList($parameterInfoList);
        $stmt->selectExistData();
    }

    /**
     * FDB情報マスタのレコード一括更新処理。
     *
     * @param array  $requestData    画面からのリクエストデータ
     * @param array  $primaryKeys    主キー（業者CD, メーカーコード, プライベートコード, 共通商品コード）
     * @param array  $makerInfo      メーカー情報
     * @param string $updateDateTime 更新日時
     * @return array [登録件数, 承認依頼ID]
     * @throws AspitDatabaseException DBエラー発生時
     */
    public function updateRecordsByWork(array $requestData, array $primaryKeys, array $makerInfo, string $updateDateTime): array
    {
        $aspitSession = $this->getAspitSession();
        $createDateTime = $requestData['createDateTime'];

        //却下される承認依頼ID
        $latestId = '0';
        $unapprovedCriteria = [];
        if ($requestData['isUpdate']) {
            //・最新の承認依頼IDを取得
            $latestId = $this->selectLatestApprovedRequestId($requestData);
            if ($latestId > '0') {
                $unapprovedCriteria = $primaryKeys + ['approvedRequestId' => $latestId];
            }
        }

        //登録先：企業 or 通常
        if ($requestData['kigyoCode'] > '0') {
            $toTableType = self::FDB_TABLE_TYPE_KIGYO;
            $toCriteria = $primaryKeys + ['kigyoCode' => $requestData['kigyoCode']];
        } else {
            $toTableType = self::FDB_TABLE_TYPE_MAIN;
            $toCriteria = $primaryKeys;
        }
        //１．マスタの排他ロック（承認依頼しない場合に、企業 or 通常 テーブル更新がある）
        if ($requestData['isUpdate'] && $requestData['shoninRouteCode'] === '0') {
            $this->lockFdbTable($toTableType, $toCriteria);
        }
        //２．承認前の排他ロック（既に承認依頼されている場合、承認前テーブル削除がある）
        if ($latestId > '0') {
            $this->lockFdbTable(self::FDB_TABLE_TYPE_SHONIN, $unapprovedCriteria);
        }

        // '-------------------------------------------
        // ' 承認依頼～FDB情報の登録
        // '-------------------------------------------
        //・商品の更新時、既に承認依頼されている分を却下する
        if ($requestData['isUpdate'] && $latestId > '0') {
            $this->updateFdbShohinHistoryByAutoReject($unapprovedCriteria, $updateDateTime);
        }

        //・承認依頼の登録（承認ルートを選択した場合）
        $approvedRequestId = '0';
        if ($requestData['shoninRouteCode'] > '0') {
            //・M_FDB商品情報_承認依頼の登録
            $approvedRequestId = $this->insertFdbShoninRequest($primaryKeys, $requestData['shoninRouteCode']);
            //・M_FDB商品情報_承認履歴の登録（０段階）
            $this->insertFdbShoninHistoryAsNew((int)$approvedRequestId, boolval($requestData['isUpdate']), $updateDateTime);
            //・M_FDB商品情報_承認履歴の登録（１次承認）
            $this->insertFdbShoninHistory((int)$approvedRequestId);
        }

        // '-------------------------------------------
        // ' FDB情報の登録
        // '-------------------------------------------
        //参照元：WM
        $fromTableType = self::FDB_TABLE_TYPE_WORK;
        $fromCriteria = $primaryKeys + [
                'createDateTime' => $createDateTime,
                'aspitId'        => $this->getAspitID(),
            ];
        //登録先：承認前 or 企業 or 通常
        // （排他ロック時に取得したものを流用しつつ上書き）
        if ($requestData['shoninRouteCode'] > '0') {
            $toTableType = self::FDB_TABLE_TYPE_SHONIN;
        }
        $toCriteria += [
            'approvedRequestId' => $approvedRequestId,
            'userId'            => $makerInfo['関連ﾕｰｻﾞID'] ?: $aspitSession->logonUserId(),
            'createDateTime'    => $updateDateTime,
        ];

        //履歴テーブル登録
        $this->insertFdbDataHistory($fromTableType, $fromCriteria, $toTableType, $toCriteria);

        //・FDB情報を複写
        $count = $this->updateFdbInfoAsCopy($fromTableType, $fromCriteria, $toTableType, $toCriteria);
        //・WM_FDB商品情報登録の削除
        $this->deleteWMShohinInfoEntry($fromCriteria);

        //・M_FDB商品関連_企業の登録
        $this->mergeFdbRelationInfoKigyo($requestData, $toTableType, $toCriteria);

        //・一時保存情報を削除
        $this->deleteTMPFdbInfo($createDateTime);

        //・ASPITメーカーCDを更新
        $this->updateAspitMakerCode($toTableType, $toCriteria);

        //・公開設定を更新
        if ($requestData['isMaker']) {
            if ($toTableType === self::FDB_TABLE_TYPE_KIGYO) {
                $toTableType = self::FDB_TABLE_TYPE_MAIN;
            }
            //・抽出用仕入先CD、ASPITメーカーCD
            $shiiresakiCode = $aspitSession->workUserType() === UserType::MAKER ? '0' : $aspitSession->workComCode();
            $aspitMakerCode = $aspitSession->workUserType() === UserType::MAKER ? $aspitSession->workComCode() : '0';
            $fromCriteria['shiiresakiCode'] = $shiiresakiCode;
            $fromCriteria['aspitMakerCode'] = $aspitMakerCode;
            $toCriteria['shiiresakiCode'] = $shiiresakiCode;
            $toCriteria['aspitMakerCode'] = $aspitMakerCode;

            //・公開設定の履歴テーブル登録
            $this->insertFdbPublishHistory($fromTableType, $fromCriteria, $toTableType, $toCriteria);

            //・公開設定を複写
            $count += $this->updateFdbPublishSettingAsCopy($fromTableType, $fromCriteria, $toTableType, $toCriteria);
            $count += $this->updateFdbMakerEntryInAsCopy($fromTableType, $fromCriteria, $toTableType, $toCriteria);
        }

        return [$count, $approvedRequestId];
    }

    /**
     * 参照元から登録先へ複写するFDB情報の一括レコード更新処理。
     *
     * @param string $fromTableType 参照元テーブル区分
     * @param array  $fromCriteria  参照元抽出条件
     * @param string $toTableType   登録先テーブル区分
     * @param array  $toCriteria    登録先抽出条件
     * @return int 登録件数
     * @throws AspitDatabaseException DBエラー発生時
     */
    private function updateFdbInfoAsCopy(string $fromTableType, array $fromCriteria, string $toTableType, array $toCriteria): int
    {
        $count = 0;
        //・[M_FDBﾏｽﾀ項目名管理]に存在するテーブル
        $count += $this->updateFdbDataAsCopy(MasterKeyCode::SHOHIN, $fromTableType, $fromCriteria, $toTableType, $toCriteria);
        $count += $this->updateFdbDataAsCopy(MasterKeyCode::ITF, $fromTableType, $fromCriteria, $toTableType, $toCriteria);
        $count += $this->updateFdbDataAsCopy(MasterKeyCode::UCHIWAKE, $fromTableType, $fromCriteria, $toTableType, $toCriteria);
        $count += $this->updateFdbDataAsCopy(MasterKeyCode::IMAGE, $fromTableType, $fromCriteria, $toTableType, $toCriteria);

        //・以下個別
        $count += $this->updateFdbDataPerTableAsCopy('M_FDBASPIT添付ファイル', [], $fromTableType, $fromCriteria, $toTableType, $toCriteria);
        return $count;
    }

    /**
     * FDB情報のレコード複写処理。
     *
     * @param string $masterKeyCode ﾏｽﾀ識別CD（0:商品情報、1:ITF、2:内訳、3:画像）
     * @param string $fromTableType 参照元テーブル区分
     * @param array  $fromCriteria  参照元抽出条件
     * @param string $toTableType   登録先テーブル区分
     * @param array  $toCriteria    登録先抽出条件
     * @return int
     * @throws AspitDatabaseException DBエラー発生時
     */
    private function updateFdbDataAsCopy(string $masterKeyCode, string $fromTableType, array $fromCriteria, string $toTableType, array $toCriteria): int
    {
        //・[M_FDBﾏｽﾀ項目名管理]を取得（メーカーコード,メーカープライベートコード,共通商品コード以外）
        if ($masterKeyCode === MasterKeyCode::ITF) {
            $exclude = [3, 4, 5];
        } else {
            $exclude = [2, 3, 4];
        }
        $fdbColumnList = $this->selectFdbColumnListAsTableName($masterKeyCode, $exclude);
        $tableNameList = array_unique(array_map(function ($item) {
            return $item['登録ﾃｰﾌﾞﾙ名'];
        }, $fdbColumnList));

        $count = 0;
        foreach ($tableNameList as $tableName) {
            $columnList = array_filter($fdbColumnList, function (array $item) use ($tableName) {
                return $item['登録ﾃｰﾌﾞﾙ名'] === $tableName;
            });

            $selectList = array_map(function (array $item) {
                return "[{$item['項目名']}]";
            }, $columnList);

            //複写処理
            $count += $this->updateFdbDataPerTableAsCopy($tableName, $selectList, $fromTableType, $fromCriteria, $toTableType, $toCriteria);
        }

        return $count;
    }

    /**
     * 参照元から登録先へ複写するFDB情報テーブルのレコード登録処理。
     *
     * @param string $tableName     テーブル名
     * @param array  $selectList    複写対象カラムリスト
     * @param string $fromTableType 参照元テーブル区分
     * @param array  $fromCriteria  参照元抽出条件
     * @param string $toTableType   登録先テーブル区分
     * @param array  $toCriteria    登録先抽出条件
     * @return int
     * @throws AspitDatabaseException DBエラー発生時
     */
    private function updateFdbDataPerTableAsCopy(string $tableName, array $selectList, string $fromTableType, array $fromCriteria, string $toTableType, array $toCriteria): int
    {
        //・事前削除
        //参照先がWMの場合、WMを削除する。
        //登録元がWMの場合、WMの削除はしない。（事前削除してしまうと参照元が無くなるため）
        if ($toTableType === self::FDB_TABLE_TYPE_WORK) {
            if ($fromTableType !== self::FDB_TABLE_TYPE_WORK) {
                $this->deleteWorkFdbDataPerTable($tableName, $toCriteria);
            }
        } else {
            $this->deleteFdbDataPerTable($tableName, $toTableType, $toCriteria);
        }

        //・テーブル登録
        $parameterInfoList = new ParameterInfoList();
        //SELECT句用
        //-- 登録先に影響しないキー項目を追加
        $selectList = array_merge($selectList, [
            '[メーカーコード]',
            '[メーカープライベートコード]',
            '[共通商品コード]',
        ]);
        //-- [M_FDBﾏｽﾀ項目名管理]に無い項目を追加
        $selectList = array_merge($selectList, $this->getColumnNameListNotInTable($tableName, $fromTableType, $toTableType, false));

        //-- 更新情報の項目（ワーク登録時、更新日付は参照元から取得）
        $toSelectList = array_merge($selectList, [
            '[ﾕｰｻﾞID]',
            '[更新日付]',
        ]);
        // ↑↓ 項目が一致する事
        $fromSelectList = array_merge($selectList, [
            ':userId',
            $toTableType !== self::FDB_TABLE_TYPE_WORK ? ':updateDateTime' : '[更新日付]',
        ]);
        $parameterInfoList->addStrValue('userId', $toCriteria['userId']);
        if ($toTableType !== self::FDB_TABLE_TYPE_WORK) {
            $parameterInfoList->addStrValue('updateDateTime', $toCriteria['createDateTime']);
        }

        //-- 登録先テーブルにより項目を変更
        switch ($toTableType) {
            case self::FDB_TABLE_TYPE_WORK: //WM_xxx に登録
                $toSelectList = array_merge($toSelectList, [
                    '[作成日時]',
                    '[AspitId]',
                    '[業者CD]',
                ]);
                // ↑↓ 項目が一致する事
                $fromSelectList = array_merge($fromSelectList, [
                    ':createDateTime',
                    ':aspitId',
                    ':gyoshaCode',
                ]);
                $parameterInfoList->addStrValue('createDateTime', $toCriteria['createDateTime']);
                $parameterInfoList->addStrValue('aspitId', $toCriteria['aspitId']);
                $parameterInfoList->addIntValue('gyoshaCode', $toCriteria['gyoshaCode']);
                break;
            case self::FDB_TABLE_TYPE_TEMP: //TMP_xxx に登録
                $toSelectList = array_merge($toSelectList, [
                    '[作成日時]',
                    '[業者CD]',
                    '[企業CD]',
                ]);
                // ↑↓ 項目が一致する事
                $fromSelectList = array_merge($fromSelectList, [
                    ':createDateTime',
                    ':gyoshaCode',
                    ':kigyoCode',
                ]);
                $parameterInfoList->addStrValue('createDateTime', $toCriteria['createDateTime']);
                $parameterInfoList->addIntValue('gyoshaCode', $toCriteria['gyoshaCode']);
                $parameterInfoList->addIntValue('kigyoCode', $toCriteria['kigyoCode']);
                break;
            case self::FDB_TABLE_TYPE_SHONIN: //M_xxx_承認前 に登録
                $toSelectList = array_merge($toSelectList, [
                    '[承認依頼ID]',
                    '[業者CD]',
                ]);
                // ↑↓ 項目が一致する事
                $fromSelectList = array_merge($fromSelectList, [
                    ':approvedRequestId',
                    ':gyoshaCode',
                ]);
                $parameterInfoList->addIntValue('approvedRequestId', $toCriteria['approvedRequestId']);
                $parameterInfoList->addIntValue('gyoshaCode', $toCriteria['gyoshaCode']);
                break;
            case self::FDB_TABLE_TYPE_KIGYO: //M_xxx_企業 に登録
                $toSelectList = array_merge($toSelectList, [
                    '[企業CD]',
                ]);
                // ↑↓ 項目が一致する事
                $fromSelectList = array_merge($fromSelectList, [
                    $fromTableType === self::FDB_TABLE_TYPE_KIGYO ? '[企業CD]' : '[業者CD]',
                ]);
                break;
            default: //M_xxx に登録
                $toSelectList = array_merge($toSelectList, [
                    '[業者CD]',
                ]);
                // ↑↓ 項目が一致する事
                $fromSelectList = array_merge($fromSelectList, [
                    $fromTableType === self::FDB_TABLE_TYPE_KIGYO ? '[企業CD]' : '[業者CD]',
                ]);
                break;
        }

        //SQL構築
        $toTableName = $this->getReplacedTableName($toTableType, $tableName);
        $sql = 'INSERT INTO' . " [$toTableName] ";
        $sql .= ' ( ' . implode(',', $toSelectList) . ' )';
        $sql .= $this->getFdbDataSubQuery('', $fromTableType, $tableName, $fromSelectList);

        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $this->bindFdbDataValue($stmt, '', $fromTableType, $fromCriteria);
        $stmt->bindParameterInfoList($parameterInfoList);
        //INSERT実行
        $count = $stmt->executeSql();

        //・事後削除
        //参照元がWMの場合、WMを削除する。
        //登録先がWMの場合、参照元(WM以外)の削除はしない。
        if ($fromTableType === self::FDB_TABLE_TYPE_WORK) {
            $this->deleteWorkFdbDataPerTable($tableName, $fromCriteria);
        } else {
            if ($toTableType !== self::FDB_TABLE_TYPE_WORK) {
                $this->deleteFdbDataPerTable($tableName, $fromTableType, $fromCriteria);
            }
        }

        return $count;
    }

    /**
     * 参照元から登録先へ複写するFDB公開商品設定のレコード更新処理。
     *
     * @param string $fromTableType 参照元テーブル区分
     * @param array  $fromCriteria  参照元抽出条件
     * @param string $toTableType   登録先テーブル区分
     * @param array  $toCriteria    登録先抽出条件
     * @param string $userType      利用者区分
     * @return int
     * @throws AspitDatabaseException DBエラー発生時
     */
    private function updateFdbPublishSettingAsCopy(string $fromTableType, array $fromCriteria, string $toTableType, array $toCriteria, string $userType = ''): int
    {
        if (!$this->notEmpty($userType)) {
            $userType = $this->getAspitSession()->workUserType();
        }
        $isMakerLogin = $userType === UserType::MAKER;

        //・事前削除
        //参照先がWMの場合、WMを削除する。
        //登録元がWMの場合、WMの削除はしない。（事前削除してしまうと参照元が無くなるため）
        if ($toTableType === self::FDB_TABLE_TYPE_WORK) {
            if ($fromTableType !== self::FDB_TABLE_TYPE_WORK) {
                $this->deleteWorkFdbDataPerTable('M_FDB公開商品設定', $toCriteria);
            }
        } else {
            $this->deleteFdbPublishSetting($toTableType, $toCriteria);
        }

        //・テーブル登録
        $parameterInfoList = new ParameterInfoList();
        //SELECT句用
        $selectList = [
            '[仕入先CD]',
            '[企業CD]',
            '[業者CD]',
            '[メーカーコード]',
            '[メーカープライベートコード]',
            '[共通商品コード]',
            '[品質非公開ﾌﾗｸﾞ]',
            '[価格非公開ﾌﾗｸﾞ]',
        ];

        //-- 更新情報の項目（ワーク登録時、更新日付は参照元から取得）
        $toSelectList = array_merge($selectList, [
            '[ﾕｰｻﾞID]',
            '[更新日付]',
        ]);
        // ↑↓ 項目が一致する事
        $fromSelectList = array_merge($selectList, [
            ':userId',
            $toTableType !== self::FDB_TABLE_TYPE_WORK ? ':updateDateTime' : '[更新日付]',
        ]);
        $parameterInfoList->addStrValue('userId', $toCriteria['userId']);
        if ($toTableType !== self::FDB_TABLE_TYPE_WORK) {
            $parameterInfoList->addStrValue('updateDateTime', $toCriteria['createDateTime']);
        }

        //-- 登録先テーブルにより項目を変更
        switch ($toTableType) {
            case self::FDB_TABLE_TYPE_WORK: //WM_xxx に登録
                $toSelectList = array_merge($toSelectList, [
                    '[作成日時]',
                    '[AspitId]',
                ]);
                // ↑↓ 項目が一致する事
                $fromSelectList = array_merge($fromSelectList, [
                    ':createDateTime',
                    ':aspitId',
                ]);
                $parameterInfoList->addStrValue('createDateTime', $toCriteria['createDateTime']);
                $parameterInfoList->addStrValue('aspitId', $toCriteria['aspitId']);
                break;
            case self::FDB_TABLE_TYPE_TEMP: //TMP_xxx に登録
                $toSelectList = array_merge($toSelectList, [
                    '[作成日時]',
                ]);
                // ↑↓ 項目が一致する事
                $fromSelectList = array_merge($fromSelectList, [
                    ':createDateTime',
                ]);
                $parameterInfoList->addStrValue('createDateTime', $toCriteria['createDateTime']);
                break;
            case self::FDB_TABLE_TYPE_SHONIN: //M_xxx_承認前 に登録
                $toSelectList = array_merge($toSelectList, [
                    '[承認依頼ID]',
                ]);
                // ↑↓ 項目が一致する事
                $fromSelectList = array_merge($fromSelectList, [
                    ':approvedRequestId',
                ]);
                $parameterInfoList->addIntValue('approvedRequestId', $toCriteria['approvedRequestId']);
                break;
            default: //M_xxx に登録
                break;
        }

        $toTableName = $this->getReplacedTableName($toTableType, 'M_FDB公開商品設定');
        $fromTableName = $this->getReplacedTableName($fromTableType, 'M_FDB公開商品設定');
        //SQL構築
        $sql = 'INSERT INTO' . " [$toTableName] ";
        $sql .= ' (' . implode(',', $toSelectList) . ')';
        $sql .= ' SELECT ' . implode(',', $fromSelectList);
        $sql .= " FROM [$fromTableName]";
        //WHERE句
        switch ($fromTableType) {
            case self::FDB_TABLE_TYPE_WORK:
                $sql .= ' WHERE [作成日時] = :__createDateTime__';
                $sql .= ' AND [AspitID] = :__aspitId__';
                $parameterInfoList->addStrValue('__createDateTime__', $fromCriteria['createDateTime']);
                $parameterInfoList->addStrValue('__aspitId__', $fromCriteria['aspitId']);
                break;
            case self::FDB_TABLE_TYPE_TEMP:
                $sql .= ' WHERE [作成日時] = :__createDateTime__';
                $sql .= ' AND [仕入先CD] = :__shiiresakiCode__';
                if ($isMakerLogin) {
                    $sql .= ' AND [企業CD] = 0';
                }
                $sql .= ' AND [業者CD] = :__gyoshaCode__';
                $sql .= ' AND [メーカーコード] = :__makerCode__';
                $sql .= ' AND [メーカープライベートコード] = :__makerPrivateCode__';
                $sql .= ' AND [共通商品コード] = :__commonShohinCode__';
                $parameterInfoList->addStrValue('__createDateTime__', $fromCriteria['createDateTime']);
                $parameterInfoList->addIntValue('__shiiresakiCode__', $fromCriteria['shiiresakiCode']);
                $parameterInfoList->addIntValue('__gyoshaCode__', $fromCriteria['gyoshaCode']);
                $parameterInfoList->addStrValue('__makerCode__', $fromCriteria['makerCode']);
                $parameterInfoList->addStrValue('__makerPrivateCode__', $fromCriteria['makerPrivateCode']);
                $parameterInfoList->addStrValue('__commonShohinCode__', $fromCriteria['commonShohinCode']);
                break;
            case self::FDB_TABLE_TYPE_SHONIN: //M_xxx_承認前 に登録
                $sql .= ' WHERE [承認依頼ID] = :__approvedRequestId__';
                $parameterInfoList->addIntValue('__approvedRequestId__', $fromCriteria['approvedRequestId']);
                break;
            default:
                $sql .= ' WHERE [仕入先CD] = :__shiiresakiCode__';
                if ($isMakerLogin) {
                    $sql .= ' AND [企業CD] = 0';
                }
                $sql .= ' AND [業者CD] = :__gyoshaCode__';
                $sql .= ' AND [メーカーコード] = :__makerCode__';
                $sql .= ' AND [メーカープライベートコード] = :__makerPrivateCode__';
                $sql .= ' AND [共通商品コード] = :__commonShohinCode__';
                $parameterInfoList->addIntValue('__shiiresakiCode__', $fromCriteria['shiiresakiCode']);
                $parameterInfoList->addIntValue('__gyoshaCode__', $fromCriteria['gyoshaCode']);
                $parameterInfoList->addStrValue('__makerCode__', $fromCriteria['makerCode']);
                $parameterInfoList->addStrValue('__makerPrivateCode__', $fromCriteria['makerPrivateCode']);
                $parameterInfoList->addStrValue('__commonShohinCode__', $fromCriteria['commonShohinCode']);
                break;
        }
        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindParameterInfoList($parameterInfoList);
        //INSERT実行
        $count = $stmt->executeSql();

        //・事後削除
        //参照元がWMの場合、WMを削除する。
        //登録先がWMの場合、参照元(WM以外)の削除はしない。
        if ($fromTableType === self::FDB_TABLE_TYPE_WORK) {
            $this->deleteWorkFdbDataPerTable('M_FDB公開商品設定', $fromCriteria);
        } else {
            if ($toTableType !== self::FDB_TABLE_TYPE_WORK) {
                $this->deleteFdbPublishSetting($fromTableType, $fromCriteria);
            }
        }

        return $count;
    }

    /**
     * 参照元から登録先へ複写するFDBﾒｰｶｰ登録商品_INのレコード更新処理。
     *
     * @param string $fromTableType 参照元テーブル区分
     * @param array  $fromCriteria  参照元抽出条件
     * @param string $toTableType   登録先テーブル区分
     * @param array  $toCriteria    登録先抽出条件
     * @return int
     * @throws AspitDatabaseException DBエラー発生時
     */
    private function updateFdbMakerEntryInAsCopy(string $fromTableType, array $fromCriteria, string $toTableType, array $toCriteria): int
    {
        //・事前削除
        //参照先がWMの場合、WMを削除する。
        //登録元がWMの場合、WMの削除はしない。（事前削除してしまうと参照元が無くなるため）
        if ($toTableType === self::FDB_TABLE_TYPE_WORK) {
            if ($fromTableType !== self::FDB_TABLE_TYPE_WORK) {
                $this->deleteWorkFdbDataPerTable('M_FDBﾒｰｶｰ登録商品_IN', $toCriteria);
            }
        } else {
            $this->deleteFdbMakerEntryIn($toTableType, $toCriteria);
        }

        //・テーブル登録
        $parameterInfoList = new ParameterInfoList();
        //SELECT句用
        $selectList = [
            '[ASPITﾒｰｶｰCD]',
            '[メーカーコード]',
            '[メーカープライベートコード]',
            '[共通商品コード]',
            '[指定業者CD]',
            '[非公開ﾌﾗｸﾞ]',
            '[FDB取込ﾌﾗｸﾞ]',
            '[品質非公開ﾌﾗｸﾞ]',
            '[価格非公開ﾌﾗｸﾞ]',
        ];

        //-- 更新情報の項目（ワーク登録時、更新日付は参照元から取得）
        $toSelectList = array_merge($selectList, [
            '[ﾕｰｻﾞID]',
            '[更新日付]',
        ]);
        // ↑↓ 項目が一致する事
        $fromSelectList = array_merge($selectList, [
            ':userId',
            $toTableType !== self::FDB_TABLE_TYPE_WORK ? ':updateDateTime' : '[更新日付]',
        ]);
        $parameterInfoList->addStrValue('userId', $toCriteria['userId']);
        if ($toTableType !== self::FDB_TABLE_TYPE_WORK) {
            $parameterInfoList->addStrValue('updateDateTime', $toCriteria['createDateTime']);
        }

        //-- 登録先テーブルにより項目を変更
        switch ($toTableType) {
            case self::FDB_TABLE_TYPE_WORK: //WM_xxx に登録
                $toSelectList = array_merge($toSelectList, [
                    '[作成日時]',
                    '[AspitId]',
                ]);
                // ↑↓ 項目が一致する事
                $fromSelectList = array_merge($fromSelectList, [
                    ':createDateTime',
                    ':aspitId',
                ]);
                $parameterInfoList->addStrValue('createDateTime', $toCriteria['createDateTime']);
                $parameterInfoList->addStrValue('aspitId', $toCriteria['aspitId']);
                break;
            case self::FDB_TABLE_TYPE_TEMP: //TMP_xxx に登録
                $toSelectList = array_merge($toSelectList, [
                    '[作成日時]',
                ]);
                // ↑↓ 項目が一致する事
                $fromSelectList = array_merge($fromSelectList, [
                    ':createDateTime',
                ]);
                $parameterInfoList->addStrValue('createDateTime', $toCriteria['createDateTime']);
                break;
            case self::FDB_TABLE_TYPE_SHONIN: //M_xxx_承認前 に登録
                $toSelectList = array_merge($toSelectList, [
                    '[承認依頼ID]',
                ]);
                // ↑↓ 項目が一致する事
                $fromSelectList = array_merge($fromSelectList, [
                    ':approvedRequestId',
                ]);
                $parameterInfoList->addIntValue('approvedRequestId', $toCriteria['approvedRequestId']);
                break;
            default: //M_xxx に登録
                break;
        }

        $toTableName = $this->getReplacedTableName($toTableType, 'M_FDBﾒｰｶｰ登録商品_IN');
        $fromTableName = $this->getReplacedTableName($fromTableType, 'M_FDBﾒｰｶｰ登録商品_IN');
        //SQL構築
        $sql = 'INSERT INTO' . " [$toTableName] ";
        $sql .= ' (' . implode(',', $toSelectList) . ')';
        $sql .= ' SELECT ' . implode(',', $fromSelectList);
        $sql .= " FROM [$fromTableName]";
        //WHERE句
        switch ($fromTableType) {
            case self::FDB_TABLE_TYPE_WORK:
                $sql .= ' WHERE [作成日時] = :__createDateTime__';
                $sql .= ' AND [AspitID] = :__aspitId__';
                $parameterInfoList->addStrValue('__createDateTime__', $fromCriteria['createDateTime']);
                $parameterInfoList->addStrValue('__aspitId__', $fromCriteria['aspitId']);
                break;
            case self::FDB_TABLE_TYPE_TEMP:
                $sql .= ' WHERE [作成日時] = :__createDateTime__';
                $sql .= ' AND [ASPITﾒｰｶｰCD] = :__aspitMakerCode__';
                $sql .= ' AND [メーカーコード] = :__makerCode__';
                $sql .= ' AND [メーカープライベートコード] = :__makerPrivateCode__';
                $sql .= ' AND [共通商品コード] = :__commonShohinCode__';
                $parameterInfoList->addStrValue('__createDateTime__', $fromCriteria['createDateTime']);
                $parameterInfoList->addIntValue('__aspitMakerCode__', $fromCriteria['aspitMakerCode']);
                $parameterInfoList->addStrValue('__makerCode__', $fromCriteria['makerCode']);
                $parameterInfoList->addStrValue('__makerPrivateCode__', $fromCriteria['makerPrivateCode']);
                $parameterInfoList->addStrValue('__commonShohinCode__', $fromCriteria['commonShohinCode']);
                break;
            case self::FDB_TABLE_TYPE_SHONIN: //M_xxx_承認前 に登録
                $sql .= ' WHERE [承認依頼ID] = :__approvedRequestId__';
                $parameterInfoList->addIntValue('__approvedRequestId__', $fromCriteria['approvedRequestId']);
                break;
            default:
                $sql .= ' WHERE [ASPITﾒｰｶｰCD] = :__aspitMakerCode__';
                $sql .= ' AND [メーカーコード] = :__makerCode__';
                $sql .= ' AND [メーカープライベートコード] = :__makerPrivateCode__';
                $sql .= ' AND [共通商品コード] = :__commonShohinCode__';
                $parameterInfoList->addIntValue('__aspitMakerCode__', $fromCriteria['aspitMakerCode']);
                $parameterInfoList->addStrValue('__makerCode__', $fromCriteria['makerCode']);
                $parameterInfoList->addStrValue('__makerPrivateCode__', $fromCriteria['makerPrivateCode']);
                $parameterInfoList->addStrValue('__commonShohinCode__', $fromCriteria['commonShohinCode']);
                break;
        }

        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindParameterInfoList($parameterInfoList);
        //INSERT実行
        $count = $stmt->executeSql();

        //・事後削除
        //参照元がWMの場合、WMを削除する。
        //登録先がWMの場合、参照元(WM以外)の削除はしない。
        if ($fromTableType === self::FDB_TABLE_TYPE_WORK) {
            $this->deleteWorkFdbDataPerTable('M_FDBﾒｰｶｰ登録商品_IN', $fromCriteria);
        } else {
            if ($toTableType !== self::FDB_TABLE_TYPE_WORK) {
                $this->deleteFdbMakerEntryIn($fromTableType, $fromCriteria);
            }
        }

        return $count;
    }

    /**
     * FDB情報の履歴テーブル登録処理。
     *
     * @param string $fromTableType 参照元テーブル区分
     * @param array  $fromCriteria  参照元抽出条件
     * @param string $mainTableType マスタテーブル区分
     * @param array  $mainCriteria  マスタ抽出条件
     * @throws AspitDatabaseException DBエラー発生時
     */
    private function insertFdbDataHistory(string $fromTableType, array $fromCriteria, string $mainTableType, array $mainCriteria)
    {
        //・登録先がマスタでない場合、履歴は登録しない
        if ($mainTableType !== self::FDB_TABLE_TYPE_MAIN && $mainTableType !== self::FDB_TABLE_TYPE_KIGYO) {
            return;
        }

        //・履歴保持件数を取得
        //SQL構築
        $sql = <<<SQL
SELECT [履歴件数]
FROM [M_FDBｺﾝﾄﾛｰﾙ] WITH(NOLOCK)
WHERE [Rec_Key] = 1
SQL;
        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        //単一項目取得
        try {
            $keepCount = (int)$stmt->selectFirstData();
        } catch (AspitNoRecordException $e) {
            //あり得ない
            throw new AspitDatabaseUnexpectedException();
        }

        /**
         * 履歴テーブルの削除
         * ・変更日付の降順を履歴件数分残して削除する。
         * ・M_履歴_FDB商品情報, M_履歴_FDBITF情報, M_履歴_FDB内訳情報, M_履歴_FDB画像情報 用。
         *
         * @param string $tableName 履歴テーブル名
         * @throws AspitDatabaseException DBエラー発生時
         * @private
         */
        $deleteHistory = function (string $tableName) use ($mainTableType, $mainCriteria, $keepCount) {
            $sql = /** @lang text */
                <<<SQL
DELETE FROM [$tableName]
 WHERE [業者CD] = :comCode_1
 AND [メーカーコード] = :makerCode_1
 AND [メーカープライベートコード] = :makerPrivateCode_1
 AND [共通商品コード] = :commonShohinCode_1
 AND [変更日付] NOT IN (
  SELECT :updateDateTime_1 AS [変更日付]
  UNION
  SELECT DISTINCT TOP (:keepCount) [変更日付]
  FROM [M_履歴_FDB商品情報_商品基本他]
  WHERE [業者CD] = :comCode_2
  AND [メーカーコード] = :makerCode_2
  AND [メーカープライベートコード] = :makerPrivateCode_2
  AND [共通商品コード] = :commonShohinCode_2
  AND [変更日付] <> :updateDateTime_2
  ORDER BY [変更日付] DESC
 )
SQL;
            if ($mainTableType === self::FDB_TABLE_TYPE_KIGYO) {
                $sql = str_replace('[M_履歴_FDB商品情報_商品基本他]', '[M_履歴_FDB商品情報_商品基本他_企業]', $sql);
                $sql = str_replace('[業者CD]', '[企業CD]', $sql);
            }
            //プリペアドステートメント
            $stmt = $this->prepare($sql);
            $stmt->bindIntValue('keepCount', $keepCount - 1);
            $stmt->bindIntValue('comCode_1', $mainTableType === self::FDB_TABLE_TYPE_KIGYO ? $mainCriteria['kigyoCode'] : $mainCriteria['gyoshaCode']);
            $stmt->bindStrValue('makerCode_1', $mainCriteria['makerCode']);
            $stmt->bindStrValue('makerPrivateCode_1', $mainCriteria['makerPrivateCode']);
            $stmt->bindStrValue('commonShohinCode_1', $mainCriteria['commonShohinCode']);
            $stmt->bindStrValue('updateDateTime_1', $mainCriteria['createDateTime']);
            $stmt->bindIntValue('comCode_2', $mainTableType === self::FDB_TABLE_TYPE_KIGYO ? $mainCriteria['kigyoCode'] : $mainCriteria['gyoshaCode']);
            $stmt->bindStrValue('makerCode_2', $mainCriteria['makerCode']);
            $stmt->bindStrValue('makerPrivateCode_2', $mainCriteria['makerPrivateCode']);
            $stmt->bindStrValue('commonShohinCode_2', $mainCriteria['commonShohinCode']);
            $stmt->bindStrValue('updateDateTime_2', $mainCriteria['createDateTime']);
            //DELETE実行
            $stmt->executeSql();
        };

        // '---------------------------------------------------------------------------
        // ' 履歴登録： M_履歴_FDB商品情報_xxx
        // '---------------------------------------------------------------------------
        $fdbColumnList = $this->selectFdbColumnListAsTableName(MasterKeyCode::SHOHIN, [2, 3, 4]);
        $tableNameList = array_unique(array_map(function ($item) {
            return $item['登録ﾃｰﾌﾞﾙ名'];
        }, $fdbColumnList));

        //・差異有りチェック。１テーブルでも差異があれば全テーブル履歴追加。
        $isDiff = false;
        foreach ($tableNameList as $tableName) {
            $columnList = array_filter($fdbColumnList, function (array $item) use ($tableName) {
                return $item['登録ﾃｰﾌﾞﾙ名'] === $tableName;
            });

            //SELECT句用
            $selectList = array_map(function ($item) {
                return "[{$item['項目名']}]";
            }, $columnList);

            //-- [M_FDBﾏｽﾀ項目名管理]に無い項目を追加
            $selectList = array_merge($selectList, $this->getColumnNameListNotInTable($tableName, $fromTableType, $mainTableType, false));

            //・差異有りチェック
            $isDiff = $this->selectExistFdbDataUnmatched($tableName, $selectList, $fromTableType, $fromCriteria, $mainTableType, $mainCriteria);
            if ($isDiff) {
                //１テーブルでも差異有りなら全テーブル追加
                break;
            }
        }

        if ($isDiff) {
            foreach ($tableNameList as $tableName) {
                $columnList = array_filter($fdbColumnList, function (array $item) use ($tableName) {
                    return $item['登録ﾃｰﾌﾞﾙ名'] === $tableName;
                });

                //SELECT句用
                $tempSelectList = array_map(function (array $item) {
                    return "[{$item['項目名']}]";
                }, $columnList);

                //-- [M_FDBﾏｽﾀ項目名管理]に無い項目を追加
                $selectList = array_merge($tempSelectList, $this->getColumnNameListNotInTable($tableName, $fromTableType, $mainTableType, true));
                $selectList = array_merge($selectList, [
                    $mainTableType === self::FDB_TABLE_TYPE_KIGYO ? '[企業CD]' : '[業者CD]',
                    '[メーカーコード]',
                    '[メーカープライベートコード]',
                    '[共通商品コード]',
                    '[ﾕｰｻﾞID]',
                    '[更新日付]',
                ]);

                //-- 共通項目を追加
                $toSelectList = array_merge($selectList, [
                    '[変更日付]',
                ]);
                // ↑↓ 項目が一致する事
                $mainSelectList = array_merge($selectList, [
                    ':updateDateTime AS [変更日付]',
                ]);

                //履歴テーブル名
                $toTableName = str_replace('M_', 'M_履歴_', $this->getReplacedTableName($mainTableType, $tableName));

                //SQL構築
                $sql = /** @lang text */
                    "INSERT INTO [$toTableName] (" . implode(',', $toSelectList) . ')';
                $sql .= $this->getFdbDataSubQuery('', $mainTableType, $tableName, $mainSelectList);

                //プリペアドステートメント
                $stmt = $this->prepare($sql);
                $this->bindFdbDataValue($stmt, '', $mainTableType, $mainCriteria);
                $stmt->bindStrValue('updateDateTime', $mainCriteria['createDateTime']);
                //INSERT実行
                if ($stmt->executeSql() > 0) {
                    //・履歴の保持件数を超えた分を削除
                    $deleteHistory($toTableName);
                }
            }
        }


        // '---------------------------------------------------------------------
        // ' 履歴登録： M_履歴_FDBITF情報, M_履歴_FDB内訳情報, M_履歴_FDB画像情報
        // '---------------------------------------------------------------------
        $fdbColumnList = array_merge(
            $this->selectFdbColumnListAsTableName(MasterKeyCode::ITF, [3, 4, 5])
            , $this->selectFdbColumnListAsTableName(MasterKeyCode::UCHIWAKE, [2, 3, 4])
            , $this->selectFdbColumnListAsTableName(MasterKeyCode::IMAGE, [2, 3, 4])
        );
        $tableNameList = array_unique(array_map(function ($item) {
            return $item['登録ﾃｰﾌﾞﾙ名'];
        }, $fdbColumnList));

        foreach ($tableNameList as $tableName) {
            $columnList = array_filter($fdbColumnList, function (array $item) use ($tableName) {
                return $item['登録ﾃｰﾌﾞﾙ名'] === $tableName;
            });

            //SELECT句用
            $tempSelectList = array_map(function (array $item) {
                return "[{$item['項目名']}]";
            }, $columnList);

            //-- [M_FDBﾏｽﾀ項目名管理]に無い項目を追加
            $selectList = array_merge($tempSelectList, $this->getColumnNameListNotInTable($tableName, $fromTableType, $mainTableType, true));
            $selectList = array_merge($selectList, [
                $mainTableType === self::FDB_TABLE_TYPE_KIGYO ? '[企業CD]' : '[業者CD]',
                '[メーカーコード]',
                '[メーカープライベートコード]',
                '[共通商品コード]',
                '[ﾕｰｻﾞID]',
                '[更新日付]',
            ]);

            //-- 共通項目を追加
            $toSelectList = array_merge($selectList, [
                '[変更日付]',
            ]);
            // ↑↓ 項目が一致する事
            $mainSelectList = array_merge($selectList, [
                ':updateDateTime AS [変更日付]',
            ]);

            //-- 比較用に利用するため取得項目追加
            $addList = $this->getColumnNameListNotInTable($tableName, $fromTableType, $mainTableType, false);
            $mainSelectList = array_unique(array_merge($mainSelectList, $addList));

            //比較用
            $diffColumnList = array_merge($tempSelectList, $addList);
            $diffList = array_map(function (string $column) {
                return "[参照元].$column <> [マスタ].$column";
            }, $diffColumnList);

            //履歴テーブル名
            $toTableName = str_replace('M_', 'M_履歴_', $this->getReplacedTableName($mainTableType, $tableName));

            //SQL構築
            $sql = /** @lang text */
                "INSERT INTO [$toTableName] (" . implode(',', $toSelectList) . ')';
            $sql .= ' SELECT ' . implode(',', $toSelectList);
            $sql .= ' FROM (' . $this->getFdbDataSubQuery('main', $mainTableType, $tableName, $mainSelectList) . ') AS [マスタ]';
            $sql .= ' WHERE EXISTS (';
            $sql .= '  SELECT *';
            $sql .= '  FROM (' . $this->getFdbDataSubQuery('from1', $fromTableType, $tableName) . ') AS [参照元]';
            $sql .= '  WHERE [参照元].[業者CD] = ' . ($mainTableType === self::FDB_TABLE_TYPE_KIGYO ? '[マスタ].[企業CD]' : '[マスタ].[業者CD]');
            $sql .= '  AND [参照元].[メーカーコード] = [マスタ].[メーカーコード]';
            $sql .= '  AND [参照元].[メーカープライベートコード] = [マスタ].[メーカープライベートコード]';
            $sql .= '  AND [参照元].[共通商品コード] = [マスタ].[共通商品コード]';
            switch ($tableName) {
                case 'M_FDBITF情報':
                    $sql .= ' AND [参照元].[ITFコード] = [マスタ].[ITFコード]';
                    break;
                case 'M_FDB内訳情報':
                    $sql .= ' AND [参照元].[内訳商品のメーカープライベートコード] = [マスタ].[内訳商品のメーカープライベートコード]';
                    break;
                case 'M_FDB画像情報':
                    $sql .= ' AND [参照元].[画像区分] = [マスタ].[画像区分]';
                    break;
                default:
                    break;
            }
            $sql .= '  AND (' . implode(' OR ', $diffList) . ') ';
            $sql .= ' ) OR NOT EXISTS (';
            $sql .= '  SELECT *';
            $sql .= '  FROM (' . $this->getFdbDataSubQuery('from2', $fromTableType, $tableName) . ') AS [参照元]';
            $sql .= '  WHERE [参照元].[業者CD] = ' . ($mainTableType === self::FDB_TABLE_TYPE_KIGYO ? '[マスタ].[企業CD]' : '[マスタ].[業者CD]');
            $sql .= '  AND [参照元].[メーカーコード] = [マスタ].[メーカーコード]';
            $sql .= '  AND [参照元].[メーカープライベートコード] = [マスタ].[メーカープライベートコード]';
            $sql .= '  AND [参照元].[共通商品コード] = [マスタ].[共通商品コード]';
            switch ($tableName) {
                case 'M_FDBITF情報':
                    $sql .= ' AND [参照元].[ITFコード] = [マスタ].[ITFコード]';
                    break;
                case 'M_FDB内訳情報':
                    $sql .= ' AND [参照元].[内訳商品のメーカープライベートコード] = [マスタ].[内訳商品のメーカープライベートコード]';
                    break;
                case 'M_FDB画像情報':
                    $sql .= ' AND [参照元].[画像区分] = [マスタ].[画像区分]';
                    break;
                default:
                    break;
            }
            $sql .= ' )';

            //プリペアドステートメント
            $stmt = $this->prepare($sql);
            $this->bindFdbDataValue($stmt, 'main', $mainTableType, $mainCriteria);
            $this->bindFdbDataValue($stmt, 'from1', $fromTableType, $fromCriteria);
            $this->bindFdbDataValue($stmt, 'from2', $fromTableType, $fromCriteria);
            $stmt->bindStrValue('updateDateTime', $mainCriteria['createDateTime']);
            //INSERT実行
            if ($stmt->executeSql() > 0) {
                //・履歴の保持件数を超えた分を削除
                $deleteHistory($toTableName);
            }
        }
    }

    /**
     * 公開設定の履歴テーブル登録処理。
     *
     * @param string $fromTableType 参照元テーブル区分
     * @param array  $fromCriteria  参照元抽出条件
     * @param string $mainTableType マスタテーブル区分
     * @param array  $mainCriteria  マスタ抽出条件
     * @param string $userType      利用者区分
     * @throws AspitDatabaseException DBエラー発生時
     */
    private function insertFdbPublishHistory(string $fromTableType, array $fromCriteria, string $mainTableType, array $mainCriteria, string $userType = '')
    {
        if (!$this->notEmpty($userType)) {
            $userType = $this->getAspitSession()->workUserType();
        }
        $isMakerLogin = $userType === UserType::MAKER;

        //・登録先がマスタでない場合、履歴は登録しない
        if ($mainTableType !== self::FDB_TABLE_TYPE_MAIN) {
            return;
        }

        //・履歴保持件数を取得
        //SQL構築
        $sql = <<<SQL
SELECT [履歴件数]
FROM [M_FDBｺﾝﾄﾛｰﾙ] WITH(NOLOCK)
WHERE [Rec_Key] = 1
SQL;
        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        //単一項目取得
        try {
            $keepCount = (int)$stmt->selectFirstData();
        } catch (AspitNoRecordException $e) {
            //あり得ない
            throw new AspitDatabaseUnexpectedException();
        }


        // '---------------------------------------------------------------------------
        // ' 履歴登録： M_履歴_FDB公開商品設定
        // '---------------------------------------------------------------------------
        //-- 参照元の件数取得
        $parameterInfoList = new ParameterInfoList();
        //SQL構築
        $tableName = $this->getReplacedTableName($fromTableType, 'M_FDB公開商品設定');
        $sql = 'SELECT [企業CD]';
        $sql .= " FROM [$tableName] WITH(NOLOCK)";
        if ($fromTableType === self::FDB_TABLE_TYPE_SHONIN) {
            $sql .= ' WHERE [承認依頼ID] = :approvedRequestId';
            $sql .= ' AND [仕入先CD] = :shiiresakiCode';
            $sql .= ' AND [業者CD] = :gyoshaCode';
            $sql .= ' AND [メーカーコード] = :makerCode';
            $sql .= ' AND [メーカープライベートコード] = :makerPrivateCode';
            $sql .= ' AND [共通商品コード] = :commonShohinCode';
            $parameterInfoList->addIntValue('approvedRequestId', $fromCriteria['approvedRequestId']);
            $parameterInfoList->addIntValue('shiiresakiCode', $fromCriteria['shiiresakiCode']);
            $parameterInfoList->addIntValue('gyoshaCode', $fromCriteria['gyoshaCode']);
            $parameterInfoList->addStrValue('makerCode', $fromCriteria['makerCode']);
            $parameterInfoList->addStrValue('makerPrivateCode', $fromCriteria['makerPrivateCode']);
            $parameterInfoList->addStrValue('commonShohinCode', $fromCriteria['commonShohinCode']);
        } else {
            $sql .= ' WHERE [作成日時] = :createDateTime';
            $sql .= ' AND [AspitID] = :aspitId';
            $parameterInfoList->addStrValue('createDateTime', $fromCriteria['createDateTime']);
            $parameterInfoList->addStrValue('aspitId', $fromCriteria['aspitId']);
        }
        if ($isMakerLogin) {
            $sql .= ' AND [企業CD] = 0';
        }
        $sql .= ' ORDER BY [企業CD]';
        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindParameterInfoList($parameterInfoList);
        //１項目の全行取得
        $fromGyoshaList = $stmt->selectFirstCol();

        //-- マスタの件数取得
        //SQL構築
        $sql = <<<SQL
SELECT [企業CD]
 FROM [M_FDB公開商品設定] WITH(NOLOCK)
 WHERE [仕入先CD] = :shiiresakiCode
 AND [企業CD] = 0
 AND [業者CD] = :gyoshaCode
 AND [メーカーコード] = :makerCode
 AND [メーカープライベートコード] = :makerPrivateCode
 AND [共通商品コード] = :commonShohinCode
 ORDER BY [企業CD]
SQL;
        if (!$isMakerLogin) {
            $sql = str_replace('AND [企業CD] = 0', '', $sql);
        }
        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindIntValue('shiiresakiCode', $mainCriteria['shiiresakiCode']);
        $stmt->bindIntValue('gyoshaCode', $mainCriteria['gyoshaCode']);
        $stmt->bindStrValue('makerCode', $mainCriteria['makerCode']);
        $stmt->bindStrValue('makerPrivateCode', $mainCriteria['makerPrivateCode']);
        $stmt->bindStrValue('commonShohinCode', $mainCriteria['commonShohinCode']);
        //１項目の全行取得
        $mainGyoshaList = $stmt->selectFirstCol();

        //・企業CDの差異チェック
        $isDiff = false;
        if (count($fromGyoshaList) !== count($mainGyoshaList)) {
            $isDiff = true;
        } else {
            for ($idx = 0; $idx < count($fromGyoshaList); $idx++) {
                if ($fromGyoshaList[$idx] !== $mainGyoshaList[$idx]) {
                    $isDiff = true;
                    break;
                }
            }
        }

        //・履歴登録
        if ($isDiff) {
            //SQL構築
            $sql = <<<SQL
INSERT INTO [M_履歴_FDB公開商品設定] (
 [変更日付]
,[仕入先CD]
,[企業CD]
,[業者CD]
,[メーカーコード]
,[メーカープライベートコード]
,[共通商品コード]
,[品質非公開ﾌﾗｸﾞ]
,[価格非公開ﾌﾗｸﾞ]
,[ﾕｰｻﾞID]
,[更新日付]
)
SELECT
 :updateDateTime
,[仕入先CD]
,[企業CD]
,[業者CD]
,[メーカーコード]
,[メーカープライベートコード]
,[共通商品コード]
,[品質非公開ﾌﾗｸﾞ]
,[価格非公開ﾌﾗｸﾞ]
,[ﾕｰｻﾞID]
,[更新日付]
 FROM [M_FDB公開商品設定]
 WHERE [仕入先CD] = :shiiresakiCode
 AND [企業CD] = 0
 AND [業者CD] = :gyoshaCode
 AND [メーカーコード] = :makerCode
 AND [メーカープライベートコード] = :makerPrivateCode
 AND [共通商品コード] = :commonShohinCode
SQL;
            if (!$isMakerLogin) {
                $sql = str_replace('AND [企業CD] = 0', '', $sql);
            }
            //プリペアドステートメント
            $stmt = $this->prepare($sql);
            $stmt->bindStrValue('updateDateTime', $mainCriteria['createDateTime']);
            $stmt->bindIntValue('shiiresakiCode', $mainCriteria['shiiresakiCode']);
            $stmt->bindIntValue('gyoshaCode', $mainCriteria['gyoshaCode']);
            $stmt->bindStrValue('makerCode', $mainCriteria['makerCode']);
            $stmt->bindStrValue('makerPrivateCode', $mainCriteria['makerPrivateCode']);
            $stmt->bindStrValue('commonShohinCode', $mainCriteria['commonShohinCode']);
            //INSERT実行
            if ($stmt->executeSql() > 0) {
                //・履歴の保持件数を超えた分を削除
                $sql = <<<SQL
DELETE FROM [M_履歴_FDB公開商品設定]
 WHERE [仕入先CD] = :shiiresakiCode_1
 AND [企業CD] = 0
 AND [業者CD] = :gyoshaCode_1
 AND [メーカーコード] = :makerCode_1
 AND [メーカープライベートコード] = :makerPrivateCode_1
 AND [共通商品コード] = :commonShohinCode_1
 AND [変更日付] NOT IN (
  SELECT :updateDateTime_1 AS [変更日付]
  UNION
  SELECT DISTINCT TOP (:keepCount) [変更日付]
  FROM [M_履歴_FDB商品情報_商品基本他]
  WHERE [業者CD] = :comCode_2
  AND [メーカーコード] = :makerCode_2
  AND [メーカープライベートコード] = :makerPrivateCode_2
  AND [共通商品コード] = :commonShohinCode_2
  AND [変更日付] <> :updateDateTime_2
  ORDER BY [変更日付] DESC
 )
SQL;
                if (!$isMakerLogin) {
                    $sql = str_replace('AND [企業CD] = 0', '', $sql);
                }
                //プリペアドステートメント
                $stmt = $this->prepare($sql);
                $stmt->bindIntValue('keepCount', $keepCount - 1);
                $stmt->bindIntValue('shiiresakiCode_1', $mainCriteria['shiiresakiCode']);
                $stmt->bindIntValue('gyoshaCode_1', $mainCriteria['gyoshaCode']);
                $stmt->bindStrValue('makerCode_1', $mainCriteria['makerCode']);
                $stmt->bindStrValue('makerPrivateCode_1', $mainCriteria['makerPrivateCode']);
                $stmt->bindStrValue('commonShohinCode_1', $mainCriteria['commonShohinCode']);
                $stmt->bindStrValue('updateDateTime_1', $mainCriteria['createDateTime']);
                $stmt->bindIntValue('comCode_2', $mainCriteria['gyoshaCode']);
                $stmt->bindStrValue('makerCode_2', $mainCriteria['makerCode']);
                $stmt->bindStrValue('makerPrivateCode_2', $mainCriteria['makerPrivateCode']);
                $stmt->bindStrValue('commonShohinCode_2', $mainCriteria['commonShohinCode']);
                $stmt->bindStrValue('updateDateTime_2', $mainCriteria['createDateTime']);
                //DELETE実行
                $stmt->executeSql();
            }
        }


        // '---------------------------------------------------------------------------
        // ' 履歴登録： M_履歴_FDBﾒｰｶｰ登録商品
        // '---------------------------------------------------------------------------
        //-- 参照元の件数取得
        $tableName = $this->getReplacedTableName($fromTableType, 'M_FDBﾒｰｶｰ登録商品_IN');
        //SQL構築
        $parameterInfoList = new ParameterInfoList();
        $sql = 'SELECT [指定業者CD]';
        $sql .= " FROM [$tableName] WITH(NOLOCK)";
        if ($fromTableType === self::FDB_TABLE_TYPE_SHONIN) {
            $sql .= ' WHERE [承認依頼ID] = :approvedRequestId';
            $sql .= ' AND [ASPITﾒｰｶｰCD] = :aspitMakerCode';
            $sql .= ' AND [メーカーコード] = :makerCode';
            $sql .= ' AND [メーカープライベートコード] = :makerPrivateCode';
            $sql .= ' AND [共通商品コード] = :commonShohinCode';
            $parameterInfoList->addIntValue('approvedRequestId', $fromCriteria['approvedRequestId']);
            $parameterInfoList->addIntValue('aspitMakerCode', $fromCriteria['aspitMakerCode']);
            $parameterInfoList->addStrValue('makerCode', $fromCriteria['makerCode']);
            $parameterInfoList->addStrValue('makerPrivateCode', $fromCriteria['makerPrivateCode']);
            $parameterInfoList->addStrValue('commonShohinCode', $fromCriteria['commonShohinCode']);
        } else {
            $sql .= ' WHERE [作成日時] = :createDateTime';
            $sql .= ' AND [AspitID] = :aspitId';
            $parameterInfoList->addStrValue('createDateTime', $fromCriteria['createDateTime']);
            $parameterInfoList->addStrValue('aspitId', $fromCriteria['aspitId']);
        }
        $sql .= ' ORDER BY [指定業者CD]';
        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindParameterInfoList($parameterInfoList);
        //１項目の全行取得
        $fromGyoshaList = $stmt->selectFirstCol();

        //-- マスタの件数取得
        //SQL構築
        $sql = <<<SQL
SELECT [指定業者CD]
 FROM [M_FDBﾒｰｶｰ登録商品_IN] WITH(NOLOCK)
 WHERE [ASPITﾒｰｶｰCD] = :aspitMakerCode
 AND [メーカーコード] = :makerCode
 AND [メーカープライベートコード] = :makerPrivateCode
 AND [共通商品コード] = :commonShohinCode
 ORDER BY [指定業者CD]
SQL;
        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindIntValue('aspitMakerCode', $mainCriteria['aspitMakerCode']);
        $stmt->bindStrValue('makerCode', $mainCriteria['makerCode']);
        $stmt->bindStrValue('makerPrivateCode', $mainCriteria['makerPrivateCode']);
        $stmt->bindStrValue('commonShohinCode', $mainCriteria['commonShohinCode']);
        //１項目の全行取得
        $mainGyoshaList = $stmt->selectFirstCol();

        //・指定業者CDの差異チェック
        $isDiff = false;
        if (count($fromGyoshaList) !== count($mainGyoshaList)) {
            $isDiff = true;
        } else {
            for ($idx = 0; $idx < count($fromGyoshaList); $idx++) {
                if ($fromGyoshaList[$idx] !== $mainGyoshaList[$idx]) {
                    $isDiff = true;
                    break;
                }
            }
        }

        //・履歴登録
        if ($isDiff) {
            //SQL構築
            $sql = <<<SQL
INSERT INTO [M_履歴_FDBﾒｰｶｰ登録商品] (
 [変更日付]
,[ASPITﾒｰｶｰCD]
,[メーカーコード]
,[メーカープライベートコード]
,[共通商品コード]
,[指定業者CD]
,[非公開ﾌﾗｸﾞ]
,[FDB取込ﾌﾗｸﾞ]
,[品質非公開ﾌﾗｸﾞ]
,[価格非公開ﾌﾗｸﾞ]
,[初回公開日付]
,[ﾕｰｻﾞID]
,[更新日付]
)
SELECT
 :updateDateTime
,[ASPITﾒｰｶｰCD]
,[メーカーコード]
,[メーカープライベートコード]
,[共通商品コード]
,[指定業者CD]
,[非公開ﾌﾗｸﾞ]
,[FDB取込ﾌﾗｸﾞ]
,[品質非公開ﾌﾗｸﾞ]
,[価格非公開ﾌﾗｸﾞ]
,[初回公開日付]
,[ﾕｰｻﾞID]
,[更新日付]
 FROM [M_FDBﾒｰｶｰ登録商品_IN]
 WHERE [ASPITﾒｰｶｰCD] = :aspitMakerCode
 AND [メーカーコード] = :makerCode
 AND [メーカープライベートコード] = :makerPrivateCode
 AND [共通商品コード] = :commonShohinCode
SQL;
            //プリペアドステートメント
            $stmt = $this->prepare($sql);
            $stmt->bindStrValue('updateDateTime', $mainCriteria['createDateTime']);
            $stmt->bindIntValue('aspitMakerCode', $mainCriteria['aspitMakerCode']);
            $stmt->bindStrValue('makerCode', $mainCriteria['makerCode']);
            $stmt->bindStrValue('makerPrivateCode', $mainCriteria['makerPrivateCode']);
            $stmt->bindStrValue('commonShohinCode', $mainCriteria['commonShohinCode']);
            //INSERT実行
            if ($stmt->executeSql() > 0) {
                //・履歴の保持件数を超えた分を削除
                //SQL構築
                $sql = <<<SQL
DELETE FROM [M_履歴_FDBﾒｰｶｰ登録商品]
 WHERE [ASPITﾒｰｶｰCD] = :aspitMakerCode_1
 AND [メーカーコード] = :makerCode_1
 AND [メーカープライベートコード] = :makerPrivateCode_1
 AND [共通商品コード] = :commonShohinCode_1
 AND [変更日付] NOT IN (
  SELECT :updateDateTime_1 AS [変更日付]
  UNION
  SELECT DISTINCT TOP (:keepCount) [変更日付]
  FROM [M_履歴_FDB商品情報_商品基本他]
  WHERE [業者CD] = :comCode_2
  AND [メーカーコード] = :makerCode_2
  AND [メーカープライベートコード] = :makerPrivateCode_2
  AND [共通商品コード] = :commonShohinCode_2
  AND [変更日付] <> :updateDateTime_2
  ORDER BY [変更日付] DESC
 )
SQL;
                //プリペアドステートメント
                $stmt = $this->prepare($sql);
                $stmt->bindIntValue('keepCount', $keepCount - 1);
                $stmt->bindIntValue('aspitMakerCode_1', $mainCriteria['aspitMakerCode']);
                $stmt->bindStrValue('makerCode_1', $mainCriteria['makerCode']);
                $stmt->bindStrValue('makerPrivateCode_1', $mainCriteria['makerPrivateCode']);
                $stmt->bindStrValue('commonShohinCode_1', $mainCriteria['commonShohinCode']);
                $stmt->bindStrValue('updateDateTime_1', $mainCriteria['createDateTime']);
                $stmt->bindIntValue('comCode_2', $mainCriteria['gyoshaCode']);
                $stmt->bindStrValue('makerCode_2', $mainCriteria['makerCode']);
                $stmt->bindStrValue('makerPrivateCode_2', $mainCriteria['makerPrivateCode']);
                $stmt->bindStrValue('commonShohinCode_2', $mainCriteria['commonShohinCode']);
                $stmt->bindStrValue('updateDateTime_2', $mainCriteria['createDateTime']);
                //DELETE実行
                $stmt->executeSql();
            }
        }
    }

    /**
     * マスタとワークの差異存在チェック処理。
     *
     * @param string $tableName     テーブル名
     * @param array  $selectList    比較カラムリスト
     * @param string $fromTableType 参照元テーブル区分
     * @param array  $fromCriteria  参照元抽出条件
     * @param string $mainTableType マスタテーブル区分
     * @param array  $mainCriteria  マスタ抽出条件
     * @return bool 差異有りの場合
     * @throws AspitDatabaseException DBエラー発生時
     */
    private function selectExistFdbDataUnmatched(string $tableName, array $selectList, string $fromTableType, array $fromCriteria, string $mainTableType, array $mainCriteria): bool
    {
        $diffList = array_map(function (string $column) {
            return "[参照元].$column <> [マスタ].$column";
        }, $selectList);

        //SQL構築
        $sql = 'SELECT *';
        $sql .= ' FROM (' . $this->getFdbDataSubQuery('main', $mainTableType, $tableName) . ') AS [マスタ]';
        $sql .= ' WHERE EXISTS (';
        $sql .= '  SELECT *';
        $sql .= '  FROM (' . $this->getFdbDataSubQuery('from', $fromTableType, $tableName) . ') AS [参照元]';
        $sql .= '  WHERE [参照元].[業者CD] = ' . ($mainTableType === self::FDB_TABLE_TYPE_KIGYO ? '[マスタ].[企業CD]' : '[マスタ].[業者CD]');
        $sql .= '  AND [参照元].[メーカーコード] = [マスタ].[メーカーコード]';
        $sql .= '  AND [参照元].[メーカープライベートコード] = [マスタ].[メーカープライベートコード]';
        $sql .= '  AND [参照元].[共通商品コード] = [マスタ].[共通商品コード]';
        $sql .= '  AND (' . implode(' OR ', $diffList) . ') ';
        $sql .= ' )';

        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $this->bindFdbDataValue($stmt, 'main', $mainTableType, $mainCriteria);
        $this->bindFdbDataValue($stmt, 'from', $fromTableType, $fromCriteria);
        //存在チェック
        return $stmt->selectExistData();
    }

    /**
     * FDB商品関連_企業のマージ処理。
     *
     * ・メーカー仕入先登録商品が関連付けされていても、企業登録商品（TBLFLG=1）として上書きする。
     * ・[M_FDB商品関連_企業]または[M_FDB商品関連_企業_承認前]に登録する
     *
     * @param array  $requestData 画面からのリクエストデータ
     * @param string $toTableType 登録先テーブル区分
     * @param array  $toCriteria  登録先抽出条件
     * @throws AspitDatabaseException DBエラー発生時
     */
    private function mergeFdbRelationInfoKigyo(array $requestData, string $toTableType, array $toCriteria)
    {
        $aspitSession = $this->getAspitSession();

        //・食材マスタから遷移時のみ登録する
        if (!$this->notEmpty($requestData['shiiresakiShokuzaiCode'])) {
            return;
        }

        if ($toTableType === self::FDB_TABLE_TYPE_SHONIN) {
            //SQL構築
            $sql = <<<SQL
INSERT INTO [M_FDB商品関連_企業_承認前] (
 [承認依頼ID]
,[業者CD]
,[企業CD]
,[業者食材CD]
,[メーカーコード]
,[メーカープライベートコード]
,[共通商品コード]
,[ITFコード]
,[FDBFLG]
,[TBLFLG]
,[ﾕｰｻﾞID]
,[更新日付]
 ) VALUES (
 :requestId
,:shiiresakiCode
,:kigyoCode
,:shiiresakiShokuzaiCode
,:makerCode
,:makerPrivateCode
,:commonShohinCode
,:itfCode
,0
,1
,:userId
,:updateDateTime
 )
SQL;
            //プリペアドステートメント
            $stmt = $this->prepare($sql);
            $stmt->bindIntValue('requestId', $toCriteria['approvedRequestId']);
            $stmt->bindIntValue('shiiresakiCode', $requestData['shiiresakiCode']);
            $stmt->bindIntValue('kigyoCode', $aspitSession->workComCode());
            $stmt->bindStrValue('shiiresakiShokuzaiCode', $requestData['shiiresakiShokuzaiCode']);
            $stmt->bindStrValue('makerCode', $toCriteria['makerCode']);
            $stmt->bindStrValue('makerPrivateCode', $toCriteria['makerPrivateCode']);
            $stmt->bindStrValue('commonShohinCode', $toCriteria['commonShohinCode']);
            $stmt->bindStrValue('itfCode', $requestData['choiceItfCode']);
            $stmt->bindStrValue('userId', $aspitSession->logonUserId());
            $stmt->bindStrValue('updateDateTime', $toCriteria['createDateTime']);
        } else {
            //SQL構築
            $sql = <<<SQL
MERGE INTO [M_FDB商品関連_企業] AS [MAIN] USING (
 SELECT
 :shiiresakiCode AS [業者CD]
,:kigyoCode AS [企業CD]
,:shiiresakiShokuzaiCode AS [業者食材CD]
 ) AS [SUB] ON (
     [SUB].[業者CD] = [MAIN].[業者CD]
 AND [SUB].[企業CD] = [MAIN].[企業CD]
 AND [SUB].[業者食材CD] = [MAIN].[業者食材CD]
 )
 WHEN MATCHED THEN
 UPDATE SET
 [メーカーコード] = :makerCode_1
,[メーカープライベートコード] = :makerPrivateCode_1
,[共通商品コード] = :commonShohinCode_1
,[ITFコード] = :itfCode_1
,[FDBFLG] = 0
,[TBLFLG] = 1
,[ﾕｰｻﾞID] = :userId_1
,[更新日付] = :updateDateTime_1
 WHEN NOT MATCHED THEN
 INSERT (
 [業者CD]
,[企業CD]
,[業者食材CD]
,[メーカーコード]
,[メーカープライベートコード]
,[共通商品コード]
,[ITFコード]
,[FDBFLG]
,[TBLFLG]
,[ﾕｰｻﾞID]
,[更新日付]
 ) VALUES (
 [SUB].[業者CD]
,[SUB].[企業CD]
,[SUB].[業者食材CD]
,:makerCode_2
,:makerPrivateCode_2
,:commonShohinCode_2
,:itfCode_2
,0
,1
,:userId_2
,:updateDateTime_2
 )
;
SQL;
            //プリペアドステートメント
            $stmt = $this->prepare($sql);
            $stmt->bindIntValue('shiiresakiCode', $requestData['shiiresakiCode']);
            $stmt->bindIntValue('kigyoCode', $aspitSession->workComCode());
            $stmt->bindStrValue('shiiresakiShokuzaiCode', $requestData['shiiresakiShokuzaiCode']);
            $stmt->bindStrValue('makerCode_1', $toCriteria['makerCode']);
            $stmt->bindStrValue('makerPrivateCode_1', $toCriteria['makerPrivateCode']);
            $stmt->bindStrValue('commonShohinCode_1', $toCriteria['commonShohinCode']);
            $stmt->bindStrValue('itfCode_1', $requestData['choiceItfCode']);
            $stmt->bindStrValue('userId_1', $aspitSession->logonUserId());
            $stmt->bindStrValue('updateDateTime_1', $toCriteria['createDateTime']);
            $stmt->bindStrValue('makerCode_2', $toCriteria['makerCode']);
            $stmt->bindStrValue('makerPrivateCode_2', $toCriteria['makerPrivateCode']);
            $stmt->bindStrValue('commonShohinCode_2', $toCriteria['commonShohinCode']);
            $stmt->bindStrValue('itfCode_2', $requestData['choiceItfCode']);
            $stmt->bindStrValue('userId_2', $aspitSession->logonUserId());
            $stmt->bindStrValue('updateDateTime_2', $toCriteria['createDateTime']);
        }
        //UPDATE実行
        $stmt->executeSql();
    }

    /**
     * ASPITメーカーCDの更新処理。
     *
     * @param string $tableType テーブル区分
     * @param array  $criteria  抽出条件
     * @throws AspitDatabaseException DBエラー発生時
     */
    private function updateAspitMakerCode(string $tableType, array $criteria)
    {
        $aspitSession = $this->getAspitSession();

        //・メーカーログイン以外は更新しない
        if ($aspitSession->workUserType() !== UserType::MAKER) {
            return;
        }

        if ($tableType === self::FDB_TABLE_TYPE_MAIN) {
            //SQL構築
            $sql = <<<SQL
UPDATE [M_FDB商品情報_商品基本他] SET
 [ASPITﾒｰｶｰCD] = :workComCode
 WHERE [業者CD] = :gyoshaCode
 AND [メーカーコード] = :makerCode
 AND [メーカープライベートコード] = :makerPrivateCode
 AND [共通商品コード] = :commonShohinCode
SQL;
            //プリペアドステートメント
            $stmt = $this->prepare($sql);
            $stmt->bindIntValue('workComCode', $aspitSession->workComCode());
            $stmt->bindIntValue('gyoshaCode', $criteria['gyoshaCode']);
            $stmt->bindStrValue('makerCode', $criteria['makerCode']);
            $stmt->bindStrValue('makerPrivateCode', $criteria['makerPrivateCode']);
            $stmt->bindStrValue('commonShohinCode', $criteria['commonShohinCode']);
            //UPDATE実行
            $stmt->executeSql();
        } else if ($tableType === self::FDB_TABLE_TYPE_SHONIN) {
            //SQL構築
            $sql = <<<SQL
UPDATE [M_FDB商品情報_商品基本他_承認前] SET
 [ASPITﾒｰｶｰCD] = :workComCode
 WHERE [承認依頼ID] = :requestId
 AND [業者CD] = :gyoshaCode
 AND [メーカーコード] = :makerCode
 AND [メーカープライベートコード] = :makerPrivateCode
 AND [共通商品コード] = :commonShohinCode
SQL;
            //プリペアドステートメント
            $stmt = $this->prepare($sql);
            $stmt->bindIntValue('workComCode', $aspitSession->workComCode());
            $stmt->bindIntValue('requestId', $criteria['approvedRequestId']);
            $stmt->bindIntValue('gyoshaCode', $criteria['gyoshaCode']);
            $stmt->bindStrValue('makerCode', $criteria['makerCode']);
            $stmt->bindStrValue('makerPrivateCode', $criteria['makerPrivateCode']);
            $stmt->bindStrValue('commonShohinCode', $criteria['commonShohinCode']);
            //UPDATE実行
            $stmt->executeSql();
        } else if ($tableType === self::FDB_TABLE_TYPE_TEMP) {
            //SQL構築
            $sql = <<<SQL
UPDATE [TMP_FDB商品情報_商品基本他] SET
 [ASPITﾒｰｶｰCD] = :workComCode
 WHERE [作成日時] = :createDateTime
 AND [業者CD] = :gyoshaCode
 AND [企業CD] = :kigyoCode
 AND [メーカーコード] = :makerCode
 AND [メーカープライベートコード] = :makerPrivateCode
 AND [共通商品コード] = :commonShohinCode
SQL;
            //プリペアドステートメント
            $stmt = $this->prepare($sql);
            $stmt->bindIntValue('workComCode', $aspitSession->workComCode());
            $stmt->bindStrValue('createDateTime', $criteria['createDateTime']);
            $stmt->bindIntValue('gyoshaCode', $criteria['gyoshaCode']);
            $stmt->bindIntValue('kigyoCode', $criteria['kigyoCode']);
            $stmt->bindStrValue('makerCode', $criteria['makerCode']);
            $stmt->bindStrValue('makerPrivateCode', $criteria['makerPrivateCode']);
            $stmt->bindStrValue('commonShohinCode', $criteria['commonShohinCode']);
            //UPDATE実行
            $stmt->executeSql();
        }
    }

    //endregion

    //region 確認機能での利用を想定したメソッド

    /**
     * 確認処理。
     *
     * @param array  $requestData    画面からのリクエストデータ
     * @param string $updateDateTime 更新日時
     * @return int
     * @throws AspitDatabaseException DBエラー発生時
     */
    public function updateRecordsByConfirm(array $requestData, string $updateDateTime): int
    {
        //・メーカー情報取得
        $makerInfo = $this->selectMakerInfo($requestData['makerCode']);
        $userId = $makerInfo['関連ﾕｰｻﾞID'] ?: $this->getAspitSession()->logonUserId();

        //SQL構築
        $sql = <<<SQL
UPDATE [M_FDB商品情報_商品基本他] SET
 [確認ﾕｰｻﾞID] = :userId_00
,[最新確認日付] = :confirmDate
,[ﾕｰｻﾞID] = :userId_01
,[更新日付] = :updateDateTime
 WHERE [業者CD] = :comCode
 AND [メーカーコード] = :makerCode
 AND [メーカープライベートコード] = :makerPrivateCode
 AND [共通商品コード] = :commonShohinCode
SQL;
        if ($requestData['kigyoCode'] > '0') {
            $sql = str_replace('[M_FDB商品情報_商品基本他]', '[M_FDB商品情報_商品基本他_企業]', $sql);
            $sql = str_replace('[業者CD]', '[企業CD]', $sql);
        }
        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindStrValue('userId_00', $userId);
        $stmt->bindStrValue('confirmDate', date_create_immutable($updateDateTime)->format(DateTimeUtility::DATE));
        $stmt->bindStrValue('userId_01', $userId);
        $stmt->bindStrValue('updateDateTime', $updateDateTime);
        $stmt->bindIntValue('comCode', $requestData['kigyoCode'] > '0' ? $requestData['kigyoCode'] : $requestData['gyoshaCode']);
        $stmt->bindStrValue('makerCode', $requestData['makerCode']);
        $stmt->bindStrValue('makerPrivateCode', $requestData['makerPrivateCode']);
        $stmt->bindStrValue('commonShohinCode', $requestData['commonShohinCode']);
        //UPDATE実行
        return $stmt->executeSql();
    }

    //endregion

    //region 削除機能での利用を想定したメソッド

    /**
     * FDB情報のレコード一括削除処理。
     *
     * @param array  $requestData    画面からのリクエストデータ
     * @param string $updateDateTime 更新日時
     * @throws AspitDatabaseException DBエラー発生時
     */
    public function deleteRecords(array $requestData, string $updateDateTime)
    {
        $aspitSession = $this->getAspitSession();

        //・参照元：企業 or 通常
        $mainTableType = $this->getFdbTableType($requestData);
        $mainCriteria = $this->getFdbDataCriteria($mainTableType, $requestData);

        //・承認前テーブルの却下のために最新の承認依頼IDを取得
        $unapprovedCriteria = [];
        $latestId = $this->selectLatestApprovedRequestId($requestData);
        if ($latestId > '0') {
            $unapprovedCriteria = array_merge($mainCriteria, [
                'gyoshaCode'        => $this->selectComCodeByUnapproved((int)$latestId)['comCode'],
                'approvedRequestId' => $latestId,
            ]);
        }

        //１．マスタの排他ロック
        $this->lockFdbTable($mainTableType, $mainCriteria);
        //２．承認前の排他ロック（既に承認依頼されている場合、承認前テーブル削除がある）
        if ($latestId > '0') {
            $this->lockFdbTable(self::FDB_TABLE_TYPE_SHONIN, $unapprovedCriteria);
        }

        //・FDB情報の削除
        $this->deleteFdbInfo($mainTableType, $mainCriteria);
        //・FDB情報の削除（承認前テーブル）
        if ($latestId > '0') {
            $this->updateFdbShohinHistoryByAutoReject($unapprovedCriteria, $updateDateTime);
        }

        //・M_FDB商品関連_企業の削除
        $this->deleteFdbRelationInfoKigyo($requestData);

        //・公開設定の削除
        if ($requestData['isMaker']) {
            if ($mainTableType === self::FDB_TABLE_TYPE_KIGYO) {
                $mainTableType = self::FDB_TABLE_TYPE_MAIN;
            }
            $mainCriteria += [
                'shiiresakiCode' => $aspitSession->workUserType() === UserType::MAKER ? '0' : $aspitSession->workComCode(),
                'aspitMakerCode' => $aspitSession->workUserType() === UserType::MAKER ? $aspitSession->workComCode() : '0',
            ];
            //・削除処理
            $this->deleteFdbPublishSetting($mainTableType, $mainCriteria);
            $this->deleteFdbMakerEntryIn($mainTableType, $mainCriteria);
        }
    }

    /**
     * FDB情報の一括レコード削除処理。
     *
     * @param string $tableType テーブル区分
     * @param array  $criteria  抽出条件
     * @throws AspitDatabaseException DBエラー発生時
     */
    private function deleteFdbInfo(string $tableType, array $criteria)
    {
        //・[M_FDBﾏｽﾀ項目名管理]に存在するテーブル
        $this->deleteFdbData(MasterKeyCode::SHOHIN, $tableType, $criteria);
        $this->deleteFdbData(MasterKeyCode::ITF, $tableType, $criteria);
        $this->deleteFdbData(MasterKeyCode::UCHIWAKE, $tableType, $criteria);
        $this->deleteFdbData(MasterKeyCode::IMAGE, $tableType, $criteria);

        //・以下個別
        $this->deleteFdbDataPerTable('M_FDBASPIT添付ファイル', $tableType, $criteria);
    }

    /**
     * FDB情報のレコード削除処理。
     *
     * @param string $masterKeyCode ﾏｽﾀ識別CD（0:商品情報、1:ITF、2:内訳、3:画像）
     * @param string $tableType     テーブル区分
     * @param array  $criteria      抽出条件
     * @throws AspitDatabaseException DBエラー発生時
     */
    private function deleteFdbData(string $masterKeyCode, string $tableType, array $criteria)
    {
        $fdbColumnList = $this->selectFdbColumnListAsTableName($masterKeyCode, []);
        $tableNameList = array_unique(array_map(function ($item) {
            return $item['登録ﾃｰﾌﾞﾙ名'];
        }, $fdbColumnList));

        foreach ($tableNameList as $tableName) {
            //・テーブル削除
            $this->deleteFdbDataPerTable($tableName, $tableType, $criteria);
        }
    }

    /**
     * FDB情報のレコード削除処理。
     *
     * @param string $baseTableName 基準のテーブル名
     * @param string $tableType     テーブル区分
     * @param array  $criteria      抽出条件
     * @throws AspitDatabaseException DBエラー発生時
     */
    private function deleteFdbDataPerTable(string $baseTableName, string $tableType, array $criteria)
    {
        $tableName = $this->getReplacedTableName($tableType, $baseTableName);

        //SQL構築
        $sql = 'DELETE FROM' . " [$tableName] ";

        //・参照テーブル毎の絞り込み条件
        switch ($tableType) {
            case self::FDB_TABLE_TYPE_TEMP:
                //TMP_FDBxxx
                $sql .= <<<PARTS
 WHERE [作成日時] = :__createDateTime__
 AND [業者CD] = :__gyoshaCode__
 AND [企業CD] = :__kigyoCode__
PARTS;
                break;
            case self::FDB_TABLE_TYPE_SHONIN:
                //M_FDBxxx_承認前
                $sql .= <<<PARTS
 WHERE [承認依頼ID] = :__approvedRequestId__
 AND [業者CD] = :__gyoshaCode__
PARTS;
                break;
            case self::FDB_TABLE_TYPE_KIGYO:
                //M_FDBxxx_企業
                $sql .= <<<PARTS
 WHERE [企業CD] = :__kigyoCode__
PARTS;
                break;
            default:
                //M_FDBxxx
                $sql .= <<<PARTS
 WHERE [業者CD] = :__gyoshaCode__
PARTS;
        }
        $sql .= <<<PARTS
 AND [メーカーコード] = :__makerCode__
 AND [メーカープライベートコード] = :__makerPrivateCode__
 AND [共通商品コード] = :__commonShohinCode__
PARTS;

        $parameterInfoList = new ParameterInfoList();
        switch ($tableType) {
            case self::FDB_TABLE_TYPE_TEMP:
                //TMP_FDBxxx
                $parameterInfoList->addStrValue('__createDateTime__', $criteria['createDateTime']);
                $parameterInfoList->addIntValue('__gyoshaCode__', $criteria['gyoshaCode']);
                $parameterInfoList->addIntValue('__kigyoCode__', $criteria['kigyoCode']);
                break;
            case self::FDB_TABLE_TYPE_SHONIN:
                //M_FDBxxx_承認前
                $parameterInfoList->addIntValue('__approvedRequestId__', $criteria['approvedRequestId']);
                $parameterInfoList->addIntValue('__gyoshaCode__', $criteria['gyoshaCode']);
                break;
            case self::FDB_TABLE_TYPE_KIGYO:
                //M_FDBxxx_企業
                $parameterInfoList->addIntValue('__kigyoCode__', $criteria['kigyoCode']);
                break;
            default:
                //M_FDBxxx
                $parameterInfoList->addIntValue('__gyoshaCode__', $criteria['gyoshaCode']);
        }
        $parameterInfoList->addStrValue('__makerCode__', $criteria['makerCode']);
        $parameterInfoList->addStrValue('__makerPrivateCode__', $criteria['makerPrivateCode']);
        $parameterInfoList->addStrValue('__commonShohinCode__', $criteria['commonShohinCode']);

        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindParameterInfoList($parameterInfoList);
        $stmt->executeSql();
    }

    /**
     * FDB公開商品設定のレコード削除処理。
     *
     * @param string $tableType 参照元テーブル区分
     * @param array  $criteria  抽出条件
     * @throws AspitDatabaseException DBエラー発生時
     */
    private function deleteFdbPublishSetting(string $tableType, array $criteria)
    {
        //テーブル名置換
        $tableName = $this->getReplacedTableName($tableType, 'M_FDB公開商品設定');

        //SQL構築
        $sql = 'DELETE FROM' . " [$tableName] ";

        //・参照テーブル毎の絞り込み条件
        $parameterInfoList = new ParameterInfoList();
        switch ($tableType) {
            case self::FDB_TABLE_TYPE_TEMP:
                $sql .= ' WHERE [作成日時] = :__createDateTime__';
                $sql .= ' AND [仕入先CD] = :__shiiresakiCode__';
                if ($criteria['shiiresakiCode'] === '0') {
                    $sql .= ' AND [企業CD] = 0';
                }
                $sql .= ' AND [業者CD] = :__gyoshaCode__';
                $sql .= ' AND [メーカーコード] = :__makerCode__';
                $sql .= ' AND [メーカープライベートコード] = :__makerPrivateCode__';
                $sql .= ' AND [共通商品コード] = :__commonShohinCode__';
                $parameterInfoList->addStrValue('__createDateTime__', $criteria['createDateTime']);
                $parameterInfoList->addIntValue('__shiiresakiCode__', $criteria['shiiresakiCode']);
                $parameterInfoList->addIntValue('__gyoshaCode__', $criteria['gyoshaCode']);
                $parameterInfoList->addStrValue('__makerCode__', $criteria['makerCode']);
                $parameterInfoList->addStrValue('__makerPrivateCode__', $criteria['makerPrivateCode']);
                $parameterInfoList->addStrValue('__commonShohinCode__', $criteria['commonShohinCode']);
                break;
            case self::FDB_TABLE_TYPE_SHONIN:
                $sql .= ' WHERE [承認依頼ID] = :__approvedRequestId__';
                $parameterInfoList->addIntValue('__approvedRequestId__', $criteria['approvedRequestId']);
                break;
            default:
                $sql .= ' WHERE [仕入先CD] = :__shiiresakiCode__';
                if ($criteria['shiiresakiCode'] === '0') {
                    $sql .= ' AND [企業CD] = 0';
                }
                $sql .= ' AND [業者CD] = :__gyoshaCode__';
                $sql .= ' AND [メーカーコード] = :__makerCode__';
                $sql .= ' AND [メーカープライベートコード] = :__makerPrivateCode__';
                $sql .= ' AND [共通商品コード] = :__commonShohinCode__';
                $parameterInfoList->addIntValue('__shiiresakiCode__', $criteria['shiiresakiCode']);
                $parameterInfoList->addIntValue('__gyoshaCode__', $criteria['gyoshaCode']);
                $parameterInfoList->addStrValue('__makerCode__', $criteria['makerCode']);
                $parameterInfoList->addStrValue('__makerPrivateCode__', $criteria['makerPrivateCode']);
                $parameterInfoList->addStrValue('__commonShohinCode__', $criteria['commonShohinCode']);
                break;
        }

        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindParameterInfoList($parameterInfoList);
        $stmt->executeSql();
    }

    /**
     * FDBﾒｰｶｰ登録商品_INのレコード削除処理。
     *
     * @param string $tableType 参照元テーブル区分
     * @param array  $criteria  抽出条件
     * @throws AspitDatabaseException DBエラー発生時
     */
    private function deleteFdbMakerEntryIn(string $tableType, array $criteria)
    {
        //テーブル名置換
        $tableName = $this->getReplacedTableName($tableType, 'M_FDBﾒｰｶｰ登録商品_IN');

        //SQL構築
        $sql = 'DELETE FROM' . " [$tableName] ";

        //・参照テーブル毎の絞り込み条件
        $parameterInfoList = new ParameterInfoList();
        switch ($tableType) {
            case self::FDB_TABLE_TYPE_TEMP:
                $sql .= ' WHERE [作成日時] = :__createDateTime__';
                $sql .= ' AND [ASPITﾒｰｶｰCD] = :__aspitMakerCode__';
                $sql .= ' AND [メーカーコード] = :__makerCode__';
                $sql .= ' AND [メーカープライベートコード] = :__makerPrivateCode__';
                $sql .= ' AND [共通商品コード] = :__commonShohinCode__';
                $parameterInfoList->addStrValue('__createDateTime__', $criteria['createDateTime']);
                $parameterInfoList->addIntValue('__aspitMakerCode__', $criteria['aspitMakerCode']);
                $parameterInfoList->addStrValue('__makerCode__', $criteria['makerCode']);
                $parameterInfoList->addStrValue('__makerPrivateCode__', $criteria['makerPrivateCode']);
                $parameterInfoList->addStrValue('__commonShohinCode__', $criteria['commonShohinCode']);
                break;
            case self::FDB_TABLE_TYPE_SHONIN:
                $sql .= ' WHERE [承認依頼ID] = :__approvedRequestId__';
                $parameterInfoList->addIntValue('__approvedRequestId__', $criteria['approvedRequestId']);
                break;
            default:
                $sql .= ' WHERE [ASPITﾒｰｶｰCD] = :__aspitMakerCode__';
                $sql .= ' AND [メーカーコード] = :__makerCode__';
                $sql .= ' AND [メーカープライベートコード] = :__makerPrivateCode__';
                $sql .= ' AND [共通商品コード] = :__commonShohinCode__';
                $parameterInfoList->addIntValue('__aspitMakerCode__', $criteria['aspitMakerCode']);
                $parameterInfoList->addStrValue('__makerCode__', $criteria['makerCode']);
                $parameterInfoList->addStrValue('__makerPrivateCode__', $criteria['makerPrivateCode']);
                $parameterInfoList->addStrValue('__commonShohinCode__', $criteria['commonShohinCode']);
                break;
        }

        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindParameterInfoList($parameterInfoList);
        $stmt->executeSql();
    }

    /**
     * M_FDB商品関連_企業のレコード削除処理。
     *
     * @param array $requestData 画面からのリクエストデータ
     * @throws AspitDatabaseException DBエラー発生時
     */
    private function deleteFdbRelationInfoKigyo(array $requestData)
    {
        //・食材マスタから遷移時のみ削除する
        if (!$this->notEmpty($requestData['shiiresakiShokuzaiCode'])) {
            return;
        }

        //SQL構築
        $sql = <<<SQL
DELETE FROM [M_FDB商品関連_企業]
 WHERE [業者CD] = :shiiresakiCode
 AND [企業CD] = :kigyoCode
 AND [業者食材CD] = :shiiresakiShokuzaiCode
SQL;
        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindIntValue('shiiresakiCode', $requestData['shiiresakiCode']);
        $stmt->bindIntValue('kigyoCode', $this->getAspitSession()->workComCode());
        $stmt->bindStrValue('shiiresakiShokuzaiCode', $requestData['shiiresakiShokuzaiCode']);
        //DELETE実行
        $stmt->executeSql();
    }

    /**
     * 一時保存データのレコード削除処理。
     *
     * @param array  $requestData    画面からのリクエストデータ
     * @param string $updateDateTime 更新日時
     * @throws AspitDatabaseException DBエラー発生時
     */
    public function deleteRecordsByTemp(array $requestData, string $updateDateTime)
    {
        //参照元：TMP or WM or 承認前
        $fdbTableType = $this->getFdbTableType($requestData);
        $criteria = $this->getFdbDataCriteria($fdbTableType, $requestData);
        //・FDB情報、その他情報の削除
        switch ($fdbTableType) {
            case self::FDB_TABLE_TYPE_WORK:
                $this->deleteWorkFdbInfo($criteria);
                $this->deleteWMShohinInfoEntry($criteria);
                break;
            case self::FDB_TABLE_TYPE_TEMP:
                $this->deleteFdbInfo($fdbTableType, $criteria);
                $this->deleteTMPShohinInfoEntry($criteria);
                break;
            case self::FDB_TABLE_TYPE_SHONIN:
                //・M_FDB商品情報登録_承認前のマージ
                $this->mergeUnapprovedShohinInfoEntry($criteria, $updateDateTime);
                break;
            default:
                break;
        }
    }

    //endregion

    //region 一時保存機能での利用を想定したメソッド

    /**
     * 一時保存のFDB情報レコード更新処理。
     *
     * @param array  $requestData    画面からのリクエストデータ
     * @param array  $primaryKeys    主キー（業者CD, 企業CD, メーカーコード, プライベートコード, 共通商品コード）
     * @param array  $makerInfo      メーカー情報
     * @param string $updateDateTime 更新日時
     * @return int 登録件数
     * @throws AspitDatabaseException DBエラー発生時
     */
    public function updateRecordsByTemporary(array $requestData, array $primaryKeys, array $makerInfo, string $updateDateTime): int
    {
        $aspitSession = $this->getAspitSession();
        $createDateTime = $requestData['createDateTime'];

        //参照元：WM
        $fromTableType = self::FDB_TABLE_TYPE_WORK;
        $fromCriteria = $primaryKeys + [
                'createDateTime' => $createDateTime,
                'aspitId'        => $this->getAspitID(),
            ];
        //登録先：TMP
        $toTableType = self::FDB_TABLE_TYPE_TEMP;
        $toCriteria = $primaryKeys + [
                'userId'         => $makerInfo['関連ﾕｰｻﾞID'] ?: $aspitSession->logonUserId(),
                'createDateTime' => $updateDateTime,
            ];

        $count = 0;
        //・FDB情報を複写
        $count += $this->updateFdbInfoAsCopy($fromTableType, $fromCriteria, $toTableType, $toCriteria);
        //・FDB商品情報登録を登録
        $this->insertShohinInfoEntry($fromTableType, $fromCriteria, $toTableType, $toCriteria);

        //・一時保存情報を削除
        $this->deleteTMPFdbInfo($createDateTime);

        //・ASPITメーカーCDを更新
        $this->updateAspitMakerCode($toTableType, $toCriteria);

        if ($requestData['isMaker']) {
            //・抽出用仕入先CD、ASPITメーカーCD
            $shiiresakiCode = $aspitSession->workUserType() === UserType::MAKER ? '0' : $aspitSession->workComCode();
            $aspitMakerCode = $aspitSession->workUserType() === UserType::MAKER ? $aspitSession->workComCode() : '0';
            $fromCriteria['shiiresakiCode'] = $shiiresakiCode;
            $fromCriteria['aspitMakerCode'] = $aspitMakerCode;
            $toCriteria['shiiresakiCode'] = $shiiresakiCode;
            $toCriteria['aspitMakerCode'] = $aspitMakerCode;
            //・公開設定を更新
            $count += $this->updateFdbPublishSettingAsCopy($fromTableType, $fromCriteria, $toTableType, $toCriteria);
            $count += $this->updateFdbMakerEntryInAsCopy($fromTableType, $fromCriteria, $toTableType, $toCriteria);
        }

        return $count;
    }

    /**
     * TMPテーブルの削除処理。
     *
     * @param string $createDateTime ワーク作成日時
     * @throws AspitDatabaseException DBエラー発生時
     */
    private function deleteTMPFdbInfo(string $createDateTime)
    {
        //・一時保存情報取得
        //SQL構築
        $sql = <<<SQL
SELECT
 [TMP作成日時] AS [createDateTime]
,[業者CD] AS [gyoshaCode]
,[企業CD] AS [kigyoCode]
,[メーカーコード] AS [makerCode]
,[メーカープライベートコード] AS [makerPrivateCode]
,[共通商品コード] AS [commonShohinCode]
 FROM [WM_FDB一時保存情報] WITH(NOLOCK)
 WHERE [作成日時] = :createDateTime
 AND [AspitID] = :aspitId
SQL;
        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindStrValue('createDateTime', $createDateTime);
        $stmt->bindStrValue('aspitId', $this->getAspitID());
        //１行の全項目取得
        try {
            $data = $stmt->selectFirstRow();
        } catch (AspitNoRecordException $e) {
            //処理不要
            return;
        }

        //・FDB情報の削除
        $this->deleteFdbInfo(self::FDB_TABLE_TYPE_TEMP, $data);
        //・TMP_FDB商品情報登録の削除
        $this->deleteTMPShohinInfoEntry($data);

        //・WM_FDB一時保存情報の削除
        $this->deleteWMFdbTemporaryInfo($createDateTime);
    }

    /**
     * [WM_FDB一時保存情報]の登録処理。
     *
     * @param array  $criteria       抽出条件
     * @param string $createDateTime 作成日時
     * @throws AspitDatabaseException DBエラー発生時
     */
    private function insertWMFdbTemporaryInfo(array $criteria, string $createDateTime)
    {
        //・事前削除
        $this->deleteWMFdbTemporaryInfo($createDateTime);

        //SQL構築
        $sql = <<<SQL
INSERT INTO [WM_FDB一時保存情報] (
 [作成日時]
,[AspitID]
,[業者CD]
,[企業CD]
,[メーカーコード]
,[メーカープライベートコード]
,[共通商品コード]
,[TMP作成日時]
) VALUES (
 :createDateTime_1
,:aspitId
,:gyoshaCode
,:kigyoCode
,:makerCode
,:makerPrivateCode
,:commonShohinCode
,:createDateTime_2
)
SQL;
        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindStrValue('createDateTime_1', $createDateTime);
        $stmt->bindStrValue('aspitId', $this->getAspitID());
        $stmt->bindIntValue('gyoshaCode', $criteria['gyoshaCode']);
        $stmt->bindIntValue('kigyoCode', $criteria['kigyoCode']);
        $stmt->bindStrValue('makerCode', $criteria['makerCode']);
        $stmt->bindStrValue('makerPrivateCode', $criteria['makerPrivateCode']);
        $stmt->bindStrValue('commonShohinCode', $criteria['commonShohinCode']);
        $stmt->bindStrValue('createDateTime_2', $criteria['createDateTime']);
        //INSERT実行
        $stmt->executeSql();
    }

    /**
     * [WM_FDB一時保存情報]の削除処理。
     *
     * @param string $createDateTime 作成日時
     * @throws AspitDatabaseException DBエラー発生時
     */
    private function deleteWMFdbTemporaryInfo(string $createDateTime)
    {
        //SQL構築
        $sql = <<<SQL
DELETE FROM [WM_FDB一時保存情報]
 WHERE [作成日時] = :createDateTime
 AND [AspitID] = :aspitId
SQL;
        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindStrValue('createDateTime', $createDateTime);
        $stmt->bindStrValue('aspitId', $this->getAspitID());
        //DELETE実行
        $stmt->executeSql();
    }

    //endregion

    //region 公開設定の更新機能での利用を想定したメソッド
    /**
     * 公開設定のレコード更新処理。
     *
     * @param array  $requestData    画面からのリクエストデータ
     * @param array  $makerInfo      メーカー情報
     * @param string $updateDateTime 更新日時
     * @throws AspitDatabaseException DBエラー発生時
     */
    public function updatePublish(array $requestData, array $makerInfo, string $updateDateTime)
    {
        $aspitSession = $this->getAspitSession();

        //参照元：WM or M
        $fdbTableType = $this->getFdbTableType($requestData);
        $criteria = $this->getFdbDataCriteria($fdbTableType, $requestData) + [
                'shiiresakiCode' => $aspitSession->workUserType() === UserType::MAKER ? '0' : $aspitSession->workComCode(),
                'aspitMakerCode' => $aspitSession->workUserType() === UserType::MAKER ? $aspitSession->workComCode() : '0',
                'userId'         => $makerInfo['関連ﾕｰｻﾞID'] ?: $aspitSession->logonUserId(),
            ];

        //・公開設定の更新
        $this->mergeFdbPublishSetting($requestData['checkKigyo'], $fdbTableType, $criteria, $updateDateTime);
        $this->mergeFdbMakerEntryIn($requestData['checkGyosha'], $fdbTableType, $criteria, $updateDateTime);
    }

    /**
     * FDB公開商品設定のレコードマージ処理。
     * 以下に登録する。
     * ・[WM_FDB公開商品設定]
     * ・[M_FDB公開商品設定]
     *
     * @param array  $kigyoList      選択企業リスト
     * @param string $tableType      参照元テーブル区分
     * @param array  $criteria       参照元抽出条件
     * @param string $updateDateTime 更新日時
     * @throws AspitDatabaseException DBエラー発生時
     */
    private function mergeFdbPublishSetting(array $kigyoList, string $tableType, array $criteria, string $updateDateTime)
    {
        $isWork = $tableType === self::FDB_TABLE_TYPE_WORK;

        //・チェック無しなので削除
        if (!$this->notEmpty($kigyoList)) {
            if ($isWork) {
                $this->deleteWorkFdbDataPerTable('M_FDB公開商品設定', $criteria);
            } else {
                $this->deleteFdbPublishSetting($tableType, $criteria);
            }
            return;
        }

        //※2100個以上のパラメータを渡すとエラーになるので調整する。
        $recordList = [];
        $count = count($kigyoList);
        for ($idx = 0; $idx < $count; $idx++) {
            $record = [
                'kigyoCode' => $kigyoList[$idx],
            ];
            $recordList[] = $record;
        }
        $record500 = [];
        $record500List = [];
        foreach ($recordList as $record) {
            $record500[] = $record;
            if (count($record500) === 500) {
                $record500List[] = $record500;
                $record500 = [];
            }
        }
        if ($record500) {
            $record500List[] = $record500;
        }

        //SQL構築
        if ($isWork) {
            $baseSql = <<<SQL
MERGE INTO [WM_FDB公開商品設定] AS MAIN USING (
SELECT * FROM (
SELECT
 :createDateTime_01 AS [作成日時]
,:aspitId_01 AS [AspitID]
,:shiiresakiCode_01 AS [仕入先CD]
,:gyoshaCode_01 AS [業者CD]
,:makerCode_01 AS [メーカーコード]
,:makerPrivateCode_01 AS [メーカープライベートコード]
,:commonShohinCode_01 AS [共通商品コード]
 ) AS PKEY
 CROSS JOIN ( SELECT 0 AS [企業CD] ) AS CHECKLIST
) TMP
 ON  TMP.[作成日時] = MAIN.[作成日時]
 AND TMP.[AspitID] = MAIN.[AspitID]
 AND TMP.[仕入先CD] = MAIN.[仕入先CD]
 AND TMP.[企業CD] = MAIN.[企業CD]
 AND TMP.[業者CD] = MAIN.[業者CD]
 AND TMP.[メーカーコード] = MAIN.[メーカーコード]
 AND TMP.[メーカープライベートコード] = MAIN.[メーカープライベートコード]
 AND TMP.[共通商品コード] = MAIN.[共通商品コード]
 WHEN NOT MATCHED BY TARGET THEN
 INSERT
([作成日時]
,[AspitID]
,[仕入先CD]
,[企業CD]
,[業者CD]
,[メーカーコード]
,[メーカープライベートコード]
,[共通商品コード]
,[ﾕｰｻﾞID]
,[更新日付]
)
 VALUES
(TMP.[作成日時]
,TMP.[AspitID]
,TMP.[仕入先CD]
,TMP.[企業CD]
,TMP.[業者CD]
,TMP.[メーカーコード]
,TMP.[メーカープライベートコード]
,TMP.[共通商品コード]
,:userId
,:updateDateTime
)
 WHEN NOT MATCHED BY SOURCE
 AND MAIN.[作成日時] = :createDateTime_02
 AND MAIN.[AspitID] = :aspitId_02
 AND MAIN.[仕入先CD] = :shiiresakiCode_02
 AND MAIN.[業者CD] = :gyoshaCode_02
 AND MAIN.[メーカーコード] = :makerCode_02
 AND MAIN.[メーカープライベートコード] = :makerPrivateCode_02
 AND MAIN.[共通商品コード] = :commonShohinCode_02
 AND MAIN.[企業CD] NOT IN (:exclude_kigyoCode)
 THEN DELETE;
SQL;
        } else {
            $baseSql = <<<SQL
MERGE INTO [M_FDB公開商品設定] AS MAIN USING (
SELECT * FROM (
SELECT
 :shiiresakiCode_01 AS [仕入先CD]
,:gyoshaCode_01 AS [業者CD]
,:makerCode_01 AS [メーカーコード]
,:makerPrivateCode_01 AS [メーカープライベートコード]
,:commonShohinCode_01 AS [共通商品コード]
 ) AS PKEY
 CROSS JOIN ( SELECT 0 AS [企業CD] ) AS CHECKLIST
) TMP
 ON  TMP.[仕入先CD] = MAIN.[仕入先CD]
 AND TMP.[企業CD] = MAIN.[企業CD]
 AND TMP.[業者CD] = MAIN.[業者CD]
 AND TMP.[メーカーコード] = MAIN.[メーカーコード]
 AND TMP.[メーカープライベートコード] = MAIN.[メーカープライベートコード]
 AND TMP.[共通商品コード] = MAIN.[共通商品コード]
 WHEN NOT MATCHED BY TARGET THEN
 INSERT
([仕入先CD]
,[企業CD]
,[業者CD]
,[メーカーコード]
,[メーカープライベートコード]
,[共通商品コード]
,[ﾕｰｻﾞID]
,[更新日付]
)
 VALUES
(TMP.[仕入先CD]
,TMP.[企業CD]
,TMP.[業者CD]
,TMP.[メーカーコード]
,TMP.[メーカープライベートコード]
,TMP.[共通商品コード]
,:userId
,:updateDateTime
)
 WHEN NOT MATCHED BY SOURCE
 AND MAIN.[仕入先CD] = :shiiresakiCode_02
 AND MAIN.[業者CD] = :gyoshaCode_02
 AND MAIN.[メーカーコード] = :makerCode_02
 AND MAIN.[メーカープライベートコード] = :makerPrivateCode_02
 AND MAIN.[共通商品コード] = :commonShohinCode_02
 AND MAIN.[企業CD] NOT IN (:exclude_kigyoCode)
 THEN DELETE;
SQL;
        }
        foreach ($record500List as $record500) {
            $parameterInfoList = new ParameterInfoList();
            if ($isWork) {
                $parameterInfoList->addStrValue("createDateTime_01", $criteria['createDateTime']);
                $parameterInfoList->addStrValue("createDateTime_02", $criteria['createDateTime']);
                $parameterInfoList->addStrValue("aspitId_01", $criteria['aspitId']);
                $parameterInfoList->addStrValue("aspitId_02", $criteria['aspitId']);
            }
            $parameterInfoList->addIntValue("shiiresakiCode_01", $criteria['shiiresakiCode']);
            $parameterInfoList->addIntValue("shiiresakiCode_02", $criteria['shiiresakiCode']);
            $parameterInfoList->addIntValue("gyoshaCode_01", $criteria['gyoshaCode']);
            $parameterInfoList->addIntValue("gyoshaCode_02", $criteria['gyoshaCode']);
            $parameterInfoList->addStrValue("makerCode_01", $criteria['makerCode']);
            $parameterInfoList->addStrValue("makerCode_02", $criteria['makerCode']);
            $parameterInfoList->addStrValue("makerPrivateCode_01", $criteria['makerPrivateCode']);
            $parameterInfoList->addStrValue("makerPrivateCode_02", $criteria['makerPrivateCode']);
            $parameterInfoList->addStrValue("commonShohinCode_01", $criteria['commonShohinCode']);
            $parameterInfoList->addStrValue("commonShohinCode_02", $criteria['commonShohinCode']);
            $parameterInfoList->addStrValue("userId", $criteria['userId']);
            $parameterInfoList->addStrValue("updateDateTime", $updateDateTime);

            $selectList = [];
            foreach ($record500 as $key => $record) {
                $suffix = str_pad((string)$key, 3, '0', STR_PAD_LEFT);
                $selectList[] = "SELECT :kigyoCode_$suffix AS [企業CD]";
                $parameterInfoList->addIntValue("kigyoCode_$suffix", $record['kigyoCode']);
            }
            $sql = str_replace("SELECT 0 AS [企業CD]", implode(' UNION ', $selectList), $baseSql);

            $excludeList = [];
            foreach ($kigyoList as $key => $kigyoCode) {
                $suffix = str_pad((string)$key, 3, '0', STR_PAD_LEFT);
                $excludeList[] = ":exclude_kigyoCode_$suffix";
                $parameterInfoList->addIntValue("exclude_kigyoCode_$suffix", $kigyoCode);
            }
            $sql = str_replace(":exclude_kigyoCode", implode(',', $excludeList), $sql);

            //プリペアドステートメント
            $stmt = $this->prepare($sql);
            $stmt->bindParameterInfoList($parameterInfoList);
            $stmt->executeSql();
        }
    }

    /**
     * [WM_FDBﾒｰｶｰ登録商品_IN]のレコードマージ処理。
     *
     * @param array  $gyoshaList     選択業者リスト
     * @param string $tableType      参照元テーブル区分
     * @param array  $criteria       参照元抽出条件
     * @param string $updateDateTime 更新日時
     * @throws AspitDatabaseException DBエラー発生時
     */
    private function mergeFdbMakerEntryIn(array $gyoshaList, string $tableType, array $criteria, string $updateDateTime)
    {
        $isWork = $tableType === self::FDB_TABLE_TYPE_WORK;

        //・チェック無しなので削除
        if (!$this->notEmpty($gyoshaList)) {
            if ($isWork) {
                $this->deleteWorkFdbDataPerTable('M_FDBﾒｰｶｰ登録商品_IN', $criteria);
            } else {
                $this->deleteFdbMakerEntryIn($tableType, $criteria);
            }
            return;
        }

        //※2100個以上のパラメータを渡すとエラーになるので調整する。
        $recordList = [];
        $count = count($gyoshaList);
        for ($idx = 0; $idx < $count; $idx++) {
            $record = [
                'gyoshaCode' => $gyoshaList[$idx],
            ];
            $recordList[] = $record;
        }
        $record500 = [];
        $record500List = [];
        foreach ($recordList as $record) {
            $record500[] = $record;
            if (count($record500) === 500) {
                $record500List[] = $record500;
                $record500 = [];
            }
        }
        if ($record500) {
            $record500List[] = $record500;
        }

        //SQL構築
        if ($isWork) {
            $baseSql = <<<SQL
MERGE INTO [WM_FDBﾒｰｶｰ登録商品_IN] AS MAIN USING (
SELECT * FROM (
SELECT
 :createDateTime_01 AS [作成日時]
,:aspitId_01 AS [AspitID]
,:aspitMakerCode_01 AS [ASPITﾒｰｶｰCD]
,:makerCode_01 AS [メーカーコード]
,:makerPrivateCode_01 AS [メーカープライベートコード]
,:commonShohinCode_01 AS [共通商品コード]
 ) AS PKEY
 CROSS JOIN ( SELECT 0 AS [指定業者CD] ) AS CHECKLIST
) TMP
 ON  TMP.[作成日時] = MAIN.[作成日時]
 AND TMP.[AspitID] = MAIN.[AspitID]
 AND TMP.[ASPITﾒｰｶｰCD] = MAIN.[ASPITﾒｰｶｰCD]
 AND TMP.[メーカーコード] = MAIN.[メーカーコード]
 AND TMP.[メーカープライベートコード] = MAIN.[メーカープライベートコード]
 AND TMP.[共通商品コード] = MAIN.[共通商品コード]
 AND TMP.[指定業者CD] = MAIN.[指定業者CD]
 WHEN NOT MATCHED BY TARGET THEN
 INSERT
([作成日時]
,[AspitID]
,[ASPITﾒｰｶｰCD]
,[メーカーコード]
,[メーカープライベートコード]
,[共通商品コード]
,[指定業者CD]
,[非公開ﾌﾗｸﾞ]
,[FDB取込ﾌﾗｸﾞ]
,[ﾕｰｻﾞID]
,[更新日付]
)
 VALUES
(TMP.[作成日時]
,TMP.[AspitID]
,TMP.[ASPITﾒｰｶｰCD]
,TMP.[メーカーコード]
,TMP.[メーカープライベートコード]
,TMP.[共通商品コード]
,TMP.[指定業者CD]
,0
,0
,:userId
,:updateDateTime
)
 WHEN NOT MATCHED BY SOURCE
 AND MAIN.[作成日時] = :createDateTime_02
 AND MAIN.[AspitID] = :aspitId_02
 AND MAIN.[ASPITﾒｰｶｰCD] = :aspitMakerCode_02
 AND MAIN.[メーカーコード] = :makerCode_02
 AND MAIN.[メーカープライベートコード] = :makerPrivateCode_02
 AND MAIN.[共通商品コード] = :commonShohinCode_02
 AND MAIN.[指定業者CD] NOT IN (:exclude_gyoshaCode)
 THEN DELETE;
SQL;
        } else {
            $baseSql = <<<SQL
MERGE INTO [M_FDBﾒｰｶｰ登録商品_IN] AS MAIN USING (
SELECT * FROM (
SELECT
 :aspitMakerCode_01 AS [ASPITﾒｰｶｰCD]
,:makerCode_01 AS [メーカーコード]
,:makerPrivateCode_01 AS [メーカープライベートコード]
,:commonShohinCode_01 AS [共通商品コード]
 ) AS PKEY
 CROSS JOIN ( SELECT 0 AS [指定業者CD] ) AS CHECKLIST
) TMP
 ON  TMP.[ASPITﾒｰｶｰCD] = MAIN.[ASPITﾒｰｶｰCD]
 AND TMP.[メーカーコード] = MAIN.[メーカーコード]
 AND TMP.[メーカープライベートコード] = MAIN.[メーカープライベートコード]
 AND TMP.[共通商品コード] = MAIN.[共通商品コード]
 AND TMP.[指定業者CD] = MAIN.[指定業者CD]
 WHEN NOT MATCHED BY TARGET THEN
 INSERT
([ASPITﾒｰｶｰCD]
,[メーカーコード]
,[メーカープライベートコード]
,[共通商品コード]
,[指定業者CD]
,[非公開ﾌﾗｸﾞ]
,[FDB取込ﾌﾗｸﾞ]
,[ﾕｰｻﾞID]
,[更新日付]
)
 VALUES
(TMP.[ASPITﾒｰｶｰCD]
,TMP.[メーカーコード]
,TMP.[メーカープライベートコード]
,TMP.[共通商品コード]
,TMP.[指定業者CD]
,0
,0
,:userId
,:updateDateTime
)
 WHEN NOT MATCHED BY SOURCE
 AND MAIN.[ASPITﾒｰｶｰCD] = :aspitMakerCode_02
 AND MAIN.[メーカーコード] = :makerCode_02
 AND MAIN.[メーカープライベートコード] = :makerPrivateCode_02
 AND MAIN.[共通商品コード] = :commonShohinCode_02
 AND MAIN.[指定業者CD] NOT IN (:exclude_gyoshaCode)
 THEN DELETE;
SQL;
        }

        foreach ($record500List as $record500) {
            $parameterInfoList = new ParameterInfoList();
            if ($isWork) {
                $parameterInfoList->addStrValue("createDateTime_01", $criteria['createDateTime']);
                $parameterInfoList->addStrValue("createDateTime_02", $criteria['createDateTime']);
                $parameterInfoList->addStrValue("aspitId_01", $criteria['aspitId']);
                $parameterInfoList->addStrValue("aspitId_02", $criteria['aspitId']);
            }
            $parameterInfoList->addIntValue("aspitMakerCode_01", $criteria['aspitMakerCode']);
            $parameterInfoList->addIntValue("aspitMakerCode_02", $criteria['aspitMakerCode']);
            $parameterInfoList->addStrValue("makerCode_01", $criteria['makerCode']);
            $parameterInfoList->addStrValue("makerCode_02", $criteria['makerCode']);
            $parameterInfoList->addStrValue("makerPrivateCode_01", $criteria['makerPrivateCode']);
            $parameterInfoList->addStrValue("makerPrivateCode_02", $criteria['makerPrivateCode']);
            $parameterInfoList->addStrValue("commonShohinCode_01", $criteria['commonShohinCode']);
            $parameterInfoList->addStrValue("commonShohinCode_02", $criteria['commonShohinCode']);
            $parameterInfoList->addStrValue("userId", $criteria['userId']);
            $parameterInfoList->addStrValue("updateDateTime", $updateDateTime);

            $selectList = [];
            foreach ($record500 as $key => $record) {
                $suffix = str_pad((string)$key, 3, '0', STR_PAD_LEFT);
                $selectList[] = "SELECT :gyoshaCode_$suffix AS [指定業者CD]";
                $parameterInfoList->addIntValue("gyoshaCode_$suffix", $record['gyoshaCode']);
            }
            $sql = str_replace("SELECT 0 AS [指定業者CD]", implode(' UNION ', $selectList), $baseSql);

            $excludeList = [];
            foreach ($gyoshaList as $key => $gyoshaCode) {
                $suffix = str_pad((string)$key, 3, '0', STR_PAD_LEFT);
                $excludeList[] = ":exclude_gyoshaCode_$suffix";
                $parameterInfoList->addIntValue("exclude_gyoshaCode_$suffix", $gyoshaCode);
            }
            $sql = str_replace(":exclude_gyoshaCode", implode(',', $excludeList), $sql);

            //プリペアドステートメント
            $stmt = $this->prepare($sql);
            $stmt->bindParameterInfoList($parameterInfoList);
            $stmt->executeSql();
        }
    }

    //endregion

    //region 承認機能での利用を想定したメソッド

    /**
     * 承認処理。
     *
     * @param array  $requestData    画面からのリクエストデータ
     * @param array  $makerInfo      メーカー情報
     * @param string $updateDateTime 更新日時
     * @return array [最終承認フラグ, 企業商品フラグ]
     * @throws AspitDatabaseException DBエラー発生時
     */
    public function updateRecordsByShonin(array $requestData, array $makerInfo, string $updateDateTime): array
    {
        $approvedRequestId = (int)$requestData['approvedRequestId'];

        //・承認ルートCD指定時、M_FDB商品情報_承認依頼を更新
        if ($this->notEmpty($requestData['shoninRouteCode'])) {
            $this->updateFdbShoninRequest($approvedRequestId, $requestData['shoninRouteCode']);
        }

        //▼▼▼ M_FDB商品情報_承認依頼の承認ルートCDが確定していることが前提 ▼▼▼

        //・次の承認依頼情報を取得
        $nextInfo = $this->selectNextApprovedRequestInfo($approvedRequestId);

        //・初回承認依頼時の 企業CD or 業者CD を取得
        $unapprovedInfo = $this->selectComCodeByUnapproved($approvedRequestId);
        $toTableType = $unapprovedInfo['tableType'];
        $toCriteria = [
            'kigyoCode'        => $unapprovedInfo['comCode'] ?: '0',
            'gyoshaCode'       => $unapprovedInfo['comCode'] ?: '0',
            'makerCode'        => $requestData['makerCode'],
            'makerPrivateCode' => $requestData['makerPrivateCode'],
            'commonShohinCode' => $requestData['commonShohinCode'],
        ];

        //・排他ロック（最終承認時にテーブル更新がある）
        if (!$nextInfo['isExist']) {
            $this->lockFdbTable($toTableType, $toCriteria);
        }

        // '---------------------------------------------------
        // ' 承認依頼の登録
        // '---------------------------------------------------
        //・M_FDB商品情報_承認履歴を更新
        $this->updateFdbShoninHistory($approvedRequestId, $updateDateTime, 1);

        //・M_FDB商品情報_承認履歴を登録
        if ($this->insertFdbShoninHistory($approvedRequestId, $nextInfo) > 0) {
            //・M_FDB商品情報_承認依頼.仕入先CD or 企業CD を更新
            $this->updateFdbShoninRequestAsNextComCode($approvedRequestId, $nextInfo);
            //次の承認依頼先が存在する場合、処理中断
            return [false, false];
        }

        // '---------------------------------------------------
        // ' FDB情報の登録（最終承認時）
        // '---------------------------------------------------
        //参照元：承認前
        $fromTableType = self::FDB_TABLE_TYPE_SHONIN;
        $fromCriteria = $this->getFdbDataCriteria($fromTableType, $requestData);
        //登録先：企業 or 通常
        // （排他ロック時に取得したものを流用しつつ上書き）
        //$toTableType = ...
        $toCriteria += [
            'userId'         => $makerInfo['関連ﾕｰｻﾞID'] ?: $this->getAspitSession()->logonUserId(),
            'createDateTime' => $updateDateTime,
        ];
        //履歴テーブルの登録
        $this->insertFdbDataHistory($fromTableType, $fromCriteria, $toTableType, $toCriteria);
        //FDB情報の複写
        $this->updateFdbInfoAsCopy($fromTableType, $fromCriteria, $toTableType, $toCriteria);

        //・登録先のテーブルにより、実施する処理を制御。
        if ($toTableType === self::FDB_TABLE_TYPE_KIGYO) {
            //・M_FDB商品関連_企業の登録
            $this->mergeFdbRelationInfoKigyoByShonin($approvedRequestId, $toCriteria);
            //[最終承認フラグ=true, 企業商品フラグ=true]
            return [true, true];
        } else {
            //・公開設定テーブルの更新を行う
            //※※承認前の登録：承認依頼時のユーザがPB商品登録用モジュールを使用している場合、承認依頼に関わる仕入先・企業を登録する。
            [$userType, $aspitMakerCode, $shiiresakiCode] = $this->insertUnapprovedPublishToPBModule($approvedRequestId, $toCriteria);

            //・PB商品登録用モジュール用でない場合、承認前から取得
            if (!$this->notEmpty($aspitMakerCode) && !$this->notEmpty($shiiresakiCode)) {
                //承認依頼時のASPITメーカーCDと仕入先CDを取得
                [$userType, $aspitMakerCode, $shiiresakiCode] = $this->selectAspitMakerCodeAndShiiresakiCodeByUnapproved($approvedRequestId);
            }

            //参照元：承認前
            $fromCriteria['shiiresakiCode'] = $shiiresakiCode;
            $fromCriteria['aspitMakerCode'] = $aspitMakerCode;
            //登録先：通常
            $toTableType = self::FDB_TABLE_TYPE_MAIN;
            $toCriteria['shiiresakiCode'] = $shiiresakiCode;
            $toCriteria['aspitMakerCode'] = $aspitMakerCode;

            //・公開設定の履歴テーブル登録
            $this->insertFdbPublishHistory($fromTableType, $fromCriteria, $toTableType, $toCriteria, $userType);

            //・公開設定を複写
            $this->updateFdbPublishSettingAsCopy($fromTableType, $fromCriteria, $toTableType, $toCriteria, $userType);
            $this->updateFdbMakerEntryInAsCopy($fromTableType, $fromCriteria, $toTableType, $toCriteria);

            //[最終承認フラグ=true, 企業商品フラグ=false]
            return [true, false];
        }
    }

    /**
     * [M_FDB商品情報_承認依頼]の登録処理。
     *
     * @param array  $primaryKeys     主キー（業者CD, メーカーコード, プライベートコード, 共通商品コード）
     * @param string $shoninRouteCode 承認ルートCD
     * @return string 承認依頼ID
     * @throws AspitDatabaseException DBエラー発生時
     */
    private function insertFdbShoninRequest(array $primaryKeys, string $shoninRouteCode): string
    {
        $aspitSession = $this->getAspitSession();

        //SQL構築
        $sql = <<<SQL
INSERT INTO [M_FDB商品情報_承認依頼] (
 [メーカーCD]
,[メーカー承認ルートCD]
,[業者CD]
,[メーカーコード]
,[メーカープライベートコード]
,[共通商品コード]
) VALUES (
 :workComCode
,:shoninRouteCode
,:gyoshaCode
,:makerCode
,:makerPrivateCode
,:commonShohinCode
)
SQL;
        switch ($aspitSession->workUserType()) {
            case UserType::SHIIRE:
                $sql = str_replace('メーカーCD', '仕入先CD', $sql);
                $sql = str_replace('メーカー承認ルートCD', '仕入先承認ルートCD', $sql);
                break;
            case UserType::MAKER:
                break;
            default:
                $sql = str_replace('メーカーCD', '企業CD', $sql);
                $sql = str_replace('メーカー承認ルートCD', '企業承認ルートCD', $sql);
                break;
        }
        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindIntValue('workComCode', $aspitSession->workComCode());
        $stmt->bindIntValue('shoninRouteCode', $shoninRouteCode);
        $stmt->bindIntValue('gyoshaCode', $primaryKeys['gyoshaCode']);
        $stmt->bindStrValue('makerCode', $primaryKeys['makerCode']);
        $stmt->bindStrValue('makerPrivateCode', $primaryKeys['makerPrivateCode']);
        $stmt->bindStrValue('commonShohinCode', $primaryKeys['commonShohinCode']);
        //INSERT実行
        $rowCount = $stmt->executeSql();
        if ($rowCount > 0) {
            //処理IDの取得
            $approvedRequestId = $this->conn->lastInsertId();
            if (is_numeric($approvedRequestId)) {
                return $approvedRequestId;
            } else {
                throw new AspitDatabaseUnexpectedException();
            }
        } else {
            throw new AspitDatabaseUnexpectedException();
        }
    }

    /**
     * [M_FDB商品情報_承認依頼]の更新処理。
     *
     * @param int    $requestId       承認依頼ID
     * @param string $shoninRouteCode 承認ルートCD
     * @throws AspitDatabaseException DBエラー発生時
     */
    private function updateFdbShoninRequest(int $requestId, string $shoninRouteCode)
    {
        //SQL構築
        $sql = <<<SQL
UPDATE [M_FDB商品情報_承認依頼] SET
 [メーカー承認ルートCD] = :shoninRouteCode
 WHERE [承認依頼ID] = :requestId
SQL;
        switch ($this->getAspitSession()->workUserType()) {
            case UserType::SHIIRE:
                $sql = str_replace('メーカー承認ルートCD', '仕入先承認ルートCD', $sql);
                break;
            case UserType::MAKER:
                break;
            default:
                $sql = str_replace('メーカー承認ルートCD', '企業承認ルートCD', $sql);
                break;
        }
        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindIntValue('shoninRouteCode', $shoninRouteCode);
        $stmt->bindIntValue('requestId', $requestId);
        //UPDATE実行
        $stmt->executeSql();
    }

    /**
     * 次の承認が承認依頼先となる場合の[M_FDB商品情報_承認依頼]の更新処理。
     *
     * @param int   $requestId 承認依頼ID
     * @param array $nextInfo  次の承認依頼情報
     * @throws AspitDatabaseException DBエラー発生時
     */
    private function updateFdbShoninRequestAsNextComCode(int $requestId, array $nextInfo)
    {
        //・次の承認が承認依頼先でない場合、更新しない。
        if ($nextInfo['step'] > '0') {
            return;
        }

        //SQL構築
        $sql = <<<SQL
UPDATE [M_FDB商品情報_承認依頼] SET
 [仕入先CD] = :comCode
 WHERE [承認依頼ID] = :requestId
SQL;
        if ($this->getAspitSession()->workUserType() === UserType::SHIIRE) {
            $sql = str_replace('仕入先CD', '企業CD', $sql);
        }
        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindIntValue('comCode', $nextInfo['kigyoCode']);
        $stmt->bindIntValue('requestId', $requestId);
        //UPDATE実行
        $stmt->executeSql();
    }

    /**
     * [M_FDB商品情報_承認履歴]の登録処理。
     *
     * ・商品を登録したユーザと処理日時を保持しておくためのレコードを登録する
     * ・承認段階＝0、承認ステータス＝1（承認済）を固定で登録する。
     *
     * @param int    $approvedRequestId 承認依頼ID
     * @param bool   $isUpdate          商品の更新判定
     * @param string $updateDateTime    更新日時
     * @throws AspitDatabaseException DBエラー発生時
     */
    private function insertFdbShoninHistoryAsNew(int $approvedRequestId, bool $isUpdate, string $updateDateTime)
    {
        $aspitSession = $this->getAspitSession();

        //SQL構築
        $sql = <<<SQL
INSERT INTO [M_FDB商品情報_承認履歴] (
 [承認依頼ID]
,[承認担当利用者区分]
,[承認段階]
,[ステータス]
,[承認ステータス]
,[承認担当企業CD]
,[処理日時]
,[処理ユーザID]
,[処理ユーザ企業CD]
) VALUES (
 :approvedRequestId
,:workUserType
,0
,:status
,1
,:approvedComCode
,:dateTime
,:logonUserId
,:workComCode
)
SQL;
        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindIntValue('approvedRequestId', $approvedRequestId);
        $stmt->bindIntValue('workUserType', $aspitSession->workUserType());
        $stmt->bindIntValue('status', $isUpdate ? 2 : 1);
        $stmt->bindIntValue('approvedComCode', $aspitSession->workComCode());
        $stmt->bindStrValue('dateTime', $updateDateTime);
        $stmt->bindStrValue('logonUserId', $aspitSession->logonUserId());
        $stmt->bindIntValue('workComCode', $aspitSession->workComCode());
        //INSERT実行
        $stmt->executeSql();
    }

    /**
     * 次の承認依頼先情報の取得処理。
     *
     * @param int $requestId 承認依頼ID
     * @return array 次の承認依頼先情報
     * @throws AspitDatabaseException DBエラー発生時
     */
    private function selectNextApprovedRequestInfo(int $requestId): array
    {
        //SQL構築
        $sql = <<<SQL
SELECT
 ISNULL([M_FDB承認ルート詳細].[承認段階], 0) AS [次承認段階]
,ISNULL([M_FDB承認ルート].[承認依頼先ユーザ企業CD], 0) AS [承認依頼先ユーザ企業CD]
,ISNULL([M_FDB承認ルート].[承認依頼先ユーザID], '') AS [承認依頼先ユーザID]
 FROM [M_FDB承認ルート] WITH(NOLOCK)
 INNER JOIN (
    SELECT TOP 1
     CASE
     WHEN [M_FDB商品情報_承認履歴].[承認担当利用者区分] = 6 THEN [M_FDB商品情報_承認依頼].[メーカーCD]
     WHEN [M_FDB商品情報_承認履歴].[承認担当利用者区分] = 2 THEN [M_FDB商品情報_承認依頼].[仕入先CD]
     WHEN [M_FDB商品情報_承認履歴].[承認担当利用者区分] = 3 THEN [M_FDB商品情報_承認依頼].[企業CD]
     ELSE NULL END AS [企業CD]
    ,CASE
     WHEN [M_FDB商品情報_承認履歴].[承認担当利用者区分] = 6 THEN [M_FDB商品情報_承認依頼].[メーカー承認ルートCD]
     WHEN [M_FDB商品情報_承認履歴].[承認担当利用者区分] = 2 THEN [M_FDB商品情報_承認依頼].[仕入先承認ルートCD]
     WHEN [M_FDB商品情報_承認履歴].[承認担当利用者区分] = 3 THEN [M_FDB商品情報_承認依頼].[企業承認ルートCD]
     ELSE NULL END AS [承認ルートCD]
    ,[M_FDB商品情報_承認履歴].[承認担当利用者区分] AS [利用者区分]
    ,[M_FDB商品情報_承認履歴].[承認段階] + 1 AS [次承認段階]
     FROM [M_FDB商品情報_承認依頼] WITH(NOLOCK)
     INNER JOIN [M_FDB商品情報_承認履歴] WITH(NOLOCK)
     ON [M_FDB商品情報_承認履歴].[承認依頼ID] = [M_FDB商品情報_承認依頼].[承認依頼ID]
     WHERE [M_FDB商品情報_承認依頼].[承認依頼ID] = :requestId
     ORDER BY
         CASE [M_FDB商品情報_承認履歴].[承認担当利用者区分] WHEN 3 THEN 1 WHEN 2 THEN 2 WHEN 6 THEN 3 ELSE NULL END
        ,[M_FDB商品情報_承認履歴].[承認段階] DESC
 ) AS [承認担当]
 ON [承認担当].[企業CD] = [M_FDB承認ルート].[企業CD]
 AND [承認担当].[利用者区分] = [M_FDB承認ルート].[利用者区分]
 AND [承認担当].[承認ルートCD] = [M_FDB承認ルート].[承認ルートCD]
 LEFT JOIN [M_FDB承認ルート詳細] WITH(NOLOCK)
 ON [M_FDB承認ルート詳細].[企業CD] = [M_FDB承認ルート].[企業CD]
 AND [M_FDB承認ルート詳細].[利用者区分] = [M_FDB承認ルート].[利用者区分]
 AND [M_FDB承認ルート詳細].[承認ルートCD] = [M_FDB承認ルート].[承認ルートCD]
 AND [M_FDB承認ルート詳細].[承認段階] = [承認担当].[次承認段階]
SQL;
        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindIntValue('requestId', $requestId);
        //１行の全項目取得
        try {
            $data = $stmt->selectFirstRow();
            return [
                'kigyoCode' => $data['承認依頼先ユーザ企業CD'],
                'step'      => $data['次承認段階'],
                'isExist'   => $data['次承認段階'] !== '0' || $data['承認依頼先ユーザID'] !== '',
            ];
        } catch (AspitNoRecordException $e) {
            //次の承認依頼先が無い
            return [
                'isExist' => false,
            ];
        }
    }

    /**
     * [M_FDB商品情報_承認履歴]の登録処理。
     *
     * @param int   $requestId 承認依頼ID
     * @param array $nextInfo  次の承認依頼情報
     * @return int 登録件数
     * @throws AspitDatabaseException DBエラー発生時
     */
    private function insertFdbShoninHistory(int $requestId, array $nextInfo = []): int
    {
        //・次の承認依頼情報を取得
        if (!$this->notEmpty($nextInfo)) {
            $nextInfo = $this->selectNextApprovedRequestInfo($requestId);
        }
        //・次の承認が無いので登録しない
        if (!$nextInfo['isExist']) {
            return 0;
        }

        $aspitSession = $this->getAspitSession();

        //SQL構築
        $sql = <<<SQL
INSERT INTO [M_FDB商品情報_承認履歴] (
 [承認依頼ID]
,[承認担当利用者区分]
,[承認段階]
,[ステータス]
,[承認ステータス]
,[承認担当企業CD]
) SELECT TOP 1
 [M_FDB商品情報_承認依頼].[承認依頼ID]
,[M_FDB商品情報_承認履歴].[承認担当利用者区分] AS [承認担当利用者区分]
,[M_FDB商品情報_承認履歴].[承認段階] + 1 AS [承認段階]
,[M_FDB商品情報_承認履歴].[ステータス]
,0
,[M_FDB商品情報_承認履歴].[承認担当企業CD] AS [承認担当企業CD]
 FROM [M_FDB商品情報_承認依頼] WITH(NOLOCK)
 INNER JOIN [M_FDB商品情報_承認履歴] WITH(NOLOCK)
 ON [M_FDB商品情報_承認履歴].[承認依頼ID] = [M_FDB商品情報_承認依頼].[承認依頼ID]
 WHERE [M_FDB商品情報_承認依頼].[承認依頼ID] = :requestId
 ORDER BY
    CASE [M_FDB商品情報_承認履歴].[承認担当利用者区分] WHEN 3 THEN 1 WHEN 2 THEN 2 WHEN 6 THEN 3 ELSE NULL END
    ,[M_FDB商品情報_承認履歴].[承認段階] DESC
SQL;
        //・次の承認段階がない場合、[承認段階]=1で登録
        if ($nextInfo['step'] === '0') {
            $sql = str_replace('[M_FDB商品情報_承認履歴].[承認担当利用者区分] AS [承認担当利用者区分]', ':approvedUserType', $sql);
            $sql = str_replace('[M_FDB商品情報_承認履歴].[承認段階] + 1 AS [承認段階]', ':approvedStep', $sql);
            $sql = str_replace('[M_FDB商品情報_承認履歴].[承認担当企業CD] AS [承認担当企業CD]', ':approvedComCode', $sql);
        }
        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindIntValue('requestId', $requestId);
        if ($nextInfo['step'] === '0') {
            $stmt->bindIntValue('approvedUserType', $aspitSession->workUserType() === UserType::MAKER ? UserType::SHIIRE : UserType::HONBU);
            $stmt->bindIntValue('approvedStep', 1);
            $stmt->bindIntValue('approvedComCode', $nextInfo['kigyoCode']);
        }
        //INSERT実行
        return $stmt->executeSql();
    }

    /**
     * [M_FDB商品情報_承認履歴]の更新処理。
     *
     * @param int    $requestId      承認依頼ID
     * @param string $updateDateTime 更新日時
     * @param int    $status         承認ステータス
     * @param string $message        却下理由
     * @return int 更新件数
     * @throws AspitDatabaseException DBエラー発生時
     */
    private function updateFdbShoninHistory(int $requestId, string $updateDateTime, int $status, string $message = ''): int
    {
        //SQL構築
        $sql = <<<SQL
UPDATE [M_FDB商品情報_承認履歴] SET
 [承認ステータス] = :status
,[処理日時] = :dateTime
,[処理ユーザID] = :logonUserId
,[処理ユーザ企業CD] = :workComCode
,[却下理由] = :message
 WHERE [承認依頼ID] = :requestId
 AND [承認ステータス] = 0
SQL;
        if ($message === '') {
            $sql = str_replace(',[却下理由] = :message', '', $sql);
        }
        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindIntValue('status', $status);
        $stmt->bindStrValue('dateTime', $updateDateTime);
        $stmt->bindStrValue('logonUserId', $this->getAspitSession()->logonUserId());
        $stmt->bindIntValue('workComCode', $this->getAspitSession()->workComCode());
        if ($message !== '') {
            $stmt->bindStrValue('message', $message);
        }
        $stmt->bindIntValue('requestId', $requestId);
        //UPDATE実行
        return $stmt->executeSql();
    }

    /**
     * [M_FDB商品情報_商品基本他_承認前]の[業者CD]取得処理。
     *
     * @param int $requestId 承認依頼ID
     * @return array キー項目
     * @throws AspitDatabaseException DBエラー発生時
     */
    private function selectComCodeByUnapproved(int $requestId): array
    {
        //SQL構築
        $sql = <<<SQL
SELECT
 [M_FDB商品情報_承認履歴].[承認担当利用者区分]
,[M_FDB商品情報_商品基本他_承認前].[業者CD]
 FROM [M_FDB商品情報_承認履歴] WITH(NOLOCK)
 INNER JOIN [M_FDB商品情報_商品基本他_承認前] WITH(NOLOCK)
 ON [M_FDB商品情報_商品基本他_承認前].[承認依頼ID] = [M_FDB商品情報_承認履歴].[承認依頼ID]
 WHERE [M_FDB商品情報_承認履歴].[承認依頼ID] = :requestId
 AND [M_FDB商品情報_承認履歴].[承認段階] = 0
SQL;
        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindIntValue('requestId', $requestId);
        //１行の全項目取得
        try {
            $data = $stmt->selectFirstRow();
            return [
                'tableType' => $data['承認担当利用者区分'] === UserType::HONBU ? self::FDB_TABLE_TYPE_KIGYO : self::FDB_TABLE_TYPE_MAIN,
                'comCode'   => $data['業者CD'],
            ];
        } catch (AspitNoRecordException $e) {
            //承認前の取得無し
            return [];
        }
    }

    /**
     * [M_FDB商品情報_承認依頼]を元にASPITﾒｰｶｰCDと仕入先CD取得処理。
     *
     * @param int $requestId 承認依頼ID
     * @return array [利用者区分, ASPITﾒｰｶｰCD, 仕入先CD]
     * @throws AspitDatabaseException DBエラー発生時
     */
    private function selectAspitMakerCodeAndShiiresakiCodeByUnapproved(int $requestId): array
    {
        //SQL構築
        $sql = <<<SQL
SELECT
 [M_FDB商品情報_承認履歴].[承認担当利用者区分]
,CASE WHEN [M_FDB商品情報_承認履歴].[承認担当利用者区分] = 6 THEN [M_FDB商品情報_承認依頼].[メーカーCD] ELSE 0 END AS [メーカーCD]
,CASE WHEN [M_FDB商品情報_承認履歴].[承認担当利用者区分] = 6 THEN 0 ELSE [M_FDB商品情報_承認依頼].[仕入先CD] END AS [仕入先CD]
 FROM [M_FDB商品情報_承認依頼] WITH(NOLOCK)
 INNER JOIN [M_FDB商品情報_承認履歴] WITH(NOLOCK)
 ON [M_FDB商品情報_承認履歴].[承認依頼ID] = [M_FDB商品情報_承認依頼].[承認依頼ID]
 WHERE [M_FDB商品情報_承認依頼].[承認依頼ID] = :requestId
 AND [M_FDB商品情報_承認履歴].[承認段階] = 0
SQL;
        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindIntValue('requestId', $requestId);
        //１行の全項目取得
        try {
            $data = $stmt->selectFirstRow();
            return [$data['承認担当利用者区分'], $data['メーカーCD'], $data['仕入先CD']];
        } catch (AspitNoRecordException $e) {
            //あり得ない
            throw new AspitDatabaseUnexpectedException();
        }
    }

    /**
     * PB商品登録用モジュールを考慮した承認前公開設定テーブルのレコード登録処理
     *
     * ・承認依頼時のユーザがPB商品登録用モジュールを使用している場合、承認前テーブルに登録する。
     * ・承認担当利用者区分ごとに登録するテーブルを制御。
     *   メーカー : M_FDBﾒｰｶｰ登録商品_IN_承認前, M_FDB公開商品設定_承認前
     *   仕入先  : M_FDB公開商品設定_承認前
     *   企業   : なし
     *
     * @param int   $requestId 承認依頼ID
     * @param array $criteria  抽出条件
     * @return array [利用者区分, メーカーCD, 仕入先CD]
     * @throws AspitDatabaseException DBエラー発生時
     */
    private function insertUnapprovedPublishToPBModule(int $requestId, array $criteria): array
    {
        //・承認依頼したユーザがPB商品登録用モジュールを使用しているかどうか判定する。
        //SQL構築
        $sql = <<<SQL
SELECT TOP 1
 [MNT_FDBモジュール管理].[モジュール区分]
,[M_FDB商品情報_承認履歴].[承認担当利用者区分]
,ISNULL([M_FDB商品情報_承認依頼].[メーカーCD], 0) AS [メーカーCD]
,ISNULL([M_FDB商品情報_承認依頼].[仕入先CD], 0) AS [仕入先CD]
,ISNULL([M_FDB商品情報_承認依頼].[企業CD], 0) AS [企業CD]
 FROM [MNT_FDBモジュール管理] WITH(NOLOCK)
 INNER JOIN [M_ﾒﾆｭｰ管理] WITH(NOLOCK)
 ON [M_ﾒﾆｭｰ管理].[ﾒﾆｭｰ番号] = [MNT_FDBモジュール管理].[ﾒﾆｭｰ番号]
 INNER JOIN [M_FDB商品情報_承認履歴] WITH(NOLOCK)
 ON [M_FDB商品情報_承認履歴].[処理ユーザ企業CD] = [M_ﾒﾆｭｰ管理].[企業CD]
 AND [M_FDB商品情報_承認履歴].[処理ユーザID] = [M_ﾒﾆｭｰ管理].[ﾕｰｻﾞID]
 INNER JOIN [M_FDB商品情報_承認依頼] WITH(NOLOCK)
 ON [M_FDB商品情報_承認依頼].[承認依頼ID] = [M_FDB商品情報_承認履歴].[承認依頼ID]
 WHERE [M_FDB商品情報_承認履歴].[承認依頼ID] = :requestId
 AND [M_FDB商品情報_承認履歴].[承認段階] = 0
 AND [MNT_FDBモジュール管理].[モジュール区分] IN (1, 2)
 ORDER BY [MNT_FDBモジュール管理].[モジュール区分] DESC
SQL;
        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindIntValue('requestId', $requestId);
        //１行の全項目取得
        try {
            $data = $stmt->selectFirstRow();
            if ($data['モジュール区分'] !== '2') {
                //PB商品登録用モジュールを使用していない
                return [];
            }
            if ($data['承認担当利用者区分'] !== UserType::MAKER && $data['承認担当利用者区分'] !== UserType::SHIIRE) {
                //企業の場合、承認前に登録しない
                return [];
            }
        } catch (AspitNoRecordException $e) {
            //PB商品登録用モジュールを使用していない
            return [];
        }

        //・承認した仕入先・企業を公開設定に登録する
        if ($data['承認担当利用者区分'] === UserType::MAKER && $data['仕入先CD'] > '0') {
            //SQL構築
            $sql = <<<SQL
INSERT INTO [M_FDBﾒｰｶｰ登録商品_IN_承認前] (
 [承認依頼ID]
,[ASPITﾒｰｶｰCD]
,[メーカーコード]
,[メーカープライベートコード]
,[共通商品コード]
,[指定業者CD]
,[非公開ﾌﾗｸﾞ]
,[FDB取込ﾌﾗｸﾞ]
,[ﾕｰｻﾞID]
,[更新日付]
) VALUES (
 :requestId
,:aspitMakerCode
,:makerCode
,:makerPrivateCode
,:commonShohinCode
,:gyoshaCode
,0
,0
,:userId
,:updateDateTime
);
SQL;
            //プリペアドステートメント
            $stmt = $this->prepare($sql);
            $stmt->bindIntValue('requestId', $requestId);
            $stmt->bindIntValue('aspitMakerCode', $data['メーカーCD']);
            $stmt->bindStrValue('makerCode', $criteria['makerCode']);
            $stmt->bindStrValue('makerPrivateCode', $criteria['makerPrivateCode']);
            $stmt->bindStrValue('commonShohinCode', $criteria['commonShohinCode']);
            $stmt->bindIntValue('gyoshaCode', $data['仕入先CD']);
            $stmt->bindStrValue('userId', $criteria['userId']);
            $stmt->bindStrValue('updateDateTime', $criteria['createDateTime']);
            //UPDATE実行
            $stmt->executeSql();
        }

        if ($data['企業CD'] > '0') {
            //SQL構築
            $sql = <<<SQL
INSERT INTO [M_FDB公開商品設定_承認前] (
 [承認依頼ID]
,[仕入先CD]
,[企業CD]
,[業者CD]
,[メーカーコード]
,[メーカープライベートコード]
,[共通商品コード]
,[ﾕｰｻﾞID]
,[更新日付]
) VALUES (
 :requestId
,:shiiresakiCode
,:kigyoCode
,:gyoshaCode
,:makerCode
,:makerPrivateCode
,:commonShohinCode
,:userId
,:updateDateTime
);
SQL;
            //プリペアドステートメント
            $stmt = $this->prepare($sql);
            $stmt->bindIntValue('requestId', $requestId);
            $stmt->bindIntValue('shiiresakiCode', $data['仕入先CD']);
            $stmt->bindIntValue('kigyoCode', $data['企業CD']);
            $stmt->bindIntValue('gyoshaCode', $criteria['gyoshaCode']);
            $stmt->bindStrValue('makerCode', $criteria['makerCode']);
            $stmt->bindStrValue('makerPrivateCode', $criteria['makerPrivateCode']);
            $stmt->bindStrValue('commonShohinCode', $criteria['commonShohinCode']);
            $stmt->bindStrValue('userId', $criteria['userId']);
            $stmt->bindStrValue('updateDateTime', $criteria['createDateTime']);
            //UPDATE実行
            $stmt->executeSql();
        }
        //・公開設定テーブルの登録に利用
        return [
            $data['承認担当利用者区分'],
            $data['メーカーCD'],
            $data['仕入先CD'],
        ];
    }

    /**
     * 最終承認時の[M_FDB商品関連_企業]のマージ処理。
     *
     * @param int   $requestId 承認依頼ID
     * @param array $criteria  抽出条件
     * @throws AspitDatabaseException DBエラー発生時
     */
    private function mergeFdbRelationInfoKigyoByShonin(int $requestId, array $criteria)
    {
        //SQL構築
        $sql = <<<SQL
MERGE INTO [M_FDB商品関連_企業] AS [MAIN] USING (
 SELECT *
 FROM [M_FDB商品関連_企業_承認前]
 WHERE [承認依頼ID] = :requestId
 ) AS [SUB] ON (
     [SUB].[業者CD] = [MAIN].[業者CD]
 AND [SUB].[企業CD] = [MAIN].[企業CD]
 AND [SUB].[業者食材CD] = [MAIN].[業者食材CD]
 )
 WHEN MATCHED THEN
 UPDATE SET
 [メーカーコード] = [SUB].[メーカーコード]
,[メーカープライベートコード] = [SUB].[メーカープライベートコード]
,[共通商品コード] = [SUB].[共通商品コード]
,[ITFコード] = [SUB].[ITFコード]
,[FDBFLG] = [SUB].[FDBFLG]
,[TBLFLG] = [SUB].[TBLFLG]
,[ﾕｰｻﾞID] = :userId_1
,[更新日付] = :updateDateTime_1
 WHEN NOT MATCHED THEN
 INSERT (
 [業者CD]
,[企業CD]
,[業者食材CD]
,[メーカーコード]
,[メーカープライベートコード]
,[共通商品コード]
,[ITFコード]
,[FDBFLG]
,[TBLFLG]
,[ﾕｰｻﾞID]
,[更新日付]
 ) VALUES (
 [SUB].[業者CD]
,[SUB].[企業CD]
,[SUB].[業者食材CD]
,[SUB].[メーカーコード]
,[SUB].[メーカープライベートコード]
,[SUB].[共通商品コード]
,[SUB].[ITFコード]
,[SUB].[FDBFLG]
,[SUB].[TBLFLG]
,:userId_2
,:updateDateTime_2
 )
;
SQL;
        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindIntValue('requestId', $requestId);
        $stmt->bindStrValue('userId_1', $criteria['userId']);
        $stmt->bindStrValue('updateDateTime_1', $criteria['createDateTime']);
        $stmt->bindStrValue('userId_2', $criteria['userId']);
        $stmt->bindStrValue('updateDateTime_2', $criteria['createDateTime']);
        //UPDATE実行
        $stmt->executeSql();

        //・承認前の削除
        //SQL構築
        $sql = <<<SQL
DELETE FROM [M_FDB商品関連_企業_承認前]
 WHERE [承認依頼ID] = :requestId
SQL;
        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindIntValue('requestId', $requestId);
        //DELETE実行
        $stmt->executeSql();
    }

    //endregion

    //region 却下機能での利用を想定したメソッド

    /**
     * 却下処理。
     *
     * @param array  $requestData    画面からのリクエストデータ
     * @param string $updateDateTime 更新日時
     * @return int 登録件数
     * @throws AspitDatabaseException DBエラー発生時
     */
    public function updateRecordsByReject(array $requestData, string $updateDateTime): int
    {
        //・却下処理
        return $this->updateFdbShohinHistoryByReject($requestData['approvedRequestId'], $updateDateTime, $requestData['rejectReason']);
    }

    /**
     * [M_FDB商品情報_承認履歴]の却下処理。
     *
     * @param string $requestId      承認依頼ID
     * @param string $updateDateTime 更新日時
     * @param string $message        却下理由
     * @return int 登録件数
     * @throws AspitDatabaseException DBエラー発生時
     */
    private function updateFdbShohinHistoryByReject(string $requestId, string $updateDateTime, string $message): int
    {
        //・M_FDB商品情報_承認履歴を却下
        $rowCount = $this->updateFdbShoninHistory((int)$requestId, $updateDateTime, 9, $message);
        //・却下処理が行われた場合はその時点までの承認者にメール送信を行う
        if ($rowCount > 0) {
            $this->insertRejectionMail((int)$requestId);
        }
        return $rowCount;
    }

    /**
     * 承認却下時の[L_ﾒｰﾙF]登録処理。
     *
     * @param int $requestId 承認依頼ID
     * @throws AspitDatabaseException DBエラー発生時
     */
    private function insertRejectionMail(int $requestId)
    {
        //・メール送信対象者を取得
        //SQL構築
        $sql = <<<SQL
SELECT
    [M_ユーザ].[利用者区分]
    , [M_ユーザ].[ﾒｰﾙｱﾄﾞﾚｽ]
    , COALESCE(TMP_企業.[企業名称], [M_仕入先].[仕入先名称], [M_ﾒｰｶｰ].[ﾒｰｶｰ名称]) AS [企業名称]
    , [M_FDB商品情報_承認履歴].[承認段階]
FROM
    [M_ユーザ] WITH (NOLOCK)
    INNER JOIN [M_FDB商品情報_承認履歴] WITH (NOLOCK)
        ON CASE WHEN [M_ユーザ].[利用者区分] = 4 THEN 3 ELSE [M_ユーザ].[利用者区分] END = [M_FDB商品情報_承認履歴].[承認担当利用者区分]
        AND [M_ユーザ].[企業CD] = [M_FDB商品情報_承認履歴].[承認担当企業CD]
        AND [M_ユーザ].[ﾕｰｻﾞID] = [M_FDB商品情報_承認履歴].[処理ユーザID]
        AND [M_FDB商品情報_承認履歴].[承認依頼ID] = :requestId
        AND [M_FDB商品情報_承認履歴].[承認ステータス] <> 9
    LEFT JOIN (
        SELECT
            [M_企業].[企業CD]
            , [M_店舗].[店舗CD]
            , [M_企業].[企業名称]
        FROM
            [M_企業] WITH (NOLOCK)
            INNER JOIN [M_店舗] WITH (NOLOCK)
                ON [M_企業].[企業CD] = [M_店舗].[企業CD]
    ) AS TMP_企業
        ON [M_ユーザ].[利用者区分] IN (3, 4)
        AND [M_ユーザ].[企業CD] = TMP_企業.[企業CD]
        AND [M_ユーザ].[店舗CD] = TMP_企業.[店舗CD]
    LEFT JOIN [M_仕入先] WITH (NOLOCK)
        ON [M_ユーザ].[利用者区分] = 2
        AND [M_ユーザ].[企業CD] = [M_仕入先].[仕入先CD]
    LEFT JOIN [M_ﾒｰｶｰ] WITH (NOLOCK)
        ON [M_ユーザ].[利用者区分] = 6
        AND [M_ユーザ].[企業CD] = [M_ﾒｰｶｰ].[ASPITﾒｰｶｰCD]
WHERE
    [M_ユーザ].[ﾒｰﾙｱﾄﾞﾚｽ] > ''
ORDER BY
    CASE [M_ユーザ].[利用者区分] WHEN 2 THEN 2 WHEN 3 THEN 3 WHEN 4 THEN 3 WHEN 6 THEN 1 ELSE 4 END
    , [M_FDB商品情報_承認履歴].[承認段階]
SQL;
        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindIntValue('requestId', $requestId);
        //複数項目取得
        $addressList = $stmt->selectArrayData();

        //・[L_ﾒｰﾙF]の登録
        $aspitSession = $this->getAspitSession();

        //送信対象者ごとにメール作成処理を行う
        foreach ($addressList as $record) {

            if ($record['承認段階'] === '0') {
                $title = '【食の安心情報】申請中の商品が却下されました';
            } else {
                $title = '【食の安心情報】承認した商品が却下されました';
            }
            $nameTo = $record['企業名称'];
            $userType = ($aspitSession->workUserType() === UserType::TENPO) ? UserType::HONBU : $aspitSession->workUserType();
            if ($record['利用者区分'] === $userType) {
                //承認者と却下者が同じ企業の場合はログオンユーザIDを当てはめる
                $nameFrom = $aspitSession->logonUserId();
            } else {
                //他社の却下時は却下を実行した企業の名称を当てはめる
                try {
                    switch ($userType) {
                        case UserType::HONBU:
                            $sql = "SELECT [企業名称] FROM [M_企業] WITH(NOLOCK) WHERE [企業CD] = :workComCode";
                            break;
                        case UserType::SHIIRE:
                            $sql = "SELECT [仕入先名称] FROM [M_仕入先] WITH(NOLOCK) WHERE [仕入先CD] = :workComCode";
                            break;
                        case UserType::MAKER:
                            $sql = "SELECT [ﾒｰｶｰ名称] FROM [M_ﾒｰｶｰ] WITH(NOLOCK) WHERE [ASPITﾒｰｶｰCD] = :workComCode";
                            break;
                        default:
                            //あり得ない
                            throw new AspitDatabaseUnexpectedException();
                    }
                    //プリペアドステートメント
                    $stmt = $this->prepare($sql);
                    $stmt->bindIntValue('workComCode', $aspitSession->workComCode());
                    //単一項目取得
                    $nameFrom = $stmt->selectFirstData();
                } catch (AspitNoRecordException $e) {
                    //あり得ない
                    throw new AspitDatabaseUnexpectedException();
                }
            }

            //メール送信内容構築
            $message = <<<MESSAGE
$title

いつも『食の安心情報サービス』をご利用いただきありがとうございます。

$nameFrom 様より、商品申請が却下されました。

※承認処理については、『商品情報承認履歴』をご確認ください。

詳細につきましては、ASPITをご参照くださいますようお願い申し上げます。

お問い合わせにつきましては、株式会社アスピットまでお願いいたします。
MESSAGE;

            //テキストを行区切りで配列化
            $message = str_replace(["\r\n", "\r", "\n"], "\n", $message);
            $messageList = explode("\n", $message);

            //SQL構築
            $sql = <<<SQL
INSERT
INTO [L_ﾒｰﾙF] (
    [ProgramID]
    , [ﾒｰﾙｱﾄﾞﾚｽ]
    , [行番号]
    , [企業名]
    , [ﾒｯｾｰｼﾞ]
    , [送信者ﾌﾗｸﾞ]
)
VALUES (
      :programId
    , :mailAddress
    , :rowNumber
    , :kigyoName
    , :message
    , '0'
);
SQL;

            //1行ずつレコードを登録
            foreach ($messageList as $key => $text) {
                //プリペアドステートメント
                $stmt = $this->prepare($sql);
                $stmt->bindStrValue('programId', $this->programId);
                $stmt->bindStrValue('mailAddress', $record['ﾒｰﾙｱﾄﾞﾚｽ']);
                $stmt->bindIntValue('rowNumber', ($key === array_key_last($messageList)) ? 99999 : $key);
                $stmt->bindStrValue('kigyoName', $nameTo);
                $stmt->bindStrValue('message', $text);
                $stmt->executeSql();
            }
        }
    }

    /**
     * [M_FDB商品情報_承認履歴]の自動却下処理。
     *
     * ・承認前テーブルを削除する
     *
     * @param array  $criteria       抽出条件
     * @param string $updateDateTime 更新日時
     * @throws AspitDatabaseException DBエラー発生時
     */
    private function updateFdbShohinHistoryByAutoReject(array $criteria, string $updateDateTime)
    {
        //・却下処理
        $this->updateFdbShohinHistoryByReject($criteria['approvedRequestId'], $updateDateTime, '承認中に行われた商品情報の変更操作により自動的に却下されました');
        //・M_FDB商品情報登録_承認前のマージ
        $this->mergeUnapprovedShohinInfoEntry($criteria, $updateDateTime);
    }

    /**
     * [M_FDB商品情報登録_承認前]のマージ処理。
     *
     * @param array  $criteria       抽出条件
     * @param string $updateDateTime 更新日時
     * @throws AspitDatabaseException DBエラー発生時
     */
    private function mergeUnapprovedShohinInfoEntry(array $criteria, string $updateDateTime)
    {
        $aspitSession = $this->getAspitSession();

        //・SQL
        $sql = <<<SQL
MERGE INTO [M_FDB商品情報登録_承認前] AS [WM] USING (
 SELECT
 :requestId AS [承認依頼ID]
,:gyoshaCode AS [業者CD]
,:makerCode AS [メーカーコード]
,:makerPrivateCode AS [メーカープライベートコード]
,:commonShohinCode AS [共通商品コード]
 ) AS [SUB] ON (
     [SUB].[承認依頼ID] = [WM].[承認依頼ID]
 AND [SUB].[業者CD] = [WM].[業者CD]
 AND [SUB].[メーカーコード] = [WM].[メーカーコード]
 AND [SUB].[メーカープライベートコード] = [WM].[メーカープライベートコード]
 AND [SUB].[共通商品コード] = [WM].[共通商品コード]
 )
 WHEN MATCHED THEN
 UPDATE SET
 [削除フラグ] = :deleteFlg_1
,[ﾕｰｻﾞID] = :userId_1
,[更新日付] = :updateDateTime_1
 WHEN NOT MATCHED THEN
 INSERT (
 [承認依頼ID]
,[業者CD]
,[メーカーコード]
,[メーカープライベートコード]
,[共通商品コード]
,[削除フラグ]
,[ﾕｰｻﾞID]
,[更新日付]
 ) VALUES (
 [SUB].[承認依頼ID]
,[SUB].[業者CD]
,[SUB].[メーカーコード]
,[SUB].[メーカープライベートコード]
,[SUB].[共通商品コード]
,:deleteFlg_2
,:userId_2
,:updateDateTime_2
 )
;
SQL;
        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindIntValue('requestId', $criteria['approvedRequestId']);
        $stmt->bindIntValue('gyoshaCode', $criteria['gyoshaCode']);
        $stmt->bindStrValue('makerCode', $criteria['makerCode']);
        $stmt->bindStrValue('makerPrivateCode', $criteria['makerPrivateCode']);
        $stmt->bindStrValue('commonShohinCode', $criteria['commonShohinCode']);
        $stmt->bindBoolValue('deleteFlg_1', true);
        $stmt->bindBoolValue('deleteFlg_2', true);
        $stmt->bindStrValue('userId_1', $aspitSession->logonUserId());
        $stmt->bindStrValue('userId_2', $aspitSession->logonUserId());
        $stmt->bindStrValue('updateDateTime_1', $updateDateTime);
        $stmt->bindStrValue('updateDateTime_2', $updateDateTime);
        //更新実行
        $stmt->executeSql();
    }

    //endregion

    //region 入力チェックバッチでの利用を想定したメソッド

    /**
     * W_バッチ実行経過、W_バッチ連携抽出条件の登録処理。
     *
     * @param array $requestData 画面からのリクエストデータ
     * @throws AspitDatabaseException DBエラー発生時
     */
    public function insertBatchProgressAndCriteria(array $requestData)
    {
        $aspitSession = $this->getAspitSession();
        $createDateTime = $requestData['createDateTime'];

        //・事前削除
        //SQL構築
        $sql = <<<SQL
DELETE FROM [W_バッチ実行経過]
 WHERE [作成日時] = :createDateTime
 AND [AspitId] = :aspitId
SQL;
        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindStrValue('createDateTime', $createDateTime);
        $stmt->bindStrValue('aspitId', $this->getAspitID());
        //DELETE実行
        $stmt->executeSql();

        //SQL構築
        $sql = <<<SQL
DELETE FROM [W_バッチ連携抽出条件]
 WHERE [作成日時] = :createDateTime
 AND [AspitId] = :aspitId
SQL;
        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindStrValue('createDateTime', $createDateTime);
        $stmt->bindStrValue('aspitId', $this->getAspitID());
        //DELETE実行
        $stmt->executeSql();

        //・[W_バッチ実行経過]の登録
        //SQL構築
        $sql = <<<SQL
INSERT INTO [W_バッチ実行経過] (
 [作成日時]
,[AspitId]
,[実行ユーザID]
,[ログオン利用者区分]
,[作業ユーザ企業CD]
,[作業ユーザ店舗CD]
) VALUES (
 :createDateTime
,:aspitId
,:logonUserId
,:workUserType
,:workComCode
,:workBrcCode
)
SQL;
        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindStrValue('createDateTime', $createDateTime);
        $stmt->bindStrValue('aspitId', $this->getAspitID());
        $stmt->bindStrValue('logonUserId', $aspitSession->logonUserId());
        $stmt->bindIntValue('workUserType', $aspitSession->workUserType());
        $stmt->bindIntValue('workComCode', $aspitSession->workComCode());
        $stmt->bindIntValue('workBrcCode', $aspitSession->workBrcCode());
        //INSERT実行
        $stmt->executeSql();

        //・[W_バッチ連携抽出条件]の登録
        $primaryKeys = $this->selectWMPrimaryKey($createDateTime);
        $optionCriteria = [
            'gyoshaCode'       => $primaryKeys['gyoshaCode'],
            'makerCode'        => $primaryKeys['makerCode'],
            'makerPrivateCode' => $primaryKeys['makerPrivateCode'],
            'commonItemCode'   => $primaryKeys['commonShohinCode'],
            'tblFlg'           => ($requestData['kigyoCode'] > '0' ? '1' : '0'),
        ];
        $batchCriteriaDao = new WBatchCriteriaDao($this->info);
        $batchCriteriaDao->insertCriteria($createDateTime, '', '', $optionCriteria);
    }

    /**
     * 処理ステータスの取得処理。
     *
     * ・[W_バッチ実行経過].[処理ステータス]を元に処理ステータスを導出する。
     *
     * @param string $createDateTime 作成日時
     * @return string [W_バッチ実行経過].[処理ステータス]
     * @throws AspitDatabaseException DBエラー発生時
     */
    public function selectWBatchProgressStatus(string $createDateTime): string
    {
        //SQL構築
        $sql = <<<SQL
SELECT [処理ステータス]
 FROM [W_バッチ実行経過] WITH(NOLOCK)
 WHERE 作成日時 = :createDateTime
 AND AspitId = :aspitId
SQL;
        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindStrValue('createDateTime', $createDateTime);
        $stmt->bindStrValue('aspitId', $this->getAspitID());
        //単一項目取得
        try {
            $status = (int)$stmt->selectFirstData();
            if ($status < 100) {
                //処理中
                return LStatusCode::STATUS_1;
            } else if ($status === 100) {
                //正常終了
                return LStatusCode::SUCCESSFUL;
            } else {
                return LStatusCode::NG;
            }
        } catch (AspitNoRecordException $e) {
            //あり得ない
            throw new AspitDatabaseUnexpectedException();
        }
    }

    /**
     * [W_バッチ実行経過].[処理ステータス]が100未満だった場合に、999(異常終了)に更新する処理。
     *
     * 入力チェックバッチ起動処理で起動エラーが発生した際に、処理中のレコードを異常終了にするために使用する。
     * この処理自体がエラー時用処理の為、この処理内でDBエラーが発生しても例外をthrowしない。
     *
     * @param string $createDateTime 作成日時
     */
    public function updateWBatchProgressStatus_ProcessingToFailed(string $createDateTime)
    {
        try {
            //SQL構築
            $sql = <<<SQL
UPDATE [W_バッチ実行経過] SET
 [処理ステータス] = 999
 WHERE [作成日時] = :createDateTime
   AND [AspitID] = :aspitId
   AND [処理ステータス] < 100
SQL;
            //プリペアドステートメント
            $stmt = $this->prepare($sql);
            $stmt->bindStrValue('createDateTime', $createDateTime);
            $stmt->bindStrValue('aspitId', $this->getAspitID());
            //DELETE実行
            $stmt->executeSql();
        } catch (AspitDatabaseException $e) {
            //エラーを無視する
        }
    }

    /**
     * エラー警告区分取得処理。
     *
     * @param string $createDateTime [WM_FDB商品情報登録ｴﾗｰ].[作成日時]
     * @return int エラー警告区分
     * @throws AspitDatabaseException DBエラー発生時
     */
    public function selectErrorKubun(string $createDateTime): int
    {
        //SQL構築
        $sql = <<<SQL
SELECT
 CASE
 WHEN EXISTS (SELECT * FROM [WM_FDB商品情報登録ｴﾗｰ] WITH(NOLOCK) WHERE [作成日時] = :createDateTime_1 AND [AspitID] = :aspitId_1 AND [警告ﾌﾗｸﾞ] = 0)
 THEN 0
 WHEN EXISTS (SELECT * FROM [WM_FDB商品情報登録ｴﾗｰ] WITH(NOLOCK) WHERE [作成日時] = :createDateTime_2 AND [AspitID] = :aspitId_2 AND [警告ﾌﾗｸﾞ] = 1)
 THEN 1
 ELSE 2
 END AS エラー警告区分
SQL;
        $aspitId = $this->getAspitSession()->aspitId();
        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindStrValue('createDateTime_1', $createDateTime);
        $stmt->bindStrValue('createDateTime_2', $createDateTime);
        $stmt->bindStrValue('aspitId_1', $aspitId);
        $stmt->bindStrValue('aspitId_2', $aspitId);

        try {
            //数値型単一項目取得
            return $stmt->selectCaluculateFirst();
        } catch (AspitNoRecordException $e) {
            throw new AspitDatabaseUnexpectedException();
        }
    }

    /**
     * 入力不備データリスト取得処理。
     *
     * @param string $createDateTime [WM_FDB商品情報登録ｴﾗｰ].[作成日時]
     * @param string $masterKeyCode  ﾏｽﾀ識別CD
     * @param int    $errorKubun     エラー警告区分
     * @return array 入力不備データリスト
     * @throws AspitDatabaseException DBエラー発生時
     */
    public function selectErrorDataList(string $createDateTime, string $masterKeyCode, int $errorKubun): array
    {
        if ($errorKubun === 0) {
            //SQL構築
            $sql = <<<SQL
SELECT DISTINCT
 [WM_FDB商品情報登録ｴﾗｰ].[マスタ区分] AS [masterKeyCode]
,[WM_FDB商品情報登録ｴﾗｰ].[SubKey] AS [subKey]
,[M_FDBﾏｽﾀ項目名管理].[ｶﾃｺﾞﾘｰCD] AS [categoryCode]
,[M_FDBﾏｽﾀ項目名管理].[項目連番] AS [columnNumber]
 FROM [WM_FDB商品情報登録ｴﾗｰ] WITH(NOLOCK)
 LEFT JOIN [M_FDBﾏｽﾀ項目名管理] WITH(NOLOCK)
 ON [M_FDBﾏｽﾀ項目名管理].[ﾏｽﾀ識別CD] = [WM_FDB商品情報登録ｴﾗｰ].[マスタ区分]
 AND [M_FDBﾏｽﾀ項目名管理].[項目名] = [WM_FDB商品情報登録ｴﾗｰ].[項目名]
 WHERE [WM_FDB商品情報登録ｴﾗｰ].[作成日時] = :createDateTime
 AND [WM_FDB商品情報登録ｴﾗｰ].[AspitID] = :aspitId
 AND [WM_FDB商品情報登録ｴﾗｰ].[警告ﾌﾗｸﾞ] = :errorKubun
SQL;
            if ($this->notEmpty($masterKeyCode)) {
                $sql .= ' AND [WM_FDB商品情報登録ｴﾗｰ].[マスタ区分] = :masterKeyCode ';
            }
            //プリペアドステートメント
            $stmt = $this->prepare($sql);
            $stmt->bindStrValue('createDateTime', $createDateTime);
            $stmt->bindStrValue('aspitId', $this->getAspitSession()->aspitId());
            $stmt->bindIntValue('errorKubun', $errorKubun);
            if ($this->notEmpty($masterKeyCode)) {
                $stmt->bindStrValue('masterKeyCode', $masterKeyCode);
            }
            //複数項目取得
            return $stmt->selectArrayData();
        } else {
            return [];
        }
    }

    //endregion

    //region load_layer_imageメソッドでの利用を想定したメソッド

    /**
     * [WM_FDB画像情報].[画像ファイル]の取得処理。
     *
     * ただし、[画像区分]が'G09'、'G10'、'G99'の場合は別のテーブルの画像を取得する
     * ○[画像区分]='G09'の場合
     * ・[WM_FDB商品情報_品質詳細].[製造工程図]
     * ○[画像区分]='G10'の場合
     * ・[WM_FDB商品情報_品質詳細].[品質規格と管理基準]
     * ○[画像区分]='G99'の場合
     * ・[WM_FDBASPIT添付ファイル].[添付ファイル]
     *
     * @param array $requestData 画面からのリクエストデータ
     * @return array ファイル情報
     * @throws AspitDatabaseException DBエラー発生時
     */
    public function selectFdbFileInfo(array $requestData): array
    {
        //・主キーを取得
        $primaryKeys = $this->selectWMPrimaryKey($requestData['createDateTime']);

        //SQL構築
        switch ($requestData['imageKubun']) {
            case 'G09':
                //SQL構築
                $sql = <<<SQL
SELECT [製造工程図_拡張子]
 FROM [WM_FDB商品情報_品質詳細] WITH(NOLOCK)
 WHERE [作成日時] = :createDateTime
 AND [AspitID] = :aspitId
 AND [業者CD] = :gyoshaCode
 AND [メーカーコード] = :makerCode
 AND [メーカープライベートコード] = :makerPrivateCode
 AND [共通商品コード] = :commonShohinCode
 AND ISNULL([製造工程図_拡張子], '') > ''
SQL;
                //プリペアドステートメント
                $stmt = $this->prepare($sql);
                $stmt->bindStrValue('createDateTime', $requestData['createDateTime']);
                $stmt->bindStrValue('aspitId', $this->getAspitID());
                $stmt->bindIntValue('gyoshaCode', $primaryKeys['gyoshaCode']);
                $stmt->bindStrValue('makerCode', $primaryKeys['makerCode']);
                $stmt->bindStrValue('makerPrivateCode', $primaryKeys['makerPrivateCode']);
                $stmt->bindStrValue('commonShohinCode', $primaryKeys['commonShohinCode']);
                break;
            case 'G10':
                //SQL構築
                $sql = <<<SQL
SELECT [品質規格と管理基準_拡張子]
 FROM [WM_FDB商品情報_品質詳細] WITH(NOLOCK)
 WHERE [作成日時] = :createDateTime
 AND [AspitID] = :aspitId
 AND [業者CD] = :gyoshaCode
 AND [メーカーコード] = :makerCode
 AND [メーカープライベートコード] = :makerPrivateCode
 AND [共通商品コード] = :commonShohinCode
 AND ISNULL([品質規格と管理基準_拡張子], '') > ''
SQL;
                //プリペアドステートメント
                $stmt = $this->prepare($sql);
                $stmt->bindStrValue('createDateTime', $requestData['createDateTime']);
                $stmt->bindStrValue('aspitId', $this->getAspitID());
                $stmt->bindIntValue('gyoshaCode', $primaryKeys['gyoshaCode']);
                $stmt->bindStrValue('makerCode', $primaryKeys['makerCode']);
                $stmt->bindStrValue('makerPrivateCode', $primaryKeys['makerPrivateCode']);
                $stmt->bindStrValue('commonShohinCode', $primaryKeys['commonShohinCode']);
                break;
            case 'G99':
                //SQL構築
                $sql = <<<SQL
SELECT [添付ファイル_拡張子]
 FROM [WM_FDBASPIT添付ファイル] WITH(NOLOCK)
 WHERE [作成日時] = :createDateTime
 AND [AspitID] = :aspitId
 AND [業者CD] = :gyoshaCode
 AND [メーカーコード] = :makerCode
 AND [メーカープライベートコード] = :makerPrivateCode
 AND [共通商品コード] = :commonShohinCode
 AND [添付ファイルCD] = :fileCode
 AND ISNULL([添付ファイル_拡張子], '') > ''
SQL;
                //プリペアドステートメント
                $stmt = $this->prepare($sql);
                $stmt->bindStrValue('createDateTime', $requestData['createDateTime']);
                $stmt->bindStrValue('aspitId', $this->getAspitID());
                $stmt->bindIntValue('gyoshaCode', $primaryKeys['gyoshaCode']);
                $stmt->bindStrValue('makerCode', $primaryKeys['makerCode']);
                $stmt->bindStrValue('makerPrivateCode', $primaryKeys['makerPrivateCode']);
                $stmt->bindStrValue('commonShohinCode', $primaryKeys['commonShohinCode']);
                $stmt->bindIntValue('fileCode', $requestData['fileCode']);
                break;
            default:
                $sql = <<<SQL
SELECT [拡張子]
 FROM [WM_FDB画像情報] WITH(NOLOCK)
 WHERE [作成日時] = :createDateTime
 AND [AspitID] = :aspitId
 AND [業者CD] = :gyoshaCode
 AND [メーカーコード] = :makerCode
 AND [メーカープライベートコード] = :makerPrivateCode
 AND [共通商品コード] = :commonShohinCode
 AND [画像区分] = :imageKubun
 AND ISNULL([拡張子], '') > ''
SQL;
                //プリペアドステートメント
                $stmt = $this->prepare($sql);
                $stmt->bindStrValue('createDateTime', $requestData['createDateTime']);
                $stmt->bindStrValue('aspitId', $this->getAspitID());
                $stmt->bindIntValue('gyoshaCode', $primaryKeys['gyoshaCode']);
                $stmt->bindStrValue('makerCode', $primaryKeys['makerCode']);
                $stmt->bindStrValue('makerPrivateCode', $primaryKeys['makerPrivateCode']);
                $stmt->bindStrValue('commonShohinCode', $primaryKeys['commonShohinCode']);
                $stmt->bindStrValue('imageKubun', $requestData['imageKubun']);
                break;
        }
        //単一項目取得用
        try {
            $extension = $stmt->selectFirstData();
            $isImage = in_array($extension, Fmf020Controller::IMAGE_TYPE_LIST) ? 1 : 0;
            $name = Fmf020FdbData::getCategoryInImage()[$requestData['imageKubun']] . ".$extension";
            //・URLを作成
            $url = AspitPath::getBaseUrlOfPhp() . '/food/safety/fdb-image/show-work';
            $url .= "?createDate={$requestData['createDateTime']}";
            $url .= "&gyoshaCode={$primaryKeys['gyoshaCode']}";
            $url .= "&makerCode={$primaryKeys['makerCode']}";
            $url .= "&makerPrivateCode={$primaryKeys['makerPrivateCode']}";
            $url .= "&commonItemCode={$primaryKeys['commonShohinCode']}";
            $url .= "&imageKubun={$requestData['imageKubun']}";
            $url .= "&fileCode={$requestData['fileCode']}";
            return [
                "fileIdUrl"   => $url,
                "fileIdName"  => $name,
                "fileIdImage" => $isImage,
            ];
        } catch (AspitNoRecordException $e) {
            //レコード無し時はデフォルト値
        }
        //デフォルト値返却
        return [
            "fileIdUrl"   => '',
            "fileIdName"  => '',
            "fileIdImage" => 0,
        ];
    }

    /**
     * [WM_FDB画像情報].[画像ファイル]の登録処理。
     *
     * ただし、[画像区分]が'G09'、'G10'、'G99'の場合は別のテーブルに画像を登録する
     * ○[画像区分]='G09'の場合
     * ・[WM_FDB商品情報_品質詳細].[製造工程図]
     * ○[画像区分]='G10'の場合
     * ・[WM_FDB商品情報_品質詳細].[品質規格と管理基準]
     * ○[画像区分]='G99'の場合
     * ・[WM_FDBASPIT添付ファイル].[添付ファイル]
     *
     * ※PDOでは取得できないため、SQLSrvドライバーを使用する
     *
     * @param string $serverName     DBサーバ名
     * @param array  $connectionInfo DB接続情報
     *                               [
     *                               'Database'=>DB名,
     *                               'UID'     =>DBユーザ,
     *                               'PWD'     =>DBパスワード,
     *                               ]
     * @param array  $requestData    画面からのリクエストデータ
     * @param array  $primaryKeys    主キー（業者CD, メーカーコード, プライベートコード, 共通商品コード）
     * @throws AspitDatabaseException DBエラー発生時
     */
    public function updateFdbFile(string $serverName, array $connectionInfo, array $requestData, array $primaryKeys)
    {
        //ファイルが空のままアップロードした場合、画像のみ削除
        if (!array_key_exists('file', $requestData)) {
            $this->deleteWorkFdbFile($requestData['createDateTime'], $requestData['imageKubun'], $requestData['fileCode']);
            return;
        }

        //SQLSrvドライバーでのDB接続
        $conn = sqlsrv_connect($serverName, $connectionInfo);
        if ($conn === false) {
            throw new AspitDatabaseException('DB接続エラー');
        }
        try {
            //・ファイル情報を取得
            $fileInfo = $requestData['file'];
            $file = file_get_contents($fileInfo['tmp_name']);
            $extension = substr($fileInfo['name'], strrpos($fileInfo['name'], '.') + 1);
            //※FDBの仕様によりJPEGは添付可能な拡張子でないがアップロードは許可し、DBには'jpg'で登録する。
            if (strtolower($extension) === 'jpeg') {
                $extension = 'jpg';
            }

            //SQL構築
            switch ($requestData['imageKubun']) {
                case 'G09':
                    $sql = <<<SQL
 UPDATE [WM_FDB商品情報_品質詳細] SET
 [製造工程図] = CONVERT(VARBINARY(MAX), ?)
,[製造工程図_拡張子] = ?
 WHERE [作成日時] = ?
 AND [AspitID] = ?
 AND [業者CD] = ?
 AND [メーカーコード] = ?
 AND [メーカープライベートコード] = ?
 AND [共通商品コード] = ?
SQL;
                    $params = [
                        $file,
                        $extension,
                        $requestData['createDateTime'],
                        $this->getAspitID(),
                        $primaryKeys['gyoshaCode'],
                        $primaryKeys['makerCode'],
                        $primaryKeys['makerPrivateCode'],
                        $primaryKeys['commonShohinCode'],
                    ];
                    break;
                case 'G10':
                    $sql = <<<SQL
 UPDATE [WM_FDB商品情報_品質詳細] SET
 [品質規格と管理基準] = CONVERT(VARBINARY(MAX), ?)
,[品質規格と管理基準_拡張子] = ?
 WHERE [作成日時] = ?
 AND [AspitID] = ?
 AND [業者CD] = ?
 AND [メーカーコード] = ?
 AND [メーカープライベートコード] = ?
 AND [共通商品コード] = ?
SQL;
                    $params = [
                        $file,
                        $extension,
                        $requestData['createDateTime'],
                        $this->getAspitID(),
                        $primaryKeys['gyoshaCode'],
                        $primaryKeys['makerCode'],
                        $primaryKeys['makerPrivateCode'],
                        $primaryKeys['commonShohinCode'],
                    ];
                    break;
                case 'G99':
                    $sql = <<<SQL
 UPDATE [WM_FDBASPIT添付ファイル] SET
 [添付ファイル] = CONVERT(VARBINARY(MAX), ?)
,[添付ファイル_拡張子] = ?
 WHERE [作成日時] = ?
 AND [AspitID] = ?
 AND [業者CD] = ?
 AND [メーカーコード] = ?
 AND [メーカープライベートコード] = ?
 AND [共通商品コード] = ?
 AND [添付ファイルCD] = ?
SQL;
                    $params = [
                        $file,
                        $extension,
                        $requestData['createDateTime'],
                        $this->getAspitID(),
                        $primaryKeys['gyoshaCode'],
                        $primaryKeys['makerCode'],
                        $primaryKeys['makerPrivateCode'],
                        $primaryKeys['commonShohinCode'],
                        $requestData['fileCode'],
                    ];
                    break;
                default:
                    $sql = <<<SQL
UPDATE [WM_FDB画像情報] SET
 [画像ファイル] = CONVERT(VARBINARY(MAX), ?)
,[拡張子] = ?
,[画像登録更新日] = CONVERT(VARCHAR, GETDATE(), 111)
 WHERE [作成日時] = ?
 AND [AspitID] = ?
 AND [業者CD] = ?
 AND [メーカーコード] = ?
 AND [メーカープライベートコード] = ?
 AND [共通商品コード] = ?
 AND [画像区分] = ?
SQL;
                    $params = [
                        $file,
                        $extension,
                        $requestData['createDateTime'],
                        $this->getAspitID(),
                        $primaryKeys['gyoshaCode'],
                        $primaryKeys['makerCode'],
                        $primaryKeys['makerPrivateCode'],
                        $primaryKeys['commonShohinCode'],
                        $requestData['imageKubun'],
                    ];
                    break;
            }
            //実行
            $stmt = sqlsrv_query($conn, mb_convert_encoding($sql, 'SJIS'), $params);
            try {
                if ($stmt === false) {
                    throw new AspitDatabaseException('ステートメントエラー：' . $sql . '：' . var_export($params, TRUE) . sqlsrv_errors());
                }
            } finally {
                //ステートメントの開放
                sqlsrv_free_stmt($stmt);
            }
        } finally {
            //SQLSrvドライバーでのDB接続を開放
            sqlsrv_close($conn);
        }
    }

    //endregion

    //region load_layer_tableメソッドでの利用を想定したメソッド

    /**
     * [M_FDBﾏｽﾀｺｰﾄﾞﾘｽﾄ]リストの取得処理。
     *
     * @param string $masterKeyCode ﾏｽﾀ識別CD（0:商品情報、1:ITF、2:内訳、3:画像）
     * @param string $number        項目連番
     * @return array ['ｺｰﾄﾞ値' => 'ｺｰﾄﾞ名称']
     * @throws AspitDatabaseException DBエラー発生時
     */
    public function selectFdbCodeListByNumber(string $masterKeyCode, string $number): array
    {
        //SQL構築
        $sql = <<<SQL
SELECT
 [ｺｰﾄﾞ値]
,[ｺｰﾄﾞ名称]
 FROM [M_FDBﾏｽﾀｺｰﾄﾞﾘｽﾄ] WITH(NOLOCK)
 WHERE [ﾏｽﾀ識別CD] = :masterKeyCode
   AND [項目連番] = :number
 ORDER BY CASE WHEN [ｺｰﾄﾞ値] = '*' THEN 1 ELSE 0 END
        , [ｺｰﾄﾞ値]
SQL;
        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindIntValue('masterKeyCode', $masterKeyCode);
        $stmt->bindIntValue('number', $number);
        //複数項目取得
        $data = $stmt->selectKeyValueData();
        //先頭に空欄追加
        return count($data) > 0 ? ['' => ''] + $data : [];
    }

    //endregion

    //region load_layer_outputメソッドでの利用を想定したメソッド

    /**
     * [M_FDBﾌｧｲﾙﾃﾝﾌﾟﾚｰﾄ]リストの取得処理。
     *
     * @return array [M_FDBﾌｧｲﾙﾃﾝﾌﾟﾚｰﾄ]リスト
     * @throws AspitDatabaseException DBエラー発生時
     */
    public function selectFdbFileTemplate(): array
    {
        //SQL構築
        $sql = <<<SQL
SELECT
 [ﾃﾝﾌﾟﾚｰﾄID]
,[ﾃﾝﾌﾟﾚｰﾄ名称]
 FROM [M_FDBﾌｧｲﾙﾃﾝﾌﾟﾚｰﾄ] WITH(NOLOCK)
 WHERE [ﾌｧｲﾙ区分] = 0
 AND ([企業区分] = 0 OR [企業区分] = :workUserType)
 AND ([企業CD] = 0 OR [企業CD] = :workComCode)
 ORDER BY [ﾃﾝﾌﾟﾚｰﾄID]
SQL;
        $workUserType = $this->getAspitSession()->workUserType();
        //仕入先 or メーカー の場合、企業CDの絞り込みは不要
        $replaceWorkComCode = $workUserType === UserType::SHIIRE || $workUserType === UserType::MAKER;
        if ($replaceWorkComCode) {
            $sql = str_replace('OR [企業CD] = :workComCode', '', $sql);
        }
        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindIntValue('workUserType', $workUserType);
        if (!$replaceWorkComCode) {
            $stmt->bindIntValue('workComCode', $this->getAspitSession()->workComCode());
        }
        return $stmt->selectKeyValueData();
    }

    /**
     * [W_処理状況]の登録処理。
     *
     * @param string $createDateTime 作成日時
     * @throws AspitDatabaseException DBエラー発生時
     */
    public function insertProgress(string $createDateTime)
    {
        //SQL構築
        $sql = <<<SQL
INSERT INTO [W_処理状況] (
 [SESSIONID]
,[作成日時]
,[処理率]
) VALUES (
 :aspitId
,:createDateTime
,0
);
SQL;
        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindStrValue('aspitId', $this->getAspitID());
        $stmt->bindStrValue('createDateTime', $createDateTime);
        //INSERT実行
        $stmt->executeSql();
    }

    /**
     * 処理ステータスの取得処理。
     *
     * ・[W_処理状況].[処理率]を元に処理ステータスを導出する。
     *
     * @param string $createDateTime 作成日時
     * @return string [W_処理状況].[処理率]
     * @throws AspitDatabaseException DBエラー発生時
     */
    public function selectBatchFdbProgress(string $createDateTime): string
    {
        //SQL構築
        $sql = <<<SQL
SELECT [処理率]
 FROM [W_処理状況] WITH(NOLOCK)
 WHERE [SESSIONID] = :aspitId
 AND [作成日時] = :createDateTime
SQL;
        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindStrValue('aspitId', $this->getAspitID());
        $stmt->bindStrValue('createDateTime', $createDateTime);
        //単一項目取得用
        try {
            $progress = (int)$stmt->selectFirstData();
            if ($progress < 100) {
                //処理中
                return LStatusCode::STATUS_1;
            } else if ($progress === 100) {
                //正常終了
                return LStatusCode::SUCCESSFUL;
            } else {
                return LStatusCode::NG;
            }
        } catch (AspitNoRecordException $e) {
            return LStatusCode::NG;
        }
    }

    /**
     * [W_処理状況].[処理率]が100未満だった場合に、999(異常終了)に更新する処理。
     *
     * バッチ起動処理で起動エラーが発生した際に、処理中のレコードを異常終了にするために使用する。
     * この処理自体がエラー時用処理の為、この処理内でDBエラーが発生しても例外をthrowしない。
     *
     * @param string $createDateTime 作成日時
     * @return int 更新行数
     */
    public function updateProcessingStatus_ProcessingToFailed(string $createDateTime): int
    {
        try {
            //SQL構築
            $sql = <<<SQL
UPDATE [W_処理状況] SET
 [処理率] = 999
 WHERE [SESSIONID] = :aspitId
 AND [作成日時] = :createDateTime
 AND [処理率] < 100
SQL;
            //プリペアドステートメント
            $stmt = $this->prepare($sql);
            $stmt->bindStrValue('aspitId', $this->getAspitID());
            $stmt->bindStrValue('createDateTime', $createDateTime);
            //UPDATE実行
            return $stmt->executeSql();
        } catch (AspitDatabaseException $ignore) {
            return 0;
        }
    }

    //endregion

    //region downloadFileメソッドでの利用を想定したメソッド

    /**
     * [WM_FDB画像情報].[画像ファイル]の取得処理。
     *
     * ただし、[画像区分]が'G09'、'G10'、'G99'の場合は別のテーブルに画像を登録する
     * ○[画像区分]='G09'の場合
     * ・[WM_FDB商品情報_品質詳細].[製造工程図]
     * ○[画像区分]='G10'の場合
     * ・[WM_FDB商品情報_品質詳細].[品質規格と管理基準]
     * ○[画像区分]='G99'の場合
     * ・[WM_FDBASPIT添付ファイル].[添付ファイル]
     *
     * @param array $requestData 画面からのリクエストデータ
     * @return array [画像ファイルデータ, ファイル名]
     * @throws AspitDatabaseException DBエラー発生時
     */
    public function selectFdbFileInfoForDownload(array $requestData): array
    {
        //・参照元テーブルの取得
        $fdbTableType = $requestData['tableType'];

        //・抽出条件
        $criteria = $this->getFdbDataCriteria($fdbTableType, $requestData);

        switch ($requestData['imageKubun']) {
            case 'G09':
                //SQL構築
                $selectList = [
                    '[製造工程図] AS [ファイル]',
                    '[製造工程図_拡張子] AS [拡張子]',
                ];
                $sql = $this->getFdbDataSubQuery('', $fdbTableType, 'M_FDB商品情報_品質詳細', $selectList);
                //プリペアドステートメント
                $stmt = $this->prepare($sql);
                $this->bindFdbDataValue($stmt, '', $fdbTableType, $criteria);
                break;
            case 'G10':
                //SQL構築
                $selectList = [
                    '[品質規格と管理基準] AS [ファイル]',
                    '[品質規格と管理基準_拡張子] AS [拡張子]',
                ];
                $sql = $this->getFdbDataSubQuery('', $fdbTableType, 'M_FDB商品情報_品質詳細', $selectList);
                //プリペアドステートメント
                $stmt = $this->prepare($sql);
                $this->bindFdbDataValue($stmt, '', $fdbTableType, $criteria);
                break;
            case 'G99':
                //SQL構築
                $selectList = [
                    '[添付ファイル] AS [ファイル]',
                    '[添付ファイル_拡張子] AS [拡張子]',
                ];
                $sql = $this->getFdbDataSubQuery('', $fdbTableType, 'M_FDBASPIT添付ファイル', $selectList);
                $sql .= ' AND [添付ファイルCD] = :fileCode';
                //プリペアドステートメント
                $stmt = $this->prepare($sql);
                $this->bindFdbDataValue($stmt, '', $fdbTableType, $criteria);
                $stmt->bindIntValue('fileCode', $requestData['fileCode']);
                break;
            default:
                //SQL構築
                $selectList = [
                    '[画像ファイル] AS [ファイル]',
                    '[拡張子]',
                ];
                $sql = $this->getFdbDataSubQuery('', $fdbTableType, 'M_FDB画像情報', $selectList);
                $sql .= ' AND [画像区分] = :imageKubun';
                //プリペアドステートメント
                $stmt = $this->prepare($sql);
                $this->bindFdbDataValue($stmt, '', $fdbTableType, $criteria);
                $stmt->bindStrValue('imageKubun', $requestData['imageKubun']);
                break;
        }
        try {
            //１行の全項目取得
            $data = $stmt->selectFirstRow();
            $filename = "{$criteria['makerCode']}{$criteria['makerPrivateCode']}{$criteria['commonShohinCode']}{$requestData['imageKubun']}.{$data['拡張子']}";
            return [$data['ファイル'], $filename];
        } catch (AspitNoRecordException $e) {
            //あり得ない
            throw new AspitDatabaseUnexpectedException();
        }
    }

    //endregion
}
