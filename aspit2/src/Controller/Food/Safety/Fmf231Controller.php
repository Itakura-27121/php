<?php
/**
 * Aspit
 */
declare(strict_types=1);

namespace App\Controller\Food\Safety;

//インポート
use App\Common\Enum\Food\TenpoKubun;
use App\Common\Enum\UserType;
use App\Common\Exception\AspitException;
use App\Common\Utility\DateTimeUtility;
use App\Controller\Food\BaseAspitFoodController;
use App\Controller\Food\BaseAspitSafetyController;
use App\Controller\Food\Safety\Dao\Fmf231Dao;
use Cake\Event\Event;
use Cake\Http\Response;


/**
 * 「取引先連絡先登録/更新」画面の業務画面コントローラー。
 *
 * URL:/ASPIT_BASE/food/safety/fmf231/ と対応。
 *
 * @category Controller
 * @version  Rev 23.8.13  V2A9-98 食の安心情報サービス　リニューアル（s-1162） 新規作成 by 中間
 */
class Fmf231Controller extends BaseAspitSafetyController
{
    //region 定数
    /** 画面Revision。 */
    const REVISION = '23.8.13';
    /** 表示件数初期値。 */
    const PAGE_LIMIT_DEFAULT = 10;
    //endregion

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
        $this->AspitAuth->disableSmartphone();
        $this->setIsPopup();
    }


    /**
     * ポップアップ画面初期表示。
     *
     * URL:/ASPIT_BASE/food/safety/fmf231/index で呼ばれる。
     */
    public function index()
    {
        $this->logger->operation('ポップアップ画面初期表示');
        $this->logger->debug('Fmf231Controller->index：ポップアップ画面初期表示');

        try {
            //・業務基盤コントローラーの初期表示用処理を呼ぶ
            //（業務基盤変数初期化・AspitFoodViewとaspit_foodレイアウトの指定）
            if ($this->request->getData('insertFlag') === "1") {
                parent::initializeForIndexPage(22008, 1);
            } else {
                parent::initializeForIndexPage(22008, 2);
            }

            //・変数初期化処理
            $dao = new Fmf231Dao($this);
            $formData = $this->request->getData();

            if (!$formData) {
                $resultMessage = "取引先連絡先の更新に必要なデータが取得できませんでした。";
                $this->viewBuilder()->setTemplate('error');
                $this->set('resultMessage', $resultMessage);
                return;
            }

            //・設定リストの取得
            $settingList['insertFlag'] = $formData['insertFlag'];
            $settingList['isKigyo'] = ($this->getAspitSession()->workUserType() === UserType::HONBU);

            //・取引先連絡先の取得
            $contactData = [];
            if ($formData['insertFlag'] === '') {
                $contactData = $dao->selectContactMaster($formData['torihikisakiCodePopup'], $formData['contactCode']);
            }

            //・画面JavaScriptの変数初期化用配列への追加
            $this->addJsUrlParameter('URL_DELETE_RECORDS', 'fmf231', 'deleteRecords');
            $this->addJsUrlParameter('URL_UPDATE_RECORDS', 'fmf231', 'updateRecords');
            $this->addJsUrlParameter('URL_INSERT_RECORD', 'fmf231', 'insertRecord');
            $this->addJsUrlParameter('URL_GET_TORIHIKISAKI', 'fmf231', 'getTorihikisaki');

            //・画面固有View変数の初期化
            $this->set(compact('settingList', 'contactData'));

        } catch (AspitException $e) {
            $this->logger->error('Fmf231Controller->index：ポップアップ画面初期表示エラー', $e);
            $this->viewBuilder()->setTemplate('error');
            $this->set('resultMessage', $this->getMessage($e->getCode()));
        }
    }

    /**
     * 取引先情報取得処理
     *
     * URL:/ASPIT_BASE/food/safety/fmf231/getTorihikisaki で呼ばれる。
     */
    public function getTorihikisaki()
    {
        $torihikisakiData = [];
        try {
            $dao = new Fmf231Dao($this);
            if ($this->getAspitSession()->workUserType() === UserType::HONBU) {
                $torihikisakiData = $dao->getShiiresakiInfo($this->request->getData('torihikisakiCode'));
            } else {
                $torihikisakiData = $dao->getMakerInfo($this->request->getData('torihikisakiCode'));
            }

        } catch (AspitException $e) {
            $this->logger->error('Fmf231Controller->getTorihikisaki：取引先情報取得処理', $e);
        }
        $this->set(compact('torihikisakiData'));
    }

    /**
     * 削除処理。
     *
     * URL:/ASPIT_BASE/food/safety/fmf231/deleteRecords で呼ばれる。
     */
    public function deleteRecords()
    {
        $this->logger->operation('削除処理');
        $this->logger->debug('Fmf231Controller->deleteRecords：削除処理' . var_export($this->request->getData(), TRUE));

        //・変数初期化処理
        $requestData = $this->request->getData();
        $dao = new Fmf231Dao($this);

        //・削除処理
        try {
            if (!$dao->checkDeleteRecord($requestData)) {
                $this->transaction(function () use ($dao, $requestData) {
                    return $dao->deleteRecord($requestData);
                }, $dao->getConnectionNo());
                //削除成功
                $resultCode = CODE_SUCCESSFUL;
                $resultMessage = $this->getMessage(CODE_DELETE_SUCCESSFUL);
            } else {
                $resultMessage = "商品情報登録依頼の送信待ちリストで利用されているため、削除できません。\nメールを送信するか、送信待ちリストから削除してください";
            }
        } catch (AspitException $e) {
            $resultCode = $e->getCode();
            $resultMessage = $e->getMessage();
            $this->logger->error('Fmf231Controller->deleteRecords：削除処理', $e);
        }

        //・JSON形式で結果返却
        $this->set(compact('resultCode', 'resultMessage'));
    }

    /**
     * 更新処理。
     *
     * URL:/ASPIT_BASE/food/safety/fmf231/updateRecords で呼ばれる。
     */
    public function updateRecords()
    {
        $this->logger->operation('更新処理');
        $this->logger->debug('Fmf231Controller->updateRecords：更新処理' . var_export($this->request->getData(), TRUE));

        //・変数初期化処理
        $requestData = $this->request->getData();
        $dao = new Fmf231Dao($this);

        //・更新処理
        try {
            //・トランザクションテーブルの更新
            $rowCount = $this->transaction(function () use ($dao, $requestData) {
                return $dao->updateRecord($requestData);
            }, $dao->getConnectionNo());

            if ($rowCount > 0) {
                $this->logger->debug('Fmf231Controller->updateRecords：更新処理成功');
                $resultCode = CODE_SUCCESSFUL;
                $resultMessage = $this->getMessage(CODE_UPDATE_SUCCESSFUL);
            } else {
                $this->logger->debug('Fmf231Controller->updateRecords：更新対象データ無し');
                $resultCode = CODE_UPDATE_NO_RECORD;
                $resultMessage = "連絡先コード 「" . $requestData["contactCode"] . "」 は、他のユーザによりデータが削除されています。";
            }
        } catch (AspitException $e) {
            $this->logger->error('Fmf231Controller->updateRecords：更新処理エラー', $e);
            $resultCode = $e->getCode();
            $resultMessage = $e->getMessage();
        }

        //・JSON形式で結果返却
        $this->set(compact('resultCode', 'resultMessage'));
    }

    /**
     * 登録処理。
     *
     * URL:/ASPIT_BASE/food/safety/fmf231/insertRecord で呼ばれる。
     */
    public function insertRecord()
    {
        $this->logger->operation('登録処理');
        $this->logger->debug('Fmf231Controller->insertRecord：登録処理' . var_export($this->request->getData(), TRUE));

        //・変数初期化処理
        $requestData = $this->request->getData();
        $dao = new Fmf231Dao($this);

        //・登録処理
        try {
            if (!$dao->checkContactCodeExist($requestData)) {
                //・トランザクションテーブルへの登録
                $this->transaction(function () use ($dao, $requestData) {
                    return $dao->insertRecord($requestData);
                }, $dao->getConnectionNo());

                $this->logger->debug('Fmf231Controller->insertRecord：登録処理成功');
                $resultCode = CODE_SUCCESSFUL;
                $resultMessage = $this->getMessage(CODE_INSERT_SUCCESSFUL);
            } else {
                $resultMessage = "連絡先コード 「" . $requestData["contactCode"] . "」 は登録済みです。";
            }
        } catch (AspitException $e) {
            $this->logger->error('Fmf231Controller->insertRecord：登録処理エラー', $e);
            $resultCode = $e->getCode();
            $resultMessage = $e->getMessage();
        }

        //・JSON形式で結果返却
        $this->set(compact('resultCode', 'resultMessage'));
    }


    /**
     * コントローラーのアクションロジックの後、ビューが描画される前に発動する Controller.beforeRender イベント中に呼ばれる。
     *
     * @param Event $event The beforeRender event.
     * @return Response|null
     */
    public function beforeRender(Event $event): ?Response
    {
        return parent::beforeRender($event);
    }

    //region 画面の仕様に合わせて実装が必要な３～４メソッド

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
     * @see BaseAspitFoodController
     */
    public function getBaseDate(): string
    {
        if ($this->baseDate === NULL) {
            $this->baseDate = date_create_immutable()->format(DateTimeUtility::DATE);
        }
        return $this->baseDate;
    }

    //endregion
}
