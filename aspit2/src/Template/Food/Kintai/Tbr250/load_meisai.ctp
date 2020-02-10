<?php
//インポート
use App\Common\Enum\Food\FcMode;
use APP\Controller\Food\Kintai\Tbr250Controller;
use App\View\AspitFoodView;

/**
 * 「警告者一覧」の明細画面のCTPファイル。
 *
 * ・Viewクラス
 * @var AspitFoodView $this
 * ・コントローラーで設定したView変数
 * @var string        $fcMode
 * @var bool          $isTenpo
 * @var bool          $isPopup
 * @var int           $resultCode
 * @var array         $requestData
 * @var array         $pageDataList
 * @var array         $firstPageData
 * @var array         $tenpoInfoList
 * @var array         $employeeInfoList
 * @version Rev 19.12.4  No.19_017 警告機能追加(s-939、s-1006) 新規作成 by 廣瀬
 */

//対象期間順の場合の表示用データ作成
$pageDataByTargetPeriod = [];
if ($requestData['displayOrder'] === Tbr250Controller::DISPLAY_ORDER_TARGET_RANGE) {
    foreach ($pageDataList as $item) {
        $pageDataByTargetPeriod[$item['年月日']][] = $item;
    }
}

//表示用従業員区分名称を取得
switch ($requestData['employeeKubun']) {
    case Tbr250Controller::EMPLOYEE_KUBUN_SHAIN:
        $employeeKubunName = '社員';
        break;
    case Tbr250Controller::EMPLOYEE_KUBUN_PA:
        $employeeKubunName = 'PA';
        break;
    case Tbr250Controller::EMPLOYEE_KUBUN_ALL:
        $employeeKubunName = '全員';
        break;
    default:
        $employeeKubunName = '';
        break;
}

?>

