<?php
/**
 * Aspit
 */
declare(strict_types=1);

namespace App\Controller\Food\Koguchi;

//インポート
use App\Common\Enum\Food\TenpoKubun;
use App\Common\Exception\AspitDatabaseException;
use App\Common\Exception\AspitException;
use App\Common\Item\PagingItem;
use App\Common\Utility\DateTimeUtility;
use App\Controller\Food\BaseAspitFoodController;
use App\Controller\Food\BaseAspitKoguchiController;
use App\Controller\Food\Koguchi\Dao\Tff220Dao;
use Cake\Event\Event;
use Cake\Http\Response;


/**
 * 「売上予算シミュレータ」画面の業務画面コントローラー。
 *
 * URL:/ASPIT_BASE/food/koguchi/tff220/ と対応。
 *
 * TODO: ・「CTPファイル＆CSSファイルだけを修正し、CTPファイルに書いたダミー値で見た目だけ作成」→チェックイン
 * TODO: ・「CTPファイル＆CSSファイル＆JSファイル」だけを修正し、見た目の動きを作成＆修正」→チェックイン
 * TODO: ・「CTPファイル＆Controller」だけを修正し、CTPファイルに書いたダミー値をController側へ引っ越し＆簡単なController処理を実装→チェックイン
 * TODO: ・「JSファイル＆Controller」だけを修正し、JSファイルとControllerの入出力を定義→チェックイン
 * TODO: ・「Controller＆Dao」を修正し、ＤＢ呼び出しの入出力を作成（※ＳＱＬはまだ書かずダミー処理とする）→チェックイン
 * TODO: ・Daoを修正し、ＳＱＬを実装→チェックイン
 * TODO: ・何かしら実装漏れやミスがあるはずなので修正
 * TODO: ※プログラム内の画面数が多い場合は、一度に実装せずに上記の流れを複数回繰り返すこと
 *
 * TODO: ソースコードのルールについて
 * TODO: ・チェックイン前にインポートの整理（Ctrl + Alt + O）とコードフォーマット（Ctrl + Alt + L）を行ってください。
 * TODO: ※テンプレートのコントローラーのインポートはちょっと多めなので、通常はインポートの整理をやらないと警告が出ると思います。
 * TODO: ・ローカル変数・パラメータ変数・functionはキャメルケース（複合語の先頭を小文字にする記法）で命名してください。
 * TODO: ・定数はスネークケース（複合語の単語の間をアンダースコア「_」で区切る記法）で命名してください。
 * TODO: ・Controllerのアクションメソッドは、「＠throws」禁止。privateメソッド等では可。
 *
 * TODO: コメントについて
 * TODO: ・説明コメントは必ず記載すること。特に関数の説明コメントの「引数」「戻り値」「例外」はある場合は必須（無い場合は書かない）
 * TODO: ・プログラム中のコメントはほどほどに書くこと。何をやっているか（What）の直訳ではなく、何のためにやるのか（Why）を心がけること。
 * TODO: ・コメントで『嘘』は書かない事。コピペした場合やプログラム実装の修正後に、コメントの修正漏れがありがち。
 * TODO: ・製造途中での「TODO」の活用を推奨。そして、製造完了時には無くなっていること。
 *
 * @category Controller
 * @version  Rev 20.1.7   No.19_016 売上予算シミュレーションの開発 新規作成 by 松尾
 */
