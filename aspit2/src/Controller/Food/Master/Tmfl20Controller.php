<?php
/**
 * Aspit
 */
declare(strict_types=1);

namespace App\Controller\Food\Master;

//インポート
use App\Common\Dao\Food\MKigyoDao;
use App\Common\Enum\ConnectionNo;
use App\Common\Enum\Food\TenpoKubun;
use App\Common\Exception\AspitException;
use App\Common\Exception\AspitNoRecordException;
use App\Common\Utility\DateTimeUtility;
use App\Controller\Food\Api\Dao\SelectboxKigyoDao;
use App\Controller\Food\BaseAspitFoodController;
use App\Controller\Food\BaseAspitMasterController;
use App\Controller\Food\Master\Dao\Tmfl20Dao;
use Cake\Event\Event;
use Cake\Http\Response;


/**
 * 「変形労働基本設定」画面の業務画面コントローラー。
 *
 * URL:/ASPIT_BASE/food/master/tmfl20/ と対応。
 *
 * @category Controller
 * @version  Rev 19.1.4  No.17_089 勤怠大改修PJ_3次（s-682） 新規作成 by 吉村み
 * @version  Rev 22.2.3  No.298 従業員ごとに変形労働(週・月)を設定したい（s-1137） 新規作成 by 松尾
 * @version  Rev 23.7.14  V2A9-753 残業時間算出の整合性向上の改修(s-1249) 新規作成 by 吉田
 */
class Tmfl20Controller extends BaseAspitMasterController
{
    /** 画面Revision。 */
    const REVISION = '23.7.14';
    /** 表示件数初期値。 */
    const PAGE_LIMIT_DEFAULT = 10;
    /** @var string FCMode。 */
    private $fcMode = NULL;
    /** @var string 閉店基点日。 */
    private $baseDate = NULL;

    /**
     * 共通で呼び出される初期処理。
     */
    public function initialize()
    {
        //業務基盤コントローラーの初期処理を呼ぶ
        parent::initialize();
        //画面Revisionの設定
        $this->revision = self::REVISION;
        if ($this->isPopupRequest()) {
            //「popup=1」が指定された場合、ポップアップ画面として扱う
            $this->setIsPopup();
        }
    }

    /**
     * ComponentのbeforeFilter()の後、Componentのstartup()の前に呼ばれる処理。
     *
     * アクションが存在しない場合でも呼ばれる。
     *
     * @param Event $event イベントオブジェクト
     * @return Response|null
     * @throws AspitException DBエラー発生時
     */
    public function beforeFilter(Event $event)
    {
        //・DB接続（勤怠DB接続）
        $this->connectDatabase(ConnectionNo::KINTAI);

        return parent::beforeFilter($event);
    }

