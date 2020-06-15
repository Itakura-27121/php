<?php
//インポート
use App\Common\Enum\Food\ExistsFilter;
use App\Common\Item\PagingItem;
use App\View\AspitFoodView;

/**
 * 「入荷予定／発注実績一覧」の明細画面のCTPファイル（スマートフォン用）。
 *
 * TODO: 無限スクロール対応が必要な場合は、load_meisai_for_append.ctp と load_meisai_included.ctp が必要です。
 * TODO: その場合は当面の所、サンプルの『Spl020』を参照してください。
 *
 * ・Viewクラス
 * @var AspitFoodView $this
 * ・コントローラーで設定したView変数
 * @var int           $resultCode
 * @var array         $requestData
 * @var PagingItem    $pagingData
 * @version  Rev 20.6.15  No.129 入荷予定／発注実績一覧画面の数量金額一覧表示（s-1059） 新規作成 by 吉村
 */
//TODO: 各プログラムでは画面設計に合わせて実装してください。不要な場合はファイルごと削除してください。
?>

<?php if ($pagingData->total > 0): ?>
    <?= $this->AspitFood->formCreate(NULL, ['id' => 'meisaiForm', 'type' => 'post']); ?>
    <div id="buttonAreaContainer_loadMeisai">
        <div id="buttonArea_loadMeisai">
            <div id="loadMeisai_toggleOn" class="toggle-checkbox-button text-button base-color-button">全選択</div>
            <div id="loadMeisai_toggleOff" class="toggle-checkbox-button text-button base-color-button">全選択解除</div>
        </div>
    </div>
    <div id="detailArea_loadMeisai">
        <?php foreach ($pagingData->data as $key => $row): ?>
            <?php
            //TODO: 無限スクロール対応の場合、load_meisai_for_append.ctpと共通でinclude
            //TODO: 無限スクロール対応の場合以下の内容は、『include 'load_meisai_included.ctp';』
            ?>
            <table id="detailTable_loadMeisai_<?= h($key); ?>" class="denpyo-meisai-table border-table">
                <thead>
                <tr>
                    <td class="criteria-cell-label" colspan="2">
                        <div class="flexbox-space-between">
                            <div>
                                <span>コード：<?= h($row['プロトタイプCD']); ?></span>
                            </div>
                            <div>
                                <span>
                                    <?= $this->AspitFood->checkbox('deleteFlag_' . $key, ['class' => 'delete', 'checked' => $row['削除フラグ']]); ?>
                                    削除
                                </span>
                            </div>
                            <input type="hidden" name="key" value="<?= h($key) ?>"/>
                            <?= $this->AspitFood->hidden('code_' . $key, ['val' => $row['プロトタイプCD']]); ?>
                        </div>
                    </td>
                </tr>
                </thead>
                <tbody>
                <tr>
                    <td class="criteria-cell-label">名称</td>
                    <td class="cell-plain">
                        <?= $this->AspitFood->text('name_' . $key, 30, ['class' => 'width-full', 'val' => $row['プロトタイプ名称']]); ?>
                    </td>
                </tr>
                <tr>
                    <td class="criteria-cell-label">区分</td>
                    <td class="cell-plain">
                        <?= $this->AspitFood->radio('kubun_' . $key, ExistsFilter::getList(), ['val' => $row['プロトタイプ区分']]); ?>
                    </td>
                </tr>
                <tr>
                    <td class="criteria-cell-label description">
                        数量<input type="hidden" class="id" value="description_amount">
                    </td>
                    <td class="cell-plain">
                        <?= $this->AspitFood->text('amount_' . $key, 8, ['class' => 'numeric-8', 'val' => $row['プロトタイプ数量']]); ?>
                    </td>
                </tr>
                <tr>
                    <td class="criteria-cell-label">倍率</td>
                    <td class="cell-plain">
                        <?= $this->AspitFood->text('rate_' . $key, 8, ['class' => 'numeric-8', 'val' => $row['プロトタイプ倍率']]); ?>
                    </td>
                </tr>
                <tr>
                    <td class="criteria-cell-label">ファイル名</td>
                    <td class="cell-plain">
                        <?= $this->AspitFood->text('fileName_' . $key, 100, ['class' => 'width-full', 'val' => $row['プロトタイプファイル名']]); ?>
                    </td>
                </tr>
                </tbody>
            </table>
        <?php endforeach; ?>
        <div id="loadingWait_loadMeisai" class="width-full flexbox-center display-none">
            <?= $this->AspitFood->loadingWaitIcon(); ?>
        </div>
        <div id="endBlock_loadMeisai" class="display-none">該当する明細情報を全て表示しました。</div>
    </div>

    <?php /*▼▼▼ 検索時のパラメータ ▼▼▼*/ ?>
    <?php
    /**
     * meisaiFormに含まれる名称かどうか判定
     *
     * @param string $name 名称
     * @return bool meisaiFormに含まれる名称の場合true
     */
    $includeFormName = function (string $name) {
        $nameList = ['page', 'limit', 'aspitDummy', 'key', 'detailCount'];
        if (in_array($name, $nameList)) {
            return true;
        }
        $prefixList = ['code_', 'name_', 'kubun_', 'amount_', 'rate_', 'fileName_', 'deleteFlag_'];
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
    <?php /*▲▲▲ 検索時のパラメータ ▲▲▲*/ ?>

    <?= $this->AspitFood->hidden('detailCount', ['val' => count($pagingData->data)]); ?>
    <?= $this->AspitFood->formEnd(); ?>
    <?= $this->AspitFood->formCreate(NULL, ['id' => 'scrollForm', 'type' => 'post']); ?>
    <input type="hidden" name="createDateTime" value="<?= $requestData['createDateTime'] ?>"/>
    <input type="hidden" name="limit" value="<?= $pagingData->limit ?>"/>
    <input type="hidden" name="page" value="<?= $pagingData->page ?>"/>
    <?= $this->AspitFood->formEnd(); ?>

<?php endif; ?>
<input type="hidden" id="resultCode_loadMeisai" value="<?= h($resultCode) ?>"/>
