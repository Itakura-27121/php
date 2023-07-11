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
 **
 * @category Controller
 * @version  Rev 23.6.28  V2A9-98食の安心情報サービス　リニューアル 新規作成 by 徳永
 */
class Fmf251Controller extends BaseAspitSafetyController
{
    //region 定数
    /** 画面Revision。 */
    const REVISION = '23.6.28';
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
        //PCのみ
        $this->AspitAuth->disableTablet();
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
                    'initialShoninRouteCode' => '',
                ];
            /*
            + [
                'shoninRouteCode'   => '',
                'shoninRouteName'   => '',
                'shoninOrderUserId' => '',
                'shoninOrderKigyoCd'       => '',
            ];
            */

            //・変数初期化処理
            $this->getBaseDate();

            //・必須マスタ存在チェック
            $fmf251dao = new Fmf251Dao($this);
            /*
            try {
                $this->saveSessionCache('食材承認ルート設定使用有無', $fmf251dao->selectMRouteSetting());
            } catch (AspitNoRecordException $e) {
                $this->viewBuilder()->setTemplate('error');
                $this->set('resultMessage', $this->getMessage(CODE_MASTER_IS_NOT_REGISTERED, '企業'));
                return;
            } catch (AspitDatabaseException $e) {
                $this->viewBuilder()->setTemplate('error');
                $this->set('resultMessage', $e->isSystemRetryPossible() ? $this->getMessage(CODE_SQL_TIMEOUT) : $this->getMessage(CODE_DB_ERROR));
                return;
            }
            */

            /*　表示用配列の初期化 */
            $shoninRouteData = [
                "承認ルートCD"           => "",
                "承認ルート名称"         => "",
                "承認依頼先ユーザ情報"   => "",
                "承認依頼先ユーザID"     => "",
                "承認依頼先ユーザ企業CD" => "",
                "承認依頼先ユーザ追加"   => "",
                "承認依頼先ユーザ変更"   => "display-none",
                "承認依頼先ユーザ削除"   => "display-none",
            ];
            $shoninStepData = [
                [
                    "承認段階"        => "1",
                    "承認担当ユーザ情報" => "",
                    "承認担当ユーザID"   => "",
                    "承認ユーザ追加"     => "",
                    "承認ユーザ変更"     => "display-none",
                    "承認ユーザ削除"     => "display-none",
                ]
            ];

            if ($formData['initialShoninRouteCode'] !== "") {
                //更新時
                list($shoninRouteData, $shoninStepData) = $fmf251dao->selectExistShoninRoute($formData['initialShoninRouteCode']);
                if (!$shoninRouteData) {
                    //更新モードかつ承認ルートが存在しない：コード削除エラー
                    $this->viewBuilder()->setTemplate('error');
                    $this->set('resultMessage', $this->getMessage(CODE_DELETED, '食材承認ルート', $formData['initialShoninRouteCode']));
                    return;
                }
                //承認段階の登録が3以下の場合、追加ボタン表示用の行を追加
                $rowCount = count($shoninStepData);
                if ($rowCount < 4) {
                    $shoninStepData[] = [
                        "承認段階"        => $rowCount + 1,
                        "承認担当ユーザ情報" => "",
                        "承認担当ユーザID"   => "",
                        "承認ユーザ追加"     => "",
                        "承認ユーザ変更"     => "display-none",
                        "承認ユーザ削除"     => "display-none",
                    ];
                }
            }

            //・画面JavaScriptの変数初期化用配列への追加
            $this->addJsUrlParameter('URL_UPDATE', 'fmf251', 'update');
            $this->addJsUrlParameter('URL_DELETE', 'fmf251', 'delete');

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
        $dao = new Fmf251Dao($this);
        $createDateTime = date_create('now')->format(DateTimeUtility::DATE_TIME);

        //・更新処理
        try {
            $validateFlag = true;
            //更新(登録)対象の食材承認ルートの存在チェック
            list($shoninRouteData, $shoninStepData) = $dao->selectExistShoninRoute($requestData['shoninRouteCode']);

            if (!$requestData["initialShoninRouteCode"]) {
                //登録モード
                if ($shoninRouteData || $shoninStepData) {
                    //登録モードかつ食材承認ルートが存在する：コード重複エラー
                    $resultMessage = $this->getMessage(CODE_INSERTED, '承認ルート', $requestData['shoninRouteCode']);
                    $resultCode = CODE_INSERTED;
                    $validateFlag = false;
                }
            }

            if ($validateFlag) {
                //チェックOK
                if (!$requestData["initialShoninRouteCode"]) {
                    //更新実行:登録モード
                    $this->transaction(function () use ($dao, $requestData, $createDateTime) {
                        //[M_FDB承認ルート] の該当データを登録する
                        $dao->shoninRouteInsert($requestData, $createDateTime);
                    }, $dao->getConnectionNo());
                } else {
                    //更新実行:更新モード
                    $this->transaction(function () use ($dao, $requestData, $createDateTime) {

                        //[M_FDB承認ルート] の該当データを更新する
                        $dao->shoninRouteUpdate($requestData, $createDateTime);
                    }, $dao->getConnectionNo());
                }

                //[M_FDB承認ルート詳細] の該当データを削除する
                $dao->shoninRouteDetailDelete($requestData);
                //[M_FDB承認ルート詳細] の該当データを登録する
                $dao->shoninRouteDetailInsert($requestData, $createDateTime);

                $resultMessage = $this->getMessage(CODE_UPDATE_SUCCESSFUL);
            }
        } catch (AspitException $e) {
            $resultMessage = $this->getMessage($e->isSystemRetryPossible() ? CODE_SQL_TIMEOUT : CODE_COMMAND_ERROR);
            $this->logger->error('fmf251Controller->update：更新失敗', $e);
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
            $this->transaction(function () use ($dao, $requestData) {
                //[M_FDB承認ルート] の該当データを更新する
                $dao->shoninRouteDelete($requestData);
                //[M_FDB承認ルート詳細] の該当データを削除する
                $dao->shoninRouteDetailDelete($requestData);
            }, $dao->getConnectionNo());
            //削除成功
            $resultCode = CODE_SUCCESSFUL;
            $resultMessage = $this->getMessage(CODE_DELETE_SUCCESSFUL);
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
