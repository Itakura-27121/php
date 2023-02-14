<div class="main_inner">
    <p>テスト用</p>
    <?= $this->AspitFood->formCreate('data_form', ['type' => 'post', 'id' => 'data_form', 'class' => 'data_form']); ?>
    <p>請求番号：<input type='text' name='hid_seikyusyo_no' id='hid_seikyusyo_no' value='2208310161010000'></p>
    <p>改訂番号：<input type='text' name='hid_kaitei_no'    id='hid_kaitei_no'    value='2'></p>
    <p>改訂番号：<input type='text' name='hid_riyosya_kbn'  id='hid_riyosya_kbn'  value='1'></p>
    <p>改訂番号：<input type='text' name='hid_kaiso1_cd'    id='hid_kaiso1_cd'    value='14147241'></p>
    <?= $this->Form->submit() ?>
</div>