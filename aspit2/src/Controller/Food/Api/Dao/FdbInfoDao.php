<?php
/**
 * Aspit
 */
declare(strict_types=1);

namespace App\Controller\Food\Api\Dao;

//インポート
use App\Common\Dao\Food\BaseAspitFoodDao;
use App\Common\Enum\UserType;
use App\Common\Exception\AspitDatabaseException;
use App\Common\Exception\AspitDatabaseUnexpectedException;
use App\Common\Exception\AspitNoRecordException;
use App\Common\Item\AspitItem;

/**
 * FDB情報取得用のDAOクラス。
 *
 * 当面はFDB画像表示処理用に使用。
 *
 * @category DataAccessObject
 * @version  Rev 19.1.9   No.18_041 食材マスタ関連機能改修(s-715,s-756,s-798,s-797,s-802,s-847,s-859,s-873) 新規作成 by 吉村
 */
class FdbInfoDao extends BaseAspitFoodDao
{
    /** 画像扱い拡張子のリスト。 */
    const IMAGE_TYPE_LIST = ["jpg", "jpeg", "png", "gif"];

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
     * FDB情報取得処理。
     *
     * @param array $requestData リクエストデータ
     *                           [
     *                           'kigyoCode'             =>企業CD,
     *                           'shiiresakiCode'        =>業者CD,
     *                           'shiiresakiShokuzaiCode'=>仕入先食材CD,
     *                           ]
     * @return array FDB情報
     *                           [
     *                           'TBLFLG'        =>'1'or'0',
     *                           'kigyoCode'     =>企業CD,
     *                           'shiiresakiCode'=>業者CD,
     *                           'makerCode'     =>メーカーコード,
     *                           'privateCode'   =>メーカープライベートコード,
     *                           'commonCode'    =>共通商品コード,
     *                           'type'          =>拡張子,
     *                           ]
     * @throws AspitDatabaseException DBエラー発生時
     */
    public function selectFdbInfo(array $requestData): array
    {
        $userType = $this->getAspitSession()->workUserType();
        switch ($userType) {
            case UserType::HONBU:
            case UserType::TENPO:
            case UserType::SVR:
                $fdbInfo = $this->selectFdbInfo_kigyo($requestData);
                if (!$fdbInfo) {
                    $fdbInfo = $this->selectFdbInfo_gyosha($requestData);
                }
                break;
            case UserType::SHIIRE:
                $fdbInfo = $this->selectFdbInfo_gyosha($requestData);
                break;
            default:
                //管理者・メーカーは使用しない想定
                throw new AspitDatabaseUnexpectedException();
        }
        return $fdbInfo;
    }

    /**
     * [M_FDB商品関連_企業]情報取得処理。
     *
     *
     * @param array $requestData リクエストデータ
     *                           [
     *                           'kigyoCode'             =>企業CD,
     *                           'shiiresakiCode'        =>業者CD,
     *                           'shiiresakiShokuzaiCode'=>仕入先食材CD,
     *                           ]
     * @return array [M_FDB商品関連_企業]情報。
     * @throws AspitDatabaseException DBエラー発生時
     */
    private function selectFdbInfo_kigyo(array $requestData): array
    {
        //SQL構築
        $sql = <<<SQL
SELECT
 1 AS データ区分
,[FDBFLG]
,[TBLFLG]
,[メーカーコード]
,[メーカープライベートコード]
,[共通商品コード]
 FROM [M_FDB商品関連_企業] WITH(NOLOCK)
 WHERE [企業CD] = :kigyoCode
 AND [業者CD] = :shiiresakiCode
 AND [業者食材CD] = :shiiresakiShokuzaiCode
SQL;
        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindIntValue('kigyoCode', $requestData['kigyoCode']);
        $stmt->bindIntValue('shiiresakiCode', $requestData['shiiresakiCode']);
        $stmt->bindStrValue('shiiresakiShokuzaiCode', $requestData['shiiresakiShokuzaiCode']);
        try {
            //１行取得
            $row = $stmt->selectFirstRow();
            $fdbInfo = [
                'isKigyo'        => false,
                'kigyoCode'      => $requestData['kigyoCode'],
                'shiiresakiCode' => $requestData['shiiresakiCode'],
                'makerCode'      => $row['メーカーコード'],
                'privateCode'    => $row['メーカープライベートコード'],
                'commonCode'     => $row['共通商品コード'],
            ];
            if ($row['FDBFLG'] === '1') {
                if ($row['TBLFLG'] === '1') {
                    //あり得ない
                    throw new AspitDatabaseUnexpectedException();
                } else {
                    $fdbInfo['shiiresakiCode'] = '0';
                }
            } else {
                if ($row['TBLFLG'] === '1') {
                    $fdbInfo['isKigyo'] = true;
                }
            }
            return $fdbInfo;
        } catch (AspitNoRecordException $e) {
            return [];
        }
    }