class Tff220Controller extends BaseAspitKoguchiController
{
    //region 定数
    /** 画面Revision。 */
    const REVISION = '20.1.7';
    /** 表示件数初期値。 */
    const PAGE_LIMIT_DEFAULT = 10;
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
        $this->AspitAuth->disableTablet();
        $this->AspitAuth->disableSmartphone();
        if ($this->isPopupRequest()) {
            $this->setIsPopup();
        }
    }

    /**
     * 検索条件画面初期表示。
     *
     * URL:/ASPIT_BASE/food/koguchi/tff220/index で呼ばれる。
     */
    public function index()
    {
        //TODO: 各プログラムではテンプレートの処理の残骸が残らないようにしてください。
        $this->logger->operation('検索条件画面初期表示');
        $this->logger->debug('Tff220Controller->index：検索条件画面初期表示');

        try {
            //・業務基盤コントローラーの初期表示用処理を呼ぶ
            //（業務基盤変数初期化・AspitFoodViewとaspit_foodレイアウトの指定）
            parent::initializeForIndexPage(6005, 0);

            //・変数初期化処理
            //TODO: 必要に応じて、$this->request からの入力受け取りなど
            $dao = new Tff220Dao($this);
            $searchFormData = [
                'pageLimit' => self::PAGE_LIMIT_DEFAULT,
            ];

            //・必須マスタ存在チェック
            //TODO: 店舗セレクトがある場合に店舗リストの存在チェックなど
            $criteria = ['fcmode' => $this->getFCMode(), 'tenpoKubun' => $this->getTenpoKubun(), 'baseDate' => $this->getBaseDate()];
            if (!$this->isTenpo()) {
                //-->店舗リストの存在チェック
                if (!$dao->selectExistTenpoList($criteria)) {
                    $this->viewBuilder()->setTemplate('error');
                    $this->set('resultMessage', $this->getMessage(CODE_MASTER_IS_NOT_REGISTERED, '店舗'));
                    return;
                }
            }

            //・設定リストの取得
            //TODO: 画面表示に必要な情報の取得など必要に応じて
            $settingList = $dao->selectSettingList();

            //・画面JavaScriptの変数初期化用配列への追加
            //TODO: URL以外に文字列や数値など必要に応じて
            $this->addJsUrlParameter('URL_LOAD_MEISAI', 'tff220', 'loadMeisai');
            $this->addJsUrlParameter('URL_UPDATE_SIMULATOR_DATA', 'tff220', 'updateSimulatorData');
            $this->addJsUrlParameter('URL_DELETE_SIMULATOR_WORK_DATA', 'tff220', 'deleteSimulatorWorkData');
            $this->addJsUrlParameter('URL_UPDATE_YOSAN', 'tff220', 'updateYosan');

            $this->addJsNumberParameter('minAmount', $settingList['数量最小値']);
            $this->addJsNumberParameter('maxAmount', $settingList['数量最大値']);

            //・画面固有View変数の初期化
            //TODO: index.ctpに渡す値を指定
            $this->set(compact('searchFormData', 'settingList'));
        } catch (AspitException $e) {
            $this->logger->error('Tff220Controller->index：検索条件画面初期表示エラー', $e);
            $this->viewBuilder()->setTemplate('error');
            $this->set('resultMessage', $this->getMessage($e->getCode()));
        }
    }

    /**
     * 明細画面HTML読み込み処理。
     *
     * URL:/ASPIT_BASE/food/koguchi/tff220/loadMeisai で呼ばれる。
     */
    public function loadMeisai()
    {
        //TODO: 各プログラムではテンプレートの処理の残骸が残らないようにしてください。
        $this->logger->operation('明細画面HTML読み込み処理');
        $this->logger->debug('Tff220Controller->loadMeisai：明細画面HTML読み込み処理' . var_export($this->request->getData(), TRUE));

        //・変数初期化処理
        //TODO: 必要に応じて、$this->request からの入力受け取りなど
        //TODO: リクエストデータにキーが来たり来なかったりすることがある場合は、デフォルト値を追加設定すると良い。
        $requestData = $this->request->getData();
        $requestData += [
            'createDateTime' => '',
            'protoName'      => '',
        ];
        $dao = new Tff220Dao($this);
        $pagingData = new PagingItem();
        $createDateTime = $requestData['createDateTime'];

        try {
            if ($createDateTime === '') {
                $createDateTime = date_create_immutable('now')->format(DateTimeUtility::DATE_TIME);
                $requestData['createDateTime'] = $createDateTime;

                //・ワークデータを登録
                $this->logger->debug('Tff220Controller->loadMeisai：[WZ_PHPプロトタイプ用]ワークデータ登録');
                $dao->insertWorkTable($createDateTime, $requestData);

                //・初回は１ページ目を表示
                $pagingData->limit = (int)$requestData['pageLimit'];
                $pagingData->page = 1;
            } else {
                //・ワークデータ更新
                $this->logger->debug('Tff220Controller->loadMeisai：[WZ_PHPプロトタイプ用]ワークデータ更新');
                $dao->updateWorkByRequestData($createDateTime, $requestData);

                //・指定ページへのページネーション
                $pagingData->limit = (int)$requestData['limit'];
                $pagingData->page = (int)$requestData['page'];
            }

            //・ワークデータのレコードを取得
            $this->logger->debug('Tff220Controller->loadMeisai：[WZ_PHPプロトタイプ用]ワークデータのレコードを取得');
            $pagingData = $dao->selectSearchMeisai($createDateTime, $pagingData);
            if ($pagingData->total === 0) {
                $resultCode = CODE_NO_RECORD;
            } else {
                $resultCode = CODE_SUCCESSFUL;
            }
        } catch (AspitDatabaseException $e) {
            $this->logger->error('Tff220Controller->loadMeisai：ワーク操作処理エラー', $e);
            $resultCode = $e->isSystemRetryPossible() ? CODE_SQL_TIMEOUT : CODE_DB_ERROR;
        }

        //・画面固有View変数の初期化
        //TODO: CTPファイルの処理に渡す値を指定
        $this->set(compact('resultCode', 'requestData', 'pagingData'));
    }

    /**
     * シミュレータ結果更新処理。
     *
     * URL:/ASPIT_BASE/food/koguchi/tff220/updateSimulatorData で呼ばれる。
     */
    public function updateSimulatorData()
    {
        //TODO: 各プログラムではテンプレートの処理の残骸が残らないようにしてください。
        $this->logger->operation('シミュレータ結果更新処理');
        $this->logger->debug('Tff220Controller->updateSimulatorData：シミュレータ結果更新処理' . var_export($this->request->getData(), TRUE));

        //・変数初期化処理
        //TODO: 必要に応じて、$this->request からの入力受け取りなど
        $requestData = $this->request->getData();
        $dao = new Tff220Dao($this);
        $createDateTime = $requestData['createDateTime'];

        //・更新処理
        //TODO: 業務要件に応じて実装してください。
        try {
            //・ワークデータ更新
            $this->logger->debug('Tff220Controller->updateSimulatorData：[WZ_PHPプロトタイプ用]ワークデータ更新');
            $dao->updateWorkByRequestData($createDateTime, $requestData);

            //・トランザクションテーブルの更新
            //TODO: transaction()内がトランザクション処理となり、正常時は自動的にコミットされます。AspitException時はロールバックされます。
            //TODO: transaction()に渡すfunction()に渡した引数は値渡しなので、結果がほしい場合はreturnしてください。
            $rowCount = $this->transaction(function () use ($dao, $createDateTime) {
                $updateDateTime = date_create_immutable('now')->format(DateTimeUtility::DATE_TIME);
                return $dao->updateRecords($createDateTime, $updateDateTime);
            }, $dao->getConnectionNo());

            if ($rowCount > 0) {
                $this->logger->debug('Tff220Controller->updateSimulatorData：シミュレータ結果更新処理成功');
                $resultCode = CODE_SUCCESSFUL;
                $resultMessage = $this->getMessage(CODE_UPDATE_SUCCESSFUL);
            } else {
                $this->logger->debug('Tff220Controller->updateSimulatorData：更新対象データ無し');
                $resultCode = CODE_UPDATE_NO_RECORD;
                $resultMessage = $this->getMessage(CODE_UPDATE_NO_RECORD);
            }
        } catch (AspitException $e) {
            $this->logger->error('Tff220Controller->updateSimulatorData：シミュレータ結果更新処理エラー', $e);
            $resultCode = $e->getCode();
            $resultMessage = $e->getMessage();
        }

        //・JSON形式で結果返却
        $this->response->type('json');
        $this->set(compact('resultCode', 'resultMessage'));
    }

    /**
     * シミュレータ結果ワーク削除処理。
     *
     * URL:/ASPIT_BASE/food/koguchi/tff220/deleteSimulatorWorkData で呼ばれる。
     */
    public function deleteSimulatorWorkData()
    {
        //TODO: 各プログラムではテンプレートの処理の残骸が残らないようにしてください。
        $this->logger->operation('削除処理');
        $this->logger->debug('Tff220Controller->deleteSimulatorWorkData：削除処理' . var_export($this->request->getData(), TRUE));

        //・変数初期化処理
        //TODO: $this->request からの入力受け取りなど
        $dao = new Tff220Dao($this);

        //・削除処理
        //TODO: 業務要件に応じて実装してください。
        try {
            //TODO: transaction()内がトランザクション処理となり、正常時は自動的にコミットされます。AspitException時はロールバックされます。
            //TODO: transaction()に渡すfunction()に渡した引数は値渡しなので、結果がほしい場合はreturnしてください。
            $this->transaction(function () use ($dao) {
                return $dao->delete();
            }, $dao->getConnectionNo());
            //削除成功
            $resultCode = CODE_SUCCESSFUL;
            $resultMessage = $this->getMessage(CODE_DELETE_SUCCESSFUL);
        } catch (AspitException $e) {
            $resultCode = $e->getCode();
            $resultMessage = $e->getMessage();
            $this->logger->error('Tff220Controller->deleteSimulatorWorkData：削除処理', $e);
        }

        //返却形式をJSON指定
        $this->response->type('json');
        //結果返却
        $this->set(compact('resultCode', 'resultMessage'));
    }

    /**
     * 予算確定処理。
     *
     * URL:/ASPIT_BASE/food/koguchi/tff220/updateYosan で呼ばれる。
     */
    public function updateYosan()
    {
        //TODO: 各プログラムではテンプレートの処理の残骸が残らないようにしてください。
        $this->logger->operation('予算確定処理');
        $this->logger->debug('Tff220Controller->updateYosan：予算確定処理' . var_export($this->request->getData(), TRUE));

        //・変数初期化処理
        //TODO: 必要に応じて、$this->request からの入力受け取りなど
        $requestData = $this->request->getData();
        $dao = new Tff220Dao($this);
        $createDateTime = $requestData['createDateTime'];

        //・更新処理
        //TODO: 業務要件に応じて実装してください。
        try {
            //・ワークデータ更新
            $this->logger->debug('Tff220Controller->updateYosan：[WZ_PHPプロトタイプ用]ワークデータ更新');
            $dao->updateWorkByRequestData($createDateTime, $requestData);

            //・トランザクションテーブルの更新
            //TODO: transaction()内がトランザクション処理となり、正常時は自動的にコミットされます。AspitException時はロールバックされます。
            //TODO: transaction()に渡すfunction()に渡した引数は値渡しなので、結果がほしい場合はreturnしてください。
            $rowCount = $this->transaction(function () use ($dao, $createDateTime) {
                $updateDateTime = date_create_immutable('now')->format(DateTimeUtility::DATE_TIME);
                return $dao->updateRecords($createDateTime, $updateDateTime);
            }, $dao->getConnectionNo());

            if ($rowCount > 0) {
                $this->logger->debug('Tff220Controller->updateYosan：予算確定処理成功');
                $resultCode = CODE_SUCCESSFUL;
                $resultMessage = $this->getMessage(CODE_UPDATE_SUCCESSFUL);
            } else {
                $this->logger->debug('Tff220Controller->updateYosan：更新対象データ無し');
                $resultCode = CODE_UPDATE_NO_RECORD;
                $resultMessage = $this->getMessage(CODE_UPDATE_NO_RECORD);
            }
        } catch (AspitException $e) {
            $this->logger->error('Tff220Controller->updateYosan：予算確定処理エラー', $e);
            $resultCode = $e->getCode();
            $resultMessage = $e->getMessage();
        }

        //・JSON形式で結果返却
        $this->response->type('json');
        $this->set(compact('resultCode', 'resultMessage'));
    }


    /**
     * コントローラーのアクションロジックの後、ビューが描画される前に発動する Controller.beforeRender イベント中に呼ばれる。
     *
     * @param Event $event The beforeRender event.
     * @return Response|null
     */
    public function beforeRender(Event $event)
    {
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
            //TODO: 企業ユーザログオンの場合、決算日を元に閉店基点日を求める以下のような実装も定番
            //$dao = new MKigyoDao($this);
            //try {
            //    $this->baseDate = $dao->selectBaseDateByKessanDay($this->getFCMode(), $this->getTenpoKubun());
            //} catch (AspitException $e) {
            //    $this->baseDate = '';
            //}
        }
        return $this->baseDate;
    }
    //endregion
}
