<?php
namespace NIBWOZ\AdminControl\Modules;

if (!defined('ABSPATH')) { exit; }

/**
 * Restrictive sanitizer for uploaded SVG files.
 * Rebuilds the document from an explicit allowlist of elements and attributes;
 * CSS, scripts, external references, foreign namespaces and event handlers are dropped.
 */
final class SvgSanitizer {
    private const NS = 'http://www.w3.org/2000/svg';
    private const MAX_BYTES = 8388608;
    private const MAX_NODES = 10000;
    private const MAX_DEPTH = 64;

    private const ELEMENTS = [
        'svg', 'g', 'path', 'rect', 'circle', 'ellipse', 'line', 'polyline', 'polygon',
        'title', 'desc', 'defs', 'linearGradient', 'radialGradient', 'stop',
    ];

    private const COMMON_ATTRS = [
        'id', 'fill', 'fill-rule', 'fill-opacity', 'stroke', 'stroke-width',
        'stroke-linecap', 'stroke-linejoin', 'stroke-miterlimit', 'stroke-dasharray',
        'stroke-dashoffset', 'stroke-opacity', 'opacity', 'transform', 'vector-effect',
    ];

    private const ATTRS = [
        'svg' => ['viewBox', 'width', 'height', 'preserveAspectRatio', 'role'],
        'g' => [],
        'path' => ['d'],
        'rect' => ['x', 'y', 'width', 'height', 'rx', 'ry'],
        'circle' => ['cx', 'cy', 'r'],
        'ellipse' => ['cx', 'cy', 'rx', 'ry'],
        'line' => ['x1', 'y1', 'x2', 'y2'],
        'polyline' => ['points'],
        'polygon' => ['points'],
        'title' => [],
        'desc' => [],
        'defs' => [],
        'linearGradient' => ['x1', 'y1', 'x2', 'y2', 'gradientUnits', 'gradientTransform', 'spreadMethod'],
        'radialGradient' => ['cx', 'cy', 'r', 'fx', 'fy', 'fr', 'gradientUnits', 'gradientTransform', 'spreadMethod'],
        'stop' => ['offset', 'stop-color', 'stop-opacity'],
    ];

    public static function available(): bool {
        return class_exists('DOMDocument') && defined('LIBXML_NONET') && defined('LIBXML_NOBLANKS') && defined('LIBXML_COMPACT');
    }

    public static function sanitize($input) {
        if (!self::available() || !is_string($input) || '' === $input || strlen($input) > self::MAX_BYTES || !preg_match('//u', $input)) {
            return false;
        }
        $previous = null;
        try {
        // DTDs and entity declarations are unnecessary for SVG and rejected before parsing.
        if (preg_match('/<!\s*(?:DOCTYPE|ENTITY)\b/i', $input) || preg_match('/encoding\s*=\s*["\'](?!utf-?8["\'])/i', $input)) {
            return false;
        }

        $previous = libxml_use_internal_errors(true);
        libxml_clear_errors();
        $source = new \DOMDocument('1.0', 'UTF-8');
        $source->resolveExternals = false;
        $source->substituteEntities = false;
        $source->validateOnParse = false;
        $loaded = $source->loadXML($input, LIBXML_NONET | LIBXML_NOBLANKS | LIBXML_COMPACT);
        $errors = libxml_get_errors();

        if (!$loaded || $errors || !$source->documentElement || 'svg' !== $source->documentElement->localName || self::NS !== $source->documentElement->namespaceURI) {
            return false;
        }

        $parsed_nodes = 0;
        if ( ! self::tree_within_limits( $source->documentElement, 0, $parsed_nodes ) ) {
            return false;
        }
        $clean = new \DOMDocument('1.0', 'UTF-8');
        $clean->formatOutput = false;
        $state = ['nodes' => 0, 'overflow' => false];
        $root = self::copy_element($source->documentElement, $clean, 0, $state);
        if (!$root || !empty($state['overflow']) || 'svg' !== $root->localName) {
            return false;
        }
        $clean->appendChild($root);
        $result = $clean->saveXML($clean->documentElement);
        if (!is_string($result) || '' === $result || strlen($result) > self::MAX_BYTES) {
            return false;
        }
        return $result;
        } catch (\Throwable $exception) {
            return false;
        } finally {
            if ( null !== $previous ) {
                libxml_clear_errors();
                libxml_use_internal_errors($previous);
            }
        }
    }

    private static function tree_within_limits( \DOMNode $node, int $depth, int &$count ): bool {
        if ( $depth > self::MAX_DEPTH || ++$count > self::MAX_NODES ) { return false; }
        foreach ( $node->childNodes as $child ) {
            if ( XML_ELEMENT_NODE === $child->nodeType && ! self::tree_within_limits( $child, $depth + 1, $count ) ) {
                return false;
            }
        }
        return true;
    }

