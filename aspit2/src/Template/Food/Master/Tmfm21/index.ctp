<?php
//インポート
use App\Common\Enum\Food\CodeMethod;
use App\Common\Enum\Food\ExistsFilter;
use App\View\AspitFoodView;

/**
 * 「原価分析グループ登録」のポップアップ画面のCTPファイル。
 *
 * ・Viewクラス
 * @var AspitFoodView $this
 * ・BaseAspitFoodControllerで設定したView変数
 * @var string        $urlOfBackToMenu
 * @var string        $mainTitle
 * @var string        $subTitle
 * @var string        $module
 * @var string        $fcmode
 * @var string        $tenpoKubun
 * @var string        $baseDate
 * @var bool          $isPopup
 * @var bool          $isAspit
 * @var bool          $isTenpo
 * ・コントローラーで設定したView変数
 * @var array         $menuGroupMeisaiData
 * @var array         $daibunruiMeisaiData
 * @var array         $requestData
 * @var array         $groupName
 * @version Rev 19.7.5   No.19_010 営業日報売上と、メニューグループの差異解消(s-891) 新規作成 by 廣瀬
 */

?>

<?php $this->start('commandListLeft'); /*▼▼▼ コマンドリスト（左側）の開始 ▼▼▼*/ ?>
<!--コマンドリスト（左側）-->

<?php $this->end(); /*▲▲▲ コマンドリスト（左側）の終了 ▲▲▲*/ ?>

<?php $this->start('commandListRight'); /*▼▼▼ コマンドリスト（右側）の開始 ▼▼▼*/ ?>
<!--コマンドリスト（右側）-->
<?php if ($requestData['insertFlag']): ?>
    <li id="commandInsertRecords" class="text-button command-button command-important">登録</li>
<?php else: ?>
    <li id="commandDeleteRecords" class="text-button command-button command-important">削除</li>
    <li id="commandUpdateRecords" class="text-button command-button command-important">更新</li>
<?php endif; ?>
<li id="commandWindowClose" class="text-button command-button">閉じる</li>
<?php $this->end(); /*▲▲▲ コマンドリスト（右側）の終了 ▲▲▲*/ ?>

<?php $this->start('titleContents'); /*▼▼▼ タイトルコンテンツの開始 ▼▼▼*/ ?>
<!--タイトルコンテンツ-->
<?php if (!$requestData['insertFlag']):
    $mainTitle = str_replace('登録', '更新', $mainTitle);
endif; ?>
<div class="title-main"><?= h($mainTitle); ?></div>
<div class="title-sub"><?= lfToBr(h($subTitle)); ?></div>
<?php $this->end(); /*▲▲▲ タイトルコンテンツの終了 ▲▲▲*/ ?>

<?php $this->start('criteriaContents'); /*▼▼▼ メインコンテンツの開始 ▼▼▼*/ ?>
<!--メインコンテンツ-->

<?= $this->AspitFood->formCreate(NULL, ['id' => 'dataForm', 'type' => 'post']); ?>

<div class="criteria-none-tab">
    <table id="criteriaTable" class="criteria-table">
        <tr>
            <td class="criteria-cell-label">
                分析グループコード
            </td>
            <td>
                <?php if ($requestData['insertFlag']): ?>
                    （新規登録）
                <?php else: ?>
                    <?= h($requestData['groupCode']); ?>
                <?php endif; ?>
                <?= $this->AspitFood->hidden('groupCode', ['value' => h($requestData['groupCode'])]); ?>
            </td>
        </tr>
        <tr>
            <td class="criteria-cell-label">
                分析グループ名称
                <span class="required-icon">
                    <?= $this->AspitFood->requiredIcon(['white' => true]); ?>
                </span>
            </td>
            <td>
                <div>
                    <?= $this->AspitFood->text('groupName', 20, ['value' => $groupName]); ?>
                </div>
                <div id="groupNameLabel">
                    （全角１０文字または半角２０文字以内）
                </div>
            </td>
        </tr>
    </table>
