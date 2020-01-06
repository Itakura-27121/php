<?php
//インポート
use App\View\AspitFoodView;

/**
 * 「過去実績指定」レイヤ の検索部
 *
 * ・Viewクラス
 * @var AspitFoodView $this
 * ・コントローラーで設定したView変数
 * @var int           $resultCode
 * @var mixed[]       $requestData
 * @var bool          $isTenpo
 *
 * @version  Rev 18.10.18 No.18_041  食材マスタ関連機能改修 新規作成 by 松尾み
 * @version  Rev 19.1.10  No.18_057  Be BLOOM様開発案件 複写、レイヤ周りの処理実装 by 川村
 * @version  Rev 20.1.6   No.19_016  BeBloom カンファレ２次 by 松尾
 */

?>
<div class="layer-search">
    <div class="flexbox-flex-end">
        <div>
            <div class="layer-closer-1 layer-close-button text-button">
                閉じる
            </div>
        </div>
    </div>
    <div class="layer-title-container flexbox-flex-start">
        <div class="title-main">年月度指定</div>
    </div>
    <div id="loadNengetsu_messageContainer" class="display-none">
        <div class="flexbox-center">
            <span id="loadNengetsu_messageText" class="notice-message"></span>
        </div>
    </div>
    <?= $this->Form->create(NULL, ['id' => 'searchUser_criteriaForm', 'type' => 'post']); ?>
    <div id="nengetsuContainer" class="flexbox-space-between">
        <?= $this->AspitFood->select('selectNengetsu', $requestData['selectNengetsu'], ['val' => $requestData['beforeNengetsu']]); ?>
        <div id="searchNengetsu_actionDecide" class="request-layer-action-button text-button">
            確定
        </div>
    </div>
    <?= $this->Form->end(); ?>
    <input type="hidden" id="resultCode_loadNengetsuLayer" value="<?= h($resultCode) ?>"/>
</div>
