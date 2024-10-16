<?php
//インポート
use App\Common\Item\PagingItem;
use App\View\AspitFoodView;

/**
 * 「ASPIT使用状況測定データダウンロード」のサンプル明細画面のCTPファイル。
 *
 * ・Viewクラス
 * @var AspitFoodView $this
 * ・コントローラーで設定したView変数
 * @var int           $resultCode
 * @var array         $requestData
 * @var PagingItem    $pagingData
 * @var array         $meisaiHeaderList
 * @version  Rev 24.10.8  V2A9-1052 ASPIT使用状況測定データのダウンロード機能 (s-1331) 新規作成 by 横尾
 */
?>
<?php if ($pagingData->total > 0): ?>
    <?= $this->AspitFood->formCreate(NULL, ['id' => 'meisaiForm', 'type' => 'post']); ?>
    <div id="outputTargetArea_loadMeisai">
        <div class="flexbox-space-between">
            <div class="flexbox-flex-start">
                <div id="allOutputTarget_toggleOn" class="toggle-checkbox-button text-button">全選択</div>
                <div id="allOutputTarget_toggleOff" class="toggle-checkbox-button text-button">全選択解除</div>
            </div>
        </div>
        <table id="outputTargetTable" class="outputTargetArea_loadMeisai criteria-table">
            <tr>
                <td class="criteria-cell-label">
                    出力対象
                </td>
                <td class="cell-criteria-field outputTarget">
                    <?php foreach ($meisaiHeaderList as $row): ?>
                        <label for=<?= $row['ｼｽﾃﾑID'] ?>>
                            <?= $this->AspitFood->checkbox('outputTarget', ['class' => 'outputTarget', 'checked' => true, 'value' => $row['ｼｽﾃﾑID'], 'id' => $row['ｼｽﾃﾑID']]); ?>
                            <?= h($row['ｼｽﾃﾑ略称']) ?>
                        </label>
                    <?php endforeach; ?>
                </td>
            </tr>
        </table>
    </div>
    <div id="paginationArea_loadMeisai" class="flexbox-flex-start">
        <div class="flexbox-space-between width-full">
            <div class="flexbox-flex-start">
                <div id="all_toggleOn" class="toggle-checkbox-button text-button">全選択</div>
                <div id="all_toggleOff" class="toggle-checkbox-button text-button">全選択解除</div>
            </div>
            <?= $this->AspitPaginator->create($pagingData, 'loadMeisai_', 'ページ内'); ?>
            <div id="commandKickExeDownload" class="pagination-button text-button">ダウンロード</div>
        </div>
    </div>
    <div id="detailArea_loadMeisai">
        <table id="detailTable_loadMeisai" class="detail-table">
            <thead>
            <tr>
                <td class="output">出力</td>
                <td class="code">企業コード</td>
                <td class="name">企業名称</td>
            </tr>
            </thead>
            <tbody>
            <?php foreach ($pagingData->data as $key => $row): ?>
                <tr>
                    <td class="output">
                        <?= $this->AspitFood->checkbox('outputFlag_' . $key, ['class' => 'output', 'checked' => $row['出力ﾌﾗｸﾞ']]); ?>
                    </td>
                    <td class="code">
                        <span><?= h($row['企業CD']) ?></span>
                        <input type="hidden" name="key" value="<?= h($key) ?>"/>
                        <?= $this->AspitFood->hidden('code_' . $key, ['val' => $row['企業CD']]); ?>
                    </td>
                    <td class="name">
                        <span><?= h($row['企業名称']) ?></span>
                        <input type="hidden" name="key" value="<?= h($key) ?>"/>
                        <?= $this->AspitFood->hidden('name_' . $key, ['val' => $row['企業名称']]); ?>
                    </td>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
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
        $prefixList = ['outputFlag_', 'code_', 'name_'];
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
<?php endif; ?>
<input type="hidden" id="resultCode_loadMeisai" value="<?= h($resultCode) ?>"/>

