<?php
//画面毎のcss、jsはここで指定
$this->append('localCss', $this->Html->css('food/seikyu/width_rate.css',['timestamp' => 'force']));
$this->append('localCss', $this->Html->css('food/seikyu/ashw013.css',['timestamp' => 'force']));
$this->append('localScripts', $this->Html->script('food/seikyu/ashw013.js',['timestamp' => 'force']));
?>
<div class="main_inner">
  <div class="tabs">
      <div class="contents">
          <div class='btn_area_head'>
            <ul>
              <li>
                <a href="javascript:pageBack();" class="btn btn_gray">戻る</a>
              </li>
            </ul>
          </div>
          <div class="contents_inner">
          <?php //相関エラー表示 ?>
          <?php if(!empty($arrErrorList['area'])): ?>
          <div class='error_area'>
            <ul>
              <li><?= h(implode('</li><li>', $arrErrorList['area'])) ?></li>
            </ul>
          </div>
          <?php endif; ?>
          <?php ///相関エラー表示 ?>
          <?= $this->AspitFood->formCreate('update_form', ['type' => 'file', 'id' => 'search_form', 'class' => 'update_form']); ?>
            <input type='hidden' name='form_type' id='form_type' value='<?= $arrDataParams['form_type'] ?>'>
            <?php foreach($arrHandoverListSearchParams as $strId => $key){ ?>
              <?= $this->AspitFood->hidden($strId, ['val' => $key[2]]); ?>
            <?php } ?>
            <div class='input_conditions_area'>
              <dl class="table_input">
                <dt>
                  請求書書式
                  <?= $this->AspitSeikyu->setHelpMessage($arrHelpMessageList, "1") ?>
                  <span class="must"></span>
                </dt>
                <dd class="item1">
                  <div class="w91">
                    <select id="sel_SeikyuShoshiki" name="sel_SeikyuShoshiki" class='js_hakkosaki'>
                      <option value='0' data-name=''>&nbsp;</option>
                      <?php foreach($arrSeikyuShoshikiList as $key => $item): ?>
                      <option value="<?= h($key) ?>" data-name='<?= h($item) ?>' <?php if($key == $arrDataParams['sel_SeikyuShoshiki']) echo "selected" ?>><?= h($key) ?> <?= h($item) ?></option>
                      <?php endforeach; ?>
                    </select>
                    <span class='select_label'></span>
                    <?= $this->AspitSeikyu->fieldsError('search/sel_SeikyuShoshiki') ?>
                  </div>
                </dd>
                <dt>
                  ファイル選択
                  <span class="must"></span>
                </dt>
                <dd class="item1">
                
                  <div id="upfile_area" class="<?php if(isset($arrDataParams['upfile_area_class'])){ $arrDataParams['upfile_area_class'];} ?>">
                    <div id="input_file_area">
                      <!-- ドラッグ&ドロップエリア -->
                      <p id="drop_area">ここにファイルをドロップしてください<br>または</p>

                      <!-- 通常のinput[type=file] -->
                      <div id="upload_area">
                        <input type="file" name="fil_upload" id="fil_upload" accept=".csv">
                        <div id="btn_select_file"><span>ファイルを選択する</span></div>
                        <div id="btn_change_file"><span>ファイルを変更する</span></div>
                      </div>
                    </div>
                    <div><?= $this->AspitSeikyu->fieldsError('search/fil_upload') ?></div>
                  </div>
                </dd>
                <dt>
                  取込ファイル名
                </dt>
                <dd class="item1">
                  <div class="" >
                    <?= $this->Form->hidden('txt_UploadfileBase64', [
                      'id' => 'txt_UploadfileBase64',
                      'value' => (empty($arrDataParams['txt_UploadfileBase64'])? '': $arrDataParams['txt_UploadfileBase64']),
                    ]) ?>
                    <?= $this->Form->hidden('txt_UploadfileName', [
                      'id' => 'txt_UploadfileName',
                      'value' => (empty($arrDataParams['txt_UploadfileName'])? '': $arrDataParams['txt_UploadfileName']),
                    ]) ?>
                    <?= $this->Form->hidden('txt_UploadfileSize', [
                      'id' => 'txt_UploadfileSize',
                      'value' => (empty($arrDataParams['txt_UploadfileSize'])? '': $arrDataParams['txt_UploadfileSize']),
                    ]) ?>
                    <input type="text" name="txt_FileName" id="txt_FileName" class='input_label w91' value="<?php if(isset($arrDataParams['txt_FileName'])){ $arrDataParams['txt_FileName'];} ?>" readonly>
                  </div>
                </dd>
              </dl>
            </div>
            <div class='btn_area_commit'>
              <ul>
                <li>
                  <a href="javascript:updateFormSubmit();" id="btn_Shime" name="sel_Shime" class="btn btn_green">取込</a>
                </li>
              </ul>
            </div>
          <?= $this->AspitFood->formEnd(); ?>
          <?= $this->AspitFood->formCreate(NULL, ['id'  => 'gotoAshw014Form', 'type' => 'post', 'target' => '',
                                      'url' => $this->Url->build(['controller' => 'ashw014', 'prefix' => 'food/seikyu', '_base' =>false])]); ?>
            <?= $this->AspitFood->hidden('form_type', ['val' => "back"]); ?>
            <?php foreach($arrHandoverListSearchParams as $strId => $key){ ?>
              <?= $this->AspitFood->hidden($strId, ['val' => $key[2]]); ?>
            <?php } ?>
          <?= $this->AspitFood->formEnd(); ?>
        </div>
      </div>
  </div>
</div>
