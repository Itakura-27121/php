<?php
/**
 * Aspit
 */
declare(strict_types=1);

namespace App\View;

//インポート
use App\View\AspitFoodView;

/**
 * Aspit業務基盤ビュー。
 *
 * @property AspitFoodSeikyuHelper  $AspitFoodSeikyu
 * @category AppView
 */
class AspitFoodSeikyuView extends AspitFoodView
{
    /**
     * 初期処理。
     *
     * @return void
     */
    public function initialize()
    {
        parent::initialize();
        $this->loadHelper('AspitSeikyu');

    }


}