<?php
//インポート
use App\Common\Item\PagingItem;
use App\View\AspitFoodView;

/**
 * 「仕入先ユーザ情報」のユーザ明細画面のCTPファイル。
 *
 * ・Viewクラス
 * @var AspitFoodView  $this
 * ・コントローラーで設定したView変数
 * @var int            $resultCode
 * @var array          $requestData
 * @var PagingItem     $pagingData
 * @var existCheckFlag $existCheckFlag
 * @version  Rev 23.11.20 V2A9-861 トーホー様買掛システム（2次フェーズ）（s-1263） 新規作成 by 山下
 */
?>

<?php if ($pagingData->total > 0): ?>
    <div id="loadMeisaiHeaderArea_3" class="flexbox-flex-start">
        <div id="color-description" class="meisai-description flexbox-flex-start">
            <div class="color-description-user">
                <div class="color-sample user-color"></div>
                <span class="color-description">：利用可能</span>
            </div>
            <div>
                <div class="color-sample user-stop-color"></div>
                <span class="color-description">：利用停止</span>
            </div>
        </div>
        <?php if (($requestData['searchUser_filterType']) != "9"): ?>
            <div id="modifyUseArea" class="flexbox-flex-start">
                <?php if (($requestData['searchUser_filterType']) != "1"): ?>
                    <div id="actionUseStart" class="text-button action-button">
                        利用開始
                    </div>
                <?php else: ?>
                    <div id="actionUseStop" class="text-button action-button">
                        利用停止
                    </div>
                <?php endif; ?>
            </div>
        <?php endif; ?>
    </div>
    <?= $this->AspitFood->formCreate(NULL, ['id' => 'meisaiForm', 'type' => 'post']); ?>
    <div id="paginationArea_loadMeisai" class="flexbox-space-between">
        <?= $this->AspitPaginator->create($pagingData, 'loadMeisai_'); ?>
    </div>
    <div id="detailArea_loadMeisai">
        <table id="detailTable_loadMeisai" class="detail-table">
            <thead>
            <tr>
                <td class="check">選択</td>
                <td class="user-id">会員様コード</td>
                <td class="user-name">ユーザ名</td>
                <td class="mail-address">メールアドレス</td>
                <td class="eigyosho-code">営業所CD</td>
                <td class="eigyosho-name">営業所名</td>
            </tr>
            </thead>
            <tbody>
            <?php foreach ($pagingData->data as $key => $row): ?>
                <tr class="<?= ($row['利用可否'] == "1") ? 'user-start-color' : 'user-stop-color' ?>">
                    <td class="check">
                        <?php if (($requestData['searchUser_filterType']) != "9"): ?>
                            <?= $this->AspitFood->checkbox('checkFlag_' . $key, ['class' => 'check', 'checked' => $row['選択']]); ?>
                        <?php endif; ?>
                    </td>
                    <td class="user-id">
                        <?php if ($row['利用可否'] == "1"): ?>
                            <span class="link-text" data-user-id="<?= h($row['ﾕｰｻﾞID']); ?>"><?= h($row['ﾕｰｻﾞID']); ?></span>
                        <?php else: ?>
                            <?= h($row['ﾕｰｻﾞID']); ?>
                        <?php endif; ?>
                        <?= $this->AspitFood->hidden('userId_' . $key, ['value' => h($row['ﾕｰｻﾞID'])]); ?>
                    </td>
                    <td class="user-name">
                        <?php if ($row['利用可否'] == "1"): ?>
                            <span class="link-text" data-user-id="<?= h($row['ﾕｰｻﾞID']); ?>"><?= h($row['ﾕｰｻﾞ名']); ?></span>
                        <?php else: ?>
                            <?= h($row['ﾕｰｻﾞ名']); ?>
                        <?php endif; ?>
                    </td>
                    <td class="mail-address">
                        <?= h($row['ﾒｰﾙｱﾄﾞﾚｽ']); ?>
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
        $prefixList = ['checkFlag_', 'userId_'];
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
    <div id="paginationArea_loadMeisai_bottom" class="flexbox-space-between">
        <?= $this->AspitPaginator->create($pagingData, 'loadMeisai_bottom_'); ?>
    </div>
    <div id="loadMeisaiFooterArea_2" class="flexbox-flex-start">
        <div id="colorSampleArea_bottom" class="meisai-description flexbox-flex-start">
            <div class="color-description-user">
                <div class="color-sample user-color"></div>
                <span class="color-description">：利用可能</span>
            </div>
            <div>
                <div class="color-sample user-stop-color"></div>
                <span class="color-description">：利用停止</span>
            </div>
        </div>
    </div>

    <?= $this->AspitFood->hidden('detailCount', ['val' => count($pagingData->data)]); ?>
    <?= $this->AspitFood->formEnd(); ?>
<?php endif; ?>
<input type="hidden" id="resultCode_loadMeisai" value="<?= h($resultCode) ?>"/>
<input type="hidden" id="existCheckFlag_loadMeisai" value="<?= h($existCheckFlag) ?>">

