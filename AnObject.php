<?php
namespace atf\Core;

// File AnObject.php defines a class to act as ancestor to all other classes.
//
// Copyright (c) 2007-2019 Andrew Fisher, WeybridgePC
// Contact the author and copyright holder at http://www.atf.me.uk/
//

// =======================================================================================
// C l a s s   A n O b j e c t
// ===========================
// This class at the root of the class hierarchy just ensures that an exception is raised
// if we ever refer to an undeclared object property.
class AnObject
{ 
  public function __get( $name ) {
    $trace = debug_backtrace();
    $caller = $trace[0];
    echo "Attempt to read ", get_class($this), "->$name in line {$caller['line']} of {$caller['file']}<br/>\n";
    throw new \Exception( "Attempt to read " . get_class($this) . "->$name" );
  }
  
  public function __set( $name, $v ) {
    $trace = debug_backtrace();
    $caller = $trace[0];
    echo "Attempt to set ", get_class($this), "->$name in line {$caller['line']} of {$caller['file']}<br/>\n";
    throw new \Exception( "Attempt to set " . get_class($this) . "->$name" );
  }
  
    protected function DebugValue( $value, $maxRecurse = 1 )
    {
        if ($value === null) return "null";
        if (is_string($value)) return '"' . htmlspecialchars( $value ) . '"';
        if (is_array($value)) {
            if ($maxRecurse == 0) return 'Array(' . count($value) . ')';
            $len = count($value);
            $s = 'Array(';
            reset( $value );
            if ($len > 0) {
                if (key($value) !== 0) $s .= self::DebugValue( key($value), 0 ) . '=>';
                $s .= self::DebugValue( current($value) );
            }
            if ($len > 1) {
                $s .= ',';
                next( $value );
                if (key($value) !== 1) $s .= self::DebugValue( key($value), 0 ) . '=>';
                $s .= self::DebugValue( current($value) );
            }
            if ($len > 2) $s .= ',...' . ($len-2) . ' more';
            return $s . ')';
        }
        if (is_integer($value)) return $value;
        if (is_float($value)) return "float $value";
        if (is_bool($value)) {
            if ($value) return 'true'; else return 'false';
        }
        if (is_object($value)) {
            if (get_class($value) == 'DateTime') return $value->format( 'j-M-Y H:i:sP' );
            if (method_exists($value,'MyDebugValue')) return $value->MyDebugValue( $maxRecurse );
            if (method_exists($value,'__toString')) {
                $s = (string) $value;
                if (strlen($s) > 50) $s = substr( $s, 0, 47 ) . "...";
                return get_class($value) . ':' . htmlspecialchars( $s );
            }
            return get_class($value);
        }
        ob_start();
        var_dump( $value );
        $value = "Unknown item: " . ob_get_contents();
        ob_end_clean();
        return $value;
    }
}