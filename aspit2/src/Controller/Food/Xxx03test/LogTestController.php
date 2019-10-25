<?php
/**
 * Aspit
 */
declare(strict_types=1);

namespace App\Controller\Food\Xxx03test;

use Cake\Core\Configure;

/**
 * コントローラー側での実験用コントローラー。
 *
 * PHP版の暫定版。
 * URL:/ASPIT_BASE/food/xxx03test/log-test/ と対応
 *
 * @category Controller
 */
class LogTestController extends BaseAspitXxx03testController
{
    /** 画面Revision。 */
    const REVISION = 'YY.M.D';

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
    }

    /**
     * 初期表示処理。
     *
     */
    public function index()
    {
        // ファイルログ
        $this->logger->info('インフォログの出力テスト　※エラーレベルに関わらず常に出力されること');
        $this->logger->error('エラーログの出力テスト');
        $this->logger->debug('デバッグログの出力テスト');
        $this->logger->sqlError('ＳＱＬエラーログの出力テスト', ['']);
        $this->logger->sqlTrace('ＳＱＬトレースログの出力テスト', ['']);
        $fileLogPath = Configure::read('Aspit.path.log.fileLog');

        // オペレーションログ
        $this->logger->operation('オペレーションログテスト');
        $opeLogPath = Configure::read('Aspit.path.log.operation');

        // アクセスログ
        $this->logger->access('accessテスト');
        $this->logger->accessSuccess('accessSuccessテスト');
        $this->logger->accessSuccessCount('accessSuccessCountテスト', 100);
        $accLogPathAdmin = Configure::read('Aspit.path.log.accessAdmin');
        $accLogPathUsr = Configure::read('Aspit.path.log.accessUser');

        // アクションログ
        $this->logger->action('userActionテスト');
        $sqlLogger = $this->logger->getActionLogObjectForSql('test');
        $sqlLogger->writeLog('登録','SELECT *', ['']);
        $localLogger = $this->logger->getActionLogObjectForLocal('123456','123');
        $localLogger->writeLog('localテスト');
        $actLogPath = Configure::read('Aspit.path.log.action');


        $this->viewBuilder()->setLayout('aspit_blank');
        $this->set(compact('fileLogPath', 'opeLogPath', 'accLogPathAdmin', 'accLogPathUsr', 'actLogPath'));

    }

    //↓以下の各画面で個別に実装が必要なメソッド

    /**
     * FCModeの返却。
     *
     * @return string FCMode。
     * @see BaseAspitFoodController
     */
    public function getFCMode(): string
    {
        return '';
    }

    /**
     * 抽出店舗区分の返却。
     *
     * @return string 抽出店舗区分。
     * @see BaseAspitFoodController
     */
    public function getTenpoKubun(): string
    {
        return '';
    }

    /**
     * 閉店基点日の返却。
     *
     * @return string 閉店基点日。
     * @see BaseAspitFoodController
     */
    public function getBaseDate(): string
    {
        return '';
    }
}
