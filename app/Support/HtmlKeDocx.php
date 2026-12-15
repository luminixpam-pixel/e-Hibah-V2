<?php

namespace App\Support;

/**
 * Membuat berkas .docx sederhana dari isi HTML template yang diedit
 * admin di sistem (16 Des 2026): paragraf, judul, tebal/miring,
 * daftar, dan tabel. Cukup untuk template laporan yang diunduh
 * pengusul lalu diisi di Word.
 */
class HtmlKeDocx
{
    public static function buat(string $html): ?string
    {
        if (! class_exists(\ZipArchive::class)) {
            return null;
        }

        $isi = self::keXml($html);
        $document = '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
            .'<w:document xmlns:w="http://schemas.openxmlformats.org/wordprocessingml/2006/main"><w:body>'
            .$isi
            .'<w:sectPr><w:pgSz w:w="11906" w:h="16838"/><w:pgMar w:top="1440" w:right="1440" w:bottom="1440" w:left="1440"/></w:sectPr>'
            .'</w:body></w:document>';
        $contentTypes = '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
            .'<Types xmlns="http://schemas.openxmlformats.org/package/2006/content-types">'
            .'<Default Extension="rels" ContentType="application/vnd.openxmlformats-package.relationships+xml"/>'
            .'<Default Extension="xml" ContentType="application/xml"/>'
            .'<Override PartName="/word/document.xml" ContentType="application/vnd.openxmlformats-officedocument.wordprocessingml.document.main+xml"/>'
            .'</Types>';
        $rels = '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
            .'<Relationships xmlns="http://schemas.openxmlformats.org/package/2006/relationships">'
            .'<Relationship Id="rId1" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/officeDocument" Target="word/document.xml"/>'
            .'</Relationships>';

        $tmp = tempnam(sys_get_temp_dir(), 'tpl');
        $zip = new \ZipArchive;
        if ($zip->open($tmp, \ZipArchive::OVERWRITE) !== true) {
            return null;
        }
        $zip->addFromString('[Content_Types].xml', $contentTypes);
        $zip->addFromString('_rels/.rels', $rels);
        $zip->addFromString('word/document.xml', $document);
        $zip->close();

        $bytes = file_get_contents($tmp);
        @unlink($tmp);

        return $bytes === false ? null : $bytes;
    }

    private static function keXml(string $html): string
    {
        $dom = new \DOMDocument;
        @$dom->loadHTML('<?xml encoding="utf-8"?><div>'.$html.'</div>');
        $xpath = new \DOMXPath($dom);
        $root = $xpath->query('//div')->item(0);
        if (! $root) {
            return self::paragraf(strip_tags($html));
        }

        $xml = '';
        foreach ($root->childNodes as $node) {
            $xml .= self::blok($node);
        }

        return $xml !== '' ? $xml : self::paragraf('');
    }

    private static function blok(\DOMNode $node): string
    {
        $tag = strtolower($node->nodeName);
        if ($tag === '#text') {
            return trim($node->textContent) !== '' ? self::paragraf($node->textContent) : '';
        }
        if (in_array($tag, ['h1', 'h2', 'h3', 'h4', 'h5', 'h6'], true)) {
            $ukuran = ['h1' => 32, 'h2' => 28, 'h3' => 26, 'h4' => 24, 'h5' => 24, 'h6' => 24][$tag];

            return self::paragrafXml(self::run($node, true, false, $ukuran));
        }
        if ($tag === 'table') {
            return self::tabel($node);
        }
        if ($tag === 'ul' || $tag === 'ol') {
            $xml = '';
            $i = 1;
            foreach ($node->childNodes as $li) {
                if (strtolower($li->nodeName) !== 'li') {
                    continue;
                }
                $awalan = $tag === 'ol' ? $i++.'. ' : '• ';
                $xml .= self::paragrafXml(self::runTeks($awalan).self::run($li));
            }

            return $xml;
        }
        if ($tag === 'br') {
            return self::paragraf('');
        }

        // p, div, dan blok lain: bila berisi blok lagi, urai isinya.
        $punyaBlok = false;
        foreach ($node->childNodes as $anak) {
            if (in_array(strtolower($anak->nodeName), ['p', 'div', 'table', 'ul', 'ol', 'h1', 'h2', 'h3', 'h4', 'h5', 'h6'], true)) {
                $punyaBlok = true;
                break;
            }
        }
        if ($punyaBlok) {
            $xml = '';
            foreach ($node->childNodes as $anak) {
                $xml .= self::blok($anak);
            }

            return $xml;
        }

        return self::paragrafXml(self::run($node));
    }

    private static function tabel(\DOMNode $table): string
    {
        $xml = '<w:tbl><w:tblPr><w:tblW w:w="0" w:type="auto"/>'
            .'<w:tblBorders>'
            .'<w:top w:val="single" w:sz="6"/><w:left w:val="single" w:sz="6"/>'
            .'<w:bottom w:val="single" w:sz="6"/><w:right w:val="single" w:sz="6"/>'
            .'<w:insideH w:val="single" w:sz="6"/><w:insideV w:val="single" w:sz="6"/>'
            .'</w:tblBorders></w:tblPr>';
        $xpath = new \DOMXPath($table->ownerDocument);
        foreach ($xpath->query('.//tr', $table) as $tr) {
            $xml .= '<w:tr>';
            foreach ($xpath->query('./td|./th', $tr) as $td) {
                $xml .= '<w:tc>'.self::paragrafXml(self::run($td, strtolower($td->nodeName) === 'th')).'</w:tc>';
            }
            $xml .= '</w:tr>';
        }

        return $xml.'</w:tbl>'.self::paragraf('');
    }

    private static function run(\DOMNode $node, bool $tebal = false, bool $miring = false, ?int $ukuran = null): string
    {
        $xml = '';
        foreach ($node->childNodes as $anak) {
            $tag = strtolower($anak->nodeName);
            if ($tag === '#text') {
                $xml .= self::runTeks($anak->textContent, $tebal, $miring, $ukuran);
            } elseif ($tag === 'br') {
                $xml .= '<w:r><w:br/></w:r>';
            } elseif (in_array($tag, ['strong', 'b'], true)) {
                $xml .= self::run($anak, true, $miring, $ukuran);
            } elseif (in_array($tag, ['em', 'i'], true)) {
                $xml .= self::run($anak, $tebal, true, $ukuran);
            } else {
                $xml .= self::run($anak, $tebal, $miring, $ukuran);
            }
        }

        return $xml;
    }

    private static function runTeks(string $teks, bool $tebal = false, bool $miring = false, ?int $ukuran = null): string
    {
        if ($teks === '') {
            return '';
        }
        $pr = '';
        if ($tebal) {
            $pr .= '<w:b/>';
        }
        if ($miring) {
            $pr .= '<w:i/>';
        }
        if ($ukuran) {
            $pr .= '<w:sz w:val="'.$ukuran.'"/>';
        }
        $pr = $pr !== '' ? '<w:rPr>'.$pr.'</w:rPr>' : '';

        return '<w:r>'.$pr.'<w:t xml:space="preserve">'.htmlspecialchars($teks, ENT_XML1).'</w:t></w:r>';
    }

    private static function paragraf(string $teks): string
    {
        return self::paragrafXml(self::runTeks($teks));
    }

    private static function paragrafXml(string $runs): string
    {
        return '<w:p>'.$runs.'</w:p>';
    }
}
