<?php
/**
 * Aspit
 */
declare(strict_types=1);

namespace App\Controller\Food\Xxx01sample;

//インポート
use App\Common\Dao\Food\MKigyoDao;
use App\Common\Enum\Food\CodeMethod;
use App\Common\Enum\Food\FcMode;
use App\Common\Enum\Food\TenpoKubun;
use App\Common\Exception\AspitException;
use App\Common\Utility\DateTimeUtility;
use App\Controller\Food\Api\Dao\SelectboxKigyoDao;
use App\Controller\Food\Api\Dao\SelectboxTenpoDao;
use App\Controller\Food\BaseAspitFoodController;
use App\Controller\Food\BaseAspitXxx01sampleController;
use Cake\Event\Event;
use Cake\Http\Response;


/**
 * 「プロトタイプ＋タブ」画面の業務画面コントローラー。
 *
 * URL:/ASPIT_BASE/food/xxx01sample/protoTab/ と対応。
 *
 * @category Controller
 * @version  {History}
 */
class ProtoTabController extends BaseAspitXxx01sampleController
{
    /** 画面Revision。 */
    const REVISION = '{Revision}';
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
    }

    /**
     * 初期表示処理。
     *
     * URL:/ASPIT_BASE/food/xxx01sample/protoTab/index で呼ばれる。
     *
     * @throws AspitException DBエラー発生時
     */
    public function index()
    {
        $this->logger->debug('「プロトタイプ＋タブ」画面初期表示');
        $this->logger->debug('ProtoTabController->index：検索画面');
        if ($this->isEdge()) {
            $this->logger->debug('Edgeでのアクセスの模様');
        }
        //・業務基盤コントローラーの初期表示用処理を呼ぶ
        //（業務基盤変数初期化・AspitFoodViewとaspit_foodレイアウトの指定）
        parent::initializeForIndexPage(99999, 0);
        //・タイトルを上書き・・・
        $this->mainTitle = 'プロトタイプ＋タブ';
        $this->subTitle = '検索部でタブを表示するサンプルです';

        //・変数初期化処理
        $minYear = date_create_immutable('today')->modify('-2 year')->format('Y');
        $maxYear = date_create_immutable('today')->modify('+1 year')->format('Y');
        $now = date_create('now');

        $searchFormData = [
            'protoCodeFrom'     => '',
            'protoCodeTo'       => '',
            'protoCodeList'     => '',
            'protoCodeMethod'   => CodeMethod::VALUE,
            'protoName'         => '',
            'protoAmount'       => 0,
            'rangeOfUpdateDate' => 0,
            'updateDateFrom'    => '',
            'updateDateTo'      => $now->format(DateTimeUtility::DATE),
            'rangeDateFrom'     => $now->format(DateTimeUtility::DATE),
            'rangeDateDays'     => $now->format('t'),
            'pageLimit'         => self::PAGE_LIMIT_DEFAULT,
        ];
        //・決算日・月度フラグから起点日取得
        $kigyoDao = new MKigyoDao($this);
        $this->baseDate = $kigyoDao->selectBaseDateByKessanDay($this->getFCMode(), $this->getTenpoKubun());


        //・必須マスタ存在チェック
        $criteria = ['fcmode' => $this->getFCMode(), 'tenpoKubun' => $this->getTenpoKubun(), 'baseDate' => $this->getBaseDate()];
        if ($this->getFCMode() == FcMode::FC_SEE || $this->getFCMode() == FcMode::FC_SER) {
            //-->企業リストの存在チェック
            $selectboxKigyoDao = new SelectboxKigyoDao($this);
            if (!$selectboxKigyoDao->selectExistList($criteria)) {
                $this->viewBuilder()->setTemplate('error');
                $this->set('resultMessage', $this->getMessage(CODE_MASTER_IS_NOT_REGISTERED, '企業'));
                return;
            }
        }
        //-->店舗リストの存在チェック
        $selectboxTenpoDao = new SelectboxTenpoDao($this);
        if (!$selectboxTenpoDao->selectExistList($criteria)) {
            $this->viewBuilder()->setTemplate('error');
            $this->set('resultMessage', $this->getMessage(CODE_MASTER_IS_NOT_REGISTERED, '店舗'));
            return;
        }


        //・画面JavaScriptの変数初期化用配列への追加
        $this->addJsNumberParameter('MIN_YEAR', $minYear);
        $this->addJsNumberParameter('MAX_YEAR', $maxYear);
        //・画面固有View変数の初期化
        $this->set(compact('minYear', 'maxYear', 'searchFormData'));
    }

    /**
     * コントローラーのアクションロジックの後、ビューが描画される前に発動する Controller.beforeRender イベント中に呼ばれる。
     *
     * @param Event $event The beforeRender event.
     * @return Response|null
     */
    public function beforeRender(Event $event)
    {
        //・テーマを指定
        if ($this->isSmartphone()) {
            $this->viewTheme = 'Smartphone';
        }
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
