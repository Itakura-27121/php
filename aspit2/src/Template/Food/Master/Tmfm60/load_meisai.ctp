<?php
//インポート
use App\Common\Enum\Food\ExistsFilter;
use App\Common\Item\PagingItem;
use App\View\AspitFoodView;

/**
 * 「仕入先ユーザ情報」のユーザ明細画面のCTPファイル。
 *
 * ・Viewクラス
 * @var AspitFoodView $this
 * ・コントローラーで設定したView変数
 * @var int           $resultCode
 * @var array         $requestData
 * @var PagingItem    $pagingData
 * @version  Rev 23.11.20 V2A9-861 トーホー様買掛システム（2次フェーズ）（s-1263） 新規作成 by 山下
 */
//TODO: 各プログラムでは画面設計に合わせて実装してください。不要な場合はファイルごと削除してください。
?>

<?php if ($pagingData->total > 0): ?>
    <div id="loadMeisaiHeaderArea_3" class="flexbox-flex-start">
        <div id="colorSampleArea_top" class="meisai-description flexbox-flex-start">
            <div>
                <div class="color-sample user-color"></div>
                <span class="color-description">：利用可能</span>
            </div>
            <div>
                <div class="color-sample user-stop-color"></div>
                <span class="color-description">：利用停止</span>
            </div>
        </div>
    </div>
    <?php if (($requestData['searchUser_filterType']) != "9"): ?>
        <div id="modifyRiyoArea" class="flexbox-flex-start" >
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
    <?= $this->AspitFood->formCreate(NULL, ['id' => 'meisaiForm', 'type' => 'post']); ?>
    <div id="paginationArea_loadMeisai" class="flexbox-space-between">
        <?= $this->AspitPaginator->create($pagingData, 'loadMeisai_', ''); ?>
    </div>
    <div id="detailArea_loadMeisai">
        <table id="detailTable_loadMeisai" class="detail-table">
            <thead>
            <tr>
                <td class="check">選択</td>
                <td class="userid">会員様コード</td>
                <td class="username">ユーザ名</td>
                <td class="e_mail">メールアドレス</td>
                <td class="eigyosho-coad">営業所CD</td>
                <td class="eigyosho-name">営業所名</td>
            </tr>
            </thead>
            <tbody>
            <?php foreach ($pagingData->data as $key => $row): ?>
                <?php if ($row['利用可否'] == "1"): ?>
                    <tr>
                        <td class="check">
                            <?php if (($requestData['searchUser_filterType']) != "9"): ?>
                                <?= $this->AspitFood->checkbox('checkFlag_' . $key, ['class' => 'check', 'checked' => $row['選択']]); ?>
                            <?php endif; ?>
                        </td>
                        <td class="user-id">
                            <span class="link-text" data-user-id="<?= h($row['ﾕｰｻﾞID']); ?>"><?= h($row['ﾕｰｻﾞID']); ?></span>
                            <?= $this->AspitFood->hidden('userId_' . $key, [val => h($row['ﾕｰｻﾞID'])]); ?>
                        </td>
                        <td class="user-name">
                            <span class="link-text" data-user-id="<?= h($row['ﾕｰｻﾞID']); ?>"><?= h($row['ﾕｰｻﾞ名']); ?></span>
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
                <?php else: ?>
                    <tr>
                        <td class="check">
                            <?php if (($requestData['searchUser_filterType']) != "9"): ?>
                                <?= $this->AspitFood->checkbox('checkFlag_' . $key, ['class' => 'check', 'checked' => $row['選択']]); ?>
                            <?php endif; ?>
                        </td>
                        <td class="user-id">
                            <?= h($row['ﾕｰｻﾞID']); ?>
                            <?= $this->AspitFood->hidden('userId_' . $key, [val => h($row['ﾕｰｻﾞID'])]); ?>
                        </td>
                        <td class="user-name">
                            <?= h($row['ﾕｰｻﾞ名']); ?>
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
                <?php endif; ?>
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
        $prefixList = ['checkFlag_','userId_'];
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
        <?= $this->AspitPaginator->create($pagingData, 'loadMeisai_bottom_', ''); ?>
    </div>
    <div id="loadMeisaiFooterArea_2" class="flexbox-flex-start">
        <div id="colorSampleArea_bottom" class="meisai-description flexbox-flex-start">
            <div>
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

