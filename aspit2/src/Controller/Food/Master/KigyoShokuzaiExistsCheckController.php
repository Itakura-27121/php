<?php
/**
 * Aspit
 */
declare(strict_types=1);

namespace App\Controller\Food\Master;

//インポート
use App\Common\Enum\Food\FcMode;
use App\Common\Enum\Food\TenpoKubun;
use App\Common\Exception\AspitException;
use App\Common\Item\PagingItem;
use App\Common\Utility\DateTimeUtility;
use App\Controller\Food\BaseAspitFoodController;
use App\Controller\Food\BaseAspitMasterController;
use App\Controller\Food\Master\Dao\KigyoShokuzaiExistsCheckDao;
use Cake\Network\Exception\BadRequestException;


/**
 * 「登録状況確認」レイヤ共通部品のコントローラー。
 *
 * URL:/ASPIT_BASE/food/master/kigyo-shokuzai-exists-check/ と対応。
 *
 * @category Controller
 * @version  Rev 19.1.21  No.18_041 食材マスタ関連機能改修(s-715,s-756,s-798,s-797,s-802,s-847,s-859,s-873) 新規作成 by 松尾
 * @version  Rev 25.9.4  V2A9-1040 SVRの食材マスタ編集権限付与対応（s-1324）by 高柳
 */
class KigyoShokuzaiExistsCheckController extends BaseAspitMasterController
{
    /** 画面Revision。 */
    const REVISION = '25.9.4';
    /** 表示件数初期値。 */
    const PAGE_LIMIT_DEFAULT = 10;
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
    }


    /**
     * URL:/ASPIT_BASE/food/api/kigyo-shokuzai-exists-check/index はＮＧ。
     */
    public function index()
    {
        throw new BadRequestException();
    }

    /**
     * 初期表示処理。
     *
     * URL:/ASPIT_BASE/food/master/kigyo-shokuzai-exists-check/load-layer で呼ばれる。
     */
    public function loadLayer()
    {
        $this->logger->operation('「企業食材登録状況確認レイヤ」初期表示処理');
        $this->logger->debug('KigyoShokuzaiExistsCheckController->loadLayer：レイヤHTML読み込み処理' . var_export($this->request->getData(), TRUE));

        //・変数初期化処理
        $requestData = $this->request->getData()
            + [
                'pageLimit' => self::PAGE_LIMIT_DEFAULT,
            ];

        //・View変数の初期化
        $this->set(compact('requestData'));
    }

    /**
     * 明細表示処理。
     *
     * URL:/ASPIT_BASE/food/master/kigyo-shokuzai-exists-check/load-meisai で呼ばれる。
     */
    public function loadMeisai()
    {
        $this->logger->operation('「企業食材登録状況確認レイヤ」明細表示処理');
        $this->logger->debug('KigyoShokuzaiExistsCheckController->loadMeisai：明細表示処理' . var_export($this->request->getData(), TRUE));

        //・変数初期化処理
        $requestData = $this->request->getData()
            + [
                'pageLimit'             => self::PAGE_LIMIT_DEFAULT,
                'searchMethod'          => '0',
                'registeredVisibleFlag' => '0',
                'shokuzaiCodeFrom'      => '',
                'shokuzaiCodeTo'        => '',
                'shokuzaiCodeMulti'     => '',
                'fromOnlyFlag'          => '',
                'shokuzaiCodeMethod'    => '1',
                'shokuzaiCodeType'      => '0',
                'shokuzaiName'          => '',
                'shokuzaiNameMethod'    => '0',
                'kikaku'                => '',
                'kikakuMethod'          => '0',
                'limit'                 => '',
            ];
        //頭文字の設定有無
        $settingCapital = $requestData['settingCapital'] === '1';
        //ページネーション
        $pagingData = new PagingItem();
        if (!($requestData['limit'])) {
            //初回は１ページ目を表示
            $pagingData->limit = (int)$requestData['pageLimit'];
            $pagingData->page = 1;
        } else {
            //指定ページへのページネーション
            $pagingData->limit = (int)$requestData['limit'];
            $pagingData->page = (int)$requestData['page'];
        }
        $dao = new KigyoShokuzaiExistsCheckDao($this);
        try {
            //検索結果の取得
            $pagingData = $dao->selectShokuzaiData($requestData, $pagingData);
            //関連企業の存在有無
            $existsRelatedKigyo = !($requestData['fcmode'] === FcMode::SVR) && $dao->selectExistsRelatedKigyo();
            if ($pagingData->total > 0) {
                $resultCode = CODE_SUCCESSFUL;
            } else {
                $resultCode = CODE_NO_RECORD;
            }
        } catch (AspitException $e) {
            $this->logger->error('KigyoShokuzaiExistsCheckController->loadMeisai：データ取得処理エラー', $e);
            $resultCode = CODE_DB_ERROR;
        }

        //・View変数の初期化
        $this->set(compact('requestData', 'pagingData', 'settingCapital', 'existsRelatedKigyo', 'resultCode'));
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
            $this->baseDate = date_create_immutable('today')->format(DateTimeUtility::DATE);
        }
        return $this->baseDate;
    }
    //endregion
}
