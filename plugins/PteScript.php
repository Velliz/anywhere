<?php

namespace plugins;

/**
 * Fills {!key} placeholders inside the template owner's stored php_script
 * (dompdf <script type="text/php">) with values from the template data.
 *
 * The data is untrusted (posted jsondata, fetched URLs), so it never becomes
 * PHP code: placeholders are only replaced inside plain PHP string literals,
 * and each literal is re-emitted with var_export(), which always produces a
 * safe single-quoted string. Placeholders anywhere else (bare code, comments,
 * strings with $variables, heredoc) are left untouched.
 *
 *   $pdf->page_text($x, $y, '{!userid} - {!tglcetak}', $font, $size);
 *   // becomes
 *   $pdf->page_text($x, $y, 'U-001 - 02/12/2026', $font, $size);
 *
 * @package plugins
 */
class PteScript
{

    /**
     * @param string $script owner's php_script (without <?php tag)
     * @param mixed $data template data (array or object), top-level keys
     * @return string
     */
    public static function Bind($script, $data)
    {
        if (!is_string($script) || strpos($script, '{!') === false) {
            return $script;
        }

        $values = self::Values($data);
        $prefix = '<?php ';
        $tokens = token_get_all($prefix . $script);

        $output = '';
        foreach ($tokens as $token) {
            if (!is_array($token)) {
                $output .= $token;
                continue;
            }
            list($id, $text) = $token;
            if ($id === T_CONSTANT_ENCAPSED_STRING && strpos($text, '{!') !== false) {
                $value = self::LiteralValue($text);
                if ($value !== null) {
                    $text = var_export(self::Replace($value, $values), true);
                }
            }
            $output .= $text;
        }

        return substr($output, strlen($prefix));
    }

    /**
     * Top-level scalar values as strings. Nested arrays/objects are skipped.
     * @param mixed $data
     * @return array
     */
    private static function Values($data)
    {
        $values = [];
        if (!is_array($data) && !is_object($data)) {
            return $values;
        }
        foreach ((array)$data as $key => $value) {
            if (is_bool($value)) {
                $values[(string)$key] = $value ? '1' : '';
            } else if (is_scalar($value)) {
                $values[(string)$key] = (string)$value;
            } else if ($value === null) {
                $values[(string)$key] = '';
            }
        }
        return $values;
    }

    /**
     * @param string $value
     * @param array $values
     * @return string
     */
    private static function Replace($value, $values)
    {
        return preg_replace_callback('/\{!([A-Za-z0-9_]+)\}/', function ($m) use ($values) {
            return array_key_exists($m[1], $values) ? $values[$m[1]] : '';
        }, $value);
    }

    /**
     * Decoded value of a constant string literal, or null when it cannot be
     * decoded exactly (then the literal is left as written).
     * @param string $literal
     * @return string|null
     */
    private static function LiteralValue($literal)
    {
        $quote = $literal[0];
        $inner = substr($literal, 1, -1);

        if ($quote === "'") {
            //single quotes: only \\ and \' are escapes
            return preg_replace_callback("/\\\\([\\\\'])/", function ($m) {
                return $m[1];
            }, $inner);
        }

        if ($quote === '"' && strpos($inner, '\\') === false) {
            //double quotes without escapes: the source text is the value
            return $inner;
        }

        return null;
    }

}