</div>

<div class="criteria-none-tab criteria-search">
    <div id="search_menuGroup_header" class="criteria-group-header flexbox-space-between search-header">
        関連付けメニューグループ検索
        <span id="toggleIcons_menuGroup" class="image-button">
            <?= $this->AspitFood->toggleIcons('menuGroup_search'); ?>
        </span>
    </div>
    <div id="search_menuGroup_content" class="search-group-content">
        <table id="criteriaTable_menuGroup" class="criteria-table search-table">
            <tr>
                <td class="criteria-cell-label">
                    メニューグループコード
                </td>
                <td>
                    <div class="flexbox-flex-start">
                        <span id="CodeRangeArea_menuGroup">
                            <?= $this->AspitFood->text('menuGroupCodeFrom', 4, ['class' => 'alphabet numeric-8']); ?>
                            ～
                            <?= $this->AspitFood->text('menuGroupCodeTo', 4, ['class' => 'alphabet numeric-8']); ?>
                        </span>
                        <div id="CodeMethodArea_menuGroup">
                            <?= $this->AspitFood->radio('menuGroupCodeMethod', CodeMethod::getLimitedList(), ['value' => CodeMethod::RANGE]); ?>
                        </div>
                    </div>
                </td>
            </tr>
            <tr>
                <td class="criteria-cell-label">
                    メニューグループ名称
                </td>
                <td>
                    <span>
                        ＊ <?= $this->AspitFood->text('menuGroupName', 30, []); ?> ＊
                    </span>
                </td>
            </tr>
            <tr>
                <td class="criteria-cell-label">
                    関連付け状況
                </td>
                <td>
                    <?= $this->AspitFood->radio('menuGroupCodeRelationMethod', ExistsFilter::getList109(), ['value' => ExistsFilter::ALL]) ?>

                </td>
            </tr>
        </table>
        <div class="flexbox-space-between action-button-area">
            <div id="actionClear_menuGroup" class="clear-layer-criteria-button text-button action-button">
                クリア
            </div>
            <div id="actionSearch_menuGroup" class="request-layer-action-button text-button action-button">
                検索
            </div>
        </div>
    </div>
</div>

<?php if ($menuGroupMeisaiData): ?>
    <div class="criteria-none-tab meisai-area">
        <table id="detailTable_menuGroup" class="detail-table meisai-table">
            <thead>
            <tr>
                <td class="col-setting">関連付け設定</td>
                <td class="col-code">メニューグループコード</td>
                <td class="col-name">メニューグループ名称</td>
                <td class="col-other">他、分析グループ設定</td>
            </tr>
            </thead>
            <tbody>
            <?php foreach ($menuGroupMeisaiData as $key => $row): ?>
                <tr data-setting="<?= h($row['チェック有無']) ?>" data-code="<?= h($row['ﾒﾆｭｰｸﾞﾙｰﾌﾟCD']) ?>"
                    data-name="<?= h($row['ﾒﾆｭｰｸﾞﾙｰﾌﾟ名称']) ?>">
                    <td class="col-setting">
                        <?= $this->AspitFood->checkbox('menuGroupSetting', ['value' => h($row['ﾒﾆｭｰｸﾞﾙｰﾌﾟCD']), 'checked' => h($row['チェック有無'])]); ?>
                    </td>
                    <td class="col-code">
                        <?= h($row['ﾒﾆｭｰｸﾞﾙｰﾌﾟCD']) ?>
                    </td>
                    <td class="col-name">
                        <?= h($row['ﾒﾆｭｰｸﾞﾙｰﾌﾟ名称']) ?>
                        <?php if ($row['ﾒﾆｭｰｸﾞﾙｰﾌﾟ名称数'] > 1): ?>
                        （他）
                        <?php endif?>
                    </td>
                    <td class="col-other menuGroup-other">
                        <?= h($row['他設定名称']) ?>
                    </td>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
        <div class="caution">
            注意） 業態違いでの同一メニューグループで名称違いのメニューグループも同じものとして表示されます。
        </div>
    </div>
