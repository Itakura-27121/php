<?php
/**
 * Aspit
 */
declare(strict_types=1);

namespace App\Controller\Food\Master;

//インポート
use App\Common\Enum\Food\FcMode;
use App\Common\Enum\Food\TenpoKubun;
use App\Common\Exception\AspitException;
use App\Common\Utility\AspitPath;
use App\Common\Utility\DateTimeUtility;
use App\Controller\Food\BaseAspitFoodController;
use App\Controller\Food\BaseAspitMasterController;
use App\Controller\Food\Master\Dao\ShokuzaiFileUploadDao;
use Cake\Network\Exception\BadRequestException;


/**
 * 「食材ファイルアップロード」レイヤ共通部品のコントローラー。
 *
 * URL:/ASPIT_BASE/food/master/shokuzai-file-upload/ と対応。
 *
 * @category Controller
 * @version  Rev 19.1.9   No.18_041 食材マスタ関連機能改修(s-715,s-756,s-798,s-797,s-802,s-847,s-859,s-873) 新規作成 by 吉村
 */
class ShokuzaiFileUploadController extends BaseAspitMasterController
{
    /** 画面Revision。 */
    const REVISION = '19.1.9';
    /** 許可拡張子のリスト。 */
    const EXTENSION_LIST = [".jpg", ".jpeg", ".png", ".gif", ".zip", ".pdf", ".xls", ".xlsx", ".xlsm", ".doc", ".docx", ".docm"];
    /** 画像扱い拡張子のリスト。 */
    const IMAGE_TYPE_LIST = ["jpg", "jpeg", "png", "gif"];
    /** アップロードファイル上限サイズ(MByte)。 */
    const LIMIT_SIZE_MB = 3;
    /** @var string 閉店基点日。 */
    private $baseDate = NULL;

    /**
     * 共通で呼び出される初期処理。
     */
    public function initialize()
    {
        //Aspit業務基盤コントローラーの初期処理を呼ぶ
        parent::initialize();
        //画面Revisionの設定
        $this->revision = self::REVISION;
        $this->AspitAuth->disableSmartphone();
        $this->AspitAuth->disableAuthorizeValidator();
    }


    /**
     * URL:/ASPIT_BASE/food/api/shokuzai-file-upload/index はＮＧ。
     */
    public function index()
    {
        throw new BadRequestException();
    }

    /**
     * 初期表示処理。
     *
     * URL:/ASPIT_BASE/food/master/shokuzai-file-upload/load-layer で呼ばれる。
     *
     * @throws AspitException DBエラー発生時
     */
    public function loadLayer()
    {
        $this->logger->operation('レイヤHTML読み込み処理');
        $this->logger->debug('FileUploadController->loadLayer：レイヤHTML読み込み処理' . var_export($this->request->getData(), TRUE));

        //・変数初期化処理
        $requestData = $this->request->getData();
        $accept = implode(',', self::EXTENSION_LIST);
        $limitSizeMB = self::LIMIT_SIZE_MB;
        if (!$this->isPc()) {
            $requestData['isReadOnly'] = 1;
        }

        //・添付ファイル情報の取得
        $dao = new ShokuzaiFileUploadDao($this);
        $fileInfo = $dao->selectFileInfo($requestData);
        if ($fileInfo['fileId1Name']) {
            $requestData['file1_Name'] = $fileInfo['fileId1Name'];
        }
        if ($fileInfo['fileId2Name']) {
            $requestData['file2_Name'] = $fileInfo['fileId2Name'];
        }
        if ($fileInfo['fileId3Name']) {
            $requestData['file3_Name'] = $fileInfo['fileId3Name'];
        }

        //・FDBファイル情報の取得
        $fileInfo += $dao->selectFdbFileInfo($requestData);

        //・View変数の初期化
        $this->set(compact('requestData', 'accept', 'limitSizeMB', 'fileInfo'));
    }

