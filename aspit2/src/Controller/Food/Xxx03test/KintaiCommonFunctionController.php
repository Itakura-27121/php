<?php
/**
 * Aspit
 */
declare(strict_types=1);

namespace App\Controller\Food\Xxx03test;

//インポート

use App\Common\Dao\Food\Kintai\KintaiDao;
use App\Common\Dao\Food\Kintai\ShiftDao;
use App\Common\Dao\Food\Kintai\TimeRecorderDao;
use App\Common\Dao\Food\MKigyoDao;
use App\Common\Enum\Food\Kintai\KintaiCommonResultCode;
use App\Common\Enum\Food\TenpoKubun;
use App\Common\Exception\AspitException;
use App\Common\Item\Food\Kintai\KintaiCommonResult;
use App\Common\Item\Food\Kintai\PersonalCostCriteria;
use App\Controller\Food\BaseAspitFoodController;
use App\Controller\Food\BaseAspitKintaiController;

/**
 * テスト画面用の基底コントローラー。
 *
 * @category Controller
 */
class KintaiCommonFunctionController extends BaseAspitKintaiController
{
    /** 画面Revision。 */
    const REVISION = '18.2.5';
    /** 表示件数初期値。 */
    const PAGE_LIMIT_DEFAULT = 10;

    /** @var string FCMode。 */
    private $fcMode = NULL;
    /** @var string 閉店基点日。 */
    private $baseDate = NULL;

    public function initialize()
    {
        //Aspit業務基盤コントローラーの初期処理を呼ぶ
        parent::initialize();
        //画面Revisionの設定
        $this->revision = self::REVISION;
        //画面利用可否チェック無効
    }

    /**
     * 初期表示処理。
     *
     * URL:/ASPIT_BASE/food/xxx01sample/prototype/index で呼ばれる。
     *
     * @throws AspitException DBエラー発生時
     */
    public function index()
    {
        parent::initializeForIndexPage(99999, 0);
        $this->addJsUrlParameter('URL_KINTAI', 'KintaiCommonFunction', 'insertKintai');
        $this->addJsUrlParameter('URL_KINTAI_BATCH', 'KintaiCommonFunction', 'insertKintaiBatch');
        $this->addJsUrlParameter('URL_WAIT_KINTAI_COMMON_BATCH', 'KintaiCommonFunction', 'waitKintaiCommonBatch');
        $this->addJsUrlParameter('URL_SHIFT', 'KintaiCommonFunction', 'insertShift');
    }

    /**
     * 勤怠共通処理。
     *
     */
    public function insertKintaiBatch()
    {
        $dao = new KintaiDao($this);

        $criteria = new PersonalCostCriteria([
            'createDateTime' => $this->request->getData('createDateTime'),
            'kigyoCode'      => $this->request->getData('kigyoCode'),
            'shainCode'      => $this->request->getData('shainCode'),
            'tenpoCode'      => $this->request->getData('tenpoCode'),
            'nengappi'       => $this->request->getData('nengappi'),
            'dakokuKubun'    => $this->request->getData('dakokuKubun'),
            'dakokuTime'     => $this->request->getData('dakokuTime'),
            'roundTime'      => $this->request->getData('roundTime'),
            'count'          => $this->request->getData('count'),
            'exeStartKubun'  => $this->request->getData('exeStartKubun')
        ]);

        $result = $this->kickExeKintai2Batch($dao, $criteria);

        //返却形式をJSON指定
        $this->response->type('json');
        //結果返却
        $this->set([
            'shoriId'       => $result['shoriId'],
            'resultCode'    => $result['resultCode'],
            'resultMessage' => $result['resultMessage'],
            'batchId'       => $result['batchId'],
        ]);
    }

