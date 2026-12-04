<?php

namespace App\Services;

use DOMDocument;
use DOMElement;
use DOMNode;
use RuntimeException;

/**
 * Limpia un SVG de plano para poder incrustarlo en la página sin riesgo:
 * - solo deja elementos de dibujo (rect, line, path, text…) y atributos de presentación;
 * - quita scripts, eventos (on*), enlaces, imágenes externas, foreignObject y entidades XML;
 * - antepone "pf-" a clases e identificadores para que sus estilos no choquen con los de la app.
 * El resultado lleva solo el viewBox en la raíz.
 */
class SvgSanitizer
{
    public const MAX_BYTES = 2 * 1024 * 1024;

    private const ELEMENTS = ['svg', 'g', 'rect', 'line', 'polyline', 'polygon', 'path', 'circle', 'ellipse',
        'text', 'tspan', 'title', 'desc', 'style', 'defs', 'lineargradient', 'radialgradient', 'stop'];

    private const ATTRIBUTES = ['id', 'class', 'x', 'y', 'x1', 'y1', 'x2', 'y2', 'cx', 'cy', 'r', 'rx', 'ry', 'width', 'height',
        'd', 'points', 'fill', 'stroke', 'stroke-width', 'stroke-linecap', 'stroke-linejoin', 'stroke-dasharray', 'stroke-opacity',
        'fill-opacity', 'fill-rule', 'opacity', 'transform', 'text-anchor', 'dominant-baseline', 'font-size', 'font-weight',
        'font-family', 'letter-spacing', 'offset', 'stop-color', 'stop-opacity', 'gradientunits', 'gradienttransform', 'visibility'];

    /** @return array{svg: string, width: int, height: int} */
    public static function clean(string $svg): array
    {
        if (strlen($svg) > self::MAX_BYTES) {
            throw new RuntimeException(__('El SVG no puede superar 2 MB.'));
        }
        if (preg_match('/<!DOCTYPE|<!ENTITY/i', $svg)) {
            throw new RuntimeException(__('El SVG no puede llevar DOCTYPE ni entidades.'));
        }
        $dom = new DOMDocument;
        $prev = libxml_use_internal_errors(true);
        $ok = $dom->loadXML($svg, LIBXML_NONET | LIBXML_COMPACT);
        libxml_clear_errors();
        libxml_use_internal_errors($prev);
        $root = $dom->documentElement;
        if (! $ok || ! $root || strtolower($root->localName) !== 'svg') {
            throw new RuntimeException(__('El archivo no es un SVG válido.'));
        }

        $vb = preg_split('/[\s,]+/', trim((string) $root->getAttribute('viewBox')));
        if (count($vb) !== 4 || ! is_numeric($vb[2]) || ! is_numeric($vb[3]) || $vb[2] <= 0 || $vb[3] <= 0) {
            $vb = [0, 0, (float) $root->getAttribute('width'), (float) $root->getAttribute('height')];
            if ($vb[2] <= 0 || $vb[3] <= 0) {
                throw new RuntimeException(__('El SVG necesita un viewBox o unas medidas (width y height).'));
            }
        }
        if ((float) $vb[0] !== 0.0 || (float) $vb[1] !== 0.0) {
            throw new RuntimeException(__('El viewBox del SVG debe empezar en 0 0.'));
        }

        $out = new DOMDocument;
        $svgEl = $out->createElement('svg');
        $svgEl->setAttribute('xmlns', 'http://www.w3.org/2000/svg');
        $svgEl->setAttribute('viewBox', '0 0 '.(float) $vb[2].' '.(float) $vb[3]);
        $out->appendChild($svgEl);
        foreach ($root->childNodes as $child) {
            if ($copy = self::copy($child, $out)) {
                $svgEl->appendChild($copy);
            }
        }

        return ['svg' => $out->saveXML($svgEl), 'width' => (int) round((float) $vb[2]), 'height' => (int) round((float) $vb[3])];
    }

    /** Contenido de un SVG ya limpio, sin la etiqueta raíz, para meterlo dentro del <svg> de la página. */
    public static function inner(string $cleanSvg): string
    {
        return preg_replace('/^\s*<svg[^>]*>|<\/svg>\s*$/', '', $cleanSvg);
    }

    private static function copy(DOMNode $node, DOMDocument $out): ?DOMNode
    {
        if ($node->nodeType === XML_TEXT_NODE || $node->nodeType === XML_CDATA_SECTION_NODE) {
            return $out->createTextNode($node->textContent);
        }
        if (! $node instanceof DOMElement) {
            return null;   // comentarios, instrucciones de proceso…
        }
        $name = strtolower($node->localName);
        if (! in_array($name, self::ELEMENTS, true) || $name === 'svg') {
            return null;
        }
        $el = $out->createElement($node->localName);
        if ($name === 'style') {
            $css = $node->textContent;
            if (preg_match('/@import|url\s*\(|expression|<|\\\\/i', $css)) {
                return null;
            }
            $el->appendChild($out->createTextNode(self::prefixCss($css)));

            return $el;
        }
        foreach ($node->attributes as $attr) {
            $a = strtolower($attr->nodeName);
            $v = trim($attr->nodeValue);
            if (str_starts_with($a, 'data-')) {
                if (preg_match('/^data-[a-z0-9-]+$/', $a) && preg_match('/^[\p{L}\p{N} .,_-]{0,80}$/u', $v)) {
                    $el->setAttribute($a, $v);
                }
                continue;
            }
            if (! in_array($a, self::ATTRIBUTES, true) || preg_match('/javascript:|expression|@import/i', $v)) {
                continue;
            }
            if (preg_match('/url\s*\(/i', $v)) {
                // Solo referencias internas: url(#id)
                if (! preg_match('/^url\(#([A-Za-z][\w-]*)\)$/', $v, $m)) {
                    continue;
                }
                $v = 'url(#pf-'.$m[1].')';
            }
            if ($a === 'id') {
                $v = 'pf-'.preg_replace('/[^\w-]/', '', $v);
            } elseif ($a === 'class') {
                $v = implode(' ', array_map(fn ($c) => 'pf-'.$c, preg_split('/\s+/', preg_replace('/[^\w\s-]/', '', $v), -1, PREG_SPLIT_NO_EMPTY)));
            }
            $el->setAttribute($attr->nodeName, $v);
        }
        foreach ($node->childNodes as $child) {
            if ($copy = self::copy($child, $out)) {
                $el->appendChild($copy);
            }
        }

        return $el;
    }

    /** .lbl{…} → .pf-lbl{…}; #x → #pf-x (solo en selectores, no en colores). */
    private static function prefixCss(string $css): string
    {
        return preg_replace_callback('/([^{}]+)(\{[^{}]*\})/', function ($m) {
            $sel = preg_replace('/\.(-?[A-Za-z_][\w-]*)/', '.pf-$1', $m[1]);
            $sel = preg_replace('/#([A-Za-z_][\w-]*)/', '#pf-$1', $sel);

            return $sel.$m[2];
        }, $css);
    }
}
