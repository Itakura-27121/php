<?php
//インポート
use App\Common\Item\PagingItem;
use App\View\AspitFoodView;

/**
 * 「仕入先ユーザ参照可能店舗設定」の店舗設定レイヤー明細のCTPファイル。
 *
 * ・Viewクラス
 * @var AspitFoodView $this
 * ・コントローラーで設定したView変数
 * @var int           $resultCode
 * @var array         $requestData
 * @var PagingItem    $pagingData
 * @version  Rev 23.12.12 V2A9-861 トーホー様買掛システム（2次フェーズ）（s-1263） 新規作成 by 山下
 */
?>

<?php if ($pagingData->total > 0): ?>
    <div id="headerArea_loadTenpoSettingMeisai" class="flexbox-flex-start">
        <div class="color">
            <div class="color-sample kigyo-color-sample"></div>
            <span class="color-description">：企業</span>
        </div>
        <div class="color">
            <div class="color-sample checked-color-sample"></div>
            <span class="color-description">：店舗（参照可否設定）</span>
        </div>
        <div class="color">
            <div class="color-sample tenpo-color-sample"></div>
            <span class="color-description">：店舗（参照可能設定不可）</span>
        </div>
    </div>
    <?= $this->AspitFood->formCreate(NULL, ['id' => 'layerForm_loadTenpoSetting', 'type' => 'post']); ?>
    <div id="paginationArea_loadTenpoSettingMeisai" class="flexbox-space-between">
        <?= $this->AspitPaginator->create($pagingData, 'loadTenpoSettingMeisai_'); ?>
    </div>
    <div id="detailArea_loadTenpoSettingMeisai">
        <table id="detailTable_loadTenpoSettingMeisai" class="detail-table">
            <thead>
            <tr>
                <td class="check">参照可能</td>
                <td class="kigyo-code">企業コード</td>
                <td class="kigyo-name">企業名</td>
                <td class="tenpo-code">店舗コード</td>
                <td class="tenpo-name">店舗名</td>
            </tr>
            </thead>
            <tbody>
            <?php foreach ($pagingData->data as $key => $row): ?>
                <?= $this->AspitFood->hidden('rowKigyo_' . $key, ['value' => h($row['企業CD'])]); ?>
                <?= $this->AspitFood->hidden('rowTenpo_' . $key, ['value' => h($row['店舗CD'])]); ?>
                <tr class=<?= $row['店舗CD'] ? ($row['参照可能'] ? 'checked-color' : 'tenpo-color') : 'kigyo-color' ?> id="row_<?= $row['店舗CD'] ?>">
                    <td class="check">
                        <?= $this->AspitFood->checkbox('check_' . $key,
                            ['class'           => 'check',
                             'checked'         => $row['参照可能'],
                             'data-row-id'     => "row_" . $row['店舗CD'],
                             'data-kigyo-code' => $row['企業CD'],
                                $row['店舗CD'] ? ($row['企業参照可能'] ? "" : 'disabled') : ""]); ?>
                    </td>
                    <td class="kigyo-code">
                        <?= h($row['店舗CD'] ? "" : $row['企業CD']) ?>
                    </td>
                    <td class="kigyo-name">
                        <?= h($row['企業名称']) ?>
                    </td>
                    <td class="tenpo-code">
                        <?= h($row['店舗CD'] ?: "") ?>
                    </td>
                    <td class="tenpo-name">
                        <?= h($row['店舗名称']) ?>
                    </td>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
    </div>

    <?php /*▼▼▼ 検索時のパラメータ ▼▼▼*/ ?>
    <?php
    /**
     * layerForm_loadTenpoSettingに含まれる名称かどうか判定
     *
     * @param string $name 名称
     * @return bool layerForm_loadTenpoSettingに含まれる名称の場合true
     */
    $includeFormName = function (string $name) {
        $nameList = ['page', 'limit', 'aspitDummy', 'key', 'detailCount'];
        if (in_array($name, $nameList)) {
            return true;
        }
        $prefixList = ['check_', 'rowKigyo_', 'rowTenpo_'];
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
    <div id="footerArea_loadTenpoSettingMeisai" class="flexbox-space-between">
        <?= $this->AspitPaginator->create($pagingData, 'loadTenpoSettingMeisai_bottom_'); ?>
    </div>
    <div id="footer_loadTenpoSettingMeisai" class="flexbox-flex-start">
        <div class="color">
            <div class="color-sample kigyo-color-sample"></div>
            <span class="color-description">：企業</span>
        </div>
        <div class="color">
            <div class="color-sample checked-color-sample"></div>
            <span class="color-description">：店舗（参照可否設定）</span>
        </div>
        <div class="color">
            <div class="color-sample tenpo-color-sample"></div>
            <span class="color-description">：店舗（参照可能設定不可）</span>
        </div>
    </div>
    <div class="flexbox-flex-end">
        <div class="text-button command-important command-button" id="actionUpdate_loadTenpoSetting">
            更新
        </div>
    </div>
<?php endif; ?>
<input type="hidden" id="resultCode_loadTenpoSettingMeisai" value="<?= h($resultCode) ?>"/>

