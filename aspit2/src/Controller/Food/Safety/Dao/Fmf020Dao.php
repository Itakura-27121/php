<?php
/**
 * Aspit
 */
declare(strict_types=1);

namespace App\Controller\Food\Safety\Dao;

//インポート
use App\Common\Dao\Food\BaseAspitFoodDao;
use App\Common\Dao\Food\LDownloadLogDao;
use App\Common\Dao\Food\LPreviewLogDao;
use App\Common\Dao\ParameterInfoList;
use App\Common\Enum\Food\CodeMethod;
use App\Common\Enum\Food\EnableFilter;
use App\Common\Enum\Food\LStatusCode;
use App\Common\Enum\Food\Safety\MasterKeyCode;
use App\Common\Enum\UserType;
use App\Common\Exception\AspitDatabaseException;
use App\Common\Exception\AspitDatabaseUnexpectedException;
use App\Common\Exception\AspitNoRecordException;
use App\Common\Item\AspitItem;
use App\Common\Item\PagingItem;
use App\Controller\Food\Api\Dao\ConfigurePdfDao;
use App\Controller\Food\Safety\Item\Fmf020FdbData;
use DateTimeImmutable;


/**
 * 「商品情報登録」画面のDAOクラス。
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
 * @version  Rev 23.9.19  V2A9-98 食の安心情報サービス　リニューアル（s-1162） 新規作成 by 川村
 */
class Fmf020Dao extends BaseAspitFoodDao
{
    //region 参照元FDBテーブル区分定数
    /** 通常 */
    const FDB_TABLE_TYPE_NORMAL = '0';
    /** ワーク */
    const FDB_TABLE_TYPE_WORK = '1';
    /** 企業 */
    const FDB_TABLE_TYPE_KIGYO = '2';
    /** 承認前 */
    const FDB_TABLE_TYPE_SHONIN = '3';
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

    /**
     * メーカーログインチェック処理。
     *
     * @param string $makerCode メーカーコード
     * @return bool メーカーの場合true
     * @throws AspitDatabaseException DBエラー発生時
     */
    public function selectExistMakerInfo(string $makerCode): bool
    {
        switch ($this->getAspitSession()->workUserType()) {
            case UserType::MAKER:
                return true;
            case UserType::SHIIRE:
                return $this->selectMakerInfo_shiiresaki($makerCode)['関連ﾕｰｻﾞID'] > '';
            default:
                return false;
        }
    }

    /**
     * メーカーコード取得処理。
     *
     * @param string $makerCode メーカーコード
     * @return string メーカーコード
     * @throws AspitDatabaseException DBエラー発生時
     */
    public function selectDefaultMakerCode(string $makerCode): string
    {
        switch ($this->getAspitSession()->workUserType()) {
            case UserType::MAKER:
                return $this->selectMakerInfo_maker()['ﾒｰｶｰCD'];
            case UserType::SHIIRE:
                return $this->selectMakerInfo_shiiresaki($makerCode)['ﾒｰｶｰCD'];
            default:
                return '';
        }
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
            //デフォルト値
            return ['ﾒｰｶｰCD' => ''];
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
 [M_ﾒｰｶｰ].[ﾒｰｶｰCD]
,ISNULL([M_ﾕｰｻﾞ関連付け].[関連ﾕｰｻﾞID], '') AS 関連ﾕｰｻﾞID
 FROM [M_ﾕｰｻﾞ関連付け] WITH (NOLOCK)
 INNER JOIN [M_ﾒｰｶｰ] WITH (NOLOCK)
 ON [M_ﾕｰｻﾞ関連付け].[関連企業CD] = [M_ﾒｰｶｰ].[ASPITﾒｰｶｰCD]
 WHERE [M_ﾕｰｻﾞ関連付け].[ﾕｰｻﾞID] = :userId
 AND [M_ﾕｰｻﾞ関連付け].[企業CD] = :workComCode
SQL;
        //引継ぎ値：メーカーコードの指定がある場合絞り込む
        if ($makerCode > '') {
            $sql .= 'AND [M_ﾒｰｶｰ].[ﾒｰｶｰCD] = :makerCode';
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
            //デフォルト値
            return ['ﾒｰｶｰCD' => '', '関連ﾕｰｻﾞID' => ''];
        }
    }

    /**
     * 商品情報の存在チェック処理。
     *
     * @param array $requestData 画面からのリクエストデータ
     * @return bool 存在する場合true
     * @throws AspitDatabaseException DBエラー発生時
     */
    public function selectExistFdbInfo(array $requestData): bool
    {
        //・引継ぎ値のキー項目が指定無し
        if ($requestData['makerCode'] === '' ||
            $requestData['makerPrivateCode'] === '' ||
            $requestData['commonShohinCode'] === '') {
            return false;
        }

        //・参照テーブルの変更
        if ($requestData['kigyoCode']) {
            //企業CDの指定有りの場合、FDB商品情報_企業
            $fdbTableType = self::FDB_TABLE_TYPE_KIGYO;
        } else {
            $fdbTableType = self::FDB_TABLE_TYPE_NORMAL;
        }

        //SQL構築
        $sql = <<<SQL
SELECT *
 FROM [M_FDB商品情報_商品基本他] WITH(NOLOCK)
 WHERE [業者CD] = :fdbComCode
 AND [メーカーコード] = :makerCode
 AND [メーカープライベートコード] = :makerPrivateCode
 AND [共通商品コード] = :commonShohinCode
SQL;
        $tableName = $this->getReplacedTableName($fdbTableType, 'M_FDB商品情報_商品基本他');
        $sql = str_replace('M_FDB商品情報_商品基本他', $tableName, $sql);
        //企業情報取得の場合、企業CDで抽出
        if ($fdbTableType === self::FDB_TABLE_TYPE_KIGYO) {
            $sql = str_replace('業者CD', '企業CD', $sql);
        }
        // プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindIntValue('fdbComCode', $requestData['fdbComCode']);
        $stmt->bindStrValue('makerCode', $requestData['makerCode']);
        $stmt->bindStrValue('makerPrivateCode', $requestData['makerPrivateCode']);
        $stmt->bindStrValue('commonShohinCode', $requestData['commonShohinCode']);
        // 存在チェック
        return $stmt->selectExistData();
    }
    //endregion

