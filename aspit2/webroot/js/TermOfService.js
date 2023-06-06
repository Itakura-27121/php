/**
 * 「アスピット利用規約画面」用ＪＳファイル
 *
 * @version Rev 23.6.5   V2A9-488 トーホー様買掛システム（1次フェーズ）（s-1190） by 吉村
 */
$(function () {
    const form = document.getElementById("form");
    const $agree = $("#agree");
    const $gotoPortal = $("#gotoPortal");

    //「利用規約に同意する」チェックボックスの変更時、「アスピットの利用を開始する」ボタンの見た目を変更する
    $agree.change(() => {
        if ($agree.prop("checked")) {
            $gotoPortal.removeClass("disabled");
        } else {
            $gotoPortal.addClass("disabled");
        }
    });

    //「アスピットの利用を開始する」ボタンの押下時、「利用規約に同意する」チェックボックスが有効ならば、同意処理と内部設定URLへの転送を行う
    $gotoPortal.click(() => {
        if ($agree.prop("checked")) {
            form.submit();
        }
    });
});