    /**
     * 初期表示処理。
     *
     * URL:/ASPIT_BASE/food/master/tmfl20/index で呼ばれる。
     *
     * @throws AspitException DBエラー発生時
     */
    public function index()
    {
        $this->logger->debug('「変形労働基本設定」画面初期表示');
        $this->logger->debug('Tmfl20Controller->index：検索画面');
        //・業務基盤コントローラーの初期表示用処理を呼ぶ
        //（業務基盤変数初期化・AspitFoodViewとaspit_foodレイアウトの指定）
        parent::initializeForIndexPage(13068, 0);

        //・変数初期化処理
        $this->baseDate = date_create_immutable('today')->format(DateTimeUtility::DATE);
        $resultMessage = "";
        $now = date_create_immutable('now')->format(DateTimeUtility::DATE);
        $minYear = date_create_immutable($now)->modify("-5 year")->format("Y");
        $maxYear = date_create_immutable($now)->modify("+5 year")->format("Y");
        $dao = new Tmfl20Dao($this);
        $changeWorkMaster = [];

        //必須マスタ存在チェック
        $criteria = ['fcmode' => $this->getFCMode(), 'tenpoKubun' => $this->getTenpoKubun(), 'baseDate' => $this->getBaseDate()];
        //企業リストの存在チェック
        $selectboxKigyoDao = new SelectboxKigyoDao($this);
        if (!$selectboxKigyoDao->selectExistList($criteria)) {
            $this->viewBuilder()->setTemplate('error');
            $this->set('resultMessage', $this->getMessage(CODE_MASTER_IS_NOT_REGISTERED, '企業'));
            return;
        }
        //[M_勤怠基本]の存在チェック
        $existKintaiMaster = $dao->selectExistKintaiMaster($this->getWorkComCode());
        if (!$existKintaiMaster) {
            $this->viewBuilder()->setTemplate('error');
            $this->set('resultMessage', $this->getMessage(CODE_MASTER_IS_NOT_REGISTERED, '勤怠基本'));
            return;
        }
        try {
            try {
                //M_変形労働基本設定を取得
                $changeWorkMaster = $dao->selectChangeWorkMaster();
            } catch (AspitNoRecordException $e) {
                //データがない場合はデフォルト値を設定
                $mKigyoDao = new MKigyoDao($this);
                $kigyo = $mKigyoDao->selectByKigyoCode($this->getWorkComCode());
                $year = date_create_immutable($now)->format('Y');
                //年度開始日の取得
                $nendoDateList = $this->getNendoDateByNendo($year, $kigyo['決算月'], $kigyo['決算日'], $kigyo['年度ﾌﾗｸﾞ'], $kigyo['月度ﾌﾗｸﾞ']);
                $nendoDate = $nendoDateList['from'];
                //年度開始日の日付が28以降の場合、翌月1日からを年度開始日とする
                if ((int)substr($nendoDate, 8, 2) > 27) {
                    $tmpNendoDate = substr($nendoDate, 0, 7) . '/01';
                    $nendoDate = date_create_immutable($tmpNendoDate)->modify('+1 month')->format(DateTimeUtility::DATE);
                }
                $changeWorkMaster = [
                    '変形労働種別'      => '1',
                    '年開始月'        => date_create_immutable($nendoDate)->format('n'),
                    '月開始日'        => date_create_immutable($nendoDate)->format('j'),
                    '月変形適用開始日'    => '',
                    '月変形適用終了日'    => '',
                    '月所定時間設定区分'   => '1',
                    '留学生管理区分'     => '0',
                    '週初曜日'        => '0',
                    '変形労働ﾊﾟﾀｰﾝ件数' => '0',
                ];
            }
        } catch (AspitException $e) {
            $resultMessage = $e->getMessage();
            $this->logger->error('Tmfl20Controller->index：' . strval($e));
        }

        //・画面JavaScriptの変数初期化用配列への追加
        $this->addJsUrlParameter('URL_LOAD_VIEW02', 'tmfl20', 'loadView02');
        $this->addJsUrlParameter('URL_LOAD_VIEW03', 'tmfl20', 'loadView03');
        $this->addJsUrlParameter('URL_UPDATE', 'tmfl20', 'update');
        $this->addJsStringParameter('MIN_YEAR', $minYear);
        $this->addJsStringParameter('MAX_YEAR', $maxYear);
        $this->addJsBoolParameter('IS_POPUP', $this->isPopupRequest());
        $this->addJsNumberParameter('DEFAULT_KANRI_KUBUN', $changeWorkMaster['留学生管理区分']);

        //・画面固有View変数の初期化
        $this->set(compact('resultMessage', 'changeWorkMaster'));
    }

    /**
     * 変形労働基本設定更新処理。
     *
     * URL:/ASPIT_BASE/food/master/tmfl20/update で呼ばれる。
     */
    public function update()
    {
        $this->logger->operation('変形労働基本設定更新処理');
        $this->logger->debug('Tmfl20Controller->update：変形労働基本設定更新処理：' . var_export($this->request->getData(), TRUE));

        // 変数初期化処理
        $data = $this->request->getData()
            + [
                'MonthlyLimitTimeSettingKubun' => '1',
            ];
        $dao = new Tmfl20Dao($this);
        try {
            $rowCount = $this->transaction(function () use ($dao, $data) {
                return $dao->updateChangeWorkSetting($data, date_create_immutable('now')->format(DateTimeUtility::DATE_TIME));
            }, $dao->getConnectionNo());
            if ($rowCount > 1) {
                //更新成功
                $resultCode = CODE_SUCCESSFUL;
                $resultMessage = $this->getMessage(CODE_UPDATE_SUCCESSFUL);
            } else {
                $resultCode = CODE_UNEXPECTED_ERROR;
                $resultMessage = $this->getMessage(CODE_UNEXPECTED_ERROR);
            }
        } catch (AspitException $e) {
            $resultCode = $e->getCode();
            $resultMessage = $e->getMessage();
            $this->logger->error('Tmfl20Controller->update：dao->：registerWarningSetting' . strval($e));
        }

        //返却形式をJSON指定
        $this->response->type('json');

        //結果返却
        $this->set(compact('data', 'resultCode', 'resultMessage'));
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