    //region loadDataでの利用を想定したメソッド
    /**
     * [WM_FDB商品情報_商品基本他]の存在チェック処理。
     *
     * 以下をチェックする。<br>
     * ・WM_FDB商品情報_商品基本他<br>
     * ・TMP_FDB商品情報_商品基本他<br>
     *
     * @param array $requestData 画面からのリクエストデータ
     * @return bool 存在する場合true
     * @throws AspitDatabaseException DBエラー発生時
     */
    public function selectExistWorkFdbInfo(array $requestData): bool
    {
        //・[TMP_FDB商品情報_商品基本他]の存在チェック
        $exist = count($this->selectTMPFdbInfo($requestData)) > 0;
        if ($exist) {
            //以降の処理は不要
            return true;
        }

        //・[WM_FDB商品情報_商品基本他]の存在チェック
        return count($this->selectWMFdbInfo($requestData)) > 0;
    }

    /**
     * [TMP_FDB商品情報_商品基本他]リストの取得処理。
     *
     * @param array $requestData 画面からのリクエストデータ
     * @return array [TMP_FDB商品情報_商品基本他]
     * @throws AspitDatabaseException DBエラー発生時
     */
    public function selectTMPFdbInfo(array $requestData): array
    {
        $aspitSession = $this->getAspitSession();

        //SQL構築
        $sql = <<<SQL
SELECT
 [作成日時] AS 保存日時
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
SQL;
        $parameterInfoList = new ParameterInfoList();
        if ($aspitSession->workUserType() === UserType::HONBU || $aspitSession->workUserType() === UserType::TENPO) {
            $parameterInfoList->addIntValue('gyoshaCode', 0);
            $parameterInfoList->addIntValue('kigyoCode', $aspitSession->workComCode());
        } else if ($aspitSession->workUserType() === UserType::SHIIRE) {
            $parameterInfoList->addIntValue('gyoshaCode', $aspitSession->workComCode());
            $parameterInfoList->addIntValue('kigyoCode', 0);
        } else {
            $parameterInfoList->addIntValue('gyoshaCode', 0);
            $parameterInfoList->addIntValue('kigyoCode', 0);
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
                $search = <<<PARTS
 AND [メーカープライベートコード] = :makerPrivateCode
 AND [共通商品コード] = :commonShohinCode
PARTS;
                $sql = str_replace($search, '', $sql);
                $parameterInfoList->addStrValue('makerCode', $requestData['makerCode']);
            }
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
     * @return array [TMP_FDB商品情報_商品基本他]
     * @throws AspitDatabaseException DBエラー発生時
     */
    public function selectWMFdbInfo(array $requestData): array
    {
        $aspitSession = $this->getAspitSession();

        //関連ﾕｰｻﾞIDで絞り込む TODO:毎回取得じゃなくてindexで取得して引き回す
        if ($aspitSession->workUserType() === UserType::SHIIRE) {
            $relationUserId = $this->selectMakerInfo_shiiresaki($requestData['makerCode'])['関連ﾕｰｻﾞID'];
        } else {
            $relationUserId = '';
        }

        //SQL構築
        $sql = <<<SQL
SELECT
 [作成日時] AS 保存日時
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
     FROM [M_FDB商品情報_商品基本他] AS TMP WITH(NOLOCK)
     WHERE TMP.[業者CD] = :workComCode
     AND TMP.[メーカーコード] = [WM_FDB商品情報_商品基本他].[メーカーコード]
     AND TMP.[メーカープライベートコード] = [WM_FDB商品情報_商品基本他].[メーカープライベートコード]
     AND TMP.[共通商品コード] = [WM_FDB商品情報_商品基本他].[共通商品コード]
 )
SQL;
        $parameterInfoList = new ParameterInfoList();
        $parameterInfoList->addStrValue('userId', $relationUserId ?: $this->getAspitSession()->logonUserId());

        if ($requestData['isUpdate']) {
            //-- 更新時 --

            //引継ぎ値で絞り込み
            $parameterInfoList->addIntValue('gyoshaCode', $requestData['gyoshaCode']);
            $parameterInfoList->addStrValue('makerCode', $requestData['makerCode']);
            $parameterInfoList->addStrValue('makerPrivateCode', $requestData['makerPrivateCode']);
            $parameterInfoList->addStrValue('commonShohinCode', $requestData['commonShohinCode']);

            //マスタ存在チェックは不要
            $search = <<<PARTS
 AND NOT EXISTS (
     SELECT *
     FROM [M_FDB商品情報_商品基本他] AS TMP WITH(NOLOCK)
     WHERE TMP.[業者CD] = :workComCode
     AND TMP.[メーカーコード] = [WM_FDB商品情報_商品基本他].[メーカーコード]
     AND TMP.[メーカープライベートコード] = [WM_FDB商品情報_商品基本他].[メーカープライベートコード]
     AND TMP.[共通商品コード] = [WM_FDB商品情報_商品基本他].[共通商品コード]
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
                $parameterInfoList->addIntValue('gyoshaCode', 0);
                $parameterInfoList->addStrValue('makerCode', $requestData['makerCode']);
            } else {
                //企業・仕入先は、作業ユーザ企業CDで絞り込み
                $search = <<<PARTS
 AND [メーカーコード] = :makerCode
 AND [メーカープライベートコード] = :makerPrivateCode
 AND [共通商品コード] = :commonShohinCode
PARTS;
                $sql = str_replace($search, '', $sql);
                $parameterInfoList->addIntValue('gyoshaCode', $aspitSession->workComCode());
            }

            //・マスタに存在する商品情報は除外
            if ($requestData['kigyoCode'] > '') {
                //FDB商品情報_企業をチェック
                $tableName = $this->getReplacedTableName(self::FDB_TABLE_TYPE_KIGYO, 'M_FDB商品情報_商品基本他');
                $sql = str_replace('[M_FDB商品情報_商品基本他]', "[$tableName]", $sql);
                $sql = str_replace('TMP.[業者CD]', 'TMP.[企業CD]', $sql);
                $search = <<<PARTS
     AND TMP.[メーカーコード] = [WM_FDB商品情報_商品基本他].[メーカーコード]
     AND TMP.[メーカープライベートコード] = [WM_FDB商品情報_商品基本他].[メーカープライベートコード]
     AND TMP.[共通商品コード] = [WM_FDB商品情報_商品基本他].[共通商品コード]
PARTS;
                $sql = str_replace($search, '', $sql);
            }
            //メーカーログイン：0、それ以外：作業ユーザ企業CD
            $workComCode = $aspitSession->workUserType() === UserType::MAKER ? 0 : $aspitSession->workComCode();
            $parameterInfoList->addIntValue('workComCode', $workComCode);
        }

        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindParameterInfoList($parameterInfoList);
        //複数項目取得用
        return $stmt->selectArrayData();
    }

