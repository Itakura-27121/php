<?php
/**
 * Aspit
 */
declare(strict_types=1);

namespace App\Controller\Food\Kintai;

//インポート
use App\Common\Enum\Food\TenpoKubun;
use App\Common\Utility\DateTimeUtility;
use App\Controller\Food\BaseAspitFoodController;
use Cake\Network\Exception\InvalidCsrfTokenException;


/**
 * 「勤務中従業員照会」画面の業務画面コントローラー。
 * ※ローカルﾀｲﾑﾚｺｰﾀﾞｰから呼び出すための踏み台
 *
 * URL:/ASPIT_BASE/food/kintai/tbr241/ と対応。
 *
 * @category Controller
 * @version  Rev 18.11.21 No.17_088 勤怠大改修PJ_2次 新規作成 by 益田
 */
class Tbr241Controller extends Tbr240Controller
{
    /** 画面Revision。 */
    const REVISION = '18.11.21';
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
     * URL:/ASPIT_BASE/food/kintai/tbr24/index で呼ばれる。
     */
    public function index()
    {
        $this->logger->debug('「勤務中従業員照会」画面初期表示（ローカルタイムレコーダーからアクセス）');
        $this->logger->debug('Tbr241Controller->index');
        if (!$this->request->is("POST")) {
            // 例外エラー
            $this->logger->debug('POSTのみアクセス可能');
            throw new InvalidCsrfTokenException ("アクセス許可がありません");
        }
        $data = $this->request->getData();

        // リダイレクト先へPOSTの内容を引き継ぐ
        $this->logger->debug('Tbr241Controller->index:saveSessionCache');
        $this->saveSessionCache("localTimeRecorderParam", $data);

        // 勤務中従業員照会へリダイレクト
        $this->logger->debug('Tbr241Controller->index:redirect');
        $this->redirect($data["redirectUrl"], 302, false);
    }

    /**
     * 明細表示処理。
     *
     * URL:/ASPIT_BASE/food/kintai/tbr24/loadView02 で呼ばれる。
     */
    public function loadView02()
    {
        $this->logger->operation('明細表示処理');
        $this->logger->debug('Tbr241Controller->loadView02：明細表示処理：' . var_export($this->request->getData(), TRUE));

        // 例外エラーとする
        $this->logger->operation('アクセス禁止のためエラーとする');
        throw new InvalidCsrfTokenException ("アクセス許可がありません");
    }

    /**
     * 帳票待ち合わせ処理。
     *
     * URL:/ASPIT_BASE/food/kintai/tbr241/wait-pdf で呼ばれる。
     */
    public function waitPdf()
    {
        $this->logger->operation('帳票待ち合わせ処理');
        $this->logger->debug('Tbr241Controller->waitPdf：帳票待ち合わせ処理：' . var_export($this->request->getData(), TRUE));

        // 例外エラーとする
        $this->logger->operation('アクセス禁止のためエラーとする');
        throw new InvalidCsrfTokenException ("アクセス許可がありません");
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
