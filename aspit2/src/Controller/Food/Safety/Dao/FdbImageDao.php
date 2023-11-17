<?php
/**
 * Aspit
 */
declare(strict_types=1);

namespace App\Controller\Food\Safety\Dao;

use App\Common\Dao\BaseAspitDao;
use App\Common\Exception\AspitDatabaseException;
use App\Common\Exception\AspitNoRecordException;
use App\Common\Item\AspitItem;

/**
 * 以下のいずれかの[画像ファイル]のDAOクラス。
 *
 * ・[M_FDB画像情報].[画像ファイル]
 * ・[M_FDB画像情報_企業].[画像ファイル]
 * ・[M_FDB画像情報_承認前].[画像ファイル]
 * ・[WM_FDB画像情報].[画像ファイル]
 * ・[TMP_FDB画像情報].[画像ファイル]
 *
 * ただし、[画像区分]が'G09'、'G10'、'G99'の場合は別のテーブルから画像を取得する
 * ○[画像区分]='G09'の場合
 * ・[M_FDB商品情報_品質詳細].[製造工程図]
 * ・[M_FDB商品情報_品質詳細_企業].[製造工程図]
 * ・[M_FDB商品情報_品質詳細_承認前].[製造工程図]
 * ・[WM_FDB商品情報_品質詳細].[製造工程図]
 * ・[TMP_FDB商品情報_品質詳細].[製造工程図]
 * ○[画像区分]='G10'の場合
 * ・[M_FDB商品情報_品質詳細].[品質規格と管理基準]
 * ・[M_FDB商品情報_品質詳細_企業].[品質規格と管理基準]
 * ・[M_FDB商品情報_品質詳細_承認前].[品質規格と管理基準]
 * ・[WM_FDB商品情報_品質詳細].[品質規格と管理基準]
 * ・[TMP_FDB商品情報_品質詳細].[品質規格と管理基準]
 * ○[画像区分]='G99'の場合
 * ・[M_FDBASPIT添付ファイル].[添付ファイル]
 * ・[M_FDBASPIT添付ファイル_企業].[添付ファイル]
 * ・[M_FDBASPIT添付ファイル_承認前].[添付ファイル]
 * ・[WM_FDBASPIT添付ファイル].[添付ファイル]
 * ・[TMP_FDBASPIT添付ファイル].[添付ファイル]
 *
 * @category DataAccessObject
 * @version  Rev 23.9.28  V2A9-98 食の安心情報サービス　リニューアル（s-1162） by 吉村
 */
