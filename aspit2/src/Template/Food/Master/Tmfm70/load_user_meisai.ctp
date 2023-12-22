<?php
//インポート
use App\Common\Item\PagingItem;
use App\View\AspitFoodView;

/**
 * 「仕入先ユーザ参照可能店舗設定」のユーザ明細画面のCTPファイル。
 *
 * ・Viewクラス
 * @var AspitFoodView $this
 * ・コントローラーで設定したView変数
 * @var int           $resultCode
 * @var array         $requestData
 * @var PagingItem    $pagingData
 * @version  Rev 23.12.12 V2A9-861 トーホー様買掛システム（2次フェーズ）（s-1263） 新規作成 by 山下
 */
//TODO: 各プログラムでは画面設計に合わせて実装してください。不要な場合はファイルごと削除してください。
?>

<?php if ($pagingData->total > 0): ?>
    <?= $this->AspitFood->formCreate(NULL, ['id' => 'meisaiForm', 'type' => 'post']); ?>
    <div id="headerArea_loadUserMeisai" class="flexbox-space-between">
        <?= $this->AspitPaginator->create($pagingData, 'loadUserMeisai_'); ?>
    </div>
    <div id="detailArea_loadUserMeisai">
        <table id="detailTable_loadUserMeisai" class="detail-table">
            <thead>
            <tr>
                <td class="user-id">会員様コード</td>
                <td class="user-name">ユーザ名</td>
                <td class="eigyosho-code">営業所CD</td>
                <td class="eigyosho-name">営業所名</td>
            </tr>
            </thead>
            <tbody>
            <?php foreach ($pagingData->data as $key => $row): ?>
                <tr>
                    <td class="user-id">
                        <span class="link-text" data-user-id="<?= h($row['ﾕｰｻﾞID']); ?>"><?= h($row['ﾕｰｻﾞID']); ?></span>
                        <?= $this->AspitFood->hidden('userId_' . $key, ['value' => h($row['ﾕｰｻﾞID'])]); ?>
                        <?= $this->AspitFood->hidden('eigyosho', ['value' => h($row['店舗CD'])]); ?>
                    </td>
                    <td class="user-name">
                        <span class="link-text" data-user-id="<?= h($row['ﾕｰｻﾞID']); ?>"><?= h($row['ﾕｰｻﾞ名']); ?></span>
                    </td>
                    <td class="eigyosho-code">
                        <?php if ($row['店舗CD'] != 0): ?>
                            <?= h($row['店舗CD']); ?>
                        <?php endif; ?>
                    </td>
                    <td class="eigyosho-name">
                        <?php if ($row['店舗CD'] == 0): ?>
                            営業所なし
                        <?php else: ?>
                            <?= h($row['店舗名称']); ?>
                        <?php endif; ?>
                    </td>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
    </div>
    <div id="footerArea_loadUserMeisai" class="flexbox-space-between">
        <?= $this->AspitPaginator->create($pagingData, 'footer_loadUserMeisai_'); ?>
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
        $prefixList = ['userId_'];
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
<input type="hidden" id="resultCode_loadUserMeisai" value="<?= h($resultCode) ?>"/>

