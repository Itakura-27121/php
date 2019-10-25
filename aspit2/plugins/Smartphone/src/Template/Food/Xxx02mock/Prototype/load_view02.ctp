<?php
//インポート
use App\Common\Item\PagingItem;
use App\View\AspitFoodView;

/**
 * ・Viewクラス
 * @var AspitFoodView $this
 * ・コントローラーで設定したView変数
 * @var PagingItem    $pagingData
 * @var int           $resultCode
 * @var mixed[]       $meisaiFormData
 */
//TODO: 各プログラムでは画面設計に合わせて実装してください。不要な場合はファイルごと削除してください。
?>

<?php if ($pagingData->total > 0): ?>
    <?= $this->AspitFood->formCreate(NULL, ['id' => 'meisaiForm', 'type' => 'post']); ?>
    <?php if (!$meisaiFormData['infiniteScroll']): ?>
        <div id="paginationArea" class="flexbox-space-between">
            <?= $this->AspitPaginator->createForSmartphone($pagingData, 'meisai_'); ?>
            <input type="hidden" id="meisai_infiniteScroll" name="infiniteScroll" value="0"/>
        </div>
    <?php endif; ?>
    <div id="detailArea">
        <table id="detailTable" class="detail-table">
            <thead>
            <tr>
                <td>コード</td>
                <td>名称</td>
            </tr>
            </thead>
            <tbody id="detailTableBody">
            <?php foreach ($pagingData->data as $key => $row): ?>
                <tr>
                    <td>
                        <span><?= h($row['プロトタイプCD']) ?></span>
                        <?= $this->AspitFood->hidden('protoCode_' . $key, ['val' => $row['プロトタイプCD']]); ?>
                    </td>
                    <td>
                        <?php if ($meisaiFormData['infiniteScroll']): ?>
                            <span><?= h($row['プロトタイプ名称']) ?></span>
                        <?php else: ?>
                            <?= $this->AspitFood->text('protoName_' . $key, 30, ['class' => 'width-full', 'val' => $row['プロトタイプ名称']]); ?>
                        <?php endif; ?>
                        <input type="hidden" name="key" value="<?= h($key) ?>"/>
                        <?= $this->AspitFood->hidden('deleteFlag_' . $key, ['val' => 0]); ?>
                        <?= $this->AspitFood->hidden('protoKubun_' . $key, ['val' => $row['プロトタイプ区分']]); ?>
                        <?= $this->AspitFood->hidden('protoAmount_' . $key, ['val' => $row['プロトタイプ数量']]); ?>
                        <?= $this->AspitFood->hidden('protoRate_' . $key, ['val' => $row['プロトタイプ倍率']]); ?>
                        <?= $this->AspitFood->hidden('protoFileName_' . $key, ['val' => $row['プロトタイプファイル名']]); ?>
                    </td>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
    </div>

    <?php /*▼▼▼ 検索時のパラメータ ▼▼▼*/ ?>
    <input type="hidden" name="protoCodeFrom" value="<?= h($meisaiFormData['protoCodeFrom']) ?>"/>
    <input type="hidden" name="protoCodeTo" value="<?= h($meisaiFormData['protoCodeTo']) ?>"/>
    <input type="hidden" name="protoCodeList" value="<?= h($meisaiFormData['protoCodeList']) ?>"/>
    <input type="hidden" name="protoCodeMethod" value="<?= h($meisaiFormData['protoCodeMethod']) ?>"/>
    <?php /*▲▲▲ 検索時のパラメータ ▲▲▲*/ ?>
    <input type="hidden" name="createDateTime" value="<?= h($meisaiFormData['createDateTime']) ?>"/>

    <?= $this->AspitFood->hidden('detailCount', ['val' => count($pagingData->data)]); ?>
    <?= $this->AspitFood->formEnd(); ?>
    <?php if ($meisaiFormData['infiniteScroll']): ?>
        <div id="meisaiFormScrollTrigger">
            <?= $this->AspitFood->formCreate(NULL, ['id' => 'infiniteForm', 'type' => 'post']); ?>
            <input type="hidden" name="createDateTime" value="<?= h($meisaiFormData['createDateTime']) ?>"/>
            <input type="hidden" id="meisai_page" name="page" value="<?= h($pagingData->page) ?>"/>
            <input type="hidden" id="meisai_maxpage" name="maxpage" value="<?= h($pagingData->maxpage) ?>"/>
            <input type="hidden" id="meisai_limit" name="limit" value="<?= h($pagingData->limit) ?>"/>
            <input type="hidden" id="meisai_infiniteScroll" name="infiniteScroll" value="1"/>
            <?= $this->AspitFood->formEnd(); ?>
            <div class="flexbox-center">
                <?= $this->Html->image('icon/LoadingWait.gif') . PHP_EOL; ?>
            </div>
        </div>
    <?php endif; ?>
<?php endif; ?>
<input type="hidden" id="resultCode" value="<?= h($resultCode) ?>"/>
