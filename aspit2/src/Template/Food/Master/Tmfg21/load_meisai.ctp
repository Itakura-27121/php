<?php
//インポート
use App\Common\Item\PagingItem;
use App\View\AspitFoodView;

/**
 * 「端数設定画面」の端数設定明細画面のCTPファイル。
 *
 * ・Viewクラス
 * @var AspitFoodView $this
 * ・コントローラーで設定したView変数
 * @var int           $resultCode
 * @var array         $requestData
 * @var PagingItem    $pagingData
 * @version  Rev 24.5.24  V2A9-984 店舗価格マスタの機能追加（s-1291） 新規作成 by 川上
 */
?>

<?php if ($pagingData->total > 0): ?>
    <?= $this->AspitFood->formCreate(NULL, ['id' => 'meisaiForm', 'type' => 'post']); ?>
    <div id="paginationArea_loadMeisai" class="flexbox-flex-start">
        <div class="flexbox-space-between width-full">
            <?= $this->AspitPaginator->create($pagingData, 'loadMeisai_'); ?>
        </div>
    </div>
    <div id="detailArea_loadMeisai">
        <table id="detailTable_loadMeisai" class="detail-table">
            <thead>
            <tr>
                <td class="settingTani">設定単位</td>
                <td class="name">名称</td>
                <td class="hasuDigit">端数桁数</td>
                <td class="hasuShoriKubun">端数処理区分</td>
            </tr>
            </thead>
            <tbody>
            <?php foreach ($pagingData->data as $key => $row): ?>
                <tr>
                    <td class="settingTani">
                        <?php if ($requestData['hasuSettingTani'] === '1'): /* 端数設定単位:企業 */ ?>
                            企業
                        <?php else: /* 端数設定単位:FC */ ?>
                            FCｵｰﾅｰ
                        <?php endif; ?>
                    </td>
                    <td class="name">
                        <span class="name-link link-text"
                              data-hasu-setting-tani="<?= h($requestData['hasuSettingTani']) ?>"
                              data-name="<?= h($row['企業略称']) ?>"
                              data-fc-owner-code="<?= h($row['FCｵｰﾅｰ企業CD']) ?>"
                        >
                        <?= h($row['企業略称']) ?>
                    </td>
                    <td class="hasuDigit">
                        <?php
                        switch ($row['端数桁数']) {
                            case '1':
                                $hasuDigitName = '１円';
                                break;
                            case '2':
                                $hasuDigitName = '小数点第１位';
                                break;
                            case '3':
                                $hasuDigitName = '小数点第２位';
                                break;
                            default: //未設定:
                                $hasuDigitName = '';
                                break;
                        }
                        ?>
                        <span><?= h($hasuDigitName) ?></span>
                    </td>
                    <td class="hasuShoriKubun">
                        <?php
                        switch ($row['端数処理区分']) {
                            case '1':
                                $hasuShoriKubunName = '切捨て';
                                break;
                            case '2':
                                $hasuShoriKubunName = '四捨五入';
                                break;
                            case '3':
                                $hasuShoriKubunName = '切上げ';
                                break;
                            default: //未設定:
                                $hasuShoriKubunName = '';
                                break;
                        }
                        ?>
                        <span><?= h($hasuShoriKubunName) ?></span>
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
            <?php if (($name === 'fcOwner')): ?>
                <?php foreach ($value as $selectValue): ?>
                    <input type="hidden" name="<?= h($name) ?>[]" value="<?= h($selectValue) ?>"/>
                <?php endforeach; ?>
            <?php else: ?>
                <input type="hidden" name="<?= h($name) ?>" value="<?= h($value) ?>"/>
            <?php endif; ?>
        <?php endif; ?>
    <?php endforeach; ?>
    <?php /*▲▲▲ 検索時のパラメータ ▲▲▲*/ ?>

    <?= $this->AspitFood->hidden('detailCount', ['val' => count($pagingData->data)]); ?>
    <?= $this->AspitFood->formEnd(); ?>
<?php endif; ?>
<input type="hidden" id="resultCode_loadMeisai" value="<?= h($resultCode) ?>"/>

