<?php
/**
 * Aspit
 */
declare(strict_types=1);

namespace App\Controller\Food\Master\Dao;

//インポート
use App\Common\Dao\Food\BaseAspitFoodDao;
use App\Common\Exception\AspitDatabaseException;
use App\Common\Exception\AspitDatabaseUnexpectedException;
use App\Common\Exception\AspitNoRecordException;
use App\Common\Item\AspitItem;
use App\Common\Utility\AspitPath;
use App\Controller\Food\Api\Dao\FdbInfoDao;
use App\Controller\Food\Master\ShokuzaiFileUploadController;


/**
 * 「食材ファイルアップロード」レイヤ共通部品のDAOクラス。
 *
 * @category DataAccessObject
 * @version  Rev 19.1.9   No.18_041 食材マスタ関連機能改修(s-715,s-756,s-798,s-797,s-802,s-847,s-859,s-873) 新規作成 by 吉村
 */
class ShokuzaiFileUploadDao extends BaseAspitFoodDao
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
     * ファイル情報取得処理。
     *
     * @param array $requestData リクエストデータ
     * @return array ファイル情報
     * @throws AspitDatabaseException DBエラー発生時
     */
    public function selectFileInfo(array $requestData): array
    {
        $fileInfo = [];
        $fileInfo += $this->selectFileInfoSub($requestData['file1_Id'], 1);
        $fileInfo += $this->selectFileInfoSub($requestData['file2_Id'], 2);
        $fileInfo += $this->selectFileInfoSub($requestData['file3_Id'], 3);
        return $fileInfo;
    }

    /**
     * ファイル情報取得処理（インデックス指定）
     *
     * @param string $fileId ファイルID
     * @param int    $index  インデックス（1～3）
     * @return array ファイル情報
     * @throws AspitDatabaseException DBエラー発生時
     */
    private function selectFileInfoSub(string $fileId, int $index): array
    {
        if ($fileId > 0) {
            //SQL構築
            $sql = 'SELECT [表示ファイル名] FROM [M_食材添付ﾌｧｲﾙ] WITH(NOLOCK) WHERE [添付ファイルID] = :fileId';
            //プリペアドステートメント
            $stmt = $this->prepare($sql);
            $stmt->bindIntValue('fileId', $fileId);
            //単一項目取得用
            try {
                $name = $stmt->selectFirstData();
                $fileName = $fileId . substr($name, strrpos($name, '.'));
                $baseUrl = AspitPath::getBaseUrlOfFileServerPdf() . 'ShokuzaiFileUpload/';
                $basePath = AspitPath::getPathOfFileServerPdf() . DS . 'ShokuzaiFileUpload' . DS;
                $url = $baseUrl . $fileName;
                $filePath = $basePath . $fileName;
                $isImage = (exif_imagetype($filePath) === false) ? 0 : 1;
                return [
                    "fileId{$index}Name"  => $name,
                    "fileId{$index}Url"   => $url,
                    "fileId{$index}Image" => $isImage,
                ];
            } catch (AspitNoRecordException $e) {
                //レコード無し時はデフォルト値
            }
        }
        //デフォルト値返却
        return [
            "fileId{$index}Name"  => '',
            "fileId{$index}Url"   => '',
            "fileId{$index}Image" => 0,
        ];
    }

    /**
     * FDBファイル情報取得処理。
     *
     * @param array $requestData リクエストデータ
     *                           [
     *                           'kigyoCode'             =>企業CD,
     *                           'shiiresakiCode'        =>業者CD,
     *                           'shiiresakiShokuzaiCode'=>仕入先食材CD,
     *                           ]
     * @return array FDBファイル情報
     * @throws AspitDatabaseException DBエラー発生時
     */
    public function selectFdbFileInfo(array $requestData): array
    {
        //FDBファイル情報（※'fileId0Name'は空文字固定）
        $fdbFileInfo = [
            'fileId0Name'  => '',
            'fileId0Url'   => '',
            'fileId0Image' => 0,
        ];
        $dao = new FdbInfoDao($this->info);
        $fdbInfo = $dao->selectFdbInfo($requestData);
        if ($fdbInfo) {
            $contentType = $dao->selectContentType($fdbInfo);
            if (in_array($contentType, ShokuzaiFileUploadController::IMAGE_TYPE_LIST)) {
                //画像データありの場合、'fileId0Url'と'fileId0Image'を上書き
                $fileId0Url = AspitPath::getBaseUrlOfPhp() . '/food/api/fdb-image/show';
                $fileId0Url .= '?kigyoCode=' . $requestData['kigyoCode'];
                $fileId0Url .= '&shiiresakiCode=' . $requestData['shiiresakiCode'];
                $fileId0Url .= '&shiiresakiShokuzaiCode=' . $requestData['shiiresakiShokuzaiCode'];
                $fdbFileInfo['fileId0Url'] = $fileId0Url;
                $fdbFileInfo['fileId0Image'] = 1;
            }
        }
        return $fdbFileInfo;
    }

    /**
     * [M_食材添付ﾌｧｲﾙ] への登録処理。
     *
     * @param string $fileName オリジナルファイル名
     * @return string [M_食材添付ﾌｧｲﾙ].[添付ファイルID]
     * @throws AspitDatabaseException DBエラー発生時
     */
    public function insertFile(string $fileName): string
    {
        //SQL構築
        $sql = 'INSERT INTO [M_食材添付ﾌｧｲﾙ] ([表示ファイル名]) VALUES (:fileName)';
        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindStrValue('fileName', $fileName);
        //INSERT実行
        $rowCount = $stmt->executeSql();
        if ($rowCount > 0) {
            //添付ファイルIDの取得
            $fileId = $this->conn->lastInsertId();
            if (is_numeric($fileId)) {
                return $fileId;
            } else {
                throw new AspitDatabaseUnexpectedException();
            }
        } else {
            throw new AspitDatabaseUnexpectedException();
        }
    }
}
