<?php
/**
 * Aspit
 */
declare(strict_types=1);

namespace App\Controller\Food\Master;

//インポート
use App\Common\Enum\Food\TenpoKubun;
use App\Common\Exception\AspitException;
use App\Common\Utility\DateTimeUtility;
use App\Controller\Food\BaseAspitFoodController;
use App\Controller\Food\BaseAspitMasterController;
use App\Controller\Food\Master\Dao\Tmfl50Dao;

/**
 * 「食材承認担当設定」画面の業務画面コントローラー。
 *
 * URL:/ASPIT_BASE/food/master/Tmfl50/ と対応。
 *
 * @category Controller
 * @version  Rev 18.10.18 No.18_041  食材マスタ関連機能改修 新規作成 by 松尾み
 */
class Tmfl50Controller extends BaseAspitMasterController
{
    /** 画面Revision。 */
    const REVISION = '18.10.18';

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
    }

    /**
     * 初期表示処理。
     *
     * URL:/ASPIT_BASE/food/master/Tmfl50/index で呼ばれる。
     *
     */
    public function index()
    {
        $this->logger->operation('「食材承認担当設定」画面初期表示');
        $this->logger->debug('Tmfl50Controller->index：検索画面');
        try {
            //・業務基盤コントローラーの初期表示用処理を呼ぶ
            //（業務基盤変数初期化・AspitFoodViewとaspit_foodレイアウトの指定）
            parent::initializeForIndexPage(13058, 0);

            //・変数初期化処理
            $this->getBaseDate();
            //・画面JavaScriptの変数初期化用配列への追加
            $this->addJsUrlParameter('URL_LOAD_MEISAI', 'Tmfl50', 'loadMeisai');
            $this->addJsUrlParameter('URL_LOAD_ROUTE_LAYER', 'Tmfl50', 'loadRouteLayer');

            //・画面固有View変数の初期化
            $this->set(compact('searchFormData'));
        } catch (AspitException $e) {
            $this->logger->error('{ProgramId}Controller->index：検索画面エラー', $e);
            $this->viewBuilder()->setTemplate('error');
            $this->set('resultMessage', $this->getMessage($e->getCode()));
        }
    }

    /**
     * 明細表示処理。
     *
     * URL:/ASPIT_BASE/food/master/Tmfl50/loadMeisai で呼ばれる。
     */
    public function loadMeisai()
    {
        $this->logger->operation('HTML読み込み処理');
        $this->logger->debug('Tmfl50Controller->loadMeisai：HTML読み込み処理' . var_export($this->request->getData(), TRUE));

        //・変数初期化処理
        $meisaiFormData = $this->request->getData()
            + [
                'shonintantoCodeMethod' => '',
                'shonintantoCodeFrom'   => '',
                'shonintantoCodeTo'     => '',
                'shonintantoName'       => '',
                'itemInfoKanriKubun'    => '',
                'userId'                => '',

            ];
        $dao = new Tmfl50Dao($this);
        $meisaiData = [];
        $tempShonintantoCd = "";
        $tempRow = [];
        $tempUser = [];
        //取得した明細データを整形
        try {
            foreach ($dao->selectMeisaiData($meisaiFormData) as $key => $row) {
                if ($tempShonintantoCd != $row['食材承認担当CD']) {
                    if ($tempUser) {
                        $tempRow += ['ﾕｰｻﾞID' => $tempUser];
                        array_push($meisaiData, $tempRow);
                        $tempUser = [];
                    }
                    $tempRow = [
                        '食材承認担当CD'   => $row['食材承認担当CD'],
                        '食材承認担当名'    => $row['食材承認担当名'],
                        'ルートマスタ関連付け' => $row['ルートマスタ関連付け']
                    ];
                    $tempShonintantoCd = $row['食材承認担当CD'];
                }
                $tempUser += [
                    $row['ﾕｰｻﾞID'] => [
                        '本部名'   => $row['本部名'],
                        'ﾕｰｻﾞ名' => $row['ﾕｰｻﾞ名']]
                ];
            }
            if ($tempUser) {
                $tempRow += ['ﾕｰｻﾞID' => $tempUser];
            }
            if ($tempRow) {
                array_push($meisaiData, $tempRow);
            }
            if ($meisaiData) {
                $resultCode = CODE_SUCCESSFUL;
            } else {
                $resultCode = CODE_NO_RECORD;
            }
        } catch (AspitException $e) {
            $resultCode = $e->isSystemRetryPossible() ? CODE_SQL_TIMEOUT : CODE_DB_ERROR;
        }

        //・画面固有View変数の初期化
        $this->set(compact('resultCode', 'meisaiData', 'meisaiFormData'));
    }

    /**
     * HTML読み込み処理。
     *
     * URL:/ASPIT_BASE/food/master/Tmfl50/loadRouteLayer で呼ばれる。
     */
    public function loadRouteLayer()
    {
        $this->logger->operation('HTML読み込み処理');
        $this->logger->debug('Tmfl50Controller->loadRouteLayer：HTML読み込み処理' . var_export($this->request->getData(), TRUE));

        //・変数初期化処理
        $meisaiFormData = $this->request->getData()
            + [
                'relation' => '',
                'name'     => ''
            ];
        $dao = new Tmfl50Dao($this);
        try {
            $routeData = $dao->selectRouteData($meisaiFormData);
            if ($routeData) {
                $resultCode = CODE_SUCCESSFUL;
                $resultMessage = $this->getMessage(CODE_SUCCESSFUL);
            } else {
                $resultCode = CODE_NO_RECORD;
                $resultMessage = "表示対象のデータがありませんでした。（他ユーザにより設定が解除されています）";
            }
        } catch (AspitException $e) {
            $resultCode = $e->isSystemRetryPossible() ? CODE_SQL_TIMEOUT : CODE_DB_ERROR;
            $resultMessage = str_replace("\n", "<br>", $e->isSystemRetryPossible() ? $this->getMessage(CODE_SQL_TIMEOUT) : $this->getMessage(CODE_DB_ERROR));
        }

        //・画面固有View変数の初期化
        $this->set(compact('resultCode', 'resultMessage', 'routeData', 'meisaiFormData'));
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
            $this->baseDate = date_create_immutable('today')->format(DateTimeUtility::DATE);
        }
        return $this->baseDate;
    }
//endregion
}