<?php endif; ?>

<div class="criteria-none-tab criteria-search">
    <div id="search_daibunrui_header" class="criteria-group-header flexbox-space-between search-header">
        関連付け大分類検索
        <span id="toggleIcons_daibunrui" class="image-button">
            <?= $this->AspitFood->toggleIcons('daibunrui_search'); ?>
        </span>
    </div>
    <div id="search_daibunrui_content" class="search-group-content">
        <table id="criteriaTable_daibunrui" class="criteria-table search-table">
            <tr>
                <td class="criteria-cell-label">
                    大分類コード
                </td>
                <td>
                    <div class="flexbox-flex-start">
                        <span id="CodeRangeArea_daibunrui">
                            <?= $this->AspitFood->text('daibunruiCodeFrom', 4, ['class' => 'alphabet numeric-8']); ?>
                            ～
                            <?= $this->AspitFood->text('daibunruiCodeTo', 4, ['class' => 'alphabet numeric-8']); ?>
                        </span>
                        <div id="CodeMethodArea_daibunrui">
                            <?= $this->AspitFood->radio('daibunruiCodeMethod', CodeMethod::getLimitedList(), ['value' => CodeMethod::RANGE]); ?>
                        </div>
                    </div>
                </td>
            </tr>
            <tr>
                <td class="criteria-cell-label">
                    大分類名称
                </td>
                <td>
                    <span>
                        ＊ <?= $this->AspitFood->text('daibunruiName', 30, []); ?> ＊
                    </span>
                </td>
            </tr>
            <tr>
                <td class="criteria-cell-label">
                    関連付け状況
                </td>
                <td>
                    <?= $this->AspitFood->radio('daibunruiCodeRelationMethod', ExistsFilter::getList109(), ['value' => ExistsFilter::ALL]) ?>
                </td>
            </tr>
        </table>
        <div class="flexbox-space-between action-button-area">
            <div id="actionClear_daibunrui" class="clear-layer-criteria-button text-button action-button">
                クリア
            </div>
            <div id="actionSearch_daibunrui" class="request-layer-action-button text-button action-button">
                検索
            </div>
        </div>
    </div>
</div>

<?php if ($daibunruiMeisaiData): ?>
    <div class="criteria-none-tab meisai-area">
        <table id="detailTable_daibunrui" class="detail-table meisai-table">
            <thead>
            <tr>
                <td class="col-setting">関連付け設定</td>
                <td class="col-code">大分類コード</td>
                <td class="col-name">大分類名称</td>
                <td class="col-other">他、分析グループ設定</td>
            </tr>
            </thead>
            <tbody>
            <?php foreach ($daibunruiMeisaiData as $key => $row): ?>
                <tr data-setting="<?= h($row['チェック有無']) ?>" data-code="<?= h($row['大分類CD']) ?>"
                    data-name="<?= h($row['大分類名称']) ?>">
                    <td class="col-setting">
                        <?= $this->AspitFood->checkbox('daibunruiSetting', ['value' => h($row['大分類CD']), 'checked' => h($row['チェック有無'])]); ?>
                    </td>
                    <td class="col-code">
                        <?= h($row['大分類CD']) ?>
                    </td>
                    <td class="col-name">
                        <?= h($row['大分類名称']) ?>
                    </td>
                    <td class="col-other daibunrui-other">
                        <?= h($row['他設定名称']) ?>
                    </td>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
    </div>
<?php endif; ?>

<?= $this->AspitFood->formEnd(); ?>

<?php $this->end(); /*▲▲▲ メインコンテンツの終了 ▲▲▲*/ ?>

<!-- メッセージ部分 -->
<div id="messageThinContainer" class="display-none">
    <div class="flexbox-center">
        <span id="messageText" class="notice-message"></span>
    </div>
</div>
