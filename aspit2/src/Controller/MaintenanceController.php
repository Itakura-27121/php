<?php
/**
 * Aspit
 */
declare(strict_types=1);

namespace App\Controller;

//インポート
use Cake\Core\Configure;

/**
 * メンテナンス画面コントローラー。
 *
 * ＤＢにアクセスせず、固定の内容を表示する。
 *
 * @category Controller
 * @version  Rev 18.4.10  No.17_081 新サーバー移行作業 (s-823) 新規作成 by 吉村
 */
class MaintenanceController extends AppController
{
    /**
     * 初期処理
     */
    public function index()
    {
    }

    /**
     * 戻るボタン押下時処理。
     * Aspitホームへ移動。
     *
     * URL:/ASPIT_BASE/maintenance/back-to-aspit-home で呼ばれる
     */
    public function backToAspitHome()
    {
        //TopPageへリダイレクト
        $this->redirect(Configure::read('Aspit.url.home'));
    }
}