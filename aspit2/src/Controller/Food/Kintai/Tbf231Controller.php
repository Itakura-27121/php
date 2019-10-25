<?php
/**
 * Aspit
 */
declare(strict_types=1);

namespace App\Controller\Food\Kintai;

//インポート
use App\Common\Enum\Food\TenpoKubun;
use App\Common\Exception\AspitDatabaseException;
use App\Common\Exception\AspitException;
use App\Common\Utility\DateTimeUtility;
use App\Controller\Food\BaseAspitFoodController;
use App\Controller\Food\BaseAspitKintaiController;
use App\Controller\Food\Kintai\Dao\Tbf231Dao;
use Cake\Event\Event;
use Cake\Http\Response;


/**
 * 「ﾀｲﾑﾚｺｰﾀﾞｰ_勤務中一覧」画面の業務画面コントローラー。
 *
 * URL:/ASPIT_BASE/food/kintai/tbf231/ と対応。
 *
 * @category Controller
 * @version  Rev 18.7.9   No.17_001 勤怠大改修PJ_1次 新規作成 by 益田
 */
class Tbf231Controller extends BaseAspitKintaiController
{
    /** 画面Revision。 */
    const REVISION = '18.7.9';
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
        //Aspit業務基盤コントローラーの初期処理を呼ぶ
        parent::initialize();
        //画面Revisionの設定
        $this->revision = self::REVISION;
        //画面利用可否チェック無効・ログオンチェック無効・制限ログオンチェック有効（timeRecorderId）
        $this->AspitAuth->disableAuthorizeValidator();
        $this->AspitAuth->disableLogonValidator();
        $this->setRestrictedLogonKey('timeRecorderId');
    }

    /**
     * 初期表示処理。
     *
     * URL:/ASPIT_BASE/food/kintai/tbf231/index で呼ばれる。
     *
     * @throws AspitException DBエラー発生時
     */
    public function index()
    {
        $this->logger->debug('「ﾀｲﾑﾚｺｰﾀﾞｰ_勤務中一覧」画面初期表示');
        $this->logger->debug('Tbf231Controller->index：勤務中一覧画面表示処理');
        //・業務基盤コントローラーの初期表示用処理を呼ぶ
        //（業務基盤変数初期化・AspitFoodViewとaspit_foodレイアウトの指定）
        parent::initializeForIndexPage(2007, 0);

        //Dao
        $dao = new Tbf231Dao($this);

        //送信内容から変数取得
        if($this->request->is("POST")) {
            $request = $this->request->getData();
        } else {
            $request = $this->request->getQuery();
        }
        $nowYM = substr($request["hidToday"], 0, 7);
        $beforeYM = date_create(substr($request["hidToday"], 0, 7) . "/01")->modify("-1 month")->format("Y/m");
        $request = $request
            +
            [
                "beforeMonthStartDate"  => $beforeYM . "/01"
                , "beforeMonthEndDate"  => $beforeYM . "/31"
                , "todayMonthStartDate" => $nowYM . "/01"
                , "todayMonthEndDate"   => $nowYM . "/31"
            ];
        $resultCode = "0";
        $resultMessage = "";
        $kigyoCode = $request["hidKigyoCode"];
        $tenpoCode = $request["hidTenpoCode"];
        $targetDate = $request["hidToday"];

        $nowHour = date_create("now")->format("H");
        $nowMinutes = date_create("now")->format("i");
        //シフト表示設定情報（初期値を現在時刻-2時間とする（表示範囲の都合））
        $graphFirstHour = date_create("now")->modify("-2 hour")->format("H");
        $changeDateValue = 0;

        // 画面読み込み時の表示をシフト表にするか否か
        $onLoadViewShift = "0";
        if (array_key_exists("hidOnLoadViewShift", $request)) {
            $onLoadViewShift = "1";
        }

        // 一時間進む/戻るを加味した表示時間範囲の設定
        if (array_key_exists("hidGraphFirstHour", $request)) {
            $graphFirstHour = $request["hidGraphFirstHour"] + $request["hidAddHour"];
            if ($graphFirstHour < 0) {
                $graphFirstHour += 24;
            } else if ($graphFirstHour > 23) {
                $graphFirstHour -= 24;
            }

        }

        // 進む・戻るボタン表示制御
        $canChangeTimeBefore = true;
        $canChangeTimeAfter = true;
        $prevCount = array_key_exists("hidPrevCount", $request) ? $request["hidPrevCount"] : 0;
        $nextCount = array_key_exists("hidNextCount", $request) ? $request["hidNextCount"] : 0;
        if ((int)$request["hidAddHour"] < 0) {
            $prevCount += 1;
            $nextCount -= 1;
        } else if ((int)$request["hidAddHour"] > 0) {
            $prevCount -= 1;
            $nextCount += 1;
        }
        if ($prevCount >= 10) {
            $canChangeTimeBefore = false;
        }else if ($nextCount >= 10) {
            $canChangeTimeAfter = false;
        }


        $timeLine = [
            "1"   => $graphFirstHour
            , "2" => $graphFirstHour + 1 > 23 ? $graphFirstHour - 24 + 1 : $graphFirstHour + 1
            , "3" => $graphFirstHour + 2 > 23 ? $graphFirstHour - 24 + 2 : $graphFirstHour + 2
            , "4" => $graphFirstHour + 3 > 23 ? $graphFirstHour - 24 + 3 : $graphFirstHour + 3
            , "5" => $graphFirstHour + 4 > 23 ? $graphFirstHour - 24 + 4 : $graphFirstHour + 4
        ];
        $minutesLine = ["00", "15", "30", "45"];

        try {
            // 勤務中従業員取得
            $workingList = $dao->selectWorkingList(
                $kigyoCode
                , $tenpoCode
                , $targetDate
            );

            // 現在時刻-2時間から表示を行うので、システム時刻-2時間とする
            $serverDate = date_create("now")->modify("-2 hour")->format("Y/m/d") . " " . str_pad((string)$timeLine["1"], 2, "0", STR_PAD_LEFT) . ":00:00";

            // シフト表情報取得
            $shiftList = $dao->selectShiftTimeDataList(
                $kigyoCode
                , $tenpoCode
                , $targetDate
                , $serverDate
            );
        } catch (AspitDatabaseException $e) {
            // error
            $resultCode = $e->isSystemRetryPossible() ? CODE_SQL_TIMEOUT : CODE_DB_ERROR;
            $resultMessage = $this->getMessage($resultCode);
            $this->logger->error('Tbf230Controller->openWorkingList：dao->selectWorkingList：' . strval($e));
        }

        //・画面JavaScriptの変数初期化用配列への追加
        $this->addJsUrlParameter('URL_OUTPUT_REPORT', 'tbr020', 'insertView03');
        $this->addJsUrlParameter('URL_WAIT_PDF', 'tbf231', 'waitPdf');

        //View変数の初期化
        $this->set(compact(
            'workingList', 'request', 'resultCode', 'resultMessage', 'timeLine'
            , 'minutesLine', 'nowHour', 'nowMinutes', 'graphFirstHour', 'onLoadViewShift'
            , 'shiftList', 'canChangeTimeBefore', 'canChangeTimeAfter', 'prevCount', 'nextCount'
        ));

    }

    /**
     * 帳票待ち合わせ処理。
     *
     * URL:/ASPIT_BASE/food/kintai/tbf231/wait-pdf で呼ばれる。
     */
    public function waitPdf()
    {
        $this->logger->operation('帳票待ち合わせ処理');
        $this->logger->debug('Tbf231Controller->waitPdf：帳票待ち合わせ処理：' . var_export($this->request->getData(), TRUE));

        //終了判定処理
        $requestData = $this->request->getData();
        $dao = new Tbf231Dao($this);
        try {
            $fileInfo = $dao->selectPdfSaveInfo($requestData['shoriId']);
            if (count($fileInfo) <= 0) {
                $result = ['shoriId' => $requestData['shoriId'], 'resultCode' => CODE_DB_ERROR, 'resultMessage' => $this->getMessage(CODE_DB_ERROR)];
            } else {
                if ($fileInfo["StatusCode"] === "100") {
                    $result = ['shoriId' => $requestData['shoriId'], 'resultCode' => CODE_SUCCESSFUL, 'resultMessage' => "", 'fileName' => $fileInfo["FileName"]];
                } else if ($fileInfo["StatusCode"] === "998" || $fileInfo["StatusCode"] === "999") {
                    $result = ['shoriId' => $requestData['shoriId'], 'resultCode' => CODE_COMMAND_ERROR, 'resultMessage' => $this->getMessage(CODE_COMMAND_ERROR)];
                } else {
                    $result = ['shoriId' => $requestData['shoriId'], 'resultCode' => CODE_PROCESSING, 'resultMessage' => $this->getMessage(CODE_PROCESSING)];
                }
            }
        } catch (AspitDatabaseException $e) {
            // error
            $resultCode = $e->isSystemRetryPossible() ? CODE_SQL_TIMEOUT : CODE_DB_ERROR;
            $this->logger->error('Tbf230Controller->openWorkingList：dao->selectWorkingList：' . strval($e));
            $result = ['shoriId' => $requestData['shoriId'], 'resultCode' => $resultCode, 'resultMessage' => $this->getMessage($resultCode)];
        }


        //返却形式をJSON指定
        $this->response->type('json');
        //結果返却
        $this->set($result);
    }

    /**
     * コントローラーのアクションロジックの後、ビューが描画される前に発動する Controller.beforeRender イベント中に呼ばれる。
     *
     * @param Event $event The beforeRender event.
     * @return Response|null
     */
    public function beforeRender(Event $event)
    {
        //・テーマを指定 TODO: 不要な場合は削除してください
        //if ($this->isSmartphone()) {
        //    $this->viewTheme = 'Smartphone';
        //}
        //if ($this->isTablet()) {
        //    $this->viewTheme = 'Tablet';
        //}
        //・BaseAspitFoodController.phpの処理を呼ぶ
        return parent::beforeRender($event);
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
