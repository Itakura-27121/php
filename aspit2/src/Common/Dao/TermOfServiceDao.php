<?php
/**
 * Aspit
 */
declare(strict_types=1);

namespace App\Common\Dao;

//インポート
use App\Common\Exception\AspitDatabaseException;
use App\Common\Exception\AspitException;
use App\Common\Item\AspitItem;

/**
 * 「アスピット利用規約画面」の表示に関わる処理のDAOクラス。
 *
 * @category DataAccessObject
 * @version  Rev 23.6.5   V2A9-488 トーホー様買掛システム（1次フェーズ）（s-1190） by 吉村
 * TODO 実装者が記載すること @version  Rev ??.?.?   V2A9-488 トーホー様買掛システム（1次フェーズ）（s-1190） by ？？
 */
class TermOfServiceDao extends BaseAspitDao
{
    public const RESTRICTED_LOGON_KEY = 'termOfServiceId';

    /**
     * コンストラクタ。
     *
     * @param AspitItem $info Aspit基盤情報。
     */
    public function __construct(AspitItem $info)
    {
        parent::__construct($info);
    }

    /**
     * 「アスピット利用規約画面」の表示が必要かどうかを取得する
     *
     * @param string $shiiresakiCode 仕入先CD
     * @return bool 「アスピット利用規約画面」の表示が必要な場合true
     */
    public function selectIsNecessary(string $shiiresakiCode): bool
    {
        //TODO: 正しく実装すること・以下はただのテスト用
        return ($shiiresakiCode == '44605555');
    }

    /**
     * アスピット利用規約同意処理
     *
     * @param string $shiiresakiCode 仕入先CD
     */
    public function updateForAgree(string $shiiresakiCode)
    {
        //TODO: 正しく実装すること
    }

    /**
     * ユーザ情報による、制限ログオン用AspitID生成＆[Z_ログオン情報_制限]への登録処理
     *
     * @param array $userInfo ユーザ情報の配列
     * @return string 制限ログオン用AspitID
     * @throws AspitDatabaseException DBエラー発生時
     * @throws AspitException         AspitID生成失敗時
     */
    public function restrictedLogon(array $userInfo): string
    {
        $dao = new AspitAuthDao($this->info);
        return $dao->insertZ_LogonInformation_Restricted_ByUserInfo(TermOfServiceDao::RESTRICTED_LOGON_KEY, $userInfo, '0');
    }
}
