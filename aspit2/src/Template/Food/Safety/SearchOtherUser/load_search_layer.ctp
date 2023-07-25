<?php
//インポート
use App\Common\Enum\UserType;
use App\View\AspitFoodView;

/**
 * 「ユーザ」検索レイヤ(他社検索) の検索部
 *
 * ・Viewクラス
 * @var AspitFoodView $this 本当はAjaxViewだがAspitFoodHelperをloadしているので。
 *                          ・コントローラーで設定したView変数
 * @var array[]       $requestData
 * @var bool          $isTenpo
 * @var string        $userType
 *
 * @version  Rev 23.7.11  V2A9-98食の安心情報サービス　リニューアル 仕入先対応 by 徳永
 */
$this->loadHelper('AspitFood');

switch ($this->getAspitSession()->workUserType()) {
    case UserType::MAKER:
        $nameLabel = '仕入先名';
        break;
    case UserType::SHIIRE:
        $nameLabel = '企業名';
        break;
    default:
        $nameLabel = '';
        break;
}

$layerCloserClass = 'layer-closer-' . $requestData['layerLevel'];
$formUrl = $this->Url->build(['controller' => 'searchOtherUser', 'action' => 'loadSearchLayerMeisai', 'prefix' => 'food/safety', '_base' => false]);
$today = date_create_immutable('today');
?>
<div class="layer-search">
    <div class="flexbox-flex-end">
        <div>
            <div class="<?= h($layerCloserClass) ?> layer-close-button text-button">
                閉じる
            </div>
        </div>
    </div>
    <div class="layer-title-container flexbox-flex-start">
        <div class="title-main">ユーザ検索</div>
    </div>
    <div id="searchUser_messageContainer" class="display-none">
        <div class="flexbox-center">
            <span id="searchUser_messageText" class="notice-message"></span>
        </div>
    </div>
    <?= $this->Form->create(NULL, ['id' => 'searchOtherUser_criteriaForm', 'type' => 'post', 'url' => $formUrl]); ?>
    <table id="searchUser_criteriaTable" class="search-layer-criteria-table">
        <tr>
            <td class="criteria-cell-label">
                <label>表示件数</label>
            </td>
            <td>
                <?= $this->AspitFood->numberselect('pageLimit', [5, 10, 15, 20, 25], ['id' => 'searchUser_pageLimit', 'val' => 10]); ?>
                件
            </td>
        </tr>
        <tr>
            <td class="criteria-cell-label">
                <label>ユーザID</label>
            </td>
            <td>
                ＊ <?= $this->AspitFood->text('searchUser_userId', 8, ['class' => 'numeric-8 alphabet']) ?>
                ＊
            </td>
        </tr>
        <tr>
            <td class="criteria-cell-label">
                <label>ユーザ名</label>
            </td>
            <td>
                ＊ <?= $this->AspitFood->text('searchUser_userName', 50, ['class' => 'search-layer-criteria-name']) ?>
                ＊
            </td>
        </tr>
        <tr>
            <td class="criteria-cell-label">
                <label><?= $nameLabel ?></label>
            </td>
            <td>
                ＊ <?= $this->AspitFood->text('searchUser_comName', 50, ['class' => 'search-layer-criteria-name']) ?>
                ＊
            </td>
        </tr>
    </table>
    <?php foreach ($requestData as $name => $value): ?>
        <input type="hidden" name="<?= h($name) ?>" value="<?= h($value) ?>"/>
    <?php endforeach; ?>
    <?php /*currentSelectedはダミー*/ ?>
    <input type="hidden" name="currentSelected" value=""/>
    <div class="flexbox-space-between">
        <div id="searchOtherUser_actionClearCriteria" class="clear-layer-criteria-button text-button">
            クリア
        </div>
        <div id="searchOtherUser_actionSearch" class="request-layer-action-button text-button">
            検索
        </div>
    </div>
    <?= $this->Form->end(); ?>

    <?php /*▼▼▼ 明細ブロック ▼▼▼*/ ?>
    <div id="searchOtherUser_meisaiContainer">
    </div>

</div>