    /**
     * アップロード処理。
     *
     * リクエストパラメータで以下を受け取る
     * ・isReadOnly：引数（ReadOnly設定）
     * ・kigyoCode：引数（FDB用企業CD）
     * ・shiiresakiCode：引数（FDB用仕入先CD）
     * ・shiiresakiShokuzaiCode：引数（FDB用仕入先食材CD）
     * ・layerLevel：引数（レイヤ階層値）
     * ・file1_Id  ：ファイル１の引継選択中の添付ファイルID（※変更なし時に値あり。選択時・選択解除時はどちらも""）
     * ・file2_Id  ：ファイル２の引継選択中の添付ファイルID（※変更なし時に値あり。選択時・選択解除時はどちらも""）
     * ・file3_Id  ：ファイル３の引継選択中の添付ファイルID（※変更なし時に値あり。選択時・選択解除時はどちらも""）
     * ・file1_Name：ファイル１の引継選択中の添付ファイル名（※変更なし時に値あり。選択時・選択解除時はどちらも""）
     * ・file2_Name：ファイル２の引継選択中の添付ファイル名（※変更なし時に値あり。選択時・選択解除時はどちらも""）
     * ・file3_Name：ファイル３の引継選択中の添付ファイル名（※変更なし時に値あり。選択時・選択解除時はどちらも""）
     * ・file1_IdSelector：引数（ファイル1のIDのセレクタ）
     * ・file2_IdSelector：引数（ファイル2のIDのセレクタ）
     * ・file3_IdSelector：引数（ファイル3のIDのセレクタ）
     * ・file1_NameSelector：引数（ファイル1のファイル名ラベルのセレクタ）
     * ・file2_NameSelector：引数（ファイル2のファイル名ラベルのセレクタ）
     * ・file3_NameSelector：引数（ファイル3のファイル名ラベルのセレクタ）
     * ・file1：ファイル１選択時ファイル情報配列（※選択なし時はキーなし。tmp_name、error、name、type、sizeを持つ）
     * ・file2：ファイル２選択時ファイル情報配列（※選択なし時はキーなし。tmp_name、error、name、type、sizeを持つ）
     * ・file3：ファイル３選択時ファイル情報配列（※選択なし時はキーなし。tmp_name、error、name、type、sizeを持つ）
     *
     * URL:/ASPIT_BASE/food/master/shokuzai-file-upload/upload-files で呼ばれる。
     */
    public function uploadFiles()
    {
        $this->logger->operation('アップロード処理');
        $this->logger->debug('FileUploadController->uploadFiles：アップロード処理' . var_export($this->request->getData(), TRUE));

        try {
            $resultData = $this->transaction(function () {
                //・変数初期化処理
                $requestData = $this->request->getData();
                $resultData = [
                    'resultCode'         => CODE_SUCCESSFUL,
                    'file1_Id'           => $requestData['file1_Id'],
                    'file2_Id'           => $requestData['file2_Id'],
                    'file3_Id'           => $requestData['file3_Id'],
                    'file1_Name'         => $requestData['file1_Name'],
                    'file2_Name'         => $requestData['file2_Name'],
                    'file3_Name'         => $requestData['file3_Name'],
                    'file1_IdSelector'   => $requestData['file1_IdSelector'],
                    'file2_IdSelector'   => $requestData['file2_IdSelector'],
                    'file3_IdSelector'   => $requestData['file3_IdSelector'],
                    'file1_NameSelector' => $requestData['file1_NameSelector'],
                    'file2_NameSelector' => $requestData['file2_NameSelector'],
                    'file3_NameSelector' => $requestData['file3_NameSelector'],
                ];
                //・アップロードされたファイルに対する処理
                $dao = new ShokuzaiFileUploadDao($this);
                $basePath = AspitPath::getPathOfFileServerPdf() . DS . 'ShokuzaiFileUpload';
                if (file_exists($basePath) === false) {
                    mkdir($basePath);
                }
                foreach (['1', '2', '3'] as $idx) {
                    $name = 'file' . $idx;
                    if (array_key_exists($name, $requestData)) {
                        $fileInfo = $requestData[$name];
                        $this->logger->debug('FileUploadController->upload：仮ファイルパス＝' . $fileInfo['tmp_name']);
                        $this->logger->debug('FileUploadController->upload：元ファイル名＝' . $fileInfo['name']);

                        //・M_食材添付ﾌｧｲﾙにINSERTしてファイルID採番
                        $fileId = $dao->insertFile($fileInfo['name']);

                        //・一時フォルダのファイルをファイルサーバへ移動
                        $fileName = $fileId . substr($fileInfo['name'], strrpos($fileInfo['name'], '.'));
                        $filePath = $basePath . DS . $fileName;
                        move_uploaded_file($fileInfo['tmp_name'], $filePath);

                        $resultData["file{$idx}_Id"] = $fileId;
                        $resultData["file{$idx}_Name"] = $fileInfo['name'];
                    }
                }
                return $resultData;
            });
        } catch (AspitException $e) {
            $resultData = [
                'resultCode' => $e->getCode(),
            ];
            $this->logger->error('FileUploadController->uploadFiles：ファイルアップロード失敗：' . strval($e));
        }

        //返却形式をJSON指定
        $this->response->type('json');
        //結果返却
        $this->set($resultData);
    }

    //region 画面の仕様に合わせて実装が必要な３メソッド

    /**
     * FCModeの返却。
     *
     * @return string FCMode。
     * @see BaseAspitFoodController
     */
    public function getFCMode(): string
    {
        return FcMode::NORMAL;
    }

    /**
     * 抽出店舗区分の返却。
     *
     * @return string 抽出店舗区分。
     * @see BaseAspitFoodController
     */
    public function getTenpoKubun(): string
    {
        return TenpoKubun::ALL;
    }

    /**
     * 閉店基点日の返却。
     *
     * @return string 閉店基点日。
     * @see BaseAspitFoodController
     */
    public function getBaseDate(): string
    {
        if ($this->baseDate === NULL) {
            $this->baseDate = date_create_immutable('today')->format(DateTimeUtility::DATE);
        }
        return $this->baseDate;
    }
    //endregion
}
