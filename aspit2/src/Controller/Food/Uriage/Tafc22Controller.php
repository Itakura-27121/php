<?php
/**
 * Aspit
 */
declare(strict_types=1);

namespace App\Controller\Food\Uriage;

//インポート
use App\Common\Dao\Food\MKigyoDao;
use App\Common\Enum\Food\TenpoKubun;
use App\Common\Enum\UserType;
use App\Common\Exception\AspitException;
use App\Common\Exception\UnauthorizedAccessException;
use App\Common\Utility\AspitPath;
use App\Controller\Food\BaseAspitFoodController;
use App\Controller\Food\BaseAspitUriageController;
use App\Controller\Food\Uriage\Dao\Tafc22Dao;


/**
 * 「売上データアップロード変換表設定」画面の業務画面コントローラー。
 *
 * URL:/ASPIT_BASE/food/uriage/tafc22/ と対応。
 *
 * @category Controller
 * @version  Rev 18.3.15  No.17_016 売上データアップロード(s-582) 新規作成 by 矢俣
 */
class Tafc22Controller extends BaseAspitUriageController
{
    /** 画面Revision。 */
    const REVISION = '18.3.15';

    /** @var string FCMode。 */
    private $fcMode = NULL;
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
        $this->AspitAuth->disableTablet();
        $this->AspitAuth->disableSmartphone();
        if (self::getHidPopupByRequest() === "1") {
            $this->setIsPopup();
        }
    }

    /**
     * リクエストからのhidPopup取得処理。
     *
     * @return string hidPopup ("0":ポップアップ無し "1":ポップアップ)
     */
    private function getHidPopupByRequest(): string
    {
        // URLパラメータ --> hidden値パラメータ --> デフォルト値 の順で取得を試みる
        $hidPopup = $this->isPopupRequest() ? "1" : "0";
        if (!$hidPopup) {
            $hidPopup = $this->request->getData('hidPopup');
        }
        if (!$hidPopup) {
            $hidPopup = "0";
        }
        return $hidPopup;
    }

    /**
     * 保持しているプログラムIDの返却。
     * ※画面としては「売上データアップロード」内の1画面となるためtafc20を返す形へオーバーライド
     *
     * @return string 「売上データアップロード」のプログラムID
     * @see AspitItem
     */
    public function getProgramId(): string
    {
        return 'tafc20';
    }


    /**
     * 初期表示処理。
     *
     * URL:/ASPIT_BASE/food/uriage/tafc22/index で呼ばれる。
     *
     * @throws AspitException DBエラー発生時
     */
    public function index()
    {
        // 本部以外のユーザの場合、メッセージ部に表示して終了
        if ($this->getAspitSession()->workUserType() !== UserType::HONBU) {
            throw new UnauthorizedAccessException(AspitPath::getMenuUrl(self::getAspitSession()->workUserType()));
        }

        $this->logger->operation('変換表初期表示');
        $this->logger->debug('売上データアップロード変換表設定画面初期表示');
        $this->logger->debug('Tafc22Controller->index：変換表設定画面');
        if ($this->isEdge()) {
            $this->logger->debug('Edgeでのアクセスの模様');
        }
        //・業務基盤コントローラーの初期表示用処理を呼ぶ
        //（業務基盤変数初期化・AspitFoodViewとaspit_foodレイアウトの指定）
        parent::initializeForIndexPage(1011, 0);

        $hidPopup = self::getHidPopupByRequest();

        //・「戻る」用変数初期化処理(null合体演算子を使い、渡ってきていなければ(nullであれば)空白をセットする
        $urlCommandBack = $this->request->getData('hidCommandBackURL') ?? "";

        $dao = new Tafc22Dao($this);
        try {
            $uriageDataULHenkanKubunHyo = $dao->selectUriageDataULHenkanKubunHyo($this->getWorkComCode());
            foreach ($uriageDataULHenkanKubunHyo as &$uriageDataULHenkanKubun) {
                //「店舗CD-自社店舗CD変換」の行処理　
                if ($uriageDataULHenkanKubun['変換区分'] === '99999') {
                    $uriageDataULHenkanKubun['明細設定用文字列'] = '明細確認' . "(" . $uriageDataULHenkanKubun['変換設定件数'] . "件)";
                } else {
                    $uriageDataULHenkanKubun['明細設定用文字列'] = '明細設定' . "(" . $uriageDataULHenkanKubun['変換設定件数'] . "件)";
                }
            }
        } catch (AspitException $e) {
            //エラー画面に遷移
            $this->viewBuilder()->setTemplate('error');
            $resultMessage = $this->getMessage(CODE_DB_ERROR);
            $this->set(compact('resultMessage', 'urlCommandBack', 'hidPopup'));
            $this->logger->error('Tafc22Controller->index：DB失敗：' . strval($e));
        }

//・画面JavaScriptの変数初期化用配列への追加
        $this->addJsUrlParameter('URL_UPDATE', 'tafc22', 'update');
        $this->addJsUrlParameter('URL_DELETE', 'tafc22', 'delete');
        $this->addJsUrlParameter('URL_LOAD_VIEW02', 'tafc22', 'loadView02');
        $this->addJsUrlParameter('URL_INSERT', 'tafc22', 'insert');
        $this->addJsUrlParameter('URL_LOAD_UPLOAD_HISTORY', 'tafc20', 'loadView02');


//・画面固有View変数の初期化
        $this->set(compact('uriageDataULHenkanKubunHyo', 'urlCommandBack', 'hidPopup'));
    }

    /**
     * 明細更新処理。
     *
     * URL:/ASPIT_BASE/food/uriage/tafc22/update で呼ばれる。
     *
     */
    public function update()
    {
        $this->logger->operation('変換表更新');
        $this->logger->debug('Tafc22Controller->update：更新処理実行：' . var_export($this->request->getData(), TRUE));

        //・変数初期化処理
        $dao = new Tafc22Dao($this);
        $data = $this->request->getData();
        $data['userId'] = $this->getLogonUserId();
        $data['updateDateTime'] = date_create('now')->format('Y/m/d H:i:s');
        $data['kigyoCode'] = $this->getWorkComCode();
        //[M_売上ﾃﾞｰﾀUL変換区分表]データ更新
        try {
            $this->transaction(function () use ($dao, $data) {
                //☆行追加された個数(行数)分ループ
                for ($i = 0; $i < (int)$data['addRowCount']; $i++) {
                    $data['addHenkanKubun'] = $data['addHenkanKubun_' . $i];
                    $data['addHenkanKubunName'] = $data['addHenkanKubunName_' . $i];
                    //行追加の空白行は無視する
                    if ($data['addHenkanKubun'] !== "" || $data['addHenkanKubunName'] !== "") {
                        //行追加分の存在チェック→登録処理をする
                        $dao->selectExistAndInsertHenkanKubun($data);
                    }
                }

                //☆元々登録されていたデータの個数(行数)分ループ
                for ($i = 0; $i < (int)$data['selectCount']; $i++) {
                    $data['selectHenkanKubun'] = $data['henkanKubun_' . $i];
                    $data['selectHenkanKubunName'] = $data['henkanKubunName_' . $i];
                    //店舗CD-自社店舗CD変換の行は無視する
                    if ($data['selectHenkanKubun'] !== '99999') {
                        $dao->deleteInsertUriageULHenkanKubunHyo($data);
                    }
                }
            }, $dao->getConnectionNo());
            //更新成功
            $resultCode = CODE_SUCCESSFUL;
            $resultMessage = $this->getMessage(CODE_UPDATE_SUCCESSFUL);;
        } catch (AspitException $e) {
            $resultCode = $e->getCode();
            $resultMessage = $e->getMessage();
            $this->logger->error('Tafc22Controller->update：dao->失敗：' . strval($e));
        }


        //返却形式をJSON指定
        $this->response->type('json');
        //結果返却
        $this->set(compact('resultCode', 'resultMessage'));
    }

    /**
     * 削除実行処理。
     *
     * URL:/ASPIT_BASE/food/uriage/tafc22/delete で呼ばれる。
     */
    public function delete()
    {
        $this->logger->operation('変換表削除');
        $this->logger->debug('Tafc22Controller->delete：削除処理実行：' . var_export($this->request->getData(), TRUE));

        //・変数初期化処理
        $dao = new Tafc22Dao($this);
        $data = $this->request->getData();
        $data['kigyoCode'] = $this->getWorkComCode();
        try {
            $this->transaction(function () use ($dao, $data) {
                $dao->deleteUriageULHenkanKubun($data);
            }, $dao->getConnectionNo());
            //削除成功
            $resultCode = CODE_SUCCESSFUL;
            $resultMessage = $this->getMessage(CODE_DELETE_SUCCESSFUL);
        } catch (AspitException $e) {
            $resultCode = $e->getCode();
            $resultMessage = $e->getMessage();
            $this->logger->error('Tafc22Controller->delete：dao->deleteUriageULHenkanKubun失敗：' . strval($e));
        }


        //返却形式をJSON指定
        $this->response->type('json');
        //結果返却
        $this->set(compact('resultCode', 'resultMessage'));
    }

    /**
     * 売上データアップロード変換表設定(明細レイヤ)
     *
     * URL:/ASPIT_BASE/food/uriage/tafc22/loadView02 で呼ばれる。
     */
    public function loadView02()
    {
        $this->logger->operation('変換表設定(明細)レイヤ表示');
        $this->logger->debug('Tafc22Controller->loadView02：売上データアップロード変換表設定画面（明細）レイヤ表示処理');

        //・変数初期化処理
        $dao = new Tafc22Dao($this);
        $data = $this->request->getData();
        $data['kigyoCode'] = $this->getWorkComCode();
        $resultMessage = "";

        try {
            if ($data['linkTargetHenkanKubun'] === '99999') {
                //自社管理店舗CD変換パターン
                $meisaiLayerHenkanHyoData = $dao->selectKanriTenpoHenkanHyo($data['kigyoCode']);
            } else {
                //自社管理店舗CD変換パターン以外
                $meisaiLayerHenkanHyoData = $dao->selectUriageDataULHenkanHyo($data);
            }
        } catch (AspitException $e) {
            $resultMessage = $this->getMessage($e->isSystemRetryPossible() ? CODE_SQL_TIMEOUT : CODE_DB_ERROR);
            $this->logger->error('Tafc22Controller->loadView02：DB失敗：' . strval($e));
        }
        $meisaiLayerHenkanKubunName = $data['linkTargetHenkanKubunName'];
        $meisaiLayerHenkanKubun = $data['linkTargetHenkanKubun'];
        $meisaiLayerHenkanKubunKey = $data['linkTargetRecordKey'];

        //View変数の初期化
        $this->set(compact('meisaiLayerHenkanHyoData', 'meisaiLayerHenkanKubunName', 'meisaiLayerHenkanKubun', 'meisaiLayerHenkanKubunKey', 'resultMessage'));
    }

    /**
     * 登録実行処理。(明細レイヤ)
     *
     * URL:/ASPIT_BASE/food/uriage/tafc22/insert で呼ばれる。
     */
    public function insert()
    {
        $this->logger->operation('変換表明細保存');
        $this->logger->debug('Tafc22Controller->insert：登録処理実行：' . var_export($this->request->getData(), TRUE));

        //・変数初期化処理
        $dao = new Tafc22Dao($this);
        $data = $this->request->getData();
        $data['kigyoCode'] = $this->getWorkComCode();
        $data['userId'] = $this->getLogonUserId();
        $data['updateDateTime'] = date_create('now')->format('Y/m/d H:i:s');
        try {
            $resultList = $this->transaction(function () use ($dao, $data) {
                //元々登録されていた行のデータを一旦すべて削除
                $dao->deleteUriageDataULHenkanHyo($data);
                for ($i = 0; $i < (int)$data['LayerSelectCount']; $i++) {
                    $data['targetHenkanMotoCode'] = $data['henkanMotoCode_' . $i];
                    $data['targetHenkanSakiCode'] = $data['henkanSakiCode_' . $i];
                    if ($data['deleteCheckbox_' . $i] !== "1") {
                        //削除チェックボックスにチェックがついていないもののみを登録
                        $dao->InsertUriageDataULHenkanHyo($data);
                    }
                }
                //行追加されたものを登録
                for ($i = 0; $i < (int)$data['layerAddRowCount']; $i++) {
                    $data['targetHenkanMotoCode'] = $data['addHenkanMotoCode_' . $i];
                    $data['targetHenkanSakiCode'] = $data['addHenkanSakiCode_' . $i];
                    //空白行は無視する
                    if ($data['targetHenkanMotoCode'] !== "" || $data['targetHenkanSakiCode'] !== "") {
                        $dao->InsertUriageDataULHenkanHyo($data);
                    }
                }
                //明細設定件数更新用に「変換区分」と「行のインデックス(Key)」を返す
                return ['layerHenkanKubun' => $data['layerHenkanKubun'], 'layerHenkanKubunKey' => $data['layerHenkanKubunKey']];
            }, $dao->getConnectionNo());
            //登録成功
            $resultCode = CODE_SUCCESSFUL;
            $resultMessage = $this->getMessage(CODE_SAVE_SUCCESSFUL);
            $kigyoCode = $this->getWorkComCode();
            $resultHenkanKubun = $resultList['layerHenkanKubun'];
            $resultHenkanKubunKey = $resultList['layerHenkanKubunKey'];
            //メイン画面：明細設定(＊)件の件数取得
            $resultCount = $dao->selectCountUriageULDataHenkanHyo($kigyoCode, $resultHenkanKubun);
        } catch (AspitException $e) {
            $resultCode = $e->getCode();
            $resultMessage = $e->getMessage();
            $this->logger->error('Tafc22Controller->insert：dao->insertTranData失敗：' . strval($e));
        }


        //返却形式をJSON指定
        $this->response->type('json');
        //結果返却
        $this->set(compact('resultCode', 'resultMessage', 'resultHenkanKubunKey', 'resultCount'));
    }

//↓以下の３つは各画面で個別に実装する事。

    /**
     * FCModeの返却。
     *
     * @return string FCMode。
     * @see BaseAspitFoodController
     */
    public function getFCMode(): string
    {
        if ($this->fcMode === NULL) {
            $this->fcMode = $this->getFCModeByRequest();
        }
        return $this->fcMode;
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
     * @throws AspitException DBエラー発生時
     * @see BaseAspitFoodController
     */
    public function getBaseDate(): string
    {
        if ($this->baseDate === NULL) {
            //・決算日・月度フラグから起点日取得
            $dao = new MKigyoDao($this);
            $this->baseDate = $dao->selectBaseDateByKessanDay($this->getFCMode(), $this->getTenpoKubun());
        }
        return $this->baseDate;
    }
}
