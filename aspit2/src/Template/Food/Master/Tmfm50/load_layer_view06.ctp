<?php
//インポート
use App\Common\Enum\Food\ExistsFilter;
use App\View\AspitFoodView;

/**
 * 「日報内訳・明細入力マスタ(POS非連動)」のカテゴリ集計設定登録用レイヤのCTPファイル。
 *
 * ・Viewクラス
 * @var AspitFoodView $this
 * ・コントローラーで設定したView変数
 * @var int           $resultCode
 * @var array         $requestData
 * @var array         $settingList
 * @var array         $categoryList
 * @version  Rev 22.9.20  V2A9-306 売上日報入力の機能追加 新規作成 by 川上
 */

//集計明細CD比較用変数
$meisaiGroupCode = "";
//明細集計数
$groupCount = 0;
?>

<div id="layerContainer_loadLayerView06">
    <div class="flexbox-space-between">
        <div class="title-main">日報内訳・明細入力_営業日報出力<br>-カテゴリ集計設定（POS非連動）</div>
        <div>
            <div id="actionCloseLayer_loadLayerView06" class="layer-closer-2 layer-close-button text-button">
                閉じる
            </div>
        </div>
    </div>
    <?php /*▼▼▼ メッセージ表示ブロック ▼▼▼*/ ?>
    <div id="messageContainer_loadLayerView06" class="display-none">
        <div class="flexbox-center">
            <span id="messageText_loadLayerView06" class="notice-message"></span>
        </div>
    </div>
    <?php if ($resultCode === CODE_SUCCESSFUL): ?>
        <?php /*▼▼▼ フォーム要素本体ブロック ▼▼▼*/ ?>
        <?= $this->AspitFood->formCreate(NULL, ['id' => 'layerForm_loadLayerView06', 'type' => 'post']); ?>
        <div id="settingTarget_loadLayerView06">
            <?= h($requestData['tenpoName']) ?> 出力カテゴリコード:<?= h($requestData['outputCategryCode']) ?>
        </div>
        <div id="detailArea_loadLayerView06">
            <?php foreach ($settingList as $key => $row): ?>
                <?php if ($meisaiGroupCode !== h($row['集計明細CD'])): ?>
                    <?php $groupCount += 1; ?>
                    <table id="criteriaTable_loadLayerView06_<?= h($groupCount) ?>" class="criteria-table criteriaTable_loadLayerView06">
                    <tbody>
                    <tr>
                        <td id="meisaiGroupCode_<?= h($key) ?>"
                            class="sub-meisaiGroupCode criteria-cell-label categoryCode">
                            明細<?= h($groupCount) ?></td>
                        <td colspan="2">
                            <div class="flexbox-space-between">
                                <?= $this->AspitFood->text('meisaiGroupName_loadLayerView06_' . h($key), 20, ['id' => 'meisaiGroupName_loadLayerView06_' . h($key), 'class' => 'meisaiName_loadLayerView06 delete_' . h($groupCount), 'val' => h($row['集計明細名称'])]); ?>
                                <label>削除<?= $this->AspitFood->checkbox('delete_loadLayerView06_' . h($key), ['id' => 'delete_loadLayerView06_' . h($key), 'class' => 'delete_loadLayerView06', 'data-group' => h($groupCount)]); ?></label>
                            </div>
                        </td>
                    </tr>
                    <tr>
                        <td class="criteria-cell-label">設定</td>
                        <td class="criteria-cell-label">カテゴリコード</td>
                        <td class="criteria-cell-label">カテゴリ名称</td>
                    </tr>
                <?php endif; ?>
                <tr>
                    <td>
                        <?= $this->AspitFood->checkbox('setting_loadLayerView06_' . h($key), ['id' => 'setting_loadLayerView06_' . h($key), 'checked' => h($row['設定フラグ']) === '1' ? 'checked' : '', 'class' => 'delete_' . h($groupCount)]); ?>
                    </td>
                    <td id="categoryCode_loadLayerView06_<?= h($key) ?>" class="categoryCode sub-index_loadLayerView06">
                        <?= h($row['カテゴリCD']) ?>
                    </td>
                    <td id="categoryName_loadLayerView06_<?= h($key) ?>" class="categoryName_loadLayerView06">
                        <?= h($row['カテゴリ名称']) ?>
                    </td>
                </tr>
                <?php
                $meisaiGroupCode = h($row['集計明細CD']);
                if ($meisaiGroupCode !== h($row['集計明細CD']) || $key === count($settingList) - 1):
                    ?>
                    </tbody>
                    </table>
                <?php endif; ?>
            <?php endforeach; ?>

            <?php /*出力明細追加処理でclone()元になる空テーブル*/ ?>
            <div id="subDiv_loadLayerView06" class="display-none">
                <table id="subTable_loadLayerView06" class="criteria-table criteriaTable_loadLayerView06">
                    <tbody>
                    <tr>
                        <td id="" class="criteria-cell-label sub-meisaiGroupCode">明細?</td>
                        <td colspan="2">
                            <div class="flexbox-space-between">
                                <?= $this->AspitFood->text('', 20, ['id' => '', 'class' => 'sub-meisaiGroupName_loadLayerView06 meisaiName_loadLayerView06']); ?>
                                <label>削除<?= $this->AspitFood->checkbox('', ['id' => '', 'class' => 'sub-delete delete_loadLayerView06']); ?></label>
                            </div>
                        </td>
                    </tr>
                    <tr>
                        <td class="criteria-cell-label">設定</td>
                        <td class="criteria-cell-label">カテゴリコード</td>
                        <td class="criteria-cell-label">カテゴリ名称</td>
                    </tr>
                    <?php foreach ($categoryList as $key => $row): ?>
                        <tr>
                            <td>
                                <?= $this->AspitFood->checkbox('', ['id' => '', 'class' => 'sub-setting_' . h($key)]); ?>
                            </td>
                            <td id="" class="sub-categoryCode_<?= h($key) ?> categoryCode">
                                <?= h($row['カテゴリCD']) ?>
                            </td>
                            <td id="" class="sub-categoryName_<?= h($key) ?> categoryName_loadLayerView06">
                                <?= h($row['カテゴリ名称']) ?>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </div>
        <div class="flexbox-space-between">
            <div id="actionGroupInsert_loadLayerView06" class="request-action-button text-button">
                出力明細追加
            </div>
            <div id="actionInsert_loadLayerView06" class="request-action-button text-button">
                一時保存
            </div>
        </div>

        <input type="hidden" id="groupCount_loadLayerView06" value=<?= h($groupCount) ?> />
        <input type="hidden" id="categoryListCount_loadLayerView06" value=<?= count($categoryList) ?> />
        <?= $this->AspitFood->formEnd(); ?>
    <?php endif; ?>
</div>
<input type="hidden" id="resultCode_loadLayerView06" value="<?= h($resultCode) ?>" />
