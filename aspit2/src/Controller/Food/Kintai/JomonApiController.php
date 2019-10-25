<?php
/**
 * Aspit
 */
declare(strict_types=1);

namespace App\Controller\Food\Kintai;

//インポート
use App\Common\Dao\Food\MKigyoDao;
use App\Common\Enum\ConnectionNo;
use App\Common\Enum\Food\TenpoKubun;
use App\Common\Exception\AspitException;
use App\Controller\Food\BaseAspitKintaiController;
use App\Controller\Food\Kintai\Dao\JomonApiDao;
use App\Controller\Food\Kintai\Dao\TimeRecorderApiDao;
use Cake\Event\Event;

/**
 * ローカルﾀｲﾑﾚｺｰﾀﾞｰ用API（静紋処理）コントローラー。
 *
 * URL:/ASPIT_BASE/food/Kintai/jomonApi/ と対応
 *
 * @category Controller
 * @version  Rev 18.7.23 No.17_088 勤怠大改修PJ_2次（s-682） 新規作成 by 益田
 */
class JomonApiController extends BaseAspitKintaiController
{
    /** 画面Revision。 */
    const REVISION = '18.7.23';

    /** @var string FCMode。 */
    private $fcMode = NULL;
    /** @var string 閉店基点日。 */
    private $baseDate = "";

    /**
     * 共通で呼び出される初期処理
     */
    public function initialize()
    {
        //Aspit業務基盤コントローラーの初期処理を呼ぶ
        parent::initialize();
        //画面Revisionの設定
        $this->revision = self::REVISION;
        //画面利用可否チェック無効
        $this->AspitAuth->disableAuthorizeValidator();
        $this->AspitAuth->disableLogonValidator();
        $this->setRestrictedLogonKey('timeRecorderId');
    }

    /**
     * ComponentのbeforeFilter()の後、Componentのstartup()の前に呼ばれる処理。
     *
     * アクションが存在しない場合でも呼ばれる。
     *
     * @param Event $event イベントオブジェクト
     * @return null
     * @throws AspitException DBエラー発生時
     */
    public function beforeFilter(Event $event)
    {
        //・DB接続（勤怠DB接続）
        $this->connectDatabase(ConnectionNo::STANDARD);
        $this->connectDatabase(ConnectionNo::KINTAI);

        return null;
    }

    /**
     * XML出力
     *
     * @param array  $data       出力用データ配列
     * @param string $keyName    出力データキー
     * @param string $resultCode 結果コード
     */
    private function _responseXml(array $data, string $keyName, string $resultCode)
    {
        //XMLで返却する
        $this->viewBuilder()->setClassName('Xml');
        $this->set([
            'Code'       => $resultCode,
            'Detail'     => [],
            $keyName     => $data,
            'ServerTime' => date_create("now")->format("Y/m/d H:i:s"),
            '_serialize' => ['Code', 'Detail', $keyName, 'ServerTime'],
            '_rootNode'  => 'Result'
        ]);
    }

    /**
     * パスワード変更結果取得
     *
     * URL:/ASPIT_BASE/food/Kintai/jomonApi/getChangePassword で呼ばれる
     */
    public function getChangePassword()
    {
        $this->logger->debug('JomonApiController->getChangePassword：パスワード変更結果取得');

        $timeRecorderDao = new TimeRecorderApiDao($this);
        $request = $this->request->getData();
        $resultCode = "0";

        $result = [
            'BeforePassword' => $request["Password"],
            'AfterPassword'  => $timeRecorderDao->getMaskedEmployeePassword($request["Password"]),
        ];

        //XMLで返却する
        $this->_responseXml($result, 'ChangePassword', $resultCode);
    }

    /**
     * 従業員の静紋情報取得
     *
     * URL:/ASPIT_BASE/food/Kintai/timeRecorderApi/getEmployeeJomonData で呼ばれる
     */
    public function getEmployeeJomonData()
    {
        $this->logger->debug('TimeRecorderApiController->getEmployeeJomonData：従業員の静紋情報取得');

        $dao = new JomonApiDao($this);
        $request = $this->request->getData();
        $result = [];
        $resultCode = "0";
        try {
            $result = $dao->getEmployeeJomonDataResultXml($request);
        } catch (AspitException $e) {
            $this->logger->error('TimeRecorderApiController->getEmployeeJomonData：エラー ：' . strval($e));
            $resultCode = "99";
            echo $e;
        } finally {
            //XMLで返却する
            $this->_responseXml($result, 'List', $resultCode);
        }
    }

    /**
     * 従業員の表示情報取得
     *
     * URL:/ASPIT_BASE/food/Kintai/timeRecorderApi/getEmployeeData で呼ばれる
     */
    public function getEmployeeData()
    {
        $this->logger->debug('TimeRecorderApiController->getEmployeeData：従業員の表示情報取得');

        $dao = new JomonApiDao($this);
        $request = $this->request->getData();
        $result = [];
        $resultCode = "0";
        try {
            $result = $dao->getEmployeeDataResultXml($request);
        } catch (AspitException $e) {
            $this->logger->error('TimeRecorderApiController->getEmployeeData：エラー ：' . strval($e));
            $resultCode = "99";
            echo $e;
        } finally {
            //XMLで返却する
            $this->_responseXml($result, 'SelectMShainName', $resultCode);
        }
    }

    /**
     * 静紋マスタ情報登録結果取得
     *
     * URL:/ASPIT_BASE/food/Kintai/timeRecorderApi/getSaveMJomonResult で呼ばれる
     */
    public function getSaveMJomonResult()
    {
        $this->logger->debug('TimeRecorderApiController->getSaveMJomonResult：静紋マスタ情報登録結果取得');

        $dao = new JomonApiDao($this);
        $request = $this->request->getData();
        $result = [];
        $resultCode = "0";
        try {
            $result = $dao->getSaveMJomonResultXml($request);
        } catch (AspitException $e) {
            $this->logger->error('TimeRecorderApiController->getSaveMJomonResult：エラー ：' . strval($e));
            $resultCode = "99";
            echo $e;
        } finally {
            //XMLで返却する
            $this->_responseXml($result, 'SaveMJomon', $resultCode);
        }
    }

    //↓以下の各画面で個別に実装が必要なメソッド

    /**
     * FCModeの返却。
     *
     * @return string FCMode。
     * @see \App\Controller\Food\BaseAspitFoodController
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
     * @see \App\Controller\Food\BaseAspitFoodController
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
     * @see \App\Controller\Food\BaseAspitFoodController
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
