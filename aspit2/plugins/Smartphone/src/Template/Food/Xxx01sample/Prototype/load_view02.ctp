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
    <div id="paginationArea" class="flexbox-space-between">
        <?= $this->AspitPaginator->createForSmartphone($pagingData, 'meisai_'); ?>
    </div>
    <div id="detailArea">
        <table id="detailTable" class="detail-table">
            <thead>
            <tr>
                <td>コード</td>
                <td>名称</td>
            </tr>
            </thead>
            <tbody>
            <?php foreach ($pagingData->data as $key => $row): ?>
                <tr>
                    <td>
                        <span><?= h($row['プロトタイプCD']) ?></span>
                        <?= $this->AspitFood->hidden('protoCode_' . $key, ['val' => $row['プロトタイプCD']]); ?>
                    </td>
                    <td>
                        <?= $this->AspitFood->text('protoName_' . $key, 30, ['class' => 'width-full', 'val' => $row['プロトタイプ名称']]); ?>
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
<?php endif; ?>
<input type="hidden" id="resultCode" value="<?= h($resultCode) ?>"/>
