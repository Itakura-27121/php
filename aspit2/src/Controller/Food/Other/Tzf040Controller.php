<?php
/**
 * Aspit
 */
declare(strict_types=1);

namespace App\Controller\Food\Other;

//インポート
use App\Common\Enum\Food\FcMode;
use App\Common\Enum\Food\TenpoKubun;
use App\Common\Exception\AspitException;
use App\Common\Utility\DateTimeUtility;
use App\Controller\Food\BaseAspitFoodController;
use App\Controller\Food\BaseAspitOtherController;
use Cake\Event\Event;
use Cake\Http\Response;


/**
 * 「アスピット利用規約画面」画面の業務画面コントローラー。
 *
 * URL:/ASPIT_BASE/food/other/tzf040/ と対応。
 *
 * @category Controller
 * @version  Rev 24.2.13  V2A9-965 食の安心情報サービス　メーカー無償化に伴うASPIT利用開始時の規約表示機能（s-1292） 新規作成 by 森口
 */
class Tzf040Controller extends BaseAspitOtherController
{
    //region 定数
    /** 画面Revision。 */
    const REVISION = '24.2.13';
    //endregion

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
        if ($this->isPopupRequest()) {
            $this->setIsPopup();
        }
    }


    /**
     * アスピット利用規約画面初期表示。
     *
     * URL:/ASPIT_BASE/food/other/tzf040/index で呼ばれる。
     */
    public function index()
    {
        $this->logger->operation('アスピット利用規約画面初期表示');
        $this->logger->debug('Tzf040Controller->index：アスピット利用規約画面初期表示');

        try {
            //・業務基盤コントローラーの初期表示用処理を呼ぶ
            //（業務基盤変数初期化・AspitFoodViewとaspit_foodレイアウトの指定）
            parent::initializeForIndexPage(21002, 0);

        } catch (AspitException $e) {
            $this->logger->error('Tzf040Controller->index：アスピット利用規約画面初期表示エラー', $e);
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
        return FcMode::NORMAL;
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
