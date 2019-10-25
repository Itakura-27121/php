<?php
/**
 * Aspit
 */
declare(strict_types=1);

namespace App\Controller\Food\Api;

//インポート
use App\Controller\BaseAspitController;


/**
 * 項目説明ファイルロード用のコントローラー。
 *
 * URL:/ASPIT_BASE/food/api/description/ と対応。
 *
 * @category Controller
 * @version  Rev 17.7.20  No.17_034 PHP共通処理 新規作成 by 吉村
 */
class DescriptionController extends BaseAspitController
{
    /**
     * 初期処理。
     */
    public function initialize()
    {
        //・BaseAspitControllerの処理を呼ぶ
        parent::initialize();
        //・画面利用可否チェック無効
        $this->AspitAuth->disableAuthorizeValidator();
    }

    /**
     * 項目説明表示処理。
     *
     * URL:/ASPIT_BASE/food/api/description/index で呼ばれる。
     */
    public function index()
    {
        $this->request->allowMethod(['post']);
        //ビュー指定なし→AppView＆defaultレイアウト
        $descriptionId = $this->request->getData('descriptionId');
        $this->set(compact('descriptionId'));
    }
}