class FdbImageDao extends BaseAspitDao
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
     * [M_FDB画像情報].[画像ファイル]の取得処理。
     *
     * ただし、[画像区分]が'G09'、'G10'、'G99'の場合は別のテーブルから画像を取得する
     * ○[画像区分]='G09'の場合
     * ・[M_FDB商品情報_品質詳細].[製造工程図]
     * ○[画像区分]='G10'の場合
     * ・[M_FDB商品情報_品質詳細].[品質規格と管理基準]
     * ○[画像区分]='G99'の場合
     * ・[M_FDBASPIT添付ファイル].[添付ファイル]
     *
     * @param array $requestData 要求データ
     * @return string 画像ファイルデータ
     * @throws AspitDatabaseException DBエラー発生時
     */
    public function selectFdbImage(array $requestData): string
    {
        switch ($requestData['imageKubun']) {
            case 'G09':
                //SQL構築
                $sql = <<<SQL
SELECT [製造工程図] FROM [M_FDB商品情報_品質詳細] WITH(NOLOCK)
 WHERE [業者CD] = :gyoshaCode
   AND [メーカーコード] = :makerCode
   AND [メーカープライベートコード] = :makerPrivateCode
   AND [共通商品コード] = :commonItemCode
   AND [製造工程図_拡張子] IN ('jpg', 'JPG')
SQL;
                //プリペアドステートメント
                $stmt = $this->prepare($sql);
                $stmt->bindIntValue('gyoshaCode', $requestData['gyoshaCode']);
                $stmt->bindStrValue('makerCode', $requestData['makerCode']);
                $stmt->bindStrValue('makerPrivateCode', $requestData['makerPrivateCode']);
                $stmt->bindStrValue('commonItemCode', $requestData['commonItemCode']);
                break;
            case 'G10':
                //SQL構築
                $sql = <<<SQL
SELECT [品質規格と管理基準] FROM [M_FDB商品情報_品質詳細] WITH(NOLOCK)
 WHERE [業者CD] = :gyoshaCode
   AND [メーカーコード] = :makerCode
   AND [メーカープライベートコード] = :makerPrivateCode
   AND [共通商品コード] = :commonItemCode
   AND [品質規格と管理基準_拡張子] IN ('jpg', 'JPG')
SQL;
                //プリペアドステートメント
                $stmt = $this->prepare($sql);
                $stmt->bindIntValue('gyoshaCode', $requestData['gyoshaCode']);
                $stmt->bindStrValue('makerCode', $requestData['makerCode']);
                $stmt->bindStrValue('makerPrivateCode', $requestData['makerPrivateCode']);
                $stmt->bindStrValue('commonItemCode', $requestData['commonItemCode']);
                break;
            case 'G99':
                //SQL構築
                $sql = <<<SQL
SELECT [添付ファイル] FROM [M_FDBASPIT添付ファイル] WITH(NOLOCK)
 WHERE [業者CD] = :gyoshaCode
   AND [メーカーコード] = :makerCode
   AND [メーカープライベートコード] = :makerPrivateCode
   AND [共通商品コード] = :commonItemCode
   AND [添付ファイルCD] = :fileCode
   AND [添付ファイル_拡張子] IN ('jpg', 'JPG')
SQL;
                //プリペアドステートメント
                $stmt = $this->prepare($sql);
                $stmt->bindIntValue('gyoshaCode', $requestData['gyoshaCode']);
                $stmt->bindStrValue('makerCode', $requestData['makerCode']);
                $stmt->bindStrValue('makerPrivateCode', $requestData['makerPrivateCode']);
                $stmt->bindStrValue('commonItemCode', $requestData['commonItemCode']);
                $stmt->bindIntValue('fileCode', $requestData['fileCode']);
                break;
            default:
                //SQL構築
                $sql = <<<SQL
SELECT [画像ファイル] FROM [M_FDB画像情報] WITH(NOLOCK)
 WHERE [業者CD] = :gyoshaCode
   AND [メーカーコード] = :makerCode
   AND [メーカープライベートコード] = :makerPrivateCode
   AND [共通商品コード] = :commonItemCode
   AND [画像区分] = :imageKubun
   AND [拡張子] IN ('jpg', 'JPG')
SQL;
                //プリペアドステートメント
                $stmt = $this->prepare($sql);
                $stmt->bindIntValue('gyoshaCode', $requestData['gyoshaCode']);
                $stmt->bindStrValue('makerCode', $requestData['makerCode']);
                $stmt->bindStrValue('makerPrivateCode', $requestData['makerPrivateCode']);
                $stmt->bindStrValue('commonItemCode', $requestData['commonItemCode']);
                $stmt->bindStrValue('imageKubun', $requestData['imageKubun']);
                break;
        }
        try {
            //単一項目取得
            return $stmt->selectFirstData();
        } catch (AspitNoRecordException $e) {
            return '';
        }
    }

    /**
     * [M_FDB画像情報_企業].[画像ファイル]の取得処理。
     *
     * ただし、[画像区分]が'G09'、'G10'、'G99'の場合は別のテーブルから画像を取得する
     * ○[画像区分]='G09'の場合
     * ・[M_FDB商品情報_品質詳細_企業].[製造工程図]
     * ○[画像区分]='G10'の場合
     * ・[M_FDB商品情報_品質詳細_企業].[品質規格と管理基準]
     * ○[画像区分]='G99'の場合
     * ・[M_FDBASPIT添付ファイル_企業].[添付ファイル]
     *
     * @param array $requestData 要求データ
     * @return string 画像ファイルデータ
     * @throws AspitDatabaseException DBエラー発生時
     */
    public function selectFdbImageKigyo(array $requestData): string
    {
        switch ($requestData['imageKubun']) {
            case 'G09':
                //SQL構築
                $sql = <<<SQL
SELECT [製造工程図] FROM [M_FDB商品情報_品質詳細_企業] WITH(NOLOCK)
 WHERE [企業CD] = :kigyoCode
   AND [メーカーコード] = :makerCode
   AND [メーカープライベートコード] = :makerPrivateCode
   AND [共通商品コード] = :commonItemCode
   AND [製造工程図_拡張子] IN ('jpg', 'JPG')
SQL;
                //プリペアドステートメント
                $stmt = $this->prepare($sql);
                $stmt->bindIntValue('kigyoCode', $requestData['kigyoCode']);
                $stmt->bindStrValue('makerCode', $requestData['makerCode']);
                $stmt->bindStrValue('makerPrivateCode', $requestData['makerPrivateCode']);
                $stmt->bindStrValue('commonItemCode', $requestData['commonItemCode']);
                break;
            case 'G10':
                //SQL構築
                $sql = <<<SQL
SELECT [品質規格と管理基準] FROM [M_FDB商品情報_品質詳細_企業] WITH(NOLOCK)
 WHERE [企業CD] = :kigyoCode
   AND [メーカーコード] = :makerCode
   AND [メーカープライベートコード] = :makerPrivateCode
   AND [共通商品コード] = :commonItemCode
   AND [品質規格と管理基準_拡張子] IN ('jpg', 'JPG')
SQL;
                //プリペアドステートメント
                $stmt = $this->prepare($sql);
                $stmt->bindIntValue('kigyoCode', $requestData['kigyoCode']);
                $stmt->bindStrValue('makerCode', $requestData['makerCode']);
                $stmt->bindStrValue('makerPrivateCode', $requestData['makerPrivateCode']);
                $stmt->bindStrValue('commonItemCode', $requestData['commonItemCode']);
                break;
            case 'G99':
                //SQL構築
                $sql = <<<SQL
SELECT [添付ファイル] FROM [M_FDBASPIT添付ファイル_企業] WITH(NOLOCK)
 WHERE [企業CD] = :kigyoCode
   AND [メーカーコード] = :makerCode
   AND [メーカープライベートコード] = :makerPrivateCode
   AND [共通商品コード] = :commonItemCode
   AND [添付ファイルCD] = :fileCode
   AND [添付ファイル_拡張子] IN ('jpg', 'JPG')
SQL;
                //プリペアドステートメント
                $stmt = $this->prepare($sql);
                $stmt->bindIntValue('kigyoCode', $requestData['kigyoCode']);
                $stmt->bindStrValue('makerCode', $requestData['makerCode']);
                $stmt->bindStrValue('makerPrivateCode', $requestData['makerPrivateCode']);
                $stmt->bindStrValue('commonItemCode', $requestData['commonItemCode']);
                $stmt->bindIntValue('fileCode', $requestData['fileCode']);
                break;
            default:
                //SQL構築
                $sql = <<<SQL
SELECT [画像ファイル] FROM [M_FDB画像情報_企業] WITH(NOLOCK)
 WHERE [企業CD] = :kigyoCode
   AND [メーカーコード] = :makerCode
   AND [メーカープライベートコード] = :makerPrivateCode
   AND [共通商品コード] = :commonItemCode
   AND [画像区分] = :imageKubun
   AND [拡張子] IN ('jpg', 'JPG')
SQL;
                //プリペアドステートメント
                $stmt = $this->prepare($sql);
                $stmt->bindIntValue('kigyoCode', $requestData['kigyoCode']);
                $stmt->bindStrValue('makerCode', $requestData['makerCode']);
                $stmt->bindStrValue('makerPrivateCode', $requestData['makerPrivateCode']);
                $stmt->bindStrValue('commonItemCode', $requestData['commonItemCode']);
                $stmt->bindStrValue('imageKubun', $requestData['imageKubun']);
                break;
        }
        try {
            //単一項目取得
            return $stmt->selectFirstData();
        } catch (AspitNoRecordException $e) {
            return '';
        }
    }

    /**
     * [M_FDB画像情報_承認前].[画像ファイル]の取得処理。
     *
     * ただし、[画像区分]が'G09'、'G10'、'G99'の場合は別のテーブルから画像を取得する
     * ○[画像区分]='G09'の場合
     * ・[M_FDB商品情報_品質詳細_承認前].[製造工程図]
     * ○[画像区分]='G10'の場合
     * ・[M_FDB商品情報_品質詳細_承認前].[品質規格と管理基準]
     * ○[画像区分]='G99'の場合
     * ・[M_FDBASPIT添付ファイル_承認前].[添付ファイル]
     *
     * @param array $requestData 要求データ
     * @return string 画像ファイルデータ
     * @throws AspitDatabaseException DBエラー発生時
     */
    public function selectFdbImageUnapproved(array $requestData): string
    {
        switch ($requestData['imageKubun']) {
            case 'G09':
                //SQL構築
                $sql = <<<SQL
SELECT [製造工程図] FROM [M_FDB商品情報_品質詳細_承認前] WITH(NOLOCK)
 WHERE [承認依頼ID] = :requestId
   AND [業者CD] = :gyoshaCode
   AND [メーカーコード] = :makerCode
   AND [メーカープライベートコード] = :makerPrivateCode
   AND [共通商品コード] = :commonItemCode
   AND [製造工程図_拡張子] IN ('jpg', 'JPG')
SQL;
                //プリペアドステートメント
                $stmt = $this->prepare($sql);
                $stmt->bindIntValue('requestId', $requestData['requestId']);
                $stmt->bindIntValue('gyoshaCode', $requestData['gyoshaCode']);
                $stmt->bindStrValue('makerCode', $requestData['makerCode']);
                $stmt->bindStrValue('makerPrivateCode', $requestData['makerPrivateCode']);
                $stmt->bindStrValue('commonItemCode', $requestData['commonItemCode']);
                break;
            case 'G10':
                //SQL構築
                $sql = <<<SQL
SELECT [品質規格と管理基準] FROM [M_FDB商品情報_品質詳細_承認前] WITH(NOLOCK)
 WHERE [承認依頼ID] = :requestId
   AND [業者CD] = :gyoshaCode
   AND [メーカーコード] = :makerCode
   AND [メーカープライベートコード] = :makerPrivateCode
   AND [共通商品コード] = :commonItemCode
   AND [品質規格と管理基準_拡張子] IN ('jpg', 'JPG')
SQL;
                //プリペアドステートメント
                $stmt = $this->prepare($sql);
                $stmt->bindIntValue('requestId', $requestData['requestId']);
                $stmt->bindIntValue('gyoshaCode', $requestData['gyoshaCode']);
                $stmt->bindStrValue('makerCode', $requestData['makerCode']);
                $stmt->bindStrValue('makerPrivateCode', $requestData['makerPrivateCode']);
                $stmt->bindStrValue('commonItemCode', $requestData['commonItemCode']);
                break;
            case 'G99':
                //SQL構築
                $sql = <<<SQL
SELECT [添付ファイル] FROM [M_FDBASPIT添付ファイル_承認前] WITH(NOLOCK)
 WHERE [承認依頼ID] = :requestId
   AND [業者CD] = :gyoshaCode
   AND [メーカーコード] = :makerCode
   AND [メーカープライベートコード] = :makerPrivateCode
   AND [共通商品コード] = :commonItemCode
   AND [添付ファイルCD] = :fileCode
   AND [添付ファイル_拡張子] IN ('jpg', 'JPG')
SQL;
                //プリペアドステートメント
                $stmt = $this->prepare($sql);
                $stmt->bindIntValue('requestId', $requestData['requestId']);
                $stmt->bindIntValue('gyoshaCode', $requestData['gyoshaCode']);
                $stmt->bindStrValue('makerCode', $requestData['makerCode']);
                $stmt->bindStrValue('makerPrivateCode', $requestData['makerPrivateCode']);
                $stmt->bindStrValue('commonItemCode', $requestData['commonItemCode']);
                $stmt->bindIntValue('fileCode', $requestData['fileCode']);
                break;
            default:
                //SQL構築
                $sql = <<<SQL
SELECT [画像ファイル] FROM [M_FDB画像情報_承認前] WITH(NOLOCK)
 WHERE [承認依頼ID] = :requestId
   AND [業者CD] = :gyoshaCode
   AND [メーカーコード] = :makerCode
   AND [メーカープライベートコード] = :makerPrivateCode
   AND [共通商品コード] = :commonItemCode
   AND [画像区分] = :imageKubun
   AND [拡張子] IN ('jpg', 'JPG')
SQL;
                //プリペアドステートメント
                $stmt = $this->prepare($sql);
                $stmt->bindIntValue('requestId', $requestData['requestId']);
                $stmt->bindIntValue('gyoshaCode', $requestData['gyoshaCode']);
                $stmt->bindStrValue('makerCode', $requestData['makerCode']);
                $stmt->bindStrValue('makerPrivateCode', $requestData['makerPrivateCode']);
                $stmt->bindStrValue('commonItemCode', $requestData['commonItemCode']);
                $stmt->bindStrValue('imageKubun', $requestData['imageKubun']);
                break;
        }
        try {
            //単一項目取得
            return $stmt->selectFirstData();
        } catch (AspitNoRecordException $e) {
            return '';
        }
    }

    /**
     * [WM_FDB画像情報].[画像ファイル]の取得処理。
     *
     * ただし、[画像区分]が'G09'、'G10'、'G99'の場合は別のテーブルから画像を取得する
     * ○[画像区分]='G09'の場合
     * ・[WM_FDB商品情報_品質詳細].[製造工程図]
     * ○[画像区分]='G10'の場合
     * ・[WM_FDB商品情報_品質詳細].[品質規格と管理基準]
     * ○[画像区分]='G99'の場合
     * ・[WM_FDBASPIT添付ファイル].[添付ファイル]
     *
     * @param array $requestData 要求データ
     * @return string 画像ファイルデータ
     * @throws AspitDatabaseException DBエラー発生時
     */
    public function selectFdbImageWork(array $requestData): string
    {
        switch ($requestData['imageKubun']) {
            case 'G09':
                //SQL構築
                $sql = <<<SQL
SELECT [製造工程図] FROM [WM_FDB商品情報_品質詳細] WITH(NOLOCK)
 WHERE [AspitID] = :aspitId
   AND [作成日時] = :createDate
   AND [業者CD] = :gyoshaCode
   AND [メーカーコード] = :makerCode
   AND [メーカープライベートコード] = :makerPrivateCode
   AND [共通商品コード] = :commonItemCode
   AND [製造工程図_拡張子] IN ('jpg', 'JPG')
SQL;
                //プリペアドステートメント
                $stmt = $this->prepare($sql);
                $stmt->bindStrValue('aspitId', $this->getAspitID());
                $stmt->bindStrValue('createDate', $requestData['createDate']);
                $stmt->bindIntValue('requestId', $requestData['requestId']);
                $stmt->bindIntValue('gyoshaCode', $requestData['gyoshaCode']);
                $stmt->bindStrValue('makerCode', $requestData['makerCode']);
                $stmt->bindStrValue('makerPrivateCode', $requestData['makerPrivateCode']);
                $stmt->bindStrValue('commonItemCode', $requestData['commonItemCode']);
                break;
            case 'G10':
                //SQL構築
                $sql = <<<SQL
SELECT [品質規格と管理基準] FROM [WM_FDB商品情報_品質詳細] WITH(NOLOCK)
 WHERE [AspitID] = :aspitId
   AND [作成日時] = :createDate
   AND [業者CD] = :gyoshaCode
   AND [メーカーコード] = :makerCode
   AND [メーカープライベートコード] = :makerPrivateCode
   AND [共通商品コード] = :commonItemCode
   AND [品質規格と管理基準_拡張子] IN ('jpg', 'JPG')
SQL;
                //プリペアドステートメント
                $stmt = $this->prepare($sql);
                $stmt->bindStrValue('aspitId', $this->getAspitID());
                $stmt->bindStrValue('createDate', $requestData['createDate']);
                $stmt->bindIntValue('gyoshaCode', $requestData['gyoshaCode']);
                $stmt->bindStrValue('makerCode', $requestData['makerCode']);
                $stmt->bindStrValue('makerPrivateCode', $requestData['makerPrivateCode']);
                $stmt->bindStrValue('commonItemCode', $requestData['commonItemCode']);
                break;
            case 'G99':
                //SQL構築
                $sql = <<<SQL
SELECT [添付ファイル] FROM [WM_FDBASPIT添付ファイル] WITH(NOLOCK)
 WHERE [AspitID] = :aspitId
   AND [作成日時] = :createDate
   AND [業者CD] = :gyoshaCode
   AND [メーカーコード] = :makerCode
   AND [メーカープライベートコード] = :makerPrivateCode
   AND [共通商品コード] = :commonItemCode
   AND [添付ファイルCD] = :fileCode
   AND [添付ファイル_拡張子] IN ('jpg', 'JPG')
SQL;
                //プリペアドステートメント
                $stmt = $this->prepare($sql);
                $stmt->bindStrValue('aspitId', $this->getAspitID());
                $stmt->bindStrValue('createDate', $requestData['createDate']);
                $stmt->bindIntValue('gyoshaCode', $requestData['gyoshaCode']);
                $stmt->bindStrValue('makerCode', $requestData['makerCode']);
                $stmt->bindStrValue('makerPrivateCode', $requestData['makerPrivateCode']);
                $stmt->bindStrValue('commonItemCode', $requestData['commonItemCode']);
                $stmt->bindIntValue('fileCode', $requestData['fileCode']);
                break;
            default:
                //SQL構築
                $sql = <<<SQL
SELECT [画像ファイル] FROM [WM_FDB画像情報] WITH(NOLOCK)
 WHERE [AspitID] = :aspitId
   AND [作成日時] = :createDate
   AND [業者CD] = :gyoshaCode
   AND [メーカーコード] = :makerCode
   AND [メーカープライベートコード] = :makerPrivateCode
   AND [共通商品コード] = :commonItemCode
   AND [画像区分] = :imageKubun
   AND [拡張子] IN ('jpg', 'JPG')
SQL;
                //プリペアドステートメント
                $stmt = $this->prepare($sql);
                $stmt->bindStrValue('aspitId', $this->getAspitID());
                $stmt->bindStrValue('createDate', $requestData['createDate']);
                $stmt->bindIntValue('gyoshaCode', $requestData['gyoshaCode']);
                $stmt->bindStrValue('makerCode', $requestData['makerCode']);
                $stmt->bindStrValue('makerPrivateCode', $requestData['makerPrivateCode']);
                $stmt->bindStrValue('commonItemCode', $requestData['commonItemCode']);
                $stmt->bindStrValue('imageKubun', $requestData['imageKubun']);
                break;
        }
        try {
            //単一項目取得
            return $stmt->selectFirstData();
        } catch (AspitNoRecordException $e) {
            return '';
        }
    }

    /**
     * [TMP_FDB画像情報].[画像ファイル]の取得処理。
     *
     * ただし、[画像区分]が'G09'、'G10'、'G99'の場合は別のテーブルから画像を取得する
     * ○[画像区分]='G09'の場合
     * ・[TMP_FDB商品情報_品質詳細].[製造工程図]
     * ○[画像区分]='G10'の場合
     * ・[TMP_FDB商品情報_品質詳細].[品質規格と管理基準]
     * ○[画像区分]='G99'の場合
     * ・[TMP_FDBASPIT添付ファイル].[添付ファイル]
     *
     * @param array $requestData 要求データ
     * @return string 画像ファイルデータ
     * @throws AspitDatabaseException DBエラー発生時
     */
    public function selectFdbImageTemp(array $requestData): string
    {
        switch ($requestData['imageKubun']) {
            case 'G09':
                //SQL構築
                $sql = <<<SQL
SELECT [製造工程図] FROM [TMP_FDB商品情報_品質詳細] WITH(NOLOCK)
 WHERE [作成日時] = :createDate
   AND [業者CD] = :gyoshaCode
   AND [企業CD] = :kigyoCode
   AND [メーカーコード] = :makerCode
   AND [メーカープライベートコード] = :makerPrivateCode
   AND [共通商品コード] = :commonItemCode
   AND [製造工程図_拡張子] IN ('jpg', 'JPG')
SQL;
                //プリペアドステートメント
                $stmt = $this->prepare($sql);
                $stmt->bindStrValue('createDate', $requestData['createDate']);
                $stmt->bindIntValue('gyoshaCode', $requestData['gyoshaCode']);
                $stmt->bindIntValue('kigyoCode', $requestData['kigyoCode']);
                $stmt->bindStrValue('makerCode', $requestData['makerCode']);
                $stmt->bindStrValue('makerPrivateCode', $requestData['makerPrivateCode']);
                $stmt->bindStrValue('commonItemCode', $requestData['commonItemCode']);
                break;
            case 'G10':
                //SQL構築
                $sql = <<<SQL
SELECT [品質規格と管理基準] FROM [TMP_FDB商品情報_品質詳細] WITH(NOLOCK)
 WHERE [作成日時] = :createDate
   AND [業者CD] = :gyoshaCode
   AND [企業CD] = :kigyoCode
   AND [メーカーコード] = :makerCode
   AND [メーカープライベートコード] = :makerPrivateCode
   AND [共通商品コード] = :commonItemCode
   AND [品質規格と管理基準_拡張子] IN ('jpg', 'JPG')
SQL;
                //プリペアドステートメント
                $stmt = $this->prepare($sql);
                $stmt->bindStrValue('createDate', $requestData['createDate']);
                $stmt->bindIntValue('gyoshaCode', $requestData['gyoshaCode']);
                $stmt->bindIntValue('kigyoCode', $requestData['kigyoCode']);
                $stmt->bindStrValue('makerCode', $requestData['makerCode']);
                $stmt->bindStrValue('makerPrivateCode', $requestData['makerPrivateCode']);
                $stmt->bindStrValue('commonItemCode', $requestData['commonItemCode']);
                break;
            case 'G99':
                //SQL構築
                $sql = <<<SQL
SELECT [添付ファイル] FROM [TMP_FDBASPIT添付ファイル] WITH(NOLOCK)
 WHERE [作成日時] = :createDate
   AND [業者CD] = :gyoshaCode
   AND [企業CD] = :kigyoCode
   AND [メーカーコード] = :makerCode
   AND [メーカープライベートコード] = :makerPrivateCode
   AND [共通商品コード] = :commonItemCode
   AND [添付ファイルCD] = :fileCode
   AND [添付ファイル_拡張子] IN ('jpg', 'JPG')
SQL;
                //プリペアドステートメント
                $stmt = $this->prepare($sql);
                $stmt->bindStrValue('createDate', $requestData['createDate']);
                $stmt->bindIntValue('gyoshaCode', $requestData['gyoshaCode']);
                $stmt->bindIntValue('kigyoCode', $requestData['kigyoCode']);
                $stmt->bindStrValue('makerCode', $requestData['makerCode']);
                $stmt->bindStrValue('makerPrivateCode', $requestData['makerPrivateCode']);
                $stmt->bindStrValue('commonItemCode', $requestData['commonItemCode']);
                $stmt->bindIntValue('fileCode', $requestData['fileCode']);
                break;
            default:
                //SQL構築
                $sql = <<<SQL
SELECT [画像ファイル] FROM [TMP_FDB画像情報] WITH(NOLOCK)
 WHERE [作成日時] = :createDate
   AND [業者CD] = :gyoshaCode
   AND [企業CD] = :kigyoCode
   AND [メーカーコード] = :makerCode
   AND [メーカープライベートコード] = :makerPrivateCode
   AND [共通商品コード] = :commonItemCode
   AND [画像区分] = :imageKubun
   AND [拡張子] IN ('jpg', 'JPG')
SQL;
                //プリペアドステートメント
                $stmt = $this->prepare($sql);
                $stmt->bindStrValue('createDate', $requestData['createDate']);
                $stmt->bindIntValue('gyoshaCode', $requestData['gyoshaCode']);
                $stmt->bindIntValue('kigyoCode', $requestData['kigyoCode']);
                $stmt->bindStrValue('makerCode', $requestData['makerCode']);
                $stmt->bindStrValue('makerPrivateCode', $requestData['makerPrivateCode']);
                $stmt->bindStrValue('commonItemCode', $requestData['commonItemCode']);
                $stmt->bindStrValue('imageKubun', $requestData['imageKubun']);
                break;
        }
        try {
            //単一項目取得
            return $stmt->selectFirstData();
        } catch (AspitNoRecordException $e) {
            return '';
        }
    }
}
