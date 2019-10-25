<?php

use App\Common\Item\PagingItem;

/**
 * ・Viewクラス
 * @var \App\View\AspitFoodView $this
 * ・コントローラーで設定したView変数
 * @var PagingItem              $pagingData
 * @var string                  $resultMode
 * @var string                  $resultMessage
 * @var mixed[]                 $searchFormData
 * @var string                  $validateDenshiChoboData
 * @var int                     $numberOfTarget
 * @var int                     $retryCount
 */
?>

<?= $this->Form->create(NULL, ['id' => 'meisaiForm', 'type' => 'post']); ?>
<input type="hidden" id="validateDenshiChoboData" value="<?= h($validateDenshiChoboData) ?>">
<input type="hidden" id="meisaiShoriId" name="shoriId" value="">
<input type="hidden" id="batchId" name="batchId" value="">
<input type="hidden" id="retryCount" name="retryCount" value="0">
<?php if ($pagingData->total > 0): ?>
    <div id="shimeInfoArea" class="flexbox-flex-start">
        <div>【締年月】</div>
        <div><?= h($searchFormData['shimeY']) ?>年 <?= h($searchFormData['shimeM']) ?>月</div>
        <input type="hidden" id="meisai_ShimeY" name="shimeY" value="<?= h($searchFormData['shimeY']) ?>">
        <input type="hidden" id="meisai_ShimeM" name="shimeM" value="<?= h($searchFormData['shimeM']) ?>">
        <div>【締区分】</div>
        <div>
            <?= ($searchFormData['shimeKubun'] === '0' ? '本締' : '仮締') ?>
            <input type="hidden" id="meisai_ShimeKubun" name="shimeKubun"
                   value="<?= h($searchFormData['shimeKubun']) ?>">
        </div>
        <div>【処理区分】</div>
        <div class="<?= ($searchFormData['shoriKubun'] === '0' ? '' : 'shime-cancel') ?>">
            <?= ($searchFormData['shoriKubun'] === '0' ? '締処理' : '締解除処理') ?>
            <input type="hidden" id="meisai_ShoriKubun" name="shoriKubun"
                   value="<?= h($searchFormData['shoriKubun']) ?>">
        </div>
    </div>
    <div id="paginationArea" class="flexbox-space-between">
        <?= $this->AspitPaginator->create($pagingData, 'meisai_'); ?>
    </div>
    <div class="flexbox-space-between">
        <div id="selectAllSelectButton" class="flexbox-flex-start">
            <div id="selectToggleOn" class="command-button text-button">全選択</div>
            <div id="selectToggleOff" class="command-button text-button">全選択解除</div>
        </div>
        <div id="alertAllSelectButton" class="flexbox-flex-end display-none">
            <div id="alertToggleOn" class="command-button text-button">通知全選択</div>
            <div id="alertToggleOff" class="command-button text-button">通知全選択解除</div>
        </div>
    </div>
    <div id="detailArea">
        <table id="detailTable" class="detail-table">
            <thead>
            <tr>
                <td>選択</td>
                <td>違算</td>
                <td>仕入先コード</td>
                <td>仕入先</td>
                <td><label class="description">
                        締状況
                        <input type="hidden" class="id" value="description_shimeState">
                        <?php /* ↑は押下時に表示する項目説明レイヤのIDを指定します */ ?>
                    </label></td>
                <td>締日</td>
                <td>処理日時</td>
                <td>備考</td>
                <td class="display-none">通知</td>
            </tr>
            </thead>
            <tbody>
            <?php foreach ($pagingData->data as $key => $row): ?>
                <tr<?php if ($row['選択区分'] === '2'): ?> class="disabledRow"<?php endif; ?>>
                    <td class="table-cell-center">
                        <div class="divSelectKubun">
                            <input type="hidden" name="key" value="<?= h($key) ?>"/>
                            <?php if ($row['選択区分'] !== '2'): ?>
                                <?= $this->AspitFood->checkbox('selectKubun_' . $key, ['class' => 'selectKubun', 'checked' => $row['選択区分']]) ?>
                            <?php else: ?>
                                <input type="hidden" class="selectKubun" name="selectKubun_<?= h($key) ?>" value="2">
                            <?php endif; ?>
                        </div>
                    </td>
                    <td class="table-cell-center isanCol">
                        <span><?php if ($row['違算区分']): ?>有<?php endif; ?></span>
                    </td>
                    <td class="table-cell-right">
                        <input type="hidden" name="shiiresakiCode_<?= h($key) ?>" value="<?= h($row['仕入先CD']) ?>"/>
                        <span><?= h($row['仕入先CD']) ?></span>
                    </td>
                    <td class="table-cell-left">
                        <span><?= h($row['仕入先名']) ?></span>
                    </td>
                    <td class="table-cell-center">
                        <span><?= h($row['締状況']) ?></span>
                    </td>
                    <td class="table-cell-center">
                        <span><?= ($row['締日'] === "99" ? "月末" : ($row["締日"] . "日")) ?></span>
                    </td>
                    <td class="table-cell-center">
                        <span><?= h($row['処理日時']) ?></span>
                    </td>
                    <td class="table-cell-left">
                        <span><?= h($row['備考']) ?></span>
                    </td>
                    <td class="table-cell-center display-none">
                        <?php if ($row['通知区分'] !== '2'): ?>
                            <?= $this->AspitFood->checkbox('alertKubun_' . $key, ['class' => 'alertKubun', 'checked' => $row['通知区分']]) ?>
                        <?php else: ?>
                            <input type="hidden" class="alertKubun" name="alertKubun_<?= h($key) ?>" value="2">
                        <?php endif; ?>
                    </td>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
    </div>

    <input type="hidden" id="createDateTime" name="createDateTime" value="<?= h($searchFormData['createDateTime']) ?>"/>
    <input type="hidden" id="selectKubunAllCheck" name="selectKubunAllCheck" value="false"/>
    <input type="hidden" id="alertKubunAllCheck" name="alertKubunAllCheck" value="false"/>
    <input type="hidden" id="idNumberOfRow" value="<?= h($numberOfTarget) ?>">
<?php endif; ?>
<?= $this->Form->end(); ?>
<input type="hidden" id="hidResultMode" value="<?= h($resultMode) ?>">
<input type="hidden" id="hidResultMessage" value="<?= h($resultMessage) ?>">