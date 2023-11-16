<?php
//インポート
use App\Controller\Food\Safety\Item\Fmf020Define;
use App\View\AspitFoodView;

/**
 * 「商品情報登録」の公開設定画面のCTPファイル。
 *
 * ・Viewクラス
 * @var AspitFoodView $this
 * ・コントローラーで設定したView変数
 * @var int           $resultCode
 * @var string        $resultMessage
 * @var array         $requestData
 * @var array         $publishList
 * @version  Rev 23.9.19  V2A9-98 食の安心情報サービス　リニューアル（s-1162） 新規作成 by 川村
 */
?>
<div id="messageContainer_loadData">
    <div class="flexbox-center">
        <span class="notice-message"><?= lfToBr(h($resultMessage)) ?></span>
    </div>
</div>
<?php /* 公開対象一覧 */ ?>
<?= $this->AspitFood->formCreate(NULL, ['id' => 'inputForm', 'type' => 'post', 'name' => 'inputForm']); ?>
<div class="flexbox-space-between">
    <div></div>
    <div id="publishListContainer_loadPublishData">
        <table class="criteria-table">
            <tr class="category-group-header">
                <td class="criteria-cell-label">
                    <div class="flexbox-space-between">
                        <span>公開設定</span>
                        <div class="flexbox-flex-end">
                            <div id="actionCheckAllPublish" class="category-additional-button text-button">
                                全選択
                            </div>
                            <div id="actionUncheckAllPublish" class="category-additional-button text-button">
                                選択解除
                            </div>
                        </div>
                    </div>
                </td>
            </tr>
        </table>
        <table id="publishTable_loadPublishData" class="criteria-table">
            <?php foreach ($publishList as $group): ?>
                <?php
                // グループヘッダタイトル
                $groupContents = $group['title'] ?: '';
                ?>
                <?php foreach ($group['list'] as $key => $item): ?>
                    <?php if ($groupContents > ''): ?>
                        <tr>
                            <td class="criteria-cell-label underline" colspan="2">
                                <?= h($groupContents) ?>
                            </td>
                        </tr>
                    <?php endif; ?>
                    <tr>
                        <td class="table-cell-center">
                            <?php if ($item['isShiire']): ?>
                                <?= $this->AspitFood->checkbox('checkGyosha[]',
                                    ['value' => $item['code'], 'checked' => $item['checked'], 'disabled' => $item['disabled']]); ?>
                            <?php else: ?>
                                <?= $this->AspitFood->checkbox('checkKigyo[]',
                                    ['value' => $item['code'], 'checked' => $item['checked'], 'disabled' => $item['disabled']]); ?>
                            <?php endif; ?>
                        </td>
                        <td>
                            <?= h($item['name']) ?>
                        </td>
                    </tr>
                    <?php
                    $groupContents = '';
                    ?>
                <?php endforeach; ?>
                <?php
                $groupContents = '';
                ?>
            <?php endforeach; ?>
        </table>
    </div>
    <div></div>
</div>

<?php /* ▼▼▼ 引継ぎパラメータ ▼▼▼ */ ?>
<?php foreach ($requestData as $name => $value): ?>
    <?php if (!Fmf020Define::includeFormNameAsRequestData($name)): ?>
        <input type="hidden" name="<?= h($name) ?>" value="<?= h($value) ?>"/>
    <?php endif; ?>
<?php endforeach; ?>
<?php /* 画面に存在しないがFormに追加したいパラメータを特記 */ ?>
<input type="hidden" name="shoninRouteCode" value="<?= h($requestData['shoninRouteCode']) ?>">
<input type="hidden" name="checkFilter_gyomuBase" value="<?= h($requestData['checkFilter_gyomuBase']) ?>">
<input type="hidden" name="checkFilter_gyomuQuality" value="<?= h($requestData['checkFilter_gyomuQuality']) ?>">
<input type="hidden" name="checkFilter_homeBase" value="<?= h($requestData['checkFilter_homeBase']) ?>">
<input type="hidden" name="checkFilter_homeQuality" value="<?= h($requestData['checkFilter_homeQuality']) ?>">
<input type="hidden" name="checkFilter_liquorBase" value="<?= h($requestData['checkFilter_liquorBase']) ?>">
<input type="hidden" name="checkFilter_required" value="<?= h($requestData['checkFilter_required']) ?>">
<input type="hidden" name="checkFilter_none" value="<?= h($requestData['checkFilter_none']) ?>">
<input type="hidden" name="checkFilter_pits" value="<?= h($requestData['checkFilter_pits']) ?>">
<?php /* ▲▲▲ 引継ぎパラメータ ▲▲▲ */ ?>
<?= $this->AspitFood->formEnd(); ?>

<input type="hidden" id="resultCode_loadData" value="<?= h($resultCode) ?>"/>