    /**
     * FDB情報の取得処理。<br>
     * ・M_FDBﾏｽﾀｶﾃｺﾞﾘｰ管理<br>
     * ・M_FDBﾏｽﾀｺｰﾄﾞﾘｽﾄ<br>
     * ・M_FDBﾏｽﾀ項目名管理<br>
     * ・M_FDB(商品/ITF/内訳/画像)情報<br>
     *
     * @param array  $requestData   画面からのリクエストデータ
     * @param string $masterKeyCode ﾏｽﾀ識別CD（0:商品情報、1:ITF、2:内訳、3:画像）
     * @return Fmf020FdbData FDB関連情報アイテムクラス
     * @throws AspitDatabaseException DBエラー発生時
     */
    public function selectFdbInfo(array $requestData, string $masterKeyCode): Fmf020FdbData
    {
        $fdbData = new Fmf020FdbData($masterKeyCode);
        //１．M_FDBﾏｽﾀｶﾃｺﾞﾘｰ管理の取得
        $fdbData->setCategoryList($this->selectFdbCategoryList($masterKeyCode));
        //２．M_FDBﾏｽﾀｺｰﾄﾞﾘｽﾄの取得
        $fdbData->setCodeList($this->selectFdbCodeList($masterKeyCode));
        //３．M_FDBﾏｽﾀ項目名管理の取得
        $fdbData->setColumnList($this->selectFdbColumnList($masterKeyCode));
        //４．FDB情報の取得 TODO:承認前などには2回呼び出す
        $fdbData->setDataList($this->selectFdbDataList(self::FDB_TABLE_TYPE_NORMAL, $requestData, $masterKeyCode));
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
        if ($masterKeyCode === MasterKeyCode::IMAGE) {
            //TODO: Fmf020FdbData->setCategoryList 内で作る return [];
            //画像情報は固定
            $list = Fmf020FdbData::getCategoryInImage();
            return array_map(function ($category, $name) {
                return [
                    'categoryKey' => MasterKeyCode::IMAGE . '_' . $category,
                    'ｶﾃｺﾞﾘｰCD'    => $category,
                    'ｶﾃｺﾞﾘｰ名称'  => $category . '　' . $name,
                ];
            }, array_keys($list), array_values($list));
        } else {
            //SQL構築
            $sql = <<<SQL
SELECT
 CONCAT([ﾏｽﾀ識別CD], '_', [ｶﾃｺﾞﾘｰCD]) AS categoryKey
,[ﾏｽﾀ識別CD]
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
     * @return array [M_FDBﾏｽﾀ項目名管理]リスト
     * @throws AspitDatabaseException DBエラー発生時
     */
    private function selectFdbColumnList(string $masterKeyCode): array
    {
        // TODO:SELECT項目は増える予定
        //  , ﾁｪｯｸ用桁数
        //  , ﾁｪｯｸ_必須
        //  , ﾁｪｯｸ_数値
        //  , ﾁｪｯｸ_日付
        //  , ﾁｪｯｸ_半角
        //  , ﾁｪｯｸ_全角
        //  , ﾁｪｯｸ_小文字
        //  , ﾁｪｯｸ_指定文字
        //  , ﾁｪｯｸ_改行ｺｰﾄﾞ
        //  , JavaScript関数名

        //TODO: M_FDB商品情報条件設定_非公開項目 で取得しないものがある
        //SQL構築
        $sql = <<<SQL
SELECT
 CONCAT([ﾏｽﾀ識別CD], '_', [ｶﾃｺﾞﾘｰCD], '_' , [項目連番]) AS numberKey
,CONCAT([ﾏｽﾀ識別CD], '_', [ｶﾃｺﾞﾘｰCD]) AS categoryKey
,[ﾏｽﾀ識別CD]
,[ｶﾃｺﾞﾘｰCD]
,[項目連番]
,[項目名]
,[要素]
,[型区分]
,CASE WHEN [M_FDBﾏｽﾀ項目名管理].[必須区分] = 1 OR EXISTS (
    SELECT *
    FROM [M_FDB商品情報条件設定_必須項目] WITH (NOLOCK)
    WHERE [企業区分] = :workUserType
    AND [企業CD] = :workComCode
    AND [ﾏｽﾀ識別CD] = [M_FDBﾏｽﾀ項目名管理].[ﾏｽﾀ識別CD]
    AND [項目連番] = [M_FDBﾏｽﾀ項目名管理].[項目連番]
 ) THEN 1 ELSE 0 END AS 必須項目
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
 FROM [M_FDBﾏｽﾀ項目名管理] WITH (NOLOCK)
 WHERE [ﾏｽﾀ識別CD] = :masterKeyCode
 AND [表示区分] = 1
 ORDER BY [ｶﾃｺﾞﾘｰCD]
        , [表示順]
SQL;
        $aspitSession = $this->getAspitSession();
        //店舗ログイン時は本部ログイン扱いにする
        $workUserType = $aspitSession->workUserType();
        if ($workUserType === UserType::TENPO) {
            $workUserType = UserType::HONBU;
        }
        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindIntValue('workUserType', $workUserType);
        $stmt->bindIntValue('workComCode', $aspitSession->workComCode());
        $stmt->bindIntValue('masterKeyCode', $masterKeyCode);
        //複数項目取得
        return $stmt->selectArrayData();
    }

    /**
     * FDB情報リストの取得処理。
     *
     * @param string $fdbTableType  参照元FDBテーブル区分
     * @param array  $requestData   画面からのリクエストデータ
     * @param string $masterKeyCode ﾏｽﾀ識別CD（0:商品情報、1:ITF、2:内訳、3:画像）
     * @return array FDB情報リスト
     * @throws AspitDatabaseException DBエラー発生時
     */
    private function selectFdbDataList(string $fdbTableType, array $requestData, string $masterKeyCode): array
    {
        //主キーの取得
        $makerCode = $requestData['makerCode'];
        $makerPrivateCode = $requestData['makerPrivateCode'];
        $commonShohinCode = $requestData['commonShohinCode'];
        //TODO: 企業店舗時、引継ぎ値で参照（0 or 仕入先CD）？　メーカーなりすましの考慮？
        switch ($this->getAspitSession()->workUserType()) {
            case UserType::HONBU:
            case UserType::TENPO:
            case UserType::SHIIRE:
                $workComCode = $this->getAspitSession()->workComCode();
                break;
            default:
                //メーカーログイン時は、業者CD=0
                $workComCode = '0';
                break;
        }
        //各テーブルを取得
        switch ($masterKeyCode) {
            case MasterKeyCode::SHOHIN:
                return $this->selectFdbShohinDataList($fdbTableType, $workComCode, $makerCode, $makerPrivateCode, $commonShohinCode);
            case MasterKeyCode::ITF:
                return $this->selectFdbItfDataList($fdbTableType, $workComCode, $makerCode, $makerPrivateCode, $commonShohinCode);
            case MasterKeyCode::UCHIWAKE:
                return $this->selectFdbUchiwakeDataList($fdbTableType, $workComCode, $makerCode, $makerPrivateCode, $commonShohinCode);
            case MasterKeyCode::IMAGE:
                return $this->selectFdbImageDataList($fdbTableType, $workComCode, $makerCode, $makerPrivateCode, $commonShohinCode);
            default:
                return [];
        }
    }

    /**
     * FDB商品情報リストの取得処理。
     *
     * @param string $fdbTableType     参照元FDBテーブル区分
     * @param string $workComCode      作業ユーザ企業CD
     * @param string $makerCode        メーカーコード
     * @param string $makerPrivateCode メーカープライベートコード
     * @param string $commonShohinCode 共通商品コード
     * @return array FDB商品情報リスト
     * @throws AspitDatabaseException DBエラー発生時
     */
    private function selectFdbShohinDataList(string $fdbTableType, string $workComCode, string $makerCode, string $makerPrivateCode, string $commonShohinCode): array
    {
        $data = [];
        //SQL構築
        $sql = <<<SQL
SELECT * --カラムは増減する可能性があるので全取得
 FROM [M_FDB商品情報_商品基本他] WITH (NOLOCK)
 WHERE [業者CD] = :workComCode
 AND [メーカーコード] = :makerCode
 AND [メーカープライベートコード] = :makerPrivateCode
 AND [共通商品コード] = :commonShohinCode
SQL;
        //参照元テーブルを置換
        $tableName = $this->getReplacedTableName($fdbTableType, 'M_FDB商品情報_商品基本他');
        $sql = str_replace('M_FDB商品情報_商品基本他', $tableName, $sql);
        //企業情報取得の場合、企業CDで抽出
        if ($fdbTableType === self::FDB_TABLE_TYPE_KIGYO) {
            $sql = str_replace('業者CD', '企業CD', $sql);
        }
        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindIntValue('workComCode', $workComCode);
        $stmt->bindStrValue('makerCode', $makerCode);
        $stmt->bindStrValue('makerPrivateCode', $makerPrivateCode);
        $stmt->bindStrValue('commonShohinCode', $commonShohinCode);
        //１行の全項目取得
        try {
            $row = $stmt->selectFirstRow();
        } catch (AspitNoRecordException $e) {
            $row = [];
        }
        $data += ['M_FDB商品情報_商品基本他' => $row];

        //SQL構築
        $sql = <<<SQL
SELECT * --カラムは増減する可能性があるので全取得
 FROM [M_FDB商品情報_価格他] WITH (NOLOCK)
 WHERE [業者CD] = :workComCode
 AND [メーカーコード] = :makerCode
 AND [メーカープライベートコード] = :makerPrivateCode
 AND [共通商品コード] = :commonShohinCode
SQL;
        //参照元テーブルを置換
        $tableName = $this->getReplacedTableName($fdbTableType, 'M_FDB商品情報_価格他');
        $sql = str_replace('M_FDB商品情報_価格他', $tableName, $sql);
        //企業情報取得の場合、企業CDで抽出
        if ($fdbTableType === self::FDB_TABLE_TYPE_KIGYO) {
            $sql = str_replace('業者CD', '企業CD', $sql);
        }
        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindIntValue('workComCode', $workComCode);
        $stmt->bindStrValue('makerCode', $makerCode);
        $stmt->bindStrValue('makerPrivateCode', $makerPrivateCode);
        $stmt->bindStrValue('commonShohinCode', $commonShohinCode);
        //１行の全項目取得
        try {
            $row = $stmt->selectFirstRow();
        } catch (AspitNoRecordException $e) {
            $row = [];
        }
        $data += ['M_FDB商品情報_価格他' => $row];

        //SQL構築
        $sql = <<<SQL
SELECT * --カラムは増減する可能性があるので全取得
 FROM [M_FDB商品情報_表示1] WITH (NOLOCK)
 WHERE [業者CD] = :workComCode
 AND [メーカーコード] = :makerCode
 AND [メーカープライベートコード] = :makerPrivateCode
 AND [共通商品コード] = :commonShohinCode
SQL;
        //参照元テーブルを置換
        $tableName = $this->getReplacedTableName($fdbTableType, 'M_FDB商品情報_表示1');
        $sql = str_replace('M_FDB商品情報_表示1', $tableName, $sql);
        //企業情報取得の場合、企業CDで抽出
        if ($fdbTableType === self::FDB_TABLE_TYPE_KIGYO) {
            $sql = str_replace('業者CD', '企業CD', $sql);
        }
        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindIntValue('workComCode', $workComCode);
        $stmt->bindStrValue('makerCode', $makerCode);
        $stmt->bindStrValue('makerPrivateCode', $makerPrivateCode);
        $stmt->bindStrValue('commonShohinCode', $commonShohinCode);
        //１行の全項目取得
        try {
            $row = $stmt->selectFirstRow();
        } catch (AspitNoRecordException $e) {
            $row = [];
        }
        $data += ['M_FDB商品情報_表示1' => $row];

        //SQL構築
        $sql = <<<SQL
SELECT * --カラムは増減する可能性があるので全取得
 FROM [M_FDB商品情報_表示2] WITH (NOLOCK)
 WHERE [業者CD] = :workComCode
 AND [メーカーコード] = :makerCode
 AND [メーカープライベートコード] = :makerPrivateCode
 AND [共通商品コード] = :commonShohinCode
SQL;
        //参照元テーブルを置換
        $tableName = $this->getReplacedTableName($fdbTableType, 'M_FDB商品情報_表示2');
        $sql = str_replace('M_FDB商品情報_表示2', $tableName, $sql);
        //企業情報取得の場合、企業CDで抽出
        if ($fdbTableType === self::FDB_TABLE_TYPE_KIGYO) {
            $sql = str_replace('業者CD', '企業CD', $sql);
        }
        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindIntValue('workComCode', $workComCode);
        $stmt->bindStrValue('makerCode', $makerCode);
        $stmt->bindStrValue('makerPrivateCode', $makerPrivateCode);
        $stmt->bindStrValue('commonShohinCode', $commonShohinCode);
        //１行の全項目取得
        try {
            $row = $stmt->selectFirstRow();
        } catch (AspitNoRecordException $e) {
            $row = [];
        }
        $data += ['M_FDB商品情報_表示2' => $row];

        //SQL構築
        $sql = <<<SQL
SELECT * --カラムは増減する可能性があるので全取得
 FROM [M_FDB商品情報_品質詳細] WITH (NOLOCK)
 WHERE [業者CD] = :workComCode
 AND [メーカーコード] = :makerCode
 AND [メーカープライベートコード] = :makerPrivateCode
 AND [共通商品コード] = :commonShohinCode
SQL;
        //参照元テーブルを置換
        $tableName = $this->getReplacedTableName($fdbTableType, 'M_FDB商品情報_品質詳細');
        $sql = str_replace('M_FDB商品情報_品質詳細', $tableName, $sql);
        //企業情報取得の場合、企業CDで抽出
        if ($fdbTableType === self::FDB_TABLE_TYPE_KIGYO) {
            $sql = str_replace('業者CD', '企業CD', $sql);
        }
        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindIntValue('workComCode', $workComCode);
        $stmt->bindStrValue('makerCode', $makerCode);
        $stmt->bindStrValue('makerPrivateCode', $makerPrivateCode);
        $stmt->bindStrValue('commonShohinCode', $commonShohinCode);
        //１行の全項目取得
        try {
            $row = $stmt->selectFirstRow();
        } catch (AspitNoRecordException $e) {
            $row = [];
        }
        $data += ['M_FDB商品情報_品質詳細' => $row];

        //SQL構築
        $sql = <<<SQL
SELECT * --カラムは増減する可能性があるので全取得
 FROM [M_FDB商品情報_品質詳細2] WITH (NOLOCK)
 WHERE [業者CD] = :workComCode
 AND [メーカーコード] = :makerCode
 AND [メーカープライベートコード] = :makerPrivateCode
 AND [共通商品コード] = :commonShohinCode
SQL;
        //参照元テーブルを置換
        $tableName = $this->getReplacedTableName($fdbTableType, 'M_FDB商品情報_品質詳細2');
        $sql = str_replace('M_FDB商品情報_品質詳細2', $tableName, $sql);
        //企業情報取得の場合、企業CDで抽出
        if ($fdbTableType === self::FDB_TABLE_TYPE_KIGYO) {
            $sql = str_replace('業者CD', '企業CD', $sql);
        }
        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindIntValue('workComCode', $workComCode);
        $stmt->bindStrValue('makerCode', $makerCode);
        $stmt->bindStrValue('makerPrivateCode', $makerPrivateCode);
        $stmt->bindStrValue('commonShohinCode', $commonShohinCode);
        //１行の全項目取得
        try {
            $row = $stmt->selectFirstRow();
        } catch (AspitNoRecordException $e) {
            $row = [];
        }
        $data += ['M_FDB商品情報_品質詳細2' => $row];

        //SQL構築
        $sql = <<<SQL
SELECT * --カラムは増減する可能性があるので全取得
 FROM [M_FDB商品情報_ｱﾚﾙｹﾞﾝ他] WITH (NOLOCK)
 WHERE [業者CD] = :workComCode
 AND [メーカーコード] = :makerCode
 AND [メーカープライベートコード] = :makerPrivateCode
 AND [共通商品コード] = :commonShohinCode
SQL;
        //参照元テーブルを置換
        $tableName = $this->getReplacedTableName($fdbTableType, 'M_FDB商品情報_ｱﾚﾙｹﾞﾝ他');
        $sql = str_replace('M_FDB商品情報_ｱﾚﾙｹﾞﾝ他', $tableName, $sql);
        //企業情報取得の場合、企業CDで抽出
        if ($fdbTableType === self::FDB_TABLE_TYPE_KIGYO) {
            $sql = str_replace('業者CD', '企業CD', $sql);
        }
        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindIntValue('workComCode', $workComCode);
        $stmt->bindStrValue('makerCode', $makerCode);
        $stmt->bindStrValue('makerPrivateCode', $makerPrivateCode);
        $stmt->bindStrValue('commonShohinCode', $commonShohinCode);
        //１行の全項目取得
        try {
            $row = $stmt->selectFirstRow();
        } catch (AspitNoRecordException $e) {
            $row = [];
        }
        //※アレルゲンは全角で（[M_FDBﾏｽﾀ項目名管理].[登録ﾃｰﾌﾞﾙ名]と合わせている）
        $data += ['M_FDB商品情報_アレルゲン他' => $row];
        return $data;
    }

    /**
     * [M_FDBITF情報]リストの取得処理。
     *
     * @param string $fdbTableType     参照元FDBテーブル区分
     * @param string $workComCode      作業ユーザ企業CD
     * @param string $makerCode        メーカーコード
     * @param string $makerPrivateCode メーカープライベートコード
     * @param string $commonShohinCode 共通商品コード
     * @return array [M_FDBITF情報]リスト
     * @throws AspitDatabaseException DBエラー発生時
     */
    private function selectFdbItfDataList(string $fdbTableType, string $workComCode, string $makerCode, string $makerPrivateCode, string $commonShohinCode): array
    {
        $data = [];
        //SQL構築
        $sql = <<<SQL
SELECT * --カラムは増減する可能性があるので全取得
 FROM [M_FDBITF情報] WITH (NOLOCK)
 WHERE [業者CD] = :workComCode
 AND [メーカーコード] = :makerCode
 AND [メーカープライベートコード] = :makerPrivateCode
 AND [共通商品コード] = :commonShohinCode
 ORDER BY [ITFコード]
SQL;
        //参照元テーブルを置換
        $tableName = $this->getReplacedTableName($fdbTableType, 'M_FDBITF情報');
        $sql = str_replace('M_FDBITF情報', $tableName, $sql);
        //企業情報取得の場合、企業CDで抽出
        if ($fdbTableType === self::FDB_TABLE_TYPE_KIGYO) {
            $sql = str_replace('業者CD', '企業CD', $sql);
        }
        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindIntValue('workComCode', $workComCode);
        $stmt->bindStrValue('makerCode', $makerCode);
        $stmt->bindStrValue('makerPrivateCode', $makerPrivateCode);
        $stmt->bindStrValue('commonShohinCode', $commonShohinCode);
        //１行の全項目取得
        try {
            $row = $stmt->selectFirstRow();

            //-- ITFコードをカンマ区切りで取得する --
            //SQL構築
            $sql = <<<SQL
SELECT [ITFコード]
 FROM [M_FDBITF情報] WITH (NOLOCK)
 WHERE [業者CD] = :workComCode
 AND [メーカーコード] = :makerCode
 AND [メーカープライベートコード] = :makerPrivateCode
 AND [共通商品コード] = :commonShohinCode
 ORDER BY [ITFコード]
SQL;
            //参照元テーブルを置換
            $tableName = $this->getReplacedTableName($fdbTableType, 'M_FDBITF情報');
            $sql = str_replace('M_FDBITF情報', $tableName, $sql);
            //企業情報取得の場合、企業CDで抽出
            if ($fdbTableType === self::FDB_TABLE_TYPE_KIGYO) {
                $sql = str_replace('業者CD', '企業CD', $sql);
            }
            //プリペアドステートメント
            $stmt = $this->prepare($sql);
            $stmt->bindIntValue('workComCode', $workComCode);
            $stmt->bindStrValue('makerCode', $makerCode);
            $stmt->bindStrValue('makerPrivateCode', $makerPrivateCode);
            $stmt->bindStrValue('commonShohinCode', $commonShohinCode);
            //１項目の全行取得
            $row['ITFコード'] = join(',', array_values($stmt->selectFirstCol()));
        } catch (AspitNoRecordException $e) {
            $row = [];
        }

        $data += ['M_FDBITF情報' => $row];
        return $data;
    }

    /**
     * [M_FDB内訳情報]リストの取得処理。
     *
     * @param string $fdbTableType     参照元FDBテーブル区分
     * @param string $workComCode      作業ユーザ企業CD
     * @param string $makerCode        メーカーコード
     * @param string $makerPrivateCode メーカープライベートコード
     * @param string $commonShohinCode 共通商品コード
     * @return array [M_FDB内訳情報]リスト
     * @throws AspitDatabaseException DBエラー発生時
     */
    private function selectFdbUchiwakeDataList(string $fdbTableType, string $workComCode, string $makerCode, string $makerPrivateCode, string $commonShohinCode): array
    {
        $data = [];
        //SQL構築
        $sql = <<<SQL
SELECT * --カラムは増減する可能性があるので全取得
 FROM [M_FDB内訳情報] WITH (NOLOCK)
 WHERE [業者CD] = :workComCode
 AND [メーカーコード] = :makerCode
 AND [メーカープライベートコード] = :makerPrivateCode
 AND [共通商品コード] = :commonShohinCode
 ORDER BY [内訳商品のメーカープライベートコード]
SQL;
        //参照元テーブルを置換
        $tableName = $this->getReplacedTableName($fdbTableType, 'M_FDB内訳情報');
        $sql = str_replace('M_FDB内訳情報', $tableName, $sql);
        //企業情報取得の場合、企業CDで抽出
        if ($fdbTableType === self::FDB_TABLE_TYPE_KIGYO) {
            $sql = str_replace('業者CD', '企業CD', $sql);
        }
        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindIntValue('workComCode', $workComCode);
        $stmt->bindStrValue('makerCode', $makerCode);
        $stmt->bindStrValue('makerPrivateCode', $makerPrivateCode);
        $stmt->bindStrValue('commonShohinCode', $commonShohinCode);
        //１行の全項目取得
        try {
            $row = $stmt->selectFirstRow();

            //-- 内訳商品のメーカープライベートコードをカンマ区切りで取得する --
            //SQL構築
            $sql = <<<SQL
SELECT [内訳商品のメーカープライベートコード]
 FROM [M_FDB内訳情報] WITH (NOLOCK)
 WHERE [業者CD] = :workComCode
 AND [メーカーコード] = :makerCode
 AND [メーカープライベートコード] = :makerPrivateCode
 AND [共通商品コード] = :commonShohinCode
 ORDER BY [内訳商品のメーカープライベートコード]
SQL;
            //参照元テーブルを置換
            $tableName = $this->getReplacedTableName($fdbTableType, 'M_FDB内訳情報');
            $sql = str_replace('M_FDB内訳情報', $tableName, $sql);
            //企業情報取得の場合、企業CDで抽出
            if ($fdbTableType === self::FDB_TABLE_TYPE_KIGYO) {
                $sql = str_replace('業者CD', '企業CD', $sql);
            }
            //プリペアドステートメント
            $stmt = $this->prepare($sql);
            $stmt->bindIntValue('workComCode', $workComCode);
            $stmt->bindStrValue('makerCode', $makerCode);
            $stmt->bindStrValue('makerPrivateCode', $makerPrivateCode);
            $stmt->bindStrValue('commonShohinCode', $commonShohinCode);
            //１項目の全行取得
            $row['内訳商品のメーカープライベートコード'] = join(',', array_values($stmt->selectFirstCol()));
        } catch (AspitNoRecordException $e) {
            $row = [];
        }

        $data += ['M_FDB内訳情報' => $row];
        return $data;
    }

    /**
     * [M_FDB画像情報]リストの取得処理。
     *
     * @param string $fdbTableType     参照元FDBテーブル区分
     * @param string $workComCode      作業ユーザ企業CD
     * @param string $makerCode        メーカーコード
     * @param string $makerPrivateCode メーカープライベートコード
     * @param string $commonShohinCode 共通商品コード
     * @return array [M_FDB画像情報]リスト
     * @throws AspitDatabaseException DBエラー発生時
     */
    private function selectFdbImageDataList(string $fdbTableType, string $workComCode, string $makerCode, string $makerPrivateCode, string $commonShohinCode): array
    {
        $data = [];
        //SQL構築
        $sql = <<<SQL
SELECT * --カラムは増減する可能性があるので全取得
 FROM [M_FDB画像情報] WITH (NOLOCK)
 WHERE [業者CD] = :workComCode
 AND [メーカーコード] = :makerCode
 AND [メーカープライベートコード] = :makerPrivateCode
 AND [共通商品コード] = :commonShohinCode
 AND [画像区分] = :imageKubun
SQL;
        //参照元テーブルを置換
        $tableName = $this->getReplacedTableName($fdbTableType, 'M_FDB画像情報');
        $sql = str_replace('M_FDB画像情報', $tableName, $sql);
        //企業情報取得の場合、企業CDで抽出
        if ($fdbTableType === self::FDB_TABLE_TYPE_KIGYO) {
            $sql = str_replace('業者CD', '企業CD', $sql);
        }
        $rows = [];
        foreach (Fmf020FdbData::getCategoryInImage() as $category => $name) {
            //プリペアドステートメント
            $stmt = $this->prepare($sql);
            $stmt->bindIntValue('workComCode', $workComCode);
            $stmt->bindStrValue('makerCode', $makerCode);
            $stmt->bindStrValue('makerPrivateCode', $makerPrivateCode);
            $stmt->bindStrValue('commonShohinCode', $commonShohinCode);
            $stmt->bindStrValue('imageKubun', $category);
            //１行の全項目取得
            try {
                //テーブル名 -> カテゴリCD -> [M_FDB画像情報] の形式で持たせる。
                $rows += [$category => $stmt->selectFirstRow()];
            } catch (AspitNoRecordException $e) {
                $rows += [$category => []];
            }
        }
        $data += ['M_FDB画像情報' => $rows];
        return $data;
    }

    /**
     * 参照元テーブル名の取得処理。
     *
     * @param string $fdbTableType 参照元FDBテーブル区分
     * @param string $tableName    基準のテーブル名
     * @return string 参照元テーブル名
     */
    private function getReplacedTableName(string $fdbTableType, string $tableName): string
    {
        switch ($fdbTableType) {
            case self::FDB_TABLE_TYPE_WORK:
                return 'W' . $tableName;
            case self::FDB_TABLE_TYPE_KIGYO:
                return $tableName . '_企業';
            case self::FDB_TABLE_TYPE_SHONIN:
                return $tableName . '_承認前';
            default:
                return $tableName;
        }
    }

    //endregion

    //region loadDataPublishでの利用を想定したメソッド
    /**
     * 公開設定リストの取得処理。
     *
     * @param array $criteria 検索条件
     * @return array 設定リスト
     * @throws AspitDatabaseException DBエラー発生時
     */
    public function selectPublishList(array $criteria): array
    {
        $kigyoList[] = ['企業CD' => '0', '企業名称' => '全企業'];
        $shiiresakiList[] = ['仕入先CD' => '0', '仕入先名称' => '全業者'];

        //仕入先ログインの場合、M_企業を取得する
        if ($this->getAspitSession()->workUserType() === UserType::SHIIRE) {
            //SQL構築
            $sql = <<<SQL
SELECT
 [企業CD]
,[企業名称]
 FROM [M_企業] WITH(NOLOCK)
 WHERE EXISTS (
     SELECT *
     FROM (SELECT 0 AS 企業CD) AS 店舗サブクエリ
     WHERE [店舗サブクエリ].[企業CD] = [M_企業].[企業CD]
 )
 ORDER BY [企業CD]
SQL;
            //店舗サブクエリで置換
            $sql = str_replace('SELECT 0 AS 企業CD',
                $this->getSelectedTenpoSubQuery_shiiresaki($criteria['kigyoTenpo'], $criteria['tenpoKubun'], $criteria['baseDate'], 'prefix', []), $sql);

            //プリペアドステートメント
            $stmt = $this->prepare($sql);
            $this->bindSelectedTenpoValue_shiiresaki($stmt, $criteria['kigyoTenpo'], $criteria['baseDate'], 'prefix', $this->getAspitSession()->workComCode(), $this->getAspitSession()->workBrcCode());
            //複数項目取得
            $kigyoList += $stmt->selectArrayData();
        }

        //SQL構築
        $sql = <<<SQL
SELECT
 [仕入先CD]
,[仕入先名称]
 FROM [M_仕入先] WITH(NOLOCK)
 WHERE [FDB使用区分] = 1
 ORDER BY [仕入先CD]
SQL;
        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        //複数項目取得
        $shiiresakiList += $stmt->selectArrayData();

        //企業選択、業者選択リストに整形
        $kigyoList = array_map(function ($data) {
            return [
                'code'     => $data['企業CD'],
                'name'     => $data['企業名称'],
                'check'    => '1', //TODO M_FDB公開商品設定から取得
                'disabled' => '0',
                'isShiire' => '0', //固定
            ];
        }, $kigyoList);
        $workComCode = $this->getAspitSession()->workComCode();
        $shiiresakiList = array_map(function ($data) use ($workComCode) {
            return [
                'code'     => $data['仕入先CD'],
                'name'     => $data['仕入先名称'],
                'check'    => '1', //TODO M_FDBﾒｰｶｰ登録商品_INから取得
                'disabled' => ($data['仕入先CD'] === $workComCode) ? '1' : '0',
                'isShiire' => '1', //固定
            ];
        }, $shiiresakiList);

        return [
            ['title' => '企業選択', 'list' => $kigyoList],
            ['title' => '業者選択', 'list' => $shiiresakiList]
        ];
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

    //region loadLayerImageメソッドでの利用を想定したメソッド
    /**
     * ファイル情報取得処理。
     *
     * @param array $requestData リクエストデータ
     * @return array ファイル情報
     * @throws AspitDatabaseException DBエラー発生時
     */
    public function selectImageFileInfo(array $requestData): array
    {
        //TODO : 未実装
        //TODO : ShokuzaiFileUploadDao->selectFileInfoSub を参考？
        //デフォルト値返却
        return [
            "fileIdName"  => '',
            "fileIdUrl"   => '',
            "fileIdImage" => 0,
        ];
    }
    //endregion

    //region loadLayerTableメソッドでの利用を想定したメソッド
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

    //region loadLayerOutputメソッドでの利用を想定したメソッド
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
     * [W_処理状況]の処理率取得処理。
     *
     * @return string [W_処理状況].[処理率]
     * @throws AspitDatabaseException DBエラー発生時
     * @throws AspitDatabaseUnexpectedException セッション切れを除き運用上あり得ない。
     */
    public function selectProgress(string $createDateTime): string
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
            return $stmt->selectFirstData();
        } catch (AspitNoRecordException $e) {
            throw new AspitDatabaseUnexpectedException();
        }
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
