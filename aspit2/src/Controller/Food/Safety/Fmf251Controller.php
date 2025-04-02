<?php
/**
 * Aspit
 */
declare(strict_types=1);

namespace App\Controller\Food\Safety;

//インポート
use App\Common\Enum\Food\TenpoKubun;
use App\Common\Exception\AspitException;
use App\Common\Utility\DateTimeUtility;
use App\Controller\Food\BaseAspitFoodController;
use App\Controller\Food\BaseAspitSafetyController;
use App\Controller\Food\Safety\Dao\Fmf251Dao;


/**
 * 「商品情報承認ルート登録」画面の業務画面コントローラー。
 *
 * URL:/ASPIT_BASE/food/safety/fmf251/ と対応。
 *
 * @category Controller
 * @version  Rev 23.6.28  V2A9-98食の安心情報サービス　リニューアル 新規作成 by 徳永
 * @version  Rev 24.1.29  V2A9-98食の安心情報サービス　リニューアル 改修 by 村山
 * @version  Rev 25.3.10  V2A9-1156 食の安心情報サービス機能拡張の件 (s-1371) by 伊藤
 */
class Fmf251Controller extends BaseAspitSafetyController
{
    //region 定数
    /** 画面Revision。 */
    const REVISION = '25.3.10';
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
        //pc、タブレット許可
        $this->AspitAuth->disableSmartphone();
        $this->setIsPopup();
    }

    /**
     * 商品情報承認ルート登録初期表示。
     *
     * URL:/ASPIT_BASE/food/safety/fmf251/index で呼ばれる。
     */
    public function index()
    {
        $this->logger->operation('商品情報承認ルート登録初期表示');
        $this->logger->debug('Fmf251Controller->index：商品情報承認ルート登録初期表示');

        try {
            //・業務基盤コントローラーの初期表示用処理を呼ぶ
            //（業務基盤変数初期化・AspitFoodViewとaspit_foodレイアウトの指定）
            parent::initializeForIndexPage(22006, 1);

            $formData = $this->request->getData()
                + [
                    'initialShoninRouteCode' => ''
                ];

            //・変数初期化処理
            $fmf251dao = new Fmf251Dao($this);
            $shoninStepData = [];

            if ($formData['initialShoninRouteCode'] === "") {
                //新規作成
                $shoninRouteData = [
                    "承認依頼先ユーザ変更" => "0",
                    "承認依頼先ユーザ削除" => "0",
                    "承認依頼先ユーザ追加" => "1"
                ];

                $shoninStepData[] = [
                    "承認段階"        => 1,
                    "承認担当ユーザ情報" => "",
                    "承認担当ユーザID"   => "",
                    "承認ユーザ変更"     => "0",
                    "承認ユーザ削除"     => "0",
                    "承認ユーザ追加"     => "1",
                ];
            } else {
                //更新時
                $shoninRouteArray = $fmf251dao->selectShoninRoute($formData['initialShoninRouteCode']);
                if (!$shoninRouteArray) {
                    //更新モードかつ承認ルートが存在しない：コード削除エラー
                    $this->viewBuilder()->setTemplate('error');
                    $this->set('resultMessage', $this->getMessage(CODE_DELETED, '商品情報承認ルートマスタ登録', $formData['initialShoninRouteCode']));
                    return;
                }

                //承認ルートコード
                $shoninRouteData = $shoninRouteArray[0];

                //承認段階
                foreach ($shoninRouteArray as $value) {

                    $shoninStepData[] = [
                        "承認段階"        => $value["承認段階"],
                        "承認担当ユーザ情報" => $value["承認担当ユーザ情報"],
                        "承認担当ユーザID"   => $value["承認ユーザID"],
                        "承認ユーザ変更"     => $value["承認ユーザ変更"],
                        "承認ユーザ削除"     => $value["承認ユーザ削除"],
                        "承認ユーザ追加"     => $value["承認ユーザ追加"],
                    ];
                }

                //承認段階の登録が5未満の場合、追加ボタン表示用の行を追加
                $rowCount = count($shoninRouteArray);
                if ($rowCount < 5) {
                    $shoninStepData[] = [
                        "承認段階"        => $rowCount + 1,
                        "承認担当ユーザ情報" => "",
                        "承認担当ユーザID"   => "",
                        "承認ユーザ変更"     => "0",
                        "承認ユーザ削除"     => "0",
                        "承認ユーザ追加"     => "1",
                    ];
                }
            }

            //・画面JavaScriptの変数初期化用配列への追加
            $this->addJsUrlParameter('URL_UPDATE', 'fmf251', 'update');
            $this->addJsUrlParameter('URL_DELETE', 'fmf251', 'delete');
            //ユーザ区分の受け渡し
            $this->addJsStringParameter('USER_TYPE', $this->getAspitSession()->workUserType());
            //ユーザ検索レイヤ（他社検索：固有版）
            $this->addJsUrlParameter('URL_LOAD_SEARCH_LAYER', 'searchOtherUser', 'loadSearchLayer');

            //・画面固有View変数の初期化
            $this->set(compact('formData', 'shoninRouteData', 'shoninStepData'));
        } catch (AspitException $e) {
            $this->logger->error('Fmf251Controller->index：検索画面エラー', $e);
            $this->viewBuilder()->setTemplate('error');
            $this->set('resultMessage', $this->getMessage($e->getCode()));
        }
    }

    /**
     * 更新処理。
     *
     * URL:/ASPIT_BASE/food/safety/fmf251/update で呼ばれる。
     */
    public function update()
    {
        $this->logger->operation('更新処理');
        $this->logger->debug('Fmf251Controller->update：更新処理' . var_export($this->request->getData(), TRUE));

        //・変数初期化処理
        $requestData = $this->request->getData();
        $requestData += [
            'shoninOrderUserId'  => '',
            'shoninOrderKigyoCd' => ''
        ];
        $dao = new Fmf251Dao($this);
        $createDateTime = date_create()->format(DateTimeUtility::DATE_TIME);
        $resultCode = "";
        $resultMessage = "";

        //・更新処理
        try {
            $validateFlag = true;
            //更新(登録)対象の承認ルートの存在チェック
            $shoninRouteArray = $dao->selectShoninRoute($requestData['shoninRouteCode']);

            if (!$requestData["initialShoninRouteCode"]) {
                //新規モード
                if ($shoninRouteArray) {
                    //登録モードかつ承認ルートが存在する：コード重複エラー
                    $resultMessage = $this->getMessage(CODE_INSERTED, '承認ルート', $requestData['shoninRouteCode']);
                    $resultCode = CODE_INSERTED;
                    $validateFlag = false;
                }
            }

            if ($validateFlag) {
                //承認ルートを使用している承認依頼の存在チェック
                if ($dao->selectExistsUseShoninOrder($requestData)) {
                    $resultMessage = '対象の承認ルートは、承認依頼で使用中のため更新できません。';
                } else {
                    $this->transaction(function () use ($dao, $requestData, $createDateTime) {
                        //チェックOK
                        if (!$requestData["initialShoninRouteCode"]) {
                            //更新実行:登録モード
                            //[M_FDB承認ルート] の該当データを登録する
                            $dao->insertShoninRoute($requestData, $createDateTime);
                        } else {
                            //更新実行:更新モード
                            //[M_FDB承認ルート] の該当データを更新する
                            $dao->updateShoninRoute($requestData, $createDateTime);
                        }

                        //[M_FDB承認ルート詳細] の該当データを削除する
                        $dao->deleteShoninRouteDetail($requestData);
                        //[M_FDB承認ルート詳細] の該当データを登録する
                        $dao->insertShoninRouteDetail($requestData, $createDateTime);

                    }, $dao->getConnectionNo());

                    if (!$requestData["initialShoninRouteCode"]) {
                        $resultCode = CODE_INSERT_SUCCESSFUL;
                        $resultMessage = $this->getMessage(CODE_INSERT_SUCCESSFUL);
                    } else {
                        $resultCode = CODE_UPDATE_SUCCESSFUL;
                        $resultMessage = $this->getMessage(CODE_UPDATE_SUCCESSFUL);
                    }

                }

            }
        } catch (AspitException $e) {
            $resultMessage = $this->getMessage($e->isSystemRetryPossible() ? CODE_SQL_TIMEOUT : CODE_COMMAND_ERROR);
            $this->logger->error('fmf251Controller->update：登録・更新失敗', $e);
        }

        //返却形式をJSON指定
        $this->response->withtype('json');
        //・結果返却
        $this->set(compact('resultCode', 'resultMessage'));
    }

    /**
     * 削除処理。
     *
     * URL:/ASPIT_BASE/food/safety/fmf251/delete で呼ばれる。
     */
    public function delete()
    {
        $this->logger->operation('削除処理');
        $this->logger->debug('Fmf251Controller->delete：削除処理' . var_export($this->request->getData(), TRUE));

        //・変数初期化処理
        $requestData = $this->request->getData();
        $dao = new Fmf251Dao($this);

        //・削除処理

        try {
            //承認ルートを使用している承認依頼の存在チェック
            if ($dao->selectExistsUseShoninOrder($requestData)) {
                $resultCode = CODE_SUCCESSFUL;
                $resultMessage = '対象の承認ルートは、承認依頼で使用中のため削除できません。';
            } else {
                $this->transaction(function () use ($dao, $requestData) {
                    //[M_FDB承認ルート] の該当データを更新する
                    $dao->deleteShoninRoute($requestData);
                    //[M_FDB承認ルート詳細] の該当データを削除する
                    $dao->deleteShoninRouteDetail($requestData);
                }, $dao->getConnectionNo());
                //削除成功
                $resultCode = CODE_SUCCESSFUL;
                $resultMessage = $this->getMessage(CODE_DELETE_SUCCESSFUL);
            }
        } catch (AspitException $e) {
            $resultCode = $e->getCode();
            $resultMessage = $e->getMessage();
            $this->logger->error('Fmf251Controller->delete：削除処理', $e);
        }

        //・JSON形式で結果返却
        $this->set(compact('resultCode', 'resultMessage'));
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
