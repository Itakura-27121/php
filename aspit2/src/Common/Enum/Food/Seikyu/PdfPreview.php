<?php
/**
 * Aspit
 */
declare(strict_types=1);

namespace App\Common\Enum\Food\Seikyu;

/**
 * オン／オフについて、取りうる値を取得するためのクラス。
 * このクラスの定数以外の値の設定を防止する機能は実装していない。
 *
 * @category Enum
 */
final class PdfPreview
{
    // pdfなし
    const NOT_FOUND = 'not_found';
    // pdf作成中
    const COMING_SOON = 'coming_soon';
    // pdfあり
    const RETURN_PATH = '/temprdf/';
}
