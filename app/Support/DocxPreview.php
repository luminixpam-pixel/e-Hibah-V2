<?php

namespace App\Support;

/**
 * Pratinjau DOCX sederhana (16 Des 2026): mengubah isi
 * word/document.xml menjadi HTML (paragraf, tebal/miring,
 * judul, dan tabel) supaya template .docx bisa dibaca di modal
 * pratinjau tanpa mengunduh dulu. Bukan peniru tampilan Word —
 * tata letak persis tetap dilihat dari berkas aslinya.
 */
class DocxPreview
{
    public static function keHtml(string $path): ?string
    {
        if (! is_file($path)) {
            return null;
        }

        $xml = null;
        if (class_exists(\ZipArchive::class)) {
            $zip = new \ZipArchive;
            if ($zip->open($path) === true) {
                $xml = $zip->getFromName('word/document.xml');
                $zip->close();
            }
        }
        if (! is_string($xml) || $xml === '') {
            // Cadangan bila ekstensi zip tidak aktif: baca lewat
            // stream zip:// yang disediakan PHP.
            $xml = @file_get_contents('zip://'.str_replace('#', '%23', $path).'#word/document.xml');
        }
        if (! is_string($xml) || $xml === '') {
            return null;
        }

        $dom = new \DOMDocument;
        if (! @$dom->loadXML($xml)) {
            return null;
        }
        $xpath = new \DOMXPath($dom);
        $xpath->registerNamespace('w', 'http://schemas.openxmlformats.org/wordprocessingml/2006/main');

        $body = $xpath->query('//w:body')->item(0);
        if (! $body) {
            return null;
        }

        $html = '';
        foreach ($body->childNodes as $node) {
            if ($node->localName === 'p') {
                $html .= self::paragraf($xpath, $node);
            } elseif ($node->localName === 'tbl') {
                $html .= self::tabel($xpath, $node);
            }
        }

        return $html !== '' ? $html : null;
    }

    private static function paragraf(\DOMXPath $xpath, \DOMNode $p): string
    {
        $isi = '';
        foreach ($xpath->query('.//w:r', $p) as $run) {
            $teks = '';
            foreach ($xpath->query('./w:t', $run) as $t) {
                $teks .= $t->textContent;
            }
            if ($xpath->query('./w:tab', $run)->length > 0) {
                $teks .= ' ';
            }
            if ($teks === '') {
                continue;
            }
            $teks = e($teks);
            if ($xpath->query('./w:rPr/w:b', $run)->length > 0) {
                $teks = '<strong>'.$teks.'</strong>';
            }
            if ($xpath->query('./w:rPr/w:i', $run)->length > 0) {
                $teks = '<em>'.$teks.'</em>';
            }
            $isi .= $teks;
        }

        if (trim(strip_tags($isi)) === '') {
            return '';
        }

        $style = $xpath->query('./w:pPr/w:pStyle/@w:val', $p)->item(0)?->nodeValue ?? '';
        if (preg_match('/Heading\s*([1-6])|Judul\s*([1-6])/i', $style, $m)) {
            $level = (int) ($m[1] ?: $m[2]);

            return '<h'.min($level + 1, 6).' style="margin:18px 0 8px;">'.$isi.'</h'.min($level + 1, 6).'>';
        }

        $jc = $xpath->query('./w:pPr/w:jc/@w:val', $p)->item(0)?->nodeValue ?? '';
        $align = $jc === 'center' ? ' style="text-align:center;"' : ($jc === 'both' ? ' style="text-align:justify;"' : '');

        return '<p'.$align.' style="margin:0 0 8px;line-height:1.7;">'.$isi.'</p>';
    }

    private static function tabel(\DOMXPath $xpath, \DOMNode $tbl): string
    {
        $html = '<table style="width:100%;border-collapse:collapse;margin:10px 0 16px;font-size:13px;">';
        foreach ($xpath->query('./w:tr', $tbl) as $tr) {
            $html .= '<tr>';
            foreach ($xpath->query('./w:tc', $tr) as $tc) {
                $isi = '';
                foreach ($xpath->query('./w:p', $tc) as $p) {
                    $isi .= self::paragraf($xpath, $p);
                }
                $html .= '<td style="border:1px solid #d8e2da;padding:6px 9px;vertical-align:top;">'.$isi.'</td>';
            }
            $html .= '</tr>';
        }

        return $html.'</table>';
    }
}
