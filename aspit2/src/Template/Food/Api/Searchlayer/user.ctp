<?php
//インポート
use App\Common\Enum\UserType;
use App\View\AspitFoodView;

/**
 * 「ユーザ」検索レイヤ の検索部
 *
 * ・Viewクラス
 * @var AspitFoodView $this 本当はAjaxViewだがAspitFoodHelperをloadしているので。
 *                          ・コントローラーで設定したView変数
 * @var mixed[]       $requestData
 * @var bool          $isTenpo
 * @var string        $userType
 *
 * @version  Rev 18.12.25 No.18_041 食材マスタ関連機能改修(s-715,s-756,s-798,s-797,s-802,s-847,s-859,s-873) 新規作成 by 吉村
 * @version  Rev 23.7.11  V2A9-98食の安心情報サービス　リニューアル 仕入先対応 by 徳永
 */
$this->loadHelper('AspitFood');

switch ($this->getAspitSession()->workUserType()) {
    case UserType::HONBU:
        $showBelongName = true;
        $belongNameLabel = '本部・店舗名';
        break;
    case UserType::SHIIRE:
        $showBelongName = true;
        $belongNameLabel = '営業所名';
        break;
    default:
        $showBelongName = false;
        $belongNameLabel = '';
        break;
}

$layerCloserClass = 'layer-closer-' . $requestData['layerLevel'];
$formUrl = $this->Url->build(['controller' => 'searchlayer', 'action' => 'loadLayerMeisai', 'prefix' => 'food/api', '_base' => false]);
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
    <?= $this->Form->create(NULL, ['id' => 'searchUser_criteriaForm', 'type' => 'post', 'url' => $formUrl]); ?>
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
        <?php if ($showBelongName): ?>
            <tr>
                <td class="criteria-cell-label">
                    <label><?= $belongNameLabel ?></label>
                </td>
                <td>
                    ＊ <?= $this->AspitFood->text('searchUser_belongName', 50, ['class' => 'search-layer-criteria-name']) ?>
                    ＊
                </td>
            </tr>
        <?php endif; ?>
    </table>
    <?php if (!$showBelongName): ?>
        <input type="hidden" name="searchUser_belongName" value=""/>
    <?php endif; ?>
    <?php foreach ($requestData as $name => $value): ?>
        <input type="hidden" name="<?= h($name) ?>" value="<?= h($value) ?>"/>
    <?php endforeach; ?>
    <?php /*currentSelectedはダミー*/ ?>
    <input type="hidden" name="currentSelected" value=""/>
    <div class="flexbox-space-between">
        <div id="searchUser_actionClearCriteria" class="clear-layer-criteria-button text-button">
            クリア
        </div>
        <div id="searchUser_actionSearch" class="request-layer-action-button text-button">
            検索
        </div>
    </div>
    <?= $this->Form->end(); ?>

    <?php /*▼▼▼ 明細ブロック ▼▼▼*/ ?>
    <div id="searchUser_meisaiContainer">
    </div>
</div>
