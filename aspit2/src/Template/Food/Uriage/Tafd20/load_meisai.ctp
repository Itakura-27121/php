<?php
//インポート
use App\Common\Enum\Food\ExistsFilter;
use App\Common\Item\PagingItem;
use App\View\AspitFoodView;

/**
 * 「日報内訳・明細入力(POS非連動)」の明細画面のCTPファイル。
 *
 * ・Viewクラス
 * @var AspitFoodView $this
 * ・コントローラーで設定したView変数
 * @var int $resultCode
 * @var array $requestData
 * @var PagingItem $pagingData
 * @version  Rev 22.10.12 V2A9-306 売上日報入力の機能追加 新規作成 by 村山
 */
//TODO: 各プログラムでは画面設計に合わせて実装してください。不要な場合はファイルごと削除してください。
//TODO: CSS部分をまだ残している←いずれはすべてCSSファイルに移す
//TODO: オブジェクトの名前も全然付けれていないので後で付ける。
?>

<?php if ($pagingData->total > 0): ?>
    <?= $this->AspitFood->formCreate(NULL, ['id' => 'meisaiForm', 'type' => 'post']); ?>
    <div id="paginationArea_loadMeisai" class="flexbox-space-between">
        <?= $this->AspitPaginator->create($pagingData, 'loadMeisai_', 'ページ内'); ?>
    </div>

    <div style="background-color: #fdfdcb;">
        <div style="background-color: #7E8080;color:white">
            登録済カテゴリデータ
        </div>

        <br><br>

        <?php //1つ目のテーブルしか合計の値を出す処理をしていません?>

        <div id="detailArea_loadMeisai">
            <table id="detailTable_loadMeisai" class="detail-table">
                <thead>
                <tr>
                    <td id="bunruiWidth">JCB</td>
                    <td id="bikouWidth">備考</td>
                    <td>削除</td>
                </tr>
                </thead>
                <tbody>

                <?php $count = 0;
                $testName = 'price'; ?>

                <?php while ($count < 5) :
                    $strName = $testName.$count; ?>

                <tr>
                    <td style="text-align:right">
                        <?= $this->AspitFood->text($strName, 50, ['class' => 'code-from alphabet numeric-10'
                            ,'val' => 0]); ?>
                        円
                    </td>
                    <td>
                        <?= $this->AspitFood->text('bikou', 100, ['class' => 'width-full']); ?>
                    </td>
                    <td>
                        <div id="commandDeleteRow" class="request-action-button text-button">
                            行削除
                        </div>
                    </td>
                </tr>

                <?php $count ++; ?>
                <?php endwhile; ?>

                <td colspan="3" onMousemove="asOnchangeTest();">
                    <div class="flexbox-space-between">
                        <div id="commandAddRow" class="request-action-button text-button">
                            行追加
                        </div>
                        <span>合計</span>
                        <span>
                            <input id ="kensu" value="<?php echo $count?>" disabled>
                            件
                        </span>
                        <span>
                            <input id ="test" value="0" disabled>
                            円
                        </span>
                    </div>
                </td>
                </tr>
                </tbody>
            </table>

            <table id="detailTable_loadMeisai" class="detail-table">
                <thead>
                <tr>
                    <td id="bunruiWidth">VISA</td>
                    <td id="bikouWidth">備考</td>
                    <td>削除</td>
                </tr>
                </thead>
                <tbody>
                <tr>
                    <td style="text-align:right">
                        <?= $this->AspitFood->text('price', 50, ['class' => 'code-from alphabet numeric-10']); ?>
                        円
                    </td>
                    <td>
                        <?= $this->AspitFood->text('bikou', 100, ['class' => 'width-full']); ?>
                    </td>
                    <td>
                        <div id="commandDeleteRow" class="request-action-button text-button">
                            行削除
                        </div>
                    </td>

                </tr>
                <td colspan="3">
                    <div class="flexbox-space-between">
                        <div id="commandAddRow" class="request-action-button text-button">
                            行追加
                        </div>
                        <span>合計</span>
                        <span>〇件</span>
                        <span>円</span>
                    </div>
                </td>
                </tr>
                </tbody>
            </table>

            <table id="detailTable_loadMeisai" class="detail-table">
                <thead>
                <tr>
                    <td id="bunruiWidth">MASTER</td>
                    <td id="bikouWidth">備考</td>
                    <td>削除</td>
                </tr>
                </thead>
                <tbody>
                <td colspan="3">
                    <div class="flexbox-space-between">
                        <div id="commandAddRow" class="request-action-button text-button">
                            行追加
                        </div>
                        <span>合計</span>
                        <span>〇件</span>
                        <span>円</span>
                    </div>
                </td>
                </tbody>
            </table>

            <table id="detailTable_loadMeisai" class="detail-table">
                <thead>
                <tr>
                    <td id="bunruiWidth">小口明細</td>
                    <td id="bikouWidth">品目</td>
                    <td>削除</td>

                </tr>
                </thead>
                <tbody>
                <tr>
                    <td>
                    <span id="detailTable_KoguchiMeisai">
                    <span>
                    <?= $this->AspitFood->text('kounyusaki', 50); ?>
                    </span>
                    <span>
                    <?= $this->AspitFood->select('koguchiGenkin', ['小口現金科目'], ['val' => '0']); ?>
                    </span>
                        <span>
                    <?= $this->AspitFood->text('price', 50, ['class' => 'code-from alphabet numeric-10']); ?>
                    </span>
                    <span>
                    <?= $this->AspitFood->text('price', 50, ['class' => 'code-from alphabet numeric-10']); ?>
                    円
                    </span>
                    </span>
                    </td>
                    <td>
                        <?= $this->AspitFood->text('bikou', 100, ['class' => 'width-full']); ?>
                    </td>
                    <td>
                        <div id="commandDeleteRow" class="request-action-button text-button">
                            行削除
                        </div>
                    </td>
                </tr>
                <td colspan="3">
                    <div class="flexbox-space-between">
                        <div id="commandAddRow" class="request-action-button text-button">
                            行追加
                        </div>
                        <span>合計</span>
                        <span>〇件</span>
                        <span>円</span>
                    </div>
                </td>
                </tr>
                </tbody>
            </table>

            <table id="detailTable_loadMeisai" class="detail-table">
                <thead>
                <tr>
                    <td id="bunruiWidth">入金</td>
                    <td id="bikouWidth">備考</td>
                    <td></td>
                </tr>
                </thead>
                <tbody>
                <tr>
                    <td>
                    <span id="detailTable_NyukinMeisai">
                    <span>
                    <?= $this->AspitFood->text('nyukinMeisai', 50); ?> </span>
                    <Span>
                    <?= $this->AspitFood->text('price', 50, ['class' => 'code-from alphabet numeric-10']); ?>
                    円</Span>
                    </span>
                    </td>
                    <td>
                        <?= $this->AspitFood->text('bikou', 100,['class' => 'width-full']); ?>
                    </td>
                    <td>
                    </td>
                </tr>
                <td colspan="3">
                    <div class="flexbox-space-between">
                        <div id="commandAddRow" class="request-action-button text-button">
                            行追加
                        </div>
                        <span>合計</span>
                        <span>〇件</span>
                        <span>円</span>
                    </div>
                </td>
                </tr>
                </tbody>
            </table>

            <table id="detailTable_loadMeisai" class="detail-table">
                <thead>
                <tr>
                    <td id="bunruiWidth">出金</td>
                    <td id="bikouWidth">摘要</td>
                    <td>削除</td>
                </tr>
                </thead>
                <tbody>
                <tr>
                    <td>
                    <span class="flexbox-space-between" style="margin-right:0px">
                    <span style="margin-right: 20px;">
                    <?= $this->AspitFood->text('shukkinMeisai', 50); ?></span>
                    <span>
                    <?= $this->AspitFood->text('', 50); ?></span>
                    <Span>
                    <?= $this->AspitFood->text('price', 50, ['class' => 'code-from alphabet numeric-10']); ?>
                    円</Span>
                    </span>
                    </td>
                    <td>
                        <?= $this->AspitFood->text('bikou', 100,['class' => 'width-full']); ?>
                    </td>
                    <td>
                        <div id="commandDeleteRow" class="request-action-button text-button">
                            行削除
                        </div>
                    </td>
                </tr>
                <td colspan="3">
                    <div class="flexbox-space-between">
                        <div id="commandAddRow" class="request-action-button text-button">
                            行追加
                        </div>
                        <span>合計</span>
                        <span>〇件</span>
                        <span>円</span>
                    </div>
                </td>
                </tr>
                </tbody>
            </table>


            <br><br>
        </div>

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

