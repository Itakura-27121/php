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
     * @param array $requestData 要求データ
     * @return string 画像ファイルデータ
     * @throws AspitDatabaseException DBエラー発生時
     */
    public function selectFdbImage(array $requestData): string
    {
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
     * @param array $requestData 要求データ
     * @return string 画像ファイルデータ
     * @throws AspitDatabaseException DBエラー発生時
     */
    public function selectFdbImageKigyo(array $requestData): string
    {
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
     * @param array $requestData 要求データ
     * @return string 画像ファイルデータ
     * @throws AspitDatabaseException DBエラー発生時
     */
    public function selectFdbImageUnapproved(array $requestData): string
    {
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
     * @param array $requestData 要求データ
     * @return string 画像ファイルデータ
     * @throws AspitDatabaseException DBエラー発生時
     */
    public function selectFdbImageWork(array $requestData): string
    {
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
        $stmt->bindStrValue('aspitId', '');
        $stmt->bindStrValue('createDate', $requestData['createDate']);
        $stmt->bindIntValue('gyoshaCode', $requestData['gyoshaCode']);
        $stmt->bindStrValue('makerCode', $requestData['makerCode']);
        $stmt->bindStrValue('makerPrivateCode', $requestData['makerPrivateCode']);
        $stmt->bindStrValue('commonItemCode', $requestData['commonItemCode']);
        $stmt->bindStrValue('imageKubun', $requestData['imageKubun']);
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
     * @param array $requestData 要求データ
     * @return string 画像ファイルデータ
     * @throws AspitDatabaseException DBエラー発生時
     */
    public function selectFdbImageTemp(array $requestData): string
    {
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
        try {
            //単一項目取得
            return $stmt->selectFirstData();
        } catch (AspitNoRecordException $e) {
            return '';
        }
    }
}
