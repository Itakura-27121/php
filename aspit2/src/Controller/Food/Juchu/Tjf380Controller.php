<?php
/**
 * Aspit
 */
declare(strict_types=1);

namespace App\Controller\Food\Juchu;

// インポート
use App\Common\Enum\Device;
use App\Common\Enum\Food\FcMode;
use App\Common\Enum\Food\TenpoKubun;
use App\Common\Enum\UserType;
use App\Common\Exception\AspitException;
use App\Common\Exception\AspitNoRecordException;
use App\Controller\Food\BaseAspitJuchuController;
use App\Controller\Food\Juchu\Dao\Tjf380Dao;

/**
 * 「発注締状況一覧」画面の業務画面コントローラー。
 *
 * URL:/ASPIT_BASE/food/juchu/tjf380/ と対応。
 *
 * @category Controller
 * @version  Rev 17.12.19 No.17_075  発注締状況表示機能の改修(s-796) 新規作成 by 吉村み
 */
class Tjf380Controller extends BaseAspitJuchuController
{
    /** 画面Revision。 */
    const REVISION = '17.12.19';

    /**
     * 共通で呼び出される初期処理。
     */
    public function initialize()
    {
        //Aspit業務基盤コントローラーの初期処理を呼ぶ
        parent::initialize();
        //画面Revisionの設定
        $this->revision = self::REVISION;
        //ログオンなし利用かどうか判定
        $isAutoSession = false;
        if ($this->request->is('get')) {
            if ($this->request->getQuery('hidAuto') === '1') {
                $isAutoSession = true;
            }
        } elseif ($this->request->is('post')) {
            if ($this->request->getData('hidAuto') === '1') {
                $isAutoSession = true;
            }
        }
        if ($isAutoSession) {
            //セッションチェック不要
            $this->AspitAuth->disableLogonValidator();
        }
        //利用ユーザチェックは不要
        $this->AspitAuth->disableAuthorizeValidator();
    }

    /**
     * 初期表示処理。
     *
     * URL:/ASPIT_BASE/food/juchu/tjf380/index で呼ばれる。
     *
     * @throws AspitException DBエラー発生時
     */
    public function index()
    {
        $this->logger->debug('発注締状況一覧画面初期表示');
        $this->logger->debug('Tjf380Controller->index：検索画面');
        // ログオンなし利用かどうか判定
        $isAutoSession = false;
        if ($this->request->getQuery('hidAuto') === '1') {
            $isAutoSession = true;
            // デバイスは常にPC扱いにする
            $session = $this->request->session();
            if (!$session->started()) {
                $session->start();
            }
            $aspitSession = $this->getAspitSession();
            $aspitSession->setDeviceNumber((string)Device::PC);
        }
        //・業務基盤コントローラーの初期表示用処理を呼ぶ
        //（業務基盤変数初期化・AspitFoodViewとaspit_foodレイアウトの指定）
        parent::initializeForIndexPage(10011, 0);

        if (!$isAutoSession) {
            // 管理者以外のユーザの場合、メッセージ部に表示して終了
            if ($this->getAspitSession()->workUserType() !== UserType::ASPIT) {
                $this->viewBuilder()->setTemplate('error');
                $this->set('resultMessage', '当画面は利用できません。');
                return;
            }
        }
        // 現在日時の文字列を取得
        $currentDate = date_create('now')->format('Y/m/d');
        $searchFormData = [
            'minYear'       => date_create($currentDate)->modify('-1 year')->format('Y'),
            'maxYear'       => date_create($currentDate)->format('Y'),
            'rangeDateFrom' => date_create($currentDate)->modify('-8 day')->format('Y/m/d'),
            'rangeDateTo'   => $currentDate,
        ];
        //・画面JavaScriptの変数初期化用配列への追加
        $this->addJsUrlParameter('URL_LOAD_VIEW02', 'tjf380', 'loadView02');
        $this->addJsNumberParameter('MIN_YEAR', $searchFormData['minYear']);
        $this->addJsNumberParameter('MAX_YEAR', $searchFormData['maxYear']);
        //・画面固有View変数の初期化
        $this->set(compact('searchFormData', 'isAutoSession'));
    }

    /**
     * 明細表示処理。
     *
     * URL:/ASPIT_BASE/food/juchu/tjf380/loadView02 で呼ばれる。
     *
     */
    public function loadView02()
    {
        $this->logger->operation('明細表示処理');
        $this->logger->debug('Tjf380Controller->loadView02：明細表示処理：' . var_export($this->request->getData(), TRUE));
        $meisaiFormData = $this->request->getData();
        $resultCode = CODE_SUCCESSFUL;
        $resultMessage = '';

        // 検索条件の日付範囲かつチェックされた曜日の日付の締監視データを取得する
        $dao = new Tjf380Dao($this);
        $tempDate = date_create($meisaiFormData['rangeDateTo']);
        $rangeDateFrom = date_create($meisaiFormData['rangeDateFrom']);
        $hacchuShimeDataList = [];
        try {
            while ($rangeDateFrom <= $tempDate) {
                // $tempDateの曜日を取得
                $tempWeekday = $tempDate->format('w');
                // $tempWeekdayはチェックされた曜日か判断する
                if ($meisaiFormData['weekdayCheckbox-' . $tempWeekday] === '1') {
                    // チェックされた曜日の日付の締監視データを取得する
                    $hacchuShimeData = $dao->selectHacchuShimeDataList($tempDate);
                    if (!$hacchuShimeData) {
                        throw new AspitNoRecordException();
                    }
                    $hacchuShimeDataList[] = $hacchuShimeData;
                }
                // 1日戻す
                $tempDate->modify('-1 day');
            }
        } catch (AspitNoRecordException $e) {
            // 1日でもデータ無しがあれば異常ケースとし、データ無しとして扱う
            $hacchuShimeDataList = [];
        } catch (AspitException $e) {
            $resultCode = $e->isSystemRetryPossible() ? CODE_SQL_TIMEOUT : CODE_DB_ERROR;
        }
        // 表示対象のデータが存在しない場合、メッセージ部のみ表示
        if (!$hacchuShimeDataList) {
            $resultMessage = '表示対象のデータは存在しませんでした。';
        }
        // 現在日時の文字列を取得
        $currentDateTime = date_create('now')->format('Y/m/d H:i:s');

        // View変数の初期化
        $this->set(compact('resultMessage', 'currentDateTime', 'hacchuShimeDataList', 'resultCode'));
    }

    //↓以下の３つは各画面で個別に実装する事。

    /**
     * FCModeの返却。
     *
     * @return string FCMode。
     * @see \App\Controller\Food\BaseAspitFoodController
     */
    public function getFCMode(): string
    {
        return FcMode::NORMAL;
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
     * @see \App\Controller\Food\BaseAspitFoodController
     */
    public function getBaseDate(): string
    {
        return date_create('today')->format('Y/m/d');
    }
}