    /**
     * [M_FDB商品関連]情報取得処理。
     *
     *
     * @param array $requestData リクエストデータ
     *                           [
     *                           'kigyoCode'             =>企業CD,
     *                           'shiiresakiCode'        =>業者CD,
     *                           'shiiresakiShokuzaiCode'=>仕入先食材CD,
     *                           ]
     * @return array [M_FDB商品関連_企業]情報。
     * @throws AspitDatabaseException DBエラー発生時
     */
    private function selectFdbInfo_gyosha(array $requestData): array
    {
        //SQL構築
        $sql = <<<SQL
SELECT TOP 1
 2 AS データ区分
,[FDBFLG]
,[メーカーコード]
,[メーカープライベートコード]
,[共通商品コード]
 FROM [M_FDB商品関連] WITH(NOLOCK)
 WHERE [企業CD] IN (0, :kigyoCode)
 AND [業者CD] = :shiiresakiCode
 AND [業者食材CD] = :shiiresakiShokuzaiCode
 ORDER BY [企業CD] DESC
SQL;
        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindIntValue('kigyoCode', $requestData['kigyoCode']);
        $stmt->bindIntValue('shiiresakiCode', $requestData['shiiresakiCode']);
        $stmt->bindStrValue('shiiresakiShokuzaiCode', $requestData['shiiresakiShokuzaiCode']);
        try {
            //１行取得
            $row = $stmt->selectFirstRow();
            $fdbInfo = [
                'isKigyo'        => false,
                'kigyoCode'      => $requestData['kigyoCode'],
                'shiiresakiCode' => $requestData['shiiresakiCode'],
                'makerCode'      => $row['メーカーコード'],
                'privateCode'    => $row['メーカープライベートコード'],
                'commonCode'     => $row['共通商品コード'],
            ];
            if ($row['FDBFLG'] === '1') {
                $fdbInfo['shiiresakiCode'] = '0';
            }
            return $fdbInfo;
        } catch (AspitNoRecordException $e) {
            return [];
        }
    }


