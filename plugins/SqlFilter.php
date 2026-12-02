<?php

namespace plugins;

use Exception;

/**
 * Builds SQL filter fragments without ever concatenating raw user input.
 *
 * Column names must be plain identifiers (optionally table-qualified) and
 * values are emitted either as integers or as charset-introduced hex
 * literals, which cannot terminate the surrounding statement. This works
 * with Paginations/DataTables, which do not support bound parameters.
 *
 * @package plugins
 */
class SqlFilter
{

    /**
     * @param string $column
     * @param mixed $value
     * @return string e.g. " AND (user_id = 5) "
     * @throws Exception
     */
    public static function Condition($column, $value)
    {
        if (!is_string($column) || !preg_match('/^[A-Za-z_][A-Za-z0-9_]*(\.[A-Za-z_][A-Za-z0-9_]*)?$/', $column)) {
            throw new Exception('Invalid filter column.');
        }
        return sprintf(' AND (%s = %s) ', $column, self::Literal($value));
    }

    /**
     * @param mixed $value
     * @return string
     * @throws Exception
     */
    public static function Literal($value)
    {
        if (is_int($value)) {
            return (string)$value;
        }
        if (is_bool($value)) {
            return $value ? '1' : '0';
        }
        if (is_float($value)) {
            $value = (string)$value;
        }
        if (!is_string($value)) {
            throw new Exception('Invalid filter value.');
        }
        if (preg_match('/^(0|-?[1-9][0-9]{0,17})$/', $value)) {
            return (string)(int)$value;
        }
        if ($value === '') {
            return "''";
        }
        return "_utf8mb4 X'" . bin2hex($value) . "'";
    }

}
