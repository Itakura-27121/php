<?php
/**
 * Aspit
 */
declare(strict_types=1);

namespace App\Controller\Food\Api;

//インポート
use App\Common\Dao\Food\LPreviewLogDao;
use App\Common\Enum\Device;
use App\Common\Exception\AspitException;
use App\Common\Utility\AspitPath;
use App\Controller\BaseAspitController;
use Exception;


/**
 * 帳票表示処理用のコントローラー。
 *
 * URL:/ASPIT_BASE/food/api/pdf/ と対応。
 *
 * @category Controller
 * @version  Rev 17.7.20  No.17_034 PHP共通処理 新規作成 by 吉村
 * @version  Rev 19.5.16  No.18_015 軽減税率対応(s-57) [L_プレビューログF]情報を元に帳票表示する処理を追加 by 吉村
 * @version  Rev 19.8.21  No.18_015 軽減税率対応(s-57) [L_プレビューログF]情報を元に帳票表示の際、ファイルサーバー以外のファイルパスの考慮を追加 by 松尾
 */
class PdfController extends BaseAspitController
{
    /**
     * 初期処理。
     */
    public function initialize()
    {
        //・BaseAspitControllerの処理を呼ぶ
        parent::initialize();
        //・画面利用可否チェック無効
        $this->AspitAuth->disableAuthorizeValidator();
        //・この画面はポップアップ画面
        $this->setIsPopup();
    }

    /**
     * 帳票表示処理。
     *
     * URL:/ASPIT_BASE/food/api/pdf/show で呼ばれる。
     */
    public function show()
    {
        $this->logger->debug('PdfController->show：帳票表示処理' . var_export($this->request->getData(), TRUE));
        $this->request->allowMethod(['get']);

        //・変数初期化処理
        $requestData = $this->request->getQuery();

        if (array_key_exists('file', $requestData)) {
            if ($requestData['fileServer']) {
                $url = AspitPath::getBaseUrlOfFileServerPdf() . $requestData['file'];
            } else {
                $url = AspitPath::getBaseUrlOfPdf() . $requestData['file'];
            }
        } else {
            $dao = new LPreviewLogDao($this);
            try {
                //・処理IDをもとにファイル名・保存先ファイルパスを取得
                /** @noinspection PhpUnusedLocalVariableInspection */
                list($dummy, $filePath) = $dao->selectPreviewFilePaths($requestData['shoriId'], $requestData['fcmode'], $requestData['programId']);

                if ($requestData['fileServer']) {
                    $url = AspitPath::getBaseUrlOfFileServerPdf() . basename($filePath);
                } else {
                    $url = AspitPath::getBaseUrlOfPdf() . basename($filePath);
                }
            } catch (AspitException $e) {
                $this->logger->error('PdfController->show：帳票表示処理：', $e);
                $this->viewBuilder()->setTemplate('error');
                $this->set('resultMessage', '帳票表示処理に失敗しました。アスピット管理者にご連絡ください。');
                return null;
            } catch (Exception $e) {
                $this->logger->error('PdfController->show：帳票表示処理：' . strval($e));
                $this->viewBuilder()->setTemplate('error');
                $this->set('resultMessage', '帳票表示処理に失敗しました。アスピット管理者にご連絡ください。');
                return null;
            }
        }
        $this->logger->debug('PdfController->show()：$url=' . $url);

        //PCの場合、URLとタイトルだけ渡せばよい
        //iOSの場合、URLに直リダイレクト "http://hostName/temprdf/SVF2017120717443083061771487.pdf"
        //Androidの場合、GoogleDocを利用。http://docs.google.com/gview?url=http://hostName/temprdf/SVF2017120717443083061771487.pdf のような感じ。
        if ($this->eqDeviceType(Device::IOS)) {
            $this->redirect($url);
        } else if ($this->eqDeviceType(Device::ANDROID)) {
            $this->redirect('http://docs.google.com/gview?url=' . $url);
        } else {
            $title = $this->request->getQuery('title');
            //View変数の初期化
            $this->set(compact('url', 'title'));
        }
    }

    /**
     * 帳票ファイルダウンロード処理。
     *
     * URL:/ASPIT_BASE/food/api/pdf/downloadFile で呼ばれる。
     */
    public function downloadFile()
    {
        $this->logger->debug('PdfController->downloadFile：指定ファイルのダウンロード' . var_export($this->request->getData(), TRUE));
        //・変数初期化処理
        $requestData = $this->request->getData();
        $dao = new LPreviewLogDao($this);

        try {
            //・処理IDをもとにファイル名・保存先ファイルパスを取得
            list($fileName, $filePath) = $dao->selectPreviewFilePaths($requestData['shoriId'], $requestData['fcmode'], $requestData['programId']);

            //・ダウンロード処理（※ファイル名はRFC 3986 に基づき URL エンコード）
            $response = $this->response->withFile($filePath, ['download' => true, 'name' => rawurlencode($fileName)]);
            // レスポンスオブジェクトを返すとコントローラーがビューの描画を中止します
            return $response;
        } catch (AspitException $e) {
            $this->logger->error('PdfController->downloadFile：ダウンロード失敗：', $e);
            $this->viewBuilder()->setTemplate('error');
            $this->set('resultMessage', 'ダウンロードに失敗しました。アスピット管理者にご連絡ください。');
            return null;
        } catch (Exception $e) {
            $this->logger->error('PdfController->downloadFile：ダウンロード失敗：' . strval($e));
            $this->viewBuilder()->setTemplate('error');
            $this->set('resultMessage', 'ダウンロードに失敗しました。アスピット管理者にご連絡ください。');
            return null;
        }
    }
}
