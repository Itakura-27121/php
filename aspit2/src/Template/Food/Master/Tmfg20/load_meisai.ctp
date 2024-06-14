<?php
//インポート
use App\Common\Enum\Food\ExistsFilter;
use App\Common\Item\PagingItem;
use App\View\AspitFoodView;

/**
 * 「店舗価格マスタ」の明細画面のCTPファイル。
 *
 * ・Viewクラス
 * @var AspitFoodView $this
 * ・コントローラーで設定したView変数
 * @var int           $resultCode
 * @var array         $requestData
 * @var PagingItem    $pagingData
 * @version  Rev 24.5.24  V2A9-984 店舗価格マスタの機能追加（s-1291） 新規作成 by 川上
 */
//TODO: 各プログラムでは画面設計に合わせて実装してください。不要な場合はファイルごと削除してください。
?>

<?php if ($pagingData->total > 0): ?>
    <?= $this->AspitFood->formCreate(NULL, ['id' => 'meisaiForm', 'type' => 'post']); ?>
    <div id="meisai_note">※「適用後単価」は目安です。食材設定によっては、実際の単価と異なる場合があります。</div>
    <div id="paginationArea_loadMeisai" class="flexbox-flex-start">
        <div class="flexbox-space-between width-full">
            <?= $this->AspitPaginator->create($pagingData, 'loadMeisai_'); ?>
        </div>
    </div>
    <div id="detailArea_loadMeisai">
        <table id="detailTable_loadMeisai" class="detail-table">
            <thead>
            <tr>
                <td rowspan="2" class="taniSetting">単位設定</td>
                <td rowspan="2" class="code">コード</td>
                <td rowspan="2" class="name">名称【規格】</td>
                <?php /* ▼▼▼ TODO: 検索表示指定で 食材 選択時　*/ ?>
                <td colspan="3" class="shokuzaiMaster">マスタ情報</td>
                <?php /* ▲▲▲ TODO: 検索表示指定で・・　<?php endif; ?>　*/ ?>
                <td colspan="3" class="currentData">現情報</td>
                <td colspan="4" class="newData">新情報</td>
            </tr>
            <tr>
                <?php /* ▼▼▼ TODO: 検索表示指定で 食材 選択時　*/ ?>
                <td class="masterTanka">マスタ単価</td>
                <td class="tankaStartDate_new">新単価開始日</td>
                <td class="masterTanka_new">新マスタ単価</td>
                <?php /* ▲▲▲ TODO: 検索表示指定で・・　<?php endif; ?>　*/ ?>
                <td class="settingKubun">設定区分</td>
                <td class="priceSetting">価格設定</td>
                <td class="appliedTanka">適用後単価</td>
                <td class="applyStartDate_new">適用開始日</td>
                <td class="settingKubun_new">設定区分</td>
                <td class="priceSetting_new">価格設定</td>
                <td class="appliedTanka_new">適用後単価</td>
            </tr>
            </thead>
            <tbody>
            <?php foreach ($pagingData->data as $key => $row): ?>
                <?php /* ▼▼▼ TODO: 単位設定によって背景色を変える */ ?>
                <tr class="cell_field_fcOwner_tenpo">
                    <td class="taniSetting cell_field">
                        <span>FCｵｰﾅｰ</span>
                        <input type="hidden" name="key" value="<?= h($key) ?>"/>
                        <?= $this->AspitFood->hidden('taniSetting_' . $key, ['val' => $row['プロトタイプCD']]); ?>
                    </td>
                    <td class="code">
                        <span class="code-link link-text">9999999999999</span>
                        <?= $this->AspitFood->hidden('code_' . $key, ['val' => $row['プロトタイプCD']]); ?>
                    </td>
                    <td class="name">
                        <span class="name-link link-text">あいうえおかきくけこさしすせそたちつてとなにぬねの</span>
                        <?= $this->AspitFood->hidden('name_' . $key, ['val' => $row['プロトタイプ名称']]); ?>
                    </td>
                    <?php /* ▼▼▼ TODO: 検索表示指定で 食材 選択時　*/ ?>
                    <td class="masterTanka">1234567890</td>
                    <td class="tankaStartDate_new">9999/99/99</td>
                    <td class="masterTanka_new">1234567890</td>
                    <?php /* ▲▲▲ TODO: 検索表示指定で・・　<?php endif; ?>　*/ ?>
                    <td class="settingKubun">UP率(%)</td>
                    <td class="priceSetting">1234567890％</td>
                    <td class="appliedTanka">1234567890</td>
                    <td class="applyStartDate_new">9999/99/99</td>
                    <td class="settingKubun_new">UP率(%)N</td>
                    <td class="priceSetting_new">1234567890％N</td>
                    <td class="appliedTanka_new">1234567890N</td>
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
            <input type="hidden" name="<?= h($name) ?>" value="<?= h($value) ?>"/>
        <?php endif; ?>
    <?php endforeach; ?>
    <?php /*▲▲▲ 検索時のパラメータ ▲▲▲*/ ?>

    <?= $this->AspitFood->hidden('detailCount', ['val' => count($pagingData->data)]); ?>
    <?= $this->AspitFood->formEnd(); ?>
<?php endif; ?>
<input type="hidden" id="resultCode_loadMeisai" value="<?= h($resultCode) ?>"/>

