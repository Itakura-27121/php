<?php
//インポート
use App\View\AspitFoodView;

/**
 * 「商品情報登録」の公開設定画面のCTPファイル。
 *
 * ・Viewクラス
 * @var AspitFoodView $this
 * ・コントローラーで設定したView変数
 * @var int           $resultCode
 * @var array         $requestData
 * @var array         $publishList
 * @version  Rev 23.9.19  V2A9-98 食の安心情報サービス　リニューアル（s-1162） 新規作成 by 川村
 */
?>
<div id="messageContainer_loadPublishData" class="flexbox-center">
    <span class="notice-message">
        "全企業"を選択すると、『食の安心情報サービス』に加入している全ての外食企業様、<br>
        "全業者"を選択すると、『食の安心情報サービス』に加入している全ての卸企業様に商品情報を公開できます。<br>
        ＰＢ商品、留め型商品など、特定の相手先以外に情報を公開したくない商品は、<br>
        "全企業"にチェックを付けず情報公開する卸企業様だけにチェックを付けてください。
    </span>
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
                            <div id="actionCheckAll" class="category-additional-button text-button">
                                全選択
                            </div>
                            <div id="actionUncheckAll" class="category-additional-button text-button">
                                選択解除
                            </div>
                        </div>
                    </div>
                </td>
            </tr>
        </table>
        <table class="criteria-table">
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
                        <td>
                            <?php if ($item['isShiire']): ?>
                                <?= $this->AspitFood->checkbox('checkShiire[]',
                                    ['value' => $item['code'], 'checked' => $item['check'], 'disabled' => $item['disabled']]); ?>
                            <?php else: ?>
                                <?= $this->AspitFood->checkbox('checkKigyo[]',
                                    ['value' => $item['code'], 'checked' => $item['check'], 'disabled' => $item['disabled']]); ?>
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
<?php
/**
 * inputFormに含まれる名称かどうか判定
 *
 * TODO: 除外したいnameを精査
 *
 * @param string $name 名称
 * @return bool inputFormに含まれる名称の場合true
 */
$includeFormName = function (string $name) {
    //対象は、他のload_data_XXX.ctpと同じにすること
    $nameList = ['aspitDummy', 'checkShiire', 'checkKigyo'];
    if (in_array($name, $nameList)) {
        return true;
    }
    $prefixList = ['fdbInput_'];
    foreach ($prefixList as $prefix) {
        if (strpos($name, $prefix) === 0) {
            return true;
        }
    }
    return false;
};
?>
<?php foreach ($requestData as $name => $value): ?>
    <?php if (!$includeFormName($name)): ?>
        <input type="hidden" name="<?= h($name) ?>" value="<?= h($value) ?>"/>
    <?php endif; ?>
<?php endforeach; ?>
<?php /* ▲▲▲ 引継ぎパラメータ ▲▲▲ */ ?>
<?= $this->AspitFood->formEnd(); ?>

<input type="hidden" id="resultCode_loadData" value="<?= h($resultCode) ?>"/>