<?= $this->AspitFood->formCreate(NULL, ['id' => 'meisaiForm', 'type' => 'post']); ?>
<?= $this->AspitFood->hidden('pageNumber', ['val' => $firstPageData['画面表示用_ページ番号']]); ?>
<div id="detailArea_loadMeisai">
    <div id="searchInfo"
         class="<?= ($isTenpo) ? 'searchInfo-tenpo' : 'searchInfo-honbu'; ?> base-color-border">
        <table class="meisaiHeaderTable">
            <tr>
                <td>対象期間</td>
                <td>：</td>
                <td><?= $firstPageData['対象期間'] ?>
                <td>
            </tr>
            <?php if ($fcMode === FcMode::FC_SEE): ?>
                <tr>
                    <td>企業(R)</td>
                    <td>：</td>
                    <td colspan="3"><?= $firstPageData['企業R名称'] ?></td>
                    <?= $this->AspitFood->hidden('meisaiKigyoCode', ['val' => $firstPageData['企業Rコード']]); ?>
                </tr>
            <?php elseif ($fcMode === FcMode::FC_SER): ?>
                <tr>
                    <td>企業(E)</td>
                    <td>：</td>
                    <td colspan="3"><?= $firstPageData['企業R名称'] ?></td>
                    <?= $this->AspitFood->hidden('meisaiKigyoCode', ['val' => $firstPageData['企業Rコード']]); ?>
                </tr>
            <?php endif; ?>
            <?php if (!$isTenpo): ?>
                <tr>
                    <td>店舗名</td>
                    <td>：</td>
                    <?php if (count($tenpoInfoList) > 1): ?>
                        <td><?= $this->AspitFood->select('meisaiTenpoList', $tenpoInfoList, ['class' => 'width-full', 'multiple' => false, 'val' => $firstPageData['改ページキー']]) ?></td>
                    <?php else: ?>
                        <td><?= reset($tenpoInfoList) ?></td>
                        <?= $this->AspitFood->hidden('meisaiTenpoList', ['val' => key($tenpoInfoList)]); ?>
                    <?php endif ?>
                </tr>
            <?php endif; ?>
            <tr>
                <td>従業員区分</td>
                <td>：</td>
                <td><?= $employeeKubunName ?></td>
                <?php if ($requestData['displayOrder'] === Tbr250Controller::DISPLAY_ORDER_EMPLOYEE): ?>
                    <td>従業員</td>
                    <td>：</td>
                    <?php if (count($employeeInfoList) > 1): ?>
                        <td><?= $this->AspitFood->select('meisaiEmployeeList', $employeeInfoList, ['class' => 'width-full', 'val' => $firstPageData['社員CD']]); ?></td>
                    <?php else: ?>
                        <td><?= reset($employeeInfoList) ?></td>
                        <?= $this->AspitFood->hidden('meisaiEmployeeList', ['val' => key($employeeInfoList)]); ?>
                    <?php endif; ?>
                <?php endif; ?>
            </tr>
            <tr>
                <td>表示区分</td>
                <td>：</td>
                <td><?= $firstPageData['表示区分名称'] ?></td>
            </tr>
            <tr>
                <td>警告表示条件</td>
                <td>：</td>
                <td><?= $firstPageData['警告表示条件'] ?></td>
            </tr>
        </table>
    </div>
    <div class="flexbox-space-between">
        <div>
            <div class="flexbox-space-between">
                <?php if ($firstPageData['画面表示用_ページ番号'] > 1): ?>
                    <div id="pagePrev" class="pagination-button text-button"><span
                                class="pagination-symbol-prev"></span></div>
                <?php endif; ?>
                <?php if ($firstPageData['画面表示用_ページ番号'] < $firstPageData['画面表示用_総ページ数']): ?>
                    <div id="pageNext" class="pagination-button text-button"><span
                                class="pagination-symbol-next"></span></div>
                <?php endif; ?>
                <?php if ($firstPageData['画面表示用_総ページ数'] > 1): ?>
                    <div id="outputAll" class="text-button command-button output-button">全データ出力</div>
                    <div id="outputSelected" class="text-button command-button output-button">選択データ出力</div>
                <?php endif; ?>
                <?php if ($firstPageData['画面表示用_総ページ数'] == 1): ?>
                    <div id="outputCurrent" class="text-button command-button output-button">データ出力</div>
                <?php endif; ?>
            </div>
        </div>
        <div>
            <div class="flexbox-space-between">
                <div id="Tbr020" class="text-button command-button transition-button">勤怠一覧表</div>
                <div id="Tbr040" class="text-button command-button transition-button">勤怠集計表</div>
            </div>
        </div>
    </div>
    <?= $this->AspitFood->formCreate(NULL, ['id' => 'meisaiForm', 'type' => 'post']); ?>
    <div id="detailArea_loadMeisai">
        <table id="detailTable_loadMeisai" class="detail-table">
            <thead>
            <tr>
                <?php if ($requestData['displayOrder'] === Tbr250Controller::DISPLAY_ORDER_EMPLOYEE): ?>
                    <td>年月日</td>
                <?php else: ?>
                    <td>氏名</td>
                <?php endif; ?>
                <td>警告内容</td>
                <td>設定時間</td>
                <td>超過時間</td>
            </tr>
            </thead>
            <tbody>
            <?php if ($requestData['displayOrder'] === Tbr250Controller::DISPLAY_ORDER_EMPLOYEE): ?>
                <?php foreach ($pageDataList as $item): ?>
                    <tr>
                        <td class="meisai-cell-nengappi"><?= $item['年月日'] ?></td>
                        <td class="meisai-cell-warning"><?= $item['警告内容'] ?></td>
                        <td class="meisai-cell-limit-time"><?= $item['警告内容_設定時間'] ?></td>
                        <td class="meisai-cell-overtime"><?= $item['警告内容_超過時間'] ?></td>
                    </tr>
                <?php endforeach; ?>
            <?php else: ?>
                <?php foreach ($pageDataByTargetPeriod as $targetPeriodItem): ?>
                    <tr>
                        <td class="meisai-cell-nengappi" colspan="4"><?= $firstPageData['年月日'] ?></td>
                    </tr>
                    <?php foreach ($targetPeriodItem as $dataItem): ?>
                        <tr>
                            <td class="meisai-cell-name"><?= $dataItem['氏名'] ?></td>
                            <td class="meisai-cell-warning"><?= $dataItem['警告内容'] ?></td>
                            <td class="meisai-cell-limit-time"><?= $dataItem['警告内容_設定時間'] ?></td>
                            <td class="meisai-cell-overtime"><?= $dataItem['警告内容_超過時間'] ?></td>
                        </tr>
                    <?php endforeach; ?>
                <?php endforeach; ?>
            <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>
<?= $this->AspitFood->hidden('fcmode', ['val' => $fcMode]); ?>
<?php /*▼▼▼ 検索時のパラメータ ▼▼▼*/ ?>
<?php
/**
 * meisaiFormに含まれる名称かどうか判定
 *
 * @param string $name 名称
 * @return bool meisaiFormに含まれる名称の場合true
 */