    /**
     * FDB画像情報の拡張子の取得処理。
     *
     * @param array $fdbInfo FDB情報
     *                       [
     *                       'isKigyo'       =>true or false,
     *                       'kigyoCode'     =>企業CD,
     *                       'shiiresakiCode'=>業者CD,
     *                       'makerCode'     =>メーカーコード,
     *                       'privateCode'   =>メーカープライベートコード,
     *                       'commonCode'    =>共通商品コード,
     *                       ]
     * @return string FDB画像情報の拡張子
     * @throws AspitDatabaseException DBエラー発生時
     */
    public function selectContentType(array $fdbInfo): string
    {
        if ($fdbInfo) {
            //SQL構築
            $sql = <<<SQL
SELECT
 [拡張子]
 FROM [M_FDB画像情報] WITH(NOLOCK)
 WHERE [業者CD] = :shiiresakiCode
 AND [メーカーコード] = :makerCode
 AND [メーカープライベートコード] = :privateCode
 AND [共通商品コード] = :commonCode
 AND [画像区分] = 'G01'
 AND [画像ファイル] IS NOT NULL
SQL;
            if ($fdbInfo['isKigyo']) {
                $sql = str_replace('[M_FDB画像情報]', '[M_FDB画像情報_企業]', $sql);
                $sql = str_replace('[業者CD] = :shiiresakiCode', '[企業CD] = :kigyoCode', $sql);
            }
            //プリペアドステートメント
            $stmt = $this->prepare($sql);
            if ($fdbInfo['isKigyo']) {
                $stmt->bindIntValue('kigyoCode', $fdbInfo['kigyoCode']);
            } else {
                $stmt->bindIntValue('shiiresakiCode', $fdbInfo['shiiresakiCode']);
            }
            $stmt->bindStrValue('makerCode', $fdbInfo['makerCode']);
            $stmt->bindStrValue('privateCode', $fdbInfo['privateCode']);
            $stmt->bindStrValue('commonCode', $fdbInfo['commonCode']);
            try {
                $contentType = $stmt->selectFirstData();
            } catch (AspitNoRecordException $e) {
                $contentType = '';
            }
        } else {
            $contentType = '';
        }
        return strtolower($contentType);
    }

    /**
     * FDB画像情報の取得処理。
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
     * @param array  $fdbInfo        FDB情報
     *                               [
     *                               'isKigyo'       =>true or false,
     *                               'kigyoCode'     =>企業CD,
     *                               'shiiresakiCode'=>業者CD,
     *                               'makerCode'     =>メーカーコード,
     *                               'privateCode'   =>メーカープライベートコード,
     *                               'commonCode'    =>共通商品コード,
     *                               ]
     * @return string FDB画像情報
     * @throws AspitDatabaseException DBエラー発生時
     * @throws AspitNoRecordException レコード無し時
     */
    public function selectFdbImage(string $serverName, array $connectionInfo, array $fdbInfo): string
    {
        //SQLSrvドライバーでのDB接続
        $conn = sqlsrv_connect($serverName, $connectionInfo);
        if ($conn === false) {
            throw new AspitDatabaseException('DB接続エラー');
        }
        try {
            //SQL構築
            $sql = <<<SQL
SELECT
 [画像ファイル]
 FROM [M_FDB画像情報] WITH(NOLOCK)
 WHERE [業者CD] = ?
 AND [メーカーコード] = ?
 AND [メーカープライベートコード] = ?
 AND [共通商品コード] = ?
 AND [画像区分] = 'G01'
SQL;
            if ($fdbInfo['isKigyo']) {
                $sql = str_replace('[M_FDB画像情報]', '[M_FDB画像情報_企業]', $sql);
                $sql = str_replace('[業者CD] = ?', '[企業CD] = ?', $sql);
                $params = [
                    $fdbInfo['kigyoCode'],
                    $fdbInfo['makerCode'],
                    $fdbInfo['privateCode'],
                    $fdbInfo['commonCode'],
                ];
            } else {
                $params = [
                    $fdbInfo['shiiresakiCode'],
                    $fdbInfo['makerCode'],
                    $fdbInfo['privateCode'],
                    $fdbInfo['commonCode'],
                ];
            }
            $stmt = sqlsrv_query($conn, mb_convert_encoding($sql, "SJIS"), $params);
            if ($stmt === false) {
                throw new AspitDatabaseException('ステートメントエラー：' . $sql . '：' . $params);
            }
            try {
                if (sqlsrv_fetch($stmt)) {
                    //バイトストリームとして結果を取得後、文字列で返却
                    $stream = sqlsrv_get_field($stmt, 0, SQLSRV_PHPTYPE_STREAM(SQLSRV_ENC_BINARY));
                    $image = stream_get_contents($stream);
                    return $image;
                }
            } finally {
                //ステートメントの開放
                sqlsrv_free_stmt($stmt);
            }
        } finally {
            //SQLSrvドライバーでのDB接続を開放
            sqlsrv_close($conn);
        }
        throw new AspitNoRecordException();
    }
}