    /**
     * 勤怠共通確認処理。
     *
     */
    public function waitKintaiCommonBatch()
    {

        $dao = new KintaiDao($this);

        $shoriId = $this->request->getData('shoriId');
        $batchId = $this->request->getData('batchId');

        //バッチ処理終了確認
        $result = $this->waitBatchFinish($dao, $shoriId, $batchId);

        //処理終了か判断
        if (!$result['finishFlag']) {
            //処理終了していない場合

            //返却形式をJSON指定
            $this->response->type('json');

            $this->set([
                'resultCode'    => $result['resultCode'],
                'resultMessage' => ''
            ]);
            return;
        }

        /* @var KintaiCommonResult $kintaiResult */
        $kintaiResult = $result['kintaiResult'];

        $resultCode = $kintaiResult->getResultCode();
        switch ($resultCode) {  //全画面がメッセージ一緒なら、アイテムクラスにつくるのもあり？
            case KintaiCommonResultCode::FINISH:
                //正常終了した場合
                $resultMessage = 'うまくいったよ';
                break;
            case KintaiCommonResultCode::ERROR_KEY_DUPLICATE:
                //「同一社員、年月日」でシフトがかぶる場合
                $resultMessage = 'シフトかぶってるよ';
                break;
            case KintaiCommonResultCode::ERROR_SHIME_FINISH:
                //勤怠締済みの場合
                $resultMessage = '締め済んでるよ';
                break;
            case KintaiCommonResultCode::ERROR_NO_DATA_KINTAI:
                //勤怠データが無い場合
                $resultMessage = 'データがないよ';
                break;
            case KintaiCommonResultCode::ERROR_OUEN_TIME_DUPLICATE:
                //複数の応援データの時間範囲がかぶる場合
                $resultMessage = '応援時間がかぶってるよ';
                break;
            case KintaiCommonResultCode::ERROR_CHECK_FINISH:
                //確認締済みの場合
                $resultMessage = '確認済みだよ';
                break;
            case KintaiCommonResultCode::ERROR_LACK_PAID_VACATION:
                //有休残日数不足の場合
                $resultMessage = '有休が残ってないよ';
                break;
            case KintaiCommonResultCode::ERROR_CAN_NOT_MERGE:
                //打刻反映不可（マージできない）の場合
                $resultMessage = 'マージできないよ';
                break;
            case KintaiCommonResultCode::ERROR_DATABASE:
                //DBエラーの場合
                $resultMessage = 'DBエラーだよ';
                break;
            default:
                //その他エラー
                $resultMessage = 'なんかエラーだよ';
                break;
        }

        //返却形式をJSON指定
        $this->response->type('json');

        $this->set([
            'resultCode'    => $result['resultCode'],
            'resultMessage' => $resultMessage
        ]);
    }

    /**
     * シフト共通処理。
     *
     * @throws AspitException DBエラー発生時
     */
    public function insertShift()
    {
        $dao = new ShiftDao($this);

        $data["createData"] = $this->request->getData('createDate');
        if ($this->request->getData('aspitID')) {
            $data["aspitID"] = $this->request->getData('sessionID');
        } else {
            $data["aspitID"] = $this->request->getData('aspitID');
        }

        $data["kigyoCode"] = $this->request->getData('kigyoCode');
        $data["shainCode"] = $this->request->getData('shainCode');
        $data["tenpoCode"] = $this->request->getData('tenpoCode');
        $data["nengappi"] = $this->request->getData('nengappi');
        $data["stampKubun"] = $this->request->getData('stampKubun');
        $data["stampTime"] = $this->request->getData('stampTime');
        $data["roundTime"] = $this->request->getData('roundTime');
        $data["count"] = $this->request->getData('count');

        $criteria = new PersonalCostCriteria($data);

        $requestData = $dao->UpdateShift($criteria);


        $resultMessage = $requestData;
        //返却形式をJSON指定
        $this->response->type('json');
        //結果返却
        $this->set(compact('resultCode', 'resultMessage'));

    }

    public function insertTimeRecorderDao()
    {
        $dao = new TimeRecorderDao($this);
        if ($dao) {
            $aaa = 0;
            $this->logger->debug('警告回避用：' . $aaa);
        }

    }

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
        //TODO: 考慮する必要あり！！！
        if ($this->baseDate === NULL) {
            //・決算日・月度フラグから起点日取得
            $dao = new MKigyoDao($this);
            $this->baseDate = $dao->selectBaseDateByKessanDay($this->getFCMode(), $this->getTenpoKubun());
        }
        return $this->baseDate;
    }
}