$includeFormName = function (string $name) {
    $nameList = ['pageNumber', 'meisaiTenpoList', 'meisaiEmployeeList'];
    if (in_array($name, $nameList)) {
        return true;
    }
    $prefixList = ['warningList'];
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
<?= $this->AspitFood->formEnd(); ?>

<?php /*▽▽▽ 画面遷移用フォーム ▽▽▽*/ ?>
<?= $this->AspitFood->formCreate(NULL, ['id' => 'pageMoveToTbr020Form', 'type' => 'post', 'url' => '/food/kintai/tbr020']); ?>
<?= $this->AspitFood->hidden('moveFrom', ['val' => 'pageMoveTBR250']); ?>
<?= $this->AspitFood->hidden('criteriaJson', ['val' => json_encode($requestData)]); ?>
<?= $this->AspitFood->hidden('backUrl', ['val' => '/food/kintai/tbr250']); ?>
<?= $this->AspitFood->hidden('fcmode', ['val' => $fcMode]); ?>
<?= $this->AspitFood->hidden('popup', ['val' => $isPopup ? '1' : '0']); ?>

<?= $this->AspitFood->hidden('dateMethod', ['val' => '3']); ?>
<?= $this->AspitFood->hidden('targetDateFrom', ['val' => $requestData['toTbr020SearchTargetDateFrom']]); ?>
<?= $this->AspitFood->hidden('targetDateTo', ['val' => $requestData['toTbr020SearchTargetDateTo']]); ?>
<?= $this->AspitFood->hidden('kigyo', ['val' => isset($requestData['kigyo']) ? $requestData['kigyo'] : '0']); ?>
<?= $this->AspitFood->hidden('tenpo', ['val' => isset($requestData['tenpo']) ? $requestData['tenpo'] : '0']); ?>
<?= $this->AspitFood->hidden('employeeKubun', ['val' => bcsub($requestData['employeeKubun'], '1', 0)]); //勤怠一覧表が[0, 1, 2] 警告者一覧が[1, 2, 3]のため ?>
<?= $this->AspitFood->hidden('employeeCode', ['val' => $requestData['employeeCode']]); ?>
<?= $this->AspitFood->hidden('pageNumber', ['val' => '']); ?>
<?= $this->AspitFood->formEnd(); ?>

<?= $this->AspitFood->formCreate(NULL, ['id' => 'pageMoveToTbr040Form', 'type' => 'post', 'url' => '/food/kintai/tbr040']); ?>
<?= $this->AspitFood->hidden('moveFrom', ['val' => 'pageMoveTBR250']); ?>
<?= $this->AspitFood->hidden('criteriaJson', ['val' => json_encode($requestData)]); ?>
<?= $this->AspitFood->hidden('backUrl', ['val' => '/food/kintai/tbr250']); ?>
<?= $this->AspitFood->hidden('fcmode', ['val' => $fcMode]); ?>
<?= $this->AspitFood->hidden('popup', ['val' => $isPopup ? '1' : '0']); ?>

<?= $this->AspitFood->hidden('dateMethod', ['val' => $requestData['toTbr040DateMethod']]); ?>
<?= $this->AspitFood->hidden('targetGetsudo', ['val' => $requestData['toTbr040SearchTargetGetsudo']]); ?>
<?= $this->AspitFood->hidden('targetDateFrom', ['val' => $requestData['toTbr040SearchTargetDateFrom']]); ?>
<?= $this->AspitFood->hidden('dayList', ['val' => $requestData['toTbr040SearchTargetDateSpan']]); ?>
<?= $this->AspitFood->hidden('kigyo', ['val' => isset($requestData['kigyo']) ? $requestData['kigyo'] : '0']); ?>
<?= $this->AspitFood->hidden('tenpo', ['val' => isset($requestData['tenpo']) ? $requestData['tenpo'] : '0']); ?>
<?= $this->AspitFood->hidden('employeeKubun', ['val' => bcsub($requestData['employeeKubun'], '1', 0)]); //勤怠集計表が[0, 1, 2] 警告者一覧が[1, 2, 3]のため ?>
<?= $this->AspitFood->hidden('pageNumber', ['val' => '']); ?>
<?= $this->AspitFood->formEnd(); ?>

<input type="hidden" id="resultCode_loadMeisai" value="<?= h($resultCode) ?>"/>