    private static function copy_element(\DOMElement $source, \DOMDocument $target, int $depth, array &$state) {
        if ($depth > self::MAX_DEPTH || ++$state['nodes'] > self::MAX_NODES) {
            $state['overflow'] = true;
            return false;
        }
        if (self::NS !== $source->namespaceURI || !in_array($source->localName, self::ELEMENTS, true)) {
            return false;
        }

        $name = $source->localName;
        $copy = $target->createElementNS(self::NS, $name);
        $allowed = array_merge(self::COMMON_ATTRS, self::ATTRS[$name] ?? []);
        foreach ($source->attributes as $attribute) {
            if ($attribute->namespaceURI || !in_array($attribute->nodeName, $allowed, true)) {
                continue;
            }
            $value = self::safe_attribute($attribute->nodeName, $attribute->nodeValue);
            if (null !== $value) {
                $copy->setAttribute($attribute->nodeName, $value);
            }
        }

        foreach ($source->childNodes as $child) {
            if (XML_ELEMENT_NODE === $child->nodeType) {
                // Drop unsupported subtrees (for example script and foreignObject).
                if ($child instanceof \DOMElement) {
                    $child_copy = self::copy_element($child, $target, $depth + 1, $state);
                    if ($child_copy) { $copy->appendChild($child_copy); }
                }
                continue;
            }
            if (in_array($child->nodeType, [XML_TEXT_NODE, XML_CDATA_SECTION_NODE], true) && in_array($name, ['title', 'desc'], true)) {
                $text = (string) $child->nodeValue;
                if (strlen($text) > 2048) { $text = substr($text, 0, 2048); }
                $copy->appendChild($target->createTextNode($text));
            }
        }
        return $copy;
    }

    private static function safe_attribute(string $name, string $value) {
        if (strlen($value) > ('d' === $name ? 65536 : 2048) || preg_match('/[\x00-\x08\x0B\x0C\x0E-\x1F]/', $value)) {
            return null;
        }
        $number = '[+-]?(?:[0-9]+(?:\.[0-9]*)?|\.[0-9]+)(?:[eE][+-]?[0-9]+)?';
        $length = '/\A' . $number . '(?:px|pt|pc|mm|cm|in|em|ex|%)?\z/i';
        $numeric_list = '/\A' . $number . '(?:[\s,]+' . $number . ')*\z/';

        if ('id' === $name) { return preg_match('/\A[A-Za-z_][A-Za-z0-9_.-]{0,127}\z/', $value) ? $value : null; }
        if ('viewBox' === $name) { return preg_match('/\A' . $number . '(?:[\s,]+' . $number . '){3}\z/', trim($value)) ? trim($value) : null; }
        if (in_array($name, ['width', 'height', 'x', 'y', 'cx', 'cy', 'r', 'rx', 'ry', 'x1', 'y1', 'x2', 'y2', 'fr'], true)) { return preg_match($length, trim($value)) ? trim($value) : null; }
        if (in_array($name, ['fill', 'stroke', 'stop-color'], true)) {
            $value = trim($value);
            return preg_match('/\A(?:none|currentColor|transparent|#[a-f0-9]{3}(?:[a-f0-9])?|#[a-f0-9]{6}(?:[a-f0-9]{2})?|[a-z]{1,24}|url\(#[A-Za-z_][A-Za-z0-9_.-]{0,127}\))\z/i', $value) ? $value : null;
        }
        if (in_array($name, ['opacity', 'fill-opacity', 'stroke-opacity', 'stop-opacity'], true)) { return preg_match('/\A' . $number . '%?\z/', trim($value)) ? trim($value) : null; }
        if (in_array($name, ['stroke-width', 'stroke-dashoffset'], true)) { return preg_match($length, trim($value)) ? trim($value) : null; }
        if ('stroke-dasharray' === $name) { return 'none' === trim($value) || preg_match($numeric_list, trim($value)) ? trim($value) : null; }
        if ('stroke-linecap' === $name) { return in_array($value, ['butt', 'round', 'square'], true) ? $value : null; }
        if ('stroke-linejoin' === $name) { return in_array($value, ['miter', 'round', 'bevel'], true) ? $value : null; }
        if ('stroke-miterlimit' === $name) { return preg_match('/\A[0-9]+(?:\.[0-9]+)?\z/', $value) ? $value : null; }
        if ('fill-rule' === $name) { return in_array($value, ['nonzero', 'evenodd'], true) ? $value : null; }
        if ('vector-effect' === $name) { return 'non-scaling-stroke' === $value ? $value : null; }
        if ('role' === $name) { return 'img' === $value ? $value : null; }
        if ('preserveAspectRatio' === $name) { return preg_match('/\A(?:none|x(?:Min|Mid|Max)Y(?:Min|Mid|Max))(?:\s+(?:meet|slice))?\z/', trim($value)) ? trim($value) : null; }
        if ('transform' === $name || 'gradientTransform' === $name) { return self::safe_transform($value); }
        if ('d' === $name) { return preg_match('/\A[0-9eE,\s.+\-MmZzLlHhVvCcSsQqTtAa]*\z/', $value) && preg_match('/[Mm]/', $value) ? $value : null; }
        if ('points' === $name) { return preg_match($numeric_list, trim($value)) ? trim($value) : null; }
        if ('offset' === $name) { return preg_match('/\A' . $number . '%?\z/', trim($value)) ? trim($value) : null; }
        if ('gradientUnits' === $name) { return in_array($value, ['objectBoundingBox', 'userSpaceOnUse'], true) ? $value : null; }
        if ('spreadMethod' === $name) { return in_array($value, ['pad', 'reflect', 'repeat'], true) ? $value : null; }
        return null;
    }

    private static function safe_transform(string $value) {
        $number = '[+-]?(?:[0-9]+(?:\.[0-9]*)?|\.[0-9]+)(?:[eE][+-]?[0-9]+)?';
        $pattern = '/\A\s*(?:(?:matrix\(\s*' . $number . '(?:[\s,]+' . $number . '){5}\s*\)|translate\(\s*' . $number . '(?:[\s,]+' . $number . ')?\s*\)|scale\(\s*' . $number . '(?:[\s,]+' . $number . ')?\s*\)|rotate\(\s*' . $number . '(?:[\s,]+' . $number . '){0,2}\s*\)|skew[XY]\(\s*' . $number . '\s*\))\s*)+\z/i';
        return strlen($value) <= 2048 && preg_match($pattern, $value) ? trim($value) : null;
    }
}
