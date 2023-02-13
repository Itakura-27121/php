<script>
  arrPostParams = <?= json_encode($arrPostParams) ?>;
  arrOmoteData = <?= json_encode($arrOmoteData) ?>;
  objHelperPagingData_data = <?= json_encode($objHelperPagingData->data) ?>;
  intFileCounter = <?= $intFileCounter ?>;
  strTitleName = "<?= $strTitleName ?>";
  intUploadSizeData = <?=$strUploadSizeData ?>
</script>
<?php
//画面毎のcss、jsはここで指定
$this->append('localCss', $this->Html->css('food/seikyu/asuw009.css',['timestamp' => 'force']));
$this->append('localScripts', $this->Html->script('food/seikyu/asuw009.js',['timestamp' => 'force']));
use App\Common\Enum\Food\Seikyu\OnOff;
use App\Common\Enum\Food\Seikyu\UketoriStatus;
?>
<div class="main_inner">
  <div class="tabs">
    <div style="display: flex; justify-content: space-between;">
      <div style="display: flex;">
        <label class="tab_item active">請求書おもて</label>
        <label class="tab_item" onclick="move('tenpo');">店舗・部門明細</label>
        <label class="tab_item" onclick="move('shohin');">商品明細</label>
        <label class="tab_item" onclick="move('rireki');">改訂履歴</label>
      </div>
      <div style="display: flex; gap: 30px;">
        <?php if(!$arrOmoteData['削除ﾌﾗｸﾞ']): ?>
        <a href="javascript:void(0);" id="btn_preview" name="btn_preview" class="btn btn_green" onClick="previewPdf('<?= $arrPostParams["hid_seikyusyo_no"] ?>','<?= $arrPostParams["hid_kaitei_no"] ?>','<?= $arrPostParams["hid_riyosya_kbn"] ?>','<?= $arrPostParams["hid_kaiso1_cd"] ?>');">プレビュー</a>
        <?php endif ?>
        <a href="javascript:void(0);" id="btn_back" name="btn_back" class="btn btn_lightgray">戻る</a>
      </div>
    </div>
    <div class="contents">
      <div class="contents_inner">
        <?php //相関エラー表示 ?>
        <?php if(!empty($arrErrorList['area'])): ?>
          <div class='error_area' style="font-size: 2em;">
            <ul>
              <li><?= implode('</li><li>', h($arrErrorList['area'])) ?></li>
            </ul>
          </div>
          <?php elseif(!empty($arrSuccessList)): ?>
            <div class='success_area'>
              <ul>
                <li><?= implode('</li><li>', $arrSuccessList) ?></li>
              </ul>
            </div>
        <?php endif; ?>

          <div style="display: flex;">
            <div class='search_conditions_area nomargin' style="flex-basis: 50%;">
              <dl class="table_input">
                <dt>
                  発行側　階層１
                  <?= $this->AspitSeikyu->setHelpMessage($arrHelpMessageList, "1") ?>
                </dt>
                <dd class="item1 flex">
                  <label for="hakko_kaisou1" class="w100">
                    <input type="text" name="hakko_kaisou1" class="txt w100 disabled" value="<?= h($arrOmoteData['発行側　階層１CD']) ?>　<?= h($arrOmoteData['発行側　階層１名称']) ?>" readonly>
                  </label>
                </dd>
                <dt>
                  発行側　階層２
                  <?= $this->AspitSeikyu->setHelpMessage($arrHelpMessageList, "2") ?>
                </dt>
                <dd class="item1 flex">
                  <label for="hakko_kaisou2" class="w100">
                  <input type="text" name="hakko_kaisou2" class="txt w100 disabled" value="<?= ($arrOmoteData['発行側　階層２CD'] !== "0") ? h($arrOmoteData['発行側　階層２CD'] . " " . $arrOmoteData['発行側　階層２名称']): "" ?>" readonly>
                  </label>
                </dd>
                <dt>
                  階層１
                  <?= $this->AspitSeikyu->setHelpMessage($arrHelpMessageList, "3") ?>
                </dt>
                <dd class="item1 flex">
                  <label for="kaisou1" class="w100">
                    <input type="text" name="kaisou1" class="txt w100 disabled" value="<?= h($arrOmoteData['階層１CD'] . " " . $arrOmoteData['階層１名称']) ?>" readonly>
                  </label>
                </dd>
                <dt>
                  階層２
                  <?= $this->AspitSeikyu->setHelpMessage($arrHelpMessageList, "4") ?>
                </dt>
                <dd class="item1 flex">
                  <label for="kaisou2" class="w100">
                    <input type="text" name="kaisou2" class="txt w100 disabled" value="<?= ($arrOmoteData['階層２CD'] !== "0") ? h($arrOmoteData['階層２CD'] . " " . $arrOmoteData['階層２名称']): "" ?>" readonly>
                  </label>
                </dd>
                <dt>
                  階層３
                  <?= $this->AspitSeikyu->setHelpMessage($arrHelpMessageList, "5") ?>
                </dt>
                <dd class="item1 flex">
                  <label for="kaisou3" class="w100">
                    <input type="text" name="kaisou2" class="txt w100 disabled" value="<?= ($arrOmoteData['階層３CD'] !== "0") ? h($arrOmoteData['階層３CD'] . " " . $arrOmoteData['階層３名称']): "" ?>" readonly>
                  </label>
                </dd>
              </dl>
              <dl class="table_input table_margin">
                <dt>
                  請求書番号
                </dt>
                <dd class="item1 flex">
                  <label for="seikyuNo" class="w30">
                    <input type="text" name="seikyuNo" class="txt w100 disabled" value="<?= h($arrOmoteData['請求書番号']) ?>" readonly>
                  </label>
                  <label for="kaiteiNo" class="w10">
                    <input type="text" name="kaiteiNo" class="txt w100 disabled txt_center" value="<?= h($arrOmoteData['改訂番号']) ?>" readonly>
                  </label>
                </dd>
                <dt>
                  公開日時
                </dt>
                <dd class="item1 flex">
                  <label for="koukaiDate" class="w40">
                    <input type="text" name="koukaiDate" class="txt w100 disabled" value="<?= h($arrOmoteData['公開日時']) ?>" readonly>
                  </label>
                </dd>
                <dt>
                  書式
                  <?= $this->AspitSeikyu->setHelpMessage($arrHelpMessageList, "6") ?>
                </dt>
                <dd class="item1 flex">
                  <label for="shoshiki" class="w80">
                    <input type="text" name="shoshiki" class="txt w100 disabled" value="<?= h($arrOmoteData['書式']) ?>" readonly>
                  </label>
                </dd>
                <dt>
                  消費税計算単位
                </dt>
                <dd class="item1 flex">
                  <label for="seikyu_tax_unit" class="w80">
                    <input type="text" name="seikyu_tax_unit" class="txt w100 disabled" value="<?= h($arrOmoteData['消費税計算単位']) ?>" readonly>
                  </label>
                </dd>
              </dl>
            </div>

            <div class="list_area" style="flex-basis: 50%;">
              <div class="label_area">
              <?php
                switch($arrOmoteData['ステータスラベル']):
                  case "公開予約":
                    $color = "deepskyblue";
                    break;
                  case "差戻（発行）":
                    $color = "hotpink";
                    break;
                  case "差戻":
                    $color = "magenta";
                    break;
                  case "承認完了":
                    $color = "blue";
                    break;
                  case "承認中":
                    $color = "deepskyblue";
                    break;
                  case "既読":
                    $color = "green";
                    break;
                  case "未読":
                    $color = "gold";
                    break;
                  case "削除":
                    $color = "red";
                    break;
                  default:
                    $color = "white";
                endswitch;
              ?>
                <div class="statuslabel" style="background-color: <?= $color ?>;"><?= $arrOmoteData['ステータスラベル'] ?></div>
              </div>
              <?php $strUpdateShouninflowId = "" //担当者更新用承認ﾌﾛｰIDセット変数 ?>
              <?php if($arrOmoteData['承認ﾌﾛｰ利用有無'] === OnOff::ON): ?>
              <div style="width: 0; margin-left: auto;">
                <?php $intShoninRootDataCount = count($arrShoninRoot) ?>
                <?php foreach($arrShoninRoot as $arrShoninRootData): ?>
                <?php
                //担当者更新用承認ﾌﾛｰIDセット＊最終のIDがセットされる
                $strUpdateShouninflowId = $arrShoninRootData['ID'];
                $bolNewTag = false;
                if($arrShoninRootData['ﾘﾋﾞｼﾞｮﾝ'] == $intShoninRootDataCount) $bolNewTag = true;
                ?>
                <div class="shoninrootdiv" style="z-index: <?= $arrShoninRootData['ﾘﾋﾞｼﾞｮﾝ'] ?>;">
                  <div class="shoninroottag <?php if($bolNewTag) echo "activeTag" ?>" style="margin-left: <?= ($arrShoninRootData['ﾘﾋﾞｼﾞｮﾝ'] - 1) * 50 ?>px;"><?= $arrShoninRootData['ﾘﾋﾞｼﾞｮﾝ'] ?></div>
                  <table style="background-color: white;">
                    <colgroup>
                      <col class='w65'><!-- 承認担当者 -->
                      <col class='w15'><!-- 状態 -->
                      <col class='w10'><!-- ｺﾒﾝﾄ -->
                      <col class='w10'><!-- ボタン -->
                    </colgroup>
                    <thead class="table_thead">
                      <tr>
                        <th>承認担当者</th>
                        <th>状態</th>
                        <th>ｺﾒﾝﾄ</th>
                        <th>&nbsp;</th>
                      </tr>
                    </thead>
                    <tbody class='table_body odd'>
                      <?php for($i=1; $i<6; $i++): ?>
                      <tr class='table_tr'>
                        <td style="padding: 2px;">
                          <?= $arrShoninRootData['承認担当者名_' . $i] ?>
                        </td>
                        <td style="padding: 2px;">
                          <?= $arrShoninRootData['状態_' . $i] ?>
                        </td>
                        <td class="txt_center" style="padding: 2px;">
                          <?php if($arrShoninRootData['コメント_' . $i] !== ''): ?>
                            <div class="syonin_comment tooltip" title="<?= h(nl2br($arrShoninRootData['コメント_' . $i])) ?>"></div>
                          <?php else: ?>
                            <div style="width: 25px; height: 25px;">&nbsp;</div>
                          <?php endif ?>
                        </td>
                        <td style="padding: 2px;">
                          <?php if($this->AspitSeikyu->chkFncAuth("asuw009", "app")): ?>
                            <?php if(($i === 1 || $arrShoninRootData['承認担当者名_' . $i] !== '') && $bolNewTag && $arrShoninRootData['状態_' . $i] == ""): ?>
                              <a href="javascript:void(0);" class="btn btn_gray no_loading tanto_change<?= $i ?>" style="width: 40px; height: 20px;">変更</a>
                            <?php else: ?>
                              <div style="width: 40px; height: 20px;">&nbsp;</div>
                            <?php endif ?>
                          <?php endif ?>
                        </td>
                      </tr>
                      <?php endfor ?>
                    </tbody>
                  </table>
                </div>
                <?php endforeach ?>
              </div>
              <?php endif ?>
            </div>
          </div>

          <dl class="table_input intable table_margin">
            <dt>
              振込先
            </dt>
            <dd class="item1 table">
              <div class="flex">
                <table class="table_label">
                  <colgroup>
                    <col class='w25'><!-- 金融機関 -->
                    <col class='w25'><!-- 支店 -->
                    <col class='w12'><!-- 口座種別 -->
                    <col class='w19'><!-- 口座番号 -->
                    <col class='w19'><!-- 口座名 -->
                  </colgroup>
                  <thead class="table_thead">
                    <tr>
                      <th>金融機関</th>
                      <th>支店</th>
                      <th>口座種別</th>
                      <th>口座番号</th>
                      <th>口座名</th>
                    </tr>
                  </thead>
                  <tbody class='table_body odd'>
                    <tr class='table_tr'>
                      <td>
                        <label for="kinyuCd">
                          <input type="text" name="kinyuCd" class="txt disabled" value="(<?= h($arrOmoteData['振込先-金融機関CD']) ?>)<?= h($arrOmoteData['振込先-金融機関名']) ?>" readonly>
                        </label>
                      </td>
                      <td>
                        <label for="shitenCd">
                          <input type="text" name="shitenCd" class="txt disabled" value="(<?= h($arrOmoteData['振込先-支店CD']) ?>)<?= h($arrOmoteData['振込先-支店名']) ?>" readonly>
                        </label>
                      </td>
                      <td>
                        <label for="kouzaShubetsu">
                          <input type="text" name="kouzaShubetsu" class="txt disabled" value="<?= h($arrOmoteData['振込先-口座種別']) ?>" readonly>
                        </label>
                      </td>
                      <td>
                        <label for="kouzaNo">
                          <input type="text" name="kouzaNo" class="txt disabled" value="<?= h($arrOmoteData['振込先-口座番号']) ?>" readonly>
                        </label>
                      </td>
                      <td>
                        <label for="kouzaName">
                          <input type="text" name="kouzaName" class="txt disabled" value="<?= h($arrOmoteData['振込先-口座名']) ?>" readonly>
                        </label>
                      </td>
                    </tr>
                  </tbody>
                </table>
              </div>
            </dd>
            <dt>
              入金方法
            </dt>
            <dd class="item1 flex notable">
              <label for="nyukinHoho" class="w15">
                <input type="text" name="nyukinHoho" class="txt w100 disabled" value="<?= h($arrOmoteData['入金方法']) ?>" readonly>
              </label>
            </dd>
            <dt>
              締日
            </dt>
            <dd class="item1 flex notable">
              <label for="shimebi" class="w15">
                <input type="text" name="shimebi" class="txt w100 disabled" value="<?= h($arrOmoteData['締日']) ?>" readonly>
              </label>
            </dd>
            <dt>
            <?php if(empty($arrOmoteData['入金期限（タイトル）'])): ?>
              お支払期限
            <?php else: ?>
              <?= h($arrOmoteData['入金期限（タイトル）']) ?>
            <?php endif; ?>
            </dt>
            <dd class="item1 flex notable">
              <label for="nyukinKigen" class="w15">
                <input type="text" name="nyukinKigen" class="txt w100 disabled" value="<?= h($arrOmoteData['入金期限']) ?>" readonly>
              </label>
            </dd>
            <dt>
              請求書文言
            </dt>
            <dd class="item1 flex notable">
              <input type="text" class="txt w100 disabled" value="<?= h($arrOmoteData['請求書文言']) ?>" readonly>
            </dd>
          </dl>

          <dl class="table_input table_margin">
            <dt>
            <?php if(empty($arrOmoteData['請求金額（タイトル）'])): ?>
              ご請求金額（税込）
            <?php else: ?>
              <?= h($arrOmoteData['請求金額（タイトル）']) ?>
            <?php endif; ?>
          </dt>
            <dd class="item1 flex notable">
              <label for="seikyuKingaku" class="w30">
                <input type="text" name="seikyuKingaku" class="txt w100 disabled txt_area2 font_size2 num" value="<?= h(number_format($arrOmoteData['ご請求金額（税込）'])) ?>" readonly>
              </label>
            </dd>
          </dl>
          <dl class="table_input nolabel table_margin">
            <dd class="item1 table" style="width: 100%; padding-left: 0;">
              <div class="flex">
                <div>
                  <table class="w100 table_label">
                    <colgroup>
                      <col class='w20'><!-- 前回ご請求金額 -->
                      <col class='w20'><!-- 前回ご入金金額 -->
                      <col class='w20'><!-- 調整金額 -->
                      <col class='w20'><!-- 差引繰越金額 -->
                      <col class='w20'><!-- *************** -->
                    </colgroup>
                    <thead class="table_thead">
                      <tr>
                        <?php if(empty($arrOmoteData['前回請求金額（タイトル）'])): ?>
                          <th>前回ご請求金額</th>
                        <?php else: ?>
                          <th><?= h($arrOmoteData['前回請求金額（タイトル）']) ?></th>
                        <?php endif; ?>
                        <?php if(empty($arrOmoteData['前回入金額（タイトル）'])): ?>
                          <th>前回ご入金金額</th>
                        <?php else: ?>
                          <th><?= h($arrOmoteData['前回入金額（タイトル）']) ?></th>
                        <?php endif; ?>
                        <?php if(empty($arrOmoteData['調整金額（タイトル）'])): ?>
                          <th>調整金額</th>
                        <?php else: ?>
                          <th><?= h($arrOmoteData['調整金額（タイトル）']) ?></th>
                        <?php endif; ?>
                        <?php if(empty($arrOmoteData['差引繰越金額（タイトル）'])): ?>
                          <th>差引繰越金額</th>
                        <?php else: ?>
                          <th><?= h($arrOmoteData['差引繰越金額（タイトル）']) ?></th>
                        <?php endif; ?>
                        <?php if(empty($arrOmoteData['その他金額１（タイトル）'])): ?>
                          <th>***************</th>
                        <?php else: ?>
                          <th><?= h($arrOmoteData['その他金額１（タイトル）']) ?></th>
                        <?php endif; ?>
                      </tr>
                    </thead>
                    <tbody class='table_body odd'>
                      <tr class='table_tr'>
                        <td>
                          <label for="zenkaiSeikyu">
                            <input type="text" name="zenkaiSeikyu" class="txt disabled txt_right" value="<?= h(number_format($arrOmoteData['前回ご請求金額'])) ?>" readonly>
                          </label>
                        </td>
                        <td>
                          <label for="zenkaiNyukin">
                            <input type="text" name="zenkaiNyukin" class="txt disabled txt_right" value="<?= h(number_format($arrOmoteData['前回ご入金額'])) ?>" readonly>
                          </label>
                        </td>
                        <td>
                          <label for="choseiKingaku">
                            <input type="text" name="choseiKingaku" class="txt disabled txt_right" value="<?= h(number_format($arrOmoteData['調整金額'])) ?>" readonly>
                          </label>
                        </td>
                        <td>
                          <label for="sashihikiKingaku">
                            <input type="text" name="sashihikiKingaku" class="txt disabled txt_right" value="<?= h(number_format($arrOmoteData['差引繰越金額'])) ?>" readonly>
                          </label>
                        </td>
                        <td>
                          <label for="sonota1">
                            <?php if(empty($arrOmoteData['その他金額１（タイトル）'])): ?>
                            <input type="text" name="sonota1" class="txt disabled txt_center" value="----------" readonly>
                            <?php else: ?>
                            <input type="text" name="sonota1" class="txt disabled txt_right" value="<?= h(number_format($arrOmoteData['その他金額１'])) ?>" readonly>
                            <?php endif; ?>
                          </label>
                        </td>

                      </tr>
                    </tbody>
                    <thead class="table_thead">
                      <tr>
                        <?php if(empty($arrOmoteData['その他金額２（タイトル）'])): ?>
                          <th>***************</th>
                        <?php else: ?>
                          <th><?= h($arrOmoteData['その他金額２（タイトル）']) ?></th>
                        <?php endif; ?>
                        <?php if(empty($arrOmoteData['その他金額３（タイトル）'])): ?>
                          <th>***************</th>
                        <?php else: ?>
                          <th><?= h($arrOmoteData['その他金額３（タイトル）']) ?></th>
                        <?php endif; ?>
                        <?php if(empty($arrOmoteData['その他金額４（タイトル）'])): ?>
                          <th>***************</th>
                        <?php else: ?>
                          <th><?= h($arrOmoteData['その他金額４（タイトル）']) ?></th>
                        <?php endif; ?>
                        <?php if(empty($arrOmoteData['その他金額５（タイトル）'])): ?>
                          <th>***************</th>
                        <?php else: ?>
                          <th><?= h($arrOmoteData['その他金額５（タイトル）']) ?></th>
                        <?php endif; ?>
                        <?php if(empty($arrOmoteData['その他金額６（タイトル）'])): ?>
                          <th>***************</th>
                        <?php else: ?>
                          <th><?= h($arrOmoteData['その他金額６（タイトル）']) ?></th>
                        <?php endif; ?>
                      </tr>
                    </thead>
                    <tbody class='table_body odd'>
                      <tr class='table_tr'>
                        <td>
                          <label for="sonota2">
                            <?php if(empty($arrOmoteData['その他金額２（タイトル）'])): ?>
                            <input type="text" name="sonota2" class="txt disabled txt_center" value="----------" readonly>
                            <?php else: ?>
                            <input type="text" name="sonota2" class="txt disabled txt_right" value="<?= h(number_format($arrOmoteData['その他金額２'])) ?>" readonly>
                            <?php endif; ?>
                          </label>
                        </td>
                        <td>
                          <label for="sonota3">
                            <?php if(empty($arrOmoteData['その他金額３（タイトル）'])): ?>
                            <input type="text" name="sonota3" class="txt disabled txt_center" value="----------" readonly>
                            <?php else: ?>
                            <input type="text" name="sonota3" class="txt disabled txt_right" value="<?= h(number_format($arrOmoteData['その他金額３'])) ?>" readonly>
                            <?php endif; ?>
                          </label>
                        </td>
                        <td>
                          <label for="sonota4">
                            <?php if(empty($arrOmoteData['その他金額４（タイトル）'])): ?>
                            <input type="text" name="sonota4" class="txt  disabled txt_center" value="----------" readonly>
                            <?php else: ?>
                            <input type="text" name="sonota4" class="txt disabled txt_right" value="<?= h(number_format($arrOmoteData['その他金額４'])) ?>" readonly>
                            <?php endif; ?>
                          </label>
                        </td>
                        <td>
                          <label for="sonota5">
                            <?php if(empty($arrOmoteData['その他金額５（タイトル）'])): ?>
                            <input type="text" name="sonota5" class="txt disabled txt_center" value="----------" readonly>
                            <?php else: ?>
                            <input type="text" name="sonota5" class="txt disabled txt_right" value="<?= h(number_format($arrOmoteData['その他金額５'])) ?>" readonly>
                            <?php endif; ?>
                          </label>
                        </td>
                        <td>
                          <label for="sonota6">
                            <?php if(empty($arrOmoteData['その他金額６（タイトル）'])): ?>
                            <input type="text" name="sonota6" class="txt disabled txt_center" value="----------" readonly>
                            <?php else: ?>
                            <input type="text" name="sonota6" class="txt disabled txt_right" value="<?= h(number_format($arrOmoteData['その他金額６'])) ?>" readonly>
                            <?php endif; ?>
                          </label>
                        </td>
                      </tr>
                    </tbody>
                  </table>
                </div>
                <div>
                  <table class="w100 table_label">
                    <colgroup>
                      <col class='w15'><!-- 消費税区分 -->
                      <col class='w20'><!-- 請求金額 (税抜) -->
                      <col class='w20'><!-- 消費税額 -->
                      <col class='w20'><!-- 請求金額 (税込) -->
                      <col class='w25'><!-- 請求金額 (税込) 合計 -->
                    </colgroup>
                    <thead class="table_thead2">
                      <tr>
                        <th>消費税区分</th>
                        <th>今回<br>請求金額 (税抜)</th>
                        <th>消費税額</th>
                        <th>今回<br>請求金額 (税込)</th>
                        <th>今回<br>請求金額 (税込) 合計</th>
                      </tr>
                    </thead>
                    <tbody class='table_body odd'>
                      <tr class='table_tr'>
                        <td>
                          <label for="zei_kb1">
                            <input type="text" name="zei_kb1" class="txt disabled txt_center" value="<?= h($arrOmoteData['税区分１-消費税区分']) ?>" readonly>
                          </label>
                        </td>
                        <td>
                          <label for="zeiNukiSeikyu1">
                            <input type="text" name="zeiNukiSeikyu1" class="txt disabled txt_right" value="<?= h(number_format($arrOmoteData['税区分１-今回請求金額（税抜）'])) ?>" readonly>
                          </label>
                        </td>
                        <td>
                          <label for="shouhizei1">
                            <input type="text" name="shouhizei1" class="txt disabled txt_right" value="<?= h(number_format($arrOmoteData['税区分１-消費税額'])) ?>" readonly>
                          </label>
                        </td>
                        <td>
                          <label for="zeiKomiSeikyu1">
                            <input type="text" name="zeiKomiSeikyu1" class="txt disabled txt_right" value="<?= h(number_format($arrOmoteData['税区分１-今回請求金額（税込）'])) ?>" readonly>
                          </label>
                        </td>
                        <td rowspan="5" class="txt_right txt disabled">
                            <?= h(number_format($arrOmoteData['税区分１-今回請求金額（税込）'] + $arrOmoteData['税区分２-今回請求金額（税込）'] + $arrOmoteData['税区分３-今回請求金額（税込）'] + $arrOmoteData['税区分４-今回請求金額（税込）'] + $arrOmoteData['税区分５-今回請求金額（税込）'])) ?>
                        </td>
                      </tr>
                      <tr class='table_tr'>
                        <td>
                          <label for="zei_kb2">
                            <input type="text" name="zei_kb2" class="txt disabled txt_center" value="<?= h($arrOmoteData['税区分２-消費税区分']) ?>" readonly>
                          </label>
                        </td>
                        <td>
                          <label for="zeiNukiSeikyu2">
                            <input type="text" name="zeiNukiSeikyu2" class="txt disabled txt_right" value="<?= h(number_format($arrOmoteData['税区分２-今回請求金額（税抜）'])) ?>" readonly>
                          </label>
                        </td>
                        <td>
                          <label for="shouhizei2">
                            <input type="text" name="shouhizei2" class="txt disabled txt_right" value="<?= h(number_format($arrOmoteData['税区分２-消費税額'])) ?>" readonly>
                          </label>
                        </td>
                        <td>
                          <label for="zeiKomiSeikyu2">
                            <input type="text" name="zeiKomiSeikyu2" class="txt disabled txt_right" value="<?= h(number_format($arrOmoteData['税区分２-今回請求金額（税込）'])) ?>" readonly>
                          </label>
                        </td>
                      </tr>
                    <?php if(!empty($arrOmoteData['税区分３-消費税区分']) && $arrOmoteData['税区分３-今回請求金額（税抜）'] !== "0"): ?>
                      <tr class='table_tr'>
                        <td>
                          <label for="zei_kb3">
                            <input type="text" name="zei_kb3" class="txt disabled txt_center" value="<?= h($arrOmoteData['税区分３-消費税区分']) ?>" readonly>
                          </label>
                        </td>
                        <td>
                          <label for="zeiNukiSeikyu3">
                            <input type="text" name="zeiNukiSeikyu3" class="txt disabled txt_right" value="<?= h(number_format($arrOmoteData['税区分３-今回請求金額（税抜）'])) ?>" readonly>
                          </label>
                        </td>
                        <td>
                          <label for="shouhizei3">
                            <input type="text" name="shouhizei3" class="txt disabled txt_center" value="<?= h($arrOmoteData['税区分３-消費税額']) ?>" readonly>
                          </label>
                        </td>
                        <td>
                          <label for="zeiKomiSeikyu3">
                            <input type="text" name="zeiKomiSeikyu3" class="txt disabled txt_right" value="<?= h(number_format($arrOmoteData['税区分３-今回請求金額（税込）'])) ?>" readonly>
                          </label>
                        </td>
                      </tr>
                    <?php endif; ?>
                    <?php if(!empty($arrOmoteData['税区分４-消費税区分']) && $arrOmoteData['税区分４-今回請求金額（税抜）'] !== "0"): ?>
                      <tr class='table_tr'>
                        <td>
                          <label for="zei_kb4">
                            <input type="text" name="zei_kb4" class="txt disabled txt_center" value="<?= h($arrOmoteData['税区分４-消費税区分']) ?>" readonly>
                          </label>
                        </td>
                        <td>
                          <label for="zeiNukiSeikyu4">
                            <input type="text" name="zeiNukiSeikyu4" class="txt disabled txt_right" value="<?= h(number_format($arrOmoteData['税区分４-今回請求金額（税抜）'])) ?>" readonly>
                          </label>
                        </td>
                        <td>
                          <label for="shouhizei4">
                            <input type="text" name="shouhizei4" class="txt disabled txt_center" value="<?= h($arrOmoteData['税区分４-消費税額']) ?>" readonly>
                          </label>
                        </td>
                        <td>
                          <label for="zeiKomiSeikyu4">
                            <input type="text" name="zeiKomiSeikyu4" class="txt disabled txt_right" value="<?= h(number_format($arrOmoteData['税区分４-今回請求金額（税込）'])) ?>" readonly>
                          </label>
                        </td>
                      </tr>
                    <?php endif; ?>
                    <?php if(!empty($arrOmoteData['税区分５-消費税区分']) && $arrOmoteData['税区分５-今回請求金額（税抜）'] !== "0"): ?>
                      <tr class='table_tr'>
                        <td>
                          <label for="zei_kb5">
                            <input type="text" name="zei_kb5" class="txt disabled txt_center" value="<?= h($arrOmoteData['税区分５-消費税区分']) ?>" readonly>
                          </label>
                        </td>
                        <td>
                          <label for="zeiNukiSeikyu3">
                            <input type="text" name="zeiNukiSeikyu3" class="txt disabled txt_right" value="<?= h(number_format($arrOmoteData['税区分５-今回請求金額（税抜）'])) ?>" readonly>
                          </label>
                        </td>
                        <td>
                          <label for="shouhizei5">
                            <input type="text" name="shouhizei5" class="txt disabled txt_center" value="<?= h($arrOmoteData['税区分５-消費税額']) ?>" readonly>
                          </label>
                        </td>
                        <td>
                          <label for="zeiKomiSeikyu5">
                            <input type="text" name="zeiKomiSeikyu5" class="txt disabled txt_right" value="<?= h(number_format($arrOmoteData['税区分５-今回請求金額（税込）'])) ?>" readonly>
                          </label>
                        </td>
                      </tr>
                    <?php endif; ?>
                    </tbody>
                  </table>
                </div>
              </div>
            </dd>
          </dl>

          <dl class="table_input table_margin">
            <dt>
              備考
            </dt>
            <dd class="item1 flex">
              <textarea class="txt w100 txt_area2 disabled" id="txt_Biko" name="txt_Biko"><?= h($arrOmoteData['備考']) ?></textarea>
            </dd>
          </dl>

          <dl class="table_input table_margin">
            <dt>
              添付資料(発行側)
            </dt>
            <dd class="item1 hakkoShiryou">
            <?php if($arrOmoteData['添付資料（発行側）－添付資料１名称']): ?>
              <label for="hakkoShiryou1" class="txt w30 font_bold">
              <a class="link no_loading" onclick='javascript:getTenpuFile("<?= $arrOmoteData['添付ﾌｧｲﾙUUID1'] ?>");'><?= $arrOmoteData['添付資料（発行側）－添付資料１名称'] ?></a>
              </label>
            <?php else: ?>
              <div class="spaceHeight"></div>
            <?php endif; ?>
            <?php if($arrOmoteData['添付資料（発行側）－添付資料２名称']): ?>
              <label for="hakkoShiryou2"  class="txt w30 font_bold">
                <a class="link no_loading" onclick='javascript:getTenpuFile("<?= $arrOmoteData['添付ﾌｧｲﾙUUID2'] ?>");'><?= $arrOmoteData['添付資料（発行側）－添付資料２名称'] ?></a>
              </label>
            <?php endif; ?>
            <?php if($arrOmoteData['添付資料（発行側）－添付資料３名称']): ?>
              <label for="hakkoShiryou3" class="txt w30 font_bold">
              <a class="link no_loading" onclick='javascript:getTenpuFile("<?= $arrOmoteData['添付ﾌｧｲﾙUUID3'] ?>");'><?= $arrOmoteData['添付資料（発行側）－添付資料３名称'] ?></a>
              </label>
            <?php endif; ?>
            <?php if($arrOmoteData['添付資料（発行側）－添付資料４名称']): ?>
              <label for="hakkoShiryou4" class="txt w30 font_bold">
              <a class="link no_loading" onclick='javascript:getTenpuFile("<?= $arrOmoteData['添付ﾌｧｲﾙUUID4'] ?>");'><?= $arrOmoteData['添付資料（発行側）－添付資料４名称'] ?></a>
              </label>
            <?php endif; ?>
            <?php if($arrOmoteData['添付資料（発行側）－添付資料５名称']): ?>
              <label for="hakkoShiryou5" class="txt w30 font_bold">
              <a class="link no_loading" onclick='javascript:getTenpuFile("<?= $arrOmoteData['添付ﾌｧｲﾙUUID5'] ?>");'><?= $arrOmoteData['添付資料（発行側）－添付資料５名称'] ?></a>
              </label>
            <?php endif; ?>
            </dd>
          </dl>

          <dl class="table_input table_margin">
            <dt>
              添付資料
            </dt>
            <dd class="item1 shiryou">
              <div id="hakkoShiryou1">
                <label for="hakkoShiryou1" class="txt w30 font_bold">
                  <?php if(!empty($arrOmoteData['受取先添付ﾌｧｲﾙUUID1'])): ?>
                    <a class="link no_loading" onclick='javascript:getTenpuFile("<?= $arrOmoteData['受取先添付ﾌｧｲﾙUUID1'] ?>");'><?= $arrOmoteData['添付資料１名称'] ?></a>
                  <?php else: ?>&nbsp;<?php endif ?>
                </label>
                <?php if($arrOmoteData['資料添付'] === "押下可"): ?>
                  <a href="javascript:void(0);" class="btn btn_green js_open_temp no_loading" id="btn_Register">資料添付</a>
                <?php endif; ?>
              </div>
              <label for="hakkoShiryou2" class="txt w30 font_bold">
                <?php if(!empty($arrOmoteData['受取先添付ﾌｧｲﾙUUID2'])): ?>
                  <a class="link no_loading" onclick='javascript:getTenpuFile("<?= $arrOmoteData['受取先添付ﾌｧｲﾙUUID2'] ?>");'><?= $arrOmoteData['添付資料２名称'] ?></a>
                <?php else: ?>&nbsp;<?php endif ?>
              </label>
              <label for="hakkoShiryou3" class="txt w30 font_bold">
                <?php if(!empty($arrOmoteData['受取先添付ﾌｧｲﾙUUID3'])): ?>
                  <a class="link no_loading" onclick='javascript:getTenpuFile("<?= $arrOmoteData['受取先添付ﾌｧｲﾙUUID3'] ?>");'><?= $arrOmoteData['添付資料３名称'] ?></a>
                <?php else: ?>&nbsp;<?php endif ?>
              </label>
              <label for="hakkoShiryou4" class="txt w30 font_bold">
                <?php if(!empty($arrOmoteData['受取先添付ﾌｧｲﾙUUID4'])): ?>
                  <a class="link no_loading" onclick='javascript:getTenpuFile("<?= $arrOmoteData['受取先添付ﾌｧｲﾙUUID4'] ?>");'><?= $arrOmoteData['添付資料４名称'] ?></a>
                <?php else: ?>&nbsp;<?php endif ?>
              </label>
              <label for="hakkoShiryou5" class="txt w30 font_bold">
                <?php if(!empty($arrOmoteData['受取先添付ﾌｧｲﾙUUID5'])): ?>
                  <a class="link no_loading" onclick='javascript:getTenpuFile("<?= $arrOmoteData['受取先添付ﾌｧｲﾙUUID5'] ?>");'><?= $arrOmoteData['添付資料５名称'] ?></a>
                <?php else: ?>&nbsp;<?php endif ?>
              </label>
            </dd>
          </dl>
          <?= $this->AspitFood->formCreate('data_form', ['type' => 'post', 'id' => 'data_form', 'class' => 'data_form']); ?>
            <?php foreach($arrPostParams as $strKey => $strValue): ?>
              <input type='hidden' name='<?= h($strKey) ?>' id='<?= h($strKey) ?>' value='<?= h($strValue) ?>'>
            <?php endforeach ?>
            <?php foreach($arrHandoverListSearchParams as $strId => $key): ?>
              <?php if (is_array($key[2]) === true) : ?>
                <?php foreach($key[2] as $strVal): ?>
                  <?= $this->AspitFood->hidden($strId . '[]', ['val' => $strVal]); ?>
                <?php endforeach ?>
              <?php else : ?>
                <?= $this->AspitFood->hidden($strId, ['val' => $key[2]]); ?>
              <?php endif ?>
            <?php endforeach ?>
            <input type='hidden' name='hid_fileUpload' id='hid_fileUpload' value='0'>
            <input type='hidden' name='hid_shoninflow_id' id='hid_shoninflow_id' value='<?= h($strUpdateShouninflowId) ?>'>
            <input type='hidden' name='hid_tantosha_henko_no' id='hid_tantosha_henko_no' value=''>
            <input type='hidden' name='hid_tantosha_henko_id' id='hid_tantosha_henko_id' value=''>
            <input type='hidden' name='hid_shoninmodoshi' id='hid_shoninmodoshi' value=''>
            <input type='hidden' name='hid_tenpu_download_uuid' id='hid_tenpu_download_uuid' value=''>
            <?php if($arrOmoteData['承認ﾌﾛｰ利用有無'] === OnOff::ON): ?>
              <?php if($arrOmoteData['最新ﾌﾗｸﾞ'] && $shouninUserChk): ?>
                <dl class="table_input table_margin">
                  <dt>
                    承認コメント
                  </dt>
                  <dd class="item1 flex">
                    <input type="text" id="txt_shonin_comment" name="txt_shonin_comment" class="txt w100 font_bold" value="<?= empty($arrPostParams['txt_shonin_comment'])? $strDefaultSyoninMsg: h($arrPostParams['txt_shonin_comment']) ?>">
                  </dd>
                </dl>
              <?php endif ?>
            <?php endif ?>

            <!-- オーバーレイ -->
            <div id="overlay" class="overlay"></div>
            <!-- モーダルウィンドウ -->
            <div id="modal_window_temp_area" class="modal_window_temp">
              <div id="upfile_area">
                <div id="input_file_area">
                  <!-- ドラッグ&ドロップエリア -->
                  <p id="drop_area">ここにファイルをドロップしてください<br>または</p>
                  <!-- 通常のinput[type=file] -->
                  <div id="upload_area">
                    <!-- <input type="file" name="fil_upload" id="fil_upload"> -->
                    <input type="file" name="fil_upload" id="fil_upload" >
                    <div id="btn_select_file"><span>ファイルを選択する</span></div>
                  </div>
                </div>
              </div>
              <div class="file_data_area">
                <input type="hidden" name="file_data_no" id="file_data_no" value="<?= $intFileCounter ?>"><?php //ファイル保持数 ?>
                <temp_object_list><?= $strFileInfo //ファイル情報 ?></temp_object_list>
              </div>
              <div class="modal_btn">
                <a href="javascript:void(0);" class="btn btn_green btn_confirm no_loading">確定</a>
                <a href="javascript:void(0);" class="btn btn_close no_loading">閉じる</a>
              </div>
            </div>

            <div class="modal_window_tantousha" style="display: none;">
              <dl>
                <dt class="font_bold">承認担当者</dt>
                <dd>
                    <?= $this->Form->control('sel_approval_manager', [
                      'type' => 'select',
                      'id' => 'sel_approval_manager',
                      'class' => 'w100',
                      'label' => false,
                      'value' => '',
                      'options' => $arrTantoshaList
                    ]) ?>
                </dd>
              </dl>
              <div class="modal_btn" style="gap: 30px;">
                <a href="javascript:void(0);" class="btn btn_green" id="change_tantosha">変更</a>
                <a href="javascript:void(0);" class="btn btn_close no_loading">閉じる</a>
              </div>
            </div>
          <?= $this->AspitFood->formEnd(); ?>
          <?= $this->AspitFood->formCreate(NULL, [
            'id'  => 'gotoAsuw008Form', 'type' => 'post', 'target' => '',
            'url' => $this->Url->build(['controller' => 'asuw008', 'prefix' => 'food/seikyu', '_base' =>false])
          ]); ?>
          <?= $this->AspitFood->hidden('form_type', ['val' => "back"]); ?>
          <?php foreach($arrHandoverListSearchParams as $strId => $key): ?>
            <?php if (is_array($key[2]) === true) : ?>
              <?php foreach($key[2] as $strVal): ?>
                <?= $this->AspitFood->hidden($strId . '[]', ['val' => $strVal]); ?>
              <?php endforeach ?>
            <?php else : ?>
              <?= $this->AspitFood->hidden($strId, ['val' => $key[2]]); ?>
            <?php endif ?>
          <?php endforeach ?>
          <?= $this->AspitFood->formEnd(); ?>

          <?php if($objHelperPagingData->data): ?>
          <?= $this->AspitSeikyu->viewPageIndex('page_index_goto_page_asuw009', '行数') ?>
          <?php
            switch($arrOmoteData['消費税計算単位'])
            {
              case "企業単位":
              case "店舗部門単位":
          ?>
          <div class='list_area'>
            <table class="w100 table_label" id="omote_table">
              <colgroup>
                <col class='w60'><!-- 摘要 -->
                <col class='w10'><!-- ８％軽　対象 -->
                <col class='w10'><!-- １０％　対象 -->
                <col class='w10'><!-- 課税対象外 -->
                <col class='w10'><!-- 金額（税抜） -->
              </colgroup>
              <thead class="table_thead">
                <tr>
                  <th>摘要</th>
                  <th>８％軽　対象</th>
                  <th>１０％　対象 </th>
                  <th>課税対象外</th>
                  <th>金額（税抜）</th>
                </tr>
              </thead>
              <tbody class='table_body odd'>
              <?php $rowCount = 1; ?>
              <?php foreach ($objHelperPagingData->data as $row): ?>

              <?php if ($row['ﾚｺｰﾄﾞ区分'] === "1" || $row['ﾚｺｰﾄﾞ区分'] === "2"): ?>
                <tr class='table_tr'>
                  <td id="kaisou1_<?= $rowCount ?>">
                    <?= h($row['摘要-集計１階層CD']) ?> <?= h($row['摘要-集計１階層名称']) ?>
                  </td>
                  <?php if ($row['軽減税率対象金額']): ?>
                  <td class="txt_right">
                    <?= h(number_format($row['軽減税率対象金額'])) ?>
                  </td>
                  <td class="txt_right">
                    <?= h(number_format($row['標準税率対象金額'])) ?>
                  </td>
                  <td class="txt_right">
                    <?= h(number_format($row['課税対象外金額'])) ?>
                  </td>
                  <td class="txt_right">
                    <?= h(number_format($row['金額（税抜）'])) ?>
                  </td>
                  <?php else: ?>
                  <td></td>
                  <td></td>
                  <td></td>
                  <td></td>
                  <?php endif; ?>
                </tr>
                <?php elseif ($row['ﾚｺｰﾄﾞ区分'] === "3" ): ?>
                <tr class='table_tr'>
                  <td id="kaisou2_<?= $rowCount ?>">
                    　　<?= h($row['摘要-集計２階層CD']) ?> <?= h($row['摘要-集計２階層名称']) ?>
                  </td>
                  <td class="txt_right">
                    <?= h(number_format($row['軽減税率対象金額'])) ?>
                  </td>
                  <td class="txt_right">
                    <?= h(number_format($row['標準税率対象金額'])) ?>
                  </td>
                  <td class="txt_right">
                    <?= h(number_format($row['課税対象外金額'])) ?>
                  </td>
                  <td class="txt_right">
                    <?= h(number_format($row['金額（税抜）'])) ?>
                  </td>
                </tr>
                <?php elseif ($row['ﾚｺｰﾄﾞ区分'] === "4" ): ?>
                <tr class='table_tr'>
                  <td></td>
                  <td class="txt_right">
                    <?= h(number_format($row['軽減税率対象金額'])) ?>
                  </td>
                  <td class="txt_right">
                    <?= h(number_format($row['標準税率対象金額'])) ?>
                  </td>
                  <td class="txt_right">
                    <?= h(number_format($row['課税対象外金額'])) ?>
                  </td>
                  <td class="txt_right">
                    <?= h(number_format($row['金額（税抜）'])) ?>
                  </td>
                </tr>
                <?php elseif ($row['ﾚｺｰﾄﾞ区分'] === "9" ): ?>
                <tr class='table_tr'>
                  <td class="txt_right" id="title_<?= $rowCount ?>">
                    <?= h($row['合計-タイトル']) ?>
                  </td>
                  <td class="txt_right">
                    <?= h(number_format($row['軽減税率対象金額'])) ?>
                  </td>
                  <td class="txt_right">
                    <?= h(number_format($row['標準税率対象金額'])) ?>
                  </td>
                  <td class="txt_right">
                    <?= h(number_format($row['課税対象外金額'])) ?>
                  </td>
                  <td class="txt_right">
                    <?= h(number_format($row['金額（税抜）'])) ?>
                  </td>
                </tr>
                <?php elseif ($row['ﾚｺｰﾄﾞ区分'] === "0" ): ?>
                <tr>
                <td colspan="7" style="height: 30px"></td>
                </tr>
                <?php endif; ?>
                <?php $rowCount++; ?>
                <?php endforeach; ?>
              </tbody>
            </table>
          </div>
          <?php
              break;
            case "伝票単位":
          ?>
          <div class='list_area'>
            <table class="w100 table_label" id="omote_table">
              <colgroup>
                <col class='w40'><!-- 摘要 -->
                <col class='w10'><!-- 伝票日付 -->
                <col class='w10'><!-- 伝票番号 -->
                <col class='w10'><!-- ８％軽　対象 -->
                <col class='w10'><!-- １０％　対象 -->
                <col class='w10'><!-- 課税対象外 -->
                <col class='w10'><!-- 金額（税抜） -->
              </colgroup>
              <thead class="table_thead">
                <tr>
                  <th>摘要</th>
                  <th>伝票日付</th>
                  <th>伝票番号 </th>
                  <th>８％軽　対象</th>
                  <th>１０％　対象 </th>
                  <th>課税対象外</th>
                  <th>金額（税抜）</th>
                </tr>
              </thead>
              <tbody class='table_body odd'>
              <?php $rowCount = 1; ?>
              <?php foreach ($objHelperPagingData->data as $row): ?>
              <?php if ($row['ﾚｺｰﾄﾞ区分'] === "1" || $row['ﾚｺｰﾄﾞ区分'] === "2"): ?>
                <tr class='table_tr'>
                  <td id="kaisou1_<?= $rowCount ?>">
                    <?= h($row['摘要-集計１階層CD']) ?> <?= h($row['摘要-集計１階層名称']) ?>
                  </td>
                  <td></td>
                  <td></td>
                  <?php if ($row['軽減税率対象金額']): ?>
                  <td class="txt_right">
                    <?= h(number_format($row['軽減税率対象金額'])) ?>
                  </td>
                  <td class="txt_right">
                    <?= h(number_format($row['標準税率対象金額'])) ?>
                  </td>
                  <td class="txt_right">
                    <?= h(number_format($row['課税対象外金額'])) ?>
                  </td>
                  <td class="txt_right">
                    <?= h(number_format($row['金額（税抜）'])) ?>
                  </td>
                  <?php else: ?>
                  <td></td>
                  <td></td>
                  <td></td>
                  <td></td>
                  <?php endif; ?>
                </tr>
                <?php elseif ($row['ﾚｺｰﾄﾞ区分'] === "3" ): ?>
                <tr class='table_tr'>
                  <td id="kaisou2_<?= $rowCount ?>">
                    　　<?= h($row['摘要-集計２階層CD']) ?> <?= h($row['摘要-集計２階層名称']) ?>
                  </td>
                  <td></td>
                  <td></td>
                  <td class="txt_right">
                    <?= empty($row['軽減税率対象金額'])? '&nbsp;': h(number_format($row['軽減税率対象金額'])) ?>
                  </td>
                  <td class="txt_right">
                    <?= empty($row['標準税率対象金額'])? '&nbsp;': h(number_format($row['標準税率対象金額'])) ?>
                  </td>
                  <td class="txt_right">
                    <?= empty($row['課税対象外金額'])?   '&nbsp;': h(number_format($row['課税対象外金額'])) ?>
                  </td>
                  <td class="txt_right">
                    <?= empty($row['金額（税抜）'])?     '&nbsp;': h(number_format($row['金額（税抜）'])) ?>
                  </td>
                </tr>
                <?php elseif ($row['ﾚｺｰﾄﾞ区分'] === "4" ): ?>
                <tr class='table_tr'>
                  <td></td>
                  <td>
                    <?= h($row['伝票日付']) ?>
                  </td>
                  <td>
                    <?= h($row['伝票番号']) ?>
                  </td>
                  <td class="txt_right">
                    <?= h(number_format($row['軽減税率対象金額'])) ?>
                  </td>
                  <td class="txt_right">
                    <?= h(number_format($row['標準税率対象金額'])) ?>
                  </td>
                  <td class="txt_right">
                    <?= h(number_format($row['課税対象外金額'])) ?>
                  </td>
                  <td class="txt_right">
                    <?= h(number_format($row['金額（税抜）'])) ?>
                  </td>
                </tr>
                <?php elseif ($row['ﾚｺｰﾄﾞ区分'] === "9" ): ?>
                <tr class='table_tr'>
                  <td colspan="3" class="txt_right" id="title_<?= $rowCount ?>">
                    <?= h($row['合計-タイトル']) ?>
                  </td>
                  <td class="txt_right">
                    <?= h(number_format($row['軽減税率対象金額'])) ?>
                  </td>
                  <td class="txt_right">
                    <?= h(number_format($row['標準税率対象金額'])) ?>
                  </td>
                  <td class="txt_right">
                    <?= h(number_format($row['課税対象外金額'])) ?>
                  </td>
                  <td class="txt_right">
                    <?= h(number_format($row['金額（税抜）'])) ?>
                  </td>
                </tr>
                <?php elseif ($row['ﾚｺｰﾄﾞ区分'] === "0" ): ?>
                <tr>
                  <td colspan="7" style="height: 30px"></td>
                </tr>
                <?php endif; ?>
                <?php $rowCount++; ?>
                <?php endforeach; ?>
              </tbody>
            </table>
          </div>
          <?php
              break;
          }
          ?>
          <?php else: ?>
          <div class="nodata">データはありません。</div>
          <?php endif; ?>
          <div class='btn_area' id="btn_area_commit">
            <ul>
              <?php if(!$arrOmoteData['削除ﾌﾗｸﾞ']): ?>
              <li><a href="javascript:void(0);" id="btn_preview" name="btn_preview" class="btn btn_green" onClick="previewPdf('<?= $arrPostParams["hid_seikyusyo_no"] ?>','<?= $arrPostParams["hid_kaitei_no"] ?>','<?= $arrPostParams["hid_riyosya_kbn"] ?>','<?= $arrPostParams["hid_kaiso1_cd"] ?>');">プレビュー</a></li>
              <li>　　　</li>
              <?php endif ?>
              <?php if($arrOmoteData['承認ﾌﾛｰ利用有無'] === OnOff::ON): ?>
                <?php if($arrOmoteData['最新ﾌﾗｸﾞ'] && $shouninUserChk && !in_array($arrOmoteData['ステータスラベル'], ["差戻（発行）"])): ?>
                <li><a href="javascript:void(0);" id="btn_shonin" name="btn_shonin" class="btn btn_green no_loading">承認</a></li>
                <li><a href="javascript:void(0);" id="btn_sashimodoshi" name="btn_sashimodoshi" class="btn btn_green no_loading">差戻</a></li>
                <?php endif ?>
              <?php else: ?>
                <?php if($arrOmoteData['最新ﾌﾗｸﾞ'] && in_array($arrOmoteData['受取ｽﾃｰﾀｽ'], [UketoriStatus::UNTREATED, UketoriStatus::RELEASE_UNREAD, UketoriStatus::RELEASE_READ])): ?>
                <li><a href="javascript:void(0);" id="btn_sashimodoshi" name="btn_sashimodoshi" class="btn btn_green no_loading">差戻</a></li>
                <?php endif ?>
              <?php endif ?>
            </ul>
          </div>
          <div id="overlay" class="overlay"></div>
          <div class="modal_window_pdf">
            <div class="pdf_preview_div" id="pdf_preview_div"></div>
            <div style="display: flex; justify-content: center; gap: 100px;">
              <dl id="tenpu_file_hakko">
                <dt class="font_bold" style="margin-top: 10px;">添付ファイル（発行側）</dt>
                <?php if(!empty($arrOmoteData['添付ﾌｧｲﾙUUID1'])): ?>
                  <dd><a class="link no_loading" onclick='javascript:getTenpuFile("<?= $arrOmoteData['添付ﾌｧｲﾙUUID1'] ?>");'>・<?= $arrOmoteData['添付資料（発行側）－添付資料１名称'] ?></a></dd>
                <?php endif ?>
                <?php if(!empty($arrOmoteData['添付ﾌｧｲﾙUUID2'])): ?>
                  <dd><a class="link no_loading" onclick='javascript:getTenpuFile("<?= $arrOmoteData['添付ﾌｧｲﾙUUID2'] ?>");'>・<?= $arrOmoteData['添付資料（発行側）－添付資料２名称'] ?></a></dd>
                <?php endif ?>
                <?php if(!empty($arrOmoteData['添付ﾌｧｲﾙUUID3'])): ?>
                  <dd><a class="link no_loading" onclick='javascript:getTenpuFile("<?= $arrOmoteData['添付ﾌｧｲﾙUUID3'] ?>");'>・<?= $arrOmoteData['添付資料（発行側）－添付資料３名称'] ?></a></dd>
                <?php endif ?>
                <?php if(!empty($arrOmoteData['添付ﾌｧｲﾙUUID4'])): ?>
                  <dd><a class="link no_loading" onclick='javascript:getTenpuFile("<?= $arrOmoteData['添付ﾌｧｲﾙUUID4'] ?>");'>・<?= $arrOmoteData['添付資料（発行側）－添付資料４名称'] ?></a></dd>
                <?php endif ?>
                <?php if(!empty($arrOmoteData['添付ﾌｧｲﾙUUID5'])): ?>
                  <dd><a class="link no_loading" onclick='javascript:getTenpuFile("<?= $arrOmoteData['添付ﾌｧｲﾙUUID5'] ?>");'>・<?= $arrOmoteData['添付資料（発行側）－添付資料５名称'] ?></a></dd>
                <?php endif ?>
              </dl>
              <dl id="tenpu_file_uketori">
                <dt class="font_bold" style="margin-top: 10px;">添付ファイル（受取側）</dt>
                <?php if(!empty($arrOmoteData['受取先添付ﾌｧｲﾙUUID1'])): ?>
                  <dd><a class="link no_loading" onclick='javascript:getTenpuFile("<?= $arrOmoteData['受取先添付ﾌｧｲﾙUUID1'] ?>");'>・<?= $arrOmoteData['添付資料１名称'] ?></a></dd>
                <?php endif ?>
                <?php if(!empty($arrOmoteData['受取先添付ﾌｧｲﾙUUID2'])): ?>
                  <dd><a class="link no_loading" onclick='javascript:getTenpuFile("<?= $arrOmoteData['受取先添付ﾌｧｲﾙUUID2'] ?>");'>・<?= $arrOmoteData['添付資料２名称'] ?></a></dd>
                <?php endif ?>
                <?php if(!empty($arrOmoteData['受取先添付ﾌｧｲﾙUUID3'])): ?>
                  <dd><a class="link no_loading" onclick='javascript:getTenpuFile("<?= $arrOmoteData['受取先添付ﾌｧｲﾙUUID3'] ?>");'>・<?= $arrOmoteData['添付資料３名称'] ?></a></dd>
                <?php endif ?>
                <?php if(!empty($arrOmoteData['受取先添付ﾌｧｲﾙUUID4'])): ?>
                  <dd><a class="link no_loading" onclick='javascript:getTenpuFile("<?= $arrOmoteData['受取先添付ﾌｧｲﾙUUID4'] ?>");'>・<?= $arrOmoteData['添付資料４名称'] ?></a></dd>
                <?php endif ?>
                <?php if(!empty($arrOmoteData['受取先添付ﾌｧｲﾙUUID5'])): ?>
                  <dd><a class="link no_loading" onclick='javascript:getTenpuFile("<?= $arrOmoteData['受取先添付ﾌｧｲﾙUUID5'] ?>");'>・<?= $arrOmoteData['添付資料５名称'] ?></a></dd>
                <?php endif ?>
              </dl>
            </div>
            <div class="modal_btn">
              <a href="javascript:previewPdfClose();" class="btn btn_close no_loading">閉じる</a>
            </div>
          </div>
        </div><!-- <div class="contents_inner"></div> -->
    </div><!-- <div class="contents"> -->
  </div><!-- <div class="tabs"></div> -->
</div>