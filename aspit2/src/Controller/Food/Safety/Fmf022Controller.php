<?php
/**
 * Aspit
 */
declare(strict_types=1);

namespace App\Controller\Food\Safety;

//インポート
use App\Common\Enum\Food\KigyoTenpoSelection;
use App\Common\Enum\Food\TenpoKubun;
use App\Common\Exception\AspitException;
use App\Common\Utility\DateTimeUtility;
use App\Controller\Food\BaseAspitFoodController;
use App\Controller\Food\BaseAspitSafetyController;
use App\Controller\Food\Safety\Dao\Fmf022Dao;
use Cake\Event\Event;
use Cake\Http\Response;


/**
 * 「入力不備一覧（商品情報登録）」画面の業務画面コントローラー。
 *
 * URL:/ASPIT_BASE/food/safety/fmf022/ と対応。
 *
 * @category Controller
 * @version  Rev 23.9.19  V2A9-98 食の安心情報サービス　リニューアル（s-1162） 新規作成 by 川村
 * @version  Rev 23.9.19  V2A9-98 食の安心情報サービス　リニューアル（s-1162） 新規作成 by 吉村
 */
class Fmf022Controller extends BaseAspitSafetyController
{
    //region 定数
    /** 画面Revision。 */
    const REVISION = '23.9.19';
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
        $this->AspitAuth->disableAuthorizeValidator();
        $this->setIsPopup();
    }


    /**
     * ポップアップ画面初期表示。
     *
     * URL:/ASPIT_BASE/food/safety/fmf022/index で呼ばれる。
     */
    public function index()
    {
        $this->logger->operation('ポップアップ画面初期表示');
        $this->logger->debug('Fmf022Controller->index：ポップアップ画面初期表示');

        try {
            //・業務基盤コントローラーの初期表示用処理を呼ぶ
            //（業務基盤変数初期化・AspitFoodViewとaspit_foodレイアウトの指定）
            parent::initializeForIndexPage(22010, 2);

            //・変数初期化処理
            $dao = new Fmf022Dao($this);
            $createDateTime = $this->request->getData('createDateTime', '');
            if (empty($createDateTime)) {
                $this->viewBuilder()->setTemplate('error');
                $this->set('resultMessage', $this->getMessage(CODE_NO_RECORD));
                return;
            }

            //エラー警告区分取得
            $errorKubun = $dao->selectErrorKubun($createDateTime);
            if ($errorKubun === 2) {
                $this->viewBuilder()->setTemplate('error');
                $this->set('resultMessage', $this->getMessage(CODE_NO_RECORD));
                return;
            }
            //入力不備データリスト取得
            $errorDataList = $dao->selectErrorDataList($createDateTime, $errorKubun);

            if ($errorKubun === 0) {
                $this->browserTitle .= '（登録エラー）';
            } elseif ($errorKubun === 1) {
                $this->browserTitle .= '（警告）';
            }

            //・画面固有View変数の初期化
            $this->set(compact('errorKubun', 'errorDataList'));
        } catch (AspitException $e) {
            $this->logger->error('Fmf022Controller->index：ポップアップ画面初期表示エラー', $e);
            $this->viewBuilder()->setTemplate('error');
            $this->set('resultMessage', $this->getMessage($e->getCode()));
        }
    }

    /**
     * コントローラーのアクションロジックの後、ビューが描画される前に発動する Controller.beforeRender イベント中に呼ばれる。
     *
     * @param Event $event The beforeRender event.
     * @return Response|null
     */
    public function beforeRender(Event $event): ?Response
    {
        //・BaseAspitFoodController.phpの処理を呼ぶ
        return parent::beforeRender($event);
    }

    //region 画面の仕様に合わせて実装が必要な３～４メソッド

    /**
     * 企業店舗選択の返却。
     *
     * ※[M_企業選択]を参照。
     *
     * @return string 企業店舗選択。
     * @see BaseAspitFoodController
     */
    public function getKigyoTenpo(): string
    {
        return KigyoTenpoSelection::KIGYO_SELECTION;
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
