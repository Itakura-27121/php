<?php
//インポート
use App\Common\Item\PagingItem;
use App\View\AspitFoodView;

/**
 * 「得意先特別条件　承認担当者変更画面」の明細画面のCTPファイル。
 *
 * ・Viewクラス
 * @var AspitFoodView $this
 * ・コントローラーで設定したView変数
 * @var int           $resultCode
 * @var array         $requestData
 * @var PagingItem    $pagingData
 * @version  Rev 25.5.30  V2A9-415 得意先特別条件設定を利用したリベート管理機能開発（s-1179） 新規作成 by 山下
 */
//TODO: 各プログラムでは画面設計に合わせて実装してください。不要な場合はファイルごと削除してください。
?>
<?php //TODO:コントローラーに記載
$shiiresakiRepresentative = [
    0 => '',
    1 => 'Bさん',
    2 => 'Cさん'
] ?>
<?php if ($pagingData->total > 0): ?>
    <?= $this->AspitFood->formCreate(NULL, ['id' => 'meisaiForm', 'type' => 'post']); ?>
    <div id="bulkSetShiiresakiRepresentative" class="flexbox-flex-start">
        <span>仕入先担当者一括設定</span>
        <?= $this->AspitFood->select('bulkSetShiiresakiRepresentativeSelect', $shiiresakiRepresentative); ?>
        <div id="loadMeisai_bulkSetShiiresakiRepresentativeBtn" class="pagination-button text-button">ページ内一括設定</div>
    </div>
    <div id="paginationArea_loadMeisai" class="flexbox-space-between width-full">
        <?= $this->AspitPaginator->create($pagingData, 'loadMeisai_'); ?>
    </div>
    <div id="detailArea_loadMeisai">
        <table id="detailTable_loadMeisai" class="detail-table">
            <thead>
            <tr>
                <td class="condition" rowspan="3">状態</td>
                <td class="kigyo-name">企業名称</td>
                <td class="shiiresaki-representative-name">仕入先担当者</td>
                <td class="application-no">申請No</td>
                <td class="requested-date">依頼日</td>
                <td class="response-date">回答希望日</td>
            </tr>
            <tr>
                <td class="tenpo-name">店舗名</td>
                <td class="changed-shiiresaki-representative" rowspan="2">変更後仕入先担当者</td>
                <td class="regular-client" colspan="3">得意先名</td>
            </tr>
            <tr>
                <td class="kigyo-representative-name">企業担当者名</td>
                <td class="product-client" colspan="3">商品名</td>
            </tr>
            </thead>
            <tbody>
            <?php foreach ($pagingData->data as $key => $row): ?>
                <tr>
                    <td class="condition" rowspan="3">
                        承認待ち<?php //TODO:後で消す ?>
                        <?php switch ($row['ステータスCD']) {
                            case '1': ?>
                                未割当
                                <?php break;
                            case '2': ?>
                                未確認
                                <?php break;
                            case '3': ?>
                                確認中
                                <?php break;
                            case '4': ?>
                                承認待ち
                                <?php break;
                            case '5': ?>
                                完了
                                <?php break;
                        }
                        ?>
                    </td>
                    <td class="kigyo-name">
                        企業名（長い名前ーーーーーーーーーーーーーーー）<?php //TODO:後で消す ?>
                        <?= h($row['企業名']) ?>
                    </td>
                    <td class="shiiresaki-representative-name">
                        仕入先担当者（長い名前ーーーーーーーーーーーーーーー）<?php //TODO:後で消す ?>
                        <?= h($row['仕入先担当者']) ?>
                    </td>
                    <td class="application-no">
                        12345678-1<?php //TODO:後で消す ?>
                        <?= h($row['申請No']) ?>
                        <?= $this->AspitFood->hidden('applicationNo_' . $key, ['val' => $row['申請No']]); ?>
                        <?= $this->AspitFood->hidden('subNo_' . $key, ['val' => $row['枝番']]); ?>
                    </td>
                    <td class="requested-date">
                        2025年05月01日<?php //TODO:後で消す ?>
                        <?= h($row['依頼日']) ?>
                    </td>
                    <td class="response-date">
                        2025年05月01日<?php //TODO:後で消す ?>
                        <?= h($row['回答希望日']) ?>
                    </td>
                </tr>
                <tr>
                    <td class="tenpo-name">
                        店舗名（長い名前ーーーーーーーーーーーーーーー）<?php //TODO:後で消す ?>
                        <?= h($row['店舗名']) ?>
                    </td>
                    <td class="changed-shiiresaki-representative" rowspan="2">
                        <?php //TODO:空白 + 得意先特別条件のモジュールと紐ついてるユーザをセレクトボックスに表示 ?>
                        <?= $this->AspitFood->select('shiiresakiRepresentativeLoadMeisai_' . $key, $shiiresakiRepresentative, ['class' => 'shiiresakiRepresentativeLoadMeisai', 'value' => h($row['変更後仕入先担当者CD'])]); ?>
                    </td>
                    <td class="regular-client" colspan="3">
                        （12345678）得意先名（長い名前ーーーーーーーーーーーーーーー）<?php //TODO:後で消す ?>
                        <?= h($row['得意先名']) ?>
                    </td>
                </tr>
                <tr>
                    <td class="kigyo-representative-name">
                        企業担当者名（長い名前ーーーーーーーーーーーーーーー）<?php //TODO:後で消す ?>
                        <?= h($row['企業担当者名']) ?>
                    </td>
                    <td class="product-client" colspan="3">
                        （12345678）商品名（長い名前ーーーーーーーーーーーーーーー）<?php //TODO:後で消す ?>
                        <?= h($row['商品名']) ?>
                    </td>
                </tr>
                <?= $this->AspitFood->hidden('key', ['val' => $key]); ?>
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
    <div id="paginationArea_loadMeisai_bottom" class="flexbox-space-between width-full">
        <?= $this->AspitPaginator->create($pagingData, 'loadMeisai_bottom_'); ?>
    </div>
<?php endif; ?>
<input type="hidden" id="resultCode_loadMeisai" value="<?= h($resultCode) ?>"/>

